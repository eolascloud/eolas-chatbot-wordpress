<?php
/**
 * Site knowledge: an index of the site's content (the post types and taxonomies
 * the owner allows). The workflow's search_site function asks for it when a
 * question needs facts: search_text() answers with the few entries that matter and
 * their URLs. Workflows without that function get context() with every message.
 *
 * @package Eolas_Chatbot
 */

defined( 'ABSPATH' ) || exit;

class Eolas_Chatbot_Knowledge {

	const INDEX   = 'eolas_chatbot_index';
	const EXCLUDE = 'eolas_chatbot_exclude';
	/** The index a running scan is building; it replaces INDEX only when the scan finishes. */
	const STAGED  = 'eolas_chatbot_index_new';
	const HOOK    = 'eolas_chatbot_reindex';

	/** The workflow keeps this much of `knowledge` (prepare.js). */
	const KNOWLEDGE_LIMIT = 20000;

	const STOPWORDS = 'a an and are as at be but by can could did do does for from get got had has have how i if in into is it its just me my of on or our please so than that the their them then there these they this to too was we what when where which who why will with would you your yours about any also been more most much some such very want need tell know there here like';

	public static function init() {
		add_action( 'wp_ajax_eolas_chatbot_scan', array( __CLASS__, 'ajax_scan' ) );
		add_action( 'wp_ajax_eolas_chatbot_index_list', array( __CLASS__, 'ajax_list' ) );
		add_action( 'wp_ajax_eolas_chatbot_index_exclude', array( __CLASS__, 'ajax_exclude' ) );
		add_action( 'wp_ajax_eolas_chatbot_index_test', array( __CLASS__, 'ajax_test' ) );
		// Keep the index current.
		add_action( 'save_post', array( __CLASS__, 'on_save_post' ), 20, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_delete_post' ) );
		add_action( 'wp_trash_post', array( __CLASS__, 'on_delete_post' ) );
		add_action( 'edited_term', array( __CLASS__, 'on_save_term' ), 20, 3 );
		add_action( 'created_term', array( __CLASS__, 'on_save_term' ), 20, 3 );
		add_action( 'delete_term', array( __CLASS__, 'on_delete_term' ), 20, 3 );
		add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'on_stock' ) );
		add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'on_stock' ) );
		add_action( 'woocommerce_update_options', array( __CLASS__, 'flush_store_facts' ) );
		add_action( self::HOOK, array( __CLASS__, 'reindex_one' ) );
	}

	// ── What can be indexed ──────────────────────────────────────────────────

	/** Public post types: name => "Label (count)". */
	public static function post_type_options() {
		$options = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$count                    = wp_count_posts( $type->name );
			$options[ $type->name ] = sprintf( '%s (%d)', $type->labels->name, isset( $count->publish ) ? (int) $count->publish : 0 );
		}
		return $options;
	}

	/** Public taxonomies: name => "Label (count)". */
	public static function taxonomy_options() {
		$options = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			if ( in_array( $taxonomy->name, array( 'post_format', 'product_shipping_class', 'product_visibility' ), true ) ) {
				continue;
			}
			$count                       = wp_count_terms( array( 'taxonomy' => $taxonomy->name, 'hide_empty' => true ) );
			$options[ $taxonomy->name ] = sprintf( '%s (%d)', $taxonomy->labels->name, is_wp_error( $count ) ? 0 : (int) $count );
		}
		return $options;
	}

	private static function selected( array $settings, $key, array $available ) {
		$value = isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array();
		return array_values( array_intersect( $value, array_keys( $available ) ) );
	}

	// ── Storage ──────────────────────────────────────────────────────────────

	public static function index() {
		$index = get_option( self::INDEX );
		return is_array( $index ) && isset( $index['items'] ) ? $index : array(
			'built'   => 0,
			'items'   => array(),
			'skipped' => array(),
		);
	}

	private static function save( array $index ) {
		update_option( self::INDEX, $index, false );
	}

	/** The index being built by a scan, or null when none is running. */
	private static function staged() {
		$index = get_option( self::STAGED );
		return is_array( $index ) && isset( $index['items'] ) ? $index : null;
	}

	public static function excluded() {
		$list = get_option( self::EXCLUDE, array() );
		return is_array( $list ) ? $list : array();
	}

	// ── What visitors may see ────────────────────────────────────────────────

	/** Whether anyone can open this post right now (hidden products are private: custom orders and the like). */
	public static function is_public( $post ) {
		return $post instanceof WP_Post
			&& 'publish' === $post->post_status
			&& '' === (string) $post->post_password
			&& is_post_type_viewable( $post->post_type )
			&& ! Eolas_Chatbot_Integrations::skip_reason( $post, array() );
	}

	/** Whether the assistant may use this page: public, not noindex and not switched off by the owner. */
	public static function may_use( $post, array $settings ) {
		return self::is_public( $post )
			&& ! in_array( 'p:' . $post->ID, self::excluded(), true )
			&& ! Eolas_Chatbot_Integrations::skip_reason( $post, Eolas_Chatbot_Integrations::enabled( $settings ) );
	}

	/** Whether an index entry's page is still public. The index can be older than the page's settings. */
	private static function still_public( array $item ) {
		return 'post' !== $item['kind'] || self::is_public( get_post( (int) substr( $item['key'], 2 ) ) );
	}

	/** The site map's entries: pages and categories, up to $limit. */
	private static function directory( array $items, $limit ) {
		$out = array();
		foreach ( $items as $item ) {
			if ( ( ( 'post' === $item['kind'] && 'page' === $item['type'] ) || 'term' === $item['kind'] ) && self::still_public( $item ) ) {
				$out[] = $item;
				if ( count( $out ) >= $limit ) {
					break;
				}
			}
		}
		return $out;
	}

	/** A page's text as visitors see it, for workflows without site search when the page isn't in the index. Kept for an hour. */
	public static function visible_text( WP_Post $post ) {
		$key  = 'eolas_chatbot_page_' . $post->ID . '_' . md5( $post->post_modified_gmt );
		$text = get_transient( $key );
		if ( false === $text ) {
			$text = (string) self::rendered_text( get_permalink( $post ), 8 );
			$text = wp_html_excerpt( (string) preg_replace( '/\s+/', ' ', $text ), 3000, '…' );
			set_transient( $key, $text, HOUR_IN_SECONDS );
		}
		return $text;
	}

	// ── Building entries ─────────────────────────────────────────────────────

	/** Searchable words: lower case, no accents, no stop words, light stemming. */
	public static function tokens( $text ) {
		static $stop = null;
		if ( null === $stop ) {
			$stop = array_flip( explode( ' ', self::STOPWORDS ) );
		}
		$text = remove_accents( mb_strtolower( wp_strip_all_tags( (string) $text ), 'UTF-8' ) );
		preg_match_all( '/[\p{L}\p{N}]{2,}/u', $text, $matches );
		$out = array();
		foreach ( $matches[0] as $word ) {
			if ( isset( $stop[ $word ] ) ) {
				continue;
			}
			$out[] = self::stem( $word );
		}
		return $out;
	}

	private static function stem( $word ) {
		$length = strlen( $word );
		if ( $length > 4 && substr( $word, -3 ) === 'ies' ) {
			return substr( $word, 0, -3 ) . 'y';
		}
		if ( $length > 4 && substr( $word, -2 ) === 'es' && in_array( substr( $word, -3, 1 ), array( 's', 'x', 'z', 'h' ), true ) ) {
			return substr( $word, 0, -2 );
		}
		if ( $length > 3 && substr( $word, -1 ) === 's' && substr( $word, -2 ) !== 'ss' && substr( $word, -2 ) !== 'us' ) {
			return substr( $word, 0, -1 );
		}
		return $word;
	}

	/** Clean, readable text with line breaks kept between blocks. */
	private static function clean_text( $html ) {
		$html = preg_replace( '#<(script|style|noscript|svg|template|iframe)\b[^>]*>.*?</\1>#is', ' ', (string) $html );
		$html = preg_replace( '#<br\s*/?>|</(p|div|li|h[1-6]|tr|section|article|blockquote|dd|dt)>#i', "\n", $html );
		// Inline neighbours (badges, links, table cells) must not run into each other.
		$html = preg_replace( '#</(span|a|strong|em|b|i|small|label|td|th|button|time|code)>#i', '$0 ', $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		$text = preg_replace( "/[ \t\x{00A0}]+/u", ' ', $text );
		$lines = array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' );
		return implode( "\n", $lines );
	}

	/**
	 * The page's main text as visitors see it. Themes often build pages in
	 * templates, so the editor content alone can be empty. Navigation, headers,
	 * footers, forms and scripts are left out.
	 *
	 * @return string|null The text; '' when the page couldn't be read (no connection, a server
	 *                     error); null when visitors can't open it (members only, a login page).
	 */
	public static function rendered_text( $url, $timeout = 20 ) {
		$response = wp_safe_remote_get(
			add_query_arg( 'eolas_chatbot_scan', '1', $url ),
			array(
				'timeout'             => $timeout,
				'redirection'         => 3,
				'sslverify'           => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress' own filter for requests to this site.
				'headers'             => array( 'X-Eolas-Chatbot' => 'scan' ),
				'cookies'             => array(),
				'limit_response_size' => 5 * MB_IN_BYTES,
			)
		);
		if ( is_wp_error( $response ) ) {
			return '';
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 400 && $code < 500 && 408 !== $code && 429 !== $code ) {
			return null;
		}
		if ( 200 !== $code ) {
			return '';
		}
		// Sent somewhere else (a login or join page): what came back isn't this page.
		$final = isset( $response['http_response'] ) && is_callable( array( $response['http_response'], 'get_response_object' ) ) ? $response['http_response']->get_response_object() : null;
		if ( $final && ! empty( $final->url ) && self::path( $final->url ) !== self::path( $url ) ) {
			return null;
		}
		$html = (string) wp_remote_retrieve_body( $response );
		if ( '' === $html || ! class_exists( 'DOMDocument' ) ) {
			return '';
		}
		$dom      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$xpath = new DOMXPath( $dom );
		$noise = '//script|//style|//noscript|//svg|//nav|//header|//footer|//form|//iframe|//template|//button|//select'
			. '|//*[@aria-hidden="true"]|//*[@role="navigation"]|//*[@role="banner"]|//*[@role="contentinfo"]'
			. '|//*[contains(concat(" ",normalize-space(@class)," ")," screen-reader-text ")]'
			. '|//*[@id="eolas-chatbot-root"]|//*[contains(@class,"woocommerce-ordering")]|//*[contains(@class,"woocommerce-result-count")]';
		foreach ( iterator_to_array( $xpath->query( $noise ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}
		$main = $xpath->query( '//main|//*[@role="main"]|//*[@id="main"]|//*[@id="content"]|//article' );
		$root = $main && $main->length ? $main->item( 0 ) : $dom->getElementsByTagName( 'body' )->item( 0 );
		return $root ? self::clean_text( $dom->saveHTML( $root ) ) : '';
	}

	private static function path( $url ) {
		return untrailingslashit( rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
	}

	/** One post as an index entry, or a skip reason string. */
	public static function build_post( WP_Post $post, array $settings ) {
		if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password || ! is_post_type_viewable( $post->post_type ) ) {
			return 'not public';
		}
		$enabled = Eolas_Chatbot_Integrations::enabled( $settings );
		$reason  = Eolas_Chatbot_Integrations::skip_reason( $post, $enabled );
		if ( $reason ) {
			return $reason;
		}
		$url     = get_permalink( $post );
		$text    = '';
		$visible = null;
		if ( 'rendered' === $settings['index_source'] ) {
			$text = self::rendered_text( $url );
			if ( null === $text ) {
				return 'visitors can\'t open it';
			}
			$visible = '' === trim( $text ) ? null : $text;
		}
		if ( '' === trim( $text ) ) {
			$text = self::clean_text( apply_filters( 'eolas_chatbot_post_content', do_blocks( strip_shortcodes( $post->post_content ) ), $post ) );
		}
		$known = self::index();
		$text  = self::strip_boilerplate( $text, isset( $known['boilerplate'] ) ? $known['boilerplate'] : array() );
		$summary = in_array( 'seo', $enabled, true ) ? Eolas_Chatbot_Integrations::seo_description( $post->ID ) : '';
		if ( ! $summary && has_excerpt( $post ) ) {
			$summary = wp_strip_all_tags( get_the_excerpt( $post ) );
		}
		$terms = array();
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->public || 'post_format' === $taxonomy->name ) {
				continue;
			}
			$names = wp_get_post_terms( $post->ID, $taxonomy->name, array( 'fields' => 'names' ) );
			if ( $names && ! is_wp_error( $names ) ) {
				$terms[] = implode( ', ', $names );
			}
		}
		$facts = Eolas_Chatbot_Integrations::post_facts( $post, $enabled, $visible );
		$type  = get_post_type_object( $post->post_type );
		$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
		return array(
			'key'      => 'p:' . $post->ID,
			'kind'     => 'post',
			'type'     => $post->post_type,
			'label'    => $type ? $type->labels->singular_name : $post->post_type,
			'title'    => $title,
			'url'      => $url,
			'summary'  => wp_html_excerpt( $summary, 400, '…' ),
			'facts'    => $facts,
			'text'     => self::excerpt( $text, (int) $settings['index_chars'] ),
			'tt'       => ' ' . implode( ' ', self::tokens( $title ) ) . ' ',
			'tk'       => ' ' . implode( ' ', self::tokens( implode( ' ', $terms ) . ' ' . implode( ' ', $facts ) . ' ' . $summary ) ) . ' ',
			'tb'       => ' ' . implode( ' ', self::tokens( $text ) ) . ' ',
			'modified' => get_post_modified_time( 'U', true, $post ),
		);
	}

	/** One taxonomy term (a category page) as an index entry. */
	public static function build_term( WP_Term $term ) {
		$taxonomy = get_taxonomy( $term->taxonomy );
		$url      = get_term_link( $term );
		if ( ! $taxonomy || ! $taxonomy->public || is_wp_error( $url ) ) {
			return 'not public';
		}
		$posts = get_posts(
			array(
				'post_type'      => $taxonomy->object_type,
				'post_status'    => 'publish',
				'posts_per_page' => 30,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => $term->taxonomy,
						'terms'    => $term->term_id,
					),
				),
			)
		);
		$titles   = array();
		$excluded = array_flip( self::excluded() );
		foreach ( $posts as $post ) {
			if ( ! isset( $excluded[ 'p:' . $post->ID ] ) && self::is_public( $post ) ) {
				$titles[] = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
			}
		}
		$description = self::clean_text( term_description( $term ) );
		if ( ! $titles && '' === $description ) {
			return 'only hidden or switched-off items';
		}
		$text = trim( $description . ( $titles ? "\nIncludes: " . implode( ', ', $titles ) : '' ) );
		return array(
			'key'      => 't:' . $term->term_id,
			'kind'     => 'term',
			'type'     => $term->taxonomy,
			'label'    => $taxonomy->labels->singular_name,
			'title'    => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
			'url'      => $url,
			'summary'  => '',
			'facts'    => array( sprintf( '%d item(s)', (int) $term->count ) ),
			'text'     => self::excerpt( $text, 3000 ),
			'tt'       => ' ' . implode( ' ', self::tokens( $term->name ) ) . ' ',
			'tk'       => ' ' . implode( ' ', self::tokens( $taxonomy->labels->singular_name ) ) . ' ',
			'tb'       => ' ' . implode( ' ', self::tokens( $text ) ) . ' ',
			'modified' => time(),
		);
	}

	/**
	 * Lines that appear on most pages (banners, shipping notes, theme chrome):
	 * they say nothing about a particular page and waste its text budget.
	 */
	private static function find_boilerplate( array $items ) {
		$posts = array_filter(
			$items,
			function ( $item ) {
				return 'post' === $item['kind'];
			}
		);
		if ( count( $posts ) < 6 ) {
			return array();
		}
		$seen = array();
		foreach ( $posts as $item ) {
			foreach ( array_unique( explode( "\n", $item['text'] ) ) as $line ) {
				$line = self::bare( $line );
				if ( mb_strlen( $line ) >= 12 ) {
					$seen[ $line ] = ( isset( $seen[ $line ] ) ? $seen[ $line ] : 0 ) + 1;
				}
			}
		}
		$limit = max( 4, (int) ceil( count( $posts ) * 0.4 ) );
		return array_keys(
			array_filter(
				$seen,
				function ( $count ) use ( $limit ) {
					return $count >= $limit;
				}
			)
		);
	}

	/** A line without surrounding space or a trailing ellipsis (Unicode-safe, unlike trim()'s byte list). */
	private static function bare( $line ) {
		return (string) preg_replace( '/^\s+|[\s…]+$/u', '', $line );
	}

	private static function strip_boilerplate( $text, $boilerplate ) {
		if ( ! $boilerplate ) {
			return $text;
		}
		$skip = array_flip( $boilerplate );
		$kept = array();
		foreach ( explode( "\n", $text ) as $line ) {
			if ( ! isset( $skip[ self::bare( $line ) ] ) ) {
				$kept[] = $line;
			}
		}
		return implode( "\n", $kept );
	}

	private static function excerpt( $text, $chars ) {
		$text = trim( (string) $text );
		return mb_strlen( $text ) > $chars ? rtrim( mb_substr( $text, 0, $chars ) ) . '…' : $text;
	}

	// ── Scanning (in batches, driven by the admin page) ──────────────────────

	// Every handler below starts with guard_ajax(), which checks the nonce and the permission.
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	private static function guard_ajax() {
		check_ajax_referer( 'eolas_chatbot_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'eolas-cloud-chatbot' ) ), 403 );
		}
	}

	/**
	 * step=plan: save the selection from the form and list the jobs.
	 * step=batch: index one batch of a job. step=finish: mark the index as built.
	 */
	public static function ajax_scan() {
		self::guard_ajax();
		$step     = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		$settings = Eolas_Chatbot::settings();

		if ( 'plan' === $step ) {
			// The scan uses what's ticked in the form right now; keep it as the saved selection.
			$types        = isset( $_POST['types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ) ) : array();
			$taxonomies   = isset( $_POST['taxonomies'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['taxonomies'] ) ) : array();
			$integrations = isset( $_POST['integrations'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['integrations'] ) ) : array();
			$settings['index_post_types']   = array_values( array_intersect( $types, array_keys( self::post_type_options() ) ) );
			$settings['index_taxonomies']   = array_values( array_intersect( $taxonomies, array_keys( self::taxonomy_options() ) ) );
			$settings['index_integrations'] = array_values( array_intersect( $integrations, array_keys( Eolas_Chatbot_Integrations::available() ) ) );
			if ( isset( $_POST['source'] ) ) {
				$settings['index_source'] = 'content' === $_POST['source'] ? 'content' : 'rendered';
			}
			if ( isset( $_POST['chars'] ) ) {
				$settings['index_chars'] = max( 300, min( 8000, (int) $_POST['chars'] ) );
			}
			$saved = get_option( Eolas_Chatbot::OPTION, array() );
			foreach ( array( 'index_post_types', 'index_taxonomies', 'index_integrations', 'index_source', 'index_chars' ) as $key ) {
				$saved[ $key ] = $settings[ $key ];
			}
			update_option( Eolas_Chatbot::OPTION, $saved );
			delete_transient( 'eolas_chatbot_store_facts' );

			$jobs = array();
			foreach ( $settings['index_post_types'] as $type ) {
				$count  = wp_count_posts( $type );
				$jobs[] = array(
					'kind'  => 'post',
					'name'  => $type,
					'label' => get_post_type_object( $type )->labels->name,
					'total' => isset( $count->publish ) ? (int) $count->publish : 0,
				);
			}
			foreach ( $settings['index_taxonomies'] as $taxonomy ) {
				$count  = wp_count_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true ) );
				$jobs[] = array(
					'kind'  => 'term',
					'name'  => $taxonomy,
					'label' => get_taxonomy( $taxonomy )->labels->name,
					'total' => is_wp_error( $count ) ? 0 : (int) $count,
				);
			}
			$previous = self::index();
			$index    = array(
				'built'       => 0,
				'started'     => time(),
				'boilerplate' => isset( $previous['boilerplate'] ) ? $previous['boilerplate'] : array(),
				'items'    => array(),
				'skipped'  => array(),
				'settings' => array(
					'source' => $settings['index_source'],
					'chars'  => $settings['index_chars'],
				),
			);
			update_option( self::STAGED, $index, false );
			wp_send_json_success(
				array(
					'jobs'  => $jobs,
					'batch' => 'rendered' === $settings['index_source'] ? 6 : 40,
				)
			);
		}

		if ( 'batch' === $step ) {
			$kind   = isset( $_POST['kind'] ) && 'term' === $_POST['kind'] ? 'term' : 'post';
			$name   = isset( $_POST['name'] ) ? sanitize_key( wp_unslash( $_POST['name'] ) ) : '';
			$offset = isset( $_POST['offset'] ) ? max( 0, (int) $_POST['offset'] ) : 0;
			$size   = isset( $_POST['size'] ) ? max( 1, min( 100, (int) $_POST['size'] ) ) : 20;
			if ( function_exists( 'set_time_limit' ) ) {
				set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
			}
			$index = self::staged();
			if ( ! $index ) {
				wp_send_json_error( array( 'message' => 'No scan is running' ) );
			}
			$added   = 0;
			$found   = 0;
			if ( 'post' === $kind && post_type_exists( $name ) ) {
				$posts = get_posts(
					array(
						'post_type'        => $name,
						'post_status'      => 'publish',
						'posts_per_page'   => $size,
						'offset'           => $offset,
						'orderby'          => 'ID',
						'order'            => 'ASC',
						'suppress_filters' => false,
					)
				);
				$found = count( $posts );
				foreach ( $posts as $post ) {
					$item = self::build_post( $post, $settings );
					if ( is_array( $item ) ) {
						$index['items'][ $item['key'] ] = $item;
						++$added;
					} else {
						$index['skipped'][ 'p:' . $post->ID ] = array( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ), $item );
					}
				}
			} elseif ( 'term' === $kind && taxonomy_exists( $name ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => $name,
						'hide_empty' => true,
						'number'     => $size,
						'offset'     => $offset,
						'orderby'    => 'term_id',
					)
				);
				$terms = is_wp_error( $terms ) ? array() : $terms;
				$found = count( $terms );
				foreach ( $terms as $term ) {
					$item = self::build_term( $term );
					if ( is_array( $item ) ) {
						$index['items'][ $item['key'] ] = $item;
						++$added;
					} else {
						$index['skipped'][ 't:' . $term->term_id ] = array( $term->name, $item );
					}
				}
			}
			update_option( self::STAGED, $index, false );
			wp_send_json_success(
				array(
					'added' => $added,
					'found' => $found,
					'done'  => $found < $size,
				)
			);
		}

		if ( 'finish' === $step ) {
			$index = self::staged();
			if ( ! $index ) {
				wp_send_json_error( array( 'message' => 'No scan is running' ) );
			}
			// Keep what earlier scans learned: lines already stripped while reading this
			// scan no longer look repeated, but single-page re-indexes still need them.
			$learned              = isset( $index['boilerplate'] ) ? (array) $index['boilerplate'] : array();
			$index['boilerplate'] = array_values( array_unique( array_merge( $learned, self::find_boilerplate( $index['items'] ) ) ) );
			foreach ( $index['items'] as $key => $item ) {
				if ( 'post' === $item['kind'] ) {
					$index['items'][ $key ]['text'] = self::strip_boilerplate( $item['text'], $index['boilerplate'] );
					$index['items'][ $key ]['tb']   = ' ' . implode( ' ', self::tokens( $index['items'][ $key ]['text'] ) ) . ' ';
				}
			}
			$index['built'] = time();
			self::save( $index );
			delete_option( self::STAGED );
			wp_send_json_success( self::stats() );
		}
		wp_send_json_error( array( 'message' => 'Unknown step' ) );
	}

	/** Counts for the admin: entries per type, skipped items, last scan. */
	public static function stats() {
		$index   = self::index();
		$exclude = array_flip( self::excluded() );
		$types   = array();
		$chars   = 0;
		foreach ( $index['items'] as $item ) {
			$label           = $item['label'];
			$types[ $label ] = ( isset( $types[ $label ] ) ? $types[ $label ] : 0 ) + 1;
			$chars          += mb_strlen( $item['text'] );
		}
		$skipped = array();
		foreach ( isset( $index['skipped'] ) ? $index['skipped'] : array() as $entry ) {
			$skipped[] = $entry[0] . ' (' . $entry[1] . ')';
		}
		return array(
			'built'    => $index['built'] ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $index['built'] ) : '',
			'total'    => count( $index['items'] ),
			'excluded' => count( array_intersect_key( $index['items'], $exclude ) ),
			'types'    => $types,
			'chars'    => $chars,
			'skipped'  => $skipped,
		);
	}

	public static function ajax_list() {
		self::guard_ajax();
		$exclude = array_flip( self::excluded() );
		$items   = array();
		foreach ( self::index()['items'] as $key => $item ) {
			$items[] = array(
				'key'      => $key,
				'title'    => $item['title'],
				'type'     => $item['label'],
				'url'      => $item['url'],
				'chars'    => mb_strlen( $item['text'] ),
				'excluded' => isset( $exclude[ $key ] ),
				'preview'  => wp_html_excerpt( implode( ' · ', $item['facts'] ) . ( $item['facts'] ? ' — ' : '' ) . ( $item['summary'] ? $item['summary'] : $item['text'] ), 220, '…' ),
			);
		}
		usort(
			$items,
			function ( $a, $b ) {
				return strcmp( $a['type'] . $a['title'], $b['type'] . $b['title'] );
			}
		);
		wp_send_json_success(
			array(
				'items' => $items,
				'stats' => self::stats(),
			)
		);
	}

	public static function ajax_exclude() {
		self::guard_ajax();
		$key     = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$exclude = self::excluded();
		if ( ! preg_match( '/^[pt]:\d+$/', $key ) ) {
			wp_send_json_error( array( 'message' => 'Bad key' ) );
		}
		$exclude = array_values( array_diff( $exclude, array( $key ) ) );
		if ( ! empty( $_POST['excluded'] ) && 'false' !== $_POST['excluded'] ) {
			$exclude[] = $key;
		}
		update_option( self::EXCLUDE, $exclude, false );
		wp_send_json_success( array( 'excluded' => in_array( $key, $exclude, true ) ) );
	}

	public static function ajax_test() {
		self::guard_ajax();
		$query    = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		$settings = Eolas_Chatbot::settings();
		$context  = self::search_text( $settings, $query );
		wp_send_json_success(
			array(
				'context' => $context,
				'chars'   => mb_strlen( $context ),
				'matches' => array_map(
					function ( $hit ) {
						return array(
							'title' => $hit['item']['title'],
							'url'   => $hit['item']['url'],
							'score' => round( $hit['score'], 1 ),
						);
					},
					self::search( $query, (int) $settings['index_results'], '', $settings )
				),
			)
		);
	}

	// phpcs:enable WordPress.Security.NonceVerification.Missing

	// ── Search and context ───────────────────────────────────────────────────

	/** A searchable entry that isn't a page: the owner's notes or the store details. */
	private static function virtual_item( $key, $title, $label, $text, $url = '' ) {
		return array(
			'key'      => $key,
			'kind'     => 'note',
			'type'     => 'note',
			'label'    => $label,
			'title'    => $title,
			'url'      => $url,
			'summary'  => '',
			'facts'    => array(),
			'text'     => $text,
			'tt'       => ' ' . implode( ' ', self::tokens( $title ) ) . ' ',
			'tk'       => ' ' . implode( ' ', self::tokens( $label ) ) . ' ',
			'tb'       => ' ' . implode( ' ', self::tokens( $text ) ) . ' ',
			'modified' => 0,
		);
	}

	/**
	 * The owner's Knowledge text as searchable notes, one per paragraph group. A short
	 * line in capitals (or ending with ":") starts a new titled section.
	 */
	public static function note_items( array $settings ) {
		$text = trim( (string) $settings['knowledge'] );
		if ( '' === $text ) {
			return array();
		}
		$items   = array();
		$heading = __( 'Business notes', 'eolas-cloud-chatbot' );
		$link    = '';
		$buffer  = array();
		$flush   = function () use ( &$items, &$buffer, &$heading, &$link ) {
			$body = trim( implode( "\n", $buffer ) );
			if ( '' !== $body ) {
				$items[ 'n:' . count( $items ) ] = self::virtual_item( 'n:' . count( $items ), $heading, __( 'Business notes', 'eolas-cloud-chatbot' ), $body, $link );
			}
			$buffer = array();
		};
		foreach ( preg_split( '/\R/u', $text ) as $line ) {
			$trimmed   = trim( $line );
			// A heading may carry its page: "SHOP (https://example.com/shop/)".
			$name      = trim( preg_replace( '#\(?https?://[^\s)]+\)?#i', '', $trimmed ) );
			$is_header = '' !== $name && mb_strlen( $name ) <= 60 && ! preg_match( '/^[-*•\d]/u', $name )
				&& ( ( mb_strtoupper( $name ) === $name && preg_match( '/\p{L}/u', $name ) ) || substr( $name, -1 ) === ':' );
			if ( $is_header ) {
				$flush();
				$heading = rtrim( $name, ': ' );
				$link    = preg_match( '#https?://[^\s)]+#i', $trimmed, $match ) ? $match[0] : '';
				continue;
			}
			if ( '' === $trimmed ) {
				// Blank lines end a note, but small notes under one heading stay together.
				if ( mb_strlen( implode( "\n", $buffer ) ) > 700 ) {
					$flush();
				}
				continue;
			}
			$buffer[] = $trimmed;
			if ( mb_strlen( implode( "\n", $buffer ) ) > 1200 ) {
				$flush();
			}
		}
		$flush();
		return $items;
	}

	/** Everything a search looks through: indexed pages, the owner's notes and the store details. */
	private static function pool( ?array $settings = null ) {
		$items = array_diff_key( self::index()['items'], array_flip( self::excluded() ) );
		if ( null === $settings ) {
			return $items;
		}
		$items = $items + self::note_items( $settings );
		$store = Eolas_Chatbot_Integrations::site_facts( Eolas_Chatbot_Integrations::enabled( $settings ) );
		if ( $store ) {
			$store_title         = __( 'Store information: shipping, delivery, payment, currency, store pages', 'eolas-cloud-chatbot' );
			$items['s:store']    = self::virtual_item( 's:store', $store_title, __( 'Store', 'eolas-cloud-chatbot' ), $store );
		}
		return $items;
	}

	/** Best entries for a question: [{item, score}], highest first. */
	public static function search( $query, $limit, $boost_key = '', ?array $settings = null ) {
		$words = array_unique( self::tokens( $query ) );
		$items = self::pool( $settings );
		if ( ! $words || ! $items ) {
			return array();
		}
		$total = count( $items );
		$idf   = array();
		foreach ( $words as $word ) {
			$needle = ' ' . $word . ' ';
			$df     = 0;
			foreach ( $items as $item ) {
				if ( false !== strpos( $item['tt'] . $item['tk'] . $item['tb'], $needle ) ) {
					++$df;
				}
			}
			$idf[ $word ] = log( ( $total + 1 ) / ( $df + 0.5 ) );
		}
		$hits = array();
		foreach ( $items as $key => $item ) {
			$score = 0;
			foreach ( $words as $word ) {
				$needle = ' ' . $word . ' ';
				$score += $idf[ $word ] * ( 6 * substr_count( $item['tt'], $needle ) + 3 * min( 3, substr_count( $item['tk'], $needle ) ) + min( 6, substr_count( $item['tb'], $needle ) ) );
			}
			if ( $score > 0 ) {
				if ( $key === $boost_key ) {
					$score *= 1.3;
				}
				$hits[] = array(
					'item'  => $item,
					'score' => $score,
				);
			}
		}
		usort(
			$hits,
			function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		if ( null !== $settings && $hits ) {
			// For search_site: matches much weaker than the best one are filler that only costs credits.
			$floor = 0.45 * $hits[0]['score'];
			$hits  = array_filter(
				$hits,
				function ( $hit ) use ( $floor ) {
					return $hit['score'] >= $floor;
				}
			);
		}
		$out = array();
		foreach ( $hits as $hit ) {
			if ( count( $out ) >= $limit ) {
				break;
			}
			if ( self::still_public( $hit['item'] ) ) {
				$out[] = $hit;
			}
		}
		return $out;
	}

	/** The part of an entry's text around the words of the question. */
	private static function snippet( array $item, $query, $chars ) {
		$text = $item['text'];
		if ( mb_strlen( $text ) <= $chars ) {
			return $text;
		}
		$plain = remove_accents( mb_strtolower( $text, 'UTF-8' ) );
		$best  = 0;
		$count = -1;
		// The window with the most question words in it.
		$positions = array();
		foreach ( array_unique( self::tokens( $query ) ) as $word ) {
			$offset = 0;
			while ( false !== ( $found = mb_strpos( $plain, $word, $offset ) ) && count( $positions ) < 200 ) {
				$positions[] = $found;
				$offset      = $found + 1;
			}
		}
		sort( $positions );
		foreach ( $positions as $i => $start ) {
			$inside = 0;
			for ( $j = $i; $j < count( $positions ) && $positions[ $j ] < $start + $chars; $j++ ) {
				++$inside;
			}
			if ( $inside > $count ) {
				$count = $inside;
				$best  = max( 0, $start - (int) ( $chars * 0.25 ) );
			}
		}
		$piece = mb_substr( $text, $best, $chars );
		return ( $best > 0 ? '…' : '' ) . trim( $piece ) . ( $best + $chars < mb_strlen( $text ) ? '…' : '' );
	}

	private static function describe( array $item, $query, $chars ) {
		$lines = array( '- ' . $item['title'] . ' (' . $item['label'] . '): ' . $item['url'] );
		if ( $item['facts'] ) {
			$lines[] = '  ' . implode( ' · ', $item['facts'] );
		}
		if ( $item['summary'] ) {
			$lines[] = '  ' . $item['summary'];
		}
		$snippet = self::snippet( $item, $query, $chars );
		if ( $snippet ) {
			$lines[] = '  ' . str_replace( "\n", ' / ', $snippet );
		}
		return implode( "\n", $lines );
	}

	/**
	 * What the search_site tool returns: the best few entries for the query, each
	 * trimmed to the part about the query, within about 600 characters per entry.
	 * When nothing matches, the site map instead, so the assistant can still point
	 * the visitor somewhere.
	 */
	public static function search_text( array $settings, $query, $page_id = 0 ) {
		$query = trim( (string) $query );
		$limit = max( 1, min( 10, (int) $settings['index_results'] ) );
		$hits  = '' === $query ? array() : self::search( $query, $limit, $page_id ? 'p:' . $page_id : '', $settings );
		$out   = array();
		foreach ( $hits as $hit ) {
			$item  = $hit['item'];
			$lines = array( '- ' . $item['title'] . ( $item['url'] ? ' — ' . $item['url'] : '' ) );
			if ( $item['facts'] ) {
				$lines[] = '  ' . implode( ' · ', $item['facts'] );
			}
			$snippet = self::snippet( $item, $query, $item['facts'] ? 420 : 560 );
			if ( $snippet ) {
				$lines[] = '  ' . str_replace( "\n", ' / ', $snippet );
			}
			$out[] = implode( "\n", $lines );
		}
		if ( $out ) {
			return implode( "\n", $out );
		}
		$map = array();
		if ( ! empty( $settings['index_directory'] ) ) {
			foreach ( self::directory( self::pool(), 40 ) as $item ) {
				$map[] = $item['title'] . ': ' . $item['url'];
			}
		}
		return __( 'Nothing on the site matches that search.', 'eolas-cloud-chatbot' )
			. ( $map ? "\n" . __( 'Pages and categories on the site:', 'eolas-cloud-chatbot' ) . "\n" . implode( "\n", $map ) : '' );
	}

	/** The indexed entry for a page, if it is in the index and not excluded. */
	public static function entry( $key ) {
		$items = self::index()['items'];
		return isset( $items[ $key ] ) && ! in_array( $key, self::excluded(), true ) ? $items[ $key ] : null;
	}

	/**
	 * Everything the assistant gets from the index for one turn, within $budget
	 * characters: store details, a short site map and the best-matching entries.
	 */
	public static function context( array $settings, $query, $page_id, $budget ) {
		if ( empty( $settings['index_enabled'] ) || $budget < 500 ) {
			return '';
		}
		$index = self::index();
		$items = array_diff_key( $index['items'], array_flip( self::excluded() ) );
		$parts = array();
		$store = Eolas_Chatbot_Integrations::site_facts( Eolas_Chatbot_Integrations::enabled( $settings ) );
		if ( $store ) {
			$parts[] = "STORE\n" . self::excerpt( $store, 2500 );
		}
		if ( ! empty( $settings['index_directory'] ) && $items ) {
			$lines = array();
			foreach ( self::directory( $items, 60 ) as $item ) {
				$lines[] = $item['title'] . ( 'term' === $item['kind'] ? ' (' . $item['label'] . ')' : '' ) . ': ' . $item['url'];
			}
			if ( $lines ) {
				$parts[] = "SITE MAP (main pages and categories)\n" . self::excerpt( implode( "\n", $lines ), 3500 );
			}
		}
		$used = mb_strlen( implode( "\n\n", $parts ) );
		$hits = trim( $query ) ? self::search( $query, (int) $settings['index_results'], $page_id ? 'p:' . $page_id : '' ) : array();
		if ( $hits ) {
			$room  = max( 0, $budget - $used - 200 );
			$each  = max( 300, min( 1600, (int) ( $room / count( $hits ) ) - 200 ) );
			$lines = array();
			foreach ( $hits as $hit ) {
				$block = self::describe( $hit['item'], $query, $each );
				if ( $used + mb_strlen( implode( "\n", $lines ) ) + mb_strlen( $block ) > $budget - 200 ) {
					break;
				}
				$lines[] = $block;
			}
			if ( $lines ) {
				$parts[] = "MOST RELEVANT PAGES FOR THIS QUESTION\n" . implode( "\n", $lines );
			}
		}
		if ( ! $parts ) {
			return '';
		}
		return "WEBSITE CONTENT (from this site; when a page helps, give its link)\n\n" . self::excerpt( implode( "\n\n", $parts ), $budget );
	}

	// ── Keeping the index current ────────────────────────────────────────────

	private static function auto( array $settings ) {
		return ! empty( $settings['index_auto'] ) && self::index()['built'] > 0;
	}

	/** Re-index a changed post or term a few seconds later (reading a page as visitors see it takes a moment). */
	private static function schedule( $key ) {
		if ( ! wp_next_scheduled( self::HOOK, array( $key ) ) ) {
			wp_schedule_single_event( time() + 15, self::HOOK, array( $key ) );
		}
	}

	public static function on_save_post( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! $post instanceof WP_Post ) {
			return;
		}
		// A page that is no longer public leaves the index at once, even with "Keep it up to date" off.
		if ( ! self::is_public( $post ) ) {
			self::forget_post( $post_id );
		}
		$settings = Eolas_Chatbot::settings();
		if ( 'publish' === $post->post_status && self::auto( $settings ) && in_array( $post->post_type, (array) $settings['index_post_types'], true ) ) {
			self::schedule( 'p:' . $post_id );
		}
	}

	public static function on_stock( $product ) {
		if ( is_object( $product ) && method_exists( $product, 'get_parent_id' ) && $product->get_parent_id() ) {
			$product = wc_get_product( $product->get_parent_id() );
		}
		if ( $product ) {
			self::on_save_post( $product->get_id(), get_post( $product->get_id() ) );
		}
	}

	public static function on_delete_post( $post_id ) {
		self::forget_post( (int) $post_id );
	}

	/** Remove a post's entry, and rebuild the categories that list its title. */
	private static function forget_post( $post_id ) {
		$items = self::index()['items'];
		if ( ! isset( $items[ 'p:' . $post_id ] ) ) {
			return;
		}
		self::remove( 'p:' . $post_id );
		$terms = wp_get_object_terms( $post_id, get_object_taxonomies( get_post_type( $post_id ) ), array( 'fields' => 'ids' ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term_id ) {
			if ( isset( $items[ 't:' . $term_id ] ) ) {
				self::schedule( 't:' . $term_id );
			}
		}
	}

	public static function on_save_term( $term_id, $tt_id, $taxonomy ) {
		$settings = Eolas_Chatbot::settings();
		if ( self::auto( $settings ) && in_array( $taxonomy, (array) $settings['index_taxonomies'], true ) ) {
			self::schedule( 't:' . $term_id );
		}
	}

	public static function on_delete_term( $term_id ) {
		self::remove( 't:' . (int) $term_id );
	}

	public static function flush_store_facts() {
		delete_transient( 'eolas_chatbot_store_facts' );
	}

	private static function remove( $key ) {
		$index = self::index();
		if ( isset( $index['items'][ $key ] ) ) {
			unset( $index['items'][ $key ] );
			self::save( $index );
		}
	}

	/** Cron: rebuild one entry. */
	public static function reindex_one( $key ) {
		$settings = Eolas_Chatbot::settings();
		list( $kind, $id ) = array_pad( explode( ':', (string) $key ), 2, 0 );
		$item = null;
		if ( 'p' === $kind && ( $post = get_post( (int) $id ) ) ) {
			$item = self::build_post( $post, $settings );
		} elseif ( 't' === $kind && ( $term = get_term( (int) $id ) ) && ! is_wp_error( $term ) ) {
			$item = self::build_term( $term );
		}
		$index = self::index();
		if ( is_array( $item ) ) {
			unset( $index['skipped'][ $key ] );
			$index['items'][ $key ] = $item;
		} else {
			unset( $index['items'][ $key ] );
		}
		self::save( $index );
		if ( 'p' === $kind && get_post_type( (int) $id ) === 'product' ) {
			self::flush_store_facts();
		}
	}
}

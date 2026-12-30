<?php
/**
 * REST API for the chat widget.
 *
 *   POST /wp-json/eolas-chatbot/v1/chat  One text or voice turn. WordPress runs the
 *                                        workflow and streams the answer back as
 *                                        NDJSON (one JSON event per line).
 *   POST /wp-json/eolas-chatbot/v1/search  Answers the assistant's site search during a
 *                                        live call (text and voice turns are answered
 *                                        by WordPress itself).
 *   POST /wp-json/eolas-chatbot/v1/call  A live call: the workflow address, a one-time
 *                                        token for exactly this call, and the call's inputs.
 *
 * Settings that shape the assistant (persona, knowledge, voice) are added here, never
 * taken from the browser. For a live call they pass through the browser sealed: it can't
 * read or change them.
 *
 * @package Eolas_Chatbot
 */

defined( 'ABSPATH' ) || exit;

class Eolas_Chatbot_Rest {

	const NS = 'eolas-chatbot/v1';

	/** Accepted recording types (the server picks the decoder from the base type). */
	const AUDIO_TYPES = array( 'audio/webm', 'audio/ogg', 'audio/mp4', 'audio/wav', 'audio/mpeg', 'audio/flac' );

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route(
			self::NS,
			'/chat',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'chat' ),
				'permission_callback' => '__return_true', // Public: visitors chat without an account.
			)
		);
		register_rest_route(
			self::NS,
			'/call',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'call' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			self::NS,
			'/search',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'search' ),
				'permission_callback' => '__return_true', // Public content only, behind the same checks.
			)
		);
	}

	/**
	 * Checks every request: configured, same site, sane session id, under the rate limit.
	 * Searches during a call have their own, larger allowance so they don't use up the visitor's messages.
	 */
	private static function guard( WP_REST_Request $request, array $settings, $bucket = '', $factor = 1 ) {
		$client = new Eolas_Chatbot_Client( $settings );
		if ( ! $client->is_configured() ) {
			return new WP_Error( 'eolas_not_configured', __( 'The chat is not available right now.', 'eolas-cloud-chatbot' ), array( 'status' => 503 ) );
		}
		// Browsers always send Origin on cross-site POSTs: refuse other sites using this endpoint.
		$origin = $request->get_header( 'origin' );
		if ( $origin && ! self::same_site( $origin ) ) {
			return new WP_Error( 'eolas_forbidden', __( 'Not allowed.', 'eolas-cloud-chatbot' ), array( 'status' => 403 ) );
		}
		$session = (string) $request->get_param( 'session_id' );
		if ( ! preg_match( '/^[A-Za-z0-9_-]{16,64}$/D', $session ) ) {
			return new WP_Error( 'eolas_bad_session', __( 'Please reload the page and try again.', 'eolas-cloud-chatbot' ), array( 'status' => 400 ) );
		}
		$limit = (int) ceil( (int) $settings['rate_limit'] * $factor );
		if ( $limit > 0 && self::count_request( $bucket . substr( wp_hash( self::visitor() ), 0, 20 ), 10 * MINUTE_IN_SECONDS ) > $limit ) {
			return new WP_Error( 'eolas_rate_limited', __( 'You\'re sending messages too quickly. Please wait a few minutes.', 'eolas-cloud-chatbot' ), array( 'status' => 429 ) );
		}
		// All visitors together, so an attacker with many addresses can't spend the owner's credits.
		// Counted last: refused requests don't use it up. Searches start no run and cost nothing.
		$limit = 's_' === $bucket ? 0 : (int) ceil( (int) $settings['site_limit'] * $factor );
		if ( $limit > 0 && self::count_request( $bucket . 'site', HOUR_IN_SECONDS ) > $limit ) {
			Eolas_Chatbot_Client::log( 'The hourly limit for the whole site was reached.' );
			return new WP_Error( 'eolas_busy', __( 'The chat is very busy right now. Please try again later.', 'eolas-cloud-chatbot' ), array( 'status' => 429 ) );
		}
		return $client;
	}

	/** Whether an Origin header is this site: same host, and the same port when the site uses its own. */
	private static function same_site( $origin ) {
		$home = wp_parse_url( home_url() );
		$from = wp_parse_url( $origin );
		return is_array( $from ) && ! empty( $from['host'] )
			&& strtolower( $from['host'] ) === strtolower( $home['host'] )
			&& ( isset( $from['port'] ) ? $from['port'] : 0 ) === ( isset( $home['port'] ) ? $home['port'] : 0 );
	}

	/**
	 * Count a request for $who and return how many there were in the current $window seconds.
	 * The database (or object cache) does the adding, so requests sent at the same moment all count.
	 */
	private static function count_request( $who, $window ) {
		global $wpdb;
		$name = 'eolas_chatbot_rl_' . $who . '_' . (int) floor( time() / $window );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_add( $name, 0, 'eolas_chatbot', $window );
			$count = wp_cache_incr( $name, 1, 'eolas_chatbot' );
			if ( false !== $count ) {
				return (int) $count;
			}
		}
		// Written like a transient, so WordPress clears old counters by itself.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$added = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'no') ON DUPLICATE KEY UPDATE option_value = option_value + 1", '_transient_' . $name ) );
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", '_transient_' . $name ) );
		if ( 1 === $added || $count <= 1 ) { // MySQL answers 1 for a new row, 2 for one it changed.
			$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", '_transient_timeout_' . $name, (string) ( time() + $window ) ) );
		}
		// phpcs:enable
		return $count;
	}

	/** The visitor's address for the limits. One IPv6 connection owns a whole /64, so that is one visitor. */
	private static function visitor() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * The visitor's IP address. Behind a proxy or CDN every visitor can arrive with the proxy's
		 * address and share one limit: return the real one here, from a header only your proxy can set.
		 */
		$ip     = (string) apply_filters( 'eolas_chatbot_client_ip', $ip );
		$packed = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
		if ( false === $packed || 4 === strlen( $packed ) ) {
			return $ip;
		}
		if ( 0 === strpos( $packed, str_repeat( "\0", 10 ) . "\xff\xff" ) ) {
			return inet_ntop( substr( $packed, 12 ) ); // An IPv4 address written as IPv6.
		}
		return bin2hex( substr( $packed, 0, 8 ) );
	}

	/**
	 * The workflow inputs that come from the settings and the page, not from the visitor.
	 *
	 * With $has_search the workflow can call search_site, so nothing from the site is
	 * sent up front: only the page's title and address. Older workflows still get the
	 * best-matching content with every message.
	 */
	public static function inputs( array $settings, WP_REST_Request $request, $mode, $has_search = false ) {
		$searching = $has_search && ! empty( $settings['index_enabled'] );
		$page_id   = absint( $request->get_param( 'page_id' ) );
		// The browser chooses page_id: only pages the assistant may use, never a hidden or switched-off one.
		$post    = $page_id ? get_post( $page_id ) : null;
		$post    = $post && Eolas_Chatbot_Knowledge::may_use( $post, $settings ) ? $post : null;
		$page    = array(
			'title'   => '',
			'url'     => '',
			'content' => '',
		);
		$indexed = $post ? Eolas_Chatbot_Knowledge::entry( 'p:' . $page_id ) : null;
		if ( $settings['include_page'] && $indexed ) {
			// The index has the page as visitors see it (theme templates included).
			$page['title']   = $indexed['title'];
			$page['url']     = $indexed['url'];
			$page['content'] = wp_html_excerpt( implode( ' · ', $indexed['facts'] ) . "\n" . $indexed['text'], 3000, '…' );
		} elseif ( $settings['include_page'] ) {
			if ( $post ) {
				$page['title']   = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
				$page['url']     = get_permalink( $post );
				$page['content'] = $searching ? '' : Eolas_Chatbot_Knowledge::visible_text( $post );
			} else {
				// Archives, search pages and the like: the address and title the browser reports, if on this site.
				$url  = esc_url_raw( (string) $request->get_param( 'page_url' ) );
				$host = wp_parse_url( $url, PHP_URL_HOST );
				if ( $url && $host && strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
					$page['url']   = $url;
					$page['title'] = sanitize_text_field( wp_html_excerpt( (string) $request->get_param( 'page_title' ), 200, '' ) );
				}
			}
		}
		$knowledge = (string) $settings['knowledge'];
		if ( $searching ) {
			$page['content'] = '';
			if ( 'always' !== $settings['knowledge_mode'] ) {
				$knowledge = ''; // search_site finds it when it's needed.
			}
		} else {
			// A workflow without search_site: the entries that best match this message and the
			// visitor's previous ones (voice turns aren't transcribed yet, so those carry the topic).
			$query     = sanitize_text_field( trim( (string) $request->get_param( 'message' ) . ' ' . wp_html_excerpt( (string) $request->get_param( 'hint' ), 600, '' ) ) );
			$site      = Eolas_Chatbot_Knowledge::context( $settings, $query, $page_id, Eolas_Chatbot_Knowledge::KNOWLEDGE_LIMIT - mb_strlen( $knowledge ) - 300 );
			$knowledge = trim( $knowledge . ( $site ? "\n\n" . $site : '' ) );
		}

		$speak = 'always' === $settings['speak_replies']
			|| ( 'voice' === $settings['speak_replies'] && 'voice' === $mode )
			|| ( 'toggle' === $settings['speak_replies'] && rest_sanitize_boolean( $request->get_param( 'speak' ) ) );
		return array(
			'mode'             => $mode,
			'session_id'       => (string) $request->get_param( 'session_id' ),
			'speak'            => $speak ? 'true' : 'false',
			'call_greeting'    => $settings['welcome_message'] ? sprintf( 'Greet the visitor in one short spoken sentence, in the spirit of: "%s"', wp_strip_all_tags( $settings['welcome_message'] ) ) : 'Greet the visitor warmly in one short sentence and ask how you can help.',
			'bot_name'         => $settings['bot_name'],
			'site_name'        => get_bloginfo( 'name' ),
			'site_url'         => home_url( '/' ),
			'instructions'     => $settings['instructions'],
			'knowledge'        => $knowledge,
			'site_search'      => $searching ? 'true' : 'false',
			'contact'          => $settings['contact'],
			'language'         => $settings['language'],
			'reply_length'     => $settings['reply_length'],
			'history_turns'    => (string) (int) $settings['history_turns'],
			'retention_days'   => (string) (int) $settings['retention_days'],
			'page_title'       => $page['title'],
			'page_url'         => $page['url'],
			'page_content'     => $page['content'],
			'tts_provider'     => $settings['tts_provider'],
			'tts_voice'        => $settings['tts_voice'],
			'tts_model'        => $settings['tts_model'],
			'tts_instructions' => $settings['tts_instructions'],
		);
	}

	/** POST /chat — { session_id, message } or { session_id, audio (base64), mime }, plus page_id, page_url, page_title, speak. */
	public static function chat( WP_REST_Request $request ) {
		$settings = Eolas_Chatbot::settings();
		$client   = self::guard( $request, $settings );
		if ( is_wp_error( $client ) ) {
			return $client;
		}

		$audio   = null;
		$message = '';
		$b64     = (string) $request->get_param( 'audio' );
		if ( '' !== $b64 ) {
			if ( ! $settings['voice_input'] ) {
				return new WP_Error( 'eolas_no_voice', __( 'Voice messages are turned off.', 'eolas-cloud-chatbot' ), array( 'status' => 400 ) );
			}
			$mime = strtolower( trim( explode( ';', (string) $request->get_param( 'mime' ) )[0] ) );
			// About 12 KB of base64 per second of Opus; allow generously for other codecs.
			$max = 300000 + (int) $settings['max_recording'] * 80000;
			if ( ! in_array( $mime, self::AUDIO_TYPES, true ) || strlen( $b64 ) > $max || ! preg_match( '/^[A-Za-z0-9+\/]+={0,2}$/D', $b64 ) ) {
				return new WP_Error( 'eolas_bad_audio', __( 'That recording could not be used. Please try again.', 'eolas-cloud-chatbot' ), array( 'status' => 400 ) );
			}
			$audio = array(
				'data' => $b64,
				'mime' => $mime,
			);
			$mode  = 'voice';
		} else {
			$message = trim( sanitize_textarea_field( (string) $request->get_param( 'message' ) ) );
			if ( '' === $message ) {
				return new WP_Error( 'eolas_empty', __( 'Please type a message.', 'eolas-cloud-chatbot' ), array( 'status' => 400 ) );
			}
			if ( mb_strlen( $message ) > (int) $settings['max_length'] ) {
				/* translators: %d: maximum characters */
				return new WP_Error( 'eolas_too_long', sprintf( __( 'Please keep messages under %d characters.', 'eolas-cloud-chatbot' ), (int) $settings['max_length'] ), array( 'status' => 400 ) );
			}
			$mode = 'text';
		}
		$page_id = absint( $request->get_param( 'page_id' ) );
		// Built once connected, when the workflow has said whether it can search the site.
		$inputs = function ( $has_search ) use ( $settings, $request, $mode, $message ) {
			return array( 'message' => $message ) + self::inputs( $settings, $request, $mode, $has_search );
		};
		$search = function ( $query ) use ( $settings, $page_id ) {
			return Eolas_Chatbot_Knowledge::search_text( $settings, $query, $page_id );
		};

		self::start_stream( (int) $settings['timeout'] );
		$emit = function ( array $event ) {
			echo wp_json_encode( $event ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON lines.
			if ( connection_aborted() ) {
				throw new Exception( 'aborted' );
			}
			flush();
		};
		try {
			$client->run_turn( $inputs, $audio, $emit, $search );
			$emit( array( 'type' => 'done' ) );
		} catch ( Throwable $e ) {
			if ( 'aborted' !== $e->getMessage() ) {
				Eolas_Chatbot_Client::log( $e->getMessage() );
				// Connection problems name the server and the keys: visitors get a plain message, the owner "Test connection" and the log.
				$message = $e instanceof Eolas_Chatbot_Visitor_Exception ? $e->getMessage() : __( 'Sorry, the assistant could not answer right now. Please try again.', 'eolas-cloud-chatbot' );
				echo wp_json_encode( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					array(
						'type'    => 'error',
						'message' => $message,
					)
				) . "\n";
				flush();
			}
		}
		exit;
	}

	/** POST /call — start a live voice call from the browser. */
	public static function call( WP_REST_Request $request ) {
		$settings = Eolas_Chatbot::settings();
		if ( empty( $settings['live_calls'] ) ) {
			return new WP_Error( 'eolas_no_calls', __( 'Live calls are turned off.', 'eolas-cloud-chatbot' ), array( 'status' => 400 ) );
		}
		// A call can last minutes, so each visitor gets a fifth as many calls as messages.
		$client = self::guard( $request, $settings, 'c_', 0.2 );
		if ( is_wp_error( $client ) ) {
			return $client;
		}
		$failed  = new WP_Error( 'eolas_call_failed', __( 'The call could not be started. Please try again later.', 'eolas-cloud-chatbot' ), array( 'status' => 503 ) );
		$support = $client->support();
		if ( ! $support || ! $support['once'] ) {
			return $failed; // Unreachable, or it can't keep the assistant's instructions from the caller.
		}
		$inputs          = self::inputs( $settings, $request, 'call', $support['search'] );
		$inputs['speak'] = 'false';
		// Not used in a call.
		unset( $inputs['reply_length'], $inputs['tts_provider'], $inputs['tts_voice'], $inputs['tts_model'], $inputs['tts_instructions'] );
		try {
			$session = $client->browser_session( $inputs );
		} catch ( Exception $e ) {
			Eolas_Chatbot_Client::log( $e->getMessage() );
			return $failed;
		}
		$session['maxSeconds'] = 60 * (int) $settings['call_max_minutes'];
		return rest_ensure_response( $session );
	}

	/** POST /search — { session_id, query, page_id }: answers search_site during a live call. */
	public static function search( WP_REST_Request $request ) {
		$settings = Eolas_Chatbot::settings();
		if ( empty( $settings['live_calls'] ) || empty( $settings['index_enabled'] ) ) {
			return new WP_Error( 'eolas_no_search', __( 'Site search is not available.', 'eolas-cloud-chatbot' ), array( 'status' => 400 ) );
		}
		$client = self::guard( $request, $settings, 's_', 4 );
		if ( is_wp_error( $client ) ) {
			return $client;
		}
		$query = sanitize_text_field( wp_html_excerpt( (string) $request->get_param( 'query' ), 300, '' ) );
		return rest_ensure_response( array( 'text' => Eolas_Chatbot_Knowledge::search_text( $settings, $query, absint( $request->get_param( 'page_id' ) ) ) ) );
	}

	/** Send headers for a streamed NDJSON answer and switch off every output buffer. */
	private static function start_stream( $timeout ) {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( max( 30, $timeout + 30 ) ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}
		ignore_user_abort( true );
		if ( function_exists( 'apache_setenv' ) ) {
			apache_setenv( 'no-gzip', '1' );
		}
		ini_set( 'zlib.output_compression', '0' ); // phpcs:ignore WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- only this response, which is streamed.
		ini_set( 'implicit_flush', '1' ); // phpcs:ignore WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- only this response, which is streamed.
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		status_header( 200 );
		header( 'Content-Type: application/x-ndjson; charset=utf-8' );
		header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		header( 'X-Accel-Buffering: no' );
		header( 'X-Content-Type-Options: nosniff' );
		nocache_headers();
		// Some proxies wait for a first chunk before streaming; a padded line starts the stream.
		echo wp_json_encode(
			array(
				'type' => 'open',
				'pad'  => str_repeat( ' ', 2048 ),
			)
		) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		flush();
	}
}

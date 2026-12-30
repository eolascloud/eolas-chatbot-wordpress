<?php
/**
 * What common plugins add to the site index: WooCommerce products and store
 * details, SEO descriptions and noindex flags, Advanced Custom Fields, The Events
 * Calendar, Easy Digital Downloads, and WPML/Polylang languages.
 *
 * Every integration is detected at runtime and can be switched off in
 * Settings → Eolas Cloud Chatbot → Site knowledge.
 *
 * @package Eolas_Chatbot
 */

defined( 'ABSPATH' ) || exit;

class Eolas_Chatbot_Integrations {

	/** id => [label, description, active?] for every integration this site can use. */
	public static function available() {
		$all = array(
			'woocommerce' => array(
				'WooCommerce',
				__( 'Product prices, sales, stock, SKUs, attributes, variations and ratings; store address, shipping zones and costs, payment methods and store pages. Hidden products are never indexed.', 'eolas-cloud-chatbot' ),
				class_exists( 'WooCommerce' ),
			),
			'seo'         => array(
				self::seo_plugin_name() ? self::seo_plugin_name() : __( 'SEO plugin', 'eolas-cloud-chatbot' ),
				__( 'Uses each page\'s meta description as its summary and skips pages set to noindex.', 'eolas-cloud-chatbot' ),
				(bool) self::seo_plugin_name(),
			),
			'acf'         => array(
				'Advanced Custom Fields',
				__( 'Adds custom fields to each entry. Reading pages as visitors see them only adds values shown on the page; Editor content only adds every field, so switch this off if some are private.', 'eolas-cloud-chatbot' ),
				function_exists( 'get_field_objects' ),
			),
			'events'      => array(
				'The Events Calendar',
				__( 'Adds event dates, venue and cost.', 'eolas-cloud-chatbot' ),
				function_exists( 'tribe_get_start_date' ),
			),
			'edd'         => array(
				'Easy Digital Downloads',
				__( 'Adds download prices.', 'eolas-cloud-chatbot' ),
				function_exists( 'edd_get_download_price' ),
			),
			'language'    => array(
				function_exists( 'pll_get_post_language' ) ? 'Polylang' : 'WPML',
				__( 'Tags each entry with its language so the assistant links pages in the visitor\'s language.', 'eolas-cloud-chatbot' ),
				function_exists( 'pll_get_post_language' ) || defined( 'ICL_SITEPRESS_VERSION' ),
			),
		);
		return array_filter(
			$all,
			function ( $item ) {
				return $item[2];
			}
		);
	}

	/** Integrations switched on in the settings (and present on the site). */
	public static function enabled( array $settings ) {
		$on = isset( $settings['index_integrations'] ) && is_array( $settings['index_integrations'] ) ? $settings['index_integrations'] : array();
		return array_values( array_intersect( $on, array_keys( self::available() ) ) );
	}

	private static function seo_plugin_name() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'Yoast SEO';
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			return 'Rank Math';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return 'SEOPress';
		}
		if ( defined( 'SITESEO_VERSION' ) ) {
			return 'SiteSEO';
		}
		return '';
	}

	/**
	 * Whether a post must stay out of the index: hidden WooCommerce products,
	 * and pages an SEO plugin marks noindex. Returns a short reason or ''.
	 */
	public static function skip_reason( WP_Post $post, array $enabled ) {
		if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post );
			// Hidden products are private (custom orders and the like), whatever the settings.
			if ( $product && 'hidden' === $product->get_catalog_visibility() ) {
				return 'hidden product';
			}
		}
		if ( in_array( 'seo', $enabled, true ) && self::seo_noindex( $post->ID ) ) {
			return 'noindex';
		}
		return '';
	}

	private static function seo_noindex( $id ) {
		if ( defined( 'WPSEO_VERSION' ) && '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			return true;
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$robots = get_post_meta( $id, 'rank_math_robots', true );
			if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
				return true;
			}
		}
		if ( defined( 'SEOPRESS_VERSION' ) && 'yes' === get_post_meta( $id, '_seopress_robots_index', true ) ) {
			return true;
		}
		if ( defined( 'SITESEO_VERSION' ) && 'yes' === get_post_meta( $id, '_siteseo_robots_index', true ) ) {
			return true;
		}
		if ( defined( 'AIOSEO_VERSION' ) && function_exists( 'aioseo' ) ) {
			try {
				$meta = aioseo()->meta->metaData->getMetaData( get_post( $id ) );
				if ( $meta && ! empty( $meta->robots_noindex ) && empty( $meta->robots_default ) ) {
					return true;
				}
			} catch ( Throwable $e ) {
				unset( $e );
			}
		}
		return false;
	}

	/** The SEO meta description, if an SEO plugin has one. */
	public static function seo_description( $id ) {
		$keys = array(
			'WPSEO_VERSION'     => '_yoast_wpseo_metadesc',
			'RANK_MATH_VERSION' => 'rank_math_description',
			'SEOPRESS_VERSION'  => '_seopress_titles_desc',
			'SITESEO_VERSION'   => '_siteseo_titles_desc',
			'AIOSEO_VERSION'    => '_aioseo_description',
		);
		foreach ( $keys as $constant => $key ) {
			if ( defined( $constant ) ) {
				$value = trim( wp_strip_all_tags( (string) get_post_meta( $id, $key, true ) ) );
				// Plugins allow variables like %%title%%; those aren't useful here.
				if ( $value && false === strpos( $value, '%%' ) && false === strpos( $value, '#' ) ) {
					return $value;
				}
			}
		}
		return '';
	}

	/**
	 * Extra facts about a post from the enabled integrations, one per line.
	 *
	 * $visible is the page's text as visitors see it, or null when it wasn't read that way.
	 * Custom fields often hold internal notes, so with it only values shown on the page are used.
	 */
	public static function post_facts( WP_Post $post, array $enabled, $visible = null ) {
		$facts = array();
		if ( in_array( 'woocommerce', $enabled, true ) && 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$facts = array_merge( $facts, self::product_facts( wc_get_product( $post ) ) );
		}
		if ( in_array( 'events', $enabled, true ) && function_exists( 'tribe_get_start_date' ) && 'tribe_events' === $post->post_type ) {
			$when = tribe_get_start_date( $post, true ) . ( function_exists( 'tribe_get_end_date' ) ? ' – ' . tribe_get_end_date( $post, true ) : '' );
			$facts[] = 'When: ' . wp_strip_all_tags( $when );
			if ( function_exists( 'tribe_get_venue' ) && tribe_get_venue( $post ) ) {
				$facts[] = 'Venue: ' . wp_strip_all_tags( tribe_get_venue( $post ) );
			}
			if ( function_exists( 'tribe_get_cost' ) && tribe_get_cost( $post, true ) ) {
				$facts[] = 'Cost: ' . wp_strip_all_tags( tribe_get_cost( $post, true ) );
			}
		}
		if ( in_array( 'edd', $enabled, true ) && 'download' === $post->post_type && function_exists( 'edd_price' ) ) {
			$facts[] = 'Price: ' . html_entity_decode( wp_strip_all_tags( edd_price( $post->ID, false ) ) );
		}
		if ( in_array( 'acf', $enabled, true ) && function_exists( 'get_field_objects' ) ) {
			$fields = get_field_objects( $post->ID );
			$shown  = null === $visible ? null : self::flat( $visible );
			foreach ( is_array( $fields ) ? $fields : array() as $field ) {
				// Never public, whatever the page shows: passwords, and accounts (names and email addresses).
				if ( in_array( isset( $field['type'] ) ? $field['type'] : '', array( 'password', 'user' ), true ) ) {
					continue;
				}
				$value = isset( $field['value'] ) ? $field['value'] : '';
				if ( is_array( $value ) ) {
					$value = implode( ', ', array_filter( array_map( array( __CLASS__, 'scalar' ), $value ) ) );
				}
				$value = trim( wp_strip_all_tags( (string) self::scalar( $value ) ) );
				if ( null !== $shown && ( '' === $value || false === strpos( $shown, self::flat( $value ) ) ) ) {
					continue;
				}
				if ( '' !== $value && ! empty( $field['label'] ) ) {
					$facts[] = $field['label'] . ': ' . wp_html_excerpt( $value, 300, '…' );
				}
			}
		}
		if ( in_array( 'language', $enabled, true ) ) {
			$lang = '';
			if ( function_exists( 'pll_get_post_language' ) ) {
				$lang = pll_get_post_language( $post->ID, 'name' );
			} elseif ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
				$details = apply_filters( 'wpml_post_language_details', null, $post->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
				$lang    = is_array( $details ) && ! empty( $details['display_name'] ) ? $details['display_name'] : '';
			}
			if ( $lang ) {
				$facts[] = 'Language: ' . $lang;
			}
		}
		return $facts;
	}

	/** Lower case with single spaces, to compare a field with the page's text. */
	private static function flat( $text ) {
		$text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
		return trim( mb_strtolower( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ), 'UTF-8' ) );
	}

	/** Whether the shop shows how many are left (WooCommerce → Settings → Products → Inventory). */
	private static function shows_stock_count( $product ) {
		$format = get_option( 'woocommerce_stock_format', '' );
		if ( 'no_amount' === $format ) {
			return false;
		}
		return 'low_amount' !== $format || ! function_exists( 'wc_get_low_stock_amount' ) || $product->get_stock_quantity() <= wc_get_low_stock_amount( $product );
	}

	private static function scalar( $value ) {
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}
		if ( $value instanceof WP_Post ) {
			return get_the_title( $value );
		}
		if ( is_array( $value ) && isset( $value['title'] ) ) {
			return (string) $value['title'];
		}
		return '';
	}

	private static function money( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/** Price, stock, SKU, attributes, variations, terms and rating for one product. */
	private static function product_facts( $product ) {
		if ( ! $product ) {
			return array();
		}
		$facts = array();
		$price = html_entity_decode( wp_strip_all_tags( $product->get_price_html() ), ENT_QUOTES, 'UTF-8' );
		$price = trim( preg_replace( '/\s+/', ' ', $price ) );
		if ( $price ) {
			$facts[] = 'Price: ' . $price . ( $product->is_on_sale() && $product->get_regular_price() ? ' (on sale, usually ' . self::money( $product->get_regular_price() ) . ')' : '' );
		}
		$stock = array(
			'instock'     => 'In stock',
			'outofstock'  => 'Out of stock',
			'onbackorder' => 'Available on backorder',
		);
		$status = $product->get_stock_status();
		if ( isset( $stock[ $status ] ) ) {
			$facts[] = 'Availability: ' . $stock[ $status ] . ( $product->managing_stock() && 'instock' === $status && null !== $product->get_stock_quantity() && self::shows_stock_count( $product ) ? ' (' . (int) $product->get_stock_quantity() . ' left)' : '' );
		}
		if ( $product->get_sku() ) {
			$facts[] = 'SKU: ' . $product->get_sku();
		}
		foreach ( array(
			'product_cat'   => 'Categories',
			'product_tag'   => 'Tags',
			'product_brand' => 'Brand',
		) as $taxonomy => $label ) {
			$terms = taxonomy_exists( $taxonomy ) ? wp_get_post_terms( $product->get_id(), $taxonomy, array( 'fields' => 'names' ) ) : array();
			if ( $terms && ! is_wp_error( $terms ) ) {
				$facts[] = $label . ': ' . implode( ', ', $terms );
			}
		}
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! is_object( $attribute ) || ! $attribute->get_visible() ) {
				continue;
			}
			$values = $attribute->is_taxonomy()
				? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
				: $attribute->get_options();
			if ( $values ) {
				$facts[] = wc_attribute_label( $attribute->get_name() ) . ': ' . implode( ', ', array_map( 'strval', $values ) );
			}
		}
		if ( $product->is_type( 'variable' ) ) {
			$lines = array();
			foreach ( array_slice( $product->get_available_variations(), 0, 12 ) as $variation ) {
				$attrs = array_filter( array_map( 'strval', (array) $variation['attributes'] ) );
				$lines[] = ( $attrs ? implode( ' / ', $attrs ) : '#' . $variation['variation_id'] ) . ' ' . self::money( $variation['display_price'] ) . ( empty( $variation['is_in_stock'] ) ? ' (out of stock)' : '' );
			}
			if ( $lines ) {
				$facts[] = 'Options: ' . implode( '; ', $lines );
			}
		}
		if ( $product->get_review_count() > 0 ) {
			$facts[] = sprintf( 'Rating: %.1f/5 from %d review(s)', $product->get_average_rating(), $product->get_review_count() );
		}
		$dims = array_filter( array( $product->get_length(), $product->get_width(), $product->get_height() ) );
		if ( count( $dims ) === 3 ) {
			$facts[] = 'Size: ' . implode( ' × ', $dims ) . ' ' . get_option( 'woocommerce_dimension_unit' );
		}
		if ( $product->get_weight() ) {
			$facts[] = 'Weight: ' . $product->get_weight() . ' ' . get_option( 'woocommerce_weight_unit' );
		}
		return $facts;
	}

	/** Site-wide facts from integrations (WooCommerce store details), cached for an hour. */
	public static function site_facts( array $enabled ) {
		if ( ! in_array( 'woocommerce', $enabled, true ) || ! function_exists( 'WC' ) ) {
			return '';
		}
		$cached = get_transient( 'eolas_chatbot_store_facts' );
		if ( false !== $cached ) {
			return $cached;
		}
		$lines   = array();
		$address = array_filter(
			array(
				get_option( 'woocommerce_store_address' ),
				get_option( 'woocommerce_store_address_2' ),
				get_option( 'woocommerce_store_city' ),
				get_option( 'woocommerce_store_postcode' ),
			)
		);
		$country = get_option( 'woocommerce_default_country' );
		if ( $country && WC()->countries ) {
			list( $code ) = explode( ':', $country );
			$countries    = WC()->countries->get_countries();
			$address[]    = isset( $countries[ $code ] ) ? $countries[ $code ] : $code;
		}
		if ( $address ) {
			$lines[] = 'Store location: ' . implode( ', ', $address );
		}
		$lines[] = 'Currency: ' . get_woocommerce_currency() . ' (' . html_entity_decode( get_woocommerce_currency_symbol() ) . ')';

		if ( class_exists( 'WC_Shipping_Zones' ) ) {
			$zones   = WC_Shipping_Zones::get_zones();
			$zones[] = array(
				'zone_name'               => __( 'Everywhere else', 'eolas-cloud-chatbot' ),
				'formatted_zone_location' => '',
				'shipping_methods'        => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ),
			);
			foreach ( $zones as $zone ) {
				$methods = array();
				foreach ( $zone['shipping_methods'] as $method ) {
					if ( isset( $method->enabled ) && 'yes' !== $method->enabled ) {
						continue;
					}
					$text = $method->get_title();
					if ( 'free_shipping' === $method->id ) {
						$min  = $method->get_option( 'min_amount' );
						$text .= $min ? ' (orders over ' . self::money( $min ) . ')' : ' (free)';
					} elseif ( in_array( $method->id, array( 'flat_rate', 'local_pickup' ), true ) ) {
						$cost  = $method->get_option( 'cost' );
						$text .= is_numeric( $cost ) ? ' (' . self::money( $cost ) . ')' : ( $cost ? ' (' . $cost . ')' : '' );
					}
					$methods[] = $text;
				}
				$where = trim( $zone['zone_name'] . ( ! empty( $zone['formatted_zone_location'] ) && $zone['formatted_zone_location'] !== $zone['zone_name'] ? ' (' . wp_strip_all_tags( $zone['formatted_zone_location'] ) . ')' : '' ) );
				$lines[] = 'Shipping to ' . $where . ': ' . ( $methods ? implode( ', ', $methods ) : __( 'not available', 'eolas-cloud-chatbot' ) );
			}
		}
		if ( WC()->payment_gateways() ) {
			$gateways = array();
			foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
				if ( 'yes' === $gateway->enabled ) {
					$gateways[] = wp_strip_all_tags( $gateway->get_title() );
				}
			}
			if ( $gateways ) {
				$lines[] = 'Payment methods: ' . implode( ', ', array_unique( $gateways ) );
			}
		}
		$pages = array();
		foreach ( array(
			'shop'      => 'Shop',
			'cart'      => 'Cart',
			'checkout'  => 'Checkout',
			'myaccount' => 'My account',
			'terms'     => 'Terms',
		) as $page => $label ) {
			$url = wc_get_page_permalink( $page );
			if ( $url && wc_get_page_id( $page ) > 0 ) {
				$pages[] = $label . ': ' . $url;
			}
		}
		if ( $pages ) {
			$lines[] = 'Store pages: ' . implode( ' · ', $pages );
		}
		$text = implode( "\n", $lines );
		set_transient( 'eolas_chatbot_store_facts', $text, HOUR_IN_SECONDS );
		return $text;
	}
}

<?php
/**
 * Plugin Name:       Eolas Cloud Chatbot
 * Plugin URI:        https://eolas.cloud
 * Description:       A fully customizable text and voice chatbot for your site, powered by an Eolas Cloud workflow.
 * Version:           1.0.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Eolas Cloud
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eolas-cloud-chatbot
 *
 * @package Eolas_Chatbot
 */

defined( 'ABSPATH' ) || exit;

define( 'EOLAS_CHATBOT_VERSION', '1.0.3' );
define( 'EOLAS_CHATBOT_FILE', __FILE__ );
define( 'EOLAS_CHATBOT_DIR', plugin_dir_path( __FILE__ ) );
define( 'EOLAS_CHATBOT_URL', plugin_dir_url( __FILE__ ) );

// The Eolas Cloud workflow SDK for PHP, under its own namespace so it never clashes with another plugin's copy.
spl_autoload_register(
	function ( $class_name ) {
		$prefix = 'EolasChatbot\\WorkflowSdk\\';
		if ( 0 === strpos( $class_name, $prefix ) ) {
			require_once EOLAS_CHATBOT_DIR . 'includes/vendor/eolas-workflow-sdk/' . substr( $class_name, strlen( $prefix ) ) . '.php';
		}
	}
);
require_once EOLAS_CHATBOT_DIR . 'includes/class-eolas-chatbot-client.php';
require_once EOLAS_CHATBOT_DIR . 'includes/class-eolas-chatbot-integrations.php';
require_once EOLAS_CHATBOT_DIR . 'includes/class-eolas-chatbot-knowledge.php';
require_once EOLAS_CHATBOT_DIR . 'includes/class-eolas-chatbot-admin.php';
require_once EOLAS_CHATBOT_DIR . 'includes/class-eolas-chatbot-rest.php';
require_once EOLAS_CHATBOT_DIR . 'includes/class-eolas-chatbot-frontend.php';

/**
 * Settings: one option, `eolas_chatbot_settings`.
 */
final class Eolas_Chatbot {

	const OPTION = 'eolas_chatbot_settings';

	/** The daily task that deletes old conversations in Eolas Cloud, and the option with its last result. */
	const CLEANUP_HOOK   = 'eolas_chatbot_cleanup';
	const CLEANUP_OPTION = 'eolas_chatbot_last_cleanup';

	/** The plugin's file when it was called "Eolas Chatbot". Both use the same settings. */
	const OLD_PLUGIN = 'eolas-chatbot/eolas-chatbot.php';

	/** Eolas Cloud's workflow server. */
	const CLOUD_URL = 'https://api.eolas.cloud';

	/** Every setting and its default. */
	public static function defaults() {
		return array(
			// Connection (the first three are required).
			'workflow_url'     => self::CLOUD_URL,
			'public_key'       => '',
			'private_key'      => '',
			'verify_ssl'       => 1,
			'timeout'          => 90,

			// Assistant.
			'bot_name'         => __( 'Assistant', 'eolas-cloud-chatbot' ),
			'instructions'     => __( 'You help visitors of this website find products, information and answers. Be friendly, clear and honest.', 'eolas-cloud-chatbot' ),
			'knowledge'        => '',
			'knowledge_mode'   => 'search',
			'contact'          => '',
			'language'         => '',
			'reply_length'     => 'medium',
			'history_turns'    => 12,
			'include_page'     => 1,
			'welcome_message'  => __( 'Hi there! 👋 How can I help you today?', 'eolas-cloud-chatbot' ),
			'suggestions'      => '',
			'placeholder'      => __( 'Type your message…', 'eolas-cloud-chatbot' ),

			// Appearance.
			'display'          => 'floating',
			'position'         => 'right',
			'theme'            => 'light',
			'primary_color'    => '#4f46e5',
			'primary_text'     => '#ffffff',
			'background_color' => '#ffffff',
			'bot_bubble'       => '#f1f3f7',
			'bot_text'         => '#1f2430',
			'user_bubble'      => '',
			'user_text'        => '',
			'dark_background'  => '#16181d',
			'dark_bubble'      => '#23262e',
			'dark_text'        => '#e8eaef',
			'layout'           => 'popup',
			'allow_expand'     => 1,
			'header_style'     => 'solid',
			'header_title'     => '',
			'header_subtitle'  => __( 'Usually replies in a few seconds', 'eolas-cloud-chatbot' ),
			'show_status_dot'  => 1,
			'avatar_url'       => '',
			'avatar_shape'     => 'circle',
			'bubble_style'     => 'rounded',
			'density'          => 'comfortable',
			'text_size'        => 'medium',
			'show_timestamps'  => 0,
			'show_copy'        => 1,
			'show_new_chat'    => 1,
			'launcher_icon'    => 'chat',
			'launcher_image'   => '',
			'launcher_label'   => '',
			'launcher_shape'   => 'circle',
			'launcher_size'    => 58,
			'width'            => 380,
			'height'           => 600,
			'radius'           => 16,
			'offset_x'         => 20,
			'offset_y'         => 20,
			'font'             => 'inherit',
			'show_branding'    => 0, // Only when the site owner turns it on (WordPress.org guideline 10).
			'branding_text'    => '',
			'branding_url'     => '',
			'custom_css'       => '',
			'teaser_text'      => '',
			'teaser_delay'     => 4,
			'suggestions_mode' => 'start',
			'sound'            => 0,

			// Voice.
			'voice_input'      => 1,
			'speak_replies'    => 'voice',
			'tts_provider'     => 'openai',
			'tts_voice'        => 'coral',
			'tts_model'        => 'gpt-4o-mini-tts',
			'tts_instructions' => __( 'Warm, friendly and clear, like a helpful shop assistant.', 'eolas-cloud-chatbot' ),
			'max_recording'    => 60,
			'live_calls'       => 1,
			'call_max_minutes' => 10,

			// Site knowledge (Eolas_Chatbot_Knowledge).
			'index_enabled'      => 1,
			'index_post_types'   => array( 'page', 'post', 'product', 'tribe_events', 'download' ),
			'index_taxonomies'   => array( 'category', 'product_cat' ),
			'index_integrations' => array( 'woocommerce', 'seo', 'acf', 'events', 'edd', 'language' ),
			'index_source'       => 'rendered',
			'index_chars'        => 3000,
			'index_results'      => 4,
			'index_directory'    => 1,
			'index_auto'         => 1,

			// Behaviour and privacy.
			'show_on'          => 'all',
			'page_ids'         => '',
			'hide_mobile'      => 0,
			'hide_logged_in'   => 0,
			'auto_open'        => 0,
			'rate_limit'       => 30,
			'site_limit'       => 500,
			'max_length'       => 1000,
			'remember_chat'    => 1,
			'retention_days'   => 30,
			'require_consent'  => 0,
			'consent_text'     => __( 'I agree that my messages are processed to answer my questions.', 'eolas-cloud-chatbot' ),
			'privacy_notice'   => '',
		);
	}

	/** Saved settings merged over the defaults. */
	public static function settings() {
		$saved    = get_option( self::OPTION, array() );
		$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		if ( '' === trim( (string) $settings['workflow_url'] ) ) {
			$settings['workflow_url'] = self::CLOUD_URL;
		}
		return $settings;
	}

	public static function init() {
		Eolas_Chatbot_Knowledge::init();
		Eolas_Chatbot_Admin::init();
		Eolas_Chatbot_Rest::init();
		Eolas_Chatbot_Frontend::init();
		add_action( self::CLEANUP_HOOK, array( __CLASS__, 'clean_up' ) );
		add_action( 'init', array( __CLASS__, 'schedule_cleanup' ) );
		add_action( 'pre_uninstall_plugin', array( __CLASS__, 'keep_settings' ) );
	}

	/** Deleting the old copy ("Eolas Chatbot") runs its uninstall.php, which deletes the settings this one uses: put them back. */
	public static function keep_settings( $plugin ) {
		if ( self::OLD_PLUGIN !== $plugin ) {
			return;
		}
		$kept = array();
		foreach ( array( self::OPTION, self::CLEANUP_OPTION, 'eolas_chatbot_index', 'eolas_chatbot_index_new', 'eolas_chatbot_exclude' ) as $name ) {
			$value = get_option( $name, null );
			if ( null !== $value ) {
				$kept[ $name ] = $value;
			}
		}
		add_action(
			'shutdown',
			function () use ( $kept ) {
				foreach ( $kept as $name => $value ) {
					update_option( $name, $value, false );
				}
			}
		);
	}

	/** Whether old conversations should be deleted: "Delete conversations in Eolas Cloud after" isn't 0. */
	private static function wants_cleanup( array $settings ) {
		return (int) $settings['retention_days'] > 0 && ( new Eolas_Chatbot_Client( $settings ) )->is_configured();
	}

	/** Plan the daily clean-up when it's wanted and not planned yet. */
	public static function schedule_cleanup() {
		if ( wp_next_scheduled( self::CLEANUP_HOOK ) || ! self::wants_cleanup( self::settings() ) ) {
			return;
		}
		// Within two hours, at a minute that differs per site. Two requests at once pick the
		// same second, so WordPress keeps a single task.
		$hour = (int) ( floor( time() / HOUR_IN_SECONDS ) + 1 ) * HOUR_IN_SECONDS;
		wp_schedule_event( $hour + abs( crc32( home_url() ) ) % HOUR_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
	}

	/** The daily task. Its result is shown under the setting. */
	public static function clean_up() {
		$settings = self::settings();
		if ( ! self::wants_cleanup( $settings ) ) {
			wp_unschedule_hook( self::CLEANUP_HOOK ); // Planned again when the setting is turned back on.
			return;
		}
		$result = array(
			'time'    => time(),
			'deleted' => 0,
			'error'   => '',
		);
		try {
			$result['deleted'] = ( new Eolas_Chatbot_Client( $settings ) )->clean_up( (int) $settings['retention_days'] );
		} catch ( Exception $e ) {
			$result['error'] = $e->getMessage() ? $e->getMessage() : __( 'The run failed. Open it in Eolas Cloud to see why.', 'eolas-cloud-chatbot' );
		}
		update_option( self::CLEANUP_OPTION, $result, false );
	}
}

add_action( 'plugins_loaded', array( 'Eolas_Chatbot', 'init' ) );

register_activation_hook(
	__FILE__,
	function () {
		add_option( Eolas_Chatbot::OPTION, Eolas_Chatbot::defaults(), '', false );
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		wp_unschedule_hook( Eolas_Chatbot::CLEANUP_HOOK );
	}
);

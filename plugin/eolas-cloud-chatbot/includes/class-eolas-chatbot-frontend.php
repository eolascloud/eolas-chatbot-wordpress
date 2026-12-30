<?php
/**
 * Puts the chat on the site: the floating button, the [eolas_chatbot] shortcode,
 * and the browser configuration (which never includes the keys).
 *
 * @package Eolas_Chatbot
 */

defined( 'ABSPATH' ) || exit;

class Eolas_Chatbot_Frontend {

	/** @var bool Whether the shortcode was used on this page. */
	private static $embedded = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ) );
		add_shortcode( 'eolas_chatbot', array( __CLASS__, 'shortcode' ) );
	}

	/** Settings the browser needs. Keys and the private key are never included. */
	public static function public_config( array $s ) {
		$suggestions = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $s['suggestions'] ) ) ) );
		return array(
			'restUrl'        => esc_url_raw( rest_url( Eolas_Chatbot_Rest::NS . '/' ) ),
			'cssUrl'         => EOLAS_CHATBOT_URL . 'assets/widget.css?ver=' . EOLAS_CHATBOT_VERSION,
			'sdkUrl'         => EOLAS_CHATBOT_URL . 'assets/vendor/eolas-workflow-sdk.js?ver=' . EOLAS_CHATBOT_VERSION,
			'pageId'         => is_singular() ? get_queried_object_id() : 0,
			'botName'        => $s['bot_name'],
			'title'          => $s['header_title'] ? $s['header_title'] : $s['bot_name'],
			'subtitle'       => $s['header_subtitle'],
			'avatar'         => $s['avatar_url'],
			'welcome'        => $s['welcome_message'],
			'suggestions'    => array_slice( $suggestions, 0, 6 ),
			'placeholder'    => $s['placeholder'],
			'position'       => $s['position'],
			'theme'          => $s['theme'],
			'colors'         => array(
				'primary'     => $s['primary_color'],
				'primaryText' => $s['primary_text'],
				'background'  => $s['background_color'],
				'botBubble'   => $s['bot_bubble'],
				'botText'     => $s['bot_text'],
				'userBubble'  => $s['user_bubble'],
				'userText'    => $s['user_text'],
				'darkBg'      => $s['dark_background'],
				'darkBubble'  => $s['dark_bubble'],
				'darkText'    => $s['dark_text'],
			),
			'layout'          => $s['layout'],
			'allowExpand'     => (bool) $s['allow_expand'],
			'headerStyle'     => $s['header_style'],
			'statusDot'       => (bool) $s['show_status_dot'],
			'avatarShape'     => $s['avatar_shape'],
			'bubbleStyle'     => $s['bubble_style'],
			'density'         => $s['density'],
			'textSize'        => $s['text_size'],
			'timestamps'      => (bool) $s['show_timestamps'],
			'copyButton'      => (bool) $s['show_copy'],
			'newChatButton'   => (bool) $s['show_new_chat'],
			'suggestionsMode' => $s['suggestions_mode'],
			'teaser'          => $s['teaser_text'],
			'teaserDelay'     => (int) $s['teaser_delay'],
			'sound'           => (bool) $s['sound'],
			'brandingText'    => $s['branding_text'],
			'brandingUrl'     => $s['branding_url'],
			'launcherIcon'   => $s['launcher_icon'],
			'launcherImage'  => $s['launcher_image'],
			'launcherLabel'  => $s['launcher_label'],
			'launcherShape'  => $s['launcher_shape'],
			'launcherSize'   => (int) $s['launcher_size'],
			'width'          => (int) $s['width'],
			'height'         => (int) $s['height'],
			'radius'         => (int) $s['radius'],
			'offsetX'        => (int) $s['offset_x'],
			'offsetY'        => (int) $s['offset_y'],
			'font'           => $s['font'],
			'branding'       => (bool) $s['show_branding'],
			'customCss'      => $s['custom_css'],
			'voiceInput'     => (bool) $s['voice_input'],
			'speakReplies'   => $s['speak_replies'],
			'liveCalls'      => (bool) $s['live_calls'],
			'maxRecording'   => (int) $s['max_recording'],
			'maxLength'      => (int) $s['max_length'],
			'autoOpen'       => (int) $s['auto_open'],
			'rememberChat'   => (bool) $s['remember_chat'],
			'requireConsent' => (bool) $s['require_consent'],
			'consentText'    => $s['consent_text'],
			'privacyNotice'  => $s['privacy_notice'],
			'hideMobile'     => (bool) $s['hide_mobile'],
			'i18n'           => array(
				'open'          => __( 'Open chat', 'eolas-cloud-chatbot' ),
				'close'         => __( 'Close chat', 'eolas-cloud-chatbot' ),
				'send'          => __( 'Send', 'eolas-cloud-chatbot' ),
				'record'        => __( 'Record a voice message', 'eolas-cloud-chatbot' ),
				'stopRecording' => __( 'Stop and send', 'eolas-cloud-chatbot' ),
				'cancel'        => __( 'Cancel', 'eolas-cloud-chatbot' ),
				'recording'     => __( 'Recording…', 'eolas-cloud-chatbot' ),
				'transcribing'  => __( 'Voice message', 'eolas-cloud-chatbot' ),
				'newChat'       => __( 'Start a new conversation', 'eolas-cloud-chatbot' ),
				'speakOn'       => __( 'Read replies aloud', 'eolas-cloud-chatbot' ),
				'speakOff'      => __( 'Stop reading replies aloud', 'eolas-cloud-chatbot' ),
				'play'          => __( 'Play', 'eolas-cloud-chatbot' ),
				'copy'          => __( 'Copy', 'eolas-cloud-chatbot' ),
				'copied'        => __( 'Copied', 'eolas-cloud-chatbot' ),
				'retry'         => __( 'Try again', 'eolas-cloud-chatbot' ),
				'expand'        => __( 'Make the window bigger', 'eolas-cloud-chatbot' ),
				'shrink'        => __( 'Make the window smaller', 'eolas-cloud-chatbot' ),
				'newMessages'   => __( 'New messages', 'eolas-cloud-chatbot' ),
				'dismiss'       => __( 'Dismiss', 'eolas-cloud-chatbot' ),
				'searching'     => __( 'Looking that up…', 'eolas-cloud-chatbot' ),
				/* translators: %s: the assistant's name */
				'typing'        => __( '%s is typing…', 'eolas-cloud-chatbot' ),
				/* translators: %d: number of characters */
				'charsLeft'     => __( '%d characters left', 'eolas-cloud-chatbot' ),
				'micDenied'     => __( 'Allow microphone access to send voice messages.', 'eolas-cloud-chatbot' ),
				'micMissing'    => __( 'Voice needs a browser with microphone support over HTTPS.', 'eolas-cloud-chatbot' ),
				'error'         => __( 'Sorry, something went wrong. Please try again.', 'eolas-cloud-chatbot' ),
				'offline'       => __( 'You seem to be offline. Please check your connection.', 'eolas-cloud-chatbot' ),
				'agree'         => __( 'Agree and start', 'eolas-cloud-chatbot' ),
				'poweredBy'     => __( 'Powered by Eolas Cloud', 'eolas-cloud-chatbot' ),
				'call'          => __( 'Start a voice call', 'eolas-cloud-chatbot' ),
				'voiceCall'     => __( 'Voice call', 'eolas-cloud-chatbot' ),
				'endCall'       => __( 'End call', 'eolas-cloud-chatbot' ),
				'mute'          => __( 'Mute', 'eolas-cloud-chatbot' ),
				'unmute'        => __( 'Unmute', 'eolas-cloud-chatbot' ),
				'connecting'    => __( 'Connecting…', 'eolas-cloud-chatbot' ),
				'listening'     => __( 'Listening', 'eolas-cloud-chatbot' ),
				'userSpeaking'  => __( 'You\'re speaking', 'eolas-cloud-chatbot' ),
				'thinking'      => __( 'Thinking…', 'eolas-cloud-chatbot' ),
				'speaking'      => __( 'Speaking', 'eolas-cloud-chatbot' ),
				'callEnded'     => __( 'Call ended', 'eolas-cloud-chatbot' ),
				'callFailed'    => __( 'The call could not be started. Please try again later.', 'eolas-cloud-chatbot' ),
				'you'           => __( 'You', 'eolas-cloud-chatbot' ),
			),
		);
	}

	/** Whether the floating button belongs on the current page. */
	private static function floating_visible( array $s ) {
		if ( 'floating' !== $s['display'] ) {
			return false;
		}
		if ( $s['hide_logged_in'] && current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( 'all' === $s['show_on'] ) {
			return true;
		}
		$listed  = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $s['page_ids'] ) ) ) );
		$matches = false;
		$object  = get_queried_object();
		foreach ( $listed as $item ) {
			if ( ( 'front' === $item && is_front_page() )
				|| ( 'shop' === $item && function_exists( 'is_shop' ) && is_shop() )
				|| ( 'cart' === $item && function_exists( 'is_cart' ) && is_cart() )
				|| ( 'checkout' === $item && function_exists( 'is_checkout' ) && is_checkout() )
				|| ( ctype_digit( $item ) && is_singular() && (int) $item === get_queried_object_id() )
				|| ( $object instanceof WP_Post && $item === $object->post_name ) ) {
				$matches = true;
				break;
			}
		}
		return 'include' === $s['show_on'] ? $matches : ! $matches;
	}

	private static function ready() {
		$s = Eolas_Chatbot::settings();
		return ( new Eolas_Chatbot_Client( $s ) )->is_configured() ? $s : null;
	}

	public static function enqueue() {
		$s = self::ready();
		if ( ! $s ) {
			return;
		}
		wp_register_script( 'eolas-chatbot', EOLAS_CHATBOT_URL . 'assets/widget.js', array(), EOLAS_CHATBOT_VERSION, true );
		wp_localize_script( 'eolas-chatbot', 'EolasChatbotConfig', self::public_config( $s ) );
		if ( self::floating_visible( $s ) ) {
			wp_enqueue_script( 'eolas-chatbot' );
		}
	}

	/** [eolas_chatbot height="560"] — the chat inside the page. */
	public static function shortcode( $atts ) {
		$s = self::ready();
		if ( ! $s ) {
			return current_user_can( 'manage_options' ) ? '<p><em>' . esc_html__( 'Eolas Cloud Chatbot: add the workflow URL, public key and private key in Settings → Eolas Cloud Chatbot.', 'eolas-cloud-chatbot' ) . '</em></p>' : '';
		}
		$atts           = shortcode_atts( array( 'height' => 560 ), $atts, 'eolas_chatbot' );
		self::$embedded = true;
		wp_enqueue_script( 'eolas-chatbot' );
		return sprintf( '<div class="eolas-chatbot-embed" data-eolas-chatbot="embed" style="height:%dpx;max-width:100%%"></div>', max( 320, min( 1200, (int) $atts['height'] ) ) );
	}

	/** The floating widget's mount point. */
	public static function footer() {
		$s = self::ready();
		if ( $s && self::floating_visible( $s ) ) {
			echo '<div id="eolas-chatbot-root" data-eolas-chatbot="floating"></div>';
		}
	}
}

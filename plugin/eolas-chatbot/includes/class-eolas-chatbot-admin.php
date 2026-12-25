<?php
/**
 * Settings → Eolas Chatbot: every option, grouped in cards, with a connection
 * test, colour presets, export/import and a live preview.
 *
 * @package Eolas_Chatbot
 */

defined( 'ABSPATH' ) || exit;

class Eolas_Chatbot_Admin {

	const PAGE = 'eolas-chatbot';

	/** User meta: this person hid the "set it up" notice. */
	const NOTICE_META = 'eolas_chatbot_notice_dismissed';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_eolas_chatbot_test', array( __CLASS__, 'ajax_test' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_eolas_chatbot_dismiss', array( __CLASS__, 'dismiss_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( EOLAS_CHATBOT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function tabs() {
		return array(
			'connection' => __( 'Connection', 'eolas-chatbot' ),
			'assistant'  => __( 'Assistant', 'eolas-chatbot' ),
			'knowledge'  => __( 'Site knowledge', 'eolas-chatbot' ),
			'appearance' => __( 'Appearance', 'eolas-chatbot' ),
			'voice'      => __( 'Voice', 'eolas-chatbot' ),
			'behaviour'  => __( 'Behaviour & privacy', 'eolas-chatbot' ),
		);
	}

	/** Cards inside each tab: id => [tab, title, description]. */
	public static function sections() {
		return array(
			'workflow'     => array( 'connection', __( 'Eolas workflow', 'eolas-chatbot' ), __( 'Import <code>WordPress Chatbot.eworkflow</code> into Eolas, open its <strong>Connect</strong> node and press <em>Generate Keys</em>. All three values are required.', 'eolas-chatbot' ) ),
			'advanced'     => array( 'connection', __( 'Advanced', 'eolas-chatbot' ), '' ),
			'personality'  => array( 'assistant', __( 'Personality', 'eolas-chatbot' ), __( 'Who the assistant is and how it talks.', 'eolas-chatbot' ) ),
			'knowledge'    => array( 'assistant', __( 'Knowledge & memory', 'eolas-chatbot' ), __( 'What the assistant knows. It only states facts about your business that appear here, on your site (Site knowledge tab) or in the workflow\'s <code>knowledge.md</code>.', 'eolas-chatbot' ) ),
			'starters'     => array( 'assistant', __( 'Conversation starters', 'eolas-chatbot' ), __( 'How the conversation begins.', 'eolas-chatbot' ) ),
			'site_sources' => array( 'knowledge', __( 'What the assistant can learn from your site', 'eolas-chatbot' ), __( 'Choose the content to index. The assistant searches it only when a question needs facts, and gets just the few entries that match, with their links. Nothing from the site is sent with messages that don\'t need it. Drafts, private and password-protected content, hidden WooCommerce products and pages your SEO plugin marks noindex are never indexed.', 'eolas-chatbot' ) ),
			'site_answers' => array( 'knowledge', __( 'Using it in answers', 'eolas-chatbot' ), '' ),
			'colours'      => array( 'appearance', __( 'Colours & theme', 'eolas-chatbot' ), '' ),
			'window'       => array( 'appearance', __( 'Chat window', 'eolas-chatbot' ), '' ),
			'header'       => array( 'appearance', __( 'Header', 'eolas-chatbot' ), '' ),
			'messages'     => array( 'appearance', __( 'Messages', 'eolas-chatbot' ), '' ),
			'launcher'     => array( 'appearance', __( 'Chat button', 'eolas-chatbot' ), __( 'The floating button that opens the chat.', 'eolas-chatbot' ) ),
			'branding'     => array( 'appearance', __( 'Branding & custom CSS', 'eolas-chatbot' ), '' ),
			'voice_msgs'   => array( 'voice', __( 'Voice messages', 'eolas-chatbot' ), __( 'Visitors record a message; Eolas writes it down.', 'eolas-chatbot' ) ),
			'spoken'       => array( 'voice', __( 'Spoken replies', 'eolas-chatbot' ), __( 'Eolas reads replies aloud.', 'eolas-chatbot' ) ),
			'calls'        => array( 'voice', __( 'Live voice calls', 'eolas-chatbot' ), __( 'A real-time spoken conversation with interruptions. The call\'s voice is chosen on the workflow\'s <strong>Live call</strong> node. The visitor\'s browser connects to Eolas directly with a one-time token that only reaches its own call.', 'eolas-chatbot' ) ),
			'where'        => array( 'behaviour', __( 'Where it appears', 'eolas-chatbot' ), '' ),
			'limits'       => array( 'behaviour', __( 'Limits', 'eolas-chatbot' ), __( 'Protect your Eolas credits from abuse.', 'eolas-chatbot' ) ),
			'privacy'      => array( 'behaviour', __( 'Privacy', 'eolas-chatbot' ), '' ),
		);
	}

	/** Explains the clean-up of old conversations, with its last result. */
	private static function retention_help() {
		$help = __( 'Checked once a day, counted from the last message. 0 keeps them forever.', 'eolas-chatbot' );
		$last = get_option( Eolas_Chatbot::CLEANUP_OPTION );
		if ( ! is_array( $last ) ) {
			return $help;
		}
		$when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last['time'] );
		return $help . ' ' . ( $last['error']
			/* translators: 1: date and time, 2: the reason */
			? sprintf( __( 'The last clean-up failed (%1$s): %2$s', 'eolas-chatbot' ), $when, esc_html( $last['error'] ) )
			/* translators: 1: date and time, 2: number of conversations */
			: sprintf( __( 'Last clean-up: %1$s, %2$d deleted.', 'eolas-chatbot' ), $when, $last['deleted'] ) );
	}

	/** Detected plugins for the Plugins checklist. */
	private static function integration_options() {
		$options = array();
		foreach ( Eolas_Chatbot_Integrations::available() as $id => $info ) {
			$options[ $id ] = $info[0];
		}
		return $options;
	}

	private static function integrations_help() {
		$lines = array();
		foreach ( Eolas_Chatbot_Integrations::available() as $info ) {
			$lines[] = '<strong>' . esc_html( $info[0] ) . ':</strong> ' . esc_html( $info[1] );
		}
		return $lines ? implode( '<br>', $lines ) : __( 'No supported plugins found (WooCommerce, Yoast, Rank Math, AIOSEO, SEOPress, SiteSEO, ACF, The Events Calendar, Easy Digital Downloads, WPML, Polylang).', 'eolas-chatbot' );
	}

	private static function options( $pairs ) {
		return array( 'options' => $pairs );
	}

	/**
	 * The form, field by field: [section, key, type, label, help, args].
	 * Types: text, url, secret, textarea, code, number, range, toggle, select, choice, color, media.
	 * args: required, min, max, step, unit, rows, options, optional (colour may be empty), show_if [key => values].
	 */
	public static function fields() {
		$on = array( 1 );
		return array(
			// Connection.
			array( 'workflow', 'workflow_url', 'url', __( 'Workflow URL', 'eolas-chatbot' ), __( 'Keep <code>https://api.eolas.cloud</code>.', 'eolas-chatbot' ), array( 'required' => true, 'placeholder' => Eolas_Chatbot::CLOUD_URL ) ),
			array( 'workflow', 'public_key', 'text', __( 'Public key', 'eolas-chatbot' ), __( 'The last part of the workflow URL.', 'eolas-chatbot' ), array( 'required' => true ) ),
			array( 'workflow', 'private_key', 'secret', __( 'Private key', 'eolas-chatbot' ), __( 'The Connect node\'s <strong>Secret Key</strong>. It stays on this server and is never sent to browsers.', 'eolas-chatbot' ), array( 'required' => true ) ),
			array( 'advanced', 'verify_ssl', 'toggle', __( 'Verify SSL certificate', 'eolas-chatbot' ), __( 'Keep this on. It makes sure your site is really talking to Eolas.', 'eolas-chatbot' ) ),
			array( 'advanced', 'timeout', 'range', __( 'Answer timeout', 'eolas-chatbot' ), __( 'How long to wait for a reply before giving up.', 'eolas-chatbot' ), array( 'min' => 15, 'max' => 300, 'step' => 5, 'unit' => 's' ) ),

			// Assistant.
			array( 'personality', 'bot_name', 'text', __( 'Name', 'eolas-chatbot' ), '' ),
			array( 'personality', 'instructions', 'textarea', __( 'Personality & instructions', 'eolas-chatbot' ), __( 'Tone, role and rules, e.g. "You are the friendly assistant of a bakery. Recommend products, never discuss competitors."', 'eolas-chatbot' ), array( 'rows' => 6, 'count' => 8000 ) ),
			array( 'personality', 'language', 'text', __( 'Reply language', 'eolas-chatbot' ), __( 'Empty: reply in the visitor\'s language. Or name one, e.g. "Portuguese".', 'eolas-chatbot' ) ),
			array( 'personality', 'reply_length', 'choice', __( 'Reply length', 'eolas-chatbot' ), '', self::options( array( 'short' => __( 'Short', 'eolas-chatbot' ), 'medium' => __( 'Medium', 'eolas-chatbot' ), 'detailed' => __( 'Detailed', 'eolas-chatbot' ) ) ) ),
			array( 'personality', 'contact', 'text', __( 'When it can\'t help, send visitors to', 'eolas-chatbot' ), __( 'An email address, phone number or contact page URL.', 'eolas-chatbot' ) ),
			array( 'knowledge', 'knowledge', 'textarea', __( 'Knowledge', 'eolas-chatbot' ), __( 'Opening hours, shipping, returns, prices, FAQs…', 'eolas-chatbot' ), array( 'rows' => 10, 'count' => 20000 ) ),
			array( 'knowledge', 'knowledge_mode', 'choice', __( 'Send this text', 'eolas-chatbot' ), __( 'When needed: the assistant finds it with its site search, so it costs nothing on messages that don\'t need it. With every message: for a few short facts it must always have.', 'eolas-chatbot' ), self::options( array( 'search' => __( 'When needed', 'eolas-chatbot' ), 'always' => __( 'With every message', 'eolas-chatbot' ) ) ) + array( 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'knowledge', 'include_page', 'toggle', __( 'Know the current page', 'eolas-chatbot' ), __( 'Tell the assistant which page the visitor is on (title and link). It searches the site for the page\'s content when it needs it.', 'eolas-chatbot' ) ),
			array( 'knowledge', 'history_turns', 'range', __( 'Memory', 'eolas-chatbot' ), __( 'How many earlier questions and answers it remembers in a conversation. They are sent again with every message, so fewer costs less.', 'eolas-chatbot' ), array( 'min' => 0, 'max' => 50, 'unit' => __( 'exchanges', 'eolas-chatbot' ) ) ),
			array( 'starters', 'welcome_message', 'textarea', __( 'Welcome message', 'eolas-chatbot' ), __( 'The first message visitors see. Empty for none.', 'eolas-chatbot' ), array( 'rows' => 2 ) ),
			array( 'starters', 'suggestions', 'textarea', __( 'Suggested questions', 'eolas-chatbot' ), __( 'One per line, up to six. Shown as buttons.', 'eolas-chatbot' ), array( 'rows' => 3 ) ),
			array( 'starters', 'suggestions_mode', 'choice', __( 'Show suggestions', 'eolas-chatbot' ), '', self::options( array( 'start' => __( 'Until the first message', 'eolas-chatbot' ), 'always' => __( 'After every reply', 'eolas-chatbot' ) ) ) ),
			array( 'starters', 'placeholder', 'text', __( 'Input placeholder', 'eolas-chatbot' ), '' ),
			array( 'starters', 'teaser_text', 'text', __( 'Teaser bubble', 'eolas-chatbot' ), __( 'A short message that pops up next to the chat button, e.g. "Questions? Ask me!" Empty for none.', 'eolas-chatbot' ) ),
			array( 'starters', 'teaser_delay', 'range', __( 'Show the teaser after', 'eolas-chatbot' ), '', array( 'min' => 0, 'max' => 60, 'unit' => 's', 'show_if' => array( 'teaser_text' => '*' ) ) ),

			// Site knowledge.
			array( 'site_sources', 'index_enabled', 'toggle', __( 'Use site knowledge', 'eolas-chatbot' ), __( 'Off: the assistant only uses the Knowledge on the Assistant tab.', 'eolas-chatbot' ) ),
			array( 'site_sources', 'index_post_types', 'checklist', __( 'Content types', 'eolas-chatbot' ), __( 'Posts, pages, products and any custom post types.', 'eolas-chatbot' ), array( 'options' => Eolas_Chatbot_Knowledge::post_type_options(), 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'site_sources', 'index_taxonomies', 'checklist', __( 'Categories & taxonomies', 'eolas-chatbot' ), __( 'Each category, tag or custom taxonomy term becomes an entry with its link and what it contains.', 'eolas-chatbot' ), array( 'options' => Eolas_Chatbot_Knowledge::taxonomy_options(), 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'site_sources', 'index_integrations', 'checklist', __( 'Plugins', 'eolas-chatbot' ), self::integrations_help(), array( 'options' => self::integration_options(), 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'site_sources', 'index_source', 'choice', __( 'Read pages', 'eolas-chatbot' ), __( 'As visitors see them includes content your theme adds in templates (slower to scan). Editor content only reads what\'s in the page editor.', 'eolas-chatbot' ), self::options( array( 'rendered' => __( 'As visitors see them', 'eolas-chatbot' ), 'content' => __( 'Editor content only', 'eolas-chatbot' ) ) ) + array( 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'site_sources', 'index_chars', 'range', __( 'Text kept per entry', 'eolas-chatbot' ), '', array( 'min' => 300, 'max' => 8000, 'step' => 100, 'unit' => __( 'characters', 'eolas-chatbot' ), 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'site_answers', 'index_results', 'range', __( 'Results per search', 'eolas-chatbot' ), __( 'How many entries one search returns (up to about 600 characters each). Fewer costs less.', 'eolas-chatbot' ), array( 'min' => 1, 'max' => 10, 'unit' => __( 'entries', 'eolas-chatbot' ), 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'site_answers', 'index_directory', 'toggle', __( 'Offer the site map', 'eolas-chatbot' ), __( 'When a search finds nothing, give the assistant the list of pages and categories so it can still point visitors somewhere.', 'eolas-chatbot' ), array( 'show_if' => array( 'index_enabled' => $on ) ) ),
			array( 'site_answers', 'index_auto', 'toggle', __( 'Keep it up to date', 'eolas-chatbot' ), __( 'Re-index a page, product or category whenever it changes (also when stock changes).', 'eolas-chatbot' ), array( 'show_if' => array( 'index_enabled' => $on ) ) ),

			// Appearance: colours.
			array( 'colours', 'theme', 'choice', __( 'Theme', 'eolas-chatbot' ), __( 'Auto follows the visitor\'s light or dark system setting.', 'eolas-chatbot' ), self::options( array( 'light' => __( 'Light', 'eolas-chatbot' ), 'dark' => __( 'Dark', 'eolas-chatbot' ), 'auto' => __( 'Auto', 'eolas-chatbot' ) ) ) ),
			array( 'colours', 'primary_color', 'color', __( 'Brand colour', 'eolas-chatbot' ), __( 'Button, header and links.', 'eolas-chatbot' ) ),
			array( 'colours', 'primary_text', 'color', __( 'Text on brand colour', 'eolas-chatbot' ), '' ),
			array( 'colours', 'user_bubble', 'color', __( 'Visitor bubble', 'eolas-chatbot' ), __( 'Empty: the brand colour.', 'eolas-chatbot' ), array( 'optional' => true ) ),
			array( 'colours', 'user_text', 'color', __( 'Visitor text', 'eolas-chatbot' ), __( 'Empty: the text on brand colour.', 'eolas-chatbot' ), array( 'optional' => true ) ),
			array( 'colours', 'background_color', 'color', __( 'Window background', 'eolas-chatbot' ), '', array( 'show_if' => array( 'theme' => array( 'light', 'auto' ) ) ) ),
			array( 'colours', 'bot_bubble', 'color', __( 'Assistant bubble', 'eolas-chatbot' ), '', array( 'show_if' => array( 'theme' => array( 'light', 'auto' ) ) ) ),
			array( 'colours', 'bot_text', 'color', __( 'Assistant text', 'eolas-chatbot' ), '', array( 'show_if' => array( 'theme' => array( 'light', 'auto' ) ) ) ),
			array( 'colours', 'dark_background', 'color', __( 'Dark: window background', 'eolas-chatbot' ), '', array( 'show_if' => array( 'theme' => array( 'dark', 'auto' ) ) ) ),
			array( 'colours', 'dark_bubble', 'color', __( 'Dark: assistant bubble', 'eolas-chatbot' ), '', array( 'show_if' => array( 'theme' => array( 'dark', 'auto' ) ) ) ),
			array( 'colours', 'dark_text', 'color', __( 'Dark: text', 'eolas-chatbot' ), '', array( 'show_if' => array( 'theme' => array( 'dark', 'auto' ) ) ) ),

			// Appearance: window.
			array( 'window', 'display', 'select', __( 'Display', 'eolas-chatbot' ), __( 'Embed it inside any page with the shortcode <code>[eolas_chatbot]</code> (optional <code>height="520"</code>).', 'eolas-chatbot' ), self::options( array( 'floating' => __( 'Floating button on the site (and shortcode)', 'eolas-chatbot' ), 'shortcode' => __( 'Only where the shortcode is used', 'eolas-chatbot' ) ) ) ),
			array( 'window', 'layout', 'choice', __( 'Window style', 'eolas-chatbot' ), __( 'Side panel opens full height along the edge and moves your site aside to make room, when the site still has at least 1000px for its desktop layout. On smaller screens it opens over the page.', 'eolas-chatbot' ), self::options( array( 'popup' => __( 'Popup', 'eolas-chatbot' ), 'drawer' => __( 'Side panel', 'eolas-chatbot' ) ) ) ),
			array( 'window', 'position', 'choice', __( 'Position', 'eolas-chatbot' ), '', self::options( array( 'left' => __( 'Left', 'eolas-chatbot' ), 'right' => __( 'Right', 'eolas-chatbot' ) ) ) ),
			array( 'window', 'width', 'range', __( 'Width', 'eolas-chatbot' ), '', array( 'min' => 300, 'max' => 640, 'step' => 10, 'unit' => 'px' ) ),
			array( 'window', 'height', 'range', __( 'Height', 'eolas-chatbot' ), '', array( 'min' => 400, 'max' => 900, 'step' => 10, 'unit' => 'px', 'show_if' => array( 'layout' => 'popup' ) ) ),
			array( 'window', 'radius', 'range', __( 'Corner radius', 'eolas-chatbot' ), '', array( 'min' => 0, 'max' => 32, 'unit' => 'px' ) ),
			array( 'window', 'allow_expand', 'toggle', __( 'Expand button', 'eolas-chatbot' ), __( 'Lets visitors make the window bigger.', 'eolas-chatbot' ) ),
			array( 'window', 'font', 'choice', __( 'Font', 'eolas-chatbot' ), '', self::options( array( 'inherit' => __( 'My theme', 'eolas-chatbot' ), 'system' => __( 'System', 'eolas-chatbot' ), 'serif' => __( 'Serif', 'eolas-chatbot' ), 'rounded' => __( 'Rounded', 'eolas-chatbot' ) ) ) ),

			// Appearance: header.
			array( 'header', 'header_style', 'choice', __( 'Style', 'eolas-chatbot' ), '', self::options( array( 'solid' => __( 'Solid', 'eolas-chatbot' ), 'gradient' => __( 'Gradient', 'eolas-chatbot' ), 'light' => __( 'Plain', 'eolas-chatbot' ) ) ) ),
			array( 'header', 'header_title', 'text', __( 'Title', 'eolas-chatbot' ), __( 'Empty: the assistant\'s name.', 'eolas-chatbot' ) ),
			array( 'header', 'header_subtitle', 'text', __( 'Subtitle', 'eolas-chatbot' ), '' ),
			array( 'header', 'show_status_dot', 'toggle', __( 'Online dot', 'eolas-chatbot' ), __( 'A green dot on the avatar.', 'eolas-chatbot' ) ),
			array( 'header', 'avatar_url', 'media', __( 'Avatar', 'eolas-chatbot' ), __( 'A square image. Empty: a sparkle icon.', 'eolas-chatbot' ) ),
			array( 'header', 'avatar_shape', 'choice', __( 'Avatar shape', 'eolas-chatbot' ), '', self::options( array( 'circle' => __( 'Circle', 'eolas-chatbot' ), 'rounded' => __( 'Rounded', 'eolas-chatbot' ), 'square' => __( 'Square', 'eolas-chatbot' ) ) ) ),
			array( 'header', 'show_new_chat', 'toggle', __( 'New conversation button', 'eolas-chatbot' ), '' ),

			// Appearance: messages.
			array( 'messages', 'bubble_style', 'choice', __( 'Bubble style', 'eolas-chatbot' ), '', self::options( array( 'rounded' => __( 'Rounded', 'eolas-chatbot' ), 'soft' => __( 'Soft', 'eolas-chatbot' ), 'square' => __( 'Square', 'eolas-chatbot' ), 'minimal' => __( 'Minimal', 'eolas-chatbot' ) ) ) ),
			array( 'messages', 'density', 'choice', __( 'Spacing', 'eolas-chatbot' ), '', self::options( array( 'comfortable' => __( 'Comfortable', 'eolas-chatbot' ), 'compact' => __( 'Compact', 'eolas-chatbot' ) ) ) ),
			array( 'messages', 'text_size', 'choice', __( 'Text size', 'eolas-chatbot' ), '', self::options( array( 'small' => __( 'Small', 'eolas-chatbot' ), 'medium' => __( 'Medium', 'eolas-chatbot' ), 'large' => __( 'Large', 'eolas-chatbot' ) ) ) ),
			array( 'messages', 'show_timestamps', 'toggle', __( 'Show times', 'eolas-chatbot' ), '' ),
			array( 'messages', 'show_copy', 'toggle', __( 'Copy button on replies', 'eolas-chatbot' ), '' ),

			// Appearance: launcher.
			array( 'launcher', 'launcher_icon', 'choice', __( 'Icon', 'eolas-chatbot' ), '', self::options( array( 'chat' => __( 'Bubble', 'eolas-chatbot' ), 'sparkle' => __( 'Sparkle', 'eolas-chatbot' ), 'help' => __( 'Question', 'eolas-chatbot' ), 'avatar' => __( 'Avatar', 'eolas-chatbot' ), 'custom' => __( 'Custom', 'eolas-chatbot' ) ) ) ),
			array( 'launcher', 'launcher_image', 'media', __( 'Custom icon', 'eolas-chatbot' ), __( 'An image or SVG shown on the button.', 'eolas-chatbot' ), array( 'show_if' => array( 'launcher_icon' => 'custom' ) ) ),
			array( 'launcher', 'launcher_label', 'text', __( 'Label', 'eolas-chatbot' ), __( 'Optional text next to the icon, e.g. "Ask us".', 'eolas-chatbot' ) ),
			array( 'launcher', 'launcher_shape', 'choice', __( 'Shape', 'eolas-chatbot' ), '', self::options( array( 'circle' => __( 'Round', 'eolas-chatbot' ), 'rounded' => __( 'Rounded', 'eolas-chatbot' ), 'square' => __( 'Square', 'eolas-chatbot' ) ) ) ),
			array( 'launcher', 'launcher_size', 'range', __( 'Size', 'eolas-chatbot' ), '', array( 'min' => 44, 'max' => 80, 'unit' => 'px' ) ),
			array( 'launcher', 'offset_x', 'range', __( 'Distance from the side', 'eolas-chatbot' ), '', array( 'min' => 0, 'max' => 200, 'unit' => 'px' ) ),
			array( 'launcher', 'offset_y', 'range', __( 'Distance from the bottom', 'eolas-chatbot' ), '', array( 'min' => 0, 'max' => 300, 'unit' => 'px' ) ),

			// Appearance: branding.
			array( 'branding', 'show_branding', 'toggle', __( 'Footer credit', 'eolas-chatbot' ), __( 'Off unless you turn it on. Shows a small "Powered by Eolas" link, or your own text, under the message box.', 'eolas-chatbot' ) ),
			array( 'branding', 'branding_text', 'text', __( 'Credit text', 'eolas-chatbot' ), __( 'Empty: "Powered by Eolas".', 'eolas-chatbot' ), array( 'show_if' => array( 'show_branding' => $on ) ) ),
			array( 'branding', 'branding_url', 'url', __( 'Credit link', 'eolas-chatbot' ), '', array( 'show_if' => array( 'show_branding' => $on ) ) ),
			array( 'branding', 'custom_css', 'code', __( 'Custom CSS', 'eolas-chatbot' ), __( 'Applied inside the chat. Classes: <code>.ecb-panel</code>, <code>.ecb-header</code>, <code>.ecb-msg-bot</code>, <code>.ecb-msg-user</code>, <code>.ecb-launcher</code>, <code>.ecb-teaser</code>, <code>.ecb-input</code>, <code>.ecb-call</code>.', 'eolas-chatbot' ), array( 'rows' => 6 ) ),

			// Voice.
			array( 'voice_msgs', 'voice_input', 'toggle', __( 'Microphone button', 'eolas-chatbot' ), '' ),
			array( 'voice_msgs', 'max_recording', 'range', __( 'Longest recording', 'eolas-chatbot' ), '', array( 'min' => 5, 'max' => 120, 'step' => 5, 'unit' => 's', 'show_if' => array( 'voice_input' => $on ) ) ),
			array( 'spoken', 'speak_replies', 'select', __( 'Speak replies', 'eolas-chatbot' ), '', self::options( array( 'voice' => __( 'Answer voice messages with voice', 'eolas-chatbot' ), 'toggle' => __( 'Visitors can switch voice on for every reply', 'eolas-chatbot' ), 'always' => __( 'Always', 'eolas-chatbot' ), 'off' => __( 'Never', 'eolas-chatbot' ) ) ) ),
			array(
				'spoken',
				'tts_provider',
				'select',
				__( 'Voice engine', 'eolas-chatbot' ),
				__( 'The service that makes the voice.', 'eolas-chatbot' ),
				array(
					'options' => array(
						'openai'     => 'OpenAI',
						'elevenlabs' => 'ElevenLabs',
						'google'     => 'Google',
						'deepgram'   => 'Deepgram',
					),
					'show_if' => array( 'speak_replies' => array( 'voice', 'toggle', 'always' ) ),
				),
			),
			array( 'spoken', 'tts_voice', 'text', __( 'Voice', 'eolas-chatbot' ), __( 'OpenAI: alloy, coral, marin, sage, verse… ElevenLabs: a voice ID. Google: e.g. en-US-Chirp3-HD-Charon. Deepgram: e.g. aura-2-thalia-en.', 'eolas-chatbot' ), array( 'show_if' => array( 'speak_replies' => array( 'voice', 'toggle', 'always' ) ) ) ),
			array( 'spoken', 'tts_model', 'text', __( 'Voice model', 'eolas-chatbot' ), __( 'Optional. OpenAI: gpt-4o-mini-tts, tts-1. ElevenLabs: eleven_flash_v2_5…', 'eolas-chatbot' ), array( 'show_if' => array( 'speak_replies' => array( 'voice', 'toggle', 'always' ) ) ) ),
			array( 'spoken', 'tts_instructions', 'textarea', __( 'Speaking style', 'eolas-chatbot' ), __( 'OpenAI gpt-4o-mini-tts only: tone, emotion, accent, pace.', 'eolas-chatbot' ), array( 'rows' => 2, 'show_if' => array( 'tts_provider' => 'openai', 'speak_replies' => array( 'voice', 'toggle', 'always' ) ) ) ),
			array( 'calls', 'live_calls', 'toggle', __( 'Call button', 'eolas-chatbot' ), '' ),
			array( 'calls', 'call_max_minutes', 'range', __( 'Longest call', 'eolas-chatbot' ), '', array( 'min' => 1, 'max' => 15, 'unit' => __( 'min', 'eolas-chatbot' ), 'show_if' => array( 'live_calls' => $on ) ) ),

			// Behaviour & privacy.
			array( 'where', 'show_on', 'select', __( 'Show the chat button on', 'eolas-chatbot' ), '', self::options( array( 'all' => __( 'Every page', 'eolas-chatbot' ), 'include' => __( 'Only these pages', 'eolas-chatbot' ), 'exclude' => __( 'Every page except these', 'eolas-chatbot' ) ) ) ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- a menu choice, not a query.
			array( 'where', 'page_ids', 'text', __( 'Pages', 'eolas-chatbot' ), __( 'Comma-separated IDs or slugs. <code>front</code> is the home page; <code>shop</code>, <code>cart</code>, <code>checkout</code> are the WooCommerce pages.', 'eolas-chatbot' ), array( 'show_if' => array( 'show_on' => array( 'include', 'exclude' ) ) ) ),
			array( 'where', 'hide_mobile', 'toggle', __( 'Hide on phones', 'eolas-chatbot' ), '' ),
			array( 'where', 'hide_logged_in', 'toggle', __( 'Hide for logged-in administrators', 'eolas-chatbot' ), '' ),
			array( 'where', 'auto_open', 'range', __( 'Open by itself after', 'eolas-chatbot' ), __( '0 never opens it by itself. Once per visitor.', 'eolas-chatbot' ), array( 'min' => 0, 'max' => 120, 'unit' => 's' ) ),
			array( 'where', 'sound', 'toggle', __( 'Sound on new replies', 'eolas-chatbot' ), __( 'A soft chime when the assistant answers.', 'eolas-chatbot' ) ),
			array( 'limits', 'rate_limit', 'range', __( 'Messages per visitor', 'eolas-chatbot' ), __( 'Per 10 minutes, and a fifth as many live calls. 0 turns the limit off.', 'eolas-chatbot' ), array( 'min' => 0, 'max' => 200, 'unit' => '/ 10 min' ) ),
			array( 'limits', 'site_limit', 'range', __( 'Messages for the whole site', 'eolas-chatbot' ), __( 'All visitors together, per hour, and a fifth as many live calls. Protects your credits if someone floods the chat. 0 turns the limit off.', 'eolas-chatbot' ), array( 'min' => 0, 'max' => 5000, 'step' => 50, 'unit' => '/ ' . __( 'hour', 'eolas-chatbot' ) ) ),
			array( 'limits', 'max_length', 'range', __( 'Longest message', 'eolas-chatbot' ), '', array( 'min' => 50, 'max' => 4000, 'step' => 50, 'unit' => __( 'characters', 'eolas-chatbot' ) ) ),
			array( 'privacy', 'remember_chat', 'toggle', __( 'Keep the chat across pages', 'eolas-chatbot' ), __( 'Stored in the visitor\'s browser.', 'eolas-chatbot' ) ),
			array( 'privacy', 'retention_days', 'range', __( 'Delete conversations in Eolas after', 'eolas-chatbot' ), self::retention_help(), array( 'min' => 0, 'max' => 365, 'unit' => __( 'days', 'eolas-chatbot' ) ) ),
			array( 'privacy', 'require_consent', 'toggle', __( 'Ask for consent first', 'eolas-chatbot' ), '' ),
			array( 'privacy', 'consent_text', 'text', __( 'Consent text', 'eolas-chatbot' ), '', array( 'show_if' => array( 'require_consent' => $on ) ) ),
			array( 'privacy', 'privacy_notice', 'text', __( 'Privacy notice', 'eolas-chatbot' ), __( 'Small print under the input. Links like [Privacy policy](https://…) work.', 'eolas-chatbot' ) ),
		);
	}

	public static function menu() {
		add_options_page( __( 'Eolas Chatbot', 'eolas-chatbot' ), __( 'Eolas Chatbot', 'eolas-chatbot' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'eolas-chatbot' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'eolas_chatbot',
			Eolas_Chatbot::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => Eolas_Chatbot::defaults(),
			)
		);
	}

	/** Clean every submitted value; keep the saved private key when the field is left empty. */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$current  = Eolas_Chatbot::settings();
		$defaults = Eolas_Chatbot::defaults();
		$clean    = array();
		foreach ( self::fields() as $field ) {
			list( , $key, $type ) = $field;
			$args                 = isset( $field[5] ) ? $field[5] : array();
			// A field left out of the update keeps its value. The settings form always sends every
			// field (unticked switches send "0"); code that saves a few keys must not reset the rest.
			if ( ! array_key_exists( $key, $input ) ) {
				$clean[ $key ] = $current[ $key ];
				continue;
			}
			$value                = wp_unslash( $input[ $key ] );
			switch ( $type ) {
				case 'toggle':
					$clean[ $key ] = empty( $value ) ? 0 : 1;
					break;
				case 'number':
				case 'range':
					$number        = is_numeric( $value ) ? (int) $value : (int) $defaults[ $key ];
					$clean[ $key ] = max( $args['min'], min( $args['max'], $number ) );
					break;
				case 'checklist':
					$clean[ $key ] = array_values( array_intersect( array_map( 'sanitize_key', (array) $value ), array_keys( $args['options'] ) ) );
					break;
				case 'select':
				case 'choice':
					$clean[ $key ] = isset( $args['options'][ (string) $value ] ) ? (string) $value : $defaults[ $key ];
					break;
				case 'color':
					$color         = sanitize_hex_color( (string) $value );
					$clean[ $key ] = $color ? $color : ( ! empty( $args['optional'] ) ? '' : $defaults[ $key ] );
					break;
				case 'url':
				case 'media':
					if ( 'workflow_url' === $key && '' === trim( (string) $value ) ) {
						$clean[ $key ] = Eolas_Chatbot::CLOUD_URL;
						break;
					}
					$clean[ $key ] = esc_url_raw( trim( (string) $value ), 'workflow_url' === $key ? array( 'http', 'https', 'ws', 'wss' ) : array( 'http', 'https' ) );
					break;
				case 'secret':
					$value         = trim( (string) $value );
					$clean[ $key ] = '' === $value ? $current[ $key ] : sanitize_text_field( $value );
					break;
				case 'textarea':
					$clean[ $key ] = sanitize_textarea_field( (string) $value );
					break;
				case 'code':
					$clean[ $key ] = wp_strip_all_tags( (string) $value );
					break;
				default:
					$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		// The public key can be taken from the URL when only the URL was pasted.
		$parsed = Eolas_Chatbot_Client::parse_workflow_url( $clean['workflow_url'] );
		if ( '' === $clean['public_key'] && $parsed['url_key'] ) {
			$clean['public_key'] = $parsed['url_key'];
		}
		if ( $clean['workflow_url'] && ! $parsed['base'] ) {
			add_settings_error( Eolas_Chatbot::OPTION, 'url', __( 'The workflow URL is not valid. Copy it from the workflow\'s Connect node.', 'eolas-chatbot' ) );
		} elseif ( $parsed['url_key'] && $clean['public_key'] && $parsed['url_key'] !== $clean['public_key'] ) {
			add_settings_error( Eolas_Chatbot::OPTION, 'key', __( 'The public key does not match the key at the end of the workflow URL.', 'eolas-chatbot' ) );
		}
		$missing = array();
		foreach ( array(
			'public_key'   => __( 'Public key', 'eolas-chatbot' ),
			'private_key'  => __( 'Private key', 'eolas-chatbot' ),
		) as $key => $label ) {
			if ( '' === trim( (string) $clean[ $key ] ) ) {
				$missing[] = $label;
			}
		}
		if ( $missing ) {
			/* translators: %s: list of missing settings */
			add_settings_error( Eolas_Chatbot::OPTION, 'missing', sprintf( __( 'The chatbot stays hidden until these are filled in: %s.', 'eolas-chatbot' ), implode( ', ', $missing ) ), 'warning' );
		}
		return $clean;
	}

	public static function notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! current_user_can( 'manage_options' ) || ( $screen && 'settings_page_' . self::PAGE === $screen->id ) || get_user_meta( get_current_user_id(), self::NOTICE_META, true ) ) {
			return;
		}
		$client = new Eolas_Chatbot_Client( Eolas_Chatbot::settings() );
		if ( ! $client->is_configured() ) {
			printf(
				'<div class="notice notice-warning"><p>%s <a href="%s">%s</a> | <a href="%s">%s</a></p></div>',
				esc_html__( 'Eolas Chatbot needs the workflow URL, public key and private key before it appears on your site.', 'eolas-chatbot' ),
				esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
				esc_html__( 'Set it up', 'eolas-chatbot' ),
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=eolas_chatbot_dismiss' ), 'eolas_chatbot_dismiss' ) ),
				esc_html__( 'Dismiss', 'eolas-chatbot' )
			);
		}
	}

	/** "Dismiss" on the notice: hide it for this person, for good. */
	public static function dismiss_notice() {
		check_admin_referer( 'eolas_chatbot_dismiss' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'eolas-chatbot' ), '', array( 'response' => 403 ) );
		}
		update_user_meta( get_current_user_id(), self::NOTICE_META, 1 );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}

	/** Colours from the active block theme's palette, for the "Your theme" preset. */
	private static function theme_palette() {
		if ( ! function_exists( 'wp_get_global_settings' ) ) {
			return array();
		}
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		$colors  = array();
		foreach ( is_array( $palette ) ? $palette : array() as $entry ) {
			$color = isset( $entry['color'] ) ? sanitize_hex_color( $entry['color'] ) : null;
			if ( $color ) {
				$colors[] = array(
					'name'  => isset( $entry['name'] ) ? $entry['name'] : $color,
					'color' => $color,
				);
			}
		}
		return array_slice( $colors, 0, 12 );
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'eolas-chatbot-admin', EOLAS_CHATBOT_URL . 'assets/admin.css', array(), EOLAS_CHATBOT_VERSION );
		wp_enqueue_script( 'eolas-chatbot-widget', EOLAS_CHATBOT_URL . 'assets/widget.js', array(), EOLAS_CHATBOT_VERSION, true );
		wp_enqueue_script( 'eolas-chatbot-admin', EOLAS_CHATBOT_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker', 'eolas-chatbot-widget' ), EOLAS_CHATBOT_VERSION, true );
		$defaults = Eolas_Chatbot::defaults();
		unset( $defaults['workflow_url'], $defaults['public_key'], $defaults['private_key'] );
		wp_localize_script(
			'eolas-chatbot-admin',
			'EolasChatbotAdmin',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'eolas_chatbot_test' ),
				'config'   => Eolas_Chatbot_Frontend::public_config( Eolas_Chatbot::settings() ),
				'defaults' => $defaults,
				'palette'  => self::theme_palette(),
				'i18n'     => array(
					'testing'       => __( 'Connecting to Eolas…', 'eolas-chatbot' ),
					'chooseIcon'    => __( 'Choose an image', 'eolas-chatbot' ),
					'useImage'      => __( 'Use this image', 'eolas-chatbot' ),
					'unsaved'       => __( 'Unsaved changes', 'eolas-chatbot' ),
					'saved'         => __( 'All changes saved', 'eolas-chatbot' ),
					'copied'        => __( 'Copied', 'eolas-chatbot' ),
					'resetConfirm'  => __( 'Reset every setting on this tab to its default? (Not saved until you press Save.)', 'eolas-chatbot' ),
					'imported'      => __( 'Settings imported. Review them and press Save.', 'eolas-chatbot' ),
					'importFailed'  => __( 'That file is not an Eolas Chatbot settings export.', 'eolas-chatbot' ),
					'yourTheme'     => __( 'Your theme', 'eolas-chatbot' ),
					'entries'       => __( 'entries', 'eolas-chatbot' ),
					'lastScan'      => __( 'last scan', 'eolas-chatbot' ),
					'excluded'      => __( 'switched off', 'eolas-chatbot' ),
					'chars'         => __( 'characters', 'eolas-chatbot' ),
					/* translators: %d: number of items */
					'skipped'       => __( '%d left out on purpose (hidden, noindex, private)', 'eolas-chatbot' ),
					'notScanned'    => __( 'Not scanned yet. Press Scan website.', 'eolas-chatbot' ),
					'useEntry'      => __( 'Use this entry', 'eolas-chatbot' ),
					/* translators: %d: number of items */
					'more'          => __( '…and %d more. Use the filter to find them.', 'eolas-chatbot' ),
					'scanPlanning'  => __( 'Preparing…', 'eolas-chatbot' ),
					/* translators: %s: content type */
					'scanning'      => __( 'Reading %s…', 'eolas-chatbot' ),
					/* translators: %d: number of entries */
					'scanDone'      => __( 'Done: %d entries indexed.', 'eolas-chatbot' ),
					'scanFailed'    => __( 'The scan stopped with an error. Try again, or switch Read pages to Editor content only.', 'eolas-chatbot' ),
					'score'         => __( 'match', 'eolas-chatbot' ),
					'noMatches'     => __( 'Nothing matches this search.', 'eolas-chatbot' ),
					/* translators: %d: characters */
					'fullContext'   => __( 'What the search returns to the assistant (%d characters)', 'eolas-chatbot' ),
				),
			)
		);
	}

	/** "Test connection": connect with the values in the form (saved private key when left empty). */
	public static function ajax_test() {
		check_ajax_referer( 'eolas_chatbot_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'eolas-chatbot' ) ), 403 );
		}
		$settings = Eolas_Chatbot::settings();
		foreach ( array( 'workflow_url', 'public_key', 'private_key' ) as $key ) {
			$value = isset( $_POST[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
			if ( '' !== $value ) {
				$settings[ $key ] = $value;
			}
		}
		$settings['verify_ssl'] = empty( $_POST['verify_ssl'] ) ? 0 : 1;
		$parsed                 = Eolas_Chatbot_Client::parse_workflow_url( $settings['workflow_url'] );
		if ( '' === trim( $settings['public_key'] ) && $parsed['url_key'] ) {
			$settings['public_key'] = $parsed['url_key'];
		}
		$client = new Eolas_Chatbot_Client( $settings );
		if ( ! $client->is_configured() ) {
			wp_send_json_error( array( 'message' => __( 'Fill in the workflow URL, public key and private key first.', 'eolas-chatbot' ) ) );
		}
		try {
			$result = $client->test();
		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
		if ( ! $result['chatbot'] ) {
			wp_send_json_error(
				array(
					/* translators: 1: workflow title, 2: missing input names */
					'message' => sprintf( __( 'Connected to "%1$s", but it is not the WordPress Chatbot workflow (missing inputs: %2$s). Import "WordPress Chatbot.eworkflow" into Eolas and use its Connect node.', 'eolas-chatbot' ), $result['title'], implode( ', ', $result['missing'] ) ),
				)
			);
		}
		wp_send_json_success(
			array(
				/* translators: %s: workflow title */
				'message' => sprintf( __( 'Connected to the Eolas workflow "%s". The chatbot is ready.', 'eolas-chatbot' ), $result['title'] )
					. ( $result['search'] ? '' : ' ' . __( 'This is an older version of the workflow without site search, so site content is sent with every message and costs more credits. Import the new "WordPress Chatbot.eworkflow" and use its keys.', 'eolas-chatbot' ) )
					. ( $result['cleanup'] || ! $result['search'] ? '' : ' ' . __( 'This is an older version of the workflow that can\'t delete old conversations by itself. Import the new "WordPress Chatbot.eworkflow" and use its keys.', 'eolas-chatbot' ) ),
			)
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings   = Eolas_Chatbot::settings();
		$configured = ( new Eolas_Chatbot_Client( $settings ) )->is_configured();
		$by_section = array();
		foreach ( self::fields() as $field ) {
			$by_section[ $field[0] ][] = $field;
		}
		$presets = array(
			'indigo'   => array( __( 'Indigo', 'eolas-chatbot' ), '#4f46e5', '#ffffff' ),
			'ocean'    => array( __( 'Ocean', 'eolas-chatbot' ), '#0e7490', '#ffffff' ),
			'forest'   => array( __( 'Forest', 'eolas-chatbot' ), '#15803d', '#ffffff' ),
			'sunset'   => array( __( 'Sunset', 'eolas-chatbot' ), '#ea580c', '#ffffff' ),
			'rose'     => array( __( 'Rose', 'eolas-chatbot' ), '#e11d48', '#ffffff' ),
			'graphite' => array( __( 'Graphite', 'eolas-chatbot' ), '#1f2937', '#ffffff' ),
			'sand'     => array( __( 'Sand', 'eolas-chatbot' ), '#facc15', '#1f2430' ),
		);
		?>
		<div class="wrap ecb-admin">
			<header class="ecb-top">
				<div>
					<h1><?php esc_html_e( 'Eolas Chatbot', 'eolas-chatbot' ); ?>
						<span class="ecb-status <?php echo $configured ? 'is-ready' : 'is-missing'; ?>"><?php echo $configured ? esc_html__( 'Live on your site', 'eolas-chatbot' ) : esc_html__( 'Not connected', 'eolas-chatbot' ); ?></span>
					</h1>
					<p class="ecb-intro"><?php esc_html_e( 'A text and voice assistant for your site, answered by your WordPress Chatbot workflow in Eolas.', 'eolas-chatbot' ); ?></p>
				</div>
				<div class="ecb-top-actions">
					<button type="button" class="button ecb-copy" data-copy="[eolas_chatbot]" title="<?php esc_attr_e( 'Copy the shortcode', 'eolas-chatbot' ); ?>"><code>[eolas_chatbot]</code></button>
					<button type="button" class="button" id="ecb-export"><?php esc_html_e( 'Export', 'eolas-chatbot' ); ?></button>
					<label class="button" for="ecb-import-file"><?php esc_html_e( 'Import', 'eolas-chatbot' ); ?></label>
					<input type="file" id="ecb-import-file" accept="application/json,.json" hidden>
				</div>
			</header>
			<hr class="wp-header-end">
			<?php settings_errors( Eolas_Chatbot::OPTION ); ?>
			<div class="ecb-layout">
				<form method="post" action="options.php" class="ecb-form" id="ecb-form" novalidate>
					<?php settings_fields( 'eolas_chatbot' ); ?>
					<nav class="ecb-tabs" role="tablist">
						<?php foreach ( self::tabs() as $tab => $label ) : ?>
							<a href="#<?php echo esc_attr( $tab ); ?>" class="ecb-tab-link" role="tab" data-tab="<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
					</nav>
					<?php foreach ( self::tabs() as $tab => $tab_label ) : ?>
						<div class="ecb-tab" data-tab="<?php echo esc_attr( $tab ); ?>" role="tabpanel">
							<?php
							foreach ( self::sections() as $section => $info ) {
								if ( $info[0] !== $tab || empty( $by_section[ $section ] ) ) {
									continue;
								}
								echo '<section class="ecb-card" data-section="' . esc_attr( $section ) . '"><h2>' . esc_html( $info[1] ) . '</h2>';
								if ( $info[2] ) {
									echo '<p class="ecb-card-help">' . wp_kses_post( $info[2] ) . '</p>';
								}
								if ( 'colours' === $section ) {
									self::render_presets( $presets );
								}
								echo '<div class="ecb-fields">';
								foreach ( $by_section[ $section ] as $field ) {
									self::render_field( $field, $settings );
								}
								echo '</div>';
								if ( 'workflow' === $section ) {
									echo '<div class="ecb-test"><button type="button" class="button button-secondary" id="ecb-test">' . esc_html__( 'Test connection', 'eolas-chatbot' ) . '</button><span id="ecb-test-result" role="status" aria-live="polite"></span></div>';
								}
								echo '</section>';
							}
							?>
							<?php if ( 'knowledge' === $tab ) { self::render_index_cards(); } ?>
							<p class="ecb-reset-row"><button type="button" class="button-link ecb-reset" data-tab="<?php echo esc_attr( $tab ); ?>"><?php esc_html_e( 'Reset this tab to defaults', 'eolas-chatbot' ); ?></button></p>
						</div>
					<?php endforeach; ?>
					<div class="ecb-savebar">
						<span class="ecb-dirty" aria-live="polite"></span>
						<?php submit_button( __( 'Save changes', 'eolas-chatbot' ), 'primary', 'submit', false ); ?>
					</div>
				</form>
				<aside class="ecb-preview-wrap" aria-label="<?php esc_attr_e( 'Preview', 'eolas-chatbot' ); ?>">
					<div class="ecb-preview-head">
						<h2><?php esc_html_e( 'Preview', 'eolas-chatbot' ); ?></h2>
						<div class="ecb-segmented" data-preview="device">
							<button type="button" data-value="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'eolas-chatbot' ); ?></button>
							<button type="button" data-value="phone" aria-pressed="false"><?php esc_html_e( 'Phone', 'eolas-chatbot' ); ?></button>
						</div>
						<div class="ecb-segmented" data-preview="theme">
							<button type="button" data-value="" aria-pressed="true"><?php esc_html_e( 'As set', 'eolas-chatbot' ); ?></button>
							<button type="button" data-value="light" aria-pressed="false"><?php esc_html_e( 'Light', 'eolas-chatbot' ); ?></button>
							<button type="button" data-value="dark" aria-pressed="false"><?php esc_html_e( 'Dark', 'eolas-chatbot' ); ?></button>
						</div>
						<div class="ecb-segmented" data-preview="state">
							<button type="button" data-value="open" aria-pressed="true"><?php esc_html_e( 'Open', 'eolas-chatbot' ); ?></button>
							<button type="button" data-value="closed" aria-pressed="false"><?php esc_html_e( 'Closed', 'eolas-chatbot' ); ?></button>
						</div>
					</div>
					<div class="ecb-stage">
						<div id="ecb-preview" class="ecb-preview"></div>
					</div>
					<p class="description"><?php esc_html_e( 'Updates as you edit. Replies here are samples; your Eolas workflow answers on the site.', 'eolas-chatbot' ); ?></p>
				</aside>
			</div>
		</div>
		<?php
	}

	/** Scan, browse and try the site index (live, outside the settings form). */
	private static function render_index_cards() {
		?>
		<section class="ecb-card ecb-index-card" data-show-if="<?php echo esc_attr( wp_json_encode( array( 'index_enabled' => array( 1 ) ) ) ); ?>">
			<h2><?php esc_html_e( 'Scan your website', 'eolas-chatbot' ); ?></h2>
			<p class="ecb-card-help"><?php esc_html_e( 'Reads everything selected above and builds the index. Your selection is saved when the scan starts. Run it again after big changes, or keep "Keep it up to date" on.', 'eolas-chatbot' ); ?></p>
			<div class="ecb-scan-row">
				<button type="button" class="button button-primary" id="ecb-scan"><?php esc_html_e( 'Scan website', 'eolas-chatbot' ); ?></button>
				<span class="ecb-scan-status" id="ecb-scan-status" role="status" aria-live="polite"></span>
			</div>
			<div class="ecb-progress" id="ecb-progress" hidden><i></i></div>
			<div class="ecb-index-stats" id="ecb-index-stats"></div>
		</section>
		<section class="ecb-card" data-show-if="<?php echo esc_attr( wp_json_encode( array( 'index_enabled' => array( 1 ) ) ) ); ?>">
			<h2><?php esc_html_e( 'Indexed content', 'eolas-chatbot' ); ?></h2>
			<p class="ecb-card-help"><?php esc_html_e( 'Untick anything the assistant should not use. This takes effect at once, without saving.', 'eolas-chatbot' ); ?></p>
			<div class="ecb-index-tools">
				<input type="search" id="ecb-index-filter" class="regular-text" placeholder="<?php esc_attr_e( 'Filter by title, type or link…', 'eolas-chatbot' ); ?>">
				<select id="ecb-index-type"><option value=""><?php esc_html_e( 'All types', 'eolas-chatbot' ); ?></option></select>
			</div>
			<div class="ecb-index-list" id="ecb-index-list"><p class="description"><?php esc_html_e( 'Not scanned yet.', 'eolas-chatbot' ); ?></p></div>
		</section>
		<section class="ecb-card" data-show-if="<?php echo esc_attr( wp_json_encode( array( 'index_enabled' => array( 1 ) ) ) ); ?>">
			<h2><?php esc_html_e( 'Try a search', 'eolas-chatbot' ); ?></h2>
			<p class="ecb-card-help"><?php esc_html_e( 'See exactly what the assistant gets back when it searches your site. Nothing is sent to Eolas.', 'eolas-chatbot' ); ?></p>
			<div class="ecb-index-tools">
				<input type="search" id="ecb-try-query" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Do you have frog keychains?', 'eolas-chatbot' ); ?>">
				<button type="button" class="button" id="ecb-try"><?php esc_html_e( 'Show', 'eolas-chatbot' ); ?></button>
			</div>
			<div id="ecb-try-result"></div>
		</section>
		<?php
	}

	private static function render_presets( array $presets ) {
		echo '<div class="ecb-presets" role="group" aria-label="' . esc_attr__( 'Colour presets', 'eolas-chatbot' ) . '">';
		foreach ( $presets as $id => $preset ) {
			printf(
				'<button type="button" class="ecb-preset" data-primary="%1$s" data-text="%2$s" title="%3$s"><span style="background:%1$s"></span>%3$s</button>',
				esc_attr( $preset[1] ),
				esc_attr( $preset[2] ),
				esc_html( $preset[0] )
			);
		}
		echo '<span class="ecb-theme-palette"></span></div>';
	}

	private static function render_field( array $field, array $settings ) {
		list( , $key, $type, $label, $help ) = $field;
		$args                                = isset( $field[5] ) ? $field[5] : array();
		$name                                = Eolas_Chatbot::OPTION . '[' . $key . ']';
		$id                                  = 'ecb-' . $key;
		$value                               = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		$required                            = ! empty( $args['required'] );
		$show_if                             = isset( $args['show_if'] ) ? ' data-show-if="' . esc_attr( wp_json_encode( $args['show_if'] ) ) . '"' : '';

		echo '<div class="ecb-field ecb-type-' . esc_attr( $type ) . '"' . $show_if . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		$label_html = esc_html( $label ) . ( $required ? ' <span class="ecb-required" aria-hidden="true">*</span>' : '' );
		if ( 'choice' === $type || 'toggle' === $type || 'checklist' === $type ) {
			echo '<span class="ecb-label" id="' . esc_attr( $id ) . '-label">' . $label_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo '<label class="ecb-label" for="' . esc_attr( $id ) . '">' . $label_html . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<div class="ecb-control">';
		switch ( $type ) {
			case 'toggle':
				printf(
					'<label class="ecb-switch"><input type="hidden" name="%2$s" value="0"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s data-key="%4$s" aria-labelledby="%1$s-label"><span aria-hidden="true"></span></label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_attr( $key )
				);
				break;
			case 'checklist':
				$checked = array_flip( is_array( $value ) ? $value : array() );
				echo '<div class="ecb-checklist" data-key="' . esc_attr( $key ) . '" role="group" aria-labelledby="' . esc_attr( $id ) . '-label">';
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
				if ( ! $args['options'] ) {
					echo '<span class="description">' . esc_html__( 'Nothing available on this site.', 'eolas-chatbot' ) . '</span>';
				}
				foreach ( $args['options'] as $option => $option_label ) {
					printf(
						'<label><input type="checkbox" name="%s[]" value="%s" %s><span>%s</span></label>',
						esc_attr( $name ),
						esc_attr( $option ),
						checked( isset( $checked[ $option ] ), true, false ),
						esc_html( $option_label )
					);
				}
				echo '</div>';
				break;
			case 'choice':
				echo '<div class="ecb-choice" role="radiogroup" aria-labelledby="' . esc_attr( $id ) . '-label">';
				foreach ( $args['options'] as $option => $option_label ) {
					printf(
						'<label><input type="radio" name="%s" value="%s" %s data-key="%s"><span>%s</span></label>',
						esc_attr( $name ),
						esc_attr( $option ),
						checked( (string) $value, (string) $option, false ),
						esc_attr( $key ),
						esc_html( $option_label )
					);
				}
				echo '</div>';
				break;
			case 'select':
				printf( '<select id="%s" name="%s" data-key="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $key ) );
				foreach ( $args['options'] as $option => $option_label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $option ), selected( $value, $option, false ), esc_html( $option_label ) );
				}
				echo '</select>';
				break;
			case 'textarea':
			case 'code':
				printf(
					'<textarea id="%s" name="%s" rows="%d" class="large-text%s" data-key="%s"%s>%s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) ( isset( $args['rows'] ) ? $args['rows'] : 4 ),
					'code' === $type ? ' code' : '',
					esc_attr( $key ),
					isset( $args['count'] ) ? ' data-count="' . (int) $args['count'] . '"' : '',
					esc_textarea( $value )
				);
				if ( isset( $args['count'] ) ) {
					echo '<span class="ecb-count" aria-live="polite"></span>';
				}
				break;
			case 'range':
				printf(
					'<div class="ecb-range"><input type="range" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" step="%6$d" data-key="%7$s"><output for="%1$s"><span>%3$s</span> %8$s</output></div>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					(int) $args['min'],
					(int) $args['max'],
					(int) ( isset( $args['step'] ) ? $args['step'] : 1 ),
					esc_attr( $key ),
					esc_html( isset( $args['unit'] ) ? $args['unit'] : '' )
				);
				break;
			case 'number':
				printf( '<input type="number" id="%s" name="%s" value="%s" min="%d" max="%d" class="small-text" data-key="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), (int) $args['min'], (int) $args['max'], esc_attr( $key ) );
				break;
			case 'color':
				printf(
					'<input type="text" id="%s" name="%s" value="%s" class="ecb-color" data-key="%s" data-default-color="%s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $key ),
					esc_attr( Eolas_Chatbot::defaults()[ $key ] )
				);
				break;
			case 'secret':
				$saved = '' !== (string) $value;
				printf(
					'<input type="password" id="%s" name="%s" value="" class="regular-text code" autocomplete="new-password" placeholder="%s" data-key="%s" %s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $saved ? __( '•••••••• saved — leave empty to keep', 'eolas-chatbot' ) : '' ),
					esc_attr( $key ),
					$saved ? '' : 'required'
				);
				break;
			case 'media':
				printf(
					'<div class="ecb-media-row"><span class="ecb-thumb"%5$s></span><input type="url" id="%1$s" name="%2$s" value="%3$s" class="regular-text" data-key="%4$s"><button type="button" class="button ecb-media" data-target="%1$s">%6$s</button></div>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $key ),
					$value ? ' style="background-image:url(' . esc_url( $value ) . ')"' : '',
					esc_html__( 'Choose…', 'eolas-chatbot' )
				);
				break;
			default:
				printf(
					'<input type="%s" id="%s" name="%s" value="%s" class="regular-text%s" data-key="%s" placeholder="%s" %s>',
					'url' === $type ? 'url' : 'text',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					in_array( $key, array( 'workflow_url', 'public_key' ), true ) ? ' code' : '',
					esc_attr( $key ),
					esc_attr( isset( $args['placeholder'] ) ? $args['placeholder'] : '' ),
					$required && 'workflow_url' !== $key ? 'required' : ''
				);
		}
		if ( $help ) {
			echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
		}
		echo '</div></div>';
	}
}

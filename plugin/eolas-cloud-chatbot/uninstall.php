<?php
/**
 * Removes the plugin's settings. Conversations live in the Eolas Cloud workflow's Files and are not touched.
 *
 * @package Eolas_Chatbot
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'eolas_chatbot_settings' );
delete_option( 'eolas_chatbot_index' );
delete_option( 'eolas_chatbot_index_new' );
delete_option( 'eolas_chatbot_exclude' );
delete_option( 'eolas_chatbot_last_cleanup' );
delete_metadata( 'user', 0, 'eolas_chatbot_notice_dismissed', '', true );
// Short-lived counters and caches.
global $wpdb;
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_eolas_chatbot_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_eolas_chatbot_' ) . '%'
	)
);
delete_transient( 'eolas_chatbot_store_facts' );
wp_unschedule_hook( 'eolas_chatbot_reindex' );
wp_unschedule_hook( 'eolas_chatbot_cleanup' );

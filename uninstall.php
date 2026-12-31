<?php
/**
 * Runs when the plugin is deleted: removes copy rules, saved styles and analytics.
 *
 * @package copy-to-clipboard
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the data of the site.
 */
function pxlabsc2c_uninstall_site() {
	global $wpdb;

	wp_clear_scheduled_hook( 'pxlabsc2c_analytics_cleanup' );

	// The post types are not registered here, so the posts are looked up directly.
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( %s, %s )", 'pxlabsc2c_rule', 'pxlabsc2c_preset' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}

	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'pxlabsc2c_events' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
	delete_option( 'pxlabsc2c_db_version' );

	// Analytics of copied texts, in development versions of 1.0.2 only.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'copy_to_clipboard_stats' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
	delete_option( 'copy_to_clipboard_stats_version' );
}

// The free and Pro version share this data: it stays while the other one is installed.
$pxlabsc2c_others = array_filter(
	get_plugins(),
	function ( $plugin, $file ) {
		return WP_UNINSTALL_PLUGIN !== $file && 'copy-to-clipboard' === $plugin['TextDomain'];
	},
	ARRAY_FILTER_USE_BOTH
);

if ( ! $pxlabsc2c_others ) {
	if ( is_multisite() ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $pxlabsc2c_site ) {
			switch_to_blog( $pxlabsc2c_site );
			pxlabsc2c_uninstall_site();
			restore_current_blog();
		}
	} else {
		pxlabsc2c_uninstall_site();
	}
}

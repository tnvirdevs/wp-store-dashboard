<?php
/**
 * Fired when the plugin is uninstalled.
 * Drops all custom tables and deletes all plugin options.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Drop custom tables
$tables = [
    $wpdb->prefix . 'wsd_visits',
    $wpdb->prefix . 'wsd_sessions',
    $wpdb->prefix . 'wsd_abandoned_carts',
];

foreach ( $tables as $table ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

// Delete all plugin options
$options = [
    'wsd_db_version',
    'wsd_tracker_type',
    'wsd_ga4_property_id',
    'wsd_ga4_credentials',
    'wsd_abandoned_timeout',
    'wsd_cache_ttl',
    'wsd_exclude_roles',
    'wsd_bot_filtering',
    'wsd_data_retention_days',
];

foreach ( $options as $option ) {
    delete_option( $option );
}

// Remove all wsd_ transients
$wpdb->query(
    "DELETE FROM {$wpdb->options}
     WHERE option_name LIKE '_transient_wsd_%'
     OR option_name LIKE '_transient_timeout_wsd_%'"
);

// Clear scheduled cron events
wp_clear_scheduled_hook( 'wsd_process_abandoned_carts' );
wp_clear_scheduled_hook( 'wsd_flush_visit_queue' );
wp_clear_scheduled_hook( 'wsd_purge_old_data' );

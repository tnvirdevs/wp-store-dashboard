<?php
namespace WPStoreDashboard\Core;
defined( 'ABSPATH' ) || exit;

class Activator {

    public static function run() {
        Database::install();
        self::set_defaults();
        self::schedule_crons();
        flush_rewrite_rules();
    }

    private static function set_defaults() {
        $defaults = [
            'wsd_tracker_type'        => 'php',
            'wsd_ga4_property_id'     => '',
            'wsd_ga4_credentials'     => '',
            'wsd_abandoned_timeout'   => 60,
            'wsd_cache_ttl'           => 15,
            'wsd_exclude_roles'       => [ 'administrator' ],
            'wsd_bot_filtering'       => 1,
            'wsd_data_retention_days' => 90,
        ];
        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                add_option( $key, $value, '', 'no' );
            }
        }
    }

    private static function schedule_crons() {
        if ( ! wp_next_scheduled( 'wsd_process_abandoned_carts' ) ) {
            wp_schedule_event( time(), 'wsd_every_15_min', 'wsd_process_abandoned_carts' );
        }
        if ( ! wp_next_scheduled( 'wsd_flush_visit_queue' ) ) {
            wp_schedule_event( time(), 'wsd_every_minute', 'wsd_flush_visit_queue' );
        }
        if ( ! wp_next_scheduled( 'wsd_purge_old_data' ) ) {
            wp_schedule_event( time(), 'daily', 'wsd_purge_old_data' );
        }
    }
}

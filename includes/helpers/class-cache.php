<?php
namespace WPStoreDashboard\Helpers;
defined( 'ABSPATH' ) || exit;

class Cache {
    private static $prefix = 'wsd_';

    public static function get( $key ) {
        $value = get_transient( self::key( $key ) );
        return false !== $value ? $value : null;
    }

    public static function set( $key, $value, $ttl = 0 ) {
        if ( 0 === $ttl ) {
            $ttl = (int) get_option( 'wsd_cache_ttl', 15 ) * 60;
        }
        set_transient( self::key( $key ), $value, $ttl );
    }

    public static function delete( $key ) {
        delete_transient( self::key( $key ) );
    }

    public static function flush_all() {
        global $wpdb;
        $like = $wpdb->esc_like( '_transient_' . self::$prefix ) . '%';
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) );
        $like2 = $wpdb->esc_like( '_transient_timeout_' . self::$prefix ) . '%';
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like2 ) );
    }

    public static function flush_group( $group ) {
        global $wpdb;
        $like = $wpdb->esc_like( '_transient_' . self::$prefix . $group ) . '%';
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) );
    }

    public static function purge_old_data_static() {
        global $wpdb;
        $days           = (int) get_option( 'wsd_data_retention_days', 90 );
        $visits_table   = \WPStoreDashboard\Core\Database::table( 'visits' );
        $sessions_table = \WPStoreDashboard\Core\Database::table( 'sessions' );
        $wpdb->query( $wpdb->prepare( "DELETE FROM `{$visits_table}` WHERE visited_at < DATE_SUB(NOW(), INTERVAL %d DAY)", $days ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM `{$sessions_table}` WHERE last_seen < DATE_SUB(NOW(), INTERVAL %d DAY)", $days ) );
    }

    private static function key( $key ) {
        return self::$prefix . substr( $key, 0, 155 );
    }
}

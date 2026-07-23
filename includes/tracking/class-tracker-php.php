<?php
namespace WPStoreDashboard\Tracking;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Security;
use WPStoreDashboard\Core\Database;

class TrackerPhp {
    private static $QUEUE_KEY   = 'wsd_visit_queue';
    private static $QUEUE_LIMIT = 200;

    public function inject_beacon() {
        if ( $this->should_skip() ) return;
        $endpoint = esc_url( rest_url( 'wsd/v1/track' ) );
        $nonce    = wp_create_nonce( 'wsd_track' );
        echo '<script>(function(){var sid=document.cookie.match(/wsd_sid=([^;]+)/);if(!sid){var r=Math.random().toString(36).substr(2);document.cookie="wsd_sid="+r+";path=/;max-age=31536000;SameSite=Lax";sid=[null,r];}var d={url:location.href,ref:document.referrer,ua:navigator.userAgent,sid:sid[1]};var x=new XMLHttpRequest();x.open("POST","' . $endpoint . '",true);x.setRequestHeader("Content-Type","application/json");x.setRequestHeader("X-WP-Nonce","' . esc_js($nonce) . '");x.send(JSON.stringify(d));})();</script>' . "\n";
    }

    public static function queue_hit( $data ) {
        $bot_filtering = (bool) get_option( 'wsd_bot_filtering', 1 );
        $ua = sanitize_text_field( wp_unslash( $data['ua'] ?? '' ) );
        if ( $bot_filtering && Security::is_bot( $ua ) ) return false;

        $ip  = self::get_real_ip();
        $hit = [
            'session_hash' => hash( 'sha256', sanitize_text_field( wp_unslash( $data['sid'] ?? '' ) ) . AUTH_SALT ),
            'ip_hash'      => Security::hash_ip( $ip ),
            'page_url'     => esc_url_raw( wp_unslash( $data['url'] ?? '' ) ),
            'referrer'     => esc_url_raw( wp_unslash( $data['ref'] ?? '' ) ),
            'device_type'  => Security::parse_device( $ua ),
            'browser'      => Security::parse_browser( $ua ),
            'visited_at'   => current_time( 'mysql', true ),
        ];

        $queue = get_option( self::$QUEUE_KEY, [] );
        $queue[] = $hit;
        if ( count( $queue ) >= self::$QUEUE_LIMIT ) {
            self::flush_queue( $queue );
            return true;
        }
        update_option( self::$QUEUE_KEY, $queue, false );
        return true;
    }

    public static function flush_queue_static() {
        $queue = get_option( self::$QUEUE_KEY, [] );
        if ( empty( $queue ) ) return;
        delete_option( self::$QUEUE_KEY );
        self::flush_queue( $queue );
    }

    private static function flush_queue( $queue ) {
        global $wpdb;
        $visits_table   = Database::table( 'visits' );
        $sessions_table = Database::table( 'sessions' );
        $sessions = [];

        foreach ( $queue as $hit ) {
            $sh = $hit['session_hash'];
            if ( ! isset( $sessions[$sh] ) ) {
                $sessions[$sh] = [ 'ip_hash'=>$hit['ip_hash'], 'device_type'=>$hit['device_type'],
                    'browser'=>$hit['browser'], 'first_visit'=>$hit['visited_at'],
                    'last_seen'=>$hit['visited_at'], 'page_count'=>0 ];
            }
            $sessions[$sh]['last_seen'] = $hit['visited_at'];
            $sessions[$sh]['page_count']++;
        }

        // Batch insert visits
        $values = []; $placeholders = [];
        foreach ( $queue as $hit ) {
            $placeholders[] = '(%s,%s,%s,%s)';
            array_push( $values, $hit['session_hash'], $hit['page_url'], $hit['referrer'], $hit['visited_at'] );
        }
        if ( ! empty( $placeholders ) ) {
            $sql = "INSERT INTO `{$visits_table}` (session_hash,page_url,referrer,visited_at) VALUES " . implode(',', $placeholders);
            $wpdb->query( $wpdb->prepare( $sql, $values ) );
        }

        // Upsert sessions
        foreach ( $sessions as $sh => $s ) {
            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$sessions_table}` WHERE session_hash=%s", $sh ) );
            if ( $exists ) {
                $wpdb->query( $wpdb->prepare( "UPDATE `{$sessions_table}` SET last_seen=%s, page_count=page_count+%d, is_returning=1 WHERE session_hash=%s", $s['last_seen'], $s['page_count'], $sh ) );
            } else {
                $wpdb->insert( $sessions_table, [ 'session_hash'=>$sh, 'ip_hash'=>$s['ip_hash'], 'device_type'=>$s['device_type'], 'browser'=>$s['browser'], 'first_visit'=>$s['first_visit'], 'last_seen'=>$s['last_seen'], 'page_count'=>$s['page_count'], 'is_returning'=>0 ], ['%s','%s','%s','%s','%s','%s','%d','%d'] );
            }
        }
    }

    private function should_skip() {
        if ( ! is_user_logged_in() ) return false;
        $exclude = (array) get_option( 'wsd_exclude_roles', ['administrator'] );
        $user    = wp_get_current_user();
        return (bool) array_intersect( $exclude, (array) $user->roles );
    }

    private static function get_real_ip() {
        foreach ( ['HTTP_CF_CONNECTING_IP','HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $h ) {
            if ( ! empty( $_SERVER[$h] ) ) {
                $ip = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[$h] ) ) );
                return trim( $ip[0] );
            }
        }
        return '0.0.0.0';
    }
}

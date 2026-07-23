<?php
namespace WPStoreDashboard\Helpers;
defined( 'ABSPATH' ) || exit;

class Security {

    public static function hash_ip( $ip ) {
        return hash( 'sha256', $ip . ( defined( 'NONCE_SALT' ) ? NONCE_SALT : wp_salt() ) );
    }

    public static function encrypt( $data ) {
        if ( empty( $data ) ) return '';
        $key = self::encryption_key();
        $iv  = openssl_random_pseudo_bytes( 16 );
        $enc = openssl_encrypt( $data, 'AES-256-CBC', $key, 0, $iv );
        return base64_encode( $iv . $enc );
    }

    public static function decrypt( $data ) {
        if ( empty( $data ) ) return '';
        $key    = self::encryption_key();
        $raw    = base64_decode( $data );
        $iv     = substr( $raw, 0, 16 );
        $enc    = substr( $raw, 16 );
        $result = openssl_decrypt( $enc, 'AES-256-CBC', $key, 0, $iv );
        return $result !== false ? $result : '';
    }

    public static function sanitize_period( $period ) {
        return in_array( $period, [ '24h', '7d', '30d' ], true ) ? $period : '7d';
    }

    public static function current_user_can() {
        return current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' );
    }

    public static function is_bot( $user_agent ) {
        if ( empty( $user_agent ) ) return true;
        $bots = [ 'bot','crawl','spider','slurp','mediapartners','archiver','facebookexternalhit',
            'twitterbot','pinterest','linkedinbot','googlebot','bingbot','yandex','baidu',
            'duckduckbot','semrush','ahrefs','mj12bot','dotbot','rogerbot' ];
        $ua = strtolower( $user_agent );
        foreach ( $bots as $bot ) {
            if ( strpos( $ua, $bot ) !== false ) return true;
        }
        return false;
    }

    public static function parse_device( $ua ) {
        $ua = strtolower( $ua );
        if ( preg_match( '/tablet|ipad|playbook|silk/', $ua ) ) return 'tablet';
        if ( preg_match( '/mobile|iphone|ipod|android.*mobile|windows phone/', $ua ) ) return 'mobile';
        return 'desktop';
    }

    public static function parse_browser( $ua ) {
        $ua  = strtolower( $ua );
        $map = [ 'edg'=>'Edge','opr'=>'Opera','chrome'=>'Chrome','firefox'=>'Firefox',
                 'safari'=>'Safari','msie'=>'IE','trident'=>'IE' ];
        foreach ( $map as $token => $name ) {
            if ( strpos( $ua, $token ) !== false ) return $name;
        }
        return 'Other';
    }

    private static function encryption_key() {
        $salt = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
        return substr( hash( 'sha256', $salt ), 0, 32 );
    }
}

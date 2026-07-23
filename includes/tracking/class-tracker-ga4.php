<?php
namespace WPStoreDashboard\Tracking;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Security;
use WPStoreDashboard\Helpers\Cache;

class TrackerGa4 {
    private static $API_BASE = 'https://analyticsdata.googleapis.com/v1beta';

    public function inject_beacon() { /* GA4 uses its own JS */ }

    public function get_visitors( $period ) {
        $cache_key = 'ga4_visitors_' . $period;
        $cached = Cache::get( $cache_key );
        if ( null !== $cached ) return $cached;

        $token = $this->get_access_token();
        if ( is_wp_error( $token ) ) return self::empty_stats();

        $property_id = get_option( 'wsd_ga4_property_id', '' );
        if ( empty( $property_id ) ) return self::empty_stats();

        $body = [ 'dateRanges' => [$this->period_to_range($period)], 'metrics' => [['name'=>'sessions'],['name'=>'newUsers'],['name'=>'totalUsers']] ];
        $result = $this->run_report( $body, $property_id, $token );
        if ( is_wp_error( $result ) ) return self::empty_stats();

        $row  = $result['rows'][0]['metricValues'] ?? [];
        $data = [
            'total_sessions'     => (int)($row[0]['value']??0),
            'new_visitors'       => (int)($row[1]['value']??0),
            'returning_visitors' => max(0,(int)($row[2]['value']??0)-(int)($row[1]['value']??0)),
            'devices'            => ['mobile'=>0,'tablet'=>0,'desktop'=>0],
        ];
        Cache::set( $cache_key, $data );
        return $data;
    }

    public function get_visitors_timeseries( $period ) {
        return [];
    }

    private function run_report( $body, $property_id, $token ) {
        $url = self::$API_BASE . "/properties/{$property_id}:runReport";
        $response = wp_remote_post( $url, [
            'timeout' => 15,
            'headers' => [ 'Authorization'=>'Bearer '.$token, 'Content-Type'=>'application/json' ],
            'body'    => wp_json_encode( $body ),
        ] );
        if ( is_wp_error( $response ) ) return $response;
        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== (int) $code ) return new \WP_Error( 'ga4_api', 'GA4 API error ' . $code );
        return json_decode( wp_remote_retrieve_body( $response ), true );
    }

    private function get_access_token() {
        $cached = Cache::get( 'ga4_access_token' );
        if ( null !== $cached ) return $cached;

        $encrypted_json = get_option( 'wsd_ga4_credentials', '' );
        if ( empty( $encrypted_json ) ) return new \WP_Error( 'no_creds', 'GA4 credentials not set' );

        $json  = Security::decrypt( $encrypted_json );
        $creds = json_decode( $json, true );
        if ( empty( $creds['client_email'] ) || empty( $creds['private_key'] ) ) return new \WP_Error( 'bad_creds', 'Invalid GA4 credentials' );

        $now     = time();
        $header  = $this->b64u( wp_json_encode(['alg'=>'RS256','typ'=>'JWT']) );
        $payload = $this->b64u( wp_json_encode(['iss'=>$creds['client_email'],'scope'=>'https://www.googleapis.com/auth/analytics.readonly','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600]) );
        $input   = $header.'.'.$payload;
        $key     = openssl_pkey_get_private( $creds['private_key'] );
        if ( ! $key ) return new \WP_Error( 'bad_key', 'Could not load GA4 private key' );
        openssl_sign( $input, $sig, $key, OPENSSL_ALGO_SHA256 );
        $jwt = $input.'.'.$this->b64u($sig);

        $response = wp_remote_post( 'https://oauth2.googleapis.com/token', [ 'timeout'=>15, 'body'=>['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt] ] );
        if ( is_wp_error( $response ) ) return $response;
        $data  = json_decode( wp_remote_retrieve_body($response), true );
        $token = $data['access_token'] ?? '';
        if ( empty($token) ) return new \WP_Error( 'no_token', 'Could not get GA4 token' );
        Cache::set( 'ga4_access_token', $token, 55*60 );
        return $token;
    }

    private function period_to_range( $period ) {
        switch ( $period ) {
            case '24h':  return ['startDate'=>'today','endDate'=>'today'];
            case '30d':  return ['startDate'=>'29daysAgo','endDate'=>'today'];
            default:     return ['startDate'=>'6daysAgo','endDate'=>'today'];
        }
    }

    private function b64u( $data ) {
        return rtrim( strtr( base64_encode($data), '+/', '-_' ), '=' );
    }

    private static function empty_stats() {
        return ['total_sessions'=>0,'new_visitors'=>0,'returning_visitors'=>0,'devices'=>['mobile'=>0,'tablet'=>0,'desktop'=>0]];
    }
}

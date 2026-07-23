<?php
namespace WPStoreDashboard\Api;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Tracking\TrackerPhp;

class RestTracker extends RestBase {
    public function register_routes() {
        register_rest_route($this->namespace,'/track',[['methods'=>\WP_REST_Server::CREATABLE,'callback'=>[$this,'handle_hit'],'permission_callback'=>'__return_true','args'=>['url'=>['type'=>'string','required'=>true,'sanitize_callback'=>'esc_url_raw'],'ref'=>['type'=>'string','default'=>'','sanitize_callback'=>'esc_url_raw'],'ua'=>['type'=>'string','default'=>'','sanitize_callback'=>'sanitize_text_field'],'sid'=>['type'=>'string','required'=>true,'sanitize_callback'=>'sanitize_text_field']]]]);
    }
    public function handle_hit( $request ) {
        if ( 'php' !== get_option('wsd_tracker_type','php') ) return new \WP_REST_Response(['ok'=>true],200);
        if ( $this->is_rate_limited() ) return new \WP_REST_Response(['ok'=>false,'reason'=>'rate_limit'],429);
        if ( strpos($request->get_param('url'), admin_url()) !== false ) return new \WP_REST_Response(['ok'=>true],200);
        TrackerPhp::queue_hit(['url'=>$request->get_param('url'),'ref'=>$request->get_param('ref'),'ua'=>$request->get_param('ua'),'sid'=>$request->get_param('sid')]);
        $r = new \WP_REST_Response(['ok'=>true],200);
        $r->header('Cache-Control','no-store,no-cache,must-revalidate');
        return $r;
    }
    private function is_rate_limited() {
        $ip    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $key   = 'wsd_rl_'.md5($ip);
        $count = (int)get_transient($key);
        if ( $count >= 60 ) return true;
        set_transient($key, $count+1, 60);
        return false;
    }
}

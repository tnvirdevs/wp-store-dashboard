<?php
namespace WPStoreDashboard\Api;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Cache;

class RestCache extends RestBase {
    public function register_routes() {
        register_rest_route($this->namespace,'/cache/flush',[['methods'=>\WP_REST_Server::CREATABLE,'callback'=>[$this,'flush'],'permission_callback'=>[$this,'admin_permissions']]]);
    }
    public function flush( $r ) {
        Cache::flush_all();
        return $this->success(['message'=>'Cache flushed.']);
    }
}

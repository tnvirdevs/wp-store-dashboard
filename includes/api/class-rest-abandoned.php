<?php
namespace WPStoreDashboard\Api;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Analytics\AbandonedCart;

class RestAbandoned extends RestBase {
    public function register_routes() {
        register_rest_route($this->namespace,'/abandoned',[['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_stats'],'permission_callback'=>[$this,'admin_permissions'],'args'=>$this->period_param()]]);
        register_rest_route($this->namespace,'/abandoned/recent',[['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_recent'],'permission_callback'=>[$this,'admin_permissions'],'args'=>['limit'=>['type'=>'integer','default'=>10,'minimum'=>1,'maximum'=>50]]]]);
    }
    public function get_stats($r)  { return $this->success(AbandonedCart::get_stats($this->get_period($r))); }
    public function get_recent($r) { return $this->success(['carts'=>AbandonedCart::get_recent((int)($r->get_param('limit')??10))]); }
}

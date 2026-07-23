<?php
namespace WPStoreDashboard\Api;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Analytics\Orders;

class RestOrders extends RestBase {
    public function register_routes() {
        register_rest_route($this->namespace,'/orders',[['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_stats'],'permission_callback'=>[$this,'admin_permissions'],'args'=>$this->period_param()]]);
        register_rest_route($this->namespace,'/orders/chart',[['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_chart'],'permission_callback'=>[$this,'admin_permissions'],'args'=>$this->period_param()]]);
        register_rest_route($this->namespace,'/orders/recent',[['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_recent'],'permission_callback'=>[$this,'admin_permissions'],'args'=>['limit'=>['type'=>'integer','default'=>10,'minimum'=>1,'maximum'=>50]]]]);
    }
    public function get_stats($r)  { return $this->success(Orders::get_stats($this->get_period($r))); }
    public function get_chart($r)  { return $this->success(['chart'=>Orders::get_chart_data($this->get_period($r))]); }
    public function get_recent($r) { return $this->success(['orders'=>Orders::get_recent((int)($r->get_param('limit')??10))]); }
}

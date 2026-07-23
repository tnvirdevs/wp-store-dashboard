<?php
namespace WPStoreDashboard\Api;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Analytics\Traffic;

class RestTraffic extends RestBase {
    public function register_routes() {
        register_rest_route($this->namespace,'/traffic',[['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_stats'],'permission_callback'=>[$this,'admin_permissions'],'args'=>$this->period_param()]]);
        register_rest_route($this->namespace,'/traffic/chart',[['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_chart'],'permission_callback'=>[$this,'admin_permissions'],'args'=>$this->period_param()]]);
    }
    public function get_stats($r) { return $this->success(Traffic::get_stats($this->get_period($r))); }
    public function get_chart($r) { return $this->success(['chart'=>Traffic::get_chart_data($this->get_period($r))]); }
}

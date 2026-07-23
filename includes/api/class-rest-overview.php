<?php
namespace WPStoreDashboard\Api;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Analytics\Orders;
use WPStoreDashboard\Analytics\Traffic;
use WPStoreDashboard\Analytics\AbandonedCart;

class RestOverview extends RestBase {
    public function register_routes() {
        register_rest_route( $this->namespace, '/overview', [['methods'=>\WP_REST_Server::READABLE,'callback'=>[$this,'get_overview'],'permission_callback'=>[$this,'admin_permissions'],'args'=>$this->period_param()]] );
    }
    public function get_overview( $request ) {
        $period = $this->get_period($request);
        return $this->success(['period'=>$period,'orders'=>Orders::get_stats($period),'traffic'=>Traffic::get_stats($period),'abandoned'=>AbandonedCart::get_stats($period)]);
    }
}

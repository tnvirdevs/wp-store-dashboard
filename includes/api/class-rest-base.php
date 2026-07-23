<?php
namespace WPStoreDashboard\Api;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Security;

abstract class RestBase extends \WP_REST_Controller {
    protected $namespace = 'wsd/v1';

    public function admin_permissions() {
        return Security::current_user_can();
    }
    protected function get_period( $request ) {
        return Security::sanitize_period( $request->get_param('period') ?? '7d' );
    }
    protected function success( $data ) {
        $r = new \WP_REST_Response( array_merge(['success'=>true], $data), 200 );
        $r->header('Cache-Control','no-store,no-cache,must-revalidate');
        return $r;
    }
    protected function period_param() {
        return ['period'=>['description'=>'Time period','type'=>'string','enum'=>['24h','7d','30d'],'default'=>'7d','sanitize_callback'=>['WPStoreDashboard\Helpers\Security','sanitize_period']]];
    }
}

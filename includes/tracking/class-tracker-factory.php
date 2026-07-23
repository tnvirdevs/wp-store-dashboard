<?php
namespace WPStoreDashboard\Tracking;
defined( 'ABSPATH' ) || exit;

class TrackerFactory {
    public static function make() {
        $type = get_option( 'wsd_tracker_type', 'php' );
        return ( 'ga4' === $type ) ? new TrackerGa4() : new TrackerPhp();
    }
}

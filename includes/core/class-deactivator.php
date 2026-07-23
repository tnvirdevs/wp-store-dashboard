<?php
namespace WPStoreDashboard\Core;
defined( 'ABSPATH' ) || exit;

class Deactivator {

    public static function run() {
        wp_clear_scheduled_hook( 'wsd_process_abandoned_carts' );
        wp_clear_scheduled_hook( 'wsd_flush_visit_queue' );
        wp_clear_scheduled_hook( 'wsd_purge_old_data' );
        flush_rewrite_rules();
    }
}

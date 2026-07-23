<?php
namespace WPStoreDashboard;
defined( 'ABSPATH' ) || exit;

final class Plugin {

    private static $instance = null;
    private $loader;

    private function __construct() {}

    public static function instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    public function init() {
        $this->loader = new Core\Loader();
        load_plugin_textdomain( 'wp-store-dashboard', false, dirname( WSD_BASENAME ) . '/languages' );
        $this->register_modules();
        $this->loader->run();
    }

    private function register_modules() {

        // ── Cron schedules — every request ───────────────────────────────────
        add_filter( 'cron_schedules', [ $this, 'register_cron_schedules' ] );

        // ── Static cron callbacks ─────────────────────────────────────────────
        add_action( 'wsd_flush_visit_queue', [ 'WPStoreDashboard\Tracking\TrackerPhp', 'flush_queue_static' ] );
        add_action( 'wsd_purge_old_data',    [ 'WPStoreDashboard\Helpers\Cache',       'purge_old_data_static' ] );

        // ── Admin ─────────────────────────────────────────────────────────────
        if ( is_admin() ) {
            $dashboard = new Admin\Dashboard();

            // current_screen fires after the screen is identified — safe to check ID
            $this->loader->add_action( 'current_screen',        $dashboard, 'maybe_hijack', 10, 1 );
            $this->loader->add_action( 'admin_enqueue_scripts', $dashboard, 'enqueue_assets' );

            $settings = new Admin\Settings();
            $this->loader->add_action( 'admin_menu',            $settings,  'add_page' );
            $this->loader->add_action( 'admin_init',            $settings,  'register_settings' );
            $this->loader->add_action( 'admin_enqueue_scripts', $settings,  'enqueue_assets' );
            $this->loader->add_filter(
                'plugin_action_links_' . WSD_BASENAME,
                $settings, 'action_links'
            );
        }

        // ── Frontend tracker beacon ───────────────────────────────────────────
        if ( ! is_admin() && 'php' === get_option( 'wsd_tracker_type', 'php' ) ) {
            $tracker = new Tracking\TrackerPhp();
            $this->loader->add_action( 'wp_footer', $tracker, 'inject_beacon', 100 );
        }

        // ── WooCommerce abandoned cart ────────────────────────────────────────
        if ( function_exists( 'WC' ) || class_exists( 'WooCommerce' ) ) {
            $abandoned = new Analytics\AbandonedCart();
            $this->loader->add_action( 'woocommerce_add_to_cart',      $abandoned, 'on_add_to_cart',    10, 6 );
            $this->loader->add_action( 'woocommerce_cart_item_removed', $abandoned, 'on_cart_changed'         );
            $this->loader->add_action( 'woocommerce_thankyou',          $abandoned, 'on_order_complete', 10, 1 );
            $this->loader->add_action( 'woocommerce_cart_emptied',      $abandoned, 'on_cart_emptied'         );
            $this->loader->add_action( 'wsd_process_abandoned_carts',   $abandoned, 'process_abandoned'       );
        }

        // ── REST API ──────────────────────────────────────────────────────────
        $this->loader->add_action( 'rest_api_init', $this, 'register_rest_routes' );
    }

    public function register_cron_schedules( $schedules ) {
        $schedules['wsd_every_minute'] = [ 'interval' => 60,  'display' => 'Every Minute (WSD)' ];
        $schedules['wsd_every_15_min'] = [ 'interval' => 900, 'display' => 'Every 15 Minutes (WSD)' ];
        return $schedules;
    }

    public function register_rest_routes() {
        ( new Api\RestOverview()  )->register_routes();
        ( new Api\RestOrders()    )->register_routes();
        ( new Api\RestTraffic()   )->register_routes();
        ( new Api\RestAbandoned() )->register_routes();
        ( new Api\RestTracker()   )->register_routes();
        ( new Api\RestCache()     )->register_routes();
    }
}

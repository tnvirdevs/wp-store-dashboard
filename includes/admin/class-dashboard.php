<?php
namespace WPStoreDashboard\Admin;
defined( 'ABSPATH' ) || exit;

/**
 * Dashboard controller.
 *
 * Strategy: bypass wp_add_dashboard_widget entirely.
 * Instead we:
 *  1. Hook into current_screen to detect the dashboard page
 *  2. Clear all meta boxes so the widget columns render empty
 *  3. Inject our HTML via admin_notices (fires reliably on every admin page)
 *  4. Hide the now-empty WP widget containers with inline CSS
 *
 * This avoids all meta box order/visibility user-meta conflicts.
 */
class Dashboard {

    /**
     * Called on current_screen. Wires up dashboard-specific hooks only
     * when we're actually on the dashboard page.
     */
    public function maybe_hijack( $screen ) {
        if ( ! $screen || $screen->id !== 'dashboard' ) {
            return;
        }

        // Clear every meta box at the last possible moment
        add_action( 'wp_dashboard_setup', function () {
            global $wp_meta_boxes;
            $wp_meta_boxes['dashboard'] = [];
            remove_action( 'welcome_panel', 'wp_welcome_panel' );
            remove_all_actions( 'welcome_panel' );
            update_user_meta( get_current_user_id(), 'show_welcome_panel', 0 );
        }, PHP_INT_MAX );

        // Inject our dashboard HTML — admin_notices fires reliably before
        // the meta box columns, so our content appears first
        add_action( 'admin_notices', [ $this, 'render' ] );

        // Hide the empty WP widget columns + default dashboard headings
        add_action( 'admin_head', [ $this, 'inject_hide_css' ] );
    }

    /** Output hiding CSS inline in <head> — no external file needed here */
    public function inject_hide_css() {
        echo '<style>
            #wpbody-content > .wrap > h1,
            #dashboard-widgets-wrap,
            #screen-meta-links { display: none !important; }
            #wpbody-content > .wrap { padding-top: 0 !important; }
            #wsd-app { margin-top: 0; }
        </style>';
    }

    /** Render our full dashboard */
    public function render() {
        require_once WSD_PATH . 'templates/dashboard.php';
    }

    /** Enqueue assets — only on dashboard page */
    public function enqueue_assets( $hook ) {
        if ( 'index.php' !== $hook ) {
            return;
        }

        wp_enqueue_script(
            'chartjs',
            'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js',
            [], null, true
        );
        wp_enqueue_style(
            'wsd-dashboard',
            WSD_URL . 'assets/css/dashboard.css',
            [], WSD_VERSION
        );
        wp_enqueue_script(
            'wsd-dashboard',
            WSD_URL . 'assets/js/dashboard.js',
            [ 'chartjs' ], WSD_VERSION, true
        );

        wp_localize_script( 'wsd-dashboard', 'WSD', [
            'restUrl'     => esc_url_raw( rest_url( 'wsd/v1/' ) ),
            'nonce'       => wp_create_nonce( 'wp_rest' ),
            'currency'    => function_exists( 'get_woocommerce_currency_symbol' )
                                ? get_woocommerce_currency_symbol() : '$',
            'hasWoo'      => class_exists( 'WooCommerce' ) ? 'yes' : 'no',
            'trackerType' => get_option( 'wsd_tracker_type', 'php' ),
            'settingsUrl' => admin_url( 'admin.php?page=wsd-settings' ),
            'i18n'        => [
                'loading' => __( 'Loading...', 'wp-store-dashboard' ),
                'error'   => __( 'Failed to load data.', 'wp-store-dashboard' ),
                'noData'  => __( 'No data for this period.', 'wp-store-dashboard' ),
            ],
        ] );
    }
}

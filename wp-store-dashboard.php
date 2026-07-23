<?php
/**
 * Plugin Name:       WP Store Dashboard
 * Plugin URI:        https://github.com/tnvirdevs/wp-store-dashboard
 * Description:       A Shopify-like analytics dashboard for WordPress & WooCommerce. Tracks visitors, orders, revenue, and abandoned carts.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WP Store Dashboard
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-store-dashboard
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 */

defined( 'ABSPATH' ) || exit;

// â”€â”€ PHP version gate â€” prevents fatal if host runs old PHP â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
    add_action( 'admin_notices', function () {
        echo '<div class="notice notice-error"><p><strong>WP Store Dashboard</strong> requires PHP 7.4 or higher. Your server is running PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.</p></div>';
    } );
    return; // Stop loading entirely
}

// â”€â”€ Constants â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
define( 'WSD_VERSION',    '1.0.1' );
define( 'WSD_DB_VERSION', '1.0.0' );
define( 'WSD_FILE',       __FILE__ );
define( 'WSD_PATH',       plugin_dir_path( __FILE__ ) );
define( 'WSD_URL',        plugin_dir_url( __FILE__ ) );
define( 'WSD_BASENAME',   plugin_basename( __FILE__ ) );

// â”€â”€ Explicit file loader â€” no autoloader magic â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function wsd_load_files() {
    $files = [
        // Helpers first (no dependencies)
        'includes/helpers/class-security.php',
        'includes/helpers/class-cache.php',
        'includes/helpers/class-date-helper.php',
        'includes/helpers/class-format-helper.php',
        // Core
        'includes/core/class-loader.php',
        'includes/core/class-database.php',
        'includes/core/class-activator.php',
        'includes/core/class-deactivator.php',
        // Tracking
        'includes/tracking/class-tracker-factory.php',
        'includes/tracking/class-tracker-php.php',
        'includes/tracking/class-tracker-ga4.php',
        // Analytics
        'includes/analytics/class-orders.php',
        'includes/analytics/class-traffic.php',
        'includes/analytics/class-abandoned-cart.php',
        // API
        'includes/api/class-rest-base.php',
        'includes/api/class-rest-overview.php',
        'includes/api/class-rest-orders.php',
        'includes/api/class-rest-traffic.php',
        'includes/api/class-rest-abandoned.php',
        'includes/api/class-rest-tracker.php',
        'includes/api/class-rest-cache.php',
        // Admin
        'includes/admin/class-settings-fields.php',
        'includes/admin/class-settings.php',
        'includes/admin/class-dashboard.php',
        // Main orchestrator
        'includes/class-plugin.php',
    ];

    foreach ( $files as $file ) {
        $path = WSD_PATH . $file;
        if ( ! file_exists( $path ) ) {
            // Log missing file but don't fatal â€” allows graceful degradation
            error_log( '[WP Store Dashboard] Missing file: ' . $path );
            continue;
        }
        require_once $path;
    }
}

// â”€â”€ WooCommerce HPOS Compatibility â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables', WSD_FILE, true
        );
    }
} );

// â”€â”€ Activation â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
register_activation_hook( WSD_FILE, function () {
    wsd_load_files();
    \WPStoreDashboard\Core\Activator::run();
} );

// â”€â”€ Deactivation â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
register_deactivation_hook( WSD_FILE, function () {
    if ( class_exists( '\WPStoreDashboard\Core\Deactivator' ) ) {
        \WPStoreDashboard\Core\Deactivator::run();
    }
} );

// â”€â”€ Boot â€” wrapped in try/catch so one bug can't kill the whole admin â”€â”€â”€â”€â”€â”€â”€â”€
add_action( 'plugins_loaded', function () {
    try {
        wsd_load_files();

        // Run DB migrations if schema version changed
        $installed = get_option( 'wsd_db_version', '0' );
        if ( version_compare( $installed, WSD_DB_VERSION, '<' ) ) {
            \WPStoreDashboard\Core\Activator::run();
        }

        \WPStoreDashboard\Plugin::instance()->init();

    } catch ( \Throwable $e ) {
        // PHP 7+ Throwable catches both Error and Exception
        error_log( '[WP Store Dashboard] Fatal: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() );
        add_action( 'admin_notices', function () use ( $e ) {
            if ( ! current_user_can( 'manage_options' ) ) return;
            echo '<div class="notice notice-error"><p>'
                . '<strong>WP Store Dashboard error:</strong> '
                . esc_html( $e->getMessage() )
                . ' <em>(' . esc_html( basename( $e->getFile() ) ) . ':' . (int) $e->getLine() . ')</em>'
                . '</p></div>';
        } );
    }
}, 20 );


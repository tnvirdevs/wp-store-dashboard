<?php
namespace WPStoreDashboard\Helpers;
defined( 'ABSPATH' ) || exit;

class FormatHelper {

    public static function currency( $amount ) {
        if ( function_exists( 'wc_price' ) ) return wp_strip_all_tags( wc_price( $amount ) );
        return number_format_i18n( $amount, 2 );
    }

    public static function currency_symbol() {
        if ( function_exists( 'get_woocommerce_currency_symbol' ) ) return get_woocommerce_currency_symbol();
        return '$';
    }

    public static function percent_change( $current, $previous ) {
        if ( $previous == 0 ) return $current > 0 ? 100.0 : 0.0;
        return ( ( $current - $previous ) / $previous ) * 100;
    }
}

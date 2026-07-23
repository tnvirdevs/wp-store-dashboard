<?php
namespace WPStoreDashboard\Analytics;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Cache;
use WPStoreDashboard\Helpers\DateHelper;
use WPStoreDashboard\Core\Database;

class AbandonedCart {

    public function on_add_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
        $this->upsert_cart();
    }
    public function on_cart_changed() { $this->upsert_cart(); }
    public function on_cart_emptied() {
        global $wpdb;
        $table = Database::table('abandoned_carts');
        $sid   = self::get_session_id();
        $wpdb->delete( $table, ['session_id'=>$sid,'status'=>'active'], ['%s','%s'] );
    }
    public function on_order_complete( $order_id ) {
        if ( ! $order_id ) return;
        global $wpdb;
        $table = Database::table('abandoned_carts');
        $sid   = self::get_session_id();
        $wpdb->query( $wpdb->prepare( "UPDATE `{$table}` SET status='recovered', recovered_at=%s WHERE session_id=%s AND status!='recovered'", current_time('mysql',true), $sid ) );
        Cache::flush_group('abandoned');
    }
    public function process_abandoned() {
        global $wpdb;
        $table   = Database::table('abandoned_carts');
        $timeout = (int)get_option('wsd_abandoned_timeout', 60);
        $wpdb->query( $wpdb->prepare( "UPDATE `{$table}` SET status='abandoned' WHERE status='active' AND updated_at < DATE_SUB(NOW(), INTERVAL %d MINUTE)", $timeout ) );
        Cache::flush_group('abandoned');
    }

    public static function get_stats( $period ) {
        $cached = Cache::get('abandoned_stats_'.$period);
        if ( null !== $cached ) return $cached;
        global $wpdb;
        $table = Database::table('abandoned_carts');
        $range = DateHelper::period_to_sql($period);
        $row   = $wpdb->get_row( $wpdb->prepare(
            "SELECT SUM(CASE WHEN status='abandoned' THEN 1 ELSE 0 END) AS abandoned_count, SUM(CASE WHEN status='recovered' THEN 1 ELSE 0 END) AS recovered_count, SUM(CASE WHEN status='abandoned' THEN cart_total ELSE 0 END) AS abandoned_revenue, SUM(CASE WHEN status='recovered' THEN cart_total ELSE 0 END) AS recovered_revenue FROM `{$table}` WHERE created_at BETWEEN %s AND %s",
            $range['start'], $range['end']
        ), ARRAY_A );
        $ab    = (int)($row['abandoned_count']??0);
        $rec   = (int)($row['recovered_count']??0);
        $total = $ab + $rec;
        $rate  = $total > 0 ? round(($rec/$total)*100,1) : 0;
        $data  = ['abandoned_count'=>$ab,'recovered_count'=>$rec,'abandoned_revenue'=>round((float)($row['abandoned_revenue']??0),2),'recovered_revenue'=>round((float)($row['recovered_revenue']??0),2),'recovery_rate'=>$rate];
        Cache::set('abandoned_stats_'.$period, $data);
        return $data;
    }

    public static function get_recent( $limit = 10 ) {
        $cached = Cache::get('abandoned_recent_'.$limit);
        if ( null !== $cached ) return $cached;
        global $wpdb;
        $table = Database::table('abandoned_carts');
        $rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id,user_email,cart_total,status,created_at,updated_at FROM `{$table}` WHERE status='abandoned' ORDER BY updated_at DESC LIMIT %d", $limit ), ARRAY_A );
        $data  = [];
        foreach ( $rows as $row ) {
            $data[] = ['id'=>(int)$row['id'],'email'=>$row['user_email']?:__('Guest','wp-store-dashboard'),'cart_total'=>(float)$row['cart_total'],'status'=>$row['status'],'created_at'=>$row['created_at'],'updated_at'=>$row['updated_at']];
        }
        Cache::set('abandoned_recent_'.$limit, $data, 60);
        return $data;
    }

    private function upsert_cart() {
        if ( ! function_exists('WC') || ! WC()->cart ) return;
        $cart    = WC()->cart;
        $total   = (float)$cart->get_cart_contents_total();
        $sid     = self::get_session_id();
        $user    = wp_get_current_user();
        $uid     = $user->ID ?? 0;
        $email   = $user->user_email ?? '';
        if ( empty($email) && WC()->session ) {
            $customer = WC()->session->get('customer');
            $email    = sanitize_email($customer['email'] ?? '');
        }
        $contents = [];
        foreach ( $cart->get_cart() as $k => $item ) {
            $contents[$k] = ['product_id'=>$item['product_id'],'variation_id'=>$item['variation_id'],'quantity'=>$item['quantity']];
        }
        global $wpdb;
        $table   = Database::table('abandoned_carts');
        $now     = current_time('mysql',true);
        $exists  = $wpdb->get_var( $wpdb->prepare("SELECT id FROM `{$table}` WHERE session_id=%s", $sid) );
        if ( $exists ) {
            $wpdb->update($table,['cart_total'=>$total,'cart_contents'=>wp_json_encode($contents),'user_email'=>$email,'status'=>'active','updated_at'=>$now],['id'=>(int)$exists],['%f','%s','%s','%s','%s'],['%d']);
        } else {
            $wpdb->insert($table,['session_id'=>$sid,'user_id'=>$uid,'user_email'=>$email,'cart_total'=>$total,'cart_contents'=>wp_json_encode($contents),'status'=>'active','created_at'=>$now,'updated_at'=>$now],['%s','%d','%s','%f','%s','%s','%s','%s']);
        }
        Cache::flush_group('abandoned');
    }

    private static function get_session_id() {
        if ( function_exists('WC') && WC()->session ) return WC()->session->get_customer_id() ?: session_id();
        return session_id() ?: uniqid('wsd_',true);
    }
}

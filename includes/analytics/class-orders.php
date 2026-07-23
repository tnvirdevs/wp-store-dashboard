<?php
namespace WPStoreDashboard\Analytics;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Cache;
use WPStoreDashboard\Helpers\DateHelper;
use WPStoreDashboard\Helpers\FormatHelper;

class Orders {

    public static function get_stats( $period ) {
        $cached = Cache::get( 'orders_stats_'.$period );
        if ( null !== $cached ) return $cached;
        if ( ! function_exists( 'wc_get_orders' ) ) return self::empty_stats();

        $range    = DateHelper::period_to_sql( $period );
        $statuses = ['wc-completed'=>0,'wc-processing'=>0,'wc-pending'=>0,'wc-cancelled'=>0,'wc-refunded'=>0,'wc-on-hold'=>0];
        $revenue  = 0.0; $total_orders = 0; $total_items = 0;

        $orders = wc_get_orders(['limit'=>-1,'date_created'=>$range['start'].'...'.$range['end'],'status'=>array_keys($statuses),'return'=>'objects']);
        foreach ( $orders as $order ) {
            $status = 'wc-'.$order->get_status();
            if ( isset($statuses[$status]) ) $statuses[$status]++;
            $total_orders++;
            if ( in_array($status,['wc-completed','wc-processing'],true) ) {
                $revenue     += (float)$order->get_total();
                $total_items += (int)$order->get_item_count();
            }
        }
        $paid = max(1, $statuses['wc-completed'] + $statuses['wc-processing']);
        $data = [
            'total_orders'=>$total_orders,'total_revenue'=>round($revenue,2),
            'avg_order_value'=>round($revenue/$paid,2),'total_items_sold'=>$total_items,
            'by_status'=>['completed'=>$statuses['wc-completed'],'processing'=>$statuses['wc-processing'],
                'pending'=>$statuses['wc-pending'],'cancelled'=>$statuses['wc-cancelled'],
                'refunded'=>$statuses['wc-refunded'],'on_hold'=>$statuses['wc-on-hold']],
            'currency_symbol'=>FormatHelper::currency_symbol(),
        ];
        Cache::set( 'orders_stats_'.$period, $data );
        return $data;
    }

    public static function get_chart_data( $period ) {
        $cached = Cache::get( 'orders_chart_'.$period );
        if ( null !== $cached ) return $cached;
        if ( ! function_exists( 'wc_get_orders' ) ) return [];

        $slots = DateHelper::chart_slots( $period );
        $series = [];
        foreach ( $slots as $slot ) {
            $orders  = wc_get_orders(['limit'=>-1,'date_created'=>$slot['start'].'...'.$slot['end'],'status'=>['wc-completed','wc-processing'],'return'=>'objects']);
            $revenue = 0.0;
            foreach ( $orders as $o ) $revenue += (float)$o->get_total();
            $series[] = ['label'=>$slot['label'],'revenue'=>round($revenue,2),'orders'=>count($orders)];
        }
        Cache::set( 'orders_chart_'.$period, $series );
        return $series;
    }

    public static function get_recent( $limit = 10 ) {
        $cached = Cache::get( 'orders_recent_'.$limit );
        if ( null !== $cached ) return $cached;
        if ( ! function_exists( 'wc_get_orders' ) ) return [];

        $orders = wc_get_orders(['limit'=>$limit,'orderby'=>'date','order'=>'DESC','return'=>'objects']);
        $data = [];
        foreach ( $orders as $order ) {
            $data[] = [
                'id'=>$order->get_id(),'number'=>$order->get_order_number(),
                'customer'=>$order->get_formatted_billing_full_name()?:__('Guest','wp-store-dashboard'),
                'email'=>$order->get_billing_email(),'total'=>(float)$order->get_total(),
                'status'=>$order->get_status(),'items'=>$order->get_item_count(),
                'date'=>$order->get_date_created()?$order->get_date_created()->date('Y-m-d H:i'):'',
                'edit_url'=>get_edit_post_link($order->get_id(),'')?:'',
            ];
        }
        Cache::set( 'orders_recent_'.$limit, $data, 60 );
        return $data;
    }

    private static function empty_stats() {
        return ['total_orders'=>0,'total_revenue'=>0.0,'avg_order_value'=>0.0,'total_items_sold'=>0,
            'by_status'=>['completed'=>0,'processing'=>0,'pending'=>0,'cancelled'=>0,'refunded'=>0,'on_hold'=>0],
            'currency_symbol'=>'$'];
    }
}

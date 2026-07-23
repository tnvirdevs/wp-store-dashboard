<?php
namespace WPStoreDashboard\Analytics;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Cache;
use WPStoreDashboard\Helpers\DateHelper;
use WPStoreDashboard\Tracking\TrackerGa4;
use WPStoreDashboard\Core\Database;

class Traffic {

    public static function get_stats( $period ) {
        if ( 'ga4' === get_option('wsd_tracker_type','php') ) {
            $ga4 = new TrackerGa4();
            $r   = $ga4->get_visitors( $period );
            return is_wp_error($r) ? self::empty_stats() : $r;
        }
        $cached = Cache::get( 'traffic_stats_'.$period );
        if ( null !== $cached ) return $cached;

        global $wpdb;
        $table = Database::table('sessions');
        $range = DateHelper::period_to_sql($period);
        $row   = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) AS total_sessions, SUM(CASE WHEN is_returning=0 THEN 1 ELSE 0 END) AS new_visitors, SUM(CASE WHEN is_returning=1 THEN 1 ELSE 0 END) AS returning_visitors, SUM(CASE WHEN device_type='mobile' THEN 1 ELSE 0 END) AS mobile, SUM(CASE WHEN device_type='tablet' THEN 1 ELSE 0 END) AS tablet, SUM(CASE WHEN device_type='desktop' THEN 1 ELSE 0 END) AS desktop FROM `{$table}` WHERE first_visit BETWEEN %s AND %s",
            $range['start'], $range['end']
        ), ARRAY_A );

        $data = ['total_sessions'=>(int)($row['total_sessions']??0),'new_visitors'=>(int)($row['new_visitors']??0),'returning_visitors'=>(int)($row['returning_visitors']??0),'devices'=>['mobile'=>(int)($row['mobile']??0),'tablet'=>(int)($row['tablet']??0),'desktop'=>(int)($row['desktop']??0)]];
        Cache::set( 'traffic_stats_'.$period, $data );
        return $data;
    }

    public static function get_chart_data( $period ) {
        if ( 'ga4' === get_option('wsd_tracker_type','php') ) return [];
        $cached = Cache::get( 'traffic_chart_'.$period );
        if ( null !== $cached ) return $cached;

        global $wpdb;
        $table = Database::table('sessions');
        $slots = DateHelper::chart_slots($period);
        $series = [];
        foreach ( $slots as $slot ) {
            $count    = (int)$wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` WHERE first_visit BETWEEN %s AND %s", $slot['start'], $slot['end'] ) );
            $series[] = ['label'=>$slot['label'],'value'=>$count];
        }
        Cache::set( 'traffic_chart_'.$period, $series );
        return $series;
    }

    private static function empty_stats() {
        return ['total_sessions'=>0,'new_visitors'=>0,'returning_visitors'=>0,'devices'=>['mobile'=>0,'tablet'=>0,'desktop'=>0]];
    }
}

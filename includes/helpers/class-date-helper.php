<?php
namespace WPStoreDashboard\Helpers;
defined( 'ABSPATH' ) || exit;

class DateHelper {

    public static function period_to_sql( $period ) {
        $tz    = wp_timezone();
        $utc   = new \DateTimeZone( 'UTC' );
        $start = new \DateTime( 'now', $tz );
        switch ( $period ) {
            case '24h': $start->modify( '-24 hours' ); break;
            case '30d': $start->modify( '-30 days' ); $start->setTime(0,0,0); break;
            default:    $start->modify( '-7 days' );  $start->setTime(0,0,0); break;
        }
        $end = new \DateTime( 'now', $tz );
        $start->setTimezone( $utc );
        $end->setTimezone( $utc );
        return [ 'start' => $start->format('Y-m-d H:i:s'), 'end' => $end->format('Y-m-d H:i:s') ];
    }

    public static function chart_slots( $period ) {
        $slots = [];
        $tz    = wp_timezone();
        $utc   = new \DateTimeZone( 'UTC' );
        $now   = new \DateTime( 'now', $tz );

        if ( '24h' === $period ) {
            for ( $i = 23; $i >= 0; $i-- ) {
                $s = clone $now; $s->modify( "-{$i} hours" ); $s->setTime( (int)$s->format('H'), 0, 0 );
                $e = clone $s;   $e->modify( '+1 hour' );
                $label = $s->format( 'H:00' );
                $s->setTimezone($utc); $e->setTimezone($utc);
                $slots[] = [ 'label'=>$label, 'start'=>$s->format('Y-m-d H:i:s'), 'end'=>$e->format('Y-m-d H:i:s') ];
            }
        } else {
            $days = ( '30d' === $period ) ? 30 : 7;
            for ( $i = $days - 1; $i >= 0; $i-- ) {
                $d = clone $now; $d->modify( "-{$i} days" ); $d->setTime(0,0,0);
                $e = clone $d;   $e->modify( '+1 day' );
                $label = $d->format( 'M j' );
                $d->setTimezone($utc); $e->setTimezone($utc);
                $slots[] = [ 'label'=>$label, 'start'=>$d->format('Y-m-d H:i:s'), 'end'=>$e->format('Y-m-d H:i:s') ];
            }
        }
        return $slots;
    }
}

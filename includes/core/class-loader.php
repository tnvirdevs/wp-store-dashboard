<?php
namespace WPStoreDashboard\Core;
defined( 'ABSPATH' ) || exit;

class Loader {
    private $actions = [];
    private $filters = [];

    public function add_action( $hook, $component, $method, $priority = 10, $args = 1 ) {
        $this->actions[] = compact( 'hook', 'component', 'method', 'priority', 'args' );
    }

    public function add_filter( $hook, $component, $method, $priority = 10, $args = 1 ) {
        $this->filters[] = compact( 'hook', 'component', 'method', 'priority', 'args' );
    }

    public function run() {
        foreach ( $this->filters as $f ) {
            add_filter( $f['hook'], [ $f['component'], $f['method'] ], $f['priority'], $f['args'] );
        }
        foreach ( $this->actions as $a ) {
            add_action( $a['hook'], [ $a['component'], $a['method'] ], $a['priority'], $a['args'] );
        }
    }
}

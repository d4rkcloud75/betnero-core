<?php
// Per test-consenso.js: stampa i pezzi del banner (piede, testa, menu) come li scrive il plugin, senza WordPress.
define( 'ABSPATH', '/' );
define( 'BETNERO_CORE_DIR', dirname( __DIR__ ) . '/' );
$az = array();
function add_action( $h, $f, $p = 10 ) { $GLOBALS['az'][ $h ][] = $f; }
function add_filter( $h, $f, $p = 10 ) { add_action( $h, $f ); }
function apply_filters( $h, $v ) { return $v; }
function get_option() { return 1; }
function home_url( $p = '' ) { return 'https://www.betnero.it' . $p; }
function rest_url( $p ) { return 'https://www.betnero.it/wp-json/' . $p; }
function esc_url( $u ) { return $u; }
function esc_js( $u ) { return $u; }
function wp_json_encode( $x ) { return json_encode( $x ); }
function wp_parse_url( $u, $c ) { return parse_url( $u, $c ); }
function wp_dequeue_script() {}
function wp_dequeue_style() {}
function is_admin() { return false; }
function is_preview() { return false; }
function is_customize_preview() { return false; }
function did_action() { return 0; }
function do_action() {}
require BETNERO_CORE_DIR . 'inc/consenso.php';
require BETNERO_CORE_DIR . 'inc/analytics.php';
if ( 'menu' === $argv[1] ) {
	echo $az['render_block_core/navigation-link'][0]( '', array( 'attrs' => array( 'url' => '/privacy-policy.html' ) ) );
} else {
	foreach ( $az[ 'piede' === $argv[1] ? 'wp_footer' : 'wp_head' ] as $f ) {
		$f();
	}
}

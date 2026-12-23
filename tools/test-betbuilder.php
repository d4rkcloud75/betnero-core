<?php
// php tools/test-betbuilder.php : stima del Bet Builder contro le quote vere di Eurobet (quote salvate in bet-builder.json).
// Per aggiungere un esempio: le quote della partita nel file json e una riga in $casi.
define( 'ABSPATH', '/' );
define( 'HOUR_IN_SECONDS', 3600 );
function add_action() {}
function add_filter() {}
function add_shortcode() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
require __DIR__ . '/../inc/odds.php';
require __DIR__ . '/../inc/betcheck.php';

$dati = json_decode( file_get_contents( __DIR__ . '/bet-builder.json' ), true );
$casi = array( // partita, esiti, quota vera, scarto massimo
	array( 'roma', array( '1', 'O', 'NG' ), 6.64, 0.03 ),
	array( 'lecce', array( '2', 'O35', 'NG' ), 7.78, 0.13 ),
);
$male = 0;
foreach ( $casi as list( $k, $es, $vera, $max ) ) {
	$ev     = array( 'odds' => $dati[ $k ] );
	$s      = bnc_bb_stima( $ev, $es );
	$scarto = $s['q'] / $vera - 1;
	$somma  = array_sum( bnc_bb_risultati( $ev ) );
	$ok     = abs( $scarto ) <= $max && abs( $somma - 1 ) < 0.001;
	$male  += $ok ? 0 : 1;
	printf( "%s %s %s: stima %.2f, vera %.2f (%+.1f%%), equa %.2f, somma %.4f\n", $ok ? 'ok    ' : 'ERRORE', $k, implode( '+', $es ), $s['q'], $vera, $scarto * 100, 1 / $s['p'], $somma );
}
$solo = bnc_bb_stima( array( 'odds' => array( 'x' => array( $dati['roma']['Eurobet IT'][2] ) ) ), array( '1', 'O' ) );
$ok   = isset( $solo['q'] ) && $solo['q'] > 1;
$male += $ok ? 0 : 1;
echo ( $ok ? 'ok    ' : 'ERRORE' ) . " solo risultati esatti, senza 1X2 e Under/Over\n";
exit( $male ? 1 : 0 );

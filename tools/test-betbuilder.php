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
require __DIR__ . '/../inc/odds-page.php';

$dati = json_decode( file_get_contents( __DIR__ . '/bet-builder.json' ), true );
$casi = array( // partita, esiti, quota vera, scarto massimo
	array( 'roma', array( '1', 'O', 'NG' ), 6.64, 0.03 ),
	array( 'roma', array( '1', 'O', 'NG', 'TX' ), 53.11, 0.03 ), // Eurobet, con il pareggio nel primo tempo
	array( 'lecce', array( '2', 'O35', 'NG' ), 7.78, 0.03 ),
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
$ev    = array( 'odds' => $dati['roma'] );
$ris   = bnc_bb_risultati( $ev );
$somme = array();
foreach ( bnc_bb_tempi( $ev, $ris ) as list( $h, $a, $i, $j, $v ) ) {
	$somme[ "$h-$a" ] = ( isset( $somme[ "$h-$a" ] ) ? $somme[ "$h-$a" ] : 0 ) + $v;
}
$x1  = 1 / bnc_bb_stima( $ev, array( 'PX1' ) )['p'];
$ok  = 5.96 * 0.95 < $x1 && $x1 < 5.96 * 1.05; // parziale/finale X/1 di Bwin senza margine
foreach ( $ris as $k => $v ) {
	$ok = $ok && abs( $somme[ $k ] - $v ) < 0.000001;
}
$male += $ok ? 0 : 1;
printf( "%s primo tempo: X/1 equa %.2f (Bwin senza margine 5,96), risultati finali invariati\n", $ok ? 'ok    ' : 'ERRORE', $x1 );
$ok    = 0 === bnc_bb_stima( $ev, array( 'TO25', 'U15' ) )['p'] && bnc_bb_stima( $ev, array( 'P12', 'GG' ) )['p'] > 0;
$male += $ok ? 0 : 1;
echo ( $ok ? 'ok    ' : 'ERRORE' ) . " impossibile = 0, raro = stimato\n";
// con il parziale/finale di Bwin la rimonta 1/2 segue la sua quota (36): i soli gol a caso davano 71 di quota equa
$pf  = array( '1/1' => 1.93, '1/X' => 15.5, '1/2' => 36, 'X/1' => 5, 'X/X' => 10.5, 'X/2' => 16, '2/1' => 16.5, '2/X' => 17, '2/2' => 9.5 );
$ev['odds']['Bwin IT'][] = array( 'name' => 'Half Time / Full Time', 'odds' => array_map( function ( $k, $q ) { return array( 'label' => strtr( $k, array( '1' => 'Home', 'X' => 'Draw', '2' => 'Away', '/' => ' / ' ) ), 'odds' => $q ); }, array_keys( $pf ), $pf ) );
$q     = bnc_bb_stima( $ev, array( 'T1', '2' ) )['q'];
$ok    = abs( $q / 36 - 1 ) < 0.1;
$male += $ok ? 0 : 1;
printf( "%s rimonta 1/2: stima %.2f, Bwin 36\n", $ok ? 'ok    ' : 'ERRORE', $q );
$solo = bnc_bb_stima( array( 'odds' => array( 'x' => array( $dati['roma']['Eurobet IT'][2] ) ) ), array( '1', 'O' ) );
$ok   = isset( $solo['q'] ) && $solo['q'] > 1;
$male += $ok ? 0 : 1;
echo ( $ok ? 'ok    ' : 'ERRORE' ) . " solo risultati esatti, senza 1X2 e Under/Over\n";
exit( $male ? 1 : 0 );

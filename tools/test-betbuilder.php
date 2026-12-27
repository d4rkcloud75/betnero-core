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
	array( 'roma', array( '1', 'O', 'NG' ), 6.64, 0.08 ),
	array( 'roma', array( '1', 'O', 'NG', 'TX' ), 53.11, 0.03 ), // Eurobet, con il pareggio nel primo tempo
	array( 'lecce', array( '2', 'O35', 'NG' ), 7.78, 0.05 ),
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
// Bet Builder veri di Eurobet, 23 e 24/12/2026 (gli ultimi 6 da Andrea): partita, esiti, prezzo vero, scarto massimo
$veri = json_decode( file_get_contents( __DIR__ . '/bet-builder-veri.json' ), true );
foreach ( array(
	array( 'cagliari', '1.GG', 6.60, 0.05 ),
	array( 'cagliari', 'X.U', 3.15, 0.05 ),
	array( 'bologna', '2.O', 3.40, 0.05 ),
	array( 'bologna', 'X2.GG.U35', 4.135, 0.09 ),
	array( 'inter', '1.O35.NG', 6.369, 0.05 ),
	array( 'inter', 'T1.TO15.1', 2.621, 0.05 ),
	array( 'monza', 'T2.2.U35', 4.444, 0.05 ),
	array( 'fiorentina', 'X2.M24.TU05', 8.95, 0.06 ),
	array( 'parma', 'T2.1', 43.99, 0.05 ),
	array( 'roma', '1.O.NG', 6.64, 0.05 ),
	array( 'roma', '1.O.NG.TX', 53.11, 0.05 ),
	array( 'udinese', '1.O.NG', 38.38, 0.05 ),
	array( 'udinese', '1.O', 4.605, 0.05 ),
	array( 'udinese', '1.NG', 6.608, 0.06 ),
	array( 'udinese', '1.GG', 5.193, 0.05 ),
	array( 'udinese', '2.O.NG', 14.987, 0.05 ),
	array( 'roma', '2.O.NG', 105.888, 0.08 ),
	array( 'torino', '1.O.NG', 17.98, 0.05 ),
	array( 'lazio', '1.GG', 5.20, 0.05 ), // Fiorentina-Lazio
	array( 'napoli', '1.O.NG', 142.28, 0.08 ), // Parma-Napoli
	array( 'sassuolo', '2.O.NG', 200.37, 0.08 ), // Inter-Sassuolo
	array( 'modena', '2.O.NG.TX', 189.62, 0.05 ), // da qui: Andrea, 26/12/2026
	array( 'arezzo', '1.T1', 3.46, 0.05 ),
	array( 'arezzo', '2.T2', 5.80, 0.05 ),
	array( 'arezzo', 'X.T2', 14.50, 0.02 ),
	array( 'mantova', 'X.T1', 17.00, 0.02 ),
	array( 'mantova', 'X.T2', 17.01, 0.06 ),
) as list( $k, $es, $vera, $max ) ) {
	$q     = bnc_bb_stima( bnc_bb_di( array( 'odds' => $veri[ $k ] ), 'Eurobet IT' ), explode( '.', $es ) )['q'];
	$ok    = abs( $q / $vera - 1 ) <= $max;
	$male += $ok ? 0 : 1;
	printf( "%s %s %s: stima %.2f, vera %.2f (%+.1f%%)\n", $ok ? 'ok    ' : 'ERRORE', $k, $es, $q, $vera, 100 * ( $q / $vera - 1 ) );
}
// 0.9.275: Sisal (Andrea, 27/12/2026, Bologna-Juventus): stessa stima di Eurobet, con i risultati esatti e il primo tempo di Sisal
foreach ( array( '1.O' => 6.30, '1.GG' => 7.08, '2.U35' => 2.47, 'X.O15' => 4.25, '1.T1' => 5.99, '1.O15.GG' => 7.04, 'X.U' => 3.73, 'O.GG' => 2.43 ) as $es => $vera ) {
	$q     = bnc_bb_stima( bnc_bb_di( array( 'odds' => $veri['sisal'] ), 'Sisal IT' ), explode( '.', $es ) )['q'];
	$ok    = abs( $q / $vera - 1 ) <= 0.06;
	$male += $ok ? 0 : 1;
	printf( "%s Sisal %s: stima %.2f, vera %.2f (%+.1f%%)\n", $ok ? 'ok    ' : 'ERRORE', $es, $q, $vera, 100 * ( $q / $vera - 1 ) );
}
$ev    = array( 'odds' => $veri['udinese'] );
$ok    = bnc_bb_di( $ev, 'Betsson IT' ) === $ev && abs( bnc_bb_prezzo_esatto( bnc_bb_di( $ev, 'Eurobet IT' ), 3, 0 ) - 46 ) < 0.01;
$male += $ok ? 0 : 1;
echo ( $ok ? 'ok    ' : 'ERRORE' ) . " risultati esatti del solo bookmaker, di tutti se non li da'\n";
// Con un risultato esatto: quota singola di Eurobet, prezzo vero del Bet Builder. Il modello e' stato scelto guardando questi 5 casi.
foreach ( array(
	array( 9.00, 2, 1, 'TX', 21.90 ), // Torino
	array( 21.50, 2, 1, 'TX', 51.45 ), // Parma
	array( 5.20, 1, 1, 'TX', 9.72 ), // Cagliari
	array( 8.00, 1, 2, 'TO15', 18.90 ), // Parma
	array( 9.40, 3, 1, 'T1', 14.35 ), // Inter
) as list( $pz, $h, $a, $c, $vera ) ) {
	$q     = bnc_bb_esatto( $pz, $h, $a, array( "R$h$a", $c ) );
	$ok    = abs( $q / $vera - 1 ) <= 0.08;
	$male += $ok ? 0 : 1;
	printf( "%s esatto %d-%d+%s: stima %.2f, vera %.2f (%+.1f%%)\n", $ok ? 'ok    ' : 'ERRORE', $h, $a, $c, $q, $vera, 100 * ( $q / $vera - 1 ) );
}
$ev    = array( 'odds' => $dati['roma'] );
$q     = bnc_bb_prezzo_esatto( $ev, 2, 1 );
$ok    = $q > 1 && abs( bnc_bb_stima( $ev, array( 'O', 'R21', '1' ) )['q'] - $q ) < 0.01 && 0 === bnc_bb_stima( $ev, array( 'R21', 'NG' ) )['q'] && 0 === bnc_bb_stima( $ev, array( 'R10', 'T2' ) )['q'];
$male += $ok ? 0 : 1;
echo ( $ok ? 'ok    ' : 'ERRORE' ) . " esatto + esiti gia' compresi = quota del risultato esatto, impossibili = 0\n";
$solo = bnc_bb_stima( array( 'odds' => array( 'x' => array( $dati['roma']['Eurobet IT'][2] ) ) ), array( '1', 'O' ) );
$ok   = isset( $solo['q'] ) && $solo['q'] > 1;
$male += $ok ? 0 : 1;
echo ( $ok ? 'ok    ' : 'ERRORE' ) . " solo risultati esatti, senza 1X2 e Under/Over\n";
// 0.9.259: con un aggiornamento delle quote in corso non ne parte un altro, nemmeno a mano
function get_transient( $k ) { return 'bnc_odds_lock' === $k; }
$ok    = isset( bnc_odds_sync( true )['skip'] );
$male += $ok ? 0 : 1;
echo ( $ok ? 'ok    ' : 'ERRORE' ) . " aggiornamento gia' in corso: il secondo non parte\n";
exit( $male ? 1 : 0 );

<?php
// php tools/test-multipla.php : multipla equilibrata su partite finte, senza WordPress.
define( 'ABSPATH', '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );
function add_action() {}
function add_filter() {}
function bnc_odds_book_label( $n ) { return $n; }
$src = file_get_contents( __DIR__ . '/../inc/odds.php' ); // solo le funzioni delle quote: il file intero vuole WordPress
foreach ( array( 'bnc_odds_price', 'bnc_odds_markets', 'bnc_odds_dc_key' ) as $f ) {
	preg_match( '/^function ' . $f . '\(.*?^}/ms', $src, $m );
	eval( $m[0] );
}
require __DIR__ . '/../inc/betcheck.php';
require __DIR__ . '/../inc/multipla.php';

function verifica( $ok, $cosa ) {
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $cosa . "\n";
}
mt_srand( 7 );
$ora = 1000000000;
$books = array( 'A' => array( 'name' => 'A' ), 'B' => array( 'name' => 'B' ), 'C' => array( 'name' => 'C' ) );
$quote = function ( $p1, $px, $gol ) use ( $books ) { // quote col 5% di margine
	$q = function ( $p ) { return (string) round( 1 / ( $p * 1.05 ), 2 ); };
	$p2 = 1 - $p1 - $px;
	return array_fill_keys( array_keys( $books ), array(
		array( 'name' => 'ML', 'odds' => array( array( 'home' => $q( $p1 ), 'draw' => $q( $px ), 'away' => $q( $p2 ) ) ) ),
		array( 'name' => 'Double Chance', 'odds' => array( array( '1X' => $q( $p1 + $px ), 'X2' => $q( $px + $p2 ), '12' => $q( $p1 + $p2 ) ) ) ),
		array( 'name' => 'Totals', 'odds' => array( array( 'hdp' => 1.5, 'over' => $q( $gol ), 'under' => $q( 1 - $gol ) ), array( 'hdp' => 3.5, 'over' => $q( 1 - $gol ), 'under' => $q( $gol ) ) ) ),
	) );
};
$partita = function ( $id, $lg, $giorni ) use ( $quote, $books, $ora ) {
	return array( 'ev' => $id, 'lg' => $lg, 't' => $ora + (int) ( $giorni * DAY_IN_SECONDS ), 'es' => bnc_me_esiti( array( 'odds' => $quote( 0.30 + ( $id % 7 ) * 0.05, 0.26, 0.66 + ( $id % 5 ) * 0.03 ) ), $books ) );
};
$l = array();
for ( $i = 1; $i <= 24; $i++ ) {
	$l[] = $partita( $i, $i <= 10 ? 'sa' : 'altro', $i <= 10 ? 5 : 1 );
}
$l[] = $partita( 30, 'cl', 2 );
$l[] = $partita( 31, 'cl', 0.01 ); // tra un quarto d'ora: fuori

verifica( 8 === count( bnc_me_esiti( array( 'odds' => $quote( 0.45, 0.27, 0.75 ) ), $books ) ), 'esiti: 1X2, doppia chance, Over 1,5, Under 3,5' );
verifica( array() === bnc_me_esiti( array( 'odds' => array_slice( $quote( 0.45, 0.27, 0.75 ), 0, 2 ) ), $books ), 'due soli bookmaker: niente' );

foreach ( array( 'prudente' => array( 0.3, 1 ), 'equilibrata' => array( 0.08, 0.3 ) ) as $pr => $soglia ) {
	foreach ( array( 2, 3, 4 ) as $n ) {
		$ok = true;
		for ( $i = 0; $i < 40; $i++ ) {
			$r  = bnc_me_scegli( $l, $n, $pr, $i % 2 ? 'sa' : '', array(), $ora );
			$p  = $r ? array_product( array_column( $r['e'], 'p' ) ) : 0;
			$ok = $ok && $r && $n === count( array_unique( array_column( $r['e'], 'ev' ) ) ) && $p >= $soglia[0] && ( $p < $soglia[1] || 'prudente' === $pr ) && ! $r['f']
				&& array( $i % 2 ? 'sa' : 'altro' ) === array_values( array_diff( array_unique( array_column( $r['e'], 'lg' ) ), $i % 2 ? array() : array( 'cl' ) ) );
		}
		verifica( $ok, "$pr, $n eventi: partite diverse, probabilita' nella fascia, campionato e giorni giusti" );
	}
}
$r = bnc_me_scegli( $l, 3, 'equilibrata', 'cl', array(), $ora );
verifica( $r && 1 === $r['f'] && in_array( 30, array_column( $r['e'], 'ev' ), true ) && ! in_array( 31, array_column( $r['e'], 'ev' ), true ), 'campionato con una partita: resta quella, si completa con le altre' );
$a = bnc_me_scegli( $l, 3, 'equilibrata', 'sa', array(), $ora );
$b = bnc_me_scegli( $l, 3, 'equilibrata', 'sa', array_column( $a['e'], 'ev' ), $ora );
verifica( $b && ! array_intersect( array_column( $a['e'], 'ev' ), array_column( $b['e'], 'ev' ) ), 'rigenera: altre partite' );
verifica( null === bnc_me_scegli( array( $l[0] ), 2, 'equilibrata', '', array(), $ora ), 'troppo poche partite: niente' );

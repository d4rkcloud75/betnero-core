<?php
// php tools/test-core.php : orario di uscita dei pronostici e cache delle quote piu' alte, senza WordPress.
define( 'ABSPATH', '/' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );
function add_action() {}
function add_filter() {}
function wp_timezone() { return new DateTimeZone( 'Europe/Rome' ); }
function wp_json_encode( $a ) { return json_encode( $a ); }
function get_transient( $k ) { $GLOBALS['lette'][] = $k; return false; }
function set_transient( $k ) { $GLOBALS['salvate'][] = $k; }
function bnc_odds_table() { return 't'; }
class Finto_Wpdb {
	public function prepare( $q ) { return $q; }
	public function get_results() { return array(); }
}
$wpdb = new Finto_Wpdb();
require __DIR__ . '/../inc/pronostici-admin.php';
require __DIR__ . '/../inc/odds-top.php';
require __DIR__ . '/../inc/betcheck.php';
require __DIR__ . '/../inc/odds-page.php';

function verifica( $ok, $cosa ) {
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $cosa . "\n";
	if ( ! $ok ) {
		exit( 1 );
	}
}

$roma   = wp_timezone();
$inizio = gmdate( 'Y-m-d H:i:s', time() + 7200 );
$tra    = function ( $s ) use ( $roma ) { return ( new DateTimeImmutable( '@' . ( time() + $s ) ) )->setTimezone( $roma )->format( 'Y-m-d\TH:i' ); };
verifica( bnc_pronostici_orario( $tra( 3600 ), $inizio ) === str_replace( 'T', ' ', $tra( 3600 ) ) . ':00', 'un\'ora prima della partita: ora di Roma' );
verifica( '' === bnc_pronostici_orario( $tra( -3600 ), $inizio ), 'orario passato' );
verifica( '' === bnc_pronostici_orario( $tra( 7260 ), $inizio ), 'dopo l\'inizio' );
verifica( '' === bnc_pronostici_orario( '', $inizio ), 'campo vuoto' );
verifica( '' === bnc_pronostici_orario( '2099-02-31T10:00', '2099-12-31 00:00:00' ), 'giorno che non esiste' );

$a = array( 'giorni' => 3, 'limite' => 5, 'soglia' => 5, 'campionato' => 'inventato', 'titolo' => 'uno' );
bnc_top_find( $a );
bnc_top_find( array( 'titolo' => 'due' ) + $a );
bnc_top_find( array( 'limite' => 6 ) + $a );
verifica( $lette[0] === $lette[1] && $lette[0] !== $lette[2], 'il titolo non cambia la chiave, il limite si\'' );
verifica( empty( $salvate ), 'campionato inventato: niente in cache' );

verifica( bnc_bb_vince( 'HO15', 2, 0 ) && ! bnc_bb_vince( 'HO15', 1, 3 ) && bnc_bb_vince( 'AU15', 3, 1 ) && ! bnc_bb_vince( 'AU05', 0, 1 ), 'gol di una squadra: casa e ospite, Over e Under' );
$sq    = array( array( 'name' => 'Team Total Home', 'odds' => array( array( 'hdp' => 0.5, 'over' => '1.43', 'under' => '2.45' ), array( 'hdp' => 1.5, 'over' => '3.35', 'under' => '1.25' ), array( 'hdp' => 2.5, 'over' => '10.00', 'under' => '1.00' ) ) ) );
$tab   = bnc_match_tables( array( 'odds' => array( 'Eurobet IT' => $sq ) ), array( 'Eurobet IT' => array() ) );
$linee = $tab['Team Total Home']['lines'];
verifica( 3 === count( $linee ) && ! isset( $linee['2.5']['under'] ) && '1.5' === bnc_match_main_line( $linee, 'Team Total Home' ) && '2.5' === bnc_match_main_line( $linee, 'Totals' ), 'gol di una squadra: linee, quota 1,00 scartata, prima la 1,5' );
$GLOBALS['bnc_cur_sport'] = 'basketball';
verifica( array() === bnc_match_tables( array( 'odds' => array( 'Eurobet IT' => $sq ) ), array( 'Eurobet IT' => array() ) ), 'gol di una squadra: non nel basket' );

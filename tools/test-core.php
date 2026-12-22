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

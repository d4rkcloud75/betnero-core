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
require __DIR__ . '/../inc/quote-storico.php';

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
$mg  = array( array( 'name' => 'Number of Goals In Match', 'odds' => array( array( 'label' => 'Over 6 goals', 'odds' => '50.00' ), array( 'label' => '2-4 goals', 'odds' => '1.62' ), array( 'label' => '1 or 2 goals', 'odds' => '1.84' ), array( 'label' => 'altro', 'odds' => '3.00' ) ) ) );
$tab = bnc_match_tables( array( 'odds' => array( 'Bwin IT' => $mg ) ), array( 'Bwin IT' => array() ) );
verifica( array( '1-2', '2-4', '7+' ) === array_keys( $tab['Number of Goals In Match']['lines'][''] ) && '1-2' === bnc_match_out_label( '1-2', 'A', 'B' ) && '7+' === bnc_match_out_label( '7+', 'A', 'B' ), 'multigol: fasce, ordine, etichette' );
verifica( bnc_bb_vince( 'M13', 1, 2 ) && ! bnc_bb_vince( 'M13', 0, 0 ) && ! bnc_bb_vince( 'M13', 2, 2 ) && bnc_bb_vince( 'M79', 9, 3 ), 'multigol: estremi compresi, 7+ senza limite' );
$mg[0]['name']   = 'Home Team Number of Goals';
$mg[0]['odds'][] = array( 'label' => 'Under 2 goals', 'odds' => '1.40' );
$tab = bnc_match_tables( array( 'odds' => array( 'Bwin IT' => $mg ) ), array( 'Bwin IT' => array() ) );
verifica( array( '0-1', '1-2', '2-4', '7+' ) === array_keys( $tab['Home Team Number of Goals']['lines'][''] ), 'multigol casa: fasce e ordine, Under 2 = 0-1' );
verifica( bnc_bb_vince( 'HM13', 3, 4 ) && ! bnc_bb_vince( 'HM13', 0, 2 ) && bnc_bb_vince( 'AM01', 5, 1 ) && ! bnc_bb_vince( 'AM59', 5, 4 ), 'multigol di una squadra: contano solo i suoi gol' );
preg_match( "/'BNC_ODDS_MARKETS', '([^']+)'/", file_get_contents( __DIR__ . '/../inc/odds.php' ), $mm );
verifica( isset( $mm[1] ) && count( explode( ',', $mm[1] ) ) <= 20, 'mercati richiesti: massimo 20' );
$pf  = array( array( 'name' => 'Half Time / Full Time', 'odds' => array( array( 'label' => 'Home / Draw', 'odds' => '15.50' ), array( 'label' => 'Draw / Home', 'odds' => '5.00' ), array( 'label' => 'Away / Away', 'odds' => '9.50' ) ) ) );
$tab = bnc_match_tables( array( 'odds' => array( 'Bwin IT' => $pf ) ), array( 'Bwin IT' => array() ) );
verifica( array( '1/X', 'X/1', '2/2' ) === array_keys( $tab['Half Time / Full Time']['lines'][''] ) && '1/X' === bnc_match_out_label( '1/X', 'A', 'B' ), 'parziale/finale: 1/X e X/1 restano diversi' );
$GLOBALS['bnc_cur_sport'] = 'basketball';
verifica( array() === bnc_match_tables( array( 'odds' => array( 'Eurobet IT' => $sq ) ), array( 'Eurobet IT' => array() ) ), 'gol di una squadra: non nel basket' );

$tl = function ( $u, $k ) { return array( 'Totals' => array( 'lines' => array( '3.5' => array( 'over' => $u ) ) ), 'European Handicap' => array( 'lines' => array( '-1' => array( 'away' => $k ) ) ) ); };
$st = bnc_linee_aggiungi( array(), $tl( array( 'A' => 2.0, 'B' => 2.2 ), array( 'A' => 1.5 ) ), 'Roma', 'Lazio', 100, array() );
verifica( array( 'Over 3,5', 'Handicap: 2 · Lazio (+1)' ) === array_keys( $st ) && $st === bnc_linee_aggiungi( $st, $tl( array( 'A' => 2.0, 'B' => 2.2 ), array( 'A' => 1.5 ) ), 'Roma', 'Lazio', 200, array() ), 'storico: nomi come in schedina, niente punti se la quota non cambia' );
$st = bnc_linee_aggiungi( json_decode( json_encode( $st ), true ), $tl( array( 'A' => 2.0, 'B' => 2.0 ), array( 'A' => 1.5 ) ), 'Roma', 'Lazio', 300, array( 'Handicap: 2 · Lazio (+1)' ) );
verifica( array( 100, 2.2, 300, 2.0 ) == $st['Over 3,5']['B'] && 2 === count( $st['Over 3,5']['A'] ), 'storico: un punto solo dove la quota cambia' );
verifica( array( array( 100, 2.1 ), array( 300, 2.0 ) ) == bnc_storico_media( array_map( function ( $s ) { return array_chunk( $s, 2 ); }, $st['Over 3,5'] ) ), 'storico: media dei bookmaker' );
verifica( 1 === count( bnc_storico_media( array( 'A' => array( array( 100, 2.0 ) ), 'B' => array( array( 200, 3.0 ) ) ) ) ), 'storico: un bookmaker che si aggiunge non muove la media' );

// 0.9.253: title e description del pronostico a partita finita
define( 'HOUR_IN_SECONDS', 3600 );
$sm = array( '_bn_ev_pagina' => '1', '_bn_quote_evento' => 7, '_yoast_wpseo_title' => 'auto t', '_yoast_wpseo_metadesc' => 'scritta a mano', '_bn_seo_auto' => array( '_yoast_wpseo_title' => 'auto t', '_yoast_wpseo_metadesc' => 'auto d' ) );
$se = array( 'id' => 7, 'home' => 'Roma', 'away' => 'Juve', 'start' => '2026-12-19 19:45:00', 'status' => 'settled', 'score' => '2-1', 'league_name' => 'Italy - Serie A', 'odds' => array() );
function is_singular() { return true; }
function get_queried_object_id() { return 1; }
function get_post_meta( $id, $k ) { return $GLOBALS['sm'][ $k ] ?? ''; }
function bnc_ev_post_on_event( $id ) { return '1' === get_post_meta( $id, '_bn_ev_pagina' ); }
function bnc_odds_event() { return $GLOBALS['se']; }
function bnc_odds_team( $n ) { return $n; }
function bnc_odds_league_label( $n ) { return $n; }
function wp_date( $f, $t ) { return gmdate( $f, $t ); }
require __DIR__ . '/../inc/match-state.php';
verifica( 'Risultato e Statistiche Roma-Juve (2-1)' === bnc_ms_post_seo( '_yoast_wpseo_title' ), 'pronostico finito: title con il risultato' );
verifica( '' === bnc_ms_post_seo( '_yoast_wpseo_metadesc' ), 'pronostico finito: testo scritto a mano intatto' );
$se['status'] = 'cancelled';
verifica( '' === bnc_ms_post_seo( '_yoast_wpseo_title' ), 'partita annullata: title invariato' );

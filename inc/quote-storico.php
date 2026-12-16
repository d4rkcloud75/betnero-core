<?php
/**
 * Storico quote per il Radar (0.9.119).
 *
 * - Solo 1X2 e solo i campionati del Radar (di base i campionati di calcio spuntati in Operatori > Quote).
 * - Si salva dentro lo sync esistente ogni 10 minuti, nessuna richiesta in piu' a odds-api.io.
 * - Una riga solo quando la quota di un bookmaker cambia: la prima riga e' la quota di apertura.
 * - 3 giorni dopo l'inizio della partita le righe si cancellano e resta una sintesi per partita
 *   (apertura e chiusura media per esito, numero di variazioni) nella tabella {prefix}bnc_quote_sintesi.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BNC_STORICO_DB', '2' ); // 0.9.188: esito varchar(5) per i mercati del Radar

function bnc_storico_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_quote_storico';
}
function bnc_storico_sintesi_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_quote_sintesi';
}

add_action( 'plugins_loaded', function () {
	if ( get_option( 'bnc_storico_db' ) === BNC_STORICO_DB ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . bnc_storico_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ev bigint(20) unsigned NOT NULL,
		book varchar(60) NOT NULL DEFAULT '',
		esito varchar(5) NOT NULL DEFAULT '',
		quota decimal(7,2) NOT NULL DEFAULT 0,
		ts datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY ev (ev,book,esito)
	) {$c};" );
	dbDelta( 'CREATE TABLE ' . bnc_storico_sintesi_table() . " (
		ev bigint(20) unsigned NOT NULL,
		league_slug varchar(160) NOT NULL DEFAULT '',
		home varchar(190) NOT NULL DEFAULT '',
		away varchar(190) NOT NULL DEFAULT '',
		start datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		score varchar(20) NOT NULL DEFAULT '',
		sintesi text NULL,
		PRIMARY KEY  (ev),
		KEY start (start)
	) {$c};" );
	update_option( 'bnc_storico_db', BNC_STORICO_DB, false );
} );

/** Campionati del Radar: di base i campionati di calcio spuntati in Operatori > Quote. */
function bnc_storico_leagues() {
	$out = array();
	foreach ( (array) bnc_odds_settings()['leagues'] as $v ) {
		list( $sp, $slug ) = bnc_odds_league_parts( $v );
		if ( 'football' === $sp ) {
			$out[] = $slug;
		}
	}
	return (array) apply_filters( 'bnc_storico_leagues', $out );
}

/**
 * Chiamata dallo sync dopo aver salvato le quote di una partita.
 * $books = elenco bookmaker come arriva da odds-api.io (nome => mercati).
 */
function bnc_storico_save( $ev_id, $books ) {
	static $radar = null;
	global $wpdb;
	if ( null === $radar ) {
		$radar  = array();
		$leagues = bnc_storico_leagues();
		if ( $leagues ) {
			$in    = implode( ',', array_map( function ( $s ) use ( $wpdb ) {
				return $wpdb->prepare( '%s', $s );
			}, $leagues ) );
			$radar = array_flip( array_map( 'intval', (array) $wpdb->get_col( 'SELECT id FROM ' . bnc_odds_table() . " WHERE league_slug IN ({$in})" ) ) ); // phpcs:ignore WordPress.DB
		}
	}
	$ev_id = (int) $ev_id;
	if ( ! isset( $radar[ $ev_id ] ) || ! is_array( $books ) ) {
		return 0;
	}
	$t    = bnc_storico_table();
	$last = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT book, esito, quota FROM {$t} WHERE ev = %d ORDER BY id ASC", $ev_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
		$last[ $r['book'] . '|' . $r['esito'] ] = (float) $r['quota'];
	}
	$now = current_time( 'mysql', true );
	$n   = 0;
	foreach ( $books as $book => $markets ) {
		foreach ( bnc_radar_mercati() as $mk => $def ) { // 0.9.188: tutti i mercati del Radar
			foreach ( $def['esiti'] as $out ) {
				$q = round( bnc_odds_price( $markets, $mk, $out ), 2 );
				$k = $book . '|' . $out;
				if ( $q <= 1 || ( isset( $last[ $k ] ) && abs( $last[ $k ] - $q ) < 0.001 ) ) {
					continue;
				}
				$wpdb->insert( $t, array( 'ev' => $ev_id, 'book' => substr( (string) $book, 0, 60 ), 'esito' => (string) $out, 'quota' => $q, 'ts' => $now ) ); // phpcs:ignore WordPress.DB
				$n++;
			}
		}
	}
	return $n;
}

/**
 * Sintesi di una partita dallo storico: per esito media di apertura (prima quota di ogni
 * bookmaker), media di chiusura (ultima quota), calo % e numero di variazioni.
 */
function bnc_storico_sintesi( $ev_id ) {
	global $wpdb;
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT book, esito, quota FROM ' . bnc_storico_table() . ' WHERE ev = %d ORDER BY id ASC', (int) $ev_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$open = array();
	$last = array();
	$var  = array();
	foreach ( $rows as $r ) {
		$e = $r['esito'];
		if ( ! isset( $open[ $e ][ $r['book'] ] ) ) {
			$open[ $e ][ $r['book'] ] = (float) $r['quota'];
		} else {
			$var[ $e ] = ( isset( $var[ $e ] ) ? $var[ $e ] : 0 ) + 1;
		}
		$last[ $e ][ $r['book'] ] = (float) $r['quota'];
	}
	$out = array();
	foreach ( $open as $e => $o ) {
		$a         = array_sum( $o ) / count( $o );
		$c         = array_sum( $last[ $e ] ) / count( $last[ $e ] );
		$out[ $e ] = array(
			'apertura'   => round( $a, 2 ),
			'chiusura'   => round( $c, 2 ),
			'calo'       => round( ( $c - $a ) / $a * 100, 1 ),
			'variazioni' => isset( $var[ $e ] ) ? $var[ $e ] : 0,
		);
	}
	return $out;
}

/** Chiamata a fine sync: partite iniziate da piu' di 3 giorni passano in sintesi e le righe si cancellano. */
function bnc_storico_pulizia() {
	global $wpdb;
	$t    = bnc_storico_table();
	$q    = bnc_odds_table();
	$prima = gmdate( 'Y-m-d H:i:s', time() - 3 * DAY_IN_SECONDS );
	// Partite gia' sparite dalla copia locale (o vecchie): nello storico ma senza riga recente in bnc_quote.
	$evs = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT s.ev FROM {$t} s LEFT JOIN {$q} e ON e.id = s.ev WHERE e.id IS NULL OR e.start < %s LIMIT 200", $prima ) ) ); // phpcs:ignore WordPress.DB
	foreach ( $evs as $ev ) {
		$e = bnc_odds_event( $ev );
		if ( $e ) {
			$wpdb->replace( bnc_storico_sintesi_table(), array( // phpcs:ignore WordPress.DB
				'ev'          => $ev,
				'league_slug' => (string) $e['league_slug'],
				'home'        => (string) $e['home'],
				'away'        => (string) $e['away'],
				'start'       => (string) $e['start'],
				'score'       => (string) $e['score'],
				'sintesi'     => wp_json_encode( bnc_storico_sintesi( $ev ) ),
			) );
		}
		$wpdb->delete( $t, array( 'ev' => $ev ) ); // phpcs:ignore WordPress.DB
	}
	return count( $evs );
}

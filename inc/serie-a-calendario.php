<?php
/**
 * Calendario completo della Serie A (0.9.107, richiesta di Andrea): tutte le 380 partite della stagione
 * hanno la loro pagina (200) ed entrano in eventi-sitemap.xml, anche prima che escano le quote.
 *
 * Il calendario si legge da API-Football con la classifica (due volte al giorno, una richiesta). Le partite
 * che odds-api.io non ha ancora entrano nella tabella delle quote con stato 'calendario' (id da BNC_CAL_ID
 * in su, nessuna quota): la pagina partita mostra "Quote non ancora disponibili". Quando la stessa partita
 * arriva da odds-api.io la riga 'calendario' si toglie (bnc_cal_dedupe, a ogni giro delle quote).
 * Tabelle, menu, evidenza e richieste delle quote filtrano per stato, quindi le righe 'calendario' non le vedono.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BNC_CAL_ID', 900000000000 );
define( 'BNC_CAL_LEAGUE', 135 ); // Serie A su API-Football

/** Legge il calendario della stagione e riscrive le righe 'calendario'. Restituisce gli errori. */
function bnc_cal_sync() {
	$l = bnc_fd_league( BNC_CAL_LEAGUE );
	if ( ! $l ) {
		return array( 'Serie A non seguita in Operatori > Dati calcio: calendario completo non letto' );
	}
	$r = bnc_fd_get( '/fixtures', array( 'league' => BNC_CAL_LEAGUE, 'season' => (int) $l['stagione'] ) );
	if ( is_wp_error( $r ) ) {
		return array( 'Serie A (calendario completo): ' . $r->get_error_message() );
	}
	$fx = array_values( array_filter( (array) $r, function ( $f ) {
		return ! empty( $f['fixture']['id'] ) && ! empty( $f['teams']['home']['name'] ) && ! empty( $f['teams']['away']['name'] );
	} ) );
	if ( ! $fx ) {
		return array( 'Serie A (calendario completo): nessuna partita' );
	}
	global $wpdb;
	$t    = bnc_odds_table();
	$real = (array) $wpdb->get_results( "SELECT sport, league_name, home, away, start FROM {$t} WHERE league_slug = 'italy-serie-a' AND status <> 'calendario' ORDER BY start DESC", ARRAY_A ); // phpcs:ignore WordPress.DB
	if ( ! $real ) {
		return array( 'Serie A (calendario completo): nessuna partita di odds-api.io da cui prendere i nomi' );
	}
	$from = min( array_map( function ( $f ) {
		return (int) $f['fixture']['timestamp'];
	}, $fx ) ) - DAY_IN_SECONDS;

	// Nomi delle squadre come li scrive odds-api.io, dalle partite che i due fornitori hanno in comune:
	// cosi' l'indirizzo della riga 'calendario' e' lo stesso che avra' la partita con le quote.
	$names = array();
	$have  = array();
	foreach ( $real as $row ) {
		$ts = strtotime( $row['start'] . ' UTC' );
		if ( $ts >= $from ) {
			$have[ bnc_ev_slug( $row ) ] = true;
		}
		foreach ( $fx as $f ) {
			if ( abs( (int) $f['fixture']['timestamp'] - $ts ) <= 6 * HOUR_IN_SECONDS
				&& array_intersect( bnc_fd_name_words( $f['teams']['home']['name'] ), bnc_fd_name_words( $row['home'] ) )
				&& array_intersect( bnc_fd_name_words( $f['teams']['away']['name'] ), bnc_fd_name_words( $row['away'] ) ) ) {
				$names[ (int) $f['teams']['home']['id'] ] = $row['home'];
				$names[ (int) $f['teams']['away']['id'] ] = $row['away'];
				break;
			}
		}
	}

	$wpdb->query( "DELETE FROM {$t} WHERE status = 'calendario'" ); // phpcs:ignore WordPress.DB
	$n = 0;
	foreach ( $fx as $f ) {
		$row = array(
			'id'          => BNC_CAL_ID + (int) $f['fixture']['id'],
			'sport'       => $real[0]['sport'],
			'league_slug' => 'italy-serie-a',
			'league_name' => $real[0]['league_name'],
			'home'        => $names[ (int) $f['teams']['home']['id'] ] ?? (string) $f['teams']['home']['name'],
			'away'        => $names[ (int) $f['teams']['away']['id'] ] ?? (string) $f['teams']['away']['name'],
			'start'       => gmdate( 'Y-m-d H:i:s', (int) $f['fixture']['timestamp'] ),
			'status'      => 'calendario',
			'score'       => '',
			'updated'     => current_time( 'mysql', true ),
		);
		if ( isset( $have[ bnc_ev_slug( $row ) ] ) ) {
			continue; // gia' nella tabella con le quote
		}
		$wpdb->insert( $t, $row ); // phpcs:ignore WordPress.DB
		$n++;
	}
	update_option( 'bnc_cal_state', array( 'da' => gmdate( 'Y-m-d H:i:s', $from ), 'partite' => count( $fx ), 'calendario' => $n, 'nomi' => count( $names ), 'quando' => gmdate( 'Y-m-d H:i:s' ) ), false );
	return array();
}

/** Toglie le righe 'calendario' di partite arrivate da odds-api.io (stesse squadre entro 30 giorni). */
function bnc_cal_dedupe() {
	global $wpdb;
	$t = bnc_odds_table();
	// phpcs:ignore WordPress.DB
	$wpdb->query( "DELETE c FROM {$t} c JOIN {$t} r ON r.league_slug = c.league_slug AND r.home = c.home AND r.away = c.away AND r.status <> 'calendario' AND ABS( TIMESTAMPDIFF( HOUR, r.start, c.start ) ) < 720 WHERE c.status = 'calendario'" );
}

/** Inizio della stagione in corso (per la sitemap), o '' se il calendario non e' ancora stato letto. */
function bnc_cal_from() {
	$s = get_option( 'bnc_cal_state' );
	return is_array( $s ) && ! empty( $s['da'] ) ? (string) $s['da'] : '';
}

// La prima volta, senza aspettare il giro della classifica.
add_action( 'bnc_cal_sync', 'bnc_cal_sync' );
add_action( 'init', function () {
	if ( '' === bnc_cal_from() && '' !== bnc_fd_key() && ! wp_next_scheduled( 'bnc_cal_sync' ) && ! get_transient( 'bnc_cal_try' ) ) {
		set_transient( 'bnc_cal_try', 1, HOUR_IN_SECONDS );
		wp_schedule_single_event( time() + 30, 'bnc_cal_sync' );
	}
} );

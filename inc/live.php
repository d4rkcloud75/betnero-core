<?php
/**
 * Risultato live nelle tabelle quote (0.9.132, richiesta di Andrea del 13/12).
 *
 * Mentre si gioca una partita dei campionati seguiti, al massimo ogni 2 minuti
 * una richiesta ad API-Football (/fixtures?ids=, fino a 20 partite) legge
 * risultato, minuto e stato. Nessuna partita in corso: nessuna richiesta.
 * La lettura parte dalle visite (tabelle e blocco quote), non da un cron.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** [ id partita API-Football => [ 'h' => gol, 'a' => gol, 'st' => stato, 'min' => minuto ] ]. */
function bnc_live_all() {
	static $mem = null;
	if ( null !== $mem ) {
		return $mem;
	}
	$d = get_option( 'bnc_fd_live', array() );
	$d = is_array( $d ) && isset( $d['m'] ) ? $d : array( 'agg' => 0, 'm' => array() );
	if ( time() - (int) $d['agg'] >= 110 && '' !== bnc_fd_key() && ! get_transient( 'bnc_live_lock' ) ) {
		// Partite del calendario iniziate da meno di 3 ore e non ancora finite.
		$ids = array();
		foreach ( (array) get_option( 'bnc_fdm_fixtures', array() ) as $f ) {
			$id = (int) $f['id'];
			if ( (int) $f['ts'] <= time() + 60 && (int) $f['ts'] > time() - 3 * HOUR_IN_SECONDS
				&& ! in_array( isset( $d['m'][ $id ] ) ? $d['m'][ $id ]['st'] : (string) $f['st'], array_merge( bnc_fdm_done_codes(), array( 'PST', 'CANC', 'ABD' ) ), true ) ) {
				$ids[] = $id;
			}
		}
		if ( $ids ) {
			set_transient( 'bnc_live_lock', 1, 60 );
			foreach ( array_chunk( $ids, 20 ) as $chunk ) {
				$r = bnc_fd_get( '/fixtures', array( 'ids' => implode( '-', $chunk ) ) );
				if ( is_wp_error( $r ) ) {
					continue;
				}
				foreach ( (array) $r as $fx ) {
					if ( empty( $fx['fixture']['id'] ) ) {
						continue;
					}
					$d['m'][ (int) $fx['fixture']['id'] ] = array(
						'h'   => $fx['goals']['home'],
						'a'   => $fx['goals']['away'],
						'st'  => (string) $fx['fixture']['status']['short'],
						'min' => (int) $fx['fixture']['status']['elapsed'],
					);
				}
			}
		}
		$d['agg'] = time();
		// Si tengono solo le partite delle ultime 6 ore del calendario.
		$keep = array();
		foreach ( (array) get_option( 'bnc_fdm_fixtures', array() ) as $f ) {
			if ( isset( $d['m'][ (int) $f['id'] ] ) && (int) $f['ts'] > time() - 6 * HOUR_IN_SECONDS ) {
				$keep[ (int) $f['id'] ] = $d['m'][ (int) $f['id'] ];
			}
		}
		$d['m'] = $keep;
		update_option( 'bnc_fd_live', $d, false );
	}
	$mem = $d['m'];
	return $mem;
}

/** Dati live di una partita delle quote, o null. */
function bnc_live_for_ev( $ev ) {
	if ( ! function_exists( 'bnc_fdm_fixture_for' ) || 'football' !== ( isset( $ev['sport'] ) ? $ev['sport'] : 'football' ) ) {
		return null;
	}
	$all = bnc_live_all();
	if ( ! $all ) {
		return null;
	}
	$f = bnc_fdm_fixture_for( $ev );
	return $f && isset( $all[ (int) $f['id'] ] ) && null !== $all[ (int) $f['id'] ]['h'] ? $all[ (int) $f['id'] ] : null;
}

/** Testo breve dello stato: 67', Intervallo, Finale. */
function bnc_live_label( $l ) {
	if ( in_array( $l['st'], bnc_fdm_done_codes(), true ) ) {
		return 'Finale';
	}
	if ( 'HT' === $l['st'] ) {
		return 'Intervallo';
	}
	if ( in_array( $l['st'], array( 'BT', 'P' ), true ) ) {
		return 'Rigori';
	}
	return $l['min'] ? $l['min'] . '\'' : 'In corso';
}

/** 0.9.133: etichetta LIVE con pallino pulsante, solo finche' la partita non e' finita. */
function bnc_live_tag( $l ) {
	return $l && in_array( $l['st'], bnc_fdm_done_codes(), true ) ? '' : '<em class="bnq-lv"><i aria-hidden="true"></i>LIVE</em>';
}

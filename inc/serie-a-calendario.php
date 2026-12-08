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

	// 0.9.108: squadre (nome delle quote => id di API-Football, per i precedenti) e giornata di ogni partita.
	$teams  = array();
	$rounds = array();
	foreach ( $fx as $f ) {
		$hn = $names[ (int) $f['teams']['home']['id'] ] ?? (string) $f['teams']['home']['name'];
		$an = $names[ (int) $f['teams']['away']['id'] ] ?? (string) $f['teams']['away']['name'];
		$teams[ bnc_odds_team( $hn ) ] = (int) $f['teams']['home']['id'];
		$teams[ bnc_odds_team( $an ) ] = (int) $f['teams']['away']['id'];
		if ( preg_match( '/(\d+)\s*$/', (string) ( $f['league']['round'] ?? '' ), $rm ) ) {
			$rounds[ bnc_ev_slug( array( 'home' => $hn, 'away' => $an ) ) ] = (int) $rm[1];
		}
	}
	update_option( 'bnc_cal_teams', $teams, false );
	update_option( 'bnc_cal_rounds', $rounds, false );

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
	// 0.9.111: sono arrivate le quote di partite del calendario: le loro pagine in cache vanno rifatte.
	if ( $wpdb->rows_affected > 0 && function_exists( 'bnc_schedule_page_cache_purge' ) ) {
		bnc_schedule_page_cache_purge();
	}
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

/* ---------- 0.9.108: contenuti automatici delle pagine partita di Serie A (Andrea) ---------- */

function bnc_cal_is_sa( $ev ) {
	return 'italy-serie-a' === ( $ev['league_slug'] ?? '' );
}

/** 0.9.111: partita di Serie A ancora da giocare, senza quote e senza pronostico (regole di Andrea dell'8/12). */
function bnc_cal_waiting( $ev ) {
	if ( ! bnc_cal_is_sa( $ev ) || strtotime( $ev['start'] . ' UTC' ) <= time() || bnc_match_post( $ev['id'] ) ) {
		return false;
	}
	return empty( $ev['odds'] );
}

/** Numero della giornata dal calendario (0 se non noto). */
function bnc_cal_round( $ev ) {
	$rounds = (array) get_option( 'bnc_cal_rounds', array() );
	return (int) ( $rounds[ bnc_ev_slug( $ev ) ] ?? 0 );
}

/** 0.9.111: title e description delle partite in attesa di quote. */
function bnc_cal_waiting_seo( $ev ) {
	$home = bnc_odds_team( $ev['home'] );
	$away = bnc_odds_team( $ev['away'] );
	$g    = bnc_cal_round( $ev );
	return array(
		'_yoast_wpseo_title'    => 'Quote ' . $home . ' - ' . $away . ' | Serie A (' . wp_date( 'j F Y', strtotime( $ev['start'] . ' UTC' ) ) . ')',
		'_yoast_wpseo_metadesc' => 'Scopri data, precedenti e prossime quote scommesse per ' . $home . ' - ' . $away . ' (' . ( $g ? $g . 'ª giornata di ' : '' ) . 'Serie A). Confronto bookmaker ADM.',
	);
}

/**
 * Paragrafo dalla scheda della partita: giornata e mercati; con le quote attive anche la favorita,
 * la quota piu' alta, il bookmaker e la probabilita' (tolto il margine). Solo senza pronostico.
 */
function bnc_cal_text( $ev, $tables, $books, $home, $away, $started ) {
	if ( ! bnc_cal_is_sa( $ev ) || bnc_match_post( $ev['id'] ) ) {
		return '';
	}
	$g = bnc_cal_round( $ev );
	if ( bnc_cal_waiting( $ev ) ) {
		$t = 'La sfida ' . $home . ' - ' . $away . ', valida per ' . ( $g ? 'la ' . $g . 'ª giornata di ' : 'la ' ) . 'Serie A, è in programma nel weekend del ' . wp_date( 'j F Y', strtotime( $ev['start'] . ' UTC' ) ) . ' (data e orario definitivi soggetti a conferma da parte della Lega). Le quote 1X2, Under/Over e Gol/NoGol dei principali bookmaker con licenza ADM saranno disponibili su questa pagina circa due settimane prima del calcio d\'inizio: nel frattempo puoi consultare lo storico dei precedenti tra le due squadre.';
		return '<p class="bnm-auto">' . esc_html( $t ) . '</p>';
	}
	$t = 'Confronta le migliori quote scommesse per ' . $home . ' - ' . $away . ', sfida valida per ' . ( $g ? 'la ' . $g . 'ª giornata di ' : 'la ' ) . 'Serie A. Analizza le lavagne dei principali bookmaker ADM per i mercati 1X2, Under/Over 2.5 e Gol/NoGol e scopri le probabilità calcolate sulle migliori quote di mercato.';
	$ml     = $tables['ML']['lines'][''] ?? array();
	if ( ! $started && ! empty( $ml['home'] ) && ! empty( $ml['draw'] ) && ! empty( $ml['away'] ) ) {
		$best = array();
		foreach ( array( 'home', 'draw', 'away' ) as $k ) {
			$best[ $k ] = max( $ml[ $k ] );
		}
		$sum = 1 / $best['home'] + 1 / $best['draw'] + 1 / $best['away'];
		$fav = $best['home'] <= $best['away'] ? 'home' : 'away';
		$bk  = array_search( $best[ $fav ], $ml[ $fav ], true );
		$t  .= ' Secondo le quote dei bookmaker, ' . ( 'home' === $fav ? $home : $away ) . ' parte favorita con una quota massima di ' . bnc_odds_fmt( $best[ $fav ] ) . ( isset( $books[ $bk ] ) ? ' su ' . bnc_odds_book_label( $books[ $bk ]['name'] ) : '' ) . ', equivalente a circa il ' . (int) round( 1 / $best[ $fav ] / $sum * 100 ) . '% di probabilità di vittoria.';
	}
	return '<p class="bnm-auto">' . esc_html( $t ) . '</p>';
}

/** Ultimi 5 precedenti tra le due squadre (API-Football, in cache 3 giorni). */
function bnc_cal_h2h( $home, $away ) {
	$teams = (array) get_option( 'bnc_cal_teams', array() );
	$a     = (int) ( $teams[ $home ] ?? 0 );
	$b     = (int) ( $teams[ $away ] ?? 0 );
	if ( ! $a || ! $b ) {
		return array();
	}
	$key = 'bnc_h2h_' . min( $a, $b ) . '_' . max( $a, $b );
	$out = get_transient( $key );
	if ( is_array( $out ) ) {
		return $out;
	}
	$r   = bnc_fd_get( '/fixtures/headtohead', array( 'h2h' => $a . '-' . $b, 'last' => 10 ) );
	$out = array();
	foreach ( is_wp_error( $r ) ? array() : (array) $r as $f ) {
		if ( ! in_array( (string) ( $f['fixture']['status']['short'] ?? '' ), bnc_fdm_done_codes(), true ) ) {
			continue;
		}
		$out[] = array(
			'ts'   => (int) $f['fixture']['timestamp'],
			'lega' => (string) ( $f['league']['name'] ?? '' ),
			'st'   => (int) ( $f['league']['season'] ?? 0 ),
			'h'    => bnc_odds_team( (string) $f['teams']['home']['name'] ),
			'a'    => bnc_odds_team( (string) $f['teams']['away']['name'] ),
			'gol'  => array( (int) $f['goals']['home'], (int) $f['goals']['away'] ),
		);
	}
	usort( $out, function ( $x, $y ) {
		return $y['ts'] - $x['ts'];
	} );
	$out = array_slice( $out, 0, 5 );
	set_transient( $key, $out, is_wp_error( $r ) ? HOUR_IN_SECONDS : 3 * DAY_IN_SECONDS );
	return $out;
}

/** Prossima partita in calendario di una squadra (stessa tabella: quote o calendario della Serie A). */
function bnc_cal_next( $team, $not_id, $from ) {
	global $wpdb;
	$t = bnc_odds_table();
	// Giovanili, femminili e amichevoli hanno lo stesso nome della prima squadra: escluse.
	$skip = '(women|femminil|femenin|feminin|frauen|primavera|youth|juvenil|reserve|friendl|(^|-)u-?(1[5-9]|2[0-3])(-|$))';
	// phpcs:ignore WordPress.DB
	return $wpdb->get_row( $wpdb->prepare( "SELECT id, sport, league_slug, league_name, home, away, start FROM {$t} WHERE ( home = %s OR away = %s ) AND id <> %d AND league_slug NOT REGEXP %s AND status IN ('pending','calendario') AND start > %s ORDER BY start ASC, status = 'calendario' ASC LIMIT 1", $team['raw'], $team['raw'], (int) $not_id, $skip, gmdate( 'Y-m-d H:i:s', $from ) ), ARRAY_A );
}

/** Precedenti e prossimo turno delle due squadre: nelle pagine di Serie A senza quote attive. */
function bnc_cal_history( $ev, $home, $away ) {
	if ( ! bnc_cal_is_sa( $ev ) ) {
		return '';
	}
	$h   = '';
	$h2h = bnc_cal_h2h( $home, $away );
	if ( $h2h ) {
		$h .= '<section class="bnm-h2h"><h2 class="bnm-h2">Precedenti ' . esc_html( $home . '-' . $away ) . '</h2><table><tbody>';
		foreach ( $h2h as $p ) {
			$h .= '<tr><td>' . esc_html( ( $p['st'] ? $p['st'] . '/' . substr( (string) ( $p['st'] + 1 ), -2 ) . ' · ' : '' ) . wp_date( 'd/m/Y', $p['ts'] ) ) . '<small>' . esc_html( bnc_odds_league_label( $p['lega'] ) ) . '</small></td><td>' . esc_html( $p['h'] ) . '</td><td class="bnm-h2h-s">' . (int) $p['gol'][0] . ' - ' . (int) $p['gol'][1] . '</td><td>' . esc_html( $p['a'] ) . '</td></tr>';
		}
		$h .= '</tbody></table></section>';
	}
	$box   = '';
	$start = strtotime( $ev['start'] . ' UTC' );
	// 0.9.111: oltre 14 giorni il prossimo turno non e' ancora noto (coppe, anticipi): solo i precedenti.
	$teams = $start > time() + 14 * DAY_IN_SECONDS ? array() : array( array( 'raw' => $ev['home'], 'n' => $home ), array( 'raw' => $ev['away'], 'n' => $away ) );
	foreach ( $teams as $tm ) {
		$nx = bnc_cal_next( $tm, $ev['id'], max( time(), $start ) ); // dopo questa partita, non da oggi
		if ( ! $nx ) {
			continue;
		}
		$box .= '<a class="bnm-next-c" href="' . esc_url( bnc_ev_url( $nx ) ) . '"><span>Prossima partita ' . esc_html( $tm['n'] ) . '</span><strong>' . esc_html( bnc_odds_team( $nx['home'] ) . ' - ' . bnc_odds_team( $nx['away'] ) ) . '</strong><em>' . esc_html( ucfirst( wp_date( 'D j M · H:i', strtotime( $nx['start'] . ' UTC' ) ) ) . ' · ' . bnc_odds_league_label( $nx['league_name'] ) ) . '</em><b>Vedi le quote &rsaquo;</b></a>';
	}
	if ( '' !== $box ) {
		$h .= '<section class="bnm-next"><h2 class="bnm-h2">Il prossimo turno delle due squadre</h2><div>' . $box . '</div></section>';
	}
	return $h;
}

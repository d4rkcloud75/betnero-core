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
	$venues = array(); // 0.9.184: stadio di ogni partita, per lo schema SportsEvent
	foreach ( $fx as $f ) {
		$hn = $names[ (int) $f['teams']['home']['id'] ] ?? (string) $f['teams']['home']['name'];
		$an = $names[ (int) $f['teams']['away']['id'] ] ?? (string) $f['teams']['away']['name'];
		$teams[ bnc_odds_team( $hn ) ] = (int) $f['teams']['home']['id'];
		$teams[ bnc_odds_team( $an ) ] = (int) $f['teams']['away']['id'];
		if ( preg_match( '/(\d+)\s*$/', (string) ( $f['league']['round'] ?? '' ), $rm ) ) {
			$rounds[ bnc_ev_slug( array( 'home' => $hn, 'away' => $an ) ) ] = (int) $rm[1];
		}
		if ( ! empty( $f['fixture']['venue']['name'] ) ) {
			$venues[ bnc_ev_slug( array( 'home' => $hn, 'away' => $an ) ) ] = array( (string) $f['fixture']['venue']['name'], (string) ( $f['fixture']['venue']['city'] ?? '' ) );
			$venues[ 'casa:' . bnc_ev_slug( array( 'home' => $hn, 'away' => '' ) ) ] = $venues[ bnc_ev_slug( array( 'home' => $hn, 'away' => $an ) ) ]; // 0.9.185: stadio di casa, se API-Football non l'ha ancora scritto per una partita
		}
	}
	update_option( 'bnc_cal_teams', $teams, false );
	update_option( 'bnc_cal_rounds', $rounds, false );
	update_option( 'bnc_cal_venues', $venues, false );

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
	// 0.9.168 (Andrea, file Miglioramenti): tre paragrafi dai dati della partita, prima e dopo il fischio d'inizio.
	$dyn = bnc_cal_dyn_text( $ev, $tables, $books, $started );
	if ( '' !== $dyn ) {
		return $dyn;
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

/* ---------- 0.9.168: testo dinamico della Serie A (script di Andrea dell'11/12, con le correzioni concordate) ---------- */

/** Articoli delle squadre di Serie A 2026/27 (le altre: "il"). */
function bnc_cal_team( $raw ) {
	$n = bnc_odds_team( $raw );
	$map = array( 'AC Milan' => 'Milan', 'FC Internazionale' => 'Inter', 'Inter Milan' => 'Inter', 'AS Roma' => 'Roma', 'SS Lazio' => 'Lazio', 'SSC Napoli' => 'Napoli', 'ACF Fiorentina' => 'Fiorentina', 'Atalanta BC' => 'Atalanta', 'Juventus FC' => 'Juventus' );
	$n = $map[ $n ] ?? $n;
	if ( in_array( $n, array( 'Inter', 'Atalanta', 'Udinese' ), true ) ) {
		return array( 'n' => $n, 'il' => "l'" . $n, 'Il' => "L'" . $n, 'del' => "dell'" . $n, 'per' => "per l'" . $n, 'f' => true );
	}
	if ( in_array( $n, array( 'Juventus', 'Roma', 'Lazio', 'Fiorentina' ), true ) ) {
		return array( 'n' => $n, 'il' => 'la ' . $n, 'Il' => 'La ' . $n, 'del' => 'della ' . $n, 'per' => 'per la ' . $n, 'f' => true );
	}
	return array( 'n' => $n, 'il' => 'il ' . $n, 'Il' => 'Il ' . $n, 'del' => 'del ' . $n, 'per' => 'per il ' . $n, 'f' => false );
}

/** Riga di classifica (API-Football) di una squadra: pos, pt, forma. */
function bnc_cal_standing( $raw ) {
	$all  = (array) get_option( 'bnc_fd_standings', array() );
	$want = bnc_fdm_norm( $raw );
	foreach ( (array) ( $all[135]['righe'] ?? array() ) as $r ) {
		$x = bnc_fdm_norm( $r['nome'] );
		if ( '' !== $x && ( $x === $want || 0 === strpos( $x, $want ) || 0 === strpos( $want, $x ) ) ) {
			return $r;
		}
	}
	return null;
}

/** Migliore quota 1X2 per esito: [ 'home' => [quota, bookmaker], ... ]. */
function bnc_cal_best_1x2( $tables, $books ) {
	$ml  = $tables['ML']['lines'][''] ?? array();
	$out = array();
	foreach ( array( 'home', 'draw', 'away' ) as $k ) {
		if ( empty( $ml[ $k ] ) ) {
			return array();
		}
		$q         = max( $ml[ $k ] );
		$bk        = array_search( $q, $ml[ $k ], true );
		$out[ $k ] = array( $q, isset( $books[ $bk ] ) ? bnc_odds_book_label( $books[ $bk ]['name'] ) : '' );
	}
	return $out;
}

function bnc_cal_q( $b ) {
	return '<strong>' . esc_html( bnc_odds_fmt( $b[0] ) . ( '' !== $b[1] ? ' su ' . $b[1] : '' ) ) . '</strong>';
}

function bnc_cal_link_bonus( $multipla ) {
	return $multipla
		? '<a href="' . esc_url( home_url( '/promozioni/bonus-multipla.html' ) ) . '">bonus multipla</a>'
		: '<a href="' . esc_url( home_url( '/promozioni/bonus-scommesse-sportive.html' ) ) . '">bonus scommesse</a>';
}

function bnc_cal_dyn_text( $ev, $tables, $books, $started ) {
	$score = (string) ( $ev['score'] ?? '' );
	$done  = 'settled' === ( $ev['status'] ?? '' ) && preg_match( '/^(\d+)-(\d+)$/', $score, $gol );
	if ( $started && ! $done ) {
		return ''; // in corso: resta il paragrafo breve
	}
	$best = bnc_cal_best_1x2( $tables, $books );
	$sh   = bnc_cal_standing( $ev['home'] );
	$sa   = bnc_cal_standing( $ev['away'] );
	if ( ! $sh || ! $sa || ( ! $done && ! $best ) ) {
		return '';
	}
	$H   = bnc_cal_team( $ev['home'] );
	$A   = bnc_cal_team( $ev['away'] );
	$g   = bnc_cal_round( $ev );
	$sa_link = '<a href="' . esc_url( home_url( '/scommesse-sportive/calcio/serie-a.html' ) ) . '">Serie A</a>';
	$giorn   = $g ? 'la ' . $g . 'ª giornata di ' . $sa_link : 'la ' . $sa_link;
	$o       = function ( $t, $f ) {
		return $t['f'] ? substr( $f, 0, -1 ) . 'a' : $f; // favorito/favorita, imposto/imposta
	};
	$fx  = function_exists( 'bnc_fdm_fixture_for' ) ? bnc_fdm_fixture_for( $ev ) : null;
	$fd  = $fx ? bnc_fdm_data( $fx ) : null;
	$hid = $fx ? (int) $fx['home']['id'] : 0;
	$p   = array();

	if ( $done ) {
		$gh = (int) $gol[1];
		$ga = (int) $gol[2];
		if ( $gh > $ga ) {
			$sint = esc_html( $H['il'] ) . ' ha superato ' . esc_html( $A['il'] );
			$k    = 'home';
			$seg  = '1';
		} elseif ( $ga > $gh ) {
			$sint = esc_html( $A['il'] ) . ' si è ' . $o( $A, 'imposto' ) . ' sul campo ' . esc_html( $H['del'] );
			$k    = 'away';
			$seg  = '2';
		} else {
			$sint = esc_html( $H['il'] ) . ' e ' . esc_html( $A['il'] ) . ' hanno pareggiato';
			$k    = 'draw';
			$seg  = 'X';
		}
		$qv   = $best ? (float) $best[ $k ][0] : 0;
		$p[]  = 'Risultato finale e riepilogo quote per <strong>' . esc_html( $H['n'] . ' - ' . $A['n'] ) . '</strong>, sfida valida per ' . $giorn . '. Al termine dei novanta minuti, ' . $sint . ' per <strong>' . $gh . '-' . $ga . '</strong>, premiando gli scommettitori che avevano puntato sul segno <strong>' . $seg . '</strong>' . ( $best ? ' (quotato fino a ' . bnc_cal_q( $best[ $k ] ) . ' prima del fischio d\'inizio)' : '' ) . '.';

		$fix   = $fd['fixture'] ?? null;
		$marc  = array();
		$stats = array();
		foreach ( (array) ( $fix['events'] ?? array() ) as $e ) {
			if ( 'Goal' === ( $e['type'] ?? '' ) && 'Missed Penalty' !== ( $e['detail'] ?? '' ) && ! empty( $e['player']['name'] ) ) {
				$marc[ $e['player']['name'] ][] = (int) $e['time']['elapsed'] . ( ! empty( $e['time']['extra'] ) ? '+' . (int) $e['time']['extra'] : '' ) . "'" . ( 'Own Goal' === $e['detail'] ? ' aut.' : ( 'Penalty' === $e['detail'] ? ' rig.' : '' ) );
			}
		}
		foreach ( (array) ( $fix['statistics'] ?? array() ) as $t ) {
			foreach ( (array) $t['statistics'] as $st ) {
				$stats[ (int) $t['team']['id'] === $hid ? 'h' : 'a' ][ $st['type'] ] = $st['value'];
			}
		}
		$p2 = '';
		if ( $marc ) {
			$l = array();
			foreach ( $marc as $who => $mins ) {
				$l[] = $who . ' (' . implode( ', ', $mins ) . ')';
			}
			$p2 = 'A decidere l\'incontro ' . ( count( $l ) > 1 || count( reset( $marc ) ) > 1 ? 'sono state le reti di ' : 'è stata la rete di ' ) . '<strong>' . esc_html( implode( ', ', $l ) ) . '</strong>.';
		} elseif ( 0 === $gh + $ga ) {
			$p2 = 'La gara si è chiusa senza reti nei novanta minuti regolamentari.';
		}
		$ts_h = $stats['h']['Total Shots'] ?? null;
		$ts_a = $stats['a']['Total Shots'] ?? null;
		$xg_h = $stats['h']['expected_goals'] ?? null;
		$xg_a = $stats['a']['expected_goals'] ?? null;
		if ( null !== $ts_h && null !== $ts_a && null !== $xg_h && null !== $xg_a ) {
			$p2 .= ' Sul piano statistico, ' . esc_html( $H['il'] ) . ' ha prodotto <strong>' . (int) $ts_h . ' tiri totali (' . esc_html( $xg_h ) . ' gol attesi xG)</strong> contro i <strong>' . (int) $ts_a . ' tiri (' . esc_html( $xg_a ) . ' xG)</strong> ' . esc_html( $A['del'] ) . '.';
		}
		$p[] = ltrim( $p2 . ' Per quanto riguarda i principali mercati sui gol, il match si è concluso con gli esiti <strong>' . ( $gh + $ga >= 3 ? 'Over 2.5' : 'Under 2.5' ) . '</strong> e <strong>' . ( $gh > 0 && $ga > 0 ? 'Goal' : 'NoGoal' ) . '</strong>, consultabili nel dettaglio nelle tabelle riepilogative delle quote di chiusura qui sotto.' );

		$cl = function ( $t, $s ) {
			return '<strong>' . (int) $s['pt'] . ' punti (' . (int) $s['pos'] . 'º posto)</strong>';
		};
		// shortcut: la classifica salvata è quella di oggi; vale come "dopo la partita" solo se entrambe hanno giocato esattamente $g gare (un recupero rimasto indietro la esclude).
		$ultima = $g && (int) ( $sh['g'] ?? 0 ) === $g && (int) ( $sa['g'] ?? 0 ) === $g;
		if ( ! $ultima ) {
			$p3 = 'Oggi in classifica ' . esc_html( $H['il'] ) . ' occupa il <strong>' . (int) $sh['pos'] . 'º posto con ' . (int) $sh['pt'] . ' punti</strong>, ' . esc_html( $A['il'] ) . ' il <strong>' . (int) $sa['pos'] . 'º con ' . (int) $sa['pt'] . ' punti</strong>.';
		} elseif ( 'draw' === $k ) {
			$p3 = 'Alla luce di questo risultato, ' . esc_html( $H['il'] ) . ' sale a quota ' . $cl( $H, $sh ) . ' e ' . esc_html( $A['il'] ) . ' a quota ' . $cl( $A, $sa ) . '.';
		} else {
			list( $W, $sw, $L, $sl ) = 'home' === $k ? array( $H, $sh, $A, $sa ) : array( $A, $sa, $H, $sh );
			$p3 = 'Alla luce di questo risultato, ' . esc_html( $W['il'] ) . ' si porta a quota ' . $cl( $W, $sw ) . ', mentre ' . esc_html( $L['il'] ) . ' resta al <strong>' . (int) $sl['pos'] . 'º posto con ' . (int) $sl['pt'] . ' punti</strong>.';
		}
		$multi = $qv > 0 && $qv <= 1.75;
		$p[]   = $p3 . ' Le quote di questa partita non sono più giocabili: scopri i prossimi impegni del campionato e ' . ( $multi ? 'combina più eventi in schedina con i migliori ' . bnc_cal_link_bonus( true ) . '.' : 'confronta i migliori ' . bnc_cal_link_bonus( false ) . ' disponibili per il prossimo turno.' );
	} else {
		$sum = 1 / $best['home'][0] + 1 / $best['draw'][0] + 1 / $best['away'][0];
		$fav = $best['home'][0] <= $best['away'][0] ? 'home' : 'away';
		list( $F, $U, $uk ) = 'home' === $fav ? array( $H, $A, 'away' ) : array( $A, $H, 'home' );
		$p[] = 'Confronta le migliori quote scommesse per <strong>' . esc_html( $H['n'] . ' - ' . $A['n'] ) . '</strong>, sfida valida per ' . $giorn . '. Analizzando le quote offerte dai principali bookmaker ADM, ' . esc_html( $F['il'] ) . ' parte ' . $o( $F, 'favorito' ) . ' con una quota massima di ' . bnc_cal_q( $best[ $fav ] ) . ' (equivalente a circa il ' . (int) round( 1 / $best[ $fav ][0] / $sum * 100 ) . '% di probabilità di successo), mentre ' . ( 'away' === $uk ? 'il colpaccio esterno ' : 'il successo casalingo ' ) . esc_html( $U['del'] ) . ' tocca quota ' . bnc_cal_q( $best[ $uk ] ) . '.';

		$forma = function ( $s ) {
			return implode( '', array_map( function ( $c ) {
				return array( 'W' => 'V', 'D' => 'N', 'L' => 'P' )[ $c ] ?? '';
			}, bnc_fd_form5( $s['forma'] ) ) );
		};
		$fh = $forma( $sh );
		$fa = $forma( $sa );
		$vh = substr_count( $fh, 'V' );
		$ph = substr_count( $fh, 'P' );
		$va = substr_count( $fa, 'V' );
		$pa = substr_count( $fa, 'P' );
		$tf_h = $vh >= 3 ? 'attraversa un ottimo momento di forma con ' . $vh . ' vittorie nelle ultime 5 giornate'
			: ( $ph >= 3 ? 'è ' . $o( $H, 'chiamato' ) . ' al riscatto dopo aver incassato ' . $ph . ' sconfitte negli ultimi 5 turni' : 'arriva all\'appuntamento con un rendimento altalenante nelle ultime cinque uscite (' . $fh . ')' );
		$tf_a = $va >= 3 ? 'si presenta in grande fiducia forte di ' . $va . ' successi nelle ultime 5 gare'
			: ( $pa >= 3 ? 'sta vivendo una fase complessa con ' . $pa . ' ko nelle ultime 5 partite disputate' : 'ha raccolto risultati discontinui nel periodo recente (' . $fa . ')' );
		$inj = array( 'h' => array(), 'a' => array() );
		foreach ( (array) ( $fd['injuries'] ?? array() ) as $i ) {
			if ( 'Missing Fixture' === ( $i['player']['type'] ?? '' ) && ! empty( $i['player']['name'] ) ) {
				$inj[ (int) $i['team']['id'] === $hid ? 'h' : 'a' ][] = $i['player']['name'];
			}
		}
		$ih = implode( ', ', array_slice( array_unique( $inj['h'] ), 0, 4 ) );
		$ia = implode( ', ', array_slice( array_unique( $inj['a'] ), 0, 4 ) );
		if ( $fd && '' !== $ih && '' !== $ia ) {
			$ass = 'Sul fronte delle formazioni, i padroni di casa devono rinunciare a ' . $ih . ', mentre tra gli ospiti ' . ( false !== strpos( $ia, ',' ) ? 'restano indisponibili ' : 'resta indisponibile ' ) . $ia . '.';
		} elseif ( $fd && '' !== $ia ) {
			$ass = 'Sul fronte delle formazioni, gli ospiti dovranno fare i conti con l\'indisponibilità di ' . $ia . '.';
		} elseif ( $fd && '' !== $ih ) {
			$ass = 'Per quanto riguarda le scelte di formazione, i padroni di casa devono rinunciare a ' . $ih . '.';
		} elseif ( $fd ) {
			$ass = 'Entrambi gli allenatori arrivano alla sfida senza particolari emergenze legate agli infortuni.';
		} else {
			$ass = ''; // dati sugli indisponibili non ancora letti: meglio niente che una frase sbagliata
		}
		$p[] = 'Osservando la classifica del campionato, ' . esc_html( $H['il'] ) . ' occupa attualmente il <strong>' . (int) $sh['pos'] . 'º posto con ' . (int) $sh['pt'] . ' punti</strong> ' . ( 0 === strpos( $tf_h, 'è' ) ? 'ed ' : 'e ' ) . esc_html( $tf_h ) . '. Di fronte ci sarà ' . esc_html( $A['il'] ) . ', <strong>' . (int) $sa['pos'] . ( $A['f'] ? 'ª' : 'º' ) . ' in graduatoria a quota ' . (int) $sa['pt'] . ' punti</strong>, che ' . esc_html( $tf_a ) . '.' . ( '' !== $ass ? ' ' . esc_html( $ass ) : '' );

		$h2h    = bnc_cal_h2h( bnc_odds_team( $ev['home'] ), bnc_odds_team( $ev['away'] ) );
		$same_h = function ( $name ) use ( $ev ) {
			$x = bnc_fdm_norm( $name );
			$y = bnc_fdm_norm( $ev['home'] );
			return '' !== $x && '' !== $y && ( $x === $y || 0 === strpos( $x, $y ) || 0 === strpos( $y, $x ) );
		};
		$wh  = 0;
		$wa  = 0;
		$dr  = 0;
		foreach ( $h2h as $m ) {
			if ( $m['gol'][0] === $m['gol'][1] ) {
				$dr++;
			} elseif ( ( $m['gol'][0] > $m['gol'][1] ) === $same_h( $m['h'] ) ) {
				$wh++;
			} else {
				$wa++;
			}
		}
		$n   = count( $h2h );
		$pl  = function ( $x, $one, $many ) {
			return 1 === $x ? '1 ' . $one : $x . ' ' . $many;
		};
		$p3  = $n ? ( 1 === $n ? 'Nell\'unico precedente recente tra le due squadre il bilancio registra ' : 'Negli ultimi ' . $n . ' scontri diretti tra le due squadre il bilancio registra ' ) . '<strong>' . esc_html( $pl( $wh, 'vittoria', 'vittorie' ) . ' ' . $H['per'] ) . '</strong>, ' . esc_html( $pl( $dr, 'pareggio', 'pareggi' ) ) . ' e ' . esc_html( $pl( $wa, 'successo', 'successi' ) . ' ' . $A['per'] ) . '. ' : '';
		$multi = $best['home'][0] <= 1.5 || $best['away'][0] <= 1.5;
		$p[]   = $p3 . 'Oltre al classico esito finale 1X2, nelle tabelle qui sotto puoi confrontare in tempo reale i mercati sui gol come Under/Over 2.5 e Goal/NoGoal, ' . ( $multi ? 'ideale anche per combinare più eventi in schedina sfruttando i migliori ' . bnc_cal_link_bonus( true ) . ' disponibili.' : 'confrontando anche le offerte di benvenuto nella sezione dedicata ai ' . bnc_cal_link_bonus( false ) . '.' );
	}
	return '<div class="bnm-auto-dyn"><p class="bnm-auto">' . implode( '</p><p class="bnm-auto">', $p ) . '</p></div>';
}

<?php
/**
 * Blocco "Tabella partite" (0.7.0): piu' partite con le quote 1X2 migliori.
 *
 * - Scelta automatica: un campionato seguito e i prossimi N giorni.
 * - Scelta a mano: le partite spuntate nel blocco.
 * Legge solo la copia locale delle quote (nessuna richiesta in piu' a odds-api.io)
 * e si rinfresca via REST dopo il caricamento, come gli altri blocchi delle quote.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_block_type( 'betnero/tabella-partite', array(
		'title'           => 'Tabella partite',
		'editor_script'   => 'betnero-blocks-editor',
		'style'           => 'betnero-quote',
		'category'        => 'betnero',
		'supports'        => array( 'html' => false, 'align' => array( 'wide' ) ),
		'attributes'      => array(
			'modo'       => array( 'type' => 'string', 'default' => 'auto' ),
			'campionato' => array( 'type' => 'string', 'default' => '' ),
			'giorni'     => array( 'type' => 'number', 'default' => 7 ),
			'limite'     => array( 'type' => 'number', 'default' => 0 ),
			'partite'    => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'number' ) ),
			'risultati'  => array( 'type' => 'boolean', 'default' => true ),
			'titolo'     => array( 'type' => 'string', 'default' => '' ),
			'align'      => array( 'type' => 'string' ),
			'className'  => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_odds_table_block',
	) );
}, 21 );

/** Attributi puliti, gli stessi per il blocco e per il REST. */
function bnc_odds_table_attrs( $a ) {
	$a = is_array( $a ) ? $a : array();
	return array(
		'modo'       => ( isset( $a['modo'] ) && 'manuale' === $a['modo'] ) ? 'manuale' : 'auto',
		// 0.9.71: anche piu' campionati separati da virgola, "calcio" (tutto il calcio) o "tutti" (ogni sport).
		'campionato' => isset( $a['campionato'] ) ? implode( ',', array_filter( array_map( 'sanitize_title', explode( ',', (string) $a['campionato'] ) ) ) ) : '',
		'limite'     => max( 0, min( 60, isset( $a['limite'] ) ? (int) $a['limite'] : 0 ) ),
		'giorni'     => max( 1, min( 14, isset( $a['giorni'] ) ? (int) $a['giorni'] : 7 ) ),
		'partite'    => array_slice( array_values( array_filter( array_map( 'absint', isset( $a['partite'] ) ? (array) $a['partite'] : array() ) ) ), 0, 40 ),
		'risultati'  => ! isset( $a['risultati'] ) || (bool) $a['risultati'],
		'titolo'     => isset( $a['titolo'] ) ? sanitize_text_field( $a['titolo'] ) : '',
		'giorno'     => isset( $a['giorno'] ) ? max( -1, min( 13, (int) $a['giorno'] ) ) : -1, // 0.9.95: giorno del calendario (0 = oggi), -1 = periodo "giorni"
	);
}

/** Partite della tabella, dalla copia locale. */
function bnc_odds_table_rows( $a ) {
	global $wpdb;
	$t    = bnc_odds_table();
	$from = gmdate( 'Y-m-d H:i:s', time() - ( $a['risultati'] ? DAY_IN_SECONDS : 3 * HOUR_IN_SECONDS ) );
	if ( 'manuale' === $a['modo'] ) {
		if ( ! $a['partite'] ) {
			return array();
		}
		$in = implode( ',', array_map( 'intval', $a['partite'] ) );
		return $wpdb->get_results( "SELECT * FROM {$t} WHERE id IN ({$in}) ORDER BY start ASC", ARRAY_A ); // phpcs:ignore WordPress.DB
	}
	if ( '' === $a['campionato'] ) {
		return array();
	}
	$to    = gmdate( 'Y-m-d H:i:s', time() + $a['giorni'] * DAY_IN_SECONDS );
	$limit = $a['limite'] ? $a['limite'] : 300; // 0.9.94: 0 = tutte (tetto di sicurezza 300)
	$slugs = explode( ',', $a['campionato'] );
	// 0.9.35: anche le partite annullate o rinviate, per mostrarle come "Annullata" in tabella.
	if ( array( 'tutti' ) === $slugs ) {
		$where = '1=1';
		$args  = array();
	} elseif ( array( 'calcio' ) === $slugs ) {
		$where = "sport IN ('', 'football', 'soccer')";
		$args  = array();
	} elseif ( array( 'tennis' ) === $slugs ) { // 0.9.74
		$where = "sport = 'tennis'";
		$args  = array();
	} elseif ( array( 'basket' ) === $slugs ) {
		$where = "sport = 'basketball'";
		$args  = array();
	} elseif ( array( 'pallavolo' ) === $slugs ) {
		$where = "sport = 'volleyball'";
		$args  = array();
	} else {
		$where = 'league_slug IN (' . implode( ',', array_fill( 0, count( $slugs ), '%s' ) ) . ')';
		$args  = $slugs;
	}
	if ( in_array( $slugs, array( array( 'tutti' ), array( 'calcio' ), array( 'tennis' ), array( 'basket' ), array( 'pallavolo' ) ), true ) ) {
		$where .= " AND odds_updated IS NOT NULL AND odds NOT IN ('', '[]', '{}', 'null')"; // 0.9.79: per sport intero, solo le partite con quote
		$where .= ' AND ' . bnc_odds_visible_sql(); // 0.9.81: solo i paesi principali
		// 0.9.137: anche le partite in corso, ma solo quelle con il risultato live (filtrate sotto).
		$live = ! $a['risultati'] && function_exists( 'bnc_live_for_ev' );
		if ( ! $a['risultati'] ) { // 0.9.94: solo partite in programma, niente iniziate con quote prepartita (Andrea)
			$where .= $live ? " AND status IN ('pending','live')" : " AND status = 'pending'"; // 0.9.148: a partita iniziata il fornitore passa a 'live' e la riga spariva
			$from   = gmdate( 'Y-m-d H:i:s', time() - ( $live ? 3 * HOUR_IN_SECONDS : 0 ) );
		}
		if ( $a['giorno'] >= 0 ) { // 0.9.95: un solo giorno del calendario, tutte le partite (tetto 300 per sport)
			$d0    = ( new DateTimeImmutable( 'today', wp_timezone() ) )->modify( '+' . $a['giorno'] . ' day' );
			$from  = gmdate( 'Y-m-d H:i:s', max( time() - ( $live ? 3 * HOUR_IN_SECONDS : 0 ), $d0->getTimestamp() ) );
			$to    = gmdate( 'Y-m-d H:i:s', $d0->modify( '+1 day' )->getTimestamp() - 1 );
			$limit = 300;
		}
		$args[] = $from;
		$args[] = $to;
		// phpcs:ignore WordPress.DB
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$where} AND status <> 'calendario' AND start >= %s AND start <= %s ORDER BY start ASC LIMIT 300", $args ), ARRAY_A );
		$now  = time();
		$rows = $a['risultati'] ? $rows : array_values( array_filter( $rows, function ( $r ) use ( $now ) {
			if ( strtotime( $r['start'] . ' UTC' ) > $now ) {
				return true;
			}
			$lv = function_exists( 'bnc_live_for_ev' ) ? bnc_live_for_ev( $r ) : null;
			return $lv && ! in_array( $lv['st'], bnc_fdm_done_codes(), true );
		} ) );
		if ( count( $rows ) > $limit ) {
			// 0.9.137: con il limite si tengono prima i campionati principali (Andrea: la Premier spariva dietro le partite minori).
			$prio = array_flip( array_unique( array_merge( function_exists( 'bnc_nav_order' ) ? bnc_nav_order() : array(), bnc_odds_principal_slugs() ) ) );
			$pick = $rows;
			usort( $pick, function ( $x, $y ) use ( $prio ) {
				return array( isset( $prio[ $x['league_slug'] ] ) ? $prio[ $x['league_slug'] ] : 999, $x['start'] ) <=> array( isset( $prio[ $y['league_slug'] ] ) ? $prio[ $y['league_slug'] ] : 999, $y['start'] );
			} );
			$keep = array_flip( wp_list_pluck( array_slice( $pick, 0, $limit ), 'id' ) );
			$rows = array_values( array_filter( $rows, function ( $r ) use ( $keep ) {
				return isset( $keep[ $r['id'] ] );
			} ) );
		}
		return $rows;
	}
	$args[] = $from;
	$args[] = $to;
	// phpcs:ignore WordPress.DB
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$where} AND status <> 'calendario' AND start >= %s AND start <= %s ORDER BY start ASC LIMIT " . (int) $limit, $args ), ARRAY_A );
}

function bnc_odds_table_render( $a ) {
	$a    = bnc_odds_table_attrs( $a );
	// 0.9.94: "tutti" = una fascia per sport, calcio per primo (come Oddspedia, richiesta di Andrea); il limite vale per ogni sport.
	if ( 'tutti' === $a['campionato'] && 'auto' === $a['modo'] ) {
		$a['giorno'] = max( 0, $a['giorno'] ); // 0.9.95: calendario a giorni, si parte da oggi
		$out         = '';
		foreach ( array( 'calcio' => '⚽ Calcio', 'tennis' => '🎾 Tennis', 'basket' => '🏀 Basket', 'pallavolo' => '🏐 Pallavolo' ) as $sp => $label ) {
			$out .= bnc_odds_table_render( array_merge( $a, array( 'campionato' => $sp, 'titolo' => $label ) ) );
		}
		$d0  = ( new DateTimeImmutable( 'today', wp_timezone() ) )->modify( '+' . $a['giorno'] . ' day' );
		$lab = 0 === $a['giorno'] ? 'Oggi' : ( 1 === $a['giorno'] ? 'Domani' : ucfirst( wp_date( 'l', $d0->getTimestamp() ) ) );
		$nav = '<div class="bnq-dnav"><button type="button" data-g="' . ( $a['giorno'] - 1 ) . '"' . disabled( 0 === $a['giorno'], true, false ) . ' aria-label="Giorno prima"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>'
			. '<span><strong>' . esc_html( $lab ) . '</strong> ' . esc_html( wp_date( 'j M', $d0->getTimestamp() ) ) . '</span>'
			. '<button type="button" data-g="' . ( $a['giorno'] + 1 ) . '"' . disabled( 6 <= $a['giorno'], true, false ) . ' aria-label="Giorno dopo"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button></div>';
		if ( '' === $out ) {
			$out = '<p class="bnq-empty">Nessuna partita in programma in questo giorno.</p>';
		}
		return '<div class="bnq-sports"><div class="bnq-sports-h">' . ( '' !== $a['titolo'] ? '<p class="bnq-sports-t">' . esc_html( $a['titolo'] ) . '</p>' : '' ) . $nav . '</div>' . $out . '</div>';
	}
	$rows = bnc_odds_table_rows( $a );
	if ( ! $rows ) {
		return '';
	}
	$books  = bnc_odds_shown_books();
	$outs   = array( '1' => '1', 'X' => 'X', '2' => '2' );
	$multi  = count( array_unique( wp_list_pluck( $rows, 'league_slug' ) ) ) > 1; // 0.9.71: piu' campionati, si mostra il torneo in ogni riga
	$titolo = '' !== $a['titolo'] ? $a['titolo'] : ( 'auto' === $a['modo'] && ! $multi ? 'Quote ' . bnc_odds_league_label( $rows[0]['league_name'] ) : 'Quote delle partite' );
	$h      = '<div class="bnq bnq-tab"><p class="bnq-title">' . esc_html( $titolo ) . '</p>';
	$day    = '';
	$latest = 0;
	// 0.9.95: tabelle per sport intero raggruppate per torneo (paese / torneo con logo), principali prima.
	$group = in_array( $a['campionato'], array( 'calcio', 'tennis', 'basket', 'pallavolo' ), true );
	if ( $group ) {
		$prio  = array_flip( array_unique( array_merge( function_exists( 'bnc_nav_order' ) ? bnc_nav_order() : array(), array( 'basketball-usa-nba', 'basketball-international-euroleague', 'basketball-italy-serie-a' ), bnc_odds_principal_slugs() ) ) );
		$first = array();
		foreach ( $rows as $r ) {
			$k           = wp_date( 'Ymd', strtotime( $r['start'] . ' UTC' ) ) . '|' . $r['league_slug'];
			$first[ $k ] = isset( $first[ $k ] ) ? $first[ $k ] : $r['start'];
		}
		usort( $rows, function ( $x, $y ) use ( $prio, $first ) {
			$kx = wp_date( 'Ymd', strtotime( $x['start'] . ' UTC' ) ) . '|' . $x['league_slug'];
			$ky = wp_date( 'Ymd', strtotime( $y['start'] . ' UTC' ) ) . '|' . $y['league_slug'];
			$px = isset( $prio[ $x['league_slug'] ] ) ? $prio[ $x['league_slug'] ] : 99;
			$py = isset( $prio[ $y['league_slug'] ] ) ? $prio[ $y['league_slug'] ] : 99;
			return array( substr( $kx, 0, 8 ), $px, $first[ $kx ], $kx, $x['start'] ) <=> array( substr( $ky, 0, 8 ), $py, $first[ $ky ], $ky, $y['start'] );
		} );
		$multi = false;
	}
	$lg   = '';
	$fdid = function_exists( 'bnc_nav_fd_ids' ) ? bnc_nav_fd_ids() : array();
	$cut  = $group && $a['giorno'] >= 0 ? 10 : 0; // 0.9.105: nel calendario 10 partite per sport, le altre con "Vedi piu' eventi"
	$idx  = 0;
	foreach ( $rows as $r ) {
		$more = $cut && $idx >= $cut ? ' bnq-more' : '';
		++$idx;
		$r['odds'] = json_decode( (string) $r['odds'], true );
		$r['odds'] = is_array( $r['odds'] ) ? $r['odds'] : array();
		$ts        = strtotime( $r['start'] . ' UTC' );
		$d         = wp_date( 'l j F', $ts );
		if ( $d !== $day ) {
			$h  .= ( '' !== $day ? '</div>' : '' ) . '<div class="bnq-day">' . ( $group && $a['giorno'] >= 0 ? '' : '<p class="bnq-day-t">' . esc_html( ucfirst( $d ) ) . '</p>' );
			$day = $d;
			$lg  = '';
		}
		if ( $group && $r['league_slug'] !== $lg ) {
			$lg   = $r['league_slug'];
			$name = (string) $r['league_name'];
			$pos  = strpos( $name, ' - ' );
			if ( 'tennis' !== $r['sport'] && false !== $pos && function_exists( 'bnc_nav_country' ) ) {
				list( $paese, $flag ) = bnc_nav_country( substr( $name, 0, $pos ) );
				$txt                  = $paese . ' / ' . bnc_odds_league_label( $name );
			} else {
				$flag = '';
				$txt  = 0 === strpos( $name, 'Tennis - ' ) ? substr( $name, 9 ) : $name;
			}
			$logo = isset( $fdid[ $lg ] ) && function_exists( 'bnc_fd_league_logo' ) ? bnc_fd_league_logo( $fdid[ $lg ] ) : '';
			// 0.9.139: intestazione torneo cliccabile verso la pagina del campionato
			$lurl = function_exists( 'bnc_ev_league_page' ) && '' !== (string) $lg ? (string) current( bnc_ev_league_page( array( 'sport' => $r['sport'], 'league_slug' => $lg, 'league_name' => $name ) ) ) : '';
			$h   .= '<p class="bnq-lgh' . $more . '">' . ( '' !== $lurl ? '<a href="' . esc_url( $lurl ) . '">' : '' ) . ( '' !== $logo ? '<img src="' . esc_url( $logo ) . '" alt="" width="18" height="18" loading="lazy" decoding="async">' : ( '' !== $flag ? '<span class="bnq-flag">' . esc_html( $flag ) . '</span>' : '' ) ) . '<span>' . esc_html( $txt ) . '</span>' . ( '' !== $lurl ? '</a>' : '' ) . '</p>';
		}
		$started = 'pending' !== $r['status'] || $ts <= time();
		$stale   = 2 === bnc_odds_stale( array( 'start' => $r['start'], 'status' => $r['status'], 'odds_updated' => $r['odds_updated'] ) );
		$lv      = null;
		if ( 'cancelled' === $r['status'] ) {
			$when = '<span class="bnq-st">Annullata</span>';
		} elseif ( 'settled' === $r['status'] && '' !== $r['score'] ) {
			$when = '<span class="bnq-st is-ft">Finale</span>';
		} elseif ( $started ) {
			$lv   = function_exists( 'bnc_live_for_ev' ) ? bnc_live_for_ev( $r ) : null; // 0.9.132: risultato live
			$when = '<span class="bnq-st is-live" data-bnl="1">' . bnc_live_tag( $lv ) . ( $lv && 'HT' === $lv['st'] ? '<span class="bnq-ht">Intervallo</span>' : esc_html( $lv ? bnc_live_label( $lv ) : 'In corso' ) ) . '</span>';
		} else {
			$when = '<span class="bnq-st">' . esc_html( wp_date( 'H:i', $ts ) ) . '</span>';
		}
		$score = array( '', '' );
		if ( '' !== $r['score'] && false !== strpos( $r['score'], '-' ) ) {
			$score = explode( '-', $r['score'], 2 );
		} elseif ( ! empty( $lv ) && 'settled' !== $r['status'] && 'cancelled' !== $r['status'] ) {
			$score = array( (string) $lv['h'], (string) $lv['a'] );
		}
		// 0.9.210: la riga porta alla pagina della partita (articolo se c'e'), come il pulsante a destra.
		$pid  = function_exists( 'bnc_match_post' ) ? bnc_match_post( (int) $r['id'] ) : 0;
		$href = $pid ? get_permalink( $pid ) : ( function_exists( 'bnc_match_url' ) ? bnc_match_url( $r ) : '' );
		$h .= '<div class="bnq-mt' . $more . '"' . ( $href ? ' data-href="' . esc_url( $href ) . '"' : '' ) . '>' . $when . '<div class="bnq-teams2' . ( mb_strlen( bnc_odds_team( $r['home'] ) . bnc_odds_team( $r['away'] ) ) > 16 ? ' is-long' : '' ) . '"><span>' . bnc_team_badge( $r['home'], $r['sport'] ) . esc_html( bnc_odds_team( $r['home'] ) ) . '</span><span>' . bnc_team_badge( $r['away'], $r['sport'] ) . esc_html( bnc_odds_team( $r['away'] ) ) . '</span>' . ( $multi ? '<em class="bnq-lg">' . esc_html( bnc_odds_league_label( $r['league_name'] ) ) . '</em>' : '' ) . '</div>';
		$h .= '<div class="bnq-sc">' . ( 'settled' === $r['status'] || ! empty( $lv ) ? '<b>' . esc_html( trim( $score[0] ) ) . '</b><b>' . esc_html( trim( $score[1] ) ) . '</b>' : '' ) . '</div>';
		// 0.9.204: sport senza pareggio (tennis, pallavolo, basket...): due colonne se nessun bookmaker quota la X.
		$ro = $outs;
		if ( ! in_array( (string) $r['sport'], array( '', 'football', 'soccer' ), true ) ) {
			$hx = false;
			foreach ( $books as $name => $op ) {
				$hx = $hx || bnc_odds_price( isset( $r['odds'][ $name ] ) ? $r['odds'][ $name ] : array(), '1x2', 'X' ) > 0;
			}
			if ( ! $hx ) {
				unset( $ro['X'] );
			}
		}
		$celle = '';
		$quota = false;
		foreach ( $ro as $ok => $ol ) {
			$best = 0.0;
			$bop  = null;
			$all  = array();
			if ( ! $stale ) {
				foreach ( $books as $name => $op ) {
					$p            = bnc_odds_price( isset( $r['odds'][ $name ] ) ? $r['odds'][ $name ] : array(), '1x2', $ok );
					$all[ $name ] = $p;
					if ( $p > $best ) {
						$best = $p;
						$bop  = $op;
					}
				}
			}
			$quota = $quota || $best > 0;
			$inner = '<span class="bnq-ol">' . esc_html( $ol ) . '</span><strong>' . esc_html( bnc_odds_fmt( $best ) ) . '</strong>';
			if ( $bop && ! $started && ! empty( $bop['go_url'] ) ) {
				// 0.9.29: sotto la quota il logo del bookmaker (mail di Francesco del 27/11); senza logo resta il nome.
				$blogo  = ( ! empty( $bop['logo_id'] ) || ! empty( $bop['logo_url'] ) ) ? bnc_logo( $bop ) : '';
				$inner .= '' !== $blogo ? '<span class="bnq-bk is-logo"' . bnc_logo_fit_style( $bop ) . '>' . $blogo . '</span>' : '<span class="bnq-bk">' . esc_html( bnc_odds_book_label( $bop['name'] ) ) . '</span>';
				// 0.9.125: "+" per la schedina accanto al link del bookmaker (un pulsante non puo' stare dentro un link).
				$celle .= '<span class="bnq-ocw"><a class="bnq-oc" href="' . esc_url( $bop['go_url'] ) . '" rel="nofollow sponsored noopener"' . ( ! empty( $bop['go_blank'] ) ? ' target="_blank"' : '' ) . ' title="' . esc_attr( 'Quota ' . $ol . ' su ' . $bop['name'] ) . '">' . $inner . '</a>' . ( function_exists( 'bnc_sch_btn' ) ? bnc_sch_btn( $r, (string) $ok, $best, bnc_odds_book_label( $bop['name'] ), $bop, $all ) : '' ) . '</span>';
			} else {
				$celle .= '<span class="bnq-oc is-off">' . $inner . '<span class="bnq-bk">&nbsp;</span></span>';
			}
		}
		// 0.9.263: partita in programma senza nessuna quota, un messaggio al posto dei tre trattini.
		$h .= $quota || $started
			? '<div class="bnq-o3' . ( 2 === count( $ro ) ? ' is-2' : '' ) . '">' . $celle . '</div>'
			: '<div class="bnq-o3 is-attesa"><p class="bnq-attesa"><strong>Quote in arrivo</strong><span>Appena i bookmaker le pubblicano</span></p></div>';
		// 0.9.5: "Quote e pronostico" se c'e' l'articolo, altrimenti "Quote" (pagina partita).
		if ( $pid ) {
			$h .= '<a class="bnq-go is-tip" href="' . esc_url( get_permalink( $pid ) ) . '">Quote e pronostico</a>';
		} elseif ( function_exists( 'bnc_match_url' ) ) {
			// 0.9.34: la pagina partita resta online anche a partita iniziata o finita, quindi "Quote" c'e' su tutte le righe.
			$h .= '<a class="bnq-go" href="' . esc_url( bnc_match_url( $r ) ) . '">Quote</a>';
		} else {
			$h .= '<span class="bnq-go is-off"></span>';
		}
		$h .= '</div>';
		if ( $r['odds_updated'] ) {
			$latest = max( $latest, strtotime( $r['odds_updated'] . ' UTC' ) );
		}
	}
	$h .= '</div>';
	if ( $cut && count( $rows ) > $cut ) {
		$h .= '<button type="button" class="bnq-moreb" onclick="this.closest(\'.bnq-tab\').classList.add(\'is-all\');this.remove()">Vedi più eventi (' . ( count( $rows ) - $cut ) . ')</button>';
	}
	$note = $latest ? 'Quote migliori tra i nostri bookmaker, aggiornate alle ' . wp_date( 'd/m H:i', $latest ) . '. Tocca una quota per giocarla, aggiungerla alla schedina o vederne l\'andamento. "Quote e pronostico" apre l\'articolo con le quote; "Quote" apre la pagina della partita con tutti i mercati.' : '';
	return $h . ( $note ? '<p class="bnq-note">' . esc_html( $note ) . '</p>' : '' ) . '<p class="bnq-adm">18+ | Gioca responsabilmente | Le quote possono variare</p></div>';
}

function bnc_odds_table_block( $a ) {
	$a     = bnc_odds_table_attrs( $a );
	$inner = bnc_odds_table_render( $a );
	if ( '' === $inner ) {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<p class="bnq-empty">' . ( 'manuale' === $a['modo'] ? 'Spunta le partite nelle impostazioni del blocco (a destra).' : ( '' === $a['campionato'] ? 'Scegli il campionato nelle impostazioni del blocco (a destra).' : 'Nessuna partita in questo periodo, oppure campionato non ancora letto in Operatori &gt; Quote.' ) ) . '</p>';
		}
		return '';
	}
	wp_enqueue_script( 'betnero-quote' );
	return '<div class="bnq-live" data-tab="' . esc_attr( wp_json_encode( $a ) ) . '" data-url="' . esc_url( rest_url( 'betnero/v1/quote/tabella' ) ) . '">' . $inner . '</div>';
}

add_action( 'rest_api_init', function () {
	// Tabella aggiornata dopo il caricamento della pagina (pubblico, come i dati gia' nella pagina).
	register_rest_route( 'betnero/v1', '/quote/tabella', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'a' => array( 'type' => 'string', 'required' => true ) ),
		'callback'            => function ( $req ) {
			$a   = json_decode( (string) $req['a'], true );
			$res = rest_ensure_response( array( 'html' => bnc_odds_table_render( $a ) ) );
			$res->header( 'Cache-Control', 'public, max-age=120' );
			return $res;
		},
	) );
	// Per l'editor: campionati seguiti e partite in programma da spuntare.
	register_rest_route( 'betnero/v1', '/quote/partite', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function () {
			global $wpdb;
			$t    = bnc_odds_table();
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, league_slug, league_name, home, away, start FROM {$t} WHERE start > %s AND status IN ('pending','live') ORDER BY start ASC LIMIT 500", gmdate( 'Y-m-d H:i:s', time() - 3 * HOUR_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
			$out  = array( 'campionati' => array(), 'partite' => array() );
			foreach ( bnc_odds_principal_slugs() as $slug ) {
				$out['campionati'][ $slug ] = $slug;
			}
			foreach ( $rows as $r ) {
				$out['campionati'][ $r['league_slug'] ] = bnc_odds_league_label( $r['league_name'] );
				$out['partite'][] = array(
					'id'    => (int) $r['id'],
					'label' => wp_date( 'd/m H:i', strtotime( $r['start'] . ' UTC' ) ) . ' ' . bnc_odds_team( $r['home'] ) . ' - ' . bnc_odds_team( $r['away'] ),
					'lega'  => bnc_odds_league_label( $r['league_name'] ),
				);
			}
			return $out;
		},
	) );
} );

/**
 * 0.9.118: loghi dei bookmaker con lo stesso "peso" sotto le quote (riunione del 10/12): l'altezza
 * dipende dalla forma del logo, cosi' un logo quadrato non sembra piu' grande di uno lungo e basso.
 */
function bnc_logo_fit_style( $op ) {
	$id  = empty( $op['logo_id'] ) ? 0 : (int) $op['logo_id'];
	$src = $id ? wp_get_attachment_image_src( $id, 'medium' ) : false;
	if ( ! $src || empty( $src[1] ) || empty( $src[2] ) ) {
		return '';
	}
	$h = (int) round( min( 20, max( 11, sqrt( 900 * $src[2] / $src[1] ) ) ) ); // area di circa 900 px quadrati
	return ' style="--bnq-lh:' . $h . 'px"';
}

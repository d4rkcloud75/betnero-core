<?php
/**
 * 0.9.182 (Andrea, 15/12): andata e ritorno tra le stesse squadre non devono contendersi le ricerche.
 * - Title, H1 e description cambiano con lo stato della partita: senza quote "Calendario e Precedenti",
 *   con le quote "Quote e Bonus Scommesse" con la data, finita "Risultato e Statistiche".
 * - Riquadro in cima che rimanda all'altra sfida (stesse squadre a campi invertiti) secondo il suo stato.
 * - Schema SportsEvent con la data d'inizio.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 'futura' (senza quote), 'attiva' (quote, anche in corso), 'finita', 'annullata'. */
function bnc_ms_state( $ev ) {
	$ts = strtotime( $ev['start'] . ' UTC' );
	if ( 'cancelled' === $ev['status'] ) {
		return 'annullata';
	}
	if ( 'settled' === $ev['status'] || $ts < time() - 3 * HOUR_IN_SECONDS ) {
		return 'finita';
	}
	if ( $ts <= time() ) {
		return 'attiva';
	}
	return empty( $ev['odds'] ) || 2 === bnc_odds_stale( $ev ) ? 'futura' : 'attiva';
}

/** L'altra sfida della stagione tra le stesse squadre, a campi invertiti (la piu' vicina, entro 330 giorni). */
function bnc_ms_other( $ev ) {
	static $cache = array();
	if ( ! array_key_exists( $ev['id'], $cache ) ) {
		global $wpdb;
		$t  = bnc_odds_table();
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE league_slug = %s AND home = %s AND away = %s AND status <> 'cancelled' AND ABS( TIMESTAMPDIFF( DAY, start, %s ) ) < 330 ORDER BY ABS( TIMESTAMPDIFF( SECOND, start, %s ) ) LIMIT 1", $ev['league_slug'], $ev['away'], $ev['home'], $ev['start'], $ev['start'] ) ); // phpcs:ignore WordPress.DB
		$cache[ $ev['id'] ] = $id ? bnc_odds_event( $id ) : null;
	}
	return $cache[ $ev['id'] ];
}

/** Title, H1 e description della pagina partita secondo lo stato. */
function bnc_ms_head( $ev ) {
	$home = bnc_odds_team( $ev['home'] );
	$away = bnc_odds_team( $ev['away'] );
	$ts   = strtotime( $ev['start'] . ' UTC' );
	$lega = bnc_odds_league_label( $ev['league_name'] );
	$day  = ucwords( wp_date( 'j F Y', $ts ) );
	$st   = bnc_ms_state( $ev );
	if ( 'futura' === $st ) {
		$g = function_exists( 'bnc_cal_round' ) ? bnc_cal_round( $ev ) : 0;
		$t = 'Calendario e Precedenti ' . $home . '-' . $away . ' (' . $day . ')';
		return array( $t, $t, 'Data, precedenti e statistiche di ' . $home . ' - ' . $away . ' (' . ( $g ? $g . 'ª giornata di ' : '' ) . $lega . '). Le quote dei bookmaker ADM arrivano circa due settimane prima della partita.' );
	}
	if ( 'finita' === $st ) {
		$sc = '' !== (string) $ev['score'] ? (string) $ev['score'] : $day;
		$t  = 'Risultato e Statistiche ' . $home . '-' . $away . ' (' . $sc . ')';
		return array( $t, $t, 'Risultato, statistiche e quote finali di ' . $home . ' - ' . $away . ' del ' . $day . ', ' . $lega . '.' );
	}
	$seo = bnc_ev_seo( bnc_yoast_event_values( $ev, '' ) );
	return array( 'Quote e Bonus Scommesse ' . $home . '-' . $away . ' (' . ucwords( wp_date( 'j F', $ts ) ) . ') | ' . $lega, 'Quote ' . $home . '-' . $away, $seo['_yoast_wpseo_metadesc'] );
}

/**
 * 0.9.253: pronostico all'indirizzo della partita, a partita finita: title o description come le pagine senza articolo.
 * Vuoto se la partita non e' finita o se il testo e' stato scritto a mano (diverso dall'ultimo automatico). Il testo salvato non cambia.
 */
function bnc_ms_post_seo( $key ) {
	$id = is_singular( 'post' ) ? get_queried_object_id() : 0;
	if ( ! $id || ! bnc_ev_post_on_event( $id ) ) {
		return '';
	}
	$auto = (array) get_post_meta( $id, '_bn_seo_auto', true );
	$cur  = (string) get_post_meta( $id, $key, true );
	if ( '' !== $cur && $cur !== (string) ( $auto[ $key ] ?? '' ) ) {
		return '';
	}
	$ev = bnc_odds_event( (int) get_post_meta( $id, '_bn_quote_evento', true ) );
	return $ev && 'finita' === bnc_ms_state( $ev ) ? bnc_ms_head( $ev )[ '_yoast_wpseo_title' === $key ? 0 : 2 ] : '';
}
add_filter( 'wpseo_title', function ( $t ) {
	$m = bnc_ms_post_seo( '_yoast_wpseo_title' );
	return '' !== $m ? $m : $t;
} );
foreach ( array( 'wpseo_metadesc', 'wpseo_opengraph_desc' ) as $bnc_f ) {
	add_filter( $bnc_f, function ( $d ) {
		$m = bnc_ms_post_seo( '_yoast_wpseo_metadesc' );
		return '' !== $m ? $m : $d;
	} );
}
add_filter( 'wpseo_schema_webpage', function ( $w ) { // Yoast qui non passa dai filtri sopra
	foreach ( array( 'name' => '_yoast_wpseo_title', 'description' => '_yoast_wpseo_metadesc' ) as $k => $key ) {
		$m = bnc_ms_post_seo( $key );
		if ( '' !== $m ) {
			$w[ $k ] = $m;
		}
	}
	return $w;
} );

/** Riquadro in cima: rimando all'altra sfida, o "Match concluso". Vuoto con le quote attive. */
function bnc_ms_box( $ev ) {
	$st = bnc_ms_state( $ev );
	if ( 'futura' !== $st && 'finita' !== $st ) {
		return '';
	}
	$o    = bnc_ms_other( $ev );
	$os   = $o ? bnc_ms_state( $o ) : '';
	$on   = $o ? bnc_odds_team( $o['home'] ) . '-' . bnc_odds_team( $o['away'] ) : '';
	$oday = $o ? wp_date( 'l j F Y', strtotime( $o['start'] . ' UTC' ) ) : '';
	$lega = bnc_odds_league_label( $ev['league_name'] );
	list( $lp ) = bnc_ev_league_page( $ev );
	$btn  = array( $lp, 'Quote ' . $lega );
	if ( 'futura' === $st ) {
		if ( 'attiva' === $os ) {
			$k   = 'Cerchi la partita di ' . $oday . '?';
			$txt = esc_html( $on . ' ha già le quote dei bookmaker ADM e i bonus' . ( bnc_match_post( $o['id'] ) ? ', con il nostro pronostico.' : '.' ) );
			$btn = array( bnc_match_url( $o ), 'Quote ' . $on );
		} else {
			$k   = 'Quote in arrivo';
			$txt = esc_html( ( 'finita' === $os ? $on . ' del ' . wp_date( 'j F Y', strtotime( $o['start'] . ' UTC' ) ) . ' è finita' . ( '' !== (string) $o['score'] ? ' ' . $o['score'] : '' ) . '. ' : '' ) . 'Le quote di questa partita arrivano circa due settimane prima del calcio d\'inizio. Nel frattempo qui sotto trovi precedenti e statistiche.' );
		}
		$icon = '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>';
	} else {
		$k = 'Match concluso' . ( '' !== (string) $ev['score'] ? ' ' . $ev['score'] : '' );
		if ( $o && strtotime( $o['start'] . ' UTC' ) > time() ) {
			if ( 'attiva' === $os ) {
				$txt = esc_html( 'Il ritorno è alle porte: ' . $on . ' si gioca ' . $oday . ' e ha già le quote dei bookmaker ADM.' );
				$btn = array( bnc_match_url( $o ), 'Quote ' . $on );
			} else {
				$txt = esc_html( 'Le quote di questa partita non sono più attive. La prossima sfida ' ) . '<a href="' . esc_url( bnc_match_url( $o ) ) . '">' . esc_html( $on ) . '</a>' . esc_html( ' si gioca ' . $oday . '. Vuoi scommettere oggi? Guarda le quote della prossima giornata di ' . $lega . '.' );
			}
		} else {
			$txt = esc_html( 'Le quote di questa partita non sono più attive. Scopri le quote attive delle prossime partite di ' . $lega . '.' );
		}
		$icon = '<circle cx="12" cy="12" r="9"></circle><path d="M8 12l3 3 5-6"></path>';
	}
	return '<section class="bnm-done" aria-label="' . esc_attr( $k ) . '"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icon . '</svg>'
		. '<div><strong>' . esc_html( $k ) . '</strong><span>' . $txt . '</span></div>'
		. '<a href="' . esc_url( $btn[0] ) . '">' . esc_html( $btn[1] ) . ' &rsaquo;</a></section>';
}

/** Stadio [nome, citta'] dal calendario di API-Football, o null. */
function bnc_ms_venue( $ev ) {
	$f = function_exists( 'bnc_fdm_fixture_for' ) ? bnc_fdm_fixture_for( $ev ) : null;
	if ( ! empty( $f['venue'][0] ) ) {
		return $f['venue'];
	}
	$v = (array) get_option( 'bnc_cal_venues', array() );
	return $v[ bnc_ev_slug( $ev ) ] ?? $v[ 'casa:' . bnc_ev_slug( array( 'home' => $ev['home'], 'away' => '' ) ) ] ?? null;
}

// 0.9.184: gli stadi si salvano dalla prossima lettura dei dati calcio: la prima volta subito.
add_action( 'init', function () {
	if ( false === get_option( 'bnc_cal_venues', false ) && '' !== bnc_fd_key() && ! get_transient( 'bnc_ms_venues_try' ) ) {
		set_transient( 'bnc_ms_venues_try', 1, HOUR_IN_SECONDS );
		wp_schedule_single_event( time() + 30, 'bnc_fd_sync' );
	}
} );

/* Schema SportsEvent: Google capisce quale delle due sfide e' imminente. 0.9.184: campi chiesti da Search Console. */
add_action( 'wp_head', function () {
	$ev = get_query_var( 'bn_partita' ) ? bnc_match_current() : null;
	if ( ! $ev && is_singular( 'post' ) && bnc_ev_post_on_event( get_queried_object_id() ) ) { // 0.9.183: anche il pronostico che sta all'indirizzo della partita
		$ev = bnc_odds_event( (int) get_post_meta( get_queried_object_id(), '_bn_quote_evento', true ) );
	}
	if ( ! $ev ) {
		return;
	}
	$ts    = strtotime( $ev['start'] . ' UTC' );
	$home  = bnc_odds_team( $ev['home'] );
	$away  = bnc_odds_team( $ev['away'] );
	$day   = function_exists( 'bnc_cal_waiting' ) && bnc_cal_waiting( $ev ); // orario non ancora confermato: solo il giorno
	$team  = function ( $n ) {
		$t   = array( '@type' => 'SportsTeam', 'name' => $n );
		$img = function_exists( 'bnc_fd_crest' ) ? bnc_fd_crest( $n ) : '';
		return $img ? $t + array( 'logo' => $img ) : $t;
	};
	$d = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'SportsEvent',
		'name'        => $home . ' - ' . $away,
		'description' => bnc_ms_head( $ev )[2],
		'url'         => bnc_match_url( $ev ),
		'startDate'   => $day ? wp_date( 'Y-m-d', $ts ) : wp_date( 'c', $ts ),
		'endDate'     => $day ? wp_date( 'Y-m-d', $ts ) : wp_date( 'c', $ts + 2 * HOUR_IN_SECONDS ), // durata di una partita, recupero compreso
		'eventStatus' => 'https://schema.org/' . ( 'cancelled' === $ev['status'] ? 'EventCancelled' : 'EventScheduled' ),
		'homeTeam'    => $team( $home ),
		'awayTeam'    => $team( $away ),
		'performer'   => array( $team( $home ), $team( $away ) ),
		'organizer'   => array( '@type' => 'SportsOrganization', 'name' => bnc_odds_league_label( $ev['league_name'] ) ), // non superEvent: Google lo leggeva come un secondo evento senza data
	);
	$v = bnc_ms_venue( $ev );
	if ( $v ) {
		$d['location'] = array( '@type' => 'Place', 'name' => $v[0], 'address' => array( '@type' => 'PostalAddress', 'addressLocality' => $v[1] ) );
	}
	$img = array_values( array_filter( array( $d['homeTeam']['logo'] ?? '', $d['awayTeam']['logo'] ?? '' ) ) );
	if ( $img ) {
		$d['image'] = $img;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
} );

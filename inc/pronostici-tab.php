<?php
/**
 * 0.9.163 (Andrea, file Miglioramenti): in /blog/pronostici/, sopra le schede degli articoli, le tab a pillola
 * verso le pagine quote dei campionati. Al massimo 7, solo campionati con partite nei prossimi 14 giorni
 * (senza coppe europee in pausa compaiono Liga, Bundesliga, Ligue 1; durante uno Slam il tennis passa avanti alla Bundesliga).
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Tab in ordine di priorita': [ testo, title completo, slug del campionato, sport ]. */
function bnc_pron_tabs_list() {
	return array(
		array( 'Quote Serie A', 'Quote Serie A', 'italy-serie-a', 'football' ),
		array( 'Quote Champions', 'Quote Champions League', 'international-clubs-uefa-champions-league', 'football' ),
		array( 'Quote E. League', 'Quote Europa League', 'international-clubs-uefa-europa-league', 'football' ),
		array( 'Quote Serie B', 'Quote Serie B', 'italy-serie-b', 'football' ),
		array( 'Quote P. League', 'Quote Premier League', 'england-premier-league', 'football' ),
		array( 'Quote Liga', 'Quote Liga', 'spain-laliga', 'football' ),
		array( 'Quote Tennis', 'Quote Tennis', 'slam', 'tennis' ),
		array( 'Quote Bundesliga', 'Quote Bundesliga', 'germany-bundesliga', 'football' ),
		array( 'Quote Ligue 1', 'Quote Ligue 1', 'france-ligue-1', 'football' ),
	);
}

function bnc_pron_tabs_html() {
	$html = get_transient( 'bnc_pron_tabs' );
	if ( false !== $html ) {
		return $html;
	}
	global $wpdb;
	$t    = bnc_odds_table();
	$now  = gmdate( 'Y-m-d H:i:s' );
	$to   = gmdate( 'Y-m-d H:i:s', time() + 14 * DAY_IN_SECONDS );
	$html = '';
	$n    = 0;
	foreach ( bnc_pron_tabs_list() as $tab ) {
		if ( $n >= 7 ) {
			break;
		}
		if ( 'slam' === $tab[2] ) {
			$has = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$t} WHERE sport = 'tennis' AND status = 'pending' AND start BETWEEN %s AND %s AND league_slug REGEXP 'australian-open|roland-garros|french-open|wimbledon|us-open' LIMIT 1", $now, $to ) ); // phpcs:ignore WordPress.DB
			$url = home_url( '/' . BNC_EV_ROOT . '/tennis.html' );
		} else {
			$has = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$t} WHERE league_slug = %s AND status = 'pending' AND start BETWEEN %s AND %s LIMIT 1", $tab[2], $now, $to ) ); // phpcs:ignore WordPress.DB
			$url = bnc_ev_league_page( array( 'sport' => $tab[3], 'league_slug' => $tab[2], 'league_name' => $tab[1] ) )[0];
		}
		if ( $has ) {
			$html .= '<li><a href="' . esc_url( $url ) . '" title="' . esc_attr( $tab[1] ) . '">' . esc_html( $tab[0] ) . '</a></li>';
			$n++;
		}
	}
	if ( $html ) {
		$html = '<nav class="bn-qtabs" aria-label="Quote dei campionati"><ul>' . $html . '</ul></nav>'
			. '<style>.bn-qtabs{margin:0 0 20px}.bn-qtabs ul{display:flex;gap:8px;margin:0;padding:0 0 4px;list-style:none;overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch}.bn-qtabs ul::-webkit-scrollbar{display:none}.bn-qtabs li{flex:none;margin:0}.bn-qtabs a{display:block;padding:8px 14px;border:1px solid #036AA9;border-radius:999px;font-size:14px;font-weight:700;line-height:1.2;white-space:nowrap;color:#036AA9;text-decoration:none}.bn-qtabs a:hover{background:#036AA9;color:#fff}</style>';
	}
	set_transient( 'bnc_pron_tabs', $html, HOUR_IN_SECONDS );
	return $html;
}

add_filter( 'render_block_core/query', function ( $html ) {
	static $done = false;
	if ( $done || ! is_category( 'pronostici' ) || is_paged() ) {
		return $html;
	}
	$done = true;
	return bnc_pron_tabs_html() . $html;
} );

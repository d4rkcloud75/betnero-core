<?php
/**
 * Menu "Sport e campionati" (0.9.78, design approvato il 03/12).
 *
 * Desktop (da 1100 px): colonna a sinistra nelle pagine campionato e nelle pagine partita,
 * con gli sport che hanno quote attive, i loro tornei e il numero di partite in programma.
 * Sotto i 1100 px: una riga "Serie A · 10 partite — Cambia" sopra le quote che apre lo stesso elenco.
 *
 * Titolo -> /scommesse-sportive.html, nome dello sport -> sua pagina, freccetta -> apre/chiude
 * i tornei, torneo -> sua pagina (se non esiste, quella dello sport).
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ordine dei tornei di calcio nel menu; gli altri dopo, in ordine alfabetico. */
function bnc_nav_order() {
	return array( 'italy-serie-a', 'italy-serie-b', 'italy-coppa-italia', 'international-clubs-uefa-champions-league', 'international-clubs-uefa-europa-league', 'international-clubs-uefa-conference-league', 'england-premier-league', 'spain-laliga', 'germany-bundesliga', 'france-ligue-1' );
}

/** Sport e tornei attivi, con il numero di partite in programma. Cache di 10 minuti. */
function bnc_nav_data() {
	$data = get_transient( 'bnc_nav_data' );
	if ( is_array( $data ) ) {
		return $data;
	}
	global $wpdb;
	$t    = bnc_odds_table();
	$live = array();
	foreach ( (array) bnc_odds_settings()['leagues'] as $v ) {
		list( , $slug ) = bnc_odds_league_parts( $v );
		$live[ $slug ]  = true;
	}
	// phpcs:ignore WordPress.DB
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT sport, league_slug, MAX(league_name) AS league_name, SUM( status = 'pending' AND start > %s ) AS n FROM {$t} GROUP BY sport, league_slug", gmdate( 'Y-m-d H:i:s' ) ), ARRAY_A );
	$labels = array( 'football' => 'Calcio', 'tennis' => 'Tennis', 'basketball' => 'Basket', 'volleyball' => 'Pallavolo' );
	$icons  = array( 'football' => '⚽', 'tennis' => '🎾', 'basketball' => '🏀', 'volleyball' => '🏐' );
	$data   = array();
	foreach ( (array) $rows as $r ) {
		if ( empty( $live[ $r['league_slug'] ] ) ) {
			continue; // solo i tornei seguiti in Operatori > Quote
		}
		$sp = '' === $r['sport'] ? 'football' : $r['sport'];
		if ( ! isset( $data[ $sp ] ) ) {
			$data[ $sp ] = array(
				'label' => isset( $labels[ $sp ] ) ? $labels[ $sp ] : ucfirst( $sp ),
				'icon'  => isset( $icons[ $sp ] ) ? $icons[ $sp ] : '•',
				'slug'  => bnc_ev_sport_slug( array( 'sport' => $sp ) ),
				'leghe' => array(),
			);
		}
		$ev                                     = array( 'sport' => $sp, 'league_slug' => $r['league_slug'], 'league_name' => $r['league_name'] );
		list( $url )                            = bnc_ev_league_page( $ev );
		$data[ $sp ]['leghe'][ $r['league_slug'] ] = array(
			'nome' => trim( str_replace( 'UEFA ', '', bnc_odds_league_label( $r['league_name'] ) ) ), // "Champions League", non "UEFA Champions League"
			'n'    => (int) $r['n'],
			'url'  => $url,
		);
	}
	$ord = array_flip( bnc_nav_order() );
	foreach ( $data as $sp => $d ) {
		uksort( $data[ $sp ]['leghe'], function ( $a, $b ) use ( $ord, $d ) {
			$ia = isset( $ord[ $a ] ) ? $ord[ $a ] : 999;
			$ib = isset( $ord[ $b ] ) ? $ord[ $b ] : 999;
			return $ia === $ib ? strcmp( $d['leghe'][ $a ]['nome'], $d['leghe'][ $b ]['nome'] ) : $ia - $ib;
		} );
		$page                   = get_page_by_path( BNC_EV_ROOT . '/' . $d['slug'] );
		$data[ $sp ]['url']     = ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
	}
	$sorted = array();
	foreach ( array( 'football', 'tennis', 'basketball', 'volleyball' ) as $sp ) {
		if ( isset( $data[ $sp ] ) ) {
			$sorted[ $sp ] = $data[ $sp ];
		}
	}
	$data = $sorted + $data;
	set_transient( 'bnc_nav_data', $data, 10 * MINUTE_IN_SECONDS );
	return $data;
}

/** L'elenco (uguale su desktop e su mobile). */
function bnc_nav_tree( $cur_sport, $cur_league ) {
	$h = '';
	foreach ( bnc_nav_data() as $sp => $d ) {
		$open = $sp === $cur_sport || ( '' === $cur_sport && 'football' === $sp );
		$h   .= '<details class="bns-sport"' . ( $open ? ' open' : '' ) . '><summary><span class="ic" aria-hidden="true">' . esc_html( $d['icon'] ) . '</span>';
		$h   .= $d['url'] ? '<a href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['label'] ) . '</a>' : '<span>' . esc_html( $d['label'] ) . '</span>';
		$h   .= '<span class="ch" aria-hidden="true"></span></summary><ul>';
		foreach ( $d['leghe'] as $slug => $l ) {
			$on = $slug === $cur_league;
			$h .= '<li><a href="' . esc_url( $l['url'] ) . '" class="' . ( $on ? 'on' : '' ) . ( 0 === $l['n'] ? ' zero' : '' ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( $l['nome'] ) . '<b>' . (int) $l['n'] . '</b></a></li>';
		}
		$h .= '</ul></details>';
	}
	return $h;
}

/** Colonna desktop. */
function bnc_nav_column( $cur_sport, $cur_league ) {
	$tree = bnc_nav_tree( $cur_sport, $cur_league );
	if ( '' === $tree ) {
		return '';
	}
	$root = get_page_by_path( BNC_EV_ROOT );
	$tit  = $root ? '<a href="' . esc_url( get_permalink( $root ) ) . '">Sport e campionati</a>' : 'Sport e campionati';
	return '<nav class="bns-nav" aria-label="Sport e campionati"><p class="bns-tit">' . $tit . '</p>' . $tree . '</nav>';
}

/** Riga mobile con "Cambia". */
function bnc_nav_mobile( $cur_sport, $cur_league ) {
	$tree = bnc_nav_tree( $cur_sport, $cur_league );
	if ( '' === $tree ) {
		return '';
	}
	$data = bnc_nav_data();
	$lab  = 'Sport e campionati';
	$sub  = '';
	if ( $cur_sport && isset( $data[ $cur_sport ]['leghe'][ $cur_league ] ) ) {
		$l   = $data[ $cur_sport ]['leghe'][ $cur_league ];
		$lab = $l['nome'];
		$sub = '<span>· ' . (int) $l['n'] . ' partite</span>';
	}
	return '<details class="bns-mob"><summary><strong>' . esc_html( $lab ) . '</strong>' . $sub . '<i>Cambia</i></summary>' . $tree . '</details>';
}

/** Inserisce menu e riga mobile nel layout a colonne (.bnm-cols / .bnm-main). */
function bnc_nav_inject( $html, $cur_sport, $cur_league ) {
	$col = bnc_nav_column( $cur_sport, $cur_league );
	if ( '' === $col ) {
		return $html;
	}
	$mob  = bnc_nav_mobile( $cur_sport, $cur_league );
	$html = preg_replace( '#<div class="bnm-cols">#', '<div class="bnm-cols has-nav">' . $col, $html, 1 );
	return preg_replace( '#(<div class="bnm-main[^"]*">)#', '$1' . $mob, $html, 1 );
}

/* Cache svuotata quando cambiano i campionati seguiti. */
add_action( 'update_option_bnc_odds', function () {
	delete_transient( 'bnc_nav_data' );
} );

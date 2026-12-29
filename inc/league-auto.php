<?php
/**
 * Pagine automatiche dei campionati senza una pagina WordPress (0.9.80, richiesta di Andrea).
 *
 * /scommesse-sportive/<sport>/<campionato>.html, per esempio /scommesse-sportive/calcio/brazil-serie-a.html:
 * se esiste una pagina con quell'indirizzo vince la pagina; altrimenti, se il campionato e'
 * nella tabella delle quote, si mostra la pagina campionato (blocco Quote campionato) dentro la
 * pagina contenitore "Quote partita", con noindex, follow.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	add_rewrite_tag( '%bn_lg_sport%', '([^/]+)' );
	add_rewrite_tag( '%bn_lg%', '([^/.]+)' );
	add_rewrite_tag( '%bn_lega%', '([^/]+)' );
	add_rewrite_rule( '^' . BNC_EV_ROOT . '/([^/]+)/([^/.]+)\.html$', 'index.php?bn_lg_sport=$matches[1]&bn_lg=$matches[2]', 'top' );
}, 5 );

/** league_slug del fornitore dall'indirizzo, o '' se non e' un nostro campionato. */
function bnc_lg_find( $sport, $league ) {
	global $wpdb;
	$t = bnc_odds_table();
	foreach ( (array) $wpdb->get_results( "SELECT DISTINCT league_slug, league_name, sport FROM {$t}", ARRAY_A ) as $l ) { // phpcs:ignore WordPress.DB
		if ( bnc_ev_sport_slug( $l ) === $sport && bnc_ev_league_slug( $l ) === $league ) {
			return $l['league_slug'];
		}
	}
	return '';
}

add_filter( 'request', function ( $vars ) {
	if ( empty( $vars['bn_lg'] ) ) {
		return $vars;
	}
	$path = BNC_EV_ROOT . '/' . sanitize_title( $vars['bn_lg_sport'] ) . '/' . sanitize_title( $vars['bn_lg'] );
	$page = get_page_by_path( $path );
	$pid  = function_exists( 'bnc_match_page_id' ) ? bnc_match_page_id() : 0;
	$slug = ( $page || ! $pid ) ? '' : bnc_lg_find( sanitize_title( $vars['bn_lg_sport'] ), sanitize_title( $vars['bn_lg'] ) );
	if ( '' === $slug ) {
		return array( 'pagename' => $path ); // pagina vera, oppure 404 di WordPress
	}
	return array( 'page_id' => $pid, 'bn_lega' => $slug );
}, 5 );

/**
 * 0.9.90: nome di un campionato dal nome del fornitore: "Serie A Brasile" per i minori,
 * senza paese per i principali o se il paese e' gia' nel nome ("Coppa Italia", non "Coppa Italia Italia").
 */
function bnc_lg_name( $name, $slug ) {
	$label = bnc_odds_league_label( $name );
	$pos   = strpos( (string) $name, ' - ' );
	if ( false === $pos || in_array( $slug, bnc_odds_principal_slugs(), true ) || ! function_exists( 'bnc_nav_country' ) ) {
		return $label;
	}
	$paese = bnc_nav_country( substr( $name, 0, $pos ) )[0];
	return false !== stripos( $label, $paese ) ? $label : trim( $label . ' ' . $paese );
}

/** Nome del campionato automatico: "Serie A Brasile". */
function bnc_lg_label() {
	static $label = null;
	if ( null === $label ) {
		global $wpdb;
		$slug  = (string) get_query_var( 'bn_lega' );
		$name  = $slug ? (string) $wpdb->get_var( $wpdb->prepare( 'SELECT league_name FROM ' . bnc_odds_table() . ' WHERE league_slug = %s ORDER BY start DESC LIMIT 1', $slug ) ) : ''; // phpcs:ignore WordPress.DB
		$label = '';
		if ( '' !== $name ) {
			$label = bnc_lg_name( $name, $slug );
		}
	}
	return $label;
}

/* Contenuto: il blocco Pagina partita della pagina contenitore mostra il campionato. */
add_filter( 'render_block', function ( $html, $block ) {
	if ( ! get_query_var( 'bn_lega' ) || empty( $block['blockName'] ) ) {
		return $html;
	}
	if ( 'betnero/pagina-partita' === $block['blockName'] ) {
		$h = bnc_league_block( array( 'campionato' => get_query_var( 'bn_lega' ), 'classifica' => 0, 'titolo' => 'Quote ' . bnc_lg_label() ) );
		return preg_replace( '#<div class="bnqc-tt"><h2>(.*?)</h2>#s', '<div class="bnqc-tt"><h1>$1</h1>', $h, 1 ); // la pagina non ha altri H1
	}
	return in_array( $block['blockName'], array( 'core/post-author', 'core/post-author-name', 'core/post-date', 'core/post-terms' ), true ) ? '' : $html;
}, 10, 2 );
add_filter( 'render_block_core/post-content', function ( $html ) {
	return get_query_var( 'bn_lega' ) ? preg_replace( '#<p class="bn-byline">.*?</p>#s', '', $html, 1 ) : $html;
}, 30 );

/* Titolo, SEO e briciole di pane. */
add_filter( 'the_title', function ( $t, $id = 0 ) {
	return ( get_query_var( 'bn_lega' ) && (int) $id === get_queried_object_id() && '' !== bnc_lg_label() ) ? 'Quote ' . bnc_lg_label() : $t;
}, 10, 2 );
add_filter( 'wpseo_title', function ( $t ) {
	return get_query_var( 'bn_lega' ) ? 'Quote ' . bnc_lg_label() . ' | Betnero' : $t;
}, 99 );
add_filter( 'wpseo_metadesc', function ( $d ) {
	return get_query_var( 'bn_lega' ) ? 'Quote ' . bnc_lg_label() . ' a confronto tra i bookmaker ADM: le quote piu alte di ogni partita, aggiornate in automatico.' : $d;
}, 99 );
add_filter( 'wpseo_canonical', function ( $c ) {
	if ( ! get_query_var( 'bn_lega' ) ) {
		return $c;
	}
	$p = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return home_url( $p );
}, 99 );
add_filter( 'wpseo_opengraph_url', function ( $u ) {
	return get_query_var( 'bn_lega' ) ? apply_filters( 'wpseo_canonical', $u ) : $u;
}, 99 );
add_filter( 'wpseo_robots', function ( $r ) {
	if ( ! get_query_var( 'bn_lega' ) ) {
		return $r;
	}
	// 0.9.90: i campionati principali senza pagina (es. Coppa Italia) si indicizzano.
	$p = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return bnc_seo_lega_ok( (string) get_query_var( 'bn_lega' ), str_replace( '.html', '/', $p ) ) ? 'index, follow' : 'noindex, follow';
}, 100 );
add_filter( 'wpseo_breadcrumb_links', function ( $links ) {
	if ( get_query_var( 'bn_lega' ) && $links ) {
		$links[ count( $links ) - 1 ]['text'] = 'Quote ' . bnc_lg_label();
	}
	return $links;
}, 20 );
add_filter( 'redirect_canonical', function ( $url ) {
	return get_query_var( 'bn_lega' ) ? false : $url;
} );

// 0.9.93: vecchi URL della Coppa Italia in 301 sulla pagina automatica (richiesta di Andrea); gira prima del redirect di WordPress al pronostico 2019.
add_action( 'parse_request', function ( $wp ) {
	$old = array( 'scommesse-sportive/coppa-italia.html', 'calcio/coppa-italia.html' );
	if ( in_array( trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ), $old, true ) ) {
		wp_safe_redirect( home_url( '/scommesse-sportive/calcio/coppa-italia.html' ), 301, 'Betnero' );
		exit;
	}
}, 1 );

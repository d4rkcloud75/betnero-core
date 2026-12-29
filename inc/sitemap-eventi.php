<?php
/**
 * Sitemap degli eventi (0.9.56, documento di Andrea del 29/11).
 *
 * eventi-sitemap.xml dentro l'indice di Yoast (sitemap_index.xml): tutte le partite
 * di Serie A presenti nella tabella delle quote, con il loro indirizzo
 * /scommesse-sportive/calcio/serie-a/casa-ospite.html. Si legge dalla tabella a ogni
 * richiesta (con la cache di Yoast), quindi quando una partita viene tolta sparisce
 * da sola anche dalla sitemap. Le partite con un pronostico non ci sono: l'articolo
 * e' gia' nella sitemap degli articoli di Yoast con lo stesso indirizzo.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 0.9.107 (Andrea): indirizzi di eventi-sitemap.xml => ultima modifica. Solo indirizzi in 200, indicizzabili
 * e non bloccati dal robots.txt:
 * 1. pagine automatiche dei campionati principali (le pagine WordPress dei campionati sono gia' in page-sitemap);
 * 2. partite dei campionati principali in Allow nel robots.txt, Serie A compresa (0.9.171, Carmelo:
 *    come gli altri campionati, non piu' tutta la stagione): solo quelle con le quote, dal giorno prima in avanti.
 *    Le pagine del calendario della Serie A restano online, solo fuori dalla sitemap.
 * Fuori le partite annullate e quelle con un pronostico: l'articolo e' gia' nella sitemap degli articoli.
 */
function bnc_sitemap_eventi_urls() {
	global $wpdb;
	$t     = bnc_odds_table();
	$out   = array();
	$rest  = array();
	$mod   = function ( $r ) {
		return (string) ( ! empty( $r['odds_updated'] ) ? $r['odds_updated'] : ( ! empty( $r['updated'] ) ? $r['updated'] : $r['start'] ) );
	};
	// 1. campionati principali senza pagina WordPress (pagina automatica, index, follow)
	foreach ( (array) $wpdb->get_results( "SELECT sport, league_slug, MAX(league_name) AS league_name, MAX(COALESCE(odds_updated, updated)) AS updated, MAX(start) AS start FROM {$t} WHERE status <> 'calendario' GROUP BY sport, league_slug", ARRAY_A ) as $l ) { // phpcs:ignore WordPress.DB
		$path = BNC_EV_ROOT . '/' . bnc_ev_sport_slug( $l ) . '/' . bnc_ev_league_slug( $l );
		if ( ! bnc_seo_lega_ok( $l['league_slug'], home_url( '/' . $path . '/' ) ) ) {
			continue;
		}
		$rest[] = $l['league_slug'];
		if ( ! get_page_by_path( $path ) ) {
			$out[ home_url( '/' . $path . '.html' ) ] = $mod( $l );
		}
	}
	// 2. e 3. partite
	$pron = "SELECT CAST(m1.meta_value AS UNSIGNED) FROM {$wpdb->postmeta} m1 JOIN {$wpdb->postmeta} m2 ON m2.post_id = m1.post_id AND m2.meta_key = '_bn_ev_pagina' AND m2.meta_value = '1' JOIN {$wpdb->posts} p ON p.ID = m1.post_id AND p.post_status = 'publish' WHERE m1.meta_key = '_bn_quote_evento'";
	$cols = 'id, sport, league_slug, league_name, home, away, start, updated, odds_updated';
	$oth  = array();
	if ( $rest ) {
		$in  = implode( ',', array_fill( 0, count( $rest ), '%s' ) );
		$oth = (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$cols} FROM {$t} WHERE league_slug IN ({$in}) AND status NOT IN ('cancelled','calendario') AND start >= %s AND id NOT IN ( {$pron} ) ORDER BY start ASC", array_merge( $rest, array( gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}
	foreach ( $oth as $r ) {
		$u = bnc_ev_url( $r );
		if ( ! isset( $out[ $u ] ) && bnc_sitemap_allowed( $u ) ) {
			$out[ $u ] = $mod( $r );
		}
	}
	return $out;
}

/** 0.9.294 (Andrea): campionato da indicizzare = principale, oppure con la cartella in Allow nel robots.txt. $url: la cartella o una sua partita. */
function bnc_seo_lega_ok( $slug, $url ) {
	return in_array( $slug, bnc_odds_principal_slugs(), true ) || bnc_sitemap_allowed( $url );
}

/** L'indirizzo e' riaperto da un Allow del robots.txt (le partite sono tutte sotto Disallow: /scommesse-sportive/*\/*\/). */
function bnc_sitemap_allowed( $url ) {
	static $allow = null;
	if ( null === $allow ) {
		preg_match_all( '#^Allow:\s*(/' . BNC_EV_ROOT . '/\S+)#m', function_exists( 'bnc_seo_robots_txt' ) ? bnc_seo_robots_txt() : '', $m );
		$allow = array_map( function ( $a ) { return rtrim( $a, '*' ); }, $m[1] ); // 0.9.294: con l'asterisco finale (0.9.216) nessuna partita passava
	}
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( substr_count( ltrim( $path, '/' ), '/' ) < 3 ) {
		return true; // pagine di sport e campionato: fuori dal Disallow
	}
	foreach ( $allow as $a ) {
		if ( 0 === strpos( $path, $a ) ) {
			return true;
		}
	}
	return false;
}

/* La sitemap nell'indice di Yoast. */
add_filter( 'wpseo_sitemap_index', function ( $xml ) {
	$urls = bnc_sitemap_eventi_urls();
	if ( ! $urls ) {
		return $xml;
	}
	$last = max( $urls );
	return $xml . '<sitemap><loc>' . esc_url( home_url( '/eventi-sitemap.xml' ) ) . '</loc><lastmod>' . esc_html( gmdate( 'c', strtotime( $last . ' UTC' ) ) ) . "</lastmod></sitemap>\n";
} );

/* Il contenuto di eventi-sitemap.xml. */
add_action( 'init', function () {
	global $wpseo_sitemaps;
	if ( ! isset( $wpseo_sitemaps ) || ! method_exists( $wpseo_sitemaps, 'register_sitemap' ) ) {
		return; // Yoast non attivo
	}
	$wpseo_sitemaps->register_sitemap( 'eventi', function () {
		global $wpseo_sitemaps;
		$out = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( bnc_sitemap_eventi_urls() as $u => $mod ) {
			$out .= '<url><loc>' . esc_url( $u ) . '</loc><lastmod>' . esc_html( gmdate( 'c', strtotime( $mod . ' UTC' ) ) ) . "</lastmod></url>\n";
		}
		$wpseo_sitemaps->set_sitemap( $out . '</urlset>' );
	} );
}, 20 );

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

/** Partite della sitemap: Serie A, senza pronostico nato da Operatori > Pronostici. */
function bnc_sitemap_eventi_rows() {
	global $wpdb;
	$t = bnc_odds_table();
	// phpcs:ignore WordPress.DB
	return (array) $wpdb->get_results( "SELECT id, sport, league_slug, league_name, home, away, start, odds_updated FROM {$t} WHERE league_slug = 'italy-serie-a' AND status <> 'cancelled' AND id NOT IN ( SELECT CAST(m1.meta_value AS UNSIGNED) FROM {$wpdb->postmeta} m1 JOIN {$wpdb->postmeta} m2 ON m2.post_id = m1.post_id AND m2.meta_key = '_bn_ev_pagina' AND m2.meta_value = '1' JOIN {$wpdb->posts} p ON p.ID = m1.post_id AND p.post_status = 'publish' WHERE m1.meta_key = '_bn_quote_evento' ) ORDER BY start ASC", ARRAY_A );
}

/* La sitemap nell'indice di Yoast. */
add_filter( 'wpseo_sitemap_index', function ( $xml ) {
	$rows = bnc_sitemap_eventi_rows();
	if ( ! $rows ) {
		return $xml;
	}
	$last = '';
	foreach ( $rows as $r ) {
		$last = max( $last, (string) ( $r['odds_updated'] ? $r['odds_updated'] : $r['start'] ) );
	}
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
		foreach ( bnc_sitemap_eventi_rows() as $r ) {
			$mod  = (string) ( $r['odds_updated'] ? $r['odds_updated'] : $r['start'] );
			$out .= '<url><loc>' . esc_url( bnc_ev_url( $r ) ) . '</loc><lastmod>' . esc_html( gmdate( 'c', strtotime( $mod . ' UTC' ) ) ) . "</lastmod></url>\n";
		}
		$wpseo_sitemaps->set_sitemap( $out . '</urlset>' );
	} );
}, 20 );

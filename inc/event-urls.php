<?php
/**
 * Indirizzi delle partite (0.9.38, staging): /scommesse-sportive/<sport>/<torneo>/<casa>-<ospite>-<torneo>.html
 *
 * - Senza articolo collegato l'indirizzo mostra la pagina automatica della partita (la stessa di /quote-partita/).
 * - Con un articolo pubblicato collegato alla partita (riquadro Quote) mostra l'articolo, e il permalink
 *   dell'articolo diventa questo indirizzo: nel blog l'articolo resta in elenco, ma il link porta qui.
 * - I vecchi indirizzi /quote-partita/<id>-.../ rimandano qui (301).
 * Gli slug di sport e tornei sono nostri, in italiano: tabella in bnc_ev_league_slugs().
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BNC_EV_ROOT', 'scommesse-sportive' );

/** Slug di odds-api.io => slug nostro del torneo. Quelli non in tabella: dal nome del torneo. */
function bnc_ev_league_slugs() {
	return (array) apply_filters( 'bnc_ev_league_slugs', array(
		'italy-serie-a'                              => 'serie-a',
		'italy-serie-b'                              => 'serie-b',
		'italy-coppa-italia'                         => 'coppa-italia',
		'italy-super-cup'                            => 'supercoppa-italiana', // 0.9.208: Inter-Lazio
		'england-premier-league'                     => 'premier-league',
		'spain-laliga'                               => 'liga',
		'germany-bundesliga'                         => 'bundesliga',
		'france-ligue-1'                             => 'ligue-1',
		'international-clubs-uefa-champions-league'  => 'champions-league',
		'international-clubs-uefa-europa-league'     => 'europa-league',
		'international-clubs-uefa-conference-league' => 'conference-league',
		'usa-nba'                                    => 'nba', // 0.9.79: basket
		'international-euroleague'                   => 'eurolega',
	) );
}

/** 0.9.55: sport in italiano, come nel robots.txt di Andrea. Quelli non in tabella: lo slug di odds-api.io. */
function bnc_ev_sport_slug( $ev ) {
	$s   = (string) $ev['sport'];
	$map = (array) apply_filters( 'bnc_ev_sport_slugs', array(
		''                  => 'calcio',
		'football'          => 'calcio',
		'soccer'            => 'calcio',
		'basketball'        => 'basket',
		'volleyball'        => 'volley',
		'cycling'           => 'ciclismo',
		'american-football' => 'football-americano',
		'ice-hockey'        => 'hockey-su-ghiaccio',
		'rugby-union'       => 'rugby',
	) );
	return isset( $map[ $s ] ) ? $map[ $s ] : sanitize_title( $s );
}

function bnc_ev_league_slug( $ev ) {
	$map = bnc_ev_league_slugs();
	$ls  = (string) $ev['league_slug'];
	$sp  = isset( $ev['sport'] ) ? (string) $ev['sport'] : '';
	if ( '' !== $sp && 0 === strpos( $ls, $sp . '-' ) ) {
		$ls = substr( $ls, strlen( $sp ) + 1 ); // 0.9.87: la mappa usa lo slug del fornitore, senza lo sport davanti
	}
	// 0.9.79: i campionati fuori tabella tengono il paese nel nome del torneo (es. brazil-serie-a),
	// cosi' due "Serie A" di paesi diversi non hanno lo stesso indirizzo. Nessuna cartella /paese/.
	$nome = sanitize_title( (string) $ev['league_name'] );
	if ( 'italy-supercoppa' === $nome && 'calcio' === bnc_ev_sport_slug( array( 'sport' => $sp ) ) ) {
		return 'supercoppa-italiana'; // 0.9.294: il fornitore ha rinominato "Super Cup" in "Supercoppa" e l'indirizzo si era spostato
	}
	return isset( $map[ $ls ] ) ? $map[ $ls ] : $nome;
}

/* 0.9.294: 301 dagli indirizzi nati con il nome nuovo del fornitore. */
add_action( 'template_redirect', function () {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( preg_match( '#^/' . BNC_EV_ROOT . '/calcio/italy-supercoppa((?:/[a-z0-9-]+)?\.html)$#', $path, $m ) ) {
		wp_safe_redirect( home_url( '/' . BNC_EV_ROOT . '/calcio/supercoppa-italiana' . $m[1] ), 301 );
		exit;
	}
}, 0 );

/** 0.9.53: solo le squadre, il torneo e' gia' nella cartella (regola di Andrea): /calcio/serie-a/napoli-lecce.html */
function bnc_ev_slug( $ev ) {
	return sanitize_title( bnc_odds_team( $ev['home'] ) . '-' . bnc_odds_team( $ev['away'] ) );
}

/** 0.9.53: l'articolo ha l'indirizzo della partita solo se e' nato da Operatori > Pronostici; i pronostici di prima tengono il loro. */
function bnc_ev_post_on_event( $post_id ) {
	return '1' === (string) get_post_meta( $post_id, '_bn_ev_pagina', true );
}

/**
 * 0.9.53: regola unica per title, description e frase chiave delle partite, senza la parola "pronostico".
 * Vale per le pagine evento e come testo di partenza dei pronostici (che si puo' sovrascrivere).
 */
function bnc_ev_seo( $vals ) {
	$casa   = isset( $vals['bn_casa'] ) ? (string) $vals['bn_casa'] : '';
	$ospite = isset( $vals['bn_ospite'] ) ? (string) $vals['bn_ospite'] : '';
	$torneo = isset( $vals['bn_torneo'] ) ? (string) $vals['bn_torneo'] : '';
	$data   = isset( $vals['bn_data'] ) ? (string) $vals['bn_data'] : '';
	$title  = 'Quote e Bonus Scommesse ' . $casa . '-' . $ospite . ( '' !== $torneo ? ' | ' . $torneo : '' );
	$desc   = 'Confronta le migliori quote di ' . $casa . ' - ' . $ospite . ( '' !== $torneo ? ', ' . $torneo : '' ) . ( '' !== $data ? ' del ' . $data : '' ) . ': statistiche, precedenti e bonus scommesse dei bookmaker ADM su Betnero.';
	return array(
		'_yoast_wpseo_title'    => $title,
		'_yoast_wpseo_metadesc' => $desc,
		'_yoast_wpseo_focuskw'  => 'quote ' . $casa . ' ' . $ospite,
	);
}

/** 0.9.52: pagina del torneo (es. /scommesse-sportive/calcio/serie-a.html), altrimenti dello sport, altrimenti la radice. */
function bnc_ev_league_page( $ev ) {
	$page = get_page_by_path( BNC_EV_ROOT . '/' . bnc_ev_sport_slug( $ev ) . '/' . bnc_ev_league_slug( $ev ) );
	if ( $page && 'publish' === $page->post_status ) {
		return array( get_permalink( $page ), $page->post_title );
	}
	// 0.9.80: campionato senza pagina: la pagina automatica di inc/league-auto.php
	if ( ! empty( $ev['league_slug'] ) && ! empty( $ev['league_name'] ) ) {
		$nome = function_exists( 'bnc_lg_name' ) ? bnc_lg_name( $ev['league_name'], $ev['league_slug'] ) : bnc_odds_league_label( $ev['league_name'] );
		return array( home_url( '/' . BNC_EV_ROOT . '/' . bnc_ev_sport_slug( $ev ) . '/' . bnc_ev_league_slug( $ev ) . '.html' ), 'Quote ' . $nome );
	}
	foreach ( array( BNC_EV_ROOT . '/' . bnc_ev_sport_slug( $ev ), BNC_EV_ROOT ) as $path ) {
		$page = get_page_by_path( $path );
		if ( $page && 'publish' === $page->post_status ) {
			return array( get_permalink( $page ), $page->post_title );
		}
	}
	return array( home_url( '/' ), 'Betnero' );
}

function bnc_ev_url( $ev ) {
	return home_url( '/' . BNC_EV_ROOT . '/' . bnc_ev_sport_slug( $ev ) . '/' . bnc_ev_league_slug( $ev ) . '/' . bnc_ev_slug( $ev ) . '.html' );
}

/** Partita dall'indirizzo: la prossima in programma con quelle squadre, altrimenti la piu' recente. */
function bnc_ev_find( $sport, $league, $slug ) {
	global $wpdb;
	$t       = bnc_odds_table();
	$leagues = $wpdb->get_results( "SELECT DISTINCT league_slug, league_name, sport FROM {$t}", ARRAY_A ); // phpcs:ignore WordPress.DB
	$want    = array();
	foreach ( (array) $leagues as $l ) {
		if ( bnc_ev_sport_slug( $l ) === $sport && bnc_ev_league_slug( $l ) === $league ) {
			$want[] = $l['league_slug'];
		}
	}
	if ( ! $want ) {
		return false; // 0.9.52: non e' un nostro torneo (per esempio una pagina o un vecchio indirizzo del sito)
	}
	$in   = implode( ',', array_fill( 0, count( $want ), '%s' ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, sport, league_slug, league_name, home, away, start FROM {$t} WHERE league_slug IN ({$in}) ORDER BY start ASC, status = 'calendario' ASC", $want ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$now  = gmdate( 'Y-m-d H:i:s', time() - 3 * HOUR_IN_SECONDS );
	$best = null;
	foreach ( (array) $rows as $r ) {
		if ( bnc_ev_slug( $r ) !== $slug ) {
			continue;
		}
		if ( $r['start'] >= $now ) {
			return (int) $r['id']; // la prima in programma
		}
		$best = (int) $r['id']; // l'ultima gia' giocata, se non ce n'e' una in programma
	}
	return $best;
}

add_action( 'init', function () {
	add_rewrite_tag( '%bn_ev_sport%', '([^/]+)' );
	add_rewrite_tag( '%bn_ev_league%', '([^/]+)' );
	add_rewrite_tag( '%bn_ev_slug%', '([^/.]+)' );
	add_rewrite_rule( '^' . BNC_EV_ROOT . '/([^/]+)/([^/]+)/([^/.]+)\.html$', 'index.php?bn_ev_sport=$matches[1]&bn_ev_league=$matches[2]&bn_ev_slug=$matches[3]', 'top' );
}, 5 );

/* Prima del filtro della pagina partita (priorita' 10): articolo collegato o pagina automatica. */
add_filter( 'request', function ( $vars ) {
	if ( empty( $vars['bn_ev_slug'] ) ) {
		return $vars;
	}
	$id = bnc_ev_find( sanitize_title( $vars['bn_ev_sport'] ), sanitize_title( $vars['bn_ev_league'] ), sanitize_title( $vars['bn_ev_slug'] ) );
	if ( false === $id ) { // 0.9.52: indirizzo non nostro, lo gestisce WordPress (pagina, redirect o 404)
		return array( 'pagename' => BNC_EV_ROOT . '/' . $vars['bn_ev_sport'] . '/' . $vars['bn_ev_league'] . '/' . $vars['bn_ev_slug'] );
	}
	if ( ! $id ) {
		return array( 'bn_partita' => -1 ); // nessuna partita: la pagina partita risponde 410
	}
	$pid = bnc_match_post( $id );
	if ( $pid ) {
		return array( 'p' => $pid, 'bn_ev_post' => 1 );
	}
	return array( 'bn_partita' => $id );
}, 5 );

add_filter( 'redirect_canonical', function ( $url ) {
	return get_query_var( 'bn_ev_post' ) ? false : $url;
} );

/* Permalink dell'articolo collegato a una partita = indirizzo della partita. */
add_filter( 'post_link', function ( $url, $post ) {
	if ( 'post' !== $post->post_type ) {
		return $url;
	}
	if ( ! bnc_ev_post_on_event( $post->ID ) ) {
		return $url; // 0.9.53: pronostici di prima: indirizzo invariato, niente 301
	}
	$ev_id = (int) get_post_meta( $post->ID, '_bn_quote_evento', true );
	$ev    = $ev_id ? bnc_odds_event( $ev_id ) : null;
	return $ev ? bnc_ev_url( $ev ) : $url;
}, 10, 2 );

/* Vecchi indirizzi /quote-partita/<id>-.../: 301 al nuovo indirizzo della partita. */
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'bn_partita' ) ) {
		return;
	}
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 0 !== strpos( ltrim( $path, '/' ), BNC_MATCH_SLUG . '/' ) ) {
		return;
	}
	$ev = bnc_match_current();
	if ( $ev ) {
		wp_safe_redirect( bnc_ev_url( $ev ), 301 );
		exit;
	}
}, 0 );

/* 0.9.39: il vecchio indirizzo di un articolo collegato a una partita (/blog/...html) rimanda al nuovo (301). */
add_action( 'template_redirect', function () {
	if ( get_query_var( 'bn_ev_post' ) || ! is_singular( 'post' ) ) {
		return;
	}
	$pid   = get_queried_object_id();
	$ev_id = (int) get_post_meta( $pid, '_bn_quote_evento', true );
	if ( ! $ev_id || ! bnc_ev_post_on_event( $pid ) || ! bnc_odds_event( $ev_id ) ) {
		return;
	}
	wp_safe_redirect( get_permalink( $pid ), 301 );
	exit;
}, 0 );

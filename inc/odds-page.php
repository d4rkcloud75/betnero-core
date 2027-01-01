<?php
/**
 * Design "Quote" versione 3 (0.9.5): pagina partita e blocchi della pagina Quote.
 *
 * - Pagina partita: /quote-partita/<id>-<squadre>/ mostra la pagina WordPress con slug
 *   "quote-partita", dove va messo il blocco "Pagina partita" (piu' colonna laterale a piacere).
 *   Testata con quote migliori 1X2 e probabilita', filtri per gruppo, un blocco per mercato
 *   con i bookmaker in colonna e la quota migliore in verde. I mercati offerti da tutti i
 *   bookmaker stanno in alto; quelli offerti solo da alcuni in "Altri mercati".
 * - Blocchi: Bonus laterale (TOP N), Partite in evidenza, Ultimi pronostici.
 * - Tabella partite: pulsante "Quote e pronostico" (se c'e' l'articolo) o "Quote" (pagina partita).
 *
 * Legge solo la copia locale delle quote: nessuna richiesta in piu' a odds-api.io.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BNC_MATCH_SLUG', 'quote-partita' );

/* ---------- Mercati della pagina partita ---------- */

/** Nome API => titolo e gruppo. L'ordine e' quello della pagina. */
function bnc_match_markets() {
	return array(
		'ML'                  => array( 'Esito finale 1X2', 'principali' ),
		'Double Chance'       => array( 'Doppia chance', 'principali' ),
		'Draw No Bet'         => array( 'Rimborso in caso di pareggio', 'principali' ),
		'Totals'              => array( 'Under/Over gol', 'gol' ),
		'Both Teams To Score' => array( 'Goal/No Goal', 'gol' ),
		'Number of Goals In Match' => array( 'Multigol', 'gol' ), // 0.9.236
		'Home Team Number of Goals' => array( 'Multigol casa', 'gol' ), // 0.9.241
		'Away Team Number of Goals' => array( 'Multigol ospite', 'gol' ),
		'Team Total Home'     => array( 'Gol casa', 'gol' ), // 0.9.234: solo calcio, vedi bnc_match_tables()
		'Team Total Away'     => array( 'Gol ospite', 'gol' ),
		'Correct Score'       => array( 'Risultato esatto', 'gol' ),
		'ML HT'               => array( 'Primo tempo: esito 1X2', 'primotempo' ),
		'Totals HT'           => array( 'Primo tempo: Under/Over', 'primotempo' ),
		'Half Time / Full Time' => array( 'Parziale/finale', 'primotempo' ),
		'Spread'              => array( 'Handicap asiatico', 'handicap' ),
		'European Handicap'   => array( 'Handicap', 'handicap' ),
		'Corners'             => array( 'Calci d\'angolo', 'speciali' ),
		'Corners Totals'      => array( 'Calci d\'angolo: Under/Over', 'speciali' ),
		'Bookings Totals'     => array( 'Cartellini: Under/Over', 'speciali' ),
	);
}

/** 0.9.245: gli esiti di questo mercato possono entrare in un Bet Builder? Gli stessi che bcCode() in schedina.js sa leggere. */
function bnc_match_bb( $name ) {
	return ! in_array( $name, array( 'Draw No Bet', 'Spread', 'European Handicap', 'Corners', 'Corners Totals', 'Bookings Totals' ), true );
}

/** 0.9.77: unita' dei punteggi per sport, per le etichette ("gol", "punti", "game"). */
function bnc_match_unit() {
	$sp = isset( $GLOBALS['bnc_cur_sport'] ) ? (string) $GLOBALS['bnc_cur_sport'] : '';
	$u  = array( 'basketball' => 'punti', 'volleyball' => 'punti', 'tennis' => 'game' );
	return isset( $u[ $sp ] ) ? $u[ $sp ] : 'gol';
}

function bnc_match_groups() {
	return array(
		'tutti'      => 'Tutti i mercati',
		'principali' => 'Principali',
		'gol'        => ucfirst( bnc_match_unit() ), // 0.9.77: Punti, Game o Gol
		'primotempo' => 'Primo tempo',
		'handicap'   => 'Handicap',
		'speciali'   => 'Speciali',
	);
}

/** Etichetta di un esito. */
function bnc_match_out_label( $key, $home, $away ) {
	$k   = strtolower( (string) $key );
	$map = array(
		'home'    => '1 · ' . $home,
		'draw'    => 'X · Pareggio',
		'away'    => '2 · ' . $away,
		'over'    => 'Over',
		'under'   => 'Under',
		'exactly' => 'Esatto',
		'yes'     => 'Goal',
		'no'      => 'No Goal',
		'none'    => 'Nessuno',
		'neither' => 'Nessuno',
	);
	if ( isset( $map[ $k ] ) ) {
		return $map[ $k ];
	}
	if ( preg_match( '/^\d+\s*[-:]\s*\d+$|^\d\+$|^[1X2]\/[1X2]$/', (string) $key ) ) {
		return (string) $key; // 0.9.207: risultato esatto "1-2" (e fasce del multigol, parziale/finale "1/2"), non la doppia chance "12" (Andrea)
	}
	$dc = bnc_odds_dc_key( $key );
	return '' !== $dc ? $dc : (string) $key;
}

/** 0.9.236: fascia del multigol da odds-api.io: "1 or 2 goals" = "1-2", "2-4 goals" = "2-4", "Over 6 goals" = "7+", "Under 2 goals" = "0-1". Vuoto se non e' una fascia. */
function bnc_match_multigol( $label ) {
	if ( preg_match( '/^(\d)\s*(?:-|or)\s*(\d) goals?$/i', trim( $label ), $m ) ) {
		return $m[1] . '-' . $m[2];
	}
	if ( preg_match( '/^under ([1-9]) goals?$/i', trim( $label ), $m ) ) {
		return '0-' . ( $m[1] - 1 );
	}
	return preg_match( '/^over (\d) goals?$/i', trim( $label ), $m ) && $m[1] < 9 ? ( $m[1] + 1 ) . '+' : '';
}

/** 0.9.237: esito del parziale/finale da odds-api.io: "Home / Draw" = "1/X". */
function bnc_match_parziale( $label ) {
	return str_replace( array( 'home', 'draw', 'away', ' ' ), array( '1', 'X', '2', '' ), strtolower( $label ) );
}

/** Linea (hdp) leggibile: 2.5 diventa "2,5", -1 diventa "-1". */
function bnc_match_line( $hdp, $signed = false ) {
	$v = (float) $hdp;
	return ( $signed && $v > 0 ? '+' : '' ) . str_replace( '.', ',', rtrim( rtrim( number_format( $v, 2, '.', '' ), '0' ), '.' ) );
}

/**
 * Tabelle di tutti i mercati di una partita.
 * Restituisce [ nome API => [ 'books' => [nomi], 'lines' => [ linea => [ esito => [ book => quota ] ] ] ] ].
 */
function bnc_match_tables( $ev, $books ) {
	$out   = array();
	$known = bnc_match_markets();
	foreach ( $books as $bname => $op ) {
		$list = isset( $ev['odds'][ $bname ] ) ? (array) $ev['odds'][ $bname ] : array();
		foreach ( $list as $m ) {
			$name = isset( $m['name'] ) ? (string) $m['name'] : '';
			$kn   = '';
			foreach ( array_keys( $known ) as $k ) {
				if ( 0 === strcasecmp( $k, $name ) ) {
					$kn = $k;
				}
			}
			if ( '' === $kn || empty( $m['odds'] ) || ( ( 0 === strpos( $kn, 'Team Total' ) || false !== strpos( $kn, 'Number of Goals' ) ) && 'gol' !== bnc_match_unit() ) ) {
				continue;
			}
			foreach ( (array) $m['odds'] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$line = isset( $row['hdp'] ) ? (string) (float) $row['hdp'] : '';
				if ( isset( $row['label'], $row['odds'] ) && is_scalar( $row['odds'] ) ) { // 0.9.190: righe "labelled" (Risultato esatto: label "2-1", odds 8.5)
					$lb = (string) $row['label'];
					if ( false !== strpos( $kn, 'Number of Goals' ) ) {
						$lb = bnc_match_multigol( $lb );
					} elseif ( 'Half Time / Full Time' === $kn ) { // 0.9.237: "Home / Draw" = "1/X"; prima diventava la doppia chance "1X", uguale per due esiti diversi
						$lb = bnc_match_parziale( $lb );
					}
					if ( (float) $row['odds'] > 1 && '' !== $lb ) {
						$out[ $kn ]['lines'][ $line ][ $lb ][ $bname ] = (float) $row['odds'];
					}
					continue;
				}
				foreach ( $row as $ok => $ov ) {
					if ( in_array( strtolower( (string) $ok ), array( 'hdp', 'updatedat', 'max', 'label' ), true ) || ! is_scalar( $ov ) || (float) $ov <= 1 ) {
						continue;
					}
					$out[ $kn ]['lines'][ $line ][ (string) $ok ][ $bname ] = (float) $ov;
				}
			}
			if ( isset( $out[ $kn ] ) ) {
				$out[ $kn ]['books'][ $bname ] = true;
			}
		}
	}
	foreach ( array( 'Number of Goals In Match', 'Home Team Number of Goals', 'Away Team Number of Goals' ) as $k ) {
		if ( isset( $out[ $k ]['lines'][''] ) ) {
			ksort( $out[ $k ]['lines'][''], SORT_STRING ); // 1-2, 1-3... 7+
		}
	}
	$sorted = array();
	foreach ( array_keys( $known ) as $k ) {
		if ( isset( $out[ $k ] ) ) {
			uksort( $out[ $k ]['lines'], function ( $a, $b ) {
				return (float) $a <=> (float) $b;
			} );
			$sorted[ $k ] = $out[ $k ];
		}
	}
	return $sorted;
}

/** Linea mostrata per prima: 2,5 per i gol, altrimenti la piu' equilibrata. */
function bnc_match_main_line( $lines, $name ) {
	$keys = array_keys( $lines );
	if ( 1 === count( $keys ) ) {
		return (string) $keys[0];
	}
	$prefs = array( '2.5', '1.5', '9.5', '4.5', '0', '-0.5', '0.5' );
	if ( 0 === strpos( $name, 'Team Total' ) ) {
		array_unshift( $prefs, '1.5' ); // gol di una sola squadra: la linea piu' comune e' 1,5
	}
	foreach ( $prefs as $pref ) {
		if ( isset( $lines[ $pref ] ) && ( false !== stripos( $name, 'total' ) || in_array( $pref, array( '0', '-0.5', '0.5' ), true ) ) ) {
			return $pref;
		}
	}
	$best = (string) $keys[0];
	$gap  = INF;
	foreach ( $lines as $l => $outs ) {
		$v = array_values( $outs );
		if ( count( $v ) >= 2 ) {
			$a = $v[0] ? max( $v[0] ) : 0;
			$b = $v[1] ? max( $v[1] ) : 0;
			if ( $a && $b && abs( $a - $b ) < $gap ) {
				$gap  = abs( $a - $b );
				$best = (string) $l;
			}
		}
	}
	return $best;
}

/* ---------- Indirizzi ---------- */

function bnc_match_url( $ev ) {
	if ( function_exists( 'bnc_ev_url' ) ) {
		return bnc_ev_url( $ev ); // 0.9.38: /scommesse-sportive/<sport>/<torneo>/<casa>-<ospite>-<torneo>.html
	}
	$slug = sanitize_title( bnc_odds_team( $ev['home'] ) . '-' . bnc_odds_team( $ev['away'] ) );
	return home_url( '/' . BNC_MATCH_SLUG . '/' . (int) $ev['id'] . '-' . $slug . '/' );
}

/** Articolo pubblicato collegato a una partita (0 se non c'e'). */
function bnc_match_post( $event_id ) {
	static $cache = array();
	$event_id = (int) $event_id;
	if ( ! isset( $cache[ $event_id ] ) ) {
		$ids                = get_posts( array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_bn_quote_evento', 'value' => (string) $event_id ),
				array( 'key' => '_bn_ev_pagina', 'value' => '1' ), // 0.9.53: solo i pronostici nati da Operatori > Pronostici
			),
		) );
		$cache[ $event_id ] = $ids ? (int) $ids[0] : 0;
	}
	return $cache[ $event_id ];
}

add_action( 'init', function () {
	add_rewrite_tag( '%bn_partita%', '([0-9]+)' );
	add_rewrite_rule( '^' . BNC_MATCH_SLUG . '/([0-9]+)(?:-[^/]*)?/?$', 'index.php?pagename=' . BNC_MATCH_SLUG . '&bn_partita=$matches[1]', 'top' );
	if ( get_option( 'bnc_match_rw' ) !== BETNERO_CORE_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'bnc_match_rw', BETNERO_CORE_VERSION, false );
	}
} );

/**
 * 0.9.6: la regola punta alla pagina con slug "quote-partita" ovunque si trovi
 * (i permalink delle pagine possono essere /blog/quote-partita.html), e niente
 * redirect canonico verso l'indirizzo della pagina vuota.
 */
add_filter( 'request', function ( $vars ) {
	if ( empty( $vars['bn_partita'] ) ) {
		return $vars;
	}
	$ids = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'name' => BNC_MATCH_SLUG, 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $ids ) {
		return array( 'page_id' => (int) $ids[0], 'bn_partita' => (int) $vars['bn_partita'] );
	}
	return $vars;
} );
add_filter( 'redirect_canonical', function ( $url ) {
	return get_query_var( 'bn_partita' ) ? false : $url;
} );

/* 0.9.73: la pagina contenitore "Quote partita" aperta da sola (senza partita) non ha contenuto:
   va alle scommesse sportive, e resta fuori dalla sitemap. */
function bnc_match_page_id() {
	$ids = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'name' => BNC_MATCH_SLUG, 'numberposts' => 1, 'fields' => 'ids' ) );
	return $ids ? (int) $ids[0] : 0;
}
add_action( 'template_redirect', function () {
	if ( get_query_var( 'bn_partita' ) || get_query_var( 'bn_lega' ) || ! is_page() || get_queried_object_id() !== bnc_match_page_id() ) {
		return;
	}
	$dest = get_page_by_path( 'scommesse-sportive' );
	wp_safe_redirect( $dest ? get_permalink( $dest ) : home_url( '/' ), 301 );
	exit;
}, 5 );
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	$id = bnc_match_page_id();
	if ( $id ) {
		$ids[] = $id;
	}
	return $ids;
} );

/** Partita della richiesta corrente (pagina partita). */
function bnc_match_current() {
	static $ev = false;
	if ( false === $ev ) {
		$id = (int) get_query_var( 'bn_partita' );
		if ( ! $id && isset( $_GET['partita'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$id = absint( $_GET['partita'] ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		$ev = $id ? bnc_odds_event( $id ) : null;
	}
	return $ev;
}

/* Titolo della pagina: "Quote Venezia-Bologna" */
function bnc_match_title() {
	$ev = bnc_match_current();
	return $ev ? 'Quote ' . bnc_odds_team( $ev['home'] ) . '-' . bnc_odds_team( $ev['away'] ) : '';
}
/* 0.9.53: title e description della pagina evento dalla regola unica (bnc_ev_seo), senza "pronostico". */
function bnc_match_seo( $key ) {
	$ev = bnc_match_current();
	if ( ! $ev || ! function_exists( 'bnc_ev_seo' ) || ! function_exists( 'bnc_yoast_event_values' ) ) {
		return '';
	}
	$head = bnc_ms_head( $ev ); // 0.9.182: secondo lo stato della partita (inc/match-state.php)
	return '_yoast_wpseo_title' === $key ? $head[0] : $head[2];
}
add_filter( 'pre_get_document_title', function ( $t ) {
	$m = bnc_match_seo( '_yoast_wpseo_title' );
	return '' !== $m ? $m : $t;
}, 20 );
add_filter( 'wpseo_title', function ( $t ) {
	$m = bnc_match_seo( '_yoast_wpseo_title' );
	return '' !== $m ? $m : $t;
} );
add_filter( 'wpseo_metadesc', function ( $d ) {
	$m = bnc_match_seo( '_yoast_wpseo_metadesc' );
	return '' !== $m ? $m : $d;
} );
add_filter( 'wpseo_canonical', function ( $c ) {
	$ev = bnc_match_current();
	return $ev ? bnc_match_url( $ev ) : $c;
} );
/* 0.9.32: og:url della pagina partita, invece della pagina contenitore /quote-partita.html. */
add_filter( 'wpseo_opengraph_url', function ( $url ) {
	$ev = bnc_match_current();
	return $ev ? bnc_match_url( $ev ) : $url;
} );
/* 0.9.54: le pagine partita si indicizzano (documento di Andrea del 29/11): tolto il noindex della 0.9.31.
   Le partite cancellate rispondono 410 con X-Robots-Tag noindex (template_redirect sotto). */
add_filter( 'wpseo_robots', function ( $robots ) {
	$ev = get_query_var( 'bn_partita' ) ? bnc_match_current() : false;
	if ( ! $ev ) {
		return $robots;
	}
	// 0.9.79 (Andrea): si indicizzano solo le partite dei campionati principali; le altre noindex, follow. 0.9.294: e quelli in Allow nel robots.txt.
	return bnc_seo_lega_ok( $ev['league_slug'], bnc_ev_url( $ev ) ) ? 'index, follow' : 'noindex, follow';
}, 99 );
/* Il titolo e' nella testata del blocco: niente titolo della pagina dal tema (un solo H1). */
add_filter( 'render_block', function ( $html, $block ) {
	// 0.9.7: anche autore e data della pagina (vengono dal modello del tema) non servono.
	if ( ! get_query_var( 'bn_partita' ) || ! bnc_match_current() || empty( $block['blockName'] ) ) {
		return $html;
	}
	return in_array( $block['blockName'], array( 'core/post-title', 'core/post-author', 'core/post-author-name', 'core/post-date', 'core/post-terms' ), true ) ? '' : $html;
}, 10, 2 );
/* 0.9.8: il tema mette autore e data dopo il primo H1 del contenuto, cioe' dentro la testata della partita: qui non servono. */
add_filter( 'render_block_core/post-content', function ( $html ) {
	return ( get_query_var( 'bn_partita' ) && bnc_match_current() ) ? preg_replace( '#<p class="bn-byline">.*?</p>#s', '', $html, 1 ) : $html;
}, 30 );
/* 0.9.7: briciole di pane di Yoast con il nome della partita invece di "Quote partita". */
add_filter( 'wpseo_breadcrumb_links', function ( $links ) {
	$t = bnc_match_title();
	if ( '' !== $t && $links ) {
		$links[ count( $links ) - 1 ]['text'] = $t;
		// 0.9.165 (Andrea, file Miglioramenti): il percorso passa da sport e campionato, es. Home » Scommesse » Scommesse Calcio » Serie A » Quote Parma-Atalanta.
		$ev = bnc_match_current();
		if ( $ev && count( $links ) <= 2 ) {
			$mid  = array();
			$base = BNC_EV_ROOT;
			foreach ( array( $base, $base . '/' . bnc_ev_sport_slug( $ev ), $base . '/' . bnc_ev_sport_slug( $ev ) . '/' . bnc_ev_league_slug( $ev ) ) as $i => $path ) {
				$pg = get_page_by_path( $path );
				if ( $pg && 'publish' === $pg->post_status ) {
					$mid[] = array( 'url' => get_permalink( $pg ), 'text' => $pg->post_title, 'id' => $pg->ID );
				} elseif ( 2 === $i && ! empty( $ev['league_slug'] ) ) {
					$lp    = bnc_ev_league_page( $ev ); // campionato senza pagina: la pagina automatica
					$mid[] = array( 'url' => $lp[0], 'text' => $lp[1] );
				}
			}
			array_splice( $links, count( $links ) - 1, 0, $mid );
		}
	}
	return $links;
}, 5 ); // prima del tema, che accorcia le voci con 'id'
/*
 * 0.9.31: partita inesistente o cancellata: 410 (Gone) invece del 404, come i
 * pronostici vecchi di inc/seo-crawl.php.
 * 0.9.34: la partita iniziata o finita resta online, con le quote fino al calcio
 * d'inizio segnate come non piu' attive: il 410 non dipende piu' dall'orario.
 * La pagina non va in cache (LiteSpeed): nocache_headers() piu' DONOTCACHEPAGE.
 */
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'bn_partita' ) ) {
		return;
	}
	if ( bnc_match_current() ) {
		return; // la partita esiste: la pagina resta online anche a partita finita
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	global $wp_query;
	$wp_query->set_404();
	status_header( 410 );
	nocache_headers();
	header( 'X-Robots-Tag: noindex' );
} );

/* ---------- Blocco Pagina partita ---------- */

add_action( 'init', function () {
	wp_register_script( 'betnero-partita', BETNERO_CORE_URL . 'assets/js/partita.js', array(), BETNERO_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$common = array(
		'editor_script' => 'betnero-blocks-editor',
		'style'         => 'betnero-quote',
		'category'      => 'betnero',
		'supports'      => array( 'html' => false, 'align' => array( 'wide' ) ),
	);
	register_block_type( 'betnero/pagina-partita', $common + array(
		'title'           => 'Pagina partita',
		'attributes'      => array( 'className' => array( 'type' => 'string' ) ),
		'render_callback' => 'bnc_match_block',
	) );
	register_block_type( 'betnero/bonus-laterale', $common + array(
		'title'           => 'Migliori bonus (colonna laterale)',
		'attributes'      => array(
			'tipo'      => array( 'type' => 'string', 'default' => 'scommesse' ),
			'limite'    => array( 'type' => 'number', 'default' => 10 ),
			'titolo'    => array( 'type' => 'string', 'default' => '' ),
			'className' => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_side_bonus_render',
	) );
	register_block_type( 'betnero/partite-evidenza', $common + array(
		'title'           => 'Partite in evidenza',
		'attributes'      => array(
			'limite'    => array( 'type' => 'number', 'default' => 3 ),
			'className' => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_featured_render',
	) );
	register_block_type( 'betnero/ultimi-pronostici', $common + array(
		'title'           => 'Ultimi pronostici',
		'attributes'      => array(
			'categoria' => array( 'type' => 'string', 'default' => 'pronostici' ),
			'limite'    => array( 'type' => 'number', 'default' => 5 ),
			'className' => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_latest_tips_render',
	) );
}, 22 );

function bnc_match_block() {
	$ev = bnc_match_current();
	if ( ! $ev && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		// Anteprima nell'editor: la prossima partita con quote.
		global $wpdb;
		$t  = bnc_odds_table();
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE status = 'pending' AND start > %s AND odds_updated IS NOT NULL ORDER BY start ASC LIMIT 1", gmdate( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB
		$ev = $id ? bnc_odds_event( $id ) : null;
		if ( ! $ev ) {
			return '<p class="bnq-empty">Nessuna partita con quote nella copia locale.</p>';
		}
	}
	if ( ! $ev ) {
		return '';
	}
	wp_enqueue_script( 'betnero-partita' );
	wp_enqueue_style( 'betnero-tables' );
	// 0.9.9: pagina completa come nel design: toplist a scorrimento in alto (solo mobile),
	// contenuto e colonna laterale (bonus, partite in evidenza, ultimi pronostici).
	$ops  = array_slice( bnc_operators( 'scommesse' ), 0, 10 );
	$h    = '<div class="bnm-page">';
	$h   .= $ops ? '<div class="bnm-only-mobile">' . bnc_bonus_slider( $ops, 'I migliori bookmaker', '' ) . '</div>' : '';
	$feat = bnc_featured_render( array( 'limite' => 3, 'sport' => (string) $ev['sport'], 'lega' => (string) $ev['league_slug'], 'escludi' => (int) $ev['id'] ) );
	$main = bnc_match_render( $ev );
	// Su mobile "Partite in evidenza" subito dopo le quote, prima dei bonus a confronto.
	$main = '' !== $feat ? preg_replace( '#<section class="bnb-slider" id="confronto"#', '<div class="bnm-only-mobile">' . $feat . '</div>$0', $main, 1 ) : $main;
	$h   .= '<div class="bnm-cols"><div class="bnm-main">' . $main . '</div>';
	$h   .= '<aside class="bnm-aside" aria-label="Colonna laterale"><div class="bnm-only-desktop">' . bnc_side_bonus_render( array( 'limite' => 10 ) ) . $feat . '</div>' . bnc_latest_tips_render( array() ) . '</aside></div></div>';
	// 0.9.78: menu "Sport e campionati"
	return function_exists( 'bnc_nav_inject' ) ? bnc_nav_inject( $h, '' === (string) $ev['sport'] ? 'football' : (string) $ev['sport'], (string) $ev['league_slug'] ) : $h;
}

function bnc_match_render( $ev, $per_articolo = false ) {
	$GLOBALS['bnc_cur_sport'] = isset( $ev['sport'] ) ? (string) $ev['sport'] : ''; // 0.9.77
	$books     = bnc_odds_shown_books();
	$home      = bnc_odds_team( $ev['home'] );
	$away      = bnc_odds_team( $ev['away'] );
	$ts        = strtotime( $ev['start'] . ' UTC' );
	$cancelled = 'cancelled' === $ev['status']; // 0.9.35: annullata o rinviata
	$started   = ( 'pending' !== $ev['status'] && 'calendario' !== $ev['status'] ) || $ts <= time(); // 0.9.107: calendario = in programma, quote non ancora uscite
	$stale     = bnc_odds_stale( $ev );
	$tables    = 2 === $stale ? array() : bnc_match_tables( $ev, $books );
	$with    = array();
	foreach ( $tables as $tb ) {
		$with += $tb['books'];
	}
	$n_books = count( $with );
	$known   = bnc_match_markets();
	$ini     = function ( $n ) {
		return function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $n, 0, 3 ) ) : strtoupper( substr( $n, 0, 3 ) );
	};
	$upd     = $ev['odds_updated'] ? wp_date( 'd/m H:i', strtotime( $ev['odds_updated'] . ' UTC' ) ) : '';

	// Testata (non negli articoli: hanno gia' il loro titolo)
	$h  = '<div class="bnm" data-bnm data-start="' . (int) $ts . '">'; // 0.9.68: dal calcio d'inizio partita.js toglie i link ai bookmaker anche dalle pagine in cache
	$widget = ''; // 0.9.29: widget letto adesso e stampato dopo i mercati completi (solo pagina partita).
	if ( ! $per_articolo ) {
	$h .= '<section class="bnm-hero"><div class="bnm-hero-in"><div class="bnm-row1">';
	// 0.9.10: stemmi da API-Football (salvati sul sito), altrimenti le sigle.
	$crest = function ( $n ) use ( $ini ) {
		$src = function_exists( 'bnc_fd_crest' ) ? bnc_fd_crest( $n ) : '';
		return '<span' . ( $src ? ' class="has-img"' : '' ) . '>' . ( $src ? '<img src="' . esc_url( $src ) . '" alt="" width="34" height="34" decoding="async">' : esc_html( $ini( $n ) ) ) . '</span>';
	};
	$h .= '<span class="bnm-crests" aria-hidden="true">' . $crest( $home ) . $crest( $away ) . '</span>';
	$h .= '<h1 class="bnm-title">' . esc_html( bnc_ms_head( $ev )[1] ) . '</h1>';
	// 0.9.111: Serie A senza quote: l'orario e' provvisorio, solo la data.
	$when = bnc_cal_waiting( $ev ) ? wp_date( 'l j F Y', $ts ) . ' · orario da confermare' : wp_date( 'l j F · H:i', $ts );
	$h .= '<div class="bnm-meta"><strong>' . esc_html( ucfirst( $when ) ) . '</strong><span>' . esc_html( bnc_odds_league_label( $ev['league_name'] ) ) . '</span></div></div>';

	if ( isset( $tables['ML']['lines'][''] ) ) {
		$ml    = $tables['ML']['lines'][''];
		// 0.9.74: sport senza pareggio (tennis, basket): solo 1 e 2.
		$two   = empty( $ml['draw'] ) || ! array_filter( (array) $ml['draw'] );
		$keys  = $two ? array( 'home' => '1 · ' . $home, 'away' => '2 · ' . $away ) : array( 'home' => '1 · ' . $home, 'draw' => 'X · Pareggio', 'away' => '2 · ' . $away );
		$bests = array();
		$h    .= '<div class="bnm-row2"><div class="bnm-best' . ( $two ? ' is-2' : '' ) . '">';
		foreach ( $keys as $k => $lab ) {
			$v   = isset( $ml[ $k ] ) ? $ml[ $k ] : array();
			$max = $v ? max( $v ) : 0;
			$bk  = $max ? array_search( $max, $v, true ) : '';
			$op  = $bk && isset( $books[ $bk ] ) ? $books[ $bk ] : null;
			$bests[ $k ] = $max;
			$blg = $op && ( ! empty( $op['logo_id'] ) || ! empty( $op['logo_url'] ) ) ? bnc_logo( $op ) : ''; // 0.9.142: logo come nelle tabelle
			$in  = '<span>' . esc_html( $lab ) . '</span><strong>' . esc_html( bnc_odds_fmt( $max ) ) . '</strong>' . ( '' !== $blg ? '<span class="bnf-bk"' . bnc_logo_fit_style( $op ) . '>' . $blg . '</span>' : '<em>' . esc_html( $op ? bnc_odds_book_label( $op['name'] ) : '' ) . '</em>' );
			$es  = array( 'home' => '1', 'draw' => 'X', 'away' => '2' );
			$h  .= ( $op && ! $started && $op['go_url'] ) ? '<span class="bnq-ocw"><a href="' . esc_url( $op['go_url'] ) . '" rel="nofollow sponsored noopener"' . ( $op['go_blank'] ? ' target="_blank"' : '' ) . '>' . $in . '</a>' . ( function_exists( 'bnc_sch_btn' ) ? bnc_sch_btn( $ev, $es[ $k ], $max, bnc_odds_book_label( $op['name'] ), $op, $v ) : '' ) . '</span>' : '<span class="is-off">' . $in . '</span>'; // 0.9.125: "+" schedina
		}
		$h .= '</div>';
		if ( count( array_filter( $bests ) ) === count( $keys ) ) {
			$inv = array_map( function ( $x ) {
				return 1 / $x;
			}, $bests );
			$sum = array_sum( $inv );
			$lab = array( 'home' => $home, 'draw' => 'Pareggio', 'away' => $away );
			$h  .= '<div class="bnm-prob"><span class="bnm-prob-t">Probabilità secondo i bookmaker</span><div class="bnm-bar">';
			// 0.9.57: nella barra solo le percentuali (i nomi non ci stavano su mobile), i nomi nella legenda sotto.
			$leg = '';
			foreach ( $inv as $k => $x ) {
				$p    = (int) round( $x / $sum * 100 );
				$h   .= '<span class="is-' . esc_attr( $k ) . '" style="flex:' . $p . ' 1 0">' . esc_html( $p . '%' ) . '</span>';
				$leg .= '<span class="is-' . esc_attr( $k ) . '"><i aria-hidden="true"></i>' . esc_html( $lab[ $k ] . ' ' . $p . '%' ) . '</span>';
			}
			$h .= '</div><div class="bnm-prob-l">' . $leg . '</div><span class="bnm-prob-n">Dalle quote migliori, tolto il margine dei bookmaker.</span></div>';
		}
		$h .= '</div>';
	}
	$h .= '</div><div class="bnm-hero-foot"><span>' . esc_html( $started ? 'Quote non più attive' : ( $n_books ? sprintf( 'Quote di %d bookmaker ADM%s', $n_books, $upd ? ', aggiornate alle ' . $upd : '' ) : 'Quote non ancora disponibili' ) ) . '</span><span>18+ · Gioca responsabilmente</span></div></section>';
	// 0.9.52 / 0.9.182: riquadro "Match concluso" o rimando all'altra sfida tra le stesse squadre.
	$box = bnc_ms_box( $ev );
	$h  .= $box;
	// 0.9.34: partita iniziata o finita, le quote restano ma non si possono piu' giocare.
	$h .= $cancelled ? '<p class="bnq-note">' . esc_html( 'Partita annullata o rinviata: le quote non sono più valide.' ) . '</p>' : ( $started && $n_books ? '<p class="bnq-note">' . esc_html( ( 'settled' === $ev['status'] || $ts < time() - 3 * HOUR_IN_SECONDS ? 'La partita è finita' : 'La partita è iniziata' ) . ': queste sono le quote raccolte fino all\'inizio, non più giocabili.' ) . '</p>' : '' ); // 0.9.69: finita / iniziata

	// 0.9.29: widget con i dati di API-Football (precedenti, forma, formazioni, eventi, statistiche...).
	// Non piu' sotto la testata: va dopo i mercati completi, prima di "Altri mercati" (mail di Francesco del 27/11).
	$widget = function_exists( 'bnc_fdm_widget' ) ? bnc_fdm_widget( $ev ) : '';

	// 0.9.9: box BONUS con ancora verso i bonus a confronto
	// 0.9.187 (Andrea, 16/12): niente invito a scommettere finche' la partita non ha quote; torna da solo quando arrivano.
	if ( 'futura' !== bnc_ms_state( $ev ) ) {
		$h .= '<a class="bnm-bonusbox" href="#confronto"><span class="bnm-bb-k">BONUS</span><span class="bnm-bb-t"><strong>' . esc_html( $started ? 'Bonus di benvenuto per la ' . bnc_odds_league_label( $ev['league_name'] ) : 'Bonus di benvenuto per ' . $home . '-' . $away ) . '</strong><span>' . esc_html( $started ? 'I bonus dei bookmaker ADM per le prossime partite' : 'I bonus dei bookmaker ADM delle quote qui sotto' ) . '</span></span><span class="bnm-bb-go">Vedi i bonus &darr;</span></a>';
	}

	// Articolo collegato
	$post_id = bnc_match_post( $ev['id'] );
	if ( $post_id ) {
		$h .= '<a class="bnm-tip" href="' . esc_url( get_permalink( $post_id ) ) . '"><span class="bnm-tip-k">IL NOSTRO PRONOSTICO</span><strong>' . esc_html( get_the_title( $post_id ) ) . '</strong><span class="bnm-tip-go">Leggi il pronostico &rsaquo;</span></a>';
	}
	}

	$h .= $per_articolo ? '' : bnc_radar_partita( $ev ); // 0.9.311 (Carmelo): movimento dall'apertura e quota reale subito, prima del testo

	// 0.9.108 (Andrea): Serie A, paragrafo automatico e, senza quote attive, precedenti e prossimo turno.
	$auto = $per_articolo ? '' : bnc_cal_text( $ev, $tables, $books, $home, $away, $started ) . ( $started || ! $tables ? bnc_cal_history( $ev, $home, $away ) : '' );
	if ( ! $tables ) {
		if ( $per_articolo ) {
			return '';
		}
		$h .= ( $ts > time() && empty( $box ) ? '<p class="bnq-note">Quote non ancora disponibili per questa partita.</p>' : '' ) . $auto . $widget; // 0.9.111: il paragrafo sotto l'avviso
		if ( bnc_cal_is_sa( $ev ) ) {
			$ops = array_slice( bnc_operators( 'scommesse' ), 0, 10 );
			$h  .= ( $ops ? bnc_bonus_slider( $ops, 'Tutti i bonus a confronto', 'confronto' ) : '' ) . bnc_match_others( $ev ) . '<p class="bnq-adm">18+ | Gioca responsabilmente | Le quote possono variare</p>';
		}
		return $h . '</div>';
	}
	$h .= $per_articolo ? bnc_radar_partita( $ev ) : $auto; // 0.9.311: nella pagina partita sta gia' sotto la testata

	// Filtri (solo nella pagina partita: nell'articolo i mercati stanno in due contenitori)
	if ( ! $per_articolo && count( $tables ) > 1 ) { // 0.9.104: niente filtri con un solo mercato (Andrea)
	$groups_used = array( 'tutti' => true );
	foreach ( $tables as $name => $tb ) {
		$groups_used[ $known[ $name ][1] ] = true;
	}
	$h .= '<div class="bnm-filters" role="toolbar" aria-label="Filtra i mercati">';
	foreach ( bnc_match_groups() as $g => $gl ) {
		if ( isset( $groups_used[ $g ] ) ) {
			$h .= '<button type="button" data-bnm-group="' . esc_attr( $g ) . '"' . ( 'tutti' === $g ? ' aria-pressed="true"' : ' aria-pressed="false"' ) . '>' . esc_html( $gl ) . '</button>';
		}
	}
	$h .= '</div>';
	}

	// Blocchi: completi (tutti i bookmaker) e "Altri mercati"
	// 0.9.25: negli articoli i quattro mercati principali vanno in cima, il resto dopo il testo.
	$primi  = $per_articolo ? array( 'ML', 'Double Chance', 'Totals', 'Both Teams To Score' ) : array();
	$blocks = array();
	$main   = '';
	$other  = '';
	foreach ( $tables as $name => $tb ) {
		$full            = count( $tb['books'] ) >= max( 1, $n_books );
		// 0.9.27: i quattro mercati in cima all'articolo escono sempre aperti, anche se non li hanno tutti i bookmaker
		$blocks[ $name ] = bnc_match_market_html( $name, $tb, $books, $home, $away, $full, $started, $per_articolo && in_array( $name, $primi, true ), $ev );
		if ( in_array( $name, $primi, true ) ) {
			continue;
		}
		if ( $full ) {
			$main .= $blocks[ $name ];
		} else {
			$other .= $blocks[ $name ];
		}
	}
	if ( $per_articolo ) {
		$top = '';
		foreach ( $primi as $name ) {
			if ( isset( $blocks[ $name ] ) ) {
				$top .= $blocks[ $name ];
			}
		}
		$h .= '' === $top ? $main : $top . '</div><!--bn-split--><div class="bnm" data-bnm>' . $main;
	} else {
		$h .= $main . $widget;
	}
	if ( '' !== $other ) {
		$h .= '<div class="bnm-others" data-bnm-others><h2 class="bnm-h2">Altri mercati</h2><p class="bnm-sub">Mercati offerti solo da alcuni dei nostri bookmaker: per ognuno trovi le quote di chi lo offre.</p>' . $other . '</div>';
	}
	if ( ! $per_articolo ) {
	$ops = array_slice( bnc_operators( 'scommesse' ), 0, 10 );
	if ( $ops ) {
		$h .= bnc_bonus_slider( $ops, 'Tutti i bonus a confronto', 'confronto' );
	}
	$h .= bnc_match_others( $ev );
	$h .= bnc_match_faq( $ev, $tables, $books, $home, $away, $n_books );
	return $h . '<p class="bnq-adm">18+ | Gioca responsabilmente | Le quote possono variare</p></div>';
	}
	return $h . bnc_match_others( $ev ) . '</div>'; // 0.9.60: anche nei pronostici, in fondo (richiesta di Francesco)
}

/** 0.9.9: bonus a scorrimento (schede come nel design). $id = ancora, vuoto = nessuna. */
/** Scheda bonus (logo, bonus, stelle, Vai al sito e Recensione): slider e colonna laterale. */
function bnc_bonus_card( $op, $n ) {
	list( $b1, $b2, $b3 ) = bnc_bonus_lines( $op['bonus'] );
	$h  = '<div class="bnb-card"><span class="bnb-n">' . (int) $n . '</span><span class="bnb-logo">' . bnc_logo( $op ) . '</span>';
	$h .= ( '' !== $b1 ? '<span class="bnb-s">' . esc_html( $b1 ) . '</span>' : '' ) . '<strong class="bnb-big">' . esc_html( $b2 ) . '</strong>' . ( '' !== $b3 ? '<span class="bnb-s">' . esc_html( $b3 ) . '</span>' : '' );
	$h .= ( '' !== $op['rating'] ? bnc_stars( $op['rating'] ) : '' ) . '<span class="bnb-btns">' . bnc_go_button( $op, 'Vai al sito', 'bnb-go' ) . ( $op['review_url'] ? '<a class="bnb-rev" href="' . esc_url( $op['review_url'] ) . '">Recensione</a>' : '' ) . '</span></div>';
	return $h;
}

function bnc_bonus_slider( $ops, $title, $id ) {
	$h = '<section class="bnb-slider"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><div class="bnb-head">' . ( $id ? '<h2>' . esc_html( $title ) . '</h2>' : '<strong>' . esc_html( $title ) . '</strong>' ) . '<span>Bonus di benvenuto scommesse, bookmaker con licenza ADM</span></div><div class="bnb-track">';
	foreach ( $ops as $i => $op ) {
		$h .= bnc_bonus_card( $op, $i + 1 );
	}
	return $h . '</div><p class="bnb-foot">Scorri per vedere gli altri &rarr; · 18+ · Bonus soggetti a termini e condizioni degli operatori</p></section>';
}

/** 0.9.9: altre partite dello stesso campionato nei prossimi giorni. */
function bnc_match_others( $ev ) {
	global $wpdb;
	$t    = bnc_odds_table();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE league_slug = %s AND id <> %d AND status = 'pending' AND start > %s AND odds_updated IS NOT NULL AND odds NOT IN ('', '[]', '{}', 'null') ORDER BY start ASC LIMIT 13", $ev['league_slug'], (int) $ev['id'], gmdate( 'Y-m-d H:i:s' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
	if ( ! $rows ) {
		return '';
	}
	$more  = count( $rows ) > 6; // 0.9.156: al massimo 6 partite, poi "Vedi tutte" verso la pagina del campionato (call con Andrea)
	$rows  = array_slice( $rows, 0, 12 ); // 0.9.205: 6 di riserva, nascoste: le mostra partita.js al posto di quelle gia' iniziate (pagine in cache)
	$books = bnc_odds_shown_books();
	$lname = function_exists( 'bnc_lg_name' ) ? bnc_lg_name( $ev['league_name'], $ev['league_slug'] ) : bnc_odds_league_label( $ev['league_name'] );
	$titolo = 'Prossime partite di ' . $lname; // 0.9.147: sempre cosi' (Carmelo), niente piu' "Altre partite della giornata"
	$h      = '<section class="bnm-others-m' . ( in_array( (string) $ev['sport'], array( 'tennis', 'basketball', 'volleyball' ), true ) ? ' is-2' : '' ) . '"><div class="bnm-om-head"><h2>' . esc_html( $titolo ) . '</h2><span>' . esc_html( ( array( 'tennis' => '🎾', 'basketball' => '🏀', 'volleyball' => '🏐' )[ (string) $ev['sport'] ] ?? '⚽' ) . ' ' . $lname ) . '</span></div>';
	foreach ( $rows as $i => $r ) {
		$r['odds'] = json_decode( (string) $r['odds'], true );
		$r['odds'] = is_array( $r['odds'] ) ? $r['odds'] : array();
		$stale     = 2 === bnc_odds_stale( $r );
		$murl      = bnc_match_post( (int) $r['id'] ) ? get_permalink( bnc_match_post( (int) $r['id'] ) ) : bnc_match_url( $r );
		$h        .= '<div class="bnm-om-row" data-href="' . esc_url( $murl ) . '" data-start="' . (int) strtotime( $r['start'] . ' UTC' ) . '"' . ( $i >= 6 ? ' hidden' : '' ) . '><span class="bnm-om-m"><span>' . esc_html( ucfirst( wp_date( 'D j/n · H:i', strtotime( $r['start'] . ' UTC' ) ) ) ) . '</span><strong><a href="' . esc_url( bnc_match_post( (int) $r['id'] ) ? get_permalink( bnc_match_post( (int) $r['id'] ) ) : bnc_match_url( $r ) ) . '"><small class="bnm-om-pre">Quote scommesse </small>' . bnc_team_badge( $r['home'], $r['sport'] ) . esc_html( bnc_odds_team( $r['home'] ) ) . ' – ' . bnc_team_badge( $r['away'], $r['sport'] ) . esc_html( bnc_odds_team( $r['away'] ) ) . '</a></strong></span>';
		$outs3 = in_array( (string) $ev['sport'], array( 'tennis', 'basketball', 'volleyball' ), true ) ? array( '1', '2' ) : array( '1', 'X', '2' ); // 0.9.77: niente X dove non c'e' pareggio
		foreach ( $outs3 as $o ) {
			$best = 0.0;
			$bop  = null;
			$all  = array();
			if ( ! $stale ) {
				foreach ( $books as $name => $op ) {
					$v = bnc_odds_price( isset( $r['odds'][ $name ] ) ? $r['odds'][ $name ] : array(), '1x2', $o );
					$all[ $name ] = $v;
					if ( $v > $best ) {
						$best = $v;
						$bop  = $op;
					}
				}
			}
			$in = '<em>' . $o . '</em>' . esc_html( bnc_odds_fmt( $best ) );
			if ( $best > 0 && $bop ) { // 0.9.62: logo del bookmaker sotto la quota, come nella tabella del campionato
				$blogo = ( ! empty( $bop['logo_id'] ) || ! empty( $bop['logo_url'] ) ) ? bnc_logo( $bop ) : '';
				$in   .= '' !== $blogo ? '<span class="bnq-bk is-logo"' . bnc_logo_fit_style( $bop ) . '>' . $blogo . '</span>' : '<span class="bnq-bk">' . esc_html( bnc_odds_book_label( $bop['name'] ) ) . '</span>';
			}
			// 0.9.61: la quota migliore porta al bookmaker che la offre, come nella testata.
			if ( $best > 0 && $bop && ! empty( $bop['go_url'] ) ) {
				$h .= '<a class="bnm-om-o" href="' . esc_url( $bop['go_url'] ) . '" rel="nofollow sponsored noopener"' . ( ! empty( $bop['go_blank'] ) ? ' target="_blank"' : '' ) . ' title="' . esc_attr( 'Vai su ' . bnc_odds_book_label( $bop['name'] ) ) . '">' . $in . '</a>' . bnc_sch_pop( $r, $o, $best, $bop, $all ); // 0.9.217 (Andrea): la quota apre il popup, come nelle liste
			} else {
				$h .= '<span class="bnm-om-o">' . $in . '</span>';
			}
		}
		$pid = bnc_match_post( (int) $r['id'] );
		if ( $pid ) {
			$h .= '<a class="bnq-go is-tip" href="' . esc_url( get_permalink( $pid ) ) . '">Quote e pronostico</a>';
		} else {
			$h .= '<a class="bnq-go" href="' . esc_url( bnc_match_url( $r ) ) . '">Quote</a>';
		}
		$h  .= '</div>';
	}
	$lp = $more && function_exists( 'bnc_ev_league_page' ) ? bnc_ev_league_page( $ev ) : null;
	if ( $lp ) {
		$h .= '<a class="bnm-om-all" href="' . esc_url( $lp[0] ) . '">Vedi tutte le partite di ' . esc_html( $lname ) . '</a>';
	}
	return $h . '</section>';
}

/** 0.9.9: domande frequenti con le risposte prese dai dati della pagina. */
function bnc_match_faq( $ev, $tables, $books, $home, $away, $n_books ) {
	$qa = array();
	if ( isset( $tables['ML']['lines'][''] ) ) {
		$ml   = $tables['ML']['lines'][''];
		$best = array();
		foreach ( array( 'home' => '1 (' . $home . ')', 'draw' => 'X (pareggio)', 'away' => '2 (' . $away . ')' ) as $k => $lab ) {
			if ( ! empty( $ml[ $k ] ) ) {
				$max    = max( $ml[ $k ] );
				$bk     = array_search( $max, $ml[ $k ], true );
				$best[] = $lab . ' a ' . bnc_odds_fmt( $max ) . ' su ' . bnc_odds_book_label( $books[ $bk ]['name'] );
			}
		}
		if ( $best ) {
			$qa[] = array( 'Quali sono le quote migliori per ' . $home . '-' . $away . '?', 'Tra i ' . $n_books . ' bookmaker ADM che confrontiamo, le quote più alte sull\'esito finale sono: ' . implode( '; ', $best ) . '.' );
		}
	}
	$qa[] = array( 'Ogni quanto si aggiornano le quote?', 'Le quote si aggiornano in automatico ogni 10 minuti fino all\'inizio della partita. Dopo l\'inizio restano visibili quelle raccolte fino a quel momento, segnate come non più attive e non più giocabili.' );
	$qa[] = array( 'Come si calcolano le probabilità?', 'Partiamo dalle quote migliori di ogni esito, calcoliamo la probabilità che esprimono e togliamo il margine dei bookmaker, così le percentuali sommano 100.' );
	$qa[] = array( 'Dove posso scommettere su ' . $home . '-' . $away . '?', 'Sui bookmaker con concessione ADM che trovi nei bonus a confronto qui sopra: ognuno offre un bonus di benvenuto diverso.' );
	$h = '<section class="bnm-faq"><h2 class="bnm-h2">Domande frequenti su ' . esc_html( $home . '-' . $away ) . '</h2>';
	foreach ( $qa as $i => $x ) {
		$h .= '<details' . ( 0 === $i ? ' open' : '' ) . '><summary>' . esc_html( $x[0] ) . '</summary><p>' . esc_html( $x[1] ) . '</p></details>';
	}
	return $h . '</section>';
}

/** Titolo di un mercato, secondo lo sport. */
function bnc_match_mk_title( $name, $tb ) {
	$title = bnc_match_markets()[ $name ][0];
	if ( 'ML' === $name && empty( $tb['lines']['']['draw'] ) ) {
		$title = 'Vincente 1-2'; // 0.9.74: tennis e basket, niente pareggio
	}
	return str_replace( 'gol', bnc_match_unit(), $title ); // 0.9.77: Under/Over punti / game
}

/** Etichetta di un esito con la sua linea: "1 · Lazio (-1)", "Over 2,5". */
function bnc_match_lab( $l, $ok, $home, $away ) {
	$okl = strtolower( (string) $ok );
	$lab = bnc_match_out_label( $ok, $home, $away );
	if ( '' !== (string) $l ) {
		if ( in_array( $okl, array( 'home', 'away', 'draw' ), true ) ) { // 0.9.190: anche la X dell'Handicap europeo, con la linea della squadra di casa
			$lab .= ' (' . bnc_match_line( 'away' === $okl ? - (float) $l : $l, true ) . ')';
		} elseif ( in_array( $okl, array( 'over', 'under', 'exactly' ), true ) ) {
			$lab .= ' ' . bnc_match_line( $l );
		}
	}
	return $lab;
}

/** L'esito come lo scrive la schedina ("1", "Over 2,5", "Goal", "1X"; gli altri col nome del mercato). 0.9.249: usato anche dallo storico, i due nomi devono restare uguali. */
function bnc_match_es( $name, $title, $l, $ok, $lab ) {
	$ml = array( 'home' => '1', 'draw' => 'X', 'away' => '2' );
	$k  = strtolower( (string) $ok );
	return 'ML' === $name && '' === (string) $l && isset( $ml[ $k ] ) ? $ml[ $k ] : ( in_array( $name, array( 'Totals', 'Both Teams To Score', 'Double Chance' ), true ) ? $lab : $title . ': ' . $lab );
}

/** Un mercato: barra apribile, eventuali linee, tabella con i bookmaker in colonna. */
function bnc_match_market_html( $name, $tb, $books, $home, $away, $full, $started, $aperto = false, $ev = null ) {
	$title = bnc_match_mk_title( $name, $tb );
	$group = bnc_match_markets()[ $name ][1];
	$cols  = array_values( array_intersect( array_keys( $books ), array_keys( $tb['books'] ) ) );
	$lines = $tb['lines'];
	$main  = bnc_match_main_line( $lines, $name );
	$open  = ( $full || $aperto ) ? ' open' : ''; // 0.9.27: nell'articolo i quattro mercati in cima restano aperti
	$other = ! $full && ! $aperto;
	$who   = $full ? '' : ( 1 === count( $cols ) ? 'quote di ' . bnc_odds_book_label( $books[ $cols[0] ]['name'] ) : implode( ' e ', array_map( function ( $b ) use ( $books ) {
		return bnc_odds_book_label( $books[ $b ]['name'] );
	}, $cols ) ) );

	$h  = '<details class="bnm-mk' . ( $other ? ' is-other' : '' ) . '" data-bnm-mk="' . esc_attr( $group ) . '"' . $open . '><summary><strong>' . esc_html( $title . ( preg_match( '/Home|Away/', $name, $sq ) ? ' (' . ( 'Home' === $sq[0] ? $home : $away ) . ')' : '' ) ) . '</strong>' . ( $who ? '<span>' . esc_html( $who ) . '</span>' : '' ) . '</summary>';
	if ( count( $lines ) > 1 ) {
		$h .= '<div class="bnm-lines" role="toolbar" aria-label="Linea">';
		foreach ( array_keys( $lines ) as $l ) {
			$h .= '<button type="button" data-bnm-line="' . esc_attr( $l ) . '" aria-pressed="' . ( (string) $l === (string) $main ? 'true' : 'false' ) . '">' . esc_html( bnc_match_line( $l, false === stripos( $name, 'total' ) && 'Corners' !== $name ) ) . '</button>';
		}
		$h .= '</div>';
	}
	$grid = 'grid-template-columns: minmax(118px, 1.4fr) repeat(' . count( $cols ) . ', minmax(' . ( $full ? '58px' : '84px' ) . ', ' . ( $full ? '1fr' : '120px' ) . '))';
	$h   .= '<div class="bnm-scroll"><div class="bnm-tab' . ( $full ? '' : ' is-narrow' ) . '">';
	$h   .= '<div class="bnm-tr bnm-th" style="' . esc_attr( $grid ) . '"><span>Esito</span>';
	foreach ( $cols as $b ) {
		$bb = $ev && ! $started && bnc_match_bb( $name ) && 'calcio' === bnc_ev_sport_slug( $ev ) && bnc_sch_bb( $books[ $b ] );
		$h .= '<span class="bnm-logo">' . ( $bb ? '<span class="bnm-lb">' : '' ) . bnc_logo( $books[ $b ] ) . ( $bb ? '<span class="bnm-bb" title="Offre il Bet Builder">BB</span></span>' : '' ) . '</span>';
	}
	$h .= '</div>';
	foreach ( $lines as $l => $outs ) {
		$h .= '<div class="bnm-line" data-line="' . esc_attr( $l ) . '"' . ( (string) $l === (string) $main ? '' : ' hidden' ) . '>';
		$inv = array();
		foreach ( $outs as $ok => $vals ) {
			$inv[ $ok ] = $vals ? 1 / max( $vals ) : 0;
		}
		$sum = array_sum( $inv );
		foreach ( $outs as $ok => $vals ) {
			$max  = $vals ? max( $vals ) : 0;
			$lab  = bnc_match_lab( $l, $ok, $home, $away );
			$pct  = ( $sum > 0 && $max > 0 && count( $outs ) <= 3 ) ? (int) round( $inv[ $ok ] / $sum * 100 ) . '% · ' : '';
			$bk   = $max ? array_search( $max, $vals, true ) : '';
			// 0.9.190 (Andrea): "+" della schedina su tutti i mercati, non solo sull'1X2 in cima.
			$add = '';
			if ( $ev && $bk && ! $started && function_exists( 'bnc_sch_btn' ) ) {
				$add = bnc_sch_btn( $ev, bnc_match_es( $name, $title, $l, $ok, $lab ), $max, bnc_odds_book_label( $books[ $bk ]['name'] ), $books[ $bk ], $vals );
			}
			$h   .= '<div class="bnm-tr" style="' . esc_attr( $grid ) . '"><span class="bnm-out"><strong>' . esc_html( $lab ) . $add . '</strong>' . ( $full && $bk ? '<em>' . esc_html( $pct . 'migliore su ' . bnc_odds_book_label( $books[ $bk ]['name'] ) ) . '</em>' : '' ) . '</span>';
			foreach ( $cols as $b ) {
				$v    = isset( $vals[ $b ] ) ? $vals[ $b ] : 0;
				$best = $v > 0 && abs( $v - $max ) < 0.0001 && count( $vals ) > 1 && abs( $max - min( $vals ) ) > 0.0001; // tutte uguali: nessuna in verde
				$cls  = 'bnm-odd' . ( $best ? ' is-best' : '' );
				$op   = $books[ $b ];
				$h   .= ( $v > 0 && ! $started && $op['go_url'] ) ? '<a class="' . $cls . '" href="' . esc_url( $op['go_url'] ) . '" rel="nofollow sponsored noopener"' . ( $op['go_blank'] ? ' target="_blank"' : '' ) . ' title="' . esc_attr( $op['name'] ) . '"' . ( $add ? ' data-q="' . esc_attr( round( (float) $v, 2 ) ) . '" data-b="' . esc_attr( bnc_odds_book_label( $op['name'] ) ) . '"' . bnc_sch_op_attrs( $op ) : '' ) . '>' . esc_html( bnc_odds_fmt( $v ) ) . '</a>' : '<span class="' . $cls . ( $v > 0 ? '' : ' is-off' ) . '">' . esc_html( bnc_odds_fmt( $v ) ) . '</span>';
			}
			$h .= '</div>';
		}
		$h .= '</div>';
	}
	return $h . '</div></div></details>';
}

/* ---------- Blocco Migliori bonus (colonna laterale) ---------- */

/** Righe del bonus: [ piccola sopra, grande, piccola sotto ]. */
function bnc_bonus_lines( $html ) {
	$small = array();
	$big   = '';
	if ( preg_match_all( '#<(p|h[1-6])[^>]*>(.*?)</\1>#is', (string) $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $b ) {
			$txt = trim( wp_strip_all_tags( $b[2] ) );
			if ( '' === $txt ) {
				continue;
			}
			if ( 'p' !== strtolower( $b[1] ) && '' === $big ) {
				$big = $txt;
			} else {
				$small[] = array( $txt, '' === $big );
			}
		}
	}
	if ( '' === $big ) {
		$big = $small ? array_shift( $small )[0] : trim( wp_strip_all_tags( (string) $html ) );
	}
	$top = '';
	$bot = '';
	foreach ( $small as $s ) {
		if ( $s[1] ) {
			$top .= ( '' !== $top ? ' ' : '' ) . $s[0];
		} else {
			$bot .= ( '' !== $bot ? ' ' : '' ) . $s[0];
		}
	}
	return array( $top, $big, $bot );
}

function bnc_side_bonus_render( $a ) {
	$tipo  = ( isset( $a['tipo'] ) && 'casino' === $a['tipo'] ) ? 'casino' : 'scommesse';
	$limit = max( 1, min( 20, isset( $a['limite'] ) ? (int) $a['limite'] : 10 ) );
	$ops   = array_slice( bnc_operators( $tipo ), 0, $limit );
	if ( ! $ops ) {
		return '';
	}
	wp_enqueue_style( 'betnero-tables' );
	$titolo = ! empty( $a['titolo'] ) ? $a['titolo'] : ( 'casino' === $tipo ? 'Migliori Bonus Casinò' : 'Migliori Bonus Scommesse' );
	$h      = '<section class="bns-side"><div class="bns-side-head"><strong>' . esc_html( $titolo ) . '</strong><span>TOP ' . count( $ops ) . '</span></div><div class="bns-side-list">';
	foreach ( $ops as $i => $op ) {
		$h .= bnc_bonus_card( $op, $i + 1 ); // 0.9.21: stesse schede dello slider, in verticale (mail di Francesco del 26/11)
	}
	return $h . '</div><p class="bns-side-adm">18+ | Gioca responsabilmente | Solo operatori ADM</p></section>';
}

/* ---------- Blocco Partite in evidenza ---------- */

function bnc_featured_render( $a ) {
	global $wpdb;
	$limit = max( 1, min( 6, isset( $a['limite'] ) ? (int) $a['limite'] : 3 ) );
	$t     = bnc_odds_table();
	// 0.9.104 (Andrea): solo partite con quote; prima lo stesso campionato e lo stesso sport della pagina, poi i pronostici, poi i principali.
	$base  = $wpdb->prepare( "q.status = 'pending' AND q.start > %s AND q.odds_updated IS NOT NULL AND q.odds NOT IN ('', '[]', '{}', 'null') AND q.id <> %d", gmdate( 'Y-m-d H:i:s' ), isset( $a['escludi'] ) ? (int) $a['escludi'] : 0 );
	$sport = isset( $a['sport'] ) ? (string) $a['sport'] : '';
	$where = array();
	if ( ! empty( $a['lega'] ) ) {
		$where[] = $wpdb->prepare( 'q.league_slug = %s', (string) $a['lega'] );
	}
	if ( isset( $a['sport'] ) ) {
		$where[] = ( in_array( $sport, array( '', 'football', 'soccer' ), true ) ? "q.sport IN ('', 'football', 'soccer')" : $wpdb->prepare( 'q.sport = %s', $sport ) ) . ' AND ' . bnc_odds_visible_sql();
	}
	if ( in_array( $sport, array( '', 'football', 'soccer' ), true ) ) { // 0.9.202: negli altri sport niente ripiego sul calcio, meglio il riquadro vuoto
		$where[] = 'pron';
		$where[] = "q.league_slug IN ('" . implode( "','", array_map( 'esc_sql', bnc_odds_principal_slugs() ) ) . "')";
	}
	$rows    = array();
	foreach ( $where as $w ) {
		if ( count( $rows ) >= $limit ) {
			break;
		}
		// phpcs:disable WordPress.DB
		$found = 'pron' === $w
			? $wpdb->get_results( "SELECT p.ID AS post_id, q.id AS ev FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_bn_quote_evento' INNER JOIN {$t} q ON q.id = CAST(m.meta_value AS UNSIGNED) WHERE p.post_status = 'publish' AND p.post_type = 'post' AND {$base} ORDER BY q.start ASC LIMIT " . (int) $limit, ARRAY_A )
			: $wpdb->get_results( "SELECT 0 AS post_id, q.id AS ev FROM {$t} q WHERE {$base} AND {$w} ORDER BY q.start ASC LIMIT " . (int) $limit, ARRAY_A );
		// phpcs:enable WordPress.DB
		foreach ( (array) $found as $r ) {
			if ( count( $rows ) < $limit && ! isset( $rows[ (int) $r['ev'] ] ) ) {
				$rows[ (int) $r['ev'] ] = $r;
			}
		}
	}
	if ( ! $rows ) {
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<p class="bnq-empty">Nessuna partita in programma.</p>' : '';
	}
	$books = bnc_odds_shown_books();
	$h     = '<section class="bnf"><div class="bnf-head"><h2>Partite in evidenza</h2></div><div class="bnf-list">';
	foreach ( $rows as $r ) {
		$ev = bnc_odds_event( (int) $r['ev'] );
		if ( ! $ev ) {
			continue;
		}
		$pid = (int) $r['post_id'] ? (int) $r['post_id'] : ( function_exists( 'bnc_match_post' ) ? (int) bnc_match_post( (int) $ev['id'] ) : 0 );
		$r['post_id'] = $pid;
		$murl  = $pid ? get_permalink( $pid ) : bnc_match_url( $ev );
		$mname = bnc_odds_team( $ev['home'] ) . ' – ' . bnc_odds_team( $ev['away'] );
		$icons = array( 'tennis' => '🎾', 'basketball' => '🏀', 'volleyball' => '🏐' );
		$lgn   = function_exists( 'bnc_lg_name' ) ? bnc_lg_name( $ev['league_name'], $ev['league_slug'] ) : bnc_odds_league_label( $ev['league_name'] );
		$h .= '<div class="bnf-card"><span class="bnf-lg">' . esc_html( ( isset( $icons[ $ev['sport'] ] ) ? $icons[ $ev['sport'] ] : '⚽' ) . ' ' . $lgn ) . '</span><span class="bnf-when">' . esc_html( ucfirst( wp_date( 'l j/n · H:i', strtotime( $ev['start'] . ' UTC' ) ) ) ) . '</span><a class="bnf-match" href="' . esc_url( $murl ) . '"><span class="bnf-t">' . bnc_team_badge( $ev['home'], $ev['sport'] ) . esc_html( bnc_odds_team( $ev['home'] ) ) . '</span>–<span class="bnf-t">' . esc_html( bnc_odds_team( $ev['away'] ) ) . bnc_team_badge( $ev['away'], $ev['sport'] ) . '</span></a><div class="bnf-odds">';
		$outs3 = in_array( (string) $ev['sport'], array( 'tennis', 'basketball', 'volleyball' ), true ) ? array( '1', '2' ) : array( '1', 'X', '2' ); // 0.9.77: niente X dove non c'e' pareggio
		foreach ( $outs3 as $o ) {
			$best = 0.0;
			$bop  = null;
			$all  = array();
			if ( 2 !== bnc_odds_stale( $ev ) ) {
				foreach ( $books as $name => $op ) {
					$p = bnc_odds_price( isset( $ev['odds'][ $name ] ) ? $ev['odds'][ $name ] : array(), '1x2', $o );
					$all[ $name ] = $p;
					if ( $p > $best ) {
						$best = $p;
						$bop  = $op;
					}
				}
			}
			// 0.9.126: logo del bookmaker come nelle tabelle quote; senza logo resta il nome.
			$blogo = $bop && ( ! empty( $bop['logo_id'] ) || ! empty( $bop['logo_url'] ) ) ? bnc_logo( $bop ) : '';
			$in    = '<span>' . $o . '</span><strong>' . esc_html( bnc_odds_fmt( $best ) ) . '</strong>' . ( '' !== $blogo ? '<span class="bnf-bk"' . bnc_logo_fit_style( $bop ) . '>' . $blogo . '</span>' : '<em>' . esc_html( $bop ? bnc_odds_book_label( $bop['name'] ) : '' ) . '</em>' );
			$h .= ( $bop && $bop['go_url'] ) ? '<a href="' . esc_url( $bop['go_url'] ) . '" rel="nofollow sponsored noopener"' . ( $bop['go_blank'] ? ' target="_blank"' : '' ) . '>' . $in . '</a>' . bnc_sch_pop( $ev, $o, $best, $bop, $all ) : '<span class="is-off">' . $in . '</span>';
		}
		$h .= '</div><a class="bnf-go" href="' . esc_url( $murl ) . '">' . esc_html( $pid ? 'Leggi il pronostico' : 'Quote scommesse ' . $mname ) . '</a></div>';
	}
	return $h . '</div></section>';
}

/* ---------- Blocco Ultimi pronostici ---------- */

function bnc_latest_tips_render( $a ) {
	$cat   = isset( $a['categoria'] ) ? sanitize_title( $a['categoria'] ) : 'pronostici';
	$limit = max( 1, min( 10, isset( $a['limite'] ) ? (int) $a['limite'] : 5 ) );
	$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => $limit, 'category_name' => $cat ) );
	if ( ! $posts ) {
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<p class="bnq-empty">Nessun articolo nella categoria "' . esc_html( $cat ) . '".</p>' : '';
	}
	$term = get_category_by_slug( $cat );
	$h    = '<section class="bnl"><div class="bnl-head"><strong>Ultimi Pronostici</strong></div>';
	foreach ( $posts as $p ) {
		$img = get_the_post_thumbnail( $p->ID, 'thumbnail', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) );
		$h  .= '<a class="bnl-item" href="' . esc_url( get_permalink( $p ) ) . '"><span class="bnl-img">' . $img . '</span><span class="bnl-t"><strong>' . esc_html( get_the_title( $p ) ) . '</strong><span>' . esc_html( get_the_date( 'j F Y', $p ) ) . '</span></span></a>';
	}
	return $h . ( $term ? '<a class="bnl-all" href="' . esc_url( get_category_link( $term ) ) . '">Tutti i pronostici</a>' : '' ) . '</section>';
}

/* ---------- 0.9.17: colonna laterale nuova negli articoli dei pronostici ---------- */

/**
 * Nel modello degli articoli del tema la colonna laterale e' la parte "sidebar"
 * (ultimi casino e banner). Negli articoli dei pronostici (partita collegata o categoria
 * "pronostici") la sostituiamo con quella del design: Migliori bonus (solo desktop),
 * Partite in evidenza, Ultimi pronostici.
 */
function bnc_is_tip_post( $post_id ) {
	return (bool) get_post_meta( $post_id, '_bn_quote_evento', true ) || has_category( 'pronostici', $post_id );
}

/** 0.9.160 (Andrea): nei pronostici, Partite in evidenza come nella pagina partita: stesso campionato, senza la partita stessa. */
function bnc_featured_args_for_post( $pid ) {
	$ev = bnc_odds_event( (int) get_post_meta( $pid, '_bn_quote_evento', true ) );
	return $ev ? array( 'limite' => 3, 'sport' => (string) $ev['sport'], 'lega' => (string) $ev['league_slug'], 'escludi' => (int) $ev['id'] ) : array( 'limite' => 3 );
}

add_filter( 'render_block_core/template-part', function ( $html, $block ) {
	if ( empty( $block['attrs']['slug'] ) || 'sidebar' !== $block['attrs']['slug'] || ! is_singular( 'post' ) ) {
		return $html;
	}
	$pid = get_queried_object_id();
	if ( ! $pid || ! bnc_is_tip_post( $pid ) ) {
		return $html;
	}
	wp_enqueue_style( 'betnero-quote' );
	wp_enqueue_style( 'betnero-tables' );
	$inner = '<div class="bnm-only-desktop">' . bnc_side_bonus_render( array( 'limite' => 10 ) ) . '</div>' . bnc_featured_render( bnc_featured_args_for_post( $pid ) ) . bnc_latest_tips_render( array() );
	return '<aside class="wp-block-template-part bnm-aside-post" aria-label="Colonna laterale">' . $inner . '</aside>';
}, 20, 2 );

/* 0.9.17: in fondo ai pronostici con partita collegata, i bonus a confronto (schede a scorrimento) come nella pagina partita. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || wp_is_json_request() || ! is_singular( 'post' ) || get_the_ID() !== get_queried_object_id() || false !== strpos( $content, 'id="confronto"' ) ) {
		return $content;
	}
	$ev_id = (int) get_post_meta( get_the_ID(), '_bn_quote_evento', true );
	$ev    = $ev_id ? bnc_odds_event( $ev_id ) : null;
	$ops   = $ev ? array_slice( bnc_operators( 'scommesse' ), 0, 10 ) : array();
	if ( ! $ops ) {
		return $content;
	}
	wp_enqueue_style( 'betnero-quote' );
	return $content . '<div class="bnw-post">' . bnc_bonus_slider( $ops, 'Tutti i bonus a confronto', 'confronto' ) . '</div>';
}, PHP_INT_MAX );

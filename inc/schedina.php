<?php
/**
 * Schedina (0.9.125): pulsante "+" sulle quote 1X2 (Radar, tabelle quote, pagina partita),
 * pulsante flottante con eventi e quota totale, cassetto con la schedina.
 * Tutto nel browser (localStorage), nessun dato salvato sul sito.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 0.9.262: colori della modalita' scura, caricati dal tema (0.11.0) solo quando e' attiva.
add_filter( 'betnero_scuro_css', function ( $css ) {
	$css[] = BETNERO_CORE_URL . 'assets/css/scuro.css?ver=' . BETNERO_CORE_VERSION;
	return $css;
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'betnero-schedina', BETNERO_CORE_URL . 'assets/css/schedina.css', array(), BETNERO_CORE_VERSION );
	wp_enqueue_script( 'betnero-schedina', BETNERO_CORE_URL . 'assets/js/schedina.js', array(), BETNERO_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	// 0.9.164: link e logo di ogni bookmaker per nome, cosi' anche gli esiti salvati prima della 0.9.157 (o da pagine in cache) hanno il pulsante "Gioca".
	$map = array();
	foreach ( bnc_odds_shown_books() as $op ) {
		$a = bnc_sch_op_attrs( $op );
		if ( '' !== $a && preg_match( '/data-g="([^"]*)"/', $a, $g ) ) {
			$map[ bnc_odds_book_label( $op['name'] ) ] = array( 'g' => html_entity_decode( $g[1] ), 'gb' => false !== strpos( $a, 'data-gb' ) ? 1 : 0, 'l' => preg_match( '/data-l="([^"]*)"/', $a, $l ) ? html_entity_decode( $l[1] ) : '' );
		}
		if ( bnc_sch_bb( $op ) ) { // 0.9.243
			$map[ bnc_odds_book_label( $op['name'] ) ]['bb'] = 1;
		}
		// 0.9.172: scala del bonus multipla (Operatori > Bonus multipla) per il calcolo nel cassetto
		$scala = bnc_multipla_scala_parse( bnc_get( $op['id'], 'multipla_scala' ) );
		if ( $scala ) {
			$k                = bnc_odds_book_label( $op['name'] );
			$map[ $k ]        = isset( $map[ $k ] ) ? $map[ $k ] : array();
			$map[ $k ]['mq']  = (float) bnc_get( $op['id'], 'multipla_qmin' );
			$map[ $k ]['s']   = array_map( function ( $r ) {
				return array( $r[0], (float) $r[1] );
			}, $scala );
		}
	}
	wp_add_inline_script( 'betnero-schedina', 'window.bnsBooks=' . wp_json_encode( $map ) . ';window.bnsCheck=' . wp_json_encode( rest_url( 'betnero/v1/schedina/check' ) ) . ';window.bnsSug=' . wp_json_encode( rest_url( 'betnero/v1/schedina/suggerisci' ) ) . ';window.bnsMulti=' . wp_json_encode( array( 'u' => rest_url( 'betnero/v1/schedina/multipla' ), 'l' => array_values( bnc_me_leghe() ) ) ) . ';window.bnsCombo=' . wp_json_encode( rest_url( 'betnero/v1/schedina/combo' ) ) . ';window.bnsTrend=' . wp_json_encode( rest_url( 'betnero/v1/quote/andamento' ) ) . ';', 'before' );
} );

/** 0.9.243: l'operatore offre il Bet Builder? Dal campo nella sua scheda; vuoto = si' per quelli provati (0.9.258: anche Bgame e Marathonbet; 0.9.275: Sisal, stimato come Eurobet dai suoi risultati esatti), le cui regole stanno in REGOLE di schedina.js. */
function bnc_sch_bb( $op ) {
	$v = (string) bnc_get( $op['id'], 'bet_builder' );
	return '' === $v ? in_array( bnc_odds_book_label( $op['name'] ), array( 'Eurobet', 'Betsson', 'Bgame', 'Marathonbet', 'Sisal' ), true ) : 'Sì' === $v;
}

/**
 * Pulsante "+" per aggiungere un esito alla schedina.
 * $normale (0.9.174): solo per le quote maggiorate, la quota normale (0 se non indicata), per Saldo Reale e Fun Bonus.
 * $ev: riga partita (id, home, away, start, league_name, sport, league_slug); $es: 1, X o 2; $book: nome da mostrare.
 */
function bnc_sch_btn( $ev, $es, $quota, $book, $op = null, $tutte = array(), $normale = null ) {
	if ( $quota <= 1 || empty( $ev['id'] ) ) {
		return '';
	}
	$m = bnc_odds_team( $ev['home'] ) . ' – ' . bnc_odds_team( $ev['away'] );
	$u = function_exists( 'bnc_ev_url' ) && ! empty( $ev['league_slug'] ) ? bnc_ev_url( $ev ) : '';
	return '<button type="button" class="bns-add" aria-label="' . esc_attr( 'Aggiungi alla schedina: ' . $m . ', ' . $es ) . '"'
		. ' data-ev="' . (int) $ev['id'] . '" data-es="' . esc_attr( $es ) . '" data-q="' . esc_attr( round( (float) $quota, 2 ) ) . '"'
		. ' data-b="' . esc_attr( $book ) . '" data-m="' . esc_attr( $m ) . '" data-u="' . esc_url( $u ) . '"'
		. ' data-t="' . esc_attr( strtotime( $ev['start'] . ' UTC' ) ) . '"'
		. bnc_sch_op_attrs( $op ) . bnc_sch_all_attr( $tutte )
		. ( null !== $normale ? ' data-mg="' . esc_attr( round( (float) $normale, 2 ) ) . '"' : '' ) . '>+</button>';
}

/** 0.9.217: "+" nascosto accanto a una quota 1X2 che apre il popup (Prossime partite, Partite in evidenza). */
function bnc_sch_pop( $ev, $o, $best, $bop, $all ) {
	if ( ! $bop || ! function_exists( 'bnc_sch_btn' ) || strtotime( $ev['start'] . ' UTC' ) <= time() ) {
		return '';
	}
	return str_replace( 'class="bns-add"', 'class="bns-add is-pop"', bnc_sch_btn( $ev, $o, $best, bnc_odds_book_label( $bop['name'] ), $bop, $all ) );
}

/** 0.9.173: quote di tutti i bookmaker per l'esito (nome API => quota), per "Ho gia' un conto su". */
function bnc_sch_all_attr( $tutte ) {
	static $books = null;
	if ( null === $books ) {
		$books = bnc_odds_shown_books();
	}
	$out = array();
	foreach ( (array) $tutte as $name => $q ) {
		if ( (float) $q > 1 && isset( $books[ $name ] ) ) {
			$out[ bnc_odds_book_label( $books[ $name ]['name'] ) ] = round( (float) $q, 2 );
		}
	}
	return count( $out ) > 1 ? ' data-a="' . esc_attr( wp_json_encode( $out ) ) . '"' : '';
}

/** 0.9.157: link e logo del bookmaker della quota, per il pulsante "Gioca" nella schedina. */
function bnc_sch_op_attrs( $op ) {
	if ( ! is_array( $op ) || empty( $op['go_url'] ) ) {
		return '';
	}
	$logo = ! empty( $op['logo_id'] ) ? (string) wp_get_attachment_image_url( (int) $op['logo_id'], 'medium' ) : ( ! empty( $op['logo_url'] ) ? (string) $op['logo_url'] : '' );
	return ' data-g="' . esc_url( $op['go_url'] ) . '"' . ( ! empty( $op['go_blank'] ) ? ' data-gb="1"' : '' ) . ( '' !== $logo ? ' data-l="' . esc_url( $logo ) . '"' : '' );
}

/**
 * 0.9.192 (Andrea, Fase 1 punto 7): "Trova-soglie" del bonus multipla. Quando a un bookmaker manca un solo
 * evento per il bonus, la schedina chiede qui un esito da aggiungere con un tap: partita dei campionati
 * principali non ancora in schedina, nei prossimi 3 giorni, esito 1X2 o doppia chance di quel bookmaker
 * con la quota piu' bassa sopra la minima (il piu' probabile che fa scattare il bonus).
 */
function bnc_sch_suggerisci( $book_label, $qmin, $esclusi ) {
	global $wpdb;
	$books = bnc_odds_shown_books();
	$api   = '';
	foreach ( $books as $name => $op ) {
		if ( bnc_odds_book_label( $op['name'] ) === $book_label ) {
			$api = $name;
		}
	}
	$leagues = function_exists( 'bnc_storico_leagues' ) ? bnc_storico_leagues() : array();
	if ( '' === $api || ! $leagues ) {
		return null;
	}
	$in  = implode( ',', array_map( function ( $s ) use ( $wpdb ) {
		return $wpdb->prepare( '%s', $s );
	}, $leagues ) );
	$evs = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, sport, league_slug, league_name, home, away, start, odds FROM ' . bnc_odds_table() . " WHERE status = 'pending' AND league_slug IN ({$in}) AND start > %s AND start < %s ORDER BY start ASC LIMIT 80", gmdate( 'Y-m-d H:i:s', time() + 30 * MINUTE_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() + 3 * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$best = null;
	foreach ( $evs as $ev ) {
		if ( in_array( (int) $ev['id'], $esclusi, true ) ) {
			continue;
		}
		$odds = json_decode( (string) $ev['odds'], true );
		if ( empty( $odds[ $api ] ) ) {
			continue;
		}
		foreach ( array( '1x2' => array( '1', 'X', '2' ), 'dc' => array( '1X', 'X2', '12' ) ) as $mk => $outs ) {
			foreach ( $outs as $o ) {
				$q = bnc_odds_price( $odds[ $api ], $mk, $o );
				if ( $q >= $qmin && ( ! $best || $q < $best['q'] ) ) {
					$best = array( 'ev' => $ev, 'mk' => $mk, 'es' => $o, 'q' => $q, 'odds' => $odds );
				}
			}
		}
	}
	if ( ! $best ) {
		return null;
	}
	$ev  = $best['ev'];
	$all = array();
	foreach ( $books as $name => $op ) {
		$q = ! empty( $best['odds'][ $name ] ) ? bnc_odds_price( $best['odds'][ $name ], $best['mk'], $best['es'] ) : 0;
		if ( $q > 1 ) {
			$all[ bnc_odds_book_label( $op['name'] ) ] = round( $q, 2 );
		}
	}
	$attrs = bnc_sch_op_attrs( $books[ $api ] );
	$get   = function ( $k ) use ( $attrs ) {
		return preg_match( '/data-' . $k . '="([^"]*)"/', $attrs, $m ) ? html_entity_decode( $m[1] ) : '';
	};
	return array(
		'ev' => (int) $ev['id'],
		'es' => $best['es'],
		'q'  => round( $best['q'], 2 ),
		'b'  => $book_label,
		'm'  => bnc_odds_team( $ev['home'] ) . ' – ' . bnc_odds_team( $ev['away'] ),
		'u'  => function_exists( 'bnc_ev_url' ) ? bnc_ev_url( $ev ) : '',
		't'  => strtotime( $ev['start'] . ' UTC' ),
		'g'  => $get( 'g' ),
		'gb' => false !== strpos( $attrs, 'data-gb' ) ? 1 : 0,
		'l'  => $get( 'l' ),
		'a'  => count( $all ) > 1 ? $all : null,
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/schedina/suggerisci', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'b' => array( 'type' => 'string', 'required' => true ),
			'q' => array( 'type' => 'number', 'default' => 1.25 ),
			'x' => array( 'type' => 'string', 'default' => '' ),
		),
		'callback'            => function ( $req ) {
			$x   = array_filter( array_map( 'intval', explode( ',', (string) $req['x'] ) ) );
			$res = rest_ensure_response( array( 'e' => bnc_sch_suggerisci( sanitize_text_field( (string) $req['b'] ), max( 1.01, min( 3, (float) $req['q'] ) ), array_slice( $x, 0, 30 ) ) ) );
			$res->header( 'Cache-Control', 'public, max-age=120' );
			return $res;
		},
	) );
} );

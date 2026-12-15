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
	wp_add_inline_script( 'betnero-schedina', 'window.bnsBooks=' . wp_json_encode( $map ) . ';window.bnsCheck=' . wp_json_encode( rest_url( 'betnero/v1/schedina/check' ) ) . ';', 'before' );
} );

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

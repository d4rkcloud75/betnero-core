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
} );

/**
 * Pulsante "+" per aggiungere un esito alla schedina.
 * $ev: riga partita (id, home, away, start, league_name, sport, league_slug); $es: 1, X o 2; $book: nome da mostrare.
 */
function bnc_sch_btn( $ev, $es, $quota, $book ) {
	if ( $quota <= 1 || empty( $ev['id'] ) ) {
		return '';
	}
	$m = bnc_odds_team( $ev['home'] ) . ' – ' . bnc_odds_team( $ev['away'] );
	$u = function_exists( 'bnc_ev_url' ) && ! empty( $ev['league_slug'] ) ? bnc_ev_url( $ev ) : '';
	return '<button type="button" class="bns-add" aria-label="' . esc_attr( 'Aggiungi alla schedina: ' . $m . ', ' . $es ) . '"'
		. ' data-ev="' . (int) $ev['id'] . '" data-es="' . esc_attr( $es ) . '" data-q="' . esc_attr( round( (float) $quota, 2 ) ) . '"'
		. ' data-b="' . esc_attr( $book ) . '" data-m="' . esc_attr( $m ) . '" data-u="' . esc_url( $u ) . '"'
		. ' data-t="' . esc_attr( strtotime( $ev['start'] . ' UTC' ) ) . '">+</button>';
}

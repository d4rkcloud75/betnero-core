<?php
/**
 * 0.9.299 (Andrea): avviso in wp-admin quando il fornitore manda un torneo importante che il robots.txt tiene chiuso,
 * perche' e' nuovo o perche' gli hanno cambiato nome. Resta finche' la riga non viene corretta o non si preme "Ignora".
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Tornei importanti chiusi tra quelli in arrivo: slug => sport, league_name, n, url. Le righe hanno sport, league_slug, league_name, n. */
function bnc_tornei_chiusi( $righe ) {
	$forti = array( // shortcut: solo gli sport letti oggi dal fornitore, da allungare quando se ne aggiunge uno
		'calcio' => 'world-cup|european-championship|euro-20\d\d|nations-league|uefa-(champions|europa|conference)-league|italy-(serie-a|serie-b|coppa-italia)$|supercoppa',
		'tennis' => 'australian-open|french-open|roland-garros|wimbledon|(^|-)us-open|(^|-)rom[ea](-|$)|atp-finals|davis-cup',
		'basket' => '(^|-)nba$|euroleague|italy-serie-a$|world-cup|eurobasket',
		'volley' => 'world-(championship|cup)|european-championship|euro-?volley|nations-league|champions-league|italy-(superlega|serie-a1-women)$',
	);
	$out = array();
	foreach ( $righe as $r ) {
		$sp   = bnc_ev_sport_slug( $r );
		$nome = sanitize_title( (string) $r['league_name'] );
		$url  = home_url( '/' . BNC_EV_ROOT . '/' . $sp . '/' . bnc_ev_league_slug( $r ) . '/' );
		if ( isset( $forti[ $sp ] ) && preg_match( '/' . $forti[ $sp ] . '/', $nome )
			&& ! preg_match( '/qualif|(^|-)(u|under-)\d\d|youth|junior|boys|girls|doubles|challenger|(^|-)itf(-|$)|(^|-)srl(-|$)|friendl' . ( in_array( $sp, array( 'calcio', 'basket' ), true ) ? '|women' : '' ) . '/', $nome )
			&& ! bnc_seo_lega_ok( $r['league_slug'], $url ) ) {
			$out[ $r['league_slug'] ] = array( 'sport' => $sp, 'league_name' => $r['league_name'], 'n' => (int) $r['n'], 'url' => $url );
		}
	}
	return $out;
}

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_GET['bnc_torneo_ignora'], $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'bnc_torneo' ) ) {
		update_option( 'bnc_tornei_ignorati', array_unique( array_merge( (array) get_option( 'bnc_tornei_ignorati', array() ), array( sanitize_text_field( wp_unslash( $_GET['bnc_torneo_ignora'] ) ) ) ) ), false );
	}
	$righe = get_transient( 'bnc_tornei_righe' );
	if ( ! is_array( $righe ) ) {
		global $wpdb;
		$righe = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT sport, league_slug, MAX(league_name) AS league_name, COUNT(*) AS n FROM ' . bnc_odds_table() . " WHERE start >= %s AND status NOT IN ('cancelled','calendario') GROUP BY sport, league_slug", gmdate( 'Y-m-d H:i:s' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		set_transient( 'bnc_tornei_righe', $righe, HOUR_IN_SECONDS );
	}
	foreach ( array_diff_key( bnc_tornei_chiusi( $righe ), array_flip( (array) get_option( 'bnc_tornei_ignorati', array() ) ) ) as $slug => $t ) {
		echo '<div class="notice notice-warning"><p><strong>Torneo importante chiuso a Google:</strong> ' . esc_html( ucfirst( $t['sport'] ) . ', ' . $t['league_name'] ) . ' (' . (int) $t['n'] . ( 1 === $t['n'] ? ' partita' : ' partite' ) . '). Il robots.txt non ha una riga per <code>' . esc_html( wp_parse_url( $t['url'], PHP_URL_PATH ) ) . '</code>. <a href="' . esc_url( wp_nonce_url( add_query_arg( 'bnc_torneo_ignora', rawurlencode( $slug ), admin_url() ), 'bnc_torneo' ) ) . '">Ignora</a></p></div>';
	}
} );

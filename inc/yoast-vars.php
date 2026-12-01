<?php
/**
 * Variabili di Yoast per gli articoli pronostico (0.9.37, richiesta di Andrea del 30/11).
 *
 * Title e description si compilano da soli con i dati della partita collegata all'articolo
 * (riquadro Quote, campo _bn_quote_evento). Andrea scrive i modelli in Yoast usando queste
 * variabili; se un articolo ha title o description scritti a mano, vince quello di Yoast.
 * Articolo non collegato o partita non trovata: ogni variabile e' vuota.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Variabile => descrizione mostrata da Yoast. */
function bnc_yoast_vars() {
	return array(
		'bn_casa'       => 'Squadra di casa della partita collegata',
		'bn_ospite'     => 'Squadra ospite della partita collegata',
		'bn_partita'    => 'Partita collegata, es. Juventus-Milan',
		'bn_torneo'     => 'Campionato della partita collegata, es. Serie A',
		'bn_sport'      => 'Sport della partita collegata, es. Calcio',
		'bn_data'       => 'Data della partita collegata, es. 6 dicembre 2026',
		'bn_ora'        => 'Ora d\'inizio della partita collegata, es. 20:45',
		'bn_pronostico' => 'Pronostico scelto nel riquadro Quote, es. Doppia chance: X2',
	);
}

/** Valori delle variabili per un articolo ('' se non collegato a una partita). */
function bnc_yoast_values( $post_id ) {
	static $cache = array();
	$post_id = (int) $post_id;
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$ev_id = $post_id ? (int) get_post_meta( $post_id, '_bn_quote_evento', true ) : 0;
	$ev    = $ev_id && function_exists( 'bnc_odds_event' ) ? bnc_odds_event( $ev_id ) : null;
	$sel   = $post_id ? (string) get_post_meta( $post_id, '_bn_quote_scelta', true ) : '';
	$out   = bnc_yoast_event_values( $ev, $sel );
	$cache[ $post_id ] = $out;
	return $out;
}

/**
 * 0.9.41: valori delle variabili da una partita, senza passare da un articolo: serve a
 * Operatori > Pronostici per scrivere titolo e campi di Yoast al momento del salvataggio.
 * $ev = riga di bnc_odds_event(), $sel = "mercato:esito" ('' se nessuno).
 */
function bnc_yoast_event_values( $ev, $sel = '' ) {
	$out = array_fill_keys( array_keys( bnc_yoast_vars() ), '' );
	if ( ! $ev ) {
		return $out;
	}
	$ts                 = strtotime( $ev['start'] . ' UTC' );
	$sport              = (string) $ev['sport'];
	$out['bn_casa']     = bnc_odds_team( $ev['home'] );
	$out['bn_ospite']   = bnc_odds_team( $ev['away'] );
	$out['bn_partita']  = $out['bn_casa'] . '-' . $out['bn_ospite'];
	$out['bn_torneo']   = bnc_odds_league_label( $ev['league_name'] );
	$out['bn_sport']    = function_exists( 'bnc_sport_label' ) ? bnc_sport_label( $sport ) : ( ( '' === $sport || 'football' === $sport ) ? 'Calcio' : ucfirst( $sport ) ); // 0.9.46: nomi italiani degli sport
	$out['bn_data']     = $ts ? wp_date( 'j F Y', $ts ) : '';
	$out['bn_ora']      = $ts ? wp_date( 'H:i', $ts ) : '';
	$sel                = (string) $sel;
	if ( '' !== $sel && function_exists( 'bnc_odds_markets' ) ) {
		list( $mk, $o ) = array_pad( explode( ':', $sel, 2 ), 2, '' );
		$m              = bnc_odds_markets();
		if ( isset( $m[ $mk ]['out'][ $o ] ) ) {
			$out['bn_pronostico'] = $m[ $mk ]['label'] . ': ' . $m[ $mk ]['out'][ $o ];
		}
	}
	return $out;
}

add_action( 'wpseo_register_extra_replacements', function () {
	if ( ! function_exists( 'wpseo_register_var_replacement' ) ) {
		return;
	}
	foreach ( bnc_yoast_vars() as $var => $help ) {
		wpseo_register_var_replacement(
			$var,
			function ( $v, $args ) {
				$id = ( is_object( $args ) && ! empty( $args->ID ) ) ? (int) $args->ID : (int) get_queried_object_id();
				$vals = bnc_yoast_values( $id );
				return isset( $vals[ $v ] ) ? $vals[ $v ] : '';
			},
			'advanced',
			$help
		);
	}
} );

/* Elenco delle variabili in Operatori > Quote, con un esempio di modello. */
add_action( 'bnc_odds_page_after', function () {
	echo '<h2>Variabili per Yoast</h2><p>Da usare nei modelli di title e description di Yoast (Yoast SEO › Impostazioni › Tipi di contenuto › Articoli). Valgono negli articoli collegati a una partita; negli altri restano vuote.</p><table class="widefat striped" style="max-width:900px"><tbody>';
	foreach ( bnc_yoast_vars() as $var => $help ) {
		echo '<tr><th style="width:240px"><code>%%' . esc_html( $var ) . '%%</code></th><td>' . esc_html( $help ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<p><strong>Esempio</strong><br>Title: <code>Pronostico %%bn_partita%%: quote e analisi | %%bn_torneo%%</code><br>Description: <code>Leggi il pronostico gratuito di %%bn_casa%% - %%bn_ospite%% valido per %%bn_torneo%% del %%bn_data%%. Analisi, statistiche e migliori quote su Betnero.</code></p>';
} );

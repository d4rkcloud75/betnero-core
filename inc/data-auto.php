<?php
/**
 * Data automatica (0.9.114, richiesta di Francesco del 10/12).
 *
 * Nel titolo, nel testo, nei blocchi e nei campi di Yoast si scrive [mese] e [anno]:
 * sul sito diventano il mese e l'anno correnti, es. "Dicembre" e "2026".
 * La sostituzione avviene sull'HTML finale della pagina, cosi' vale ovunque
 * (H1, <title>, meta description, Open Graph, dati strutturati) con un solo filtro.
 * L'URL non cambia: lo slug resta quello salvato. In bacheca si vedono i segnaposto.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Segnaposto => valore di oggi; anche nella forma codificata degli URL di condivisione. */
function bnc_data_auto_map() {
	$mese = ucfirst( wp_date( 'F' ) );
	$anno = wp_date( 'Y' );
	return array(
		'[mese]'     => $mese,
		'[anno]'     => $anno,
		'%5Bmese%5D' => rawurlencode( $mese ),
		'%5Banno%5D' => $anno,
	);
}

function bnc_data_auto( $html ) {
	return strtr( $html, bnc_data_auto_map() );
}

add_action( 'template_redirect', function () {
	if ( is_admin() ) {
		return;
	}
	ob_start( 'bnc_data_auto' );
}, 0 );

// Le pagine in cache hanno il mese vecchio: al cambio di mese si svuota la cache.
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'bnc_data_auto_check' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'bnc_data_auto_check' );
	}
} );

add_action( 'bnc_data_auto_check', function () {
	$ora  = wp_date( 'Ym' );
	$prec = get_option( 'bnc_data_auto_mese' );
	if ( $prec !== $ora ) {
		update_option( 'bnc_data_auto_mese', $ora, false );
		if ( $prec ) { // al primo giro dopo l'installazione si salva solo il mese
			bnc_schedule_page_cache_purge();
		}
	}
} );

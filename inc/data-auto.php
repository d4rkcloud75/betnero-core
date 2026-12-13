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

// 0.9.131: priorita' massima, cosi' il nostro buffer sta dentro quello di Velox e la copia in cache ha gia' le date (prima Velox salvava [mese] [anno]).
add_action( 'template_redirect', function () {
	if ( is_admin() ) {
		return;
	}
	ob_start( 'bnc_data_auto' );
}, PHP_INT_MAX );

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

/**
 * 0.9.115: nel database c'e' scritto [mese] [anno], non "Dicembre 2026". Nella ricerca del sito
 * una parola uguale al mese o all'anno corrente trova anche il segnaposto.
 * Si interviene solo se una parola coincide; altrimenti resta la ricerca di WordPress.
 */
add_filter( 'posts_search', function ( $search, $query ) {
	global $wpdb;
	if ( '' === $search || is_admin() || ! $query->is_main_query() || ! empty( $query->query_vars['sentence'] ) ) {
		return $search;
	}
	$terms = (array) ( $query->query_vars['search_terms'] ?? array() );
	$extra = array(
		mb_strtolower( wp_date( 'F' ) ) => '[mese]',
		wp_date( 'Y' )                  => '[anno]',
	);
	$hit = false;
	foreach ( $terms as $t ) {
		if ( '-' === substr( $t, 0, 1 ) ) {
			return $search; // con le parole escluse si lascia fare a WordPress
		}
		$hit = $hit || isset( $extra[ mb_strtolower( $t ) ] );
	}
	if ( ! $hit ) {
		return $search;
	}
	$and = array();
	foreach ( $terms as $t ) {
		$needles = array( $t );
		if ( isset( $extra[ mb_strtolower( $t ) ] ) ) {
			$needles[] = $extra[ mb_strtolower( $t ) ];
		}
		$or = array();
		foreach ( $needles as $n ) {
			$like = '%' . $wpdb->esc_like( $n ) . '%';
			$or[] = $wpdb->prepare( "({$wpdb->posts}.post_title LIKE %s) OR ({$wpdb->posts}.post_excerpt LIKE %s) OR ({$wpdb->posts}.post_content LIKE %s)", $like, $like, $like );
		}
		$and[] = '(' . implode( ' OR ', $or ) . ')';
	}
	$search = ' AND (' . implode( ' AND ', $and ) . ')';
	if ( ! is_user_logged_in() ) {
		$search .= " AND ({$wpdb->posts}.post_password = '')";
	}
	return $search;
}, 10, 2 );

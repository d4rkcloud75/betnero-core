<?php
/**
 * Lettura degli operatori per tabelle, toplist, schede e barra.
 *
 * Fonte: gli "Operatori" di questo plugin.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Operatori di un tipo, nell'ordine delle tabelle.
 *
 * @param string $type casino|scommesse.
 * @param bool   $only_table Solo quelli con "Mostra in tabelle" attivo.
 * @return array[]
 */
function bnc_operators( $type, $only_table = true ) {
	static $cache = array();
	$type = 'scommesse' === $type ? 'scommesse' : 'casino';
	$ck   = $type . ( $only_table ? '1' : '0' );
	if ( isset( $cache[ $ck ] ) ) {
		return $cache[ $ck ];
	}
	$posts = get_posts( array(
		'post_type'        => BNC_POST_TYPE,
		'post_status'      => 'publish',
		'numberposts'      => 100,
		'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'meta_key'         => '_bn_tipo', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'       => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
		'suppress_filters' => false,
	) );
	$ops = array();
	foreach ( $posts as $p ) {
		if ( $only_table && '1' !== (string) bnc_get( $p->ID, 'in_tabella' ) ) {
			continue;
		}
		$ops[] = bnc_operator( $p->ID );
	}
	$cache[ $ck ] = $ops;
	return $ops;
}

/**
 * Un operatore in forma normalizzata.
 */
function bnc_operator( $post_id ) {
	$post_id = (int) $post_id;
	$tipo    = bnc_tipo( $post_id );
	$logo_id = (int) bnc_get( $post_id, 'logo' );
	$review  = (int) bnc_get( $post_id, 'review_page' );
	$review_url = $review ? get_permalink( $review ) : (string) bnc_get( $post_id, 'review_url' );
	return array(
		'id'         => $post_id,
		'tipo'       => $tipo,
		'name'       => get_the_title( $post_id ),
		'logo_id'    => $logo_id,
		'logo_url'   => $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'medium' ) : (string) get_post_meta( $post_id, '_bn_logo_src', true ),
		'bonus'      => (string) bnc_get( $post_id, 'bonus' ),
		'nd'         => (string) bnc_get( $post_id, 'senza_deposito' ),
		'spid'       => (string) bnc_get( $post_id, 'spid' ),
		'multipla'   => (string) bnc_get( $post_id, 'multipla' ),
		'rating'     => (string) bnc_get( $post_id, 'rating' ),
		'go_url'     => (string) bnc_get( $post_id, 'link' ),
		'go_blank'   => '1' === (string) bnc_get( $post_id, 'link_blank' ),
		'review_url' => $review_url ? $review_url : '',
		'review_id'  => $review,
		'parere'     => (string) bnc_get( $post_id, 'parere' ),
		'welcome'    => bnc_get( $post_id, 'welcome' ),
		'tipologia'  => bnc_get( $post_id, 'tipologia' ),
		'pagamenti'  => bnc_get( $post_id, 'pagamenti' ),
		'collegato'  => (int) bnc_get( $post_id, 'collegato' ),
	);
}

/**
 * Operatore legato a una pagina (recensione o barra in basso).
 */
function bnc_operator_for_page( $page_id ) {
	$op = (int) get_post_meta( $page_id, '_bn_operatore', true );
	if ( $op && 'publish' === get_post_status( $op ) ) {
		return $op;
	}
	$found = get_posts( array(
		'post_type'   => BNC_POST_TYPE,
		'post_status' => 'publish',
		'numberposts' => 1,
		'fields'      => 'ids',
		'meta_key'    => '_bn_review_page', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'  => (int) $page_id, // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	return $found ? (int) $found[0] : 0;
}

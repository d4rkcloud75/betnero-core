<?php
/**
 * 0.9.116: una recensione senza immagine in evidenza usa il logo del suo operatore
 * (card del blog e della ricerca, anteprima social di Yoast). Se l'immagine c'e', vince quella.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Id del logo dell'operatore collegato alla pagina (0 se non e' una recensione o non ha logo). */
function bnc_review_logo_id( $page_id ) {
	static $cache = array();
	$page_id = (int) $page_id;
	if ( ! isset( $cache[ $page_id ] ) ) {
		$op                = ( $page_id && 'page' === get_post_type( $page_id ) ) ? bnc_operator_for_page( $page_id ) : 0;
		$cache[ $page_id ] = $op ? (int) bnc_get( $op, 'logo' ) : 0;
	}
	return $cache[ $page_id ];
}

add_filter( 'post_thumbnail_id', function ( $thumb_id, $post ) {
	if ( $thumb_id || is_admin() || ! $post ) {
		return $thumb_id;
	}
	return bnc_review_logo_id( $post->ID ) ?: $thumb_id;
}, 10, 2 );

add_action( 'wpseo_add_opengraph_images', function ( $images ) {
	if ( ! $images->has_images() && is_singular( 'page' ) && bnc_review_logo_id( get_queried_object_id() ) ) {
		$images->add_image_by_id( bnc_review_logo_id( get_queried_object_id() ) );
	}
} );

// Le card ritagliano l'immagine (object-fit: cover): il logo invece va mostrato intero su fondo bianco.
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $att, $size ) {
	$post = get_post();
	if ( $post && ! get_post_meta( $post->ID, '_thumbnail_id', true ) && (int) $att->ID === bnc_review_logo_id( $post->ID ) && isset( $attr['style'] ) ) {
		$attr['style'] .= ';object-fit:contain;background:#fff;padding:6% 12%;box-sizing:border-box';
	}
	return $attr;
}, 10, 3 );

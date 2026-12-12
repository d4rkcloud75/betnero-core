<?php
/**
 * Barre laterali per categoria (0.9.126, richiesta di Francesco del 11/12).
 *
 * - Le barre laterali sono Pattern sincronizzati (Aspetto > Editor > Pattern, o Pattern nel menu
 *   dei blocchi): ci si mette qualsiasi blocco (toplist, banner, Migliori bonus, Partite in evidenza...).
 * - In Articoli > Categorie, campo "Barra laterale": quale pattern usare per gli articoli di quella
 *   categoria e per la pagina della categoria.
 * - Articolo con piu' categorie: vince la categoria principale di Yoast, poi le altre nell'ordine.
 * - Nessuna barra scelta: resta la toplist automatica di [bn_toplist_sidebar], come prima.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Pattern sincronizzati pubblicati: [ id => titolo ]. */
function bnc_sidebar_patterns() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		$out[ $p->ID ] = $p->post_title ? $p->post_title : '(senza titolo) #' . $p->ID;
	}
	return $out;
}

function bnc_sidebar_field( $sel ) {
	$h = '<select name="bnc_sidebar" id="bnc_sidebar"><option value="0">Automatica (toplist di Betnero)</option>';
	foreach ( bnc_sidebar_patterns() as $id => $t ) {
		$h .= '<option value="' . (int) $id . '"' . selected( (int) $sel, (int) $id, false ) . '>' . esc_html( $t ) . '</option>';
	}
	return $h . '</select><p class="description">La barra laterale degli articoli di questa categoria e della pagina della categoria. Le barre si creano come <a href="' . esc_url( admin_url( 'edit.php?post_type=wp_block' ) ) . '">Pattern sincronizzati</a>.</p>';
}

add_action( 'category_add_form_fields', function () {
	echo '<div class="form-field"><label for="bnc_sidebar">Barra laterale</label>' . bnc_sidebar_field( 0 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );
add_action( 'category_edit_form_fields', function ( $term ) {
	echo '<tr class="form-field"><th scope="row"><label for="bnc_sidebar">Barra laterale</label></th><td>' . bnc_sidebar_field( get_term_meta( $term->term_id, 'bnc_sidebar', true ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );
foreach ( array( 'created_category', 'edited_category' ) as $hook ) {
	add_action( $hook, function ( $term_id ) {
		// Il nonce e i permessi li controlla gia' WordPress nel salvataggio della categoria.
		if ( ! isset( $_POST['bnc_sidebar'] ) || ! current_user_can( 'manage_categories' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id = absint( $_POST['bnc_sidebar'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $id && 'wp_block' === get_post_type( $id ) ) {
			update_term_meta( $term_id, 'bnc_sidebar', $id );
		} else {
			delete_term_meta( $term_id, 'bnc_sidebar' );
		}
	} );
}

/** Pattern della barra laterale per la pagina corrente, 0 = automatica. */
function bnc_sidebar_for_page() {
	$terms = array();
	if ( is_category() ) {
		$terms[] = get_queried_object_id();
	} elseif ( is_singular( 'post' ) ) {
		$pid     = get_queried_object_id();
		$primary = (int) get_post_meta( $pid, '_yoast_wpseo_primary_category', true );
		if ( $primary ) {
			$terms[] = $primary;
		}
		$terms = array_merge( $terms, wp_get_post_categories( $pid ) );
	}
	foreach ( array_unique( array_map( 'intval', $terms ) ) as $t ) {
		$id = (int) get_term_meta( $t, 'bnc_sidebar', true );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return $id;
		}
	}
	return 0;
}

/* La sidebar del tema usa [bn_toplist_sidebar]: se la categoria ha una barra scelta, al suo posto va il pattern. */
add_filter( 'pre_do_shortcode_tag', function ( $out, $tag ) {
	if ( 'bn_toplist_sidebar' !== $tag || false !== $out ) {
		return $out;
	}
	$id = bnc_sidebar_for_page();
	return $id ? do_blocks( '<!-- wp:block {"ref":' . $id . '} /-->' ) : $out;
}, 10, 2 );

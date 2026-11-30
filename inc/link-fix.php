<?php
/**
 * Link sbagliati scritti a mano negli articoli (0.8.7, in pulsanti dalla 0.9.36).
 *
 * Nel modello degli articoli pronostico il titolo "Tutti i migliori pronostici sulla serie A"
 * punta a /blog/pronostici.html, che fa un redirect a un singolo articolo. La pagina giusta
 * e' la categoria /blog/pronostici (senza barra finale: con la barra fa un redirect) (richiesta di Andrea del 30/11). Si corregge in uscita,
 * cosi' valgono anche gli articoli gia' pubblicati e quelli nuovi, senza toccare il database.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bnc_fix_links( $content ) {
	if ( false === strpos( $content, '/blog/pronostici.html' ) ) {
		return $content;
	}
	$good = esc_url( home_url( '/blog/pronostici' ) );
	return preg_replace( '#href=(["\'])(?:https?://[^"\']*)?/blog/pronostici\.html\1#i', 'href=$1' . $good . '$1', $content );
}
add_filter( 'the_content', 'bnc_fix_links', 99 );

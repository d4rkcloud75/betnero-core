<?php
/**
 * Google Analytics 4 (0.4.6): lo stesso codice che oggi in produzione arriva
 * dal tema figlio di Hello. Spostato qui perche' con il nuovo tema resti attivo.
 *
 * Per non sporcare le statistiche, il codice esce solo sul dominio di
 * produzione (www.betnero.it): sullo staging non viene stampato.
 * Filtri: "bnc_ga4_id" per cambiare l'ID, "bnc_ga4_enabled" per forzarlo.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bnc_ga4_id() {
	return (string) apply_filters( 'bnc_ga4_id', 'G-XF6XTYQVV7' );
}

function bnc_ga4_enabled() {
	$host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$enabled = in_array( $host, array( 'www.betnero.it', 'betnero.it' ), true );
	if ( is_admin() || is_preview() || is_customize_preview() ) {
		$enabled = false;
	}
	return (bool) apply_filters( 'bnc_ga4_enabled', $enabled );
}

add_action( 'wp_head', function () {
	$id = bnc_ga4_id();
	if ( '' === $id || ! bnc_ga4_enabled() ) {
		return;
	}
	// Se un altro plugin o tema lo stampa gia', non lo ripetiamo.
	if ( did_action( 'bnc_ga4_printed' ) ) {
		return;
	}
	do_action( 'bnc_ga4_printed' );
	// 0.9.109 (GDPR): Google Analytics solo dopo "Accetto" nel banner di Cookie Notice (cookie
	// cookie_notice_accepted=true, anche nelle visite successive); con "Rifiuto" o senza scelta non parte.
	// 0.9.298: con il banner di Betnero vale la sua scelta, e "Rifiuto" dopo "Accetto" ferma Analytics senza ricaricare.
	$si = bnc_cons_on() ? 'bn_consenso=si' : 'cookie_notice_accepted=true';
	echo "<script>(function(){var id='" . esc_js( $id ) . "';function go(){window['ga-disable-'+id]=false;if(window.bncGa){return;}window.bncGa=1;var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id='+id;document.head.appendChild(s);window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments);};gtag('js',new Date());gtag('config',id);}if(/(?:^|;\\s*)" . $si . "/.test(document.cookie)){go();}document.addEventListener('setCookieNotice',function(e){if(e.detail&&'true'===String(e.detail.value)){go();}else{window['ga-disable-'+id]=true;}});})();</script>\n";
}, 5 );

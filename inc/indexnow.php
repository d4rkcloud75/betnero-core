<?php
/**
 * IndexNow (0.9.166, file Miglioramenti di Andrea): avvisa Bing, Yandex e gli altri motori IndexNow
 * appena compare un indirizzo nuovo.
 *
 * - Ogni ora: gli indirizzi di eventi-sitemap.xml non ancora inviati (stesse regole della sitemap,
 *   quindi solo campionati in Allow nel robots.txt).
 * - Articoli e pagine: quando vengono pubblicati o aggiornati.
 * La chiave e' servita su /<chiave>.txt, come chiede il protocollo.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bnc_indexnow_key() {
	$k = (string) get_option( 'bnc_indexnow_key', '' );
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $k ) ) {
		$k = md5( wp_generate_password( 32, true, true ) );
		update_option( 'bnc_indexnow_key', $k, false );
	}
	return $k;
}

// File della chiave: /<chiave>.txt
add_action( 'parse_request', function () {
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( preg_match( '/^[a-f0-9]{32}\.txt$/', $path ) && $path === bnc_indexnow_key() . '.txt' ) {
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo bnc_indexnow_key(); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}, 0 );

/** Invia fino a 10.000 indirizzi. Restituisce il codice HTTP (200/202 = ricevuti) o il messaggio d'errore. */
function bnc_indexnow_send( $urls ) {
	$urls = array_values( array_unique( array_filter( (array) $urls ) ) );
	if ( ! $urls ) {
		return 0;
	}
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$res  = wp_remote_post( 'https://api.indexnow.org/indexnow', array(
		'timeout' => 20,
		'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
		'body'    => wp_json_encode( array(
			'host'        => $host,
			'key'         => bnc_indexnow_key(),
			'keyLocation' => home_url( '/' . bnc_indexnow_key() . '.txt' ),
			'urlList'     => array_slice( $urls, 0, 10000 ),
		) ),
	) );
	$code = is_wp_error( $res ) ? $res->get_error_message() : (int) wp_remote_retrieve_response_code( $res );
	$log  = (array) get_option( 'bnc_indexnow_log', array() );
	array_unshift( $log, array( 'quando' => current_time( 'mysql' ), 'indirizzi' => count( $urls ), 'esito' => $code, 'risposta' => is_wp_error( $res ) ? '' : substr( wp_strip_all_tags( (string) wp_remote_retrieve_body( $res ) ), 0, 500 ), 'esempio' => $urls[0] ) ); // 0.9.167: anche il messaggio di IndexNow
	update_option( 'bnc_indexnow_log', array_slice( $log, 0, 20 ), false );
	return $code;
}

/** Indirizzi della sitemap eventi non ancora inviati. */
function bnc_indexnow_sitemap_run() {
	if ( ! function_exists( 'bnc_sitemap_eventi_urls' ) ) {
		return;
	}
	$now  = array_keys( bnc_sitemap_eventi_urls() );
	$sent = (array) get_option( 'bnc_indexnow_sent', array() );
	$new  = array();
	$keep = array();
	foreach ( $now as $u ) {
		$h = md5( $u );
		$keep[ $h ] = 1;
		if ( ! isset( $sent[ $h ] ) ) {
			$new[] = $u;
		}
	}
	if ( $new ) {
		$code = bnc_indexnow_send( $new );
		if ( in_array( $code, array( 200, 202 ), true ) ) {
			update_option( 'bnc_indexnow_sent', $keep, false ); // solo gli indirizzi ancora in sitemap
		}
	}
}
add_action( 'bnc_indexnow_check', 'bnc_indexnow_sitemap_run' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'bnc_indexnow_check' ) ) {
		wp_schedule_event( time() + 600, 'hourly', 'bnc_indexnow_check' );
	}
} );

// Articoli e pagine pubblicati o aggiornati (non le bozze, non le revisioni).
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || wp_is_post_revision( $post ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	$id = (int) $post->ID;
	add_action( 'shutdown', function () use ( $id ) {
		static $done = array();
		if ( isset( $done[ $id ] ) || 'noindex' === get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			return;
		}
		$done[ $id ] = 1;
		// 0.9.179: l'editor salva in due richieste e i salvataggi ravvicinati sono frequenti: stesso indirizzo al massimo ogni 10 minuti
		$url  = get_permalink( $id );
		$lock = 'bnc_inow_' . md5( (string) $url );
		if ( ! $url || get_transient( $lock ) ) {
			return;
		}
		set_transient( $lock, 1, 10 * MINUTE_IN_SECONDS );
		bnc_indexnow_send( array( $url ) );
	} );
}, 10, 3 );

// Stato per gli amministratori: GET /wp-json/betnero/v1/seo/indexnow (con ?invia=1 lancia subito il controllo della sitemap).
add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/seo/indexnow', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( $req ) {
			if ( $req['invia'] ) {
				bnc_indexnow_sitemap_run();
			}
			return array(
				'chiave'  => home_url( '/' . bnc_indexnow_key() . '.txt' ),
				'inviati' => count( (array) get_option( 'bnc_indexnow_sent', array() ) ),
				'invii'   => get_option( 'bnc_indexnow_log', array() ),
			);
		},
	) );
} );

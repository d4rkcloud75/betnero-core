<?php
/**
 * Radar, calcoli (0.9.120).
 *
 * Per ogni partita in arrivo dei campionati del Radar e per ogni esito 1X2:
 * - media attuale e quota massima tra i bookmaker mostrati;
 * - apertura media (prima quota salvata nello storico per ogni bookmaker) e calo %;
 * - quota reale senza margine (probabilita' implicite normalizzate) e valore % della quota massima;
 * - bookmaker in ritardo: con calo oltre la soglia, il bookmaker fermo da piu' ore con la quota piu' alta.
 * Cache per campionato in un transient, rigenerata a fine sync.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Soglie dei segnali in %, modificabili con il filtro. */
function bnc_radar_soglie() {
	return (array) apply_filters( 'bnc_radar_soglie', array(
		'calo'    => 5,  // calo della media dall'apertura
		'crollo'  => 10, // crollo forte
		'valore'  => 2,  // quota massima sopra la quota reale
		'ritardo' => 1,  // ore minime senza variazioni per il bookmaker in ritardo
	) );
}

/**
 * Calcoli di una partita. $now e $open: [ book => [ esito => quota ] ]; $last_ts: [ book => [ esito => timestamp ultima variazione ] ].
 * Separata dalle query per poterla provare da sola.
 */
function bnc_radar_calcola( $now, $open, $last_ts, $time ) {
	$sog = bnc_radar_soglie();
	$avg = array();
	foreach ( array( '1', 'X', '2' ) as $e ) {
		$v = array();
		foreach ( $now as $b => $q ) {
			if ( ! empty( $q[ $e ] ) ) {
				$v[ $b ] = (float) $q[ $e ];
			}
		}
		if ( ! $v ) {
			return null; // serve l'1X2 completo per la quota reale
		}
		$avg[ $e ] = $v;
	}
	$inv = 0;
	foreach ( $avg as $v ) {
		$inv += 1 / ( array_sum( $v ) / count( $v ) );
	}
	$out     = array();
	$segnali = array();
	foreach ( $avg as $e => $v ) {
		$media = array_sum( $v ) / count( $v );
		$reale = $media * $inv; // = 1 / probabilita' normalizzata
		arsort( $v );
		$max_b = key( $v );
		$ap    = array();
		foreach ( $open as $b => $q ) {
			if ( ! empty( $q[ $e ] ) && isset( $v[ $b ] ) ) {
				$ap[] = (float) $q[ $e ];
			}
		}
		$apertura = $ap ? array_sum( $ap ) / count( $ap ) : 0;
		$calo     = $apertura ? ( $media - $apertura ) / $apertura * 100 : 0;
		$valore   = ( $v[ $max_b ] / $reale - 1 ) * 100;
		$ritardo  = null;
		if ( -$calo >= $sog['calo'] ) {
			foreach ( $v as $b => $q ) { // dalla quota piu' alta
				$ore = isset( $last_ts[ $b ][ $e ] ) ? ( $time - $last_ts[ $b ][ $e ] ) / HOUR_IN_SECONDS : 0;
				if ( $q > $media && $ore >= $sog['ritardo'] ) {
					$ritardo = array( 'book' => $b, 'quota' => $q, 'ore' => round( $ore, 1 ) );
					break;
				}
			}
		}
		$out[ $e ] = array(
			'media'    => round( $media, 2 ),
			'apertura' => round( $apertura, 2 ),
			'calo'     => round( $calo, 1 ),
			'reale'    => round( $reale, 2 ),
			'max'      => round( $v[ $max_b ], 2 ),
			'max_book' => $max_b,
			'valore'   => round( $valore, 1 ),
			'ritardo'  => $ritardo,
		);
		if ( -$calo >= $sog['crollo'] ) {
			$segnali['crollo'] = 1;
		}
		if ( -$calo >= $sog['calo'] ) {
			$segnali['calo'] = 1;
		}
		if ( $valore >= $sog['valore'] ) {
			$segnali['valore'] = 1;
		}
	}
	return array( 'esiti' => $out, 'segnali' => array_keys( $segnali ) );
}

/** Dati del Radar di un campionato (slug locale, es. italy-serie-a). */
function bnc_radar_dati( $slug, $fresh = false ) {
	$key = 'bnc_radar_' . md5( $slug );
	if ( ! $fresh ) {
		$c = get_transient( $key );
		if ( is_array( $c ) ) {
			return $c;
		}
	}
	global $wpdb;
	$books = array_keys( bnc_odds_shown_books() );
	$evs   = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, home, away, start, odds FROM ' . bnc_odds_table() . " WHERE league_slug = %s AND status = 'pending' AND start > %s ORDER BY start ASC LIMIT 80", $slug, gmdate( 'Y-m-d H:i:s' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$open  = array();
	$ts    = array();
	if ( $evs ) {
		$ids = implode( ',', array_map( 'intval', wp_list_pluck( $evs, 'id' ) ) );
		foreach ( (array) $wpdb->get_results( 'SELECT ev, book, esito, quota, ts FROM ' . bnc_storico_table() . " WHERE ev IN ({$ids}) ORDER BY id ASC", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			if ( ! isset( $open[ $r['ev'] ][ $r['book'] ][ $r['esito'] ] ) ) {
				$open[ $r['ev'] ][ $r['book'] ][ $r['esito'] ] = (float) $r['quota'];
			}
			$ts[ $r['ev'] ][ $r['book'] ][ $r['esito'] ] = strtotime( $r['ts'] . ' UTC' );
		}
	}
	$out  = array();
	$time = time();
	foreach ( $evs as $ev ) {
		$odds = json_decode( (string) $ev['odds'], true );
		$now  = array();
		foreach ( $books as $b ) {
			if ( ! empty( $odds[ $b ] ) ) {
				foreach ( array( '1', 'X', '2' ) as $e ) {
					$q = bnc_odds_price( $odds[ $b ], '1x2', $e );
					if ( $q > 1 ) {
						$now[ $b ][ $e ] = $q;
					}
				}
			}
		}
		$id = (int) $ev['id'];
		$c  = bnc_radar_calcola( $now, isset( $open[ $id ] ) ? $open[ $id ] : array(), isset( $ts[ $id ] ) ? $ts[ $id ] : array(), $time );
		if ( $c ) {
			$out[] = array( 'ev' => $id, 'home' => $ev['home'], 'away' => $ev['away'], 'start' => $ev['start'] ) + $c;
		}
	}
	// Prima le partite con il calo piu' forte.
	usort( $out, function ( $a, $b ) {
		return min( wp_list_pluck( $a['esiti'], 'calo' ) ) <=> min( wp_list_pluck( $b['esiti'], 'calo' ) );
	} );
	set_transient( $key, $out, HOUR_IN_SECONDS );
	return $out;
}

/** Chiamata a fine sync: rigenera la cache di tutti i campionati del Radar. */
function bnc_radar_rigenera() {
	foreach ( bnc_storico_leagues() as $slug ) {
		bnc_radar_dati( $slug, true );
	}
}

/* Controllo per gli amministratori: /wp-json/betnero/v1/radar/dati?campionato=italy-serie-a */
add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/radar/dati', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( $req ) {
			$slug = sanitize_title( (string) $req['campionato'] );
			if ( ! $slug ) {
				return array( 'campionati' => bnc_storico_leagues() );
			}
			return bnc_radar_dati( $slug );
		},
	) );
} );

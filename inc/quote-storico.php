<?php
/**
 * Storico quote per il Radar (0.9.119).
 *
 * - Solo 1X2 e solo i campionati del Radar (di base i campionati di calcio spuntati in Operatori > Quote).
 * - Si salva dentro lo sync esistente ogni 10 minuti, nessuna richiesta in piu' a odds-api.io.
 * - Una riga solo quando la quota di un bookmaker cambia: la prima riga e' la quota di apertura.
 * - 3 giorni dopo l'inizio della partita le righe si cancellano e resta una sintesi per partita
 *   (apertura e chiusura media per esito, numero di variazioni) nella tabella {prefix}bnc_quote_sintesi.
 *
 * 0.9.249: gli altri mercati e gli altri campionati stanno in {prefix}bnc_quote_linee, una riga per partita (JSON).
 * Servono solo al grafico del popup: il Radar non li legge. Nessuna richiesta in piu' neanche qui.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BNC_STORICO_DB', '3' ); // 0.9.188: esito varchar(5) per i mercati del Radar

function bnc_storico_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_quote_storico';
}
function bnc_storico_sintesi_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_quote_sintesi';
}

function bnc_linee_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_quote_linee';
}

add_action( 'plugins_loaded', function () {
	if ( get_option( 'bnc_storico_db' ) === BNC_STORICO_DB ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . bnc_storico_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ev bigint(20) unsigned NOT NULL,
		book varchar(60) NOT NULL DEFAULT '',
		esito varchar(5) NOT NULL DEFAULT '',
		quota decimal(7,2) NOT NULL DEFAULT 0,
		ts datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY ev (ev,book,esito)
	) {$c};" );
	dbDelta( 'CREATE TABLE ' . bnc_storico_sintesi_table() . " (
		ev bigint(20) unsigned NOT NULL,
		league_slug varchar(160) NOT NULL DEFAULT '',
		home varchar(190) NOT NULL DEFAULT '',
		away varchar(190) NOT NULL DEFAULT '',
		start datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		score varchar(20) NOT NULL DEFAULT '',
		sintesi text NULL,
		PRIMARY KEY  (ev),
		KEY start (start)
	) {$c};" );
	dbDelta( 'CREATE TABLE ' . bnc_linee_table() . " (
		ev bigint(20) unsigned NOT NULL,
		dati longtext NOT NULL,
		PRIMARY KEY  (ev)
	) {$c};" );
	update_option( 'bnc_storico_db', BNC_STORICO_DB, false );
} );

/** Campionati del Radar: di base i campionati di calcio spuntati in Operatori > Quote. */
function bnc_storico_leagues() {
	$out = array();
	foreach ( (array) bnc_odds_settings()['leagues'] as $v ) {
		list( $sp, $slug ) = bnc_odds_league_parts( $v );
		if ( 'football' === $sp ) {
			$out[] = $slug;
		}
	}
	return (array) apply_filters( 'bnc_storico_leagues', $out );
}

/**
 * Chiamata dallo sync dopo aver salvato le quote di una partita.
 * $books = elenco bookmaker come arriva da odds-api.io (nome => mercati).
 */
function bnc_storico_save( $ev_id, $books ) {
	static $radar = null;
	global $wpdb;
	if ( null === $radar ) {
		$radar  = array();
		$leagues = bnc_storico_leagues();
		if ( $leagues ) {
			$in    = implode( ',', array_map( function ( $s ) use ( $wpdb ) {
				return $wpdb->prepare( '%s', $s );
			}, $leagues ) );
			$radar = array_flip( array_map( 'intval', (array) $wpdb->get_col( 'SELECT id FROM ' . bnc_odds_table() . " WHERE league_slug IN ({$in})" ) ) ); // phpcs:ignore WordPress.DB
		}
	}
	$ev_id = (int) $ev_id;
	if ( ! isset( $radar[ $ev_id ] ) || ! is_array( $books ) ) {
		return 0;
	}
	$t    = bnc_storico_table();
	$last = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT book, esito, quota FROM {$t} WHERE ev = %d ORDER BY id ASC", $ev_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
		$last[ $r['book'] . '|' . $r['esito'] ] = (float) $r['quota'];
	}
	$now = current_time( 'mysql', true );
	$n   = 0;
	foreach ( $books as $book => $markets ) {
		foreach ( bnc_radar_quote_book( $markets ) as $out => $q ) { // 0.9.188: tutti i mercati del Radar
			$q = round( $q, 2 );
			$k = $book . '|' . $out;
			if ( isset( $last[ $k ] ) && abs( $last[ $k ] - $q ) < 0.001 ) {
				continue;
			}
			$wpdb->insert( $t, array( 'ev' => $ev_id, 'book' => substr( (string) $book, 0, 60 ), 'esito' => (string) $out, 'quota' => $q, 'ts' => $now ) ); // phpcs:ignore WordPress.DB
			$n++;
		}
	}
	return $n;
}

/**
 * Sintesi di una partita dallo storico: per esito media di apertura (prima quota di ogni
 * bookmaker), media di chiusura (ultima quota), calo % e numero di variazioni.
 */
function bnc_storico_sintesi( $ev_id ) {
	global $wpdb;
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT book, esito, quota FROM ' . bnc_storico_table() . ' WHERE ev = %d ORDER BY id ASC', (int) $ev_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$open = array();
	$last = array();
	$var  = array();
	foreach ( $rows as $r ) {
		$e = $r['esito'];
		if ( ! isset( $open[ $e ][ $r['book'] ] ) ) {
			$open[ $e ][ $r['book'] ] = (float) $r['quota'];
		} else {
			$var[ $e ] = ( isset( $var[ $e ] ) ? $var[ $e ] : 0 ) + 1;
		}
		$last[ $e ][ $r['book'] ] = (float) $r['quota'];
	}
	$out = array();
	foreach ( $open as $e => $o ) {
		$a         = array_sum( $o ) / count( $o );
		$c         = array_sum( $last[ $e ] ) / count( $last[ $e ] );
		$out[ $e ] = array(
			'apertura'   => round( $a, 2 ),
			'chiusura'   => round( $c, 2 ),
			'calo'       => round( ( $c - $a ) / $a * 100, 1 ),
			'variazioni' => isset( $var[ $e ] ) ? $var[ $e ] : 0,
		);
	}
	return $out;
}

/**
 * 0.9.249: aggiunge alla storia le quote cambiate. $storia: [ esito => [ bookmaker => [ ts, quota, ts, quota... ] ] ];
 * $tabelle da bnc_match_tables(). Ritorna la storia nuova (uguale a prima se non e' cambiato niente).
 */
function bnc_linee_aggiungi( $storia, $tabelle, $home, $away, $ts, $salta = array() ) {
	foreach ( $tabelle as $name => $tb ) {
		$title = bnc_match_mk_title( $name, $tb );
		foreach ( $tb['lines'] as $l => $outs ) {
			foreach ( $outs as $ok => $vals ) {
				$es = bnc_match_es( $name, $title, $l, $ok, bnc_match_lab( $l, $ok, $home, $away ) );
				if ( in_array( $es, $salta, true ) ) {
					continue;
				}
				foreach ( $vals as $book => $q ) {
					$s = isset( $storia[ $es ][ $book ] ) ? $storia[ $es ][ $book ] : array();
					$q = round( $q, 2 );
					if ( ! $s || abs( end( $s ) - $q ) > 0.001 ) {
						$storia[ $es ][ $book ] = array_merge( $s, array( $ts, $q ) );
					}
				}
			}
		}
	}
	return $storia;
}

function bnc_linee_leggi( $ev_id ) {
	global $wpdb;
	$d = json_decode( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT dati FROM ' . bnc_linee_table() . ' WHERE ev = %d', (int) $ev_id ) ), true ); // phpcs:ignore WordPress.DB
	return is_array( $d ) ? $d : array();
}

/** Chiamata dallo sync per ogni partita, dopo bnc_storico_save(): qui tutto quello che il Radar non salva. */
function bnc_linee_save( $ev_id, $odds ) {
	static $books = null, $leagues = null, $radar = array();
	global $wpdb;
	if ( null === $books ) {
		$books   = bnc_odds_shown_books();
		$leagues = bnc_storico_leagues();
		foreach ( bnc_radar_mercati() as $def ) {
			$radar = array_merge( $radar, array_column( $def['esiti'], 0 ) );
		}
	}
	$e = $wpdb->get_row( $wpdb->prepare( 'SELECT sport, league_slug, home, away FROM ' . bnc_odds_table() . ' WHERE id = %d', (int) $ev_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	if ( ! $e || ! is_array( $odds ) ) {
		return;
	}
	$sport                    = isset( $GLOBALS['bnc_cur_sport'] ) ? $GLOBALS['bnc_cur_sport'] : '';
	$GLOBALS['bnc_cur_sport'] = (string) $e['sport']; // le etichette dipendono dallo sport ("gol", "game")
	$prima                    = bnc_linee_leggi( $ev_id );
	$dopo                     = bnc_linee_aggiungi( $prima, bnc_match_tables( array( 'odds' => $odds ), $books ), bnc_odds_team( $e['home'] ), bnc_odds_team( $e['away'] ), time(), in_array( $e['league_slug'], $leagues, true ) ? $radar : array() );
	$GLOBALS['bnc_cur_sport'] = $sport;
	if ( $dopo !== $prima ) {
		ini_set( 'serialize_precision', '-1' ); // phpcs:ignore WordPress.PHP.IniSet -- 1.85 e non 1.8500000000000001
		$wpdb->replace( bnc_linee_table(), array( 'ev' => (int) $ev_id, 'dati' => wp_json_encode( $dopo ) ) ); // phpcs:ignore WordPress.DB
	}
}

/** Chiamata a fine sync: partite iniziate da piu' di 3 giorni passano in sintesi e le righe si cancellano. */
function bnc_storico_pulizia() {
	global $wpdb;
	$t    = bnc_storico_table();
	$q    = bnc_odds_table();
	$prima = gmdate( 'Y-m-d H:i:s', time() - 3 * DAY_IN_SECONDS );
	// Partite gia' sparite dalla copia locale (o vecchie): nello storico ma senza riga recente in bnc_quote.
	$evs = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT s.ev FROM {$t} s LEFT JOIN {$q} e ON e.id = s.ev WHERE e.id IS NULL OR e.start < %s LIMIT 200", $prima ) ) ); // phpcs:ignore WordPress.DB
	foreach ( $evs as $ev ) {
		$e = bnc_odds_event( $ev );
		if ( $e ) {
			$wpdb->replace( bnc_storico_sintesi_table(), array( // phpcs:ignore WordPress.DB
				'ev'          => $ev,
				'league_slug' => (string) $e['league_slug'],
				'home'        => (string) $e['home'],
				'away'        => (string) $e['away'],
				'start'       => (string) $e['start'],
				'score'       => (string) $e['score'],
				'sintesi'     => wp_json_encode( bnc_storico_sintesi( $ev ) ),
			) );
		}
		$wpdb->delete( $t, array( 'ev' => $ev ) ); // phpcs:ignore WordPress.DB
	}
	$wpdb->query( $wpdb->prepare( 'DELETE l FROM ' . bnc_linee_table() . " l LEFT JOIN {$q} e ON e.id = l.ev WHERE e.id IS NULL OR e.start < %s", $prima ) ); // phpcs:ignore WordPress.DB
	return count( $evs );
}

/**
 * 0.9.249: quota media dei bookmaker nel tempo, un punto a ogni variazione della media. $serie: [ bookmaker => [ [ ts, quota ]... ] ].
 * Parte da quando ci sono tutti: un bookmaker che si aggiunge dopo sposterebbe la media senza che nessuna quota sia cambiata.
 */
function bnc_storico_media( $serie ) {
	if ( count( $serie ) < 2 ) {
		return array();
	}
	$da  = max( array_map( function ( $s ) { return $s[0][0]; }, $serie ) );
	$ts  = array( $da );
	foreach ( $serie as $s ) {
		foreach ( $s as $x ) {
			if ( $x[0] > $da ) {
				$ts[] = $x[0];
			}
		}
	}
	sort( $ts );
	$out = array();
	foreach ( array_unique( $ts ) as $t ) {
		$sum = 0;
		foreach ( $serie as $s ) {
			$v = $s[0][1];
			foreach ( $s as $x ) {
				$v = $x[0] <= $t ? $x[1] : $v;
			}
			$sum += $v;
		}
		$m = round( $sum / count( $serie ), 2 );
		if ( ! $out || abs( $out[ count( $out ) - 1 ][1] - $m ) > 0.001 ) {
			$out[] = array( $t, $m );
		}
	}
	return $out;
}

/**
 * 0.9.210: andamento di una quota per il popup delle liste quote.
 * $es come nei pulsanti della schedina ("1", "Over 2,5", "Goal", "1X"), $b nome del bookmaker come in schedina.
 * Ritorna p = punti [timestamp, quota], uno a ogni variazione. 0.9.249: se la quota e' ferma, m = media dei bookmaker (n) nello stesso periodo, se si e' mossa.
 */
function bnc_storico_andamento( $ev, $es, $b ) {
	global $wpdb;
	$key = '';
	foreach ( bnc_radar_mercati() as $def ) {
		foreach ( $def['esiti'] as $k => $e ) {
			if ( $e[0] === $es ) {
				$key = (string) $k;
			}
		}
	}
	$api   = '';
	$shown = bnc_odds_shown_books();
	foreach ( $shown as $name => $op ) {
		if ( bnc_odds_book_label( $op['name'] ) === $b ) {
			$api = (string) $name;
		}
	}
	if ( '' === $api ) {
		return array( 'p' => array() );
	}
	$serie = array();
	if ( '' !== $key ) {
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT book, quota, ts FROM ' . bnc_storico_table() . ' WHERE ev = %d AND esito = %s ORDER BY id ASC', (int) $ev, $key ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$serie[ $r['book'] ][] = array( strtotime( $r['ts'] . ' UTC' ), (float) $r['quota'] );
		}
	}
	if ( ! $serie ) {
		$l = bnc_linee_leggi( $ev );
		foreach ( isset( $l[ $es ] ) ? $l[ $es ] : array() as $book => $s ) {
			$serie[ $book ] = array_chunk( $s, 2 );
		}
	}
	$serie = array_intersect_key( $serie, $shown );
	$out   = array( 'p' => isset( $serie[ $api ] ) ? $serie[ $api ] : array() );
	if ( 1 === count( $out['p'] ) ) {
		$m = bnc_storico_media( $serie );
		$v = array_column( $m, 1 );
		if ( $m && max( $v ) - min( $v ) > 0.015 ) { // 0.9.250: un centesimo di media e' una linea piatta
			$out += array( 'm' => $m, 'n' => count( $serie ) );
		}
	}
	return $out;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/quote/andamento', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'ev' => array( 'type' => 'integer', 'required' => true ),
			'es' => array( 'type' => 'string', 'required' => true ),
			'b'  => array( 'type' => 'string', 'required' => true ),
		),
		'callback'            => function ( $req ) {
			ini_set( 'serialize_precision', '-1' ); // phpcs:ignore WordPress.PHP.IniSet -- come /schedina/combo
			$out = rest_ensure_response( bnc_storico_andamento( (int) $req['ev'], (string) $req['es'], (string) $req['b'] ) );
			$out->header( 'Cache-Control', 'public, max-age=300' );
			return $out;
		},
	) );
} );

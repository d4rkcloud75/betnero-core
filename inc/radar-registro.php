<?php
/**
 * Registro dei segnali del Radar (0.9.195), base per l'archivio storico verificato (Andrea, Fase 2 punto 4).
 *
 * - A fine sync, per ogni partita in arrivo dei campionati del Radar, salva gli esiti con un segnale
 *   attivo (calo dall'apertura oltre la soglia "calo" o valore oltre la soglia "valore").
 * - Una riga per partita ed esito: il calo piu' forte e il valore piu' alto visti prima del fischio d'inizio,
 *   con la quota di quel momento. Le soglie si applicano dopo, in lettura: cosi' resta valido anche se il
 *   "crollo forte" passa dal 10 al 15%.
 * - Squadre, campionato e data si copiano qui perche' la partita sparisce dalla copia locale dopo 4 giorni.
 *   Il risultato si legge dalla sintesi dello storico (bnc_quote_sintesi.score).
 * - Nessuna uscita sul sito: solo il controllo per gli amministratori /wp-json/betnero/v1/radar/registro.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bnc_radar_reg_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_radar_segnali';
}

add_action( 'plugins_loaded', function () {
	if ( get_option( 'bnc_radar_reg_db' ) === '1' ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . bnc_radar_reg_table() . " (
		ev bigint(20) unsigned NOT NULL,
		esito varchar(5) NOT NULL DEFAULT '',
		mercato varchar(5) NOT NULL DEFAULT '',
		league_slug varchar(160) NOT NULL DEFAULT '',
		home varchar(190) NOT NULL DEFAULT '',
		away varchar(190) NOT NULL DEFAULT '',
		start datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		apertura decimal(7,2) NOT NULL DEFAULT 0,
		calo decimal(6,1) NOT NULL DEFAULT 0,
		quota_calo decimal(7,2) NOT NULL DEFAULT 0,
		valore decimal(6,1) NOT NULL DEFAULT 0,
		quota_valore decimal(7,2) NOT NULL DEFAULT 0,
		book_valore varchar(60) NOT NULL DEFAULT '',
		primo datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		ultimo datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (ev,esito),
		KEY league_start (league_slug,start)
	) {$wpdb->get_charset_collate()};" );
	update_option( 'bnc_radar_reg_db', '1', false );
} );

/** Righe da salvare per le partite di bnc_radar_dati(): solo gli esiti con un segnale attivo. Separata dalla query per provarla da sola. */
function bnc_radar_reg_righe( $items, $sog ) {
	$out = array();
	foreach ( $items as $it ) {
		foreach ( $it['mercati'] as $mk => $esiti ) {
			foreach ( $esiti as $e => $x ) {
				if ( ! $x['apertura'] || ( -$x['calo'] < $sog['calo'] && $x['valore'] < $sog['valore'] ) ) {
					continue;
				}
				$out[] = array( (int) $it['ev'], (string) $e, $mk, (string) $it['league_slug'], (string) $it['home'], (string) $it['away'], (string) $it['start'], $x['apertura'], $x['calo'], $x['media'], $x['valore'], $x['max'], substr( (string) $x['max_book'], 0, 60 ) );
			}
		}
	}
	return $out;
}

/** Chiamata da bnc_radar_rigenera() con i dati appena calcolati di un campionato. */
function bnc_radar_registra( $items ) {
	global $wpdb;
	$righe = bnc_radar_reg_righe( $items, bnc_radar_soglie() );
	if ( ! $righe ) {
		return 0;
	}
	$now  = current_time( 'mysql', true );
	$vals = array();
	foreach ( $righe as $r ) {
		$vals[] = $wpdb->prepare( '(%d,%s,%s,%s,%s,%s,%s,%f,%f,%f,%f,%f,%s,%s,%s)', array_merge( $r, array( $now, $now ) ) );
	}
	// Le quote si aggiornano prima di calo e valore: MySQL valuta le assegnazioni in ordine e userebbe il valore gia' cambiato.
	$wpdb->query( 'INSERT INTO ' . bnc_radar_reg_table() . ' (ev,esito,mercato,league_slug,home,away,start,apertura,calo,quota_calo,valore,quota_valore,book_valore,primo,ultimo) VALUES ' . implode( ',', $vals ) . // phpcs:ignore WordPress.DB
		' ON DUPLICATE KEY UPDATE quota_calo = IF(VALUES(calo) < calo, VALUES(quota_calo), quota_calo), calo = LEAST(calo, VALUES(calo)),' .
		' quota_valore = IF(VALUES(valore) > valore, VALUES(quota_valore), quota_valore), book_valore = IF(VALUES(valore) > valore, VALUES(book_valore), book_valore), valore = GREATEST(valore, VALUES(valore)),' .
		' start = VALUES(start), ultimo = VALUES(ultimo)' );
	return count( $righe );
}

/* Controllo per gli amministratori: /wp-json/betnero/v1/radar/registro?campionato=italy-serie-a (ultime 200 righe, col risultato se c'e') */
add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/radar/registro', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( $req ) {
			global $wpdb;
			$slug  = sanitize_title( (string) $req['campionato'] );
			$where = $slug ? $wpdb->prepare( 'WHERE r.league_slug = %s', $slug ) : '';
			return $wpdb->get_results( 'SELECT r.*, s.score FROM ' . bnc_radar_reg_table() . ' r LEFT JOIN ' . bnc_storico_sintesi_table() . " s ON s.ev = r.ev {$where} ORDER BY r.start DESC, r.ev, r.esito LIMIT 200", ARRAY_A ); // phpcs:ignore WordPress.DB
		},
	) );
} );

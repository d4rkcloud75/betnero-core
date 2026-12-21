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

/* ---------- 0.9.201: archivio storico verificato (Andrea, Fase 2 punto 4), spento finche' Andrea non da' l'ok ---------- */

/** Codice del Bet-Check (bnc_bb_vince) per una chiave esito del Radar. */
function bnc_radar_reg_codice( $esito ) {
	$m = array( 'over' => 'O', 'under' => 'U', 'o15' => 'O15', 'u15' => 'U15', 'yes' => 'GG', 'no' => 'NG' );
	return isset( $m[ $esito ] ) ? $m[ $esito ] : (string) $esito;
}

/**
 * Crolli forti (soglia attuale del Radar) delle partite finite negli ultimi $giorni, col risultato.
 * Ogni riga: partita, esito, calo, risultato e se l'esito e' uscito (true/false).
 */
function bnc_radar_archivio_dati( $slug, $giorni = 30 ) {
	global $wpdb;
	$sog   = bnc_radar_soglie();
	$where = $wpdb->prepare( 'r.calo <= %f AND r.start >= %s AND r.start < %s', - (float) $sog['crollo'], gmdate( 'Y-m-d H:i:s', time() - $giorni * DAY_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() - 2 * HOUR_IN_SECONDS ) );
	if ( 'tutti' !== $slug ) {
		$where .= $wpdb->prepare( ' AND r.league_slug = %s', $slug );
	}
	// il risultato e' nella copia locale finche' la partita c'e', poi nella sintesi dello storico
	$rows = (array) $wpdb->get_results( 'SELECT r.*, COALESCE( NULLIF( s.score, \'\' ), IF( q.status = \'settled\', q.score, \'\' ) ) AS ris FROM ' . bnc_radar_reg_table() . ' r LEFT JOIN ' . bnc_storico_sintesi_table() . ' s ON s.ev = r.ev LEFT JOIN ' . bnc_odds_table() . " q ON q.id = r.ev WHERE {$where} ORDER BY r.start DESC", ARRAY_A ); // phpcs:ignore WordPress.DB
	$out  = array();
	foreach ( $rows as $r ) {
		if ( ! preg_match( '/^\s*(\d+)\s*-\s*(\d+)\s*$/', (string) $r['ris'], $x ) ) {
			continue; // risultato non ancora arrivato
		}
		$ok = bnc_bb_vince( bnc_radar_reg_codice( $r['esito'] ), (int) $x[1], (int) $x[2] );
		if ( null === $ok ) {
			continue;
		}
		$r['ris'] = (int) $x[1] . '-' . (int) $x[2];
		$r['ok']  = $ok;
		$out[]    = $r;
	}
	return $out;
}

/** Sezione dell'archivio, chiusa in un <details> ma nella pagina per Google. Vuota sotto le $min segnalazioni verificate. */
function bnc_radar_archivio_html( $slug, $min = 5 ) {
	$rows = bnc_radar_archivio_dati( $slug );
	$n    = count( $rows );
	if ( $n < $min || ! $n ) {
		return '';
	}
	$ok  = count( array_filter( wp_list_pluck( $rows, 'ok' ) ) );
	$pct = number_format_i18n( $ok / $n * 100, 0 ) . '%';
	$sog = bnc_radar_soglie();
	$h   = '<section class="bnm-faq bnr-arch"><h2 class="bnm-h2">Archivio del Radar: i crolli di quota e com\'è finita</h2>';
	$h  .= '<p class="bnr-arch-s">' . esc_html( sprintf( 'Negli ultimi 30 giorni il Radar ha segnalato %d crolli di quota oltre il %d%% prima della partita: in %d casi l\'esito è poi uscito (%s).', $n, (int) $sog['crollo'], $ok, $pct ) ) . '</p>';
	$h  .= '<details><summary>' . esc_html( sprintf( 'Vedi le %d segnalazioni', $n ) ) . '</summary><ul class="bnr-arch-l">';
	foreach ( $rows as $r ) { // 0.9.215: tutte, come dice "Vedi le N segnalazioni"
		$h .= '<li class="' . ( $r['ok'] ? 'is-ok' : 'is-ko' ) . '"><span>' . esc_html( wp_date( 'j/n', strtotime( $r['start'] . ' UTC' ) ) . ' · ' . bnc_odds_team( $r['home'] ) . ' – ' . bnc_odds_team( $r['away'] ) ) . '</span>'
			. '<span>' . esc_html( bnc_radar_lbl( $r['mercato'], $r['esito'] ) . ' ' . bnc_radar_pct( (float) $r['calo'] ) . ' (da ' . bnc_odds_fmt( (float) $r['apertura'] ) . ' a ' . bnc_odds_fmt( (float) $r['quota_calo'] ) . ')' ) . '</span>'
			. '<span>' . esc_html( 'Finale ' . str_replace( '-', ' - ', $r['ris'] ) ) . ' <b>' . ( $r['ok'] ? '✓' : '✗' ) . '</b></span></li>';
	}
	$h .= '</ul></details><p class="bnr-arch-n">Un calo di quota racconta cosa si aspetta il mercato, non garantisce il risultato. 18+ | Gioca responsabilmente</p></section>';
	return $h;
}

/* Anteprima per gli amministratori: /wp-json/betnero/v1/radar/archivio?campionato=italy-serie-a (o tutti) */
add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/radar/archivio', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( $req ) {
			$slug = sanitize_title( (string) $req['campionato'] );
			$slug = $slug ? $slug : 'tutti';
			return array( 'righe' => bnc_radar_archivio_dati( $slug ), 'html' => bnc_radar_archivio_html( $slug, 1 ) );
		},
	) );
} );

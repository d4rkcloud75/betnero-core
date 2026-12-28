<?php
/**
 * 0.9.290: avvisi Telegram sulla quota, dalle card del Radar (Andrea).
 *
 * - Il browser crea codice dell'avviso e token (casuali) e apre t.me/BOT?start=CODICE: cosi' il link e' un clic vero e su iPhone si apre l'app.
 * - Con AVVIA il bot collega la chat all'avviso e al browser (di cui si salva solo l'hash del token): dagli avvisi successivi non serve piu' Telegram.
 * - A ogni sync delle quote bnc_tg_controlla() confronta la quota migliore con quella chiesta e manda un solo messaggio, poi cancella la riga.
 * - Dati personali: solo l'id della chat. Si cancella con /stop, a partita iniziata (avvisi) o dopo un anno senza uso (collegamento).
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BNC_TG_MAX = 10; // avvisi attivi per persona

function bnc_tg_table( $t = 'avvisi' ) {
	global $wpdb;
	return $wpdb->prefix . 'bnc_tg_' . $t;
}

add_action( 'plugins_loaded', function () {
	if ( get_option( 'bnc_tg_db' ) === '1' ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . bnc_tg_table() . " (
		codice varchar(32) NOT NULL,
		tok char(64) NOT NULL DEFAULT '',
		chat bigint(20) NOT NULL DEFAULT 0,
		ev bigint(20) unsigned NOT NULL,
		esito varchar(5) NOT NULL DEFAULT '',
		target decimal(7,2) NOT NULL DEFAULT 0,
		stato varchar(8) NOT NULL DEFAULT 'attesa',
		tentativi tinyint(3) unsigned NOT NULL DEFAULT 0,
		mod_il datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (codice),
		KEY tok (tok),
		KEY chat (chat),
		KEY stato_ev (stato,ev)
	) {$wpdb->get_charset_collate()};" );
	dbDelta( 'CREATE TABLE ' . bnc_tg_table( 'chat' ) . " (
		tok char(64) NOT NULL,
		chat bigint(20) NOT NULL,
		visto datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (tok),
		KEY chat (chat)
	) {$wpdb->get_charset_collate()};" );
	update_option( 'bnc_tg_db', '1', false );
} );

/** bot = nome utente, segreto = intestazione che Telegram rimanda al webhook, pub = visibile a tutti. */
function bnc_tg_set() {
	return wp_parse_args( (array) get_option( 'bnc_tg', array() ), array( 'bot' => '', 'segreto' => '', 'pub' => 0 ) );
}

function bnc_tg_on() {
	return '' !== bnc_tg_set()['bot'] && '' !== (string) get_option( 'bnc_tg_token', '' );
}

function bnc_tg_ora() {
	return gmdate( 'Y-m-d H:i:s' );
}

/** Chiamata all'API del bot. WP_Error col codice HTTP come codice, senza mai il token nel messaggio. */
function bnc_tg_api( $metodo, $dati = array(), $aspetta = true ) {
	$r = wp_remote_post( 'https://api.telegram.org/bot' . get_option( 'bnc_tg_token', '' ) . '/' . $metodo, array(
		'timeout'  => 8,
		'blocking' => $aspetta,
		'headers'  => array( 'Content-Type' => 'application/json' ),
		'body'     => wp_json_encode( (object) $dati ),
	) );
	if ( is_wp_error( $r ) ) {
		return new WP_Error( 0, 'Telegram non raggiungibile' );
	}
	$j = json_decode( (string) wp_remote_retrieve_body( $r ), true );
	if ( $aspetta && empty( $j['ok'] ) ) {
		return new WP_Error( (int) wp_remote_retrieve_response_code( $r ), isset( $j['description'] ) ? (string) $j['description'] : 'risposta non valida' );
	}
	return isset( $j['result'] ) ? $j['result'] : true;
}

/* ---------- Quote ---------- */

/** Dall'etichetta della card ("2", "Over 2,5", "Goal") alla chiave del Radar. */
function bnc_tg_chiave( $lbl ) {
	foreach ( bnc_radar_mercati() as $def ) {
		foreach ( $def['esiti'] as $k => $e ) {
			if ( $e[0] === $lbl ) {
				return (string) $k;
			}
		}
	}
	return '';
}

/** [ nome del mercato, etichetta dell'esito ] di una chiave del Radar. */
function bnc_tg_nomi( $chiave ) {
	foreach ( bnc_radar_mercati() as $def ) {
		if ( isset( $def['esiti'][ $chiave ] ) ) {
			return array( $def['nome'], $def['esiti'][ $chiave ][0] );
		}
	}
	return array( '', $chiave );
}

/** Quota piu' alta di un esito tra i bookmaker mostrati: [ quota, bookmaker ], [ 0, '' ] se nessuno lo quota. */
function bnc_tg_migliore( $ev, $chiave ) {
	$odds = json_decode( (string) $ev['odds'], true );
	$best = array( 0, '' );
	foreach ( bnc_odds_shown_books() as $b => $op ) {
		$q = ! empty( $odds[ $b ] ) ? bnc_radar_quote_book( $odds[ $b ] ) : array();
		if ( isset( $q[ $chiave ] ) && $q[ $chiave ] > $best[0] ) {
			$best = array( (float) $q[ $chiave ], bnc_odds_book_label( $op['name'] ) );
		}
	}
	return $best;
}

/** Partita non ancora iniziata, null se non c'e'. */
function bnc_tg_partita( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT id, sport, league_slug, league_name, home, away, start, odds FROM ' . bnc_odds_table() . " WHERE id = %d AND status = 'pending' AND start > %s", $id, bnc_tg_ora() ), ARRAY_A ); // phpcs:ignore WordPress.DB
}

function bnc_tg_match( $ev ) {
	return bnc_odds_team( $ev['home'] ) . ' – ' . bnc_odds_team( $ev['away'] );
}

/* ---------- Sito: creare, vedere, eliminare ---------- */

function bnc_tg_hash( $tok ) {
	return hash( 'sha256', (string) $tok );
}

function bnc_tg_attivi( $chat ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . bnc_tg_table() . " WHERE chat = %d AND stato <> 'attesa'", $chat ) ); // phpcs:ignore WordPress.DB
}

/** Contro gli abusi: 60 richieste di avviso all'ora per indirizzo IP (nel transient c'e' solo l'hash). */
function bnc_tg_troppe() {
	$ip = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? $_SERVER['HTTP_CF_CONNECTING_IP'] : ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$k  = 'bnc_tg_ip_' . substr( wp_hash( $ip . gmdate( 'YmdH' ) ), 0, 20 );
	$n  = (int) get_transient( $k );
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	return $n >= 60;
}

/** Crea l'avviso: attivo se il browser e' gia' collegato a una chat, se no in attesa di AVVIA. Ritorna [ stato ] o [ errore ]. */
function bnc_tg_crea( $tok, $codice, $ev_id, $lbl, $target ) {
	global $wpdb;
	$t = bnc_tg_table();
	if ( ! preg_match( '/^[a-f0-9]{32}$/', (string) $tok ) || ! preg_match( '/^[a-f0-9]{32}$/', (string) $codice ) ) {
		return array( 'errore' => 'Richiesta non valida.' );
	}
	$chiave = bnc_tg_chiave( (string) $lbl );
	$target = round( (float) $target, 2 );
	$ev     = '' !== $chiave ? bnc_tg_partita( (int) $ev_id ) : null;
	if ( ! $ev ) {
		return array( 'errore' => 'Questa partita non è più disponibile.' );
	}
	list( $q, $book ) = bnc_tg_migliore( $ev, $chiave );
	if ( ! $q ) {
		return array( 'errore' => 'Nessun bookmaker quota questo esito adesso.' );
	}
	if ( $target <= $q ) {
		return array( 'errore' => 'Quota già a ' . bnc_odds_fmt( $q ) . ' su ' . $book . ': scegline una più alta.' );
	}
	if ( $target > 1000 ) {
		return array( 'errore' => 'Scegli una quota fino a 1000.' );
	}
	$h    = bnc_tg_hash( $tok );
	$chat = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT chat FROM ' . bnc_tg_table( 'chat' ) . ' WHERE tok = %s', $h ) ); // phpcs:ignore WordPress.DB
	if ( $chat ) {
		$wpdb->update( bnc_tg_table( 'chat' ), array( 'visto' => bnc_tg_ora() ), array( 'tok' => $h ) ); // phpcs:ignore WordPress.DB
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT codice FROM {$t} WHERE chat = %d AND ev = %d AND esito = %s AND target = %f", $chat, $ev['id'], $chiave, $target ) ) ) { // phpcs:ignore WordPress.DB
			return array( 'errore' => 'Hai già un alert uguale.' );
		}
	}
	$n = $chat ? bnc_tg_attivi( $chat ) : (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE tok = %s", $h ) ); // phpcs:ignore WordPress.DB
	if ( $n >= BNC_TG_MAX ) {
		return array( 'errore' => 'Hai già ' . BNC_TG_MAX . ' alert: eliminane uno per aggiungerne un altro.' );
	}
	$stato = $chat ? 'attivo' : 'attesa';
	$ok    = $wpdb->insert( $t, array( 'codice' => $codice, 'tok' => $h, 'chat' => $chat, 'ev' => (int) $ev['id'], 'esito' => $chiave, 'target' => $target, 'stato' => $stato, 'mod_il' => bnc_tg_ora() ) ); // phpcs:ignore WordPress.DB
	return $ok ? array( 'stato' => $stato ) : array( 'errore' => 'Non siamo riusciti a salvare l\'alert, riprova.' );
}

/** Avvisi creati da un browser, per la card. */
function bnc_tg_miei( $tok ) {
	global $wpdb;
	$out = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT codice, ev, esito, target, stato FROM ' . bnc_tg_table() . ' WHERE tok = %s ORDER BY mod_il', bnc_tg_hash( $tok ) ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
		$out[] = array( 'c' => $r['codice'], 'ev' => (int) $r['ev'], 'es' => bnc_tg_nomi( $r['esito'] )[1], 'q' => (float) $r['target'], 'attivo' => 'attesa' !== $r['stato'] );
	}
	return $out;
}

add_action( 'rest_api_init', function () {
	$via = function ( $nome, $fn ) {
		register_rest_route( 'betnero/v1', '/avvisi/' . $nome, array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( $req ) use ( $fn ) {
				if ( ! bnc_tg_on() ) {
					return new WP_REST_Response( array( 'errore' => 'Avvisi non attivi.' ), 503 );
				}
				$res = rest_ensure_response( $fn( $req ) );
				$res->header( 'Cache-Control', 'no-store' );
				return $res;
			},
		) );
	};
	$via( 'crea', function ( $r ) {
		return bnc_tg_troppe() ? array( 'errore' => 'Troppe richieste, riprova più tardi.' ) : bnc_tg_crea( $r['tok'], $r['codice'], $r['ev'], $r['es'], $r['q'] );
	} );
	$via( 'miei', function ( $r ) {
		return array( 'avvisi' => bnc_tg_miei( $r['tok'] ) );
	} );
	$via( 'elimina', function ( $r ) {
		global $wpdb;
		$wpdb->delete( bnc_tg_table(), array( 'codice' => (string) $r['codice'], 'tok' => bnc_tg_hash( $r['tok'] ) ) ); // phpcs:ignore WordPress.DB
		return array( 'avvisi' => bnc_tg_miei( $r['tok'] ) );
	} );
	$via( 'bot', function ( $r ) { // webhook: la risposta e' gia' il messaggio, senza un'altra chiamata a Telegram
		if ( ! hash_equals( (string) bnc_tg_set()['segreto'], (string) $r->get_header( 'x_telegram_bot_api_secret_token' ) ) ) {
			return new WP_REST_Response( array( 'errore' => 'no' ), 403 );
		}
		return (object) bnc_tg_rispondi( (array) $r->get_json_params() );
	} );
} );

/* ---------- Bot ---------- */

function bnc_tg_msg( $chat, $testo, $tasti = array() ) {
	$m = array( 'method' => 'sendMessage', 'chat_id' => $chat, 'text' => $testo, 'parse_mode' => 'HTML', 'link_preview_options' => array( 'is_disabled' => true ) );
	if ( $tasti ) {
		$m['reply_markup'] = array( 'inline_keyboard' => array_map( function ( $x ) {
			return array( $x );
		}, $tasti ) );
	}
	return $m;
}

/** Risposta del bot a un aggiornamento di Telegram: un metodo dell'API pronto, o vuoto. */
function bnc_tg_rispondi( $u ) {
	global $wpdb;
	$t = bnc_tg_table();
	if ( isset( $u['callback_query'] ) ) {
		$cb   = $u['callback_query'];
		$chat = isset( $cb['message']['chat']['id'] ) ? (int) $cb['message']['chat']['id'] : 0;
		$d    = isset( $cb['data'] ) ? (string) $cb['data'] : '';
		bnc_tg_api( 'answerCallbackQuery', array( 'callback_query_id' => $cb['id'] ), false ); // toglie la rotellina dal tasto
		if ( ! $chat ) {
			return array();
		}
		if ( 'tutti' === $d ) {
			$wpdb->delete( $t, array( 'chat' => $chat ) ); // phpcs:ignore WordPress.DB
		} elseif ( 0 === strpos( $d, 'via:' ) ) {
			$wpdb->delete( $t, array( 'chat' => $chat, 'codice' => substr( $d, 4 ) ) ); // phpcs:ignore WordPress.DB
		}
		$m = bnc_tg_elenco( $chat );
		return 'lista' === $d ? $m : array( 'method' => 'editMessageText', 'message_id' => (int) $cb['message']['message_id'] ) + $m;
	}
	$chat = isset( $u['message']['chat']['id'] ) ? (int) $u['message']['chat']['id'] : 0;
	if ( ! $chat || 'private' !== $u['message']['chat']['type'] ) {
		return array();
	}
	$testo = isset( $u['message']['text'] ) ? trim( (string) $u['message']['text'] ) : '';
	if ( '/alert' === $testo ) {
		return bnc_tg_elenco( $chat );
	}
	if ( '/stop' === $testo ) {
		$wpdb->delete( $t, array( 'chat' => $chat ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( bnc_tg_table( 'chat' ), array( 'chat' => $chat ) ); // phpcs:ignore WordPress.DB
		return bnc_tg_msg( $chat, 'Fatto: abbiamo cancellato tutti i tuoi alert e il collegamento con Betnero. Non riceverai altri messaggi.' );
	}
	if ( preg_match( '/^\/start ([a-f0-9]{32})$/', $testo, $m ) ) {
		return bnc_tg_conferma( $chat, $m[1] );
	}
	return bnc_tg_msg( $chat, "Ciao! Qui ricevi gli alert sulle quote che scegli su Betnero.\n\nPer crearne uno apri una partita nel Radar quote e tocca \"Avvisami se la quota sale\".\n\n/alert: vedi o elimina i tuoi alert\n/stop: cancella tutto\n\n18+ · Gioca responsabilmente", array( array( 'text' => 'Apri il Radar quote', 'url' => home_url( '/' . BNC_EV_ROOT . '/calcio.html' ) ) ) );
}

/** AVVIA premuto: collega chat, browser e avviso. */
function bnc_tg_conferma( $chat, $codice ) {
	global $wpdb;
	$t  = bnc_tg_table();
	$r  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE codice = %s", $codice ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$ev = $r && ( 'attesa' === $r['stato'] || (int) $r['chat'] === $chat ) ? bnc_tg_partita( (int) $r['ev'] ) : null;
	if ( ! $ev ) {
		return bnc_tg_msg( $chat, 'Questo alert non è più valido. Creane uno nuovo su Betnero.', array( array( 'text' => 'Apri il Radar quote', 'url' => home_url( '/' . BNC_EV_ROOT . '/calcio.html' ) ) ) );
	}
	if ( 'attesa' === $r['stato'] ) {
		if ( bnc_tg_attivi( $chat ) >= BNC_TG_MAX ) {
			return bnc_tg_msg( $chat, 'Hai già ' . BNC_TG_MAX . ' alert attivi: eliminane uno e premi di nuovo Avvia dal sito.', array( array( 'text' => 'Vedi i miei alert', 'callback_data' => 'lista' ) ) );
		}
		$wpdb->update( $t, array( 'chat' => $chat, 'stato' => 'attivo', 'mod_il' => bnc_tg_ora() ), array( 'codice' => $codice, 'stato' => 'attesa' ) ); // phpcs:ignore WordPress.DB
		$wpdb->replace( bnc_tg_table( 'chat' ), array( 'tok' => $r['tok'], 'chat' => $chat, 'visto' => bnc_tg_ora() ) ); // phpcs:ignore WordPress.DB
	}
	list( $mk, $es )  = bnc_tg_nomi( $r['esito'] );
	list( $q, $book ) = bnc_tg_migliore( $ev, $r['esito'] );
	return bnc_tg_msg( $chat, '<b>✅ Alert attivato su Betnero!</b>' . "\n\n" . 'Ti avviseremo non appena la quota per <b>' . esc_html( bnc_tg_match( $ev ) ) . '</b> (Mercato: ' . esc_html( $mk ) . ' · Esito: ' . esc_html( $es ) . ') raggiungerà o supererà <b>' . bnc_odds_fmt( (float) $r['target'] ) . '</b>.'
		. ( $q ? "\n\n(Quota attuale migliore: " . bnc_odds_fmt( $q ) . ' su ' . esc_html( $book ) . ')' : '' ), array( array( 'text' => 'Vedi i miei alert', 'callback_data' => 'lista' ) ) );
}

function bnc_tg_elenco( $chat ) {
	global $wpdb;
	$righe = array();
	$tasti = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT codice, ev, esito, target FROM ' . bnc_tg_table() . " WHERE chat = %d AND stato <> 'attesa' ORDER BY mod_il", $chat ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
		$ev = bnc_tg_partita( (int) $r['ev'] );
		if ( ! $ev ) {
			continue; // iniziata: la toglie il prossimo controllo
		}
		list( $mk, $es ) = bnc_tg_nomi( $r['esito'] );
		$n               = count( $righe ) + 1;
		$righe[]         = $n . '. ' . esc_html( bnc_tg_match( $ev ) . ' · ' . $mk . ' · ' . $es ) . ' a <b>' . bnc_odds_fmt( (float) $r['target'] ) . '</b>';
		$tasti[]         = array( 'text' => '❌ Elimina ' . $n . '. ' . bnc_tg_match( $ev ), 'callback_data' => 'via:' . $r['codice'] );
	}
	if ( ! $righe ) {
		return bnc_tg_msg( $chat, 'Non hai alert attivi.' );
	}
	if ( count( $righe ) > 1 ) {
		$tasti[] = array( 'text' => '❌ Elimina tutti', 'callback_data' => 'tutti' );
	}
	return bnc_tg_msg( $chat, '<b>I tuoi alert attivi (' . count( $righe ) . ")</b>\n\n" . implode( "\n", $righe ), $tasti );
}

/* ---------- Controllo a ogni aggiornamento delle quote ---------- */

function bnc_tg_controlla() {
	if ( ! bnc_tg_on() ) {
		return 0;
	}
	global $wpdb;
	$t   = bnc_tg_table();
	$ora = bnc_tg_ora();
	$fa  = function ( $s ) {
		return gmdate( 'Y-m-d H:i:s', time() - $s );
	};
	// phpcs:disable WordPress.DB
	$wpdb->query( $wpdb->prepare( "DELETE a FROM {$t} a LEFT JOIN " . bnc_odds_table() . ' q ON q.id = a.ev WHERE q.id IS NULL OR q.start <= %s', $ora ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE stato = 'attesa' AND mod_il < %s", $fa( DAY_IN_SECONDS ) ) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . bnc_tg_table( 'chat' ) . ' WHERE visto < %s', $fa( YEAR_IN_SECONDS ) ) );
	$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET stato = 'attivo' WHERE stato = 'invio' AND mod_il < %s", $fa( 15 * MINUTE_IN_SECONDS ) ) ); // invio interrotto a meta'
	$rows = (array) $wpdb->get_results( "SELECT * FROM {$t} WHERE stato = 'attivo' ORDER BY ev, mod_il", ARRAY_A );
	// phpcs:enable
	$ev    = null;
	$fine  = time() + 20; // shortcut: invii in fila per 20 secondi al massimo, il resto al giro dopo; una coda se gli avvisi diventano migliaia
	$fatti = 0;
	$via   = array(); // chat che hanno bloccato il bot
	foreach ( $rows as $r ) {
		if ( time() > $fine ) {
			break;
		}
		if ( ! $ev || (int) $ev['id'] !== (int) $r['ev'] ) {
			$ev = bnc_tg_partita( (int) $r['ev'] );
		}
		if ( ! $ev || isset( $via[ $r['chat'] ] ) ) {
			continue;
		}
		list( $q, $book ) = bnc_tg_migliore( $ev, $r['esito'] );
		if ( ! $q || $q + 0.001 < (float) $r['target'] ) {
			continue;
		}
		// prenota la riga: se due controlli si sovrappongono, il messaggio parte una volta sola
		if ( ! $wpdb->update( $t, array( 'stato' => 'invio', 'mod_il' => bnc_tg_ora() ), array( 'codice' => $r['codice'], 'stato' => 'attivo' ) ) ) { // phpcs:ignore WordPress.DB
			continue;
		}
		$m = bnc_tg_notifica( $r, $ev, $q, $book );
		unset( $m['method'] );
		$res = bnc_tg_api( 'sendMessage', $m );
		if ( ! is_wp_error( $res ) ) {
			$wpdb->delete( $t, array( 'codice' => $r['codice'] ) ); // phpcs:ignore WordPress.DB
			$fatti++;
			continue;
		}
		if ( 403 === $res->get_error_code() ) { // bot bloccato: non si scrive piu' a questa persona
			$via[ $r['chat'] ] = 1;
			$wpdb->delete( $t, array( 'chat' => $r['chat'] ) ); // phpcs:ignore WordPress.DB
			$wpdb->delete( bnc_tg_table( 'chat' ), array( 'chat' => $r['chat'] ) ); // phpcs:ignore WordPress.DB
			continue;
		}
		if ( $r['tentativi'] >= 4 ) {
			$wpdb->delete( $t, array( 'codice' => $r['codice'] ) ); // phpcs:ignore WordPress.DB
		} else {
			$wpdb->update( $t, array( 'stato' => 'attivo', 'tentativi' => $r['tentativi'] + 1 ), array( 'codice' => $r['codice'] ) ); // phpcs:ignore WordPress.DB
		}
		bnc_odds_log( 'Avvisi Telegram: ' . $res->get_error_message() );
		if ( in_array( $res->get_error_code(), array( 0, 401, 429 ), true ) ) {
			break; // problema di Telegram o del token, non di questo avviso: si riprova al giro dopo
		}
	}
	return $fatti;
}
add_action( 'bnc_odds_sync', 'bnc_tg_controlla', 30 ); // dopo le quote (10)

function bnc_tg_notifica( $r, $ev, $q, $book ) {
	list( $mk, $es ) = bnc_tg_nomi( $r['esito'] );
	return bnc_tg_msg( (int) $r['chat'], '<b>🔔 Quota Target Raggiunta!</b>' . "\n\n" . 'Partita: <b>' . esc_html( bnc_tg_match( $ev ) ) . '</b> (' . esc_html( wp_date( 'D j/m, H:i', strtotime( $ev['start'] . ' UTC' ) ) ) . ")\n"
		. 'Mercato: ' . esc_html( $mk ) . ' · Esito ' . esc_html( $es ) . "\n"
		. 'Quota raggiunta: <b>' . bnc_odds_fmt( $q ) . ' su ' . esc_html( $book ) . '</b> (il tuo target era ' . bnc_odds_fmt( (float) $r['target'] ) . ")\n\n"
		. '18+ · Gioca responsabilmente · Solo bookmaker con licenza ADM', array( array( 'text' => '👉 Confronta e verifica su Betnero', 'url' => bnc_ev_url( $ev ) ) ) );
}

/* ---------- Card del Radar ---------- */

/** Script del pannello: lo costruisce il browser dai dati della card. In prova si vede solo aprendo la pagina con ?prova-avvisi=1. */
function bnc_tg_script() {
	if ( ! bnc_tg_on() ) {
		return;
	}
	$s = bnc_tg_set();
	wp_enqueue_script( 'betnero-avvisi', BETNERO_CORE_URL . 'assets/js/avvisi.js', array( 'betnero-quote' ), BETNERO_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'betnero-avvisi', 'window.bnTg=' . wp_json_encode( array( 'bot' => $s['bot'], 'url' => rest_url( 'betnero/v1/avvisi/' ), 'pub' => (int) $s['pub'], 'privacy' => (string) get_privacy_policy_url() ) ) . ';', 'before' );
}

/* ---------- Operatori > Avvisi Telegram ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=' . BNC_POST_TYPE, 'Avvisi Telegram', 'Avvisi Telegram', 'manage_options', 'bnc-telegram', 'bnc_tg_page' );
}, 23 );

/** Collega il bot del token salvato: nome, webhook con segreto nuovo e comandi. */
function bnc_tg_collega() {
	$me = bnc_tg_api( 'getMe' );
	if ( is_wp_error( $me ) ) {
		return $me;
	}
	$seg = bin2hex( random_bytes( 32 ) );
	update_option( 'bnc_tg', array( 'bot' => (string) $me['username'], 'segreto' => $seg ) + bnc_tg_set() );
	$w = bnc_tg_api( 'setWebhook', array( 'url' => rest_url( 'betnero/v1/avvisi/bot' ), 'secret_token' => $seg, 'allowed_updates' => array( 'message', 'callback_query' ) ) );
	if ( is_wp_error( $w ) ) {
		return $w;
	}
	return bnc_tg_api( 'setMyCommands', array( 'commands' => array( array( 'command' => 'alert', 'description' => 'Vedi o elimina i tuoi alert' ), array( 'command' => 'stop', 'description' => 'Cancella tutto e non ricevere altri messaggi' ) ) ) );
}

function bnc_tg_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$notice = array();
	if ( isset( $_POST['bnc_tg_action'] ) && check_admin_referer( 'bnc_tg' ) ) {
		$act = sanitize_key( wp_unslash( $_POST['bnc_tg_action'] ) );
		if ( 'token' === $act ) {
			$k = isset( $_POST['bnc_tg_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['bnc_tg_token'] ) ) ) : '';
			if ( ! preg_match( '/^\d+:[A-Za-z0-9_-]{30,}$/', $k ) ) {
				$notice[] = array( 'error', 'Il token non ha il formato giusto: copialo intero da BotFather.' );
			} else {
				update_option( 'bnc_tg_token', $k, false );
				$act = 'collega';
			}
		}
		if ( 'collega' === $act ) {
			$r        = bnc_tg_collega();
			$notice[] = is_wp_error( $r ) ? array( 'error', 'Telegram risponde: ' . $r->get_error_message() ) : array( 'success', 'Bot @' . bnc_tg_set()['bot'] . ' collegato.' );
		}
		if ( 'scollega' === $act ) {
			bnc_tg_api( 'deleteWebhook' );
			delete_option( 'bnc_tg_token' );
			update_option( 'bnc_tg', array( 'bot' => '', 'segreto' => '', 'pub' => 0 ) );
			$notice[] = array( 'success', 'Bot scollegato e token cancellato.' );
		}
		if ( 'pub' === $act ) {
			$pub = bnc_tg_set()['pub'] ? 0 : 1;
			update_option( 'bnc_tg', array( 'pub' => $pub ) + bnc_tg_set() );
			$notice[] = array( 'success', $pub ? 'Avvisi visibili a tutti nelle card del Radar.' : 'Avvisi di nuovo in prova: chi ne ha già uno attivo lo riceve comunque.' );
		}
		if ( 'scollega' === $act || 'pub' === $act || 'collega' === $act ) {
			wp_schedule_single_event( time() + 5, 'bnc_purge_page_cache' ); // le pagine in cache hanno la configurazione vecchia
		}
	}
	global $wpdb;
	$s    = bnc_tg_set();
	$form = function ( $action, $label, $class = 'button' ) {
		return '<form method="post" style="display:inline-block;margin:0 6px 6px 0">' . wp_nonce_field( 'bnc_tg', '_wpnonce', true, false ) . '<input type="hidden" name="bnc_tg_action" value="' . esc_attr( $action ) . '"><button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	};
	echo '<div class="wrap"><h1>Avvisi Telegram</h1>';
	foreach ( $notice as $n ) {
		echo '<div class="notice notice-' . esc_attr( $n[0] ) . '"><p>' . esc_html( $n[1] ) . '</p></div>';
	}
	echo '<h2>1. Bot</h2>';
	if ( bnc_tg_on() ) {
		$i = bnc_tg_api( 'getWebhookInfo' );
		echo '<p>Bot collegato: <a href="' . esc_url( 'https://t.me/' . $s['bot'] ) . '" target="_blank" rel="noopener">@' . esc_html( $s['bot'] ) . '</a>. Il token non viene mai mostrato.</p>';
		if ( is_wp_error( $i ) ) {
			echo '<p><strong>Telegram risponde: ' . esc_html( $i->get_error_message() ) . '</strong></p>';
		} elseif ( ! empty( $i['last_error_message'] ) ) {
			echo '<p>Ultimo errore di Telegram verso il sito (' . esc_html( wp_date( 'd/m H:i', (int) $i['last_error_date'] ) ) . '): <code>' . esc_html( $i['last_error_message'] ) . '</code></p>';
		}
		echo $form( 'collega', 'Ricollega il bot' ) . $form( 'scollega', 'Scollega e cancella il token' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo '<p>Il token si riceve da @BotFather su Telegram quando si crea il bot. Incollalo solo qui, mai in una chat o in una mail.</p><form method="post">';
		wp_nonce_field( 'bnc_tg' );
		echo '<input type="hidden" name="bnc_tg_action" value="token"><input type="text" name="bnc_tg_token" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true" style="-webkit-text-security:disc" class="regular-text" aria-label="Token del bot"> <button class="button button-primary">Salva e collega</button></form>';
	}
	if ( bnc_tg_on() ) {
		$n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . bnc_tg_table() . " WHERE stato <> 'attesa'" ); // phpcs:ignore WordPress.DB
		$c = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT chat) FROM ' . bnc_tg_table( 'chat' ) ); // phpcs:ignore WordPress.DB
		echo '<h2>2. Sul sito</h2><p>' . ( $s['pub'] ? 'Gli avvisi sono <strong>visibili a tutti</strong> nelle card del Radar.' : 'Gli avvisi sono <strong>in prova</strong>: si vedono solo aprendo <a href="' . esc_url( home_url( '/' . BNC_EV_ROOT . '/calcio.html?prova-avvisi=1' ) ) . '" target="_blank" rel="noopener">la pagina Calcio con questo link</a>.' ) . '</p>';
		echo $form( 'pub', $s['pub'] ? 'Rimetti in prova' : 'Rendi visibili a tutti', $s['pub'] ? 'button' : 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<h2>3. Uso</h2><p>' . (int) $n . ' alert attivi, ' . (int) $c . ' persone collegate.</p>';
	}
	echo '</div>';
}

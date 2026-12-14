<?php
/**
 * Dati di calcio da API-Football (0.9.4): classifica dei campionati.
 *
 * - Operatori > Dati calcio: chiave di API-Football e campionati (id e stagione).
 * - Lettura programmata due volte al giorno, salvata in un'opzione: le pagine leggono
 *   solo la copia salvata, quindi le visite non consumano richieste (piano Free: 100 al giorno).
 * - Blocco betnero/classifica-campionato: la classifica con stemmi, forma e zone.
 *
 * Il piano Free legge solo le stagioni dal 2022 al 2024: sullo staging si usa il 2024.
 * La chiave non viene mai mostrata ne' inviata al browser.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BNC_FD_API', 'https://v3.football.api-sports.io' );

/* ---------- Impostazioni ---------- */

function bnc_fd_key() {
	return (string) get_option( 'bnc_fd_key', '' );
}

/**
 * 0.9.138: ultime 5 dalla piu' vecchia alla piu' recente (a destra), come Google.
 * API-Football le manda al contrario, la piu' recente per prima.
 */
function bnc_fd_form5( $form ) {
	return str_split( strrev( substr( (string) $form, 0, 5 ) ) );
}

/** Campionati seguiti: [ [ 'id' => 135, 'nome' => 'Serie A', 'stagione' => 2024 ], ... ]. */
function bnc_fd_leagues() {
	$l = get_option( 'bnc_fd_leagues', null );
	if ( ! is_array( $l ) ) {
		$l = array( array( 'id' => 135, 'nome' => 'Serie A', 'stagione' => 2024 ) );
	}
	return array_values( array_filter( $l, function ( $x ) {
		return ! empty( $x['id'] ) && ! empty( $x['stagione'] );
	} ) );
}

function bnc_fd_league( $id ) {
	foreach ( bnc_fd_leagues() as $l ) {
		if ( (int) $l['id'] === (int) $id ) {
			return $l;
		}
	}
	return null;
}

/* ---------- Chiamate ad API-Football ---------- */

/** GET su API-Football. Restituisce 'response' o WP_Error. Conta le richieste del giorno. */
function bnc_fd_get( $path, $args = array() ) {
	$key = bnc_fd_key();
	if ( '' === $key ) {
		return new WP_Error( 'bnc_fd_nokey', 'Chiave di API-Football non impostata.' );
	}
	$url = BNC_FD_API . $path . ( $args ? '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ) : '' );
	$res = wp_remote_get( $url, array( 'timeout' => 25, 'headers' => array( 'x-apisports-key' => $key, 'Accept' => 'application/json' ) ) );

	$day = gmdate( 'Ymd' );
	$cnt = get_option( 'bnc_fd_count', array() );
	$cnt = ( is_array( $cnt ) && isset( $cnt['d'] ) && $cnt['d'] === $day ) ? $cnt : array( 'd' => $day, 'n' => 0 );
	$cnt['n']++;
	update_option( 'bnc_fd_count', $cnt, false );

	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
		return new WP_Error( 'bnc_fd_http', 'HTTP ' . $code . ' (' . $path . ')' );
	}
	// API-Football risponde 200 anche con gli errori: sono nel campo "errors".
	if ( ! empty( $body['errors'] ) ) {
		$e = is_array( $body['errors'] ) ? implode( ' ', array_map( 'strval', $body['errors'] ) ) : (string) $body['errors'];
		return new WP_Error( 'bnc_fd_api', $e . ' (' . $path . ')' );
	}
	return isset( $body['response'] ) ? $body['response'] : array();
}

/* ---------- Stemmi (0.9.10) ---------- */

/**
 * Stemma salvato una volta in wp-content/uploads/betnero-stemmi/<id>.png:
 * le pagine non dipendono dal server delle immagini di API-Football.
 * Se il download non riesce resta il link originale.
 */
function bnc_fd_crest_local( $team_id, $remote ) {
	if ( ! $team_id || '' === $remote ) {
		return $remote;
	}
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'betnero-stemmi';
	$url = trailingslashit( $up['baseurl'] ) . 'betnero-stemmi/' . (int) $team_id . '.png';
	$file = $dir . '/' . (int) $team_id . '.png';
	if ( file_exists( $file ) && filesize( $file ) > 0 ) {
		return $url;
	}
	wp_mkdir_p( $dir );
	$res = wp_remote_get( $remote, array( 'timeout' => 15 ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return $remote;
	}
	$body = wp_remote_retrieve_body( $res );
	if ( '' === $body || false === strpos( (string) wp_remote_retrieve_header( $res, 'content-type' ), 'image' ) ) {
		return $remote;
	}
	return false !== file_put_contents( $file, $body ) ? $url : $remote; // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Stemma di una squadra dal nome usato nelle quote (es. "Venezia"), '' se non c'e'. */
/**
 * 0.9.101: parole significative di un nome di squadra, per confrontare i nomi del fornitore
 * delle quote con quelli di API-Football ("Deportivo Alaves" / "Alaves", "Sheffield United" / "Sheffield Utd").
 */
function bnc_fd_name_words( $name ) {
	$s    = strtolower( remove_accents( (string) $name ) );
	$s    = strtr( preg_replace( '/[^a-z0-9]+/', ' ', $s ), array( ' utd' => ' united', 'munchen' => 'munich' ) );
	$stop = array( 'fc', 'cf', 'ac', 'afc', 'sc', 'ssc', 'as', 'us', 'cd', 'ud', 'sd', 'rc', 'rcd', 'ad', 'asd', 'club', 'calcio', 'de', 'foot', 'fco', 'hsc', 'mfc', 'ea', 'sv', 'fk', 'sk', 'the' );
	return array_values( array_filter( explode( ' ', $s ), function ( $w ) use ( $stop ) {
		return '' !== $w && ! ctype_digit( $w ) && ! in_array( $w, $stop, true );
	} ) );
}

function bnc_fd_crest( $team ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( (array) get_option( 'bnc_fd_standings', array() ) as $data ) {
			foreach ( isset( $data['righe'] ) ? (array) $data['righe'] : array() as $r ) {
				$w = bnc_fd_name_words( $r['nome'] );
				if ( $w ) {
					$map[ implode( ' ', $w ) ] = $r['logo'];
				}
			}
		}
	}
	$q = bnc_fd_name_words( $team );
	if ( ! $q ) {
		return '';
	}
	$k = implode( ' ', $q );
	if ( isset( $map[ $k ] ) ) {
		return $map[ $k ];
	}
	// Un nome contenuto nell'altro ("alaves" in "deportivo alaves"), solo se il candidato e' uno solo.
	$hit   = array();
	$first = array(); // a parita', vince chi comincia con la stessa parola ("Sampdoria Genoa" -> Sampdoria, non Genoa)
	foreach ( $map as $mk => $logo ) {
		$m     = explode( ' ', $mk );
		$small = count( $m ) < count( $q ) ? $m : $q;
		if ( strlen( implode( '', $small ) ) >= 4 && ( ! array_diff( $q, $m ) || ! array_diff( $m, $q ) ) ) {
			$hit[ $logo ] = true;
			if ( $m[0] === $q[0] ) {
				$first[ $logo ] = true;
			}
		}
	}
	if ( 1 === count( $hit ) ) {
		return (string) key( $hit );
	}
	return 1 === count( $first ) ? (string) key( $first ) : '';
}

/**
 * 0.9.90: stemma per le tabelle (richiesta di Francesco): l'immagine se c'e', altrimenti un
 * cerchietto con le iniziali. Solo calcio e basket (nel tennis i nomi sono giocatori).
 */
function bnc_team_badge( $team, $sport = '' ) {
	if ( in_array( (string) $sport, array( 'tennis', 'volleyball' ), true ) ) {
		return '';
	}
	$disp = function_exists( 'bnc_odds_team' ) ? bnc_odds_team( $team ) : (string) $team; // "Bologna FC 1909" -> "Bologna"
	$logo = '';
	if ( in_array( (string) $sport, array( '', 'football', 'soccer' ), true ) ) {
		$logo = bnc_fd_crest( $disp );
		$logo = $logo ? $logo : bnc_fd_crest( $team );
	}
	if ( $logo ) {
		return '<img class="bn-crest" src="' . esc_url( $logo ) . '" alt="" width="18" height="18" loading="lazy" decoding="async">';
	}
	$w   = preg_split( '/[\s.\-]+/', trim( remove_accents( $disp ) ), -1, PREG_SPLIT_NO_EMPTY );
	$ini = strtoupper( substr( isset( $w[0] ) ? $w[0] : '?', 0, 1 ) . ( isset( $w[1] ) ? substr( $w[1], 0, 1 ) : '' ) );
	return '<span class="bn-crest bn-ini" aria-hidden="true">' . esc_html( $ini ) . '</span>';
}

/** 0.9.90: logo di una competizione di API-Football, salvato una volta come gli stemmi. */
function bnc_fd_league_logo( $league_id ) {
	$league_id = (int) $league_id;
	if ( ! $league_id ) {
		return '';
	}
	$up   = wp_upload_dir();
	$file = trailingslashit( $up['basedir'] ) . 'betnero-stemmi/lega-' . $league_id . '.png';
	$url  = trailingslashit( $up['baseurl'] ) . 'betnero-stemmi/lega-' . $league_id . '.png';
	if ( file_exists( $file ) && filesize( $file ) > 0 ) {
		return $url;
	}
	wp_mkdir_p( dirname( $file ) );
	$res = wp_remote_get( 'https://media.api-sports.io/football/leagues/' . $league_id . '.png', array( 'timeout' => 10 ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) || false === strpos( (string) wp_remote_retrieve_header( $res, 'content-type' ), 'image' ) ) {
		return '';
	}
	return false !== file_put_contents( $file, wp_remote_retrieve_body( $res ) ) ? $url : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/* ---------- Lettura programmata ---------- */

function bnc_fd_schedule() {
	$on = '' !== bnc_fd_key() && bnc_fd_leagues();
	$ts = wp_next_scheduled( 'bnc_fd_sync' );
	if ( $on && ! $ts ) {
		wp_schedule_event( time() + 120, 'twicedaily', 'bnc_fd_sync' );
	} elseif ( ! $on && $ts ) {
		wp_unschedule_event( $ts, 'bnc_fd_sync' );
	}
}
add_action( 'init', 'bnc_fd_schedule' );
add_action( 'bnc_fd_sync', 'bnc_fd_sync' );

/** Legge la classifica di un campionato e la mette in $all; restituisce '' o il messaggio di errore. */
function bnc_fd_fetch_standings( $l, &$all ) {
	$r = bnc_fd_get( '/standings', array( 'league' => (int) $l['id'], 'season' => (int) $l['stagione'] ) );
	if ( is_wp_error( $r ) ) {
		return $l['nome'] . ': ' . $r->get_error_message();
	}
	$groups = isset( $r[0]['league']['standings'] ) ? (array) $r[0]['league']['standings'] : array();
	$rows   = array();
	foreach ( isset( $groups[0] ) ? (array) $groups[0] : array() as $t ) {
		$rows[] = array(
			'pos'   => (int) $t['rank'],
			'id'    => (int) $t['team']['id'],
			'nome'  => (string) $t['team']['name'],
			'logo'  => bnc_fd_crest_local( (int) $t['team']['id'], (string) $t['team']['logo'] ),
			'g'     => (int) $t['all']['played'],
			'v'     => (int) $t['all']['win'],
			'n'     => (int) $t['all']['draw'],
			'p'     => (int) $t['all']['lose'],
			'gf'    => (int) $t['all']['goals']['for'],
			'gs'    => (int) $t['all']['goals']['against'],
			'pt'    => (int) $t['points'],
			'forma' => (string) $t['form'],
			'zona'  => (string) $t['description'],
		);
	}
	if ( ! $rows ) {
		return $l['nome'] . ': classifica vuota';
	}
	$all[ (int) $l['id'] ] = array( 'stagione' => (int) $l['stagione'], 'agg' => gmdate( 'Y-m-d H:i:s' ), 'righe' => $rows );
	return '';
}

/**
 * 0.9.129: classifica aggiornata dopo ogni partita. Ogni 10 minuti (con le quote)
 * guarda se nel campionato c'e' una partita iniziata da almeno 1h50: la classifica
 * si rilegge (una richiesta) ogni 15 minuti finche' non cambia, al massimo per 6 ore (0.9.149).
 */
function bnc_fd_after_match() {
	if ( '' === bnc_fd_key() || ! function_exists( 'bnc_nav_fd_ids' ) ) {
		return;
	}
	global $wpdb;
	$slugs   = array_flip( bnc_nav_fd_ids() );
	$mark    = get_option( 'bnc_fd_after', array() );
	$mark    = is_array( $mark ) ? $mark : array();
	$all     = null;
	$changed = false;
	foreach ( bnc_fd_leagues() as $l ) {
		$id = (int) $l['id'];
		if ( empty( $slugs[ $id ] ) ) {
			continue;
		}
		// 0.9.136: da 1h50 dopo il calcio d'inizio, ogni 15 minuti fino a 2h30 (API-Football aggiorna la classifica qualche minuto dopo il fischio finale).
		$k = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(start) FROM ' . bnc_odds_table() . ' WHERE league_slug = %s AND start <= %s AND start > %s', $slugs[ $id ], gmdate( 'Y-m-d H:i:s', time() - 110 * MINUTE_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		if ( '' === $k ) {
			continue;
		}
		$m    = isset( $mark[ $id ] ) && is_array( $mark[ $id ] ) ? $mark[ $id ] : array( 'k' => isset( $mark[ $id ] ) ? (string) $mark[ $id ] : '', 't' => 0 ); // prima della 0.9.136 il segno era solo l'orario
		$kts  = strtotime( $k . ' UTC' );
		// 0.9.149: si continua ogni 15 minuti finche' la classifica cambia davvero, fino a 6 ore dal calcio d'inizio (Andrea: alle 2h30 API-Football a volte non l'ha ancora aggiornata).
		$todo = $m['k'] < $k || ( ( empty( $m['ok'] ) || time() < $kts + 150 * MINUTE_IN_SECONDS ) && time() < $kts + 6 * HOUR_IN_SECONDS && time() - (int) $m['t'] >= 15 * MINUTE_IN_SECONDS ); // fino a 2h30 sempre, per le partite allo stesso orario
		if ( ! $todo ) {
			continue;
		}
		if ( null === $all ) {
			$all = get_option( 'bnc_fd_standings', array() );
			$all = is_array( $all ) ? $all : array();
		}
		$prima = isset( $all[ $id ]['righe'] ) ? $all[ $id ]['righe'] : null;
		bnc_fd_fetch_standings( $l, $all ); // anche se fallisce si segna: si riprova al giro dopo i 15 minuti, poi resta l'aggiornamento di due volte al giorno
		$diff        = isset( $all[ $id ]['righe'] ) && $all[ $id ]['righe'] !== $prima;
		$changed     = $changed || $diff;
		$mark[ $id ] = array( 'k' => $k, 't' => time(), 'ok' => $diff || ( $m['k'] === $k && ! empty( $m['ok'] ) ) );
	}
	if ( null !== $all ) {
		update_option( 'bnc_fd_standings', $all, false );
		update_option( 'bnc_fd_after', $mark, false );
		if ( $changed ) { // la cache delle pagine si svuota solo se la classifica e' cambiata davvero
			bnc_schedule_page_cache_purge();
		}
	}
}
add_action( 'bnc_odds_sync', 'bnc_fd_after_match', 20 );

/** Legge la classifica di ogni campionato seguito. Una richiesta per campionato. */
function bnc_fd_sync() {
	$all = get_option( 'bnc_fd_standings', array() );
	$all = is_array( $all ) ? $all : array();
	$rep = array( 'ok' => 0, 'errori' => array() );
	// 0.9.10: piano e limite giornaliero, per la pagina di stato (una richiesta).
	$st = bnc_fd_get( '/status' );
	if ( ! is_wp_error( $st ) && isset( $st['subscription'] ) ) {
		update_option( 'bnc_fd_plan', array( 'plan' => (string) $st['subscription']['plan'], 'limit' => isset( $st['requests']['limit_day'] ) ? (int) $st['requests']['limit_day'] : 0 ), false );
	}
	foreach ( bnc_fd_leagues() as $l ) {
		$err = bnc_fd_fetch_standings( $l, $all );
		if ( $err ) {
			$rep['errori'][] = $err;
		} else {
			$rep['ok']++;
		}
	}
	update_option( 'bnc_fd_standings', $all, false );
	// 0.9.12: calendario dei campionati (da 2 giorni fa a 10 giorni avanti), una richiesta per campionato.
	if ( function_exists( 'bnc_fdm_sync_fixtures' ) ) {
		$rep['errori'] = array_merge( $rep['errori'], bnc_fdm_sync_fixtures() );
	}
	// 0.9.107: calendario completo della Serie A (una richiesta).
	if ( function_exists( 'bnc_cal_sync' ) ) {
		$rep['errori'] = array_merge( $rep['errori'], bnc_cal_sync() );
	}
	update_option( 'bnc_fd_state', array( 'quando' => gmdate( 'Y-m-d H:i:s' ), 'rep' => $rep ), false );
	return $rep;
}

/* ---------- Blocco Classifica campionato ---------- */

add_action( 'init', function () {
	register_block_type( 'betnero/classifica-campionato', array(
		'title'           => 'Classifica campionato',
		'editor_script'   => 'betnero-blocks-editor',
		'style'           => 'betnero-quote',
		'category'        => 'betnero',
		'supports'        => array( 'html' => false, 'align' => array( 'wide' ) ),
		'attributes'      => array(
			'campionato' => array( 'type' => 'number', 'default' => 135 ),
			'titolo'     => array( 'type' => 'string', 'default' => '' ),
			'align'      => array( 'type' => 'string' ),
			'className'  => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_fd_standings_block',
	) );
}, 21 );

/** Zona della classifica dalla descrizione di API-Football. */
/**
 * 0.9.127: zone fisse per i campionati in cui API-Football non le descrive (Serie B: promozione,
 * playoff, playout). [ id campionato => [ posizione => zona ] ].
 * 0.9.128: valgono solo dove API-Football non indica una zona.
 */
function bnc_fd_zone_rules() {
	return (array) apply_filters( 'bnc_fd_zone_rules', array(
		135 => array( 6 => 'uel' ), // 0.9.128: 6a in Conference League (API-Football non la segna)
		136 => array( 1 => 'pro', 2 => 'pro', 3 => 'po', 4 => 'po', 5 => 'po', 6 => 'po', 7 => 'po', 8 => 'po', 16 => 'plo', 17 => 'plo', 18 => 'rel', 19 => 'rel', 20 => 'rel' ),
	) );
}

function bnc_fd_zone( $desc ) {
	$d = strtolower( (string) $desc );
	if ( '' === $d ) {
		return '';
	}
	if ( preg_match( '/play[ -]?outs?/', $d ) ) {
		return 'plo';
	}
	if ( false !== strpos( $d, 'relegation' ) ) {
		return 'rel';
	}
	if ( false !== strpos( $d, 'champions league' ) ) {
		return 'ucl';
	}
	if ( false !== strpos( $d, 'europa' ) || false !== strpos( $d, 'conference' ) ) {
		return 'uel';
	}
	// dopo Champions ed Europa: in Serie A API-Football scrive "Promotion - Champions League"
	if ( false !== strpos( $d, 'promotion' ) ) {
		return preg_match( '/play[ -]?offs?/', $d ) ? 'po' : 'pro';
	}
	return '';
}

function bnc_fd_standings_render( $league_id, $titolo = '' ) {
	$all  = get_option( 'bnc_fd_standings', array() );
	$data = is_array( $all ) && isset( $all[ (int) $league_id ] ) ? $all[ (int) $league_id ] : null;
	if ( ! $data || empty( $data['righe'] ) ) {
		return '';
	}
	$l      = bnc_fd_league( $league_id );
	$nome   = $l ? $l['nome'] : 'Campionato';
	$season = (int) $data['stagione'];
	$titolo = '' !== $titolo ? $titolo : 'Classifica ' . $nome;
	$form   = array( 'W' => array( 'V', 'is-w', 'Vittoria' ), 'D' => array( 'N', 'is-d', 'Pareggio' ), 'L' => array( 'P', 'is-l', 'Sconfitta' ) );

	$h  = '<div class="bnc-cl"><div class="bnc-cl-head"><p class="bnc-cl-title">' . esc_html( $titolo ) . '</p>';
	$h .= '<span class="bnc-cl-season">Stagione ' . $season . '/' . substr( (string) ( $season + 1 ), -2 ) . '</span></div>';
	$h .= '<div class="bnc-cl-scroll"><table class="bnc-cl-table"><thead><tr>';
	$h .= '<th class="is-pos" scope="col">#</th><th class="is-team" scope="col">Squadra</th>';
	foreach ( array( 'G' => 'Giocate', 'V' => 'Vinte', 'N' => 'Pareggiate', 'P' => 'Perse', 'GF' => 'Gol fatti', 'GS' => 'Gol subiti', 'Pt' => 'Punti' ) as $k => $t ) {
		$h .= '<th scope="col"><abbr title="' . esc_attr( $t ) . '">' . esc_html( $k ) . '</abbr></th>';
	}
	$h .= '<th class="is-form" scope="col">Ultime 5</th></tr></thead><tbody>';
	$rules = bnc_fd_zone_rules();
	$rules = isset( $rules[ (int) $league_id ] ) ? $rules[ (int) $league_id ] : null;
	$used  = array();
	$pen   = array();
	foreach ( $data['righe'] as $r ) {
		$z  = bnc_fd_zone( $r['zona'] );
		$z  = '' === $z && $rules && isset( $rules[ (int) $r['pos'] ] ) ? $rules[ (int) $r['pos'] ] : $z;
		$used[ $z ] = 1;
		$diff       = 3 * (int) $r['v'] + (int) $r['n'] - (int) $r['pt'];
		if ( $diff > 0 ) {
			$pen[] = ( function_exists( 'bnc_odds_team' ) ? bnc_odds_team( $r['nome'] ) : $r['nome'] ) . ' ' . $diff . ( 1 === $diff ? ' punto' : ' punti' ) . ' di penalizzazione';
		}
		$h .= '<tr' . ( $z ? ' class="is-' . esc_attr( $z ) . '"' : '' ) . '><td class="is-pos">' . (int) $r['pos'] . '</td>';
		$h .= '<th class="is-team" scope="row"><span>' . ( $r['logo'] ? '<img src="' . esc_url( $r['logo'] ) . '" alt="" width="20" height="20" loading="lazy" decoding="async">' : '' ) . esc_html( function_exists( 'bnc_odds_team' ) ? bnc_odds_team( $r['nome'] ) : $r['nome'] ) . '</span></th>';
		foreach ( array( 'g', 'v', 'n', 'p', 'gf', 'gs' ) as $k ) {
			$h .= '<td>' . (int) $r[ $k ] . '</td>';
		}
		$h .= '<td class="is-pt">' . (int) $r['pt'] . '</td><td class="is-form"><span>';
		foreach ( bnc_fd_form5( $r['forma'] ) as $c ) {
			if ( isset( $form[ $c ] ) ) {
				$h .= '<i class="' . esc_attr( $form[ $c ][1] ) . '" title="' . esc_attr( $form[ $c ][2] ) . '">' . esc_html( $form[ $c ][0] ) . '</i>';
			}
		}
		$h .= '</span></td></tr>';
	}
	$h .= '</tbody></table></div>';
	// 0.9.127: legenda con le sole zone presenti (la Serie B non ha Champions ed Europa).
	$h .= '<p class="bnc-cl-legend">';
	foreach ( array( 'ucl' => 'Champions League', 'uel' => 'Europa e Conference League', 'pro' => 'Promozione', 'po' => 'Playoff', 'plo' => 'Playout', 'rel' => 'Retrocessione' ) as $k => $t ) {
		$h .= isset( $used[ $k ] ) ? '<span class="is-' . $k . '">' . esc_html( $t ) . '</span>' : '';
	}
	$h .= '</p>' . ( $pen ? '<p class="bnq-note">' . esc_html( implode( '; ', $pen ) ) . '.</p>' : '' );
	$h .= '<p class="bnq-note">Dati API-Football, aggiornati il ' . esc_html( wp_date( 'd/m H:i', strtotime( $data['agg'] . ' UTC' ) ) ) . '.</p></div>';
	return $h;
}

function bnc_fd_standings_block( $a ) {
	$id    = isset( $a['campionato'] ) ? (int) $a['campionato'] : 135;
	$inner = bnc_fd_standings_render( $id, isset( $a['titolo'] ) ? sanitize_text_field( $a['titolo'] ) : '' );
	if ( '' === $inner && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<p class="bnq-empty">Classifica non ancora letta: imposta la chiave e premi "Aggiorna adesso" in Operatori &gt; Dati calcio.</p>';
	}
	return $inner;
}

add_action( 'rest_api_init', function () {
	// Pubblico, come i dati gia' nella pagina: utile per controllare la classifica salvata.
	register_rest_route( 'betnero/v1', '/calcio/classifica', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'campionato' => array( 'type' => 'integer', 'default' => 135 ) ),
		'callback'            => function ( $req ) {
			$all  = get_option( 'bnc_fd_standings', array() );
			$id   = (int) $req['campionato'];
			$data = is_array( $all ) && isset( $all[ $id ] ) ? $all[ $id ] : null;
			$res  = rest_ensure_response( array(
				'campionato' => $id,
				'stagione'   => $data ? (int) $data['stagione'] : null,
				'aggiornata' => $data ? $data['agg'] : null,
				'squadre'    => $data ? count( $data['righe'] ) : 0,
				'html'       => bnc_fd_standings_render( $id ),
			) );
			$res->header( 'Cache-Control', 'public, max-age=300' );
			return $res;
		},
	) );
} );

function bnc_fd_plan_label() {
	$pl = (array) get_option( 'bnc_fd_plan', array() );
	return ! empty( $pl['limit'] ) ? number_format_i18n( (int) $pl['limit'] ) . ' (piano ' . ( '' !== $pl['plan'] ? $pl['plan'] : '?' ) . ')' : '100 (piano Free)';
}

/* ---------- Operatori > Dati calcio ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=' . BNC_POST_TYPE, 'Dati calcio (API-Football)', 'Dati calcio', 'manage_options', 'bnc-calcio', 'bnc_fd_page' );
}, 22 );

function bnc_fd_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$notice = array();
	if ( isset( $_POST['bnc_fd_action'] ) && check_admin_referer( 'bnc_fd' ) ) {
		$act = sanitize_key( wp_unslash( $_POST['bnc_fd_action'] ) );
		if ( 'key' === $act ) {
			$k = isset( $_POST['bnc_fd_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['bnc_fd_key'] ) ) ) : '';
			if ( '' !== $k ) {
				update_option( 'bnc_fd_key', $k, false );
				$st       = bnc_fd_get( '/status' );
				$notice[] = is_wp_error( $st )
					? array( 'error', 'Chiave salvata, ma API-Football risponde: ' . $st->get_error_message() )
					: array( 'success', 'Chiave salvata e funzionante. Piano: ' . ( isset( $st['subscription']['plan'] ) ? $st['subscription']['plan'] : '?' ) . '.' );
				if ( ! is_wp_error( $st ) ) {
					update_option( 'bnc_fd_plan', array( 'plan' => isset( $st['subscription']['plan'] ) ? (string) $st['subscription']['plan'] : '', 'limit' => isset( $st['requests']['limit_day'] ) ? (int) $st['requests']['limit_day'] : 0 ), false );
				}
			}
		}
		if ( 'key_delete' === $act ) {
			delete_option( 'bnc_fd_key' );
			$notice[] = array( 'success', 'Chiave cancellata: la lettura dei dati e\' ferma.' );
		}
		if ( 'leagues' === $act ) {
			$in  = isset( $_POST['bnc_fd'] ) ? (array) wp_unslash( $_POST['bnc_fd'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$out = array();
			foreach ( $in as $row ) {
				$id = isset( $row['id'] ) ? absint( $row['id'] ) : 0;
				$se = isset( $row['stagione'] ) ? absint( $row['stagione'] ) : 0;
				if ( $id && $se ) {
					$out[] = array( 'id' => $id, 'nome' => sanitize_text_field( isset( $row['nome'] ) ? $row['nome'] : '' ), 'stagione' => $se );
				}
			}
			update_option( 'bnc_fd_leagues', $out, false );
			$notice[] = array( 'success', count( $out ) . ' campionati salvati.' );
		}
		if ( 'sync' === $act ) {
			$rep      = bnc_fd_sync();
			$notice[] = array( empty( $rep['errori'] ) ? 'success' : 'warning', 'Classifiche lette: ' . $rep['ok'] . ( $rep['errori'] ? '. Errori: ' . implode( ' | ', $rep['errori'] ) : '.' ) );
		}
		bnc_fd_schedule();
	}

	$key   = bnc_fd_key();
	$cnt   = (array) get_option( 'bnc_fd_count', array() );
	$state = (array) get_option( 'bnc_fd_state', array() );
	$all   = (array) get_option( 'bnc_fd_standings', array() );
	$form  = function ( $action, $label, $class = 'button' ) {
		return '<form method="post" style="display:inline-block;margin:0 6px 6px 0">' . wp_nonce_field( 'bnc_fd', '_wpnonce', true, false ) . '<input type="hidden" name="bnc_fd_action" value="' . esc_attr( $action ) . '"><button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	};

	echo '<div class="wrap"><h1>Dati calcio (API-Football)</h1>';
	foreach ( $notice as $n ) {
		echo '<div class="notice notice-' . esc_attr( $n[0] ) . '"><p>' . esc_html( $n[1] ) . '</p></div>';
	}

	echo '<h2>1. Chiave</h2><p>La chiave si trova nella dashboard di API-Football, in Account &gt; My Access.</p>';
	if ( $key ) {
		echo '<p>Chiave salvata, finisce con <code>&hellip;' . esc_html( substr( $key, -4 ) ) . '</code>. Non viene mai mostrata per intero.</p>';
		echo $form( 'key_delete', 'Cancella la chiave' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<form method="post">';
	wp_nonce_field( 'bnc_fd' );
	echo '<input type="hidden" name="bnc_fd_action" value="key"><input type="text" name="bnc_fd_key" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true" style="-webkit-text-security:disc" class="regular-text" placeholder="' . ( $key ? 'Nuova chiave (per sostituirla)' : 'Incolla la chiave di API-Football' ) . '"> <button class="button button-primary">Salva la chiave</button></form>';

	if ( ! $key ) {
		echo '</div>';
		return;
	}

	echo '<h2>2. Campionati</h2><p>Id del campionato su API-Football (Serie A = 135) e stagione (l\'anno di inizio: 2024 = 2024/25). Il piano Free legge solo le stagioni dal 2022 al 2024.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'bnc_fd' );
	echo '<input type="hidden" name="bnc_fd_action" value="leagues"><table class="widefat striped" style="max-width:560px"><thead><tr><th>Nome</th><th>Id</th><th>Stagione</th></tr></thead><tbody>';
	$rows   = bnc_fd_leagues();
	$rows[] = array( 'id' => '', 'nome' => '', 'stagione' => '' );
	foreach ( $rows as $i => $l ) {
		echo '<tr><td><input type="text" name="bnc_fd[' . (int) $i . '][nome]" value="' . esc_attr( $l['nome'] ) . '" placeholder="Nuovo campionato"></td>';
		echo '<td><input type="number" min="1" name="bnc_fd[' . (int) $i . '][id]" value="' . esc_attr( $l['id'] ) . '" style="width:90px"></td>';
		echo '<td><input type="number" min="2000" max="2100" name="bnc_fd[' . (int) $i . '][stagione]" value="' . esc_attr( $l['stagione'] ) . '" style="width:90px"></td></tr>';
	}
	echo '</tbody></table><p class="description">Per togliere un campionato svuota il suo id. Ogni campionato costa una richiesta per aggiornamento (due al giorno).</p>';
	echo '<p><button class="button button-primary">Salva i campionati</button></p></form>';

	echo '<h2>3. Stato</h2><table class="widefat" style="max-width:720px"><tbody>';
	$next  = wp_next_scheduled( 'bnc_fd_sync' );
	$lines = array(
		'Prossimo aggiornamento automatico' => $next ? wp_date( 'd/m H:i', $next ) : 'non programmato',
		'Ultimo aggiornamento'              => ! empty( $state['quando'] ) ? wp_date( 'd/m H:i:s', strtotime( $state['quando'] . ' UTC' ) ) . ( ! empty( $state['rep']['errori'] ) ? ', errori: ' . implode( ' | ', $state['rep']['errori'] ) : ', riuscito' ) : '-',
		'Richieste di oggi'                 => ( isset( $cnt['d'] ) && gmdate( 'Ymd' ) === $cnt['d'] ? (int) $cnt['n'] : 0 ) . ' su ' . bnc_fd_plan_label(),
	);
	foreach ( bnc_fd_leagues() as $l ) {
		$d = isset( $all[ (int) $l['id'] ] ) ? $all[ (int) $l['id'] ] : null;
		$lines[ 'Classifica ' . $l['nome'] ] = $d ? count( $d['righe'] ) . ' squadre, stagione ' . (int) $d['stagione'] . ', letta il ' . wp_date( 'd/m H:i', strtotime( $d['agg'] . ' UTC' ) ) : 'non ancora letta';
	}
	foreach ( $lines as $k => $v ) {
		echo '<tr><th style="width:260px">' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>';
	}
	echo '</tbody></table><p>';
	echo $form( 'sync', 'Aggiorna adesso', 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</p><p class="description">Per mostrare la classifica in una pagina: blocco "Classifica campionato" (categoria Betnero).</p>';
	do_action( 'bnc_fd_page_after' );
	echo '</div>';
}

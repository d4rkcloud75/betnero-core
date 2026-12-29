<?php
/**
 * 0.9.298: banner dei cookie di Betnero e percorsi di chi accetta (Carmelo).
 *
 * - Spento finche' non si accende da Operatori > Comportamento: fino ad allora resta quello di Cookie Notice. ?prova-banner=1 lo mostra solo a chi amministra.
 * - bn_consenso = si | no, 180 giorni. Lo scrive anche il server: Safari cancella dopo 7 giorni i cookie scritti dallo script.
 * - Il "si" dato al banner di prima non vale per i percorsi, quindi si richiede. Il "no" di prima resta valido.
 * - bn_visita = codice casuale, solo dopo "Accetto", 90 giorni, illeggibile dagli script. Mai IP o altro sulla persona.
 * - Con "Rifiuto" il codice e i percorsi gia' salvati si cancellano subito.
 *
 * Passi (tabella bnc_perc): d = da fuori, p = pagina, a = strumento usato, b = bookmaker.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BNC_CONS_GIORNI = 180;
const BNC_PERC_GIORNI = 90;
const BNC_PERC_RIGHE  = 30000; // shortcut: tetto di passi al giorno, come BNC_USO_RIGHE
const BNC_PERC_LETTI  = 60000; // shortcut: passi letti per la scheda, i piu' recenti; oltre, le somme vanno fatte dal database
const BNC_PERC_AZIONI = array( 'Schedina aperta', 'Quota messa in schedina', 'Quota messa nel Bet Builder', 'Multipla equilibrata creata' );

function bnc_cons_on() {
	return get_option( 'bnc_cons_on' ) || ( isset( $_GET['prova-banner'] ) && current_user_can( 'manage_options' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function bnc_perc_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_perc';
}

add_action( 'plugins_loaded', function () {
	if ( get_option( 'bnc_perc_db' ) === '1' ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . bnc_perc_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		cod char(16) NOT NULL,
		quando datetime NOT NULL,
		disp char(1) NOT NULL,
		tipo char(1) NOT NULL,
		voce varchar(150) NOT NULL,
		PRIMARY KEY  (id),
		KEY cod (cod),
		KEY quando (quando)
	) {$wpdb->get_charset_collate()};" );
	update_option( 'bnc_perc_db', '1', false );
} );

add_action( 'bnc_data_auto_check', 'bnc_perc_pulisci' );
function bnc_perc_pulisci() {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . bnc_perc_table() . ' WHERE quando < %s', wp_date( 'Y-m-d H:i:s', time() - BNC_PERC_GIORNI * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
}

/* ---------- Banner ---------- */

add_action( 'wp_enqueue_scripts', 'bnc_cons_via_vecchio', 999 );
add_action( 'wp_footer', 'bnc_cons_via_vecchio', 1 );
function bnc_cons_via_vecchio() {
	if ( bnc_cons_on() ) {
		wp_dequeue_script( 'cookie-notice-front' );
		wp_dequeue_style( 'cookie-notice-front' );
	}
}

/** "Preferenze cookie" nel menu in fondo, accanto alla privacy. */
add_filter( 'render_block_core/navigation-link', function ( $html, $b ) {
	if ( ! bnc_cons_on() || '/privacy-policy.html' !== substr( (string) ( $b['attrs']['url'] ?? '' ), -20 ) ) {
		return $html;
	}
	return $html . '<li class="wp-block-navigation-item wp-block-navigation-link"><button type="button" class="wp-block-navigation-item__content bnck-apri">Preferenze cookie</button></li>';
}, 10, 2 );

add_action( 'wp_footer', function () {
	if ( ! bnc_cons_on() ) {
		return;
	}
	$css = '#cookie-notice{display:none!important}.bnck-apri{padding:0;border:0;background:none;color:inherit;font:inherit;cursor:pointer}.bnck-apri:hover{text-decoration:underline}'
		. '.bnck{position:fixed;left:0;right:0;bottom:0;z-index:2147483000;max-height:100vh;overflow:auto;border-top:1px solid #cfe0ec;border-radius:18px 18px 0 0;background:#fff;color:#1c1c28;box-shadow:0 -10px 34px rgba(8,30,52,.24);font-size:15px;line-height:1.5}.bnck[hidden]{display:none}'
		. '.bnck-in{position:relative;max-width:1200px;margin:0 auto;padding:18px 20px calc(16px + env(safe-area-inset-bottom))}.bnck strong{display:block;margin:0 44px 6px 0;font-size:18px;line-height:1.3;font-weight:800;outline:0}.bnck p{margin:0}.bnck a{color:#036AA9;font-weight:700;text-decoration:underline}'
		. '.bnck-ora{display:inline-block;margin:0 0 8px;padding:3px 12px;border-radius:12px;background:#e8f3fa;color:#0b4f7d;font-size:14px;font-weight:700}.bnck-ora:empty{display:none}'
		. '.bnck-b{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px}.bnck-b button{min-height:48px;padding:0 20px;border:0;border-radius:24px;background:#036AA9;color:#fff;font:inherit;font-size:16px;font-weight:800;cursor:pointer}.bnck-b button:hover{background:#02578b}.bnck button:focus-visible{outline:3px solid #EFA700;outline-offset:2px}'
		. '.bnck-x{position:absolute;top:8px;right:10px;display:grid;place-items:center;width:44px;height:44px;padding:0;border:0;background:none;color:inherit;cursor:pointer}'
		. '@media(min-width:900px){.bnck{border-radius:0}.bnck-in{display:grid;grid-template-columns:1fr auto;column-gap:36px;align-items:center;padding:18px 76px 18px 20px}.bnck-b{margin:0;grid-template-columns:150px 150px}.bnck-x{top:50%;margin-top:-22px}}'
		. 'html.bn-dark .bnck{border-color:#2B3A56;background:#141F35;color:#E8EDF5}html.bn-dark .bnck .bnck-x{color:#E8EDF5}html.bn-dark .bnck a{color:#6DB6E6}html.bn-dark .bnck-ora{background:#1C2942;color:#6DB6E6}';
	echo '<style id="bnck-css">' . $css . '</style><div class="bnck" id="bnck" role="region" aria-label="Preferenze cookie" hidden><div class="bnck-in"><div><strong tabindex="-1">I cookie su Betnero</strong><span class="bnck-ora"></span>' // phpcs:ignore WordPress.Security.EscapeOutput
		. '<p>Con il tuo consenso usiamo Google Analytics e un nostro codice casuale per capire quali pagine sono utili e come ci si muove tra una e l\'altra. Se rifiuti, il sito funziona allo stesso modo. <a href="' . esc_url( home_url( '/privacy-policy.html' ) ) . '">Leggi l\'informativa</a></p></div>'
		. '<div class="bnck-b"><button type="button" data-si="no">Rifiuto</button><button type="button" data-si="si">Accetto</button></div>'
		. '<button type="button" class="bnck-x" aria-label="Chiudi"><svg width="18" height="18" viewBox="0 0 18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 3l12 12M15 3L3 15"/></svg></button></div></div>'
		. '<script id="bnck-js">window.bnConsUrl=' . wp_json_encode( rest_url( 'betnero/v1/consenso' ) ) . ';' . file_get_contents( BETNERO_CORE_DIR . 'assets/js/consenso.js' ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.WP.AlternativeFunctions
}, 5 );

/** Il banner si vede subito, non alla prima interazione. */
add_filter( 'velox_delay_js_extra_exclusions', function ( $list ) {
	return array_merge( (array) $list, array( 'bnConsUrl', 'bnck-js' ) );
} );

/* ---------- Scelta e codice ---------- */

function bnc_cons_cookie( $nome, $val, $giorni, $script ) {
	setcookie( $nome, $val, array( 'expires' => time() + $giorni * DAY_IN_SECONDS, 'path' => '/', 'secure' => true, 'httponly' => ! $script, 'samesite' => 'Lax' ) );
}

/** Codice della visita, '' se non c'e' il consenso o i percorsi sono spenti. Se manca lo crea. */
function bnc_perc_cod( $si ) {
	if ( ! $si || ! get_option( 'bnc_cons_on' ) || ! get_option( 'bnc_uso_on' ) ) {
		return '';
	}
	$cod = isset( $_COOKIE['bn_visita'] ) && is_string( $_COOKIE['bn_visita'] ) ? $_COOKIE['bn_visita'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! preg_match( '/^[0-9a-f]{16}$/D', $cod ) ) {
		$cod = bin2hex( random_bytes( 8 ) );
		bnc_cons_cookie( 'bn_visita', $cod, BNC_PERC_GIORNI, false );
	}
	return $cod;
}

function bnc_cons_scegli( $si ) {
	global $wpdb;
	bnc_cons_cookie( 'bn_consenso', $si ? 'si' : 'no', BNC_CONS_GIORNI, true );
	if ( $si ) {
		bnc_perc_cod( true );
		return;
	}
	$cod = isset( $_COOKIE['bn_visita'] ) && is_string( $_COOKIE['bn_visita'] ) ? $_COOKIE['bn_visita'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( preg_match( '/^[0-9a-f]{16}$/D', $cod ) ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . bnc_perc_table() . ' WHERE cod = %s', $cod ) ); // phpcs:ignore WordPress.DB
	}
	bnc_cons_cookie( 'bn_visita', '', -1, false );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/consenso', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$s = (string) $req->get_body();
			if ( in_array( $s, array( 'si', 'no' ), true ) && wp_parse_url( (string) $req->get_header( 'origin' ), PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
				bnc_cons_scegli( 'si' === $s );
			}
			$r = new WP_REST_Response( null, 204 );
			$r->header( 'Cache-Control', 'no-store' );
			return $r;
		},
	) );
} );

/** Passi di una visita alla pagina, dalle righe gia' controllate da bnc_uso_salva(). */
function bnc_perc_salva( $pag, $disp, $righe ) {
	global $wpdb;
	$cod = bnc_perc_cod( 'si' === ( $_COOKIE['bn_consenso'] ?? '' ) );
	if ( '' === $cod ) {
		return;
	}
	$passi = array( 'd' => array(), 'p' => array(), 'a' => array(), 'b' => array() );
	foreach ( $righe as $r ) {
		list( , , , $tipo, $voce ) = $r;
		if ( 'v' === $tipo ) {
			$passi['p'][] = $pag;
		} elseif ( 'd' === $tipo && in_array( $voce, BNC_USO_FUORI, true ) && 'Ritorno o ricarica' !== $voce ) {
			$passi['d'][] = $voce;
		} elseif ( 'c' === $tipo && in_array( $voce, BNC_PERC_AZIONI, true ) ) {
			$passi['a'][] = $voce;
		} elseif ( 'b' === $tipo ) {
			$passi['b'][] = $voce;
		}
	}
	$ora = wp_date( 'Y-m-d H:i:s' );
	$val = array();
	foreach ( $passi as $tipo => $voci ) {
		foreach ( $voci as $voce ) {
			array_push( $val, $cod, $ora, $disp, $tipo, $voce );
		}
	}
	if ( ! $val ) {
		return;
	}
	$pieno = get_transient( 'bnc_perc_pieno' );
	if ( false === $pieno ) {
		$pieno = (int) ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . bnc_perc_table() . ' WHERE quando >= %s', wp_date( 'Y-m-d' ) ) ) >= BNC_PERC_RIGHE ); // phpcs:ignore WordPress.DB
		set_transient( 'bnc_perc_pieno', $pieno, 10 * MINUTE_IN_SECONDS );
	}
	if ( ! $pieno ) {
		$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . bnc_perc_table() . ' (cod, quando, disp, tipo, voce) VALUES ' . implode( ', ', array_fill( 0, count( $val ) / 5, '(%s, %s, %s, %s, %s)' ) ), ...$val ) ); // phpcs:ignore WordPress.DB
	}
}

/* ---------- Scheda Percorsi ---------- */

/** Visite del periodo, dalla piu' recente: cod, quando, passi (tipo, voce). Mezz'ora ferma = visita nuova. $pag: solo quelle che ci passano. */
function bnc_perc_visite( $pag, $giorni, $disp ) {
	global $wpdb;
	$q = 'SELECT cod, quando, tipo, voce FROM ' . bnc_perc_table() . ' WHERE quando >= %s';
	$v = array( wp_date( 'Y-m-d', time() - ( $giorni - 1 ) * DAY_IN_SECONDS ) );
	if ( '' !== $disp ) {
		$q  .= ' AND disp = %s';
		$v[] = $disp;
	}
	$righe  = (array) $wpdb->get_results( $wpdb->prepare( $q . ' ORDER BY id DESC LIMIT ' . BNC_PERC_LETTI, ...$v ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$visite = array();
	$aperta = array();
	foreach ( array_reverse( $righe ) as $r ) {
		$t = strtotime( $r['quando'] . ' UTC' );
		$i = $aperta[ $r['cod'] ] ?? null;
		if ( null === $i || $t - $visite[ $i ]['fine'] > 30 * MINUTE_IN_SECONDS ) {
			$i                     = count( $visite );
			$aperta[ $r['cod'] ]   = $i;
			$visite[ $i ]          = array( 'cod' => $r['cod'], 'quando' => $t, 'passi' => array() );
		}
		$visite[ $i ]['fine'] = $t;
		$u                    = end( $visite[ $i ]['passi'] );
		if ( ! $u || $u !== array( $r['tipo'], $r['voce'] ) ) { // la stessa pagina due volte di fila conta una volta
			$visite[ $i ]['passi'][] = array( $r['tipo'], $r['voce'] );
		}
	}
	return array_reverse( array_values( array_filter( $visite, function ( $x ) use ( $pag ) {
		return '' === $pag || in_array( array( 'p', $pag ), $x['passi'], true );
	} ) ) );
}

function bnc_perc_nome( $p ) {
	return 'b' === $p[0] ? 'Bookmaker: ' . ucwords( str_replace( '-', ' ', $p[1] ) ) : ( 'p' === $p[0] ? bnc_uso_nome( $p[1] ) : $p[1] );
}

function bnc_perc_dati( $visite ) {
	$x = array( 'percorsi' => array(), 'verso' => array(), 'fine' => array(), 'torna' => array( 'Lo stesso giorno' => 0, 'Il giorno dopo' => 0, 'Da 2 a 7 giorni dopo' => 0, 'Più di 7 giorni dopo' => 0 ), 'arrivano' => 0, 'persone' => array() );
	$dopo = array();
	foreach ( $visite as $v ) {
		$nomi = array_map( 'bnc_perc_nome', $v['passi'] );
		$k    = implode( ' › ', array_slice( $nomi, 0, 5 ) ) . ( count( $nomi ) > 5 ? ' › …' : '' );
		$x['percorsi'][ $k ] = ( $x['percorsi'][ $k ] ?? 0 ) + 1;
		$b = array_search( 'b', array_column( $v['passi'], 0 ), true );
		if ( false !== $b ) {
			$x['arrivano']++;
			$k                = implode( ' › ', array_slice( $nomi, max( 0, $b - 2 ), $b - max( 0, $b - 2 ) + 1 ) );
			$x['verso'][ $k ] = ( $x['verso'][ $k ] ?? 0 ) + 1;
		} else {
			$pagine = array_filter( $v['passi'], function ( $p ) { return 'p' === $p[0]; } );
			if ( $pagine ) {
				$k               = bnc_perc_nome( end( $pagine ) );
				$x['fine'][ $k ] = ( $x['fine'][ $k ] ?? 0 ) + 1;
			}
		}
		$x['persone'][ $v['cod'] ] = ( $x['persone'][ $v['cod'] ] ?? 0 ) + 1;
		if ( isset( $dopo[ $v['cod'] ] ) ) { // si va dalla piu' recente indietro
			$g = (int) round( ( strtotime( gmdate( 'Y-m-d', $dopo[ $v['cod'] ] ) . ' UTC' ) - strtotime( gmdate( 'Y-m-d', $v['quando'] ) . ' UTC' ) ) / DAY_IN_SECONDS );
			$x['torna'][ $g < 1 ? 'Lo stesso giorno' : ( $g < 2 ? 'Il giorno dopo' : ( $g < 8 ? 'Da 2 a 7 giorni dopo' : 'Più di 7 giorni dopo' ) ) ]++;
		}
		$dopo[ $v['cod'] ] = $v['quando'];
	}
	arsort( $x['percorsi'] );
	arsort( $x['verso'] );
	arsort( $x['fine'] );
	$x['torna'] = array_filter( $x['torna'] );
	return $x;
}

function bnc_perc_scheda( $pag, $giorni, $disp ) {
	bnc_perc_pulisci();
	$visite = bnc_perc_visite( $pag, $giorni, $disp );
	$x      = bnc_perc_dati( $visite );
	$n      = count( $visite );
	$pers   = count( $x['persone'] );
	$torna  = count( array_filter( $x['persone'], function ( $k ) { return $k > 1; } ) );
	$perc   = function ( $a, $b ) { return ( $b ? round( 100 * $a / $b ) : 0 ) . '%'; };
	$num    = function ( $k ) { return number_format( $k, 0, ',', '.' ); };
	$card   = function ( $t, $k, $s ) { return '<div class="bnc-card">' . $t . '<strong>' . $k . '</strong><span>' . $s . '</span></div>'; };
	$box    = function ( $t, $s, $c ) { return '<section class="bnc-card"><h2>' . $t . '</h2><p>' . $s . '</p>' . $c . '</section>'; };
	$ultime = '';
	foreach ( array_slice( $visite, 0, 20 ) as $v ) {
		$ultime .= '<tr><td>' . gmdate( 'd/m H:i', $v['quando'] ) . '</td><td>' . esc_html( strtoupper( substr( $v['cod'], 0, 4 ) ) ) . '</td><td>' . esc_html( implode( ' › ', array_map( 'bnc_perc_nome', array_slice( $v['passi'], 0, 15 ) ) ) ) . ( count( $v['passi'] ) > 15 ? ' › …' : '' ) . '</td></tr>';
	}
	return '<p>Solo chi ha premuto "Accetto". Può comportarsi in modo diverso dagli altri, quindi questi numeri non si sommano ai conteggi.' . ( '' === $pag ? '' : ' Qui ci sono le visite passate da ' . esc_html( bnc_uso_nome( $pag ) ) . '.' ) . '</p>'
		. '<div class="bnc-cards">' . $card( 'Visitatori', $num( $pers ), $num( $n ) . ( 1 === $n ? ' visita' : ' visite' ) ) . $card( 'Tornano', $perc( $torna, $pers ), 'almeno due visite nel periodo' ) . $card( 'Arrivano a un bookmaker', $perc( $x['arrivano'], $n ), $num( $x['arrivano'] ) . ' visite su ' . $num( $n ) ) . '</div><div class="bnc-uso-g">'
		. $box( 'Percorsi più comuni', 'I primi cinque passi di ogni visita.', bnc_uso_barre( $x['percorsi'], $n, 10 ) )
		. $box( 'La strada verso i bookmaker', 'I due passi prima del clic.', bnc_uso_barre( $x['verso'], $x['arrivano'], 10 ) )
		. $box( 'Dove si fermano', 'L\'ultima pagina di chi non arriva a un bookmaker.', bnc_uso_barre( $x['fine'], array_sum( $x['fine'] ), 10 ) )
		. $box( 'Dopo quanto tornano', 'Tempo tra una visita e la successiva.', bnc_uso_barre( $x['torna'], array_sum( $x['torna'] ) ) ) . '</div>'
		. ( $ultime ? '<section class="bnc-card bnc-uso-u"><h2>Ultime visite</h2><table class="widefat striped"><thead><tr><th>Quando</th><th>Codice</th><th>Percorso</th></tr></thead><tbody>' . $ultime . '</tbody></table></section>' : '' )
		. '<p>I percorsi si cancellano dopo ' . BNC_PERC_GIORNI . ' giorni, e subito se la persona cambia idea e preme "Rifiuto".</p>';
}

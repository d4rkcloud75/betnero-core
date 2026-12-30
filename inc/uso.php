<?php
/**
 * 0.9.293: comportamento dei visitatori, solo conteggi (Carmelo).
 *
 * - assets/js/uso.js conta in memoria e manda un solo messaggio quando si lascia la pagina. Niente cookie, niente salvato nel browser.
 * - Qui si sommano i conteggi del giorno: pagina, dispositivo, tipo, voce, quante volte. Mai IP, codici del visitatore o testi scritti da chi naviga.
 * - Chi ha premuto "Rifiuto", chi manda il segnale GPC, i collegati a WordPress e i bot non si contano.
 * - Spento finche' non si accende da Operatori > Comportamento.
 *
 * Tipi: v = pagina vista, d = da dove, c = clic, b = verso un bookmaker, s = percentuale di pagina, h = sezione, z = clic a vuoto,
 * m = punto toccato, per la mappa (0.9.296): tipo di elemento, indirizzo del link, posizione.
 * "Dove vanno dopo" non si salva: sono le righe "d" delle altre pagine che hanno questa come provenienza.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BNC_USO_PARTITE = '(partite)'; // tutte le pagine partita sotto una voce sola
const BNC_USO_GIORNI  = 400;
const BNC_USO_RIGHE   = 30000; // shortcut: tetto di righe al giorno contro chi manda voci inventate, da alzare se le pagine vere lo raggiungono
const BNC_USO_FUORI   = array( 'Motori di ricerca', 'Assistenti AI', 'Social', 'Altri siti', 'Diretto', 'Ritorno o ricarica' );

/** 0.9.294: ogni ora, non solo quando si apre la pagina. */
function bnc_uso_pulisci() {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . bnc_uso_table() . ' WHERE giorno < %s', wp_date( 'Y-m-d', time() - BNC_USO_GIORNI * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
}
add_action( 'bnc_data_auto_check', 'bnc_uso_pulisci' );

function bnc_uso_table() {
	global $wpdb;
	return $wpdb->prefix . 'bnc_uso';
}

add_action( 'plugins_loaded', function () {
	if ( get_option( 'bnc_uso_db' ) === '1' ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . bnc_uso_table() . " (
		giorno date NOT NULL,
		pag varchar(150) NOT NULL,
		disp char(1) NOT NULL,
		tipo char(1) NOT NULL,
		voce varchar(150) NOT NULL DEFAULT '',
		n int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (giorno,pag,disp,tipo,voce),
		KEY tipo_voce (tipo,voce)
	) {$wpdb->get_charset_collate()};" );
	update_option( 'bnc_uso_db', '1', false );
} );

/** Percorso di una pagina come lo contiamo, '' se non e' un percorso normale. */
function bnc_uso_pag( $path ) {
	$path = strtolower( (string) $path );
	if ( ! preg_match( '#^/[a-z0-9/_.-]{0,149}$#', $path ) ) {
		return '';
	}
	return preg_match( '#^/' . BNC_EV_ROOT . '/[^/]+/[^/]+/[^/.]+\.html$#', $path ) ? BNC_USO_PARTITE : $path;
}

function bnc_uso_firma( $pag ) {
	return substr( wp_hash( 'bnc_uso|' . $pag ), 0, 16 );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! get_option( 'bnc_uso_on' ) || ! bnc_ga4_enabled() || is_user_logged_in() || is_404() || is_search() ) {
		return;
	}
	$pag = bnc_uso_pag( wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( '' === $pag ) {
		return;
	}
	wp_enqueue_script( 'betnero-uso', BETNERO_CORE_URL . 'assets/js/uso.js', array(), BETNERO_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'betnero-uso', 'window.bnUso=' . wp_json_encode( array( 'u' => rest_url( 'betnero/v1/uso' ), 'p' => $pag, 'f' => bnc_uso_firma( $pag ), 'g' => (int) ( BNC_USO_PARTITE === $pag ) ) ) . ';', 'before' );
} );

/** 0.9.296: la pagina vera con sopra i clic, dentro Operatori > Comportamento. Solo per chi amministra. */
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['bnc-mappa'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	nocache_headers();
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	add_filter( 'show_admin_bar', '__return_false', 99 );
	add_action( 'wp_enqueue_scripts', function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
		$giorni = isset( $_GET['giorni'] ) ? min( 90, max( 1, (int) $_GET['giorni'] ) ) : 7;
		$pag    = bnc_uso_pag( wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ) );
		$punti  = '' === $pag ? array() : bnc_uso_voci( 'm', $pag, 't' === $_GET['bnc-mappa'] ? 't' : 'c', wp_date( 'Y-m-d', time() - ( $giorni - 1 ) * DAY_IN_SECONDS ), wp_date( 'Y-m-d' ) );
		// phpcs:enable
		wp_enqueue_script( 'betnero-uso', BETNERO_CORE_URL . 'assets/js/uso.js', array(), BETNERO_CORE_VERSION, true );
		wp_add_inline_script( 'betnero-uso', 'window.bnUso={k:1};window.bnMappa=' . wp_json_encode( isset( $_GET['esempio'] ) ? 'esempio' : (object) $punti, JSON_HEX_TAG ) . ';window.bnCalore=' . (int) ! empty( $_GET['calore'] ) . ';', 'before' );
		wp_enqueue_script( 'betnero-uso-mappa', BETNERO_CORE_URL . 'assets/js/uso-mappa.js', array( 'betnero-uso' ), BETNERO_CORE_VERSION, true );
	} );
	add_action( 'wp_head', function () {
		echo '<style>#cookie-notice,#bnck{display:none!important}</style>';
	} );
} );

/** Pagina da mostrare nella mappa: per le partite, che sono contate insieme, la prima in programma. */
function bnc_uso_mappa_url( $pag ) {
	if ( BNC_USO_PARTITE !== $pag ) {
		return '' === bnc_uso_pag( $pag ) ? '' : home_url( $pag );
	}
	foreach ( array_keys( bnc_sitemap_eventi_urls() ) as $u ) {
		if ( BNC_USO_PARTITE === bnc_uso_pag( wp_parse_url( $u, PHP_URL_PATH ) ) ) {
			return $u;
		}
	}
	return '';
}

/** I riquadri della mappa: telefono e computer, ognuno con i suoi clic. */
function bnc_uso_mappa( $pag, $giorni, $disp, $es = false, $cal = false ) {
	$url = '' === $pag ? '' : bnc_uso_mappa_url( $pag );
	if ( '' === $url ) {
		return '<p>Scegli una pagina in alto per vedere la mappa.</p>';
	}
	$h = ( $es ? '<div class="notice notice-warning inline"><p><strong>Numeri di esempio, non sono clic veri.</strong> <button class="button" form="bnc-uso-f" name="esempio" value="">Torna ai numeri veri</button></p></div>' : '<p><button class="button" form="bnc-uso-f" name="esempio" value="1">Mostra numeri di esempio</button></p>' )
		. '<p>' . ( $cal ? 'Più il colore è caldo, più quel punto è stato toccato' : 'Il numero è quante volte è stato toccato quel punto' ) . ' negli ultimi ' . (int) $giorni . ' giorni.' . ( $cal ? ' La macchia sta al centro del pulsante, non nel punto esatto del dito.' : '' ) . ' Quote e partite cambiano ogni giorno: per loro conta il posto nella pagina, non la squadra.' . ( BNC_USO_PARTITE === $pag ? ' La pagina è solo un esempio: i clic sono di tutte le partite insieme.' : '' ) . ' I punti dentro finestre e schede chiuse si vedono aprendole.</p><p class="bnc-uso-leg' . ( $cal ? ' is-cal' : '' ) . '">Pochi clic <i></i> Molti clic</p><div class="bnc-uso-m">';
	foreach ( array( 't' => array( 'Telefono', 390 ), 'c' => array( 'Computer e tablet', 1366 ) ) as $k => $d ) {
		if ( '' !== $disp && $disp !== $k ) {
			continue;
		}
		$h .= '<section class="is-' . $k . '"><h2>' . $d[0] . '</h2><div><iframe title="Mappa dei clic, ' . esc_attr( $d[0] ) . '" src="' . esc_url( add_query_arg( array( 'bnc-mappa' => $k, 'giorni' => (int) $giorni ) + ( $es ? array( 'esempio' => 1 ) : array() ) + ( $cal ? array( 'calore' => 1 ) : array() ), $url ) ) . '" width="' . $d[1] . '" height="800"></iframe></div></section>';
	}
	// la pagina del computer e' larga 1366px: si rimpicciolisce fino a stare nel riquadro
	return $h . '</div><script>(function(){var d=document.querySelector(".bnc-uso-m .is-c div"),f=d&&d.firstChild;function m(){var s=Math.min(1,d.clientWidth/1366);f.style.transform="scale("+s+")";f.height=800/s}if(d){m();addEventListener("resize",m)}}())</script>';
}

/** Velox non deve ritardarlo: chi legge e se ne va senza toccare nulla e' proprio quello da contare. */
add_filter( 'velox_delay_js_extra_exclusions', function ( $list ) {
	return array_merge( (array) $list, array( 'betnero-uso', 'uso.js', 'uso.min.js' ) );
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/uso', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$o = (string) $req->get_header( 'origin' );
			if ( get_option( 'bnc_uso_on' ) && wp_parse_url( $o, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) && ! preg_match( '/bot|crawl|spider|slurp|headless|lighthouse|preview|monitor|curl|python/i', (string) $req->get_header( 'user_agent' ) ) ) {
				bnc_uso_salva( json_decode( substr( (string) $req->get_body(), 0, 20000 ), true ) );
			}
			$r = new WP_REST_Response( null, 204 ); // sendBeacon non legge la risposta
			$r->header( 'Cache-Control', 'no-store' );
			return $r;
		},
	) );
} );

/** Somma i conteggi di una visita alla pagina. Restituisce quante voci ha preso. */
function bnc_uso_salva( $d ) {
	global $wpdb;
	if ( ! is_array( $d ) || ! isset( $d['p'], $d['f'], $d['r'] ) || ! is_string( $d['p'] ) || ! is_string( $d['f'] ) || ! is_array( $d['r'] ) || ! hash_equals( bnc_uso_firma( $d['p'] ), $d['f'] ) ) {
		return 0;
	}
	$oggi  = wp_date( 'Y-m-d' );
	$righe = array();
	foreach ( array_slice( $d['r'], 0, 80 ) as $r ) {
		if ( ! is_array( $r ) || ! isset( $r[0], $r[1], $r[2] ) || ! is_string( $r[0] ) || ! is_string( $r[1] ) || ! in_array( $r[0], array( 'v', 'd', 'c', 'b', 's', 'h', 'z', 'm' ), true ) ) {
			continue;
		}
		$voce = trim( sanitize_text_field( $r[1] ) );
		if ( 'v' === $r[0] ) {
			$voce = '';
		} elseif ( 'd' === $r[0] && ! in_array( $voce, BNC_USO_FUORI, true ) ) {
			$voce = bnc_uso_pag( $voce );
			$voce = '' === $voce ? 'Altri siti' : $voce;
		} elseif ( 's' === $r[0] && ! in_array( $voce, array( '25', '50', '75', '100' ), true ) ) {
			continue;
		} elseif ( 'b' === $r[0] && ! preg_match( '/^[a-z0-9-]{2,60}$/', $voce ) ) {
			continue;
		} elseif ( 'm' === $r[0] && ! preg_match( '#^[a-z0-9. -]{1,60}\|[A-Za-z0-9/_.-]*\|\d{1,4}$#', $voce ) ) {
			continue;
		} elseif ( '' === $voce || mb_strlen( $voce ) > 120 ) {
			continue;
		}
		$n = in_array( $r[0], array( 'c', 'b', 'z', 'm' ), true ) ? min( 50, max( 1, (int) $r[2] ) ) : 1;
		$righe[ $r[0] . '|' . $voce ] = array( $oggi, $d['p'], 't' === ( $d['d'] ?? '' ) ? 't' : 'c', $r[0], $voce, $n );
	}
	if ( ! $righe ) {
		return 0;
	}
	$pieno = get_transient( 'bnc_uso_pieno' );
	if ( false === $pieno ) {
		$pieno = (int) ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . bnc_uso_table() . ' WHERE giorno = %s', $oggi ) ) >= BNC_USO_RIGHE ); // phpcs:ignore WordPress.DB
		set_transient( 'bnc_uso_pieno', $pieno, 10 * MINUTE_IN_SECONDS );
	}
	if ( $pieno ) {
		return 0;
	}
	bnc_perc_salva( $d['p'], 't' === ( $d['d'] ?? '' ) ? 't' : 'c', $righe );
	ksort( $righe ); // sempre nello stesso ordine: due visite insieme non si bloccano a vicenda
	$wpdb->query( $wpdb->prepare( // phpcs:ignore WordPress.DB
		'INSERT INTO ' . bnc_uso_table() . ' (giorno, pag, disp, tipo, voce, n) VALUES ' . implode( ', ', array_fill( 0, count( $righe ), '(%s, %s, %s, %s, %s, %d)' ) ) . ' ON DUPLICATE KEY UPDATE n = n + VALUES(n)',
		...array_merge( ...array_values( $righe ) )
	) );
	return count( $righe );
}

/* ---------- Pagina Operatori > Comportamento ---------- */

/** Voci di un tipo sommate nel periodo, dalla piu' alta. $pag '' = tutto il sito, $disp '' = tutti. */
function bnc_uso_voci( $tipo, $pag, $disp, $da, $a, $campo = 'voce' ) {
	global $wpdb;
	$q = 'SELECT ' . ( 'pag' === $campo ? 'pag' : 'voce' ) . ' AS k, SUM(n) AS n FROM ' . bnc_uso_table() . ' WHERE giorno BETWEEN %s AND %s AND tipo = %s';
	$v = array( $da, $a, $tipo );
	if ( '' !== $pag ) {
		$q  .= 'pag' === $campo ? ' AND voce = %s' : ' AND pag = %s';
		$v[] = $pag;
	}
	if ( '' !== $disp ) {
		$q  .= ' AND disp = %s';
		$v[] = $disp;
	}
	$out = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( $q . ' GROUP BY k ORDER BY n DESC, k LIMIT ' . ( 'pag' === $campo ? 5000 : 500 ), ...$v ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
		$out[ (string) $r['k'] ] = (int) $r['n'];
	}
	return $out;
}

/** Tutti i numeri della pagina, gia' pronti da mostrare. */
function bnc_uso_dati( $pag, $giorni, $disp ) {
	$oggi = new DateTimeImmutable( wp_date( 'Y-m-d' ) );
	$g    = function ( $n ) use ( $oggi ) {
		return $oggi->modify( '-' . $n . ' days' )->format( 'Y-m-d' );
	};
	$da   = $g( $giorni - 1 );
	$a    = $g( 0 );
	$t    = function ( $tipo ) use ( $pag, $disp, $da, $a ) {
		return bnc_uso_voci( $tipo, $pag, $disp, $da, $a );
	};
	$x = array( 'viste' => array_sum( $t( 'v' ) ), 'prima' => array_sum( bnc_uso_voci( 'v', $pag, $disp, $g( 2 * $giorni - 1 ), $g( $giorni ) ) ), 'clic' => $t( 'c' ), 'book' => $t( 'b' ), 'scorri' => $t( 's' ), 'sezioni' => $t( 'h' ), 'vuoto' => $t( 'z' ), 'da' => $t( 'd' ) );
	if ( '' === $pag ) { // tutto il sito: le provenienze interne sono una voce sola
		$fuori    = array_intersect_key( $x['da'], array_flip( BNC_USO_FUORI ) );
		$dentro   = array_sum( $x['da'] ) - array_sum( $fuori );
		$x['da']  = $fuori + ( $dentro ? array( 'Altre pagine del sito' => $dentro ) : array() );
		$x['poi'] = bnc_uso_voci( 'v', '', $disp, $da, $a, 'pag' );
		arsort( $x['da'] );
	} else {
		$x['poi'] = bnc_uso_voci( 'd', $pag, $disp, $da, $a, 'pag' );
		$esce     = $x['viste'] - array_sum( $x['poi'] );
		if ( $esce > 0 ) {
			$x['poi']['Escono dal sito'] = $esce;
			arsort( $x['poi'] );
		}
	}
	return $x;
}

/** "Serie A" da /scommesse-sportive/calcio/serie-a.html */
function bnc_uso_nome( $pag ) {
	if ( BNC_USO_PARTITE === $pag ) {
		return 'Pagine delle partite';
	}
	if ( '' === $pag || '/' !== $pag[0] ) {
		return $pag;
	}
	$s = preg_replace( '/\.html$/', '', basename( $pag ) );
	return '' === trim( $pag, '/' ) ? 'Home' : ucwords( str_replace( array( '-', '_' ), ' ', $s ) );
}

/** Barre: le prime $max voci, le altre sommate in grigio. $su = 100%. */
function bnc_uso_barre( $v, $su, $max = 8, $perc = false, $somma = true ) {
	if ( ! $v || ! $su ) {
		return '<p class="bnc-uso-0">Ancora nessun dato nel periodo scelto.</p>';
	}
	$resto = array_slice( $v, $max, null, true );
	$v     = array_slice( $v, 0, $max, true );
	$alto  = $perc ? $su : max( $v );
	if ( $resto && $somma ) {
		$v[ 'Altro (' . count( $resto ) . ')' ] = array_sum( $resto );
	}
	$h = '<table class="bnc-uso-b">';
	foreach ( $v as $k => $n ) {
		$k     = (string) $k;
		$p     = 100 * $n / $su;
		$p     = $p > 0 && $p < 1 ? '&lt;1%' : round( min( 100, $p ) ) . '%';
		$h    .= '<tr' . ( 0 === strpos( $k, 'Altro (' ) ? ' class="is-altro"' : '' /* senza barra: schiaccerebbe le altre */ ) . '><th scope="row">' . esc_html( bnc_uso_nome( $k ) ) . ( '/' === substr( $k, 0, 1 ) && '/' !== $k ? '<small>' . esc_html( $k ) . '</small>' : '' ) . '</th><td><i style="width:' . round( min( 100, 100 * $n / $alto ), 1 ) . '%"></i></td>'
			. ( $perc ? '' : '<td class="n">' . esc_html( number_format( $n, 0, ',', '.' ) ) . '</td>' ) . ( $somma || $perc ? '<td class="' . ( $perc ? 'n' : 'p' ) . '">' . $p . '</td>' : '' ) . '</tr>';
	}
	return $h . '</table>';
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=' . BNC_POST_TYPE, 'Comportamento', 'Comportamento', 'manage_options', 'bnc-uso', 'bnc_uso_page' );
} );

/** 0.9.309: percorsi di tutte le pagine pubblicate, per aprire anche quelle senza visite. Le singole partite sono gia' una voce sola. */
function bnc_uso_tutte() {
	$out = get_transient( 'bnc_uso_tutte' );
	if ( is_array( $out ) ) {
		return $out;
	}
	$url = array_keys( bnc_sitemap_eventi_urls() ); // campionati senza pagina WordPress
	foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => -1, 'update_post_meta_cache' => false ) ) as $p ) {
		$url[] = get_permalink( $p );
	}
	foreach ( get_categories() as $c ) {
		$url[] = get_category_link( $c );
	}
	$out = array();
	foreach ( $url as $u ) {
		$p = (string) wp_parse_url( $u, PHP_URL_PATH );
		if ( '' !== $p && bnc_uso_pag( $p ) === $p ) {
			$out[ $p ] = 0;
		}
	}
	ksort( $out );
	set_transient( 'bnc_uso_tutte', $out, HOUR_IN_SECONDS );
	return $out;
}

/** 0.9.308: ricerca tra le pagine dell'elenco. Ogni parola deve iniziare una parola dell'indirizzo; periodo, dispositivo e vista restano quelli scelti. */
const BNC_USO_CERCA = <<<'HTML'
<script id="bnc-uso-cerca">
( function () {
	var f = document.getElementById( 'bnc-uso-f' ), c = f.querySelector( '[type=search]' ), l = f.querySelector( '.bnc-uso-l' ), s = f.elements.pag;
	function pulito( t ) {
		return ' ' + t.toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9]+/g, ' ' ).trim();
	}
	function cerca() {
		var p = pulito( c.value ).split( ' ' ).filter( Boolean );
		l.textContent = '';
		l.hidden = ! p.length;
		if ( ! p.length ) {
			return;
		}
		[].forEach.call( s.options, function ( o ) {
			var t = pulito( o.text.replace( / \([\d.]+\)$/, '' ) ), b;
			if ( p.every( function ( w ) { return t.indexOf( ' ' + w ) > -1; } ) ) {
				b = document.createElement( 'button' );
				b.type = 'button';
				b.textContent = o.text;
				b.onclick = function () { s.value = o.value; f.submit(); };
				l.appendChild( b );
			}
		} );
		if ( ! l.firstChild ) {
			l.textContent = 'Nessuna pagina con questo nome.';
		}
	}
	c.addEventListener( 'input', cerca );
	c.addEventListener( 'focus', cerca );
	f.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && e.target === c ) { // apre la prima trovata
			e.preventDefault();
			l.querySelector( 'button' ) && l.querySelector( 'button' ).click();
		} else if ( 'Escape' === e.key ) {
			l.hidden = true;
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		l.hidden = l.hidden || ! e.target.closest( '.bnc-uso-c' );
	} );
}() );
</script>
HTML;

function bnc_uso_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	echo '<div class="wrap bnc-uso"><h1>Comportamento</h1><p>Cosa toccano e dove vanno i visitatori. Numeri e mappa sono solo conteggi, senza dati personali.</p>';
	if ( isset( $_POST['bnc_uso_action'] ) && check_admin_referer( 'bnc_uso' ) ) {
		$ban = 0 === strpos( sanitize_key( $_POST['bnc_uso_action'] ), 'banner-' );
		update_option( $ban ? 'bnc_cons_on' : 'bnc_uso_on', in_array( $_POST['bnc_uso_action'], array( 'accendi', 'banner-accendi' ), true ) ? 1 : 0 );
		wp_schedule_single_event( time() + 5, 'bnc_purge_page_cache' ); // le pagine in cache hanno la configurazione vecchia
		echo '<div class="notice notice-success"><p>' . ( $ban ? 'Banner ' . ( get_option( 'bnc_cons_on' ) ? 'nuovo acceso' : 'nuovo spento, torna quello di prima' ) . ': le pagine si aggiornano tra poco.' : ( get_option( 'bnc_uso_on' ) ? 'Raccolta accesa: i primi numeri arrivano appena le pagine si aggiornano.' : 'Raccolta spenta. I dati già raccolti restano.' ) ) . '</p></div>';
	}
	bnc_uso_pulisci();
	$on = (bool) get_option( 'bnc_uso_on' );
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$pag    = isset( $_GET['pag'] ) ? sanitize_text_field( wp_unslash( $_GET['pag'] ) ) : '';
	$giorni = isset( $_GET['giorni'] ) && in_array( (int) $_GET['giorni'], array( 28, 90 ), true ) ? (int) $_GET['giorni'] : 7;
	$disp   = isset( $_GET['disp'] ) && in_array( $_GET['disp'], array( 't', 'c' ), true ) ? sanitize_key( $_GET['disp'] ) : '';
	$vista  = isset( $_GET['vista'] ) && in_array( $_GET['vista'], array( 'mappa', 'percorsi' ), true ) ? sanitize_key( $_GET['vista'] ) : ( empty( $_GET['mappa'] ) ? '' : 'mappa' );
	$es     = 'mappa' === $vista && ! empty( $_GET['esempio'] );
	$cal    = ! empty( $_GET['calore'] );
	// phpcs:enable
	$pagine = bnc_uso_voci( 'v', '', '', wp_date( 'Y-m-d', time() - 90 * DAY_IN_SECONDS ), wp_date( 'Y-m-d' ), 'pag' );
	if ( BNC_USO_PARTITE === $pag || ( '' !== $pag && bnc_uso_pag( $pag ) === $pag ) ) {
		$pagine += array( $pag => 0 ); // 0.9.297: senza dati non era nell'elenco e cambiando periodo si perdeva
	}
	if ( 'mappa' === $vista ) { // le pagine principali ci sono anche prima dei primi dati
		$pag     = '' === $pag ? '/' . BNC_EV_ROOT . '/calcio/serie-a.html' : $pag;
		$pagine += array_fill_keys( array( '/', '/' . BNC_EV_ROOT . '.html', '/' . BNC_EV_ROOT . '/calcio.html', '/' . BNC_EV_ROOT . '/calcio/serie-a.html', BNC_USO_PARTITE, '/casino.html' ), 0 );
	}
	$pagine += bnc_uso_tutte();
	$scelta = function ( $nome, $val, $voci ) {
		$h = '';
		foreach ( $voci as $k => $t ) {
			$h .= '<label class="button' . ( (string) $k === (string) $val ? ' button-primary' : '' ) . '"><input type="radio" name="' . $nome . '" value="' . esc_attr( $k ) . '"' . ( (string) $k === (string) $val ? ' checked' : '' ) . ' onchange="this.form.submit()">' . esc_html( $t ) . '</label>';
		}
		return '<span class="bnc-uso-s">' . $h . '</span>';
	};
	echo '<form method="get" id="bnc-uso-f" class="bnc-uso-f">' . ( $es ? '<input type="hidden" name="esempio" value="1">' : '' ) . '<input type="hidden" name="post_type" value="' . esc_attr( BNC_POST_TYPE ) . '"><input type="hidden" name="page" value="bnc-uso"><span class="bnc-uso-c"><input type="search" placeholder="Cerca una pagina" aria-label="Cerca una pagina" autocomplete="off"><span class="bnc-uso-l" role="status" hidden></span></span><select name="pag" aria-label="Pagina" onchange="this.form.submit()"><option value="">Tutte le pagine</option>';
	foreach ( $pagine as $k => $n ) {
		echo '<option value="' . esc_attr( $k ) . '"' . ( $k === $pag ? ' selected' : '' ) . '>' . esc_html( BNC_USO_PARTITE === $k || '/' === $k ? bnc_uso_nome( $k ) : $k ) . ' (' . esc_html( number_format( $n, 0, ',', '.' ) ) . ')</option>';
	}
	echo '</select>' . $scelta( 'giorni', $giorni, array( 7 => '7 giorni', 28 => '28 giorni', 90 => '90 giorni' ) ) . $scelta( 'disp', $disp, array( '' => 'Tutti', 't' => 'Telefono', 'c' => 'Computer e tablet' ) ) . $scelta( 'vista', $vista, array( '' => 'Numeri', 'mappa' => 'Mappa dei clic', 'percorsi' => 'Percorsi' ) ) . ( 'mappa' === $vista ? $scelta( 'calore', $cal ? 1 : '', array( '' => 'Riquadri', 1 => 'Calore' ) ) : '' ) . '</form>' . BNC_USO_CERCA; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( $vista ) {
		echo ( 'mappa' === $vista ? bnc_uso_mappa( $pag, $giorni, $disp, $es, $cal ) : bnc_perc_scheda( $pag, $giorni, $disp ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}

	$x    = bnc_uso_dati( $pag, $giorni, $disp );
	$v    = $x['viste'];
	$num  = function ( $n, $d = 0 ) {
		return number_format( $n, $d, ',', '.' );
	};
	$book = array();
	foreach ( $x['book'] as $k => $n ) {
		$book[ ucwords( str_replace( '-', ' ', $k ) ) ] = $n;
	}
	$clic = array_sum( $x['clic'] );
	$tb   = array_sum( $book );
	$perc = function ( $k ) use ( $x, $v ) {
		return $v ? round( min( 100, 100 * ( $x['scorri'][ $k ] ?? 0 ) / $v ) ) . '%' : '0%';
	};
	$box  = function ( $t, $s, $c ) {
		return '<section class="bnc-card"><h2>' . $t . '</h2><p>' . $s . '</p>' . $c . '</section>';
	};
	$card = function ( $t, $n, $s ) {
		return '<div class="bnc-card">' . $t . '<strong>' . $n . '</strong><span>' . $s . '</span></div>';
	};
	$var  = $x['prima'] ? sprintf( '%+d%%', round( 100 * ( $v - $x['prima'] ) / $x['prima'] ) ) . ' sui ' . $giorni . ' giorni prima' : 'Nessun periodo prima da confrontare';
	$strum = array_intersect_key( $x['clic'], array_flip( array( 'Schedina aperta', 'Quota messa in schedina', 'Quota messa nel Bet Builder', 'Multipla equilibrata creata' ) ) );
	$sez  = $x['sezioni'];
	if ( '' === $pag || ! $sez ) { // tutto il sito: i titoli delle pagine non si sommano, si usa quanto si scorre
		$sez = array();
		foreach ( array( 25, 50, 75, 100 ) as $q ) {
			$sez[ 100 === $q ? 'Fondo della pagina' : $q . '% della pagina' ] = $x['scorri'][ $q ] ?? 0;
		}
		$sez = array_filter( $sez );
	}
	echo '<div class="bnc-cards">' . $card( 'Pagine viste', $num( $v ), $var ) . $card( 'Clic', $num( $clic ), $num( $v ? $clic / $v : 0, 1 ) . ' per ogni pagina vista' ) . $card( 'Clic verso i bookmaker', $num( $tb ), $num( $v ? 100 * $tb / $v : 0, 1 ) . ' ogni 100 pagine viste' ) . $card( 'Arrivano a metà pagina', $perc( 50 ), $perc( 100 ) . ' arriva in fondo' ) . '</div><div class="bnc-uso-g">' // phpcs:ignore WordPress.Security.EscapeOutput
		. $box( 'Cosa toccano', 'I punti più toccati.', bnc_uso_barre( $x['clic'], $clic, 10 ) )
		. $box( 'Fin dove scorrono', 'Quante pagine viste ci arrivano.', bnc_uso_barre( $sez, $v, 12, true, false ) )
		. $box( 'Da dove arrivano', 'La pagina o il sito subito prima.', bnc_uso_barre( $x['da'], array_sum( $x['da'] ) ) )
		. ( '' === $pag ? $box( 'Pagine più viste', 'Scegline una in alto per vederne i dettagli.', bnc_uso_barre( $x['poi'], $v ) ) : $box( 'Dove vanno dopo', 'La pagina aperta subito dopo. "Escono" comprende chi torna indietro con il tasto del browser.', bnc_uso_barre( $x['poi'], max( $v, array_sum( $x['poi'] ) ) ) ) )
		. $box( 'Verso i bookmaker', 'I clic che portano sul sito di un operatore.', bnc_uso_barre( $book, $tb, 10 ) )
		. $box( 'Uso degli strumenti', 'Quante volte sono stati usati.', bnc_uso_barre( $strum, max( 1, array_sum( $strum ) ), 8, false, false ) )
		. $box( 'Clic a vuoto', 'Punti toccati almeno tre volte di fila che non fanno nulla: spesso chi li tocca si aspetta un link.', bnc_uso_barre( $x['vuoto'], max( 1, array_sum( $x['vuoto'] ) ), 10, false, false ) ) . '</div>';
	echo '<p>Bot, persone collegate a WordPress e chi ha premuto "Rifiuto" sul banner non vengono contati. Non si contano le persone: chi apre due volte la pagina vale due pagine viste. I dati si cancellano dopo ' . (int) BNC_USO_GIORNI . ' giorni.</p><form method="post">';
	wp_nonce_field( 'bnc_uso' );
	echo '<p><strong>Raccolta ' . ( $on ? 'accesa' : 'spenta' ) . '.</strong> ' . ( $on ? '' : 'Prima di accenderla, aggiorna l\'informativa privacy. ' ) . '<button class="button' . ( $on ? '' : ' button-primary' ) . '" name="bnc_uso_action" value="' . ( $on ? 'spegni' : 'accendi' ) . '">' . ( $on ? 'Spegni' : 'Accendi' ) . ' la raccolta</button></p>';
	$ban = (bool) get_option( 'bnc_cons_on' );
	echo '<p><strong>Banner cookie nuovo ' . ( $ban ? 'acceso' : 'spento' ) . '.</strong> ' . ( $ban ? '' : 'Prima di accenderlo, aggiorna l\'informativa privacy: chiede il consenso anche per i percorsi. ' ) . '<button class="button" name="bnc_uso_action" value="banner-' . ( $ban ? 'spegni' : 'accendi' ) . '">' . ( $ban ? 'Spegni' : 'Accendi' ) . ' il banner nuovo</button> <a class="button" target="_blank" href="' . esc_url( home_url( '/?prova-banner=1' ) ) . '">Provalo solo tu</a></p></form></div>';
}

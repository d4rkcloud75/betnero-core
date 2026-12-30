<?php
if ( 'cli' === PHP_SAPI && getenv( 'BNC_DB' ) ) { // da riga di comando i cookie non si leggono: il test gira dentro il server di prova di PHP
	$p = proc_open( array( PHP_BINARY, '-S', '127.0.0.1:8397', __FILE__ ), array( 2 => array( 'file', '/dev/null', 'w' ) ), $x );
	for ( $i = 0, $r = false; $i < 50 && false === $r; $i++ ) {
		usleep( 100000 );
		$r = @file_get_contents( 'http://127.0.0.1:8397/' );
	}
	proc_terminate( $p );
	echo $r;
	exit( false === strpos( $r, 'ERRORE' ) && false !== strpos( $r, 'FINE' ) ? 0 : 1 );
}
ob_start(); // setcookie() vuole l'uscita ferma
// BNC_DB=/percorso/socket php tools/test-uso.php : conteggi di uso con un MySQL vero (database "t"). Senza BNC_DB si salta.
if ( ! getenv( 'BNC_DB' ) ) {
	echo "ok   saltato: manca BNC_DB\n";
	exit;
}
define( 'ABSPATH', sys_get_temp_dir() . '/bnc-wp/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'BNC_EV_ROOT', 'scommesse-sportive' );
define( 'BNC_POST_TYPE', 'op' );
@mkdir( ABSPATH . 'wp-admin/includes', 0777, true );
file_put_contents( ABSPATH . 'wp-admin/includes/upgrade.php', '<?php' );
require __DIR__ . '/finto-wpdb.php';
class WP_REST_Response {
	function __construct( $d, $c ) { $this->c = $c; }
	function header() {}
}
class Req {
	function __construct( $b, $h ) { $this->b = $b; $this->h = $h; }
	function get_header( $k ) { return $this->h[ $k ] ?? ''; }
	function get_body() { return $this->b; }
}
$wpdb = new Finto_Wpdb();
$opz  = array( 'bnc_uso_on' => 1 );
$tra  = array();
$az   = array();
$ora  = time();
function add_action( $h, $f ) { $GLOBALS['az'][ $h ][] = $f; }
function add_filter() {}
function get_option( $k, $d = false ) { return $GLOBALS['opz'][ $k ] ?? $d; }
function update_option( $k, $v ) { $GLOBALS['opz'][ $k ] = $v; }
function get_transient( $k ) { return $GLOBALS['tra'][ $k ] ?? false; }
function set_transient( $k, $v ) { $GLOBALS['tra'][ $k ] = $v; }
function dbDelta( $q ) { $GLOBALS['wpdb']->query( $q ); }
function wp_hash( $s ) { return md5( 'sale' . $s ); }
function wp_date( $f, $t = null ) { return gmdate( $f, $t ?? $GLOBALS['ora'] ); }
function wp_parse_url( $u, $c ) { return parse_url( $u, $c ); }
function home_url( $p = '' ) { return 'https://www.betnero.it' . $p; }
function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); }
function sanitize_key( $s ) { return $s; }
function wp_unslash( $s ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function current_user_can() { return true; }
function check_admin_referer() { return true; }
function wp_nonce_field() {}
function wp_schedule_single_event() { $GLOBALS['svuota'] = 1; }
function add_query_arg( $a, $u ) { return $u . '?' . http_build_query( $a ); }
function esc_url( $u ) { return esc_attr( $u ); }
function bnc_sitemap_eventi_urls() { return array( 'https://www.betnero.it/scommesse-sportive/calcio/ligue-1.html' => 1, 'https://www.betnero.it/scommesse-sportive/calcio/serie-a/roma-milan.html' => 1 ); }
function register_rest_route( $a, $b, $c ) { $GLOBALS[ '/uso' === $b ? 'via' : 'cons' ] = $c['callback']; }
function get_posts() { return array( '/scommesse-sportive/calcio/serie-b.html', '/scommesse-sportive/calcio/serie-a.html', '/', '/scommesse-sportive/calcio/serie-a/inter-napoli.html', '/?p=9&x' ); }
function get_permalink( $p ) { return 'https://www.betnero.it' . $p; }
function get_categories() { return array( '/blog/pronostici' ); }
function get_category_link( $c ) { return 'https://www.betnero.it' . $c; }
function delete_transient( $k ) { unset( $GLOBALS['tra'][ $k ] ); }
require __DIR__ . '/../inc/uso.php';
require __DIR__ . '/../inc/consenso.php';
function verifica( $ok, $cosa ) {
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $cosa . "\n";
	if ( ! $ok ) {
		var_dump( $GLOBALS['r'] ?? null );
		exit( 1 );
	}
}
$wpdb->query( 'DROP TABLE IF EXISTS wp_bnc_uso, wp_bnc_perc' );
$az['plugins_loaded'][0]();
$az['plugins_loaded'][1]();
$az['rest_api_init'][0]();
$az['rest_api_init'][1]();
function manda( $pag, $righe, $d = 't', $h = array(), $firma = null ) {
	global $via;
	$via( new Req( json_encode( array( 'p' => $pag, 'f' => $firma ?? bnc_uso_firma( $pag ), 'd' => $d, 'r' => $righe ) ), $h + array( 'origin' => 'https://www.betnero.it', 'user_agent' => 'Mozilla/5.0 (iPhone)' ) ) );
}
function righe( $w = '1' ) { return (int) $GLOBALS['wpdb']->get_var( "SELECT COALESCE(SUM(n),0) FROM wp_bnc_uso WHERE $w" ); }
$SA = '/scommesse-sportive/calcio/serie-a.html';

verifica( BNC_USO_PARTITE === bnc_uso_pag( '/scommesse-sportive/calcio/serie-a/roma-lazio.html' ) && $SA === bnc_uso_pag( $SA ) && '/' === bnc_uso_pag( '/' ) && '' === bnc_uso_pag( '/a b' ) && '' === bnc_uso_pag( "/x'--" ), 'percorsi: partite insieme, strani rifiutati' );
manda( $SA, array( array( 'v', '', 1 ) ), 't', array(), 'falsa' );
manda( $SA, array( array( 'v', '', 1 ) ), 't', array( 'origin' => 'https://altro.it' ) );
manda( $SA, array( array( 'v', '', 1 ) ), 't', array( 'user_agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)' ) );
$opz['bnc_uso_on'] = 0;
manda( $SA, array( array( 'v', '', 1 ) ) );
$opz['bnc_uso_on'] = 1;
foreach ( array( 'null', '[]', '{"p":[],"f":1,"r":2}', 'x' ) as $b ) {
	$via( new Req( $b, array( 'origin' => 'https://www.betnero.it' ) ) );
}
verifica( 0 === righe(), 'firma falsa, altro sito, bot, raccolta spenta, dati rotti: niente' );
manda( $SA, array( array( 'v', 'x', 99 ), array( 'd', 'Motori di ricerca', 1 ), array( 'c', 'Quote delle partite', 3 ), array( 'c', 'Quote delle partite', 'x' ), array( 'b', 'betsson-scommesse', 1 ), array( 'b', "x' OR 1", 1 ), array( 's', '50', 1 ), array( 's', '51', 1 ), array( 'q', 'x', 1 ), array( 'c', str_repeat( 'a', 130 ), 1 ), array( 'h', "Quote dell'Inter", 1 ), 'x', array( 'c' ) ) );
verifica( 1 === righe( "tipo='v' AND voce=''" ) && 1 === righe( "tipo='b'" ) && 1 === righe( "tipo='s'" ) && 1 === righe( "voce='Quote dell\\'Inter'" ) && 0 === righe( "tipo='q'" ), 'si salvano solo le voci valide, una vista per volta' );
manda( $SA, array( array( 'v', '', 1 ), array( 'd', '/', 1 ), array( 'c', 'Quote delle partite', 999 ), array( 's', '50', 1 ), array( 's', '100', 1 ) ), 'c' );
verifica( 2 === righe( "tipo='v'" ) && 51 === righe( "tipo='c'" ), 'i conteggi si sommano, con un tetto per visita' );
manda( '(partite)', array( array( 'v', '', 1 ), array( 'd', $SA, 1 ) ) );
manda( '/', array( array( 'v', '', 1 ), array( 'd', '/pagina x', 1 ) ) );
$r = bnc_uso_dati( $SA, 7, '' );
verifica( 2 === $r['viste'] && 2 === $r['scorri'][50] && array( '(partite)' => 1, 'Escono dal sito' => 1 ) === $r['poi'], 'dove vanno dopo: ricavato dalle altre pagine, il resto esce' );
$r = bnc_uso_dati( $SA, 7, 't' );
verifica( 1 === $r['viste'] && 1 === $r['clic']['Quote delle partite'], 'filtro telefono' );
$r = bnc_uso_dati( '', 7, '' );
verifica( 4 === $r['viste'] && 2 === $r['da']['Altre pagine del sito'] && 1 === $r['da']['Altri siti'] && 2 === $r['poi'][ $SA ], 'tutto il sito' );
$wpdb->query( "INSERT INTO wp_bnc_uso VALUES ('" . gmdate( 'Y-m-d', $ora - 7 * 86400 ) . "', '$SA', 't', 'v', '', 1), ('" . gmdate( 'Y-m-d', $ora - 500 * 86400 ) . "', '$SA', 't', 'v', '', 1)" );
$r = bnc_uso_dati( $SA, 7, '' );
verifica( 2 === $r['viste'] && 1 === $r['prima'], 'il periodo prima non si mescola' );
$tra['bnc_uso_pieno'] = 1;
manda( $SA, array( array( 'v', '', 1 ) ) );
verifica( 2 === bnc_uso_dati( $SA, 7, '' )['viste'], 'oltre il tetto di righe del giorno non si salva' );

$tra = array();
manda( $SA, array( array( 'm', 'a.bnq-go||3', 2 ), array( 'm', '.bns-nav a|/scommesse-sportive/calcio/serie-b.html|0', 1 ), array( 'm', '</script>|x|1', 1 ), array( 'm', 'a|/x|', 1 ) ) );
verifica( array( 'a.bnq-go||3' => 2, '.bns-nav a|/scommesse-sportive/calcio/serie-b.html|0' => 1 ) === bnc_uso_voci( 'm', $SA, 't', gmdate( 'Y-m-d', $ora ), gmdate( 'Y-m-d', $ora ) ), 'mappa: si salvano solo i punti scritti bene' );
$h = bnc_uso_mappa( $SA, 28, '' );
verifica( 2 === substr_count( $h, '<iframe' ) && false !== strpos( $h, 'serie-a.html?bnc-mappa=t&amp;giorni=28' ) && 1 === substr_count( bnc_uso_mappa( $SA, 7, 'c' ), '<iframe' ), 'mappa: un riquadro per dispositivo' );
verifica( false !== strpos( bnc_uso_mappa( BNC_USO_PARTITE, 7, 't' ), '/serie-a/roma-milan.html?' ) && false === strpos( bnc_uso_mappa( '', 7, '' ), '<iframe' ) && false === strpos( bnc_uso_mappa( '//altro.it"', 7, '' ), '<iframe' ), 'mappa: partita di esempio, nessuna pagina, pagina strana' );

$_GET = array( 'pag' => $SA );
ob_start();
bnc_uso_page();
$h = ob_get_clean();
if ( getenv( 'FOTO' ) ) {
	file_put_contents( getenv( 'FOTO' ), $h );
}
verifica( false !== strpos( $h, '+100% sui 7 giorni prima' ) && false !== strpos( $h, 'Betsson Scommesse' ) && false !== strpos( $h, 'Escono dal sito' ) && false !== strpos( $h, 'Spegni la raccolta' ) && 0 === righe( "giorno < '" . gmdate( 'Y-m-d', $ora - 400 * 86400 ) . "'" ), 'pagina di amministrazione, dati vecchi cancellati' );
$_GET  = array( 'pag' => '"><script>', 'giorni' => 'x' );
$_POST = array( 'bnc_uso_action' => 'spegni' );
ob_start();
bnc_uso_page();
$h = ob_get_clean();
verifica( false === strpos( $h, '<script>' ) && false !== strpos( $h, 'Raccolta spenta' ) && 0 === $opz['bnc_uso_on'] && ! empty( $svuota ), 'spegnimento, pagina senza dati e parametri strani' );
$tra = array();
verifica( array( '/', '/blog/pronostici', '/scommesse-sportive/calcio/ligue-1.html', '/scommesse-sportive/calcio/serie-a.html', '/scommesse-sportive/calcio/serie-b.html' ) === array_keys( bnc_uso_tutte() ), 'tutte le pagine pubblicate, senza le singole partite' );
verifica( false !== strpos( $h, 'serie-b.html (0)</option>' ) && 1 === substr_count( $h, '<option value="' . $SA . '"' ) && false === strpos( $h, 'serie-a.html (0)' ), 'nell\'elenco anche le pagine senza visite, senza doppioni' );
$_POST = array();
foreach ( array( '/casino.html' => true, '/Strana"x' => false ) as $p => $si ) {
	$_GET = array( 'pag' => $p, 'mappa' => 1 );
	ob_start();
	bnc_uso_page();
	verifica( $si === ( false !== strpos( ob_get_clean(), '" selected>' ) ), 'pagina senza dati ' . $p . ( $si ? ': resta scelta' : ': rifiutata' ) );
}

$_POST = array();
foreach ( array( '' => 0, '1' => 1 ) as $e => $si ) {
	$_GET = array( 'vista' => 'mappa', 'esempio' => (string) $e );
	ob_start();
	bnc_uso_page();
	$h = ob_get_clean();
	verifica( 2 === substr_count( $h, '/serie-a.html?bnc-mappa=' ) && $si === (int) ( false !== strpos( $h, 'non sono clic veri' ) ) && 2 * $si === substr_count( $h, 'esempio=1"' ), $si ? 'mappa con numeri di esempio, segnata' : 'mappa senza pagina scelta: Serie A, numeri veri' );
}

$_GET = array( 'vista' => 'mappa', 'calore' => '1', 'esempio' => '1' );
ob_start();
bnc_uso_page();
$h = ob_get_clean();
verifica( 2 === substr_count( $h, 'esempio=1&#038;calore=1"' ) + substr_count( $h, 'esempio=1&calore=1"' ) + substr_count( $h, 'esempio=1&amp;calore=1"' ) && false !== strpos( $h, 'is-cal' ) && 1 === preg_match( '/value="1" checked[^>]*>Calore/', $h ), 'mappa: vista Calore' );
$_GET = array( 'calore' => '1' );
ob_start();
bnc_uso_page();
verifica( false === strpos( ob_get_clean(), '>Calore<' ), 'Calore solo nella mappa' );

/* 0.9.298: consenso e percorsi */
function passi( $w = '1' ) { return (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM wp_bnc_perc WHERE $w" ); }
function biscotti() { $h = implode( "\n", preg_grep( '/^Set-Cookie/', headers_list() ) ); header_remove( 'Set-Cookie' ); return $h; }
function scegli( $s, $o = 'https://www.betnero.it' ) { global $cons; $cons( new Req( $s, array( 'origin' => $o ) ) ); }
$_GET = array();
$tra  = array();
$_POST = array();
$opz['bnc_uso_on'] = 1;
$V    = array( array( 'v', '', 1 ), array( 'd', 'Motori di ricerca', 1 ) );
$_COOKIE = array( 'bn_consenso' => 'si', 'bn_visita' => 'aaaabbbbccccdddd' );
manda( $SA, $V );
verifica( 0 === passi() && '' === biscotti(), 'banner spento: nessun percorso e nessun codice' );
$opz['bnc_cons_on'] = 1;
foreach ( array( array(), array( 'cookie_notice_accepted' => 'true' ), array( 'bn_consenso' => 'no', 'bn_visita' => 'aaaabbbbccccdddd' ), array( 'bn_consenso' => array( 'si' ) ) ) as $_COOKIE ) {
	manda( $SA, $V );
}
verifica( 0 === passi() && '' === biscotti(), 'senza "Accetto" sul banner nuovo: nessun percorso e nessun codice' );
scegli( 'si', 'https://altro.it' );
scegli( 'forse' );
verifica( '' === biscotti(), 'scelta da un altro sito o strana: ignorata' );
$_COOKIE = array();
scegli( 'si' );
$h = biscotti();
verifica( (bool) preg_match( '/bn_consenso=si;[^\n]*Max-Age=15552000; path=\/; secure; SameSite=Lax/i', $h ) && preg_match( '/bn_visita=([0-9a-f]{16});[^\n]*Max-Age=7776000; path=\/; secure; HttpOnly; SameSite=Lax/i', $h, $m ), 'Accetto: scelta per 180 giorni, codice per 90 illeggibile dagli script' );
$_COOKIE = array( 'bn_consenso' => 'si', 'bn_visita' => $m[1] );
manda( $SA, $V );
manda( BNC_USO_PARTITE, array( array( 'v', '', 1 ), array( 'd', $SA, 1 ), array( 'c', 'Quote delle partite', 2 ), array( 'c', 'Schedina aperta', 1 ), array( 'b', 'betsson-scommesse', 1 ) ) );
verifica( 5 === passi() && 5 === passi( "cod='$m[1]'" ) && '' === biscotti(), 'si salvano solo provenienza da fuori, pagine, strumenti e bookmaker' );
$_COOKIE['bn_visita'] = "x' OR 1";
manda( '/', $V );
verifica( 7 === passi() && (bool) preg_match( '/bn_visita=[0-9a-f]{16};/', biscotti() ), 'codice strano: se ne crea uno nuovo' );
$t = function ( $gg, $min = 0 ) { return gmdate( 'Y-m-d H:i:s', strtotime( gmdate( 'Y-m-d 12:00:00', $GLOBALS['ora'] ) . ' UTC' ) - $gg * 86400 + $min * 60 ); };
$wpdb->query( 'TRUNCATE wp_bnc_perc' );
foreach ( array( array( 'a', $t( 5 ), 'd', 'Motori di ricerca' ), array( 'a', $t( 5 ), 'p', $SA ), array( 'a', $t( 5, 3 ), 'p', $SA ), array( 'a', $t( 5, 5 ), 'p', '(partite)' ), array( 'b', $t( 5, 6 ), 'p', '/' ), array( 'a', $t( 5, 6 ), 'b', 'betsson-scommesse' ), array( 'a', $t( 2 ), 'p', '/' ), array( 'a', $t( 2, 31 ), 'p', $SA ), array( 'c', $t( 95 ), 'p', '/' ) ) as $r ) {
	$wpdb->insert( 'wp_bnc_perc', array( 'cod' => str_repeat( $r[0], 16 ), 'quando' => $r[1], 'disp' => 't', 'tipo' => $r[2], 'voce' => $r[3] ) );
}
$x = bnc_perc_dati( $r = bnc_perc_visite( '', 7, '' ) );
verifica( 4 === count( $r ) && 2 === count( $x['persone'] ) && 1 === $x['arrivano'] && 1 === $x['percorsi']['Motori di ricerca › Serie A › Pagine delle partite › Bookmaker: Betsson Scommesse'] && array( 'Serie A › Pagine delle partite › Bookmaker: Betsson Scommesse' => 1 ) === $x['verso'] && array( 'Home' => 2, 'Serie A' => 1 ) === $x['fine'], 'visite separate dopo mezz\'ora, percorsi, strada verso il bookmaker, dove si fermano' );
verifica( array( 'Lo stesso giorno' => 1, 'Da 2 a 7 giorni dopo' => 1 ) === $x['torna'] && 2 === count( bnc_perc_visite( $SA, 7, 't' ) ) && 0 === count( bnc_perc_visite( '', 7, 'c' ) ), 'ritorni, filtro pagina e dispositivo' );
$_GET = array( 'vista' => 'percorsi', 'pag' => $SA );
ob_start();
bnc_uso_page();
$h = ob_get_clean();
verifica( false !== strpos( $h, 'Ultime visite' ) && false !== strpos( $h, 'AAAA' ) && false === strpos( $h, str_repeat( 'a', 16 ) ) && 0 === passi( "cod LIKE 'cccc%'" ), 'scheda Percorsi, passi oltre 90 giorni cancellati' );
$_COOKIE = array( 'bn_consenso' => 'si', 'bn_visita' => str_repeat( 'a', 16 ) );
scegli( 'no' );
$h = biscotti();
verifica( 0 === passi( "cod LIKE 'aaaa%'" ) && 1 === passi() && false !== strpos( $h, 'bn_consenso=no' ) && (bool) preg_match( '/bn_visita=deleted/', $h ), 'Rifiuto: codice e percorsi di quella persona cancellati, gli altri restano' );
foreach ( array( 'banner-spegni', 'banner-accendi' ) as $a ) {
	$_POST = array( 'bnc_uso_action' => $a );
	ob_start();
	bnc_uso_page();
	ob_end_clean();
	verifica( ( 'banner-accendi' === $a ? 1 : 0 ) === $opz['bnc_cons_on'] && isset( $opz['bnc_uso_on'] ), $a . ': cambia solo il banner' );
}
echo "ok   FINE\n";

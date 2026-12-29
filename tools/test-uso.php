<?php
// BNC_DB=/percorso/socket php tools/test-uso.php : conteggi di uso con un MySQL vero (database "t"). Senza BNC_DB si salta.
if ( ! getenv( 'BNC_DB' ) ) {
	echo "ok   saltato: manca BNC_DB\n";
	exit;
}
define( 'ABSPATH', sys_get_temp_dir() . '/bnc-wp/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );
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
function register_rest_route( $a, $b, $c ) { $GLOBALS['via'] = $c['callback']; }
require __DIR__ . '/../inc/uso.php';
function verifica( $ok, $cosa ) {
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $cosa . "\n";
	if ( ! $ok ) {
		var_dump( $GLOBALS['r'] ?? null );
		exit( 1 );
	}
}
$wpdb->query( 'DROP TABLE IF EXISTS wp_bnc_uso' );
$az['plugins_loaded'][0]();
$az['rest_api_init'][0]();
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
$_POST = array();
foreach ( array( '/casino.html' => true, '/Strana"x' => false ) as $p => $si ) {
	$_GET = array( 'pag' => $p, 'mappa' => 1 );
	ob_start();
	bnc_uso_page();
	verifica( $si === ( false !== strpos( ob_get_clean(), '" selected>' ) ), 'pagina senza dati ' . $p . ( $si ? ': resta scelta' : ': rifiutata' ) );
}

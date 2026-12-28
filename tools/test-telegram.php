<?php
// BNC_DB=/percorso/socket php tools/test-telegram.php : avvisi Telegram con un MySQL vero (database "t", svuotato) e un finto Telegram. Senza BNC_DB si salta.
if ( ! getenv( 'BNC_DB' ) ) {
	echo "ok   saltato: manca BNC_DB\n";
	exit;
}
define( 'ABSPATH', sys_get_temp_dir() . '/bnc-wp/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'YEAR_IN_SECONDS', 31536000 );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'BNC_EV_ROOT', 'scommesse-sportive' );
@mkdir( ABSPATH . 'wp-admin/includes', 0777, true );
file_put_contents( ABSPATH . 'wp-admin/includes/upgrade.php', '<?php' );

class Finto_Wpdb {
	public $prefix = 'wp_';
	public $db;
	function __construct() {
		$this->db = new mysqli( 'localhost', 'root', '', 't', 0, getenv( 'BNC_DB' ) );
	}
	function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
	function prepare( $s, ...$a ) {
		$i = 0;
		return preg_replace_callback( '/%[dsf]/', function ( $m ) use ( &$i, $a ) {
			$v = $a[ $i++ ];
			return '%d' === $m[0] ? (string) (int) $v : ( '%f' === $m[0] ? sprintf( '%F', $v ) : "'" . $this->db->real_escape_string( (string) $v ) . "'" );
		}, $s );
	}
	function query( $q ) { $this->db->query( $q ); return $this->db->affected_rows; }
	function get_results( $q ) { return $this->db->query( $q )->fetch_all( MYSQLI_ASSOC ); }
	function get_row( $q ) { return $this->db->query( $q )->fetch_assoc(); }
	function get_var( $q ) { $r = $this->db->query( $q )->fetch_row(); return $r ? $r[0] : null; }
	function dati( $d, $g ) {
		return implode( $g, array_map( function ( $k, $v ) { return $k . ' = ' . $this->prepare( '%s', $v ); }, array_keys( $d ), $d ) );
	}
	function insert( $t, $d ) { try { return $this->query( "INSERT INTO $t SET " . $this->dati( $d, ', ' ) ); } catch ( Exception $e ) { return false; } }
	function replace( $t, $d ) { return $this->query( "REPLACE INTO $t SET " . $this->dati( $d, ', ' ) ); }
	function update( $t, $d, $w ) { return $this->query( "UPDATE $t SET " . $this->dati( $d, ', ' ) . ' WHERE ' . $this->dati( $w, ' AND ' ) ); }
	function delete( $t, $w ) { return $this->query( "DELETE FROM $t WHERE " . $this->dati( $w, ' AND ' ) ); }
}
class WP_Error {
	public $c; public $m;
	function __construct( $c, $m ) { $this->c = $c; $this->m = $m; }
	function get_error_code() { return $this->c; }
	function get_error_message() { return $this->m; }
}
$wpdb = new Finto_Wpdb();
$opz  = array( 'bnc_tg' => array( 'bot' => 'ProvaBot', 'segreto' => 's', 'pub' => 0 ), 'bnc_tg_token' => 'x' );
$tra  = array();
$tg   = array( 200, '{"ok":true,"result":{}}' ); // risposta del finto Telegram
$inv  = array(); // messaggi inviati
$avvio = array();
function add_action( $h, $f ) { global $avvio; if ( 'plugins_loaded' === $h ) { $avvio[] = $f; } }
function apply_filters( $n, $v ) { return $v; }
function get_option( $k, $d = false ) { global $opz; return isset( $opz[ $k ] ) ? $opz[ $k ] : $d; }
function update_option( $k, $v ) { global $opz; $opz[ $k ] = $v; }
function get_transient( $k ) { global $tra; return isset( $tra[ $k ] ) ? $tra[ $k ] : false; }
function set_transient( $k, $v ) { global $tra; $tra[ $k ] = $v; }
function wp_parse_args( $a, $d ) { return $a + $d; }
function wp_json_encode( $a ) { return json_encode( $a ); }
function wp_hash( $s ) { return md5( $s ); }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function wp_remote_post( $u, $a ) { global $tg, $inv; $inv[] = array( basename( $u ), json_decode( $a['body'], true ) ); return $tg[0] ? $tg : new WP_Error( 'http', 'cURL error su ' . $u ); }
function wp_remote_retrieve_body( $r ) { return $r[1]; }
function wp_remote_retrieve_response_code( $r ) { return $r[0]; }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function home_url( $p ) { return 'https://sito' . $p; }
function wp_date( $f, $t ) { return gmdate( $f, $t ); }
function dbDelta( $q ) { global $wpdb; $wpdb->query( $q ); }
function bnc_odds_table() { return 'wp_bnc_odds'; }
function bnc_odds_shown_books() { return array( 'A' => array( 'name' => 'Alfa' ), 'B' => array( 'name' => 'Beta' ) ); }
function bnc_odds_book_label( $s ) { return $s; }
function bnc_odds_team( $s ) { return $s; }
function bnc_odds_fmt( $q ) { return number_format( $q, 2, ',', '' ); }
function bnc_odds_price( $m, $mk, $e, $l ) { $k = $mk . $e . ( 'uo' === $mk ? $l : '' ); return isset( $m[ $k ] ) ? $m[ $k ] : 0; }
function bnc_odds_log( $s ) { $GLOBALS['log'] = $s; }
function bnc_ev_url( $ev ) { return 'https://sito/' . $ev['id'] . '.html'; }
require __DIR__ . '/../inc/radar.php';
require __DIR__ . '/../inc/telegram.php';

function verifica( $ok, $cosa ) {
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $cosa . "\n";
	if ( ! $ok ) {
		var_dump( $GLOBALS['r'] ?? null, $GLOBALS['inv'] );
		exit( 1 );
	}
}
foreach ( array( 'wp_bnc_odds', 'wp_bnc_tg_avvisi', 'wp_bnc_tg_chat' ) as $t ) {
	$wpdb->query( "DROP TABLE IF EXISTS $t" );
}
$wpdb->query( "CREATE TABLE wp_bnc_odds ( id bigint unsigned PRIMARY KEY, sport varchar(20) DEFAULT 'football', league_slug varchar(50) DEFAULT 'a', league_name varchar(50) DEFAULT 'A', home varchar(50), away varchar(50), start datetime, status varchar(10) DEFAULT 'pending', odds longtext )" );
foreach ( $avvio as $f ) {
	$f();
}
function partita( $id, $odds, $tra = 7200 ) {
	global $wpdb;
	$wpdb->replace( 'wp_bnc_odds', array( 'id' => $id, 'home' => "L'Aquila & C", 'away' => 'Frosinone', 'start' => gmdate( 'Y-m-d H:i:s', time() + $tra ), 'odds' => json_encode( $odds ) ) );
}
function cod( $n ) { return str_pad( dechex( $n ), 32, '0', STR_PAD_LEFT ); }
function avvia( $chat, $testo ) { return bnc_tg_rispondi( array( 'message' => array( 'chat' => array( 'id' => $chat, 'type' => 'private' ), 'text' => $testo ) ) ); }
function quanti( $w = '1' ) { global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM wp_bnc_tg_avvisi WHERE $w" ); }
$A = cod( 0xaaa );
$B = cod( 0xbbb );
partita( 1, array( 'A' => array( '1x22' => 5.8, 'uoover2.5' => 1.6 ), 'B' => array( '1x22' => 5.7 ), 'Z' => array( '1x22' => 9 ) ) );
partita( 2, array( 'A' => array( 'ggyes' => 1.8 ) ), -60 );

$r = bnc_tg_crea( $A, cod( 1 ), 1, '2', 5.8 );
verifica( 'Quota già a 5,80 su Alfa: scegline una più alta.' === $r['errore'], 'quota gia\' raggiunta: conta la migliore tra i bookmaker mostrati' );
verifica( isset( bnc_tg_crea( $A, cod( 1 ), 2, 'Goal', 3 )['errore'] ), 'partita iniziata: rifiutata' );
verifica( isset( bnc_tg_crea( $A, cod( 1 ), 1, 'Pippo', 3 )['errore'] ) && isset( bnc_tg_crea( $A, "1' OR 1", 1, '2', 7 )['errore'] ) && isset( bnc_tg_crea( 'x', cod( 1 ), 1, '2', 7 )['errore'] ), 'esito o codice non validi: rifiutati' );
$r = bnc_tg_crea( $A, cod( 1 ), 1, '2', 6.2 );
verifica( 'attesa' === $r['stato'] && false === bnc_tg_miei( $A )[0]['attivo'], 'prima volta: in attesa di AVVIA' );
verifica( 0 === bnc_tg_controlla() && 1 === quanti(), 'in attesa: nessun messaggio' );
$r = avvia( 77, '/start ' . cod( 1 ) );
verifica( false !== strpos( $r['text'], 'Alert attivato' ) && false !== strpos( $r['text'], '6,20' ) && false !== strpos( $r['text'], '5,80 su Alfa' ) && false !== strpos( $r['text'], '&amp; C' ), 'AVVIA: conferma con quota chiesta e migliore' );
verifica( true === bnc_tg_miei( $A )[0]['attivo'], 'la card lo vede attivo' );
verifica( false !== strpos( avvia( 99, '/start ' . cod( 1 ) )['text'], 'non è più valido' ), 'un\'altra persona non puo\' usare lo stesso codice' );
$r = bnc_tg_crea( $A, cod( 2 ), 1, 'Over 2,5', 1.75 );
verifica( 'attivo' === $r['stato'], 'seconda volta: attivo subito, senza Telegram' );
verifica( 'Hai già un alert uguale.' === bnc_tg_crea( $A, cod( 3 ), 1, 'Over 2,5', 1.75 )['errore'], 'doppione rifiutato' );
$inv = array();
verifica( 0 === bnc_tg_controlla() && ! $inv, 'quota non raggiunta: nessun messaggio' );
partita( 1, array( 'A' => array( '1x22' => 5.8, 'uoover2.5' => 1.6 ), 'B' => array( '1x22' => 6.25 ) ) );
verifica( 1 === bnc_tg_controlla() && 1 === count( $inv ) && 77 === $inv[0][1]['chat_id'] && false !== strpos( $inv[0][1]['text'], '6,25 su Beta</b> (il tuo target era 6,20)' ) && 'https://sito/1.html' === $inv[0][1]['reply_markup']['inline_keyboard'][0][0]['url'], 'quota raggiunta: un messaggio col bookmaker giusto e il link alla partita' );
verifica( 0 === bnc_tg_controlla() && 1 === count( $inv ), 'al giro dopo non si ripete' );
verifica( 1 === quanti(), 'resta solo l\'altro avviso' );
$tg = array( 0, '' );
partita( 1, array( 'A' => array( 'uoover2.5' => 1.75 ) ) );
verifica( 0 === bnc_tg_controlla() && 1 === quanti( "stato = 'attivo' AND tentativi = 1" ) && false === strpos( $log, '/bot' ), 'Telegram non raggiungibile: si riprova, senza il token nel registro' );
$tg = array( 200, '{"ok":true,"result":{}}' );
verifica( 1 === bnc_tg_controlla() && 0 === quanti(), 'al giro dopo arriva (quota uguale a quella chiesta)' );

partita( 1, array( 'A' => array( '1x22' => 2, '1x21' => 2 ) ) );
for ( $i = 10; $i < 20; $i++ ) {
	bnc_tg_crea( $A, cod( $i ), 1, '2', 3 + $i / 100 );
}
verifica( 10 === quanti() && isset( bnc_tg_crea( $A, cod( 30 ), 1, '1', 4 )['errore'] ), 'massimo 10 avvisi a persona' );
bnc_tg_crea( $B, cod( 31 ), 1, '1', 4 );
verifica( false !== strpos( avvia( 77, '/start ' . cod( 31 ) )['text'], 'Hai già 10' ), 'il massimo vale anche da un altro browser' );
$r = avvia( 77, '/alert' );
verifica( false !== strpos( $r['text'], 'attivi (10)' ) && 11 === count( $r['reply_markup']['inline_keyboard'] ), '/alert: elenco con i tasti' );
$cb = function ( $chat, $d ) { return bnc_tg_rispondi( array( 'callback_query' => array( 'id' => '1', 'data' => $d, 'message' => array( 'message_id' => 5, 'chat' => array( 'id' => $chat ) ) ) ) ); };
$cb( 99, 'via:' . cod( 10 ) );
verifica( 10 === quanti( 'chat = 77' ), 'il tasto di un\'altra persona non cancella i miei' );
$r = $cb( 77, 'via:' . cod( 10 ) );
verifica( 9 === quanti( 'chat = 77' ) && 'editMessageText' === $r['method'] && 5 === $r['message_id'], 'Elimina dal bot' );
avvia( 88, '/start ' . cod( 31 ) );
$r = avvia( 77, '/stop' );
verifica( 0 === quanti( 'chat = 77' ) && 1 === quanti( 'chat = 88' ) && 1 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_bnc_tg_chat' ), '/stop cancella tutto, solo il mio' );
verifica( 'attesa' === bnc_tg_crea( $A, cod( 40 ), 1, '2', 3 )['stato'], 'dopo /stop si ripassa da Telegram' );

$tg = array( 403, '{"ok":false,"description":"Forbidden: bot was blocked by the user"}' );
partita( 1, array( 'A' => array( '1x22' => 2, '1x21' => 4.1 ) ) );
bnc_tg_controlla();
verifica( 0 === quanti( 'chat = 88' ) && 0 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_bnc_tg_chat' ), 'bot bloccato: dati cancellati' );
$tg = array( 200, '{"ok":true}' );
partita( 1, array( 'A' => array( '1x22' => 9 ) ), -1 );
verifica( 0 === bnc_tg_controlla() && 0 === quanti(), 'partita iniziata: avvisi tolti senza messaggi' );
$_SERVER['REMOTE_ADDR'] = '1.2.3.4';
for ( $i = 0; $i < 60; $i++ ) {
	bnc_tg_troppe();
}
verifica( true === bnc_tg_troppe(), 'oltre 60 richieste l\'ora: fermate' );
verifica( array() === bnc_tg_rispondi( array( 'message' => array( 'chat' => array( 'id' => -5, 'type' => 'group' ), 'text' => '/alert' ) ) ), 'nei gruppi non risponde' );

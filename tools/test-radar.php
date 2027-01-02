<?php
// php tools/test-radar.php : testo, soglie e tabella del Radar, senza WordPress.
define( 'ABSPATH', '/' );
define( 'HOUR_IN_SECONDS', 3600 );
function add_action() {}
function apply_filters( $n, $v ) { return $v; }
function esc_html( $s ) { return htmlspecialchars( $s ); }
function esc_attr( $s ) { return htmlspecialchars( $s ); }
function esc_url( $s ) { return $s; }
function wp_json_encode( $a ) { return json_encode( $a ); }
function sanitize_title( $s ) { return $s; }
function sanitize_text_field( $s ) { return $s; }
function wp_date( $f, $t ) { return gmdate( $f, $t ); }
function number_format_i18n( $n, $d = 0 ) { return number_format( $n, $d, ',', '.' ); }
function bnc_odds_fmt( $q ) { return number_format( $q, 2, ',', '' ); }
function bnc_odds_team( $s ) { return $s; }
function bnc_team_badge() { return ''; }
function bnc_odds_book_label( $s ) { return $s; }
function bnc_odds_league_label( $s ) { return $s; }
function bnc_go_button() { return ''; }
function bnc_sch_btn() { return ''; }
function bnc_odds_shown_books() { return array( 'A' => array( 'name' => 'Alfa' ), 'B' => array( 'name' => 'Beta' ), 'C' => array( 'name' => 'Gamma' ) ); }
function wp_list_pluck( $a, $k ) { return array_map( function ( $x ) use ( $k ) { return $x[ $k ]; }, $a ); }
function get_transient() { return $GLOBALS['dati']; }
function bnc_tg_on() { return false; }
require __DIR__ . '/../inc/radar.php';

function verifica( $ok, $cosa ) {
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $cosa . "\n";
	if ( ! $ok ) {
		exit( 1 );
	}
}
/** Radar di una partita: quote di oggi [ A, B, C ] sul segno X e quota X di apertura. */
function radar( $x, $apertura ) {
	$now  = array();
	$open = array();
	foreach ( array( 'A', 'B', 'C' ) as $i => $b ) {
		$now[ $b ]  = array( '1' => 1.33, 'X' => $x[ $i ], '2' => 9 );
		$open['X'][ $b ] = array( array( time() - 2 * 86400, $apertura ), array( time() - 86400 * 1.5, $x[ $i ] ) );
	}
	$GLOBALS['dati'] = array( array( 'ev' => 1, 'url' => '', 'quote' => $now, 'home' => 'Inter', 'away' => 'Sassuolo', 'start' => '2099-01-01 12:00:00', 'league_name' => 'Serie A', 'league_slug' => 'a' ) + bnc_radar_calcola( $now, $open, time() ) );
	return bnc_radar_render( array() );
}
function conta( $h, $filtro ) {
	return preg_match( '/data-f="' . $filtro . '"[^>]*>[^<]*<span>(\d+)/', $h, $m ) ? (int) $m[1] : -1;
}

// quota piu' alta poco sopra la reale (+0,8%): ne' testo ne' filtro. Calo del 2%: idem.
$h = radar( array( 6.8, 7, 7.05 ), 7.1 );
$v = $dati[0]['mercati']['1x2']['X']['valore'];
verifica( $v > 0 && $v < 2 && 0 === conta( $h, 'valore' ) && false === strpos( $h, 'più alta rispetto' ) && false === strpos( $h, 'is-val' ), 'valore sotto la soglia: non citato e non contato' );
verifica( 0 === conta( $h, 'calo' ) && false !== strpos( $h, 'senza cali importanti' ), 'calo sotto la soglia: non citato e non contato' );

// sopra le due soglie: testo e filtro insieme, "segno", bookmaker nell'etichetta e in cima alla tabella
$h = radar( array( 6.8, 6.9, 8 ), 8 );
verifica( 1 === conta( $h, 'valore' ) && false !== strpos( $h, 'è il segno X di Inter – Sassuolo a 8,00' ), 'valore sopra la soglia: citato e contato' );
verifica( 1 === conta( $h, 'calo' ) && false !== strpos( $h, 'è sul segno X di Inter – Sassuolo' ), 'calo sopra la soglia: citato e contato' );
verifica( 1 === preg_match( '/is-val">Valore \+[\d,]+% su Gamma</', $h ), 'etichetta Valore con il bookmaker' );
preg_match_all( '/<tr><td>(\w+)/', $h, $m );
verifica( array( 'Gamma', 'Alfa', 'Beta' ) === $m[1], 'in cima chi offre la quota con valore, gli altri come prima' );

// tabella di Andrea: articolo e "su" davanti a ogni esito
$attese = array(
	'1x2'  => array( 'X' => array( 'il segno X', 'sul segno X' ) ),
	'uo'   => array( 'over' => array( "l'Over 2,5", "sull'Over 2,5" ), 'under' => array( "l'Under 2,5", "sull'Under 2,5" ) ),
	'uo15' => array( 'o15' => array( "l'Over 1,5", "sull'Over 1,5" ), 'u15' => array( "l'Under 1,5", "sull'Under 1,5" ) ),
	'gg'   => array( 'yes' => array( 'il Goal', 'sul Goal' ), 'no' => array( 'il No Goal', 'sul No Goal' ) ),
	'dc'   => array( '1X' => array( 'la Doppia chance 1X', 'sulla Doppia chance 1X' ), '12' => array( 'la Doppia chance 12', 'sulla Doppia chance 12' ) ),
);
foreach ( $attese as $mk => $esiti ) {
	foreach ( $esiti as $e => $f ) {
		$x = array( 'apertura' => 3, 'media' => 2.7, 'calo' => -10, 'valore' => 5, 'max' => 3, 'reale' => 2.85 );
		$t = bnc_radar_testo( array( array( 'home' => 'A', 'away' => 'B', 'mercati' => array( $mk => array( $e => $x ) ) ) ), $mk );
		verifica( false !== strpos( $t, "reale è {$f[0]} di A" ) && false !== strpos( $t, "forte è {$f[1]} di A" ), $f[0] . ', ' . $f[1] );
	}
}

// 0.9.286: indicatori. $st = [ book => [ [ ore fa, quota ], ... ] ] sul segno X
function lettura( $st ) {
	$now  = array();
	$hist = array();
	foreach ( $st as $b => $r ) {
		$now[ $b ] = array( '1' => 1.33, 'X' => end( $r )[1], '2' => 9 );
		foreach ( array( '1' => 1.33, '2' => 9 ) as $e => $q ) {
			$hist[ $e ][ $b ] = array( array( time() - 50 * 3600, $q ) );
		}
		$hist['X'][ $b ] = array_map( function ( $z ) { return array( time() - (int) ( $z[0] * 3600 ), $z[1] ); }, $r );
	}
	$c = bnc_radar_calcola( $now, $hist, time() );
	return strip_tags( bnc_radar_lettura( '1x2', $c['mercati']['1x2'], bnc_odds_shown_books() ) );
}
$casi = array(
	'Segno X: 3 bookmaker su 3 in caloCalo oltre 24h fa' => array( 'A' => array( array( 60, 8 ), array( 40, 7 ) ), 'B' => array( array( 60, 8 ), array( 40, 7 ) ), 'C' => array( array( 60, 8 ), array( 40, 7 ) ) ),
	'Segno X: 3 bookmaker su 3 in caloIn calo: −12,5% in 24 ore' => array( 'A' => array( array( 60, 8 ), array( 10, 7 ) ), 'B' => array( array( 60, 8 ), array( 10, 7 ) ), 'C' => array( array( 60, 8 ), array( 10, 7 ) ) ),
	'Segno X: 3 bookmaker su 3 in caloCalo nelle ultime 24 ore' => array( 'A' => array( array( 9, 8 ), array( 5, 7 ) ), 'B' => array( array( 9, 8 ), array( 5, 7 ) ), 'C' => array( array( 9, 8 ), array( 5, 7 ) ) ),
	"Segno X: 3 bookmaker su 3 in caloCrollo lampo: −8,3% in 3 oreGamma è ancora a 8,00: fermo da 20 ore, mentre la media degli altri è scesa del 12,5%" => array( 'A' => array( array( 60, 8 ), array( 2, 7 ) ), 'B' => array( array( 60, 8 ), array( 2, 7 ) ), 'C' => array( array( 60, 8.1 ), array( 20, 8 ), array( 20, 8 ) ) ),
	'Segno X: solo 1 bookmaker su 3 in caloMovimento isolato' => array( 'A' => array( array( 60, 8 ), array( 40, 6 ) ), 'B' => array( array( 60, 7 ) ), 'C' => array( array( 60, 7 ) ) ),
	'Stabile da 24 ore' => array( 'A' => array( array( 60, 7 ) ), 'B' => array( array( 60, 7 ) ), 'C' => array( array( 60, 7.1 ) ) ),
	'' => array( 'A' => array( array( 60, 7 ), array( 5, 7.2 ) ), 'B' => array( array( 60, 7 ), array( 5, 7.2 ) ), 'C' => array( array( 60, 7 ) ) ),
	'Segno X: quota di un solo bookmakerMovimento isolato' => array( 'A' => array( array( 60, 8 ), array( 2, 7 ) ) ),
);
foreach ( $casi as $atteso => $st ) {
	$t = html_entity_decode( lettura( $st ), ENT_QUOTES );
	verifica( $t === $atteso, 'indicatori: ' . ( '' === $atteso ? 'piccoli movimenti, niente riga' : $atteso ) . ( $t === $atteso ? '' : ' | uscito: ' . $t ) );
}
// il caso Roma – Frosinone: C e' fermo e piu' alto, ma gli altri erano gia' scesi prima
$t = lettura( array( 'A' => array( array( 60, 8 ), array( 30, 7 ) ), 'B' => array( array( 60, 8 ), array( 30, 7 ) ), 'C' => array( array( 60, 8 ), array( 20, 7.5 ) ) ) );
verifica( false === strpos( $t, 'è ancora a' ), 'fermo ma non in ritardo: nessun avviso' );

// 0.9.311: una sola partita, nella sua pagina: niente filtri e nome; un'altra partita o una gia' iniziata non escono
$tutte = radar( array( 6.8, 6.9, 8 ), 8 );
$una   = bnc_radar_render( array( 'ev' => 1 ) );
verifica( false !== strpos( $una, 'Radar quote Inter-Sassuolo' ) && false !== strpos( $una, 'apertura 8,00 · −9,6%' ) && false !== strpos( $una, 'class="bnr-re">reale' ), 'una partita: titolo, apertura e quota reale' );
verifica( ! preg_match( '/bnr-filtri|bnr-head|bnr-vuoto|Il Radar segue/', $una ) && preg_match_all( '/bnr-filtri|bnr-head|bnr-vuoto|Il Radar segue/', $tutte ) === 4, 'una partita: senza filtri, nome e "nessuna partita"; il Radar del campionato resta uguale' );
verifica( 1 === substr_count( $una, '<details class="bnr-conf"' ) && ! preg_match( '/<details[^>]* open/', $una ), 'una partita: confronto dei bookmaker, chiuso' ); // 0.9.313
foreach ( array( $una, $tutte ) as $x ) {
	verifica( substr_count( $x, '<div' ) === substr_count( $x, '</div>' ) && substr_count( $x, '<p' ) === substr_count( $x, '</p>' ), 'tag chiusi' );
}
verifica( '' === bnc_radar_render( array( 'ev' => 2 ) ), 'partita non nel Radar: niente' );
$GLOBALS['dati'][0]['start'] = gmdate( 'Y-m-d H:i:s', time() - 60 );
verifica( '' === bnc_radar_render( array( 'ev' => 1 ) ), 'partita iniziata: niente, anche coi dati in cache' );

// 0.9.312: la frase "stabili" una volta sola, per tutti i mercati tranquilli; con una quota di valore non si scrive
$e = function ( $calo, $valore ) { return array( 'apertura' => 3, 'media' => 2.9, 'calo' => $calo, 'valore' => $valore, 'max' => 3, 'max_book' => 'A', 'reale' => 2.95, 'tutte' => array(), 'var3' => 0, 'var24' => 0, 'giu' => 0, 'ritardo' => null ); };
$GLOBALS['dati'] = array( array( 'ev' => 1, 'url' => '', 'quote' => array(), 'home' => 'A', 'away' => 'B', 'start' => '2099-01-01 12:00:00', 'league_name' => 'x', 'league_slug' => 'a', 'segnali' => array(), 'mercati' => array( '1x2' => array( 'X' => $e( -9, 0 ) ), 'uo' => array( 'over' => $e( 0, 0 ) ), 'uo15' => array( 'u15' => $e( 0, 5 ) ), 'gg' => array( 'yes' => $e( -1, 0 ) ) ) ) );
$h = bnc_radar_render( array( 'ev' => 1 ) );
verifica( 1 === substr_count( $h, 'quote sono stabili' ) && false !== strpos( $h, 'data-m="uo gg">Per ora' ) && false !== strpos( $h, 'data-m="uo15">La quota più alta' ), 'frase "stabili" una volta sola, valida per i mercati tranquilli' );

// 0.9.314: Radar compatto della home: solo 1X2
$h = bnc_radar_render( array( 'compatto' => true ) );
verifica( 1 === substr_count( $h, 'class="bnr-card"' ) && false !== strpos( $h, 'data-s="m-1x2"' ) && ! preg_match( '/bnr-filtri|bnr-mercati|bnr-intro|bnr-vuoto/', $h ) && substr_count( $h, '<div' ) === substr_count( $h, '</div>' ), 'compatto: solo la scheda 1X2, senza testo e filtri' );
$prec = $GLOBALS['dati']; // 0.9.320: nomi d'uso comune solo nella home
$GLOBALS['dati'][0]['home'] = 'Brighton & Hove Albion';
$GLOBALS['dati'][0]['away'] = 'Manchester United';
verifica( false !== strpos( $h = bnc_radar_render( array( 'compatto' => true ) ), '<span>Brighton</span>' ) && false !== strpos( $h, '<span>Manchester United</span>' ) && false !== strpos( bnc_radar_render( array() ), 'Hove Albion' ), 'compatto: Brighton corto, Manchester United intero, pagina del Radar invariata' );
$GLOBALS['dati'] = $prec;
foreach ( array( 'italy-serie-b' => 'Serie B Tutti', 'spain-laliga' => 'Tutti' ) as $slug => $atteso ) {
	$GLOBALS['dati'][0]['league_slug'] = $slug;
	preg_match( '#<p class="bnr-camp">(.*?)</p>#', bnc_radar_render( array( 'compatto' => true ) ), $m );
	verifica( $atteso === strip_tags( $m[1] ), 'compatto: schede dei soli campionati con quote: ' . $atteso );
}
$GLOBALS['dati'][0]['league_slug'] = 'italy-serie-a';
$GLOBALS['dati'][] = array( 'ev' => 2, 'league_slug' => 'international-clubs-uefa-champions-league' ) + $GLOBALS['dati'][0];
preg_match( '#<p class="bnr-camp">(.*?)</p>#', bnc_radar_render( array( 'compatto' => true, 'limite' => 1 ) ), $m );
verifica( 'Serie A Champions League Tutti' === strip_tags( $m[1] ), 'compatto: in ordine, anche per le partite oltre il limite' );
unset( $GLOBALS['dati'][0]['mercati']['1x2'], $GLOBALS['dati'][1] );
verifica( '' === bnc_radar_render( array( 'compatto' => true ) ), 'compatto: senza 1X2 niente scheda' );

// 0.9.289: conti dell'archivio
require __DIR__ . '/../inc/radar-registro.php';
$riga = function ( $q, $ok ) { return array( 'quota_calo' => $q, 'ok' => $ok ); };
$c = bnc_radar_archivio_conti( array( $riga( 2.0, true ), $riga( 4.0, false ), $riga( 5.0, false ), $riga( 5.0, true ), $riga( 0, true ) ) );
verifica( 4 === $c['n'] && 2 === $c['ok'], 'archivio: la riga senza quota non conta' );
verifica( abs( $c['quota'] - 4 ) < .001 && abs( $c['attesi'] - 1.15 ) < .001, 'archivio: quota media e attesi' );
verifica( abs( $c['resa'] - 75 ) < .001, 'archivio: resa (+1 -1 -1 +4) / 4 = 75%' );
verifica( 0 === bnc_radar_archivio_conti( array() )['n'], 'archivio vuoto senza divisioni per zero' );

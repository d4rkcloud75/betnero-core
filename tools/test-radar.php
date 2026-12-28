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
function get_transient() { return $GLOBALS['dati']; }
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
		$open[ $b ] = array( 'X' => $apertura );
	}
	$GLOBALS['dati'] = array( array( 'ev' => 1, 'url' => '', 'quote' => $now, 'home' => 'Inter', 'away' => 'Sassuolo', 'start' => '2099-01-01 12:00:00', 'league_name' => 'Serie A', 'league_slug' => 'a' ) + bnc_radar_calcola( $now, $open, array(), time() ) );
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

<?php
// php tools/test-robots.php : le righe Allow del robots.txt e la sitemap degli eventi vanno d'accordo.
define( 'ABSPATH', '/' );
function add_action() {}
function add_filter() {}
function home_url( $p = '' ) { return 'https://www.betnero.it' . $p; }
function wp_parse_url( $u, $c ) { return parse_url( $u, $c ); }
function apply_filters( $h, $v ) { return $v; }
function sanitize_title( $t ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $t ) ), '-' ); }
require __DIR__ . '/../inc/event-urls.php';
require __DIR__ . '/../inc/seo-crawl.php';
require __DIR__ . '/../inc/sitemap-eventi.php';
require __DIR__ . '/../inc/tornei-avviso.php';
foreach ( array(
	'calcio/serie-a/roma-milan.html'                                    => true,
	'calcio/supercoppa-italiana/inter-lazio.html'                       => true,
	'volley/italy-superlega/volley-verona-modena-volley.html'           => true,
	'volley/italy-serie-a1-women/chieri-76-volleyball-cda-talmassons.html' => true,
	'volley/italy-superlega.html'                                       => true,
	'volley/international-mevza/a-b.html'                               => false,
	'calcio/serie-a-altro/a-b.html'                                     => false,
) as $u => $si ) {
	$ok = bnc_sitemap_allowed( home_url( '/scommesse-sportive/' . $u ) ) === $si;
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $u . "\n";
}
foreach ( array(
	array( 'football', 'italy-super-cup', 'Italy - Super Cup', 'supercoppa-italiana' ),
	array( 'football', 'italy-supercoppa', 'Italy - Supercoppa', 'supercoppa-italiana' ),
	array( 'volleyball', 'volleyball-italy-supercoppa', 'Italy - Supercoppa', 'italy-supercoppa' ),
	array( 'football', 'italy-serie-a', 'Italy - Serie A', 'serie-a' ),
	array( 'football', 'brazil-serie-a', 'Brazil - Serie A', 'brazil-serie-a' ),
) as $c ) {
	$ok = $c[3] === bnc_ev_league_slug( array( 'sport' => $c[0], 'league_slug' => $c[1], 'league_name' => $c[2] ) );
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $c[0] . ' ' . $c[2] . "\n";
}
function bnc_odds_principal_slugs() { return array( 'portugal-liga-portugal' ); }
foreach ( array(
	array( 'volleyball-italy-superlega', '/scommesse-sportive/volley/italy-superlega/', true ),
	array( 'basketball-italy-serie-a', '/scommesse-sportive/basket/serie-a/a-b.html', true ),
	array( 'basketball-italy-serie-a2', '/scommesse-sportive/basket/italy-serie-a2/', false ),
	array( 'volleyball-italy-serie-a1-women', '/scommesse-sportive/volley/italy-serie-a1-women/', true ),
	array( 'volleyball-international-champions-league-pool-a', '/scommesse-sportive/volley/international-champions-league-pool-a/', true ),
	array( 'volleyball-international-champions-league-women-pool-b', '/scommesse-sportive/volley/international-champions-league-women-pool-b/a-b.html', true ),
	array( 'volleyball-international-cev-champions-league-knockout-stage', '/scommesse-sportive/volley/international-cev-champions-league-knockout-stage/', true ),
	array( 'volleyball-international-champions-league', '/scommesse-sportive/volley/international-champions-league/a-b.html', true ),
	array( 'volleyball-international-cev-champions-league', '/scommesse-sportive/volley/international-cev-champions-league/', true ),
	array( 'volleyball-international-cev-cup', '/scommesse-sportive/volley/international-cev-cup/', false ),
	array( 'volleyball-international-mevza', '/scommesse-sportive/volley/international-mevza/', false ),
	array( 'portugal-liga-portugal', '/scommesse-sportive/calcio/portugal-liga-portugal/', true ),
) as $c ) {
	echo ( bnc_seo_lega_ok( $c[0], $c[1] ) === $c[2] ? 'ok   ' : 'ERRORE ' ) . 'indicizza ' . $c[1] . "\n";
}
foreach ( array( // sport, nome del torneo, deve avvisare
	array( 'volleyball', 'International - World Championship, Pool A', true ),
	array( 'volleyball', 'International - Nations League Women', true ),
	array( 'volleyball', 'International - Champions League, Pool A', false ),
	array( 'volleyball', 'Italy - Superlega', false ),
	array( 'volleyball', 'International - MEVZA', false ),
	array( 'tennis', 'ATP - Australian Open, Melbourne, Australia, Men Singles', true ),
	array( 'tennis', 'ATP Challenger - Rome, Italy', false ),
	array( 'tennis', 'ITF Men - Bali, R1', false ),
	array( 'football', 'International - World Cup, Group A', true ),
	array( 'football', 'International - World Cup, European Qualifiers, Group I', false ),
	array( 'football', 'International - UEFA Nations League, Finals', true ),
	array( 'football', 'Italy - Supercoppa', false ),
	array( 'football', 'England - National League', false ),
	array( 'basketball', 'International - EuroCup, Group A', false ),
	array( 'basketball', 'International - Euroleague Women, Main Round, Group E', false ),
	array( 'basketball', 'International - World Cup, Group A', true ),
) as $c ) {
	$r = bnc_tornei_chiusi( array( array( 'sport' => $c[0], 'league_slug' => $c[0] . '-' . sanitize_title( $c[1] ), 'league_name' => $c[1], 'n' => 3 ) ) );
	echo ( $c[2] === (bool) $r ? 'ok   ' : 'ERRORE ' ) . 'avviso ' . $c[0] . ' ' . $c[1] . "\n";
}

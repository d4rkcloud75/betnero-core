<?php
// php tools/test-robots.php : le righe Allow del robots.txt e la sitemap degli eventi vanno d'accordo.
define( 'ABSPATH', '/' );
define( 'BNC_EV_ROOT', 'scommesse-sportive' );
function add_action() {}
function add_filter() {}
function home_url( $p = '' ) { return 'https://www.betnero.it' . $p; }
function wp_parse_url( $u, $c ) { return parse_url( $u, $c ); }
require __DIR__ . '/../inc/seo-crawl.php';
require __DIR__ . '/../inc/sitemap-eventi.php';
foreach ( array(
	'calcio/serie-a/roma-milan.html'                                    => true,
	'calcio/italy-supercoppa/inter-lazio.html'                          => true,
	'volley/italy-superlega/volley-verona-modena-volley.html'           => true,
	'volley/italy-serie-a1-women/chieri-76-volleyball-cda-talmassons.html' => true,
	'volley/italy-superlega.html'                                       => true,
	'volley/international-mevza/a-b.html'                               => false,
	'calcio/serie-a-altro/a-b.html'                                     => false,
) as $u => $si ) {
	$ok = bnc_sitemap_allowed( home_url( '/scommesse-sportive/' . $u ) ) === $si;
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $u . "\n";
}

<?php
/**
 * Plugin Name:       Betnero Core
 * Plugin URI:        https://www.betnero.it/
 * Description:       Operatori (casino e bookmaker), tabelle, toplist, schede recensione e barra in basso di Betnero. Sostituisce JetEngine, JetSmartFilters, JetPopup e lo snippet della toplist.
 * Version:           0.9.324
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Carmelo Brischetto
 * Author URI:        https://carmelobrischetto.it/
 * License:           GPLv2 or later
 * Text Domain:       betnero-core
 * GitHub Plugin URI: d4rkcloud75/betnero-core
 * Primary Branch:    main
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BETNERO_CORE_VERSION', '0.9.324' );
define( 'BETNERO_CORE_FILE', __FILE__ );
define( 'BETNERO_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BETNERO_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once BETNERO_CORE_DIR . 'inc/fields.php';
require_once BETNERO_CORE_DIR . 'inc/operators.php';
require_once BETNERO_CORE_DIR . 'inc/metabox.php';
require_once BETNERO_CORE_DIR . 'inc/data.php';
require_once BETNERO_CORE_DIR . 'inc/render.php';
require_once BETNERO_CORE_DIR . 'inc/convert.php';
require_once BETNERO_CORE_DIR . 'inc/blocks.php';
require_once BETNERO_CORE_DIR . 'inc/bonus-multipla.php';
require_once BETNERO_CORE_DIR . 'inc/home-blocks.php';
require_once BETNERO_CORE_DIR . 'inc/toplist-auto.php';
require_once BETNERO_CORE_DIR . 'inc/bottom-bar.php';
require_once BETNERO_CORE_DIR . 'inc/admin-pages.php';
require_once BETNERO_CORE_DIR . 'inc/rest.php';
require_once BETNERO_CORE_DIR . 'inc/assets-clean.php';
require_once BETNERO_CORE_DIR . 'inc/timing.php';
require_once BETNERO_CORE_DIR . 'inc/velox.php';
require_once BETNERO_CORE_DIR . 'inc/deploy.php';
require_once BETNERO_CORE_DIR . 'inc/analytics.php';
require_once BETNERO_CORE_DIR . 'inc/schema.php';
require_once BETNERO_CORE_DIR . 'inc/transfer.php';
require_once BETNERO_CORE_DIR . 'inc/odds.php';
require_once BETNERO_CORE_DIR . 'inc/yoast-vars.php';
require_once BETNERO_CORE_DIR . 'inc/odds-table.php';
require_once BETNERO_CORE_DIR . 'inc/odds-boost.php';
require_once BETNERO_CORE_DIR . 'inc/betcheck.php';
require_once BETNERO_CORE_DIR . 'inc/odds-top.php';
require_once BETNERO_CORE_DIR . 'inc/odds-verdi.php';
require_once BETNERO_CORE_DIR . 'inc/odds-scorer.php';
require_once BETNERO_CORE_DIR . 'inc/football-data.php';
require_once BETNERO_CORE_DIR . 'inc/football-match.php';
require_once BETNERO_CORE_DIR . 'inc/live.php';
require_once BETNERO_CORE_DIR . 'inc/serie-a-calendario.php';
require_once BETNERO_CORE_DIR . 'inc/odds-page.php';
require_once BETNERO_CORE_DIR . 'inc/match-state.php'; // 0.9.182
require_once BETNERO_CORE_DIR . 'inc/event-urls.php';
require_once BETNERO_CORE_DIR . 'inc/sitemap-eventi.php';
require_once BETNERO_CORE_DIR . 'inc/sport-nav.php';
require_once BETNERO_CORE_DIR . 'inc/league-auto.php';
require_once BETNERO_CORE_DIR . 'inc/pronostici-admin.php';
require_once BETNERO_CORE_DIR . 'inc/pronostici-filtro.php';
require_once BETNERO_CORE_DIR . 'inc/pronostici-immagine.php';
require_once BETNERO_CORE_DIR . 'inc/odds-league.php';
require_once BETNERO_CORE_DIR . 'inc/nav-menu.php';
require_once BETNERO_CORE_DIR . 'inc/link-fix.php';
require_once BETNERO_CORE_DIR . 'inc/seo-crawl.php';
require_once BETNERO_CORE_DIR . 'inc/data-auto.php';
require_once BETNERO_CORE_DIR . 'inc/logo-recensione.php';
require_once BETNERO_CORE_DIR . 'inc/quote-storico.php';
require_once BETNERO_CORE_DIR . 'inc/radar.php';
require_once BETNERO_CORE_DIR . 'inc/radar-registro.php'; // 0.9.195: registro dei segnali per l'archivio del Radar
require_once BETNERO_CORE_DIR . 'inc/telegram.php'; // 0.9.290: avvisi Telegram sulla quota
require_once BETNERO_CORE_DIR . 'inc/uso.php'; // 0.9.293: conteggi anonimi di uso
require_once BETNERO_CORE_DIR . 'inc/tornei-avviso.php'; // 0.9.299: tornei importanti chiusi dal robots.txt
require_once BETNERO_CORE_DIR . 'inc/consenso.php'; // 0.9.298: banner dei cookie e percorsi di chi accetta
require_once BETNERO_CORE_DIR . 'inc/schedina.php';
require_once BETNERO_CORE_DIR . 'inc/multipla.php'; // 0.9.278
require_once BETNERO_CORE_DIR . 'inc/sidebar-categorie.php';
require_once BETNERO_CORE_DIR . 'inc/pronostici-tab.php';
require_once BETNERO_CORE_DIR . 'inc/indexnow.php';

register_activation_hook( __FILE__, function () {
	bnc_register_post_type();
	flush_rewrite_rules();
} );

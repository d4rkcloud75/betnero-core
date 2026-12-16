<?php
/**
 * Blocchi Betnero.
 *
 *   betnero/tabella-casino     tabella completa con filtri
 *   betnero/tabella-scommesse  tabella bookmaker
 *   betnero/toplist            versione compatta (nel testo o in sidebar)
 *   betnero/scheda-operatore   testata e testi delle pagine recensione
 *
 * Stessi nomi dei blocchi del tema: le pagine gia' fatte non cambiano.
 * Il tema, se trova questo plugin, non registra i suoi.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	$v = BETNERO_CORE_VERSION;
	wp_register_style( 'betnero-tables', BETNERO_CORE_URL . 'assets/css/tables.css', array(), $v );
	wp_register_style( 'betnero-scheda', BETNERO_CORE_URL . 'assets/css/scheda.css', array( 'betnero-tables' ), $v );
	wp_register_style( 'betnero-bar', BETNERO_CORE_URL . 'assets/css/bar.css', array(), $v );
	wp_register_style( 'betnero-faq', BETNERO_CORE_URL . 'assets/css/faq.css', array(), $v );
	wp_register_script( 'betnero-tables', BETNERO_CORE_URL . 'assets/js/tables.min.js', array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_script( 'betnero-bar', BETNERO_CORE_URL . 'assets/js/bar.js', array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_script( 'betnero-lightbox', BETNERO_CORE_URL . 'assets/js/lightbox.min.js', array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_script( 'betnero-faq', BETNERO_CORE_URL . 'assets/js/faq.min.js', array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_script(
		'betnero-blocks-editor',
		BETNERO_CORE_URL . 'assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-api-fetch', 'wp-data' ),
		$v,
		true
	);

	$common = array(
		'editor_script' => 'betnero-blocks-editor',
		'style'         => 'betnero-tables',
		'category'      => 'betnero',
		'supports'      => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
	);

	register_block_type( 'betnero/tabella-casino', $common + array(
		'title'           => 'Tabella casino',
		'attributes'      => array(
			'showFilters' => array( 'type' => 'boolean', 'default' => true ),
			'showParere'  => array( 'type' => 'boolean', 'default' => true ),
			'limit'       => array( 'type' => 'number', 'default' => 0 ),
			'align'       => array( 'type' => 'string' ),
			'className'   => array( 'type' => 'string' ),
		),
		'render_callback' => function ( $attributes ) {
			return bnc_render_table( 'casino', $attributes );
		},
	) );

	register_block_type( 'betnero/tabella-scommesse', $common + array(
		'title'           => 'Tabella scommesse',
		'attributes'      => array(
			'showFilters' => array( 'type' => 'boolean', 'default' => false ),
			'limit'       => array( 'type' => 'number', 'default' => 0 ),
			'align'       => array( 'type' => 'string' ),
			'className'   => array( 'type' => 'string' ),
		),
		'render_callback' => function ( $attributes ) {
			return bnc_render_table( 'scommesse', $attributes );
		},
	) );

	register_block_type( 'betnero/toplist', $common + array(
		'title'           => 'Toplist compatta',
		'attributes'      => array(
			'type'      => array( 'type' => 'string', 'default' => 'casino' ),
			'limit'     => array( 'type' => 'number', 'default' => 5 ),
			'title'     => array( 'type' => 'string', 'default' => '' ),
			'layout'    => array( 'type' => 'string', 'default' => 'inline' ),
			'align'     => array( 'type' => 'string' ),
			'className' => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_render_toplist',
	) );

	register_block_type( 'betnero/scheda-operatore', array(
		'title'           => 'Scheda operatore',
		'editor_script'   => 'betnero-blocks-editor',
		'style'           => 'betnero-scheda',
		'category'        => 'betnero',
		'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
		'attributes'      => array(
			'operatore' => array( 'type' => 'number', 'default' => 0 ),
			'parte'     => array( 'type' => 'string', 'default' => 'tutto' ),
			'align'     => array( 'type' => 'string' ),
			'className' => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_render_scheda',
	) );

	/* Accordion: stile "FAQ Betnero" per il blocco Dettagli di WordPress (sostituisce JetTabs) */
	register_block_style( 'core/details', array(
		'name'         => 'bn-faq',
		'label'        => 'FAQ Betnero',
		'style_handle' => 'betnero-faq',
	) );
} );

add_filter( 'block_categories_all', function ( $cats ) {
	foreach ( $cats as $c ) {
		if ( 'betnero' === $c['slug'] ) {
			return $cats;
		}
	}
	array_unshift( $cats, array( 'slug' => 'betnero', 'title' => 'Betnero' ) );
	return $cats;
} );

/**
 * Dati FAQ strutturati (schema.org FAQPage) dai blocchi Dettagli con stile
 * "FAQ Betnero", solo se nella pagina non ci sono gia' FAQ di Yoast.
 */
/** 0.9.178: domande e risposte stampate da PHP (FAQ campionato, Radar), unite nello stesso FAQPage. */
function bnc_faq_extra( $q = null, $a = null ) {
	static $items = array();
	if ( null !== $q && '' !== trim( (string) $q ) && '' !== trim( (string) $a ) ) {
		$items[ trim( (string) $q ) ] = trim( wp_strip_all_tags( (string) $a ) );
	}
	return $items;
}

add_action( 'wp_footer', function () {
	if ( ! is_singular() ) {
		return;
	}
	$post  = get_post();
	$extra = bnc_faq_extra();
	if ( ! $post || ( false === strpos( $post->post_content, 'is-style-bn-faq' ) && ! $extra ) || has_block( 'yoast/faq-block', $post ) ) {
		return;
	}
	// 0.4.7: se la pagina ha gia' un FAQPage scritto a mano (plugin Betnero Schema Markup), non se ne aggiunge un secondo.
	if ( bnc_has_manual_faq_schema( $post->ID ) ) {
		return;
	}
	$items  = array();
	$blocks = parse_blocks( $post->post_content );
	// 0.4.8: se la pagina ha il riquadro "Le domande piu' frequenti" (bn-faqbox), valgono solo le domande li' dentro;
	// le altre fisarmoniche della pagina sono sezioni di contenuto, non FAQ.
	$box = array();
	foreach ( bnc_flatten_blocks( $blocks ) as $b ) {
		if ( false !== strpos( isset( $b['attrs']['className'] ) ? $b['attrs']['className'] : '', 'bn-faqbox' ) && ! empty( $b['innerBlocks'] ) ) {
			$box = array_merge( $box, $b['innerBlocks'] );
		}
	}
	foreach ( bnc_flatten_blocks( $box ? $box : $blocks ) as $b ) {
		if ( 'core/details' !== $b['blockName'] || false === strpos( isset( $b['attrs']['className'] ) ? $b['attrs']['className'] : '', 'is-style-bn-faq' ) ) {
			continue;
		}
		$html = render_block( $b );
		if ( ! preg_match( '#<summary[^>]*>(.*?)</summary>(.*)</details>#is', $html, $m ) ) {
			continue;
		}
		$q = trim( wp_strip_all_tags( $m[1] ) );
		$a = trim( wp_strip_all_tags( $m[2] ) );
		// Solo le vere domande (le fisarmoniche di contenuto, es. "Pragmatic Play", non sono FAQ).
		if ( $q && $a && '?' === mb_substr( $q, -1 ) ) {
			$items[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ) );
		}
	}
	foreach ( $extra as $q => $a ) {
		$items[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ) );
	}
	if ( $items ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
} );

function bnc_has_manual_faq_schema( $post_id ) {
	// Conta solo se il plugin che stampa gli schema scritti a mano e' attivo: spento, i suoi dati restano ma non escono.
	$active = (array) get_option( 'active_plugins', array() );
	if ( ! in_array( 'betnero-schema-markup/betnero-schema-markup.php', $active, true ) ) {
		return false;
	}
	foreach ( (array) get_post_meta( $post_id ) as $key => $vals ) {
		if ( 0 === strpos( $key, '_yoast' ) ) {
			continue;
		}
		foreach ( (array) $vals as $v ) {
			if ( is_string( $v ) && false !== strpos( $v, 'FAQPage' ) ) {
				return true;
			}
		}
	}
	return false;
}

function bnc_flatten_blocks( $blocks ) {
	$out = array();
	foreach ( $blocks as $b ) {
		$out[] = $b;
		if ( ! empty( $b['innerBlocks'] ) ) {
			$out = array_merge( $out, bnc_flatten_blocks( $b['innerBlocks'] ) );
		}
	}
	return $out;
}

/* Dettagli animati: lo script si carica solo dove c'e' almeno un blocco Dettagli. */
add_filter( 'render_block_core/details', function ( $html, $block ) {
	$cls = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	wp_enqueue_script( 'betnero-faq' ); // Dalla 0.3.4: tutti i blocchi Dettagli si aprono animati.
	return $html;
}, 10, 2 );

/* 0.9.186 (Francesco, 16/12): i caroselli di articoli (blocco Query) non mostrano l'articolo o la pagina che si sta leggendo.
   Nella core e non nel functions.php del tema, che si sovrascrive a ogni aggiornamento. */
add_filter( 'query_loop_block_query_vars', function ( $query ) {
	$id = is_singular() ? get_queried_object_id() : 0;
	if ( $id ) {
		$query['post__not_in'] = array_merge( (array) ( $query['post__not_in'] ?? array() ), array( $id ) );
	}
	return $query;
}, 20 );

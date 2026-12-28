<?php
/**
 * Menu "Sport e campionati" (0.9.78, design approvato il 03/12).
 *
 * Desktop (da 1100 px): colonna a sinistra nelle pagine campionato e nelle pagine partita,
 * con gli sport che hanno quote attive, i loro tornei e il numero di partite in programma.
 * Sotto i 1100 px: una riga "Serie A · 10 partite — Cambia" sopra le quote che apre lo stesso elenco.
 *
 * Titolo -> /scommesse-sportive.html, nome dello sport -> sua pagina, freccetta -> apre/chiude
 * i tornei, torneo -> sua pagina (se non esiste, quella dello sport).
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ordine dei tornei di calcio nel menu; gli altri dopo, in ordine alfabetico. */
/** 0.9.90: id API-Football delle competizioni principali, per il logo nel menu. */
function bnc_nav_fd_ids() {
	return array( 'italy-serie-a' => 135, 'italy-serie-b' => 136, 'italy-coppa-italia' => 137, 'international-clubs-uefa-champions-league' => 2, 'international-clubs-uefa-europa-league' => 3, 'international-clubs-uefa-conference-league' => 848, 'england-premier-league' => 39, 'spain-laliga' => 140, 'germany-bundesliga' => 78, 'france-ligue-1' => 61 );
}

function bnc_nav_order() {
	return array( 'italy-serie-a', 'italy-serie-b', 'italy-coppa-italia', 'international-clubs-uefa-champions-league', 'international-clubs-uefa-europa-league', 'international-clubs-uefa-conference-league', 'england-premier-league', 'spain-laliga', 'germany-bundesliga', 'france-ligue-1' );
}

/** 0.9.79: nomi dei paesi in italiano e bandierine (gli altri restano come arrivano dal fornitore). */
function bnc_nav_country( $name ) {
	$it = array(
		'Italy' => array( 'Italia', '🇮🇹' ), 'England' => array( 'Inghilterra', '🏴' ), 'Spain' => array( 'Spagna', '🇪🇸' ),
		'Germany' => array( 'Germania', '🇩🇪' ), 'France' => array( 'Francia', '🇫🇷' ), 'Portugal' => array( 'Portogallo', '🇵🇹' ),
		'Netherlands' => array( 'Olanda', '🇳🇱' ), 'Belgium' => array( 'Belgio', '🇧🇪' ), 'Scotland' => array( 'Scozia', '🏴' ),
		'Turkey' => array( 'Turchia', '🇹🇷' ), 'Greece' => array( 'Grecia', '🇬🇷' ), 'Austria' => array( 'Austria', '🇦🇹' ),
		'Switzerland' => array( 'Svizzera', '🇨🇭' ), 'Brazil' => array( 'Brasile', '🇧🇷' ), 'Argentina' => array( 'Argentina', '🇦🇷' ),
		'Albania' => array( 'Albania', '🇦🇱' ),
		'Algeria' => array( 'Algeria', '🇩🇿' ),
		'Armenia' => array( 'Armenia', '🇦🇲' ),
		'Australia' => array( 'Australia', '🇦🇺' ),
		'Azerbaijan' => array( 'Azerbaigian', '🇦🇿' ),
		'Bahrain' => array( 'Bahrain', '🇧🇭' ),
		'Bangladesh' => array( 'Bangladesh', '🇧🇩' ),
		'Belarus' => array( 'Bielorussia', '🇧🇾' ),
		'Bolivia' => array( 'Bolivia', '🇧🇴' ),
		'Bulgaria' => array( 'Bulgaria', '🇧🇬' ),
		'Cameroon' => array( 'Camerun', '🇨🇲' ),
		'Chile' => array( 'Cile', '🇨🇱' ),
		'China' => array( 'Cina', '🇨🇳' ),
		'Colombia' => array( 'Colombia', '🇨🇴' ),
		'Croatia' => array( 'Croazia', '🇭🇷' ),
		'Cyprus' => array( 'Cipro', '🇨🇾' ),
		'Czechia' => array( 'Repubblica Ceca', '🇨🇿' ),
		'Czech Republic' => array( 'Repubblica Ceca', '🇨🇿' ),
		'Denmark' => array( 'Danimarca', '🇩🇰' ),
		'Ecuador' => array( 'Ecuador', '🇪🇨' ),
		'Egypt' => array( 'Egitto', '🇪🇬' ),
		'Finland' => array( 'Finlandia', '🇫🇮' ),
		'Georgia' => array( 'Georgia', '🇬🇪' ),
		'Guatemala' => array( 'Guatemala', '🇬🇹' ),
		'Honduras' => array( 'Honduras', '🇭🇳' ),
		'Hungary' => array( 'Ungheria', '🇭🇺' ),
		'Iceland' => array( 'Islanda', '🇮🇸' ),
		'India' => array( 'India', '🇮🇳' ),
		'Indonesia' => array( 'Indonesia', '🇮🇩' ),
		'Iran' => array( 'Iran', '🇮🇷' ),
		'Iraq' => array( 'Iraq', '🇮🇶' ),
		'Ireland' => array( 'Irlanda', '🇮🇪' ),
		'Israel' => array( 'Israele', '🇮🇱' ),
		'Japan' => array( 'Giappone', '🇯🇵' ),
		'Jordan' => array( 'Giordania', '🇯🇴' ),
		'Kuwait' => array( 'Kuwait', '🇰🇼' ),
		'Lebanon' => array( 'Libano', '🇱🇧' ),
		'Malaysia' => array( 'Malaysia', '🇲🇾' ),
		'Mauritania' => array( 'Mauritania', '🇲🇷' ),
		'Mexico' => array( 'Messico', '🇲🇽' ),
		'Montenegro' => array( 'Montenegro', '🇲🇪' ),
		'Morocco' => array( 'Marocco', '🇲🇦' ),
		'Northern Ireland' => array( 'Irlanda del Nord', '🇬🇧' ),
		'Norway' => array( 'Norvegia', '🇳🇴' ),
		'Oman' => array( 'Oman', '🇴🇲' ),
		'Paraguay' => array( 'Paraguay', '🇵🇾' ),
		'Peru' => array( 'Perù', '🇵🇪' ),
		'Poland' => array( 'Polonia', '🇵🇱' ),
		'Qatar' => array( 'Qatar', '🇶🇦' ),
		'Romania' => array( 'Romania', '🇷🇴' ),
		'Russia' => array( 'Russia', '🇷🇺' ),
		'Rwanda' => array( 'Rwanda', '🇷🇼' ),
		'Saudi Arabia' => array( 'Arabia Saudita', '🇸🇦' ),
		'Serbia' => array( 'Serbia', '🇷🇸' ),
		'Slovakia' => array( 'Slovacchia', '🇸🇰' ),
		'Slovenia' => array( 'Slovenia', '🇸🇮' ),
		'South Africa' => array( 'Sudafrica', '🇿🇦' ),
		'South Korea' => array( 'Corea del Sud', '🇰🇷' ),
		'Korea Republic' => array( 'Corea del Sud', '🇰🇷' ),
		'Sweden' => array( 'Svezia', '🇸🇪' ),
		'Thailand' => array( 'Thailandia', '🇹🇭' ),
		'Tunisia' => array( 'Tunisia', '🇹🇳' ),
		'Ukraine' => array( 'Ucraina', '🇺🇦' ),
		'United Arab Emirates' => array( 'Emirati Arabi', '🇦🇪' ),
		'Uruguay' => array( 'Uruguay', '🇺🇾' ),
		'Uzbekistan' => array( 'Uzbekistan', '🇺🇿' ),
		'Venezuela' => array( 'Venezuela', '🇻🇪' ),
		'Vietnam' => array( 'Vietnam', '🇻🇳' ),
		'Wales' => array( 'Galles', '🏴' ),
		'Kazakhstan' => array( 'Kazakistan', '🇰🇿' ),
		'Bosnia and Herzegovina' => array( 'Bosnia', '🇧🇦' ),
		'North Macedonia' => array( 'Macedonia del Nord', '🇲🇰' ),
		'Estonia' => array( 'Estonia', '🇪🇪' ),
		'Latvia' => array( 'Lettonia', '🇱🇻' ),
		'Lithuania' => array( 'Lituania', '🇱🇹' ),
		'Costa Rica' => array( 'Costa Rica', '🇨🇷' ),
		'Canada' => array( 'Canada', '🇨🇦' ),
		'Nigeria' => array( 'Nigeria', '🇳🇬' ),
		'Ghana' => array( 'Ghana', '🇬🇭' ),
		'Kenya' => array( 'Kenya', '🇰🇪' ),
		'Syria' => array( 'Siria', '🇸🇾' ),
		'Malta' => array( 'Malta', '🇲🇹' ),
		'Luxembourg' => array( 'Lussemburgo', '🇱🇺' ),
		'Moldova' => array( 'Moldavia', '🇲🇩' ),
		'El Salvador' => array( 'El Salvador', '🇸🇻' ),
		'Philippines' => array( 'Filippine', '🇵🇭' ),
		'Singapore' => array( 'Singapore', '🇸🇬' ),
		'Hong Kong' => array( 'Hong Kong', '🇭🇰' ),
		'USA' => array( 'USA', '🇺🇸' ), 'International Clubs' => array( 'Coppe europee', '🇪🇺' ), 'International' => array( 'Internazionali', '🌍' ), 'International Youth' => array( 'Giovanili internazionali', '🌍' ), 'World' => array( 'Mondo', '🌍' ), 'Europe' => array( 'Europa', '🇪🇺' ),
	);
	return isset( $it[ $name ] ) ? $it[ $name ] : array( $name, '🌍' );
}

/** Sport, campionati principali e campionati per paese, con le partite che hanno quote. Cache di 10 minuti. */
function bnc_nav_data() {
	$data = get_transient( 'bnc_nav_data_' . BETNERO_CORE_VERSION );
	if ( is_array( $data ) ) {
		return $data;
	}
	global $wpdb;
	$t      = bnc_odds_table();
	$s      = bnc_odds_settings();
	$princ  = array();
	foreach ( bnc_odds_principal_slugs() as $slug ) {
		$princ[ $slug ] = true;
	}
	$whole = array_flip( (array) $s['sports'] );
	// phpcs:ignore WordPress.DB
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT sport, league_slug, MAX(league_name) AS league_name, SUM( status = 'pending' AND start > %s AND odds_updated IS NOT NULL AND odds NOT IN ('', '[]', '{}', 'null') ) AS n FROM {$t} WHERE " . bnc_odds_visible_sql() . " GROUP BY sport, league_slug", gmdate( 'Y-m-d H:i:s' ) ), ARRAY_A );
	$labels = array( 'football' => 'Calcio', 'tennis' => 'Tennis', 'basketball' => 'Basket', 'volleyball' => 'Pallavolo' );
	$icons  = array( 'football' => '⚽', 'tennis' => '🎾', 'basketball' => '🏀', 'volleyball' => '🏐' );
	$data   = array();
	foreach ( (array) $rows as $r ) {
		$sp = '' === $r['sport'] ? 'football' : $r['sport'];
		$is_p = ! empty( $princ[ $r['league_slug'] ] );
		if ( ! $is_p && ( ! isset( $whole[ $sp ] ) || ! (int) $r['n'] ) ) {
			continue; // solo i principali e, per gli sport seguiti per intero, i campionati con partite e quote
		}
		if ( ! isset( $data[ $sp ] ) ) {
			$data[ $sp ] = array(
				'label' => isset( $labels[ $sp ] ) ? $labels[ $sp ] : ucfirst( $sp ),
				'icon'  => isset( $icons[ $sp ] ) ? $icons[ $sp ] : '•',
				'slug'  => bnc_ev_sport_slug( array( 'sport' => $sp ) ),
				'princ' => array(),
				'paesi' => array(),
			);
		}
		$ev          = array( 'sport' => $sp, 'league_slug' => $r['league_slug'], 'league_name' => $r['league_name'] );
		list( $url ) = bnc_ev_league_page( $ev );
		$pos         = strpos( (string) $r['league_name'], ' - ' );
		$country     = false !== $pos ? substr( $r['league_name'], 0, $pos ) : 'Altri';
		$item        = array(
			'nome' => trim( str_replace( 'UEFA ', '', bnc_odds_league_label( $r['league_name'] ) ) ),
			'n'    => (int) $r['n'],
			'url'  => $url,
			'logo' => ( isset( bnc_nav_fd_ids()[ $r['league_slug'] ] ) && function_exists( 'bnc_fd_league_logo' ) ) ? bnc_fd_league_logo( bnc_nav_fd_ids()[ $r['league_slug'] ] ) : '',
		);
		if ( $is_p ) {
			$data[ $sp ]['princ'][ $r['league_slug'] ] = $item;
		}
		if ( isset( $whole[ $sp ] ) && $item['n'] ) {
			list( $cn, $fl ) = bnc_nav_country( $country );
			if ( ! isset( $data[ $sp ]['paesi'][ $cn ] ) ) {
				$data[ $sp ]['paesi'][ $cn ] = array( 'flag' => $fl, 'n' => 0, 'leghe' => array() );
			}
			$data[ $sp ]['paesi'][ $cn ]['leghe'][ $r['league_slug'] ] = $item;
			$data[ $sp ]['paesi'][ $cn ]['n']                         += $item['n'];
		}
	}
	$ord = array_flip( bnc_nav_order() );
	$by  = function ( $list ) use ( $ord ) {
		uksort( $list, function ( $a, $b ) use ( $ord, $list ) {
			$ia = isset( $ord[ $a ] ) ? $ord[ $a ] : 999;
			$ib = isset( $ord[ $b ] ) ? $ord[ $b ] : 999;
			return $ia === $ib ? strcmp( $list[ $a ]['nome'], $list[ $b ]['nome'] ) : $ia - $ib;
		} );
		return $list;
	};
	$first = array( 'Italia', 'Coppe europee', 'Inghilterra', 'Spagna', 'Germania', 'Francia' );
	foreach ( $data as $sp => $d ) {
		$data[ $sp ]['princ'] = $by( $d['princ'] );
		foreach ( $d['paesi'] as $cn => $pz ) {
			$data[ $sp ]['paesi'][ $cn ]['leghe'] = $by( $pz['leghe'] );
		}
		uksort( $data[ $sp ]['paesi'], function ( $a, $b ) use ( $first ) {
			$ia = array_search( $a, $first, true );
			$ib = array_search( $b, $first, true );
			$ia = false === $ia ? 99 : $ia;
			$ib = false === $ib ? 99 : $ib;
			return $ia === $ib ? strcmp( $a, $b ) : $ia - $ib;
		} );
		$page               = get_page_by_path( BNC_EV_ROOT . '/' . $d['slug'] );
		$data[ $sp ]['url'] = ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
	}
	$sorted = array();
	foreach ( array( 'football', 'tennis', 'basketball', 'volleyball' ) as $sp ) {
		if ( isset( $data[ $sp ] ) ) {
			$sorted[ $sp ] = $data[ $sp ];
		}
	}
	$data = $sorted + $data;
	set_transient( 'bnc_nav_data_' . BETNERO_CORE_VERSION, $data, 10 * MINUTE_IN_SECONDS );
	return $data;
}

/** Una voce di campionato. */
function bnc_nav_li( $slug, $l, $cur_league, $icon = '' ) {
	$on = $slug === $cur_league;
	return '<li><a href="' . esc_url( $l['url'] ) . '" class="' . ( $on ? 'on' : '' ) . ( 0 === $l['n'] ? ' zero' : '' ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . ( ! empty( $l['logo'] ) ? '<img class="bns-lg" src="' . esc_url( $l['logo'] ) . '" alt="" width="18" height="18" loading="lazy" decoding="async">' : ( '' !== $icon ? '<span class="bns-lg bns-ic" aria-hidden="true">' . esc_html( $icon ) . '</span>' : '' ) ) . '<span class="bns-nm">' . esc_html( $l['nome'] ) . '</span><b>' . (int) $l['n'] . '</b></a></li>';
}

/** L'elenco (uguale su desktop e su mobile), con la ricerca. */
function bnc_nav_tree( $cur_sport, $cur_league ) {
	$data = bnc_nav_data();
	if ( ! $data ) {
		return '';
	}
	static $js = false;
	$h = '';
	if ( ! $js ) {
		$js = true; // ricerca: filtra i campionati per nome in tutti i menu della pagina
		$h .= '<script>document.addEventListener("input",function(e){var q=e.target;if(!q.matches||!q.matches("[data-bns-search]"))return;var v=q.value.trim().toLowerCase(),r=q.closest(".bns-nav,.bns-mob");r.querySelectorAll("li").forEach(function(li){li.hidden=v&&li.textContent.toLowerCase().indexOf(v)<0;});r.querySelectorAll(".bns-paese,.bns-sport").forEach(function(d){if(v){var any=d.querySelector("li:not([hidden])");d.hidden=!any;if(any)d.open=true;}else{d.hidden=false;}});r.querySelectorAll(".bns-grp").forEach(function(g){g.hidden=!!v;});});</script>';
	}
	$h .= '<div class="bns-search"><input type="search" placeholder="Cerca un campionato" aria-label="Cerca un campionato" data-bns-search></div>';
	foreach ( $data as $sp => $d ) {
		$open = $sp === $cur_sport || ( '' === $cur_sport && 'football' === $sp ); // 0.9.92: aperto solo lo sport della pagina
		$h   .= '<details class="bns-sport"' . ( $open ? ' open' : '' ) . '><summary><span class="ic" aria-hidden="true">' . esc_html( $d['icon'] ) . '</span>';
		$h   .= $d['url'] ? '<a href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['label'] ) . '</a>' : '<span>' . esc_html( $d['label'] ) . '</span>';
		// 0.9.104 (Andrea, siloing): nelle pagine di campionato e partita gli altri sport sono solo il link alla loro pagina.
		if ( '' !== $cur_league && $sp !== $cur_sport ) {
			$h .= '</summary></details>';
			continue;
		}
		$h   .= '<span class="ch" aria-hidden="true"></span></summary>';
		if ( $d['princ'] ) {
			$h .= ( $d['paesi'] ? '<p class="bns-grp">Principali</p>' : '' ) . '<ul>';
			foreach ( $d['princ'] as $slug => $l ) {
				$h .= bnc_nav_li( $slug, $l, $cur_league, $d['icon'] );
			}
			$h .= '</ul>';
		}
		if ( $d['paesi'] ) {
			$h .= '<p class="bns-grp">Per paese</p>';
			foreach ( $d['paesi'] as $cn => $pz ) {
				$popen = isset( $pz['leghe'][ $cur_league ] ); // 0.9.92: aperto solo il paese del campionato della pagina
				$h    .= '<details class="bns-paese"' . ( $popen ? ' open' : '' ) . '><summary><span class="fl" aria-hidden="true">' . esc_html( $pz['flag'] ) . '</span>' . esc_html( $cn ) . '<em>' . (int) $pz['n'] . '</em><span class="ch" aria-hidden="true"></span></summary><ul>';
				foreach ( $pz['leghe'] as $slug => $l ) {
					$h .= bnc_nav_li( $slug, $l, $cur_league, $d['icon'] );
				}
				$h .= '</ul></details>';
			}
		}
		$h .= '</details>';
	}
	return $h;
}

/** Colonna desktop. */
function bnc_nav_column( $cur_sport, $cur_league ) {
	$tree = bnc_nav_tree( $cur_sport, $cur_league );
	if ( '' === $tree ) {
		return '';
	}
	$root = get_page_by_path( BNC_EV_ROOT );
	$tit  = $root ? '<a href="' . esc_url( get_permalink( $root ) ) . '">Sport e campionati</a>' : 'Sport e campionati';
	return '<nav class="bns-nav" aria-label="Sport e campionati"><p class="bns-tit">' . $tit . '</p>' . $tree . '</nav>';
}

/** Riga mobile con "Cambia". */
function bnc_nav_mobile( $cur_sport, $cur_league ) {
	if ( ! bnc_nav_data() ) {
		return '';
	}
	$data = bnc_nav_data();
	$lab  = 'Sport e campionati';
	$sub  = '';
	$l = null;
	if ( $cur_sport && isset( $data[ $cur_sport ] ) ) {
		if ( isset( $data[ $cur_sport ]['princ'][ $cur_league ] ) ) {
			$l = $data[ $cur_sport ]['princ'][ $cur_league ];
		} else {
			foreach ( $data[ $cur_sport ]['paesi'] as $pz ) {
				if ( isset( $pz['leghe'][ $cur_league ] ) ) {
					$l = $pz['leghe'][ $cur_league ];
				}
			}
		}
	}
	if ( $l ) {
		$lab = $l['nome'];
		$sub = '<span>· ' . (int) $l['n'] . ' partite</span>';
	}
	// 0.9.104 (Andrea): un solo menu nell'HTML; su mobile l'albero si copia dalla colonna al primo "Cambia".
	return '<details class="bns-mob" ontoggle="if(this.open&&!this.dataset.f){var n=document.querySelector(\'.bns-nav\');if(n){this.dataset.f=1;n.querySelectorAll(\':scope > :not(.bns-tit):not(script)\').forEach(function(x){this.appendChild(x.cloneNode(true));},this);}}"><summary><strong>' . esc_html( $lab ) . '</strong>' . $sub . '<i>Cambia</i></summary></details>';
}

/** Inserisce menu e riga mobile nel layout a colonne (.bnm-cols / .bnm-main). */
function bnc_nav_inject( $html, $cur_sport, $cur_league ) {
	$col = bnc_nav_column( $cur_sport, $cur_league );
	if ( '' === $col ) {
		return $html;
	}
	$mob  = bnc_nav_mobile( $cur_sport, $cur_league );
	$html = preg_replace( '#<div class="bnm-cols">#', '<div class="bnm-cols has-nav">' . $col, $html, 1 );
	return preg_replace( '#(<div class="bnm-main[^"]*">)#', '$1' . $mob, $html, 1 );
}

/* Cache svuotata quando cambiano i campionati seguiti. */
add_action( 'update_option_bnc_odds', function () {
	delete_transient( 'bnc_nav_data_' . BETNERO_CORE_VERSION );
} );

/*
 * 0.9.83: pagine Scommesse (scommesse-sportive e le pagine sport sotto) con il menu a sinistra e la
 * colonna laterale a destra, come le pagine campionato. Le pagine con il blocco Quote campionato o
 * Pagina partita hanno gia' le colonne.
 */
function bnc_nav_bet_page() {
	static $sp = null;
	if ( null !== $sp ) {
		return $sp;
	}
	$sp = false;
	if ( ! is_page() || get_query_var( 'bn_partita' ) || get_query_var( 'bn_lega' ) ) {
		return $sp;
	}
	$id  = get_queried_object_id();
	$uri = get_page_uri( $id );
	if ( BNC_EV_ROOT !== $uri && 0 !== strpos( $uri, BNC_EV_ROOT . '/' ) ) {
		return $sp;
	}
	if ( has_block( 'betnero/quote-campionato', $id ) || has_block( 'betnero/pagina-partita', $id ) ) {
		return $sp;
	}
	$map = array( 'calcio' => 'football', 'tennis' => 'tennis', 'basket' => 'basketball', 'volley' => 'volleyball', 'pallavolo' => 'volleyball' ); // 0.9.202: anche la pallavolo
	$sl  = basename( $uri );
	$sp  = isset( $map[ $sl ] ) ? $map[ $sl ] : '';
	return $sp;
}
add_action( 'wp_enqueue_scripts', function () {
	if ( false !== bnc_nav_bet_page() ) {
		wp_enqueue_style( 'betnero-quote' );
		wp_enqueue_style( 'betnero-tables' );
	}
}, 20 );
add_filter( 'render_block_core/post-content', function ( $html ) {
	static $done = false;
	$sp = bnc_nav_bet_page();
	if ( false === $sp || $done || ! function_exists( 'bnc_side_bonus_render' ) ) {
		return $html;
	}
	$done = true;
	// 0.9.106: tennis e basket senza tabella quote nella pagina: le prossime partite in automatico, in cima.
	$auto = array( 'tennis' => 'tennis', 'basketball' => 'basket' );
	if ( isset( $auto[ $sp ] ) && false === strpos( $html, 'data-tab' ) && function_exists( 'bnc_odds_table_block' ) ) {
		$tab  = bnc_odds_table_block( array( 'campionato' => $auto[ $sp ], 'limite' => 20, 'giorni' => 3, 'risultati' => false, 'titolo' => 'Le prossime partite di ' . $auto[ $sp ] ) );
		$html = $tab . $html;
	}
	$hero = bnc_nav_cut_hero( $html );
	$html .= false !== strpos( $html, 'class="bnq bnr"' ) ? bnc_radar_faq() : ''; // 0.9.287: solo Calcio, in fondo al testo
	$feat = bnc_featured_render( array( 'limite' => 3 ) + ( '' !== $sp ? array( 'sport' => $sp ) : array() ) ); // 0.9.202: le partite dello sport della pagina (Volley mostrava il calcio)
	$ops  = function_exists( 'bnc_bonus_slider' ) ? array_slice( bnc_operators( 'scommesse' ), 0, 10 ) : array();
	$h    = '<div class="bnm-page bns-bet">' . ( $ops ? '<div class="bnm-only-mobile">' . bnc_bonus_slider( $ops, 'I migliori bookmaker', '' ) . '</div>' : '' ); // 0.9.283 (Andrea): come nelle pagine campionato
	$h   .= '<div class="bnm-cols"><div class="bnm-main">' . $html . '</div>';
	$h   .= '<aside class="bnm-aside" aria-label="Colonna laterale">' . bnc_side_bonus_render( array( 'limite' => 10 ) ) . $feat . bnc_latest_tips_render( array() ) . '</aside></div></div>';
	return $hero . bnc_nav_inject( $h, $sp, '' );
}, 40 );

/* 0.9.287 (Andrea): nella pagina Calcio il Radar di tutti i campionati, sotto le prossime partite. */
add_filter( 'render_block_betnero/tabella-partite', function ( $html ) {
	return 'football' === bnc_nav_bet_page() ? $html . bnc_radar_block( array( 'campionato' => 'tutti', 'faq' => false ) ) : $html;
} );

/*
 * 0.9.106: nelle pagine Scommesse la classifica a schede diventa lo slider dei bonus: al posto della tabella
 * in Scommesse sportive. Da telefono lo slider sta in cima a tutte le pagine Scommesse (0.9.283, Andrea).
 */
add_filter( 'render_block_betnero/classifica', function ( $html, $block ) {
	$sp   = bnc_nav_bet_page();
	$live = is_page( 'scommesse-live' ); // 0.9.284: non ha menu e colonne, lo slider prende il posto della lista (solo da telefono)
	if ( ( false === $sp && ! $live ) || ! function_exists( 'bnc_bonus_slider' ) ) {
		return $html;
	}
	$ops = array_slice( bnc_operators( 'scommesse' ), 0, 10 );
	if ( ! $ops ) {
		return $html;
	}
	if ( $live ) {
		wp_enqueue_style( 'betnero-quote' );
		return '<div class="bnm-page"><div class="bnm-only-mobile">' . bnc_bonus_slider( $ops, 'I migliori bookmaker', '' ) . '</div><div class="bnm-only-desktop">' . $html . '</div></div>';
	}
	return '<div class="bnm-only-desktop">' . ( '' === $sp ? bnc_bonus_slider( $ops, $block['attrs']['titleSport'] ?? 'I migliori bookmaker ADM', '' ) : $html ) . '</div>'; // 0.9.283: da telefono lo slider e' in cima alla pagina
}, 10, 2 );

/** Toglie dal contenuto la fascia del titolo del tema (gruppo .bn-ph) e la restituisce, per metterla sopra le colonne. */
function bnc_nav_cut_hero( &$html ) {
	if ( ! preg_match( '#<div class="wp-block-group\b[^"]*?\s(?:bn-ph|bn-hh)(?=[\s"])#', $html, $mm, PREG_OFFSET_CAPTURE ) ) {
		return ''; // bn-ph: pagine interne; bn-hh: Scommesse sportive
	}
	$start = $mm[0][1];
	$depth = 0;
	$pos   = $start;
	while ( preg_match( '#<div\b|</div>#', $html, $m, PREG_OFFSET_CAPTURE, $pos ) ) {
		$depth += '</div>' === $m[0][0] ? -1 : 1;
		$pos    = $m[0][1] + strlen( $m[0][0] );
		if ( 0 === $depth ) {
			$hero = substr( $html, $start, $pos - $start );
			$html = substr( $html, 0, $start ) . substr( $html, $pos );
			return $hero;
		}
	}
	return ''; // html non bilanciato: si lascia com'e'
}

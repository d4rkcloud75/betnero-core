<?php
/**
 * Radar, calcoli (0.9.120).
 *
 * Per ogni partita in arrivo dei campionati del Radar e per ogni esito 1X2:
 * - media attuale e quota massima tra i bookmaker mostrati;
 * - apertura media (prima quota salvata nello storico per ogni bookmaker) e calo %;
 * - quota reale senza margine (probabilita' implicite normalizzate) e valore % della quota massima;
 * - 0.9.286 (Andrea): quanti bookmaker sono in calo, quando e' avvenuto il calo, margine di ogni bookmaker;
 * - bookmaker in ritardo: quota sopra la media e ferma, mentre gli altri sono scesi dopo che si e' fermato.
 * Cache per campionato in un transient, rigenerata a fine sync.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Soglie dei segnali in %, modificabili con il filtro. */
function bnc_radar_soglie() {
	return (array) apply_filters( 'bnc_radar_soglie', array(
		'calo'    => 5,  // calo della media dall'apertura
		'crollo'  => 10, // crollo forte (0.9.273, Andrea: col 15 il filtro restava vuoto)
		'valore'  => 2,  // quota massima sopra la quota reale
		'ritardo' => 1,  // ore minime senza variazioni per il bookmaker in ritardo
		'ritardo_max' => 24, // oltre, e' piu' probabile una quota vecchia nel feed che un bookmaker lento
		'scia'    => 2,  // calo degli altri da quando il bookmaker in ritardo si e' fermato
		'lampo'   => 5,  // calo nelle ultime 3 ore (le partite lontane si aggiornano ogni ora)
		'fermo'   => 1,  // variazione nelle ultime 24 ore sotto cui la quota e' stabile
	) );
}

/**
 * 0.9.188 (Andrea): mercati del Radar. esiti = chiave nello storico (unica tra i mercati) => [ etichetta, esito API ];
 * api = mercato di bnc_odds_markets(), linea = linea dell'Under/Over; tot = somma delle probabilita' reali
 * (1 per i mercati a esiti esclusivi, 2 per la Doppia chance, dove ogni risultato copre due esiti);
 * art = cosa va davanti all'esito nelle frasi: [ con l'articolo, con "su" ] (0.9.285, tabella di Andrea).
 */
function bnc_radar_mercati() {
	return array(
		'1x2'  => array( 'nome' => '1X2', 'art' => array( 'il segno ', 'sul segno ' ), 'api' => '1x2', 'tot' => 1, 'esiti' => array( '1' => array( '1', '1' ), 'X' => array( 'X', 'X' ), '2' => array( '2', '2' ) ) ),
		'uo'   => array( 'nome' => 'Under/Over 2,5', 'art' => array( "l'", "sull'" ), 'api' => 'uo', 'linea' => 2.5, 'tot' => 1, 'esiti' => array( 'over' => array( 'Over 2,5', 'over' ), 'under' => array( 'Under 2,5', 'under' ) ) ),
		'uo15' => array( 'nome' => 'Under/Over 1,5', 'art' => array( "l'", "sull'" ), 'api' => 'uo', 'linea' => 1.5, 'tot' => 1, 'esiti' => array( 'o15' => array( 'Over 1,5', 'over' ), 'u15' => array( 'Under 1,5', 'under' ) ) ),
		'gg'   => array( 'nome' => 'Goal/No Goal', 'art' => array( 'il ', 'sul ' ), 'api' => 'gg', 'tot' => 1, 'esiti' => array( 'yes' => array( 'Goal', 'yes' ), 'no' => array( 'No Goal', 'no' ) ) ),
		'dc'   => array( 'nome' => 'Doppia chance', 'art' => array( 'la Doppia chance ', 'sulla Doppia chance ' ), 'api' => 'dc', 'tot' => 2, 'esiti' => array( '1X' => array( '1X', '1X' ), 'X2' => array( 'X2', 'X2' ), '12' => array( '12', '12' ) ) ),
	);
}

/** Etichetta di un esito, es. "Over 2,5", "Goal", "1X". */
function bnc_radar_lbl( $mkt, $e ) {
	$m = bnc_radar_mercati();
	return isset( $m[ $mkt ]['esiti'][ $e ] ) ? $m[ $mkt ]['esiti'][ $e ][0] : (string) $e;
}

/** Quote di un bookmaker per tutti gli esiti del Radar: [ chiave => quota ]. Usata anche dallo storico. */
function bnc_radar_quote_book( $markets ) {
	$out = array();
	foreach ( bnc_radar_mercati() as $def ) {
		foreach ( $def['esiti'] as $k => $e ) {
			$q = bnc_odds_price( $markets, $def['api'], $e[1], isset( $def['linea'] ) ? $def['linea'] : 2.5 );
			if ( $q > 1 ) {
				$out[ (string) $k ] = $q;
			}
		}
	}
	return $out;
}

/**
 * Calcoli di una partita, per tutti i mercati del Radar. $now: [ book => [ esito => quota ] ]; $hist: [ esito => [ book => [ [ timestamp, quota ], ... ] ] ], dalla piu' vecchia.
 * Separata dalle query per poterla provare da sola.
 */
function bnc_radar_calcola( $now, $hist, $time ) {
	$mercati = array();
	$segnali = array();
	foreach ( bnc_radar_mercati() as $mk => $def ) {
		$c = bnc_radar_calcola_mercato( array_map( 'strval', array_keys( $def['esiti'] ) ), $def['tot'], $now, $hist, $time );
		if ( $c ) {
			$mercati[ $mk ] = $c['esiti'];
			foreach ( $c['segnali'] as $sg ) {
				$segnali[] = $mk . '-' . $sg;
			}
		}
	}
	return isset( $mercati['1x2'] ) ? array( 'mercati' => $mercati, 'segnali' => $segnali ) : null; // 0.9.188: senza 1X2 la partita resta fuori, come prima
}

/**
 * Variazione % della media dal momento $da: solo i bookmaker che quotavano gia' allora. null se erano meno della meta'.
 * $v = [ book => quota di oggi ], $h = [ book => [ [ timestamp, quota ], ... ] ].
 */
function bnc_radar_var( $v, $h, $da ) {
	$prima = 0;
	$dopo  = 0;
	$n     = 0;
	foreach ( $v as $b => $q ) {
		$q0 = 0;
		foreach ( isset( $h[ $b ] ) ? $h[ $b ] : array() as $r ) {
			if ( $r[0] > $da ) {
				break;
			}
			$q0 = $r[1];
		}
		if ( $q0 ) {
			$prima += $q0;
			$dopo  += $q;
			$n++;
		}
	}
	return $n && $n * 2 >= count( $v ) ? round( ( $dopo / $prima - 1 ) * 100, 1 ) : null;
}

/** Calcoli di un mercato: servono tutti gli esiti per la quota reale. */
function bnc_radar_calcola_mercato( $esiti, $tot, $now, $hist, $time ) {
	$sog = bnc_radar_soglie();
	$avg = array();
	foreach ( $esiti as $e ) {
		$v = array();
		foreach ( $now as $b => $q ) {
			if ( ! empty( $q[ $e ] ) ) {
				$v[ $b ] = (float) $q[ $e ];
			}
		}
		if ( ! $v ) {
			return null; // serve il mercato completo per la quota reale
		}
		$avg[ $e ] = $v;
	}
	$inv = 0;
	foreach ( $avg as $v ) {
		$inv += 1 / ( array_sum( $v ) / count( $v ) );
	}
	$out     = array();
	$segnali = array();
	foreach ( $avg as $e => $v ) {
		$media = array_sum( $v ) / count( $v );
		$reale = $media * $inv / $tot; // = 1 / probabilita' normalizzata
		arsort( $v );
		$max_b = key( $v );
		$st    = isset( $hist[ $e ] ) ? $hist[ $e ] : array();
		$ap    = array();
		$giu   = 0;
		foreach ( $st as $b => $r ) {
			if ( isset( $v[ $b ] ) ) {
				$ap[] = $r[0][1];
				$giu += $v[ $b ] < $r[0][1] - 0.001 ? 1 : 0;
			}
		}
		$apertura = $ap ? array_sum( $ap ) / count( $ap ) : 0;
		$calo     = $apertura ? round( ( $media - $apertura ) / $apertura * 100, 1 ) : 0; // 0.9.285: arrotondati qui, cosi' testo, etichette e filtri danno lo stesso esito
		$valore   = round( ( $v[ $max_b ] / $reale - 1 ) * 100, 1 );
		$ritardo  = null;
		if ( -$calo >= $sog['calo'] ) {
			foreach ( $v as $b => $q ) { // dalla quota piu' alta
				$ts  = isset( $st[ $b ] ) ? end( $st[ $b ] )[0] : $time;
				$ore = ( $time - $ts ) / HOUR_IN_SECONDS;
				if ( $q <= $media || $ore < $sog['ritardo'] || $ore > $sog['ritardo_max'] ) {
					continue;
				}
				$scia = bnc_radar_var( array_diff_key( $v, array( $b => 1 ) ), $st, $ts );
				if ( null !== $scia && -$scia >= $sog['scia'] ) {
					$ritardo = array( 'book' => $b, 'quota' => $q, 'ore' => (int) floor( $ore ), 'scia' => $scia );
					break;
				}
			}
		}
		$out[ $e ] = array(
			'media'    => round( $media, 2 ),
			'apertura' => round( $apertura, 2 ),
			'calo'     => $calo,
			'reale'    => round( $reale, 2 ),
			'max'      => round( $v[ $max_b ], 2 ),
			'max_book' => $max_b,
			'tutte'    => $v, // 0.9.173: per "Ho gia' un conto su" nella schedina
			'valore'   => $valore,
			'ritardo'  => $ritardo,
			'giu'      => $giu, // 0.9.286: quanti bookmaker sono sotto la loro apertura
			'var3'     => bnc_radar_var( $v, $st, $time - 3 * HOUR_IN_SECONDS ),
			'var24'    => bnc_radar_var( $v, $st, $time - 24 * HOUR_IN_SECONDS ),
		);
		if ( -$calo >= $sog['crollo'] ) {
			$segnali['crollo'] = 1;
		}
		if ( -$calo >= $sog['calo'] ) {
			$segnali['calo'] = 1;
		}
		if ( $valore >= $sog['valore'] ) {
			$segnali['valore'] = 1;
		}
	}
	return array( 'esiti' => $out, 'segnali' => array_keys( $segnali ) );
}

/** Dati del Radar di un campionato (slug locale, es. italy-serie-a). */
function bnc_radar_dati( $slug, $fresh = false ) {
	$key = 'bnc_radar4_' . md5( $slug ); // 0.9.286: consenso, velocita' e ritardo
	if ( ! $fresh ) {
		$c = get_transient( $key );
		if ( is_array( $c ) ) {
			return $c;
		}
	}
	global $wpdb;
	$books = array_keys( bnc_odds_shown_books() );
	$evs   = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, sport, league_slug, league_name, home, away, start, odds FROM ' . bnc_odds_table() . " WHERE league_slug = %s AND status = 'pending' AND start > %s ORDER BY start ASC LIMIT 80", $slug, gmdate( 'Y-m-d H:i:s' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$hist  = array();
	if ( $evs ) {
		$ids = implode( ',', array_map( 'intval', wp_list_pluck( $evs, 'id' ) ) );
		foreach ( (array) $wpdb->get_results( 'SELECT ev, book, esito, quota, ts FROM ' . bnc_storico_table() . " WHERE ev IN ({$ids}) ORDER BY id ASC", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$hist[ $r['ev'] ][ $r['esito'] ][ $r['book'] ][] = array( strtotime( $r['ts'] . ' UTC' ), (float) $r['quota'] );
		}
	}
	$out  = array();
	$time = time();
	foreach ( $evs as $ev ) {
		$odds = json_decode( (string) $ev['odds'], true );
		$now  = array();
		foreach ( $books as $b ) {
			if ( ! empty( $odds[ $b ] ) ) {
				$q = bnc_radar_quote_book( $odds[ $b ] );
				if ( $q ) {
					$now[ $b ] = $q;
				}
			}
		}
		$id = (int) $ev['id'];
		$c  = bnc_radar_calcola( $now, isset( $hist[ $id ] ) ? $hist[ $id ] : array(), $time );
		if ( $c ) {
			unset( $ev['odds'] );
			$out[] = array( 'ev' => $id, 'url' => bnc_ev_url( $ev ), 'quote' => $now ) + $ev + $c;
		}
	}
	// 0.9.122: in ordine di data (arrivano gia' ordinate dalla query).
	set_transient( $key, $out, HOUR_IN_SECONDS );
	return $out;
}

/** Chiamata a fine sync: rigenera la cache di tutti i campionati del Radar. */
function bnc_radar_rigenera() {
	foreach ( bnc_storico_leagues() as $slug ) {
		$d = bnc_radar_dati( $slug, true );
		if ( function_exists( 'bnc_radar_registra' ) ) {
			bnc_radar_registra( $d ); // 0.9.195: registro dei segnali
		}
	}
}

/* Controllo per gli amministratori: /wp-json/betnero/v1/radar/dati?campionato=italy-serie-a */
add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/radar/dati', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( $req ) {
			$slug = sanitize_title( (string) $req['campionato'] );
			if ( ! $slug ) {
				return array( 'campionati' => bnc_storico_leagues() );
			}
			return bnc_radar_dati( $slug );
		},
	) );
} );

/* ---------- Blocco betnero/radar (0.9.121) ---------- */

add_action( 'init', function () {
	register_block_type( 'betnero/radar', array(
		'title'           => 'Radar quote',
		'editor_script'   => 'betnero-blocks-editor',
		'style'           => 'betnero-quote',
		'category'        => 'betnero',
		'supports'        => array( 'html' => false ),
		'attributes'      => array(
			'campionato' => array( 'type' => 'string', 'default' => 'italy-serie-a' ),
			'limite'     => array( 'type' => 'number', 'default' => 8 ), // 0.9.196 (Andrea): max 8 card
			'titolo'     => array( 'type' => 'string', 'default' => '' ),
			'faq'        => array( 'type' => 'boolean', 'default' => true ),
			'compatto'   => array( 'type' => 'boolean', 'default' => false ), // 0.9.314: per la home
			'className'  => array( 'type' => 'string' ),
		),
		'render_callback' => 'bnc_radar_block',
	) );
}, 23 );

function bnc_radar_attrs( $a ) {
	$a = is_array( $a ) ? $a : array();
	return array(
		'campionato' => isset( $a['campionato'] ) ? sanitize_title( $a['campionato'] ) : 'italy-serie-a',
		'limite'     => max( 1, min( 30, isset( $a['limite'] ) ? (int) $a['limite'] : 8 ) ),
		'titolo'     => isset( $a['titolo'] ) ? sanitize_text_field( $a['titolo'] ) : '',
		'ev'         => isset( $a['ev'] ) ? (int) $a['ev'] : 0, // 0.9.311: solo questa partita
		'compatto'   => ! empty( $a['compatto'] ), // 0.9.314: solo 1X2, senza titolo, schede dei mercati e filtri
	);
}

/** 0.9.311: il Radar di una sola partita, per la pagina partita e l'articolo. Vuoto se il campionato non e' seguito o la partita e' iniziata. */
function bnc_radar_partita( $ev ) {
	return in_array( (string) $ev['league_slug'], bnc_storico_leagues(), true ) ? bnc_radar_block( array( 'campionato' => $ev['league_slug'], 'ev' => $ev['id'], 'faq' => false ) ) : '';
}

/** "+3,4%" / "−8,1%" */
function bnc_radar_pct( $v ) {
	return ( $v > 0 ? '+' : ( $v < 0 ? '−' : '' ) ) . number_format_i18n( abs( $v ), 1 ) . '%';
}

/** Testo per Google e per chi legge: il calo piu' forte e il valore migliore di un mercato. 0.9.285: uno per mercato, cambia con i filtri. */
function bnc_radar_testo( $items, $mk ) {
	$sog  = bnc_radar_soglie(); // 0.9.285 (Andrea): il testo cita un segnale solo se lo conta anche il filtro
	$calo = null;
	$val  = null;
	foreach ( $items as $it ) {
		foreach ( isset( $it['mercati'][ $mk ] ) ? $it['mercati'][ $mk ] : array() as $e => $x ) {
			if ( $x['apertura'] && ( ! $calo || $x['calo'] < $calo[2]['calo'] ) ) {
				$calo = array( $it, $e, $x );
			}
			if ( ! $val || $x['valore'] > $val[2]['valore'] ) {
				$val = array( $it, $e, $x );
			}
		}
	}
	$m = function ( $it ) {
		return bnc_odds_team( $it['home'] ) . ' – ' . bnc_odds_team( $it['away'] );
	};
	$art = bnc_radar_mercati()[ $mk ]['art'];
	$t   = '';
	if ( $calo && -$calo[2]['calo'] >= $sog['calo'] ) {
		$t = sprintf( 'Il calo più forte è %s di %s: da %s a %s (%s).', $art[1] . bnc_radar_lbl( $mk, $calo[1] ), $m( $calo[0] ), bnc_odds_fmt( $calo[2]['apertura'] ), bnc_odds_fmt( $calo[2]['media'] ), bnc_radar_pct( $calo[2]['calo'] ) );
	}
	if ( $val && $val[2]['valore'] >= $sog['valore'] ) {
		$t .= sprintf( ' La quota più alta rispetto alla quota reale è %s di %s a %s, %s sopra la quota senza margine (%s).', $art[0] . bnc_radar_lbl( $mk, $val[1] ), $m( $val[0] ), bnc_odds_fmt( $val[2]['max'] ), bnc_radar_pct( $val[2]['valore'] ), bnc_odds_fmt( $val[2]['reale'] ) );
	}
	return '' === $t ? 'Per ora le quote sono stabili, senza cali importanti.' : trim( $t );
}

/**
 * 0.9.286 (Andrea): sotto le quote di un mercato, per l'esito in calo piu' forte: quanti bookmaker scendono, quando, chi e' rimasto fermo.
 * Senza cali importanti dice solo se le quote sono ferme da un giorno.
 */
function bnc_radar_lettura( $mk, $esiti, $books ) {
	$sog = bnc_radar_soglie();
	$giu = null;
	$max = 0;
	foreach ( $esiti as $e => $x ) {
		if ( -$x['calo'] >= $sog['calo'] && ( null === $giu || $x['calo'] < $esiti[ $giu ]['calo'] ) ) {
			$giu = $e;
		}
		$max = max( $max, abs( $x['calo'] ) >= $sog['calo'] || null === $x['var24'] ? 100 : abs( $x['var24'] ) );
	}
	if ( null === $giu ) {
		return $max < $sog['fermo'] ? '<div class="bnr-let"><span class="bnr-vel">Stabile da 24 ore</span></div>' : '';
	}
	$x   = $esiti[ $giu ];
	$n   = count( $x['tutte'] );
	$lbl = ucfirst( preg_replace( "/^(il |la |l')/", '', bnc_radar_mercati()[ $mk ]['art'][0] ) ) . bnc_radar_lbl( $mk, $giu );
	if ( 1 === $n ) {
		$txt = 'quota di un solo bookmaker';
	} else {
		$txt = sprintf( '%s%d bookmaker su %d in calo', 1 === $x['giu'] ? 'solo ' : '', $x['giu'], $n );
	}
	if ( $x['giu'] < 2 && 2 !== $n ) {
		$tag = array( ' is-poco', 'Movimento isolato' );
	} elseif ( null !== $x['var3'] && -$x['var3'] >= $sog['lampo'] ) {
		$tag = array( ' is-lampo', 'Crollo lampo: ' . bnc_radar_pct( $x['var3'] ) . ' in 3 ore' );
	} elseif ( null === $x['var24'] ) {
		$tag = array( ' is-rec', 'Calo nelle ultime 24 ore' ); // quotata da meno di un giorno
	} elseif ( -$x['var24'] >= $sog['fermo'] ) {
		$tag = array( ' is-rec', 'In calo: ' . bnc_radar_pct( $x['var24'] ) . ' in 24 ore' );
	} else {
		$tag = array( '', 'Calo oltre 24h fa' );
	}
	$h = '<div class="bnr-let"><span class="bnr-pip" aria-hidden="true">' . str_repeat( '<i class="is-on"></i>', $x['giu'] ) . str_repeat( '<i></i>', $n - $x['giu'] ) . '</span><b>' . esc_html( $lbl . ': ' . $txt ) . '</b><span class="bnr-vel' . $tag[0] . '">' . esc_html( $tag[1] ) . '</span></div>';
	$r = $x['ritardo'];
	if ( $r && isset( $books[ $r['book'] ] ) ) {
		$scia = number_format_i18n( -$r['scia'], 1 );
		$h   .= '<div class="bnr-rit">' . esc_html( bnc_odds_book_label( $books[ $r['book'] ]['name'] ) ) . ' è ancora a <b>' . esc_html( bnc_odds_fmt( $r['quota'] ) ) . '</b>: ' . esc_html( sprintf( 'fermo da %s, mentre la media degli altri è scesa %s%s%%', 1 === $r['ore'] ? '1 ora' : $r['ore'] . ' ore', preg_match( '/^(8|11),/', $scia ) ? "dell'" : 'del ', $scia ) ) . '</div>';
	}
	return $h;
}

function bnc_radar_render( $a ) {
	$a     = bnc_radar_attrs( $a );
	$multi = 'tutti' === $a['campionato']; // 0.9.193: tutti i campionati del Radar insieme (pagina Scommesse Sportive)
	if ( $multi ) {
		$items = array();
		foreach ( bnc_storico_leagues() as $slug ) {
			$items = array_merge( $items, bnc_radar_dati( $slug ) );
		}
	} else {
		$items = bnc_radar_dati( $a['campionato'] );
	}
	$una = $a['ev'] > 0;
	if ( $una ) {
		$items = array_filter( $items, function ( $it ) use ( $a ) {
			return $it['ev'] === $a['ev'] && strtotime( $it['start'] . ' UTC' ) > time(); // i dati restano in cache fino a un'ora
		} );
	}
	if ( $a['compatto'] ) {
		foreach ( $items as $i => $it ) {
			$items[ $i ]['mercati'] = array_intersect_key( $it['mercati'], array( '1x2' => 1 ) );
			$items[ $i ]['segnali'] = preg_grep( '/^1x2-/', $it['segnali'] );
		}
		$items = array_filter( $items, function ( $it ) {
			return $it['mercati'] && strtotime( $it['start'] . ' UTC' ) > time();
		} );
	}
	usort( $items, function ( $x, $y ) { // prima le partite con piu' segnali (le variazioni piu' rilevanti), poi le piu' vicine; 0.9.196 anche sul singolo campionato (Andrea: max 8 card per rilevanza)
		return count( $y['segnali'] ) <=> count( $x['segnali'] ) ?: strcmp( $x['start'], $y['start'] );
	} );
	$tot   = count( $items ); // 0.9.279: il testo conta le partite seguite, non le card mostrate
	$con_quote = wp_list_pluck( $items, 'league_slug' ); // prima del taglio
	$items = array_slice( $items, 0, $a['limite'] );
	if ( ! $items ) {
		return '';
	}
	$books = bnc_odds_shown_books();
	$lg    = function ( $it ) {
		return function_exists( 'bnc_lg_name' ) ? bnc_lg_name( $it['league_name'], $it['league_slug'] ) : bnc_odds_league_label( $it['league_name'] );
	};
	$nome  = $multi ? 'calcio' : $lg( $items[0] );
	$mercati = bnc_radar_mercati();
	$cnt     = array(); // 0.9.188: conteggi per mercato, il JS li mostra sul mercato scelto
	foreach ( $mercati as $mk => $def ) {
		$cnt[ $mk ] = array( 'tutti' => 0, 'calo' => 0, 'valore' => 0, 'crollo' => 0 );
	}
	foreach ( $items as $it ) {
		foreach ( $it['mercati'] as $mk => $x ) {
			$cnt[ $mk ]['tutti']++;
		}
		foreach ( $it['segnali'] as $sg ) {
			list( $mk, $f ) = explode( '-', $sg, 2 );
			$cnt[ $mk ][ $f ]++;
		}
	}
	$sog = bnc_radar_soglie();
	$def_tot = wp_list_pluck( $mercati, 'tot' );
	if ( $a['compatto'] ) {
		$h = '<div class="bnq bnr is-compatto" data-m="1x2"><p class="bnr-camp">';
		foreach ( array( 'italy-serie-a' => array( 'serie-a', 'Serie A' ), 'italy-serie-b' => array( 'serie-b', 'Serie B' ), 'england-premier-league' => array( 'premier-league', 'Premier League' ), 'international-clubs-uefa-champions-league' => array( 'champions-league', 'Champions League' ) ) as $slug => $c ) { // 0.9.315 (Andrea): in quest'ordine e solo con quote
			$h .= in_array( $slug, $con_quote, true ) ? '<a href="/scommesse-sportive/calcio/' . $c[0] . '.html">' . $c[1] . '</a> ' : '';
		}
		$h .= '<a href="/scommesse-sportive/calcio.html">Tutti</a></p>';
	} else {
	$h   = '<div class="bnq bnr' . ( $una ? ' is-una' : '' ) . '" data-m="1x2" data-n="' . esc_attr( wp_json_encode( $cnt ) ) . '"><p class="bnq-title">' . esc_html( '' !== $a['titolo'] ? $a['titolo'] : ( $multi ? 'Radar quote calcio' : 'Radar quote ' . ( $una ? bnc_odds_team( $items[0]['home'] ) . '-' . bnc_odds_team( $items[0]['away'] ) : $nome ) ) ) . '</p>';
	$h  .= '<p class="bnr-intro">' . ( $una ? '' : esc_html( sprintf( 'Il Radar segue le quote 1X2, Under/Over 1,5 e 2,5, Goal/No Goal e Doppia chance di %d partite di %s sui bookmaker con licenza ADM e le confronta con le quote di apertura.', $tot, $nome ) ) );
	$frasi = array(); // 0.9.312: la stessa frase si scrive una volta sola e vale per piu' mercati
	foreach ( $mercati as $mk => $def ) {
		if ( $cnt[ $mk ]['tutti'] ) {
			$frasi[ bnc_radar_testo( $items, $mk ) ][] = $mk;
		}
	}
	foreach ( $frasi as $t => $mks ) {
		$h .= ' <span class="bnr-mk" data-m="' . esc_attr( implode( ' ', $mks ) ) . '">' . esc_html( $t ) . '</span>';
	}
	$h .= '</p>';
	$h  .= '<div class="bnr-mercati" role="group" aria-label="Scegli il mercato">';
	foreach ( $mercati as $mk => $def ) {
		if ( $cnt[ $mk ]['tutti'] ) {
			$h .= '<button type="button" data-m="' . esc_attr( $mk ) . '" aria-pressed="' . ( '1x2' === $mk ? 'true' : 'false' ) . '">' . esc_html( $def['nome'] ) . '</button>';
		}
	}
	$h .= '</div>';
	if ( ! $una ) {
	$h .= '<div class="bnr-filtri" role="group" aria-label="Filtra le partite">';
	foreach ( array( 'tutti' => 'Tutti', 'calo' => 'In calo', 'valore' => 'Valore', 'crollo' => 'Crolli forti' ) as $k => $f ) {
		$h .= '<button type="button" data-f="' . esc_attr( $k ) . '" aria-pressed="' . ( 'tutti' === $k ? 'true' : 'false' ) . '">' . esc_html( $f ) . ' <span>' . (int) $cnt['1x2'][ $k ] . '</span></button>';
	}
	$h .= '</div>';
	}
	}
	$h .= '<div class="bnr-list"' . ( $a['compatto'] ? ' tabindex="0" role="group" aria-label="Partite del Radar, scorri per vederle"' : '' ) . '>';
	$nome = function ( $n ) use ( $a ) { // 0.9.320: nella home le due squadre stanno su una riga, quindi senza il seguito del nome che nessuno usa
		$n = bnc_odds_team( $n );
		return $a['compatto'] ? preg_replace( '/^(Brighton|Tottenham|Wolverhampton|Newcastle|West Ham|Leeds) (?:(?:&|and) Hove Albion|Hotspur|Wanderers|United)$/', '$1', $n ) : $n;
	};
	foreach ( $items as $it ) {
		$has = array_map( function ( $mk ) {
			return 'm-' . $mk;
		}, array_keys( $it['mercati'] ) );
		$h  .= '<div class="bnr-card" data-s="' . esc_attr( implode( ' ', array_merge( $has, $it['segnali'] ) ) ) . '">';
		$h  .= $una ? '' : '<div class="bnr-head"><a href="' . esc_url( $it['url'] ) . '">' . bnc_team_badge( $it['home'] ) . '<span>' . esc_html( $nome( $it['home'] ) ) . '</span><span class="bnr-vs">–</span>' . bnc_team_badge( $it['away'] ) . '<span>' . esc_html( $nome( $it['away'] ) ) . '</span></a>';
		$h  .= $una ? '' : '<time datetime="' . esc_attr( gmdate( 'c', strtotime( $it['start'] . ' UTC' ) ) ) . '">' . ( $multi ? '<span class="bnr-lg">' . esc_html( $lg( $it ) ) . '</span> · ' : '' ) . esc_html( wp_date( 'D j/m H:i', strtotime( $it['start'] . ' UTC' ) ) ) . '</time></div>';
		foreach ( $it['mercati'] as $mk => $esiti ) {
			$h .= '<div class="bnr-mk" data-m="' . esc_attr( $mk ) . '"><div class="bnr-esiti is-' . count( $esiti ) . '">';
			foreach ( $esiti as $e => $x ) {
				$lbl = bnc_radar_lbl( $mk, $e );
				$cls = -$x['calo'] >= $sog['calo'] ? ' is-giu' : ( $x['calo'] >= $sog['calo'] ? ' is-su' : '' );
				$h  .= '<div class="bnr-es' . $cls . '"><span class="bnr-lbl">' . esc_html( $lbl ) . '</span>';
				$h  .= '<strong>' . esc_html( bnc_odds_fmt( $x['media'] ) ) . '</strong>';
				$h  .= '<span class="bnr-ap">' . ( $x['apertura'] && abs( $x['calo'] ) >= 0.5 ? esc_html( 'apertura ' . bnc_odds_fmt( $x['apertura'] ) . ' · ' . bnc_radar_pct( $x['calo'] ) ) : 'stabile' ) . '</span>';
				$h  .= '<span class="bnr-re">reale ' . esc_html( bnc_odds_fmt( $x['reale'] ) ) . '</span>';
				$h  .= bnc_sch_btn( $it, $lbl, $x['max'], isset( $books[ $x['max_book'] ] ) ? bnc_odds_book_label( $books[ $x['max_book'] ]['name'] ) : '', isset( $books[ $x['max_book'] ] ) ? $books[ $x['max_book'] ] : null, isset( $x['tutte'] ) ? $x['tutte'] : array() ); // 0.9.125: schedina
				if ( $x['valore'] >= $sog['valore'] ) {
					$h .= '<span class="bnr-tag is-val">' . esc_html( 'Valore ' . bnc_radar_pct( $x['valore'] ) . ( isset( $books[ $x['max_book'] ] ) ? ' su ' . bnc_odds_book_label( $books[ $x['max_book'] ]['name'] ) : '' ) ) . '</span>';
				}
				$h .= '</div>';
			}
			$marg = array(); // 0.9.286: quanto trattiene ogni bookmaker, solo se quota tutti gli esiti
			foreach ( $it['quote'] as $b => $q ) {
				$q = array_intersect_key( $q, $esiti );
				if ( isset( $books[ $b ] ) && count( $q ) === count( $esiti ) ) {
					$inv = 0;
					foreach ( $q as $v ) {
						$inv += 1 / $v;
					}
					$marg[ $b ] = round( ( $inv / $def_tot[ $mk ] - 1 ) * 100, 1 );
				}
			}
			$h .= '</div>' . bnc_radar_lettura( $mk, $esiti, $books ) . '<details class="bnr-conf"><summary>Confronta i bookmaker';
			if ( $marg ) {
				$h .= ' <span class="bnr-mg">margine ' . esc_html( ( min( $marg ) < max( $marg ) ? number_format_i18n( min( $marg ), 1 ) . '–' : '' ) . number_format_i18n( max( $marg ), 1 ) . '%' ) . '</span>';
			}
			$h .= '</summary><table><thead><tr><th>Bookmaker</th>';
			foreach ( $esiti as $e => $x ) {
				$h .= '<th>' . esc_html( bnc_radar_lbl( $mk, $e ) ) . '</th>';
			}
			$h .= '<th><abbr title="Margine del bookmaker">Marg.</abbr></th><th></th></tr></thead><tbody>';
			$primi = array(); // 0.9.285 (Andrea): in cima chi offre la quota con "Valore"
			foreach ( $esiti as $e => $x ) {
				if ( $x['valore'] >= $sog['valore'] ) {
					foreach ( $it['quote'] as $b => $q ) {
						if ( isset( $q[ $e ] ) && abs( $q[ $e ] - $x['max'] ) < 0.001 ) {
							$primi[ $b ] = $q;
						}
					}
				}
			}
			foreach ( $primi + $it['quote'] as $b => $q ) {
				if ( ! isset( $books[ $b ] ) || ! array_intersect_key( $q, $esiti ) ) {
					continue;
				}
				$h .= '<tr><td>' . esc_html( bnc_odds_book_label( $books[ $b ]['name'] ) ) . '</td>';
				foreach ( $esiti as $e => $x ) {
					$best = isset( $q[ $e ] ) && abs( $q[ $e ] - $x['max'] ) < 0.001;
					$h   .= '<td' . ( $best ? ' class="is-max"' : '' ) . '>' . ( isset( $q[ $e ] ) ? esc_html( bnc_odds_fmt( $q[ $e ] ) ) : '–' ) . '</td>';
				}
				$h .= '<td class="bnr-mgv' . ( count( $marg ) > 1 && isset( $marg[ $b ] ) && min( $marg ) === $marg[ $b ] ? ' is-max' : '' ) . '">' . ( isset( $marg[ $b ] ) ? esc_html( number_format_i18n( $marg[ $b ], 1 ) . '%' ) : '–' ) . '</td>';
				$h .= '<td>' . bnc_go_button( $books[ $b ], 'Vai', 'bnr-go' ) . '</td></tr>';
			}
			$h .= '</tbody></table></details></div>';
		}
		$h .= '</div>';
	}
	$h .= '</div>';
	if ( $a['compatto'] ) {
		return $h . '<p class="bnq-adm">18+ | Gioca responsabilmente | Le quote possono variare</p></div>';
	}
	if ( $una ) { // senza filtri il messaggio "nessuna partita" non serve
		return $h . '<p class="bnq-note">Media dei bookmaker ADM, aggiornata ogni 10 minuti. Apertura = prima quota rilevata. Quota reale (no-vig) = quota senza il margine del bookmaker: serve a stimare la probabilità di ogni esito.</p></div>';
	}
	$h .= '<p class="bnr-vuoto" hidden>Nessuna partita con questo segnale, per ora.</p>';
	$h .= '<p class="bnq-note">Media dei bookmaker ADM, aggiornata ogni 10 minuti. Apertura = prima quota rilevata. Quota reale = quota senza il margine del bookmaker. Valore = quota più alta sopra la quota reale. Margine = quanto trattiene il bookmaker: più è basso, più le quote sono alte.</p>';
	return $h . '<p class="bnq-adm">18+ | Gioca responsabilmente | Le quote possono variare</p></div>';
}

function bnc_radar_block( $a ) {
	$raw   = is_array( $a ) ? $a : array();
	$a     = bnc_radar_attrs( $a );
	$inner = bnc_radar_render( $a );
	if ( '' === $inner ) {
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<p class="bnq-empty">Nessuna partita in arrivo con quote per questo campionato. Controlla lo slug (es. italy-serie-a, italy-serie-b).</p>' : '';
	}
	wp_enqueue_script( 'betnero-quote' );
	bnc_tg_script(); // 0.9.290: avvisi Telegram
	$faq = ! isset( $raw['faq'] ) || $raw['faq'] ? bnc_radar_faq( $a['campionato'] ) : ''; // 0.9.178: fuori dalla parte che si ricarica
	return '<div class="bnq-live" data-top="' . esc_attr( wp_json_encode( $a ) ) . '" data-url="' . esc_url( rest_url( 'betnero/v1/radar/blocco' ) ) . '">' . $inner . '</div>' . $faq;
}

/**
 * 0.9.178: domande frequenti del Radar e della schedina, anche nei dati strutturati FAQPage.
 * Testi in bozza, da rileggere con Andrea e Francesco.
 */
function bnc_radar_faq( $campionato = 'tutti' ) {
	$qa = array(
		array( 'Cos\'è il Radar quote?', 'Il Radar segue le quote 1X2, Under/Over 1,5 e 2,5, Goal/No Goal e Doppia chance dei bookmaker ADM che confrontiamo e mostra come cambiano dalla prima rilevazione: le quote in calo, quelle con valore e i bookmaker rimasti indietro. Si aggiorna ogni 10 minuti.' ),
		array( 'Cosa vuol dire che una quota è in calo?', 'Che la quota media dei nostri bookmaker è scesa rispetto alla prima quota rilevata (apertura). Di solito succede quando i bookmaker ritengono quell\'esito più probabile di prima, per le giocate ricevute o per notizie sulla partita.' ),
		// 0.9.207 (Andrea): mancava il crollo forte
		array( 'Cos\'è un crollo forte?', 'È un calo della quota media di almeno il ' . (int) bnc_radar_soglie()['crollo'] . '% rispetto alla prima quota rilevata (per una quota in calo basta il ' . (int) bnc_radar_soglie()['calo'] . '%). È il segnale più forte del Radar: di solito arriva con notizie importanti sulla partita, come formazioni o infortuni, o con molte giocate sullo stesso esito. Con il filtro "Crolli forti" vedi solo questi.' ),
		array( 'Cos\'è la quota reale?', 'È la quota senza il margine del bookmaker. Si ricava dalle quote medie di tutti gli esiti di un mercato (per esempio 1, X e 2, oppure Over e Under) togliendo la parte che i bookmaker trattengono, e serve a stimare la probabilità di ogni esito.' ),
		array( 'Cosa significa "Valore"?', 'Che il bookmaker con la quota più alta paga più della quota reale stimata. Non è una vincita sicura: vuol dire solo che quella quota è più alta di quanto indichi la media del mercato.' ),
		array( 'Cosa vuol dire "fermo da" alcune ore?', 'Che quel bookmaker non ha cambiato la sua quota da qualche ora, mentre la media degli altri è scesa dopo che lui si è fermato. Finché non la aggiorna, la sua quota può restare più alta.' ),
		array( 'Come funziona la schedina?', 'Con il "+" accanto a una quota aggiungi l\'esito alla schedina, salvata solo nel tuo browser. Nel cassetto trovi quota totale, vincita potenziale, bonus multipla dei bookmaker, Bet-Check, Copertura Live e la condivisione su WhatsApp, Telegram, Facebook e X.' ),
		// 0.9.187: le tre del manuale (Andrea, 16/12), riscritte come funziona la schedina.
		array( 'Come funziona il filtro "Ho già un conto su…" nella schedina?', 'Segna i bookmaker su cui hai già un conto: la schedina li mette da parte e ti mostra quale altro operatore ADM offre la vincita più alta, così scopri dove conviene aprire un nuovo conto. Se nessun altro bookmaker ha quell\'esito, o se li segni tutti, ti mostra la quota migliore tra i tuoi conti. La scelta resta salvata solo nel tuo browser.' ),
		array( 'Che differenza c\'è tra Saldo Reale e Fun Bonus nelle quote maggiorate?', 'Nelle quote maggiorate i bookmaker ADM pagano la vincita alla quota normale in Saldo Reale, cioè denaro prelevabile, mentre la differenza fino alla quota maggiorata arriva come Fun Bonus, da rigiocare secondo le regole del bookmaker. La schedina ti mostra i due importi separati prima che tu giochi.' ),
		array( 'Quando conviene la Copertura Live al posto del Cash-Out?', 'Il Cash-Out offerto dal bookmaker di solito vale meno della vincita ancora in gioco, perché include un suo margine. Nella Copertura Live della schedina inserisci la quota live dell\'esito opposto e l\'offerta di Cash-Out: ti mostriamo quanto puntare per coprirti e se ti conviene di più la copertura o il Cash-Out.' ),
		// 0.9.290: solo quando gli avvisi sono visibili a tutti
		bnc_tg_on() && bnc_tg_set()['pub'] ? array( 'Come funzionano gli avvisi su Telegram?', 'Nella card della partita tocca "Avvisami se la quota sale", scegli l\'esito e la quota, poi premi Avvia su Telegram: serve solo la prima volta. Quando un bookmaker ADM raggiunge quella quota ricevi un messaggio, uno solo per avviso. Con /alert vedi o elimini i tuoi avvisi, con /stop cancelli tutto, compreso l\'identificativo della chat, l\'unico dato personale che salviamo.' ) : null,
		array( 'Il Radar garantisce una vincita?', 'No. Quote e stime aiutano a capire il mercato, ma il risultato di una partita resta incerto. Il gioco è vietato ai minori di 18 anni: gioca solo somme che puoi permetterti di perdere.' ),
	);
	$h = '<section class="bnm-faq bnr-faq"><h2 class="bnm-h2">Domande frequenti sul Radar quote</h2>';
	foreach ( array_filter( $qa ) as $x ) {
		$h .= '<details><summary>' . esc_html( $x[0] ) . '</summary><p>' . esc_html( $x[1] ) . '</p></details>';
		if ( function_exists( 'bnc_faq_extra' ) ) {
			bnc_faq_extra( $x[0], $x[1] );
		}
	}
	$h .= '</section>';
	// 0.9.201: archivio sotto le FAQ, spento finche' Andrea non da' l'ok (poi: add_filter( 'bnc_radar_archivio', '__return_true' ) o default a true)
	return apply_filters( 'bnc_radar_archivio', false ) ? $h . bnc_radar_archivio_html( $campionato ) : $h;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/radar/blocco', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'a' => array( 'type' => 'string', 'required' => true ) ),
		'callback'            => function ( $req ) {
			$res = rest_ensure_response( array( 'html' => bnc_radar_render( json_decode( (string) $req['a'], true ) ) ) );
			$res->header( 'Cache-Control', 'public, max-age=120' );
			return $res;
		},
	) );
} );

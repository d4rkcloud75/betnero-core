<?php
/**
 * Bet-Check di base (0.9.175): controllo statistico della schedina, nel cassetto.
 *
 * Il browser manda le partite e gli esiti 1X2 della schedina; qui, dalle quote salvate:
 * - probabilita' stimata di ogni esito senza margine (media delle quote 1X2 di tutti i bookmaker,
 *   probabilita' implicite normalizzate a 1);
 * - alternativa piu' prudente presa dalle quote vere: 1 -> doppia chance 1X, 2 -> X2, X -> Under 2,5,
 *   con la quota migliore dei nostri bookmaker e la sua probabilita' stimata.
 * Gli avvisi (evento piu' rischioso, stesso turno, stessa squadra, quota alta) li scrive il browser.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Probabilita' senza margine di 1, X e 2 (media delle quote dei bookmaker che le hanno tutte e tre). */
function bnc_bc_fair( $ev ) {
	$sum = array( '1' => 0.0, 'X' => 0.0, '2' => 0.0 );
	$n   = 0;
	foreach ( (array) $ev['odds'] as $list ) {
		$q = array();
		foreach ( array( '1', 'X', '2' ) as $o ) {
			$q[ $o ] = bnc_odds_price( $list, '1x2', $o );
		}
		if ( min( $q ) > 1 ) {
			foreach ( $q as $o => $v ) {
				$sum[ $o ] += $v;
			}
			$n++;
		}
	}
	if ( ! $n ) {
		return null;
	}
	$inv = array();
	foreach ( $sum as $o => $s ) {
		$inv[ $o ] = $n / $s; // 1 / quota media
	}
	$t = array_sum( $inv );
	return array_map( function ( $v ) use ( $t ) {
		return $v / $t;
	}, $inv );
}

/** 0.9.196: probabilita' senza margine di $a in un mercato a due esiti ($a contro $b), media dei bookmaker che li hanno entrambi. */
function bnc_bc_fair2( $ev, $mk, $a, $b, $linea = 2.5 ) {
	$sa = 0.0;
	$sb = 0.0;
	$n  = 0;
	foreach ( (array) $ev['odds'] as $list ) {
		$qa = bnc_odds_price( $list, $mk, $a, $linea );
		$qb = bnc_odds_price( $list, $mk, $b, $linea );
		if ( $qa > 1 && $qb > 1 ) {
			$sa += $qa;
			$sb += $qb;
			$n++;
		}
	}
	if ( ! $n ) {
		return 0.0;
	}
	$ia = $n / $sa;
	$ib = $n / $sb;
	return $ia / ( $ia + $ib );
}

/** 0.9.196: codici dei mercati a due esiti del Bet-Check => [ mercato, esito, esito opposto, linea ]. */
function bnc_bc_due() {
	return array(
		'U'   => array( 'uo', 'under', 'over', 2.5 ),
		'O'   => array( 'uo', 'over', 'under', 2.5 ),
		'U15' => array( 'uo', 'under', 'over', 1.5 ),
		'O15' => array( 'uo', 'over', 'under', 1.5 ),
		'U35' => array( 'uo', 'under', 'over', 3.5 ), // 0.9.278: li usa la multipla equilibrata
		'O35' => array( 'uo', 'over', 'under', 3.5 ),
		'GG'  => array( 'gg', 'yes', 'no', 2.5 ),
		'NG'  => array( 'gg', 'no', 'yes', 2.5 ),
	);
}

/** Controllo di una partita: $es = 1, X, 2, 1X, X2, 12 o un codice di bnc_bc_due() (0.9.196). */
function bnc_bc_event( $id, $es ) {
	$ev = bnc_odds_event( $id );
	if ( ! $ev ) {
		return null;
	}
	$out = array(
		'ev'   => (int) $id,
		'h'    => bnc_odds_team( $ev['home'] ),
		'a'    => bnc_odds_team( $ev['away'] ),
		'lg'   => function_exists( 'bnc_odds_league_label' ) ? bnc_odds_league_label( $ev['league_name'] ) : (string) $ev['league_name'],
		'd'    => wp_date( 'Y-m-d', strtotime( $ev['start'] . ' UTC' ) ),
		't'    => strtotime( $ev['start'] . ' UTC' ),
		'p'    => 0,
	);
	$due  = bnc_bc_due();
	$fair = bnc_bc_fair( $ev );
	if ( isset( $due[ $es ] ) ) { // 0.9.196: Under/Over 1,5 e 2,5, Goal/No Goal
		$d        = $due[ $es ];
		$out['p'] = round( bnc_bc_fair2( $ev, $d[0], $d[1], $d[2], $d[3] ), 4 );
	} elseif ( ! $fair ) {
		return $out;
	} else {
		$out['p'] = round( 1 === strlen( $es ) ? $fair[ $es ] : $fair[ $es[0] ] + $fair[ $es[1] ], 4 );
	}

	// alternativa piu' prudente, solo per gli esiti scelti dall'utente (non per quelle gia' proposte qui)
	if ( '1' === $es || '2' === $es ) {
		$c   = '1' === $es ? '1X' : 'X2';
		$alt = array( 'dc', $c, 2.5, $c, 'Doppia chance ' . $c, $fair[ $es ] + $fair['X'] );
	} elseif ( 'X' === $es ) {
		$alt = array( 'uo', 'under', 2.5, 'U', 'Under 2,5', bnc_bc_fair2( $ev, 'uo', 'under', 'over' ) );
	} elseif ( 'O' === $es || 'GG' === $es ) { // con Goal o Over 2,5 escono almeno 2 gol: l'Over 1,5 e' sempre piu' probabile
		$alt = array( 'uo', 'over', 1.5, 'O15', 'Over 1,5', bnc_bc_fair2( $ev, 'uo', 'over', 'under', 1.5 ) );
	} else {
		return $out;
	}
	list( $mk, $ok, $linea, $c, $lab, $alp ) = $alt;
	$all = array();
	foreach ( bnc_odds_shown_books() as $name => $op ) {
		$q = bnc_odds_price( isset( $ev['odds'][ $name ] ) ? $ev['odds'][ $name ] : array(), $mk, $ok, $linea );
		if ( $q > 1 ) {
			$all[ bnc_odds_book_label( $op['name'] ) ] = round( $q, 2 );
		}
	}
	if ( $all && $alp > $out['p'] ) {
		arsort( $all );
		$out['alt'] = array(
			'es' => $lab,
			'c'  => $c,
			'q'  => reset( $all ),
			'b'  => key( $all ),
			'p'  => round( $alp, 4 ),
			'a'  => $all,
		);
	}
	return $out;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/schedina/check', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			's' => array( 'type' => 'string', 'required' => true ), // "id:esito,id:esito"
		),
		'callback'            => function ( $req ) {
			$res = array();
			foreach ( array_slice( explode( ',', (string) $req['s'] ), 0, 30 ) as $pair ) {
				$p = explode( ':', $pair );
				if ( 2 === count( $p ) && ctype_digit( $p[0] ) && ( in_array( $p[1], array( '1', 'X', '2', '1X', 'X2', '12' ), true ) || isset( bnc_bc_due()[ $p[1] ] ) ) ) {
					$r = bnc_bc_event( (int) $p[0], $p[1] );
					if ( $r ) {
						$res[] = $r;
					}
				}
			}
			$out = rest_ensure_response( array( 'e' => $res ) );
			$out->header( 'Cache-Control', 'public, max-age=300' );
			return $out;
		},
	) );
} );

/* ---------- 0.9.197: quota stimata del Bet Builder (piu' esiti della stessa partita) ---------- */

/** L'esito $c (codice del Bet-Check) vince con il risultato $h-$a ($i-$j all'intervallo)? null = codice sconosciuto. */
function bnc_bb_vince( $c, $h, $a, $i = 0, $j = 0 ) {
	if ( preg_match( '/^T([1X2]|[OU][0-9]5)$/', (string) $c, $m ) ) { // 0.9.237: primo tempo, TX = pareggio all'intervallo, TO15 = Over 1,5
		return bnc_bb_vince( $m[1], $i, $j );
	}
	if ( preg_match( '/^P([1X2])([1X2])$/', (string) $c, $m ) ) { // 0.9.237: parziale/finale, PX1 = X all'intervallo e 1 alla fine
		return bnc_bb_vince( $m[1], $i, $j ) && bnc_bb_vince( $m[2], $h, $a );
	}
	$r = $h > $a ? '1' : ( $h < $a ? '2' : 'X' );
	$g = $h + $a;
	switch ( $c ) {
		case '1':
		case 'X':
		case '2':
			return $c === $r;
		case '1X':
		case 'X2':
		case '12':
			return false !== strpos( $c, $r );
		case 'O':
			return $g > 2.5;
		case 'U':
			return $g < 2.5;
		case 'O15':
			return $g > 1.5;
		case 'U15':
			return $g < 1.5;
		case 'GG':
			return $h > 0 && $a > 0;
		case 'NG':
			return ! ( $h > 0 && $a > 0 );
	}
	if ( preg_match( '/^R([0-9])([0-9])$/', (string) $c, $m ) ) { // 0.9.207: risultato esatto, R21 = 2-1
		return (int) $m[1] === (int) $h && (int) $m[2] === (int) $a;
	}
	if ( preg_match( '/^([HA]?)M([0-9])([0-9])$/', (string) $c, $m ) ) { // 0.9.236: multigol, M13 = da 1 a 3 gol; M79 = 7 o piu'. 0.9.241: HM13 = casa da 1 a 3
		$t = '' === $m[1] ? $g : ( 'H' === $m[1] ? $h : $a );
		return $t >= $m[2] && ( '9' === $m[3] || $t <= $m[3] );
	}
	if ( preg_match( '/^([HA])([OU])([0-9])5$/', (string) $c, $m ) ) { // 0.9.234: gol di una squadra, HO15 = casa Over 1,5
		$t = 'H' === $m[1] ? $h : $a;
		return 'O' === $m[2] ? $t > $m[3] + 0.5 : $t < $m[3] + 0.5;
	}
	if ( preg_match( '/^([OU])([0-9])5$/', (string) $c, $m ) ) { // 0.9.199: altre linee, O35 = Over 3,5
		return 'O' === $m[1] ? $g > $m[2] + 0.5 : $g < $m[2] + 0.5;
	}
	return null;
}

/** Gol attesi [ casa, ospite ] che riproducono l'Under/Over 2,5 e l'1X2 della partita (distribuzione di Poisson). */
function bnc_bb_gol_attesi( $fair, $po ) {
	$a = 0.2;
	$b = 9.0;
	for ( $i = 0; $i < 30; $i++ ) { // gol totali: piu' sono, piu' e' probabile l'Over 2,5
		$t  = ( $a + $b ) / 2;
		$ov = 1 - exp( - $t ) * ( 1 + $t + $t * $t / 2 );
		if ( $ov < $po ) {
			$a = $t;
		} else {
			$b = $t;
		}
	}
	$a = 0.0;
	$b = 1.0;
	for ( $i = 0; $i < 20; $i++ ) { // parte della squadra di casa: piu' e' alta, piu' l'1 stacca il 2
		$q = ( $a + $b ) / 2;
		$d = 0.0;
		foreach ( bnc_bb_poisson( $t * $q, $t * ( 1 - $q ) ) as $k => $v ) {
			list( $h, $o ) = explode( '-', $k );
			$d += $v * ( $h <=> $o );
		}
		if ( $d < $fair['1'] - $fair['2'] ) {
			$a = $q;
		} else {
			$b = $q;
		}
	}
	return array( $t * $q, $t * ( 1 - $q ) );
}

/** Probabilita' di ogni risultato da 0-0 a 9-9 con $lh e $la gol attesi. */
function bnc_bb_poisson( $lh, $la ) {
	$out = array();
	$ph  = exp( - $lh );
	for ( $h = 0; $h < 10; $h++ ) {
		$pa = exp( - $la );
		for ( $a = 0; $a < 10; $a++ ) {
			$out[ $h . '-' . $a ] = $ph * $pa;
			$pa                  *= $la / ( $a + 1 );
		}
		$ph *= $lh / ( $h + 1 );
	}
	return $out;
}

/** Probabilita' di ogni risultato esatto: media tra i bookmaker delle probabilita' implicite normalizzate. [ "h-a" => p ] */
function bnc_bb_risultati( $ev ) {
	$sum  = array();
	$n    = 0;
	$fair = bnc_bc_fair( $ev );
	$po   = bnc_bc_fair2( $ev, 'uo', 'over', 'under' );
	// 0.9.235: molte tabelle si fermano al 4 (niente 5-0, 0-5...): i risultati che mancano si aggiungono con la Poisson,
	// altrimenti le vittorie larghe risultano troppo rare e la quota troppo alta.
	$code = $fair && $po > 0 ? bnc_bb_poisson( ...bnc_bb_gol_attesi( $fair, $po ) ) : array();
	foreach ( (array) $ev['odds'] as $list ) {
		$inv = array();
		foreach ( (array) $list as $m ) {
			if ( ! isset( $m['name'] ) || 'correct score' !== strtolower( (string) $m['name'] ) || empty( $m['odds'] ) ) {
				continue;
			}
			foreach ( (array) $m['odds'] as $row ) {
				// le righe "altro risultato" si scartano: quei risultati arrivano dalla Poisson
				if ( isset( $row['label'], $row['odds'] ) && (float) $row['odds'] > 1 && preg_match( '/^\s*(\d+)\s*[-:]\s*(\d+)\s*$/', (string) $row['label'], $x ) ) {
					$inv[ (int) $x[1] . '-' . (int) $x[2] ] = 1 / (float) $row['odds'];
				}
			}
		}
		if ( count( $inv ) < 10 ) { // pochi risultati: tabella incompleta, meglio non usarla
			continue;
		}
		// 0.9.251: sui risultati rari i bookmaker caricano piu' margine, quindi non si toglie uguale su tutti: le probabilita'
		// implicite si elevano a $e, scelto perche' la tabella torni a 1 insieme ai risultati che mancano.
		$coda = array_diff_key( $code, $inv );
		$a    = 1.0;
		$b    = 2.0;
		for ( $i = 0; $i < 30; $i++ ) {
			$e = ( $a + $b ) / 2;
			$t = array_sum( $coda );
			foreach ( $inv as $v ) {
				$t += pow( $v, $e );
			}
			if ( $t > 1 ) {
				$a = $e;
			} else {
				$b = $e;
			}
		}
		foreach ( $inv as $k => $v ) {
			$inv[ $k ] = pow( $v, $e );
		}
		$inv += $coda;
		$t = array_sum( $inv );
		foreach ( $inv as $k => $v ) {
			$sum[ $k ] = ( isset( $sum[ $k ] ) ? $sum[ $k ] : 0 ) + $v / $t;
		}
		$n++;
	}
	if ( ! $n ) {
		return array();
	}
	$ris = array_map( function ( $v ) use ( $n ) {
		return $v / $n;
	}, $sum );
	// 0.9.198: senza le righe "altro" la tabella sottostima i risultati larghi (Lecce-Inter: 2 al 65% contro il 74% dell'1X2).
	// Si riallinea alle probabilita' dell'1X2 e dell'Under/Over 2,5, mercati completi, con qualche giro di adattamento proporzionale.
	for ( $i = 0; $i < 6; $i++ ) {
		if ( $fair ) {
			$tot = array( '1' => 0.0, 'X' => 0.0, '2' => 0.0 );
			foreach ( $ris as $k => $v ) {
				list( $h, $a ) = explode( '-', $k );
				$tot[ $h > $a ? '1' : ( $h < $a ? '2' : 'X' ) ] += $v;
			}
			foreach ( $ris as $k => $v ) {
				list( $h, $a ) = explode( '-', $k );
				$r = $h > $a ? '1' : ( $h < $a ? '2' : 'X' );
				$ris[ $k ] = $tot[ $r ] > 0 ? $v * $fair[ $r ] / $tot[ $r ] : $v;
			}
		}
		if ( $po > 0 ) {
			$ov = 0.0;
			foreach ( $ris as $k => $v ) {
				$ov += array_sum( explode( '-', $k ) ) > 2.5 ? $v : 0;
			}
			if ( $ov > 0 && $ov < 1 ) {
				foreach ( $ris as $k => $v ) {
					$ris[ $k ] = array_sum( explode( '-', $k ) ) > 2.5 ? $v * $po / $ov : $v * ( 1 - $po ) / ( 1 - $ov );
				}
			}
		}
	}
	return $ris;
}

/** Probabilita' che 0, 1... $n dei $n gol di una squadra cadano nel primo tempo, se ognuno ci cade con probabilita' $f. */
function bnc_bb_gol_tempo( $n, $f ) {
	$out = array( pow( 1 - $f, $n ) );
	for ( $i = 1; $i <= $n; $i++ ) {
		$out[ $i ] = $out[ $i - 1 ] * ( $n - $i + 1 ) / $i * $f / ( 1 - $f );
	}
	return $out;
}

/**
 * 0.9.242: quota stimata con un risultato esatto dentro: la sua quota vera $prezzo divisa per la probabilita' degli altri
 * esiti dato quel risultato. Il margine e' gia' nella quota vera. 0 = combinazione impossibile.
 */
function bnc_bb_esatto( $prezzo, $h, $a, $codes ) {
	$p = 0.0;
	foreach ( bnc_bb_gol_tempo( $h, 0.45 ) as $i => $pi ) { // 0.45: nel primo tempo cade poco meno della meta' dei gol
		foreach ( bnc_bb_gol_tempo( $a, 0.45 ) as $j => $pj ) {
			foreach ( $codes as $c ) {
				if ( ! bnc_bb_vince( $c, $h, $a, $i, $j ) ) {
					continue 2;
				}
			}
			$p += $pi * $pj;
		}
	}
	return $p > 0 ? $prezzo / $p : 0;
}

/** Quota vera del risultato esatto $h-$a, media delle probabilita' implicite dei bookmaker. 0 = nessuno la da'. */
function bnc_bb_prezzo_esatto( $ev, $h, $a ) {
	$inv = array();
	foreach ( (array) $ev['odds'] as $list ) {
		foreach ( (array) $list as $m ) {
			if ( ! isset( $m['name'] ) || 'correct score' !== strtolower( (string) $m['name'] ) || empty( $m['odds'] ) ) {
				continue;
			}
			foreach ( (array) $m['odds'] as $row ) {
				if ( isset( $row['label'], $row['odds'] ) && (float) $row['odds'] > 1 && preg_match( '/^\s*' . (int) $h . '\s*[-:]\s*' . (int) $a . '\s*$/', (string) $row['label'] ) ) {
					$inv[] = 1 / (float) $row['odds'];
				}
			}
		}
	}
	return $inv ? count( $inv ) / array_sum( $inv ) : 0;
}

/**
 * 0.9.237: ogni risultato finale diviso per risultato dell'intervallo: [ [ h, a, i, j, p ], ... ].
 * Ogni gol cade nel primo tempo con la stessa probabilita' $f, scelta perche' torni l'Under/Over 1,5 del primo tempo;
 * poi si riallinea all'1X2 e all'Under/Over del primo tempo, senza cambiare le probabilita' dei risultati finali.
 * 0.9.269: il parziale/finale (solo Bwin) si usa solo con $rimonta: negli altri casi allontanava la stima dai prezzi veri di Eurobet.
 */
function bnc_bb_tempi( $ev, $ris, $rimonta = false ) {
	$ht = array( 'odds' => array() ); // le quote del primo tempo con i nomi della partita intera, per riusare gli stessi calcoli
	$pf = array(); // parziale/finale: [ '1/X' => probabilita' ], servono per le rimonte 1/2 e 2/1, che i soli gol a caso rendono troppo rare
	foreach ( (array) $ev['odds'] as $b => $list ) {
		foreach ( (array) $list as $m ) {
			$n = isset( $m['name'] ) ? strtolower( (string) $m['name'] ) : '';
			if ( 'ml ht' === $n || 'totals ht' === $n ) {
				$ht['odds'][ $b ][] = array( 'name' => substr( $n, 0, -3 ) ) + $m;
			} elseif ( 'half time / full time' === $n && 9 === count( (array) $m['odds'] ) ) {
				foreach ( $m['odds'] as $row ) {
					$k        = bnc_match_parziale( (string) $row['label'] );
					$pf[ $k ] = ( isset( $pf[ $k ] ) ? $pf[ $k ] : 0 ) + 1 / max( 1.01, (float) $row['odds'] );
				}
			}
		}
	}
	$fair = bnc_bc_fair( $ht );
	$po   = bnc_bc_fair2( $ht, 'uo', 'over', 'under', 1.5 );
	$f    = 0.45; // senza quote del primo tempo: di solito ci cade poco meno della meta' dei gol
	if ( $po > 0 ) {
		$x = 0.0;
		$y = 1.0;
		for ( $n = 0; $n < 20; $n++ ) {
			$f  = ( $x + $y ) / 2;
			$ov = 0.0;
			foreach ( $ris as $k => $v ) {
				$g   = array_sum( explode( '-', $k ) );
				$ov += $g < 2 ? 0 : $v * ( 1 - pow( 1 - $f, $g ) - $g * $f * pow( 1 - $f, $g - 1 ) );
			}
			if ( $ov < $po ) {
				$x = $f;
			} else {
				$y = $f;
			}
		}
	}
	$righe = array();
	foreach ( $ris as $k => $v ) {
		list( $h, $a ) = array_map( 'intval', explode( '-', $k ) );
		$ba            = bnc_bb_gol_tempo( $a, $f );
		foreach ( bnc_bb_gol_tempo( $h, $f ) as $i => $pi ) {
			foreach ( $ba as $j => $pj ) {
				$righe[] = array( $h, $a, $i, $j, $v * $pi * $pj );
			}
		}
	}
	// ultimo giro sui risultati finali: la stima senza primo tempo resta identica
	$giri = array( array( function ( $r ) { return $r[0] . '-' . $r[1]; }, $ris ) );
	if ( $po > 0 ) {
		array_unshift( $giri, array( function ( $r ) { return $r[2] + $r[3] > 1.5 ? 'o' : 'u'; }, array( 'o' => $po, 'u' => 1 - $po ) ) );
	}
	if ( $fair ) {
		array_unshift( $giri, array( function ( $r ) { return array( '2', 'X', '1' )[ ( $r[2] <=> $r[3] ) + 1 ]; }, $fair ) );
	}
	if ( $rimonta && 9 === count( $pf ) ) {
		$t = array_sum( $pf );
		array_unshift( $giri, array( function ( $r ) { return array( '2', 'X', '1' )[ ( $r[2] <=> $r[3] ) + 1 ] . '/' . array( '2', 'X', '1' )[ ( $r[0] <=> $r[1] ) + 1 ]; }, array_map( function ( $v ) use ( $t ) { return $v / $t; }, $pf ) ) );
	}
	for ( $n = 0; $n < 6; $n++ ) {
		foreach ( $giri as list( $di, $meta ) ) {
			$tot = array();
			foreach ( $righe as $r ) {
				$tot[ $di( $r ) ] = ( isset( $tot[ $di( $r ) ] ) ? $tot[ $di( $r ) ] : 0 ) + $r[4];
			}
			foreach ( $righe as $k => $r ) {
				$righe[ $k ][4] = $tot[ $di( $r ) ] > 0 ? $r[4] * $meta[ $di( $r ) ] / $tot[ $di( $r ) ] : 0;
			}
		}
	}
	return $righe;
}

/**
 * Parte della quota equa che il bookmaker paga: 85%. Con un esito del primo tempo ($tempo) scende da quota equa 7,5 fino al 77% da 12 in su.
 * 0.9.251: tarato su 17 Bet Builder veri di Eurobet (tools/test-betbuilder.php); prima scendeva sempre, e 1 + Over 2,5 + No Goal era troppo basso.
 * 0.9.268: con il primo tempo, da quota equa 40 a 270 scende ancora, fino al 70% (Parma 43,99, Roma 53,11, Modena-Palermo 189,62).
 * Con un risultato esatto non si usa: vedi bnc_bb_esatto(). shortcut: solo 6 esempi con il primo tempo sopra 7,5, uno solo sopra 71, da rivedere con altri casi
 * 0.9.254: non vale per Betsson, che moltiplica le quote singole: vedi stimaBb() in schedina.js
 */
function bnc_bb_margine( $equa, $tempo ) {
	return $tempo ? 0.85 - 0.08 * min( 1, max( 0, ( $equa - 7.5 ) / 4.5 ) ) - 0.07 * min( 1, max( 0, log( $equa / 40 ) / log( 270 / 40 ) ) ) : 0.85;
}

/** 0.9.251 (Andrea): la partita con i risultati esatti del solo bookmaker $book. Se non li da' (Betsson), restano quelli di tutti. 0.9.269: anche le quote del primo tempo. */
function bnc_bb_di( $ev, $book ) {
	foreach ( array( 'correct score' => 10, 'ml ht' => 1, 'totals ht' => 1 ) as $n => $min ) { // 10: stessa soglia di bnc_bb_risultati()
		$di = array();
		foreach ( (array) $ev['odds'] as $b => $list ) {
			foreach ( (array) $list as $i => $m ) {
				if ( isset( $m['name'], $m['odds'] ) && strtolower( (string) $m['name'] ) === $n ) {
					$di[ $b ][ $i ] = count( (array) $m['odds'] );
				}
			}
		}
		if ( isset( $di[ $book ] ) && max( $di[ $book ] ) >= $min ) {
			foreach ( array_diff_key( $di, array( $book => 1 ) ) as $b => $righe ) {
				$ev['odds'][ $b ] = array_diff_key( $ev['odds'][ $b ], $righe );
			}
		}
	}
	return $ev;
}

/**
 * Stima: probabilita' che vincano insieme gli esiti $codes (dai risultati esatti), quota equa 1/p
 * e quota stimata: l'equa meno il margine del bookmaker.
 */
function bnc_bb_stima( $ev, $codes, $rimonta = null ) {
	$ris = bnc_bb_risultati( $ev );
	if ( ! $ris || ! $codes ) {
		return null;
	}
	$tempo = (bool) preg_grep( '/^[TP]/', $codes );
	if ( $tempo ) {
		// 1 nel primo tempo e 2 finale o il contrario, oppure un esito parziale/finale
		$righe = bnc_bb_tempi( $ev, $ris, null !== $rimonta ? $rimonta : preg_grep( '/^P/', $codes ) || ! array_diff( array( 'T1', '2' ), $codes ) || ! array_diff( array( 'T2', '1' ), $codes ) );
	} else {
		$righe = array();
		foreach ( $ris as $k => $v ) {
			list( $h, $a ) = array_map( 'intval', explode( '-', $k ) );
			$righe[]       = array( $h, $a, 0, 0, $v );
		}
	}
	$p = 0.0;
	foreach ( $righe as list( $h, $a, $i, $j, $v ) ) {
		$ok = true;
		foreach ( $codes as $c ) {
			if ( ! bnc_bb_vince( $c, $h, $a, $i, $j ) ) {
				$ok = false;
				break;
			}
		}
		if ( $ok ) {
			$p += $v;
		}
	}
	// 0.9.272: pareggio dopo un vantaggio nel primo tempo: senza il parziale/finale la quota veniva alta, col solo parziale/finale bassa: media geometrica
	// shortcut: 3 prezzi veri di Eurobet (Arezzo-Vicenza, Mantova-Padova), da ricontrollare quando ne arrivano altri
	if ( null === $rimonta && in_array( 'X', $codes, true ) && array_intersect( array( 'T1', 'T2' ), $codes ) ) {
		$p = sqrt( $p * bnc_bb_stima( $ev, $codes, true )['p'] );
	}
	if ( $p < 0.00001 ) { // 0.9.237: era 0,005, ma cosi' un esito raro (quota oltre 184) risultava impossibile
		return array( 'p' => 0, 'q' => 0 );
	}
	$q = bnc_bb_margine( 1 / $p, $tempo ) / $p;
	if ( ! $tempo && 1 / $p > 20 && in_array( 'NG', $codes, true ) ) {
		// 0.9.252: sulle vittorie larghe e rare senza gol subiti (2 + Over 2,5 + No Goal) la tabella dava quote troppo basse: da quota equa 20
		// a 40 si passa alla media geometrica con la Poisson, senza margine. shortcut: 4 prezzi veri di Eurobet, tutti di questo tipo
		$fair = bnc_bc_fair( $ev );
		$po   = bnc_bc_fair2( $ev, 'uo', 'over', 'under' );
		$pp   = 0.0;
		foreach ( $fair && $po > 0 ? bnc_bb_poisson( ...bnc_bb_gol_attesi( $fair, $po ) ) : array() as $k => $v ) {
			list( $h, $a ) = array_map( 'intval', explode( '-', $k ) );
			$pp           += array_filter( $codes, function ( $c ) use ( $h, $a ) { return ! bnc_bb_vince( $c, $h, $a ); } ) ? 0 : $v;
		}
		if ( $pp > 0 ) {
			$w = min( 1, ( 1 / $p - 20 ) / 20 );
			$q = max( $q, ( 1 - $w ) * $q + $w / sqrt( $p * $pp ) );
		}
	}
	if ( preg_match( '/(?:^|,)R(\d)(\d)(?:,|$)/', implode( ',', $codes ), $m ) ) { // 0.9.242
		$pz = bnc_bb_prezzo_esatto( $ev, $m[1], $m[2] );
		$qe = $pz ? bnc_bb_esatto( $pz, (int) $m[1], (int) $m[2], $codes ) : 0;
		$q  = $qe ? $qe : $q;
	}
	return array(
		'p' => round( $p, 6 ),
		'q' => round( max( 1.01, $q ), 2 ),
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/schedina/combo', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'ev' => array( 'type' => 'integer', 'required' => true ),
			's'  => array( 'type' => 'string', 'required' => true ), // "2.O.NG"
			'b'  => array( 'type' => 'string', 'default' => '' ), // bookmaker, come in data-b
		),
		'callback'            => function ( $req ) {
			$codes = array_values( array_unique( array_filter( array_slice( explode( '.', (string) $req['s'] ), 0, 10 ), function ( $c ) {
				return null !== bnc_bb_vince( $c, 0, 0 );
			} ) ) );
			$ev  = bnc_odds_event( (int) $req['ev'] );
			foreach ( $ev && $req['b'] ? bnc_odds_shown_books() : array() as $book => $op ) {
				if ( bnc_odds_book_label( $op['name'] ) === $req['b'] ) {
					$ev = bnc_bb_di( $ev, $book );
				}
			}
			$res = $ev ? bnc_bb_stima( $ev, $codes ) : null;
			ini_set( 'serialize_precision', '-1' ); // phpcs:ignore WordPress.PHP.IniSet -- il server ha 17: 1.29 usciva come 1.2900000000000000355...
			$out = rest_ensure_response( $res ? $res : array( 'p' => null ) );
			$out->header( 'Cache-Control', 'public, max-age=300' );
			return $out;
		},
	) );
} );

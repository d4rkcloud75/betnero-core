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

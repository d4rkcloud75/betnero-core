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

/** Probabilita' senza margine di Under e Over 2,5 (media dei bookmaker che le hanno entrambe). */
function bnc_bc_fair_uo( $ev ) {
	$su = 0.0;
	$so = 0.0;
	$n  = 0;
	foreach ( (array) $ev['odds'] as $list ) {
		$u = bnc_odds_price( $list, 'uo', 'under' );
		$o = bnc_odds_price( $list, 'uo', 'over' );
		if ( $u > 1 && $o > 1 ) {
			$su += $u;
			$so += $o;
			$n++;
		}
	}
	if ( ! $n ) {
		return 0.0;
	}
	$iu = $n / $su;
	$io = $n / $so;
	return $iu / ( $iu + $io );
}

/** Controllo di una partita: $es = 1, X, 2, oppure 1X, X2, U (alternative gia' scelte nel Bet-Check, senza nuova alternativa). */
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
	$fair = bnc_bc_fair( $ev );
	if ( ! $fair ) {
		return $out;
	}
	if ( ! in_array( $es, array( '1', 'X', '2' ), true ) ) {
		$out['p'] = round( 'U' === $es ? bnc_bc_fair_uo( $ev ) : $fair[ $es[0] ] + $fair[ $es[1] ], 4 );
		return $out;
	}
	$out['p'] = round( $fair[ $es ], 4 );

	// alternativa piu' prudente
	if ( '1' === $es || '2' === $es ) {
		$mk  = 'dc';
		$ok  = '1' === $es ? '1X' : 'X2';
		$c   = $ok;
		$alp = $fair[ $es ] + $fair['X'];
		$lab = 'Doppia chance ' . $ok;
	} else {
		$mk  = 'uo';
		$ok  = 'under';
		$c   = 'U';
		$alp = bnc_bc_fair_uo( $ev );
		$lab = 'Under 2,5';
	}
	$all = array();
	foreach ( bnc_odds_shown_books() as $name => $op ) {
		$q = bnc_odds_price( isset( $ev['odds'][ $name ] ) ? $ev['odds'][ $name ] : array(), $mk, $ok );
		if ( $q > 1 ) {
			$all[ bnc_odds_book_label( $op['name'] ) ] = round( $q, 2 );
		}
	}
	if ( $all && $alp > $fair[ $es ] ) {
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
				if ( 2 === count( $p ) && ctype_digit( $p[0] ) && in_array( $p[1], array( '1', 'X', '2', '1X', 'X2', 'U' ), true ) ) {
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

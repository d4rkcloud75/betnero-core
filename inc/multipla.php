<?php
/**
 * Multipla equilibrata (0.9.278, Andrea): dalla schedina vuota si crea una multipla di 2, 3 o 4 partite.
 * Un esito per partita (1X2, doppia chance, Over 1,5, Under 3,5), scelto dalle quote salvate. Il profilo usa le
 * soglie del Bet-Check sulla multipla intera (profilo() in schedina.js) e le stesse probabilita' stimate.
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Campionati tra cui scegliere: slug del fornitore => [ slug nostro, nome ]. */
function bnc_me_leghe() {
	$nomi = array(
		'italy-serie-a'                              => 'Serie A',
		'italy-serie-b'                              => 'Serie B',
		'international-clubs-uefa-champions-league'  => 'Champions League',
		'england-premier-league'                     => 'Premier League',
		'spain-laliga'                               => 'Liga',
		'germany-bundesliga'                         => 'Bundesliga',
		'france-ligue-1'                             => 'Ligue 1',
		'international-clubs-uefa-europa-league'     => 'Europa League',
		'international-clubs-uefa-conference-league' => 'Conference League',
		'italy-coppa-italia'                         => 'Coppa Italia',
	);
	$slug = bnc_ev_league_slugs();
	$out  = array();
	foreach ( array_intersect_key( $nomi, array_flip( bnc_storico_leagues() ) ) as $k => $nome ) {
		$out[ $k ] = array( $slug[ $k ], $nome );
	}
	return $out;
}

/** Fascia di quota di un esito e probabilita' della multipla intera. Con 4 eventi "Prudente" servono quote piu' basse. */
function bnc_me_profilo( $p, $n ) {
	return 'prudente' === $p
		? array( 'q' => array( $n > 3 ? 1.15 : 1.25, 1.55 ), 'p' => array( 0.3, 1 ) )
		: array( 'q' => array( 1.55, 2.05 ), 'p' => array( 0.08, 0.3 ) );
}

/**
 * Esiti possibili di una partita, con probabilita' stimata (la stessa del Bet-Check) e quote di tutti i bookmaker.
 * Fuori quelli con meno di 3 bookmaker e quelli dove anche la quota migliore ha un margine oltre l'8% (su Over e Under e' di solito 6,5%).
 */
function bnc_me_esiti( $ev, $books ) {
	$fair = bnc_bc_fair( $ev );
	$out  = array();
	if ( ! $fair ) {
		return $out;
	}
	$tutti = array(
		array( '1', '1x2', '1', $fair['1'], 2.5 ),
		array( 'X', '1x2', 'X', $fair['X'], 2.5 ),
		array( '2', '1x2', '2', $fair['2'], 2.5 ),
		array( '1X', 'dc', '1X', $fair['1'] + $fair['X'], 2.5 ),
		array( 'X2', 'dc', 'X2', $fair['X'] + $fair['2'], 2.5 ),
		array( '12', 'dc', '12', $fair['1'] + $fair['2'], 2.5 ),
		array( 'Over 1,5', 'uo', 'over', bnc_bc_fair2( $ev, 'uo', 'over', 'under', 1.5 ), 1.5 ),
		array( 'Under 3,5', 'uo', 'under', bnc_bc_fair2( $ev, 'uo', 'under', 'over', 3.5 ), 3.5 ),
	);
	foreach ( $tutti as $t ) {
		$a = array();
		foreach ( $books as $name => $op ) {
			$q = isset( $ev['odds'][ $name ] ) ? round( bnc_odds_price( $ev['odds'][ $name ], $t[1], $t[2], $t[4] ), 2 ) : 0;
			if ( $q > 1 ) {
				$a[ bnc_odds_book_label( $op['name'] ) ] = $q;
			}
		}
		if ( count( $a ) >= 3 && $t[3] > 0 && max( $a ) * $t[3] >= 0.92 ) {
			arsort( $a );
			$out[] = array( 'es' => $t[0], 'q' => reset( $a ), 'b' => key( $a ), 'p' => round( $t[3], 4 ), 'a' => $a );
		}
	}
	return $out;
}

/** Partite dei prossimi 7 giorni con i loro esiti, in cache 5 minuti: il pulsante si puo' premere molte volte. */
function bnc_me_partite() {
	global $wpdb;
	$out = get_transient( 'bnc_me_partite' );
	if ( is_array( $out ) ) {
		return $out;
	}
	$out   = array();
	$leghe = array_keys( bnc_me_leghe() );
	$books = bnc_odds_shown_books();
	if ( $leghe && $books ) {
		$in = implode( ',', array_fill( 0, count( $leghe ), '%s' ) );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, sport, league_slug, league_name, home, away, start, odds FROM ' . bnc_odds_table() . " WHERE sport = 'football' AND status = 'pending' AND league_slug IN ({$in}) AND start > %s AND start < %s ORDER BY start ASC LIMIT 200", array_merge( $leghe, array( gmdate( 'Y-m-d H:i:s' ), gmdate( 'Y-m-d H:i:s', time() + 7 * DAY_IN_SECONDS ) ) ) ), ARRAY_A ) as $ev ) { // phpcs:ignore WordPress.DB
			$ev['odds'] = (array) json_decode( (string) $ev['odds'], true );
			$es         = bnc_me_esiti( $ev, $books );
			if ( $es ) {
				$out[] = array(
					'ev' => (int) $ev['id'],
					'lg' => $ev['league_slug'],
					'm'  => bnc_odds_team( $ev['home'] ) . ' – ' . bnc_odds_team( $ev['away'] ),
					'u'  => bnc_ev_url( $ev ),
					't'  => strtotime( $ev['start'] . ' UTC' ),
					'es' => $es,
				);
			}
		}
	}
	set_transient( 'bnc_me_partite', $out, 5 * MINUTE_IN_SECONDS );
	return $out;
}

/**
 * Prova combinazioni a caso di $n partite, di cui $k dal gruppo $dentro e le altre da $fuori: tra le prime 4 buone tiene
 * quella con le quote piu' vicine (o superiori) a quelle senza margine. Serve almeno un bookmaker con tutte le quote.
 */
function bnc_me_prova( $dentro, $fuori, $k, $n, $pr ) {
	$best = null;
	if ( count( $dentro ) < $k || count( $fuori ) < $n - $k ) {
		return null;
	}
	for ( $i = 0, $ok = 0; $i < 400 && $ok < 4; $i++ ) {
		shuffle( $dentro );
		shuffle( $fuori );
		$sel = array();
		$p   = 1;
		$val = 1;
		$bk  = null;
		foreach ( array_merge( array_slice( $dentro, 0, $k ), array_slice( $fuori, 0, $n - $k ) ) as $m ) {
			$e     = $m['es'][ array_rand( $m['es'] ) ];
			$p    *= $e['p'];
			$val  *= $e['p'] * $e['q'];
			$bk    = null === $bk ? $e['a'] : array_intersect_key( $bk, $e['a'] );
			$sel[] = array_merge( $m, $e );
		}
		if ( $p < $pr['p'][0] || ( $p >= $pr['p'][1] && $pr['p'][1] < 1 ) || ! $bk ) {
			continue;
		}
		$ok++;
		if ( ! $best || $val > $best['val'] ) {
			$best = array( 'val' => $val, 'e' => $sel );
		}
	}
	return $best ? $best['e'] : null;
}

/** La combinazione: [ e => esiti, f => completata con altri campionati ] o null. $lega = '' per tutti, $x = partite da non ripetere. */
function bnc_me_scegli( $partite, $n, $profilo, $lega, $x = array(), $ora = 0 ) {
	$ora    = $ora ? $ora : time();
	$pr     = bnc_me_profilo( $profilo, $n );
	$dentro = array();
	$fuori  = array();
	foreach ( $partite as $m ) {
		$m['es'] = array_values( array_filter( $m['es'], function ( $e ) use ( $pr ) {
			return $e['q'] >= $pr['q'][0] && $e['q'] <= $pr['q'][1];
		} ) );
		if ( ! $m['es'] || $m['t'] < $ora + 30 * MINUTE_IN_SECONDS ) {
			continue;
		}
		if ( '' === $lega ? $m['t'] < $ora + 3 * DAY_IN_SECONDS : $m['lg'] === $lega ) {
			$dentro[] = $m;
		} elseif ( '' !== $lega ) {
			$fuori[] = $m;
		}
	}
	$nuove = function ( $l ) use ( $x ) {
		return array_values( array_filter( $l, function ( $m ) use ( $x ) {
			return ! in_array( $m['ev'], $x, true );
		} ) );
	};
	$e = bnc_me_prova( $nuove( $dentro ), array(), $n, $n, $pr );
	$e = $e ? $e : bnc_me_prova( $dentro, array(), $n, $n, $pr );
	for ( $k = $n - 1; ! $e && '' !== $lega && $k >= 0; $k-- ) { // regola di Andrea: si completa con gli altri campionati
		$e = bnc_me_prova( $dentro, $nuove( $fuori ), $k, $n, $pr );
		$e = $e ? $e : bnc_me_prova( $dentro, $fuori, $k, $n, $pr );
	}
	if ( ! $e ) {
		return null;
	}
	usort( $e, function ( $a, $b ) {
		return $a['t'] - $b['t'];
	} );
	return array(
		'e' => $e,
		'f' => '' !== $lega && count( array_unique( array_merge( array( $lega ), array_column( $e, 'lg' ) ) ) ) > 1 ? 1 : 0,
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/schedina/multipla', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'n' => array( 'type' => 'integer', 'default' => 3, 'enum' => array( 2, 3, 4 ) ),
			'p' => array( 'type' => 'string', 'default' => 'equilibrata', 'enum' => array( 'prudente', 'equilibrata' ) ),
			'l' => array( 'type' => 'string', 'default' => '' ), // slug nostro del campionato, vuoto = tutti
			'x' => array( 'type' => 'string', 'default' => '' ),
		),
		'callback'            => function ( $req ) {
			$lega = '';
			foreach ( bnc_me_leghe() as $k => $l ) {
				if ( $l[0] === (string) $req['l'] ) {
					$lega = $k;
				}
			}
			if ( '' !== (string) $req['l'] && '' === $lega ) {
				return new WP_Error( 'bnc_me_lega', 'Campionato sconosciuto', array( 'status' => 400 ) );
			}
			$r = bnc_me_scegli( bnc_me_partite(), (int) $req['n'], (string) $req['p'], $lega, array_map( 'intval', array_slice( explode( ',', (string) $req['x'] ), 0, 4 ) ) );
			$res = rest_ensure_response( $r ? $r : array( 'e' => array(), 'f' => 0 ) );
			$res->header( 'Cache-Control', 'no-store' );
			return $res;
		},
	) );
} );

/** Pulsante "Schedina" accanto alla ricerca: il posto lo da' il tema (dalla 0.12.0). Un tocco prima che Velox carichi schedina.js resta segnato in data-tap. */
add_filter( 'betnero_azioni', function ( $html ) {
	return $html . '<button type="button" class="bns-apri" onclick="this.dataset.tap=1" aria-label="Apri la schedina: 0 esiti"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M3 7h18v3.5a1.8 1.8 0 0 0 0 3.5V17H3v-3a1.8 1.8 0 0 0 0-3.5z"/><path d="M14 7v2M14 11.5V13M14 15.5V17"/></svg><span>Schedina</span><i>0</i></button>';
} );

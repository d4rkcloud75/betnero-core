<?php
/**
 * Operatori > Pronostici: scelta della partita con i filtri (0.9.212, bozza approvata da Carmelo).
 * Sport, campionato, ricerca squadra, quando (oggi, domani, 7 giorni, weekend, data) e stato
 * (da giocare, in corso, finite negli ultimi 7 giorni, senza pronostico). Al posto del menu a
 * tendina un elenco per giorno, con il pronostico gia' scritto in "Modifica".
 *
 * @package betnero-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Condizione SQL dello sport ('' e 'soccer' valgono come calcio). */
function bnc_prf_sport_sql( $sp ) {
	global $wpdb;
	return 'football' === $sp ? "sport IN ('', 'football', 'soccer')" : $wpdb->prepare( 'sport = %s', $sp );
}

/** Intervallo [da, a] in UTC per il filtro "quando", nel fuso del sito. */
function bnc_prf_range( $quando, $data ) {
	$tz  = wp_timezone();
	$oggi = new DateTimeImmutable( 'today', $tz );
	$fmt = function ( $d ) {
		return $d->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	};
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $data ) ) {
		$d = new DateTimeImmutable( $data, $tz );
		return array( $fmt( $d ), $fmt( $d->modify( '+1 day' ) ) );
	}
	switch ( $quando ) {
		case 'oggi':
			return array( $fmt( $oggi ), $fmt( $oggi->modify( '+1 day' ) ) );
		case 'domani':
			return array( $fmt( $oggi->modify( '+1 day' ) ), $fmt( $oggi->modify( '+2 days' ) ) );
		case 'weekend':
			$sab = 6 === (int) $oggi->format( 'N' ) ? $oggi : ( 7 === (int) $oggi->format( 'N' ) ? $oggi->modify( '-1 day' ) : $oggi->modify( 'next saturday' ) );
			return array( $fmt( $sab ), $fmt( $sab->modify( '+2 days' ) ) );
		case '7':
			return array( $fmt( $oggi->modify( '-7 days' ) ), $fmt( $oggi->modify( '+8 days' ) ) );
		default:
			return array( '', '' );
	}
}

/**
 * Partite per il filtro. $f: sport, lega, q, quando, data, stati (array: giocare, corso, finite), senza (bool).
 * Ritorna righe gia' pronte per l'elenco e i campionati dello sport.
 */
function bnc_prf_partite( $f ) {
	global $wpdb;
	$t     = bnc_odds_table();
	$now   = time();
	$sp    = sanitize_key( isset( $f['sport'] ) ? $f['sport'] : 'football' );
	$where = array( bnc_prf_sport_sql( $sp ), bnc_odds_visible_sql() );
	$stati = array();
	$st    = isset( $f['stati'] ) ? (array) $f['stati'] : array( 'giocare', 'corso' );
	if ( in_array( 'giocare', $st, true ) ) {
		$stati[] = $wpdb->prepare( "( status = 'pending' AND start > %s )", gmdate( 'Y-m-d H:i:s', $now ) );
	}
	if ( in_array( 'corso', $st, true ) ) {
		$stati[] = $wpdb->prepare( "( status IN ('pending','live') AND start <= %s AND start > %s )", gmdate( 'Y-m-d H:i:s', $now ), gmdate( 'Y-m-d H:i:s', $now - 3 * HOUR_IN_SECONDS ) );
	}
	if ( in_array( 'finite', $st, true ) ) {
		$stati[] = $wpdb->prepare( "( status = 'settled' AND start > %s )", gmdate( 'Y-m-d H:i:s', $now - 7 * DAY_IN_SECONDS ) );
	}
	$where[] = $stati ? '( ' . implode( ' OR ', $stati ) . ' )' : '1=0';
	$base    = $where; // per l'elenco dei campionati: senza campionato, ricerca e data
	if ( ! empty( $f['lega'] ) ) {
		$where[] = $wpdb->prepare( 'league_slug = %s', (string) $f['lega'] );
	}
	$q = trim( (string) ( isset( $f['q'] ) ? $f['q'] : '' ) );
	if ( '' !== $q ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		$where[] = $wpdb->prepare( '( home LIKE %s OR away LIKE %s OR league_name LIKE %s )', $like, $like, $like );
	}
	list( $da, $a ) = bnc_prf_range( isset( $f['quando'] ) ? $f['quando'] : '7', isset( $f['data'] ) ? $f['data'] : '' );
	if ( '' !== $da ) {
		$where[] = $wpdb->prepare( 'start >= %s AND start < %s', $da, $a );
	}
	// phpcs:disable WordPress.DB
	$rows = (array) $wpdb->get_results( "SELECT id, sport, league_slug, league_name, home, away, start, status, score FROM {$t} WHERE " . implode( ' AND ', $where ) . ' ORDER BY start ASC, league_name ASC LIMIT 400', ARRAY_A );
	$legs = (array) $wpdb->get_results( "SELECT league_slug, league_name, COUNT(*) n FROM {$t} WHERE " . implode( ' AND ', $base ) . ' GROUP BY league_slug, league_name', ARRAY_A );
	// phpcs:enable WordPress.DB

	// Pronostici gia' scritti (anche in bozza) per queste partite
	$post = array();
	if ( $rows ) {
		$ids = array_map( 'strval', array_column( $rows, 'id' ) );
		foreach ( get_posts( array(
			'post_type'   => 'post',
			'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => array( array( 'key' => '_bn_quote_evento', 'value' => $ids, 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		) ) as $pid ) {
			$post[ (int) get_post_meta( $pid, '_bn_quote_evento', true ) ] = $pid;
		}
	}
	$senza = ! empty( $f['senza'] );
	$out   = array();
	foreach ( $rows as $r ) {
		$pid = isset( $post[ (int) $r['id'] ] ) ? $post[ (int) $r['id'] ] : 0;
		if ( $senza && $pid ) {
			continue;
		}
		$ts    = strtotime( $r['start'] . ' UTC' );
		$out[] = array(
			'id'      => (int) $r['id'],
			'giorno'  => ucfirst( wp_date( 'l j F', $ts ) ),
			'ora'     => wp_date( 'H:i', $ts ),
			'quando'  => wp_date( 'D d/m H:i', $ts ),
			'partita' => bnc_odds_team( $r['home'] ) . ' – ' . bnc_odds_team( $r['away'] ),
			'lega'    => function_exists( 'bnc_lg_name' ) ? bnc_lg_name( $r['league_name'], $r['league_slug'] ) : bnc_odds_league_label( $r['league_name'] ),
			'finita'  => 'settled' === $r['status'] ? trim( 'finita ' . $r['score'] ) : '',
			'post'    => $pid ? ( array( 'publish' => 'Pronostico pubblicato', 'future' => 'Pronostico programmato' )[ get_post_status( $pid ) ] ?? 'Pronostico in bozza' ) : '',
			'edit'    => $pid ? bnc_pronostici_url( $pid ) : '',
		);
	}
	$princ = array_flip( bnc_odds_principal_slugs() );
	usort( $legs, function ( $x, $y ) use ( $princ ) {
		return array( isset( $princ[ $x['league_slug'] ] ) ? $princ[ $x['league_slug'] ] : 999, $x['league_name'] ) <=> array( isset( $princ[ $y['league_slug'] ] ) ? $princ[ $y['league_slug'] ] : 999, $y['league_name'] );
	} );
	$camp = array();
	foreach ( $legs as $l ) {
		$camp[] = array(
			'slug' => $l['league_slug'],
			'nome' => ( function_exists( 'bnc_lg_name' ) ? bnc_lg_name( $l['league_name'], $l['league_slug'] ) : bnc_odds_league_label( $l['league_name'] ) ) . ' (' . (int) $l['n'] . ')',
			'pr'   => isset( $princ[ $l['league_slug'] ] ),
		);
	}
	return array( 'righe' => $out, 'campionati' => $camp, 'troppe' => count( $rows ) >= 400 );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'betnero/v1', '/pronostici/partite', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function ( $req ) {
			return bnc_prf_partite( array(
				'sport'  => (string) $req['sport'],
				'lega'   => sanitize_text_field( (string) $req['lega'] ),
				'q'      => sanitize_text_field( (string) $req['q'] ),
				'quando' => sanitize_key( (string) $req['quando'] ),
				'data'   => sanitize_text_field( (string) $req['data'] ),
				'stati'  => array_filter( explode( ',', sanitize_text_field( (string) $req['stati'] ) ) ),
				'senza'  => (bool) $req['senza'],
			) );
		},
	) );
} );

/** Campo "Partita" del modulo: filtri, elenco e partita scelta (input nascosto bnc_pr_evento). */
function bnc_prf_html( $ev_id ) {
	$ev   = $ev_id ? bnc_odds_event( $ev_id ) : null;
	$scel = $ev ? '<strong>' . esc_html( bnc_odds_team( $ev['home'] ) . ' – ' . bnc_odds_team( $ev['away'] ) ) . '</strong> <span>' . esc_html( bnc_odds_league_label( $ev['league_name'] ) . ' · ' . wp_date( 'D d/m H:i', strtotime( $ev['start'] . ' UTC' ) ) ) . '</span>' : '';
	$sp   = array( 'football' => 'Calcio', 'tennis' => 'Tennis', 'basketball' => 'Basket', 'volleyball' => 'Pallavolo' );
	$h    = '<style>
#bnc-prf{max-width:960px}#bnc-prf .f3{display:grid;grid-template-columns:150px 1fr 1fr;gap:10px}#bnc-prf label.c{display:flex;flex-direction:column;gap:4px;color:#50575e}#bnc-prf label.c select,#bnc-prf label.c input{width:100%;max-width:none}
#bnc-prf .f2{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:10px 0}#bnc-prf .ch{border-radius:999px;padding:3px 11px;border:1px solid #8c8f94;background:#fff;cursor:pointer;font-size:13px}#bnc-prf .ch.on{background:#2271b1;border-color:#2271b1;color:#fff;font-weight:600}
#bnc-prf .sp{flex:1}#bnc-prf .f2 label{display:flex;align-items:center;gap:4px}
#bnc-prf .ls{border:1px solid #dcdcde;border-radius:4px;max-height:380px;overflow:auto;background:#fff}#bnc-prf .hd{display:flex;justify-content:space-between;padding:7px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;position:sticky;top:0}
#bnc-prf .gd{padding:6px 12px;background:#fafafa;border-bottom:1px solid #f0f0f1;font-weight:600;font-size:12px;color:#50575e;text-transform:uppercase;letter-spacing:.03em}
#bnc-prf .rw{display:flex;align-items:center;gap:10px;padding:8px 12px;border-bottom:1px solid #f0f0f1}#bnc-prf .rw.on{background:#f0f6fc;box-shadow:inset 3px 0 0 #2271b1}#bnc-prf .rw .o{width:44px;color:#50575e}#bnc-prf .rw .p{flex:1;font-weight:600}#bnc-prf .rw .l{width:200px;color:#50575e}#bnc-prf .rw .b{width:160px;font-size:11px;color:#8c8f94}#bnc-prf .rw .b.ok{color:#00a32a}#bnc-prf .rw .a{width:80px;text-align:right}
#bnc-prf .sc{display:flex;align-items:center;gap:12px;margin-top:10px;padding:10px 12px;border:1px solid #72aee6;background:#f0f6fc;border-radius:4px}#bnc-prf .sc span{color:#50575e}#bnc-prf .sc[hidden]{display:none}
@media (max-width:782px){#bnc-prf .f3{grid-template-columns:1fr}#bnc-prf .rw{flex-wrap:wrap}#bnc-prf .rw .l,#bnc-prf .rw .b{width:auto}}
</style>';
	$h   .= '<div id="bnc-prf"><input type="hidden" name="bnc_pr_evento" id="bnc-pr-evento" value="' . (int) $ev_id . '">';
	$h   .= '<div class="f3"><label class="c">Sport<select data-f="sport">';
	foreach ( $sp as $k => $v ) {
		$h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</option>';
	}
	$h .= '</select></label><label class="c">Campionato<select data-f="lega"><option value="">Tutti (principali in cima)</option></select></label>';
	$h .= '<label class="c">Cerca squadra<input type="search" data-f="q" placeholder="Es. Inter"></label></div>';
	$h .= '<div class="f2"><span style="color:#50575e">Quando</span>';
	foreach ( array( 'oggi' => 'Oggi', 'domani' => 'Domani', '7' => 'Prossimi 7 giorni', 'weekend' => 'Weekend', 'tutte' => 'Tutte' ) as $k => $v ) {
		$h .= '<button type="button" class="ch" data-q="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</button>';
	}
	$h .= '<input type="date" data-f="data" aria-label="Data precisa"><span class="sp"></span><span style="color:#50575e">Stato</span>';
	foreach ( array( 'giocare' => 'Da giocare', 'corso' => 'In corso', 'finite' => 'Finite (ultimi 7 giorni)' ) as $k => $v ) {
		$h .= '<label><input type="checkbox" data-s="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</label>';
	}
	$h .= '<label><input type="checkbox" data-f="senza">Senza pronostico</label></div>';
	$h .= '<div class="ls" aria-live="polite"><div class="hd"><span>Caricamento…</span><span>ordinate per data</span></div></div>';
	$h .= '<div class="sc"' . ( $ev ? '' : ' hidden' ) . '><span>Scelta:</span><span class="t">' . $scel . '</span><span class="sp" style="flex:1"></span></div></div>';
	return $h;
}

/** Script del campo: filtri salvati nel browser, richiesta all'endpoint, elenco. */
function bnc_prf_script() {
	$cfg = array(
		'url'   => rest_url( 'betnero/v1/pronostici/partite' ),
		'nonce' => wp_create_nonce( 'wp_rest' ),
	);
	?>
	<script>
	( function () {
		var C = <?php echo wp_json_encode( $cfg ); ?>, box = document.getElementById( 'bnc-prf' ), K = 'bnc_prf';
		if ( ! box ) { return; }
		var inp = document.getElementById( 'bnc-pr-evento' ), ls = box.querySelector( '.ls' ), sc = box.querySelector( '.sc' ), st, t, req = 0;
		try { st = JSON.parse( localStorage.getItem( K ) || '' ); } catch ( e ) {}
		st = st || { sport: 'football', lega: '', q: '', quando: '7', data: '', stati: [ 'giocare', 'corso' ], senza: false };
		function e( s ) { var d = document.createElement( 'div' ); d.textContent = s == null ? '' : String( s ); return d.innerHTML; }
		function show() {
			box.querySelector( '[data-f=sport]' ).value = st.sport;
			box.querySelector( '[data-f=q]' ).value = st.q;
			box.querySelector( '[data-f=data]' ).value = st.data;
			box.querySelector( '[data-f=senza]' ).checked = !! st.senza;
			box.querySelectorAll( '.ch' ).forEach( function ( b ) { b.classList.toggle( 'on', ! st.data && b.dataset.q === st.quando ); } );
			box.querySelectorAll( '[data-s]' ).forEach( function ( c ) { c.checked = st.stati.indexOf( c.dataset.s ) > -1; } );
		}
		function load() {
			try { localStorage.setItem( K, JSON.stringify( st ) ); } catch ( err ) {}
			var n = ++req, p = new URLSearchParams( { sport: st.sport, lega: st.lega, q: st.q, quando: st.quando, data: st.data, stati: st.stati.join( ',' ), senza: st.senza ? 1 : '' } );
			ls.querySelector( '.hd span' ).textContent = 'Caricamento…';
			fetch( C.url + ( C.url.indexOf( '?' ) > -1 ? '&' : '?' ) + p, { headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( d ) { if ( n === req ) { draw( d ); } } )
				.catch( function () { ls.querySelector( '.hd span' ).textContent = 'Errore nel caricamento: ricarica la pagina.'; } );
		}
		function draw( d ) {
			var sel = box.querySelector( '[data-f=lega]' ), o = '<option value="">Tutti (principali in cima)</option>', pr = null;
			( d.campionati || [] ).forEach( function ( c ) {
				if ( pr !== c.pr ) { o += ( null !== pr ? '</optgroup>' : '' ) + '<optgroup label="' + ( c.pr ? 'Principali' : 'Altri' ) + '">'; pr = c.pr; }
				o += '<option value="' + e( c.slug ) + '">' + e( c.nome ) + '</option>';
			} );
			sel.innerHTML = o + ( null !== pr ? '</optgroup>' : '' );
			sel.value = st.lega;
			if ( sel.value !== st.lega ) { st.lega = ''; }
			var r = d.righe || [], h = '<div class="hd"><span>' + ( r.length ? r.length + ( 1 === r.length ? ' partita' : ' partite' ) + ( d.troppe ? ' (le prime: restringi i filtri)' : '' ) : 'Nessuna partita con questi filtri' ) + '</span><span>ordinate per data</span></div>', g = '';
			r.forEach( function ( x ) {
				if ( g !== x.giorno ) { g = x.giorno; h += '<div class="gd">' + e( g ) + '</div>'; }
				var on = String( x.id ) === inp.value;
				h += '<div class="rw' + ( on ? ' on' : '' ) + '"><span class="o">' + e( x.ora ) + '</span><span class="p">' + e( x.partita ) + ( x.finita ? ' <small style="font-weight:400;color:#8c8f94">(' + e( x.finita ) + ')</small>' : '' ) + '</span><span class="l">' + e( x.lega ) + '</span><span class="b' + ( x.post ? ' ok' : '' ) + '">' + ( x.post ? '● ' + e( x.post ) : 'Nessun pronostico' ) + '</span><span class="a">'
					+ ( x.edit && ! on ? '<a href="' + e( x.edit ) + '">Modifica</a>' : on ? '<strong>✓ Scelta</strong>' : '<a href="#" data-id="' + x.id + '" data-t="' + e( x.partita ) + '" data-l="' + e( x.lega + ' · ' + x.quando ) + '">Scegli</a>' ) + '</span></div>';
			} );
			ls.innerHTML = h;
		}
		box.addEventListener( 'change', function ( ev ) {
			var f = ev.target.dataset.f, s = ev.target.dataset.s;
			if ( s ) {
				st.stati = Array.prototype.filter.call( box.querySelectorAll( '[data-s]' ), function ( c ) { return c.checked; } ).map( function ( c ) { return c.dataset.s; } );
			} else if ( 'senza' === f ) {
				st.senza = ev.target.checked;
			} else if ( f && 'q' !== f ) {
				st[ f ] = ev.target.value;
				if ( 'sport' === f ) { st.lega = ''; }
			} else {
				return;
			}
			show();
			load();
		} );
		box.addEventListener( 'input', function ( ev ) {
			if ( 'q' === ev.target.dataset.f ) {
				st.q = ev.target.value;
				clearTimeout( t );
				t = setTimeout( load, 300 );
			}
		} );
		box.addEventListener( 'keydown', function ( ev ) { if ( 'Enter' === ev.key && ev.target.matches( 'input' ) ) { ev.preventDefault(); } } ); // l'Invio non manda il modulo
		box.addEventListener( 'click', function ( ev ) {
			var b = ev.target.closest( '.ch' ), a = ev.target.closest( 'a[data-id]' );
			if ( b ) {
				st.quando = b.dataset.q;
				st.data = '';
				show();
				load();
			} else if ( a ) {
				ev.preventDefault();
				inp.value = a.dataset.id;
				sc.hidden = false;
				sc.querySelector( '.t' ).innerHTML = '<strong>' + e( a.dataset.t ) + '</strong> <span>' + e( a.dataset.l ) + '</span>';
				ls.querySelectorAll( '.rw.on' ).forEach( function ( r ) { r.classList.remove( 'on' ); } );
				load();
			}
		} );
		box.closest( 'form' ).addEventListener( 'submit', function ( ev ) {
			if ( ! inp.value || '0' === inp.value ) {
				ev.preventDefault();
				alert( 'Scegli la partita dall\'elenco.' );
				box.scrollIntoView( { behavior: 'smooth' } );
			}
		} );
		show();
		load();
	} )();
	</script>
	<?php
}

/* Betnero Core 0.9.125: schedina salvata nel browser (localStorage), uguale su tutte le pagine. */
( function () {
	var sugBusy = '', sugNo = '', KEY = 'bn_schedina', MAX = 30, list = load(), pill, drawer, KC = 'bn_conti', conti = loadConti(), contiOpen = false, combo = {}, bc = null, bcSig = '', bcBusy = false, bcScroll = false, cop = { s: '', w: '', q: '', o: '' }, copOpen = false, sel = '', allBk = false, bcOpen = false;

	/* 0.9.231: il bookmaker non escluso che paga piu' della quota in schedina (null se e' gia' la piu' alta) */
	function piuAlta( x, q ) {
		return x.bo ? null : Object.keys( x.a || {} ).reduce( function ( m, k ) {
			return conti.indexOf( k ) < 0 && ( window.bnsBooks || {} )[ k ] && x.a[ k ] > ( m ? m.q : q ) + 0.001 ? { b: k, q: x.a[ k ] } : m;
		}, null );
	}

	/* 0.9.173: "Ho gia' un conto su": bookmaker scelti dall'utente, salvati nel browser */
	function loadConti() {
		try {
			var c = JSON.parse( localStorage.getItem( 'bn_conti' ) || '[]' );
			return Array.isArray( c ) ? c : [];
		} catch ( e ) {
			return [];
		}
	}
	// 0.9.229: solo gli esclusi ancora presenti sul sito; nel browser possono restarne di tolti.
	function esclusi() {
		return Object.keys( window.bnsBooks || {} ).filter( function ( k ) { return conti.indexOf( k ) > -1; } );
	}
	// 0.9.188 (Andrea): i bookmaker dove l'utente ha gia' un conto si mettono da parte e si mostra la quota migliore
	// tra gli altri operatori ADM, per fargli scoprire dove aprire un nuovo conto. Se nessun altro ha l'esito
	// (o li ha segnati tutti), la migliore tra i suoi conti.
	function eff( x ) {
		if ( ! x.a || conti.indexOf( x.b ) < 0 ) { // 0.9.231 (Andrea): resta la quota cliccata, finche' il suo bookmaker non e' escluso
			return { q: x.q, b: x.b, g: x.g, gb: x.gb, l: x.l, fuori: false };
		}
		var best = null, mio = null;
		Object.keys( x.a ).forEach( function ( k ) {
			var q = x.a[ k ], c = conti.indexOf( k ) > -1;
			if ( q > 1 && ! c && ( ! best || q > best.q ) ) {
				best = { q: q, b: k };
			}
			if ( q > 1 && c && ( ! mio || q > mio.q ) ) {
				mio = { q: q, b: k };
			}
		} );
		var tutti = esclusi().length >= Object.keys( window.bnsBooks || {} ).length, fuori = ! best && ! tutti;
		best = best || mio;
		if ( ! best ) {
			return { q: x.q, b: x.b, g: x.g, gb: x.gb, l: x.l, fuori: false };
		}
		var o = ( window.bnsBooks || {} )[ best.b ] || {};
		return { q: best.q, b: best.b, g: o.g || '', gb: o.gb || 0, l: o.l || '', fuori: fuori };
	}

	function load() {
		try {
			var l = JSON.parse( localStorage.getItem( KEY ) || '[]' ), now = Date.now() / 1000;
			// fuori le partite iniziate da piu' di 3 ore
			return Array.isArray( l ) ? l.filter( function ( x ) { return x && x.ev && x.q > 1 && ( ! x.t || x.t > now - 10800 ); } ) : [];
		} catch ( e ) {
			return [];
		}
	}
	function save() {
		try {
			localStorage.setItem( KEY, JSON.stringify( list ) );
		} catch ( e ) {}
		render();
	}
	function fmt( n ) {
		return n.toLocaleString( 'it-IT', { minimumFractionDigits: 2, maximumFractionDigits: 2 } );
	}
	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML;
	}
	/* 0.9.197: Bet Builder. Piu' esiti della stessa partita formano un'unita' sola, con la quota stimata dal sito */
	function units() {
		var u = [], m = {};
		list.forEach( function ( x, i ) {
			var k = String( x.ev );
			if ( m[ k ] ) {
				m[ k ].legs.push( x );
				m[ k ].idx.push( i );
			} else {
				m[ k ] = { ev: k, legs: [ x ], idx: [ i ] };
				u.push( m[ k ] );
			}
		} );
		return u;
	}
	function cbSig( u ) {
		var red = ridondanti( u.legs ), c = u.legs.filter( function ( x, i ) { return ! red[ i ]; } ).map( bcCode ).filter( Boolean );
		return c.length ? u.ev + ':' + c.sort().join( '.' ) : '';
	}
	// quota stimata dei mercati coperti dai risultati esatti, per le quote degli altri (presi come indipendenti); finche' non arriva, il prodotto
	function unitQ( u ) {
		if ( 1 === u.legs.length ) {
			return eff( u.legs[ 0 ] ).q;
		}
		var cb = combo[ cbSig( u ) ];
		if ( cb && cb.q ) {
			// 0.9.238: una selezione in piu' non abbassa mai la quota; se le altre sono tutte superflue vale la quota dell'unica che conta
			var red = ridondanti( u.legs ), cod = u.legs.filter( function ( x, i ) { return bcCode( x ) && ! red[ i ]; } ),
				q = cod.length > 1 ? Math.max.apply( null, cod.map( function ( x ) { return eff( x ).q; } ).concat( cb.q ) ) : eff( cod[ 0 ] ).q;
			return u.legs.reduce( function ( t, x ) { return bcCode( x ) ? t : t * eff( x ).q; }, q );
		}
		return u.legs.reduce( function ( t, x ) { return t * eff( x ).q; }, 1 );
	}
	function comboFetch() {
		units().forEach( function ( u ) {
			var k = cbSig( u );
			if ( u.legs.length < 2 || ! k || combo[ k ] || ! window.bnsCombo ) {
				return;
			}
			combo[ k ] = { busy: 1 };
			fetch( window.bnsCombo + ( window.bnsCombo.indexOf( '?' ) > -1 ? '&' : '?' ) + 'ev=' + encodeURIComponent( u.ev ) + '&s=' + encodeURIComponent( k.split( ':' )[ 1 ] ) )
				.then( function ( r ) { return r.json(); } )
				.then( function ( j ) { combo[ k ] = null === j.p ? { na: 1 } : { p: j.p, q: j.q }; } )
				.catch( function () { combo[ k ] = { na: 1 }; } )
				.then( render );
		} );
	}
	function total() {
		return units().reduce( function ( t, u ) { return t * unitQ( u ); }, 1 );
	}
	// 0.9.174: quota totale con le quote normali al posto delle maggiorate (0 se una maggiorata non ha la quota normale)
	function realTotal() {
		return units().reduce( function ( t, u ) { var x = u.legs[ 0 ]; return t * ( 1 === u.legs.length && x.bo ? ( x.mg > 1 ? x.mg : 0 ) : unitQ( u ) ); }, 1 );
	}
	function find( ev ) {
		for ( var i = 0; i < list.length; i++ ) {
			if ( String( list[ i ].ev ) === String( ev ) ) {
				return i;
			}
		}
		return -1;
	}

	/* mercato di un esito: un esito nuovo dello stesso mercato e della stessa partita prende il posto del vecchio, uno di un altro mercato si aggiunge (Bet Builder, 0.9.197) */
	function mkey( es ) {
		var c = bcCode( { es: es } ), g = { 1: '1x2', X: '1x2', 2: '1x2', '1X': 'dc', X2: 'dc', 12: 'dc', O: 'uo', U: 'uo', O15: 'uo15', U15: 'uo15', GG: 'gg', NG: 'gg' };
		return c ? g[ c ] || c.replace( /^(T?)[OU]/, '$1uo' ).replace( /^T[1X2]$/, 'T1x2' ) : String( es ).split( ':' )[ 0 ];
	}
	function findEs( ev, es, byMk ) {
		for ( var i = 0; i < list.length; i++ ) {
			if ( String( list[ i ].ev ) === String( ev ) && ( byMk ? mkey( list[ i ].es ) === mkey( es ) : list[ i ].es === es ) ) {
				return i;
			}
		}
		return -1;
	}
	/* "+" sulle quote: aggiunge, toglie, o cambia esito */
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.bns-add' ) : null;
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		aggiungi( b.dataset, b.dataset );
	} );
	// c: la quota scelta (q, b, g, gb, l). Dal "+" e' quella del pulsante, la piu' alta; dal popup e' quella cliccata.
	function aggiungi( d, c ) {
		var i = inSch( d, c ), j = findEs( d.ev, d.es, true ), it = { ev: d.ev, es: d.es, q: parseFloat( c.q ), b: c.b, m: d.m, u: d.u, t: parseInt( d.t, 10 ) || 0, g: c.g || '', gb: c.gb ? 1 : 0, l: c.l || '' };
		if ( undefined !== d.mg ) { // 0.9.174: quota maggiorata, con la quota normale (0 se non indicata)
			it.bo = 1;
			it.mg = parseFloat( d.mg ) || 0;
		}
		if ( d.a ) {
			try {
				it.a = JSON.parse( d.a );
			} catch ( err ) {}
		}
		if ( i > -1 ) {
			list.splice( i, 1 );
		} else if ( j > -1 || ( it.bo && find( d.ev ) > -1 ) ) { // le maggiorate restano da sole
			list[ j > -1 ? j : find( d.ev ) ] = it;
		} else if ( list.length < MAX ) {
			list.push( it );
		}
		save();
	}
	// posizione dell'esito in schedina; dal popup di una quota precisa conta anche il bookmaker
	function inSch( d, c ) {
		var i = findEs( d.ev, d.es );
		return i > -1 && c !== d && list[ i ].b !== c.b ? -1 : i;
	}

	/* 0.9.210: liste quote come Oddspedia. La quota apre un popup: Gioca, Aggiungi alla schedina, andamento della quota. La riga porta alla partita. */
	var pop = null, popBtn = null, popC = null;
	function popClose() {
		if ( pop ) {
			pop.remove();
			pop = popBtn = null;
			document.removeEventListener( 'keydown', popKey );
		}
	}
	function popKey( e ) {
		if ( 'Escape' === e.key ) {
			popClose();
		}
	}
	function popSync() {
		var b = pop && pop.querySelector( '.bnqp-add' );
		if ( b ) {
			var on = inSch( popBtn.dataset, popC ) > -1;
			b.classList.toggle( 'is-sel', on );
			b.textContent = on ? '✓ Nella schedina · togli' : ( findEs( popBtn.dataset.ev, popBtn.dataset.es ) > -1 ? 'Usa questa quota in schedina' : '+ Aggiungi alla schedina' );
		}
	}
	function dt( t, ora ) {
		var d = new Date( t * 1000 ), p = function ( n ) { return ( n < 10 ? '0' : '' ) + n; };
		return p( d.getDate() ) + '/' + p( d.getMonth() + 1 ) + ( ora ? ', ' + p( d.getHours() ) + ':' + p( d.getMinutes() ) : '' );
	}
	function trend( pts, q ) {
		var box = pop && pop.querySelector( '.bnqp-tr' );
		if ( ! box ) {
			return;
		}
		if ( ! pts || ! pts.length ) {
			box.innerHTML = '<h4>Andamento della quota</h4><p>Per questa quota non abbiamo ancora lo storico: lo registriamo per i campionati principali di calcio.</p>';
			return;
		}
		var now = Math.floor( Date.now() / 1000 ), s = pts.concat( [ [ Math.max( now, pts[ pts.length - 1 ][ 0 ] ), q || pts[ pts.length - 1 ][ 1 ] ] ] ), hi = s[ 0 ], lo = s[ 0 ];
		s.forEach( function ( x ) {
			hi = x[ 1 ] > hi[ 1 ] ? x : hi;
			lo = x[ 1 ] < lo[ 1 ] ? x : lo;
		} );
		var W = 340, H = 120, L = 34, T = 8, B = 20, t0 = s[ 0 ][ 0 ], t1 = Math.max( s[ s.length - 1 ][ 0 ], t0 + 1 ), pad = Math.max( ( hi[ 1 ] - lo[ 1 ] ) * 0.15, 0.02 ), y0 = lo[ 1 ] - pad, y1 = hi[ 1 ] + pad;
		var X = function ( t ) { return L + ( t - t0 ) / ( t1 - t0 ) * ( W - L - 4 ); }, Y = function ( v ) { return T + ( y1 - v ) / ( y1 - y0 ) * ( H - T - B ); }, d = '';
		s.forEach( function ( x, i ) { // a gradini: la quota resta uguale fino alla variazione successiva
			d += i ? 'H' + X( x[ 0 ] ).toFixed( 1 ) + 'V' + Y( x[ 1 ] ).toFixed( 1 ) : 'M' + X( x[ 0 ] ).toFixed( 1 ) + ' ' + Y( x[ 1 ] ).toFixed( 1 );
		} );
		var g = '';
		[ hi[ 1 ], ( hi[ 1 ] + lo[ 1 ] ) / 2, lo[ 1 ] ].forEach( function ( v ) {
			g += '<line x1="' + L + '" x2="' + W + '" y1="' + Y( v ).toFixed( 1 ) + '" y2="' + Y( v ).toFixed( 1 ) + '" stroke="#E6E9EF"/><text x="' + ( L - 4 ) + '" y="' + ( Y( v ) + 4 ).toFixed( 1 ) + '" text-anchor="end" font-size="10" fill="#5D6676">' + fmt( v ) + '</text>';
		} );
		g += '<text x="' + L + '" y="' + ( H - 4 ) + '" font-size="10" fill="#5D6676">' + dt( t0 ) + '</text><text x="' + W + '" y="' + ( H - 4 ) + '" text-anchor="end" font-size="10" fill="#5D6676">oggi</text>';
		var last = s[ s.length - 1 ], tile = function ( k, x ) { return '<div><small>' + k + '</small><strong>' + fmt( x[ 1 ] ) + '</strong><span>' + dt( x[ 0 ], 1 ) + '</span></div>'; };
		box.innerHTML = '<h4>Andamento della quota<small>dal ' + dt( t0 ) + '</small></h4>'
			+ '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" role="img" aria-label="Quota da ' + fmt( s[ 0 ][ 1 ] ) + ' a ' + fmt( last[ 1 ] ) + '">' + g
			+ '<path d="' + d + '" fill="none" stroke="#036AA9" stroke-width="2" vector-effect="non-scaling-stroke"/><circle cx="' + X( last[ 0 ] ).toFixed( 1 ) + '" cy="' + Y( last[ 1 ] ).toFixed( 1 ) + '" r="3.5" fill="#036AA9"/></svg>'
			+ '<div class="bnqp-ti">' + tile( 'Apertura', s[ 0 ] ) + tile( 'Più alta', hi ) + tile( 'Più bassa', lo ) + '</div>';
	}
	function popOpen( a, b ) {
		popClose();
		var d = b.dataset, c = a.dataset.b ? a.dataset : d, q = parseFloat( c.q ), es = /^[1X2]$/.test( d.es ) ? 'Esito ' + d.es : d.es, t = parseInt( d.t, 10 );
		var alta = null, altaA = null; // 0.9.232 (Carmelo): la piu' alta si vede gia' nel popup, se la sua quota e' nella stessa riga
		try {
			alta = c === d ? null : piuAlta( { a: JSON.parse( d.a || '{}' ) }, q );
		} catch ( err ) {}
		if ( alta ) {
			altaA = [].filter.call( a.parentNode.querySelectorAll( 'a.bnm-odd' ), function ( o ) { return o.dataset.b === alta.b; } )[ 0 ];
		}
		popBtn = b;
		popC = c;
		pop = document.createElement( 'div' );
		pop.className = 'bnqp-bg';
		pop.innerHTML = '<div class="bnqp" role="dialog" aria-modal="true" aria-label="' + esc( d.m + ', ' + es ) + '">'
			+ '<div class="bnqp-hd"><div><small>' + esc( d.m ) + ( t ? ' · ' + esc( new Date( t * 1000 ).toLocaleString( 'it-IT', { weekday: 'short', day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' } ).replace( ',', '' ) ) : '' ) + '</small><strong>' + esc( es ) + ' @ ' + fmt( q ) + '</strong></div><button type="button" class="bnqp-x" aria-label="Chiudi">×</button></div>'
			+ '<a class="bnqp-go" href="' + esc( a.href ) + '" rel="nofollow sponsored noopener"' + ( a.target ? ' target="' + esc( a.target ) + '"' : '' ) + '>' + ( c.l ? '<img src="' + esc( c.l ) + '" alt="">' : '' ) + '<span>Vai su ' + esc( c.b ) + '</span>›</a>'
			+ ( altaA ? '<button type="button" class="bns-alta">Più alta: <b>' + fmt( alta.q ) + '</b> su ' + esc( alta.b ) + ' · usa questa</button>' : '' )
			+ '<button type="button" class="bnqp-add"></button>'
			+ '<div class="bnqp-tr"><h4>Andamento della quota</h4><p>Caricamento…</p></div>'
			+ ( d.u ? '<a class="bnqp-all" href="' + esc( d.u ) + '">Tutte le quote di ' + esc( d.m ) + ' ›</a>' : '' )
			+ '<p class="bnqp-adm">18+ | Gioca responsabilmente</p></div>';
		document.body.appendChild( pop );
		popSync();
		document.addEventListener( 'keydown', popKey );
		pop.addEventListener( 'click', function ( e ) {
			if ( e.target === pop || e.target.closest( '.bnqp-x' ) ) {
				popClose();
			} else if ( e.target.closest( '.bns-alta' ) ) {
				popOpen( altaA, b );
			} else if ( e.target.closest( '.bnqp-add' ) ) {
				aggiungi( popBtn.dataset, popC ); // stesso giro del "+": aggiunge, toglie o cambia esito
				popClose(); // 0.9.223 (Carmelo): fatto il tocco, il popup si chiude
			} else if ( e.target.closest( '.bnqp-go' ) ) {
				setTimeout( popClose, 0 );
			}
		} );
		pop.querySelector( '.bnqp-x' ).focus();
		if ( ! window.bnsTrend || ! window.fetch ) {
			return trend( [], q );
		}
		var mine = pop;
		fetch( window.bnsTrend + ( window.bnsTrend.indexOf( '?' ) > -1 ? '&' : '?' ) + 'ev=' + encodeURIComponent( d.ev ) + '&es=' + encodeURIComponent( d.es ) + '&b=' + encodeURIComponent( c.b ) )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) { if ( pop === mine ) { trend( j && j.p, q ); } } )
			.catch( function () { if ( pop === mine ) { trend( [], q ); } } );
	}
	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey ) {
			return;
		}
		var a = e.target.closest( '.bnq-ocw > a, a.bnm-odd, .bnf-odds > a, a.bnm-om-o' ), r, b = ! a ? null // 0.9.217 (Andrea): tutte le quote aprono il popup
			: a.classList.contains( 'bnm-odd' ) ? a.parentNode.querySelector( '.bnm-out .bns-add' )
			: a.parentNode.classList.contains( 'bnq-ocw' ) ? a.parentNode.querySelector( '.bns-add' )
			: a.nextElementSibling && a.nextElementSibling.classList.contains( 'is-pop' ) ? a.nextElementSibling : null;
		if ( b ) {
			e.preventDefault();
			popOpen( a, b );
		} else if ( ( r = e.target.closest( '.bnq-mt[data-href], .bnm-om-row[data-href]' ) ) && ! e.target.closest( 'a,button,.bnq-oc,input' ) ) { // 0.9.225: anche le righe di Prossime partite
			location.href = r.dataset.href;
		}
	} );

	function mark() {
		document.querySelectorAll( '.bns-add' ).forEach( function ( b ) {
			var on = findEs( b.dataset.ev, b.dataset.es ) > -1;
			if ( b.classList.contains( 'is-sel' ) !== on || ! b.hasAttribute( 'aria-pressed' ) ) { // solo se cambia, se no l'osservatore gira a vuoto
				b.classList.toggle( 'is-sel', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				b.textContent = on ? '✓' : '+';
				if ( b.parentNode.classList.contains( 'bnq-ocw' ) ) { // 0.9.210: niente "+" nelle liste, la quota resta segnata
					b.parentNode.classList.toggle( 'is-sel', on );
				} else if ( b.classList.contains( 'is-pop' ) && b.previousElementSibling ) {
					b.previousElementSibling.classList.toggle( 'is-sel', on );
				}
			}
		} );
	}

	function build() {
		pill = document.createElement( 'button' );
		pill.type = 'button';
		pill.className = 'bns-pill';
		pill.hidden = true;
		pill.addEventListener( 'click', function () { open( true ); } );
		drawer = document.createElement( 'div' );
		drawer.className = 'bns-drawer';
		drawer.hidden = true;
		drawer.setAttribute( 'role', 'dialog' );
		drawer.setAttribute( 'aria-label', 'La tua schedina' );
		drawer.addEventListener( 'click', function ( e ) {
			var t = e.target;
			if ( t === drawer || t.closest( '.bns-x' ) ) {
				open( false );
			} else if ( t.closest( '.bns-rm' ) ) {
				list.splice( parseInt( t.closest( '.bns-rm' ).dataset.i, 10 ), 1 );
				save();
			} else if ( t.closest( '.bns-alta' ) ) { // 0.9.231: passa alla quota piu' alta
				var xa = list[ parseInt( t.closest( '.bns-alta' ).dataset.i, 10 ) ], al = piuAlta( xa, eff( xa ).q ), oa = al && window.bnsBooks[ al.b ];
				if ( al ) {
					xa.q = al.q;
					xa.b = al.b;
					xa.g = oa.g || '';
					xa.gb = oa.gb ? 1 : 0;
					xa.l = oa.l || '';
					save();
				}
			} else if ( t.closest( '.bns-rp' ) ) {
				sel = t.closest( '.bns-rp' ).dataset.k;
				render();
			} else if ( t.closest( '.bns-rall' ) ) {
				allBk = ! allBk;
				render();
			} else if ( t.closest( '.bns-ctr' ) ) {
				e.preventDefault();
				conti = [];
				try {
					localStorage.setItem( KC, '[]' );
				} catch ( err ) {}
				render();
			} else if ( t.closest( '.bns-ct' ) ) {
				var k = t.closest( '.bns-ct' ).dataset.k, j = conti.indexOf( k );
				if ( j > -1 ) {
					conti.splice( j, 1 );
				} else {
					conti.push( k );
				}
				try {
					localStorage.setItem( KC, JSON.stringify( conti ) );
				} catch ( err ) {}
				render();
			} else if ( t.closest( '.bns-mbadd' ) ) {
				suggerisci( t.closest( '.bns-mbadd' ).dataset );
			} else if ( t.closest( '.bns-bcgo' ) ) {
				bcOpen = true;
				betCheck();
			} else if ( t.closest( '.bns-bcx' ) ) { // 0.9.207: chiude il Bet-Check
				bc = null;
				bcSig = '';
				render();
			} else if ( t.closest( '.bns-bcsw' ) ) {
				swapAlt( t.closest( '.bns-bcsw' ).dataset.ev );
			} else if ( t.closest( '.bns-shc' ) ) {
				copyLink( t.closest( '.bns-shc' ) );
			} else if ( t.closest( '.bns-clear' ) && window.confirm( 'Vuoi svuotare la schedina?' ) ) {
				list = [];
				save();
			}
		} );
		drawer.addEventListener( 'input', function ( e ) {
			if ( e.target.classList.contains( 'bns-stake' ) ) {
				win();
			} else if ( e.target.dataset.cop ) {
				cop[ e.target.dataset.cop ] = e.target.value;
				copCalc();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! drawer.hidden ) {
				open( false );
			}
		} );
		document.body.appendChild( pill );
		document.body.appendChild( drawer );
	}
	/* 0.9.178: su schermi larghi il cassetto e' una colonna laterale: la pagina resta usabile e la colonna resta aperta tra le pagine */
	function side() { // 0.9.205: da 641px in su la pagina resta scorrevole anche a schedina aperta (Andrea)
		return !! ( window.matchMedia && window.matchMedia( '(min-width: 641px)' ).matches );
	}
	function sideSync() {
		var sd = side() && ! drawer.hidden;
		document.documentElement.classList.toggle( 'bns-lock', ! drawer.hidden && ! sd );
		document.documentElement.classList.toggle( 'bns-col', sd );
	}
	function open( on, quiet ) {
		var was = ! drawer.hidden;
		drawer.hidden = ! on || ! list.length;
		sideSync();
		if ( quiet || was === ! drawer.hidden ) {
			return;
		}
		if ( ! drawer.hidden ) {
			var x = drawer.querySelector( '.bns-x' );
			if ( x ) {
				x.focus();
			}
		} else {
			pill.focus();
		}
	}
	function win() {
		var s = drawer.querySelector( '.bns-stake' ), w = drawer.querySelector( '.bns-win' );
		if ( s && w ) {
			var v = parseFloat( String( s.value ).replace( ',', '.' ) ) || 0;
			w.textContent = fmt( v * total() ) + ' €';
			var fb = drawer.querySelector( '.bns-fb' ), rt = realTotal();
			if ( fb && rt ) {
				fb.innerHTML = 'Di cui <b>' + fmt( v * rt ) + ' €</b> in Saldo Reale e <b>' + fmt( v * ( total() - rt ) ) + ' €</b> in Fun Bonus';
			}
			copCalc();
			drawer.querySelectorAll( '[data-t]' ).forEach( function ( el ) { // 0.9.209: vincite e bonus della classifica, scarto nel Bet-Check
				var t = parseFloat( el.dataset.t ), p = parseFloat( el.dataset.p ) || 0;
				el.textContent = ( el.dataset.b || el.dataset.s ? '+' : '' ) + fmt( v * t * ( el.dataset.b ? p / 100 : 1 + p / 100 ) ) + ' €';
			} );
		}
	}

	/* 0.9.172: bonus multipla di ogni bookmaker (scala in Operatori), da 2 eventi in su */
	function pctAt( sc, n ) {
		var p = 0;
		sc.forEach( function ( r ) {
			if ( r[ 0 ] <= n ) {
				p = r[ 1 ];
			}
		} );
		return p;
	}
	/* 0.9.209 (Andrea): la multipla si gioca su un solo bookmaker. Per ognuno: le sue quote, il suo bonus, la vincita */
	function bookQ( x, k ) {
		return x.a && x.a[ k ] > 1 ? x.a[ k ] : ( x.b === k ? x.q : 0 );
	}
	function bkNote( x, c, y ) { // 0.9.217 (Andrea): ogni esito resta con la sua quota; quella del bookmaker in classifica e' solo una nota
		var qk = c && c.k !== y.b ? bookQ( x, c.k ) : 0;
		return qk > 1 && Math.abs( qk - y.q ) > 0.001 ? ' · su ' + esc( c.k ) + ' ' + fmt( qk ) : '';
	}
	function rank() {
		var books = window.bnsBooks || {}, us = units(), rows = [];
		var tutti = esclusi().length >= Object.keys( books ).length;
		Object.keys( books ).forEach( function ( k ) {
			if ( ! tutti && conti.indexOf( k ) > -1 ) { // 0.9.207 (Andrea): i conti messi da parte non sono consigliati
				return;
			}
			var o = books[ k ], sc = o.s || [], t = 1, manca = 0, n = 0;
			us.forEach( function ( u ) {
				var q = u.legs.length > 1 ? unitQ( u ) : bookQ( u.legs[ 0 ], k ); // Bet Builder: la stima e' la stessa per tutti
				if ( q > 1 ) {
					t *= q;
					n += q >= ( o.mq || 1 ) ? 1 : 0;
				} else {
					manca++;
				}
			} );
			var p = manca ? 0 : pctAt( sc, n );
			rows.push( { k: k, o: o, t: manca ? 0 : t, manca: manca, n: n, p: p, min: sc.length ? sc[ 0 ][ 0 ] : 0, w: manca ? 0 : t * ( 1 + p / 100 ) } );
		} );
		return rows.sort( function ( a, b ) { return b.w - a.w; } );
	}
	function cur( rows ) { // bookmaker scelto nella classifica (il primo, se l'utente non ne ha toccato un altro)
		if ( units().length < 2 ) {
			return null;
		}
		var ok = rows.filter( function ( r ) { return r.t; } );
		return ok.filter( function ( r ) { return r.k === sel; } )[ 0 ] || ok[ 0 ] || null;
	}
	function pcx( v ) {
		return v.toLocaleString( 'it-IT', { maximumFractionDigits: 1 } ) + '%';
	}
	function rankHtml( rows, c ) {
		if ( ! c ) {
			return '';
		}
		var ok = rows.filter( function ( r ) { return r.t; } ), all = ok, // 0.9.210 (Carmelo): chi non quota tutte le partite non compare
			h = '<div class="bns-rk"><div class="bns-mb-h"><strong>Confronto bookmaker per questa multipla</strong><small>ogni bookmaker con le sue quote e il suo bonus, dalla vincita più alta</small></div><ol>';
		( allBk ? all : ok.slice( 0, 3 ) ).forEach( function ( r, i ) {
			var nm = r.o.l ? '<img src="' + esc( r.o.l ) + '" alt="' + esc( r.k ) + '" loading="lazy">' : '<b>' + esc( r.k ) + '</b>', tx, add = '';
			if ( ! r.t ) {
				tx = 'Non quota ' + ( 1 === r.manca ? 'una partita' : r.manca + ' partite' ) + ' della schedina';
			} else if ( r.p ) {
				tx = '<b>+' + pcx( r.p ) + '</b> con ' + r.n + ' eventi validi · <b data-t="' + r.t + '" data-p="' + r.p + '" data-b="1"></b>';
			} else if ( r.min > r.n ) {
				tx = ( 1 === r.min - r.n ? 'Manca 1 evento valido' : 'Mancano ' + ( r.min - r.n ) + ' eventi validi' ) + ' per il +' + pcx( r.o.s[ 0 ][ 1 ] ) + ( r.o.mq ? ' (quota min. ' + fmt( r.o.mq ) + ')' : '' );
				// 0.9.192 (Andrea, punto 7): manca un solo evento per il bonus, lo proponiamo noi con un tap
				add = 1 === r.min - r.n && window.bnsSug ? '<button type="button" class="bns-mbadd" data-k="' + esc( r.k ) + '" data-q="' + Math.max( 1.25, r.o.mq || 0 ) + '"' + ( sugBusy === r.k ? ' disabled>Cerco…' : '>+ Aggiungi un evento' ) + '</button>' + ( sugNo === r.k ? '<small>Nessun evento adatto per ora.</small>' : '' ) : '';
			} else {
				tx = 'Nessun bonus multipla';
			}
			h += '<li class="bns-rr' + ( r === c ? ' is-on' : '' ) + ( r.t ? '' : ' is-off' ) + '"><button type="button" class="bns-rp" data-k="' + esc( r.k ) + '"' + ( r.t ? ' aria-pressed="' + ( r === c ? 'true' : 'false' ) + '"' : ' disabled' ) + '><span class="bns-rn">' + ( r.t ? i + 1 : '–' ) + '</span><span class="bns-mb-bk">' + nm + '</span><span class="bns-rv">' + ( r.t ? '<strong data-t="' + r.t + '" data-p="' + r.p + '"></strong><small>quota ' + fmt( r.t ) + '</small>' : '' ) + '</span></button><span class="bns-rt">' + tx + '</span>' + add + '</li>';
		} );
		h += '</ol>';
		if ( all.length > 3 ) {
			h += '<button type="button" class="bns-rall">' + ( allBk ? 'Mostra solo i primi 3' : 'Mostra tutti i ' + all.length + ' bookmaker' ) + '</button>';
		}
		return h + '<p class="bns-note">Con la quota migliore di ogni partita, anche di bookmaker diversi, la quota sarebbe <b>' + fmt( total() ) + '</b>: si ottiene solo giocando le partite in singola. Il bonus segue le regole del bookmaker: gli eventi sotto la quota minima non contano.</p></div>';
	}
	/* 0.9.192: evento proposto dal sito per completare il bonus multipla di un bookmaker */
	function suggerisci( d ) {
		if ( sugBusy ) {
			return;
		}
		sugBusy = d.k;
		sugNo = '';
		render();
		fetch( window.bnsSug + ( window.bnsSug.indexOf( '?' ) > -1 ? '&' : '?' ) + 'b=' + encodeURIComponent( d.k ) + '&q=' + encodeURIComponent( d.q ) + '&x=' + list.map( function ( x ) { return x.ev; } ).join( ',' ) )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				var e = j && j.e;
				if ( e && find( e.ev ) < 0 && list.length < MAX ) {
					list.push( { ev: String( e.ev ), es: e.es, q: e.q, b: e.b, m: e.m, u: e.u, t: e.t, g: e.g || '', gb: e.gb ? 1 : 0, l: e.l || '', a: e.a || undefined } );
				} else {
					sugNo = d.k;
				}
			} )
			.catch( function () { sugNo = d.k; } )
			.then( function () {
				sugBusy = '';
				save();
			} );
	}
	/* 0.9.175: Bet-Check di base. Probabilita' stimate dal sito (quote medie senza margine), avvisi scritti qui */
	// 0.9.196: anche Doppia chance, Under/Over 1,5 e 2,5 e Goal/No Goal, riconosciuti dall'etichetta (come nel Radar e nella pagina partita)
	var BCL = { '1X': '1X', 'X2': 'X2', '12': '12', 'Doppia chance 1X': '1X', 'Doppia chance X2': 'X2', 'Over 2,5': 'O', 'Under 2,5': 'U', 'Over 1,5': 'O15', 'Under 1,5': 'U15', 'Goal': 'GG', 'No Goal': 'NG' };
	function bcCode( x ) {
		// 0.9.237: primo tempo e parziale/finale (solo per il Bet Builder): "Primo tempo: esito 1X2: X · Pareggio" = TX, "Primo tempo: Under/Over: Over 1,5" = TO15, "Parziale/finale: X/1" = PX1
		var t = /^Primo tempo: (?:esito 1X2: ([1X2]) ·|Under\/Over: (Over|Under) ([0-9]),5$)/.exec( x.es || '' ), pf = /^Parziale\/finale: ([1X2])\/([1X2])$/.exec( x.es || '' );
		if ( ( t || pf ) && ! x.bo ) {
			return pf ? 'P' + pf[ 1 ] + pf[ 2 ] : 'T' + ( t[ 1 ] || t[ 2 ][ 0 ] + t[ 3 ] + '5' );
		}
		var mg = /^Multigol(?: (casa|ospite))?: ([0-9])(?:-([0-9])|\+)$/.exec( x.es || '' ); // 0.9.236: "Multigol: 1-3" = M13, "Multigol: 7+" = M79 (solo per il Bet Builder). 0.9.241: "Multigol casa: 1-3" = HM13
		if ( mg && ! x.bo ) {
			return ( mg[ 1 ] ? ( 'casa' === mg[ 1 ] ? 'HM' : 'AM' ) : 'M' ) + mg[ 2 ] + ( mg[ 3 ] || '9' );
		}
		var s = /^Gol (casa|ospite): (Over|Under) ([0-9]),5$/.exec( x.es || '' ); // 0.9.234: gol di una squadra, "Gol casa: Over 1,5" = HO15 (solo per il Bet Builder)
		if ( s && ! x.bo ) {
			return ( 'casa' === s[ 1 ] ? 'H' : 'A' ) + s[ 2 ][ 0 ] + s[ 3 ] + '5';
		}
		var m = /^(Over|Under) ([0-9]),5$/.exec( x.es || '' ), r = /^Risultato esatto: ([0-9])\s*-\s*([0-9])$/i.exec( x.es || '' ); // 0.9.199: le altre linee, "Over 3,5" = O35; 0.9.207: risultato esatto "2-1" = R21 (solo per il Bet Builder)
		return x.bo ? '' : ( x.c || ( [ '1', 'X', '2' ].indexOf( x.es ) > -1 ? x.es : BCL[ x.es ] || ( m ? m[ 1 ][ 0 ] + m[ 2 ] + '5' : ( r ? 'R' + r[ 1 ] + r[ 2 ] : '' ) ) ) );
	}
	/* 0.9.199: l'esito $c vince col risultato h-a (i-j all'intervallo)? Come bnc_bb_vince() sul server */
	function vince( c, h, a, i, j ) {
		if ( 'T' === c[ 0 ] ) {
			return vince( c.slice( 1 ), i, j );
		}
		if ( 'P' === c[ 0 ] ) {
			return vince( c[ 1 ], i, j ) && vince( c[ 2 ], h, a );
		}
		var r = h > a ? '1' : ( h < a ? '2' : 'X' ), g = h + a, m = /^([OU])([0-9])5$/.exec( c ), rs = /^R([0-9])([0-9])$/.exec( c ), sq = /^([HA])([OU])([0-9])5$/.exec( c ), mg = /^([HA]?)M([0-9])([0-9])$/.exec( c ), n = mg && ( 'H' === mg[ 1 ] ? h : ( 'A' === mg[ 1 ] ? a : g ) );
		if ( mg ) {
			return n >= +mg[ 2 ] && ( '9' === mg[ 3 ] || n <= +mg[ 3 ] );
		}
		if ( sq ) {
			return ( ( 'H' === sq[ 1 ] ? h : a ) > +sq[ 3 ] ) === ( 'O' === sq[ 2 ] );
		}
		if ( rs ) {
			return h === +rs[ 1 ] && a === +rs[ 2 ];
		}
		if ( [ '1', 'X', '2', '1X', 'X2', '12' ].indexOf( c ) > -1 ) {
			return c.indexOf( r ) > -1;
		}
		if ( 'GG' === c || 'NG' === c ) {
			return ( h > 0 && a > 0 ) === ( 'GG' === c );
		}
		var o = { O: 'O25', U: 'U25', O15: 'O15', U15: 'U15' }[ c ] || c;
		m = m || /^([OU])([0-9])5$/.exec( o );
		return m ? ( 'O' === m[ 1 ] ? g > +m[ 2 ] : g <= +m[ 2 ] ) : true;
	}
	// c'e' un risultato possibile che va bene a tutti i codici $si e non al codice $no? Con il primo tempo si provano anche i risultati dell'intervallo
	function esiste( si, no ) {
		var ht = si.concat( no || [] ).some( function ( c ) { return /^[TP]/.test( c ); } );
		for ( var h = 0; h < 10; h++ ) {
			for ( var a = 0; a < 10; a++ ) {
				for ( var i = 0; i <= ( ht ? h : 0 ); i++ ) {
					for ( var j = 0; j <= ( ht ? a : 0 ); j++ ) {
						if ( ! ( no && vince( no, h, a, i, j ) ) && si.every( function ( c ) { return vince( c, h, a, i, j ); } ) ) {
							return true;
						}
					}
				}
			}
		}
		return false;
	}
	// selezioni del Bet Builder gia' contenute nelle altre (Over 2,5 con Over 3,5, X2 con 2): come Eurobet le segnaliamo e non contano nella stima
	function ridondanti( legs ) {
		var red = {};
		legs.forEach( function ( l, i ) {
			var c = bcCode( l ), al = legs.filter( function ( o, j ) { return j !== i && ! red[ j ] && bcCode( o ); } );
			if ( c && al.length && ! esiste( al.map( bcCode ), c ) ) {
				red[ i ] = 1;
			}
		} );
		return red;
	}
	// 0.9.207 (Andrea): esiti che non possono uscire insieme (1 con 0-3), con il nome dell'esito in conflitto, come Eurobet
	function incompatibili( legs ) {
		var out = { tutti: false, con: {} }, cs = legs.map( bcCode );
		legs.forEach( function ( l, i ) {
			legs.forEach( function ( o, j ) {
				if ( i !== j && cs[ i ] && cs[ j ] && ! esiste( [ cs[ i ], cs[ j ] ] ) ) {
					( out.con[ i ] = out.con[ i ] || [] ).push( o.es );
				}
			} );
		} );
		out.tutti = cs.filter( Boolean ).length > 1 && ! esiste( cs.filter( Boolean ) );
		return out;
	}
	function sig() { // un codice per partita: per il Bet Builder serve solo a squadre, campionato e data, la probabilita' arriva dalla stima
		return units().map( function ( u ) {
			var x = u.legs.filter( function ( l ) { return /^[^RHAMTP]/.test( bcCode( l ) ); } )[ 0 ]; // il Bet-Check non conosce risultati esatti, gol di una squadra, multigol e primo tempo
			return x ? u.ev + ':' + bcCode( x ) : '';
		} ).filter( Boolean ).join( ',' );
	}
	function betCheck() {
		var s = sig();
		if ( ! s || ! window.bnsCheck || bcBusy ) {
			return;
		}
		bcBusy = true;
		render();
		fetch( window.bnsCheck + ( window.bnsCheck.indexOf( '?' ) > -1 ? '&' : '?' ) + 's=' + encodeURIComponent( s ) )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				bc = {};
				( j.e || [] ).forEach( function ( e ) { bc[ e.ev ] = e; } );
				bcSig = s;
			} )
			.catch( function () { bc = null; bcSig = 'err'; } )
			.then( function () {
				bcBusy = false;
				bcScroll = true;
				render();
			} );
	}
	function swapAlt( ev ) {
		var i = find( ev ), r = bc && bc[ ev ];
		if ( i < 0 || ! r || ! r.alt ) {
			return;
		}
		var x = list[ i ], o = ( window.bnsBooks || {} )[ r.alt.b ] || {};
		list[ i ] = { ev: x.ev, es: r.alt.es, c: r.alt.c, q: r.alt.q, b: r.alt.b, a: r.alt.a, m: x.m, u: x.u, t: x.t, g: o.g || '', gb: o.gb || 0, l: o.l || '' };
		save();
		betCheck();
	}
	function n0() {
		return Math.max( 1, units().length );
	}
	function pc0( v ) {
		return ( v * 100 ).toLocaleString( 'it-IT', { maximumFractionDigits: v < 0.1 ? 1 : 0 } ) + '%';
	}
	function bcHtml( c, rk ) { // 0.9.209: a fisarmonica, con i riquadri di sintesi
		var s = sig(), sub = 'controllo statistico della schedina', h = '', dt = function ( b ) {
			return '<details class="bns-bc"' + ( bcOpen ? ' open' : '' ) + '><summary><strong>Bet-Check</strong><small>' + sub + '</small></summary>' + b + '</details>';
		};
		if ( ! s ) {
			return '';
		}
		if ( bcBusy ) {
			return dt( '<p class="bns-bcwait">Controllo in corso…</p>' );
		}
		if ( bcSig !== s || ! bc ) {
			return dt( ( 'err' === bcSig ? '<p class="bns-fuori">Controllo non riuscito, riprova.</p>' : '' ) + '<button type="button" class="bns-bcgo">Controlla la schedina</button>' );
		}
		var rows = units().map( function ( u ) {
				if ( 1 === u.legs.length ) {
					return { x: u.legs[ 0 ], r: bcCode( u.legs[ 0 ] ) ? bc[ u.ev ] : null };
				}
				var cb = combo[ cbSig( u ) ], ok1 = cb && cb.p && bc[ u.ev ] && u.legs.every( bcCode );
				return { x: { ev: u.ev, m: u.legs[ 0 ].m, es: 'Bet Builder ' + u.legs.map( function ( x ) { return x.es; } ).join( ' + ' ) }, r: ok1 ? Object.assign( {}, bc[ u.ev ], { p: cb.p, alt: null } ) : null };
			} ),
			ok = rows.filter( function ( o ) { return o.r && o.r.p > 0; } ),
			skip = rows.length - ok.length, w = [], prob = 1;
		ok.forEach( function ( o ) { prob *= o.r.p; } );
		if ( ok.length ) {
			var T = c ? c.t : total(), okr = rk.filter( function ( r ) { return r.t; } ), last = okr[ okr.length - 1 ];
			sub = 'probabilità stimata ' + pc0( prob ) + ( prob < 0.5 ? ' · circa 1 su ' + Math.round( 1 / prob ).toLocaleString( 'it-IT' ) : '' );
			// profilo dalla probabilita' stimata: sopra 30% prudente, sopra 8% equilibrata, sotto ambiziosa
			h += '<div class="bns-bct"><div><span>Probabilità</span><b>' + pc0( prob ) + '</b></div><div><span>Valore bonus</span>' + ( c && c.p ? '<b class="bns-ok" data-t="' + c.t + '" data-p="' + c.p + '" data-b="1"></b>' : '<b>nessuno</b>' ) + '</div><div><span>Profilo</span><b class="bns-pf">' + ( prob >= 0.3 ? 'Prudente' : ( prob >= 0.08 ? 'Equilibrata' : 'Ambiziosa' ) ) + '</b></div></div>';
			h += '<p class="bns-bcm"><span>Quota media per evento: <b>' + fmt( Math.pow( T, 1 / n0() ) ) + '</b></span>' + ( c && last && last !== okr[ 0 ] ? '<span>Primo e ultimo bookmaker: <b class="bns-ok" data-t="' + ( okr[ 0 ].w - last.w ) + '" data-s="1"></b></span>' : '' ) + '</p>';
			if ( skip ) {
				h += '<p class="bns-bcp">La probabilità riguarda solo ' + ( 1 === ok.length ? "l'evento controllato" : 'i ' + ok.length + ' eventi controllati' ) + '.</p>';
			}
		}
		// evento piu' rischioso, con l'alternativa piu' prudente presa dalle quote vere
		var low = null;
		ok.forEach( function ( o ) {
			if ( ! low || o.r.p < low.r.p ) {
				low = o;
			}
		} );
		if ( low && ( ok.length > 1 || low.r.alt ) ) {
			var a = low.r.alt;
			w.push( ( ok.length > 1 ? 'Evento più rischioso: ' : '' ) + '<b>' + esc( low.x.m ) + '</b>, ' + esc( [ '1', 'X', '2' ].indexOf( low.x.es ) > -1 ? 'esito ' + low.x.es : low.x.es ) + ' (' + pc0( low.r.p ) + ').' + ( a ? ' Più prudente: <b>' + esc( a.es ) + '</b> a ' + fmt( a.q ) + ' su ' + esc( a.b ) + ' (' + pc0( a.p ) + '). <button type="button" class="bns-bcsw" data-ev="' + esc( low.x.ev ) + '">Sostituisci</button>' : '' ) );
		}
		// partite dello stesso turno: stesso campionato, a meno di 4 giorni
		var lg = {};
		ok.forEach( function ( o ) {
			( lg[ o.r.lg ] = lg[ o.r.lg ] || [] ).push( o.r.t );
		} );
		Object.keys( lg ).forEach( function ( k ) {
			var t = lg[ k ].sort();
			if ( t.length > 2 && t[ t.length - 1 ] - t[ 0 ] < 4 * 86400 ) {
				w.push( t.length + ' partite della stessa giornata di ' + esc( k ) + ': la stima le tratta come indipendenti, ma una giornata storta può colpirle insieme.' );
			}
		} );
		// stessa squadra in piu' partite
		var sq = {};
		ok.forEach( function ( o ) {
			[ o.r.h, o.r.a ].forEach( function ( n ) { sq[ n ] = ( sq[ n ] || 0 ) + 1; } );
		} );
		Object.keys( sq ).forEach( function ( n ) {
			if ( sq[ n ] > 1 ) {
				w.push( '<b>' + esc( n ) + '</b> è in ' + sq[ n ] + ' partite della schedina: i risultati sono legati.' );
			}
		} );
		if ( ok.length > 1 && prob < 0.05 ) {
			w.push( 'Quota totale alta per ' + ok.length + ' eventi: togliere l\'evento più rischioso alza molto la probabilità.' );
		}
		if ( skip ) {
			w.push( skip + ( 1 === skip ? ' evento non controllato' : ' eventi non controllati' ) + ' (quote maggiorate, mercati non coperti o senza quote di più bookmaker).' );
		}
		if ( w.length ) {
			h += '<ul>' + w.map( function ( t ) { return '<li>' + t + '</li>'; } ).join( '' ) + '</ul>';
		}
		return dt( h + '<p class="bns-note">Stime dalle quote medie dei bookmaker senza il loro margine: aiutano a capire il rischio, non sono una previsione.</p>' );
	}
	/* 0.9.176: condivisione. La schedina viaggia nel link (?bns=...), chi lo apre la ritrova nel cassetto */
	var SK = [ 'ev', 'es', 'q', 'b', 'm', 'u', 't', 'c', 'bo', 'mg', 'a' ];
	function shareUrl() {
		var rows = list.map( function ( x ) { return SK.map( function ( k ) { return undefined === x[ k ] ? 0 : x[ k ]; } ); } ),
			code = btoa( unescape( encodeURIComponent( JSON.stringify( rows ) ) ) ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );
		return location.origin + location.pathname + '?bns=' + code;
	}
	function fromUrl() {
		var m = /[?&]bns=([A-Za-z0-9_-]+)/.exec( location.search );
		if ( ! m ) {
			return false;
		}
		var got = [];
		try {
			var b = m[ 1 ].replace( /-/g, '+' ).replace( /_/g, '/' );
			JSON.parse( decodeURIComponent( escape( atob( b + '==='.slice( ( b.length + 3 ) % 4 ) ) ) ) ).slice( 0, MAX ).forEach( function ( r ) {
				var x = {};
				SK.forEach( function ( k, i ) {
					if ( r[ i ] ) {
						x[ k ] = r[ i ];
					}
				} );
				x.q = parseFloat( x.q );
				if ( x.ev && x.es && x.q > 1 ) {
					x.m = String( x.m || '' );
					x.es = String( x.es );
					x.u = /^https?:\/\//.test( x.u || '' ) ? x.u : ''; // solo link veri
					if ( x.mg ) {
						x.bo = 1;
						x.mg = parseFloat( x.mg ) || 0;
					}
					got.push( x );
				}
			} );
		} catch ( e ) {}
		try {
			history.replaceState( null, '', location.pathname + location.search.replace( /[?&]bns=[^&]*/, '' ).replace( /^&/, '?' ) + location.hash );
		} catch ( e ) {}
		if ( ! got.length || ( list.length && ! window.confirm( 'Vuoi sostituire la tua schedina con quella condivisa (' + got.length + ( 1 === got.length ? ' evento' : ' eventi' ) + ')?' ) ) ) {
			return false;
		}
		list = got;
		save();
		return true;
	}
	function shareText() {
		var us = units();
		return 'La mia schedina su Betnero: ' + us.length + ( 1 === us.length ? ' evento' : ' eventi' ) + ', quota ' + fmt( total() ) + '\n'
			+ us.map( function ( u ) { return u.legs[ 0 ].m + ': ' + ( u.legs.length > 1 ? 'Bet Builder ' : '' ) + u.legs.map( function ( x ) { return x.es; } ).join( ' + ' ) + ' (' + ( u.legs.length > 1 ? 'stima ' : '' ) + fmt( unitQ( u ) ) + ')'; } ).join( '\n' ) + '\n18+ Gioca responsabilmente';
	}
	function shareHtml() {
		var u = encodeURIComponent( shareUrl() ), tx = encodeURIComponent( shareText() ), ic = { // 0.9.209: icone tonde
				swa: '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/>', stg: '<path d="M21 4L3 11.5l6 2 2 6.5 3.5-4.5 4.5 3.5zM9 13.5l8-6"/>', sfb: '<path d="M14.5 4h-1.5A3 3 0 0 0 10 7v14M7.5 11h7"/>', sx: '<path d="M4 4l16 16M20 4L4 20"/>', shc: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>'
			}, svg = function ( k ) { return '<i><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ic[ k ] + '</svg></i>'; },
			l = [
				[ 'swa', 'WhatsApp', 'https://wa.me/?text=' + tx + '%0A' + u ],
				[ 'stg', 'Telegram', 'https://t.me/share/url?url=' + u + '&text=' + tx ],
				[ 'sfb', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' + u ],
				[ 'sx', 'X', 'https://x.com/intent/tweet?text=' + encodeURIComponent( 'La mia schedina su Betnero: quota ' + fmt( total() ) + ' #schedina' ) + '&url=' + u ]
			];
		return '<div class="bns-sh"><strong>Condividi la schedina</strong><div class="bns-shs">'
			+ l.map( function ( a ) { return '<a class="bns-sb bns-' + a[ 0 ] + '" href="' + esc( a[ 2 ] ) + '" target="_blank" rel="noopener nofollow">' + svg( a[ 0 ] ) + '<span>' + a[ 1 ] + '</span></a>'; } ).join( '' )
			+ '<button type="button" class="bns-sb bns-shc">' + svg( 'shc' ) + '<span>Copia link</span></button></div></div>';
	}
	function copyLink( btn ) {
		var url = shareUrl(), done = function () {
			var sp = btn.querySelector( 'span' ) || btn;
			sp.textContent = 'Link copiato';
			setTimeout( function () { sp.textContent = 'Copia link'; }, 2000 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( url ).then( done, function () { window.prompt( 'Copia il link', url ); } );
		} else {
			window.prompt( 'Copia il link', url );
		}
	}
	/* 0.9.177: Copertura Live e Cash-Out. Copertura = vincita potenziale / quota live dell'esito opposto:
	   cosi' si incassa lo stesso comunque finisca l'ultima partita. Poi il confronto con l'offerta di Cash-Out. */
	function num( v ) {
		v = String( v ).trim();
		return parseFloat( v.indexOf( ',' ) > -1 ? v.replace( /\./g, '' ).replace( ',', '.' ) : v ) || 0; // 1.312,74 come 1312.74
	}
	function copDef() {
		var st = drawer && drawer.querySelector( '.bns-stake' ), v = st ? num( st.value ) : 10, c = cur( units().length > 1 ? rank() : [] ); // 0.9.222: stessa vincita del piede (bookmaker in classifica, bonus compreso)
		return { s: v, w: Math.round( v * ( c ? c.w : total() ) * 100 ) / 100 };
	}
	function copLast() {
		var l = null;
		list.forEach( function ( x ) {
			if ( ! x.bo && ! x.c && ( ! l || ( x.t || 0 ) >= ( l.t || 0 ) ) ) {
				l = x;
			}
		} );
		return l;
	}
	function copHtml() {
		var d = copDef(), l = copLast(), opp = l ? { 1: 'X2', X: '12', 2: '1X' }[ l.es ] : '',
			f = function ( k, lab, v, ph ) {
				return '<label><span>' + lab + '</span><input type="text" inputmode="decimal" data-cop="' + k + '" value="' + esc( v ) + '" placeholder="' + esc( ph ) + '"></label>';
			};
		return '<details class="bns-cop"' + ( copOpen ? ' open' : '' ) + '><summary><strong>Copertura Live e Cash-Out</strong><small>schedina in corso? confronta le due uscite</small></summary>'
			+ '<p class="bns-copi">Quando manca solo l\'ultima partita' + ( l && opp ? ' (per esempio <b>' + esc( l.m ) + '</b>, esito opposto <b>' + opp + '</b>)' : '' ) + ', scrivi la quota live dell\'esito opposto e l\'offerta di Cash-Out del tuo bookmaker.</p><div class="bns-copf">'
			+ f( 's', 'Puntata giocata (€)', '' !== cop.s ? cop.s : fmt( d.s ), '' )
			+ f( 'w', 'Vincita potenziale (€)', '' !== cop.w ? cop.w : fmt( d.w ), '' )
			+ f( 'q', 'Quota live esito opposto', cop.q, 'es. 2,40' )
			+ f( 'o', 'Offerta Cash-Out (€)', cop.o, 'facoltativa' )
			+ '</div><div class="bns-copr"></div><p class="bns-note">Le quote live cambiano in pochi secondi: il calcolo vale solo per le quote inserite. La copertura è una giocata separata, anche su un altro bookmaker.</p></details>';
	}
	function copCalc() {
		var box = drawer && drawer.querySelector( '.bns-copr' );
		if ( ! box ) {
			return;
		}
		var d = copDef();
		[ 's', 'w' ].forEach( function ( k ) { // senza modifiche dell'utente seguono puntata e quota della schedina
			var el = drawer.querySelector( '[data-cop="' + k + '"]' );
			if ( el && '' === cop[ k ] && document.activeElement !== el ) {
				el.value = fmt( d[ k ] );
			}
		} );
		var S = '' !== cop.s ? num( cop.s ) : d.s, W = '' !== cop.w ? num( cop.w ) : d.w, q = num( cop.q ), o = num( cop.o ),
			eur = function ( v ) { return ( v < 0 ? '−' : '+' ) + fmt( Math.abs( v ) ) + ' €'; }, h = '';
		if ( S > 0 && W > S && q > 1 ) {
			var C = W / q, hedge = W - S - C, co = o > 0 ? o - S : null, v, warn = false, pos = function ( x ) { return fmt( Math.abs( x ) ) + ' €'; };
			h += '<p>Copertura: servono <b>' + fmt( C ) + ' €</b> sull\'esito opposto. Comunque finisca, tolta la copertura ti restano <b>' + fmt( W - C ) + ' €</b>, cioè <b>' + eur( hedge ) + '</b> rispetto alla puntata iniziale.</p>';
			if ( null !== co ) {
				h += '<p>Cash-Out: <b>' + eur( co ) + '</b> rispetto alla puntata iniziale.</p>';
			}
			// 0.9.226 (Andrea): verde solo se c'e' un guadagno vero, giallo quando si perde comunque
			if ( null === co ) {
				warn = hedge <= 0;
				v = warn ? 'Attenzione: copertura in perdita. A questa quota la copertura porta a una perdita di ' + eur( hedge ) + ' e richiede altri ' + pos( C ) + ': sconsigliata.'
					: 'Copertura in attivo: saldo netto di ' + eur( hedge ) + ' con qualunque risultato.';
			} else if ( co > 0 && co >= hedge ) {
				v = 'Cash-Out più favorevole: ' + eur( co - hedge ) + ' rispetto alla copertura (saldo netto ' + eur( co ) + '), senza importi aggiuntivi.';
			} else if ( hedge > 0 ) {
				v = 'Copertura più favorevole: ' + eur( hedge - co ) + ' rispetto al Cash-Out (saldo netto ' + eur( hedge ) + ').';
			} else {
				warn = true;
				v = hedge > co ? 'Entrambe le opzioni sono in perdita: la copertura limita la perdita a ' + eur( hedge ) + ' (' + pos( hedge - co ) + ' in meno rispetto al Cash-Out), ma richiede altri ' + pos( C ) + '.'
					: 'Entrambe le opzioni sono in perdita: il Cash-Out limita la perdita a ' + eur( co ) + ', ' + pos( co - hedge ) + ' in meno rispetto alla copertura, senza importi aggiuntivi.';
			}
			h += '<p class="bns-copv' + ( warn ? ' is-warn' : '' ) + '">' + v + '</p>';
		} else if ( cop.q ) {
			h = '<p class="bns-fuori">' + ( S > 0 && W > S ? 'Inserisci una quota live superiore a 1,00 per calcolare la copertura.' : 'Servono puntata e vincita potenziale più alta della puntata.' ) + '</p>';
		}
		box.innerHTML = h;
	}
	function contiHtml() {
		var keys = Object.keys( window.bnsBooks || {} );
		if ( ! keys.length ) {
			return '';
		}
		var n = esclusi().length, tutti = n >= keys.length, // 0.9.226 (Andrea): toccare un bookmaker lo esclude, e il testo lo dice
			sub = ! n ? 'Seleziona i siti dove sei già registrato per escluderli e vedere solo dove puoi ottenere un nuovo bonus.'
				: tutti ? 'Hai escluso tutti gli operatori disponibili. Tocca un bookmaker per rimetterlo in classifica.'
				: n + ( 1 === n ? ' operatore escluso' : ' operatori esclusi' ) + ' · Mostro solo quelli dove puoi registrarti · <a href="#" class="bns-ctr">Ripristina tutti</a>';
		var h = '<details class="bns-conti"' + ( n || contiOpen ? ' open' : '' ) + '><summary><strong>Ho già un conto su…</strong><small>' + sub + '</small></summary><div class="bns-cts">';
		keys.sort().forEach( function ( k ) {
			var on = conti.indexOf( k ) > -1;
			h += '<button type="button" class="bns-ct' + ( on ? ' is-on' : '' ) + '" data-k="' + esc( k ) + '" aria-pressed="' + ( on ? 'true' : 'false' ) + '">' + ( on ? '✕ ' + esc( k ) + ' (escluso)' : esc( k ) ) + '</button>';
		} );
		return h + '</div></details>';
	}
	function bbHtml( u ) {
		var x = u.legs[ 0 ], cb = combo[ cbSig( u ) ] || {}, started = x.t && x.t * 1000 < Date.now(), part = u.legs.some( function ( l ) { return ! bcCode( l ); } ),
			h = '<li class="bns-it bns-bb"><div class="bns-top"><div class="bns-ev">' + ( x.u ? '<a href="' + esc( x.u ) + '">' + esc( x.m ) + '</a>' : '<span>' + esc( x.m ) + '</span>' ) + '<small><span class="bns-bbt">Bet Builder</span> ' + u.legs.length + ' selezioni sulla stessa partita' + ( started ? ' · <em>iniziata</em>' : '' ) + '</small></div></div><ul class="bns-bbl">';
		var inc = incompatibili( u.legs ), red = inc.tutti ? {} : ridondanti( u.legs );
		if ( inc.tutti ) {
			h = h.replace( '<ul class="bns-bbl">', '<p class="bns-bbx">Gli esiti selezionati sono incompatibili: togline uno.</p><ul class="bns-bbl">' );
		}
		u.legs.forEach( function ( l, k ) {
			var ko = inc.con[ k ];
			h += '<li' + ( red[ k ] ? ' class="is-red"' : ( ko ? ' class="is-ko"' : '' ) ) + '><b>' + ( ko || red[ k ] ? '<i class="bns-bbi" aria-hidden="true">!</i>' : '' ) + esc( l.es ) + ( red[ k ] ? '<small>Già contenuta nelle altre selezioni: non cambia la vincita, puoi toglierla.</small>' : ( ko ? '<small>Incompatibile con ' + esc( ko.join( ', ' ) ) + '.</small>' : '' ) ) + '</b><span>' + fmt( eff( l ).q ) + '</span><button type="button" class="bns-rm" data-i="' + u.idx[ k ] + '" aria-label="Togli ' + esc( l.es ) + '">×</button></li>';
		} );
		h += '</ul>';
		if ( cb.busy ) {
			return h + '<div class="bns-go is-off"><span class="bns-bk">Quota stimata</span><strong>…</strong></div></li>';
		}
		if ( inc.tutti ) {
			return h + '</li>'; // 0.9.208: l'avviso e' gia' in cima
		}
		if ( cb.p === 0 ) {
			return h + '<small class="bns-fuori">Queste selezioni non possono vincere insieme: togline una.</small></li>';
		}
		h += '<div class="bns-go is-off"><span class="bns-bk">' + ( cb.q ? 'Quota stimata' : 'Quota come multipla' ) + '</span><strong>' + fmt( unitQ( u ) ) + '</strong></div>';
		return h + '<small class="bns-bbn">' + ( cb.q
			? 'Stima di Betnero dalle quote dei risultati esatti' + ( /[:.][TP]/.test( cbSig( u ) ) ? ' e del primo tempo' : '' ) + ', con il margine che i bookmaker applicano di solito ai Bet Builder' + ( part ? ' (le selezioni di altri mercati sono moltiplicate a parte)' : '' ) + ': ogni bookmaker calcola la sua quota del Bet Builder.'
			: 'Per queste selezioni non abbiamo una stima: la quota è quella di una multipla normale, il Bet Builder del bookmaker di solito paga meno.' ) + '</small></li>';
	}
	function render() {
		mark();
		popSync();
		if ( ! pill ) {
			return;
		}
		comboFetch();
		var us = units(), n = us.length, rows = n > 1 ? rank() : [], c = cur( rows ), tot = c ? c.t : total();
		pill.hidden = ! n;
		pill.innerHTML = '<span class="bns-n">' + n + '</span> Schedina <strong>' + fmt( tot ) + '</strong>';
		pill.setAttribute( 'aria-label', 'Apri la schedina: ' + n + ( 1 === n ? ' evento' : ' eventi' ) + ', quota ' + fmt( tot ) );
		if ( ! list.length ) {
			open( false );
			return;
		}
		var stake = drawer.querySelector( '.bns-stake' ), sv = stake ? stake.value : '10', h = '', dc = drawer.querySelector( '.bns-conti' );
		contiOpen = !! ( dc && dc.open );
		var dk = drawer.querySelector( '.bns-cop' );
		copOpen = !! ( dk && dk.open );
		var dbc = drawer.querySelector( '.bns-bc' );
		bcOpen = dbc ? dbc.open : bcOpen;
		// 0.9.157: nuovo aspetto; sotto ogni quota il pulsante verso il bookmaker che la offre
		h += '<div class="bns-panel"><div class="bns-h"><strong>La tua schedina</strong><span class="bns-c">' + n + ( 1 === n ? ' evento' : ' eventi' ) + '</span><button type="button" class="bns-clear" aria-label="Svuota la schedina" title="Svuota la schedina"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg></button><button type="button" class="bns-x" aria-label="Chiudi">×</button></div><div class="bns-body"><ul class="bns-list">';
		us.forEach( function ( u ) {
			var x = u.legs[ 0 ], i = u.idx[ 0 ];
			if ( u.legs.length > 1 ) {
				h += bbHtml( u );
				return;
			}
			var o = ( window.bnsBooks || {} )[ x.b ];
			if ( o && ! x.g ) { // 0.9.164: esiti senza link (salvati prima della 0.9.157): link e logo dal nome del bookmaker
				x.g = o.g;
				x.gb = o.gb;
				x.l = x.l || o.l;
			}
			var started = x.t && x.t * 1000 < Date.now(), y = eff( x ), alta = started ? null : piuAlta( x, y.q ), was = x.bo && x.mg > 1 ? '<s>' + fmt( x.mg ) + '</s> ' : '', bk = y.l ? '<img src="' + esc( y.l ) + '" alt="' + esc( y.b ) + '" loading="lazy">' : '<b>' + esc( y.b ) + '</b>';
			h += '<li class="bns-it"><div class="bns-top"><div class="bns-ev">' + ( x.u ? '<a href="' + esc( x.u ) + '">' + esc( x.m ) + '</a>' : '<span>' + esc( x.m ) + '</span>' ) + '<small>' + ( x.bo ? '<span class="bns-boost">Maggiorata</span> ' : 'Esito ' ) + '<b>' + esc( x.es ) + '</b>' + ( started ? ' · <em>iniziata</em>' : '' ) + ( alta && c && alta.b === c.k ? '' : bkNote( x, c, y ) ) + '</small></div><button type="button" class="bns-rm" data-i="' + i + '" aria-label="Togli ' + esc( x.m ) + '">×</button></div>';
			h += y.g && ! started
				? '<a class="bns-go" href="' + esc( y.g ) + '" rel="nofollow sponsored noopener"' + ( y.gb ? ' target="_blank"' : '' ) + ' title="Vai su ' + esc( y.b ) + '"><span class="bns-bk">' + bk + '</span><strong>' + was + fmt( y.q ) + '</strong><span class="bns-cta">Vai al sito</span></a>'
				: '<div class="bns-go is-off"><span class="bns-bk">' + ( y.b ? bk : '' ) + '</span><strong>' + was + fmt( y.q ) + '</strong></div>';
			if ( alta ) {
				h += '<button type="button" class="bns-alta" data-i="' + i + '">Più alta: <b>' + fmt( alta.q ) + '</b> su ' + esc( alta.b ) + ' · usa questa</button>';
			}
			if ( y.fuori ) {
				h += '<small class="bns-fuori">' + 'Gli altri bookmaker non hanno questa quota: mostriamo la migliore tra i tuoi conti.' + '</small>';
			}
			h += '</li>';
		} );
		h += '</ul>' + rankHtml( rows, c ) + contiHtml() + bcHtml( c, rows ) + copHtml() + shareHtml() + '<p class="bns-note">Le quote si aggiornano ogni 10 minuti.</p></div>';
		var inp = '<span class="bns-in"><input class="bns-stake" type="number" min="1" step="1" inputmode="decimal" value="' + esc( sv ) + '" aria-label="Puntata in euro"><i>€</i></span>';
		if ( c ) { // 0.9.209: vincita e pulsante del bookmaker scelto
			h += '<div class="bns-foot"><div class="bns-tot"><span>Vincita su ' + esc( c.k ) + '<small>quota ' + fmt( c.t ) + ( c.p ? ' + bonus ' + pcx( c.p ) : '' ) + '</small></span><strong class="bns-win" data-t="' + c.t + '" data-p="' + c.p + '"></strong></div>';
			h += '<div class="bns-row bns-pr"><span>Puntata</span>' + inp + ( c.o.g ? '<a class="bns-play" href="' + esc( c.o.g ) + '" rel="nofollow sponsored noopener"' + ( c.o.gb ? ' target="_blank"' : '' ) + '>Vai su ' + esc( c.k ) + ' ›</a>' : '' ) + '</div>';
		} else {
			h += '<div class="bns-foot"><div class="bns-tot"><span>Quota totale</span><strong>' + fmt( tot ) + '</strong></div>';
			h += '<label class="bns-row"><span>Puntata</span>' + inp + '</label>';
			h += '<div class="bns-row bns-wr"><span>Vincita potenziale</span><strong class="bns-win"></strong></div>';
		}
		if ( list.some( function ( x ) { return x.bo; } ) ) { // 0.9.174: trasparenza sulle quote maggiorate
			h += '<p class="bns-fbx">' + ( realTotal() ? '<span class="bns-fb"></span>' : '' ) + '<small>Sulle quote maggiorate la parte in più di solito si incassa in Fun Bonus, da rigiocare: controlla le condizioni del bookmaker.</small></p>';
		}
		h += '<p class="bns-adm">18+ | Gioca responsabilmente | Solo bookmaker con licenza ADM</p></div></div>';
		var was = ! drawer.hidden, sb = drawer.querySelector( '.bns-body' ), st = sb ? sb.scrollTop : 0;
		drawer.innerHTML = h;
		win();
		drawer.hidden = ! was;
		sb = drawer.querySelector( '.bns-body' );
		if ( sb ) { // 0.9.207 (Andrea): la schedina resta dov'era a ogni aggiornamento
			sb.scrollTop = st;
			var bx = bcScroll && drawer.querySelector( '.bns-bc' );
			if ( bx ) { // Bet-Check appena calcolato: si parte dal suo inizio
				sb.scrollTop += bx.getBoundingClientRect().top - sb.getBoundingClientRect().top - 8;
			}
		}
		bcScroll = false;
	}

	/* il pulsante resta sopra la barra del menu da telefono e sopra la barra dell'offerta */
	function place() {
		if ( ! pill ) {
			return;
		}
		var off = 16;
		document.querySelectorAll( '.bn-mbar, .bnb-bar.bnb-open' ).forEach( function ( el ) {
			var r = el.getBoundingClientRect();
			if ( r.height && r.top < window.innerHeight ) {
				off = Math.max( off, window.innerHeight - r.top + 12 );
			}
		} );
		pill.style.bottom = off + 'px';
	}

	function start() {
		build();
		render();
		if ( fromUrl() ) { // 0.9.220 (Carmelo): niente piu' riapertura automatica tra le pagine, con Velox arrivava al primo movimento del mouse e la pagina si stringeva
			open( true );
		}
		place();
		window.addEventListener( 'resize', place );
		window.addEventListener( 'resize', sideSync );
		window.addEventListener( 'scroll', place, { passive: true } );
		setInterval( place, 1500 ); // la barra dell'offerta compare dopo qualche secondo
		// le tabelle si ricaricano via REST: rimetto le spunte sui pulsanti nuovi
		new MutationObserver( function () {
			clearTimeout( start.t );
			start.t = setTimeout( mark, 50 );
		} ).observe( document.body, { childList: true, subtree: true } );
		// schedina cambiata in un'altra scheda del browser
		window.addEventListener( 'storage', function ( e ) {
			if ( KC === e.key ) {
				conti = loadConti();
				render();
			}
			if ( KEY === e.key ) {
				list = load();
				render();
			}
		} );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();

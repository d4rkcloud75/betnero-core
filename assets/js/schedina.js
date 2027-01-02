/* Betnero Core 0.9.125: schedina salvata nel browser (localStorage), uguale su tutte le pagine. */
( function () {
	var sugBusy = '', sugNo = '', KEY = 'bn_schedina', MAX = 30, list = load(), pill, drawer, KC = 'bn_conti', conti = loadConti(), combo = {}, bc = null, bcSig = '', bcBusy = false, bcScroll = false, cop = { s: '', w: '', q: '', o: '' }, sel = '', allBk = false,
		KB = 'bn_bb', bb = loadBb(), tab = 's', stakeS = '10', undo = null, det = {}, offerte = {}, top, KM = 'bn_multipla', me = { n: 3, p: 'equilibrata', l: null, busy: false, no: '' }, creata = loadMe(); // 0.9.243: Bet Builder, puntata della schedina, ultima modifica da annullare, fisarmoniche aperte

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
	/* 0.9.278 (Andrea): multipla equilibrata. $creata = l'ultima combinazione creata dal sito, con le scelte fatte */
	function loadMe() {
		try {
			return JSON.parse( localStorage.getItem( KM ) || 'null' );
		} catch ( e ) {
			return null;
		}
	}
	function meSig( l ) {
		return l.map( function ( x ) { return x.ev + ':' + x.es; } ).join();
	}
	function meLeghe() {
		return ( window.bnsMulti || {} ).l || [];
	}
	function meNome( l ) {
		return ( meLeghe().filter( function ( x ) { return x[ 0 ] === l; } )[ 0 ] || [] )[ 1 ] || '';
	}
	function meForm() {
		if ( ! window.bnsMulti ) {
			return '';
		}
		if ( null === me.l ) { // nella pagina di un campionato (o di una sua partita) e' gia' scelto quello
			var m = /\/calcio\/([a-z0-9-]+)/.exec( location.pathname );
			me.l = m && meNome( m[ 1 ] ) ? m[ 1 ] : '';
		}
		var scelta = function ( k, v, t ) {
			return '<button type="button" data-az="me" data-k="' + k + '" data-v="' + v + '" aria-pressed="' + ( String( me[ k ] ) === String( v ) ) + '">' + t + '</button>';
		}, eq = 'equilibrata' === me.p;
		return '<div class="bns-me"><h4>Crea una multipla equilibrata</h4>'
			+ '<div class="bns-mer" role="group" aria-label="Eventi"><span>Eventi</span><div>' + [ 2, 3, 4 ].map( function ( n ) { return scelta( 'n', n, n ); } ).join( '' ) + '</div></div>'
			+ '<div class="bns-mer" role="group" aria-label="Profilo"><span>Profilo</span><div>' + scelta( 'p', 'prudente', 'Prudente' ) + scelta( 'p', 'equilibrata', 'Equilibrata' ) + '</div></div>'
			+ '<label class="bns-mer"><span>Campionato</span><select data-me="l"><option value="">Tutti</option>' + meLeghe().map( function ( l ) { return '<option value="' + esc( l[ 0 ] ) + '"' + ( l[ 0 ] === me.l ? ' selected' : '' ) + '>' + esc( l[ 1 ] ) + '</option>'; } ).join( '' ) + '</select></label>'
			+ '<p class="bns-mep">' + ( eq ? 'Equilibrata: probabilità stimata della multipla <b>tra 8% e 30%</b>' : 'Prudente: probabilità stimata della multipla <b>dal 30% in su</b>' ) + ', come nel Bet-Check.</p>'
			+ ( me.no ? '<p class="bns-mef" role="alert">' + esc( me.no ) + '</p>' : '' )
			+ '<button type="button" class="bns-meg" data-az="genera"' + ( me.busy ? ' disabled' : '' ) + '>' + ( me.busy ? 'Cerco le partite…' : 'Genera combinazione' ) + '</button>'
			+ '<p class="bns-note">Partite ' + ( me.l ? 'di ' + esc( meNome( me.l ) ) + ' dei prossimi 7' : 'dei prossimi 3' ) + ' giorni, scelte in base a quota e probabilità stimata. È una simulazione, non un pronostico.</p></div>';
	}
	function meCreata() {
		return creata && list.length && creata.s === meSig( list ) ? creata : null;
	}
	function meAncora() { // sotto le partite, finche' la combinazione resta quella creata
		return meCreata() ? '<div class="bns-mex"><button type="button" data-az="rigenera"' + ( me.busy ? ' disabled' : '' ) + '>↻ Rigenera altre partite</button>' + ( me.no ? '<p role="alert">' + esc( me.no ) + '</p>' : '' )
			+ '<p class="bns-note">Combinazione creata in automatico da quote e probabilità stimata. È una simulazione, non un pronostico.</p></div>' : '';
	}
	function meGenera( o, x ) {
		if ( me.busy ) {
			return;
		}
		var prima = meSig( list ), u = window.bnsMulti.u;
		me.busy = true;
		me.no = '';
		render();
		fetch( u + ( u.indexOf( '?' ) > -1 ? '&' : '?' ) + 'n=' + o.n + '&p=' + o.p + '&l=' + encodeURIComponent( o.l ) + '&x=' + x )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw r;
				}
				return r.json();
			} )
			.then( function ( j ) {
				if ( prima !== meSig( list ) ) { // nel frattempo la schedina e' cambiata: non si tocca
					return;
				}
				var l = j.e.map( function ( e ) {
					var b = libro( e.b );
					return { ev: String( e.ev ), es: e.es, q: e.q, b: e.b, a: e.a, m: e.m, u: e.u, t: e.t, g: b.g || '', gb: b.gb || 0, l: b.l || '' };
				} );
				if ( ! l.length ) {
					me.no = 'Non ci sono abbastanza partite per questa combinazione. Prova con meno eventi o con un altro profilo o campionato.';
				} else if ( prima === meSig( l ) ) {
					me.no = 'Per ora non ci sono altre combinazioni con queste scelte.';
				} else {
					creata = { s: meSig( l ), n: o.n, p: o.p, l: o.l, f: j.f };
					try {
						localStorage.setItem( KM, JSON.stringify( creata ) );
					} catch ( e ) {}
					fai( 'Combinazione creata', function () { list = l; } );
				}
			} )
			.catch( function () { me.no = 'Non riesco a creare la combinazione. Riprova tra poco.'; } )
			.then( function () {
				me.busy = false;
				render();
				var f = drawer.querySelector( '[data-az="rigenera"], [data-az="genera"]' );
				if ( f && ! drawer.hidden && 's' === tab ) {
					f.focus( { preventScroll: true } );
				}
				if ( ! x && ! me.no ) {
					drawer.querySelector( '.bns-body' ).scrollTop = 0;
				}
			} );
	}
	function save() {
		me.no = '';
		try {
			localStorage.setItem( KEY, JSON.stringify( list ) );
			localStorage.setItem( KB, JSON.stringify( bb ) );
		} catch ( e ) {}
		render();
	}
	function fmt( n ) {
		return n.toLocaleString( 'it-IT', { minimumFractionDigits: 2, maximumFractionDigits: 2 } );
	}
	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML.replace( /"/g, '&quot;' ); // anche negli attributi
	}
	/* 0.9.197: esiti raggruppati per partita (la schedina, o quelli di $l) */
	function units( l ) {
		var u = [], m = {};
		( l || list ).forEach( function ( x, i ) {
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
	// 0.9.243: piu' esiti della stessa partita in schedina: non si moltiplicano, vanno nel Bet Builder
	function doppi() {
		return units().length < list.length;
	}
	function total() {
		return list.reduce( function ( t, x ) { return t * eff( x ).q; }, 1 );
	}
	// 0.9.174: quota totale con le quote normali al posto delle maggiorate (0 se una maggiorata non ha la quota normale)
	function realTotal() {
		return list.reduce( function ( t, x ) { return t * ( x.bo ? ( x.mg > 1 ? x.mg : 0 ) : eff( x ).q ); }, 1 );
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
		return c ? g[ c ] || c.replace( /^(T?)[OU]/, '$1uo' ).replace( /^T[1X2]$/, 'T1x2' ).replace( /^([HA])[OU]/, '$1uo' ).replace( /^([HA]?)M.*/, '$1M' ).replace( /^([RP]).*/, '$1' ) : String( es ).split( ':' )[ 0 ];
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
		if ( b.dataset.g && b.closest( '.bnr' ) ) { // 0.9.291 (Carmelo): nel Radar il "+" apre il popup, per scegliere tra schedina e Bet Builder
			popOpen( b, b );
			return;
		}
		aggiungi( b.dataset, b.dataset );
		save();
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
		var b = pop && pop.querySelector( '.bnqp-add:not(.bbs-piu)' );
		if ( b ) {
			var on = inSch( popBtn.dataset, popC ) > -1;
			b.classList.toggle( 'is-sel', on );
			b.textContent = on ? '✓ In schedina · togli' : ( findEs( popBtn.dataset.ev, popBtn.dataset.es ) > -1 ? 'Usa questa quota in schedina' : '+ Aggiungi alla schedina' );
		}
	}
	function dt( t, ora ) {
		var d = new Date( t * 1000 ), p = function ( n ) { return ( n < 10 ? '0' : '' ) + n; };
		return p( d.getDate() ) + '/' + p( d.getMonth() + 1 ) + ( ora ? ', ' + p( d.getHours() ) + ':' + p( d.getMinutes() ) : '' );
	}
	function trend( pts, q, b, media, n ) { // 0.9.249: quota ferma = una riga, e il grafico con la media dei bookmaker se quella si e' mossa
		var box = pop && pop.querySelector( '.bnqp-tr' );
		if ( ! box ) {
			return;
		}
		if ( ! pts || ! pts.length ) {
			box.innerHTML = '<h4>Andamento della quota</h4><p>Per questa quota non abbiamo ancora lo storico.</p>';
			return;
		}
		var ferma = pts.length < 2 && ( ! q || Math.abs( q - pts[ 0 ][ 1 ] ) < 0.005 ) ? '<p class="bnqp-fe">Su ' + esc( b ) + ' la quota è ferma a <b>' + fmt( pts[ 0 ][ 1 ] ) + '</b> dal ' + dt( pts[ 0 ][ 0 ] ) + '.</p>' : '';
		if ( ferma && ! media ) {
			box.innerHTML = '<h4>Andamento della quota</h4>' + ferma;
			return;
		}
		if ( ferma ) {
			pts = media;
			q = 0;
		}
		var now = Math.floor( Date.now() / 1000 ), s = pts.concat( [ [ Math.max( now, pts[ pts.length - 1 ][ 0 ] ), q || pts[ pts.length - 1 ][ 1 ] ] ] ), hi = s[ 0 ], lo = s[ 0 ];
		s.forEach( function ( x ) {
			hi = x[ 1 ] > hi[ 1 ] ? x : hi;
			lo = x[ 1 ] < lo[ 1 ] ? x : lo;
		} );
		var W = 340, H = 120, L = 34, T = 8, B = 20, t0 = s[ 0 ][ 0 ], t1 = Math.max( s[ s.length - 1 ][ 0 ], t0 + 1 ), pad = Math.max( ( hi[ 1 ] - lo[ 1 ] ) * 0.15, 0.02 ), y0 = lo[ 1 ] - pad, y1 = hi[ 1 ] + pad;
		var X = function ( t ) { return L + ( t - t0 ) / ( t1 - t0 ) * ( W - L - 4 ); }, Y = function ( v ) { return T + ( y1 - v ) / ( y1 - y0 ) * ( H - T - B ); }, d = '';
		s.forEach( function ( x, i ) { // la quota resta uguale fino alla variazione successiva; 0.9.249 (Carmelo): gradini arrotondati, ognuno nel suo spazio
			var c = X( x[ 0 ] ), y = Y( x[ 1 ] ), v = i && Y( s[ i - 1 ][ 1 ] ), l = i && Math.min( 14, ( c - X( s[ i - 1 ][ 0 ] ) ) / 2 ), r = s[ i + 1 ] ? Math.min( 14, ( X( s[ i + 1 ][ 0 ] ) - c ) / 2 ) : 0;
			x.px = i ? c + r : c; // dove la curva arriva davvero a questa quota
			d += i ? 'L' + [ c - l, v ] + 'C' + [ c, v, c, y, c + r, y ] : 'M' + [ c, y ];
		} );
		var g = '';
		( hi[ 1 ] - lo[ 1 ] < 0.05 ? [ hi[ 1 ], lo[ 1 ] ] : [ hi[ 1 ], ( hi[ 1 ] + lo[ 1 ] ) / 2, lo[ 1 ] ] ).forEach( function ( v ) { // 0.9.250: pochi centesimi, la linea di mezzo ripeterebbe lo stesso numero
			g += '<line x1="' + L + '" x2="' + W + '" y1="' + Y( v ).toFixed( 1 ) + '" y2="' + Y( v ).toFixed( 1 ) + '" stroke="#E6E9EF"/><text x="' + ( L - 8 ) + '" y="' + ( Y( v ) + 4 ).toFixed( 1 ) + '" text-anchor="end" font-size="10" fill="#5D6676">' + fmt( v ) + '</text>';
		} );
		g += '<text x="' + L + '" y="' + ( H - 4 ) + '" font-size="10" fill="#5D6676">' + dt( t0 ) + '</text><text x="' + W + '" y="' + ( H - 4 ) + '" text-anchor="end" font-size="10" fill="#5D6676">oggi</text>';
		var last = s[ s.length - 1 ], dot = function ( x, c ) { return '<circle cx="' + x.px.toFixed( 1 ) + '" cy="' + Y( x[ 1 ] ).toFixed( 1 ) + '" r="4" fill="' + c + '" stroke="#fff" stroke-width="1.5"/>'; }, tile = function ( k, x, c ) { return '<div class="' + c + '"><small>' + k + '</small><strong>' + fmt( x[ 1 ] ) + '</strong><span>' + dt( x[ 0 ], 1 ) + '</span></div>'; };
		box.innerHTML = ( ferma ? '<h4>Andamento medio<small>' + n + ' bookmaker, dal ' + dt( t0 ) + '</small></h4>' + ferma : '<h4>Andamento della quota<small>dal ' + dt( t0 ) + '</small></h4>' )
			+ '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Quota da ' + fmt( s[ 0 ][ 1 ] ) + ' a ' + fmt( last[ 1 ] ) + '">' + g
			+ '<defs><linearGradient id="bnqp-sf" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#036AA9" stop-opacity=".28"/><stop offset="1" stop-color="#036AA9" stop-opacity=".02"/></linearGradient></defs>'
			+ '<path d="' + d + 'V' + ( H - B ) + 'H' + L + 'Z" fill="url(#bnqp-sf)"/><path d="' + d + '" fill="none" stroke="#036AA9" stroke-width="2.5" stroke-linejoin="round"/>'
			+ dot( last, '#036AA9' ) + dot( hi, '#13834A' ) + dot( lo, '#E08A00' ) + '</svg>' // stessi colori dei riquadri sotto
			+ '<div class="bnqp-ti">' + tile( 'Apertura', s[ 0 ], 'is-ap' ) + tile( 'Più alta', hi, 'is-hi' ) + tile( 'Più bassa', lo, 'is-lo' ) + '</div>';
	}
	function popOpen( a, b ) {
		popClose();
		var d = b.dataset, c = a.dataset.b ? a.dataset : d, q = parseFloat( c.q ), es = nome( d ), t = parseInt( d.t, 10 );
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
			+ '<a class="bnqp-go" href="' + esc( a.href || d.g ) + '" rel="nofollow sponsored noopener"' + ( ( a.href ? a.target : d.gb ) ? ' target="_blank"' : '' ) + '>' + ( c.l ? '<img src="' + esc( c.l ) + '" alt="">' : '' ) + '<span>Vai su ' + esc( c.b ) + '</span>›</a>'
			+ ( altaA ? '<button type="button" class="bns-alta">Più alta: <b>' + fmt( alta.q ) + '</b> su ' + esc( alta.b ) + ' · usa questa</button>' : '' )
			+ popBb( d, c )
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
			} else if ( e.target.closest( '.bbs-piu' ) || e.target.closest( '.bbs-menu button' ) ) {
				var m = pop.querySelector( '.bbs-menu' ), sc = e.target.closest( '.bbs-menu button' ), k = pop.querySelector( '.bbs-piu' );
				if ( m && ! sc ) { // ci sono gia' dei Bet Builder: prima si sceglie dove
					m.hidden = ! m.hidden;
					k.setAttribute( 'aria-expanded', m.hidden ? 'false' : 'true' );
					if ( ! m.hidden ) {
						menuQ();
						m.scrollIntoView( { block: 'nearest' } );
						m.querySelector( 'button:not(:disabled)' ).focus( { preventScroll: true } );
					}
					return;
				}
				var p = popLeg();
				popClose();
				piuBB( p, sc ? sc.dataset.i : 0 );
			} else if ( e.target.closest( '.bnqp-add' ) ) {
				var via = inSch( popBtn.dataset, popC ) > -1;
				fai( nome( popBtn.dataset ) + ( via ? ' tolto dalla schedina' : ' aggiunto alla schedina' ), function () { aggiungi( popBtn.dataset, popC ); } ); // stesso giro del "+": aggiunge, toglie o cambia esito
				popClose(); // 0.9.223 (Carmelo): fatto il tocco, il popup si chiude
				if ( ! via ) {
					tab = 's';
					render();
					if ( window.matchMedia( '(min-width: 1280px)' ).matches ) { // sotto, il pannello coprirebbe le quote
						open( true );
					}
				}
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
			.then( function ( j ) { if ( pop === mine ) { trend( j && j.p, q, c.b, j && j.m, j && j.n ); } } )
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
			if ( b.parentNode.parentNode.classList.contains( 'bnm-out' ) ) { // 0.9.243: nella tabella dei mercati si segna la quota scelta, con il numero del suo Bet Builder
				b.closest( '.bnm-tr' ).querySelectorAll( 'a.bnm-odd[data-b]' ).forEach( function ( a ) {
					var o = bb.op.filter( function ( x ) { return x.b === a.dataset.b && x.legs.some( function ( l ) { return stesso( l, b.dataset ); } ); } );
					a.classList.toggle( 'is-mia', !! o.length || ( on && list.some( function ( x ) { return stesso( x, b.dataset ) && x.b === a.dataset.b; } ) ) );
					if ( o.length && bb.op.filter( function ( x ) { return x.b === a.dataset.b; } ).length > 1 ) {
						a.dataset.n = o.map( function ( x ) { return x.n; } ).join( '·' );
					} else {
						delete a.dataset.n;
					}
				} );
			}
		} );
	}

	function build() { // 0.9.322 (Carmelo): il pulsante si vede sempre, anche a schedina vuota
		pill = document.createElement( 'button' );
		pill.type = 'button';
		pill.className = 'bns-pill';
		pill.addEventListener( 'click', function () { open( true ); } );
		drawer = document.createElement( 'div' );
		drawer.className = 'bns-drawer';
		drawer.hidden = true;
		drawer.setAttribute( 'role', 'dialog' );
		drawer.setAttribute( 'aria-label', 'La tua schedina' );
		drawer.addEventListener( 'click', function ( e ) {
			var t = e.target, z = t.closest( '[data-az]' );
			if ( z ) {
				AZ[ z.dataset.az ]( z.dataset );
			} else if ( t === drawer || t.closest( '.bns-x' ) ) {
				open( false );
			} else if ( t.closest( '.bns-rm' ) ) {
				var ri = parseInt( t.closest( '.bns-rm' ).dataset.i, 10 );
				fai( nome( list[ ri ] ) + ' tolto', function () { list.splice( ri, 1 ); } );
			} else if ( t.closest( '.bns-alta' ) ) { // 0.9.231: passa alla quota piu' alta
				var xa = list[ parseInt( t.closest( '.bns-alta' ).dataset.i, 10 ) ], al = piuAlta( xa, eff( xa ).q );
				if ( al ) {
					cambiaLibro( xa, al.b, al.q );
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
				var qui = [].map.call( t.closest( '.bns-conti' ).querySelectorAll( '.bns-ct' ), function ( b ) { return b.dataset.k; } ); // nel Bet Builder solo i suoi bookmaker
				conti = conti.filter( function ( k ) { return qui.indexOf( k ) < 0; } );
				try {
					localStorage.setItem( KC, JSON.stringify( conti ) );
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
				det.bc = true;
				betCheck();
			} else if ( t.closest( '.bns-bcx' ) ) { // 0.9.207: chiude il Bet-Check
				bc = null;
				bcSig = '';
				render();
			} else if ( t.closest( '.bns-bcsw' ) ) {
				swapAlt( t.closest( '.bns-bcsw' ).dataset.ev );
			} else if ( t.closest( '.bns-shc' ) ) {
				copyLink( t.closest( '.bns-shc' ) );
			}
		} );
		drawer.addEventListener( 'toggle', function ( e ) {
			var k = e.target.dataset.det;
			if ( k && !! det[ k ] !== e.target.open ) {
				det[ k ] = e.target.open;
				if ( 'b' === k[ 0 ] && 'bc' !== k && e.target.open ) { // il dettaglio del Bet-Check di un Bet Builder si calcola all'apertura
					render();
				}
			}
		}, true );
		drawer.addEventListener( 'input', function ( e ) {
			if ( e.target.dataset.st ) {
				trova( e.target.dataset.st ).st = e.target.value;
				try {
					localStorage.setItem( KB, JSON.stringify( bb ) );
				} catch ( err ) {}
				drawer.querySelectorAll( '[data-w="' + e.target.dataset.st + '"]' ).forEach( function ( w ) { w.textContent = fmt( num( e.target.value ) * w.dataset.q ) + ' €'; } );
			} else if ( e.target.dataset.of ) {
				offerte[ e.target.dataset.of ] = e.target.value;
				var g = e.target.closest( '.bbs-ver' ).querySelector( '.bbs-giu' );
				g.innerHTML = giudizio( e.target.value, +g.dataset.q, g.dataset.b );
			} else if ( e.target.classList.contains( 'bns-stake' ) ) {
				stakeS = e.target.value;
				win();
			} else if ( e.target.dataset.cop ) {
				cop[ e.target.dataset.cop ] = e.target.value;
				copCalc();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! drawer.hidden && ! pop && ! document.querySelector( '.bbs-guida[open]' ) && ! chiudiScelta() ) {
				open( false );
			}
			// 0.9.259: da telefono il pannello copre la pagina, Tab resta dentro
			if ( 'Tab' === e.key && drawer.hasAttribute( 'aria-modal' ) && ! pop && ! document.querySelector( '.bbs-guida[open]' ) ) {
				var f = [].filter.call( drawer.querySelectorAll( 'a[href],button:not([disabled]),input,summary' ), function ( x ) {
						var d = x.closest( 'details:not([open])' );
						return x.getClientRects().length && ( ! d || ( x.parentNode === d && 'SUMMARY' === x.tagName && ! d.parentNode.closest( 'details:not([open])' ) ) );
					} ), u = f[ f.length - 1 ], a = document.activeElement;
				if ( f.length && ( ! drawer.contains( a ) || a === ( e.shiftKey ? f[ 0 ] : u ) ) ) {
					e.preventDefault();
					( e.shiftKey ? u : f[ 0 ] ).focus();
				}
			}
		} );
		drawer.addEventListener( 'change', function ( e ) {
			if ( e.target.dataset.me ) {
				me.l = e.target.value;
				me.no = '';
				render();
				drawer.querySelector( '[data-me]' ).focus();
			}
		} );
		document.body.appendChild( pill );
		top = document.querySelector( '.bns-apri' ); // nella testata, dal tema
		if ( top ) {
			top.addEventListener( 'click', apriTop );
		}
		document.body.appendChild( drawer );
	}
	/* 0.9.178: su schermi larghi il cassetto e' una colonna laterale: la pagina resta usabile e la colonna resta aperta tra le pagine */
	function side() { // 0.9.205: da 641px in su la pagina resta scorrevole anche a schedina aperta (Andrea)
		return !! ( window.matchMedia && window.matchMedia( '(min-width: 641px)' ).matches );
	}
	function sideSync() {
		var sd = side() && ! drawer.hidden;
		drawer[ drawer.hidden || sd ? 'removeAttribute' : 'setAttribute' ]( 'aria-modal', 'true' );
		document.documentElement.classList.toggle( 'bns-lock', ! drawer.hidden && ! sd );
		document.documentElement.classList.toggle( 'bns-col', sd );
	}
	function apriTop() { // dalla testata si apre sempre la schedina, anche vuota
		tab = 's';
		render();
		open( true );
		if ( 's' !== tab ) {
			AZ.tab( { k: 's' } );
		}
	}
	var moti = [];
	function open( on, quiet ) {
		var was = ! drawer.hidden;
		if ( on && ! was && ! ( 's' === tab ? list : bb.op ).length && ( list.length || bb.op.length ) ) { // si apre sul tab che ha qualcosa
			tab = list.length ? 's' : 'b';
			render();
		}
		drawer.hidden = ! on;
		sideSync();
		if ( quiet || was === ! drawer.hidden ) {
			return;
		}
		scorri();
		if ( ! drawer.hidden ) {
			var x = drawer.querySelector( '.bns-x' );
			if ( x ) {
				x.focus( { preventScroll: true } );
			}
		} else {
			pill.focus();
		}
	}
	// 0.9.292 (Carmelo): il pannello entra ed esce scorrendo, da destra o dal basso sul telefono. In chiusura e' gia' "hidden": .is-via lo tiene a vista fino alla fine.
	function scorri() {
		var via = drawer.hidden, o = { duration: via ? 200 : 260, easing: via ? 'ease-in' : 'cubic-bezier(.2,.8,.2,1)', fill: 'both' }, f = function ( el, k ) { return el.animate( via ? k.reverse() : k, o ); };
		moti.forEach( function ( a ) { a.cancel(); } );
		moti = [];
		drawer.classList.remove( 'is-via' );
		if ( ! drawer.animate || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}
		drawer.classList.toggle( 'is-via', via );
		moti = side() ? [ f( drawer, [ { transform: 'translateX(100%)' }, { transform: 'none' } ] ) ]
			: [ f( drawer, [ { backgroundColor: 'transparent' }, { backgroundColor: getComputedStyle( drawer ).backgroundColor } ] ), f( drawer.querySelector( '.bns-panel' ), [ { transform: 'translateY(100%)' }, { transform: 'none' } ] ) ];
		moti[ 0 ].onfinish = function () {
			drawer.classList.remove( 'is-via' );
			moti.forEach( function ( a ) { a.cancel(); } );
		};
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
	// 0.9.257 (Andrea): dal regolamento di Eurobet, una sola partita oltre 7 giorni dalla giocata azzera il bonus multipla
	function oltre7( b, l ) {
		return 'Eurobet' === b && l.some( function ( x ) { return x.t * 1000 > Date.now() + 7 * 864e5; } );
	}
	function no7( b ) {
		return 'Niente bonus ' + b + ': una partita si gioca oltre 7 giorni da adesso';
	}
	function rank( l ) { // l: solo queste partite (Split-Slip); senza, tutta la schedina
		l = l || list;
		var books = window.bnsBooks || {}, rows = [];
		var tutti = esclusi().length >= Object.keys( books ).length;
		Object.keys( books ).forEach( function ( k ) {
			if ( ! tutti && conti.indexOf( k ) > -1 ) { // 0.9.207 (Andrea): i conti messi da parte non sono consigliati
				return;
			}
			var o = books[ k ], sc = o.s || [], t = 1, manca = 0, n = 0;
			l.forEach( function ( x ) {
				var q = bookQ( x, k );
				if ( q > 1 ) {
					t *= q;
					n += q >= ( o.mq || 1 ) ? 1 : 0;
				} else {
					manca++;
				}
			} );
			var p = manca || oltre7( k, l ) ? 0 : pctAt( sc, n );
			rows.push( { k: k, o: o, t: manca ? 0 : t, manca: manca, n: n, p: p, min: sc.length ? sc[ 0 ][ 0 ] : 0, w: manca ? 0 : t * ( 1 + p / 100 ) } );
		} );
		return rows.sort( function ( a, b ) { return b.w - a.w; } );
	}
	function cur( rows ) { // bookmaker scelto nella classifica (il primo, se l'utente non ne ha toccato un altro)
		if ( list.length < 2 ) {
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
			h = '<details class="bns-bc" data-det="rk"' + ( det.rk ? ' open' : '' ) + '><summary><strong>Confronta</strong><small>la vincita più alta è su ' + esc( ok[ 0 ].k ) + ': quota ' + fmt( ok[ 0 ].t ) + ( ok[ 0 ].p ? ' e bonus +' + pcx( ok[ 0 ].p ) : '' ) + '</small></summary><div class="bns-rk"><ol>'; // 0.9.243: a fisarmonica
		( allBk ? all : ok.slice( 0, 3 ) ).forEach( function ( r, i ) {
			var nm = r.o.l ? '<img src="' + esc( r.o.l ) + '" alt="' + esc( r.k ) + '" loading="lazy">' : '<b>' + esc( r.k ) + '</b>', tx, add = '';
			if ( ! r.t ) {
				tx = 'Non quota ' + ( 1 === r.manca ? 'una partita' : r.manca + ' partite' ) + ' della schedina';
			} else if ( r.p ) {
				tx = '<b>+' + pcx( r.p ) + '</b> con ' + r.n + ' eventi validi · <b data-t="' + r.t + '" data-p="' + r.p + '" data-b="1"></b>';
			} else if ( r.min && oltre7( r.k, list ) ) {
				tx = esc( no7( r.k ) );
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
		return h + '<p class="bns-note">Con la quota migliore di ogni partita, anche di bookmaker diversi, la quota sarebbe <b>' + fmt( total() ) + '</b>: si ottiene solo giocando le partite in singola. Il bonus segue le regole del bookmaker: gli eventi sotto la quota minima non contano.</p></div></details>';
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
	// 0.9.264 (Andrea): l'esito che da solo comprende tutti gli altri (3-0 con 1, Over 2,5 e No Goal); -1 se non c'e'
	function dominante( legs ) {
		var cs = legs.map( bcCode ), k = -1;
		if ( legs.length > 1 && cs.every( Boolean ) ) {
			cs.some( function ( c, i ) {
				k = cs.every( function ( o, j ) { return j === i || ! esiste( [ c ], o ); } ) ? i : -1;
				return k > -1;
			} );
		}
		return k;
	}
	function ridondanti( legs ) {
		var red = {}, k = dominante( legs );
		if ( k > -1 ) {
			legs.forEach( function ( l, i ) {
				if ( i !== k ) {
					red[ i ] = 1;
				}
			} );
			return red;
		}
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
	function sig() {
		return list.map( function ( x ) { return /^[^RHAMTP]/.test( bcCode( x ) ) ? x.ev + ':' + bcCode( x ) : ''; } ).filter( Boolean ).join( ',' ); // il Bet-Check non conosce risultati esatti, gol di una squadra, multigol e primo tempo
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
	// dalla probabilita' stimata: sopra 30% prudente, sopra 8% equilibrata, sotto ambiziosa
	function profilo( p ) {
		return p >= 0.3 ? 'Prudente' : ( p >= 0.08 ? 'Equilibrata' : 'Ambiziosa' );
	}
	function pc0( v ) {
		if ( v > 0 && v < 0.0005 ) { // 0.9.271: si leggeva "0%"
			return '&lt;0,1%';
		}
		return ( v * 100 ).toLocaleString( 'it-IT', { maximumFractionDigits: v < 0.1 ? 1 : 0 } ) + '%';
	}
	/* 0.9.270 (Andrea): Split-Slip. Multipla di almeno 10 partite, tutte con una probabilita', sotto il 5% in tutto: divisa in due
	   schedine di probabilita' simile su due bookmaker diversi, con meta' puntata l'una. Le vincite sono accanto a quella intera */
	function splitHtml( c, ok, prob ) {
		if ( ! c || ok.length < 10 || ok.length < list.length || prob >= 0.05 ) {
			return '';
		}
		var due = [ [], [] ], best = null;
		ok.slice().sort( function ( a, b ) { return b.r.p - a.r.p; } ).forEach( function ( o, i ) { due[ i % 4 % 3 ? 1 : 0 ].push( o ); } ); // A B B A
		var rk = due.map( function ( d ) { return rank( d.map( function ( o ) { return o.x; } ) ).filter( function ( r ) { return r.t; } ); } );
		rk[ 0 ].forEach( function ( a ) {
			rk[ 1 ].forEach( function ( b ) {
				if ( a.k !== b.k && ( ! best || a.w + b.w > best[ 0 ].w + best[ 1 ].w ) ) {
					best = [ a, b ];
				}
			} );
		} );
		if ( ! best ) {
			return '';
		}
		var p = due.map( function ( d ) { return d.reduce( function ( t, o ) { return t * o.r.p; }, 1 ); } ),
			euro = function ( w ) { return '<b data-t="' + w + '"></b>'; },
			riga = function ( t, pr, w ) { return '<li><span>' + t + '<small>probabilità ' + pc0( pr ) + '</small></span>' + w + '</li>'; };
		return '<section class="bns-sp"><h4>Split-Slip · Dividi la multipla</h4><p>Questa multipla da ' + ok.length + ' eventi è difficile da prendere: probabilità ' + pc0( prob ) + '. Divisa in 2 schedine da '
			+ ( due[ 0 ].length === due[ 1 ].length ? due[ 0 ].length : due[ 0 ].length + ' e ' + due[ 1 ].length ) + ' eventi, con metà puntata su ognuna, è più probabile incassare qualcosa, ma la vincita è molto più bassa.</p><ul class="bns-spv">'
			+ riga( 'Multipla intera · ' + esc( c.k ), prob, euro( c.w ) )
			+ riga( 'Almeno una delle due', 1 - ( 1 - p[ 0 ] ) * ( 1 - p[ 1 ] ), '<span>da ' + euro( Math.min( best[ 0 ].w, best[ 1 ].w ) / 2 ) + '</span>' )
			+ riga( 'Tutte e due', p[ 0 ] * p[ 1 ], euro( ( best[ 0 ].w + best[ 1 ].w ) / 2 ) ) + '</ul>'
			+ best.map( function ( r, i ) {
				return '<p class="bns-sps"><b>Schedina ' + 'AB'[ i ] + ' · ' + esc( r.k ) + ' (' + due[ i ].length + ' eventi)</b><small>Prob. ' + pc0( p[ i ] ) + ' · Quota ' + fmt( r.t ) + ( r.p ? ' (+' + pcx( r.p ) + ' bonus)' : ' (senza bonus)' ) + '</small></p>';
			} ).join( '' )
			+ '<details data-det="sp"' + ( det.sp ? ' open' : '' ) + '><summary>Vedi le 2 schedine divise</summary>' + best.map( function ( r, i ) {
				return '<h5>Schedina ' + 'AB'[ i ] + ' · ' + esc( r.k ) + '</h5><ol>' + due[ i ].map( function ( o ) {
					return '<li>' + esc( o.x.m ) + ': ' + esc( nome( o.x ) ) + ' <b>' + fmt( bookQ( o.x, r.k ) ) + '</b></li>';
				} ).join( '' ) + '</ol>' + ( r.o.g ? '<a class="bns-go" href="' + esc( r.o.g ) + '" rel="nofollow sponsored noopener"' + ( r.o.gb ? ' target="_blank"' : '' ) + '><span class="bns-bk">' + esc( r.k ) + '</span><span class="bns-cta">Vai al sito</span></a>' : '' );
			} ).join( '' ) + '</details></section>';
	}
	function bcHtml( c, rk ) { // 0.9.209: a fisarmonica, con i riquadri di sintesi
		var s = sig(), sub = 'controllo statistico della schedina', h = '', dt = function ( b ) {
			return '<details class="bns-bc" data-det="bc"' + ( det.bc ? ' open' : '' ) + '><summary><strong>Bet-Check</strong><small>' + sub + '</small></summary>' + b + '</details>';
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
		var rows = list.map( function ( x ) { return { x: x, r: bcCode( x ) ? bc[ x.ev ] : null }; } ),
			ok = rows.filter( function ( o ) { return o.r && o.r.p > 0; } ),
			skip = rows.length - ok.length, w = [], prob = 1;
		ok.forEach( function ( o ) { prob *= o.r.p; } );
		if ( ok.length ) {
			var T = c ? c.t : total(), okr = rk.filter( function ( r ) { return r.t; } ), last = okr[ okr.length - 1 ];
			sub = 'probabilità stimata ' + pc0( prob ) + ( prob < 0.5 ? ' · circa 1 su ' + Math.round( 1 / prob ).toLocaleString( 'it-IT' ) : '' );
			h += '<div class="bns-bct"><div><span>Probabilità</span><b>' + pc0( prob ) + '</b></div><div><span>Valore bonus</span>' + ( c && c.p ? '<b class="bns-ok" data-t="' + c.t + '" data-p="' + c.p + '" data-b="1"></b>' : '<b>nessuno</b>' ) + '</div><div><span>Profilo</span><b class="bns-pf">' + profilo( prob ) + '</b></div></div>';
			h += '<p class="bns-bcm"><span>Quota media per evento: <b>' + fmt( Math.pow( T, 1 / list.length ) ) + '</b></span>' + ( c && last && last !== okr[ 0 ] ? '<span>Differenza vincita tra 1° e ultimo bookmaker: <b class="bns-ok" data-t="' + ( okr[ 0 ].w - last.w ) + '" data-s="1"></b></span>' : '' ) + '</p>';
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
			w.push( ( ok.length > 1 ? 'Evento più rischioso: ' : '' ) + '<b>' + esc( low.x.m ) + '</b>, ' + esc( nome( low.x ) ) + ' (' + pc0( low.r.p ) + ').' + ( a ? ' Più prudente: <b>' + esc( nome( { es: a.es, m: low.x.m } ) ) + '</b> a ' + fmt( a.q ) + ' su ' + esc( a.b ) + ' (' + pc0( a.p ) + '). <button type="button" class="bns-bcsw" data-ev="' + esc( low.x.ev ) + '">Sostituisci</button>' : '' ) );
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
		return dt( h + splitHtml( c, ok, prob ) + '<p class="bns-note">Stime dalle quote medie dei bookmaker senza il loro margine: aiutano a capire il rischio, non sono una previsione.</p>' );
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
		return 'La mia schedina su Betnero: ' + list.length + ( 1 === list.length ? ' evento' : ' eventi' ) + ', quota ' + fmt( total() ) + '\n'
			+ list.map( function ( x ) { return x.m + ': ' + nome( x ) + ' (' + fmt( eff( x ).q ) + ')'; } ).join( '\n' ) + '\n18+ Gioca responsabilmente';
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
		var st = drawer && drawer.querySelector( '.bns-stake' ), v = st ? num( st.value ) : 10, c = cur( list.length > 1 ? rank() : [] ); // 0.9.222: stessa vincita del piede (bookmaker in classifica, bonus compreso)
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
		return '<details class="bns-cop" data-det="cop"' + ( det.cop ? ' open' : '' ) + '><summary><strong>Copertura Live e Cash-Out</strong><small>schedina in corso? confronta le due uscite</small></summary>'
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
			var C = Math.round( 100 * W / q ) / 100, hedge = Math.min( W, C * q ) - S - C, // 0.9.259: la copertura si gioca al centesimo, vale l'uscita peggiore
				co = o > 0 ? o - S : null, v, warn = false, pos = function ( x ) { return fmt( Math.abs( x ) ) + ' €'; };
			h += '<p>Copertura: servono <b>' + fmt( C ) + ' €</b> sull\'esito opposto. Comunque finisca, tolta la copertura ti restano almeno <b>' + fmt( hedge + S ) + ' €</b>, cioè <b>' + eur( hedge ) + '</b> rispetto alla puntata iniziale.</p>';
			if ( null !== co ) {
				h += '<p>Cash-Out: <b>' + eur( co ) + '</b> rispetto alla puntata iniziale.</p>';
			}
			// 0.9.226 (Andrea): verde solo se c'e' un guadagno vero, giallo quando si perde comunque
			if ( null === co ) {
				warn = hedge <= 0;
				v = warn ? 'Attenzione: copertura in perdita. A questa quota la copertura porta a una perdita di ' + eur( hedge ) + ' e richiede altri ' + pos( C ) + ': sconsigliata.'
					: 'Copertura in attivo: saldo netto di almeno ' + eur( hedge ) + ' con qualunque risultato.';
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
	function contiHtml( keys ) { // keys: solo questi bookmaker (Bet Builder); senza, tutti
		keys = keys || Object.keys( window.bnsBooks || {} );
		if ( ! keys.length ) {
			return '';
		}
		var n = keys.filter( function ( k ) { return conti.indexOf( k ) > -1; } ).length, tutti = n >= keys.length, // 0.9.226 (Andrea): toccare un bookmaker lo esclude, e il testo lo dice
			sub = ! n ? 'Seleziona i siti dove sei già registrato per escluderli e vedere solo dove puoi ottenere un nuovo bonus.'
				: tutti ? 'Hai escluso tutti gli operatori disponibili. Tocca un bookmaker per rimetterlo in classifica.'
				: n + ( 1 === n ? ' operatore escluso' : ' operatori esclusi' ) + ' · Mostro solo quelli dove puoi registrarti · <a href="#" class="bns-ctr">Ripristina tutti</a>';
		var h = '<details class="bns-conti" data-det="conti"' + ( n || det.conti ? ' open' : '' ) + '><summary><strong>Ho già un conto su…</strong><small>' + sub + '</small></summary><div class="bns-cts">';
		keys.sort().forEach( function ( k ) {
			var on = conti.indexOf( k ) > -1;
			h += '<button type="button" class="bns-ct' + ( on ? ' is-on' : '' ) + '" data-k="' + esc( k ) + '" aria-pressed="' + ( on ? 'true' : 'false' ) + '">' + ( on ? '✕ ' + esc( k ) + ' (escluso)' : esc( k ) ) + '</button>';
		} );
		return h + '</div></details>';
	}
	/* ---------- 0.9.243: tab Bet Builder. Ogni scheda e' di un solo operatore: { id, n, b, st, legs } ---------- */
	function loadBb() {
		try {
			var d = JSON.parse( localStorage.getItem( KB ) || '{}' ), now = Date.now() / 1000;
			if ( d && Array.isArray( d.op ) ) {
				d.op.forEach( function ( x ) { x.legs = x.legs.filter( function ( l ) { return l.q > 1 && ( ! l.t || l.t > now - 10800 ); } ); } );
				return { op: d.op.filter( function ( x ) { return x.legs.length; } ), act: d.act || 0, id: d.id || 1 };
			}
		} catch ( e ) {}
		return { op: [], act: 0, id: 1 };
	}
	function toast( t, ann ) {
		var e = document.querySelector( '.bbs-toast' );
		if ( ! e ) {
			e = document.createElement( 'div' );
			e.className = 'bbs-toast';
			e.setAttribute( 'role', 'status' );
			e.addEventListener( 'click', function ( ev ) {
				if ( undo && ev.target.closest( 'button' ) ) {
					var p = JSON.parse( undo );
					undo = null;
					list = p[ 0 ];
					bb = p[ 1 ];
					e.hidden = true;
					save();
				}
			} );
			document.body.appendChild( e );
		}
		e.innerHTML = '<span>' + esc( t ) + '</span>' + ( ann ? '<button type="button">Annulla</button>' : '' );
		e.hidden = false;
		clearTimeout( toast.t );
		toast.t = setTimeout( function () { e.hidden = true; }, 6000 );
	}
	// ogni modifica passa da qui: si salva, si ridisegna e si puo' annullare
	function fai( t, f ) {
		var p = JSON.stringify( [ list, bb ] );
		f();
		undo = p;
		save();
		toast( t, true );
	}
	function libro( b ) {
		return ( window.bnsBooks || {} )[ b ] || {};
	}
	function elenco( l, c ) {
		return l.length > 1 ? l.slice( 0, -1 ).join( ', ' ) + c + l[ l.length - 1 ] : l.join();
	}
	function libriBb() {
		return Object.keys( window.bnsBooks || {} ).filter( function ( b ) { return libro( b ).bb; } );
	}
	// 0.9.258 (Andrea): regole del Bet Builder viste sui siti il 24 e 25/12/2026. max: esiti per partita. k: il prezzo e' il prodotto delle due quote singole per k.
	// conta: ogni esito del Bet Builder vale un evento per il bonus multipla; 'uno' (0.9.276, Sisal): tutto il Bet Builder vale un evento, con la sua quota totale; senza, non conta.
	// kk: le coppie col loro k, se diverso. no: coppie che il bookmaker rifiuta (0.9.255: X + Under 2,5, Over 2,5 + Goal, Under 2,5 + No Goal, X + No Goal).
	// 0.9.306: Betsson, Bgame e Marathonbet rifiutano anche X + Under 3,5, Goal + Under 3,5 e No Goal + Over 2,5 (Andrea, Bologna-Juventus, 29/12/2026).
	// 0.9.260: per Bgame e Marathonbet il k cambia col tipo di esiti: 11 prezzi veri di Andrea, 25/12/2026.
	// 0.9.261: altri 10 prezzi veri (Torino-Venezia): 1 + No Goal e X + Over 2,5 corretti, 2 + Goal e Over/Under 3,5 confermati.
	// 0.9.304: X + Over 1,5 e 2 + No Goal da prezzi veri (Bologna-Juventus, 29/12/2026).
	// 0.9.305: 1 e 2 + Over 1,5 senza k loro: con 0,77 e la quota singola come minimo tornano tutti e tre i prezzi veri.
	// 0.9.307: Betsson, 2 + No Goal e X + Over 1,5 da prezzi veri (stessa partita): stessi k degli altri due. 1 + No Goal copia il 2, da rivedere col primo prezzo vero.
	// shortcut: in KK ogni k vale per tutti e due i bookmaker, che finora danno prezzi uguali; le coppie senza prezzi veri usano 0,77 finche' non ne arrivano altri
	var NO = [ 'U.X', 'GG.O', 'NG.U', 'NG.X', 'U35.X', 'GG.U35', 'NG.O' ], KK = { '1.GG': 0.95, '2.GG': 0.95, 'GG.X': 0.84, '1.NG': 0.84, '2.NG': 0.84, 'O.X': 1, 'O15.X': 0.967 },
		REGOLE = { Eurobet: { conta: 1 }, Sisal: { conta: 'uno' }, Betsson: { max: 2, k: 0.945, kk: { '1.NG': 0.84, '2.NG': 0.84, 'O15.X': 0.967 }, no: NO }, Bgame: { max: 2, k: 0.77, kk: KK, no: NO.concat( 'GG.X' ) }, Marathonbet: { max: 2, k: 0.77, kk: KK, no: NO } };
	function coppia( legs ) {
		return legs.map( bcCode ).sort().join( '.' );
	}
	function massimo( b ) {
		return ( REGOLE[ b ] || {} ).max || 99;
	}
	// eventi validi per il bonus multipla di $b; serve piu' di una partita
	function validiBb( b, legs ) {
		var us = units( legs );
		return us.length < 2 ? 0 : us.reduce( function ( n, u ) {
			if ( 'uno' === REGOLE[ b ].conta ) {
				return n + ( stimaBb( u.legs ).q >= ( libro( b ).mq || 1 ) ? 1 : 0 );
			}
			var red = ridondanti( u.legs );
			return n + ( u.legs.length > 1 && ! REGOLE[ b ].conta ? 0 : u.legs.filter( function ( l, i ) { return ! red[ i ] && l.q >= ( libro( b ).mq || 1 ); } ).length );
		}, 0 );
	}
	// 0.9.256: il bonus vale su tutta la vincita; un bookmaker senza regole qui sopra resta senza bonus
	function bonusBb( b, legs ) {
		return ! REGOLE[ b ] || oltre7( b, legs ) ? 0 : pctAt( libro( b ).s || [], validiBb( b, legs ) );
	}
	// 0.9.258 (Andrea): quanto manca al bonus, o al gradino dopo
	function notaBonus( b, legs ) {
		var o = libro( b ), n, p, su, k;
		if ( ! REGOLE[ b ] || ! ( o.s || [] ).length || units( legs ).length < 2 ) {
			return '';
		}
		if ( oltre7( b, legs ) ) {
			return '<p class="bbs-n">' + esc( no7( b ) ) + '.</p>';
		}
		n = validiBb( b, legs );
		p = pctAt( o.s, n );
		su = o.s.filter( function ( r ) { return r[ 0 ] > n && r[ 1 ] > p; } )[ 0 ];
		if ( ! su ) {
			return '';
		}
		k = su[ 0 ] - n;
		return '<p class="bbs-n">' + ( 1 === k ? 'Manca 1 evento' : 'Mancano ' + k + ' eventi' ) + ( o.mq ? ' con quota da ' + fmt( o.mq ) + ' in su' : '' ) + ' per il <b>bonus multipla ' + esc( b ) + ( /^(1|8|11|8\d)(,|%)/.test( pcx( su[ 1 ] ) ) ? ' dell\'' : ' del ' ) + pcx( su[ 1 ] ) + '</b>. ' + ( 'uno' === REGOLE[ b ].conta ? 'Il Bet Builder di una partita conta come un evento solo.' : REGOLE[ b ].conta ? 'Conta ogni esito del Bet Builder.' : 'Gli esiti del Bet Builder non contano.' ) + '</p>';
	}
	function alMassimo( b ) {
		return b + ' accetta al massimo ' + massimo( b ) + ' esiti per partita';
	}
	// perche' $b non fa il Bet Builder con questi esiti di una partita; vuoto se lo fa
	function rifiuta( b, legs ) {
		return legs.length > massimo( b ) ? alMassimo( b ) : ( ( ( REGOLE[ b ] || {} ).no || [] ).indexOf( coppia( legs ) ) > -1 ? b + ' non accetta questi due esiti insieme' : '' );
	}
	function logo( b ) {
		var l = libro( b ).l;
		return l ? '<img src="' + esc( l ) + '" alt="' + esc( b ) + '">' : '<b>' + esc( b ) + '</b>';
	}
	// 0.9.246 (Carmelo): "Esito 1" sembrava una numerazione, ora "Vince Cagliari (1)"
	function nome( x ) {
		var sq = String( x.m || '' ).split( /\s+[–-]\s+/ );
		return ! /^[1X2]$/.test( x.es ) ? x.es : ( 'X' === x.es ? 'Pareggio (X)' : ( 2 === sq.length ? 'Vince ' + sq[ '1' === x.es ? 0 : 1 ] + ' (' + x.es + ')' : 'Esito ' + x.es ) );
	}
	function nomi( l ) {
		return l.map( function ( x ) { return nome( x ); } );
	}
	function trova( id ) {
		return bb.op.filter( function ( x ) { return x.id === +id; } )[ 0 ];
	}
	// il numero resta quello finche' il Bet Builder esiste: eliminandone uno gli altri non cambiano nome
	function nOp( x ) {
		return x.b + ( x.n > 1 || bb.op.some( function ( y ) { return y !== x && y.b === x.b; } ) ? ' ' + x.n : '' );
	}
	function libero( b ) {
		var n = 1;
		while ( bb.op.some( function ( x ) { return x.b === b && x.n === n; } ) ) {
			n++;
		}
		return n;
	}
	function nuova( b, legs, st ) {
		var x = { id: bb.id++, b: b, n: libero( b ), st: st || '10', legs: legs };
		bb.op.push( x );
		bb.act = x.id;
		return x;
	}
	function leg( x, b, q ) {
		return { ev: String( x.ev ), es: x.es, q: q || bookQ( x, b ), b: b, a: x.a, m: x.m, u: x.u, t: x.t };
	}
	function stesso( x, y ) {
		return String( x.ev ) === String( y.ev ) && x.es === y.es;
	}
	// un esito dello stesso mercato prende il posto del vecchio, che viene restituito
	function inserisci( l, x ) {
		for ( var i = 0; i < l.length; i++ ) {
			if ( String( l[ i ].ev ) === String( x.ev ) && mkey( l[ i ].es ) === mkey( x.es ) ) {
				return l.splice( i, 1, x )[ 0 ];
			}
		}
		l.push( x );
		return null;
	}
	// probabilita' e quota stimata dal sito per gli esiti $codes di una partita, con i risultati esatti di $b; la risposta arriva dopo e ridisegna
	function stimaDi( ev, codes, b ) {
		var s = codes.slice().sort().join( '.' ), k = ev + ':' + s + ':' + b;
		if ( ! combo[ k ] ) {
			if ( ! window.bnsCombo ) {
				return { na: 1 };
			}
			combo[ k ] = { busy: 1 };
			fetch( window.bnsCombo + ( window.bnsCombo.indexOf( '?' ) > -1 ? '&' : '?' ) + 'ev=' + encodeURIComponent( ev ) + '&s=' + encodeURIComponent( s ) + '&b=' + encodeURIComponent( b ) )
				.then( function ( r ) { return r.json(); } )
				.then( function ( j ) { combo[ k ] = 'number' === typeof j.p ? { p: j.p, q: j.q } : { na: 1 }; } )
				.catch( function () { combo[ k ] = { na: 1 }; } )
				.then( ridisegna );
		}
		return combo[ k ];
	}
	// esiti di una sola partita
	function stimaBb( legs ) {
		if ( legs.length < 2 ) {
			return { q: legs[ 0 ].q, red: {} };
		}
		var inc = incompatibili( legs );
		if ( inc.tutti ) {
			return { imp: 1, inc: inc, red: {} };
		}
		var no = rifiuta( legs[ 0 ].b, legs );
		if ( no ) {
			return { max: no, red: {} };
		}
		var red = ridondanti( legs ), v = legs.filter( function ( x, i ) { return ! red[ i ]; } );
		if ( 1 === v.length ) {
			return { q: v[ 0 ].q, red: red };
		}
		var r = REGOLE[ legs[ 0 ].b ] || {}, k = ( r.kk || {} )[ coppia( v ) ] || r.k, c = k ? { q: Math.round( 100 * k * v[ 0 ].q * v[ 1 ].q ) / 100 } : stimaDi( legs[ 0 ].ev, v.map( bcCode ), legs[ 0 ].b );
		if ( c.busy || ! c.q ) {
			return { busy: c.busy, na: ! c.busy, red: red };
		}
		return { q: Math.max.apply( null, v.map( function ( x ) { return x.q; } ).concat( c.q ) ), red: red }; // 0.9.238: una selezione in piu' non abbassa mai la quota
	}
	// tutto si moltiplica: Bet Builder e quote singole. q = 0 se una stima manca o deve ancora arrivare
	function totale( legs ) {
		var r = { q: 1, bb: 0, busy: 0 }, no = 0;
		units( legs ).forEach( function ( u ) {
			var s = stimaBb( u.legs );
			r.bb += u.legs.length > 1 ? 1 : 0;
			r.busy = r.busy || s.busy;
			no = no || ! s.q;
			r.q *= s.q || 1;
		} );
		r.q = no ? 0 : r.q;
		return r;
	}
	// quote in schedina con il bookmaker mostrato all'utente (chi ha escluso un conto ne vede un altro); mai le maggiorate
	function inSchedina( b ) {
		return list.filter( function ( y ) { return ! y.bo && eff( y ).b === b; } ).map( function ( y ) { return leg( y, b, eff( y ).q ); } );
	}
	// esiti della scheda, piu' quelli in schedina dello stesso operatore e della stessa partita che ci stanno insieme
	function dentro( x ) {
		var l = x.legs.slice();
		inSchedina( x.b ).forEach( function ( y ) {
			var g = l.filter( function ( o ) { return String( o.ev ) === String( y.ev ); } );
			if ( bcCode( y ) && g.length && ! rifiuta( x.b, g.concat( y ) ) && ! g.some( function ( o ) { return mkey( o.es ) === mkey( y.es ); } ) && esiste( g.concat( y ).map( bcCode ) ) ) {
				l.push( y );
			}
		} );
		return l;
	}
	// le altre quote in schedina: sole = stesso operatore e altra partita, si moltiplicano; altri = le stesse ma di un altro bookmaker
	function unione( x ) {
		var v = dentro( x ), l = inSchedina( x.b ), ha = function ( y ) { return x.legs.some( function ( o ) { return String( o.ev ) === String( y.ev ); } ); },
			una = function ( y ) { return list.filter( function ( z ) { return String( z.ev ) === String( y.ev ); } ).length < 2; };
		return {
			v: v,
			sole: l.filter( function ( y ) { return ! ha( y ) && una( y ); } ),
			stessa: l.filter( function ( y ) { return ha( y ) && ! v.some( function ( o ) { return stesso( o, y ); } ); } ),
			altri: conti.indexOf( x.b ) > -1 ? [] : list.filter( function ( y ) { return ! y.bo && eff( y ).b !== x.b && ! ha( y ) && una( y ) && bookQ( y, x.b ) > 1; } )
		};
	}
	// cosa succede a una scheda se ci metto questa quota
	function effetto( x, p ) {
		var v = dentro( x ), qui = v.filter( function ( l ) { return String( l.ev ) === String( p.ev ); } );
		if ( qui.some( function ( l ) { return l.es === p.es; } ) ) {
			return { ko: 1, t: 'Questa quota c\'è già' };
		}
		var via = inserisci( v, p ), altri = qui.filter( function ( l ) { return l !== via; } );
		if ( altri.length && ! esiste( altri.concat( p ).map( bcCode ) ) ) {
			return { ko: 1, t: 'Non può uscire insieme a ' + nomi( altri ).join( ', ' ) };
		}
		var no = rifiuta( x.b, altri.concat( p ) );
		if ( no ) {
			return { ko: 1, t: no };
		}
		return { legs: v, t: via ? 'Prende il posto di ' + nome( via ) : ( altri.length ? 'Bet Builder con ' + nomi( altri ).join( ', ' ) : 'Si aggiunge come altra partita' ) };
	}
	// le quote di una scheda, esterne comprese, che un altro operatore offre; e i nomi di quelle che non offre
	function stesse( x, b ) {
		var u = unione( x ), r = { l: [], no: [] };
		u.v.concat( u.sole ).forEach( function ( y ) {
			if ( bookQ( y, b ) > 1 ) {
				r.l.push( leg( y, b ) );
			} else {
				r.no.push( nome( y ) );
			}
		} );
		return r;
	}
	function senza( no, b ) {
		return no.length ? ', senza ' + no.join( ', ' ) + ': ' + b + ' non ' + ( 1 === no.length ? 'lo' : 'li' ) + ' offre' : '';
	}
	// passa una quota della schedina a un altro bookmaker
	function cambiaLibro( x, b, q ) {
		var o = libro( b );
		x.q = q;
		x.b = b;
		x.g = o.g || '';
		x.gb = o.gb ? 1 : 0;
		x.l = o.l || '';
	}
	function vaiScheda() {
		var c = drawer.querySelector( '.bns-body' ), e = c && c.querySelector( '[data-op="' + bb.act + '"]' );
		if ( e ) {
			c.scrollTop += e.getBoundingClientRect().top - c.getBoundingClientRect().top - 8;
		}
	}
	function piuBB( p, id ) {
		var x = trova( id ), via;
		fai( nome( p ) + ( x ? ' aggiunto al Bet Builder ' + nOp( x ) : ' messo in un nuovo Bet Builder ' + p.b ), function () {
			if ( x ) {
				via = inserisci( x.legs, p );
				bb.act = x.id;
			} else {
				nuova( p.b, [ p ] );
			}
			tab = 'b';
		} );
		if ( via ) {
			toast( nome( via ) + ' sostituito con ' + nome( p ), true );
		}
		open( true );
		vaiScheda();
	}
	var AZ = {
		tab: function ( d ) {
			tab = d.k;
			render();
			drawer.querySelector( '.bns-body' ).scrollTop = 0;
			drawer.querySelector( '[data-az="tab"][data-k="' + tab + '"]' ).focus();
		},
		svuota: function ( d ) {
			fai( 's' === d.k ? 'Schedina svuotata' : 'Bet Builder eliminati', function () {
				if ( 's' === d.k ) {
					list = [];
				} else {
					bb.op = [];
				}
			} );
		},
		me: function ( d ) {
			me[ d.k ] = 'n' === d.k ? +d.v : d.v;
			me.no = '';
			render();
			drawer.querySelector( '[data-az="me"][data-k="' + d.k + '"][data-v="' + d.v + '"]' ).focus();
		},
		genera: function () {
			meGenera( { n: me.n, p: me.p, l: me.l }, '' );
		},
		rigenera: function () {
			meGenera( creata, list.map( function ( x ) { return x.ev; } ).join() );
		},
		aiuto: function () {
			var g = document.querySelector( '.bbs-guida' );
			if ( ! g ) {
				document.body.insertAdjacentHTML( 'beforeend', guida() );
				g = document.querySelector( '.bbs-guida' );
				g.addEventListener( 'click', function ( e ) {
					if ( e.target === g || e.target.closest( '.bns-rm' ) ) {
						g.close();
					}
				} );
			}
			g.showModal();
			g.scrollTop = 0;
		},
		scelta: function ( d ) {
			var x = trova( d.i ), k = drawer.querySelector( '[data-az="scelta"][data-i="' + d.i + '"][data-m="' + d.m + '"]' ), era = 'true' === k.getAttribute( 'aria-expanded' );
			chiudiScelta();
			if ( era ) {
				return;
			}
			k.setAttribute( 'aria-expanded', 'true' );
			k.parentNode.insertAdjacentHTML( 'afterend', '<div class="bbs-menu bbs-scelta"><p>' + ( 'duplica' === d.m ? 'Crea una copia su' : 'Passa a un altro bookmaker' ) + '</p>' + libriBb().filter( function ( b ) { return 'duplica' === d.m || b !== x.b; } ).map( function ( b ) {
				var r = stesse( x, b );
				return '<button type="button" data-az="' + d.m + '" data-i="' + x.id + '" data-b="' + esc( b ) + '"' + ( r.l.length ? '' : ' disabled' ) + '><span>' + logo( b ) + '<small>'
					+ ( ! r.l.length ? 'Non offre questi esiti' : ( r.no.length ? 'Senza ' + esc( r.no.join( ', ' ) ) + ': non ' + ( 1 === r.no.length ? 'lo' : 'li' ) + ' offre' : ( b === x.b ? 'Una copia identica, da modificare' : 'Stessi esiti, con le quote ' + esc( b ) ) ) ) + '</small></span></button>';
			} ).join( '' ) + '</div>' );
			var p = drawer.querySelector( '.bbs-scelta button:not(:disabled)' );
			if ( p ) {
				p.focus();
			}
		},
		duplica: function ( d ) {
			var x = trova( d.i ), r = stesse( x, d.b );
			fai( 'Duplicato su ' + d.b + senza( r.no, d.b ), function () {
				nuova( d.b, r.l, x.st );
				bb.op.splice( bb.op.indexOf( x ) + 1, 0, bb.op.pop() );
			} );
			vaiScheda();
		},
		converti: function ( d ) {
			var x = trova( d.i ), r = stesse( x, d.b );
			fai( 'Convertito in ' + d.b + senza( r.no, d.b ), function () {
				x.n = libero( d.b );
				x.b = d.b;
				x.legs = r.l;
				bb.act = x.id;
			} );
		},
		delop: function ( d ) {
			fai( 'Bet Builder eliminato', function () { bb.op = bb.op.filter( function ( x ) { return x.id !== +d.i; } ); } );
		},
		// una quota "In schedina" si toglie da tutte e due le parti. 0.9.248: senza data-es toglie tutta la partita
		delleg: function ( d ) {
			fai( d.es ? nome( d ) + ' tolto' : d.m + ' tolta dal Bet Builder', function () {
				var x = trova( d.i ), no = function ( l ) { return d.es ? ! stesso( l, d ) : String( l.ev ) !== d.ev; }, v = dentro( x ).filter( no );
				list = list.filter( function ( l ) { return no( l ) || l.bo || eff( l ).b !== x.b; } );
				x.legs = x.legs.filter( no );
				x.legs = x.legs.length ? x.legs : v;
				bb.op = bb.op.filter( function ( y ) { return y.legs.length; } );
			} );
		},
		// 0.9.264: resta solo l'esito che comprende gli altri, come quota singola in schedina
		tieni: function ( d ) {
			fai( nome( d ) + ' è ora una quota singola in schedina', function () {
				var x = trova( d.i ), y = dentro( x ).filter( function ( l ) { return stesso( l, d ); } )[ 0 ], via = function ( l ) { return String( l.ev ) !== d.ev; };
				cambiaLibro( y, x.b, y.q );
				list = list.filter( function ( l ) { return via( l ) || l.bo || eff( l ).b !== x.b; } );
				inserisci( list, y );
				x.legs = x.legs.filter( via );
				bb.op = bb.op.filter( function ( o ) { return o.legs.length; } );
				tab = 's';
			} );
		},
		usa: function ( d ) {
			fai( nome( d ) + ' ora è su ' + d.b, function () {
				var y = list.filter( function ( l ) { return stesso( l, d ); } )[ 0 ];
				if ( y ) {
					cambiaLibro( y, d.b, bookQ( y, d.b ) );
				}
			} );
		},
		// piu' esiti della stessa partita in schedina: vanno nell'ultimo Bet Builder di quell'operatore, se ci stanno
		sposta: function ( d ) {
			fai( 'Esiti spostati nel Bet Builder ' + d.b, function () {
				var l = list.filter( function ( y ) { return String( y.ev ) === d.ev; } ).map( function ( y ) { return leg( y, d.b ); } ),
					x = bb.op.filter( function ( o ) { return o.b === d.b; } ).sort( function ( a, b ) { return ( b.id === bb.act ) - ( a.id === bb.act ); } )[ 0 ],
					legs = x ? x.legs.slice() : [];
				list = list.filter( function ( y ) { return String( y.ev ) !== d.ev; } );
				l.forEach( function ( y ) { inserisci( legs, y ); } );
				var qui = legs.filter( function ( y ) { return String( y.ev ) === d.ev; } );
				if ( x && ! rifiuta( d.b, qui ) && esiste( qui.map( bcCode ) ) ) {
					x.legs = legs;
					bb.act = x.id;
				} else {
					nuova( d.b, l );
				}
				tab = 'b';
			} );
			vaiScheda();
		}
	};
	function chiudiScelta() {
		var m = drawer.querySelector( '.bbs-scelta' ), k = drawer.querySelector( '[data-az="scelta"][aria-expanded="true"]' );
		if ( m ) {
			m.remove();
			k.setAttribute( 'aria-expanded', 'false' );
			k.focus();
		}
		return !! m;
	}
	// 0.9.265: la stima arriva mentre e' aperto Duplica o Converti: il menu resta aperto
	function ridisegna() {
		var m = drawer && drawer.querySelector( '.bbs-scelta' ), k = m && m.previousElementSibling.querySelector( '[aria-expanded="true"]' ), f = document.activeElement;
		render();
		k = k && drawer.querySelector( '[data-az="scelta"][data-i="' + k.dataset.i + '"][data-m="' + k.dataset.m + '"]' );
		if ( k ) {
			k.setAttribute( 'aria-expanded', 'true' );
			k.parentNode.insertAdjacentElement( 'afterend', m );
			if ( m.contains( f ) ) {
				f.focus( { preventScroll: true } );
			}
		}
	}
	function ico( d ) {
		return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + d + '"/></svg>';
	}
	var ICO = { duplica: ico( 'M9 9h11v11H9zM5 15H4V4h11v1' ), converti: ico( 'M4 8h15M15 4l4 4-4 4M20 16H5M9 12l-4 4 4 4' ), cestino: ico( 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3' ), schedina: ico( 'M3 7h18v3.5a1.8 1.8 0 0 0 0 3.5V17H3v-3a1.8 1.8 0 0 0 0-3.5zM14 7v2M14 11.5V13M14 15.5V17' ) };
	function guida() {
		return '<dialog class="bbs-guida" aria-labelledby="bbs-gt"><div class="bbs-gh"><h2 id="bbs-gt">Come funziona il Bet Builder</h2><button type="button" class="bns-rm" aria-label="Chiudi la guida">×</button></div>'
			+ '<h3>Cos\'è</h3><p>Unisce più esiti della stessa partita in una sola giocata, sullo stesso bookmaker. Qui è disponibile con ' + esc( elenco( libriBb(), ' e ' ) ) + ', per il calcio.</p>'
			+ '<h3>Come si crea</h3><p>Nella pagina della partita tocca una quota e scegli "Aggiungi al Bet Builder". Servono almeno due esiti della stessa partita.' + libriBb().filter( function ( b ) { return massimo( b ) < 99; } ).map( function ( b ) { return ' ' + esc( alMassimo( b ) ) + '.'; } ).join( '' ) + '</p>'
			+ '<h3>Bet Builder multipla</h3><p>È il Bet Builder insieme a quote di altre partite dello stesso bookmaker. Quelle che hai in schedina entrano da sole, con l\'etichetta "In schedina": se le togli da una parte, spariscono anche dall\'altra.</p>'
			+ '<h3>I pulsanti</h3><ul><li><span>' + ICO.duplica + '</span><div><b>Duplica</b>: crea una copia, con lo stesso bookmaker o con un altro.</div></li><li><span>' + ICO.converti + '</span><div><b>Converti</b>: passa il Bet Builder a un altro bookmaker, senza copia.</div></li><li><span>×</span><div><b>Elimina</b>: accanto al logo toglie tutto, accanto a una partita toglie quella, accanto a un esito solo l\'esito. Con "Annulla" lo riprendi.</div></li></ul>'
			+ '<h3>Confronta</h3><p>Mostra la stessa combinazione sugli altri bookmaker, dalla vincita stimata più alta. Con "Ho già un conto su" escludi quelli dove sei già registrato.</p>'
			+ '<h3>Bet-Check</h3><p>Stima la probabilità e indica l\'evento più rischioso.</p>'
			+ '<h3>Quota stimata</h3><p>La quota del Bet Builder è una nostra stima: quella vera la trovi sul sito del bookmaker, prima di giocare. Controlla lì anche se puoi unire al Bet Builder quote di altre partite.</p></dialog>';
	}
	function soldi( id, st, q ) {
		return '<strong class="bns-win" data-w="' + id + '" data-q="' + q + '">' + fmt( num( st ) * q ) + ' €</strong>';
	}
	function testa( x, sotto ) {
		return '<div class="bns-top"><div class="bns-ev">' + ( x.u ? '<a href="' + esc( x.u ) + '">' + esc( x.m ) + '</a>' : '<span>' + esc( x.m ) + '</span>' ) + '<small>' + sotto + ( x.t && x.t * 1000 < Date.now() ? ' · <em>iniziata</em>' : '' ) + '</small></div>';
	}
	function togliHtml( x, l ) {
		return '<button type="button" class="bns-rm" data-az="delleg" data-i="' + x.id + '" data-ev="' + esc( l.ev ) + '" data-m="' + esc( l.m ) + '" data-es="' + esc( l.es ) + '" aria-label="Togli ' + esc( nome( l ) ) + '">×</button>';
	}
	function avvisiBb( x, u, tot ) {
		var h = '';
		if ( tot ) {
			u.altri.forEach( function ( y ) {
				var q = bookQ( y, x.b ), w = tot * q * ( 1 + bonusBb( x.b, u.v.concat( u.sole, leg( y, x.b ) ) ) / 100 );
				h += '<div class="bbs-n"><b>' + esc( y.m ) + ', ' + esc( nome( y ) ) + '</b> è in schedina su ' + esc( eff( y ).b ) + '.<br>Con la quota ' + esc( x.b ) + ' (' + fmt( q ) + ') entra anche qui: vincita ' + '<b data-w="' + x.id + '" data-q="' + w + '">' + fmt( num( x.st ) * w ) + ' €</b>' + '. <button type="button" class="bbs-lk" data-az="usa" data-ev="' + esc( y.ev ) + '" data-m="' + esc( y.m ) + '" data-es="' + esc( y.es ) + '" data-b="' + esc( x.b ) + '">Usa la quota ' + esc( x.b ) + '</button></div>';
			} );
		}
		u.stessa.forEach( function ( y ) {
			var via = u.v.filter( function ( o ) { return String( o.ev ) === String( y.ev ) && mkey( o.es ) === mkey( y.es ); } )[ 0 ],
				no = rifiuta( x.b, u.v.filter( function ( o ) { return String( o.ev ) === String( y.ev ); } ).concat( y ) );
			h += '<div class="bbs-n"><b>' + esc( nome( y ) ) + '</b> di ' + esc( y.m ) + ' è in schedina ma non entra qui: ' + ( ! bcCode( y ) ? 'il suo mercato non è ancora nella stima del Bet Builder' : ( via ? 'è un\'alternativa a ' + esc( nome( via ) ) : no ? esc( no ) : 'non può uscire insieme agli altri esiti' ) ) + '.</div>';
		} );
		return h;
	}
	// Bet-Check di un Bet Builder: le probabilita' vengono dalla stessa stima della quota
	// 0.9.264 (Andrea): la quota letta sul sito del bookmaker a confronto con la nostra stima, in linea entro il 4%
	function giudizio( v, q, b ) {
		var d = Math.round( 1000 * ( num( v ) / q - 1 ) ) / 10;
		if ( ! ( num( v ) > 1 ) ) {
			return '';
		}
		return d > 4 ? '<div class="is-su"><b>Sopra la nostra stima (+' + pcx( d ) + ')</b>Buona quota: ' + esc( b ) + ' paga più di quanto stimiamo (' + fmt( q ) + ').</div>'
			: ( d < -4 ? '<div class="is-giu"><b>Sotto la nostra stima (' + pcx( d ) + ')</b>' + esc( b ) + ' paga meno di quanto stimiamo (' + fmt( q ) + '). Prima di giocare confronta la stessa giocata su un altro bookmaker ADM.</div>'
				: '<div><b>In linea con la nostra stima</b>La quota di ' + esc( b ) + ' è vicina a quella che stimiamo (' + fmt( q ) + ').</div>' );
	}
	function verifica( x, legs, q ) {
		var k = [ x.id, x.b ].concat( legs.map( function ( l ) { return l.ev + ':' + l.es; } ) ).join( '|' ), v = offerte[ k ] || ''; // cambiando gli esiti la quota scritta non vale piu'
		return '<div class="bbs-ver"><b>Verifica la quota del tuo bookmaker</b><p class="bns-note">Hai già composto questa giocata su ' + esc( x.b ) + '? Scrivi la quota finale, senza bonus.</p>'
			+ '<div class="bns-row"><label for="bbs-of' + x.id + '">Quota offerta da ' + esc( x.b ) + '</label><span class="bns-in"><input class="bbs-st bbs-of" id="bbs-of' + x.id + '" data-of="' + esc( k ) + '" type="text" inputmode="decimal" autocomplete="off" placeholder="Es. 8,50" value="' + esc( v ) + '"></span></div>'
			+ '<div class="bbs-giu" role="status" data-q="' + q + '" data-b="' + esc( x.b ) + '">' + giudizio( v, q, x.b ) + '</div></div>';
	}
	function bcBb( x, legs, q, bo ) {
		var id = 'b' + x.id, w = [], us = units( legs ), prob = function ( ev, l ) { return stimaDi( ev, l.map( bcCode ), l[ 0 ].b ); }, attesa = false,
			ok = us.filter( function ( u ) {
				u.p = u.legs.every( bcCode ) ? prob( u.ev, u.legs ) : {};
				attesa = attesa || u.p.busy;
				return ( u.p = u.p.p ) > 0;
			} ), skip = us.length - ok.length, p = ok.reduce( function ( t, u ) { return t * u.p; }, 1 ), box = function ( s, h ) {
				return '<details class="bns-bc" data-det="' + id + '"' + ( det[ id ] ? ' open' : '' ) + '><summary><strong>Bet-Check</strong><small>' + s + '</small></summary>' + h + '</details>';
			};
		if ( attesa ) {
			return box( 'calcolo in corso…', '' );
		}
		if ( ! ok.length ) {
			return '';
		}
		if ( det[ id ] ) { // il dettaglio si calcola solo se serve
			var basso = ok.reduce( function ( a, u ) { return u.p < a.p ? u : a; } );
			if ( ok.length > 1 ) {
				w.push( 'Evento più rischioso: <b>' + esc( basso.legs[ 0 ].m ) + '</b>, ' + esc( nomi( basso.legs ).join( ' + ' ) ) + ' (' + pc0( basso.p ) + ').' );
			}
			ok.forEach( function ( u ) {
				if ( u.legs.length < 2 ) {
					return;
				}
				var r = u.legs.map( function ( l ) { return { l: l, p: prob( u.ev, u.legs.filter( function ( o ) { return o !== l; } ) ).p || 0 }; } ).reduce( function ( a, b ) { return b.p > a.p ? b : a; } );
				if ( r.p > u.p ) {
					w.push( ( us.length > 1 ? 'In ' + esc( u.legs[ 0 ].m ) : 'Qui' ) + ' pesa di più <b>' + esc( nome( r.l ) ) + '</b>: senza, la probabilità del Bet Builder passerebbe da ' + pc0( u.p ) + ' a ' + pc0( r.p ) + '.' );
				}
			} );
			if ( skip ) {
				w.push( skip + ( 1 === skip ? ' evento non controllato' : ' eventi non controllati' ) + ': mercato non coperto. La probabilità riguarda solo gli altri.' );
			}
		}
		return box( 'probabilità stimata ' + pc0( p ) + ( p < 0.5 ? ' · circa 1 su ' + Math.round( 1 / p ).toLocaleString( 'it-IT' ) : '' ) + ( q ? ' · verifica la quota' : '' ),
			'<div class="bns-bct' + ( bo ? '' : ' is-due' ) + '"><div><span>Probabilità</span><b>' + pc0( p ) + '</b></div>'
			+ ( bo ? '<div><span>Valore bonus</span><b class="bns-ok" data-w="' + x.id + '" data-q="' + q * bo / 100 + '">' + fmt( num( x.st ) * q * bo / 100 ) + ' €</b></div>' : '' ) + '<div><span>Profilo</span><b class="bns-pf">' + profilo( p ) + '</b></div></div>'
			+ ( us.length > 1 && q ? '<p class="bns-bcm"><span>Quota media per evento: <b>' + fmt( Math.pow( q, 1 / us.length ) ) + '</b></span></p>' : '' )
			+ ( w.length ? '<ul>' + w.map( function ( t ) { return '<li>' + t + '</li>'; } ).join( '' ) + '</ul>' : '' )
			+ ( q ? verifica( x, legs, q ) : '' )
			+ '<p class="bns-note">Probabilità calcolata dalle quote dei risultati esatti, senza il margine dei bookmaker, che invece nella quota stimata è compreso. Aiuta a valutare rischio e convenienza, non è una previsione.</p>' );
	}
	// 0.9.310 (Andrea): la stessa combinazione sugli altri bookmaker del Bet Builder, dalla vincita stimata piu' alta. Entro il 4% dalla prima sono "in linea", come in giudizio()
	function confrontaBb( x, legs ) {
		var libri = libriBb().sort(), tutti = libri.every( function ( b ) { return conti.indexOf( b ) > -1; } ), attesa = false, perche = {}, righe = [];
		libri.forEach( function ( b ) {
			if ( ! tutti && conti.indexOf( b ) > -1 ) {
				return;
			}
			var no = legs.filter( function ( l ) { return ! ( bookQ( l, b ) > 1 ); } ), l = b === x.b ? legs : legs.map( function ( y ) { return leg( y, b ); } ), us = units( l ), t, p, k;
			if ( us.some( function ( u ) { return u.legs.length > massimo( b ); } ) ) { // la regola prima di tutto: vale anche se manca una quota
				k = 'accett|a|ano| al massimo ' + massimo( b ) + ' esiti per partita';
			} else if ( no.length ) {
				k = 'non offr|e|ono| ' + elenco( nomi( no ), ' e ' );
			} else if ( us.some( function ( u ) { return rifiuta( b, u.legs ); } ) ) {
				k = 'non accett|a|ano| questi due esiti insieme';
			} else {
				t = totale( l );
				if ( t.q ) {
					p = bonusBb( b, l );
					righe.push( { b: b, q: t.q, p: p, w: t.q * ( 1 + p / 100 ) } );
				} else if ( t.busy ) {
					attesa = true;
				} else {
					k = '|non ha|non hanno| ancora una nostra stima per questi esiti';
				}
			}
			if ( k ) {
				( perche[ k ] = perche[ k ] || [] ).push( b );
			}
		} );
		righe.sort( function ( a, b ) { return b.w - a.w; } );
		var su = righe.filter( function ( r ) { return r.w * 1.04 >= righe[ 0 ].w; } ).map( function ( r ) { return r.b; } ), pari = su.length > 1,
			box = function ( s, h ) {
				return '<details class="bns-bc" data-det="cfr"' + ( det.cfr ? ' open' : '' ) + '><summary><strong>Confronta</strong><small>' + s + '</small></summary>' + h + '</details>' + contiHtml( libri );
			};
		if ( attesa ) {
			return box( 'calcolo in corso…', '' );
		}
		return box( ! righe.length ? 'nessuna stima disponibile' : ( 1 === righe.length ? 'stima disponibile solo su ' + esc( su[ 0 ] ) : ( pari ? esc( elenco( su, ' e ' ) ) + ' sono in linea' : 'la vincita stimata più alta è su ' + esc( su[ 0 ] ) ) + ': quota ' + ( pari ? 'circa ' : '' ) + fmt( righe[ 0 ].q ) + ( righe[ 0 ].p ? ' e bonus +' + pcx( righe[ 0 ].p ) : '' ) ),
			'<div class="bns-rk">' + ( righe.length ? '<ol>' + righe.map( function ( r ) {
				var qui = r.b === x.b;
				return '<li class="bns-rr' + ( qui ? ' is-on' : '' ) + '"><button type="button" class="bns-rp"' + ( qui ? ' disabled' : ' data-az="converti" data-i="' + x.id + '" data-b="' + esc( r.b ) + '" title="Passa a ' + esc( r.b ) + '"' ) + '><span class="bns-mb-bk">' + logo( r.b ) + '</span><span class="bns-rv"><strong data-w="' + x.id + '" data-q="' + r.w + '">' + fmt( num( x.st ) * r.w ) + ' €</strong><small>quota stimata ' + fmt( r.q ) + '</small></span></button>'
					+ ( r.p || qui || ( pari && su.indexOf( r.b ) > -1 ) ? '<span class="bns-rt">' + [ r.p ? '<b>+' + pcx( r.p ) + '</b> di bonus compreso' : '', pari && su.indexOf( r.b ) > -1 ? 'In linea' : '', qui ? 'È quello scelto' : '' ].filter( Boolean ).join( ' · ' ) + '</span>' : '' ) + '</li>';
			} ).join( '' ) + '</ol>' : '' )
			+ Object.keys( perche ).map( function ( k ) {
				var p = k.split( '|' ), l = perche[ k ], piu = l.length > 1;
				return '<p class="bns-note"><b>' + esc( elenco( l, ' e ' ) ) + '</b> non ' + ( piu ? 'compaiono' : 'compare' ) + ': ' + esc( p[ 0 ] + p[ piu ? 2 : 1 ] + p[ 3 ] ) + '.</p>';
			} ).join( '' )
			+ '<p class="bns-note">Sono nostre stime: con meno del 4% di differenza consideriamo i bookmaker in linea. Controlla la quota vera sul sito.' + ( righe.some( function ( r ) { return r.b !== x.b; } ) ? ' Tocca un bookmaker per spostare lì il Bet Builder.' : '' ) + '</p></div>' );
	}
	function schedaHtml( x ) {
		var u = unione( x ), v = u.v, us = units( v ), t = totale( v ), num2 = nOp( x ).slice( x.b.length + 1 ), o = libro( x.b ), piu = libriBb(),
			tag = function ( l ) { return inSchedina( x.b ).some( function ( y ) { return stesso( y, l ); } ) ? '<span class="bbs-tag">In schedina</span> ' : ''; },
			sola = function ( l ) {
				return '<li class="bns-it">' + testa( l, tag( l ) + 'Quota singola · <b>' + esc( nome( l ) ) + '</b>' ) + '<strong class="bbs-q">' + fmt( l.q ) + '</strong>' + togliHtml( x, l ) + '</div></li>';
			},
			h = '<section class="bbs-op" data-op="' + x.id + '" aria-label="Bet Builder ' + esc( nOp( x ) ) + '"><div class="bbs-oh"><div class="bbs-lo">' + logo( x.b ) + ( num2 ? '<span>' + num2 + '</span>' : '' ) + '</div>'
				+ [ [ 'duplica', 'Duplica' ], [ 'converti', 'Converti' ] ].map( function ( m ) {
					return 'converti' === m[ 0 ] && ! piu.some( function ( b ) { return b !== x.b; } ) ? '' : '<button type="button" class="bbs-ic" data-az="scelta" data-m="' + m[ 0 ] + '" data-i="' + x.id + '" aria-expanded="false" aria-label="' + m[ 1 ] + ' il Bet Builder ' + esc( nOp( x ) ) + '" title="' + m[ 1 ] + '">' + ICO[ m[ 0 ] ] + '</button>';
				} ).join( '' )
				+ '<button type="button" class="bns-rm" data-az="delop" data-i="' + x.id + '" aria-label="Elimina il Bet Builder ' + esc( nOp( x ) ) + '">×</button></div><ul class="bns-list">';
		us.forEach( function ( g ) {
			if ( g.legs.length < 2 ) {
				h += sola( g.legs[ 0 ] );
				return;
			}
			var s = stimaBb( g.legs ), kd = s.q ? dominante( g.legs ) : -1, dom = g.legs[ kd ], corto = dom ? nome( dom ).replace( /^Risultato esatto: /, '' ) : '', dati = dom ? ' data-i="' + x.id + '" data-ev="' + esc( dom.ev ) + '" data-m="' + esc( dom.m ) + '" data-es="' + esc( dom.es ) + '">' : '';
			h += '<li class="bns-it bns-bb">' + testa( g.legs[ 0 ], '<span class="bns-bbt">Bet Builder</span> ' + g.legs.length + ' esiti della stessa partita' ) + '<button type="button" class="bns-rm" data-az="delleg" data-i="' + x.id + '" data-ev="' + esc( g.ev ) + '" data-m="' + esc( g.legs[ 0 ].m ) + '" title="Togli questa partita" aria-label="Togli ' + esc( g.legs[ 0 ].m ) + ' dal Bet Builder">×</button></div>' + ( s.imp ? '<p class="bns-bbx">Questi esiti non possono uscire insieme: togline uno.</p>' : '' ) + ( s.max ? '<p class="bns-bbx">' + esc( s.max ) + ': togline ' + Math.max( 1, g.legs.length - massimo( x.b ) ) + '.</p>' : '' ) + '<ul class="bns-bbl">'
				+ g.legs.map( function ( l, i ) {
					var ko = s.inc && s.inc.con[ i ];
					return '<li' + ( s.red[ i ] ? ' class="is-red"' : ( ko ? ' class="is-ko"' : '' ) ) + '><b>' + tag( l ) + esc( nome( l ) ) + ( s.red[ i ] ? ( dom ? '<small>Già incluso in ' + esc( corto ) + '</small>' : '<small>Già compreso negli altri: non cambia la quota.</small>' ) : ( ko ? '<small>Incompatibile con ' + esc( ko.join( ', ' ) ) + '.</small>' : '' ) ) + '</b><span>' + fmt( l.q ) + '</span>' + togliHtml( x, l ) + '</li>' + ( i !== kd ? '' : '<li class="bbs-dom"><span>Questo esito include già ' + esc( elenco( nomi( g.legs.filter( function ( o ) { return o !== l; } ) ), ' e ' ) ) + ': la quota dipende solo da ' + esc( corto ) + '.</span>'
						+ '<button type="button" data-az="delleg"' + dati + 'Rimuovi ' + esc( corto ) + '</button><button type="button" data-az="tieni"' + dati + 'Tieni solo ' + esc( corto ) + ' (singola ' + fmt( l.q ) + ')</button></li>' );
				} ).join( '' ) + '</ul>'
				+ ( s.imp || s.max ? '' : ( s.na ? '<p class="bns-bbx">Per questi esiti non abbiamo ancora una stima.</p>' : '<div class="bns-go is-off"><span class="bns-bk">' + ( dom ? 'Quota' : 'Quota stimata Bet Builder' ) + '</span><strong>' + ( s.q ? fmt( s.q ) : '…' ) + '</strong></div>'
					+ ( dom ? '' : '<p class="bns-note bbs-come">Calcolata da Betnero partendo dalle quote ' + ( ( REGOLE[ x.b ] || {} ).k ? 'singole di ' + esc( x.b ) + ' per questi due esiti' : 'dei risultati esatti' ) + ', con il margine del bookmaker.</p>' ) ) ) + '</li>';
		} );
		h += ( t.bb ? u.sole.map( sola ).join( '' ) : '' ) + '</ul>';
		if ( ! t.bb ) {
			return h + avvisiBb( x, u, 0 ) + '<p class="bbs-n"><b>Manca almeno un altro esito ' + esc( x.b ) + ' della stessa partita</b> per avere un Bet Builder.</p></section>';
		}
		if ( ! t.q ) {
			return h + avvisiBb( x, u, 0 ) + '</section>';
		}
		var tutte = v.concat( u.sole ), tot = totale( tutte ).q, fuori = units( tutte ).filter( function ( g ) { return g.legs.length < 2; } ).map( function ( g ) { return g.legs[ 0 ]; } ),
			solo = tot / fuori.reduce( function ( p, l ) { return p * l.q; }, 1 ), bo = bonusBb( x.b, tutte ), piuB = bo ? ' + bonus ' + pcx( bo ) : '';
		return h + '<div class="bbs-tot"><div class="bns-row"><label for="bbs-st' + x.id + '">Puntata</label><span class="bns-in"><input class="bbs-st" id="bbs-st' + x.id + '" data-st="' + x.id + '" type="number" min="1" step="1" inputmode="decimal" value="' + esc( x.st ) + '"><i>€</i></span></div><b class="bbs-vt">Vincita potenziale</b>'
			+ '<div class="bbs-win' + ( fuori.length ? '' : ' is-forte' ) + '"><span>Solo Bet Builder<small>Quota ' + fmt( solo ) + ( fuori.length ? '' : piuB ) + '</small></span>' + soldi( x.id, x.st, fuori.length ? solo : solo * ( 1 + bo / 100 ) ) + '</div>'
			+ ( fuori.length ? '<div class="bbs-win is-forte"><span>Bet Builder multipla<small>con ' + fuori.map( function ( l ) { return esc( l.m + ': ' + nome( l ) ); } ).join( ' + ' ) + ' · Quota ' + fmt( tot ) + piuB + '</small></span>' + soldi( x.id, x.st, tot * ( 1 + bo / 100 ) ) + '</div>'
				: '<div class="bbs-win is-vuota"><span>Bet Builder multipla<small>Per vederla, aggiungi una quota ' + esc( x.b ) + ' di un\'altra partita.</small></span></div>' )
			+ '</div>' + notaBonus( x.b, tutte ) + avvisiBb( x, u, tot ) + confrontaBb( x, tutte ) + bcBb( x, tutte, tot, bo )
			+ ( o.g ? '<a class="bns-play" href="' + esc( o.g ) + '" rel="nofollow sponsored noopener"' + ( o.gb ? ' target="_blank"' : '' ) + '>Vai su ' + esc( x.b ) + ' ›</a>' : '' )
			+ '<small class="bns-note">Quote del Bet Builder stimate: controlla quella vera sul sito del bookmaker.</small></section>';
	}
	function bbTab() {
		return bb.op.length ? bb.op.map( schedaHtml ).join( '' )
			: '<div class="bbs-vuoto"><b>Nessun Bet Builder</b>Nella pagina di una partita di calcio tocca una quota di ' + esc( elenco( libriBb(), ' o ' ) ) + ' e scegli "Aggiungi al Bet Builder".</div>';
	}
	// totali nel menu del popup: arrivano dopo la stima
	function menuQ() {
		( pop ? [].slice.call( pop.querySelectorAll( '.bbs-menu strong' ) ) : [] ).forEach( function ( s ) {
			var x = trova( s.parentNode.dataset.i ), f = x && effetto( x, popLeg() ), t = f && f.legs ? totale( f.legs ) : { q: 0 };
			s.innerHTML = t.q ? fmt( t.q ) + '<small>totale</small>' : ( t.busy ? '…' : '' );
		} );
	}
	function popLeg() {
		var d = popBtn.dataset, a;
		try {
			a = JSON.parse( d.a || '' );
		} catch ( e ) {}
		return { ev: String( d.ev ), es: d.es, q: parseFloat( popC.q ), b: popC.b, a: a, m: d.m, u: d.u, t: parseInt( d.t, 10 ) || 0 };
	}
	function popBb( d, c ) { // pulsanti del popup: schedina e, se l'operatore ce l'ha, Bet Builder con la scelta di dove metterla
		var si = undefined === d.mg && libro( c.b ).bb && /\/calcio\//.test( d.u || '' ), ok = si && bcCode( { es: d.es } ), p = ok ? popLeg() : null,
			sc = ok ? bb.op.filter( function ( x ) { return x.b === c.b; } ).sort( function ( a, b ) { return ( b.id === bb.act ) - ( a.id === bb.act ); } ) : [];
		return '<div class="bbs-due' + ( ok ? '' : ' is-uno' ) + '"><button type="button" class="bnqp-add"></button>' + ( ok ? '<button type="button" class="bnqp-add bbs-piu"' + ( sc.length ? ' aria-expanded="false" aria-controls="bbs-dove"' : '' ) + '>+ Aggiungi al Bet Builder' + ( sc.length ? '<i class="bbs-fr" aria-hidden="true"></i>' : '' ) + '</button>' : '' ) + '</div>'
			+ ( sc.length ? '<div class="bbs-menu" id="bbs-dove" hidden>' + sc.map( function ( x ) {
				var f = effetto( x, p );
				return '<button type="button" data-i="' + x.id + '"' + ( f.ko ? ' disabled' : '' ) + '><span><b>' + esc( nOp( x ) ) + '</b><small>' + esc( units( dentro( x ) ).map( function ( u ) { return u.legs[ 0 ].m + ': ' + nomi( u.legs ).join( ', ' ); } ).join( ' + ' ) ) + '</small><em>' + esc( f.t ) + '</em></span><strong></strong></button>';
			} ).join( '' ) + '<button type="button" data-i="0"><span><b>+ Nuovo Bet Builder ' + esc( c.b ) + '</b><small>Separato, con la sua vincita</small></span></button></div>' : '' )
			+ ( si && ! ok ? '<p class="bbs-h">Questo mercato non entra ancora nella stima del Bet Builder.</p>' : '' );
	}

	// una quota della schedina
	function quotaHtml( x, i, c ) {
		var o = libro( x.b );
		if ( o.g && ! x.g ) { // 0.9.164: esiti senza link (salvati prima della 0.9.157): link e logo dal nome del bookmaker
			x.g = o.g;
			x.gb = o.gb;
			x.l = x.l || o.l;
		}
		var started = x.t && x.t * 1000 < Date.now(), y = eff( x ), alta = started ? null : piuAlta( x, y.q ), was = x.bo && x.mg > 1 ? '<s>' + fmt( x.mg ) + '</s> ' : '', bk = y.l ? '<img src="' + esc( y.l ) + '" alt="' + esc( y.b ) + '" loading="lazy">' : '<b>' + esc( y.b ) + '</b>',
			h = '<li class="bns-it">' + testa( x, ( x.bo ? '<span class="bns-boost">Maggiorata</span> ' : '' ) + '<b>' + esc( nome( x ) ) + '</b>' + ( alta && c && alta.b === c.k ? '' : bkNote( x, c, y ) ) ) + '<button type="button" class="bns-rm" data-i="' + i + '" aria-label="Togli ' + esc( x.m + ', ' + nome( x ) ) + '">×</button></div>';
		h += y.g && ! started
			? '<a class="bns-go" href="' + esc( y.g ) + '" rel="nofollow sponsored noopener"' + ( y.gb ? ' target="_blank"' : '' ) + ' title="Vai su ' + esc( y.b ) + '"><span class="bns-bk">' + bk + '</span><strong>' + was + fmt( y.q ) + '</strong><span class="bns-cta">Vai al sito</span></a>'
			: '<div class="bns-go is-off"><span class="bns-bk">' + ( y.b ? bk : '' ) + '</span><strong>' + was + fmt( y.q ) + '</strong></div>';
		if ( alta ) {
			h += '<button type="button" class="bns-alta" data-i="' + i + '">Più alta: <b>' + fmt( alta.q ) + '</b> su ' + esc( alta.b ) + ' · usa questa</button>';
		}
		if ( y.fuori ) {
			h += '<small class="bns-fuori">Gli altri bookmaker non hanno questa quota: mostriamo la migliore tra i tuoi conti.</small>';
		}
		return h + '</li>';
	}
	// 0.9.243: piu' esiti della stessa partita in schedina
	function doppiHtml( u ) {
		var cod = u.legs.every( bcCode ), bk = cod && esiste( u.legs.map( bcCode ) ) ? libriBb().filter( function ( b ) { return ! rifiuta( b, u.legs ) && u.legs.every( function ( x ) { return bookQ( x, b ) > 1; } ); } ) : [];
		return '<li class="bbs-n"><b>' + u.legs.length + ' esiti di ' + esc( u.legs[ 0 ].m ) + ':</b> in una schedina non si moltiplicano. ' + ( bk.length
			? '<div class="bbs-due' + ( bk.length < 2 ? ' is-uno' : '' ) + '">' + bk.map( function ( b ) { return '<button type="button" class="bnqp-add bbs-piu" data-az="sposta" data-ev="' + esc( u.ev ) + '" data-b="' + esc( b ) + '">Spostali nel Bet Builder ' + esc( b ) + '</button>'; } ).join( '' ) + '</div>'
			: 'Tienine uno solo' + ( cod && ! esiste( u.legs.map( bcCode ) ) ? ': non possono uscire insieme.' : '.' ) ) + '</li>';
	}
	function schTab() { // [ corpo, piede ]
		if ( ! list.length ) {
			return [ '<div class="bbs-vuoto"><b>La schedina è vuota</b>Tocca una quota e scegli "Aggiungi alla schedina"' + ( window.bnsMulti ? ', oppure parti da qui' : '' ) + '.</div>' + meForm(), '' ];
		}
		var dop = doppi(), rows = list.length > 1 && ! dop ? rank() : [], c = cur( rows ), tot = c ? c.t : total(),
			h = ( meCreata() && creata.f ? '<p class="bns-mef">Completata con altri campionati: in ' + esc( meNome( creata.l ) ) + ' non ci sono abbastanza partite adatte nei prossimi 7 giorni.</p>' : '' ) + '<ul class="bns-list">' + units().map( function ( u ) {
				return u.legs.map( function ( x, k ) { return quotaHtml( x, u.idx[ k ], c ); } ).join( '' ) + ( u.legs.length > 1 ? doppiHtml( u ) : '' );
			} ).join( '' ) + '</ul>' + meAncora() + ( dop ? contiHtml() : rankHtml( rows, c ) + contiHtml() + bcHtml( c, rows ) + copHtml() + shareHtml() ) + '<p class="bns-note">Le quote si aggiornano ogni 10 minuti.</p>', f = '';
		if ( dop ) {
			return [ h, '' ];
		}
		var inp = '<span class="bns-in"><input class="bns-stake" type="number" min="1" step="1" inputmode="decimal" value="' + esc( stakeS ) + '" aria-label="Puntata in euro"><i>€</i></span>';
		if ( c ) { // 0.9.209: vincita e pulsante del bookmaker scelto
			f += '<div class="bns-tot"><span>Vincita su ' + esc( c.k ) + '<small>quota ' + fmt( c.t ) + ( c.p ? ' + bonus ' + pcx( c.p ) : '' ) + '</small></span><strong class="bns-win" data-t="' + c.t + '" data-p="' + c.p + '"></strong></div>'
				+ '<div class="bns-row bns-pr"><span>Puntata</span>' + inp + ( c.o.g ? '<a class="bns-play" href="' + esc( c.o.g ) + '" rel="nofollow sponsored noopener"' + ( c.o.gb ? ' target="_blank"' : '' ) + '>Vai su ' + esc( c.k ) + ' ›</a>' : '' ) + '</div>';
		} else {
			f += '<div class="bns-tot"><span>Quota totale</span><strong>' + fmt( tot ) + '</strong></div><label class="bns-row"><span>Puntata</span>' + inp + '</label>'
				+ '<div class="bns-row bns-wr"><span>Vincita potenziale</span><strong class="bns-win"></strong></div>';
		}
		if ( list.some( function ( x ) { return x.bo; } ) ) { // 0.9.174: trasparenza sulle quote maggiorate
			f += '<p class="bns-fbx">' + ( realTotal() ? '<span class="bns-fb"></span>' : '' ) + '<small>Sulle quote maggiorate la parte in più di solito si incassa in Fun Bonus, da rigiocare: controlla le condizioni del bookmaker.</small></p>';
		}
		return [ h, f ];
	}
	function render() {
		mark();
		popSync();
		menuQ();
		if ( ! pill ) {
			return;
		}
		var n = list.length, m = bb.op.length, c = cur( n > 1 && ! doppi() ? rank() : [] ), q = n && ! doppi() ? fmt( c ? c.t : total() ) : '';
		if ( top ) {
			top.querySelector( 'i' ).textContent = n;
			top.setAttribute( 'aria-label', 'Apri la schedina: ' + n + ( 1 === n ? ' esito' : ' esiti' ) );
		}
		pill.innerHTML = ( n || ! m ? ICO.schedina + '<span class="bns-n">' + n + '</span>' + ( q ? ' <strong>' + q + '</strong>' : '' ) : '' ) + ( m ? '<span class="bns-sigla">BB</span><span class="bns-n">' + m + '</span>' : '' ); // 0.9.281 (Carmelo): icona e sigla BB (0.9.282) al posto dei nomi, che restano nell'aria-label
		place();
		pill.setAttribute( 'aria-label', 'Apri la schedina: ' + n + ( 1 === n ? ' esito' : ' esiti' ) + ( q ? ', quota ' + q : '' ) + ( m ? ', ' + m + ' Bet Builder' : '' ) );
		var t = 's' === tab ? schTab() : [ bbTab(), '' ], was = ! drawer.hidden, sb = drawer.querySelector( '.bns-body' ), st = sb ? sb.scrollTop : 0, af = document.activeElement, fs = af && drawer.contains( af ) && ( af.dataset.st || af.dataset.of ) && af.id;
		drawer.classList.remove( 'is-via' ); // ridisegnato mentre si chiude: il pannello nuovo non ha l'animazione, si chiude subito
		drawer.innerHTML = '<div class="bns-panel"><div class="bns-h"><strong>' + ( 's' === tab ? 'La tua schedina' : 'Le tue combinazioni' ) + '</strong>' + ( 'b' === tab ? '<button type="button" class="bns-x bbs-aiuto" data-az="aiuto" aria-label="Come funziona il Bet Builder" title="Come funziona">?</button>' : '' ) + '<button type="button" class="bns-x" aria-label="Chiudi">×</button></div>'
			+ ( libriBb().length ? '<div class="bbs-tabs">' + [ [ 's', 'Schedina', n, 'Svuota la schedina' ], [ 'b', 'Bet Builder', m, 'Elimina tutti i Bet Builder' ] ].map( function ( x ) {
				return '<div class="bbs-tab' + ( tab === x[ 0 ] ? ' is-on' : '' ) + '"><button type="button" data-az="tab" data-k="' + x[ 0 ] + '" aria-pressed="' + ( tab === x[ 0 ] ) + '">' + x[ 1 ] + '<span>' + x[ 2 ] + '</span></button>' + ( x[ 2 ] ? '<button type="button" class="bbs-ce" data-az="svuota" data-k="' + x[ 0 ] + '" aria-label="' + x[ 3 ] + '" title="' + x[ 3 ] + '">' + ICO.cestino + '</button>' : '' ) + '</div>';
			} ).join( '' ) + '</div>' : '' )
			+ '<div class="bns-body">' + t[ 0 ] + '</div><div class="bns-foot">' + t[ 1 ] + '<p class="bns-adm">18+ | Gioca responsabilmente: il gioco può causare dipendenza patologica | <a href="https://www.adm.gov.it/portale/" target="_blank" rel="noopener">Probabilità di vincita</a> | Solo bookmaker con licenza ADM. Betnero riceve commissioni dagli operatori, senza influenza sui calcoli.</p></div></div>';
		win();
		drawer.hidden = ! was;
		sb = drawer.querySelector( '.bns-body' );
		sb.scrollTop = st; // 0.9.207 (Andrea): la schedina resta dov'era a ogni aggiornamento
		var bx = bcScroll && drawer.querySelector( '[data-det="bc"]' );
		if ( bx ) { // Bet-Check appena calcolato: si parte dal suo inizio
			sb.scrollTop += bx.getBoundingClientRect().top - sb.getBoundingClientRect().top - 8;
		}
		bcScroll = false;
		fs = fs && document.getElementById( fs );
		if ( fs ) { // la stima arriva mentre si scrive la puntata o la quota
			fs.focus();
			if ( fs.dataset.of ) {
				fs.setSelectionRange( 99, 99 );
			}
		}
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
		var su = document.querySelector( '.bn-totop' );
		if ( su ) { // 0.9.280: la freccia "torna su" del tema sta sopra il pulsante, non sotto
			su.style.setProperty( 'bottom', off + pill.offsetHeight + 12 + 'px', 'important' ); // important: bar.css lo usa nelle pagine con la barra dell'offerta
		}
	}

	function start() {
		build();
		render();
		if ( fromUrl() ) { // 0.9.220 (Carmelo): niente piu' riapertura automatica tra le pagine, con Velox arrivava al primo movimento del mouse e la pagina si stringeva
			open( true );
		} else if ( top && top.dataset.tap ) { // toccato prima che Velox caricasse questo file
			apriTop();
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
			if ( KEY === e.key || KB === e.key ) {
				creata = loadMe();
				list = load();
				bb = loadBb();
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

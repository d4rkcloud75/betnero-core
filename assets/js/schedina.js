/* Betnero Core 0.9.125: schedina salvata nel browser (localStorage), uguale su tutte le pagine. */
( function () {
	var KEY = 'bn_schedina', MAX = 30, list = load(), pill, drawer;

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
	function total() {
		return list.reduce( function ( t, x ) { return t * x.q; }, 1 );
	}
	function find( ev ) {
		for ( var i = 0; i < list.length; i++ ) {
			if ( String( list[ i ].ev ) === String( ev ) ) {
				return i;
			}
		}
		return -1;
	}

	/* "+" sulle quote: aggiunge, toglie, o cambia esito (un esito per partita) */
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.bns-add' ) : null;
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		var d = b.dataset, i = find( d.ev ), it = { ev: d.ev, es: d.es, q: parseFloat( d.q ), b: d.b, m: d.m, u: d.u, t: parseInt( d.t, 10 ) || 0, g: d.g || '', gb: d.gb ? 1 : 0, l: d.l || '' };
		if ( i > -1 && list[ i ].es === d.es ) {
			list.splice( i, 1 );
		} else if ( i > -1 ) {
			list[ i ] = it;
		} else if ( list.length < MAX ) {
			list.push( it );
		}
		save();
	} );

	function mark() {
		document.querySelectorAll( '.bns-add' ).forEach( function ( b ) {
			var i = find( b.dataset.ev ), on = i > -1 && list[ i ].es === b.dataset.es;
			if ( b.classList.contains( 'is-sel' ) !== on || ! b.hasAttribute( 'aria-pressed' ) ) { // solo se cambia, se no l'osservatore gira a vuoto
				b.classList.toggle( 'is-sel', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				b.textContent = on ? '✓' : '+';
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
			} else if ( t.closest( '.bns-clear' ) ) {
				list = [];
				save();
			}
		} );
		drawer.addEventListener( 'input', function ( e ) {
			if ( e.target.classList.contains( 'bns-stake' ) ) {
				win();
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
	function open( on ) {
		drawer.hidden = ! on || ! list.length;
		document.documentElement.classList.toggle( 'bns-lock', ! drawer.hidden );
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
		}
	}
	function render() {
		mark();
		if ( ! pill ) {
			return;
		}
		var n = list.length, tot = total();
		pill.hidden = ! n;
		pill.innerHTML = '<span class="bns-n">' + n + '</span> Schedina <strong>' + fmt( tot ) + '</strong>';
		pill.setAttribute( 'aria-label', 'Apri la schedina: ' + n + ( 1 === n ? ' evento' : ' eventi' ) + ', quota ' + fmt( tot ) );
		if ( ! n ) {
			open( false );
			return;
		}
		var stake = drawer.querySelector( '.bns-stake' ), sv = stake ? stake.value : '10', h = '';
		// 0.9.157: nuovo aspetto; sotto ogni quota il pulsante verso il bookmaker che la offre
		h += '<div class="bns-panel"><div class="bns-h"><strong>La tua schedina</strong><span class="bns-c">' + n + ( 1 === n ? ' evento' : ' eventi' ) + '</span><button type="button" class="bns-x" aria-label="Chiudi">×</button></div><div class="bns-body"><ul class="bns-list">';
		list.forEach( function ( x, i ) {
			var o = ( window.bnsBooks || {} )[ x.b ];
			if ( o && ! x.g ) { // 0.9.164: esiti senza link (salvati prima della 0.9.157): link e logo dal nome del bookmaker
				x.g = o.g;
				x.gb = o.gb;
				x.l = x.l || o.l;
			}
			var started = x.t && x.t * 1000 < Date.now(), bk = x.l ? '<img src="' + esc( x.l ) + '" alt="' + esc( x.b ) + '" loading="lazy">' : '<b>' + esc( x.b ) + '</b>';
			h += '<li class="bns-it"><div class="bns-top"><div class="bns-ev">' + ( x.u ? '<a href="' + esc( x.u ) + '">' + esc( x.m ) + '</a>' : '<span>' + esc( x.m ) + '</span>' ) + '<small>Esito <b>' + esc( x.es ) + '</b>' + ( started ? ' · <em>iniziata</em>' : '' ) + '</small></div><button type="button" class="bns-rm" data-i="' + i + '" aria-label="Togli ' + esc( x.m ) + '">×</button></div>';
			h += x.g && ! started
				? '<a class="bns-go" href="' + esc( x.g ) + '" rel="nofollow sponsored noopener"' + ( x.gb ? ' target="_blank"' : '' ) + ' title="Gioca su ' + esc( x.b ) + '"><span class="bns-bk">' + bk + '</span><strong>' + fmt( x.q ) + '</strong><span class="bns-cta">Gioca</span></a>'
				: '<div class="bns-go is-off"><span class="bns-bk">' + ( x.b ? bk : '' ) + '</span><strong>' + fmt( x.q ) + '</strong></div>';
			h += '</li>';
		} );
		h += '</ul><p class="bns-note">Quote migliori dei nostri bookmaker, anche di bookmaker diversi: giocando tutta la schedina su un solo bookmaker la quota totale può cambiare. Le quote si aggiornano ogni 10 minuti.</p>';
		h += '<button type="button" class="bns-clear">Svuota la schedina</button></div>';
		h += '<div class="bns-foot"><div class="bns-tot"><span>Quota totale</span><strong>' + fmt( tot ) + '</strong></div>';
		h += '<label class="bns-row"><span>Puntata</span><span class="bns-in"><input class="bns-stake" type="number" min="1" step="1" inputmode="decimal" value="' + esc( sv ) + '"><i>€</i></span></label>';
		h += '<div class="bns-row bns-wr"><span>Vincita potenziale</span><strong class="bns-win"></strong></div>';
		h += '<p class="bns-adm">18+ | Gioca responsabilmente | Solo bookmaker con licenza ADM</p></div></div>';
		var was = ! drawer.hidden;
		drawer.innerHTML = h;
		win();
		drawer.hidden = ! was;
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
		place();
		window.addEventListener( 'resize', place );
		window.addEventListener( 'scroll', place, { passive: true } );
		setInterval( place, 1500 ); // la barra dell'offerta compare dopo qualche secondo
		// le tabelle si ricaricano via REST: rimetto le spunte sui pulsanti nuovi
		new MutationObserver( function () {
			clearTimeout( start.t );
			start.t = setTimeout( mark, 50 );
		} ).observe( document.body, { childList: true, subtree: true } );
		// schedina cambiata in un'altra scheda del browser
		window.addEventListener( 'storage', function ( e ) {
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

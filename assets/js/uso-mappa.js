// 0.9.296: mappa dei clic sopra la pagina vera (Operatori > Comportamento). Solo per chi amministra: i visitatori non la caricano.
( function () {
	var M = window.bnMappa, G = window.bnUsoG, voci, max, tela, atteso = 0, colori, CAL = window.bnCalore;
	if ( ! M || ! G ) {
		return;
	}
	function leggi() {
		voci = Object.keys( M ).map( function ( k ) {
			var p = k.split( '|' );
			return { s: p[ 0 ], p: p[ 1 ], i: +p[ 2 ], n: M[ k ] };
		} );
		max = Math.max.apply( null, voci.map( function ( v ) { return v.n; } ).concat( 1 ) );
	}
	if ( 'esempio' === M ) { // 0.9.300: numeri finti ma sempre uguali, ricavati dal nome del punto; niente viene salvato
		M = {};
		window.addEventListener( 'load', function () {
			document.querySelectorAll( 'a[href],button,summary,select' ).forEach( function ( e, i ) {
				var k = window.bnUsoK( e ), h = window.innerWidth < 700 ? 7 : 3, j, n;
				for ( j = 0; j < k.length; j++ ) {
					h = ( h * 31 + k.charCodeAt( j ) ) % 9973;
				}
				n = Math.round( 420 * Math.pow( Math.abs( Math.sin( h ) * 1e4 ) % 1, 5 ) / ( 1 + i / 250 ) );
				if ( n > 2 ) {
					M[ k ] = n;
				}
			} );
			leggi();
		} );
	}
	leggi();
	tela = document.createElement( 'div' );
	tela.setAttribute( 'aria-hidden', 'true' );
	tela.style.cssText = 'position:fixed;inset:0;z-index:2147483647;pointer-events:none;overflow:hidden';
	document.body.appendChild( tela );
	function macchie( punti ) { // 0.9.302: vista Calore. Si disegna a meta' misura: e' sfumata, non si nota e pesa un quarto
		var c = tela.firstChild || tela.appendChild( document.createElement( 'canvas' ) ), x = c.getContext( '2d', { willReadFrequently: true } ), y, d, i, a;
		if ( ! colori ) {
			y = document.createElement( 'canvas' );
			y.width = 256;
			y.height = 1;
			y = y.getContext( '2d' );
			d = y.createLinearGradient( 0, 0, 256, 0 );
			[ [ 0, '#2b6cff' ], [ 0.3, '#18c8d8' ], [ 0.5, '#2fd15a' ], [ 0.72, '#ffe22e' ], [ 1, '#f0261a' ] ].forEach( function ( s ) { d.addColorStop( s[ 0 ], s[ 1 ] ); } );
			y.fillStyle = d;
			y.fillRect( 0, 0, 256, 1 );
			colori = y.getImageData( 0, 0, 256, 1 ).data;
		}
		c.style.cssText = 'width:100%;height:100%';
		c.width = Math.ceil( window.innerWidth / 2 );
		c.height = Math.ceil( window.innerHeight / 2 );
		punti.forEach( function ( p ) {
			var X = p[ 0 ] / 2, Y = p[ 1 ] / 2, R = p[ 2 ] / 2, g = x.createRadialGradient( X, Y, 0, X, Y, R );
			g.addColorStop( 0, 'rgba(0,0,0,' + ( 0.18 + 0.8 * p[ 3 ] ) + ')' );
			g.addColorStop( 1, 'rgba(0,0,0,0)' );
			x.fillStyle = g;
			x.fillRect( X - R, Y - R, 2 * R, 2 * R );
		} );
		d = x.getImageData( 0, 0, c.width, c.height );
		for ( i = 0; i < d.data.length; i += 4 ) {
			a = d.data[ i + 3 ];
			if ( a ) {
				d.data[ i ] = colori[ a * 4 ];
				d.data[ i + 1 ] = colori[ a * 4 + 1 ];
				d.data[ i + 2 ] = colori[ a * 4 + 2 ];
				d.data[ i + 3 ] = Math.min( 190, a * 1.5 );
			}
		}
		x.putImageData( d, 0, 0 );
	}
	function disegna() {
		var punti = [], h = '', L = window.innerWidth, A = window.innerHeight, gruppi = {};
		atteso = 0;
		voci.forEach( function ( v ) {
			var g = v.s + '|' + v.p, e = ( gruppi[ g ] = gruppi[ g ] || G( v.s, v.p ) )[ v.i ], r = e && e.getBoundingClientRect(), x, y, q, f;
			if ( ! r || ! r.width || ! r.height ) {
				return;
			}
			x = r.left + r.width / 2;
			y = r.top + r.height / 2;
			q = x >= 0 && y >= 0 && x < L && y < A && document.elementFromPoint( x, y );
			if ( ! q || ! ( e.contains( q ) || q.contains( e ) ) ) {
				return; // fuori vista, in un carosello o sotto un altro riquadro
			}
			f = Math.sqrt( v.n / max );
			if ( CAL ) {
				punti.push( [ x, y, Math.max( 26, Math.min( 60, r.width / 2.6 ) ), f ] );
				return;
			}
			h += '<div style="position:absolute;box-sizing:border-box;left:' + r.left + 'px;top:' + r.top + 'px;width:' + r.width + 'px;height:' + r.height + 'px;border:1.5px solid rgba(154,52,18,' + ( 0.45 + 0.55 * f ) + ');border-radius:8px;background:rgba(217,83,30,' + ( 0.15 + 0.5 * f ) + ')"><b style="position:absolute;top:-9px;right:-5px;padding:0 6px;border:1px solid #9A3412;border-radius:9px;background:#fff;color:#7C2D12;font:700 11px/16px system-ui,sans-serif">' + v.n.toLocaleString( 'it-IT' ) + '</b></div>';
		} );
		if ( CAL ) {
			h = L + 'x' + A + ' ' + punti.join( ';' );
			if ( h !== tela.bnH ) {
				tela.bnH = h;
				macchie( punti );
			}
		} else if ( h !== tela.bnH ) {
			tela.innerHTML = tela.bnH = h;
		}
	}
	function presto() {
		atteso = atteso || requestAnimationFrame( disegna );
	}
	window.addEventListener( 'scroll', presto, { passive: true, capture: true } );
	window.addEventListener( 'resize', presto );
	setInterval( presto, 700 ); // schede aperte, finestre, contenuti arrivati dopo
	document.addEventListener( 'click', function ( e ) { // le schede si aprono, i link no: la mappa resta su questa pagina
		if ( e.target.closest && e.target.closest( 'a[href]' ) ) {
			e.preventDefault();
		}
	}, true );
	presto();
}() );

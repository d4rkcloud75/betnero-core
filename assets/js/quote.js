/* Betnero Core: quote sempre fresche anche sulle pagine in cache (ricarica i blocchi via REST). */
( function () {
	function load( box ) {
		var url = box.getAttribute( 'data-url' );
		if ( box.hasAttribute( 'data-top' ) ) {
			url += '?a=' + encodeURIComponent( box.getAttribute( 'data-top' ) );
		} else if ( box.hasAttribute( 'data-qm' ) ) {
			url += '?a=' + encodeURIComponent( box.getAttribute( 'data-qm' ) ) + '&post=' + encodeURIComponent( box.getAttribute( 'data-qmpost' ) || '0' );
		} else if ( box.hasAttribute( 'data-tab' ) ) {
			url += '?a=' + encodeURIComponent( box.getAttribute( 'data-tab' ) );
		} else {
			url += '?post=' + encodeURIComponent( box.getAttribute( 'data-post' ) ) + '&tipo=' + encodeURIComponent( box.getAttribute( 'data-tipo' ) ) + '&mercato=' + encodeURIComponent( box.getAttribute( 'data-mercato' ) || 'auto' );
			// 0.9.44: versione dell'articolo nell'indirizzo, cosi' il browser non riusa la risposta in cache di prima di una modifica
			if ( box.hasAttribute( 'data-v' ) ) {
				url += '&v=' + encodeURIComponent( box.getAttribute( 'data-v' ) );
			}
		}
		fetch( url, { credentials: 'omit', cache: box.bnLive ? 'no-cache' : 'default' } ).then( function ( r ) {
			return r.ok ? r.json() : null;
		} ).then( function ( j ) {
			if ( j && j.html ) {
				box.innerHTML = j.html;
			}
			box.style.opacity = '';
		} ).catch( function () {
			box.style.opacity = '';
		} );
	}
	// 0.9.95: calendario della tabella di tutti gli sport (giorno prima / dopo)
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.bnq-dnav button[data-g]' ) : null;
		var box = b ? b.closest( '.bnq-live[data-tab]' ) : null;
		if ( ! box || b.disabled ) {
			return;
		}
		var a = JSON.parse( box.getAttribute( 'data-tab' ) );
		a.giorno = parseInt( b.getAttribute( 'data-g' ), 10 );
		box.setAttribute( 'data-tab', JSON.stringify( a ) );
		box.style.opacity = '.5';
		load( box );
	} );
	// 0.9.121: filtri del Radar (Tutti, In calo, Valore, Crolli forti)
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.bnr-filtri button[data-f]' ) : null;
		if ( ! b ) {
			return;
		}
		var box = b.closest( '.bnr' ), f = b.getAttribute( 'data-f' ), n = 0;
		box.querySelectorAll( '.bnr-filtri button' ).forEach( function ( x ) {
			x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
		} );
		box.querySelectorAll( '.bnr-card' ).forEach( function ( c ) {
			var ok = 'tutti' === f || ( ' ' + c.getAttribute( 'data-s' ) + ' ' ).indexOf( ' ' + f + ' ' ) > -1;
			c.hidden = ! ok;
			n += ok ? 1 : 0;
		} );
		box.querySelector( '.bnr-vuoto' ).hidden = n > 0;
	} );
	function start() {
		document.querySelectorAll( '.bnq-live[data-post], .bnq-live[data-tab], .bnq-live[data-qm], .bnq-live[data-top]' ).forEach( load );
		// 0.9.132: con una partita in corso il blocco si ricarica ogni minuto (risultato live).
		setInterval( function () {
			document.querySelectorAll( '.bnq-live[data-post], .bnq-live[data-tab]' ).forEach( function ( box ) {
				if ( ! document.hidden && box.querySelector( '[data-bnl]' ) ) {
					box.bnLive = true;
					load( box );
				}
			} );
		}, 60000 );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();

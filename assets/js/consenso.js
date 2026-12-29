// 0.9.298: banner dei cookie (inc/consenso.php), scritto in pagina per intero.
( function () {
	var B = document.getElementById( 'bnck' ), T = B.querySelector( 'strong' ), O = B.querySelector( '.bnck-ora' ), X = B.querySelector( '.bnck-x' ), da = null;
	function scelta() {
		var m = document.cookie.match( /(?:^|;\s*)bn_consenso=(si|no)/ );
		return m ? m[ 1 ] : /(?:^|;\s*)cookie_notice_accepted=false/.test( document.cookie ) ? 'no' : ''; // il rifiuto dato al banner di prima resta
	}
	function apri( pref ) {
		var s = scelta();
		T.textContent = pref ? 'Preferenze cookie' : 'I cookie su Betnero';
		O.textContent = ! pref ? '' : 'Adesso: ' + ( s ? 'statistiche ' + ( 'si' === s ? 'accettate' : 'rifiutate' ) : 'nessuna scelta' );
		X.setAttribute( 'aria-label', s ? 'Chiudi' : 'Chiudi e rifiuta' );
		B.hidden = false;
	}
	function chiudi() {
		B.hidden = true;
		if ( da ) {
			da.focus();
			da = null;
		}
	}
	function scegli( s ) {
		document.cookie = 'bn_consenso=' + s + ';path=/;max-age=15552000;secure;samesite=lax'; // vale subito; poi lo riscrive il server
		if ( 'no' === s ) {
			document.cookie.split( /;\s*/ ).forEach( function ( c ) { // via quelli di Google Analytics
				if ( /^_ga/.test( c ) ) {
					[ '', ';domain=' + location.hostname, ';domain=' + location.hostname.replace( /^www/, '' ) ].forEach( function ( d ) { document.cookie = c.split( '=' )[ 0 ] + '=;path=/;max-age=0' + d; } );
				}
			} );
		}
		document.dispatchEvent( new CustomEvent( 'setCookieNotice', { detail: { value: 'si' === s } } ) ); // lo stesso avviso che ascolta inc/analytics.php
		fetch( window.bnConsUrl, { method: 'POST', body: s, keepalive: true } ).catch( function () {} );
		chiudi();
	}
	B.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( b === X && scelta() ) {
			chiudi();
		} else if ( b ) {
			scegli( b.getAttribute( 'data-si' ) || 'no' );
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest && e.target.closest( '.bnck-apri' );
		if ( b ) {
			da = b;
			apri( true );
			T.focus();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! B.hidden && da ) {
			chiudi();
		}
	} );
	if ( ! scelta() ) {
		apri();
	}
}() );

/* Betnero Core: avvisi Telegram sulla quota nelle card del Radar (0.9.290). Il pannello nasce dai dati del "+" della schedina. */
( function () {
	var C = window.bnTg, tok = '', miei = [], nuovo = {}, giri = 0, timer = 0;
	if ( ! C || ! window.crypto || ! window.fetch ) {
		return;
	}
	if ( ! C.pub ) { // in prova: solo con ?prova-avvisi=1, poi per tutta la visita
		try {
			if ( /[?&]prova-avvisi=1/.test( location.search ) ) {
				sessionStorage.setItem( 'bnTgProva', '1' );
			}
			if ( ! sessionStorage.getItem( 'bnTgProva' ) ) {
				return;
			}
		} catch ( e ) {
			return;
		}
	}
	function leggi( k ) {
		try {
			return localStorage.getItem( k ) || '';
		} catch ( e ) {
			return '';
		}
	}
	function scrivi( k, v ) {
		try {
			v ? localStorage.setItem( k, v ) : localStorage.removeItem( k );
		} catch ( e ) {}
	}
	function caso() {
		return Array.prototype.map.call( crypto.getRandomValues( new Uint8Array( 16 ) ), function ( x ) {
			return ( '0' + x.toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}
	function esc( s ) {
		return String( s ).replace( /[&<>"]/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
		} );
	}
	function fmt( n ) {
		return Number( n ).toFixed( 2 ).replace( '.', ',' );
	}
	function nome( es ) {
		return /^[1X2]$/.test( es ) ? 'Segno ' + es : es;
	}
	function chiama( via, dati ) {
		dati.tok = tok;
		return fetch( C.url + via, { method: 'POST', credentials: 'omit', keepalive: true, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( dati ) } ).then( function ( r ) {
			return r.json();
		} ).catch( function () {
			return { errore: 'Connessione non riuscita, riprova.' };
		} );
	}
	tok = leggi( 'bnTgTok' );

	/* Esiti del mercato, dai pulsanti "+" della card */
	function esiti( d ) {
		return Array.prototype.map.call( d.parentNode.querySelectorAll( '.bns-add' ), function ( b ) {
			return { ev: +b.getAttribute( 'data-ev' ), es: b.getAttribute( 'data-es' ), q: +b.getAttribute( 'data-q' ), b: b.getAttribute( 'data-b' ), t: +b.getAttribute( 'data-t' ) };
		} );
	}
	function link() {
		return 'https://t.me/' + C.bot + '?start=' + nuovo.c;
	}

	function form( d, msg ) {
		var L = esiti( d ), i = Math.min( +( d.bnI || 0 ), L.length - 1 ), x = L[ i ];
		var v = d.bnV || fmt( Math.ceil( x.q * 1.05 * 20 - 1e-6 ) / 20 ); // proposta: 5% sopra la migliore, a passi di 0,05
		nuovo.c = nuovo.c || caso();
		return '<div class="bnr-tg-f"><div class="bnr-tg-e" role="group" aria-label="Esito"><span>Esito</span>' + L.map( function ( y, k ) {
			return '<button type="button" data-tg="es" data-i="' + k + '" aria-pressed="' + ( k === i ) + '">' + esc( y.es ) + '</button>';
		} ).join( '' ) + '</div><p>Quota migliore ora: <b>' + fmt( x.q ) + '</b> su ' + esc( x.b ) + '</p>'
			+ '<label class="bnr-tg-l">Avvisami su Telegram se sale a:<input type="text" inputmode="decimal" autocomplete="off" maxlength="7" value="' + esc( v ) + '"' + ( msg ? ' aria-invalid="true"' : '' ) + '></label>'
			+ '<p class="bnr-tg-k" role="alert">' + esc( msg || '' ) + '</p>'
			+ '<a class="bnr-tg-go" data-tg="via" href="' + link() + '" target="_blank" rel="noopener">📲 Attiva Alert Telegram</a>'
			+ '<p class="bnr-tg-n">Un solo messaggio, prima dell\'inizio della partita. Lo cancelli quando vuoi.' + ( C.privacy ? ' <a href="' + esc( C.privacy ) + '">Privacy</a>' : '' ) + '</p></div>';
	}
	function pannello( d, msg ) {
		var L = esiti( d ), box = d.querySelector( '.bnr-tg-b' ), h = '';
		if ( ! L.length ) {
			return;
		}
		var qui = miei.filter( function ( a ) {
			return a.ev === L[ 0 ].ev && L.some( function ( x ) {
				return x.es === a.es;
			} );
		} );
		var attesa = qui.filter( function ( a ) {
			return ! a.attivo;
		} ).pop();
		qui = qui.filter( function ( a ) {
			return a.attivo;
		} );
		qui.forEach( function ( a ) {
			h += '<div class="bnr-tg-ok"><span>✅ <b>Alert attivo</b><br>' + esc( nome( a.es ) ) + ' · quota ' + fmt( a.q ) + '</span><button type="button" data-tg="no" data-c="' + esc( a.c ) + '" aria-label="' + esc( 'Elimina l\'alert ' + nome( a.es ) + ' a ' + fmt( a.q ) ) + '">Elimina</button></div>';
		} );
		if ( attesa && ! d.bnAltro ) {
			h += '<p class="bnr-tg-t">Ultimo passo: su Telegram premi <b>AVVIA</b></p><p>' + esc( nome( attesa.es ) ) + ' · quota <b>' + fmt( attesa.q ) + '</b></p>'
				+ '<a class="bnr-tg-go" href="https://t.me/' + esc( C.bot ) + '?start=' + esc( attesa.c ) + '" target="_blank" rel="noopener">Apri Telegram</a>'
				+ '<p class="bnr-tg-n">Serve solo la prima volta. <button type="button" data-tg="no" data-c="' + esc( attesa.c ) + '">Annulla</button></p>';
		} else if ( qui.length && ! d.bnAltro ) {
			h += '<p class="bnr-tg-n">Ti scriviamo su Telegram appena un bookmaker ci arriva.</p><button type="button" class="bnr-tg-alt" data-tg="altro">+ Aggiungi un altro alert</button>';
		} else {
			h += form( d, msg );
		}
		box.innerHTML = h;
	}
	function tutti() {
		document.querySelectorAll( '.bnr-tg[open]' ).forEach( function ( d ) {
			if ( ! d.contains( document.activeElement ) || 'INPUT' !== document.activeElement.tagName ) {
				pannello( d );
			}
		} );
	}
	function aggiorna() {
		return tok ? chiama( 'miei', {} ).then( function ( j ) {
			if ( j.avvisi ) {
				arrivati( j.avvisi );
			}
		} ) : Promise.resolve();
	}
	function arrivati( l ) {
		var prima = JSON.stringify( miei );
		miei = l;
		if ( l.some( function ( a ) {
			return a.attivo;
		} ) ) {
			scrivi( 'bnTgOk', '1' );
		}
		if ( prima !== JSON.stringify( miei ) ) {
			tutti();
		}
	}
	/* Dopo AVVIA la card si aggiorna da sola: ogni 5 secondi, per 2 minuti, e quando si torna sulla pagina */
	function inAttesa() {
		return miei.some( function ( a ) {
			return ! a.attivo;
		} );
	}
	function guarda() {
		clearInterval( timer );
		giri = 0;
		timer = setInterval( function () {
			if ( ++giri > 24 || ! inAttesa() ) {
				clearInterval( timer );
			} else if ( ! document.hidden ) {
				aggiorna();
			}
		}, 5000 );
	}
	document.addEventListener( 'visibilitychange', function () {
		if ( ! document.hidden && inAttesa() ) {
			aggiorna();
		}
	} );

	function attiva( e, d ) {
		var L = esiti( d ), x = L[ Math.min( +( d.bnI || 0 ), L.length - 1 ) ], inp = d.querySelector( 'input' ), q = Math.round( parseFloat( inp.value.replace( ',', '.' ) ) * 100 ) / 100, err = '';
		d.bnV = inp.value;
		if ( ! ( q > 1 ) || q > 1000 ) {
			err = 'Scrivi una quota, per esempio ' + fmt( x.q + 0.2 ) + '.';
		} else if ( q <= x.q ) {
			err = 'Quota già a ' + fmt( x.q ) + ' su ' + x.b + ': scegline una più alta.';
		}
		if ( err || d.bnOcc ) {
			e.preventDefault();
			if ( err ) {
				pannello( d, err );
				d.querySelector( 'input' ).focus();
			}
			return;
		}
		if ( ! tok ) {
			tok = caso();
			scrivi( 'bnTgTok', tok );
		}
		var c = nuovo.c, gia = leggi( 'bnTgOk' );
		if ( gia ) {
			e.preventDefault(); // browser gia' collegato: Telegram non si apre
		}
		nuovo.c = '';
		d.bnOcc = true;
		chiama( 'crea', { codice: c, ev: x.ev, es: x.es, q: q } ).then( function ( j ) {
			d.bnOcc = false;
			if ( j.stato ) {
				d.bnV = '';
				d.bnAltro = false;
				miei.push( { c: c, ev: x.ev, es: x.es, q: q, attivo: 'attivo' === j.stato } );
				if ( 'attivo' !== j.stato ) {
					scrivi( 'bnTgOk', '' ); // collegamento tolto con /stop: si ripassa da Telegram
					aggiorna(); // gli alert di prima non ci sono piu'
					guarda();
				}
			}
			pannello( d, j.errore || ( j.stato ? '' : 'Non siamo riusciti a salvare l\'alert, riprova.' ) );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.bnr-tg [data-tg]' ) : null;
		if ( ! b ) {
			return;
		}
		var d = b.closest( '.bnr-tg' ), k = b.getAttribute( 'data-tg' );
		if ( 'via' === k ) {
			attiva( e, d );
		} else if ( 'es' === k ) {
			d.bnI = b.getAttribute( 'data-i' );
			d.bnV = '';
			pannello( d );
			d.querySelector( '[data-i="' + d.bnI + '"]' ).focus();
		} else if ( 'altro' === k ) {
			d.bnAltro = true;
			pannello( d );
		} else {
			b.disabled = true;
			chiama( 'elimina', { codice: b.getAttribute( 'data-c' ) } ).then( function ( j ) {
				b.disabled = false;
				if ( j.avvisi ) {
					arrivati( j.avvisi );
				}
			} );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) { // Invio nel campo = pulsante
		if ( 'Enter' === e.key && e.target.closest && e.target.closest( '.bnr-tg-l' ) ) {
			e.preventDefault();
			e.target.closest( '.bnr-tg' ).querySelector( '[data-tg="via"]' ).click();
		}
	} );
	document.addEventListener( 'toggle', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'bnr-tg' ) && e.target.open ) {
			pannello( e.target );
			aggiorna();
		}
	}, true );

	function metti() {
		document.querySelectorAll( '.bnr-card .bnr-mk' ).forEach( function ( m ) {
			var b = m.querySelector( '.bns-add' );
			if ( ! b || m.querySelector( '.bnr-tg' ) || +b.getAttribute( 'data-t' ) * 1000 < Date.now() ) {
				return;
			}
			m.insertAdjacentHTML( 'beforeend', '<details class="bnr-tg"><summary>🔔 Avvisami se la quota sale</summary><div class="bnr-tg-b"></div></details>' );
		} );
	}
	document.addEventListener( 'bnq:load', metti ); // il Radar si ricarica dopo l'apertura della pagina
	metti();
} )();

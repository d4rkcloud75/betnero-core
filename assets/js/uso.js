// 0.9.293: conteggi anonimi di uso (inc/uso.php). Niente cookie, niente salvato nel browser, nessun codice del visitatore, nessun testo scritto o letto dalla persona: solo etichette fisse.
( function () {
	var C = window.bnUso, n = {}, visti = {}, giu = 0, inizio = false, ultimo = null, colpi = 0, quando = 0;
	// Punto toccato, per la mappa: tipo di elemento, indirizzo se e' un link fisso del sito, posizione tra quelli uguali. Partite e quote cambiano ogni giorno: per loro conta il posto.
	function indirizzo( e ) {
		return 'A' === e.tagName && e.host === location.host && '#' !== ( e.getAttribute( 'href' ) || '' )[ 0 ] && ! /^\/visita\/|^\/scommesse-sportive\/[^/]+\/[^/]+\/./.test( e.pathname ) ? e.pathname : '';
	}
	function gruppo( s, p ) {
		return [].filter.call( document.querySelectorAll( s ), function ( e ) { return indirizzo( e ) === p; } );
	}
	function classe( e ) {
		return [].find.call( e.classList, function ( c ) { return /^(bn|bbs)[a-z0-9]*-?[a-z0-9-]*$/.test( c ); } );
	}
	function chiave( e ) {
		var tag = e.tagName.toLowerCase(), s = classe( e ), su = e.parentElement, p = indirizzo( e );
		s = s ? tag + '.' + s : '';
		while ( ! s && su ) {
			s  = classe( su ) ? '.' + classe( su ) + ' ' + tag : '';
			su = su.parentElement;
		}
		s = s || tag;
		return s + '|' + p + '|' + gruppo( s, p ).indexOf( e );
	}
	if ( C && C.k ) { // pagina aperta con la mappa: qui non si conta
		window.bnUsoG = gruppo;
		window.bnUsoK = chiave;
		return;
	}
	if ( ! C || ! navigator.sendBeacon || navigator.webdriver || navigator.globalPrivacyControl || document.body.classList.contains( 'logged-in' ) ) {
		return;
	}
	// dal piu' preciso al piu' generico: vale il primo che contiene l'elemento
	var NOMI = [
		[ '.bns-pill,.bns-apri', 'Schedina aperta' ],
		[ '.bns-drawer .bbs-piu', 'Quota messa nel Bet Builder' ],
		[ '.bbs-piu[aria-expanded]', 'Finestra quota: scelta del Bet Builder' ],
		[ '.bbs-piu,.bbs-menu', 'Quota messa nel Bet Builder' ],
		[ '.bnqp-add.is-sel', 'Quota tolta dalla schedina' ],
		[ '.bnqp-add', 'Quota messa in schedina' ],
		[ '.bns-meg', 'Multipla equilibrata creata' ],
		[ '.bnqp-go', 'Finestra quota: vai dal bookmaker' ],
		[ '.bnqp', 'Finestra quota: altro' ],
		[ '.bns-drawer a[href*="/visita/"]', 'Schedina: vai dal bookmaker' ],
		[ '.bns-drawer', 'Schedina: altri comandi' ],
		[ '.bnr .bns-add', 'Radar: pulsante "+"' ],
		[ '.bnr-mercati', 'Radar: cambio mercato' ],
		[ '.bnr-filtri', 'Radar: filtri' ],
		[ '.bnr-tg,.bnr-tg-b', 'Radar: avviso Telegram' ],
		[ '.bnr-conf a', 'Radar: vai dal bookmaker' ],
		[ '.bnr-conf', 'Radar: confronta i bookmaker' ],
		[ '.bnr-head', 'Radar: nome della partita' ],
		[ '.bnr', 'Radar: altro' ],
		[ '.bnq-oc,.bnm-odd,.bnf-odds,.bnm-om-o,.bns-add', 'Quote delle partite' ],
		[ '.bnq-go', 'Pulsante "Quote"' ],
		[ '.bnf-list', 'Partite in evidenza' ],
		[ '.bnm-lines,.bnm-mk', 'Apertura e linee dei mercati' ],
		[ '.bnw-tabs', 'Precedenti e forma' ],
		[ '.bnm-others-m,.bnm-next', 'Altre partite' ],
		[ '.bnq-lgh', 'Nome del campionato' ],
		[ '.bnqc-tabs', 'Partite e Classifica' ],
		[ '.bnq-dnav,.bnq-moreb', 'Cambio giorno e altri eventi' ],
		[ '.bns-nav,.bns-mob', 'Menu Sport e campionati' ],
		[ '.bnk-rev,.bnb-rev', 'Operatori: recensione' ],
		[ '.bnk-filters,.bnk-tabs,.bnk-tutti', 'Operatori: filtri' ],
		[ 'main a[href*="/visita/"],.bnb-bar a[href*="/visita/"]', 'Operatori: vai al sito' ],
		[ '.bnl,.bn-card2,.bn-pn', 'Articoli e pronostici' ],
		[ '.bn-guide-item,.bnm-faq,main summary', 'Domande frequenti e guide' ],
		[ '.bn-mbar', 'Barra in basso del telefono' ],
		[ '.bn-search', 'Ricerca' ],
		[ '.custom-logo-link', 'Logo Betnero' ],
		[ '.bn-header', 'Menu principale' ],
		[ '.bn-footer', 'Fondo pagina' ],
		[ '.bn-bc', 'Percorso in alto' ],
		[ '.bn-totop', 'Torna su' ],
		[ '#cookie-notice', 'Banner dei cookie' ],
		[ '.bnck,.bnck-apri', 'Banner cookie' ],
		[ 'a[href*="/visita/"]', 'Altri link ai bookmaker' ],
		[ 'main a', 'Link nel testo' ]
	], CLICCA = 'a[href],button,summary,select,input,textarea,label,[role=button],[data-href],video,iframe',
	// blocchi delle pagine partita, che stanno tutte sotto una voce sola: i loro titoli cambiano a ogni partita
	BLOCCHI = [ [ '.bnm-mk', 'Quote per mercato' ], [ '.bnw', 'Precedenti e forma' ], [ '.bnf-list', 'Partite in evidenza' ], [ '.bnb-card', 'Bonus a confronto' ], [ '.bnm-others-m', 'Altre partite' ], [ '.bn-footer', 'Fondo pagina' ] ];
	function nome( e, no ) {
		for ( var i = 0; i < NOMI.length; i++ ) {
			if ( e.closest( NOMI[ i ][ 0 ] ) ) {
				return NOMI[ i ][ 1 ];
			}
		}
		return no;
	}
	function piu( tipo, voce ) {
		var k = tipo + '|' + voce;
		n[ k ] = ( n[ k ] || 0 ) + 1;
	}
	function una( tipo, voce ) { // una volta sola per pagina vista
		if ( ! visti[ tipo + voce ] ) {
			visti[ tipo + voce ] = 1;
			piu( tipo, voce );
		}
	}
	function daDove() {
		var nav = performance.getEntriesByType && performance.getEntriesByType( 'navigation' )[ 0 ], u, h;
		if ( nav && ( 'reload' === nav.type || 'back_forward' === nav.type ) ) {
			return 'Ritorno o ricarica';
		}
		if ( ! document.referrer ) {
			return 'Diretto';
		}
		try {
			u = new URL( document.referrer );
		} catch ( e ) {
			return 'Altri siti';
		}
		h = u.hostname;
		return h === location.hostname ? u.pathname
			: /(^|\.)(google|bing|duckduckgo|yahoo|ecosia|qwant|yandex|startpage)\./.test( h ) ? 'Motori di ricerca'
			: /(^|\.)(chatgpt\.com|openai\.com|perplexity\.ai|claude\.ai|gemini\.google\.com|copilot\.microsoft\.com)$/.test( h ) ? 'Assistenti AI'
			: /(^|\.)(facebook\.com|instagram\.com|t\.co|x\.com|twitter\.com|t\.me|telegram\.org|tiktok\.com|youtube\.com|reddit\.com|linkedin\.com)$/.test( h ) ? 'Social' : 'Altri siti';
	}
	function scorri() {
		giu = Math.max( giu, window.scrollY + window.innerHeight );
	}
	function invia() {
		var no = /(?:^|;\s*)bn_consenso=no/.test( document.cookie ) || ( /(?:^|;\s*)cookie_notice_accepted=false/.test( document.cookie ) && ! /(?:^|;\s*)bn_consenso=si/.test( document.cookie ) ), alto = document.documentElement.scrollHeight; // chi ha premuto Rifiuto non si conta
		if ( no || ! inizio ) {
			n = {};
			return;
		}
		scorri();
		[ 25, 50, 75, 100 ].forEach( function ( p ) {
			if ( giu >= alto * Math.min( p, 97 ) / 100 ) {
				una( 's', String( p ) );
			}
		} );
		function sezione( e, t ) {
			if ( e && t && e.getClientRects().length && e.getBoundingClientRect().top + window.scrollY < giu ) {
				una( 'h', t );
			}
		}
		if ( C.g ) {
			BLOCCHI.forEach( function ( b ) { sezione( document.querySelector( b[ 0 ] ), b[ 1 ] ); } );
		} else {
			sezione( document.querySelector( '.bnr' ), 'Radar quote' );
			[].slice.call( document.querySelectorAll( 'main h2' ), 0, 25 ).forEach( function ( h ) { sezione( h, h.textContent.replace( /\s+/g, ' ' ).trim().slice( 0, 80 ) ); } );
		}
		var r = Object.keys( n ).map( function ( k ) { return [ k[ 0 ], k.slice( 2 ), n[ k ] ]; } );
		n = {};
		if ( r.length ) {
			navigator.sendBeacon( C.u, JSON.stringify( { p: C.p, f: C.f, d: window.matchMedia( '(max-width: 767px)' ).matches ? 't' : 'c', r: r } ) );
		}
	}
	document.addEventListener( 'click', function ( e ) {
		var t = e.target, a;
		if ( ! t.closest || ! e.isTrusted ) {
			return;
		}
		if ( t.closest( CLICCA ) ) {
			t = t.closest( CLICCA );
			piu( 'c', nome( t, 'Altri pulsanti' ) );
			piu( 'm', chiave( t ) );
			a = t.closest( 'a[href*="/visita/"]' );
			// nelle liste la quota apre la finestra: verso il bookmaker si va da li', o con un clic che apre una scheda nuova
			if ( a && ( ! a.matches( '.bnq-ocw > a,a.bnm-odd,.bnf-odds > a,a.bnm-om-o' ) || e.ctrlKey || e.metaKey ) ) {
				piu( 'b', a.pathname.split( '/visita/' )[ 1 ].replace( /[^a-z0-9-].*$/, '' ) );
			}
			return;
		}
		// clic a vuoto: tre di fila sullo stesso punto che non fa nulla
		colpi = t === ultimo && e.timeStamp - quando < 1000 ? colpi + 1 : 1;
		ultimo = t;
		quando = e.timeStamp;
		if ( 3 === colpi ) {
			piu( 'z', ( t.closest( '.bn-crest' ) ? 'Stemma della squadra' : t.closest( 'img,svg,picture' ) ? 'Immagine' : 'Testo o riquadro' ) + ' · ' + nome( t, 'Contenuto della pagina' ) );
		}
	}, true );
	function via() {
		inizio = true;
		piu( 'v', '' );
		piu( 'd', daDove() );
		scorri();
		window.addEventListener( 'scroll', scorri, { passive: true } );
		document.addEventListener( 'visibilitychange', function () {
			if ( 'hidden' === document.visibilityState ) {
				invia();
			}
		} );
		window.addEventListener( 'pagehide', invia );
	}
	if ( document.prerendering ) {
		document.addEventListener( 'prerenderingchange', via, { once: true } );
	} else {
		via();
	}
}() );

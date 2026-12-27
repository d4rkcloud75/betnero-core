// Prova "Ho già un conto su…" e Copertura Live sul sito vero, con schedina.js e schedina.css di questa cartella.
// Uso: node tools/test-schedina.js (serve Playwright). Esce con errore se un testo o un colore cambia.
const { chromium, devices } = require( 'playwright' ), fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert' );
const file = f => fs.readFileSync( path.join( __dirname, '../assets', f ), 'utf8' );
const URL_ = 'https://www.betnero.it/scommesse-sportive/calcio/serie-a.html?nc=';
// Puntata 10, vincita 288,21: quota live, Cash-Out, classe, testo
const CASI = [
	[ '3,05', '', 'bns-copv', 'Copertura in attivo: saldo netto di almeno +183,71 € con qualunque risultato.' ],
	[ '7', '', 'bns-copv', 'Copertura in attivo: saldo netto di almeno +237,02 € con qualunque risultato.' ], // 41,17 x 7 = 288,19
	[ '3,05', '150', 'bns-copv', 'Copertura più favorevole: +43,71 € rispetto al Cash-Out (saldo netto +183,71 €).' ],
	[ '1,35', '120', 'bns-copv', 'Cash-Out più favorevole: +45,28 € rispetto alla copertura (saldo netto +110,00 €), senza importi aggiuntivi.' ],
	[ '1,02', '2', 'bns-copv is-warn', 'Entrambe le opzioni sono in perdita: la copertura limita la perdita a −4,35 € (3,65 € in meno rispetto al Cash-Out), ma richiede altri 282,56 €.' ],
	[ '1,02', '', 'bns-copv is-warn', 'Attenzione: copertura in perdita. A questa quota la copertura porta a una perdita di −4,35 € e richiede altri 282,56 €: sconsigliata.' ],
	[ '1,02', '50', 'bns-copv', 'Cash-Out più favorevole: +44,35 € rispetto alla copertura (saldo netto +40,00 €), senza importi aggiuntivi.' ],
	[ '1,02', '9', 'bns-copv is-warn', 'Entrambe le opzioni sono in perdita: il Cash-Out limita la perdita a −1,00 €, 3,35 € in meno rispetto alla copertura, senza importi aggiuntivi.' ],
	[ '1', '', 'bns-fuori', 'Inserisci una quota live superiore a 1,00 per calcolare la copertura.' ],
];
( async () => {
	const b = await chromium.launch();
	try {
		const c = await b.newContext( { ...devices[ 'iPhone 13' ] } ), p = await c.newPage(), errs = [];
		p.on( 'pageerror', e => errs.push( e.message ) );
		await c.route( /schedina(\.min)?\.js/, r => r.fulfill( { contentType: 'application/javascript', body: file( 'js/schedina.js' ) } ) );
		await c.route( /schedina(\.min)?\.css/, r => r.fulfill( { contentType: 'text/css', body: file( 'css/schedina.css' ) } ) );
		const click = s => p.evaluate( q => document.querySelector( q ).click(), s );
		const sub = () => p.evaluate( () => document.querySelector( '.bns-conti summary small' ).textContent );
		const apri = async () => {
			await p.goto( URL_ + Date.now(), { waitUntil: 'networkidle', timeout: 90000 } );
			await p.mouse.move( 100, 300 ); // Velox avvia gli script al primo movimento
			await p.mouse.move( 120, 340 );
			await p.waitForSelector( '.bns-pill', { state: 'attached' } );
			await p.waitForTimeout( 1000 );
		};
		await apri();
		await p.evaluate( () => {
			const ev = new Set();
			document.querySelectorAll( '.bns-add' ).forEach( a => {
				if ( ev.size < 3 && ! ev.has( a.dataset.ev ) && / 1$/.test( a.getAttribute( 'aria-label' ) || '' ) ) {
					ev.add( a.dataset.ev );
					a.click();
				}
			} );
		} );
		await click( '.bns-pill' );
		await p.waitForSelector( '.bns-ct', { state: 'attached' } );

		// 0.9.259: da telefono Tab non esce dal pannello, nelle due direzioni
		for ( const k of [ 'Tab', 'Shift+Tab' ] ) {
			const visti = new Set();
			for ( let i = 0; i < 45; i++ ) {
				await p.keyboard.press( k );
				const [ dentro, t ] = await p.evaluate( () => [ !! document.activeElement.closest( '.bns-drawer[aria-modal=true]' ), document.activeElement.outerHTML.slice( 0, 200 ) ] );
				assert.ok( dentro, k + ' ' + i + ' esce: ' + t );
				visti.add( t );
			}
			assert.ok( visti.size > 8, k + ' scorre i controlli: ' + visti.size );
		}
		const vp = p.viewportSize(); // da computer resta una colonna, non una finestra
		await p.setViewportSize( { width: 1200, height: 800 } );
		await p.waitForSelector( '.bns-drawer:not([aria-modal])' );
		await p.setViewportSize( vp );
		await p.waitForSelector( '.bns-drawer[aria-modal=true]' );

		const VUOTO = /^Seleziona i siti dove sei già registrato/, tot = await p.evaluate( () => Object.keys( window.bnsBooks ).length );
		assert.match( await sub(), VUOTO );
		await click( '.bns-ct' );
		assert.match( await sub(), /^1 operatore escluso · / );
		await click( '.bns-ct:not(.is-on)' );
		assert.match( await sub(), /^2 operatori esclusi · / );
		await click( '.bns-ctr' );
		assert.match( await sub(), VUOTO );
		for ( let i = 0; i < tot; i++ ) {
			await click( '.bns-ct:not(.is-on)' );
		}
		assert.match( await sub(), /^Hai escluso tutti/ );

		await p.evaluate( () => { document.querySelector( '.bns-cop' ).open = true; } );
		await p.fill( '[data-cop="s"]', '10,00' );
		await p.fill( '[data-cop="w"]', '288,21' );
		for ( const [ q, o, cls, txt ] of CASI ) {
			await p.fill( '[data-cop="q"]', q );
			await p.fill( '[data-cop="o"]', o );
			const r = await p.evaluate( () => { const v = document.querySelector( '.bns-copr' ).lastElementChild; return [ v.className, v.textContent ]; } );
			assert.deepStrictEqual( r, [ cls, txt ], 'quota ' + q + ', Cash-Out ' + ( o || 'vuoto' ) );
		}

		// Un operatore tolto dal sito resta nel browser dell'utente, ma non si conta.
		await p.evaluate( () => localStorage.setItem( 'bn_conti', JSON.stringify( Object.keys( window.bnsBooks ).slice( 1 ).concat( 'Operatore tolto' ) ) ) );
		await apri();
		await click( '.bns-pill' );
		await p.waitForSelector( '.bns-ct', { state: 'attached' } );
		assert.ok( ( await sub() ).startsWith( ( tot - 1 ) + ' operator' ), await sub() );

		// Pagina partita: in schedina entra la quota cliccata, con l'avviso della piu' alta. Dalla Serie A: la pagina generale la sera e' vuota.
		await p.goto( URL_ + Date.now(), { waitUntil: 'domcontentloaded', timeout: 90000 } );
		const partite = await p.evaluate( () => { localStorage.clear(); return [ ...new Set( [ ...document.querySelectorAll( '.bnq-mt[data-href]' ) ].map( x => x.dataset.href ) ) ].slice( 0, 8 ); } );
		let bassa = null;
		for ( const u of partite ) {
			await p.goto( u + '?nc=' + Date.now(), { waitUntil: 'domcontentloaded', timeout: 90000 } );
			await p.mouse.move( 100, 300 );
			await p.mouse.move( 120, 340 );
			await p.waitForSelector( '.bns-pill', { state: 'attached' } );
			bassa = await p.evaluate( () => {
				for ( const w of document.querySelectorAll( '.bnm-out .bns-add' ) ) {
					const a = [ ...w.closest( '.bnm-tr' ).querySelectorAll( 'a.bnm-odd[data-b]' ) ].find( x => +x.dataset.q < +w.dataset.q - 0.001 );
					if ( a ) {
						a.id = 'prova';
						w.id = 'prova-piu';
						return { q: +a.dataset.q, b: a.dataset.b, max: +w.dataset.q };
					}
				}
			} );
			if ( bassa ) {
				break;
			}
		}
		assert.ok( bassa, 'nessuna partita con quote diverse' );
		const sch = () => p.evaluate( () => JSON.parse( localStorage.bn_schedina ).map( x => [ x.q, x.b ] ) );
		const pop = () => p.evaluate( () => { document.querySelector( '#prova' ).click(); return document.querySelector( '.bnqp-add' ).textContent; } );
		assert.strictEqual( await pop(), '+ Aggiungi alla schedina' );
		if ( process.env.FOTO ) {
			await p.screenshot( { path: process.env.FOTO } );
		}
		await click( '.bnqp .bns-alta' );
		assert.ok( ( await p.evaluate( () => document.querySelector( '.bnqp-hd strong' ).textContent ) ).endsWith( bassa.max.toFixed( 2 ).replace( '.', ',' ) ), 'il popup passa alla piu\' alta' );
		assert.strictEqual( await p.locator( '.bnqp .bns-alta' ).count(), 0 );
		await pop();
		await click( '.bnqp-add' );
		assert.deepStrictEqual( await sch(), [ [ bassa.q, bassa.b ] ], 'entra la quota cliccata' );
		await click( '.bns-pill' );
		assert.match( await p.evaluate( () => document.querySelector( '.bns-it .bns-go strong' ).textContent ), new RegExp( '^' + bassa.q.toFixed( 2 ).replace( '.', ',' ) ) );
		await click( '.bns-alta' );
		assert.strictEqual( ( await sch() )[ 0 ][ 0 ], bassa.max, 'un tocco passa alla piu\' alta' );
		assert.strictEqual( await p.locator( '.bns-alta' ).count(), 0 );
		assert.strictEqual( await pop(), 'Usa questa quota in schedina' );
		await click( '.bnqp-add' );
		assert.deepStrictEqual( await sch(), [ [ bassa.q, bassa.b ] ], 'dal popup si torna alla cliccata' );
		await p.evaluate( k => [ ...document.querySelectorAll( '.bns-ct' ) ].find( x => x.dataset.k === k ).click(), bassa.b );
		assert.strictEqual( await p.evaluate( () => document.querySelector( '.bns-it .bns-go strong' ).textContent ), bassa.max.toFixed( 2 ).replace( '.', ',' ), 'bookmaker escluso: la migliore tra gli altri' );
		await click( '#prova-piu' );
		assert.deepStrictEqual( await sch(), [], 'il + toglie l\'esito' );
		// 0.9.257: bonus multipla di Eurobet solo se tutte le partite sono entro 7 giorni; Betsson non ha questo limite
		const bonus = async giorni => {
			await p.evaluate( g => {
				localStorage.clear();
				localStorage.bn_schedina = JSON.stringify( [ 1, 1, 1, 1, g ].map( ( d, i ) => ( { ev: String( i + 1 ), es: '1', q: 2, b: 'Eurobet', a: { Eurobet: 2, Betsson: 2 }, m: 'Casa' + i + ' – Ospite' + i, u: '', t: Math.round( Date.now() / 1000 + d * 86400 ) } ) ) );
			}, giorni );
			await p.reload( { waitUntil: 'domcontentloaded', timeout: 90000 } );
			await p.mouse.move( 100, 300 );
			await p.mouse.move( 120, 340 );
			await p.waitForSelector( '.bns-pill', { state: 'attached' } );
			await click( '.bns-pill' );
			return p.evaluate( () => Object.fromEntries( [ ...document.querySelectorAll( '.bns-rr' ) ].map( r => [ r.querySelector( '.bns-rp' ).dataset.k, r.querySelector( '.bns-rt' ).textContent ] ) ) );
		};
		let rk = await bonus( 6.9 );
		assert.match( rk.Eurobet, /^\+4,5% con 5 eventi validi/ );
		rk = await bonus( 7.1 );
		assert.strictEqual( rk.Eurobet, 'Niente bonus Eurobet: una partita si gioca oltre 7 giorni da adesso' );
		assert.match( rk.Betsson, /^\+6% con 5 eventi validi/ );
		// 0.9.270: Split-Slip con almeno 10 partite, tutte con probabilita', sotto il 5%
		let prob = [ 0.8, 0.8, 0.7, 0.7, 0.7, 0.65, 0.65, 0.6, 0.6, 0.6 ];
		await c.route( /schedina\/check/, r => r.fulfill( { json: { e: prob.map( ( v, i ) => ( { ev: String( i + 1 ), p: v, lg: 'L' + i, t: 1, h: 'C' + i, a: 'O' + i } ) ).filter( e => e.p ) } } ) );
		const split = async n => {
			await p.evaluate( k => {
				localStorage.clear();
				localStorage.bn_schedina = JSON.stringify( [ ...Array( k ).keys() ].map( i => ( { ev: String( i + 1 ), es: '1', q: 1.5, b: 'Eurobet', a: { Eurobet: 1.5, Betsson: 1.5, Bwin: 1.4 }, m: 'Casa' + i + ' – Ospite' + i, u: '', t: Math.round( Date.now() / 1000 + 86400 ) } ) ) );
			}, n );
			await p.reload( { waitUntil: 'domcontentloaded', timeout: 90000 } );
			await p.mouse.move( 100, 300 );
			await p.mouse.move( 120, 340 );
			await p.waitForSelector( '.bns-pill', { state: 'attached' } );
			await click( '.bns-pill' );
			await click( '.bns-bcgo' );
			await p.waitForSelector( '.bns-bct', { state: 'attached' } );
			return p.evaluate( () => ( document.querySelector( '.bns-sp' ) || {} ).textContent || '' );
		};
		const sp = await split( 10 ), pr = prob.reduce( ( a, v ) => a * v, 1 ), it = v => v.toLocaleString( 'it-IT', { minimumFractionDigits: 2, maximumFractionDigits: 2, useGrouping: false } ), q5 = 1.5 ** 5;
		assert.ok( sp.includes( 'probabilità ' + ( pr * 100 ).toLocaleString( 'it-IT', { maximumFractionDigits: 1 } ) + '%' ), sp );
		assert.ok( sp.includes( '(+6% bonus)' ) && sp.includes( '(+11% bonus)' ) === false && sp.includes( '(+4,5% bonus)' ), sp ); // Betsson ed Eurobet: Bwin paga meno
		assert.ok( sp.replace( /\./g, '' ).includes( it( 10 * 1.5 ** 10 * 1.302 ) + ' €' ), 'intera: ' + sp );
		assert.ok( sp.includes( 'da ' + it( 5 * q5 * 1.045 ) + ' €' ) && sp.includes( it( 5 * q5 * ( 1.06 + 1.045 ) ) + ' €' ), 'divisa: ' + sp );
		assert.deepStrictEqual( await p.evaluate( () => [ ...document.querySelectorAll( '.bns-sp ol' ) ].map( o => [ ...o.children ].map( l => +/Casa(\d)/.exec( l.textContent )[ 1 ] ) ) ), [ [ 0, 3, 4, 7, 8 ], [ 1, 2, 5, 6, 9 ] ] );
		if ( process.env.FOTO_SPLIT ) {
			await p.addStyleTag( { content: file( 'css/scuro.css' ) + '.bns-foot{display:none!important}' } );
			await p.evaluate( () => document.querySelectorAll( 'body *' ).forEach( e => { if ( 'fixed' === getComputedStyle( e ).position && ! e.querySelector( '.bns-sp' ) && ! e.closest( '.bns-drawer' ) ) { e.style.setProperty( 'display', 'none', 'important' ); } } ) );
			for ( const [ k, w ] of [ [ 'chiaro', 390 ], [ 'stretto', 320 ], [ 'scuro', 390 ] ] ) {
				await p.setViewportSize( { width: w, height: 1500 } );
				await p.evaluate( s => { document.documentElement.classList.toggle( 'bn-dark', s ); document.querySelector( '[data-det=bc]' ).open = true; document.querySelector( '[data-det=sp]' ).open = true; }, 'scuro' === k );
				await p.locator( '.bns-sp' ).screenshot( { path: process.env.FOTO_SPLIT + k + '.png' } );
			}
		}
		assert.strictEqual( await split( 9 ), '', 'con 9 partite non compare' );
		prob[ 4 ] = 0;
		assert.strictEqual( await split( 10 ), '', 'un evento senza probabilità: non compare' );
		prob = Array( 10 ).fill( 0.4 );
		assert.match( await split( 10 ), /probabilità <0,1%/, 'mai 0%' );
		prob = Array( 10 ).fill( 0.8 );
		assert.strictEqual( await split( 10 ), '', 'sopra il 5% non compare' );
		assert.deepStrictEqual( errs, [] );
		console.log( 'OK: esclusi, ' + CASI.length + ' casi della Copertura, operatore tolto, quota cliccata, bonus entro 7 giorni, Split-Slip' );
	} finally {
		await b.close();
	}
} )().catch( e => { console.error( e ); process.exit( 1 ); } );

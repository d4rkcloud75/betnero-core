// Prova "Ho già un conto su…" e Copertura Live sul sito vero, con schedina.js e schedina.css di questa cartella.
// Uso: node tools/test-schedina.js (serve Playwright). Esce con errore se un testo o un colore cambia.
const { chromium, devices } = require( 'playwright' ), fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert' );
const file = f => fs.readFileSync( path.join( __dirname, '../assets', f ), 'utf8' );
const URL_ = 'https://www.betnero.it/scommesse-sportive/calcio/serie-a.html?nc=';
// Puntata 10, vincita 288,21: quota live, Cash-Out, classe, testo
const CASI = [
	[ '3,05', '', 'bns-copv', 'Copertura in attivo: saldo netto di +183,71 € con qualunque risultato.' ],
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
		assert.deepStrictEqual( errs, [] );
		console.log( 'OK: esclusi, ' + CASI.length + ' casi della Copertura, operatore tolto' );
	} finally {
		await b.close();
	}
} )().catch( e => { console.error( e ); process.exit( 1 ); } );

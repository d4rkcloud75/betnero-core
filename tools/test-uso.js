// Conteggi di uso nel browser: node tools/test-uso.js. Pagine vere, uso.js di questa cartella, invio intercettato (al sito non arriva nulla).
const { chromium } = require( 'playwright' ), fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert' );
const JS = fs.readFileSync( path.join( __dirname, '../assets/js/uso.js' ), 'utf8' ), S = 'https://www.betnero.it';
( async () => {
	const b = await chromium.launch();
	const apri = async ( u, w, o = {} ) => {
		const c = await b.newContext( { viewport: { width: w, height: 850 } } ), p = await c.newPage(), inv = [], errs = [];
		p.on( 'pageerror', e => errs.push( e.message ) );
		if ( ! o.robot ) {
			await p.addInitScript( () => Object.defineProperty( Navigator.prototype, 'webdriver', { get: () => false } ) );
		}
		if ( o.rifiuto ) {
			await c.addCookies( [ { name: 'cookie_notice_accepted', value: 'false', url: S } ] );
		}
		await c.route( '**/v1/uso', r => { inv.push( JSON.parse( r.request().postData() ) ); return r.fulfill( { status: 204 } ); } );
		await c.route( /\/uso(\.min)?\.js/, r => r.fulfill( { contentType: 'text/javascript', body: '' } ) ); // quello gia' online
		await p.goto( S + u + '?nc=' + Date.now() + Math.random(), { waitUntil: 'load', timeout: 45000, referer: o.da } );
		await p.addStyleTag( { content: '#cookie-notice{display:none!important}' } );
		await p.evaluate( g => { window.bnUso = { u: '/wp-json/betnero/v1/uso', p: location.pathname, f: 'x', g }; }, /serie-a\/.+/.test( u ) ? 1 : 0 );
		await p.addScriptTag( { content: JS } );
		const fine = async () => { // come chi cambia scheda
			await p.evaluate( () => { Object.defineProperty( document, 'visibilityState', { value: 'hidden', configurable: true } ); document.dispatchEvent( new Event( 'visibilitychange' ) ); } );
			await p.waitForTimeout( 400 );
			return inv;
		};
		return { p, c, fine, inv, errs };
	};
	const n = ( i, t, v ) => ( i.r.find( x => x[ 0 ] === t && x[ 1 ] === v ) || [ 0, 0, 0 ] )[ 2 ];
	try {
		const SA = '/scommesse-sportive/calcio/serie-a.html';
		await Promise.all( [ ( async () => { // giro completo
			const { p, c, fine, errs } = await apri( SA, 1366, { da: 'https://www.google.com/' } );
			await p.mouse.move( 100, 300 );
			await p.mouse.move( 120, 340 );
			await p.waitForSelector( '.bns-pill', { state: 'attached' } );
			await p.waitForTimeout( 1200 );
			await p.locator( '.bnr-card .bnr-mk[data-m="1x2"] .bns-add' ).first().click();
			await p.locator( '.bnqp-add:not(.bbs-piu)' ).click();
			await p.waitForTimeout( 500 );
			await p.locator( '.bnr-mercati button' ).nth( 1 ).click();
			await p.locator( '.bnr-card .bn-crest' ).first().evaluate( e => e.closest( '.bnr-head' ) && 0 );
			const t = p.locator( '.bnr > .bnq-title' ).first();
			await t.click( { clickCount: 3 } );
			await p.locator( '.bnq-mt .bnq-oc' ).first().click();
			const [ nuova ] = await Promise.all( [ c.waitForEvent( 'page' ), p.locator( '.bnqp-go' ).click() ] );
			await nuova.close();
			let i = await fine();
			assert.strictEqual( i.length, 1 );
			const x = i[ 0 ];
			assert.strictEqual( x.d, 'c' );
			assert.ok( n( x, 'v', '' ) === 1 && n( x, 'd', 'Motori di ricerca' ) === 1, JSON.stringify( x ) );
			[ [ 'c', 'Radar: pulsante "+"' ], [ 'c', 'Quota messa in schedina' ], [ 'c', 'Radar: cambio mercato' ], [ 'c', 'Quote delle partite' ], [ 'c', 'Finestra quota: vai dal bookmaker' ], [ 'z', 'Testo o riquadro · Radar: altro' ] ].forEach( k => assert.strictEqual( n( x, ...k ), 1, k + JSON.stringify( x.r ) ) );
			assert.strictEqual( x.r.filter( r => 'b' === r[ 0 ] ).reduce( ( s, r ) => s + r[ 2 ], 0 ), 1, 'un solo clic verso il bookmaker: aprire la finestra non conta' );
			const punti = x.r.filter( r => 'm' === r[ 0 ] );
			assert.ok( punti.length >= 5 && punti.every( r => /^[a-z0-9. -]{1,60}\|[A-Za-z0-9/_.-]*\|\d{1,4}$/.test( r[ 1 ] ) ), 'punti della mappa: ' + JSON.stringify( punti ) );
			assert.ok( n( x, 's', '25' ) && n( x, 'h', 'Radar quote' ) && ! n( x, 's', '100' ), JSON.stringify( x.r ) );
			i = await fine();
			assert.strictEqual( i.length, 1, 'senza novità non si rimanda nulla' );
			await p.evaluate( () => window.scrollTo( 0, 1e6 ) );
			await p.waitForTimeout( 300 );
			i = await fine();
			assert.ok( n( i[ 1 ], 's', '100' ) === 1 && ! n( i[ 1 ], 'v', '' ), 'dopo si aggiunge solo quello che è nuovo' );
			const pers = await p.evaluate( () => [ document.cookie, Object.keys( localStorage ).concat( Object.keys( sessionStorage ) ) ].join() );
			assert.ok( ! /uso/i.test( pers ), 'niente salvato nel browser: ' + pers );
			assert.deepStrictEqual( errs, [] );
			console.log( 'ok giro completo', x.r.map( r => r.join( ':' ) ).join( ' | ' ) );
		} )(), ( async () => {
			const { p, fine } = await apri( SA, 390, { da: S + '/scommesse-sportive/calcio.html' } );
			const i = await fine();
			assert.ok( 't' === i[ 0 ].d && n( i[ 0 ], 'd', '/scommesse-sportive/calcio.html' ) === 1, JSON.stringify( i ) );
			console.log( 'ok telefono, da una pagina del sito, senza toccare nulla' );
		} )(), ( async () => {
			for ( const o of [ { robot: 1 }, { rifiuto: 1 } ] ) {
				assert.strictEqual( ( await ( await apri( SA, 390, o ) ).fine() ).length, 0, JSON.stringify( o ) );
			}
			console.log( 'ok robot e chi ha premuto Rifiuto non si contano' );
		} )(), ...[ '/', '/scommesse-sportive.html', '/scommesse-sportive/calcio.html', SA, '/scommesse-sportive/calcio/serie-a/bologna-juventus.html', '/casino.html', '/recensioni/marathonbet-casino-scommesse.html' ].map( async u => { // quanti elementi restano senza nome
			const { p } = await apri( u, 1366 );
			const r = await p.evaluate( js => {
				const NOMI = eval( js.match( /NOMI = (\[[\s\S]*?\n\t\])/ )[ 1 ] ), v = {}, t = [ ...document.querySelectorAll( 'a[href],button,summary,select' ) ];
				t.forEach( e => { const x = NOMI.find( y => e.closest( y[ 0 ] ) ), k = x ? x[ 1 ] : 'SENZA ' + e.outerHTML.slice( 0, 90 ); v[ k ] = ( v[ k ] || 0 ) + 1; } );
				return [ t.length, Object.keys( v ).filter( k => /^SENZA/.test( k ) ), v[ 'Link nel testo' ] || 0 ];
			}, JS );
			console.log( 'ok nomi', u, r[ 0 ] + ' elementi, nel testo ' + r[ 2 ] + ', senza nome ' + r[ 1 ].length, r[ 1 ].slice( 0, 4 ).join( ' ' ) );
			assert.ok( r[ 1 ].length <= 6, u );
		} ) ] );
		console.log( 'OK: conteggi di uso' );
	} finally {
		await b.close();
	}
} )().catch( e => { console.error( e.message.slice( 0, 1500 ) ); process.exit( 1 ); } );

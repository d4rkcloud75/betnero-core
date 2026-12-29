// Banner dei cookie: node tools/test-consenso.js [cartella per le foto]. Pagine vere, banner e Analytics di questa cartella, /consenso e Google intercettati.
const { chromium } = require( 'playwright' ), { execFileSync } = require( 'child_process' ), path = require( 'path' ), assert = require( 'assert' );
const S = 'https://www.betnero.it', php = q => execFileSync( 'php', [ path.join( __dirname, 'finto-consenso.php' ), q ], { encoding: 'utf8' } );
const PIEDE = php( 'piede' ), TESTA = php( 'testa' ), MENU = php( 'menu' );
( async () => {
	const b = await chromium.launch();
	const apri = async ( w, o = {} ) => {
		const c = await b.newContext( { viewport: { width: w, height: w < 900 ? 800 : 700 } } ), p = await c.newPage(), x = { p, c, ga: 0, inv: [], errs: [] };
		p.on( 'pageerror', e => x.errs.push( e.message ) );
		await c.addCookies( Object.entries( o.cookie || {} ).map( ( [ name, value ] ) => ( { name, value, url: S } ) ) );
		await c.route( '**/v1/consenso', r => { x.inv.push( r.request().postData() ); return r.fulfill( { status: 204 } ); } );
		await c.route( /googletagmanager/, r => { x.ga++; return r.fulfill( { contentType: 'text/javascript', body: '' } ); } );
		await c.route( /betnero\.it\/casino\.html/, async r => {
			const f = await r.fetch(), h = ( await f.text() )
				.replace( /<style id="bnck-css">[\s\S]*?<script[^>]*id="bnck-js"[\s\S]*?<\/script>/, '' ) // il banner gia' online
				.replace( /<li[^>]*><button[^>]*bnck-apri[\s\S]*?<\/li>/g, '' )
				.replace( /<script>\(function\(\)\{var id='G-[\s\S]*?<\/script>/, () => TESTA )
				.replace( /<script[^>]*cookie-notice-front-js-before[\s\S]*?<\/script>/, '' )
				.replace( /<(script|link)[^>]*cookie-notice-front[^>]*>(<\/script>)?/g, '' )
				.replace( /(<li[^>]*><a[^>]*href="\/privacy-policy\.html"[\s\S]*?<\/li>)/, m => m + MENU )
				.replace( /<\/body>(?![\s\S]*<\/body>)/, () => PIEDE + '</body>' );
			assert.ok( h.includes( 'bnck-apri">' ) && h.includes( 'ga-disable' ), 'pagina di prova' );
			return r.fulfill( { response: f, body: h } );
		} );
		x.vai = () => p.goto( S + '/casino.html?nc=' + Math.random(), { waitUntil: 'load', timeout: 45000 } );
		x.vede = () => p.locator( '#bnck' ).isVisible();
		x.cookie = async () => Object.fromEntries( ( await c.cookies() ).map( k => [ k.name, k ] ) );
		await x.vai();
		return x;
	};
	const foto = async ( x, n ) => process.argv[ 2 ] && x.p.screenshot( { path: path.join( process.argv[ 2 ], 'ck-' + n + '.png' ) } );
	try {
		await Promise.all( [ ( async () => { // telefono: Accetto, poi cambia idea
			const x = await apri( 390 );
			assert.ok( await x.vede() && x.ga === 0 && ! await x.p.locator( '#cookie-notice' ).isVisible(), 'prima della scelta' );
			const t = await x.p.locator( '.bnck-b button' ).evaluateAll( e => e.map( y => [ getComputedStyle( y ).backgroundColor, getComputedStyle( y ).color, y.offsetWidth, y.offsetHeight, y.offsetTop ].join() ) );
			assert.strictEqual( t[ 0 ], t[ 1 ], 'pulsanti uguali' );
			assert.ok( await x.p.evaluate( () => document.documentElement.scrollWidth <= innerWidth && document.elementFromPoint( 100, innerHeight - 40 ).matches( '.bnck-b button' ) ), 'sopra il menu in basso' );
			await foto( x, 1 );
			await x.p.click( '[data-si=si]' );
			await x.p.waitForTimeout( 400 );
			assert.ok( ! await x.vede() && x.ga === 1 && x.inv.join() === 'si' && ( await x.cookie() ).bn_consenso.value === 'si' );
			await x.vai();
			assert.ok( ! await x.vede() && x.ga === 2, 'non si richiede e Analytics parte' );
			await x.c.addCookies( [ { name: '_ga', value: '1', domain: '.betnero.it', path: '/' }, { name: '_ga_X', value: '1', url: S } ] );
			const l = x.p.locator( '.bn-footer .bnck-apri' );
			await l.scrollIntoViewIfNeeded();
			await foto( x, 2 );
			await l.click();
			assert.strictEqual( await x.p.locator( '.bnck-ora' ).textContent(), 'Adesso: statistiche accettate' );
			await foto( x, 3 );
			await x.p.click( '.bnck-x' );
			assert.ok( ! await x.vede() && ( await x.cookie() ).bn_consenso.value === 'si' && await l.evaluate( e => e === document.activeElement ), 'la X qui non cambia la scelta' );
			await l.click();
			await x.p.click( '[data-si=no]' );
			await x.p.waitForTimeout( 300 );
			const k = await x.cookie();
			assert.ok( k.bn_consenso.value === 'no' && ! k._ga && ! k._ga_X && x.inv.join() === 'si,no' && await x.p.evaluate( () => window[ 'ga-disable-G-XF6XTYQVV7' ] ), 'revoca' );
			await x.vai();
			assert.ok( ! await x.vede() && x.ga === 2 );
			assert.deepStrictEqual( x.errs, [] );
			console.log( 'ok telefono: accetto, preferenze, revoca' );
		} )(), ( async () => { // computer: la X rifiuta
			const x = await apri( 1366 );
			await foto( x, 4 );
			await x.p.click( '.bnck-x' );
			await x.p.waitForTimeout( 300 );
			const k = ( await x.cookie() ).bn_consenso;
			assert.ok( ! await x.vede() && x.ga === 0 && k.value === 'no' && Math.round( ( k.expires - Date.now() / 1000 ) / 86400 ) === 180 && x.inv.join() === 'no' );
			console.log( 'ok computer: la X rifiuta per 180 giorni' );
		} )(), ( async () => { // scelte fatte sul banner di prima
			const si = await apri( 390, { cookie: { cookie_notice_accepted: 'true' } } ), no = await apri( 390, { cookie: { cookie_notice_accepted: 'false' } } );
			assert.ok( await si.vede() && si.ga === 0 && ! await no.vede() && no.ga === 0 );
			await no.p.locator( '.bn-footer .bnck-apri' ).click();
			assert.strictEqual( await no.p.locator( '.bnck-ora' ).textContent(), 'Adesso: statistiche rifiutate' );
			await no.p.keyboard.press( 'Escape' );
			assert.ok( ! await no.vede() );
			console.log( 'ok banner di prima: Accetto si richiede, Rifiuto resta' );
		} )(), ( async () => { // modalita' scura
			const x = await apri( 390 );
			await x.p.evaluate( () => document.documentElement.classList.add( 'bn-dark' ) );
			await x.p.waitForTimeout( 600 );
			await foto( x, 5 );
		} )() ] );
		console.log( 'OK: banner dei cookie' );
	} catch ( e ) { // prima di chiudere: le pagine ancora aperte darebbero un altro errore
		console.error( e.stack.slice( 0, 1500 ) );
		process.exit( 1 );
	}
	await b.close();
} )();

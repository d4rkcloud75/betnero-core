// Ricerca delle pagine in Comportamento: node tools/test-uso-cerca.js [cartella per le foto]
const { chromium } = require( 'playwright' ), fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert' );
const file = f => fs.readFileSync( path.join( __dirname, '..', f ), 'utf8' ), php = file( 'inc/uso.php' );
const campo = php.match( /<span class="bnc-uso-c">.*?<\/span><\/span>/ )[ 0 ], js = php.match( /<script id="bnc-uso-cerca">[^]*?<\/script>/ )[ 0 ];
const PAG = [ [ '', 'Tutte le pagine' ], [ '/', 'Home (1.204)' ], [ '(partite)', 'Pagine delle partite (90)' ], ...[ 'scommesse-sportive/calcio/serie-a', 'scommesse-sportive/calcio/serie-b', 'recensioni/marathonbet-casino-scommesse', 'casino' ].map( ( x, i ) => [ '/' + x + '.html', '/' + x + '.html (' + ( 40 - i ) + ')' ] ) ];
( async () => {
	const b = await chromium.launch();
	try {
		await Promise.all( [ 1300, 390 ].map( async w => {
			const p = await b.newPage( { viewport: { width: w, height: 700 }, deviceScaleFactor: 2 } ), errs = [];
			p.on( 'pageerror', e => errs.push( e.message ) );
			await p.route( 'http://prova.it/**', r => r.fulfill( { contentType: 'text/html', body: '<style>body{font:13px sans-serif;padding:10px;background:#f0f0f1}' + file( 'assets/css/admin.css' ) + '</style><div class="wrap bnc-uso"><form method="get" id="bnc-uso-f" class="bnc-uso-f"><input type="hidden" name="giorni" value="28">' + campo + '<select name="pag">' + PAG.map( x => '<option value="' + x[ 0 ] + '">' + x[ 1 ] + '</option>' ).join( '' ) + '</select></form>' + js + '<button form="bnc-uso-f" name="esempio" value="1">Esempio</button></div>' } ) );
			await p.goto( 'http://prova.it/' );
			const c = p.locator( '[type=search]' ), voci = () => p.locator( '.bnc-uso-l button' ).allInnerTexts(), scelta = () => new URL( p.url() ).searchParams;
			await c.fill( 'serie a' );
			assert.deepStrictEqual( await voci(), [ PAG[ 3 ][ 1 ] ] );
			await c.fill( 'SERIÉ' );
			assert.strictEqual( ( await voci() ).length, 2 );
			if ( process.argv[ 2 ] ) { await p.screenshot( { path: path.join( process.argv[ 2 ], 'cerca_' + w + '.png' ) } ); }
			assert.ok( await p.evaluate( () => document.documentElement.scrollWidth <= innerWidth ), 'non esce dallo schermo' );
			await c.press( 'Escape' );
			assert.ok( await p.locator( '.bnc-uso-l' ).isHidden() );
			await c.fill( '1204' );
			assert.match( await p.locator( '.bnc-uso-l' ).innerText(), /Nessuna pagina/, 'le visite non si cercano' );
			await c.press( 'Enter' );
			await c.fill( '' );
			await c.press( 'Enter' );
			assert.strictEqual( p.url(), 'http://prova.it/', 'Invio senza risultati non manda nulla' );
			await c.fill( 'partite' );
			await Promise.all( [ p.waitForURL( /pag=/ ), p.locator( '.bnc-uso-l button' ).first().click() ] );
			assert.strictEqual( scelta().get( 'pag' ), '(partite)' );
			await c.fill( 'marathon' );
			await Promise.all( [ p.waitForURL( /marathonbet/ ), c.press( 'Enter' ) ] );
			assert.strictEqual( scelta().toString(), new URLSearchParams( { giorni: 28, pag: PAG[ 5 ][ 0 ] } ).toString() );
			assert.deepStrictEqual( errs, [] );
		} ) );
		console.log( 'OK: ricerca delle pagine' );
	} finally {
		await b.close();
	}
} )().catch( e => { console.error( e ); process.exit( 1 ); } );

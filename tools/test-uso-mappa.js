// Mappa dei clic: node tools/test-uso-mappa.js [cartella per le foto]. Pagine vere, file di questa cartella: ogni punto registrato deve tornare sul suo elemento.
const { chromium } = require( 'playwright' ), fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert' );
const js = f => fs.readFileSync( path.join( __dirname, '../assets/js', f ), 'utf8' ), U = js( 'uso.js' ), MAPPA = js( 'uso-mappa.js' );
( async () => {
	const b = await chromium.launch();
	try {
		await Promise.all( [ [ '/scommesse-sportive/calcio/serie-a.html', 390 ], [ '/scommesse-sportive/calcio/serie-a.html', 1366 ], [ '/', 1366 ], [ '/recensioni/marathonbet-casino-scommesse.html', 390 ] ].map( async ( [ u, w ], i ) => {
			const p = await ( await b.newContext( { viewport: { width: w, height: 800 } } ) ).newPage(), errs = [];
			await p.goto( 'https://www.betnero.it' + u + '?nc=' + Date.now() + i, { waitUntil: 'load', timeout: 45000 } );
			p.on( 'pageerror', e => errs.push( e.message ) );
			await p.addStyleTag( { content: '#cookie-notice,#bnck{display:none!important}' } );
			const r = await p.evaluate( u => { // ogni elemento cliccabile: chiave e ritorno
				const K = ( 0, eval )( u.replace( 'if ( C && C.k ) {', 'window.bnK = window.bnUsoK = chiave; window.bnUsoG = gruppo; if ( 1 ) {' ).replace( 'var C = window.bnUso', 'var C = {}' ) ), v = {}, no = [];
				const t = [ ...document.querySelectorAll( 'a[href],button,summary,select,input' ) ];
				t.forEach( e => { const k = window.bnK( e ), q = k.split( '|' ); v[ k ] = 1; if ( k.length > 120 || ! /^[a-z0-9. -]{1,60}\|[A-Za-z0-9/_.-]*\|\d{1,4}$/.test( k ) || window.bnUsoG( q[ 0 ], q[ 1 ] )[ q[ 2 ] ] !== e ) { no.push( k ); } } );
				window.bnMappa = {};
				Object.keys( v ).forEach( ( k, i ) => { if ( i % 3 === 0 ) { window.bnMappa[ k ] = 1 + i * 37 % 400; } } );
				return [ t.length, Object.keys( v ).length, no ];
			}, U );
			assert.deepStrictEqual( r[ 2 ], [], u );
			assert.strictEqual( r[ 0 ], r[ 1 ], 'chiavi tutte diverse' );
			await p.addScriptTag( { content: MAPPA } );
			await p.evaluate( () => window.scrollTo( 0, 500 ) );
			await p.waitForTimeout( 1000 );
			const n = await p.evaluate( () => document.body.lastElementChild.querySelectorAll( 'b' ).length + document.querySelectorAll( 'body > div[aria-hidden] > div > b' ).length );
			assert.ok( n > 1, u + ' riquadri ' + n );
			if ( process.argv[ 2 ] ) {
				await p.screenshot( { path: path.join( process.argv[ 2 ], 'mappa-' + i + '.png' ) } );
			}
			await p.evaluate( m => { // numeri di esempio
				document.querySelectorAll( 'body > div[aria-hidden]' ).forEach( e => e.querySelector( ':scope > div > b' ) && e.remove() );
				window.bnMappa = 'esempio';
				( 0, eval )( m );
				window.dispatchEvent( new Event( 'load' ) );
			}, MAPPA );
			await p.waitForTimeout( 900 );
			const es = await p.evaluate( () => document.body.lastElementChild.querySelectorAll( 'b' ).length );
			assert.ok( es > 1, u + ' esempi ' + es );
			if ( process.argv[ 2 ] ) {
				await p.screenshot( { path: path.join( process.argv[ 2 ], 'esempio-' + i + '.png' ) } );
			}
			await p.evaluate( m => { // vista Calore: macchie colorate dove ci sono i riquadri, niente altrove
				document.body.lastElementChild.remove();
				window.bnCalore = 1;
				window.bnMappa = 'esempio';
				( 0, eval )( m );
				window.dispatchEvent( new Event( 'load' ) );
			}, MAPPA );
			await p.waitForTimeout( 900 );
			const cal = await p.evaluate( () => {
				const c = document.querySelector( 'body > div[aria-hidden] > canvas' ), d = c.getContext( '2d' ).getImageData( 0, 0, c.width, c.height ).data;
				let n = 0;
				for ( let i = 3; i < d.length; i += 4 ) { n += d[ i ] > 20; }
				return n / ( d.length / 4 );
			} );
			assert.ok( cal > 0.002 && cal < 0.8, u + ' calore ' + cal );
			if ( process.argv[ 2 ] ) {
				await p.screenshot( { path: path.join( process.argv[ 2 ], 'calore-' + i + '.png' ) } );
			}
			const via = p.url();
			await p.evaluate( () => document.querySelector( 'main a[href*=".html"]' ).click() );
			await p.waitForTimeout( 300 );
			assert.ok( p.url() === via && ! errs.length, 'i link non portano via dalla mappa ' + errs );
			console.log( 'ok', u, w, r[ 0 ] + ' elementi' );
		} ) );
	} finally {
		await b.close();
	}
} )().catch( e => { console.error( e.message.slice( 0, 1500 ) ); process.exit( 1 ); } );

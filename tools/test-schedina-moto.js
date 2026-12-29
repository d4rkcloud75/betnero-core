// Apertura e chiusura animata del pannello, sul sito vero con schedina.js e schedina.css di questa cartella: node tools/test-schedina-moto.js
const { chromium } = require( 'playwright' ), fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert' );
const file = f => fs.readFileSync( path.join( __dirname, '../assets', f ), 'utf8' ), FOTO = process.env.FOTO;
( async () => {
	const b = await chromium.launch();
	try {
		await Promise.all( [ [ 390, 844 ], [ 820, 1100 ], [ 1366, 900 ], [ 390, 844, 'reduce' ] ].map( async ( [ w, h, rm ] ) => {
			const c = await b.newContext( { viewport: { width: w, height: h }, reducedMotion: rm || 'no-preference' } ), p = await c.newPage(), errs = [];
			p.on( 'pageerror', e => errs.push( e.message ) );
			await c.route( /schedina(\.min)?\.js/, r => r.fulfill( { contentType: 'application/javascript', body: file( 'js/schedina.js' ) } ) );
			await c.route( /schedina(\.min)?\.css/, r => r.fulfill( { contentType: 'text/css', body: file( 'css/schedina.css' ) } ) );
			await p.goto( 'https://www.betnero.it/scommesse-sportive/calcio/serie-a.html?nc=' + Date.now(), { waitUntil: 'load', timeout: 45000 } );
			await p.addStyleTag( { content: '#cookie-notice{display:none!important}' } );
			await p.mouse.move( 100, 300 );
			await p.mouse.move( 120, 340 );
			await p.waitForSelector( '.bns-pill', { state: 'attached' } );
			await p.waitForTimeout( 1500 );
			// posizione del bordo che entra, a ogni fotogramma
			const giro = az => p.evaluate( async az => {
				const d = document.querySelector( '.bns-drawer' ), m = innerWidth > 640, v = [], t0 = performance.now();
				az = az.split( '|' );
				document.querySelector( az[ 0 ] ).click();
				const subito = d.hidden;
				if ( az[ 1 ] ) {
					setTimeout( () => document.querySelector( az[ 1 ] ).click(), 90 );
				}
				while ( performance.now() - t0 < 700 ) {
					const r = d.querySelector( '.bns-panel' ).getBoundingClientRect();
					v.push( r.width ? Math.round( m ? innerWidth - r.left : innerHeight - r.top ) : 0 );
					await new Promise( requestAnimationFrame );
				}
				return { subito, v, hidden: d.hidden, via: d.classList.contains( 'is-via' ), vis: !! d.getClientRects().length, sw: document.documentElement.scrollWidth - innerWidth, fuoco: document.activeElement.className, anim: d.getAnimations( { subtree: true } ).length };
			}, az );
			const mezzo = r => { const f = Math.max( ...r.v ); return r.v.filter( x => x > 2 && x < f - 2 ).length; };
			let r = await giro( '.bns-apri' );
			assert.ok( ! r.hidden && r.vis && ! r.anim && r.sw <= 0 && /bns-x/.test( r.fuoco ), w + ' aperto ' + JSON.stringify( r ) );
			assert.ok( rm ? ! mezzo( r ) : mezzo( r ) >= 3, w + ' apertura graduale ' + r.v );
			assert.ok( r.v[ r.v.length - 1 ] === Math.max( ...r.v ), w + ' arriva in fondo' );
			r = await giro( '.bns-x:not(.bbs-aiuto)' );
			assert.ok( r.subito && r.hidden && ! r.vis && ! r.via && ! r.anim, w + ' chiuso ' + JSON.stringify( r ) );
			assert.ok( rm ? ! mezzo( r ) : mezzo( r ) >= 3, w + ' chiusura graduale ' + r.v );
			console.log( 'ok', w, rm || '', r.v.join( ' ' ) );
			r = await giro( '.bns-apri' );
			r = await giro( '.bns-x:not(.bbs-aiuto)|.bns-apri' );
			assert.ok( ! r.hidden && r.vis && ! r.via, w + ' riaperto mentre si chiude' );
			if ( FOTO && ! rm ) {
				await giro( '.bns-x:not(.bbs-aiuto)' );
				await p.evaluate( () => { document.querySelector( '.bns-apri' ).click(); document.querySelector( '.bns-drawer' ).getAnimations( { subtree: true } ).filter( a => a instanceof Animation && ! ( a instanceof CSSTransition ) ).forEach( a => { a.pause(); a.currentTime = 60; } ); } );
				await p.waitForTimeout( 300 );
				await p.screenshot( { path: FOTO + w + '.png' } );
			}
			assert.deepStrictEqual( errs, [] );
		} ) );
		console.log( 'OK: apertura e chiusura del pannello' );
	} finally {
		await b.close();
	}
} )().catch( e => { console.error( e.message ); process.exit( 1 ); } );

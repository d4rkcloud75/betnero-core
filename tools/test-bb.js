// Prova il tab Bet Builder sul sito vero, con schedina.js e schedina.css di questa cartella (desktop e telefono insieme).
// Uso: node tools/test-bb.js (serve Playwright). PARTE=1, PARTE=2 e PARTE=3 si possono lanciare insieme. FOTO=cartella salva le schermate.
const { chromium } = require( 'playwright' ), fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert' );
const file = f => fs.readFileSync( path.join( __dirname, '../assets', f ), 'utf8' );
const num = t => parseFloat( t.replace( /[^\d,]/g, '' ).replace( ',', '.' ) );
// 0.9.254: Bet Builder veri di Betsson, 24/12/2026 (Andrea e Carmelo): quote singole, prezzo vero
const K = b => +file( 'js/schedina.js' ).match( new RegExp( b + ': \\{ max: 2, k: ([\\d.]+)' ) )[ 1 ], BETSSON = K( 'Betsson' );
// 0.9.258: Modena-Palermo, 2 + Over 2,5 (Andrea, 25/12/2026)
[ [ 'Bgame', 3.2, 1.78, 4.38 ], [ 'Marathonbet', 3.3, 1.76, 4.47 ] ].forEach( ( [ b, x, y, v ] ) => assert.ok( Math.abs( x * y * K( b ) / v - 1 ) < 0.01, b ) );
const LIBRI = [ 'Eurobet', 'Betsson', 'Bgame', 'Marathonbet', 'Sisal' ];
[ [ 6.2, 1.39, 8.21 ], [ 2.1, 1.55, 3.1 ], [ 2.3, 1.77, 3.85 ], [ 1.24, 1.71, 1.98 ], [ 4.8, 1.55, 7.44 ], [ 3.35, 1.56, 4.97 ], [ 3.35, 2.3, 7.27 ], [ 2.85, 2.36, 6.29 ], [ 2.1, 1.32, 2.6 ], [ 3.75, 2.01, 7.03 ], [ 1.75, 1.92, 3.19 ] ].forEach( ( [ x, y, v ] ) => {
	assert.ok( Math.abs( x * y * BETSSON / v - 1 ) < 0.06, x + ' x ' + y + ' contro ' + v );
} );
( async () => {
	const b = await chromium.launch();
	try {
		const c0 = await b.newPage();
		await c0.goto( 'https://www.betnero.it/scommesse-sportive/calcio/serie-a.html?nc=' + Date.now(), { waitUntil: 'domcontentloaded', timeout: 60000 } );
		const urls = await c0.evaluate( () => [ ...new Set( [ ...document.querySelectorAll( '.bnq-mt[data-href]' ) ].map( x => x.dataset.href ) ) ] ).then( u => u.slice( +process.env.SALTA || 0 ).slice( 0, 2 ) ); // SALTA=1: parte dalla seconda partita, se la prima non ha altri bookmaker
		assert.strictEqual( urls.length, 2 );
		await Promise.all( [ [ 'd', 1500, 1000 ], [ 'm', 390, 800 ] ].map( async ( [ n, w, h ] ) => {
			const c = await b.newContext( { viewport: { width: w, height: h } } ), p = await c.newPage(), errs = [];
			p.setDefaultTimeout( 15000 );
			p.on( 'pageerror', e => errs.push( e.message ) );
			// il PHP in produzione puo' essere piu' vecchio: il segno "offre il Bet Builder" si mette qui
			await c.route( /schedina(\.min)?\.js/, r => r.fulfill( { contentType: 'application/javascript', body: JSON.stringify( LIBRI ) + '.forEach(function(k){if(window.bnsBooks[k])window.bnsBooks[k].bb=1});' + file( 'js/schedina.js' ) } ) );
			await c.route( /schedina(\.min)?\.css/, r => r.fulfill( { contentType: 'text/css', body: file( 'css/schedina.css' ) } ) );
			const foto = async k => { if ( process.env.FOTO ) { await p.waitForTimeout( 150 ); await p.screenshot( { path: path.join( process.env.FOTO, k + '_' + n + '.png' ) } ); } };
			const apri = async u => {
				await p.goto( u + '?nc=' + Date.now(), { waitUntil: 'domcontentloaded', timeout: 60000 } );
				await p.mouse.move( 100, 300 );
				await p.mouse.move( 120, 340 );
				await p.waitForSelector( '.bns-pill', { state: 'attached', timeout: 30000 } );
			};
			const quota = ( es, book ) => p.evaluate( ( [ e, k ] ) => {
				const x = [ ...document.querySelectorAll( '.bnm-out .bns-add' ) ].find( a => a.dataset.es === e ), a = x && [ ...x.closest( '.bnm-tr' ).querySelectorAll( 'a.bnm-odd[data-b]' ) ].find( o => o.dataset.b === k );
				if ( ! a ) { throw new Error( 'manca ' + e + ' su ' + k ); }
				a.click();
				return +a.dataset.q;
			}, [ es, book ] );
			const js = ( s, i = 0 ) => p.evaluate( ( [ q, k ] ) => document.querySelectorAll( q )[ k ].click(), [ s, i ] );
			const op = i => p.locator( '.bbs-op' ).nth( i ), testo = i => op( i ).innerText();
			const dati = () => p.evaluate( () => ( { s: JSON.parse( localStorage.bn_schedina || '[]' ).map( x => x.es + '@' + x.b ), b: JSON.parse( localStorage.bn_bb || '{"op":[]}' ).op.map( x => x.b + x.n + ':' + x.legs.map( l => l.es ).join( '+' ) ) } ) );
			const vinc = i => op( i ).locator( '.bbs-win strong' ).allInnerTexts();

			// la stima di Eurobet per le partite inventate: 5,00, il prezzo vero di Modena-Palermo
			await p.route( /schedina\/combo\?.*ev=1&/, r => r.fulfill( { json: { p: 0.17, q: 5 } } ) );
			await apri( urls[ 0 ] );
			if ( ! [ '2', '3' ].includes( process.env.PARTE ) ) {
			// il segno BB sul logo c'e' solo nei mercati dove il popup ha "Aggiungi al Bet Builder"
			const mercati = await p.locator( '.bnm-mk' ).count();
			for ( let i = 0; i < mercati; i++ ) {
				const [ t, bb, ok ] = await p.evaluate( ( [ k, LIBRI ] ) => {
					const m = document.querySelectorAll( '.bnm-mk' )[ k ], a = [ ...m.querySelectorAll( 'a.bnm-odd[data-b]' ) ].find( x => LIBRI.includes( x.dataset.b ) );
					if ( a ) { a.click(); }
					const r = [ m.querySelector( 'strong' ).textContent, !! m.querySelector( '.bnm-bb' ), !! document.querySelector( '.bbs-piu' ) ];
					if ( a ) { document.querySelector( '.bnqp-x' ).click(); }
					return r;
				}, [ i, LIBRI ] );
				assert.strictEqual( bb, ok, 'segno BB in ' + t );
			}
			// niente Bet Builder per gli altri bookmaker
			const altro = await p.evaluate( l => [ ...document.querySelectorAll( 'a.bnm-odd[data-b]' ) ].map( a => a.dataset.b ).find( k => ! l.includes( k ) ), LIBRI );
			await quota( '1', altro );
			assert.strictEqual( await p.locator( '.bbs-piu' ).count(), 0 );
			await js( '.bnqp-x' );
			// primo esito: Bet Builder nuovo, senza scelta
			await quota( '1', 'Eurobet' );
			await foto( 'pop1' );
			await js( '.bbs-piu' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1' ] );
			assert.match( await testo( 0 ), /Manca almeno un altro esito Eurobet/ );
			// secondo: il menu dice dove va e quanto diventa; un esito impossibile e' spento
			await quota( 'Risultato esatto: 0-1', 'Eurobet' );
			await js( '.bbs-piu' );
			assert.strictEqual( await p.locator( '.bbs-menu button:disabled' ).count(), 1 );
			assert.match( await p.locator( '.bbs-menu' ).innerText(), /Non può uscire insieme a Vince .+ \(1\)/ );
			await js( '.bnqp-x' );
			await quota( 'Over 2,5', 'Eurobet' );
			await js( '.bbs-piu' );
			await p.waitForFunction( () => /\d/.test( document.querySelector( '.bbs-menu strong' ).textContent ) );
			await foto( 'pop2' );
			const attesa = num( await p.locator( '.bbs-menu strong' ).nth( 0 ).innerText() );
			await js( '.bbs-menu button' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1+Over 2,5' ] );
			assert.strictEqual( num( ( await op( 0 ).locator( '.bns-go strong' ).innerText() ) ), attesa );
			assert.deepStrictEqual( ( await vinc( 0 ) ).map( num ), [ Math.round( attesa * 1000 ) / 100 ] );
			await op( 0 ).locator( '[data-st]' ).fill( '20' );
			assert.deepStrictEqual( ( await vinc( 0 ) ).map( num ), [ Math.round( attesa * 2000 ) / 100 ] );

			// altra partita, in schedina: stesso operatore entra da sola, altro operatore solo con l'avviso
			await apri( urls[ 1 ] );
			assert.strictEqual( await p.evaluate( () => document.querySelector( '.bns-drawer' ).hidden ), true, 'al cambio pagina il pannello resta chiuso' );
			const q2 = await quota( '1', 'Eurobet' );
			await js( '.bnqp-add' );
			assert.strictEqual( await p.evaluate( () => document.querySelector( '.bns-drawer' ).hidden ), 'm' === n );
			if ( 'm' === n ) { await js( '.bns-pill' ); }
			await js( '[data-az=tab][data-k=b]' );
			await op( 0 ).locator( '.bbs-win strong' ).nth( 1 ).waitFor();
			const v = ( await vinc( 0 ) ).map( num );
			assert.ok( Math.abs( v[ 1 ] - attesa * q2 * 20 ) < 0.02, v + ' ' + attesa + ' ' + q2 );
			assert.match( await testo( 0 ), /Bet Builder multipla/ );
			assert.strictEqual( await op( 0 ).locator( '.bbs-tag' ).count(), 1 );
			await js( '.bbs-op [data-det^=b] summary' );
			await p.waitForFunction( () => /pesa di più/.test( document.querySelector( '.bbs-op [data-det^=b]' ).textContent ) );
			await foto( 'bb' );
			assert.ok( ! /Esito [1X2]/.test( await p.locator( '.bns-panel' ).innerText() ), 'niente "Esito 1"' );
			// tolta dal Bet Builder sparisce anche dalla schedina, Annulla la riprende
			await js( '[data-az=delleg][data-es="1"]', 1 );
			assert.deepStrictEqual( ( await dati() ).s, [] );
			await js( '.bbs-toast button' );
			assert.deepStrictEqual( ( await dati() ).s, [ '1@Eurobet' ] );
			// su un altro bookmaker: avviso e "Usa la quota Eurobet"
			await quota( '1', altro );
			await js( '.bnqp-add' );
			await js( '[data-az=tab][data-k=b]' );
			assert.match( await testo( 0 ), new RegExp( 'è in schedina su ' + altro ) );
			assert.strictEqual( await op( 0 ).locator( '.bbs-tag' ).count(), 0 );
			await foto( 'avviso' );
			await js( '[data-az=usa]' );
			assert.deepStrictEqual( ( await dati() ).s, [ '1@Eurobet' ] );

			// Duplica su Betsson, Converti, Elimina
			await js( '[data-m=duplica]' );
			assert.strictEqual( await p.locator( '.bbs-scelta button' ).count(), LIBRI.length );
			assert.match( await p.locator( '.bbs-scelta' ).innerText(), /Crea una copia su[^]*copia identica[^]*Stessi esiti, con le quote Betsson/ );
			await foto( 'duplica' );
			await p.keyboard.press( 'Escape' );
			assert.strictEqual( await p.locator( '.bbs-scelta' ).count(), 0, 'Esc chiude solo la scelta' );
			assert.strictEqual( await p.evaluate( () => document.querySelector( '.bns-drawer' ).hidden ), false );
			await js( '[data-m=duplica]' );
			await js( '.bbs-scelta [data-b=Betsson]' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1+Over 2,5', 'Betsson1:1+Over 2,5+1' ] );
			assert.strictEqual( await op( 1 ).locator( '[data-st]' ).inputValue(), '20' );
			await js( '[data-m=converti]', 1 );
			await foto( 'converti' );
			await js( '.bbs-scelta [data-b=Eurobet]' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1+Over 2,5', 'Eurobet2:1+Over 2,5+1' ] );
			await js( '[data-az=delop]', 1 );
			assert.strictEqual( await p.locator( '.bbs-op' ).count(), 1 );

			// guida
			await js( '[data-az=aiuto]' );
			await foto( 'guida' );
			await p.keyboard.press( 'Escape' );
			assert.strictEqual( await p.evaluate( () => document.querySelector( '.bbs-guida' ).open || document.querySelector( '.bns-drawer' ).hidden ), false, 'Esc chiude solo la guida' );

			// due esiti della stessa partita in schedina: nessun totale, si spostano nel Bet Builder
			await quota( 'Over 2,5', 'Eurobet' );
			await js( '.bnqp-add' );
			await js( '[data-az=tab][data-k=s]' );
			assert.strictEqual( await p.locator( '.bns-foot .bns-tot' ).count(), 0 );
			await foto( 'doppi' );
			await js( '[data-az=sposta][data-b=Eurobet]' );
			assert.deepStrictEqual( await dati(), { s: [], b: [ 'Eurobet1:1+Over 2,5+1+Over 2,5' ] } );
			// la × accanto alla partita toglie solo quella
			await foto( 'due' );
			assert.strictEqual( await p.locator( '.bns-bb > .bns-top .bns-rm' ).count(), 2 );
			await js( '.bns-bb > .bns-top .bns-rm', 1 );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1+Over 2,5' ] );
			await js( '.bbs-toast button' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1+Over 2,5+1+Over 2,5' ] );
			await js( '[data-az=svuota][data-k=b]' );
			assert.deepStrictEqual( ( await dati() ).b, [] );
			await js( '.bbs-toast button' );
			assert.strictEqual( ( await dati() ).b.length, 1 );

			// schedina di due partite: Confronta, Bet-Check e Copertura restano
			await quota( '2', 'Eurobet' );
			await js( '.bnqp-add' );
			await apri( urls[ 0 ] );
			await quota( '1', 'Eurobet' );
			await js( '.bnqp-add' );
			if ( 'm' === n ) { await js( '.bns-pill' ); }
			assert.deepStrictEqual( await p.locator( '.bns-body details' ).evaluateAll( l => l.map( e => e.dataset.det ) ), [ 'rk', 'conti', 'bc', 'cop' ] );
			await js( '[data-det=rk] summary' );
			await js( '.bns-bcgo' );
			await p.waitForSelector( '[data-det=bc] .bns-bct', { state: 'attached' } );
			await p.evaluate( () => { document.querySelector( '.bns-body' ).scrollTop = 0; } );
			await foto( 'sch' );
			assert.ok( await p.evaluate( () => [ ...document.querySelectorAll( '.bns-panel *' ) ].every( e => e.getBoundingClientRect().right <= innerWidth + 1 ) ), 'niente esce dal pannello' );
			// 0.9.252: Betsson accetta al massimo 2 esiti per partita
			await js( '[data-az=tab][data-k=b]' );
			await js( '[data-az=svuota][data-k=b]' );
			await js( '[data-az=svuota][data-k=s]' );
			for ( const e of [ '1', 'Over 2,5', 'Goal' ] ) {
				await quota( e, 'Eurobet' );
				await js( '.bbs-piu' );
				if ( '1' !== e ) { await js( '.bbs-menu button' ); }
			}
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1+Over 2,5+Goal' ] );
			await js( '[data-m=converti]' );
			await js( '.bbs-scelta [data-b=Betsson]' );
			assert.match( await testo( 0 ), /Betsson accetta al massimo 2 esiti per partita: togline 1\./ );
			assert.strictEqual( await op( 0 ).locator( '.bns-go, .bbs-win' ).count(), 0, 'niente stima con 3 esiti' );
			await foto( 'max' );
			await js( '[data-az=delleg][data-es="Goal"]' );
			await op( 0 ).locator( '.bbs-win' ).first().waitFor();
			const sing = ( await op( 0 ).locator( '.bns-bbl li > span' ).allInnerTexts() ).map( num );
			assert.strictEqual( num( await op( 0 ).locator( '.bns-go strong' ).innerText() ), Math.round( 100 * BETSSON * sing[ 0 ] * sing[ 1 ] ) / 100 );
			await quota( 'Goal', 'Betsson' );
			await js( '.bbs-piu' );
			assert.match( await p.locator( '.bbs-menu button:disabled' ).innerText(), /Betsson accetta al massimo 2 esiti per partita/ );
			await foto( 'max2' );
			await js( '.bnqp-add' );
			await js( '[data-az=tab][data-k=b]' );
			assert.match( await testo( 0 ), /Goal di .+ è in schedina ma non entra qui: Betsson accetta al massimo 2 esiti per partita\./ );
			// 0.9.255: coppie che Betsson rifiuta
			await js( '[data-az=svuota][data-k=b]' );
			await js( '[data-az=svuota][data-k=s]' );
			for ( const e of [ 'X', 'Under 2,5' ] ) {
				await quota( e, 'Eurobet' );
				await js( '.bbs-piu' );
				if ( 'X' !== e ) { await js( '.bbs-menu button' ); }
			}
			await op( 0 ).locator( '.bbs-win' ).first().waitFor(); // su Eurobet si puo'
			await js( '[data-m=converti]' );
			await js( '.bbs-scelta [data-b=Betsson]' );
			assert.match( await testo( 0 ), /Betsson non accetta questi due esiti insieme: togline 1\./ );
			assert.strictEqual( await op( 0 ).locator( '.bns-go, .bbs-win' ).count(), 0, 'niente stima per una coppia rifiutata' );
			await foto( 'rifiuto' );
			await js( '[data-az=delleg][data-es="Under 2,5"]' );
			await quota( 'Under 2,5', 'Betsson' );
			await js( '.bbs-piu' );
			assert.match( await p.locator( '.bbs-menu button:disabled' ).innerText(), /Betsson non accetta questi due esiti insieme/ );
			await js( '.bnqp-add' );
			await js( '[data-az=tab][data-k=b]' );
			assert.match( await testo( 0 ), /Under 2,5 di .+ è in schedina ma non entra qui: Betsson non accetta questi due esiti insieme\./ );
			// 0.9.256: multipla vera di Andrea su Betsson, 24/12/2026: 10 euro, bonus 2% con 4 quote singole, vincita 1548,56
			const multi = async ( b, q, giorni = 1 ) => {
				await p.evaluate( ( [ k, l, g ] ) => {
					const e = ( ev, es, q ) => ( { ev: ev, es: es, q: q, b: k, a: {}, m: 'Casa' + ev + ' – Ospite' + ev, u: '', t: Date.now() / 1000 + g * 86400 } );
					localStorage.bn_schedina = '[]';
					localStorage.bn_bb = JSON.stringify( { op: [ { id: 1, b: k, n: 1, st: '10', legs: [ e( '1', '2', 2.85 ), e( '1', 'Over 2,5', 2.36 ) ].concat( l.map( ( x, i ) => e( String( i + 2 ), '2', x ) ) ) } ], act: 1, id: 2 } );
				}, [ b, q, giorni ] );
				await apri( urls[ 0 ] );
				await js( '.bns-pill' );
				await js( '[data-az=tab][data-k=b]' );
				await op( 0 ).locator( '.bbs-win' ).first().waitFor();
				return testo( 0 );
			};
			assert.match( await multi( 'Betsson', [ 2.05, 3.2, 2.1, 1.75 ] ), /Quota [\d.,]+ \+ bonus 2%/ );
			const v4 = num( ( await vinc( 0 ) )[ 1 ] );
			assert.ok( Math.abs( v4 / 1548.56 - 1 ) < 0.02, 'vincita ' + v4 );
			await foto( 'bonus' );
			assert.doesNotMatch( await multi( 'Betsson', [ 2.05, 3.2, 2.1, 1.2 ] ), /\+ bonus/, 'sotto 1,25 non conta' );
			assert.match( await multi( 'Betsson', [ 2.05, 3.2, 2.1, 1.75, 1.5 ] ), /bonus 6%/ );
			// 0.9.258: su Eurobet conta ogni esito del Bet Builder (schermata di Andrea: 562,70), entro 7 giorni
			const eu = [ 1.83, 2.15, 1.77, 1.48 ], te = await multi( 'Eurobet', eu );
			assert.match( te, /Quota 51,53 \+ bonus 9,2%/ );
			assert.match( te, /Manca 1 evento con quota da 1,25 in su per il bonus multipla Eurobet del 14,1%\. Conta ogni esito/ );
			const ve = num( ( await vinc( 0 ) )[ 1 ] );
			assert.ok( Math.abs( ve - 562.7 ) < 0.2, 'vincita Eurobet ' + ve );
			// 0.9.267: valore del bonus nel Bet-Check, segue la puntata; vincita con bonus = vincita senza + valore
			await js( '.bbs-op [data-det^=b] summary' );
			const vb = op( 0 ).locator( '.bns-bct .bns-ok' );
			await vb.waitFor();
			assert.ok( Math.abs( num( await vb.innerText() ) - ve * 9.2 / 109.2 ) < 0.05, 'valore bonus ' + await vb.innerText() );
			await op( 0 ).locator( '[data-st]' ).fill( '20' );
			assert.ok( Math.abs( num( await vb.innerText() ) - 2 * ve * 9.2 / 109.2 ) < 0.1 );
			await foto( 'eurobet' );
			const lon = await multi( 'Eurobet', eu, 7.1 );
			assert.match( lon, /Niente bonus Eurobet: una partita si gioca oltre 7 giorni da adesso\./ );
			assert.doesNotMatch( lon, /\+ bonus/ );
			await js( '.bbs-op [data-det^=b] summary' );
			await op( 0 ).locator( '.bns-bct' ).waitFor();
			assert.strictEqual( await vb.count(), 0, 'senza bonus niente riquadro' );
			// Marathonbet e Bgame: il Bet Builder non conta (schermate di Andrea: 4 singole niente, 5 singole 5%)
			const ma = await multi( 'Marathonbet', [ 1.84, 2.15, 1.52, 1.91 ] );
			assert.match( ma, /Manca 1 evento con quota da 1,25 in su per il bonus multipla Marathonbet del 5%\. Gli esiti del Bet Builder non contano/ );
			assert.doesNotMatch( ma, /\+ bonus/ );
			await foto( 'marathon' );
			// 0.9.276: su Sisal il Bet Builder vale un evento solo (Andrea): con 3 singole sono 4, con 4 singole 5
			const s3 = await multi( 'Sisal', [ 1.84, 2.15, 1.52 ] );
			assert.match( s3, /Manca 1 evento con quota da 1,25 in su per il bonus multipla Sisal del 4%\. Il Bet Builder di una partita conta come un evento solo/ );
			assert.doesNotMatch( s3, /\+ bonus/ );
			const s4 = await multi( 'Sisal', [ 1.84, 2.15, 1.52, 1.91 ] );
			assert.match( s4, /\+ bonus 4%/ );
			assert.match( s4, /bonus multipla Sisal dell'8%/ ); // 0.9.277
			assert.doesNotMatch( await multi( 'Sisal', [ 1.84, 2.15, 1.52, 1.2 ] ), /\+ bonus/, 'sotto 1,25 non conta' );
			const bg = await multi( 'Bgame', [ 2.15, 1.83, 1.51, 2.23, 1.9 ] );
			assert.match( bg, /\+ bonus 5%/ );
			assert.match( bg, /Manca 1 evento con quota da 1,20 in su per il bonus multipla Bgame del 10%/ );
			assert.strictEqual( num( await op( 0 ).locator( '.bns-go strong' ).innerText() ), Math.round( 285 * 2.36 * K( 'Bgame' ) ) / 100 );
			}
			if ( '1' === process.env.PARTE ) { await c.close(); assert.deepStrictEqual( errs, [] ); return; }
			// 0.9.260: prezzi veri di Fiorentina-Lazio (Andrea, 25/12/2026): bookmaker, quote singole, prezzo; 0 = coppia rifiutata
			const VERI = [
				[ 'Bgame', '1', 3.35, 'Over 1,5', 1.18, 3.36 ], [ 'Bgame', '1', 3.35, 'Goal', 1.54, 4.9 ], [ 'Bgame', '2', 2, 'Over 2,5', 1.58, 2.42 ], [ 'Bgame', '1', 3.35, 'Under 2,5', 2.19, 5.66 ], [ 'Bgame', 'X', 3.8, 'Goal', 1.54, 0 ],
				[ 'Marathonbet', '1', 3.31, 'Over 1,5', 1.18, 3.32 ], [ 'Marathonbet', '1', 3.31, 'Goal', 1.56, 4.91 ], [ 'Marathonbet', '2', 1.99, 'Over 2,5', 1.59, 2.43 ], [ 'Marathonbet', '1', 3.31, 'Under 2,5', 2.21, 5.63 ], [ 'Marathonbet', 'X', 3.77, 'Goal', 1.56, 4.93 ], [ 'Marathonbet', 'X', 3.77, 'Under 2,5', 2.21, 0 ],
				[ 'Bgame', '1', 2.25, 'No Goal', 1.93, 3.63 ], [ 'Bgame', 'X', 3.3, 'Over 2,5', 1.93, 6.36 ], [ 'Bgame', '2', 3.2, 'Goal', 1.74, 5.3 ], [ 'Bgame', '1', 2.25, 'Over 3,5', 3.2, 5.53 ], [ 'Bgame', '1', 2.25, 'Under 3,5', 1.28, 2.25 ],
				[ 'Marathonbet', '1', 2.23, 'No Goal', 1.97, 3.69 ], [ 'Marathonbet', 'X', 3.28, 'Over 2,5', 1.95, 6.39 ], [ 'Marathonbet', '2', 3.15, 'Goal', 1.78, 5.33 ], [ 'Marathonbet', '1X', 1.34, 'Over 3,5', 3.3, 3.39 ], [ 'Marathonbet', '1', 2.23, 'Under 3,5', 1.29, 2.22 ],
				[ 'Bgame', 'X', 3.3, 'Over 1,5', 1.35, 4.31 ], [ 'Bgame', '2', 2.05, 'No Goal', 1.79, 3.08 ], [ 'Bgame', '1', 3.7, 'Over 2,5', 2.08, 5.91 ], [ 'Bgame', '2', 2.05, 'Over 1,5', 1.35, 2.12 ], [ 'Bgame', '1X', 1.73, 'Goal', 1.88, 2.49 ], // Bologna-Juventus, 29/12/2026
				[ 'Marathonbet', 'X', 3.31, 'Over 1,5', 1.35, 4.32 ], [ 'Marathonbet', '2', 2.05, 'Over 1,5', 1.35, 2.12 ], [ 'Marathonbet', '2', 2.05, 'No Goal', 1.82, 3.12 ], [ 'Marathonbet', '1', 3.71, 'Over 2,5', 2.1, 5.99 ], [ 'Marathonbet', '1X', 1.74, 'Goal', 1.92, 2.55 ],
				[ 'Betsson', 'X', 3.3, 'Under 3,5', 1.25, 0 ], [ 'Betsson', 'Goal', 1.92, 'Under 3,5', 1.25, 0 ], [ 'Betsson', 'No Goal', 1.82, 'Over 2,5', 2.01, 0 ], [ 'Betsson', '1X', 1.75, 'Goal', 1.92, 3.18 ], [ 'Betsson', 'X', 3.3, 'Over 1,5', 1.32, 4.21 ], [ 'Betsson', '2', 2.1, 'No Goal', 1.82, 3.2 ],
				[ 'Bgame', 'X', 3.3, 'Under 3,5', 1.23, 0 ], [ 'Bgame', 'Goal', 1.88, 'Under 3,5', 1.23, 0 ], [ 'Bgame', 'No Goal', 1.79, 'Over 2,5', 2.08, 0 ],
				[ 'Marathonbet', 'X', 3.31, 'Under 3,5', 1.24, 0 ], [ 'Marathonbet', 'Goal', 1.92, 'Under 3,5', 1.24, 0 ], [ 'Marathonbet', 'No Goal', 1.82, 'Over 2,5', 2.1, 0 ] // Bologna-Juventus, 29/12/2026
			];
			for ( const [ b, e1, q1, e2, q2, v ] of VERI.filter( ( x, i ) => ! process.env.PARTE || i % 2 === process.env.PARTE - 2 ) ) {
				await p.evaluate( ( [ b, l ] ) => {
					localStorage.bn_schedina = '[]';
					localStorage.bn_bb = JSON.stringify( { op: [ { id: 1, b: b, n: 1, st: '10', legs: l.map( x => ( { ev: '1', es: x[ 0 ], q: x[ 1 ], b: b, a: {}, m: 'Casa – Ospite', u: '', t: Date.now() / 1000 + 86400 } ) ) } ], act: 1, id: 2 } );
				}, [ b, [ [ e1, q1 ], [ e2, q2 ] ] ] );
				await apri( urls[ 0 ] );
				await js( '.bns-pill' );
				await js( '[data-az=tab][data-k=b]' );
				const nome = b + ' ' + e1 + ' + ' + e2;
				if ( v ) {
					assert.ok( ( await testo( 0 ) ).includes( 'partendo dalle quote singole di ' + b + ' per questi due esiti' ), nome );
					const q = num( await op( 0 ).locator( '.bns-go strong' ).innerText() );
					assert.ok( Math.abs( q - v ) <= 0.03, nome + ': ' + q + ' contro ' + v );
				} else {
					assert.ok( ( await testo( 0 ) ).includes( b + ' non accetta questi due esiti insieme' ), nome );
				}
			}
			if ( '2' === process.env.PARTE ) { await c.close(); assert.deepStrictEqual( errs, [] ); return; }
			// 0.9.264: un esito che comprende gli altri ha un solo avviso con due pulsanti; la quota del bookmaker si confronta con la stima
			const apriBb = async l => {
				await p.evaluate( l => {
					localStorage.bn_schedina = '[]';
					localStorage.bn_bb = JSON.stringify( { op: [ { id: 1, b: 'Eurobet', n: 1, st: '10', legs: l.map( x => ( { ev: '1', es: x[ 0 ], q: x[ 1 ], b: 'Eurobet', a: x[ 2 ] || {}, m: 'Casa – Ospite', u: '', t: Date.now() / 1000 + 86400 } ) ) } ], act: 1, id: 2 } );
				}, l );
				await apri( urls[ 0 ] );
				await js( '.bns-pill' );
				await js( '[data-az=tab][data-k=b]' );
				await op( 0 ).locator( '.bbs-win' ).first().waitFor();
			};
			const TRE = [ [ 'Risultato esatto: 3-0', 13 ], [ '1', 2 ], [ 'No Goal', 1.9 ], [ 'Over 2,5', 1.8 ] ];
			await apriBb( TRE );
			assert.match( await testo( 0 ), /include già Vince Casa \(1\), No Goal e Over 2,5: la quota dipende solo da 3-0\./ );
			assert.strictEqual( await op( 0 ).locator( '.is-red' ).count(), 3 );
			assert.strictEqual( await op( 0 ).locator( '.bbs-dom' ).count(), 1 );
			assert.strictEqual( num( await op( 0 ).locator( '.bns-go strong' ).innerText() ), 13 );
			assert.doesNotMatch( await testo( 0 ), /Quota stimata Bet Builder|Calcolata da Betnero/, 'la quota del 3-0 e vera, non stimata' );
			await foto( 'incluso' );
			await js( '[data-az=tieni]' );
			assert.deepStrictEqual( await dati(), { s: [ 'Risultato esatto: 3-0@Eurobet' ], b: [] } );
			await js( '.bbs-toast button' );
			assert.deepStrictEqual( await dati(), { s: [], b: [ 'Eurobet1:Risultato esatto: 3-0+1+No Goal+Over 2,5' ] } );
			await js( '[data-az=tab][data-k=b]' );
			await js( '.bbs-dom [data-az=delleg]' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Eurobet1:1+No Goal+Over 2,5' ] );
			await op( 0 ).locator( '.bbs-win' ).first().waitFor();
			assert.strictEqual( await op( 0 ).locator( '.bbs-dom, .is-red' ).count(), 0 );
			// 0.9.265: la stima arriva col menu Converti aperto: il menu resta, col focus, e funziona
			let via;
			await p.route( /schedina\/combo\?.*ev=1&/, async r => { await new Promise( ok => { via = ok; } ); await r.fulfill( { json: { p: 0.17, q: 5 } } ); }, { times: 1 } );
			await p.evaluate( () => { const d = JSON.parse( localStorage.bn_bb ); d.op[ 0 ].legs = d.op[ 0 ].legs.filter( l => 'No Goal' !== l.es ).map( l => ( { ...l, a: { Betsson: l.q } } ) ); localStorage.bn_bb = JSON.stringify( d ); } );
			await apri( urls[ 0 ] );
			await js( '.bns-pill' );
			await js( '[data-az=tab][data-k=b]' );
			await js( '[data-m=converti]' );
			assert.strictEqual( await op( 0 ).locator( '.bbs-win' ).count(), 0, 'la stima non e ancora arrivata' );
			while ( ! via ) { await p.waitForTimeout( 20 ); }
			via();
			await op( 0 ).locator( '.bbs-win' ).first().waitFor();
			assert.strictEqual( await p.locator( '.bbs-scelta' ).count(), 1 );
			assert.strictEqual( await p.evaluate( () => document.querySelector( '.bbs-scelta' ).contains( document.activeElement ) ), true );
			await js( '.bbs-scelta [data-b=Betsson]' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Betsson1:1+Over 2,5' ] );
			assert.strictEqual( await p.locator( '.bbs-scelta' ).count(), 0 );
			// comprese da due esiti insieme, non da uno solo: nessun avviso unico
			await apriBb( [ [ '1', 2 ], [ 'Goal', 1.8 ], [ 'Over 2,5', 1.8 ] ] );
			assert.strictEqual( await op( 0 ).locator( '.bbs-dom' ).count(), 0 );
			assert.match( await testo( 0 ), /Over 2,5\s*Già compreso negli altri/ );
			await js( '.bbs-op [data-det^=b] summary' );
			const campo = op( 0 ).locator( '[data-of]' ), giu = () => op( 0 ).locator( '.bbs-giu' ).innerText();
			await campo.waitFor();
			for ( const [ v, t ] of [ [ '5,25', /Sopra la nostra stima \(\+5%\)/ ], [ '5.20', /In linea/ ], [ '4,80', /In linea/ ], [ '4,75', /Sotto la nostra stima \(-5%\)/ ], [ '1', /^$/ ], [ 'abc', /^$/ ], [ '5,50', /\+10%/ ] ] ) {
				await campo.fill( v );
				assert.match( await giu(), t, v );
			}
			await foto( 'verifica' );
			assert.match( await testo( 0 ), /Quota stimata Bet Builder[^]*partendo dalle quote dei risultati esatti, con il margine/ );
			assert.match( await testo( 0 ), /Probabilità calcolata dalle quote dei risultati esatti, senza il margine dei bookmaker/ );
			await js( '[data-az=delleg][data-es="Over 2,5"]' );
			await campo.waitFor();
			assert.strictEqual( await campo.inputValue(), '', 'esiti cambiati: la quota scritta non vale piu' );
			// 0.9.310: Confronta e, sotto, "Ho già un conto su". Eurobet 5,00 e Sisal 4,85 (in linea), Betsson 1,95 x 2,6 x 0,945 = 4,79 (4,4% sotto, no), Bgame e Marathonbet senza una quota
			await p.route( /schedina\/combo\?.*ev=1&.*b=Sisal/, r => r.fulfill( { json: { p: 0.17, q: 4.85 } } ) );
			const A = { Sisal: 1.9, Betsson: 1.95, Bgame: 1.9 }, B = { Sisal: 2.5, Betsson: 2.6 }, cfr = op( 0 ).locator( '[data-det=cfr]' ),
				righe = () => cfr.locator( '.bns-rr' ).evaluateAll( l => l.map( e => e.querySelector( 'img' ).alt + ' ' + e.querySelector( 'small' ).textContent + ( e.querySelector( '.bns-rt' ) ? ' ' + e.querySelector( '.bns-rt' ).textContent : '' ) ) ),
				apriCfr = async l => { await apriBb( l ); await p.waitForFunction( () => ! /calcolo/.test( document.querySelector( '[data-det=cfr]' ).textContent ) ); if ( ! await cfr.evaluate( e => e.open ) ) { await cfr.locator( 'summary' ).click(); } };
			await apriCfr( [ [ '1', 2, A ], [ 'Over 2,5', 2.6, B ] ] );
			assert.deepStrictEqual( await righe(), [ 'Eurobet quota stimata 5,00 In linea · È quello scelto', 'Sisal quota stimata 4,85 In linea', 'Betsson quota stimata 4,79' ] );
			assert.match( await cfr.innerText(), /Eurobet e Sisal sono in linea: quota circa 5,00[^]*Bgame non compare: non offre Over 2,5\.[^]*Marathonbet non compare: non offre Vince Casa \(1\) e Over 2,5\./ );
			assert.deepStrictEqual( await op( 0 ).locator( 'details' ).evaluateAll( l => l.map( e => e.dataset.det ) ), [ 'cfr', 'conti', 'b1' ] );
			await op( 0 ).locator( '[data-st]' ).fill( '20' );
			assert.strictEqual( num( await cfr.locator( '.bns-rv strong' ).nth( 1 ).innerText() ), 97 );
			await foto( 'confronta' );
			// i conti esclusi spariscono; "Ripristina tutti" non tocca i bookmaker senza Bet Builder; esclusi tutti, tornano tutti
			await p.evaluate( () => { localStorage.bn_conti = '["Altro libro"]'; } );
			await apriCfr( [ [ '1', 2, A ], [ 'Over 2,5', 2.6, B ] ] );
			assert.strictEqual( await op( 0 ).locator( '.bns-ct' ).count(), LIBRI.length );
			await js( '.bbs-op .bns-ct[data-k=Sisal]' );
			assert.match( await cfr.innerText(), /la vincita stimata più alta è su Eurobet: quota 5,00/ );
			assert.strictEqual( ( await righe() ).length, 2 );
			await foto( 'confronta-conti' );
			await js( '.bbs-op .bns-ctr' );
			assert.strictEqual( await p.evaluate( () => localStorage.bn_conti ), '["Altro libro"]' );
			for ( const k of LIBRI ) { await js( '.bbs-op .bns-ct[data-k=' + k + ']' ); }
			assert.strictEqual( ( await righe() ).length, 3 );
			for ( const k of LIBRI ) { await js( '.bbs-op .bns-ct[data-k=' + k + ']' ); }
			await js( '[data-det=cfr] [data-b=Betsson]' );
			assert.deepStrictEqual( ( await dati() ).b, [ 'Betsson1:1+Over 2,5' ] );
			await js( '.bbs-toast button' );
			// coppia rifiutata, poi tre esiti: la regola si legge
			await apriCfr( [ [ 'X', 3, { Betsson: 3, Bgame: 3, Marathonbet: 3, Sisal: 3 } ], [ 'Under 2,5', 1.8, { Betsson: 1.8, Bgame: 1.8, Marathonbet: 1.8, Sisal: 1.8 } ] ] );
			assert.match( await cfr.innerText(), /Betsson, Bgame e Marathonbet non compaiono: non accettano questi due esiti insieme\./ );
			await apriCfr( [ [ '1', 2, A ], [ 'Over 2,5', 2.6, B ], [ 'Goal', 1.8, { Sisal: 1.8, Betsson: 1.8 } ] ] );
			assert.match( await cfr.innerText(), /Betsson, Bgame e Marathonbet non compaiono: accettano al massimo 2 esiti per partita\./ );
			assert.strictEqual( ( await righe() ).length, 2 );
			await foto( 'confronta-tre' );
			assert.deepStrictEqual( errs, [] );
			await c.close();
		} ) );
		console.log( 'OK: Bet Builder su desktop e telefono' );
	} finally {
		await b.close();
	}
} )().catch( e => { console.error( e ); process.exit( 1 ); } );

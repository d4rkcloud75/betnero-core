// Il "+" del Radar apre la finestra della quota (schedina o Bet Builder), sul sito vero con lo schedina.js di questa cartella: node tools/test-radar-piu.js
process.chdir( require( 'os' ).tmpdir() );
const {chromium}=require('playwright'),fs=require('fs');const R=__dirname+'/../assets/js/schedina.js';
(async()=>{const b=await chromium.launch();await Promise.all([['calcio/serie-a',390],['calcio',1366],['calcio/serie-a',320]].map(async([u,w])=>{const c=await b.newContext({viewport:{width:w,height:900}}),p=await c.newPage(),er=[],o=[];p.on('pageerror',e=>er.push(e.message));
if(!process.argv[2])await c.route(/schedina(\.min)?\.js/,r=>r.fulfill({contentType:'application/javascript',body:fs.readFileSync(R,'utf8')}));
await p.goto('https://www.betnero.it/scommesse-sportive/'+u+'.html?nc='+Date.now(),{waitUntil:'load',timeout:45000});await p.addStyleTag({content:'#cookie-notice{display:none!important}'});await p.mouse.move(100,300);await p.mouse.move(120,340);await p.waitForSelector('.bns-pill',{state:'attached'});await p.waitForTimeout(1500);
const ok=(x,t)=>o.push((x?'ok ':'ERRORE ')+t),sch=()=>p.evaluate(()=>document.querySelectorAll('.bnr-card .bns-add.is-sel').length);
const con=await p.evaluate(()=>[...document.querySelectorAll('.bnr-card .bnr-mk[data-m="1x2"] .bns-add')].findIndex(x=>window.bnsBooks[x.dataset.b].bb)),x=p.locator('.bnr-card .bnr-mk[data-m="1x2"] .bns-add').nth(con);
const tap=async()=>{await x.evaluate(e=>e.click());await p.waitForSelector('.bnqp')};
await tap();await p.waitForTimeout(1500);const t=await p.locator('.bnqp').innerText();ok(await sch()===0&&/Aggiungi alla schedina/.test(t)&&/Aggiungi al Bet Builder/.test(t)&&/Andamento/.test(t),'finestra con schedina e Bet Builder, niente aggiunto da solo');
const g=await p.locator('.bnqp-go').evaluate(e=>[e.getAttribute('href'),e.target]),d=await x.evaluate(e=>[e.dataset.g,e.dataset.gb?'_blank':'']);ok(g[0]===d[0]&&g[1]===d[1],'link al bookmaker '+g);await p.screenshot({path:'pp'+w+'.png'});
await p.locator('.bnqp-add:not(.bbs-piu)').click();await p.waitForTimeout(300);ok(await sch()>0,'in schedina');
await tap();ok(/togli/.test(await p.locator('.bnqp').innerText()),'secondo tocco: togli');await p.locator('.bnqp-add:not(.bbs-piu)').click();await p.waitForTimeout(300);ok(await sch()===0,'tolto');
await tap();await p.locator('.bbs-piu').click();await p.waitForTimeout(500);ok(await p.evaluate(()=>JSON.parse(localStorage.bn_bb).op.length)===1,'nel Bet Builder');
const s=await p.evaluate(()=>{const i=[...document.querySelectorAll('.bnr-card .bns-add')].find(x=>!window.bnsBooks[x.dataset.b].bb);if(!i)return null;i.click();return document.querySelector('.bnqp').innerText.includes('Bet Builder')});ok(s!==true,'bookmaker senza Bet Builder: solo schedina '+s);
if(er.length||o.some(x=>/^ERR/.test(x)))process.exitCode=1;console.log('['+u+' '+w+'] errori',er.length,er[0]||'','\n  '+o.join('\n  '))}));await b.close()})()

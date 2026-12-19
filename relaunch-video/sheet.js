const {chromium}=require('playwright');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:process.env.SQ?{width:1080,height:1080}:{width:1920,height:1080}});const errs=[];p.on('pageerror',e=>errs.push(e.message));p.on('console',m=>m.type()==='error'&&errs.push(m.text()));
await p.goto('file://'+__dirname+'/index.html' + (process.env.CUT ? '?cut=' + process.env.CUT : '') + (process.env.SQ ? '&format=square' : ''));await p.evaluate(()=>window.ready);
const ts=process.argv.slice(2).map(Number);
for(const t of ts){await p.evaluate(t=>window.seek(t),t);await p.screenshot({path:`out/t${String(t).padStart(5,'0')}.png`});}
console.log(errs);await b.close();})();

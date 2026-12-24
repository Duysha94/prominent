// render.js FROM TO DIR [STEP]
const pw=require('playwright');const [a,b,dir,step='1']=process.argv.slice(2);require('fs').mkdirSync(dir,{recursive:true});
(async()=>{const br=await pw.chromium.launch();const p=await br.newPage({viewport:{width:1920,height:1080}});p.on('pageerror',e=>console.log('ERR',e.message));await p.goto('http://127.0.0.1:8096/comp.html');await p.evaluate(()=>window.ready);
for(let f=+a;f<+b;f+=+step){await p.evaluate(n=>window.seek(n),f);await p.screenshot({path:`${dir}/${String(f).padStart(5,'0')}.jpg`,type:'jpeg',quality:97})}await br.close()})().catch(e=>{console.log('FAIL',e.message);process.exit(1)})

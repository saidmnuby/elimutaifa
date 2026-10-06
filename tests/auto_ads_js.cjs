const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(require('node:path').join(__dirname,'../assets/js/placements.js'),'utf8');
async function run(hostname){
 const scripts=[],signals=[];
 const slots=[{dataset:{etPlacementSlot:'top',etPlacementPage:'home'}}];
 const auto={provider:'adsense_auto',slot:'auto',network_id:'a'.repeat(24),publisher:'ca-pub-1234567890123456'};
 const document={currentScript:{src:'https://example.com/assets/js/placements.js'},readyState:'complete',head:{appendChild(){},append(script){scripts.push(script);script.onload();}},body:{appendChild(){throw Error('Direct popup appeared beside Auto ads');}},createElement(){return {};},createDocumentFragment(){return {childNodes:[]};},querySelectorAll(selector){return selector==='[data-et-placement-slot]'?slots:[];},getElementById(){return null;}};
 const fetch=async(url,options)=>{if(options?.method==='POST'){signals.push(JSON.parse(options.body));return {};}return {ok:true,json:async()=>({items:[auto,{slot:'popup',kind:'sponsor',format:'card'}]})};};
 vm.runInNewContext(source,{document,window:{},URL,AbortController,setTimeout,clearTimeout,fetch,navigator:{doNotTrack:'0'},location:{hostname,href:'https://example.com/'}});
 await new Promise(resolve=>setTimeout(resolve,20));
 return {scripts,signals};
}
(async()=>{
 const live=await run('example.com');assert.equal(live.scripts.length,1);assert.match(live.scripts[0].src,/pagead2\.googlesyndication\.com/);assert.deepEqual(live.signals.map(s=>s.event),['mounted','loaded']);
 const local=await run('localhost');assert.equal(local.scripts.length,0);assert.equal(local.signals.length,0);
 console.log('PASS: one Google Auto ads loader, no local popup, local readiness signals and no live ads on localhost. Stubbed network only.');
})().catch(e=>{console.error(e);process.exitCode=1;});

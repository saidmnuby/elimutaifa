const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(require('node:path').join(__dirname,'../assets/js/placements.js'),'utf8');
class Element {
 constructor(tag){this.tag=tag;this.childNodes=[];this.dataset={};this.style={};this.attrs={};this.hidden=true;this.className='';this.classList={add:(name)=>{this.className+=' '+name;}};}
 appendChild(child){this.childNodes.push(child);return child;}
 append(...children){children.forEach(child=>this.appendChild(child));if(this.tag==='head')children.forEach(child=>{if(child.tag==='script')child.onload?.();});}
 replaceChildren(fragment){this.childNodes=[...fragment.childNodes];}
 setAttribute(name,value){this.attrs[name]=value;}
 before(){} after(){} remove(){} addEventListener(){}
 querySelector(selector){return descendants(this).find(e=>selector==='.et-network-area'&&e.className.includes('et-network-area'))||null;}
 set innerHTML(value){throw Error('Unexpected HTML injection');}
}
function descendants(root){return root.childNodes.flatMap(child=>[child,...descendants(child)]);}
const delay=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function run(items,widths){
 const slots=Object.entries(widths).map(([name,width])=>{const e=new Element('div');e.dataset={etPlacementSlot:name,etPlacementPage:'announcements'};e.clientWidth=width;return e;});
 const head=new Element('head'),signals=[],listeners={},observers=[];
 class ResizeObserver {constructor(fn){this.fn=fn;}observe(body){observers.push({body,fn:this.fn});}}
 const window={innerWidth:1000,ResizeObserver,addEventListener:(type,fn)=>listeners[type]=fn,matchMedia:()=>({matches:true,addEventListener(){}})};
 const document={currentScript:{src:'https://example.com/assets/js/placements.js'},readyState:'complete',head,createElement:tag=>new Element(tag),createDocumentFragment:()=>new Element('fragment'),createComment:()=>new Element('comment'),getElementById:()=>null,querySelector:()=>null,querySelectorAll:selector=>selector==='[data-et-placement-slot]'?slots:slots.flatMap(descendants).filter(e=>e.className.includes('et-network-placement'))};
 const fetch=async(url,options)=>{if(options?.method==='POST'){signals.push(JSON.parse(options.body));return {};}return {ok:true,json:async()=>({items})};};
 vm.runInNewContext(source,{document,window,ResizeObserver,URL,AbortController,setTimeout,clearTimeout,fetch,navigator:{doNotTrack:'0'},location:{hostname:'example.com',href:'https://example.com/',origin:'https://example.com'}});
 await delay(25);return {slots,head,signals,listeners,observers};
}
const network=(slot,format,id,provider='adsterra')=>({id:'network-'+id,network_id:id,provider,slot,ad_format:format,publisher:'ca-pub-1234567890123456',unit_code:'b'.repeat(32),script_url:'https://example.com/'+'b'.repeat(32)+'/invoke.js'});
const direct=slot=>({id:1,slot,format:'card',kind:'sponsor',href:'https://example.com/notice',sponsor_name:'Sponsor',title:'Direct placement'});
(async()=>{
 const items=[network('top','728x90','wide'),network('top','320x50','mobile'),network('bottom','native','native'),direct('bottom'),network('left','160x600','left'),network('right','160x300','right'),network('square','300x250','square'),network('sidebar_square','native','sidebar'),network('auto','native','auto','adsense_auto')];
 const result=await run(items,{top:900,bottom:900,left:160,right:160,square:300,sidebar_square:180});
 const frames=()=>result.slots.flatMap(descendants).filter(e=>e.tag==='iframe');
 assert.equal(frames().length,6);
 assert.equal(frames()[0].width,728);assert.equal(frames()[0].height,90);
 assert.equal(result.slots.find(s=>s.dataset.etPlacementSlot==='bottom').childNodes[1].className,'et-placement et-placement--card');
 frames().forEach(frame=>{assert.match(frame.src,/\/ad-frames\/banner\//);assert.ok(frame.attrs.sandbox.includes('allow-same-origin'));});
 const nativeFrame=frames().find(frame=>frame.width==='100%');let nativeHeight=420;
 nativeFrame.contentDocument={body:{getBoundingClientRect:()=>({height:nativeHeight})}};
 nativeFrame.onload();assert.equal(nativeFrame.height,420,'Native content height clipped');
 nativeHeight=180;result.observers[0].fn();assert.equal(nativeFrame.height,180,'Native refresh left stale vertical space');
 assert.equal(result.head.childNodes.filter(e=>e.tag==='script').length,1);
 const original=frames()[0],mounted=result.signals.length;
 result.listeners.resize();await delay(180);
 assert.equal(frames()[0],original,'Unchanged width recreated an ad');
 assert.equal(result.signals.length,mounted,'Unchanged width repeated ad signals');
 result.slots[0].clientWidth=340;result.listeners.resize();await delay(180);
 assert.equal(frames()[0].width,320,'Mobile banner not selected');
 assert.equal(result.head.childNodes.filter(e=>e.tag==='script').length,1,'Resize duplicated Google loader');
 const fallback=await run([network('top','728x90','wide'),direct('top')],{top:340});
 assert.equal(fallback.slots[0].childNodes[0].className,'et-placement et-placement--card','Large banner displaced direct fallback');
 const empty=await run([network('top','728x90','wide')],{top:340});assert.equal(empty.slots[0].hidden,true,'Oversized banner left an empty visible slot');
 const google=await run([network('top','native','display','adsense')],{top:340});
 assert.equal(google.slots[0].childNodes[0].childNodes[1].childNodes[0].tag,'ins','AdSense display loader changed');
 console.log('PASS: all six slots, Native/fixed Adsterra frames, mobile selection, direct fallback, AdSense display/Auto isolation and no reload on unchanged resize. Stubbed network only.');
})().catch(error=>{console.error(error);process.exitCode=1;});

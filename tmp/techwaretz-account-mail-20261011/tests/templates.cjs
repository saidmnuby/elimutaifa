// Static catalogue contract: new selections must be accepted by the order API.
// Does not contact the server, create orders, send email or use customer data.
const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm'),assert=require('node:assert/strict');
const base=path.resolve(__dirname,'..');
const context=vm.createContext({URL,document:{baseURI:'http://localhost/elimutaifa/output/techwaretz/'}});
for(const file of ['creative-templates.js','expanded-templates.js','specialist-templates.js'])vm.runInContext(fs.readFileSync(path.join(base,'assets',file),'utf8'),context,{filename:file});
const app=fs.readFileSync(path.join(base,'assets/app.js'),'utf8');
vm.runInContext(app.slice(0,app.indexOf("let lang='en'")),context);
const items=vm.runInContext('templates',context);
assert.equal(items.length,34);assert.equal(new Set(items.map(t=>t.name)).size,34);assert.equal(new Set(items.map(t=>t.id)).size,34);
const api=fs.readFileSync(path.join(base,'api.php'),'utf8');
for(const t of items){
 assert(api.includes("'"+t.name+"'"),'Order API must accept '+t.name);
 if(!t.design)continue;
 const html=vm.runInContext('creativeDocument(templates.find(t=>t.id==='+t.id+'))',context);
 assert(html.includes('<h1')&&html.includes('<main')&&[...html.matchAll(/<section\b/g)].length>=2,'Complete preview for '+t.name);
 for(const [,url] of html.matchAll(/<img[^>]+src="([^"]+)"/g))assert(fs.existsSync(path.join(base,'assets/photos',path.basename(new URL(url).pathname))),'Image exists for '+t.name);
 const ids=new Set([...html.matchAll(/\bid="([^"]+)"/g)].map(m=>m[1]));
 for(const [,anchor] of html.matchAll(/href="#([^"]+)"/g))assert(ids.has(anchor),'Preview link target '+anchor+' exists in '+t.name);
 assert(!/<script\b|<form\b/i.test(html),'Concept preview has no real transaction in '+t.name);
}
console.log('PASS: 34 unique selections accepted by API; complete concept previews, local images and internal menu links.');

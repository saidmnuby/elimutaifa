const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
let ready, focused, scrolled=0, isOpen=false;
class Element { constructor(){this.children=[];this.dataset={};} setAttribute(){} append(...items){this.children.push(...items);} addEventListener(name,fn){this[name]=fn;} replaceChildren(...items){this.children=items;} focus(options){focused=options;} }
const details={get open(){return isOpen;},set open(v){isOpen=v;},addEventListener(){}};
const card={querySelector(){return details;},addEventListener(){}};
const block=new Element();block.dataset={youtubeId:'fixture',videoTitle:'Fixture'};block.closest=()=>card;block.getBoundingClientRect=()=>({top:(isOpen?600:240)-scrolled});
const document={addEventListener(name,fn){ready=fn;},querySelectorAll(){return [block];},createElement(){return new Element();},querySelector(){return {getBoundingClientRect(){return {bottom:70};}};}};
vm.runInNewContext(fs.readFileSync('announcements/media.js','utf8'),{document,encodeURIComponent,window:{scrollBy(options){scrolled+=options.top;}},requestAnimationFrame(fn){fn();}});
ready();block.children[0].click();
assert.equal(details.open,true);assert.equal(focused.preventScroll,true);assert.equal(block.getBoundingClientRect().top,240);assert.match(block.children[0].children[0].src,/autoplay=1/);
console.log('PASS: video expands, requests autoplay, focuses without scrolling and preserves its viewport position across layout changes.');

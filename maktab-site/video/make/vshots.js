const {chromium}=require('playwright');const {execSync}=require('child_process');const fs=require('fs');const S=process.argv[2]+'/';const V=S+'vid/';const R='http://127.0.0.1:8099';const P=R+'/portal/';
(async()=>{const b=await chromium.launch();const c=await b.newContext({viewport:{width:390,height:844},deviceScaleFactor:3});
await c.addInitScript(()=>document.addEventListener('DOMContentLoaded',()=>{const s=document.createElement('style');s.textContent='.pp-inst{display:none!important}.vring{position:absolute;border:4px solid #f5c542;border-radius:18px;box-shadow:0 0 0 6px rgba(245,197,66,.35),0 0 30px 6px rgba(245,197,66,.55);pointer-events:none;z-index:99999}*{scroll-behavior:auto!important;animation:none!important;transition:none!important}';document.head.appendChild(s)}));
const p=await c.newPage();p.on('dialog',d=>d.accept());let n=0;
const ring=async(sel,o={})=>{await p.evaluate(([sel,o])=>{document.querySelectorAll('.vring').forEach(e=>e.remove());if(!sel)return;const els=[...document.querySelectorAll(sel)].filter(e=>e.offsetParent!==null||getComputedStyle(e).position=='fixed');const e=o.text?els.find(x=>x.textContent.includes(o.text)):els[o.i||0];if(!e)throw new Error('no '+sel);if(!o.noscroll){e.scrollIntoView({block:o.block||'center'});if(o.dy)scrollBy(0,o.dy)}const r=e.getBoundingClientRect(),pad=o.pad??6;const d=document.createElement('div');d.className='vring';const fx=o.fixed;d.style.cssText=`position:${fx?'fixed':'absolute'};left:${r.left-pad+(fx?0:scrollX)}px;top:${r.top-pad+(fx?0:scrollY)}px;width:${r.width+pad*2-8}px;height:${r.height+pad*2-8}px`;document.body.appendChild(d)},[sel,o])};
const shot=async()=>{n++;await p.waitForTimeout(350);await p.screenshot({path:V+'s'+String(n).padStart(2,'0')+'.png'});console.log('shot',n,p.url())};
await p.goto(P+'?lang=en');await p.waitForTimeout(400);console.log(execSync('php '+S+'vseed.php '+S+'pd_t').toString());
// 1 login
await p.fill('[name=login]','0400 111 001');await p.fill('[name=pw]','FamilyPass123');await p.evaluate(()=>document.activeElement.blur());await ring('form button.b1',{block:'center',dy:-120});await shot();
await p.fill('[name=login]','0400111001');await p.click('form button.b1');await p.waitForTimeout(600);
// 2 choose child
await ring('a[href*="p=kid&id=4"]');await p.evaluate(()=>scrollTo(0,0));await ring('a[href*="p=kid&id=4"]',{noscroll:1});await shot();
await p.goto(P+'?p=kid&id=4');await p.waitForTimeout(500);
// 3 home top: reason reminder
await ring('a[href*="p=why"]',{i:0,noscroll:1});await shot();
// 4 homework to do
await ring('a[href*="p=sub&k=work"]',{i:0,block:'center'});await shot();
// 5 notices
await p.evaluate(()=>{const h=[...document.querySelectorAll('h2,h3')].find(x=>x.textContent.includes('Notices'));h.scrollIntoView({block:'start'});scrollBy(0,-110)});await ring(null);await shot();
// 6 class card + attendance
await p.evaluate(()=>{const h=[...document.querySelectorAll('h2,h3,b,div')].find(x=>x.textContent.trim().startsWith('Quran Level 1')&&x.children.length<3);h.scrollIntoView({block:'start'});scrollBy(0,-110)});await shot();
// 7 homework list
await p.evaluate(()=>{const h=document.querySelector('#hw');h.scrollIntoView({block:'start'});scrollBy(0,-100)});await shot();
// 8 progress top
await p.goto(P+'?p=progress');await p.waitForTimeout(500);await shot();
// 9 badges + exams
await p.evaluate(()=>{const h=[...document.querySelectorAll('h2,h3')].find(x=>x.textContent.includes('Exam results'));h.scrollIntoView({block:'end'});scrollBy(0,160)});await shot();
// 10 bottom bar
await p.goto(P);await p.waitForTimeout(400);await ring('.pp-bb',{fixed:1,noscroll:1,pad:2});await shot();
// 11 language + dark
await ring(null);await p.evaluate(()=>{for(const q of ['.pp-lang','.pp-moon']){const e=document.querySelector(q);e.style.outline='4px solid #f5c542';e.style.outlineOffset='3px';e.style.boxShadow='0 0 24px 6px rgba(245,197,66,.6)'}});await shot();await p.evaluate(()=>{for(const q of ['.pp-lang','.pp-moon']){const e=document.querySelector(q);e.style.outline='';e.style.boxShadow=''}});
// 12 account menu
await ring(null);await p.click('.pp-r a[href*="profile"], .pp-r summary, .pp-r button').catch(()=>{});await p.waitForTimeout(400);await shot();await p.evaluate(()=>{const d=[...document.querySelectorAll('.pp-r details')];d[0].open=false;d[d.length-1].open=true});await shot();
// 13 app page
await p.goto(P+'?p=app');await p.waitForTimeout(500);await shot();
await b.close()})()

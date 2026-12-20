const {chromium}=require('playwright');const {execSync}=require('child_process');const fs=require('fs');const S=process.argv[2]+'/';const V=S+'v2/';const R='http://127.0.0.1:8099';const P=R+'/portal/';
(async()=>{const b=await chromium.launch();const c=await b.newContext({viewport:{width:390,height:844},deviceScaleFactor:3});
await c.addInitScript(()=>document.addEventListener('DOMContentLoaded',()=>{const s=document.createElement('style');s.textContent='.pp-inst{display:none!important}.vring{border:4px solid #f5c542;border-radius:18px;box-shadow:0 0 0 6px rgba(245,197,66,.35),0 0 30px 6px rgba(245,197,66,.55);pointer-events:none;z-index:99999}html{scroll-behavior:auto!important}';document.head.appendChild(s)}));
const p=await c.newPage();p.on('dialog',d=>d.accept());const meta={};
// find element (by selector + optional text), scroll, optional ring; returns centre in viewport px
const at=async(sel,o={})=>p.evaluate(([sel,o])=>{document.querySelectorAll('.vring').forEach(e=>e.remove());const els=[...document.querySelectorAll(sel)].filter(e=>e.getClientRects().length);const e=o.text?els.find(x=>x.textContent.trim().includes(o.text)):els[o.i||0];if(!e)throw new Error('no '+sel+' '+(o.text||''));if(!o.noscroll){e.scrollIntoView({block:o.block||'center'});if(o.dy)scrollBy(0,o.dy)}const r=e.getBoundingClientRect();if(o.ring){const pad=o.pad??6,d=document.createElement('div');d.className='vring';const fx=o.fixed;d.style.cssText=`position:${fx?'fixed':'absolute'};left:${r.left-pad+(fx?0:scrollX)}px;top:${r.top-pad+(fx?0:scrollY)}px;width:${r.width+pad*2}px;height:${r.height+pad*2}px;box-sizing:border-box`;document.body.appendChild(d)}return [r.left+r.width*(o.fx??.5),r.top+r.height*(o.fy??.5)]},[sel,o]);
const shot=async(id,pt)=>{await p.waitForTimeout(900);await p.screenshot({path:V+id+'.png'});meta[id]=pt||null;console.log('shot',id,pt&&pt.map(Math.round))};
const open=async u=>{await p.goto(R+u);await p.waitForTimeout(1200);await p.keyboard.press('Escape');const x=p.locator('button:has-text("Explore"), button:has-text("×")').first();if(await x.isVisible().catch(()=>false))await x.click();await p.waitForTimeout(900)};
const logo='data:image/png;base64,'+fs.readFileSync(V+'logo.png').toString('base64');let pt;

// ---- registration form + part 2: the app ----
await p.goto(P+'?p=register&who=fam&lang=en');await p.waitForTimeout(600);await p.fill('[name=name]','Karim Ahmadi');await p.fill('[name=phone]','0400 111 001');await p.fill('[name=email]','family@example.com');await p.fill('[name=suburb]','Blair Athol');await p.evaluate(()=>document.activeElement.blur());
pt=await at('h1',{text:'About you',block:'start',dy:-20});pt=await at('[name=name]',{ring:1,noscroll:1});await shot('a14',pt);
await p.goto(P+'?lang=en');await p.waitForTimeout(400);console.log(execSync('php '+S+'vseed.php '+S+'pd_t').toString());
await p.fill('[name=login]','0400 111 001');await p.fill('[name=pw]','FamilyPass123');await p.evaluate(()=>document.activeElement.blur());pt=await at('form button.b1',{ring:1,block:'center',dy:-120});await shot('b01',pt);
await p.fill('[name=login]','0400111001');await p.click('form button.b1');await p.waitForTimeout(600);
await p.evaluate(()=>scrollTo(0,0));pt=await at('a[href*="p=kid&id=4"]',{ring:1,noscroll:1});await shot('b02',pt);
await p.goto(P+'?p=kid&id=4');await p.waitForTimeout(500);
pt=await at('a[href*="p=why"]',{i:0,noscroll:1,ring:1});pt=[pt[0],pt[1]+55];await shot('b03',pt);
pt=await at('a[href*="p=sub&k=work"]',{i:0,block:'center',ring:1});pt=[pt[0]+120,pt[1]];await shot('b04',pt);
pt=await p.evaluate(()=>{document.querySelectorAll('.vring').forEach(e=>e.remove());const h=[...document.querySelectorAll('h2,h3')].find(x=>x.textContent.includes('Notices'));h.scrollIntoView({block:'start'});scrollBy(0,-110);const r=h.getBoundingClientRect();return [r.left+150,r.top+90]});await shot('b05',pt);
pt=await p.evaluate(()=>{const h=[...document.querySelectorAll('h2,h3,b,div')].find(x=>x.textContent.trim().startsWith('Quran Level 1')&&x.children.length<3);h.scrollIntoView({block:'start'});scrollBy(0,-110);const r=h.getBoundingClientRect();return [r.left+60,r.top+170]});await shot('b06',pt);
pt=await p.evaluate(()=>{const h=document.querySelector('#hw');h.scrollIntoView({block:'start'});scrollBy(0,-100);const a=[...document.querySelectorAll('#hw a, a')].filter(x=>x.textContent.trim()=='Submit'&&x.getBoundingClientRect().top>0)[0].getBoundingClientRect();return [a.left+a.width/2,a.top+a.height/2]});await shot('b07',pt);
await p.goto(P+'?p=progress');await p.waitForTimeout(500);await shot('b08',[75,418]);
pt=await p.evaluate(()=>{const h=[...document.querySelectorAll('h2,h3')].find(x=>x.textContent.includes('Exam results'));h.scrollIntoView({block:'end'});scrollBy(0,160);const r=h.getBoundingClientRect();return [r.left+200,r.top+50]});await shot('b09',pt);
await p.goto(P);await p.waitForTimeout(400);pt=await at('.pp-bb',{fixed:1,noscroll:1,pad:2,ring:1});await shot('b10',pt);
await at('.pp-bb',{noscroll:1});await p.evaluate(()=>{for(const q of ['.pp-lang','.pp-moon']){const e=document.querySelector(q);e.style.outline='4px solid #f5c542';e.style.outlineOffset='3px';e.style.boxShadow='0 0 24px 6px rgba(245,197,66,.6)'}});pt=await p.evaluate(()=>{const r=document.querySelector('.pp-lang').getBoundingClientRect();return [r.left+r.width*.75,r.top+r.height/2]});await shot('b11',pt);
await p.evaluate(()=>{for(const q of ['.pp-lang','.pp-moon']){const e=document.querySelector(q);e.style.outline='';e.style.boxShadow=''}});
pt=await p.evaluate(()=>{const d=[...document.querySelectorAll('.pp-r details')];d[0].open=true;const r=d[0].querySelector('summary').getBoundingClientRect();return [r.left+r.width/2,r.top+r.height/2]});await shot('b12',pt);
pt=await p.evaluate(()=>{const d=[...document.querySelectorAll('.pp-r details')];d[0].open=false;d[d.length-1].open=true;const r=d[d.length-1].querySelector('summary').getBoundingClientRect();return [r.left+r.width/2,r.top+r.height/2]});await shot('b13',pt);
await p.goto(P+'?p=app');await p.waitForTimeout(500);await shot('b14',[195,440]);
fs.writeFileSync(V+'meta2.json',JSON.stringify(meta));await b.close()})()

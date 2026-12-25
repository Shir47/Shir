const {chromium}=require('playwright');const fs=require('fs');const D=JSON.parse(fs.readFileSync('parts.json'));
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1080,height:1920}});
for(const [name,head,L] of D){const steps=L.filter(x=>x[0]!='big'&&x[0]!='end').length;let s=0;
 for(let i=0;i<L.length;i++){const [k,t,c]=L[i];if(k!='big'&&k!='end')s++;await p.goto('http://127.0.0.1:8097/slide.html?'+new URLSearchParams({k,t,s:c,h:head,n:s+' / '+steps,w:100*(i+1)/L.length}));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(250);await p.screenshot({path:name+'-'+String(i).padStart(2,'0')+'.png'})}}
await b.close()})()

import os
S=os.environ['S']
s=open(S+'/v2/shots.js').read()
head=s[:s.index('// ---- part 1')].replace("const V=S+'v2/'","const V=S+'v2fa/'").replace('button:has-text("Explore")','button[data-wlc-x]')
a1=s[s.index('await p.setContent('):s.index("pt=await at('#hit'")]
a1=a1.replace('<b>Maktab Alzahra</b><u>','<b>مکتب الزهرا</b><u>').replace('Maktab Alzahra SA | Quran classes in Adelaide','مکتب الزهرا | کلاس‌های قرآن در ادلاید').replace('Weekend Quran classes for all ages, prayer times, programs and Maktab ONE family membership.','کلاس‌های قرآن آخر هفته برای همه سنین، اوقات نماز، برنامه‌ها و عضویت خانوادگی مکتب وان.').replace('<style>body{','<style>html{direction:rtl}body{').replace('.q u{margin-left:auto','.q u{margin-right:auto')
RING="const d=document.createElement('div');d.className='vring';d.style.cssText=`position:absolute;left:${r.left-6+scrollX}px;top:${r.top-6+scrollY}px;width:${r.width+12}px;height:${r.height+12}px;box-sizing:border-box`;document.body.appendChild(d);"
body=a1+r'''
pt=await at('#hit',{ring:1,noscroll:1,pad:4});await shot('a01',pt);
await open('/fa/?mood=off');await p.evaluate(()=>scrollTo(0,0));pt=await at('.hero .cta',{ring:1,noscroll:1,pad:8});await shot('a02',pt);
await open('/fa/registration/?mood=off');await p.evaluate(()=>{document.querySelector('#join').scrollIntoView({block:'start'});scrollBy(0,-80)});await p.waitForTimeout(700);pt=await at('#join a[href*="membership"]',{noscroll:1});await shot('a03',pt);
pt=await at('#join a[href*="register"]',{ring:1,dy:60});await shot('a04',pt);
await open('/fa/?mood=off');console.log(await p.evaluate(()=>[...document.querySelectorAll('.hero a')].map(a=>a.getAttribute('href')+'|'+a.textContent.trim().slice(0,20)).join('\n')));
pt=await p.evaluate(()=>{const c=[...document.querySelectorAll('.hero a')].filter(a=>/[۴4][۰0]/.test(a.textContent));const e=c[0];e.scrollIntoView({block:'center'});const r=e.getBoundingClientRect();RING return [r.left+r.width/2,r.top+r.height/2]});await shot('a05',pt);
await open('/fa/membership/?mood=off');const f='form[action*=join] ';await p.fill(f+'[name=name]','کریم احمدی');await p.fill(f+'[name=mobile]','0400 111 001');await p.fill(f+'[name=email]','family@example.com');await p.fill(f+'[name=address]','12 Sample Street');await p.fill(f+'[name=suburb]','Blair Athol');
const lab=async q=>p.locator(f+'label:has('+q+')').click();await lab('input[name=kind][value=family]');await lab('input[name=plan][value="40"]');
const kids=p.locator(f+'[name="kid[]"]'),ages=p.locator(f+'[name="age[]"]');await kids.nth(0).fill('حسن');await ages.nth(0).fill('9');await kids.nth(1).fill('فاطمه');await ages.nth(1).fill('7');
await lab('input[name=plang][value=fa]');await lab('input[name=via][value=email]');await p.locator(f+'[name=ok]').check();await p.evaluate(()=>document.activeElement.blur());
pt=await at(f+'[name=email]',{ring:1,block:'center',dy:40});await shot('a06',pt);
pt=await at(f+'label:has(input[name=kind][value=family])',{block:'start',dy:-150});await shot('a07',pt);
pt=await at(f+'button[type=submit], '+f+'button:not([type])',{ring:1,block:'center',dy:-120});await shot('a08',pt);
await p.locator(f+'button[type=submit], '+f+'button:not([type])').first().click();await p.waitForTimeout(2500);
pt=await at('a[href*="bill.php"]',{ring:1,block:'center',dy:-130});await shot('a09',pt);
const bill=await p.evaluate(()=>[...document.querySelectorAll('a')].find(a=>/bill\.php/.test(a.href)).href);console.log(bill);await p.goto(bill);await p.waitForTimeout(800);
await p.evaluate(()=>{const w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);let n;while(n=w.nextNode()){if(/^\s*\d{3}-\d{3}\s*$/.test(n.nodeValue))n.nodeValue='•••-•••';else if(/^\s*\d{7,10}\s*$/.test(n.nodeValue))n.nodeValue='••••••••'}});
await p.evaluate(()=>scrollTo(0,110));pt=await p.evaluate(()=>{const e=[...document.querySelectorAll('*')].filter(x=>x.children.length==0&&x.textContent.trim()=='مبلغ قابل پرداخت')[0].getBoundingClientRect();return [e.left-90,e.top+e.height/2]});await shot('a10',pt);
await p.evaluate(()=>{const h=[...document.querySelectorAll('h1,h2,h3')].find(x=>x.textContent.includes('طریقه پرداخت'));h.scrollIntoView({block:'start'});scrollBy(0,-30)});
pt=await p.evaluate(()=>{const e=[...document.querySelectorAll('*')].filter(x=>x.textContent.includes('توضیح (شماره مرجع شما)')).pop().parentElement;const r=e.getBoundingClientRect();RING return [r.left+r.width/2,r.top+r.height/2]});await shot('a11',pt);
await p.goto(P+'?p=register&lang=fa');await p.waitForTimeout(700);pt=await at('a[href*="who=fam"]',{ring:1,block:'center',dy:40});await shot('a13',pt);
'''.replace('RING',RING)
s2=open(S+'/v2/shots2.js').read();b2=s2[s2.index('// ---- registration form'):]
for a,b in [("who=fam&lang=en","who=fam&lang=fa"),("'Karim Ahmadi'","'کریم احمدی'"),("at('h1',{text:'About you',","at('h1',{"),("P+'?lang=en'","P+'?lang=fa'"),("vseed.php","vseedfa.php"),("x.textContent.includes('Notices')","x.textContent.includes('اعلان')"),("x.textContent.trim()=='Submit'","x.textContent.trim()=='تحویل'"),("x.textContent.includes('Exam results')","x.textContent.includes('نتایج امتحان')"),("x.textContent.trim().startsWith('Quran Level 1')","x.textContent.trim().startsWith('قرآن سطح ۱')"),("meta2.json","meta.json")]:
    assert a in b2,a; b2=b2.replace(a,b)
open(S+'/v2fa/shots.js','w').write(head+body+b2)

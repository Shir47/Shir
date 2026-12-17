import re,io
s=open('index.html',encoding='utf-8').read()
css=re.search(r'<style>(.*?)</style>',s,re.S).group(1)
body=re.search(r'<body>(.*?)<script>',s,re.S).group(1)
js=re.search(r'<script>(.*?)</script>',s,re.S).group(1)
U='/wp-content/uploads/2026/12/sasite-'
for a,b in [('assets/logo.png',U+'logo.webp'),('assets/toilet1.png',U+'toilet1.webp'),('assets/toilet2.png',U+'toilet2.webp'),('assets/fence1.jpg',U+'fence1.webp'),('assets/fence2.jpg',U+'fence2.webp')]:
    assert a in body; body=body.replace(a,b)
hp='<input type="text" name="company" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">'
n=body.count('onsubmit="return false"'); assert n==2,n
body=body.replace('<form class="quick" onsubmit="return false">','<form class="quick" data-src="quick" novalidate>'+hp)
body=body.replace('<form class="build" onsubmit="return false">','<form class="build" data-src="build" novalidate>'+hp)
q='<input type="tel" placeholder="Your phone number" aria-label="Your phone number">'
assert q in body
body=body.replace(q,'<input type="tel" name="phone" required autocomplete="tel" placeholder="Your phone number" aria-label="Your phone number">')
css+='''
.fmsg{margin-top:12px;font-size:15px;font-weight:500;line-height:1.4;display:none}
.fmsg.ok{display:block;color:var(--green)}.fmsg.err{display:block;color:#C4321A}
form.sent .btn{opacity:.55;pointer-events:none}
.elementor-location-popup,[data-elementor-type="popup"],.elementor-popup-modal{display:none!important}
'''
js+='''
document.querySelectorAll('form[data-src]').forEach(f=>{
  const msg=document.createElement('div');msg.className='fmsg';msg.setAttribute('role','status');
  (f.classList.contains('quick')?f.parentNode.insertBefore(msg,f.nextSibling):f.appendChild(msg));
  const btn=f.querySelector('button[type=submit],button.btn');
  f.addEventListener('submit',async e=>{
    e.preventDefault();
    if(f.classList.contains('sent'))return;
    const phone=(f.querySelector('[name=phone]').value||'').trim();
    if(phone.replace(/\\D/g,'').length<8){msg.className='fmsg err';msg.textContent='Please enter your phone number so we can call you back.';f.querySelector('[name=phone]').focus();return}
    const d={source:f.dataset.src,phone:phone,company:f.querySelector('[name=company]').value};
    if(f.dataset.src==='quick'){d.need=(f.querySelector('.seg .on')||{}).textContent||''}
    else{const o=[...f.querySelectorAll('.step-c output')].map(x=>parseInt(x.textContent)||0);d.toilets=o[0];d.fencing=o[1];d.duration=(f.querySelector('.choose.four .on')||{}).textContent||'';d.name=(f.querySelector('[name=name]').value||'').trim()}
    const t=btn.textContent;btn.disabled=true;btn.textContent='Sending…';
    try{
      const r=await fetch('/wp-json/sasite/v1/quote',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)});
      if(!r.ok)throw 0;
      f.classList.add('sent');btn.textContent='Sent';msg.className='fmsg ok';msg.textContent='Thanks! Your request is with us and we will be in touch soon.';
    }catch(x){btn.disabled=false;btn.textContent=t;msg.className='fmsg err';msg.textContent='Sorry, that did not send. Please call us on 0423 160 330.'}
  });
});
'''
out='<!-- wp:html -->\n<style>'+css+'</style>\n'+body.strip()+'\n<script>'+js+'</script>\n<!-- /wp:html -->'
open('wp/home-content.html','w',encoding='utf-8').write(out)
print(len(out))

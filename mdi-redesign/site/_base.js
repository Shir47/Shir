
(()=>{
 const $=q=>document.querySelector(q),$$=q=>[...document.querySelectorAll(q)],still=matchMedia('(prefers-reduced-motion:reduce)').matches;
 const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.1,rootMargin:'0px 0px -5% 0px'});$$('.rv').forEach(e=>io.observe(e));
 const co=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;co.unobserve(e.target);if(still)return;const el=e.target,n=+el.dataset.n,d=+el.dataset.d||0,s=el.dataset.s||'',t0=performance.now();(function f(t){const p=Math.min(1,(t-t0)/1300);el.textContent=(n*(1-Math.pow(1-p,3))).toFixed(d)+s;if(p<1)requestAnimationFrame(f)})(t0)}),{threshold:.6});$$('.stats b').forEach(e=>co.observe(e));
 // menu highlight follows the section in view
 const links=$$('#nav ul a'),secs=links.map(a=>$(a.getAttribute('href')));
 addEventListener('scroll',()=>{let k=0;secs.forEach((s,i)=>{if(s&&s.getBoundingClientRect().top<innerHeight*.4)k=i});links.forEach((a,i)=>a.classList.toggle('on',i===k))},{passive:true});
 // hero: the house builds itself once, then holds on the finished home
 const N=93,c=$('#seq'),x=c.getContext('2d'),frame=$('#frame'),imgs=[];let loaded=0,playing=false;
 const draw=i=>{const im=imgs[i];if(im&&im.complete&&im.naturalWidth)x.drawImage(im,0,0,c.width,c.height)};
 function play(){if(playing)return;playing=true;frame.classList.remove('done');let i=0,last=0;(function step(t){if(t-last>50){last=t;draw(i);i++}if(i<N)requestAnimationFrame(step);else{draw(N-1);playing=false;frame.classList.add('done')}})(0)}
 const last=new Image();last.onload=()=>{if(!playing&&loaded<N)x.drawImage(last,0,0,c.width,c.height)};last.src='seq/f093.jpg';
 for(let i=0;i<N;i++){const im=new Image();im.onload=im.onerror=()=>{loaded++;if(loaded===N){if(still){draw(N-1);frame.classList.add('done')}else setTimeout(play,300)}};im.src='seq/f'+String(i+1).padStart(3,'0')+'.jpg';imgs.push(im)}
 $('#replay').addEventListener('click',play);
 // forms open the visitor's email app addressed to MDI Homes
 function mail(subject,f){const lines=[];for(const [k,v] of new FormData(f))if(v)lines.push(k[0].toUpperCase()+k.slice(1)+': '+v);location.href='mailto:info@mdihomes.com.au?subject='+encodeURIComponent(subject)+'&body='+encodeURIComponent(lines.join('\n'))}
 $('#insp').addEventListener('submit',e=>{e.preventDefault();mail('Inspection request',e.target)});
 $('#quote').addEventListener('submit',e=>{e.preventDefault();mail('Free quote request',e.target);$('#note').textContent='Your email app should open with the message ready to send.'});
})();

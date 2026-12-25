/* Special days of the Shia calendar, for each of the Fourteen Masoomeen (AS).
   The website itself never changes colour. A special day adds only two things:
   a slim bar at the top of every page, and a greeting screen once per visit.
   Needs people.js (MZP) and app.js (MZA). Preview with ?mood=<hijri month>-<day>, e.g. ?mood=6-3, or ?mood=off. */
/* fireworks drawn on a canvas. box = the element to fill (the home page hero); without a box it fills the whole screen */
window.MZFW=function(c,box){
    var x=c.getContext('2d'),W,H,dpr=Math.min(window.devicePixelRatio||1,innerWidth<800?1.5:2),rockets=[],sparks=[],next=0,run=true,seen=true,max=box?3:5,gap=box?520:320;
    var COL=['#d9a72e','#e9c765','#c98a12','#0f7a46','#1fa865','#e0709a','#2a9fd6'];
    function size(){var de=box||document.documentElement;W=Math.min(de.clientWidth||innerWidth,2400);H=Math.min(de.clientHeight||innerHeight,box?1200:(screen.height||1400),1600);if(!W||!H){W=400;H=800}c.width=W*dpr;c.height=H*dpr;c.style.width=W+'px';c.style.height=H+'px';x.setTransform(dpr,0,0,dpr,0,0)}
    size();addEventListener('resize',size);
    function launch(){rockets.push({x:W*(.12+Math.random()*.76),y:H+10,vy:-(H*.011+Math.random()*H*.004),ty:H*(.12+Math.random()*.38),c:COL[Math.random()*COL.length|0]})}
    function burst(r){var n=70+(Math.random()*40|0),sp=2.8+Math.random()*2.2,c2=Math.random()<.5?r.c:COL[Math.random()*COL.length|0];
      for(var i=0;i<n;i++){var a=i/n*Math.PI*2,v=sp*(.55+Math.random()*.6);sparks.push({x:r.x,y:r.y,vx:Math.cos(a)*v,vy:Math.sin(a)*v,l:1,d:.006+Math.random()*.007,c:i%3?r.c:c2})}}
    function tick(t){
      if(!run)return;try{
      x.clearRect(0,0,W,H);
      if(t>next&&rockets.length<max){launch();next=t+gap+Math.random()*520}
      for(var i=rockets.length-1;i>=0;i--){var r=rockets[i];r.y+=r.vy;r.vy*=.985;
        x.globalAlpha=.95;x.strokeStyle=r.c;x.lineWidth=2.6;x.lineCap='round';x.beginPath();x.moveTo(r.x,r.y-r.vy*3);x.lineTo(r.x,r.y);x.stroke();
        if(r.y<=r.ty||r.vy>-1.2){burst(r);rockets.splice(i,1)}}
      for(var j=sparks.length-1;j>=0;j--){var s=sparks[j];var ox=s.x,oy=s.y;s.vx*=.985;s.vy=s.vy*.985+.035;s.x+=s.vx;s.y+=s.vy;s.l-=s.d;
        if(s.l<=0){sparks.splice(j,1);continue}
        x.globalAlpha=Math.max(0,s.l);x.strokeStyle=s.c;x.lineWidth=2.4;x.lineCap='round';x.beginPath();x.moveTo(ox-s.vx*2.5,oy-s.vy*2.5);x.lineTo(s.x,s.y);x.stroke()}
      x.globalAlpha=1;}catch(err){run=false;c.remove();return}requestAnimationFrame(tick)}
    function go(){var r=!document.hidden&&seen;if(r&&!run){run=true;requestAnimationFrame(tick)}else run=r}
    document.addEventListener('visibilitychange',go);
    if(box&&window.IntersectionObserver)new IntersectionObserver(function(en){seen=en[0].isIntersecting;go()}).observe(box);
    requestAnimationFrame(tick);
};
(function(){
  var A=window.MZA,D=window.MZP;if(!A||!D)return;
  var fa=A.fa,fd=A.fd,now=A.now,EV=D.EV,P=D.P;
  function byKey(key){for(var i=0;i<EV.length;i++)if(EV[i][0]+'-'+EV[i][1]===key)return EV[i];return null}
  function find(){
    var ks=[0,1,-1,2,-2,3,4,5,6,7,8,9];
    for(var i=0;i<ks.length;i++){var k=ks[i],g=A.addDays(now.y,now.m,now.d,k),h=MZ.hijri(g.y,g.m,g.d),e=byKey(h.m+'-'+h.d);
      if(e&&e[4]&&k<=e[6]&&-k<=e[7])return {e:e,k:k}}
    return null}
  var q=(location.search.match(/[?&]mood=([a-z0-9-]+)/)||[])[1],cur;
  if(q==='off')return;
  var alias={mourn:'6-3',fatimah:'6-20',joy:'6-20',ali:'7-13',ashura:'1-10'};
  if(q){var e0=byKey(alias[q]||q);if(e0&&e0[4])cur={e:e0,k:0}}
  if(!cur)cur=find();
  if(!cur)return;
  var e=cur.e,k=cur.k,joy=e[4]==='j',name=fa?e[3]:e[2],p=e[5]>=0?P[e[5]]:null;
  var big=p?p[4]:'عِيدٌ مُبَارَك',salam=p?p[5]:'اللَّهُمَّ صَلِّ عَلَى مُحَمَّدٍ وَآلِ مُحَمَّد';
  var eid=e[5]<0||(e[0]===12&&e[1]===18);
  var when=k>1?(fa?fd(k)+' روز دیگر':'in '+k+' days'):k===1?(fa?'فردا':'tomorrow'):k===0?(fa?'امروز':'today'):(fa?'این هفته':'this week');
  var title=joy?(fa?(eid?'عید مبارک':'میلاد مبارک'):(eid?'Eid Mubarak':'Wiladat Mubarak')):(fa?'تسلیت':'With sorrow we remember');
  var line=joy?(fa?'این روز خجسته بر شما و خانواده‌تان مبارک باد.':'Blessings to you and your family on this joyful occasion.')
              :(fa?'این مصیبت را به شما تسلیت می‌گوییم.':'Our condolences to you and your family.');
  var base=(document.querySelector('nav .l img')||{}).src||'';base=base.replace(/logo-160\.webp.*$/,'');
  var cls=joy?'joy':'mourn';

  /* 1. a slim bar at the top of every page */
  var bar=document.createElement('a');bar.className='moodbar '+cls;bar.href='/'+(fa?'fa':'en')+'/masoomeen/';
  var nightTxt='';
  if(!joy&&e[0]===1&&e[1]===10&&k>0){var n=10-k;nightTxt=fa?('شب '+fd(n)+' محرم. '):('Night '+n+' of Muharram. ')}
  var flag=joy?'<i></i>':'<svg viewBox="0 0 15 18" fill="currentColor" aria-hidden="true"><rect x="1" width="1.6" height="18" rx=".8"/><path d="M3 1.5c3 1.6 5.5-1 9.5.6v7c-4-1.6-6.5 1-9.500-.6z"/></svg>';
  bar.innerHTML=flag+'<span>'+nightTxt+'<b>'+name+'</b>, '+when+'. '+(joy?title+'.':line)+'</span>'+flag;
  document.body.insertBefore(bar,document.body.firstChild);
  var setMb=function(){document.documentElement.style.setProperty('--mb',bar.offsetHeight+'px')};setMb();addEventListener('resize',setMb);

  /* 2a. celebration days: fireworks in the background of every page, no greeting screen */
  if(joy){
    if(matchMedia('(prefers-reduced-motion:reduce)').matches||location.search.indexOf('static')>-1)return;
    var c=document.createElement('canvas');c.className='fireworks';c.setAttribute('aria-hidden','true');
    document.body.insertBefore(c,document.body.firstChild);
    window.MZFWon=1;MZFW(c,null);
    return;
  }

  /* 2b. mourning days: the whole site wears the Maktab's red logo and its colours, with a candle and a condolence card on the home page */
  var H=document.documentElement;H.classList.add('mourn');
  var tc=document.querySelector('meta[name=theme-color]');if(tc)tc.content='#90021a';
  [].forEach.call(document.querySelectorAll('img[src*="logo-160.webp"]'),function(i){i.src=i.src.replace('logo-160.webp','logo-red-160.webp')});
  var cd=document.createElement('div');cd.className='mcandle';cd.setAttribute('aria-hidden','true');
  cd.innerHTML='<svg viewBox="0 0 74 128"><defs><linearGradient id="mcw" x1="0" x2="1"><stop offset="0" stop-color="#4a0410"/><stop offset=".5" stop-color="#8a0a1e"/><stop offset="1" stop-color="#3a020b"/></linearGradient><radialGradient id="mcf" cx=".5" cy=".7" r=".6"><stop offset="0" stop-color="#fff6d8"/><stop offset=".5" stop-color="#ffc35a"/><stop offset="1" stop-color="#f08a1c"/></radialGradient></defs><path class="fl" d="M37 6c7 10 9 15 9 20a9 9 0 0 1-18 0c0-5 2-10 9-20z" fill="url(#mcf)"/><rect x="36" y="34" width="2" height="9" fill="#222"/><rect x="24" y="42" width="26" height="70" rx="5" fill="url(#mcw)"/><ellipse cx="37" cy="43" rx="13" ry="3.5" fill="#a8243a"/><rect x="14" y="110" width="46" height="9" rx="4.5" fill="#cfab6d"/></svg>';
  document.body.appendChild(cd);
  var hc=document.querySelector('.hero.full .hero-g > div');
  if(hc&&hc.querySelector('h1')){
    var HM=fa?['محرم','صفر','ربیع‌الاول','ربیع‌الثانی','جمادی‌الاول','جمادی‌الثانی','رجب','شعبان','رمضان','شوال','ذی‌القعده','ذی‌الحجه']:['Muharram','Safar','Rabi al-Awwal','Rabi al-Thani','Jumada al-Awwal','Jumada al-Thani','Rajab','Sha‘ban','Ramadan','Shawwal','Dhu al-Qa‘dah','Dhu al-Hijjah'];
    var pl=hc.querySelector('.pill'),h1=hc.querySelector('h1'),ld=hc.querySelector('.lead');
    if(pl){pl.className='mpill';pl.textContent=fd(e[1])+' '+HM[e[0]-1]+' · '+when}
    h1.className='mh1';h1.textContent=name;
    if(p){var ar=document.createElement('div');ar.className='mar';ar.lang='ar';ar.textContent=salam;h1.parentNode.insertBefore(ar,h1)}
    var ru=document.createElement('i');ru.className='mrule';h1.parentNode.insertBefore(ru,h1.nextSibling);
    if(ld)ld.textContent=fa?'این مصیبت را به شما و خانواده محترم‌تان تسلیت می‌گوییم.':'Our condolences to you and your family on this day of mourning.';
  }

  /* 2c. mourning days: a greeting screen when you arrive, once per visit */
  var seen=false,key=e[0]+'-'+e[1];
  try{seen=sessionStorage.getItem('mz-mood')===key}catch(x){}
  if(location.search.indexOf('static')>-1)seen=true;else if(q)seen=false;
  if(seen)return;
  try{sessionStorage.setItem('mz-mood',key)}catch(x){}
  var o=document.createElement('div');o.className='moodintro '+cls;o.setAttribute('role','dialog');o.setAttribute('aria-label',name);
  o.innerHTML='<div class="mi-bg" style="background-image:url('+base+'shrine-1200.webp)"></div><div class="mi-sh"></div>'
    +'<div class="mi-in"><img src="'+base+(joy?'logo-160.webp':'logo-red-160.webp')+'" alt=""><div class="mi-k">'+title+'</div><div class="mi-big" lang="ar">'+big+'</div><i class="mi-rule"></i>'
    +'<div class="mi-n">'+name+'</div>'+(p?'<div class="mi-s">'+(fa?p[3]:p[2])+'</div>':'')
    +'<div class="mi-ar" lang="ar">'+salam+'</div><p>'+line+'</p><button>'+(fa?'ورود به وب‌سایت':'Enter the website')+'</button><div class="mi-w">'+when+'</div></div>';
  document.body.appendChild(o);
  var html=document.documentElement;html.classList.add('menu-open');
  var done=false,close=function(){if(done)return;done=true;o.classList.add('out');html.classList.remove('menu-open');setTimeout(function(){o.remove()},800)};
  o.onclick=close;setTimeout(close,6500);
  document.addEventListener('keydown',function(ev){if(ev.key==='Escape')close()});
  requestAnimationFrame(function(){o.classList.add('on')});
})();

/* home page on celebration days: the big picture at the top hides the page fireworks, so it gets its own, behind the words */
(function(){
  var bg=document.querySelector('.hero-bg'),h=bg&&bg.parentNode;   /* the top picture of any page */
  if(!h||!window.MZFWon||!window.MZFW)return;   /* only on the celebration days when the other pages have fireworks too */
  if(matchMedia('(prefers-reduced-motion:reduce)').matches||/[?&](static|mood=off)/.test(location.search))return;
  var c=document.createElement('canvas');c.className='hero-fw';c.setAttribute('aria-hidden','true');
  if(getComputedStyle(h).position==='static')h.style.position='relative';
  if(bg.nextSibling)h.insertBefore(c,bg.nextSibling);else h.appendChild(c);
  MZFW(c,h);
})();

/* Maktab Alzahra SA: live prayer times, Hijri dates, countdowns, calendar. Needs calc.js (MZ). */
(function(){
  var fa=document.documentElement.lang==='fa';
  var $=function(s,c){return (c||document).querySelector(s)},$$=function(s,c){return [].slice.call((c||document).querySelectorAll(s))};
  var fd=function(v){v=String(v);return fa?v.replace(/[0-9]/g,function(d){return '۰۱۲۳۴۵۶۷۸۹'[d]}):v};
  var ad=function(v){return String(v).replace(/[0-9]/g,function(d){return '٠١٢٣٤٥٦٧٨٩'[d]})};
  var WD=fa?['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه','شنبه']:['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  var WDS=fa?['دو','سه','چهار','پنج','جمعه','شنبه','یک']:['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
  var MO=fa?['جنوری','فبروری','مارچ','اپریل','می','جون','جولای','اگست','سپتمبر','اکتوبر','نومبر','دسمبر']:['January','February','March','April','May','June','July','August','September','October','November','December'];
  var HM=fa?['محرم','صفر','ربیع‌الاول','ربیع‌الثانی','جمادی‌الاول','جمادی‌الثانی','رجب','شعبان','رمضان','شوال','ذی‌القعده','ذی‌الحجه']:['Muharram','Safar','Rabi I','Rabi II','Jumada I','Jumada II','Rajab','Sha‘ban','Ramadan','Shawwal','Dhu al-Qa‘dah','Dhu al-Hijjah'];
  var HMA=['محرم','صفر','ربيع الأول','ربيع الثاني','جمادى الأولى','جمادى الثانية','رجب','شعبان','رمضان','شوال','ذو القعدة','ذو الحجة'];
  var PN=fa?{imsak:'امساک',fajr:'صبح',sunrise:'طلوع',dhuhr:'ظهر',asr:'عصر',sunset:'غروب',maghrib:'مغرب',isha:'عشا'}:{imsak:'Imsak',fajr:'Fajr',sunrise:'Sunrise',dhuhr:'Dhuhr',asr:'Asr',sunset:'Sunset',maghrib:'Maghrib',isha:'Isha'};
  var TX=fa?{next:'بعدی',nextPrayer:'نماز بعدی',tomorrow:'فردا',days:'روز مانده',today:'امروز',date:'تاریخ',copied:'کپی شد',ah:'هجری قمری',none:'در این ماه مناسبتی در این فهرست نیست.',prev:'ماه قبل',nextM:'ماه بعد'}
              :{next:'next',nextPrayer:'Next prayer',tomorrow:'tomorrow',days:'days to go',today:'Today',date:'Date',copied:'Copied',ah:'AH',none:'No observances from this selection fall in this month.',prev:'Previous',nextM:'Next'};
  /* Observances come from people.js */
  var EV=window.MZP.EV,PPL=window.MZP.P;
  var evOn=function(h){for(var i=0;i<EV.length;i++)if(EV[i][0]===h.m&&EV[i][1]===h.d)return fa?EV[i][3]:EV[i][2];return null};
  var addDays=function(y,m,d,n){var t=new Date(Date.UTC(y,m-1,d+n,12));return {y:t.getUTCFullYear(),m:t.getUTCMonth()+1,d:t.getUTCDate(),wd:t.getUTCDay()}};
  var hText=function(h){return fd(h.d)+' '+HM[h.m-1]+' '+fd(h.y)};

  var now=MZ.now(),T=MZ.times(now.y,now.m,now.d),nowMin=now.h*60+now.mi,H=MZ.hijri(now.y,now.m,now.d);
  var order=['fajr','dhuhr','maghrib'],nextKey=null;
  var tf=function(t){if(fa)return fd(t);var h=+t.slice(0,2),m=t.slice(3);return ((h+11)%12+1)+':'+m+(h<12?' am':' pm')};
  var tmr=addDays(now.y,now.m,now.d,1),T2=MZ.times(tmr.y,tmr.m,tmr.d);
  for(var i=0;i<order.length;i++)if(T[order[i]].min>nowMin){nextKey=order[i];break}
  var tomorrow=!nextKey,nextTime;
  if(tomorrow){var tm=addDays(now.y,now.m,now.d,1);nextKey='fajr';nextTime=MZ.times(tm.y,tm.m,tm.d).fajr.text}else nextTime=T[nextKey].text;

  $$('[data-pray]').forEach(function(e){var k=e.getAttribute('data-pray');e.textContent=tf(T[k].text);
    var box=e.closest('.pt,.p,tr');if(box){box.classList.toggle('next',k===nextKey);var lab=$('[data-label]',box);if(lab)lab.textContent=PN[k]}});
  $$('[data-pray-tom]').forEach(function(e){e.textContent=tf(T2[e.getAttribute('data-pray-tom')].text)});
  $$('[data-next-name]').forEach(function(e){e.textContent=TX.nextPrayer+(fa?'، ':', ')+PN[nextKey]+(tomorrow?(fa?'، ':', ')+TX.tomorrow:'')});
  $$('[data-next-time]').forEach(function(e){e.textContent=tf(nextTime)});
  (function(){var src=document.querySelector('.pray .pt.next .pi'),dst=document.querySelector('.hside .nx .pi');if(src&&dst){dst.innerHTML=src.innerHTML;dst.style.background=src.style.background}})();
  $$('[data-today]').forEach(function(e){e.textContent=WD[now.wd]+(fa?' ':' ')+fd(now.d)+' '+MO[now.m-1]});
  $$('[data-hijri]').forEach(function(e){e.textContent=hText(H)+' '+TX.ah});
  $$('[data-hijri-ar]').forEach(function(e){e.textContent=ad(H.d)+' '+HMA[H.m-1]+' '+ad(H.y)});

  /* upcoming observances with countdowns */
  var up=$('[data-upcoming]');
  if(up){var n=+up.getAttribute('data-upcoming')||2,html='',found=0;
    for(var k=1;k<400&&found<n;k++){var g=addDays(now.y,now.m,now.d,k),h=MZ.hijri(g.y,g.m,g.d),nm=evOn(h);
      if(nm){found++;html+='<div class="occ'+(found>1?' n':'')+'"><div class="d"><b>'+fd(g.d)+'</b><span>'+MO[g.m-1]+'</span></div><div><h4>'+nm+'</h4><p>'+hText(h)+'</p></div><div class="cd"><b>'+fd(k)+'</b><span>'+TX.days+'</span></div></div>'}}
    up.innerHTML=html}

  /* ayah of the day (rotates through the week) */
  var AY=[['رَّبِّ زِدْنِي عِلْمًا','“My Lord, increase me in knowledge.”','«پروردگارا، بر دانشم بیفزا.»','Surah Taha 20:114','سوره طه، آیه ۱۱۴'],
    ['إِنَّ مَعَ الْعُسْرِ يُسْرًا','“Indeed, with hardship comes ease.”','«بی‌گمان با سختی آسانی است.»','Surah al-Sharh 94:6','سوره شرح، آیه ۶'],
    ['فَاذْكُرُونِي أَذْكُرْكُمْ','“So remember Me; I will remember you.”','«پس مرا یاد کنید تا شما را یاد کنم.»','Surah al-Baqarah 2:152','سوره بقره، آیه ۱۵۲'],
    ['أَلَا بِذِكْرِ اللَّهِ تَطْمَئِنُّ الْقُلُوبُ','“Surely in the remembrance of Allah do hearts find rest.”','«آگاه باشید، دل‌ها تنها با یاد خدا آرام می‌گیرد.»','Surah al-Ra‘d 13:28','سوره رعد، آیه ۲۸'],
    ['إِنَّ اللَّهَ مَعَ الصَّابِرِينَ','“Indeed, Allah is with the patient.”','«بی‌گمان خدا با شکیبایان است.»','Surah al-Baqarah 2:153','سوره بقره، آیه ۱۵۳'],
    ['اقْرَأْ بِاسْمِ رَبِّكَ الَّذِي خَلَقَ','“Read in the name of your Lord who created.”','«بخوان به نام پروردگارت که آفرید.»','Surah al-‘Alaq 96:1','سوره علق، آیه ۱'],
    ['هَلْ جَزَاءُ الْإِحْسَانِ إِلَّا الْإِحْسَانُ','“Is the reward for good anything but good?”','«آیا پاداش نیکی جز نیکی است؟»','Surah al-Rahman 55:60','سوره الرحمن، آیه ۶۰']];
  var ay=$('[data-ayah]');
  if(ay){var a=AY[now.wd];$('.ar',ay).textContent=a[0];$('.en',ay).textContent=fa?a[2]:a[1];$('.fa',ay).textContent=fa?a[1]:a[2].replace(/[«».]/g,'');$('.src',ay).textContent=fa?a[4]:a[3]}

  /* monthly timetable */
  var tt=$('[data-timetable]');
  if(tt){var xc=function(c){return ''};var cols=['imsak','fajr','sunrise','dhuhr','sunset','maghrib'],dim=new Date(Date.UTC(now.y,now.m,0)).getUTCDate();
    var h='<table class="tt"><thead><tr><th>'+MO[now.m-1]+' '+fd(now.y)+'</th>'+cols.map(function(c){return '<th'+xc(c)+'>'+PN[c]+'</th>'}).join('')+'</tr></thead><tbody>';
    for(var d=1;d<=dim;d++){var t=MZ.times(now.y,now.m,d),w=new Date(Date.UTC(now.y,now.m-1,d,12)).getUTCDay();
      h+='<tr'+(d===now.d?' class="today"':'')+'><td>'+fd(d)+' <span class="wdn" style="font-weight:400;opacity:.7">'+WD[w]+'</span></td>'+cols.map(function(c){return '<td'+xc(c)+'>'+tf(t[c].text).replace(/ (am|pm)/,'')+'</td>'}).join('')+'</tr>'}
    tt.innerHTML=h+'</tbody></table>'}

  /* month calendar with Hijri dates and observances */
  var cal=$('[data-calendar]');
  if(cal){var cy=now.y,cm=now.m;
    var draw=function(){var dim=new Date(Date.UTC(cy,cm,0)).getUTCDate(),first=(new Date(Date.UTC(cy,cm-1,1,12)).getUTCDay()+6)%7,list='';
      var h='<div class="calhead"><h3>'+MO[cm-1]+' '+fd(cy)+'</h3><div class="ctl"><button data-c="-1">'+TX.prev+'</button><button data-c="0">'+TX.today+'</button><button data-c="1">'+TX.nextM+'</button></div></div><div class="cal">'+WDS.map(function(w){return '<div class="wd">'+w+'</div>'}).join('');
      for(var i=0;i<first;i++)h+='<div class="c off"></div>';
      for(var d=1;d<=dim;d++){var hj=MZ.hijri(cy,cm,d),ev=evOn(hj),td=(cy===now.y&&cm===now.m&&d===now.d);
        h+='<div class="c'+(td?' today':'')+(ev?' ev':'')+'"><b>'+fd(d)+'</b>'+fd(hj.d)+'<span class="hm"> '+HM[hj.m-1]+'</span>'+(ev?'<em>'+ev+'</em>':'')+'</div>';
        if(ev)list+='<div class="occ" style="grid-template-columns:86px 1fr"><div class="d"><b>'+fd(d)+'</b><span>'+MO[cm-1]+'</span></div><div><h4>'+ev+'</h4><p>'+hText(hj)+'</p></div></div>'}
      cal.innerHTML=h+'</div><div class="evlist">'+(list||'<p class="small" style="padding:10px 0 16px">'+TX.none+'</p>')+'</div>';
      $$('button',cal).forEach(function(b){b.onclick=function(){var v=+b.getAttribute('data-c');if(v===0){cy=now.y;cm=now.m}else{cm+=v;if(cm<1){cm=12;cy--}if(cm>12){cm=1;cy++}}draw()}})};
    draw()}

  /* copy buttons and the mobile menu */
  $$('[data-copy]').forEach(function(b){b.onclick=function(){var v=b.getAttribute('data-copy'),o=b.textContent;if(navigator.clipboard)navigator.clipboard.writeText(v);b.textContent=TX.copied;setTimeout(function(){b.textContent=o},1500)}});
  var mm=$('.mmenu');if(mm){$$('[data-menu]').forEach(function(b){b.onclick=function(){var o=mm.classList.toggle('open');document.documentElement.classList.toggle('menu-open',o);mm.setAttribute('aria-hidden',o?'false':'true')}});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'&&mm.classList.contains('open')){mm.classList.remove('open');document.documentElement.classList.remove('menu-open')}})}
  /* header shadow once the page scrolls, and a gentle reveal as sections enter */
  var nw=$('.navwrap'),onS=function(){if(nw)nw.classList.toggle('scrolled',window.scrollY>20)};onS();window.addEventListener('scroll',onS,{passive:true});
  if('IntersectionObserver' in window&&!matchMedia('(prefers-reduced-motion:reduce)').matches&&location.search.indexOf('static')<0){
    var els=$$('main section > .wrap > *, main > .wrap > *, .sup-g > *, .moments > *, .grid2 > *, .grid3 > *, .facts > *');
    var io=new IntersectionObserver(function(en){en.forEach(function(x){if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}})},{rootMargin:'0px 0px -8% 0px'});
    els.forEach(function(e){if(e.getBoundingClientRect().top>window.innerHeight*0.9){e.classList.add('rv');io.observe(e)}});
    document.documentElement.classList.add('anim');
    /* safety net: never leave content hidden if the observer is slow or blocked */
    var reveal=function(){document.querySelectorAll('.rv:not(.in)').forEach(function(e){if(e.getBoundingClientRect().top<window.innerHeight)e.classList.add('in')})};
    addEventListener('scroll',reveal,{passive:true});setTimeout(reveal,1200);setTimeout(function(){document.querySelectorAll('.rv').forEach(function(e){e.classList.add('in')})},6000)}
  /* the Fourteen Masoomeen: each with their birth and martyrdom days, and the next date they fall on */
  var mz=$('[data-masoomeen]');
  if(mz){var nextOf=function(m,d){for(var k=0;k<380;k++){var g=addDays(now.y,now.m,now.d,k),h=MZ.hijri(g.y,g.m,g.d);if(h.m===m&&h.d===d)return {g:g,k:k}}return null};
    var out='';PPL.forEach(function(P,i){var rows='',rb='',rm='';
      EV.forEach(function(e){if(e[8]&&(e[5]===i||(i===7&&e[0]===3&&e[1]===17)||(i===3&&e[0]===2&&e[1]===28))){var n=nextOf(e[0],e[1]),b=e[8]==='b';
        var row='<div class="mzr '+(b?'b':'m')+'"><span>'+(b?(fa?'ولادت':'Birth'):(i===0?(fa?'رحلت':'Passing'):(fa?'شهادت':'Martyrdom')))+'</span><b>'+fd(e[1])+' '+HM[e[0]-1]+'</b><small>'+(n?fd(n.g.d)+' '+MO[n.g.m-1]+' '+fd(n.g.y):'')+'</small></div>';if(b)rb+=row;else rm+=row}});
      rows=rb+rm;
      if(i===13)rows+='<div class="mzr b"><span>'+(fa?'غیبت':'Occultation')+'</span><b>'+(fa?'امام زنده و غایب':'The living Imam')+'</b><small></small></div>';
      out+='<div class="card mzc"><div class="mzn">'+fd(i+1)+'</div><div class="mza">'+P[4].replace('يَا ','')+'</div><h3>'+(fa?P[1]:P[0])+'</h3><p>'+(fa?P[3]:P[2])+'</p>'+rows+'</div>'});
    mz.innerHTML=out}
  window.MZA={EV:EV,now:now,addDays:addDays,fa:fa,fd:fd};
})();

// the Log in menu closes when you click elsewhere or press Escape
(function(){var a=document.querySelector('details.acct');if(!a)return;document.addEventListener('click',function(e){if(a.open&&!a.contains(e.target))a.open=false});document.addEventListener('keydown',function(e){if(e.key==='Escape')a.open=false})})();

// contact form: sends without leaving the page and keeps the text if something goes wrong
(function(){var f=document.querySelector('[data-cform]');if(!f||!window.fetch||!window.FormData)return;var m=f.querySelector('.cf-msg'),b=f.querySelector('button');
  f.addEventListener('submit',function(e){e.preventDefault();var d=new FormData(f);d.append('ajax','1');b.disabled=true;m.className='cf-msg';m.textContent=f.getAttribute('data-wait');
    fetch(f.action,{method:'POST',body:d,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){m.textContent=j.msg;m.className='cf-msg '+(j.ok?'ok':'bad');if(j.ok){f.reset();var dn=f.parentNode.querySelector('[data-done]');if(dn){if(j.ref&&/^M-\d+$/.test(j.ref)){var mr=dn.querySelector('[data-mref]');if(mr){mr.querySelector('b').textContent=j.ref;mr.hidden=false}var bl=dn.querySelector('a[data-bill]');if(bl&&j.bill&&/^https?:\/\/[^\/]+\/portal\/bill\.php\?k=[a-f0-9]{24}(&lang=(en|fa))?$/.test(j.bill))bl.href=j.bill}f.hidden=true;dn.hidden=false;dn.focus({preventScroll:true});window.scrollTo(0,Math.max(0,dn.getBoundingClientRect().top+window.pageYOffset-170))}}})
    .catch(function(){m.textContent=f.getAttribute('data-fail');m.className='cf-msg bad'}).then(function(){b.disabled=false})})})();
// search bar: looks through a small list of the public pages, made when the site is built
(function(){var box=document.querySelector('.srch');if(!box)return;
  var fa=document.documentElement.lang==='fa',inp=box.querySelector('input'),res=box.querySelector('.sr-res'),sug=box.querySelector('.sr-sug');
  var idx=null,wait=false,sel=-1,from=null,G='[\\u200c\\u200d\\u0640\\u064b-\\u065f\\u0670\'’‘`\\-]*';
  var norm=function(s){return String(s).toLowerCase().normalize('NFKD').replace(/[̀-ًͯ-ٰٟـ‌‍'’‘`\-]/g,'').replace(/[يى]/g,'ی').replace(/ك/g,'ک').replace(/[ةۀ]/g,'ه').replace(/[أإٱ]/g,'ا')
    .replace(/[۰-۹]/g,function(d){return d.charCodeAt(0)-1776}).replace(/[٠-٩]/g,function(d){return d.charCodeAt(0)-1632}).replace(/\s+/g,' ').trim()};
  var row=function(u,p,h,t){return {u:u,p:p,h:h,t:t,np:norm(p),nh:norm(h),nt:norm(t)}};
  var extra=function(){var M=window.MZP,o=[];if(!M)return o;
    var HM=fa?['محرم','صفر','ربیع‌الاول','ربیع‌الثانی','جمادی‌الاول','جمادی‌الثانی','رجب','شعبان','رمضان','شوال','ذی‌القعده','ذی‌الحجه']:['Muharram','Safar','Rabi al-Awwal','Rabi al-Thani','Jumada al-Awwal','Jumada al-Thani','Rajab','Sha‘ban','Ramadan','Shawwal','Dhu al-Qa‘dah','Dhu al-Hijjah'];
    var fd=function(v){v=String(v);return fa?v.replace(/[0-9]/g,function(d){return '۰۱۲۳۴۵۶۷۸۹'[d]}):v};
    M.P.forEach(function(p){o.push(row(box.getAttribute('data-mz'),box.getAttribute('data-mzn'),fa?p[1]:p[0],fa?p[3]:p[2]))});
    M.EV.forEach(function(e){o.push(row(box.getAttribute('data-cal'),box.getAttribute('data-caln'),fa?e[3]:e[2],fd(e[1])+' '+HM[e[0]-1]))});
    return o};
  var load=function(){if(idx||wait||!window.fetch)return;wait=true;
    fetch(box.getAttribute('data-src')).then(function(r){return r.json()}).then(function(j){idx=j.map(function(r){return row(r[0],r[1],r[2],r[3])}).concat(extra());wait=false;run()})
    .catch(function(){wait=false;if(inp.value.trim())note(box.getAttribute('data-fail'))})};
  var note=function(t){res.textContent='';var d=document.createElement('div');d.className='sr-no';d.textContent=t;res.appendChild(d);sug.hidden=false};
  var rx=function(w){var o='';for(var i=0;i<w.length;i++){var c=w[i];o+=(c==='ی'?'[یيى]':c==='ک'?'[کك]':c==='ه'?'[هةۀ]':c==='ا'?'[اآأإٱ]':/[0-9]/.test(c)?'['+c+'۰۱۲۳۴۵۶۷۸۹'[c]+'٠١٢٣٤٥٦٧٨٩'[c]+']':c.replace(/[.*+?^${}()|[\]\\\/]/g,'\\$&'))+G}return o};
  var paint=function(el,text,re){var m,last=0,n=0;re.lastIndex=0;
    while((m=re.exec(text))&&n<12){if(!m[0]){re.lastIndex++;continue}el.appendChild(document.createTextNode(text.slice(last,m.index)));var k=document.createElement('mark');k.textContent=m[0];el.appendChild(k);last=m.index+m[0].length;n++}
    el.appendChild(document.createTextNode(text.slice(last)))};
  var pick=function(i){var a=res.querySelectorAll('.sr-i');if(!a.length)return;sel=(i+a.length)%a.length;[].forEach.call(a,function(x,k){x.classList.toggle('on',k===sel)});a[sel].scrollIntoView({block:'nearest'})};
  var run=function(){var q=norm(inp.value),ws=q?q.split(' '):[];sel=-1;
    if(!ws.length){res.textContent='';sug.hidden=false;return}
    if(!idx){load();return}
    var out=[];idx.forEach(function(r,n){var sc=0;for(var i=0;i<ws.length;i++){var w=ws[i],a=r.nh.indexOf(w),b=r.np.indexOf(w),c=r.nt.indexOf(w);if(a<0&&b<0&&c<0)return;
        sc+=(a>=0?(a===0||r.nh[a-1]===' '?9:6):0)+(b>=0?(b===0||r.np[b-1]===' '?5:3):0)+(c>=0?(c===0||r.nt[c-1]===' '?2:1):0)}
      if(ws.length>1&&(r.nh.indexOf(q)>=0||r.nt.indexOf(q)>=0))sc+=6;out.push([sc,n,r])});
    out.sort(function(x,y){return y[0]-x[0]||x[1]-y[1]});
    if(!out.length){note(box.getAttribute('data-none')+' “'+inp.value.trim()+'”');return}
    var re;try{re=new RegExp(ws.map(rx).join('|'),'gi')}catch(e){re=/$^/g}
    res.textContent='';sug.hidden=true;
    out.slice(0,8).forEach(function(o){var r=o[2],a=document.createElement('a');a.className='sr-i';a.href=r.u;
      var b=document.createElement('b');paint(b,r.h||r.p,re);a.appendChild(b);
      if(r.t){var p=document.createElement('p'),t=r.t;re.lastIndex=0;var m=re.exec(t),st=m?Math.max(0,m.index-50):0;if(st>0){var sp=t.indexOf(' ',st);st=sp>=0&&sp<m.index?sp+1:st}
        var cut=t.slice(st,st+150);paint(p,(st>0?'… ':'')+cut+(st+150<t.length?' …':''),re);a.appendChild(p)}
      if(r.h&&r.h!==r.p){var s=document.createElement('small');s.textContent=r.p;a.appendChild(s)}
      res.appendChild(a)});
    res.scrollTop=0};
  var open=function(e){if(e&&e.preventDefault)e.preventDefault();from=document.activeElement;
    var mm=document.querySelector('.mmenu.open');if(mm){mm.classList.remove('open');mm.setAttribute('aria-hidden','true');document.documentElement.classList.remove('menu-open')}
    box.hidden=false;document.documentElement.classList.add('srch-open');inp.focus();inp.select();load();run()};
  var close=function(){if(box.hidden)return;box.hidden=true;document.documentElement.classList.remove('srch-open');if(from&&from.focus&&from.offsetParent)from.focus()};
  [].forEach.call(document.querySelectorAll('[data-search]'),function(b){b.addEventListener('click',open)});
  [].forEach.call(box.querySelectorAll('[data-search-x]'),function(b){b.addEventListener('click',close)});
  inp.addEventListener('input',run);
  document.addEventListener('keydown',function(e){var t=e.target,typing=t&&(/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)||t.isContentEditable);
    if(box.hidden){if((e.key==='/'&&!typing&&!e.ctrlKey&&!e.metaKey&&!e.altKey)||((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'))open(e);return}
    if(e.key==='Escape'){e.stopPropagation();close()}
    else if(e.key==='ArrowDown'){e.preventDefault();pick(sel+1)}
    else if(e.key==='ArrowUp'){e.preventDefault();pick(sel<0?-1:sel-1)}
    else if(e.key==='Enter'&&t===inp){var a=res.querySelectorAll('.sr-i');if(a.length){e.preventDefault();location.href=a[sel<0?0:sel].href}}
    else if(e.key==='Tab'){var f=box.querySelectorAll('input,button,a[href]'),v=[].filter.call(f,function(x){return x.offsetParent});if(!v.length)return;
      if(e.shiftKey&&document.activeElement===v[0]){e.preventDefault();v[v.length-1].focus()}else if(!e.shiftKey&&document.activeElement===v[v.length-1]){e.preventDefault();v[0].focus()}}},true);
})();
// donations: pick monthly or one-off and an amount; the bank lines and copy buttons follow
(function(){var g=document.querySelector('[data-give]');if(!g)return;
  var q=function(s){return g.querySelector(s)},qa=function(s){return [].slice.call(g.querySelectorAll(s))};
  var mode='m',amt=20,oth=q('[data-gother]'),sum=q('[data-gsum]'),iso=function(v){return '⁦'+v+'⁩'},money=function(n){return iso('$'+String(n).replace(/\B(?=(\d{3})+$)/g,','))};
  var draw=function(){var m=mode==='m';
    qa('[data-gmode]').forEach(function(b){var on=b.getAttribute('data-gmode')===mode;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)});
    qa('[data-gamt]').forEach(function(b){var on=!oth.value&&+b.getAttribute('data-gamt')===amt;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)});
    oth.parentNode.classList.toggle('on',!!oth.value);
    q('[data-gm]').hidden=!m;q('[data-go]').hidden=m;
    q('[data-gshow]').textContent=amt?'$'+amt:'$';q('[data-gcopy]').setAttribute('data-copy',amt||'');
    var ref=m?'Monthly donation':'Donation';q('[data-gref]').textContent=ref;q('[data-grefc]').setAttribute('data-copy',ref);
    sum.textContent=amt?sum.getAttribute(m?'data-m':'data-o').replace('{a}',money(amt)).replace('{y}',money(amt*12)):''};
  qa('[data-gmode]').forEach(function(b){b.addEventListener('click',function(){mode=b.getAttribute('data-gmode');draw()})});
  qa('[data-gamt]').forEach(function(b){b.addEventListener('click',function(){oth.value='';amt=+b.getAttribute('data-gamt');draw()})});
  oth.addEventListener('input',function(){var v=oth.value.replace(/[۰-۹]/g,function(d){return d.charCodeAt(0)-1776}).replace(/[٠-٩]/g,function(d){return d.charCodeAt(0)-1632}).replace(/\D/g,'').replace(/^0+/,'').slice(0,6);oth.value=v;amt=v?+v:20;draw()});
  draw()})();

/* "Live now": when an admin switches it on in the staff portal, every page shows a banner, and the home page a live card */
(function(){
  var fa=document.documentElement.lang==='fa',q=(location.search.match(/[?&]live=(ig|yt)/)||[])[1];
  function show(d){
    if(!d||!d.on||document.querySelector('.liveb'))return;
    var yt=d.plat==='yt',title=(fa?d.fa:d.en)||'',where=yt?'YouTube':'Instagram';
    var okUrl=/^https:\/\/((www|m)\.)?(instagram\.com|youtube\.com|youtu\.be)\//.test(d.url)?d.url:(yt?'https://www.youtube.com/@MaktabAlzahraSA/live':'https://www.instagram.com/maktab.alzahra.sa/live/');
    var el=function(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e};
    var bar=el('a','liveb');bar.href=okUrl;bar.target='_blank';bar.rel='noopener';
    var tag=el('span','lv-tag');tag.appendChild(el('i'));tag.appendChild(document.createTextNode(fa?'پخش زنده':'LIVE'));
    bar.appendChild(tag);bar.appendChild(el('b',null,title));
    bar.appendChild(el('em',null,(fa?'تماشا در ':'Watch on ')+where+' ›'));
    document.body.insertBefore(bar,document.body.firstChild);
    var mb=document.querySelector('.moodbar');
    var fit=function(){var h=bar.offsetHeight;if(mb)mb.style.top=h+'px';document.documentElement.style.setProperty('--mb',(h+(mb?mb.offsetHeight:0))+'px')};
    fit();addEventListener('resize',fit);setTimeout(fit,400);
    var hero=document.querySelector('header.hero.full');
    if(hero){
      var w=el('div','wrap lv-w'),c=el('div','lvc'+(yt&&/^[A-Za-z0-9_-]{11}$/.test(d.yt||'')?' has-v':''));
      if(c.className.indexOf('has-v')>-1){var v=el('div','lv-v'),f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+d.yt+'?autoplay=0&rel=0';f.title=title;f.allow='accelerometer; autoplay; encrypted-media; picture-in-picture; fullscreen';f.allowFullscreen=true;v.appendChild(f);c.appendChild(v)}
      var t=el('div','lv-t'),tg=tag.cloneNode(true);tg.lastChild.textContent=fa?'هم‌اکنون پخش زنده':'LIVE NOW';t.appendChild(tg);
      t.appendChild(el('h2',null,title));
      t.appendChild(el('p',null,fa?('مکتب الزهرا هم‌اکنون در '+(yt?'یوتیوب':'اینستاگرام')+' پخش زنده دارد. به ما بپیوندید.'):('Maktab Alzahra SA is live on '+where+' right now. Join us.')));
      var a=el('a','lv-b',(fa?'تماشای پخش زنده در ':'Watch live on ')+(fa?(yt?'یوتیوب':'اینستاگرام'):where));a.href=okUrl;a.target='_blank';a.rel='noopener';t.appendChild(a);
      c.appendChild(t);w.appendChild(c);hero.parentNode.insertBefore(w,hero.nextSibling);
    }
  }
  if(q){show({on:true,plat:q,en:'Muharram program, night 3',fa:'برنامه محرم، شب سوم',url:'',yt:q==='yt'?'M7lc1UVf-VE':''});return}
  if(!window.fetch||location.protocol==='file:')return;
  var ask=function(){fetch('/portal/onair.php',{credentials:'omit'}).then(function(r){return r.ok?r.json():null}).then(show).catch(function(){})};
  ask();setInterval(function(){if(!document.hidden)ask()},120000);
})();

// membership form: children rows only for a family, and a button to add more rows
(function(){var k=document.querySelector('[data-kids]');if(!k)return;var f=k.closest('form'),add=k.querySelector('[data-addkid]');
  var sync=function(){var r=f.querySelector('input[name=kind]:checked');k.hidden=!!r&&r.value!=='family'};
  [].forEach.call(f.querySelectorAll('input[name=kind]'),function(r){r.addEventListener('change',sync)});f.addEventListener('reset',function(){setTimeout(sync,0)});sync();
  add.hidden=false;add.addEventListener('click',function(){var rows=k.querySelectorAll('.mb-kid');if(rows.length>=8){add.hidden=true;return}
    var n=rows[0].cloneNode(true);[].forEach.call(n.querySelectorAll('input'),function(i){i.value=''});k.insertBefore(n,add);n.querySelector('input').focus();if(rows.length+1>=8)add.hidden=true})})();

// visitor counter: tells the site that a page was opened. No cookies, nothing about the person is kept.
(function(){try{if(navigator.webdriver||/[?&](static|live)\b/.test(location.search))return;var r='';try{r=document.referrer?new URL(document.referrer).hostname:''}catch(e){}
  if(r===location.hostname)r='';var d=new URLSearchParams();d.append('p',location.pathname);d.append('r',r);
  if(navigator.sendBeacon)navigator.sendBeacon('/portal/hit.php',d);else if(window.fetch)fetch('/portal/hit.php',{method:'POST',body:d,keepalive:true})}catch(e){}})();

// programs and events: the Maktab posts them in the staff portal, the website shows them here
(function(){var boxes=[].slice.call(document.querySelectorAll('[data-events]'));if(!boxes.length||!window.fetch)return;
  var fa=document.documentElement.dir==='rtl',lang=fa?'fa':'en';
  var fd=function(v){v=String(v);return fa?v.replace(/[0-9]/g,function(d){return '۰۱۲۳۴۵۶۷۸۹'[d]}):v};
  var WD=fa?['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه','شنبه']:['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  var MO=fa?['جنوری','فبروری','مارچ','اپریل','می','جون','جولای','اگست','سپتمبر','اکتوبر','نومبر','دسمبر']:['January','February','March','April','May','June','July','August','September','October','November','December'];
  var T=fa?{today:'امروز',tom:'فردا',days:'روز مانده',cal:'افزودن به تقویم من',am:'صبح',pm:'بعدازظهر',to:'تا'}:{today:'Today',tom:'Tomorrow',days:'days to go',cal:'Add to my calendar',am:'am',pm:'pm',to:'to'};
  var el=function(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e};
  var tm=function(t){var h=+t.slice(0,2),m=t.slice(3,5);return fd(((h+11)%12+1)+':'+m)+' '+(h<12?T.am:T.pm)};
  var utc=function(s){var p=s.split('-');return Date.UTC(+p[0],+p[1]-1,+p[2],12)};
  var row=function(e,today,past){var p=e.day.split('-'),w=new Date(utc(e.day)).getUTCDay(),k=Math.round((utc(e.day)-utc(today))/864e5);
    var r=el('div','occ ev'+(k>1?' n':'')),d=el('div','d');d.appendChild(el('b','',fd(+p[2])));d.appendChild(el('span','',MO[+p[1]-1]));r.appendChild(d);
    var m=el('div','ev-m');m.appendChild(el('h4','',fa?e.t_fa:e.t_en));
    var when=WD[w]+(e.start?(fa?'، ':', ')+tm(e.start)+(e.finish?' '+T.to+' '+tm(e.finish):''):'');
    if(past)when+=(fa?'، ':', ')+fd(p[0]);
    m.appendChild(el('p','ev-w',when));if(e.place){var pl=el('p','ev-p');var b=el('bdi','',e.place);pl.appendChild(b);m.appendChild(pl)}
    var body=fa?e.b_fa:e.b_en;if(body)m.appendChild(el('p','ev-b',body));
    if(!past){var a=el('a','textlink ev-c',T.cal);a.href='/portal/events.php?ics='+(+e.id)+'&lang='+lang;m.appendChild(a)}
    r.appendChild(m);
    if(!past){var c=el('div','cd');if(k<=1)c.appendChild(el('b','ev-t',k===0?T.today:T.tom));else{c.appendChild(el('b','',fd(k)));c.appendChild(el('span','',T.days))}r.appendChild(c)}
    return r};
  var demo=/[?&]evdemo\b/.test(location.search);
  fetch('/portal/events.php'+(demo?'?x='+Date.now():''),{credentials:'omit'}).then(function(r){return r.json()}).then(function(j){
    var nx=j.next||[],ps=j.past||[];
    boxes.forEach(function(b){var n=+b.getAttribute('data-events')||3,home=b.closest('[data-evhome]');
      if(!nx.length){if(!home&&b.getAttribute('data-empty')){b.textContent='';b.appendChild(el('p','ev-none',b.getAttribute('data-empty')))}return}
      b.textContent='';nx.slice(0,n).forEach(function(e){b.appendChild(row(e,j.today,false))});if(home)home.hidden=false});
    var pb=document.querySelector('[data-events-past]');
    if(pb&&ps.length){ps.forEach(function(e){pb.appendChild(row(e,j.today,true))});pb.closest('[data-evpast]').hidden=false}
  }).catch(function(){boxes.forEach(function(b){if(!b.closest('[data-evhome]')&&b.getAttribute('data-empty')&&!b.querySelector('.occ')){b.textContent='';b.appendChild(el('p','ev-none',b.getAttribute('data-empty')))}})});
})();
(function(){var g=document.querySelector('[data-pay]');if(!g)return;
  var bs=[].slice.call(g.querySelectorAll('[data-pamt]')),sh=g.querySelector('[data-pshow]'),cp=g.querySelector('[data-pcopy]');
  bs.forEach(function(b){b.addEventListener('click',function(){var a=b.getAttribute('data-pamt');
    bs.forEach(function(x){var on=x===b;x.classList.toggle('on',on);x.setAttribute('aria-pressed',on)});
    sh.textContent='$'+a;cp.setAttribute('data-copy',a)})});
})();
(function(){var m=/[?&]plan=(30|40|50)\b/.exec(location.search);if(!m)return;var a=m[1];
  [].forEach.call(document.querySelectorAll('a[data-paylink]'),function(l){l.href=l.getAttribute('href').split('?')[0]+'?plan='+a});
  var p=document.querySelector('[data-plan]');if(p){p.querySelector('b').textContent=p.getAttribute('data-t'+a);p.hidden=false}
  var b=document.querySelector('[data-pamt="'+a+'"]');if(b)b.click();
})();
(function(){var w=document.querySelector('[data-wlc]');if(!w)return;
  var force=/[?&]wlc=1\b/.test(location.search),seen=false;
  try{seen=!!document.referrer&&new URL(document.referrer).host===location.host}catch(e){}
  if(!force&&(seen||Date.now()>Date.UTC(2026,11,27)||/[?&]static\b/.test(location.search)))return;
  var last=document.activeElement,t;
  var close=function(){if(w.hidden)return;clearTimeout(t);w.classList.add('out');setTimeout(function(){w.hidden=true;document.documentElement.classList.remove('wlc-on');if(last&&last.focus)try{last.focus({preventScroll:true})}catch(e){}},350)};
  w.hidden=false;document.documentElement.classList.add('wlc-on');
  var b=w.querySelector('[data-wlc-x]');if(b)b.focus({preventScroll:true});
  w.addEventListener('click',function(e){if(e.target===w||e.target.closest('[data-wlc-x]'))close()});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});
  if(!force)t=setTimeout(close,7000);
})();

(function(){var b=document.querySelector('[data-appb]');if(!b)return;
  var have=false,phone=/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)||(navigator.maxTouchPoints>1&&innerWidth<900);
  try{have=!!(localStorage.getItem('mz_app')||localStorage.getItem('mz_appx'))}catch(e){}
  if((window.matchMedia&&matchMedia('(display-mode: standalone)').matches)||navigator.standalone)have=true;
  if(/[?&]appb=1\b/.test(location.search)){have=false;phone=true}
  if(have||!phone||/[?&]static\b/.test(location.search))return;
  b.hidden=false;
  b.querySelector('[data-appb-x]').addEventListener('click',function(){b.hidden=true;try{localStorage.setItem('mz_appx','1')}catch(e){}});
})();

(function(){var m=/[?&]plan=(30|40|50)\b/.exec(location.search),i=m&&document.querySelector('input[name="plan"][value="'+m[1]+'"]');if(i)i.checked=true;
  var pr=document.querySelector('[data-price]');if(pr){var up=function(){var a=document.querySelector('input[name="plan"]:checked'),f=document.querySelector('input[name="freq"]:checked');if(!a||!f)return;var w=+a.value,T={h:{30:740,40:990,50:1230},y:{30:1400,40:1870,50:2340}},v=T[f.value]?T[f.value][w]:w,full=w*(f.value==='y'?52:f.value==='h'?26:1),mn=function(n){return '$'+String(n).replace(/\B(?=(\d{3})+(?!\d))/g,',')};pr.querySelector('b').textContent=mn(v);pr.querySelector('span').textContent=pr.getAttribute('data-'+f.value);var ws=pr.querySelector('[data-was]');if(ws){ws.hidden=full<=v;ws.querySelector('s').textContent=mn(full);ws.querySelector('i').textContent=mn(full-v)}};
    [].forEach.call(document.querySelectorAll('input[name="plan"],input[name="freq"]'),function(x){x.addEventListener('change',up)});up();var fm=pr.closest('form');if(fm)fm.addEventListener('reset',function(){setTimeout(up,0)})}
  var r=/[?&]ref=(M-\d{4,7})\b/.exec(location.search),b=document.querySelector('[data-pref]');if(!r||!b)return;
  var t='Maktab ONE '+r[1];b.textContent=t;var c=document.querySelector('[data-prefc]');if(c)c.setAttribute('data-copy',t);
  var n=document.querySelector('[data-prefn]'),y=document.querySelector('[data-prefy]');if(n&&y){n.hidden=true;y.hidden=false}
})();

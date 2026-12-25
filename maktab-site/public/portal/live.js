// Maktab Alzahra portal: live notification bell, registration countdown, confirm questions, show-password buttons and keeping typed text. No tracking, no outside requests.
(function () {
  'use strict';
  // the portal can be put on the phone like an app (nothing private is stored on the device)
  // remember (on this phone only) that the app is installed, so the website stops offering it
  try { if ((window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone) localStorage.setItem('mz_app', '1'); } catch (x) {}
  window.addEventListener('appinstalled', function () { try { localStorage.setItem('mz_app', '1'); } catch (x) {} });
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === '127.0.0.1')) { try { navigator.serviceWorker.register('/portal/sw.js', { scope: '/portal/' }).catch(function () {}); } catch (x) {} }
  var inst = document.querySelector('.pp-inst');
  if (inst) {
    var alone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone, off = false;
    try { off = !!localStorage.getItem('mz_inst'); } catch (x) {}
    var itxt = inst.querySelector('small'), ib = inst.querySelector('.pp-instb'), iask = null;
    var ihide = function () { inst.hidden = true; try { localStorage.setItem('mz_inst', '1'); } catch (x) {} };
    inst.querySelector('.pp-instx').addEventListener('click', ihide);
    // the first time a phone opens the sign-in page (for example from the QR code), show the "Get the app" page once
    var gto = inst.getAttribute('data-get'), gseen = true;
    try { gseen = !!localStorage.getItem('mz_get'); if (gto && !gseen && !alone) localStorage.setItem('mz_get', '1'); } catch (x) { gseen = true; }
    if (gto && !gseen && !alone && /Android|iPhone|iPad|iPod/.test(navigator.userAgent) && !document.querySelector('.pp-flash')) { location.replace(gto); return; }
    if (!alone && !off) {
      window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); iask = e; itxt.textContent = itxt.getAttribute('data-and'); inst.hidden = false; });
      ib.addEventListener('click', function () { if (iask) { iask.prompt(); iask = null; ihide(); } });
      var ua = navigator.userAgent, ios = /iPhone|iPad|iPod/.test(ua);
      if (ios) { itxt.textContent = itxt.getAttribute(/CriOS|FxiOS|FBAN|FBAV|Instagram|WhatsApp/.test(ua) ? 'data-saf' : 'data-ios'); ib.hidden = true; inst.hidden = false; }
      else if (/Android/.test(ua)) setTimeout(function () { if (!iask && inst.hidden) { itxt.textContent = itxt.getAttribute('data-menu'); ib.hidden = true; inst.hidden = false; } }, 2500);  // Chrome did not offer its own install button: show the menu steps
    }
  }
  // the "Get the app" page: show the steps for this phone, and a real Install button where the phone allows one
  var get = document.querySelector('.pp-get');
  if (get) {
    try { localStorage.setItem('mz_get', '1'); } catch (x) {}
    var gua = navigator.userAgent, gios = /iPhone|iPad|iPod/.test(gua) || (/Macintosh/.test(gua) && navigator.maxTouchPoints > 1), gand = /Android/.test(gua), gask = null;
    var gq = function (s) { return get.querySelector(s); };
    var gdone = function () { gq('.pp-getdone').hidden = false; [].forEach.call(get.querySelectorAll('.pp-getc'), function (c) { c.hidden = true; }); };
    if ((window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone) location.replace(get.getAttribute('data-go'));  // already inside the app
    get.setAttribute('data-me', gios ? 'ios' : gand ? 'android' : 'pc');
    if (!gios && !gand) gq('.pp-getpc').hidden = false;
    if (gios && /CriOS|FxiOS|EdgiOS|FBAN|FBAV|Instagram|WhatsApp|Line\//.test(gua)) gq('.pp-getw').hidden = false;
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); gask = e; get.classList.add('can'); });
    window.addEventListener('appinstalled', gdone);
    gq('.pp-getb').addEventListener('click', function () {
      if (gask) { var a = gask; gask = null; a.prompt(); if (a.userChoice) a.userChoice.then(function (r) { if (r && r.outcome === 'accepted') gdone(); else get.classList.add('man'); }); }
      else { get.classList.add('man'); gq('.pp-getalt').scrollIntoView({ block: 'nearest' }); }
    });
  }
  // a thin moving line at the top while the next page loads
  var bar = document.createElement('i'); bar.className = 'pp-load'; document.body.appendChild(bar);
  var loading = function () { bar.classList.add('on'); };
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || e.defaultPrevented || a.target === '_blank' || a.hasAttribute('download') || e.metaKey || e.ctrlKey || e.shiftKey || a.getAttribute('href').charAt(0) === '#' || a.origin !== location.origin) return;
    if (a.pathname === location.pathname && a.search === location.search && a.hash) return;
    setTimeout(function () { if (!e.defaultPrevented) loading(); }, 0);
  });
  document.addEventListener('submit', function (e) { setTimeout(function () { if (!e.defaultPrevented) loading(); }, 0); });
  window.addEventListener('pageshow', function () { bar.classList.remove('on'); });
  Array.prototype.forEach.call(document.querySelectorAll('[data-print]'), function (b) { b.addEventListener('click', function () { window.print(); }); });
  // numbers on the progress page count up
  if (!window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches) Array.prototype.forEach.call(document.querySelectorAll('[data-count]'), function (el) {
    var txt = el.textContent, m = /^\d+$/.exec(txt); if (!m) return; var end = parseInt(txt, 10), t0 = null; if (end < 2) return;
    var step = function (ts) { if (!t0) t0 = ts; var k = Math.min(1, (ts - t0) / 700); el.textContent = Math.round(end * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); else el.textContent = txt; };
    requestAnimationFrame(step);
  });
  var c = document.querySelector('[data-until]');
  if (c) {
    var end = parseInt(c.getAttribute('data-until'), 10) * 1000;
    var tick = function () {
      var s = Math.max(0, Math.floor((end - Date.now()) / 1000));
      var v = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
      for (var k in v) { var e = c.querySelector('[data-u="' + k + '"]'); if (e) e.textContent = k === 'd' ? v[k] : ('0' + v[k]).slice(-2); }
    };
    tick(); setInterval(tick, 1000);
  }
  var qr = document.querySelector('[data-qr]');
  if (qr && window.qrcode) { try { var g = window.qrcode(0, 'M'); g.addData(qr.getAttribute('data-qr')); g.make(); qr.innerHTML = g.createSvgTag({ cellSize: 5, margin: 4, scalable: true }); } catch (e) {} }
  var body = document.body;
  // ask before anything that removes, declines or archives
  document.addEventListener('click', function (e) {
    var el = e.target && e.target.closest ? e.target.closest('button.bad, button[data-sure]') : null;
    if (!el) return;
    var msg = el.getAttribute('data-sure') || ((el.textContent || '').trim() + ': ' + (body.getAttribute('data-sure') || 'Are you sure?'));
    if (!window.confirm(msg)) e.preventDefault();
  });
  // attendance: one tap marks everyone present
  var allp = document.querySelector('[data-allp]');
  if (allp) allp.addEventListener('click', function () {
    var rs = allp.form ? allp.form.querySelectorAll('input[type=radio][value=P]') : [];
    for (var i = 0; i < rs.length; i++) rs[i].checked = true;
  });
  // the round chat button: on a wide screen it opens a small chat window, on a phone it opens the chat page
  var fab = document.querySelector('.pp-fab');
  if (fab) {
    var fpan = null, ftitle = fab.getAttribute('title');
    var fclose = function () { if (fpan) fpan.hidden = true; fab.classList.remove('open'); fab.setAttribute('title', ftitle); };
    fab.addEventListener('click', function (e) {
      if (window.innerWidth <= 820) return;
      e.preventDefault();
      if (fab.classList.contains('open')) { fclose(); return; }
      if (!fpan) {
        fpan = document.createElement('div'); fpan.className = 'pp-fabp';
        var fr = document.createElement('iframe'); fr.title = fab.getAttribute('aria-label'); fr.allow = 'microphone'; fr.src = fab.getAttribute('data-fab');
        fpan.appendChild(fr); document.body.appendChild(fpan);
      }
      fpan.hidden = false; fab.classList.add('open'); fab.setAttribute('title', fab.getAttribute('data-x'));
      var fb = fab.querySelector('b'); if (fb) fb.hidden = true;
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && fab.classList.contains('open')) fclose(); });
  }
  if (document.body.classList.contains('pp-emb') && window.parent !== window) document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    try { var pf = window.parent.document.querySelector('.pp-fab.open'); if (pf) { pf.click(); pf.focus(); } } catch (x) {}
  });
  // chat: new messages, reactions, "is typing" and "Seen" arrive by themselves; sending does not reload the page
  var box = document.querySelector('[data-chat]');
  if (box) {
    var curl = box.getAttribute('data-chat'), clast = parseInt(box.getAttribute('data-last') || '0', 10), busy = false, cst = document.querySelector('.pp-cst');
    var down = function () { box.scrollTop = box.scrollHeight; };
    var pull = function () {
      if (busy || document.hidden) return; busy = true;
      fetch(curl + '&after=' + clast, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
        busy = false; if (!j) return;
        if (cst && typeof j.st === 'string') cst.textContent = j.st;
        if (j.rx) Object.keys(j.rx).forEach(function (id) {
          var el = box.querySelector('.pp-rx[data-rx="' + id + '"]');
          if (el && el.getAttribute('data-h') !== j.rx[id] && !el.querySelector('details[open]')) { el.innerHTML = j.rx[id]; el.setAttribute('data-h', j.rx[id]); }
        });
        if (!j.h) return;
        var near = box.scrollHeight - box.scrollTop - box.clientHeight < 140, e = box.querySelector('.pp-cempty');
        if (e) e.parentNode.removeChild(e);
        box.insertAdjacentHTML('beforeend', j.h); clast = j.last; if (near) down();
      }).catch(function () { busy = false; });
    };
    var again = function () { busy = false; pull(); };
    down(); setInterval(pull, 4000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) pull(); });
    // a reaction is saved without leaving the page
    box.addEventListener('submit', function (e) {
      var f = e.target; if (!f.closest || !f.closest('.pp-rx') || !window.fetch) return;
      e.preventDefault(); var fd = new FormData(f); fd.append('ajax', '1');
      var d = f.closest('details'); if (d) d.open = false;
      fetch(f.getAttribute('action'), { method: 'POST', body: fd, credentials: 'same-origin' }).then(again).catch(again);
    });
    var cf = document.querySelector('.pp-csend'), ta = cf ? cf.querySelector('textarea') : null;
    if (cf && ta) {
      var sendb = cf.querySelector('button.btn'), rei = cf.querySelector('[name=re]'), rp = cf.querySelector('.pp-crp'), fi = cf.querySelector('input[type=file]'), fn = cf.querySelector('.pp-cfn'), mic = cf.querySelector('.pp-cmic');
      var grow = function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 140) + 'px'; };
      var lastT = 0;
      ta.addEventListener('input', function () {
        grow(); var now = Date.now();
        if (ta.value && now - lastT > 3000) { lastT = now; fetch(curl + '&typing=1', { credentials: 'same-origin', cache: 'no-store' }).catch(function () {}); }
      });
      ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.innerWidth > 700) { e.preventDefault(); if (cf.requestSubmit) cf.requestSubmit(); else cf.submit(); } });
      // reply to one message
      var unre = function () { if (rei) rei.value = '0'; if (rp) rp.hidden = true; };
      box.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a.pp-rep') : null; if (!a || !rei || !rp) return;
        e.preventDefault(); rei.value = a.getAttribute('data-re');
        var cb = a.closest('.pp-cm').querySelector('.pp-cb'), p = cb.querySelector('p'), sp = rp.querySelector('span');
        sp.textContent = (p ? p.textContent : '…').slice(0, 90); rp.hidden = false; ta.focus();
      });
      if (rp) rp.querySelector('.pp-crx').addEventListener('click', function (e) { e.preventDefault(); unre(); });
      // a chosen photo or sound file
      var chip = function (text, btns) {
        fn.textContent = ''; var s = document.createElement('span'); s.textContent = text; fn.appendChild(s);
        btns.forEach(function (b) { var x = document.createElement('button'); x.type = 'button'; x.className = 'pp-link sm' + (b[2] || ''); x.textContent = b[0]; x.addEventListener('click', b[1]); fn.appendChild(x); });
        fn.hidden = false;
      };
      var unfile = function () { if (fi) fi.value = ''; if (fn) { fn.hidden = true; fn.textContent = ''; } };
      if (fi && fn) fi.addEventListener('change', function () { if (fi.files && fi.files[0]) chip(fi.files[0].name, [['×', unfile]]); else unfile(); });
      var post = function (fd) {
        fd.append('ajax', '1'); sendb.disabled = true;
        fetch(cf.getAttribute('action'), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
          sendb.disabled = false;
          if (j && j.ok) { ta.value = ''; grow(); unre(); unfile(); again(); setTimeout(down, 500); ta.focus(); } else if (j && j.err) window.alert(j.err);
        }).catch(function () { sendb.disabled = false; });
      };
      cf.addEventListener('submit', function (e) {
        if (!window.fetch || !window.FormData) return;
        e.preventDefault(); if (!ta.value.trim() && !(fi && fi.files && fi.files[0])) return;
        post(new FormData(cf));
      });
      // record a voice message (staff only)
      if (mic && fn && navigator.mediaDevices && window.MediaRecorder) {
        mic.hidden = false;
        mic.addEventListener('click', function () {
          navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
            var rec = new MediaRecorder(stream), parts = [], keep = false, secs = 0;
            var end = function () { clearInterval(tick); stream.getTracks().forEach(function (t) { t.stop(); }); mic.disabled = false; unfile(); };
            var show = function () { fn.firstChild.textContent = cf.getAttribute('data-rec') + ' ' + Math.floor(secs / 60) + ':' + ('0' + secs % 60).slice(-2); };
            rec.ondataavailable = function (ev) { if (ev.data && ev.data.size) parts.push(ev.data); };
            rec.onstop = function () {
              end(); if (!keep || !parts.length) return;
              var fd = new FormData(cf); fd.delete('file'); fd.append('file', new Blob(parts, { type: rec.mimeType || 'audio/webm' }), 'voice'); post(fd);
            };
            unfile(); mic.disabled = true;
            chip('', [[cf.getAttribute('data-stop'), function () { keep = true; rec.stop(); }, ' pp-go'], [cf.getAttribute('data-cancel'), function () { rec.stop(); }]]);
            fn.classList.add('rec'); show();
            var tick = setInterval(function () { secs++; show(); if (secs >= 180) { keep = true; rec.stop(); } }, 1000);
            rec.addEventListener('stop', function () { fn.classList.remove('rec'); });
            rec.start();
          }).catch(function () { window.alert(cf.getAttribute('data-nomic')); });
        });
      }
    }
  }
  // move students: tick or untick everyone
  Array.prototype.forEach.call(document.querySelectorAll('[data-allc]'), function (bt) {
    bt.addEventListener('click', function () {
      var cs = bt.form ? bt.form.querySelectorAll('input[type=checkbox]') : [];
      for (var i = 0; i < cs.length; i++) cs[i].checked = bt.getAttribute('data-allc') !== '0';
    });
  });
  // a "Show" button on every password box
  var pws = document.querySelectorAll('input[type=password]');
  Array.prototype.forEach.call(pws, function (inp) {
    var wrap = document.createElement('span'), btn = document.createElement('button');
    wrap.className = 'pp-pw'; btn.type = 'button'; btn.className = 'pp-pwb';
    btn.textContent = body.getAttribute('data-show') || 'Show'; btn.setAttribute('aria-pressed', 'false');
    inp.parentNode.insertBefore(wrap, inp); wrap.appendChild(inp); wrap.appendChild(btn);
    btn.addEventListener('click', function () {
      var on = inp.type === 'password';
      inp.type = on ? 'text' : 'password'; btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      btn.textContent = on ? (body.getAttribute('data-hide') || 'Hide') : (body.getAttribute('data-show') || 'Show');
    });
    if (inp.form) inp.form.addEventListener('submit', function () { inp.type = 'password'; });
  });
  // if a form comes back with an error, put back what was typed (never passwords or files; kept only in this tab)
  (function () {
    var KEY = 'mz_typed', store;
    try { store = window.sessionStorage; store.getItem(KEY); } catch (e) { return; }
    var skip = function (f) { return !f.name || f.name === 'csrf' || /^(password|file|hidden|submit|button)$/.test(f.type) || f.autocomplete === 'one-time-code' || /pass|code|sum/i.test(f.name); };
    var sig = function (form) {
      var s = (form.getAttribute('action') || '') + '|', h = form.querySelectorAll('input[type=hidden]');
      for (var i = 0; i < h.length; i++) if (h[i].name !== 'csrf') s += h[i].name + '=' + h[i].value + '&';
      return s;
    };
    var saved = null;
    try { saved = JSON.parse(store.getItem(KEY) || 'null'); } catch (e) {}
    store.removeItem(KEY);
    if (saved && document.querySelector('.pp-flash.bad')) {
      var forms = document.querySelectorAll('form[method=post]');
      for (var i = 0; i < forms.length; i++) {
        if (sig(forms[i]) !== saved.sig) continue;
        var els = forms[i].elements;
        for (var j = 0; j < els.length; j++) {
          var f = els[j]; if (skip(f) || !(f.name in saved.v)) continue;
          var v = saved.v[f.name];
          if (f.type === 'radio' || f.type === 'checkbox') f.checked = Array.isArray(v) ? v.indexOf(f.value) > -1 : v === f.value;
          else if (f.value === '' || f.value === f.defaultValue) f.value = v;
        }
        break;
      }
    }
    document.addEventListener('submit', function (e) {
      var form = e.target; if (!form || (form.getAttribute('method') || '').toLowerCase() !== 'post') return;
      var v = {}, els = form.elements, any = false;
      for (var j = 0; j < els.length; j++) {
        var f = els[j]; if (skip(f)) continue;
        if (f.type === 'radio' || f.type === 'checkbox') { if (!f.checked) { if (!(f.name in v)) v[f.name] = []; continue; } if (Array.isArray(v[f.name])) v[f.name].push(f.value); else v[f.name] = [f.value]; }
        else { v[f.name] = f.value; }
        any = true;
      }
      try { if (any) store.setItem(KEY, JSON.stringify({ sig: sig(form), v: v })); } catch (e2) {}
    });
  })();
  var n = parseInt(body.getAttribute('data-n') || '-1', 10);
  if (isNaN(n) || n < 0) return;
  var title = document.title;
  function show(k) {
    var bell = document.querySelector('.pp-bell'); if (!bell) return;
    var b = bell.querySelector('b');
    if (k > 0) { if (!b) { b = document.createElement('b'); bell.appendChild(b); } b.textContent = k > 99 ? '99+' : String(k); bell.classList.add('on'); document.title = '(' + k + ') ' + title; }
    else { if (b) b.parentNode.removeChild(b); bell.classList.remove('on'); document.title = title; }
  }
  function toast(text, url) {
    var old = document.querySelector('.pp-toast'); if (old) old.parentNode.removeChild(old);
    var a = document.createElement('a'); a.className = 'pp-toast'; a.setAttribute('role', 'status'); a.href = url || './?p=inbox';
    var i = document.createElement('i'), s = document.createElement('span'), h = document.createElement('small'), t = document.createElement('b');
    h.textContent = body.getAttribute('data-new') || 'New notification'; t.textContent = text || '';
    s.appendChild(h); s.appendChild(t); a.appendChild(i); a.appendChild(s); body.appendChild(a);
    setTimeout(function () { if (a.parentNode) a.parentNode.removeChild(a); }, 15000);
  }
  function poll() {
    if (document.hidden) return;
    fetch('./?p=ping', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.out) { location.reload(); return; }
      if (typeof j.c === 'number') { var fb = document.querySelector('.pp-fab b'); if (fb && !document.querySelector('.pp-fab.open')) { fb.textContent = j.c > 99 ? '99+' : j.c; fb.hidden = !j.c; } }
      if (j.n > n && !document.body.classList.contains('pp-emb')) toast(j.t, j.u);
      if (j.n !== n) { n = j.n; show(n); }
    }).catch(function () {});
  }
  // the X in the phone menu closes it
  document.addEventListener('click', function (e) { var x = e.target.closest && e.target.closest('[data-shut]'); if (x) { var d = x.closest('details'); if (d) d.open = false; } });
  if (n > 0) document.title = '(' + n + ') ' + title;
  setInterval(poll, 12000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
})();

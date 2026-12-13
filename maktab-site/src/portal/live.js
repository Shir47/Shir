// Maktab Alzahra portal: live notification bell, registration countdown, confirm questions, show-password buttons and keeping typed text. No tracking, no outside requests.
(function () {
  'use strict';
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
        var fr = document.createElement('iframe'); fr.title = fab.getAttribute('aria-label'); fr.src = fab.getAttribute('data-fab');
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
  // chat: new messages arrive by themselves; sending does not reload the page
  var box = document.querySelector('[data-chat]');
  if (box) {
    var curl = box.getAttribute('data-chat'), clast = parseInt(box.getAttribute('data-last') || '0', 10), busy = false;
    var down = function () { box.scrollTop = box.scrollHeight; };
    var pull = function () {
      if (busy || document.hidden) return; busy = true;
      fetch(curl + '&after=' + clast, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
        busy = false; if (!j || !j.h) return;
        var near = box.scrollHeight - box.scrollTop - box.clientHeight < 140, e = box.querySelector('.pp-cempty');
        if (e) e.parentNode.removeChild(e);
        box.insertAdjacentHTML('beforeend', j.h); clast = j.last; if (near) down();
      }).catch(function () { busy = false; });
    };
    down(); setInterval(pull, 7000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) pull(); });
    var cf = document.querySelector('.pp-csend'), ta = cf ? cf.querySelector('textarea') : null;
    if (cf && ta) {
      var grow = function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 140) + 'px'; };
      ta.addEventListener('input', grow);
      ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.innerWidth > 700) { e.preventDefault(); if (cf.requestSubmit) cf.requestSubmit(); else cf.submit(); } });
      cf.addEventListener('submit', function (e) {
        if (!window.fetch || !window.FormData) return;
        e.preventDefault(); if (!ta.value.trim()) return;
        var fd = new FormData(cf); fd.append('ajax', '1'); var bt = cf.querySelector('button'); bt.disabled = true;
        fetch(cf.getAttribute('action'), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
          bt.disabled = false;
          if (j && j.ok) { ta.value = ''; grow(); busy = false; pull(); setTimeout(down, 400); ta.focus(); } else if (j && j.err) window.alert(j.err);
        }).catch(function () { bt.disabled = false; cf.submit(); });
      });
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
  if (n > 0) document.title = '(' + n + ') ' + title;
  setInterval(poll, 12000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
})();

// Maktab Alzahra portal: live notification bell and registration countdown. No tracking, no outside requests.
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
  var body = document.body, n = parseInt(body.getAttribute('data-n') || '-1', 10);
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
      if (j.n > n) toast(j.t, j.u);
      if (j.n !== n) { n = j.n; show(n); }
    }).catch(function () {});
  }
  if (n > 0) document.title = '(' + n + ') ' + title;
  setInterval(poll, 12000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
})();

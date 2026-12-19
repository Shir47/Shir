// Member's invoice page: copy buttons and print. No tracking, no outside requests.
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-copy],[data-print]') : null; if (!b) return;
    if (b.hasAttribute('data-print')) { window.print(); return; }
    var v = b.getAttribute('data-copy'), old = b.textContent, ok = function () { b.textContent = b.getAttribute('data-done'); b.classList.add('ok'); setTimeout(function () { b.textContent = old; b.classList.remove('ok'); }, 1600); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(v).then(ok, function () {});
    else { var t = document.createElement('textarea'); t.value = v; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); ok(); } catch (x) {} document.body.removeChild(t); }
  });
})();

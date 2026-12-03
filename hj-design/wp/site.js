(function () {
  // before/after sliders: drag or use arrow keys
  document.querySelectorAll('.ba').forEach(function (el) {
    var set = function (pct) {
      el.style.setProperty('--p', Math.max(4, Math.min(96, pct)) + '%');
    };
    var fromEvent = function (e) {
      var r = el.getBoundingClientRect();
      set((e.clientX - r.left) / r.width * 100);
    };
    el.addEventListener('pointerdown', function (e) {
      fromEvent(e);
      el.setPointerCapture(e.pointerId);
      el.onpointermove = fromEvent;
    });
    el.addEventListener('pointerup', function () { el.onpointermove = null; });
    el.addEventListener('keydown', function (e) {
      var cur = parseFloat(getComputedStyle(el).getPropertyValue('--p')) || 50;
      if (e.key === 'ArrowLeft') { set(cur - 4); e.preventDefault(); }
      if (e.key === 'ArrowRight') { set(cur + 4); e.preventDefault(); }
    });
  });

  // mobile menu
  var nav = document.querySelector('.nav');
  var btn = document.querySelector('.menu-btn');
  if (nav && btn) {
    btn.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // project filters
  var filters = document.querySelectorAll('.filters button');
  filters.forEach(function (b) {
    b.addEventListener('click', function () {
      filters.forEach(function (x) { x.classList.toggle('on', x === b); });
      var f = b.getAttribute('data-filter');
      document.querySelectorAll('.pgrid article').forEach(function (a) {
        a.hidden = !(f === 'all' || (a.getAttribute('data-cat') || '').indexOf(f) !== -1);
      });
    });
  });
})();

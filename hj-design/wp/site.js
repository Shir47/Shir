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

  // pick-your-colour room: tap a swatch, the wall is rolled in that colour
  var room = document.querySelector('.paint-room');
  if (room) {
    var over = room.querySelector('.wall-new');
    var chips = document.querySelectorAll('.colours .chip');
    var timer, pending;
    var settle = function () {
      if (!pending) { return; }
      room.style.setProperty('--wall', pending);
      over.classList.remove('go');
      pending = null;
    };
    chips.forEach(function (b) {
      b.addEventListener('click', function () {
        clearTimeout(timer); settle();
        chips.forEach(function (x) {
          x.classList.toggle('on', x === b);
          x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
        });
        var c = b.getAttribute('data-c');
        room.querySelector('.roomtag span').textContent = b.textContent;
        room.querySelector('.roomtag i').style.background = c;
        room.querySelectorAll('.can').forEach(function (el) { el.style.fill = c; });
        over.style.fill = c;
        over.getBoundingClientRect();
        over.classList.add('go');
        pending = c;
        timer = setTimeout(function () {
          settle();
          room.querySelector('.roomtag i').style.background = '';
          room.querySelectorAll('.can').forEach(function (el) { el.style.fill = ''; });
        }, 650);
      });
    });
  }

  // start the hero roller once the photo is ready
  var art = document.querySelector('.hero-art');
  if (art) {
    var im = art.querySelector('img');
    var go = function () { art.classList.add('rolled'); };
    if (!im || im.complete) { go(); } else { im.addEventListener('load', go); im.addEventListener('error', go); }
  }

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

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

  // quick quote card: tabs
  var qq = document.querySelector('.qq');
  var showTab = function (name) {
    if (!qq) { return; }
    qq.querySelectorAll('.qq-tabs button').forEach(function (b) {
      var on = b.getAttribute('data-tab') === name;
      b.classList.toggle('on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    qq.querySelectorAll('.qq-pane').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== name; });
  };
  if (qq) {
    qq.querySelectorAll('.qq-tabs button').forEach(function (b) {
      b.addEventListener('click', function () { showTab(b.getAttribute('data-tab')); });
    });
    document.querySelectorAll('[data-tab-open]').forEach(function (a) {
      a.addEventListener('click', function () { showTab(a.getAttribute('data-tab-open')); });
    });
  }

  // open-now note, in Adelaide time: Mon to Fri 7am to 4pm, Sat 8am to 1pm
  var note = document.querySelector('.open-note');
  if (note) {
    try {
      var parts = {};
      new Intl.DateTimeFormat('en-AU', { timeZone: 'Australia/Adelaide', weekday: 'short', hour: 'numeric', minute: 'numeric', hour12: false })
        .formatToParts(new Date()).forEach(function (p) { parts[p.type] = p.value; });
      var names = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
      var day = names.indexOf(parts.weekday.slice(0, 3));
      var now = (parseInt(parts.hour, 10) % 24) + parseInt(parts.minute, 10) / 60;
      var hours = function (d) { return d === 0 ? null : (d === 6 ? [8, 13] : [7, 16]); };
      var fmt = function (h) { return (h > 12 ? h - 12 : h) + (h >= 12 ? 'pm' : 'am'); };
      var h = hours(day);
      var text;
      if (day >= 0 && h && now >= h[0] && now < h[1]) {
        note.classList.add('open');
        text = 'Open now until ' + fmt(h[1]) + '. Call us any time before then.';
      } else {
        note.classList.add('closed');
        var d = day, when = 'today';
        if (!(h && now < h[0])) {
          for (var i = 1; i <= 7; i++) { d = (day + i) % 7; if (hours(d)) { when = i === 1 ? 'tomorrow' : names[d]; break; } }
        }
        text = 'Closed now. Opens ' + when + ' at ' + fmt(hours(d)[0]) + ', or request a call back.';
        showTab('call');
      }
      note.querySelector('span').textContent = text;
    } catch (e) {}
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

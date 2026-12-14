/* TyrePlace — interactions. No dependencies. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const body = document.body;

  requestAnimationFrame(() => requestAnimationFrame(() => body.classList.add('is-ready')));

  /* header: solid after scroll, hides on scroll down */
  const hdr = $('.hdr');
  const bar = $('.bar');
  let lastY = 0;
  const onScrollUI = () => {
    const y = scrollY;
    hdr.classList.toggle('is-stuck', y > 24);
    hdr.classList.toggle('is-hidden', y > 500 && y > lastY && !body.classList.contains('menu-open'));
    if (bar) bar.classList.toggle('is-on', y > 420);
    lastY = y;
  };

  /* menu */
  const burger = $('.burger');
  const menu = $('.menu');
  if (burger) {
    const setMenu = (open) => {
      body.classList.toggle('menu-open', open);
      burger.setAttribute('aria-expanded', open);
      burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      body.style.overflow = open ? 'hidden' : '';
      if (open) hdr.classList.remove('is-hidden');
    };
    burger.addEventListener('click', () => setMenu(!body.classList.contains('menu-open')));
    addEventListener('keydown', (e) => e.key === 'Escape' && setMenu(false));
    $$('a', menu).forEach((a) => a.addEventListener('click', () => setMenu(false)));
  }

  /* reveal on scroll */
  const io = new IntersectionObserver(
    (es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } }),
    { rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
  );
  $$('[data-rv], [data-ph], .label').forEach((el) => io.observe(el));
  $$('[data-stagger]').forEach((g) => [...g.children].forEach((c, i) => c.style.setProperty('--i', i)));

  /* signature: the tyre rolls with the page */
  const spin = $('.tyre__spin');
  let rot = 0, target = 0, raf = 0;
  const roll = () => {
    rot += (target - rot) * 0.08;
    spin.style.setProperty('--rot', rot.toFixed(2) + 'deg');
    raf = Math.abs(target - rot) > 0.05 ? requestAnimationFrame(roll) : 0;
  };
  const onScroll = () => {
    onScrollUI();
    if (spin && !reduce && scrollY < innerHeight * 1.4) {
      target = scrollY * 0.22;
      if (!raf) raf = requestAnimationFrame(roll);
    }
  };
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (spin && !reduce) { rot = -70; target = 0; raf = requestAnimationFrame(roll); }

  /* service rows: image follows the cursor */
  const peek = $('.peek');
  if (peek && matchMedia('(hover: hover)').matches) {
    let px = 0, py = 0, tx = 0, ty = 0, on = false, pr = 0;
    const imgs = $$('img', peek);
    const move = () => {
      px += (tx - px) * 0.14; py += (ty - py) * 0.14;
      peek.style.transform = `translate(${px}px, ${py}px) translate(-50%, -50%) rotate(${((tx - px) * 0.04).toFixed(2)}deg)`;
      pr = on || Math.abs(tx - px) > 0.5 ? requestAnimationFrame(move) : 0;
    };
    $$('[data-peek]').forEach((row) => {
      row.addEventListener('mouseenter', (e) => {
        if (!on) { px = e.clientX + 160; py = e.clientY; }
        on = true;
        imgs.forEach((im) => im.classList.toggle('is-on', im.dataset.k === row.dataset.peek));
        peek.classList.add('is-on');
        if (!pr) pr = requestAnimationFrame(move);
      });
      row.addEventListener('mousemove', (e) => { tx = e.clientX + 160; ty = e.clientY; });
      row.addEventListener('mouseleave', () => { on = false; peek.classList.remove('is-on'); });
    });
  }

  /* tabs */
  $$('[role=tablist]').forEach((list) => {
    const tabs = $$('[role=tab]', list);
    const pick = (t, focus) => {
      tabs.forEach((x) => {
        const sel = x === t;
        x.setAttribute('aria-selected', sel);
        x.tabIndex = sel ? 0 : -1;
        $('#' + x.getAttribute('aria-controls')).hidden = !sel;
      });
      if (focus) t.focus();
    };
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => pick(t));
      t.addEventListener('keydown', (e) => {
        const d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (d) { e.preventDefault(); pick(tabs[(i + d + tabs.length) % tabs.length], true); }
      });
    });
  });

  /* sidewall decoder */
  const sw = $('.sidewall');
  if (sw) {
    const state = { width: 205, profile: 55, rim: 16 };
    const lim = { width: [145, 335, 10], profile: [25, 85, 5], rim: [13, 22, 1] };
    const info = {
      width: () => ['Section width', `${state.width} mm wide`, 'How wide the tyre is from sidewall to sidewall, in millimetres. Wider usually means more grip on the road.'],
      profile: () => ['Aspect ratio', `${state.profile}% profile`, `The sidewall height as a percentage of the width — here about ${Math.round(state.width * state.profile / 100)} mm. Lower numbers mean a lower-profile tyre.`],
      r: () => ['Construction', 'Radial', 'R stands for radial construction — the standard for nearly every modern car, SUV and 4WD tyre.'],
      rim: () => ['Rim diameter', `${state.rim}″ wheel`, 'The wheel size the tyre fits, in inches. We supply and fit everything from 13″ to 22″.'],
      load: () => ['Load & speed', '615 kg · 240 km/h', '91 is the load index (615 kg per tyre) and V is the speed rating. We match both to your vehicle before you buy.'],
    };
    const k = $('.decode__k'), t = $('.decode__t'), d = $('.decode__d'), out = $('[data-size-out]');
    const size = () => `${state.width}/${state.profile} R${state.rim}`;
    const show = (key) => {
      $$('.seg', sw).forEach((s) => s.classList.toggle('is-active', s.dataset.seg === key));
      const [a, b, c] = info[key]();
      k.textContent = a; t.textContent = b; d.textContent = c;
    };
    const paint = () => {
      $$('.seg', sw).forEach((s) => { const v = state[s.dataset.seg]; if (v) $('.seg__val', s).textContent = v; });
      $$('[data-size]').forEach((el) => (el.textContent = size()));
      if (out) out.hidden = true;
    };
    $$('.seg', sw).forEach((s) => {
      const key = s.dataset.seg;
      $('.seg__val', s).addEventListener('click', () => show(key));
      $$('.seg__step', s).forEach((b) =>
        b.addEventListener('click', () => {
          const [min, max, st] = lim[key];
          state[key] = Math.min(max, Math.max(min, state[key] + st * +b.dataset.d));
          paint(); show(key);
        })
      );
    });
    paint(); show('width');
    const go = $('[data-size-go]');
    if (go) go.addEventListener('click', () => {
      out.hidden = false;
      try { sessionStorage.setItem('tp-size', size()); } catch (e) {}
      out.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
    });
  }

  /* other finder forms: show the "call for today's price" state */
  $$('form[data-finder]').forEach((f) => {
    const st = $('select[name=state]', f), em = $('.plate__in em', f);
    const names = { SA: 'South Australia', VIC: 'Victoria', NSW: 'New South Wales', QLD: 'Queensland', WA: 'Western Australia', TAS: 'Tasmania', NT: 'Northern Territory', ACT: 'Australian Capital Territory' };
    if (st && em) st.addEventListener('change', () => (em.textContent = names[st.value] || 'Australia'));
    f.addEventListener('submit', (e) => {
      e.preventDefault();
      const out = $('.result', f);
      const data = new FormData(f);
      const q = [...data.values()].filter(Boolean).join(' · ');
      if (!q) return;
      $('strong', out).textContent = q.toUpperCase();
      out.hidden = false;
    });
  });

  /* open now — Adelaide time */
  const hours = { 0: [8, 16], 1: [8, 17], 2: [8, 17], 3: [8, 17], 4: [8, 17], 5: [8, 17], 6: [8, 16] };
  try {
    const p = new Intl.DateTimeFormat('en-AU', { timeZone: 'Australia/Adelaide', weekday: 'short', hour: 'numeric', minute: 'numeric', hour12: false }).formatToParts(new Date());
    const g = (t) => p.find((x) => x.type === t).value;
    const day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(g('weekday'));
    const h = (+g('hour') % 24) + +g('minute') / 60;
    const [o, c] = hours[day];
    const open = h >= o && h < c;
    const fmt = (n) => (n > 12 ? n - 12 + 'pm' : n + 'am');
    const next = hours[(day + 1) % 7];
    const msg = open ? `Open now · until ${fmt(c)}` : h < o ? `Opens today ${fmt(o)}` : `Opens tomorrow ${fmt(next[0])}`;
    $$('[data-open]').forEach((el) => { el.textContent = msg; el.classList.toggle('is-open', open); });
    $$('.hours li').forEach((li) => li.classList.toggle('is-today', +li.dataset.day === day));
  } catch (e) {}

  /* gallery buttons + arrow keys */
  const gal = $('.gal');
  if (gal) {
    const step = (d) => gal.scrollBy({ left: d * Math.min(gal.clientWidth * 0.8, 760), behavior: reduce ? 'auto' : 'smooth' });
    $$('[data-gal]').forEach((b) => b.addEventListener('click', () => step(+b.dataset.gal)));
    gal.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight') step(1); if (e.key === 'ArrowLeft') step(-1); });
  }

  /* quote form */
  const form = $('#quote-form');
  if (form) {
    try { const s = sessionStorage.getItem('tp-size'); if (s && form.size) form.size.value = s; } catch (e) {}
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      let bad = null;
      $$('[required]', form).forEach((el) => {
        const ok = el.type === 'checkbox' ? el.checked : el.value.trim() !== '';
        const wrap = el.closest('.field, .check');
        wrap.classList.toggle('has-err', !ok);
        const err = $('.err', wrap);
        if (err) err.textContent = ok ? '' : err.dataset.msg;
        if (!ok && !bad) bad = el;
      });
      if (bad) return bad.focus();
      const ok = $('.form__ok');
      ok.hidden = false;
      ok.focus();
    });
  }

  $$('[data-year]').forEach((el) => (el.textContent = new Date().getFullYear()));
})();

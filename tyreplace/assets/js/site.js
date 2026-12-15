/* TyrePlace site script. No dependencies. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const body = document.body;

  /* mobile menu */
  const burger = $('.burger');
  if (burger) {
    const setMenu = (open) => {
      body.classList.toggle('menu-open', open);
      burger.setAttribute('aria-expanded', open);
      burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    };
    burger.addEventListener('click', () => setMenu(!body.classList.contains('menu-open')));
    addEventListener('keydown', (e) => e.key === 'Escape' && setMenu(false));
    $$('.menu a').forEach((a) => a.addEventListener('click', () => setMenu(false)));
  }

  /* mobile call bar appears after the hero */
  const bar = $('.bar');
  const onScroll = () => bar && bar.classList.toggle('is-on', scrollY > 420);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* photos fade in */
  const io = new IntersectionObserver(
    (es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } }),
    { rootMargin: '0px 0px -6% 0px', threshold: 0.05 }
  );
  $$('.head, .cards, .steps, .facts, .brands, .qa, .gallery, .linklist, .svc__txt, .split__txt, .visit__info, .finder').forEach((el) => el.setAttribute('data-rv', ''));
  const hdr = $('.hdr');
  const shade = () => hdr && hdr.classList.toggle('is-stuck', scrollY > 40);
  addEventListener('scroll', shade, { passive: true }); shade();
  $$('[data-rv]').forEach((el) => io.observe(el));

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

  /* tyre size picker */
  const sw = $('.sidewall');
  if (sw) {
    const state = { width: 205, profile: 55, rim: 16 };
    const lim = { width: [145, 335, 10], profile: [25, 85, 5], rim: [13, 22, 1] };
    const info = {
      width: () => ['Width', `${state.width} mm wide`, 'How wide the tyre is from sidewall to sidewall, in millimetres.'],
      profile: () => ['Profile', `${state.profile}% profile`, `The sidewall height as a percentage of the width, which is about ${Math.round(state.width * state.profile / 100)} mm here. Lower numbers mean a lower-profile tyre.`],
      r: () => ['Construction', 'Radial', 'R stands for radial construction, the standard for nearly every modern car, SUV and 4WD tyre.'],
      rim: () => ['Rim size', `${state.rim} inch wheel`, 'The wheel size the tyre fits, in inches. We supply and fit everything from 13″ to 22″.'],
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
    const reveal = () => {
      out.hidden = false;
      try { sessionStorage.setItem('tp-size', size()); } catch (e) {}
    };
    $$('.seg', sw).forEach((s) => {
      const key = s.dataset.seg;
      $('.seg__val', s).addEventListener('click', () => show(key));
      $$('button.seg__step', s).forEach((b) =>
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
      reveal();
      out.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
    });

    /* quick finder in the hero hands the size to the picker */
    const quick = $('[data-quick]');
    if (quick) {
      quick.addEventListener('submit', (e) => {
        e.preventDefault();
        ['width', 'profile', 'rim'].forEach((key) => (state[key] = +quick[key].value));
        paint(); show('width'); reveal();
        $('#t-size').click();
        $('#finder').scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
      });
      $$('[data-pop]', quick).forEach((b) => b.addEventListener('click', () => {
        const [w, p, r] = b.dataset.pop.split(',');
        quick.width.value = w; quick.profile.value = p; quick.rim.value = r;
        quick.requestSubmit();
      }));
      $$('[data-tab]', quick).forEach((a) => a.addEventListener('click', () => $('#t-' + a.dataset.tab).click()));
    }
  }

  /* rego, vehicle and brand searches */
  $$('form[data-finder]').forEach((f) => {
    const st = $('select[name=state]', f), em = $('.plate__in em', f);
    const names = { SA: 'South Australia', VIC: 'Victoria', NSW: 'New South Wales', QLD: 'Queensland', WA: 'Western Australia', TAS: 'Tasmania', NT: 'Northern Territory', ACT: 'Australian Capital Territory' };
    if (st && em) st.addEventListener('change', () => (em.textContent = names[st.value] || 'Australia'));
    f.addEventListener('submit', (e) => {
      e.preventDefault();
      const out = $('.result', f);
      const q = [...new FormData(f).values()].filter(Boolean).join(' · ');
      if (!q) return;
      $('strong', out).textContent = q.toUpperCase();
      out.hidden = false;
    });
  });

  /* open now, in Adelaide time */
  const hours = { 0: [8, 16], 1: [8, 17], 2: [8, 17], 3: [8, 17], 4: [8, 17], 5: [8, 17], 6: [8, 16] };
  try {
    const p = new Intl.DateTimeFormat('en-AU', { timeZone: 'Australia/Adelaide', weekday: 'short', hour: 'numeric', minute: 'numeric', hour12: false }).formatToParts(new Date());
    const g = (t) => p.find((x) => x.type === t).value;
    const day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(g('weekday'));
    const h = (+g('hour') % 24) + +g('minute') / 60;
    const [o, c] = hours[day];
    const open = h >= o && h < c;
    const fmt = (n) => (n > 12 ? n - 12 + 'pm' : n + 'am');
    const msg = open ? `Open now until ${fmt(c)}` : h < o ? `Opens today at ${fmt(o)}` : `Opens tomorrow at ${fmt(hours[(day + 1) % 7][0])}`;
    $$('[data-open]').forEach((el) => { el.textContent = msg; el.classList.toggle('is-open', open); });
    $$('.hours li').forEach((li) => li.classList.toggle('is-today', +li.dataset.day === day));
  } catch (e) {}

  /* quote form */
  const form = $('#quote-form');
  if (form) {
    try { const s = sessionStorage.getItem('tp-size'); if (s && form.size) form.size.value = s; } catch (e) {}
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      let bad = null;
      $$('[required]', form).forEach((el) => {
        const ok = el.type === 'checkbox' ? el.checked : el.value.trim() !== '';
        const wrap = el.closest('.field');
        wrap.classList.toggle('has-err', !ok);
        const err = $('.err', wrap);
        if (err) err.textContent = ok ? '' : err.dataset.msg;
        if (!ok && !bad) bad = el;
      });
      const done = $('.form__ok');
      if (bad) { done.hidden = true; return bad.focus(); }
      done.hidden = false;
      done.focus();
    });
  }

  $$('[data-year]').forEach((el) => (el.textContent = new Date().getFullYear()));
})();

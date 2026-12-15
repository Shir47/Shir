/* TyrePlace — interactions. No dependencies. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const body = document.body;

  const html = document.documentElement;
  const isStatic = html.classList.contains('static');
  const still = reduce || isStatic;
  const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const clamp = (n) => Math.min(1, Math.max(0, n));

  /* loader: the size code counts up, once per session */
  const ready = () => body.classList.add('is-ready');
  const loader = $('.loader');
  if (loader && !still && !html.classList.contains('seen')) {
    const el = $('[data-load]', loader), barL = $('.loader__bar i', loader);
    const pad = (n, l) => String(Math.round(n)).padStart(l, '0');
    const t0 = performance.now();
    const tick = (now) => {
      const p = clamp((now - t0) / 1500), e = 1 - Math.pow(1 - p, 3);
      el.textContent = `${pad(205 * e, 3)}/${pad(55 * e, 2)} R${pad(16 * e, 2)}`;
      barL.style.transform = `scaleX(${e})`;
      if (p < 1) return requestAnimationFrame(tick);
      setTimeout(() => { html.classList.add('loaded'); ready(); }, 280);
    };
    requestAnimationFrame(tick);
    try { sessionStorage.setItem('tp-seen', '1'); } catch (e) {}
  } else {
    html.classList.add('loaded');
    requestAnimationFrame(() => requestAnimationFrame(ready));
  }

  /* page transition between the site's own pages */
  if (!still) {
    document.addEventListener('click', (e) => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') return;
      const href = a.getAttribute('href');
      if (!/^[a-z0-9-]+[.]html$/.test(href)) return;
      e.preventDefault();
      html.classList.add('is-leaving');
      setTimeout(() => { location.href = href; }, 400);
      setTimeout(() => html.classList.remove('is-leaving'), 2600);
    });
    addEventListener('pageshow', (e) => e.persisted && html.classList.remove('is-leaving'));
  }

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
  $$('h2.display').forEach((h) => {
    h.innerHTML = h.innerHTML.split(/<br ?[/]?>/i).map((t, i) => `<span class="ln"><span style="--i:${i}">${t}</span></span>`).join('');
    h.classList.add('h-split');
    io.observe(h);
  });
  $$('[data-rv], [data-ph], .label').forEach((el) => io.observe(el));

  /* count-up numbers */
  const cio = new IntersectionObserver((es) => es.forEach((e) => {
    if (!e.isIntersecting) return;
    cio.unobserve(e.target);
    const el = e.target, end = parseFloat(el.dataset.count), dec = (el.dataset.count.split('.')[1] || '').length, t0 = performance.now();
    const run = (now) => {
      const p = clamp((now - t0) / 1400), v = end * (1 - Math.pow(1 - p, 4));
      el.textContent = v.toFixed(dec);
      if (p < 1) requestAnimationFrame(run);
    };
    requestAnimationFrame(run);
  }), { threshold: 0.4 });
  if (!still) $$('[data-count]').forEach((el) => cio.observe(el));

  /* manifesto: words light up as you scroll */
  const wordSets = $$('[data-words]').map((p) => {
    const walk = (node) => [...node.childNodes].forEach((n) => {
      if (n.nodeType !== 3) return walk(n);
      const f = document.createDocumentFragment();
      n.textContent.split(/( +)/).forEach((w) => {
        if (!w.trim()) return f.append(w);
        const sp = document.createElement('span');
        sp.className = 'w' + (still ? ' on' : '');
        sp.textContent = w;
        f.append(sp);
      });
      n.replaceWith(f);
    });
    walk(p);
    return { p, words: $$('.w', p) };
  });

  /* services: vertical scroll drives a horizontal track (desktop) */
  const hs = $('[data-hs]');
  const track = hs && $('.hs__track', hs), hsBar = hs && $('.hs__prog i', hs), hsN = hs && $('[data-hs-n]', hs);
  let hsMax = 0;
  const hsSetup = () => {
    if (!hs) return;
    const pin = !still && innerWidth >= 900 && innerHeight >= 620;
    hs.classList.toggle('is-pinned', pin);
    if (!pin) { hs.style.height = ''; track.style.transform = ''; hsMax = 0; return; }
    track.style.transform = '';
    const last = track.lastElementChild.getBoundingClientRect(), first = track.getBoundingClientRect();
    hsMax = Math.max(0, last.right - first.left + parseFloat(getComputedStyle(track).paddingLeft) - innerWidth);
    hs.style.height = innerHeight + hsMax + 'px';
  };
  hsSetup();
  addEventListener('resize', hsSetup);
  addEventListener('load', hsSetup);

  const bleed = $('[data-bleed]');
  const heroBg = $('.hero__bg img');
  const totop = $('.totop'), ring = $('.totop__p');
  if (totop) totop.addEventListener('click', () => scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }));
  const onFrame = () => {
    const y = scrollY, vh = innerHeight;
    if (heroBg && !still && y < vh * 1.2) heroBg.style.setProperty('--hy', (y * 0.16).toFixed(1) + 'px');
    wordSets.forEach(({ p, words }) => {
      if (still) return;
      const r = p.getBoundingClientRect();
      const n = clamp((vh * 0.82 - r.top) / (r.height + vh * 0.3)) * words.length;
      words.forEach((w, i) => w.classList.toggle('on', i < n));
    });
    if (hs && hsMax) {
      const p = clamp(-hs.getBoundingClientRect().top / (hs.offsetHeight - vh));
      track.style.transform = `translate3d(${(-p * hsMax).toFixed(1)}px,0,0)`;
      hsBar.style.transform = `scaleX(${p.toFixed(4)})`;
      hsN.textContent = '0' + Math.min(6, 1 + Math.floor(p * 6));
    }
    if (bleed && !still) {
      const p = clamp((vh - bleed.getBoundingClientRect().top) / (vh * 0.85));
      bleed.style.setProperty('--in', ((1 - p) * 9).toFixed(2) + '%');
      bleed.style.setProperty('--sc', (1 + (1 - p) * 0.22).toFixed(3));
    }
    if (totop) {
      const max = document.documentElement.scrollHeight - vh;
      totop.classList.toggle('is-on', y > 700);
      ring.style.strokeDashoffset = (100 - clamp(y / max) * 100).toFixed(1);
    }
  };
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
    onFrame();
    if (spin && !still) {
      target = scrollY * 0.12;
      if (!raf) raf = requestAnimationFrame(roll);
    }
  };
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  addEventListener('resize', onFrame);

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
    const quick = $('[data-quick]');
    if (quick) {
      quick.addEventListener('submit', (e) => {
        e.preventDefault();
        ['width', 'profile', 'rim'].forEach((key) => (state[key] = +quick[key].value));
        paint(); show('width');
        out.hidden = false;
        try { sessionStorage.setItem('tp-size', size()); } catch (e) {}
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

  /* cursor follower + magnetic buttons (mouse only) */
  if (fine && !still) {
    const cur = document.createElement('div');
    cur.className = 'cur';
    cur.innerHTML = '<span></span>';
    body.append(cur);
    const lab = cur.firstChild;
    let cx = 0, cy = 0, mx = 0, my = 0, cr = 0;
    const follow = () => {
      cx += (mx - cx) * 0.2; cy += (my - cy) * 0.2;
      cur.style.transform = `translate3d(${cx.toFixed(1)}px,${cy.toFixed(1)}px,0)`;
      cr = Math.abs(mx - cx) + Math.abs(my - cy) > 0.3 ? requestAnimationFrame(follow) : 0;
    };
    addEventListener('mousemove', (e) => {
      if (!cur.classList.contains('is-on')) { cx = e.clientX; cy = e.clientY; cur.classList.add('is-on'); }
      mx = e.clientX; my = e.clientY;
      if (!cr) cr = requestAnimationFrame(follow);
    }, { passive: true });
    document.addEventListener('mouseleave', () => cur.classList.remove('is-on'));
    document.addEventListener('mouseover', (e) => {
      const field = e.target.closest('input, select, textarea');
      const l = e.target.closest('[data-cur]');
      const link = e.target.closest('a, button, summary, label');
      cur.classList.toggle('is-hide', !!field);
      cur.classList.toggle('is-label', !!l && !field);
      cur.classList.toggle('is-link', !!link && !l && !field);
      lab.textContent = l && !field ? l.dataset.cur : '';
    });
    $$('.btn').forEach((b) => {
      b.addEventListener('mousemove', (e) => {
        const r = b.getBoundingClientRect();
        b.style.translate = `${((e.clientX - r.left - r.width / 2) * 0.16).toFixed(1)}px ${((e.clientY - r.top - r.height / 2) * 0.3).toFixed(1)}px`;
      });
      b.addEventListener('mouseleave', () => (b.style.translate = ''));
    });
  }

  $$('[data-year]').forEach((el) => (el.textContent = new Date().getFullYear()));
})();

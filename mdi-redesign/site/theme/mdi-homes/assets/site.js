(() => {
  const $ = q => document.querySelector(q), $$ = q => [...document.querySelectorAll(q)];
  const still = matchMedia('(prefers-reduced-motion:reduce)').matches;
  const yr = $('#yr'); if (yr) yr.textContent = new Date().getFullYear();

  // phone menu
  const burger = $('.burger'), menu = $('#menu');
  if (burger) burger.addEventListener('click', () => { const o = menu.classList.toggle('open'); burger.setAttribute('aria-expanded', o); });

  // sections ease in once; stats count up once
  const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .08, rootMargin: '0px 0px -5% 0px' });
  $$('.rv').forEach(e => io.observe(e));
  const co = new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return; co.unobserve(e.target); if (still) return;
    const el = e.target, n = +el.dataset.n, d = +el.dataset.d || 0, s = el.dataset.s || '', t0 = performance.now();
    (function f(t) { const p = Math.min(1, (t - t0) / 1300); el.textContent = (n * (1 - Math.pow(1 - p, 3))).toFixed(d) + s; if (p < 1) requestAnimationFrame(f); })(t0);
  }), { threshold: .6 });
  $$('.stats dt[data-n]').forEach(e => co.observe(e));

  // home hero: the house builds itself once, then holds on the finished home
  const frame = $('#frame');
  if (frame) {
    const N = 93, c = $('#seq'), x = c.getContext('2d'), base = frame.dataset.seq, imgs = [];
    const src = i => base + 'f' + String(i + 1).padStart(3, '0') + '.webp';
    let loaded = 0, playing = false;
    const draw = i => { const im = imgs[i]; if (im && im.complete && im.naturalWidth) x.drawImage(im, 0, 0, c.width, c.height); };
    const play = () => {
      if (playing) return; playing = true; frame.classList.remove('done'); let i = 0, last = 0;
      (function step(t) { if (t - last > 50) { last = t; draw(i); i++; } if (i < N) requestAnimationFrame(step); else { draw(N - 1); playing = false; frame.classList.add('done'); } })(0);
    };
    const first = new Image(); first.onload = () => { if (!playing && loaded < N) x.drawImage(first, 0, 0, c.width, c.height); }; first.src = src(N - 1);
    const start = () => { for (let i = 0; i < N; i++) { const im = new Image(); im.onload = im.onerror = () => { loaded++; if (loaded === N) { if (still) { draw(N - 1); frame.classList.add('done'); } else setTimeout(play, 300); } }; im.src = src(i); imgs.push(im); } };
    if (document.readyState === 'complete') start(); else addEventListener('load', start);
    $('#replay').addEventListener('click', play);
  }

  // photo viewer
  const lb = $('#lb');
  if (lb) {
    const big = lb.querySelector('img'), close = () => { lb.hidden = true; big.removeAttribute('src'); };
    $$('a.zoom').forEach(a => a.addEventListener('click', e => { e.preventDefault(); big.src = a.href; big.alt = a.querySelector('img').alt; lb.hidden = false; }));
    lb.addEventListener('click', close);
    addEventListener('keydown', e => { if (e.key === 'Escape' && !lb.hidden) close(); });
  }

  // forms: send straight to MDI Homes when the site can (WordPress), otherwise open the visitor's email app
  const api = window.MDI && window.MDI.api;
  const mail = (subject, data) => {
    const lines = []; for (const [k, v] of Object.entries(data)) if (v && k !== 'website' && k !== 'type') lines.push(k[0].toUpperCase() + k.slice(1) + ': ' + v);
    location.href = 'mailto:info@mdihomes.com.au?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(lines.join('\n'));
  };
  const wire = (form, note, type, subject) => {
    if (!form) return;
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const data = Object.fromEntries(new FormData(form)); data.type = type;
      const btn = form.querySelector('button'), label = btn.textContent;
      if (!api) { mail(subject, data); note.textContent = 'Your email app should open with the message ready to send.'; return; }
      btn.disabled = true; btn.textContent = 'Sending…'; note.textContent = '';
      try {
        const r = await fetch(api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
        const j = await r.json().catch(() => ({}));
        if (r.ok && j.ok) { form.reset(); note.textContent = 'Thanks, your message has been sent. We will be in touch soon.'; }
        else note.textContent = j.error || 'We could not send that. Please call 0424 969 702 or email info@mdihomes.com.au.';
      } catch (err) { note.textContent = 'We could not send that. Please call 0424 969 702 or email info@mdihomes.com.au.'; }
      btn.disabled = false; btn.textContent = label;
    });
  };
  wire($('#insp'), $('#insp-note'), 'inspection', 'Inspection request');
  wire($('#quote'), $('#note'), 'quote', 'Free quote request');
})();

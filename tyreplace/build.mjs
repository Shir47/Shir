// Generates the static TyrePlace pages (*.html) next to this file.
// Run: node tyreplace/build.mjs
import { writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const out = dirname(fileURLToPath(import.meta.url));
const TEL = '0451 526 660';
const TEL_HREF = 'tel:0451526660';
const MAPS = 'https://www.google.com/maps/search/?api=1&query=566+Main+North+Road%2C+Gepps+Cross+SA+5094';
const REVIEWS = 'https://www.google.com/maps/search/?api=1&query=TYRE%20PLACE%2C%20566%20Main%20North%20Road%2C%20Gepps%20Cross%20SA%205094';
const FB = 'https://www.facebook.com/p/TYRE-PLACE-100085236863166/';

const arrow = `<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 9h13M10 4l5 5-5 5"/></svg>`;
const phone = `<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 2.5h3.2l1.3 3.6-1.9 1.3a9.5 9.5 0 0 0 5 5l1.3-1.9 3.6 1.3V15a1.5 1.5 0 0 1-1.6 1.5C7.4 16 2 10.6 1.5 4.1A1.5 1.5 0 0 1 3 2.5z"/></svg>`;
const chev = (d) => `<svg viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="${d === 'up' ? 'M2 9l5-5 5 5' : 'M2 5l5 5 5-5'}"/></svg>`;
const star = `<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3 6.6 7.2.8-5.4 4.9 1.5 7.1L12 17.8 5.7 21.4l1.5-7.1L1.8 9.4 9 8.6z"/></svg>`;

const img = (n, alt, opt = {}) =>
  `<img src="assets/img/${n}-800.webp" srcset="assets/img/${n}-800.webp 800w, assets/img/${n}.webp 1536w" sizes="${opt.sizes || '(min-width: 900px) 50vw, 92vw'}" alt="${alt}" width="1536" height="1024" ${opt.eager ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"'}>`;

const NAV = [
  ['tyres.html', 'Tyres'],
  ['wheels.html', 'Wheels'],
  ['services.html', 'Services'],
  ['workshop.html', 'Workshop'],
  ['about.html', 'About'],
  ['specials.html', 'Specials'],
  ['contact.html', 'Contact'],
];

const LOCAL = [
  {
    file: 'new-tyres.html', k: 'new', name: 'New Tyres', img: '7302', alt: 'New wheels and tyres in stock at TyrePlace',
    short: 'Quality new tyres for every vehicle.',
    lede: 'Quality new tyres for cars, SUVs, 4WDs, vans and light commercials, sizes 13″ to 22″ — supplied and fitted at TyrePlace in Gepps Cross.',
    body: 'Tell us your vehicle or tyre size and we’ll confirm the correct fitment, then talk you through options to suit your budget. Brands and patterns in stock vary, so call for today’s price and availability.',
    ticks: ['Sizes 13″ to 22″ for cars, SUVs, 4WDs, vans and light commercials', 'Free fitting on every tyre we supply', 'Free wheel balancing included', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'used-tyres.html', k: 'used', name: 'Quality Used Tyres', img: '7294', alt: 'Tyre tread on the rack at TyrePlace',
    short: 'Carefully inspected, great value.',
    lede: 'Quality used tyres, checked and fitted properly — a practical option when you want to keep costs down.',
    body: 'Not every car needs the premium shelf. Ask us what’s in stock in your size and we’ll give you a straight answer on whether a used tyre is the right call for your vehicle.',
    ticks: ['Carefully inspected before they go on your car', 'A practical way to keep costs down', 'Free fitting and balancing, same as new tyres', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'tyre-fitting.html', k: 'fit', name: 'Tyre Fitting', img: '7309', alt: 'TyrePlace technician fitting a tyre',
    short: 'Professional fitting, no extra cost.',
    lede: 'Free fitting on every tyre we supply, sizes 13″ to 22″, for cars, SUVs, 4WDs, vans and light commercials.',
    body: 'Fitting is done in our Gepps Cross workshop with wheel balancing included, so you drive away ready to go. Quick turnaround, seven days a week.',
    ticks: ['Free on every tyre we supply', 'Sizes 13″ to 22″', 'Wheel balancing included', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'wheel-balancing.html', k: 'bal', name: 'Wheel Balancing', img: '7306', alt: 'Alloy wheel at TyrePlace, ready for balancing',
    short: 'Smoother, safer driving.',
    lede: 'Free wheel balancing with every tyre fitted, for a smoother, more comfortable ride.',
    body: 'A properly balanced wheel runs smoother and helps your tyres wear evenly. It’s included every time we fit a tyre we supply.',
    ticks: ['Free with every tyre fitted', 'A smoother, more comfortable ride', 'Smoother, safer driving', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'puncture-repairs.html', k: 'pun', name: 'Puncture Repairs', img: '7299', alt: 'Tyre tread close-up at TyrePlace',
    short: 'Back on the road quickly.',
    lede: 'Safe, proper puncture repairs to get you back on the road quickly — no shortcuts.',
    body: 'Bring the tyre in and we’ll inspect it and tell you honestly whether a repair is appropriate — and what your options are if it isn’t.',
    ticks: ['Safe, proper repairs — no shortcuts', 'Back on the road quickly', 'Honest advice on what the tyre actually needs', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'wheel-alignment.html', k: 'ali', name: 'Wheel Alignment', img: '7308', alt: 'TyrePlace staff working on wheels in the workshop',
    short: 'Even wear, straight tracking.',
    lede: 'If your vehicle pulls to one side, the steering wheel sits off-centre or your tyres are wearing unevenly, ask TyrePlace about wheel alignment in Gepps Cross.',
    body: 'Wheel alignment should be checked when you notice abnormal tyre wear or changes in how the vehicle tracks. Our team can inspect the symptoms and advise whether an alignment is appropriate for your vehicle.',
    ticks: ['Helps your vehicle track straight', 'Can reduce uneven tyre wear', 'Useful after new tyres or when steering feels off', 'Local service at 566 Main North Road, Gepps Cross'],
  },
];

/* ───────── shared chrome ───────── */
const head = (title, desc) => `<!DOCTYPE html>
<html lang="en-AU">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${title}</title>
<meta name="claude:search" content="Redesign concept for the TyrePlace tyre shop website in Gepps Cross, Adelaide. A cinematic, photo-led, sidewall-inspired multi-page site with a quick tyre finder in the hero, a tyre size decoder, horizontal services showcase, FAQ, services, workshop gallery, opening hours and a quote form. Tyre shop website, automotive landing page.">
<meta name="description" content="${desc}">
<meta name="theme-color" content="#0d0e10">
<link rel="icon" href="assets/img/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,100..900&family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Manrope:wght@400..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/site.css">
<script>(function(d){var c=d.classList;c.add('js');try{if(sessionStorage.getItem('tp-seen'))c.add('seen')}catch(e){}if(/[?&]static/.test(location.search))c.add('static')})(document.documentElement)</script>
</head>
<body>
<div class="loader" aria-hidden="true">
  <div class="loader__in">
    <span class="code">TyrePlace — Gepps Cross, Adelaide</span>
    <div class="display loader__n" data-load>000/00 R00</div>
    <span class="code loader__s">Reading the sidewall</span>
  </div>
  <div class="loader__bar"><i></i></div>
</div>
<div class="wipe" aria-hidden="true"></div>
<a class="skip" href="#content">Skip to main content</a>`;

const header = (cur) => `
<header class="hdr">
  <div class="wrap hdr__in">
    <a class="brand" href="index.html" aria-label="TyrePlace home">
      <img src="assets/img/logo.png" alt="" width="46" height="46">
      <span>Tyre<b>Place</b></span>
    </a>
    <nav class="nav" aria-label="Main">
      ${NAV.map(([h, l]) => `<a href="${h}"${h === cur ? ' aria-current="page"' : ''}>${l}</a>`).join('\n      ')}
    </nav>
    <div class="hdr__cta"><a class="btn" href="${TEL_HREF}">${phone}${TEL}</a></div>
    <button class="burger" aria-label="Open menu" aria-expanded="false" aria-controls="menu"><i></i><i></i></button>
  </div>
</header>
<div class="menu" id="menu">
  <nav aria-label="Mobile">
    <ol>
      ${NAV.map(([h, l]) => `<li><a class="display" href="${h}">${l}</a></li>`).join('\n      ')}
    </ol>
  </nav>
  <div class="menu__foot code">
    <span class="open-dot" data-open>Open 7 days</span>
    <span>566 Main North Road, Gepps Cross SA 5094</span>
  </div>
</div>`;

const cta = (title = 'Need tyres<br>today?', sub = 'Get a quote or call the shop — we’re open 7 days.') => `
<section class="cta">
  ${tyre()}
  <div class="wrap cta__in">
    <div data-rv>
      <p class="code">${sub}</p>
      <h2 class="display d-4" style="margin-top:1rem">${title}</h2>
      <a class="display cta__tel" href="${TEL_HREF}">${TEL}</a>
    </div>
    <div class="btn-row" data-rv style="--i:1">
      <a class="btn" href="${TEL_HREF}">${phone}Call the shop</a>
      <a class="btn btn--ghost" href="contact.html">Request a quote${arrow}</a>
    </div>
  </div>
</section>`;

const footer = () => `
<footer class="ftr">
  <div class="wrap">
    <div class="ftr__grid">
      <div>
        <a class="brand" href="index.html"><img src="assets/img/logo.png" alt="" width="46" height="46" loading="lazy"><span>Tyre<b>Place</b></span></a>
        <p class="muted" style="margin-top:1.25rem;max-width:30ch">New and quality used tyres, free fitting and balancing, and honest local advice in Gepps Cross, Adelaide.</p>
      </div>
      <div>
        <h2 class="code">Shop</h2>
        <ul>${NAV.slice(0, 4).map(([h, l]) => `<li><a href="${h}">${l}</a></li>`).join('')}</ul>
      </div>
      <div>
        <h2 class="code">Company</h2>
        <ul>${NAV.slice(4).map(([h, l]) => `<li><a href="${h}">${l}</a></li>`).join('')}<li><a href="${FB}" rel="noopener">Facebook</a></li></ul>
      </div>
      <div>
        <h2 class="code">Visit</h2>
        <p><a href="${MAPS}" rel="noopener">566 Main North Road,<br>Gepps Cross SA 5094</a></p>
        <p class="muted" style="margin-top:.5rem">Mon–Fri 8am–5pm<br>Sat–Sun 8am–4pm</p>
        <p style="margin-top:.5rem"><a href="${TEL_HREF}"><strong>${TEL}</strong></a></p>
      </div>
    </div>
    <div class="display ftr__word" aria-hidden="true">Tyre<b>Place</b></div>
    <div class="ftr__base code">
      <span>© <span data-year>2026</span> TyrePlace</span>
      <span>205/55 R16 91V — Gepps Cross SA 5094</span>
    </div>
  </div>
</footer>
<div class="bar">
  <a href="${TEL_HREF}">${phone}Call now</a>
  <a href="contact.html">Get a quote${arrow}</a>
</div>
<button class="totop" type="button" aria-label="Back to top"><svg viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="27"/><circle class="totop__p" cx="30" cy="30" r="27" pathLength="100"/><path d="M30 39V22M23 28l7-7 7 7"/></svg></button>
<script src="assets/js/site.js" defer></script>
</body>
</html>`;

const lines = (arr) => arr.map((l, i) => `<span class="ln"><span style="--i:${i}">${l.o ? `<i class="it">${l.t}</i>` : l}</span></span>`).join('');

const phero = ({ crumb, h1, lede, ghost, actions }) => `
<section class="phero">
  <div class="display phero__ghost outline" aria-hidden="true">${ghost}</div>
  <div class="wrap">
    <p class="code crumb"><a href="index.html">TP</a><span>/</span><b>${crumb}</b></p>
    <h1 class="display d-4">${lines(h1)}</h1>
    <div class="phero__row">
      <p class="lede" style="max-width:44ch" data-rv>${lede}</p>
      <div class="btn-row" data-rv style="--i:1">${actions || `<a class="btn" href="${TEL_HREF}">${phone}Call ${TEL}</a><a class="btn btn--ghost" href="contact.html">Get a quote${arrow}</a>`}</div>
    </div>
  </div>
</section>`;

const post = (h) => h.replace(/(<h2 class="display[^"]*"[^>]*>)([^<]*)<br>([^<]*)<\/h2>/g, '$1$2<br><i class="it">$3</i></h2>');
const page = (file, title, desc, cur, main, ctaArgs = []) =>
  writeFileSync(join(out, file), post(`${head(title, desc)}${header(cur)}\n<main id="content">${main}\n${cta(...ctaArgs)}\n</main>${footer()}\n`));

/* ───────── components ───────── */
const tyre = () => {
  const r = 362;
  return `
<div class="tyre" aria-hidden="true">
  <svg viewBox="0 0 1000 1000">
    <defs>
      <clipPath id="rim"><circle cx="500" cy="500" r="286"/></clipPath>
      <path id="arc" d="M500 500m-${r} 0a${r} ${r} 0 1 1 ${r * 2} 0a${r} ${r} 0 1 1-${r * 2} 0"/>
      <radialGradient id="rub" r="0.5"><stop offset="0.58" stop-color="#08080a"/><stop offset="0.8" stop-color="#1a1c1f"/><stop offset="0.95" stop-color="#101113"/><stop offset="1" stop-color="#050506"/></radialGradient>
    </defs>
    <g class="tyre__spin">
      <circle cx="500" cy="500" r="497" fill="#060607"/>
      <circle cx="500" cy="500" r="487" fill="none" stroke="#1c1e21" stroke-width="20" stroke-dasharray="17 9"/>
      <circle cx="500" cy="500" r="474" fill="url(#rub)"/>
      <circle cx="500" cy="500" r="452" fill="none" stroke="#2b2e33" stroke-width="1.5"/>
      <circle cx="500" cy="500" r="444" fill="none" stroke="#2b2e33" stroke-width="5" stroke-dasharray="2 9"/>
      <circle cx="500" cy="500" r="338" fill="none" stroke="#2b2e33" stroke-width="1.5"/>
      <text transform="rotate(78 500 500)" font-size="72" fill="#3b3f45" textLength="${Math.round(2 * Math.PI * r) - 24}" lengthAdjust="spacing"><textPath href="#arc" textLength="${Math.round(2 * Math.PI * r) - 24}" lengthAdjust="spacing"><tspan fill="#f5821f">TyrePlace</tspan> • 205/55 R16 91V • <tspan fill="#d8d3ca">Gepps Cross</tspan> • Free fitting •</textPath></text>
      <image href="assets/img/7307.webp" x="-146" y="88" width="1290" height="860" clip-path="url(#rim)" preserveAspectRatio="xMidYMid slice"/>
      <circle cx="500" cy="500" r="290" fill="none" stroke="#050506" stroke-width="12"/>
    </g>
  </svg>
</div>`;
};

const opts = (a, sel) => a.map((v) => `<option${v === sel ? ' selected' : ''}>${v}</option>`).join('');
const range = (a, b, s = 1) => Array.from({ length: Math.floor((b - a) / s) + 1 }, (_, i) => a + i * s);
const result = (txt = '') => `
        <div class="result" hidden aria-live="polite">
          <span class="code decode__k">Your search</span>
          <strong>${txt}</strong>
          <p class="muted">Stock changes daily. Call for today’s price and availability, or send it through and we’ll come back with a quote.</p>
          <div class="btn-row"><a class="btn" href="${TEL_HREF}">${phone}${TEL}</a><a class="btn btn--ghost" href="contact.html">Request a quote${arrow}</a></div>
        </div>`;
const seg = (key, val, label) => `
          <div class="seg" data-seg="${key}">
            <button class="seg__step" type="button" data-d="1" aria-label="Increase ${label}">${chev('up')}</button>
            <button class="seg__val" type="button" aria-label="${label}: explain">${val}</button>
            <button class="seg__step" type="button" data-d="-1" aria-label="Decrease ${label}">${chev('down')}</button>
          </div>`;

const finder = () => `
<div class="finder" id="finder" data-rv>
  <div class="tabs" role="tablist" aria-label="Find tyres">
    ${[['size', 'Tyre size'], ['rego', 'Rego'], ['vehicle', 'Vehicle'], ['brand', 'Brand']]
      .map(([k, l], i) => `<button role="tab" id="t-${k}" aria-controls="p-${k}" aria-selected="${i === 0}" tabindex="${i === 0 ? 0 : -1}"><span class="code">0${i + 1}</span>${l}</button>`)
      .join('\n    ')}
  </div>

  <div class="panel" id="p-size" role="tabpanel" aria-labelledby="t-size">
    <div class="panel__grid">
      <div>
        <p class="code muted" style="margin-bottom:1rem">It’s printed on your tyre. Tap a number to decode it, use the arrows to match yours.</p>
        <div class="sidewall">${seg('width', 205, 'Width')}
          <span class="seg__sep" aria-hidden="true">/</span>${seg('profile', 55, 'Profile')}
          <div class="seg seg--static" data-seg="r"><span class="seg__step"></span><button class="seg__val" type="button" aria-label="Construction: explain">R</button><span class="seg__step"></span></div>${seg('rim', 16, 'Rim')}
          <div class="seg seg--static" data-seg="load"><span class="seg__step"></span><button class="seg__val" type="button" style="color:var(--mute-l)" aria-label="Load and speed: explain">91V</button><span class="seg__step"></span></div>
        </div>
        <div class="decode" aria-live="polite">
          <span class="code decode__k"></span>
          <span class="decode__t"></span>
          <p class="decode__d"></p>
        </div>
      </div>
      <div class="panel__side">
        <button class="btn" type="button" data-size-go>Search <span data-size>205/55 R16</span>${arrow}</button>
        <div class="result" data-size-out hidden aria-live="polite">
          <span class="code decode__k">Your size</span>
          <strong data-size>205/55 R16</strong>
          <p class="muted">Stock changes daily. Call for today’s price and availability in this size, or send it through and we’ll come back with a quote.</p>
          <div class="btn-row"><a class="btn" href="${TEL_HREF}">${phone}${TEL}</a><a class="btn btn--ghost" href="contact.html">Request a quote${arrow}</a></div>
        </div>
        <p class="muted" style="font-size:.95rem">Not sure what you need? Call <a class="link" href="${TEL_HREF}">${TEL}</a> and we’ll help.</p>
      </div>
    </div>
  </div>

  <div class="panel" id="p-rego" role="tabpanel" aria-labelledby="t-rego" hidden>
    <form data-finder class="panel__grid" novalidate>
      <div>
        <p class="code muted" style="margin-bottom:1.25rem">Find tyres by your registration — quick and easy. Covers all Australian states.</p>
        <div class="plate">
          <label class="field"><span>State</span><select name="state">${opts(['SA', 'VIC', 'NSW', 'QLD', 'WA', 'TAS', 'NT', 'ACT'], 'SA')}</select></label>
          <label class="plate__in"><em>South Australia</em><span class="sr">Registration</span><input name="rego" maxlength="7" placeholder="S123ABC" autocomplete="off" required></label>
        </div>
      </div>
      <div class="panel__side">
        <button class="btn" type="submit">Search tyres${arrow}</button>${result()}
        <p class="muted" style="font-size:.95rem">Enter your registration to identify your vehicle.</p>
      </div>
    </form>
  </div>

  <div class="panel" id="p-vehicle" role="tabpanel" aria-labelledby="t-vehicle" hidden>
    <form data-finder class="panel__grid" novalidate>
      <div class="fields fields--3">
        <label class="field"><span>Year</span><select name="year"><option value="">Select year</option>${opts(range(1990, 2027).reverse())}</select></label>
        <label class="field"><span>Make</span><input name="make" placeholder="e.g. Toyota" required></label>
        <label class="field"><span>Model</span><input name="model" placeholder="e.g. HiLux"></label>
      </div>
      <div class="panel__side">
        <button class="btn" type="submit">Search tyres${arrow}</button>${result()}
        <p class="muted" style="font-size:.95rem">We confirm the correct size and fitment for your vehicle before you buy.</p>
      </div>
    </form>
  </div>

  <div class="panel" id="p-brand" role="tabpanel" aria-labelledby="t-brand" hidden>
    <form data-finder class="panel__grid" novalidate>
      <div>
        <p class="code muted" style="margin-bottom:1.25rem">A sample of brands we search against — stock varies.</p>
        <div class="chips">${['Bridgestone', 'Continental', 'Dunlop', 'Goodyear', 'Hankook', 'Kumho', 'Michelin', 'Toyo'].map((b, i) => `<label><input type="radio" name="brand" value="${b}"${i === 0 ? ' checked' : ''}><span>${b}</span></label>`).join('')}</div>
      </div>
      <div class="panel__side">
        <button class="btn" type="submit">Search tyres${arrow}</button>${result()}
        <p class="muted" style="font-size:.95rem">Exact brands and patterns in stock vary. Call or ask in-store for what’s available today.</p>
      </div>
    </form>
  </div>
</div>`;

const HOURS = [['Monday', 1, '8:00am – 5:00pm'], ['Tuesday', 2, '8:00am – 5:00pm'], ['Wednesday', 3, '8:00am – 5:00pm'], ['Thursday', 4, '8:00am – 5:00pm'], ['Friday', 5, '8:00am – 5:00pm'], ['Saturday', 6, '8:00am – 4:00pm'], ['Sunday', 0, '8:00am – 4:00pm']];
const hours = () => `<ul class="hours">${HOURS.map(([d, n, h]) => `<li data-day="${n}"><span>${d}</span><span>${h}</span></li>`).join('')}</ul>`;

const pills = (items) => `<div class="pills" data-rv>${items.map(([h, l]) => `<a href="${h}">${l}${arrow}</a>`).join('')}</div>`;
const localPills = () => pills(LOCAL.map((p) => [p.file, p.name]));

const explore = (light = false) => `
<section class="section${light ? ' light' : ''}">
  <div class="wrap">
    <div class="sec-head">
      <div data-rv><p class="code eyebrow">Tyre services in Gepps Cross</p><h2 class="display d-3">Explore our local<br>tyre services</h2></div>
    </div>
    ${localPills()}
  </div>
</section>`;

/* ───────── HOME ───────── */
const GAL = [
  ['7312', 'TyrePlace shopfront in Gepps Cross', 'Shopfront'],
  ['7307', 'Alloy wheel at TyrePlace', 'Alloys'],
  ['7309', 'TyrePlace staff fitting a tyre in the workshop', 'Fitting bay'],
  ['7302', 'Wheels in stock at TyrePlace', 'Wheel stock'],
  ['7301', 'Tyre racks inside the TyrePlace workshop', 'The racks'],
  ['7308', 'TyrePlace staff working on wheels', 'On the tools'],
  ['7299', 'Tyre tread close-up at TyrePlace', 'Tread'],
  ['7292', 'TyrePlace tyre shop interior', 'Workshop floor'],
];

page(
  'index.html',
  'TyrePlace | Quality Tyres & Honest Advice — Gepps Cross, Adelaide',
  'New and quality used tyres in Gepps Cross, Adelaide. Free fitting and balancing on every tyre we supply. Honest advice, open 7 days.',
  'index.html',
  `
<section class="hero">
  <div class="hero__bg">${img('7305', 'Machined alloy wheel on the TyrePlace workshop floor', { sizes: '100vw', eager: true })}</div>
  <div class="badge" aria-hidden="true">
    <svg viewBox="0 0 200 200"><defs><path id="bd" d="M100 100m-76 0a76 76 0 1 1 152 0a76 76 0 1 1-152 0"/></defs><text><textPath href="#bd" textLength="466">Free fitting • Free balancing • Every tyre •</textPath></text></svg>
    <b class="display">$0</b>
  </div>
  <div class="wrap hero__in">
    <div class="hero__top" data-rv>
      <p class="code"><span class="open-dot" data-open>Open 7 days</span></p>
      <p class="code hero__loc">566 Main North Rd — Gepps Cross, Adelaide</p>
    </div>
    <h1 class="display hero__h">${lines(['Find the', 'right tyres', { t: 'for your car.', o: 1 }])}</h1>
    <div class="hero__row">
      <p class="lede" data-rv style="--i:3">New &amp; quality used tyres. Free fitting &amp; balancing on every tyre we supply. Honest advice from local experts.</p>
      <a class="rating" href="${REVIEWS}" rel="noopener" data-rv style="--i:4" data-cur="Read">
        <strong class="display">5.0</strong>
        <span><span class="stars" role="img" aria-label="Rated 5.0 out of 5">${star.repeat(5)}</span><span class="code">1,043 Google reviews</span></span>
      </a>
    </div>
    <form class="quick" data-quick data-rv style="--i:5" novalidate>
      <div class="quick__lab"><span class="code">Tyre finder</span><strong>What’s on your sidewall?</strong></div>
      <div class="quick__sel">
        <label><span>Width</span><select name="width">${opts(range(145, 335, 10), 205)}</select></label><i>/</i>
        <label><span>Profile</span><select name="profile">${opts(range(25, 85, 5), 55)}</select></label><i>R</i>
        <label><span>Rim</span><select name="rim">${opts(range(13, 22), 16)}</select></label>
      </div>
      <button class="btn" type="submit">Find my tyres${arrow}</button>
      <div class="quick__pop">
        <span class="code">Popular sizes</span>
        ${[[205, 55, 16], [195, 65, 15], [215, 60, 16], [225, 65, 17], [265, 65, 17], [265, 60, 18]].map(([w, pr, r]) => `<button type="button" data-pop="${w},${pr},${r}">${w}/${pr} R${r}</button>`).join('')}
        <a href="#finder" data-tab="rego">or search by rego${arrow}</a>
      </div>
    </form>
  </div>
</section>

<div class="marquee" aria-hidden="true">
  ${[0, 1].map(() => `<div class="marquee__track">${['New tyres', 'Quality used tyres', 'Free fitting & balancing', 'Honest advice', 'Quick turnaround', 'Open 7 days'].map((t) => `<span>${t.replace('&', '&amp;')}</span><i></i>`).join('')}</div>`).join('')}
</div>

<section class="section light intro">
  <div class="wrap">
    <p class="code eyebrow" data-rv>Local &amp; independent — Gepps Cross</p>
    <p class="manifesto" data-words>We’re a local, independent tyre shop that treats every customer like a neighbour — <i class="it">because most of them are.</i></p>
    <ul class="stats" data-rv>
      <li><strong class="display" data-count="7">7</strong><span class="code">Days a week</span><p>Weekdays and weekends alike.</p></li>
      <li><strong class="display">$0</strong><span class="code">Fitting &amp; balancing</span><p>Included on every tyre we supply.</p></li>
      <li><strong class="display">13–22″</strong><span class="code">Tyre sizes</span><p>Cars, SUVs, 4WDs, vans, light commercials.</p></li>
      <li><strong class="display" data-count="5.0">5.0</strong><span class="code">Google rating</span><p>From 1,043 reviews.</p></li>
    </ul>
  </div>
</section>

<section class="hs" data-hs>
  <div class="hs__sticky">
    <div class="wrap hs__head">
      <div data-rv><p class="code eyebrow">Our services</p><h2 class="display d-4">Everything your<br>vehicle needs</h2></div>
      <div class="hs__side" data-rv style="--i:1">
        <p class="muted">Quality tyres and expert service, all under one roof in Gepps Cross.</p>
        <p class="code hs__count"><b data-hs-n>01</b> / 0${LOCAL.length}</p>
      </div>
    </div>
    <div class="hs__track">
      ${LOCAL.map((x, i) => `<a class="card" href="${x.file}" data-cur="Open">
        <div class="card__ph">${img(x.img, x.alt, { sizes: '(min-width: 900px) 30vw, 78vw' })}<span class="code card__n">0${i + 1}</span></div>
        <div class="card__meta"><h3 class="display">${x.name}</h3><p>${x.short}</p><span class="card__go">${arrow}</span></div>
      </a>`).join('\n      ')}
      <a class="card card--end" href="services.html" data-cur="Go">
        <div><span class="code">07</span><h3 class="display">All<br><i class="it">services</i></h3></div>
        <span class="card__go">${arrow}</span>
      </a>
    </div>
    <div class="wrap"><div class="hs__prog"><i></i></div></div>
  </div>
</section>

<section class="section light">
  <div class="wrap">
    <div class="sec-head">
      <div data-rv><p class="code eyebrow">Tyre finder</p><h2 class="display d-4">Read your<br>sidewall.</h2></div>
      <p class="muted" data-rv style="--i:1">Search by tyre size, rego, vehicle or brand to see what suits your car — then call for today’s price and availability.</p>
    </div>
    ${finder()}
  </div>
</section>

<section class="bleed" data-bleed>
  <div class="bleed__ph">${img('7308', 'TyrePlace staff fitting and balancing tyres in the Gepps Cross workshop', { sizes: '100vw' })}</div>
  <div class="wrap bleed__txt">
    <p class="code" data-rv>Included on every tyre we supply</p>
    <h2 class="display d-5">Free fitting<br>&amp; balancing.</h2>
    <div class="bleed__row" data-rv>
      <p class="lede">Sizes 13″ to 22″ for cars, SUVs, 4WDs, vans and light commercials — fitted and balanced in our workshop, no exceptions.</p>
      <a class="btn" href="contact.html">Get a quote${arrow}</a>
    </div>
  </div>
</section>

<section class="section light">
  <div class="wrap">
    <div class="why">
      <div class="why__label" data-rv>
        <p class="code eyebrow" style="margin-bottom:2rem">Why TyrePlace</p>
        <div class="label">
          <div class="label__top"><strong>TyrePlace</strong><span class="code">Shop label</span></div>
          <div class="label__body">
            ${[['Open 7 days', '7/7'], ['Free fitting &amp; balancing', '$0'], ['Tyres 13″ to 22″', '13–22″'], ['Honest advice', 'No upsell'], ['Fast service', 'Quick']].map(([a, b]) => `<div class="grade"><div class="grade__bar">${a}</div><span class="grade__v">${b}</span></div>`).join('\n            ')}
          </div>
          <div class="label__foot code"><span>Local Gepps Cross tyre shop</span><span>SA 5094</span></div>
        </div>
      </div>
      <div class="why__text">
        <h2 class="display d-3" data-rv>More than just<br>a tyre shop</h2>
        <ul class="facts" data-rv>
          <li><strong>Open 7 days</strong><span>Here when you need us, weekdays and weekends alike.</span></li>
          <li><strong>Free fitting &amp; balancing</strong><span>Included on every tyre we sell — no exceptions.</span></li>
          <li><strong>New &amp; used options</strong><span>Tyres to match your budget, not just the premium shelf.</span></li>
          <li><strong>Straight answers</strong><span>We’ll tell you what you need — and what you don’t.</span></li>
        </ul>
        <div data-rv><a class="link" href="about.html">About TyrePlace ${arrow.replace('<svg', '<svg width="16" height="16"')}</a></div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="sec-head">
      <div data-rv><p class="code eyebrow">Tyres for every vehicle</p><h2 class="display d-3">Whatever<br>you drive</h2></div>
    </div>
    <div class="vehicles display" data-rv>
      ${['Cars', 'SUVs', '4WDs', 'Vans', 'Light commercials'].map((v, i) => `<a href="tyres.html">${v}<sup>0${i + 1}</sup></a>`).join('\n      ')}
    </div>
    <div class="brands">
      <div data-rv><h3 class="display d-2">Tyre brands<br>we work with</h3><p class="muted" style="margin-top:1rem;max-width:36ch">A sample of brands we search against — exact brands and patterns in stock vary. Call or ask in-store for what’s available today.</p></div>
      <ul data-rv style="--i:1">${['Bridgestone', 'Michelin', 'Continental', 'Goodyear', 'Dunlop', 'Toyo', 'Hankook', 'Kumho'].map((b) => `<li>${b}</li>`).join('')}</ul>
    </div>
  </div>
</section>

<section class="section" style="background:var(--ink-2)">
  <div class="wrap reviews">
    <div class="display score" data-rv aria-hidden="true" data-count="5.0">5.0</div>
    <div class="reviews__txt">
      <p class="code eyebrow" data-rv>Customer reviews</p>
      <div class="stars" data-rv role="img" aria-label="Rated 5.0 out of 5">${star.repeat(5)}</div>
      <h2 class="display d-3" data-rv>Trusted by<br>local drivers</h2>
      <p class="muted" data-rv style="max-width:44ch">Rated 5.0 from 1,043 reviews on Google. We don’t reproduce review quotes here — read them where they were written.</p>
      <div data-rv><a class="btn btn--ghost" href="${REVIEWS}" rel="noopener">See our reviews on Google${arrow}</a></div>
    </div>
  </div>
</section>

<section class="section light" style="padding-inline:0">
  <div class="wrap">
    <div class="sec-head">
      <div data-rv><p class="code eyebrow">Our workshop</p><h2 class="display d-4">Take a look<br>inside</h2></div>
      <div data-rv style="--i:1;display:flex;justify-content:space-between;align-items:center;gap:1rem">
        <p class="muted">Real photos from the TyrePlace workshop.</p>
        <div class="gal-nav"><button type="button" data-gal="-1" aria-label="Previous photo">${arrow.replace('M2 9h13M10 4l5 5-5 5', 'M16 9H3M8 4L3 9l5 5')}</button><button type="button" data-gal="1" aria-label="Next photo">${arrow}</button></div>
      </div>
    </div>
  </div>
  <div class="gal" tabindex="0" aria-label="Workshop photos" data-cur="Drag">
    ${GAL.map(([n, alt, cap], i) => `<figure><div class="ph" data-ph>${img(n, alt, { sizes: '(min-width: 900px) 720px, 82vw' })}</div><figcaption class="code"><span>${cap}</span><span>0${i + 1} / 0${GAL.length}</span></figcaption></figure>`).join('\n    ')}
  </div>
  <div class="wrap" style="margin-top:2.5rem" data-rv><a class="link" href="workshop.html">See the full workshop gallery ${arrow.replace('<svg', '<svg width="16" height="16"')}</a></div>
</section>

<section class="section light faq">
  <div class="wrap split">
    <div data-rv><p class="code eyebrow" style="margin-bottom:1.25rem">Good to know</p><h2 class="display d-3">Straight<br>answers</h2><p class="muted" style="margin-top:1.5rem;max-width:32ch">Something else? Call <a class="link" href="${TEL_HREF}">${TEL}</a> and ask — we’ll tell you what you need, and what you don’t.</p></div>
    <div class="qa" data-rv style="--i:1">
      <details open><summary><span class="code">01</span><span class="qa__q">Is fitting really free?</span><i aria-hidden="true"></i></summary><p>Yes. Fitting and wheel balancing are free on every tyre we supply — no exceptions.</p></details>
      <details><summary><span class="code">02</span><span class="qa__q">What tyre sizes do you supply?</span><i aria-hidden="true"></i></summary><p>Sizes 13″ to 22″, for cars, SUVs, 4WDs, vans and light commercials.</p></details>
      <details><summary><span class="code">03</span><span class="qa__q">Do you sell used tyres?</span><i aria-hidden="true"></i></summary><p>Yes. We stock quality used tyres that are carefully inspected before they go on your car — a practical option when you want to keep costs down.</p></details>
      <details><summary><span class="code">04</span><span class="qa__q">How do I get a price?</span><i aria-hidden="true"></i></summary><p>Stock changes daily, so call the shop for today’s price and availability, or send a quote enquiry and we’ll come back to you.</p></details>
      <details><summary><span class="code">05</span><span class="qa__q">Are you open on weekends?</span><i aria-hidden="true"></i></summary><p>We’re open 7 days: Monday to Friday 8am–5pm, Saturday and Sunday 8am–4pm.</p></details>
      <details><summary><span class="code">06</span><span class="qa__q">Can you source wheels?</span><i aria-hidden="true"></i></summary><p>We don’t carry a fixed wheel catalogue on the floor, but we can source wheels to suit your vehicle and style, or fit wheels you already have.</p></details>
    </div>
  </div>
</section>

<section class="section" id="visit">
  <div class="wrap">
    <div class="visit">
      <div class="visit__ph" data-ph>${img('7312', 'The red TyrePlace shopfront on Main North Road, Gepps Cross', { sizes: '(min-width: 1000px) 58vw, 92vw' })}<span class="pin code">566 Main North Road</span></div>
      <div class="visit__info">
        <div data-rv>
          <p class="code eyebrow" style="margin-bottom:1.25rem">Visit or call us</p>
          <h2 class="display addr">Find us in<br>Gepps Cross</h2>
          <p class="muted" style="margin-top:1rem">566 Main North Road, Gepps Cross SA 5094</p>
          <p class="code" style="margin-top:.75rem"><span class="open-dot" data-open>Open 7 days</span></p>
        </div>
        <div data-rv>${hours()}</div>
        <div class="btn-row" data-rv><a class="btn" href="${TEL_HREF}">${phone}Call now</a><a class="btn btn--ghost" href="${MAPS}" rel="noopener">Get directions${arrow}</a></div>
      </div>
    </div>
  </div>
</section>`
);

/* ───────── TYRES ───────── */
page(
  'tyres.html',
  'Tyres | TyrePlace — Gepps Cross, Adelaide',
  'Find tyres by vehicle, tyre size, rego or brand at TyrePlace, Gepps Cross. Free fitting and wheel balancing on every tyre. Open 7 days.',
  'tyres.html',
  `${phero({ crumb: 'Tyres', ghost: '205/55', h1: ['Find the', 'right tyres', { t: 'for your car', o: 1 }], lede: 'Search by rego, vehicle, tyre size or brand to see real compatible options — then call for today’s price and availability. Brands and patterns in stock vary.' })}
<section class="section light" style="padding-top:clamp(3rem,6vw,5rem)">
  <div class="wrap">${finder()}</div>
</section>
<section class="section">
  <div class="wrap">
    <div class="sec-head"><div data-rv><p class="code eyebrow">How it works</p><h2 class="display d-3">Find your tyres<br>in three steps</h2></div></div>
    <ol class="steps" data-rv>
      <li><h3 class="display">Find your vehicle or tyre size</h3><p>Use the finder above — search by rego, vehicle, or tyre size.</p></li>
      <li><h3 class="display">Confirm the right fitment</h3><p>We confirm the correct size and fitment for your vehicle before you buy.</p></li>
      <li><h3 class="display">Call for availability &amp; pricing</h3><p>Call TyrePlace to check current stock and get today’s price.</p></li>
    </ol>
  </div>
</section>
<section class="section light">
  <div class="wrap">
    <div class="sec-head"><div data-rv><p class="code eyebrow">Tyres at TyrePlace</p><h2 class="display d-3">New, used, fitted &amp;<br>matched to your car</h2></div></div>
    <div class="rows" data-stagger>
      ${[LOCAL[0], LOCAL[1], LOCAL[2]].map((s, i) => `<a class="row" href="${s.file}" data-peek="${s.k}" data-rv><span class="code row__n">0${i + 1}</span><h3 class="display row__t">${s.name}</h3><p class="row__d">${s.lede}</p><span class="row__img">${img(s.img, '', { sizes: '80px' })}</span><span class="row__go">${arrow}</span></a>`).join('\n      ')}
      <a class="row" href="#finder" data-rv><span class="code row__n">04</span><h3 class="display row__t">Choosing by vehicle</h3><p class="row__d">Not sure what size you need? Search by vehicle for your correct OE and compatible sizes.</p><span class="row__go">${arrow}</span></a>
      <a class="row" href="#finder" data-rv><span class="code row__n">05</span><h3 class="display row__t">Choosing by tyre size</h3><p class="row__d">Already know your size? Dial it into the sidewall finder above.</p><span class="row__go">${arrow}</span></a>
    </div>
  </div>
  <div class="peek" aria-hidden="true">${LOCAL.slice(0, 3).map((s) => `<img data-k="${s.k}" src="assets/img/${s.img}-800.webp" alt="" loading="lazy">`).join('')}</div>
</section>
${explore()}`,
  ['Not sure what<br>you need?', 'Call the shop and describe the issue — we’ll point you in the right direction.']
);

/* ───────── SERVICES ───────── */
const SVC = [
  ['New Tyres', 'Quality new tyres for cars, SUVs, 4WDs, vans and light commercials, sizes 13″ to 22″.', '7302', 'New wheels and tyres in stock at TyrePlace', 'new-tyres.html'],
  ['Used Tyres', 'Quality used tyres, checked and fitted properly — a practical option when you want to keep costs down.', '7294', 'Used tyre tread at TyrePlace', 'used-tyres.html'],
  ['Tyre Fitting', 'Free fitting on every tyre we supply, sizes 13″ to 22″, for cars, SUVs, 4WDs, vans and light commercials.', '7309', 'TyrePlace technician fitting a tyre', 'tyre-fitting.html'],
  ['Puncture Repairs', 'Safe, proper puncture repairs to get you back on the road quickly — no shortcuts.', '7299', 'Tyre tread close-up at TyrePlace', 'puncture-repairs.html'],
  ['Wheel Balancing', 'Free wheel balancing with every tyre fitted, for a smoother, more comfortable ride.', '7306', 'Alloy wheel at TyrePlace, ready for balancing', 'wheel-balancing.html'],
  ['Wheel Alignment', 'Proper wheel alignment to keep your car tracking straight and your tyres wearing evenly.', '7308', 'TyrePlace staff working on wheels', 'wheel-alignment.html'],
  ['Wheels &amp; Packages', 'Source wheels to suit your vehicle, or a full wheel and tyre package, fitted and balanced.', '7304', 'Alloy wheel at TyrePlace', 'wheels.html'],
];
page(
  'services.html',
  'Services | TyrePlace — Gepps Cross, Adelaide',
  'Tyre fitting, wheel balancing, wheel alignment and puncture repairs at TyrePlace, Gepps Cross. Free fitting and balancing, open 7 days.',
  'services.html',
  `${phero({ crumb: 'Services', ghost: '01—07', h1: ['Everything your', 'car needs,', { t: 'in one visit', o: 1 }], lede: 'New and used tyres, tyre fitting, wheel balancing, puncture repairs, wheel alignment, and wheels or wheel &amp; tyre packages — everything covered in one visit.' })}
<section class="section light" style="padding-top:0">
  <div class="wrap">
    <h2 class="sr">Full service list</h2>
    ${SVC.map(([n, d, i, alt, href], x) => `<article class="svc">
      <div class="svc__ph" data-ph>${img(i, alt)}</div>
      <div class="svc__txt" data-rv>
        <span class="code svc__n">0${x + 1} / 07</span>
        <h2 class="display">${n}</h2>
        <p>${d}</p>
        <div class="btn-row"><a class="btn" href="${TEL_HREF}">${phone}Call now</a><a class="btn btn--ghost" href="${href}">${href === 'wheels.html' ? 'View wheels' : 'Details'}${arrow}</a></div>
      </div>
    </article>`).join('\n    ')}
  </div>
</section>
${explore()}`,
  ['Not sure what<br>your car needs?', 'Call the shop and describe the issue — we’ll point you in the right direction.']
);

/* ───────── WHEELS ───────── */
page(
  'wheels.html',
  'Wheels | TyrePlace — Gepps Cross, Adelaide',
  'Wheel sourcing and fitting at TyrePlace, Gepps Cross. Tell us your vehicle and style, we’ll source options and quote, with free fitting and balancing.',
  'wheels.html',
  `${phero({ crumb: 'Wheels', ghost: '20×9', h1: ['Wheels sourced', { t: 'and fitted right', o: 1 }], lede: 'We don’t carry a fixed wheel catalogue on the floor, but we can source wheels to suit your vehicle and style, or fit wheels you already have. Free fitting and balancing applies once your wheels are ready to go on.' })}
<section class="section" style="padding-top:0">
  <div class="wrap"><div class="trio">
    <div class="ph" data-ph>${img('7305', 'Alloy wheel fitted at TyrePlace')}</div>
    <div class="ph" data-ph>${img('7307', 'Alloy wheel detail at TyrePlace')}</div>
    <div class="ph" data-ph>${img('7306', 'Alloy wheel close-up at TyrePlace')}</div>
  </div></div>
</section>
<section class="section light">
  <div class="wrap">
    <div class="sec-head"><div data-rv><p class="code eyebrow">How wheel enquiries work</p><h2 class="display d-3">Three steps to<br>new wheels</h2></div></div>
    <ol class="steps" data-rv>
      <li><h3 class="display">Tell us what you’re after</h3><p>Your vehicle, the look you want, and your budget — call, or send an enquiry.</p></li>
      <li><h3 class="display">We source options &amp; quote</h3><p>We’ll find suitable wheels and give you a straight, honest quote.</p></li>
      <li><h3 class="display">Free fitting &amp; balancing</h3><p>Once you’re happy, we fit and balance your new wheels — free, as always.</p></li>
    </ol>
  </div>
</section>
<section class="section">
  <div class="wrap split">
    <div data-rv><p class="code eyebrow" style="margin-bottom:1.25rem">Fitment matters</p><h2 class="display d-3">Right wheels,<br>right fit</h2></div>
    <div class="prose" data-rv style="--i:1">
      <p>Wheels need to match your vehicle’s bolt pattern, offset and size to fit safely and correctly. We check fitment against your specific vehicle before we source or fit anything — so what you get is guaranteed to fit, not just guaranteed to look right.</p>
      <p class="muted">While you’re here: new wheels ride best with a proper balance — free with every tyre fitted. Wheel alignment is also available to keep everything tracking straight.</p>
      <div><a class="btn btn--ghost" href="services.html">View all services${arrow}</a></div>
    </div>
  </div>
</section>`,
  ['Need help<br>choosing wheels?', 'Get in touch and we’ll help you find the right fit.']
);

/* ───────── ABOUT ───────── */
page(
  'about.html',
  'About | TyrePlace — Gepps Cross, Adelaide',
  'TyrePlace is a local, independent tyre shop in Gepps Cross, Adelaide. Quality tyres, honest advice, ready to fit — 7 days a week.',
  'about.html',
  `${phero({ crumb: 'About', ghost: 'SA 5094', h1: ['A local,', 'independent', { t: 'tyre shop', o: 1 }], lede: 'TyrePlace is based in Gepps Cross, Adelaide. We supply quality new and used tyres for cars, SUVs, 4WDs, vans and light commercials, with free fitting and wheel balancing on everything we sell.' })}
<section class="section" style="padding-top:0">
  <div class="wrap">
    <ul class="bignums" data-rv>
      <li><strong>7</strong><span class="code muted">Days a week</span></li>
      <li><strong>Free</strong><span class="code muted">Fitting &amp; balancing</span></li>
      <li><strong>13–22″</strong><span class="code muted">Tyre sizes supplied</span></li>
      <li><strong>Local</strong><span class="code muted">Gepps Cross, Adelaide</span></li>
    </ul>
  </div>
</section>
<section class="section light">
  <div class="wrap">
    <div class="split" style="margin-bottom:clamp(3rem,7vw,6rem)">
      <div data-rv><p class="code eyebrow" style="margin-bottom:1.25rem">Why choose TyrePlace</p><h2 class="display d-3">A straight&shy;forward local tyre shop</h2></div>
      <p class="statement" data-rv style="--i:1">No pressure, no upsell — just straight answers, a quick turnaround, and <em>tyres to suit the budget you have.</em></p>
    </div>
    <ul class="facts" data-rv>
      <li><strong>Open 7 days</strong><span>We’re here when you need us, weekdays and weekends alike.</span></li>
      <li><strong>Free fitting &amp; balancing</strong><span>Included on every tyre we sell — no exceptions, no upsell.</span></li>
      <li><strong>New &amp; used options</strong><span>Quality tyres to match your budget, not just the premium shelf.</span></li>
      <li><strong>No pressure, straight answers</strong><span>We’ll tell you what you need — and what you don’t.</span></li>
    </ul>
  </div>
</section>
<section class="section">
  <div class="wrap"><div class="trio">
    <div class="ph" data-ph>${img('7291', 'TyrePlace workshop, Gepps Cross')}</div>
    <div class="ph" data-ph>${img('7301', 'Tyre and wheel racks inside the TyrePlace workshop')}</div>
    <div class="ph" data-ph>${img('7299', 'Tyre tread close-up at TyrePlace')}</div>
  </div></div>
</section>`,
  ['Come and<br>see us', '566 Main North Road, Gepps Cross SA 5094 — open 7 days.']
);

/* ───────── WORKSHOP ───────── */
const WORK = [['7312', 'TyrePlace shopfront in Gepps Cross', 'Shopfront'], ['7307', 'Alloy wheel at TyrePlace', 'Alloys'], ['7302', 'Tyres and wheels in stock at TyrePlace', 'Wheel stock'], ['7305', 'Alloy wheel in the TyrePlace workshop', 'Machined face'], ['7301', 'Tyre fitting area at TyrePlace', 'The racks'], ['7308', 'TyrePlace staff in the workshop', 'On the tools'], ['7299', 'Tyre tread at TyrePlace', 'Tread'], ['7309', 'Tyres and wheels at TyrePlace', 'Fitting bay'], ['7292', 'TyrePlace tyre shop interior', 'Workshop floor']];
page(
  'workshop.html',
  'Our Workshop | TyrePlace — Gepps Cross, Adelaide',
  'A look inside the TyrePlace workshop, tyre stock and fitting area at 566 Main North Road, Gepps Cross.',
  'workshop.html',
  `${phero({ crumb: 'Workshop', ghost: 'Inside', h1: ['Our workshop', { t: '&amp; tyre shop', o: 1 }], lede: 'A look inside our Gepps Cross workshop, tyre stock and fitting area at 566 Main North Road.' })}
<section class="section" style="padding-top:0">
  <div class="wrap"><div class="masonry">
    ${WORK.map(([n, alt, cap]) => `<figure data-ph>${img(n, alt, { sizes: '(min-width: 1100px) 33vw, (min-width: 640px) 50vw, 92vw' })}<figcaption class="code">${cap}</figcaption></figure>`).join('\n    ')}
  </div></div>
</section>`,
  ['Visit TyrePlace<br>in Gepps Cross', 'New and quality used tyres, free fitting and balancing on tyres we supply, and honest local advice.']
);

/* ───────── SPECIALS ───────── */
page(
  'specials.html',
  'Specials | TyrePlace — Gepps Cross, Adelaide',
  'Current tyre and service specials at TyrePlace, Gepps Cross. Call or visit for today’s best price.',
  'specials.html',
  `${phero({ crumb: 'Specials', ghost: 'Today', h1: ['Today’s', { t: 'best price', o: 1 }], lede: 'Tyre stock and pricing change regularly. Call us for today’s best price on new tyres, quality used tyres, fitting and wheel services.' })}
<section class="section light">
  <div class="wrap">
    <div class="notice" data-rv>
      <p class="code" style="color:var(--orange-ink);margin-top:.75rem">Current tyre deals</p>
      <p class="statement" style="max-width:30ch">No fixed specials are advertised right now. Call and we’ll check current stock and give you today’s best available price.</p>
      <a class="display tel" href="${TEL_HREF}">${TEL}</a>
      <p class="code muted"><span class="open-dot" data-open>Open 7 days</span></p>
    </div>
  </div>
</section>`,
  ['Call for today’s<br>specials', 'Call or visit the shop — we’re open 7 days and happy to talk pricing.']
);

/* ───────── CONTACT ───────── */
writeFileSync(
  join(out, 'contact.html'),
  post(`${head('Contact | TyrePlace — Gepps Cross, Adelaide', 'Contact TyrePlace in Gepps Cross, Adelaide. Send a quote enquiry, call 0451 526 660 or visit 566 Main North Road. Open 7 days.')}${header('contact.html')}
<main id="content">
${phero({ crumb: 'Contact', ghost: 'Quote', h1: ['Contact', { t: 'TyrePlace', o: 1 }], lede: 'Send an enquiry below, or call or visit the shop — we’re open 7 days.', actions: `<a class="btn" href="${TEL_HREF}">${phone}Call now — ${TEL}</a>` })}
<section class="section light" style="padding-top:clamp(3rem,6vw,5rem)">
  <div class="wrap contact">
    <form class="form" id="quote-form" novalidate>
      <h2 class="display d-2">Quote enquiry</h2>
      <fieldset>
        <legend class="code">01 — You</legend>
        <div class="fields fields--2">
          <label class="field"><span>First name</span><input name="first" autocomplete="given-name" required><em class="err" data-msg="Please add your first name."></em></label>
          <label class="field"><span>Last name</span><input name="last" autocomplete="family-name"></label>
          <label class="field"><span>Phone number</span><input name="phone" type="tel" inputmode="tel" autocomplete="tel" required><em class="err" data-msg="We need a number to call or text you back."></em></label>
          <label class="field"><span>Email (optional)</span><input name="email" type="email" autocomplete="email"></label>
        </div>
      </fieldset>
      <fieldset>
        <legend class="code">02 — Your vehicle</legend>
        <div class="fields fields--2">
          <label class="field"><span>Vehicle make and model</span><input name="vehicle" placeholder="e.g. Toyota HiLux" required><em class="err" data-msg="Tell us what you drive so we can check fitment."></em></label>
          <label class="field"><span>Tyre size, if known</span><input name="size" placeholder="e.g. 205/55 R16"></label>
        </div>
        <div class="field"><span>New or used tyres</span><div class="chips">${['New', 'Quality used', 'Not sure, please advise'].map((v, i) => `<label><input type="radio" name="type" value="${v}"${i === 2 ? ' checked' : ''}><span>${v}</span></label>`).join('')}</div></div>
        <div class="fields fields--2">
          <label class="field"><span>Number of tyres</span><select name="qty">${opts(['1', '2', '3', '4', '5+'], '4')}</select></label>
          <label class="field"><span>Preferred day or time</span><input name="when" placeholder="e.g. Saturday morning"></label>
        </div>
      </fieldset>
      <fieldset>
        <legend class="code">03 — How we reach you</legend>
        <div class="field"><span>Preferred contact method</span><div class="chips">${['Phone call', 'Text message', 'Email'].map((v, i) => `<label><input type="radio" name="via" value="${v}"${i === 0 ? ' checked' : ''}><span>${v}</span></label>`).join('')}</div></div>
        <label class="field"><span>Message</span><textarea name="msg" placeholder="Anything else we should know?"></textarea></label>
        <label class="check field"><input type="checkbox" name="consent" required><span style="font:inherit;letter-spacing:0;text-transform:none;color:inherit">I agree to TyrePlace contacting me about this enquiry.<em class="err" data-msg="Please tick to let us contact you." style="display:block;font-style:normal"></em></span></label>
      </fieldset>
      <div class="btn-row"><button class="btn" type="submit">Send enquiry${arrow}</button></div>
      <div class="form__ok" hidden tabindex="-1" role="status">
        <strong class="display d-2">Looks good.</strong>
        <p>This is the design preview, so nothing has been sent. On the live site this goes straight to the shop — for now, call <a class="link" href="${TEL_HREF}">${TEL}</a>.</p>
      </div>
    </form>
    <aside class="aside">
      <div data-rv><h2 class="code">Call</h2><a class="display tel" href="${TEL_HREF}">${TEL}</a><p class="code muted" style="margin-top:.75rem"><span class="open-dot" data-open>Open 7 days</span></p></div>
      <div data-rv><h2 class="code">Address</h2><p style="font-weight:700;font-size:var(--step-1);line-height:1.3">566 Main North Road,<br>Gepps Cross SA 5094</p><p style="margin-top:.75rem"><a class="link" href="${MAPS}" rel="noopener">Get directions</a></p></div>
      <div data-rv><h2 class="code">Hours</h2>${hours()}</div>
      <div data-rv><h2 class="code">Follow us</h2><a class="link" href="${FB}" rel="noopener">Facebook</a></div>
    </aside>
  </div>
</section>
<section class="section" style="padding-block:var(--gutter)">
  <div class="wrap"><div class="visit__ph wide" data-ph>${img('7312', 'The red TyrePlace shopfront on Main North Road, Gepps Cross', { sizes: '92vw' })}<span class="pin code">Find us — 566 Main North Road</span></div></div>
</section>
</main>${footer()}
`)
);

/* ───────── LOCAL SERVICE PAGES ───────── */
LOCAL.forEach((p, i) =>
  page(
    p.file,
    `${p.name} Gepps Cross | TyrePlace`,
    p.lede,
    'services.html',
    `${phero({ crumb: `Services / ${p.name}`, ghost: `0${i + 1}`, h1: [p.name.replace('Quality ', ''), { t: 'Gepps Cross', o: 1 }], lede: p.lede, actions: `<a class="btn" href="contact.html">Ask about ${p.name.replace('Quality ', '').toLowerCase()}${arrow}</a><a class="btn btn--ghost" href="${TEL_HREF}">${phone}${TEL}</a>` })}
<section class="section" style="padding-top:0">
  <div class="wrap"><div class="visit__ph wide" data-ph>${img(p.img, p.alt, { sizes: '92vw', eager: true })}</div></div>
</section>
<section class="section light">
  <div class="wrap split">
    <div data-rv><p class="code eyebrow" style="margin-bottom:1.25rem">Local tyre service in Gepps Cross</p><h2 class="display d-3">What to<br>expect</h2><p class="prose muted" style="margin-top:1.5rem">${p.body}</p></div>
    <ul class="ticks" data-rv style="--i:1">${p.ticks.map((t) => `<li>${t}</li>`).join('')}</ul>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <div class="sec-head"><div data-rv><p class="code eyebrow">More from TyrePlace</p><h2 class="display d-3">Tyres &amp; services</h2></div></div>
    ${pills([...LOCAL.filter((x) => x !== p).map((x) => [x.file, x.name]), ['tyres.html', 'Tyres'], ['wheels.html', 'Wheels'], ['workshop.html', 'Our workshop']])}
  </div>
</section>`,
    ['Talk to the<br>TyrePlace team', 'Call, request a quote or visit us on Main North Road, Gepps Cross.']
  )
);

console.log('built', 8 + LOCAL.length, 'pages');

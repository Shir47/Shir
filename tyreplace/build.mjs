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

const svg = (d, w = 20) => `<svg viewBox="0 0 24 24" width="${w}" height="${w}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
const arrow = svg('<path d="M5 12h14M13 6l6 6-6 6"/>', 18);
const phone = svg('<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>', 18);
const check = svg('<path d="M5 12.5l4.5 4.5L19 7.5"/>', 18);
const pin = svg('<path d="M12 21s7-6.2 7-11.5a7 7 0 0 0-14 0C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>', 18);
const chev = (d) => svg(`<path d="${d === 'up' ? 'M6 15l6-6 6 6' : 'M6 9l6 6 6-6'}"/>`, 16);
const star = `<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2l3 6.6 7.2.8-5.4 4.9 1.5 7.1L12 17.8 5.700 21.4l1.5-7.1L1.800 9.4 9 8.600z"/></svg>`;
const stars = `<span class="stars" role="img" aria-label="Rated 5.0 out of 5">${star.repeat(5)}</span>`;
const ICON = {
  fit: svg('<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="M12 3v5.5M12 15.5V21M3 12h5.5M15.5 12H21"/>', 26),
  days: svg('<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4M8.5 15l2.5 2.5 4.5-4.5"/>', 26),
  size: svg('<path d="M3 17L17 3l4 4L7 21z"/><path d="M7.5 12.5l2 2M10.5 9.5l2 2M13.5 6.5l2 2"/>', 26),
  tag: svg('<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>', 26),
};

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
    file: 'new-tyres.html', name: 'New Tyres', img: '7302', alt: 'New wheels and tyres in stock at TyrePlace',
    short: 'Quality new tyres for every vehicle, sizes 13″ to 22″.',
    lede: 'Quality new tyres for cars, SUVs, 4WDs, vans and light commercials, sizes 13″ to 22″, supplied and fitted at TyrePlace in Gepps Cross.',
    body: 'Tell us your vehicle or tyre size and we’ll confirm the correct fitment, then talk you through options to suit your budget. Brands and patterns in stock vary, so call for today’s price and availability.',
    ticks: ['Sizes 13″ to 22″ for cars, SUVs, 4WDs, vans and light commercials', 'Free fitting on every tyre we supply', 'Free wheel balancing included', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'used-tyres.html', name: 'Quality Used Tyres', img: '7294', alt: 'Tyre tread on the rack at TyrePlace',
    short: 'Carefully inspected and great value.',
    lede: 'Quality used tyres, checked and fitted properly. A practical option when you want to keep costs down.',
    body: 'Not every car needs the premium shelf. Ask us what’s in stock in your size and we’ll give you a straight answer on whether a used tyre is the right call for your vehicle.',
    ticks: ['Carefully inspected before they go on your car', 'A practical way to keep costs down', 'Free fitting and balancing, same as new tyres', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'tyre-fitting.html', name: 'Tyre Fitting', img: '7309', alt: 'TyrePlace technician fitting a tyre',
    short: 'Professional fitting at no extra cost.',
    lede: 'Free fitting on every tyre we supply, sizes 13″ to 22″, for cars, SUVs, 4WDs, vans and light commercials.',
    body: 'Fitting is done in our Gepps Cross workshop with wheel balancing included, so you drive away ready to go. Quick turnaround, seven days a week.',
    ticks: ['Free on every tyre we supply', 'Sizes 13″ to 22″', 'Wheel balancing included', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'wheel-balancing.html', name: 'Wheel Balancing', img: '7306', alt: 'Alloy wheel at TyrePlace, ready for balancing',
    short: 'Free with every tyre fitted, for a smoother ride.',
    lede: 'Free wheel balancing with every tyre fitted, for a smoother, more comfortable ride.',
    body: 'A properly balanced wheel runs smoother and helps your tyres wear evenly. It’s included every time we fit a tyre we supply.',
    ticks: ['Free with every tyre fitted', 'A smoother, more comfortable ride', 'Smoother, safer driving', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'puncture-repairs.html', name: 'Puncture Repairs', img: '7299', alt: 'Tyre tread close-up at TyrePlace',
    short: 'Safe, proper repairs to get you back on the road.',
    lede: 'Safe, proper puncture repairs to get you back on the road quickly, with no shortcuts.',
    body: 'Bring the tyre in and we’ll inspect it and tell you honestly whether a repair is appropriate, and what your options are if it isn’t.',
    ticks: ['Safe, proper repairs with no shortcuts', 'Back on the road quickly', 'Honest advice on what the tyre actually needs', 'Local service at 566 Main North Road, Gepps Cross'],
  },
  {
    file: 'wheel-alignment.html', name: 'Wheel Alignment', img: '7308', alt: 'TyrePlace staff working on wheels in the workshop',
    short: 'Straight tracking and even tyre wear.',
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
<meta name="claude:search" content="Website redesign for TyrePlace, a tyre shop in Gepps Cross, Adelaide. Clean, bright multi-page site in navy and orange with real workshop photos, a tyre size finder, services, opening hours, FAQ and a quote form. Tyre shop website, local business, automotive.">
<meta name="description" content="${desc}">
<meta name="theme-color" content="#11283e">
<link rel="icon" href="assets/img/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/site.css">
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="skip" href="#content">Skip to main content</a>`;

const header = (cur) => `
<div class="top">
  <div class="wrap top__in">
    <span class="open-dot" data-open>Open 7 days</span>
    <a class="top__addr" href="${MAPS}" rel="noopener">${pin}566 Main North Road, Gepps Cross</a>
    <a class="top__tel" href="${TEL_HREF}">${phone}${TEL}</a>
  </div>
</div>
<header class="hdr">
  <div class="wrap hdr__in">
    <a class="brand" href="index.html" aria-label="TyrePlace home">
      <img src="assets/img/logo.png" alt="" width="48" height="48">
      <span>Tyre<b>Place</b></span>
    </a>
    <nav class="nav" aria-label="Main">
      ${NAV.map(([h, l]) => `<a href="${h}"${h === cur ? ' aria-current="page"' : ''}>${l}</a>`).join('\n      ')}
    </nav>
    <a class="btn btn--sm hdr__cta" href="contact.html">Get a quote</a>
    <button class="burger" aria-label="Open menu" aria-expanded="false" aria-controls="menu"><i></i><i></i><i></i></button>
  </div>
  <div class="menu" id="menu">
    <nav class="wrap" aria-label="Mobile">
      ${NAV.map(([h, l]) => `<a href="${h}"${h === cur ? ' aria-current="page"' : ''}>${l}</a>`).join('\n      ')}
      <a class="btn" href="${TEL_HREF}">${phone}Call ${TEL}</a>
    </nav>
  </div>
</header>`;

const cta = (title = 'Need tyres today?', sub = 'Call the shop or send a quote request. We’re open 7 days.') => `
<section class="cta">
  <div class="wrap cta__in">
    <div>
      <h2>${title}</h2>
      <p>${sub}</p>
    </div>
    <div class="cta__act">
      <a class="cta__tel" href="${TEL_HREF}">${TEL}</a>
      <div class="btn-row">
        <a class="btn" href="${TEL_HREF}">${phone}Call the shop</a>
        <a class="btn btn--white" href="contact.html">Request a quote</a>
      </div>
    </div>
  </div>
</section>`;

const footer = () => `
<footer class="ftr">
  <div class="wrap">
    <div class="ftr__grid">
      <div>
        <a class="brand" href="index.html"><img src="assets/img/logo.png" alt="" width="48" height="48" loading="lazy"><span>Tyre<b>Place</b></span></a>
        <p>New and quality used tyres, free fitting and balancing, and honest local advice in Gepps Cross, Adelaide.</p>
      </div>
      <div>
        <h2>Shop</h2>
        <ul>${NAV.slice(0, 4).map(([h, l]) => `<li><a href="${h}">${l}</a></li>`).join('')}</ul>
      </div>
      <div>
        <h2>Company</h2>
        <ul>${NAV.slice(4).map(([h, l]) => `<li><a href="${h}">${l}</a></li>`).join('')}<li><a href="${FB}" rel="noopener">Facebook</a></li></ul>
      </div>
      <div>
        <h2>Visit us</h2>
        <p><a href="${MAPS}" rel="noopener">566 Main North Road,<br>Gepps Cross SA 5094</a></p>
        <p>Mon to Fri 8am to 5pm<br>Sat and Sun 8am to 4pm</p>
        <p><a href="${TEL_HREF}"><strong>${TEL}</strong></a></p>
      </div>
    </div>
    <div class="ftr__base">
      <span>© <span data-year>2026</span> TyrePlace. All rights reserved.</span>
      <span>566 Main North Road, Gepps Cross SA 5094</span>
    </div>
  </div>
</footer>
<div class="bar">
  <a href="${TEL_HREF}">${phone}Call now</a>
  <a href="contact.html">Get a quote</a>
</div>
<script src="assets/js/site.js" defer></script>
</body>
</html>`;

const phero = ({ crumb, h1, lede, actions, photo }) => `
<section class="phero${photo ? ' phero--photo' : ''}">
  <div class="wrap phero__in">
    <div>
      <p class="crumb"><a href="index.html">Home</a>${crumb.map((c) => `<span>/</span>${c}`).join('')}</p>
      <h1>${h1}</h1>
      <p class="lede">${lede}</p>
      <div class="btn-row">${actions || `<a class="btn" href="${TEL_HREF}">${phone}Call ${TEL}</a><a class="btn btn--line" href="contact.html">Get a quote</a>`}</div>
    </div>
    ${photo ? `<div class="phero__ph">${img(photo[0], photo[1], { eager: true })}</div>` : ''}
  </div>
</section>`;

const page = (file, title, desc, cur, main, ctaArgs = []) =>
  writeFileSync(join(out, file), `${head(title, desc)}${header(cur)}\n<main id="content">${main}\n${cta(...ctaArgs)}\n</main>${footer()}\n`);

/* ───────── components ───────── */
const opts = (a, sel) => a.map((v) => `<option${v === sel ? ' selected' : ''}>${v}</option>`).join('');
const range = (a, b, s = 1) => Array.from({ length: Math.floor((b - a) / s) + 1 }, (_, i) => a + i * s);
const result = () => `
        <div class="result" hidden aria-live="polite">
          <span class="result__k">Your search</span>
          <strong></strong>
          <p>Stock changes daily. Call for today’s price and availability, or send it through and we’ll come back with a quote.</p>
          <div class="btn-row"><a class="btn" href="${TEL_HREF}">${phone}${TEL}</a><a class="btn btn--line" href="contact.html">Request a quote</a></div>
        </div>`;
const seg = (key, val, label) => `
          <div class="seg" data-seg="${key}">
            <button class="seg__step" type="button" data-d="1" aria-label="Increase ${label}">${chev('up')}</button>
            <button class="seg__val" type="button" aria-label="${label}: explain">${val}</button>
            <button class="seg__step" type="button" data-d="-1" aria-label="Decrease ${label}">${chev('down')}</button>
            <span class="seg__lab">${label}</span>
          </div>`;

const finder = () => `
<div class="finder" id="finder">
  <div class="tabs" role="tablist" aria-label="Find tyres">
    ${[['size', 'Tyre size'], ['rego', 'Rego'], ['vehicle', 'Vehicle'], ['brand', 'Brand']]
      .map(([k, l], i) => `<button role="tab" id="t-${k}" aria-controls="p-${k}" aria-selected="${i === 0}" tabindex="${i === 0 ? 0 : -1}">${l}</button>`)
      .join('\n    ')}
  </div>

  <div class="panel" id="p-size" role="tabpanel" aria-labelledby="t-size">
    <div class="panel__grid">
      <div>
        <p class="hint">Your size is printed on the side of your tyre. Use the arrows to match it, or tap a number to see what it means.</p>
        <div class="sidewall">${seg('width', 205, 'Width')}
          <span class="seg__sep" aria-hidden="true">/</span>${seg('profile', 55, 'Profile')}
          <div class="seg seg--static" data-seg="r"><span class="seg__step"></span><button class="seg__val" type="button" aria-label="Construction: explain">R</button><span class="seg__step"></span><span class="seg__lab">&nbsp;</span></div>${seg('rim', 16, 'Rim')}
        </div>
        <div class="decode" aria-live="polite">
          <span class="decode__k"></span>
          <strong class="decode__t"></strong>
          <p class="decode__d"></p>
        </div>
      </div>
      <div class="panel__side">
        <button class="btn" type="button" data-size-go>Search <span data-size>205/55 R16</span></button>
        <div class="result" data-size-out hidden aria-live="polite">
          <span class="result__k">Your size</span>
          <strong data-size>205/55 R16</strong>
          <p>Stock changes daily. Call for today’s price and availability in this size, or send it through and we’ll come back with a quote.</p>
          <div class="btn-row"><a class="btn" href="${TEL_HREF}">${phone}${TEL}</a><a class="btn btn--line" href="contact.html">Request a quote</a></div>
        </div>
        <p class="note">Not sure what you need? Call <a href="${TEL_HREF}">${TEL}</a> and we’ll help.</p>
      </div>
    </div>
  </div>

  <div class="panel" id="p-rego" role="tabpanel" aria-labelledby="t-rego" hidden>
    <form data-finder class="panel__grid" novalidate>
      <div>
        <p class="hint">Find tyres by your registration. Covers all Australian states.</p>
        <div class="plate">
          <label class="field"><span>State</span><select name="state">${opts(['SA', 'VIC', 'NSW', 'QLD', 'WA', 'TAS', 'NT', 'ACT'], 'SA')}</select></label>
          <label class="plate__in"><em>South Australia</em><span class="sr">Registration</span><input name="rego" maxlength="7" placeholder="S123ABC" autocomplete="off" required></label>
        </div>
      </div>
      <div class="panel__side">
        <button class="btn" type="submit">Search tyres</button>${result()}
        <p class="note">Enter your registration to identify your vehicle.</p>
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
        <button class="btn" type="submit">Search tyres</button>${result()}
        <p class="note">We confirm the correct size and fitment for your vehicle before you buy.</p>
      </div>
    </form>
  </div>

  <div class="panel" id="p-brand" role="tabpanel" aria-labelledby="t-brand" hidden>
    <form data-finder class="panel__grid" novalidate>
      <div>
        <p class="hint">A sample of brands we search against. Stock varies.</p>
        <div class="chips">${['Bridgestone', 'Continental', 'Dunlop', 'Goodyear', 'Hankook', 'Kumho', 'Michelin', 'Toyo'].map((b, i) => `<label><input type="radio" name="brand" value="${b}"${i === 0 ? ' checked' : ''}><span>${b}</span></label>`).join('')}</div>
      </div>
      <div class="panel__side">
        <button class="btn" type="submit">Search tyres</button>${result()}
        <p class="note">Exact brands and patterns in stock vary. Call or ask in-store for what’s available today.</p>
      </div>
    </form>
  </div>
</div>`;

const HOURS = [['Monday', 1, '8am to 5pm'], ['Tuesday', 2, '8am to 5pm'], ['Wednesday', 3, '8am to 5pm'], ['Thursday', 4, '8am to 5pm'], ['Friday', 5, '8am to 5pm'], ['Saturday', 6, '8am to 4pm'], ['Sunday', 0, '8am to 4pm']];
const hours = () => `<ul class="hours">${HOURS.map(([d, n, h]) => `<li data-day="${n}"><span>${d}</span><span>${h}</span></li>`).join('')}</ul>`;

const cards = (list) => `<div class="cards">
      ${list.map((s) => `<a class="card" href="${s.file}">
        <div class="card__ph">${img(s.img, s.alt, { sizes: '(min-width: 1000px) 30vw, (min-width: 640px) 46vw, 92vw' })}</div>
        <div class="card__body"><h3>${s.name}</h3><p>${s.short}</p><span class="more">Learn more${arrow}</span></div>
      </a>`).join('\n      ')}
    </div>`;

const links = (items) => `<ul class="linklist">${items.map(([h, l]) => `<li><a href="${h}">${l}${arrow}</a></li>`).join('')}</ul>`;
const ticks = (items) => `<ul class="ticks">${items.map((t) => `<li>${check}<span>${t}</span></li>`).join('')}</ul>`;
const trust = () => `
<section class="trust">
  <div class="wrap">
    <ul>
      <li>${ICON.fit}<div><strong>Free fitting and balancing</strong><span>On every tyre we supply</span></div></li>
      <li>${ICON.days}<div><strong>Open 7 days</strong><span>Weekdays and weekends</span></div></li>
      <li>${ICON.size}<div><strong>Sizes 13″ to 22″</strong><span>Cars, SUVs, 4WDs, vans, light commercials</span></div></li>
      <li>${ICON.tag}<div><strong>New and quality used</strong><span>Options for every budget</span></div></li>
    </ul>
  </div>
</section>`;
const facts = (a) => `<ul class="facts">${a.map(([h, p]) => `<li>${check}<div><strong>${h}</strong><span>${p}</span></div></li>`).join('')}</ul>`;

/* ───────── HOME ───────── */
const GAL = [
  ['7292', 'Inside the TyrePlace workshop'],
  ['7312', 'TyrePlace shopfront on Main North Road, Gepps Cross'],
  ['7307', 'Alloy wheel at TyrePlace'],
  ['7301', 'Tyre racks inside the TyrePlace workshop'],
  ['7302', 'Wheels in stock at TyrePlace'],
];
const FAQ = [
  ['Is fitting really free?', 'Yes. Fitting and wheel balancing are free on every tyre we supply.'],
  ['What tyre sizes do you supply?', 'Sizes 13″ to 22″, for cars, SUVs, 4WDs, vans and light commercials.'],
  ['Do you sell used tyres?', 'Yes. We stock quality used tyres that are carefully inspected before they go on your car. They’re a practical option when you want to keep costs down.'],
  ['How do I get a price?', 'Stock changes daily, so call the shop for today’s price and availability, or send a quote request and we’ll come back to you.'],
  ['Are you open on weekends?', 'Yes, we’re open 7 days. Monday to Friday 8am to 5pm, Saturday and Sunday 8am to 4pm.'],
  ['Can you source wheels?', 'We don’t carry a fixed wheel catalogue on the floor, but we can source wheels to suit your vehicle and style, or fit wheels you already have.'],
];

page(
  'index.html',
  'TyrePlace | New & Used Tyres in Gepps Cross, Adelaide',
  'New and quality used tyres in Gepps Cross, Adelaide. Free fitting and balancing on every tyre we supply. Honest advice, open 7 days.',
  'index.html',
  `
<section class="hero">
  <div class="wrap hero__in">
    <div class="hero__txt">
      <p class="kicker">Tyre shop in Gepps Cross, Adelaide</p>
      <h1>The right tyres for your car, fitted free.</h1>
      <p class="lede">New and quality used tyres with free fitting and balancing on every tyre we supply. Honest advice from a local team, open 7 days.</p>
      <div class="btn-row">
        <a class="btn" href="${TEL_HREF}">${phone}Call ${TEL}</a>
        <a class="btn btn--line" href="contact.html">Get a quote</a>
      </div>
      <a class="rating" href="${REVIEWS}" rel="noopener">${stars}<span><strong>5.0</strong> from 1,043 Google reviews</span></a>
    </div>
    <div class="hero__ph">
      ${img('7309', 'A TyrePlace technician balancing a wheel in the Gepps Cross workshop', { eager: true })}
      <div class="hero__note"><strong>Open 7 days</strong><span>Mon to Fri 8am to 5pm</span><span>Sat and Sun 8am to 4pm</span></div>
    </div>
  </div>
  <div class="wrap">
    <form class="quick" data-quick novalidate>
      <div class="quick__lab"><strong>Find tyres by size</strong><span>It’s printed on the side of your tyre</span></div>
      <div class="quick__sel">
        <label><span>Width</span><select name="width">${opts(range(145, 335, 10), 205)}</select></label>
        <label><span>Profile</span><select name="profile">${opts(range(25, 85, 5), 55)}</select></label>
        <label><span>Rim</span><select name="rim">${opts(range(13, 22), 16)}</select></label>
      </div>
      <button class="btn" type="submit">Find my tyres</button>
      <div class="quick__pop">
        <span>Popular sizes:</span>
        ${[[205, 55, 16], [195, 65, 15], [215, 60, 16], [225, 65, 17], [265, 65, 17], [265, 60, 18]].map(([w, pr, r]) => `<button type="button" data-pop="${w},${pr},${r}">${w}/${pr} R${r}</button>`).join('')}
        <a href="#finder" data-tab="rego">Search by rego instead</a>
      </div>
    </form>
  </div>
</section>
${trust()}

<section class="section">
  <div class="wrap">
    <div class="head">
      <h2>Everything your vehicle needs</h2>
      <p>Quality tyres and expert service, all under one roof in Gepps Cross.</p>
    </div>
    ${cards(LOCAL)}
    <p class="after"><a class="more" href="services.html">See all services${arrow}</a></p>
  </div>
</section>

<section class="section section--soft">
  <div class="wrap">
    <div class="head">
      <h2>Find tyres for your car</h2>
      <p>Search by tyre size, rego, vehicle or brand, then call for today’s price and availability.</p>
    </div>
    ${finder()}
  </div>
</section>

<section class="section">
  <div class="wrap split">
    <div class="split__ph" data-rv>${img('7308', 'TyrePlace staff fitting tyres in the Gepps Cross workshop')}</div>
    <div class="split__txt">
      <h2>More than just a tyre shop</h2>
      <p class="lede">We’re a local, independent tyre shop that treats every customer like a neighbour, because most of them are.</p>
      ${facts([['Open 7 days', 'Here when you need us, weekdays and weekends alike.'], ['Free fitting and balancing', 'Included on every tyre we sell. No exceptions.'], ['New and used options', 'Tyres to match your budget, not just the premium shelf.'], ['Straight answers', 'We’ll tell you what you need, and what you don’t.']])}
      <a class="more" href="about.html">About TyrePlace${arrow}</a>
    </div>
  </div>
</section>

<section class="section section--soft">
  <div class="wrap fit">
    <div>
      <h2>Tyres for every vehicle</h2>
      <p>Whatever you drive, we can supply and fit tyres from 13″ to 22″.</p>
      <ul class="vehicles">${['Cars', 'SUVs', '4WDs', 'Vans', 'Light commercials'].map((v) => `<li>${check}${v}</li>`).join('')}</ul>
    </div>
    <div>
      <h3>Tyre brands we work with</h3>
      <ul class="brands">${['Bridgestone', 'Michelin', 'Continental', 'Goodyear', 'Dunlop', 'Toyo', 'Hankook', 'Kumho'].map((b) => `<li>${b}</li>`).join('')}</ul>
      <p class="note">A sample of brands we search against. Exact brands and patterns in stock vary, so call or ask in-store for what’s available today.</p>
    </div>
  </div>
</section>

<section class="reviews">
  <div class="wrap reviews__in">
    <div class="reviews__score"><strong>5.0</strong>${stars}</div>
    <div>
      <h2>Trusted by local drivers</h2>
      <p>Rated 5.0 from 1,043 reviews on Google. Have a read of what our customers say.</p>
    </div>
    <a class="btn btn--white" href="${REVIEWS}" rel="noopener">Read our Google reviews</a>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="head head--row">
      <div><h2>Take a look inside</h2><p>Real photos from our Gepps Cross workshop.</p></div>
      <a class="more" href="workshop.html">See the workshop${arrow}</a>
    </div>
    <div class="gallery">
      ${GAL.map(([n, alt]) => `<div class="gallery__i">${img(n, alt, { sizes: '(min-width: 900px) 40vw, 92vw' })}</div>`).join('\n      ')}
    </div>
  </div>
</section>

<section class="section section--soft">
  <div class="wrap faq">
    <div>
      <h2>Common questions</h2>
      <p>Something else on your mind? Call <a href="${TEL_HREF}">${TEL}</a> and ask. We’re happy to help.</p>
    </div>
    <div class="qa">
      ${FAQ.map(([q, a], i) => `<details${i === 0 ? ' open' : ''}><summary>${q}<i aria-hidden="true"></i></summary><p>${a}</p></details>`).join('\n      ')}
    </div>
  </div>
</section>

<section class="section" id="visit">
  <div class="wrap visit">
    <div class="visit__ph">${img('7312', 'The red TyrePlace shopfront on Main North Road, Gepps Cross', { sizes: '(min-width: 1000px) 55vw, 92vw' })}</div>
    <div class="visit__info">
      <h2>Find us in Gepps Cross</h2>
      <p class="visit__addr">${pin}<span>566 Main North Road, Gepps Cross SA 5094</span></p>
      <p><span class="open-dot" data-open>Open 7 days</span></p>
      ${hours()}
      <div class="btn-row"><a class="btn" href="${TEL_HREF}">${phone}Call now</a><a class="btn btn--line" href="${MAPS}" rel="noopener">Get directions</a></div>
    </div>
  </div>
</section>`
);

/* ───────── TYRES ───────── */
const steps = (items) => `<ol class="steps">${items.map(([h, p]) => `<li><h3>${h}</h3><p>${p}</p></li>`).join('')}</ol>`;

page(
  'tyres.html',
  'Tyres | TyrePlace, Gepps Cross, Adelaide',
  'Find tyres by vehicle, tyre size, rego or brand at TyrePlace, Gepps Cross. Free fitting and wheel balancing on every tyre. Open 7 days.',
  'tyres.html',
  `${phero({ crumb: ['Tyres'], h1: 'Find the right tyres for your car', lede: 'Search by rego, vehicle, tyre size or brand to see what suits your car, then call for today’s price and availability. Brands and patterns in stock vary.' })}
<section class="section section--soft section--tight">
  <div class="wrap">${finder()}</div>
</section>
<section class="section">
  <div class="wrap">
    <div class="head"><h2>How it works</h2></div>
    ${steps([['Find your vehicle or tyre size', 'Use the finder above to search by rego, vehicle or tyre size.'], ['Confirm the right fitment', 'We confirm the correct size and fitment for your vehicle before you buy.'], ['Call for availability and pricing', 'Call TyrePlace to check current stock and get today’s price.']])}
  </div>
</section>
<section class="section section--soft">
  <div class="wrap">
    <div class="head"><h2>Tyres at TyrePlace</h2><p>New, used, fitted and matched to your car.</p></div>
    ${cards(LOCAL.slice(0, 3))}
  </div>
</section>`,
  ['Not sure what you need?', 'Call the shop and tell us what you drive. We’ll point you in the right direction.']
);

/* ───────── SERVICES ───────── */
const SVC = [
  ['New Tyres', 'Quality new tyres for cars, SUVs, 4WDs, vans and light commercials, sizes 13″ to 22″.', '7302', 'New wheels and tyres in stock at TyrePlace', 'new-tyres.html'],
  ['Used Tyres', 'Quality used tyres, checked and fitted properly. A practical option when you want to keep costs down.', '7294', 'Used tyre tread at TyrePlace', 'used-tyres.html'],
  ['Tyre Fitting', 'Free fitting on every tyre we supply, sizes 13″ to 22″, for cars, SUVs, 4WDs, vans and light commercials.', '7309', 'TyrePlace technician fitting a tyre', 'tyre-fitting.html'],
  ['Puncture Repairs', 'Safe, proper puncture repairs to get you back on the road quickly, with no shortcuts.', '7299', 'Tyre tread close-up at TyrePlace', 'puncture-repairs.html'],
  ['Wheel Balancing', 'Free wheel balancing with every tyre fitted, for a smoother, more comfortable ride.', '7306', 'Alloy wheel at TyrePlace, ready for balancing', 'wheel-balancing.html'],
  ['Wheel Alignment', 'Proper wheel alignment to keep your car tracking straight and your tyres wearing evenly.', '7308', 'TyrePlace staff working on wheels', 'wheel-alignment.html'],
  ['Wheels and Packages', 'Source wheels to suit your vehicle, or a full wheel and tyre package, fitted and balanced.', '7304', 'Alloy wheel at TyrePlace', 'wheels.html'],
];
page(
  'services.html',
  'Services | TyrePlace, Gepps Cross, Adelaide',
  'Tyre fitting, wheel balancing, wheel alignment and puncture repairs at TyrePlace, Gepps Cross. Free fitting and balancing, open 7 days.',
  'services.html',
  `${phero({ crumb: ['Services'], h1: 'Everything your car needs, in one visit', lede: 'New and used tyres, tyre fitting, wheel balancing, puncture repairs, wheel alignment, and wheels or wheel and tyre packages.' })}
<section class="section section--tight">
  <div class="wrap">
    ${SVC.map(([n, d, i, alt, href]) => `<article class="svc">
      <div class="svc__ph" data-rv>${img(i, alt)}</div>
      <div class="svc__txt">
        <h2>${n}</h2>
        <p>${d}</p>
        <div class="btn-row"><a class="btn" href="${TEL_HREF}">${phone}Call now</a><a class="btn btn--line" href="${href}">${href === 'wheels.html' ? 'View wheels' : 'More details'}</a></div>
      </div>
    </article>`).join('\n    ')}
  </div>
</section>`,
  ['Not sure what your car needs?', 'Call the shop and describe the issue. We’ll point you in the right direction.']
);

/* ───────── WHEELS ───────── */
const trio = (a) => `<div class="trio">${a.map(([n, alt]) => `<div data-rv>${img(n, alt, { sizes: '(min-width: 760px) 32vw, 92vw' })}</div>`).join('')}</div>`;
page(
  'wheels.html',
  'Wheels | TyrePlace, Gepps Cross, Adelaide',
  'Wheel sourcing and fitting at TyrePlace, Gepps Cross. Tell us your vehicle and style, we’ll source options and quote, with free fitting and balancing.',
  'wheels.html',
  `${phero({ crumb: ['Wheels'], h1: 'Wheels sourced and fitted right', lede: 'We don’t carry a fixed wheel catalogue on the floor, but we can source wheels to suit your vehicle and style, or fit wheels you already have. Free fitting and balancing applies once your wheels are ready to go on.', photo: ['7305', 'Alloy wheel at TyrePlace'] })}
<section class="section">
  <div class="wrap">
    <div class="head"><h2>How wheel enquiries work</h2></div>
    ${steps([['Tell us what you’re after', 'Your vehicle, the look you want and your budget. Call us or send an enquiry.'], ['We source options and quote', 'We’ll find suitable wheels and give you a straight, honest quote.'], ['Free fitting and balancing', 'Once you’re happy, we fit and balance your new wheels. Free, as always.']])}
  </div>
</section>
<section class="section section--soft">
  <div class="wrap split">
    <div class="split__ph" data-rv>${img('7307', 'Alloy wheel detail at TyrePlace')}</div>
    <div class="split__txt">
      <h2>Right wheels, right fit</h2>
      <p>Wheels need to match your vehicle’s bolt pattern, offset and size to fit safely and correctly. We check fitment against your specific vehicle before we source or fit anything, so what you get fits properly and doesn’t just look right.</p>
      <p>While you’re here, new wheels ride best with a proper balance, which is free with every tyre fitted. Wheel alignment is also available to keep everything tracking straight.</p>
      <a class="more" href="services.html">View all services${arrow}</a>
    </div>
  </div>
</section>`,
  ['Need help choosing wheels?', 'Get in touch and we’ll help you find the right fit.']
);

/* ───────── ABOUT ───────── */
page(
  'about.html',
  'About | TyrePlace, Gepps Cross, Adelaide',
  'TyrePlace is a local, independent tyre shop in Gepps Cross, Adelaide. Quality tyres, honest advice, ready to fit, 7 days a week.',
  'about.html',
  `${phero({ crumb: ['About'], h1: 'A local, independent tyre shop', lede: 'TyrePlace is based in Gepps Cross, Adelaide. We supply quality new and used tyres for cars, SUVs, 4WDs, vans and light commercials, with free fitting and wheel balancing on everything we sell.', photo: ['7312', 'The TyrePlace shopfront on Main North Road'] })}
${trust()}
<section class="section">
  <div class="wrap split">
    <div class="split__ph" data-rv>${img('7291', 'Inside the TyrePlace workshop, Gepps Cross')}</div>
    <div class="split__txt">
      <h2>A straightforward local tyre shop</h2>
      <p class="lede">No pressure and no upsell. Just straight answers, a quick turnaround and tyres to suit the budget you have.</p>
      ${facts([['Open 7 days', 'We’re here when you need us, weekdays and weekends alike.'], ['Free fitting and balancing', 'Included on every tyre we sell.'], ['New and used options', 'Quality tyres to match your budget, not just the premium shelf.'], ['Straight answers', 'We’ll tell you what you need, and what you don’t.']])}
    </div>
  </div>
</section>
<section class="section section--soft">
  <div class="wrap">${trio([['7301', 'Tyre and wheel racks inside the TyrePlace workshop'], ['7308', 'TyrePlace staff at work'], ['7299', 'Tyre tread close-up at TyrePlace']])}</div>
</section>`,
  ['Come and see us', '566 Main North Road, Gepps Cross SA 5094. Open 7 days.']
);

/* ───────── WORKSHOP ───────── */
const WORK = [['7312', 'TyrePlace shopfront in Gepps Cross'], ['7307', 'Alloy wheel at TyrePlace'], ['7302', 'Tyres and wheels in stock at TyrePlace'], ['7305', 'Alloy wheel in the TyrePlace workshop'], ['7301', 'Tyre racks at TyrePlace'], ['7308', 'TyrePlace staff in the workshop'], ['7299', 'Tyre tread at TyrePlace'], ['7309', 'Fitting bay at TyrePlace'], ['7292', 'TyrePlace tyre shop interior']];
page(
  'workshop.html',
  'Our Workshop | TyrePlace, Gepps Cross, Adelaide',
  'A look inside the TyrePlace workshop, tyre stock and fitting area at 566 Main North Road, Gepps Cross.',
  'workshop.html',
  `${phero({ crumb: ['Workshop'], h1: 'Our workshop and tyre shop', lede: 'A look inside our Gepps Cross workshop, tyre stock and fitting area at 566 Main North Road.' })}
<section class="section section--tight">
  <div class="wrap"><div class="masonry">
    ${WORK.map(([n, alt]) => `<figure>${img(n, alt, { sizes: '(min-width: 1100px) 33vw, (min-width: 640px) 50vw, 92vw' })}</figure>`).join('\n    ')}
  </div></div>
</section>`,
  ['Visit TyrePlace in Gepps Cross', 'New and quality used tyres, free fitting and balancing, and honest local advice.']
);

/* ───────── SPECIALS ───────── */
page(
  'specials.html',
  'Specials | TyrePlace, Gepps Cross, Adelaide',
  'Current tyre and service specials at TyrePlace, Gepps Cross. Call or visit for today’s best price.',
  'specials.html',
  `${phero({ crumb: ['Specials'], h1: 'Today’s best price', lede: 'Tyre stock and pricing change regularly. Call us for today’s best price on new tyres, quality used tyres, fitting and wheel services.' })}
<section class="section section--tight">
  <div class="wrap">
    <div class="notice">
      <h2>Current tyre deals</h2>
      <p>No fixed specials are advertised right now. Call and we’ll check current stock and give you today’s best available price.</p>
      <a class="notice__tel" href="${TEL_HREF}">${TEL}</a>
      <p><span class="open-dot" data-open>Open 7 days</span></p>
    </div>
  </div>
</section>`,
  ['Call for today’s specials', 'Call or visit the shop. We’re open 7 days and happy to talk pricing.']
);

/* ───────── CONTACT ───────── */
writeFileSync(
  join(out, 'contact.html'),
  `${head('Contact | TyrePlace, Gepps Cross, Adelaide', 'Contact TyrePlace in Gepps Cross, Adelaide. Send a quote enquiry, call 0451 526 660 or visit 566 Main North Road. Open 7 days.')}${header('contact.html')}
<main id="content">
${phero({ crumb: ['Contact'], h1: 'Contact TyrePlace', lede: 'Send an enquiry below, or call or visit the shop. We’re open 7 days.', actions: `<a class="btn" href="${TEL_HREF}">${phone}Call ${TEL}</a>` })}
<section class="section section--tight">
  <div class="wrap contact">
    <form class="form" id="quote-form" novalidate>
      <h2>Request a quote</h2>
      <fieldset>
        <legend>Your details</legend>
        <div class="fields fields--2">
          <label class="field"><span>First name</span><input name="first" autocomplete="given-name" required><em class="err" data-msg="Please add your first name."></em></label>
          <label class="field"><span>Last name</span><input name="last" autocomplete="family-name"></label>
          <label class="field"><span>Phone number</span><input name="phone" type="tel" inputmode="tel" autocomplete="tel" required><em class="err" data-msg="We need a number to call or text you back."></em></label>
          <label class="field"><span>Email (optional)</span><input name="email" type="email" autocomplete="email"></label>
        </div>
      </fieldset>
      <fieldset>
        <legend>Your vehicle</legend>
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
        <legend>How should we reach you?</legend>
        <div class="field"><div class="chips">${['Phone call', 'Text message', 'Email'].map((v, i) => `<label><input type="radio" name="via" value="${v}"${i === 0 ? ' checked' : ''}><span>${v}</span></label>`).join('')}</div></div>
        <label class="field"><span>Message</span><textarea name="msg" placeholder="Anything else we should know?"></textarea></label>
        <label class="check field"><input type="checkbox" name="consent" required><b>I agree to TyrePlace contacting me about this enquiry.<em class="err" data-msg="Please tick to let us contact you."></em></b></label>
      </fieldset>
      <div class="btn-row"><button class="btn" type="submit">Send enquiry</button></div>
      <div class="form__ok" hidden tabindex="-1" role="status">
        <strong>Looks good.</strong>
        <p>This is the design preview, so nothing has been sent. On the live site this goes straight to the shop. For now, call <a href="${TEL_HREF}">${TEL}</a>.</p>
      </div>
    </form>
    <aside class="aside">
      <div><h2>Call us</h2><a class="aside__tel" href="${TEL_HREF}">${TEL}</a><p><span class="open-dot" data-open>Open 7 days</span></p></div>
      <div><h2>Visit us</h2><p>566 Main North Road,<br>Gepps Cross SA 5094</p><p><a class="more" href="${MAPS}" rel="noopener">Get directions${arrow}</a></p></div>
      <div><h2>Opening hours</h2>${hours()}</div>
      <div><h2>Follow us</h2><p><a class="more" href="${FB}" rel="noopener">Facebook${arrow}</a></p></div>
    </aside>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap"><div class="wide">${img('7312', 'The red TyrePlace shopfront on Main North Road, Gepps Cross', { sizes: '92vw' })}</div></div>
</section>
</main>${footer()}
`
);

/* ───────── LOCAL SERVICE PAGES ───────── */
LOCAL.forEach((p) => {
  const plain = p.name.replace('Quality ', '');
  page(
    p.file,
    `${p.name} Gepps Cross | TyrePlace`,
    p.lede,
    'services.html',
    `${phero({ crumb: ['<a href="services.html">Services</a>', p.name], h1: `${plain} in Gepps Cross`, lede: p.lede, photo: [p.img, p.alt], actions: `<a class="btn" href="${TEL_HREF}">${phone}Call ${TEL}</a><a class="btn btn--line" href="contact.html">Ask about ${plain.toLowerCase()}</a>` })}
<section class="section">
  <div class="wrap two">
    <div><h2>What to expect</h2><p class="lede">${p.body}</p></div>
    ${ticks(p.ticks)}
  </div>
</section>
<section class="section section--soft">
  <div class="wrap">
    <div class="head"><h2>More from TyrePlace</h2></div>
    ${links([...LOCAL.filter((x) => x !== p).map((x) => [x.file, x.name]), ['tyres.html', 'Tyres'], ['wheels.html', 'Wheels'], ['workshop.html', 'Our workshop']])}
  </div>
</section>`,
    ['Talk to the TyrePlace team', 'Call, request a quote or visit us on Main North Road, Gepps Cross.']
  );
});

console.log('built', 8 + LOCAL.length, 'pages');

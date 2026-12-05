/* Evolution Group: one controller for all motion. */
(function () {
  'use strict';
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var hasGsap = typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---- Menu ---- */
  var burger = $('.burger'), menu = $('.menu');
  if (burger && menu) {
    var setMenu = function (open) {
      menu.classList.toggle('is-open', open);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      burger.textContent = open ? 'Close' : 'Menu';
    };
    burger.addEventListener('click', function () { setMenu(!menu.classList.contains('is-open')); });
    $$('a', menu).forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  }

  /* ---- Header: hide on scroll down, show on scroll up ---- */
  var top = $('.top'), lastY = 0;
  window.addEventListener('scroll', function () {
    var y = window.scrollY;
    if (!top) return;
    top.classList.toggle('is-solid', y > 40);
    top.classList.toggle('is-hidden', y > 400 && y > lastY && !(menu && menu.classList.contains('is-open')));
    lastY = y;
  }, { passive: true });

  /* ---- Hero: three trades, each with its own photo ---- */
  var words = $$('.hero-words a'), bgs = $$('.hero-bg figure'), heroTimer, current = 0;
  function showTrade(i) {
    current = i;
    words.forEach(function (w, n) { w.classList.toggle('is-active', n === i); });
    bgs.forEach(function (b, n) { b.classList.toggle('is-active', n === i); });
  }
  function cycle() {
    clearInterval(heroTimer);
    if (reduce || words.length < 2) return;
    heroTimer = setInterval(function () { showTrade((current + 1) % words.length); }, 3600);
  }
  words.forEach(function (w, i) {
    w.addEventListener('mouseenter', function () { showTrade(i); clearInterval(heroTimer); });
    w.addEventListener('focus', function () { showTrade(i); clearInterval(heroTimer); });
    w.addEventListener('mouseleave', cycle);
  });

  /* ---- Cursor ---- */
  var cursor = $('.cursor');
  if (cursor && window.matchMedia('(hover:hover) and (pointer:fine)').matches) {
    var cx = -100, cy = -100, tx = -100, ty = -100;
    window.addEventListener('mousemove', function (e) { tx = e.clientX; ty = e.clientY; }, { passive: true });
    (function loop() {
      cx += (tx - cx) * 0.2; cy += (ty - cy) * 0.2;
      cursor.style.transform = 'translate3d(' + cx + 'px,' + cy + 'px,0)';
      requestAnimationFrame(loop);
    })();
    document.addEventListener('mouseover', function (e) {
      var view = e.target.closest('[data-cursor]');
      var link = e.target.closest('a,button,input,select,textarea');
      cursor.classList.toggle('is-view', !!view);
      cursor.classList.toggle('is-link', !view && !!link);
      cursor.textContent = view ? view.getAttribute('data-cursor') : '';
    });
  }

  /* ---- Without GSAP or with reduced motion: show everything and stop ---- */
  function finishPlain() {
    root.classList.add('loaded');
    showTrade(0); cycle();
  }
  if (!hasGsap || reduce) { root.classList.remove('js'); root.classList.add('loaded'); showTrade(0); cycle(); return; }

  var gsap = window.gsap, ScrollTrigger = window.ScrollTrigger;
  gsap.registerPlugin(ScrollTrigger);

  /* ---- Smooth scroll ---- */
  if (typeof window.Lenis !== 'undefined') {
    var lenis = new window.Lenis({ duration: 1.1 });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
    gsap.ticker.lagSmoothing(0);
    $$('a[href^="#"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var id = a.getAttribute('href');
        if (id.length > 1 && $(id)) { e.preventDefault(); lenis.scrollTo(id, { offset: 0 }); }
      });
    });
  }

  /* ---- Intro: the tile wall lifts, then the words rise ---- */
  var seen = false;
  try { seen = sessionStorage.getItem('eg-intro') === '1'; sessionStorage.setItem('eg-intro', '1'); } catch (e) {}
  var intro = gsap.timeline({ defaults: { ease: 'expo.out' }, onComplete: cycle });
  var tiles = $$('.loader i');
  if (tiles.length && !seen) {
    intro.from('.loader svg', { scale: 0.6, opacity: 0, duration: 0.6 })
      .to('.loader b', { opacity: 0, duration: 0.3 }, '+=0.25')
      .to(tiles, { scaleY: 0, duration: 0.9, ease: 'expo.inOut', stagger: { each: 0.045, from: 'random' } }, '<')
      .add(function () { root.classList.add('loaded'); });
  } else {
    root.classList.add('loaded');
  }
  showTrade(0);
  if (words.length) {
    intro.to(words, { y: 0, duration: 1.2, stagger: 0.1 }, tiles.length && !seen ? '-=0.55' : 0);
  }
  intro.to('.hero [data-fade]', { opacity: 1, y: 0, duration: 1, stagger: 0.08 }, '-=0.8');

  /* ---- Headings: lines rise out of a mask ---- */
  $$('[data-lines]').forEach(function (el) {
    if (el.closest('.hero')) return;
    gsap.to($$('.line > span', el), {
      y: 0, duration: 1.1, ease: 'expo.out', stagger: 0.09,
      scrollTrigger: { trigger: el, start: 'top 88%' }
    });
  });
  $$('[data-fade]').forEach(function (el) {
    if (el.closest('.hero')) return;
    gsap.to(el, { opacity: 1, y: 0, duration: 1, ease: 'expo.out', scrollTrigger: { trigger: el, start: 'top 90%' } });
  });

  /* ---- Statement: words light up as you read ---- */
  $$('[data-scrub]').forEach(function (el) {
    var text = el.textContent.trim().split(/\s+/);
    el.setAttribute('aria-label', text.join(' '));
    el.innerHTML = text.map(function (w) { return '<span class="w" aria-hidden="true">' + w + '</span>'; }).join(' ');
    gsap.to($$('.w', el), {
      opacity: 1, stagger: 0.1, ease: 'none',
      scrollTrigger: { trigger: el, start: 'top 80%', end: 'bottom 55%', scrub: true }
    });
  });

  /* ---- Parallax inside framed photos ---- */
  $$('[data-parallax] img').forEach(function (img) {
    gsap.fromTo(img, { yPercent: -11 }, {
      yPercent: 0, ease: 'none',
      scrollTrigger: { trigger: img.parentNode, start: 'top bottom', end: 'bottom top', scrub: true }
    });
  });

  /* ---- Projects: vertical scroll drives the reel sideways (desktop) ---- */
  var mm = gsap.matchMedia();
  mm.add('(min-width: 1000px)', function () {
    var reel = $('.reel'), track = $('.reel-track');
    if (!reel || !track) return;
    var dist = function () { return Math.max(0, track.scrollWidth - window.innerWidth); };
    gsap.to(track, {
      x: function () { return -dist(); }, ease: 'none',
      scrollTrigger: {
        trigger: reel, start: 'top top', end: function () { return '+=' + dist(); },
        pin: true, scrub: 0.6, invalidateOnRefresh: true, anticipatePin: 1
      }
    });
  });

  /* ---- Footer word slides in ---- */
  var fw = $('.foot-word');
  if (fw) {
    gsap.fromTo(fw, { xPercent: -12 }, { xPercent: 0, ease: 'none', scrollTrigger: { trigger: fw, start: 'top bottom', end: 'bottom bottom', scrub: true } });
  }

  window.addEventListener('load', function () { ScrollTrigger.refresh(); });
})();

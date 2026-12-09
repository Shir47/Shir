(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

	// Mobile menu
	var burger = $('.burger'), menu = $('#menu');
	if (burger && menu) {
		var setMenu = function (open) {
			menu.hidden = !open;
			burger.setAttribute('aria-expanded', open ? 'true' : 'false');
			document.body.style.overflow = open ? 'hidden' : '';
		};
		burger.addEventListener('click', function () { setMenu(menu.hidden); });
		menu.addEventListener('click', function (e) { if (e.target.closest('a')) { setMenu(false); } });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setMenu(false); } });
	}

	// Price tabs
	$$('[data-tabs]').forEach(function (box) {
		var tabs = $$('[data-tab]', box), panels = $$('[data-panel]', box);
		var show = function (i) {
			tabs.forEach(function (t, n) { t.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
			panels.forEach(function (p, n) { p.classList.toggle('on', n === i); });
		};
		tabs.forEach(function (t, i) { t.addEventListener('click', function () { show(i); }); });
		show(0);
	});

	// Instant estimate
	var est = $('[data-est]');
	if (est) {
		var items = JSON.parse(est.getAttribute('data-items'));
		var min = parseFloat(est.getAttribute('data-min')) || 0;
		var rows = $('.est-rows', est), total = $('[data-total]', est), note = $('[data-note]', est);
		var money = function (n) { return '$' + Math.round(n).toLocaleString('en-AU'); };
		var options = '', group = '';
		items.forEach(function (it, i) {
			if (it.g !== group) { options += (group ? '</optgroup>' : '') + '<optgroup label="' + it.g + '">'; group = it.g; }
			options += '<option value="' + i + '">' + it.n + ' (' + it.l + ' per ' + it.u + ')</option>';
		});
		options += '</optgroup>';
		var calc = function () {
			var sum = 0;
			$$('.est-row', rows).forEach(function (row) {
				var it = items[$('select', row).value], qty = parseFloat($('input', row).value) || 0;
				var line = it.p * qty;
				sum += line;
				$('input', row).setAttribute('aria-label', 'Quantity in ' + it.u);
				$('input', row).placeholder = it.u;
				$('output', row).textContent = qty ? qty + ' ' + it.u + ' × $' + it.p + ' = ' + money(line) : 'Enter the quantity in ' + it.u;
			});
			var applied = sum > 0 && sum < min;
			total.textContent = money(applied ? min : sum);
			note.textContent = applied ? 'Our minimum charge of ' + money(min) + ' applies to small jobs.' : 'A ballpark from our published rates. We confirm the price after seeing the job.';
		};
		var add = function () {
			var row = document.createElement('div');
			row.className = 'est-row';
			row.innerHTML = '<select aria-label="Item">' + options + '</select><input type="number" min="0" step="0.1" inputmode="decimal"><button type="button" aria-label="Remove this line">×</button><output></output>';
			rows.appendChild(row);
			calc();
		};
		est.addEventListener('input', calc);
		est.addEventListener('change', calc);
		est.addEventListener('click', function (e) {
			if (e.target.closest('[data-add]')) { add(); }
			var del = e.target.closest('.est-row button');
			if (del) { del.parentNode.remove(); if (!rows.children.length) { add(); } calc(); }
		});
		add();
	}

	// Carry a chosen system or colour into the quote form
	var quoteNote = function (text) {
		var box = $('#ms'), epoxy = $('.qform input[value="Epoxy flooring"]');
		if (epoxy) { epoxy.checked = true; }
		if (box && box.value.indexOf(text) < 0) { box.value = (box.value ? box.value.replace(/\s+$/, '') + '\n' : '') + text + '\n'; }
	};
	$$('[data-quote-note]').forEach(function (a) {
		a.addEventListener('click', function () { quoteNote(a.getAttribute('data-quote-note')); });
	});

	// Epoxy visualiser
	var viz = $('[data-viz]');
	if (viz) {
		var blends = JSON.parse(viz.getAttribute('data-blends'));
		var stage = $('canvas', viz), close = $('.viz-close', viz), nameEl = $('[data-viz-name]', viz);
		var picks = $$('[data-blend]', viz), current = 0;
		var rng = function (seed) { return function () { seed = (seed * 1664525 + 1013904223) % 4294967296; return seed / 4294967296; }; };
		var texture = function (blend, seed) {
			var c = document.createElement('canvas'), S = 512, x = c.getContext('2d'), r = rng(seed);
			c.width = c.height = S;
			x.fillStyle = blend[1];
			x.fillRect(0, 0, S, S);
			for (var i = 0; i < 5200; i++) {
				var px = r() * S, py = r() * S, size = 2.5 + r() * 6, n = 3 + Math.floor(r() * 3), a0 = r() * 6.28;
				x.fillStyle = blend[2][Math.floor(r() * blend[2].length)];
				for (var ox = -S; ox <= S; ox += S) {
					for (var oy = -S; oy <= S; oy += S) {
						if (px + ox < -12 || px + ox > S + 12 || py + oy < -12 || py + oy > S + 12) { continue; }
						x.beginPath();
						for (var k = 0; k < n; k++) {
							var ang = a0 + k * 6.28 / n, rad = size * (.55 + ((k * 7 + i) % 5) / 9);
							x.lineTo(px + ox + Math.cos(ang) * rad, py + oy + Math.sin(ang) * rad);
						}
						x.fill();
					}
				}
			}
			return c;
		};
		var draw = function () {
			var blend = blends[current], tex = texture(blend, 7 + current * 31);
			var g = stage.getContext('2d'), W = stage.width, H = stage.height, wallH = H * .5, horizon = H * .36, cx = W / 2, grad, y;
			g.setTransform(1, 0, 0, 1, 0, 0);
			// Back wall and roller door
			grad = g.createLinearGradient(0, 0, 0, wallH);
			grad.addColorStop(0, '#d9d6cf'); grad.addColorStop(1, '#efede8');
			g.fillStyle = grad; g.fillRect(0, 0, W, wallH);
			var dw = W * .5, dx = cx - dw / 2, dy = H * .1;
			g.fillStyle = '#c4c1ba'; g.fillRect(dx - 10, dy - 10, dw + 20, wallH - dy + 10);
			grad = g.createLinearGradient(0, dy, 0, wallH);
			grad.addColorStop(0, '#fbfaf7'); grad.addColorStop(1, '#e4e1da');
			g.fillStyle = grad; g.fillRect(dx, dy, dw, wallH - dy);
			g.fillStyle = '#0000001c';
			for (y = dy + 26; y < wallH - 6; y += 26) { g.fillRect(dx, y, dw, 2); }
			// Floor in perspective
			var pat = g.createPattern(tex, 'repeat');
			for (y = Math.floor(wallH); y < H; y++) {
				var s = (y - horizon) / (H - horizon) * 1.15, v = 900 / s;
				g.setTransform(s, 0, 0, s, cx, y - s * v);
				g.fillStyle = pat;
				g.fillRect(-cx / s, v, W / s, 1.2 / s);
			}
			g.setTransform(1, 0, 0, 1, 0, 0);
			// Gloss, depth and wall shadow
			grad = g.createLinearGradient(0, wallH, 0, H);
			grad.addColorStop(0, '#0000004d'); grad.addColorStop(.12, '#00000014'); grad.addColorStop(.5, '#ffffff00'); grad.addColorStop(1, '#00000026');
			g.fillStyle = grad; g.fillRect(0, wallH, W, H - wallH);
			grad = g.createLinearGradient(dx, 0, dx + dw, 0);
			grad.addColorStop(0, '#ffffff00'); grad.addColorStop(.5, '#ffffff2e'); grad.addColorStop(1, '#ffffff00');
			g.fillStyle = grad; g.fillRect(dx, wallH, dw, (H - wallH) * .6);
			grad = g.createRadialGradient(cx, H * .6, H * .3, cx, H * .6, W * .75);
			grad.addColorStop(0, '#00000000'); grad.addColorStop(1, '#00000040');
			g.fillStyle = grad; g.fillRect(0, 0, W, H);
			// Close-up
			var c2 = close.getContext('2d');
			c2.setTransform(1, 0, 0, 1, 0, 0);
			c2.imageSmoothingEnabled = true;
			c2.drawImage(tex, 0, 0, 110, 110, 0, 0, close.width, close.height);
			nameEl.textContent = blend[0];
			picks.forEach(function (b, i) { b.setAttribute('aria-pressed', i === current ? 'true' : 'false'); });
		};
		picks.forEach(function (b, i) { b.addEventListener('click', function () { current = i; draw(); }); });
		var vq = $('[data-viz-quote]', viz);
		if (vq) { vq.addEventListener('click', function () { quoteNote('Flake colour: ' + blends[current][0]); }); }
		draw();
	}

	// Photo viewer
	var shots = $$('.w:not(.v) img, .prose .wp-block-gallery img');
	if (shots.length) {
		var lb = document.createElement('div'), cur = 0, last;
		lb.className = 'lb';
		lb.hidden = true;
		lb.setAttribute('role', 'dialog');
		lb.setAttribute('aria-modal', 'true');
		lb.setAttribute('aria-label', 'Photo');
		lb.innerHTML = '<img alt=""><button type="button" class="lb-x" aria-label="Close">×</button><button type="button" class="lb-p" aria-label="Previous photo">‹</button><button type="button" class="lb-n" aria-label="Next photo">›</button>';
		document.body.appendChild(lb);
		var big = $('img', lb);
		var openShot = function (i) {
			cur = (i + shots.length) % shots.length;
			big.src = shots[cur].getAttribute('data-full') || shots[cur].src.replace(/-\d+x\d+(\.\w+)$/, '$1');
			big.alt = shots[cur].alt;
			if (lb.hidden) { last = document.activeElement; lb.hidden = false; document.body.style.overflow = 'hidden'; $('.lb-x', lb).focus(); }
		};
		var shut = function () { lb.hidden = true; document.body.style.overflow = ''; if (last) { last.focus(); } };
		shots.forEach(function (img, i) {
			var host = img.closest('.w') || img;
			host.tabIndex = 0;
			host.setAttribute('role', 'button');
			host.setAttribute('aria-label', 'Enlarge photo: ' + img.alt);
			host.addEventListener('click', function () { openShot(i); });
			host.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openShot(i); } });
		});
		lb.addEventListener('click', function (e) {
			if (e.target.closest('.lb-p')) { openShot(cur - 1); } else if (e.target.closest('.lb-n')) { openShot(cur + 1); } else if (e.target !== big) { shut(); }
		});
		document.addEventListener('keydown', function (e) {
			if (lb.hidden) { return; }
			if (e.key === 'Escape') { shut(); } else if (e.key === 'ArrowLeft') { openShot(cur - 1); } else if (e.key === 'ArrowRight') { openShot(cur + 1); }
		});
	}

	// Hero video wall: extra clips load only where they are shown
	var still = matchMedia('(prefers-reduced-motion: reduce)').matches;
	var wall = $$('.h3-bg video');
	function fillWall() {
		wall.forEach(function (v) {
			if (still) { v.removeAttribute('autoplay'); v.pause(); return; }
			if (v.dataset.src && getComputedStyle(v).display !== 'none') {
				v.src = v.dataset.src; v.removeAttribute('data-src');
				var p = v.play(); if (p && p.catch) { p.catch(function () {}); }
			}
		});
	}
	if (wall.length) { fillWall(); addEventListener('resize', fillWall); }

	// Gentle reveal on scroll
	var targets = $$('.sec > *, .stats');
	if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
		}, { rootMargin: '0px 0px -8% 0px' });
		targets.forEach(function (t) { t.setAttribute('data-rise', ''); io.observe(t); });
	}
})();

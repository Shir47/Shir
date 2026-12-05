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

	// Gentle reveal on scroll
	var targets = $$('.sec > *, .stats');
	if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
		}, { rootMargin: '0px 0px -8% 0px' });
		targets.forEach(function (t) { t.setAttribute('data-rise', ''); io.observe(t); });
	}
})();

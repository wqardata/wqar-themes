/* شريط المجموعة: نافذة التطبيقات، وحركة الانتقال إلى موقع آخر (inc/group-bar.php) */
(function () {
	'use strict';
	var bar = document.getElementById('gbar');
	if (!bar) return;
	/* رابط إلى وقار من داخل موقع معروض في إطار وقار: يُفتح في الصفحة نفسها، فلا يتكرر الشريط */
	if (window.self !== window.top) {
		try { if (window.top.document.getElementById('gbar')) { window.top.location.href = location.href; return; } } catch (e) {}
	}
	var mq = window.matchMedia('(max-width: 767px)'), root = document.documentElement;
	var box = document.getElementById('gapps'), btn = bar.querySelector('button');

	/* خارج الجوال لا يُحمَّل ملف الشكل، فيبقى الشريط مخفيًا */
	function fit() { bar.hidden = !mq.matches; if (!mq.matches) shut(); }
	if (mq.addEventListener) mq.addEventListener('change', fit); else mq.addListener(fit);

	var bk = window.wqBack && box ? window.wqBack.handle(function () { shut(); }) : { open: function () {}, release: function () {} };
	function shut(back) {
		if (!box || box.hidden || !box.classList.contains('is-open')) return;
		box.classList.remove('is-open');
		root.classList.remove('has-gapps');
		btn.setAttribute('aria-expanded', 'false');
		setTimeout(function () { if (!box.classList.contains('is-open')) box.hidden = true; }, 280);
		bk.release();
		if (back) btn.focus({ preventScroll: true });
	}
	function open() {
		box.hidden = false;
		void box.offsetWidth; /* لتبدأ الحركة من الإخفاء */
		box.classList.add('is-open');
		root.classList.add('has-gapps');
		btn.setAttribute('aria-expanded', 'true');
		bk.open();
	}
	if (box && btn) {
		/* أيقونات النافذة تُحمَّل بعد اكتمال الصفحة، فتكون جاهزة عند فتحها */
		var warm = function () { if (mq.matches) box.querySelectorAll('img').forEach(function (i) { i.loading = 'eager'; }); };
		if (document.readyState === 'complete') warm(); else window.addEventListener('load', warm);
		btn.addEventListener('click', function () { if (box.classList.contains('is-open')) shut(); else open(); });
		box.addEventListener('click', function (e) {
			if (e.target === box) return shut();
			var a = e.target.closest('a');
			if (a && a.target === '_blank') setTimeout(shut, 300); /* الرابط في الشاشة نفسها يغادر الصفحة، فلا نرجع في السجل أثناءه */
		});
		document.addEventListener('keydown', function (e) {
			if (!box.classList.contains('is-open')) return;
			if (e.key === 'Escape') return shut(true);
			if (e.key !== 'Tab') return;
			var f = [btn].concat([].slice.call(box.querySelectorAll('a'))), i = f.indexOf(document.activeElement);
			e.preventDefault();
			f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
		});
	}
	fit();

	/* ---------- داخل التطبيق المثبّت: الموقع في إطار فوق وقار، والشريط باقٍ ----------
	   كل موقع يبقى كما تُرك عند الرجوع إليه، فلا ينقطع صوت الإذاعة عند العودة إلى وقار.
	   كل انتقال خانة في سجل المتصفح (gsite)، فزر الرجوع يعود إلى ما قبله. */
	var app = bar.hasAttribute('data-inapp') && (navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches);
	var sites = [].slice.call(bar.querySelectorAll('a[data-gsite]')), home = bar.querySelector('a'), panes = {}, now = '', splash = null, timer;
	function siteOf(url) {
		try { var h = new URL(url, location.href).host; } catch (e) { return null; }
		return sites.filter(function (a) { return a.host === h; })[0] || null;
	}
	function view(a, url) {
		now = a ? a.host : '';
		[home].concat(sites).forEach(function (x) { if (x === (a || home)) x.setAttribute('aria-current', 'true'); else x.removeAttribute('aria-current'); });
		root.classList.toggle('has-gframe', !!a);
		Object.keys(panes).forEach(function (h) { panes[h].hidden = h !== now; });
		[].forEach.call(document.body.children, function (n) { if (n !== bar && n !== box && !n.classList.contains('gframe') && 'inert' in n) n.inert = !!a; });
		if (!a) return;
		var p = panes[now];
		if (p) { if (url) p.firstChild.src = url; return; }
		p = panes[now] = document.createElement('div');
		p.className = 'gframe';
		p.style.background = a.getAttribute('data-gsite');
		var f = document.createElement('iframe');
		f.title = a.getAttribute('aria-label') || '';
		f.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media; clipboard-write; web-share; screen-wake-lock';
		f.addEventListener('load', clear);
		f.src = url || a.href;
		p.appendChild(f);
		document.body.appendChild(p);
		cover(a);
	}
	/* إغلاق نافذة التطبيقات يرجع في السجل، فننتظره */
	function go(a, url) { if (window.wqBack) window.wqBack.after(function () { step(a, url); }); else step(a, url); }
	function step(a, url) {
		var h = a ? a.host : '';
		if (h === now && !url) return;
		view(a, url);
		history.pushState({ gsite: h }, '');
	}
	if (app) {
		window.addEventListener('popstate', function () {
			var s = history.state; /* لا e.state: قد يكون الانتقال التالي سُجّل قبل وصولنا */
			if (s && s.wqModal) return; /* نافذة فوق الموقع نفسه */
			var h = s && s.gsite || '';
			if (h !== now) { clear(); view(sites.filter(function (a) { return a.host === h; })[0] || null); }
		});
		var was = history.state && history.state.gsite; /* أُعيد تحميل الصفحة والموقع معروض */
		if (was) view(sites.filter(function (a) { return a.host === was; })[0] || null);
		/* وكذلك بطاقات رواق والإذاعة وروابطهما في صفحات وقار */
		document.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a[href]');
			if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || bar.contains(a) || box && box.contains(a) || a.hasAttribute('download') || !mq.matches) return;
			var s = siteOf(a.href);
			if (!s) return;
			e.preventDefault();
			go(s, a.pathname === s.pathname && !a.search && !a.hash ? '' : a.href);
		});
	}

	/* الرابط يعمل بطبيعته، والحركة فوق الصفحة ريثما تصل التالية: لا تأخير ولا منع */
	function clear() { clearTimeout(timer); if (splash) { splash.remove(); splash = null; } }
	bar.addEventListener('click', function (e) {
		var a = e.target.closest('a');
		if (!a || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
		if (app && a.hasAttribute('data-gsite')) { e.preventDefault(); shut(); go(a); return; }
		if (app && a === home && now) { e.preventDefault(); shut(); clear(); go(null); return; }
		if (a.hasAttribute('data-gtop')) {
			e.preventDefault(); shut();
			window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
			return;
		}
		if (a.hasAttribute('data-gsite')) cover(a);
	});
	function cover(a) {
		clear();
		var r = a.getBoundingClientRect(), im = a.querySelector('img');
		splash = document.createElement('div');
		splash.className = 'gsplash';
		splash.setAttribute('aria-hidden', 'true');
		splash.style.background = a.getAttribute('data-gsite');
		splash.style.setProperty('--x', r.left + r.width / 2 + 'px');
		splash.style.setProperty('--y', r.top + r.height / 2 + 'px');
		if (im) { var c = new Image(); c.src = im.currentSrc || im.src; c.alt = ''; splash.appendChild(c); }
		document.body.appendChild(splash);
		timer = setTimeout(clear, 8000); /* لم تصل الصفحة، أو فتح الهاتف التطبيق المثبّت بدلها */
	}
	window.addEventListener('pageshow', function (e) { if (e.persisted) { clear(); shut(); } });
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') clear(); });
})();

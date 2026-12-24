/* شريط المجموعة: نافذة التطبيقات، وحركة الانتقال إلى موقع آخر (inc/group-bar.php) */
(function () {
	'use strict';
	var bar = document.getElementById('gbar');
	if (!bar) return;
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

	/* الرابط يعمل بطبيعته، والحركة فوق الصفحة ريثما تصل التالية: لا تأخير ولا منع */
	var splash = null, timer;
	function clear() { clearTimeout(timer); if (splash) { splash.remove(); splash = null; } }
	bar.addEventListener('click', function (e) {
		var a = e.target.closest('a');
		if (!a || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
		if (a.hasAttribute('data-gtop')) {
			e.preventDefault(); shut();
			window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
			return;
		}
		if (!a.hasAttribute('data-gsite')) return;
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
	});
	window.addEventListener('pageshow', function (e) { if (e.persisted) { clear(); shut(); } });
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') clear(); });
})();

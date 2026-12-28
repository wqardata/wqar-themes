/* صفحات الأقسام: سطر التصفية */
(function () {
'use strict';
/* ظل أطراف سطر التصفية: يظهر على الطرف الذي بعده تبويبات */
document.querySelectorAll('.sx-ch').forEach(function (c) {
	var r = c.firstElementChild;
	function up() {
		var m = r.scrollWidth - r.clientWidth, p = Math.abs(r.scrollLeft), e = parseFloat(getComputedStyle(r).paddingLeft) + 2; /* الهامش وحده لا يُعدّ تبويبًا مخفيًا */
		c.classList.toggle('sx-r', p > e); c.classList.toggle('sx-l', m - p > e);
	}
	r.addEventListener('scroll', up, { passive: true }); addEventListener('resize', up); addEventListener('load', up);
	if (window.ResizeObserver) { var o = new ResizeObserver(up); o.observe(r); [].forEach.call(r.children, function (x) { o.observe(x); }); } /* بعد وصول الخط يتغير العرض */
	up();
});

/* فئات المطبوعات: تتبدل القائمة في مكانها بلا إعادة تحميل. وعند أي خلل يُفتح الرابط فتحًا عاديًا */
(function () {
	var g = document.querySelector('.sx-gr'), box = g && g.closest('.sx'), n = 0;
	if (!g) return;
	function see(a, calm) { /* الفئة المختارة في وسط السطر */
		var r = g.getBoundingClientRect(), b = a.getBoundingClientRect();
		g.scrollBy({ left: b.left + b.width / 2 - r.left - r.width / 2, behavior: calm ? 'auto' : 'smooth' });
	}
	var on = g.querySelector('.is-on'); if (on && on !== g.firstElementChild) see(on, true);
	g.addEventListener('click', function (e) {
		var a = e.target.closest('a');
		if (!a || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || !window.fetch) return;
		e.preventDefault();
		if (a.classList.contains('is-on')) return;
		var k = ++n;
		g.querySelectorAll('a').forEach(function (x) { x.classList.toggle('is-on', x === a); if (x === a) x.setAttribute('aria-current', 'true'); else x.removeAttribute('aria-current'); });
		see(a); box.classList.add('sx-wait');
		fetch(a.href, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.text(); }).then(function (t) {
			if (k !== n) return;
			var d = new DOMParser().parseFromString(t, 'text/html').querySelector('.sx'), h = d && d.querySelector('.sx-hd'), c = d && d.querySelector('h1 small');
			if (!h || !d.querySelector('.sx-bk')) throw 0;
			while (box.lastElementChild !== g.closest('.sx-hd')) box.lastElementChild.remove();
			while (h.nextElementSibling) box.appendChild(document.adoptNode(h.nextElementSibling));
			if (c) box.querySelector('h1 small').textContent = c.textContent;
			history.replaceState(history.state, '', a.href);
			box.classList.remove('sx-wait');
		}).catch(function () { if (k === n) location.href = a.href; });
	});
})();
})();

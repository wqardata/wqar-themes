/* أرشيف المساقات: «تحميل المزيد» بدل أرقام الصفحات */
(function () {
	var nav = document.querySelector('.rw-pagination'), grid = document.querySelector('.rw-grid');
	if (!nav || !grid) return;
	function nextHref(root) { var a = root.querySelector('a.next'); return a ? a.href : ''; }
	var href = nextHref(nav);
	nav.hidden = true;
	if (!href) return;
	var btn = document.createElement('button');
	btn.type = 'button'; btn.className = 'rw-btn rw-btn--line rw-more'; btn.textContent = 'تحميل المزيد';
	var wrap = document.createElement('p'); wrap.style.textAlign = 'center'; wrap.style.marginTop = '24px'; wrap.appendChild(btn);
	nav.parentNode.insertBefore(wrap, nav.nextSibling);
	btn.addEventListener('click', function () {
		btn.disabled = true; btn.textContent = 'جارٍ التحميل…';
		fetch(href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
			var d = new DOMParser().parseFromString(t, 'text/html'), g = d.querySelector('.rw-grid');
			if (g) Array.prototype.forEach.call(g.children, function (c) { grid.appendChild(document.importNode(c, true)); });
			var n = d.querySelector('.rw-pagination');
			href = n ? nextHref(n) : '';
			if (href) { btn.disabled = false; btn.textContent = 'تحميل المزيد'; } else { wrap.remove(); }
		}).catch(function () { btn.disabled = false; btn.textContent = 'تعذّر التحميل، حاول مجددًا'; });
	});
})();

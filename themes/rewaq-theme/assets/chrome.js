(function () {
	var btn = document.querySelector('.rw-burger');
	var nav = document.getElementById('rw-nav');
	if (btn && nav) {
		var setOpen = function (open) {
			nav.classList.toggle('is-open', open);
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		};
		btn.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
		document.addEventListener('click', function (e) {
			if (!nav.classList.contains('is-open') || nav.contains(e.target) || btn.contains(e.target)) return;
			setOpen(false);
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) { setOpen(false); btn.focus(); }
		});
	}
	var hdr = document.querySelector('.rw-header');
	if (hdr) {
		var setH = function () { document.documentElement.style.setProperty('--hdr-h', (hdr.getBoundingClientRect().height || hdr.offsetHeight) + 'px'); }; /* الارتفاع بالكسور لا مقرّبًا: التقريب كان يترك فاصلًا أبيض رفيعًا فوق الواجهة عند الهيدر الشفاف */
		var onScroll = function () { hdr.classList.toggle('is-scrolled', (window.pageYOffset || document.documentElement.scrollTop) > 10); };
		setH(); onScroll();
		window.addEventListener('scroll', onScroll, { passive: true });
		window.addEventListener('resize', setH);
		window.addEventListener('load', setH);
	}
})();

/* زر الصعود لأعلى: يظهر بعد التمرير، وحلقته تتعبأ بحسب التقدم في الصفحة */
(function () {
	var b = document.querySelector('.rw-to-top');
	if (!b) return;
	var bar = b.querySelector('.rw-to-top__bar'), C = 131.95, ticking = false;
	b.hidden = false;
	function upd() {
		ticking = false;
		var y = window.pageYOffset || document.documentElement.scrollTop;
		var max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
		b.classList.toggle('is-on', y > (b.classList.contains('is-on') ? 250 : 400));   /* فرق بين الظهور والاختفاء، فلا يتردد عند الحد نفسه */
		if (bar) bar.style.strokeDashoffset = String(C * (1 - Math.min(1, y / max)));
	}
	window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(upd); } }, { passive: true });
	window.addEventListener('resize', upd);
	b.addEventListener('click', function () {
		var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		window.scrollTo({ top: 0, behavior: rm ? 'auto' : 'smooth' });
	});
	upd();
})();

/* البحث الحي في نافذة منبثقة */
(function () {
	var m = document.getElementById('rw-search');
	if (!m || !window.rwSearch) return;
	var form = m.querySelector('form'), inp = form.elements['s'], sel = form.elements['rw_type'] || { value: '', addEventListener: function () {} },
		list = m.querySelector('.rw-smodal__list'), st = m.querySelector('.rw-smodal__status'),
		all = m.querySelector('.rw-smodal__all'), opener = null, timer = null, ctrl = null,
			bk = rwBack.handle(function () { close(); });
	var fullUrl = function (q) {
		return rwSearch.home + '?s=' + encodeURIComponent(q) + (sel.value ? '&rw_type=' + encodeURIComponent(sel.value) : '');
	};
	var reset = function (msg) { list.textContent = ''; all.hidden = true; st.textContent = msg; };
	var render = function (d, q) {
		list.textContent = '';
		if (!d || !d.items || !d.items.length) { reset('لا توجد نتائج مطابقة.'); return; }
		d.items.forEach(function (it) {
			var li = document.createElement('li'), a = document.createElement('a'), t = document.createElement('span'), k = document.createElement('small');
			a.href = it.url;
			if (it.thumb) { var im = document.createElement('img'); im.src = it.thumb; im.alt = ''; im.loading = 'lazy'; a.appendChild(im); }
			t.className = 'rw-smodal__t'; t.textContent = it.title;
			k.textContent = it.type;
			var box = document.createElement('span'); box.className = 'rw-smodal__txt'; box.appendChild(t); box.appendChild(k);
			a.appendChild(box);
			if (it.badge) { var nb = document.createElement('span'); nb.className = 'rw-new rw-new--in'; nb.textContent = it.badge; a.appendChild(nb); }
			li.appendChild(a); list.appendChild(li);
		});
		st.textContent = 'عدد النتائج: ' + d.total;
		all.href = fullUrl(q);
		all.textContent = d.total > d.items.length ? 'عرض كل النتائج (' + d.total + ')' : 'عرض النتائج في صفحة كاملة';
		all.hidden = false;
	};
	var run = function () {
		var q = inp.value.trim();
		if (ctrl) ctrl.abort();
		if (q.length < 2) { reset('اكتب حرفين على الأقل لتظهر النتائج.'); return; }
		ctrl = window.AbortController ? new AbortController() : null;
		st.textContent = 'جارٍ البحث…';
		fetch(rwSearch.ajax + '?action=rw_live_search&q=' + encodeURIComponent(q) + '&type=' + encodeURIComponent(sel.value), { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
			.then(function (r) { return r.json(); })
			.then(function (d) { render(d, q); })
			.catch(function (e) { if (e && e.name === 'AbortError') return; reset('تعذّر البحث الآن، اضغط «بحث» لعرض النتائج.'); });
	};
	var open = function (from) {
		opener = from || null;
		m.hidden = false;
		bk.open();
		document.documentElement.classList.add('rw-smodal-open');
		setTimeout(function () { inp.focus(); inp.select(); }, 30);
		if (inp.value.trim().length >= 2) run(); else reset('اكتب حرفين على الأقل لتظهر النتائج.');
	};
	var close = function () {
		m.hidden = true;
		bk.release();
		document.documentElement.classList.remove('rw-smodal-open');
		if (opener && opener.focus) opener.focus();
	};
	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
		var a = e.target.closest('a[href="#search"], [data-search-open], a[href$="?s="]');
		if (a) { e.preventDefault(); open(a); return; }
		if (e.target.closest('#rw-search [data-close]')) close();
	});
	inp.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 250); });
	sel.addEventListener('change', run);
	document.addEventListener('keydown', function (e) {
		if (m.hidden) return;
		if (e.key === 'Escape') { close(); return; }
		if (e.key === 'Tab') {
			var f = Array.prototype.filter.call(m.querySelectorAll('input, select, button, a[href]'), function (x) { return x.offsetParent !== null; });
			if (!f.length) return;
			var first = f[0], last = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}
	});
	if (location.hash === '#search') open(null);
})();

/* نافذة الحساب (دخول / تسجيل / خروج) */
(function () {
	var m = document.getElementById('rw-account');
	if (!m) return;
	var opener = null, bk = rwBack.handle(function () { close(); });
	var open = function (from) {
		opener = from || null;
		m.hidden = false;
		bk.open();
		document.documentElement.classList.add('rw-amodal-open');
		var f = m.querySelector('.rw-amodal__acts a, .rw-amodal__x');
		setTimeout(function () { if (f) f.focus(); }, 30);
	};
	var close = function () {
		m.hidden = true;
		bk.release();
		document.documentElement.classList.remove('rw-amodal-open');
		if (opener && opener.focus) opener.focus();
	};
	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
		var a = e.target.closest('a[href="#account"], [data-account-open]');
		if (a) { e.preventDefault(); open(a); return; }
		if (e.target.closest('#rw-account [data-close]')) close();
	});
	document.addEventListener('keydown', function (e) {
		if (m.hidden) return;
		if (e.key === 'Escape') { close(); return; }
		if (e.key === 'Tab') {
			var f = Array.prototype.filter.call(m.querySelectorAll('button, a[href]'), function (x) { return x.offsetParent !== null; });
			if (!f.length) return;
			var first = f[0], last = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}
	});
	if (location.hash === '#account') open(null);
})();

/* الروابط الخارجية لأزرار الرئيسية: تُعرض داخل نافذة منبثقة من الثيم، وفي شريطها زر «فتح في نافذة مستقلة» (نافذة متصفح منبثقة مركزية؛ وإن حجبها المتصفح يُفتح تبويب جديد).
   بعض المواقع تمنع عرضها داخل نافذة (سياسة الموقع نفسه)؛ لذلك يبقى الزر ظاهرًا مع تنبيه صغير. */
(function () {
	var m = null, bk = null, opener = null;
	function close() {
		if (bk) bk.release();
		if (m) { m.remove(); m = null; }
		document.documentElement.classList.remove('rw-xmodal-open');
		if (opener && opener.focus) { try { opener.focus(); } catch (e) {} opener = null; }
	}
	function standalone(url) {
		var w = Math.min(980, screen.availWidth - 40), h = Math.min(760, screen.availHeight - 80);
		var l = Math.max(0, Math.round((screen.availWidth - w) / 2)), t = Math.max(0, Math.round((screen.availHeight - h) / 2));
		var win = window.open(url, 'rwpopup', 'popup=yes,width=' + w + ',height=' + h + ',left=' + l + ',top=' + t + ',scrollbars=yes,resizable=yes');
		if (!win) { win = window.open(url, '_blank', 'noopener'); }
		return win;
	}
	function open(a) {
		close(); opener = a;
		var url = a.href, host = '';
		try { host = new URL(url).hostname.replace(/^www\./, ''); } catch (e) {}
		m = document.createElement('div'); m.className = 'rw-xmodal'; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true');
		var box = document.createElement('div'); box.className = 'rw-xmodal__box';
		var head = document.createElement('div'); head.className = 'rw-xmodal__head';
		var t = document.createElement('b'); t.textContent = (a.textContent || '').trim() || host;
		var win = document.createElement('button'); win.type = 'button'; win.className = 'rw-xmodal__win';
		win.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>فتح في نافذة مستقلة</span>';
		win.title = 'فتح في نافذة مستقلة';
		var x = document.createElement('button'); x.type = 'button'; x.className = 'rw-xmodal__x'; x.setAttribute('aria-label', 'إغلاق');
		x.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
		head.appendChild(t); head.appendChild(win); head.appendChild(x);
		var note = document.createElement('p'); note.className = 'rw-xmodal__note';
		note.textContent = 'إن لم تظهر الصفحة هنا فبعض المواقع تمنع عرضها داخل نافذة؛ اضغط «فتح في نافذة مستقلة».';
		var f = document.createElement('iframe'); f.src = url; f.title = t.textContent; f.setAttribute('allow', 'fullscreen; clipboard-write'); f.setAttribute('referrerpolicy', 'no-referrer-when-downgrade');
		box.appendChild(head); box.appendChild(note); box.appendChild(f); m.appendChild(box);
		document.body.appendChild(m);
		document.documentElement.classList.add('rw-xmodal-open');
		bk = window.rwBack ? rwBack.handle(close) : { open: function () {}, release: function () {} };
		bk.open();
		x.focus();
		x.addEventListener('click', close);
		win.addEventListener('click', function () { if (standalone(url)) { close(); } });
		m.addEventListener('click', function (e) { if (e.target === m) close(); });
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[data-rw-popup]');
		if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button > 0) return;
		e.preventDefault(); open(a);
	});
	/* الزر الثاني في الرئيسية: الرابط الخارجي يُفتح مباشرة في نافذة متصفح مستقلة (بلا نافذة منبثقة داخل الصفحة)؛ وإن حُجبت يُفتح تبويب جديد */
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[data-rw-window]');
		if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button > 0) return;
		e.preventDefault(); standalone(a.href);
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && m) close(); });
})();

/* زر الرجوع في الهيدر (التطبيق المثبّت): يرجع خطوة؛ وإن لم يوجد سجل سابق يذهب للرئيسية */
document.addEventListener('click', function (e) {
	var b = e.target.closest && e.target.closest('[data-rw-back]');
	if (!b) return;
	e.preventDefault();
	if (history.length > 1) { history.back(); } else { location.href = (document.querySelector('.rw-logo') || {}).href || '/'; }
});

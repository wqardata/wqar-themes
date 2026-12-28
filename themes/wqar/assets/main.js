/* زر «رجوع» يغلق النافذة المفتوحة (backclose.js)؛ وإن غاب الملف تعمل النوافذ كالمعتاد */
function wqarBack(fn) { return window.wqBack ? wqBack.handle(fn) : { open: function () {}, release: function () {} }; }

(function () {
	var btn = document.querySelector('.nav-toggle');
	var nav = document.getElementById('site-nav');
	if (btn && nav) {
		btn.addEventListener('click', function () {
			var open = nav.classList.toggle('is-open');
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		/* إغلاق القائمة تلقائيًا عند الضغط خارجها أو عند الضغط على Esc (وضع الموبايل) */
		var closeNav = function () {
			if (!nav.classList.contains('is-open')) return;
			nav.classList.remove('is-open');
			btn.setAttribute('aria-expanded', 'false');
		};
		document.addEventListener('click', function (e) {
			if (!nav.classList.contains('is-open')) return;
			if (nav.contains(e.target) || btn.contains(e.target)) return;
			closeNav();
		});
		/* رابط إلى قسم في الصفحة نفسها: تُغلق القائمة ليظهر القسم */
		if (document.body.classList.contains('wqar-nh-nav')) nav.addEventListener('click', function (e) { var a = e.target.closest('a'); if (a && a.hash && a.pathname === location.pathname) closeNav(); });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) { closeNav(); btn.focus(); }
		});
	}
	/* الهيدر: قياس ارتفاعه (للهيدر الشفاف فوق الواجهة) وإضافة الفئة is-scrolled بعد التمرير */
	var hdr = document.querySelector('.site-header');
	if (hdr) {
		var setH = function () { document.documentElement.style.setProperty('--hdr-h', hdr.offsetHeight + 'px'); };
		var onScroll = function () { hdr.classList.toggle('is-scrolled', (window.pageYOffset || document.documentElement.scrollTop) > 10); };
		setH(); onScroll();
		window.addEventListener('scroll', onScroll, { passive: true });
		window.addEventListener('resize', setH);
		window.addEventListener('load', setH);
	}
	/* تتبع النقرات في Google Analytics إن كان مفعّلًا */
	document.addEventListener('click', function (e) {
		var a = e.target.closest('[data-track]');
		if (!a || typeof window.gtag !== 'function') return;
		window.gtag('event', a.getAttribute('data-track'), { item: a.getAttribute('data-item') || '' });
	});
	/* نافذة المعاينة: كتاب (PDF/Drive) أو غلاف (صورة/PDF) مع تبويبات وتكبير */
	var pv = document.getElementById('wqar-preview');
	if (pv) {
		var $ = function (s) { return pv.querySelector(s); };
		var frame = $('.pv__frame'), wrap = $('.pv__imgwrap'), img = $('.pv__img'), ttl = $('.pv__title'),
			tabs = $('.pv__tabs'), dl = $('.pv__dl'), opn = $('.pv__open'), zoom = $('.pv__zoom'),
			zlab = $('.pv__zlab'), load = $('.pv__loading'), last = null, scale = 1,
			bk = wqarBack(function () { close(); });

		/* لا روابط javascript: مكتوبة في محتوى مقالة */
		var safe = function (u) { try { return /^https?:$/.test(new URL(u, location.href).protocol) ? u : 'about:blank'; } catch (e) { return 'about:blank'; } };
		var setZoom = function (v) {
			scale = Math.min(4, Math.max(0.5, v));
			img.style.width = (scale * 100) + '%';
			zlab.textContent = Math.round(scale * 100) + '%';
		};
		var done = function () { load.hidden = true; };
		/* إطار جديد لكل ملف: تغيير رابط إطار موجود يضيف خانة في سجل المتصفح فيفسد زر الرجوع */
		var setFrame = function (url) {
			var n = frame.cloneNode(false);
			n.removeAttribute('src');
			if (url) { n.addEventListener('load', done); n.src = url; }
			frame.parentNode.replaceChild(n, frame);
			frame = n;
		};
		img.addEventListener('load', done);
		img.addEventListener('error', done);

		var show = function (b) {
			var kind = b.getAttribute('data-kind') || 'pdf', url = safe(b.getAttribute('data-preview'));
			load.hidden = false;
			frame.hidden = kind === 'image';
			wrap.hidden = kind !== 'image';
			zoom.hidden = kind !== 'image';
			if (kind === 'image') { setFrame(''); setZoom(1); wrap.scrollTop = 0; img.src = url; img.alt = b.getAttribute('data-title') || ''; }
			else { img.removeAttribute('src'); setFrame(url); }
			dl.hidden = kind === 'web';
			$('.pv__hint').hidden = kind !== 'web';
			dl.href = safe(b.getAttribute('data-download') || url);
			opn.href = safe(b.getAttribute('data-open') || url);
			ttl.textContent = b.getAttribute('data-title') || '';
			Array.prototype.forEach.call(tabs.children, function (t) {
				var on = t._src === b;
				t.classList.toggle('is-active', on);
				t.setAttribute('aria-selected', on ? 'true' : 'false');
			});
		};

		var open = function (b) {
			last = b;
			tabs.innerHTML = '';
			var g = b.getAttribute('data-group');
			var set = g ? document.querySelectorAll('[data-preview][data-group="' + g + '"]') : [];
			if (set.length > 1) {
				Array.prototype.forEach.call(set, function (el) {
					var t = document.createElement('button');
					t.type = 'button'; t.className = 'pv__tab'; t.setAttribute('role', 'tab');
					t.textContent = el.getAttribute('data-label') || '';
					t._src = el;
					t.addEventListener('click', function () { show(el); });
					tabs.appendChild(t);
				});
			}
			show(b);
			pv.hidden = false;
			document.body.classList.add('pv-open');
			bk.open();
			$('.pv__close').focus();
		};

		var close = function () {
			pv.hidden = true; setFrame(''); img.removeAttribute('src');
			bk.release();
			document.body.classList.remove('pv-open');
			if (last) last.focus();
		};

		document.addEventListener('click', function (e) {
			var b = e.target.closest('[data-preview]');
			if (b) { e.preventDefault(); open(b); return; }
			if (pv.hidden) return;
			if (e.target === pv || e.target.closest('.pv__close')) close();
			else if (e.target.closest('.pv__zoom-in')) setZoom(scale + 0.25);
			else if (e.target.closest('.pv__zoom-out')) setZoom(scale - 0.25);
		});

		document.addEventListener('keydown', function (e) {
			if (pv.hidden) return;
			if (e.key === 'Escape') { close(); return; }
			if (e.key === 'Tab') { /* حبس التركيز داخل النافذة */
				var f = pv.querySelectorAll('button, a[href]');
				f = Array.prototype.filter.call(f, function (x) { return x.offsetParent !== null; });
				if (!f.length) return;
				var first = f[0], lastEl = f[f.length - 1];
				if (e.shiftKey && document.activeElement === first) { e.preventDefault(); lastEl.focus(); }
				else if (!e.shiftKey && document.activeElement === lastEl) { e.preventDefault(); first.focus(); }
			}
		});
	}
})();

/* البحث الحي في نافذة منبثقة */
(function () {
	var m = document.getElementById('wqar-search');
	if (!m || !window.wqarSearch) return;
	var form = m.querySelector('form'), inp = form.elements['s'], sel = form.elements['wqar_type'] || { value: '', addEventListener: function () {} },
		list = m.querySelector('.smodal__list'), st = m.querySelector('.smodal__status'),
		all = m.querySelector('.smodal__all'), opener = null, timer = null, ctrl = null,
		bk = wqarBack(function () { close(); });

	var fullUrl = function (q) {
		return wqarSearch.home + '?s=' + encodeURIComponent(q) + (sel.value ? '&wqar_type=' + encodeURIComponent(sel.value) : '');
	};
	var reset = function (msg) { list.textContent = ''; all.hidden = true; st.textContent = msg; };

	var render = function (d, q) {
		list.textContent = '';
		if (!d || !d.items || !d.items.length) { reset('لا توجد نتائج مطابقة.'); return; }
		d.items.forEach(function (it) {
			var li = document.createElement('li'), a = document.createElement('a'), t = document.createElement('span'), k = document.createElement('small');
			a.href = it.url;
			if (it.thumb) { var im = document.createElement('img'); im.src = it.thumb; im.alt = ''; im.loading = 'lazy'; a.appendChild(im); }
			t.className = 'smodal__t'; t.textContent = it.title;
			k.textContent = it.type;
			var box = document.createElement('span'); box.className = 'smodal__txt'; box.appendChild(t); box.appendChild(k);
			a.appendChild(box); li.appendChild(a); list.appendChild(li);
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
		fetch(wqarSearch.ajax + '?action=wqar_live_search&q=' + encodeURIComponent(q) + '&type=' + encodeURIComponent(sel.value), { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
			.then(function (r) { return r.json(); })
			.then(function (d) { render(d, q); })
			.catch(function (e) { if (e && e.name === 'AbortError') return; reset('تعذّر البحث الآن، اضغط «بحث» لعرض النتائج.'); });
	};

	var open = function (from) {
		opener = from || null;
		m.hidden = false;
		document.documentElement.classList.add('smodal-open');
		bk.open();
		setTimeout(function () { inp.focus(); inp.select(); }, 30);
		if (inp.value.trim().length >= 2) run(); else reset('اكتب حرفين على الأقل لتظهر النتائج.');
	};
	var close = function () {
		m.hidden = true;
		document.documentElement.classList.remove('smodal-open');
		bk.release();
		if (opener && opener.focus) opener.focus();
	};

	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
		var a = e.target.closest('a[href="#search"], [data-search-open], a[href$="?s="]');
		if (a) { e.preventDefault(); open(a); return; }
		if (e.target.closest('#wqar-search [data-close]')) close();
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

/* صفحة الإصدارات: التنقل بين التبويبات والصفحات دون إعادة تحميل.
   يُحمَّل التبويب مسبقًا حين يقترب منه الزائر (مؤشر أو لمس)، فيتم التبديل فورًا من الذاكرة.
   الترويسة والتبويبات تبقى ثابتة ويتبدّل ما تحتها فقط. إن فشل الطلب يُفتح الرابط عاديًا. */
(function () {
	var sec = document.querySelector('.section--archive');
	if (!sec || !sec.querySelector('.rtabs') || !window.fetch || !window.history || !history.pushState || !window.DOMParser || !window.URL) return;
	var seq = 0, cache = {}, pend = {};
	function key(u) { var x = new URL(u, location.href); x.hash = ''; return x.href; }
	function same(u) { try { return new URL(u, location.href).origin === location.origin; } catch (x) { return false; } }
	/* يجلب الصفحة مرة واحدة ويحتفظ بها؛ الطلبات المتزامنة لنفس الرابط تشترك في طلب واحد */
	function getDoc(url) {
		var k = key(url);
		if (cache[k]) return Promise.resolve(cache[k]);
		if (pend[k]) return pend[k];
		pend[k] = fetch(k, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
			.then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, 'text/html');
				var nw = doc.querySelector('.section--archive .wrap');
				if (!nw || !nw.querySelector('.rtabs')) throw new Error('no-tabs');
				cache[k] = doc; delete pend[k];
				return doc;
			}, function (err) { delete pend[k]; throw err; });
		return pend[k];
	}
	function before(el) { var s = ''; for (var n = el.previousSibling; n; n = n.previousSibling) s += n.outerHTML || n.textContent || ''; return s; }
	function apply(doc, url, push) {
		var wrap = sec.querySelector('.wrap'), nw = doc.querySelector('.section--archive .wrap');
		var ot = wrap.querySelector('.rtabs'), nt = nw.querySelector('.rtabs');
		if (!ot || !nt || before(ot) !== before(nt)) {
			wrap.innerHTML = nw.innerHTML; /* ما فوق التبويبات مختلف: نستبدل الكل */
		} else {
			ot.innerHTML = nt.innerHTML; /* حالة التبويب النشط */
			while (ot.nextSibling) wrap.removeChild(ot.nextSibling);
			for (var n = nt.nextSibling; n; n = n.nextSibling) wrap.appendChild(document.importNode(n, true));
		}
		/* القسم المميَّز في القائمة العلوية يتبع التبويب */
		var on = document.querySelectorAll('.site-nav a'), nn = doc.querySelectorAll('.site-nav a');
		if (on.length === nn.length) on.forEach(function (a, i) { if (nn[i].hasAttribute('aria-current')) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
		if (doc.title) document.title = doc.title;
		if (push) history.pushState({ rt: 1 }, '', url);
		sec.classList.remove('is-loading');
		if (window.wqarScanDurations) window.wqarScanDurations();
		var tb = sec.querySelector('.rtabs');
		var top = tb ? tb.getBoundingClientRect().top : 0;
		if (top < 0) window.scrollTo({ top: window.pageYOffset + top - 80, behavior: 'smooth' });
	}
	function go(url, push) {
		var id = ++seq, hit = cache[key(url)];
		if (hit) { apply(hit, url, push); return; } /* محمّلة مسبقًا: تبديل فوري */
		sec.classList.add('is-loading');
		getDoc(url).then(function (doc) { if (id === seq) apply(doc, url, push); })
			.catch(function () { location.href = url; });
	}
	sec.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
		var a = e.target.closest('.rtabs a, .page-numbers a, .section__all');
		if (!a || !sec.contains(a) || a.target === '_blank' || a.hasAttribute('download') || !same(a.href)) return;
		e.preventDefault();
		go(new URL(a.href, location.href).href, true);
	});
	history.replaceState({ rt: 1 }, '', location.href);
	window.addEventListener('popstate', function (e) {
		if (window.wqBack && wqBack.consumed()) return; /* أغلق الرجوعُ نافذةً، فلا نبدّل التبويب */
		if (e.state && e.state.rt) go(location.href, false);
	});
	/* تحميل مسبق عند الطلب فقط: يُجلب التبويب حين يقترب منه المؤشر أو يلمسه الزائر (لا تُجلب كل التبويبات تلقائيًا، حتى لا يتضاعف الحمل على الخادم) */
	function warm(e) {
		var cn = navigator.connection || {};
		if (cn.saveData || /(^|-)2g$/.test(cn.effectiveType || '')) return;
		var a = e.target.closest ? e.target.closest('.rtabs a') : null;
		if (!a || !sec.contains(a) || !same(a.href)) return;
		getDoc(a.href).catch(function () {});
	}
	sec.addEventListener('mouseover', warm);
	sec.addEventListener('focusin', warm);
	sec.addEventListener('touchstart', warm, { passive: true });
})();

/* زر الصعود لأعلى: يظهر بعد التمرير، وحلقته تتعبأ بحسب التقدم في الصفحة */
(function () {
	var b = document.querySelector('.to-top');
	if (!b) return;
	var bar = b.querySelector('.to-top__bar'), C = 131.95, ticking = false;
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

/* مدة المرئي/الصوتي على غلاف البطاقة: إن لم تكن محفوظة، يقرؤها المتصفح من الملف نفسه (بيانات الملف فقط، لا تحميله كاملًا)
   ثم تُحفظ مرة واحدة فتظهر لكل الزوار. تُقرأ عند اقتراب البطاقة من الشاشة، ببطاقتين كحد أقصى في آن واحد. */
(function () {
	var queue = [], running = 0, MAX = 2;
	function fmt(s) {
		s = Math.round(s);
		var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = s % 60;
		return h ? h + ':' + (m < 10 ? '0' : '') + m + ':' + (x < 10 ? '0' : '') + x : m + ':' + (x < 10 ? '0' : '') + x;
	}
	function probe(src, cb) {
		var a = document.createElement('video'), done = false, t;
		function fin(v) { if (done) return; done = true; clearTimeout(t); a.removeAttribute('src'); try { a.load(); } catch (e) {} cb(v); }
		t = setTimeout(function () { fin(0); }, 12000);
		a.preload = 'metadata'; a.muted = true;
		a.addEventListener('loadedmetadata', function () { fin(isFinite(a.duration) && a.duration >= 1 ? a.duration : 0); });
		a.addEventListener('error', function () { fin(0); });
		a.src = src;
	}
	/* نتيجة القياس تبقى في المتصفح: لا يُقرأ الملف ولا يُسأل الموقع مع كل زيارة. والفشل يُعاد بعد يوم */
	function memo(el, v) {
		var k = 'wqar_dur_' + el.getAttribute('data-wqar-probe') + '_' + (el.getAttribute('data-src') || '').slice(-40);
		try { if (v === undefined) return JSON.parse(localStorage.getItem(k)); localStorage.setItem(k, JSON.stringify({ s: v, at: Date.now() })); } catch (e) {}
		return null;
	}
	function next() {
		while (running < MAX && queue.length) {
			(function (el) {
				var m = memo(el);
				if (m && m.s) { el.textContent = fmt(m.s); el.hidden = false; return; }
				if (m && Date.now() - m.at < 864e5) return;
				running++;
				var srcs = [el.getAttribute('data-src')];
				if (el.getAttribute('data-alt')) srcs.push(el.getAttribute('data-alt'));
				(function t(i) {
					if (i >= srcs.length) { memo(el, 0); running--; next(); return; }
					probe(srcs[i], function (sec) {
						if (!sec) { t(i + 1); return; }
						el.textContent = fmt(sec); el.hidden = false; memo(el, Math.round(sec));
						var fd = new FormData(); fd.append('action', 'wqar_save_dur'); fd.append('id', el.getAttribute('data-wqar-probe')); fd.append('secs', Math.round(sec));
						fetch(el.getAttribute('data-ajax'), { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
						running--; next();
					});
				})(0);
			})(queue.shift());
		}
	}
	function add(el) { queue.push(el); next(); }
	var io = null;
	if ('IntersectionObserver' in window) {
		io = new IntersectionObserver(function (es) {
			es.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); add(e.target.__wqarEl); } });
		}, { rootMargin: '200px' });
	}
	/* تُستدعى أيضًا بعد تبديل التبويب، فالبطاقات الجديدة لها مدة كذلك */
	function scan() {
		[].slice.call(document.querySelectorAll('[data-wqar-probe]')).forEach(function (el) {
			if (el.__wqarSeen) return;
			el.__wqarSeen = 1;
			if (!io) { add(el); return; }
			var c = el.closest('.vcard, .rmini') || el.parentNode; c.__wqarEl = el; io.observe(c);
		});
	}
	window.wqarScanDurations = scan;
	scan();
})();

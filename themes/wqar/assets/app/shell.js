/* غلاف التطبيق المثبّت (inc/app.php وapp-page.php): لكل موقع قائمة صفحاته هو (stack)، والصوت هنا فلا يتأثر بتنقل المواقع.
   المواقع وأسماؤها وألوانها وتطبيقات النافذة تأتي من اللوحة في #cfg */
(function () {
	var sites = {}, cur = '', n = 0, folding = false, after = null, over = null, $ = function (i) { return document.getElementById(i); };
	var C = JSON.parse($('cfg').textContent);
	C.sites.forEach(function (x) { x.stack = []; sites[x.k] = x; });
	var origins = Object.keys(sites).map(function (k) { return sites[k].origin; });
	/* p صفحة: عنوانها وموضع التمرير وإطارها. وكل صفحة في إطار مستقل: المتصفح يربط سجله بالإطار، فلو تنقّل إطار واحد لأعاده الرجوع إلى صفحة قديمة */
	function send(p, m) { if (p && p.frame) try { p.frame.contentWindow.postMessage(m, new URL(p.url).origin); } catch (e) {} }
	var KEEP = 3; /* صفحات كل موقع الباقية حية، والأقدم تُحمّل من جديد عند الرجوع إليها */
	function top(s) { return s.stack[s.stack.length - 1]; }
	/* ---------- التنقل ---------- */
	function drop(p) { if (p.frame) { p.frame.remove(); p.frame = null; p.seen = p.ready = p.saved = p.none = false; } }
	function load(k, p) {
		if (!p.menu) dress(k, p);
		var f = p.frame = document.createElement('iframe');
		f.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media; clipboard-write; web-share';
		f.title = document.querySelector('[data-site=' + k + ']').getAttribute('aria-label');
		var g = gaps(); f.name = 'wqapp:' + g.top + ':' + g.bottom; /* تُقرأ قبل رسم الصفحة فلا تقفز */
		f.src = p.url; $('view').appendChild(f);
	}
	/* الصفحة تملأ الشاشة وتمر خلف الترويسة والشريطين، فالزجاج حقيقي. وهذه المسافات تُترك في أولها وآخرها */
	function gaps() { return { top: $('head').offsetHeight + (t ? 42 : 0) + ($('off').hidden ? 0 : 30), bottom: $('tabs').offsetHeight }; }
	function spread() { if (over === unside) place(); var g = gaps(), s = g.top + ':' + g.bottom; if (spread.s === s) return; spread.s = s; $('pull').style.top = g.top - 46 + 'px'; Object.keys(sites).forEach(function (k) { sites[k].stack.forEach(function (p) { send(p, { wq: 'gaps', gaps: g }); }); }); }
	window.addEventListener('resize', function () { spread(); });
	/* ترويسات المواقع الثلاثة تُجلب عند فتح التطبيق، فالقائمة والحساب جاهزان قبل أن تكتمل الصفحة. وآخر ما جُلب يبقى لانقطاع الاتصال */
	var heads = {}; try { heads = JSON.parse(localStorage.getItem('wq:heads')) || {}; } catch (e) {}
	function dress(k, p) { var x = heads[k]; if (!x || p.ready) return; p.menu = x.menu; p.sub = x.sub; p.account = x.account; p.up = true; p.over = x.over && new URL(p.url).pathname === '/' && !new URL(p.url).search; }
	Object.keys(sites).forEach(function (k) {
		fetch(sites[k].origin + '/?wqapp=head', { credentials: 'omit' }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (x) {
			heads[k] = x; try { localStorage.setItem('wq:heads', JSON.stringify(heads)); } catch (e) {}
			sites[k].stack.forEach(function (p) { dress(k, p); }); if (k === cur) head();
		}).catch(function () {});
	});
	/* ما يُطلب من صفحة لم تكتمل يُنفَّذ حين تجهز */
	function ask(p, m) { if (p.ready) send(p, m); else p.todo = m; }
	var shown = null, hold = null;
	/* لا فراغ أثناء التحميل: في الموقع نفسه تبقى الصفحة السابقة حتى تجهز التالية، وعند فتح موقع لأول مرة يظهر لوجوه بلونه */
	function wait(p, prev) {
		clearTimeout(wait.t); hold = !p.ready && prev && prev !== p && prev.frame && sites[cur].stack.indexOf(prev) > -1 ? prev : null;
		document.body.classList.toggle('busy', !p.ready); $('load').hidden = p.ready || !!hold;
		if (!$('load').hidden) { $('load').className = cur; $('load').innerHTML = document.querySelector('[data-site=' + cur + ']').innerHTML + '<p><i></i><i></i><i></i></p>'; }
		if (!p.ready) wait.t = setTimeout(function () { reveal(p); }, 8000);
	}
	function reveal(p) { if (p !== shown) return; clearTimeout(wait.t); hold = null; document.body.classList.remove('busy'); $('load').hidden = true; layer(); head(); }
	/* الصفحة المخفية توقف فحوصها المتكررة حتى تظهر */
	function away(q) { var h = q !== shown && q !== hold; if (q.ready && q.away !== h) { q.away = h; send(q, { wq: 'away', on: h }); } }
	function layer() { Object.keys(sites).forEach(function (x) { sites[x].stack.forEach(function (q) { if (q.frame) { away(q); q.frame.classList.toggle('off', q !== shown && q !== hold); q.frame.classList.toggle('hold', q === hold); } }); }); if (wave) wave(); }
	function show(k) {
		var s = sites[k], p;
		if (!s.stack.length) s.stack.push({ url: s.origin + '/', y: 0 });
		p = top(s); var prev = shown;
		if (shown && shown !== p) send(shown, { wq: 'stop' }); /* لا يبقى فيديو يعمل في صفحة مخفية */
		if (cur && cur !== k && t && t.k === cur && !a.paused && !set.away) { a.pause(); tip('توقف الصوت عند الخروج'); }
		if (shown !== p) { pull(0); document.body.classList.toggle('wide', !!p.wide); }
		cur = k; shown = p;
		if (!p.frame) load(k, p);
		Object.keys(sites).forEach(function (x) { sites[x].stack.forEach(function (q, i) {
			if (i < sites[x].stack.length - KEEP && !q.deep) drop(q); /* deep: للصفحة خطوات رجوع داخلها، وحذفها يترك ضغطات بلا أثر */
		}); });
		wait(p, prev); layer();
		[].forEach.call(document.querySelectorAll('[data-site]'), function (b) { if (b.dataset.site === k) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); });
		head();
	}
	/* ---------- الترويسة ---------- */
	function lost() { var p = shown, on = !navigator.onLine || p.saved; $('off').textContent = p.saved && !p.none ? 'لا يوجد اتصال: هذه آخر نسخة محفوظة' : 'لا يوجد اتصال بالإنترنت'; if ($('off').hidden === !!on) { $('off').hidden = !on; spread(); } }
	function head() {
		lost();
		var s = sites[cur], p = hold || shown, deep = s.stack.length > 1;
		/* أشكال الترويسة مقاسة من المواقع: شفافة فوق الواجهة (clear)، وزجاجية بعد التمرير، ولصفحات وقار الداخلية تدرّجها */
		$('head').className = cur + (p.over && p.up ? ' clear' : '') + (cur === 'w' && p.ready && !p.over ? ' grad' : ''); $('side').firstElementChild.className = cur;
		document.body.style.setProperty('--bar', s.bar); document.querySelector('meta[name=theme-color]').content = s.bar;
		$('menu').hidden = over === unfind;
		var inner = deep && !/[?&]s=/.test(shown.url); $('sch').hidden = over === unfind || inner; $('shr').hidden = over === unfind || !inner; $('dots').hidden = over === unfind;
		$('ava').innerHTML = document.querySelector('[data-site=' + cur + ']').innerHTML;
		$('ava').setAttribute('aria-label', 'رئيسية ' + s.name);
	}
	/* ما يُفتح فوق الصفحة (المشغّل والقائمة والبحث) له خانة في السجل، فزر الرجوع يغلقه */
	function lay(close) { over = close; n++; history.pushState({ n: n }, ''); }
	function shut(then) { if (!over) return; var c = over; over = null; c(); after = then || null; folding = true; history.back(); }
	function unfind() { $('find').hidden = $('veil').hidden = $('hits').hidden = true; clearTimeout(note.t); $('find').firstElementChild.value = ''; head(); }
	function unpop() { $('pop').hidden = true; $('dots').setAttribute('aria-expanded', 'false'); }
	function tip(x) { $('tip').textContent = x; $('tip').hidden = false; clearTimeout(tip.t); tip.t = setTimeout(function () { $('tip').hidden = true; }, 1800); }
	$('sch').onclick = function () {
		lay(unfind); $('find').hidden = $('veil').hidden = false; head();
		var i = $('find').firstElementChild; i.placeholder = 'ابحث في ' + sites[cur].name; i.focus();
	};
	/* الصفحة خلف طبقة شفافة، وبقية الترويسة والشريط السفلي خارج المربع أيضًا */
	$('veil').onclick = function () { shut(); };
	$('head').addEventListener('click', function (e) { if (over === unfind && !e.target.closest('button,form')) shut(); });
	/* البحث الحيّ: نسأل الصفحة المفتوحة، فتسأل محرّك بحث موقعها وتعيد النتائج */
	function note(x) { $('hits').textContent = ''; var b = document.createElement('p'); b.textContent = x; $('hits').appendChild(b); }
	$('find').firstElementChild.oninput = function () {
		var q = this.value.trim(); clearTimeout(note.t);
		if (q.length < 2) { $('hits').hidden = true; $('hits').textContent = ''; return; }
		$('hits').style.top = gaps().top + 6 + 'px'; if ($('hits').hidden) { note('جارٍ البحث…'); $('hits').hidden = false; }
		note.t = setTimeout(function () { ask(shown, { wq: 'find', q: q }); }, 250);
	};
	function found(d) {
		if (over !== unfind || d.q !== $('find').firstElementChild.value.trim()) return; /* جواب قديم */
		if (d.fail) return note('تعذّر البحث الآن');
		if (!d.items.length) return note('لا توجد نتائج مطابقة');
		$('hits').textContent = '';
		d.items.forEach(function (x) {
			var b = document.createElement('button'), s = document.createElement('span'); b.type = 'button';
			if (/^https?:/.test(x.thumb)) { var i = new Image(); i.src = x.thumb; i.alt = ''; b.appendChild(i); }
			s.appendChild(document.createElement('b')).textContent = x.title; if (x.type) s.appendChild(document.createElement('small')).textContent = x.type; b.appendChild(s);
			b.onclick = function () { shut(function () { open(x.url); }); }; $('hits').appendChild(b);
		});
		var m = document.createElement('button'); m.type = 'button'; m.className = 'more'; m.textContent = 'كل النتائج'; m.onclick = function () { $('find').requestSubmit(); }; $('hits').appendChild(m);
	}
	$('shr').onclick = function () {
		var p = shown;
		if (navigator.share) navigator.share({ title: p.title, url: p.url }).catch(function () {});
		else navigator.clipboard.writeText(p.url).then(function () { tip('نُسخ الرابط'); }, function () { tip('تعذّر النسخ'); });
	};
	$('find').onsubmit = function (e) {
		e.preventDefault(); var q = this.firstElementChild.value.trim(), k = cur;
		if (q) shut(function () { open(sites[k].origin + '/?s=' + encodeURIComponent(q)); });
	};

	/* قائمة الموقع: بطاقات تنزل تحت الترويسة، فيها قائمة الموقع المفتوح كما هي في ترويسته. الأيقونة من الاسم، وأقسام رواق بأيقوناتها في رواق (rw_*_title_icon)، وما لا يُعرف له أيقونة عامة */
	var icons = [
		[/حساب/, '<circle cx="12" cy="8" r="4"/><path d="M4.500 20c.6-3.800 3.700-6 7.500-6s6.900 2.200 7.500 6"/>'],
		[/مصحف|قر[آا]ن/, '<path d="M12 6.500C10 5 7 4.500 3.500 4.500v13.500c3.500 0 6.500.5 8.500 2 2-1.500 5-2 8.500-2V4.500C17 4.500 14 5 12 6.500zM12 6.500V20"/>'],
		[/لعب|ألعاب|العاب/, '<path d="M8 7h8a5 5 0 0 1 4.900 4l.8 4.200a2.600 2.600 0 0 1-4.700 1.900L15.500 15h-7L7 17.100a2.600 2.600 0 0 1-4.700-1.900L3.100 11A5 5 0 0 1 8 7zM8.500 9.500v3M7 11h3M15 11h.01M17 11h.01"/>'],
		[/صغار|طفال|شاشة/, '<rect x="3" y="7.500" width="18" height="12" rx="2.500"/><path d="M8 3.500l4 4 4-4"/>'],
		[/مرئي|فيديو|مقاطع/, '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10.500 9.300v5.400l4.500-2.700z"/>'],
		[/إصدار|اصدار|مطبوع|كتب|كتاب|مكتبة/, '<path d="M4 4.500h4v15H4zM8 4.500h4v15H8zM12.800 5.800l3.900-1 3.800 14.200-3.900 1zM4 8.500h4M8 15.500h4"/>'],
		[/مساق|دور[ةا]|درس|دروس/, '<path d="M21.420 10.922a1 1 0 0 0-.019-1.838L12.830 5.180a2 2 0 0 0-1.660 0L2.600 9.080a1 1 0 0 0 0 1.832l8.570 3.908a2 2 0 0 0 1.660 0z"/><path d="M22 10v6"/><path d="M6 12.500V16a6 3 0 0 0 12 0v-3.500"/>'],
		[/حقيبة|حقائب/, '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>'],
		[/مجموع/, '<path d="M12.830 2.180a2 2 0 0 0-1.660 0L2.600 6.080a1 1 0 0 0 0 1.830l8.580 3.910a2 2 0 0 0 1.660 0l8.580-3.900a1 1 0 0 0 0-1.830z"/><path d="M22 17.650l-9.170 4.160a2 2 0 0 1-1.660 0L2 17.650"/><path d="M22 12.650l-9.170 4.160a2 2 0 0 1-1.660 0L2 12.650"/>'],
		[/دقائق|دقيقة|وقت/, '<rect width="20" height="14" x="2" y="5" rx="3"/><path d="M10 9.500l5 2.500-5 2.500z" fill="currentColor"/>'],
		[/مقال|مدونة|أخبار/, '<path d="M6 3.500h8.500L19 8v12.500H6zM14 3.500V8.500h5M9 12.500h7M9 16h5"/>'],
		[/إذاعة|اذاعة|بودكاست|برامج|حلقات/, '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.500 11a6.500 6.500 0 0 0 13 0M12 17.500V21"/>'],
		[/أناشيد|اناشيد|تلاو|صوت/, '<circle cx="6.500" cy="17.500" r="2.800"/><circle cx="17" cy="15.500" r="2.800"/><path d="M9.300 17.500V6.500l10.500-2v11"/>'],
		[/تطبيق/, '<rect x="4" y="4" width="6.500" height="6.500" rx="1.500"/><rect x="13.500" y="4" width="6.500" height="6.500" rx="1.500"/><rect x="4" y="13.500" width="6.500" height="6.500" rx="1.500"/><rect x="13.500" y="13.500" width="6.500" height="6.500" rx="1.500"/>'],
		[/متجر/, '<path d="M5.500 8h13l1 12h-15zM9 8V7a3 3 0 0 1 6 0v1"/>'],
		[/تواصل|راسل|اتصل/, '<rect x="3" y="5.500" width="18" height="13" rx="2.500"/><path d="M4 7.500l8 6 8-6"/>'],
		[/من نحن|عن /, '<circle cx="12" cy="12" r="8.500"/><path d="M12 11v5M12 8h.01"/>'],
		[/./, '<path d="M7 4h10a1 1 0 0 1 1 1v15l-6-4-6 4V5a1 1 0 0 1 1-1z"/>']
	];
	function card(box, text, act) {
		var b = document.createElement('button'), i = document.createElement('i'); b.type = 'button'; i.setAttribute('aria-hidden', 'true');
		i.innerHTML = '<svg viewBox="0 0 24 24">' + (icons.filter(function (x) { return x[0].test(text); })[0] || icons[icons.length - 1])[1] + '</svg>';
		b.appendChild(i); b.appendChild(document.createTextNode(text)); b.style.setProperty('--i', box.children.length);
		b.onclick = function () {
			if (box.className) return; box.className = 'go'; b.classList.add('pick'); if (navigator.vibrate) navigator.vibrate(8);
			setTimeout(function () { if (over === unside) act(); }, matchMedia('(prefers-reduced-motion:reduce)').matches ? 0 : 170);
		};
		box.appendChild(b); return b;
	}
	function unside() { var f = $('side'); f.classList.remove('open'); f.firstElementChild.style.transform = f.firstElementChild.style.transition = ''; $('menu').setAttribute('aria-expanded', 'false'); clearTimeout(unside.t); unside.t = setTimeout(function () { f.hidden = true; }, 220); each('#view,#tabs,#now,#head', function (e) { e.inert = false; }); }
	/* مكانها تحت الترويسة وشريط الصوت وشريط انقطاع الاتصال، ويُعاد إن ظهر أحدهما أو اختفى وهي مفتوحة (spread). بلا قياس: شريط الصوت ينزل بحركة تبدأ من صفر */
	function place() { var g = gaps(), d = $('side').firstElementChild.style; d.marginTop = g.top + 8 + 'px'; d.maxHeight = 'calc(100% - ' + (g.top + g.bottom + 16) + 'px)'; }
	$('menu').onclick = function () {
		var f = $('side'), box = f.querySelector('nav'), p = shown, x = sites[cur], here = new URL(p.url, x.origin); box.textContent = box.className = '';
		/* بلا المواقع التي في الشريط السفلي. أما «تطبيقات» و«ألعاب الصغار» في وقار فتبقيان لتطابق قائمة الموقع. وأي رابط خارجي غيرها يبقى ويفتح منفصلًا */
		(p.menu || []).filter(function (m) { return (cur === 'w' && new URL(m.url).origin === x.origin) || !dup(m.url, x.origin); }).forEach(function (m) {
			var u = new URL(m.url), b = card(box, m.t, function () { if (origins.indexOf(u.origin) < 0) { window.open(m.url, '_blank', 'noopener'); return shut(); } shut(function () { open(m.url); }); });
			if (!u.hash && u.pathname !== '/' && u.origin === here.origin && u.search === here.search && u.pathname.replace(/\/$/, '') === here.pathname.replace(/\/$/, '')) b.setAttribute('aria-current', 'page');
		});
		if (p.account) card(box, p.account, function () { shut(function () { ask(p, { wq: 'account' }); }); });
		if (!box.firstChild) return;
		clearTimeout(unside.t); f.firstElementChild.style.transform = ''; place(); f.hidden = false; f.offsetWidth; f.classList.add('open'); $('menu').setAttribute('aria-expanded', 'true'); lay(unside);
		each('#view,#tabs,#now,#head', function (e) { e.inert = true; }); box.querySelector('button').focus({ preventScroll: true });
	};
	$('side').onclick = function (e) { if (e.target === this) shut(); };
	/* السحب في أي اتجاه يغلقها وتخرج معه، من البطاقات أو مما حولها. وإن كانت أطول من الشاشة فالسحب الرأسي يمرّرها، والجانبي يغلق */
	(function (f) {
		var d = f.firstElementChild, a = null, x = 0, y = 0;
		f.addEventListener('touchstart', function (e) { a = e.touches.length === 1 && over === unside ? e.touches[0] : null; x = y = 0; }, { passive: true });
		f.addEventListener('touchmove', function (e) {
			if (!a) return; var t = e.touches[0]; x = t.clientX - a.clientX; y = t.clientY - a.clientY;
			if (d.scrollHeight > d.clientHeight + 1) { if (Math.abs(y) > Math.abs(x)) { a = null; d.style.transition = d.style.transform = ''; return; } y = 0; }
			d.style.transition = 'none'; d.style.transform = 'translate(' + x + 'px,' + y + 'px)';
		}, { passive: true });
		f.addEventListener('touchend', function () {
			if (!a) return; a = null; d.style.transition = d.style.transform = '';
			if (Math.hypot(x, y) > 45 && over === unside) { shut(); d.style.transform = 'translate(' + x * 2.5 + 'px,' + y * 2.5 + 'px)'; }
		});
		f.addEventListener('touchcancel', function () { a = null; d.style.transition = d.style.transform = ''; });
	})($('side'));
	/* النقاط: إعدادات التطبيق كله، وهي نفسها في كل موقع. تنزل تحت الترويسة وشريط الصوت */
	$('dots').onclick = function () {
		var box = $('pop').firstElementChild; box.innerHTML = '<h2>إعدادات التطبيق</h2>';
		[['s', 'تشغيل الحلقة التالية تلقائيًا', sites.s && sites.s.name], ['r', 'تشغيل الدرس التالي تلقائيًا', sites.r && sites.r.name + '، في الدورة نفسها'], ['away', 'استمرار الصوت عند الخروج', 'عند فتح موقع آخر من الشريط']].filter(function (x) { return x[0] === 'away' || sites[x[0]]; }).forEach(function (x) {
			var b = document.createElement('button'); b.type = 'button'; b.className = 'sw'; b.setAttribute('role', 'menuitemcheckbox'); b.setAttribute('aria-checked', set[x[0]]);
			b.innerHTML = '<span><b></b><small></small></span><i></i>'; b.querySelector('b').textContent = x[1]; b.querySelector('small').textContent = x[2];
			b.onclick = function () { b.setAttribute('aria-checked', flip(x[0])); }; box.appendChild(b);
		});
		box.style.top = gaps().top + 6 + 'px'; $('pop').hidden = false; $('dots').setAttribute('aria-expanded', 'true'); lay(unpop); box.querySelector('button').focus({ preventScroll: true });
	};
	$('pop').onclick = function (e) { if (e.target === this) shut(); };
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') shut(); });
	/* لكل خطوة رجوع ممكنة خانة في سجل المتصفح */
	function entries() {
		var need = sites[cur].stack.length - 1 + (cur !== 'w' ? sites.w.stack.length : 0);
		do { n++; history.pushState({ n: n }, ''); } while (n < need);
	}
	function go(k) {
		if (over) return shut(function () { go(k); });
		if (k === cur) return; show(k); entries();
	}
	function open(url, y) {
		var o = new URL(url).origin, k = Object.keys(sites).filter(function (x) { return sites[x].origin === o; })[0], s = sites[k];
		if (!k) return;
		if (k !== cur && new URL(url).pathname === '/') return go(k); /* رابط إلى رئيسية موقع آخر: كما تُرك */
		if (top(s) && top(s).url === url) { if (k !== cur) go(k); return; }
		if (k === cur) top(s).y = y || 0;
		s.stack.push({ url: url, y: 0 }); show(k); entries();
	}
	function back() {
		var s = sites[cur];
		if (over) { s = over; over = null; return s(); }
		if (s.stack.length > 1) { drop(s.stack.pop()); return show(cur); }
		if (cur !== 'w') return show('w');
		if (n > 0) { folding = true; history.go(-n); } /* أول صفحة في وقار: نطوي ما بقي، فالضغطة التالية تغلق التطبيق */
	}
	/* الشعار في الترويسة: رئيسية الموقع المفتوح، وزر الرجوع يعيد إلى الصفحة. ومن كان فيها يصعد إلى أولها (#top لأن رواق والإذاعة من عنوان آخر فلا نمرّرهما مباشرة) */
	function home() {
		if (over) return shut(home);
		var p = shown, u = new URL(p.url);
		if (u.pathname !== '/' || u.search) return open(u.origin + '/');
		if (p.frame && p.ready) p.frame.contentWindow.location.replace(u.origin + '/#top');
	}
	$('ava').onclick = home;
	$('ava').onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); home(); } };
	/* الهاتف يغلق التطبيق في الخلفية ليوفّر الذاكرة، فتضيع صفحات المواقع كلها. نحفظها عند الخروج، وتعود إن فُتح التطبيق خلال 3 ساعات */
	function store() {
		var o = { at: Date.now(), cur: cur, s: {} };
		Object.keys(sites).forEach(function (k) { o.s[k] = sites[k].stack.slice(-6).map(function (p) {
			var y = p.y; if (p.ready) try { y = p.frame.contentWindow.scrollY; } catch (e) {} /* وقار وحده يُقرأ موضعه */
			return { url: p.url, y: y || 0 };
		}); });
		try { localStorage.setItem('wq:open', JSON.stringify(o)); } catch (e) {}
	}
	function restore() {
		try {
			var o = JSON.parse(localStorage.getItem('wq:open'));
			if (!o || !sites[o.cur] || !(Date.now() - o.at < 108e5)) return false;
			Object.keys(sites).forEach(function (k) { sites[k].stack = (o.s[k] || []).filter(function (p) { return new URL(p.url).origin === sites[k].origin; }).map(function (p) { return { url: p.url, y: +p.y || 0 }; }); });
			if (!sites.w.stack.length) sites.w.stack.push({ url: sites.w.origin + '/', y: 0 });
			show(o.cur); if (cur !== 'w' || sites.w.stack.length > 1) entries(); return true;
		} catch (e) { cur = ''; shown = null; Object.keys(sites).forEach(function (k) { sites[k].stack.forEach(drop); sites[k].stack = []; }); return false; }
	}
	document.addEventListener('visibilitychange', function () { if (document.hidden) store(); });
	window.addEventListener('pagehide', store);
	history.replaceState({ n: 0 }, '');
	window.addEventListener('popstate', function () {
		var s = history.state;
		if (!s || s.n === undefined) return;
		var fwd = s.n > n; n = s.n;
		if (folding) { folding = false; if (after) { s = after; after = null; s(); } return; }
		if (!fwd) back();
	});
	$('tabs').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b && b.dataset.site) go(b.dataset.site); });
	/* ---------- نافذة التطبيقات: من اللوحة. ورواق والإذاعة لا يتكرران فيها لأنهما في الشريط ---------- */
	var apps = C.apps, appsPage = C.appsPage;
	/* هل يؤدي الرابط إلى ما في الشريط السفلي؟ موقع من المواقع، أو تطبيق في النافذة، أو صفحة التطبيقات نفسها */
	function dup(url, own) {
		var u = new URL(url), path = u.origin + u.pathname;
		if (origins.indexOf(u.origin) > -1 && u.origin !== own && u.pathname === '/') return true;
		if (u.origin === sites.w.origin && u.pathname === '/' && /^#(apps|games)$/.test(u.hash)) return true; /* في رئيسية وقار: القسمان أنفسهما */
		return path === appsPage || apps.some(function (x) { var y = new URL(x.url); return origins.indexOf(y.origin) > -1 ? path === y.origin + y.pathname : u.origin === y.origin; });
	}
	apps.forEach(function (x) {
		var l = document.createElement('a'), i = new Image(), inside = origins.indexOf(new URL(x.url).origin) > -1; l.href = x.url;
		i.src = x.icon; i.alt = ''; l.appendChild(document.createElement('span')).appendChild(i); l.appendChild(document.createTextNode(x.name));
		if (!inside) { l.target = '_blank'; l.rel = 'noopener'; }
		l.onclick = function (e) { if (!inside) return shut(); e.preventDefault(); shut(function () { open(x.url); }); };
		document.querySelector('#apps .list').appendChild(l);
	});
	function unapps() { var f = $('apps'); f.classList.remove('open'); $('appb').setAttribute('aria-expanded', 'false'); clearTimeout(unapps.t); unapps.t = setTimeout(function () { f.hidden = true; }, 260); }
	$('appb').onclick = function () {
		if (over === unapps) return shut();
		if (over) return shut(function () { $('appb').onclick(); });
		var f = $('apps'); clearTimeout(unapps.t); f.hidden = false; f.offsetWidth; f.classList.add('open'); this.setAttribute('aria-expanded', 'true'); lay(unapps);
	};
	$('apps').onclick = function (e) { if (e.target === this) shut(); };
	/* ---------- الصوت ---------- */
	var a = new Audio(), t = null, drag = false, saved = 0, rate = 1, loud = 1, RATES = [0.5, 1, 1.2, 1.5, 1.7, 2];
	/* الآيفون لا يسمح لصفحة ويب بتغيير مستوى الصوت، فيبقى الزر للكتم */
	a.volume = .5; var canVol = a.volume === .5; a.volume = 1; document.body.classList.toggle('novol', !canVol);
	try { loud = Math.min(1, Math.max(0, +(localStorage.getItem('wq:vol') || 1))); if (canVol) a.volume = loud; } catch (e) {}
	a.preload = 'none';
	/* خيارات المستمع. الافتراضي ما يحدث اليوم: الإذاعة تنتقل للتالي، ورواق يقف. away: يستمر الصوت عند الخروج إلى موقع آخر */
	var set = { s: true, r: false, w: false, away: true };
	try { var was = JSON.parse(localStorage.getItem('wq:set')) || {}; Object.keys(set).forEach(function (x) { if (typeof was[x] === 'boolean') set[x] = was[x]; }); } catch (e) {}
	function flip(x) { set[x] = !set[x]; try { localStorage.setItem('wq:set', JSON.stringify(set)); } catch (e) {} draw(); return set[x]; }
	/* الجار في القائمة التي بدأ منها الصوت: لا يخرج منها إلى موقع آخر */
	function near(d) { var l = t && t.list || [], i = l.map(function (x) { return x.id || x.src; }).indexOf(t && (t.id || t.src)); return i < 0 ? null : l[i + d] || null; }
	function step(d) {
		var x = near(d);
		if (d < 0 && (a.currentTime > 3 || !x || !x.src)) { a.currentTime = 0; draw(); return true; } /* كالمعتاد: السابق بعد البداية يعيد المقطع نفسه */
		if (!x || !x.src) return false;
		track({ src: x.src, id: x.id, alts: x.alts, title: x.title, url: x.url, k: t.k, list: t.list }); return true;
	}
	function clock(x) { x = Math.floor(x || 0); return Math.floor(x / 60) + ':' + ('0' + x % 60).slice(-2); }
	function now(x) { return Object.assign({ wq: 'track', src: t && t.src, id: t && t.k === 's' ? t.id : '', playing: !!t && !a.paused, t: a.currentTime || t && t.at || 0, d: a.duration || 0, rate: rate }, x); }
	function tell() { Object.keys(sites).forEach(function (k) { sites[k].stack.forEach(function (p) { send(p, now()); }); }); }
	function keep() { try { if (t) localStorage.setItem('wq:now', JSON.stringify({ src: t.src, id: t.id, alts: t.alts, title: t.title, url: t.url, k: t.k, list: t.list, at: a.ended ? 0 : a.currentTime || t.at || 0 })); else localStorage.removeItem('wq:now'); } catch (e) {} }
	function each(q, f) { [].forEach.call(document.querySelectorAll(q), f); }
	/* شريط المشغّل: ينزل ويصعد بنعومة. وعند فتح التطبيق يكون في مكانه بلا حركة */
	function strip(on) {
		var b = $('now'), r = b.firstElementChild;
		if (strip.on === on) return;
		clearTimeout(strip.t);
		if (on) { b.hidden = false; r.style.transition = strip.on === undefined ? 'none' : ''; r.offsetWidth; b.classList.add('open'); }
		else { r.style.transition = ''; b.classList.remove('open'); if (strip.on) strip.t = setTimeout(function () { b.hidden = true; }, 320); else b.hidden = true; }
		strip.on = on;
	}
	function draw() {
		strip(!!t); spread(); document.body.classList.toggle('on', !a.paused);
		each('.tog', function (b) { b.setAttribute('aria-label', a.paused ? 'تشغيل' : 'إيقاف مؤقت'); });
		each('.spd', function (b) { b.textContent = rate + '×'; b.classList.toggle('fast', rate !== 1); });
		each('.vol', function (b) { b.classList.toggle('mute', a.muted || !a.volume); b.classList.toggle('low', a.volume < .5); });
		each('.vrng', function (i) { var v = a.muted ? 0 : a.volume * 100; i.value = v; i.style.setProperty('--p', v + '%'); });
		if (!t) return;
		var k = t.k || 's'; each('.src', function (x) { x.textContent = sites[k].tag; x.className = 'src ' + k; });
		$('fs').textContent = sites[k].name; document.querySelector('.art img').src = sites[k].art;
		var nx = near(1), au = $('auto'); au.hidden = !(t.list && t.list.length > 1); $('next').disabled = !nx || !nx.src; au.setAttribute('aria-checked', !!set[k]);
		au.querySelector('small').textContent = !nx ? 'هذا آخر مقطع في القائمة' : nx.src ? 'التالي: ' + nx.title : 'التالي فيديو: ' + nx.title;
		var d = a.duration || 0, at = drag ? $('seek').value / 1000 * d : a.currentTime || t.at || 0, p = d ? at / d : 0;
		$('ttl').firstElementChild.textContent = $('ft').textContent = t.title;
		$('cur').textContent = clock(at); $('dur').textContent = d ? clock(d) : '--:--';
		if (!drag) $('seek').value = p * 1000;
		$('seek').style.setProperty('--p', p * 100 + '%'); $('line').style.setProperty('--p', p * 100 + '%');
	}
	function play() { if (a.error && t) { renew(); return; } a.playbackRate = a.defaultPlaybackRate = rate; var p = a.play(); if (p) p.catch(function () { draw(); }); }
	/* لا يسمح المتصفح بقياس شدة الصوت إلا لملف طُلب بهذه الصفة ويأذن بها مصدره. درايف يأذن، وغيره يُطلب كالمعتاد كي لا يُرفض تشغيله */
	function put(u) {
		if (a.captureStream) {
			var h = ''; try { h = new URL(u, location.href).hostname; } catch (e) {}
			if ((t.k || 's') === 's' && (/^blob:/.test(u) || h === location.hostname || h === 'www.googleapis.com' || h === 'drive.usercontent.google.com')) a.crossOrigin = 'anonymous';
			else a.removeAttribute('crossorigin');
		}
		a.src = u;
	}
	function track(x) {
		if (t && t.k === x.k && t.src === x.src) { if (x.list.length > 1) t.list = x.list; if (a.paused) play(); else a.pause(); return; }
		t = x; t.no = 0; put(source(t.src)); play(); draw();
		if ('mediaSession' in navigator) navigator.mediaSession.metadata = new MediaMetadata({ title: t.title, artist: sites[t.k].name, artwork: [{ src: sites[t.k].art }] });
		wire();
	}
	/* شاشة القفل: التالي والسابق */
	function wire() {
		if (!('mediaSession' in navigator)) return;
		var x = near(1), l = t.list && t.list.length > 1;
		try { navigator.mediaSession.setActionHandler('nexttrack', x && x.src ? function () { step(1); } : null); navigator.mediaSession.setActionHandler('previoustrack', l ? function () { step(-1); } : null); } catch (e) {}
	}
	function close() { a.pause(); t = null; source(''); hush(); a.removeAttribute('src'); a.load(); keep(); draw(); tell(); }
	['play', 'pause', 'ended'].forEach(function (x) { a.addEventListener(x, function () { if (x === 'play') send(shown, { wq: 'stop' }); keep(); draw(); tell(); }); });
	a.addEventListener('ended', function () { if (!t || !set[t.k] || !step(1)) hush(); }); /* في الحدث نفسه: هذا ما يُسمح به والشاشة مقفلة */
	/* رفض المصدر الرابط: نجرّب بدائله من الموضع نفسه، ثم نخبر المستمع */
	a.addEventListener('error', function () {
		if (!t || !a.getAttribute('src')) return;
		var x = blob ? t.src : (t.alts || [])[t.no = t.no || 0]; if (blob) source(''); else t.no++;
		t.at = a.currentTime || t.at;
		if (x) { put(x); play(); } else if (a.paused) fail(); else cutoff(t);
	});
	function fail() { t.lost = 0; a.pause(); hush(); tip('تعذّر تشغيل هذا الصوت'); sites[t.k].stack.forEach(function (p) { send(p, now({ fail: 1 })); }); }
	/* ---------- التتابع والشاشة مغلقة ----------
	   الهاتف ينيم الصفحة متى سكت الصوت، فطلب التالي عند نهاية الجاري قد لا يصل. لذلك:
	   1) يُجلب التالي كاملًا في آخر دقيقتين فيبدأ من الذاكرة. ولا يُجلب شيء إن كان الانتقال التلقائي مطفأ، ولا ملف أكبر من 48 ميغابايت.
	   2) إن لم يجهز (ملف كبير أو اتصال بطيء) يسدّ صوت صامت ما بينهما، دقيقة على الأكثر.
	   3) إن انقطع الاتصال نفسه يُعاد الطلب من الموضع نفسه حتى خمس دقائق. */
	var ahead = null, blob = '', gap = null;
	function unready() { if (!ahead) return; ahead.ctl.abort(); if (ahead.url) URL.revokeObjectURL(ahead.url); ahead = null; }
	function prepare() {
		var x = t && set[t.k] && near(1), left = (a.duration - a.currentTime) / rate, q = ahead;
		if (!x || !x.src) return unready();
		if (a.paused || !(left < 120)) return;
		if (left < 2 && !(q && q.src === x.src && q.url)) fill();
		if (q && q.src === x.src && (q.busy || q.url || q.no > 4 || Date.now() - q.at < 15000)) return;
		var no = q && q.src === x.src ? q.no : 0; unready();
		q = ahead = { src: x.src, url: '', busy: true, no: no + 1, at: Date.now(), ctl: new AbortController() };
		fetch(q.src, { signal: q.ctl.signal, credentials: 'omit' }).then(function (r) {
			var size = +r.headers.get('content-length');
			if (r.ok && size && size <= 48 * 1048576 && /^(audio|video)\/|octet-stream/i.test(r.headers.get('content-type'))) return r.blob();
			q.no = 9; q.ctl.abort(); /* لا يصلح للتجهيز: يُشغَّل من رابطه كالمعتاد */
		}).then(function (b) { if (b && b.size && ahead === q) q.url = URL.createObjectURL(b); }).catch(function () {}).then(function () { q.busy = false; q.at = Date.now(); });
	}
	/* مصدر المقطع: ملفه المجهّز إن وُجد وإلا رابطه. ويُحرَّر ما قبله من الذاكرة */
	function source(src) {
		var old = blob; blob = '';
		if (ahead && ahead.src === src && ahead.url) { blob = ahead.url; ahead = null; } else unready();
		if (old) setTimeout(function () { URL.revokeObjectURL(old); }, 1000);
		return blob || src;
	}
	function fill() {
		clearTimeout(hush.t); hush.t = setTimeout(hush, 60000);
		if (!gap) { /* 10 ثوانٍ صامتة تُصنع هنا بلا ملف */
			var v = new DataView(new ArrayBuffer(80044)), i = 44; for (; i < 80044; i++) v.setUint8(i, 128);
			[[0, 0x52494646], [8, 0x57415645], [12, 0x666d7420], [36, 0x64617461]].forEach(function (x) { v.setUint32(x[0], x[1]); });
			[[4, 80036], [16, 16], [20, 65537], [24, 8000], [28, 8000], [32, 524289], [40, 80000]].forEach(function (x) { v.setUint32(x[0], x[1], true); });
			gap = new Audio(URL.createObjectURL(new Blob([v], { type: 'audio/wav' }))); gap.loop = true;
			/* زر شاشة القفل يتحكم في المقطع لا في الصامت */
			if ('mediaSession' in navigator) try { navigator.mediaSession.setActionHandler('play', function () { play(); }); navigator.mediaSession.setActionHandler('pause', function () { a.pause(); hush(); }); } catch (e) {}
		}
		if (gap.paused) gap.play().catch(function () {});
	}
	function hush() { clearTimeout(hush.t); if (gap) gap.pause(); }
	/* من الرابط الأصلي والموضع نفسه */
	function renew() { t.at = a.currentTime || t.at; t.no = 0; source(''); put(t.src); play(); }
	/* فشلت الروابط كلها: إن كان موقعنا يجيب فالعطل في الملف، وإلا فالاتصال مقطوع فننتظر عودته */
	function cutoff(x) {
		x.lost = x.lost || Date.now(); fill();
		fetch(C.base + '?wqapp=head', { credentials: 'omit', cache: 'no-store' }).then(function () { return true; }, function () { return false; }).then(function (up) {
			if (t !== x || a.paused || !a.error) return;
			if (up && x.up || Date.now() - x.lost > 300000) return fail();
			x.up = up; setTimeout(function () { if (t === x && !a.paused && a.error) renew(); }, up ? 0 : 4000);
		});
	}
	/* ---------- موجة الإذاعة تتبع الصوت ----------
	   الصوت هنا والموجة في صفحة الإذاعة (assets/rn.js)، فتُقاس شدته هنا وتُرسل إليها: [العامة، المنخفض، الأوسط، الحاد].
	   تُقرأ من نسخة جانبية فلا يمرّ الصوت المسموع من هنا، ولا يعمل شيء إلا والإذاعة ظاهرة ومقطعها يعمل. والآيفون لا يدعمها فتبقى موجته مرسومة */
	var wave = (function () {
		var AC = window.AudioContext || window.webkitAudioContext, ctx = null, an, node, trk, from = '', bad = '', T, F, peak = .05, zero = 0, last = 0, run = false;
		function need() { return !!(a.captureStream && AC && t && (t.k || 's') === 's' && !a.paused && !document.hidden && shown && shown.ear && shown.frame); }
		function plug() {
			var u = a.currentSrc;
			if (u === bad) return false;
			try {
				if (!ctx) { ctx = new AC(); an = ctx.createAnalyser(); an.fftSize = 1024; an.smoothingTimeConstant = .5; T = new Uint8Array(an.fftSize); F = new Uint8Array(an.frequencyBinCount); }
				if (ctx.state !== 'running') ctx.resume().catch(function () {});
				if (from === u && trk && trk.readyState !== 'ended') return true;
				var x = a.captureStream().getAudioTracks().filter(function (y) { return y.readyState === 'live' && y !== trk; }).pop(); /* لكل مقطع مساره */
				if (!x) return false;
				if (node) node.disconnect();
				node = ctx.createMediaStreamSource(new MediaStream([x])); node.connect(an);
				trk = x; from = u; zero = 0; peak = .05; return true;
			} catch (e) { bad = u; return false; }
		}
		function band(f, g) { var s = 0, w = ctx.sampleRate / an.fftSize, i = Math.max(1, Math.round(f / w)), e = Math.round(g / w), c = e - i; for (; i < e; i++) s += F[i]; return Math.round(s / c / 2.55) / 100; }
		function frame(ms) {
			if (!need()) { run = false; if (ctx && ctx.state === 'running') ctx.suspend().catch(function () {}); return; }
			requestAnimationFrame(frame);
			if (ms - last < 30) return;
			var dt = Math.min(.12, (ms - last) / 1000), s = 0, i; last = ms;
			if (a.readyState < 3 || !plug() || ctx.state !== 'running') return;
			an.getByteTimeDomainData(T);
			for (i = 0; i < T.length; i++) s += Math.pow((T[i] - 128) / 128, 2);
			s = Math.sqrt(s / T.length);
			zero = s > 0 ? 0 : zero + dt; if (zero > 4) return; /* صمت تام طويل: تُرسم الموجة حتى يعود الصوت */
			peak = Math.max(s, peak - peak * dt * .06, .05);
			an.getByteFrequencyData(F);
			send(shown, { wq: 'level', v: [Math.round(Math.min(1, Math.pow(s / peak, .8)) * 1000) / 1000, band(80, 400), band(400, 1600), band(1600, 5000)] });
		}
		return function () { if (!run && need()) { run = true; requestAnimationFrame(frame); } };
	})();
	a.addEventListener('playing', wave); document.addEventListener('visibilitychange', wave);
	a.addEventListener('timeupdate', prepare);
	a.addEventListener('waiting', function () { if (t) t.wait = Date.now(); if (document.hidden) fill(); });
	a.addEventListener('playing', function () { hush(); if (t) t.lost = t.up = 0; });
	a.addEventListener('pause', function () { if (!a.ended) hush(); });
	/* فُتحت الشاشة والطلب عالق منذ نامت الصفحة: يُعاد */
	document.addEventListener('visibilitychange', function () { if (!document.hidden && t && !a.paused && !a.error && a.readyState < 3 && Date.now() - (t.wait || 0) > 10000) renew(); });
	$('next').onclick = function () { step(1); }; $('prev').onclick = function () { step(-1); };
	$('auto').onclick = function () { flip(t.k); };
	a.addEventListener('timeupdate', function () { draw(); if (t) sites[t.k].stack.forEach(function (p) { send(p, now()); }); if (Date.now() - saved > 5000) { saved = Date.now(); keep(); } });
	a.addEventListener('loadedmetadata', function () { if (t && t.at) { a.currentTime = t.at; t.at = 0; } draw(); });
	each('.tog', function (b) { b.onclick = function () { if (a.paused) play(); else a.pause(); }; });
	/* نافذة صغيرة عند الزر: مستوى الصوت أو السرعة. وفوق المشغّل الكامل تُغلق وحدها ويبقى مفتوحًا */
	function unmini() { $('mini').hidden = true; }
	function mini(b, cls) {
		var m = $('mini'), x = m.firstElementChild, q = b.getBoundingClientRect(), up = $('full').classList.contains('open');
		x.className = cls; x.textContent = ''; m.classList.toggle('up', up); m.hidden = false;
		setTimeout(function () { var w = x.offsetWidth, l = Math.max(8, Math.min(innerWidth - w - 8, q.left + q.width / 2 - w / 2)); x.style.left = l + 'px'; x.style.top = up ? 'auto' : q.bottom + 6 + 'px'; x.style.bottom = up ? innerHeight - q.top + 6 + 'px' : 'auto'; }, 0);
		if (!up) lay(unmini);
		return x;
	}
	function mend(then) { if (over === unmini) shut(then); else { unmini(); if (then) then(); } }
	$('mini').onclick = function (e) { if (e.target === this) mend(); };
	function setRate(x) { rate = x; a.playbackRate = a.defaultPlaybackRate = rate; draw(); }
	function speeds(b) {
		var x = mini(b, 'sbox'); x.setAttribute('role', 'menu');
		RATES.forEach(function (v) {
			var o = document.createElement('button'); o.type = 'button'; o.setAttribute('role', 'menuitemradio'); o.setAttribute('aria-checked', v === rate);
			o.innerHTML = '<span>' + v + '×</span>' + (v === 1 ? 'عادية' : v === 0.5 ? 'بطيئة' : v === 2 ? 'سريعة' : '');
			o.onclick = function () { setRate(v); mend(); }; x.appendChild(o);
		});
	}
	/* كما في تليجرام: ضغطة تبدّل السرعة، والمطوّلة تفتح الخيارات */
	each('.spd', function (b) {
		var h = 0, held = false;
		b.addEventListener('pointerdown', function () { held = false; h = setTimeout(function () { held = true; speeds(b); }, 420); });
		['pointerup', 'pointerleave', 'pointercancel'].forEach(function (x) { b.addEventListener(x, function () { clearTimeout(h); }); });
		b.oncontextmenu = function (e) { e.preventDefault(); };
		b.onclick = function () { if (held) { held = false; return; } setRate(rate === 1 ? 1.5 : rate === 1.5 ? 2 : 1); };
	});
	function setVol(v) { a.muted = false; a.volume = loud = v; try { localStorage.setItem('wq:vol', v); } catch (e) {} draw(); }
	function mute() { if (!a.muted && !a.volume) setVol(1); else a.muted = !a.muted; draw(); }
	$('volb').onclick = function () {
		if (!canVol) return mute();
		var x = mini(this, 'vbox'), b = this.cloneNode(true), r = document.querySelector('.vrow .vrng').cloneNode(true);
		b.removeAttribute('id'); b.setAttribute('aria-label', 'كتم الصوت'); b.onclick = mute; x.appendChild(b); x.appendChild(r); ranges(); draw(); r.focus({ preventScroll: true });
	};
	function ranges() { each('.vrng', function (i) { i.oninput = function () { setVol(this.value / 100); }; }); }
	ranges();
	each('[data-skip]', function (b) { b.onclick = function () { if (a.duration) a.currentTime = Math.max(0, Math.min(a.duration, a.currentTime + +b.dataset.skip)); }; });
	$('cls').onclick = close;
	/* المشغّل الكامل: له خانة في السجل، فزر الرجوع يغلقه */
	function sheet(on) {
		var f = $('full'); clearTimeout(sheet.t); f.classList.remove('drag'); f.style.background = f.firstElementChild.style.transform = '';
		if (on) { f.hidden = false; f.offsetWidth; f.classList.add('open'); } else { f.classList.remove('open'); sheet.t = setTimeout(function () { f.hidden = true; }, 300); }
		 each('#view,#tabs,#now,#head', function (e) { e.inert = on; }); (on ? document.querySelector('#full .tog') : $('ttl')).focus({ preventScroll: true }); }
	function unfull() { unmini(); sheet(false); }
	$('ttl').onclick = function () { if (!t) return; if (over) return shut(function () { $('ttl').onclick(); }); sheet(true); lay(unfull); };
	/* السحب للأسفل يغلق: مسافة كافية أو حركة سريعة، وإلا عاد إلى مكانه */
	(function () {
		var f = $('full'), box = f.firstElementChild, y0 = null, t0 = 0, dy = 0, moved = false;
		box.addEventListener('pointerdown', function (e) { moved = false; if (e.button || e.target.closest('input') || e.target.closest('button:not(.grab)') || box.scrollTop > 0) return; y0 = e.clientY; t0 = e.timeStamp; dy = 0; });
		box.addEventListener('pointermove', function (e) {
			if (y0 === null) return;
			dy = Math.max(0, e.clientY - y0);
			if (!moved && dy < 6) return;
			if (!moved) { moved = true; f.classList.add('drag'); box.setPointerCapture(e.pointerId); }
			box.style.transform = 'translateY(' + dy + 'px)'; f.style.background = 'rgba(0,22,28,' + .45 * Math.max(0, 1 - dy / box.offsetHeight) + ')';
		});
		function end(e) {
			if (y0 === null) return; y0 = null;
			if (!moved) return;
			f.classList.remove('drag'); f.offsetWidth;
			if (e.type === 'pointerup' && (dy > box.offsetHeight / 4 || dy > 40 && dy / (e.timeStamp - t0) > .5)) shut(); else { box.style.transform = ''; f.style.background = ''; }
		}
		box.addEventListener('pointerup', end); box.addEventListener('pointercancel', end);
		f.addEventListener('click', function (e) { if (moved) { moved = false; e.stopPropagation(); e.preventDefault(); } }, true);
	})();
	$('page').onclick = function () { shut(function () { open(t.url); }); };
	$('full').onclick = function (e) { if (e.target === this || e.target.closest('[data-shut]')) shut(); };
	$('seek').oninput = function () { drag = true; draw(); };
	$('seek').onchange = function () { drag = false; if (a.duration) a.currentTime = this.value / 1000 * a.duration; };
	try { t = JSON.parse(localStorage.getItem('wq:now')); if (t) put(t.src); } catch (e) {} /* آخر مذاع يعود متوقفًا على موضعه */
	/* ---------- التحديث بالسحب ---------- */
	function pull(d, run) {
		var x = $('pull'), q = Math.max(0, Math.min(90, +d || 0)); clearTimeout(pull.t);
		x.className = run ? 'run' : q ? 'drag' : ''; x.style.transform = run ? 'translateY(62px)' : q ? 'translateY(' + q + 'px)' : ''; x.style.setProperty('--a', q * 3.500 + 'deg'); x.style.opacity = run ? 1 : q / 60;
		if (run) pull.t = setTimeout(pull, 10000);
	}
	/* ---------- رسائل المواقع ---------- */
	window.addEventListener('message', function (e) {
		var d = e.data, k, p;
		Object.keys(sites).forEach(function (x) { sites[x].stack.forEach(function (q) { if (q.frame && q.frame.contentWindow === e.source && sites[x].origin === e.origin) { k = x; p = q; } }); });
		if (!p || !d) return;
		if (d.wq === 'ear') { p.ear = true; wave(); }
		if (d.wq === 'up') { p.up = !!d.up; if (p === shown) head(); }
		if (d.wq === 'pull' && p === shown) pull(d.d, d.run);
		if (d.wq === 'hi' && p === shown) pull(0);
		if (d.wq === 'hi') { /* أول تحميل، أو انتقال داخل الصفحة لم يمر بنا (مثل إرسال نموذج) فيبقى في إطارها */
			send(p, { wq: 'app', hosts: origins, gaps: gaps(), y: p.seen ? 0 : p.y }); p.seen = true; p.url = d.url; p.title = d.title; p.sub = d.sub; p.menu = d.menu; p.account = d.account; p.over = d.over; p.up = true; p.ready = true; p.away = false; away(p); p.wide = false; p.saved = d.saved; if (p.todo) { send(p, p.todo); p.todo = null; } if (p === shown) document.body.classList.remove('wide'); tell(); if (p === shown) setTimeout(function () { reveal(p); }, 80); /* مهلة رسم */
		}
		if (d.wq === 'none') { p.ready = p.saved = p.none = true; reveal(p); }
		if (d.wq === 'nav' && p === shown) open(d.url, d.y);
		if (d.wq === 'cmd' && t && t.k === k) { /* مشغّل الموقع يتحكم في الصوت */
			if (d.x === 'play') play(); if (d.x === 'pause') a.pause(); if (d.x === 'rate' && d.t > 0 && d.t <= 3) setRate(+d.t);
			if (d.x === 'seek' && isFinite(d.t)) { if (a.duration) a.currentTime = Math.max(0, Math.min(a.duration, d.t)); else t.at = d.t; }
		}
		if (d.wq === 'list' && t && t.k === k && Array.isArray(d.list) && d.list.some(function (x) { return x.id === t.id; })) { t.list = d.list; wire(); draw(); }
		if (d.wq === 'play' && Array.isArray(d.list)) { var it = d.list.filter(function (x) { return x.src && x.src === d.src; })[0]; if (it && d.keep && t && t.k === k && t.src === it.src) { if (d.list.length > 1) t.list = d.list; play(); } else if (it) track({ src: it.src, id: it.id, alts: it.alts, title: it.title, url: it.url, k: k, list: d.list }); }
		if (d.wq === 'wide') { p.wide = !!d.on; if (p === shown) { document.body.classList.toggle('wide', p.wide); if (d.game) a.pause(); } }
		if (d.wq === 'moved' && new URL(d.url).origin === e.origin) { p.url = d.url; p.title = d.title; p.deep = true; if (p === shown) head(); }
		if (d.wq === 'found' && p === shown) found(d);
		if (d.wq === 'media' && p === shown && !a.paused) a.pause();
	});
	/* عاد الاتصال: الصفحة المحفوظة تُستبدل بالحديثة */
	function again() { Object.keys(sites).forEach(function (k) { sites[k].stack.forEach(function (p) { if (p.saved || !p.ready && p.frame) drop(p); }); }); if (!shown.frame) show(cur); else head(); }
	window.addEventListener('online', again); window.addEventListener('offline', lost);
	/* قد ينقطع الموقع والهاتف يظن أنه متصل: نسأل كل 10 ثوانٍ ما دامت نسخة محفوظة معروضة */
	setInterval(function () { if (shown.saved && navigator.onLine && !document.hidden) fetch(sites[cur].origin + '/?wqapp=head', { credentials: 'omit', cache: 'no-store' }).then(function (r) { if (r.ok) again(); }).catch(function () {}); }, 10000);
	if ('serviceWorker' in navigator) navigator.serviceWorker.register(C.sw, { scope: C.base }).catch(function () {});
	/* رابط فُتح من خارج التطبيق (واتساب مثلًا): يُعرض هنا ومعه الأشرطة، وتحته الرئيسية فيعود إليها زر الرجوع. ولا يُقبل إلا رابط من مواقع التطبيق */
	function outside(x) {
		try { x = new URL(x, location.href); } catch (e) { return ''; }
		return origins.indexOf(x.origin) < 0 || x.origin === location.origin && x.pathname.replace(/\/$/, '') === C.app.replace(/\/$/, '') ? '' : x.href;
	}
	function enter(x) { if (!x) return; if (over) return shut(function () { enter(x); }); open(x); }
	draw();
	var first = outside(new URLSearchParams(location.search).get('u') || C.app); history.replaceState({ n: 0 }, '', C.app);
	if (first || !restore()) sites.w.stack.push({ url: sites.w.origin + '/', y: 0 });
	if (cur) {} else if (first && first !== sites.w.origin + '/') {
		var fk = Object.keys(sites).filter(function (k) { return sites[k].origin === new URL(first).origin; })[0];
		if (fk !== 'w') sites[fk].stack.push({ url: sites[fk].origin + '/', y: 0 });
		if (top(sites[fk]).url !== first) sites[fk].stack.push({ url: first, y: 0 });
		show(fk); entries();
	} else show('w');
	/* التطبيق مفتوح من قبل: الهاتف يعطينا الرابط بلا إعادة تحميل، فلا ينقطع الصوت */
	if ('launchQueue' in window) launchQueue.setConsumer(function (x) { if (x.targetURL) enter(outside(x.targetURL)); });
	if (C.test) window.proto = { a: a, set: set, now: function () { return t && t.title; }, sites: sites, enter: function (x) { enter(outside(x)); }, state: function () { return cur + (sites[cur].stack.length) + ':' + top(sites[cur]).url.replace(/^.*:\d+/, '') + ' n' + n; } };
})();

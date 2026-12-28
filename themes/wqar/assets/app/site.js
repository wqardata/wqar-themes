/* صفحات الموقع داخل التطبيق فقط (يحمّله inc/app.php هناك وحده). الملف واحد لوقار ورواق والإذاعة، وW.site يميّز بينها */
(function () {
	var W = window.wqApp, shell = W.shell, root = document.documentElement;
	if (!root.classList.contains('in-app')) return;
	var hosts = null, quiet = 0, radio = W.site === 'sada-radio';
	function say(m) { window.parent.postMessage(m, shell); }
	function media() { if (Date.now() > quiet) say({ wq: 'media' }); }
	function yt() { return [].slice.call(document.querySelectorAll('iframe[src*="youtube"]')); }
	function clean(s) { return (s || '').replace(/\s+/g, ' ').trim(); }
	/* ---------- قائمة الإذاعة: من البيانات التي يطبعها القالب لمشغّله ---------- */
	function item(b) {
		var d = b.dataset, a = b.querySelector('a[href]'), alts = [d.src2];
		[d.drive, d.drive2].forEach(function (x) { if (x) alts.push('https://drive.usercontent.google.com/download?id=' + x + '&export=download&confirm=t', 'https://drive.google.com/uc?export=download&id=' + x); });
		return { src: d.src, alts: alts.filter(Boolean), title: d.title, url: a && a.origin === location.origin && a.pathname !== location.pathname ? a.href : location.href.split('#')[0] };
	}
	function tracks() { return [].slice.call(document.querySelectorAll('[data-track]')); }
	/* ---------- مشغّل الموقع يبقى كما هو، وصوته في التطبيق ----------
	   وسم الصوت في الصفحة يصير جهاز تحكم: أوامره تذهب إلى التطبيق، وحالة التطبيق تعود إليه أحداثًا. فالبطاقة والموجة والعشوائي والاستئناف من كود الموقع نفسه */
	var speed = 0;
	document.addEventListener('click', function (e) { if (e.target.closest('[data-act=speed],[data-a=rate]')) speed = Date.now(); if (radio) setTimeout(relist, 0); }, true);
	function order(m) { return tracks().filter(function (x) { return !x.hidden || x.classList.contains('is-current'); }).map(function (x) { var it = item(x); it.id = x.dataset.id; if (x.classList.contains('is-current')) { it.src = m.src; if (m.wq.failing) it.alts = []; } return it; }); }
	function relist() { var m = document.getElementById('sadaAudio'); if (m && m.wq && m.wq.on) say({ wq: 'list', list: order(m) }); }
	function remote(m) {
		if (m.wq) return;
		var S = m.wq = { src: m.getAttribute('src') || '', on: false, paused: true, t: 0, d: NaN, ready: 0, rate: 1, hold: 0 }, box = m.closest('.rw-aud');
		function fire(x) { m.dispatchEvent(new Event(x)); }
		function reset(v) { S.src = v; S.on = false; S.paused = true; S.t = 0; S.d = NaN; S.ready = 0; }
		function prop(n, get, set) { Object.defineProperty(m, n, { configurable: true, get: get, set: set || function () {} }); }
		prop('src', function () { return S.src; }, function (v) { reset(new URL(v, location.href).href); }); prop('currentSrc', function () { return S.src; });
		prop('paused', function () { return S.paused; }); prop('ended', function () { return false; }); prop('duration', function () { return S.d; }); prop('readyState', function () { return S.ready ? 4 : 0; });
		prop('currentTime', function () { return S.t; }, function (v) { if (S.mute) return; S.t = v; if (S.on) say({ wq: 'cmd', x: 'seek', t: v }); fire('seeked'); });
		prop('playbackRate', function () { return S.rate; }, function (v) { S.rate = v; if (Date.now() - speed < 500) say({ wq: 'cmd', x: 'rate', t: v }); }); prop('defaultPlaybackRate', function () { return S.rate; });
		m.getAttribute = function (n) { return n === 'src' ? S.src || null : Element.prototype.getAttribute.call(m, n); };
		m.removeAttribute = function (n) { if (n === 'src') { if (S.on && !S.paused && m.isConnected) say({ wq: 'cmd', x: 'pause' }); reset(''); } Element.prototype.removeAttribute.call(m, n); };
		m.load = function () {};
		m.play = function () {
			if (!S.src) return Promise.reject(new DOMException('', 'NotSupportedError'));
			S.paused = false; S.hold = Date.now() + 900;
			if (!S.sync) {
				if (S.on) say({ wq: 'cmd', x: 'play' });
				else if (radio) { var l = order(m), x = l.filter(function (y) { return y.src === S.src; })[0]; say({ wq: 'play', src: S.src, id: x && x.id, list: l, keep: 1 }); }
				else say({ wq: 'play', src: S.src, keep: 1, list: [{ src: S.src, alts: S.failing ? [] : [box.dataset.alt].filter(Boolean), title: clean(box.dataset.title), url: location.href }] });
			}
			S.on = true; setTimeout(function () { fire('play'); }, 0); return Promise.resolve();
		};
		/* درس استُبدل بغيره في الصفحة نفسها: صوته يبقى في مشغّل التطبيق */
		m.pause = function () { if (S.paused || !m.isConnected) return; S.paused = true; if (S.on) say({ wq: 'cmd', x: 'pause' }); setTimeout(function () { fire('pause'); }, 0); };
		/* حالة التطبيق */
		S.state = function (d) {
			var cur = radio && document.querySelector('[data-track].is-current'), el = radio && d.id && tracks().filter(function (x) { return x.dataset.id === String(d.id); })[0], mine = radio ? !!el : !!d.src && d.src === S.src;
			if (!mine) { if (S.on || !S.paused) { if (Date.now() < S.hold) return; S.on = false; if (!S.paused) { S.paused = true; fire('pause'); } } return; }
			if (d.fail) { S.failing = true; S.on = false; S.paused = true; fire('error'); S.failing = false; return; }
			if (radio && (el !== cur || !S.on) && Date.now() > S.hold) { /* انتقل التطبيق إلى حلقة أخرى: تلحقه البطاقة */
				if (el !== cur) { if (!d.playing) return; S.sync = true; el.dispatchEvent(new MouseEvent('click', { bubbles: true })); S.sync = false; }
				S.on = true; S.follow = true;
			} else if (!radio) S.on = true;
			S.t = d.t; if (d.rate && d.rate !== S.rate) { S.rate = d.rate; [].forEach.call(document.querySelectorAll('#speedBtn,.rw-aud__rate'), function (b) { b.textContent = d.rate + '×'; }); }
			if (d.d) { S.d = d.d; if (!S.ready) { S.ready = 1; S.mute = S.follow; fire('loadedmetadata'); S.mute = S.follow = false; if (d.playing) fire('playing'); } }
			if (d.playing && S.paused) { S.paused = false; fire('play'); fire('playing'); }
			if (!d.playing && !S.paused && Date.now() > S.hold) { S.paused = true; fire('pause'); }
			fire('timeupdate');
		};
	}
	function remotes() { [].forEach.call(document.querySelectorAll('#sadaAudio,.rw-aud[data-rw-ready] audio'), remote); }
	remotes();
	/* ---------- أي صوت آخر في الصفحة ينتقل إلى مشغّل التطبيق، والفيديو يوقفه ---------- */
	document.addEventListener('play', function (e) {
		var m = e.target, box; if (!e.isTrusted) return;
		if (m.tagName !== 'AUDIO') return media();
		m.pause(); box = m.closest('[data-title]');
		var h = document.querySelector('.rw-lesson__title,.rw-cs-title,h1'), s = m.currentSrc || m.src;
		say({ wq: 'play', src: s, list: [{ src: s, alts: box && box.dataset.alt ? [box.dataset.alt] : [], title: clean(box && box.dataset.title || m.title || h && h.textContent || document.title), url: location.href }] });
	}, true);
	function hook(f) { if (f.wq) return; f.wq = 1; function hi() { f.contentWindow.postMessage('{"event":"listening","id":1}', '*'); f.contentWindow.postMessage('{"event":"command","func":"addEventListener","args":["onStateChange"]}', '*'); } f.addEventListener('load', hi); hi(); }
	new MutationObserver(function () { yt().forEach(hook); remotes(); clearTimeout(wide.t); wide.t = setTimeout(wide, 40); clearTimeout(wide.u); wide.u = setTimeout(wide, 420); }).observe(root, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'hidden', 'style'] }); yt().forEach(hook);
	/* نافذة من الموقع تغطي الشاشة (لعبة، معاينة كتاب، بحث الموقع): تختفي أشرطة التطبيق لتظهر كما هي في الموقع. واللعبة وحدها توقف الصوت */
	var big = '';
	function wide() {
		var game = root.classList.contains('nh-playing'), full = game || [4, innerWidth / 2, innerWidth - 4].some(function (x) {
			for (var n = document.elementFromPoint(x, 3); n && n !== document.body && n !== root; n = n.parentElement) {
				var c = getComputedStyle(n); if (c.position !== 'fixed') continue;
				var q = n.getBoundingClientRect(); if (q.top <= 0 && q.bottom >= innerHeight - 2 && +c.zIndex >= 50) return true;
			}
			return false;
		}), x = game ? 'game' : full ? 'box' : '';
		if (x !== big) { big = x; say({ wq: 'wide', on: !!x, game: game }); }
	}
	/* تغيّر ما فوق الصفحة (ظهر شريط المشغّل أو أُغلق): من كان في أول الصفحة تتحرك معه بنعومة، ومن نزل فيها لا يتزحزح ما يقرؤه */
	function slide(top) {
		var was = parseFloat(root.style.getPropertyValue('--app-top')) || 0, y = scrollY, end = document.querySelector('footer') || document.body, h;
		function at() { return end.getBoundingClientRect().bottom + scrollY; }
		function put(v) { root.style.setProperty('--app-top', v + 'px'); }
		if (top === was) return;
		clearTimeout(slide.t); root.classList.remove('wq-slide');
		if (!hosts || matchMedia('(prefers-reduced-motion:reduce)').matches) return put(top);
		if (y >= 60) {
			h = at(); put(top); h = at() - h;
			if (Math.abs(h) > 1) return window.scrollTo({ top: Math.max(0, y + h), behavior: 'instant' });
			put(was); root.offsetHeight;   /* صفحة بطول ثابت (الإذاعة): ما فيها هو الذي يتحرك */
		}
		root.classList.add('wq-slide'); slide.t = setTimeout(function () { root.classList.remove('wq-slide'); }, 360);
		root.offsetHeight; put(top);
	}
	var seen = null;
	function focus() { var a = document.hasFocus() ? document.activeElement : null; if (a !== seen && a && a.tagName === 'IFRAME' && yt().indexOf(a) < 0 && !big) media(); seen = a; }
	window.addEventListener('message', function (e) {
		var d = e.data;
		if (/^https:\/\/www\.youtube(-nocookie)?\.com$/.test(e.origin)) { try { d = typeof d === 'string' ? JSON.parse(d) : d; } catch (x) { return; } if (d && (d.event === 'onStateChange' && d.info === 1 || d.event === 'infoDelivery' && d.info && d.info.playerState === 1)) media(); return; }
		if (e.origin !== shell || e.source !== window.parent || !d) return;
		if (d.gaps) { slide(d.gaps.top); root.style.setProperty('--app-bottom', d.gaps.bottom + 'px'); }
		if (d.wq === 'app') { hosts = d.hosts; if (d.y) window.scrollTo(0, d.y); }
		if (d.wq === 'away') watch(!d.on);
		if (d.wq === 'stop') { quiet = Date.now() + 400; [].forEach.call(document.querySelectorAll('audio,video'), function (m) { if (!m.wq) m.pause(); }); yt().forEach(function (f) { f.contentWindow.postMessage('{"event":"command","func":"pauseVideo","args":[]}', '*'); }); }
		if (d.wq === 'track') [].forEach.call(document.querySelectorAll('audio'), function (m) { if (m.wq) m.wq.state(d); });
		if (d.wq === 'account') { var b = document.querySelector('[data-account-open]'); if (b) b.click(); }
		/* بحث حيّ: من محرّك الموقع نفسه */
		if (d.wq === 'find') fetch(W.find + encodeURIComponent(d.q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (x) {
			var t = document.createElement('textarea');
			say({ wq: 'found', q: d.q, items: (x.items || x).map(function (i) { t.innerHTML = i.title; return { title: t.value, url: i.url, type: i.type === 'post' ? '' : i.type, thumb: i.thumb || '' }; }) });
		}).catch(function () { say({ wq: 'found', q: d.q, fail: 1 }); });
	});
	/* ---------- الروابط والنماذج ---------- */
	window.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a || !hosts || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.hasAttribute('download') || !/^https?:$/.test(a.protocol)) return;
		if (hosts.indexOf(a.origin) < 0) { a.target = '_blank'; a.rel = 'noopener'; return; }
		if (/wp-admin|admin-post|action=logout/.test(a.href)) return;
		e.preventDefault();
		if (a.hash && a.href.split('#')[0] === location.href.split('#')[0]) return location.replace(a.href);
		say({ wq: 'nav', url: a.href, y: window.scrollY });
	});
	window.addEventListener('submit', function (e) {
		var f = e.target, u; if (!hosts || e.defaultPrevented || f.method !== 'get' || f.target) return;
		u = new URL(f.action); if (hosts.indexOf(u.origin) < 0) return;
		e.preventDefault(); u.search = new URLSearchParams(new FormData(f)).toString(); say({ wq: 'nav', url: u.href, y: window.scrollY });
	});
	/* ---------- السحب لأسفل من أعلى الصفحة يحدّثها ----------
	   لا يبدأ من داخل صندوق له تمريره، ولا مع السحب الجانبي، ولا ونافذة مفتوحة فوق الصفحة */
	var y0 = null, x0 = 0, far = 0;
	function locked() { return big || [root, document.body].some(function (n) { return getComputedStyle(n).overflowY === 'hidden'; }); }
	addEventListener('touchstart', function (e) {
		y0 = null; far = 0;
		if (!hosts || e.touches.length > 1 || scrollY > 0 || locked()) return;
		for (var n = e.target; n && n !== document.body && n.nodeType === 1; n = n.parentNode) if (n.scrollTop > 0 || /^(INPUT|TEXTAREA|SELECT|VIDEO|AUDIO)$/.test(n.tagName)) return;
		y0 = e.touches[0].clientY; x0 = e.touches[0].clientX;
	}, { passive: true });
	addEventListener('touchmove', function (e) {
		if (y0 === null) return;
		var dy = e.touches[0].clientY - y0, dx = Math.abs(e.touches[0].clientX - x0);
		if (e.touches.length > 1 || scrollY > 0 || !far && dx > Math.abs(dy)) { y0 = null; if (far) say({ wq: 'pull', d: far = 0 }); return; }
		if (dy < 12 && !far) return;
		far = Math.max(0, (dy - 12) * .5); say({ wq: 'pull', d: far });
	}, { passive: true });
	function drop(e) {
		if (y0 === null || !far) return; y0 = null;
		if (e.type === 'touchend' && far >= 60) { say({ wq: 'pull', run: 1 }); location.reload(); } else say({ wq: 'pull', d: 0 });
		far = 0;
	}
	addEventListener('touchend', drop); addEventListener('touchcancel', drop);
	/* ---------- الترويسة ---------- */
	var B = document.body, hero = radio ? B.classList.contains('home') && document.querySelector('.hero') : B.classList.contains('wqar-header-overlay') && document.querySelector('.hero') || B.classList.contains('rw-header-overlay') && document.querySelector('.rw-hero--home,.rw-course .rw-chero');
	var hd = document.querySelector('.site-header,.rw-header');
	function fit() {
		if (hd) root.style.setProperty('--hh', hd.getBoundingClientRect().height + 'px');
		if (hero) { hero.classList.remove('wq-hero'); hero.style.setProperty('--hp', getComputedStyle(hero).paddingTop); hero.classList.add('wq-hero'); B.classList.add('wq-over'); }
	}
	fit(); addEventListener('load', fit); addEventListener('resize', fit);
	/* الموقع غيّر عنوان الصفحة بلا تحميل (تبويب، أو درس آخر): التطبيق يحفظ العنوان الجديد ولا يحذف الصفحة من الذاكرة */
	var at = location.href, deep = false;
	function moved() { if (location.href === at) return; var a = at.split('#')[0]; at = location.href; if (a !== at.split('#')[0]) { deep = true; say({ wq: 'moved', url: at, title: clean(document.title.split(/ [-–|] /)[0]), deep: deep }); } }
	/* الفحصان للصفحة الظاهرة وحدها: التطبيق يخبر الصفحة حين تُخفى (away) فيتوقفان، ويعودان عند ظهورها */
	var beat = [];
	function watch(on) { beat.forEach(clearInterval); beat = on ? [setInterval(focus, 300), setInterval(moved, 250)] : []; if (!on) moved(); }
	watch(true);
	var up = true; addEventListener('scroll', function () { var x = scrollY <= 8; if (x !== up) { up = x; say({ wq: 'up', up: x }); } }, { passive: true });
	var menu = [].map.call(document.querySelectorAll('header nav li:not(.pwa-link) a'), function (a) { return { t: clean(a.textContent), url: a.href }; });
	var acct = document.querySelector('header [data-account-open]');
	say({ wq: 'hi', url: location.href, title: clean(document.title.split(/ [-–|] /)[0]), sub: W.sub, menu: menu, over: !!hero, account: acct ? clean(acct.getAttribute('aria-label')) : '', saved: !!window.wqSaved });
	if ('serviceWorker' in navigator) {
		var first = !navigator.serviceWorker.controller;
		if (W.sw) navigator.serviceWorker.register(W.sw).catch(function () {});
		/* أول زيارة: ملفات الشكل والصور التي حُمّلت الآن تُحفظ من ذاكرة المتصفح، بلا تحميل ثانٍ */
		if (first) addEventListener('load', function () { navigator.serviceWorker.ready.then(function (r) { r.active.postMessage({ keep: performance.getEntriesByType('resource').filter(function (x) { return x.name.indexOf(location.origin + '/') === 0 && /\.(css|js|png|jpe?g|webp|svg|gif|avif|woff2?|ttf)(\?|$)/i.test(x.name); }).map(function (x) { return x.name; }).slice(0, 120) }); }); });
	}
	if (scrollY > 8) { up = false; say({ wq: 'up', up: false }); }
})();

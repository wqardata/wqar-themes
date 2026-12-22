/* مشغّل فيديو Drive الخاص (على نمط مشغّل كيدز) لثيم رواق.
   - الفيديو يُقرأ مباشرة من Drive في وسم video (لا يمرّ بخادم الموقع، ولا طلبات AJAX جديدة).
   - الأزرار تُبنى فوق نفس الوسم، فيبقى سكربت الرجوع إلى مشغّل Drive في video.js وdrive-video.js يعمل كما هو.
   - موضع التشغيل والصوت يُحفظان في متصفح الزائر فقط (localStorage).
   - إن لم يعمل هذا الملف لأي سبب تبقى أزرار المتصفح الأصلية (وسم controls). */
(function () {
	'use strict';
	function setup(v) {
	if (!v || !v.parentNode) return;
	var box = v.parentNode;
	if (!box.classList || !box.classList.contains('rw-embed')) return;

	var fb = null;
	try { fb = JSON.parse(box.getAttribute('data-rw-fallback') || 'null'); } catch (e) {}
	if (fb && typeof fb === 'object') { fb.embed = rwSafeUrl(fb.embed); fb.alt = rwSafeUrl(fb.alt); fb.thumb = rwSafeUrl(fb.thumb); fb.title = String(fb.title || ''); } else { fb = null; }
	var SKIP = 10, RATES = [0.5, 0.75, 1, 1.25, 1.5, 2];
	var POS_KEY = 'rw-video-pos', POS_MIN = 10, POS_DONE = 0.9, POS_MAX = 100;
	var mid = fb && fb.embed ? /\/d\/([A-Za-z0-9_-]+)/.exec(fb.embed) : null;
	var posId = mid ? mid[1] : location.pathname;

	var I = {
		play: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>',
		pause: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>',
		back: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg>',
		fwd: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7M21 4v5h-5"/></svg>',
		vol: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 9v6h4l5 4V5L7 9H3zm13.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4z"/></svg>',
		mute: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 9v6h4l5 4V5L7 9H3zm13.6 3 2.4-2.4-1.4-1.4-2.4 2.4-2.4-2.4-1.4 1.4 2.4 2.4-2.4 2.4 1.4 1.4 2.4-2.4 2.4 2.4 1.4-1.4z"/></svg>',
		drive: '<svg viewBox="0 0 512 512" fill="currentColor" aria-hidden="true"><path d="M339 314.9L175.4 32h161.2l163.6 282.9H339zm-137.5 23.6L120.9 480h310.5L512 338.5H201.5zM154.1 67.4L0 338.5 80.6 480 237 208.8 154.1 67.4z"/></svg>',
		fs: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 5h5v2H7v3H5V5zm9 0h5v5h-2V7h-3V5zM5 14h2v3h3v2H5v-5zm12 0h2v5h-5v-2h3v-3z"/></svg>',
		fsx: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 3h2v5H5V6h3V3zm6 0h2v3h3v2h-5V3zM5 16h5v5H8v-3H5v-2zm9 0h5v2h-3v3h-2v-5z"/></svg>'
	};

	v.controls = false;
	v.removeAttribute('controls');
	box.classList.add('rw-dp');
	box.tabIndex = 0;
	box.setAttribute('role', 'group');
	box.setAttribute('aria-label', 'مشغّل الفيديو');

	var canFs = !!(document.fullscreenEnabled || document.webkitFullscreenEnabled || v.webkitEnterFullscreen);
	var layer = document.createElement('div');
	layer.className = 'rw-dp__layer';
	layer.innerHTML =
		'<div class="rw-dp__surface"></div>' +
		'<span class="rw-dp__flash" hidden></span>' +
		'<span class="rw-dp__spin" hidden></span>' +
		'<button type="button" class="rw-dp__center" aria-label="تشغيل">' + I.play + '</button>' +
		'<div class="rw-dp__ui">' +
			'<div class="rw-dp__menu" role="menu" aria-label="سرعة التشغيل" hidden></div>' +
			'<div class="rw-dp__seek"><span class="rw-dp__track"></span><input type="range" dir="ltr" min="0" max="1" step="0.1" value="0" disabled aria-label="موضع التشغيل"></div>' +
			'<div class="rw-dp__row">' +
				'<button type="button" data-a="play" aria-label="تشغيل">' + I.play + '</button>' +
				'<button type="button" data-a="back" aria-label="تأخير ' + SKIP + ' ثوانٍ">' + I.back + '</button>' +
				'<button type="button" data-a="fwd" aria-label="تقديم ' + SKIP + ' ثوانٍ">' + I.fwd + '</button>' +
				'<div class="rw-dp__vol"><button type="button" data-a="mute" aria-label="كتم الصوت">' + I.vol + '</button><input type="range" dir="ltr" min="0" max="1" step="0.05" value="1" aria-label="مستوى الصوت"></div>' +
				'<span class="rw-dp__time" dir="ltr">0:00 / 0:00</span>' +
				'<span class="rw-dp__grow"></span>' +
				'<button type="button" class="rw-dp__rate" data-a="rate" aria-haspopup="menu" aria-expanded="false" aria-label="سرعة التشغيل">1×</button>' +
				(fb && fb.embed ? '<button type="button" data-a="drive" title="الجودات المتاحة في درايف" aria-label="اختيار الجودة (يفتح مشغّل درايف)">' + I.drive + '</button>' : '') +
				(canFs ? '<button type="button" data-a="fs" aria-label="ملء الشاشة">' + I.fs + '</button>' : '') +
			'</div>' +
		'</div>';
	box.appendChild(layer);

	function q(s) { return layer.querySelector(s); }
	var surface = q('.rw-dp__surface'), flash = q('.rw-dp__flash'), spin = q('.rw-dp__spin'), center = q('.rw-dp__center');
	var menu = q('.rw-dp__menu'), seek = q('.rw-dp__seek'), seekIn = seek.querySelector('input');
	var timeEl = q('.rw-dp__time'), volIn = q('.rw-dp__vol input'), bPlay = q('[data-a="play"]'), bMute = q('[data-a="mute"]');
	var bRate = q('[data-a="rate"]'), bFs = q('[data-a="fs"]');

	var waiting = false, idleT, tapT, flashT, lastTap = 0, hiddenOnTouch = false, lastSave = 0, resumed = false;

	function alive() { return v.isConnected && layer.isConnected; }
	function fmt(t) {
		var s = Math.max(0, Math.floor(t || 0)), h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), r = s % 60;
		return h ? h + ':' + ('0' + m).slice(-2) + ':' + ('0' + r).slice(-2) : m + ':' + ('0' + r).slice(-2);
	}
	function dur() { return isFinite(v.duration) ? v.duration : 0; }

	/* ===== حفظ الموضع والصوت في متصفح الزائر فقط ===== */
	function readPos() { try { var o = JSON.parse(localStorage.getItem(POS_KEY) || '{}'); return o && typeof o === 'object' && !Array.isArray(o) ? o : {}; } catch (e) { return {}; } }
	function writePos(o) {
		var k = Object.keys(o);
		if (k.length > POS_MAX) { k.sort(function (a, b) { return o[a][1] - o[b][1]; }); k.slice(0, k.length - POS_MAX).forEach(function (x) { delete o[x]; }); }
		try { localStorage.setItem(POS_KEY, JSON.stringify(o)); } catch (e) {}
	}
	function savePos() {
		var d = dur(), t = v.currentTime;
		if (!(d > 0) || !isFinite(t)) return;
		var o = readPos();
		if (t < POS_MIN || t >= d * POS_DONE) delete o[posId]; else o[posId] = [Math.floor(t), Date.now()];
		writePos(o);
	}
	function clearPos() { var o = readPos(); if (posId in o) { delete o[posId]; writePos(o); } }
	try {
		var sv = parseFloat(localStorage.getItem('rw-video-vol'));
		if (isFinite(sv)) v.volume = Math.min(1, Math.max(0, sv));
	} catch (e) {}

	/* ===== عرض الحالة ===== */
	function paint() {
		var d = dur(), t = v.currentTime || 0, pct = d > 0 ? Math.min(100, t / d * 100) : 0, b = 0;
		if (v.buffered && v.buffered.length && d > 0) b = Math.min(100, v.buffered.end(v.buffered.length - 1) / d * 100);
		seek.style.setProperty('--p', pct + '%');
		seek.style.setProperty('--b', Math.max(pct, b) + '%');
		seekIn.max = String(Math.max(1, d)); seekIn.value = String(Math.min(t, Math.max(1, d))); seekIn.disabled = !(d > 0);
		timeEl.textContent = fmt(t) + ' / ' + fmt(d);
	}
	function paintPlay() {
		var p = !v.paused && !v.ended;
		bPlay.innerHTML = p ? I.pause : I.play;
		bPlay.setAttribute('aria-label', p ? 'إيقاف مؤقت' : 'تشغيل');
		box.classList.toggle('is-playing', p);
		paintSpin();
	}
	function paintSpin() {
		var busy = !v.paused && (waiting || v.readyState < 3);
		spin.hidden = !busy;
		center.hidden = !v.paused || busy;
	}
	function paintVol() {
		var m = v.muted || v.volume === 0;
		bMute.innerHTML = m ? I.mute : I.vol;
		bMute.setAttribute('aria-label', m ? 'إلغاء الكتم' : 'كتم الصوت');
		volIn.value = String(m ? 0 : v.volume);
	}
	function wake() {
		box.classList.remove('is-idle');
		clearTimeout(idleT);
		idleT = setTimeout(function () { if (alive() && !v.paused && menu.hidden) box.classList.add('is-idle'); }, 2600);
	}

	/* ===== الأوامر ===== */
	function toggle() {
		closeMenu();
		if (v.paused) { var p = v.play(); if (p && p.catch) p.catch(function () {}); } else v.pause();
	}
	function seekTo(t) { var d = dur(); v.currentTime = Math.min(Math.max(0, t), d > 0 ? d : t); paint(); }
	function skip(s) {
		seekTo(v.currentTime + s);
		flash.textContent = (s < 0 ? '−' : '+') + SKIP;
		flash.className = 'rw-dp__flash rw-dp__flash--' + (s < 0 ? 'back' : 'fwd');
		flash.hidden = false;
		void flash.offsetWidth;
		flash.classList.add('is-on');
		clearTimeout(flashT);
		flashT = setTimeout(function () { flash.hidden = true; flash.classList.remove('is-on'); }, 650);
	}
	function setVol(x) {
		x = Math.min(1, Math.max(0, x));
		v.volume = x; v.muted = x === 0;
		try { localStorage.setItem('rw-video-vol', String(x)); } catch (e) {}
	}
	function toggleMute() {
		if (v.muted || v.volume === 0) { v.muted = false; if (v.volume === 0) setVol(0.6); } else v.muted = true;
	}
	function fsEl() { return document.fullscreenElement || document.webkitFullscreenElement || null; }
	function toggleFs() {
		if (fsEl()) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); return; }
		var rq = box.requestFullscreen || box.webkitRequestFullscreen;
		if (rq) { var r = rq.call(box); if (r && r.catch) r.catch(function () {}); }
		else if (v.webkitEnterFullscreen) v.webkitEnterFullscreen(); /* آيفون: لا يدعم ملء شاشة العناصر العادية */
	}
	function openMenu() {
		menu.innerHTML = '<button type="button" class="rw-dp__menu-head" data-r="close">سرعة التشغيل</button>' +
			RATES.map(function (r) { return '<button type="button" role="menuitemradio" data-r="' + r + '" aria-checked="' + (r === v.playbackRate) + '">' + (r === 1 ? 'عادية' : r + '×') + '</button>'; }).join('');
		menu.hidden = false; bRate.setAttribute('aria-expanded', 'true'); wake();
	}
	function closeMenu() { menu.hidden = true; bRate.setAttribute('aria-expanded', 'false'); }
	/* الجودات: نفتح مشغّل Drive الأصلي من اللحظة الحالية (نفس طريقة الرجوع الموجودة في القالب) */
	function openDrive() {
		if (!fb || !fb.embed) return;
		var t = Math.floor(v.currentTime || 0);
		v.pause(); savePos();
		var f = document.createElement('iframe');
		f.src = fb.embed + (fb.embed.indexOf('?') > -1 ? '&' : '?') + 'autoplay=1' + (t >= 1 ? '&t=' + t : '');
		f.allow = 'autoplay; fullscreen'; f.allowFullscreen = true; f.title = fb.title || '';
		box.innerHTML = ''; box.appendChild(f);
	}

	/* ===== الأحداث ===== */
	layer.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('button') : null;
		if (!b) return;
		var r = b.getAttribute('data-r');
		if (r !== null) { if (r !== 'close') { var n = parseFloat(r); v.playbackRate = n; } closeMenu(); return; }
		var a = b.getAttribute('data-a');
		if (b === center || a === 'play') toggle();
		else if (a === 'back') skip(-SKIP);
		else if (a === 'fwd') skip(SKIP);
		else if (a === 'mute') toggleMute();
		else if (a === 'rate') { menu.hidden ? openMenu() : closeMenu(); }
		else if (a === 'drive') openDrive();
		else if (a === 'fs') toggleFs();
	});
	surface.addEventListener('pointerdown', function (e) { hiddenOnTouch = e.pointerType !== 'mouse' && box.classList.contains('is-idle'); });
	surface.addEventListener('click', function (e) {
		wake();
		var now = Date.now(), rc = surface.getBoundingClientRect(), x = (e.clientX - rc.left) / Math.max(1, rc.width);
		if (now - lastTap < 280 && (x < 0.35 || x > 0.65)) { clearTimeout(tapT); lastTap = 0; skip(x < 0.35 ? -SKIP : SKIP); return; }
		lastTap = now;
		clearTimeout(tapT);
		tapT = setTimeout(function () {
			if (!alive()) return;
			if (hiddenOnTouch) { hiddenOnTouch = false; return; } /* اللمسة الأولى تُظهر الأزرار فقط */
			toggle();
		}, 250);
	});
	box.addEventListener('pointermove', wake);
	box.addEventListener('keydown', function (e) {
		if (e.target !== box || !alive()) return;
		var k = e.key;
		if (k === ' ' || k === 'k' || k === 'K') toggle();
		else if (k === 'ArrowLeft') seekTo(v.currentTime - 5);
		else if (k === 'ArrowRight') seekTo(v.currentTime + 5);
		else if (k === 'ArrowUp') setVol(v.volume + 0.1);
		else if (k === 'ArrowDown') setVol(v.volume - 0.1);
		else if (k === 'm' || k === 'M') toggleMute();
		else if (k === 'f' || k === 'F') toggleFs();
		else return;
		e.preventDefault(); wake();
	});
	seekIn.addEventListener('input', function () { seekTo(Number(seekIn.value)); });
	volIn.addEventListener('input', function () { setVol(Number(volIn.value)); });

	function onFs() {
		if (!alive()) { document.removeEventListener('fullscreenchange', onFs); document.removeEventListener('webkitfullscreenchange', onFs); return; }
		var on = fsEl() === box; box.classList.toggle('is-fs', on); if (bFs) bFs.innerHTML = on ? I.fsx : I.fs;
	}
	document.addEventListener('fullscreenchange', onFs);
	document.addEventListener('webkitfullscreenchange', onFs);
	window.addEventListener('pagehide', function () { if (alive()) savePos(); });

	v.addEventListener('play', function () { paintPlay(); wake(); });
	v.addEventListener('pause', function () { paintPlay(); box.classList.remove('is-idle'); if (alive()) savePos(); });
	v.addEventListener('waiting', function () { waiting = true; paintSpin(); });
	v.addEventListener('playing', function () { waiting = false; paintPlay(); });
	v.addEventListener('canplay', function () { waiting = false; paintSpin(); });
	v.addEventListener('loadedmetadata', function () {
		paint();
		if (resumed) return;
		resumed = true;
		var e = readPos()[posId], d = dur();
		if (e && e[0] >= POS_MIN && d > 0 && e[0] < d * POS_DONE) v.currentTime = e[0]; /* استئناف من آخر موضع */
	});
	v.addEventListener('durationchange', paint);
	v.addEventListener('progress', paint);
	v.addEventListener('timeupdate', function () {
		paint();
		var n = Date.now();
		if (n - lastSave > 5000) { lastSave = n; savePos(); } /* كل 5 ثوانٍ كحد أقصى، محليًا فقط */
	});
	v.addEventListener('volumechange', paintVol);
	v.addEventListener('ratechange', function () { bRate.textContent = (v.playbackRate === 1 ? '1' : v.playbackRate) + '×'; });
	v.addEventListener('ended', function () { paintPlay(); box.classList.remove('is-idle'); clearPos(); });

	paint(); paintPlay(); paintVol(); onFs();
	if (!v.paused) wake();
	}

	/* دروس الدورات تُحمَّل بـ Ajax: تُراقَب الإضافات الجديدة (كما يفعل drive-video.js) */
	function scan() {
		var list = document.querySelectorAll('video[data-rw-dp]:not([data-rw-dp-ready])');
		for (var i = 0; i < list.length; i++) { list[i].setAttribute('data-rw-dp-ready', '1'); try { setup(list[i]); } catch (e) {} }
	}
	scan();
	if (window.MutationObserver) {
		new MutationObserver(function (m) {
			for (var i = 0; i < m.length; i++) { if (m[i].addedNodes.length) { scan(); return; } }
		}).observe(document.documentElement, { childList: true, subtree: true });
	}
})();
function rwSafeUrl(u) { u = String(u || '').trim(); return /^https?:\/\//i.test(u) ? u : ''; } /* روابط http(s) فقط: لا javascript: ولا data: من سمات يكتبها كاتب المحتوى */

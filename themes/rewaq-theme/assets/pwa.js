/* نافذة تثبيت التطبيق: أندرويد عبر beforeinstallprompt، وآيفون بتعليمات «إضافة إلى الشاشة الرئيسية» */
(function () {
	function boot() {
	var box = document.getElementById('rw-pwa');
	if (!box || !window.RWPWA) return;
	var KEY = 'rwPwaHideUntil', deferred = null, shown = false;
	function store(set, v) { try { if (set) { localStorage.setItem(KEY, v); } else { return localStorage.getItem(KEY); } } catch (e) {} return null; }
	var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
	var ua = navigator.userAgent || '';
	var isIOS = /iphone|ipad|ipod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
	var isAndroid = /android/i.test(ua);
	var isSafari = /safari/i.test(ua) && !/chrome|crios|fxios|edg|opr|android/i.test(ua);
	var isMacSafari = isSafari && !isIOS && /Macintosh/.test(ua);
	var isDeskChromium = !isIOS && !isAndroid && !/mobile/i.test(ua) && /chrome|edg/i.test(ua) && !/opr\/|opera/i.test(ua);
	if (standalone) return;

	if ('serviceWorker' in navigator) { navigator.serviceWorker.register(RWPWA.sw, { scope: RWPWA.scope || '/' }).catch(function () {}); }

	function hidden() { var t = parseInt(store(false), 10); return t && Date.now() < t; }
	var bk = rwBack.handle(function () { close(false); });
	function close(later) {
		bk.release();
		box.classList.remove('is-open');
		setTimeout(function () { box.hidden = true; }, 350);
		document.documentElement.classList.remove('rw-pwa-lock');
		shown = false;
		if (later) store(true, String(Date.now() + RWPWA.days * 86400000));
	}
	var links = document.querySelectorAll('[data-rw-install]');
	function showLinks() { links.forEach(function (a) { a.hidden = false; }); }
	function open(force) {
		if (shown || (!force && hidden())) return;
		var ios = !deferred && (isIOS || isMacSafari);
		var desk = !deferred && !ios && !isAndroid && isDeskChromium; /* حاسوب: لم يصل الحدث، نعرض الخطوات اليدوية */
		var and = !deferred && !ios && isAndroid; /* أندرويد لم يُرسل المتصفح فيه حدث التثبيت: نعرض الخطوات اليدوية */
		if (!deferred && !ios && !and && !desk) return; /* متصفح لا يدعم التثبيت */
		shown = true;
		var an = box.querySelector('[data-pwa-and]'); if (an) an.hidden = !and;
		var dk = box.querySelector('[data-pwa-desk]'); if (dk) dk.hidden = !desk;
		box.querySelector('[data-pwa-ios]').hidden = !ios;
		box.querySelector('[data-pwa-mac]').hidden = !isMacSafari || isIOS;
		box.querySelector('[data-pwa-iph]').hidden = !isIOS;
		box.querySelector('[data-pwa-install]').hidden = ios || and || desk;
		box.hidden = false;
		bk.open();
		document.documentElement.classList.add('rw-pwa-lock');
		requestAnimationFrame(function () { requestAnimationFrame(function () { box.classList.add('is-open'); }); });
	}
	if (window.rwBIP) { deferred = window.rwBIP; showLinks(); setTimeout(open, RWPWA.delay); } /* الحدث وصل قبل تحميل هذا الملف */
	window.addEventListener('beforeinstallprompt', function (e) {
		e.preventDefault(); deferred = e; showLinks();
		setTimeout(open, RWPWA.delay);
	});
	if (isIOS || isMacSafari) { showLinks(); setTimeout(open, RWPWA.delay); }
	/* أندرويد: إن لم يصل حدث التثبيت خلال مهلة قصيرة بعد التأخير المضبوط، تظهر النافذة بالخطوات اليدوية */
	if (isAndroid) { setTimeout(function () { if (!deferred) { showLinks(); open(); } }, RWPWA.delay + 2500); }
	if (isDeskChromium) { setTimeout(function () { if (!deferred) { showLinks(); open(); } }, RWPWA.delay + 3000); }
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-rw-install]')) { e.preventDefault(); shown = false; box.hidden = false; box.hidden = true; open(true); }
	});
	window.addEventListener('appinstalled', function () { deferred = null; close(false); store(true, String(Date.now() + 3650 * 86400000)); });

	box.addEventListener('click', function (e) {
		if (e.target === box) { close(true); return; }
		if (e.target.closest('[data-pwa-close]')) { close(true); return; }
		if (e.target.closest('[data-pwa-install]') && deferred) {
			var d = deferred; deferred = null;
			d.prompt();
			d.userChoice.then(function (r) { close(r && r.outcome !== 'accepted'); }).catch(function () { close(true); });
		}
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && shown && !box.hidden) close(true); });
	}
	/* السكربت قد يُنفَّذ قبل عنصر النافذة في الصفحة: ننتظر اكتمال البناء عند الحاجة */
	if (document.getElementById('rw-pwa')) { boot(); } else { document.addEventListener('DOMContentLoaded', boot); }
})();

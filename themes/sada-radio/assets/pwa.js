/* نافذة تثبيت التطبيق: أندرويد وكروم عبر beforeinstallprompt، وآيفون وسفاري بتعليمات «إضافة إلى الشاشة الرئيسية» */
(function () {
	function boot() {
	var box = document.getElementById('sada-pwa');
	if (!box) return;
	/* الإعدادات تُقرأ من عنصر النافذة نفسه (لا تتأثر بتأخير/دمج السكربتات في إضافات الكاش)، مع الرجوع إلى SADAPWA إن وُجد */
	var cfg = window.SADAPWA || {};
	function num(v, d) { v = parseInt(v, 10); return isNaN(v) ? d : v; }
	var SW = box.getAttribute('data-sw') || cfg.sw || '';
	var SCOPE = box.getAttribute('data-scope') || cfg.scope || '/';
	var DELAY = num(box.getAttribute('data-delay'), num(cfg.delay, 4000));
	var DAYS = Math.max(1, num(box.getAttribute('data-days'), num(cfg.days, 7)));
	/* وضع الفحص: أضف ‎?sada_pwa_test=1‎ إلى رابط الموقع لمسح الإخفاء وإظهار النافذة فورًا */
	var TEST = /[?&]sada_pwa_test=1/.test(location.search);
	var KEY = 'sadaPwaHideUntil', deferred = null, shown = false, pendingManual = '';
	function store(set, v) { try { if (set) { localStorage.setItem(KEY, v); } else { return localStorage.getItem(KEY); } } catch (e) {} return null; }
	var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
	var ua = navigator.userAgent || '';
	var isIOS = /iphone|ipad|ipod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
	var isAndroid = /android/i.test(ua);
	var isSafari = /safari/i.test(ua) && !/chrome|crios|fxios|edg|opr|android/i.test(ua);
	var isMacSafari = isSafari && !isIOS && /Macintosh/.test(ua);
	var isDeskChromium = !isIOS && !isAndroid && !/mobile/i.test(ua) && /chrome|edg/i.test(ua) && !/opr\/|opera/i.test(ua);
	if (standalone) { if (TEST && window.console) console.log('[sada-pwa] already running as installed app'); return; }

	if ('serviceWorker' in navigator && SW) { navigator.serviceWorker.register(SW, { scope: SCOPE }).catch(function (err) { if (TEST && window.console) console.warn('SW register failed', err); }); }

	function hidden() { var t = parseInt(store(false), 10); return t && Date.now() < t; }
	var bk = window.wqBack ? wqBack.handle(function () { close(true); }) : { open: function () {}, release: function () {} };
	function close(later) {
		bk.release();
		box.classList.remove('is-open');
		setTimeout(function () { box.hidden = true; }, 350);
		document.documentElement.classList.remove('sada-pwa-lock');
		shown = false;
		if (later) store(true, String(Date.now() + DAYS * 86400000));
	}
	var links = document.querySelectorAll('[data-sada-install]');
	function showLinks() { links.forEach(function (a) { a.hidden = false; }); }
	function open(force) {
		if (shown || (!force && hidden())) return;
		var ios = !deferred && (isIOS || isMacSafari);
		var desk = !deferred && !ios && !isAndroid && isDeskChromium; /* حاسوب: لم يصل الحدث، نعرض الخطوات اليدوية */
		var and = !deferred && !ios && isAndroid; /* أندرويد لم يُرسل المتصفح فيه حدث التثبيت: نعرض الخطوات اليدوية */
		if (!deferred && !ios && !and && !desk) { if (!force) return; and = true; } /* متصفح لا يدعم التثبيت: نعرض الخطوات اليدوية فقط عند الطلب الصريح */
		shown = true;
		/* أندرويد وحاسوب كروم: يظهر زر «تثبيت التطبيق» دائمًا؛ فإن لم يوفّر المتصفح التثبيت المباشر تظهر الخطوات اليدوية عند الضغط عليه فقط.
		   آيفون وماك سفاري لا يملكان تثبيتًا مباشرًا، فيعرضان الخطوات من البداية. */
		pendingManual = and ? 'data-pwa-and' : (desk ? 'data-pwa-desk' : '');
		var an = box.querySelector('[data-pwa-and]'); if (an) an.hidden = true;
		var dk = box.querySelector('[data-pwa-desk]'); if (dk) dk.hidden = true;
		box.querySelector('[data-pwa-ios]').hidden = !ios;
		box.querySelector('[data-pwa-mac]').hidden = !isMacSafari || isIOS;
		box.querySelector('[data-pwa-iph]').hidden = !isIOS;
		box.querySelector('[data-pwa-install]').hidden = ios;
		box.hidden = false;
		document.documentElement.classList.add('sada-pwa-lock');
		bk.open();
		requestAnimationFrame(function () { requestAnimationFrame(function () { box.classList.add('is-open'); }); });
	}
		/* وصل حدث التثبيت: إن كانت النافذة ظاهرة بالخطوات اليدوية (وصل الحدث متأخرًا) نحوّلها فورًا إلى زر التثبيت المباشر */
	function toInstall() {
		['data-pwa-and', 'data-pwa-desk', 'data-pwa-ios'].forEach(function (a) { var n = box.querySelector('[' + a + ']'); if (n) n.hidden = true; });
		pendingManual = ''; var b = box.querySelector('[data-pwa-install]'); if (b) b.hidden = false;
	}
	function onBIP(e) {
		if (e === deferred) return;
		if (e.preventDefault) e.preventDefault();
		deferred = e; showLinks();
		if (shown) { toInstall(); } else { setTimeout(open, DELAY); }
	}
	window.addEventListener('beforeinstallprompt', onBIP);
	if (window.sadaBIP) onBIP(window.sadaBIP); /* الحدث وصل قبل تحميل هذا الملف */
	window.sadaBIPcb = onBIP; /* يستدعيه المُلتقط المبكر إن وصل الحدث بين التقاطه وتشغيل هذا الملف */
	if (isIOS || isMacSafari) { showLinks(); setTimeout(open, DELAY); }
	/* أندرويد وسطح المكتب: إن لم يصل حدث التثبيت خلال مهلة قصيرة بعد التأخير المضبوط، تظهر النافذة بالخطوات اليدوية */
	if (isAndroid) { setTimeout(function () { if (!deferred) { showLinks(); open(); } }, DELAY + 2500); }
	if (isDeskChromium) { setTimeout(function () { if (!deferred) { showLinks(); open(); } }, DELAY + 3000); }
	var dbg = null;
	function log(msg, bad) {
		if (!TEST) return;
		if (!dbg) { dbg = document.createElement('div'); dbg.setAttribute('dir', 'rtl'); dbg.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:99999;max-height:45vh;overflow:auto;background:#000d;color:#9f9;font:12px/1.6 monospace;padding:8px 10px;white-space:pre-wrap'; document.body.appendChild(dbg); }
		var d = document.createElement('div'); d.textContent = (bad ? '✗ ' : '✓ ') + msg; if (bad) d.style.color = '#ff8a7a'; dbg.appendChild(d);
	}
	if (TEST) {
		log('الرابط: ' + location.protocol + '//' + location.host + ' ' + (window.isSecureContext ? '(آمن)' : '(غير آمن: يحتاج HTTPS)'), !window.isSecureContext);
		log('المتصفح: ' + ua.slice(0, 110));
		log('حدث التثبيت beforeinstallprompt: ' + (deferred ? 'وصل' : 'لم يصل بعد (ينتظر 15 ثانية)'), !deferred);
		setTimeout(function () { log('حدث التثبيت بعد 15 ثانية: ' + (deferred ? 'وصل' : 'لم يصل: المتصفح لا يعدّ الصفحة قابلة للتثبيت أو التطبيق مثبّت أو رُفض التثبيت سابقًا'), !deferred); }, 15000);
		var ml0 = document.querySelector('link[rel="manifest"]');
		if (ml0) fetch(ml0.href, { cache: 'no-store' }).then(function (r) {
			log('manifest ' + r.status + ' ' + (r.redirected ? '(أُعيد توجيهه: مرفوض)' : ''), r.status !== 200 || r.redirected);
			return r.json();
		}).then(function (m) {
			var ok = (m.icons || []).some(function (i) { return /512/.test(i.sizes); }) && (m.icons || []).some(function (i) { return /192/.test(i.sizes); });
			log('الأيقونات 192 و512: ' + (ok ? 'موجودة' : 'ناقصة'), !ok);
			(m.icons || []).forEach(function (ic) { fetch(new URL(ic.src, ml0.href).href).then(function (r) { log('أيقونة ' + ic.sizes + ' ' + ic.purpose + ' → ' + r.status, r.status !== 200); }).catch(function () { log('أيقونة ' + ic.sizes + ' تعذّر تحميلها', true); }); });
		}).catch(function (err) { log('manifest غير صالح: ' + err, true); });
		else log('لا يوجد وسم manifest في الصفحة (قد تحذفه إضافة تحسين)', true);
		if (navigator.serviceWorker) {
			navigator.serviceWorker.ready.then(function (r) { log('عامل الخدمة جاهز، النطاق: ' + r.scope); });
			setTimeout(function () { log('عامل الخدمة يتحكم بالصفحة: ' + (navigator.serviceWorker.controller ? 'نعم' : 'لا (أعد تحميل الصفحة مرة)'), !navigator.serviceWorker.controller); }, 3000);
		} else log('المتصفح لا يدعم عامل الخدمة', true);
	}
	if (TEST) {
		var ml = document.querySelector('link[rel="manifest"]');
		if (!ml) { console.warn('[sada-pwa] لا يوجد وسم manifest في الصفحة'); }
		else { fetch(ml.href, { cache: 'no-store' }).then(function (r) { var ct = r.headers.get('content-type'); console.log('[sada-pwa] manifest', r.status, ct); return r.json(); }).then(function (m) { console.log('[sada-pwa] manifest json', m); (m.icons || []).forEach(function (ic) { fetch(ic.src).then(function (r) { console.log('[sada-pwa] icon', ic.sizes, ic.purpose, r.status); }); }); }).catch(function (err) { console.warn('[sada-pwa] manifest غير صالح', err); }); }
		if (navigator.serviceWorker) navigator.serviceWorker.getRegistration(SCOPE).then(function (r) { console.log('[sada-pwa] service worker', r ? (r.active ? 'active' : 'registered') : 'غير مسجّل'); });
	}
	if (TEST) { store(true, '0'); if (window.console) console.log('[sada-pwa] test mode', { deferred: !!deferred, ios: isIOS, android: isAndroid, standalone: standalone }); setTimeout(function () { open(true); }, 600); }
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-sada-install]')) { e.preventDefault(); shown = false; box.hidden = true; open(true); }
	});
	window.addEventListener('appinstalled', function () { deferred = null; close(false); store(true, String(Date.now() + 3650 * 86400000)); });

	box.addEventListener('click', function (e) {
		if (e.target === box) { close(true); return; }
		if (e.target.closest('[data-pwa-close]')) { close(true); return; }
		if (e.target.closest('[data-pwa-install]') && !deferred) {
			/* لا تثبيت مباشر من هذا المتصفح الآن: نعرض الخطوات اليدوية مكان الزر */
			var mn = pendingManual && box.querySelector('[' + pendingManual + ']');
			if (mn) { mn.hidden = false; box.querySelector('[data-pwa-install]').hidden = true; }
			return;
		}
		if (e.target.closest('[data-pwa-install]') && deferred) {
			var d = deferred; deferred = null;
			d.prompt();
			d.userChoice.then(function (r) { close(r && r.outcome !== 'accepted'); }).catch(function () { close(true); });
		}
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && shown && !box.hidden) close(true); });
	}
	/* السكربت قد يُنفَّذ قبل عنصر النافذة في الصفحة: ننتظر اكتمال البناء عند الحاجة */
	if (document.getElementById('sada-pwa')) { boot(); } else { document.addEventListener('DOMContentLoaded', boot); }
})();

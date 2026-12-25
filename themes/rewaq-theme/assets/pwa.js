/* نافذة تثبيت التطبيق: أندرويد عبر beforeinstallprompt، وآيفون بتعليمات «إضافة إلى الشاشة الرئيسية» */
(function () {
	function boot() {
	var box = document.getElementById('rw-pwa');
	if (!box || !window.RWPWA) return;
	/* معروض داخل تطبيق وقار: لا عرض تثبيت، ولا يُحفظ أنه مثبّت */
	if (window.self !== window.top) return;
	var KEY = 'rwPwaHideUntil', deferred = null, shown = false, manual = '';
	var DAY = 86400000, EVER = 3650, DELAY = Number(RWPWA.delay) || 0; /* تصل القيمة نصًا، فالجمع عليها بلا تحويل يصير 40002500 */
	/* الحفظ في مكانين: سفاري يمحو ما تحفظه الصفحة بعد 7 أيام، ويبقى ما يحفظه الموقع. و0 يلغيه */
	function until() { try { return parseInt(localStorage.getItem(KEY), 10) || 0; } catch (e) { return 0; } }
	function hide(days) {
		try { localStorage.setItem(KEY, String(Date.now() + days * DAY)); } catch (e) {}
		if (window.fetch) fetch((RWPWA.scope || '/') + '?rw_pwa=hide&d=' + Math.min(days, 400), { cache: 'no-store', keepalive: true }).catch(function () {});
	}
	var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
	var ua = navigator.userAgent || '';
	var isIOS = /iphone|ipad|ipod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
	var isAndroid = /android/i.test(ua);
	var isSafari = /safari/i.test(ua) && !/chrome|crios|fxios|edg|opr|android/i.test(ua);
	var isMacSafari = isSafari && !isIOS && /Macintosh/.test(ua);
	var isDeskChromium = !isIOS && !isAndroid && !/mobile/i.test(ua) && /chrome|edg/i.test(ua) && !/opr\/|opera/i.test(ua);
	if (standalone) { if (until() < Date.now() + 1000 * DAY) { hide(EVER); } return; } /* فُتح من أيقونته: نحفظ أنه مثبّت ليُعرف في المتصفح أيضًا (أندرويد) */

	if ('serviceWorker' in navigator) { navigator.serviceWorker.getRegistration(RWPWA.scope || '/').then(function (r) { if (!r) return navigator.serviceWorker.register(RWPWA.sw, { scope: RWPWA.scope || '/' }); }).catch(function () {}); }

	function hidden() { return Date.now() < until() || ('; ' + document.cookie).indexOf('; rw_pwa_hide=1') > -1; }
	var bk = rwBack.handle(function () { close(false); });
	function close(later) {
		bk.release();
		box.classList.remove('is-open');
		setTimeout(function () { box.hidden = true; }, 350);
		document.documentElement.classList.remove('rw-pwa-lock');
		shown = false;
		var d = +(isIOS || isMacSafari ? RWPWA.daysIos : RWPWA.days);
		if (later && until() < Date.now() + d * DAY) hide(d);
	}
	var links = document.querySelectorAll('[data-rw-install]');
	function showLinks() { links.forEach(function (a) { a.hidden = false; }); }
	function hideLinks() { links.forEach(function (a) { a.hidden = true; }); }
	/* من رأى الخطوات فقد ثبّت غالبًا: لا تعود النافذة وحدها قبل 90 يومًا */
	function steps() {
		box.querySelector('[' + manual + ']').hidden = false;
		box.querySelector('[data-pwa-install]').hidden = true;
		if (until() < Date.now() + 90 * DAY) hide(90);
	}
	function open(force) {
		force = force === true;
		if (shown || (!force && hidden())) return;
		var ios = !deferred && (isIOS || isMacSafari);
		var desk = !deferred && !ios && !isAndroid && isDeskChromium; /* حاسوب: لم يصل الحدث، نعرض الخطوات اليدوية */
		var and = !deferred && !ios && isAndroid; /* أندرويد لم يُرسل المتصفح فيه حدث التثبيت: نعرض الخطوات اليدوية */
		if (!deferred && !ios && !and && !desk) return; /* متصفح لا يدعم التثبيت */
		shown = true;
		manual = ios ? 'data-pwa-ios' : and ? 'data-pwa-and' : desk ? 'data-pwa-desk' : '';
		['data-pwa-and', 'data-pwa-desk', 'data-pwa-ios'].forEach(function (a) { box.querySelector('[' + a + ']').hidden = true; });
		box.querySelector('[data-pwa-mac]').hidden = !isMacSafari || isIOS;
		box.querySelector('[data-pwa-iph]').hidden = !isIOS;
		box.querySelector('[data-pwa-install]').hidden = false;
		box.querySelector('[data-pwa-had]').hidden = !manual || force;
		if (manual && force) steps();
		box.hidden = false;
		bk.open();
		document.documentElement.classList.add('rw-pwa-lock');
		requestAnimationFrame(function () { requestAnimationFrame(function () { box.classList.add('is-open'); }); });
	}
	/* الحدث لا يصل إن كان التطبيق مثبّتًا، فوصوله بعد التثبيت يعني أنه حُذف */
	function onBIP(e) {
		deferred = e; showLinks();
		if (until() > Date.now() + 1000 * DAY) hide(0);
		setTimeout(open, DELAY);
	}
	if (window.rwBIP) onBIP(window.rwBIP); /* وصل قبل تحميل هذا الملف */
	window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); onBIP(e); });
	if (isIOS || isMacSafari) { showLinks(); setTimeout(open, DELAY); }
	/* لم يصل الحدث: إما أنه مثبّت وإما أن المتصفح لا يثبّت مباشرة. فلا تظهر النافذة وحدها إلا لمتصفح لا يعرف الحدث أصلًا (فايرفوكس أندرويد)، ويبقى الرابط في الفوتر لغير المثبّت */
	function late() {
		if (deferred || until() > Date.now() + 1000 * DAY) return;
		showLinks();
		if (isAndroid && !('onbeforeinstallprompt' in window)) open();
	}
	var ask = navigator.getInstalledRelatedApps ? navigator.getInstalledRelatedApps().then(function (a) { return a.length > 0; }, function () { return false; }) : Promise.resolve(false);
	ask.then(function (yes) {
		if (yes) { deferred = null; hideLinks(); hide(EVER); if (shown) close(false); return; }
		if (isAndroid || isDeskChromium) setTimeout(late, DELAY + 2500);
	});
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-rw-install]')) { e.preventDefault(); shown = false; box.hidden = false; box.hidden = true; open(true); }
	});
	window.addEventListener('appinstalled', function () { deferred = null; close(false); hideLinks(); hide(EVER); });

	box.addEventListener('click', function (e) {
		if (e.target === box) { close(true); return; }
		if (e.target.closest('[data-pwa-close]')) { close(true); return; }
		if (e.target.closest('[data-pwa-had]')) { close(false); hide(EVER); return; }
		if (e.target.closest('[data-pwa-install]') && !deferred) { if (manual) steps(); return; }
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

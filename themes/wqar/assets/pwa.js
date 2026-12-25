/* شريط «ثبّت التطبيق»: يظهر لمن لم يثبّت التطبيق فقط (inc/pwa.php) */
(function () {
	'use strict';
	var bar = document.getElementById('pwa-bar');
	if (!bar) return;
	/* داخل التطبيق: لا شريط، وللغلاف ملفه. ومن استعمل التطبيق لا يُستبدل ملفه بهذا */
	var inApp = document.documentElement.classList.contains('in-app');
	if (!inApp && 'serviceWorker' in navigator) navigator.serviceWorker.getRegistration(bar.dataset.scope).then(function (r) { if (!r) return navigator.serviceWorker.register(bar.dataset.sw, { scope: bar.dataset.scope }); }).catch(function () {});

	var ua = navigator.userAgent || '', DAY = 864e5, EVER = 3650;
	var app = bar.dataset.app, KEY = app === 'games' ? 'wqPwaHideGames' : 'wqPwaHide', CK = 'wqar_pwa_' + app;
	var link = document.querySelector('.pwa-link');

	/* الحفظ في مكانين: سفاري يمحو ما تحفظه الصفحة بعد 7 أيام، ويبقى ما يحفظه الموقع. و0 يلغيه */
	function until() { try { return parseInt(localStorage.getItem(KEY), 10) || 0; } catch (e) { return 0; } }
	function hide(days) {
		try { localStorage.setItem(KEY, String(Date.now() + days * DAY)); } catch (e) {}
		if (window.fetch) fetch(bar.dataset.scope + '?wqar_pwa=hide&app=' + app + '&d=' + Math.min(days, 400), { cache: 'no-store', keepalive: true }).catch(function () {});
	}
	function snoozed() { return Date.now() < until() || ('; ' + document.cookie).indexOf('; ' + CK + '=1') > -1; }

	/* داخل التطبيق المثبّت: لا شريط، ونحفظ أنه مثبّت ليُعرف في المتصفح أيضًا (أندرويد) */
	if (navigator.standalone === true || ['standalone', 'fullscreen', 'minimal-ui'].some(function (m) { return window.matchMedia('(display-mode: ' + m + ')').matches; })) {
		bar.hidden = true;
		try {
			/* الألعاب قد تُفتح من داخل تطبيق وقار، فالمثبّت هو ما بدأ به الفتح */
			if (!sessionStorage.getItem('wqPwaApp')) sessionStorage.setItem('wqPwaApp', app);
			if (sessionStorage.getItem('wqPwaApp') === app && until() < Date.now() + 1000 * DAY) hide(EVER);
		} catch (e) {}
		return;
	}

	function show() { if (!snoozed()) bar.hidden = false; }
	function gone() { bar.hidden = true; if (link) link.hidden = true; }
	function can() { if (link) link.hidden = false; }

	/* كروم وإيدج وأوبرا وسامسونج: الحدث لا يصل إن كان التطبيق مثبّتًا، فوصوله بعد التثبيت يعني أنه حُذف */
	function bip() {
		can();
		if (until() > Date.now() + 1000 * DAY) { hide(0); bar.hidden = false; } else show();
	}
	window.wqBIPcb = bip;
	if (window.wqBIP) bip();
	if (navigator.getInstalledRelatedApps) navigator.getInstalledRelatedApps().then(function (a) { if (a.length) { window.wqBIP = null; gone(); hide(EVER); } }, function () {});

	/* متصفحات بلا حدث تثبيت: الزر يعرض الخطوات */
	var how = '', had = bar.querySelector('.pwa-bar__had');
	if (!('onbeforeinstallprompt' in window)) {
		if (/iphone|ipad|ipod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)) how = 'ios';
		else if (/Macintosh/.test(ua) && /Version\/(1[7-9]|[2-9]\d)/.test(ua) && /Safari/.test(ua)) how = 'mac';
		else if (/android/i.test(ua) && /firefox/i.test(ua)) how = 'and';
		if (how) { had.hidden = !had.textContent; can(); show(); }
	}
	/* من رأى الخطوات فقد ثبّت غالبًا: لا يعود الشريط وحده قبل 90 يومًا */
	function steps(on) {
		bar.querySelector('[data-how="' + how + '"]').hidden = !on;
		if (on && until() < Date.now() + 90 * DAY) hide(90);
	}
	function go() {
		var e = window.wqBIP;
		if (!e) return false;
		window.wqBIP = null; /* الحدث يُستعمل مرة واحدة، والمتصفح يرسله ثانية إن رفض الزائر */
		e.prompt();
		e.userChoice.then(function () { if (!window.wqBIP) bar.hidden = true; }, function () {});
		return true;
	}

	bar.querySelector('.pwa-bar__go').addEventListener('click', function () {
		if (!go() && how) steps(bar.querySelector('[data-how="' + how + '"]').hidden);
	});
	bar.querySelector('.pwa-bar__x').addEventListener('click', function () {
		var d = +(how ? bar.dataset.daysIos : bar.dataset.days);
		bar.hidden = true;
		if (until() < Date.now() + d * DAY) hide(d);
	});
	had.addEventListener('click', function () { bar.hidden = true; hide(EVER); });
	if (link) link.addEventListener('click', function (e) {
		e.preventDefault();
		var t = document.querySelector('.nav-toggle[aria-expanded="true"]');
		if (t) t.click();
		if (go() || !how) return;
		bar.hidden = false;
		steps(true);
		window.scrollTo(0, 0);
	});
	window.addEventListener('appinstalled', function () { window.wqBIP = null; gone(); hide(EVER); });
})();

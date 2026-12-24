/* شريط «ثبّت التطبيق»: يظهر لمن لم يثبّت التطبيق فقط (inc/pwa.php) */
(function () {
	'use strict';
	var bar = document.getElementById('pwa-bar');
	if (!bar) return;
	if ('serviceWorker' in navigator) navigator.serviceWorker.register(bar.dataset.sw, { scope: bar.dataset.scope }).catch(function () {});

	var KEY = 'wqPwaHide', ua = navigator.userAgent || '';
	/* داخل التطبيق المثبّت: لا شريط */
	if (navigator.standalone === true || ['standalone', 'fullscreen', 'minimal-ui'].some(function (m) { return window.matchMedia('(display-mode: ' + m + ')').matches; })) { bar.hidden = true; return; }

	function snoozed() { try { return Date.now() < (parseInt(localStorage.getItem(KEY), 10) || 0); } catch (e) { return false; } }
	function show() { if (!snoozed()) bar.hidden = false; }

	/* كروم وإيدج وأوبرا وسامسونج: الحدث لا يصل إن كان التطبيق مثبّتًا */
	window.wqBIPcb = show;
	if (window.wqBIP) show();

	/* متصفحات بلا حدث تثبيت: الزر يعرض الخطوات */
	var how = '';
	if (!('onbeforeinstallprompt' in window)) {
		if (/iphone|ipad|ipod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)) how = 'ios';
		else if (/Macintosh/.test(ua) && /Version\/(1[7-9]|[2-9]\d)/.test(ua) && /Safari/.test(ua)) how = 'mac';
		else if (/android/i.test(ua) && /firefox/i.test(ua)) how = 'and';
		if (how) show();
	}

	bar.querySelector('.pwa-bar__go').addEventListener('click', function () {
		var e = window.wqBIP;
		if (e) {
			window.wqBIP = null; /* الحدث يُستعمل مرة واحدة، والمتصفح يرسله ثانية إن رفض الزائر */
			e.prompt();
			e.userChoice.then(function () { if (!window.wqBIP) bar.hidden = true; }, function () {});
		} else if (how) {
			var p = bar.querySelector('[data-how="' + how + '"]');
			p.hidden = !p.hidden;
		}
	});
	bar.querySelector('.pwa-bar__x').addEventListener('click', function () {
		bar.hidden = true;
		try { localStorage.setItem(KEY, String(Date.now() + bar.dataset.days * 864e5)); } catch (e) {}
	});
	window.addEventListener('appinstalled', function () { window.wqBIP = null; bar.hidden = true; });
})();

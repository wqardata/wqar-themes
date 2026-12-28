<?php
/* غلاف التطبيق المثبّت: صفحة قائمة بذاتها يطبعها inc/app.php. الشكل في assets/app/shell.css والعمل في assets/app/shell.js */
if (!defined('ABSPATH')) exit;
$wqar_sites = wqar_app_sites();
$wqar_test  = (bool) apply_filters('wqar_app_anywhere', false); /* للتجربة المحلية: يفتح في المتصفح */
$wqar_cfg   = ['app' => wqar_app_path(), 'base' => wqar_pwa_base(), 'sw' => wqar_pwa_base() . '?wqapp=sw', 'sites' => $wqar_sites, 'apps' => wqar_app_window($wqar_sites), 'appsPage' => wqar_launch_url('apps'), 'test' => $wqar_test];
$wqar_name  = $wqar_sites[0]['name'];
// phpcs:disable WordPress.WP.EnqueuedResources ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<?php if (!$wqar_test) : /* من متصفح عادي: إلى الرئيسية */ ?><script data-cfasync="false" data-no-optimize="1" data-no-defer="1">if(!(navigator.standalone===true||['standalone','minimal-ui','fullscreen'].some(function(m){return matchMedia('(display-mode: '+m+')').matches}))){document.documentElement.style.display='none';location.replace(<?php echo wp_json_encode(wqar_pwa_base()); ?>)}</script>
<?php endif; ?>
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php /* أندرويد: لا يُرسم شيء خلف أزرار الهاتف (بعض الهواتف لا تخبر الصفحة بارتفاعها فيدخل الشريط تحتها). والآيفون يحتاج ملء الشاشة ويخبر به */ ?>
<script data-cfasync="false" data-no-optimize="1" data-no-defer="1">if(/iP(hone|ad|od)/.test(navigator.userAgent)||navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1)document.querySelector('meta[name=viewport]').content+=',viewport-fit=cover'</script>
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="origin">
<meta name="theme-color" content="<?php echo esc_attr($wqar_sites[0]['bar']); ?>">
<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="<?php echo esc_attr($wqar_name); ?>">
<title><?php echo esc_html($wqar_name); ?></title>
<link rel="manifest" href="<?php echo esc_url(wqar_pwa_url('manifest')); ?>">
<link rel="icon" href="<?php echo esc_url(get_site_icon_url(32)); ?>"><link rel="apple-touch-icon" href="<?php echo esc_url(get_site_icon_url(180)); ?>">
<link rel="stylesheet" href="<?php echo esc_url($uri . 'shell.css' . $ver); ?>">
<style><?php echo wp_strip_all_tags(wqar_app_style()); // phpcs:ignore WordPress.Security.EscapeOutput ?></style>
</head>
<body>
<header id="head">
	<button id="menu" type="button" aria-label="قائمة الموقع" aria-haspopup="dialog" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg></button>
	<span id="ava" role="button" tabindex="0"></span>
	<form id="find" role="search" hidden><input type="search" enterkeyhint="search" aria-label="بحث" autocomplete="off"></form>
	<button id="sch" type="button" aria-label="بحث"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.500"/><path d="M16 16l4.500 4.500"/></svg></button>
	<button id="shr" type="button" aria-label="مشاركة الصفحة" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="17.500" cy="5.500" r="2.500"/><circle cx="6.500" cy="12" r="2.500"/><circle cx="17.500" cy="18.500" r="2.500"/><path d="M8.700 10.700l6.600-3.900M8.700 13.300l6.600 3.900"/></svg></button>
	<button id="dots" type="button" aria-label="إعدادات التطبيق" aria-haspopup="menu" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5.500" r="1.900"/><circle cx="12" cy="12" r="1.900"/><circle cx="12" cy="18.500" r="1.900"/></svg></button>
</header>
<div id="off" role="status" hidden></div>
<section id="now" aria-label="المشغّل" hidden><div class="row">
	<button class="tog" type="button" aria-label="تشغيل"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path class="i-play" d="M8 6.820v10.360c0 .79.87 1.270 1.540.84l8.140-5.180c.62-.39.62-1.290 0-1.690L9.540 5.980C8.870 5.550 8 6.030 8 6.820z"/><path class="i-pause" d="M8 19c1.100 0 2-.9 2-2V7c0-1.100-.9-2-2-2s-2 .9-2 2v10c0 1.100.9 2 2 2zm6-12v10c0 1.100.9 2 2 2s2-.9 2-2V7c0-1.100-.9-2-2-2s-2 .9-2 2z"/></svg></button>
	<button id="ttl" type="button" aria-haspopup="dialog"><b></b><span class="src"></span></button>
	<button class="vol" id="volb" type="button" aria-label="مستوى الصوت"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path class="v2" d="M3 9v6h4l5 5V4L7 9H3zm13.500 3c0-1.770-1.020-3.290-2.500-4.030v8.050c1.480-.73 2.500-2.250 2.500-4.020zM14 3.230v2.060c2.890.86 5 3.540 5 6.710s-2.110 5.850-5 6.710v2.060c4.010-.91 7-4.490 7-8.770s-2.990-7.860-7-8.770z"/><path class="v1" d="M16.500 12c0-1.770-1.020-3.290-2.500-4.030v8.050c1.480-.73 2.500-2.250 2.500-4.020zM3 9v6h4l5 5V4L7 9H3z"/><path class="v0" d="M16.500 12c0-1.770-1.020-3.290-2.500-4.030v2.210l2.450 2.450c.03-.2.05-.41.05-.63zm2.500 0c0 .94-.2 1.820-.54 2.640l1.510 1.510C20.630 14.910 21 13.500 21 12c0-4.280-2.990-7.860-7-8.770v2.060c2.890.86 5 3.540 5 6.710zM4.270 3L3 4.270 7.730 9H3v6h4l5 5v-6.730l4.250 4.250c-.67.52-1.420.93-2.250 1.180v2.060c1.380-.31 2.630-.95 3.690-1.810L19.730 21 21 19.730l-9-9L4.270 3zM12 4L9.910 6.090 12 8.180V4z"/></svg></button>
	<button class="spd" type="button" aria-label="سرعة التشغيل">1×</button>
	<button id="cls" type="button" aria-label="إغلاق المشغّل"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.300 5.710c-.39-.39-1.020-.39-1.410 0L12 10.590 7.110 5.700c-.39-.39-1.020-.39-1.410 0s-.39 1.020 0 1.410L10.590 12 5.700 16.890c-.39.39-.39 1.020 0 1.410s1.020.39 1.410 0L12 13.410l4.890 4.890c.39.39 1.020.39 1.410 0s.39-1.020 0-1.410L13.410 12l4.890-4.890c.38-.38.38-1.020 0-1.400z"/></svg></button>
	<i id="line" aria-hidden="true"></i>
</div></section>
<main id="view"><div id="load" aria-hidden="true" hidden></div><div id="pull" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M19 5v4.500h-4.500M18.600 9.300A8 8 0 1 0 20 13.500"/></svg></div></main>
<nav id="tabs" aria-label="مواقع المجموعة">
	<?php foreach ($wqar_sites as $wqar_s) : ?><button type="button" data-site="<?php echo esc_attr($wqar_s['k']); ?>" aria-label="<?php echo esc_attr($wqar_s['name']); ?>"><img src="<?php echo esc_url($wqar_s['icon']); ?>" alt=""></button>
	<?php endforeach; ?>
	<button type="button" id="appb" aria-label="<?php echo esc_attr(wqar_app('title')); ?>" aria-expanded="false" aria-controls="apps"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.500" y="3.500" width="7" height="7" rx="2.200"/><rect x="13.500" y="3.500" width="7" height="7" rx="2.200"/><rect x="3.500" y="13.500" width="7" height="7" rx="2.200"/><circle cx="17" cy="17" r="3.500" fill="var(--gold)" stroke="none"/></svg></button>
</nav>
<div id="apps" role="dialog" aria-labelledby="appt" hidden><div><h2 id="appt"><?php echo esc_html(wqar_app('title')); ?></h2><div class="list"></div></div></div>
<div id="veil" hidden></div>
<div id="hits" aria-live="polite" hidden></div>
<div id="pop" hidden><div role="menu" aria-label="إعدادات التطبيق"></div></div>
<div id="side" role="dialog" aria-modal="true" aria-label="قائمة الموقع" hidden><div><nav></nav><u aria-hidden="true"></u></div></div>
<div id="tip" role="status" hidden></div>
<div id="mini" hidden><div></div></div>
<div id="full" role="dialog" aria-modal="true" aria-labelledby="ft" hidden>
	<div class="sheet">
		<button class="grab" type="button" data-shut aria-label="إغلاق المشغّل"><i></i></button>
		<div class="art"><img alt=""></div>
		<h2 id="ft"></h2><p id="fs"></p>
		<div class="seek"><input id="seek" class="rng" type="range" min="0" max="1000" value="0" aria-label="موضع التشغيل"><div><span id="cur">0:00</span><span id="dur">--:--</span></div></div>
		<div class="ctl">
			<button id="prev" type="button" aria-label="السابق"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 6c.55 0 1 .45 1 1v10c0 .55-.45 1-1 1s-1-.45-1-1V7c0-.55.45-1 1-1zm3.660 6.820l5.770 4.070c.66.47 1.580-.01 1.580-.82V7.930c0-.81-.91-1.280-1.580-.82l-5.770 4.070c-.57.4-.57 1.240 0 1.640z"/></svg></button>
			<button type="button" data-skip="-15" aria-label="رجوع 15 ثانية"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5V1L7 6l5 5V7c3.310 0 6 2.690 6 6s-2.690 6-6 6-6-2.690-6-6H4c0 4.420 3.580 8 8 8s8-3.580 8-8-3.580-8-8-8z"/><text x="12" y="15.400">15</text></svg></button>
			<button class="tog" type="button" aria-label="تشغيل"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path class="i-play" d="M8 6.820v10.360c0 .79.87 1.270 1.540.84l8.140-5.180c.62-.39.62-1.290 0-1.690L9.540 5.980C8.870 5.550 8 6.030 8 6.820z"/><path class="i-pause" d="M8 19c1.100 0 2-.9 2-2V7c0-1.100-.9-2-2-2s-2 .9-2 2v10c0 1.100.9 2 2 2zm6-12v10c0 1.100.9 2 2 2s2-.9 2-2V7c0-1.100-.9-2-2-2s-2 .9-2 2z"/></svg></button>
			<button type="button" data-skip="15" aria-label="تقديم 15 ثانية"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><g transform="matrix(-1 0 0 1 24 0)"><path d="M12 5V1L7 6l5 5V7c3.310 0 6 2.690 6 6s-2.690 6-6 6-6-2.690-6-6H4c0 4.420 3.580 8 8 8s8-3.580 8-8-3.580-8-8-8z"/></g><text x="12" y="15.400">15</text></svg></button>
			<button id="next" type="button" aria-label="التالي"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.580 16.890l5.770-4.070c.56-.4.56-1.240 0-1.630L7.580 7.110C6.910 6.650 6 7.120 6 7.930v8.140c0 .81.91 1.280 1.580.82zM16 7v10c0 .55.45 1 1 1s1-.45 1-1V7c0-.55-.45-1-1-1s-1 .45-1 1z"/></svg></button>
		</div>
		<div class="vrow"><button class="spd" type="button" aria-label="سرعة التشغيل">1×</button><span class="vv"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M16.500 12c0-1.770-1.020-3.290-2.500-4.030v8.050c1.480-.73 2.500-2.250 2.500-4.020zM3 9v6h4l5 5V4L7 9H3z"/></svg><input class="rng vrng" type="range" min="0" max="100" value="100" aria-label="مستوى الصوت"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9v6h4l5 5V4L7 9H3zm13.500 3c0-1.770-1.020-3.290-2.500-4.030v8.050c1.480-.73 2.500-2.250 2.500-4.020zM14 3.230v2.060c2.890.86 5 3.540 5 6.710s-2.110 5.850-5 6.710v2.060c4.010-.91 7-4.490 7-8.770s-2.990-7.860-7-8.770z"/></svg></span><button id="page" type="button" aria-label="صفحة المقطع"><svg class="f" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 3H5c-1.100 0-2 .9-2 2v14c0 1.100.9 2 2 2h14c1.100 0 2-.9 2-2V5c0-1.100-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg></button></div>
		<button id="auto" class="sw" type="button" role="switch" aria-checked="false"><span><b>الانتقال للتالي تلقائيًا</b><small></small></span><i></i></button>
	</div>
</div>
<script type="application/json" id="cfg"><?php echo wp_json_encode($wqar_cfg, JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
<script data-cfasync="false" data-no-optimize="1" src="<?php echo esc_url($uri . 'shell.js' . $ver); ?>"></script>
</body>
</html>

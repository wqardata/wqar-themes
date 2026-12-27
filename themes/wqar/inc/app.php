<?php
if (!defined('ABSPATH')) exit;

/* ===== التطبيق المثبّت: وقار ورواق والإذاعة في نافذة واحدة، وصوت لا ينقطع بينها =====
   /app/ صفحة الغلاف (app-page.php وassets/app/shell.*). لا رابط لها في الموقع، ومن فتحها من متصفح عادي يُحوَّل إلى الرئيسية:
   طريقها الوحيد شريط «ثبّت التطبيق» (inc/pwa.php). فلا تكتب عنوانها في صفحات الموقع ولا في robots.txt.
   صفحات المواقع تُعرض فيها إطارات، وassets/app/site.* يعمل داخلها وحده: زائر المتصفح لا يحمّله ولا يتغير عليه شيء.
   رواق والإذاعة يحتاجان الملفين نفسيهما وعنوان ‎/?wqapp=head في قالبيهما.
   الشعار والرابط والاسم من بطاقة التطبيق في اللوحة. ملف العمل بلا اتصال: assets/app/sw.js. */

function wqar_app_defaults() {
	/* show مطفأ حتى يُسمح بعنوان وقار في مفتاح Google للإذاعة، وإلا فلا صوت لها في التطبيق */
	return ['show' => false, 'title' => 'تطبيقاتنا', 'games' => true, 'tag_w' => 'وقار', 'tag_r' => 'رواق', 'tag_s' => 'الإذاعة'];
}
function wqar_app($k) { return get_theme_mod('wqar_app_' . $k, wqar_app_defaults()[$k]); }

/* يحتاج رابطًا مستقلًا، ولا يحل محل صفحة حقيقية بالاسم نفسه */
function wqar_app_on() {
	static $on = null;
	if ($on === null) $on = wqar_app('show') && wqar_pwa_on() && get_option('permalink_structure') && !wqar_launch_taken('app');
	return $on;
}
function wqar_app_path() { return wqar_pwa_base() . 'app/'; }

/* الموقع يُعرف من عنوانه: من بطاقات التطبيقات ولو كانت مخفية، ثم من المنصات */
function wqar_app_site($host, $seed) {
	$is = function ($url) use ($host) { return strpos((string) wp_parse_url($url, PHP_URL_HOST), $host) === 0; };
	foreach (wqar_launch_items('apps', true) as $it) {
		if ($is($it['url'])) return ['name' => wqar_launch_name($it), 'url' => $it['url'], 'icon' => wqar_launch_src($it['icon'], 'medium') ?: wqar_launch_src('seed:' . $seed)];
	}
	foreach (wqar_platform_items() as $i) {
		if ($is($i['url'])) return ['name' => $i['name'], 'url' => $i['url'], 'icon' => wqar_launch_src('seed:' . $seed)];
	}
	return null;
}
function wqar_app_origin($url) {
	$u = wp_parse_url($url);
	return empty($u['host']) ? '' : (isset($u['scheme']) ? $u['scheme'] : 'https') . '://' . $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
}
/* مواقع الشريط السفلي. bar لون ترويسة الموقع نفسه */
function wqar_app_sites() {
	$home = home_url('/');
	$s = [['k' => 'w', 'name' => html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8'), 'url' => $home, 'icon' => (string) get_site_icon_url(192), 'bar' => wqar_color('ink')]];
	foreach (['r' => ['edu.', 'i-edu', '#064b61'], 's' => ['radio.', 'i-radio', '#141111']] as $k => $x) {
		if ($i = wqar_app_site($x[0], $x[1])) $s[] = ['k' => $k, 'bar' => $x[2]] + $i;
	}
	foreach (apply_filters('wqar_app_sites', $s) as $x) {
		$out[] = ['k' => $x['k'], 'name' => $x['name'], 'tag' => (string) wqar_app('tag_' . $x['k']), 'origin' => wqar_app_origin($x['url']), 'icon' => $x['icon'], 'art' => $x['icon'], 'bar' => $x['bar']];
	}
	return $out;
}
/* نافذة التطبيقات: ما في اللوحة، إلا ما أُخفي منها، وما هو في الشريط أصلًا */
function wqar_app_window($sites) {
	$in  = array_column($sites, 'origin');
	$out = [];
	foreach (wqar_launch_items('apps') as $it) {
		if (!$it['nowin'] && !in_array(wqar_app_origin($it['url']), $in, true)) $out[] = ['name' => wqar_launch_name($it), 'icon' => wqar_launch_src($it['icon'], 'medium'), 'url' => $it['url']];
	}
	/* تفتح موقعها كبقية التطبيقات. وصفحتها داخل وقار في قائمة البطاقات */
	if (wqar_app('games') && wqar_games_name() !== '' && wqar_launch_items('games')) array_splice($out, 1, 0, [['name' => wqar_games_name(), 'icon' => wqar_launch_src('seed:i-games'), 'url' => 'https://' . WQAR_STORE_HOST . '/play']]);
	return $out;
}

/* قائمة الموقع كما في ترويسته، لتظهر قبل أن تكتمل الصفحة */
function wqar_app_head() {
	$m = [];
	if (wqar_nh_nav_on()) {
		foreach (wqar_nh_sections() as $s) $m[] = ['t' => $s[1], 'url' => $s[2]];
	} else {
		$loc = get_nav_menu_locations();
		foreach (!empty($loc['primary']) ? (array) wp_get_nav_menu_items($loc['primary']) : [] as $i) { if ($i && !(int) $i->menu_item_parent) $m[] = ['t' => $i->title, 'url' => $i->url]; }
	}
	foreach ($m as $i => $x) $m[$i] = ['t' => html_entity_decode(wp_strip_all_tags($x['t']), ENT_QUOTES, 'UTF-8'), 'url' => WP_Http::make_absolute_url($x['url'], home_url('/'))];
	return ['menu' => $m, 'sub' => html_entity_decode(get_bloginfo('description'), ENT_QUOTES, 'UTF-8'), 'account' => '',
		'over' => get_theme_mod('wqar_header_overlay', false) && get_theme_mod('wqar_hero_show', true) && wqar_home_text('hero_size_mode') !== 'boxed'];
}

/* ترويسة وقار داخل التطبيق بإعدادات ترويسة الموقع نفسها (functions.php) */
function wqar_app_style() {
	$glass = get_theme_mod('wqar_header_glass', false) || get_theme_mod('wqar_header_overlay', false);
	$bg    = get_theme_mod('wqar_header_bg', '') ?: wqar_color('ink');
	$blur  = min(40, max(2, (int) get_theme_mod('wqar_header_glass_blur', 14)));
	$op    = number_format(min(95, max(10, (int) get_theme_mod('wqar_header_glass_opacity', 70))) / 100, 2, '.', '');
	return ':root{--wglass:' . ($glass ? 'rgba(' . wqar_hex_rgb($bg) . ',' . $op . ')' : $bg) . ';--wblur:' . ($glass ? 'blur(' . $blur . 'px) saturate(1.6)' : 'none') . ';--wgrad:' . (wqar_nh_gradient() ?: $bg) . '}';
}

/* قبل استعلام الصفحة: لا زيارة تُسجَّل ولا قالب يُحمَّل */
add_action('parse_request', function ($wp) {
	$app  = trim((string) $wp->request, '/') === 'app';
	$what = isset($_GET['wqapp']) ? sanitize_key(wp_unslash($_GET['wqapp'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if (!$app && $what !== 'head' && $what !== 'sw') return;
	if (!wqar_app_on()) {
		/* أُطفئ من اللوحة ومن ثبّته ما زال يفتح عنوانه: إلى الرئيسية */
		if ($app && !wqar_launch_taken('app')) { nocache_headers(); wp_safe_redirect(home_url('/')); exit; }
		return;
	}
	header('X-Robots-Tag: noindex, nofollow');
	if ($app) {
		$home = home_url('/');
		if (isset($_SERVER['HTTP_HOST']) && wqar_app_origin($home) !== wqar_app_origin(wp_parse_url($home, PHP_URL_SCHEME) . '://' . sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])))) { wp_safe_redirect($home); exit; }
	}
	status_header(200);
	header('Cache-Control: no-cache');
	if (!$app) header('X-LiteSpeed-Cache-Control: public,max-age=3600'); /* الردّان واحد لكل الزوار، وحفظ اللوحة أو التحديث يمحوهما */
	if ($what === 'head') {
		header('Content-Type: application/json; charset=utf-8');
		echo wp_json_encode(wqar_app_head());
		exit;
	}
	$dir = get_template_directory();
	$uri = get_template_directory_uri() . '/assets/app/';
	$ver = '?ver=' . rawurlencode(wp_get_theme(get_template())->get('Version'));
	if ($what === 'sw') {
		header('Content-Type: application/javascript; charset=utf-8');
		header('Service-Worker-Allowed: ' . wqar_pwa_base());
		$files = [$uri . 'shell.css' . $ver, $uri . 'shell.js' . $ver, $uri . 'cairo-arabic.woff2', $uri . 'cairo-latin.woff2'];
		foreach (array_merge(wqar_app_sites(), wqar_app_window([])) as $x) $files[] = $x['icon'];
		$files = array_values(array_unique(array_filter($files, function ($f) { return wqar_app_origin($f) === wqar_app_origin(home_url('/')); })));
		echo 'const CFG=' . wp_json_encode(['app' => wqar_app_path(), 'home' => wqar_pwa_base(), 'v' => $ver, 'files' => $files]) . ";\n";
		readfile($dir . '/assets/app/sw.js');
		exit;
	}
	header('Content-Type: text/html; charset=utf-8');
	header("Content-Security-Policy: frame-ancestors 'none'");
	require $dir . '/app-page.php';
	exit;
});

/* سطر صغير في رأس صفحات وقار:
   - داخل التطبيق: تُحمَّل ملفاته للصفحة.
   - صفحة فتحها الهاتف في نافذة التطبيق وحدها (رابط من واتساب، أو تطبيق ثُبّت قبل 3.6): تُفتح داخل الغلاف. العنوان يُقرأ من ملف التثبيت فلا يُكتب هنا. */
add_action('wp_head', function () {
	if (!wqar_app_on() || is_customize_preview()) return;
	$uri = get_template_directory_uri() . '/assets/app/';
	$ver = '?ver=' . rawurlencode(wp_get_theme(get_template())->get('Version'));
	$w   = ['shell' => wqar_app_origin(home_url('/')), 'site' => 'wqar', 'find' => admin_url('admin-ajax.php?action=wqar_live_search&q='), 'sub' => html_entity_decode(get_bloginfo('description'), ENT_QUOTES, 'UTF-8')];
	$out = '';
	if (wqar_pwa_app() !== 'games') {
		$out = 'else if(self===top&&(navigator.standalone===true||matchMedia("(display-mode: standalone)").matches)&&S()!=="games"){D.style.visibility="hidden";var ok=function(){D.style.visibility=""};'
			. 'fetch(' . wp_json_encode(wqar_pwa_url('manifest')) . ',{cache:"no-cache"}).then(function(r){return r.json()}).then(function(m){if(new URL(m.start_url,location.href).pathname===' . wp_json_encode(wqar_pwa_base()) . ')return ok();location.replace(m.start_url+"?u="+encodeURIComponent(location.href))}).catch(ok);setTimeout(ok,6000)}';
	}
	echo '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1">(function(){var D=document.documentElement,g=name.split(":");function S(){try{return sessionStorage.getItem("wqPwaApp")}catch(e){}}'
		. 'if(self!==top&&g[0]==="wqapp"){D.classList.add("in-app");D.style.setProperty("--app-top",parseInt(g[1],10)+"px");D.style.setProperty("--app-bottom",parseInt(g[2],10)+"px");window.wqApp=' . wp_json_encode($w, JSON_HEX_TAG) . ';'
		. 'document.write(' . wp_json_encode('<link rel="stylesheet" href="' . esc_url($uri . 'site.css' . $ver) . '"><script defer src="' . esc_url($uri . 'site.js' . $ver) . '"></script>', JSON_HEX_TAG) . ')}' . $out . '})();</script>' . "\n";
}, 1);

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_app', ['title' => 'التطبيق', 'panel' => 'wqar_general_panel', 'priority' => 61, 'description' => 'ما يفتحه من ثبّت التطبيق. الشعارات والروابط وتطبيقات النافذة من قسم «التطبيقات» في اللوحة.']);
	$n = 0;
	foreach ([
		'show'  => ['التثبيت يفتح التطبيق الذي يجمع المواقع (وبدونه يفتح وقار وحده)', 'checkbox', 'wqar_sanitize_bool'],
		'title' => ['عنوان نافذة التطبيقات', 'text', 'sanitize_text_field'],
		'games' => ['ألعاب الصغار في نافذة التطبيقات (تفتح موقعها)', 'checkbox', 'wqar_sanitize_bool'],
		'tag_w' => ['الاسم القصير لوقار بجانب عنوان الصوت', 'text', 'sanitize_text_field'],
		'tag_r' => ['الاسم القصير لرواق', 'text', 'sanitize_text_field'],
		'tag_s' => ['الاسم القصير للإذاعة', 'text', 'sanitize_text_field'],
	] as $k => $x) {
		$wp->add_setting('wqar_app_' . $k, ['default' => wqar_app_defaults()[$k], 'sanitize_callback' => $x[2]]);
		$wp->add_control('wqar_app_' . $k, ['section' => 'wqar_app', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n]);
	}
}, 20);

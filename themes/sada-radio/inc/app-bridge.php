<?php
/**
 * الإذاعة داخل تطبيق وقار (التطبيق المثبّت من www.wqargroup.com).
 * يعمل داخل التطبيق وحده: زائر المتصفح لا يحمّل شيئًا من assets/app ولا يتغير عليه شيء.
 * - سطر في رأس الصفحة يعرف أن الصفحة داخل التطبيق فيحمّل site.css وsite.js (الملفان مطابقان لما في قالب وقار).
 * - /?wqapp=head : قائمة الموقع كما في ترويسته، يجلبها التطبيق عند فتحه.
 * - /?wqapp=sw   : آخر نسخة من الصفحات لانقطاع الاتصال فقط (assets/app/sw.js).
 */
if (!defined('ABSPATH')) exit;

/* عنوان التطبيق. وحده يُسمح له بقراءة القائمة ومخاطبة الصفحة */
function sada_app_shell() { return (string) apply_filters('sada_app_shell', 'https://www.wqargroup.com'); }
function sada_app_ver() { return '?ver=' . rawurlencode(wp_get_theme(get_template())->get('Version')); }

function sada_app_menu() {
	ob_start();
	wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'fallback_cb' => 'sada_fallback_menu', 'depth' => 1]);
	preg_match_all('#<a\b[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', (string) ob_get_clean(), $m, PREG_SET_ORDER);
	$out = [];
	foreach ($m as $x) $out[] = ['t' => trim(html_entity_decode(wp_strip_all_tags($x[2]), ENT_QUOTES, 'UTF-8')), 'url' => WP_Http::make_absolute_url(html_entity_decode($x[1], ENT_QUOTES, 'UTF-8'), home_url('/'))];
	return $out;
}

/* قبل استعلام الصفحة: رد صغير بلا زيارة تُسجَّل */
add_action('parse_request', function () {
	$w = isset($_GET['wqapp']) ? sanitize_key(wp_unslash($_GET['wqapp'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ($w !== 'head' && $w !== 'sw') return;
	status_header(200);
	header('X-Robots-Tag: noindex, nofollow');
	header('Cache-Control: no-cache');
	header('X-LiteSpeed-Cache-Control: public,max-age=3600'); /* يردّ به الخادم دون تشغيل ووردبريس */
	if ($w === 'head') {
		header('Content-Type: application/json; charset=utf-8');
		header('Access-Control-Allow-Origin: ' . sada_app_shell());
		echo wp_json_encode(['menu' => sada_app_menu(), 'sub' => html_entity_decode(get_bloginfo('description'), ENT_QUOTES, 'UTF-8'), 'account' => '', 'over' => true]);
		exit;
	}
	header('Content-Type: application/javascript; charset=utf-8');
	readfile(get_template_directory() . '/assets/app/sw.js');
	exit;
});

add_action('wp_head', function () {
	if (is_customize_preview()) return;
	$uri = get_template_directory_uri() . '/assets/app/';
	$w   = ['shell' => sada_app_shell(), 'site' => 'sada-radio', 'find' => add_query_arg(['subtype' => 'episode', 'per_page' => 8], rest_url('wp/v2/search')) . '&search=', 'sub' => html_entity_decode(get_bloginfo('description'), ENT_QUOTES, 'UTF-8'), 'sw' => (string) (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/') . '?wqapp=sw'];
	echo '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1">(function(){var D=document.documentElement,g=name.split(":");if(self===top||g[0]!=="wqapp")return;'
		. 'D.classList.add("in-app");D.style.setProperty("--app-top",parseInt(g[1],10)+"px");D.style.setProperty("--app-bottom",parseInt(g[2],10)+"px");window.wqApp=' . wp_json_encode($w, JSON_HEX_TAG) . ';'
		. 'document.write(' . wp_json_encode('<link rel="stylesheet" href="' . esc_url($uri . 'site.css' . sada_app_ver()) . '"><script defer src="' . esc_url($uri . 'site.js' . sada_app_ver()) . '"></script>', JSON_HEX_TAG) . ')})();</script>' . "\n";
}, 1);

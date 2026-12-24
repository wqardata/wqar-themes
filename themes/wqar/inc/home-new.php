<?php
if (!defined('ABSPATH')) exit;

/* ===== التطبيقات وألعاب الصغار في الرئيسية =====
   الواجهة والمنصات بالشكل الجديد (parts/home-new-platforms.php). الكتب والمرئيات بتصميمها الأصلي بلا تغيير (parts/home-releases.php).
   الهيدر الجديد وألوانه في الموقع كله، والفوتر الأصلي بالألوان الجديدة. والمضاف: القسمان، وحركة السحب الناعمة، وحركة روابط «عرض …». */

function wqar_nh_defaults() {
	return [
		'apps_show'   => true,
		'apps_title'  => 'التطبيقات',
		'apps_all'    => 'عرض التطبيقات',
		'apps_sub'    => 'تطبيقات مجموعة وقار الحصرية، ثبّتها على جهازك',
		'apps_btn'    => 'تثبيت',
		'games_show'  => true,
		'games_title' => 'ألعاب الصغار',
		'games_all'   => 'عرض الألعاب',
		'games_sub'   => 'ألعاب حصرية للأطفال، تفتح بملء الشاشة',
		'hero'        => true,
		'store_hide'  => true,
		'colors'      => true,
		'nav'         => true,
		'nav_pf'      => 'المنصات',
		'nav_books'   => 'الكتب',
		'nav_vis'     => 'المرئيات',
	];
}
function wqar_nh($k) { return get_theme_mod('wqar_nh_' . $k, wqar_nh_defaults()[$k]); }

/* المنصات داخل الواجهة: تحتاج الواجهة ظاهرة وقسم المنصات مفعّلًا */
function wqar_nh_hero_on() { return wqar_nh('hero') && get_theme_mod('wqar_hero_show', true) && wqar_nh_platforms(); }

/* بطاقة المتجر تُخفى ما دامت ألعابه وتطبيقاته معروضة في الرئيسية نفسها */
function wqar_nh_platforms() {
	if (!get_theme_mod('wqar_pf_show', true) || !in_array('platforms', wqar_home_slots(), true)) return [];
	$items = wqar_platform_items();
	if (!wqar_nh('store_hide')) return $items;
	foreach (['apps', 'games'] as $k) { if (!wqar_nh($k . '_show') || !wqar_launch_items($k)) return $items; }
	return array_values(array_filter($items, function ($i) { return strpos((string) wp_parse_url($i['url'], PHP_URL_HOST), 'store.') !== 0; }));
}

/* تدرّج الواجهة نفسه (من إعداداتها) للهيدر والفوتر. بلا لون ثانٍ يبقى لوناهما من إعداداتهما */
function wqar_nh_gradient() {
	$b = wqar_sanitize_color_opt(get_theme_mod('wqar_hero_bg2', ''));
	$a = wqar_sanitize_color_opt(get_theme_mod('wqar_hero_bg', '')) ?: wqar_color('ink');
	return wqar_nh('colors') && $b ? 'linear-gradient(' . (int) get_theme_mod('wqar_hero_bg_angle', 135) . 'deg,' . $a . ',' . $b . ')' : '';
}

/* أقسام القائمة العلوية: [محدد القسم في الرئيسية، الاسم، صفحته من بقية الصفحات] */
function wqar_nh_sections() {
	$slots = wqar_home_slots();
	$s     = [];
	foreach ($slots as $x) {
		if ($x === 'platforms' && get_theme_mod('wqar_pf_show', true) && wqar_platform_items()) $s[] = ['platforms', wqar_nh('nav_pf'), home_url('/#platforms')];
		if ($x === 'releases') {
			$s[] = ['releases', wqar_nh('nav_books'), wqar_rt_tab_url('print')];
			if (wqar_home_on('vis_show') && (int) wp_count_posts('wqar_visual')->publish > 0) $s[] = ['visuals', wqar_nh('nav_vis'), wqar_rt_tab_url('visual')];
		}
	}
	foreach (['apps', 'games'] as $k) { if (wqar_nh($k . '_show') && wqar_launch_items($k)) $s[] = [$k, wqar_nh($k . '_title'), wqar_launch_url($k)]; }
	return array_values(array_filter($s, function ($x) { return $x[1] !== ''; }));
}
/* في الموقع كله: في الرئيسية تنزل إلى القسم، وفي بقية الصفحات تفتح صفحته */
function wqar_nh_nav_on() {
	static $on = null;
	if ($on === null) $on = wqar_nh('nav') && wqar_nh_sections();
	return $on;
}

function wqar_nh_nav_html() {
	$o    = '<ul>';
	$here = isset($_SERVER['REQUEST_URI']) ? untrailingslashit((string) wp_unslash($_SERVER['REQUEST_URI'])) : '';
	foreach (wqar_nh_sections() as $s) {
		$q   = wp_parse_url($s[2]);
		$cur = !is_front_page() && !isset($q['fragment']) && untrailingslashit((isset($q['path']) ? $q['path'] : '') . (isset($q['query']) ? '?' . $q['query'] : '')) === $here;
		$o  .= '<li><a href="' . (is_front_page() ? esc_attr('#' . $s[0]) : esc_url($s[2])) . '"' . ($cur ? ' aria-current="page"' : '') . '>' . esc_html($s[1]) . '</a></li>';
	}
	return $o . '</ul>';
}

add_filter('body_class', function ($c) {
	if (wqar_nh_nav_on()) $c[] = 'wqar-nh-nav';
	if (is_front_page() && wqar_nh_hero_on()) $c[] = 'wqar-nh';
	return $c;
});

add_action('wp_enqueue_scripts', function () {
	$g = wqar_nh_gradient();
	if ($g !== '') wp_add_inline_style('wqar-style', 'body:not(.wqar-header-overlay) .site-header,.site-footer{background:' . $g . ';}');
}, 48);
add_action('wp_enqueue_scripts', function () {
	if (!is_front_page() && wqar_launch_view() === '') return;
	$v = wp_get_theme()->get('Version');
	wp_enqueue_style('wqar-home', get_template_directory_uri() . '/assets/home.css', ['wqar-style'], $v);
	wp_enqueue_script('wqar-home', get_template_directory_uri() . '/assets/home.js', ['wqar-main'], $v, true);
}, 15);

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_home_new', ['title' => 'الشكل الجديد والتطبيقات والألعاب', 'panel' => 'wqar_home_panel', 'priority' => 5]);
	$n = 0;
	foreach ([
		'hero'        => ['المنصات داخل الواجهة العلوية بالشكل الجديد (أوقفه لتعود قسمًا مستقلًا)', 'checkbox'],
		'store_hide'  => ['إخفاء بطاقة المتجر ما دام قسما التطبيقات والألعاب ظاهرين', 'checkbox'],
		'colors'      => ['ألوان الواجهة المتدرجة للهيدر والفوتر في الموقع كله', 'checkbox'],
		'apps_show'   => ['إظهار قسم التطبيقات', 'checkbox'],
		'apps_title'  => ['عنوان التطبيقات', 'text'],
		'apps_all'    => ['رابط التطبيقات', 'text'],
		'apps_sub'    => ['النص تحت عنوان صفحة التطبيقات', 'text'],
		'apps_btn'    => ['زر التطبيق', 'text'],
		'games_show'  => ['إظهار قسم الألعاب', 'checkbox'],
		'games_title' => ['عنوان الألعاب', 'text'],
		'games_all'   => ['رابط الألعاب', 'text'],
		'games_sub'   => ['النص تحت عنوان صفحة الألعاب', 'text'],
		'nav'         => ['القائمة العلوية من أقسام الموقع (أوقفها لتعود القائمة المحفوظة في ووردبريس)', 'checkbox'],
		'nav_pf'      => ['اسم المنصات في القائمة', 'text'],
		'nav_books'   => ['اسم الكتب في القائمة', 'text'],
		'nav_vis'     => ['اسم المرئيات في القائمة', 'text'],
	] as $k => $x) {
		$wp->add_setting('wqar_nh_' . $k, ['default' => wqar_nh_defaults()[$k], 'sanitize_callback' => $x[1] === 'checkbox' ? 'wqar_sanitize_bool' : 'sanitize_text_field']);
		$wp->add_control('wqar_nh_' . $k, ['section' => 'wqar_home_new', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n]);
	}
});

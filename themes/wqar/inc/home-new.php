<?php
if (!defined('ABSPATH')) exit;

/* ===== التطبيقات وألعاب الصغار في الرئيسية =====
   الواجهة والمنصات والكتب والمرئيات بتصميمها الأصلي بلا تغيير (front-page.php وparts/home-*.php).
   المضاف: القسمان، وقائمة الرئيسية من أقسامها، وحركة السحب الناعمة، وحركة روابط «عرض …». */

function wqar_nh_defaults() {
	return [
		'apps_show'   => true,
		'apps_title'  => 'التطبيقات',
		'apps_all'    => 'عرض التطبيقات',
		'apps_btn'    => 'تثبيت',
		'games_show'  => true,
		'games_title' => 'ألعاب الصغار',
		'games_all'   => 'عرض الألعاب',
		'nav'         => true,
		'nav_pf'      => 'المنصات',
		'nav_books'   => 'الكتب',
		'nav_vis'     => 'المرئيات',
	];
}
function wqar_nh($k) { return get_theme_mod('wqar_nh_' . $k, wqar_nh_defaults()[$k]); }

/* أقسام الصفحة للقائمة العلوية: [محدد القسم في الصفحة، الاسم] */
function wqar_nh_sections() {
	$slots = wqar_home_slots();
	$s     = [];
	foreach ($slots as $x) {
		if ($x === 'platforms' && get_theme_mod('wqar_pf_show', true) && wqar_platform_items()) $s[] = ['platforms', wqar_nh('nav_pf')];
		if ($x === 'releases') {
			$s[] = ['releases', wqar_nh('nav_books')];
			if (wqar_home_on('vis_show') && (int) wp_count_posts('wqar_visual')->publish > 0) $s[] = ['visuals', wqar_nh('nav_vis')];
		}
	}
	foreach (['apps', 'games'] as $k) { if (wqar_nh($k . '_show') && wqar_launch_items($k)) $s[] = [$k, wqar_nh($k . '_title')]; }
	return array_values(array_filter($s, function ($x) { return $x[1] !== ''; }));
}
/* في الرئيسية وحدها: بقية الصفحات تبقى بهيدرها وقائمتها الأصليين */
function wqar_nh_nav_on() { return is_front_page() && wqar_nh('nav') && wqar_nh_sections(); }

function wqar_nh_nav_html() {
	$o = '<ul>';
	foreach (wqar_nh_sections() as $s) $o .= '<li><a href="' . esc_attr('#' . $s[0]) . '">' . esc_html($s[1]) . '</a></li>';
	return $o . '</ul>';
}

add_filter('body_class', function ($c) {
	if (wqar_nh_nav_on()) $c[] = 'wqar-nh-nav';
	return $c;
});

add_action('wp_enqueue_scripts', function () {
	if (!is_front_page() && wqar_launch_view() === '') return;
	$v = wp_get_theme()->get('Version');
	wp_enqueue_style('wqar-home', get_template_directory_uri() . '/assets/home.css', ['wqar-style'], $v);
	wp_enqueue_script('wqar-home', get_template_directory_uri() . '/assets/home.js', ['wqar-main'], $v, true);
}, 15);

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_home_new', ['title' => 'التطبيقات والألعاب وقائمة الرئيسية', 'panel' => 'wqar_home_panel', 'priority' => 5]);
	$n = 0;
	foreach ([
		'apps_show'   => ['إظهار قسم التطبيقات', 'checkbox'],
		'apps_title'  => ['عنوان التطبيقات', 'text'],
		'apps_all'    => ['رابط التطبيقات', 'text'],
		'apps_btn'    => ['زر التطبيق', 'text'],
		'games_show'  => ['إظهار قسم الألعاب', 'checkbox'],
		'games_title' => ['عنوان الألعاب', 'text'],
		'games_all'   => ['رابط الألعاب', 'text'],
		'nav'         => ['القائمة العلوية في الرئيسية من أقسامها (بقية الصفحات بقائمتها الأصلية)', 'checkbox'],
		'nav_pf'      => ['اسم المنصات في القائمة', 'text'],
		'nav_books'   => ['اسم الكتب في القائمة', 'text'],
		'nav_vis'     => ['اسم المرئيات في القائمة', 'text'],
	] as $k => $x) {
		$wp->add_setting('wqar_nh_' . $k, ['default' => wqar_nh_defaults()[$k], 'sanitize_callback' => $x[1] === 'checkbox' ? 'wqar_sanitize_bool' : 'sanitize_text_field']);
		$wp->add_control('wqar_nh_' . $k, ['section' => 'wqar_home_new', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n]);
	}
});

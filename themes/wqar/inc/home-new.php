<?php
if (!defined('ABSPATH')) exit;

/* ===== شكل الرئيسية الجديد =====
   المنصات داخل الواجهة، ثم الكتب والمرئيات والتطبيقات والألعاب، والقائمة العلوية من أقسامها.
   «الشكل السابق» يبقى خيارًا: اللوحة ← الصفحة الرئيسية ← شكل الرئيسية. الواجهة والمنصات والبطاقات تتبع إعداداتها الموجودة. */

function wqar_nh_defaults() {
	return [
		'look'        => 'new',
		'nav'         => true,
		'store_hide'  => true,
		'pf_label'    => 'المنصات',
		'books_title' => 'الكتب',
		'books_all'   => 'عرض الكتب',
		'vis_title'   => 'المرئيات',
		'vis_all'     => 'عرض المرئيات',
		'apps_title'  => 'التطبيقات',
		'apps_btn'    => 'تثبيت',
		'apps_all'    => 'عرض التطبيقات',
		'games_title' => 'ألعاب الصغار',
		'games_all'   => 'عرض الألعاب',
	];
}
function wqar_nh($k) { return get_theme_mod('wqar_nh_' . $k, wqar_nh_defaults()[$k]); }
function wqar_nh_on() { return wqar_nh('look') !== 'classic'; }

/* بطاقة المتجر تُخفى ما دامت ألعابه وتطبيقاته معروضة في الرئيسية نفسها */
function wqar_nh_platforms() {
	if (!get_theme_mod('wqar_pf_show', true) || !in_array('platforms', wqar_home_slots(), true)) return [];
	$items = wqar_platform_items();
	if (!wqar_nh('store_hide') || !wqar_launch_items('games') || !wqar_launch_items('apps')) return $items;
	return array_values(array_filter($items, function ($i) { return strpos((string) wp_parse_url($i['url'], PHP_URL_HOST), 'store.') !== 0; }));
}

function wqar_nh_has_visuals() { return wqar_home_on('vis_show') && (int) wp_count_posts('wqar_visual')->publish > 0; }

/* أقسام الصفحة للقائمة العلوية: [المعرّف، الاسم] */
function wqar_nh_sections() {
	$rel = in_array('releases', wqar_home_slots(), true);
	$s   = [];
	if (wqar_nh_platforms()) $s[] = ['platforms', wqar_nh('pf_label')];
	if ($rel) $s[] = ['releases', wqar_nh('books_title')];
	if ($rel && wqar_nh_has_visuals()) $s[] = ['visuals', wqar_nh('vis_title')];
	if (wqar_launch_items('apps')) $s[] = ['apps', wqar_nh('apps_title')];
	if (wqar_launch_items('games')) $s[] = ['games', wqar_nh('games_title')];
	return array_values(array_filter($s, function ($x) { return $x[1] !== ''; }));
}
/* في الرئيسية وحدها: بقية الصفحات تبقى بهيدرها وقائمتها الأصليين */
function wqar_nh_nav_on() { return is_front_page() && wqar_nh_on() && wqar_nh('nav') && wqar_nh_sections(); }

function wqar_nh_nav_html() {
	$o    = '<ul>';
	foreach (wqar_nh_sections() as $s) $o .= '<li><a href="' . esc_attr('#' . $s[0]) . '">' . esc_html($s[1]) . '</a></li>';
	return $o . '</ul>';
}

function wqar_nh_head($title, $url = '', $all = '', $extra = '') {
	echo '<div class="nh-head"><h2>' . esc_html($title) . '</h2>';
	if ($url && $all !== '') echo '<a class="nh-all" href="' . esc_url($url) . '">' . esc_html($all) . wqar_hero_btn_icon('arrow') . '</a>';
	echo $extra . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- نص ثابت من القالب
}

add_filter('body_class', function ($c) {
	if (wqar_nh_nav_on()) $c[] = 'wqar-nh-nav';
	if ((is_front_page() && wqar_nh_on()) || wqar_launch_view() !== '') $c[] = 'wqar-nh';
	return $c;
});

add_action('wp_enqueue_scripts', function () {
	if ((!is_front_page() || !wqar_nh_on()) && wqar_launch_view() === '') return;
	$v = wp_get_theme()->get('Version');
	wp_enqueue_style('wqar-home', get_template_directory_uri() . '/assets/home.css', ['wqar-style'], $v);
	wp_enqueue_script('wqar-home', get_template_directory_uri() . '/assets/home.js', ['wqar-main'], $v, true);
}, 15);

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_home_new', ['title' => 'شكل الرئيسية', 'panel' => 'wqar_home_panel', 'priority' => 5]);
	$d = wqar_nh_defaults();
	$n = 0;
	$f = [
		'look'        => ['شكل الرئيسية', 'select'],
		'nav'         => ['القائمة العلوية في الرئيسية من أقسامها (بقية الصفحات بقائمتها الأصلية)', 'checkbox'],
		'store_hide'  => ['إخفاء بطاقة المتجر من المنصات ما دامت الألعاب والتطبيقات ظاهرة', 'checkbox'],
		'pf_label'    => ['اسم المنصات في القائمة', 'text'],
		'books_title' => ['عنوان الكتب', 'text'],
		'books_all'   => ['رابط الكتب', 'text'],
		'vis_title'   => ['عنوان المرئيات', 'text'],
		'vis_all'     => ['رابط المرئيات', 'text'],
		'apps_title'  => ['عنوان التطبيقات', 'text'],
		'apps_all'    => ['رابط التطبيقات', 'text'],
		'apps_btn'    => ['زر التطبيق', 'text'],
		'games_title' => ['عنوان الألعاب', 'text'],
		'games_all'   => ['رابط الألعاب', 'text'],
	];
	foreach ($f as $k => $x) {
		$san  = $x[1] === 'checkbox' ? 'wqar_sanitize_bool' : ($x[1] === 'select' ? function ($v) { return $v === 'classic' ? 'classic' : 'new'; } : 'sanitize_text_field');
		$args = ['section' => 'wqar_home_new', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n];
		if ($x[1] === 'select') $args['choices'] = ['new' => 'الشكل الجديد', 'classic' => 'الشكل السابق'];
		$wp->add_setting('wqar_nh_' . $k, ['default' => $d[$k], 'sanitize_callback' => $san]);
		$wp->add_control('wqar_nh_' . $k, $args);
	}
});

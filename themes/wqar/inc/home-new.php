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
		'apps_sub'    => 'تطبيقات مجموعة وقار الحصرية في مكان واحد',
		'apps_btn'    => 'فتح',
		'games_show'  => true,
		'games_title' => 'ألعاب الصغار',
		'games_all'   => 'عرض الألعاب',
		'games_sub'   => 'ألعاب حصرية للأطفال، تفتح بملء الشاشة',
		'apps_badge'  => 'تطبيق مختار',
		'apps_head'   => 'كل التطبيقات',
		'games_badge' => 'لعبة مختارة',
		'games_head'  => 'كل الألعاب',
		'games_tab'   => 'الكل',
		'games_btn'   => 'العب الآن',
		'games_exit'  => 'خروج من اللعبة',
		'apps_bg'     => '',
		'apps_bg2'    => '',
		'hero'        => true,
		'mark'        => true,
		'pf_bar'      => '',
		'store_hide'  => true,
		'colors'      => true,
		'nav'         => true,
		'nav_rel'     => 'إصداراتنا',
		'nav_vis'     => 'مرئيات',
		'nav_apps'    => 'تطبيقاتنا',
		'nav_games'   => 'ألعاب الصغار',
		'nav_rewaq'   => '',
		'nav_radio'   => 'الإذاعة',
		'nav_kids'    => '',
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

/* ترتيب أقسام الرئيسية من اللوحة. التطبيقات والألعاب إن لم توضعا في خانة تأتيان بعد آخر قسم من المنصات والإصدارات */
function wqar_nh_order() {
	$s    = wqar_home_slots();
	$main = array_keys(array_intersect($s, ['releases', 'platforms']));
	array_splice($s, $main ? max($main) + 1 : 0, 0, array_diff(['apps', 'games'], $s));
	return $s;
}

/* تدرّج الواجهة نفسه (من إعداداتها) للهيدر والفوتر. بلا لون ثانٍ يبقى لوناهما من إعداداتهما */
function wqar_nh_gradient() {
	$b = wqar_sanitize_color_opt(get_theme_mod('wqar_hero_bg2', ''));
	$a = wqar_sanitize_color_opt(get_theme_mod('wqar_hero_bg', '')) ?: wqar_color('ink');
	return wqar_nh('colors') && $b ? 'linear-gradient(' . (wqar_hm_on() ? 360 - (int) get_theme_mod('wqar_hero_bg_angle', 135) : (int) get_theme_mod('wqar_hero_bg_angle', 135)) . 'deg,' . (wqar_hm_on() ? $b . ',' . $a : $a . ',' . $b) . ')' : '';
}

/* القائمة العلوية: [محدد القسم في الرئيسية أو فراغ لرابط خارجي، الاسم، الصفحة].
   الأقسام ثم المنصات. اسم المنصة من اللوحة إلا إن كُتب لها اسم خاص بالقائمة */
function wqar_nh_sections() {
	static $s = null;
	if ($s !== null) return $s;
	if (wqar_hm_on()) return $s = wqar_hm_sections();
	$s    = [];
	$home = in_array('releases', wqar_home_slots(), true);
	$hub  = wqar_rt_hub_url();
	$s[]  = [$home ? 'releases' : '', wqar_nh('nav_rel'), $hub !== '' ? $hub : wqar_rt_tab_url('print')];
	if ((int) wp_count_posts('wqar_visual')->publish > 0) $s[] = [$home && wqar_home_on('vis_show') ? 'visuals' : '', wqar_nh('nav_vis'), wqar_rt_tab_url('visual')];
	foreach (['apps', 'games'] as $k) { if (wqar_nh($k . '_show') && wqar_launch_items($k)) $s[] = [$k, wqar_nh('nav_' . $k), wqar_launch_url($k)]; }
	/* المنصة تُعرف من عنوان موقعها، فالإذاعة قد تكون في خانة منصة أخرى */
	foreach (['rewaq' => 'edu.', 'radio' => 'radio.', 'kids' => 'kids.'] as $k => $h) {
		foreach (wqar_platform_items() as $i) {
			if (strpos((string) wp_parse_url($i['url'], PHP_URL_HOST), $h) !== 0) continue;
			$s[] = ['', wqar_nh('nav_' . $k) !== '' ? wqar_nh('nav_' . $k) : $i['name'], $i['url']];
			break;
		}
	}
	return $s = array_values(array_filter($s, function ($x) { return $x[1] !== ''; }));
}
/* في الموقع كله: في الرئيسية تنزل إلى القسم، وفي بقية الصفحات تفتح صفحته */
function wqar_nh_nav_on() {
	static $on = null;
	if ($on === null) $on = wqar_nh('nav') && wqar_nh_sections();
	return $on;
}

/* أيقونة كل قسم في قائمة الجوال، من نوع القسم أو رابطه لا من اسمه، فتبقى صحيحة إن غُيّر الاسم من اللوحة */
function wqar_nh_icon($k) {
	$i = [
		'print' => '<path d="M4 4.500h4v15H4zM8 4.500h4v15H8zM12.800 5.800l3.900-1 3.800 14.200-3.900 1zM4 8.500h4M8 15.500h4"/>',
		'visual' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10.500 9.300v5.400l4.500-2.700z"/>',
		'article' => '<path d="M6 3.500h8.500L19 8v12.500H6zM14 3.500V8.500h5M9 12.500h7M9 16h5"/>',
		'games' => '<path d="M8 7h8a5 5 0 0 1 4.900 4l.8 4.200a2.600 2.600 0 0 1-4.700 1.900L15.500 15h-7L7 17.100a2.600 2.600 0 0 1-4.700-1.900L3.100 11A5 5 0 0 1 8 7zM8.500 9.500v3M7 11h3M15 11h.01M17 11h.01"/>',
		'kids' => '<rect x="3" y="7.500" width="18" height="12" rx="2.500"/><path d="M8 3.500l4 4 4-4"/>',
		'radio' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.500 11a6.500 6.500 0 0 0 13 0M12 17.500V21"/>',
		'edu' => '<path d="M21.420 10.922a1 1 0 0 0-.019-1.838L12.830 5.180a2 2 0 0 0-1.660 0L2.600 9.080a1 1 0 0 0 0 1.832l8.570 3.908a2 2 0 0 0 1.660 0z"/><path d="M22 10v6"/><path d="M6 12.500V16a6 3 0 0 0 12 0v-3.500"/>',
		'apps' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
		'inst' => '<path d="M12 4v11m-5-5 5 5 5-5M5 20h14"/>',
	];
	return isset($i[$k]) ? '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $i[$k] . '</svg>' : '';
}
function wqar_nh_kind($s) {
	if (!empty($s[3])) return $s[3];
	foreach (['apps', 'games'] as $k) { if ($s[2] === wqar_launch_url($k)) return $k; }
	if (preg_match('/^(edu|radio|kids)\./', (string) wp_parse_url($s[2], PHP_URL_HOST), $m)) return $m[1];
	return $s[2] === wqar_rt_tab_url('visual') ? 'visual' : 'print';
}

function wqar_nh_nav_html() {
	$o    = '<ul>';
	$here = wp_parse_url(isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/');
	$here = untrailingslashit(isset($here['path']) ? $here['path'] : '/');
	$vis  = function_exists('wqar_rtype') && wqar_rt_ctx() && wqar_rtype() === 'visual';
	foreach (wqar_nh_sections() as $s) {
		$q   = wp_parse_url($s[2]);
		$own = isset($q['host']) && $q['host'] === wp_parse_url(home_url(), PHP_URL_HOST);
		/* المرئيات تبويب في صفحة الإصدارات نفسها، فيُميَّز بينهما بالتبويب المفتوح */
		if (!empty($s[3]) && wqar_rt_ctx()) $cur = $s[3] === wqar_rtype(); /* الشكل الحديث: يبقى مميزًا في الصفحة الثانية وما بعدها */
		else $cur = $own && !is_front_page() && untrailingslashit(isset($q['path']) ? $q['path'] : '/') === $here && (!wqar_rt_ctx() || !empty($s[3]) ? !wqar_rt_ctx() || (!empty($s[3]) && $s[3] === wqar_rtype()) : $vis === (strpos(isset($q['query']) ? $q['query'] : '', 'rtype=visual') !== false));
		$o  .= '<li><a href="' . (is_front_page() && $s[0] !== '' ? esc_attr('#' . $s[0]) : esc_url($s[2])) . '"' . ($cur ? ' aria-current="page"' : '') . '>' . wqar_nh_icon(wqar_nh_kind($s)) . esc_html($s[1]) . '</a></li>';
	}
	return $o . (function_exists('wqar_pwa_menu_link') ? wqar_pwa_menu_link() : '') . '</ul>';
}

add_filter('body_class', function ($c) {
	if (wqar_nh_nav_on()) $c[] = 'wqar-nh-nav';
	if (is_front_page() && !wqar_hm_on() && wqar_nh_hero_on()) $c[] = 'wqar-nh';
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
	wp_add_inline_script('wqar-home', 'window.wqExit=' . wp_json_encode((string) wqar_nh('games_exit')) . ';', 'before');
	$a = wqar_sanitize_color_opt(wqar_nh('apps_bg'));
	$b = wqar_sanitize_color_opt(wqar_nh('apps_bg2'));
	$p = wqar_sanitize_color_opt(wqar_nh('pf_bar'));
	$css = $a || $b ? '.nh-sec--apps{background:linear-gradient(225deg,' . ($a ?: $b) . ',' . ($b ?: $a) . ');}' : '';
	if ($p) $css .= '.nh-pf a{--bar:' . $p . ';}';
	if ($css !== '') wp_add_inline_style('wqar-home', $css);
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
		'apps_badge' => ['شارة العنصر المختار في صفحة التطبيقات', 'text'],
		'apps_head' => ['العنوان فوق قائمة التطبيقات في صفحتها', 'text'],
		'games_badge' => ['شارة اللعبة المختارة في صفحة الألعاب', 'text'],
		'games_head' => ['العنوان فوق قائمة الألعاب في صفحتها', 'text'],
		'games_tab' => ['تبويب كل الألعاب', 'text'],
		'games_btn' => ['زر اللعب على بطاقات الألعاب', 'text'],
		'games_exit' => ['زر الخروج من اللعبة', 'text'],
		'apps_bg'     => ['خلفية قسم التطبيقات في الرئيسية: اللون الأول', 'color'],
		'apps_bg2'    => ['خلفية قسم التطبيقات في الرئيسية: اللون الثاني (للتدرج)', 'color'],
		'mark'        => ['الشعار الخافت الكبير خلف الواجهة', 'checkbox'],
		'pf_bar'      => ['لون الشريط الجانبي لبطاقات المنصات داخل الواجهة', 'color'],
		'nav'         => ['القائمة العلوية من أقسام الموقع ومنصاته (أوقفها لتعود القائمة المحفوظة في ووردبريس)', 'checkbox'],
		'nav_rel'     => ['اسم الإصدارات في القائمة (الفارغ يخفيه)', 'text'],
		'nav_vis'     => ['اسم المرئيات في القائمة (الفارغ يخفيه)', 'text'],
		'nav_apps'    => ['اسم التطبيقات في القائمة (الفارغ يخفيه)', 'text'],
		'nav_games'   => ['اسم الألعاب في القائمة (الفارغ يخفيه)', 'text'],
		'nav_rewaq'   => ['اسم رواق في القائمة (الفارغ = اسم منصته)', 'text'],
		'nav_radio'   => ['اسم الإذاعة في القائمة (الفارغ = اسم منصتها)', 'text'],
		'nav_kids'    => ['اسم الصغار في القائمة (الفارغ = اسم منصتهم)', 'text'],
	] as $k => $x) {
		$wp->add_setting('wqar_nh_' . $k, ['default' => wqar_nh_defaults()[$k], 'sanitize_callback' => $x[1] === 'checkbox' ? 'wqar_sanitize_bool' : ($x[1] === 'color' ? 'wqar_sanitize_color_opt' : 'sanitize_text_field')]);
		if ($x[1] === 'color') { $wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_nh_' . $k, ['section' => 'wqar_home_new', 'label' => $x[0], 'priority' => ++$n])); continue; }
		$wp->add_control('wqar_nh_' . $k, ['section' => 'wqar_home_new', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n]);
	}
});

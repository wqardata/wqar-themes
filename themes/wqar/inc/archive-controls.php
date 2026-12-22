<?php
if (!defined('ABSPATH')) exit;

/* ===== التحكم الكامل في صفحة الأرشيف (قائمة الإصدارات/المقالات) =====
   المظهر ← تخصيص ← «وقار: صفحات الموقع» ← «صفحة الإصدارات (الأرشيف)». (أماكن الخيارات في اللوحة: inc/customizer-layout.php) يشمل صفحة المقالات الرئيسية والتصنيفات والبحث وصفحة قالب «قائمة الإصدارات». */

function wqar_arc_defaults() {
	return [
		'show_title'      => true,
		'show_cover'      => true,
		'show_excerpt'    => true,
		'show_date'       => false,
		'show_pages'      => true,
		'show_download'   => true,
		'show_details'    => true,
		'show_pagination' => true,
		'hover_lift'      => false,
		'title_text'      => 'إصداراتنا',
		'download_text'   => 'حمّل مجانًا',
		'details_text'    => 'التفاصيل',
		'empty_text'      => 'لا توجد نتائج.',
		'prev_text'       => 'السابق',
		'next_text'       => 'التالي',
		'per_page'        => 12,
		'order'           => 'date_desc',
		'cols'            => 0,
		'cols_mobile'     => 1,
		'gap'             => 24,
		'card_radius'     => 12,
		'cover_ratio'     => '16/9',
		'cover_fit'       => 'cover',
		'sec_padding'     => 56,
	];
}

function wqar_arc_on($key) {
	$d = wqar_arc_defaults();
	return (bool) get_theme_mod('wqar_arc_' . $key, isset($d[$key]) ? $d[$key] : true);
}

function wqar_arc_text($key) {
	$d = wqar_arc_defaults();
	$v = get_theme_mod('wqar_arc_' . $key, isset($d[$key]) ? $d[$key] : '');
	return is_string($v) ? $v : (string) $v;
}

function wqar_arc_num($key) {
	$d = wqar_arc_defaults();
	return (int) get_theme_mod('wqar_arc_' . $key, isset($d[$key]) ? $d[$key] : 0);
}

function wqar_arc_range($min, $max) {
	return function ($v) use ($min, $max) {
		return min($max, max($min, (int) $v));
	};
}

function wqar_arc_orders() {
	return [
		'date_desc'     => ['الأحدث أولًا', 'date', 'DESC'],
		'date_asc'      => ['الأقدم أولًا', 'date', 'ASC'],
		'modified_desc' => ['الأحدث تعديلًا', 'modified', 'DESC'],
		'title_asc'     => ['العنوان (أ ← ي)', 'title', 'ASC'],
		'title_desc'    => ['العنوان (ي ← أ)', 'title', 'DESC'],
	];
}

/* هل نحن الآن في صفحة أرشيف؟ (لا تشمل الرئيسية ولا المقالة المفردة) */
function wqar_is_archive_ctx() {
	if (is_front_page() || is_singular()) {
		return is_page_template('template-releases.php');
	}
	return is_home() || is_archive() || is_search();
}

function wqar_arc_query_args() {
	$all = wqar_arc_orders();
	$k   = wqar_arc_text('order');
	if (!isset($all[$k])) $k = 'date_desc';
	return [
		'posts_per_page' => max(1, wqar_arc_num('per_page')),
		'orderby'        => $all[$k][1],
		'order'          => $all[$k][2],
	];
}

add_action('pre_get_posts', function ($q) {
	if (is_admin() || !$q->is_main_query()) return;
	if (!($q->is_home() || $q->is_archive() || $q->is_search())) return;
	if ($q->is_front_page()) return;
	foreach (wqar_arc_query_args() as $k => $v) {
		$q->set($k, $v);
	}
	/* حصر الأرشيف والبحث في تصنيف الإصدارات (لا يُطبَّق على صفحة تصنيف بعينه) */
	/* البحث يشمل المقالات والكتب والكراسات والمرئي والصوتي */
	if ($q->is_search()) {
		$q->set('post_type', wqar_all_types());
		return;
	}
	if ($q->is_post_type_archive() || $q->is_tag()) return;
	/* الإصدارات = مقالات + كتب + كراسات + أوراق؛ الحصر بالتصنيف يمسّ المقالات فقط ولا يستبعد الكتب المحوَّلة */
	if ($q->is_category() || $q->get('category_name') || $q->get('cat')) return;
	$q->set('post_type', array_merge(['post'], wqar_book_types()));
	$ids = wqar_release_ids();
	if ($ids !== null) $q->set('post__in', $ids);
});

add_action('customize_register', function ($wp) {
	$defs = wqar_arc_defaults();

	$wp->add_panel('wqar_arc_panel', [
		'title'       => 'وقار: صفحة الأرشيف',
		'priority'    => 29,
		'description' => 'تحكم في صفحة قائمة المقالات/الإصدارات (الصفحة الرئيسية للمقالات، التصنيفات، البحث، وصفحة قالب «قائمة الإصدارات»). شكل البطاقة وما يظهر فيها في «وقار: صفحات الموقع ← بطاقة الإصدار». لمعاينة التغييرات افتح هذه الصفحة ثم اضغط تخصيص.',
	]);

	/* 1) العناصر والنصوص */
	$wp->add_section('wqar_arc_show', ['title' => 'العناصر والنصوص', 'panel' => 'wqar_arc_panel']);
	$bools = [
		'show_title'      => 'إظهار عنوان الصفحة',
		'show_pagination' => 'إظهار ترقيم الصفحات',
	];
	foreach ($bools as $k => $label) {
		$wp->add_setting('wqar_arc_' . $k, ['default' => $defs[$k], 'sanitize_callback' => 'wqar_sanitize_bool']);
		$wp->add_control('wqar_arc_' . $k, ['section' => 'wqar_arc_show', 'type' => 'checkbox', 'label' => $label]);
	}
	$texts = [
		'title_text'    => 'عنوان الصفحة الرئيسية للمقالات',
		'empty_text'    => 'رسالة عدم وجود نتائج',
		'prev_text'     => 'نص زر «السابق»',
		'next_text'     => 'نص زر «التالي»',
	];
	foreach ($texts as $k => $label) {
		$wp->add_setting('wqar_arc_' . $k, ['default' => $defs[$k], 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control('wqar_arc_' . $k, ['section' => 'wqar_arc_show', 'type' => 'text', 'label' => $label]);
	}

	/* 2) الترتيب وعدد المقالات */
	$wp->add_section('wqar_arc_query', ['title' => 'الترتيب والعدد', 'panel' => 'wqar_arc_panel']);
	$wp->add_setting('wqar_arc_per_page', ['default' => $defs['per_page'], 'sanitize_callback' => wqar_arc_range(1, 60)]);
	$wp->add_control('wqar_arc_per_page', ['section' => 'wqar_arc_query', 'type' => 'number', 'label' => 'عدد المقالات في كل صفحة', 'input_attrs' => ['min' => 1, 'max' => 60]]);
	$choices = [];
	foreach (wqar_arc_orders() as $k => $o) $choices[$k] = $o[0];
	$wp->add_setting('wqar_arc_order', ['default' => 'date_desc', 'sanitize_callback' => function ($v) { return isset(wqar_arc_orders()[$v]) ? $v : 'date_desc'; }]);
	$wp->add_control('wqar_arc_order', ['section' => 'wqar_arc_query', 'type' => 'select', 'label' => 'ترتيب المقالات', 'choices' => $choices]);

	/* 3) التخطيط */
	$wp->add_section('wqar_arc_layout', ['title' => 'التخطيط والمسافات', 'panel' => 'wqar_arc_panel']);
	$wp->add_setting('wqar_arc_cols', ['default' => 0, 'sanitize_callback' => wqar_arc_range(0, 6)]);
	$wp->add_control('wqar_arc_cols', ['section' => 'wqar_arc_layout', 'type' => 'select', 'label' => 'عدد الأعمدة على الحاسوب', 'choices' => [0 => 'تلقائي', 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6']]);
	$wp->add_setting('wqar_arc_cols_mobile', ['default' => 1, 'sanitize_callback' => wqar_arc_range(1, 2)]);
	$wp->add_control('wqar_arc_cols_mobile', ['section' => 'wqar_arc_layout', 'type' => 'select', 'label' => 'عدد الأعمدة على الجوال', 'choices' => [1 => '1', 2 => '2']]);
	$nums = [
		'gap'         => ['المسافة بين البطاقات (بكسل)', 0, 80],
		'sec_padding' => ['المسافة فوق القسم وتحته (بكسل)', 0, 160],
	];
	foreach ($nums as $k => $n) {
		$wp->add_setting('wqar_arc_' . $k, ['default' => $defs[$k], 'sanitize_callback' => wqar_arc_range($n[1], $n[2])]);
		$wp->add_control('wqar_arc_' . $k, ['section' => 'wqar_arc_layout', 'type' => 'number', 'label' => $n[0], 'input_attrs' => ['min' => $n[1], 'max' => $n[2]]]);
	}

	/* 4) الألوان */
	$wp->add_section('wqar_arc_colors', ['title' => 'الألوان', 'panel' => 'wqar_arc_panel', 'description' => 'اتركها فارغة لاتباع ألوان الموقع العامة.']);
	$colors = [
		'c_bg'         => 'خلفية الصفحة',
		'c_title'      => 'لون عنوان الصفحة',
		'c_page_on'    => 'لون الصفحة الحالية في الترقيم',
	];
	foreach ($colors as $k => $label) {
		$wp->add_setting('wqar_arc_' . $k, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_arc_' . $k, ['section' => 'wqar_arc_colors', 'label' => $label]));
	}
});

add_action('wp_enqueue_scripts', function () {
	if (!wqar_is_archive_ctx()) return;

	$col = function ($k) { return wqar_sanitize_color_opt(get_theme_mod('wqar_arc_' . $k, '')); };
	$s   = '.section--archive';
	$css = '';

	$css .= $s . '{padding-block:' . wqar_arc_num('sec_padding') . 'px;' . (($v = $col('c_bg')) ? 'background:' . $v . ';' : '') . '}';
	if ($v = $col('c_title')) $css .= $s . ' .section__title{color:' . $v . ';}';

	$cols = wqar_arc_num('cols');
	$grid = 'gap:' . wqar_arc_num('gap') . 'px;';
	if ($cols > 0) $grid .= 'grid-template-columns:repeat(' . $cols . ',minmax(0,1fr));';
	$css .= $s . ' .grid{' . $grid . '}';
	if ($cols > 2) $css .= '@media (max-width:900px){' . $s . ' .grid{grid-template-columns:repeat(2,minmax(0,1fr));}}';
	if ($cols > 0 || wqar_arc_num('cols_mobile') === 2) {
		$m = wqar_arc_num('cols_mobile') === 2 ? 2 : 1;
		$css .= '@media (max-width:600px){' . $s . ' .grid{grid-template-columns:repeat(' . $m . ',minmax(0,1fr));}}';
	}

	if ($v = $col('c_page_on')) $css .= $s . ' .page-numbers .current,' . $s . ' span.current{background:' . $v . ';border-color:' . $v . ';}';

	wp_add_inline_style('wqar-style', $css);
}, 40);

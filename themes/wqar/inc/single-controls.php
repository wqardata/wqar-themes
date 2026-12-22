<?php
if (!defined('ABSPATH')) exit;

/* ===== التحكم الكامل في صفحة المقالة (الإصدار) الواحدة =====
   المظهر ← تخصيص ← «وقار: صفحات الموقع» ← «صفحة المقالة» و«صفحة المقالة: إصدارات أخرى». (أماكن الخيارات في اللوحة: inc/customizer-layout.php) لمعاينة التغييرات افتح أي مقالة ثم اضغط تخصيص. */

function wqar_single_defaults() {
	return [
		'show_cover'     => true,
		'show_excerpt'   => true,
		'show_date'      => true,
		'show_views'     => true,
		'show_author'    => true,
		'show_pages'     => true,
		'pages_badge'    => true,
		'show_age'       => true,
		'age_icon'       => true,
		'show_download'  => true,
		'show_read'      => true,
		'show_note'      => true,
		'show_reader'    => true,
		'show_content'   => true,
		'show_related'   => true,
		'age_label'      => 'الفئة العمرية:',
		'download_text'  => 'حمّل مجانًا',
		'read_text'      => 'اقرأ هنا',
		'note_text'      => 'بعد التحميل، {link} ليصلك كل إصدار جديد.',
		'note_link_text' => 'تابعنا على تليجرام',
		'related_title'  => 'مقالات أخرى',
		'related_title_book' => 'مطبوعات أخرى',
		'related_count'  => 3,
		'rel_style'      => 'subtle',
		'rel_cols'       => 0,
		'rel_min'        => 0,
		'rel_gap'        => 0,
		'rel_ratio'      => 'default',
		'rel_pad'        => 0,
		'rel_title_size' => 0,
		'cover_pos'      => 'end',
		'cover_width'    => 50,
		'article_thumb'  => 160,
		'text_align'     => 'right',
		'cover_radius'   => 12,
		'top_padding'    => 48,
		'top_gap'        => 40,
		'reader_height'  => 80,
		'content_width'  => 70,
	];
}

function wqar_single_on($key) {
	$d = wqar_single_defaults();
	return (bool) get_theme_mod('wqar_single_' . $key, isset($d[$key]) ? $d[$key] : true);
}

function wqar_single_text($key) {
	$d = wqar_single_defaults();
	$v = get_theme_mod('wqar_single_' . $key, isset($d[$key]) ? $d[$key] : '');
	return is_string($v) ? $v : (string) $v;
}

function wqar_single_num($key) {
	$d = wqar_single_defaults();
	return (int) get_theme_mod('wqar_single_' . $key, isset($d[$key]) ? $d[$key] : 0);
}

function wqar_single_range($min, $max) {
	return function ($v) use ($min, $max) {
		return min($max, max($min, (int) $v));
	};
}

/* جملة المتابعة: {link} يُستبدل برابط تليجرام */
function wqar_single_note_html($url) {
	$text = wqar_single_text('note_text');
	if (strpos($text, '{link}') === false) {
		return esc_html($text);
	}
	$link  = '<a href="' . esc_url($url) . '" target="_blank" rel="noopener" data-track="follow" data-item="telegram-single">' . esc_html(wqar_single_text('note_link_text')) . '</a>';
	$parts = explode('{link}', $text, 2);
	return esc_html($parts[0]) . $link . esc_html($parts[1]);
}

add_action('customize_register', function ($wp) {
	$defs = wqar_single_defaults();

	$wp->add_panel('wqar_single_panel', [
		'title'       => 'وقار: صفحة المقالة',
		'priority'    => 29,
		'description' => 'تحكم في صفحة المقالة الواحدة. لمعاينة التغييرات افتح أي مقالة ثم اضغط تخصيص. خط العنوان والنص وحجمهما في القسم نفسه.',
	]);

	/* 1) العناصر */
	$wp->add_section('wqar_single_show', ['title' => 'العناصر والنصوص', 'panel' => 'wqar_single_panel']);

	$bools = [
		'show_cover'    => 'إظهار صورة الغلاف',
		'show_excerpt'  => 'إظهار الملخص تحت العنوان',
		'show_date'     => 'إظهار التاريخ',
		'show_views'    => 'المقالة: إظهار عدد المشاهدات تحت العنوان',
		'show_author'   => 'المقالة: إظهار اسم الكاتب تحت العنوان',
		'show_pages'    => 'إظهار عدد الصفحات',
		'pages_badge'   => 'عرض عدد الصفحات كشارة على الغلاف (رقم + أيقونة صفحة)',
		'show_age'      => 'إظهار الفئة العمرية (تحت التاريخ)',
		'age_icon'      => 'عرض الفئة العمرية بأيقونة بدل العنوان النصي',
		'show_download' => 'إظهار زر التحميل',
		'show_read'     => 'إظهار زر «اقرأ هنا» (على الحاسوب)',
		'show_note'     => 'إظهار جملة المتابعة على تليجرام',
		'show_reader'   => 'إظهار قارئ PDF المدمج (على الحاسوب)',
		'show_content'  => 'إظهار نص المقالة',
		'show_related'  => 'إظهار قسم الإصدارات الأخرى',
	];
	foreach ($bools as $k => $label) {
		$wp->add_setting('wqar_single_' . $k, ['default' => $defs[$k], 'sanitize_callback' => 'wqar_sanitize_bool']);
		$wp->add_control('wqar_single_' . $k, ['section' => 'wqar_single_show', 'type' => 'checkbox', 'label' => $label]);
	}

	$texts = [
		'age_label'      => 'عنوان الفئة العمرية',
		'download_text'  => 'نص زر التحميل',
		'read_text'      => 'نص زر القراءة',
		'note_text'      => 'جملة المتابعة (اكتب {link} مكان الرابط)',
		'note_link_text' => 'نص رابط المتابعة',
		'related_title'  => 'عنوان قسم المقالات الأخرى (صفحة المقالة)',
		'related_title_book' => 'عنوان قسم المطبوعات الأخرى (صفحة الكتاب)',
	];
	foreach ($texts as $k => $label) {
		$wp->add_setting('wqar_single_' . $k, ['default' => $defs[$k], 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control('wqar_single_' . $k, ['section' => 'wqar_single_show', 'type' => 'text', 'label' => $label]);
	}

	$wp->add_setting('wqar_single_related_count', ['default' => $defs['related_count'], 'sanitize_callback' => wqar_single_range(1, 12)]);
	$wp->add_control('wqar_single_related_count', ['section' => 'wqar_single_show', 'type' => 'number', 'label' => 'عدد الإصدارات الأخرى', 'input_attrs' => ['min' => 1, 'max' => 12]]);

	/* 2) التخطيط والمسافات */
	$wp->add_section('wqar_single_layout', ['title' => 'التخطيط والمسافات', 'panel' => 'wqar_single_panel']);

	$wp->add_setting('wqar_single_cover_pos', ['default' => 'end', 'sanitize_callback' => function ($v) { return $v === 'end' ? 'end' : 'start'; }]);
	$wp->add_control('wqar_single_cover_pos', ['section' => 'wqar_single_layout', 'type' => 'select', 'label' => 'مكان الغلاف', 'choices' => ['start' => 'على اليمين', 'end' => 'على اليسار (الافتراضي)']]);

	$wp->add_setting('wqar_single_article_thumb', ['default' => $defs['article_thumb'], 'sanitize_callback' => function ($v) { return min(400, max(0, (int) $v)); }]);
	$wp->add_control('wqar_single_article_thumb', ['section' => 'wqar_single_layout', 'type' => 'number', 'label' => 'صفحة المقالة: عرض الصورة المصغّرة بالبكسل داخل الإطار (0 = صورة بعرض الإطار كله)', 'input_attrs' => ['min' => 0, 'max' => 400, 'step' => 10]]);
	$wp->add_setting('wqar_single_cover_width', ['default' => $defs['cover_width'], 'sanitize_callback' => wqar_single_range(20, 80)]);
	$wp->add_control('wqar_single_cover_width', ['section' => 'wqar_single_layout', 'type' => 'number', 'label' => 'حجم الغلاف: عرضه من القسم العلوي % (على الحاسوب)', 'input_attrs' => ['min' => 20, 'max' => 80, 'step' => 5]]);

	$wp->add_setting('wqar_single_text_align', ['default' => 'right', 'sanitize_callback' => function ($v) { return in_array($v, ['right', 'center', 'left'], true) ? $v : 'right'; }]);
	$wp->add_control('wqar_single_text_align', ['section' => 'wqar_single_layout', 'type' => 'select', 'label' => 'محاذاة العنوان والمعلومات والأزرار (نص المقالة يحدده محرر النصوص)', 'choices' => ['right' => 'يمين', 'center' => 'توسيط', 'left' => 'يسار']]);

	$nums = [
		'cover_radius'  => ['استدارة حواف الغلاف (بكسل)', 0, 60],
		'top_padding'   => ['المسافة فوق وتحت القسم العلوي (بكسل)', 0, 160],
		'top_gap'       => ['المسافة بين الغلاف والمعلومات (بكسل)', 0, 120],
		'reader_height' => ['ارتفاع قارئ PDF (نسبة من الشاشة %)', 30, 100],
		'content_width' => ['عرض نص المقالة (عدد الحروف التقريبي، 0 = بعرض القسم العلوي كاملًا)', 0, 120],
	];
	foreach ($nums as $k => $n) {
		$wp->add_setting('wqar_single_' . $k, ['default' => $defs[$k], 'sanitize_callback' => wqar_single_range($n[1], $n[2])]);
		$wp->add_control('wqar_single_' . $k, ['section' => 'wqar_single_layout', 'type' => 'number', 'label' => $n[0], 'input_attrs' => ['min' => $n[1], 'max' => $n[2]]]);
	}

	/* الإصدارات الأخرى: الحجم */
	$wp->add_section('wqar_single_rel', ['title' => 'الإصدارات الأخرى: الحجم', 'panel' => 'wqar_single_panel', 'description' => 'التحكم في قسم «إصدارات أخرى» في صفحة المقالة وقسم «مطبوعات أخرى» في صفحة الكتاب: بطاقات الغلاف على اليمين وبياناته على يساره. القيمة 0 تعني الحجم الافتراضي. عدد العناصر وعنوان القسم في «العناصر والنصوص».']);
	$wp->add_setting('wqar_single_rel_style', ['default' => 'subtle', 'sanitize_callback' => function ($v) { return $v === 'classic' ? 'classic' : 'subtle'; }]);
	$wp->add_control('wqar_single_rel_style', ['section' => 'wqar_single_rel', 'type' => 'select', 'label' => 'شكل القسم', 'choices' => ['subtle' => 'هادئ ومدمج (يبدو كاقتراحات جانبية)', 'classic' => 'كلاسيكي (شريط كامل بخلفية وبطاقات كبيرة)']]);
	$wp->add_setting('wqar_single_rel_cols', ['default' => 0, 'sanitize_callback' => wqar_single_range(0, 6)]);
	$wp->add_control('wqar_single_rel_cols', ['section' => 'wqar_single_rel', 'type' => 'select', 'label' => 'عدد العناصر في الصف على الحاسوب (كلما زاد صغر حجم العنصر)', 'choices' => [0 => 'تلقائي', 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6']]);
	$wp->add_setting('wqar_single_rel_ratio', ['default' => 'default', 'sanitize_callback' => function ($v) { return in_array($v, ['default', '16/9', '4/3', '1/1', '3/4', '2/3'], true) ? $v : 'default'; }]);
	$wp->add_control('wqar_single_rel_ratio', ['section' => 'wqar_single_rel', 'type' => 'select', 'label' => 'شكل الغلاف في هذا القسم (الكتاب والمقالة: الأصل طولي 3:4)', 'choices' => ['default' => 'كما في إعدادات البطاقات', '16/9' => 'عريض 16:9', '4/3' => 'عريض 4:3', '1/1' => 'مربع', '3/4' => 'طولي 3:4', '2/3' => 'طولي 2:3 (غلاف كتاب)']]);
	$wp->add_setting('wqar_single_rel_item_shadow', ['default' => 'soft', 'sanitize_callback' => function ($v) { return in_array($v, ['none', 'soft', 'strong'], true) ? $v : 'soft'; }]);
	$wp->add_control('wqar_single_rel_item_shadow', ['section' => 'wqar_single_rel', 'type' => 'select', 'label' => 'الكتاب والمقالة: ظل بطاقة كل مطبوع', 'choices' => ['none' => 'بدون', 'soft' => 'خفيف', 'strong' => 'واضح']]);
	$relnums = [
		'rel_min'        => ['أصغر عرض للعنصر بالبكسل (يعمل عند اختيار «تلقائي»، 0 = الافتراضي)', 0, 500, 10],
		'rel_gap'        => ['المسافة بين العناصر بالبكسل (0 = الافتراضي)', 0, 80, 1],
		'rel_item_radius' => ['الكتاب والمقالة: استدارة حواف البطاقة بالبكسل (0 = الافتراضي)', 0, 40, 1],
		'rel_item_w'     => ['الكتاب والمقالة: عرض الغلاف بالبكسل (0 = الافتراضي 84)', 0, 200, 2],
		'rel_item_title' => ['الكتاب والمقالة: حجم عنوان كل مطبوع بالبكسل (0 = الافتراضي)', 0, 32, 1],
		'rel_pad'        => ['المسافة فوق القسم وتحته بالبكسل (0 = الافتراضي)', 0, 200, 1],
		'rel_title_size' => ['حجم عنوان القسم بالبكسل (0 = الافتراضي)', 0, 64, 1],
	];
	foreach ($relnums as $k => $n) {
		$wp->add_setting('wqar_single_' . $k, ['default' => 0, 'sanitize_callback' => wqar_single_range($n[1], $n[2])]);
		$wp->add_control('wqar_single_' . $k, ['section' => 'wqar_single_rel', 'type' => 'number', 'label' => $n[0], 'input_attrs' => ['min' => $n[1], 'max' => $n[2], 'step' => $n[3]]]);
	}

	/* 3) الألوان */
	$wp->add_section('wqar_single_colors', ['title' => 'الألوان', 'panel' => 'wqar_single_panel', 'description' => 'اتركها فارغة لاتباع ألوان الموقع العامة.']);
	$colors = [
		'c_title'   => 'لون عنوان المقالة',
		'c_lead'    => 'لون الملخص',
		'c_meta'    => 'لون التاريخ وعدد الصفحات',
		'c_art_meta' => 'المقالة: لون التاريخ والمشاهدات والكاتب والمصدر',
		'c_art_icon' => 'المقالة: لون أيقونات التاريخ والمشاهدات والكاتب والمصدر',
		'c_note'    => 'لون جملة المتابعة',
		'c_text'    => 'لون نص المقالة',
		'c_page_bg' => 'خلفية الصفحة كلها',
		'c_top_bg'  => 'خلفية القسم العلوي (الغلاف والمعلومات)',
		'c_reader'  => 'لون إطار قارئ PDF',
		'c_rel_bg'  => 'خلفية قسم الإصدارات الأخرى',
		'c_rel_item_bg'     => 'الكتاب والمقالة: خلفية بطاقة كل مطبوع (فارغ = أبيض)',
		'c_rel_item_border' => 'الكتاب والمقالة: لون إطار البطاقة',
	];
	foreach ($colors as $k => $label) {
		$wp->add_setting('wqar_single_' . $k, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_single_' . $k, ['section' => 'wqar_single_colors', 'label' => $label]));
	}
});

add_action('wp_enqueue_scripts', function () {
	if (!is_singular(array_merge(['post'], wqar_book_types()))) return;

	$css  = '';
	$col  = function ($k) { return wqar_sanitize_color_opt(get_theme_mod('wqar_single_' . $k, '')); };

	if ($v = $col('c_page_bg')) $css .= '.release{background:' . $v . ';}';
	$top = '';
	if ($v = $col('c_top_bg')) $top .= 'background:' . $v . ';';
	$top .= 'padding-block:' . wqar_single_num('top_padding') . 'px;gap:' . wqar_single_num('top_gap') . 'px;';
	$css .= '.release__top{' . $top . '}';
	$css .= '.release__cover img{border-radius:' . wqar_single_num('cover_radius') . 'px;}';
	if ($v = $col('c_title')) $css .= '.release h1{color:' . $v . ';}';
	if ($v = $col('c_lead'))  $css .= '.release .lead{color:' . $v . ';}';
	if ($v = $col('c_meta'))  $css .= '.release .meta{color:' . $v . ';}';
	if ($v = $col('c_art_meta')) $css .= '.art__meta,.art__source{color:' . $v . ';}';
	if ($v = $col('c_art_icon')) $css .= '.art__meta-item svg,.art__source svg{color:' . $v . ';}';
	if ($v = $col('c_note'))  $css .= '.release .note{color:' . $v . ';}';
	if ($v = $col('c_text'))  $css .= '.release .prose{color:' . $v . ';}';
	$css .= '.reader iframe{height:' . wqar_single_num('reader_height') . 'vh;' . (($v = $col('c_reader')) ? 'border-color:' . $v . ';' : '') . '}';
	$cwid = wqar_single_num('content_width');
	$css .= '.release .prose{max-width:' . ($cwid > 0 ? $cwid . 'ch' : 'none') . ';}';
	if ($v = $col('c_rel_bg')) $css .= '.section--related{background:' . $v . ';}';
	$end = wqar_single_text('cover_pos') === 'end';
	if ($end) $css .= '@media (min-width:768px){.release__cover{order:2;}}';

	$cw = min(80, max(20, wqar_single_num('cover_width')));
	$cols = $end ? '1fr ' . $cw . '%' : $cw . '% 1fr';
	$css .= '@media (min-width:768px){.release__top:not(.release__top--solo){grid-template-columns:' . $cols . ';}}';

	$at = wqar_single_num('article_thumb');
	if ($at > 0) $css .= '.art__thumb{width:' . $at . 'px;max-width:42%;}';

	$al = wqar_single_text('text_align');
	if (!in_array($al, ['right', 'center', 'left'], true)) $al = 'right';
	$rtl = is_rtl();
	if ($al === 'center') {
		$jc = 'center';
	} elseif ($al === 'right') {
		$jc = $rtl ? 'flex-start' : 'flex-end';
	} else {
		$jc = $rtl ? 'flex-end' : 'flex-start';
	}
	$css .= '.release__info{text-align:' . $al . ';}.release__info .actions{justify-content:' . $jc . ';}';

	/* الإصدارات الأخرى: الحجم */
	$rc  = wqar_single_num('rel_cols');
	$rm  = wqar_single_num('rel_min');
	$rg  = wqar_single_num('rel_gap');
	$grid = '';
	if ($rc > 0) {
		$grid .= 'grid-template-columns:repeat(' . $rc . ',minmax(0,1fr));';
	} elseif ($rm > 0) {
		$grid .= 'grid-template-columns:repeat(auto-fill,minmax(' . $rm . 'px,1fr));';
	}
	if ($rg > 0) $grid .= 'gap:' . $rg . 'px;';
	if ($grid) $css .= '.section--related .grid,.section--related .rel-list{' . $grid . '}';
	if ($rc > 2) $css .= '@media (max-width:900px){.section--related .grid,.section--related .rel-list{grid-template-columns:repeat(2,minmax(0,1fr));}}';
	if ($rc > 0) $css .= '@media (max-width:600px){.section--related .grid,.section--related .rel-list{grid-template-columns:minmax(0,1fr);}}';
	$rr = wqar_single_text('rel_ratio');
	if (in_array($rr, ['16/9', '4/3', '1/1', '3/4', '2/3'], true)) $css .= '.section--related .card__cover,.section--related .rel-item__cover{aspect-ratio:' . $rr . ';}';
	if ($v = $col('c_rel_item_bg'))     $css .= '.rel-item{background:' . $v . ';}';
	if ($v = $col('c_rel_item_border')) $css .= '.rel-item{border-color:' . $v . ';}';
	$rsh = get_theme_mod('wqar_single_rel_item_shadow', 'soft');
	if ($rsh === 'soft')   $css .= '.rel-item{box-shadow:0 4px 14px rgba(0,0,0,.08);}';
	if ($rsh === 'strong') $css .= '.rel-item{box-shadow:0 10px 28px rgba(0,0,0,.18);}';
	if (wqar_single_num('rel_item_radius') > 0) $css .= '.rel-item{border-radius:' . wqar_single_num('rel_item_radius') . 'px;}';
	if (wqar_single_num('rel_item_w') > 0) $css .= '.rel-item__cover{flex-basis:' . wqar_single_num('rel_item_w') . 'px;}';
	if (wqar_single_num('rel_item_title') > 0) $css .= '.rel-item__title{font-size:' . wqar_single_num('rel_item_title') . 'px;}';
	if (wqar_single_num('rel_pad') > 0) $css .= '.section--related{padding-block:' . wqar_single_num('rel_pad') . 'px;}';
	if (wqar_single_num('rel_title_size') > 0) $css .= '.section--related .section__title{font-size:' . wqar_single_num('rel_title_size') . 'px;}';

	wp_add_inline_style('wqar-style', $css);
}, 40);

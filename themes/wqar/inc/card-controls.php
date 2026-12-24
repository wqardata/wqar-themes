<?php
if (!defined('ABSPATH')) exit;

/* ===== التحكم الكامل في بطاقات عرض الإصدارات =====
   المظهر ← تخصيص ← «وقار: صفحات الموقع» ← «بطاقة الإصدار». (أماكن الخيارات في اللوحة: inc/customizer-layout.php) تنطبق على كل الأماكن (الرئيسية، الأرشيف، إصدارات أخرى).
   خط عنوان البطاقة ونصها وحجمهما في القسم نفسه (من «خطوط الأجزاء» في functions.php). */

/* شارة عدد الصفحات على الغلاف: الرقم + أيقونة صفحة */
/* عدد الصفحات للبطاقة: العدد العام إن وُجد، وإلا أعداد صفحات الإصدارات يفصل بينها فاصل «|» */
function wqar_card_pages($id) {
	$general = trim((string) get_post_meta($id, '_wqar_pages', true));
	if ($general !== '' && $general !== '0') return wqar_digits($general);
	$nums = [];
	foreach (wqar_files_stored($id) as $f) {
		if (!empty($f['pages']) && (int) $f['pages'] > 0) $nums[] = wqar_num((int) $f['pages']);
	}
	return implode(' | ', $nums);
}

function wqar_pages_badge_html($pages, $unit = 'صفحة') {
	$pages = trim((string) $pages);
	if ($pages === '') return '';
	return '<span class="pages-badge" title="' . esc_attr($pages . ' ' . $unit) . '"><span class="pages-badge__n">' . esc_html($pages) . '</span>'
		. '<svg class="pages-badge__ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/></svg></span>';
}

/* الفئة العمرية: أيقونة شخص + القيمة بدل عنوان نصي (أو النص القديم إذا أُلغي خيار الأيقونة) */
function wqar_age_html($age, $label, $use_icon) {
	if (!$use_icon) return esc_html(wqar_digits(trim($label . ' ' . $age)));
	$tip = trim(rtrim(trim($label), ':：'));
	return '<span class="age-ico" role="img" aria-label="' . esc_attr($tip !== '' ? $tip : 'الفئة العمرية') . '" title="' . esc_attr($tip) . '">'
		. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg></span>'
		. '<span class="age-val">' . esc_html(wqar_digits($age)) . '</span>';
}

function wqar_card_defaults() {
	return [
		'show_cover'    => true,
		'show_title'    => true,
		'show_excerpt'  => true,
		'show_date'     => false,
		'show_pages'    => true,
		'pages_badge'   => true,
		'show_age'      => true,
		'age_icon'      => true,
		'show_cat'      => false,
		'show_download' => true,
		'show_details'  => true,
		'new_text'      => 'جديد',
		'download_text' => 'حمّل مجانًا',
		'details_text'  => 'التفاصيل',
		'pages_label'   => 'صفحة',
		'age_label'     => 'الفئة العمرية:',
		'excerpt_lines' => 0,
		'title_lines'   => 0,
		'layout'        => 'vertical',
		'cover_w'       => 40,
		'cover_ratio'   => 'auto',
		'cover_fit'     => 'cover',
		'article_ratio' => '1/1',
		'radius'        => 12,
		'border_w'      => 1,
		'pad'           => 0,
		'shadow'        => 'none',
		'effect'        => 'none',
		'cover_fx'      => true,
		'align'         => 'start',
		'dl_style'      => 'gold',
	];
}

/* مفاتيح قديمة من لوحة الأرشيف (v1.0.18) تُقرأ كقيم افتراضية كي لا تضيع إعدادات محفوظة */
function wqar_card_legacy() {
	return [
		'show_cover' => 'show_cover', 'show_excerpt' => 'show_excerpt', 'show_date' => 'show_date',
		'show_pages' => 'show_pages', 'show_download' => 'show_download', 'show_details' => 'show_details',
		'download_text' => 'download_text', 'details_text' => 'details_text',
		'cover_ratio' => 'cover_ratio', 'cover_fit' => 'cover_fit', 'radius' => 'card_radius',
		'c_bg' => 'c_card_bg', 'c_border' => 'c_card_line', 'c_title' => 'c_card_title', 'c_text' => 'c_card_text',
	];
}

function wqar_card_default($key) {
	$d   = wqar_card_defaults();
	$def = isset($d[$key]) ? $d[$key] : '';
	$leg = wqar_card_legacy();
	if (isset($leg[$key])) {
		return get_theme_mod('wqar_arc_' . $leg[$key], $def);
	}
	if ($key === 'effect') {
		return get_theme_mod('wqar_arc_hover_lift', false) ? 'lift' : 'none';
	}
	return $def;
}

function wqar_card_get($key) {
	return get_theme_mod('wqar_card_' . $key, wqar_card_default($key));
}

function wqar_card_on($key)   { return (bool) wqar_card_get($key); }
function wqar_card_text($key) { $v = wqar_card_get($key); return is_string($v) ? $v : (string) $v; }
function wqar_card_num($key)  { return (int) wqar_card_get($key); }

function wqar_card_range($min, $max) {
	return function ($v) use ($min, $max) {
		return min($max, max($min, (int) $v));
	};
}

/* ===== شارة «جديد» على المحتوى الحديث =====
   لكل قسم مفتاح ومدة: wqar_new_{القسم}_show وwqar_new_{القسم}_days. النص واللونان مشتركة (wqar_card_new_text وwqar_card_c_badge_*). */
function wqar_new_sections() {
	return ['books' => 'المطبوعات', 'visual' => 'المرئيات', 'audio' => 'الصوتيات', 'articles' => 'المقالات', 'games' => 'الألعاب', 'apps' => 'التطبيقات'];
}
/* المدة الافتراضية: المدة العامة المحفوظة قديمًا إن وُجدت، وإلا 14 يومًا */
function wqar_new_days_default() {
	return min(365, max(1, (int) get_theme_mod('wqar_card_new_days', 14)));
}
/* $timestamp وقت الإضافة بتوقيت UTC. صفر أو وقت لم يأتِ بعد = بلا شارة */
function wqar_new_badge($section, $timestamp, $class = 'card__badge') {
	$age = time() - (int) $timestamp;
	if ((int) $timestamp <= 0 || $age < 0 || !array_key_exists($section, wqar_new_sections())) return '';
	if (!get_theme_mod('wqar_new_' . $section . '_show', true)) return '';
	$days = min(365, max(1, (int) get_theme_mod('wqar_new_' . $section . '_days', wqar_new_days_default())));
	$text = trim(wqar_card_text('new_text'));
	if ($age >= $days * DAY_IN_SECONDS || $text === '') return '';
	return '<span class="' . esc_attr($class) . '">' . esc_html($text) . '</span>';
}
/* شارة المنشور الحالي في الحلقة: قسمه من نوعه، ووقته UTC */
function wqar_new_post_badge($class = 'card__badge') {
	$map  = array_fill_keys(wqar_book_types(), 'books') + ['wqar_visual' => 'visual', 'wqar_audio' => 'audio', 'post' => 'articles'];
	$type = get_post_type();
	return isset($map[$type]) ? wqar_new_badge($map[$type], (int) get_post_time('U', true), $class) : '';
}

add_action('customize_register', function ($wp) {
	$wp->add_panel('wqar_card_panel', [
		'title'       => 'وقار: بطاقات الإصدارات',
		'priority'    => 29,
		'description' => 'تحكم في شكل بطاقة الإصدار وما يظهر فيها. تنطبق على الصفحة الرئيسية والأرشيف وقسم «إصدارات أخرى». عدد الأعمدة والمسافات من لوحتي الرئيسية والأرشيف.',
	]);

	/* 1) العناصر والنصوص */
	$wp->add_section('wqar_card_show', ['title' => 'العناصر والنصوص', 'panel' => 'wqar_card_panel']);
	$bools = [
		'show_cover'    => 'إظهار صورة الغلاف',
		'show_title'    => 'إظهار عنوان الإصدار',
		'show_excerpt'  => 'إظهار الملخص',
		'show_date'     => 'إظهار التاريخ',
		'show_pages'    => 'إظهار عدد الصفحات',
		'pages_badge'   => 'عرض عدد الصفحات كشارة على الغلاف (رقم + أيقونة صفحة)',
		'show_age'      => 'إظهار الفئة العمرية',
		'age_icon'      => 'عرض الفئة العمرية بأيقونة بدل العنوان النصي',
		'show_cat'      => 'إظهار اسم التصنيف',
		'show_download' => 'إظهار زر التحميل',
		'show_details'  => 'إظهار رابط التفاصيل',
	];
	foreach ($bools as $k => $label) {
		$wp->add_setting('wqar_card_' . $k, ['default' => wqar_card_default($k), 'sanitize_callback' => 'wqar_sanitize_bool']);
		$wp->add_control('wqar_card_' . $k, ['section' => 'wqar_card_show', 'type' => 'checkbox', 'label' => $label]);
	}
	$texts = [
		'new_text'      => 'نص الشارة (فارغ = بلا شارة)',
		'download_text' => 'نص زر التحميل',
		'details_text'  => 'نص رابط التفاصيل',
		'pages_label'   => 'كلمة بعد عدد الصفحات',
		'age_label'     => 'عنوان الفئة العمرية',
	];
	foreach ($texts as $k => $label) {
		$wp->add_setting('wqar_card_' . $k, ['default' => wqar_card_default($k), 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control('wqar_card_' . $k, ['section' => 'wqar_card_show', 'type' => 'text', 'label' => $label]);
	}
	/* شارة «جديد»: لكل قسم مفتاحه ومدته */
	foreach (wqar_new_sections() as $k => $label) {
		$wp->add_setting('wqar_new_' . $k . '_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
		$wp->add_control('wqar_new_' . $k . '_show', ['section' => 'wqar_card_show', 'type' => 'checkbox', 'label' => 'إظهار الشارة على ' . $label]);
		$wp->add_setting('wqar_new_' . $k . '_days', ['default' => wqar_new_days_default(), 'sanitize_callback' => wqar_card_range(1, 365)]);
		$wp->add_control('wqar_new_' . $k . '_days', ['section' => 'wqar_card_show', 'type' => 'number', 'label' => 'مدتها على ' . $label . ' (بالأيام)', 'input_attrs' => ['min' => 1, 'max' => 365]]);
	}
	$wp->add_setting('wqar_card_excerpt_lines', ['default' => 0, 'sanitize_callback' => wqar_card_range(0, 10)]);
	$wp->add_control('wqar_card_excerpt_lines', ['section' => 'wqar_card_show', 'type' => 'number', 'label' => 'أقصى عدد أسطر للملخص (0 = كامل)', 'input_attrs' => ['min' => 0, 'max' => 10]]);
	$wp->add_setting('wqar_card_title_lines', ['default' => 0, 'sanitize_callback' => wqar_card_range(0, 6)]);
	$wp->add_control('wqar_card_title_lines', ['section' => 'wqar_card_show', 'type' => 'number', 'label' => 'أقصى عدد أسطر للعنوان (0 = كامل)', 'input_attrs' => ['min' => 0, 'max' => 6]]);

	/* 2) الشكل */
	$wp->add_section('wqar_card_look', ['title' => 'الشكل والتخطيط', 'panel' => 'wqar_card_panel']);
	$selects = [
		'layout'      => ['شكل البطاقة', ['vertical' => 'عمودي (الغلاف فوق النص)', 'horizontal' => 'أفقي (الغلاف بجانب النص)'], ['vertical', 'horizontal']],
		'cover_ratio' => ['شكل الغلاف', ['auto' => 'حسب الصورة (كاملة بدون قص)', '16/9' => 'عريض 16:9', '4/3' => 'عريض 4:3', '1/1' => 'مربع', '3/4' => 'طولي 3:4', '2/3' => 'طولي 2:3 (غلاف كتاب)'], ['auto', '16/9', '4/3', '1/1', '3/4', '2/3']],
		'article_ratio' => ['شكل غلاف المقالات', ['same' => 'نفس شكل الغلاف العام', '1/1' => 'مربع', '16/9' => 'عريض 16:9', '4/3' => 'عريض 4:3', '3/4' => 'طولي 3:4', '2/3' => 'طولي 2:3'], ['same', '1/1', '16/9', '4/3', '3/4', '2/3']],
		'cover_fit'   => ['ملء الغلاف', ['cover' => 'ملء الإطار (قد يُقص جزء)', 'contain' => 'عرض الصورة كاملة'], ['cover', 'contain']],
		'shadow'      => ['ظل البطاقة', ['none' => 'بدون', 'soft' => 'خفيف', 'strong' => 'واضح'], ['none', 'soft', 'strong']],
		'effect'      => ['تأثير المرور بالمؤشر', ['none' => 'بدون', 'lift' => 'رفع البطاقة', 'zoom' => 'تكبير الغلاف', 'shadow' => 'إبراز الظل'], ['none', 'lift', 'zoom', 'shadow']],
		'align'       => ['محاذاة نص البطاقة وأزرارها', ['start' => 'يمين', 'center' => 'توسيط'], ['start', 'center']],
		'dl_style'    => ['لون زر التحميل', ['gold' => 'ذهبي (لون التمييز)', 'sea' => 'اللون الثانوي'], ['gold', 'sea']],
	];
	foreach ($selects as $k => $s) {
		$allowed = $s[2];
		$first   = $allowed[0];
		$wp->add_setting('wqar_card_' . $k, ['default' => wqar_card_default($k), 'sanitize_callback' => function ($v) use ($allowed, $first) { return in_array($v, $allowed, true) ? $v : $first; }]);
		$wp->add_control('wqar_card_' . $k, ['section' => 'wqar_card_look', 'type' => 'select', 'label' => $s[0], 'choices' => $s[1]]);
	}
	$wp->add_setting('wqar_card_cover_fx', ['default' => wqar_card_default('cover_fx'), 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_card_cover_fx', ['section' => 'wqar_card_look', 'type' => 'checkbox', 'label' => 'لمعة وتكبير ناعم على غلاف الكتاب عند المرور بالمؤشر']);
	$nums = [
		'cover_w' => ['عرض الغلاف في الشكل الأفقي %', 20, 60],
		'radius'  => ['استدارة حواف البطاقة (بكسل)', 0, 40],
		'border_w' => ['سماكة إطار البطاقة (بكسل)', 0, 8],
		'pad'     => ['الحشو داخل البطاقة بالبكسل (0 = الافتراضي)', 0, 60],
	];
	foreach ($nums as $k => $n) {
		$wp->add_setting('wqar_card_' . $k, ['default' => wqar_card_default($k), 'sanitize_callback' => wqar_card_range($n[1], $n[2])]);
		$wp->add_control('wqar_card_' . $k, ['section' => 'wqar_card_look', 'type' => 'number', 'label' => $n[0], 'input_attrs' => ['min' => $n[1], 'max' => $n[2]]]);
	}

	/* 3) الألوان */
	$wp->add_section('wqar_card_colors', ['title' => 'الألوان', 'panel' => 'wqar_card_panel', 'description' => 'اتركها فارغة لاتباع ألوان الموقع العامة.']);
	$colors = [
		'c_bg'          => 'خلفية البطاقة',
		'c_border'      => 'لون إطار البطاقة',
		'c_cover_bg'    => 'خلفية الغلاف (عند عدم وجود صورة)',
		'c_title'       => 'لون العنوان',
		'c_title_hover' => 'لون العنوان عند المرور',
		'c_text'        => 'لون الملخص',
		'c_meta'        => 'لون التاريخ وعدد الصفحات',
		'c_link'        => 'لون رابط التفاصيل',
		'c_badge_bg'    => 'خلفية الشارة',
		'c_badge_c'     => 'لون نص الشارة',
	];
	foreach ($colors as $k => $label) {
		$wp->add_setting('wqar_card_' . $k, ['default' => wqar_card_default($k), 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_card_' . $k, ['section' => 'wqar_card_colors', 'label' => $label]));
	}
});

add_action('wp_enqueue_scripts', function () {
	$col = function ($k) { return wqar_sanitize_color_opt(wqar_card_get($k)); };
	$css = '';

	$card = 'border-radius:' . wqar_card_num('radius') . 'px;border-width:' . wqar_card_num('border_w') . 'px;';
	if ($v = $col('c_bg'))     $card .= 'background:' . $v . ';';
	if ($v = $col('c_border')) $card .= 'border-color:' . $v . ';';
	$sh = wqar_card_text('shadow');
	if ($sh === 'soft')   $card .= 'box-shadow:0 4px 14px rgba(0,0,0,.08);';
	if ($sh === 'strong') $card .= 'box-shadow:0 10px 28px rgba(0,0,0,.18);';
	$css .= '.card{' . $card . '}';

	if (wqar_card_num('pad') > 0) $css .= '.card__body{padding:' . wqar_card_num('pad') . 'px;}';
	if (wqar_card_text('align') === 'center') $css .= '.card__body{text-align:center;}.card .actions{justify-content:center;}.card .card__badge--inline{align-self:center;}';

	$ratio = wqar_card_text('cover_ratio');
	if (!in_array($ratio, ['auto', '16/9', '4/3', '1/1', '3/4', '2/3'], true)) $ratio = 'auto';
	$fit = wqar_card_text('cover_fit') === 'contain' ? 'contain' : 'cover';
	$cov = '';
	if ($v = $col('c_cover_bg')) $cov .= 'background:' . $v . ';';
	if ($ratio === 'auto') {
		/* الإطار يتبع نسبة الصورة نفسها: تظهر كاملة تملأ الإطار بلا قص ولا فراغات */
		$css .= '.card__cover{' . $cov . '}.card__cover img{width:100%;height:auto;object-fit:fill;}';
	} else {
		$css .= '.card__cover{aspect-ratio:' . $ratio . ';' . $cov . '}.card__cover img{height:100%;object-fit:' . $fit . ';}';
	}

	$ar = wqar_card_text('article_ratio');
	if (in_array($ar, ['1/1', '16/9', '4/3', '3/4', '2/3'], true)) {
		$css .= '.card--type-post .card__cover{aspect-ratio:' . $ar . ';}.card--type-post .card__cover img{width:100%;height:100%;object-fit:cover;}';
	}

	if (wqar_card_text('layout') === 'horizontal') {
		$w = min(60, max(20, wqar_card_num('cover_w')));
		$css .= '.card--horizontal{flex-direction:row;}.card--horizontal .card__cover{flex:0 0 ' . $w . '%;align-self:flex-start;}';
		$css .= '@media (max-width:600px){.card--horizontal{flex-direction:column;}.card--horizontal .card__cover{flex:none;align-self:auto;}}';
	}

	/* غلاف الكتاب عند المرور: تكبير ناعم داخل إطاره، ولمعة تعبره مرة. للمؤشر فقط، لا للمس */
	if (wqar_card_on('cover_fx')) {
		$bk = '.card:not(.card--type-post) .card__cover';
		$on = '.card:not(.card--type-post):is(:hover,:focus-within) .card__cover';
		$css .= '@media (hover:hover) and (prefers-reduced-motion:no-preference){' . $bk . ' img{transition:transform .7s cubic-bezier(.2,.7,.2,1);}' . $on . ' img{transform:scale(1.06);}'
			. $bk . '::after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(105deg,transparent 38%,rgba(255,255,255,.5) 50%,transparent 62%);transform:translateX(-101%);}'
			. $on . '::after{transform:translateX(101%);transition:transform .9s ease;}}';
	}

	$fx = wqar_card_text('effect');
	if ($fx === 'lift')   $css .= '.card--fx-lift{transition:transform .2s ease,box-shadow .2s ease;}.card--fx-lift:hover{transform:translateY(-4px);box-shadow:0 10px 24px rgba(0,0,0,.12);}';
	if ($fx === 'shadow') $css .= '.card--fx-shadow{transition:box-shadow .2s ease;}.card--fx-shadow:hover{box-shadow:0 10px 28px rgba(0,0,0,.18);}';
	if ($fx === 'zoom')   $css .= '.card--fx-zoom .card__cover{overflow:hidden;}.card--fx-zoom .card__cover img{transition:transform .35s ease;}.card--fx-zoom:hover .card__cover img{transform:scale(1.06);}';

	$tl = wqar_card_num('title_lines');
	if ($tl > 0) $css .= '.card h3{display:-webkit-box;-webkit-line-clamp:' . $tl . ';-webkit-box-orient:vertical;overflow:hidden;}';
	$el = wqar_card_num('excerpt_lines');
	if ($el > 0) $css .= '.card .card__excerpt{display:-webkit-box;-webkit-line-clamp:' . $el . ';-webkit-box-orient:vertical;overflow:hidden;}';

	if ($v = $col('c_title'))       $css .= '.card h3 a{color:' . $v . ';}';
	if ($v = $col('c_title_hover')) $css .= '.card h3 a:hover,.alist__title a:hover,.rel-item:hover .rel-item__title{color:' . $v . ';}';
	if ($v = $col('c_text'))        $css .= '.card .card__excerpt{color:' . $v . ';}';
	if ($v = $col('c_meta'))        $css .= '.card p.meta{color:' . $v . ';}';
	if ($v = $col('c_link'))        $css .= '.card .link{color:' . $v . ';}';
	$badge = '';
	if ($v = $col('c_badge_bg')) $badge .= 'background:' . $v . ';';
	if ($v = $col('c_badge_c'))  $badge .= 'color:' . $v . ';';
	if ($badge) $css .= '.card__badge{' . $badge . '}';

	wp_add_inline_style('wqar-style', $css);
}, 40);

<?php
if (!defined('ABSPATH')) exit;

/* ===== التحكم الكامل في بطاقات المنصات =====
   المظهر ← تخصيص ← «وقار: الصفحة الرئيسية» ← «المنصات: شكل البطاقات». (أماكن الخيارات في اللوحة: inc/customizer-layout.php)
   القيم الفارغة = شكل القالب الافتراضي، فلا يتغير شيء حتى تعدّل. */

function wqar_pfc_on($key) {
	return (bool) get_theme_mod('wqar_pfc_' . $key, true);
}

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_pf_cards', [
		'title' => 'المنصات: شكل البطاقات', 'panel' => 'wqar_home_panel', 'priority' => 52,
		'description' => 'تحكم كامل في شكل بطاقات المنصات: الأعمدة والمسافات والألوان والزوايا والظل والشريط الملوّن والزر والشعار. اترك الحقل فارغًا لاستخدام القيمة الافتراضية.',
	]);

	/* أرقام اختيارية: فارغ = الافتراضي */
	$opt_num = function ($min, $max) {
		return function ($v) use ($min, $max) { return ($v === '' || $v === null) ? '' : min($max, max($min, (int) $v)); };
	};
	$sel = function (array $allowed, $def) {
		return function ($v) use ($allowed, $def) { return in_array($v, $allowed, true) ? $v : $def; };
	};
	$n = 0;
	$add = function ($id, $default, $san, $label, $args = []) use ($wp, &$n) {
		$n += 5;
		$wp->add_setting('wqar_pfc_' . $id, ['default' => $default, 'sanitize_callback' => $san]);
		$wp->add_control('wqar_pfc_' . $id, array_merge(['section' => 'wqar_pf_cards', 'priority' => $n, 'label' => $label], $args));
	};
	$color = function ($id, $label) use ($wp, &$n) {
		$n += 5;
		$wp->add_setting('wqar_pfc_' . $id, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_pfc_' . $id, ['section' => 'wqar_pf_cards', 'priority' => $n, 'label' => $label]));
	};

	/* ما يظهر داخل البطاقة */
	$add('show_logo', true, 'wqar_sanitize_bool', 'إظهار الشعار', ['type' => 'checkbox']);
	$add('show_desc', true, 'wqar_sanitize_bool', 'إظهار الوصف', ['type' => 'checkbox']);
	$add('show_btn',  true, 'wqar_sanitize_bool', 'إظهار الزر',  ['type' => 'checkbox']);

	/* الشبكة */
	$add('cols', 0, $sel([0, 1, 2, 3, 4], 0), 'عدد الأعمدة', ['type' => 'select', 'choices' => [0 => 'تلقائي', 1 => '1', 2 => '2', 3 => '3', 4 => '4']]);
	$add('gap', '', $opt_num(0, 60), 'المسافة بين البطاقات (بكسل)', ['type' => 'number', 'input_attrs' => ['min' => 0, 'max' => 60]]);

	/* المحتوى والتخطيط (قيم قديمة منقولة) */
	$add('align', 'auto', $sel(['auto', 'start', 'center'], 'auto'), 'محاذاة نص البطاقة', ['type' => 'select', 'choices' => ['auto' => 'تلقائي', 'start' => 'بداية السطر', 'center' => 'توسيط']]);
	$add('title_size', '', $opt_num(14, 48), 'حجم عنوان المنصة (بكسل)', ['type' => 'number', 'input_attrs' => ['min' => 14, 'max' => 48]]);
	$weights = ['' => 'الافتراضي', '400' => 'عادي (400)', '500' => 'متوسط (500)', '600' => 'شبه عريض (600)', '700' => 'عريض (700)', '800' => 'عريض جدًا (800)'];
	$wsan = function ($v) { return in_array((string) $v, ['', '400', '500', '600', '700', '800'], true) ? (string) $v : ''; };
	$add('title_weight', '', $wsan, 'سماكة عنوان المنصة', ['type' => 'select', 'choices' => $weights]);
	$add('text_size', '', $opt_num(10, 36), 'حجم وصف المنصة (بكسل)', ['type' => 'number', 'input_attrs' => ['min' => 10, 'max' => 36]]);
	$add('text_weight', '', $wsan, 'سماكة وصف المنصة', ['type' => 'select', 'choices' => $weights]);

	/* شكل البطاقة */
	$add('radius', '', $opt_num(0, 60), 'استدارة الزوايا (بكسل)', ['type' => 'number', 'input_attrs' => ['min' => 0, 'max' => 60]]);
	$add('padding', '', $opt_num(8, 60), 'المسافة الداخلية (بكسل)', ['type' => 'number', 'input_attrs' => ['min' => 8, 'max' => 60]]);
	$add('shadow', 'none', $sel(['none', 'soft', 'strong'], 'none'), 'الظل', ['type' => 'select', 'choices' => ['none' => 'بدون', 'soft' => 'خفيف', 'strong' => 'قوي']]);
	$add('hover', 'none', $sel(['none', 'lift', 'shadow'], 'none'), 'تأثير المرور بالمؤشر', ['type' => 'select', 'choices' => ['none' => 'بدون', 'lift' => 'ارتفاع + ظل', 'shadow' => 'ظل فقط']]);
	$add('accent', 'start', $sel(['start', 'top', 'bottom', 'frame', 'none'], 'start'), 'الشريط الملوّن', ['type' => 'select', 'choices' => ['start' => 'جانبي (الافتراضي)', 'top' => 'علوي', 'bottom' => 'سفلي', 'frame' => 'إطار كامل', 'none' => 'بدون']]);
	$add('accent_w', '', $opt_num(1, 12), 'سماكة الشريط (بكسل)', ['type' => 'number', 'input_attrs' => ['min' => 1, 'max' => 12]]);

	/* الأزرار والشعار */
	$add('btn_style', 'filled', $sel(['filled', 'outline'], 'filled'), 'شكل الزر', ['type' => 'select', 'choices' => ['filled' => 'ممتلئ', 'outline' => 'بإطار فقط']]);
	$add('btn_size', 'default', $sel(['default', 'sm', 'md', 'lg'], 'default'), 'حجم الزر', ['type' => 'select', 'choices' => ['default' => 'كما هو', 'sm' => 'صغير', 'md' => 'متوسط', 'lg' => 'كبير']]);
	$add('btn_font', '', $opt_num(12, 28), 'حجم خط الزر (بكسل، فارغ = حسب الحجم)', ['type' => 'number', 'input_attrs' => ['min' => 12, 'max' => 28]]);
	$add('btn_radius', '', $opt_num(0, 60), 'استدارة زوايا الزر (بكسل، 0 = مربّع، 60 = كبسولة)', ['type' => 'number', 'input_attrs' => ['min' => 0, 'max' => 60]]);
	$add('btn_border_w', '', $opt_num(1, 6), 'سماكة إطار الزر (بكسل)', ['type' => 'number', 'input_attrs' => ['min' => 1, 'max' => 6]]);
	$add('btn_width', 'auto', $sel(['auto', 'full'], 'auto'), 'عرض الزر', ['type' => 'select', 'choices' => ['auto' => 'بحسب النص', 'full' => 'بعرض البطاقة كاملًا']]);
	$add('btn_align', 'auto', $sel(['auto', 'start', 'center', 'end'], 'auto'), 'موضع الزر داخل البطاقة', ['type' => 'select', 'choices' => ['auto' => 'تلقائي', 'start' => 'بداية السطر', 'center' => 'وسط', 'end' => 'نهاية السطر']]);
	$add('logo_shape', 'none', $sel(['none', 'round', 'circle'], 'none'), 'شكل الشعار', ['type' => 'select', 'choices' => ['none' => 'كما هو', 'round' => 'زوايا مستديرة', 'circle' => 'دائري']]);

	/* الألوان */
	$color('bg',     'لون خلفية البطاقة');
	$color('title',  'لون عنوان المنصة');
	$color('text',   'لون الوصف');
	$color('accent_c', 'لون الشريط الملوّن');
	$color('btn_bg', 'لون الزر');
	$color('btn_c',  'لون نص الزر');
	$color('btn_hover_bg', 'لون الزر عند المرور (خلفية)');
	$color('btn_hover_c',  'لون نص الزر عند المرور');
}, 20);

add_action('wp_enqueue_scripts', function () {
	if (!is_front_page()) return;
	$num = function ($k) { $v = get_theme_mod('wqar_pfc_' . $k, ''); return ($v === '' || $v === null) ? null : (int) $v; };
	$col = function ($k) { return wqar_sanitize_color_opt(get_theme_mod('wqar_pfc_' . $k, '')); };
	$css = '';

	/* الشبكة */
	$cols = (int) get_theme_mod('wqar_pfc_cols', 0);
	$grid = '';
	if ($cols >= 1 && $cols <= 4) $grid .= 'grid-template-columns:repeat(' . $cols . ',minmax(0,1fr));';
	if (($v = $num('gap')) !== null) $grid .= 'gap:' . $v . 'px;';
	if ($grid) $css .= '.platforms{' . $grid . '}';
	if ($cols > 2) $css .= '@media (max-width:900px){.platforms{grid-template-columns:repeat(2,minmax(0,1fr));}}';
	if ($cols > 0) $css .= '@media (max-width:600px){.platforms{grid-template-columns:minmax(0,1fr);}}';

	/* البطاقة */
	$card = '';
	if ($v = $col('bg')) $card .= 'background:' . $v . ';';
	if (($v = $num('radius')) !== null)  $card .= 'border-radius:' . $v . 'px;';
	if (($v = $num('padding')) !== null) $card .= 'padding:' . $v . 'px;';
	$shadow = ['soft' => '0 4px 14px rgba(16,48,47,.10)', 'strong' => '0 10px 30px rgba(16,48,47,.22)'];
	$sh = get_theme_mod('wqar_pfc_shadow', 'none');
	if (isset($shadow[$sh])) $card .= 'box-shadow:' . $shadow[$sh] . ';';
	$as  = get_theme_mod('wqar_pfc_accent', 'start');
	$aw  = $num('accent_w');
	$ac  = $col('accent_c');
	if ($as !== 'start' || $aw !== null || $ac) {
		$w = ($aw !== null ? $aw : 6) . 'px solid ' . ($ac ?: 'var(--gold)');
		if ($as === 'none')        $card .= 'border:0;';
		elseif ($as === 'top')     $card .= 'border:0;border-top:' . $w . ';';
		elseif ($as === 'bottom')  $card .= 'border:0;border-bottom:' . $w . ';';
		elseif ($as === 'frame')   $card .= 'border:' . $w . ';';
		else                       $card .= 'border-inline-start:' . $w . ';';
	}
	if ($card) $css .= '.platforms .platform{' . $card . '}';

	if (get_theme_mod('wqar_pfc_align', 'auto') === 'center') {
		$css .= '.platforms .platform{text-align:center;}.platforms .platform__body{align-items:center;}.platforms .platform .btn{align-self:center;}';
	}
	if ($v = $col('title')) $css .= '.platforms .platform h3{color:' . $v . ';}';
	/* القيم القديمة من «خطوط الأجزاء» تبقى احتياطًا حتى تُحدَّد القيمة الجديدة هنا */
	$legacy = function ($k) { $v = (int) get_theme_mod('wqar_fp_' . $k, 0); return $v > 0 ? $v : null; };
	$tsize = $num('title_size'); if ($tsize === null) $tsize = $legacy('platform_title_size');
	if ($tsize !== null) $css .= '.platforms .platform h3{font-size:' . $tsize . 'px;}';
	$tw = get_theme_mod('wqar_pfc_title_weight', '');
	if ($tw === '' ) { $lw = get_theme_mod('wqar_fp_platform_title_weight', ''); if ($lw !== '') $tw = $lw; }
	if ($tw !== '') $css .= '.platforms .platform h3{font-weight:' . (int) $tw . ';}';
	if ($v = $col('text'))  $css .= '.platforms .platform p{color:' . $v . ';}';
	$xsize = $num('text_size'); if ($xsize === null) $xsize = $legacy('platform_text_size');
	if ($xsize !== null) $css .= '.platforms .platform p{font-size:' . $xsize . 'px;}';
	$xw = get_theme_mod('wqar_pfc_text_weight', '');
	if ($xw === '') { $lw = get_theme_mod('wqar_fp_platform_text_weight', ''); if ($lw !== '') $xw = $lw; }
	if ($xw !== '') $css .= '.platforms .platform p{font-weight:' . (int) $xw . ';}';

	/* الزر */
	$bbg = $col('btn_bg');
	$bc  = $col('btn_c');
	$bw  = $num('btn_border_w');
	if (get_theme_mod('wqar_pfc_btn_style', 'filled') === 'outline') {
		$base = $bbg ?: (get_theme_mod('wqar_pf_style', 'light') === 'dark' ? 'var(--gold)' : 'var(--sea)');
		$css .= '.platforms .platform .btn{background:transparent;border:' . ($bw !== null ? $bw : 2) . 'px solid ' . $base . ';color:' . ($bc ?: $base) . ';}';
	} elseif ($bbg || $bc) {
		$css .= '.platforms .platform .btn{' . ($bbg ? 'background:' . $bbg . ';' : '') . ($bc ? 'color:' . $bc . ';' : '') . '}';
	}
	$btn = '';
	$sizes = ['sm' => ['.35em 1em', '.9rem'], 'md' => ['.55em 1.4em', '1rem'], 'lg' => ['.8em 1.9em', '1.15rem']];
	$bz = get_theme_mod('wqar_pfc_btn_size', 'default');
	if (isset($sizes[$bz])) $btn .= 'padding:' . $sizes[$bz][0] . ';font-size:' . $sizes[$bz][1] . ';';
	if (($v = $num('btn_font')) !== null)   $btn .= 'font-size:' . $v . 'px;';
	if (($v = $num('btn_radius')) !== null) $btn .= 'border-radius:' . $v . 'px;';
	if (get_theme_mod('wqar_pfc_btn_width', 'auto') === 'full') $btn .= 'align-self:stretch;text-align:center;';
	$ba = get_theme_mod('wqar_pfc_btn_align', 'auto');
	if ($ba === 'start' || $ba === 'center' || $ba === 'end') {
		$btn .= 'align-self:' . ($ba === 'center' ? 'center' : 'flex-' . $ba) . ';';
		if (get_theme_mod('wqar_pfc_btn_width', 'auto') === 'full') $btn = str_replace('align-self:stretch;', '', $btn) . 'align-self:stretch;';
	}
	if ($btn) $css .= '.platforms .platform .btn{' . $btn . '}';
	$hbg = $col('btn_hover_bg');
	$hc  = $col('btn_hover_c');
	if ($hbg || $hc) {
		$css .= '.platforms .platform:hover .btn,.platforms .platform:focus-visible .btn{' . ($hbg ? 'background:' . $hbg . ';border-color:' . $hbg . ';' : '') . ($hc ? 'color:' . $hc . ';' : '') . '}';
	}

	/* الشعار */
	$ls = get_theme_mod('wqar_pfc_logo_shape', 'none');
	if ($ls === 'round')  $css .= '.platforms .platform__logo img{border-radius:12px;}';
	if ($ls === 'circle') $css .= '.platforms .platform__logo img{border-radius:50%;aspect-ratio:1/1;object-fit:cover;}';

	/* المرور */
	$hv = get_theme_mod('wqar_pfc_hover', 'none');
	if ($hv === 'lift' || $hv === 'shadow') {
		$css .= '.platforms .platform{transition:transform .2s ease,box-shadow .2s ease;}';
		$css .= '.platforms .platform:hover{' . ($hv === 'lift' ? 'transform:translateY(-4px);' : '') . 'box-shadow:0 12px 28px rgba(16,48,47,.2);}';
		$css .= '@media (prefers-reduced-motion:reduce){.platforms .platform{transition:none;}.platforms .platform:hover{transform:none;}}';
	}

	if ($css) wp_add_inline_style('wqar-style', $css);
}, 45);

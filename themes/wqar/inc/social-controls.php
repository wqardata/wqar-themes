<?php
if (!defined('ABSPATH')) exit;

/* ===== التحكم الكامل في أيقونات وسائل التواصل =====
   المظهر ← تخصيص ← «وقار: وسائل التواصل» (ثلاثة أقسام). (أماكن الخيارات في اللوحة: inc/customizer-layout.php)
   روابط الحسابات الثمانية الأساسية من «وقار: عام ← الروابط»، والحسابات الإضافية من هذه اللوحة. */

function wqar_social_custom_slots() { return 4; }

/* ألوان العلامات التجارية الرسمية (وضع «ألوان المنصات») */
function wqar_social_brand_colors() {
	return [
		'telegram' => '#26a5e4', 'youtube' => '#ff0000', 'x' => '#000000', 'facebook' => '#1877f2',
		'instagram' => '#e4405f', 'tiktok' => '#111111', 'whatsapp' => '#25d366', 'email' => '#ea4335',
	];
}

/* كل الحسابات المعروضة (أساسية + إضافية) مرتبة برقم الترتيب */
function wqar_social_items() {
	$l     = wqar_links();
	$items = [];
	$i     = 0;
	$link_svg = '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>';
	foreach (wqar_socials() as $k => $n) {
		$i++;
		if (empty($l[$k]) || !get_theme_mod("wqar_sn_{$k}_show", true)) continue;
		/* أيقونة من المكتبة تتقدم على الأيقونة الافتراضية وعلى أي صورة مرفوعة سابقًا */
		$lib_svg = wqar_icon_lib_svg(get_theme_mod("wqar_sn_{$k}_lib", ''));
		$items[] = [
			'key' => $k, 'url' => $l[$k], 'svg' => $lib_svg !== '' ? $lib_svg : $n['svg'], 'ext' => $k !== 'email', 'track' => $k,
			'label' => get_theme_mod("wqar_sn_{$k}_label", $n['label']) ?: $n['label'],
			'icon'  => $lib_svg !== '' ? 0 : (int) get_theme_mod("wqar_sn_{$k}_icon", 0),
			'color' => wqar_sanitize_color_opt(get_theme_mod("wqar_sn_{$k}_color", '')),
			'bg'    => wqar_sanitize_color_opt(get_theme_mod("wqar_sn_{$k}_bg", '')),
			'order' => (int) get_theme_mod("wqar_sn_{$k}_order", $i),
		];
	}
	$core = count(wqar_socials());
	for ($c = 1; $c <= wqar_social_custom_slots(); $c++) {
		$url  = get_theme_mod("wqar_sc_c{$c}_url", '');
		$name = get_theme_mod("wqar_sc_c{$c}_name", '');
		if ($url === '' || $name === '') continue;
		$lib_svg = wqar_icon_lib_svg(get_theme_mod("wqar_sc_c{$c}_lib", ''));
		$items[] = [
			'key' => 'c' . $c, 'url' => $url, 'svg' => $lib_svg !== '' ? $lib_svg : $link_svg, 'ext' => !preg_match('/^(mailto|tel):/i', $url), 'track' => $name,
			'label' => $name,
			'icon'  => $lib_svg !== '' ? 0 : (int) get_theme_mod("wqar_sc_c{$c}_icon", 0),
			'color' => wqar_sanitize_color_opt(get_theme_mod("wqar_sc_c{$c}_color", '')),
			'bg'    => wqar_sanitize_color_opt(get_theme_mod("wqar_sc_c{$c}_bg", '')),
			'order' => (int) get_theme_mod("wqar_sc_c{$c}_order", $core + $c),
		];
	}
	foreach ($items as $k => $it) $items[$k]['pos'] = $k;
	usort($items, function ($a, $b) { return ($a['order'] <=> $b['order']) ?: ($a['pos'] <=> $b['pos']); });
	return $items;
}

/* ---------- لوحة التخصيص ---------- */
add_action('customize_register', function ($wp) {
	require_once get_template_directory() . '/inc/icon-picker-control.php';
	$wp->add_panel('wqar_social_panel', [
		'title' => 'وقار: وسائل التواصل', 'priority' => 37,
		'description' => 'تحكم كامل في الأيقونات: أي الحسابات تظهر وترتيبها وأسماؤها وأيقوناتها وألوانها، وشكل الأيقونات وحجمها وتأثير المرور، وإعدادات كل مكان (الهيدر والفوتر وقسم المتابعة). روابط الحسابات الثمانية الأساسية من «وقار: عام ← الروابط».',
	]);
	$secs = [
		'wqar_social'                => ['الشكل والألوان', 1, 'الشكل العام للأيقونات في كل مكان.'],
		'wqar_social_places'         => ['أماكن العرض (الهيدر والفوتر والمتابعة)', 2, 'إظهار وشكل وحجم الأيقونات في كل مكان على حدة. القيمة الفارغة أو «نفس الشكل العام» تتبع «الشكل والألوان».'],
		'wqar_social_accounts'       => ['الحسابات: الإظهار والترتيب والأسماء', 3, 'لكل حساب أساسي: إظهاره، ورقم ترتيبه (الأصغر أولًا)، والاسم الذي يظهر. لا يظهر الحساب إلا إن كان له رابط في «وقار: عام ← الروابط».'],
		'wqar_social_accounts_style' => ['الحسابات: أيقونات وألوان مخصصة', 4, 'اختر أيقونة من المكتبة بدل الأيقونة الافتراضية، أو حدد لونًا مخصصًا لكل حساب (يتقدم على الألوان العامة وعلى «ألوان المنصات»).'],
		'wqar_social_custom'         => ['إضافة حسابات أخرى', 5, 'أضف حتى ' . wqar_social_custom_slots() . ' حسابات (مثل سناب أو لينكدإن أو موقع). تظهر عند ملء الاسم والرابط، وتختار لها أيقونة من المكتبة (الافتراضي: رابط).'],
	];
	foreach ($secs as $id => $s) {
		if ($id === 'wqar_social') continue; /* القسم الأصلي يُعدَّل أدناه */
		$wp->add_section($id, ['title' => $s[0], 'panel' => 'wqar_social_panel', 'priority' => $s[1], 'description' => $s[2]]);
	}
	if ($sec = $wp->get_section('wqar_social')) {
		$sec->panel = 'wqar_social_panel'; $sec->title = $secs['wqar_social'][0]; $sec->priority = 1; $sec->description = $secs['wqar_social'][2];
	}

	$n = 0;
	$reg = function ($key, $sec, $type, $def, $label, $o = []) use ($wp, &$n) {
		$n += 5;
		switch ($type) {
			case 'num':   $san = function ($v) use ($o) { return ($v === '' || $v === null) ? '' : min($o['max'], max($o['min'], (int) $v)); }; break;
			case 'sel':   $san = function ($v) use ($o, $def) { return isset($o['choices'][$v]) ? $v : $def; }; break;
			case 'bool':  $san = 'wqar_sanitize_bool'; break;
			case 'color': $san = 'wqar_sanitize_color_opt'; break;
			case 'img':   $san = 'absint'; break;
			case 'icon':  $san = function ($v) { return ($v === '' || wqar_icon_lib_svg($v) !== '') ? $v : ''; }; break;
			case 'url':   $san = 'esc_url_raw'; break;
			default:      $san = 'sanitize_text_field';
		}
		$wp->add_setting($key, ['default' => $def, 'sanitize_callback' => $san]);
		$base = ['section' => $sec, 'priority' => $n, 'label' => $label];
		if (isset($o['desc'])) $base['description'] = $o['desc'];
		if ($type === 'icon')     $wp->add_control(new WQAR_Icon_Picker_Control($wp, $key, $base + ['allow_default' => !empty($o['allow_default'])]));
		elseif ($type === 'color') $wp->add_control(new WP_Customize_Color_Control($wp, $key, $base));
		elseif ($type === 'img')  $wp->add_control(new WP_Customize_Media_Control($wp, $key, $base + ['mime_type' => 'image']));
		elseif ($type === 'num')  $wp->add_control($key, $base + ['type' => 'number', 'input_attrs' => ['min' => $o['min'], 'max' => $o['max']]]);
		elseif ($type === 'sel')  $wp->add_control($key, $base + ['type' => 'select', 'choices' => $o['choices']]);
		elseif ($type === 'bool') $wp->add_control($key, $base + ['type' => 'checkbox']);
		elseif ($type === 'url')  $wp->add_control($key, $base + ['type' => 'url']);
		else                      $wp->add_control($key, $base + ['type' => 'text']);
	};
	$num = function ($min, $max, $desc = null) { return ['min' => $min, 'max' => $max] + ($desc ? ['desc' => $desc] : []); };

	/* 1) الشكل والألوان: الإعدادات القديمة تبقى (الشكل والحجم واللون والخلفية والمرور) ونضيف عليها */
	$S = 'wqar_social'; $n = 50;
	$reg('wqar_sc_color_mode', $S, 'sel', 'custom', 'نظام الألوان', ['choices' => ['custom' => 'ألواني (من الألوان أدناه)', 'brand_icon' => 'ألوان المنصات: الأيقونة ملوّنة', 'brand_bg' => 'ألوان المنصات: الخلفية ملوّنة']]);
	$reg('wqar_sc_box',    $S, 'num', 190, 'حجم الصندوق حول الأيقونة % من حجم الأيقونة', $num(110, 320, 'يؤثر في شكلَي «دائرة» و«مربع».'));
	$reg('wqar_sc_radius', $S, 'num', '', 'استدارة زوايا المربع (بكسل، فارغ = الافتراضي)', $num(0, 60));
	$reg('wqar_sc_border_w', $S, 'num', 0, 'سماكة الإطار (بكسل)', $num(0, 6));
	$reg('wqar_sc_border_c', $S, 'color', '', 'لون الإطار');
	$reg('wqar_sc_gap',    $S, 'num', '', 'المسافة بين الأيقونات (بكسل، فارغ = الافتراضي)', $num(0, 40));
	$reg('wqar_sc_hover',  $S, 'sel', 'color', 'تأثير المرور بالمؤشر', ['choices' => ['color' => 'تغيير اللون (الافتراضي)', 'lift' => 'ارتفاع + ظل', 'scale' => 'تكبير', 'rotate' => 'تدوير خفيف', 'none' => 'بدون تأثير']]);
	$reg('wqar_sc_hover_c', $S, 'color', '', 'لون الأيقونة عند المرور (داخل الدائرة/المربع)');
	$reg('wqar_sc_newtab', $S, 'bool', true, 'فتح الروابط في تبويب جديد (ما عدا البريد)');
	$reg('wqar_sc_title',  $S, 'bool', true, 'إظهار اسم الحساب عند المرور بالمؤشر (tooltip)');

	/* 2) أماكن العرض */
	$S = 'wqar_social_places'; $n = 0;
	$shapes = ['' => 'نفس الشكل العام', 'plain' => 'بدون خلفية', 'circle' => 'دائرة', 'square' => 'مربع'];
	$aligns = ['' => 'تلقائي', 'start' => 'بداية السطر', 'center' => 'توسيط', 'end' => 'نهاية السطر'];
	/* عناصر قديمة تُنقل إلى هذا القسم */
	foreach (['wqar_social_header'] as $old) { if ($c = $wp->get_control($old)) { $c->section = $S; $c->priority = 5; } }
	foreach (['wqar_social_footer_style'] as $old) { if ($c = $wp->get_control($old)) { $c->section = $S; $c->priority = 25; } }
	$n = 5;
	$reg('wqar_sc_header_style', $S, 'sel', 'icons', 'الهيدر: شكل العرض', ['choices' => ['icons' => 'أيقونات', 'text' => 'نص', 'both' => 'أيقونة + نص']]);
	$reg('wqar_sc_header_shape', $S, 'sel', '', 'الهيدر: شكل الأيقونة', ['choices' => $shapes]);
	$reg('wqar_sc_header_size',  $S, 'num', '', 'الهيدر: حجم الأيقونة (بكسل، فارغ = العام)', $num(14, 64));
	$n = 25;
	$reg('wqar_sc_footer_shape', $S, 'sel', '', 'الفوتر: شكل الأيقونة', ['choices' => $shapes]);
	$reg('wqar_sc_footer_size',  $S, 'num', '', 'الفوتر: حجم الأيقونة (بكسل، فارغ = العام)', $num(14, 64));
	$reg('wqar_sc_footer_align', $S, 'sel', '', 'الفوتر: محاذاة الأيقونات', ['choices' => $aligns]);
	$n = 45;
	$reg('wqar_sc_follow_shape', $S, 'sel', '', 'قسم المتابعة: شكل الأيقونة', ['choices' => $shapes, 'desc' => 'شكل العرض (أيقونات أو أزرار) من «قسم المتابعة» في الصفحة الرئيسية.']);
	$reg('wqar_sc_follow_size',  $S, 'num', '', 'قسم المتابعة: حجم الأيقونة (بكسل، فارغ = العام)', $num(14, 64));
	$reg('wqar_sc_follow_align', $S, 'sel', '', 'قسم المتابعة: محاذاة الأيقونات', ['choices' => $aligns]);

	/* 3) الحسابات الأساسية: إظهار وترتيب واسم، ثم أيقونة ولون مخصصان */
	$i = 0;
	foreach (wqar_socials() as $k => $d) {
		$i++;
		$n = $i * 10;
		$reg("wqar_sn_{$k}_show",  'wqar_social_accounts', 'bool', true, 'إظهار: ' . $d['label']);
		$reg("wqar_sn_{$k}_order", 'wqar_social_accounts', 'num', $i, 'الترتيب: ' . $d['label'] . ' (الأصغر أولًا)', $num(1, 99));
		$reg("wqar_sn_{$k}_label", 'wqar_social_accounts', 'text', $d['label'], 'الاسم الظاهر: ' . $d['label']);
	}
	$i = 0;
	foreach (wqar_socials() as $k => $d) {
		$i++;
		$n = $i * 10;
		$reg("wqar_sn_{$k}_lib",   'wqar_social_accounts_style', 'icon', '', 'الأيقونة: ' . $d['label'], ['allow_default' => true]);
		$reg("wqar_sn_{$k}_color", 'wqar_social_accounts_style', 'color', '', 'لون الأيقونة: ' . $d['label']);
		$reg("wqar_sn_{$k}_bg",    'wqar_social_accounts_style', 'color', '', 'لون الخلفية: ' . $d['label']);
	}

	/* 4) حسابات إضافية */
	$core = count(wqar_socials());
	for ($c = 1; $c <= wqar_social_custom_slots(); $c++) {
		$n = $c * 10;
		$S = 'wqar_social_custom';
		$reg("wqar_sc_c{$c}_name",  $S, 'text', '', "حساب إضافي {$c}: الاسم");
		$reg("wqar_sc_c{$c}_url",   $S, 'url',  '', "حساب {$c}: الرابط");
		$reg("wqar_sc_c{$c}_lib",   $S, 'icon', 'link', "حساب {$c}: الأيقونة");
		$reg("wqar_sc_c{$c}_order", $S, 'num',  $core + $c, "حساب {$c}: الترتيب (الأصغر أولًا)", $num(1, 99));
		$reg("wqar_sc_c{$c}_color", $S, 'color', '', "حساب {$c}: لون الأيقونة");
		$reg("wqar_sc_c{$c}_bg",    $S, 'color', '', "حساب {$c}: لون الخلفية");
	}
}, 30);

/* ---------- CSS الناتج ---------- */
add_action('wp_enqueue_scripts', function () {
	$css   = '';
	$num   = function ($k) { $v = get_theme_mod($k, ''); return ($v === '' || $v === null) ? null : (int) $v; };
	$col   = function ($k) { return wqar_sanitize_color_opt(get_theme_mod($k, '')); };
	$shape = '.social--circle .social-link,.social--square .social-link';

	if (($v = (int) get_theme_mod('wqar_sc_box', 190)) !== 190) {
		$css .= $shape . '{width:calc(var(--social-size,22px) * ' . rtrim(rtrim(number_format($v / 100, 2, '.', ''), '0'), '.') . ');height:calc(var(--social-size,22px) * ' . rtrim(rtrim(number_format($v / 100, 2, '.', ''), '0'), '.') . ');}';
	}
	if (($v = $num('wqar_sc_radius')) !== null) $css .= '.social--square .social-link{border-radius:' . $v . 'px;}';
	if (((int) get_theme_mod('wqar_sc_border_w', 0)) > 0) $css .= $shape . '{border:' . (int) get_theme_mod('wqar_sc_border_w', 0) . 'px solid ' . ($col('wqar_sc_border_c') ?: 'currentColor') . ';}';
	if (($v = $num('wqar_sc_gap')) !== null) $css .= '.social-icons,.follow .social-icons,.site-nav .social-icons{gap:' . $v . 'px;}';
	if ($v = $col('wqar_sc_hover_c')) $css .= '.social--circle .social-link:hover,.social--square .social-link:hover{color:' . $v . ';}';

	/* تأثير المرور */
	$hv = get_theme_mod('wqar_sc_hover', 'color');
	$tr = '.social-icons .social-link{transition:transform .2s ease,box-shadow .2s ease,color .15s,background .15s;}';
	if ($hv === 'lift')   $css .= $tr . '.social-icons .social-link:hover{transform:translateY(-3px);box-shadow:0 6px 14px rgba(0,0,0,.25);}';
	if ($hv === 'scale')  $css .= $tr . '.social-icons .social-link:hover{transform:scale(1.14);}';
	if ($hv === 'rotate') $css .= $tr . '.social-icons .social-link:hover{transform:rotate(-8deg) scale(1.08);}';
	if ($hv === 'none')   $css .= '.social-icons .social-link:hover{color:var(--social-c,currentColor);}.social--circle .social-link:hover,.social--square .social-link:hover{background:var(--social-bg,var(--sea));color:var(--social-c,currentColor);}';
	if ($hv !== 'color' && $hv !== 'none') $css .= '@media (prefers-reduced-motion:reduce){.social-icons .social-link:hover{transform:none;}}';

	/* أيقونة مرفوعة */
	$css .= '.social-icons .social-icon--img{width:var(--social-size,22px);height:var(--social-size,22px);object-fit:contain;flex:none;}';

	/* ألوان المنصات + الألوان المخصصة لكل حساب */
	$mode  = get_theme_mod('wqar_sc_color_mode', 'custom');
	$brand = wqar_social_brand_colors();
	$sq    = '.social--circle .social-link.social-link--%1$s,.social--square .social-link.social-link--%1$s';
	foreach (wqar_social_items() as $it) {
		$k   = preg_replace('/[^a-z0-9]/i', '', $it['key']);
		$sel = '.social-icons .social-link.social-link--' . $k;
		$b   = isset($brand[$k]) ? $brand[$k] : '';
		if ($b && !$it['color'] && !$it['bg']) {
			if ($mode === 'brand_icon') $css .= $sel . ',' . $sel . ':hover{color:' . $b . ';}';
			if ($mode === 'brand_bg') {
				$s = sprintf($sq, $k);
				$css .= $s . '{background:' . $b . ';color:#fff;}';
				$css .= str_replace('.social-link.social-link--' . $k, '.social-link.social-link--' . $k . ':hover', $s) . '{background:' . $b . ';color:#fff;filter:brightness(1.12);}';
				$css .= '.social-icons:not(.social--circle):not(.social--square) .social-link.social-link--' . $k . ',.social-icons:not(.social--circle):not(.social--square) .social-link.social-link--' . $k . ':hover{color:' . $b . ';}';
			}
		}
		if ($it['color']) $css .= $sel . ',' . $sel . ':hover{color:' . $it['color'] . ';}';
		if ($it['bg']) {
			$s = sprintf($sq, $k);
			$css .= $s . '{background:' . $it['bg'] . ';}';
			$css .= str_replace('.social-link.social-link--' . $k, '.social-link.social-link--' . $k . ':hover', $s) . '{background:' . $it['bg'] . ';}';
		}
	}

	/* أماكن العرض: الحجم والمحاذاة */
	$just = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end'];
	foreach (['header', 'footer', 'follow'] as $ctx) {
		$r = '';
		if (($v = $num("wqar_sc_{$ctx}_size")) !== null) $r .= '--social-size:' . $v . 'px;';
		$al = get_theme_mod("wqar_sc_{$ctx}_align", '');
		if (isset($just[$al])) $r .= 'justify-content:' . $just[$al] . ';';
		if ($r) $css .= '.social-icons.social-icons--' . $ctx . '{' . $r . '}';
	}

	if ($css) wp_add_inline_style('wqar-style', $css);
}, 47);

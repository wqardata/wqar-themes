<?php
if (!defined('ABSPATH')) exit;

/* ===== ألوان صفحات العرض =====
   المظهر ← تخصيص ← «وقار: صفحات الموقع» ← «صفحة الكتاب…» و«صفحة الفيديو والصوتي». (أماكن الخيارات في اللوحة: inc/customizer-layout.php):
   - صفحة الكتاب (وتشمل الكراسة والأوراق وكراسات التعليم)
   - صفحة الفيديو والصوتي
   كل لون اختياري: اتركه فارغًا ليتبع ألوان الموقع العامة. */

function wqar_vc_book_fields() {
	return [
		'page_bg'     => 'خلفية الصفحة',
		'title'       => 'لون العنوان والعناوين',
		'text'        => 'لون النص',
		'muted'       => 'لون النص الثانوي (الملخص والتسميات)',
		'accent'      => 'لون التمييز (الأيقونات والوسوم)',
		'card_bg'     => 'خلفية البطاقات (التفاصيل والإصدارات)',
		'card_border' => 'لون حدود البطاقات والفواصل',
		'head_bg'     => 'خلفية رأس بطاقة الإصدار وأيقونات العناوين',
	];
}

function wqar_vc_video_fields() {
	return [
		'page_bg'    => 'خلفية الصفحة',
		'player_bg'  => 'خلفية المشغّل',
		'title'      => 'لون العنوان',
		'muted'      => 'لون المشاهدات والتاريخ',
		'btn_bg'     => 'خلفية أزرار الإعجاب والمشاركة والتنزيل',
		'btn_text'   => 'لون نص أزرار الإعجاب والمشاركة والتنزيل',
		'like'       => 'لون الإعجاب (بعد الضغط)',
		'desc_bg'    => 'خلفية صندوق الوصف',
		'panel_bg'   => 'خلفية قائمة المقاطع المقترحة',
		'panel_head' => 'خلفية رأس قائمة المقاطع المقترحة',
		'accent'     => 'لون التمييز (التمرير على العناوين)',
	];
}

add_action('customize_register', function ($wp) {
	$wp->add_panel('wqar_vc_panel', [
		'title'       => 'وقار: ألوان صفحات العرض',
		'priority'    => 30,
		'description' => 'تحكم في ألوان صفحة عرض الكتاب وصفحة عرض الفيديو والصوتي. اتركها فارغة لاتباع ألوان الموقع العامة. لمعاينة التغييرات افتح صفحة من النوع المطلوب ثم اضغط تخصيص.',
	]);
	$groups = [
		'book'  => ['صفحة عرض الكتاب والكراسة والأوراق', wqar_vc_book_fields()],
		'video' => ['صفحة عرض الفيديو والصوتي', wqar_vc_video_fields()],
	];
	foreach ($groups as $g => $def) {
		$sec = 'wqar_vc_' . $g;
		$wp->add_section($sec, ['title' => $def[0], 'panel' => 'wqar_vc_panel']);
		foreach ($def[1] as $k => $label) {
			$id = 'wqar_vc_' . $g . '_' . $k;
			$wp->add_setting($id, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
			$wp->add_control(new WP_Customize_Color_Control($wp, $id, ['section' => $sec, 'label' => $label]));
		}
	}
	$wp->add_setting('wqar_vc_book_title_size', ['default' => 0, 'sanitize_callback' => function ($v) { return min(120, max(0, (int) $v)); }]);
	$wp->add_control('wqar_vc_book_title_size', ['section' => 'wqar_vc_book', 'type' => 'number', 'label' => 'حجم العنوان بالبكسل (0 = الافتراضي)', 'priority' => 1, 'input_attrs' => ['min' => 0, 'max' => 120, 'step' => 1]]);
});

add_action('wp_enqueue_scripts', function () {
	$css = '';
	$col = function ($g, $k) { return wqar_sanitize_color_opt(get_theme_mod('wqar_vc_' . $g . '_' . $k, '')); };

	if (is_singular(wqar_book_types())) {
		$v = [];
		foreach (array_keys(wqar_vc_book_fields()) as $k) $v[$k] = $col('book', $k);
		$vars = '';
		if ($v['text'])        $vars .= '--text:' . $v['text'] . ';--ink:' . $v['text'] . ';';
		if ($v['muted'])       $vars .= '--muted:' . $v['muted'] . ';';
		if ($v['accent'])      $vars .= '--sea:' . $v['accent'] . ';';
		if ($v['card_border']) $vars .= '--line:' . $v['card_border'] . ';';
		if ($v['head_bg'])     $vars .= '--mist:' . $v['head_bg'] . ';';
		if ($v['page_bg'])     $vars .= 'background:' . $v['page_bg'] . ';';
		if ($vars) $css .= '.book{' . $vars . '}';
		if ($v['title'])   $css .= '.book .book__title,.book .bk-card__title,.book .ed__head{color:' . $v['title'] . ';}';
		$ts = min(120, max(0, (int) get_theme_mod('wqar_vc_book_title_size', 0)));
		if ($ts > 0) $css .= '.book .book__title{font-size:clamp(1.4rem,7vw,' . $ts . 'px);}';
		if ($v['card_bg']) $css .= '.book .bk-card,.book .ed,.book .ed__tag,.book .ico-btn:not(.ico-btn--dl){background:' . $v['card_bg'] . ';}';
	}

	if (is_singular(wqar_media_post_types())) {
		$v = [];
		foreach (array_keys(wqar_vc_video_fields()) as $k) $v[$k] = $col('video', $k);
		$vars = '';
		if ($v['muted'])  $vars .= '--muted:' . $v['muted'] . ';';
		if ($v['accent']) $vars .= '--sea:' . $v['accent'] . ';';
		if ($v['page_bg']) $vars .= 'background:' . $v['page_bg'] . ';';
		if ($vars) $css .= '.yt{' . $vars . '}';
		if ($v['player_bg']) $css .= '.yt__player{background:' . $v['player_bg'] . ';}';
		if ($v['title'])     $css .= '.yt__title,.yt-panel__title,.yt-item__title{color:' . $v['title'] . ';}';
		if ($v['btn_bg'])    $css .= '.yt__btn{background:' . $v['btn_bg'] . ';}';
		if ($v['btn_text'])  $css .= '.yt__btn{color:' . $v['btn_text'] . ';}';
		if ($v['like'])      $css .= '.yt__btn--like.is-on{color:' . $v['like'] . ';background:color-mix(in srgb,' . $v['like'] . ' 14%,#fff);}';
		if ($v['desc_bg'])   $css .= '.yt__desc{background:' . $v['desc_bg'] . ';}';
		if ($v['panel_bg'])  $css .= '.yt-panel{background:' . $v['panel_bg'] . ';}';
		if ($v['panel_head']) $css .= '.yt-panel__head{background:' . $v['panel_head'] . ';}';
	}

	if ($css !== '') wp_add_inline_style('wqar-style', $css);
}, 45);

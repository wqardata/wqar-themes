<?php
if (!defined('ABSPATH')) exit;

/* ===== منع فتح الصور وحفظها بسهولة من الموقع =====
   المظهر ← تخصيص ← «إعدادات وقار» ← «حماية الصور من الفتح والحفظ».
   يمنع قائمة الزر الأيمن على الصورة (فتحها في تبويب جديد أو حفظها) والسحب والضغط المطوّل على الجوال.
   هذه حماية ردع فقط: الصورة تُحمَّل في المتصفح، فيستطيع من يعرف أدوات المطوّر الوصول لرابطها. */

function wqar_img_protect_mode() {
	$m = get_theme_mod('wqar_img_protect', 'theme');
	return in_array($m, ['off', 'theme', 'all'], true) ? $m : 'theme';
}

/* صور المظهر: الشعارات (الهيدر والفوتر والواجهة) وشعارات المنصات.
   لا تشمل أغلفة الإصدارات ولا صور المقالات. */
function wqar_img_protect_selector($mode) {
	if ($mode === 'all') return 'img';
	return '.hero-logo, .site-header img, .site-footer img, .platform__logo img, .custom-logo-link img';
}

add_action('customize_register', function ($wp) {
	$wp->add_setting('wqar_img_protect', ['default' => 'theme', 'sanitize_callback' => function ($v) {
		return in_array($v, ['off', 'theme', 'all'], true) ? $v : 'theme';
	}]);
	$wp->add_control('wqar_img_protect', [
		'section'     => 'wqar',
		'type'        => 'select',
		'priority'    => 200,
		'label'       => 'حماية الصور من الفتح والحفظ',
		'description' => 'تمنع قائمة الزر الأيمن والسحب والضغط المطوّل على الصورة. هي حماية ردع فقط، ولا تمنع من يستخدم أدوات المطوّر في المتصفح.',
		'choices'     => [
			'theme' => 'صور المظهر فقط (الشعارات والمنصات)',
			'all'   => 'كل صور الموقع (تشمل أغلفة الإصدارات)',
			'off'   => 'بدون حماية',
		],
	]);
	/* منع قائمة الضغط المطوّل (طباعة، مشاركة، فتح...) في كل الصفحة على الجوال */
	$wp->add_setting('wqar_block_longpress', ['default' => false, 'sanitize_callback' => function ($v) { return (bool) $v; }]);
	$wp->add_control('wqar_block_longpress', [
		'section'     => 'wqar',
		'type'        => 'checkbox',
		'priority'    => 201,
		'label'       => 'منع قائمة الضغط المطوّل على الجوال (طباعة ومشاركة وغيرها)',
		'description' => 'تمنع القائمة التي يعرضها المتصفح عند الضغط مع الاستمرار على أي مكان في الصفحة. لا تؤثر على حقول الكتابة ولا على الروابط.',
	]);
}, 20);

add_action('wp_enqueue_scripts', function () {
	if (get_theme_mod('wqar_block_longpress', false)) {
		wp_add_inline_style('wqar-style', '@media (pointer:coarse){html,body,img,button{-webkit-touch-callout:none;}}');
		wp_add_inline_script('wqar-main', '(function(){document.addEventListener("contextmenu",function(e){var t=e.target;if(t&&t.closest&&t.closest("input,textarea,select,[contenteditable=true],a[href]"))return;if(window.matchMedia("(pointer:coarse)").matches)e.preventDefault();});})();');
	}
	$mode = wqar_img_protect_mode();
	if ($mode === 'off') return;
	$sel = wqar_img_protect_selector($mode);

	/* CSS: منع السحب والتحديد وقائمة اللمس المطوّل. الصور الزخرفية للواجهة لا تستقبل النقر أصلًا فلا قائمة لها. */
	$css  = $sel . '{-webkit-user-drag:none;-webkit-touch-callout:none;-webkit-user-select:none;user-select:none;}'
		/* صورة داخل رابط: الزر الأيمن والضغط المطوّل يصلان إلى الرابط، فتظهر «فتح في تبويب جديد» دون حفظ الصورة */
		. 'a :is(' . $sel . '){pointer-events:none;}a[href]{-webkit-touch-callout:default;}';
	wp_add_inline_style('wqar-style', $css);

	/* JS: منع قائمة الزر الأيمن والسحب على الصور المحمية، دون التأثير على الروابط المحيطة بها */
	$js = '(function(){var S=' . wp_json_encode($sel) . ';'
		. 'function ok(e){var t=e.target;return t&&t.nodeType===1&&t.tagName==="IMG"&&t.matches(S);}'
		. '["contextmenu","dragstart"].forEach(function(n){document.addEventListener(n,function(e){if(ok(e))e.preventDefault();});});'
		. 'var l=document.querySelectorAll(S);for(var i=0;i<l.length;i++)l[i].setAttribute("draggable","false");})();';
	wp_add_inline_script('wqar-main', $js);
}, 50);

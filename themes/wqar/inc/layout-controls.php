<?php
if (!defined('ABSPATH')) exit;

/* ===== عرض الموقع (الحاوية) =====
   المظهر ← تخصيص ← «وقار: عام» ← «الألوان والخطوط وعرض الموقع». (أماكن الخيارات في اللوحة: inc/customizer-layout.php) يتحكم في أقصى عرض للمحتوى في كل الصفحات (الهيدر والأقسام والفوتر). */

function wqar_layout_width() {
	$w = (int) get_theme_mod('wqar_layout_width', 1280);
	if ($w <= 0) return 0;
	return min(2400, max(600, $w));
}

function wqar_layout_gap() {
	return min(80, max(0, (int) get_theme_mod('wqar_layout_gap', 16)));
}

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_layout', [
		'title'       => 'وقار: عرض الموقع',
		'priority'    => 29,
		'description' => 'إن ظهر فراغ كبير على جانبي المحتوى في الشاشات العريضة فزد العرض الأقصى. القيمة 0 تجعل المحتوى بعرض الشاشة كاملًا.',
	]);
	$wp->add_setting('wqar_layout_width', ['default' => 1280, 'sanitize_callback' => function ($v) {
		$v = (int) $v;
		return $v <= 0 ? 0 : min(2400, max(600, $v));
	}]);
	$wp->add_control('wqar_layout_width', ['section' => 'wqar_layout', 'type' => 'number', 'label' => 'أقصى عرض للمحتوى بالبكسل (0 = عرض الشاشة كاملًا)', 'input_attrs' => ['min' => 0, 'max' => 2400, 'step' => 20]]);
	$wp->add_setting('wqar_layout_gap', ['default' => 16, 'sanitize_callback' => function ($v) { return min(80, max(0, (int) $v)); }]);
	$wp->add_control('wqar_layout_gap', ['section' => 'wqar_layout', 'type' => 'number', 'label' => 'الهامش على جانبي المحتوى بالبكسل', 'input_attrs' => ['min' => 0, 'max' => 80]]);
});

add_action('wp_enqueue_scripts', function () {
	$w   = wqar_layout_width();
	$gap = wqar_layout_gap();
	$calc = '100% - ' . ($gap * 2) . 'px';
	$width = $w > 0 ? 'min(' . $w . 'px, ' . $calc . ')' : 'calc(' . $calc . ')';
	wp_add_inline_style('wqar-style', ':root{--wrap-w:' . $width . ';}.wrap{width:' . $width . ';}');
}, 40);

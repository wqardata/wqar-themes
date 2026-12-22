<?php
/**
 * تحكم كامل بتذييل الموقع (الفوتر) في كل الصفحات: المظهر ← تخصيص ← «التذييل (الفوتر)».
 * النصوص والإظهار والألوان والأحجام والمحاذاة، وقائمة روابط من المظهر ← قوائم (مكان العرض: قائمة التذييل).
 * القيم تُطبَع في الصفحة فقط عندما تختلف عن الافتراضي.
 */
if (!defined('ABSPATH')) exit;

add_action('customize_register', function ($wp) {
    $bool = function ($v) { return (bool) $v; };
    $num  = function ($min, $max) { return function ($v) use ($min, $max) { return max($min, min($max, (int) $v)); }; };

    $wp->add_section('sada_footer_sec', [
        'title'       => 'التذييل (الفوتر)',
        'priority'    => 34,
        'description' => 'تحكم كامل بتذييل الموقع في كل الصفحات. لإظهار روابط فيه: المظهر ← قوائم، ثم اختر مكان العرض «قائمة التذييل». لإعادة لون لأصله اضغط «افتراضي» بجانبه.',
    ]);

    $wp->add_setting('sada_f_show', ['default' => true, 'sanitize_callback' => $bool]);
    $wp->add_control('sada_f_show', ['label' => 'إظهار التذييل', 'section' => 'sada_footer_sec', 'type' => 'checkbox']);

    /* إعداد نص التذييل موجود سابقًا (sada_footer)، وهنا مكان تعديله */
    $wp->add_control('sada_footer', ['label' => 'نص التذييل (اتركه فارغًا للنص التلقائي)', 'section' => 'sada_footer_sec', 'type' => 'text']);

    $wp->add_setting('sada_f_extra', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
    $wp->add_control('sada_f_extra', ['label' => 'سطر إضافي أسفل التذييل (اختياري)', 'section' => 'sada_footer_sec', 'type' => 'text']);

    $wp->add_setting('sada_f_top_show', ['default' => true, 'sanitize_callback' => $bool]);
    $wp->add_control('sada_f_top_show', ['label' => 'إظهار رابط العودة للأعلى', 'section' => 'sada_footer_sec', 'type' => 'checkbox']);

    $wp->add_setting('sada_f_top_text', ['default' => 'العودة للأعلى ↑', 'sanitize_callback' => 'sanitize_text_field']);
    $wp->add_control('sada_f_top_text', ['label' => 'نص رابط العودة للأعلى', 'section' => 'sada_footer_sec', 'type' => 'text']);

    $wp->add_setting('sada_f_align', ['default' => 'between', 'sanitize_callback' => function ($v) { return $v === 'center' ? 'center' : 'between'; }]);
    $wp->add_control('sada_f_align', ['label' => 'محاذاة محتوى التذييل', 'section' => 'sada_footer_sec', 'type' => 'select', 'choices' => ['between' => 'على الطرفين (الافتراضي)', 'center' => 'في الوسط']]);

    $wp->add_setting('sada_f_line', ['default' => true, 'sanitize_callback' => $bool]);
    $wp->add_control('sada_f_line', ['label' => 'إظهار الخط العلوي', 'section' => 'sada_footer_sec', 'type' => 'checkbox']);

    foreach ([
        'sada_f_bg'     => 'لون خلفية التذييل',
        'sada_f_text'   => 'لون نص التذييل',
        'sada_f_link'   => 'لون الروابط',
        'sada_f_line_c' => 'لون الخط العلوي',
    ] as $id => $label) {
        $wp->add_setting($id, ['default' => '', 'sanitize_callback' => 'sanitize_hex_color']);
        $wp->add_control(new WP_Customize_Color_Control($wp, $id, ['label' => $label, 'section' => 'sada_footer_sec']));
    }

    foreach ([
        'sada_f_fs' => ['حجم نص التذييل (%)', 92, 70, 140, 2],
        'sada_f_pt' => ['المسافة فوق محتوى التذييل (px)', 34, 0, 120, 2],
        'sada_f_pb' => ['المسافة تحت محتوى التذييل (px)', 44, 0, 120, 2],
    ] as $id => $n) {
        $wp->add_setting($id, ['default' => $n[1], 'sanitize_callback' => $num($n[2], $n[3])]);
        $wp->add_control($id, ['label' => $n[0], 'section' => 'sada_footer_sec', 'type' => 'range', 'input_attrs' => ['min' => $n[2], 'max' => $n[3], 'step' => $n[4]]]);
    }
}, 20);

add_action('wp_head', function () {
    $r = [];
    if ($v = sanitize_hex_color((string) get_theme_mod('sada_f_bg', '')))   $r[] = 'background:' . $v;
    if ($v = sanitize_hex_color((string) get_theme_mod('sada_f_text', ''))) $r[] = 'color:' . $v;

    $fs = max(70, min(140, (int) get_theme_mod('sada_f_fs', 92)));
    if ($fs !== 92) $r[] = 'font-size:' . round($fs / 100, 3) . 'rem';
    $pt = max(0, min(120, (int) get_theme_mod('sada_f_pt', 34)));
    if ($pt !== 34) $r[] = 'padding-top:' . $pt . 'px';
    $pb = max(0, min(120, (int) get_theme_mod('sada_f_pb', 44)));
    if ($pb !== 44) $r[] = 'padding-bottom:' . $pb . 'px';

    if (!get_theme_mod('sada_f_line', true)) $r[] = 'border-top:0';
    elseif ($v = sanitize_hex_color((string) get_theme_mod('sada_f_line_c', ''))) $r[] = 'border-top-color:' . $v;

    $css = $r ? 'body .site-footer{' . implode(';', $r) . '}' : '';
    if ($v = sanitize_hex_color((string) get_theme_mod('sada_f_link', ''))) $css .= 'body .site-footer a{color:' . $v . '}';
    if (get_theme_mod('sada_f_align', 'between') === 'center') {
        $css .= 'body .site-footer .wrap{justify-content:center;text-align:center}body .site-footer .footer-nav ul{justify-content:center}';
    }
    if ($css) echo '<style id="sada-footer-css" data-no-optimize="1" data-no-minify="1">' . $css . '</style>' . "\n";
}, 999);

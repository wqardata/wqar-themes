<?php
/**
 * تحكم كامل في تصميم الصفحة الرئيسية من: المظهر ← تخصيص.
 * ثلاثة أقسام: «ألوان الموقع»، «أحجام النصوص والأشكال»، «أقسام الصفحة الرئيسية».
 * القيم تُطبَّع كمتغيرات CSS في :root فقط عندما تختلف عن الافتراضي، فلا يزيد وزن الصفحة.
 */
if (!defined('ABSPATH')) exit;

/* [معرّف الإعداد => [متغير CSS, الافتراضي, التسمية]] */
function sada_design_colors() {
    return [
        'sada_color1' => ['--accent',    '#20bce4', 'اللون الأول (الأزرار والتمييز)'],
        'sada_color2' => ['--accent-2',  '#e9ad40', 'اللون الثاني (العناوين الصغيرة والأرقام)'],
        'sada_c_on'   => ['--on-accent', '#ffffff', 'لون النص فوق الأزرار'],
        'sada_c_bg'   => ['--bg',        '#0c131b', 'خلفية الصفحة'],
        'sada_c_bg2'  => ['--bg-2',      '#18232f', 'خلفية الأقسام البديلة'],
        'sada_c_card' => ['--card',      '#1d2a38', 'لون البطاقات'],
        'sada_c_line' => ['--line',      '#2d3c4b', 'لون الحدود والفواصل'],
        'sada_c_text' => ['--text',      '#f4efe9', 'لون النص الأساسي'],
        'sada_c_muted'=> ['--muted',     '#9dabb8', 'لون النص الفرعي'],
    ];
}

/* اللون المختار في اللوحة، أو الافتراضي */
function sada_design_color($id) {
    $c = sada_design_colors()[$id];
    return sanitize_hex_color((string) get_theme_mod($id, $c[1])) ?: $c[1];
}

/* الإصدار 4.0: الخلفية صارت كحلية. اللوحة قد تكون حفظت الدرجات البنية القديمة وهي على الافتراضي، فتُزال مرة واحدة.
   وما اختاره المدير بنفسه يبقى، وكذلك إن أعاد البني بعدها */
add_action('init', function () {
    if (get_option('sada_navy')) return;
    foreach (['sada_c_bg' => '#141111', 'sada_c_bg2' => '#1c1818', 'sada_c_card' => '#221d1d', 'sada_c_line' => '#352e2e', 'sada_c_muted' => '#a99f96'] as $id => $old) {
        if (strtolower((string) get_theme_mod($id, '')) === $old) remove_theme_mod($id);
    }
    update_option('sada_navy', 1);
});

/* كتابة الأزرار الملونة: داكنة على اللون الفاتح لتُقرأ، إلا إن غيّر المدير «لون النص فوق الأزرار» */
function sada_btn_ink() {
    $on = sada_design_color('sada_c_on');
    if (strtolower($on) !== '#ffffff') return $on;
    $l = 0;
    foreach ([.2126, .7152, .0722] as $i => $w) {
        $x = hexdec(substr(sada_hex6(sada_design_color('sada_color1')), $i * 2, 2)) / 255;
        $l += $w * ($x <= .03928 ? $x / 12.92 : pow(($x + .055) / 1.055, 2.4));
    }
    return $l > .3 ? '#0b1a22' : $on;
}
function sada_hex6($h) { $h = ltrim($h, '#'); return strlen($h) === 3 ? $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2] : $h; }

/* [معرّف => [متغير, افتراضي, أدنى, أعلى, خطوة, الصيغة, التسمية]]  الصيغة: px | pct (مضاعف) | fs (نسبة مئوية) */
function sada_design_nums() {
    return [
        'sada_n_fs'     => ['--fs',     100, 80, 130, 5,  'fs',  'حجم النص العام (%)'],
        'sada_n_h1'     => ['--h1s',    100, 60, 160, 5,  'pct', 'حجم العنوان الرئيسي (%)'],
        'sada_n_h2'     => ['--h2s',    100, 60, 160, 5,  'pct', 'حجم عناوين الأقسام (%)'],
        'sada_n_radius' => ['--radius', 18,  0,  40,  1,  'px',  'استدارة البطاقات والأشكال (px)'],
        'sada_n_sec'    => ['--sec-y',  88,  32, 160, 4,  'px',  'المسافة بين الأقسام (px)'],
        'sada_n_wrap'   => ['--wrap',   1120, 900, 1400, 20, 'px', 'عرض المحتوى (px)'],
        'sada_n_visual' => ['--visual', 290, 160, 460, 10, 'px', 'حجم شعار الواجهة (px)'],
        'sada_n_avatar' => ['--avatar', 130, 80, 220, 10, 'px',  'حجم صور المقدمين (px)'],
        'sada_n_plat'   => ['--plat-h', 64,  32, 140, 4,  'px',  'ارتفاع شعارات الشركاء (px)'],
    ];
}

function sada_design_shapes() {
    return ['pill' => ['999px', 'دائرية كاملة (كبسولة)'], 'round' => ['14px', 'مستديرة'], 'square' => ['4px', 'شبه مربعة']];
}

function sada_design_blocks() {
    return [
        'sada_show_stats'    => 'إظهار قسم الأرقام',
        'sada_show_programs' => 'إظهار قسم البرامج',
        'sada_show_hosts'    => 'إظهار قسم المقدمين',
        'sada_show_plat'     => 'إظهار قسم الشركاء',
    ];
}

add_action('customize_register', function ($wp) {
    $wp->add_section('sada_colors', ['title' => 'ألوان الموقع', 'priority' => 31, 'description' => 'لتغيير لون ما، اختره ثم احفظ. لإعادته للأصل اضغط «افتراضي» بجانب الحقل.']);
    foreach (sada_design_colors() as $id => $c) {
        $wp->add_setting($id, ['default' => $c[1], 'sanitize_callback' => 'sanitize_hex_color']);
        $wp->add_control(new WP_Customize_Color_Control($wp, $id, ['label' => $c[2], 'section' => 'sada_colors']));
    }

    $wp->add_section('sada_sizes', ['title' => 'أحجام النصوص والأشكال', 'priority' => 32]);
    foreach (sada_design_nums() as $id => $n) {
        list(, $def, $min, $max, $step) = $n;
        $wp->add_setting($id, ['default' => $def, 'sanitize_callback' => function ($v) use ($min, $max) { return max($min, min($max, (int) $v)); }]);
        $wp->add_control($id, ['label' => $n[6], 'section' => 'sada_sizes', 'type' => 'range', 'input_attrs' => ['min' => $min, 'max' => $max, 'step' => $step]]);
    }
    $shapes = sada_design_shapes();
    $wp->add_setting('sada_btn_shape', ['default' => 'pill', 'sanitize_callback' => function ($v) use ($shapes) { return isset($shapes[$v]) ? $v : 'pill'; }]);
    $wp->add_control('sada_btn_shape', ['label' => 'شكل الأزرار', 'section' => 'sada_sizes', 'type' => 'select', 'choices' => array_map(function ($x) { return $x[1]; }, $shapes)]);

    $wp->add_section('sada_blocks', ['title' => 'أقسام الصفحة الرئيسية', 'priority' => 33, 'description' => 'أظهر أو أخفِ أقسام الصفحة الرئيسية.']);
    foreach (sada_design_blocks() as $id => $label) {
        $wp->add_setting($id, ['default' => true, 'sanitize_callback' => function ($v) { return (bool) $v; }]);
        $wp->add_control($id, ['label' => $label, 'section' => 'sada_blocks', 'type' => 'checkbox']);
    }
});

add_action('wp_head', function () {
    $o = [];
    foreach (sada_design_colors() as $id => $c) {
        /* الألوان تُطبَع دائمًا (حتى الافتراضية) كي يطابق الموقع الحقيقي معاينة التخصيص ولا يغلبه أي تنسيق قديم أو إضافة */
        $o[] = $c[0] . ':' . sada_design_color($id);
    }
    $o[] = '--btn-ink:' . sada_btn_ink();
    foreach (sada_design_nums() as $id => $n) {
        $v = max($n[2], min($n[3], (int) get_theme_mod($id, $n[1])));
        if ($v === $n[1]) continue;
        $o[] = $n[0] . ':' . ($n[5] === 'px' ? $v . 'px' : ($n[5] === 'fs' ? $v . '%' : round($v / 100, 3)));
    }
    $shapes = sada_design_shapes();
    $shape  = get_theme_mod('sada_btn_shape', 'pill');
    if (isset($shapes[$shape]) && $shape !== 'pill') $o[] = '--btn-r:' . $shapes[$shape][0];
    /* html:root أقوى من :root، والأولوية المتأخرة تأتي بعد «CSS إضافي» وبقية الإضافات */
    if ($o) echo '<style id="sada-design" data-no-optimize="1" data-no-minify="1">html:root{' . implode(';', $o) . '}</style>' . "\n";
}, 999);

/* لوحة واحدة «قالب الإذاعة» تجمع كل أقسام القالب في المخصص، مرتبة كما تظهر في الصفحة من الأعلى إلى الأسفل.
   (أولوية متأخرة: بعد أن تُسجَّل كل الأقسام في ملفاتها) */
add_action('customize_register', function ($wp) {
    $wp->add_panel('sada_panel', [
        'title'       => 'قالب الإذاعة',
        'priority'    => 25,
        'description' => 'كل إعدادات القالب، بنفس ترتيب ظهورها في الصفحة من الأعلى إلى الأسفل.',
    ]);
    if (!$wp->get_section('sada_social')) {
        $wp->add_section('sada_social', ['title' => 'المشاركة على التواصل', 'description' => 'الصورة والمعرّف اللذان يظهران عند مشاركة روابط الموقع في واتساب وتيليجرام وفيسبوك وX.']);
    }
    foreach (['sada_og_title', 'sada_og_desc', 'sada_og_default', 'sada_fb_app_id'] as $cid) {
        $ctl = $wp->get_control($cid);
        if ($ctl) $ctl->section = 'sada_social';
    }
    $map = [
        'sada'            => ['الواجهة والنصوص والأرقام', 10],
        'sada_blocks'     => ['أقسام الصفحة الرئيسية', 20],
        'sada_new'        => ['شارة «جديد» على الحلقات', 25],
        'sada_colors'     => ['الألوان', 30],
        'sada_sizes'      => ['الأحجام والأشكال', 40],
        'sada_footer_sec' => ['التذييل', 50],
        'sada_pwa'        => ['نافذة تثبيت التطبيق', 60],
        'sada_social'     => ['المشاركة على التواصل', 70],
    ];
    foreach ($map as $id => $m) {
        $s = $wp->get_section($id);
        if (!$s) continue;
        $s->panel    = 'sada_panel';
        $s->title    = $m[0];
        $s->priority = $m[1];
    }
}, 99);

/* هل القسم ظاهر؟ */
function sada_show($key) { return (bool) get_theme_mod('sada_show_' . $key, true); }

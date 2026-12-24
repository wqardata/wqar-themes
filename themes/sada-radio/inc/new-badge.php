<?php
/**
 * شارة «جديد» على الحلقات: تظهر وحدها على ما نُشر حديثًا وتختفي بعد مدتها.
 * التحكم من اللوحة: الصفحة الرئيسية ← «شارة جديد على الحلقات» (وهو نفسه في المظهر ← تخصيص ← قالب الإذاعة).
 */
if (!defined('ABSPATH')) exit;

const SADA_NEW_DAYS = 14;
const SADA_NEW_TEXT = 'جديد';

function sada_new_clean_days($v) {
    $v = trim((string) $v);
    return $v === '' ? SADA_NEW_DAYS : max(1, min(365, (int) $v));   /* الخانة الفارغة تعيد المدة الأصلية */
}

add_action('customize_register', function ($wp) {
    $wp->add_section('sada_new', ['title' => 'شارة «جديد» على الحلقات', 'priority' => 34, 'description' => 'تظهر وحدها على الحلقة المنشورة حديثًا في كل قوائم الحلقات، ثم تختفي بعد المدة التي تحددها.']);
    $wp->add_setting('sada_new_show', ['default' => true, 'sanitize_callback' => function ($v) { return (bool) $v; }]);
    $wp->add_control('sada_new_show', ['label' => 'إظهار الشارة', 'section' => 'sada_new', 'type' => 'checkbox']);
    $wp->add_setting('sada_new_days', ['default' => SADA_NEW_DAYS, 'sanitize_callback' => 'sada_new_clean_days']);
    $wp->add_control('sada_new_days', ['label' => 'مدة ظهورها بعد النشر (بالأيام)', 'section' => 'sada_new', 'type' => 'number', 'input_attrs' => ['min' => 1, 'max' => 365, 'step' => 1]]);
    $wp->add_setting('sada_new_text', ['default' => SADA_NEW_TEXT, 'sanitize_callback' => 'sanitize_text_field']);
    $wp->add_control('sada_new_text', ['label' => 'نص الشارة، كلمة قصيرة (إن تُرك فارغًا كُتب «جديد»)', 'section' => 'sada_new', 'type' => 'text', 'input_attrs' => ['maxlength' => 12]]);
}, 20);

/* نص الشارة، أو فارغ إن أُوقفت */
function sada_new_text() {
    if (!get_theme_mod('sada_new_show', true)) return '';
    $t = trim((string) get_theme_mod('sada_new_text', SADA_NEW_TEXT));
    return $t !== '' ? $t : SADA_NEW_TEXT;
}

/* شارة الحلقة إن كانت حديثة. تُحسب بتوقيت UTC، والتاريخ الذي لم يأتِ بعد بلا شارة */
function sada_new_badge($id, $class = 'ep-new') {
    if (get_post_type($id) !== 'episode') return '';
    $text = sada_new_text();
    $time = (int) get_post_time('U', true, $id);
    $age  = time() - $time;
    if ($text === '' || $time <= 0 || $age < 0) return '';
    if ($age >= sada_new_clean_days(get_theme_mod('sada_new_days', SADA_NEW_DAYS)) * DAY_IN_SECONDS) return '';
    return '<span class="' . esc_attr($class) . '">' . esc_html($text) . '</span>';
}

/* الاستضافة تحفظ نسخة جاهزة من الصفحات: تُجدَّد عند منتصف الليل كي تختفي الشارة في يومها */
add_action('template_redirect', function () {
    if (is_feed() || is_robots() || is_404() || sada_new_text() === '') return;
    $now = new DateTimeImmutable('now', wp_timezone());
    do_action('litespeed_control_set_ttl', max(60, $now->modify('tomorrow')->getTimestamp() - $now->getTimestamp()), 'sada new badge');
});
/* وما يُحفظ في اللوحة يظهر للزوار فورًا */
add_action('customize_save_after', function () { do_action('litespeed_purge_all'); });

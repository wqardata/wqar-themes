<?php
if (!defined('ABSPATH')) exit;

/**
 * الروابط كما في الموقع القديم: /v/<المعرّف> و/series/<المعرّف> و/category/<المعرّف>، لا عناوين عربية مشفّرة.
 * المحتوى المستورد يأخذ معرّفه القديم نفسه، والجديد يأخذ معرّفًا قصيرًا عشوائيًا بالأسلوب نفسه.
 */

function wk_new_slug(): string {
    return strtolower(wp_generate_password(12, false, false));
}

/** هل المُعرّف اللطيف غير مناسب (فارغ، أو عربي مشفّر، أو مأخوذ من العنوان)؟ */
function wk_slug_needs_id(string $slug): bool {
    return $slug === '' || !preg_match('/^[a-z0-9_-]+$/', $slug);
}

add_filter('wp_insert_post_data', function (array $data, array $raw) {
    if ($data['post_type'] !== 'wk_video' || in_array($data['post_status'], ['auto-draft', 'inherit'], true)) return $data;
    if (wk_slug_needs_id((string) $data['post_name'])) {
        $legacy = !empty($raw['ID']) ? (string) get_post_meta((int) $raw['ID'], 'wk_legacy_id', true) : '';
        $data['post_name'] = $legacy !== '' ? strtolower($legacy) : wk_new_slug();
    }
    return $data;
}, 10, 2);

foreach (['wp_insert_term_data', 'wp_update_term_data'] as $hook) {
    add_filter($hook, function (array $data, string $taxonomy) {
        if (in_array($taxonomy, ['wk_series', 'wk_category'], true) && wk_slug_needs_id((string) ($data['slug'] ?? ''))) $data['slug'] = wk_new_slug();
        return $data;
    }, 10, 2);
}

/**
 * ترقية مرة واحدة للمواقع التي استوردت قبل هذا الإصدار: يعيد كل فيديو ومجموعة وتصنيف مستورد إلى معرّفه القديم،
 * ويعطي ما أُضيف يدويًا معرّفًا قصيرًا، ويحرّر /category/ لتصنيفات الفيديو كما كانت.
 */
function wk_migrate_slugs(): void {
    global $wpdb;
    // تصنيفات تدوينات ووردبريس الافتراضية كانت تشغل /category/؛ ننقلها كي تعود الروابط القديمة كما هي.
    // فقط إن لم تكن في الموقع تدوينات منشورة، كي لا تتعطل روابط تصنيفات مدوّنة مستعملة.
    if (in_array((string) get_option('category_base'), ['', 'category'], true) && !(int) wp_count_posts('post')->publish) update_option('category_base', 'post-category');

    $used = [];
    $rows = $wpdb->get_results("SELECT p.ID, p.post_name, m.meta_value AS legacy FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'wk_legacy_id' WHERE p.post_type = 'wk_video' AND p.post_status NOT IN ('auto-draft', 'inherit')");
    foreach ($rows as $r) {
        $slug = $r->legacy ? strtolower($r->legacy) : (wk_slug_needs_id($r->post_name) ? wk_new_slug() : $r->post_name);
        while (isset($used[$slug])) $slug .= '-2';
        $used[$slug] = true;
        if ($slug !== $r->post_name) { $wpdb->update($wpdb->posts, ['post_name' => $slug], ['ID' => (int) $r->ID]); clean_post_cache((int) $r->ID); }
    }
    foreach (['wk_series', 'wk_category'] as $tax) {
        $used = [];
        foreach (get_terms(['taxonomy' => $tax, 'hide_empty' => false]) as $t) {
            $legacy = (string) get_term_meta($t->term_id, 'wk_legacy_id', true);
            $slug = $legacy !== '' ? strtolower($legacy) : (wk_slug_needs_id($t->slug) ? wk_new_slug() : $t->slug);
            while (isset($used[$slug])) $slug .= '-2';
            $used[$slug] = true;
            if ($slug !== $t->slug) { $wpdb->update($wpdb->terms, ['slug' => $slug], ['term_id' => (int) $t->term_id]); clean_term_cache((int) $t->term_id, $tax); }
        }
    }
    update_option('wk_slug_schema', 2);
    update_option('wk_flush_rewrite', 1);
}

add_action('admin_init', function () {
    if ((int) get_option('wk_slug_schema', 0) < 2 && current_user_can('manage_options')) wk_migrate_slugs();
});
add_action('after_switch_theme', 'wk_migrate_slugs', 5);
add_action('init', function () {
    if (get_option('wk_flush_rewrite')) { delete_option('wk_flush_rewrite'); flush_rewrite_rules(); }
}, 99);

/**
 * من استورد بإصدار قديم: إعدادات لم تكن تُنقل وقتها (العرض 1.7، الشعار واسم الموقع 1.8، صفحة المشاهدة 2.2،
 * أزرار صفحة الفيديو 3.6، نافذة التثبيت 3.7) موجودة في ملف الاستيراد المرفوع؛ تُقرأ منه مرة واحدة لكل منها.
 */
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) return;
    $flags = ['wk_display_imported', 'wk_brand_imported', 'wk_watch_imported', 'wk_wb_imported', 'wk_install_imported', 'wk_splash_imported'];
    $todo = array_flip(array_values(array_filter($flags, fn($f) => !get_option($f))));
    if (!$todo) return;
    foreach (array_keys($todo) as $f) update_option($f, 1);
    $file = wk_import_dir(false) . '/data.json';
    if (!is_file($file)) return;
    $old = json_decode((string) file_get_contents($file), true)['settings'] ?? null;
    if (!is_array($old)) return;
    $cur = get_option('wk_settings', []);
    $cur = is_array($cur) ? $cur : [];
    if (isset($todo['wk_display_imported']) && is_array($old['display'] ?? null)) $cur['display'] = $old['display'];
    if (isset($todo['wk_brand_imported'])) foreach (['logoHeight', 'showName', 'brandColor', 'brandColorDark', 'brandSize', 'brandFont'] as $k) if (array_key_exists($k, $old)) $cur['site'][$k] = $old[$k];
    if (isset($todo['wk_watch_imported']) && is_array($old['watchPage'] ?? null)) $cur['watchPage'] = $old['watchPage'];
    if (isset($todo['wk_wb_imported']) && !empty($old['watchButtons']) && is_array($old['watchButtons'])) $cur['site']['watchButtons'] = $old['watchButtons'];
    if (isset($todo['wk_install_imported']) && is_array($old['install'] ?? null)) $cur['install'] = $old['install'];
    // 3.8.1: شاشة الشعار من الموقع القديم (لم تكن تُنقل).
    if (isset($todo['wk_splash_imported'])) { if (!function_exists('wk_import_splash')) require_once WK_DIR . '/inc/import.php'; $cur['site'] = wk_import_splash($cur['site'] ?? [], $old); }
    update_option('wk_settings', wk_clean_settings($cur));
    if (isset($todo['wk_brand_imported']) && !empty($old['logo']) && !get_theme_mod('custom_logo')) {
        if (!function_exists('wk_import_logo')) require_once WK_DIR . '/inc/import.php';
        wk_import_logo((string) $old['logo']);
    }
});

<?php
if (!defined('ABSPATH')) exit;

/**
 * صفحات ووردبريس القديمة لإعدادات القالب. تبقى مسجّلة ليعمل أي رابط محفوظ لها، وتُحوَّل كلها إلى اللوحة /lwha
 * (inc/lwha.php). النماذج نفسها في inc/lwha-settings.php.
 */
add_action('admin_menu', function () {
    foreach (['wk-settings' => 'إعدادات الموقع', 'wk-radio' => 'الإذاعة', 'wk-adhkar' => 'الأذكار', 'wk-adhan' => 'الأذان والمواقيت', 'wk-display' => 'إعدادات العرض'] as $slug => $title) {
        add_menu_page($title, $title, 'manage_options', $slug, '__return_null');
    }
});

add_action('admin_enqueue_scripts', function () {
    wp_enqueue_style('wk-admin', WK_URI . '/assets/admin.css', [], WK_VERSION);
});

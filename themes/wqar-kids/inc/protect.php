<?php
if (!defined('ABSPATH')) exit;

/** حماية الموقع، وترتيب ما بقي من نظام النسخ القديم (قبل 3.9). حد محاولات الدخول وغيره في inc/site-core.php. */

/* اسم الدخول لا يظهر للزوار: ?author=1 و/author/<الاسم>/ كانا يكشفانه. */
add_action('template_redirect', function () {
    if (!is_author() || current_user_can('edit_posts')) return;
    wp_safe_redirect(home_url('/'));
    exit;
}, 1);
add_filter('the_author', fn($name) => is_feed() ? get_bloginfo('name') : $name, 20); // وخلاصة RSS باسم الموقع
add_filter('oembed_response_data', function ($d) {
    if (is_array($d)) unset($d['author_name'], $d['author_url']);
    return $d;
}, 20);

/**
 * مجلدات الرفع تعرض قائمة ملفاتها إن سمح الخادم بذلك: ملف index.html فارغ في كل مجلد يمنعها.
 * لا نغيّر ‎.htaccess: سطر لا يقبله الخادم يعطّل كل الصور.
 */
function wk_uploads_guard(): void {
    $base = untrailingslashit(wp_upload_dir(null, false)['basedir']);
    if (!is_dir($base)) return;
    $dirs = array_merge([$base], glob($base . '/[0-9][0-9][0-9][0-9]', GLOB_ONLYDIR) ?: [], glob($base . '/[0-9][0-9][0-9][0-9]/[0-9][0-9]', GLOB_ONLYDIR) ?: []);
    foreach ($dirs as $d) if (!is_file($d . '/index.html') && !is_file($d . '/index.php')) @file_put_contents($d . '/index.html', '');
}
add_action('admin_init', function () {
    if (get_transient('wk_uploads_guard')) return;
    set_transient('wk_uploads_guard', 1, DAY_IN_SECONDS);
    wk_uploads_guard();
});
add_filter('wp_handle_upload', function ($f) {
    if (!empty($f['file']) && !is_file(dirname($f['file']) . '/index.html')) wk_uploads_guard();
    return $f;
});

/**
 * 3.9: مدير النسخ القديم حلّ محله النظام الموحد. نسخه المحفوظة السليمة تُنقل إلى مجلد النسخ الجديد (لا تُحذف)،
 * ثم يُزال ملفه من mu-plugins بعد التأكد أن صفحة الإنقاذ الجديدة في مكانها.
 */
add_action('init', function () {
    $old = WPMU_PLUGIN_DIR . '/wk-theme-versions.php';
    if (!is_file($old) || !is_file(WPMU_PLUGIN_DIR . '/' . wq_cfg('rescue_file'))) return;
    if (get_transient('wk_old_versions')) return;
    set_transient('wk_old_versions', 1, HOUR_IN_SECONDS);
    $from = untrailingslashit(wp_upload_dir(null, false)['basedir']) . '/wk-theme-versions';
    $to = wk_td_prepare_dir();
    if (!$to) return;
    foreach (glob($from . '/v*.zip') ?: [] as $f) {
        if (!preg_match('/^v([0-9A-Za-z.\-]+)__(\d+)(?:__[A-Za-z0-9]{8,32})?\.zip$/', basename($f), $m) || !wq_zip_ok($f)) continue;
        $dest = $to . '/wkbk-' . gmdate('Ymd-His', (int) $m[2]) . '-' . str_replace('-', '', $m[1]) . '-' . bin2hex(random_bytes(8)) . '.zip';
        if (@rename($f, $dest)) @touch($dest, (int) $m[2]);
    }
    if (@unlink($old)) {
        delete_option('wk_mu_version');
        delete_transient('wk_mu_fail');
        delete_transient('wk_old_versions');
        if (!glob($from . '/*.zip')) { // المجلد القديم فارغ إلا من ملفات منع التصفح
            foreach (['index.php', 'index.html', '.htaccess'] as $f) if (is_file($from . '/' . $f)) @unlink($from . '/' . $f);
            @rmdir($from);
        }
    }
}, 5);

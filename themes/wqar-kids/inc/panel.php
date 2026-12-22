<?php
if (!defined('ABSPATH')) exit;

/**
 * لوحة عصرية لأقسام الإذاعة والأذان والأذكار والإشعارات (بنفس طراز استوديو الفيديو).
 * الحفظ عبر AJAX ويمرّ بنفس منظّف الإعدادات wk_clean_settings، فلا يدخل شيء غير متوقع.
 */

const WK_PANEL_SECTIONS = ['radio', 'adhkar', 'adhan'];

function wk_panel_page(string $section): void {
    echo '<div id="wk-panel" class="wkp" dir="rtl" data-section="' . esc_attr($section) . '"><div class="wkp-loading">جارٍ التحميل…</div><noscript>يحتاج هذا القسم إلى JavaScript.</noscript></div>';
}

add_action('admin_menu', function () {
    add_menu_page('الإشعارات', 'الإشعارات', 'manage_options', 'wk-notices', fn() => wk_panel_page('notices'), 'dashicons-megaphone', 4.25);
}, 20);

/** قائمة الإشعارات الافتراضية في ووردبريس تُخفى؛ اللوحة الجديدة بديلها. */
add_filter('register_post_type_args', function ($args, $type) {
    if ($type === 'wk_notice') $args['show_in_menu'] = false;
    return $args;
}, 10, 2);

add_action('admin_enqueue_scripts', 'wk_panel_assets');
function wk_panel_assets($hook): void {
    $map = ['toplevel_page_wk-radio' => 'radio', 'toplevel_page_wk-adhkar' => 'adhkar', 'toplevel_page_wk-adhan' => 'adhan', 'toplevel_page_wk-notices' => 'notices'];
    if (!isset($map[$hook])) return;
    $section = $map[$hook];
    wp_enqueue_style('wk-fonts', WK_URI . '/assets/fonts.css', [], WK_VERSION);
    wp_enqueue_style('wk-panel', WK_URI . '/assets/panel.css', [], WK_VERSION);
    wp_enqueue_script('wk-core', WK_URI . '/assets/js/core.js', [], WK_VERSION, true);
    wp_enqueue_script('wk-panel', WK_URI . '/assets/js/panel.js', ['wk-core'], WK_VERSION, true);
    $s = wk_settings();
    $colors = wk_setting('site', 'colors', []);
    wp_localize_script('wk-panel', 'WKP', [
        'section' => $section,
        'ajax' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wk_panel'),
        'data' => in_array($section, WK_PANEL_SECTIONS, true) ? $s[$section] : null,
        'defaults' => in_array($section, WK_PANEL_SECTIONS, true) ? wk_defaults()[$section] : null,
        'notices' => $section === 'notices' ? wk_panel_notices() : null,
        'audiences' => wk_audiences(),
        'accent' => $colors['light']['accent'] ?? '#087a68',
        'driveKey' => wk_setting('site', 'driveApiKey', ''),
        'mosque' => WK_URI . '/assets/images/mosque.svg',
        'siteName' => get_bloginfo('name'),
        'pageUrl' => ['radio' => wk_page_url('radio'), 'adhkar' => wk_page_url('adhkar'), 'adhan' => wk_page_url('prayer')][$section] ?? home_url('/'),
    ]);
}

function wk_panel_check(): void {
    check_ajax_referer('wk_panel');
    if (!current_user_can('manage_options')) wp_send_json_error('غير مصرّح', 403);
}

add_action('wp_ajax_wk_panel_save', function () {
    wk_panel_check();
    $section = sanitize_key($_POST['section'] ?? '');
    if (!in_array($section, WK_PANEL_SECTIONS, true)) wp_send_json_error('قسم غير معروف.');
    $data = json_decode(wp_unslash((string) ($_POST['data'] ?? '')), true);
    if (!is_array($data)) wp_send_json_error('بيانات غير صالحة.');
    $cur = get_option('wk_settings', []);
    $cur = is_array($cur) ? $cur : [];
    $cur[$section] = $data;
    $clean = wk_clean_settings($cur);
    update_option('wk_settings', $clean);
    wp_send_json_success($clean[$section]);
});

/** عنوان ملف صوت من درايف (لإضافة نشيد بلصق الرابط فقط). */
add_action('wp_ajax_wk_panel_drive', function () {
    wk_panel_check();
    $id = wk_parse_drive(sanitize_text_field(wp_unslash($_POST['url'] ?? '')));
    if (!$id) wp_send_json_error('هذا ليس رابط درايف صالحًا.');
    $title = '';
    if (function_exists('wk_fetch_drive')) {
        $info = wk_fetch_drive($id);
        $title = trim(preg_replace('/\.(mp3|m4a|wav|ogg|oga|aac|opus|flac|wma|amr)$/i', '', (string) $info['title']));
    }
    wp_send_json_success(['id' => $id, 'title' => $title]);
});

/* ───────── الإشعارات ───────── */

function wk_panel_notices(): array {
    $posts = get_posts(['post_type' => 'wk_notice', 'post_status' => 'publish', 'numberposts' => 100]);
    return array_map(fn($p) => [
        'id' => $p->ID,
        'title' => $p->post_title,
        'body' => $p->post_content,
        'link' => (string) get_post_meta($p->ID, 'wk_link', true),
        'audience' => get_post_meta($p->ID, 'wk_audience', true) ?: 'all',
        'at' => (int) get_post_time('U', true, $p) * 1000,
    ], $posts);
}

add_action('wp_ajax_wk_panel_notice_send', function () {
    wk_panel_check();
    $title = mb_substr(trim(sanitize_text_field(wp_unslash($_POST['title'] ?? ''))), 0, 80);
    if ($title === '') wp_send_json_error('اكتب عنوان الإشعار.');
    $body = mb_substr(sanitize_textarea_field(wp_unslash($_POST['body'] ?? '')), 0, 500);
    $link = esc_url_raw(wp_unslash($_POST['link'] ?? ''), ['http', 'https']);
    $aud = sanitize_key($_POST['audience'] ?? 'all');
    if (!array_key_exists($aud, wk_audiences())) $aud = 'all';
    $id = wp_insert_post(['post_type' => 'wk_notice', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $body], true);
    if (is_wp_error($id)) wp_send_json_error('تعذّر الإرسال.');
    update_post_meta($id, 'wk_audience', $aud);
    update_post_meta($id, 'wk_link', $link);
    wp_send_json_success(wk_panel_notices());
});

add_action('wp_ajax_wk_panel_notice_delete', function () {
    wk_panel_check();
    $id = absint($_POST['id'] ?? 0);
    if (get_post_type($id) !== 'wk_notice') wp_send_json_error('الإشعار غير موجود.');
    wp_delete_post($id, true);
    wp_send_json_success(wk_panel_notices());
});

/** أناشيد مجلد درايف للإذاعة (الملفات الصوتية فقط)، كما في «📁 مجلد درايف» بالموقع القديم. */
add_action('wp_ajax_wk_panel_folder', function () {
    wk_panel_check();
    if (!function_exists('wk_drive_folder_items')) require_once WK_DIR . '/inc/studio.php';
    $url = trim(sanitize_text_field(wp_unslash($_POST['url'] ?? '')));
    $root = preg_match('#/folders/([A-Za-z0-9_-]{10,})#', $url, $m) || preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $url, $m) ? $m[1] : (preg_match('/^[A-Za-z0-9_-]{10,}$/', $url) ? $url : '');
    if (!$root) wp_send_json_error('الرابط لا يبدو رابط مجلد من درايف.');
    $deep = !empty($_POST['deep']);
    $have = array_column(wk_setting('radio', 'items', []), 'drive');
    $queue = [[$root, 0]]; $out = []; $n = 0;
    while ($queue && $n++ < 30) {
        [$fid, $depth] = array_shift($queue);
        $items = wk_drive_folder_items($fid);
        if ($items === null) { if ($depth === 0) wp_send_json_error('تعذّر قراءة المجلد. تأكد أن مشاركته «أي شخص لديه الرابط – مشاهد».'); continue; }
        foreach ($items as $it) {
            if ($it['folder']) { if ($deep && $depth < 3) $queue[] = [$it['id'], $depth + 1]; continue; }
            if (empty($it['audio']) || count($out) >= 300) continue;
            $out[] = ['id' => $it['id'], 'title' => trim(preg_replace('/\.(mp3|m4a|wav|ogg|oga|aac|opus|flac|wma|amr)$/i', '', $it['name'])), 'name' => $it['name'], 'exists' => in_array($it['id'], $have, true)];
        }
    }
    usort($out, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
    wp_send_json_success($out);
});

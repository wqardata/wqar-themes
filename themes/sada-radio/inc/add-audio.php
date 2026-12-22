<?php
/**
 * حفظ صوت واحد برابط درايف، وجلب اسم الملف من درايف.
 * النموذج نفسه في صفحة «الإذاعة ← إضافة» (inc/hub.php)، وهذا الملف يستقبله ويحفظه.
 * كل هذا في لوحة التحكم فقط، ولا يمسّ سرعة الموقع للزوار.
 */
if (!defined('ABSPATH')) exit;

/* «إضافة جديد» الافتراضية تختفي من قائمة الأصوات: الإضافة كلها من «الإذاعة ← إضافة» */
add_action('admin_menu', function () {
    remove_submenu_page('edit.php?post_type=episode', 'post-new.php?post_type=episode');
}, 99);

/* أي طريق إلى شاشة «إضافة حلقة» (زر «إضافة» أعلى القائمة، أو «+ جديد» في الشريط العلوي) يتحوّل إلى صفحة الإضافة الموحّدة */
add_action('load-post-new.php', function () {
    $type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
    if ($type === 'episode') {
        wp_safe_redirect(sada_add_url('audio'));
        exit;
    }
});

/* ---------- جلب اسم الملف من درايف ---------- */

function sada_clean_audio_name($name) {
    $name = trim(html_entity_decode(wp_strip_all_tags((string) $name), ENT_QUOTES, 'UTF-8'));
    $name = preg_replace('/\s*-\s*Google\s*(Drive|Docs)\s*$/iu', '', $name);
    $name = preg_replace('/\.(mp3|m4a|wav|ogg|oga|aac|flac|opus|wma)$/iu', '', $name);
    return trim($name);
}

/** يعيد array('name' => ...) أو WP_Error برسالة عربية مفهومة */
function sada_drive_file_info($id) {
    /* 1) عبر Drive API إن كان المفتاح محفوظًا (أدق) */
    $key = function_exists('sada_google_key') ? sada_google_key() : '';
    if ($key !== '') {
        $res = wp_remote_get(
            add_query_arg(['fields' => 'name,mimeType', 'key' => $key], 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($id)),
            function_exists('sada_google_http_args') ? sada_google_http_args(15) : ['timeout' => 15]
        );
        if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200) {
            $b = json_decode(wp_remote_retrieve_body($res), true);
            if (is_array($b) && !empty($b['name'])) {
                return ['name' => sada_clean_audio_name($b['name'])];
            }
        }
    }

    /* 2) بدون مفتاح: عنوان صفحة الملف العامة */
    $res = wp_remote_get(
        'https://drive.google.com/file/d/' . rawurlencode($id) . '/view',
        ['timeout' => 15, 'user-agent' => 'Mozilla/5.0 (compatible; WordPress)']
    );
    if (is_wp_error($res)) {
        return new WP_Error('drive', 'تعذّر الاتصال بدرايف من الخادم. اكتب الاسم يدويًا.');
    }
    $code = wp_remote_retrieve_response_code($res);
    $html = wp_remote_retrieve_body($res);
    $hint = 'تأكد أن مشاركة الملف "أي شخص لديه الرابط".';
    if ($code === 404 || $code === 403) {
        return new WP_Error('drive', 'لم أستطع فتح الملف. ' . $hint);
    }
    if ($code !== 200) {
        return new WP_Error('drive', 'تعذّر جلب الاسم (HTTP ' . (int) $code . '). اكتب الاسم يدويًا.');
    }

    $name = '';
    if (preg_match('#<meta[^>]+property="og:title"[^>]+content="([^"]+)"#i', $html, $m)) {
        $name = $m[1];
    } elseif (preg_match('#<title>(.*?)</title>#is', $html, $m)) {
        $name = $m[1];
    }
    $name = sada_clean_audio_name($name);
    if ($name === '' || preg_match('/^(Google Drive|Sign in|Page Not Found|Error|Meet Google Drive|تسجيل الدخول)/iu', $name)) {
        return new WP_Error('drive', 'لم أستطع قراءة اسم الملف. ' . $hint);
    }
    return ['name' => $name];
}

add_action('wp_ajax_sada_drive_info', function () {
    if (!current_user_can('edit_posts')) wp_send_json_error(['message' => 'غير مصرّح لك.'], 403);
    check_ajax_referer('sada_drive_info', 'nonce');
    $url = esc_url_raw(wp_unslash($_POST['url'] ?? ''));
    $id  = sada_drive_id_from_url($url);
    if ($id === '') wp_send_json_error(['message' => 'هذا ليس رابط ملف من درايف.']);
    $info = sada_drive_file_info($id);
    if (is_wp_error($info)) wp_send_json_error(['message' => $info->get_error_message()]);
    wp_send_json_success(['id' => $id, 'name' => $info['name']]);
});

/* ---------- حفظ الصوت ---------- */

add_action('admin_post_sada_add_audio', function () {
    if (!current_user_can('edit_posts')) wp_die('غير مصرّح لك بهذا الإجراء.', '', ['response' => 403]);
    check_admin_referer('sada_add');

    $back  = sada_add_url('audio');
    $url   = esc_url_raw(wp_unslash($_POST['audio_url'] ?? ''));
    $title = sanitize_text_field(wp_unslash($_POST['audio_title'] ?? ''));
    $dur   = sanitize_text_field(wp_unslash($_POST['audio_duration'] ?? ''));
    $prog  = sanitize_text_field(wp_unslash($_POST['audio_program'] ?? ''));
    $stat  = sada_allowed_status(sanitize_key(wp_unslash($_POST['audio_status'] ?? '')), 'episode');

    if ($url === '' || $title === '') {
        wp_safe_redirect(add_query_arg('sada_msg', 'missing', $back));
        exit;
    }

    $drive = sada_drive_id_from_url($url);
    if ($drive !== '') {
        $exists = get_posts([
            'post_type' => 'episode', 'post_status' => 'any', 'posts_per_page' => 1,
            'meta_key' => '_sada_drive_id', 'meta_value' => $drive, 'fields' => 'ids',
        ]);
        if ($exists) {
            wp_safe_redirect(add_query_arg(['sada_msg' => 'exists', 'pid' => (int) $exists[0]], $back));
            exit;
        }
    }

    $pid = wp_insert_post([
        'post_type'   => 'episode',
        'post_status' => $stat,
        'post_title'  => $title,
        'post_author' => get_current_user_id(),
    ], true);
    if (is_wp_error($pid) || !$pid) {
        wp_safe_redirect(add_query_arg('sada_msg', 'failed', $back));
        exit;
    }

    update_post_meta($pid, '_sada_audio', $url); /* الرابط الأصلي يحفظ رقم ملف درايف؛ يُحوَّل للبث عند العرض */
    update_post_meta($pid, '_sada_duration', $dur);
    update_post_meta($pid, '_sada_program', $prog);
    $cat = (int) ($_POST['audio_cat'] ?? 0);
    if ($cat > 0 && term_exists($cat, 'episode_cat') && current_user_can('assign_term', $cat)) wp_set_object_terms($pid, [$cat], 'episode_cat');
    if ($drive !== '') update_post_meta($pid, '_sada_drive_id', $drive);

    wp_safe_redirect(add_query_arg(['sada_msg' => $stat === 'pending' ? 'pending' : 'added', 'pid' => (int) $pid], $back));
    exit;
});


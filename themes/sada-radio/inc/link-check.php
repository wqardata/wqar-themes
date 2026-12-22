<?php
/**
 * فحص روابط الصوت المعطّلة (الأصوات والسور المنشورة).
 * - يعمل تلقائيًا كل ساعة عبر WP-Cron: دفعة صغيرة محدودة الوقت، وكل عنصر يُعاد فحصه كل 7 أيام.
 * - درايف: عبر Drive API إن وُجد مفتاح الخادم، وإلا من صفحة الملف العامة (محذوف = 404، غير مشارك = تحويل لتسجيل الدخول).
 * - النتيجة في بيانات العنصر: _sada_link_status (ok | broken) و_sada_link_error و_sada_link_checked.
 * - تغيير رابط الصوت يمسح النتيجة فيُفحص من جديد في الدفعة التالية.
 * - خلل مؤقت في الشبكة لا يغيّر الحكم السابق، فلا تظهر روابط «معطّلة» بالخطأ.
 * الواجهة: عمود «الرابط» في القوائم، و«افحص الرابط» تحت كل عنصر، وقسم في «الإذاعة ← نظرة عامة».
 */
if (!defined('ABSPATH')) exit;

const SADA_LC_TYPES = ['episode', 'mushaf_track'];
const SADA_LC_EVERY = 7 * DAY_IN_SECONDS;

/* ---------- الجدولة ---------- */
add_action('init', function () {
    if (!wp_next_scheduled('sada_link_check')) {
        wp_schedule_event(time() + 10 * MINUTE_IN_SECONDS, 'hourly', 'sada_link_check');
    }
});
add_action('switch_theme', function () { wp_clear_scheduled_hook('sada_link_check'); });
add_action('sada_link_check', function () { sada_lc_run(20, 20); });

/* ---------- الفحص ---------- */

/** يعيد [ok|broken|unknown, رسالة] */
function sada_lc_check_url($url) {
    $url = trim((string) $url);
    if ($url === '') return ['broken', 'لا يوجد رابط صوت'];

    $id = sada_drive_id_from_url($url);
    if ($id !== '') {
        /* 1) Drive API بمفتاح الخادم: الأدق */
        $key = function_exists('sada_google_key') ? sada_google_key() : '';
        if ($key !== '') {
            $res = wp_remote_get(
                add_query_arg(['fields' => 'id,trashed', 'supportsAllDrives' => 'true', 'key' => $key], 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($id)),
                function_exists('sada_google_http_args') ? sada_google_http_args(6) : ['timeout' => 6]
            );
            if (!is_wp_error($res)) {
                $code = (int) wp_remote_retrieve_response_code($res);
                if ($code === 200) {
                    $b = json_decode(wp_remote_retrieve_body($res), true);
                    return (is_array($b) && !empty($b['trashed'])) ? ['broken', 'الملف في سلة المهملات في درايف'] : ['ok', ''];
                }
                if ($code === 404) return ['broken', 'الملف محذوف من درايف أو غير مشارك «لأي شخص لديه الرابط»'];
                /* 400/403 (مشكلة مفتاح أو حصة): نكمل بالطريقة العامة */
            }
        }
        /* 2) صفحة الملف العامة دون اتباع التحويل */
        $res = wp_remote_get('https://drive.google.com/file/d/' . rawurlencode($id) . '/view', [
            'timeout' => 6, 'redirection' => 0, 'limit_response_size' => 65536,
            'user-agent' => 'Mozilla/5.0 (compatible; WordPress)',
        ]);
        if (is_wp_error($res)) return ['unknown', $res->get_error_message()];
        $code = (int) wp_remote_retrieve_response_code($res);
        if ($code === 200) return ['ok', ''];
        if ($code === 404) return ['broken', 'الملف محذوف من درايف'];
        if ($code >= 300 && $code < 400) {
            $loc = (string) wp_remote_retrieve_header($res, 'location');
            if (stripos($loc, 'accounts.google.com') !== false || stripos($loc, 'ServiceLogin') !== false) {
                return ['broken', 'الملف غير مشارك «لأي شخص لديه الرابط»'];
            }
        }
        return ['unknown', 'HTTP ' . $code];
    }

    /* رابط عادي (ليس درايف) */
    $res = wp_safe_remote_head($url, ['timeout' => 6, 'redirection' => 3]); /* لا طلبات إلى الشبكة الداخلية للخادم */
    if (is_wp_error($res)) return ['unknown', $res->get_error_message()];
    $code = (int) wp_remote_retrieve_response_code($res);
    if ($code >= 200 && $code < 400) return ['ok', ''];
    if ($code === 404 || $code === 410) return ['broken', 'الملف غير موجود على هذا الرابط (HTTP ' . $code . ')'];
    return ['unknown', 'HTTP ' . $code];
}

function sada_lc_store($pid, $r) {
    update_post_meta($pid, '_sada_link_checked', time());
    if ($r[0] === 'unknown') {
        /* تعذّر الحكم (اتصال أو شهادة أمان من الخادم): يبقى الحكم السابق، لكن نسجّل السبب كي لا يمرّ الفشل صامتًا */
        update_post_meta($pid, '_sada_link_note', (string) $r[1]);
        return;
    }
    delete_post_meta($pid, '_sada_link_note');
    update_post_meta($pid, '_sada_link_status', $r[0]);
    if ($r[1] !== '') update_post_meta($pid, '_sada_link_error', $r[1]);
    else delete_post_meta($pid, '_sada_link_error');
}

function sada_lc_check_post($pid) {
    $r = sada_lc_check_url(get_post_meta($pid, '_sada_audio', true));
    $u2 = (string) get_post_meta($pid, '_sada_audio2', true);
    if ($u2 !== '') {
        /* الاحتياطي يُفحص أيضًا: يكفي أن يتعطّل أحدهما ليظهر التنبيه، مع بيان أيهما */
        $r2 = sada_lc_check_url($u2);
        if ($r[0] === 'broken') {
            $r[1] = $r2[0] === 'broken'
                ? 'الرابطان معطّلان: ' . $r[1]
                : 'الرابط الأساسي: ' . $r[1] . ($r2[0] === 'ok' ? ' (الاحتياطي يعمل، فالتشغيل مستمر)' : '');
        } elseif ($r2[0] === 'broken') {
            $r = ['broken', 'الرابط الاحتياطي: ' . $r2[1] . ' (الأساسي يعمل)'];
        } elseif ($r2[0] === 'unknown' && $r[0] === 'ok') {
            $r = ['unknown', $r2[1]];
        }
    }
    sada_lc_store($pid, $r);
    return $r;
}

/** العناصر المستحقة للفحص: ما لم يُفحص أبدًا أولًا، ثم الأقدم فحصًا (أقدم من 7 أيام) */
function sada_lc_batch_ids($limit) {
    $base = [
        'post_type' => SADA_LC_TYPES, 'post_status' => 'publish', 'fields' => 'ids', 'no_found_rows' => true,
        'update_post_term_cache' => false, 'posts_per_page' => $limit, 'orderby' => 'ID', 'order' => 'ASC',
    ];
    $ids = get_posts(array_merge($base, ['meta_query' => [['key' => '_sada_link_checked', 'compare' => 'NOT EXISTS']]]));
    if (count($ids) < $limit) {
        $more = get_posts(array_merge($base, [
            'posts_per_page' => $limit - count($ids),
            'meta_key' => '_sada_link_checked', 'orderby' => 'meta_value_num', 'order' => 'ASC',
            'meta_query' => [['key' => '_sada_link_checked', 'value' => time() - SADA_LC_EVERY, 'compare' => '<', 'type' => 'NUMERIC']],
        ]));
        $ids = array_merge($ids, $more);
    }
    return array_map('intval', $ids);
}

/** يفحص حتى $limit عنصرًا ولا يتجاوز $seconds ثانية. يعيد عدد ما فُحص */
function sada_lc_run($limit = 20, $seconds = 20) {
    $start = microtime(true);
    $n = 0;
    foreach (sada_lc_batch_ids($limit) as $pid) {
        if (microtime(true) - $start > $seconds) break;
        sada_lc_check_post($pid);
        $n++;
    }
    update_option('sada_lc_last_run', time(), false);
    return $n;
}

/* تغيير رابط الصوت (من أي مكان) يمسح نتيجة الفحص، فيُفحص من جديد */
$sada_lc_reset = function ($meta_id, $pid, $key) {
    if ($key !== '_sada_audio' && $key !== '_sada_audio2') return;
    delete_post_meta($pid, '_sada_link_checked');
    delete_post_meta($pid, '_sada_link_status');
    delete_post_meta($pid, '_sada_link_error');
    delete_post_meta($pid, '_sada_link_note');
};
add_action('added_post_meta', $sada_lc_reset, 10, 3);
add_action('updated_post_meta', $sada_lc_reset, 10, 3);
add_action('deleted_post_meta', function ($ids, $pid, $key) { if ($key === '_sada_audio2') { delete_post_meta($pid, '_sada_link_checked'); delete_post_meta($pid, '_sada_link_status'); delete_post_meta($pid, '_sada_link_error'); } }, 10, 3);

if (!is_admin()) return;

/* ====================== لوحة التحكم ====================== */

/** سبب تعذّر الفحص بلغة مفهومة (الأسباب الشائعة على الاستضافات) */
function sada_lc_note_human($note) {
    $n = strtolower((string) $note);
    if (strpos($n, 'ssl') !== false || strpos($n, 'certificate') !== false || strpos($n, 'curl error 60') !== false) return 'الخادم لا يثق بشهادة الأمان (SSL): مشكلة في إعداد الاستضافة';
    if (strpos($n, 'timed out') !== false || strpos($n, 'timeout') !== false) return 'انتهت مهلة الاتصال';
    if (strpos($n, 'resolve') !== false || strpos($n, 'could not connect') !== false || strpos($n, 'connection refused') !== false) return 'الخادم لا يستطيع الاتصال بالإنترنت (قد تحجبه الاستضافة)';
    return 'مشكلة اتصال مؤقتة';
}

function sada_lc_badge($pid) {
    $s = (string) get_post_meta($pid, '_sada_link_status', true);
    if ($s === 'broken') {
        $e = (string) get_post_meta($pid, '_sada_link_error', true);
        return '<span style="color:#b32d2e;font-weight:600" title="' . esc_attr($e) . '">⚠ معطّل</span>'
            . ($e !== '' ? '<br><small style="color:#646970">' . esc_html($e) . '</small>' : '');
    }
    $note = (string) get_post_meta($pid, '_sada_link_note', true);
    if ($s === 'ok') return '<span style="color:#00a32a">✓ يعمل</span>' . ($note !== '' ? '<br><small style="color:#996800" title="' . esc_attr($note) . '">آخر فحص تعذّر</small>' : '');
    if ($note !== '') return '<span style="color:#996800;font-weight:600" title="' . esc_attr($note) . '">؟ تعذّر الفحص</span><br><small style="color:#646970">' . esc_html(sada_lc_note_human($note)) . '</small>';
    return '<span style="color:#646970">لم يُفحص بعد</span>';
}

foreach (SADA_LC_TYPES as $sada_lc_pt) {
    add_filter("manage_{$sada_lc_pt}_posts_columns", function ($cols) {
        $cols['sada_link'] = 'الرابط';
        return $cols;
    });
    add_action("manage_{$sada_lc_pt}_posts_custom_column", function ($col, $pid) {
        if ($col === 'sada_link') echo sada_lc_badge($pid); // phpcs:ignore WordPress.Security.EscapeOutput
    }, 10, 2);
}
unset($sada_lc_pt);

/* «افحص الرابط» تحت كل عنصر في القائمة: مفيد بعد إصلاح المشاركة في درايف */
add_filter('post_row_actions', function ($actions, $post) {
    if (!in_array($post->post_type, SADA_LC_TYPES, true) || !current_user_can('edit_post', $post->ID)) return $actions;
    $url = wp_nonce_url(admin_url('admin-post.php?action=sada_link_check_one&id=' . $post->ID), 'sada_link_check_one_' . $post->ID);
    $actions['sada_link'] = '<a href="' . esc_url($url) . '">افحص الرابط</a>';
    return $actions;
}, 10, 2);

add_action('admin_post_sada_link_check_one', function () {
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    check_admin_referer('sada_link_check_one_' . $id);
    $p = get_post($id);
    if (!$p || !in_array($p->post_type, SADA_LC_TYPES, true) || !current_user_can('edit_post', $id)) {
        wp_die('غير مصرّح لك بهذا الإجراء.', '', ['response' => 403]);
    }
    $r = sada_lc_check_post($id);
    $back = wp_get_referer() ?: admin_url('edit.php?post_type=' . $p->post_type);
    wp_safe_redirect(add_query_arg(['sada_lc' => $r[0], 'sada_lc_id' => $id], remove_query_arg(['sada_lc', 'sada_lc_id'], $back)));
    exit;
});

/* فحص دفعة الآن (من «نظرة عامة») */
add_action('admin_post_sada_link_check_now', function () {
    if (!current_user_can('edit_others_posts')) wp_die('غير مصرّح لك بهذا الإجراء.', '', ['response' => 403]);
    check_admin_referer('sada_link_check_now');
    if (function_exists('set_time_limit')) @set_time_limit(60); // phpcs:ignore WordPress.PHP.NoSilencedErrors
    $n = sada_lc_run(25, 25);
    wp_safe_redirect(add_query_arg(['page' => 'sada-home', 'checked' => $n], admin_url('admin.php')));
    exit;
});

add_action('admin_notices', function () {
    if (!isset($_GET['sada_lc'], $_GET['sada_lc_id'])) return;
    $r  = sanitize_key(wp_unslash($_GET['sada_lc']));
    $id = absint($_GET['sada_lc_id']);
    if (!current_user_can('edit_post', $id)) return;
    $t  = get_the_title($id);
    if ($r === 'ok') {
        printf('<div class="notice notice-success is-dismissible"><p>رابط «%s» يعمل ✓</p></div>', esc_html($t));
    } elseif ($r === 'broken') {
        printf('<div class="notice notice-error is-dismissible"><p>رابط «%s» معطّل: %s</p></div>', esc_html($t), esc_html((string) get_post_meta($id, '_sada_link_error', true)));
    } else {
        printf('<div class="notice notice-warning is-dismissible"><p>تعذّر الحكم على رابط «%s» الآن (مشكلة اتصال مؤقتة). حاول بعد قليل.</p></div>', esc_html($t));
    }
});

/* تنظيف يومي مع مهمة ووردبريس نفسها: عدّادات الأشهر الأقدم من الشهر الماضي */
add_action('wp_scheduled_delete', function () {
    global $wpdb;
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s AND meta_key < %s", $wpdb->esc_like('_sada_pm_') . '%', '_sada_pm_' . gmdate('Ym', strtotime('first day of last month'))));
});

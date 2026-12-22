<?php
/**
 * إحصاء خفيف للاستماع وفشل التشغيل، بلا كوكيز ولا بيانات شخصية.
 * - المشغّل يرسل «play» عند بدء الصوت فعلًا، و«fail» عند تعذّر رابط عند المستمع (مثل «حد التنزيل» في درايف،
 *   وهو ما لا يكشفه فحص الروابط من الخادم). كل متصفح يرسل مرة واحدة لكل حلقة كل 12 ساعة للاستماع، وكل ساعة للفشل.
 * - في الخادم: منع تكرار قصير المدى بعنوان IP مُجزّأ (hash) في بيانات مؤقتة تُمحى وحدها بعد دقائق، ولا يُحفظ العنوان.
 * - المحفوظ في كل عنصر: _sada_plays (الإجمالي)، _sada_pm_YYYYMM (هذا الشهر)، _sada_fails (أوقات آخر حالات الفشل) و_sada_fail_last.
 * يُعرض في «الإذاعة ← نظرة عامة».
 */
if (!defined('ABSPATH')) exit;

const SADA_STAT_TYPES = ['episode', 'mushaf_track'];

function sada_stat_month_key($ts = null) {
    return '_sada_pm_' . gmdate('Ym', $ts === null ? time() : $ts);
}

function sada_stat_ajax() {
    $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $ev = isset($_POST['ev']) ? sanitize_key(wp_unslash($_POST['ev'])) : '';
    if (!$id || !in_array($ev, ['play', 'fail'], true)) wp_die('', '', ['response' => 400]);
    $p = get_post($id);
    if (!$p || $p->post_status !== 'publish' || !in_array($p->post_type, SADA_STAT_TYPES, true)) wp_die('', '', ['response' => 404]);

    /* منع إغراق العدّاد من نفس المصدر (العنوان لا يُحفظ، فقط بصمة مؤقتة) */
    $ip = function_exists('wqr_client_net') ? wqr_client_net() : (isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '');
    $hk = 'sada_sh_' . md5($ip . '|' . wp_salt('nonce'));
    $hn = (int) get_transient($hk);
    if ($hn >= 120) wp_die('', '', ['response' => 202]);   /* حد لكل عنوان في الساعة، مهما اختلفت الحلقات */
    $tk = 'sada_st_' . md5($ip . '|' . $id . '|' . $ev . '|' . wp_salt('nonce'));
    if (get_transient($tk)) wp_die('', '', ['response' => 202]);
    set_transient($hk, $hn + 1, HOUR_IN_SECONDS);
    set_transient($tk, 1, ($ev === 'play' ? 30 : 10) * MINUTE_IN_SECONDS);

    if ($ev === 'play') {
        update_post_meta($id, '_sada_plays', (int) get_post_meta($id, '_sada_plays', true) + 1);
        $mk = sada_stat_month_key();
        update_post_meta($id, $mk, (int) get_post_meta($id, $mk, true) + 1);
        delete_post_meta($id, sada_stat_month_key(strtotime('-2 months')));   /* لا تتراكم مفاتيح الأشهر القديمة */
    } else {
        $cut = time() - 30 * DAY_IN_SECONDS;
        $log = get_post_meta($id, '_sada_fails', true);
        $log = array_values(array_filter(is_array($log) ? $log : [], function ($t) use ($cut) { return (int) $t > $cut; }));
        $log[] = time();
        update_post_meta($id, '_sada_fails', array_slice($log, -50));
        update_post_meta($id, '_sada_fail_last', time());
    }
    wp_die('', '', ['response' => 202]);
}
add_action('wp_ajax_sada_stat', 'sada_stat_ajax');
add_action('wp_ajax_nopriv_sada_stat', 'sada_stat_ajax');

/** مرات الفشل خلال آخر $days يومًا */
function sada_stat_fail_count($id, $days = 14) {
    $log = get_post_meta($id, '_sada_fails', true);
    if (!is_array($log)) return 0;
    $cut = time() - $days * DAY_IN_SECONDS;
    return count(array_filter($log, function ($t) use ($cut) { return (int) $t > $cut; }));
}

/** مجموع الاستماع هذا الشهر في الموقع كله */
function sada_stat_month_total() {
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare("SELECT SUM(meta_value) FROM {$wpdb->postmeta} WHERE meta_key = %s", sada_stat_month_key()));
}

/** الأكثر استماعًا هذا الشهر */
function sada_stat_top($n = 8) {
    return get_posts([
        'post_type' => SADA_STAT_TYPES, 'post_status' => 'publish', 'posts_per_page' => $n, 'no_found_rows' => true,
        'meta_key' => sada_stat_month_key(), 'orderby' => 'meta_value_num', 'order' => 'DESC',
    ]);
}

/** ما تعذّر تشغيله عند المستمعين خلال 14 يومًا، الأكثر أولًا: [[post, count], ...] */
function sada_stat_failing($n = 8) {
    $posts = get_posts([
        'post_type' => SADA_STAT_TYPES, 'post_status' => 'publish', 'posts_per_page' => 50, 'no_found_rows' => true,
        'meta_query' => [['key' => '_sada_fail_last', 'value' => time() - 14 * DAY_IN_SECONDS, 'compare' => '>', 'type' => 'NUMERIC']],
    ]);
    $rows = [];
    foreach ($posts as $p) {
        $c = sada_stat_fail_count($p->ID, 14);
        if ($c > 0) $rows[] = [$p, $c];
    }
    usort($rows, function ($a, $b) { return $b[1] - $a[1]; });
    return array_slice($rows, 0, $n);
}

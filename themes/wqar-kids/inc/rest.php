<?php
if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function () {
    $id_arg = ['id' => ['required' => true, 'type' => 'integer', 'minimum' => 1]];

    register_rest_route('wk/v1', '/view', [
        'methods' => 'POST', 'permission_callback' => '__return_true', 'args' => $id_arg,
        'callback' => function (WP_REST_Request $r) {
            $id = (int) $r['id'];
            if (get_post_type($id) !== 'wk_video' || get_post_status($id) !== 'publish') return new WP_Error('wk_missing', 'غير موجود', ['status' => 404]);
            // مشاهدة واحدة لكل زائر ولكل فيديو في الساعة، وحدّ 120 طلبًا في الدقيقة: سجل واحد لكل زائر.
            $fresh = wk_view_guard($id);
            if ($fresh === null) return new WP_Error('wk_rate', 'محاولات كثيرة', ['status' => 429]);
            if ($fresh) { wk_meta_add($id, 'wk_views', 1); wk_count_daily_view(); }
            return ['ok' => true];
        },
    ]);

    register_rest_route('wk/v1', '/like', [
        'methods' => 'POST', 'permission_callback' => '__return_true',
        'args' => $id_arg + ['delta' => ['required' => true, 'type' => 'integer', 'enum' => [1, -1]]],
        'callback' => function (WP_REST_Request $r) {
            $id = (int) $r['id'];
            if (get_post_type($id) !== 'wk_video' || get_post_status($id) !== 'publish') return new WP_Error('wk_missing', 'غير موجود', ['status' => 404]);
            if (!wk_rate_ok('like', 30, MINUTE_IN_SECONDS)) return new WP_Error('wk_rate', 'محاولات كثيرة', ['status' => 429]);
            // الخادم يتذكّر ما أعجب به كل زائر (بعنوانه، 30 يومًا): إعجاب واحد لكل فيديو، ولا يُنقص إلا إعجابه هو.
            // فلا يستطيع أحد تضخيم الإعجابات أو محوها بإرسال الطلب مرارًا. (أهل بيت واحد يشتركون في العنوان نفسه.)
            $lk = 'wk_lk_' . md5(wk_client_ip_key());
            $mine = get_transient($lk);
            $mine = is_array($mine) ? $mine : [];
            $up = (int) $r['delta'] > 0;
            $has = in_array($id, $mine, true);
            if ($up !== $has) {
                wk_meta_add($id, 'wk_likes', $up ? 1 : -1);
                $mine = $up ? array_slice(array_merge([$id], $mine), 0, 300) : array_values(array_diff($mine, [$id]));
                set_transient($lk, $mine, 30 * DAY_IN_SECONDS);
            }
            return ['likes' => (int) get_post_meta($id, 'wk_likes', true)];
        },
    ]);

    register_rest_route('wk/v1', '/report', [
        'methods' => 'POST', 'permission_callback' => '__return_true',
        'args' => $id_arg + [
            'reason' => ['required' => true, 'type' => 'string', 'maxLength' => 80],
            'note'   => ['type' => 'string', 'maxLength' => 500, 'default' => ''],
        ],
        'callback' => function (WP_REST_Request $r) {
            $id = (int) $r['id'];
            if (get_post_type($id) !== 'wk_video' || get_post_status($id) !== 'publish') return new WP_Error('wk_missing', 'غير موجود', ['status' => 404]);
            if (!wk_rate_ok('report', 5, 10 * MINUTE_IN_SECONDS)) return new WP_Error('wk_rate', 'محاولات كثيرة، حاول لاحقًا', ['status' => 429]);
            $reason = sanitize_text_field($r['reason']);
            if ($reason === '') return new WP_Error('wk_bad', 'اختر سبب البلاغ', ['status' => 400]);
            // 3.8.2: حد عام لكل الزوار معًا (60 بلاغًا في كل ساعة)، فلا يُغرَق قسم البلاغات حتى من عناوين كثيرة.
            $hk = 'wk_reports_' . gmdate('YmdH');
            $all = (int) get_transient($hk);
            if ($all >= 60) return new WP_Error('wk_rate', 'البلاغات كثيرة الآن، حاول بعد قليل', ['status' => 429]);
            set_transient($hk, $all + 1, 2 * HOUR_IN_SECONDS);
            $pid = wp_insert_post([
                'post_type' => 'wk_report', 'post_status' => 'publish',
                'post_title' => wp_trim_words(get_the_title($id), 12) . ' — ' . $reason,
            ]);
            if (!$pid || is_wp_error($pid)) return new WP_Error('wk_fail', 'تعذّر حفظ البلاغ', ['status' => 500]);
            update_post_meta($pid, 'wk_video', $id);
            update_post_meta($pid, 'wk_reason', $reason);
            update_post_meta($pid, 'wk_note', sanitize_textarea_field($r['note']));
            return ['ok' => true];
        },
    ]);

    register_rest_route('wk/v1', '/notices', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'callback' => function () {
            $out = wk_notices_for_visitor();
            $res = rest_ensure_response($out);
            $res->header('Cache-Control', is_user_logged_in() ? 'private, no-store' : 'public, max-age=600'); // المتصفح يسأل مرة كل 10 دقائق لا مع كل صفحة
            return $res;
        },
    ]);

    // تبويب «الجديد» في الرئيسية: أحدث 60 فيديو و20 مقطعًا قصيرًا، مخزّنة 5 دقائق.
    register_rest_route('wk/v1', '/latest', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'callback' => function () {
            $data = get_transient('wk_latest');
            if (!is_array($data)) {
                $pack = function (bool $short, int $n) {
                    $q = wk_query(['posts_per_page' => $n, 'orderby' => 'date', 'order' => 'DESC'], $short);
                    return array_map('wk_rest_card', $q->posts);
                };
                $data = ['videos' => $pack(false, 60), 'shorts' => $pack(true, 20)];
                set_transient('wk_latest', $data, 5 * MINUTE_IN_SECONDS);
            }
            return wk_rest_cached($data, 300);
        },
    ]);

    register_rest_route('wk/v1', '/category', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'args' => ['id' => ['required' => true, 'type' => 'integer', 'minimum' => 1]],
        'callback' => function (WP_REST_Request $r) {
            // تصنيف غير موجود: لا ننشئ له سجلًا مخزّنًا (كي لا يُغرَق جدول الخيارات بأرقام عشوائية).
            $term = get_term((int) $r['id'], 'wk_category');
            if (!$term || is_wp_error($term)) return new WP_Error('wk_missing', 'غير موجود', ['status' => 404]);
            $tkey = 'wk_cat_' . (int) $r['id'];
            $ids = get_transient($tkey);
            if (!is_array($ids)) {
                $ids = wk_query(['posts_per_page' => 200, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'wk_category', 'terms' => (int) $r['id']]]])->posts;
                set_transient($tkey, $ids, 10 * MINUTE_IN_SECONDS);
            }
            shuffle($ids);
            _prime_post_caches($ids, true, true);
            return wk_rest_cached(array_map('wk_rest_card', $ids), 120);
        },
    ]);

    // صفحة المقاطع القصيرة: شرائح معرّفات معيّنة (يختارها المتصفح عشوائيًا من القائمة) بنفس شكل الصفحة، حتى 12 في الطلب.
    register_rest_route('wk/v1', '/shorts', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'args' => ['ids' => ['required' => true, 'type' => 'string', 'maxLength' => 200]],
        'callback' => function (WP_REST_Request $r) {
            $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $r['ids']))))), 0, 12);
            _prime_post_caches($ids, true, true);
            $out = [];
            foreach ($ids as $id) {
                if (get_post_type($id) !== 'wk_video' || get_post_status($id) !== 'publish') continue;
                $out[] = ['id' => $id, 'html' => wk_short_html(wk_video($id))];
            }
            return wk_rest_cached($out, 300);
        },
    ]);

    register_rest_route('wk/v1', '/videos', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'args' => ['ids' => ['required' => true, 'type' => 'string', 'maxLength' => 2000]],
        'callback' => function (WP_REST_Request $r) {
            $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', (string) $r['ids'])))), 0, 100);
            _prime_post_caches($ids, true, true);
            $out = [];
            foreach ($ids as $id) {
                if (get_post_type($id) !== 'wk_video' || get_post_status($id) !== 'publish') continue;
                $out[] = wk_rest_card($id);
            }
            return wk_rest_cached($out, 300);
        },
    ]);
});

/** بطاقة فيديو بصيغة الواجهة (تُرسم في المتصفح). */
function wk_rest_card($p): array {
    $v = wk_video($p);
    return ['id' => $v['id'], 'title' => $v['title'], 'url' => $v['url'], 'thumb' => $v['thumb'], 'duration' => $v['duration'], 'views' => wk_views_label($v['views']),
        'viewsN' => (int) $v['views'], 'likes' => (int) $v['likes'], 'time' => (int) $v['time'], 'series' => $v['series'] ? $v['series']->name : '', 'seriesCover' => $v['series'] ? wk_term_cover($v['series']) : ''];
}

/** رد قابل للتخزين في المتصفح وأي تخزين وسيط (للزوار فقط؛ المسجّلون بلا تخزين). */
function wk_rest_cached($data, int $seconds): WP_REST_Response {
    $res = rest_ensure_response($data);
    $res->header('Cache-Control', is_user_logged_in() ? 'private, no-store' : 'public, max-age=' . $seconds);
    return $res;
}

/** إشعارات الزائر الحالي حسب فئته (الكل + زوار/أعضاء + مشرفون)، مخزّنة لكل فئة حتى يتغيّر إشعار. */
function wk_notices_for_visitor(): array {
    $aud = ['all', is_user_logged_in() ? 'viewers' : 'guests'];
    if (current_user_can('manage_options')) $aud[] = 'admins';
    $key = 'wk_notices_' . implode('_', $aud);
    $out = get_transient($key);
    if (is_array($out)) return $out;
    $posts = get_posts([
        'post_type' => 'wk_notice', 'post_status' => 'publish', 'numberposts' => wk_setting('site', 'noticeCount', 5),
        'meta_query' => [['key' => 'wk_audience', 'value' => $aud, 'compare' => 'IN']],
    ]);
    $out = array_map(fn($p) => [
        'id' => $p->ID,
        'title' => get_the_title($p),
        'body' => wp_trim_words(wp_strip_all_tags($p->post_content), 80),
        'link' => esc_url_raw((string) get_post_meta($p->ID, 'wk_link', true)),
        'at' => (int) get_post_time('U', true, $p) * 1000,
    ], $posts);
    set_transient($key, $out, HOUR_IN_SECONDS);
    return $out;
}
function wk_notices_flush(): void { foreach (['all_guests', 'all_viewers', 'all_viewers_admins', 'all_guests_admins'] as $k) delete_transient('wk_notices_' . $k); }
add_action('save_post_wk_notice', 'wk_notices_flush');
add_action('before_delete_post', function ($id) { if (get_post_type($id) === 'wk_notice') wk_notices_flush(); });
add_action('updated_post_meta', function ($m, $id, $key) { if ($key === 'wk_audience' || $key === 'wk_link') wk_notices_flush(); }, 10, 3);
add_action('added_post_meta', function ($m, $id, $key) { if ($key === 'wk_audience' || $key === 'wk_link') wk_notices_flush(); }, 10, 3);

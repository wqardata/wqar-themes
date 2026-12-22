<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {
    add_submenu_page('wk-settings', 'الاستيراد من الموقع القديم', 'الاستيراد', 'manage_options', 'wk-import', 'wk_import_page');
});

function wk_import_page(): void {
    if (!current_user_can('manage_options')) return;
    $state = get_option('wk_import_state', []);
    ?>
    <div class="wkl-import">
        <div class="wkl-card">
            <h2>1. صدّر البيانات من الموقع القديم</h2>
            <p>شغّل سكربت <code>tools/export-to-wordpress.mjs</code> (موجود داخل مجلد القالب) من مجلد مشروع wqar.kids على جهازك:</p>
            <pre dir="ltr">DATABASE_URL="postgres://…" node export-to-wordpress.mjs</pre>
            <p>أو إن كانت بياناتك على Firestore:</p>
            <pre dir="ltr">FIREBASE_PROJECT_ID=… FIREBASE_API_KEY=… node export-to-wordpress.mjs</pre>
            <p>الناتج ملف واحد اسمه <code>wk-export.json</code>.</p>
        </div>
        <div class="wkl-card">
            <h2>2. ارفع الملف وابدأ الاستيراد</h2>
            <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('wk_import_upload'); ?>
                <input type="hidden" name="action" value="wk_import_upload">
                <p><input type="file" name="wk_file" accept=".json,application/json" required></p>
                <p><label><input type="checkbox" name="wk_settings" value="1" checked> استيراد الإعدادات أيضًا (الأذان والأذكار والإذاعة والألوان واسم الموقع)</label></p>
                <p><button type="submit" class="wkl-btn wkl-btn--primary">رفع الملف</button></p>
                <p class="wkl-desc">الحد الأقصى للرفع على خادمك: <?php echo esc_html(size_format(wp_max_upload_size())); ?>. إن كان الملف أكبر فأعد التصدير بخيار <code>--no-thumbs</code>.</p>
            </form>
        </div>
        <?php if (!empty($state['ready'])) : ?>
        <div class="wkl-card" id="wk-import" data-nonce="<?php echo esc_attr(wp_create_nonce('wk_import_step')); ?>" data-done="<?php echo !empty($state['done']) || ($state['phase'] ?? 'terms') === 'terms' ? '1' : '0'; ?>">
            <h2>3. الاستيراد</h2>
            <p>في الملف: <?php echo esc_html(sprintf('%s فيديو، %s مجموعة، %s تصنيف، %s إشعار.', number_format_i18n($state['counts']['videos']), number_format_i18n($state['counts']['series']), number_format_i18n($state['counts']['categories']), number_format_i18n($state['counts']['notifications']))); ?></p>
            <p>يمكن تكرار الاستيراد بأمان: الفيديو الموجود يُحدَّث ولا يتكرر.</p>
            <progress max="100" value="<?php echo esc_attr((int) ($state['progress'] ?? 0)); ?>" style="width:100%"></progress>
            <p class="wk-import__status"><?php echo esc_html($state['message'] ?? 'جاهز.'); ?></p>
            <p><button type="button" class="wkl-btn wkl-btn--primary" data-wk-import-start><?php echo !empty($state['done']) ? 'إعادة الاستيراد' : 'ابدأ الاستيراد'; ?></button></p>
        </div>
        <?php endif; ?>
    </div>
    <?php
}

add_action('admin_post_wk_import_upload', function () {
    if (!current_user_can('manage_options')) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_import_upload');
    if (empty($_FILES['wk_file']['tmp_name']) || !is_uploaded_file($_FILES['wk_file']['tmp_name'])) wp_die('لم يُرفع ملف.');
    $raw = file_get_contents($_FILES['wk_file']['tmp_name']);
    $data = json_decode((string) $raw, true);
    if (!is_array($data) || ($data['version'] ?? 0) !== 1 || !isset($data['videos'])) wp_die('الملف ليس تصديرًا صالحًا من سكربت export-to-wordpress.');
    $dir = wk_import_dir();
    // الصور تُكتب ملفات منفصلة كي لا تُحمَّل كلها في كل خطوة.
    $thumbDir = $dir . '/thumbs';
    wp_mkdir_p($thumbDir);
    if (!is_file($thumbDir . '/index.php')) @file_put_contents($thumbDir . '/index.php', '<?php // silence');
    foreach ((array) ($data['thumbs'] ?? []) as $id => $b64) {
        if (!preg_match('/^[A-Za-z0-9_-]{4,64}$/', (string) $id) || !is_string($b64) || !preg_match('#^/9j/[A-Za-z0-9+/]+={0,2}$#', $b64)) continue;
        file_put_contents($thumbDir . '/' . $id . '.jpg', base64_decode($b64));
    }
    unset($data['thumbs']);
    file_put_contents($dir . '/data.json', wp_json_encode($data));
    update_option('wk_import_state', [
        'ready' => true, 'done' => false, 'phase' => 'terms', 'offset' => 0, 'progress' => 0,
        'withSettings' => !empty($_POST['wk_settings']),
        'counts' => ['videos' => count($data['videos']), 'series' => count($data['series'] ?? []), 'categories' => count($data['categories'] ?? []), 'notifications' => count($data['notifications'] ?? [])],
        'message' => 'رُفع الملف. اضغط «ابدأ الاستيراد».',
    ], false);
    wp_safe_redirect(wk_return_to(admin_url('admin.php?page=wk-import')));
    exit;
});

/** يرفع صورة JPEG من مجلد الاستيراد إلى مكتبة الوسائط ويعيد معرّفها (أو 0). */
function wk_import_thumb(string $legacy, int $parent = 0): int {
    $file = wk_import_dir() . '/thumbs/' . $legacy . '.jpg';
    if (!is_file($file)) return 0;
    $existing = get_posts(['post_type' => 'attachment', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'wk_legacy_thumb', 'meta_value' => $legacy]);
    if ($existing) return (int) $existing[0];
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $tmp = wp_tempnam($legacy . '.jpg');
    copy($file, $tmp);
    $id = media_handle_sideload(['name' => 'thumb-' . $legacy . '.jpg', 'tmp_name' => $tmp], $parent);
    if (is_wp_error($id)) { @unlink($tmp); return 0; }
    update_post_meta($id, 'wk_legacy_thumb', $legacy);
    return (int) $id;
}

function wk_import_term(string $tax, array $t): int {
    $legacy = (string) ($t['id'] ?? '');
    $name = trim((string) ($t['name'] ?? '')) ?: 'بلا اسم';
    $found = get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'number' => 1, 'fields' => 'ids', 'meta_key' => 'wk_legacy_id', 'meta_value' => $legacy]);
    if ($found && !is_wp_error($found)) {
        $id = (int) $found[0];
        wp_update_term($id, $tax, ['name' => $name, 'slug' => strtolower($legacy)]);
    } else {
        $r = wp_insert_term($name, $tax, ['slug' => strtolower($legacy)]);
        if (is_wp_error($r)) {
            // الاسم مستعمل: نضيف المعرّف للمُعرّف اللطيف.
            $r = wp_insert_term($name . ' (' . $legacy . ')', $tax, ['slug' => sanitize_title($name . '-' . $legacy)]);
            if (is_wp_error($r)) return 0;
        }
        $id = (int) $r['term_id'];
        update_term_meta($id, 'wk_legacy_id', $legacy);
    }
    $cover = (string) ($t['coverImage'] ?? '');
    if (preg_match('#^https://#', $cover)) update_term_meta($id, 'wk_cover_image', esc_url_raw($cover));
    elseif ($cover !== '' && ($att = wk_import_thumb($legacy))) update_term_meta($id, 'wk_cover_image', esc_url_raw((string) wp_get_attachment_image_url($att, 'medium_large')));
    if (!empty($t['coverVideoId'])) update_term_meta($id, 'wk_cover_video_legacy', sanitize_text_field($t['coverVideoId']));
    return $id;
}

function wk_import_video(array $v, array $termMap): void {
    $legacy = (string) ($v['id'] ?? '');
    if ($legacy === '' || !empty($v['clip'])) return; // المقاطع القديمة المقتطعة كانت مخفية أصلًا.
    $found = get_posts(['post_type' => 'wk_video', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'wk_legacy_id', 'meta_value' => $legacy]);
    $date = !empty($v['createdAt']) ? gmdate('Y-m-d H:i:s', (int) ($v['createdAt'] / 1000)) : current_time('mysql', true);
    $post = [
        'post_type' => 'wk_video',
        'post_title' => wp_strip_all_tags((string) ($v['title'] ?? '')) ?: 'بلا عنوان',
        'post_content' => wp_kses_post(wpautop((string) ($v['description'] ?? ''))),
        'post_status' => !empty($v['hidden']) ? 'draft' : 'publish',
        'post_name' => strtolower($legacy),
        'post_date_gmt' => $date,
        'post_date' => get_date_from_gmt($date),
    ];
    if ($found) { $post['ID'] = (int) $found[0]; $id = wp_update_post($post, true); }
    else $id = wp_insert_post($post, true);
    if (is_wp_error($id) || !$id) return;
    update_post_meta($id, 'wk_legacy_id', $legacy);
    update_post_meta($id, 'wk_drive_id', wk_parse_drive((string) ($v['driveId'] ?? '')));
    update_post_meta($id, 'wk_youtube_id', wk_parse_youtube((string) ($v['youtubeId'] ?? '')));
    foreach (['duration' => 'wk_duration', 'season' => 'wk_season', 'episode' => 'wk_episode', 'seriesOrder' => 'wk_series_order'] as $k => $meta) {
        isset($v[$k]) && $v[$k] !== null ? update_post_meta($id, $meta, (int) $v[$k]) : delete_post_meta($id, $meta);
    }
    update_post_meta($id, 'wk_views', max(0, (int) ($v['views'] ?? 0)));
    update_post_meta($id, 'wk_likes', max(0, (int) ($v['likes'] ?? 0)));
    !empty($v['isShort']) ? update_post_meta($id, 'wk_is_short', 1) : delete_post_meta($id, 'wk_is_short');

    $s = $termMap['series'][$v['seriesId'] ?? ''] ?? 0;
    wp_set_object_terms($id, $s ? [$s] : [], 'wk_series');
    $c = $termMap['categories'][$v['categoryId'] ?? ''] ?? 0;
    wp_set_object_terms($id, $c ? [$c] : [], 'wk_category');

    $thumb = (string) ($v['thumbnail'] ?? '');
    if (!has_post_thumbnail($id) && ($att = wk_import_thumb($legacy, $id))) set_post_thumbnail($id, $att);
    elseif (preg_match('#^https://#', $thumb) && !str_contains($thumb, '/api/thumb/')) update_post_meta($id, 'wk_thumb_url', esc_url_raw($thumb));
}

/** إعدادات الموقع القديم (settings/site) ← إعدادات القالب. */
function wk_import_settings(array $old): void {
    $cur = wk_settings();
    foreach (['adhan', 'adhkar', 'radio', 'display', 'watchPage', 'install'] as $k) if (!empty($old[$k]) && is_array($old[$k])) $cur[$k] = $old[$k];
    // روابط الصوت النسبية القديمة (/audio/…) تشير الآن إلى ملفات القالب.
    foreach (['audioUrl' => 'takbeer.mp3', 'fajrAudioUrl' => 'fajr.mp3'] as $k => $file) {
        if (isset($cur['adhan'][$k]) && preg_match('#^/audio/#', (string) $cur['adhan'][$k])) $cur['adhan'][$k] = WK_URI . '/assets/audio/' . basename((string) $cur['adhan'][$k]);
    }
    if (!empty($old['siteDescription'])) $cur['site']['description'] = $old['siteDescription'];
    foreach (['logoHeight', 'showName', 'brandColor', 'brandColorDark', 'brandSize', 'brandFont', 'watchButtons'] as $k) if (array_key_exists($k, $old)) $cur['site'][$k] = $old[$k];
    if (!empty($old['logo'])) wk_import_logo((string) $old['logo']);
    if (!empty($old['contactEmail'])) $cur['site']['contactEmail'] = $old['contactEmail'];
    $cur['site'] = wk_import_splash($cur['site'] ?? [], $old);
    if (isset($old['autoplay'])) $cur['site']['autoplay'] = (bool) $old['autoplay'];
    if (!empty($old['noticeCount'])) $cur['site']['noticeCount'] = (int) $old['noticeCount'];
    if (!empty($old['supportLinks']) && is_array($old['supportLinks'])) {
        $cur['site']['supportLinks'] = array_map(fn($l) => ['label' => $l['label'] ?? '', 'url' => $l['href'] ?? ($l['url'] ?? '')], $old['supportLinks']);
    }
    if (!empty($old['theme']['light']) || !empty($old['theme']['dark'])) {
        foreach (['light', 'dark'] as $m) foreach ((array) ($old['theme'][$m] ?? []) as $k => $c) if ($c) $cur['site']['colors'][$m][$k] = $c;
    }
    update_option('wk_settings', wk_clean_settings($cur));
    if (!empty($old['siteName'])) update_option('blogname', sanitize_text_field($old['siteName']));
    if (!empty($old['siteDescription'])) update_option('blogdescription', sanitize_text_field(wp_trim_words($old['siteDescription'], 20)));
}

add_action('wp_ajax_wk_import_step', function () {
    if (!current_user_can('manage_options')) wp_send_json_error('غير مصرّح', 403);
    check_ajax_referer('wk_import_step');
    @set_time_limit(120);
    $st = get_option('wk_import_state', []);
    if (empty($st['ready'])) wp_send_json_error('ارفع الملف أولًا.');
    if (!empty($_POST['restart'])) { $st['phase'] = 'terms'; $st['offset'] = 0; $st['done'] = false; }
    $dataFile = wk_import_dir() . '/data.json';
    if (!is_file($dataFile)) wp_send_json_error('ملف الاستيراد غير موجود (يُحذف بعد انتهاء الاستيراد). ارفعه من جديد.');
    $data = json_decode((string) file_get_contents($dataFile), true);
    $termMap = get_option('wk_import_terms', ['series' => [], 'categories' => []]);
    $batch = 15;

    switch ($st['phase']) {
        case 'terms':
            $termMap = ['series' => [], 'categories' => []];
            foreach ((array) ($data['categories'] ?? []) as $t) $termMap['categories'][$t['id']] = wk_import_term('wk_category', $t);
            foreach ((array) ($data['series'] ?? []) as $t) $termMap['series'][$t['id']] = wk_import_term('wk_series', $t);
            update_option('wk_import_terms', $termMap, false);
            $st['phase'] = 'videos'; $st['offset'] = 0;
            $st['message'] = 'استُورِدت المجموعات والتصنيفات. جارٍ استيراد الفيديوهات…';
            break;
        case 'videos':
            $list = (array) $data['videos'];
            foreach (array_slice($list, $st['offset'], $batch) as $v) wk_import_video((array) $v, $termMap);
            $st['offset'] += $batch;
            $st['message'] = sprintf('الفيديوهات: %s من %s', number_format_i18n(min($st['offset'], count($list))), number_format_i18n(count($list)));
            if ($st['offset'] >= count($list)) { $st['phase'] = 'covers'; $st['offset'] = 0; }
            break;
        case 'covers':
            // فيديو الغلاف المختار لكل مجموعة: المعرّف القديم ← المنشور الجديد.
            foreach (['wk_series', 'wk_category'] as $tax) {
                foreach (get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'meta_key' => 'wk_cover_video_legacy']) as $t) {
                    $legacy = get_term_meta($t->term_id, 'wk_cover_video_legacy', true);
                    $p = get_posts(['post_type' => 'wk_video', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'wk_legacy_id', 'meta_value' => $legacy]);
                    if ($p) update_term_meta($t->term_id, 'wk_cover_video', (int) $p[0]);
                }
            }
            $st['phase'] = 'notices';
            $st['message'] = 'جارٍ استيراد الإشعارات…';
            break;
        case 'notices':
            foreach ((array) ($data['notifications'] ?? []) as $n) {
                $legacy = (string) ($n['id'] ?? '');
                if ($legacy === '' || get_posts(['post_type' => 'wk_notice', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'wk_legacy_id', 'meta_value' => $legacy])) continue;
                $date = !empty($n['at']) ? gmdate('Y-m-d H:i:s', (int) ($n['at'] / 1000)) : current_time('mysql', true);
                $id = wp_insert_post(['post_type' => 'wk_notice', 'post_status' => 'publish', 'post_title' => sanitize_text_field($n['title'] ?? ''), 'post_content' => sanitize_textarea_field($n['body'] ?? ''), 'post_date_gmt' => $date, 'post_date' => get_date_from_gmt($date)]);
                if (!$id || is_wp_error($id)) continue;
                update_post_meta($id, 'wk_legacy_id', $legacy);
                update_post_meta($id, 'wk_audience', array_key_exists($n['audience'] ?? '', wk_audiences()) ? $n['audience'] : 'all');
                update_post_meta($id, 'wk_link', esc_url_raw($n['link'] ?? ''));
            }
            $st['phase'] = 'settings';
            $st['message'] = 'جارٍ استيراد الإعدادات…';
            break;
        case 'settings':
            if (!empty($st['withSettings']) && !empty($data['settings']) && is_array($data['settings'])) wk_import_settings($data['settings']);
            $st['phase'] = 'finished';
            $st['done'] = true;
            flush_rewrite_rules();
            $cleanupAfter = true; // 3.8.2: يُحذف مجلد الاستيراد بعد حفظ الحالة أدناه
            $st['message'] = 'اكتمل الاستيراد. روابط الموقع القديم (/v/… و/series/…) تُحوَّل تلقائيًا إلى الروابط الجديدة.';
            break;
    }
    $total = max(1, $st['counts']['videos']);
    $order = ['terms' => 2, 'videos' => 2 + 90 * min(1, $st['offset'] / $total), 'covers' => 93, 'notices' => 95, 'settings' => 98, 'finished' => 100];
    $st['progress'] = (int) round($order[$st['phase']] ?? 0);
    update_option('wk_import_state', $st, false);
    if (!empty($cleanupAfter)) wk_import_cleanup(true); // لا تبقى بيانات الموقع القديم على الخادم بعد الاستيراد
    wp_send_json_success(['progress' => $st['progress'], 'message' => $st['message'], 'done' => $st['phase'] === 'finished']);
});

/**
 * شاشة الشعار من إعدادات الموقع القديم (splash و splashCfg). صورتها هناك data:image داخل الإعدادات،
 * فتُحفظ ملفًا في مكتبة الوسائط ويُستعمل رابطها.
 */
function wk_import_splash(array $site, array $old): array {
    if (array_key_exists('splash', $old)) $site['splash'] = $old['splash'] !== false;
    if (!empty($old['splashCfg']) && is_array($old['splashCfg'])) {
        $c = $old['splashCfg'];
        $site['splashCfg'] = $site['splashCfg'] ?? [];
        foreach (['size', 'anim', 'motion', 'out', 'duration', 'bg', 'showName'] as $k) if (array_key_exists($k, $c)) $site['splashCfg'][$k] = $c[$k];
        if (!empty($c['image']) && is_string($c['image'])) {
            $att = wk_import_image_data($c['image'], 'splash', 'شاشة الشعار');
            if ($att) $site['splashCfg']['imageUrl'] = (string) wp_get_attachment_image_url($att, 'full');
        }
    }
    return $site;
}

/** يحفظ صورة data:image/…;base64 في مكتبة الوسائط (مرة واحدة لكل صورة) ويعيد معرّفها، أو 0. */
function wk_import_image_data(string $data, string $name, string $title): int {
    if (!preg_match('#^data:image/(png|webp|jpeg);base64,([A-Za-z0-9+/=]+)$#', $data, $m)) return 0;
    $hash = md5($m[2]);
    $existing = get_posts(['post_type' => 'attachment', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'wk_logo_hash', 'meta_value' => $hash]);
    if ($existing) return (int) $existing[0];
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $tmp = wp_tempnam($name . '.' . $ext);
    file_put_contents($tmp, base64_decode($m[2]));
    $id = media_handle_sideload(['name' => $name . '.' . $ext, 'tmp_name' => $tmp], 0, $title);
    if (is_wp_error($id)) { @unlink($tmp); return 0; }
    update_post_meta($id, 'wk_logo_hash', $hash);
    return (int) $id;
}

/** الشعار القديم كان صورة data:image/…;base64 داخل الإعدادات: يُحفظ ملفًا في مكتبة الوسائط ويصبح شعار الموقع. */
function wk_import_logo(string $data): int {
    if (!preg_match('#^data:image/(png|webp|jpeg);base64,([A-Za-z0-9+/=]+)$#', $data, $m)) return 0;
    $hash = md5($m[2]);
    $existing = get_posts(['post_type' => 'attachment', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'wk_logo_hash', 'meta_value' => $hash]);
    if ($existing) { set_theme_mod('custom_logo', (int) $existing[0]); return (int) $existing[0]; }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $tmp = wp_tempnam('logo.' . $ext);
    file_put_contents($tmp, base64_decode($m[2]));
    $id = media_handle_sideload(['name' => 'logo.' . $ext, 'tmp_name' => $tmp], 0, 'شعار الموقع');
    if (is_wp_error($id)) { @unlink($tmp); return 0; }
    update_post_meta($id, 'wk_logo_hash', $hash);
    set_theme_mod('custom_logo', (int) $id);
    return (int) $id;
}

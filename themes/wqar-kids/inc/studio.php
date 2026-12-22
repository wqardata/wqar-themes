<?php
if (!defined('ABSPATH')) exit;

/**
 * «استوديو الفيديو»: محرر عصري بديل لمحرر ووردبريس. يُلصق الرابط فيُجلب العنوان والصورة والمدة تلقائيًا
 * (نفس منطق /api/drive-info وoEmbed في الموقع القديم)، مع معاينة حية وشبكة لكل الفيديوهات.
 */

add_action('admin_menu', function () {
    add_menu_page('استوديو الفيديو', 'استوديو الفيديو', 'edit_posts', 'wk-studio', 'wk_studio_page', 'dashicons-video-alt2', 2.5);
});

/** «إضافة فيديو» و«تعديل» في ووردبريس يفتحان الاستوديو (المحرر الكلاسيكي يبقى متاحًا بـ &classic=1). */
add_action('load-post-new.php', function () {
    if (($_GET['post_type'] ?? '') === 'wk_video') { wp_safe_redirect(wk_lwha_url('studio') . '#new'); exit; }
});
add_action('load-post.php', function () {
    $id = absint($_GET['post'] ?? 0);
    if ($id && get_post_type($id) === 'wk_video' && ($_GET['action'] ?? '') === 'edit' && empty($_GET['classic'])) {
        wp_safe_redirect(wk_lwha_url('studio') . '#edit-' . $id); exit;
    }
});

add_action('admin_enqueue_scripts', 'wk_studio_assets');
function wk_studio_assets($hook): void {
    if ($hook !== 'toplevel_page_wk-studio') return;
    wp_enqueue_media();
    wp_enqueue_style('wk-fonts', WK_URI . '/assets/fonts.css', [], WK_VERSION);
    wp_enqueue_style('wk-studio', WK_URI . '/assets/studio.css', [], WK_VERSION);
    wp_enqueue_script('wk-studio', WK_URI . '/assets/js/studio.js', [], WK_VERSION, true);
    $names = fn($tax) => array_map(fn($t) => ['id' => $t->term_id, 'name' => $t->name, 'count' => $t->count], get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'name']) ?: []);
    $colors = wk_setting('site', 'colors', []);
    wp_localize_script('wk-studio', 'WKS', [
        'ajax' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wk_studio'),
        'series' => $names('wk_series'),
        'categories' => $names('wk_category'),
        'accent' => $colors['light']['accent'] ?? '#087a68',
        'driveKey' => wk_setting('site', 'driveApiKey', ''),
        'fallbackThumb' => WK_URI . '/assets/images/og-default.png',
    ]);
}

function wk_studio_page(): void {
    echo '<div id="wk-studio" class="wks" dir="rtl"><noscript>يحتاج الاستوديو إلى JavaScript.</noscript></div>';
}

/* ───────── جلب بيانات الرابط ───────── */

/** يحذف امتداد ملف الفيديو من اسمه: «حلقة 1.mp4» → «حلقة 1». */
function wk_strip_ext(string $name): string {
    return trim(preg_replace('/\.(mp4|mkv|mov|avi|webm|m4v|wmv|flv|mpg|mpeg|3gp)$/i', '', $name));
}

function wk_fetch_youtube(string $id): array {
    $out = ['source' => 'youtube', 'id' => $id, 'title' => '', 'thumb' => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg', 'duration' => 0, 'warning' => ''];
    $r = wp_remote_get('https://www.youtube.com/oembed?format=json&url=' . rawurlencode('https://www.youtube.com/watch?v=' . $id), ['timeout' => 8]);
    if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) {
        $j = json_decode(wp_remote_retrieve_body($r), true);
        $out['title'] = trim((string) ($j['title'] ?? ''));
    } else {
        $out['warning'] = 'تعذّر جلب العنوان من يوتيوب؛ قد يكون الفيديو خاصًا. اكتبه يدويًا.';
    }
    // المدة يقرؤها متصفح المشرف من مشغّل يوتيوب نفسه (لا نحمّل صفحة الفيديو على الخادم).
    return $out;
}

function wk_fetch_drive(string $id): array {
    $out = ['source' => 'drive', 'id' => $id, 'title' => '', 'thumb' => 'https://drive.google.com/thumbnail?id=' . $id . '&sz=w640', 'duration' => 0, 'warning' => ''];
    $key = wk_drive_server_key();
    if ($key) {
        $r = wp_remote_get('https://www.googleapis.com/drive/v3/files/' . rawurlencode($id) . '?fields=name,videoMediaMetadata(durationMillis)&supportsAllDrives=true&key=' . rawurlencode($key), ['timeout' => 8]);
        $code = is_wp_error($r) ? 0 : wp_remote_retrieve_response_code($r);
        if ($code === 200) {
            $j = json_decode(wp_remote_retrieve_body($r), true);
            $out['title'] = wk_strip_ext((string) ($j['name'] ?? ''));
            $ms = (int) ($j['videoMediaMetadata']['durationMillis'] ?? 0);
            if ($ms > 0) $out['duration'] = (int) round($ms / 1000);
            return $out;
        }
        if ($code === 403 || $code === 404) { $out['warning'] = 'الملف غير متاح. اضبط مشاركته على «أي شخص لديه الرابط – مشاهد».'; return $out; }
    }
    // بلا مفتاح: اسم الملف من صفحته العامة، والمدة يقرؤها المتصفح من الملف نفسه.
    $r = wp_remote_get('https://drive.google.com/file/d/' . rawurlencode($id) . '/view', ['timeout' => 8, 'redirection' => 3, 'headers' => ['Accept-Language' => 'ar,en;q=0.8', 'User-Agent' => 'Mozilla/5.0 (compatible; WqarKids/1.0)']]);
    if (is_wp_error($r)) { $out['warning'] = 'تعذّر الوصول إلى درايف. اكتب العنوان يدويًا.'; return $out; }
    $html = wp_remote_retrieve_body($r);
    if (preg_match('/<meta property="og:title" content="([^"]*)"/i', $html, $m) || preg_match('/<title>([^<]*)<\/title>/i', $html, $m)) {
        $name = trim(preg_replace('/\s*-\s*Google (Drive|درايف)\s*$/iu', '', html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')));
        if ($name !== '' && !preg_match('/^(Google Drive|Sign in|Error 404|Meet Google Drive)/i', $name)) $out['title'] = wk_strip_ext($name);
    }
    if ($out['title'] === '') $out['warning'] = 'لم نستطع قراءة اسم الملف. تأكد أن مشاركته «أي شخص لديه الرابط – مشاهد»، أو اكتب العنوان يدويًا.';
    return $out;
}

/* ───────── أدوات مشتركة ───────── */

function wk_studio_check(): void {
    check_ajax_referer('wk_studio');
    if (!current_user_can('edit_posts')) wp_send_json_error('غير مصرّح', 403);
}

function wk_studio_item(int $id): array {
    $v = wk_video($id);
    $p = get_post($id);
    return [
        'id' => $id,
        'title' => $p->post_title,
        'url' => $v['youtubeId'] ? 'https://youtu.be/' . $v['youtubeId'] : ($v['driveId'] ? 'https://drive.google.com/file/d/' . $v['driveId'] . '/view' : ''),
        'source' => $v['youtubeId'] ? 'youtube' : ($v['driveId'] ? 'drive' : ''),
        'thumb' => $v['thumb'],
        'thumbId' => (int) get_post_thumbnail_id($id),
        'duration' => $v['duration'],
        'views' => $v['views'],
        'series' => $v['series'] ? $v['series']->name : '',
        'category' => $v['category'] ? $v['category']->name : '',
        'season' => $v['season'] === '' ? '' : (int) $v['season'],
        'episode' => $v['episode'] === '' ? '' : (int) $v['episode'],
        'order' => get_post_meta($id, 'wk_series_order', true),
        'isShort' => $v['isShort'],
        'description' => wp_strip_all_tags((string) $p->post_content),
        'status' => $p->post_status,
        'link' => get_permalink($id),
        'date' => get_the_date('Y-m-d', $id),
    ];
}

/** يجد مصطلحًا بالاسم أو ينشئه (لمن يملك إدارة التصنيفات فقط). فارغ = بلا مصطلح، -1 = جديد بلا صلاحية إنشاء. */
function wk_studio_term(string $name, string $tax): int {
    $name = trim(sanitize_text_field($name));
    if ($name === '') return 0;
    $t = get_term_by('name', $name, $tax);
    if ($t) return (int) $t->term_id;
    $tx = get_taxonomy($tax);
    if (!$tx || !current_user_can($tx->cap->edit_terms)) return -1;
    $r = wp_insert_term($name, $tax);
    return is_wp_error($r) ? 0 : (int) $r['term_id'];
}

/* ───────── نقاط AJAX ───────── */

add_action('wp_ajax_wk_studio_fetch', function () {
    wk_studio_check();
    $url = trim(sanitize_text_field(wp_unslash($_POST['url'] ?? '')));
    $yt = wk_parse_youtube($url);
    if ($yt) wp_send_json_success(wk_fetch_youtube($yt));
    $drive = wk_parse_drive($url);
    if ($drive && preg_match('#drive|docs\.google|^[A-Za-z0-9_-]{20,}$#', $url)) wp_send_json_success(wk_fetch_drive($drive));
    wp_send_json_error('الرابط ليس رابط يوتيوب أو درايف صالحًا.');
});

add_action('wp_ajax_wk_studio_list', function () {
    wk_studio_check();
    $args = [
        'post_type' => 'wk_video', 'post_status' => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page' => 40, 'paged' => max(1, absint($_POST['page'] ?? 1)), 'orderby' => 'date', 'order' => 'DESC',
    ];
    $s = trim(sanitize_text_field(wp_unslash($_POST['s'] ?? '')));
    if ($s !== '') $args['s'] = $s;
    $series = absint($_POST['series'] ?? 0);
    if ($series) $args['tax_query'] = [['taxonomy' => 'wk_series', 'terms' => $series]];
    $kind = sanitize_key($_POST['kind'] ?? '');
    if ($kind === 'shorts') $args['meta_query'] = [['key' => 'wk_is_short', 'value' => '1']];
    if ($kind === 'drafts') $args['post_status'] = ['draft', 'pending', 'private'];
    // من لا يملك تعديل فيديوهات غيره (المساهم) يرى فيديوهاته فقط، لا مسودات الآخرين.
    if (!current_user_can('edit_others_posts')) $args['author'] = get_current_user_id();
    $q = new WP_Query($args);
    wp_send_json_success(['items' => array_map('wk_studio_item', wp_list_pluck($q->posts, 'ID')), 'total' => (int) $q->found_posts, 'pages' => (int) $q->max_num_pages]);
});

add_action('wp_ajax_wk_studio_get', function () {
    wk_studio_check();
    $id = absint($_POST['id'] ?? 0);
    if (get_post_type($id) !== 'wk_video' || !current_user_can('edit_post', $id)) wp_send_json_error('الفيديو غير موجود.');
    wp_send_json_success(wk_studio_item($id));
});

/** رقم الحلقة التالي المقترح عند اختيار مجموعة. */
add_action('wp_ajax_wk_studio_next', function () {
    wk_studio_check();
    $t = get_term_by('name', sanitize_text_field(wp_unslash($_POST['series'] ?? '')), 'wk_series');
    if (!$t) wp_send_json_success(['episode' => 1, 'count' => 0]);
    $ids = get_posts(['post_type' => 'wk_video', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'wk_series', 'terms' => $t->term_id]]]);
    $max = 0;
    foreach ($ids as $i) $max = max($max, (int) get_post_meta($i, 'wk_episode', true));
    wp_send_json_success(['episode' => $max + 1, 'count' => count($ids)]);
});

/**
 * ينشئ فيديو أو يعدّله من حقول المحرر. يعيد المعرّف أو WP_Error.
 * $f: id, url, title, description, series, category, season, episode, duration, order, isShort, thumbId, status
 */
function wk_studio_apply(array $f) {
    $g = fn($k) => isset($f[$k]) ? (is_string($f[$k]) ? $f[$k] : (string) $f[$k]) : '';
    $id = absint($g('id'));
    if ($id && (get_post_type($id) !== 'wk_video' || !current_user_can('edit_post', $id))) return new WP_Error('wk', 'لا تملك صلاحية تعديل هذا الفيديو.');
    $url = trim(sanitize_text_field($g('url')));
    $yt = wk_parse_youtube($url);
    $drive = $yt ? '' : wk_parse_drive($url);
    if (!$yt && !$drive) return new WP_Error('wk', 'ضع رابط يوتيوب أو درايف صالحًا.');
    $title = trim(sanitize_text_field($g('title')));
    if ($title === '') return new WP_Error('wk', 'اكتب عنوان الفيديو.');
    $status = in_array($g('status'), ['publish', 'draft'], true) ? $g('status') : 'publish';
    if ($status === 'publish' && !current_user_can('publish_posts')) $status = 'draft';
    // المجموعة والتصنيف قبل الحفظ: اسم جديد يحتاج صلاحية إنشاء المجموعات.
    $s = is_int($f['seriesId'] ?? null) ? (int) $f['seriesId'] : wk_studio_term($g('series'), 'wk_series');
    if ($s < 0) return new WP_Error('wk', 'لا تملك صلاحية إنشاء مجموعة جديدة؛ اختر مجموعة موجودة.');
    $c = is_int($f['categoryId'] ?? null) ? (int) $f['categoryId'] : wk_studio_term($g('category'), 'wk_category');
    if ($c < 0) return new WP_Error('wk', 'لا تملك صلاحية إنشاء تصنيف جديد؛ اختر تصنيفًا موجودًا.');

    $post = ['post_type' => 'wk_video', 'post_title' => $title, 'post_content' => sanitize_textarea_field($g('description')), 'post_status' => $status];
    if ($id) { $post['ID'] = $id; $res = wp_update_post($post, true); }
    else $res = wp_insert_post($post, true);
    if (is_wp_error($res) || !$res) return is_wp_error($res) ? $res : new WP_Error('wk', 'تعذّر الحفظ.');
    $id = (int) $res;

    update_post_meta($id, 'wk_youtube_id', $yt);
    update_post_meta($id, 'wk_drive_id', $drive);
    foreach (['duration' => 'wk_duration', 'season' => 'wk_season', 'episode' => 'wk_episode'] as $k => $meta) {
        $v = trim($g($k));
        $v === '' || (int) $v <= 0 ? delete_post_meta($id, $meta) : update_post_meta($id, $meta, (int) $v);
    }
    $order = trim($g('order'));
    $order === '' ? delete_post_meta($id, 'wk_series_order') : update_post_meta($id, 'wk_series_order', (int) $order);
    $g('isShort') === '1' ? update_post_meta($id, 'wk_is_short', 1) : delete_post_meta($id, 'wk_is_short');

    wp_set_object_terms($id, $s ? [$s] : [], 'wk_series');
    wp_set_object_terms($id, $c ? [$c] : [], 'wk_category');

    if (array_key_exists('thumbId', $f)) {
        $thumb = absint($g('thumbId'));
        if ($thumb && wp_attachment_is_image($thumb)) set_post_thumbnail($id, $thumb);
        else delete_post_thumbnail($id);
    }
    return $id;
}

add_action('wp_ajax_wk_studio_save', function () {
    wk_studio_check();
    $f = array_map(fn($v) => is_string($v) ? wp_unslash($v) : $v, $_POST);
    $id = wk_studio_apply($f);
    if (is_wp_error($id)) wp_send_json_error($id->get_error_message());
    $terms = function ($tax) use ($id) { $t = get_the_terms($id, $tax); return ($t && !is_wp_error($t)) ? ['id' => $t[0]->term_id, 'name' => $t[0]->name] : null; };
    wp_send_json_success(['item' => wk_studio_item($id), 'series' => $terms('wk_series'), 'category' => $terms('wk_category')]);
});

/* ───────── استيراد مجلد درايف (من app/api/drive-folder في الموقع القديم) ───────── */

/** يقرأ عناصر مجلد واحد: عبر Drive API إن وُجد المفتاح (يعطي المدد)، وإلا من صفحة العرض المضمّن العامة. */
function wk_drive_folder_items(string $folder): ?array {
    $key = wk_drive_server_key();
    if ($key) {
        $out = []; $token = '';
        for ($page = 0; $page < 10; $page++) {
            $q = ['q' => "'" . $folder . "' in parents and trashed=false", 'fields' => 'nextPageToken,files(id,name,mimeType,videoMediaMetadata(durationMillis))',
                'pageSize' => 1000, 'supportsAllDrives' => 'true', 'includeItemsFromAllDrives' => 'true', 'key' => $key];
            if ($token) $q['pageToken'] = $token;
            $r = wp_remote_get('https://www.googleapis.com/drive/v3/files?' . http_build_query($q), ['timeout' => 15]);
            if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) { $out = null; break; }
            $j = json_decode(wp_remote_retrieve_body($r), true);
            foreach ((array) ($j['files'] ?? []) as $f) {
                $ms = (int) ($f['videoMediaMetadata']['durationMillis'] ?? 0);
                $out[] = ['id' => $f['id'], 'name' => $f['name'], 'folder' => $f['mimeType'] === 'application/vnd.google-apps.folder',
                    'video' => str_starts_with((string) $f['mimeType'], 'video/'), 'audio' => str_starts_with((string) $f['mimeType'], 'audio/'), 'duration' => $ms > 0 ? (int) round($ms / 1000) : 0];
            }
            $token = $j['nextPageToken'] ?? '';
            if (!$token) break;
        }
        if ($out !== null) return $out;
    }
    $r = wp_remote_get('https://drive.google.com/embeddedfolderview?id=' . rawurlencode($folder), ['timeout' => 15, 'headers' => ['Accept-Language' => 'ar,en;q=0.8', 'User-Agent' => 'Mozilla/5.0 (compatible; WqarKids/1.0)']]);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return null;
    $html = wp_remote_retrieve_body($r);
    $items = [];
    foreach (preg_split('/(?=<div[^>]+id="entry-)/', $html) as $block) {
        if (!preg_match('/^<div[^>]+id="entry-([A-Za-z0-9_-]{10,})"/', $block, $m) || isset($items[$m[1]])) continue;
        if (!preg_match('/class="flip-entry-title"[^>]*>([\s\S]*?)<\/div>/', $block, $t)) continue;
        $name = trim(html_entity_decode(wp_strip_all_tags($t[1]), ENT_QUOTES, 'UTF-8'));
        if ($name === '') continue;
        preg_match('/href="([^"]+)"/', $block, $h);
        preg_match('/<img[^>]+src="([^"]+)"/', $block, $ic);
        $href = $h[1] ?? ''; $icon = $ic[1] ?? '';
        $isFolder = (bool) preg_match('#/folders/|vnd\.google-apps\.folder|/folder#i', $href . ' ' . $icon);
        $isVideo = !$isFolder && (preg_match('#/type/video/|mime=video|video%2F#i', $icon) || preg_match('/\.(mp4|mkv|mov|avi|webm|m4v|wmv|flv|mpg|mpeg|3gp)$/i', $name));
        $isAudio = !$isFolder && (preg_match('#/type/audio/|mime=audio|audio%2F#i', $icon) || preg_match('/\.(mp3|m4a|wav|ogg|oga|aac|opus|flac|wma|amr)$/i', $name));
        $items[$m[1]] = ['id' => $m[1], 'name' => $name, 'folder' => $isFolder, 'video' => (bool) $isVideo, 'audio' => (bool) $isAudio, 'duration' => 0];
    }
    if (!$items && !preg_match('/class="flip-entries"|id="folder-view"/i', $html)) return null;
    return array_values($items);
}

function wk_drive_folder_name(string $folder): string {
    $r = wp_remote_get('https://drive.google.com/embeddedfolderview?id=' . rawurlencode($folder), ['timeout' => 10, 'headers' => ['User-Agent' => 'Mozilla/5.0 (compatible; WqarKids/1.0)']]);
    if (is_wp_error($r) || !preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', wp_remote_retrieve_body($r), $m)) return '';
    $t = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
    return preg_match('/^(google drive|drive|sign in)/i', $t) ? '' : mb_substr($t, 0, 100);
}

add_action('wp_ajax_wk_studio_folder', function () {
    wk_studio_check();
    $url = trim(sanitize_text_field(wp_unslash($_POST['url'] ?? '')));
    $root = preg_match('#/folders/([A-Za-z0-9_-]{10,})#', $url, $m) || preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $url, $m) ? $m[1] : (preg_match('/^[A-Za-z0-9_-]{10,}$/', $url) ? $url : '');
    if (!$root) wp_send_json_error('ضع رابط مجلد درايف صالحًا (…/folders/…).');
    $deep = !empty($_POST['deep']);
    $queue = [[$root, '', 0]];
    $videos = []; $folders = 0; $truncated = false; $skipped = 0;
    while ($queue) {
        [$fid, $path, $depth] = array_shift($queue);
        if ($folders++ >= 40) { $truncated = true; break; }
        $items = wk_drive_folder_items($fid);
        if ($items === null) {
            if ($depth === 0) wp_send_json_error('تعذّر قراءة المجلد. تأكد أن مشاركته «أي شخص لديه الرابط – مشاهد».');
            $skipped++; continue;
        }
        foreach ($items as $it) {
            if ($it['folder']) { if ($deep && $depth < 3) $queue[] = [$it['id'], $path ? $path . ' / ' . $it['name'] : $it['name'], $depth + 1]; continue; }
            if (!$it['video']) { $skipped++; continue; }
            if (count($videos) >= 500) { $truncated = true; continue; }
            $videos[] = ['id' => $it['id'], 'name' => $it['name'], 'title' => wk_strip_ext($it['name']), 'duration' => $it['duration'], 'path' => $path];
        }
    }
    // ترتيب طبيعي: «حلقة 2» قبل «حلقة 10».
    usort($videos, fn($a, $b) => strnatcasecmp($a['path'], $b['path']) ?: strnatcasecmp($a['name'], $b['name']));
    global $wpdb;
    $known = [];
    if ($videos) {
        $ids = array_column($videos, 'id');
        $place = implode(',', array_fill(0, count($ids), '%s'));
        $known = array_flip($wpdb->get_col($wpdb->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'wk_drive_id' AND meta_value IN ($place)", $ids)));
    }
    foreach ($videos as &$v) $v['exists'] = isset($known[$v['id']]);
    unset($v);
    wp_send_json_success(['folderName' => wk_drive_folder_name($root), 'videos' => $videos, 'truncated' => $truncated, 'skipped' => $skipped, 'hasKey' => (bool) wk_drive_server_key()]);
});

/** استيراد دفعة من فيديوهات المجلد (حتى 25 في الطلب الواحد). */
add_action('wp_ajax_wk_studio_import', function () {
    wk_studio_check();
    $rows = json_decode(wp_unslash((string) ($_POST['rows'] ?? '')), true);
    if (!is_array($rows) || count($rows) > 25) wp_send_json_error('دفعة غير صالحة.');
    $common = ['category' => wp_unslash($_POST['category'] ?? ''), 'season' => wp_unslash($_POST['season'] ?? ''), 'isShort' => wp_unslash($_POST['isShort'] ?? ''), 'status' => wp_unslash($_POST['status'] ?? 'publish')];
    $done = [];
    foreach ($rows as $r) {
        if (!is_array($r) || empty($r['drive'])) continue;
        $id = wk_studio_apply($common + [
            'url' => 'https://drive.google.com/file/d/' . $r['drive'] . '/view',
            'title' => (string) ($r['title'] ?? ''), 'series' => (string) ($r['series'] ?? ''),
            'episode' => (string) ($r['episode'] ?? ''), 'duration' => (string) ($r['duration'] ?? ''),
        ]);
        $done[] = is_wp_error($id) ? ['drive' => $r['drive'], 'error' => $id->get_error_message()] : ['drive' => $r['drive'], 'id' => $id];
    }
    wp_send_json_success($done);
});

/* ───────── إكمال المدد الناقصة ───────── */

add_action('wp_ajax_wk_studio_missing', function () {
    wk_studio_check();
    $args = ['post_type' => 'wk_video', 'post_status' => ['publish', 'draft', 'private'], 'numberposts' => -1, 'fields' => 'ids',
        'meta_query' => ['relation' => 'OR', ['key' => 'wk_duration', 'compare' => 'NOT EXISTS'], ['key' => 'wk_duration', 'value' => '0']]];
    // 3.8.2: من لا يعدّل فيديوهات غيره (المساهم والكاتب) يرى فيديوهاته فقط، كما في قائمة الاستوديو.
    if (!current_user_can('edit_others_posts')) $args['author'] = get_current_user_id();
    $ids = array_values(array_filter(get_posts($args), fn($id) => current_user_can('edit_post', $id)));
    update_meta_cache('post', $ids);
    $out = [];
    foreach ($ids as $id) {
        $yt = (string) get_post_meta($id, 'wk_youtube_id', true);
        $dr = (string) get_post_meta($id, 'wk_drive_id', true);
        if ($yt || $dr) $out[] = ['id' => (int) $id, 'yt' => $yt, 'drive' => $dr, 'title' => get_post_field('post_title', $id)];
    }
    wp_send_json_success(['items' => $out, 'hasKey' => (bool) wk_drive_server_key()]);
});

/** حفظ مدة قرأها المتصفح (طلب صغير جدًا). */
add_action('wp_ajax_wk_studio_duration', function () {
    wk_studio_check();
    $id = absint($_POST['id'] ?? 0);
    $d = absint($_POST['duration'] ?? 0);
    if (get_post_type($id) !== 'wk_video' || !current_user_can('edit_post', $id) || $d <= 0 || $d > 86400) wp_send_json_error('قيمة غير صالحة.');
    update_post_meta($id, 'wk_duration', $d);
    wp_send_json_success(['id' => $id, 'duration' => $d]);
});

/** مع مفتاح Drive API: الخادم يسأل درايف عن المدة (رد JSON صغير، بلا تحميل للفيديو). حتى 20 في الطلب. */
add_action('wp_ajax_wk_studio_api_durations', function () {
    wk_studio_check();
    $key = wk_drive_server_key();
    if (!$key) wp_send_json_error('لا يوجد مفتاح Drive API.');
    $ids = array_slice(array_filter(array_map('absint', explode(',', (string) ($_POST['ids'] ?? '')))), 0, 20);
    $out = [];
    foreach ($ids as $id) {
        $drive = (string) get_post_meta($id, 'wk_drive_id', true);
        if (!$drive || !current_user_can('edit_post', $id)) continue;
        $r = wp_remote_get('https://www.googleapis.com/drive/v3/files/' . rawurlencode($drive) . '?fields=videoMediaMetadata(durationMillis)&supportsAllDrives=true&key=' . rawurlencode($key), ['timeout' => 8]);
        $ms = is_wp_error($r) ? 0 : (int) (json_decode(wp_remote_retrieve_body($r), true)['videoMediaMetadata']['durationMillis'] ?? 0);
        if ($ms > 0) { update_post_meta($id, 'wk_duration', (int) round($ms / 1000)); $out[$id] = (int) round($ms / 1000); }
    }
    wp_send_json_success($out);
});

add_action('wp_ajax_wk_studio_delete', function () {
    wk_studio_check();
    $id = absint($_POST['id'] ?? 0);
    if (get_post_type($id) !== 'wk_video' || !current_user_can('delete_post', $id)) wp_send_json_error('لا تملك صلاحية حذف هذا الفيديو.');
    wp_trash_post($id);
    wp_send_json_success(['id' => $id]);
});

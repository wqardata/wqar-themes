<?php
if (!defined('ABSPATH')) exit;

// بدائل لدوال PHP 8 كي يعمل القالب على خوادم PHP 7.4.
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $h, string $n): bool { return $n === '' || strncmp($h, $n, strlen($n)) === 0; }
}
if (!function_exists('str_contains')) {
    function str_contains(string $h, string $n): bool { return $n === '' || strpos($h, $n) !== false; }
}
if (!function_exists('array_is_list')) {
    function array_is_list(array $a): bool { $i = 0; foreach ($a as $k => $_) { if ($k !== $i++) return false; } return true; }
}

/** بيانات فيديو موحّدة من منشور wk_video. */
function wk_video($post = null): array {
    $post = get_post($post);
    if (!$post) return [];
    $id = $post->ID;
    $series = get_the_terms($id, 'wk_series');
    $cats = get_the_terms($id, 'wk_category');
    return [
        'id'        => $id,
        'title'     => html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8'),
        'url'       => get_permalink($id),
        'driveId'   => (string) get_post_meta($id, 'wk_drive_id', true),
        'youtubeId' => (string) get_post_meta($id, 'wk_youtube_id', true),
        'duration'  => (int) get_post_meta($id, 'wk_duration', true),
        'isShort'   => (bool) get_post_meta($id, 'wk_is_short', true),
        'season'    => get_post_meta($id, 'wk_season', true),
        'episode'   => get_post_meta($id, 'wk_episode', true),
        'views'     => (int) get_post_meta($id, 'wk_views', true),
        'likes'     => (int) get_post_meta($id, 'wk_likes', true),
        'thumb'     => wk_thumb_url($id),
        'series'    => ($series && !is_wp_error($series)) ? $series[0] : null,
        'category'  => ($cats && !is_wp_error($cats)) ? $cats[0] : null,
        'time'      => get_post_time('U', true, $id),
    ];
}

/** صورة الفيديو: الصورة البارزة، ثم الرابط المحفوظ، ثم صورة يوتيوب أو درايف. */
function wk_thumb_url(int $id, string $size = 'medium_large'): string {
    if (has_post_thumbnail($id)) {
        $u = get_the_post_thumbnail_url($id, $size);
        if ($u) return $u;
    }
    $saved = (string) get_post_meta($id, 'wk_thumb_url', true);
    $drive = (string) get_post_meta($id, 'wk_drive_id', true);
    // 3.8.2: صورة الحلقة من مجلد «صور الحلقات» تتقدّم على صورة درايف التلقائية (حتى لو كانت محفوظة كرابط)،
    // ولا تتقدّم على صورة اخترتها يدويًا (الصورة البارزة أو رابط غير صورة درايف التلقائية).
    if ($drive && ($saved === '' || str_contains($saved, 'drive.google.com/thumbnail'))) {
        $ep = wk_episode_thumb($drive, $size === 'thumbnail' ? 'w320' : 'w640');
        if ($ep) return $ep;
    }
    if ($saved && preg_match('#^https://#', $saved)) return $saved;
    $yt = (string) get_post_meta($id, 'wk_youtube_id', true);
    if ($yt) return 'https://i.ytimg.com/vi/' . rawurlencode($yt) . '/hqdefault.jpg';
    if ($drive) return 'https://drive.google.com/thumbnail?id=' . rawurlencode($drive) . '&sz=w640';
    return WK_URI . '/assets/images/og-default.png';
}

/* ───────── 3.8.2: صور الحلقات من مجلد درايف ─────────
 * مجلد واحد فيه صورة لكل فيديو، اسمها <معرّف فيديو درايف>.jpg (تصنعها أداة Colab/GitHub من منتصف الحلقة).
 * يُقرأ المجلد في الخلفية كل ساعة (WP-Cron)، فأي صورة جديدة تظهر على الموقع تلقائيًا خلال ساعة تقريبًا.
 * يجب أن يكون المجلد مشاركًا: «أي شخص لديه الرابط – مشاهد».
 */

/** معرّف مجلد «صور الحلقات» من الإعدادات (يقبل الرابط أو المعرّف). */
function wk_episode_thumbs_folder(): string {
    $s = trim((string) wk_setting('site', 'episodeThumbsFolder', ''));
    if (preg_match('#/folders/([A-Za-z0-9_-]{10,})#', $s, $m) || preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $s, $m)) return $m[1];
    return preg_match('#^[A-Za-z0-9_-]{10,}$#', $s) ? $s : '';
}

/**
 * خريطة «معرّف الفيديو ← معرّف صورته». الزائر لا ينتظر درايف أبدًا: تُقرأ الخريطة المحفوظة فقط،
 * وتحديثها في الخلفية (WP-Cron) كل ساعة، وفورًا عند أول ضبط للمجلد أو تغييره.
 */
function wk_episode_thumbs(): array {
    static $map = null;
    if ($map !== null) return $map;
    $folder = wk_episode_thumbs_folder();
    if ($folder === '') return $map = [];
    $saved = get_option('wk_ep_thumbs');
    if (!is_array($saved) || ($saved['folder'] ?? '') !== $folder) {
        if (!get_transient('wk_ep_thumbs_fail') && !wp_next_scheduled('wk_ep_thumbs_refresh_now')) wp_schedule_single_event(time(), 'wk_ep_thumbs_refresh_now');
        return $map = [];
    }
    return $map = (array) ($saved['map'] ?? []);
}

/** يقرأ المجلد من درايف ويحفظ الخريطة. إن تعذّرت القراءة تبقى الخريطة السابقة كما هي. */
function wk_episode_thumbs_refresh(): void {
    $folder = wk_episode_thumbs_folder();
    if ($folder === '') { delete_option('wk_ep_thumbs'); return; }
    $names = wk_episode_thumbs_list($folder);
    if ($names === null) { set_transient('wk_ep_thumbs_fail', 1, 10 * MINUTE_IN_SECONDS); return; } // لا نعيد المحاولة قبل 10 دقائق
    delete_transient('wk_ep_thumbs_fail');
    $map = [];
    foreach ($names as $imgId => $name) {
        if (preg_match('#^([A-Za-z0-9_-]{10,})\.jpe?g$#i', (string) $name, $m) && preg_match('#^[A-Za-z0-9_-]{10,}$#', (string) $imgId)) $map[$m[1]] = (string) $imgId;
    }
    update_option('wk_ep_thumbs', ['folder' => $folder, 'map' => $map, 'time' => time()], false);
}
add_action('wk_ep_thumbs_refresh', 'wk_episode_thumbs_refresh');
add_action('wk_ep_thumbs_refresh_now', 'wk_episode_thumbs_refresh');
add_action('init', function () {
    if (wk_episode_thumbs_folder() !== '' && !wp_next_scheduled('wk_ep_thumbs_refresh')) wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', 'wk_ep_thumbs_refresh');
});
add_action('switch_theme', function () { wp_clear_scheduled_hook('wk_ep_thumbs_refresh'); });

/** أسماء ملفات المجلد [معرّف => اسم]: عبر Drive API إن وُجد المفتاح، وإلا من صفحة العرض المضمّن العامة. null = تعذّرت القراءة. */
function wk_episode_thumbs_list(string $folder): ?array {
    $key = function_exists('wk_drive_server_key') ? wk_drive_server_key() : '';
    if ($key) {
        $out = []; $token = '';
        for ($page = 0; $page < 20; $page++) {
            $q = ['q' => "'" . $folder . "' in parents and trashed=false", 'fields' => 'nextPageToken,files(id,name)',
                'pageSize' => 1000, 'supportsAllDrives' => 'true', 'includeItemsFromAllDrives' => 'true', 'key' => $key];
            if ($token) $q['pageToken'] = $token;
            $r = wp_remote_get('https://www.googleapis.com/drive/v3/files?' . http_build_query($q), ['timeout' => 15]);
            if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) { $out = null; break; }
            $j = json_decode(wp_remote_retrieve_body($r), true);
            foreach ((array) ($j['files'] ?? []) as $f) $out[(string) $f['id']] = (string) $f['name'];
            $token = $j['nextPageToken'] ?? '';
            if (!$token) break;
        }
        if ($out !== null) return $out;
    }
    $r = wp_remote_get('https://drive.google.com/embeddedfolderview?id=' . rawurlencode($folder), ['timeout' => 15, 'headers' => ['User-Agent' => 'Mozilla/5.0 (compatible; WqarKids/1.0)']]);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return null;
    $out = [];
    $body = wp_remote_retrieve_body($r);
    foreach (preg_split('/(?=<div[^>]+id="entry-)/', $body) as $block) {
        if (!preg_match('/^<div[^>]+id="entry-([A-Za-z0-9_-]{10,})"/', $block, $m)) continue;
        if (!preg_match('/class="flip-entry-title"[^>]*>([\s\S]*?)<\/div>/', $block, $t)) continue;
        $out[$m[1]] = trim(html_entity_decode(wp_strip_all_tags($t[1]), ENT_QUOTES, 'UTF-8'));
    }
    if (!$out && strpos($body, 'flip-entries') === false) return null; // ليست صفحة المجلد (تسجيل دخول أو تنبيه): تبقى القائمة السابقة
    return $out;
}

/** رابط صورة الحلقة لفيديو درايف، أو '' إن لم تكن لها صورة بعد. */
function wk_episode_thumb(string $driveId, string $sz = 'w640'): string {
    $img = wk_episode_thumbs()[$driveId] ?? '';
    return $img ? 'https://drive.google.com/thumbnail?id=' . rawurlencode($img) . '&sz=' . $sz : '';
}

/** صورة غلاف المجموعة أو التصنيف. */
function wk_term_cover(WP_Term $term): string {
    // الغلاف نفسه يُطلب مرات كثيرة في الصفحة الواحدة (صورة المجموعة بجانب كل بطاقة): نحفظه طوال الطلب.
    static $cache = [];
    if (isset($cache[$term->term_id])) return $cache[$term->term_id];
    $img = (string) get_term_meta($term->term_id, 'wk_cover_image', true);
    if ($img && preg_match('#^https://#', $img)) return $cache[$term->term_id] = $img;
    $vid = (int) get_term_meta($term->term_id, 'wk_cover_video', true);
    if ($vid && get_post($vid)) return $cache[$term->term_id] = wk_thumb_url($vid);
    $first = wk_term_first_videos()[$term->term_id] ?? 0;
    return $cache[$term->term_id] = $first ? wk_thumb_url($first) : WK_URI . '/assets/images/og-default.png';
}

/**
 * أحدث فيديو منشور في كل مجموعة وتصنيف (لغلاف ما لا غلاف له): استعلام واحد مخزّن 10 دقائق،
 * بدل استعلام لكل مجموعة في صفحة المجموعات والرئيسية. يُمسح مع wk_home_pool_flush.
 */
function wk_term_first_videos(): array {
    static $map = null;
    if ($map !== null) return $map;
    $t = get_transient('wk_term_first');
    if (is_array($t)) return $map = $t;
    global $wpdb;
    $rows = $wpdb->get_results(
        "SELECT tt.term_id AS tid, MAX(p.ID) AS pid FROM {$wpdb->term_taxonomy} tt
         JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
         JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'wk_video' AND p.post_status = 'publish'
         WHERE tt.taxonomy IN ('wk_series', 'wk_category') GROUP BY tt.term_id"
    );
    $map = [];
    foreach ((array) $rows as $r) $map[(int) $r->tid] = (int) $r->pid;
    set_transient('wk_term_first', $map, 10 * MINUTE_IN_SECONDS);
    return $map;
}

/** «1.2 ألف مشاهدة» بأرقام إنجليزية أيًّا كانت لغة ووردبريس. */
function wk_views_label(int $n): string {
    if ($n >= 1000000) $s = rtrim(rtrim(number_format($n / 1000000, 1, '.', ','), '0'), '.') . ' مليون';
    elseif ($n >= 1000) $s = rtrim(rtrim(number_format($n / 1000, 1, '.', ','), '0'), '.') . ' ألف';
    else $s = wk_ar($n);
    return $n === 1 ? 'مشاهدة واحدة' : $s . ' مشاهدة';
}

function wk_clock(int $sec): string {
    if ($sec <= 0) return '';
    $h = intdiv($sec, 3600); $m = intdiv($sec % 3600, 60); $s = $sec % 60;
    return $h ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
}

/** «منذ ٣ أيام» بالعربية دائمًا، أيًّا كانت لغة ووردبريس. */
function wk_ago(int $ts): string {
    if (!$ts) return '';
    // نفس ageText في الموقع القديم: مفرد، مثنى، جمع (3–10)، تمييز (11+)، وأرقام لاتينية.
    $d = max(0, time() - $ts);
    if ($d < 45) return 'الآن';
    $units = [[31536000, 'سنة', 'سنتين', 'سنوات', 'سنة'], [2592000, 'شهر', 'شهرين', 'أشهر', 'شهرًا'], [604800, 'أسبوع', 'أسبوعين', 'أسابيع', 'أسبوعًا'], [86400, 'يوم', 'يومين', 'أيام', 'يومًا'], [3600, 'ساعة', 'ساعتين', 'ساعات', 'ساعة'], [60, 'دقيقة', 'دقيقتين', 'دقائق', 'دقيقة']];
    foreach ($units as [$sec, $one, $two, $few, $many]) {
        $n = intdiv($d, $sec);
        if ($n < 1) continue;
        if ($n === 1) return 'منذ ' . $one;
        if ($n === 2) return 'منذ ' . $two;
        return 'منذ ' . wk_ar($n) . ' ' . ($n <= 10 ? $few : $many);
    }
    return 'الآن';
}

/** مشغّل الفيديو: يوتيوب أو درايف داخل إطار 16:9. */
function wk_player(array $v, bool $autoplay = false): string {
    $title = esc_attr($v['title']);
    $auto = $autoplay ? ' data-autoplay="1"' : '';
    if ($v['youtubeId']) {
        // مشغّل يوتيوب بأزراره الأصلية وحواجز تمنع الخروج إلى يوتيوب (تبنيه players.js).
        $fallback = esc_url('https://www.youtube-nocookie.com/embed/' . rawurlencode($v['youtubeId']) . '?rel=0&modestbranding=1&playsinline=1');
        return sprintf('<div class="player player--yt player--native dp" data-wk-yt="%s"%s><noscript><iframe src="%s" title="%s" allow="autoplay; encrypted-media; fullscreen" allowfullscreen></iframe></noscript></div>', esc_attr($v['youtubeId']), $auto, $fallback, $title);
    }
    if ($v['driveId']) {
        $noscript = sprintf('<noscript><iframe src="https://drive.google.com/file/d/%s/preview" title="%s" allow="autoplay; fullscreen" allowfullscreen></iframe></noscript>', esc_attr($v['driveId']), $title);
        // المشغّل الخاص (DriveVideoPlayer) أو مشغّل درايف الأصلي (DrivePlayer) حسب الإعداد.
        $attr = wk_setting('site', 'customPlayer', true) ? 'data-wk-dp' : 'data-wk-frame';
        return sprintf('<div class="player dp" %s data-drive="%s" data-title="%s"%s>%s</div>', $attr, esc_attr($v['driveId']), $title, $auto, $noscript);
    }
    return '<div class="player" style="--h:160" role="img" aria-label="الفيديو غير متوفر بعد"><span class="soon">الفيديو غير متوفر بعد</span></div>';
}

/** أرقام لاتينية بفواصل الآلاف (ar-u-nu-latn في الموقع القديم). */
function wk_ar($n): string {
    return is_numeric($n) ? number_format((float) $n, 0, '.', ',') : (string) $n;
}

/** «لا مشاهدات / مشاهدة واحدة / مشاهدتان / 5 مشاهدات / 11 مشاهدة» (viewsLabel القديم). */
function wk_views_old(int $n): string {
    if ($n === 0) return 'لا مشاهدات';
    if ($n === 1) return 'مشاهدة واحدة';
    if ($n === 2) return 'مشاهدتان';
    return wk_ar($n) . ($n <= 10 ? ' مشاهدات' : ' مشاهدة');
}

/** «٣ أيام» بلا «منذ» (ageShort في الموقع القديم). */
function wk_age_short(int $ts): string {
    $t = wk_ago($ts);
    return wk_ar($t === 'الآن' ? $t : preg_replace('/^منذ\s+/u', '', $t));
}

/** 👁 المشاهدات و🕐 مدة الإضافة بأيقونتين (VideoStats). */
function wk_stats(int $views, int $time): string {
    $ic = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>';
    $v = wk_ar($views);
    $out = '<span class="card-stats"><span class="stat" title="المشاهدات" aria-label="' . esc_attr($v) . ' مشاهدة">' . sprintf($ic, '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>') . esc_html($v) . '</span>';
    if ($time) {
        $age = wk_age_short($time);
        // النص هنا احتياطي فقط؛ المتصفح يعيد حسابه بساعة جهاز الزائر (data-age) كي لا يبقى قديمًا في الصفحات المخزّنة.
        $out .= '<span class="stat" title="مدة الإضافة" data-age="' . (int) $time . '" aria-label="' . esc_attr($age === 'الآن' ? 'أُضيف الآن' : 'منذ ' . $age) . '">' . sprintf($ic, '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') . '<span data-age-text>' . esc_html($age) . '</span></span>';
    }
    return $out . '</span>';
}

/** صورة المجموعة الدائرية بجانب اسم الفيديو (SeriesAvatar). */
function wk_s_avatar(?WP_Term $t, int $size = 36): string {
    if (!$t) return '';
    $name = $t->name;
    $h = 7;
    foreach (preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY) as $c) $h = ($h * 31 + mb_ord($c)) % 360;
    $img = wk_term_cover($t);
    $first = mb_substr(trim($name), 0, 1);
    return sprintf('<span class="s-avatar" aria-hidden="true" style="width:%1$dpx;height:%1$dpx;font-size:%2$dpx;--h:%3$d">%4$s<span>%5$s</span></span>',
        $size, (int) round($size * 0.46), $h, $img ? '<img src="' . esc_url($img) . '" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display=\'none\'">' : '', esc_html($first));
}

/**
 * شارة «جديد» على غلاف الفيديو (display.newBadge وnewBadgeDays وnewBadgeText). $time وقت النشر بتوقيت UTC.
 * data-new يجعل المتصفح يزيلها بعد انتهاء مدتها إن كانت الصفحة مخزّنة (app.js). لا تُستعمل على المجموعات.
 */
function wk_new_badge(int $time): string {
    $d = wk_settings()['display'];
    if (!$d['newBadge'] || $time <= 0 || time() - $time >= $d['newBadgeDays'] * DAY_IN_SECONDS) return '';
    return '<span class="new-tag" data-new="' . $time . '">' . esc_html($d['newBadgeText']) . '</span>';
}
/** الصفحة المحفوظة في ذاكرة الاستضافة تنتهي عند منتصف الليل، فلا تبقى فيها شارة منتهية. */
add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_404() || !wk_setting('display', 'newBadge', true)) return;
    $n = new DateTimeImmutable('now', wp_timezone());
    do_action('litespeed_control_set_ttl', max(60, $n->modify('tomorrow')->getTimestamp() - $n->getTimestamp()), 'wk new badge');
});

/** بطاقة فيديو داخل <ul class="grid"> (VideoGrid + VideoCaption). */
function wk_card(array $v, string $variant = '', int $i = 0): void {
    $hue = ($i * 47) % 360;
    echo '<li><a href="' . esc_url($v['url']) . '" class="card"><div class="thumb" style="--h:' . $hue . '">';
    if ($v['thumb']) echo '<img src="' . esc_url($v['thumb']) . '" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display=\'none\'">';
    if ($v['duration']) echo '<span class="dur">' . esc_html(wk_clock($v['duration'])) . '</span>';
    echo wk_new_badge((int) $v['time']) . '</div><div class="card-row">' . wk_s_avatar($v['series'], $variant === 'short' ? 28 : 36) . '<div class="card-text"><h3>' . esc_html($v['title']) . '</h3><p class="card-sub">';
    if ($v['series']) echo '<span class="card-series">' . esc_html($v['series']->name) . '</span>';
    echo wk_stats((int) $v['views'], (int) $v['time']) . '</p></div></div></a></li>';
}


/** حد قائمة المقاطع القصيرة التي يخلطها المتصفح (أحدث 200 كما في الموقع القديم). */
const WK_SHORTS_POOL = 200;

/** رابط تشغيل المقطع القصير داخل الإطار. */
function wk_short_src(array $v): string {
    return $v['youtubeId']
        ? 'https://www.youtube-nocookie.com/embed/' . rawurlencode($v['youtubeId']) . '?playsinline=1&rel=0&modestbranding=1&loop=1&playlist=' . rawurlencode($v['youtubeId'])
        : 'https://drive.google.com/file/d/' . rawurlencode($v['driveId']) . '/preview';
}

/** شريحة مقطع قصير واحدة: تستعملها الصفحة، ويستعملها /wk/v1/shorts للتحميل الإضافي (نفس الشكل تمامًا). */
function wk_short_html(array $v): string {
    // تصميم ShortsFeed.tsx الأصلي: العنوان أعلى المقطع، و«فتح صفحة الفيديو» أسفله، وطبقة سحب فوق المشغّل
    // (إطار درايف لا يمرّر اللمس للصفحة). الإطار نفسه يضيفه المتصفح للمقطع الظاهر فقط.
    $sub = ($v['series'] ? '<span class="card-series">' . esc_html($v['series']->name) . '</span>' : '') . wk_stats((int) $v['views'], (int) $v['time']);
    return '<section class="short-slide" data-id="' . (int) $v['id'] . '" data-src="' . esc_url(wk_short_src($v)) . '" data-yt="' . ($v['youtubeId'] ? '1' : '0') . '" aria-label="' . esc_attr($v['title']) . '">'
        . '<div class="short-frame">'
        . ($v['thumb'] ? '<img src="' . esc_url($v['thumb']) . '" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display=\'none\'">' : '')
        . '<div class="short-swipe"></div>'
        . '<div class="short-info"><h2>' . esc_html($v['title']) . '</h2><small class="card-sub short-views">' . $sub . '</small></div>'
        . '<a href="' . esc_url($v['url']) . '" class="short-open">فتح صفحة الفيديو</a>'
        . '<div class="short__acts">'
        . '<button class="act act--round" type="button" data-wk-like="' . (int) $v['id'] . '" aria-pressed="false" aria-label="المفضلة">' . wk_icon('heart') . '<span data-wk-likes>' . esc_html(wk_ar($v['likes'])) . '</span></button>'
        // أيقونة فقط، بنفس أيقونة صفحة الفيديو وحجمها؛ الكلمة لقارئ الشاشة وتلميح الفأرة.
        . '<button class="act act--round act--icon" type="button" data-wk-share data-url="' . esc_url($v['url']) . '" data-title="' . esc_attr($v['title']) . '" aria-label="مشاركة" title="مشاركة">' . wk_icon('share', 20) . '</button>'
        . '</div></div></section>';
}

/** استعلام فيديوهات ظاهرة (يستثني الشورتس افتراضيًا). */
function wk_query(array $args = [], bool $shorts = false): WP_Query {
    $meta = [['key' => 'wk_is_short', 'compare' => $shorts ? '=' : 'NOT EXISTS', 'value' => $shorts ? '1' : '']];
    if (!$shorts) $meta = ['relation' => 'OR', ['key' => 'wk_is_short', 'compare' => 'NOT EXISTS'], ['key' => 'wk_is_short', 'value' => '1', 'compare' => '!=']];
    return new WP_Query(array_merge([
        'post_type' => 'wk_video',
        'post_status' => 'publish',
        'posts_per_page' => 24,
        'no_found_rows' => true,
        'meta_query' => $meta,
    ], $args));
}

/** ترتيب حلقات المجموعة: الترتيب اليدوي، ثم الموسم والحلقة، ثم الأقدم. */
function wk_series_videos(int $term_id): array {
    $ids = get_posts(['post_type' => 'wk_video', 'numberposts' => 500, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'wk_series', 'terms' => $term_id]]]);
    // جلب بيانات الحلقات كلها دفعة واحدة (المنشورات، والبيانات الإضافية، والمجموعات والتصنيفات)
    // بدل عدة استعلامات لكل حلقة: مجموعة من 500 حلقة كانت تكلّف نحو 2000 استعلام.
    _prime_post_caches($ids, true, true);
    $thumbs = array_filter(array_map(fn($id) => (int) get_post_meta($id, '_thumbnail_id', true), $ids));
    if ($thumbs) _prime_post_caches(array_values(array_unique($thumbs)), false, true);
    $list = array_map('wk_video', $ids);
    $order = [];
    foreach ($ids as $id) $order[$id] = get_post_meta($id, 'wk_series_order', true);
    usort($list, function ($a, $b) use ($order) {
        $oa = $order[$a['id']]; $ob = $order[$b['id']];
        $ha = $oa !== '' ; $hb = $ob !== '';
        if ($ha && $hb && (int) $oa !== (int) $ob) return (int) $oa <=> (int) $ob;
        if ($ha !== $hb) return $ha ? -1 : 1;
        return [(int) $a['season'], (int) $a['episode'], $a['time']] <=> [(int) $b['season'], (int) $b['episode'], $b['time']];
    });
    return $list;
}

/** أيقونات SVG صغيرة مضمّنة. */
/** أيقونات الموقع القديم (components/Icon.tsx) بنفس المسارات. */
function wk_icon(string $name, int $size = 24): string {
    static $p = [
        'home' => 'M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z', 'bolt' => 'M13 2L4 14h6l-1 8 9-12h-6z', 'stack' => 'M4 7h16M6 3h12M4 11h16v9H4z',
        'game' => 'M6 9h12a3 3 0 0 1 3 3v3a3 3 0 0 1-5 2l-1-1H9l-1 1a3 3 0 0 1-5-2v-3a3 3 0 0 1 3-3zM8 11v4M6 13h4', 'spark' => 'M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z',
        'heart' => 'M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z', 'down' => 'M12 4v11m-5-4l5 5 5-5M5 20h14',
        'gift' => 'M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-3 0-4-4-1-4s1 4 1 4zm0 0c3 0 4-4 1-4s-1 4-1 4z', 'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
        'search' => 'M11 4a7 7 0 1 0 0 14a7 7 0 0 0 0-14zM20 20l-4-4', 'play' => 'M8 5v14l11-7z', 'user' => 'M12 12a4 4 0 1 0 0-8a4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
        'like' => 'M7 11v9H4v-9h3zM7 11l4-8c1.7 0 2.7 1.2 2.3 2.8L12.8 9H19a2 2 0 0 1 2 2.3l-1.2 7A2 2 0 0 1 17.8 20H7', 'flag' => 'M5 21V4M5 4h12l-2.5 4L17 12H5',
        'up' => 'M6 15l6-6 6 6', 'chevdown' => 'M6 9l6 6 6-6', 'close' => 'M6 6l12 12M18 6L6 18', 'plus' => 'M12 5v14M5 12h14', 'star' => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z',
        'book' => 'M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h11',
        'gear' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z',
        'history' => 'M3 12a9 9 0 1 0 3-6.7M3 4v5h5M12 7v5l3 2', 'check' => 'M5 12.5l4.5 4.5L19 7.5', 'copy' => 'M9 9h11v11H9zM5 15V4h11',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
        'share' => 'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
        'link' => 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7', 'menu' => 'M4 6h16M4 12h16M4 18h16',
        'sun' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4',
        'moon' => 'M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z', 'monitor' => 'M3 5h18v11H3zM8 20h8M12 16v4', 'edit' => 'M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4',
        'bell' => 'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0',
        'radio' => 'M12 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM7.8 7.8a6 6 0 0 0 0 8.4M16.2 7.8a6 6 0 0 1 0 8.4M4.9 4.9a10 10 0 0 0 0 14.2M19.1 4.9a10 10 0 0 1 0 14.2',
        'mosque' => 'M4 21V11l8-6 8 6v10M10 21v-5h4v5', 'next' => 'M6 5v14l9-7zM18 5v14', 'prev' => 'M18 5v14L9 12zM6 5v14', 'pause' => 'M8 5v14M16 5v14', 'download' => 'M12 4v11m-5-4l5 5 5-5M5 20h14',
        'new' => 'M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z', 'series' => 'M4 7h16M6 3h12M4 11h16v9H4z', 'shorts' => 'M13 2L4 14h6l-1 8 9-12h-6z',
        'adhkar' => 'M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z', 'prayer' => 'M4 21V11l8-6 8 6v10M10 21v-5h4v5',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . ($p[$name] ?? '') . '"/></svg>';
}

/** نطاق مواقع المالك: روابطه وروابط هذا الموقع تفتح في الشاشة نفسها، وما عداها في تبويب جديد (وapp.js للإشعارات). */
const WK_OWN_DOMAIN = 'wqargroup.com';
function wk_is_own_url(string $url): bool {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if ($host === '' || $host === strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))) return true;
    return $host === WK_OWN_DOMAIN || str_ends_with($host, '.' . WK_OWN_DOMAIN);
}

/** روابط القائمة بصيغة NavLinks القديمة: [الأيقونة، النص، الرابط، نشط]. */
function wk_navlinks(array $items, ?int $size = null): void {
    foreach ($items as [$icon, $label, $url, $active]) {
        printf('<a href="%s" class="%s" data-ic="' . esc_attr($icon) . '"%s%s>%s<span>%s</span></a>', esc_url($url), $active ? 'navlink on' : 'navlink', $active ? ' aria-current="page"' : '',
            !wk_is_own_url($url) ? ' target="_blank" rel="noopener"' : '', wk_icon($icon, $size ?? 24), esc_html($label));
    }
}

/** رابط صفحة بقالب معيّن (يُنشأ تلقائيًا عند تفعيل القالب). */
function wk_page_url(string $template): string {
    static $url = [];
    if (isset($url[$template])) return $url[$template];
    $id = wk_page_ids()[$template] ?? 0;
    return $url[$template] = ($id ? (string) get_permalink($id) : '') ?: home_url('/');
}
/** أرقام صفحات القالب، محفوظة لأن القائمة تحتاجها في كل صفحة. تُحسب من جديد عند تغيّر أي صفحة. */
function wk_page_ids(): array {
    static $ids = null;
    if ($ids !== null) return $ids;
    $ids = get_option('wk_page_ids');
    if (!is_array($ids)) {
        $ids = [];
        foreach (get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC', 'meta_query' => [['key' => '_wp_page_template', 'value' => 'page-templates/', 'compare' => 'LIKE']]]) as $p) {
            $t = basename((string) get_post_meta($p->ID, '_wp_page_template', true), '.php');
            if (!isset($ids[$t])) $ids[$t] = $p->ID;
        }
        update_option('wk_page_ids', $ids, true);
    }
    _prime_post_caches(array_values($ids), false, false);
    return $ids;
}
function wk_page_ids_forget(): void { delete_option('wk_page_ids'); }
add_action('save_post_page', 'wk_page_ids_forget');
add_action('deleted_post', 'wk_page_ids_forget');
add_action('switch_theme', 'wk_page_ids_forget');
foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $h) add_action($h, function ($m, $id, $key) { if ($key === '_wp_page_template') wk_page_ids_forget(); }, 10, 3);

/**
 * 3.8.2: يحذف مجلد الاستيراد (data.json والصور المؤقتة) بعد انتهاء الاستيراد، فلا تبقى بيانات الموقع القديم
 * في مجلد الرفع العام. لا يحذف شيئًا إن كان استيراد جاريًا، ولا شيئًا خارج uploads/wk-import*.
 */
function wk_import_cleanup(bool $force = false): void {
    $st = get_option('wk_import_state');
    if (!$force && is_array($st) && ($st['phase'] ?? 'finished') !== 'finished') return;
    // بعد الحذف لا يوجد ملف لإعادة الاستيراد منه: يلزم رفعه من جديد.
    if (is_array($st) && !empty($st['ready'])) { $st['ready'] = false; update_option('wk_import_state', $st, false); }
    $base = realpath(wp_upload_dir(null, false)['basedir']);
    if (!$base) return;
    foreach ((glob($base . DIRECTORY_SEPARATOR . 'wk-import*', GLOB_ONLYDIR) ?: []) as $dir) {
        if (!is_string($dir) || $dir === '') continue;
        $real = realpath($dir);
        if (!$real || strpos($real, $base . DIRECTORY_SEPARATOR . 'wk-import') !== 0) continue;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($real, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) { if ($f->isLink() || $f->isFile()) @unlink($f->getPathname()); elseif ($f->isDir()) @rmdir($f->getPathname()); }
        @rmdir($real);
    }
}
/** للمواقع التي انتهى استيرادها قبل 3.8.2: يُحذف المجلد مرة واحدة بعد أن تقرأ ترقيات slugs.php ما تحتاجه منه. */
add_action('admin_init', function () {
    if (get_option('wk_import_cleaned') || !current_user_can('manage_options')) return;
    $st = get_option('wk_import_state');
    if (is_array($st) && ($st['phase'] ?? 'finished') !== 'finished') return;
    wk_import_cleanup();
    update_option('wk_import_cleaned', 1, false);
}, 100);

/**
 * مجلد ملف الاستيراد وصوره. اسمه فيه لاحقة عشوائية سرية لأن حماية .htaccess لا تعمل على خوادم Nginx،
 * فلا يمكن الوصول إلى data.json أو الصور بتخمين الرابط. المجلد القديم (wk-import) يُنقل إليه تلقائيًا.
 * $create = false: يعيد المسار دون إنشاء شيء (للقراءة فقط).
 */
function wk_import_dir(bool $create = true): string {
    $base = trailingslashit(wp_upload_dir(null, false)['basedir']);
    $key = (string) get_option('wk_import_key', '');
    if (!preg_match('/^[a-z0-9]{20}$/', $key)) {
        if (!$create) return is_dir($base . 'wk-import') ? $base . 'wk-import' : $base . 'wk-import-missing';
        $key = strtolower(wp_generate_password(20, false, false));
        update_option('wk_import_key', $key, false);
    }
    $dir = $base . 'wk-import-' . $key;
    if (!$create) return is_dir($dir) || !is_dir($base . 'wk-import') ? $dir : $base . 'wk-import';
    if (!is_dir($dir)) {
        if (is_dir($base . 'wk-import')) @rename($base . 'wk-import', $dir);
        if (!is_dir($dir)) wp_mkdir_p($dir);
    }
    foreach (['index.php' => '<?php // silence', '.htaccess' => "Deny from all\n"] as $f => $c) if (!is_file($dir . '/' . $f)) @file_put_contents($dir . '/' . $f, $c);
    return $dir;
}

/** هل العنوان ضمن نطاق CIDR (IPv4 أو IPv6)؟ */
function wk_ip_in_cidr(string $ip, string $cidr): bool {
    [$net, $bits] = array_pad(explode('/', $cidr, 2), 2, null);
    $a = @inet_pton($ip); $b = @inet_pton($net);
    if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
    $bits = $bits === null ? strlen($a) * 8 : (int) $bits;
    $bytes = intdiv($bits, 8); $rest = $bits % 8;
    if (strncmp($a, $b, $bytes) !== 0) return false;
    if (!$rest) return true;
    $mask = (0xFF << (8 - $rest)) & 0xFF;
    return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
}

/** نطاقات خوادم Cloudflare (https://www.cloudflare.com/ips/). */
function wk_cloudflare_ranges(): array {
    return [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];
}

/**
 * عنوان الزائر الحقيقي. خلف Cloudflare كل الطلبات تأتي من عناوين Cloudflare، فنقرأ CF-Connecting-IP
 * لكن فقط إن كان الطلب قادمًا فعلًا من Cloudflare (وإلا أمكن تزويره). لوسيط آخر: فلتر wk_client_ip.
 */
function wk_client_ip(): string {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0');
    $cf = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
    if ($cf !== '' && filter_var($cf, FILTER_VALIDATE_IP)) {
        foreach (wk_cloudflare_ranges() as $r) if (wk_ip_in_cidr($ip, $r)) { $ip = $cf; break; }
    }
    return (string) apply_filters('wk_client_ip', $ip);
}

function wk_client_ip_key(): string {
    // 3.8.2: عناوين IPv6 تُجمع بشبكتها /64، فلا يتجاوز أحد الحدود بتغيير عنوانه داخل شبكته.
    $ip = wk_client_ip();
    $bin = @inet_pton($ip);
    if ($bin !== false && strlen($bin) === 16) {
        $ip = substr($bin, 0, 12) === str_repeat(chr(0), 10) . chr(255) . chr(255) ? inet_ntop(substr($bin, 12)) : bin2hex(substr($bin, 0, 8)) . '::/64'; // ::ffff:1.2.3.4 = IPv4
    }
    return substr(hash('sha256', $ip . wp_salt('nonce')), 0, 24);
}

/** حد معدّل بسيط عبر transients: true = مسموح. */
function wk_rate_ok(string $bucket, int $max, int $window): bool {
    $key = 'wk_rl_' . md5($bucket . wk_client_ip_key());
    $n = (int) get_transient($key);
    if ($n >= $max) return false;
    set_transient($key, $n + 1, $window);
    return true;
}

/**
 * حارس المشاهدات: سجل واحد لكل زائر يجمع حدّ المحاولات (120 في الدقيقة) وقائمة ما شاهده خلال الساعة،
 * بدل سجلّين منفصلين لكل (زائر، فيديو). يعيد true إن كانت المشاهدة جديدة تُحتسب.
 */
function wk_view_guard(int $id): ?bool {
    $key = 'wk_vg_' . md5(wk_client_ip_key());
    $g = get_transient($key);
    $now = time();
    if (!is_array($g)) $g = ['s' => $now, 'n' => 0, 'v' => []];
    if ($now - $g['s'] >= MINUTE_IN_SECONDS) { $g['s'] = $now; $g['n'] = 0; }
    $g['v'] = array_filter($g['v'], fn($t) => $t > $now);
    // مشاهدة مكرّرة: لا تغيّر شيئًا، فلا نكتب شيئًا.
    if (isset($g['v'][$id])) return false;
    if (++$g['n'] > 120) return null;
    $g['v'][$id] = $now + HOUR_IN_SECONDS;
    $fresh = true;
    if (count($g['v']) > 60) $g['v'] = array_slice($g['v'], -60, null, true);
    set_transient($key, $g, HOUR_IN_SECONDS);
    return $fresh;
}

/** زيادة عدّاد رقمي في بيانات فيديو بأمر واحد على قاعدة البيانات (بلا قراءة ثم كتابة). */
function wk_meta_add(int $id, string $key, int $delta): void {
    global $wpdb;
    $done = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->postmeta} SET meta_value = GREATEST(0, CAST(meta_value AS SIGNED) + %d) WHERE post_id = %d AND meta_key = %s", $delta, $id, $key));
    if (!$done) add_post_meta($id, $key, max(0, $delta), true);
    wp_cache_delete($id, 'post_meta');
}

/**
 * مشاهدات كل يوم (لمخطط الإقبال): صف صغير لكل يوم (wk_dv_YYYY-MM-DD) يُزاد بأمر واحد،
 * بدل إعادة كتابة قائمة الأيام كلها مع كل مشاهدة.
 */
function wk_count_daily_view(): void {
    global $wpdb;
    $name = 'wk_dv_' . wp_date('Y-m-d');
    $done = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = CAST(option_value AS SIGNED) + 1 WHERE option_name = %s", $name));
    if (!$done) add_option($name, 1, '', false);
    if (!get_option('wk_daily_since')) add_option('wk_daily_since', wp_date('Y-m-d'), '', false);
}

/** مشاهدات الأيام: [YYYY-MM-DD => عدد]، مع دمج الصيغة القديمة مرة واحدة وحذف ما مضى عليه أكثر من 400 يوم. */
function wk_daily_views(): array {
    global $wpdb;
    $old = get_option('wk_daily_views', null);
    if (is_array($old)) {
        foreach ($old as $day => $n) if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && !get_option('wk_dv_' . $day)) add_option('wk_dv_' . $day, (int) $n, '', false);
        delete_option('wk_daily_views');
    }
    $cut = 'wk_dv_' . wp_date('Y-m-d', time() - 400 * DAY_IN_SECONDS);
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wk\\_dv\\_%%' AND option_name < %s", $cut));
    $out = [];
    foreach ((array) $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'wk\\_dv\\_%'") as $r) $out[substr($r->option_name, 6)] = (int) $r->option_value;
    return $out;
}

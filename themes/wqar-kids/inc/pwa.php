<?php
if (!defined('ABSPATH')) exit;

/** تثبيت الموقع كتطبيق: ملف التطبيق (manifest)، وعامل خدمة بسيط لا يخزّن شيئًا، ونافذة التثبيت. */
add_action('init', function () {
    add_rewrite_rule('^manifest\.webmanifest$', 'index.php?wk_pwa=manifest', 'top');
    add_rewrite_rule('^sw\.js$', 'index.php?wk_pwa=sw', 'top');
});
add_filter('query_vars', fn($v) => array_merge($v, ['wk_pwa']));

/** مسار الموقع («/» أو «/مجلد/» إن كان ووردبريس في مجلد فرعي). */
function wk_app_base(): string {
    return trailingslashit((string) (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/'));
}

function wk_app_icon(int $size): string {
    $set = wk_icon_set();
    $key = $size >= 512 ? 'any-512' : 'any-192';
    return $set[$key] ?? (get_site_icon_url($size) ?: WK_URI . '/assets/images/' . ($size >= 512 ? 'icon-512.png' : 'icon-192.png'));
}

/** اسم الموقع نصًا صريحًا (ووردبريس يحفظ علامات مثل & و' مرمّزة). */
function wk_app_name(): string {
    return trim(wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES));
}

/** الاسم تحت الأيقونة: كامل إن كان قصيرًا، وإلا كلماته الأولى كاملة بلا قطع كلمة. */
function wk_app_short_name(): string {
    $name = wk_app_name();
    if (mb_strlen($name) <= 12) return $name;
    $short = '';
    foreach (preg_split('/\s+/u', $name) ?: [] as $word) {
        if (mb_strlen(trim($short . ' ' . $word)) > 12) break;
        $short = trim($short . ' ' . $word);
    }
    $short = (string) preg_replace('/[\s|\-–—:،,.&]+$/u', '', $short);
    return $short !== '' ? $short : $name;
}

/* ───────── صور الاختصار ─────────
 * الاختصار شفاف بلا خلفية بطلب المالك، فلا نعلن صورة «maskable» (أندرويد يشترط لها خلفية ويقصّ أطرافها).
 * الآيفون وحده لا يقبل الشفافية ويملؤها بالأسود، فله صورة مصمتة.
 * لذلك تُشتق منها مرة واحدة صور PNG بالمقاس المعلن، بلا مطّ ولا قص، في uploads/wk-icons. اسم الملف يتغيّر بتغيّر الأيقونة أو لون الخلفية. */

/** المقاسات: [الضلع، النوع]. any شفافة، وapple مصمتة. */
function wk_icon_specs(): array {
    return ['any-32' => [32, 'any'], 'any-192' => [192, 'any'], 'any-512' => [512, 'any'], 'apple-180' => [180, 'apple']];
}

/** ملف الأيقونة الأصلي: المرفوعة، وإلا صورة القالب. الضخمة تُستبدل بنسختها الكبيرة (المتناسبة) حفاظًا على الذاكرة. */
function wk_icon_source(): string {
    $id = has_site_icon() ? (int) get_option('site_icon') : 0;
    if (!$id) return WK_DIR . '/assets/images/icon-512.png';
    $file = (string) get_attached_file($id);
    $dim = is_file($file) ? @getimagesize($file) : false;
    if ($dim && $dim[0] * $dim[1] > 4000000) {
        $large = image_get_intermediate_size($id, 'large');
        $file = $large && !empty($large['file']) ? dirname($file) . '/' . wp_basename($large['file']) : '';
        $dim = is_file($file) ? @getimagesize($file) : false;
    }
    return $dim ? $file : '';
}

/** روابط الصور المشتقة، أو مصفوفة فارغة إن تعذّر إنشاؤها (فيبقى الموقع على الصورة الأصلية). */
function wk_icon_set(): array {
    static $memo = [];
    $src = wk_icon_source();
    if ($src === '') return [];
    $bg = sanitize_hex_color((string) wk_setting('install', 'appIconBg', '')) ?: '#ffffff';
    $hash = substr(md5(implode('|', [2, get_option('site_icon'), wp_basename($src), filesize($src), filemtime($src), $bg])), 0, 10);
    if (isset($memo[$hash])) return $memo[$hash];
    $up = wp_upload_dir(null, false);
    $dir = $up['basedir'] . '/wk-icons';
    $set = [];
    $ready = true;
    foreach (wk_icon_specs() as $key => $spec) {
        $set[$key] = set_url_scheme($up['baseurl'] . "/wk-icons/{$hash}-{$key}.png");
        $ready = $ready && is_file("{$dir}/{$hash}-{$key}.png");
    }
    if (!$ready) {
        // العلامة تُكتب قبل العمل: تمنع تكراره من زائرين معًا، وتمنع إعادة المحاولة في كل صفحة إن فشل.
        if (get_transient('wk_icons_' . $hash)) return $memo[$hash] = [];
        set_transient('wk_icons_' . $hash, 1, HOUR_IN_SECONDS);
        try {
            $ready = wk_icon_build($src, $bg, $dir, $hash);
        } catch (Throwable $e) {
            $ready = false;
        }
        if ($ready) delete_transient('wk_icons_' . $hash);
    }
    return $memo[$hash] = $ready ? $set : [];
}

function wk_icon_build(string $src, string $bg, string $dir, string $hash): bool {
    if (!function_exists('imagecreatefromstring') || !function_exists('imagepng') || !wp_mkdir_p($dir)) return false;
    wp_raise_memory_limit('image');
    $im = @imagecreatefromstring((string) file_get_contents($src));
    if (!$im && class_exists('Imagick')) { // صيغة لا تقرؤها GD على هذا الخادم
        $ik = new Imagick($src);
        $ik->setImageFormat('png');
        $im = @imagecreatefromstring($ik->getImageBlob());
    }
    if (!$im) return false;
    imagepalettetotruecolor($im);
    $rgb = array_map('hexdec', str_split(strlen($bg) === 4 ? $bg[1] . $bg[1] . $bg[2] . $bg[2] . $bg[3] . $bg[3] : substr($bg, 1), 2));
    [$edge, $opaque] = wk_icon_measure($im);
    $plate = $edge ?: $rgb;
    $scale = ['any' => 1.0, 'apple' => $opaque ? 1.0 : 0.84];
    foreach (wk_icon_specs() as $key => [$size, $kind]) {
        $out = wk_icon_draw($im, $size, $scale[$kind], $kind === 'any' ? null : $plate);
        $tmp = "{$dir}/{$hash}-{$key}." . wp_generate_password(6, false) . '.tmp';
        if (!imagepng($out, $tmp, 9) || !rename($tmp, "{$dir}/{$hash}-{$key}.png")) { @unlink($tmp); return false; }
    }
    return true;
}

/** يرسم الصورة متناسبة في وسط مربع. $plate لون الخلفية، أو null لخلفية شفافة. */
function wk_icon_draw($im, int $size, float $scale, ?array $plate) {
    $w = imagesx($im); $h = imagesy($im); $k = $size * $scale / max($w, $h);
    $dw = max(1, (int) round($w * $k)); $dh = max(1, (int) round($h * $k));
    $out = imagecreatetruecolor($size, $size);
    imagealphablending($out, false);
    imagesavealpha($out, $plate === null);
    imagefill($out, 0, 0, $plate === null ? imagecolorallocatealpha($out, 255, 255, 255, 127) : imagecolorallocate($out, $plate[0], $plate[1], $plate[2]));
    imagealphablending($out, $plate !== null);
    imagecopyresampled($out, $im, intdiv($size - $dw, 2), intdiv($size - $dh, 2), 0, 0, $dw, $dh, $w, $h);
    return $out;
}

/** يفحص زوايا الصورة: [لون الحافة إن كانت مصمتة بلون واحد، هل هي مصمتة]. */
function wk_icon_measure($im): array {
    $n = 128;
    $s = wk_icon_draw($im, $n, 1.0, null);
    $k = $n / max(imagesx($im), imagesy($im));
    $x0 = (int) ceil(($n - imagesx($im) * $k) / 2); $y0 = (int) ceil(($n - imagesy($im) * $k) / 2);
    $at = fn(int $x, int $y) => array_values(imagecolorsforindex($s, imagecolorat($s, $x, $y)));
    $near = fn(array $a, array $b) => max(abs($a[0] - $b[0]), abs($a[1] - $b[1]), abs($a[2] - $b[2])) <= 12;
    $x1 = $n - 1 - $x0; $y1 = $n - 1 - $y0;
    $corners = [$at($x0 + 1, $y0 + 1), $at($x1 - 1, $y0 + 1), $at($x0 + 1, $y1 - 1), $at($x1 - 1, $y1 - 1)];
    $opaque = max(array_column($corners, 3)) < 8;
    $edge = $opaque && $near($corners[0], $corners[1]) && $near($corners[0], $corners[2]) && $near($corners[0], $corners[3]) ? $corners[0] : null;
    return [$edge, $opaque];
}

/** أيقونات ملف التطبيق. عند تعذّر الاشتقاق: الصورة الأصلية بمقاسها وصيغتها الحقيقيين. */
function wk_manifest_icons(): array {
    $png = fn(string $src, int $size, string $purpose) => ['src' => $src, 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => $purpose];
    if ($set = wk_icon_set()) {
        return [$png($set['any-192'], 192, 'any'), $png($set['any-512'], 512, 'any')];
    }
    if (has_site_icon()) {
        $id = (int) get_option('site_icon');
        $full = wp_get_attachment_image_src($id, 'full');
        $icon = ['src' => $full ? $full[0] : get_site_icon_url(512)];
        if ($full && $full[1] && $full[2]) $icon['sizes'] = "{$full[1]}x{$full[2]}";
        if ($mime = get_post_mime_type($id)) $icon['type'] = $mime;
        return [$icon + ['purpose' => 'any']];
    }
    $dir = WK_URI . '/assets/images/';
    return [$png($dir . 'icon-192.png', 192, 'any'), $png($dir . 'icon-512.png', 512, 'any')];
}

/** وسوم الأيقونة في رأس الصفحة، بدل وسوم ووردبريس (كانت تعلن 32 و192 لصور مقاسها غير ذلك). */
function wk_icon_tags(array $core = []): array {
    $set = wk_icon_set();
    if (!$set && has_site_icon()) return $core;
    $dir = WK_URI . '/assets/images/';
    $set = $set ?: ['any-32' => $dir . 'favicon-32.png', 'any-192' => $dir . 'icon-192.png', 'apple-180' => $dir . 'maskable-512.png'];
    return [
        '<link rel="icon" href="' . esc_url($set['any-32']) . '" sizes="32x32" type="image/png">',
        '<link rel="icon" href="' . esc_url($set['any-192']) . '" sizes="192x192" type="image/png">',
        '<link rel="apple-touch-icon" href="' . esc_url($set['apple-180']) . '">',
        '<meta name="msapplication-TileImage" content="' . esc_url($set['apple-180']) . '">',
    ];
}
add_filter('site_icon_meta_tags', 'wk_icon_tags');

// الأولوية 1: قبل إعادة توجيه ووردبريس «الرابط الأساسي» التي تضيف / في آخر الرابط (/sw.js/)، وعامل الخدمة لا يقبل التحويل.
add_action('template_redirect', function () {
    $what = get_query_var('wk_pwa');
    if (!$what) return;
    if ($what === 'sw') {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: ' . wk_app_base());
        header('Cache-Control: public, max-age=86400'); // يفحصه المتصفح مرة في اليوم (updateViaCache في players.js) لا مع كل صفحة
        // نفس public/sw.js في الموقع القديم: يجعل الموقع قابلًا للتثبيت، ولا يخزّن شيئًا (كل الطلبات تمرّ للشبكة).
        echo "self.addEventListener('install', () => self.skipWaiting());\nself.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));\nself.addEventListener('fetch', () => {});\n";
        exit;
    }
    if ($what === 'hide') { // سفاري يمحو ما تحفظه الصفحة بنفسها بعد 7 أيام، ولا يمحو ما يحفظه الموقع
        $d = isset($_GET['d']) ? min(400, absint($_GET['d'])) : 0;
        status_header(204);
        nocache_headers();
        header('X-LiteSpeed-Cache-Control: no-cache');
        setcookie('wk_pwa_hide', '1', ['expires' => $d ? time() + $d * DAY_IN_SECONDS : 1, 'path' => wk_app_base(), 'secure' => is_ssl(), 'samesite' => 'Lax']);
        exit;
    }
    $in = wk_setting('install', 'appIconBg', '') ?: '#0f1a24';
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=300');
    echo wp_json_encode([
        'name' => wk_app_name(), 'short_name' => wk_app_short_name(), 'description' => wk_setting('site', 'description', get_bloginfo('description')),
        'lang' => 'ar', 'dir' => 'rtl', 'id' => wk_app_base(), 'start_url' => wk_app_base(), 'scope' => wk_app_base(), 'display' => 'standalone',
        'background_color' => $in, 'theme_color' => $in, 'icons' => wk_manifest_icons(),
        // يتيح سؤال المتصفح: هل التطبيق مثبّت؟
        'prefer_related_applications' => false, 'related_applications' => [['platform' => 'webapp', 'url' => home_url('/manifest.webmanifest')]],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}, 1);

add_action('wp_head', function () {
    echo '<link rel="manifest" href="' . esc_url(home_url('/manifest.webmanifest')) . '">' . "\n";
    if (!has_site_icon()) echo implode("\n", wk_icon_tags()) . "\n"; // ومع أيقونة مرفوعة يطبعها ووردبريس عبر المرشّح أعلاه
    // اسم الاختصار: بدونه يأخذ الآيفون عنوان الصفحة المفتوحة («الأذكار | …») لا اسم الموقع.
    echo '<meta name="application-name" content="' . esc_attr(wk_app_name()) . '"><meta name="apple-mobile-web-app-title" content="' . esc_attr(wk_app_short_name()) . '">' . "\n";
    echo '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">' . "\n";
    // حدث التثبيت قد يصل قبل تحميل سكربتات الصفحة: نلتقطه مبكرًا (كما في layout.tsx القديم).
    echo '<script>window.__bip=null;window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.__bip=e;window.dispatchEvent(new Event("bip-ready"))});</script>' . "\n";
}, 2);

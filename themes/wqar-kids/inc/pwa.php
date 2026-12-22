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
    $site = get_site_icon_url($size);
    if ($site) return $site;
    return WK_URI . '/assets/images/' . ($size >= 512 ? 'icon-512.png' : 'icon-192.png');
}

// الأولوية 1: قبل إعادة توجيه ووردبريس «الرابط الأساسي» التي تضيف / في آخر الرابط (/sw.js/)، وعامل الخدمة لا يقبل التحويل.
add_action('template_redirect', function () {
    $what = get_query_var('wk_pwa');
    if (!$what) return;
    if ($what === 'sw') {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: ' . wk_app_base());
        header('Cache-Control: no-cache');
        // نفس public/sw.js في الموقع القديم: يجعل الموقع قابلًا للتثبيت، ولا يخزّن شيئًا (كل الطلبات تمرّ للشبكة).
        echo "self.addEventListener('install', () => self.skipWaiting());\nself.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));\nself.addEventListener('fetch', () => {});\n";
        exit;
    }
    $in = wk_setting('install', 'appIconBg', '') ?: '#0f1a24';
    $name = get_bloginfo('name');
    $icons = [['src' => wk_app_icon(192), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => wk_app_icon(512), 'sizes' => '512x512', 'type' => 'image/png']];
    $icons[] = ['src' => get_site_icon_url(512) ?: WK_URI . '/assets/images/maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'];
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=300');
    echo wp_json_encode([
        'name' => $name, 'short_name' => mb_substr($name, 0, 12), 'description' => wk_setting('site', 'description', get_bloginfo('description')),
        'lang' => 'ar', 'dir' => 'rtl', 'id' => wk_app_base(), 'start_url' => wk_app_base(), 'scope' => wk_app_base(), 'display' => 'standalone',
        'background_color' => $in, 'theme_color' => $in, 'icons' => $icons,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}, 1);

add_action('wp_head', function () {
    echo '<link rel="manifest" href="' . esc_url(home_url('/manifest.webmanifest')) . '">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url(wk_app_icon(192)) . '">' . "\n";
    echo '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">' . "\n";
    // حدث التثبيت قد يصل قبل تحميل سكربتات الصفحة: نلتقطه مبكرًا (كما في layout.tsx القديم).
    echo '<script>window.__bip=null;window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.__bip=e;window.dispatchEvent(new Event("bip-ready"))});</script>' . "\n";
}, 2);

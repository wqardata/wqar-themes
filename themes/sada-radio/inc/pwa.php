<?php
/**
 * تثبيت الموقع كتطبيق (PWA): ملف manifest وعامل خدمة بسيط ونافذة زجاجية تدعو الزائر للتثبيت.
 * الإعدادات: المظهر ← تخصيص ← «تثبيت التطبيق».
 * الملفان يُخدَمان ديناميكيًا من ?sada_pwa=manifest و ?sada_pwa=sw فلا حاجة لتحديث الروابط الدائمة.
 */
if (!defined('ABSPATH')) exit;

function sada_pwa_on() { return (bool) get_theme_mod('sada_pwa_show', true); }

/* مسار الموقع (مثل / أو /radio/) */
function sada_pwa_base() { return (string) (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/'); }

/* روابط manifest وعامل الخدمة نسبية (بلا نطاق ولا http/https): تعمل مهما كان إعداد عنوان ووردبريس (http أمام https، أو www)،
   فلا يُحجب أي منهما بسبب محتوى مختلط أو إعادة توجيه، وهما شرط ليعدّ كروم الموقع قابلًا للتثبيت */
function sada_pwa_url($what) { return sada_pwa_base() . '?sada_pwa=' . rawurlencode($what); }

/* رابط ملف من الموقع نفسه يصير مسارًا نسبيًا، وغيره (شبكة توصيل مثلًا) يبقى كما هو */
function sada_pwa_rel($url) {
    $u = wp_parse_url((string) $url);
    $h = wp_parse_url(home_url('/'), PHP_URL_HOST);
    if (!empty($u['host']) && $h && preg_replace('/^www\./i', '', $u['host']) === preg_replace('/^www\./i', '', $h)) {
        return ($u['path'] ?? '/') . (isset($u['query']) ? '?' . $u['query'] : '');
    }
    return (string) $url;
}

/* أيقونة التطبيق: أيقونة الموقع إن وُجدت، وإلا صورتا الشعار الجاهزتان 192 و512 (يشترطهما كروم ليعدّ الموقع قابلًا للتثبيت) */
function sada_pwa_icons() {
    $icon = (string) get_site_icon_url(512);
    if ($icon !== '') {
        return [
            ['src' => sada_pwa_rel((string) get_site_icon_url(192)), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => sada_pwa_rel($icon), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ];
    }
    $base = get_template_directory_uri() . '/assets/';
    return [
        ['src' => sada_pwa_rel($base . 'pwa-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => sada_pwa_rel($base . 'pwa-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => sada_pwa_rel($base . 'pwa-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ];
}

add_action('template_redirect', function () {
    $w = isset($_GET['sada_pwa']) ? sanitize_key(wp_unslash($_GET['sada_pwa'])) : '';
    if ($w === '' || !sada_pwa_on()) return;
    if ($w === 'hide') { /* سفاري يمحو ما تحفظه الصفحة بنفسها بعد 7 أيام، ولا يمحو ما يحفظه الموقع */
        $d = isset($_GET['d']) ? min(400, absint($_GET['d'])) : 0;
        status_header(204);
        nocache_headers();
        header('X-LiteSpeed-Cache-Control: no-cache');
        setcookie('sada_pwa_hide', '1', ['expires' => $d ? time() + $d * DAY_IN_SECONDS : 1, 'path' => sada_pwa_base(), 'secure' => is_ssl(), 'samesite' => 'Lax']);
        exit;
    }
    header('Cache-Control: public, max-age=' . ($w === 'sw' ? 3600 : 86400));   /* لا يُشغَّل ووردبريس كاملًا من أجلهما مع كل زيارة */
    header('X-LiteSpeed-Cache-Control: public,max-age=86400');
    if ($w === 'manifest') {
        $name = sada_opt('station') ?: get_bloginfo('name');
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo wp_json_encode([
            'name'             => $name,
            'short_name'       => wp_html_excerpt($name, 12, ''),
            'description'      => get_bloginfo('description'),
            'id'               => sada_pwa_base(),
            'start_url'        => sada_pwa_base(),
            'scope'            => sada_pwa_base(),
            'display'          => 'standalone',
            'dir'              => 'rtl',
            'lang'             => 'ar',
            'background_color' => sada_design_color('sada_c_bg'),
            'theme_color'      => sada_design_color('sada_c_bg'),
            'prefer_related_applications' => false,
            'related_applications' => [['platform' => 'webapp', 'url' => home_url('/') . '?sada_pwa=manifest']], /* يتيح سؤال المتصفح: هل التطبيق مثبّت؟ */
            'icons'            => sada_pwa_icons(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($w === 'sw') {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: ' . sada_pwa_base());
        echo "self.addEventListener('install',function(){self.skipWaiting();});\n"
            . "self.addEventListener('activate',function(e){e.waitUntil(self.clients.claim());});\n";
        exit;
    }
}, 1); /* أولوية مبكرة: قبل إعادة التوجيه القانونية، فإعادة التوجيه تُسقط تسجيل عامل الخدمة */

/* يلتقط حدث التثبيت مبكرًا (قبل pwa.js) حتى لو أخّرته إضافة كاش أو تحسين */
add_action('wp_head', function () {
    if (!sada_pwa_on()) return;
    echo '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1">window.sadaBIP=null;window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.sadaBIP=e;if(window.sadaBIPcb)window.sadaBIPcb(e);});</script>' . "\n";
}, 2);

add_filter('script_loader_tag', function ($tag, $handle) {
    if ($handle !== 'sada-pwa') return $tag;
    return preg_replace('/<script(\s[^>]*\ssrc=)/', '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1"$1', $tag, 1);
}, 10, 2);

add_action('wp_head', function () {
    if (!sada_pwa_on()) return;
    $name = sada_opt('station') ?: get_bloginfo('name');
    echo '<link rel="manifest" href="' . esc_url(sada_pwa_url('manifest')) . '">' . "\n";
    echo '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
    echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr($name) . '">' . "\n";
    $ic = (string) get_site_icon_url(180);
    if ($ic === '') $ic = get_template_directory_uri() . '/assets/pwa-192.png';
    echo '<link rel="apple-touch-icon" href="' . esc_url($ic) . '">' . "\n";
}, 3);

add_action('wp_enqueue_scripts', function () {
    if (!sada_pwa_on()) return;
    /* زر «رجوع» في الجوال يغلق نافذة التثبيت أولًا */
    wp_register_script('sada-backclose', get_template_directory_uri() . '/assets/backclose.js', [], wp_get_theme()->get('Version'), true);
    wp_enqueue_script('sada-pwa', get_template_directory_uri() . '/assets/pwa.js', ['sada-backclose'], wp_get_theme()->get('Version'), true);
    wp_localize_script('sada-pwa', 'SADAPWA', [
        'sw'    => sada_pwa_url('sw'),
        'scope' => sada_pwa_base(),
        'delay' => max(0, (int) get_theme_mod('sada_pwa_delay', 4)) * 1000,
        'days'  => max(1, (int) get_theme_mod('sada_pwa_days', 7)),
    ]);
});

add_action('wp_footer', function () {
    if (!sada_pwa_on()) return;
    $name  = sada_opt('station') ?: get_bloginfo('name');
    $title = (string) get_theme_mod('sada_pwa_title', 'ثبّت التطبيق على هاتفك');
    $text  = (string) get_theme_mod('sada_pwa_text', 'استمع إلى الحلقات بسرعة من شاشتك الرئيسية، وبتجربة أنسب بملء الشاشة.');
    $logo  = (string) get_site_icon_url(128);
    if ($logo === '') $logo = get_template_directory_uri() . '/assets/pwa-192.png';
    ?>
<div class="sada-pwa" id="sada-pwa" role="dialog" aria-modal="true" aria-labelledby="sada-pwa-t" data-sw="<?php echo esc_url(sada_pwa_url('sw')); ?>" data-scope="<?php echo esc_attr(sada_pwa_base()); ?>" data-days-ios="<?php echo (int) max(1, (int) get_theme_mod('sada_pwa_days_ios', 30)); ?>" data-delay="<?php echo (int) max(0, (int) get_theme_mod('sada_pwa_delay', 4)) * 1000; ?>" data-days="<?php echo (int) max(1, (int) get_theme_mod('sada_pwa_days', 7)); ?>" hidden>
  <div class="sada-pwa__card">
    <button type="button" class="sada-pwa__x" data-pwa-close aria-label="إغلاق">&times;</button>
    <img class="sada-pwa__logo" src="<?php echo esc_url($logo); ?>" alt="" width="64" height="64">
    <h2 id="sada-pwa-t"><?php echo esc_html($title); ?></h2>
    <p class="sada-pwa__txt"><?php echo esc_html($text); ?></p>
    <div class="sada-pwa__ios" data-pwa-ios hidden>
      <div data-pwa-iph>
        <p>لتثبيت <?php echo esc_html($name); ?> على آيفون وآيباد:</p>
        <ol>
          <li>اضغط زر المشاركة <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V3M8 7l4-4 4 4M5 11v9h14v-9"/></svg> في المتصفح</li>
          <li>اختر «إضافة إلى الشاشة الرئيسية»</li>
        </ol>
      </div>
      <div data-pwa-mac hidden>
        <p>لتثبيت <?php echo esc_html($name); ?> على ماك (سفاري):</p>
        <ol>
          <li>من قائمة «ملف» اختر «إضافة إلى Dock»</li>
          <li>اضغط «إضافة» ليظهر التطبيق في الـ Dock</li>
        </ol>
      </div>
    </div>
    <div class="sada-pwa__ios" data-pwa-desk hidden>
      <p>لتثبيت <?php echo esc_html($name); ?> على حاسوبك:</p>
      <ol>
        <li>اضغط أيقونة التثبيت في شريط العنوان أعلى المتصفح</li>
        <li>أو من القائمة ⋮ اختر «حفظ ومشاركة» ثم «تثبيت الصفحة كتطبيق»</li>
      </ol>
    </div>
    <div class="sada-pwa__ios" data-pwa-and hidden>
      <p>لتثبيت <?php echo esc_html($name); ?> على أندرويد:</p>
      <ol>
        <li>افتح قائمة المتصفح ⋮ (أعلى الشاشة)</li>
        <li>اختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية»</li>
      </ol>
    </div>
    <div class="sada-pwa__act">
      <button type="button" class="sada-pwa__go" data-pwa-install>تثبيت التطبيق</button>
      <button type="button" class="sada-pwa__later sada-pwa__had" data-pwa-had hidden>ثبّته من قبل</button>
      <button type="button" class="sada-pwa__later" data-pwa-close>ليس الآن</button>
    </div>
  </div>
</div>
    <?php
}, 5); /* قبل سكربتات الفوتر كي تكون النافذة في الصفحة عند تشغيل pwa.js */

add_action('customize_register', function ($wp) {
    $wp->add_section('sada_pwa', ['title' => 'تثبيت التطبيق (نافذة زجاجية)', 'priority' => 41]);
    $add = function ($id, $def, $san, $args) use ($wp) {
        $wp->add_setting($id, ['default' => $def, 'sanitize_callback' => $san]);
        $wp->add_control($id, array_merge(['section' => 'sada_pwa'], $args));
    };
    $add('sada_pwa_show', true, function ($v) { return (bool) $v; }, ['type' => 'checkbox', 'label' => 'تفعيل نافذة تثبيت التطبيق']);
    $add('sada_pwa_title', 'ثبّت التطبيق على هاتفك', 'sanitize_text_field', ['type' => 'text', 'label' => 'العنوان']);
    $add('sada_pwa_text', 'استمع إلى الحلقات بسرعة من شاشتك الرئيسية، وبتجربة أنسب بملء الشاشة.', 'sanitize_textarea_field', ['type' => 'textarea', 'label' => 'النص']);
    $add('sada_pwa_delay', 4, 'absint', ['type' => 'number', 'label' => 'تظهر بعد كم ثانية']);
    $add('sada_pwa_days', 7, 'absint', ['type' => 'number', 'label' => 'عند الضغط على «ليس الآن» تُخفى كم يومًا']);
    $add('sada_pwa_days_ios', 30, 'absint', ['type' => 'number', 'label' => 'وعلى آيفون وسفاري كم يومًا (لا يخبران الموقع أن التطبيق مثبّت)']);
    $add('sada_pwa_link', true, function ($v) { return (bool) $v; }, ['type' => 'checkbox', 'label' => 'رابط «ثبّت التطبيق» في أسفل الموقع لمن لم يثبّت']);
});

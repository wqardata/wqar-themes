<?php
if (!defined('ABSPATH')) exit;

/**
 * لوحة الموقع المستقلة: موقعك/lwha — بترتيب لوحات وقار ورواق والإذاعة وشكلها، وبألوان عالم الصغار.
 *
 * هذا الملف: الأقسام، والمسار، وهيكل الصفحة، والبحث، وتنبيه التحديث، وشريط الإدارة في الموقع.
 * نماذج الإعدادات في inc/lwha-settings.php، وصفحات المحتوى والإدارة في inc/lwha-pages.php،
 * و«الفيديوهات» في inc/studio.php، و«الإذاعة والأذان والأذكار والإشعارات» في inc/panel.php.
 */

function wk_lwha_url(string $section = '', array $args = []): string {
    // بلا روابط دائمة لا يعمل /lwha، فنستعمل ?wk_lwha=1.
    $u = get_option('permalink_structure') ? home_url('/lwha/') : add_query_arg('wk_lwha', 1, home_url('/'));
    if ($section) $args = ['s' => $section] + $args;
    return $args ? add_query_arg($args, $u) : $u;
}
function wk_lwha_load(): void {
    foreach (['lwha-pages', 'lwha-settings', 'lwha-theme', 'lwha-mail'] as $f) require_once WK_DIR . '/inc/' . $f . '.php';
}
function wkl_can(): bool { return current_user_can('edit_posts'); }

/**
 * الأقسام: [العنوان، الأيقونة، الصلاحية، المجموعة، الوصف].
 * ترتيب المجموعات وأسماؤها موحدة في لوحات المواقع: الرئيسية ← القسم الخاص بالموقع ← المحتوى ← المظهر ← الإعدادات ← الإدارة.
 */
function wk_lwha_sections(): array {
    $m = 'manage_options';
    $own = trim(wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES)) ?: 'عالم الصغار'; // مجموعة الموقع الخاصة باسمه المكتوب في اللوحة
    return [
        'overview' => ['نظرة عامة', 'dashboard', 'edit_posts', 'الرئيسية', 'ما ينتظرك، والمشاهدات، وأحدث الفيديوهات.'],

        'studio'   => ['الفيديوهات', 'video-alt3', 'edit_posts', $own, ''],
        'series'   => ['المجموعات والتصنيفات', 'playlist-video', 'manage_categories', $own, 'المجموعة الجديدة تُنشأ وحدها عند كتابة اسمها في «الفيديوهات».'],
        'radio'    => ['الإذاعة', 'format-audio', $m, $own, ''],
        'adhan'    => ['الأذان والمواقيت', 'clock', $m, $own, ''],
        'adhkar'   => ['الأذكار', 'book-alt', $m, $own, ''],
        'notices'  => ['الإشعارات', 'megaphone', $m, $own, ''],
        'reports'  => ['البلاغات', 'flag', $m, $own, 'ما أبلغ عنه الزوار من صفحات الفيديو.'],

        'pages'    => ['صفحات الموقع', 'admin-page', $m, 'المحتوى', 'صفحات الإذاعة والأذكار والمواقيت وغيرها، ومكتبة الصور.'],

        'identity' => ['الهوية والمشاركة', 'id', $m, 'المظهر', 'اسم الموقع وشعاره وأيقونته، وما يظهر عند مشاركة روابطه.'],
        'colors'   => ['الألوان والخطوط', 'art', $m, 'المظهر', 'اللون المميّز، وخط اسم الموقع ولونه.'],
        'header'   => ['الترويسة والقوائم', 'align-full-width', $m, 'المظهر', 'الشريط العلوي، وعناصر القائمة الجانبية وشريط الجوال.'],
        'home'     => ['الصفحة الرئيسية', 'admin-home', $m, 'المظهر', 'صفوف الفيديوهات وترتيبها والتبويبات.'],
        'splash'   => ['شاشة الشعار', 'format-image', $m, 'المظهر', 'تظهر مرة واحدة عند فتح الموقع، ولا تتكرر عند التنقل بين صفحاته.'],
        'watch'    => ['صفحة المشاهدة', 'controls-play', $m, 'المظهر', 'المشغّل، والتشغيل التلقائي، وتنبيه درايف.'],

        'social'   => ['وسائل التواصل', 'share', $m, 'الإعدادات', 'بريد التواصل وروابط الدعم، وتظهر في القائمة.'],
        'install'  => ['تثبيت التطبيق', 'smartphone', $m, 'الإعدادات', 'نافذة تدعو الزائر لتثبيت الموقع على جهازه.'],
        'keys'     => ['التكاملات والمفاتيح', 'admin-network', $m, 'الإعدادات', 'ربط الموقع بخدمة Google Drive.'],
        'protect'  => ['الحماية', 'shield', $m, 'الإعدادات', 'ما يحمي الموقع الآن.'],
        'wp'       => ['إعدادات ووردبريس', 'wordpress', $m, 'الإعدادات', 'اللغة والوقت والروابط ومحركات البحث.'],

        'users'    => ['المستخدمون', 'groups', 'create_users', 'الإدارة', 'حسابات من يساعدك في إدارة الموقع. إنشاء الحسابات للزوار مغلق.'],
        'mail'     => ['البريد', 'email', $m, 'الإدارة', 'مرسل رسائل الموقع والتأكد من وصولها.'],
        'theme'    => ['القالب والنسخ', 'layout', $m, 'الإدارة', 'النسخة العاملة والنسخ المحفوظة والرجوع إليها.'],
        'import'   => ['الاستيراد', 'download', $m, 'الإدارة', 'نقل البيانات من الموقع القديم wqar.kids.'],
    ];
}
/** أقسام لها واجهتها الخاصة (وعنوانها ضمنها). */
const WK_LWHA_APPS = ['studio', 'radio', 'adhkar', 'adhan', 'notices'];

function wk_lwha_visible(): array { return array_filter(wk_lwha_sections(), fn($s) => current_user_can($s[2])); }

/* ───────── المسار ───────── */
add_action('init', function () {
    add_rewrite_rule('^lwha/?$', 'index.php?wk_lwha=1', 'top');
});
add_filter('query_vars', fn($v) => array_merge($v, ['wk_lwha']));

/**
 * صفحات ووردبريس تُعرض داخل اللوحة: ?go=مسار نسبي داخل wp-admin.
 * يُقبل اسم ملف من wp-admin ومعه معاملاته فقط، فلا يمكن توجيه الإطار إلى موقع آخر.
 */
function wk_frame_path($p): string {
    $p = ltrim(trim((string) $p), '/');
    if (strpos($p, 'wp-admin/') === 0) $p = substr($p, 9);
    if (strpos($p, '\\') !== false) return '';
    return preg_match('#^[a-z0-9_-]+\.php(\?[^\s<>"]*)?$#i', $p) ? $p : '';
}
function wk_go(string $admin, string $sec = 'overview'): string {
    $rel = wk_frame_path(strpos($admin, admin_url()) === 0 ? substr($admin, strlen(admin_url())) : $admin);
    return $rel !== '' ? wk_lwha_url($sec, ['go' => rawurlencode($rel)]) : wk_lwha_url($sec);
}

/* ───────── رسائل الحفظ (للمستخدم الحالي فقط)، والرجوع إلى اللوحة ───────── */
function wkl_flash($msg = null) {
    $k = 'wkl_flash_' . get_current_user_id();
    if ($msg !== null) { set_transient($k, $msg, 120); return null; }
    $m = get_transient($k);
    if ($m) delete_transient($k);
    return $m;
}
function wk_return_to(string $fallback): string {
    $r = isset($_POST['wk_return']) && is_string($_POST['wk_return']) ? esc_url_raw(wp_unslash($_POST['wk_return'])) : '';
    return ($r && strpos($r, wk_lwha_url()) === 0) ? $r : $fallback;
}
function wk_done(string $msg, string $section, bool $ok = true): void {
    wkl_flash([$ok ? 'ok' : 'error', $msg]);
    wp_safe_redirect(wk_return_to(wk_lwha_url($section)));
    exit;
}

/* ───────── لوحة ووردبريس: رابط واحد للوحة الموقع وإخفاء أقسامه منها ───────── */
add_action('admin_menu', function () {
    foreach (['wk-studio', 'wk-settings', 'wk-radio', 'wk-adhkar', 'wk-adhan', 'wk-display', 'wk-notices', 'edit.php?post_type=wk_video', 'edit.php?post_type=wk_report'] as $m) remove_menu_page($m);
    add_menu_page('لوحة الموقع', 'لوحة الموقع', 'edit_posts', 'wk-lwha', '__return_null', 'dashicons-smiley', 2.5);
}, 99);
add_action('admin_init', function () {
    $page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : '';
    $map = ['wk-lwha' => '', 'wk-studio' => 'studio', 'wk-settings' => 'identity', 'wk-radio' => 'radio', 'wk-adhkar' => 'adhkar', 'wk-adhan' => 'adhan', 'wk-display' => 'home', 'wk-notices' => 'notices', 'wk-import' => 'import'];
    if (wp_doing_ajax() || !isset($map[$page])) return;
    wp_safe_redirect(wk_lwha_url($map[$page])); exit;
}, 1);
add_action('admin_bar_menu', function ($bar) {
    if (wkl_can()) $bar->add_node(['id' => 'wk-lwha', 'title' => 'لوحة الموقع', 'href' => wk_lwha_url()]);
}, 60);

/* ───────── لوحة الموقع هي اللوحة الافتراضية ─────────
 * بعد تسجيل الدخول، وعند فتح /wp-admin/ نفسه، يذهب المشرف إلى /lwha. بقية صفحات ووردبريس كما هي،
 * وزر «ووردبريس الأساسية» يفتح لوحة ووردبريس (?wk-wp=1). */
add_filter('login_redirect', function ($to, $requested, $user) {
    if (!($user instanceof WP_User) || !user_can($user, 'edit_posts')) return $to;
    // نحترم وجهة صريحة غير لوحة ووردبريس الرئيسية (مثل رابط صفحة معيّنة طُلبت قبل الدخول).
    $req = (string) $requested;
    $isDash = $req === '' || untrailingslashit(strtok($req, '?')) === untrailingslashit(admin_url()) || untrailingslashit(strtok($req, '?')) === untrailingslashit(admin_url('index.php'));
    return $isDash ? wk_lwha_url() : $to;
}, 20, 3);
add_action('admin_init', function () {
    global $pagenow;
    if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON) || $pagenow !== 'index.php' || !empty($_GET['page']) || !empty($_GET['wk-wp'])) return;
    if (!wkl_can() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    wp_safe_redirect(wk_lwha_url()); exit;
}, 2);

/* ───────── تنبيه التحديث ───────── */
/** التحديثات المتاحة لمن يملك صلاحيتها: [النص القصير، الشرح، الرابط، العدد]. قراءة مما حفظه آخر فحص، بلا اتصال. */
function wk_updates(): array {
    static $out = null;
    if ($out !== null) return $out;
    $out = [];
    if (current_user_can('update_themes')) {
        $m = get_site_transient('wq_manifest');
        if (is_array($m) && isset($m['version']) && version_compare($m['version'], wq_theme_version(), '>')) {
            $out[] = ['تحديث القالب ' . $m['version'], 'صدر الإصدار ' . $m['version'] . ' من القالب', wk_lwha_url('theme'), 1];
        }
    }
    $d = wp_get_update_data();
    $t = get_site_transient('update_themes');
    $own = isset($t->response) && is_array($t->response) && isset($t->response[get_template()]) ? 1 : 0; // قالبنا له تنبيهه أعلاه
    $n = (int) $d['counts']['plugins'] + max(0, (int) $d['counts']['themes'] - $own) + (int) $d['counts']['translations'];
    if (current_user_can('update_core')) {
        $c = get_site_transient('update_core');
        if (isset($c->updates[0]->response) && $c->updates[0]->response === 'upgrade') $n++;
    }
    if ($n > 0) $out[] = ['تحديثات ووردبريس', 'تحديثات ووردبريس والإضافات: ' . number_format_i18n($n), wk_go('update-core.php'), $n];
    return $out;
}
function wk_updates_links(string $cls, string $txt = ''): void {
    foreach (wk_updates() as $x) {
        echo '<a class="' . esc_attr($cls) . ' wkl-upd" href="' . esc_url($x[2]) . '" title="' . esc_attr($x[1]) . '" aria-label="' . esc_attr($x[1]) . '"><span class="dashicons dashicons-update"></span><b class="wkl-upd__n">' . esc_html(number_format_i18n($x[3])) . '</b><span class="' . esc_attr($txt) . '">' . esc_html($x[0]) . '</span></a>';
    }
}

/* ───────── البحث: الأقسام والبطاقات وكل إعداد باسمه ───────── */
/** محتوى الأقسام التي تبنيها واجهاتها في المتصفح (inc/studio.php وinc/panel.php). */
function wk_index_apps(): array {
    return [
        'studio' => ['إضافة فيديو' => '#new', 'استيراد مجلد من درايف' => '', 'إكمال المدد الناقصة' => ''],
        'radio' => ['ضبط تشغيل الإذاعة' => '', 'ترتيب عشوائي للأناشيد' => '', 'إضافة نشيد' => '', 'استيراد أناشيد من مجلد درايف' => ''],
        'adhan' => ['نافذة الأذان' => '', 'صوت الأذان والتكبيرات' => '', 'التنبيه قبل الأذان' => '', 'تقديم الصلاة أو تأخيرها بالدقائق' => '', 'توجيه الوالدين' => '', 'صورة المسجد' => ''],
        'adhkar' => ['أذكار الصباح' => '', 'أذكار المساء' => '', 'وقت ظهور الأذكار' => '', 'نص تنبيه الأذكار' => ''],
        'pages' => ['مكتبة الصور والملفات' => '', 'إضافة صفحة' => ''],
        'wp' => ['لغة لوحة ووردبريس' => '#f-lang', 'المنطقة الزمنية' => '#f-tz', 'إصلاح الروابط الدائمة' => '#cz-links', 'ظهور الموقع في جوجل ومحركات البحث' => '#f-blog_public', 'التعليقات' => '#f-no_comments', 'بريد إدارة الموقع' => '#cz-mail'],
        'protect' => ['تغيير كلمة السر' => '', 'محاولات الدخول' => ''],
        'users' => ['إنشاء حساب' => '', 'حذف مستخدم أو تغيير صلاحيته' => ''],
        'mail' => ['رسالة تجربة البريد' => '', 'اسم المرسل وعنوانه' => ''],
        'theme' => ['رفع نسخة جديدة من القالب' => '', 'الرجوع إلى نسخة سابقة' => '', 'فحص التحديثات' => '', 'رابط الإنقاذ' => ''],
        'notices' => ['إرسال إشعار جديد' => '', 'الإشعارات المرسلة' => ''],
    ];
}
add_action('wp_ajax_wkl_index', function () {
    check_ajax_referer('wkl_index', 'nonce');
    if (!wkl_can()) wp_send_json_error(null, 403);
    $out = [];
    $txt = fn($h) => trim(html_entity_decode(wp_strip_all_tags($h), ENT_QUOTES, 'UTF-8'));
    foreach (wk_lwha_visible() as $k => $s) {
        $url = wk_lwha_url($k);
        $out[] = [$s[0], $s[3], $url];
        foreach (wk_index_apps()[$k] ?? [] as $label => $hash) $out[] = [$label, $s[0], $url . $hash];
        // نماذج الإعدادات: تُقرأ أسماؤها من الصفحة نفسها، فلا يتأخر البحث عن إعداد جديد.
        if (!isset(wk_setting_pages()[$k])) continue;
        ob_start();
        wk_lwha_section($k);
        $html = (string) ob_get_clean();
        $card = '';
        preg_match_all('#<section [^>]*id="(cz-[^"]+)"[^>]*>.*?<h2>(.*?)</h2>|<(?:label|div) [^>]*id="(f-[^"]+)"[^>]*>(?:<input[^>]*>)*\s*(?:<span[^>]*>)?([^<]+)#su', $html, $mm, PREG_SET_ORDER);
        foreach ($mm as $m) {
            if ($m[1] !== '') { $card = $txt($m[2]); $out[] = [$card, $s[0], $url . '#' . $m[1]]; }
            elseif (($label = $txt($m[4])) !== '') $out[] = [$label, $s[0] . ' ← ' . $card, $url . '#' . $m[3]];
        }
    }
    wp_send_json_success($out, null, JSON_UNESCAPED_UNICODE);
});

/* ───────── الصفحة ───────── */
add_action('template_redirect', function () {
    if (!get_query_var('wk_lwha')) return;
    if (!is_user_logged_in()) auth_redirect();
    if (!wkl_can()) wp_die('هذه اللوحة للمشرفين فقط.', 'غير مصرّح', ['response' => 403]);
    nocache_headers();
    send_frame_options_header();
    $sec = isset($_GET['s']) && is_string($_GET['s']) ? sanitize_key($_GET['s']) : 'overview';
    $sec = ['site' => 'identity', 'display' => 'home'][$sec] ?? $sec; // أسماء الأقسام قبل 3.9
    $go = isset($_GET['go']) && is_string($_GET['go']) ? wk_frame_path(wp_unslash($_GET['go'])) : '';
    // صفحة داخل إطار اللوحة طلبت اللوحة نفسها (مثل «تعديل الفيديو»): تُفتح في النافذة كلها لا داخل الإطار.
    if (($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'iframe') {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><script>top.location.href=' . wp_json_encode(esc_url_raw($go !== '' ? wk_go($go, $sec) : wk_lwha_url($sec))) . '+location.hash;</script>';
        exit;
    }
    require_once ABSPATH . 'wp-admin/includes/template.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    require_once ABSPATH . 'wp-admin/includes/translation-install.php';
    foreach (['admin', 'import', 'studio', 'panel'] as $f) require_once WK_DIR . '/inc/' . $f . '.php';
    wk_lwha_load();
    $sections = wk_lwha_visible();
    if (!isset($sections[$sec])) $sec = (string) array_key_first($sections);
    wk_lwha_render($sec, $sections, $go);
    exit;
});

/** لون أغمق من $hex حتى يُقرأ النص الأبيض فوقه (تباين 4.5 فأكثر). */
function wk_readable(string $hex): string {
    $c = array_map('hexdec', str_split(substr($hex, 1), 2));
    for ($i = 0; $i < 20; $i++) {
        $l = array_map(function ($v) { $v /= 255; return $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4); }, $c);
        if (1.05 / (0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2] + 0.05) >= 4.5) break;
        $c = array_map(fn($v) => $v * 0.92, $c);
    }
    return vsprintf('#%02x%02x%02x', array_map('intval', $c));
}
/** ألوان اللوحة من اللون المميّز للموقع: هو للأزرار، ودرجة داكنة منه للقائمة، والأصفر للتنبيه. */
function wk_lwha_css(): string {
    $a = (string) (wk_colors()['light']['accent'] ?? '');
    $a = wk_readable(preg_match('/^#[0-9a-f]{6}$/i', $a) ? $a : '#087a68');
    $d = vsprintf('#%02x%02x%02x', array_map(fn($h) => (int) (hexdec($h) * 0.55), str_split(substr($a, 1), 2)));
    return ':root{--wkl-acc:' . $a . ';--wkl-acc2:' . $d . '}';
}

function wk_lwha_render(string $sec, array $sections, string $frame = ''): void {
    // سكربت الرموز التعبيرية القديم في ووردبريس يطلق تنبيه «مهجور» مع wp_print_styles.
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    $v = WK_VERSION;
    wp_enqueue_style('dashicons');
    wp_enqueue_style('wk-fonts', WK_URI . '/assets/fonts.css', [], $v);
    wp_enqueue_style('wk-lwha', WK_URI . '/assets/lwha.css', ['wk-fonts'], $v);
    wp_add_inline_style('wk-lwha', wk_lwha_css());
    wp_enqueue_script('wk-lwha', WK_URI . '/assets/js/lwha.js', [], $v, true);
    if ($frame === '') {
        if ($sec === 'studio') wk_studio_assets('toplevel_page_wk-studio');
        elseif (in_array($sec, WK_LWHA_APPS, true)) wk_panel_assets('toplevel_page_wk-' . $sec);
        else {
            wp_enqueue_script('wk-admin', WK_URI . '/assets/js/admin.js', [], $v, true);
            if (in_array($sec, ['identity', 'splash'], true)) wp_enqueue_media();
        }
    }
    $user = wp_get_current_user();
    // أيقونة الموقع أولًا كبقية المواقع: شعار الترويسة قد يكون أبيض فلا يظهر على الشريط الأبيض.
    $logo = get_site_icon_url(192) ?: (has_custom_logo() ? wp_get_attachment_image_url((int) get_theme_mod('custom_logo'), 'medium') : '');
    $flash = wkl_flash();
    // رسالة أداة الرفع القديمة بعد تثبيت هذا الإصدار منها (3.8.3 ← 3.9).
    if (!$flash && ($_GET['wkv'] ?? '') === 'ok' && $sec === 'theme') $flash = ['ok', 'ثُبّتت النسخة ' . WK_VERSION . '، وحُفظت السابقة.'];
    [$title, $icon, , , $desc] = $sections[$sec];
    ?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html($title . ' — لوحة ' . get_bloginfo('name')); ?></title>
<?php wp_print_styles(); ?>
<script>var ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;</script>
</head>
<body class="wkl wkl--<?php echo esc_attr($sec . ($frame !== '' ? ' wkl--frame' : '')); ?>">
<header class="wkl-top">
    <button type="button" class="wkl-menu" aria-label="القائمة" aria-expanded="false" data-wkl-menu><span class="dashicons dashicons-menu-alt3"></span></button>
    <a class="wkl-brand" href="<?php echo esc_url(wk_lwha_url()); ?>">
        <?php if ($logo) : ?><img src="<?php echo esc_url($logo); ?>" alt=""><?php endif; ?>
        <span><b><?php bloginfo('name'); ?></b><small>لوحة الموقع</small></span>
    </a>
    <span class="wkl-gap"></span>
    <?php wk_updates_links('wkl-link'); ?>
    <a class="wkl-link" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span><span>الموقع</span></a>
    <?php if (current_user_can('manage_options')) : ?><a class="wkl-link" href="<?php echo esc_url(admin_url('index.php?wk-wp=1')); ?>" title="فتح لوحة ووردبريس الأساسية"><span class="dashicons dashicons-wordpress"></span><span>ووردبريس الأساسية</span></a><?php endif; ?>
    <span class="wkl-user"><?php echo get_avatar($user->ID, 28, '', ''); ?><span><?php echo esc_html($user->display_name); ?></span></span>
</header>
<nav class="wkl-side" aria-label="أقسام اللوحة">
    <form class="wkl-find" role="search" data-wkl-find data-nonce="<?php echo esc_attr(wp_create_nonce('wkl_index')); ?>"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" placeholder="ابحث عن قسم أو إعداد" aria-label="ابحث عن قسم أو إعداد" autocomplete="off"></form>
    <div class="wkl-found" data-wkl-found aria-live="polite" hidden></div>
    <div class="wkl-nav">
<?php
    $grp = '';
    foreach ($sections as $k => $s) {
        if ($s[3] !== $grp) { $grp = $s[3]; echo '<p class="wkl-side__grp">' . esc_html($grp) . '</p>'; }
        printf('<a href="%s"%s><span class="dashicons dashicons-%s"></span><span>%s</span></a>', esc_url(wk_lwha_url($k)), $k === $sec ? ' class="on" aria-current="page"' : '', esc_attr($s[1]), esc_html($s[0]));
    }
?>
    <a class="wkl-out" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><span class="dashicons dashicons-exit"></span><span>تسجيل الخروج</span></a>
    </div>
</nav>
<div class="wkl-scrim" data-wkl-scrim></div>
<main class="wkl-main">
<?php
    if ($frame !== '') {
        ?>
    <div class="wkl-framebar">
        <a class="wkl-btn wkl-btn--ghost" href="<?php echo esc_url(wk_lwha_url($sec)); ?>"><span class="dashicons dashicons-arrow-right-alt2"></span> <?php echo esc_html($title); ?></a>
        <span class="wkl-framebar__t" data-wkl-ftitle></span>
        <span class="wkl-gap"></span>
        <span class="wkl-framebar__load" data-wkl-fload hidden>جارٍ التحميل…</span>
    </div>
    <iframe class="wkl-frame" data-wkl-frame data-sec="<?php echo esc_attr($sec); ?>" data-base="<?php echo esc_attr(untrailingslashit(admin_url())); ?>" src="<?php echo esc_url(admin_url($frame)); ?>" title="<?php echo esc_attr($title); ?>"></iframe>
<?php
    } else {
        if (!in_array($sec, WK_LWHA_APPS, true)) echo '<header class="wkl-head"><span class="dashicons dashicons-' . esc_attr($icon) . '" aria-hidden="true"></span><div><h1>' . esc_html($title) . '</h1><p>' . esc_html($desc) . '</p></div></header>';
        if (is_array($flash)) echo '<div class="wkl-flash wkl-flash--' . esc_attr($flash[0]) . '" role="status">' . esc_html($flash[1]) . '</div>';
        ob_start();
        wk_lwha_section($sec);
        // النماذج ترجع إلى اللوحة بعد الحفظ.
        $ret = '<input type="hidden" name="wk_return" value="' . esc_attr(wk_lwha_url($sec)) . '">';
        echo preg_replace('#(<form\b[^>]*admin-post\.php[^>]*>)#', '$1' . $ret, (string) ob_get_clean()); // phpcs:ignore — مخرجات دوال القالب نفسها مهرَّبة.
    }
?>
</main>
<?php
    if (did_action('wp_enqueue_media')) wp_print_media_templates();
    wp_print_scripts();
    wp_print_footer_scripts();
?>
</body>
</html>
<?php
}

function wk_lwha_section(string $sec): void {
    if (isset(wk_setting_pages()[$sec])) { wk_setting_page($sec); return; }
    switch ($sec) {
        case 'studio': wk_studio_page(); break;
        case 'radio': case 'adhkar': case 'adhan': case 'notices': wk_panel_page($sec); break;
        case 'import': wk_import_page(); break;
        case 'reports': wk_lwha_reports(); break;
        case 'series': wk_lwha_series(); break;
        case 'pages': wk_lwha_pages(); break;
        case 'protect': wk_lwha_protect(); break;
        case 'wp': wk_lwha_wp(); break;
        case 'users': wk_lwha_users(); break;
        case 'mail': wkl_mail_page(); break;
        case 'theme': wkl_theme_page(); break;
        default: wk_lwha_overview();
    }
}

/* ───────── صفحات ووردبريس داخل إطار اللوحة ─────────
 * تُخفى قوائم ووردبريس وشريطها وتذييلها فتبدو الصفحة جزءًا من اللوحة. روابط الإدارة تبقى في الإطار،
 * وروابط الموقع تُفتح في تبويب جديد، ورابط «الرئيسية» في ووردبريس يعيد إلى اللوحة. */
add_action('admin_head', function () {
    if (!wkl_can()) return;
    ?>
<script>(function(){try{if(window.top!==window.self&&window.top.document.body.classList.contains('wkl')){document.documentElement.classList.add('wkl-embed');}}catch(e){}})();</script>
<style>
html.wkl-embed.wp-toolbar{padding-top:0!important}
.wkl-embed #wpadminbar,.wkl-embed #adminmenumain,.wkl-embed #adminmenuback,.wkl-embed #adminmenuwrap,.wkl-embed #wpfooter,.wkl-embed #screen-meta-links .contextual-help-link-wrap{display:none!important}
.wkl-embed #wpcontent,.wkl-embed #wpfooter{margin-right:0!important;margin-left:0!important}
.wkl-embed #wpbody-content{padding-bottom:20px}
.wkl-embed .wrap{margin-top:14px}
</style>
<?php
}, 0);
add_action('admin_print_footer_scripts', function () {
    if (!wkl_can()) return;
    ?>
<script>(function(){
if(!document.documentElement.classList.contains('wkl-embed'))return;
var admin=<?php echo wp_json_encode(untrailingslashit(admin_url())); ?>,panel=<?php echo wp_json_encode(wk_lwha_url()); ?>;
document.addEventListener('click',function(e){
	var a=e.target.closest?e.target.closest('a[href]'):null; if(!a||e.defaultPrevented)return;
	var h=a.href; if(!h||h.indexOf('javascript:')===0||a.getAttribute('href').charAt(0)==='#')return;
	if(/\/wp-admin\/(index\.php)?(\?.*)?$/.test(h.split('#')[0])&&h.indexOf('wk-wp=1')<0){e.preventDefault();top.location.href=panel;return;}
	if(h.indexOf(admin+'/')!==0&&h!==admin){a.target='_blank';a.rel='noopener';}
},true);
})();</script>
<?php
}, 99);

/* ───────── شريط الإدارة أعلى الموقع (بدل شريط ووردبريس وزر الأدوات العائم) ─────────
 * لا يُطبع للزوار. ارتفاعه يُضاف إلى --top التي تُحسب منها أماكن الترويسة والقائمة والنوافذ، فلا يغطي شيئًا. */
function wk_bar_on(): bool { return !is_admin() && is_user_logged_in() && wkl_can() && !get_query_var('wk_lwha'); }
add_filter('body_class', function ($c) { if (wk_bar_on()) $c[] = 'wkl-has-bar'; return $c; });
add_action('wp_enqueue_scripts', function () { if (wk_bar_on()) wp_enqueue_style('dashicons'); });
add_action('wp_head', function () {
    if (!wk_bar_on()) return;
    echo '<style id="wkl-bar-css">' . wk_lwha_css() . '
:root{--wkl-bar:34px;--top:calc(56px + var(--wkl-bar))}
.top{padding-top:calc(var(--wkl-bar) + env(safe-area-inset-top,0px))}
.wkl-bar{position:fixed;top:0;inset-inline:0;z-index:25;height:calc(var(--wkl-bar) + env(safe-area-inset-top,0px));padding:env(safe-area-inset-top,0px) 10px 0;display:flex;align-items:center;gap:2px;background:var(--wkl-acc2);color:#fff;font-size:13px;line-height:1;direction:rtl}
.wkl-bar a,.wkl-bar button{display:inline-flex;align-items:center;gap:6px;height:var(--wkl-bar);padding:0 10px;color:#fff;background:none;border:0;font:inherit;cursor:pointer;white-space:nowrap}
.wkl-bar a:hover,.wkl-bar a:focus-visible,.wkl-bar__dd:hover>button,.wkl-bar__dd:focus-within>button{background:rgba(255,255,255,.14)}
.wkl-bar .dashicons{font-size:17px;width:17px;height:17px;line-height:1}
.wkl-bar__home{font-weight:700}.wkl-bar__home .dashicons{color:#ffb02e}
.wkl-bar__gap{flex:1}
.wkl-upd__n{min-width:18px;padding:2px 5px;border-radius:9px;background:#ffb02e;color:#2b1d00;font-size:11px;line-height:14px;text-align:center}
.wkl-bar__dd{position:relative}
.wkl-bar__dd ul{display:none;position:absolute;top:var(--wkl-bar);inset-inline-start:0;min-width:190px;padding:6px 0;background:var(--wkl-acc2);box-shadow:0 8px 20px rgba(0,0,0,.25);border-radius:0 0 12px 12px}
.wkl-bar__gap~.wkl-bar__dd ul{inset-inline:auto 0}
.wkl-bar__dd:hover ul,.wkl-bar__dd:focus-within ul{display:block}
.wkl-bar__dd ul a{display:flex;height:36px}
.wkl-bar img{width:20px;height:20px;border-radius:50%}
@media (max-width:899px){:root{--wkl-bar:40px}.wkl-bar{gap:0;padding-inline:4px}.wkl-bar__t{display:none}}
@media (max-width:480px){.wkl-upd~.wkl-upd{display:none}}
@media print{.wkl-bar{display:none}}
</style>' . "\n";
}, 99);
add_action('wp_body_open', function () {
    if (!wk_bar_on()) return;
    $u = wp_get_current_user();
    $obj = get_queried_object();
    $edit = [];
    if (is_singular('wk_video') && current_user_can('edit_post', $obj->ID)) $edit = [wk_lwha_url('studio') . '#edit-' . $obj->ID, 'تعديل هذا الفيديو'];
    elseif (is_page() && $obj instanceof WP_Post && current_user_can('manage_options')) $edit = [wk_go('post.php?post=' . $obj->ID . '&action=edit', 'pages'), 'تعديل هذه الصفحة'];
    elseif (is_tax() && $obj instanceof WP_Term && current_user_can('edit_term', $obj->term_id)) $edit = [wk_go(wk_term_path($obj), 'series'), is_tax('wk_series') ? 'تعديل هذه المجموعة' : 'تعديل هذا التصنيف'];
    $admin = current_user_can('manage_options');
    ?>
<div class="wkl-bar" role="navigation" aria-label="شريط الإدارة">
    <a class="wkl-bar__home" href="<?php echo esc_url(wk_lwha_url()); ?>"><span class="dashicons dashicons-layout"></span><span>لوحة الموقع</span></a>
    <a href="<?php echo esc_url(wk_lwha_url('studio')); ?>" title="الفيديوهات"><span class="dashicons dashicons-video-alt3"></span><span class="wkl-bar__t">الفيديوهات</span></a>
    <div class="wkl-bar__dd"><button type="button" aria-haspopup="true" title="جديد"><span class="dashicons dashicons-plus-alt2"></span><span class="wkl-bar__t">جديد</span></button>
        <ul><li><a href="<?php echo esc_url(wk_lwha_url('studio') . '#new'); ?>">فيديو</a></li><?php if ($admin) : ?><li><a href="<?php echo esc_url(wk_lwha_url('notices')); ?>">إشعار</a></li><li><a href="<?php echo esc_url(wk_lwha_url('radio')); ?>">نشيد في الإذاعة</a></li><?php endif; ?></ul>
    </div>
    <?php if ($edit) : ?><a href="<?php echo esc_url($edit[0]); ?>" title="<?php echo esc_attr($edit[1]); ?>"><span class="dashicons dashicons-edit"></span><span class="wkl-bar__t"><?php echo esc_html($edit[1]); ?></span></a><?php endif; ?>
    <?php if ($admin) : ?><a href="<?php echo esc_url(wk_lwha_url('home')); ?>" title="الإعدادات"><span class="dashicons dashicons-admin-generic"></span><span class="wkl-bar__t">الإعدادات</span></a><?php endif; ?>
    <?php wk_updates_links('wkl-bar__upd', 'wkl-bar__t'); ?>
    <span class="wkl-bar__gap"></span>
    <div class="wkl-bar__dd"><button type="button" aria-haspopup="true" title="<?php echo esc_attr($u->display_name); ?>"><?php echo get_avatar($u->ID, 20, '', ''); ?><span class="wkl-bar__t"><?php echo esc_html($u->display_name); ?></span></button>
        <ul><?php if ($admin) : ?><li><a href="<?php echo esc_url(admin_url('index.php?wk-wp=1')); ?>">ووردبريس الأساسية</a></li><?php endif; ?><li><a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">تسجيل الخروج</a></li></ul>
    </div>
</div>
<?php
}, 0);
/** صفحة تعديل المجموعة أو التصنيف في ووردبريس. */
function wk_term_path(WP_Term $t): string { return 'term.php?taxonomy=' . $t->taxonomy . '&tag_ID=' . $t->term_id . '&post_type=wk_video'; }

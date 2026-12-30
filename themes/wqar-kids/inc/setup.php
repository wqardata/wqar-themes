<?php
if (!defined('ABSPATH')) exit;

add_action('after_setup_theme', function () {
    load_theme_textdomain('wqar-kids', WK_DIR . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['height' => 64, 'width' => 220, 'flex-width' => true, 'flex-height' => true]);
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('responsive-embeds');
    register_nav_menus(['footer' => 'روابط التذييل']);
});

/** الصفحات التي يحتاجها القالب: تُنشأ مرة واحدة عند التفعيل بقوالبها. */
function wk_required_pages(): array {
    return [
        'shorts'    => ['المقاطع القصيرة', 'shorts'],
        'radio'     => ['الإذاعة', 'radio'],
        'adhkar'    => ['الأذكار', 'adhkar'],
        'prayer'    => ['مواقيت الصلاة', 'prayer-times'],
        'history'   => ['سجل المشاهدة', 'history'],
        'series'    => ['المجموعات', 'all-series'],
        'downloads' => ['التنزيلات', 'downloads'],
    ];
}

/** ينشئ الصفحات غير الموجودة وحدها. */
function wk_create_pages(): void {
    foreach (wk_required_pages() as $tpl => [$title, $slug]) {
        $file = 'page-templates/' . $tpl . '.php';
        $found = get_pages(['meta_key' => '_wp_page_template', 'meta_value' => $file, 'number' => 1, 'post_status' => 'publish,draft,private']);
        if ($found) continue;
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => '']);
        if ($id && !is_wp_error($id)) update_post_meta($id, '_wp_page_template', $file);
    }
}

add_action('after_switch_theme', function () {
    wk_create_pages();
    if (get_option('wk_settings') === false) add_option('wk_settings', wk_clean_settings([]));
    flush_rewrite_rules();
});

add_action('wp_enqueue_scripts', function () {
    // الخطوط من ملفات القالب، وتشمل خطوط اسم الموقع. المتصفح لا ينزّل ملف خط إلا إن استُعمل في الصفحة (Amiri للأذكار فقط).
    wp_enqueue_style('wk-fonts', WK_URI . '/assets/fonts.css', [], WK_VERSION);
    wp_enqueue_style('wk-style', get_stylesheet_uri(), ['wk-fonts'], WK_VERSION);
    wp_enqueue_style('wk-site', WK_URI . '/assets/site.css', ['wk-style'], WK_VERSION);
    wp_enqueue_style('wk-player', WK_URI . '/assets/player.css', ['wk-site'], WK_VERSION);
    wp_add_inline_style('wk-player', wk_color_css() . wk_brand_css());

    wp_enqueue_script('wk-core', WK_URI . '/assets/js/core.js', [], WK_VERSION, true);
    wp_enqueue_script('wk-app', WK_URI . '/assets/js/app.js', ['wk-core'], WK_VERSION, true);
    wp_enqueue_script('wk-players', WK_URI . '/assets/js/players.js', ['wk-app'], WK_VERSION, true);
    $s = wk_settings();
    $user = wp_get_current_user();
    wp_localize_script('wk-app', 'WK', [
        'rest'      => esc_url_raw(rest_url('wk/v1/')),
        'nonce'     => wp_create_nonce('wp_rest'),
        'home'      => home_url('/'),
        'theme'     => WK_URI,
        'loggedIn'  => is_user_logged_in(),
        'isAdmin'   => current_user_can('manage_options'),
        'userName'  => $user->exists() ? $user->display_name : '',
        'adhan'     => $s['adhan'],
        'adhkar'    => $s['adhkar'],
        // قائمة الأناشيد كاملة لصفحة الإذاعة فقط (مشغّلها هو الوحيد الذي يستعملها)، لا لكل صفحات الموقع.
        'radio'     => is_page_template('page-templates/radio.php') ? $s['radio'] : ['items' => []] + $s['radio'],
        'noticeCount' => $s['site']['noticeCount'],
        'driveKey'  => $s['site']['driveApiKey'],
        'watch'     => $s['watchPage'],
        'install'   => $s['install'] + ['icon' => wk_app_icon(192), 'sw' => home_url('/sw.js'), 'isHome' => is_front_page()],
        'notices'   => wk_notices_for_visitor(),
        'logo'      => has_custom_logo() ? (string) wp_get_attachment_image_url((int) get_theme_mod('custom_logo'), 'medium') : '',
        'showName'  => (bool) $s['site']['showName'],
        'siteName'  => get_bloginfo('name'),
        'pages'     => array_map(fn($t) => wk_page_url($t), array_combine(array_keys(wk_required_pages()), array_keys(wk_required_pages()))),
        'mosque'    => WK_URI . '/assets/images/mosque.svg',
        // شارة «جديد» في البطاقات التي يرسمها المتصفح: يحسبها من وقت نشر الفيديو، فتنتهي في موعدها ولو كانت البيانات مخزّنة.
        'fresh'     => $s['display']['newBadge'] ? ['days' => $s['display']['newBadgeDays'], 'text' => $s['display']['newBadgeText']] : null,
        'ownDomain' => WK_OWN_DOMAIN,
        'postId'    => is_singular('wk_video') ? get_queried_object_id() : 0,
        // للمشغّل المصغّر (lib/miniPlayer.tsx في الموقع القديم): بيانات الفيديو الحالي، وصفحات لها مشغّلها الخاص فيُغلق عندها.
        'video'     => is_singular('wk_video') ? (function () { $v = wk_video(get_queried_object()); return ['id' => $v['id'], 'title' => $v['title'], 'series' => $v['series'] ? $v['series']->name : '', 'drive' => $v['driveId'], 'yt' => $v['youtubeId'], 'url' => $v['url'], 'custom' => (bool) wk_setting('site', 'customPlayer', true)]; })() : null,
        'ownPlayer' => is_page_template('page-templates/shorts.php') || is_page_template('page-templates/radio.php'),
    ]);
});

/** متغيرات الألوان من الإعدادات (تشمل ألوان الموقع القديم بعد الاستيراد). */
function wk_color_css(): string {
    $c = wk_colors();
    $vars = function (array $set): string {
        $map = ['bg' => '--bg', 'surface' => '--surface', 'ink' => '--ink', 'mute' => '--mute', 'line' => '--line', 'accent' => '--accent', 'accentInk' => '--accent-ink'];
        $out = '';
        foreach ($map as $k => $v) if (!empty($set[$k]) && preg_match('/^#[0-9a-f]{6}$/i', $set[$k])) $out .= $v . ':' . $set[$k] . ';';
        return $out;
    };
    $l = $vars($c['light'] ?? []); $d = $vars($c['dark'] ?? []);
    $css = $l ? ':root{' . $l . '}' : '';
    if ($d) $css .= '@media (prefers-color-scheme:dark){:root:not([data-theme="light"]){' . $d . '}}:root[data-theme="dark"]{' . $d . '}';
    return $css;
}

/** خفّة الصفحة: سكربت الرموز التعبيرية القديم في ووردبريس غير لازم (المتصفحات الحديثة تعرضها)، وتنسيق المكوّنات لا يلزم إلا لصفحة فيها مكوّنات. */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
add_action('wp_enqueue_scripts', function () {
    if (is_singular() && has_blocks()) return;
    foreach (['wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles'] as $h) wp_dequeue_style($h);
}, 100);

add_action('wp_head', function () {
    echo '<link rel="preload" href="' . esc_url(WK_URI . '/assets/fonts/readex-arabic.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
    // الوضع الداكن/الفاتح المحفوظ قبل الرسم (بلا وميض).
    echo "<script>try{var m=localStorage.getItem('wk-mode');if(m==='light'||m==='dark')document.documentElement.setAttribute('data-theme',m);if(localStorage.getItem('wk-side')==='mini')document.documentElement.setAttribute('data-side','mini')}catch(e){}</script>\n";
    $bar = wk_look() === 'play' ? [wk_look_sky('light'), wk_look_sky('dark')] : ['#f2f6f4', '#0f1a24'];
    echo '<meta name="theme-color" content="' . esc_attr($bar[0]) . '" media="(prefers-color-scheme: light)">' . "\n";
    echo '<meta name="theme-color" content="' . esc_attr($bar[1]) . '" media="(prefers-color-scheme: dark)">' . "\n";
    wk_share_meta();
}, 1);

/** البحث يشمل الفيديوهات فقط. */
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() || !$q->is_main_query()) return;
    if ($q->is_search()) $q->set('post_type', ['wk_video']);
    if ($q->is_tax(['wk_series', 'wk_category']) || $q->is_post_type_archive('wk_video')) $q->set('posts_per_page', 36);
    // صفحة التصنيف و«الجديد» بلا المقاطع القصيرة، كتبويبَي التصنيف و«الجديد» في الرئيسية (لها صفحتها وقسمها).
    if ($q->is_tax('wk_category') || $q->is_post_type_archive('wk_video')) {
        $q->set('meta_query', ['relation' => 'OR', ['key' => 'wk_is_short', 'compare' => 'NOT EXISTS'], ['key' => 'wk_is_short', 'value' => '1', 'compare' => '!=']]);
    }
});

add_filter('body_class', function ($c) {
    if (is_page_template('page-templates/shorts.php')) $c[] = 'is-shorts';
    return $c;
});

/** كل عناصر القائمة الممكنة بترتيبها (بأسماء الموقع القديم وأيقوناته): [الأيقونة، النص]. */
function wk_nav_all(): array {
    return [
        'home' => ['home', 'الرئيسية'], 'shorts' => ['bolt', 'قصيرة'], 'series' => ['stack', 'مجموعاتي'], 'radio' => ['radio', 'إذاعة'],
        'history' => ['history', 'سجل المشاهدة'], 'new' => ['spark', 'الجديد'], 'adhkar' => ['book', 'الأذكار'], 'prayer' => ['mosque', 'المواقيت'],
        'downloads' => ['down', 'التنزيلات'],
    ];
}

/** القسم الثاني من القائمة (moreItems): الصفحات غير الظاهرة في القائمة الرئيسية، ثم روابط الدعم والتواصل. */
function wk_more_items(): array {
    if (!wk_setting('site', 'moreShow', true)) return [];
    $on = wk_setting('site', 'nav', []);
    $more = wk_setting('site', 'navMore', []);
    $out = [];
    foreach (wk_nav_all() as $key => [$icon, $label]) {
        if (!empty($on[$key]) || empty($more[$key])) continue;
        if ($key === 'downloads' && !wk_setting('site', 'downloads', true)) continue;
        switch ($key) {
            case 'home': $url = home_url('/'); $active = is_front_page(); break;
            case 'new': $url = get_post_type_archive_link('wk_video'); $active = is_post_type_archive('wk_video'); break;
            case 'series': $url = wk_page_url('series'); $active = is_page_template('page-templates/series.php') || is_tax('wk_series'); break;
            default: $url = wk_page_url($key); $active = is_page_template('page-templates/' . $key . '.php');
        }
        $out[] = [$icon, $label, $url, $active];
    }
    if (!empty($more['support'])) foreach (wk_setting('site', 'supportLinks', []) as $l) if (!empty($l['url'])) $out[] = ['gift', $l['label'] ?: 'ادعمنا', $l['url'], false];
    $mail = wk_setting('site', 'contactEmail', '');
    if ($mail && !empty($more['contact'])) $out[] = ['mail', 'تواصل معنا', 'mailto:' . antispambot($mail), false];
    return $out;
}

/** عناصر القائمة الظاهرة (الجانبية، وأول خمسة في الشريط السفلي على الجوال) حسب «عالم الصغار ← عناصر القائمة». */
function wk_nav_items(): array {
    $on = wk_setting('site', 'nav', []);
    $out = [];
    foreach (wk_nav_all() as $key => [$icon, $label]) {
        if (empty($on[$key])) continue;
        if ($key === 'downloads' && !wk_setting('site', 'downloads', true)) continue;
        switch ($key) {
            case 'home': $url = home_url('/'); $active = is_front_page(); break;
            case 'new': $url = get_post_type_archive_link('wk_video'); $active = is_post_type_archive('wk_video'); break;
            case 'series': $url = wk_page_url('series'); $active = is_page_template('page-templates/series.php') || is_tax('wk_series'); break;
            default: $url = wk_page_url($key); $active = is_page_template('page-templates/' . $key . '.php');
        }
        $out[] = [$icon, $label, $url, $active];
    }
    return $out;
}

/** اسم الموقع في الترويسة: الحجم والخط ولون كل وضع (brandStyle في الموقع القديم). */
function wk_brand_css(): string {
    $s = wk_settings()['site'];
    $css = '.brand{font-size:' . (int) $s['brandSize'] . 'px;';
    $f = wk_brand_fonts()[$s['brandFont']][1] ?? '';
    if ($f) $css .= 'font-family:' . $f . ';';
    if ($s['brandColor']) $css .= '--brand-l:' . $s['brandColor'] . ';';
    if ($s['brandColorDark']) $css .= '--brand-d:' . $s['brandColorDark'] . ';';
    return $css . '}';
}

/** ووردبريس يضيف الصنف «search» إلى <body> في صفحة النتائج، وهو اسم صندوق البحث في تنسيق الموقع القديم. */
add_filter('body_class', function (array $c): array {
    return array_values(array_diff($c, ['search', 'home', 'top', 'side', 'bottom', 'main', 'grid', 'card', 'player', 'watch', 'chips', 'brand', 'empty'])) ;
});

/** شريط ووردبريس العلوي لا يظهر على الموقع (كان يغطي الترويسة الثابتة)؛ يبقى في لوحة ووردبريس. لوحة الموقع من زر ⚙️ في الترويسة. */
add_filter('show_admin_bar', fn($show) => is_admin() ? $show : false);

/** تحديث قواعد الروابط تلقائيًا مع كل إصدار للقالب (مثل /lwha) دون «الروابط الدائمة ← حفظ». */
add_action('init', function () {
    if (get_option('wk_rewrite_version') === WK_VERSION) return;
    update_option('wk_rewrite_version', WK_VERSION);
    flush_rewrite_rules(false);
}, 100);

/** لا حسابات للزوار: إنشاء الحسابات مغلق دائمًا (المدير وحده يدخل). */
add_filter('pre_option_users_can_register', fn() => 0);

/**
 * معاينة الروابط في واتساب وفيسبوك وتيليجرام وإكس (lib/shareMeta.ts في الموقع القديم):
 * الفيديو: عنوانه ووصفه (أو «المجموعة — العنوان») وصورته. المجموعة: اسمها وغلافها. التصنيف: اسمه.
 * صفحات القالب: اسمها وجملة تناسبها. بقية الصفحات: اسم الموقع ووصفه وصورته الافتراضية 1200×630.
 */
function wk_share_meta(): void {
    if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION')) return; // إضافة سيو تتولى ذلك
    $site = get_bloginfo('name');
    $siteDesc = trim((string) (wk_setting('site', 'description', '') ?: get_bloginfo('description')));
    // وصف لا يزيد على اسم الموقع («وقار | شاشة الصغار») لا يخبر أحدًا بشيء: مكانه جملة نافعة إلى أن يُكتب وصف من اللوحة.
    if ($siteDesc === '' || (mb_strpos($siteDesc, $site) !== false && mb_strlen($siteDesc) <= mb_strlen($site) + 10)) $siteDesc = 'فيديوهات نافعة وأناشيد وأذكار للصغار';
    $clip = function (string $t, int $n): string { $t = trim(preg_replace('/\s+/u', ' ', $t)); return mb_strlen($t) > $n ? rtrim(mb_substr($t, 0, $n - 1)) . '…' : $t; };
    $default = WK_URI . '/assets/images/og-default.png';
    $type = 'website'; $title = $site; $desc = $siteDesc; $image = ''; $url = home_url(add_query_arg([]));
    if (is_singular('wk_video')) {
        $p = get_queried_object();
        if ($p && get_post_status($p) === 'publish') {
            $v = wk_video($p);
            $type = 'video.other';
            $title = $v['title'];
            $own = trim(wp_strip_all_tags($p->post_content));
            $desc = $own ?: ($v['series'] ? $v['series']->name . ' — ' . $v['title'] : '');
            $thumbId = (int) get_post_thumbnail_id($p);
            $image = $thumbId ? (string) wp_get_attachment_image_url($thumbId, 'large')
                : ($v['youtubeId'] ? 'https://i.ytimg.com/vi/' . $v['youtubeId'] . '/hqdefault.jpg'
                : ($v['driveId'] ? (wk_episode_thumb($v['driveId'], 'w1280') ?: 'https://drive.google.com/thumbnail?id=' . rawurlencode($v['driveId']) . '&sz=w1280') : ''));
            $url = get_permalink($p);
        } else { $title = 'مشاهدة'; }
    } elseif (is_tax('wk_series')) {
        $t = get_queried_object();
        $title = $t->name;
        $cover = wk_term_cover($t);
        $desc = trim(wp_strip_all_tags((string) $t->description)) ?: 'حلقات «' . $t->name . '» في ' . $site;
        $image = preg_match('#^https://#', $cover) && strpos($cover, '/assets/images/') === false ? $cover : '';
        $url = get_term_link($t);
    } elseif (is_tax('wk_category')) {
        $t = get_queried_object();
        $title = $t->name;
        $desc = trim(wp_strip_all_tags((string) $t->description)) ?: 'فيديوهات «' . $t->name . '» في ' . $site;
        $url = get_term_link($t);
    } elseif (is_post_type_archive('wk_video')) {
        $title = 'الجديد';
        $desc = 'أحدث الفيديوهات في ' . $site;
    } elseif (is_page() && !is_front_page()) {
        // صفحات القالب (الإذاعة والأذكار والمواقيت…) باسمها، ووصفها ما كُتب فيها أو جملة تناسبها.
        $p = get_queried_object();
        $auto = [
            'radio.php' => 'أناشيد للصغار في ' . $site, 'adhkar.php' => 'أذكار الصباح والمساء للصغار', 'prayer.php' => 'مواقيت الصلاة حسب موقعك',
            'series.php' => 'كل مجموعات الفيديو في ' . $site, 'shorts.php' => 'مقاطع قصيرة للصغار', 'downloads.php' => 'فيديوهات للتنزيل من ' . $site,
            'history.php' => 'ما شاهدته على هذا الجهاز',
        ];
        $title = wp_strip_all_tags(html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8')) ?: $site;
        $own = post_password_required($p) ? '' : trim(wp_strip_all_tags(str_replace('<', ' <', strip_shortcodes((string) ($p->post_excerpt ?: $p->post_content)))));
        $desc = $own ?: ($auto[basename((string) get_page_template_slug($p))] ?? $siteDesc);
        $url = get_permalink($p);
    }
    $desc = $clip($desc ?: $siteDesc, 200);
    $custom = $image !== '';
    $image = $custom ? $image : $default;
    $out = [
        ['name', 'description', $desc],
        ['property', 'og:type', $type], ['property', 'og:site_name', $site], ['property', 'og:title', $title], ['property', 'og:description', $desc],
        ['property', 'og:url', $url], ['property', 'og:locale', 'ar_AR'], ['property', 'og:image', $image], ['property', 'og:image:alt', $title],
    ];
    if (!$custom) { $out[] = ['property', 'og:image:width', '1200']; $out[] = ['property', 'og:image:height', '630']; }
    array_push($out, ['name', 'twitter:card', 'summary_large_image'], ['name', 'twitter:title', $title], ['name', 'twitter:description', $desc], ['name', 'twitter:image', $image]);
    foreach ($out as [$attr, $key, $val]) if ($val !== '') printf('<meta %s="%s" content="%s">' . "\n", $attr, esc_attr($key), esc_attr(in_array($key, ['og:url', 'og:image', 'twitter:image'], true) ? esc_url_raw($val) : $val));
    if (!is_singular()) printf('<link rel="canonical" href="%s">' . "\n", esc_url($url));
}

/** «العنوان | اسم الموقع» كما في الموقع القديم، والرئيسية باسم الموقع وحده. */
add_filter('document_title_separator', fn() => '|');
add_filter('document_title_parts', function (array $parts): array { if (is_front_page()) unset($parts['tagline']); return $parts; });

<?php
if (!defined('ABSPATH')) exit;

/* ---------- الإعداد الأساسي ---------- */
function sada_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['height' => 40, 'width' => 160, 'flex-width' => true, 'flex-height' => true]);
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['primary' => 'القائمة الرئيسية', 'footer' => 'قائمة التذييل']);
}
add_action('after_setup_theme', 'sada_setup');

function sada_assets() {
    wp_enqueue_style('sada-style', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
    wp_enqueue_script('sada-main', get_template_directory_uri() . '/main.js', [], wp_get_theme()->get('Version'), true);
}
add_action('wp_enqueue_scripts', 'sada_assets');

/* خط Cairo من ملفات القالب نفسه (assets/fonts) بدل خوادم جوجل: أسرع، ولا تُرسل عناوين الزوار لطرف آخر.
   نحمّل ملف الحروف العربية مبكرًا لأنه يُستعمل في كل صفحة */
add_action('wp_head', function () {
    printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_template_directory_uri() . '/assets/fonts/cairo-arabic.woff2'));
}, 1);

require_once get_template_directory() . '/inc/mushaf.php'; /* المصاحف الصوتية: قسم مستقل تمامًا عن الحلقات */
require_once get_template_directory() . '/inc/modern.php'; /* الشكل الجديد للإذاعة والمصحف الصوتي */
require_once get_template_directory() . '/inc/new-badge.php'; /* شارة «جديد» على الحلقات */
require_once get_template_directory() . '/inc/footer-design.php'; /* تحكم كامل بالتذييل من التخصيص */
require_once get_template_directory() . '/inc/footer-row.php'; /* التذييل الموحّد في سطر واحد */
require_once get_template_directory() . '/inc/google-settings.php'; /* مفتاح جوجل: صفحة الإعدادات في لوحة التحكم، ومفتاح المتصفح لبث درايف في الموقع */
require_once get_template_directory() . '/inc/site-core.php'; /* التحديث والبريد وصفحة الإنقاذ وحماية الدخول */
require_once get_template_directory() . '/inc/privacy.php'; /* خصوصية الموقع */
/* الرجوع إلى حيث كنت: اللوحة /lwha أو قائمة «الإذاعة» في ووردبريس */
function sada_from_panel() { return !is_admin() || strpos((string) wp_get_raw_referer(), sdp_url()) === 0; }
function wq_site_page() { return sada_from_panel() ? sdp_url('theme') : admin_url('admin.php?page=sada-theme-download'); }
function wq_site_mail_page() { return sada_from_panel() ? sdp_url('mail') : admin_url('admin.php?page=sada-mail'); }
require_once get_template_directory() . '/inc/theme-download.php'; /* تحميل القالب والنسخ السابقة (يعمل أيضًا قبل التحديث التلقائي) */
require_once get_template_directory() . '/inc/link-check.php'; /* فحص روابط الصوت المعطّلة تلقائيًا (يعمل في WP-Cron فيُحمَّل خارج لوحة التحكم أيضًا) */

require_once get_template_directory() . '/inc/duration.php'; /* مدة المقاطع تُحسب وحدها في الخلفية */

require_once get_template_directory() . '/inc/panel.php'; /* لوحة الموقع /lwha */

/* أدوات لوحة التحكم فقط: استيراد من درايف، وتحميل القالب والنسخ السابقة */
if (is_admin()) {
    require_once get_template_directory() . '/inc/drive-import.php';
    require_once get_template_directory() . '/inc/add-audio.php'; /* إضافة صوت برابط درايف */
    require_once get_template_directory() . '/inc/cat-order.php'; /* ترتيب تبويبات التصنيفات */
    require_once get_template_directory() . '/inc/hub.php'; /* قائمة «الإذاعة»: نظرة عامة وصفحة الإضافة الموحّدة */
    require_once get_template_directory() . '/inc/mail-page.php'; /* الإذاعة ← البريد */
    require_once get_template_directory() . '/inc/stats.php'; /* إحصاء الاستماع وفشل التشغيل (admin-ajax يعمل ضمن لوحة التحكم) */
}

/* ---------- أنواع المحتوى: حلقات، برامج، مقدمون ---------- */
function sada_register_types() {
    $types = [
        'episode' => ['الأصوات', 'صوت', 'dashicons-microphone', 'episodes', ['title', 'editor', 'thumbnail', 'excerpt'], true],
        'program' => ['البرامج', 'برنامج', 'dashicons-playlist-audio', 'programs', ['title', 'editor', 'page-attributes'], false],
        'platform' => ['شركاؤنا', 'شريك', 'dashicons-networking', 'platforms', ['title', 'thumbnail', 'page-attributes'], false],
        'host'    => ['المقدمون', 'مقدم', 'dashicons-admin-users', 'hosts', ['title', 'thumbnail', 'page-attributes'], false],
    ];
    foreach ($types as $key => $t) {
        register_post_type($key, [
            'labels' => [
                'name'          => $t[0],
                'singular_name' => $t[1],
                'menu_name'     => $t[0],
                'all_items'     => ($key === 'episode') ? 'كل ' . $t[0] : $t[0],
                'add_new'       => 'إضافة ' . $t[1],
                'add_new_item'  => 'إضافة ' . $t[1],
                'edit_item'     => 'تعديل ' . $t[1],
                'not_found'     => ($key === 'episode') ? 'لا توجد أصوات بعد' : 'لا توجد عناصر بعد',
            ],
            'public'        => true,
            'has_archive'   => $t[5],
            'show_in_rest'  => true,
            'menu_icon'     => $t[2],
            'show_in_menu'  => ($key === 'episode') ? true : 'sada-home',   /* البرامج والمقدمون والشركاء داخل قائمة «الإذاعة» بدل ثلاث قوائم رئيسية */
            'menu_position' => 5,
            'supports'      => $t[4],
            'rewrite'       => ['slug' => $t[3]],
            'publicly_queryable' => ($key === 'episode'),
            'exclude_from_search' => ($key !== 'episode'),   /* ليس لها صفحات، فكانت نتائج البحث تفتح روابط ميتة */
        ]);
    }
}
add_action('init', 'sada_register_types');

/* تصنيفات الأصوات: تُدار من الأصوات ← تصنيفات الأصوات، وتظهر كأزرار تصفية فوق قائمة الحلقات */
function sada_register_taxonomy() {
    register_taxonomy('episode_cat', 'episode', [
        'labels' => [
            'name'          => 'تصنيفات الأصوات',
            'singular_name' => 'تصنيف',
            'menu_name'     => 'تصنيفات الأصوات',
            'all_items'     => 'كل التصنيفات',
            'add_new_item'  => 'إضافة تصنيف',
            'edit_item'     => 'تعديل التصنيف',
            'new_item_name' => 'اسم التصنيف الجديد',
            'search_items'  => 'بحث في التصنيفات',
            'not_found'     => 'لا توجد تصنيفات بعد',
            'parent_item'   => 'التصنيف الأب',
        ],
        'public'            => true,
        'hierarchical'      => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'show_in_nav_menus' => true,
        'rewrite'           => ['slug' => 'episode-cat'],
    ]);
}
add_action('init', 'sada_register_taxonomy');

/* مرة واحدة بعد التحديث: تحديث الروابط الدائمة كي تعمل صفحات التصنيفات */
add_action('init', function () {
    if (get_option('sada_rewrite_ver') !== '1.17') {
        update_option('sada_rewrite_ver', '1.17');
        flush_rewrite_rules(false);
    }
}, 99);

/* الترتيب المحفوظ (الإذاعة ← الترتيب)، وما لم يُرتَّب بعد يأتي في الآخر بالاسم */
function sada_sort_cats($terms) {
    usort($terms, function ($a, $b) {
        $oa = (int) get_term_meta($a->term_id, 'sada_order', true);
        $ob = (int) get_term_meta($b->term_id, 'sada_order', true);
        if ($oa && $ob) return $oa <=> $ob;
        if ($oa) return -1;
        if ($ob) return 1;
        return strcasecmp($a->name, $b->name);
    });
    return $terms;
}

function sada_cat_terms() {
    $t = get_terms(['taxonomy' => 'episode_cat', 'hide_empty' => true]);
    return is_wp_error($t) ? [] : sada_sort_cats($t);
}

/* شريط التصنيفات: أزرار تصفية فورية في الرئيسية، وروابط في صفحات الأرشيف */
function sada_cat_bar($links = false, $current = 0) {
    $terms = sada_cat_terms();
    if (!$terms) return;
    $all = sada_opt('cat_all') !== '' ? sada_opt('cat_all') : sada_defaults()['cat_all'][0];   /* زر لا يُستغنى عنه: الفارغ يعيد كلمته */
    echo '<div class="cat-bar" role="group" aria-label="تصنيفات الأصوات">';
    if ($links) {
        printf('<a class="cat%s" href="%s">%s</a>', $current ? '' : ' is-on', esc_url(get_post_type_archive_link('episode')), esc_html($all));
        foreach ($terms as $t) {
            printf('<a class="cat%s" href="%s">%s</a>', ((int) $t->term_id === (int) $current) ? ' is-on' : '', esc_url(get_term_link($t)), esc_html($t->name));
        }
    } else {
        echo '<button type="button" class="cat" data-cat="" aria-pressed="true">' . esc_html($all) . '</button>';
        foreach ($terms as $t) {
            printf('<button type="button" class="cat" data-cat="%d" aria-pressed="false">%s</button>', (int) $t->term_id, esc_html($t->name));
        }
    }
    echo '</div>';
}

function sada_flush_on_switch() {
    sada_register_types();
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'sada_flush_on_switch');

/* حالة النشر المسموحة: من لا يملك صلاحية النشر (كالمساهم) تُحفظ إضافته «بانتظار المراجعة» بدل نشرها */
function sada_can_publish($post_type) {
    $o = get_post_type_object($post_type);
    return $o && current_user_can($o->cap->publish_posts);
}
function sada_allowed_status($requested, $post_type) {
    if ($requested === 'draft') return 'draft';
    return sada_can_publish($post_type) ? 'publish' : 'pending';
}
/* خيارات «الحالة» في نماذج الإضافة: «نشر مباشرة» لمن يملك صلاحية النشر فقط */
function sada_status_options($post_type) {
    $first = sada_can_publish($post_type) ? '<option value="publish">نشر مباشرة</option>' : '<option value="pending">إرسال للمراجعة</option>';
    return $first . '<option value="draft">مسودة</option>';
}

/* ---------- حقول إضافية ---------- */
function sada_fields() {
    return [
        'episode' => [
            '_sada_audio'    => 'رابط ملف الصوت (mp3)',
            '_sada_audio2'   => 'رابط احتياطي (اختياري): نسخة ثانية من نفس الملف في درايف',
            '_sada_duration' => 'المدة (مثال: 24 دقيقة)',
            '_sada_program'  => 'اسم البرنامج',
        ],
        'mushaf_track' => [
            '_sada_audio'    => 'رابط ملف الصوت',
            '_sada_audio2'   => 'رابط احتياطي (اختياري): نسخة ثانية من نفس الملف في درايف',
            '_sada_duration' => 'المدة (مثال: 24 دقيقة)',
        ],
        'program' => [
            '_sada_icon' => 'أيقونة (إيموجي مثل 🎙)',
            '_sada_time' => 'موعد الحلقات (مثال: كل أحد)',
        ],
        'host' => [
            '_sada_role' => 'الوظيفة (مثال: مقدم برنامج حكايات)',
        ],
        'platform' => [
            '_sada_label' => 'النص تحت الشعار (اتركه فارغًا ليظهر عنوان الشريك)',
            '_sada_desc'  => 'سطر إضافي أصغر تحت النص (اختياري)',
            '_sada_url'   => 'رابط الشريك (https://...)',
        ],
    ];
}

function sada_add_meta_boxes() {
    foreach (array_keys(sada_fields()) as $type) {
        add_meta_box('sada_meta', 'التفاصيل', 'sada_meta_box', $type, 'normal', 'high');
    }
}
add_action('add_meta_boxes', 'sada_add_meta_boxes');

function sada_meta_box($post) {
    wp_nonce_field('sada_save', 'sada_nonce');
    $fields = sada_fields();
    foreach ($fields[$post->post_type] as $key => $label) {
        $v = get_post_meta($post->ID, $key, true);
        $dir = in_array($key, ['_sada_audio', '_sada_audio2', '_sada_url'], true) ? 'ltr' : 'rtl';
        printf(
            '<p><label><strong>%s</strong><br><input type="text" name="%s" value="%s" style="width:100%%;direction:%s"></label></p>',
            esc_html($label), esc_attr($key), esc_attr($v), $dir
        );
    }
    if ($post->post_type === 'platform') {
        echo '<p class="description">شعار الشريك: من «الصورة البارزة» في الجانب. الترتيب: من «ترتيب» في خصائص الصفحة.</p>';
    }
    if (in_array($post->post_type, ['episode', 'mushaf_track'], true)) {
        echo '<p class="description">الرابط الاحتياطي: انسخ الملف نفسه في درايف («إنشاء نسخة») وشارِكه «لأي شخص لديه الرابط»، ثم الصق رابط النسخة هنا. يوزّع المشغّل المستمعين على النسختين، وإن توقفت إحداهما (حد التنزيل في درايف) ينتقل للأخرى تلقائيًا.</p>';
    }
    if ($post->post_type === 'episode') {
        echo '<p class="description">للإضافة الأسهل: الإذاعة ← إضافة، والصق رابط ملف أو مجلد من درايف فيُجلب الاسم والمدة تلقائيًا.</p>';
    }
}

function sada_save_meta($post_id) {
    if (!isset($_POST['sada_nonce']) || !wp_verify_nonce($_POST['sada_nonce'], 'sada_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $type   = get_post_type($post_id);
    $fields = sada_fields();
    if (!isset($fields[$type])) return;
    foreach ($fields[$type] as $key => $label) {
        if (!isset($_POST[$key])) continue;
        $raw = wp_unslash($_POST[$key]);
        $val = in_array($key, ['_sada_audio', '_sada_audio2', '_sada_url'], true) ? esc_url_raw($raw) : sanitize_text_field($raw);
        if ($key === '_sada_audio2' && $val === '') { delete_post_meta($post_id, $key); continue; }
        update_post_meta($post_id, $key, $val);
        if ($key === '_sada_audio') {   /* رقم ملف درايف يُحدَّث مع الرابط، فيبقى كشف التكرار صحيحًا */
            $did = sada_drive_id_from_url($val);
            if ($did !== '') update_post_meta($post_id, '_sada_drive_id', $did); else delete_post_meta($post_id, '_sada_drive_id');
        }
    }
}
add_action('save_post', 'sada_save_meta');

/* ---------- خيارات المخصص (Customizer) ---------- */
function sada_defaults() {
    return [
        'station'     => ['إذاعة وقار', 'اسم الإذاعة (من اسم الموقع)', 'text'],
        'tag'         => [wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES), 'الوسم فوق العنوان', 'text'],
        'hero_pre'    => ['أصواتٌ', 'العنوان الرئيسي: الجزء الأول', 'text'],
        'hero_accent' => ['تحكي', 'العنوان الرئيسي: الكلمة الملونة', 'text'],
        'hero_post'   => ['ما يستحق أن يُسمع', 'العنوان الرئيسي: الجزء الأخير', 'text'],
        'hero_text'   => ['برامج وحلقات صوتية مسجلة، تستمع إليها متى شئت وأينما كنت، بلا انتظار موعد بث.', 'الوصف تحت العنوان', 'textarea'],
        'listen_btn'  => ['ابدأ الاستماع', 'زر الاستماع في الواجهة (اتركه فارغًا لإخفائه)', 'text'],
        'cat_all'     => ['الكل', 'قائمة الحلقات: أول زر في أزرار التصنيفات (إن تُرك فارغًا كُتب «الكل»)', 'text'],
        'list_title'  => ['القائمة الصوتية', 'قائمة الحلقات: العنوان (يظهر إن لم تكن هناك تصنيفات)', 'text'],
        'list_hint'   => ['اضغط لتستمع', 'قائمة الحلقات: العبارة الصغيرة بجانب العنوان (اتركها فارغة لإخفائها)', 'text'],
        'mushaf_sub'  => ['استمع إلى التلاوات بأصوات القرّاء', 'بطاقة المصحف الصوتي: السطر تحت الاسم (اتركه فارغًا لإخفائه)', 'text'],
        'stat1_n' => ['120+', 'رقم 1', 'text'],        'stat1_l' => ['حلقة صوتية', 'وصف الرقم 1', 'text'],
        'stat2_n' => ['8', 'رقم 2', 'text'],           'stat2_l' => ['برامج أسبوعية', 'وصف الرقم 2', 'text'],
        'stat3_n' => ['50 ألف', 'رقم 3', 'text'],      'stat3_l' => ['مستمع شهريًا', 'وصف الرقم 3', 'text'],
        'stat4_n' => ['24/7', 'رقم 4', 'text'],        'stat4_l' => ['متاحة في أي وقت', 'وصف الرقم 4', 'text'],
        'prog_eyebrow' => ['برامجنا', 'قسم البرامج: الكلمة الصغيرة فوق العنوان (اتركها فارغة لإخفائها)', 'text'],
        'prog_title'   => ['اختر ما يناسب مزاجك', 'قسم البرامج: العنوان (اتركه فارغًا لإخفائه)', 'text'],
        'host_eyebrow' => ['فريقنا', 'قسم المقدمين: الكلمة الصغيرة فوق العنوان (اتركها فارغة لإخفائها)', 'text'],
        'host_title'   => ['الأصوات التي تعرفها', 'قسم المقدمين: العنوان (اتركه فارغًا لإخفائه)', 'text'],
        'plat_eyebrow' => ['منصات صديقة', 'قسم الشركاء: الكلمة الصغيرة فوق العنوان (اتركها فارغة لإخفائها)', 'text'],
        'plat_title'   => ['شركاؤنا', 'قسم الشركاء: العنوان (اتركه فارغًا لإخفائه)', 'text'],
        'email'   => ['', 'بريد التواصل', 'email'],
        'footer'  => ['', 'نص التذييل (اتركه فارغًا للنص التلقائي)', 'text'],
    ];
}

/* اسم الإذاعة هو «اسم الموقع» نفسه، يُكتب مرة واحدة في اللوحة: الهوية والمشاركة. */
function sada_opt($key) {
    if ($key === 'station') return wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES);
    $d = sada_defaults();
    $default = isset($d[$key]) ? $d[$key][0] : '';
    if ($key === 'email' && $default === '') $default = get_option('admin_email');
    return get_theme_mod('sada_' . $key, $default);
}

function sada_customize($wp) {
    $wp->add_section('sada', ['title' => 'إعدادات الإذاعة', 'priority' => 30]);
    foreach (sada_defaults() as $key => $d) {
        if ($key === 'station') continue; /* من اسم الموقع */
        $cb = ['url' => 'esc_url_raw', 'email' => 'sanitize_email'][$d[2]] ?? 'sanitize_text_field';
        $wp->add_setting('sada_' . $key, ['default' => $d[0], 'sanitize_callback' => $cb]);
        if ($key === 'footer') continue; /* نص التذييل صار في «التذييل (الفوتر)» */
        $wp->add_control('sada_' . $key, [
            'label'   => $d[1],
            'section' => 'sada',
            'type'    => ($d[2] === 'textarea') ? 'textarea' : 'text',
        ]);
    }
    $wp->add_setting('sada_plat_text', ['default' => true, 'sanitize_callback' => function ($v) { return (bool) $v; }]);
    $wp->add_control('sada_plat_text', ['label' => 'قسم الشركاء: إظهار النص تحت الشعار', 'section' => 'sada', 'type' => 'checkbox']);
}
add_action('customize_register', 'sada_customize');

/* ---------- دوال مساعدة للقوالب ---------- */

/* عنوان قسم في الرئيسية: الكلمة الصغيرة والعنوان من اللوحة، والفارغ منهما لا يترك أثرًا */
function sada_section_head($key) {
    $small = sada_opt($key . '_eyebrow');
    $title = sada_opt($key . '_title');
    if ($small === '' && $title === '') return;
    echo '<div class="head">';
    if ($small !== '') echo '<div class="eyebrow">' . esc_html($small) . '</div>';
    if ($title !== '') echo '<h2>' . esc_html($title) . '</h2>';
    echo '</div>';
}

/* رابط داخل مواقعنا؟ (النطاق الأب المشترك وكل ما تحته) فيُفتح في الشاشة نفسها، والخارجي وحده في تبويب جديد */
function sada_is_own_url($url) {
    $host = strtolower((string) wp_parse_url((string) $url, PHP_URL_HOST));
    if ($host === '' || $host === strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))) return true;
    return (bool) preg_match('/(^|\.)wqargroup\.com$/', $host);
}

/* هل تحتاج هذه الصفحة إلى المشغّل؟ (لا نطبع شيئًا في الصفحات الأخرى) */
function sada_has_player() {
    return is_front_page() || is_post_type_archive('episode') || is_singular('episode') || is_tax('episode_cat') || sada_is_mushaf_page();
}

/* أيقونات المشغّل: SVG مضمّنة مرة واحدة في الصفحة (sprite)، وكل أيقونة تشير إليها بـ <use>.
   فلا ملفات ولا طلبات إضافية، ولا تتكرر رسومها مع كل حلقة في القائمة (مئات الحلقات = صفحة أخف بكثير) */
function sada_icon_defs() {
    static $icons = null;
    if ($icons !== null) return $icons;
    $st = 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
    $replay = 'M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z';
    $num = '<text x="12" y="16.6" text-anchor="middle" font-size="7" font-weight="800" fill="currentColor" stroke="none" font-family="Cairo,sans-serif">15</text>';
    $icons = [
        'play'  => '<path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11-6.86a1 1 0 0 0 0-1.7l-11-6.86A1 1 0 0 0 8 5.14z"/>',
        'pause' => '<rect x="6" y="5" width="4" height="14" rx="1.3"/><rect x="14" y="5" width="4" height="14" rx="1.3"/>',
        'prev'  => '<path d="M6 5v14" fill="none" ' . $st . '/><path d="M19 6v12l-9.5-6z" fill="currentColor" ' . $st . '/>',
        'next'  => '<path d="M18 5v14" fill="none" ' . $st . '/><path d="M5 6v12l9.5-6z" fill="currentColor" ' . $st . '/>',
        'back'  => '<path d="' . $replay . '"/>' . $num,
        'fwd'   => '<path d="' . $replay . '" transform="matrix(-1 0 0 1 24 0)"/>' . $num,
        'close' => '<path d="M6 6l12 12M18 6L6 18" fill="none" ' . $st . '/>',
        'shuffle' => '<path d="M16 3h5v5M4 20L21 3M21 16v5h-5M15 15l6 6M4 4l5 5" fill="none" ' . $st . '/>',
        'find'  => '<path d="M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13zM15.5 15.5L20 20" fill="none" ' . $st . '/>',
        'moon'  => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
        'download' => '<path d="M12 4v11m0 0l-4.5-4.5M12 15l4.5-4.5M5 19.5h14" fill="none" ' . $st . '/>',
    ];
    return $icons;
}

function sada_icon($name, $class = '') {
    if (!isset(sada_icon_defs()[$name])) return '';
    return '<svg class="ic ic-' . esc_attr($name) . ($class ? ' ' . esc_attr($class) : '') . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#sada-i-' . esc_attr($name) . '"/></svg>';
}

/* رسوم الأيقونات مرة واحدة في أول الصفحة، في الصفحات التي فيها مشغّل فقط */
add_action('wp_body_open', function () {
    if (!sada_has_player()) return;
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true" focusable="false"><defs>';
    foreach (sada_icon_defs() as $k => $v) {
        echo '<symbol id="sada-i-' . esc_attr($k) . '" viewBox="0 0 24 24">' . $v . '</symbol>'; // phpcs:ignore WordPress.Security.EscapeOutput -- رسوم ثابتة من القالب
    }
    echo '</defs></svg>' . "\n";
}, 1);

/* زر التشغيل: حلقة تقدّم حول الزر + أيقونتا تشغيل/إيقاف */
function sada_play_button($enabled, $title, $n = 0) {
    return '<button type="button" class="play"' . ($n ? ' data-n="' . (int) $n . '"' : '') . ' aria-pressed="false" aria-label="' . esc_attr('تشغيل: ' . $title) . '"' . ($enabled ? '' : ' disabled') . '>'
        . '<svg class="pr" viewBox="0 0 56 56" aria-hidden="true"><circle class="pr-bg" cx="28" cy="28" r="25"/><circle class="pr-fg" cx="28" cy="28" r="25"/></svg>'
        . sada_icon('play') . sada_icon('pause')
        . '</button>';
}

/* رقم ملف درايف من أي صيغة رابط (عرض، تنزيل، open?id=) */
function sada_drive_id_from_url($url) {
    if (preg_match('#^https://www\.googleapis\.com/drive/v3/files/([A-Za-z0-9_-]{10,})#', (string) $url, $m)) return $m[1];
    if (!preg_match('#^https?://(drive|docs|drive\.usercontent)\.google\.com/#i', (string) $url)) return '';
    if (preg_match('#/d/([A-Za-z0-9_-]{10,})#', $url, $m)) return $m[1];
    if (preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $url, $m)) return $m[1];
    return '';
}

/* الرابط الذي يبثّ منه المتصفح مباشرة. روابط درايف تُوحَّد إلى رابط البث */
function sada_audio_src($url) {
    $id = sada_drive_id_from_url($url);
    if (!$id) return $url;
    $key = function_exists('sada_google_public_key') ? sada_google_public_key() : '';
    if ($key !== '') return 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($id) . '?alt=media&key=' . rawurlencode($key); /* بث عبر Drive API: أسرع وأوثق */
    return sada_audio_plain_src($id);
}
/* رابط البث العام (بدون مفتاح): هو الاحتياطي الأول إن رفض Drive API الطلب */
function sada_audio_plain_src($id) {
    return 'https://drive.usercontent.google.com/download?id=' . rawurlencode($id) . '&export=download&confirm=t';
}

/* خصائص data التي يقرؤها المشغّل. تُطبع فقط إن كان للحلقة صوت */
function sada_track_attrs($id) {
    $url = get_post_meta($id, '_sada_audio', true);
    if (!$url || post_password_required($id)) return '';   /* الحلقة المحمية بكلمة سر لا يُطبع رابط صوتها قبل إدخالها */
    $prog = (string) get_post_meta($id, '_sada_program', true);
    if ($prog === '' && get_post_type($id) === 'mushaf_track') { /* المصاحف: اسم القارئ تحت عنوان السورة في المشغّل */
        $rt = get_the_terms($id, 'mushaf_reciter');
        if ($rt && !is_wp_error($rt)) $prog = $rt[0]->name;
    }
    $attrs = [
        'data-track'   => '1',
        'data-id'      => (string) $id,
        'data-src'     => sada_audio_src($url),
        'data-title'   => get_the_title($id),
        'data-program' => $prog,
    ];
    $drive = sada_drive_id_from_url($url);
    if ($drive) {
        $attrs['data-drive'] = $drive;
    }
    $url2 = (string) get_post_meta($id, '_sada_audio2', true);
    if ($url2 !== '' && $url2 !== $url) {
        $attrs['data-src2'] = sada_audio_src($url2);
        $d2 = sada_drive_id_from_url($url2);
        if ($d2) $attrs['data-drive2'] = $d2;   /* البديل العام يحسبه المشغّل من رقم الملف، فلا يُكرَّر في كل بطاقة */
    }
    /* get_the_terms تقرأ ما حُمّل مع القائمة دفعة واحدة؛ wp_get_post_terms كانت تستعلم لكل بطاقة على حدة */
    $cids = get_post_type($id) === 'episode' ? get_the_terms($id, 'episode_cat') : false;
    if ($cids && !is_wp_error($cids)) $attrs['data-cats'] = implode(' ', array_map('intval', wp_list_pluck($cids, 'term_id')));

    $out = '';
    foreach ($attrs as $k => $v) {
        $out .= ' ' . $k . '="' . esc_attr($v) . '"';
    }
    return $out;
}

/* بطاقة الحلقة في القائمة: لا عنصر audio هنا، المشغّل واحد للصفحة كلها */
function sada_episode_card($id = null) {
    $id    = $id ?: get_the_ID();
    $audio = post_password_required($id) ? '' : get_post_meta($id, '_sada_audio', true);
    $dur   = get_post_meta($id, '_sada_duration', true);
    $prog  = get_post_meta($id, '_sada_program', true);
    $cats  = get_the_terms($id, 'episode_cat');
    $cats  = (is_wp_error($cats) || !$cats) ? '' : implode('، ', wp_list_pluck($cats, 'name'));
    $meta  = implode(' · ', array_filter([$cats, $prog, $dur]));
    $title = get_the_title($id);
    $two   = sada_rn_on() && is_front_page() ? sada_rn_lines($title, $meta) : null;
    ?>
    <article class="ep"<?php echo sada_track_attrs($id); if ($two) echo ' data-t="' . esc_attr($two[0]) . '" data-s="' . esc_attr($two[1]) . '"'; ?>>
        <?php echo sada_play_button((bool) $audio, $title) . sada_new_badge($id); ?>
        <div class="ep-body">
            <?php $m = $two ? $two[1] : $meta; if ($m) : ?><div class="meta"><?php echo esc_html($m); ?></div><?php endif; ?>
            <h3><?php echo esc_html($two ? $two[0] : $title); ?></h3>
        </div>
        <?php if ($audio) : ?>
            <a class="dl" href="<?php echo esc_url(($did = sada_drive_id_from_url($audio)) ? sada_audio_plain_src($did) : $audio); ?>" download rel="noopener" aria-label="<?php echo esc_attr('تنزيل: ' . $title); ?>" title="تنزيل الحلقة"><?php echo sada_icon('download'); ?></a>
        <?php endif; ?>
    </article>
    <?php
}

function sada_fallback_menu() {
    $items = ['#episodes' => 'الحلقات', '#programs' => 'البرامج', '#hosts' => 'المقدمون', '#platforms' => sada_opt('plat_title')];
    echo '<ul id="menu">';
    foreach ($items as $hash => $label) {
        printf('<li><a href="%s">%s</a></li>', esc_url(home_url('/' . $hash)), esc_html($label));
    }
    echo '</ul>';
}

/* القائمة الرئيسية قابلة للتحرير من: المظهر ← قوائم. تُنشأ مرة واحدة بروابط افتراضية وتُربط بموضع «القائمة الرئيسية» */
function sada_seed_menu() {
    if (get_option('sada_menu_seeded')) return;
    update_option('sada_menu_seeded', 1);
    $locs = get_nav_menu_locations();
    if (!empty($locs['primary']) && wp_get_nav_menu_object($locs['primary'])) return; /* لديه قائمة مربوطة بالفعل */
    $name = 'القائمة الرئيسية';
    $menu = wp_get_nav_menu_object($name);
    $id   = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu($name);
    if ($id <= 0) return;
    if (!$menu) {
        $items = ['#episodes' => 'الحلقات', '#programs' => 'البرامج', '#hosts' => 'المقدمون', '#platforms' => 'شركاؤنا'];
        foreach ($items as $hash => $label) {
            wp_update_nav_menu_item($id, 0, [
                'menu-item-title'  => $label,
                'menu-item-url'    => home_url('/' . $hash),
                'menu-item-type'   => 'custom',
                'menu-item-status' => 'publish',
            ]);
        }
    }
    $locs['primary'] = $id;
    set_theme_mod('nav_menu_locations', $locs);
}
add_action('after_switch_theme', 'sada_seed_menu');
add_action('admin_init', 'sada_seed_menu');

/* أيقونة الموقع الافتراضية: الشعار، إن لم تُرفع أيقونة من المخصص */
function sada_default_favicon() {
    if (!has_site_icon()) {
        printf('<link rel="icon" type="image/png" href="%s">' . "\n", esc_url(get_template_directory_uri() . '/logo.png'));
    }
}
add_action('wp_head', 'sada_default_favicon');

/* تثبيت الموقع كتطبيق: manifest ونافذة التثبيت */
require_once get_template_directory() . '/inc/pwa.php';
require_once get_template_directory() . '/inc/app-bridge.php'; /* الإذاعة داخل تطبيق وقار */

/* تحكم كامل في ألوان وأحجام وأقسام الصفحة الرئيسية */
require_once get_template_directory() . '/inc/design.php';

/* معاينة المشاركة على مواقع التواصل (Open Graph + Twitter Card) */
require_once get_template_directory() . '/inc/social-preview.php';

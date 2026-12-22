<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    register_post_type('wk_video', [
        'labels' => [
            'name' => 'الفيديوهات', 'singular_name' => 'فيديو', 'add_new' => 'إضافة فيديو', 'add_new_item' => 'إضافة فيديو جديد',
            'edit_item' => 'تعديل الفيديو', 'all_items' => 'كل الفيديوهات', 'search_items' => 'بحث في الفيديوهات', 'not_found' => 'لا توجد فيديوهات',
        ],
        'public' => true,
        'has_archive' => 'videos',
        'rewrite' => ['slug' => 'v', 'with_front' => false],
        'menu_icon' => 'dashicons-video-alt3',
        'menu_position' => 5,
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
        'show_in_rest' => true,
    ]);

    register_taxonomy('wk_series', 'wk_video', [
        'labels' => ['name' => 'المجموعات', 'singular_name' => 'مجموعة', 'add_new_item' => 'إضافة مجموعة', 'edit_item' => 'تعديل المجموعة', 'search_items' => 'بحث في المجموعات', 'all_items' => 'كل المجموعات'],
        'public' => true, 'hierarchical' => false, 'show_admin_column' => true, 'show_in_rest' => true,
        'rewrite' => ['slug' => 'series', 'with_front' => false],
    ]);
    register_taxonomy('wk_category', 'wk_video', [
        'labels' => ['name' => 'التصنيفات', 'singular_name' => 'تصنيف', 'add_new_item' => 'إضافة تصنيف', 'edit_item' => 'تعديل التصنيف', 'search_items' => 'بحث في التصنيفات', 'all_items' => 'كل التصنيفات'],
        'public' => true, 'hierarchical' => true, 'show_admin_column' => true, 'show_in_rest' => true,
        'rewrite' => ['slug' => 'category', 'with_front' => false],
    ]);

    // 3.8.2: الإشعارات والبلاغات للمدير وحده (كانت بصلاحيات المقالات، فيستطيع المحرّر والكاتب نشر إشعار لكل الزوار).
    $adminOnly = array_fill_keys(['edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'create_posts',
        'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts'], 'manage_options');
    register_post_type('wk_notice', [
        'labels' => ['name' => 'الإشعارات', 'singular_name' => 'إشعار', 'add_new' => 'إشعار جديد', 'add_new_item' => 'إرسال إشعار جديد', 'edit_item' => 'تعديل الإشعار', 'not_found' => 'لا توجد إشعارات'],
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-megaphone', 'menu_position' => 6,
        'supports' => ['title', 'editor'], 'capabilities' => $adminOnly, 'map_meta_cap' => false,
    ]);
    register_post_type('wk_report', [
        'labels' => ['name' => 'البلاغات', 'singular_name' => 'بلاغ', 'edit_item' => 'البلاغ', 'not_found' => 'لا توجد بلاغات'],
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-flag', 'menu_position' => 7,
        'supports' => ['title'], 'capabilities' => ['create_posts' => 'do_not_allow'] + $adminOnly, 'map_meta_cap' => false,
    ]);

    $int = ['type' => 'integer', 'single' => true, 'show_in_rest' => true, 'auth_callback' => fn() => current_user_can('edit_posts')];
    $str = ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => fn() => current_user_can('edit_posts')];
    foreach (['wk_drive_id', 'wk_youtube_id', 'wk_thumb_url', 'wk_legacy_id'] as $k) register_post_meta('wk_video', $k, $str);
    foreach (['wk_duration', 'wk_season', 'wk_episode', 'wk_series_order', 'wk_views', 'wk_likes', 'wk_is_short'] as $k) register_post_meta('wk_video', $k, $int);
});

/* ───────── صندوق بيانات الفيديو ───────── */

/** يستخرج معرّف درايف من رابط أو يعيد المعرّف نفسه. */
function wk_parse_drive(string $s): string {
    $s = trim($s);
    if (preg_match('#/(?:file/)?d/([A-Za-z0-9_-]{10,})#', $s, $m) || preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $s, $m)) return $m[1];
    return preg_match('#^[A-Za-z0-9_-]{10,}$#', $s) ? $s : '';
}

/** يستخرج معرّف يوتيوب (11 حرفًا) من أي صيغة رابط. */
function wk_parse_youtube(string $s): string {
    $s = trim($s);
    if (preg_match('#^[A-Za-z0-9_-]{11}$#', $s)) return $s;
    if (preg_match('#(?:youtu\.be/|v=|/embed/|/shorts/|/live/)([A-Za-z0-9_-]{11})#', $s, $m)) return $m[1];
    return '';
}

add_action('add_meta_boxes', function () {
    add_meta_box('wk_video_box', 'مصدر الفيديو وتفاصيله', 'wk_video_box', 'wk_video', 'normal', 'high');
    add_meta_box('wk_notice_box', 'إعدادات الإشعار', 'wk_notice_box', 'wk_notice', 'normal', 'high');
    add_meta_box('wk_report_box', 'تفاصيل البلاغ', 'wk_report_box', 'wk_report', 'normal', 'high');
});

function wk_video_box(WP_Post $post): void {
    wp_nonce_field('wk_video_save', 'wk_video_nonce');
    $g = fn($k) => get_post_meta($post->ID, $k, true);
    $drive = $g('wk_drive_id'); $yt = $g('wk_youtube_id');
    ?>
    <table class="form-table wk-form">
        <tr><th><label for="wk_drive">رابط درايف</label></th>
            <td><input type="text" id="wk_drive" name="wk_drive" class="large-text" dir="ltr" value="<?php echo esc_attr($drive ? 'https://drive.google.com/file/d/' . $drive . '/view' : ''); ?>" placeholder="https://drive.google.com/file/d/…/view">
            <p class="description">الملف يجب أن يكون مشاركًا «أي شخص لديه الرابط – مشاهد».</p></td></tr>
        <tr><th><label for="wk_youtube">أو رابط يوتيوب</label></th>
            <td><input type="text" id="wk_youtube" name="wk_youtube" class="large-text" dir="ltr" value="<?php echo esc_attr($yt ? 'https://youtu.be/' . $yt : ''); ?>" placeholder="https://youtu.be/…"></td></tr>
        <tr><th><label for="wk_thumb">رابط صورة مصغّرة</label></th>
            <td><input type="url" id="wk_thumb" name="wk_thumb" class="large-text" dir="ltr" value="<?php echo esc_attr($g('wk_thumb_url')); ?>">
            <p class="description">اختياري. «الصورة البارزة» تتغلّب عليه، وبدونهما تُستعمل صورة يوتيوب أو درايف تلقائيًا.</p></td></tr>
        <tr><th>التفاصيل</th><td class="wk-inline">
            <label>المدة (ثانية) <input type="number" min="0" name="wk_duration" value="<?php echo esc_attr($g('wk_duration')); ?>"></label>
            <label>الموسم <input type="number" min="0" name="wk_season" value="<?php echo esc_attr($g('wk_season')); ?>"></label>
            <label>الحلقة <input type="number" min="0" name="wk_episode" value="<?php echo esc_attr($g('wk_episode')); ?>"></label>
            <label>ترتيب يدوي في المجموعة <input type="number" name="wk_series_order" value="<?php echo esc_attr($g('wk_series_order')); ?>"></label>
        </td></tr>
        <tr><th>النوع</th><td><label><input type="checkbox" name="wk_is_short" value="1" <?php checked((int) $g('wk_is_short'), 1); ?>> مقطع قصير (شورتس)</label></td></tr>
        <tr><th>الإحصاءات</th><td class="wk-inline">
            <label>المشاهدات <input type="number" min="0" name="wk_views" value="<?php echo esc_attr((int) $g('wk_views')); ?>"></label>
            <label>المعجبون <input type="number" min="0" name="wk_likes" value="<?php echo esc_attr((int) $g('wk_likes')); ?>"></label>
        </td></tr>
    </table>
    <?php
}

add_action('save_post_wk_video', function (int $post_id) {
    if (!isset($_POST['wk_video_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wk_video_nonce'])), 'wk_video_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $txt = fn($k) => isset($_POST[$k]) ? sanitize_text_field(wp_unslash($_POST[$k])) : '';
    update_post_meta($post_id, 'wk_drive_id', wk_parse_drive($txt('wk_drive')));
    update_post_meta($post_id, 'wk_youtube_id', wk_parse_youtube($txt('wk_youtube')));
    update_post_meta($post_id, 'wk_thumb_url', esc_url_raw($txt('wk_thumb')));
    foreach (['wk_duration', 'wk_season', 'wk_episode', 'wk_views', 'wk_likes'] as $k) {
        $v = $txt($k);
        $v === '' ? delete_post_meta($post_id, $k) : update_post_meta($post_id, $k, max(0, (int) $v));
    }
    $o = $txt('wk_series_order');
    $o === '' ? delete_post_meta($post_id, 'wk_series_order') : update_post_meta($post_id, 'wk_series_order', (int) $o);
    !empty($_POST['wk_is_short']) ? update_post_meta($post_id, 'wk_is_short', 1) : delete_post_meta($post_id, 'wk_is_short');
});

/* ───────── الإشعارات ───────── */

function wk_audiences(): array {
    return ['all' => 'الجميع', 'guests' => 'الزوار غير المسجَّلين', 'viewers' => 'الأعضاء المسجَّلون', 'admins' => 'المشرفون'];
}

function wk_notice_box(WP_Post $post): void {
    wp_nonce_field('wk_notice_save', 'wk_notice_nonce');
    $aud = get_post_meta($post->ID, 'wk_audience', true) ?: 'all';
    ?>
    <p><label><strong>الفئة</strong><br><select name="wk_audience">
        <?php foreach (wk_audiences() as $k => $l) printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($aud, $k, false), esc_html($l)); ?>
    </select></label></p>
    <p><label><strong>رابط (اختياري)</strong><br><input type="url" name="wk_link" class="large-text" dir="ltr" value="<?php echo esc_attr(get_post_meta($post->ID, 'wk_link', true)); ?>"></label></p>
    <p class="description">العنوان يظهر في قائمة الجرس، والنص (حتى 500 حرف) تحته.</p>
    <?php
}

add_action('save_post_wk_notice', function (int $post_id) {
    if (!isset($_POST['wk_notice_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wk_notice_nonce'])), 'wk_notice_save')) return;
    if (!current_user_can('manage_options')) return;
    $aud = sanitize_key(wp_unslash($_POST['wk_audience'] ?? 'all'));
    update_post_meta($post_id, 'wk_audience', array_key_exists($aud, wk_audiences()) ? $aud : 'all');
    update_post_meta($post_id, 'wk_link', esc_url_raw(wp_unslash($_POST['wk_link'] ?? '')));
});

/* ───────── البلاغات ───────── */

function wk_report_box(WP_Post $post): void {
    $vid = (int) get_post_meta($post->ID, 'wk_video', true);
    printf('<p><strong>الفيديو:</strong> %s</p>', $vid && get_post($vid) ? sprintf('<a href="%s">%s</a> — <a href="%s">تعديله</a>', esc_url(get_permalink($vid)), esc_html(get_the_title($vid)), esc_url(get_edit_post_link($vid))) : 'محذوف');
    printf('<p><strong>السبب:</strong> %s</p>', esc_html(get_post_meta($post->ID, 'wk_reason', true)));
    printf('<p><strong>ملاحظة الزائر:</strong><br>%s</p>', nl2br(esc_html(get_post_meta($post->ID, 'wk_note', true))));
    echo '<p class="description">بعد معالجة البلاغ انقله إلى سلة المهملات.</p>';
}

/* ───────── حقول المجموعات والتصنيفات ───────── */

foreach (['wk_series', 'wk_category'] as $tax) {
    add_action("{$tax}_add_form_fields", function () {
        echo '<div class="form-field"><label for="wk_cover_image">رابط صورة الغلاف</label><input type="url" name="wk_cover_image" id="wk_cover_image" dir="ltr"><p>اختياري. بدونها تُستعمل صورة أول فيديو.</p></div>';
        wp_nonce_field('wk_term_save', 'wk_term_nonce');
    });
    add_action("{$tax}_edit_form_fields", function (WP_Term $t) {
        wp_nonce_field('wk_term_save', 'wk_term_nonce');
        printf('<tr class="form-field"><th><label for="wk_cover_image">رابط صورة الغلاف</label></th><td><input type="url" name="wk_cover_image" id="wk_cover_image" dir="ltr" value="%s"><p class="description">اختياري. بدونها تُستعمل صورة أول فيديو.</p></td></tr>', esc_attr(get_term_meta($t->term_id, 'wk_cover_image', true)));
    });
    $save = function (int $term_id) {
        if (!isset($_POST['wk_term_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wk_term_nonce'])), 'wk_term_save')) return;
        if (!current_user_can('manage_categories')) return;
        update_term_meta($term_id, 'wk_cover_image', esc_url_raw(wp_unslash($_POST['wk_cover_image'] ?? '')));
    };
    add_action("created_{$tax}", $save);
    add_action("edited_{$tax}", $save);
}

/* ───────── أعمدة قوائم اللوحة ───────── */

add_filter('manage_wk_video_posts_columns', function ($c) {
    $new = [];
    foreach ($c as $k => $l) {
        if ($k === 'title') $new['wk_thumb'] = 'الصورة';
        $new[$k] = $l;
    }
    $new['wk_views'] = 'المشاهدات';
    $new['wk_kind'] = 'النوع';
    return $new;
});
add_action('manage_wk_video_posts_custom_column', function ($col, $id) {
    if ($col === 'wk_thumb') printf('<img src="%s" alt="" style="width:96px;aspect-ratio:16/9;object-fit:cover;border-radius:6px" referrerpolicy="no-referrer">', esc_url(wk_thumb_url($id, 'thumbnail')));
    if ($col === 'wk_views') echo esc_html(number_format_i18n((int) get_post_meta($id, 'wk_views', true)));
    if ($col === 'wk_kind') echo get_post_meta($id, 'wk_is_short', true) ? 'شورتس' : (get_post_meta($id, 'wk_youtube_id', true) ? 'يوتيوب' : 'درايف');
}, 10, 2);

add_filter('manage_wk_notice_posts_columns', fn($c) => array_merge($c, ['wk_audience' => 'الفئة']));
add_action('manage_wk_notice_posts_custom_column', function ($col, $id) {
    if ($col === 'wk_audience') echo esc_html(wk_audiences()[get_post_meta($id, 'wk_audience', true) ?: 'all'] ?? '');
}, 10, 2);

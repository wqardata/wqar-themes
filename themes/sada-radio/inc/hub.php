<?php
/**
 * قائمة «الإذاعة» في لوحة التحكم:
 * - نظرة عامة: أرقام الموقع، وما ينتظر المراجعة، وما يحتاج انتباهًا، وآخر الإضافات.
 * - إضافة: صفحة واحدة لكل أنواع الإضافة: صوت أو سورة، ملف واحد أو مجلد كامل من درايف.
 *   الملف يُحفظ عبر admin-post (sada_add_audio / sada_add_surah)، والمجلد يُرسَل إلى جدول الاستيراد.
 * - الترتيب: تصنيفات الأصوات والقرّاء في صفحة واحدة بتبويبين.
 * - وتحتها أيضًا: البرامج والمقدمون والشركاء (show_in_menu)، وإعدادات جوجل، والقالب والنسخ الاحتياطية.
 */
if (!defined('ABSPATH')) exit;

/** رابط صفحة الإضافة. $type: audio | surah */
function sada_add_url($type = 'audio', $args = []) {
    $type = ($type === 'surah') ? 'surah' : 'audio';
    return add_query_arg(array_merge(['page' => 'sada-add', 'type' => $type], $args), admin_url('admin.php'));
}

/* ====================== القائمة ====================== */

add_action('admin_menu', function () {
    add_menu_page('الإذاعة', 'الإذاعة', 'edit_posts', 'sada-home', 'sada_home_page', 'dashicons-controls-volumeon', 3);
    add_submenu_page('sada-home', 'نظرة عامة', 'نظرة عامة', 'edit_posts', 'sada-home', 'sada_home_page');
    add_submenu_page('sada-home', 'إضافة', 'إضافة', 'edit_posts', 'sada-add', 'sada_add_page');
    add_submenu_page('sada-home', 'الترتيب', 'الترتيب', 'manage_categories', 'sada-order', 'sada_order_page', 20);
}, 9);

/* ترتيب ثابت لعناصر قائمة «الإذاعة»: اليومي أولًا، ثم أقسام الرئيسية، ثم الإعدادات */
add_action('admin_menu', function () {
    global $submenu;
    if (empty($submenu['sada-home'])) return;
    $want = [
        'sada-home', 'sada-add',
        'edit.php?post_type=program', 'edit.php?post_type=host', 'edit.php?post_type=platform',
        'sada-order', 'sada-google-settings', 'sada-mail', 'sada-theme-download',
    ];
    usort($submenu['sada-home'], function ($a, $b) use ($want) {
        $x = array_search($a[2], $want, true);
        $y = array_search($b[2], $want, true);
        return ($x === false ? 99 : $x) - ($y === false ? 99 : $y);
    });
}, 1000);

/* صفحة «الترتيب»: تبويبان، تصنيفات الأصوات وبطاقات القرّاء */
function sada_order_page() {
    if (!current_user_can('manage_categories')) return;
    $tab  = (isset($_GET['tab']) && $_GET['tab'] === 'reciters') ? 'reciters' : 'cats';
    $tabs = ['cats' => 'تصنيفات الأصوات', 'reciters' => 'القرّاء (المصاحف)'];
    ?>
    <div class="wrap" dir="rtl">
      <h1>الترتيب</h1>
      <nav class="nav-tab-wrapper" aria-label="ما الذي ترتّبه؟">
        <?php foreach ($tabs as $k => $label) : ?>
          <a class="nav-tab<?php echo $k === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=sada-order&tab=' . $k)); ?>"<?php echo $k === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
      </nav>
      <?php
      if ($tab === 'reciters' && function_exists('sada_reciter_order_page')) sada_reciter_order_page();
      elseif (function_exists('sada_cat_order_page')) sada_cat_order_page();
      ?>
    </div>
    <?php
}

/* صفحتا جدول الاستيراد تبقيان مسجّلتين (خطوة ثانية لرابط مجلد) لكن تختفيان من القوائم */
add_action('admin_menu', function () {
    remove_submenu_page('edit.php?post_type=episode', 'sada-drive-import');
    remove_submenu_page('edit.php?post_type=mushaf_track', 'sada-mushaf-import');
}, 999);

/* الروابط القديمة (مفضّلات أو روابط محفوظة) لصفحات لم تعد موجودة تتحوّل إلى مكانها الجديد.
   ووردبريس يرفض الصفحة غير المسجّلة (403) قبل admin_init، لذلك نحوّل في لحظة الرفض نفسها */
add_action('admin_page_access_denied', function () {
    if (!is_user_logged_in()) return;
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    $old = ['sada-add-audio' => 'audio', 'sada-add-surah' => 'surah'];
    if (isset($old[$page]) && current_user_can('edit_posts')) {
        wp_safe_redirect(sada_add_url($old[$page]));
        exit;
    }
    $ord = ['sada-cat-order' => 'cats', 'sada-reciter-order' => 'reciters'];
    if (isset($ord[$page]) && current_user_can('manage_categories')) {
        wp_safe_redirect(admin_url('admin.php?page=sada-order&tab=' . $ord[$page]));
        exit;
    }
    /* صفحتان انتقلتا من تحت «الأصوات» إلى «الإذاعة»: الرابط القديم (edit.php?post_type=episode&page=…) يتحوّل للجديد */
    if (in_array($page, ['sada-google-settings', 'sada-theme-download'], true) && current_user_can('manage_options')) {
        wp_safe_redirect(admin_url('admin.php?page=' . $page));
        exit;
    }
});

add_action('admin_init', function () {
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    if ($page === '') return;
    /* جدول الاستيراد يُفتح فقط بإرسال رابط مجلد؛ فتحه مباشرة يعيد إلى صفحة الإضافة */
    $imp = ['sada-drive-import' => 'audio', 'sada-mushaf-import' => 'surah'];
    if (isset($imp[$page]) && (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST')) {
        wp_safe_redirect(sada_add_url($imp[$page]));
        exit;
    }
});

add_action('admin_enqueue_scripts', function () {
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    if ($page !== 'sada-add') return;
    wp_enqueue_script('sada-add', get_template_directory_uri() . '/assets/add.js', [], wp_get_theme()->get('Version'), true);
    wp_localize_script('sada-add', 'sadaAdd', [
        'ajax'      => admin_url('admin-ajax.php'),
        'nonce'     => wp_create_nonce('sada_drive_info'),
        'key'       => function_exists('sada_google_public_key') ? sada_google_public_key() : '',
        'post'      => admin_url('admin-post.php'),
        'importA'   => admin_url('edit.php?post_type=episode&page=sada-drive-import'),
        'importS'   => admin_url('edit.php?post_type=mushaf_track&page=sada-mushaf-import'),
        'canImport' => current_user_can('manage_options') ? '1' : '',
    ]);
});

/* ====================== صفحة الإضافة ====================== */

function sada_add_page() {
    if (!current_user_can('edit_posts')) return;

    $type = (isset($_GET['type']) && $_GET['type'] === 'surah') ? 'surah' : 'audio';
    $msg  = isset($_GET['sada_msg']) ? sanitize_key(wp_unslash($_GET['sada_msg'])) : '';
    $pid  = isset($_GET['pid']) ? absint($_GET['pid']) : 0;
    $rec  = isset($_GET['rec']) ? absint($_GET['rec']) : 0;
    /* يبقى آخر نوع مصحف اخترته لتسهيل إضافة عدة سور متتالية */
    $mt   = isset($_GET['mtype']) ? sanitize_key(wp_unslash($_GET['mtype'])) : 'murattal';
    if ($mt !== '' && !isset(sada_mushaf_types()[$mt])) $mt = 'murattal';
    $noun = ($type === 'surah') ? 'السورة' : 'الصوت';

    global $wpdb;
    $programs = (array) $wpdb->get_col(
        "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_sada_program' AND meta_value <> '' ORDER BY meta_value ASC LIMIT 50"
    );
    ?>
    <div class="wrap sada-addp" dir="rtl">
      <h1>إضافة</h1>

      <?php if ($pid && in_array($msg, ['added', 'pending', 'exists'], true) && (current_user_can('edit_post', $pid) || (int) get_post_field('post_author', $pid) === get_current_user_id() || get_post_status($pid) === 'publish')) :
          $t = esc_html(get_the_title($pid));
          $edit = get_edit_post_link($pid); ?>
        <?php if ($msg === 'added') : ?>
          <div class="notice notice-success is-dismissible"><p>
            تمت إضافة «<strong><?php echo $t; ?></strong>».
            <?php if ($type === 'audio') : ?><a href="<?php echo esc_url(get_permalink($pid)); ?>" target="_blank" rel="noopener">عرض</a> ·<?php endif; ?>
            <?php if ($edit) : ?><a href="<?php echo esc_url($edit); ?>">تعديل</a><?php endif; ?>
          </p></div>
        <?php elseif ($msg === 'pending') : ?>
          <div class="notice notice-info is-dismissible"><p>
            أُرسل «<strong><?php echo $t; ?></strong>» للمراجعة، ويظهر في الموقع بعد موافقة محرر أو مدير.
          </p></div>
        <?php else : ?>
          <div class="notice notice-warning is-dismissible"><p>
            هذا الملف مضاف سابقًا باسم «<strong><?php echo $t; ?></strong>».
            <?php if ($edit) : ?><a href="<?php echo esc_url($edit); ?>">تعديل</a><?php endif; ?>
          </p></div>
        <?php endif; ?>
      <?php elseif ($msg === 'missing') : ?>
        <div class="notice notice-error is-dismissible"><p><?php echo $type === 'surah' ? 'الرابط والاسم واختيار القارئ مطلوبة.' : 'الرابط والاسم مطلوبان.'; ?></p></div>
      <?php elseif ($msg === 'failed') : ?>
        <div class="notice notice-error is-dismissible"><p>تعذّر حفظ <?php echo esc_html($noun); ?>. حاول مرة أخرى.</p></div>
      <?php endif; ?>

      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="sada-add-form">
        <?php wp_nonce_field('sada_add'); ?>
        <input type="hidden" name="action" id="sada-action" value="<?php echo $type === 'surah' ? 'sada_add_surah' : 'sada_add_audio'; ?>">
        <input type="hidden" name="sada_action" id="sada-fetch" value="fetch" disabled>
        <input type="hidden" name="folder" id="sada-folder" disabled>

        <fieldset class="sada-kind">
          <legend>ماذا تضيف؟</legend>
          <label><input type="radio" name="sada_kind" value="audio" <?php checked($type, 'audio'); ?>> <span>صوت</span></label>
          <label><input type="radio" name="sada_kind" value="surah" <?php checked($type, 'surah'); ?>> <span>سورة من مصحف</span></label>
        </fieldset>

        <p class="sada-url-row">
          <label for="sada-url"><strong>رابط درايف</strong></label>
          <input type="text" id="sada-url" name="audio_url" class="large-text" style="direction:ltr" placeholder="https://drive.google.com/..." autocomplete="off" autofocus>
          <span class="description">رابط <strong>ملف</strong> يُضاف مباشرة، ورابط <strong>مجلد</strong> يعرض جدولًا بملفاته تراجعه ثم تستورده دفعة واحدة. المشاركة: «أي شخص لديه الرابط ← مشاهد».</span>
        </p>
        <p id="sada-status" class="description" aria-live="polite"></p>

        <div id="sada-fields" hidden>
          <table class="form-table" role="presentation">
            <tr class="sada-surah">
              <th><label for="sada-reciter">القارئ</label></th>
              <td>
                <?php sada_reciter_dropdown($rec); ?>
                <a class="sada-side" href="<?php echo esc_url(sada_reciters_link()); ?>">إدارة القرّاء</a>
              </td>
            </tr>
            <tr class="sada-surah">
              <th><label for="sada-mtype">نوع المصحف</label></th>
              <td><?php echo sada_mushaf_type_select('mushaf_type', $mt, 'sada-mtype'); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
            </tr>
            <tr class="sada-file">
              <th><label for="sada-name">الاسم</label></th>
              <td><input type="text" id="sada-name" name="audio_title" class="large-text">
                <p class="description sada-surah">رقم السورة وحده (مثل 18 أو 018) يتحوّل تلقائيًا إلى اسمها.</p></td>
            </tr>
            <tr class="sada-file">
              <th><label for="sada-dur">المدة</label></th>
              <td><input type="text" id="sada-dur" name="audio_duration" class="regular-text" placeholder="مثال: 24 دقيقة"></td>
            </tr>
            <tr class="sada-file sada-audio">
              <th><label for="sada-prog">البرنامج <small>(اختياري)</small></label></th>
              <td>
                <input type="text" id="sada-prog" name="audio_program" class="regular-text" list="sada-progs" autocomplete="off">
                <datalist id="sada-progs">
                  <?php foreach ($programs as $pr) : ?><option value="<?php echo esc_attr($pr); ?>"><?php endforeach; ?>
                </datalist>
              </td>
            </tr>
            <tr class="sada-file sada-audio">
              <th><label for="sada-cat">التصنيف <small>(اختياري)</small></label></th>
              <td>
                <?php wp_dropdown_categories(['taxonomy' => 'episode_cat', 'name' => 'audio_cat', 'id' => 'sada-cat', 'hide_empty' => 0, 'show_option_none' => 'بدون تصنيف', 'option_none_value' => '0', 'hierarchical' => true]); ?>
                <a class="sada-side" href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=episode_cat&post_type=episode')); ?>">إدارة التصنيفات</a>
              </td>
            </tr>
            <tr class="sada-file">
              <th><label for="sada-state">الحالة</label></th>
              <td><select id="sada-state" name="audio_status"><?php echo sada_status_options($type === 'surah' ? 'mushaf_track' : 'episode'); // phpcs:ignore WordPress.Security.EscapeOutput ?></select></td>
            </tr>
          </table>
          <p id="sada-folder-note" class="description" hidden></p>
          <?php submit_button('إضافة', 'primary', 'submit', true, ['id' => 'sada-submit', 'disabled' => 'disabled']); ?>
        </div>
      </form>
    </div>
    <style>
      .sada-addp form{max-width:780px}
      .sada-addp [hidden]{display:none!important}
      .sada-kind{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0 8px;border:0;padding:0}
      .sada-kind legend{font-weight:600;margin-bottom:8px;padding:0}
      .sada-kind label{position:relative}
      .sada-kind input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
      .sada-kind span{display:inline-block;padding:8px 18px;border:1px solid #8c8f94;border-radius:999px;background:#fff;cursor:pointer}
      .sada-kind input:checked + span{background:#2271b1;border-color:#2271b1;color:#fff}
      .sada-kind input:focus-visible + span{box-shadow:0 0 0 2px #fff,0 0 0 4px #2271b1}
      .sada-url-row label{display:block;margin-bottom:6px}
      .sada-url-row .description{display:block;margin-top:6px}
      #sada-status{min-height:22px;font-weight:600}
      .sada-side{margin-inline-start:10px}
    </style>
    <?php
}

/* ====================== نظرة عامة ====================== */

/** شروط «ما يحتاج انتباهًا»: duration (بلا مدة) أو cat (صوت بلا تصنيف) أو broken (رابط معطّل) */
function sada_missing_query($missing) {
    if ($missing === 'duration') {
        return ['meta_query' => [['relation' => 'OR',
            ['key' => '_sada_duration', 'compare' => 'NOT EXISTS'],
            ['key' => '_sada_duration', 'value' => ''],
        ]]];
    }
    if ($missing === 'cat') {
        return ['tax_query' => [['taxonomy' => 'episode_cat', 'operator' => 'NOT EXISTS']]];
    }
    if ($missing === 'broken') {
        return ['meta_query' => [['key' => '_sada_link_status', 'value' => 'broken']]];
    }
    return [];
}

function sada_missing_count($post_type, $missing) {
    $q = new WP_Query(array_merge([
        'post_type' => $post_type, 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids',
        'update_post_meta_cache' => false, 'update_post_term_cache' => false,
    ], sada_missing_query($missing)));
    return (int) $q->found_posts;
}

/* روابط «عرض» من النظرة العامة تفتح القائمة مصفّاة بما ينقصه شيء */
add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query()) return;
    $m  = isset($_GET['sada_missing']) ? sanitize_key(wp_unslash($_GET['sada_missing'])) : '';
    $pt = $q->get('post_type');
    if ($m === '' || !in_array($pt, ['episode', 'mushaf_track'], true)) return;
    if ($m === 'cat' && $pt !== 'episode') return;
    foreach (sada_missing_query($m) as $k => $v) $q->set($k, $v);
});

add_action('admin_notices', function () {
    $m = isset($_GET['sada_missing']) ? sanitize_key(wp_unslash($_GET['sada_missing'])) : '';
    if (!in_array($m, ['duration', 'cat', 'broken'], true)) return;
    $s = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$s || $s->base !== 'edit' || !in_array($s->post_type, ['episode', 'mushaf_track'], true)) return;
    printf(
        '<div class="notice notice-info"><p>%s <a href="%s">عرض الكل</a></p></div>',
        esc_html($m === 'cat' ? 'تعرض الآن الأصوات التي بلا تصنيف.' : ($m === 'broken' ? 'تعرض الآن العناصر التي روابطها معطّلة. أصلح المشاركة في درايف أو الرابط، ثم اضغط «افحص الرابط» تحت العنصر.' : 'تعرض الآن العناصر المنشورة التي بلا مدة.')),
        esc_url(admin_url('edit.php?post_type=' . $s->post_type))
    );
});

/* نشر سريع لما ينتظر المراجعة */
add_action('admin_post_sada_quick_publish', function () {
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    check_admin_referer('sada_quick_publish_' . $id);
    $p = get_post($id);
    if (!$p || !in_array($p->post_type, ['episode', 'mushaf_track'], true) || $p->post_status !== 'pending'
        || !sada_can_publish($p->post_type) || !current_user_can('edit_post', $id)) {
        wp_die('غير مصرّح لك بهذا الإجراء.', '', ['response' => 403]);
    }
    wp_publish_post($id);
    wp_safe_redirect(add_query_arg(['page' => 'sada-home', 'published' => $id], admin_url('admin.php')));
    exit;
});

function sada_home_page() {
    if (!current_user_can('edit_posts')) return;

    $labels  = ['episode' => 'صوت', 'mushaf_track' => 'سورة'];
    $can_pub = sada_can_publish('episode');
    $admin   = current_user_can('manage_options');
    $others  = current_user_can('edit_others_posts');

    $ep  = wp_count_posts('episode');
    $mu  = wp_count_posts('mushaf_track');
    $rc  = wp_count_terms(['taxonomy' => 'mushaf_reciter', 'hide_empty' => true]);
    $ct  = wp_count_terms(['taxonomy' => 'episode_cat', 'hide_empty' => false]);
    $rc  = is_wp_error($rc) ? 0 : (int) $rc;
    $ct  = is_wp_error($ct) ? 0 : (int) $ct;

    $pending_args = ['post_type' => array_keys($labels), 'post_status' => 'pending', 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'DESC'];
    if (!$can_pub) $pending_args['author'] = get_current_user_id();
    $pending = get_posts($pending_args);

    $recent_args = ['post_type' => array_keys($labels), 'post_status' => ['publish', 'pending', 'draft', 'future'], 'posts_per_page' => 8, 'orderby' => 'date', 'order' => 'DESC'];
    if (!$others) $recent_args['author'] = get_current_user_id();
    $recent = get_posts($recent_args);

    /* ما يحتاج انتباهًا: [عدد, نص, رابط القائمة المصفّاة] */
    $checks = [];
    if (function_exists('sada_lc_run')) {
        $checks[] = [sada_missing_count('episode', 'broken'), 'أصوات روابطها معطّلة', admin_url('edit.php?post_type=episode&post_status=publish&sada_missing=broken')];
        if ((int) $mu->publish > 0) {
            $checks[] = [sada_missing_count('mushaf_track', 'broken'), 'سور روابطها معطّلة', admin_url('edit.php?post_type=mushaf_track&post_status=publish&sada_missing=broken')];
        }
    }
    $checks[] = [sada_missing_count('episode', 'duration'), 'أصوات منشورة بلا مدة', admin_url('edit.php?post_type=episode&post_status=publish&sada_missing=duration')];
    if ($ct > 0) {
        $checks[] = [sada_missing_count('episode', 'cat'), 'أصوات منشورة بلا تصنيف', admin_url('edit.php?post_type=episode&post_status=publish&sada_missing=cat')];
    }
    if ((int) $mu->publish > 0) {
        $checks[] = [sada_missing_count('mushaf_track', 'duration'), 'سور منشورة بلا مدة', admin_url('edit.php?post_type=mushaf_track&post_status=publish&sada_missing=duration')];
    }

    $published = isset($_GET['published']) ? absint($_GET['published']) : 0;
    $date = function ($p) { return wp_date('j F Y', get_post_timestamp($p)); };
    ?>
    <div class="wrap sada-home" dir="rtl">
      <h1>الإذاعة</h1>

      <?php if (isset($_GET['checked'])) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html('تم فحص ' . number_format_i18n(absint($_GET['checked'])) . ' رابطًا. الباقي يُفحص تلقائيًا كل ساعة.'); ?></p></div>
      <?php endif; ?>
      <?php if ($published) : ?>
        <div class="notice notice-success is-dismissible"><p>تم نشر «<strong><?php echo esc_html(get_the_title($published)); ?></strong>».</p></div>
      <?php endif; ?>

      <div class="sada-actions">
        <a class="button button-primary button-hero" href="<?php echo esc_url(sada_add_url('audio')); ?>">+ إضافة صوت</a>
        <a class="button button-hero" href="<?php echo esc_url(sada_add_url('surah')); ?>">+ إضافة سورة</a>
        <?php if (current_user_can('customize')) : ?><a class="button button-hero" href="<?php echo esc_url(admin_url('customize.php')); ?>">تخصيص الموقع</a><?php endif; ?>
        <a class="button button-hero" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener">عرض الموقع ↗</a>
      </div>

      <div class="sada-stats">
        <a class="sada-stat" href="<?php echo esc_url(admin_url('edit.php?post_type=episode')); ?>"><strong><?php echo esc_html(number_format_i18n((int) $ep->publish)); ?></strong><span>صوت منشور</span></a>
        <a class="sada-stat" href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=episode_cat&post_type=episode')); ?>"><strong><?php echo esc_html(number_format_i18n($ct)); ?></strong><span>تصنيف</span></a>
        <a class="sada-stat" href="<?php echo esc_url(admin_url('edit.php?post_type=mushaf_track')); ?>"><strong><?php echo esc_html(number_format_i18n((int) $mu->publish)); ?></strong><span>سورة منشورة</span></a>
        <a class="sada-stat" href="<?php echo esc_url(sada_reciters_link()); ?>"><strong><?php echo esc_html(number_format_i18n($rc)); ?></strong><span>قارئ</span></a>
        <?php if (function_exists('sada_stat_month_total')) : ?>
          <div class="sada-stat"><strong><?php echo esc_html(number_format_i18n(sada_stat_month_total())); ?></strong><span>استماع هذا الشهر</span></div>
        <?php endif; ?>
      </div>

      <div class="sada-grid">

        <section class="sada-card">
          <h2><?php echo $can_pub ? 'بانتظار المراجعة' : 'إضافاتي بانتظار المراجعة'; ?> <span class="sada-tag"><?php echo esc_html(number_format_i18n(count($pending))); ?></span></h2>
          <?php if (!$pending) : ?>
            <p class="sada-muted">لا شيء ينتظر المراجعة ✓</p>
          <?php else : ?>
            <ul class="sada-list">
              <?php foreach ($pending as $p) :
                  $edit = get_edit_post_link($p->ID); ?>
                <li>
                  <span>
                    <strong><?php echo esc_html(get_the_title($p)); ?></strong>
                    <span class="sada-tag"><?php echo esc_html($labels[$p->post_type]); ?></span>
                    <br><small class="sada-muted"><?php echo esc_html(get_the_author_meta('display_name', $p->post_author) . ' · ' . $date($p)); ?></small>
                  </span>
                  <span class="sada-row-act">
                    <?php if ($can_pub) : ?>
                      <a class="button button-small button-primary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=sada_quick_publish&id=' . $p->ID), 'sada_quick_publish_' . $p->ID)); ?>">نشر</a>
                    <?php endif; ?>
                    <?php if ($edit) : ?><a class="button button-small" href="<?php echo esc_url($edit); ?>">تعديل</a><?php endif; ?>
                  </span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <section class="sada-card">
          <h2>يحتاج انتباهك</h2>
          <ul class="sada-list">
            <?php foreach ($checks as $c) : ?>
              <li class="<?php echo $c[0] ? '' : 'is-ok'; ?>">
                <span><i class="sada-dot" aria-hidden="true"></i><?php echo esc_html($c[1]); ?>: <strong><?php echo esc_html(number_format_i18n($c[0])); ?></strong></span>
                <?php if ($c[0]) : ?><a class="button button-small" href="<?php echo esc_url($c[2]); ?>">عرض</a><?php endif; ?>
              </li>
            <?php endforeach; ?>
            <?php if (function_exists('sada_lc_run') && $others) :
                $lr = (int) get_option('sada_lc_last_run', 0);
                $unk = get_posts(['post_type' => ['episode', 'mushaf_track'], 'post_status' => 'publish', 'posts_per_page' => 200, 'fields' => 'ids', 'no_found_rows' => true,
                    'meta_query' => [['key' => '_sada_link_note', 'compare' => 'EXISTS']]]);
                if ($unk) :
                    $why = sada_lc_note_human((string) get_post_meta($unk[0], '_sada_link_note', true)); ?>
              <li>
                <span><i class="sada-dot" aria-hidden="true"></i><?php echo esc_html(sprintf('تعذّر فحص %s رابطًا: %s', number_format_i18n(count($unk)), $why)); ?></span>
              </li>
                <?php endif; ?>
              <li class="is-ok">
                <span><i class="sada-dot" aria-hidden="true"></i><?php echo esc_html('تُفحص الروابط تلقائيًا كل ساعة · آخر فحص: ' . ($lr ? wp_date('j F - H:i', $lr) : 'لم يبدأ بعد')); ?></span>
                <a class="button button-small" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=sada_link_check_now'), 'sada_link_check_now')); ?>">افحص الآن</a>
              </li>
            <?php endif; ?>
            <?php if ($admin) :
                $srv = function_exists('sada_google_key') ? sada_google_key() : '';
                $pub = function_exists('sada_google_public_key') ? sada_google_public_key() : '';
                $gtxt = $pub !== '' ? 'مفتاح المتصفح مفعّل: البث عبر Drive API' : ($srv !== '' ? 'لا يوجد مفتاح متصفح: قد يظهر مشغّل درايف بدل مشغّل القالب' : 'لا يوجد مفتاح جوجل: البث بالطريقة العامة'); ?>
              <li class="<?php echo ($pub === '' && $srv !== '') ? '' : 'is-ok'; ?>">
                <span><i class="sada-dot" aria-hidden="true"></i><?php echo esc_html($gtxt); ?></span>
                <a class="button button-small" href="<?php echo esc_url(admin_url('admin.php?page=sada-google-settings')); ?>">الإعدادات</a>
              </li>
              <?php if (function_exists('sada_td_backups')) :
                  $baks = sada_td_backups(); ?>
                <li class="<?php echo $baks ? 'is-ok' : ''; ?>">
                  <span><i class="sada-dot" aria-hidden="true"></i><?php echo $baks ? esc_html('آخر نسخة احتياطية للقالب: ' . wp_date('j F Y - H:i', $baks[0]['time'])) : 'لا توجد نسخة احتياطية للقالب بعد'; ?></span>
                  <a class="button button-small" href="<?php echo esc_url(admin_url('admin.php?page=sada-theme-download')); ?>">النسخ</a>
                </li>
              <?php endif; ?>
            <?php endif; ?>
          </ul>
        </section>

        <?php if (function_exists('sada_stat_top')) :
            $top  = sada_stat_top(8);
            $mk   = sada_stat_month_key();
            $bad  = sada_stat_failing(8);
            $nobk = function ($p) { return (string) get_post_meta($p->ID, '_sada_audio2', true) === ''; }; ?>
        <section class="sada-card">
          <h2>تعذّر تشغيلها عند المستمعين <small class="sada-muted">(آخر 14 يومًا)</small></h2>
          <?php if (!$bad) : ?>
            <p class="sada-muted">لم يُبلَّغ عن فشل تشغيل ✓</p>
          <?php else : ?>
            <p class="sada-muted" style="margin-top:0">غالبًا بسبب «حد التنزيل» في درايف للملفات كثيرة الاستماع. الحل: رابط احتياطي (نسخة ثانية من الملف) في شاشة التعديل.</p>
            <ul class="sada-list">
              <?php foreach ($bad as $row) :
                  list($p, $c) = $row;
                  $edit = get_edit_post_link($p->ID); ?>
                <li>
                  <span>
                    <?php echo esc_html(get_the_title($p)); ?>
                    <span class="sada-tag"><?php echo esc_html($labels[$p->post_type]); ?></span>
                    <?php if ($nobk($p)) : ?><span class="sada-tag is-warn">بلا رابط احتياطي</span><?php endif; ?>
                    <br><small class="sada-muted"><?php echo esc_html(sprintf('%s مرة', number_format_i18n($c))); ?></small>
                  </span>
                  <?php if ($edit) : ?><a class="button button-small" href="<?php echo esc_url($edit); ?>"><?php echo $nobk($p) ? 'أضف رابطًا احتياطيًا' : 'تعديل'; ?></a><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <section class="sada-card">
          <h2>الأكثر استماعًا هذا الشهر</h2>
          <?php if (!$top) : ?>
            <p class="sada-muted">لا يوجد استماع مسجَّل بعد هذا الشهر. يبدأ العدّ تلقائيًا مع أول تشغيل.</p>
          <?php else : ?>
            <ul class="sada-list">
              <?php foreach ($top as $p) :
                  $m = (int) get_post_meta($p->ID, $mk, true);
                  $t = (int) get_post_meta($p->ID, '_sada_plays', true);
                  $edit = get_edit_post_link($p->ID); ?>
                <li>
                  <span>
                    <?php echo esc_html(get_the_title($p)); ?>
                    <span class="sada-tag"><?php echo esc_html($labels[$p->post_type]); ?></span>
                    <br><small class="sada-muted"><?php echo esc_html(sprintf('%s هذا الشهر · %s إجمالًا', number_format_i18n($m), number_format_i18n($t))); ?></small>
                  </span>
                  <?php if ($edit && $nobk($p)) : ?><a class="button button-small" href="<?php echo esc_url($edit); ?>" title="الأكثر استماعًا أولى بنسخة احتياطية تخفف حد التنزيل في درايف">+ رابط احتياطي</a><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="sada-card">
          <h2>آخر الإضافات</h2>
          <?php if (!$recent) : ?>
            <p class="sada-muted">لا توجد إضافات بعد. ابدأ من «إضافة صوت».</p>
          <?php else : ?>
            <ul class="sada-list">
              <?php foreach ($recent as $p) :
                  $so = get_post_status_object($p->post_status);
                  $edit = get_edit_post_link($p->ID); ?>
                <li>
                  <span>
                    <?php echo esc_html(get_the_title($p)); ?>
                    <span class="sada-tag"><?php echo esc_html($labels[$p->post_type]); ?></span>
                    <?php if ($p->post_status !== 'publish' && $so) : ?><span class="sada-tag is-warn"><?php echo esc_html($so->label); ?></span><?php endif; ?>
                    <br><small class="sada-muted"><?php echo esc_html($date($p)); ?></small>
                  </span>
                  <?php if ($edit) : ?><a class="button button-small" href="<?php echo esc_url($edit); ?>">تعديل</a><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

      </div>
    </div>
    <style>
      .sada-home .sada-actions{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0}
      .sada-home .sada-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;max-width:1200px;margin:0 0 16px}
      .sada-home .sada-stat{display:block;background:#fff;border:1px solid #c3c4c7;border-radius:8px;padding:14px 16px;text-decoration:none;color:#1d2327}
      .sada-home .sada-stat:hover,.sada-home .sada-stat:focus{border-color:#2271b1}
      .sada-home .sada-stat strong{display:block;font-size:28px;line-height:1.25}
      .sada-home .sada-stat span{color:#646970}
      .sada-home .sada-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;max-width:1200px;align-items:start}
      .sada-home .sada-card{background:#fff;border:1px solid #c3c4c7;border-radius:8px;padding:14px 18px}
      .sada-home .sada-card h2{margin:4px 0 10px;font-size:15px;display:flex;align-items:center;gap:8px}
      .sada-home .sada-list{margin:0}
      .sada-home .sada-list li{display:flex;gap:10px;align-items:center;justify-content:space-between;padding:9px 0;margin:0;border-top:1px solid #f0f0f1}
      .sada-home .sada-list li:first-child{border-top:0}
      .sada-home .sada-row-act{display:flex;gap:6px;flex-shrink:0}
      .sada-home .sada-dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-inline-end:8px;background:#dba617;vertical-align:middle}
      .sada-home .is-ok .sada-dot{background:#00a32a}
      .sada-home .sada-muted{color:#646970}
      .sada-home .sada-tag{display:inline-block;font-size:11px;font-weight:400;line-height:1.7;padding:0 8px;border-radius:999px;background:#f0f0f1;color:#50575e}
      .sada-home .sada-tag.is-warn{background:#fcf0d0;color:#6b4f00}
    </style>
    <?php
}

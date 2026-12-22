<?php
if (!defined('ABSPATH')) exit;

/** صفحات لوحة /lwha غير نماذج الإعدادات: نظرة عامة، والمجموعات، والبلاغات، وصفحات الموقع، والحماية، وووردبريس، والمستخدمون. */

/* ───────── نظرة عامة ───────── */
/** ما يحتاج تصرفًا من صاحب الحساب: [النص، الرابط، نص الزر]. */
function wk_lwha_attention(): array {
    $out = [];
    if (current_user_can('manage_options')) {
        $r = (int) wp_count_posts('wk_report')->publish;
        if ($r) $out[] = ['بلاغات من الزوار: ' . number_format_i18n($r), wk_lwha_url('reports'), 'مراجعة'];
        if (get_option('permalink_structure') !== '/%postname%/') $out[] = ['شكل روابط الموقع لا يناسب القالب', wk_lwha_url('wp') . '#cz-links', 'إصلاح'];
        if (wk_missing_pages()) $out[] = ['صفحات يحتاجها الموقع غير موجودة', wk_lwha_url('pages'), 'عرض'];
        $m = wkl_mail_state();
        if ($m !== 'ready') $out[] = [$m === 'error' ? 'تعذّر إرسال آخر رسالة من بريد الموقع' : 'لم يُؤكَّد بريد الموقع بعد', wk_lwha_url('mail'), 'فتح البريد'];
    }
    foreach (wk_updates() as $x) $out[] = [$x[1], $x[2], 'عرض'];
    return $out;
}

function wk_lwha_overview(): void {
    global $wpdb;
    $admin = current_user_can('manage_options');
    $nf = fn($n) => number_format_i18n((int) $n);
    $todo = wk_lwha_attention();
    if ($todo || $admin) {
        echo '<section class="wkl-card wkl-todo' . ($todo ? '' : ' is-ok') . '"><header class="wkl-card__head"><h2>' . ($todo ? 'يحتاج انتباهك' : 'لا شيء ينتظرك الآن') . '</h2></header>';
        if ($todo) {
            echo '<ul>';
            foreach ($todo as $x) echo '<li><span>' . esc_html($x[0]) . '</span><a class="wkl-btn" href="' . esc_url($x[1]) . '">' . esc_html($x[2]) . '</a></li>';
            echo '</ul>';
        }
        echo '</section>';
    }
    echo '<div class="wkl-quick"><a class="wkl-btn wkl-btn--primary" href="' . esc_url(wk_lwha_url('studio') . '#new') . '"><span class="dashicons dashicons-plus-alt2"></span> إضافة فيديو</a>';
    if ($admin) echo '<a class="wkl-btn" href="' . esc_url(wk_lwha_url('notices')) . '"><span class="dashicons dashicons-megaphone"></span> إرسال إشعار</a>';
    echo '</div>';

    $pub = "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'wk_video' AND post_status = 'publish'";
    $sum = fn(string $key) => (int) $wpdb->get_var($wpdb->prepare("SELECT SUM(meta_value + 0) FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ($pub)", $key));
    $count = wp_count_posts('wk_video');
    $hidden = (int) $count->draft + (int) $count->pending + (int) $count->private;
    $shorts = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = 'wk_is_short' AND meta_value = '1' AND post_id IN ($pub)");
    $daily = wk_daily_views();
    $since = (string) get_option('wk_daily_since', '');
    $range = isset($_GET['r']) && in_array((string) (is_string($_GET['r']) ? $_GET['r'] : ''), ['7', '30', '90'], true) ? (int) $_GET['r'] : 30;
    $last = function (int $n) use ($daily): array {
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) { $d = wp_date('Y-m-d', time() - $i * DAY_IN_SECONDS); $out[$d] = (int) ($daily[$d] ?? 0); }
        return $out;
    };
    $days = $last($range);
    echo '<div class="wkl-tiles">';
    foreach ([
        ['مشاهدات اليوم', array_sum($last(1)), $since ? '' : 'يبدأ التسجيل مع أول مشاهدة'],
        ['آخر 7 أيام', array_sum($last(7)), 'مشاهدة'],
        ['إجمالي المشاهدات', $sum('wk_views'), 'لكل الفيديوهات'],
        ['الإعجابات', $sum('wk_likes'), ''],
        ['الفيديوهات', (int) $count->publish, $hidden ? 'و' . $nf($hidden) . ' مخفي' : '', wk_lwha_url('studio')],
        ['المقاطع القصيرة', $shorts, ''],
    ] as $t) {
        $tag = isset($t[3]) ? 'a' : 'div';
        echo '<' . $tag . (isset($t[3]) ? ' href="' . esc_url($t[3]) . '"' : '') . ' class="wkl-tile"><span>' . esc_html($t[0]) . '</span><b>' . $nf($t[1]) . '</b>' . ($t[2] !== '' ? '<small>' . esc_html($t[2]) . '</small>' : '') . '</' . $tag . '>';
    }
    echo '</div>';

    // مخطط الإقبال اليومي (SVG)
    $max = max(1, max($days));
    $W = 640; $H = 200; $pad = 24; $bw = ($W - $pad * 2) / count($days);
    echo '<section class="wkl-card"><div class="wkl-cardbar"><h2>الإقبال اليومي</h2><div class="wkl-seg" role="group" aria-label="المدة">';
    foreach ([7 => '7 أيام', 30 => '30 يومًا', 90 => '90 يومًا'] as $r => $l) printf('<a href="%s"%s>%s</a>', esc_url(wk_lwha_url('overview', ['r' => $r])), $r === $range ? ' class="on" aria-current="true"' : '', esc_html($l));
    echo '</div></div><p class="wkl-desc">مجموع المدة: ' . $nf(array_sum($days)) . ' مشاهدة' . ($since ? '. التسجيل اليومي يعمل منذ ' . esc_html(wp_date('j F Y', strtotime($since))) . '.' : '. يبدأ التسجيل اليومي مع أول مشاهدة.') . '</p>';
    echo '<div class="wkl-chart"><svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="مشاهدات كل يوم خلال ' . $range . ' يومًا" preserveAspectRatio="none">';
    foreach ([0.25, 0.5, 0.75, 1] as $g) { $y = $H - $pad - ($H - $pad * 2) * $g; echo '<line x1="' . $pad . '" x2="' . ($W - $pad) . '" y1="' . $y . '" y2="' . $y . '"/>'; }
    $i = 0;
    foreach ($days as $d => $v) {
        $h = ($H - $pad * 2) * ($v / $max);
        printf('<rect x="%.1F" y="%.1F" width="%.1F" height="%.1F" rx="3"><title>%s: %s مشاهدة</title></rect>', $pad + $i * $bw + $bw * 0.15, $H - $pad - $h, $bw * 0.7, max($h, $v ? 2 : 0), esc_html(wp_date('j F', strtotime($d))), $nf($v));
        $i++;
    }
    echo '</svg><div class="wkl-chart__x" dir="ltr"><span>' . esc_html(wp_date('j/n', strtotime((string) array_key_first($days)))) . '</span><span dir="rtl">الأعلى في يوم: ' . $nf(max($days)) . '</span><span>' . esc_html(wp_date('j/n', strtotime((string) array_key_last($days)))) . '</span></div></div></section>';

    $top = get_posts(['post_type' => 'wk_video', 'numberposts' => 5, 'meta_key' => 'wk_views', 'orderby' => 'meta_value_num', 'order' => 'DESC']);
    // لا تظهر مسودات الآخرين لمن لا يعدّلها.
    $new = get_posts(['post_type' => 'wk_video', 'numberposts' => 5, 'post_status' => current_user_can('edit_others_posts') ? ['publish', 'draft'] : 'publish']);
    echo '<div class="wkl-cols">';
    foreach (['الأكثر مشاهدة' => $top, 'أحدث الإضافات' => $new] as $title => $list) {
        echo '<section class="wkl-card"><header class="wkl-card__head"><h2>' . esc_html($title) . '</h2></header><ol class="wkl-vlist">';
        foreach ($list as $p) {
            $v = wk_video($p);
            $href = current_user_can('edit_post', $p->ID) ? wk_lwha_url('studio') . '#edit-' . $p->ID : get_permalink($p);
            echo '<li><a href="' . esc_url($href) . '"><img src="' . esc_url($v['thumb']) . '" alt="" referrerpolicy="no-referrer" loading="lazy"><span><b>' . esc_html($v['title']) . '</b><small>' . $nf($v['views']) . ' مشاهدة' . ($p->post_status !== 'publish' ? ' · مسودة' : '') . '</small></span></a></li>';
        }
        if (!$list) echo '<li class="wkl-desc">لا شيء بعد.</li>';
        echo '</ol></section>';
    }
    echo '</div>';
}

/* ───────── البلاغات ───────── */
function wk_lwha_reports(): void {
    if (!current_user_can('manage_options')) return;
    $q = new WP_Query(['post_type' => 'wk_report', 'post_status' => 'publish', 'posts_per_page' => 100]);
    if (!$q->posts) { echo '<section class="wkl-card"><p>لا توجد بلاغات. 🎉</p></section>'; return; }
    foreach ($q->posts as $p) {
        $vid = (int) get_post_meta($p->ID, 'wk_video', true);
        if ($vid && get_post_type($vid) !== 'wk_video') $vid = 0;
        $note = (string) get_post_meta($p->ID, 'wk_note', true);
        echo '<article class="wkl-card wkl-report"><div><h2>' . esc_html((string) get_post_meta($p->ID, 'wk_reason', true)) . '</h2>';
        echo '<p>' . ($vid ? '<a href="' . esc_url(get_permalink($vid)) . '" target="_blank" rel="noopener">' . esc_html(get_the_title($vid)) . '</a>' : 'فيديو محذوف') . '</p>';
        if ($note !== '') echo '<p class="wkl-note">' . esc_html($note) . '</p>';
        echo '<small class="wkl-desc">' . esc_html(wp_date('j F Y، H:i', get_post_time('U', true, $p))) . '</small></div><div class="wkl-acts">';
        if ($vid) echo '<a class="wkl-btn" href="' . esc_url(wk_lwha_url('studio') . '#edit-' . $vid) . '">تعديل الفيديو</a>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . wp_nonce_field('wk_report_del', '_wpnonce', false, false) . '<input type="hidden" name="action" value="wk_report_del"><input type="hidden" name="id" value="' . (int) $p->ID . '"><button class="wkl-btn wkl-btn--primary">تمت المعالجة</button></form></div></article>';
    }
}
add_action('admin_post_wk_report_del', function () {
    if (!current_user_can('manage_options')) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_report_del');
    $id = absint($_POST['id'] ?? 0);
    if (get_post_type($id) === 'wk_report') wp_delete_post($id, true);
    wk_done('حُذف البلاغ.', 'reports');
});

/* ───────── المجموعات والتصنيفات ───────── */
function wk_lwha_series(): void {
    foreach (['wk_series' => 'المجموعات', 'wk_category' => 'التصنيفات'] as $tax => $label) {
        $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'name']);
        $terms = is_wp_error($terms) ? [] : $terms;
        echo '<section class="wkl-card" id="cz-' . esc_attr($tax) . '"><div class="wkl-cardbar"><h2>' . esc_html($label . ' (' . number_format_i18n(count($terms)) . ')') . '</h2><a class="wkl-btn" href="' . esc_url(wk_go('edit-tags.php?taxonomy=' . $tax . '&post_type=wk_video', 'series')) . '"><span class="dashicons dashicons-plus-alt2"></span> إضافة وإدارة</a></div><div class="wkl-rows">';
        if (!$terms) echo '<p class="wkl-desc">لا شيء بعد.</p>';
        foreach ($terms as $t) {
            $cover = wk_term_cover($t);
            echo '<div class="wkl-row">' . ($cover ? '<img src="' . esc_url($cover) . '" alt="" referrerpolicy="no-referrer" loading="lazy">' : '<span class="wkl-row__ph">' . esc_html(mb_substr($t->name, 0, 1)) . '</span>');
            echo '<div class="wkl-row__t"><b>' . esc_html($t->name) . '</b><small>' . esc_html(number_format_i18n($t->count)) . ' فيديو</small></div>';
            echo '<a class="wkl-btn wkl-btn--ghost" href="' . esc_url(get_term_link($t)) . '" target="_blank" rel="noopener">عرض</a>';
            if (current_user_can('edit_term', $t->term_id)) echo '<a class="wkl-btn" href="' . esc_url(wk_go(wk_term_path($t), 'series')) . '">تعديل</a>';
            echo '</div>';
        }
        echo '</div></section>';
    }
}

/* ───────── صفحات الموقع ───────── */
/** صفحات القالب الموجودة: [القالب => المنشور]، ويدخل فيها ما ليس منشورًا. */
function wk_site_pages(): array {
    $out = [];
    foreach (array_keys(wk_required_pages()) as $tpl) {
        $f = get_pages(['meta_key' => '_wp_page_template', 'meta_value' => 'page-templates/' . $tpl . '.php', 'number' => 1, 'post_status' => 'publish,draft,private']);
        if ($f) $out[$tpl] = $f[0];
    }
    return $out;
}
function wk_missing_pages(): array { return array_diff_key(wk_required_pages(), wk_site_pages()); }

function wk_lwha_pages(): void {
    if (!current_user_can('manage_options')) return;
    $have = wk_site_pages();
    echo '<section class="wkl-card"><header class="wkl-card__head"><h2>صفحات القالب</h2><p>محتواها يأتي من أقسام اللوحة، وعنوانها ورابطها من هنا.</p></header><div class="wkl-rows">';
    $from = ['radio' => 'radio', 'adhkar' => 'adhkar', 'prayer' => 'adhan', 'series' => 'series', 'shorts' => 'studio'];
    foreach (wk_required_pages() as $tpl => [$title]) {
        $p = $have[$tpl] ?? null;
        echo '<div class="wkl-row"><div class="wkl-row__t"><b>' . esc_html($p ? $p->post_title : $title) . '</b><small>' . ($p ? esc_html($p->post_status === 'publish' ? 'منشورة' : 'غير منشورة') . ' · <span dir="ltr">' . esc_html(urldecode((string) wp_parse_url((string) get_permalink($p), PHP_URL_PATH))) . '</span>' : 'غير موجودة') . '</small></div>';
        if (isset($from[$tpl])) echo '<a class="wkl-btn wkl-btn--ghost" href="' . esc_url(wk_lwha_url($from[$tpl])) . '">المحتوى</a>';
        if ($p) echo '<a class="wkl-btn wkl-btn--ghost" href="' . esc_url(get_permalink($p)) . '" target="_blank" rel="noopener">عرض</a><a class="wkl-btn" href="' . esc_url(wk_go('post.php?post=' . $p->ID . '&action=edit', 'pages')) . '">تعديل</a>';
        echo '</div>';
    }
    echo '</div>';
    if (count($have) < count(wk_required_pages())) echo '<form class="wkl-actions" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . wp_nonce_field('wk_pages_fix', '_wpnonce', false, false) . '<input type="hidden" name="action" value="wk_pages_fix"><button class="wkl-btn wkl-btn--primary">إنشاء الصفحات الناقصة</button></form>';
    echo '</section><section class="wkl-card"><header class="wkl-card__head"><h2>المحتوى العام</h2></header><ul class="wkl-linklist">';
    foreach (['edit.php?post_type=page' => 'كل الصفحات', 'post-new.php?post_type=page' => 'إضافة صفحة', 'upload.php' => 'مكتبة الصور والملفات'] as $go => $l) echo '<li><a href="' . esc_url(wk_go($go, 'pages')) . '">' . esc_html($l) . '<span class="dashicons dashicons-arrow-left-alt2"></span></a></li>';
    echo '</ul></section>';
}
add_action('admin_post_wk_pages_fix', function () {
    if (!current_user_can('manage_options')) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_pages_fix');
    wk_create_pages();
    wk_done('أُنشئت الصفحات الناقصة.', 'pages');
});

/* ───────── الحماية ───────── */
function wk_lwha_protect(): void {
    if (!current_user_can('manage_options')) return;
    wk_uploads_guard();
    $base = untrailingslashit(wp_upload_dir(null, false)['basedir']);
    $rows = [
        [(bool) wq_cfg('login_guard'), 'حد لمحاولات الدخول الخاطئة', 'من يخطئ في كلمة السر مرات كثيرة يُوقف مؤقتًا.'],
        [!get_option('users_can_register'), 'إنشاء الحسابات مغلق للزوار', 'أنت وحدك تنشئ الحسابات من «المستخدمون».'],
        [true, 'أسماء الدخول مخفية عن الزوار', 'لا تظهر في روابط الموقع ولا في بياناته العامة.'],
        [is_file($base . '/index.html') || is_file($base . '/index.php'), 'قوائم ملفات الرفع مغلقة', 'الصور تظهر في صفحاتها كالعادة، ولا يمكن تصفّح المجلد كله.'],
        [is_ssl(), 'الاتصال مشفّر (https)', is_ssl() ? 'الموقع يُفتح برابط آمن.' : 'اطلب من الاستضافة تفعيل شهادة SSL.'],
        [!(defined('WP_DEBUG') && WP_DEBUG && (!defined('WP_DEBUG_DISPLAY') || WP_DEBUG_DISPLAY)), 'رسائل الأخطاء التقنية مخفية', 'إظهارها للزوار يكشف مسارات الخادم. تُضبط من ملف wp-config.php.'],
        [is_file(WPMU_PLUGIN_DIR . '/' . wq_cfg('rescue_file')), 'صفحة الإنقاذ جاهزة', 'إن تعطّل الموقع بعد تحديث تفتحها أنت وترجع إلى نسخة سابقة. رابطها في «القالب والنسخ».'],
    ];
    echo '<section class="wkl-card"><header class="wkl-card__head"><h2>حال الحماية</h2><p>تعمل وحدها، ولا تحتاج منك شيئًا إلا ما عليه علامة تنبيه.</p></header><ul class="wkl-status">';
    foreach ($rows as [$ok, $t, $d]) echo '<li class="' . ($ok ? 'is-ok' : 'is-bad') . '"><span class="dashicons dashicons-' . ($ok ? 'yes-alt' : 'warning') . '" aria-hidden="true"></span><div><b>' . esc_html($t) . '</b><small>' . ($ok ? '' : 'يحتاج انتباهك. ') . esc_html($d) . '</small></div></li>';
    echo '</ul></section><section class="wkl-card"><header class="wkl-card__head"><h2>حسابك</h2></header><ul class="wkl-linklist"><li><a href="' . esc_url(wk_go('profile.php', 'protect')) . '">تغيير كلمة السر وبيانات حسابك<span class="dashicons dashicons-arrow-left-alt2"></span></a></li><li><a href="' . esc_url(wk_lwha_url('users')) . '">حسابات المشرفين<span class="dashicons dashicons-arrow-left-alt2"></span></a></li></ul></section>';
}

/* ───────── إعدادات ووردبريس ───────── */
function wk_lwha_wp(): void {
    if (!current_user_can('manage_options')) return;
    wk_form_open('wk_wp_settings');
    wkl_card('lang', 'اللغة والوقت');
    echo '<label class="wkl-field" id="f-lang"><span class="wkl-label">لغة لوحة ووردبريس</span>';
    wp_dropdown_languages(['name' => 'WPLANG', 'id' => 'WPLANG', 'selected' => get_locale() === 'en_US' ? '' : get_locale(), 'languages' => get_available_languages(), 'show_available_translations' => current_user_can('install_languages')]);
    echo '<small class="wkl-desc">العربية تُنزَّل تلقائيًا عند اختيارها إن سمحت الاستضافة.</small></label>';
    // المنطقة غير المحددة تبقى كما هي حتى يختارها المدير، فلا يغيّرها الحفظ دون قصد.
    $tz = (string) get_option('timezone_string');
    echo '<label class="wkl-field" id="f-tz"><span class="wkl-label">المنطقة الزمنية</span><select name="timezone_string">' . ($tz === '' ? '<option value="" selected>كما هي الآن (' . esc_html(wp_timezone_string()) . ')</option>' : '') . wp_timezone_choice($tz !== '' ? $tz : 'none', get_user_locale()) . '</select><small class="wkl-desc">لتواريخ الفيديوهات والإشعارات. مواقيت الصلاة تُحسب لكل زائر حسب جهازه.</small></label>';
    wkl_card_end();
    $ok = get_option('permalink_structure') === '/%postname%/';
    wkl_card('links', 'الروابط');
    echo $ok ? '<p class="wkl-ok">الروابط مضبوطة كما يحتاجها الموقع.</p>' : '<p class="wkl-bad">شكل الروابط الحالي لا يناسب الموقع؛ روابط الفيديوهات والمجموعات لن تعمل.</p>';
    echo '<label class="wkl-check" id="f-perma"><input type="checkbox" name="fix_permalinks" value="1"' . ($ok ? '' : ' checked') . '> <span>إعادة ضبط الروابط عند الحفظ</span></label>';
    wkl_card_end();
    wkl_card('visit', 'الزوار ومحركات البحث');
    wkl_check('blog_public', (bool) get_option('blog_public'), 'السماح لجوجل ومحركات البحث بإظهار الموقع');
    wkl_check('no_comments', get_option('default_comment_status') === 'closed', 'إيقاف تعليقات ووردبريس (الموقع لا يستعملها)');
    wkl_card_end();
    wkl_card('mail', 'بريد إدارة الموقع');
    echo '<p>تصل إليه تنبيهات ووردبريس: <b dir="ltr">' . esc_html((string) get_option('admin_email')) . '</b></p><p class="wkl-desc">تغييره يحتاج تأكيدًا من البريد الجديد، فيتم من <a href="' . esc_url(wk_go('options-general.php', 'wp')) . '">إعدادات ووردبريس العامة</a>.</p>';
    wkl_card_end();
    wk_form_close();
}

/* ───────── المستخدمون: المدير ينشئ الحسابات من هنا (التسجيل العام مغلق) ───────── */
function wk_user_roles(): array {
    return ['administrator' => 'مدير — صلاحيات كاملة', 'editor' => 'مشرف محتوى — الفيديوهات والمجموعات فقط'];
}

function wk_lwha_users(): void {
    if (!current_user_can('create_users')) return;
    $me = get_current_user_id();
    $users = get_users(['orderby' => 'registered', 'order' => 'ASC', 'number' => 200]);
    $pass = get_transient('wk_new_pass_' . $me);
    if ($pass) delete_transient('wk_new_pass_' . $me);
    if (is_array($pass)) {
        echo '<section class="wkl-card wkl-todo"><header class="wkl-card__head"><h2>بيانات الحساب الجديد</h2><p>انسخها الآن وأرسلها لصاحب الحساب؛ لن تظهر مرة أخرى.</p></header>';
        echo '<p>اسم المستخدم: <code class="wkl-code" dir="ltr">' . esc_html($pass['login']) . '</code></p><p>كلمة المرور: <code class="wkl-code" dir="ltr">' . esc_html($pass['pass']) . '</code> <button type="button" class="wkl-btn" data-wkl-copy="' . esc_attr($pass['pass']) . '">نسخ</button></p></section>';
    }
    $post = esc_url(admin_url('admin-post.php'));
    echo '<section class="wkl-card"><header class="wkl-card__head"><h2>الحسابات (' . esc_html(number_format_i18n(count($users))) . ')</h2><p>رابط الدخول: <span dir="ltr">' . esc_html(wp_login_url()) . '</span></p></header><div class="wkl-rows">';
    foreach ($users as $u) {
        $role = (string) (reset($u->roles) ?: '');
        $label = wk_user_roles()[$role] ?? ($role ? translate_user_role(wp_roles()->roles[$role]['name'] ?? $role) : 'بلا صلاحية');
        echo '<div class="wkl-row wkl-row--user">' . get_avatar($u->ID, 40, '', '') . '<div class="wkl-row__t"><b>' . esc_html($u->display_name) . ($u->ID === $me ? ' <span class="wkl-badge">أنت</span>' : '') . '</b><small dir="ltr">' . esc_html($u->user_login . ' · ' . $u->user_email) . '</small><small>' . esc_html(explode(' — ', $label)[0] . ' · منذ ' . wp_date('j F Y', strtotime($u->user_registered . ' UTC'))) . '</small></div>';
        if ($u->ID !== $me) {
            echo '<form method="post" action="' . $post . '">' . wp_nonce_field('wk_user_role_' . $u->ID, '_wpnonce', false, false) . '<input type="hidden" name="action" value="wk_user_role"><input type="hidden" name="uid" value="' . (int) $u->ID . '"><select name="role" aria-label="نوع الحساب">';
            if (!isset(wk_user_roles()[$role])) echo '<option value="" selected disabled>' . esc_html($label) . '</option>';
            foreach (wk_user_roles() as $r => $l) echo '<option value="' . esc_attr($r) . '"' . selected($role, $r, false) . '>' . esc_html(explode(' — ', $l)[0]) . '</option>';
            echo '</select> <button class="wkl-btn wkl-btn--ghost">تغيير</button></form>';
            echo '<form method="post" action="' . $post . '">' . wp_nonce_field('wk_user_del_' . $u->ID, '_wpnonce', false, false) . '<input type="hidden" name="action" value="wk_user_del"><input type="hidden" name="uid" value="' . (int) $u->ID . '"><button class="wkl-btn wkl-btn--ghost wkl-btn--danger" data-wkl-confirm="' . esc_attr('حذف حساب ' . $u->display_name . '؟ تنتقل فيديوهاته إلى حسابك.') . '">حذف</button></form>';
        }
        echo '</div>';
    }
    echo '</div></section>';

    echo '<section class="wkl-card"><header class="wkl-card__head"><h2>إنشاء حساب</h2></header><form method="post" action="' . $post . '">' . wp_nonce_field('wk_user_add', '_wpnonce', false, false) . '<input type="hidden" name="action" value="wk_user_add"><div class="wkl-fields">';
    wkl_text('login', '', 'اسم المستخدم (للدخول)', 'text', 'حروف إنجليزية وأرقام فقط.', ['dir' => 'ltr', 'required' => 'required', 'pattern' => '[A-Za-z0-9._@\-]{3,60}', 'autocomplete' => 'off']);
    wkl_text('email', '', 'البريد الإلكتروني', 'email', '', ['dir' => 'ltr', 'required' => 'required', 'autocomplete' => 'off']);
    wkl_text('name', '', 'الاسم الظاهر');
    wkl_select('role', 'editor', 'نوع الحساب', wk_user_roles());
    wkl_text('pass', '', 'كلمة المرور', 'text', 'اتركها فارغة لتوليد كلمة قوية تلقائيًا، أو اكتب 10 أحرف على الأقل.', ['dir' => 'ltr', 'autocomplete' => 'new-password', 'minlength' => 10]);
    echo '</div><p class="wkl-actions"><button class="wkl-btn wkl-btn--primary">إنشاء الحساب</button></p></form></section>';
}

add_action('admin_post_wk_user_add', function () {
    if (!current_user_can('create_users')) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_user_add');
    $p = wp_unslash($_POST);
    $login = sanitize_user((string) ($p['login'] ?? ''), true);
    $email = sanitize_email((string) ($p['email'] ?? ''));
    $role = sanitize_key((string) ($p['role'] ?? 'editor'));
    if (!isset(wk_user_roles()[$role]) || ($role === 'administrator' && !current_user_can('promote_users'))) wk_done('نوع حساب غير صالح.', 'users', false);
    if (strlen($login) < 3) wk_done('اسم المستخدم قصير أو فيه حروف غير مسموحة.', 'users', false);
    if (username_exists($login)) wk_done('اسم المستخدم مستعمل.', 'users', false);
    if (!is_email($email)) wk_done('البريد الإلكتروني غير صالح.', 'users', false);
    if (email_exists($email)) wk_done('هذا البريد مستعمل في حساب آخر.', 'users', false);
    $pass = (string) ($p['pass'] ?? '');
    $generated = $pass === '';
    if ($generated) $pass = wp_generate_password(16, true, false);
    elseif (strlen($pass) < 10) wk_done('كلمة المرور قصيرة: 10 أحرف على الأقل.', 'users', false);
    $id = wp_insert_user(['user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'display_name' => sanitize_text_field((string) ($p['name'] ?? '')) ?: $login, 'role' => $role]);
    if (is_wp_error($id)) wk_done('تعذّر إنشاء الحساب: ' . $id->get_error_message(), 'users', false);
    // كلمة المرور المولَّدة تُعرض للمدير مرة واحدة فقط (لا تمر في الرابط).
    if ($generated) set_transient('wk_new_pass_' . get_current_user_id(), ['login' => $login, 'pass' => $pass], 10 * MINUTE_IN_SECONDS);
    wk_done('أُنشئ حساب ' . $login . '.', 'users', true);
});

add_action('admin_post_wk_user_role', function () {
    $uid = absint($_POST['uid'] ?? 0);
    if (!current_user_can('promote_users') || !current_user_can('edit_user', $uid)) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_user_role_' . $uid);
    $role = sanitize_key((string) wp_unslash($_POST['role'] ?? ''));
    if ($uid === get_current_user_id()) wk_done('لا يمكنك تغيير نوع حسابك أنت.', 'users', false);
    if (!isset(wk_user_roles()[$role])) wk_done('نوع حساب غير صالح.', 'users', false);
    (new WP_User($uid))->set_role($role);
    wk_done('غُيّر نوع الحساب.', 'users', true);
});

add_action('admin_post_wk_user_del', function () {
    $uid = absint($_POST['uid'] ?? 0);
    if (!current_user_can('delete_users') || !current_user_can('delete_user', $uid)) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_user_del_' . $uid);
    if ($uid === get_current_user_id()) wk_done('لا يمكنك حذف حسابك أنت.', 'users', false);
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($uid, get_current_user_id());
    wk_done('حُذف الحساب، وانتقلت فيديوهاته إلى حسابك.', 'users', true);
});

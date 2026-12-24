<?php
if (!defined('ABSPATH')) exit;

/**
 * نماذج الإعدادات في لوحة /lwha. كل صفحة تملك مسارات محددة من wk_settings، والحفظ يغيّر مساراتها وحدها
 * ويترك ما عداها كما هو (قبل 3.9 كان حفظ صفحة واحدة يكتب القسم كله، فتضيع القيم التي ليست في النموذج).
 */
function wk_setting_pages(): array {
    static $p = null;
    if ($p !== null) return $p;
    $all = fn(string $sec) => array_map(fn($k) => $sec . '.' . $k, array_keys(wk_defaults()[$sec]));
    return $p = [
        'identity' => ['site.description'],
        'colors'   => ['site.look', 'site.palette', 'site.colors', 'site.brandFont', 'site.brandColor', 'site.brandColorDark'],
        'header'   => ['site.logoHeight', 'site.showName', 'site.brandSize', 'site.noticeCount', 'site.moreShow', 'site.nav', 'site.navMore'],
        'home'     => $all('display'),
        'splash'   => ['site.splash', 'site.splashCfg'],
        'watch'    => array_merge(['site.autoplay', 'site.downloads', 'site.customPlayer'], $all('watchPage')),
        'social'   => ['site.contactEmail', 'site.supportLinks'],
        'install'  => $all('install'),
        'keys'     => ['site.driveApiKey', 'site.driveServerKey', 'site.episodeThumbsFolder', 'site.privacyEmail'],
    ];
}
/** قوائم إن حُذفت كل عناصرها لا يصل المفتاح، فنعتبرها فارغة. */
const WK_SETTING_LISTS = ['site.supportLinks', 'display.homeTabs'];

/** يدمج ما وصل من نموذج صفحة في الإعدادات الحالية، ولا يقبل مسارًا لا تملكه الصفحة. */
function wk_settings_merge(array $current, array $posted, string $page): array {
    foreach (wk_setting_pages()[$page] ?? [] as $path) {
        [$sec, $key] = explode('.', $path, 2);
        if (is_array($posted[$sec] ?? null) && array_key_exists($key, $posted[$sec])) {
            $new = $posted[$sec][$key];
            // كائن مثل الألوان: تُدمج قيمه في الموجود. قائمة مثل الروابط: تحل محل الموجود.
            $isMap = in_array($path, ['site.colors', 'site.splashCfg'], true);
            $current[$sec][$key] = $isMap && is_array($new) ? array_replace_recursive($current[$sec][$key], $new) : $new;
        } elseif (in_array($path, WK_SETTING_LISTS, true)) {
            $current[$sec][$key] = [];
        }
    }
    return $current;
}

add_action('admin_post_wk_save_settings', function () {
    if (!current_user_can('manage_options')) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_save_settings');
    $page = isset($_POST['wk_page']) ? sanitize_key(wp_unslash($_POST['wk_page'])) : '';
    if (!isset(wk_setting_pages()[$page])) wp_die('صفحة إعدادات غير معروفة.', 400);
    $posted = isset($_POST['wk']) && is_array($_POST['wk']) ? wp_unslash($_POST['wk']) : [];
    if ($page === 'home' && isset($_POST['wk_rows_text']) && is_string($_POST['wk_rows_text'])) {
        $txt = strtr(sanitize_text_field(wp_unslash($_POST['wk_rows_text'])), array_combine(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], range(0, 9)));
        $posted['display']['homeRowSizes'] = array_values(array_filter(array_map('intval', preg_split('/[^0-9]+/', $txt)))) ?: [3, 3, 3];
    }
    if ($page === 'header' && isset($_POST['wk_navplace']) && is_array($_POST['wk_navplace'])) {
        $posted['site']['nav'] = $posted['site']['navMore'] = [];
        foreach (wp_unslash($_POST['wk_navplace']) as $key => $where) {
            $key = sanitize_key($key);
            $posted['site']['nav'][$key] = $where === 'main' && !in_array($key, ['support', 'contact'], true);
            $posted['site']['navMore'][$key] = $where === 'more';
        }
    }
    update_option('wk_settings', wk_clean_settings(wk_settings_merge(wk_settings(), $posted, $page)));
    if ($page === 'identity') wk_save_wp_options();
    do_action('litespeed_purge_all'); // الصفحات المحفوظة في ذاكرة الاستضافة: يظهر التغيير فورًا
    wk_done('حُفظت الإعدادات.', $page);
});

/** إعدادات ووردبريس: يُكتب ما وصل من النموذج فقط. */
function wk_save_wp_options(): void {
    $p = wp_unslash($_POST); // phpcs:ignore — تحقق النموذج عند المستدعي.
    if (isset($p['blogname']) && trim((string) $p['blogname']) !== '') update_option('blogname', sanitize_text_field($p['blogname']));
    if (isset($p['blogdescription'])) update_option('blogdescription', sanitize_text_field($p['blogdescription']));
    if (isset($p['site_icon'])) { $i = absint($p['site_icon']); update_option('site_icon', $i && wp_attachment_is_image($i) ? $i : 0); }
    if (isset($p['custom_logo'])) { $i = absint($p['custom_logo']); $i && wp_attachment_is_image($i) ? set_theme_mod('custom_logo', $i) : remove_theme_mod('custom_logo'); }
    if (isset($p['WPLANG'])) {
        $lang = sanitize_text_field($p['WPLANG']);
        if ($lang !== '' && !in_array($lang, get_available_languages(), true) && current_user_can('install_languages')) {
            require_once ABSPATH . 'wp-admin/includes/translation-install.php';
            if (wp_can_install_language_pack()) wp_download_language_pack($lang);
        }
        if ($lang === '' || in_array($lang, get_available_languages(), true)) update_option('WPLANG', $lang);
    }
    if (isset($p['timezone_string']) && in_array($p['timezone_string'], timezone_identifiers_list(), true)) { update_option('timezone_string', $p['timezone_string']); update_option('gmt_offset', ''); }
    if (isset($p['blog_public'])) update_option('blog_public', $p['blog_public'] ? 1 : 0);
    if (isset($p['no_comments'])) {
        update_option('default_comment_status', $p['no_comments'] ? 'closed' : 'open');
        update_option('default_ping_status', $p['no_comments'] ? 'closed' : 'open');
    }
    if (!empty($p['fix_permalinks'])) { update_option('permalink_structure', '/%postname%/'); update_option('wk_flush_rewrite', 1); }
}
add_action('admin_post_wk_wp_settings', function () {
    if (!current_user_can('manage_options')) wp_die('غير مصرّح', 403);
    check_admin_referer('wk_wp_settings');
    wk_save_wp_options();
    if (get_option('default_role') !== 'subscriber') update_option('default_role', 'subscriber');
    wk_done('حُفظت الإعدادات.', 'wp');
});

/* ───────── عناصر النماذج ───────── */
/** معرّف الحقل للبحث والروابط. حقول القوائم المتكررة بلا معرّف (تتكرر أسماؤها). */
function wkl_fid(string $name): string {
    if (preg_match('/\[(\d+|__i__)\]/', $name)) return '';
    return ' id="f-' . esc_attr(trim(preg_replace('/[^A-Za-z0-9_]+/', '-', preg_replace('/^wk\[/', '', $name)), '-')) . '"';
}
function wkl_hint(string $h): string { return $h === '' ? '' : '<small class="wkl-desc">' . esc_html($h) . '</small>'; }
function wkl_attrs(array $a): string {
    $o = '';
    foreach ($a as $k => $v) $o .= ' ' . esc_attr($k) . '="' . esc_attr($v) . '"';
    return $o;
}
function wkl_text(string $name, $value, string $label, string $type = 'text', string $hint = '', array $attr = []): void {
    echo '<label class="wkl-field"' . wkl_fid($name) . '><span class="wkl-label">' . esc_html($label) . '</span><input type="' . esc_attr($type) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '"' . wkl_attrs($attr) . '>' . wkl_hint($hint) . '</label>';
}
function wkl_area(string $name, $value, string $label, int $rows = 3, string $hint = ''): void {
    echo '<label class="wkl-field"' . wkl_fid($name) . '><span class="wkl-label">' . esc_html($label) . '</span><textarea name="' . esc_attr($name) . '" rows="' . $rows . '">' . esc_textarea((string) $value) . '</textarea>' . wkl_hint($hint) . '</label>';
}
function wkl_select(string $name, $value, string $label, array $options, string $hint = ''): void {
    echo '<label class="wkl-field"' . wkl_fid($name) . '><span class="wkl-label">' . esc_html($label) . '</span><select name="' . esc_attr($name) . '">';
    foreach ($options as $k => $l) printf('<option value="%s"%s>%s</option>', esc_attr($k), selected((string) $value, (string) $k, false), esc_html($l));
    echo '</select>' . wkl_hint($hint) . '</label>';
}
function wkl_check(string $name, bool $on, string $label, string $hint = ''): void {
    printf('<label class="wkl-check"%5$s><input type="hidden" name="%1$s" value="0"><input type="checkbox" name="%1$s" value="1"%2$s> <span>%3$s%4$s</span></label>', esc_attr($name), checked($on, true, false), esc_html($label), wkl_hint($hint), wkl_fid($name));
}
function wkl_color(string $name, $value, string $label, string $def, string $hint = ''): void {
    echo '<div class="wkl-field"' . wkl_fid($name) . '><span class="wkl-label">' . esc_html($label) . '</span><div class="wkl-color" data-wkl-color><input type="color" value="' . esc_attr($value ?: $def) . '" aria-label="' . esc_attr($label) . '"><input type="text" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '" dir="ltr" maxlength="7" pattern="#[0-9A-Fa-f]{6}" placeholder="' . esc_attr($def) . '" aria-label="' . esc_attr($label . ' (رمز اللون)') . '"><button type="button" class="wkl-btn wkl-btn--ghost" data-wkl-clear>الافتراضي</button></div>' . wkl_hint($hint) . '</div>';
}
/** صورة من مكتبة الوسائط: $store = id (رقم المرفق) أو url (رابطه). */
function wkl_media(string $name, $value, string $src, string $label, string $hint = '', string $store = 'id'): void {
    echo '<div class="wkl-field"' . wkl_fid($name) . '><span class="wkl-label">' . esc_html($label) . '</span><div class="wkl-media" data-wkl-media data-store="' . esc_attr($store) . '"><img' . ($src !== '' ? ' src="' . esc_url($src) . '"' : ' hidden') . ' alt=""><input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '"><button type="button" class="wkl-btn" data-wkl-pick>اختيار صورة</button> <button type="button" class="wkl-btn wkl-btn--ghost" data-wkl-remove' . ($src !== '' ? '' : ' hidden') . '>إزالة</button></div>' . wkl_hint($hint) . '</div>';
}
function wkl_card(string $id, string $title, string $desc = ''): void {
    echo '<section class="wkl-card" id="cz-' . esc_attr($id) . '"><header class="wkl-card__head"><h2>' . esc_html($title) . '</h2>' . ($desc !== '' ? '<p>' . esc_html($desc) . '</p>' : '') . '</header><div class="wkl-fields">';
}
function wkl_card_end(): void { echo '</div></section>'; }

/** قائمة قابلة للإضافة والحذف والترتيب. القالب المخفي يحمل __i__ يستبدله admin.js بفهرس جديد. */
function wkl_repeater(string $base, array $items, callable $row, string $add): void {
    $tools = '<div class="wk-rep__tools"><button type="button" class="wkl-btn wkl-btn--ghost" data-wk-up aria-label="تقديم">↑</button><button type="button" class="wkl-btn wkl-btn--ghost" data-wk-down aria-label="تأخير">↓</button><button type="button" class="wkl-btn wkl-btn--ghost wkl-btn--danger" data-wk-del>حذف</button></div></li>';
    echo '<div class="wk-rep" data-next="' . count($items) . '"><ol class="wk-rep__list">';
    foreach (array_values($items) as $i => $it) { echo '<li class="wk-rep__row">'; $row($base . '[' . $i . ']', $it); echo $tools; }
    echo '</ol><template><li class="wk-rep__row">';
    $row($base . '[__i__]', []);
    echo $tools . '</template><button type="button" class="wkl-btn" data-wk-add><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html($add) . '</button></div>';
}

/* ───────── الصفحات ───────── */
function wk_form_open(string $action, string $page = ''): void {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="wkl-form"><input type="hidden" name="action" value="' . esc_attr($action) . '">';
    wp_nonce_field($action, '_wpnonce', false);
    if ($page !== '') echo '<input type="hidden" name="wk_page" value="' . esc_attr($page) . '">';
}
function wk_form_close(): void { echo '<div class="wkl-savebar"><button type="submit" class="wkl-btn wkl-btn--primary">حفظ الإعدادات</button></div></form>'; }

function wk_setting_page(string $page): void {
    if (!current_user_can('manage_options')) return;
    wk_form_open('wk_save_settings', $page);
    call_user_func('wk_page_' . $page, wk_settings());
    wk_form_close();
}

function wk_page_identity(array $s): void {
    $icon = (int) get_option('site_icon');
    $logo = (int) get_theme_mod('custom_logo');
    $img = fn(int $id) => $id ? (string) wp_get_attachment_image_url($id, 'medium') : '';
    wkl_card('name', 'الاسم والوصف');
    wkl_text('blogname', get_option('blogname'), 'اسم الموقع', 'text', '', ['required' => 'required']);
    wkl_text('blogdescription', get_option('blogdescription'), 'الوصف المختصر', 'text', 'يظهر في نتائج البحث.');
    wkl_area('wk[site][description]', $s['site']['description'], 'وصف الموقع عند المشاركة', 3, 'يظهر مع رابط الموقع في واتساب وفيسبوك. فارغ = الوصف المختصر.');
    wkl_card_end();
    wkl_card('logo', 'الشعار والأيقونة');
    wkl_media('custom_logo', $logo, $img($logo), 'الشعار', 'يظهر في ترويسة الموقع وفي هذه اللوحة.');
    wkl_media('site_icon', $icon, $img($icon), 'أيقونة الموقع', 'تظهر في تبويب المتصفح، وهي أيقونة التطبيق عند تثبيته. مربعة، 512×512 على الأقل.');
    wkl_card_end();
}

function wk_page_colors(array $s): void {
    $v = $s['site'];
    $n = 'wk[site]';
    wkl_card('look', 'شكل الموقع', 'يتغيّر الشكل فقط، ويمكنك الرجوع إلى الشكل السابق متى شئت. ألوانك المحفوظة لا تُمسح.');
    wkl_select("{$n}[look]", $v['look'], 'الشكل', ['play' => 'الشكل المرح', 'classic' => 'الشكل السابق']);
    wkl_select("{$n}[palette]", $v['palette'], 'ألوان الشكل المرح', wk_palette_names());
    wkl_card_end();
    wkl_card('accent', 'اللون المميّز', 'يعمل مع الشكل السابق، ومع الشكل المرح حين تختار «ألواني».');
    wkl_color("{$n}[colors][light][accent]", $v['colors']['light']['accent'] ?? '', 'الوضع الفاتح', '#087a68');
    wkl_color("{$n}[colors][dark][accent]", $v['colors']['dark']['accent'] ?? '', 'الوضع الداكن', '#2cc4a8');
    wkl_card_end();
    wkl_card('brand', 'خط اسم الموقع ولونه');
    wkl_select("{$n}[brandFont]", $v['brandFont'], 'خط الاسم', array_map(fn($f) => $f[0], wk_brand_fonts()));
    wkl_color("{$n}[brandColor]", $v['brandColor'], 'لون الاسم في الوضع الفاتح', '#087a68', 'فارغ = اللون المميّز.');
    wkl_color("{$n}[brandColorDark]", $v['brandColorDark'], 'لون الاسم في الوضع الداكن', '#2cc4a8', 'فارغ = اللون المميّز.');
    wkl_card_end();
}

function wk_page_header(array $s): void {
    $v = $s['site'];
    $n = 'wk[site]';
    wkl_card('top', 'الترويسة');
    wkl_text("{$n}[logoHeight]", $v['logoHeight'], 'ارتفاع الشعار (بكسل)', 'number', 'من 20 إلى 44', ['min' => 20, 'max' => 44]);
    wkl_check("{$n}[showName]", $v['showName'], 'إظهار اسم الموقع بجانب الشعار');
    wkl_text("{$n}[brandSize]", $v['brandSize'], 'حجم الاسم (بكسل)', 'number', 'من 16 إلى 32', ['min' => 16, 'max' => 32]);
    wkl_text("{$n}[noticeCount]", $v['noticeCount'], 'عدد الإشعارات في قائمة الجرس', 'number', '', ['min' => 1, 'max' => 20]);
    wkl_card_end();
    wkl_card('nav', 'عناصر القائمة', 'القائمة الرئيسية تظهر في الجانب وفي الشريط السفلي على الجوال (أول خمسة). القسم الثاني يظهر تحت خط فاصل في القائمة الجانبية، وفي نافذة «القائمة» على الجوال. الصفحة المخفية تبقى تعمل برابطها.');
    wkl_check("{$n}[moreShow]", !empty($v['moreShow']), 'إظهار القسم الثاني من القائمة');
    echo '<div class="wkl-navplace">';
    foreach (array_map(fn($x) => $x[1], wk_nav_all()) + ['support' => 'روابط الدعم (قناتنا…)', 'contact' => 'تواصل معنا'] as $key => $label) {
        $opts = (in_array($key, ['support', 'contact'], true) ? [] : ['main' => 'القائمة الرئيسية']) + ['more' => 'القسم الثاني', 'hide' => 'مخفي'];
        $at = !empty($v['nav'][$key]) ? 'main' : (!empty($v['navMore'][$key]) ? 'more' : 'hide');
        echo '<label id="f-nav-' . esc_attr($key) . '"><span>' . esc_html($label) . '</span><select name="wk_navplace[' . esc_attr($key) . ']">';
        foreach ($opts as $o => $l) echo '<option value="' . esc_attr($o) . '"' . selected($at, $o, false) . '>' . esc_html($l) . '</option>';
        echo '</select></label>';
    }
    echo '</div>';
    wkl_card_end();
}

function wk_page_home(array $s): void {
    $v = $s['display'];
    $n = 'wk[display]';
    wkl_card('first', 'الترتيب والعناوين');
    wkl_select("{$n}[homeOrder]", $v['homeOrder'], 'الترتيب', ['random' => 'عشوائي (يتغيّر مع كل زيارة)', 'ordered' => 'ثابت (الجديد ثم الأكثر مشاهدة ثم البقية من الأحدث)']);
    wkl_text("{$n}[newCount]", $v['newCount'], 'عدد الفيديوهات الجديدة في المجموعة الأولى', 'number', '', ['min' => 0, 'max' => 40]);
    wkl_text("{$n}[popularCount]", $v['popularCount'], 'عدد الأكثر مشاهدة في المجموعة الأولى', 'number', '', ['min' => 0, 'max' => 40]);
    wkl_text("{$n}[titleTop]", $v['titleTop'], 'عنوان المجموعة الأولى', 'text', 'فارغ = بلا عنوان');
    wkl_text("{$n}[titleRest]", $v['titleRest'], 'عنوان بقية الفيديوهات', 'text', 'فارغ = بلا عنوان');
    wkl_card_end();
    wkl_card('rows', 'الصفوف');
    wkl_check("{$n}[homeRowsCustom]", $v['homeRowsCustom'], 'صفوف مخصّصة (عدد فيديوهات كل صف على حدة)');
    wkl_text('wk_rows_text', implode('، ', $v['homeRowSizes']), 'عدد الفيديوهات في كل صف من الأعلى', 'text', 'أرقام من 1 إلى 6 مفصولة بفواصل، مثل: 3، 3، 4، 2', ['dir' => 'ltr']);
    wkl_check("{$n}[homeRowsMore]", $v['homeRowsMore'], 'بعد آخر صف مخصّص: تابع عرض بقية الفيديوهات (3 في الصف مع تحميل تدريجي)');
    wkl_text("{$n}[homeRows]", $v['homeRows'], 'عدد الصفوف في الأسلوب القديم (4 في الصف، 0 = الكل)', 'number', 'يُستعمل فقط إن لم تكن الصفوف مخصّصة', ['min' => 0, 'max' => 100]);
    wkl_card_end();
    wkl_card('shorts', 'صف المقاطع القصيرة');
    wkl_check("{$n}[shortsShow]", $v['shortsShow'], 'إظهار صف المقاطع القصيرة في الرئيسية');
    $pos = ['0' => 'أعلى الصفحة'];
    for ($i = 1; $i <= 10; $i++) $pos[(string) $i] = 'بعد الصف ' . $i;
    wkl_select("{$n}[shortsPos]", (string) $v['shortsPos'], 'موضعه', $pos + ['99' => 'في النهاية']);
    wkl_text("{$n}[shortsTitle]", $v['shortsTitle'], 'عنوانه');
    wkl_card_end();
    wkl_card('continue', 'تابع المشاهدة');
    wkl_check("{$n}[continueShow]", $v['continueShow'], 'إظهار صف «تابع المشاهدة» (من سجل متصفح الزائر)');
    wkl_text("{$n}[continueCount]", $v['continueCount'], 'عدد فيديوهات «تابع المشاهدة»', 'number', '', ['min' => 1, 'max' => 12]);
    wkl_text("{$n}[continueTitle]", $v['continueTitle'], 'عنوان الصف');
    wkl_card_end();
    wkl_card('newbadge', 'شارة «جديد»', 'تظهر على غلاف كل فيديو أو مقطع قصير حديث في الموقع كله، ثم تختفي وحدها. لا تظهر على أغلفة المجموعات.');
    wkl_check("{$n}[newBadge]", $v['newBadge'], 'إظهار الشارة');
    wkl_text("{$n}[newBadgeDays]", $v['newBadgeDays'], 'تبقى بعد النشر (أيام)', 'number', 'من 1 إلى 365', ['min' => 1, 'max' => 365]);
    wkl_text("{$n}[newBadgeText]", $v['newBadgeText'], 'نص الشارة', 'text', 'فارغ = «جديد»', ['maxlength' => 16]);
    wkl_card_end();
    wkl_card('groups', 'صفحات المجموعات');
    wkl_select("{$n}[groupOrder]", $v['groupOrder'], 'ترتيب الفيديوهات داخل صفحة المجموعة', ['newest' => 'من الأحدث إلى الأقدم', 'oldest' => 'من الأقدم إلى الأحدث', 'random' => 'عشوائي (يتغيّر مع كل زيارة)']);
    wkl_check("{$n}[seriesShowDuration]", $v['seriesShowDuration'], 'إظهار إجمالي مدة الحلقات على بطاقة المجموعة');
    wkl_card_end();
    wkl_card('tabs', 'تبويبات أعلى الرئيسية');
    wkl_check("{$n}[homeTabsCustom]", $v['homeTabsCustom'], 'تخصيص التبويبات يدويًا (بدونه: الكل والجديد وكل التصنيفات)');
    $opts = ['all' => 'الكل', 'new' => 'الجديد'];
    foreach (get_terms(['taxonomy' => 'wk_category', 'hide_empty' => false]) ?: [] as $t) $opts['cat:' . (get_term_meta($t->term_id, 'wk_legacy_id', true) ?: $t->slug)] = 'تصنيف: ' . $t->name;
    wkl_repeater("{$n}[homeTabs]", $v['homeTabs'], function ($b, $it) use ($opts) {
        $id = $it['id'] ?? 'all';
        wkl_select("{$b}[id]", $id, 'التبويب', $opts + (isset($opts[$id]) ? [] : [$id => 'تصنيف محذوف']));
        wkl_text("{$b}[label]", $it['label'] ?? '', 'النص الظاهر', 'text', 'فارغ = الاسم الافتراضي');
    }, 'إضافة تبويب');
    wkl_card_end();
}

function wk_page_splash(array $s): void {
    $sp = $s['site']['splashCfg'];
    $n = 'wk[site][splashCfg]';
    wkl_card('show', 'الشاشة والصورة');
    wkl_check('wk[site][splash]', !empty($s['site']['splash']), 'إظهار شاشة الشعار');
    wkl_media("{$n}[imageUrl]", $sp['imageUrl'], $sp['imageUrl'], 'صورة الشاشة', 'بلا اختيار = الصورة المدمجة في القالب.', 'url');
    wkl_text("{$n}[size]", $sp['size'], 'ارتفاع الصورة (بكسل)', 'number', 'من 40 إلى 360', ['min' => 40, 'max' => 360]);
    wkl_check("{$n}[showName]", !empty($sp['showName']), 'إظهار اسم الموقع تحت الصورة');
    wkl_color("{$n}[bg]", $sp['bg'], 'لون الخلفية', '#ffffff', 'فارغ = لون خلفية الموقع.');
    wkl_card_end();
    wkl_card('motion', 'الحركة');
    wkl_select("{$n}[anim]", $sp['anim'], 'حركة الدخول', wk_splash_options('in'));
    wkl_select("{$n}[motion]", $sp['motion'], 'الحركة أثناء الظهور', wk_splash_options('motion'));
    wkl_select("{$n}[out]", $sp['out'], 'طريقة الاختفاء', wk_splash_options('out'));
    wkl_text("{$n}[duration]", $sp['duration'], 'مدة الظهور (ثوانٍ)', 'number', 'من 1 إلى 8', ['min' => 1, 'max' => 8, 'step' => '0.1']);
    wkl_card_end();
}

function wk_page_watch(array $s): void {
    $v = $s['site'];
    $w = $s['watchPage'];
    $n = 'wk[site]';
    $wn = 'wk[watchPage]';
    wkl_card('player', 'المشغّل');
    wkl_check("{$n}[customPlayer]", $v['customPlayer'], 'المشغّل الخاص لفيديوهات درايف', 'أزرار الموقع: تقديم وتأخير 10 ثوانٍ، والسرعة، وملء الشاشة، والمتابعة من حيث توقّف. إن رفض درايف التشغيل المباشر يظهر مشغّل درايف الأصلي تلقائيًا.');
    wkl_check("{$n}[autoplay]", $v['autoplay'], 'تشغيل فيديوهات يوتيوب تلقائيًا عند فتح صفحتها');
    wkl_check("{$n}[downloads]", $v['downloads'], 'إظهار زر التنزيل وصفحة التنزيلات (لفيديوهات درايف)');
    wkl_text("{$wn}[driveBtnScale]", $w['driveBtnScale'], 'حجم أزرار مشغّل درايف الأصلي على الجوال (%)', 'number', 'أقل = أزرار أصغر', ['min' => 50, 'max' => 100]);
    wkl_card_end();
    wkl_card('tip', 'فقاعة «اضغط للمشاهدة عبر Drive»');
    wkl_check("{$wn}[driveTipShow]", $w['driveTipShow'], 'إظهار الفقاعة عند أول تشغيل (تشير إلى زر درايف لتغيير الجودة)');
    wkl_text("{$wn}[driveTipText]", $w['driveTipText'], 'نص الفقاعة');
    wkl_text("{$wn}[driveTipSec]", $w['driveTipSec'], 'مدة ظهورها (ثوانٍ)', 'number', '', ['min' => 2, 'max' => 30]);
    wkl_text("{$wn}[driveTipMax]", $w['driveTipMax'], 'أقصى عدد مرات للزائر', 'number', '0 = بلا حد', ['min' => 0, 'max' => 50]);
    wkl_select("{$wn}[driveTipPos]", $w['driveTipPos'], 'موضعها', ['above' => 'أعلى زر درايف', 'below' => 'أسفل المشغّل']);
    wkl_color("{$wn}[driveTipColor]", $w['driveTipColor'], 'لونها', '#087a68', 'فارغ = اللون المميّز للموقع.');
    wkl_text("{$wn}[driveTipOpacity]", $w['driveTipOpacity'], 'عتامتها (%)', 'number', '', ['min' => 10, 'max' => 100]);
    wkl_card_end();
}

function wk_page_social(array $s): void {
    wkl_card('mail', 'بريد التواصل');
    wkl_text('wk[site][contactEmail]', $s['site']['contactEmail'], 'بريد «تواصل معنا»', 'email', 'يظهر في قائمة الموقع. فارغ = لا يظهر.', ['dir' => 'ltr']);
    wkl_card_end();
    wkl_card('links', 'روابط الدعم والتواصل', 'مثل قناتكم على يوتيوب أو واتساب. تظهر في القسم الثاني من القائمة.');
    wkl_repeater('wk[site][supportLinks]', $s['site']['supportLinks'], function ($b, $it) {
        wkl_text("{$b}[label]", $it['label'] ?? '', 'النص');
        wkl_text("{$b}[url]", $it['url'] ?? '', 'الرابط', 'url', '', ['dir' => 'ltr']);
    }, 'إضافة رابط');
    wkl_card_end();
}

function wk_page_install(array $s): void {
    $v = $s['install'];
    $n = 'wk[install]';
    wkl_card('where', 'متى وأين تظهر');
    wkl_check("{$n}[enabled]", $v['enabled'], 'إظهار نافذة التثبيت');
    wkl_check("{$n}[mobile]", $v['mobile'], 'على الجوال');
    wkl_check("{$n}[desktop]", $v['desktop'], 'على الكمبيوتر');
    wkl_check("{$n}[homeOnly]", $v['homeOnly'], 'في الصفحة الرئيسية فقط');
    wkl_select("{$n}[posMobile]", $v['posMobile'], 'مكانها على الجوال', ['bottom' => 'أسفل الشاشة (فوق شريط التنقل)', 'top' => 'أعلى الشاشة (تحت الترويسة)', 'center' => 'منتصف الشاشة']);
    wkl_select("{$n}[posDesktop]", $v['posDesktop'], 'مكانها على الكمبيوتر', ['bottom-end' => 'أسفل اليسار', 'bottom-start' => 'أسفل اليمين', 'bottom-center' => 'أسفل الوسط', 'top-end' => 'أعلى اليسار', 'top-start' => 'أعلى اليمين', 'top-center' => 'أعلى الوسط', 'center' => 'منتصف الشاشة']);
    wkl_text("{$n}[delaySec]", $v['delaySec'], 'تظهر بعد (ثوانٍ)', 'number', '', ['min' => 0, 'max' => 120]);
    wkl_text("{$n}[snoozeDays]", $v['snoozeDays'], 'بعد إغلاقها لا تعود قبل (أيام)', 'number', '0 = تعود في كل زيارة', ['min' => 0, 'max' => 365]);
    wkl_text("{$n}[snoozeIos]", $v['snoozeIos'], 'وعلى آيفون وسفاري (أيام)', 'number', 'لا يخبران الموقع أن التطبيق مثبّت، فالمدة أطول', ['min' => 0, 'max' => 365]);
    wkl_card_end();
    wkl_card('text', 'النصوص واللون', '{name} = اسم الموقع. أيقونة التطبيق هي «أيقونة الموقع» في «الهوية والمشاركة».');
    wkl_text("{$n}[title]", $v['title'], 'العنوان');
    wkl_text("{$n}[subtitle]", $v['subtitle'], 'السطر الثاني');
    wkl_text("{$n}[button]", $v['button'], 'نص الزر');
    wkl_color("{$n}[appIconBg]", $v['appIconBg'], 'لون خلفية التطبيق عند فتحه', '#0f1a24', 'فارغ = لون الوضع الداكن.');
    wkl_card_end();
}

function wk_page_keys(array $s): void {
    $v = $s['site'];
    $ltr = ['dir' => 'ltr', 'autocomplete' => 'off', 'spellcheck' => 'false'];
    wkl_card('drive', 'مفاتيح Google Drive', 'من Google Cloud. اتركها كما هي إن كان الموقع يعمل.');
    wkl_text('wk[site][driveApiKey]', $v['driveApiKey'], 'مفتاح المتصفح', 'text', 'للمشغّل الخاص والإذاعة وقراءة المدد. يراه الزوار، فقيّده في Google Cloud بنطاق موقعك وبواجهة Drive API فقط.', $ltr);
    wkl_text('wk[site][driveServerKey]', $v['driveServerKey'], 'مفتاح الخادم', 'text', 'لجلب الأسماء والمدد وقوائم المجلدات. لا يظهر للزوار. قيّده بواجهة Drive API أو بعنوان خادمك، لا بالنطاق. فارغ = يُستعمل مفتاح المتصفح.', $ltr);
    wkl_card_end();
    wkl_card('thumbs', 'صور الحلقات');
    wkl_text('wk[site][episodeThumbsFolder]', $v['episodeThumbsFolder'], 'مجلد «صور الحلقات» في درايف', 'text', 'رابط المجلد أو معرّفه. كل صورة فيه اسمها <معرّف فيديو درايف>.jpg فتظهر بدل صورة درايف التلقائية. اجعله «أي شخص لديه الرابط – مشاهد». يُحدَّث كل ساعة.', $ltr);
    wkl_text('wk[site][privacyEmail]', $v['privacyEmail'], 'بريد صفحة خصوصية الأداة', 'email', 'يظهر في صفحة ' . wk_privacy_url() . ' التي تطلبها Google. فارغ = بريد التواصل.', ['dir' => 'ltr']);
    wkl_card_end();
}

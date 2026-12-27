<?php
/**
 * المصاحف الصوتية: قسم مستقل تمامًا عن الحلقات والأصوات.
 * - نوع محتوى خاص (سورة) وتصنيف خاص (القرّاء)، وقائمة خاصة في لوحة التحكم.
 * - لا تظهر في الرئيسية ولا في أرشيف الحلقات ولا في بحث الموقع.
 * - الصفحة: قالب page-mushaf.php
 */
if (!defined('ABSPATH')) exit;

/* ---------- التسجيل ---------- */
add_action('init', function () {
    register_post_type('mushaf_track', [
        'labels' => [
            'name'          => 'المصاحف الصوتية',
            'singular_name' => 'سورة',
            'menu_name'     => 'المصاحف الصوتية',
            'all_items'     => 'كل السور',
            'add_new'       => 'إضافة سورة',
            'add_new_item'  => 'إضافة سورة',
            'edit_item'     => 'تعديل السورة',
            'not_found'     => 'لا توجد سور بعد',
        ],
        'public'              => false,
        'show_ui'             => true,
        'show_in_rest'        => false,
        'has_archive'         => false,
        'rewrite'             => false,
        'query_var'           => false,
        'exclude_from_search' => true,
        'menu_icon'           => 'dashicons-format-audio',
        'menu_position'       => 6,
        'supports'            => ['title'],
    ]);

    register_taxonomy('mushaf_reciter', 'mushaf_track', [
        'labels' => [
            'name'          => 'القرّاء',
            'singular_name' => 'قارئ',
            'menu_name'     => 'القرّاء',
            'all_items'     => 'كل القرّاء',
            'add_new_item'  => 'إضافة قارئ',
            'edit_item'     => 'تعديل القارئ',
            'new_item_name' => 'اسم القارئ الجديد',
            'search_items'  => 'بحث في القرّاء',
            'not_found'     => 'لا يوجد قرّاء بعد',
        ],
        'public'            => false,
        'show_ui'           => true,
        'hierarchical'      => true,
        'show_admin_column' => true,
        'show_in_rest'      => false,
        'rewrite'           => false,
        'query_var'         => false,
    ]);
});

/* ---------- الصفحة العامة ---------- */
function sada_is_mushaf_page() {
    return is_page() && basename((string) get_page_template()) === 'page-mushaf.php';
}

add_filter('body_class', function ($c) {
    if (sada_is_mushaf_page()) $c[] = 'mushaf-mode';
    return $c;
});

/* أسماء السور بترتيب المصحف */
function sada_surah_names() {
    return [
        'الفاتحة',
        'البقرة',
        'آل عمران',
        'النساء',
        'المائدة',
        'الأنعام',
        'الأعراف',
        'الأنفال',
        'التوبة',
        'يونس',
        'هود',
        'يوسف',
        'الرعد',
        'إبراهيم',
        'الحجر',
        'النحل',
        'الإسراء',
        'الكهف',
        'مريم',
        'طه',
        'الأنبياء',
        'الحج',
        'المؤمنون',
        'النور',
        'الفرقان',
        'الشعراء',
        'النمل',
        'القصص',
        'العنكبوت',
        'الروم',
        'لقمان',
        'السجدة',
        'الأحزاب',
        'سبأ',
        'فاطر',
        'يس',
        'الصافات',
        'ص',
        'الزمر',
        'غافر',
        'فصلت',
        'الشورى',
        'الزخرف',
        'الدخان',
        'الجاثية',
        'الأحقاف',
        'محمد',
        'الفتح',
        'الحجرات',
        'ق',
        'الذاريات',
        'الطور',
        'النجم',
        'القمر',
        'الرحمن',
        'الواقعة',
        'الحديد',
        'المجادلة',
        'الحشر',
        'الممتحنة',
        'الصف',
        'الجمعة',
        'المنافقون',
        'التغابن',
        'الطلاق',
        'التحريم',
        'الملك',
        'القلم',
        'الحاقة',
        'المعارج',
        'نوح',
        'الجن',
        'المزمل',
        'المدثر',
        'القيامة',
        'الإنسان',
        'المرسلات',
        'النبأ',
        'النازعات',
        'عبس',
        'التكوير',
        'الانفطار',
        'المطففين',
        'الانشقاق',
        'البروج',
        'الطارق',
        'الأعلى',
        'الغاشية',
        'الفجر',
        'البلد',
        'الشمس',
        'الليل',
        'الضحى',
        'الشرح',
        'التين',
        'العلق',
        'القدر',
        'البينة',
        'الزلزلة',
        'العاديات',
        'القارعة',
        'التكاثر',
        'العصر',
        'الهمزة',
        'الفيل',
        'قريش',
        'الماعون',
        'الكوثر',
        'الكافرون',
        'النصر',
        'المسد',
        'الإخلاص',
        'الفلق',
        'الناس',
    ];
}

/* رقم السورة من عنوانها («سورة …»)، أو 0 إن لم يكن العنوان اسم سورة كاملًا */
function sada_surah_number($t) {
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (sada_surah_names() as $i => $n) $map[sada_ar_sort_key($n)] = $i + 1;
    }
    $k = sada_ar_sort_key(preg_replace('/^سورة\s+/u', '', trim(html_entity_decode((string) $t, ENT_QUOTES, 'UTF-8'))));
    return isset($map[$k]) ? $map[$k] : 0;
}

/* عنوان مكتوب برقم فقط (1 أو 001 أو ١) يتحوّل إلى «سورة …» بحسب ترتيب المصحف، وغيره يبقى كما هو */
function sada_surah_title($t) {
    $t = trim(strtr((string) $t, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));
    if (preg_match('/^0*(\d{1,3})$/', $t, $m)) {
        $n = (int) $m[1];
        $names = sada_surah_names();
        if ($n >= 1 && $n <= 114) return 'سورة ' . $names[$n - 1];
    }
    return $t;
}

/* مفتاح الترتيب الهجائي: يُزال التشكيل والتطويل ويُوحَّد شكل الألف والياء والتاء المربوطة، فلا يتأثر الترتيب بالهمزات */
function sada_ar_sort_key($s) {
    $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', (string) $s);
    $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي']);
    return trim(preg_replace('/\s+/u', ' ', $s));
}

/* القرّاء الذين لهم سور، بالترتيب المحفوظ في «الإذاعة ← الترتيب ← القرّاء» */
function sada_mushaf_reciters() {
    $t = get_terms(['taxonomy' => 'mushaf_reciter', 'hide_empty' => true]);
    return is_wp_error($t) ? [] : sada_sort_reciters($t);
}

/* المرتَّبون يدويًا أولًا، ثم من لم يُرتَّب (المضافون حديثًا) هجائيًا. وإن لم يُحفظ أي ترتيب فالكل هجائي */
function sada_sort_reciters($t) {
    $t = array_values($t);
    $ord = [];
    foreach ($t as $x) $ord[$x->term_id] = (int) get_term_meta($x->term_id, 'sada_order', true) ?: PHP_INT_MAX;
    $col = class_exists('Collator') ? new Collator('ar') : null;
    usort($t, function ($a, $b) use ($col, $ord) {
        if ($ord[$a->term_id] !== $ord[$b->term_id]) return $ord[$a->term_id] <=> $ord[$b->term_id];
        $x = sada_ar_sort_key($a->name); $y = sada_ar_sort_key($b->name);
        $r = $col ? $col->compare($x, $y) : strcmp($x, $y);   /* بدون intl: ترتيب رموز الحروف العربية هجائي أصلًا */
        return $r !== 0 && $r !== false ? $r : strcmp($x, $y);
    });
    return $t;
}

/* ---------- نوع المصحف (مرتل / مجود / معلم) ----------
   النوع خاصية في كل سورة (وليس في القارئ)، فيمكن للقارئ الواحد أن يكون له أكثر من مصحف:
   تُحدَّد في «الإذاعة ← إضافة» (لسورة واحدة أو لمجلد كامل) أو في تعديل السورة.
   سور بلا نوع تُجمع تحت «عام». */
function sada_mushaf_types() {
    return ['murattal' => 'مرتل', 'mujawwad' => 'مجود', 'muallim' => 'معلم'];
}

/* كل المفاتيح الممكنة في الواجهة العامة: الأنواع ثم «عام» (none) للسور بلا نوع */
function sada_mushaf_type_labels() {
    return sada_mushaf_types() + ['none' => 'عام'];
}

function sada_track_type($pid) {
    $v = (string) get_post_meta((int) $pid, '_sada_mushaf_type', true);
    $types = sada_mushaf_types();
    return isset($types[$v]) ? $v : '';
}

/* يحوّل قيمة واردة إلى مفتاح نوع صالح: مرتل/مجود/معلم أو none أو '' (غير محدد) */
function sada_clean_type_key($v) {
    $v = sanitize_key((string) $v);
    return ($v === 'none' || isset(sada_mushaf_types()[$v])) ? $v : '';
}

/* أنواع مصاحف كل القرّاء (المنشورة) بطلب واحد من قاعدة البيانات بدل طلب لكل قارئ: [رقم القارئ => الأنواع] */
function sada_all_reciter_types() {
    global $wpdb;
    $rows = $wpdb->get_results(
        "SELECT DISTINCT tt.term_id AS t, COALESCE(pm.meta_value, '') AS v FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
         INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'mushaf_reciter'
         LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_sada_mushaf_type'
         WHERE p.post_type = 'mushaf_track' AND p.post_status = 'publish'"
    );
    $have = [];
    foreach ((array) $rows as $r) $have[(int) $r->t][isset(sada_mushaf_types()[$r->v]) ? $r->v : 'none'] = true;
    $out = [];
    foreach ($have as $id => $h) {
        foreach (array_keys(sada_mushaf_type_labels()) as $k) if (isset($h[$k])) $out[$id][] = $k;
    }
    return $out;
}

/* أنواع مصاحف القارئ الموجودة فعلًا (مرتبة: مرتل، مجود، معلم، ثم عام). $any = true يشمل المسودات (للوحة التحكم) */
function sada_reciter_types($term_id, $any = false) {
    global $wpdb;
    $t = get_term((int) $term_id, 'mushaf_reciter');
    if (!$t || is_wp_error($t)) return [];
    $status = $any ? "p.post_status NOT IN ('trash','auto-draft')" : "p.post_status = 'publish'";
    $rows = $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT COALESCE(pm.meta_value, '') FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID AND tr.term_taxonomy_id = %d
         LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_sada_mushaf_type'
         WHERE p.post_type = 'mushaf_track' AND {$status}",
        (int) $t->term_taxonomy_id
    ));
    $have = [];
    foreach ((array) $rows as $v) $have[isset(sada_mushaf_types()[$v]) ? $v : 'none'] = true;
    $out = [];
    foreach (array_keys(sada_mushaf_type_labels()) as $k) if (isset($have[$k])) $out[] = $k;
    return $out;
}

/* قائمة اختيار النوع في نماذج لوحة التحكم. $none = نص خيار «بلا نوع» (أو فارغ لإخفائه) */
function sada_mushaf_type_select($name, $selected = '', $id = '', $none = 'بلا نوع') {
    $out = '<select name="' . esc_attr($name) . '"' . ($id !== '' ? ' id="' . esc_attr($id) . '"' : '') . '>';
    foreach (sada_mushaf_types() as $k => $label) {
        $out .= '<option value="' . esc_attr($k) . '"' . selected($selected, $k, false) . '>' . esc_html($label) . '</option>';
    }
    if ($none !== '') $out .= '<option value=""' . selected($selected, '', false) . '>' . esc_html($none) . '</option>';
    return $out . '</select>';
}

/* ترحيل لمرة واحدة: كان النوع محفوظًا على القارئ، فيُنسخ إلى سوره التي لا نوع لها */
add_action('init', function () {
    if (get_option('sada_mushaf_type_migrated') === '1') return;
    $terms = get_terms(['taxonomy' => 'mushaf_reciter', 'hide_empty' => false]);
    if (!is_wp_error($terms)) {
        foreach ($terms as $t) {
            $old = (string) get_term_meta($t->term_id, 'sada_mushaf_type', true);
            if (!isset(sada_mushaf_types()[$old])) continue;
            $ids = get_posts(['post_type' => 'mushaf_track', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true,
                'tax_query' => [['taxonomy' => 'mushaf_reciter', 'field' => 'term_id', 'terms' => [$t->term_id], 'include_children' => false]]]);
            foreach ($ids as $id) {
                if (get_post_meta($id, '_sada_mushaf_type', true) === '') update_post_meta($id, '_sada_mushaf_type', $old);
            }
        }
    }
    update_option('sada_mushaf_type_migrated', '1');
}, 30);

/* عمود «أنواع المصاحف» في جدول القرّاء: ما أُضيف للقارئ فعلًا */
add_filter('manage_edit-mushaf_reciter_columns', function ($cols) {
    $out = [];
    foreach ($cols as $k => $v) {
        $out[$k] = $v;
        if ($k === 'name') $out['sada_type'] = 'أنواع المصاحف';
    }
    return $out;
});
add_filter('manage_mushaf_reciter_custom_column', function ($content, $col, $term_id) {
    if ($col !== 'sada_type') return $content;
    $labels = sada_mushaf_type_labels();
    $k = sada_reciter_types($term_id, true);
    return $k ? esc_html(implode('، ', array_map(function ($x) use ($labels) { return $labels[$x]; }, $k))) : '—';
}, 10, 3);

/* بطاقة السورة: نفس شكل بطاقة الحلقة والمشغّل الواحد للصفحة */
function sada_mushaf_card($id) {
    $audio = post_password_required($id) ? '' : get_post_meta($id, '_sada_audio', true);
    $dur   = get_post_meta($id, '_sada_duration', true);
    $title = get_the_title($id);
    ?>
    <article class="ep"<?php echo sada_track_attrs($id); ?>>
        <?php echo sada_play_button((bool) $audio, $title, sada_surah_number($title)); ?>
        <div class="ep-body">
            <?php if ($dur) : ?><div class="meta"><?php echo esc_html($dur); ?></div><?php endif; ?>
            <h3><?php echo esc_html($title); ?></h3>
        </div>
        <?php if ($audio) : ?>
            <a class="dl" href="<?php echo esc_url(($did = sada_drive_id_from_url($audio)) ? sada_audio_plain_src($did) : $audio); ?>" download rel="noopener" aria-label="<?php echo esc_attr('تنزيل: ' . $title); ?>" title="تنزيل السورة"><?php echo sada_icon('download'); ?></a>
        <?php endif; ?>
    </article>
    <?php
}

/* سور القارئ بترتيب إضافتها. $type: مفتاح نوع، أو none لما بلا نوع، أو null لكل السور */
function sada_mushaf_cards($term_id, $type = null) {
    $args = [
        'post_type' => 'mushaf_track', 'post_status' => 'publish', /* صريحة: طلبات admin-ajax تُظهر المسودات للزوار بدونها */ 'posts_per_page' => 300, 'orderby' => ['date' => 'ASC', 'ID' => 'ASC'],
        'ignore_sticky_posts' => true, 'no_found_rows' => true,
        'tax_query' => [['taxonomy' => 'mushaf_reciter', 'field' => 'term_id', 'terms' => [(int) $term_id]]],
    ];
    if ($type === 'none') {
        $args['meta_query'] = [['relation' => 'OR',
            ['key' => '_sada_mushaf_type', 'compare' => 'NOT EXISTS'],
            ['key' => '_sada_mushaf_type', 'value' => ''],
        ]];
    } elseif ($type !== null && $type !== '') {
        $args['meta_query'] = [['key' => '_sada_mushaf_type', 'value' => $type]];
    }
    $q = new WP_Query($args);
    while ($q->have_posts()) { $q->the_post(); sada_mushaf_card(get_the_ID()); }
    wp_reset_postdata();
}

/* تبديل القائمة داخل المشغّل دون إعادة تحميل الصفحة */
function sada_mushaf_ajax() {
    $id = isset($_GET['term']) ? absint($_GET['term']) : 0;
    $t  = $id ? get_term($id, 'mushaf_reciter') : null;
    if (!$t || is_wp_error($t)) wp_die('', '', ['response' => 404]);
    $type = isset($_GET['type']) ? sada_clean_type_key(wp_unslash($_GET['type'])) : '';
    header('Content-Type: text/html; charset=utf-8');
    sada_mushaf_cards($id, $type !== '' ? $type : null);
    wp_die();
}
add_action('wp_ajax_sada_mushaf_list', 'sada_mushaf_ajax');
add_action('wp_ajax_nopriv_sada_mushaf_list', 'sada_mushaf_ajax');

/* أيقونة مصحف بجانب عنصر «المصحف الصوتي» في القائمة (يُتعرَّف عليه من قالب الصفحة page-mushaf.php، أو رابط مخصص إليها) */
function sada_mushaf_page_urls() {
    static $urls = null;
    if ($urls !== null) return $urls;
    $urls = [];
    $pages = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 20, 'fields' => 'ids', 'no_found_rows' => true,
                        'meta_key' => '_wp_page_template', 'meta_value' => 'page-mushaf.php']);
    foreach ($pages as $id) $urls[$id] = untrailingslashit(get_permalink($id));
    return $urls;
}

add_filter('nav_menu_item_title', function ($title, $item) {
    $urls = sada_mushaf_page_urls();
    if (!$urls) return $title;
    $hit = ($item->type === 'post_type' && $item->object === 'page' && isset($urls[(int) $item->object_id]))
        || ($item->type === 'custom' && in_array(untrailingslashit((string) $item->url), $urls, true));
    if (!$hit) return $title;
    $svg = '<svg class="menu-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . '<path d="M12 6.5C10.3 5.2 7.9 4.6 4 4.6v13.2c3.9 0 6.3.7 8 2 1.7-1.3 4.1-2 8-2V4.6c-3.9 0-6.3.6-8 1.9z"/><path d="M12 6.5v13.3"/><path d="M7 8.8h2.2M7 11.6h2.2M14.8 8.8H17M14.8 11.6H17"/></svg>';
    return $svg . $title;
}, 10, 2);

if (!is_admin()) return;

/* ---------- تصفية قائمة السور في لوحة التحكم بحسب القارئ ---------- */
add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'mushaf_track') return;
    $terms = get_terms(['taxonomy' => 'mushaf_reciter', 'hide_empty' => false]);
    if (is_wp_error($terms) || !$terms) return;
    usort($terms, function ($x, $y) { return strcmp(sada_ar_sort_key($x->name), sada_ar_sort_key($y->name)); });
    $cur = isset($_GET['reciter_filter']) ? absint($_GET['reciter_filter']) : 0;
    echo '<select name="reciter_filter" id="reciter_filter"><option value="">كل القرّاء</option>';
    foreach ($terms as $t) {
        printf('<option value="%d"%s>%s (%d)</option>', (int) $t->term_id, selected($cur, (int) $t->term_id, false), esc_html($t->name), (int) $t->count);
    }
    echo '</select>';
});

add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'mushaf_track') return;
    $id = isset($_GET['reciter_filter']) ? absint($_GET['reciter_filter']) : 0;
    if (!$id) return;
    $q->set('tax_query', [['taxonomy' => 'mushaf_reciter', 'field' => 'term_id', 'terms' => [$id], 'include_children' => false]]);
});

/* ---------- نوع المصحف في شاشات السور ---------- */
add_action('add_meta_boxes', function () {
    add_meta_box('sada_mushaf_type_box', 'نوع المصحف', function ($post) {
        wp_nonce_field('sada_track_type', 'sada_track_type_nonce');
        echo sada_mushaf_type_select('sada_track_type', sada_track_type($post->ID), '', 'بلا نوع'); // phpcs:ignore WordPress.Security.EscapeOutput
        echo '<p class="description">مرتل / مجود / معلم. يظهر للزائر في قائمة النوع بجانب قائمة القرّاء.</p>';
    }, 'mushaf_track', 'side');
});
add_action('save_post_mushaf_track', function ($post_id) {
    if (!isset($_POST['sada_track_type_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sada_track_type_nonce'])), 'sada_track_type')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $v = sanitize_key(wp_unslash($_POST['sada_track_type'] ?? ''));
    if (isset(sada_mushaf_types()[$v])) update_post_meta($post_id, '_sada_mushaf_type', $v);
    else delete_post_meta($post_id, '_sada_mushaf_type');
});

add_filter('manage_mushaf_track_posts_columns', function ($cols) {
    $out = [];
    foreach ($cols as $k => $v) {
        $out[$k] = $v;
        if ($k === 'title') $out['sada_mtype'] = 'نوع المصحف';
    }
    return $out;
});
add_action('manage_mushaf_track_posts_custom_column', function ($col, $post_id) {
    if ($col !== 'sada_mtype') return;
    $t = sada_track_type($post_id);
    echo $t !== '' ? esc_html(sada_mushaf_types()[$t]) : '—';
}, 10, 2);

add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'mushaf_track') return;
    $cur = isset($_GET['mtype_filter']) ? sada_clean_type_key(wp_unslash($_GET['mtype_filter'])) : '';
    echo '<select name="mtype_filter" id="mtype_filter"><option value="">كل الأنواع</option>';
    foreach (sada_mushaf_type_labels() as $k => $label) {
        printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($cur, $k, false), esc_html($label === 'عام' ? 'بلا نوع' : $label));
    }
    echo '</select>';
}, 11);

add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'mushaf_track') return;
    $t = isset($_GET['mtype_filter']) ? sada_clean_type_key(wp_unslash($_GET['mtype_filter'])) : '';
    if ($t === '') return;
    if ($t === 'none') $q->set('meta_query', [['relation' => 'OR', ['key' => '_sada_mushaf_type', 'compare' => 'NOT EXISTS'], ['key' => '_sada_mushaf_type', 'value' => '']]]);
    else $q->set('meta_query', [['key' => '_sada_mushaf_type', 'value' => $t]]);
});


/* ====================== لوحة التحكم ====================== */

define('SADA_MUSHAF_MENU', 'edit.php?post_type=mushaf_track');

add_action('admin_menu', function () {
    add_submenu_page(SADA_MUSHAF_MENU, 'استيراد من درايف', 'استيراد من درايف', 'manage_options', 'sada-mushaf-import', 'sada_mushaf_import_page');
    remove_submenu_page(SADA_MUSHAF_MENU, 'post-new.php?post_type=mushaf_track');
}, 99);

/* «إضافة سورة» الافتراضية تتحوّل إلى صفحة الإضافة الموحّدة */
add_action('load-post-new.php', function () {
    $type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
    if ($type === 'mushaf_track') {
        wp_safe_redirect(sada_add_url('surah'));
        exit;
    }
});

function sada_reciter_dropdown($selected = 0) {
    wp_dropdown_categories([
        'taxonomy' => 'mushaf_reciter', 'name' => 'reciter', 'id' => 'sada-reciter', 'hide_empty' => 0,
        'show_option_none' => 'اختر القارئ', 'option_none_value' => '0', 'hierarchical' => true, 'selected' => (int) $selected,
    ]);
}

function sada_reciters_link() {
    return admin_url('edit-tags.php?taxonomy=mushaf_reciter&post_type=mushaf_track');
}

/* ---------- إضافة سورة واحدة برابط درايف ---------- */
add_action('admin_post_sada_add_surah', function () {
    if (!current_user_can('edit_posts')) wp_die('غير مصرّح لك بهذا الإجراء.', '', ['response' => 403]);
    check_admin_referer('sada_add');

    $back  = sada_add_url('surah');
    $url   = esc_url_raw(wp_unslash($_POST['audio_url'] ?? ''));
    $title = sada_surah_title(sanitize_text_field(wp_unslash($_POST['audio_title'] ?? '')));
    $dur   = sanitize_text_field(wp_unslash($_POST['audio_duration'] ?? ''));
    $rec   = (int) ($_POST['reciter'] ?? 0);
    $mt    = sanitize_key(wp_unslash($_POST['mushaf_type'] ?? ''));
    if (!isset(sada_mushaf_types()[$mt])) $mt = '';
    $stat  = sada_allowed_status(sanitize_key(wp_unslash($_POST['audio_status'] ?? '')), 'mushaf_track');

    if ($url === '' || $title === '' || $rec < 1 || !term_exists($rec, 'mushaf_reciter')) {
        wp_safe_redirect(add_query_arg(['sada_msg' => 'missing', 'rec' => $rec], $back));
        exit;
    }

    $drive = sada_drive_id_from_url($url);
    if ($drive !== '') {
        $exists = get_posts([
            'post_type' => 'mushaf_track', 'post_status' => 'any', 'posts_per_page' => 1,
            'meta_key' => '_sada_drive_id', 'meta_value' => $drive, 'fields' => 'ids',
        ]);
        if ($exists) {
            wp_safe_redirect(add_query_arg(['sada_msg' => 'exists', 'pid' => (int) $exists[0], 'rec' => $rec], $back));
            exit;
        }
    }

    $pid = wp_insert_post([
        'post_type'   => 'mushaf_track',
        'post_status' => $stat,
        'post_title'  => $title,
        'post_author' => get_current_user_id(),
    ], true);
    if (is_wp_error($pid) || !$pid) {
        wp_safe_redirect(add_query_arg(['sada_msg' => 'failed', 'rec' => $rec], $back));
        exit;
    }

    update_post_meta($pid, '_sada_audio', $url);
    update_post_meta($pid, '_sada_duration', $dur);
    if ($drive !== '') update_post_meta($pid, '_sada_drive_id', $drive);
    if ($mt !== '') update_post_meta($pid, '_sada_mushaf_type', $mt);
    if (current_user_can('assign_term', $rec)) wp_set_object_terms($pid, [$rec], 'mushaf_reciter');

    wp_safe_redirect(add_query_arg(['sada_msg' => $stat === 'pending' ? 'pending' : 'added', 'pid' => (int) $pid, 'rec' => $rec, 'mtype' => $mt], $back));
    exit;
});

/* ---------- استيراد مجلد درايف كامل لقارئ ---------- */
function sada_mushaf_import_page() {
    if (!current_user_can('manage_options')) return;

    $folder = '';
    $files  = null;
    $error  = '';
    $done   = null;
    $rec    = 0;
    $mt     = 'murattal';
    $key    = function_exists('sada_google_key') ? sada_google_key() : '';

    if (!empty($_POST['sada_action'])) {
        $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
        /* يقبل نموذج الاستيراد نفسه، أو صفحة «الإذاعة ← إضافة» التي ترسل رابط المجلد إليه */
        if (!wp_verify_nonce($nonce, 'sada_mushaf_import') && !wp_verify_nonce($nonce, 'sada_add')) wp_die('انتهت صلاحية الصفحة. ارجع وأعد المحاولة.', '', ['response' => 403]);
        $action = sanitize_key($_POST['sada_action']);
        $rec    = (int) ($_POST['reciter'] ?? 0);
        $mt     = sanitize_key(wp_unslash($_POST['mushaf_type'] ?? ''));
        if (!isset(sada_mushaf_types()[$mt])) $mt = '';

        if ($rec < 1 || !term_exists($rec, 'mushaf_reciter')) {
            $error = 'اختر القارئ أولًا.';
        } elseif ($action === 'fetch') {
            $folder = sanitize_text_field(wp_unslash($_POST['folder'] ?? ''));
            $fid    = sada_drive_folder_id($folder);
            if (!$fid) {
                $error = 'لم أتعرف على رابط المجلد. انسخه من درايف: كليك يمين على المجلد ← مشاركة ← نسخ الرابط.';
            } else {
                $r = sada_drive_list($fid, $key);
                if (is_wp_error($r))  $error = $r->get_error_message();
                elseif (!$r)          $error = 'لم أجد ملفات صوتية في هذا المجلد. تأكد أن مشاركته "أي شخص لديه الرابط" وأن به ملفات mp3 أو m4a.';
                else                  $files = $r;
            }
        } elseif ($action === 'import') {
            $rows    = json_decode(wp_unslash($_POST['payload'] ?? ''), true);
            $status  = (($_POST['status'] ?? '') === 'draft') ? 'draft' : 'publish';
            $created = 0;
            $skipped = 0;
            if (is_array($rows)) {
                $n    = count($rows);
                $base = current_time('timestamp');
                foreach ($rows as $i => $row) {
                    $fid   = preg_replace('/[^A-Za-z0-9_-]/', '', $row['id'] ?? '');
                    $title = sada_surah_title(sanitize_text_field($row['title'] ?? ''));
                    $url   = esc_url_raw($row['url'] ?? '');
                    if ($title === '' || ($url === '' && $fid === '')) continue;
                    if ($url === '') $url = sada_drive_audio_url($fid);

                    if ($fid) {
                        $exists = get_posts([
                            'post_type' => 'mushaf_track', 'post_status' => 'any', 'posts_per_page' => 1,
                            'meta_key' => '_sada_drive_id', 'meta_value' => $fid, 'fields' => 'ids',
                        ]);
                        if ($exists) { $skipped++; continue; }
                    }
                    /* ترتيب الصفوف = ترتيب السور: كل صف بعده بثانية */
                    $date = date('Y-m-d H:i:s', $base - ($n - $i));
                    $pid  = wp_insert_post([
                        'post_type'     => 'mushaf_track',
                        'post_status'   => $status,
                        'post_title'    => $title,
                        'post_author'   => get_current_user_id(),
                        'post_date'     => $date,
                        'post_date_gmt' => get_gmt_from_date($date),
                    ]);
                    if (is_wp_error($pid) || !$pid) continue;
                    update_post_meta($pid, '_sada_audio', $url);
                    if ($fid) update_post_meta($pid, '_sada_drive_id', $fid);
                    if ($mt !== '') update_post_meta($pid, '_sada_mushaf_type', $mt);
                    wp_set_object_terms($pid, [$rec], 'mushaf_reciter');
                    $created++;
                }
            }
            $done = [$created, $skipped];
        }
    }
    ?>
    <div class="wrap" dir="rtl">
      <h1>استيراد مصحف من مجلد درايف</h1>

      <?php if ($error) : ?>
        <div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div>
      <?php endif; ?>

      <?php if ($done) : ?>
        <div class="notice notice-success"><p>
          تم إنشاء <strong><?php echo (int) $done[0]; ?></strong> سورة<?php if ($done[1]) : ?>، وتخطي <strong><?php echo (int) $done[1]; ?></strong> لأنها مستوردة سابقًا<?php endif; ?>.
          <a href="<?php echo esc_url(admin_url(SADA_MUSHAF_MENU)); ?>">عرض السور</a>
        </p></div>
      <?php endif; ?>

      <?php if ($files === null) : ?>
        <p>اختر القارئ ونوع المصحف، والصق رابط مجلد سوره في درايف (مشاركته: <strong>أي شخص لديه الرابط ← مشاهد</strong>). تُرتَّب السور بأسماء الملفات، وإن كانت أرقامًا (001 إلى 114) تتحوّل تلقائيًا إلى أسماء السور بترتيب المصحف.</p>
        <form method="post">
          <?php wp_nonce_field('sada_mushaf_import'); ?>
          <input type="hidden" name="sada_action" value="fetch">
          <table class="form-table" role="presentation">
            <tr>
              <th><label for="sada-reciter">القارئ</label></th>
              <td>
                <?php sada_reciter_dropdown($rec); ?>
                <p class="description"><a href="<?php echo esc_url(sada_reciters_link()); ?>">إدارة القرّاء</a></p>
              </td>
            </tr>
            <tr>
              <th><label for="sada-mtype">نوع المصحف</label></th>
              <td><?php echo sada_mushaf_type_select('mushaf_type', $mt, 'sada-mtype'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                <p class="description">ينطبق على كل سور هذا المجلد. لقارئ له أكثر من نوع: استورد مجلد كل نوع على حدة.</p></td>
            </tr>
            <tr>
              <th><label for="folder">رابط المجلد</label></th>
              <td><input type="text" id="folder" name="folder" class="large-text" style="direction:ltr" placeholder="https://drive.google.com/drive/folders/..." value="<?php echo esc_attr($folder); ?>" required></td>
            </tr>
          </table>
          <?php submit_button('جلب الملفات', 'primary', 'submit', false); ?>
        </form>

      <?php else :
          $rt = get_term($rec, 'mushaf_reciter'); ?>
        <p>وجدت <strong><?php echo count($files); ?></strong> ملفًا صوتيًا للقارئ <strong><?php echo esc_html($rt && !is_wp_error($rt) ? $rt->name : ''); ?></strong><?php if ($mt !== '') : ?> (مصحف <strong><?php echo esc_html(sada_mushaf_types()[$mt]); ?></strong>)<?php endif; ?>. عدّل العناوين كما تشاء، وألغِ تحديد ما لا تريده.</p>
        <form method="post" id="sada-import-form">
          <?php wp_nonce_field('sada_mushaf_import'); ?>
          <input type="hidden" name="sada_action" value="import">
          <input type="hidden" name="reciter" value="<?php echo (int) $rec; ?>">
          <input type="hidden" name="mushaf_type" value="<?php echo esc_attr($mt); ?>">
          <input type="hidden" name="payload" id="sada-payload">

          <table class="widefat striped" style="max-width:1000px">
            <thead>
              <tr>
                <th style="width:30px"><input type="checkbox" id="sada-check-all" checked></th>
                <th style="width:36px">#</th>
                <th>العنوان</th>
                <th>رابط الصوت</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($files as $i => $f) :
                  $title = sada_surah_title(preg_replace('/\.[^.]+$/', '', $f['name'])); ?>
                <tr data-id="<?php echo esc_attr($f['id']); ?>">
                  <td><input type="checkbox" class="on" checked></td>
                  <td><?php echo (int) ($i + 1); ?></td>
                  <td><input type="text" class="title large-text" value="<?php echo esc_attr($title); ?>"></td>
                  <td><input type="text" class="url large-text" style="direction:ltr" value="<?php echo esc_attr(sada_drive_audio_url($f['id'])); ?>"></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <p style="margin-top:16px">
            <label>حالة السور:
              <select name="status">
                <option value="publish">نشر مباشرة</option>
                <option value="draft">مسودة (أراجعها أولًا)</option>
              </select>
            </label>
            <?php submit_button('استيراد المحدد', 'primary', 'submit', false); ?>
            <a href="<?php echo esc_url(sada_add_url('surah', ['rec' => (int) $rec])); ?>" class="button">رجوع</a>
          </p>
        </form>

        <script>
        (function () {
          var form = document.getElementById('sada-import-form');
          var all  = document.getElementById('sada-check-all');
          all.addEventListener('change', function () {
            form.querySelectorAll('tbody .on').forEach(function (c) { c.checked = all.checked; });
          });
          form.addEventListener('submit', function () {
            var rows = [];
            form.querySelectorAll('tbody tr').forEach(function (tr) {
              if (!tr.querySelector('.on').checked) return;
              rows.push({
                id: tr.dataset.id,
                title: tr.querySelector('.title').value,
                url: tr.querySelector('.url').value
              });
            });
            document.getElementById('sada-payload').value = JSON.stringify(rows);
          });
        })();
        </script>
      <?php endif; ?>
    </div>
    <?php
}

/* ---------- ترتيب القرّاء: سحب وإفلات أو أسهم ---------- */
add_action('admin_post_sada_save_reciter_order', function () {
    if (!current_user_can('manage_categories')) wp_die('غير مصرّح');
    check_admin_referer('sada_reciter_order');
    $ids = array_map('absint', (array) ($_POST['order'] ?? []));
    $i = 1;
    foreach ($ids as $id) {
        if ($id && term_exists($id, 'mushaf_reciter')) update_term_meta($id, 'sada_order', $i++);
    }
    wp_safe_redirect(add_query_arg('saved', '1', admin_url('admin.php?page=sada-order&tab=reciters')));
    exit;
});

function sada_reciter_order_page() {
    if (!current_user_can('manage_categories')) return;
    $terms = get_terms(['taxonomy' => 'mushaf_reciter', 'hide_empty' => false]);
    $terms = is_wp_error($terms) ? [] : sada_sort_reciters($terms);
    if (isset($_GET['saved'])) echo '<div class="notice notice-success is-dismissible"><p>تم حفظ الترتيب.</p></div>';
    ?>
    <div>
      <h2>ترتيب القرّاء</h2>
      <p>اسحب القارئ لتغيير موضعه، أو استعمل الأسهم. هذا هو ترتيب بطاقات القرّاء في صفحة المصاحف.</p>
      <?php if (!$terms) : ?>
        <p>لا يوجد قرّاء بعد. <a href="<?php echo esc_url(sada_reciters_link()); ?>">أضف قارئًا</a>.</p>
      <?php else : ?>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="sada_save_reciter_order">
        <?php wp_nonce_field('sada_reciter_order'); ?>
        <ul id="sada-reciter-sort" style="max-width:420px;margin:12px 0">
          <?php foreach ($terms as $t) : ?>
            <li style="display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:8px 10px;margin:0 0 6px;cursor:move">
              <span class="dashicons dashicons-menu" aria-hidden="true" style="color:#787c82"></span>
              <input type="hidden" name="order[]" value="<?php echo (int) $t->term_id; ?>">
              <strong style="flex:1"><?php echo esc_html($t->name); ?></strong>
              <span style="color:#787c82"><?php echo (int) $t->count; ?> سورة</span>
              <button type="button" class="button button-small sada-up" aria-label="أعلى">▲</button>
              <button type="button" class="button button-small sada-down" aria-label="أسفل">▼</button>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php submit_button('حفظ الترتيب', 'primary', 'submit', false); ?>
      </form>
      <script>
      jQuery(function ($) {
        var list = $('#sada-reciter-sort');
        list.sortable({ axis: 'y', cancel: 'button' });
        list.on('click', '.sada-up', function () { var li = $(this).closest('li'); li.prev().before(li); });
        list.on('click', '.sada-down', function () { var li = $(this).closest('li'); li.next().after(li); });
      });
      </script>
      <?php endif; ?>
    </div>
    <?php
}

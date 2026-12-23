<?php
if (!defined('ABSPATH')) exit;

/* ───────── بطاقة المجموعة على طراز قائمة التشغيل في يوتيوب (من app/subscriptions/SeriesList.tsx) ───────── */

/** عدد الحلقات الظاهرة ومجموع مددها لكل مجموعة، باستعلام واحد. */
function wk_series_stats(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $t = get_transient('wk_series_stats');
    if (is_array($t)) return $cache = $t;
    global $wpdb;
    $rows = $wpdb->get_results(
        "SELECT tt.term_id AS tid, COUNT(DISTINCT p.ID) AS n, SUM(COALESCE(pm.meta_value, 0) + 0) AS total, MAX(p.post_date_gmt) AS last
         FROM {$wpdb->term_taxonomy} tt
         JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
         JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_status = 'publish' AND p.post_type = 'wk_video'
         LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'wk_duration'
         WHERE tt.taxonomy = 'wk_series'
         GROUP BY tt.term_id"
    );
    $cache = [];
    foreach ((array) $rows as $r) $cache[(int) $r->tid] = ['count' => (int) $r->n, 'total' => (int) $r->total, 'last' => (int) strtotime((string) $r->last)];
    set_transient('wk_series_stats', $cache, 10 * MINUTE_IN_SECONDS);
    return $cache;
}

/** «30 حلقة» بصيغة العدد الصحيحة. */
function wk_eps_label(int $n): string {
    if ($n === 1) return 'حلقة واحدة';
    if ($n === 2) return 'حلقتان';
    $r = $n % 100;
    return wk_ar($n) . ($r >= 3 && $r <= 10 ? ' حلقات' : ' حلقة');
}
/** لونا المجموعة (تدرّج ناعم) حسب ترتيبها في «مجموعاتي»، فيبقى لونها نفسه في القائمة وداخلها ولا يتكرر عند جارتها. */
function wk_deck_tone(int $id): string {
    static $rank = null;
    if ($rank === null) {
        $last = array_map(fn($s) => (int) ($s['last'] ?? 0), wk_series_stats());
        arsort($last);
        $rank = array_flip(array_keys($last));
    }
    $tones = [['#ff9a86', '#ffcf94'], ['#6cbcf2', '#a6e4ee'], ['#ffc65c', '#ffe69a'], ['#a99af0', '#e0b6f0'], ['#6fd0a0', '#c0e9a4'], ['#f59ac0', '#ffc9b8'], ['#8aa8f5', '#c3cbff'], ['#5cc9c4', '#b0ead0']];
    [$a, $b] = $tones[($rank[$id] ?? $id) % count($tones)];
    return "--c:$a;--c2:$b";
}

/** غلاف المجموعة فوق رزمة أوراق ملوّنة: عليه عدد الحلقات يمينًا والمدة يسارًا (الشكل المرح). */
function wk_deck_cover(WP_Term $t, int $i, int $count, int $total): string {
    $time = wk_setting('display', 'seriesShowDuration', true) ? wk_clock($total) : '';
    $img = wk_term_cover($t);
    return '<span class="deck__cover"><i aria-hidden="true"></i><i aria-hidden="true"></i><span class="thumb" style="--h:' . ($i * 47) % 360 . '">'
        . ($img ? '<img src="' . esc_url($img) . '" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display=\'none\'">' : '<span class="series-letter" aria-hidden="true">' . esc_html(mb_substr($t->name, 0, 1)) . '</span>')
        . '<span class="deck__n">' . esc_html(wk_eps_label($count)) . '</span>' . ($time !== '' ? '<span class="deck__n deck__t">' . esc_html($time) . '</span>' : '')
        . '</span></span>';
}
/** صنف شبكة المجموعات: رزم في الشكل المرح، والشبكة المعتادة في الشكل السابق. */
function wk_series_grid(): string { return wk_look() === 'play' ? 'decks' : 'grid'; }

function wk_series_card(WP_Term $t, int $i = 0): void {
    $st = wk_series_stats()[$t->term_id] ?? ['count' => $t->count, 'total' => 0];
    if (wk_look() === 'play') {
        echo '<li><a href="' . esc_url(get_term_link($t)) . '" class="deck" style="' . wk_deck_tone($t->term_id) . '">' . wk_deck_cover($t, $i, (int) $st['count'], (int) $st['total']) . '<h3>' . esc_html($t->name) . '</h3></a></li>';
        return;
    }
    $img = wk_term_cover($t);
    $meta = sprintf('مجموعة • %s حلقة', wk_ar($st['count']));
    if (wk_setting('display', 'seriesShowDuration', true) && $st['total'] > 0) $meta .= ' • ' . wk_clock($st['total']);
    ?>
    <li><a href="<?php echo esc_url(get_term_link($t)); ?>" class="card card--pl">
        <div class="pl"><div class="thumb" style="--h:<?php echo ($i * 47) % 360; ?>">
            <?php if ($img) : ?><img src="<?php echo esc_url($img); ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php else : ?><span class="series-letter" aria-hidden="true"><?php echo esc_html(mb_substr($t->name, 0, 1)); ?></span><?php endif; ?>
            <span class="pl-count" aria-hidden="true"><strong><?php echo esc_html(wk_ar($st['count'])); ?></strong><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11M3 11h11M3 16h6"/><path d="M16 13v7l6-3.5z" fill="currentColor"/></svg></span>
            <span class="pl-hover" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg> عرض المجموعة</span>
        </div></div>
        <h3><?php echo esc_html($t->name); ?></h3>
        <p><?php echo esc_html($meta); ?></p>
        <p class="pl-link">عرض المجموعة كاملة</p>
    </a></li>
    <?php
}

/* ───────── ترتيب الرئيسية (من components/HomeFeed.tsx: layoutHome و buildSegments) ───────── */

/**
 * فيديوهات عادية منشورة (بلا شورتس) من الأحدث مع المشاهدات: استعلام واحد يقرأ عمودين فقط،
 * ومخزّن 5 دقائق (يُمسح عند إضافة فيديو أو تعديله أو حذفه)، بدل تحميل كل الفيديوهات وكل بياناتها مع كل زيارة.
 */
function wk_home_pool(): array {
    $cached = get_transient('wk_home_pool');
    if (is_array($cached)) return $cached;
    global $wpdb;
    $rows = $wpdb->get_results(
        "SELECT p.ID AS id, COALESCE(v.meta_value, 0) + 0 AS views
         FROM {$wpdb->posts} p
         LEFT JOIN {$wpdb->postmeta} v ON v.post_id = p.ID AND v.meta_key = 'wk_views'
         LEFT JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = 'wk_is_short' AND s.meta_value = '1'
         WHERE p.post_type = 'wk_video' AND p.post_status = 'publish' AND s.meta_id IS NULL
         ORDER BY p.post_date DESC, p.ID DESC", ARRAY_A);
    $pool = array_map(fn($r) => ['id' => (int) $r['id'], 'views' => (int) $r['views']], (array) $rows);
    set_transient('wk_home_pool', $pool, 5 * MINUTE_IN_SECONDS);
    return $pool;
}
function wk_home_pool_flush(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    foreach (['wk_home_pool', 'wk_latest', 'wk_short_ids', 'wk_series_stats', 'wk_term_first'] as $k) delete_transient($k);
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_wk\_cat\_%' OR option_name LIKE '\_transient\_timeout\_wk\_cat\_%'"
        . " OR option_name LIKE '\_transient\_wk\_home\_tabs\_%' OR option_name LIKE '\_transient\_timeout\_wk\_home\_tabs\_%'");
    // مع تخزين كائنات دائم (Redis وغيره) لا تكون الـtransients في جدول الخيارات: نعتمد على مدة صلاحيتها (ساعة) هناك.
}
// تسمية تصنيف أو إضافته أو حذفه تغيّر التبويبات.
foreach (['created_wk_category', 'edited_wk_category', 'delete_wk_category'] as $h) add_action($h, 'wk_home_pool_flush');
add_action('save_post_wk_video', 'wk_home_pool_flush');
add_action('deleted_post', 'wk_home_pool_flush');
add_action('trashed_post', 'wk_home_pool_flush');
add_action('updated_post_meta', function ($mid, $pid, $key) { if ($key === 'wk_is_short' || $key === 'wk_duration') wk_home_pool_flush(); }, 10, 3);
add_action('set_object_terms', function ($id) { if (get_post_type($id) === 'wk_video') wk_home_pool_flush(); });

function wk_row_size(array $d, int $i): int {
    return $d['homeRowsCustom'] ? (int) ($d['homeRowSizes'][$i] ?? 3) : 4;
}

/**
 * المجموعة الأولى: الجديد + الأكثر مشاهدة، وتُكمَل خانات آخر صف فيها. ثم البقية.
 * عشوائي: اختيار وعرض بخلط جديد في كل زيارة. ترتيب: الجديد ثم الأكثر مشاهدة ثم البقية من الأحدث.
 */
function wk_home_layout(array $pool, array $d): array {
    $ordered = $d['homeOrder'] === 'ordered';
    $want = $d['newCount'] + $d['popularCount'];
    $size = 0;
    for ($i = 0; $size < $want; $i++) $size += wk_row_size($d, $i);
    $used = [];
    $take = function (array $list, int $n) use (&$used, $ordered) {
        if (!$ordered) shuffle($list);
        $out = [];
        foreach ($list as $v) {
            if (count($out) >= $n) break;
            if (!isset($used[$v['id']])) { $used[$v['id']] = 1; $out[] = $v['id']; }
        }
        return $out;
    };
    $newest = array_slice($pool, 0, max(16, $d['newCount'] * 2));
    $popular = $pool;
    usort($popular, fn($a, $b) => $b['views'] <=> $a['views']);
    $popular = array_slice($popular, 0, max(16, $d['popularCount'] * 2));
    $top = array_merge($take($newest, $d['newCount']), $take($popular, $d['popularCount']));
    $top = array_merge($top, $take($pool, max(0, $size - count($top))));
    if (!$ordered) shuffle($top);
    $rest = array_values(array_map(fn($v) => $v['id'], array_filter($pool, fn($v) => !isset($used[$v['id']]))));
    if (!$ordered) shuffle($rest);
    return ['top' => $top, 'rest' => $rest];
}

/**
 * تبويبات أعلى الرئيسية (كما في HomeFeed القديم): [المعرّف، النص]. المعرّف all أو new أو cat:<رقم التصنيف>.
 * تلقائيًا: الكل ثم الجديد ثم التصنيفات من الأكثر فيديوهات. مخصّصة: حسب «إعدادات العرض».
 */
function wk_home_tabs(array $d): array {
    // محفوظة مؤقتًا (كانت تكلّف استعلامًا لكل تصنيف في كل زيارة). المفتاح يتغير مع إعدادات التبويبات،
    // وتُمسح عند تغيّر الفيديوهات أو التصنيفات (wk_home_pool_flush).
    $key = 'wk_home_tabs_' . md5(wp_json_encode([$d['homeTabsCustom'], $d['homeTabs']]));
    $cached = get_transient($key);
    if (is_array($cached)) return $cached;
    $tabs = wk_home_tabs_build($d);
    set_transient($key, $tabs, HOUR_IN_SECONDS);
    return $tabs;
}

function wk_home_tabs_build(array $d): array {
    $find = function (string $legacy) {
        $t = get_terms(['taxonomy' => 'wk_category', 'hide_empty' => false, 'number' => 1, 'meta_key' => 'wk_legacy_id', 'meta_value' => $legacy]);
        if (!$t || is_wp_error($t)) $t = get_terms(['taxonomy' => 'wk_category', 'hide_empty' => false, 'number' => 1, 'slug' => strtolower($legacy)]);
        return ($t && !is_wp_error($t)) ? $t[0] : null;
    };
    $tabs = [];
    if ($d['homeTabsCustom'] && $d['homeTabs']) {
        foreach ($d['homeTabs'] as $tab) {
            if ($tab['id'] === 'all') $tabs[] = ['all', $tab['label'] ?: 'الكل'];
            elseif ($tab['id'] === 'new') $tabs[] = ['new', $tab['label'] ?: 'الجديد'];
            elseif (($t = $find(substr($tab['id'], 4)))) $tabs[] = ['cat:' . $t->term_id, $tab['label'] ?: $t->name];
        }
        return $tabs;
    }
    $tabs[] = ['all', 'الكل'];
    $tabs[] = ['new', 'الجديد'];
    // كما في الموقع القديم: التصنيفات حسب عدد فيديوهاتها العادية (بلا المقاطع القصيرة) ثم أبجديًا.
    $pool = array_flip(array_column(wk_home_pool(), 'id'));
    $cats = [];
    foreach (get_terms(['taxonomy' => 'wk_category', 'hide_empty' => true]) ?: [] as $t) {
        $n = count(array_filter(get_objects_in_term($t->term_id, 'wk_category'), fn($id) => isset($pool[(int) $id])));
        if ($n) $cats[] = [$t, $n];
    }
    $coll = class_exists('Collator') ? new Collator('ar') : null;
    usort($cats, fn($a, $b) => $b[1] <=> $a[1] ?: ($coll ? $coll->compare($a[0]->name, $b[0]->name) : strcmp($a[0]->name, $b[0]->name)));
    foreach ($cats as [$t]) $tabs[] = ['cat:' . $t->term_id, $t->name];
    return $tabs;
}

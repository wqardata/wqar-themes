<?php
/** الرئيسية بنفس عناصر HomeFeed في الموقع القديم وحسب «إعدادات العرض». */
if (!defined('ABSPATH')) exit;
get_header();
$d = wk_settings()['display'];
$home = wk_home_layout(wk_home_pool(), $d);
$customTotal = $d['homeRowsCustom'] ? array_sum($d['homeRowSizes']) : 0;
$limit = $d['homeRowsCustom'] ? ($d['homeRowsMore'] ? 0 : $customTotal) : ($d['homeRows'] > 0 ? $d['homeRows'] * 4 : 0);
$list = array_merge($home['top'], $home['rest']);
if ($limit) $list = array_slice($list, 0, $limit);
$topN = min(count($home['top']), count($list));
$render = $limit ? count($list) : min(count($list), ($d['homeRowsCustom'] ? $customTotal : 0) + 12);
$wk_queue = array_slice($list, $render);
// البطاقات المعروضة: بياناتها ومجموعاتها في استعلامين بدل عدة استعلامات لكل بطاقة.
_prime_post_caches(array_slice($list, 0, $render), true, true);
$shortIds = $d['shortsShow'] ? get_transient('wk_short_ids') : [];
if ($d['shortsShow'] && !is_array($shortIds)) { $shortIds = wk_query(['posts_per_page' => 200, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC'], true)->posts; set_transient('wk_short_ids', $shortIds, 10 * MINUTE_IN_SECONDS); }
if ($shortIds) shuffle($shortIds);
$shorts = $shortIds ? new WP_Query(['post_type' => 'wk_video', 'post__in' => array_slice($shortIds, 0, 12), 'orderby' => 'post__in', 'posts_per_page' => 12, 'no_found_rows' => true]) : null;
$hasShorts = $shorts && $shorts->have_posts();
$shortsAt = -1;
if ($hasShorts) {
    if ($d['shortsPos'] >= 99) $shortsAt = PHP_INT_MAX;
    else { $shortsAt = 0; for ($i = 0; $i < $d['shortsPos']; $i++) $shortsAt += wk_row_size($d, $i); $shortsAt = min($shortsAt, $render); }
}
$rowTitle = function (string $text) { if ($text !== '') echo '<div class="row-head"><h2 class="row-title"><span>' . esc_html($text) . '</span></h2></div>'; };
$shortsRow = function () use ($shorts, $d) {
    ?>
    <section class="home-shorts" aria-label="<?php echo esc_attr($d['shortsTitle'] ?: 'مقاطع قصيرة'); ?>">
        <div class="home-shorts-head"><?php echo $d['shortsTitle'] !== '' ? '<h2 class="row-title"><span>' . esc_html($d['shortsTitle']) . '</span></h2>' : '<span></span>'; ?><a href="<?php echo esc_url(wk_page_url('shorts')); ?>">عرض المزيد</a></div>
        <ul class="home-shorts-row">
        <?php $i = 0; while ($shorts->have_posts()) : $shorts->the_post(); $v = wk_video(); ?>
            <li><a href="<?php echo esc_url(add_query_arg('v', $v['id'], wk_page_url('shorts'))); ?>" class="card"><div class="thumb" style="--h:<?php echo (mb_strlen($v['title']) * 47) % 360; ?>"><?php if ($v['thumb']) : ?><img src="<?php echo esc_url($v['thumb']); ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php endif; ?></div>
            <div class="card-row"><?php echo wk_s_avatar($v['series'], 28); ?><div class="card-text"><h3><?php echo esc_html($v['title']); ?></h3><p class="card-sub"><?php if ($v['series']) echo '<span class="card-series">' . esc_html($v['series']->name) . '</span>'; ?><?php echo wk_stats((int) $v['views'], (int) $v['time']); ?></p></div></div></a></li>
        <?php $i++; endwhile; wp_reset_postdata(); ?>
        </ul>
    </section>
    <?php
};
$tabs = wk_home_tabs($d);
$first = $tabs[0][0] ?? 'all';
$play = wk_look() === 'play';
?>
<h1 class="screen-reader-text"><?php echo esc_html(get_bloginfo('name')); ?></h1>
<section aria-label="الفيديوهات">
    <?php if (count($tabs) > 1) : ?>
    <div class="chips" role="tablist" aria-label="التصنيفات" data-wk-tabs>
        <?php foreach ($tabs as [$tid, $label]) printf('<button type="button" role="tab" data-tab="%s" aria-selected="%s" class="%s">%s</button>', esc_attr($tid), $tid === $first ? 'true' : 'false', $tid === $first ? 'chip on' : 'chip', ($play ? '<i aria-hidden="true">' . wk_tab_icon($tid, $label) . '</i>' : '') . esc_html($label)); ?>
    </div>
    <?php endif; ?>

    <div data-panel="new"<?php echo $first === 'new' ? '' : ' hidden'; ?> data-lazy-new>
        <ul class="grid grid--home grid--cols" style="--cols:3" data-new-grid></ul><?php /* 3.8.2: ثلاث بطاقات في الصف مثل «الكل» والتصنيفات */ ?>
        <section aria-labelledby="new-shorts" data-new-shorts hidden><h2 id="new-shorts" class="page-title">مقاطع قصيرة جديدة</h2><ul class="grid grid--shorts" data-new-shorts-grid></ul></section>
    </div>
    <div data-panel="cat" hidden><ul class="grid grid--home grid--cols" style="--cols:3" data-cat-grid></ul><p class="empty-note" data-cat-empty hidden>لا توجد فيديوهات في هذا التصنيف حاليًا.</p></div>

    <div data-panel="all"<?php echo $first === 'all' || str_starts_with($first, 'cat:') ? '' : ' hidden'; ?>>
    <?php if ($play && !empty(wk_settings()['site']['friends'])) wk_friends_row(); ?>
    <?php if (!$list) : ?>
        <div class="empty"><h2>لا توجد فيديوهات بعد</h2><?php if (current_user_can('edit_posts')) : ?><a class="btn" href="<?php echo esc_url(wk_lwha_url('studio') . '#new'); ?>">أضف أول فيديو</a><?php endif; ?></div>
    <?php else : ?>
    <div class="home-blocks"<?php echo $d['homeOrder'] === 'random' ? ' data-wk-shuffle' : ''; ?>>
        <?php if ($d['continueShow']) : ?>
        <section class="home-continue" data-wk-continue data-count="<?php echo esc_attr($d['continueCount']); ?>" hidden>
            <?php $rowTitle($d['continueTitle']); ?>
            <ul class="cont-row" data-wk-continue-list></ul>
        </section>
        <?php endif; ?>
        <?php
        $idx = 0; $row = 0;
        while ($idx < $render) {
            if ($idx === $shortsAt) $shortsRow();
            $title = $topN > 0 && $idx === 0 ? $d['titleTop'] : ($idx === $topN ? $d['titleRest'] : '');
            $n = wk_row_size($d, $row);
            foreach ([$topN, $shortsAt] as $cut) if ($cut > $idx && $cut < $idx + $n) $n = $cut - $idx;
            $items = array_slice($list, $idx, $n);
            echo '<div>';
            $rowTitle($title);
            // المجموعة (الأولى «الجديد والأكثر مشاهدة» أو البقية) ليخلطها المتصفح كلٌّ فيما بينها.
            echo '<ul class="grid grid--home grid--cols" data-group="' . ($idx < $topN ? 'top' : 'rest') . '" style="--cols:' . (int) wk_row_size($d, $row) . '">';
            foreach ($items as $k => $id) wk_card(wk_video($id), '', $idx + $k);
            echo '</ul></div>';
            $idx += count($items); $row++;
        }
        if ($shortsAt === $render && $shortsAt !== PHP_INT_MAX) $shortsRow();
        ?>
        <?php if ($wk_queue) : ?>
            <div><ul class="grid grid--home grid--cols" style="--cols:3" data-wk-more="<?php echo esc_attr(wp_json_encode($wk_queue)); ?>"></ul><div class="grid-end" data-wk-more-sentinel aria-hidden="true"></div></div>
        <?php endif; ?>
        <?php if ($shortsAt === PHP_INT_MAX) $shortsRow(); ?>
    </div>
    <?php endif; ?>
    </div>
</section>
<?php get_footer();

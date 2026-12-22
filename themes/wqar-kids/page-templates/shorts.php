<?php
/* Template Name: المقاطع القصيرة */
if (!defined('ABSPATH')) exit;
get_header();
/*
 * كما في ShortsFeed.tsx القديم: أحدث 200 مقطع قصير بترتيب عشوائي يختاره المتصفح في كل زيارة، والتقليب بالسحب
 * العمودي بلا نهاية (عند الاقتراب من الآخر تُضاف دفعة مخلوطة جديدة). المقطع المختار (?v= من الرئيسية) أولًا.
 */
$pool = get_transient('wk_short_ids');
if (!is_array($pool)) {
    $pool = wk_query(['posts_per_page' => WK_SHORTS_POOL, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC'], true)->posts;
    set_transient('wk_short_ids', $pool, 10 * MINUTE_IN_SECONDS);
}
$pool = array_map('intval', $pool);
$start = isset($_GET['v']) ? absint($_GET['v']) : 0;
if ($start && (get_post_type($start) !== 'wk_video' || get_post_status($start) !== 'publish')) $start = 0;
?>
<h1 class="screen-reader-text">مقاطع قصيرة</h1>
<?php if (!$pool && !$start) : ?>
    <?php if (wk_look() === 'play') : ?>
    <div class="empty-note shorts-empty shorts-none"><b aria-hidden="true"><?php echo wk_icon('bolt', 64); ?></b><p>لا توجد مقاطع قصيرة بعد.</p><a class="btn" href="<?php echo esc_url(home_url('/')); ?>">إلى الرئيسية</a></div>
    <?php else : ?><p class="empty-note shorts-empty">لا توجد مقاطع قصيرة بعد.</p><?php endif; ?>
<?php else : ?>
<div class="shorts-wrap" data-wk-shorts-feed data-pool="<?php echo esc_attr(wp_json_encode($pool)); ?>" data-start="<?php echo (int) $start; ?>">
    <div class="shorts-feed" tabindex="0" aria-label="المقاطع القصيرة، مرّر لأعلى أو لأسفل للتنقل بين المقاطع"><p class="shorts-empty" role="status">جارٍ التحميل…</p></div>
    <div class="short-nav">
        <button type="button" data-nav="-1" aria-label="المقطع السابق" title="السابق" disabled><?php echo wk_icon('up', 22); ?></button>
        <button type="button" data-nav="1" aria-label="المقطع التالي" title="التالي"><?php echo wk_icon('chevdown', 22); ?></button>
    </div>
    <noscript><ul class="grid"><?php
        $ids = array_slice($start ? array_merge([$start], $pool) : $pool, 0, 30);
        _prime_post_caches($ids, true, true);
        foreach ($ids as $k => $id) wk_card(wk_video($id), 'short', $k);
    ?></ul></noscript>
</div>
<?php endif; ?>
<?php get_footer();

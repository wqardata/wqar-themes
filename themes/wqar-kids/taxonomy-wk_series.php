<?php
/** صفحة المجموعة كما في الموقع القديم: العنوان ثم شبكة الحلقات بترتيب «إعدادات العرض». */
if (!defined('ABSPATH')) exit;
get_header();
$term = get_queried_object();
$ids = get_posts(['post_type' => 'wk_video', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'wk_series', 'terms' => $term->term_id]]]);
// بيانات الحلقات كلها دفعة واحدة بدل عدة استعلامات لكل حلقة.
_prime_post_caches($ids, true, true);
$thumbs = array_filter(array_map(fn($id) => (int) get_post_meta($id, '_thumbnail_id', true), $ids));
if ($thumbs) _prime_post_caches(array_values(array_unique($thumbs)), false, true);
$order = wk_setting('display', 'groupOrder', 'random');
$eps = array_map('wk_video', $ids);
if ($order === 'random') shuffle($eps);
else usort($eps, fn($a, $b) => ($order === 'oldest' ? 1 : -1) * ($a['time'] <=> $b['time']));
$shuf = $order === 'random' ? ' data-wk-shuffle-list' : '';
// الشكل المرح: قائمة تشغيل، غلافها وزر البدء في جهة، والحلقات مرقّمة تحتها أو بجانبها.
if ($eps && wk_look() === 'play') :
    $total = array_sum(array_map(fn($e) => (int) $e['duration'], $eps));
    ?>
<div class="wk-page plist" style="<?php echo esc_attr(wk_deck_tone($term->term_id)); ?>">
    <header class="plist__head">
        <?php echo wk_deck_cover($term, 0, count($eps), $total); // phpcs:ignore ?>
        <div class="plist__info">
            <h1><?php echo esc_html($term->name); ?></h1>
            <a class="btn plist__go" data-wk-first href="<?php echo esc_url($eps[0]['url']); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" stroke="currentColor" stroke-width="3" stroke-linejoin="round" aria-hidden="true"><path d="M7 5l12 7-12 7z"/></svg>ابدأ المشاهدة</a>
        </div>
    </header>
    <ol class="eps"<?php echo $shuf; ?>><?php foreach ($eps as $k => $e) : ?>
        <li><a href="<?php echo esc_url($e['url']); ?>" class="ep"><span class="ep__n" aria-hidden="true"></span>
            <span class="thumb" style="--h:<?php echo ($k * 47) % 360; ?>"><?php if ($e['thumb']) : ?><img src="<?php echo esc_url($e['thumb']); ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php endif; ?><?php if ($e['duration']) : ?><span class="dur"><?php echo esc_html(wk_clock($e['duration'])); ?></span><?php endif; ?><?php echo wk_new_badge((int) $e['time']); // phpcs:ignore ?></span>
            <span class="ep__text"><strong><?php echo esc_html($e['title']); ?></strong><small class="card-sub"><?php echo wk_stats((int) $e['views'], (int) $e['time']); // phpcs:ignore ?></small></span></a></li>
    <?php endforeach; ?></ol>
</div>
<?php else : ?>
<div class="wk-page">
    <h1 class="page-title"><?php echo esc_html($term->name); ?></h1>
    <?php if ($eps) : ?><ul class="grid"<?php echo $shuf; ?>><?php foreach ($eps as $k => $e) wk_card($e, '', $k); ?></ul>
    <?php else : ?><p class="empty">لا توجد حلقات في هذه المجموعة بعد.</p><?php endif; ?>
</div>
<?php endif;
get_footer();

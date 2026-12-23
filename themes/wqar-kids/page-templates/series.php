<?php
/* Template Name: كل المجموعات */
if (!defined('ABSPATH')) exit;
get_header();
$series = get_terms(['taxonomy' => 'wk_series', 'hide_empty' => false]);
// كما في الموقع القديم: المجموعة التي أُضيف إليها فيديو أخيرًا أولًا، والفارغة في الآخر.
$wk_st = wk_series_stats();
if ($series && !is_wp_error($series)) usort($series, fn($a, $b) => ($wk_st[$b->term_id]['last'] ?? 0) <=> ($wk_st[$a->term_id]['last'] ?? 0));
?>
<h1 class="page-title">مجموعاتي</h1>
<section aria-label="المجموعات">
    <?php if (current_user_can('manage_categories')) : ?><div class="series-tools"><a href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=wk_series&post_type=wk_video')); ?>" class="btn btn--sm">تحرير المجموعات</a></div><?php endif; ?>
    <?php if ($series && !is_wp_error($series)) : ?><ul class="<?php echo wk_series_grid(); ?>"><?php foreach ($series as $k => $t) wk_series_card($t, $k); ?></ul>
    <?php else : ?><p class="empty-note">لا توجد مجموعات بعد.</p><?php endif; ?>
</section>
<?php get_footer();

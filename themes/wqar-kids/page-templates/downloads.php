<?php
/* Template Name: التنزيلات */
if (!defined('ABSPATH')) exit;
get_header();
$q = new WP_Query(['post_type' => 'wk_video', 'posts_per_page' => 60, 'paged' => max(1, get_query_var('paged')), 'meta_query' => [['key' => 'wk_drive_id', 'value' => '', 'compare' => '!=']]]);
?>
<div class="wk-page">
    <h1 class="page-title">التنزيلات</h1>
    <?php if (!wk_setting('site', 'downloads', true)) : ?>
        <p class="empty">التنزيل غير متاح حاليًا.</p>
    <?php elseif ($q->have_posts()) : ?>
        <p class="lead">تُنزَّل الملفات من درايف مباشرة.</p>
        <ul class="dl">
        <?php while ($q->have_posts()) : $q->the_post(); $v = wk_video(); ?>
            <li class="dl__item">
                <img src="<?php echo esc_url($v['thumb']); ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
                <a class="dl__title" href="<?php echo esc_url($v['url']); ?>"><?php echo esc_html($v['title']); ?></a>
                <a class="btn btn--sm" href="<?php echo esc_url('https://drive.usercontent.google.com/download?id=' . rawurlencode($v['driveId']) . '&export=download&confirm=t'); ?>" target="_blank" rel="noopener"><?php echo wk_icon('download'); ?> تنزيل</a>
            </li>
        <?php endwhile; wp_reset_postdata(); ?>
        </ul>
        <?php echo paginate_links(['total' => $q->max_num_pages, 'prev_text' => 'السابق', 'next_text' => 'التالي']); ?>
    <?php else : ?><p class="empty">لا توجد ملفات للتنزيل.</p><?php endif; ?>
</div>
<?php get_footer();

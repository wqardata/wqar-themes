<?php
if (!defined('ABSPATH')) exit;
get_header();
$term = get_queried_object();
$ids = get_posts(['post_type' => 'wk_video', 'numberposts' => 300, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'wk_category', 'terms' => $term->term_id]]]);
$series = $ids ? get_terms(['taxonomy' => 'wk_series', 'hide_empty' => true, 'object_ids' => $ids]) : [];
?>
<div class="wk-page">
    <h1 class="page-title"><?php echo esc_html($term->name); ?></h1>
    <?php if ($term->description) echo '<p class="lead">' . esc_html($term->description) . '</p>'; ?>
    <?php if ($series && !is_wp_error($series)) : ?>
        <section><h2 class="page-title">مجموعات في هذا التصنيف</h2><ul class="<?php echo wk_series_grid(); ?>"><?php foreach ($series as $k => $t) wk_series_card($t, $k); ?></ul></section>
    <?php endif; ?>
    <?php if (have_posts()) : ?>
        <ul class="grid"><?php $i = 0; while (have_posts()) { the_post(); wk_card(wk_video(), '', $i++); } ?></ul>
        <?php the_posts_pagination(['prev_text' => 'السابق', 'next_text' => 'التالي']); ?>
    <?php else : ?><p class="empty">لا توجد فيديوهات في هذا التصنيف بعد.</p><?php endif; ?>
</div>
<?php get_footer();

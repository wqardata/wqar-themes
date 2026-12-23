<?php
if (!defined('ABSPATH')) exit;
get_header();
$q = get_search_query(false);
$terms = $q !== '' ? get_terms(['taxonomy' => ['wk_series', 'wk_category'], 'hide_empty' => true, 'search' => $q, 'number' => 12]) : [];
$terms = ($terms && !is_wp_error($terms)) ? $terms : [];
$seriesHits = array_values(array_filter($terms, fn($t) => $t->taxonomy === 'wk_series'));
$catHits = array_values(array_filter($terms, fn($t) => $t->taxonomy === 'wk_category'));
?>
<div class="wk-page">
    <h1 class="page-title"><?php echo $q !== '' ? esc_html(sprintf('نتائج البحث عن «%s»', $q)) : 'بحث'; ?></h1>
    <?php if ($catHits) : ?>
        <nav class="search-cats" aria-label="تصنيفات مطابقة"><?php foreach ($catHits as $t) printf('<a class="chip" href="%s">%s</a>', esc_url(get_term_link($t)), esc_html($t->name)); ?></nav>
    <?php endif; ?>
    <?php if ($seriesHits) : ?>
        <ul class="<?php echo wk_series_grid(); ?>"><?php foreach ($seriesHits as $k => $t) wk_series_card($t, $k); ?></ul>
    <?php endif; ?>
    <?php if (have_posts()) : ?>
        <ul class="grid"><?php $i = 0; while (have_posts()) { the_post(); wk_card(wk_video(), '', $i++); } ?></ul>
        <?php the_posts_pagination(['prev_text' => 'السابق', 'next_text' => 'التالي']); ?>
    <?php elseif (!$terms) : ?>
        <p class="empty">لا نتائج. جرّب كلمة أقصر أو تهجئة أخرى.</p>
    <?php endif; ?>
</div>
<?php get_footer();

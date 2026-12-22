<?php get_header(); ?>
<section class="section section--archive section--search">
	<div class="wrap">
		<h1 class="section__title"><?php echo get_search_query() !== '' ? esc_html('نتائج البحث عن: ' . get_search_query()) : 'البحث المتقدم'; ?></h1>
		<?php echo wqar_search_form(); ?>
		<?php if (have_posts()) : ?>
			<p class="search-count">عدد النتائج: <?php echo (int) $wp_query->found_posts; ?></p>
			<div class="grid"><?php while (have_posts()) { the_post(); get_template_part('parts/release-card'); } ?></div>
			<?php if (wqar_arc_on('show_pagination')) the_posts_pagination(['mid_size' => 1, 'prev_text' => esc_html(wqar_arc_text('prev_text')), 'next_text' => esc_html(wqar_arc_text('next_text'))]); ?>
		<?php else : ?>
			<p><?php echo esc_html(wqar_arc_text('empty_text')); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php get_footer(); ?>

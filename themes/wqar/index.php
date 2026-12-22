<?php get_header(); ?>
<section class="section section--archive">
	<div class="wrap">
		<?php $wqar_hero = is_home() && wqar_rt_hero_ok(); $wqar_show = is_home() && wqar_rt_showcase_ok(); if ($wqar_hero) wqar_rt_showcase_hero(); ?>
		<?php if (wqar_arc_on('show_title') && !$wqar_hero) : ?>
			<h1 class="section__title"><?php echo is_archive() ? esc_html(is_post_type_archive() ? post_type_archive_title('', false) : wp_strip_all_tags(get_the_archive_title())) : esc_html(wqar_arc_text('title_text')); ?></h1>
		<?php endif; ?>
		<?php wqar_rt_tabs(); ?>
		<?php if ($wqar_show) : wqar_rt_showcase(); elseif (have_posts()) : ?>
			<?php if (is_home() && wqar_rtype() === 'article' && wqar_rt_on('article_list')) : ?>
			<div class="alist" style="--alist-img:<?php echo (int) wqar_rt_img_w(); ?>px"><?php while (have_posts()) { the_post(); get_template_part('parts/article-row'); } ?></div>
			<?php else : ?>
			<div class="grid<?php echo in_array(wqar_rtype(), ['visual', 'audio'], true) && is_home() ? ' grid--media' : ''; ?>"><?php while (have_posts()) { the_post(); get_template_part('parts/release-card'); } ?></div>
			<?php endif; ?>
			<?php if (wqar_arc_on('show_pagination')) the_posts_pagination(['mid_size' => 1, 'prev_text' => esc_html(wqar_arc_text('prev_text')), 'next_text' => esc_html(wqar_arc_text('next_text'))]); ?>
			<?php wqar_rt_media_rows(); ?>
		<?php else : ?>
			<p><?php echo esc_html(wqar_arc_text('empty_text')); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php get_footer(); ?>

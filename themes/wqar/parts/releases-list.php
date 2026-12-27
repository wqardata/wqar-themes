<?php
/* قائمة الإصدارات المشتركة: تستخدمها صفحة القالب «قائمة الإصدارات» وأي صفحة عادية فارغة المحتوى */
$wqar_paged = max(1, (int) (get_query_var('paged') ?: get_query_var('page')));
$wqar_rt  = wqar_rt_on('show_tabs') ? wqar_rtype() : 'all';
$wqar_ov  = wqar_rt_args($wqar_rt);
$wqar_sx  = wqar_hm_sx(); /* الشكل الحديث: صفحة قسم واحد */
$q = wqar_releases(array_merge(wqar_arc_query_args(), ['paged' => $wqar_paged], $wqar_ov, $wqar_sx !== '' ? wqar_hm_sx_args($wqar_sx, $wqar_paged) : []));
$wqar_page_id = get_queried_object_id(); ?>
<section class="section section--archive<?php echo $wqar_sx !== '' ? ' section--sx' : ''; ?>">
	<div class="wrap<?php echo $wqar_sx !== '' ? ' hm-s sx' : ''; ?>">
		<?php if ($wqar_sx !== '') : get_template_part('parts/hm-section', null, ['q' => $q, 't' => $wqar_sx, 'paged' => $wqar_paged]); else : ?>
		<?php $wqar_hero = wqar_rt_hero_ok(); $wqar_show = wqar_rt_showcase_ok(); if ($wqar_hero) wqar_rt_showcase_hero(); ?>
		<?php if (wqar_arc_on('show_title') && !$wqar_hero) : ?><h1 class="section__title"><?php echo esc_html(get_the_title($wqar_page_id)); ?></h1><?php endif; ?>
		<?php wqar_rt_tabs(); ?>
		<?php if ($wqar_show) : wqar_rt_showcase(); elseif ($q->have_posts()) : ?>
			<?php if ($wqar_rt === 'article' && wqar_rt_on('article_list')) : ?>
			<div class="alist" style="--alist-img:<?php echo (int) wqar_rt_img_w(); ?>px"><?php while ($q->have_posts()) { $q->the_post(); get_template_part('parts/article-row'); } wp_reset_postdata(); ?></div>
			<?php else : ?>
			<div class="grid<?php echo in_array($wqar_rt, ['visual', 'audio'], true) ? ' grid--media' : ''; ?>"><?php while ($q->have_posts()) { $q->the_post(); get_template_part('parts/release-card'); } wp_reset_postdata(); ?></div>
			<?php endif; ?>
			<?php if (wqar_arc_on('show_pagination')) echo wp_kses_post(paginate_links(['total' => $q->max_num_pages, 'current' => $wqar_paged, 'prev_text' => esc_html(wqar_arc_text('prev_text')), 'next_text' => esc_html(wqar_arc_text('next_text')), 'type' => 'list'])); ?>
			<?php wqar_rt_media_rows(); ?>
		<?php else : ?>
			<p><?php echo esc_html(wqar_arc_text('empty_text')); ?></p>
		<?php endif; endif; ?>
	</div>
</section>

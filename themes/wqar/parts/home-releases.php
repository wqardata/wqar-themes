<?php
$wqar_h     = isset($GLOBALS['wqar_home']) ? $GLOBALS['wqar_home'] : ['posts' => []];
$wqar_list  = $wqar_h['posts'];
$wqar_rt    = wqar_home_text('rel_title');
$wqar_allu  = wqar_home_text('rel_all_url');
$wqar_allu = $wqar_allu === '' ? wqar_rt_tab_url('print') : wqar_pretty_url($wqar_allu); ?>
<section id="releases" class="section section--home section--home-releases">
	<div class="wrap">
		<?php $wqar_rall = $wqar_list && wqar_home_on('rel_all_show');
		$wqar_rs = wqar_home_text('rel_sub_title');
		$wqar_rlink = $wqar_rall ? '<a class="section__all" href="' . esc_url($wqar_allu) . '">' . esc_html(wqar_home_text('rel_all_text') === 'كل الإصدارات' ? 'كل المطبوعات' : wqar_home_text('rel_all_text')) . wqar_hero_btn_icon('arrow') . '</a>' : '';
		/* مع وجود عنوان فرعي يُنقل رابط «كل الإصدارات» إليه؛ وبدونه يبقى بجانب العنوان الرئيسي */
		if ($wqar_rt !== '' || ($wqar_rs === '' && $wqar_rall)) : ?>
		<div class="section__head">
			<?php if ($wqar_rt !== '') : ?><h2 class="section__title"><?php echo esc_html($wqar_rt); ?></h2><?php endif; ?>
			<?php if ($wqar_rs === '') echo $wqar_rlink; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php endif; ?>
		<?php if ($wqar_rs !== '') : ?>
		<div class="section__sub">
			<h3 class="section__subtitle"><?php echo esc_html($wqar_rs); ?></h3>
			<?php echo $wqar_rlink; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php endif; ?>
		<?php if ($wqar_list) : ?>
			<div class="grid">
				<?php foreach ($wqar_list as $p) { $GLOBALS['post'] = $p; setup_postdata($p); get_template_part('parts/release-card'); }
				wp_reset_postdata(); ?>
			</div>
		<?php else : ?>
			<p><?php echo esc_html(wqar_home_text('rel_empty_text')); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
/* صف المرئيات بعد بطاقات الإصدارات */
if (wqar_home_on('vis_show')) :
	$wqar_vn = wqar_home_num('vis_count');
	$wqar_vq = new WP_Query([
		'post_type'           => 'wqar_visual',
		'post_status'         => 'publish',
		'posts_per_page'      => $wqar_vn > 0 ? $wqar_vn : wqar_home_cols(),
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	]);
	if ($wqar_vq->have_posts()) :
		$wqar_vt  = wqar_home_text('vis_title');
		$wqar_vau = wqar_rt_tab_url('visual'); ?>
<section id="visuals" class="section section--home section--home-releases section--home-visuals">
	<div class="wrap">
		<?php $wqar_vall = wqar_home_on('vis_all_show') && $wqar_vau;
		if ($wqar_vt !== '' || $wqar_vall) : ?>
		<div class="section__sub">
			<?php if ($wqar_vt !== '') : ?><h3 class="section__subtitle"><?php echo esc_html($wqar_vt); ?></h3><?php endif; ?>
			<?php if ($wqar_vall) : ?><a class="section__all" href="<?php echo esc_url($wqar_vau); ?>"><?php echo esc_html(wqar_home_text('vis_all_text')); echo wqar_hero_btn_icon('arrow'); ?></a><?php endif; ?>
		</div>
		<?php endif; ?>
		<div class="grid">
			<?php while ($wqar_vq->have_posts()) { $wqar_vq->the_post(); get_template_part('parts/release-card'); }
			wp_reset_postdata(); ?>
		</div>
	</div>
</section>
	<?php endif;
endif; ?>

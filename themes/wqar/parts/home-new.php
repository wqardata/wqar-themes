<?php
/* أقسام الرئيسية بالشكل الجديد: الكتب، المرئيات، التطبيقات، الألعاب */
$wqar_slots = wqar_home_slots();
echo '<div class="nh-main">';
if (in_array('releases', $wqar_slots, true)) :
	$wqar_list = isset($GLOBALS['wqar_home']) ? $GLOBALS['wqar_home']['posts'] : [];
	$wqar_url  = wqar_home_text('rel_all_url'); ?>
<section class="nh-sec" id="releases"><div class="wrap">
	<?php wqar_nh_head(wqar_nh('books_title'), wqar_home_on('rel_all_show') && $wqar_list ? ($wqar_url === '' ? wqar_rt_tab_url('print') : wqar_pretty_url($wqar_url)) : '', wqar_nh('books_all')); ?>
	<?php if ($wqar_list) : ?>
	<div class="nh-row nh-books">
		<?php foreach ($wqar_list as $p) { $GLOBALS['post'] = $p; setup_postdata($p); get_template_part('parts/release-card'); }
		wp_reset_postdata(); ?>
	</div>
	<?php else : ?><p><?php echo esc_html(wqar_home_text('rel_empty_text')); ?></p><?php endif; ?>
</div></section>
	<?php if (wqar_nh_has_visuals()) :
		$wqar_vn = wqar_home_num('vis_count');
		$wqar_vq = new WP_Query(['post_type' => 'wqar_visual', 'post_status' => 'publish', 'posts_per_page' => $wqar_vn > 0 ? $wqar_vn : 4, 'ignore_sticky_posts' => true, 'no_found_rows' => true]); ?>
<section class="nh-sec" id="visuals"><div class="wrap">
	<?php wqar_nh_head(wqar_nh('vis_title'), wqar_home_on('vis_all_show') ? wqar_rt_tab_url('visual') : '', wqar_nh('vis_all')); ?>
	<div class="nh-row nh-vis" style="--n:<?php echo (int) min(4, max(2, $wqar_vq->post_count)); ?>">
		<?php while ($wqar_vq->have_posts()) { $wqar_vq->the_post(); get_template_part('parts/video-card'); }
		wp_reset_postdata(); ?>
	</div>
</div></section>
	<?php endif;
endif;

$wqar_apps = wqar_launch_items('apps');
if ($wqar_apps) : ?>
<section class="nh-sec nh-band" id="apps"><div class="wrap">
	<?php wqar_nh_head(wqar_nh('apps_title'), wqar_launch_url('apps'), wqar_nh('apps_all')); ?>
	<div class="nh-row nh-apps">
		<?php foreach ($wqar_apps as $it) get_template_part('parts/launch-app', null, $it); ?>
	</div>
</div></section>
<?php endif;

$wqar_games = wqar_launch_items('games');
if ($wqar_games) :
	$wqar_ar = count($wqar_games) > 4 ? '<div class="nh-ar"><button type="button" aria-label="السابق" data-d="-1"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button><button type="button" aria-label="التالي" data-d="1"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button></div>' : ''; ?>
<section class="nh-sec" id="games"><div class="wrap">
	<?php wqar_nh_head(wqar_nh('games_title'), wqar_launch_url('games'), wqar_nh('games_all'), $wqar_ar); ?>
	<?php get_template_part('parts/launch-types', null, $wqar_games); ?>
	<div class="nh-row nh-games">
		<?php foreach ($wqar_games as $it) get_template_part('parts/launch-game', null, $it); ?>
	</div>
</div></section>
<?php endif;
echo '</div>';

foreach (array_diff($wqar_slots, ['releases', 'platforms']) as $wqar_sec) get_template_part('parts/home-' . $wqar_sec);

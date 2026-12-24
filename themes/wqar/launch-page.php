<?php
/* صفحة عرض الألعاب أو التطبيقات كاملة (inc/launch.php) */
get_header();
$wqar_kind = wqar_launch_view();
$wqar_all  = wqar_launch_items($wqar_kind); ?>
<main id="main" class="section nh-page"><div class="wrap">
	<h1 class="section__subtitle"><?php echo esc_html(wqar_nh($wqar_kind . '_title')); ?></h1>
	<?php if ($wqar_kind === 'games') get_template_part('parts/launch-types', null, $wqar_all); ?>
	<div class="nh-grid nh-<?php echo esc_attr($wqar_kind); ?>">
		<?php foreach ($wqar_all as $wqar_it) get_template_part('parts/launch-' . ($wqar_kind === 'games' ? 'game' : 'app'), null, $wqar_it); ?>
	</div>
	<?php if (!$wqar_all) : ?><p>لا شيء هنا بعد.</p><?php endif; ?>
</div></main>
<?php get_footer();

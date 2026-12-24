<?php
/* صفحة الألعاب أو التطبيقات، بأسلوب «مكتبة الإصدارات»: ترويسة فيها العنصر المختار، ثم التبويبات، ثم الكل (inc/launch.php) */
get_header();
$wqar_kind  = wqar_launch_view();
$wqar_games = $wqar_kind === 'games';
$wqar_all   = wqar_launch_list($wqar_kind);
$wqar_types = $wqar_games ? array_values(array_unique(array_filter(array_column(wqar_launch_items($wqar_kind), 'desc'), 'strlen'))) : [];
$wqar_top   = $wqar_all ? $wqar_all[0] : null; ?>
<main id="main">
<section class="section section--archive nh-page nh-page--<?php echo esc_attr($wqar_kind); ?>">
	<div class="wrap">
		<section class="rhero<?php echo $wqar_top ? '' : ' rhero--solo'; ?>">
			<div class="rhero__text">
				<h1 class="rhero__title"><?php echo esc_html(wqar_nh($wqar_kind . '_title')); ?></h1>
				<p class="rhero__sub"><?php echo esc_html(wqar_nh($wqar_kind . '_sub')); ?></p>
			</div>
			<?php if ($wqar_top) :
				$wqar_nm  = wqar_launch_name($wqar_top);
				$wqar_new = wqar_launch_new($wqar_kind, $wqar_top);
				$wqar_src = wqar_launch_src($wqar_games ? $wqar_top['img'] : $wqar_top['icon'], 'medium_large'); ?>
			<a class="rhero__latest" href="<?php echo esc_url($wqar_top['url']); ?>"<?php echo $wqar_games && !$wqar_top['ext'] ? ' data-game' : ''; ?> data-track="<?php echo $wqar_games ? 'game' : 'app'; ?>" data-item="<?php echo esc_attr($wqar_nm); ?>">
				<span class="rhero__cover"<?php echo $wqar_games ? '' : ' style="background:' . esc_attr($wqar_top['pf'] !== '' ? wqar_launch_color($wqar_top['color']) : '#fff') . '"'; ?>><?php if ($wqar_src !== '') : ?><img src="<?php echo esc_url($wqar_src); ?>" alt=""><?php endif; ?></span>
				<span class="rhero__info">
					<span class="nh-tags"><span class="rhero__badge"><?php echo esc_html(wqar_nh($wqar_kind . '_badge')); ?></span><?php echo $wqar_new; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<strong class="rhero__name"><?php echo esc_html($wqar_nm); ?></strong>
					<?php if ($wqar_top['desc'] !== '') : ?><span class="rhero__meta"><?php echo esc_html($wqar_top['desc']); ?></span><?php endif; ?>
					<span class="rhero__cta"><?php echo esc_html(wqar_nh($wqar_kind . '_btn')); ?></span>
				</span>
			</a>
			<?php endif; ?>
		</section>
		<?php if (count($wqar_types) > 1) : ?>
		<div class="rtabs nh-types" role="group" aria-label="نوع اللعبة" hidden>
			<button type="button" class="rtabs__tab is-on" aria-pressed="true" data-type=""><?php echo esc_html(wqar_nh('games_tab')); ?></button>
			<?php foreach ($wqar_types as $wqar_t) : ?><button type="button" class="rtabs__tab" aria-pressed="false" data-type="<?php echo esc_attr($wqar_t); ?>"><?php echo esc_html($wqar_t); ?></button><?php endforeach; ?>
		</div>
		<?php endif; ?>
		<div class="section__sub rsub"><h2 class="section__subtitle"><?php echo esc_html(wqar_nh($wqar_kind . '_head')); ?></h2></div>
		<div class="nh-grid nh-<?php echo esc_attr($wqar_kind); ?>">
			<?php foreach ($wqar_all as $wqar_it) get_template_part('parts/launch-' . ($wqar_games ? 'game' : 'app'), null, $wqar_it); ?>
		</div>
		<?php if (!$wqar_all) : ?><p>لا شيء هنا بعد.</p><?php endif; ?>
	</div>
</section>
</main>
<?php get_footer();

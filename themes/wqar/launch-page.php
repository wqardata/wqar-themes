<?php
/* صفحة الألعاب أو التطبيقات، بأسلوب «مكتبة الإصدارات»: ترويسة فيها العنصر المختار، ثم التبويبات، ثم الكل (inc/launch.php) */
get_header();
$wqar_kind  = wqar_launch_view();
$wqar_games = $wqar_kind === 'games';
$wqar_all   = wqar_launch_items($wqar_kind);
$wqar_types = $wqar_games ? array_values(array_unique(array_filter(array_column($wqar_all, 'desc'), 'strlen'))) : [];
$wqar_hm    = wqar_hm_on(); /* الشكل الحديث: اسم القسم كما في الرئيسية، وأعلى الصفحة غلاف واسم وزر */
$wqar_top   = $wqar_hm && !$wqar_games ? (wqar_hm_main_app(wqar_launch_newest($wqar_all)) ?: wqar_launch_top($wqar_kind, $wqar_all)) : wqar_launch_top($wqar_kind, $wqar_all);
$wqar_cap   = !$wqar_hm ? wqar_nh($wqar_kind . '_badge') : ($wqar_top && $wqar_top['id'] === wqar_launch_newest($wqar_all)[0]['id'] && ($wqar_games ? wqar_games_pick()['mode'] === 'first' : wqar_hm('pin') !== $wqar_top['id']) ? wqar_hm('cap_new') : wqar_hm('cap_pick')); ?>
<main id="main">
<section class="section section--archive nh-page nh-page--<?php echo esc_attr($wqar_kind); ?>">
	<div class="wrap">
		<section class="rhero<?php echo $wqar_hm ? ' hm-ph hm-ph--' . esc_attr($wqar_kind) : ''; echo $wqar_top ? '' : ' rhero--solo'; ?>">
			<div class="rhero__text">
				<h1 class="rhero__title"><?php echo esc_html($wqar_hm ? wqar_hm($wqar_kind) : wqar_nh($wqar_kind . '_title')); ?></h1>
				<p class="rhero__sub"><?php echo esc_html(wqar_nh($wqar_kind . '_sub')); ?></p>
			</div>
			<?php if ($wqar_top) :
				$wqar_nm  = wqar_launch_name($wqar_top);
				$wqar_new = wqar_launch_new($wqar_kind, $wqar_top);
				$wqar_at  = ' href="' . esc_url($wqar_top['url']) . '"' . ($wqar_games && !$wqar_top['ext'] ? ' data-game' : '') . ' data-track="' . ($wqar_games ? 'game' : 'app') . '" data-item="' . esc_attr($wqar_nm) . '"';
				/* اللعبة بطاقتها كلها رابط، والتطبيق أيقونته واسمه وزره */
				$wqar_src = wqar_launch_src($wqar_games ? $wqar_top['img'] : $wqar_top['icon'], 'medium_large'); ?>
			<<?php echo $wqar_games ? 'a' . $wqar_at : 'div'; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="rhero__latest">
				<<?php echo $wqar_games ? 'span' : 'a' . $wqar_at . ' tabindex="-1" aria-hidden="true"'; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="rhero__cover"<?php echo $wqar_games ? '' : ' style="background:' . esc_attr($wqar_top['pf'] !== '' ? wqar_launch_color($wqar_top['color']) : '#fff') . '"'; ?>><?php if ($wqar_src !== '') : ?><img src="<?php echo esc_url($wqar_src); ?>" alt=""><?php endif; ?></<?php echo $wqar_games ? 'span' : 'a'; ?>>
				<span class="rhero__info">
					<span class="nh-tags"><?php if (trim((string) $wqar_cap) !== '') : ?><span class="rhero__badge"><?php echo esc_html($wqar_cap); ?></span><?php endif; ?><?php echo $wqar_new; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<strong class="rhero__name"><?php echo $wqar_games ? esc_html($wqar_nm) : '<a' . $wqar_at . '>' . esc_html($wqar_nm) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></strong>
					<?php if ($wqar_top['desc'] !== '' && !$wqar_hm) : ?><span class="rhero__meta"><?php echo esc_html($wqar_top['desc']); ?></span><?php endif; ?>
					<<?php echo $wqar_games ? 'span' : 'a' . $wqar_at . ' aria-label="' . esc_attr(wqar_nh('apps_btn') . ' ' . $wqar_nm) . '"'; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="rhero__cta"><?php echo esc_html(wqar_nh($wqar_kind . '_btn')); ?></<?php echo $wqar_games ? 'span' : 'a'; ?>>
				</span>
			</<?php echo $wqar_games ? 'a' : 'div'; ?>>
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

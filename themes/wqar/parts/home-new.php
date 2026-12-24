<?php
/* قسما الرئيسية المضافان: التطبيقات وألعاب الصغار. العناوين والروابط من نمط الأقسام الأصلي. */
foreach (['apps', 'games'] as $wqar_kind) :
	$wqar_items = wqar_nh($wqar_kind . '_show') ? wqar_launch_items($wqar_kind) : [];
	if (!$wqar_items) continue; ?>
<section id="<?php echo esc_attr($wqar_kind); ?>" class="section section--home nh-sec nh-sec--<?php echo esc_attr($wqar_kind); ?>">
	<div class="wrap">
		<div class="section__sub">
			<h3 class="section__subtitle"><?php echo esc_html(wqar_nh($wqar_kind . '_title')); ?></h3>
			<a class="section__all" href="<?php echo esc_url(wqar_launch_url($wqar_kind)); ?>"><?php echo esc_html(wqar_nh($wqar_kind . '_all')); echo wqar_hero_btn_icon('arrow'); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php if ($wqar_kind === 'games' && count($wqar_items) > 4) : ?><div class="nh-ar"><button type="button" aria-label="السابق" data-d="-1"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button><button type="button" aria-label="التالي" data-d="1"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button></div><?php endif; ?>
		</div>
		<div class="nh-row nh-<?php echo esc_attr($wqar_kind); ?>">
			<?php foreach ($wqar_items as $wqar_it) get_template_part('parts/launch-' . ($wqar_kind === 'games' ? 'game' : 'app'), null, $wqar_it); ?>
		</div>
	</div>
</section>
<?php endforeach;

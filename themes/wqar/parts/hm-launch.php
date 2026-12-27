<?php
/* صفحة التطبيقات أو الألعاب في الشكل الحديث (inc/home-modern.php): العنوان وعدده وأزرار الأنواع، ثم الشبكة وأول ما فيها كبير */
$wqar_kind = wqar_launch_view();
$wqar_all  = wqar_launch_newest(wqar_launch_items($wqar_kind));
$wqar_n    = count($wqar_all);
$wqar_chips = '';
if ($wqar_kind === 'games') {
	$wqar_types = array_values(array_unique(array_filter(array_column($wqar_all, 'desc'), 'strlen')));
	if (count($wqar_types) > 1) {
		$wqar_chips = '<div class="rtabs nh-types" role="group" aria-label="نوع اللعبة" hidden><button type="button" class="rtabs__tab is-on" aria-pressed="true" data-type="">' . esc_html(wqar_nh('games_tab')) . '</button>';
		foreach ($wqar_types as $x) $wqar_chips .= '<button type="button" class="rtabs__tab" aria-pressed="false" data-type="' . esc_attr($x) . '">' . esc_html($x) . '</button>';
		$wqar_chips .= '</div>';
	}
}
/* الأول: لعبة اليوم (أو ما اختارته اللوحة)، أو التطبيق الكبير نفسه في الرئيسية. والباقي من الأحدث، ولا يتكرر الأول */
$wqar_top = $wqar_kind === 'games' ? wqar_launch_top('games', $wqar_all) : (wqar_hm_main_app($wqar_all) ?: ($wqar_all ? $wqar_all[0] : null));
$wqar_cap = '';
if ($wqar_top) {
	if ($wqar_kind === 'games') {
		$x = wqar_games_pick();
		$wqar_cap = $x['mode'] === 'first' ? wqar_hm('cap_new') : ($x['mode'] === 'star' && $x['id'] === $wqar_top['id'] ? wqar_hm('cap_pick') : wqar_hm('cap_day'));
	} else {
		$wqar_cap = (string) wqar_hm('pin') === $wqar_top['id'] ? wqar_hm('cap_pick') : wqar_hm('cap_new');
	}
	$wqar_all = array_merge([$wqar_top], array_values(array_filter($wqar_all, function ($it) use ($wqar_top) { return $it['id'] !== $wqar_top['id']; })));
} // phpcs:disable WordPress.Security.EscapeOutput ?>
<main id="main">
<section class="section section--archive section--sx nh-page">
	<div class="wrap hm-s sx">
		<?php wqar_hm_sx_head((string) wqar_hm($wqar_kind), $wqar_n, trim((string) wqar_nh($wqar_kind . '_sub')), $wqar_chips);
		if (!$wqar_all) : ?>
		<p class="sx-none"><?php echo esc_html(wqar_arc_text('empty_text')); ?></p>
		<?php elseif ($wqar_kind === 'apps') : ?>
		<div class="sx-ap"><?php foreach ($wqar_all as $i => $it) {
			get_template_part('parts/hm-app', null, [
				'it'   => $it,
				'fan'  => wqar_hm_is_store($it) ? array_slice(array_values(array_filter($wqar_all, function ($x) use ($it, $wqar_top) { return $x['id'] !== $it['id'] && $x['id'] !== $wqar_top['id']; })), 0, 3) : [],
				'cap'  => $i === 0 ? $wqar_cap : '',
				'span' => wqar_hm_app_span($i, $wqar_n),
			]);
		} ?></div>
		<?php else : ?>
		<div class="sx-gm"><?php foreach ($wqar_all as $i => $it) : $wqar_gi = wqar_launch_src($it['img'], 'large'); ?>
			<a class="hm-gm<?php echo $i === 0 ? ' is-one' : ''; ?>" href="<?php echo esc_url($it['url']); ?>"<?php echo $it['ext'] ? '' : ' data-game'; ?> data-type="<?php echo esc_attr($it['desc']); ?>" data-track="game" data-item="<?php echo esc_attr($it['name']); ?>" aria-label="<?php echo esc_attr($it['name']); ?>"><span class="sx-gm__c"><?php if ($wqar_gi !== '') : ?><img src="<?php echo esc_url($wqar_gi); ?>" alt="" loading="<?php echo $i ? 'lazy' : 'eager'; ?>"><?php else : ?><strong><?php echo esc_html($it['name']); ?></strong><?php endif; ?></span><i class="hm-pl"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></i><span class="sx-bar"><b><?php echo esc_html($it['name']); ?></b><u><?php echo esc_html(wqar_nh('games_btn')); ?></u></span><?php echo ($i === 0 ? wqar_hm_cap($wqar_cap) : '') . wqar_new_badge('games', (int) $it['added']); ?></a>
		<?php endforeach; ?></div>
		<?php endif; ?>
	</div>
</section>
</main>

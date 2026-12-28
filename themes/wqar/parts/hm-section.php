<?php
/* صفحة قسم في الشكل الحديث (inc/home-modern.php): العنوان وعدده، ثم الشبكة وأول ما فيها أحدث عنصر كبيرًا، في الصفحة الأولى وحدها */
$q = $args['q'];
$t = $args['t'];
$wqar_pg  = max(1, (int) $args['paged']);
$wqar_all = $q->posts;
$wqar_n   = count($wqar_all);
$wqar_big = $wqar_pg === 1;
$wqar_gr = $t === 'print' ? wqar_grp_chips(wqar_grp_now() !== '' ? wqar_grp_total() : (int) $q->found_posts) : '';
wqar_hm_sx_head(wqar_hm_type_title($t), (int) $q->found_posts, trim((string) wqar_hm('sub_' . $t)), $wqar_gr); // phpcs:disable WordPress.Security.EscapeOutput
if (!$wqar_all) : ?>
	<p class="sx-none"><?php echo esc_html(wqar_arc_text('empty_text')); ?></p>
<?php elseif ($t === 'article') :
	/* الأولى غلاف مجلة، وبجانبها اثنتان، والباقي سطور من ثلاث */
	$wqar_ed = $wqar_big ? array_slice($wqar_all, 0, 3) : [];
	$wqar_mr = $wqar_big ? array_slice($wqar_all, 3) : $wqar_all;
	if ($wqar_ed) {
		echo '<div class="sx-ed sx-ed--' . count($wqar_ed) . '">';
		foreach ($wqar_ed as $i => $p) wqar_hm_article($p, $i === 0);
		echo '</div>';
	}
	if ($wqar_mr) {
		echo '<div class="sx-3">';
		foreach ($wqar_mr as $p) wqar_hm_article($p, false);
		echo '</div>';
	}
	wp_reset_postdata(); /* يفصل ما فوقه عن elseif */
elseif ($t === 'print') : ?>
	<div class="sx-bk<?php echo wqar_card_on('cover_fx') ? ' hm-fx' : ''; ?>"><?php foreach ($wqar_all as $i => $p) {
		$GLOBALS['post'] = $p; setup_postdata($p);
		$wqar_in = '<span>' . wqar_rt_cover_html($p->ID, 'large') . wqar_new_post_badge() . ($wqar_big && $i === 0 ? wqar_hm_cap(wqar_hm('cap_new')) : '') . '</span>';
		if ($wqar_big && $i === 0) echo '<div class="sx-one"><a class="hm-bk" href="' . esc_url(get_permalink($p)) . '" tabindex="-1" aria-hidden="true">' . $wqar_in . '</a>' . wqar_hm_sx_foot($p, $t, wqar_grp_age_html($p->ID)) . '</div>';
		else echo '<a class="hm-bk" href="' . esc_url(get_permalink($p)) . '">' . $wqar_in . '<h2><b>' . esc_html(get_the_title($p)) . '</b>' . wqar_grp_age_html($p->ID) . '</h2></a>';
	} wp_reset_postdata(); ?></div>
<?php else : ?>
	<div class="sx-vd sx-vd--<?php echo $wqar_big ? min(3, $wqar_n) : 0; ?>"><?php foreach ($wqar_all as $i => $p) {
		$GLOBALS['post'] = $p; setup_postdata($p);
		$wqar_th = wqar_media_thumb($p->ID);
		$wqar_du = wqar_media_duration($p->ID);
		$wqar_pr = $wqar_du === '' ? wqar_dur_probe_attrs($p->ID) : '';
		$wqar_1  = $wqar_big && $i === 0;
		$wqar_in = '<span class="hm-vd__c">' . ($wqar_th !== '' ? '<img src="' . esc_url($wqar_th) . '" alt="" loading="' . ($wqar_1 ? 'eager' : 'lazy') . '" referrerpolicy="no-referrer">' : '')
			. '<i class="hm-pl"><svg viewBox="0 0 24 24" aria-hidden="true">' . ($t === 'audio' ? '<path d="M9 3v11.3A3.5 3.5 0 1 0 11 17.5V8h6V3H9z"/>' : '<path d="M8 5v14l11-7z"/>') . '</svg></i>'
			. ($wqar_du !== '' ? '<em>' . esc_html($wqar_du) . '</em>' : ($wqar_pr !== '' ? '<em hidden' . $wqar_pr . '></em>' : ''))
			. wqar_views_pill($p->ID) . wqar_new_post_badge() . ($wqar_1 ? wqar_hm_cap(wqar_hm('cap_new')) : '') . '</span>';
		if ($wqar_1) echo '<div class="sx-one"><a class="hm-vd" href="' . esc_url(get_permalink($p)) . '" tabindex="-1" aria-hidden="true">' . $wqar_in . '</a>' . wqar_hm_sx_foot($p, $t) . '</div>';
		else echo '<a class="hm-vd" href="' . esc_url(get_permalink($p)) . '">' . $wqar_in . '<h2><b>' . esc_html(get_the_title($p)) . '</b></h2></a>';
	} wp_reset_postdata(); ?></div>
<?php endif;
if (wqar_arc_on('show_pagination') && $q->max_num_pages > 1) {
	echo '<nav class="sx-pg" aria-label="الصفحات">' . wp_kses_post(paginate_links(['total' => $q->max_num_pages, 'current' => $wqar_pg, 'mid_size' => 1, 'prev_text' => esc_html(wqar_arc_text('prev_text')), 'next_text' => esc_html(wqar_arc_text('next_text')), 'type' => 'list'])) . '</nav>';
}

<?php
/* الرئيسية الحديثة (inc/home-modern.php) */
$d = wqar_hm_data();
if (get_theme_mod('wqar_hero_show', true)) :
	$wqar_logo = (int) get_theme_mod('wqar_hero_logo', 0) ?: (get_theme_mod('wqar_hero_logo_fallback', true) ? ((int) get_theme_mod('wqar_logo_image', 0) ?: (int) get_theme_mod('custom_logo', 0)) : 0);
	$wqar_img  = function ($class) use ($wqar_logo) { return $wqar_logo ? wp_get_attachment_image($wqar_logo, 'full', false, ['class' => $class, 'alt' => '', 'loading' => 'eager']) : ''; };
	$wqar_sub  = trim((string) get_theme_mod('wqar_hero_subtitle', '')) ?: trim((string) get_theme_mod('wqar_hero_text', 'ننشر إصدارات معرفية وتربوية نافعة، وكلها مجانية للتحميل والقراءة.'));
	$wqar_fan  = [];
	if (wqar_hm('fan')) {
		foreach (wqar_hm_query('print', 6, ['no_found_rows' => true, 'orderby' => 'date', 'order' => 'DESC'])->posts as $p) {
			$wqar_c = wqar_rt_cover_html($p->ID, 'large');
			if ($wqar_c !== '' && count($wqar_fan) < 3) $wqar_fan[] = [$p, str_replace('loading="lazy"', 'loading="eager"', $wqar_c)];
		}
	}
	$wqar_pf   = wqar_hm_platforms();
	$wqar_anim = get_theme_mod('wqar_hero_logo_anim', 'none'); ?>
<section class="hero hm-top<?php echo $wqar_pf ? '' : ' hm-top--end'; echo in_array($wqar_anim, ['float', 'pulse'], true) ? ' hero--logo-' . esc_attr($wqar_anim) : ''; ?>">
	<?php if (wqar_nh('mark')) echo $wqar_img('hm-mark'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<div class="wrap hm-he<?php echo $wqar_fan ? '' : ' hm-he--solo'; ?>">
		<div>
			<div class="hm-id"><?php echo $wqar_img('hero-logo'); // phpcs:ignore WordPress.Security.EscapeOutput ?><div>
				<h1><?php echo esc_html(get_theme_mod('wqar_hero_title', '') ?: get_bloginfo('name')); ?></h1>
				<?php if ($wqar_sub !== '') : ?><p><?php echo esc_html($wqar_sub); ?></p><?php endif; ?>
			</div></div>
			<form class="hm-se" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" data-search-open>
				<input type="search" name="s" placeholder="<?php echo esc_attr(wqar_hm_search_text()); ?>" aria-label="<?php echo esc_attr(wqar_hm_search_text()); ?>" autocomplete="off">
				<button type="submit" aria-label="بحث"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.500-4.500"/></svg></button>
			</form>
		</div>
		<?php if ($wqar_fan) : ?><div class="hm-fan"><?php foreach ($wqar_fan as $x) : ?><a href="<?php echo esc_url(get_permalink($x[0])); ?>" aria-label="<?php echo esc_attr(get_the_title($x[0])); ?>"><?php echo $x[1]; // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endforeach; ?></div><?php endif; ?>
	</div>
</section>
<?php if ($wqar_pf) : $wqar_n = count($wqar_pf); ?>
<div class="wrap hm-pf" id="platforms" style="--n:<?php echo (int) min(4, $wqar_n); ?>;--m:<?php echo $wqar_n === 4 ? 2 : (int) min(3, $wqar_n); ?>">
	<?php foreach ($wqar_pf as $it) : ?>
	<a href="<?php echo esc_url($it['url']); ?>" data-track="platform" data-item="<?php echo esc_attr($it['track']); ?>">
		<?php if ($it['img'] !== '' && wqar_pfc_on('show_logo')) : ?><img<?php echo $it['dark'] ? ' class="is-dark"' : ''; ?> src="<?php echo esc_url($it['img']); ?>" alt="" width="58" height="58"><?php endif; ?>
		<span><b><?php echo esc_html($it['name']); ?></b><?php if ($it['desc'] !== '' && wqar_pfc_on('show_desc')) : ?><small><?php echo esc_html($it['desc']); ?></small><?php endif; ?></span><?php echo wqar_hm_arrow(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</a>
	<?php endforeach; ?>
</div>
<?php endif;
endif;

foreach (wqar_nh_order() as $wqar_sec) :
	if ($wqar_sec === 'platforms' && !get_theme_mod('wqar_hero_show', true)) { get_template_part('parts/home-platforms'); continue; }
	if (in_array($wqar_sec, ['follow', 'custom'], true)) { get_template_part('parts/home-' . $wqar_sec); continue; }

	if ($wqar_sec === 'releases') :
		if ($d['print']) : ?>
<section class="hm-s wrap" id="releases">
	<?php wqar_hm_head('books', wqar_rt_tab_url('print'), $d['n']['print']); ?>
	<div class="hm-bs hm-row<?php echo wqar_card_on('cover_fx') ? ' hm-fx' : ''; ?>"><?php foreach ($d['print'] as $p) : $GLOBALS['post'] = $p; setup_postdata($p); ?>
		<a class="hm-bk" href="<?php echo esc_url(get_permalink($p)); ?>"><span><?php echo wqar_rt_cover_html($p->ID, 'large') . wqar_new_post_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><b><?php echo esc_html(get_the_title($p)); ?></b></a>
	<?php endforeach; wp_reset_postdata(); ?></div>
</section>
		<?php endif;
		if ($d['visual'] || $d['article']) : ?>
<div class="hm-s wrap hm-two<?php echo $d['visual'] && $d['article'] ? '' : ' hm-two--one'; ?>">
	<?php if ($d['visual']) : ?><section class="hm-bx" id="visuals">
		<?php wqar_hm_head('visuals', wqar_rt_tab_url('visual'), $d['n']['visual']); ?>
		<div class="hm-vs hm-row"><?php foreach ($d['visual'] as $p) : $GLOBALS['post'] = $p; setup_postdata($p); $wqar_th = wqar_media_thumb($p->ID); $wqar_du = wqar_media_duration($p->ID); ?>
			<a class="hm-vd" href="<?php echo esc_url(get_permalink($p)); ?>"><span class="hm-vd__c"><?php if ($wqar_th !== '') : ?><img src="<?php echo esc_url($wqar_th); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?><i class="hm-pl"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></i><?php
				if ($wqar_du !== '') echo '<em>' . esc_html($wqar_du) . '</em>';
				elseif (($wqar_pr = wqar_dur_probe_attrs($p->ID)) !== '') echo '<em hidden' . $wqar_pr . '></em>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo wqar_views_pill($p->ID) . wqar_new_post_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><b><?php echo esc_html(get_the_title($p)); ?></b></a>
		<?php endforeach; wp_reset_postdata(); ?></div>
	</section><?php endif; ?>
	<?php if ($d['article']) : ?><section class="hm-bx" id="articles">
		<?php wqar_hm_head('articles', wqar_rt_tab_url('article'), $d['n']['article']); ?>
		<?php foreach ($d['article'] as $p) : $GLOBALS['post'] = $p; setup_postdata($p); ?>
		<a class="hm-ar" href="<?php echo esc_url(get_permalink($p)); ?>"><span class="hm-ar__c"><?php echo wqar_rt_cover_html($p->ID, 'medium'); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><b><?php echo esc_html(get_the_title($p)) . ' ' . wqar_new_post_badge('card__badge card__badge--sm card__badge--inline'); // phpcs:ignore WordPress.Security.EscapeOutput ?></b><?php echo wqar_hm_arrow(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<?php endforeach; wp_reset_postdata(); ?>
	</section><?php endif; ?>
</div>
		<?php endif;
	elseif ($wqar_sec === 'apps' && $d['apps']) : $wqar_two = wqar_hm_apps($d['apps']); ?>
<section class="hm-s wrap" id="apps">
	<?php wqar_hm_head('apps', wqar_launch_url('apps'), $d['n']['apps']); ?>
	<div class="hm-aps<?php echo count($wqar_two) > 1 ? '' : ' hm-aps--one'; ?>"><?php foreach ($wqar_two as $x) get_template_part('parts/hm-app', null, $x); ?></div>
</section>
	<?php elseif ($wqar_sec === 'games' && $d['games']) : ?>
<section class="hm-s wrap" id="games">
	<?php wqar_hm_head('games', wqar_launch_url('games'), $d['n']['games']); ?>
	<div class="hm-gs hm-row"><?php foreach (array_slice($d['games'], 0, 5) as $it) : $wqar_gi = wqar_launch_src($it['img'], 'large'); ?>
		<a class="hm-gm" href="<?php echo esc_url($it['url']); ?>"<?php echo $it['ext'] ? '' : ' data-game'; ?> data-track="game" data-item="<?php echo esc_attr($it['name']); ?>" aria-label="<?php echo esc_attr($it['name']); ?>"><?php if ($wqar_gi !== '') : ?><img src="<?php echo esc_url($wqar_gi); ?>" alt="" loading="lazy"><?php else : ?><strong><?php echo esc_html($it['name']); ?></strong><?php endif; ?><i class="hm-pl"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></i><?php echo wqar_new_badge('games', (int) $it['added']); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	<?php endforeach; ?></div>
</section>
	<?php endif;
endforeach;

<?php
get_header();
$l = wqar_links();
$wqar_hero_on  = (bool) get_theme_mod('wqar_hero_show', true);
$wqar_layout   = get_theme_mod('wqar_hero_layout', 'split');
$wqar_card_on  = $wqar_hero_on && !wqar_nh_hero_on() && $wqar_layout === 'split' && get_theme_mod('wqar_hero_card_show', true);
$featured = null;
if ($wqar_card_on) {
	$wqar_fq  = wqar_releases(['posts_per_page' => 1]);
	$featured = $wqar_fq->posts ? $wqar_fq->posts[0] : null;
}
$wqar_q = wqar_releases(wqar_home_query_args($featured ? ['post__not_in' => [$featured->ID]] : []));
$GLOBALS['wqar_home'] = ['posts' => $wqar_q->posts];
?>
<?php if ($wqar_hero_on) :
	$wqar_img   = (int) get_theme_mod('wqar_hero_image', 0);
	$wqar_style = '';
	/* لون ثانٍ لتدرج الخلفية */
	$wqar_bg1   = get_theme_mod('wqar_hero_bg', '') ?: wqar_color('ink');
	$wqar_bg2   = (string) sanitize_hex_color(get_theme_mod('wqar_hero_bg2', ''));
	$wqar_ang   = min(360, max(0, (int) get_theme_mod('wqar_hero_bg_angle', 135)));
	if ($wqar_img) {
		$wqar_src = wp_get_attachment_image_url($wqar_img, 'full');
		if ($wqar_src) {
			$wqar_op   = min(95, max(0, (int) get_theme_mod('wqar_hero_overlay', 55))) / 100;
			$wqar_rgb  = wqar_hex_rgb($wqar_bg1);
			$wqar_rgb2 = $wqar_bg2 ? wqar_hex_rgb($wqar_bg2) : $wqar_rgb;
			$wqar_ov   = $wqar_bg2
				? 'linear-gradient(' . $wqar_ang . 'deg,rgba(' . esc_attr($wqar_rgb) . ',' . $wqar_op . '),rgba(' . esc_attr($wqar_rgb2) . ',' . $wqar_op . '))'
				: 'linear-gradient(rgba(' . esc_attr($wqar_rgb) . ',' . $wqar_op . '),rgba(' . esc_attr($wqar_rgb) . ',' . $wqar_op . '))';
			$wqar_style = ' style="background-image:' . $wqar_ov . ',url(' . esc_url($wqar_src) . ');background-size:cover;background-position:center;"';
		}
	} elseif ($wqar_bg2) {
		$wqar_style = ' style="background-image:linear-gradient(' . $wqar_ang . 'deg,' . esc_attr($wqar_bg1) . ',' . esc_attr($wqar_bg2) . ');"';
	}

	$wqar_title = get_theme_mod('wqar_hero_title', '') ?: get_bloginfo('name');
	$wqar_b1 = get_theme_mod('wqar_hero_b1_url', '#releases');
	$wqar_b2 = get_theme_mod('wqar_hero_b2_url', '') ?: $l['telegram']; ?>
<?php $wqar_bstyle = get_theme_mod('wqar_hero_btn_style', 'pill') === 'soft' ? ' hero--btn-soft' : '';
$wqar_lanim = get_theme_mod('wqar_hero_logo_anim', 'none');
if (in_array($wqar_lanim, ['float', 'pulse'], true)) $wqar_bstyle .= ' hero--logo-' . $wqar_lanim; ?>
<section class="hero hero--<?php echo esc_attr(wqar_nh_hero_on() ? 'center' : $wqar_layout); ?><?php echo $wqar_bstyle; ?>"<?php echo $wqar_style; ?>>
	<?php if (wqar_nh_hero_on()) echo str_replace('hero-logo', 'nh-mark', preg_replace('#</?a\b[^>]*>#', '', (string) wqar_logo_img('wqar_hero_logo', 'hero-logo'))); // phpcs:ignore WordPress.Security.EscapeOutput -- الشعار نفسه خافتًا في الخلفية ?>
	<div class="wrap hero__in">
		<div class="hero__text">
			<?php $wqar_hlogo = wqar_logo_img('wqar_hero_logo', 'hero-logo');
			if (!$wqar_hlogo && get_theme_mod('wqar_hero_logo_fallback', true)) $wqar_hlogo = wqar_header_logo();
			$wqar_lpos = get_theme_mod('wqar_hero_logo_pos', 'above');
			$wqar_h1 = '<h1' . (($wqar_hlogo && $wqar_lpos === 'replace') ? ' class="sr-only"' : '') . '>' . esc_html($wqar_title) . '</h1>';
			if ($wqar_lpos === 'below') { echo $wqar_h1 . $wqar_hlogo; } else { echo $wqar_hlogo . $wqar_h1; } ?>
			<?php $wqar_tag = trim((string) get_theme_mod('wqar_hero_subtitle', '')); if ($wqar_tag !== '') : ?><p class="hero__sub"><?php echo esc_html($wqar_tag); ?></p><?php endif; ?>
			<?php $wqar_sub = get_theme_mod('wqar_hero_text', 'ننشر إصدارات معرفية وتربوية نافعة، وكلها مجانية للتحميل والقراءة.'); if ($wqar_sub) : ?><p><?php echo esc_html($wqar_sub); ?></p><?php endif; ?>
			<?php $wqar_show1 = get_theme_mod('wqar_hero_b1_show', true) && $wqar_b1; $wqar_show2 = get_theme_mod('wqar_hero_b2_show', true) && $wqar_b2;
			if ($wqar_show1 || $wqar_show2) : ?>
			<div class="actions">
				<?php if ($wqar_show1) : ?><a class="btn btn--gold" href="<?php echo esc_url($wqar_b1); ?>"<?php echo wqar_hero_btn_attrs($wqar_b1); ?>><?php echo wqar_hero_btn_icon(get_theme_mod('wqar_hero_b1_icon', '')); echo esc_html(get_theme_mod('wqar_hero_b1_text', 'تصفّح الإصدارات')); ?></a><?php endif; ?>
				<?php if ($wqar_show2) : ?><a class="btn btn--light" href="<?php echo esc_url($wqar_b2); ?>"<?php echo wqar_hero_btn_attrs($wqar_b2); ?> data-track="follow" data-item="hero-button-2"><?php echo wqar_hero_btn_icon(get_theme_mod('wqar_hero_b2_icon', '')); echo esc_html(get_theme_mod('wqar_hero_b2_text', 'تابعنا على تليجرام')); ?></a><?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php if ($featured) :
			$GLOBALS['post'] = $featured; setup_postdata($featured);
			$wqar_ff = wqar_files($featured->ID);
			$wqar_f0 = $wqar_ff ? $wqar_ff[0] : null; ?>
			<article class="feature">
				<a class="feature__cover" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('large'); ?></a>
				<div class="feature__body">
					<?php $wqar_badge = get_theme_mod('wqar_hero_badge', 'أحدث إصدار'); if ($wqar_badge) : ?><p class="badge"><?php echo esc_html($wqar_badge); ?></p><?php endif; ?>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php if (wqar_home_on('hero_card_excerpt') && has_excerpt()) : ?><p><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
					<div class="actions">
						<?php if ($wqar_f0 && $wqar_f0['url'] !== '') : ?><a class="btn btn--gold" href="<?php echo esc_url(wqar_dl_url($wqar_f0['url'])); ?>" download data-track="download" data-item="<?php echo esc_attr(get_the_title() . ($wqar_f0['label'] !== '' ? ' — ' . $wqar_f0['label'] : '')); ?>"><?php echo esc_html($wqar_f0['label'] !== '' ? $wqar_f0['label'] : wqar_home_text('hero_dl_text')); ?></a><?php endif; ?>
						<a class="btn btn--light" href="<?php the_permalink(); ?>"><?php echo esc_html(wqar_home_text('hero_details_text')); ?></a>
					</div>
				</div>
			</article>
		<?php wp_reset_postdata(); endif; ?>
	</div>
	<?php if (wqar_nh_hero_on()) get_template_part('parts/home-new-platforms'); ?>
</section>
<?php endif; ?>

<?php
/* المنصات داخل الواجهة (الشكل الجديد) فلا تتكرر تحتها. الإصدارات والمرئيات بتصميمها الأصلي، والتطبيقات والألعاب بعد آخر قسم من المنصات والإصدارات */
$wqar_slots = array_values(wqar_home_slots());
$wqar_main  = array_keys(array_intersect($wqar_slots, ['releases', 'platforms']));
$wqar_after = $wqar_main ? max($wqar_main) : -1;
if ($wqar_after < 0) get_template_part('parts/home-new');
foreach ($wqar_slots as $wqar_i => $wqar_sec) {
	if ($wqar_sec !== 'platforms' || !wqar_nh_hero_on()) get_template_part('parts/home-' . $wqar_sec);
	if ($wqar_i === $wqar_after) get_template_part('parts/home-new');
} ?>
<?php get_footer(); ?>

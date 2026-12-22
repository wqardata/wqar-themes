<?php
get_header();
while (have_posts()) : the_post();
	$wqar_bid     = get_the_ID();
	$wqar_noun    = wqar_item_noun(get_post_type()); /* الكتاب / الكراسة */
	$wqar_paper   = get_post_type() === 'wqar_papers';
	$wqar_learn   = get_post_type() === 'wqar_learn';
	$wqar_titled  = $wqar_paper || $wqar_learn; /* لكل صف عنوانه الخاص */
	$wqar_title   = get_the_title();
	$wqar_eds     = wqar_files_stored($wqar_bid);
	$wqar_author  = trim((string) get_post_meta($wqar_bid, '_wqar_author', true));
	$wqar_pages   = (int) get_post_meta($wqar_bid, '_wqar_pages', true);
	$wqar_views   = wqar_views($wqar_bid);
	$wqar_has_ex  = has_excerpt();
	$wqar_has_txt = trim(get_the_content()) !== '';

	/* غلاف الصفحة: الصورة البارزة، وإلا أول غلاف إصدار من نوع صورة */
	$wqar_cover_html = '';
	if (has_post_thumbnail()) {
		$wqar_cover_html = get_the_post_thumbnail($wqar_bid, 'large');
	} else {
		foreach ($wqar_eds as $wqar_e) {
			if (wqar_preview_kind($wqar_e['cover']) === 'image') { $wqar_cover_html = '<img src="' . esc_url($wqar_e['cover']) . '" alt="' . esc_attr($wqar_title) . '">'; break; }
		}
	}

	$wqar_rows = [
		['calendar', 'تاريخ النشر', esc_html(get_the_date())],
		['eye',      'المشاهدات',   esc_html(number_format_i18n($wqar_views))],
	];
	if ($wqar_author !== '') $wqar_rows[] = ['user',  'المؤلف',       esc_html($wqar_author)];
	if ($wqar_pages > 0)     $wqar_rows[] = ['pages', 'عدد الصفحات',  esc_html(number_format_i18n($wqar_pages))];
?>
<article class="book">
	<div class="wrap book__grid<?php echo $wqar_cover_html ? '' : ' book__grid--solo'; ?>">
		<?php if ($wqar_cover_html) : ?>
		<aside class="book__side"><div class="book__cover"><?php echo $wqar_cover_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></div></aside>
		<?php endif; ?>

		<div class="book__main">
			<h1 class="book__title"><?php echo esc_html($wqar_title); ?></h1>
			<?php if ($wqar_has_ex) : ?><p class="lead"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>

			<section class="bk-card" aria-labelledby="bk-details">
				<h2 class="bk-card__title" id="bk-details"><span class="bk-card__ico"><?php echo wqar_icon('info'); ?></span>بيانات <?php echo esc_html($wqar_noun); ?></h2>
				<dl class="bk-rows">
					<?php foreach ($wqar_rows as $wqar_r) : ?>
					<div class="bk-row"><dt><?php echo wqar_icon($wqar_r[0]); ?><?php echo esc_html($wqar_r[1]); ?></dt><dd><?php echo $wqar_r[2]; // phpcs:ignore WordPress.Security.EscapeOutput ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</section>

			<?php if ($wqar_has_txt) : ?>
			<section class="bk-card" aria-labelledby="bk-about">
				<h2 class="bk-card__title" id="bk-about"><span class="bk-card__ico"><?php echo wqar_icon('about'); ?></span>حول <?php echo esc_html($wqar_noun); ?></h2>
				<div class="prose book__desc"><?php the_content(); ?></div>
			</section>
			<?php endif; ?>

			<?php if ($wqar_eds) : ?>
			<section class="bk-card" aria-labelledby="bk-eds">
				<h2 class="bk-card__title" id="bk-eds"><span class="bk-card__ico"><?php echo wqar_icon($wqar_paper ? 'pages' : 'layers'); ?></span><?php echo $wqar_learn ? 'الكراسات' : ($wqar_paper ? 'الأوراق' : 'الإصدارات'); ?></h2>
				<div class="eds">
					<?php foreach ($wqar_eds as $wqar_n => $wqar_e) :
						$wqar_group = 'ed' . $wqar_n;
						if ($wqar_titled) {
							$wqar_dflt   = $wqar_learn ? 'الكراسة' : 'الورقة';
							$wqar_name   = $wqar_e['label'] !== '' ? $wqar_e['label'] : (count($wqar_eds) > 1 ? $wqar_dflt . ' ' . ($wqar_n + 1) : $wqar_dflt);
							$wqar_ptitle = $wqar_e['label'] !== '' ? $wqar_e['label'] : $wqar_title;
						} else {
							$wqar_name   = $wqar_e['age'] !== '' ? $wqar_e['age'] : (count($wqar_eds) > 1 ? 'الإصدار ' . ($wqar_n + 1) : 'الإصدار');
							$wqar_ptitle = $wqar_title . ($wqar_e['age'] !== '' ? ' — ' . $wqar_e['age'] : '');
						}
						$wqar_tags = [];
						if ($wqar_titled && $wqar_e['age'] !== '') $wqar_tags[] = $wqar_e['age'];
						if ($wqar_learn && (int) $wqar_e['pages'] > 0) $wqar_tags[] = number_format_i18n((int) $wqar_e['pages']) . ' ورقة';
						if (!$wqar_learn && (int) $wqar_e['pages'] > 0) $wqar_tags[] = number_format_i18n((int) $wqar_e['pages']) . ' صفحة'; ?>
					<div class="ed">
						<div class="ed__head"><?php if ($wqar_e['age'] !== '' && !$wqar_titled) echo wqar_icon('user'); ?><span><?php echo esc_html($wqar_name); ?></span><?php if ($wqar_tags) : ?><span class="ed__tags"><?php foreach ($wqar_tags as $wqar_tg) : ?><span class="ed__tag"><?php echo esc_html($wqar_tg); ?></span><?php endforeach; ?></span><?php endif; ?></div>
						<?php if ($wqar_learn && $wqar_e['summary'] !== '') : ?><p class="ed__sum"><?php echo esc_html($wqar_e['summary']); ?></p><?php endif; ?>
						<div class="ed__items">
							<?php if ($wqar_e['url'] !== '') : ?>
							<div class="ed__item"><span class="ed__name"><?php echo wqar_icon($wqar_paper ? 'pages' : 'book'); ?><?php if ($wqar_learn) : ?><span class="ed__txt">النسخة (1)<?php if ($wqar_e['desc'] !== '') : ?><small class="ed__desc"><?php echo esc_html($wqar_e['desc']); ?></small><?php endif; ?></span><?php else : echo $wqar_paper ? 'رابط الورقة' : esc_html($wqar_noun); endif; ?></span><span class="ed__acts"><?php echo wqar_item_actions($wqar_e['url'], $wqar_learn ? 'النسخة (1)' : ($wqar_paper ? 'الورقة' : $wqar_noun), $wqar_ptitle, $wqar_group); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></div>
							<?php endif; ?>
							<?php if ($wqar_learn && $wqar_e['url2'] !== '') : ?>
							<div class="ed__item"><span class="ed__name"><?php echo wqar_icon('book'); ?><span class="ed__txt">النسخة (2)<?php if ($wqar_e['desc2'] !== '') : ?><small class="ed__desc"><?php echo esc_html($wqar_e['desc2']); ?></small><?php endif; ?></span></span><span class="ed__acts"><?php echo wqar_item_actions($wqar_e['url2'], 'النسخة (2)', $wqar_ptitle, $wqar_group); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></div>
							<?php endif; ?>
							<?php if ($wqar_e['cover'] !== '') : ?>
							<div class="ed__item"><span class="ed__name"><?php echo wqar_icon('image'); ?>الغلاف</span><span class="ed__acts"><?php echo wqar_item_actions($wqar_e['cover'], 'الغلاف', $wqar_ptitle, $wqar_group); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></div>
							<?php endif; ?>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			</section>
			<?php endif; ?>

		</div>
	</div>
</article>

<?php get_template_part('parts/preview-modal'); ?>

<?php
if (wqar_single_on('show_related')) :
	$wqar_rel = wqar_releases(['posts_per_page' => max(1, wqar_single_num('related_count')), 'post__not_in' => [get_the_ID()]]);
	if ($wqar_rel->have_posts()) : ?>
<section class="section section--related<?php echo wqar_single_text('rel_style') === 'classic' ? ' section--mist' : ' section--related-subtle'; ?>">
	<div class="wrap">
		<h2 class="section__title"><?php echo esc_html(wqar_single_text('related_title_book')); ?></h2>
		<div class="rel-list"><?php while ($wqar_rel->have_posts()) { $wqar_rel->the_post(); get_template_part('parts/related-item'); } wp_reset_postdata(); ?></div>
	</div>
</section>
	<?php endif;
endif;
endwhile;
get_footer();

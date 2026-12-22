<?php
get_header();
$l = wqar_links();
while (have_posts()) : the_post();
	$wqar_files = wqar_files(get_the_ID());
	$wqar_reader = wqar_reader_url(get_the_ID());
	$wqar_pages = get_post_meta(get_the_ID(), '_wqar_pages', true);
	$wqar_age   = wqar_single_on('show_age') ? wqar_age(get_the_ID()) : '';
	$has_cover  = wqar_single_on('show_cover') && has_post_thumbnail();
	$show_reader = $wqar_reader && wqar_single_on('show_reader');
	$wqar_levels = [];
	/* أكثر من ملف، أو ملف له غلاف = إصدار متعدد المستويات: يُعرض كل مستوى على حدة */
	if (count($wqar_files) > 1) { $wqar_levels = $wqar_files; }
	else foreach ($wqar_files as $wqar_f) { if (!empty($wqar_f['cover'])) { $wqar_levels = $wqar_files; break; } }
	$pages_badge = $has_cover && $wqar_pages && wqar_single_on('show_pages') && wqar_single_on('pages_badge');

	$meta_bits = [];
	if (wqar_single_on('show_date')) $meta_bits[] = esc_html(get_the_date());
	if (wqar_single_on('show_pages') && $wqar_pages && !$pages_badge) $meta_bits[] = esc_html($wqar_pages) . ' صفحة'; ?>
<?php
	/* وصف المقالة: الملخص إن وُجد، وإلا نص المقالة نفسه (فلا يتكرر أسفل الصفحة) */
	$wqar_has_ex   = wqar_single_on('show_excerpt') && has_excerpt();
	$wqar_has_body = wqar_single_on('show_content') && trim(get_the_content()) !== '';
	$wqar_eye = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
	$wqar_prev_btn = function ($url, $title) use ($wqar_eye) {
		return '<button type="button" class="btn btn--icon btn--sea" data-preview="' . esc_url(wqar_embed_url($url)) . '" data-title="' . esc_attr($title) . '" data-track="preview" data-item="' . esc_attr($title) . '" aria-label="معاينة" title="معاينة">' . $wqar_eye . '</button>';
	};
	$wqar_can_prev = function ($url) { return wqar_file_is_pdf($url) || wqar_drive_id($url) !== ''; };
	$wqar_rows = [];
	if ($wqar_levels) {
		foreach ($wqar_levels as $f) $wqar_rows[] = ['name' => $f['label'] !== '' ? $f['label'] : get_the_title(), 'age' => $f['age'], 'files' => [$f]];
	} elseif ($wqar_files) {
		$wqar_rows[] = ['name' => '', 'files' => $wqar_files];
	} ?>
<?php $wqar_art = get_post_type() === 'post';
if ($wqar_art) {
	$wqar_a_author = trim((string) get_post_meta(get_the_ID(), '_wqar_author', true));
	$wqar_a_meta = [];
	if (wqar_single_on('show_date'))   $wqar_a_meta[] = ['calendar', esc_html(get_the_date())];
	if (wqar_single_on('show_views'))  $wqar_a_meta[] = ['eye', esc_html(number_format_i18n(wqar_views(get_the_ID()))) . ' مشاهدة'];
	if (wqar_single_on('show_author') && $wqar_a_author !== '') $wqar_a_meta[] = ['user', esc_html($wqar_a_author)];
	$wqar_a_source = trim((string) get_post_meta(get_the_ID(), '_wqar_source', true));
} ?>
<article class="release<?php echo $wqar_art ? ' release--article' : ''; ?>">
<?php if ($wqar_art) : ?>
	<div class="wrap art">
		<?php $wqar_thumb_full = wqar_single_num('article_thumb') <= 0;
		$wqar_thumb_side = $has_cover && !$wqar_thumb_full; ?>
		<?php if ($wqar_thumb_side) : ?><div class="art__head"><div class="art__thumb"><?php the_post_thumbnail('medium_large'); ?></div><?php endif; ?>
		<h1 class="art__title"><?php the_title(); ?></h1>
		<?php if ($wqar_a_meta) : ?><p class="art__meta"><?php foreach ($wqar_a_meta as $wqar_am) : ?><span class="art__meta-item"><?php echo wqar_icon($wqar_am[0]); ?><?php echo $wqar_am[1]; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endforeach; ?></p><?php endif; ?>
		<?php if ($wqar_a_source !== '') : ?><p class="art__source"><?php echo wqar_icon('source'); ?><span>المصدر: <?php echo preg_match('~^https?://~i', $wqar_a_source) ? '<a href="' . esc_url($wqar_a_source) . '" target="_blank" rel="noopener">' . esc_html($wqar_a_source) . '</a>' : esc_html($wqar_a_source); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></p><?php endif; ?>
		<?php if ($wqar_thumb_side) : ?></div><?php endif; ?>
		<div class="bk-card art__card">
		<?php if ($has_cover && $wqar_thumb_full) : ?><div class="art__thumb art__thumb--full"><?php the_post_thumbnail('medium_large'); ?></div><?php endif; ?>
		<div class="release__info">
<?php else : ?>
	<div class="wrap release__top<?php echo $has_cover ? '' : ' release__top--solo'; ?>">
		<?php if ($has_cover) : ?><div class="release__cover"><?php the_post_thumbnail('large'); ?><?php if ($pages_badge) echo wqar_pages_badge_html($wqar_pages); ?></div><?php endif; ?>
		<div class="release__info">
			<h1><?php the_title(); ?></h1>
			<?php if ($meta_bits) : ?><p class="meta"><?php echo implode(' — ', $meta_bits); ?></p><?php endif; ?>
<?php endif; ?>

			<?php if ($wqar_rows && wqar_single_on('show_download')) : ?>
			<div class="level-rows">
				<?php foreach ($wqar_rows as $wqar_row) : ?>
				<div class="level-row">
					<?php if ($wqar_levels) : ?>
						<?php if ($wqar_row['age'] !== '') : ?><span class="meta meta--age"><?php echo wqar_age_html($wqar_row['age'], wqar_single_text('age_label'), wqar_single_on('age_icon')); ?></span>
						<?php else : ?><span class="level-row__name"><?php echo esc_html($wqar_row['name']); ?></span><?php endif; ?>
					<?php elseif ($wqar_age !== '') : ?>
						<span class="meta meta--age"><?php echo wqar_age_html($wqar_age, wqar_single_text('age_label'), wqar_single_on('age_icon')); ?></span>
					<?php endif; ?>
					<?php foreach ($wqar_row['files'] as $wqar_f) :
						$wqar_t = $wqar_f['label'] !== '' ? $wqar_f['label'] : get_the_title(); if (!empty($wqar_f['age'])) $wqar_t = $wqar_f['age']; ?>
						<?php if ($wqar_f['url'] !== '') : ?><a class="btn btn--gold" href="<?php echo esc_url(wqar_dl_url($wqar_f['url'])); ?>" download data-track="download" data-item="<?php echo esc_attr(get_the_title() . ' — ' . $wqar_t); ?>"><?php echo esc_html($wqar_levels ? 'الكتاب' : ($wqar_f['label'] !== '' ? $wqar_f['label'] : 'الكتاب')); ?></a><?php endif; ?>
						<?php if (!empty($wqar_f['cover'])) : ?><a class="btn btn--sea" href="<?php echo esc_url(wqar_dl_url($wqar_f['cover'])); ?>" download data-track="download" data-item="<?php echo esc_attr(get_the_title() . ' — ' . $wqar_t . ' — الغلاف'); ?>">الغلاف</a><?php endif; ?>
						<?php if (wqar_single_on('show_reader') && $wqar_can_prev($wqar_f['url'])) echo $wqar_prev_btn($wqar_f['url'], get_the_title() . ($wqar_levels ? ' — ' . $wqar_t : '')); ?>
					<?php endforeach; ?>
				</div>
				<?php endforeach; ?>
			</div>
			<?php elseif ($wqar_age !== '') : ?>
				<p class="meta meta--age"><?php echo wqar_age_html($wqar_age, wqar_single_text('age_label'), wqar_single_on('age_icon')); ?></p>
			<?php endif; ?>

			<?php if ($wqar_has_ex) : ?>
				<p class="lead"><?php echo esc_html(get_the_excerpt()); ?></p>
			<?php elseif ($wqar_has_body) : ?>
				<div class="prose release__desc"><?php the_content(); ?></div>
			<?php endif; ?>

			<?php if (wqar_single_on('show_note') && !empty($l['telegram'])) : ?>
				<p class="note"><?php echo wqar_single_note_html($l['telegram']); ?></p>
			<?php endif; ?>
		</div>
<?php if ($wqar_art) : ?>
		<?php if ($wqar_has_ex && $wqar_has_body) : ?><div class="prose art__content"><?php the_content(); ?></div><?php endif; ?>
		</div>
	</div>
<?php else : ?>
	</div>

	<?php if ($wqar_has_ex && $wqar_has_body) : ?>
	<div class="wrap release__content"><div class="prose"><?php the_content(); ?></div></div>
	<?php endif; ?>
<?php endif; ?>
</article>

<?php get_template_part('parts/preview-modal'); ?>

<?php
if (wqar_single_on('show_related')) :
	$rel = wqar_releases(array_merge($wqar_art ? ['post_type' => 'post'] : [], ['posts_per_page' => max(1, wqar_single_num('related_count')), 'post__not_in' => [get_the_ID()]]));
	if ($rel->have_posts()) : ?>
<section class="section section--related<?php echo wqar_single_text('rel_style') === 'classic' ? ' section--mist' : ' section--related-subtle'; ?>">
	<div class="wrap">
		<h2 class="section__title"><?php echo esc_html(wqar_single_text('related_title')); ?></h2>
		<div class="rel-list"><?php while ($rel->have_posts()) { $rel->the_post(); get_template_part('parts/related-item'); } wp_reset_postdata(); ?></div>
	</div>
</section>
	<?php endif;
endif;
endwhile;
get_footer();

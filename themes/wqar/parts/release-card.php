<?php
/* المرئي والصوتي لهما بطاقة مستقلة بنمط يوتيوب */
if (in_array(get_post_type(), wqar_media_post_types(), true)) { get_template_part('parts/video-card'); return; }
$wqar_pages = wqar_card_pages(get_the_ID()); /* العام، أو أعداد الإصدارات بفاصل */
$wqar_punit = get_post_type() === 'wqar_learn' ? 'ورقة' : wqar_card_text('pages_label');
$wqar_age   = wqar_card_on('show_age') ? wqar_age(get_the_ID()) : '';
$s_cover    = wqar_card_on('show_cover');
$s_details  = wqar_card_on('show_details');
$s_abadge   = $s_cover && $wqar_age !== '';
$s_pbadge   = $s_cover && $wqar_pages && wqar_card_on('show_pages') && wqar_card_on('pages_badge');
$wqar_cat   = '';
if (wqar_card_on('show_cat')) {
	$wqar_cats = get_the_category();
	if ($wqar_cats) $wqar_cat = $wqar_cats[0]->name;
}
if (in_array(get_post_type(), wqar_media_post_types(), true)) {
	$wqar_cat = get_post_type_object(get_post_type())->labels->singular_name; /* مرئي / صوتي */
}
$s_nbadge   = $s_cover && has_post_thumbnail(); /* بلا صورة: الشارة فوق العنوان */
$wqar_badge = wqar_new_post_badge($s_nbadge ? 'card__badge' : 'card__badge card__badge--inline');
$wqar_ptag  = $s_pbadge ? wqar_pages_badge_html($wqar_pages, $wqar_punit) : '';
?>
<article class="card card--type-<?php echo esc_attr(get_post_type()); ?> card--<?php echo esc_attr(wqar_card_text('layout')); ?> card--fx-<?php echo esc_attr(wqar_card_text('effect')); ?>">
	<?php if ($s_cover) : ?>
	<a class="card__cover" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php $wqar_mc = in_array(get_post_type(), wqar_media_post_types(), true) ? wqar_media_cover_url(get_the_ID()) : '';
		if ($wqar_mc !== '') { echo '<img src="' . esc_url($wqar_mc) . '" alt="' . esc_attr(get_the_title()) . '" loading="lazy" referrerpolicy="no-referrer">'; }
		elseif (has_post_thumbnail()) { the_post_thumbnail('large'); }
		elseif (in_array(get_post_type(), wqar_media_post_types(), true) && wqar_media_auto_cover(get_the_ID()) !== '') { echo '<img src="' . esc_url(wqar_media_auto_cover(get_the_ID())) . '" alt="' . esc_attr(get_the_title()) . '" loading="lazy" referrerpolicy="no-referrer">'; } ?>
		<?php /* الشارتان معًا في سطر واحد، وإن ضاق الغلاف نزلت الصفحات تحت «جديد» */
		echo $s_nbadge && $wqar_badge !== '' && $wqar_ptag !== '' ? '<span class="card__top">' . $wqar_badge . $wqar_ptag . '</span>' : ($s_nbadge ? $wqar_badge : '') . $wqar_ptag; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ($s_abadge) : $wqar_age_list = wqar_age_list(get_the_ID()); if (!$wqar_age_list) $wqar_age_list = [$wqar_age]; ?><span class="age-badges"><?php foreach ($wqar_age_list as $wqar_a1) : ?><span class="age-badge"><?php echo wqar_age_html($wqar_a1, wqar_card_text('age_label'), true); ?></span><?php endforeach; ?></span><?php endif; ?>
	</a>
	<?php endif; ?>
	<div class="card__body">
		<?php if (!$s_nbadge) echo $wqar_badge; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ($wqar_cat !== '') : ?><p class="card__cat"><?php echo esc_html($wqar_cat); ?></p><?php endif; ?>
		<?php if (wqar_card_on('show_title')) : ?><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><?php endif; ?>
		<?php if (wqar_card_on('show_excerpt') && has_excerpt()) : ?><p class="card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
		<?php if (wqar_card_on('show_date')) : ?><p class="meta"><?php echo esc_html(get_the_date()); ?></p><?php endif; ?>
		<?php if (wqar_card_on('show_pages') && $wqar_pages && !$s_pbadge) : ?><p class="meta"><?php echo esc_html($wqar_pages . ' ' . $wqar_punit); ?></p><?php endif; ?>
		<?php if ($wqar_age !== '' && !$s_abadge) : ?><p class="meta meta--age"><?php echo wqar_age_html($wqar_age, wqar_card_text('age_label'), wqar_card_on('age_icon')); ?></p><?php endif; ?>
		<?php if ($s_details) : ?>
		<div class="actions">
			<?php if ($s_details) : ?><a class="link" href="<?php the_permalink(); ?>"><?php echo esc_html(wqar_card_text('details_text')); ?></a><?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</article>

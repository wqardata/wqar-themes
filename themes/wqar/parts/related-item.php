<?php
/* عنصر «مطبوعات أخرى» في صفحة الكتاب: الغلاف على اليمين، وعلى يساره العنوان والفئة وعدد الصفحات */
$wqar_ri_pages = wqar_card_pages(get_the_ID());
$wqar_ri_age   = wqar_age(get_the_ID());
$wqar_ri_cat   = '';
if ($wqar_ri_age === '') {
	$wqar_ri_cats = get_the_category();
	if ($wqar_ri_cats) $wqar_ri_cat = $wqar_ri_cats[0]->name;
}
$wqar_ri_unit = get_post_type() === 'wqar_learn' ? 'ورقة' : wqar_card_text('pages_label'); ?>
<a class="rel-item" href="<?php the_permalink(); ?>">
	<span class="rel-item__cover"><?php if (has_post_thumbnail()) { the_post_thumbnail('medium', ['loading' => 'lazy', 'alt' => esc_attr(get_the_title())]); echo wqar_new_post_badge('card__badge card__badge--sm'); } ?></span>
	<span class="rel-item__body">
		<?php if (!has_post_thumbnail()) echo wqar_new_post_badge('card__badge card__badge--sm card__badge--inline'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="rel-item__title"><?php the_title(); ?></span>
		<?php if ($wqar_ri_age !== '') : ?><span class="rel-item__meta"><?php echo esc_html(trim(wqar_card_text('age_label') . ' ' . $wqar_ri_age)); ?></span>
		<?php elseif ($wqar_ri_cat !== '') : ?><span class="rel-item__meta"><?php echo esc_html($wqar_ri_cat); ?></span><?php endif; ?>
		<?php if ($wqar_ri_pages !== '') : ?><span class="rel-item__meta"><?php echo esc_html($wqar_ri_pages . ' ' . $wqar_ri_unit); ?></span><?php endif; ?>
	</span>
</a>

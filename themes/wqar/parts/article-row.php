<?php
/* مقالة في تبويب المقالات: صف طولي، الصورة المصغّرة على اليمين والنص على يسارها */
$wqar_ar_cats = get_the_category();
$wqar_ar_cat  = ($wqar_ar_cats && wqar_card_on('show_cat')) ? $wqar_ar_cats[0]->name : ''; ?>
<article class="alist__item">
	<a class="alist__cover" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php if (has_post_thumbnail()) { the_post_thumbnail('medium', ['loading' => 'lazy', 'alt' => '']); echo wqar_new_post_badge('card__badge card__badge--sm'); } ?></a>
	<div class="alist__body">
		<?php if (!has_post_thumbnail()) echo wqar_new_post_badge('card__badge card__badge--sm card__badge--inline'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ($wqar_ar_cat !== '') : ?><p class="alist__cat"><?php echo esc_html($wqar_ar_cat); ?></p><?php endif; ?>
		<h3 class="alist__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<?php if (wqar_card_on('show_excerpt') && has_excerpt()) : ?><p class="alist__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
		<?php $wqar_ar_au = trim((string) get_post_meta(get_the_ID(), '_wqar_author', true));
		$wqar_ar_bits = [];
		if (wqar_card_on('show_date')) $wqar_ar_bits[] = get_the_date();
		if ($wqar_ar_au !== '' && wqar_single_on('show_author')) $wqar_ar_bits[] = $wqar_ar_au;
		if ($wqar_ar_bits) : ?><p class="alist__meta"><?php echo esc_html(implode(' · ', $wqar_ar_bits)); ?></p><?php endif; ?>
	</div>
</article>

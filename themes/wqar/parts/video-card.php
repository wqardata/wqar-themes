<?php
/* بطاقة مرئي/صوتي بنمط يوتيوب: صورة مصغّرة 16:9 مع زر تشغيل، وتحتها العنوان (سطران كحد أقصى) ثم التاريخ */
$wqar_vid    = get_the_ID();
$wqar_audio  = get_post_type() === 'wqar_audio';
$wqar_th     = wqar_media_thumb($wqar_vid);
$wqar_dur    = wqar_media_duration($wqar_vid);
$wqar_vmeta  = [];
if (wqar_card_on('show_date')) $wqar_vmeta[] = get_the_date(); ?>
<article class="vcard<?php echo $wqar_audio ? ' vcard--audio' : ''; ?>">
	<a class="vcard__thumb" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(get_the_title() . '، ' . wqar_num(wqar_views($wqar_vid)) . ' مشاهدة'); ?>">
		<?php if ($wqar_th !== '') : ?><img src="<?php echo esc_url($wqar_th); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
		<?php if ($wqar_dur !== '') : ?><span class="vcard__dur"><?php echo esc_html($wqar_dur); ?></span>
		<?php elseif (($wqar_probe = wqar_dur_probe_attrs($wqar_vid)) !== '') : ?><span class="vcard__dur" hidden<?php echo $wqar_probe; ?>></span><?php endif; ?>
		<?php echo wqar_views_pill($wqar_vid) . wqar_new_post_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="vcard__play" aria-hidden="true">
			<?php if ($wqar_audio) : ?>
			<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M9 3v11.3A3.5 3.5 0 1 0 11 17.5V8h6V3H9z"/></svg>
			<?php else : ?>
			<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
			<?php endif; ?>
		</span>
	</a>
	<div class="vcard__body">
		<?php if (wqar_card_on('show_title')) : ?><h3 class="vcard__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><?php endif; ?>
		<?php if ($wqar_vmeta) : ?><p class="vcard__meta"><?php echo esc_html(wqar_digits(implode(' • ', $wqar_vmeta))); ?></p><?php endif; ?>
	</div>
</article>

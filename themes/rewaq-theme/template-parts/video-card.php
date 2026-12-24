<?php
/* بطاقة مقطع: صورة 16:9 مع زر تشغيل ومدة، وتحتها العنوان (سطران كحد أقصى) ثم التاريخ والمشاهدات */
$rw_id    = get_the_ID();
$rw_th    = rw_video_thumb( $rw_id );
$rw_dur   = rw_video_duration( $rw_id );
$rw_views = rw_views( $rw_id );
$rw_meta  = array( rw_date() );
if ( $rw_views > 0 ) $rw_meta[] = number_format_i18n( $rw_views ) . ' مشاهدة';
?>
<article class="rw-vcard">
	<a class="rw-vcard__thumb" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( get_the_title() ); ?>">
		<?php if ( $rw_th !== '' ) : ?><img src="<?php echo esc_url( $rw_th ); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
		<?php if ( $rw_dur !== '' ) : ?><span class="rw-vcard__dur"><?php echo esc_html( $rw_dur ); ?></span><?php endif; ?>
		<?php echo rw_new_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="rw-vcard__play" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
	</a>
	<div class="rw-vcard__body">
		<h3 class="rw-vcard__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="rw-vcard__meta"><?php echo esc_html( implode( ' • ', $rw_meta ) ); ?></p>
	</div>
</article>

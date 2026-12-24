<?php
/* صفحة عرض المقطع: مشغّل كبير + عنوان + شريط معلومات وأزرار + وصف، ومقاطع مقترحة جانبًا */
get_header();
while ( have_posts() ) : the_post();
	$rw_id     = get_the_ID();
	$rw_type   = get_post_type();
	$rw_audio  = $rw_type === 'rw_audio';
	$rw_view   = rw_video_render( $rw_id, true );
	$rw_views  = rw_views( $rw_id );
	$rw_th     = rw_video_thumb( $rw_id );
	$rw_url    = rw_locked( $rw_id ) ? '' : trim( (string) get_post_meta( $rw_id, '_rw_media_url', true ) );
	$rw_path   = wp_parse_url( $rw_url, PHP_URL_PATH );
	$rw_ext    = is_string( $rw_path ) ? strtolower( pathinfo( $rw_path, PATHINFO_EXTENSION ) ) : '';
	/* التنزيل لروابط Drive والملفات المباشرة فقط (لا يوتيوب ولا فيميو) */
	$rw_can_dl = $rw_url !== '' && ( rw_drive_id( $rw_url ) !== '' || in_array( $rw_ext, array( 'mp4', 'webm', 'mov', 'm4v', 'mp3', 'm4a', 'ogg', 'wav' ), true ) );
	$rw_likes  = rw_likes( $rw_id );
	$rw_info   = array();
	if ( $rw_views > 0 ) $rw_info[] = number_format_i18n( $rw_views ) . ' مشاهدة';
	$rw_info[] = rw_date();
	$rw_more = new WP_Query( array(
		'post_type'           => $rw_type,
		'post_status'         => 'publish',
		'post__not_in'        => array( $rw_id ),
		'posts_per_page'      => 10,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) ); ?>
<article class="rw-watch">
	<div class="rw-wrap rw-watch__wrap">
		<div class="rw-watch__main">
			<?php if ( $rw_view !== '' || $rw_th !== '' ) : ?><div class="rw-watch__player<?php echo $rw_audio ? ' rw-watch__player--audio' : ''; ?>">
				<?php if ( $rw_view !== '' ) : echo $rw_view; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php elseif ( $rw_th !== '' ) : ?><div class="rw-embed"><img src="<?php echo esc_url( $rw_th ); ?>" alt="" referrerpolicy="no-referrer"></div>
				<?php endif; ?>
			</div><?php endif; ?>
			<h1 class="rw-watch__title"><?php the_title(); ?></h1>
			<div class="rw-watch__bar">
				<p class="rw-watch__info"><?php echo esc_html( implode( ' • ', $rw_info ) ); ?></p>
				<div class="rw-watch__actions">
					<button type="button" class="rw-act rw-act--like" id="rw-like" data-id="<?php echo (int) $rw_id; ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-count="<?php echo (int) $rw_likes; ?>" data-sep="<?php echo esc_attr( isset( $GLOBALS['wp_locale']->number_format['thousands_sep'] ) ? $GLOBALS['wp_locale']->number_format['thousands_sep'] : ',' ); ?>" aria-pressed="false">
						<?php echo rw_icon( 'heart' ); // phpcs:ignore ?><span>إعجاب</span><span class="rw-act__n" id="rw-like-n"><?php echo $rw_likes > 0 ? esc_html( number_format_i18n( $rw_likes ) ) : ''; ?></span>
					</button>
					<button type="button" class="rw-act" id="rw-share" data-url="<?php echo esc_url( get_permalink() ); ?>" data-title="<?php echo esc_attr( get_the_title() ); ?>"><?php echo rw_icon( 'share' ); // phpcs:ignore ?><span class="rw-act__t">مشاركة</span></button>
					<?php if ( $rw_can_dl ) : ?>
					<a class="rw-act" href="<?php echo esc_url( rw_dl_url( $rw_url ) ); ?>" download><?php echo rw_icon( 'download' ); // phpcs:ignore ?><span>تنزيل</span></a>
					<?php endif; ?>
				</div>
			</div>
			<?php
			/* الوصف «فارغ» إن كان وسومًا بلا نص (مثل فقرة فاضية) ولا يحوي صورة أو وسائط */
			$rw_raw      = (string) get_the_content();
			$rw_txt      = trim( str_replace( "\xC2\xA0", ' ', html_entity_decode( wp_strip_all_tags( $rw_raw ), ENT_QUOTES, 'UTF-8' ) ) );
			$rw_has_body = ( $rw_txt !== '' ) || (bool) preg_match( '/<(img|iframe|video|audio|figure|embed|object|svg)\b/i', $rw_raw );
			?>
			<?php if ( has_excerpt() || $rw_has_body ) : ?>
			<div class="rw-watch__desc">
				<?php if ( has_excerpt() ) : ?><p class="rw-watch__lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<?php if ( $rw_has_body ) : ?><div class="rw-prose"><?php the_content(); ?></div><?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php if ( $rw_more->have_posts() ) : ?>
		<aside class="rw-watch__side" aria-label="<?php echo $rw_audio ? 'صوتيات مقترحة' : 'فيديوهات مقترحة'; ?>">
			<div class="rw-panel">
				<div class="rw-panel__head">
					<h2 class="rw-panel__title"><?php echo $rw_audio ? 'صوتيات مقترحة' : 'فيديوهات مقترحة'; ?></h2>
					<span class="rw-panel__btns">
						<button type="button" class="rw-panel__btn" id="rw-up" aria-label="للأعلى"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg></button>
						<button type="button" class="rw-panel__btn" id="rw-down" aria-label="للأسفل"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
					</span>
				</div>
				<div class="rw-panel__list" id="rw-list">
				<?php while ( $rw_more->have_posts() ) : $rw_more->the_post();
					$rw_sid  = get_the_ID();
					$rw_sth  = rw_video_thumb( $rw_sid );
					$rw_sd   = rw_video_duration( $rw_sid );
					$rw_sv   = rw_views( $rw_sid );
					$rw_sm   = array( rw_date() );
					if ( $rw_sv > 0 ) array_unshift( $rw_sm, number_format_i18n( $rw_sv ) . ' مشاهدة' ); ?>
					<a class="rw-item" href="<?php the_permalink(); ?>">
						<span class="rw-item__thumb">
							<?php if ( $rw_sth !== '' ) : ?><img src="<?php echo esc_url( $rw_sth ); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
							<?php if ( $rw_sd !== '' ) : ?><span class="rw-vcard__dur"><?php echo esc_html( $rw_sd ); ?></span><?php endif; ?>
							<?php echo rw_new_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</span>
						<span class="rw-item__body">
							<span class="rw-item__title"><?php the_title(); ?></span>
							<span class="rw-item__meta"><?php echo esc_html( implode( ' • ', $rw_sm ) ); ?></span>
						</span>
					</a>
				<?php endwhile; wp_reset_postdata(); ?>
				</div>
			</div>
		</aside>
		<?php endif; ?>
	</div>
</article>
<?php
endwhile;
get_footer();

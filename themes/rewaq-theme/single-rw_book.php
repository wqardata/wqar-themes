<?php
/* صفحة عرض الكتاب: غلاف + بيانات + حول الكتاب + إصدارات (تنزيل وقراءة) */
get_header();
while ( have_posts() ) : the_post();
	$rw_id     = get_the_ID();
	$rw_title  = get_the_title();
	$rw_eds    = rw_files_stored( $rw_id );
	$rw_author = trim( (string) get_post_meta( $rw_id, '_rw_author', true ) );
	$rw_pages  = (int) get_post_meta( $rw_id, '_rw_pages', true );
	$rw_cover  = rw_book_cover_html( $rw_id, 'large' );
	$rw_rows   = array( array( 'تاريخ النشر', esc_html( rw_date() ) ), array( 'المشاهدات', esc_html( number_format_i18n( rw_views( $rw_id ) ) ) ) );
	if ( $rw_author !== '' ) $rw_rows[] = array( 'المؤلف', esc_html( $rw_author ) );
	if ( $rw_pages > 0 )     $rw_rows[] = array( 'عدد الصفحات', esc_html( number_format_i18n( $rw_pages ) ) ); ?>
<article class="rw-book">
	<div class="rw-wrap rw-book__grid<?php echo $rw_cover ? '' : ' rw-book__grid--solo'; ?>">
		<?php if ( $rw_cover ) : ?>
		<aside class="rw-book__side"><div class="rw-book__cover"><?php echo $rw_cover; // phpcs:ignore WordPress.Security.EscapeOutput ?></div></aside>
		<?php endif; ?>
		<div class="rw-book__main">
			<h1 class="rw-book__title"><?php echo esc_html( $rw_title ); ?></h1>
			<?php if ( has_excerpt() ) : ?><p class="rw-book__lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>

			<section class="rw-bk-card">
				<h2 class="rw-bk-card__title">بيانات الكتاب</h2>
				<dl class="rw-bk-rows">
					<?php foreach ( $rw_rows as $r ) : ?>
					<div class="rw-bk-row"><dt><?php echo esc_html( $r[0] ); ?></dt><dd><?php echo $r[1]; // phpcs:ignore WordPress.Security.EscapeOutput ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</section>

			<?php if ( trim( get_the_content() ) !== '' ) : ?>
			<section class="rw-bk-card">
				<h2 class="rw-bk-card__title">حول الكتاب</h2>
				<div class="rw-prose"><?php the_content(); ?></div>
			</section>
			<?php endif; ?>

			<?php if ( $rw_eds ) : ?>
			<section class="rw-bk-card">
				<h2 class="rw-bk-card__title">الإصدارات</h2>
				<div class="rw-eds">
					<?php foreach ( $rw_eds as $n => $e ) :
						$name = $e['age'] !== '' ? $e['age'] : ( count( $rw_eds ) > 1 ? 'الإصدار ' . ( $n + 1 ) : 'الإصدار' ); ?>
					<div class="rw-ed">
						<div class="rw-ed__head"><span><?php echo esc_html( $name ); ?></span><?php if ( (int) $e['pages'] > 0 ) : ?><span class="rw-ed__tag"><?php echo esc_html( number_format_i18n( (int) $e['pages'] ) . ' صفحة' ); ?></span><?php endif; ?></div>
						<?php foreach ( array( array( 'الكتاب', $e['url'] ), array( 'الغلاف', $e['cover'] ) ) as $it ) : if ( $it[1] === '' ) continue;
							$open = rw_drive_id( $it[1] ) !== '' ? rw_embed_url( $it[1] ) : $it[1]; ?>
						<div class="rw-ed__item">
							<span class="rw-ed__name"><?php echo esc_html( $it[0] ); ?></span>
							<span class="rw-ed__acts">
								<?php $pv = function_exists( 'rw_file_preview_html' ) ? rw_file_preview_html( $it[1] ) : ''; ?>
								<?php if ( $pv !== '' ) : /* معاينة داخل نافذة منبثقة (assets/materials.js) */ ?>
								<button type="button" class="rw-btn rw-btn--line rw-btn--icon" data-rw-pv="<?php echo esc_attr( $pv ); ?>" data-title="<?php echo esc_attr( $rw_title . ' — ' . $it[0] ); ?>" title="معاينة" aria-label="<?php echo esc_attr( 'معاينة ' . $it[0] ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
								<?php else : /* صيغة لا تُعاين داخل الصفحة: تُفتح في تبويب جديد كما كان */ ?>
								<a class="rw-btn rw-btn--line rw-btn--icon" href="<?php echo esc_url( $open ); ?>" target="_blank" rel="noopener" title="قراءة" aria-label="قراءة"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></a>
								<?php endif; ?>
								<a class="rw-btn rw-btn--icon" href="<?php echo esc_url( rw_dl_url( $it[1] ) ); ?>" download title="تنزيل" aria-label="تنزيل"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12"/><path d="m6 11 6 6 6-6"/><path d="M5 20h14"/></svg></a>
							</span>
						</div>
						<?php endforeach; ?>
					</div>
					<?php endforeach; ?>
				</div>
			</section>
			<?php endif; ?>
		</div>
	</div>
</article>
<?php endwhile;
get_footer();

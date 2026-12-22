<?php get_header(); ?>
<?php while ( have_posts() ) : the_post();
	if ( get_post_type() === 'post' ) :
		/* المقالة: عنوان + تاريخ وكاتب + مصدر + صورة + محتوى */
		$rw_a_author = rw_art_meta( get_the_ID(), 'author' );
		$rw_a_source = rw_art_meta( get_the_ID(), 'source' );
		$rw_svg = array(
			'calendar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>',
			'user'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>',
			'source'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>',
		); ?>
<article class="rw-art"><div class="rw-wrap rw-art__wrap">
	<h1 class="rw-art__title"><?php the_title(); ?></h1>
	<p class="rw-art__meta">
		<span class="rw-art__meta-item"><?php echo $rw_svg['calendar']; // phpcs:ignore ?><?php echo esc_html( rw_date() ); ?></span>
		<?php if ( $rw_a_author !== '' ) : ?><span class="rw-art__meta-item"><?php echo $rw_svg['user']; // phpcs:ignore ?><?php echo esc_html( $rw_a_author ); ?></span><?php endif; ?>
	</p>
	<?php if ( $rw_a_source !== '' ) : ?>
	<p class="rw-art__source"><?php echo $rw_svg['source']; // phpcs:ignore ?><span>المصدر: <?php echo preg_match( '~^https?://~i', $rw_a_source ) ? '<a href="' . esc_url( $rw_a_source ) . '" target="_blank" rel="noopener">' . esc_html( $rw_a_source ) . '</a>' : esc_html( $rw_a_source ); // phpcs:ignore ?></span></p>
	<?php endif; ?>
	<div class="rw-art__card">
		<?php if ( has_post_thumbnail() ) : ?><div class="rw-art__thumb"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
		<div class="rw-content"><?php the_content(); ?></div>
	</div>
</div></article>
<?php else : ?>
<div class="rw-page"><div class="rw-wrap">
    <h1><?php the_title(); ?></h1>
    <div class="rw-content"><?php the_content(); ?></div>
</div></div>
<?php endif; endwhile; ?>
<?php get_footer();

<?php
$label = isset( $args['label'] ) ? $args['label'] : 'عرض';
?>
<?php
$rw_au  = trim( (string) get_post_meta( get_the_ID(), '_rw_author', true ) );
$rw_pg  = (int) get_post_meta( get_the_ID(), '_rw_pages', true );
$rw_aid = isset( $args['author_ids'][ $rw_au ] ) ? (int) $args['author_ids'][ $rw_au ] : '';
$rw_sub = $rw_au; /* عدد الصفحات يظهر كبسولة فوق الغلاف */
?>
<article <?php post_class( 'rw-card rw-card--book' ); ?> data-author="<?php echo esc_attr( $rw_aid ); ?>">
  <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
    <?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'medium_large', array( 'class' => 'rw-card__img', 'loading' => 'lazy' ) ); } elseif ( get_post_type() === 'rw_book' && ( $rw_bc = rw_book_cover_html( get_the_ID(), 'medium_large', 'rw-card__img' ) ) !== '' ) { echo $rw_bc; /* phpcs:ignore */ } else { echo '<div class="rw-card__img"></div>'; } ?>
    <?php if ( $rw_pg > 0 ) : ?><span class="rw-card__pages" title="<?php echo esc_attr( number_format_i18n( $rw_pg ) . ' صفحة' ); ?>"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/></svg><span><?php echo esc_html( number_format_i18n( $rw_pg ) ); ?></span><span class="screen-reader-text"> صفحة</span></span><?php endif; ?>
    <?php if ( function_exists( 'rw_course_card_badge' ) ) { echo rw_course_card_badge( get_the_ID() ); /* phpcs:ignore WordPress.Security.EscapeOutput */ } ?>
    <?php echo rw_new_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </a>
  <div class="rw-card__body">
    <h3 class="rw-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
    <?php if ( $rw_sub !== '' ) : ?><p class="rw-card__sub"><?php echo esc_html( $rw_sub ); ?></p><?php endif; ?>
    <a class="rw-btn rw-btn--line" href="<?php the_permalink(); ?>"><?php echo esc_html( $label ); ?></a>
  </div>
</article>

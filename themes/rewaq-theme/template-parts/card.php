<?php
$label = isset( $args['label'] ) ? $args['label'] : 'عرض';
?>
<article <?php post_class( 'rw-card' ); ?>>
  <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
    <?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'medium_large', array( 'class' => 'rw-card__img', 'loading' => 'lazy' ) ); } elseif ( get_post_type() === 'rw_book' && ( $rw_bc = rw_book_cover_html( get_the_ID(), 'medium_large', 'rw-card__img' ) ) !== '' ) { echo $rw_bc; /* phpcs:ignore */ } else { echo '<div class="rw-card__img"></div>'; } ?>
    <?php if ( function_exists( 'rw_course_card_badge' ) ) { echo rw_course_card_badge( get_the_ID() ); /* phpcs:ignore WordPress.Security.EscapeOutput */ } ?>
    <?php echo rw_new_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </a>
  <div class="rw-card__body">
    <h3 class="rw-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
    <a class="rw-btn rw-btn--line" href="<?php the_permalink(); ?>"><?php echo esc_html( $label ); ?></a>
  </div>
</article>

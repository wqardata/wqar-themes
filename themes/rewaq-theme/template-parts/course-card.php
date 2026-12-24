<?php
$cid = get_the_ID();
$n   = rw_course_counts( $cid );
$dur = rw_course_total_label( $cid );
?>
<?php
$rw_cg = wp_list_pluck( get_the_terms( $cid, 'rw_group' ) ?: array(), 'term_id' );
$rw_cb = wp_list_pluck( get_the_terms( $cid, 'rw_bag' ) ?: array(), 'term_id' );
foreach ( $rw_cb as $rw_b ) { $rw_cb = array_merge( $rw_cb, get_ancestors( (int) $rw_b, 'rw_bag', 'taxonomy' ) ); } /* المساق يظهر أيضًا عند تصفية الحقيبة الأم */
$rw_cb = array_unique( $rw_cb );
?>
<article <?php post_class( 'rw-card' ); ?> data-groups="<?php echo esc_attr( implode( ',', array_map( 'intval', $rw_cg ) ) ); ?>" data-bags="<?php echo esc_attr( implode( ',', array_map( 'intval', $rw_cb ) ) ); ?>">
  <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
    <?php if ( has_post_thumbnail() ) { the_post_thumbnail( rw_card_image_size(), array( 'class' => 'rw-card__img', 'loading' => 'lazy' ) ); } else { echo '<div class="rw-card__img"></div>'; } ?>
    <?php echo rw_course_card_badge( $cid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php echo rw_new_badge(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php if ( ! empty( $n['lessons'] ) ) : ?><span class="rw-cap rw-cap--n" title="<?php echo esc_attr( $n['lessons'] . ' درس' ); ?>"><svg class="rw-cap__ico" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5z"/></svg><span class="rw-cap__num"><?php echo esc_html( number_format_i18n( (int) $n['lessons'] ) ); ?></span></span><?php endif; ?>
  </a>
  <div class="rw-card__body">
    <h3 class="rw-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
    <p class="rw-card__meta"><?php echo esc_html( implode( ' • ', array_filter( array( $n['quizzes'] ? $n['quizzes'] . ' اختبار' : '', $dur ) ) ) ); ?></p>
    <?php if ( ! rw_setting( 'guest_open' ) && rw_cd_bool( 'show_card_note', true ) && rw_course_is_open( $cid ) ) : ?><p class="rw-card__meta"><?php echo esc_html( rw_cd_label( 'note_card' ) ); ?></p><?php endif; ?>
    <?php if ( rw_cb_visible() ) : ?><a class="rw-btn rw-btn--line rw-card__btn" href="<?php the_permalink(); ?>"><?php echo esc_html( rw_cb_label( 'course' ) ); ?></a><?php endif; ?>
  </div>
</article>

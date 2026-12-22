<?php
/** بطاقة حقيبة تعليمية: الغلاف والاسم ووصف مختصر وعدد المساقات. تمرير المصطلح: get_template_part( ..., array( 'term' => $term ) ) */
$tm = isset( $args['term'] ) ? $args['term'] : null;
if ( ! $tm ) { return; }
$link   = get_term_link( $tm );
$img_id = (int) get_term_meta( $tm->term_id, 'thumbnail_id', true );
$desc   = wp_trim_words( wp_strip_all_tags( term_description( $tm->term_id, $tm->taxonomy ) ), 24 );
$n      = function_exists( 'rw_term_course_count' ) && $tm->taxonomy === 'rw_bag' ? rw_term_course_count( $tm ) : (int) $tm->count;
$sub    = $tm->taxonomy === 'rw_bag' && function_exists( 'rw_bag_children' ) ? count( rw_bag_children( $tm->term_id ) ) : 0;
?>
<article class="rw-card rw-bag rw-bag--<?php echo esc_attr( $tm->taxonomy ); ?>">
  <a href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true"><?php echo $img_id ? wp_get_attachment_image( $img_id, rw_card_image_size(), false, array( 'class' => 'rw-card__img', 'loading' => 'lazy' ) ) : '<div class="rw-card__img"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php if ( $n > 0 ) : ?><span class="rw-cap rw-cap--n" title="<?php echo esc_attr( $n . ' مساق' ); ?>"><svg class="rw-cap__ico" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg><span class="rw-cap__num"><?php echo esc_html( number_format_i18n( $n ) ); ?></span></span><?php endif; ?>
    <?php if ( $sub ) : ?><span class="rw-cap rw-cap--lv"><span class="rw-cap__txt">المستويات:</span><span class="rw-cap__num"><?php echo esc_html( number_format_i18n( $sub ) ); ?></span></span><?php endif; ?>
  </a>
  <div class="rw-card__body">
    <h3 class="rw-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $tm->name ); ?></a></h3>
    <?php if ( $desc !== '' ) : ?><p class="rw-card__meta"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
    <?php if ( rw_cb_visible() ) : ?><a class="rw-btn rw-btn--line rw-card__btn" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( rw_cb_label( $tm->taxonomy === 'rw_group' ? 'group' : 'bag' ) ); ?></a><?php endif; ?>
  </div>
</article>

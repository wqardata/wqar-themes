<?php
/** صفحة حقيبة أو مجموعة: ترويسة بالاسم والوصف والغلاف وعدد المساقات، ثم مساقاتها */
$tm     = get_queried_object();
$tax    = ( $tm && isset( $tm->taxonomy ) && isset( rw_tax_sections()[ $tm->taxonomy ] ) ) ? $tm->taxonomy : 'rw_bag';
$cf     = rw_tax_sections()[ $tax ];
$n      = $tm ? rw_term_course_count( $tm ) : 0; /* عدد المساقات المنشورة فعلًا (لا العدّاد المخزّن الذي قد يتأخر) */
$kids   = ( $tm && $tax === 'rw_bag' ) ? rw_bag_children( $tm->term_id ) : array();
$crumbs = array();
if ( $tm && $tax === 'rw_bag' ) { foreach ( array_reverse( get_ancestors( (int) $tm->term_id, $tax, 'taxonomy' ) ) as $aid ) { $a = get_term( $aid, $tax ); if ( $a && ! is_wp_error( $a ) ) { $crumbs[] = $a; } } }
$desc   = $tm ? term_description( $tm->term_id, $tax ) : '';
?>
<div class="rw-page"><div class="rw-wrap">
  <header class="rw-taxhead">
    <?php if ( $crumbs ) : ?><p class="rw-bag__crumb"><a href="<?php echo esc_url( rw_bags_url() ); ?>"><?php echo esc_html( $cf['title'] ); ?></a><?php foreach ( $crumbs as $cr ) : ?> › <a href="<?php echo esc_url( get_term_link( $cr ) ); ?>"><?php echo esc_html( $cr->name ); ?></a><?php endforeach; ?></p><?php endif; ?>
    <h1 class="rw-taxhead__title"><?php echo rw_tax_icon( $tax ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( single_term_title( '', false ) ); ?></span></h1>
    <?php if ( $desc ) : ?><div class="rw-taxhead__desc"><?php echo wp_kses_post( $desc ); ?></div><?php endif; ?>
    <?php if ( $n > 0 && rw_lh( 'lh_show_count' ) ) :
      $w = $n === 1 ? 'مساق' : ( $n === 2 ? 'مساقان' : ( $n <= 10 ? 'مساقات' : 'مساقًا' ) ); ?>
      <p class="rw-taxhead__count"><?php echo rw_cap_icon(); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><b><?php echo esc_html( number_format_i18n( $n ) ); ?></b> <?php echo esc_html( $w ); ?></span></p>
    <?php endif; ?>
  </header>
  <?php if ( $tm && $tax === 'rw_bag' ) { rw_bag_render_items( rw_bag_required_items( $tm->term_id ), 'دراسة ضرورية', 'required-study' ); } /* فوق المستويات */ ?>
  <?php
  $grid_cls  = 'rw-grid' . ( rw_setting( 'arc_layout' ) === 'list' ? ' rw-grid--list' : '' );
  $grid_cols = '--rw-cols:' . (int) rw_setting( 'arc_cols' );
  foreach ( $kids as $k ) :
    $lq = rw_bag_level_courses( $k->term_id );
    if ( ! $lq->have_posts() ) { continue; }
    $kd = term_description( $k->term_id, 'rw_bag' );
  ?>
    <section class="rw-bag__level" id="level-<?php echo (int) $k->term_id; ?>">
      <h2 class="rw-bag__h rw-bag__lvl-h"><?php echo esc_html( $k->name ); ?></h2>
      <?php if ( $kd ) : ?><div class="rw-bag__sub"><?php echo wp_kses_post( $kd ); ?></div><?php endif; ?>
      <div class="<?php echo esc_attr( $grid_cls ); ?>" style="<?php echo esc_attr( $grid_cols ); ?>">
        <?php while ( $lq->have_posts() ) : $lq->the_post(); get_template_part( 'template-parts/course-card' ); endwhile; wp_reset_postdata(); ?>
      </div>
    </section>
  <?php endforeach; ?>
  <?php if ( have_posts() ) : ?>
    <?php if ( $kids ) : ?><h2 class="rw-bag__h">مساقات أخرى</h2><?php endif; ?>
    <div class="rw-grid<?php echo rw_setting( 'arc_layout' ) === 'list' ? ' rw-grid--list' : ''; ?>" style="--rw-cols:<?php echo (int) rw_setting( 'arc_cols' ); ?>">
      <?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/course-card' ); endwhile; ?>
    </div>
  <?php elseif ( ! $kids ) : ?>
    <p class="rw-empty"><?php echo esc_html( $cf['empty'] ); ?></p>
  <?php endif; ?>
</div></div>

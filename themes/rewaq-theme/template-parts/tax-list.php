<?php
/** قائمة تصنيفات (الحقائب أو المجموعات) في بطاقات. تمرير: array( 'tax' => 'rw_bag' | 'rw_group' ) */
$tax   = isset( $args['tax'] ) ? $args['tax'] : 'rw_bag';
$cf    = rw_tax_sections()[ $tax ];
$items = rw_bags_list( $tax );
?>
<div class="rw-wrap rw-lhero-wrap">
<section class="rw-lhero">
  <div class="rw-lhero__txt">
    <h1><?php echo rw_tax_icon( $tax ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $cf['title'] ); ?></span></h1>
    <p class="rw-bag__n"><?php echo esc_html( $cf['intro'] ); ?></p>
    <?php echo wp_kses_post( rw_lh_count_html( count( (array) $items ), $tax === 'rw_bag' ? array( 'حقيبة', 'حقيبتان', 'حقائب', 'حقيبة' ) : array( 'مجموعة', 'مجموعتان', 'مجموعات', 'مجموعة' ) ) ); ?>
  </div>
</section>
</div>
<div class="rw-page"><div class="rw-wrap">
  <?php if ( $tax === 'rw_bag' ) { rw_bags_featured_render(); } /* القسم العلوي المميّز (اختياري) */ ?>
  <?php if ( $items ) : ?>
    <div class="rw-grid" style="--rw-cols:<?php echo (int) rw_setting( 'arc_cols' ); ?>">
      <?php foreach ( $items as $tm ) { get_template_part( 'template-parts/bag-card', null, array( 'term' => $tm ) ); } ?>
    </div>
  <?php else : ?>
    <p class="rw-empty"><?php echo esc_html( $cf['none'] ); ?></p>
  <?php endif; ?>
</div></div>

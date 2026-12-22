<?php
/**
 * ترويسة متدرجة لصفحات المساقات والدقائق العلمية (الإعدادات: المظهر ← تخصيص ← ترويسة الحقائب والمجموعات).
 * التمرير: array( 'title' => , 'sub' => , 'html_sub' => (اختياري، HTML موثوق)، 'count' => HTML العدّاد من rw_lh_count_html، 'icon' => (اختياري) SVG بجانب العنوان مثل rw_cap_icon() )
 */
$a = wp_parse_args( isset( $args ) ? $args : array(), array( 'title' => '', 'sub' => '', 'html_sub' => '', 'count' => '', 'icon' => '' ) );
?>
<div class="rw-wrap rw-lhero-wrap">
<section class="rw-lhero">
  <div class="rw-lhero__txt">
    <h1><?php if ( $a['icon'] !== '' ) { echo $a['icon']; /* SVG موثوق من القالب */ } ?><span><?php echo esc_html( $a['title'] ); ?></span></h1>
    <?php if ( $a['html_sub'] !== '' ) : ?><div class="rw-bag__desc"><?php echo wp_kses_post( $a['html_sub'] ); ?></div>
    <?php elseif ( $a['sub'] !== '' ) : ?><p class="rw-bag__n"><?php echo esc_html( $a['sub'] ); ?></p><?php endif; ?>
    <?php echo wp_kses_post( $a['count'] ); ?>
  </div>
</section>
</div>

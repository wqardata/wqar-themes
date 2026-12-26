</main>
<?php if ( ! rw_elementor_location( 'footer' ) && rwh_bool( 'footer_show', true ) ) :
	if ( rwh_ft_shown() ) : echo rwh_ft_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرّب في inc/footer-row.php
	else :
	$rw_copy   = str_replace( array( '{year}', '{site}' ), array( date_i18n( 'Y' ), get_bloginfo( 'name' ) ), (string) rwh_mod( 'footer_copy', 'جميع الحقوق محفوظة © {year} {site}' ) );
	$rw_layout = rwh_mod( 'footer_layout', 'center' ) === 'classic' ? 'classic' : 'center';
	$rw_social = rwh_bool( 'footer_social', true ) ? rwh_social_html( 'footer', (string) rwh_mod( 'footer_social_style', 'text' ) ) : '';
	$rw_flogo  = rwh_footer_logo();
	$rw_fnav   = has_nav_menu( 'footer' );
?>
<footer class="rw-footer">
  <?php if ( $rw_layout === 'center' ) : ?>
  <div class="rw-wrap rw-footer__in">
    <div class="rw-footer__top">
      <div class="rw-footer__social">
        <?php echo $rw_social; // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <a href="#" data-rw-install hidden>ثبّت التطبيق</a>
      </div>
      <?php if ( $rw_flogo ) : ?><div class="rw-footer__logo"><?php echo $rw_flogo; // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
    </div>
    <div class="rw-footer__info">
      <p><?php echo wp_kses_post( $rw_copy ); ?></p>
      <?php if ( $rw_fnav ) : ?>
        <nav class="rw-footer-nav" aria-label="قائمة الفوتر"><?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1 ) ); ?></nav>
      <?php endif; ?>
    </div>
  </div>
  <?php else : ?>
  <div class="rw-wrap rw-footer__in rw-footer__in--classic">
    <?php if ( $rw_flogo ) : ?><div class="rw-footer__logo"><?php echo $rw_flogo; // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
    <p><?php echo wp_kses_post( $rw_copy ); ?></p>
    <?php if ( $rw_fnav ) : ?>
      <nav class="rw-footer-nav" aria-label="قائمة الفوتر"><?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1 ) ); ?></nav>
    <?php endif; ?>
    <div class="rw-footer__social">
      <?php echo $rw_social; // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <a href="#" data-rw-install hidden>ثبّت التطبيق</a>
    </div>
  </div>
  <?php endif; ?>
</footer>
<?php endif; endif; ?>
<?php wp_footer(); ?>
</body>
</html>

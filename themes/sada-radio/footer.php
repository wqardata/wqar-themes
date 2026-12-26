<?php if (sada_ft_shown()) : echo sada_ft_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرّب في inc/footer-row.php
elseif (get_theme_mod('sada_f_show', true)) : ?>
<footer class="site-footer">
  <div class="wrap">
    <?php if (has_nav_menu('footer')) : ?>
      <nav class="footer-nav" aria-label="قائمة التذييل">
        <?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'depth' => 1, 'fallback_cb' => false]); ?>
      </nav>
    <?php endif; ?>
    <span>
      <?php
      $f = sada_opt('footer');
      echo esc_html($f !== '' ? $f : '© ' . date_i18n('Y') . ' ' . sada_opt('station') . '. كل الحقوق محفوظة.');
      ?>
    </span>
    <?php if (get_theme_mod('sada_f_top_show', true)) :
        $tt = trim((string) get_theme_mod('sada_f_top_text', 'العودة للأعلى ↑')); ?>
      <a href="#top"><?php echo esc_html($tt !== '' ? $tt : 'العودة للأعلى ↑'); ?></a>
    <?php endif; ?>
    <?php if (function_exists('sada_pwa_on') && sada_pwa_on() && get_theme_mod('sada_pwa_link', true)) : ?><a href="#sada-pwa" data-sada-install hidden>ثبّت التطبيق</a><?php endif; ?>
    <?php $fx = trim((string) get_theme_mod('sada_f_extra', '')); if ($fx !== '') : ?>
      <span class="footer-extra"><?php echo esc_html($fx); ?></span>
    <?php endif; ?>
  </div>
</footer>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>

</main>
<?php
if (!get_theme_mod('wqar_footer_show', true)) { wp_footer(); echo '</body></html>'; return; }
if (wqar_ft_shown()) { echo wqar_ft_html(); wp_footer(); echo '</body></html>'; return; } // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرّب في inc/footer-row.php
$l = wqar_links();
$copy = get_theme_mod('wqar_footer_copy', '© {year} {site}. الإصدارات حقوقها محفوظة لأصحابها.');
$copy = str_replace(['{year}', '{site}'], [date('Y'), get_bloginfo('name')], $copy);
?>
<?php $wqar_flayout = get_theme_mod('wqar_footer_layout', 'center') === 'classic' ? 'classic' : 'center';
$wqar_f_social = get_theme_mod('wqar_footer_social', true) ? wqar_social_html('footer', get_theme_mod('wqar_social_footer_style', 'icons')) : '';
$wqar_f_logo   = wqar_logo_img('wqar_footer_logo', 'footer-logo'); ?>
<footer class="site-footer">
	<?php if ($wqar_flayout === 'center') : ?>
	<div class="wrap site-footer__in site-footer__in--center">
		<div class="site-footer__top">
			<div class="site-footer__social"><?php echo $wqar_f_social; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="site-footer__logo"><?php echo $wqar_f_logo; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		</div>
		<div class="site-footer__info">
			<p><?php echo wp_kses_post($copy); ?></p>
			<?php if (has_nav_menu('footer')) : ?>
				<nav class="footer-nav" aria-label="قائمة الفوتر"><?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'depth' => 1]); ?></nav>
			<?php endif; ?>
		</div>
	</div>
	<?php else : ?>
	<div class="wrap site-footer__in">
		<?php echo $wqar_f_logo; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<p><?php echo wp_kses_post($copy); ?></p>
		<?php if (has_nav_menu('footer')) : ?>
			<nav class="footer-nav" aria-label="قائمة الفوتر"><?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'depth' => 1]); ?></nav>
		<?php endif; ?>
		<?php echo $wqar_f_social; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<?php endif; ?>
</footer>
<?php wp_footer(); ?>
</body>
</html>

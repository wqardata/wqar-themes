<?php $wqar_items = wqar_platform_items();
if (get_theme_mod('wqar_pf_show', true) && $wqar_items) :
	$wqar_pt = get_theme_mod('wqar_pf_title', 'منصاتنا'); ?>
<section id="platforms" class="section section--mist section--platforms section--home">
	<div class="wrap">
		<?php if ($wqar_pt !== '') : ?><h2 class="section__title"><?php echo esc_html($wqar_pt); ?></h2><?php endif; ?>
		<div class="platforms platforms--<?php echo esc_attr(get_theme_mod('wqar_pf_style', 'light')); ?> platforms--pos-<?php echo esc_attr(get_theme_mod('wqar_pf_pos', 'right')); ?>">
			<?php foreach ($wqar_items as $wqar_it) : ?>
				<a class="platform" href="<?php echo esc_url($wqar_it['url']); ?>" target="_blank" rel="noopener" data-track="platform" data-item="<?php echo esc_attr($wqar_it['track']); ?>">
					<?php if ($wqar_it['logo'] && wqar_pfc_on('show_logo')) : ?><span class="platform__logo"><?php echo wp_get_attachment_image($wqar_it['logo'], 'medium', false, ['alt' => $wqar_it['name'], 'loading' => 'lazy']); ?></span><?php endif; ?>
					<div class="platform__body">
						<h3><?php echo esc_html($wqar_it['name']); ?></h3>
						<?php if ($wqar_it['desc'] !== '' && wqar_pfc_on('show_desc')) : ?><p><?php echo esc_html($wqar_it['desc']); ?></p><?php endif; ?>
						<?php if ($wqar_it['btn'] !== '' && wqar_pfc_on('show_btn')) : ?><span class="btn btn--sea"><?php echo esc_html($wqar_it['btn']); ?></span><?php endif; ?>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

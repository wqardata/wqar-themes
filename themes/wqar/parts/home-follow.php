<?php if (get_theme_mod('wqar_follow_show', true)) :
	$l = wqar_links(); ?>
<section class="section section--home follow">
	<div class="wrap center">
		<?php $wqar_ft = get_theme_mod('wqar_follow_title', 'يصلك كل إصدار جديد أولًا'); if ($wqar_ft) : ?><h2 class="section__title"><?php echo esc_html($wqar_ft); ?></h2><?php endif; ?>
		<?php if (wqar_home_text('follow_text') !== '') : ?><p class="follow__text"><?php echo esc_html(wqar_home_text('follow_text')); ?></p><?php endif; ?>
		<?php if (get_theme_mod('wqar_social_follow_style', 'icons') === 'buttons') : ?>
			<div class="actions actions--center">
				<?php $wqar_first = true; foreach (wqar_social_items() as $wqar_it) : ?>
					<a class="btn <?php echo $wqar_first ? 'btn--gold' : 'btn--sea'; ?>" href="<?php echo esc_url($wqar_it['url']); ?>"<?php if ($wqar_it['ext'] && get_theme_mod('wqar_sc_newtab', true)) echo ' target="_blank" rel="noopener"'; ?> data-track="follow" data-item="<?php echo esc_attr($wqar_it['track']); ?>"><?php echo esc_html($wqar_it['label']); ?></a>
				<?php $wqar_first = false; endforeach; ?>
			</div>
		<?php else : echo wqar_social_html('follow', get_theme_mod('wqar_social_follow_style', 'icons') === 'both' ? 'both' : 'icons'); endif; ?>
	</div>
</section>
<?php endif; ?>

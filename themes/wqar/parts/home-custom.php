<?php
$wqar_ct = wqar_home_text('cus_title');
$wqar_cx = wqar_home_text('cus_text');
$wqar_cb = wqar_home_text('cus_btn_text');
$wqar_cu = wqar_home_text('cus_btn_url');
if ($wqar_ct === '' && $wqar_cx === '' && !($wqar_cb !== '' && $wqar_cu !== '')) return; ?>
<section class="section section--home section--home-custom">
	<div class="wrap">
		<?php if ($wqar_ct !== '') : ?><h2 class="section__title"><?php echo esc_html($wqar_ct); ?></h2><?php endif; ?>
		<?php if ($wqar_cx !== '') : ?><div class="custom-text"><?php echo wp_kses_post(wpautop($wqar_cx)); ?></div><?php endif; ?>
		<?php if ($wqar_cb !== '' && $wqar_cu !== '') : ?>
			<div class="actions<?php echo wqar_home_text('cus_align') === 'start' ? '' : ' actions--center'; ?>"><a class="btn btn--gold" href="<?php echo esc_url($wqar_cu); ?>"<?php echo wqar_hero_btn_attrs($wqar_cu); ?>><?php echo esc_html($wqar_cb); ?></a></div>
		<?php endif; ?>
	</div>
</section>

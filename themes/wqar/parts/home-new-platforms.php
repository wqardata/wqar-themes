<?php /* بطاقات المنصات داخل الواجهة العلوية (الشكل الجديد) */
$wqar_items = wqar_nh_platforms();
if (!$wqar_items) return;
$wqar_n = count($wqar_items); ?>
<div class="wrap nh-pf" id="platforms" style="--n:<?php echo (int) min(4, $wqar_n); ?>;--m:<?php echo $wqar_n === 4 ? 2 : (int) min(3, $wqar_n); ?>">
	<?php foreach ($wqar_items as $it) : ?>
	<a href="<?php echo esc_url($it['url']); ?>" target="_blank" rel="noopener" data-track="platform" data-item="<?php echo esc_attr($it['track']); ?>">
		<?php if ($it['logo'] && wqar_pfc_on('show_logo')) echo wp_get_attachment_image($it['logo'], 'medium', false, ['alt' => '', 'loading' => 'eager']); ?>
		<span><b><?php echo esc_html($it['name']); ?></b><?php if ($it['desc'] !== '' && wqar_pfc_on('show_desc')) : ?><small><?php echo esc_html($it['desc']); ?></small><?php endif; ?></span>
	</a>
	<?php endforeach; ?>
</div>

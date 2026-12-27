<?php
/* بطاقة تطبيق في الرئيسية الحديثة وصفحة التطبيقات: شاشته (أو شاشات تطبيقات المتجر)، وتحتها شريط واحد فيه الأيقونة والاسم والوصف وزر الفتح.
   تُفتح من الأيقونة والاسم والزر، والباقي للعرض (طلب المالك) */
$it = $args['it'];
$wqar_st = wqar_hm_is_store($it);
$wqar_nm = wqar_launch_name($it);
$wqar_at = ' href="' . esc_url($it['url']) . '" data-track="app" data-item="' . esc_attr($wqar_nm) . '"'; // phpcs:disable WordPress.Security.EscapeOutput
$wqar_ic = wqar_launch_src($it['icon'], 'medium');
$wqar_sh = wqar_launch_src($it['shot'], 'medium_large');
$wqar_bg = $wqar_sh !== '' ? $wqar_sh : ($wqar_st ? wqar_launch_src('seed:s-store') : '');
list($wqar_c, $wqar_dk, $wqar_br) = wqar_hm_tones($it);
/* شاشة بلا صورة: أيقونة التطبيق واسمه */
$wqar_scr = function ($x) {
	$s = wqar_launch_src($x['shot'], 'medium_large');
	if ($s !== '') return '<img src="' . esc_url($s) . '" alt="" loading="lazy">';
	$i = wqar_launch_src($x['icon'], 'medium');
	return '<span class="hm-spl">' . ($i !== '' ? '<img src="' . esc_url($i) . '" alt="" loading="lazy">' : '') . '<b>' . esc_html(wqar_launch_name($x)) . '</b></span>';
}; ?>
<div class="hm-app<?php echo $wqar_st ? ' hm-app--store' : ''; ?>" style="<?php echo isset($args['span']) ? '--w:' . (int) $args['span'] . ';' : ''; ?>--c:<?php echo esc_attr($wqar_c); ?>;--d:<?php echo esc_attr($wqar_dk); ?>;--b:<?php echo esc_attr($wqar_br); ?>">
	<?php if ($wqar_bg !== '') : ?><img class="hm-app__bg" src="<?php echo esc_url($wqar_bg); ?>" alt="" loading="lazy"><?php endif; ?>
	<?php if ($args['fan']) : ?><span class="hm-app__fan hm-app__fan--<?php echo count($args['fan']); ?>" aria-hidden="true"><?php foreach ($args['fan'] as $x) echo '<span>' . $wqar_scr($x) . '</span>'; ?></span>
	<?php else : ?><span class="hm-app__ph" aria-hidden="true"><?php echo $wqar_scr($it); ?></span><?php endif; ?>
	<?php echo wqar_new_badge('apps', (int) $it['added']) . wqar_hm_cap(isset($args['cap']) ? $args['cap'] : ''); ?>
	<div class="hm-bar">
		<?php if ($wqar_ic !== '') : ?><a class="hm-bar__i"<?php echo $wqar_at; ?> tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url($wqar_ic); ?>" alt="" loading="lazy" width="54" height="54"></a><?php endif; ?>
		<span class="hm-bar__t"><b><a<?php echo $wqar_at; ?>><?php echo esc_html($wqar_nm); ?></a></b><?php if ($it['desc'] !== '') : ?><small title="<?php echo esc_attr($it['desc']); ?>"><?php echo esc_html($it['desc']); ?></small><?php endif; ?></span>
		<a class="hm-bar__b"<?php echo $wqar_at; ?> aria-label="<?php echo esc_attr(wqar_hm('open') . ' ' . $wqar_nm); ?>"><?php echo esc_html(wqar_hm('open')); ?></a>
	</div>
</div>

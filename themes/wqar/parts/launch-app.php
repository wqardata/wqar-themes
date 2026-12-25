<?php
/* بطاقة تطبيق (الرئيسية وصفحة التطبيقات). تُفتح من الأيقونة والاسم والزر، والباقي للعرض (طلب المالك) */
$it = $args;
$wqar_nm = wqar_launch_name($it);
$wqar_at = ' href="' . esc_url($it['url']) . '" data-track="app" data-item="' . esc_attr($wqar_nm) . '"'; // phpcs:disable WordPress.Security.EscapeOutput
$wqar_ic = wqar_launch_src($it['icon'], 'medium');
$wqar_sh = wqar_launch_src($it['shot'], 'medium_large'); ?>
<div class="nh-app<?php echo $it['pf'] !== '' && !is_int($it['icon']) ? ' is-logo' : ''; ?>" style="--c:<?php echo esc_attr(wqar_launch_color($it['color'])); ?>">
	<a class="nh-app__i"<?php echo $wqar_at; ?> tabindex="-1" aria-hidden="true"><?php if ($wqar_ic !== '') : ?><img src="<?php echo esc_url($wqar_ic); ?>" alt="" loading="lazy" width="96" height="96"><?php endif; ?></a>
	<span class="nh-app__t"><b><a<?php echo $wqar_at; ?>><?php echo esc_html($wqar_nm); ?></a></b><small><?php echo esc_html($it['desc']); ?></small></span>
	<a class="nh-app__b"<?php echo $wqar_at; ?> aria-label="<?php echo esc_attr(wqar_nh('apps_btn') . ' ' . $wqar_nm); ?>"><?php echo esc_html(wqar_nh('apps_btn')); ?></a>
	<span class="nh-app__p" aria-hidden="true"><?php if ($wqar_sh !== '') : ?><img src="<?php echo esc_url($wqar_sh); ?>" alt="" loading="lazy"><?php else : ?><span class="nh-splash"><?php if ($wqar_ic !== '') : ?><img src="<?php echo esc_url($wqar_ic); ?>" alt="" loading="lazy"><?php endif; ?><b><?php echo esc_html($wqar_nm); ?></b></span><?php endif; ?></span>
	<?php echo wqar_launch_new('apps', $it); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>

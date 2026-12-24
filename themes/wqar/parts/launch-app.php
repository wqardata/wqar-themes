<?php
/* بطاقة تطبيق (الرئيسية وصفحة التطبيقات) */
$it = $args;
$wqar_nm = wqar_launch_name($it);
$wqar_ic = wqar_launch_src($it['icon'], 'medium');
$wqar_sh = wqar_launch_src($it['shot'], 'medium_large'); ?>
<a class="nh-app<?php echo $it['pf'] !== '' && !is_int($it['icon']) ? ' is-logo' : ''; ?>" href="<?php echo esc_url($it['url']); ?>" style="--c:<?php echo esc_attr(wqar_launch_color($it['color'])); ?>" data-track="app" data-item="<?php echo esc_attr($wqar_nm); ?>">
	<span class="nh-app__i"><?php if ($wqar_ic !== '') : ?><img src="<?php echo esc_url($wqar_ic); ?>" alt="" loading="lazy" width="96" height="96"><?php endif; ?></span>
	<span class="nh-app__t"><b><?php echo esc_html($wqar_nm); ?></b><small><?php echo esc_html($it['desc']); ?></small></span>
	<span class="nh-app__b"><?php echo esc_html(wqar_nh('apps_btn')); ?></span>
	<span class="nh-app__p" aria-hidden="true"><?php if ($wqar_sh !== '') : ?><img src="<?php echo esc_url($wqar_sh); ?>" alt="" loading="lazy"><?php else : ?><span class="nh-splash"><?php if ($wqar_ic !== '') : ?><img src="<?php echo esc_url($wqar_ic); ?>" alt="" loading="lazy"><?php endif; ?><b><?php echo esc_html($wqar_nm); ?></b></span><?php endif; ?></span>
	<?php echo wqar_launch_new('apps', $it); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</a>

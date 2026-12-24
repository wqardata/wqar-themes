<?php
/* بطاقة لعبة (الرئيسية وصفحة الألعاب). زر اللعب والشارة للرئيسية وحدها: row يرسله parts/home-new.php */
$it = $args;
$wqar_gi = wqar_launch_src($it['img'], 'medium_large'); ?>
<a class="nh-game" href="<?php echo esc_url($it['url']); ?>"<?php echo $it['ext'] ? '' : ' data-game'; ?> data-type="<?php echo esc_attr($it['desc']); ?>" data-track="game" data-item="<?php echo esc_attr($it['name']); ?>">
	<span class="nh-game__c"><?php if ($wqar_gi !== '') : ?><img src="<?php echo esc_url($wqar_gi); ?>" alt="" loading="lazy" width="640" height="336"><?php else : ?><b><?php echo esc_html($it['name']); ?></b><?php endif; ?></span>
	<span class="nh-game__t"><b><?php echo esc_html($it['name']); ?></b><small><?php echo esc_html($it['desc']); ?></small></span>
	<?php echo wqar_launch_new('games', $it); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php if (!empty($it['row'])) : ?><?php if (!empty($it['top'])) : ?><span class="nh-game__badge"><?php echo esc_html(wqar_nh('games_badge')); ?></span><?php endif; ?><span class="nh-game__b"><?php echo esc_html(wqar_nh('games_btn')); ?></span>
	<?php else : ?><i aria-hidden="true"></i><?php endif; ?>
</a>

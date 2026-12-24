<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1<?php echo wqar_gb_on() ? ', viewport-fit=cover' : ''; ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php wqar_pwa_bar(); wqar_announcement_bar(); ?>
<header class="site-header">
	<div class="wrap site-header__in">
		<div class="brand">
			<?php $logo = wqar_header_logo(); echo $logo; ?>
			<?php if (!$logo || get_theme_mod('wqar_show_name', false)) : ?>
				<a class="brand__name" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(get_bloginfo('name')); ?></a>
			<?php endif; ?>
		</div>
		<?php if (wqar_nh_nav_on()) : ?><button class="nav-search" type="button" data-search-open aria-label="بحث"><?php echo wqar_hero_btn_icon('search'); // phpcs:ignore WordPress.Security.EscapeOutput ?></button><?php endif; ?>
		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="القائمة"><svg class="nav-toggle__icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path class="l1" d="M4 6h16"/><path class="l2" d="M4 12h16"/><path class="l3" d="M4 18h16"/></svg></button>
		<nav id="site-nav" class="site-nav" aria-label="القائمة الرئيسية">
			<?php
			$l = wqar_links();
			if (wqar_nh_nav_on()) {
				echo wqar_nh_nav_html(); // phpcs:ignore WordPress.Security.EscapeOutput
			} elseif (has_nav_menu('primary')) {
				wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'depth' => 1]);
			} else { ?>
				<ul>
					<?php if ($l['releases']) : ?><li><a href="<?php echo esc_url($l['releases']); ?>"<?php echo wqar_hero_btn_attrs($l['releases']); ?>>إصداراتنا</a></li><?php endif; ?>
					<?php if ($l['edu']) : ?><li><a href="<?php echo esc_url($l['edu']); ?>"<?php echo wqar_hero_btn_attrs($l['edu']); ?>><?php echo esc_html(wqar_pf('edu', 'name')); ?></a></li><?php endif; ?>
					<?php if ($l['kids']) : ?><li><a href="<?php echo esc_url($l['kids']); ?>"<?php echo wqar_hero_btn_attrs($l['kids']); ?>><?php echo esc_html(wqar_pf('kids', 'name')); ?></a></li><?php endif; ?>
					<?php if ($l['anasheed']) : ?><li><a href="<?php echo esc_url($l['anasheed']); ?>"<?php echo wqar_hero_btn_attrs($l['anasheed']); ?>><?php echo esc_html(wqar_pf('anasheed', 'name')); ?></a></li><?php endif; ?>
				</ul>
			<?php }
			if (get_theme_mod('wqar_social_header', false)) echo wqar_social_html('header', get_theme_mod('wqar_sc_header_style', 'icons'));
			$cta_url = get_theme_mod('wqar_cta_url', '');
			if (get_theme_mod('wqar_cta_show', false) && $cta_url) : ?>
				<a class="btn btn--gold header-cta" href="<?php echo esc_url($cta_url); ?>"><?php echo esc_html(get_theme_mod('wqar_cta_text', 'حمّل إصداراتنا')); ?></a>
			<?php endif; ?>
		</nav>
	</div>
</header>
<main id="main">

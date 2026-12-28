<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="<?php echo esc_attr(sada_design_color('sada_c_bg')); ?>">
<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
  <div class="wrap nav">
    <a href="<?php echo esc_url(home_url('/')); ?>" class="logo">
      <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
        <img class="logo-img" src="<?php echo esc_url(get_template_directory_uri() . '/logo.png'); ?>" alt=""> <?php echo esc_html(sada_opt('station')); ?>
      <?php endif; ?>
    </a>
    <?php if (sada_rn_page()) echo sada_rn_switch(); // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرّب في inc/modern.php ?>
    <nav class="main-nav" aria-label="القائمة الرئيسية">
      <?php
      wp_nav_menu([
          'theme_location' => 'primary',
          'container'      => false,
          'menu_id'        => 'menu',
          'fallback_cb'    => 'sada_fallback_menu',
          'depth'          => 1,
      ]);
      ?>
    </nav>
    <button type="button" class="menu-btn" id="menuBtn" aria-label="القائمة" aria-controls="menu" aria-expanded="false">☰</button>
  </div>
</header>

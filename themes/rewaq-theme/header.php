<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php rwh_announcement_bar(); ?>
<?php if ( ! rw_elementor_location( 'header' ) ) : ?>
<header class="rw-header">
  <div class="rw-wrap rw-header__in">
    <div class="rw-brand">
      <button class="rw-back-btn" type="button" data-rw-back aria-label="رجوع"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M9.5 5.5 16 12l-6.5 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      <a class="rw-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
        <?php $rw_logo = rwh_header_logo(); echo $rw_logo; // phpcs:ignore WordPress.Security.EscapeOutput
        if ( ! $rw_logo || rwh_bool( 'show_name', false ) ) { echo '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>'; } ?>
      </a>
    </div>
    <?php if ( get_theme_mod( 'rw_search_header_btn', true ) ) : ?>
    <button class="rw-search-btn" type="button" data-search-open aria-label="بحث"><?php echo rw_search_icon(); ?></button>
    <?php endif; ?>
    <?php echo rw_account_button(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <button class="rw-burger" type="button" aria-controls="rw-nav" aria-expanded="false" aria-label="القائمة">
      <svg class="rw-burger__icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path class="l1" d="M4 6h16"/><path class="l2" d="M4 12h16"/><path class="l3" d="M4 18h16"/></svg>
    </button>
    <nav class="rw-nav" id="rw-nav" aria-label="القائمة الرئيسية">
      <?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'fallback_cb' => false, 'depth' => 1 ) ); ?>
      <?php
      if ( rwh_bool( 'social_header', false ) ) { echo rwh_social_html( 'header', (string) rwh_mod( 'social_header_style', 'icons' ) ); } // phpcs:ignore WordPress.Security.EscapeOutput
      $rw_cta_url = trim( (string) rwh_mod( 'cta_url', '' ) );
      if ( rwh_bool( 'cta_show', false ) && $rw_cta_url !== '' ) : ?>
        <a class="rw-btn rw-header-cta" href="<?php echo esc_url( $rw_cta_url ); ?>"><?php echo esc_html( (string) rwh_mod( 'cta_text', 'ابدأ الآن' ) ); ?></a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php endif; ?>
<main id="main">

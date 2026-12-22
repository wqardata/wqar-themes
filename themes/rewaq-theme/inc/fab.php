<?php
/**
 * الأزرار العائمة: التواصل عبر تليجرام + الصعود لأعلى (حلقة تقدّم).
 * الإعدادات: المظهر ← تخصيص ← «الأزرار العائمة».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_tg_url() {
	$u = trim( (string) get_theme_mod( 'rw_tg_url', '' ) );
	if ( $u === '' ) { return ''; }
	if ( $u[0] === '@' ) { $u = 'https://t.me/' . ltrim( $u, '@' ); }
	elseif ( preg_match( '~^(t\.me|telegram\.me)/~i', $u ) ) { $u = 'https://' . $u; }
	return esc_url_raw( $u );
}

add_action( 'wp_footer', function () {
	$tg  = get_theme_mod( 'rw_tg_show', true ) ? rw_tg_url() : '';
	$top = (bool) get_theme_mod( 'rw_totop_show', true );
	if ( $tg === '' && ! $top ) { return; }
	$side = get_theme_mod( 'rw_fab_side', 'end' ) === 'start' ? 'start' : 'end';
	echo '<div class="rw-fab rw-fab--' . esc_attr( $side ) . '">';
	if ( $tg !== '' ) {
		$label = (string) get_theme_mod( 'rw_tg_label', 'تواصل معنا عبر تليجرام' );
		echo '<a class="rw-fab-tg" href="' . esc_url( $tg ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '">'
			. '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.9 4.3 18.6 19.7c-.2 1-.9 1.3-1.7.8l-4.7-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.8 8.7-7.9c.4-.3-.1-.5-.6-.2L6.5 13.4l-4.7-1.5c-1-.3-1-1 .2-1.5L20.4 3.3c.9-.3 1.7.2 1.5 1z"/></svg>'
			. ( $label !== '' ? '<span class="rw-fab-tg__label">' . esc_html( $label ) . '</span>' : '' ) . '</a>';
	}
	if ( $top ) {
		echo '<button type="button" class="rw-to-top" aria-label="الصعود لأعلى الصفحة" hidden>'
			. '<svg class="rw-to-top__ring" viewBox="0 0 48 48" aria-hidden="true"><circle class="rw-to-top__track" cx="24" cy="24" r="21"/><circle class="rw-to-top__bar" cx="24" cy="24" r="21"/></svg>'
			. '<svg class="rw-to-top__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. '</button>';
	}
	echo '</div>';
}, 5 );

add_action( 'wp_enqueue_scripts', function () {
	$side = get_theme_mod( 'rw_fab_side', 'end' ) === 'start' ? 'inset-inline-start' : 'inset-inline-end';
	$css  = '.rw-fab{' . $side . ':20px;}';
	if ( ! get_theme_mod( 'rw_fab_mobile', true ) ) { $css .= '@media (max-width:600px){.rw-fab{display:none !important;}}'; }
	wp_add_inline_style( 'rewaq-style', $css );
}, 20 );

add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'rw_fab', array( 'title' => 'الأزرار العائمة (تليجرام والصعود)', 'priority' => 40 ) );
	$add = function ( $id, $def, $san, $args ) use ( $wp ) {
		$wp->add_setting( $id, array( 'default' => $def, 'sanitize_callback' => $san ) );
		$wp->add_control( $id, array_merge( array( 'section' => 'rw_fab' ), $args ) );
	};
	$bool = function ( $v ) { return (bool) $v; };
	$add( 'rw_tg_show', true, $bool, array( 'type' => 'checkbox', 'label' => 'إظهار زر تليجرام (يظهر عند كتابة الرابط)' ) );
	$add( 'rw_tg_url', '', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'رابط تليجرام (https://t.me/اسم أو @اسم)' ) );
	$add( 'rw_tg_label', 'تواصل معنا عبر تليجرام', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'النص عند المرور على الزر (فارغ = بدون نص)' ) );
	$add( 'rw_totop_show', true, $bool, array( 'type' => 'checkbox', 'label' => 'إظهار زر الصعود لأعلى' ) );
	$add( 'rw_fab_mobile', true, $bool, array( 'type' => 'checkbox', 'label' => 'إظهار الزرين على الجوال' ) );
	$add( 'rw_fab_side', 'end', function ( $v ) { return $v === 'start' ? 'start' : 'end'; }, array( 'type' => 'select', 'label' => 'الجهة', 'choices' => array( 'end' => 'اليسار', 'start' => 'اليمين' ) ) );
} );

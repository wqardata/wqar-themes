<?php
/**
 * ألوان صفحة عرض الفيديو (الدقائق العلمية): المظهر ← تخصيص ← «الدقائق العلمية: ألوان صفحة العرض».
 * منقولة من إعدادات «ألوان صفحات العرض» في قالب وقار. كل لون اختياري: الفارغ = ألوان الموقع العامة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_vc_fields() {
	return array(
		'page_bg'    => 'خلفية الصفحة',
		'player_bg'  => 'خلفية المشغّل',
		'title'      => 'لون العنوان',
		'muted'      => 'لون المشاهدات والتاريخ',
		'btn_bg'     => 'خلفية أزرار الإعجاب والمشاركة والتنزيل',
		'btn_text'   => 'لون نص أزرار الإعجاب والمشاركة والتنزيل',
		'like'       => 'لون الإعجاب (بعد الضغط)',
		'desc_bg'    => 'خلفية صندوق الوصف',
		'panel_bg'   => 'خلفية قائمة الفيديوهات المقترحة',
		'panel_head' => 'خلفية رأس قائمة الفيديوهات المقترحة',
		'accent'     => 'لون التمييز (التمرير على العناوين)',
	);
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'rw_vc_panel', array(
		'title'       => 'الدقائق العلمية: ألوان صفحة العرض',
		'priority'    => 161,
		'description' => 'تحكم في ألوان صفحة عرض الفيديو. اتركها فارغة لاتباع ألوان الموقع العامة. لمعاينة التغييرات افتح أي فيديو ثم اضغط تخصيص.',
	) );
	$wp->add_section( 'rw_vc_video', array( 'title' => 'صفحة عرض الفيديو', 'panel' => 'rw_vc_panel' ) );
	foreach ( rw_vc_fields() as $k => $label ) {
		$id = 'rwvc_video_' . $k;
		$wp->add_setting( $id, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp->add_control( new WP_Customize_Color_Control( $wp, $id, array( 'section' => 'rw_vc_video', 'label' => $label . ' (فارغ = افتراضي)' ) ) );
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( array( 'rw_video', 'rw_audio' ) ) ) return;
	$v = array();
	foreach ( array_keys( rw_vc_fields() ) as $k ) {
		$c = sanitize_hex_color( (string) get_theme_mod( 'rwvc_video_' . $k, '' ) );
		$v[ $k ] = $c ? $c : '';
	}
	$css = '';
	$vars = '';
	if ( $v['muted'] )   $vars .= '--rw-muted:' . $v['muted'] . ';';
	if ( $v['page_bg'] ) $vars .= 'background:' . $v['page_bg'] . ';';
	if ( $vars )         $css .= '.rw-watch{' . $vars . '}';
	if ( $v['player_bg'] ) $css .= '.rw-watch__player{background:' . $v['player_bg'] . ';}';
	if ( $v['title'] )     $css .= '.rw-watch__title,.rw-watch__lead,.rw-panel__title,.rw-item__title{color:' . $v['title'] . ';}';
	if ( $v['btn_bg'] )    $css .= '.rw-act{background:' . $v['btn_bg'] . ';}.rw-act:hover{background:color-mix(in srgb,' . $v['btn_bg'] . ' 88%,#000);}';
	if ( $v['btn_text'] )  $css .= '.rw-act,.rw-act:hover{color:' . $v['btn_text'] . ';}';
	if ( $v['like'] )      $css .= '.rw-act--like.is-on,.rw-act--like.is-on:hover{color:' . $v['like'] . ';background:color-mix(in srgb,' . $v['like'] . ' 14%,#fff);}';
	if ( $v['desc_bg'] )   $css .= '.rw-watch__desc{background:' . $v['desc_bg'] . ';}';
	if ( $v['panel_bg'] )  $css .= '.rw-panel{background:' . $v['panel_bg'] . ';}';
	if ( $v['panel_head'] ) $css .= '.rw-panel__head{background:' . $v['panel_head'] . ';}';
	if ( $v['accent'] )    $css .= '.rw-item:hover .rw-item__title{color:' . $v['accent'] . ';}';
	if ( $css !== '' ) wp_add_inline_style( 'rewaq-style', $css );
}, 45 );

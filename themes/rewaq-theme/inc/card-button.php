<?php
/**
 * زر الدخول في بطاقات المساقات والمجموعات والحقائب («عرض المساق» / «استعرض المجموعة» / «استعرض الحقيبة»).
 * المظهر ← تخصيص ← «زر العرض في البطاقات»: الإظهار والنص والنمط والألوان والاستدارة والحجم والعرض والمحاذاة.
 * أي لون يُترك فارغًا يتبع ألوان الموقع العامة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_cb_defaults() {
	return array(
		'rw_cb_show'        => 1,
		'rw_cb_text_course' => 'عرض المساق',
		'rw_cb_text_group'  => 'استعرض المجموعة',
		'rw_cb_text_bag'    => 'استعرض الحقيبة',
		'rw_cb_style'       => 'line',
		'rw_cb_bg'          => '',
		'rw_cb_text'        => '',
		'rw_cb_border'      => '',
		'rw_cb_hbg'         => '',
		'rw_cb_htext'       => '',
		'rw_cb_radius'      => 999,
		'rw_cb_size'        => 15,
		'rw_cb_weight'      => '700',
		'rw_cb_py'          => 8,
		'rw_cb_px'          => 16,
		'rw_cb_width'       => 'full',
		'rw_cb_align'       => 'center',
		'rw_cb_mobile_full' => 0,
	);
}

function rw_cb( $key ) {
	$d = rw_cb_defaults();
	return get_theme_mod( $key, $d[ $key ] );
}

/** نص الزر حسب نوع البطاقة: course | group | bag */
function rw_cb_label( $type ) {
	$k = 'rw_cb_text_' . ( in_array( $type, array( 'course', 'group', 'bag' ), true ) ? $type : 'course' );
	$d = rw_cb_defaults();
	$v = trim( (string) rw_cb( $k ) );
	return $v !== '' ? $v : $d[ $k ];
}

function rw_cb_visible() {
	return (bool) rw_cb( 'rw_cb_show' );
}

add_action( 'customize_register', function ( $wp_customize ) {
	$d = rw_cb_defaults();
	$wp_customize->add_section( 'rw_cardbtn', array(
		'title'       => 'زر العرض في البطاقات',
		'priority'    => 33,
		'description' => 'الزر الذي يدخل منه الزائر إلى المساق أو المجموعة أو الحقيبة في صفحات المساقات والمجموعات والحقائب (ويظهر كذلك في بطاقات الصفحة الرئيسية). الألوان الفارغة تتبع ألوان الموقع.',
	) );
	$san_bool = function ( $v ) { return $v ? 1 : 0; };
	$san_txt  = function ( $v ) { return sanitize_text_field( $v ); };
	$san_int  = function ( $min, $max ) { return function ( $v ) use ( $min, $max ) { return max( $min, min( $max, (int) $v ) ); }; };
	$san_sel  = function ( $allowed ) { return function ( $v ) use ( $allowed ) { return in_array( (string) $v, $allowed, true ) ? (string) $v : $allowed[0]; }; };
	$san_col  = function ( $v ) { $c = sanitize_hex_color( $v ); return $c ? $c : ''; };

	$add = function ( $key, $label, $type, $san, $extra = array() ) use ( $wp_customize, $d ) {
		$wp_customize->add_setting( $key, array( 'default' => $d[ $key ], 'sanitize_callback' => $san ) );
		if ( $type === 'color' ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $key, array( 'label' => $label, 'section' => 'rw_cardbtn' ) ) );
		} else {
			$wp_customize->add_control( $key, array_merge( array( 'label' => $label, 'section' => 'rw_cardbtn', 'type' => $type ), $extra ) );
		}
	};

	$add( 'rw_cb_show', 'إظهار الزر في البطاقات', 'checkbox', $san_bool );
	$add( 'rw_cb_text_course', 'نص الزر في بطاقة المساق', 'text', $san_txt );
	$add( 'rw_cb_text_group', 'نص الزر في بطاقة المجموعة', 'text', $san_txt );
	$add( 'rw_cb_text_bag', 'نص الزر في بطاقة الحقيبة', 'text', $san_txt );
	$add( 'rw_cb_style', 'نمط الزر', 'select', $san_sel( array( 'line', 'solid' ) ), array( 'choices' => array( 'line' => 'بإطار (شفاف)', 'solid' => 'ممتلئ' ) ) );
	$add( 'rw_cb_bg', 'لون الخلفية', 'color', $san_col );
	$add( 'rw_cb_text', 'لون النص', 'color', $san_col );
	$add( 'rw_cb_border', 'لون الإطار', 'color', $san_col );
	$add( 'rw_cb_hbg', 'لون الخلفية عند التمرير', 'color', $san_col );
	$add( 'rw_cb_htext', 'لون النص عند التمرير', 'color', $san_col );
	$add( 'rw_cb_radius', 'استدارة الزوايا (٠ مربّع — ٩٩٩ كبسولة)', 'number', $san_int( 0, 999 ), array( 'input_attrs' => array( 'min' => 0, 'max' => 999, 'step' => 1 ) ) );
	$add( 'rw_cb_size', 'حجم الخط (بكسل)', 'number', $san_int( 11, 28 ), array( 'input_attrs' => array( 'min' => 11, 'max' => 28, 'step' => 1 ) ) );
	$add( 'rw_cb_weight', 'سماكة الخط', 'select', $san_sel( array( '700', '400', '500', '800' ) ), array( 'choices' => array( '400' => 'عادي', '500' => 'متوسط', '700' => 'عريض', '800' => 'عريض جدًا' ) ) );
	$add( 'rw_cb_py', 'الحشوة العمودية (بكسل)', 'number', $san_int( 0, 40 ), array( 'input_attrs' => array( 'min' => 0, 'max' => 40, 'step' => 1 ) ) );
	$add( 'rw_cb_px', 'الحشوة الأفقية (بكسل)', 'number', $san_int( 0, 80 ), array( 'input_attrs' => array( 'min' => 0, 'max' => 80, 'step' => 1 ) ) );
	$add( 'rw_cb_width', 'عرض الزر', 'select', $san_sel( array( 'full', 'auto' ) ), array( 'choices' => array( 'full' => 'بعرض البطاقة كاملًا', 'auto' => 'بحسب النص' ) ) );
	$add( 'rw_cb_align', 'موضع الزر (عند اختيار «بحسب النص»)', 'select', $san_sel( array( 'center', 'flex-start', 'flex-end' ) ), array( 'choices' => array( 'flex-start' => 'اليمين', 'center' => 'الوسط', 'flex-end' => 'اليسار' ) ) );
	$add( 'rw_cb_mobile_full', 'على الجوال: الزر بعرض البطاقة كاملًا دائمًا', 'checkbox', $san_bool );
} );

add_action( 'wp_head', function () {
	$d   = rw_cb_defaults();
	$b   = '.rw-card a.rw-card__btn';
	$css = '';
	if ( ! rw_cb_visible() ) {
		echo '<style id="rw-cardbtn">' . $b . '{display:none !important}</style>' . "\n";
		return;
	}
	$solid = rw_cb( 'rw_cb_style' ) === 'solid';
	$col   = function ( $k ) { $c = sanitize_hex_color( (string) rw_cb( $k ) ); return $c ? $c : ''; };
	$bg = $col( 'rw_cb_bg' ); $tx = $col( 'rw_cb_text' ); $bd = $col( 'rw_cb_border' ); $hb = $col( 'rw_cb_hbg' ); $ht = $col( 'rw_cb_htext' );

	/* الحالة العادية */
	if ( $solid ) {
		$base = 'background:' . ( $bg ?: 'var(--rw-primary)' ) . ';color:' . ( $tx ?: 'var(--rw-on-primary)' ) . ';border-color:' . ( $bd ?: ( $bg ?: 'var(--rw-primary)' ) );
	} else {
		$base = 'background:' . ( $bg ?: 'transparent' ) . ';color:' . ( $tx ?: 'var(--rw-primary)' ) . ';border-color:' . ( $bd ?: ( $tx ?: 'var(--rw-primary)' ) );
	}
	$base .= ';border-radius:' . (int) rw_cb( 'rw_cb_radius' ) . 'px';
	$base .= ';font-size:' . (int) rw_cb( 'rw_cb_size' ) . 'px';
	$base .= ';font-weight:' . (int) rw_cb( 'rw_cb_weight' );
	$base .= ';padding:' . (int) rw_cb( 'rw_cb_py' ) . 'px ' . (int) rw_cb( 'rw_cb_px' ) . 'px';
	if ( rw_cb( 'rw_cb_width' ) === 'auto' ) {
		$al = in_array( rw_cb( 'rw_cb_align' ), array( 'center', 'flex-start', 'flex-end' ), true ) ? rw_cb( 'rw_cb_align' ) : 'center';
		$base .= ';align-self:' . $al . ';width:auto';
	}
	$css .= $b . '{' . $base . '}';

	/* عند التمرير */
	if ( $solid ) {
		$hover = 'background:' . ( $hb ?: 'var(--rw-primary-dark)' ) . ';color:' . ( $ht ?: ( $tx ?: 'var(--rw-on-primary)' ) ) . ';border-color:' . ( $hb ?: 'var(--rw-primary-dark)' );
	} else {
		$hover = 'background:' . ( $hb ?: ( $tx ?: 'var(--rw-primary)' ) ) . ';color:' . ( $ht ?: 'var(--rw-on-primary)' ) . ';border-color:' . ( $hb ?: ( $bd ?: ( $tx ?: 'var(--rw-primary)' ) ) );
	}
	$css .= $b . ':hover,' . $b . ':focus-visible{' . $hover . '}';

	if ( rw_cb( 'rw_cb_mobile_full' ) ) {
		$css .= '@media (max-width:600px){' . $b . '{align-self:stretch;width:auto}}';
	}
	echo '<style id="rw-cardbtn">' . $css . '</style>' . "\n";
}, 99 );

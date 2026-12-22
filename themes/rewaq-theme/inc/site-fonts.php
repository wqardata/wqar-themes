<?php
/**
 * خطوط الموقع: المظهر ← تخصيص ← «خطوط الموقع».
 * ثلاثة أدوار: خط العناوين (h1–h3 وعناوين الدروس)، خط الواجهة (العناوين الفرعية والأزرار والوسوم)، وخط النص.
 * القيم الافتراضية: Amiri للعناوين، Cairo للواجهة، Tajawal للنص.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** الخطوط المتاحة: الاسم => array( وسم Google Fonts مع الأوزان، فئة الاحتياط ) */
function rw_font_choices() {
	return array(
		'Amiri'                 => array( 'Amiri:wght@400;700', 'serif' ),
		'Noto Naskh Arabic'     => array( 'Noto+Naskh+Arabic:wght@400;500;700', 'serif' ),
		'Scheherazade New'      => array( 'Scheherazade+New:wght@400;700', 'serif' ),
		'Aref Ruqaa'            => array( 'Aref+Ruqaa:wght@400;700', 'serif' ),
		'Cairo'                 => array( 'Cairo:wght@500;600;700;800', 'sans-serif' ),
		'Tajawal'               => array( 'Tajawal:wght@400;500;700;800', 'sans-serif' ),
		'Almarai'               => array( 'Almarai:wght@400;700;800', 'sans-serif' ),
		'IBM Plex Sans Arabic'  => array( 'IBM+Plex+Sans+Arabic:wght@400;500;600;700', 'sans-serif' ),
		'Reem Kufi'             => array( 'Reem+Kufi:wght@400;500;600;700', 'sans-serif' ),
	);
}

function rw_font_roles() {
	return array(
		'rw_font_head' => array( 'خط العناوين الرئيسية (h1–h3، عناوين الدروس والأقسام)', 'Amiri', '--rw-font-head' ),
		'rw_font_ui'   => array( 'خط الواجهة (العناوين الفرعية، الأزرار، الوسوم)', 'Cairo', '--rw-font-ui' ),
		'rw_font_body' => array( 'خط النص (الفقرات والمحتوى)', 'Tajawal', '--rw-font' ),
	);
}

function rw_font_get( $role ) {
	$roles = rw_font_roles();
	$ch    = rw_font_choices();
	$v     = (string) get_theme_mod( $role, $roles[ $role ][1] );
	return isset( $ch[ $v ] ) ? $v : $roles[ $role ][1];
}

function rw_font_stack( $name ) {
	$ch = rw_font_choices();
	$fb = isset( $ch[ $name ] ) ? $ch[ $name ][1] : 'sans-serif';
	return "'" . $name . "','Segoe UI',Tahoma," . $fb;
}

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'rw_fonts', array( 'title' => 'خطوط الموقع', 'priority' => 31 ) );
	$choices = array();
	foreach ( rw_font_choices() as $name => $d ) { $choices[ $name ] = $name; }
	foreach ( rw_font_roles() as $key => $r ) {
		$wp_customize->add_setting( $key, array(
			'default'           => $r[1],
			'sanitize_callback' => function ( $v ) use ( $choices, $r ) { return isset( $choices[ $v ] ) ? $v : $r[1]; },
		) );
		$wp_customize->add_control( $key, array( 'label' => $r[0], 'section' => 'rw_fonts', 'type' => 'select', 'choices' => $choices ) );
	}
} );

/** تحميل الخطوط المختارة فقط (طلب واحد لـ Google Fonts) */
function rw_fonts_enqueue() {
	$ch = rw_font_choices();
	$fam = array();
	foreach ( array_keys( rw_font_roles() ) as $key ) {
		$n = rw_font_get( $key );
		$fam[ $n ] = $ch[ $n ][0];
	}
	if ( ! isset( $fam['Tajawal'] ) ) { $fam['Tajawal'] = $ch['Tajawal'][0]; } /* خط الترويسات */
	wp_enqueue_style( 'rewaq-font', 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $fam ) . '&display=swap', array(), null );
}

/** قيم المتغيّرات تُطبع بعد style.css لتتغلب على الافتراضيات */
add_action( 'wp_head', function () {
	$css = '';
	foreach ( rw_font_roles() as $key => $r ) { $css .= $r[2] . ':' . rw_font_stack( rw_font_get( $key ) ) . ';'; }
	echo '<style id="rw-fonts">:root{' . $css . '}</style>' . "\n";
}, 99 );

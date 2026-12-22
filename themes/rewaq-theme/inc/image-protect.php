<?php
/**
 * حماية صور الموقع: المظهر ← تخصيص ← «حماية الصور».
 * 1) منع الاستخدام المباشر من مواقع أخرى (Hotlink) عبر قواعد .htaccess لمجلد الرفع (خوادم Apache/LiteSpeed).
 * 2) منع القائمة اليمنى والسحب والنقر المطوّل على الصور في الواجهة (للزوار وغير المحررين).
 * ملاحظة: لا توجد حماية مطلقة؛ من يرى الصورة في المتصفح يستطيع التقاطها، وهذه الإجراءات تمنع الاستخدام العابر والنسخ المباشر.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_ip_on( $key ) { return (bool) get_theme_mod( 'rwip_' . $key, true ); }

/* ====== واجهة التخصيص ====== */
add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'rw_imgprot', array( 'title' => 'حماية الصور', 'priority' => 60, 'description' => 'حماية الصور من الاستخدام المباشر ومن النسخ السريع. لا توجد حماية مطلقة للصور المعروضة في المتصفح.' ) );
	$items = array(
		'hotlink' => array( 'منع الاستخدام المباشر للصور من مواقع أخرى (Hotlink)', 'تعمل على خوادم Apache وLiteSpeed عبر ملف .htaccess. على Nginx أضف القاعدة يدويًا (انظر الوصف أدناه).' ),
		'ctx'     => array( 'منع القائمة اليمنى («حفظ الصورة باسم») على الصور', '' ),
		'drag'    => array( 'منع سحب الصور ونسخها بالسحب والإفلات', '' ),
	);
	foreach ( $items as $k => $v ) {
		$wp->add_setting( 'rwip_' . $k, array( 'default' => true, 'sanitize_callback' => function ( $x ) { return (bool) $x; } ) );
		$wp->add_control( 'rwip_' . $k, array( 'section' => 'rw_imgprot', 'type' => 'checkbox', 'label' => $v[0], 'description' => $v[1] ) );
	}
	$wp->add_setting( 'rwip_allow', array( 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp->add_control( 'rwip_allow', array( 'section' => 'rw_imgprot', 'type' => 'textarea', 'label' => 'نطاقات مسموح لها بعرض الصور (اختياري)', 'description' => 'نطاق في كل سطر مثل: example.com. محركات البحث وفيسبوك وإكس وواتساب وتيليجرام مسموحة دائمًا لتظهر المعاينات.' ) );
} );

/* ====== قواعد .htaccess ====== */
function rw_ip_rules() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$host = preg_replace( '/^www\./i', '', (string) $host );
	$allow = array( preg_quote( $host, '/' ), 'wqargroup\.com' ); /* wqargroup.com وجميع نطاقاته الفرعية مسموحة دائمًا */
	foreach ( preg_split( '/\R/', (string) get_theme_mod( 'rwip_allow', '' ) ) as $d ) {
		$d = preg_replace( '/^(https?:\/\/)?(www\.)?/i', '', trim( $d ) );
		$d = preg_replace( '/[^a-z0-9.\-].*$/i', '', $d );
		if ( $d !== '' ) { $allow[] = preg_quote( $d, '/' ); }
	}
	/* «google\.[a-z.]+» لا «google\.» وحدها: النمط يشترط بعدها (/|:|$) مباشرة، فكانت google.com وأمثالها تُحجب خطأً */
	$allow = array_merge( $allow, array( 'google\.[a-z.]+', 'bing\.[a-z.]+', 'yahoo\.[a-z.]+', 'duckduckgo\.[a-z.]+', 'yandex\.[a-z.]+', 'facebook\.[a-z.]+', 'fb\.[a-z.]+', 'instagram\.[a-z.]+', 'twitter\.[a-z.]+', 't\.co', 'x\.com', 'whatsapp\.[a-z.]+', 't\.me', 'telegram\.[a-z.]+', 'linkedin\.[a-z.]+', 'pinterest\.[a-z.]+' ) );
	$re = implode( '|', $allow );
	return array(
		'<IfModule mod_rewrite.c>',
		'RewriteEngine On',
		'RewriteCond %{REQUEST_URI} wp-content/uploads/ [NC]',
		'RewriteCond %{REQUEST_URI} \.(jpe?g|png|gif|webp|avif|svg|bmp|ico)$ [NC]',
		'RewriteCond %{HTTP_REFERER} !^$',
		'RewriteCond %{HTTP_REFERER} !^https?://([^/]+\.)?(' . $re . ')(/|:|$) [NC]',
		'RewriteRule .* - [F,L]',
		'</IfModule>',
	);
}

function rw_ip_sync() {
	if ( ! function_exists( 'insert_with_markers' ) ) { require_once ABSPATH . 'wp-admin/includes/misc.php'; }
	if ( ! function_exists( 'get_home_path' ) ) { require_once ABSPATH . 'wp-admin/includes/file.php'; }
	$file = get_home_path() . '.htaccess';
	if ( ! ( file_exists( $file ) ? wp_is_writable( $file ) : wp_is_writable( dirname( $file ) ) ) ) { return; }
	$server = isset( $_SERVER['SERVER_SOFTWARE'] ) ? strtolower( (string) $_SERVER['SERVER_SOFTWARE'] ) : '';
	if ( $server !== '' && strpos( $server, 'nginx' ) !== false ) { return; }
	insert_with_markers( $file, 'Rewaq Image Protect', rw_ip_on( 'hotlink' ) ? rw_ip_rules() : array() );
}
add_action( 'after_switch_theme', 'rw_ip_sync' );
add_action( 'customize_save_after', 'rw_ip_sync' );
add_action( 'switch_theme', function () {
	if ( ! function_exists( 'insert_with_markers' ) ) { require_once ABSPATH . 'wp-admin/includes/misc.php'; }
	if ( ! function_exists( 'get_home_path' ) ) { require_once ABSPATH . 'wp-admin/includes/file.php'; }
	$file = get_home_path() . '.htaccess';
	if ( file_exists( $file ) && wp_is_writable( $file ) ) { insert_with_markers( $file, 'Rewaq Image Protect', array() ); }
} );

/* ====== حماية الواجهة ====== */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_customize_preview() || current_user_can( 'edit_posts' ) ) { return; }
	$ctx = rw_ip_on( 'ctx' ); $drag = rw_ip_on( 'drag' );
	if ( ! $ctx && ! $drag ) { return; }
	if ( $drag ) {
		wp_add_inline_style( 'rewaq-style', 'img,picture,svg image{-webkit-user-drag:none;user-drag:none;-webkit-touch-callout:none}img{-webkit-user-select:none;user-select:none}' );
	}
	wp_enqueue_script( 'rewaq-imgprot', get_template_directory_uri() . '/assets/imgprot.js', array(), wp_get_theme()->get( 'Version' ), true );
	wp_localize_script( 'rewaq-imgprot', 'RW_IP', array( 'ctx' => $ctx, 'drag' => $drag ) );
} );

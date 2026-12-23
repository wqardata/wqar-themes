<?php
/** خصوصية الموقع: ما لا يحتاجه الزائر لا يُعرض له. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* اسم الموقع بدل حساب الناشر في خلاصة RSS وبطاقة التضمين. كاتب المقالة الذي تكتبه في محررها لا يتأثر. */
add_filter( 'the_author', function ( $name ) { return is_feed() ? get_bloginfo( 'name' ) : $name; }, 20 );
add_filter( 'oembed_response_data', function ( $d ) {
	if ( is_array( $d ) ) { unset( $d['author_name'], $d['author_url'] ); }
	return $d;
}, 20 );

/**
 * ملف index.html فارغ في كل مجلد رفع، فلا يعرض الخادم قائمة ملفاته. الصور نفسها تعمل كالعادة.
 * لا نغيّر .htaccess: سطر لا يقبله الخادم يعطّل كل الصور.
 */
function rw_uploads_guard() {
	$up   = wp_upload_dir( null, false );
	$base = untrailingslashit( $up['basedir'] );
	if ( ! is_dir( $base ) ) { return; }
	$dirs = array_merge( array( $base ), glob( $base . '/*', GLOB_ONLYDIR ) ?: array(), glob( $base . '/*/*', GLOB_ONLYDIR ) ?: array() );
	foreach ( $dirs as $d ) { rw_dir_guard( $d ); }
}
function rw_dir_guard( $d ) {
	if ( ! file_exists( $d . '/index.html' ) && ! file_exists( $d . '/index.php' ) ) { @file_put_contents( $d . '/index.html', '' ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
}
/* مرة كل يوم في الخلفية، وأولها فور تثبيت الإصدار. ومجلد الشهر الجديد عند أول رفع إليه */
add_action( 'rw_uploads_guard_daily', 'rw_uploads_guard' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'rw_uploads_guard_daily' ) ) { wp_schedule_event( time(), 'daily', 'rw_uploads_guard_daily' ); }
} );
add_action( 'switch_theme', function () { wp_clear_scheduled_hook( 'rw_uploads_guard_daily' ); } );
add_filter( 'wp_handle_upload', function ( $f ) {
	if ( ! empty( $f['file'] ) ) { rw_dir_guard( dirname( $f['file'] ) ); }
	return $f;
} );

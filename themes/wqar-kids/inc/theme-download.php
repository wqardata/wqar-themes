<?php
/**
 * تنزيل القالب والنسخ الاحتياطية (اللوحة ← الإدارة ← القالب والنسخ).
 * يحتفظ تلقائيًا بآخر 3 نسخ في المجموع (العاملة واثنتين قبلها) داخل uploads/wqar-kids-backups، للتنزيل أو الرجوع إليها.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** اسم ملفات التنزيل */
function wk_td_download_label() {
	return sanitize_file_name( get_template() ); /* اسم القالب عربي، فاسم المجلد أوضح في التنزيل */
}

/** ملفات القالب المضمَّنة في الحزمة، مع آخر وقت تعديل وإجمالي الحجم (تُستثنى الملفات المخفية وnode_modules وملفات zip) */
function wk_td_scan() {
	$root  = untrailingslashit( get_template_directory() );
	$files = array();
	$last  = 0;
	$size  = 0;
	try {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
		foreach ( $it as $f ) {
			if ( ! $f->isFile() ) { continue; }
			$rel = ltrim( str_replace( '\\', '/', substr( $f->getPathname(), strlen( $root ) ) ), '/' );
			if ( preg_match( '#(^|/)(\.[^/]*|node_modules)(/|$)#', $rel ) || preg_match( '#\.zip$#i', $rel ) ) { continue; }
			$files[ $rel ] = $f->getPathname();
			$last          = max( $last, (int) $f->getMTime() );
			$size         += (int) $f->getSize();
		}
	} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
	}
	ksort( $files );
	return array( 'files' => $files, 'last' => $last, 'size' => $size );
}


/* ====== النسخ الاحتياطية: آخر 3 نسخ ====== */
define( 'WK_TD_KEEP', 3 ); /* العدد كله، والنسخة العاملة منه */

function wk_td_dir() {
	$u = wp_upload_dir( null, false );
	return untrailingslashit( $u['basedir'] ) . '/wqar-kids-backups';
}

/** ينشئ مجلد النسخ ويحميه من الوصول المباشر */
function wk_td_prepare_dir() {
	$dir = wk_td_dir();
	if ( ! is_dir( $dir ) ) { wp_mkdir_p( $dir ); }
	if ( ! is_dir( $dir ) ) { return false; }
	if ( ! file_exists( $dir . '/index.php' ) )  { @file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	if ( ! file_exists( $dir . '/.htaccess' ) )  { @file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n" ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	return $dir;
}

/** بصمة الملفات الحالية: تتغير عند تعديل أي ملف أو إضافته أو حذفه */
function wk_td_signature( $info ) {
	$parts = array();
	foreach ( $info['files'] as $rel => $abs ) { $parts[] = $rel . '|' . (int) @filemtime( $abs ) . '|' . (int) @filesize( $abs ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors
	return md5( implode( "\n", $parts ) );
}

/** يكتب zip للقالب الحالي في المسار المعطى */
function wk_td_build_zip( $info, $dest ) {
	$base = sanitize_file_name( get_template() );
	$zip  = new ZipArchive();
	if ( $zip->open( $dest, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) { return false; }
	foreach ( $info['files'] as $rel => $abs ) { $zip->addFile( $abs, $base . '/' . $rel ); }
	return $zip->close() && wq_zip_ok( $dest, $base );
}

/** قائمة النسخ المحفوظة، الأحدث أولًا: array( array( file, path, time, size, ver ) ) */
function wk_td_backups() {
	$out = array();
	foreach ( (array) glob( wk_td_dir() . '/wkbk-*.zip' ) as $path ) {
		$name = basename( $path );
		$ver  = preg_match( '/^wkbk-\d{8}-\d{6}-([^-]*)-[a-f0-9]{8,32}\.zip$/', $name, $m ) ? $m[1] : '';
		$out[] = array( 'file' => $name, 'path' => $path, 'time' => (int) filemtime( $path ), 'size' => (int) filesize( $path ), 'ver' => $ver );
	}
	usort( $out, function ( $a, $b ) { return $b['time'] === $a['time'] ? strcmp( $b['file'], $a['file'] ) : $b['time'] - $a['time']; } );
	return $out;
}

/** يبقي أحدث WK_TD_KEEP نسخ ويحذف الباقي */
function wk_td_prune() {
	$list = wk_td_backups();
	$active = (string) get_option( 'wk_td_active_file', '' );
	$asked = wq_requested_backup();
	$kept = wk_td_backup_path( $active ) !== '' ? 1 : 0; /* مكان النسخة العاملة محجوز */
	foreach ( $list as $b ) {
		if ( $b['file'] === $active || $b['file'] === $asked ) { continue; }
		if ( $kept < WK_TD_KEEP ) { $kept++; continue; }
		@unlink( $b['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}
}

/** يحفظ نسخة من القالب الحالي إن تغيّرت ملفاته منذ آخر نسخة. يعيد اسم الملف أو '' */
function wk_td_snapshot() {
	if ( ! class_exists( 'ZipArchive' ) ) { return ''; }
	$info = wk_td_scan();
	if ( ! $info['files'] ) { return ''; }
	$sig  = wk_td_signature( $info );
	$act  = (string) get_option( 'wk_td_active_file', '' );
	if ( $sig === (string) get_option( 'wk_td_last_sig', '' ) && $act !== '' && file_exists( wk_td_dir() . '/' . $act ) ) { return ''; }
	/* بعد استعادة: الملفات الحالية هي النسخة المستعادة نفسها، فنسجّل بصمتها بلا نسخة مكررة */
	$res = (string) get_option( 'wk_td_restored', '' );
	if ( $res !== '' && $res === $act && file_exists( wk_td_dir() . '/' . $act ) ) {
		update_option( 'wk_td_last_sig', $sig, false );
		delete_option( 'wk_td_restored' );
		wk_td_prune(); /* الرجوع من نسخة معطّلة يضيف نسخة رابعة قبل أن يعمل هذا الملف */
		return '';
	}
	$dir = wk_td_prepare_dir();
	if ( ! $dir ) { return ''; }
	$ver  = preg_replace( '/[^0-9A-Za-z.]/', '', (string) wp_get_theme( get_template() )->get( 'Version' ) );
	$name = 'wkbk-' . gmdate( 'Ymd-His' ) . '-' . $ver . '-' . bin2hex( random_bytes( 8 ) ) . '.zip'; /* جزء عشوائي يمنع تخمين الاسم إن لم يحجب الخادم المجلد */
	$tmp  = $dir . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip'; /* يأخذ اسمه النهائي بعد اكتماله، فلا تظهر نسخة ناقصة في القائمة */
	if ( ! wk_td_build_zip( $info, $tmp ) || ! @rename( $tmp, $dir . '/' . $name ) ) { @unlink( $tmp ); return ''; }
	update_option( 'wk_td_last_sig', $sig, false );
	update_option( 'wk_td_active_file', $name, false ); delete_option( 'wk_td_restored' );
	wk_td_prune();
	return $name;
}

/* تلقائيًا: عند أي زيارة للوحة التحكم (كل 5 دقائق كحد أقصى)، وعند تبديل القالب، وقبل أي تحديث/رفع قالب فوق الحالي */
add_action( 'admin_init', function () {
	if ( ! current_user_can( 'manage_options' ) || get_transient( 'wk_td_checked' ) ) { return; }
	set_transient( 'wk_td_checked', 1, 5 * MINUTE_IN_SECONDS );
	wk_td_snapshot();
} );
add_action( 'after_switch_theme', 'wk_td_snapshot' );
add_filter( 'upgrader_pre_install', function ( $r, $extra ) {
	if ( is_array( $extra ) && ( ( isset( $extra['type'] ) && $extra['type'] === 'theme' ) || ( isset( $extra['theme'] ) && $extra['theme'] === get_template() ) ) ) { wk_td_snapshot(); }
	return $r;
}, 10, 2 );

function wk_td_backup_path( $file ) {
	$file = basename( (string) $file );
	if ( ! preg_match( '/^wkbk-[\d-]+-[^-]*-[a-f0-9]{8,32}\.zip$/', $file ) ) { return ''; }
	$p = wk_td_dir() . '/' . $file;
	return file_exists( $p ) ? $p : '';
}

add_action( 'admin_post_wk_theme_download', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح لك بهذا الإجراء.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wk_theme_download' );
	if ( ! class_exists( 'ZipArchive' ) ) { wp_die( 'إضافة ZipArchive غير مفعّلة في الخادم.' ); }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 300 ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$info = wk_td_scan();
	if ( ! $info['files'] ) { wp_die( 'لم يُعثر على ملفات القالب.' ); }
	$base = sanitize_file_name( get_template() );
	$ver  = sanitize_file_name( wp_get_theme( get_template() )->get( 'Version' ) );
	$tmp  = wp_tempnam( $base . '.zip' );
	if ( ! $tmp || ! wk_td_build_zip( $info, $tmp ) ) { if ( $tmp ) { @unlink( $tmp ); } wq_back( false, 'تعذّر إنشاء ملف القالب: قد تكون مساحة الاستضافة ممتلئة. أعد المحاولة، فإن تكرر الخطأ فراجع الاستضافة.' ); }
	wq_send_file( $tmp, wk_td_download_label() . ( $ver ? '-v' . $ver : '' ) . '.zip', true );
	wq_back( false, 'تعذّر قراءة ملف القالب بعد إنشائه. أعد المحاولة.' );
} );

add_action( 'admin_post_wk_theme_backup_dl', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح لك بهذا الإجراء.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wk_theme_backup' );
	$p = wk_td_backup_path( isset( $_GET['file'] ) ? wp_unslash( $_GET['file'] ) : '' );
	if ( $p === '' ) { wq_back( false, WQ_BACKUP_GONE ); }
	if ( ! wq_zip_ok( $p ) ) { wq_back( false, 'هذه النسخة المحفوظة تالفة، فلم تُرسل. اختر نسخة أخرى.' ); }
	wq_send_file( $p, wk_td_download_label() . '-' . basename( $p ) );
	wq_back( false, 'تعذّر قراءة النسخة. أعد المحاولة.' );
} );

/** استعادة نسخة: تُفك فوق مجلد القالب (النسخة الحالية محفوظة مسبقًا ضمن الثلاث) */
add_action( 'admin_post_wk_theme_backup_restore', function () {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'install_themes' ) || ! current_user_can( 'update_themes' ) ) { wp_die( 'غير مصرّح لك بهذا الإجراء.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wk_theme_backup' );
	if ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) { wp_die( 'تعديل الملفات معطّل في إعدادات الموقع (DISALLOW_FILE_MODS).' ); }
	$file = isset( $_GET['file'] ) && is_string( $_GET['file'] ) ? basename( wp_unslash( $_GET['file'] ) ) : '';
	$p    = wk_td_backup_path( $file );
	if ( $p === '' ) { wq_back( false, WQ_BACKUP_GONE ); }
	/* نعمل على نسخة من الملف، ثم يُبدَّل المجلد كله دفعة واحدة ويُعاد القديم إن فشل شيء (inc/mu-rescue.php) */
	if ( ! function_exists( 'wqr_install' ) ) { wq_back( false, 'أداة الاستعادة غير جاهزة. حدّث الصفحة وأعد المحاولة.' ); }
	wk_td_snapshot();
	$copy = dirname( $p ) . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip';
	$err  = @copy( $p, $copy ) ? wqr_install( $copy, $file ) : 'تعذّر تجهيز النسخة.';
	@unlink( $copy );
	wq_back( $err === '', $err === '' ? 'تمت استعادة النسخة ' . wqr_current_version() . '. تأكد من الموقع الآن.' : $err );
} );

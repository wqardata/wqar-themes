<?php
/**
 * تحميل القالب من لوحة التحكم: «الإذاعة ◂ القالب والنسخ الاحتياطية».
 * يضغط ملفات القالب الموجودة على الموقع الآن (آخر نسخة تم رفعها) في ملف zip جاهز لإعادة الرفع أو الاحتفاظ بنسخة احتياطية.
 * ويحتفظ تلقائيًا بآخر 3 نسخ (المفعّلة واثنتين قبلها) داخل uploads/sada-theme-backups، للتحميل أو الاستعادة عند حدوث خلل.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** اسم ملفات التنزيل: من اسم القالب الظاهر (Wqar Radio ← wqar-radio)، لا من اسم المجلد.
 *  المجلد داخل الحزمة يبقى باسم مجلد القالب نفسه، فيبقى الرفع «استبدالًا» للقالب الحالي والاستعادة ممكنة. */
function sada_td_download_label() {
	$label = sanitize_title( (string) wp_get_theme( get_template() )->get( 'Name' ) );
	return $label !== '' ? $label : sanitize_file_name( get_template() );
}

/** ملفات القالب المضمَّنة في الحزمة، مع آخر وقت تعديل وإجمالي الحجم (تُستثنى الملفات المخفية وnode_modules وملفات zip) */
function sada_td_scan() {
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
define( 'SADA_TD_KEEP', 3 ); /* العدد كله، والنسخة العاملة منه */

function sada_td_dir() {
	$u = wp_upload_dir( null, false );
	return untrailingslashit( $u['basedir'] ) . '/sada-theme-backups';
}

/** ينشئ مجلد النسخ ويحميه من الوصول المباشر */
function sada_td_prepare_dir() {
	$dir = sada_td_dir();
	if ( ! is_dir( $dir ) ) { wp_mkdir_p( $dir ); }
	if ( ! is_dir( $dir ) ) { return false; }
	if ( ! file_exists( $dir . '/index.php' ) )  { @file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	if ( ! file_exists( $dir . '/.htaccess' ) )  { @file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n" ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	return $dir;
}

/** بصمة الملفات الحالية: تتغير عند تعديل أي ملف أو إضافته أو حذفه */
function sada_td_signature( $info ) {
	$parts = array();
	foreach ( $info['files'] as $rel => $abs ) { $parts[] = $rel . '|' . (int) @filemtime( $abs ) . '|' . (int) @filesize( $abs ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors
	return md5( implode( "\n", $parts ) );
}

/** يكتب zip للقالب الحالي في المسار المعطى */
function sada_td_build_zip( $info, $dest ) {
	$base = sanitize_file_name( get_template() );
	$zip  = new ZipArchive();
	if ( $zip->open( $dest, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) { return false; }
	foreach ( $info['files'] as $rel => $abs ) { $zip->addFile( $abs, $base . '/' . $rel ); }
	return $zip->close() && wq_zip_ok( $dest, $base );
}

/** قائمة النسخ المحفوظة، الأحدث أولًا: array( array( file, path, time, size, ver ) ) */
function sada_td_backups() {
	$out = array();
	foreach ( (array) glob( sada_td_dir() . '/sdbk-*.zip' ) as $path ) {
		$name = basename( $path );
		$ver  = preg_match( '/^sdbk-\d{8}-\d{6}-([^-]*)-[a-f0-9]{8,32}\.zip$/', $name, $m ) ? $m[1] : '';
		$out[] = array( 'file' => $name, 'path' => $path, 'time' => (int) filemtime( $path ), 'size' => (int) filesize( $path ), 'ver' => $ver );
	}
	usort( $out, function ( $a, $b ) { return $b['time'] === $a['time'] ? strcmp( $b['file'], $a['file'] ) : $b['time'] - $a['time']; } );
	return $out;
}

/** يبقي أحدث SADA_TD_KEEP نسخ ويحذف الباقي */
function sada_td_prune() {
	$list = sada_td_backups();
	$active = (string) get_option( 'sada_td_active_file', '' );
	$asked = wq_requested_backup();
	$kept = sada_td_backup_path( $active ) !== '' ? 1 : 0; /* مكان النسخة العاملة محجوز */
	foreach ( $list as $b ) {
		if ( $b['file'] === $active || $b['file'] === $asked ) { continue; }
		if ( $kept < SADA_TD_KEEP ) { $kept++; continue; }
		@unlink( $b['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}
}

/** يحفظ نسخة من القالب الحالي إن تغيّرت ملفاته منذ آخر نسخة. يعيد اسم الملف أو '' */
function sada_td_snapshot() {
	if ( ! class_exists( 'ZipArchive' ) ) { return ''; }
	$info = sada_td_scan();
	if ( ! $info['files'] ) { return ''; }
	$sig  = sada_td_signature( $info );
	$act  = (string) get_option( 'sada_td_active_file', '' );
	/* بعد استعادة: الملفات الحالية هي النسخة المستعادة نفسها، فنسجّل بصمتها بلا نسخة مكررة */
	$res = (string) get_option( 'sada_td_restored', '' );
	if ( $res !== '' && $res === $act && file_exists( sada_td_dir() . '/' . $act ) ) {
		update_option( 'sada_td_last_sig', $sig, false );
		delete_option( 'sada_td_restored' );
		sada_td_prune(); /* الرجوع من نسخة معطّلة يضيف نسخة رابعة قبل أن يعمل هذا الملف */
		return '';
	}
	if ( $sig === (string) get_option( 'sada_td_last_sig', '' ) && $act !== '' && file_exists( sada_td_dir() . '/' . $act ) ) { return ''; }
	$dir = sada_td_prepare_dir();
	if ( ! $dir ) { return ''; }
	$ver  = preg_replace( '/[^0-9A-Za-z.]/', '', (string) wp_get_theme( get_template() )->get( 'Version' ) );
	$name = 'sdbk-' . gmdate( 'Ymd-His' ) . '-' . $ver . '-' . bin2hex( random_bytes( 8 ) ) . '.zip'; /* جزء عشوائي يمنع تخمين الاسم إن لم يحجب الخادم المجلد */
	$tmp  = $dir . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip'; /* يأخذ اسمه النهائي بعد اكتماله، فلا تظهر نسخة ناقصة في القائمة */
	if ( ! sada_td_build_zip( $info, $tmp ) || ! @rename( $tmp, $dir . '/' . $name ) ) { @unlink( $tmp ); return ''; }
	update_option( 'sada_td_last_sig', $sig, false );
	update_option( 'sada_td_active_file', $name, false ); delete_option( 'sada_td_restored' );
	sada_td_prune();
	return $name;
}

/* تلقائيًا: عند أي زيارة للوحة التحكم (كل 5 دقائق كحد أقصى)، وعند تبديل القالب، وقبل أي تحديث/رفع قالب فوق الحالي */
add_action( 'admin_init', function () {
	if ( ! current_user_can( 'manage_options' ) || get_transient( 'sada_td_checked' ) ) { return; }
	set_transient( 'sada_td_checked', 1, 5 * MINUTE_IN_SECONDS );
	sada_td_snapshot();
} );
add_action( 'after_switch_theme', 'sada_td_snapshot' );
add_filter( 'upgrader_pre_install', function ( $r, $extra ) {
	if ( is_array( $extra ) && ( ( isset( $extra['type'] ) && $extra['type'] === 'theme' ) || ( isset( $extra['theme'] ) && $extra['theme'] === get_template() ) ) ) { sada_td_snapshot(); }
	return $r;
}, 10, 2 );

function sada_td_backup_path( $file ) {
	$file = basename( (string) $file );
	if ( ! preg_match( '/^sdbk-[\d-]+-[^-]*-[a-f0-9]{8,32}\.zip$/', $file ) ) { return ''; }
	$p = sada_td_dir() . '/' . $file;
	return file_exists( $p ) ? $p : '';
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'sada-home', 'تحميل القالب والنسخ الاحتياطية', 'القالب والنسخ الاحتياطية', 'manage_options', 'sada-theme-download', 'sada_td_page' );
}, 30 );

function sada_td_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$th   = wp_get_theme( get_template() );
	$info = sada_td_scan();
	$url  = wp_nonce_url( admin_url( 'admin-post.php?action=sada_theme_download' ), 'sada_theme_download' );
	$zip  = class_exists( 'ZipArchive' );
	if ( $zip ) { sada_td_snapshot(); }
	$baks   = sada_td_backups();
	$active = (string) get_option( 'sada_td_active_file', '' );
	?>
	<div class="wrap" dir="rtl">
		<h1>القالب والنسخ الاحتياطية</h1>
		<?php wq_flash_html(); wq_update_button(); wq_update_box(); wq_cards(); ?>
		<h2>تحميل القالب</h2>
		<p>حمّل نسخة من القالب كما هي مرفوعة على الموقع الآن، بآخر تحديث تم رفعه، في ملف zip جاهز لإعادة الرفع أو للاحتفاظ بنسخة احتياطية.</p>
		<table class="widefat striped" style="max-width:520px">
			<tbody>
				<tr><th style="width:170px">اسم القالب</th><td><?php echo esc_html( $th->get( 'Name' ) ); ?></td></tr>
				<tr><th>رقم الإصدار</th><td><?php echo esc_html( $th->get( 'Version' ) ); ?></td></tr>
				<tr><th>آخر تحديث للملفات</th><td><?php echo $info['last'] ? esc_html( wp_date( 'Y/m/d - H:i', $info['last'] ) ) : '—'; ?></td></tr>
				<tr><th>عدد الملفات</th><td><?php echo esc_html( number_format_i18n( count( $info['files'] ) ) ); ?></td></tr>
				<tr><th>الحجم قبل الضغط</th><td><?php echo esc_html( size_format( $info['size'] ) ); ?></td></tr>
			</tbody>
		</table>
		<p style="margin-top:18px">
			<?php if ( $zip && $info['files'] ) : ?>
				<a class="button button-primary button-hero" href="<?php echo esc_url( $url ); ?>">تحميل القالب (zip)</a>
			<?php else : ?>
				<span class="notice notice-error inline" style="display:inline-block;padding:8px 12px">إضافة ZipArchive غير مفعّلة في خادم PHP، فيتعذّر إنشاء ملف الضغط. تواصل مع مزوّد الاستضافة لتفعيلها.</span>
			<?php endif; ?>
		</p>

		<hr style="margin:28px 0">
		<h2>آخر <?php echo (int) SADA_TD_KEEP; ?> نسخ محفوظة</h2>
		<p>يحتفظ الموقع تلقائيًا بنسخة من القالب المفعّل والنسخ التي قبله، وتتجدد عند أي تعديل في ملفات القالب. إن حدث خلل بعد رفع تحديث، حمّل نسخة سابقة أو استعدها مباشرة.</p>
		<?php if ( $baks ) : ?>
		<table class="widefat striped" style="max-width:760px">
			<thead><tr><th>الحالة</th><th>الإصدار</th><th>تاريخ الحفظ</th><th>الحجم</th><th>إجراءات</th></tr></thead>
			<tbody>
			<?php foreach ( $baks as $b ) :
				$dl = wp_nonce_url( admin_url( 'admin-post.php?action=sada_theme_backup_dl&file=' . rawurlencode( $b['file'] ) ), 'sada_theme_backup' );
				$rs = wp_nonce_url( admin_url( 'admin-post.php?action=sada_theme_backup_restore&file=' . rawurlencode( $b['file'] ) ), 'sada_theme_backup' );
				$is = ( $b['file'] === $active ); ?>
			<tr>
				<td><?php echo $is ? '<strong>الحالية (المفعّلة)</strong>' : 'سابقة'; ?></td>
				<td><?php echo esc_html( $b['ver'] !== '' ? $b['ver'] : '—' ); ?></td>
				<td><?php echo esc_html( wp_date( 'Y/m/d - H:i', $b['time'] ) ); ?></td>
				<td><?php echo esc_html( size_format( $b['size'] ) ); ?></td>
				<td>
					<a class="button" href="<?php echo esc_url( $dl ); ?>">تحميل</a>
					<?php if ( ! $is ) : ?><a class="button" href="<?php echo esc_url( $rs ); ?>" onclick="return confirm('استعادة هذه النسخة؟ ستُستبدل ملفات القالب الحالية بها.');">استعادة</a><?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">مكان الحفظ على الخادم: <code>wp-content/uploads/sada-theme-backups</code> — يمكنك جلب الملفات منه عبر FTP إن تعذّر الدخول للوحة التحكم.</p>
		<?php else : ?>
		<p>لا توجد نسخ محفوظة بعد.</p>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_sada_theme_download', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح لك بهذا الإجراء.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sada_theme_download' );
	if ( ! class_exists( 'ZipArchive' ) ) { wp_die( 'إضافة ZipArchive غير مفعّلة في الخادم.' ); }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 300 ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$info = sada_td_scan();
	if ( ! $info['files'] ) { wp_die( 'لم يُعثر على ملفات القالب.' ); }
	$base = sanitize_file_name( get_template() );
	$ver  = sanitize_file_name( wp_get_theme( get_template() )->get( 'Version' ) );
	$tmp  = wp_tempnam( $base . '.zip' );
	if ( ! $tmp || ! sada_td_build_zip( $info, $tmp ) ) { if ( $tmp ) { @unlink( $tmp ); } wq_back( false, 'تعذّر إنشاء ملف القالب: قد تكون مساحة الاستضافة ممتلئة. أعد المحاولة، فإن تكرر الخطأ فراجع الاستضافة.' ); }
	wq_send_file( $tmp, sada_td_download_label() . ( $ver ? '-v' . $ver : '' ) . '.zip', true );
	wq_back( false, 'تعذّر قراءة ملف القالب بعد إنشائه. أعد المحاولة.' );
} );

add_action( 'admin_post_sada_theme_backup_dl', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح لك بهذا الإجراء.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sada_theme_backup' );
	$p = sada_td_backup_path( isset( $_GET['file'] ) ? wp_unslash( $_GET['file'] ) : '' );
	if ( $p === '' ) { wq_back( false, WQ_BACKUP_GONE ); }
	if ( ! wq_zip_ok( $p ) ) { wq_back( false, 'هذه النسخة المحفوظة تالفة، فلم تُرسل. اختر نسخة أخرى.' ); }
	wq_send_file( $p, sada_td_download_label() . '-' . basename( $p ) );
	wq_back( false, 'تعذّر قراءة النسخة. أعد المحاولة.' );
} );

/** استعادة نسخة: تُفك فوق مجلد القالب (النسخة الحالية محفوظة مسبقًا ضمن الثلاث) */
add_action( 'admin_post_sada_theme_backup_restore', function () {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'install_themes' ) || ! current_user_can( 'update_themes' ) ) { wp_die( 'غير مصرّح لك بهذا الإجراء.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sada_theme_backup' );
	if ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) { wp_die( 'تعديل الملفات معطّل في إعدادات الموقع (DISALLOW_FILE_MODS).' ); }
	$file = isset( $_GET['file'] ) && is_string( $_GET['file'] ) ? basename( wp_unslash( $_GET['file'] ) ) : '';
	$p    = sada_td_backup_path( $file );
	if ( $p === '' ) { wq_back( false, WQ_BACKUP_GONE ); }
	/* نعمل على نسخة من الملف، ثم يُبدَّل المجلد كله دفعة واحدة ويُعاد القديم إن فشل شيء (inc/mu-rescue.php) */
	if ( ! function_exists( 'wqr_install' ) ) { wq_back( false, 'أداة الاستعادة غير جاهزة. حدّث الصفحة وأعد المحاولة.' ); }
	sada_td_snapshot();
	$copy = dirname( $p ) . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip';
	$err  = @copy( $p, $copy ) ? wqr_install( $copy, $file ) : 'تعذّر تجهيز النسخة.';
	@unlink( $copy );
	wq_back( $err === '', $err === '' ? 'تمت استعادة النسخة ' . wqr_current_version() . '. تأكد من الموقع الآن.' : $err );
} );

<?php
/**
 * لوحة الموقع: صفحة «القالب» — النسخة العاملة وتنزيلها، ورفع نسخة جديدة، والتبديل بين النسخ المحفوظة.
 *
 * تعمل فوق نظام النسخ الاحتياطية الموجود في القالب (inc/theme-download.php): النسخ نفسها وأماكنها وتنظيفها،
 * فلا يتغير شيء لمن يستعمل صفحة «الإذاعة ← القالب والنسخ». الرفع والتبديل:
 *   - للمدير الذي يملك تثبيت القوالب وتحديثها، ولا يعملان إن كان DISALLOW_FILE_MODS مفعّلًا.
 *   - يُتحقق من الملف قبل أي تغيير: مجلد واحد، لا مسارات خارجه، وstyle.css لهذا القالب نفسه وfunctions.php.
 *   - تُحفظ النسخة الحالية أولًا، ثم يُبدَّل المجلد كله دفعة واحدة، ويُعاد القديم إن فشل شيء.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function sdp_theme_cfg() {
	return array(
		'td'       => 'sada-radio',
		'name'     => 'إذاعة وقار',
		'backups'  => 'sada_td_backups',
		'snapshot' => 'sada_td_snapshot',
		'path'     => 'sada_td_backup_path',
		'active'   => 'sada_td_active_file',
		'restored' => 'sada_td_restored',
		'dl'       => array( 'sada_theme_download', 'sada_theme_download' ),
		'bdl'      => array( 'sada_theme_backup_dl', 'sada_theme_backup' ),
	);
}

function sdp_theme_can_install() {
	return sdp_can() && current_user_can( 'manage_options' ) && current_user_can( 'install_themes' ) && current_user_can( 'update_themes' ) && ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
}

function sdp_theme_rrmdir( $d ) {
	if ( ! is_dir( $d ) ) { return; }
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $it as $f ) { $f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() ); }
	@rmdir( $d );
}

/** يثبّت نسخة من ملف مضغوط فوق القالب الحالي. يعيد رسالة خطأ أو ''. */
function sdp_theme_install( $zipPath, $restored = '' ) {
	$cfg = sdp_theme_cfg();
	if ( ! class_exists( 'ZipArchive' ) ) { return 'الخادم لا يدعم ZipArchive، فلا يمكن التثبيت من هنا.'; }
	$z = new ZipArchive();
	if ( $z->open( $zipPath ) !== true ) { return 'الملف ليس ملفًا مضغوطًا صالحًا.'; }
	if ( $z->numFiles < 2 || $z->numFiles > 5000 ) { $z->close(); return 'محتوى الملف غير متوقع.'; }
	/* مجلد واحد في أعلى الملف، وكل شيء داخله، بلا مسارات تخرج منه */
	$top = '';
	for ( $i = 0; $i < $z->numFiles; $i++ ) {
		$n = (string) $z->getNameIndex( $i );
		if ( $n === '' || strpos( $n, '..' ) !== false || $n[0] === '/' || strpos( $n, '\\' ) !== false || strpos( $n, ':' ) !== false ) { $z->close(); return 'محتوى الملف غير متوقع، فلم نغيّر شيئًا.'; }
		$first = strstr( $n, '/', true );
		if ( $first === false || $first === '' ) { $z->close(); return 'يجب أن يكون كل شيء داخل مجلد القالب في الملف.'; }
		if ( $top === '' ) { $top = $first; }
		if ( $first !== $top ) { $z->close(); return 'الملف يحتوي أكثر من مجلد؛ ارفع ملف القالب كما أُرسل لك.'; }
	}
	$css = $z->getFromName( $top . '/style.css' );
	if ( $css === false || ! preg_match( '/^\s*Text Domain:\s*' . preg_quote( $cfg['td'], '/' ) . '\s*$/mi', (string) $css ) || $z->locateName( $top . '/functions.php' ) === false ) {
		$z->close();
		return 'هذا ليس ملف قالب «' . $cfg['name'] . '».';
	}
	/* حفظ النسخة الحالية أولًا (نظام النسخ في القالب: لا يكرر نسخة لم تتغير) */
	if ( is_callable( $cfg['snapshot'] ) ) { call_user_func( $cfg['snapshot'] ); }
	if ( ! sdp_theme_backup_ok() ) { $z->close(); return 'تعذّر حفظ نسخة احتياطية من القالب الحالي (مساحة أو صلاحيات مجلد الرفع)، فلم يُستبدل شيء.'; }
	$tmp = trailingslashit( WP_CONTENT_DIR ) . 'upgrade/sdpt-' . bin2hex( random_bytes( 6 ) );
	wp_mkdir_p( $tmp );
	$ok = $z->extractTo( $tmp );
	$z->close();
	if ( ! $ok || ! is_file( $tmp . '/' . $top . '/style.css' ) ) { sdp_theme_rrmdir( $tmp ); return 'تعذّر فك الملف.'; }
	$cur = untrailingslashit( get_template_directory() );
	$old = $tmp . '/__old';
	if ( ! @rename( $cur, $old ) ) { sdp_theme_rrmdir( $tmp ); return 'تعذّر استبدال مجلد القالب (صلاحيات الملفات في الاستضافة).'; }
	if ( ! @rename( $tmp . '/' . $top, $cur ) ) { @rename( $old, $cur ); sdp_theme_rrmdir( $tmp ); return 'تعذّر تثبيت النسخة؛ أُعيدت النسخة السابقة كما كانت.'; }
	sdp_theme_rrmdir( $tmp );
	clearstatcache();
	if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); }
	if ( $restored !== '' ) { update_option( $cfg['active'], $restored, false ); update_option( $cfg['restored'], $restored, false ); }
	else { delete_option( $cfg['restored'] ); }
	return '';
}

function sdp_theme_version_of( $dir ) {
	$f = $dir . '/style.css';
	return is_file( $f ) && preg_match( '/^\s*Version:\s*([0-9][0-9A-Za-z.\-]*)/mi', (string) file_get_contents( $f ), $m ) ? $m[1] : '?';
}

/* ---------- الإجراءات ---------- */
function sdp_theme_back( $msg, $ok ) {
	sdp_flash( array( $ok ? 'ok' : 'error', $msg ) );
	wp_safe_redirect( sdp_url( 'theme' ) );
	exit;
}
add_action( 'admin_post_sdp_theme_upload', function () {
	if ( ! sdp_theme_can_install() ) { wp_die( 'غير مصرّح، أو أن تعديل الملفات معطّل على هذا الموقع.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sdp_theme_upload' );
	$f = isset( $_FILES['theme_zip'] ) && is_array( $_FILES['theme_zip'] ) ? $_FILES['theme_zip'] : null;
	if ( ! $f || ! empty( $f['error'] ) || empty( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) { sdp_theme_back( 'لم يُرفع الملف. تأكد من اختياره ومن حد الرفع في استضافتك.', false ); }
	if ( ! preg_match( '/\.zip$/i', (string) $f['name'] ) ) { sdp_theme_back( 'اختر ملفًا بامتداد ‎.zip.', false ); }
	$before = sdp_theme_version_of( untrailingslashit( get_template_directory() ) );
	$err = sdp_theme_install( $f['tmp_name'] );
	if ( $err ) { sdp_theme_back( $err, false ); }
	sdp_theme_back( 'ثُبّتت النسخة ' . sdp_theme_version_of( untrailingslashit( get_template_directory() ) ) . ' بدل ' . $before . '، وحُفظت السابقة.', true );
} );
add_action( 'admin_post_sdp_theme_switch', function () {
	if ( ! sdp_theme_can_install() ) { wp_die( 'غير مصرّح، أو أن تعديل الملفات معطّل على هذا الموقع.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sdp_theme_switch' );
	$cfg  = sdp_theme_cfg();
	$name = isset( $_POST['file'] ) ? basename( (string) wp_unslash( $_POST['file'] ) ) : '';
	$path = is_callable( $cfg['path'] ) ? (string) call_user_func( $cfg['path'], $name ) : '';
	if ( $path === '' ) { sdp_theme_back( WQ_BACKUP_GONE, false ); }
	/* نعمل على نسخة من الملف: حفظ النسخة الحالية وتنظيف القديم لا يمسّانه */
	$copy = dirname( $path ) . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip';
	if ( ! @copy( $path, $copy ) ) { sdp_theme_back( 'تعذّر تجهيز النسخة.', false ); }
	$err = sdp_theme_install( $copy, $name );
	@unlink( $copy );
	if ( $err ) { sdp_theme_back( $err, false ); }
	sdp_theme_back( 'بُدّل القالب إلى النسخة ' . sdp_theme_version_of( untrailingslashit( get_template_directory() ) ) . '.', true );
} );

/* ---------- الصفحة ---------- */
function sdp_theme_page() {
	$cfg = sdp_theme_cfg();
	if ( is_callable( $cfg['snapshot'] ) ) { call_user_func( $cfg['snapshot'] ); } /* النسخة العاملة محفوظة دائمًا في القائمة */
	$dir   = untrailingslashit( get_template_directory() );
	$ver   = sdp_theme_version_of( $dir );
	$when  = (int) @filemtime( $dir . '/style.css' );
	$can   = sdp_theme_can_install();
	$list  = is_callable( $cfg['backups'] ) ? (array) call_user_func( $cfg['backups'] ) : array();
	$act   = (string) get_option( $cfg['active'], '' );
	$dl    = wp_nonce_url( admin_url( 'admin-post.php?action=' . $cfg['dl'][0] ), $cfg['dl'][1] );

	wq_flash_html();
	echo '<section class="sdp-card sdp-ver">';
	echo '<div class="sdp-ver__now"><p class="sdp-ver__lbl">النسخة العاملة الآن</p><p class="sdp-ver__n" dir="ltr">' . esc_html( $ver ) . '</p>';
	echo '<p class="sdp-desc">قالب «' . esc_html( $cfg['name'] ) . '»' . ( $when ? ' · ثُبّتت ' . esc_html( wp_date( 'j F Y، H:i', $when ) ) : '' ) . '</p></div>';
	echo '<div style="display:flex;flex-wrap:wrap;gap:10px">';
	wq_update_button( 'sdp-btn sdp-btn--gold' );
	echo '<a class="sdp-btn sdp-btn--primary" href="' . esc_url( $dl ) . '"><span class="dashicons dashicons-download"></span> تنزيل هذه النسخة</a></div>';
	wq_update_box();
	echo '</section>';

	echo '<section class="sdp-card"><header class="sdp-card__head"><h2>رفع نسخة جديدة</h2>';
	if ( ! $can ) {
		echo '<p>تعديل ملفات القالب غير متاح هنا: إما أن حسابك لا يملك تثبيت القوالب، أو أن <code dir="ltr">DISALLOW_FILE_MODS</code> مفعّل في wp-config.php. حدّث القالب من مدير الملفات في الاستضافة.</p></header></section>';
	} else {
		echo '<p>ملف القالب (‎.zip) الذي يصلك. يُتحقق منه قبل التثبيت، وتُحفظ النسخة الحالية تلقائيًا فتستطيع الرجوع إليها.</p></header>';
		echo '<form class="sdp-upload" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-sdp-upload>';
		echo '<input type="hidden" name="action" value="sdp_theme_upload">';
		wp_nonce_field( 'sdp_theme_upload', '_wpnonce', false );
		echo '<label class="sdp-drop"><input type="file" name="theme_zip" accept=".zip,application/zip" required><span class="dashicons dashicons-upload"></span><b data-sdp-fname>اختر ملف القالب أو اسحبه إلى هنا</b><small>حد الرفع في استضافتك: ' . esc_html( size_format( wp_max_upload_size() ) ) . '</small></label>';
		echo '<button type="submit" class="sdp-btn sdp-btn--gold" data-sdp-confirm="تثبيت النسخة المرفوعة بدل النسخة ' . esc_attr( $ver ) . '؟ تُحفظ الحالية أولًا.">رفع وتثبيت</button></form>';
		echo '</section>';
	}

	echo '<section class="sdp-card"><header class="sdp-card__head"><h2>النسخ المحفوظة</h2><p>يحفظ القالب تلقائيًا النسخة العاملة وآخر النسخ قبلها. التبديل يحفظ الحالية أولًا.</p></header>';
	if ( ! $list ) { echo '<p class="sdp-desc">لا توجد نسخ محفوظة بعد.</p>'; }
	echo '<div class="sdp-vers">';
	foreach ( $list as $b ) {
		$is  = $b['file'] === $act;
		$bdl = wp_nonce_url( admin_url( 'admin-post.php?action=' . $cfg['bdl'][0] . '&file=' . rawurlencode( $b['file'] ) ), $cfg['bdl'][1] );
		echo '<div class="sdp-vrow' . ( $is ? ' is-cur' : '' ) . '"><span class="sdp-vrow__n" dir="ltr">' . esc_html( $b['ver'] !== '' ? $b['ver'] : '?' ) . '</span>';
		echo '<span class="sdp-vrow__d">' . esc_html( wp_date( 'j F Y، H:i', (int) $b['time'] ) ) . ' · ' . esc_html( size_format( (int) $b['size'] ) ) . '</span>';
		if ( $is ) { echo '<span class="sdp-badge">العاملة الآن</span>'; }
		echo '<span class="sdp-gap"></span><a class="sdp-btn sdp-btn--ghost" href="' . esc_url( $bdl ) . '"><span class="dashicons dashicons-download"></span> تنزيل</a>';
		if ( $can && ! $is ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sdp_theme_switch"><input type="hidden" name="file" value="' . esc_attr( $b['file'] ) . '">';
			wp_nonce_field( 'sdp_theme_switch', '_wpnonce', false );
			echo '<button type="submit" class="sdp-btn" data-sdp-confirm="' . esc_attr( 'التبديل إلى النسخة ' . $b['ver'] . '؟ تُحفظ الحالية أولًا.' ) . '">التبديل إليها</button></form>';
		}
		echo '</div>';
	}
	echo '</div></section>';
	wq_cards();
}

/* هل في القائمة نسخة مطابقة لملفات القالب الحالية؟ (شرط قبل استبدال المجلد) */
function sdp_theme_backup_ok() {
	$act = (string) get_option( 'sada_td_active_file', '' );
	if ( $act === '' || ! file_exists( sada_td_dir() . '/' . $act ) ) { return false; }
	return (string) get_option( 'sada_td_last_sig', '' ) === (string) sada_td_signature( sada_td_scan() );
}

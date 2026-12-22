<?php
/**
 * Plugin Name: WQ_NAME — إنقاذ القالب
 * Description: صفحة مستقلة (موقعك/?wqar-recover=1) للرجوع إلى نسخة سابقة من القالب إن تعطّل الموقع، وشاشة عطل: المدير يرى السبب وزر الرجوع، والزائر رسالة صيانة فقط. ينسخها القالب تلقائيًا ويحذفها عند تبديله؛ لا تعدّلها يدويًا.
 * Version: WQ_FILE_VERSION
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function wqr_cfg( $k ) { static $c = null; if ( $c === null ) { $c = array( 'WQ_CFG' => 1 ); } return isset( $c[ $k ] ) ? $c[ $k ] : ''; }

/* ───────── أدوات ───────── */
function wqr_slug() { return sanitize_file_name( (string) get_option( 'template' ) ); }
function wqr_theme_dir() { return trailingslashit( get_theme_root() ) . wqr_slug(); }
function wqr_name_re() { return '/^' . wqr_cfg( 'prefix' ) . '-(\d{8})-(\d{6})-([0-9A-Za-z.]*)-[a-f0-9]{8,32}\.zip$/'; }
/* مجلد النسخ نفسه الذي يستعمله القالب (inc/theme-download.php) */
function wqr_dir() {
	$u   = wp_upload_dir( null, false );
	$d   = untrailingslashit( $u['basedir'] ) . '/' . wqr_cfg( 'backups' );
	$key = wqr_cfg( 'dirkey' ) ? (string) get_option( wqr_cfg( 'dirkey' ), '' ) : '';
	return preg_match( '/^[a-f0-9]{24}$/', $key ) ? $d . '-' . $key : $d;
}
function wqr_is_ours_css( $css ) { return (bool) preg_match( '/^\s*Text Domain:\s*' . preg_quote( wqr_cfg( 'td' ), '/' ) . '\s*$/mi', (string) $css ); }
function wqr_version_of( $css ) { return preg_match( '/^\s*Version:\s*([0-9][0-9A-Za-z.\-]*)/mi', (string) $css, $m ) ? $m[1] : '?'; }
function wqr_current_version() { $f = wqr_theme_dir() . '/style.css'; return is_file( $f ) ? wqr_version_of( file_get_contents( $f ) ) : '?'; }

/** استبدال ملفات القالب = تعديل ملفات PHP على الخادم: للمدير فقط، ويحترم DISALLOW_FILE_MODS */
function wqr_can_install() {
	return current_user_can( 'manage_options' ) && current_user_can( 'install_themes' ) && current_user_can( 'update_themes' ) && ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
}
function wqr_list() {
	$out = array();
	foreach ( (array) glob( wqr_dir() . '/' . wqr_cfg( 'prefix' ) . '-*.zip' ) as $p ) {
		$n = basename( (string) $p );
		if ( ! preg_match( wqr_name_re(), $n, $m ) ) { continue; }
		$out[] = array( 'file' => $n, 'ver' => $m[3], 'time' => (int) filemtime( $p ) );
	}
	usort( $out, function ( $a, $b ) { return $b['time'] - $a['time']; } );
	return $out;
}
function wqr_rrmdir( $d ) {
	if ( ! is_dir( $d ) ) { return; }
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $it as $f ) { $f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() ); }
	@rmdir( $d );
}

/** يحفظ النسخة الحالية (ولو كانت معطوبة) قبل الاستبدال، بنفس تسمية القالب، فلا يضيع شيء */
function wqr_backup_current() {
	if ( ! class_exists( 'ZipArchive' ) || ! is_dir( wqr_theme_dir() ) ) { return false; }
	$dir = wqr_dir();
	if ( ! is_dir( $dir ) ) { wp_mkdir_p( $dir ); }
	$ver  = preg_replace( '/[^0-9A-Za-z.]/', '', wqr_current_version() );
	$dest = $dir . '/' . wqr_cfg( 'prefix' ) . '-' . gmdate( 'Ymd-His' ) . '-' . $ver . '-' . bin2hex( random_bytes( 8 ) ) . '.zip';
	$src  = wqr_theme_dir();
	$z    = new ZipArchive();
	if ( $z->open( $dest, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) { return false; }
	$base = strlen( dirname( $src ) ) + 1;
	$it   = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY );
	foreach ( $it as $f ) {
		$rel = str_replace( '\\', '/', substr( $f->getPathname(), $base ) );
		if ( ! $f->isFile() || preg_match( '#(^|/)(\.[^/]*|node_modules)(/|$)#', $rel ) || preg_match( '/\.zip$/i', $rel ) ) { continue; }
		$z->addFile( $f->getPathname(), $rel );
	}
	return $z->close();
}

/** يستبدل مجلد القالب بمحتوى نسخة محفوظة. يعيد رسالة خطأ أو '' */
function wqr_install( $zipPath, $restored_name = '' ) {
	if ( ! class_exists( 'ZipArchive' ) ) { return 'الخادم لا يدعم ZipArchive.'; }
	$slug = wqr_slug();
	$z = new ZipArchive();
	if ( $z->open( $zipPath ) !== true ) { return 'تعذّر فتح النسخة.'; }
	for ( $i = 0; $i < $z->numFiles; $i++ ) {
		$n = (string) $z->getNameIndex( $i );
		if ( $n === '' || strpos( $n, '..' ) !== false || $n[0] === '/' || strpos( $n, '\\' ) !== false || strpos( $n, $slug . '/' ) !== 0 ) { $z->close(); return 'محتوى النسخة غير متوقع، فلم نغيّر شيئًا.'; }
	}
	$css = $z->getFromName( $slug . '/style.css' );
	if ( $css === false || ! wqr_is_ours_css( $css ) || $z->locateName( $slug . '/functions.php' ) === false ) { $z->close(); return 'هذه ليست نسخة من قالب «' . wqr_cfg( 'name' ) . '».'; }
	$tmp = trailingslashit( WP_CONTENT_DIR ) . 'upgrade/wqr-' . bin2hex( random_bytes( 6 ) );
	wp_mkdir_p( $tmp );
	$ok = $z->extractTo( $tmp );
	$z->close();
	if ( ! $ok ) { wqr_rrmdir( $tmp ); return 'تعذّر فك النسخة.'; }
	/* النسخة الحالية تُحفظ فقط إن لم تكن لها نسخة محفوظة بالإصدار نفسه، فلا تزاحم النسخ السليمة على الأماكن */
	$curv = preg_replace( '/[^0-9A-Za-z.]/', '', wqr_current_version() );
	$have = false;
	foreach ( wqr_list() as $it ) { if ( $it['ver'] === $curv ) { $have = true; break; } }
	if ( ! $have && ! wqr_backup_current() ) { wqr_rrmdir( $tmp ); return 'تعذّر حفظ النسخة الحالية احتياطيًا، فلم نغيّر شيئًا.'; }
	/* التحديث التلقائي لا يعيد الموقع إلى إصدار رجع عنه المدير */
	if ( version_compare( $curv, (string) get_option( 'wq_top_ver', '0' ), '>' ) ) { update_option( 'wq_top_ver', $curv, true ); }
	$cur = wqr_theme_dir();
	$old = $tmp . '/old-' . $slug;
	if ( is_dir( $cur ) && ! @rename( $cur, $old ) ) { wqr_rrmdir( $tmp ); return 'تعذّر استبدال مجلد القالب (صلاحيات الملفات).'; }
	if ( ! @rename( $tmp . '/' . $slug, $cur ) ) { if ( is_dir( $old ) ) { @rename( $old, $cur ); } wqr_rrmdir( $tmp ); return 'تعذّر تثبيت النسخة؛ أُعيدت الحالية كما كانت.'; }
	wqr_rrmdir( $tmp );
	clearstatcache();
	if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); }
	delete_site_transient( 'update_themes' );
	/* النسخة المستعادة هي «الحالية»: لا يأخذ القالب منها نسخة مكررة، ولا يحذفها عند التنظيف */
	if ( $restored_name !== '' ) { update_option( wqr_cfg( 'active' ), $restored_name, false ); update_option( wqr_cfg( 'restored' ), $restored_name, false ); }
	return '';
}

/** عنوان الزائر لحد المحاولات (نسخة مستقلة عن القالب): Cloudflare فقط إن جاء الطلب منها فعلًا، وIPv6 بشبكته /64 */
function wqr_in_cidr( $ip, $cidr ) {
	$p = explode( '/', $cidr, 2 );
	$a = @inet_pton( $ip ); $b = @inet_pton( $p[0] );
	if ( $a === false || $b === false || strlen( $a ) !== strlen( $b ) ) { return false; }
	$bits = isset( $p[1] ) ? (int) $p[1] : strlen( $a ) * 8;
	$bytes = intdiv( $bits, 8 ); $rest = $bits % 8;
	if ( strncmp( $a, $b, $bytes ) !== 0 ) { return false; }
	if ( ! $rest ) { return true; }
	$mask = ( 0xFF << ( 8 - $rest ) ) & 0xFF;
	return ( ord( $a[ $bytes ] ) & $mask ) === ( ord( $b[ $bytes ] ) & $mask );
}
function wqr_client_net() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '0';
	$cf = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? (string) $_SERVER['HTTP_CF_CONNECTING_IP'] : '';
	if ( $cf !== '' && filter_var( $cf, FILTER_VALIDATE_IP ) ) {
		foreach ( array( '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
			'197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
			'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32' ) as $r ) {
			if ( wqr_in_cidr( $ip, $r ) ) { $ip = $cf; break; }
		}
	}
	$bin = @inet_pton( $ip );
	if ( $bin === false || strlen( $bin ) !== 16 ) { return $ip; }
	if ( substr( $bin, 0, 12 ) === str_repeat( chr( 0 ), 10 ) . chr( 255 ) . chr( 255 ) ) { return (string) inet_ntop( substr( $bin, 12 ) ); }
	return bin2hex( substr( $bin, 0, 8 ) ) . '::/64';
}

/** هيكل الصفحة نفسه في المواقع الثلاثة، واسم الموقع في أعلاها حتى لا يختلط موقع بآخر */
function wqr_html( $title, $body, $site = true ) {
	$h = '<!doctype html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html( $title ) . '</title></head>';
	$h .= '<body style="font-family:system-ui,Tahoma,sans-serif;max-width:600px;margin:40px auto;padding:0 16px;line-height:1.8;color:#14303b;background:#f6fbfd">';
	if ( $site ) { $h .= '<p style="margin:0;color:#4d6670">' . esc_html( wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) ) . ' — <span dir="ltr">' . esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</span></p>'; }
	return $h . '<h1 style="color:#064b61;border-bottom:3px solid #e8ac40;padding-bottom:8px;margin-top:4px;font-size:1.6rem">' . esc_html( $title ) . '</h1>' . $body . '</body></html>';
}
function wqr_page( $title, $body ) {
	header( 'Content-Type: text/html; charset=utf-8' );
	echo wqr_html( $title, $body ); // phpcs:ignore -- $body مبني بقيم مهرَّبة
	exit;
}
function wqr_url( $args = array() ) { return add_query_arg( array( 'wqar-recover' => 1 ) + $args, home_url( '/' ) ); }

/* ───────── شاشة العطل: المدير وحده يرى السبب وزر الرجوع ───────── */
function wqr_is_admin_user() {
	try { return function_exists( 'wp_get_current_user' ) && function_exists( 'is_user_logged_in' ) && is_user_logged_in() && current_user_can( 'manage_options' ); }
	catch ( Throwable $e ) { return false; }
}
function wqr_fatal_page( $error ) {
	if ( ! wqr_is_admin_user() ) {
		return wqr_html( 'الموقع قيد الصيانة', '<p>نعمل على إصلاح الموقع، وسيعود قريبًا إن شاء الله. حاول مرة أخرى بعد قليل.</p>' );
	}
	$file  = isset( $error['file'] ) ? wp_normalize_path( (string) $error['file'] ) : '';
	$root  = wp_normalize_path( ABSPATH );
	$rel   = strpos( $file, $root ) === 0 ? substr( $file, strlen( $root ) ) : basename( $file );
	$in    = $file !== '' && strpos( $file, wp_normalize_path( wqr_theme_dir() ) . '/' ) === 0;
	$msg   = isset( $error['message'] ) ? (string) strtok( (string) $error['message'], "\n" ) : '';
	$msg   = str_replace( array( $root, ABSPATH ), '', $msg );
	$b  = '<p>' . ( $in ? 'السبب خطأ في ملفات القالب (الإصدار ' . esc_html( wqr_current_version() ) . '). الرجوع إلى نسخة سابقة يعيد الموقع.' : 'الخطأ ليس في ملفات القالب نفسها، فقد يكون من إضافة أو من ووردبريس. الرجوع إلى نسخة سابقة من القالب قد لا يحل المشكلة.' ) . '</p>';
	$b .= '<p><a href="' . esc_url( wqr_url() ) . '" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#0a6f8f;color:#fff;text-decoration:none">العودة إلى نسخة سابقة</a></p>';
	$b .= '<div style="padding:10px 14px;border-radius:8px;background:#fdecea"><b>الملف:</b> <code dir="ltr">' . esc_html( $rel ) . ( isset( $error['line'] ) ? ':' . (int) $error['line'] : '' ) . '</code><br><b>الخطأ:</b> <code dir="ltr" style="word-break:break-word">' . esc_html( substr( $msg, 0, 400 ) ) . '</code></div>';
	return wqr_html( 'تعطّل الموقع', $b . '<p style="color:#4d6670">هذه التفاصيل تظهر لك وحدك لأنك مدير الموقع. الزوار يرون رسالة صيانة فقط.</p>' );
}
add_filter( 'wp_php_error_args', function ( $args, $error ) {
	/* الطلبات التقنية (ajax وREST) تبقى بصيغتها، وصفحات الموقع ولوحة التحكم تعرض شاشتنا */
	$page = function () use ( $error ) {
		return function () use ( $error ) {
			try { $h = wqr_fatal_page( $error ); } catch ( Throwable $e ) { $h = wqr_html( 'الموقع قيد الصيانة', '<p>حاول مرة أخرى بعد قليل.</p>', false ); }
			while ( ob_get_level() ) { if ( ! @ob_end_clean() ) { break; } } /* ما طُبع من الصفحة قبل العطل */
			if ( ! headers_sent() ) {
				status_header( 500 );
				nocache_headers();
				header( 'Content-Type: text/html; charset=utf-8' );
				header( 'Retry-After: 300' );
				header( 'X-LiteSpeed-Cache-Control: no-cache' );
			}
			echo $h; // phpcs:ignore -- مبنية بقيم مهرَّبة
		};
	};
	add_filter( 'wp_die_handler', $page, 9999 );
	return $args;
}, 9999, 2 );
/* رسالة ووردبريس نفسها (للطلبات التقنية) لا تذكر تفاصيل */
add_filter( 'wp_php_error_message', function () { return 'تعذّر إتمام الطلب، حاول بعد قليل.'; }, 9999 );
/* الصفحة تُجمع كاملة قبل إرسالها: لو وقع العطل في منتصفها تظهر شاشة العطل بدل نصف صفحة */
add_action( 'template_redirect', function () { ob_start(); }, -9999 );

/* ───────── صفحة الإنقاذ: تعمل قبل تحميل القالب ───────── */
add_action( 'plugins_loaded', function () {
	foreach ( (array) wqr_cfg( 'legacy' ) as $old ) { /* الرابط القديم المحفوظ عند المدير */
		if ( $old && isset( $_GET[ $old ] ) && ! isset( $_GET['wqar-recover'] ) ) { nocache_headers(); wp_safe_redirect( wqr_url() ); exit; }
	}
	if ( ! isset( $_GET['wqar-recover'] ) ) { return; }
	nocache_headers();
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	header( 'X-Frame-Options: DENY' );
	header( "Content-Security-Policy: frame-ancestors 'none'" );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Referrer-Policy: same-origin' );
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? (string) $_SERVER['REQUEST_METHOD'] : 'GET';
	/* الطلب المرسَل يجب أن يأتي من صفحة الموقع نفسه */
	$src  = isset( $_SERVER['HTTP_ORIGIN'] ) ? (string) $_SERVER['HTTP_ORIGIN'] : ( isset( $_SERVER['HTTP_REFERER'] ) ? (string) $_SERVER['HTTP_REFERER'] : '' );
	$same = $src !== '' && strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

	/* دخول مستقل: صفحة الدخول في القالب أو ووردبريس قد تتعطّل مع القالب */
	if ( ! is_user_logged_in() ) {
		$err = '';
		if ( $method === 'POST' && isset( $_POST['log'] ) && is_string( $_POST['log'] ) ) {
			$login = sanitize_user( wp_unslash( $_POST['log'] ) );
			$rk = 'wqr_rl_' . md5( wqr_client_net() . '|' . strtolower( $login ) );
			$nk = 'wqr_rln_' . md5( wqr_client_net() );
			/* الحد لكل عنوان، لا لاسم المستخدم من كل العناوين: وإلا حبس أي غريب المدير خارج صفحة الإنقاذ */
			$fails = (int) get_transient( $rk ); $nfails = (int) get_transient( $nk );
			if ( ! $same || ! isset( $_POST['_wqr'] ) || ! is_string( $_POST['_wqr'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_wqr'] ), 'wqr_login' ) ) {
				$err = 'انتهت صلاحية الصفحة. أعد المحاولة.';
			} elseif ( $fails >= 10 || $nfails >= 20 ) {
				$err = 'محاولات كثيرة. انتظر ربع ساعة ثم حاول مجددًا.';
			} else {
				$u = wp_signon( array( 'user_login' => $login, 'user_password' => isset( $_POST['pwd'] ) && is_string( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : '', 'remember' => false ), is_ssl() );
				if ( ! is_wp_error( $u ) ) { delete_transient( $rk ); wp_safe_redirect( wqr_url() ); exit; }
				set_transient( $rk, $fails + 1, 15 * MINUTE_IN_SECONDS );
				set_transient( $nk, $nfails + 1, 15 * MINUTE_IN_SECONDS );
				usleep( 700000 ); /* إبطاء المحاولة الخاطئة */
				$err = 'بيانات الدخول غير صحيحة.';
			}
		}
		$b  = '<p>سجّل الدخول بحساب مدير الموقع.</p>';
		if ( $err ) { $b .= '<p style="padding:10px;border-radius:8px;background:#fdecea">' . esc_html( $err ) . '</p>'; }
		$b .= '<form method="post" action="' . esc_url( wqr_url() ) . '" style="display:grid;gap:10px"><input type="hidden" name="_wqr" value="' . esc_attr( wp_create_nonce( 'wqr_login' ) ) . '">'
			. '<input name="log" placeholder="اسم المستخدم أو البريد" aria-label="اسم المستخدم أو البريد" autocomplete="username" required style="padding:10px;border:1px solid #c9d6dc;border-radius:8px;font:inherit">'
			. '<input name="pwd" type="password" placeholder="كلمة السر" aria-label="كلمة السر" autocomplete="current-password" required style="padding:10px;border:1px solid #c9d6dc;border-radius:8px;font:inherit">'
			. '<button style="padding:10px;border:0;border-radius:8px;background:#0a6f8f;color:#fff;font:inherit">دخول</button></form>';
		wqr_page( 'إنقاذ القالب', $b );
	}
	if ( ! current_user_can( 'manage_options' ) ) { status_header( 403 ); wqr_page( 'غير مصرّح', '<p>هذه الصفحة لمدير الموقع فقط.</p>' ); }
	$can = wqr_can_install();

	/* التبديل يُعالَج هنا قبل تحميل القالب (عبر admin-post كان سيتعطّل مع القالب المعطوب) */
	if ( $method === 'POST' && isset( $_POST['wqr_file'] ) && is_string( $_POST['wqr_file'] ) ) {
		if ( ! $same ) { wp_die( 'طلب من مصدر غير معروف.', '', array( 'response' => 403 ) ); }
		check_admin_referer( 'wqr_restore' );
		if ( ! $can ) { wp_die( 'تعديل الملفات معطّل على هذا الموقع (DISALLOW_FILE_MODS) أو لا تملك صلاحية تثبيت القوالب.', '', array( 'response' => 403 ) ); }
		$name = basename( wp_unslash( $_POST['wqr_file'] ) );
		$path = wqr_dir() . '/' . $name;
		$err  = 'النسخة غير موجودة.';
		if ( preg_match( wqr_name_re(), $name ) && is_file( $path ) ) {
			/* نعمل على نسخة من الملف: حفظ النسخة الحالية لا يمسّه */
			$copy = wqr_dir() . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip';
			$err  = @copy( $path, $copy ) ? wqr_install( $copy, $name ) : 'تعذّر تجهيز النسخة.';
			@unlink( $copy );
		}
		/* الرسالة تُحفظ في الخادم للمستخدم نفسه، ولا تُقرأ من الرابط (فلا يُرسَل للمدير رابط يعرض نصًا مزوّرًا) */
		set_transient( 'wqr_msg_' . get_current_user_id(), array( $err ? 'err' : 'ok', $err ? $err : 'بُدّل القالب إلى النسخة ' . wqr_current_version() . '. افتح الموقع وتأكد.' ), 300 );
		wp_safe_redirect( wqr_url( array( 'done' => 1 ) ) );
		exit;
	}

	$fl  = get_transient( 'wqr_msg_' . get_current_user_id() );
	if ( $fl ) { delete_transient( 'wqr_msg_' . get_current_user_id() ); }
	$ok  = is_array( $fl ) && $fl[0] === 'ok';
	$cur = wqr_current_version();
	$b   = '<p>النسخة الحالية: <b>' . esc_html( $cur ) . '</b></p>';
	if ( is_array( $fl ) ) { $b .= '<p style="padding:10px;border-radius:8px;background:' . ( $ok ? '#e6f4ea' : '#fdecea' ) . '">' . esc_html( (string) $fl[1] ) . '</p>'; }
	if ( ! $can ) { $b .= '<p style="padding:10px;border-radius:8px;background:#fdecea">تعديل الملفات معطّل على هذا الموقع (DISALLOW_FILE_MODS) أو لا تملك صلاحية تثبيت القوالب، فلا يمكن التبديل من هنا.</p>'; }
	$list = wqr_list();
	if ( ! $list ) { $b .= '<p>لا توجد نسخ محفوظة بعد. يحفظ القالب نسخة تلقائيًا عند زيارة لوحة التحكم.</p>'; }
	$act = (string) get_option( wqr_cfg( 'active' ), '' );
	foreach ( $list as $it ) {
		$row = '<span style="flex:1">النسخة <b>' . esc_html( $it['ver'] !== '' ? $it['ver'] : '?' ) . '</b> — ' . esc_html( wp_date( 'j F Y، H:i', $it['time'] ) ) . '</span>';
		$css = 'display:flex;gap:10px;align-items:center;padding:10px;background:#fff;border:1px solid #d9e8ee;border-radius:10px;margin:8px 0';
		if ( ! $can || ( $it['file'] === $act && $it['ver'] === $cur ) ) { $b .= '<div style="' . $css . '">' . $row . ( $can ? '<span style="color:#4d6670">الحالية</span>' : '' ) . '</div>'; continue; }
		$b .= '<form method="post" action="' . esc_url( wqr_url() ) . '" onsubmit="return confirm(\'التبديل إلى النسخة ' . esc_js( $it['ver'] ) . '؟\')" style="' . $css . '">'
			. wp_nonce_field( 'wqr_restore', '_wpnonce', false, false )
			. '<input type="hidden" name="wqr_file" value="' . esc_attr( $it['file'] ) . '">' . $row
			. '<button style="padding:8px 14px;border:0;border-radius:8px;background:#0a6f8f;color:#fff;font:inherit">التبديل إليها</button></form>';
	}
	$b .= '<p><a href="' . esc_url( home_url( '/' ) ) . '">الموقع</a> · <a href="' . esc_url( admin_url() ) . '">لوحة التحكم</a></p>';
	wqr_page( 'إنقاذ القالب', $b );
}, 1 );

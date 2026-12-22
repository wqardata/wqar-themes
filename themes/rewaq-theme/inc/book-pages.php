<?php
/**
 * جلب عدد صفحات الكتاب تلقائيًا من رابطه (Google Drive أو رابط PDF مباشر أو ملف في مكتبة الوسائط).
 * الطريقة: تنزيل الملف مؤقتًا في الخادم ثم عدّ صفحاته (pdfinfo ← Imagick ← قراءة بنية PDF).
 * يُستدعى من شاشة الكتاب عبر admin-ajax (الإجراء rw_book_pages).
 * ملاحظة: يعمل مع ملفات Drive المشاركة بـ«أي شخص لديه الرابط».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** أقصى حجم يُنزَّل للعدّ (بالبايت) */
function rw_pages_max_bytes() { return 150 * 1024 * 1024; }

/** عدد صفحات ملف PDF محلي، أو 0 إن تعذّر */
function rw_pdf_count_file( $path ) {
	if ( ! is_readable( $path ) ) return 0;

	/* 1) pdfinfo إن كانت متاحة في الخادم */
	if ( function_exists( 'shell_exec' ) && ! in_array( 'shell_exec', array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) ), true ) ) {
		$out = @shell_exec( 'pdfinfo ' . escapeshellarg( $path ) . ' 2>/dev/null' );
		if ( is_string( $out ) && preg_match( '/^Pages:\s+(\d+)/mi', $out, $m ) && (int) $m[1] > 0 ) return (int) $m[1];
	}

	/* (أُزيل عمدًا: Imagick/Ghostscript لا يُعطى ملفات من روابط خارجية) */

	/* 3) قراءة بنية PDF مباشرة */
	$size = filesize( $path );
	if ( ! $size || $size > rw_pages_max_bytes() ) return 0;
	/* لا تُقرأ ملفات أكبر مما تحتمله ذاكرة الخادم، وإلا توقف الطلب بخطأ فادح */
	$lim = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
	if ( $lim > 0 && $size > ( $lim - memory_get_usage() ) / 3 ) return 0;
	$data = file_get_contents( $path );
	return is_string( $data ) ? rw_pdf_count_data( $data ) : 0;
}

/* ---------- حماية الاتصال: لا عناوين داخلية ولا منافذ غير 80/443 (يشمل كل تحويلة) ---------- */
function rw_net_ip_ok( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) { return false; }
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
		$l = ip2long( $ip );
		if ( ( $l & 0xFFC00000 ) === ip2long( '100.64.0.0' ) || ( $l & 0xFFFF0000 ) === ip2long( '169.254.0.0' ) ) { return false; }
		return true;
	}
	$x = strtolower( $ip );
	return ! ( strpos( $x, 'fe8' ) === 0 || strpos( $x, 'fe9' ) === 0 || strpos( $x, 'fea' ) === 0 || strpos( $x, 'feb' ) === 0 || strpos( $x, 'fc' ) === 0 || strpos( $x, 'fd' ) === 0 || strpos( $x, '::ffff:' ) === 0 || $x === '::1' || $x === '::' );
}
function rw_net_url_ok( $url ) {
	$pre = apply_filters( 'rw_net_url_ok', null, $url ); /* للاختبارات فقط */
	if ( $pre !== null ) { return (bool) $pre; }
	$u = wp_parse_url( (string) $url );
	if ( empty( $u['host'] ) || empty( $u['scheme'] ) || ! in_array( strtolower( $u['scheme'] ), array( 'http', 'https' ), true ) ) { return false; }
	if ( isset( $u['port'] ) && ! in_array( (int) $u['port'], array( 80, 443 ), true ) ) { return false; }
	$h = trim( $u['host'], '[]' );
	if ( filter_var( $h, FILTER_VALIDATE_IP ) ) { return rw_net_ip_ok( $h ); }
	$ips = @gethostbynamel( $h );
	$ips = is_array( $ips ) ? $ips : array();
	if ( function_exists( 'dns_get_record' ) ) {
		$r = @dns_get_record( $h, DNS_AAAA );
		if ( is_array( $r ) ) { foreach ( $r as $x ) { if ( ! empty( $x['ipv6'] ) ) { $ips[] = $x['ipv6']; } } }
	}
	if ( ! $ips ) { return false; }
	foreach ( $ips as $ip ) { if ( ! rw_net_ip_ok( $ip ) ) { return false; } }
	return true;
}
/* يفحص كل تحويلة (Location) قبل اتباعها أثناء طلب محمي */
function rw_net_guard( $on ) {
	static $cb = null;
	if ( $cb === null ) {
		$cb = function ( $location ) {
			if ( ! rw_net_url_ok( $location ) ) {
				$c = class_exists( 'WpOrg\\Requests\\Exception' ) ? 'WpOrg\\Requests\\Exception' : 'Requests_Exception';
				throw new $c( 'blocked redirect', 'rw_net' );
			}
		};
	}
	if ( $on ) { add_action( 'requests-requests.before_redirect', $cb, 10, 1 ); }
	else { remove_action( 'requests-requests.before_redirect', $cb, 10 ); }
}

/** عدّ الصفحات من محتوى PDF خام (بدون مكتبات) */
function rw_pdf_count_data( $d ) {
	/* ملف خطّي: /Linearized ... /N عدد_الصفحات في أول 2KB */
	$head = substr( $d, 0, 2048 );
	if ( strpos( $head, '/Linearized' ) !== false && preg_match( '~/N\s+(\d+)~', $head, $m ) && (int) $m[1] > 0 ) return (int) $m[1];

	$best = 0;
	$scan = function ( $s ) use ( &$best ) {
		/* جذر شجرة الصفحات: كائن /Type /Pages بلا /Parent، وقيمة /Count فيه */
		if ( preg_match_all( '~<<[^<>]*?/Type\s*/Pages(?![a-z])[^>]*?>>~s', $s, $mm ) ) {
			foreach ( $mm[0] as $dict ) {
				if ( strpos( $dict, '/Parent' ) !== false ) continue;
				if ( preg_match( '~/Count\s+(\d+)~', $dict, $c ) ) $best = max( $best, (int) $c[1] );
			}
		}
	};
	$scan( $d );
	if ( $best > 0 ) return $best;

	/* ملفات PDF 1.5+ تُخزّن الكائنات داخل تدفقات مضغوطة: نفكّها ونبحث فيها */
	$pos = 0; $len = strlen( $d ); $guard = 0;
	while ( ( $a = strpos( $d, 'stream', $pos ) ) !== false && $guard++ < 20000 ) {
		if ( substr( $d, $a - 3, 3 ) === 'end' ) { $pos = $a + 6; continue; }
		$start = $a + 6;
		if ( substr( $d, $start, 2 ) === "\r\n" ) $start += 2; elseif ( $d[ $start ] === "\n" || $d[ $start ] === "\r" ) $start += 1;
		$end = strpos( $d, 'endstream', $start );
		if ( $end === false ) break;
		$dictStart = strrpos( substr( $d, max( 0, $a - 600 ), 600 ), '<<' );
		$dict = $dictStart === false ? '' : substr( $d, max( 0, $a - 600 ) + $dictStart, 600 - $dictStart );
		if ( strpos( $dict, '/FlateDecode' ) !== false && ( strpos( $dict, '/ObjStm' ) !== false || strpos( $dict, '/Pages' ) !== false ) ) {
			$raw = substr( $d, $start, $end - $start );
			$un  = @gzuncompress( $raw, 20 * 1024 * 1024 );
			if ( $un === false ) $un = @gzinflate( substr( $raw, 2 ), 20 * 1024 * 1024 );
			if ( is_string( $un ) ) $scan( $un );
		}
		$pos = $end + 9;
	}
	if ( $best > 0 ) return $best;

	/* آخر حل: عدّ كائنات /Type /Page */
	$n = preg_match_all( '~/Type\s*/Page(?![a-z])~', $d );
	return (int) $n;
}

/** ينزّل الرابط لملف مؤقت ويعيد المسار، أو WP_Error */
function rw_pages_download( $url ) {
	$max = rw_pages_max_bytes();
	$tmp = wp_tempnam( 'rwbook' );
	if ( ! $tmp ) return new WP_Error( 'tmp', 'تعذّر إنشاء ملف مؤقت في الخادم.' );
	if ( ! rw_net_url_ok( $url ) ) { @unlink( $tmp ); return new WP_Error( 'blocked', 'هذا الرابط لا يمكن تنزيله (عنوان داخلي أو منفذ غير معتاد).' ); }
	rw_net_guard( true );
	$res = wp_safe_remote_get( $url, array( 'timeout' => 90, 'redirection' => 5, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => $max + 1, 'user-agent' => 'Mozilla/5.0 (RewaqTheme)' ) );
	rw_net_guard( false );
	if ( is_wp_error( $res ) ) { @unlink( $tmp ); return $res; }
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( $code < 200 || $code >= 300 ) { @unlink( $tmp ); return new WP_Error( 'http', 'تعذّر تنزيل الملف (رمز ' . $code . '). تأكد أن المشاركة «أي شخص لديه الرابط».' ); }
	if ( filesize( $tmp ) > $max ) { @unlink( $tmp ); return new WP_Error( 'big', 'الملف أكبر من الحدّ المسموح لعدّ الصفحات تلقائيًا؛ أدخل العدد يدويًا.' ); }
	$fh = fopen( $tmp, 'rb' ); $sig = $fh ? fread( $fh, 1024 ) : ''; if ( $fh ) fclose( $fh );
	if ( strpos( (string) $sig, '%PDF' ) === false ) { @unlink( $tmp ); return new WP_Error( 'notpdf', 'الرابط لا يشير إلى ملف PDF قابل للتنزيل (تحقق من صلاحية المشاركة).' ); }
	return $tmp;
}

/** عدد صفحات كتاب من رابطه: عدد صحيح أو WP_Error */
function rw_book_pages_from_url( $url ) {
	$url = trim( (string) $url );
	if ( $url === '' ) return new WP_Error( 'empty', 'لا يوجد رابط.' );

	/* ملف في مكتبة الوسائط: نقرأه محليًا دون تنزيل */
	$upl = wp_get_upload_dir();
	if ( ! empty( $upl['baseurl'] ) && strpos( $url, $upl['baseurl'] ) === 0 ) {
		$path = $upl['basedir'] . substr( strtok( $url, '?#' ), strlen( $upl['baseurl'] ) );
		$real = realpath( $path );
		if ( $real && strpos( $real, realpath( $upl['basedir'] ) . DIRECTORY_SEPARATOR ) === 0 ) {
			$n = rw_pdf_count_file( $real );
			return $n > 0 ? $n : new WP_Error( 'count', 'تعذّر عدّ صفحات الملف.' );
		}
	}

	$did = function_exists( 'rw_drive_id' ) ? rw_drive_id( $url ) : '';
	if ( $did !== '' ) {
		$dl = 'https://drive.usercontent.google.com/download?id=' . rawurlencode( $did ) . '&export=download&confirm=t';
	} elseif ( preg_match( '~^https?://~i', $url ) ) {
		$dl = $url;
	} else {
		return new WP_Error( 'url', 'رابط غير صالح.' );
	}

	$tmp = rw_pages_download( $dl );
	if ( is_wp_error( $tmp ) ) return $tmp;
	$n = rw_pdf_count_file( $tmp );
	@unlink( $tmp );
	return $n > 0 ? $n : new WP_Error( 'count', 'تعذّر عدّ صفحات الملف (قد يكون محميًا أو غير PDF).' );
}

add_action( 'wp_ajax_rw_book_pages', function () {
	check_ajax_referer( 'rw_book_pages', 'nonce' );
	if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( array( 'message' => 'غير مصرّح.' ), 403 );
	/* كل طلب ينزّل ملفًا كاملًا إلى الخادم: 20 طلبًا في الساعة لكل مستخدم */
	$rk = 'rw_bpages_' . get_current_user_id();
	$rn = (int) get_transient( $rk );
	if ( $rn >= 20 ) wp_send_json_error( array( 'message' => 'طلبات كثيرة لعدّ الصفحات. أدخل العدد يدويًا أو حاول بعد ساعة.' ), 429 );
	set_transient( $rk, $rn + 1, HOUR_IN_SECONDS );
	@set_time_limit( 120 );
	$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
	$n   = rw_book_pages_from_url( $url );
	if ( is_wp_error( $n ) ) wp_send_json_error( array( 'message' => $n->get_error_message() ) );
	wp_send_json_success( array( 'pages' => (int) $n ) );
} );

/** بيانات الواجهة (الرابط والرمز) للسكربتين: الكلاسيكي ومحرر الكتل */
function rw_book_pages_cfg() {
	return array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'rw_book_pages' ) );
}

<?php
/**
 * لوحة الموقع: فاحص الروابط في المحررات.
 *
 * عند لصق رابط في حقل (ملف كتاب، فيديو، صوت، غلاف) يتعرّف على مصدره ونوعه، ويستخرج اسمه وحجمه ومدته،
 * ويعدّ صفحات ملفات PDF عند الطلب، وينبّه إن لم يطابق الرابط الحقل (كتاب في محرر فيديو، مجلد بدل ملف،
 * ملف Drive غير مشترَك، رابط معطّل، غلاف ليس صورة).
 * الاتصال الخارجي بـ wp_safe_remote_* (لا عناوين داخلية)، والنتيجة تُحفظ 10 دقائق، وللطلبات حدّ لكل مستخدم.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wqp_insp_cfg() {
	return array( 'drive_id' => 'wqar_drive_id', 'drive_key' => 'wqar_drive_api_key', 'pages' => 'wqar_book_pages_from_url' );
}

function wqp_insp_kind( $mime, $name ) {
	$mime = strtolower( (string) $mime );
	if ( $mime === 'application/vnd.google-apps.folder' ) { return 'folder'; }
	if ( strpos( $mime, 'video/' ) === 0 ) { return 'video'; }
	if ( strpos( $mime, 'audio/' ) === 0 ) { return 'audio'; }
	if ( strpos( $mime, 'image/' ) === 0 ) { return 'image'; }
	if ( $mime === 'application/pdf' ) { return 'pdf'; }
	if ( preg_match( '#(msword|officedocument|opendocument|rtf|epub|text/plain|vnd\.google-apps\.(document|presentation|spreadsheet))#', $mime ) ) { return 'doc'; }
	if ( preg_match( '#(zip|rar|7z|compressed)#', $mime ) ) { return 'archive'; }
	$ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
	$map = array(
		'video' => array( 'mp4', 'webm', 'mov', 'm4v', 'mkv', 'avi', 'ogv', 'wmv' ),
		'audio' => array( 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'aac', 'flac', 'opus' ),
		'image' => array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg' ),
		'pdf'   => array( 'pdf' ),
		'doc'   => array( 'doc', 'docx', 'ppt', 'pptx', 'pps', 'ppsx', 'xls', 'xlsx', 'odt', 'odp', 'ods', 'rtf', 'txt', 'epub' ),
		'archive' => array( 'zip', 'rar', '7z' ),
	);
	foreach ( $map as $k => $exts ) { if ( in_array( $ext, $exts, true ) ) { return $k; } }
	return '';
}
function wqp_insp_kind_label( $k ) {
	$l = array( 'video' => 'فيديو', 'audio' => 'صوت', 'image' => 'صورة', 'pdf' => 'ملف PDF', 'doc' => 'مستند', 'archive' => 'ملف مضغوط', 'folder' => 'مجلد' );
	return isset( $l[ $k ] ) ? $l[ $k ] : '';
}
function wqp_insp_dur( $s ) {
	$s = (int) $s;
	if ( $s <= 0 ) { return ''; }
	$h = intdiv( $s, 3600 ); $m = intdiv( $s % 3600, 60 ); $x = $s % 60;
	return $h ? sprintf( '%d:%02d:%02d', $h, $m, $x ) : sprintf( '%d:%02d', $m, $x );
}
function wqp_insp_title( $name ) {
	return trim( preg_replace( '/[_]+/', ' ', preg_replace( '/\.[A-Za-z0-9]{2,5}$/', '', (string) $name ) ) );
}

/** يفحص رابطًا ويعيد ما عرفه عنه */
function wqp_inspect_url( $url ) {
	$cfg  = wqp_insp_cfg();
	$out  = array( 'source' => '', 'name' => '', 'mime' => '', 'kind' => '', 'size' => 0, 'duration' => 0, 'thumb' => '', 'shared' => null, 'error' => '' );
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$ua   = array( 'User-Agent' => 'Mozilla/5.0 (compatible; SitePanel-LinkCheck/1.0)', 'Referer' => home_url( '/' ) );

	/* Google Drive / Docs */
	if ( $host === 'drive.google.com' || $host === 'docs.google.com' ) {
		$out['source'] = 'Google Drive';
		if ( strpos( $url, '/folders/' ) !== false || strpos( $url, '/drive/u/' ) !== false ) { $out['kind'] = 'folder'; return $out; }
		$id = is_callable( $cfg['drive_id'] ) ? (string) call_user_func( $cfg['drive_id'], $url ) : '';
		if ( $id === '' && preg_match( '~/(?:document|presentation|spreadsheets)/d/([A-Za-z0-9_-]+)~', $url, $m ) ) { $id = $m[1]; $out['kind'] = 'doc'; }
		if ( $id === '' ) { $out['error'] = 'صيغة رابط Drive غير صحيحة. المتوقع: https://drive.google.com/file/d/…/view'; return $out; }
		$out['thumb'] = 'https://drive.google.com/thumbnail?id=' . rawurlencode( $id ) . '&sz=w400';
		$key = is_callable( $cfg['drive_key'] ) ? (string) call_user_func( $cfg['drive_key'] ) : '';
		if ( $key !== '' ) {
			$r = wp_safe_remote_get( add_query_arg( array( 'fields' => 'name,mimeType,size,videoMediaMetadata(durationMillis)', 'supportsAllDrives' => 'true', 'key' => $key ), 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $id ) ), array( 'timeout' => 8, 'headers' => $ua ) );
			$code = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
			if ( $code === 200 ) {
				$j = json_decode( wp_remote_retrieve_body( $r ), true );
				$out['name']     = sanitize_text_field( isset( $j['name'] ) ? (string) $j['name'] : '' );
				$out['mime']     = sanitize_text_field( isset( $j['mimeType'] ) ? (string) $j['mimeType'] : '' );
				$out['size']     = isset( $j['size'] ) ? (int) $j['size'] : 0;
				$ms              = isset( $j['videoMediaMetadata']['durationMillis'] ) ? (int) $j['videoMediaMetadata']['durationMillis'] : 0;
				$out['duration'] = $ms > 0 ? (int) round( $ms / 1000 ) : 0;
				$out['kind']     = wqp_insp_kind( $out['mime'], $out['name'] );
				$out['shared']   = true;
				return $out;
			}
			if ( $code === 403 || $code === 404 ) { $out['shared'] = false; return $out; }
		}
		/* بلا مفتاح (أو تعذّر): صفحة المعاينة العامة تكشف المشاركة والاسم */
		$r = wp_safe_remote_get( 'https://drive.google.com/file/d/' . rawurlencode( $id ) . '/view', array( 'timeout' => 8, 'redirection' => 0, 'headers' => $ua + array( 'Accept-Language' => 'ar,en;q=0.8' ) ) );
		if ( is_wp_error( $r ) ) { $out['error'] = 'تعذّر الاتصال بـ Google Drive للتحقق الآن.'; return $out; }
		$code = (int) wp_remote_retrieve_response_code( $r );
		$loc  = (string) wp_remote_retrieve_header( $r, 'location' );
		if ( $code === 404 ) { $out['error'] = 'الملف غير موجود في Drive. تحقق من الرابط.'; return $out; }
		if ( $code >= 300 && $code < 400 && stripos( $loc, 'accounts.google.com' ) !== false ) { $out['shared'] = false; return $out; }
		if ( $code === 200 ) {
			$out['shared'] = true;
			$html = (string) wp_remote_retrieve_body( $r );
			if ( preg_match( '/<meta property="og:title" content="([^"]*)"/i', $html, $m ) || preg_match( '~<title>(.*?)</title>~is', $html, $m ) ) {
				$n = trim( preg_replace( '~\s*[-–—]\s*Google\s+(Drive|درايف)\s*$~iu', '', html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) );
				if ( $n !== '' && ! preg_match( '/^(Google Drive|Sign in|Error 404|Meet Google Drive)$/i', $n ) ) { $out['name'] = sanitize_text_field( $n ); }
			}
			if ( $out['kind'] === '' ) { $out['kind'] = wqp_insp_kind( '', $out['name'] ); }
		}
		return $out;
	}

	/* يوتيوب / فيميو / ساوند كلاود: عبر oEmbed الرسمي */
	$oe = '';
	if ( preg_match( '~(^|\.)(youtube\.com|youtu\.be)$~', $host ) ) { $out['source'] = 'YouTube'; $out['kind'] = 'video'; $oe = 'https://www.youtube.com/oembed?format=json&url=' . rawurlencode( $url ); }
	elseif ( preg_match( '~(^|\.)vimeo\.com$~', $host ) ) { $out['source'] = 'Vimeo'; $out['kind'] = 'video'; $oe = 'https://vimeo.com/api/oembed.json?url=' . rawurlencode( $url ); }
	elseif ( preg_match( '~(^|\.)soundcloud\.com$~', $host ) ) { $out['source'] = 'SoundCloud'; $out['kind'] = 'audio'; $oe = 'https://soundcloud.com/oembed?format=json&url=' . rawurlencode( $url ); }
	if ( $oe !== '' ) {
		$r = wp_safe_remote_get( $oe, array( 'timeout' => 8, 'headers' => $ua ) );
		$code = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
		if ( $code === 200 ) {
			$j = json_decode( wp_remote_retrieve_body( $r ), true );
			$out['name']     = sanitize_text_field( isset( $j['title'] ) ? (string) $j['title'] : '' );
			$out['thumb']    = esc_url_raw( isset( $j['thumbnail_url'] ) ? (string) $j['thumbnail_url'] : '' );
			$out['duration'] = isset( $j['duration'] ) ? (int) $j['duration'] : 0;
			$out['shared']   = true;
		} elseif ( $code === 401 || $code === 403 || $code === 404 ) {
			$out['error'] = 'المحتوى غير متاح (خاص أو محذوف أو الرابط خاطئ).';
		}
		return $out;
	}

	/* ملف من مكتبة وسائط هذا الموقع: نقرؤه محليًا */
	$up   = wp_get_upload_dir();
	$base = set_url_scheme( (string) $up['baseurl'], 'https' );
	$u    = set_url_scheme( strtok( $url, '?#' ), 'https' );
	if ( $base !== '' && strpos( $u, $base . '/' ) === 0 ) {
		$out['source'] = 'مكتبة الوسائط';
		$rel  = rawurldecode( ltrim( substr( $u, strlen( $base ) ), '/' ) );
		$file = $up['basedir'] . '/' . $rel;
		if ( strpos( $rel, '..' ) !== false || strpos( $rel, "\0" ) !== false || ! is_file( $file ) ) { $out['error'] = 'الملف غير موجود في مكتبة الوسائط.'; return $out; }
		$out['name'] = sanitize_text_field( wp_basename( $file ) );
		$out['size'] = (int) filesize( $file );
		$ft = wp_check_filetype( $file );
		$out['mime'] = (string) $ft['type'];
		$out['kind'] = wqp_insp_kind( $out['mime'], $out['name'] );
		$out['shared'] = true;
		if ( in_array( $out['kind'], array( 'video', 'audio' ), true ) ) {
			if ( ! function_exists( 'wp_read_video_metadata' ) ) { require_once ABSPATH . 'wp-admin/includes/media.php'; }
			$meta = $out['kind'] === 'audio' ? wp_read_audio_metadata( $file ) : wp_read_video_metadata( $file );
			if ( is_array( $meta ) && ! empty( $meta['length'] ) ) { $out['duration'] = (int) round( (float) $meta['length'] ); }
		}
		return $out;
	}

	/* أي رابط آخر: رأس الاستجابة فقط */
	$out['source'] = $host;
	if ( ! current_user_can( 'upload_files' ) ) { $out['error'] = 'فحص هذا النوع من الروابط متاح للمحررين والكتّاب فقط.'; return $out; }
	if ( ! wqar_net_url_ok( $url ) ) { $out['error'] = 'هذا الرابط لا يمكن فحصه (عنوان داخلي أو منفذ غير معتاد).'; return $out; }
	wqar_net_guard( true );
	$r = wp_safe_remote_head( $url, array( 'timeout' => 6, 'redirection' => 3, 'headers' => $ua ) );
	if ( ! is_wp_error( $r ) && in_array( (int) wp_remote_retrieve_response_code( $r ), array( 403, 405, 501 ), true ) ) {
		$r = wp_safe_remote_get( $url, array( 'timeout' => 6, 'redirection' => 3, 'limit_response_size' => 2048, 'headers' => $ua ) );
	}
	wqar_net_guard( false );
	if ( is_wp_error( $r ) ) { $out['error'] = 'تعذّر الوصول إلى الرابط.'; return $out; }
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( $code < 200 || $code >= 400 ) { $out['error'] = 'الرابط لا يعمل (رمز ' . $code . ').'; return $out; }
	$out['shared'] = true;
	$ct = strtolower( trim( strtok( (string) wp_remote_retrieve_header( $r, 'content-type' ), ';' ) ) );
	$cl = (int) wp_remote_retrieve_header( $r, 'content-length' );
	$cd = (string) wp_remote_retrieve_header( $r, 'content-disposition' );
	$name = '';
	if ( preg_match( '/filename\*?=(?:UTF-8\'\')?"?([^";]+)"?/i', $cd, $m ) ) { $name = rawurldecode( $m[1] ); }
	if ( $name === '' ) { $p = (string) wp_parse_url( $url, PHP_URL_PATH ); if ( preg_match( '~\.[A-Za-z0-9]{2,5}$~', $p ) ) { $name = rawurldecode( wp_basename( $p ) ); } }
	$out['name'] = sanitize_text_field( $name );
	$out['mime'] = sanitize_text_field( $ct );
	$out['size'] = $ct === 'text/html' ? 0 : $cl;
	$out['kind'] = $ct === 'text/html' ? '' : wqp_insp_kind( $ct, $name );
	if ( $ct === 'text/html' ) { $out['page'] = true; }
	return $out;
}

/** تحذيرات المطابقة بين الرابط والحقل */
function wqp_insp_warnings( $d, $want ) {
	$w = array();
	$k = $d['kind'];
	if ( $d['error'] !== '' ) { $w[] = $d['error']; return $w; }
	if ( $k === 'folder' ) { $w[] = 'هذا رابط مجلد وليس ملفًا. افتح الملف نفسه وانسخ رابطه.'; return $w; }
	if ( $d['shared'] === false ) { $w[] = 'الملف غير مشترَك علنًا فلن يراه الزوار. اجعل الوصول «أي شخص لديه الرابط» (عارض).'; }
	$lbl = wqp_insp_kind_label( $k );
	if ( $want === 'video' && $k !== '' && $k !== 'video' ) { $w[] = 'هذا ' . $lbl . ' وليس فيديو.' . ( in_array( $k, array( 'pdf', 'doc' ), true ) ? ' هل تقصد إضافته في الكتب أو الأوراق؟' : ( $k === 'audio' ? ' أضفه في الصوتيات.' : '' ) ); }
	if ( $want === 'audio' && $k !== '' && ! in_array( $k, array( 'audio', 'video' ), true ) ) { $w[] = 'هذا ' . $lbl . ' وليس صوتًا.' . ( in_array( $k, array( 'pdf', 'doc' ), true ) ? ' هل تقصد إضافته في الكتب أو الأوراق؟' : '' ); }
	if ( $want === 'audio' && $k === 'video' ) { $w[] = 'هذا ملف فيديو؛ مكانه المناسب المرئيات، وإلا سيُشغَّل صوته فقط.'; }
	if ( $want === 'file' && in_array( $k, array( 'video', 'audio' ), true ) ) { $w[] = 'هذا ' . $lbl . ' وليس كتابًا أو ملفًا للقراءة. هل تقصد إضافته في ' . ( $k === 'video' ? 'المرئيات' : 'الصوتيات' ) . '؟'; }
	if ( $want === 'file' && $k === 'image' ) { $w[] = 'هذه صورة وليست ملفًا للقراءة. هل تقصد وضعها في حقل الغلاف؟'; }
	if ( $want === 'image' && $k !== '' && ! in_array( $k, array( 'image', 'pdf' ), true ) ) { $w[] = 'الغلاف يجب أن يكون صورة، وهذا ' . $lbl . '.'; }
	if ( ! empty( $d['page'] ) && $want !== 'image' ) { $w[] = 'هذا رابط صفحة ويب وليس ملفًا مباشرًا؛ قد لا يعمل في المشغّل أو القارئ.'; }
	return $w;
}

add_action( 'wp_ajax_wqp_inspect', function () {
	check_ajax_referer( 'wqp_inspect', 'nonce' );
	if ( ! wqp_can() || ! current_user_can( 'edit_posts' ) ) { wp_send_json_error( array( 'msg' => 'غير مصرّح.' ), 403 ); }
	$url  = isset( $_POST['url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['url'] ) ) ) : '';
	$want = isset( $_POST['want'] ) ? sanitize_key( wp_unslash( $_POST['want'] ) ) : '';
	$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
	if ( $url === '' || ! preg_match( '~^https?://~i', $url ) ) { wp_send_json_error( array( 'msg' => 'الرابط غير صالح: يجب أن يبدأ بـ https://' ) ); }
	/* حد للطلبات لكل مستخدم: 120 فحصًا كل 10 دقائق */
	$rk = 'wqp_insp_' . get_current_user_id();
	$rn = (int) get_transient( $rk );
	if ( $rn >= 120 ) { wp_send_json_error( array( 'msg' => 'فحوص كثيرة متتالية؛ انتظر قليلًا.' ), 429 ); }
	set_transient( $rk, $rn + 1, 10 * MINUTE_IN_SECONDS );

	if ( $mode === 'pages' ) {
		if ( ! current_user_can( 'upload_files' ) ) { wp_send_json_error( array( 'msg' => 'عدّ الصفحات تلقائيًا متاح للمحررين والكتّاب فقط؛ أدخل العدد يدويًا.' ), 403 ); }
		$cfg = wqp_insp_cfg();
		if ( ! is_callable( $cfg['pages'] ) ) { wp_send_json_error( array( 'msg' => 'عدّ الصفحات غير متاح.' ) ); }
		$pk = 'wqp_pg_' . md5( $url );
		$n  = get_transient( $pk );
		if ( $n === false ) {
			/* كل عدّ ينزّل الملف كاملًا إلى الخادم: 20 في الساعة لكل مستخدم */
			$dk = 'wqp_pgn_' . get_current_user_id();
			$dn = (int) get_transient( $dk );
			if ( $dn >= 20 ) { wp_send_json_error( array( 'msg' => 'طلبات كثيرة لعدّ الصفحات؛ أدخل العدد يدويًا أو حاول بعد ساعة.' ), 429 ); }
			set_transient( $dk, $dn + 1, HOUR_IN_SECONDS );
			@set_time_limit( 120 );
			$n = call_user_func( $cfg['pages'], $url );
			if ( is_wp_error( $n ) ) { wp_send_json_error( array( 'msg' => $n->get_error_message() ) ); }
			set_transient( $pk, (int) $n, DAY_IN_SECONDS );
		}
		wp_send_json_success( array( 'pages' => (int) $n ) );
	}

	$ck = 'wqp_ins_' . md5( $url );
	$d  = get_transient( $ck );
	if ( ! is_array( $d ) ) {
		$d = wqp_inspect_url( $url );
		if ( $d['error'] === '' ) { set_transient( $ck, $d, 10 * MINUTE_IN_SECONDS ); }
	}
	wp_send_json_success( array(
		'source'   => $d['source'],
		'name'     => $d['name'],
		'title'    => wqp_insp_title( $d['name'] ),
		'kind'     => $d['kind'],
		'kindLbl'  => wqp_insp_kind_label( $d['kind'] ),
		'size'     => $d['size'] ? size_format( $d['size'], 1 ) : '',
		'duration' => wqp_insp_dur( $d['duration'] ),
		'secs'     => (int) $d['duration'],
		'thumb'    => $d['thumb'],
		'shared'   => $d['shared'],
		'warn'     => wqp_insp_warnings( $d, $want ),
		'pdf'      => $d['kind'] === 'pdf',
	) );
} );

/** إعدادات الفاحص للمحرر */
function wqp_inspect_js_cfg() {
	return array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wqp_inspect' ), 'pages' => is_callable( wqp_insp_cfg()['pages'] ) );
}

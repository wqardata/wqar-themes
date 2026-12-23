<?php
/**
 * أساس الموقع: تحديث القالب من GitHub، والبريد، وصفحة الإنقاذ، وحد محاولات الدخول، وإرسال ملفات التنزيل.
 * هذا الملف متطابق في قوالب وقار الثلاثة، والاختلاف كله في inc/site-config.php. ولكل قالب نسخته، فلا يعتمد موقع على آخر.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wq_cfg( $k ) {
	static $c = null;
	if ( $c === null ) { $c = (array) require get_template_directory() . '/inc/site-config.php'; }
	return isset( $c[ $k ] ) ? $c[ $k ] : '';
}
function wq_theme_version() {
	static $v = null;
	if ( $v === null ) { $v = (string) wp_get_theme( get_template() )->get( 'Version' ); }
	return $v;
}
/** صفحة «القالب والنسخ» في لوحة هذا الموقع */
function wq_page_url() { return (string) call_user_func( wq_cfg( 'page_url' ) ); }
function wq_flash( $ok, $msg ) { set_transient( 'wq_flash_' . get_current_user_id(), array( $ok ? 1 : 0, (string) $msg ), 300 ); }
/** صفحة البريد: صفحة مستقلة إن كان للموقع واحدة (mail_page)، وإلا فبطاقة في صفحة «القالب والنسخ» */
function wq_mail_url() { return wq_cfg( 'mail_page' ) !== '' ? (string) call_user_func( wq_cfg( 'mail_page' ) ) : wq_page_url(); }
function wq_back( $ok, $msg, $url = '' ) { wq_flash( $ok, $msg ); wp_safe_redirect( $url !== '' ? $url : wq_page_url() ); exit; }

/* ───────── ملفات التنزيل ───────── */
/** ملف القالب المضغوط سليم ومكتمل؟ يُفحص قبل الإرسال وقبل التثبيت */
function wq_zip_ok( $path, $slug = '' ) {
	clearstatcache( true, $path );
	if ( ! is_file( $path ) || filesize( $path ) < 1000 ) { return false; }
	if ( ! class_exists( 'ZipArchive' ) ) { return true; }
	$slug = $slug !== '' ? $slug : get_template();
	$z    = new ZipArchive();
	if ( $z->open( $path, ZipArchive::CHECKCONS ) !== true ) { return false; }
	$css = $z->getFromName( $slug . '/style.css' );
	$ok  = is_string( $css ) && $css !== '' && $z->locateName( $slug . '/functions.php' ) !== false;
	$z->close();
	return $ok;
}
/** يرسل ملفًا كاملًا للتنزيل على دفعات، بلا أي مخرجات سابقة ولا ضغط من الخادم (كلاهما يقطع الملف أو يفسده) */
function wq_send_file( $path, $name, $delete = false ) {
	$h = @fopen( $path, 'rb' );
	if ( ! $h ) { return false; }
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 0 ); }
	@ini_set( 'zlib.output_compression', '0' );
	if ( function_exists( 'apache_setenv' ) ) { @apache_setenv( 'no-gzip', '1' ); }
	while ( ob_get_level() ) { if ( ! @ob_end_clean() ) { break; } }
	clearstatcache( true, $path );
	nocache_headers();
	header_remove( 'Content-Encoding' );
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . preg_replace( '/[^0-9A-Za-z._-]/', '_', $name ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	while ( ! feof( $h ) ) { echo fread( $h, 65536 ); flush(); } // phpcs:ignore
	fclose( $h );
	if ( $delete ) { @unlink( $path ); }
	exit;
}
/** النسخة المطلوبة في هذا الطلب (تنزيل أو استعادة) لا يحذفها تنظيف النسخ القديمة قبل أن تصل إلى صاحبها */
function wq_requested_backup() {
	foreach ( array( $_POST, $_GET ) as $src ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $src['file'] ) && is_string( $src['file'] ) ) { return basename( wp_unslash( $src['file'] ) ); }
	}
	return '';
}
const WQ_BACKUP_GONE = 'هذه النسخة لم تعد محفوظة لأن نسخًا أحدث حلّت محلها. هذه القائمة محدّثة، فاختر منها.';

/* ───────── التحديث من GitHub ─────────
 * يفحص الموقع فور تنبيهه بعد النشر، وكل ساعة احتياطًا، ويثبّت وحده (التثبيت التلقائي أدناه)، ويعرض ووردبريس التحديث أيضًا (Update URI في style.css). المصدر من ملف صغير منشور (manifest): رقم الإصدار، ورابط الحزمة، وبصمتها.
 * الحزمة تُقبل من مستودعنا وحده، وتُفحص بصمتها ومحتواها قبل أن يمس ووردبريس أي ملف. */
function wq_repo() { $r = (string) wq_cfg( 'repo' ); return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $r ) ? $r : ''; }
function wq_manifest_url() { return (string) apply_filters( 'wq_manifest_url', wq_repo() === '' ? '' : 'https://raw.githubusercontent.com/' . wq_repo() . '/main/manifests/' . get_template() . '.json' ); }
function wq_package_prefix() { return (string) apply_filters( 'wq_package_prefix', 'https://github.com/' . wq_repo() . '/releases/download/' ); }

/** معلومات آخر إصدار، أو WP_Error */
function wq_manifest( $fresh = false ) {
	$url = wq_manifest_url();
	if ( $url === '' ) { return new WP_Error( 'wq_off', 'لم يُضبط مصدر التحديثات بعد.' ); }
	if ( ! $fresh ) { $c = get_site_transient( 'wq_manifest' ); if ( is_array( $c ) && isset( $c['version'] ) ) { return $c; } }
	$r = wp_safe_remote_get( $fresh ? add_query_arg( 't', time(), $url ) : $url, array( 'timeout' => 10, 'limit_response_size' => 20000 ) );
	if ( is_wp_error( $r ) ) { return new WP_Error( 'wq_net', 'تعذّر الاتصال بمصدر التحديثات. حاول بعد قليل.' ); }
	if ( (int) wp_remote_retrieve_response_code( $r ) !== 200 ) { return new WP_Error( 'wq_http', 'مصدر التحديثات لا يستجيب الآن (' . (int) wp_remote_retrieve_response_code( $r ) . ').' ); }
	$d = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $d ) || ! isset( $d['theme'], $d['version'], $d['package'], $d['sha256'] ) || $d['theme'] !== get_template()
		|| ! preg_match( '/^\d+\.\d$/', (string) $d['version'] ) || ! preg_match( '/^[a-f0-9]{64}$/', (string) $d['sha256'] )
		|| strpos( (string) $d['package'], wq_package_prefix() ) !== 0 || strpos( (string) $d['package'], '..' ) !== false ) {
		return new WP_Error( 'wq_bad', 'معلومات التحديث غير صالحة، فتُجوهلت.' );
	}
	$m = array( 'version' => (string) $d['version'], 'package' => (string) $d['package'], 'sha256' => (string) $d['sha256'],
		'url' => 'https://github.com/' . wq_repo() . '/releases', 'notes' => isset( $d['notes'] ) ? sanitize_textarea_field( (string) $d['notes'] ) : '',
		'requires' => isset( $d['requires'] ) ? (string) $d['requires'] : '6.0', 'requires_php' => isset( $d['requires_php'] ) ? (string) $d['requires_php'] : '7.4' );
	set_site_transient( 'wq_manifest', $m, 6 * HOUR_IN_SECONDS );
	return $m;
}
add_filter( 'update_themes_themes.wqargroup.com', function ( $update, $data, $stylesheet ) {
	if ( $stylesheet !== get_template() ) { return $update; }
	$m = wq_manifest();
	if ( is_wp_error( $m ) ) { return $update; }
	return array( 'theme' => $stylesheet, 'version' => $m['version'], 'url' => $m['url'], 'package' => $m['package'], 'requires' => $m['requires'], 'requires_php' => $m['requires_php'] );
}, 10, 3 );
/* ووردبريس لا يسألنا أصلًا إن تعذّر عليه الوصول إلى wordpress.org، فنضيف ما نعرفه من آخر فحص (قراءة محفوظة، بلا اتصال) */
add_filter( 'site_transient_update_themes', function ( $t ) {
	$m = get_site_transient( 'wq_manifest' );
	if ( ! is_array( $m ) || ! version_compare( $m['version'], wq_theme_version(), '>' ) ) { return $t; }
	if ( ! is_object( $t ) ) { $t = new stdClass(); }
	if ( ! isset( $t->response ) || ! is_array( $t->response ) ) { $t->response = array(); }
	$t->response[ get_template() ] = array( 'theme' => get_template(), 'new_version' => $m['version'], 'url' => $m['url'], 'package' => $m['package'], 'requires' => $m['requires'], 'requires_php' => $m['requires_php'] );
	return $t;
} );

/** ننزّل الحزمة بأنفسنا: ثلاث محاولات، ثم فحص البصمة والمحتوى. إن لم تكتمل فلا يتغيّر شيء في الموقع */
add_filter( 'upgrader_pre_download', function ( $reply, $package, $upgrader = null, $extra = array() ) {
	if ( $reply !== false || ! is_string( $package ) || strpos( $package, wq_package_prefix() ) !== 0 ) { return $reply; }
	$m = wq_manifest();
	if ( is_wp_error( $m ) || $m['package'] !== $package ) { $m = wq_manifest( true ); }
	if ( is_wp_error( $m ) || $m['package'] !== $package ) { return new WP_Error( 'wq_old', 'صدر إصدار أحدث أو تغيّرت معلومات التحديث. اضغط «افحص التحديث» ثم أعد المحاولة. لم يتغيّر شيء في الموقع.' ); }
	if ( ! function_exists( 'download_url' ) ) { require_once ABSPATH . 'wp-admin/includes/file.php'; }
	$why = '';
	for ( $i = 1; $i <= 3; $i++ ) {
		$f = download_url( $package, 120 );
		if ( is_wp_error( $f ) ) { $why = $f->get_error_message(); }
		elseif ( ! hash_equals( $m['sha256'], (string) hash_file( 'sha256', $f ) ) ) { $why = 'وصل الملف ناقصًا أو مختلفًا'; @unlink( $f ); }
		elseif ( ! wq_zip_ok( $f ) ) { $why = 'محتوى الملف غير صالح'; @unlink( $f ); }
		else { return $f; }
		if ( $i < 3 ) { sleep( $i ); }
	}
	return new WP_Error( 'wq_dl', 'تعذّر تنزيل الإصدار ' . $m['version'] . ' بعد ثلاث محاولات (' . $why . '). لم يتغيّر شيء في الموقع.' );
}, 10, 4 );
/** لا تحديث بلا نسخة احتياطية سليمة من القالب الحالي */
add_filter( 'upgrader_pre_install', function ( $r, $extra ) {
	if ( is_wp_error( $r ) || ! is_array( $extra ) || ! isset( $extra['theme'] ) || $extra['theme'] !== get_template() ) { return $r; }
	call_user_func( wq_cfg( 'snapshot' ) );
	$act = (string) get_option( wq_cfg( 'active' ), '' );
	$p   = $act !== '' ? (string) call_user_func( wq_cfg( 'backup_path' ), $act ) : '';
	return ( $p !== '' && wq_zip_ok( $p ) ) ? $r : new WP_Error( 'wq_nobackup', 'تعذّر حفظ نسخة احتياطية من القالب الحالي، فأُلغي التحديث ولم يتغيّر شيء.' );
}, 20, 2 );
add_action( 'upgrader_process_complete', function ( $u, $extra ) {
	if ( is_array( $extra ) && isset( $extra['type'] ) && $extra['type'] === 'theme' ) { delete_site_transient( 'wq_manifest' ); if ( function_exists( 'wqr_current_version' ) ) { wq_top_note( wqr_current_version() ); } if ( function_exists( 'opcache_reset' ) ) { @opcache_reset(); } }
}, 10, 2 );

add_action( 'admin_post_wq_check', function () {
	if ( ! current_user_can( 'update_themes' ) ) { wp_die( 'غير مصرّح', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wq_check' );
	$ajax = ! empty( $_POST['ajax'] );
	$m    = wq_manifest( true );
	$bad  = is_wp_error( $m );
	$new  = ! $bad && version_compare( $m['version'], wq_theme_version(), '>' );
	$msg  = $bad ? $m->get_error_message() : ( $new ? 'يوجد إصدار جديد: ' . $m['version'] . '.' : 'القالب محدّث: ' . wq_theme_version() . ' هو آخر إصدار.' );
	if ( $ajax ) { nocache_headers(); wp_send_json( array( 'ok' => ! $bad, 'html' => wq_update_state( $new ? '' : $msg, ! $bad ) ) ); }
	if ( ! $bad ) { delete_site_transient( 'update_themes' ); wp_update_themes(); }
	wq_back( ! $bad, $msg );
} );

/* ───────── التثبيت التلقائي ─────────
 * كل ساعة: إن صدر إصدار أحدث ثُبّت بلا تدخل، بالفحوص والنسخة الاحتياطية نفسها أعلاه. ثم يُفتح الموقع من الخارج، فإن تعطّل أُعيدت النسخة السابقة.
 * wq_top_ver: أعلى إصدار عمل به هذا الموقع. لا يُثبَّت تلقائيًا إلا ما هو أعلى منه، فمن رجع إلى نسخة أقدم لا يُعاد إلى ما تركه. */
function wq_top_note( $v ) { if ( version_compare( $v, (string) get_option( 'wq_top_ver', '0' ), '>' ) ) { update_option( 'wq_top_ver', $v, true ); } }
add_action( 'init', function () {
	wq_top_note( wq_theme_version() );
	if ( ! wp_next_scheduled( 'wq_auto_update' ) ) { wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', 'wq_auto_update' ); }
} );
add_action( 'switch_theme', function () { wp_clear_scheduled_hook( 'wq_auto_update' ); wp_clear_scheduled_hook( 'wq_auto_now' ); } );
/* تحديث ووردبريس التلقائي العام لا يفحص الموقع بعد التثبيت، فنتولى قالبنا وحدنا */
add_filter( 'auto_update_theme', function ( $on, $item ) { return isset( $item->theme ) && $item->theme === get_template() ? false : $on; }, 99, 2 );

/** الموقع يفتح؟ 1 نعم، 0 خطأ من الخادم، -1 لا جواب. الرابط متغيّر حتى لا يأتي الجواب من صفحة محفوظة */
function wq_site_alive() {
	foreach ( array( home_url( '/' ), wp_login_url() ) as $u ) {
		$r = wp_remote_get( add_query_arg( 'wq_health', bin2hex( random_bytes( 5 ) ), $u ), array( 'timeout' => 25, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ), 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
		if ( is_wp_error( $r ) ) { return -1; }
		if ( (int) wp_remote_retrieve_response_code( $r ) >= 500 ) { return 0; }
	}
	return 1;
}
function wq_auto_log( $ok, $to, $msg ) { update_option( 'wq_auto_log', array( 'time' => time(), 'ok' => $ok ? 1 : 0, 'to' => $to, 'msg' => (string) $msg ), false ); }

function wq_auto_run() {
	$m = wq_manifest( true );
	if ( is_wp_error( $m ) || ! version_compare( $m['version'], wq_theme_version(), '>' ) || ! version_compare( $m['version'], (string) get_option( 'wq_top_ver', '0' ), '>' ) || get_transient( 'wq_auto_wait' ) ) { return; }
	if ( ! function_exists( 'wqr_install' ) ) { return; } /* لا تثبيت بلا أداة الرجوع */
	$new = $m['version'];
	if ( ! wp_is_file_mod_allowed( 'automatic_updater' ) ) { wq_auto_log( false, $new, 'تعديل الملفات معطّل في إعدادات الموقع (DISALLOW_FILE_MODS).' ); return; }
	foreach ( array( 'file', 'misc', 'theme', 'class-wp-upgrader' ) as $f ) { require_once ABSPATH . 'wp-admin/includes/' . $f . '.php'; }
	if ( ! WP_Upgrader::create_lock( 'wq_auto', 15 * MINUTE_IN_SECONDS ) ) { return; }
	ignore_user_abort( true );
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 600 ); }
	set_transient( 'wq_auto_wait', 1, 6 * HOUR_IN_SECONDS ); /* إن فشلت المحاولة أو انقطعت فالتالية بعد ست ساعات */
	$fail = function ( $msg ) use ( $new ) { wq_auto_log( false, $new, $msg ); WP_Upgrader::release_lock( 'wq_auto' ); };

	$skin = new class extends Automatic_Upgrader_Skin {
		public $why = '';
		public function error( $e ) { $this->why = is_wp_error( $e ) ? $e->get_error_message() : (string) $e; parent::error( $e ); }
	};
	if ( ! $skin->request_filesystem_credentials( false, get_theme_root() ) ) { $fail( 'الاستضافة لا تسمح للموقع بتعديل ملفاته دون كلمة سر.' ); return; }
	call_user_func( wq_cfg( 'snapshot' ) );
	$bak  = (string) get_option( wq_cfg( 'active' ), '' );
	$path = $bak !== '' ? (string) call_user_func( wq_cfg( 'backup_path' ), $bak ) : '';
	if ( $path === '' || ! wq_zip_ok( $path ) ) { $fail( 'تعذّر حفظ نسخة احتياطية من القالب الحالي، فلم يُثبَّت شيء.' ); return; }

	$was = wq_site_alive();
	$old = wq_theme_version();
	$up  = new Theme_Upgrader( $skin );
	$res = $up->upgrade( get_template() );
	$up->maintenance_mode( false );
	if ( is_wp_error( $res ) || ! $res || wqr_current_version() !== $new ) {
		$fail( is_wp_error( $res ) ? $res->get_error_message() : ( $skin->why !== '' ? $skin->why : 'لم يكتمل التثبيت.' ) );
		return;
	}
	wq_top_note( $new );
	do_action( 'litespeed_purge_all' );
	if ( $was === 1 ) {
		for ( $i = 0; $i < 3; $i++ ) { sleep( 3 ); $now = wq_site_alive(); if ( $now === 1 ) { break; } }
		if ( $now !== 1 ) {
			$copy = dirname( $path ) . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip';
			$err  = @copy( $path, $copy ) ? wqr_install( $copy, $bak ) : 'تعذّر تجهيز النسخة.';
			@unlink( $copy );
			do_action( 'litespeed_purge_all' );
			$msg = $err === '' ? 'تعطّل الموقع بعد تثبيته، فأُعيد القالب إلى ' . $old . ' تلقائيًا.' : 'تعطّل الموقع بعد تثبيته، وتعذّر الرجوع تلقائيًا (' . $err . '). افتح صفحة الإنقاذ: ' . add_query_arg( 'wqar-recover', 1, home_url( '/' ) );
			$fail( $msg );
			wp_mail( get_option( 'admin_email' ), 'لم يُعتمد الإصدار ' . $new . ' من القالب', $msg . "\n\n" . home_url( '/' ) . "\n" );
			return;
		}
	}
	wq_auto_log( true, $new, '' );
	delete_transient( 'wq_auto_wait' );
	WP_Upgrader::release_lock( 'wq_auto' );
}
add_action( 'wq_auto_update', 'wq_auto_run' );

/* ───────── التحديث الفوري ─────────
 * بعد النشر تنبّه أداة النشر الموقع (tools/notify.sh)، فيفحص الآن بدل انتظار موعد الساعة. التنبيه لا يحمل أي معلومة ولا يُؤخذ منه شيء:
 * مصدر الإصدار وفحوصه هي نفسها أعلاه. ومهما كثرت التنبيهات فلا يُقبل إلا واحد كل ثلاث دقائق. */
add_action( 'wq_auto_now', 'wq_auto_run' );
function wq_ping() {
	nocache_headers();
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) { wp_send_json( array( 'status' => 'post-only' ), 405 ); }
	if ( get_transient( 'wq_ping_wait' ) ) { wp_send_json( array( 'status' => 'wait' ) ); }
	set_transient( 'wq_ping_wait', 1, 3 * MINUTE_IN_SECONDS );
	if ( ! wp_next_scheduled( 'wq_auto_now' ) ) { wp_schedule_single_event( time() - 1, 'wq_auto_now' ); }
	spawn_cron(); /* الفحص والتثبيت في الخلفية، فلا ينتظر المرسل ولا يقطعهما انقطاعه */
	wp_send_json( array( 'status' => 'checking' ) );
}
add_action( 'wp_ajax_wq_ping', 'wq_ping' );
add_action( 'wp_ajax_nopriv_wq_ping', 'wq_ping' );

/* ───────── البريد ───────── */
function wq_mail_from() { $e = (string) get_option( 'wq_mail_from', '' ); return is_email( $e ) ? $e : (string) wq_cfg( 'mail' ); }
function wq_mail_name() { $n = trim( (string) get_option( 'wq_mail_name', '' ) ); return $n !== '' ? $n : wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ); }
/** أكد المدير وصول رسالة التجربة؟ قبلها لا يعتمد أي شيء على البريد */
function wq_mail_ready() { return get_option( 'wq_mail_ready' ) === wq_mail_from(); }
/* نغيّر المرسل الافتراضي فقط (wordpress@…)، فإضافة لها مرسلها الخاص تبقى كما هي */
add_filter( 'wp_mail_from', function ( $f ) { return strpos( (string) $f, 'wordpress@' ) === 0 ? wq_mail_from() : $f; }, 5 );
add_filter( 'wp_mail_from_name', function ( $n ) { return $n === 'WordPress' ? wq_mail_name() : $n; }, 5 );
add_action( 'phpmailer_init', function ( $m ) { if ( $m->Sender === '' && $m->From === wq_mail_from() ) { $m->Sender = $m->From; } } ); /* الردود المرتدة تصل إلى بريد الموقع */
add_action( 'wp_mail_failed', function ( $e ) { update_option( 'wq_mail_error', array( time(), mb_substr( wp_strip_all_tags( $e->get_error_message() ), 0, 300 ) ), false ); } );
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$e = get_option( 'wq_mail_error' );
	if ( is_array( $e ) && $e[0] > time() - WEEK_IN_SECONDS ) { echo '<div class="notice notice-warning"><p>تعذّر على الموقع إرسال رسالة بريد (' . esc_html( wp_date( 'j F، H:i', (int) $e[0] ) ) . '). <a href="' . esc_url( wq_mail_url() ) . '">إعدادات البريد</a></p></div>'; }
} );
add_action( 'admin_post_wq_mail', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wq_mail' );
	$do = isset( $_POST['do'] ) && is_string( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	if ( $do === 'off' ) { delete_option( 'wq_mail_ready' ); wq_back( true, 'أُوقف الاعتماد على البريد.', wq_mail_url() ); }
	if ( $do === 'ok' ) {
		if ( get_option( 'wq_mail_tested' ) !== wq_mail_from() ) { wq_back( false, 'أرسل رسالة تجربة أولًا.', wq_mail_url() ); }
		update_option( 'wq_mail_ready', wq_mail_from() ); delete_option( 'wq_mail_error' );
		wq_back( true, 'تم. صار البريد معتمدًا في هذا الموقع.', wq_mail_url() );
	}
	$from = isset( $_POST['from'] ) && is_string( $_POST['from'] ) ? sanitize_email( wp_unslash( $_POST['from'] ) ) : '';
	$to   = isset( $_POST['to'] ) && is_string( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
	if ( ! is_email( $from ) || ! is_email( $to ) ) { wq_back( false, 'اكتب عنوانَي بريد صحيحين.', wq_mail_url() ); }
	update_option( 'wq_mail_from', $from );
	update_option( 'wq_mail_name', isset( $_POST['name'] ) && is_string( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '' );
	delete_option( 'wq_mail_error' );
	$sent = wp_mail( $to, 'رسالة تجربة من ' . wq_mail_name(), "وصلت هذه الرسالة، فالبريد في الموقع يعمل.\n\n" . home_url( '/' ) . "\n" );
	if ( ! $sent ) { $e = get_option( 'wq_mail_error' ); wq_back( false, 'لم تُرسل الرسالة: ' . ( is_array( $e ) ? $e[1] : 'سبب غير معروف' ), wq_mail_url() ); }
	update_option( 'wq_mail_tested', $from, false );
	wq_back( true, 'سلّم الموقع الرسالة إلى خادم البريد. افتح بريدك (والرسائل غير المرغوبة)، فإن وصلت فاضغط «وصلتني الرسالة».', wq_mail_url() );
} );

/* ───────── بطاقات صفحة «القالب والنسخ» ───────── */
/** حال التحديث: المثبّت والجديد وآخر تحديث تلقائي. $msg نتيجة الفحص اليدوي إن جرى الآن */
function wq_update_state( $msg = '', $ok = true ) {
	$h = $msg !== '' ? '<p style="padding:10px 14px;border-radius:8px;color:#14303b;background:' . ( $ok ? '#e6f4ea' : '#fdecea' ) . '">' . esc_html( $msg ) . '</p>' : '';
	$m = wq_manifest_url() === '' ? new WP_Error( 'wq_off', 'لم يُضبط مصدر التحديثات بعد.' ) : get_site_transient( 'wq_manifest' );
	if ( is_wp_error( $m ) ) { return $h . '<p>' . esc_html( $m->get_error_message() ) . '</p>'; }
	if ( is_array( $m ) && version_compare( $m['version'], wq_theme_version(), '>' ) ) {
		$h .= '<p><b>صدر الإصدار ' . esc_html( $m['version'] ) . '.</b> ' . ( version_compare( $m['version'], (string) get_option( 'wq_top_ver', '0' ), '>' ) ? 'سيُثبَّت وحده قريبًا، ويمكنك تثبيته الآن.' : 'لن يُثبَّت تلقائيًا لأن الموقع رجع عنه إلى نسخة أقدم. الإصدار الذي بعده يُثبَّت تلقائيًا.' ) . ' تُحفظ النسخة الحالية قبل التحديث.</p>';
		if ( $m['notes'] !== '' ) { $h .= '<p style="white-space:pre-line">' . esc_html( $m['notes'] ) . '</p>'; }
		if ( ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) ) { $h .= '<p><a class="' . esc_attr( wq_cfg( 'btn' ) ) . '" href="' . esc_url( wp_nonce_url( self_admin_url( 'update.php?action=upgrade-theme&theme=' . rawurlencode( get_template() ) ), 'upgrade-theme_' . get_template() ) ) . '">حدّث الآن</a></p>'; }
	} elseif ( $msg === '' ) { $h .= '<p>يصل الإصدار الجديد ويُثبَّت وحده، فلا يلزمك شيء.</p>'; }
	$log = get_option( 'wq_auto_log' );
	if ( is_array( $log ) && ( $log['ok'] || version_compare( $log['to'], wq_theme_version(), '>' ) ) ) { $h .= '<p>' . ( $log['ok'] ? 'آخر تحديث تلقائي: الإصدار ' : 'لم يُثبَّت الإصدار ' ) . esc_html( $log['to'] ) . '، ' . esc_html( wp_date( 'j F، H:i', (int) $log['time'] ) ) . '. ' . esc_html( $log['msg'] ) . '</p>'; }
	return $h;
}
/** زر الفحص. يعمل في مكانه، وبلا جافاسكربت يعود إلى الصفحة ومعه النتيجة */
function wq_update_button( $class = '' ) {
	if ( ! current_user_can( 'update_themes' ) || wq_manifest_url() === '' ) { return; }
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-wq-check style="margin:0"><input type="hidden" name="action" value="wq_check">' . wp_nonce_field( 'wq_check', '_wpnonce', false, false ) . '<button class="' . esc_attr( $class !== '' ? $class : wq_cfg( 'btn' ) ) . '">افحص التحديث</button></form>'; // phpcs:ignore
}
/** نتيجة الفحص وحال التحديث، تحت الزر */
function wq_update_box() {
	if ( ! current_user_can( 'update_themes' ) ) { return; }
	echo '<div data-wq-state role="status" aria-live="polite" style="flex:1 0 100%;min-width:0">' . wq_update_state() . '</div>'; // phpcs:ignore
	?>
<script>
document.addEventListener("submit", function (e) {
	var f = e.target, box = document.querySelector("[data-wq-state]");
	if (!f.matches || !f.matches("form[data-wq-check]") || !box || !window.fetch) return;
	e.preventDefault();
	var b = f.querySelector("button"), t = b.textContent, d = new FormData(f);
	if (b.disabled) return;
	d.append("ajax", "1"); b.disabled = true; b.textContent = "يفحص…";
	fetch(f.getAttribute("action"), { method: "POST", body: d, credentials: "same-origin" })
		.then(function (r) { return r.json(); })
		.then(function (r) { box.innerHTML = r.html; })
		.catch(function () { box.textContent = "تعذّر الفحص. تأكد من اتصالك، أو أعد فتح الصفحة ثم حاول."; })
		.then(function () { b.disabled = false; b.textContent = t; });
});
</script>
	<?php
}
function wq_cards() {
	$sec = wq_cfg( 'card' ); $btn = wq_cfg( 'btn' ); $act = esc_url( admin_url( 'admin-post.php' ) );
	if ( current_user_can( 'manage_options' ) ) {
		if ( wq_cfg( 'mail_page' ) === '' ) {
		$u = wp_get_current_user(); $in = 'style="display:block;width:100%;max-width:360px;margin:4px 0 12px;padding:8px"';
		echo '<section class="' . esc_attr( $sec ) . '"><h2>بريد الموقع</h2><p>' . esc_html( wq_cfg( 'mail_note' ) ) . '</p><p><b>الحالة:</b> ' . ( wq_mail_ready() ? 'معتمد، وأكدتَ وصول رسالة التجربة.' : 'لم تُؤكَّد التجربة بعد.' ) . '</p>';
		echo '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="wq_mail">' . wp_nonce_field( 'wq_mail', '_wpnonce', false, false ); // phpcs:ignore
		echo '<label>يُرسل من<input type="email" name="from" dir="ltr" required value="' . esc_attr( wq_mail_from() ) . '" ' . $in . '></label>'; // phpcs:ignore
		echo '<label>اسم المرسل<input type="text" name="name" value="' . esc_attr( wq_mail_name() ) . '" ' . $in . '></label>'; // phpcs:ignore
		echo '<label>أرسل التجربة إلى<input type="email" name="to" dir="ltr" required value="' . esc_attr( $u->user_email ) . '" ' . $in . '></label>'; // phpcs:ignore
		echo '<button class="' . esc_attr( $btn ) . '" name="do" value="test">حفظ وإرسال رسالة تجربة</button> ';
		if ( wq_mail_ready() ) { echo '<button class="' . esc_attr( $btn ) . '" name="do" value="off">إيقاف الاعتماد على البريد</button>'; }
		elseif ( get_option( 'wq_mail_tested' ) === wq_mail_from() ) { echo '<button class="' . esc_attr( $btn ) . '" name="do" value="ok">وصلتني الرسالة</button>'; }
		echo '</form></section>';
		}
		$ok = defined( 'WPMU_PLUGIN_DIR' ) && is_file( WPMU_PLUGIN_DIR . '/' . wq_cfg( 'rescue_file' ) );
		echo '<section class="' . esc_attr( $sec ) . '"><h2>إن تعطّل الموقع</h2>';
		if ( $ok ) { echo '<p>عند العطل ترى أنت شاشة فيها السبب وزر الرجوع إلى نسخة سابقة. وإن لم تكن داخلًا بحسابك فافتح هذا الرابط، واحفظه الآن في مكان آمن:</p><p><code dir="ltr" style="user-select:all">' . esc_html( add_query_arg( 'wqar-recover', 1, home_url( '/' ) ) ) . '</code></p>'; }
		else { echo '<p>تعذّر تجهيز صفحة الإنقاذ: الاستضافة لا تسمح بالكتابة في مجلد wp-content/mu-plugins.</p>'; }
		echo '</section>';
	}
}
function wq_flash_html() {
	$f = get_transient( 'wq_flash_' . get_current_user_id() );
	if ( ! is_array( $f ) ) { return; }
	delete_transient( 'wq_flash_' . get_current_user_id() );
	echo '<div role="status" style="padding:12px 16px;border-radius:8px;margin:12px 0;color:#14303b;background:' . ( $f[0] ? '#e6f4ea' : '#fdecea' ) . '">' . esc_html( $f[1] ) . '</div>';
}

/* ───────── صفحة الإنقاذ: تُنسخ إلى mu-plugins فتعمل ولو تعطّل القالب ───────── */
add_action( 'init', function () {
	if ( ! defined( 'WPMU_PLUGIN_DIR' ) ) { return; }
	$src  = get_template_directory() . '/inc/mu-rescue.php';
	$ver  = wq_theme_version() . '-' . (int) @filemtime( $src ) . '-' . (int) @filesize( $src );
	$dest = WPMU_PLUGIN_DIR . '/' . wq_cfg( 'rescue_file' );
	if ( get_option( 'wq_rescue_ver' ) === $ver && is_file( $dest ) ) { return; }
	if ( get_transient( 'wq_rescue_fail' ) === $ver ) { return; } /* استضافة تمنع الكتابة: لا نعيد المحاولة مع كل طلب */
	$code = @file_get_contents( $src );
	if ( ! is_string( $code ) || $code === '' ) { return; }
	$cfg = array();
	foreach ( array( 'td', 'name', 'prefix', 'backups', 'dirkey', 'active', 'restored', 'legacy' ) as $k ) { $cfg[ $k ] = wq_cfg( $k ); }
	$code = str_replace( array( "array( 'WQ_CFG' => 1 )", 'WQ_FILE_VERSION', 'WQ_NAME' ), array( var_export( $cfg, true ), preg_replace( '/[^0-9.]/', '', wq_theme_version() ), wq_cfg( 'name' ) ), $code );
	wp_mkdir_p( WPMU_PLUGIN_DIR );
	/* ملف مؤقت ثم نقل: ملف ناقص في mu-plugins يعطّل الموقع كله */
	$tmp = $dest . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
	if ( @file_put_contents( $tmp, $code ) === strlen( $code ) && @rename( $tmp, $dest ) ) {
		if ( function_exists( 'opcache_invalidate' ) ) { @opcache_invalidate( $dest, true ); }
		update_option( 'wq_rescue_ver', $ver, true ); delete_transient( 'wq_rescue_fail' );
	} else { @unlink( $tmp ); set_transient( 'wq_rescue_fail', $ver, HOUR_IN_SECONDS ); }
}, 1 );
add_action( 'switch_theme', function () {
	if ( wp_get_theme( get_template() )->get( 'TextDomain' ) === wq_cfg( 'td' ) ) { return; }
	if ( defined( 'WPMU_PLUGIN_DIR' ) ) { @unlink( WPMU_PLUGIN_DIR . '/' . wq_cfg( 'rescue_file' ) ); }
	delete_option( 'wq_rescue_ver' );
} );

/* ───────── حماية الدخول ───────── */
/* xmlrpc.php: بوابة قديمة تسمح بتجريب كلمات سر كثيرة في طلب واحد، ولا يستعملها القالب */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array', 999 );
add_filter( 'wp_headers', function ( $h ) { unset( $h['X-Pingback'] ); return $h; } );
remove_action( 'wp_head', 'rsd_link' );
/* أسماء المستخدمين لا تُعرض للزوار: واجهة REST وخريطة الموقع */
add_filter( 'rest_endpoints', function ( $eps ) {
	if ( current_user_can( 'edit_posts' ) ) { return $eps; }
	foreach ( array_keys( $eps ) as $r ) { if ( strpos( $r, '/wp/v2/users' ) === 0 && ( ! is_user_logged_in() || strpos( $r, '/wp/v2/users/me' ) !== 0 ) ) { unset( $eps[ $r ] ); } }
	return $eps;
}, 20 );
add_filter( 'wp_sitemaps_add_provider', function ( $p, $name ) { return $name === 'users' ? false : $p; }, 10, 2 );

if ( wq_cfg( 'login_guard' ) ) {
	add_filter( 'authenticate', function ( $user, $name ) {
		if ( (string) $name === '' || ! function_exists( 'wqr_client_net' ) ) { return $user; }
		$net = wqr_client_net();
		if ( (int) get_transient( 'wq_lf_' . md5( $net . '|' . strtolower( (string) $name ) ) ) >= 8 || (int) get_transient( 'wq_ln_' . md5( $net ) ) >= 20 ) {
			return new WP_Error( 'wq_locked', 'محاولات كثيرة. انتظر ربع ساعة ثم حاول مجددًا.' );
		}
		if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) { return new WP_Error( 'authentication_failed', 'بيانات الدخول غير صحيحة.' ); }
		return $user;
	}, 99, 2 );
	/* العد لكل عنوان، لا لاسم المستخدم وحده: وإلا منع أي غريب المدير من الدخول */
	add_action( 'wp_login_failed', function ( $name, $e = null ) {
		if ( ! function_exists( 'wqr_client_net' ) || ( is_wp_error( $e ) && $e->get_error_code() === 'wq_locked' ) ) { return; }
		$net = wqr_client_net();
		foreach ( array( 'wq_lf_' . md5( $net . '|' . strtolower( (string) $name ) ), 'wq_ln_' . md5( $net ) ) as $k ) { set_transient( $k, (int) get_transient( $k ) + 1, 15 * MINUTE_IN_SECONDS ); }
	}, 10, 2 );
	add_action( 'wp_login', function ( $login ) { if ( function_exists( 'wqr_client_net' ) ) { delete_transient( 'wq_lf_' . md5( wqr_client_net() . '|' . strtolower( (string) $login ) ) ); } } );
}

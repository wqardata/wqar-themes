<?php
/**
 * تحصينات أمنية إضافية للقالب (نتيجة المراجعة الأمنية):
 *  1) رؤوس HTTP أمنية على صفحات الواجهة.
 *  2) حجب نص الدروس المقيّدة عن واجهة REST لمن لا يحق له مشاهدتها.
 *  3) منع كشف أسماء المستخدمين للزوار (REST users و ?author= وصفحات الكتّاب).
 *  4) حد لمحاولات الدخول الفاشلة لكل حساب (إضافةً إلى الحد لكل عنوان IP الموجود في RWM_Login).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- 1) رؤوس أمنية ---------- */
add_action( 'send_headers', function () {
	if ( is_admin() || headers_sent() ) { return; }
	header( 'X-Content-Type-Options: nosniff' );
	/* تم إزالة X-Frame-Options للسماح بعرض الموقع داخل إطار (iframe) */
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()' );
} );
/* صفحات الأعضاء وحدها (الدخول، التسجيل، الاستعادة، حسابي) لا تُعرض داخل إطار من موقع آخر: تمنع خداع النقر
   (مثل إطار شفاف فوق زر «إلغاء الاشتراك») وانتحال نموذج الدخول. بقية الموقع يبقى قابلًا للتضمين كما أراد التصميم.
   موقع وقار وحده مسموح: تطبيقه يعرض رواق داخله (شريط المجموعة).
   لإضافة مواقع موثوقة: الفلتر rw_frame_ancestors (مثال: "'self' https://app.example.com"). */
add_action( 'template_redirect', function () {
	if ( headers_sent() || ! is_singular() ) { return; }
	$p = get_queried_object();
	if ( ! $p || empty( $p->post_content ) ) { return; }
	foreach ( array( 'rw_login', 'rw_register', 'rw_recover', 'rw_profile' ) as $sc ) {
		if ( has_shortcode( $p->post_content, $sc ) ) {
			header( 'Content-Security-Policy: frame-ancestors ' . apply_filters( 'rw_frame_ancestors', "'self' https://www.wqargroup.com" ) );
			return;
		}
	}
}, 0 );

/* ---------- 2) نص الدرس المقيّد لا يُسرَّب عبر REST ---------- */
add_filter( 'rest_prepare_rw_lesson', function ( $response, $post ) {
	if ( ! function_exists( 'rw_can_view_lesson' ) || rw_can_view_lesson( $post ) ) { return $response; }
	$d = $response->get_data();
	foreach ( array( 'content', 'excerpt' ) as $k ) {
		if ( isset( $d[ $k ] ) ) { $d[ $k ] = array( 'rendered' => '', 'protected' => true ); }
	}
	$response->set_data( $d );
	return $response;
}, 10, 2 );

/* ---------- سمات مشغّلات القالب لا تُكتب في المحتوى ----------
 * سكربتات القالب تقرأ سمات مثل data-rw-fallback وdata-embed وdata-rw-pv وتبني منها إطارات ونوافذ.
 * ووردبريس يسمح لأي كاتب (حتى المساهم) بكتابة أي سمة data-*، فتُحذف هذه السمات تحديدًا عند حفظ محتوى
 * من لا يملك unfiltered_html (القالب يولّدها بنفسه وقت العرض، فلا يفقد المحتوى شيئًا). */
add_filter( 'pre_kses', function ( $content ) {
	if ( ! is_string( $content ) || stripos( $content, 'data-' ) === false ) { return $content; }
	if ( ! doing_filter( 'content_save_pre' ) && ! doing_filter( 'content_filtered_save_pre' ) && ! doing_filter( 'excerpt_save_pre' ) ) { return $content; }
	/* داخل الوسوم فقط، فلا يُمس نص المقال */
	return preg_replace_callback( '/<[a-z][^>]*>/i', function ( $m ) {
		return preg_replace( '/\s+data-(?:rw[\w-]*|embed|alt|src|drive|dl|kind)(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+))?/i', '', $m[0] );
	}, $content );
}, 10 );

/* ---------- 3) لا كشف لأسماء المستخدمين للزوار ---------- */
add_filter( 'rest_endpoints', function ( $eps ) {
	if ( is_user_logged_in() ) { return $eps; }
	foreach ( array_keys( $eps ) as $route ) {
		if ( strpos( $route, '/wp/v2/users' ) === 0 ) { unset( $eps[ $route ] ); }
	}
	return $eps;
} );
add_action( 'template_redirect', function () {
	if ( is_user_logged_in() ) { return; }
	if ( is_author() || ( isset( $_GET['author'] ) && $_GET['author'] !== '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 0 );

/* ---------- 4) حد المحاولات الفاشلة لكل حساب (15 دقيقة) ----------
 * كان القفل على الحساب كله: فيكفي أي شخص أن يرسل 10 كلمات سر خاطئة كل ربع ساعة ليمنع صاحب الحساب (حتى المدير) من الدخول.
 * الآن طبقتان:
 *  أ) الحساب + العنوان: 10 محاولات فاشلة من العنوان نفسه تقفل الحساب على ذلك العنوان وحده؛ صاحب الحساب من عنوانه يدخل عاديًا.
 *  ب) الحساب من كل العناوين: 60 محاولة فاشلة تقفله عن الجميع، ضد التخمين الموزَّع على عناوين كثيرة
 *     (تحتاج شبكة كبيرة من العناوين لتعطيل حساب، بدل 10 طلبات من أي جهاز).
 * المحاولات المرفوضة بسبب القفل نفسه لا تُحتسب، فلا يُمدَّد القفل بطلب واحد كل ربع ساعة.
 * خلف Cloudflare أو وسيط: كل الزوار يظهرون بعنوان الوسيط؛ استخدم الفلتر rw_client_ip لإرجاع العنوان الحقيقي. */
const RW_SEC_LOGIN_MAX     = 10;  /* لكل حساب + عنوان */
const RW_SEC_LOGIN_MAX_ALL = 60;  /* لكل حساب من كل العناوين */
const RW_SEC_LOGIN_WIN     = 900;

/**
 * عنوان الزائر الحقيقي. الافتراضي REMOTE_ADDR (صحيح في الاستضافة المشتركة العادية).
 * إن كان الطلب قادمًا فعلًا من خوادم Cloudflare (REMOTE_ADDR ضمن نطاقاتها المنشورة) يُؤخذ CF-Connecting-IP،
 * وإلا يُتجاهل هذا الرأس لأن أي زائر يستطيع تزويره. لوسيط آخر: الفلتر rw_client_ip.
 */
function rw_sec_ip() {
	static $ip = null;
	if ( $ip !== null ) { return $ip; }
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && rw_sec_ip_in_cloudflare( $ip ) ) {
		$cf = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) { $ip = $cf; }
	}
	$ip = (string) apply_filters( 'rw_client_ip', $ip );
	return $ip;
}
/**
 * مفتاح العنوان لحدود المحاولات: IPv4 كما هو، وIPv6 بنطاقه /64
 * (الجهاز الواحد يملك عادةً نطاق /64 كاملًا، فلو عُدّ كل عنوان وحده لسقطت كل الحدود بتغيير العنوان).
 */
function rw_sec_ip_key() {
	$ip  = rw_sec_ip();
	$bin = ( $ip !== '' && strpos( $ip, ':' ) !== false ) ? @inet_pton( $ip ) : false;
	if ( $bin !== false && strlen( $bin ) === 16 ) {
		/* IPv4 داخل IPv6 (::ffff:1.2.3.4) يُعامل كعنوان IPv4 */
		if ( substr( $bin, 0, 12 ) === str_repeat( chr( 0 ), 10 ) . chr( 255 ) . chr( 255 ) ) { return inet_ntop( substr( $bin, 12 ) ); }
		return inet_ntop( substr( $bin, 0, 8 ) . str_repeat( chr( 0 ), 8 ) ) . '/64';
	}
	return $ip;
}
/** هل العنوان ضمن نطاقات Cloudflare المنشورة (cloudflare.com/ips)؟ */
function rw_sec_ip_in_cloudflare( $ip ) {
	$bin = @inet_pton( (string) $ip );
	if ( $bin === false ) { return false; }
	$ranges = array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
		'190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
		'104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
	);
	foreach ( $ranges as $r ) {
		list( $net, $bits ) = explode( '/', $r );
		$nb = inet_pton( $net );
		if ( strlen( $nb ) !== strlen( $bin ) ) { continue; }
		$bits  = (int) $bits;
		$bytes = intdiv( $bits, 8 );
		if ( substr( $bin, 0, $bytes ) !== substr( $nb, 0, $bytes ) ) { continue; }
		$rem = $bits % 8;
		if ( $rem === 0 ) { return true; }
		$mask = chr( ( 0xFF << ( 8 - $rem ) ) & 0xFF );
		if ( ( $bin[ $bytes ] & $mask ) === ( $nb[ $bytes ] & $mask ) ) { return true; }
	}
	return false;
}
/** معرّف ثابت للحساب: البريد واسم المستخدم لنفس الحساب يشتركان في العدّاد */
function rw_sec_login_ident( $ident ) {
	$ident = strtolower( trim( (string) $ident ) );
	if ( $ident === '' ) { return ''; }
	$u = is_email( $ident ) ? get_user_by( 'email', $ident ) : get_user_by( 'login', $ident );
	return $u ? 'id' . $u->ID : $ident;
}
/** مفتاحا العدّادين: [ الحساب+العنوان، الحساب كله ] */
function rw_sec_login_keys( $ident ) {
	$id = rw_sec_login_ident( $ident );
	if ( $id === '' ) { return array(); }
	return array( 'rw_ulf_' . md5( $id . '|' . rw_sec_ip_key() ), 'rw_ulfa_' . md5( $id ) );
}
/* حد العنوان لكل الحسابات معًا (15 محاولة فاشلة في الساعة). كان في نموذج دخول القالب وحده،
   فكان يُتجاوز بإرسال الطلب إلى wp-login.php أو xmlrpc.php مباشرة؛ الآن في مسار الدخول نفسه فيشمل كل الطرق. */
const RW_SEC_IP_MAX = 15;
function rw_sec_ip_fail_key() { return 'rwm_lf_' . md5( rw_sec_ip_key() ); }

/* «جهاز معروف»: بعد دخول ناجح يُحفظ في المتصفح ختم موقَّع لذلك الحساب. القفل العام للحساب (من كل العناوين)
   لا يمنع صاحب الحساب من جهازه المعروف؛ فلا يستطيع أحد أن يحبس المدير خارج موقعه بمحاولات خاطئة موزَّعة.
   (الحد لكل عنوان يبقى ساريًا على الجميع.) */
const RW_SEC_KD_COOKIE = 'rw_kd';
function rw_sec_kd_sig( $uid ) {
	$u = get_userdata( (int) $uid );
	/* مرتبط ببصمة كلمة السر: تغييرها يُبطل ختم كل الأجهزة */
	return hash_hmac( 'sha256', 'kd|' . (int) $uid . '|' . ( $u ? substr( (string) $u->user_pass, -12 ) : '' ), wp_salt( 'auth' ) );
}
function rw_sec_kd_ok( $uid ) {
	if ( ! $uid || empty( $_COOKIE[ RW_SEC_KD_COOKIE ] ) ) { return false; }
	foreach ( explode( '.', (string) $_COOKIE[ RW_SEC_KD_COOKIE ] ) as $sig ) {
		if ( hash_equals( rw_sec_kd_sig( $uid ), $sig ) ) { return true; }
	}
	return false;
}

add_filter( 'authenticate', function ( $user, $username ) {
	if ( (string) $username === '' ) { return $user; }
	/* صاحب الحساب بكلمة سره الصحيحة ومن جهاز سبق أن دخل منه: لا تمنعه أي من القيود،
	   وإلا استطاع أي أحد خلف وسيط أو شبكة مشتركة أن يحبس المدير خارج موقعه بمحاولات خاطئة. */
	if ( $user instanceof WP_User && rw_sec_kd_ok( $user->ID ) ) { return $user; }
	if ( (int) get_transient( rw_sec_ip_fail_key() ) >= RW_SEC_IP_MAX ) {
		return new WP_Error( 'rw_locked', 'محاولات فاشلة كثيرة من هذا الجهاز. حاول بعد ساعة.' );
	}
	$k = rw_sec_login_keys( $username );
	if ( ! $k ) { return $user; }
	$locked = (int) get_transient( $k[0] ) >= RW_SEC_LOGIN_MAX;
	if ( ! $locked && (int) get_transient( $k[1] ) >= RW_SEC_LOGIN_MAX_ALL ) {
		$id     = rw_sec_login_ident( $username );
		$locked = ! ( strpos( $id, 'id' ) === 0 && rw_sec_kd_ok( (int) substr( $id, 2 ) ) );
	}
	if ( $locked ) {
		return new WP_Error( 'rw_locked', 'محاولات كثيرة على هذا الحساب. حاول بعد 15 دقيقة، أو استعد كلمة السر.' );
	}
	return $user;
}, 99, 2 );

/* رسالة واحدة لكل أخطاء الدخول، فلا تكشف صفحة ووردبريس أن اسم المستخدم أو البريد مسجّل */
add_filter( 'authenticate', function ( $user ) {
	if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
		return new WP_Error( 'authentication_failed', '<strong>خطأ:</strong> بيانات الدخول غير صحيحة.' );
	}
	return $user;
}, 100 );
add_action( 'wp_login_failed', function ( $username, $error = null ) {
	if ( is_wp_error( $error ) && $error->get_error_code() === 'rw_locked' ) { return; }
	foreach ( rw_sec_login_keys( $username ) as $k ) {
		set_transient( $k, (int) get_transient( $k ) + 1, RW_SEC_LOGIN_WIN );
	}
	/* عدّاد العنوان: لا يُصفَّر عند النجاح (وإلا جرّب المهاجم على حسابات غيره ثم دخل بحسابه فبدأ العد من جديد) */
	$ik = rw_sec_ip_fail_key();
	set_transient( $ik, (int) get_transient( $ik ) + 1, HOUR_IN_SECONDS );
}, 10, 2 );
add_action( 'wp_login', function ( $login, $user = null ) {
	$k = rw_sec_login_keys( $login );
	if ( $k ) { delete_transient( $k[0] ); } /* عدّاد الحساب كله لا يُصفَّر بدخول ناجح من عنوان واحد؛ ينتهي وحده */
	if ( $user instanceof WP_User && ! headers_sent() ) {
		/* ختم الجهاز المعروف (حتى 5 حسابات على الجهاز نفسه) */
		$old  = isset( $_COOKIE[ RW_SEC_KD_COOKIE ] ) ? (string) $_COOKIE[ RW_SEC_KD_COOKIE ] : '';
		$sigs = array_filter( explode( '.', $old ), function ( $x ) { return (bool) preg_match( '/^[a-f0-9]{64}$/', $x ); } );
		$sigs = array_slice( array_values( array_unique( array_merge( array( rw_sec_kd_sig( $user->ID ) ), $sigs ) ) ), 0, 5 );
		$path = COOKIEPATH ? COOKIEPATH : '/';
		if ( PHP_VERSION_ID >= 70300 ) {
			setcookie( RW_SEC_KD_COOKIE, implode( '.', $sigs ), array( 'expires' => time() + 180 * DAY_IN_SECONDS, 'path' => $path, 'domain' => COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		} else {
			setcookie( RW_SEC_KD_COOKIE, implode( '.', $sigs ), time() + 180 * DAY_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), true );
		}
	}
}, 10, 2 );

/* العضو لا يغيّر كلمة سره أو بريده عبر REST (/wp/v2/users/me) دون كلمة السر الحالية:
   التغيير من صفحة الملف الشخصي في القالب فقط، وهي تطلب كلمة السر الحالية. */
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( is_wp_error( $response ) || current_user_can( 'edit_users' ) ) { return $response; }
	$cb = is_array( $handler ) && isset( $handler['callback'] ) ? $handler['callback'] : null;
	$is_user_update = is_array( $cb ) && isset( $cb[0], $cb[1] ) && $cb[0] instanceof WP_REST_Users_Controller && in_array( $cb[1], array( 'update_item', 'update_current_item' ), true );
	if ( ! $is_user_update && ! preg_match( '#^/wp/v2/users/(me|\d+)/?$#i', (string) $request->get_route() ) ) { return $response; }
	if ( ! in_array( strtoupper( $request->get_method() ), array( 'POST', 'PUT', 'PATCH' ), true ) ) { return $response; }
	if ( $request->get_param( 'password' ) !== null ) { return new WP_Error( 'rw_forbidden', 'غيّر كلمة السر من صفحة حسابك.', array( 'status' => 403 ) ); }
	$email = $request->get_param( 'email' );
	if ( $email !== null ) {
		$u = wp_get_current_user();
		if ( strtolower( (string) $email ) !== strtolower( (string) $u->user_email ) ) { return new WP_Error( 'rw_forbidden', 'لا يمكن تغيير البريد من هنا.', array( 'status' => 403 ) ); }
	}
	return $response;
}, 10, 3 );

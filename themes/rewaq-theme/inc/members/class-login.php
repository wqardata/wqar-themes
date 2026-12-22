<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * تسجيل الدخول من واجهة الموقع (بدل صفحة wp-login.php):
 *  - الصفحة تُنشأ تلقائيًا (الرابط /login/) وفيها الاختصار [rw_login].
 *  - كل رابط دخول في القالب أو في وورد برس (wp_login_url) يشير إليها، وصفحة wp-login.php المعتادة تُحوَّل إليها.
 *  - نسيان كلمة السر له صفحة محلية أيضًا: RWM_Recover (الرابط /lost-password/).
 */
class RWM_Login {
	const PAGE_OPT       = 'rwm_login_page';
	const MAX_FAILS_HOUR = 15;

	public static function init() {
		add_shortcode( 'rw_login', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_post_nopriv_rwm_login', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_rwm_login', array( __CLASS__, 'handle' ) );
		add_filter( 'login_url', array( __CLASS__, 'filter_url' ), 10, 3 );
		add_action( 'login_form_login', array( __CLASS__, 'redirect_core_login' ) );
		add_action( 'after_switch_theme', array( __CLASS__, 'ensure_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_page' ) );
	}

	/* ---------- الصفحة والرابط ---------- */
	public static function ensure_page() {
		$id = (int) get_option( self::PAGE_OPT );
		if ( $id && get_post_status( $id ) === 'publish' ) { return; }
		$old = get_page_by_path( 'login' );
		if ( $old && $old->post_status === 'publish' && has_shortcode( $old->post_content, 'rw_login' ) ) {
			update_option( self::PAGE_OPT, (int) $old->ID, true );
			return;
		}
		$new = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'تسجيل الدخول',
			'post_name'    => 'login',
			'post_content' => '[rw_login]',
		), true );
		if ( $new && ! is_wp_error( $new ) ) { update_option( self::PAGE_OPT, (int) $new, true ); }
	}

	/** رابط صفحة الدخول (فارغ إن لم تُنشأ بعد). $redirect: صفحة يعود إليها بعد الدخول */
	public static function url( $redirect = '' ) {
		$id = (int) get_option( self::PAGE_OPT );
		if ( ! $id || get_post_status( $id ) !== 'publish' ) { return ''; }
		$u = get_permalink( $id );
		if ( ! $u ) { return ''; }
		return $redirect !== '' ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $u ) : $u;
	}

	public static function filter_url( $url, $redirect = '', $force_reauth = false ) {
		if ( $force_reauth ) { return $url; }
		$u = self::url( (string) $redirect );
		return $u !== '' ? $u : $url;
	}

	/** صفحة الدخول الافتراضية في وورد برس تُحوَّل إلى صفحتنا (طلبات GET العادية فقط) */
	public static function redirect_core_login() {
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) { return; }
		if ( is_user_logged_in() ) { return; }
		foreach ( array( 'interim-login' ) as $k ) { /* نافذة انتهاء الجلسة داخل لوحة التحكم تحتاج صفحة وورد برس */
			if ( isset( $_GET[ $k ] ) ) { return; }
		}
		$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
		$u        = self::url( $redirect );
		if ( $u !== '' ) { wp_safe_redirect( $u ); exit; }
	}

	/* ---------- النموذج ---------- */
	public static function shortcode() {
		if ( is_user_logged_in() ) {
			return '<p class="rw-reg__note">أنت مسجّل دخولك بالفعل. <a href="' . esc_url( home_url( '/' ) ) . '">العودة للرئيسية</a></p>';
		}
		wp_enqueue_style( 'rewaq-members', get_template_directory_uri() . '/assets/members.css', array( 'rewaq-style' ), RWM_VERSION );
		wp_enqueue_script( 'rewaq-pw-toggle', get_template_directory_uri() . '/assets/pw-toggle.js', array(), RWM_VERSION, true );

		$errors = array();
		$old    = '';
		if ( ! empty( $_GET['rwm_le'] ) ) {
			$key = sanitize_key( wp_unslash( $_GET['rwm_le'] ) );
			$d   = get_transient( 'rwm_log_' . $key );
			if ( is_array( $d ) ) {
				$errors = isset( $d['errors'] ) ? (array) $d['errors'] : array();
				$old    = isset( $d['old'] ) ? (string) $d['old'] : '';
				delete_transient( 'rwm_log_' . $key );
			}
		}
		$redirect = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : '';
		$reg      = class_exists( 'RWM_Register' ) ? RWM_Register::url( $redirect ) : '';

		ob_start();
		echo '<div class="rw-reg">';
		if ( isset( $_GET['rwm_msg'] ) && $_GET['rwm_msg'] === 'reset' ) {
			echo '<div class="rw-reg__ok" role="status">تم تغيير كلمة السر. سجّل دخولك بها الآن.</div>';
		}
		if ( $errors ) {
			echo '<div class="rw-reg__errors" role="alert"><ul>';
			foreach ( $errors as $e ) { echo '<li>' . esc_html( $e ) . '</li>'; }
			echo '</ul></div>';
		}
		echo '<form class="rw-reg__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="rwm_login">';
		if ( $redirect !== '' ) { echo '<input type="hidden" name="redirect_to" value="' . esc_url( $redirect ) . '">'; }

		echo '<p class="rw-reg__row"><label for="rwm_log">البريد الإلكتروني أو اسم المستخدم</label>'
			. '<input type="text" id="rwm_log" name="rwm_log" value="' . esc_attr( $old ) . '" required autocomplete="username" dir="ltr"></p>';
		echo '<p class="rw-reg__row"><label for="rwm_pwd">كلمة السر</label>'
			. '<input type="password" id="rwm_pwd" name="rwm_pwd" required autocomplete="current-password" dir="ltr"></p>';
		echo '<p class="rw-reg__check"><label><input type="checkbox" name="rwm_remember" value="1" checked> تذكّرني على هذا الجهاز</label></p>';
		echo '<p><button type="submit" class="rw-btn rw-reg__submit">تسجيل الدخول</button></p>';

		echo '<p class="rw-reg__links">';
		if ( $reg !== '' ) { echo 'ليس لديك حساب؟ <a href="' . esc_url( $reg ) . '">أنشئ حسابًا</a> · '; }
		echo '<a href="' . esc_url( wp_lostpassword_url() ) . '">نسيت كلمة السر؟</a></p>';
		echo '</form></div>';
		return ob_get_clean();
	}

	/* ---------- المعالجة ---------- */
	private static function back( array $errors, $old, $redirect ) {
		$base = self::url();
		if ( $base === '' ) { $base = home_url( '/' ); }
		$key = strtolower( wp_generate_password( 16, false, false ) ); /* حروف صغيرة فقط ليطابق sanitize_key */
		set_transient( 'rwm_log_' . $key, array( 'errors' => $errors, 'old' => $old ), 300 );
		$args = array( 'rwm_le' => $key );
		if ( $redirect !== '' ) { $args['redirect_to'] = rawurlencode( $redirect ); }
		wp_safe_redirect( add_query_arg( $args, $base ) );
		exit;
	}

	public static function handle() {
		if ( is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }

		$g        = function ( $k ) { return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; };
		$redirect = wp_validate_redirect( esc_url_raw( (string) $g( 'redirect_to' ) ), '' );
		$login    = trim( sanitize_text_field( (string) $g( 'rwm_log' ) ) );
		$pass     = (string) $g( 'rwm_pwd' );

		if ( $login === '' || $pass === '' ) {
			self::back( array( 'اكتب البريد أو اسم المستخدم وكلمة السر.' ), $login, $redirect );
		}

		/* نموذج من موقع آخر لا يُدخل الزائر بحساب غيره (Login CSRF): المصدر إن أُرسل يجب أن يكون هذا الموقع */
		$src = ! empty( $_SERVER['HTTP_ORIGIN'] ) ? (string) $_SERVER['HTTP_ORIGIN'] : ( ! empty( $_SERVER['HTTP_REFERER'] ) ? (string) $_SERVER['HTTP_REFERER'] : '' );
		if ( $src !== '' && strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			self::back( array( 'تعذّر التحقق من مصدر الطلب. أعد المحاولة من صفحة الدخول.' ), $login, $redirect );
		}
		/* حد المحاولات الفاشلة لكل عنوان صار في مسار الدخول نفسه (inc/security.php) فيشمل wp-login.php وxmlrpc.php */

		$user = wp_signon( array(
			'user_login'    => $login,
			'user_password' => $pass,
			'remember'      => ! empty( $_POST['rwm_remember'] ),
		), '' );

		if ( is_wp_error( $user ) ) {
			$common = array( 'invalid_username', 'incorrect_password', 'invalid_email', 'empty_username', 'empty_password', 'authentication_failed' );
			$msg    = in_array( $user->get_error_code(), $common, true )
				? 'بيانات الدخول غير صحيحة. تأكد من البريد وكلمة السر.'
				: wp_strip_all_tags( $user->get_error_message() );
			self::back( array( $msg ), $login, $redirect );
		}

		/* لا نصفّر عدّاد العنوان عند النجاح: وإلا أمكن للمهاجم أن يجرّب 14 كلمة سر على حسابات غيره ثم يدخل بحسابه هو
		   فيبدأ العد من جديد، فيسقط حد المحاولات لكل عنوان. العدّاد ينتهي وحده بعد ساعة. */
		wp_safe_redirect( wp_validate_redirect( $redirect, home_url( '/' ) ) );
		exit;
	}
}

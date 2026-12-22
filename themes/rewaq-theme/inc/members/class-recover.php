<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * استعادة كلمة السر من واجهة الموقع (بدل صفحة wp-login.php). الصفحة تُنشأ تلقائيًا (الرابط /lost-password/) وفيها الاختصار [rw_recover]:
 *  ١) يكتب الزائر بريده أو اسم المستخدم فتظهر له أسئلته الأمنية (RWM_SecQ).
 *  ٢) إن أجاب عنها كلها بصحة يُصدر القالب مفتاح إعادة التعيين نفسه ويفتح نموذج كلمة السر الجديدة، ثم يعود إلى صفحة الدخول. لا يُرسل أي بريد.
 *  متى أكّد المدير أن بريد الموقع يعمل (لوحة القالب ← بريد الموقع) تُرسل الاستعادة رابطًا إلى بريد الحساب بدل الأسئلة، ويشمل ذلك المديرين.
 *  - لا تكشف الصفحة إن كان الحساب موجودًا (أسئلة وهمية ثابتة لحساب غير موجود أو بلا أسئلة، وتوقيت متقارب).
 *  - استعادة وورد برس الأصلية بالبريد (wp-login.php?action=lostpassword) محجوبة؛ للطوارئ الثابت RWM_ALLOW_EMAIL_RESET في wp-config.php.
 *  - عند العجز يظهر رابط تيليجرام، ويصدر المدير رابط إعادة تعيين من لوحة الأعضاء.
 */
class RWM_Recover {
	const PAGE_OPT      = 'rwm_recover_page';
	const MAX_REQ_HOUR  = 8;
	const MAX_ANS_HOUR  = 20; /* محاولات إجابة لكل IP في الساعة */

	public static function init() {
		add_shortcode( 'rw_recover', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_post_nopriv_rwm_recover_req', array( __CLASS__, 'handle_request' ) );
		add_action( 'admin_post_rwm_recover_req', array( __CLASS__, 'handle_request' ) );
		add_action( 'admin_post_nopriv_rwm_recover_ans', array( __CLASS__, 'handle_answers' ) );
		add_action( 'admin_post_rwm_recover_ans', array( __CLASS__, 'handle_answers' ) );
		add_action( 'admin_post_nopriv_rwm_recover_set', array( __CLASS__, 'handle_reset' ) );
		add_action( 'admin_post_rwm_recover_set', array( __CLASS__, 'handle_reset' ) );
		add_filter( 'lostpassword_url', array( __CLASS__, 'filter_url' ), 10, 2 );
		add_filter( 'retrieve_password_message', array( __CLASS__, 'mail_message' ), 10, 4 );
		add_filter( 'retrieve_password_title', array( __CLASS__, 'mail_title' ), 10, 1 );
		add_action( 'login_form_lostpassword', array( __CLASS__, 'redirect_core' ) );
		add_action( 'login_form_retrievepassword', array( __CLASS__, 'redirect_core' ) );
		add_action( 'login_form_rp', array( __CLASS__, 'redirect_core_rp' ) );
		add_action( 'after_switch_theme', array( __CLASS__, 'ensure_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_page' ) );
		add_action( 'template_redirect', array( __CLASS__, 'page_headers' ), 0 );
		add_filter( 'allow_password_reset', array( __CLASS__, 'allow_core_reset' ), 10, 1 );
	}

	/** استعادة وورد برس الأصلية بالبريد محجوبة افتراضيًا. للطوارئ فقط (مثل مدير وحيد نسي كلمته) ضع في wp-config.php:
	 *  define( 'RWM_ALLOW_EMAIL_RESET', true );  ثم أزلها بعد الاستعادة. */
	public static function core_email_allowed() { return defined( 'RWM_ALLOW_EMAIL_RESET' ) && RWM_ALLOW_EMAIL_RESET; }

	/** يُفعَّل مؤقتًا فقط أثناء إصدار مفتاح من كود القالب نفسه (زر المدير ومسار الأسئلة الأمنية) */
	private static $internal_key = false;

	public static function allow_core_reset( $allow ) {
		if ( self::$internal_key ) { return true; }
		return self::core_email_allowed() ? $allow : false;
	}

	/** يصدر مفتاح إعادة تعيين دون أن يفتح باب بريد وورد برس الأصلي */
	public static function issue_key( $user ) {
		self::$internal_key = true;
		$key = get_password_reset_key( $user );
		self::$internal_key = false;
		return $key;
	}

	/** صفحة الاستعادة: لا تُخزَّن مؤقتًا (فيها مفاتيح وجلسات)، ولا يُرسَل رابطها كمرجع (Referer) إلى مواقع أخرى */
	public static function page_headers() {
		$id = (int) get_option( self::PAGE_OPT );
		$ids = array_filter( array_map( 'intval', array( $id, get_option( 'rwm_login_page' ), get_option( 'rwm_register_page' ) ) ) ); /* صفحتا الدخول والتسجيل فيهما رموز مؤقتة كذلك */
		if ( ! $ids || ! is_page( $ids ) ) { return; }
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
		nocache_headers();
		if ( ! headers_sent() ) { header( 'Referrer-Policy: no-referrer' ); }
	}

	/* ---------- الصفحة والرابط ---------- */
	public static function ensure_page() {
		$id = (int) get_option( self::PAGE_OPT );
		if ( $id && get_post_status( $id ) === 'publish' ) { return; }
		$old = get_page_by_path( 'lost-password' );
		if ( $old && $old->post_status === 'publish' && has_shortcode( $old->post_content, 'rw_recover' ) ) {
			update_option( self::PAGE_OPT, (int) $old->ID, true );
			return;
		}
		$new = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'استعادة كلمة السر',
			'post_name'    => 'lost-password',
			'post_content' => '[rw_recover]',
		), true );
		if ( $new && ! is_wp_error( $new ) ) { update_option( self::PAGE_OPT, (int) $new, true ); }
	}

	/** رابط الصفحة (فارغ إن لم تُنشأ بعد). $args: وسائط جاهزة الترميز تُضاف إلى الرابط */
	public static function url( array $args = array() ) {
		$id = (int) get_option( self::PAGE_OPT );
		if ( ! $id || get_post_status( $id ) !== 'publish' ) { return ''; }
		$u = get_permalink( $id );
		if ( ! $u ) { return ''; }
		return $args ? add_query_arg( $args, $u ) : $u;
	}

	public static function filter_url( $url, $redirect = '' ) {
		$u = self::url();
		return $u !== '' ? $u : $url;
	}

	/** صفحة «نسيت كلمة السر» في وورد برس (عرضًا وإرسالًا) تُحوَّل إلى صفحتنا، فلا يُرسل بريد استعادة */
	public static function redirect_core() {
		if ( self::core_email_allowed() ) { return; }
		$u = self::url(); /* كل الطرق (GET وPOST): لا يُرسل وورد برس أي بريد استعادة */
		if ( $u !== '' ) { wp_safe_redirect( $u ); exit; }
	}

	/** رابط إعادة التعيين القديم (action=rp) يُحوَّل مع المفتاح إلى صفحتنا */
	public static function redirect_core_rp() {
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) { return; }
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$login = isset( $_GET['login'] ) ? sanitize_text_field( wp_unslash( $_GET['login'] ) ) : '';
		$args  = ( $key !== '' && $login !== '' ) ? array( 'key' => rawurlencode( $key ), 'login' => rawurlencode( $login ) ) : array();
		$u     = self::url( $args );
		if ( $u !== '' ) { wp_safe_redirect( $u ); exit; }
	}

	/* ---------- البريد ---------- */
	public static function mail_title( $title ) {
		if ( self::url() === '' ) { return $title; }
		return 'إعادة تعيين كلمة السر - ' . wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
	}

	public static function mail_message( $message, $key, $user_login, $user_data ) {
		$u = self::url( array( 'key' => rawurlencode( $key ), 'login' => rawurlencode( $user_login ) ) );
		if ( $u === '' ) { return $message; }
		$site = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
		return "طلب أحدهم إعادة تعيين كلمة السر لحسابك في " . $site . ".\n\n"
			. "اسم المستخدم: " . $user_login . "\n\n"
			. "إن لم تطلب ذلك فتجاهل هذه الرسالة ولن يتغيّر شيء.\n\n"
			. "لإعادة تعيين كلمة السر افتح الرابط التالي:\n" . $u . "\n";
	}

	/** صندوق «عجزت عن الإجابة؟» برابط تيليجرام المضبوط في المظهر ← تخصيص ← الأزرار العائمة (rw_tg_url). فارغ إن لم يُضبط الرابط. */
	private static function help_box() {
		$tg = function_exists( 'rw_tg_url' ) ? rw_tg_url() : '';
		if ( $tg === '' ) { return ''; }
		return '<div class="rw-reg__help"><p>' . ( self::by_mail() ? 'لم تصلك الرسالة أو لم يعد بريدك متاحًا؟' : 'لا تتذكر الإجابات أو لم تضبط أسئلة من قبل؟' ) . ' تواصل معنا عبر بوت تيليجرام وسنساعدك في استعادة حسابك.</p>'
			. '<a class="rw-btn rw-btn--line rw-reg__submit" href="' . esc_url( $tg ) . '" target="_blank" rel="noopener">التواصل عبر تيليجرام</a></div>';
	}

	/** هل الاستعادة بالبريد؟ نعم متى أكّد المدير وصول رسالة التجربة */
	public static function by_mail() { return function_exists( 'wq_mail_ready' ) && wq_mail_ready(); }

	/** يرسل رابط إعادة التعيين بعد انتهاء الرد، فلا يكشف زمن الاستجابة وجود الحساب. 3 رسائل للحساب في الساعة كحد أقصى */
	private static function mail_link( $ident ) {
		$user = is_email( $ident ) ? get_user_by( 'email', $ident ) : false;
		if ( ! $user ) { $user = get_user_by( 'login', $ident ); }
		if ( ! $user || ! is_email( $user->user_email ) ) { return; }
		$rk = 'rwm_rm_' . $user->ID;
		$n  = (int) get_transient( $rk );
		if ( $n >= 3 ) { return; }
		set_transient( $rk, $n + 1, HOUR_IN_SECONDS );
		$key = self::issue_key( $user );
		if ( is_wp_error( $key ) ) { return; }
		wp_mail( $user->user_email, self::mail_title( '' ), self::mail_message( '', $key, $user->user_login, $user ) );
	}

	/* ---------- النموذج ---------- */
	public static function shortcode() {
		if ( is_user_logged_in() ) {
			return '<p class="rw-reg__note">أنت مسجّل دخولك بالفعل. <a href="' . esc_url( home_url( '/' ) ) . '">العودة للرئيسية</a></p>';
		}
		wp_enqueue_style( 'rewaq-members', get_template_directory_uri() . '/assets/members.css', array( 'rewaq-style' ), RWM_VERSION );
		wp_enqueue_script( 'rewaq-pw-toggle', get_template_directory_uri() . '/assets/pw-toggle.js', array(), RWM_VERSION, true );

		$errors = array();
		if ( ! empty( $_GET['rwm_e'] ) ) {
			$ek = sanitize_key( wp_unslash( $_GET['rwm_e'] ) );
			$d  = get_transient( 'rwm_rec_' . $ek );
			if ( is_array( $d ) ) { $errors = $d; delete_transient( 'rwm_rec_' . $ek ); }
		}
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$login = isset( $_GET['login'] ) ? sanitize_text_field( wp_unslash( $_GET['login'] ) ) : '';
		$login_url = class_exists( 'RWM_Login' ) && RWM_Login::url() !== '' ? RWM_Login::url() : wp_login_url();
		$min   = class_exists( 'RWM_Register' ) ? RWM_Register::MIN_PASS : 8;

		ob_start();
		echo '<div class="rw-reg">';
		if ( $errors ) {
			echo '<div class="rw-reg__errors" role="alert"><ul>';
			foreach ( $errors as $e ) { echo '<li>' . esc_html( $e ) . '</li>'; }
			echo '</ul></div>';
		}

		if ( $key !== '' && $login !== '' ) {
			/* ٢) كلمة سر جديدة */
			$chk = check_password_reset_key( $key, $login );
			if ( is_wp_error( $chk ) ) {
				echo '<div class="rw-reg__errors" role="alert"><ul><li>الرابط غير صالح أو انتهت صلاحيته.</li></ul></div>';
				echo '<p class="rw-reg__links"><a href="' . esc_url( self::url() ) . '">اطلب رابطًا جديدًا</a> · <a href="' . esc_url( $login_url ) . '">تسجيل الدخول</a></p>';
			} else {
				echo '<form class="rw-reg__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-rw-reg>';
				echo '<input type="hidden" name="action" value="rwm_recover_set">';
				echo '<input type="hidden" name="rwm_key" value="' . esc_attr( $key ) . '">';
				echo '<input type="hidden" name="rwm_login" value="' . esc_attr( $login ) . '">';
				echo '<p class="rw-reg__row"><label for="rwm_p1">كلمة السر الجديدة (' . (int) $min . ' أحرف على الأقل)</label>'
					. '<input type="password" id="rwm_p1" name="rwm_p1" required minlength="' . (int) $min . '" autocomplete="new-password" dir="ltr"></p>';
				echo '<p class="rw-reg__row"><label for="rwm_p2">أعد كتابة كلمة السر</label>'
					. '<input type="password" id="rwm_p2" name="rwm_p2" required minlength="' . (int) $min . '" autocomplete="new-password" dir="ltr"></p>';
				echo '<p class="rw-reg__match" data-rw-match hidden>كلمتا السر غير متطابقتين.</p>';
				echo '<p><button type="submit" class="rw-btn rw-reg__submit">حفظ كلمة السر</button></p>';
				echo '</form>';
				?>
				<script>
				(function () {
					var f = document.querySelector('[data-rw-reg]');
					if (!f) { return; }
					var a = f.querySelector('[name="rwm_p1"]'), b = f.querySelector('[name="rwm_p2"]'), m = f.querySelector('[data-rw-match]');
					function chk() { var bad = b.value !== '' && a.value !== b.value; m.hidden = !bad; return !bad; }
					a.addEventListener('input', chk); b.addEventListener('input', chk);
					f.addEventListener('submit', function (e) { if (!chk() || a.value !== b.value) { e.preventDefault(); m.hidden = false; b.focus(); } });
				})();
				</script>
				<?php
			}
		} elseif ( ! empty( $_GET['rwm_sent'] ) && self::by_mail() ) {
			echo '<p class="rw-reg__note" role="status">إن كان الحساب موجودًا فقد أرسلنا إلى بريده رابطًا لتعيين كلمة سر جديدة، صالحًا ليوم واحد. تفقّد البريد غير المرغوب فيه أيضًا.</p>';
			echo '<p class="rw-reg__links"><a href="' . esc_url( $login_url ) . '">تسجيل الدخول</a></p>';
		} elseif ( ! empty( $_GET['rwm_q'] ) && ! self::by_mail() ) {
			/* ٢-ب) أسئلة الأمان */
			$tk = sanitize_key( wp_unslash( $_GET['rwm_q'] ) );
			$sd = get_transient( 'rwm_sq_' . $tk );
			if ( ! is_array( $sd ) || empty( $sd['keys'] ) ) {
				echo '<div class="rw-reg__errors" role="alert"><ul><li>انتهت صلاحية الجلسة. ابدأ من جديد.</li></ul></div>';
				echo '<p class="rw-reg__links"><a href="' . esc_url( self::url() ) . '">العودة</a></p>';
			} else {
				$all = RWM_SecQ::questions();
				echo '<form class="rw-reg__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" autocomplete="off">';
				echo '<input type="hidden" name="action" value="rwm_recover_ans">';
				echo '<input type="hidden" name="rwm_tk" value="' . esc_attr( $tk ) . '">';
				echo '<p class="rw-reg__hint">أجب عن الأسئلة الثلاثة التي اخترتها عند التسجيل.</p>';
				foreach ( (array) $sd['keys'] as $i => $k ) {
					if ( ! isset( $all[ $k ] ) ) { continue; }
					echo '<p class="rw-reg__row"><label for="rwm_a_' . esc_attr( $k ) . '">' . esc_html( $all[ $k ] ) . '</label>'
						. '<input type="text" id="rwm_a_' . esc_attr( $k ) . '" name="rwm_a[' . esc_attr( $k ) . ']" required maxlength="80" autocomplete="off"></p>';
				}
				echo '<p><button type="submit" class="rw-btn rw-reg__submit">تحقّق وتابع</button></p>';
				echo '<p class="rw-reg__links"><a href="' . esc_url( self::url() ) . '">رجوع</a></p>';
				echo '</form>';
			}
		} else {
			/* ١) إدخال البريد أو اسم المستخدم */
			echo '<form class="rw-reg__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="rwm_recover_req">';
			echo '<p class="rw-reg__row"><label for="rwm_user">البريد الإلكتروني أو اسم المستخدم</label>'
				. '<input type="text" id="rwm_user" name="rwm_user" required autocomplete="username" dir="ltr"></p>';
			echo '<p><button type="submit" class="rw-btn rw-reg__submit">متابعة</button></p>';
			echo '<p class="rw-reg__links">تذكّرتها؟ <a href="' . esc_url( $login_url ) . '">سجّل دخولك</a></p>';
			echo '</form>';
		}
		if ( ( ! empty( $_GET['rwm_q'] ) || ! empty( $_GET['rwm_sent'] ) || $errors ) && ! ( $key !== '' && $login !== '' ) ) { echo self::help_box(); }
		echo '</div>';
		return ob_get_clean();
	}

	/* ---------- المعالجة ---------- */
	private static function back( array $errors, array $args = array() ) {
		$base = self::url();
		if ( $base === '' ) { $base = home_url( '/' ); }
		$k = strtolower( wp_generate_password( 16, false, false ) ); /* حروف صغيرة فقط ليطابق sanitize_key */
		set_transient( 'rwm_rec_' . $k, $errors, 300 );
		$args['rwm_e'] = $k;
		wp_safe_redirect( add_query_arg( $args, $base ) );
		exit;
	}

	public static function handle_request() {
		if ( is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }

		$raw   = isset( $_POST['rwm_user'] ) ? wp_unslash( $_POST['rwm_user'] ) : '';
		$login = mb_substr( trim( sanitize_text_field( is_scalar( $raw ) ? (string) $raw : '' ) ), 0, 100 );
		if ( $login === '' ) { self::back( array( 'اكتب بريدك الإلكتروني أو اسم المستخدم.' ) ); }

		/* حد لعدد الطلبات من العنوان نفسه */
		$ip  = rw_sec_ip_key();
		$rk  = 'rwm_rr_' . md5( $ip );
		$cnt = (int) get_transient( $rk );
		if ( $cnt >= self::MAX_REQ_HOUR ) { self::back( array( 'طلبات كثيرة. حاول بعد ساعة.' ) ); }
		set_transient( $rk, $cnt + 1, HOUR_IN_SECONDS );

		if ( self::by_mail() ) {
			$u = self::url( array( 'rwm_sent' => 1 ) );
			wp_safe_redirect( $u !== '' ? $u : home_url( '/' ) );
			if ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); }
			elseif ( function_exists( 'litespeed_finish_request' ) ) { litespeed_finish_request(); }
			self::mail_link( $login );
			exit;
		}
		self::start_questions( $login ); /* البريد غير مؤكد بعد: الأسئلة الأمنية */
	}

	/** يبدأ مسار الأسئلة: يجد الحساب (أو يوهم بوجوده) ويحفظ جلسة قصيرة برمز عشوائي. لا فرق ظاهر بين حساب موجود وغير موجود. */
	private static function start_questions( $ident ) {
		$user = is_email( $ident ) ? get_user_by( 'email', $ident ) : get_user_by( 'login', $ident );
		$keys = array();
		$uid  = 0;
		if ( $user && RWM_SecQ::allowed( $user ) ) {
			$keys = RWM_SecQ::user_keys( $user->ID );
			if ( $keys ) { $uid = (int) $user->ID; }
		}
		if ( ! $keys ) { $keys = RWM_SecQ::fake_keys( $ident ); } /* وهمية ثابتة: نفس الشكل دائمًا */
		$tk = strtolower( wp_generate_password( 20, false, false ) );
		set_transient( 'rwm_sq_' . $tk, array( 'uid' => $uid, 'keys' => $keys, 'bucket' => $uid ? 'u' . $uid : 'f' . strtolower( $ident ), 'tries' => 0 ), 10 * MINUTE_IN_SECONDS );
		$u = self::url( array( 'rwm_q' => $tk ) );
		wp_safe_redirect( $u !== '' ? $u : home_url( '/' ) );
		exit;
	}

	/** التحقق من الإجابات؛ عند النجاح يُصدر مفتاح إعادة التعيين ويفتح نموذج كلمة السر الجديدة (دون بريد) */
	public static function handle_answers() {
		if ( is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }
		if ( self::by_mail() ) { self::back( array( 'الاستعادة الآن برابط يصل إلى بريدك. اكتب بريدك أو اسم المستخدم.' ) ); } /* الأسئلة وحدها لم تعد تكفي */

		$tk = isset( $_POST['rwm_tk'] ) ? sanitize_key( wp_unslash( $_POST['rwm_tk'] ) ) : '';
		$sd = $tk !== '' ? get_transient( 'rwm_sq_' . $tk ) : false;
		if ( ! is_array( $sd ) ) { self::back( array( 'انتهت صلاحية الجلسة. ابدأ من جديد.' ) ); }
		$args = array( 'rwm_q' => $tk );

		/* حد لكل عنوان IP على محاولات الإجابة */
		$ip  = rw_sec_ip_key();
		$rk  = 'rwm_ra_' . md5( $ip );
		$cnt = (int) get_transient( $rk );
		if ( $cnt >= self::MAX_ANS_HOUR ) { self::back( array( 'محاولات كثيرة. حاول بعد ساعة.' ), array() ); }
		set_transient( $rk, $cnt + 1, HOUR_IN_SECONDS );

		$generic = 'الإجابات غير صحيحة.';
		$bucket  = (string) $sd['bucket'];
		$uid     = (int) $sd['uid'];

		$raw = isset( $_POST['rwm_a'] ) && is_array( $_POST['rwm_a'] ) ? wp_unslash( $_POST['rwm_a'] ) : array();
		$ans = array();
		foreach ( (array) $sd['keys'] as $k ) { $ans[ $k ] = isset( $raw[ $k ] ) && is_scalar( $raw[ $k ] ) ? (string) $raw[ $k ] : ''; }

		/* محاولات الحساب الواحد تُنفَّذ بالتتابع: لا يُتجاوز الحد بطلبات متوازية */
		if ( ! RWM_SecQ::lock( $bucket ) ) { self::back( array( $generic ), $args ); }
		$state = 'ok';
		if ( RWM_SecQ::locked( $bucket ) ) {
			$state = 'locked'; /* نفس الرسالة للحساب الحقيقي والوهمي */
		} else {
			if ( $uid > 0 ) { $good = RWM_SecQ::verify( $uid, $ans ); } else { RWM_SecQ::dummy_verify(); $good = false; }
			if ( $good ) { RWM_SecQ::clear_fails( $bucket ); } else { RWM_SecQ::add_fail( $bucket ); $state = 'fail'; }
		}
		RWM_SecQ::unlock( $bucket );

		if ( $state !== 'ok' ) {
			if ( $state === 'fail' ) {
				$sd['tries'] = (int) $sd['tries'] + 1;
				if ( $sd['tries'] >= RWM_SecQ::MAX_FAILS ) { delete_transient( 'rwm_sq_' . $tk ); self::back( array( $generic ) ); }
				set_transient( 'rwm_sq_' . $tk, $sd, 10 * MINUTE_IN_SECONDS );
			}
			self::back( array( $generic ), $args );
		}

		$user = get_userdata( $uid );
		$key  = $user ? self::issue_key( $user ) : new WP_Error( 'no_user' );
		if ( is_wp_error( $key ) ) { self::back( array( 'تعذّر المتابعة، حاول لاحقًا.' ) ); }

		delete_transient( 'rwm_sq_' . $tk );
		$u = self::url( array( 'key' => rawurlencode( $key ), 'login' => rawurlencode( $user->user_login ) ) );
		wp_safe_redirect( $u !== '' ? $u : home_url( '/' ) );
		exit;
	}

	/**
	 * تنبيه صاحب الحساب بالبريد بعد تغيير كلمة السر عبر الاستعادة: الاستعادة لا تمر بالبريد، فلولا هذا التنبيه
	 * لما علم العضو أن أحدًا خمّن أسئلته واستولى على حسابه. فشل الإرسال لا يوقف العملية.
	 */
	private static function notify_reset( $user ) {
		if ( ! $user || ! is_email( $user->user_email ) ) { return; }
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$when = wp_date( 'Y-m-d H:i' );
		$ip   = function_exists( 'rw_sec_ip' ) ? rw_sec_ip() : '';
		$body = "مرحبًا {$user->display_name}،\n\n"
			. "تم تغيير كلمة السر لحسابك في {$site} عبر صفحة استعادة كلمة السر.\n"
			. "الوقت: {$when}\n" . ( $ip !== '' ? "العنوان: {$ip}\n" : '' ) . "\n"
			. "إن كنت أنت من فعل ذلك فلا حاجة لأي إجراء.\n"
			. "إن لم تكن أنت، فتواصل مع إدارة الموقع فورًا لاستعادة حسابك.\n\n"
			. home_url( '/' );
		$body = (string) apply_filters( 'rwm_reset_notice_body', $body, $user );
		@wp_mail( $user->user_email, '[' . $site . '] تم تغيير كلمة السر', $body ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	public static function handle_reset() {
		if ( is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }

		$g     = function ( $k ) { return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; };
		$key   = sanitize_text_field( (string) $g( 'rwm_key' ) );
		$login = sanitize_text_field( (string) $g( 'rwm_login' ) );
		$p1    = (string) $g( 'rwm_p1' );
		$p2    = (string) $g( 'rwm_p2' );

		$user = check_password_reset_key( $key, $login );
		if ( is_wp_error( $user ) ) {
			self::back( array( 'الرابط غير صالح أو انتهت صلاحيته. اطلب رابطًا جديدًا.' ) );
		}

		$min    = class_exists( 'RWM_Register' ) ? RWM_Register::MIN_PASS : 8;
		$errors = array();
		if ( strlen( $p1 ) < $min ) { $errors[] = 'كلمة السر لا تقل عن ' . $min . ' أحرف.'; }
		if ( $p1 !== $p2 ) { $errors[] = 'كلمتا السر غير متطابقتين.'; }
		if ( $errors ) {
			self::back( $errors, array( 'key' => rawurlencode( $key ), 'login' => rawurlencode( $login ) ) );
		}

		reset_password( $user, $p1 );
		self::notify_reset( $user );

		$l =class_exists( 'RWM_Login' ) ? RWM_Login::url() : '';
		if ( $l === '' ) { $l = wp_login_url(); }
		wp_safe_redirect( add_query_arg( 'rwm_msg', 'reset', $l ) );
		exit;
	}
}

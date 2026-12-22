<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * الأسئلة الأمنية: يختار العضو عند التسجيل ٣ أسئلة ويكتب إجاباتها، ثم يستعيد كلمة السر بالإجابة عنها دون بريد.
 *  - الإجابات لا تُخزَّن نصًا: تُطبَّع (حروف صغيرة، حذف التشكيل والمسافات والرموز، توحيد الألف والياء والتاء المربوطة والأرقام)، ثم تُربط بمفتاح سري من أملاح الموقع (HMAC) ويُجزَّأ الناتج بـ wp_hash_password.
 *    فتسريب جدول قاعدة البيانات وحده لا يكفي لتخمين الإجابات دون اتصال. تنبيه: تجديد أملاح wp-config.php يُبطل كل الإجابات المحفوظة.
 *  - نخزّن مفتاح السؤال لا نصه، فيمكن تعديل نصوص الأسئلة لاحقًا دون كسر الحسابات (الفلتر rwm_secq_questions).
 *  - الحد: ٥ إجابات خاطئة في الساعة لكل حساب، ثم يُقفل المسار مؤقتًا. محاولات الحساب الواحد تُنفَّذ واحدة بعد أخرى (قفل قاعدة بيانات) حتى لا تُتجاوز الحدود بطلبات متوازية.
 */
class RWM_SecQ {
	const COUNT       = 3;
	const MIN_ANSWER  = 3;   /* أقل طول للإجابة بعد التطبيع (للتسجيل وتغيير الأسئلة فقط؛ الإجابات القديمة الأقصر تبقى صالحة) */
	const MAX_FAILS   = 5;   /* إجابات خاطئة في الساعة لكل حساب من العنوان نفسه */

	const OPT = 'rwm_secq_list';

	/** الأسئلة الافتراضية (تُستخدم حتى يحفظ المدير قائمته من لوحة التحكم) */
	public static function defaults() {
		return array(
			'born_city' => 'في أي مدينة وُلدت؟',
			'school'    => 'ما اسم أول مدرسة التحقت بها؟',
			'friend'    => 'ما اسم أقرب صديق في طفولتك؟',
			'teacher'   => 'ما اسم معلّمك المفضّل؟',
			'pet'       => 'ما اسم أول حيوان أليف امتلكته؟',
			'book'      => 'ما اسم أول كتاب أحببته؟',
			'street'    => 'ما اسم الحي أو الشارع الذي نشأت فيه؟',
			'food'      => 'ما طبقك المفضّل في الطفولة؟',
			'dream'     => 'ما المهنة التي حلمت بها في صغرك؟',
			'phone'     => 'ما ماركة أول هاتف امتلكته؟',
		);
	}

	/** القائمة الكاملة للإدارة: [ [key,label,active], ... ] بالترتيب. المتقاعدة (active=0) لا تُعرض في التسجيل لكن تبقى صالحة لمن اختارها. */
	public static function items() {
		$list = get_option( self::OPT );
		if ( is_array( $list ) && $list ) { return $list; }
		$out = array();
		foreach ( self::defaults() as $k => $l ) { $out[] = array( 'key' => $k, 'label' => $l, 'active' => 1 ); }
		return $out;
	}

	/** key => نص، كل الأسئلة بما فيها المتقاعدة (للاستعادة والتحقق من الأعضاء الحاليين) */
	public static function questions() {
		$out = array();
		foreach ( self::items() as $it ) { $out[ $it['key'] ] = $it['label']; }
		return apply_filters( 'rwm_secq_questions', $out );
	}

	/** الأسئلة المعروضة للمسجّلين الجدد فقط */
	public static function active_questions() {
		$all = self::questions();
		$out = array();
		foreach ( self::items() as $it ) { if ( ! empty( $it['active'] ) && isset( $all[ $it['key'] ] ) ) { $out[ $it['key'] ] = $all[ $it['key'] ]; } }
		return $out;
	}

	/** يحفظ قائمة المدير بعد تنظيفها. يعيد WP_Error إن قلّت الأسئلة النشطة عن العدد المطلوب. */
	public static function save_items( array $rows ) {
		$old = array();
		foreach ( self::items() as $it ) { $old[ $it['key'] ] = $it['label']; }
		$out = array();
		$seen = array();
		foreach ( $rows as $r ) {
			$key   = isset( $r['key'] ) ? sanitize_key( (string) $r['key'] ) : '';
			$label = isset( $r['label'] ) ? trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $r['label'] ) ) ) : '';
			$label = mb_substr( $label, 0, 120 );
			if ( $key !== '' && ! isset( $old[ $key ] ) ) { $key = ''; } /* مفتاح غير معروف: نعامله سؤالًا جديدًا */
			if ( $key === '' ) {
				if ( $label === '' ) { continue; }
				do { $key = 'q' . substr( md5( $label . wp_rand() . microtime() ), 0, 8 ); } while ( isset( $old[ $key ] ) || isset( $seen[ $key ] ) );
			} elseif ( $label === '' ) {
				$label = $old[ $key ]; /* لا نفقد نص سؤال اختاره أعضاء */
			}
			if ( isset( $seen[ $key ] ) ) { continue; }
			$seen[ $key ] = 1;
			$out[] = array( 'key' => $key, 'label' => $label, 'active' => empty( $r['active'] ) ? 0 : 1 );
		}
		/* سؤال موجود اختفى من النموذج: نبقيه متقاعدًا لا محذوفًا (قد يكون أعضاء اختاروه) */
		foreach ( $old as $k => $l ) {
			if ( ! isset( $seen[ $k ] ) ) { $out[] = array( 'key' => $k, 'label' => $l, 'active' => 0 ); }
		}
		$active = 0;
		foreach ( $out as $it ) { $active += (int) $it['active']; }
		if ( $active < self::COUNT ) {
			return new WP_Error( 'few', 'يلزم ' . self::COUNT . ' أسئلة نشطة على الأقل ليختار العضو منها.' );
		}
		update_option( self::OPT, $out, false );
		return true;
	}

	/** عدد الأعضاء الذين اختار كل منهم سؤالًا: key => count */
	public static function usage() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT q_key, COUNT(*) c FROM ' . RWM_Repo::t( 'secq' ) . ' GROUP BY q_key', ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $r ) { $out[ $r['q_key'] ] = (int) $r['c']; }
		return $out;
	}

	/** تطبيع الإجابة قبل التجزئة والمقارنة */
	public static function norm( $s ) {
		$s = mb_strtolower( trim( (string) $s ), 'UTF-8' );
		$s = strtr( $s, array(
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		) );
		$s = preg_replace( '/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s ); /* تشكيل وتطويل */
		$s = preg_replace( '/[إأآٱ]/u', 'ا', $s );
		$s = str_replace( array( 'ى', 'ة' ), array( 'ي', 'ه' ), $s );
		$s = preg_replace( '/[^\p{L}\p{N}]+/u', '', $s ); /* حذف المسافات والرموز: «عبد الله» = «عبدالله» */
		return mb_substr( (string) $s, 0, 100 ); /* سقف للطول: يمنع إدخالات ضخمة */
	}

	/** القيمة التي تُجزَّأ فعليًا: HMAC بمفتاح من أملاح الموقع، مربوطة بالعضو والسؤال */
	private static function prep( $uid, $key, $norm ) {
		return hash_hmac( 'sha256', (int) $uid . '|' . $key . '|' . $norm, wp_salt( 'auth' ) );
	}

	/** ينظّف مصفوفة مرسلة (رقم → قيمة) إلى نصوص فقط لأرقام ١..COUNT؛ يتجاهل المصفوفات المتداخلة وأي مفاتيح أخرى */
	public static function clean_posted( $arr ) {
		$out = array();
		if ( ! is_array( $arr ) ) { return $out; }
		for ( $i = 1; $i <= self::COUNT; $i++ ) {
			if ( isset( $arr[ $i ] ) && is_scalar( $arr[ $i ] ) ) { $out[ $i ] = (string) $arr[ $i ]; }
		}
		return $out;
	}

	/**
	 * يتحقق من اختيارات التسجيل. $q: [i => key]، $a: [i => إجابة خام].
	 * يعيد [ 'errors' => [...], 'pairs' => [ key => إجابة مطبّعة ] ].
	 */
	public static function validate( $q, $a ) {
		$all    = self::active_questions();
		$errors = array();
		$pairs  = array();
		$seen   = array();
		$dup    = false;
		/* كل سؤال وإجابته يُفحصان مستقلين: خطأ في السؤال لا يُخفي خطأ الإجابة، فتظهر كل الأخطاء دفعة واحدة */
		for ( $i = 1; $i <= self::COUNT; $i++ ) {
			$k   = isset( $q[ $i ] ) ? sanitize_key( (string) $q[ $i ] ) : '';
			$raw = isset( $a[ $i ] ) ? trim( (string) $a[ $i ] ) : '';
			$v   = self::norm( $raw );
			$qok = ( $k !== '' && isset( $all[ $k ] ) );
			$isd = false;
			if ( ! $qok ) {
				$errors[] = 'اختر السؤال الأمني رقم ' . $i . '.';
			} elseif ( isset( $pairs[ $k ] ) || isset( $seen[ $k ] ) ) {
				$dup = true; $isd = true;
			}
			if ( $qok ) { $seen[ $k ] = 1; }
			if ( $raw === '' ) {
				$errors[] = 'اكتب إجابة السؤال الأمني رقم ' . $i . '.';
			} elseif ( mb_strlen( $v ) < self::MIN_ANSWER ) {
				$errors[] = 'الإجابة رقم ' . $i . ' لازم تكون ' . self::min_chars_label() . ' على الأقل (حروف أو أرقام).';
			} elseif ( $qok && ! $isd ) {
				$pairs[ $k ] = $v;
			}
		}
		if ( $dup ) { $errors[] = 'اختر ' . self::COUNT . ' أسئلة مختلفة.'; }
		return array( 'errors' => $errors, 'pairs' => $pairs );
	}

	/** نص الحد الأدنى لطول الإجابة للرسائل: حرفين / 3 حروف / ... */
	private static function min_chars_label() {
		$n = (int) self::MIN_ANSWER;
		if ( $n === 2 ) { return 'حرفين'; }
		return $n . ( $n >= 3 && $n <= 10 ? ' حروف' : ' حرفًا' );
	}

	/** يحفظ الأسئلة المطبّعة (تستبدل القديمة) */
	public static function save( $uid, array $pairs ) {
		global $wpdb;
		$uid = (int) $uid;
		$t   = RWM_Repo::t( 'secq' );
		$wpdb->delete( $t, array( 'user_id' => $uid ), array( '%d' ) );
		foreach ( $pairs as $k => $norm ) {
			$wpdb->insert( $t, array(
				'user_id'     => $uid,
				'q_key'       => (string) $k,
				'answer_hash' => wp_hash_password( self::prep( $uid, $k, (string) $norm ) ),
				'created_at'  => RWM_Repo::now(),
			), array( '%d', '%s', '%s', '%s' ) );
		}
	}

	/** مفاتيح أسئلة المستخدم (فارغة إن لم يضبطها، أو إن لم يعد أحدها موجودًا في القائمة) */
	public static function user_keys( $uid ) {
		global $wpdb;
		$rows = $wpdb->get_col( $wpdb->prepare( 'SELECT q_key FROM ' . RWM_Repo::t( 'secq' ) . ' WHERE user_id = %d ORDER BY id ASC', (int) $uid ) );
		$all  = self::questions();
		$out  = array();
		foreach ( (array) $rows as $k ) { if ( isset( $all[ $k ] ) ) { $out[] = $k; } }
		return count( $out ) === self::COUNT ? $out : array();
	}

	/** هل يُسمح لهذا الحساب بالاستعادة بالأسئلة؟ الحسابات الإدارية مستثناة لأن الأسئلة أضعف من البريد */
	public static function allowed( $user ) {
		if ( ! $user || empty( $user->ID ) ) { return false; }
		$ok = ! user_can( $user, 'manage_options' ) && ! user_can( $user, 'edit_others_posts' );
		return (bool) apply_filters( 'rwm_secq_allow_user', $ok, $user );
	}

	/** أسئلة وهمية ثابتة لحساب غير موجود أو بلا أسئلة، حتى لا تكشف الصفحة وجود الحساب */
	public static function fake_keys( $ident ) {
		$keys  = array_keys( self::questions() );
		$ident = strtolower( trim( (string) $ident ) );
		/* البريد يُختزل إلى ما قبل @ كما يُشتق اسم المستخدم عند التسجيل (RWM_Register::make_login)، فيعطي
		   «ali@x.com» و«ali» الأسئلة الوهمية نفسها كما يعطيان الحساب الحقيقي أسئلته نفسها. قبل ذلك كانت المقارنة
		   بين الصيغتين تكشف وجود الحساب (متطابقة = حقيقي، مختلفة = وهمي). */
		if ( is_email( $ident ) ) { $ident = strtolower( sanitize_user( (string) strstr( $ident, '@', true ), true ) ); }
		$seed = wp_hash( 'rwm_fakeq|' . $ident );
		usort( $keys, function ( $x, $y ) use ( $seed ) { return strcmp( md5( $seed . $x ), md5( $seed . $y ) ); } );
		return array_slice( $keys, 0, self::COUNT );
	}

	/* ---------- حد المحاولات (مفتاح: uid للحساب الحقيقي، أو بصمة المُدخل للوهمي) ----------
	 * طبقتان:
	 *  أ) الساعة: MAX_FAILS إجابات خاطئة لكل حساب من العنوان نفسه (لا يقفل خطأ شخص آخر صاحبَ الحساب).
	 *  ب) اليوم: MAX_FAILS_DAY إجابات خاطئة للحساب من كل العناوين في نافذة ثابتة مدتها 24 ساعة، ثم يُغلق المسار حتى انتهائها.
	 *     كان الحد ٥ في الساعة يتجدد بلا نهاية، أي نحو ١٢٠ تخمينًا يوميًا لكل حساب؛ صار ١٠ يوميًا مهما تعددت العناوين.
	 *     بعدها يبقى طريق الإدارة/التليجرام المعروض في صفحة الاستعادة. */
	const MAX_FAILS_DAY = 10;

	private static function ip() { return function_exists( 'rw_sec_ip_key' ) ? rw_sec_ip_key() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); }
	private static function fail_key( $bucket ) { return 'rwm_sqf_' . md5( (string) $bucket . '|' . self::ip() ); }
	private static function day_key( $bucket ) { return 'rwm_sqd_' . md5( (string) $bucket ); }
	private static function day_count( $bucket ) {
		$d = get_transient( self::day_key( $bucket ) );
		return ( is_array( $d ) && isset( $d['n'], $d['t'] ) && time() - (int) $d['t'] < DAY_IN_SECONDS ) ? (int) $d['n'] : 0;
	}
	public static function locked( $bucket ) {
		return (int) get_transient( self::fail_key( $bucket ) ) >= self::MAX_FAILS || self::day_count( $bucket ) >= self::MAX_FAILS_DAY;
	}
	public static function add_fail( $bucket ) {
		$k = self::fail_key( $bucket );
		set_transient( $k, (int) get_transient( $k ) + 1, HOUR_IN_SECONDS );
		/* نافذة يومية ثابتة: تبدأ من أول خطأ ولا تمتد مع كل خطأ جديد */
		$dk = self::day_key( $bucket );
		$d  = get_transient( $dk );
		if ( ! is_array( $d ) || ! isset( $d['n'], $d['t'] ) || time() - (int) $d['t'] >= DAY_IN_SECONDS ) { $d = array( 'n' => 0, 't' => time() ); }
		$d['n'] = (int) $d['n'] + 1;
		set_transient( $dk, $d, max( 60, DAY_IN_SECONDS - ( time() - (int) $d['t'] ) ) );
	}
	public static function clear_fails( $bucket ) { delete_transient( self::fail_key( $bucket ) ); delete_transient( self::day_key( $bucket ) ); }

	/** قفل قاعدة بيانات لكل حساب/رمز: يُنفّذ محاولات الإجابة واحدة بعد أخرى فلا يتجاوز الطلب المتوازي حد المحاولات */
	public static function lock( $bucket ) {
		global $wpdb;
		return 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', 'rwm_sq_' . md5( (string) $bucket ) ) );
	}
	public static function unlock( $bucket ) {
		global $wpdb;
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', 'rwm_sq_' . md5( (string) $bucket ) ) );
	}

	/** يستهلك زمنًا مماثلًا للتحقق الحقيقي لحساب وهمي، فلا يكشف التوقيت وجود الحساب */
	public static function dummy_verify() {
		static $h = null;
		if ( $h === null ) { $h = wp_hash_password( 'rwm-dummy' ); }
		for ( $i = 0; $i < self::COUNT; $i++ ) { wp_check_password( 'rwm-dummy-x', $h ); }
	}

	/** يتحقق من كل الإجابات (يجب أن تصح جميعها). $answers: [ key => إجابة خام ] */
	public static function verify( $uid, array $answers ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT q_key, answer_hash FROM ' . RWM_Repo::t( 'secq' ) . ' WHERE user_id = %d', (int) $uid ), ARRAY_A );
		if ( count( (array) $rows ) !== self::COUNT ) { return false; }
		$ok = true;
		foreach ( $rows as $r ) {
			$given = isset( $answers[ $r['q_key'] ] ) ? self::norm( $answers[ $r['q_key'] ] ) : '';
			if ( $given === '' || ! wp_check_password( self::prep( $uid, $r['q_key'], $given ), $r['answer_hash'] ) ) { $ok = false; } /* لا نتوقف عند أول خطأ */
		}
		return $ok;
	}

	/** حقول الاختيار في نموذج التسجيل */
	public static function render_fields( array $selected = array() ) {
		$all = self::active_questions();
		echo '<fieldset class="rw-reg__sec"><legend>أسئلة الأمان</legend>';
		echo '<p class="rw-reg__hint rw-reg__hint--red">هذه الأسئلة وإجاباتها ضرورية لتتمكن من إعادة تعيين كلمة المرور في حال نسيانها</p>';
		for ( $i = 1; $i <= self::COUNT; $i++ ) {
			$cur = isset( $selected[ $i ] ) ? (string) $selected[ $i ] : '';
			echo '<div class="rw-reg__qa">';
			echo '<p class="rw-reg__row"><label for="rwm_q' . $i . '">السؤال ' . $i . '</label>';
			echo '<select id="rwm_q' . $i . '" name="rwm_q[' . $i . ']" required data-rw-q>';
			echo '<option value="">— اختر سؤالًا —</option>';
			foreach ( $all as $k => $label ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></p>';
			echo '<p class="rw-reg__row"><label for="rwm_a' . $i . '">الإجابة</label><input type="text" id="rwm_a' . $i . '" name="rwm_a[' . $i . ']" required autocomplete="off" maxlength="80" placeholder="إجابتك"></p>';
			echo '</div>';
		}
		echo '<p class="rw-reg__hint">لا تفرّق الإجابة بين الهمزات والتشكيل والمسافات وحالة الأحرف. اختر إجابات تتذكرها ولا يعرفها غيرك.</p>';
		echo '</fieldset>';
	}
}

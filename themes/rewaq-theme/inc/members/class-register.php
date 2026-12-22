<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * التسجيل من واجهة الموقع (بدل صفحة وورد برس الافتراضية):
 *  - يُدخل الزائر كلمة السر مرتين، ويُنشأ الحساب ويُسجَّل دخوله فورًا، دون أي بريد تحقق.
 *  - يختار العضو ٣ أسئلة أمنية (RWM_SecQ) يستعيد بها كلمة السر دون بريد؛ والبريد يبقى طريقًا بديلًا.
 *  - الحماية من الإزعاج: حقل مصيدة، ومهلة دنيا، وحد لعدد المحاولات من العنوان نفسه.
 * الصفحة تُنشأ تلقائيًا (الرابط /register/) وفيها الاختصار [rw_register].
 */
class RWM_Register {
	const PAGE_OPT = 'rwm_register_page';
	const MIN_PASS = 8;
	const MAX_TRIES_HOUR = 10;

	public static function init() {
		add_shortcode( 'rw_register', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_post_nopriv_rwm_register', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_rwm_register', array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_nopriv_rwm_email_free', array( __CLASS__, 'ajax_email_free' ) );
		add_action( 'wp_ajax_rwm_email_free', array( __CLASS__, 'ajax_email_free' ) );
		add_filter( 'register_url', array( __CLASS__, 'filter_url' ) );
		add_action( 'login_form_register', array( __CLASS__, 'redirect_core_register' ) );
		add_action( 'after_switch_theme', array( __CLASS__, 'ensure_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_page' ) );
	}

	/* ---------- الصفحة والرابط ---------- */
	public static function ensure_page() {
		$id = (int) get_option( self::PAGE_OPT );
		if ( $id && get_post_status( $id ) === 'publish' ) { return; }
		$old = get_page_by_path( 'register' );
		if ( $old && $old->post_status === 'publish' && has_shortcode( $old->post_content, 'rw_register' ) ) {
			update_option( self::PAGE_OPT, (int) $old->ID, true );
			return;
		}
		$new = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'إنشاء حساب',
			'post_name'    => 'register',
			'post_content' => '[rw_register]',
		), true );
		if ( $new && ! is_wp_error( $new ) ) { update_option( self::PAGE_OPT, (int) $new, true ); }
	}

	/** رابط صفحة التسجيل (فارغ إن لم تُنشأ بعد). $redirect: صفحة يعود إليها بعد التسجيل */
	public static function url( $redirect = '' ) {
		$id = (int) get_option( self::PAGE_OPT );
		$u  = $id ? get_permalink( $id ) : '';
		if ( ! $u ) { return ''; }
		return $redirect !== '' ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $u ) : $u;
	}
	public static function filter_url( $url ) {
		$u = self::url();
		return $u !== '' ? $u : $url;
	}
	/** صفحة التسجيل الافتراضية في وورد برس تُحوَّل إلى صفحتنا */
	public static function redirect_core_register() {
		$u = self::url();
		if ( $u !== '' ) { wp_safe_redirect( $u ); exit; }
	}

	/* ---------- النموذج ---------- */
	private static function token( $t ) { return $t . '|' . wp_hash( 'rwm_reg|' . $t ); }

	public static function shortcode() {
		if ( is_user_logged_in() ) {
			return '<p class="rw-reg__note">أنت مسجّل دخولك بالفعل. <a href="' . esc_url( home_url( '/' ) ) . '">العودة للرئيسية</a></p>';
		}
		wp_enqueue_style( 'rewaq-members', get_template_directory_uri() . '/assets/members.css', array( 'rewaq-style' ), RWM_VERSION );
		wp_enqueue_script( 'rewaq-pw-toggle', get_template_directory_uri() . '/assets/pw-toggle.js', array(), RWM_VERSION, true );
		wp_enqueue_script( 'rewaq-reg-validate', get_template_directory_uri() . '/assets/reg-validate.js', array(), RWM_VERSION, true );
		wp_localize_script( 'rewaq-reg-validate', 'RWM_REG', array(
			'minPass' => self::MIN_PASS,
			'minAns'  => RWM_SecQ::MIN_ANSWER,
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'rwm_email_free' ),
		) );

		$errors = array();
		$old    = array( 'name' => '', 'email' => '', 'gender' => '', 'country' => '', 'q' => array() );
		if ( ! empty( $_GET['rwm_e'] ) ) {
			$key = sanitize_key( wp_unslash( $_GET['rwm_e'] ) );
			$d   = get_transient( 'rwm_reg_' . $key );
			if ( is_array( $d ) ) {
				$errors = isset( $d['errors'] ) ? (array) $d['errors'] : array();
				$old    = array_merge( $old, isset( $d['old'] ) ? (array) $d['old'] : array() );
				delete_transient( 'rwm_reg_' . $key );
			}
		}
		$redirect = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : '';

		ob_start();
		echo '<div class="rw-reg rw-reg--wide">';
		if ( $errors ) {
			echo '<div class="rw-reg__errors" role="alert"><ul>';
			foreach ( $errors as $e ) { echo '<li>' . esc_html( $e ) . '</li>'; }
			echo '</ul></div>';
		}
		echo '<form class="rw-reg__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-rw-reg>';
		echo '<input type="hidden" name="action" value="rwm_register">';
		wp_nonce_field( 'rwm_register', 'rwm_nonce' );
		echo '<input type="hidden" name="rwm_t" value="' . esc_attr( self::token( time() ) ) . '">';
		if ( $redirect !== '' ) { echo '<input type="hidden" name="redirect_to" value="' . esc_url( $redirect ) . '">'; }
		echo '<div class="rw-reg__trap" aria-hidden="true"><label>لا تملأ هذا الحقل <input type="text" name="rwm_website" value="" tabindex="-1" autocomplete="off"></label></div>';

		if ( function_exists( 'rw_gp_render' ) ) { rw_gp_render(); }
		echo '<div class="rw-reg__sep" role="separator"><span>بيانات الحساب</span></div>';
		self::field( 'rwm_name', 'الاسم الكامل (يُكتب على الشهادة)', 'text', $old['name'], true, array( 'autocomplete' => 'name', 'maxlength' => '80' ) );
		self::field( 'rwm_email', 'البريد الإلكتروني', 'email', $old['email'], true, array( 'autocomplete' => 'email', 'dir' => 'ltr' ) );
		echo self::gender_radios( 'rwm_gender', (string) $old['gender'], true, 'rwm_gender' ); // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرَّب داخل الدالة
		self::field( 'rwm_pass', 'كلمة السر (' . self::MIN_PASS . ' أحرف على الأقل)', 'password', '', true, array( 'autocomplete' => 'new-password', 'minlength' => (string) self::MIN_PASS, 'dir' => 'ltr' ) );
		self::field( 'rwm_pass2', 'أعد كتابة كلمة السر', 'password', '', true, array( 'autocomplete' => 'new-password', 'minlength' => (string) self::MIN_PASS, 'dir' => 'ltr' ) );
		self::country_select( 'rwm_country', 'الدولة (اختياري)', $old['country'] );
		echo '<div class="rw-reg__sep" role="separator"><span>الأمان واستعادة الحساب</span></div>';
		RWM_SecQ::render_fields( (array) $old['q'] );

		echo '<p class="rw-reg__submit-row"><button type="submit" class="rw-btn rw-reg__submit">إنشاء الحساب</button></p>';
		echo '<p class="rw-reg__links">لديك حساب؟ <a href="' . esc_url( wp_login_url( $redirect ) ) . '">سجّل دخولك</a> · <a href="' . esc_url( wp_lostpassword_url() ) . '">نسيت كلمة السر؟</a></p>';
		echo '</form></div>';
		?>
		<script>
		(function () {
			var f = document.querySelector('[data-rw-reg]');
			if (!f) { return; }
			/* الدولة: أسماؤها بلغة متصفح الزائر مرتبة هجائيًا، في قائمة بحث (تُصفّى أثناء الكتابة، وتعمل باللمس) */
			var cs = f.querySelector('[name="rwm_country"]');
			if (cs) {
				var os = [].slice.call(cs.options, 1);
				os.forEach(function (o) { o.setAttribute('data-ar', o.textContent); });
				try {
					var langs = (navigator.languages && navigator.languages.length) ? navigator.languages : [navigator.language || 'ar'];
					var dn = new Intl.DisplayNames(langs, { type: 'region' }), coll = new Intl.Collator(langs);
					os.forEach(function (o) { var n = dn.of(o.value); if (n && n !== o.value) { o.textContent = n; } });
					os.sort(function (x, y) { return coll.compare(x.textContent, y.textContent); });
				} catch (err) {}
				var items = os.map(function (o) { return { v: o.value, n: o.textContent, ar: o.getAttribute('data-ar') }; });
				var norm = function (t) {
					t = String(t).toLowerCase();
					try { t = t.normalize('NFD'); } catch (e2) {}
					return t.replace(/[̀-ًͯ-ٰٟ]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/^\s+|\s+$/g, '');
				};
				items.forEach(function (it) { it.k = norm(it.n); it.ka = norm(it.ar); });
				var nameOf = function (v) { for (var i = 0; i < items.length; i++) { if (items[i].v === v) { return items[i].n; } } return ''; };

				var ph = cs.options[0].textContent, cid = cs.id;
				var wrap = document.createElement('div'); wrap.className = 'rw-cb';
				var inp = document.createElement('input');
				inp.type = 'text'; inp.id = cid; inp.className = 'rw-cb__input'; inp.placeholder = ph;
				inp.setAttribute('autocomplete', 'off'); inp.setAttribute('autocapitalize', 'off'); inp.setAttribute('spellcheck', 'false');
				inp.setAttribute('role', 'combobox'); inp.setAttribute('aria-autocomplete', 'list'); inp.setAttribute('aria-expanded', 'false'); inp.setAttribute('aria-controls', cid + '_list');
				var ul = document.createElement('ul'); ul.className = 'rw-cb__list'; ul.id = cid + '_list'; ul.setAttribute('role', 'listbox'); ul.hidden = true;
				cs.removeAttribute('id'); cs.removeAttribute('autocomplete'); cs.style.display = 'none'; cs.tabIndex = -1;
				cs.parentNode.insertBefore(wrap, cs); wrap.appendChild(inp); wrap.appendChild(ul);
				inp.value = cs.value ? nameOf(cs.value) : '';

				var shown = [], act = -1;
				var setAct = function (i) {
					var lis = ul.querySelectorAll('li[data-i]');
					if (act > -1 && lis[act]) { lis[act].className = ''; }
					act = i;
					if (act > -1 && lis[act]) { lis[act].className = 'is-act'; if (lis[act].scrollIntoView) { lis[act].scrollIntoView({ block: 'nearest' }); } }
				};
				var render = function (q) {
					var nq = norm(q), starts = [], rest = [];
					if (nq === '') { shown = items.slice(); }
					else {
						items.forEach(function (it) {
							if (it.k.indexOf(nq) === 0 || it.ka.indexOf(nq) === 0) { starts.push(it); }
							else if (it.k.indexOf(nq) > -1 || it.ka.indexOf(nq) > -1) { rest.push(it); }
						});
						shown = starts.concat(rest);
					}
					ul.innerHTML = '';
					shown.forEach(function (it, i) {
						var li = document.createElement('li');
						li.setAttribute('role', 'option'); li.setAttribute('data-i', i); li.textContent = it.n;
						if (it.v === cs.value) { li.setAttribute('aria-selected', 'true'); }
						ul.appendChild(li);
					});
					if (!shown.length) { var e = document.createElement('li'); e.className = 'rw-cb__empty'; e.textContent = 'لا توجد نتائج'; ul.appendChild(e); }
					act = -1; setAct(shown.length ? 0 : -1);
				};
				var open = function (q) { render(q); ul.hidden = false; inp.setAttribute('aria-expanded', 'true'); };
				var close = function () { ul.hidden = true; inp.setAttribute('aria-expanded', 'false'); };
				var choose = function (it) { cs.value = it.v; inp.value = it.n; close(); };

				inp.addEventListener('focus', function () { open(''); try { inp.select(); } catch (e3) {} });
				inp.addEventListener('click', function () { if (ul.hidden) { open(''); } });
				inp.addEventListener('input', function () { if (inp.value === '') { cs.value = ''; } open(inp.value); });
				inp.addEventListener('keydown', function (e) {
					var k = e.key;
					if (k === 'ArrowDown' || k === 'ArrowUp') {
						e.preventDefault();
						if (ul.hidden) { open(inp.value === nameOf(cs.value) ? '' : inp.value); return; }
						if (shown.length) { setAct((act + (k === 'ArrowDown' ? 1 : -1) + shown.length) % shown.length); }
					} else if (k === 'Enter') {
						if (!ul.hidden) { e.preventDefault(); if (act > -1 && shown[act]) { choose(shown[act]); } }
					} else if (k === 'Escape') { close(); }
				});
				ul.addEventListener('mousedown', function (e) { e.preventDefault(); }); /* لا يفقد الحقل التركيز عند الضغط على عنصر */
				ul.addEventListener('click', function (e) {
					var li = e.target; while (li && li !== ul && !li.getAttribute('data-i')) { li = li.parentNode; }
					if (li && li !== ul) { choose(shown[+li.getAttribute('data-i')]); }
				});
				inp.addEventListener('blur', function () { close(); inp.value = cs.value ? nameOf(cs.value) : ''; });
			}
			/* إجابات الأمان تبقى بعد رسالة الخطأ: تُحفظ مؤقتًا في المتصفح فقط (sessionStorage، لا تُرسل ولا تُخزَّن على الخادم). كلمة السر لا تُحفظ أبدًا. */
			var SK = 'rwm_reg_ans', ans = [].slice.call(f.querySelectorAll('input[name^="rwm_a["]'));
			try {
				var sv = sessionStorage.getItem(SK); sessionStorage.removeItem(SK);
				if (sv && document.querySelector('.rw-reg__errors')) {
					var sd = JSON.parse(sv);
					if (sd && sd.t && Date.now() - sd.t < 600000 && sd.a) { ans.forEach(function (el, i) { if (!el.value && sd.a[i]) { el.value = sd.a[i]; } }); }
				}
			} catch (e4) {}
			f.addEventListener('submit', function () {
				try { sessionStorage.setItem(SK, JSON.stringify({ t: Date.now(), a: ans.map(function (el) { return el.value; }) })); } catch (e5) {}
			});
			var qs = [].slice.call(f.querySelectorAll('[data-rw-q]'));
			function dedupe() {
				var used = qs.map(function (s) { return s.value; });
				qs.forEach(function (s) {
					[].forEach.call(s.options, function (o) { o.disabled = o.value !== '' && o.value !== s.value && used.indexOf(o.value) !== -1; });
				});
			}
			qs.forEach(function (s) { s.addEventListener('change', dedupe); }); dedupe();
		})();
		</script>
		<?php
		return ob_get_clean();
	}

	/** النوع: المفتاح => التسمية. يُحفظ في بيانات المستخدم (rwm_gender) */
	public static function genders() {
		return array( 'male' => 'ذكر', 'female' => 'أنثى' );
	}
	/** مجموعة اختيار النوع (ذكر / أنثى). $prefix: بادئة المعرّف، $name: اسم الحقل */
	public static function gender_radios( $name, $current, $required, $prefix ) {
		$h = '<div class="rw-reg__row rw-reg__gender" role="radiogroup" aria-labelledby="' . esc_attr( $prefix ) . '_lbl">'
			. '<span class="rw-reg__lbl" id="' . esc_attr( $prefix ) . '_lbl">النوع' . ( $required ? '' : ' (اختياري)' ) . '</span><span class="rw-reg__radios">';
		foreach ( self::genders() as $k => $l ) {
			$h .= '<label class="rw-reg__radio"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( $current, $k, false ) . ( $required ? ' required' : '' ) . '> ' . esc_html( $l ) . '</label>';
		}
		return $h . '</span></div>';
	}

	private static function field( $name, $label, $type, $value, $required, $attrs = array() ) {
		$a = '';
		foreach ( $attrs as $k => $v ) { $a .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"'; }
		echo '<p class="rw-reg__row"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>'
			. '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( $required ? ' required' : '' ) . $a . '></p>';
	}

	/** رمز الدولة (ISO) => الاسم بالعربي (يُحفظ في ملف العضو)، والمتصفح يعرض الأسماء بلغة الزائر */
	public static function countries() {
		return array(
			'AF' => 'أفغانستان',
			'AL' => 'ألبانيا',
			'DZ' => 'الجزائر',
			'AD' => 'أندورا',
			'AO' => 'أنغولا',
			'AG' => 'أنتيغوا وبربودا',
			'AR' => 'الأرجنتين',
			'AM' => 'أرمينيا',
			'AU' => 'أستراليا',
			'AT' => 'النمسا',
			'AZ' => 'أذربيجان',
			'BS' => 'جزر البهاما',
			'BH' => 'البحرين',
			'BD' => 'بنغلاديش',
			'BB' => 'بربادوس',
			'BY' => 'بيلاروسيا',
			'BE' => 'بلجيكا',
			'BZ' => 'بليز',
			'BJ' => 'بنين',
			'BT' => 'بوتان',
			'BO' => 'بوليفيا',
			'BA' => 'البوسنة والهرسك',
			'BW' => 'بوتسوانا',
			'BR' => 'البرازيل',
			'BN' => 'بروناي',
			'BG' => 'بلغاريا',
			'BF' => 'بوركينا فاسو',
			'BI' => 'بوروندي',
			'CV' => 'كابو فيردي',
			'KH' => 'كمبوديا',
			'CM' => 'الكاميرون',
			'CA' => 'كندا',
			'CF' => 'جمهورية أفريقيا الوسطى',
			'TD' => 'تشاد',
			'CL' => 'تشيلي',
			'CN' => 'الصين',
			'CO' => 'كولومبيا',
			'KM' => 'جزر القمر',
			'CG' => 'الكونغو',
			'CD' => 'الكونغو الديمقراطية',
			'CR' => 'كوستاريكا',
			'CI' => 'ساحل العاج',
			'HR' => 'كرواتيا',
			'CU' => 'كوبا',
			'CY' => 'قبرص',
			'CZ' => 'التشيك',
			'DK' => 'الدنمارك',
			'DJ' => 'جيبوتي',
			'DM' => 'دومينيكا',
			'DO' => 'الدومينيكان',
			'EC' => 'الإكوادور',
			'EG' => 'مصر',
			'SV' => 'السلفادور',
			'GQ' => 'غينيا الاستوائية',
			'ER' => 'إريتريا',
			'EE' => 'إستونيا',
			'SZ' => 'إسواتيني',
			'ET' => 'إثيوبيا',
			'FJ' => 'فيجي',
			'FI' => 'فنلندا',
			'FR' => 'فرنسا',
			'GA' => 'الغابون',
			'GM' => 'غامبيا',
			'GE' => 'جورجيا',
			'DE' => 'ألمانيا',
			'GH' => 'غانا',
			'GR' => 'اليونان',
			'GD' => 'غرينادا',
			'GT' => 'غواتيمالا',
			'GN' => 'غينيا',
			'GW' => 'غينيا بيساو',
			'GY' => 'غيانا',
			'HT' => 'هايتي',
			'HN' => 'هندوراس',
			'HU' => 'المجر',
			'IS' => 'آيسلندا',
			'IN' => 'الهند',
			'ID' => 'إندونيسيا',
			'IR' => 'إيران',
			'IQ' => 'العراق',
			'IE' => 'أيرلندا',
			'PS' => 'فلسطين',
			'IT' => 'إيطاليا',
			'JM' => 'جامايكا',
			'JP' => 'اليابان',
			'JO' => 'الأردن',
			'KZ' => 'كازاخستان',
			'KE' => 'كينيا',
			'KI' => 'كيريباتي',
			'KW' => 'الكويت',
			'KG' => 'قيرغيزستان',
			'LA' => 'لاوس',
			'LV' => 'لاتفيا',
			'LB' => 'لبنان',
			'LS' => 'ليسوتو',
			'LR' => 'ليبيريا',
			'LY' => 'ليبيا',
			'LI' => 'ليختنشتاين',
			'LT' => 'ليتوانيا',
			'LU' => 'لوكسمبورغ',
			'MG' => 'مدغشقر',
			'MW' => 'مالاوي',
			'MY' => 'ماليزيا',
			'MV' => 'جزر المالديف',
			'ML' => 'مالي',
			'MT' => 'مالطا',
			'MH' => 'جزر مارشال',
			'MR' => 'موريتانيا',
			'MU' => 'موريشيوس',
			'MX' => 'المكسيك',
			'FM' => 'ميكرونيزيا',
			'MD' => 'مولدوفا',
			'MC' => 'موناكو',
			'MN' => 'منغوليا',
			'ME' => 'الجبل الأسود',
			'MA' => 'المغرب',
			'MZ' => 'موزمبيق',
			'MM' => 'ميانمار',
			'NA' => 'ناميبيا',
			'NR' => 'ناورو',
			'NP' => 'نيبال',
			'NL' => 'هولندا',
			'NZ' => 'نيوزيلندا',
			'NI' => 'نيكاراغوا',
			'NE' => 'النيجر',
			'NG' => 'نيجيريا',
			'KP' => 'كوريا الشمالية',
			'MK' => 'مقدونيا الشمالية',
			'NO' => 'النرويج',
			'OM' => 'عُمان',
			'PK' => 'باكستان',
			'PW' => 'بالاو',
			'PA' => 'بنما',
			'PG' => 'بابوا غينيا الجديدة',
			'PY' => 'باراغواي',
			'PE' => 'بيرو',
			'PH' => 'الفلبين',
			'PL' => 'بولندا',
			'PT' => 'البرتغال',
			'QA' => 'قطر',
			'RO' => 'رومانيا',
			'RU' => 'روسيا',
			'RW' => 'رواندا',
			'KN' => 'سانت كيتس ونيفيس',
			'LC' => 'سانت لوسيا',
			'VC' => 'سانت فنسنت والغرينادين',
			'WS' => 'ساموا',
			'SM' => 'سان مارينو',
			'ST' => 'ساو تومي وبرينسيبي',
			'SA' => 'السعودية',
			'SN' => 'السنغال',
			'RS' => 'صربيا',
			'SC' => 'سيشل',
			'SL' => 'سيراليون',
			'SG' => 'سنغافورة',
			'SK' => 'سلوفاكيا',
			'SI' => 'سلوفينيا',
			'SB' => 'جزر سليمان',
			'SO' => 'الصومال',
			'ZA' => 'جنوب أفريقيا',
			'KR' => 'كوريا الجنوبية',
			'SS' => 'جنوب السودان',
			'ES' => 'إسبانيا',
			'LK' => 'سريلانكا',
			'SD' => 'السودان',
			'SR' => 'سورينام',
			'SE' => 'السويد',
			'CH' => 'سويسرا',
			'SY' => 'سوريا',
			'TJ' => 'طاجيكستان',
			'TZ' => 'تنزانيا',
			'TH' => 'تايلاند',
			'TL' => 'تيمور الشرقية',
			'TG' => 'توغو',
			'TO' => 'تونغا',
			'TT' => 'ترينيداد وتوباغو',
			'TN' => 'تونس',
			'TR' => 'تركيا',
			'TM' => 'تركمانستان',
			'TV' => 'توفالو',
			'UG' => 'أوغندا',
			'UA' => 'أوكرانيا',
			'AE' => 'الإمارات العربية المتحدة',
			'GB' => 'المملكة المتحدة',
			'US' => 'الولايات المتحدة',
			'UY' => 'أوروغواي',
			'UZ' => 'أوزبكستان',
			'VU' => 'فانواتو',
			'VA' => 'الفاتيكان',
			'VE' => 'فنزويلا',
			'VN' => 'فيتنام',
			'YE' => 'اليمن',
			'ZM' => 'زامبيا',
			'ZW' => 'زيمبابوي',
		);
	}

	private static function country_select( $name, $label, $value ) {
		echo '<p class="rw-reg__row"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>'
			. '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" autocomplete="country-name">'
			. '<option value="">— اختر الدولة —</option>';
		foreach ( self::countries() as $code => $c ) {
			echo '<option value="' . esc_attr( $code ) . '"' . selected( $value, $code, false ) . '>' . esc_html( $c ) . '</option>';
		}
		echo '</select></p>';
	}

	/* ---------- المعالجة ---------- */
	private static function back( array $errors, array $old, $redirect ) {
		$base = self::url();
		if ( $base === '' ) { $base = home_url( '/' ); }
		$key = strtolower( wp_generate_password( 16, false, false ) ); /* حروف صغيرة ليطابق sanitize_key عند القراءة */
		set_transient( 'rwm_reg_' . $key, array( 'errors' => $errors, 'old' => $old ), 300 );
		$args = array( 'rwm_e' => $key );
		if ( $redirect !== '' ) { $args['redirect_to'] = rawurlencode( $redirect ); }
		wp_safe_redirect( add_query_arg( $args, $base ) );
		exit;
	}

	private static function make_login( $email ) {
		$base = sanitize_user( (string) strstr( $email, '@', true ), true );
		$base = substr( $base, 0, 40 );
		if ( strlen( $base ) < 3 ) { $base = 'user'; }
		$login = $base;
		while ( username_exists( $login ) ) { $login = $base . wp_rand( 100, 99999 ); }
		return $login;
	}

	/** فحص فوري: هل البريد متاح؟ (محدود بعدد المحاولات من العنوان نفسه لمنع استخدامه في تخمين بريد الأعضاء) */
	public static function ajax_email_free() {
		if ( ! wp_verify_nonce( isset( $_POST['n'] ) ? sanitize_text_field( wp_unslash( $_POST['n'] ) ) : '', 'rwm_email_free' ) ) { wp_send_json_error(); }
		$ip  = rw_sec_ip_key();
		$rk  = 'rwm_ef_' . md5( $ip );
		$cnt = (int) get_transient( $rk );
		if ( $cnt >= 30 ) { wp_send_json_error(); }
		set_transient( $rk, $cnt + 1, HOUR_IN_SECONDS );
		$email = sanitize_email( isset( $_POST['e'] ) && is_string( $_POST['e'] ) ? wp_unslash( $_POST['e'] ) : '' );
		if ( ! is_email( $email ) ) { wp_send_json_error(); }
		wp_send_json_success( array( 'free' => ! email_exists( $email ) ) );
	}

	public static function handle() {
		if ( is_user_logged_in() ) { wp_safe_redirect( home_url( '/' ) ); exit; }

		$redirect = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : '';
		$g = function ( $k ) { return isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; };

		$name    = mb_substr( trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( $g( 'rwm_name' ) ) ) ), 0, 80 );
		$email   = sanitize_email( $g( 'rwm_email' ) );
		$gender  = sanitize_key( $g( 'rwm_gender' ) );
		if ( ! isset( self::genders()[ $gender ] ) ) { $gender = ''; }
		$ccode   = strtoupper( sanitize_text_field( $g( 'rwm_country' ) ) );
		$cmap    = self::countries();
		if ( ! isset( $cmap[ $ccode ] ) ) { $ccode = ''; } /* لا تُقبل إلا قيمة من القائمة */
		$country = $ccode !== '' ? $cmap[ $ccode ] : '';
		$pass    = (string) $g( 'rwm_pass' );
		$pass2   = (string) $g( 'rwm_pass2' );
		$qs      = RWM_SecQ::clean_posted( isset( $_POST['rwm_q'] ) ? wp_unslash( $_POST['rwm_q'] ) : array() );
		$as      = RWM_SecQ::clean_posted( isset( $_POST['rwm_a'] ) ? wp_unslash( $_POST['rwm_a'] ) : array() );
		$old     = array( 'name' => $name, 'email' => $email, 'gender' => $gender, 'country' => $ccode, 'q' => array_map( 'sanitize_key', $qs ) );

		/* --- حماية من الإزعاج --- */
		$generic = array( 'تعذّر إتمام التسجيل، أعد المحاولة.' );
		if ( ! wp_verify_nonce( sanitize_text_field( $g( 'rwm_nonce' ) ), 'rwm_register' ) ) {
			self::back( array( 'انتهت صلاحية الصفحة، أعد المحاولة.' ), $old, $redirect );
		}
		if ( $g( 'rwm_website' ) !== '' ) { self::back( $generic, $old, $redirect ); } /* حقل المصيدة */
		$parts = explode( '|', sanitize_text_field( $g( 'rwm_t' ) ) );
		$t     = isset( $parts[0] ) ? (int) $parts[0] : 0;
		if ( count( $parts ) !== 2 || ! hash_equals( self::token( $t ), implode( '|', $parts ) ) || time() - $t < 3 || time() - $t > DAY_IN_SECONDS ) {
			self::back( $generic, $old, $redirect );
		}
		$ip  = rw_sec_ip_key();
		$rk  = 'rwm_rl_' . md5( $ip );
		$cnt = (int) get_transient( $rk );
		if ( $cnt >= self::MAX_TRIES_HOUR ) { self::back( array( 'محاولات كثيرة. حاول بعد ساعة.' ), $old, $redirect ); }
		set_transient( $rk, $cnt + 1, HOUR_IN_SECONDS );

		/* --- التحقق من البيانات --- */
		$errors = array();
		if ( mb_strlen( $name ) < 2 ) { $errors[] = 'اكتب اسمك الكامل.'; }
		if ( ! is_email( $email ) ) {
			$errors[] = 'اكتب بريدًا إلكترونيًا صحيحًا.';
		} elseif ( email_exists( $email ) ) {
			$errors[] = 'هذا البريد مسجّل مسبقًا. سجّل دخولك، أو استعد كلمة السر إن نسيتها.';
		}
		if ( $gender === '' ) { $errors[] = 'اختر النوع (ذكر أو أنثى).'; }
		if ( strlen( $pass ) < self::MIN_PASS ) { $errors[] = 'كلمة السر لا تقل عن ' . self::MIN_PASS . ' أحرف.'; }
		if ( $pass !== $pass2 ) { $errors[] = 'كلمتا السر غير متطابقتين.'; }
		$sq = RWM_SecQ::validate( $qs, $as );
		$errors = array_merge( $errors, $sq['errors'] );
		if ( $errors ) { self::back( $errors, $old, $redirect ); }

		/* --- إنشاء الحساب وتسجيل الدخول فورًا (لا بريد تحقق ولا بريد ترحيب) --- */
		$uid = wp_insert_user( array(
			'user_login'   => self::make_login( $email ),
			'user_email'   => $email,
			'user_pass'    => $pass,
			'display_name' => $name,
			'nickname'     => $name,
			'first_name'   => $name,
			'role'         => get_option( 'default_role', 'subscriber' ),
		) );
		if ( is_wp_error( $uid ) ) { self::back( array( 'تعذّر إنشاء الحساب، حاول لاحقًا.' ), $old, $redirect ); }

		RWM_Repo::update_profile( $uid, $name, '', $country );
		update_user_meta( $uid, 'rwm_gender', $gender );
		RWM_SecQ::save( $uid, $sq['pairs'] );
		$user = get_userdata( $uid );
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true );
		do_action( 'wp_login', $user->user_login, $user );

		wp_safe_redirect( wp_validate_redirect( $redirect, home_url( '/' ) ) );
		exit;
	}
}

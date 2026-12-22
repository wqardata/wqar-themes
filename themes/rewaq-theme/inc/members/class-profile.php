<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * صفحة «حسابي» المحلية للعضو المسجَّل (بدل أي لوحة خارجية):
 *  - الصفحة تُنشأ تلقائيًا (الرابط /my-account/) وفيها الاختصار [rw_profile]. الزائر يُحوَّل إلى صفحة الدخول ثم يعود إليها.
 *  - قسم «بياناتي»: الاسم والجوال والدولة (يُحفظ في جدول الأعضاء)، والبريد للعرض، وتغيير كلمة السر بعد إدخال الحالية.
 *  - قسم «متابعة التعليم»: مساقات العضو، نسبة إنجاز كل مساق، آخر نشاط، وزر «تابع من حيث توقفت» (أول درس غير منجز).
 */
class RWM_Profile {
	const PAGE_OPT       = 'rwm_profile_page';
	const MIN_PASS       = 8;
	const MAX_PASS_TRIES = 10; /* محاولات تغيير كلمة السر في الساعة لكل عضو */

	public static function init() {
		add_shortcode( 'rw_profile', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_post_rwm_profile_data', array( __CLASS__, 'handle_data' ) );
		add_action( 'admin_post_rwm_profile_pass', array( __CLASS__, 'handle_pass' ) );
		add_action( 'after_switch_theme', array( __CLASS__, 'ensure_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_page' ) );
		add_action( 'template_redirect', array( __CLASS__, 'guard' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'noindex' ) );
		/* غير المدير: لا شريط وورد برس الأسود، ولا دخول إلى لوحة وورد برس، ويُرسَل بعد الدخول إلى صفحة حسابه */
		add_filter( 'show_admin_bar', array( __CLASS__, 'filter_admin_bar' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'lock_dashboard' ), 1 );
		add_filter( 'login_redirect', array( __CLASS__, 'filter_login_redirect' ), 99, 3 );
	}

	/* ---------- لوحة وورد برس للمدير فقط ---------- */
	/** هل يحق للمستخدم الحالي (أو $user) استخدام لوحة وورد برس وشريطها؟ المدير فقط، ويمكن توسيعها بالفلتر rwm_can_use_wp_admin */
	public static function can_use_admin( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		$ok   = $user && $user->exists() && user_can( $user, 'manage_options' );
		return (bool) apply_filters( 'rwm_can_use_wp_admin', $ok, $user );
	}

	public static function filter_admin_bar( $show ) {
		return self::can_use_admin() ? $show : false;
	}

	/** يحوّل غير المدير من أي صفحة في /wp-admin/ إلى صفحة حسابه. طلبات admin-ajax.php وadmin-post.php تبقى (نماذج الموقع تعتمد عليها) */
	public static function lock_dashboard() {
		global $pagenow;
		if ( ! is_user_logged_in() || self::can_use_admin() ) { return; }
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
		if ( in_array( $pagenow, array( 'admin-post.php', 'admin-ajax.php' ), true ) ) { return; }
		$u = self::url();
		wp_safe_redirect( $u !== '' ? $u : home_url( '/' ) );
		exit;
	}

	/** بعد الدخول: غير المدير لا يُرسَل إلى لوحة وورد برس أبدًا */
	public static function filter_login_redirect( $to, $requested, $user ) {
		if ( ! $user || is_wp_error( $user ) || self::can_use_admin( $user ) ) { return $to; }
		if ( $to === '' || strpos( (string) $to, admin_url() ) === 0 ) {
			$u = self::url();
			return $u !== '' ? $u : home_url( '/' );
		}
		return $to;
	}

	/* ---------- الصفحة والرابط ---------- */
	public static function ensure_page() {
		$id = (int) get_option( self::PAGE_OPT );
		if ( $id && get_post_status( $id ) === 'publish' ) { return; }
		$old = get_page_by_path( 'my-account' );
		if ( $old && $old->post_status === 'publish' && has_shortcode( $old->post_content, 'rw_profile' ) ) {
			update_option( self::PAGE_OPT, (int) $old->ID, true );
			return;
		}
		$new = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'حسابي',
			'post_name'    => 'my-account',
			'post_content' => '[rw_profile]',
		), true );
		if ( $new && ! is_wp_error( $new ) ) { update_option( self::PAGE_OPT, (int) $new, true ); }
	}

	/** رابط صفحة الحساب (فارغ إن لم تُنشأ بعد). $tab: data | learn */
	public static function url( $tab = '' ) {
		$id = (int) get_option( self::PAGE_OPT );
		if ( ! $id || get_post_status( $id ) !== 'publish' ) { return ''; }
		$u = get_permalink( $id );
		if ( ! $u ) { return ''; }
		return in_array( $tab, array( 'data', 'learn' ), true ) ? $u . '#' . $tab : $u;
	}

	private static function is_profile_page() {
		$id = (int) get_option( self::PAGE_OPT );
		return $id && is_page( $id );
	}

	/** الزائر لا يرى الصفحة: يُحوَّل إلى الدخول ثم يعود إليها */
	public static function guard() {
		if ( is_user_logged_in() || ! self::is_profile_page() ) { return; }
		$u = self::url();
		wp_safe_redirect( wp_login_url( $u !== '' ? $u : home_url( '/' ) ) );
		exit;
	}

	public static function noindex( $robots ) {
		if ( self::is_profile_page() ) { $robots['noindex'] = true; $robots['nofollow'] = true; }
		return $robots;
	}

	/* ---------- رسائل بعد الحفظ (لكل عضو، دقيقتان) ---------- */
	private static function flash( $uid, array $d ) { set_transient( 'rwm_pf_' . (int) $uid, $d, 2 * MINUTE_IN_SECONDS ); }
	private static function take_flash( $uid ) {
		$d = get_transient( 'rwm_pf_' . (int) $uid );
		if ( $d !== false ) { delete_transient( 'rwm_pf_' . (int) $uid ); }
		return is_array( $d ) ? $d : array();
	}
	private static function back( $uid, array $d, $tab ) {
		self::flash( $uid, $d + array( 'tab' => $tab ) );
		$u = self::url();
		wp_safe_redirect( $u !== '' ? $u : home_url( '/' ) );
		exit;
	}

	/* ---------- الواجهة ---------- */
	private static function fmt_date( $ts ) {
		return $ts ? wp_date( get_option( 'date_format' ), (int) $ts ) : '';
	}
	private static function ts( $mysql_utc ) {
		$t = $mysql_utc ? strtotime( $mysql_utc . ' UTC' ) : 0;
		return $t ? (int) $t : 0;
	}

	/** بيانات «متابعة التعليم»: مصفوفة بطاقات مرتبة بآخر نشاط */
	private static function courses_data( $uid ) {
		$stats = RWM_Repo::course_stats( $uid );
		$out   = array();
		foreach ( RWM_Repo::user_course_ids( $uid ) as $cid ) {
			$c = get_post( $cid );
			if ( ! $c || $c->post_type !== 'rw_course' ) { continue; }
			if ( $c->post_status !== 'publish' && ! current_user_can( 'edit_post', $cid ) ) { continue; }
			$p     = rw_course_progress( $cid );
			$pct   = $p['total'] > 0 ? (int) floor( $p['done'] * 100 / $p['total'] ) : 0;
			$next  = 0;
			$doneS = array_flip( $p['ids'] );
			foreach ( rw_course_lessons( $cid ) as $l ) { if ( ! isset( $doneS[ (int) $l->ID ] ) ) { $next = (int) $l->ID; break; } }
			$o     = rw_opts( $cid );
			$last  = isset( $stats[ $cid ] ) ? self::ts( $stats[ $cid ]['last'] ) : 0;
			$at    = RWM_Repo::enrolled_at_ts( $uid, $cid );
			$out[] = array(
				'id' => $cid, 'title' => get_the_title( $cid ), 'url' => get_permalink( $cid ),
				'thumb' => (string) get_the_post_thumbnail_url( $cid, 'medium' ),
				'done' => $p['done'], 'total' => $p['total'], 'pct' => $pct,
				'finished' => $p['total'] > 0 && $p['done'] >= $p['total'],
				'next' => $next ? rw_lesson_url( $cid, $next ) : get_permalink( $cid ),
				'state' => rw_access_state( $cid ), 'cert' => rw_cert_effective( $cid )['on'],
				'last' => $last, 'at' => $at,
			);
		}
		usort( $out, function ( $a, $b ) { return max( $b['last'], $b['at'] ) <=> max( $a['last'], $a['at'] ); } );
		return $out;
	}

	private static function country_select( $current_name ) {
		$h = '<select id="rwp_country" name="rwp_country" autocomplete="country-name"><option value="">— اختر الدولة —</option>';
		foreach ( RWM_Register::countries() as $code => $name ) {
			$h .= '<option value="' . esc_attr( $code ) . '"' . selected( $current_name, $name, false ) . '>' . esc_html( $name ) . '</option>';
		}
		return $h . '</select>';
	}

	public static function shortcode() {
		if ( ! is_user_logged_in() ) {
			return '<p class="rw-reg__note">سجّل دخولك لعرض حسابك. <a href="' . esc_url( wp_login_url( (string) self::url() ) ) . '">تسجيل الدخول</a></p>';
		}
		wp_enqueue_style( 'rewaq-members', get_template_directory_uri() . '/assets/members.css', array( 'rewaq-style' ), RWM_VERSION );
		wp_enqueue_script( 'rewaq-pw-toggle', get_template_directory_uri() . '/assets/pw-toggle.js', array(), RWM_VERSION, true );

		$u     = wp_get_current_user();
		$uid   = (int) $u->ID;
		$m     = RWM_Repo::member( $uid );
		$name  = ( $m && $m['full_name'] !== '' ) ? $m['full_name'] : ( $u->display_name !== '' ? $u->display_name : $u->user_login );
		$fl    = self::take_flash( $uid );
		$tab   = isset( $fl['tab'] ) && $fl['tab'] === 'learn' ? 'learn' : 'data';
		$cs    = self::courses_data( $uid );
		$lessons_done = 0; $finished = 0;
		foreach ( $cs as $c ) { $lessons_done += $c['done']; if ( $c['finished'] ) { $finished++; } }
		$initial = mb_substr( trim( $name ), 0, 1 );

		ob_start();
		echo '<div class="rw-prof" data-rw-prof data-tab="' . esc_attr( $tab ) . '">';

		/* الترويسة */
		echo '<header class="rw-prof__head"><span class="rw-prof__av" aria-hidden="true">' . esc_html( $initial ) . '</span>';
		echo '<div class="rw-prof__who"><h2>' . esc_html( $name ) . '</h2><p dir="ltr">' . esc_html( $u->user_email ) . '</p></div>';
		echo '<a class="rw-btn rw-btn--line rw-prof__out" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">تسجيل الخروج</a></header>';

		/* إحصاءات سريعة */
		echo '<ul class="rw-prof__stats">';
		foreach ( array( array( count( $cs ), 'مساقاتي' ), array( $lessons_done, 'دروس منجزة' ), array( $finished, 'مساقات مكتملة' ) ) as $s ) {
			echo '<li><b>' . esc_html( number_format_i18n( $s[0] ) ) . '</b><span>' . esc_html( $s[1] ) . '</span></li>';
		}
		echo '</ul>';

		/* التبويبات */
		echo '<nav class="rw-prof__tabs" role="tablist" aria-label="أقسام الحساب">'
			. '<button type="button" role="tab" id="rwp-t-data" aria-controls="rwp-data" data-tab="data">بياناتي</button>'
			. '<button type="button" role="tab" id="rwp-t-learn" aria-controls="rwp-learn" data-tab="learn">متابعة التعليم</button></nav>';

		/* ===== قسم بياناتي ===== */
		echo '<section class="rw-prof__pane" id="rwp-data" role="tabpanel" aria-labelledby="rwp-t-data" data-pane="data">';
		if ( ! empty( $fl['ok'] ) ) { echo '<div class="rw-reg__ok" role="status">' . esc_html( $fl['ok'] ) . '</div>'; }
		if ( ! empty( $fl['errors'] ) ) {
			echo '<div class="rw-reg__errors" role="alert"><ul>';
			foreach ( (array) $fl['errors'] as $e ) { echo '<li>' . esc_html( $e ) . '</li>'; }
			echo '</ul></div>';
		}
		echo '<div class="rw-prof__card"><h3>البيانات الشخصية</h3>';
		echo '<form class="rw-prof__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="rwm_profile_data">';
		wp_nonce_field( 'rwm_profile_data', 'rwm_nonce' );
		echo '<p class="rw-reg__row"><label for="rwp_name">الاسم الكامل</label><input type="text" id="rwp_name" name="rwp_name" value="' . esc_attr( $name ) . '" required maxlength="80" autocomplete="name"></p>';
		echo '<p class="rw-reg__row"><label for="rwp_email">البريد الإلكتروني</label><input type="email" id="rwp_email" value="' . esc_attr( $u->user_email ) . '" dir="ltr" readonly disabled></p>';
		echo RWM_Register::gender_radios( 'rwp_gender', (string) get_user_meta( $uid, 'rwm_gender', true ), false, 'rwp_gender' ); // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرَّب داخل الدالة
		echo '<p class="rw-reg__row"><label for="rwp_phone">الجوال (اختياري)</label><input type="tel" id="rwp_phone" name="rwp_phone" value="' . esc_attr( $m ? $m['phone'] : '' ) . '" maxlength="40" dir="ltr" autocomplete="tel"></p>';
		echo '<p class="rw-reg__row"><label for="rwp_country">الدولة (اختياري)</label>' . self::country_select( $m ? $m['country'] : '' ) . '</p>';
		$since = $m ? self::fmt_date( self::ts( $m['created_at'] ) ) : '';
		$lastl = $m ? self::fmt_date( self::ts( $m['last_login_at'] ) ) : '';
		if ( $since !== '' || $lastl !== '' ) {
			echo '<p class="rw-prof__meta">' . ( $since !== '' ? 'عضو منذ ' . esc_html( $since ) : '' ) . ( $since !== '' && $lastl !== '' ? ' · ' : '' ) . ( $lastl !== '' ? 'آخر دخول ' . esc_html( $lastl ) : '' ) . '</p>';
		}
		echo '<p class="rw-reg__submit-row"><button type="submit" class="rw-btn">حفظ البيانات</button></p></form></div>';

		echo '<div class="rw-prof__card"><h3>تغيير كلمة السر</h3>';
		echo '<form class="rw-prof__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-rw-pass>';
		echo '<input type="hidden" name="action" value="rwm_profile_pass">';
		wp_nonce_field( 'rwm_profile_pass', 'rwm_nonce' );
		echo '<p class="rw-reg__row rw-prof__full"><label for="rwp_cur">كلمة السر الحالية</label><input type="password" id="rwp_cur" name="rwp_cur" required autocomplete="current-password" dir="ltr"></p>';
		echo '<p class="rw-reg__row"><label for="rwp_new">كلمة السر الجديدة (' . self::MIN_PASS . ' أحرف على الأقل)</label><input type="password" id="rwp_new" name="rwp_new" required minlength="' . self::MIN_PASS . '" autocomplete="new-password" dir="ltr"></p>';
		echo '<p class="rw-reg__row"><label for="rwp_new2">أعد كتابة كلمة السر الجديدة</label><input type="password" id="rwp_new2" name="rwp_new2" required minlength="' . self::MIN_PASS . '" autocomplete="new-password" dir="ltr"></p>';
		echo '<p class="rw-reg__match rw-prof__full" data-rw-match hidden>كلمتا السر غير متطابقتين.</p>';
		echo '<p class="rw-reg__submit-row"><button type="submit" class="rw-btn rw-btn--line">تغيير كلمة السر</button></p></form></div>';
		echo '</section>';

		/* ===== قسم متابعة التعليم ===== */
		echo '<section class="rw-prof__pane" id="rwp-learn" role="tabpanel" aria-labelledby="rwp-t-learn" data-pane="learn">';
		if ( ! $cs ) {
			$arch = get_post_type_archive_link( 'rw_course' );
			$bags = function_exists( 'rw_bags_url' ) ? rw_bags_url() : '';
			echo '<div class="rw-prof__empty"><p>لم تشترك في أي مساق بعد.</p><div class="rw-prof__ebtns">'
				. ( $bags ? '<a class="rw-btn" href="' . esc_url( $bags ) . '">تصفّح الحقائب</a>' : '' ) /* الأول = يمين في الواجهة العربية */
				. ( $arch ? '<a class="rw-btn" href="' . esc_url( $arch ) . '">تصفّح المساقات</a>' : '' )
				. '</div></div>';
		} else {
			echo '<div class="rw-prof__courses">';
			foreach ( $cs as $c ) {
				echo '<article class="rw-pc' . ( $c['finished'] ? ' is-done' : '' ) . '">';
				echo '<a class="rw-pc__thumb" href="' . esc_url( $c['url'] ) . '" tabindex="-1" aria-hidden="true">' . ( $c['thumb'] !== '' ? '<img src="' . esc_url( $c['thumb'] ) . '" alt="" loading="lazy">' : '<span>' . esc_html( mb_substr( $c['title'], 0, 1 ) ) . '</span>' ) . '</a>';
				echo '<div class="rw-pc__body"><h3 class="rw-pc__t"><a href="' . esc_url( $c['url'] ) . '">' . esc_html( $c['title'] ) . '</a></h3>';
				$meta = array();
				if ( $c['at'] ) { $meta[] = 'اشتراك منذ ' . self::fmt_date( $c['at'] ); }
				if ( $c['last'] ) { $meta[] = 'آخر نشاط ' . self::fmt_date( $c['last'] ); }
				if ( $meta ) { echo '<p class="rw-pc__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>'; }
				echo '<div class="rw-pc__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $c['pct'] . '"><i style="width:' . (int) $c['pct'] . '%"></i></div>';
				echo '<p class="rw-pc__txt">' . ( $c['total'] > 0
					? 'أنجزت ' . esc_html( number_format_i18n( $c['done'] ) ) . ' من ' . esc_html( number_format_i18n( $c['total'] ) ) . ' درسًا (' . esc_html( number_format_i18n( $c['pct'] ) ) . '٪)'
					: 'لا توجد دروس منشورة بعد.' ) . '</p>';
				echo '<p class="rw-pc__acts">';
				if ( $c['state'] === 'expired' ) {
					echo '<span class="rw-pc__badge rw-pc__badge--warn">انتهت مدة الوصول</span>';
				} elseif ( $c['finished'] ) {
					echo '<span class="rw-pc__badge">🎓 مكتمل</span>';
					if ( $c['cert'] ) { echo '<a class="rw-btn rw-btn--line" href="' . esc_url( $c['url'] ) . '">الشهادة</a>'; }
				} else {
					echo '<a class="rw-btn" href="' . esc_url( $c['next'] ) . '">' . ( $c['done'] > 0 ? 'تابع من حيث توقفت' : 'ابدأ التعلّم' ) . '</a>';
				}
				echo '<button type="button" class="rw-pc__unsub" data-rw-unsub data-course="' . (int) $c['id'] . '">إلغاء الاشتراك</button>';
				echo '</p></div></article>';
			}
			echo '</div>';
		}
		echo '</section></div>';
		?>
		<script>
		(function () {
			var root = document.querySelector('[data-rw-prof]');
			if (!root) { return; }
			/* إلغاء الاشتراك في مساق من صفحة الحساب: يبقى سجل الإنجاز محفوظًا إن اشترك الطالب ثانيةً */
			var UN = { ajax: <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, nonce: <?php echo wp_json_encode( wp_create_nonce( 'rw_study' ) ); ?> };
			root.addEventListener('click', function (e) {
				var u = e.target.closest('[data-rw-unsub]');
				if (!u) { return; }
				if (!confirm('هل تريد إلغاء اشتراكك في هذا المساق؟ يبقى سجل إنجازك محفوظًا إن اشتركت مرة أخرى.')) { return; }
				u.disabled = true;
				var fd = new FormData(); fd.append('action', 'rw_unsubscribe'); fd.append('nonce', UN.nonce); fd.append('course', u.getAttribute('data-course'));
				fetch(UN.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (j) {
					if (j && j.success) { var card = u.closest('.rw-pc'); if (card) { card.remove(); } if (!root.querySelector('.rw-pc')) { location.reload(); } }
					else { u.disabled = false; alert('تعذّر إلغاء الاشتراك، حدّث الصفحة وحاول مجددًا.'); }
				}).catch(function () { u.disabled = false; });
			});
			var tabs = [].slice.call(root.querySelectorAll('.rw-prof__tabs [data-tab]'));
			var panes = [].slice.call(root.querySelectorAll('[data-pane]'));
			function show(t) {
				if (t !== 'data' && t !== 'learn') { t = 'data'; }
				tabs.forEach(function (b) { var on = b.getAttribute('data-tab') === t; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
				panes.forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== t; });
			}
			tabs.forEach(function (b) { b.addEventListener('click', function () { var t = b.getAttribute('data-tab'); show(t); try { history.replaceState(null, '', '#' + t); } catch (e) {} }); });
			var h = (location.hash || '').replace('#', '');
			show(h === 'learn' || h === 'data' ? h : root.getAttribute('data-tab'));
			var f = root.querySelector('[data-rw-pass]');
			if (f) {
				var a = f.querySelector('[name="rwp_new"]'), b2 = f.querySelector('[name="rwp_new2"]'), m = f.querySelector('[data-rw-match]');
				var chk = function () { var bad = b2.value !== '' && a.value !== b2.value; m.hidden = !bad; return !bad; };
				a.addEventListener('input', chk); b2.addEventListener('input', chk);
				f.addEventListener('submit', function (e) { if (!chk() || a.value !== b2.value) { e.preventDefault(); m.hidden = false; b2.focus(); } });
			}
		})();
		</script>
		<?php
		return ob_get_clean();
	}

	/* ---------- المعالجة ---------- */
	public static function handle_data() {
		if ( ! is_user_logged_in() ) { wp_safe_redirect( wp_login_url( (string) self::url() ) ); exit; }
		check_admin_referer( 'rwm_profile_data', 'rwm_nonce' );
		$uid = get_current_user_id();
		$g   = function ( $k ) { return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; };

		$name  = mb_substr( trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $g( 'rwp_name' ) ) ) ), 0, 80 );
		$phone = mb_substr( trim( preg_replace( '/[^0-9+\-\s()]/u', '', sanitize_text_field( (string) $g( 'rwp_phone' ) ) ) ), 0, 40 );
		$code  = strtoupper( sanitize_text_field( (string) $g( 'rwp_country' ) ) );
		$cmap  = RWM_Register::countries();
		$country = ( $code !== '' && isset( $cmap[ $code ] ) ) ? $cmap[ $code ] : '';

		if ( mb_strlen( $name ) < 2 ) { self::back( $uid, array( 'errors' => array( 'اكتب اسمك الكامل.' ) ), 'data' ); }

		wp_update_user( array( 'ID' => $uid, 'display_name' => $name, 'first_name' => $name, 'nickname' => $name ) );
		RWM_Repo::update_profile( $uid, $name, $phone, $country );
		$gd = sanitize_key( (string) $g( 'rwp_gender' ) );
		if ( isset( RWM_Register::genders()[ $gd ] ) ) { update_user_meta( $uid, 'rwm_gender', $gd ); }
		self::back( $uid, array( 'ok' => 'تم حفظ بياناتك.' ), 'data' );
	}

	public static function handle_pass() {
		if ( ! is_user_logged_in() ) { wp_safe_redirect( wp_login_url( (string) self::url() ) ); exit; }
		check_admin_referer( 'rwm_profile_pass', 'rwm_nonce' );
		$uid  = get_current_user_id();
		$user = get_userdata( $uid );
		$g    = function ( $k ) { return isset( $_POST[ $k ] ) ? (string) wp_unslash( $_POST[ $k ] ) : ''; };
		$cur  = $g( 'rwp_cur' );
		$new  = $g( 'rwp_new' );
		$new2 = $g( 'rwp_new2' );

		$rk  = 'rwm_pp_' . $uid;
		$cnt = (int) get_transient( $rk );
		if ( $cnt >= self::MAX_PASS_TRIES ) { self::back( $uid, array( 'errors' => array( 'محاولات كثيرة. حاول بعد ساعة.' ) ), 'data' ); }
		set_transient( $rk, $cnt + 1, HOUR_IN_SECONDS );

		$errors = array();
		if ( $cur === '' || ! wp_check_password( $cur, $user->user_pass, $uid ) ) { $errors[] = 'كلمة السر الحالية غير صحيحة.'; }
		if ( strlen( $new ) < self::MIN_PASS ) { $errors[] = 'كلمة السر الجديدة لا تقل عن ' . self::MIN_PASS . ' أحرف.'; }
		if ( $new !== $new2 ) { $errors[] = 'كلمتا السر الجديدتان غير متطابقتين.'; }
		if ( $errors ) { self::back( $uid, array( 'errors' => $errors ), 'data' ); }

		wp_update_user( array( 'ID' => $uid, 'user_pass' => $new ) );
		/* تغيير كلمة السر يُنهي الجلسات؛ نُبقي العضو داخلًا على هذا الجهاز */
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true );
		delete_transient( $rk );
		self::back( $uid, array( 'ok' => 'تم تغيير كلمة السر.' ), 'data' );
	}
}

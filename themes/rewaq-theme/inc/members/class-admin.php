<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RWM_Admin {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_rwm_secq_save', array( __CLASS__, 'save_secq' ) );
		add_action( 'admin_post_rwm_reset_link', array( __CLASS__, 'reset_link' ) );
		add_action( 'admin_post_rwm_secq_reveal', array( __CLASS__, 'secq_reveal' ) );
		add_filter( 'parent_file', array( __CLASS__, 'keep_parent' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'keep_sub' ) );
	}

	/** رابط صفحة عضو واحد */
	public static function member_url( $uid, array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => 'rwm-member', 'uid' => (int) $uid ), $args ), admin_url( 'admin.php' ) );
	}
	/* صفحة العضو مخفية من القائمة؛ نُبقي قائمة «الأعضاء» مضاءة وهي مفتوحة */
	public static function keep_parent( $parent ) {
		return ( isset( $_GET['page'] ) && $_GET['page'] === 'rwm-member' ) ? 'rwm-members' : $parent;
	}
	public static function keep_sub( $sub ) {
		return ( isset( $_GET['page'] ) && $_GET['page'] === 'rwm-member' ) ? 'rwm-members' : $sub;
	}

	public static function menu() {
		add_menu_page( 'أعضاء رواق', 'الأعضاء', 'manage_options', 'rwm-members', array( __CLASS__, 'page_list' ), 'dashicons-groups', 58 );
		add_submenu_page( 'rwm-members', 'قائمة الأعضاء', 'قائمة الأعضاء', 'manage_options', 'rwm-members', array( __CLASS__, 'page_list' ) );
		add_submenu_page( 'options.php', 'بيانات العضو', 'بيانات العضو', 'manage_options', 'rwm-member', array( __CLASS__, 'page_member' ) ); /* مخفية من القائمة */
		add_submenu_page( 'rwm-members', 'الأسئلة الأمنية', 'الأسئلة الأمنية', 'manage_options', 'rwm-secq', array( __CLASS__, 'page_secq' ) );
	}

	/** يصدر رابط إعادة تعيين لعضو (يرسله المدير له يدويًا، مثلًا عبر تيليجرام). لا يُرسل بريد. الرابط يُعرض مرة واحدة ولا يوضع في عنوان الصفحة. */
	public static function reset_link() {
		$uid = isset( $_GET['uid'] ) ? absint( $_GET['uid'] ) : 0;
		if ( ! $uid || ! current_user_can( 'edit_user', $uid ) ) { wp_die( 'غير مسموح.' ); }
		check_admin_referer( 'rwm_reset_link_' . $uid );
		$user = get_userdata( $uid );
		$back = admin_url( 'admin.php?page=rwm-members' );
		if ( ! $user ) { wp_safe_redirect( $back ); exit; }
		$key = class_exists( 'RWM_Recover' ) ? RWM_Recover::issue_key( $user ) : get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) { wp_die( esc_html( $key->get_error_message() ) ); }
		$url = class_exists( 'RWM_Recover' ) ? RWM_Recover::url( array( 'key' => rawurlencode( $key ), 'login' => rawurlencode( $user->user_login ) ) ) : '';
		if ( $url === '' ) { $url = add_query_arg( array( 'action' => 'rp', 'key' => rawurlencode( $key ), 'login' => rawurlencode( $user->user_login ) ), site_url( 'wp-login.php' ) ); }
		set_transient( 'rwm_adm_link_' . get_current_user_id(), array( 'url' => $url, 'name' => $user->display_name ), 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'rl', 1, $back ) );
		exit;
	}

	public static function save_secq() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مسموح.' ); }
		check_admin_referer( 'rwm_secq_save' );
		$rows = isset( $_POST['sq'] ) && is_array( $_POST['sq'] ) ? wp_unslash( $_POST['sq'] ) : array();
		$res  = RWM_SecQ::save_items( array_values( $rows ) );
		$url  = admin_url( 'admin.php?page=rwm-secq' );
		wp_safe_redirect( add_query_arg( is_wp_error( $res ) ? array( 'err' => 'few' ) : array( 'saved' => 1 ), $url ) );
		exit;
	}

	public static function page_secq() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$items = RWM_SecQ::items();
		$use   = RWM_SecQ::usage();
		echo '<div class="wrap"><h1>الأسئلة الأمنية</h1>';
		if ( ! empty( $_GET['saved'] ) ) { echo '<div class="notice notice-success is-dismissible"><p>تم الحفظ.</p></div>'; }
		if ( ! empty( $_GET['err'] ) ) { echo '<div class="notice notice-error"><p>لم يُحفظ التعديل: يلزم ' . (int) RWM_SecQ::COUNT . ' أسئلة نشطة على الأقل.</p></div>'; }
		echo '<p>يختار كل عضو ' . (int) RWM_SecQ::COUNT . ' أسئلة من الأسئلة <strong>النشطة</strong> عند التسجيل. لا يمكن حذف سؤال اختاره أعضاء لأن استعادتهم تعتمد عليه: أوقفه فيختفي من التسجيل الجديد ويبقى صالحًا لمن اختاروه. تعديل نص السؤال يسري على الجميع، فاحرص أن يبقى بالمعنى نفسه.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="rwm_secq_save">';
		wp_nonce_field( 'rwm_secq_save' );
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th style="width:90px">الترتيب</th><th>نص السؤال</th><th style="width:70px">نشط</th><th style="width:90px">عدد الأعضاء</th></tr></thead><tbody id="rwm-sq-body">';
		foreach ( $items as $i => $it ) {
			self::secq_row( $i, $it, isset( $use[ $it['key'] ] ) ? $use[ $it['key'] ] : 0 );
		}
		echo '</tbody></table>';
		echo '<p><button type="button" class="button" id="rwm-sq-add">+ إضافة سؤال</button> ';
		submit_button( 'حفظ', 'primary', 'submit', false );
		echo '</p></form>';
		echo '<template id="rwm-sq-tpl">'; self::secq_row( '__I__', array( 'key' => '', 'label' => '', 'active' => 1 ), 0 ); echo '</template>';
		?>
		<script>
		(function () {
			var body = document.getElementById('rwm-sq-body'), tpl = document.getElementById('rwm-sq-tpl'), n = body.rows.length;
			document.getElementById('rwm-sq-add').addEventListener('click', function () {
				var h = tpl.innerHTML.replace(/__I__/g, 'n' + (n++));
				body.insertAdjacentHTML('beforeend', h);
				body.lastElementChild.querySelector('input[type=text]').focus();
			});
			body.addEventListener('click', function (e) {
				var b = e.target.closest('[data-mv]'); if (!b) { return; }
				var tr = b.closest('tr');
				if (b.dataset.mv === 'up' && tr.previousElementSibling) { body.insertBefore(tr, tr.previousElementSibling); }
				if (b.dataset.mv === 'down' && tr.nextElementSibling) { body.insertBefore(tr.nextElementSibling, tr); }
			});
		})();
		</script>
		<?php
		echo '</div>';
	}

	private static function secq_row( $i, $it, $count ) {
		$n = 'sq[' . $i . ']';
		echo '<tr><td><button type="button" class="button button-small" data-mv="up" aria-label="أعلى">↑</button> <button type="button" class="button button-small" data-mv="down" aria-label="أسفل">↓</button></td>';
		echo '<td><input type="hidden" name="' . esc_attr( $n ) . '[key]" value="' . esc_attr( $it['key'] ) . '">';
		echo '<input type="text" class="large-text" maxlength="120" name="' . esc_attr( $n ) . '[label]" value="' . esc_attr( $it['label'] ) . '" placeholder="اكتب السؤال"></td>';
		echo '<td><input type="checkbox" name="' . esc_attr( $n ) . '[active]" value="1"' . checked( ! empty( $it['active'] ), true, false ) . '></td>';
		echo '<td>' . (int) $count . '</td></tr>';
	}

	/* ---------- كشف الأسئلة الأمنية لعضو: يتطلب كلمة سر المدير الحالي ---------- */
	private static function reveal_key( $uid ) { return 'rwm_rv_' . get_current_user_id() . '_' . (int) $uid; }

	public static function secq_reveal() {
		$uid = isset( $_POST['uid'] ) ? absint( $_POST['uid'] ) : 0;
		if ( ! $uid || ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مسموح.' ); }
		check_admin_referer( 'rwm_secq_reveal_' . $uid );
		$me = wp_get_current_user();
		if ( ! empty( $_POST['hide'] ) ) {
			delete_transient( self::reveal_key( $uid ) );
			wp_safe_redirect( self::member_url( $uid ) . '#rwm-sec' ); exit;
		}
		$fk   = 'rwm_rvfail_' . $me->ID;
		$fail = (int) get_transient( $fk );
		if ( $fail >= 5 ) { wp_safe_redirect( self::member_url( $uid, array( 'rv' => 'lock' ) ) . '#rwm-sec' ); exit; }
		$pw = isset( $_POST['rwm_admin_pass'] ) ? (string) wp_unslash( $_POST['rwm_admin_pass'] ) : '';
		if ( $pw !== '' && wp_check_password( $pw, $me->user_pass, $me->ID ) ) {
			delete_transient( $fk );
			set_transient( self::reveal_key( $uid ), 1, 5 * MINUTE_IN_SECONDS ); /* يُخفى تلقائيًا بعد ٥ دقائق */
			wp_safe_redirect( self::member_url( $uid ) . '#rwm-sec' ); exit;
		}
		set_transient( $fk, $fail + 1, 15 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::member_url( $uid, array( 'rv' => 'bad' ) ) . '#rwm-sec' ); exit;
	}

	private static function fmt( $gmt ) {
		return empty( $gmt ) ? '—' : esc_html( get_date_from_gmt( $gmt, 'Y/m/d H:i' ) );
	}

	/** صفحة عضو واحد: كل ما كتبه ما عدا كلمة السر، والأسئلة الأمنية مخفية حتى يُدخل المدير كلمة سره */
	public static function page_member() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$uid  = isset( $_GET['uid'] ) ? absint( $_GET['uid'] ) : 0;
		$user = $uid ? get_userdata( $uid ) : false;
		$list = admin_url( 'admin.php?page=rwm-members' );
		if ( ! $user ) { echo '<div class="wrap"><h1>العضو غير موجود</h1><p><a href="' . esc_url( $list ) . '">← قائمة الأعضاء</a></p></div>'; return; }

		$m   = RWM_Repo::member( $uid );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT status, notes FROM ' . RWM_Repo::t( 'members' ) . ' WHERE user_id = %d', $uid ), ARRAY_A );
		$gen = RWM_Register::genders();
		$gk  = (string) get_user_meta( $uid, 'rwm_gender', true );
		$name = ( $m && $m['full_name'] !== '' ) ? $m['full_name'] : $user->display_name;

		$info = array(
			'الاسم الكامل'      => esc_html( $name ),
			'البريد الإلكتروني' => '<span dir="ltr">' . esc_html( $user->user_email ) . '</span>',
			'النوع'             => isset( $gen[ $gk ] ) ? esc_html( $gen[ $gk ] ) : '—',
			'الجوال'            => ( $m && $m['phone'] !== '' ) ? '<span dir="ltr">' . esc_html( $m['phone'] ) . '</span>' : '—',
			'الدولة'            => ( $m && $m['country'] !== '' ) ? esc_html( $m['country'] ) : '—',
			'اسم المستخدم'      => '<span dir="ltr">' . esc_html( $user->user_login ) . '</span>',
			'الحالة'            => ( $row && $row['status'] === 'suspended' ) ? 'موقوف' : 'نشط',
			'تاريخ التسجيل'     => self::fmt( $m ? $m['created_at'] : '' ),
			'آخر دخول'          => self::fmt( $m ? $m['last_login_at'] : '' ),
			'كلمة السر'         => '<span class="rwm-mask">••••••••</span> <small>لا تُعرض أبدًا (مخزّنة مُشفَّرة)</small>',
		);
		if ( $row && trim( (string) $row['notes'] ) !== '' ) { $info['ملاحظات'] = nl2br( esc_html( $row['notes'] ) ); }

		$stats = RWM_Repo::course_stats( $uid );
		$enr   = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT course_id, status, enrolled_at, completed_at, cert_name FROM ' . RWM_Repo::t( 'enrollments' ) . " WHERE user_id = %d AND status <> 'cancelled' ORDER BY enrolled_at DESC", $uid ), ARRAY_A );

		$revealed = (bool) get_transient( self::reveal_key( $uid ) );
		$keys     = RWM_SecQ::user_keys( $uid );
		$qs       = RWM_SecQ::questions();
		$rv       = isset( $_GET['rv'] ) ? sanitize_key( $_GET['rv'] ) : '';

		echo '<div class="wrap rwm-mp"><h1 class="wp-heading-inline">' . esc_html( $name ) . '</h1> <a href="' . esc_url( $list ) . '" class="page-title-action">← قائمة الأعضاء</a><hr class="wp-header-end">';
		echo '<style>
		.rwm-mp .rwm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:18px;align-items:start;margin-top:14px}
		.rwm-mp .rwm-card{background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:18px 20px}
		.rwm-mp .rwm-card h2{margin:0 0 12px;font-size:16px;padding:0}
		.rwm-mp .rwm-card--full{grid-column:1/-1}
		.rwm-mp dl{margin:0;display:grid;grid-template-columns:150px 1fr;gap:10px 14px}
		.rwm-mp dt{font-weight:700;color:#50575e}.rwm-mp dd{margin:0;overflow-wrap:anywhere}
		.rwm-mp .rwm-mask{letter-spacing:2px;color:#787c82}
		.rwm-mp .rwm-q{padding:10px 12px;border:1px solid #dcdcde;border-radius:8px;margin:0 0 8px;background:#f6f7f7}
		.rwm-mp .rwm-q b{display:block;color:#50575e;font-size:12px;margin-bottom:2px}
		.rwm-mp .rwm-lock{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:12px}
		.rwm-mp .rwm-lock input[type=password]{min-width:220px}
		</style>';
		if ( $rv === 'bad' ) { echo '<div class="notice notice-error"><p>كلمة السر غير صحيحة.</p></div>'; }
		if ( $rv === 'lock' ) { echo '<div class="notice notice-error"><p>محاولات خاطئة كثيرة. حاول بعد ١٥ دقيقة.</p></div>'; }

		echo '<div class="rwm-grid"><div class="rwm-card"><h2>البيانات التي سجّلها العضو</h2><dl>';
		foreach ( $info as $k => $v ) { echo '<dt>' . esc_html( $k ) . '</dt><dd>' . $v . '</dd>'; } // phpcs:ignore WordPress.Security.EscapeOutput -- القيم مُهرَّبة أعلاه
		echo '</dl></div>';

		/* الأسئلة الأمنية */
		echo '<div class="rwm-card" id="rwm-sec"><h2>الأسئلة الأمنية</h2>';
		if ( ! $keys ) {
			echo '<p>لم يضبط هذا العضو أسئلته الأمنية.</p>';
		} else {
			foreach ( $keys as $i => $k ) {
				echo '<div class="rwm-q"><b>السؤال ' . (int) ( $i + 1 ) . '</b>';
				echo $revealed ? esc_html( $qs[ $k ] ) : '<span class="rwm-mask">••••••••••••••••</span>';
				echo '</div>';
			}
			$act = esc_url( admin_url( 'admin-post.php' ) );
			if ( $revealed ) {
				echo '<p class="description">الإجابات مخزّنة مُجزَّأة (لا رجعة فيها) لحماية العضو، فلا يمكن عرضها لأحد. تُخفى الأسئلة تلقائيًا بعد ٥ دقائق.</p>';
				echo '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="rwm_secq_reveal"><input type="hidden" name="uid" value="' . (int) $uid . '"><input type="hidden" name="hide" value="1">';
				wp_nonce_field( 'rwm_secq_reveal_' . $uid );
				echo '<button class="button">إخفاء الأسئلة</button></form>';
			} else {
				echo '<form method="post" action="' . $act . '" class="rwm-lock" autocomplete="off"><input type="hidden" name="action" value="rwm_secq_reveal"><input type="hidden" name="uid" value="' . (int) $uid . '">';
				wp_nonce_field( 'rwm_secq_reveal_' . $uid );
				echo '<input type="password" name="rwm_admin_pass" required autocomplete="current-password" placeholder="كلمة سر المدير" dir="ltr"> <button class="button button-primary">إظهار الأسئلة</button></form>';
				echo '<p class="description">لإظهار الأسئلة أدخل كلمة سر حسابك كمدير.</p>';
			}
		}
		echo '</div>';

		/* المساقات */
		echo '<div class="rwm-card rwm-card--full"><h2>المساقات</h2>';
		if ( ! $enr ) { echo '<p>لا اشتراكات.</p>'; }
		else {
			echo '<table class="widefat striped"><thead><tr><th>المساق</th><th>الحالة</th><th>تاريخ الاشتراك</th><th>الدروس المنجزة</th><th>اسم الشهادة</th></tr></thead><tbody>';
			foreach ( $enr as $e ) {
				$cid = (int) $e['course_id'];
				echo '<tr><td>' . esc_html( get_the_title( $cid ) ?: '#' . $cid ) . '</td><td>' . esc_html( $e['completed_at'] ? 'مكتمل' : 'جارٍ' ) . '</td><td>' . self::fmt( $e['enrolled_at'] ) . '</td><td>' . (int) ( isset( $stats[ $cid ] ) ? $stats[ $cid ]['c'] : 0 ) . '</td><td>' . ( $e['cert_name'] !== '' ? esc_html( $e['cert_name'] ) : '—' ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		/* إجراءات */
		$link = wp_nonce_url( admin_url( 'admin-post.php?action=rwm_reset_link&uid=' . $uid ), 'rwm_reset_link_' . $uid );
		echo '<div class="rwm-card rwm-card--full"><h2>إجراءات</h2><a class="button" href="' . esc_url( $link ) . '">إصدار رابط إعادة تعيين كلمة السر</a></div>';
		echo '</div></div>';
	}

	private static function count( $table ) {
		global $wpdb;
		$where = $table === 'enrollments' ? " WHERE status <> 'cancelled'" : '';
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . RWM_Repo::t( $table ) . $where );
	}

	public static function page_list() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		require_once RWM_DIR . 'class-members-table.php';
		$t = new RWM_Members_Table();
		$t->prepare_items();
		echo '<div class="wrap"><h1>أعضاء رواق</h1>';
		if ( ! empty( $_GET['rl'] ) ) {
			$ck = 'rwm_adm_link_' . get_current_user_id();
			$rl = get_transient( $ck );
			if ( is_array( $rl ) ) {
				delete_transient( $ck ); /* يُعرض مرة واحدة */
				echo '<div class="notice notice-success"><p>رابط إعادة تعيين كلمة السر للعضو <strong>' . esc_html( $rl['name'] ) . '</strong> (صالح ٢٤ ساعة ويُستخدم مرة واحدة). أرسله له بنفسك ولا تنشره:</p>'
					. '<p><input type="text" readonly dir="ltr" class="large-text" value="' . esc_attr( $rl['url'] ) . '" onclick="this.select()"> '
					. '<button type="button" class="button" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent=\'تم النسخ\'">نسخ</button></p></div>';
			}
		}
		printf( '<p>الأعضاء: <strong>%d</strong> &nbsp;|&nbsp; الاشتراكات: <strong>%d</strong> &nbsp;|&nbsp; الدروس المنجزة: <strong>%d</strong></p>',
			self::count( 'members' ), self::count( 'enrollments' ), self::count( 'progress' ) );
		echo '<form method="get"><input type="hidden" name="page" value="rwm-members">';
		$t->search_box( 'بحث بالاسم أو البريد أو الجوال', 'rwm' );
		$t->display();
		echo '</form></div>';
	}
}

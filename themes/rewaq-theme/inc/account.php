<?php
/**
 * أيقونة الحساب في الترويسة (بعد أيقونة البحث) ونافذتها الزجاجية:
 *  - زائر: «تسجيل الدخول» و«إنشاء حساب» (و«نسيت كلمة السر؟»).
 *  - مسجّل الدخول: اسمه وزر «تسجيل الخروج» (ورابط لوحة التحكم لمن يحرّر المحتوى).
 * تفتح النافذة من الزر في الترويسة، أو من أي عنصر فيه data-account-open، أو رابط #account (مثلًا في القائمة).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_account_icon() {
	return '<svg class="rw-acct__ico" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
}

/** زر الترويسة */
function rw_account_button() {
	return '<button class="rw-acct-btn" type="button" data-account-open aria-haspopup="dialog" aria-label="حسابي">' . rw_account_icon() . '</button>';
}

/** الصفحة الحالية، ليعود إليها الزائر بعد الدخول أو التسجيل أو الخروج */
function rw_account_here() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	return esc_url_raw( home_url( $uri ) );
}

add_action( 'wp_footer', function () {
	$here = rw_account_here();
	?>
<div class="rw-amodal" id="rw-account" hidden role="dialog" aria-modal="true" aria-label="حسابي">
	<div class="rw-amodal__bg" data-close></div>
	<div class="rw-amodal__box">
		<button class="rw-amodal__x" type="button" data-close aria-label="إغلاق">&times;</button>
		<div class="rw-amodal__ico"><?php echo rw_account_icon(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php if ( is_user_logged_in() ) :
			$u = wp_get_current_user();
			$n = $u->display_name !== '' ? $u->display_name : $u->user_login; ?>
			<h2 class="rw-amodal__t">أهلًا، <?php echo esc_html( $n ); ?></h2>
			<p class="rw-amodal__d">أنت مسجّل دخولك.</p>
			<div class="rw-amodal__acts">
				<?php $prof = class_exists( 'RWM_Profile' ) ? RWM_Profile::url() : ''; if ( $prof !== '' ) : ?>
					<a class="rw-btn" href="<?php echo esc_url( $prof ); ?>">صفحتي</a>
				<?php endif; ?>
				<?php if ( class_exists( 'RWM_Profile' ) ? RWM_Profile::can_use_admin() : current_user_can( 'edit_posts' ) ) : ?>
					<a class="rw-btn rw-btn--line" href="<?php echo esc_url( admin_url() ); ?>">لوحة التحكم</a>
				<?php endif; ?>
				<a class="rw-btn rw-btn--line" href="<?php echo esc_url( wp_logout_url( $here ) ); ?>">تسجيل الخروج</a>
			</div>
		<?php else :
			$reg = class_exists( 'RWM_Register' ) ? RWM_Register::url( $here ) : '';
			if ( $reg === '' && get_option( 'users_can_register' ) ) { $reg = wp_registration_url(); } ?>
			<h2 class="rw-amodal__t">مرحبًا بك</h2>
			<p class="rw-amodal__d">سجّل دخولك لمتابعة مساقاتك، أو أنشئ حسابًا جديدًا.</p>
			<div class="rw-amodal__acts">
				<a class="rw-btn" href="<?php echo esc_url( wp_login_url( $here ) ); ?>">تسجيل الدخول</a>
				<?php if ( $reg !== '' ) : ?>
					<a class="rw-btn rw-btn--line" href="<?php echo esc_url( $reg ); ?>">إنشاء حساب جديد</a>
				<?php endif; ?>
			</div>
			<p class="rw-amodal__lost"><a href="<?php echo esc_url( wp_lostpassword_url( $here ) ); ?>">نسيت كلمة السر؟</a></p>
		<?php endif; ?>
	</div>
</div>
<?php }, 6 );

<?php
/**
 * اللوحة ← الإعدادات ← إعدادات ووردبريس: اللغة والوقت والروابط ومحركات البحث والتعليقات (كما في لوحة موقع الصغار).
 * للمدير فقط. يُكتب ما تغيّر وحده، وشكل روابط الموقع لا يتغيّر من هنا.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** عناصر القسم في بحث اللوحة: الاسم ← مكانه في الصفحة. */
function wqp_wp_index() {
	return array(
		'لغة لوحة ووردبريس' => '#f-lang', 'المنطقة الزمنية' => '#f-tz', 'إصلاح الروابط الدائمة' => '#cz-links',
		'ظهور الموقع في جوجل ومحركات البحث' => '#cz-visit', 'التعليقات' => '#cz-visit', 'بريد إدارة الموقع' => '#cz-mail',
	);
}

function wqp_wp_card( $id, $title ) { echo '<section class="wqp-card" id="cz-' . esc_attr( $id ) . '"><header class="wqp-card__head"><h2>' . esc_html( $title ) . '</h2></header><div class="wqp-fields">'; }
/** الحقل المخفي قبل المربع يرسل 0 عند إلغاء تحديده، فيُفرَّق بين «أُلغي» و«لم يصل». */
function wqp_wp_check( $name, $on, $label ) { echo '<label class="wqp-check"><input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( $on, true, false ) . '> <span>' . esc_html( $label ) . '</span></label>'; }

function wqp_wp_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	$tz = (string) get_option( 'timezone_string' );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wqp_wp">';
	wp_nonce_field( 'wqp_wp', '_wpnonce', false );

	wqp_wp_card( 'lang', 'اللغة والوقت' );
	echo '<div class="wqp-field" id="f-lang"><label class="wqp-label" for="WPLANG">لغة لوحة ووردبريس</label>';
	wp_dropdown_languages( array( 'name' => 'WPLANG', 'id' => 'WPLANG', 'selected' => (string) get_option( 'WPLANG' ), 'languages' => get_available_languages(), 'show_available_translations' => current_user_can( 'install_languages' ) ) );
	echo '<p class="wqp-desc">العربية تُنزَّل تلقائيًا عند اختيارها إن سمحت الاستضافة.</p></div>';
	/* المنطقة غير المحددة تبقى كما هي حتى يختارها المدير، فلا يغيّرها الحفظ دون قصد */
	echo '<div class="wqp-field" id="f-tz"><label class="wqp-label" for="wqp-tz">المنطقة الزمنية</label><select name="timezone_string" id="wqp-tz">' . ( $tz === '' ? '<option value="" selected>كما هي الآن (' . esc_html( wp_timezone_string() ) . ')</option>' : '' ) . wp_timezone_choice( $tz !== '' ? $tz : 'none', get_user_locale() ) . '</select><p class="wqp-desc">لتواريخ المحتوى والنشر المجدول.</p></div>';
	echo '</div></section>';

	wqp_wp_card( 'links', 'الروابط' );
	echo get_option( 'permalink_structure' ) ? '<p class="wqp-desc">إن ظهرت «الصفحة غير موجودة» لصفحة موجودة فعلًا، فحدّد هذا المربع واحفظ. عناوين الصفحات لا تتغيّر.</p>' : '<p class="wqp-flash wqp-flash--error">روابط الموقع على الشكل البسيط، فقد لا تعمل بعض صفحاته. غيّرها من <a href="' . esc_url( wqp_admin_link( 'options-permalink.php' ) ) . '">الروابط الدائمة</a>.</p>';
	echo '<label class="wqp-check"><input type="checkbox" name="fix_links" value="1"> <span>إعادة ضبط الروابط عند الحفظ</span></label></div></section>';

	wqp_wp_card( 'visit', 'الزوار ومحركات البحث' );
	wqp_wp_check( 'blog_public', (bool) get_option( 'blog_public' ), 'السماح لجوجل ومحركات البحث بإظهار الموقع' );
	wqp_wp_check( 'no_comments', get_option( 'default_comment_status' ) === 'closed', 'إيقاف تعليقات ووردبريس على المحتوى الجديد (الموقع لا يعرضها)' );
	echo '</div></section>';

	wqp_wp_card( 'mail', 'بريد إدارة الموقع' );
	echo '<p class="wqp-desc">تصل إليه تنبيهات ووردبريس: <b dir="ltr">' . esc_html( (string) get_option( 'admin_email' ) ) . '</b>. تغييره يحتاج تأكيدًا من البريد الجديد، فيتم من <a href="' . esc_url( wqp_admin_link( 'options-general.php' ) ) . '">إعدادات ووردبريس العامة</a>.</p></div></section>';
	echo '<p class="wqp-mail__do"><button type="submit" class="wqp-btn wqp-btn--primary">حفظ</button></p></form>';
}

add_action( 'admin_post_wqp_wp', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wqp_wp' );
	$g   = function ( $k ) { return isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : null; };
	$msg = array( 'ok', 'حُفظت الإعدادات.' );

	$lang = $g( 'WPLANG' );
	if ( $lang !== null && $lang !== (string) get_option( 'WPLANG' ) ) {
		if ( $lang !== '' && ! in_array( $lang, get_available_languages(), true ) && current_user_can( 'install_languages' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/translation-install.php';
			if ( wp_can_install_language_pack() ) { wp_download_language_pack( $lang ); }
		}
		if ( $lang === '' || in_array( $lang, get_available_languages(), true ) ) { update_option( 'WPLANG', $lang ); }
		else { $msg = array( 'error', 'تعذّر تنزيل اللغة المختارة، فبقيت اللغة كما هي. حُفظت بقية الإعدادات.' ); }
	}
	$tz = $g( 'timezone_string' );
	if ( $tz && $tz !== get_option( 'timezone_string' ) ) {
		if ( in_array( $tz, timezone_identifiers_list( DateTimeZone::ALL_WITH_BC ), true ) ) { update_option( 'timezone_string', $tz ); update_option( 'gmt_offset', '' ); }
		elseif ( preg_match( '/^UTC([+-]\d{1,2}(?:\.\d{1,2})?)$/', $tz, $m ) ) { update_option( 'timezone_string', '' ); update_option( 'gmt_offset', $m[1] ); }
	}
	$pub = $g( 'blog_public' );
	if ( $pub !== null && (bool) $pub !== (bool) get_option( 'blog_public' ) ) { update_option( 'blog_public', $pub ? 1 : 0 ); }
	$noc = $g( 'no_comments' );
	if ( $noc !== null && (bool) $noc !== ( get_option( 'default_comment_status' ) === 'closed' ) ) {
		update_option( 'default_comment_status', $noc ? 'closed' : 'open' );
		update_option( 'default_ping_status', $noc ? 'closed' : 'open' );
	}
	if ( $g( 'fix_links' ) ) { flush_rewrite_rules( false ); }
	wqp_flash( $msg );
	wp_safe_redirect( wqp_url( 'wp' ) );
	exit;
} );

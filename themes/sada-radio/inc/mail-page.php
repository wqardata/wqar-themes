<?php
/**
 * الإذاعة ← البريد: حالة بريد الموقع، والمرسل، ورسالة التجربة، وتأكيد وصولها.
 * الحفظ والإرسال نفسهما في inc/site-core.php (admin_post_wq_mail)، وهذا الملف للعرض فقط.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** الحالة: ready مؤكد، error فشل آخر إرسال، sent أُرسلت التجربة وتنتظر التأكيد، new لم تُجرَّب */
function sada_mail_state() {
	$e = get_option( 'wq_mail_error' );
	if ( is_array( $e ) && $e[0] > time() - WEEK_IN_SECONDS ) { return 'error'; } /* خطأ أقدم من أسبوع لا يعبّر عن الحال الآن */
	if ( wq_mail_ready() ) { return 'ready'; }
	return get_option( 'wq_mail_tested' ) === wq_mail_from() ? 'sent' : 'new';
}

/* التأكيد هنا علامة للمدير فقط: ووردبريس يرسل رابط الاستعادة بالبريد أُكّد أم لم يؤكَّد */
function sada_mail_info() {
	return array(
		'ready' => array( 'yes-alt', 'البريد يعمل', 'أكدتَ وصول رسالة التجربة. من ينسى كلمة السر يصله رابط على بريده.' ),
		'sent'  => array( 'clock', 'بانتظار تأكيدك', 'أُرسلت رسالة التجربة. إن وصلتك فأكّد ذلك في الخطوة الثانية.' ),
		'new'   => array( 'email-alt', 'لم يُجرَّب البريد بعد', 'رابط استعادة كلمة السر يصل بالبريد، فأرسل رسالة تجربة لتتأكد أن رسائل الموقع تصل.' ),
		'error' => array( 'warning', 'تعذّر إرسال آخر رسالة', 'قد لا يصل رابط استعادة كلمة السر حتى يُصلح هذا. أرسل رسالة تجربة لترى هل ما زالت المشكلة قائمة.' ),
	);
}

function sada_mail_form() {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wq_mail">';
	wp_nonce_field( 'wq_mail', '_wpnonce', false );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'sada-home', 'بريد الموقع', 'البريد', 'manage_options', 'sada-mail', 'sada_mail_page' );
} );

function sada_mail_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$st   = sada_mail_state();
	$sent = get_option( 'wq_mail_tested' ) === wq_mail_from();
	$err  = get_option( 'wq_mail_error' );
	$from = wq_mail_from();
	$i    = sada_mail_info()[ $st ];
	$tone = array( 'ready' => 'success', 'sent' => 'info', 'new' => 'warning', 'error' => 'error' );

	echo '<div class="wrap" dir="rtl"><h1>البريد</h1>';
	wq_flash_html();
	/* inline: يبقى الصندوق في مكانه ولا ينقله ووردبريس إلى أعلى الصفحة */
	echo '<div class="notice inline notice-' . esc_attr( $tone[ $st ] ) . '" style="max-width:760px"><p style="font-size:15px"><span class="dashicons dashicons-' . esc_attr( $i[0] ) . '" aria-hidden="true"></span> <strong>' . esc_html( $i[1] ) . '</strong></p><p>' . esc_html( $i[2] ) . '</p>';
	if ( $st === 'error' ) { echo '<p style="overflow-wrap:anywhere">' . esc_html( wp_date( 'j F، H:i', (int) $err[0] ) ) . ' — <span dir="auto">' . esc_html( $err[1] ) . '</span></p>'; }
	echo '</div>';

	echo '<h2>١. أرسل رسالة تجربة</h2><p>يُحفظ المرسل عند الإرسال، ويظهر هذا الاسم والعنوان في رسائل الموقع.</p>';
	sada_mail_form();
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row"><label for="sada-m-name">اسم المرسل</label></th><td><input type="text" class="regular-text" id="sada-m-name" name="name" maxlength="80" value="' . esc_attr( wq_mail_name() ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="sada-m-from">يُرسل من</label></th><td><input type="email" class="regular-text" id="sada-m-from" name="from" dir="ltr" required value="' . esc_attr( $from ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="sada-m-to">أرسل التجربة إلى</label></th><td><input type="email" class="regular-text" id="sada-m-to" name="to" dir="ltr" required value="' . esc_attr( wp_get_current_user()->user_email ) . '"></td></tr>';
	echo '</table><p><button type="submit" class="button' . ( $st === 'sent' ? '' : ' button-primary' ) . '" name="do" value="test">' . ( $sent ? 'إرسال رسالة تجربة أخرى' : 'حفظ وإرسال رسالة تجربة' ) . '</button></p></form>';

	echo '<h2>٢. أكّد وصولها</h2>';
	if ( wq_mail_ready() ) {
		echo '<p>مؤكد. الرسائل تُرسل من <b dir="ltr">' . esc_html( $from ) . '</b>. إن غيّرت العنوان فأعد التجربة.</p>';
	} elseif ( $sent ) {
		echo '<p>افتح بريدك وابحث عن «رسالة تجربة»، وانظر في الرسائل غير المرغوبة أيضًا. لا تضغط الزر إلا إن رأيت الرسالة بنفسك.</p>';
		sada_mail_form();
		echo '<p><button type="submit" class="button button-primary" name="do" value="ok">وصلتني الرسالة</button></p></form>';
	} else {
		echo '<p>يظهر زر التأكيد هنا بعد إرسال رسالة التجربة.</p>';
	}

	echo '<h2>ما يرسله الموقع</h2><ul class="ul-disc">';
	echo '<li>رابط استعادة كلمة السر لمن يطلبه من <a href="' . esc_url( wp_lostpassword_url() ) . '" target="_blank" rel="noopener">صفحة «نسيت كلمة المرور»</a>.</li>';
	echo '<li>تنبيهات ووردبريس لإدارة الموقع، وتصل إلى <b dir="ltr">' . esc_html( (string) get_option( 'admin_email' ) ) . '</b>.</li></ul>';

	echo '<h2>لم تصل الرسالة؟</h2><ol>';
	echo '<li>انتظر خمس دقائق، وابحث في الرسائل غير المرغوبة.</li>';
	echo '<li>تأكد أن البريد <b dir="ltr">' . esc_html( $from ) . '</b> موجود فعلًا في استضافتك.</li>';
	echo '<li>جرّب الإرسال إلى بريد آخر، مثل Gmail إن كنت جرّبت Outlook.</li>';
	echo '<li>إن بقيت لا تصل فاسأل دعم الاستضافة: «هل رسائل الموقع المرسلة من هذا العنوان مسموحة؟ وهل SPF وDKIM مضبوطان لنطاقي؟»</li>';
	echo '</ol></div>';
}

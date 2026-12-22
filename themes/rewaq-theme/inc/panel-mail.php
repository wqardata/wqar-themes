<?php
/**
 * اللوحة ← الإدارة ← البريد: حالة بريد الموقع، والمرسل، ورسالة التجربة، وتأكيد وصولها.
 * الحفظ والإرسال نفسهما في inc/site-core.php (admin_post_wq_mail)، وهذا الملف للعرض فقط.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wq_site_mail_page() { return rwp_url( 'mail' ); }

/** الحالة: ready معتمد، error فشل آخر إرسال، sent أُرسلت التجربة وتنتظر التأكيد، new لم تُجرَّب */
function rwp_mail_state() {
	$e = get_option( 'wq_mail_error' );
	if ( is_array( $e ) && $e[0] > time() - WEEK_IN_SECONDS ) { return 'error'; } /* خطأ أقدم من أسبوع لا يعبّر عن الحال الآن */
	if ( wq_mail_ready() ) { return 'ready'; }
	return get_option( 'wq_mail_tested' ) === wq_mail_from() ? 'sent' : 'new';
}

function rwp_mail_form( $id = '' ) {
	echo '<form method="post"' . ( $id !== '' ? ' id="' . esc_attr( $id ) . '"' : '' ) . ' action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wq_mail">';
	wp_nonce_field( 'wq_mail', '_wpnonce', false );
}

function rwp_mail_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$st    = rwp_mail_state();
	$ready = wq_mail_ready();
	$sent  = get_option( 'wq_mail_tested' ) === wq_mail_from();
	$err   = get_option( 'wq_mail_error' );
	$from  = wq_mail_from();
	$info  = array(
		'ready' => array( 'yes-alt', 'البريد يعمل', 'أكدتَ وصول رسالة التجربة، فصار العضو الذي ينسى كلمة السر يستعيدها برابط يصل إلى بريده.' ),
		'sent'  => array( 'clock', 'بانتظار تأكيدك', 'أُرسلت رسالة التجربة. إن وصلتك فأكّد ذلك في الخطوة الثانية. وحتى تؤكد تبقى الاستعادة بالأسئلة الأمنية.' ),
		'new'   => array( 'email-alt', 'لم يُجرَّب البريد بعد', 'أرسل رسالة تجربة إلى بريدك أولًا. وحتى تؤكد وصولها تبقى الاستعادة بالأسئلة الأمنية.' ),
		'error' => array( 'warning', 'تعذّر إرسال آخر رسالة', $ready ? 'البريد ما زال معتمدًا لاستعادة كلمة السر. جرّب الإرسال الآن، وإن تكرر الفشل فأوقف الاعتماد عليه حتى يُصلح.' : 'لا يؤثر هذا في الأعضاء: الاستعادة بالأسئلة الأمنية تعمل كما هي.' ),
	);
	$i = $info[ $st ];

	wq_flash_html();
	echo '<section class="rwp-card rwp-mail rwp-mail--' . esc_attr( $st ) . '"><span class="dashicons dashicons-' . esc_attr( $i[0] ) . '" aria-hidden="true"></span><div><h2>' . esc_html( $i[1] ) . '</h2><p>' . esc_html( $i[2] ) . '</p>';
	if ( $st === 'error' ) { echo '<p class="rwp-mail__err">' . esc_html( wp_date( 'j F، H:i', (int) $err[0] ) ) . ' — <span dir="auto">' . esc_html( $err[1] ) . '</span></p>'; }
	echo '</div></section>';

	/* ١) المرسل ورسالة التجربة */
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>١. أرسل رسالة تجربة</h2><p>يُحفظ المرسل عند الإرسال. الأعضاء يرون هذا الاسم والعنوان في رسائل الموقع.</p></header>';
	rwp_mail_form();
	echo '<div class="rwp-grid">';
	echo '<div class="rwp-field"><label for="rwp-m-name">اسم المرسل</label><input type="text" id="rwp-m-name" name="name" maxlength="80" value="' . esc_attr( wq_mail_name() ) . '"></div>';
	echo '<div class="rwp-field"><label for="rwp-m-from">يُرسل من</label><input type="email" id="rwp-m-from" name="from" dir="ltr" required value="' . esc_attr( $from ) . '"></div>';
	echo '<div class="rwp-field"><label for="rwp-m-to">أرسل التجربة إلى</label><input type="email" id="rwp-m-to" name="to" dir="ltr" required value="' . esc_attr( wp_get_current_user()->user_email ) . '"></div>';
	echo '</div>';
	if ( $ready ) { echo '<p class="rwp-desc">تغيير عنوان «يُرسل من» يلغي الاعتماد الحالي حتى تؤكد وصول رسالة من العنوان الجديد.</p>'; }
	echo '<p class="rwp-mail__do"><button type="submit" class="rwp-btn rwp-btn--primary" name="do" value="test">' . ( $sent ? 'إرسال رسالة تجربة أخرى' : 'حفظ وإرسال رسالة تجربة' ) . '</button></p></form></section>';

	/* ٢) التأكيد */
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>٢. أكّد وصولها</h2>';
	if ( $ready ) {
		echo '<p>مؤكد. الرسائل تُرسل من <b dir="ltr">' . esc_html( $from ) . '</b>.</p></header>';
		rwp_mail_form();
		echo '<p class="rwp-mail__do"><button type="submit" class="rwp-btn rwp-btn--danger" name="do" value="off" data-rwp-confirm="إيقاف الاستعادة بالبريد؟ يعود الأعضاء إلى الأسئلة الأمنية.">إيقاف الاعتماد على البريد</button></p></form>';
	} elseif ( $sent ) {
		echo '<p>افتح بريدك وابحث عن «رسالة تجربة»، وانظر في الرسائل غير المرغوبة أيضًا. لا تضغط الزر إلا إن رأيت الرسالة بنفسك.</p></header>';
		rwp_mail_form();
		echo '<p class="rwp-mail__do"><button type="submit" class="rwp-btn rwp-btn--primary" name="do" value="ok">وصلتني الرسالة</button></p></form>';
	} else {
		echo '<p>يظهر زر التأكيد هنا بعد إرسال رسالة التجربة.</p></header>';
	}
	echo '</section>';

	/* ما يرسله الموقع، بالنص الحقيقي */
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>ما يرسله الموقع للأعضاء</h2><p>رسالتان فقط، وكلتاهما عند تغيير كلمة السر.</p></header>';
	$u    = wp_get_current_user();
	$body = class_exists( 'RWM_Recover' ) ? preg_replace( '#https?://\S+#', '(رابط خاص بالعضو، صالح ليوم واحد)', RWM_Recover::mail_message( '', 'x', 'اسم-العضو', $u ) ) : '';
	if ( $body !== '' ) { echo '<details class="rwp-mail__msg"><summary>' . esc_html( RWM_Recover::mail_title( '' ) ) . '</summary><div>' . nl2br( esc_html( trim( $body ) ) ) . '</div></details>'; }
	echo '<p class="rwp-desc">وبعد نجاح التغيير يصل العضو تنبيه بأن كلمة السر تغيّرت.</p></section>';

	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>لم تصل الرسالة؟</h2></header><ol class="rwp-mail__help">';
	echo '<li>انتظر خمس دقائق، وابحث في الرسائل غير المرغوبة.</li>';
	echo '<li>تأكد أن البريد <b dir="ltr">' . esc_html( $from ) . '</b> موجود فعلًا في استضافتك.</li>';
	echo '<li>جرّب الإرسال إلى بريد آخر، مثل Gmail إن كنت جرّبت Outlook.</li>';
	echo '<li>إن بقيت لا تصل فاسأل دعم الاستضافة: «هل رسائل الموقع المرسلة من هذا العنوان مسموحة؟ وهل SPF وDKIM مضبوطان لنطاقي؟»</li></ol></section>';
}

<?php
/**
 * إعدادات المساق الموسّعة (تبويب «الإعدادات» في المنشئ): عام، دورة دون اتصال، التسعير، معلومات إضافية، التقدير، الكاتب، ملفات مرفقة.
 * كل الخيارات تُحفظ في ميتا واحدة _rw_opts (JSON)، وتُطبَّق مدة الوصول والحظر والحد الأقصى في الخادم (inc/course-study.php).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** وحدات مدة الوصول: المفتاح ← array( الاسم، الثواني ) */
function rw_dur_units() {
	return array(
		'minute' => array( 'دقيقة', 60 ),
		'hour'   => array( 'ساعة', 3600 ),
		'day'    => array( 'يوم', 86400 ),
		'week'   => array( 'أسبوع', 604800 ),
		'month'  => array( 'شهر', 2592000 ),
		'year'   => array( 'سنة', 31536000 ),
	);
}

function rw_repurchase_actions() {
	return array(
		'reset' => 'إعادة تعيين تقدّم الدورة',
		'keep'  => 'الاحتفاظ بتقدّم الدورة',
		'ask'   => 'فتح نافذة منبثقة للتأكيد',
	);
}

/** طبقات نصوص الشهادة الافتراضية: اسم الطالب + اسم المساق + التاريخ */
function rw_cert_layers_default() {
	return array(
		array( 't' => '{student}', 'x' => 72, 'y' => 55, 'size' => 5,   'color' => '#1f2937', 'align' => 'right' ), /* يمين: يمتد الاسم لليسار مهما طال (عربيًا أو إنجليزيًا) */
		array( 't' => '{course}',  'x' => 50, 'y' => 68, 'size' => 3,   'color' => '#1f2937' ),
		array( 't' => '{date}',    'x' => 50, 'y' => 85, 'size' => 2.5, 'color' => '#1f2937' ),
	);
}

/** تنظيف طبقات الشهادة (مصفوفة أو نص JSON): حتى 12 طبقة، لكل طبقة نص وموضع (٪) وحجم (٪ من عرض الصورة) ولون */
function rw_cert_layers_clean( $in ) {
	if ( is_string( $in ) ) { $in = json_decode( $in, true ); }
	$out = array();
	foreach ( is_array( $in ) ? $in : array() as $l ) {
		if ( count( $out ) >= 12 || ! is_array( $l ) ) { break; }
		$t = mb_substr( trim( sanitize_text_field( isset( $l['t'] ) ? (string) $l['t'] : '' ) ), 0, 200 );
		if ( $t === '' ) { continue; }
		$out[] = array(
			't'     => $t,
			'x'     => round( max( 0, min( 100, (float) ( isset( $l['x'] ) ? $l['x'] : 50 ) ) ), 1 ),
			'y'     => round( max( 0, min( 100, (float) ( isset( $l['y'] ) ? $l['y'] : 55 ) ) ), 1 ),
			'size'  => round( max( 0.5, min( 20, (float) ( isset( $l['size'] ) ? $l['size'] : 5 ) ?: 5 ) ), 1 ),
			'color' => sanitize_hex_color( isset( $l['color'] ) ? (string) $l['color'] : '' ) ?: '#1f2937',
			'align' => ( isset( $l['align'] ) && in_array( $l['align'], array( 'right', 'left' ), true ) ) ? $l['align'] : 'center', /* نقطة ارتكاز النص: center | right | left */
		);
	}
	return $out;
}

function rw_opts_defaults() {
	return array(
		'dur_n' => 0, 'dur_u' => 'day', 'block_end' => false, 'block_done' => false,
		'repurchase' => false, 'repurchase_act' => 'reset', 'fake' => 0, 'max' => 0,
		'off_on' => false, 'off_venue' => '', 'off_addr' => '', 'off_map' => '', 'off_start' => '', 'off_note' => '',
		'sale' => '', 'sale_from' => '', 'sale_to' => '', 'price_pre' => '', 'price_suf' => '', 'open' => false, 'pass_lesson' => false, 'pass_cert' => false,
		'learn' => array(), 'reqs' => array(), 'aud' => array(), 'incl' => array(),
		'rate_on' => true, 'rate_subs' => true, 'seed_avg' => 0, 'seed_n' => 0,
		'show_author' => true, 'author_name' => '', 'materials' => array(),
		'cert_mode' => 'global', 'cert_layers' => null, 'cert_on' => false, 'cert_id' => 0, 'cert_x' => 50, 'cert_y' => 55, 'cert_size' => 5, 'cert_color' => '#1f2937',
	);
}

/** إعدادات المساق (مدموجة مع القيم الافتراضية) */
function rw_opts( $course_id ) {
	static $memo = array(); /* تُطلب عشرات المرات في الصفحة الواحدة */
	$raw = (string) get_post_meta( $course_id, '_rw_opts', true );
	if ( isset( $memo[ $course_id ] ) && $memo[ $course_id ][0] === $raw ) { return $memo[ $course_id ][1]; }
	$o = json_decode( $raw, true );
	$stored = is_array( $o ) ? $o : array();
	$o = array_merge( rw_opts_defaults(), $stored );
	/* توافق مع المساقات القديمة: من فعّل شهادة خاصة بمساقه يبقى «مخصّصة»، وغيره يتبع الإعدادات العامة */
	if ( ! isset( $stored['cert_mode'] ) ) { $o['cert_mode'] = ! empty( $stored['cert_on'] ) ? 'custom' : 'global'; }
	if ( ! in_array( $o['cert_mode'], array( 'global', 'custom', 'off' ), true ) ) { $o['cert_mode'] = 'global'; }
	/* المساقات القديمة: كان لها اسم الطالب فقط بموضع واحد، فيتحوّل إلى طبقة {student} */
	if ( ! is_array( $o['cert_layers'] ) ) {
		$o['cert_layers'] = array( array( 't' => '{student}', 'x' => (float) $o['cert_x'], 'y' => (float) $o['cert_y'], 'size' => (float) $o['cert_size'], 'color' => (string) $o['cert_color'] ) );
	}
	$o['dur_n'] = max( 0, (int) $o['dur_n'] );
	$o['fake']  = max( 0, (int) $o['fake'] );
	$o['max']   = max( 0, (int) $o['max'] );
	$o['cert_id']  = (int) $o['cert_id'];
	$o['cert_url'] = ( $o['cert_id'] > 0 && wp_attachment_is_image( $o['cert_id'] ) ) ? (string) wp_get_attachment_image_url( $o['cert_id'], 'large' ) : '';
	if ( ! isset( rw_dur_units()[ $o['dur_u'] ] ) ) { $o['dur_u'] = 'day'; }
	if ( ! isset( rw_repurchase_actions()[ $o['repurchase_act'] ] ) ) { $o['repurchase_act'] = 'reset'; }
	$memo[ $course_id ] = array( $raw, $o );
	return $o;
}

/** نص مدة الوصول بالعربية (يُترك فارغًا لمدى الحياة) */
function rw_access_label( $o ) {
	$n = (int) $o['dur_n'];
	if ( $n <= 0 ) { return ''; }
	$forms = array(
		'minute' => array( 'دقيقة', 'دقيقتان', 'دقائق', 'دقيقة' ),
		'hour'   => array( 'ساعة', 'ساعتان', 'ساعات', 'ساعة' ),
		'day'    => array( 'يوم', 'يومان', 'أيام', 'يومًا' ),
		'week'   => array( 'أسبوع', 'أسبوعان', 'أسابيع', 'أسبوعًا' ),
		'month'  => array( 'شهر', 'شهران', 'أشهر', 'شهرًا' ),
		'year'   => array( 'سنة', 'سنتان', 'سنوات', 'سنة' ),
	);
	$f = $forms[ isset( $forms[ $o['dur_u'] ] ) ? $o['dur_u'] : 'day' ];
	if ( $n === 1 ) { return $f[0]; }
	if ( $n === 2 ) { return $f[1]; }
	if ( $n <= 10 ) { return $n . ' ' . $f[2]; }
	return $n . ' ' . $f[3];
}

/** قائمة نصوص نظيفة (سطر لكل عنصر) */
function rw_clean_lines( $v, $max = 30 ) {
	$out = array();
	foreach ( is_array( $v ) ? $v : array() as $s ) {
		if ( count( $out ) >= $max ) { break; }
		$s = trim( sanitize_text_field( is_scalar( $s ) ? (string) $s : '' ) );
		if ( $s !== '' ) { $out[] = mb_substr( $s, 0, 300 ); }
	}
	return $out;
}

/** تنظيف الإعدادات الواردة من المنشئ */
/** امتدادات ممنوعة في الملفات المرفقة (قائمة منع بدل قائمة سماح: كانت قائمة السماح تحذف بصمت روابط Google Drive
 *  وكل رابط بلا امتداد وكل امتداد غير مدرج، فتضيع المرفقات عند أول حفظ من المنشئ) */
function rw_material_denied_exts() {
	return apply_filters( 'rw_material_denied_exts', array( 'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm', 'svg', 'swf', 'jar' ) );
}

function rw_opts_clean( $in ) {
	$in = is_array( $in ) ? $in : array();
	$d  = rw_opts_defaults();
	$o  = array();
	$o['dur_n']          = max( 0, min( 100000, (int) rw_ar_digits( rw_builder_str( $in, 'dur_n' ) ) ) );
	$u                   = rw_builder_str( $in, 'dur_u' );
	$o['dur_u']          = isset( rw_dur_units()[ $u ] ) ? $u : $d['dur_u'];
	$o['block_end']      = ! empty( $in['block_end'] );
	$o['block_done']     = ! empty( $in['block_done'] );
	$o['repurchase']     = ! empty( $in['repurchase'] );
	$a                   = rw_builder_str( $in, 'repurchase_act' );
	$o['repurchase_act'] = isset( rw_repurchase_actions()[ $a ] ) ? $a : $d['repurchase_act'];
	$o['fake']           = max( 0, min( 10000000, (int) rw_ar_digits( rw_builder_str( $in, 'fake' ) ) ) );
	$o['max']            = max( 0, min( 10000000, (int) rw_ar_digits( rw_builder_str( $in, 'max' ) ) ) );

	$o['off_on']    = ! empty( $in['off_on'] );
	$o['off_venue'] = mb_substr( sanitize_text_field( rw_builder_str( $in, 'off_venue' ) ), 0, 200 );
	$o['off_addr']  = mb_substr( sanitize_text_field( rw_builder_str( $in, 'off_addr' ) ), 0, 300 );
	$o['off_map']   = esc_url_raw( trim( rw_builder_str( $in, 'off_map' ) ) );
	$st             = rw_builder_str( $in, 'off_start' );
	$o['off_start'] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $st ) ? $st : '';
	$o['off_note']  = mb_substr( sanitize_textarea_field( rw_builder_str( $in, 'off_note' ) ), 0, 1000 );

	$o['sale']      = substr( sanitize_text_field( rw_builder_str( $in, 'sale' ) ), 0, 40 );
	foreach ( array( 'sale_from', 'sale_to' ) as $k ) {
		$d = rw_builder_str( $in, $k );
		$o[ $k ] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $d ) ? $d : '';
	}
	$o['price_pre'] = mb_substr( sanitize_text_field( rw_builder_str( $in, 'price_pre' ) ), 0, 80 );
	$o['price_suf'] = mb_substr( sanitize_text_field( rw_builder_str( $in, 'price_suf' ) ), 0, 80 );
	$o['open']      = ! empty( $in['open'] );
	$o['pass_lesson'] = ! empty( $in['pass_lesson'] ); /* النجاح في اختبار الدرس شرط لتعليمه «تم» */
	$o['pass_cert']   = ! empty( $in['pass_cert'] );   /* النجاح في كل اختبارات المساق شرط للشهادة */

	foreach ( array( 'learn', 'reqs', 'aud', 'incl' ) as $k ) {
		$o[ $k ] = rw_clean_lines( isset( $in[ $k ] ) ? $in[ $k ] : array() );
	}

	$o['rate_on']   = ! empty( $in['rate_on'] );
	$o['rate_subs'] = ! empty( $in['rate_subs'] );
	$avg            = (float) rw_ar_digits( rw_builder_str( $in, 'seed_avg' ) );
	$o['seed_avg']  = round( max( 0, min( 5, $avg ) ), 1 );
	$o['seed_n']    = max( 0, min( 10000000, (int) rw_ar_digits( rw_builder_str( $in, 'seed_n' ) ) ) );

	$o['show_author'] = ! empty( $in['show_author'] );
	$o['author_name'] = mb_substr( sanitize_text_field( rw_builder_str( $in, 'author_name' ) ), 0, 120 );

	$mode          = rw_builder_str( $in, 'cert_mode' );
	$o['cert_mode'] = in_array( $mode, array( 'global', 'custom', 'off' ), true ) ? $mode : ( ! empty( $in['cert_on'] ) ? 'custom' : 'global' );
	$o['cert_on'] = $o['cert_mode'] === 'custom';
	$cert_id      = (int) rw_builder_str( $in, 'cert_id' );
	$o['cert_id'] = ( $cert_id > 0 && wp_attachment_is_image( $cert_id ) ) ? $cert_id : 0;

	$o['cert_layers'] = rw_cert_layers_clean( isset( $in['cert_layers'] ) ? $in['cert_layers'] : array() );

	$mats = array();
	foreach ( ( isset( $in['materials'] ) && is_array( $in['materials'] ) ) ? $in['materials'] : array() as $m ) {
		if ( count( $mats ) >= 50 || ! is_array( $m ) ) { break; }
		$url = esc_url_raw( trim( rw_builder_str( $m, 'u' ) ) );
		$ext = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		if ( $url === '' || in_array( $ext, rw_material_denied_exts(), true ) ) { continue; } /* نرفض الامتدادات الخطرة فقط؛ الروابط بلا امتداد (Drive وغيره) والامتدادات الأخرى تُحفظ */
		$t = mb_substr( sanitize_text_field( rw_builder_str( $m, 't' ) ), 0, 200 );
		$lids = ( isset( $m['l'] ) && is_array( $m['l'] ) ) ? array_values( array_unique( array_filter( array_map( 'intval', array_filter( $m['l'], 'is_scalar' ) ) ) ) ) : array(); /* الدروس التي يظهر فيها الملف */
		$mats[] = array( 't' => $t !== '' ? $t : rw_mat_default_title( $url ), 'u' => $url, 'm' => rw_builder_str( $m, 'm' ) === 'url' ? 'url' : 'upload', 'l' => array_slice( $lids, 0, 500 ) );
	}
	$o['materials'] = $mats;
	return $o;
}

/** يحفظ إعدادات المساق ويحدّث نص مدة الوصول المعروض في قائمة المساقات */
function rw_opts_save( $course_id, $in ) {
	$had = get_post_meta( $course_id, '_rw_opts', true ) !== '';
	$o   = rw_opts_clean( $in );
	/* شبكة أمان: إن نقص عدد الملفات المرفقة بعد التنظيف نحتفظ بنسخة الإعدادات السابقة في _rw_opts_bak للاسترجاع */
	if ( $had ) {
		$old_json = (string) get_post_meta( $course_id, '_rw_opts', true );
		$old      = json_decode( $old_json, true );
		if ( is_array( $old ) && ! empty( $old['materials'] ) && count( $old['materials'] ) > count( $o['materials'] ) ) {
			update_post_meta( $course_id, '_rw_opts_bak', wp_slash( $old_json ) );
		}
	}
	update_post_meta( $course_id, '_rw_opts', wp_slash( wp_json_encode( $o, JSON_UNESCAPED_UNICODE ) ) );
	/* المساقات المستوردة قد يكون لها نص وصول قديم؛ لا نمحوه ما لم يحرّر المستخدم هذه الإعدادات من قبل */
	if ( $o['dur_n'] > 0 || $had ) {
		update_post_meta( $course_id, '_rw_access', rw_access_label( $o ) );
	}
	return $o;
}

/** كل ما يحتاجه المنشئ من الإعدادات (يُدمج معه قائمة الكتّاب) */
function rw_builder_authors() {
	$out = array();
	foreach ( get_users( array( 'capability' => 'edit_posts', 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ), 'number' => 300 ) ) as $u ) {
		$out[] = array( 'id' => (int) $u->ID, 'name' => (string) $u->display_name );
	}
	return $out;
}

/* ---------- الاشتراك والوصول ---------- */
/** هل المستخدم مسجَّل في المساق (بصرف النظر عن انتهاء المدة)؟ */
function rw_is_enrolled( $course_id ) {
	return is_user_logged_in() && RWM_Repo::is_enrolled( get_current_user_id(), $course_id );
}

/** حالة وصول المستخدم الحالي: none | ok | expired | finished */
function rw_access_state( $course_id ) {
	$cid = (int) $course_id;
	if ( ! rw_is_enrolled( $cid ) ) { return 'none'; }
	$o = rw_opts( $cid );
	if ( $o['block_end'] && $o['dur_n'] > 0 ) {
		$at  = RWM_Repo::enrolled_at_ts( get_current_user_id(), $cid );
		$u   = rw_dur_units();
		if ( $at && time() > $at + $o['dur_n'] * $u[ $o['dur_u'] ][1] ) { return 'expired'; }
	}
	if ( $o['block_done'] ) {
		$p = rw_course_progress( $cid );
		if ( $p['total'] > 0 && $p['done'] >= $p['total'] ) { return 'finished'; }
	}
	return 'ok';
}

/** عدد الطلاب المعروض: الحقيقي + الوهمي */
function rw_course_students_total( $course_id ) {
	$o = rw_opts( $course_id );
	return rw_course_students( $course_id ) + (int) $o['fake'];
}

function rw_course_is_full( $course_id ) {
	$o = rw_opts( $course_id );
	return $o['max'] > 0 && ! rw_is_enrolled( $course_id ) && rw_course_students( $course_id ) >= $o['max'];
}

/** هل سعر البيع ساري الآن (ضمن الجدولة إن وُجدت)؟ */
function rw_sale_active( $o ) {
	if ( $o['sale'] === '' ) { return false; }
	$now = current_time( 'timestamp' );
	foreach ( array( 'sale_from' => 1, 'sale_to' => -1 ) as $k => $dir ) {
		if ( $o[ $k ] === '' ) { continue; }
		$t = strtotime( str_replace( 'T', ' ', $o[ $k ] ) . ' UTC' );
		if ( $dir === 1 && $now < $t ) { return false; }
		if ( $dir === -1 && $now > $t ) { return false; }
	}
	return true;
}

/** نص السعر للعرض: بادئة + (سعر مشطوب) + السعر + لاحقة */
function rw_price_html( $course_id ) {
	$o     = rw_opts( $course_id );
	$price = trim( (string) get_post_meta( $course_id, '_rw_price', true ) );
	if ( $price === '' ) { return ''; }
	$h = $o['price_pre'] !== '' ? '<small>' . esc_html( $o['price_pre'] ) . '</small> ' : '';
	$h .= rw_sale_active( $o ) ? '<s>' . esc_html( $price ) . '</s> <b>' . esc_html( $o['sale'] ) . '</b>' : esc_html( $price );
	if ( $o['price_suf'] !== '' ) { $h .= ' <small>' . esc_html( $o['price_suf'] ) . '</small>'; }
	return $h;
}

/* ---------- التقدير ---------- */
function rw_course_rating( $course_id ) {
	$o   = rw_opts( $course_id );
	$r   = get_post_meta( $course_id, '_rw_ratings', true );
	$r   = is_array( $r ) ? $r : array();
	$n   = count( $r );
	$sum = array_sum( array_map( 'intval', $r ) );
	$sn  = (int) $o['seed_n'];
	$tn  = $n + $sn;
	$avg = $tn > 0 ? ( $sum + (float) $o['seed_avg'] * $sn ) / $tn : 0;
	$uid = get_current_user_id();
	return array( 'avg' => round( $avg, 1 ), 'n' => $tn, 'mine' => ( $uid && isset( $r[ $uid ] ) ) ? (int) $r[ $uid ] : 0 );
}

function rw_can_rate( $course_id ) {
	$o = rw_opts( $course_id );
	if ( ! $o['rate_on'] || ! is_user_logged_in() ) { return false; }
	return $o['rate_subs'] ? rw_is_subscribed( $course_id ) : true;
}

add_action( 'wp_ajax_rw_rate', function () {
	check_ajax_referer( 'rw_study', 'nonce' );
	$cid = isset( $_POST['course'] ) ? (int) $_POST['course'] : 0;
	$v   = isset( $_POST['value'] ) ? (int) $_POST['value'] : 0;
	$c   = get_post( $cid );
	if ( ! $c || $c->post_type !== 'rw_course' || $c->post_status !== 'publish' || $v < 1 || $v > 5 ) { wp_send_json_error( null, 400 ); }
	if ( ! rw_can_rate( $cid ) ) { wp_send_json_error( array( 'msg' => 'التقييم متاح للمشتركين في المساق.' ), 403 ); }
	$r = get_post_meta( $cid, '_rw_ratings', true );
	$r = is_array( $r ) ? $r : array();
	$r[ get_current_user_id() ] = $v;
	update_post_meta( $cid, '_rw_ratings', $r );
	wp_send_json_success( rw_course_rating( $cid ) );
} );

function rw_stars_html( $avg ) {
	$h = '<span class="rw-stars" aria-hidden="true">';
	for ( $i = 1; $i <= 5; $i++ ) { $h .= '<i class="' . ( $avg >= $i - 0.25 ? 'is-on' : '' ) . '">★</i>'; }
	return $h . '</span>';
}

/* ---------- عرض في صفحة المساق ---------- */
function rw_list_html( $title, $items, $class = '' ) {
	if ( ! $items ) { return ''; }
	$h = '<section class="rw-xinfo ' . esc_attr( $class ) . '"><h3>' . esc_html( $title ) . '</h3><ul>';
	foreach ( $items as $i ) { $h .= '<li>' . esc_html( $i ) . '</li>'; }
	return $h . '</ul></section>';
}

/** المعلومات الإضافية + بيانات الدورة الحضورية */
function rw_course_extras_html( $course_id ) {
	$o = rw_opts( $course_id );
	$h = '';
	if ( $o['off_on'] ) {
		$rows = array();
		if ( $o['off_venue'] !== '' ) { $rows[] = array( 'المكان', esc_html( $o['off_venue'] ) ); }
		if ( $o['off_addr'] !== '' )  { $rows[] = array( 'العنوان', esc_html( $o['off_addr'] ) ); }
		if ( $o['off_start'] !== '' ) {
			try {
				$dt = new DateTimeImmutable( str_replace( 'T', ' ', $o['off_start'] ), wp_timezone() );
				$rows[] = array( 'الموعد', esc_html( wp_date( 'j F Y، g:i a', $dt->getTimestamp() ) ) );
			} catch ( Exception $e ) { /* تاريخ غير صالح: يُتجاهل */ }
		}
		if ( $o['off_map'] !== '' )   { $rows[] = array( 'الخريطة', '<a href="' . esc_url( $o['off_map'] ) . '" target="_blank" rel="noopener">فتح الموقع على الخريطة</a>' ); }
		if ( $o['off_note'] !== '' )  { $rows[] = array( 'ملاحظات', nl2br( esc_html( $o['off_note'] ) ) ); }
		$h .= '<section class="rw-xinfo rw-xinfo--off"><h3>دورة حضورية</h3>';
		if ( $rows ) {
			$h .= '<dl>';
			foreach ( $rows as $r ) { $h .= '<dt>' . esc_html( $r[0] ) . '</dt><dd>' . $r[1] . '</dd>'; } // phpcs:ignore WordPress.Security.EscapeOutput -- مهرَّب أعلاه
			$h .= '</dl>';
		}
		$h .= '</section>';
	}
	$h .= rw_list_html( 'ماذا ستتعلّم', $o['learn'], 'rw-xinfo--learn' );
	$h .= rw_list_html( 'المتطلبات', $o['reqs'] );
	$h .= rw_list_html( 'الفئة المستهدفة', $o['aud'] );
	$h .= rw_list_html( 'تتضمن الدورة', $o['incl'] );
	return $h !== '' ? '<div class="rw-xinfos">' . $h . '</div>' : '';
}

/** أيقونة ملف بجانب عنوان «مرفقات» */
function rw_att_icon() {
	return '<svg class="rw-att-ico" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/></svg>';
}

/** ملفات المساق المرفقة المسندة إلى درس معيّن (تظهر تحت المشغّل) */
function rw_lesson_materials_html( $lesson ) {
	$o    = rw_opts( (int) $lesson->post_parent );
	$urls = function_exists( 'rw_lesson_mat_urls' ) ? rw_lesson_mat_urls( $lesson->ID, (int) $lesson->post_parent ) : array();
	$h    = '';
	foreach ( (array) $o['materials'] as $m ) {
		if ( empty( $m['u'] ) || ! in_array( esc_url_raw( $m['u'] ), $urls, true ) ) { continue; }
		$ext = strtoupper( (string) pathinfo( (string) wp_parse_url( (string) $m['u'], PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		$ext = ( $ext !== '' && strlen( $ext ) <= 5 ) ? $ext : 'ملف';
		$pv     = function_exists( 'rw_file_preview_html' ) ? rw_file_preview_html( (string) $m['u'] ) : '';
		$pv_btn = $pv !== '' ? '<button type="button" class="rw-mat__btn rw-mat__btn--pv" data-rw-pv="' . esc_attr( $pv ) . '" data-title="' . esc_attr( $m['t'] ) . '" aria-label="' . esc_attr( 'معاينة ' . $m['t'] ) . '" title="معاينة"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>' : '';
		$h  .= '<li><span class="rw-mat__badge">' . esc_html( $ext ) . '</span><span class="rw-lmat__t">' . esc_html( $m['t'] ) . '</span>'
			. '<span class="rw-mat__acts">' . $pv_btn
			. '<a class="rw-mat__btn" href="' . esc_url( function_exists( 'rw_dl_url' ) ? rw_dl_url( $m['u'] ) : $m['u'] ) . '" rel="noopener" download aria-label="' . esc_attr( 'تنزيل ' . $m['t'] ) . '" title="تنزيل"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19h14"/></svg></a></span></li>';
	}
	return $h === '' ? '' : '<section class="rw-xinfo rw-lmat"><h3>' . rw_att_icon() . 'مرفقات</h3><ul>' . $h . '</ul></section>';
}

/** ملفات مرفقة: للمشترك ولمن يحرر المساق فقط */
function rw_course_materials_html( $course_id ) {
	$o = rw_opts( $course_id );
	if ( ! $o['materials'] || rw_locked( $course_id ) ) { return ''; }
	if ( ! ( rw_course_is_open( $course_id ) || rw_is_subscribed( $course_id ) || current_user_can( 'edit_post', $course_id ) ) ) {
		return '<section class="rw-xinfo rw-xinfo--mat"><h3>ملفات مرفقة</h3><p class="rw-muted">تتوفر ' . (int) count( $o['materials'] ) . ' ملف مرفق متاح للمشتركين في المساق.</p></section>';
	}
	/* قائمة تنفرد وتنكمش: مطويّة افتراضيًا، والعنوان يعرض عدد المواد */
	$h = '<details class="rw-xinfo rw-xinfo--mat rw-mat-acc"><summary><span class="rw-mat-acc__t">ملفات مرفقة</span><small>' . (int) count( $o['materials'] ) . '</small></summary>';
	$h .= '<div class="rw-mat-wrap"><table class="rw-mat"><thead><tr><th class="rw-mat__n">#</th><th>الملف</th><th class="rw-mat__x">النوع</th><th class="rw-mat__d"><span class="screen-reader-text">معاينة وتنزيل</span></th></tr></thead><tbody>';
	$i  = 0;
	foreach ( $o['materials'] as $m ) {
		$i++;
		$ext = strtoupper( (string) pathinfo( (string) wp_parse_url( (string) $m['u'], PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		$ext = ( $ext !== '' && strlen( $ext ) <= 5 ) ? $ext : 'ملف';
		$pv     = function_exists( 'rw_file_preview_html' ) ? rw_file_preview_html( (string) $m['u'] ) : '';
		$pv_btn = $pv !== '' ? '<button type="button" class="rw-mat__btn rw-mat__btn--pv" data-rw-pv="' . esc_attr( $pv ) . '" data-title="' . esc_attr( $m['t'] ) . '" aria-label="' . esc_attr( 'معاينة ' . $m['t'] ) . '" title="معاينة"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>' : '';
		$h  .= '<tr><td class="rw-mat__n">' . $i . '</td><td class="rw-mat__t">' . esc_html( $m['t'] ) . '</td><td class="rw-mat__x"><span class="rw-mat__badge">' . esc_html( $ext ) . '</span></td>'
			. '<td class="rw-mat__d"><span class="rw-mat__acts">' . $pv_btn
			. '<a class="rw-mat__btn" href="' . esc_url( function_exists( 'rw_dl_url' ) ? rw_dl_url( $m['u'] ) : $m['u'] ) . '" rel="noopener" download aria-label="' . esc_attr( 'تنزيل ' . $m['t'] ) . '" title="تنزيل"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19h14"/></svg></a></span></td></tr>';
	}
	return $h . '</tbody></table></div></details>';
}

/** اسم الطالب المحفوظ للشهادة في مساق معيّن */
function rw_cert_name( $course_id, $uid = 0 ) {
	$uid = $uid ? (int) $uid : get_current_user_id();
	return $uid ? RWM_Repo::cert_name( $uid, $course_id ) : '';
}

/** إعدادات الشهادة الفعلية لمساق: من الإعدادات العامة (الافتراضي) أو الخاصة بالمساق أو معطّلة.
 * ترجع on / id / url / full / x / y / size / color / mode. */
function rw_cert_effective( $course_id ) {
	$o    = rw_opts( $course_id );
	$mode = $o['cert_mode'];
	$out  = array( 'mode' => $mode, 'on' => false, 'id' => 0, 'url' => '', 'full' => '', 'layers' => array() );
	if ( $mode === 'off' ) { return $out; }
	if ( $mode === 'custom' ) {
		$id = (int) $o['cert_id']; $src = array( 'layers' => $o['cert_layers'] );
	} else {
		$s  = rw_settings_all();
		if ( empty( $s['cert_on'] ) ) { return $out; }
		$id = (int) $s['cert_id']; $src = array( 'layers' => is_array( $s['cert_layers'] ) ? rw_cert_layers_clean( $s['cert_layers'] ) : rw_cert_layers_default() );
	}
	if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) { return $out; }
	return array_merge( $out, $src, array(
		'on'   => true, 'id' => $id,
		'url'  => (string) wp_get_attachment_image_url( $id, 'large' ),
		'full' => (string) wp_get_attachment_image_url( $id, 'full' ),
	) );
}

/** تاريخ إصدار الشهادة لطالب: يُحفظ أول مرة يكتب فيها اسمه، وقبل ذلك تاريخ اليوم */
function rw_cert_date( $course_id, $uid = 0 ) {
	$uid = $uid ? (int) $uid : get_current_user_id();
	$d   = $uid ? (string) get_user_meta( $uid, 'rw_cert_date_' . (int) $course_id, true ) : '';
	$ts  = $d !== '' ? strtotime( $d . ' 12:00:00' ) : 0;
	return wp_date( get_option( 'date_format' ), $ts ?: time() );
}

/** استبدال متغيّرات الشهادة. {student} يُترك للمتصفح لأنه يتغيّر فور كتابة الطالب اسمه. */
function rw_cert_fill( $t, $course_id ) {
	return strtr( (string) $t, array( '{course}' => get_the_title( $course_id ), '{date}' => rw_cert_date( $course_id ), '{instructor}' => rw_course_instructor( $course_id ) ) );
}

/** شهادة الإتمام: تظهر للطالب بعد إنجاز كل دروس المساق. الصورة فارغة، والنصوص طبقات قابلة للتحرير (الإعدادات العامة أو إعدادات المساق)
 * فيها متغيّرات {student} {course} {date} {instructor}. تُطبع مخفيّة إن لم يكتمل المساق بعد، ويكشفها cstudy.js فور الضغط على «تم» في آخر درس،
 * ثم يفتح cert.js نافذة كتابة الاسم (مملوءة باسم حسابه مبدئيًا). */
function rw_course_certificate_html( $course_id ) {
	$o = rw_cert_effective( $course_id );
	if ( ! $o['on'] || $o['url'] === '' || ! is_user_logged_in() ) { return ''; }
	if ( ! rw_is_enrolled( $course_id ) && ! current_user_can( 'edit_post', $course_id ) ) { return ''; }
	$done = rw_course_cert_ready( $course_id ); /* الدروس منجزة، والنجاح في الاختبارات إن اشترطه المساق */
	$name = rw_cert_name( $course_id );
	$need = false;
	$spans = '';
	foreach ( $o['layers'] as $l ) {
		$tpl = rw_cert_fill( $l['t'], $course_id );
		if ( strpos( $tpl, '{student}' ) !== false ) { $need = true; }
		$al  = isset( $l['align'] ) ? $l['align'] : 'center';
		$tx  = $al === 'right' ? '-100%' : ( $al === 'left' ? '0' : '-50%' );
		$spans .= '<span class="rw-cert__name" data-rw-cert-l data-align="' . esc_attr( $al ) . '" data-tpl="' . esc_attr( $tpl ) . '" data-x="' . esc_attr( $l['x'] ) . '" data-y="' . esc_attr( $l['y'] ) . '" data-size="' . esc_attr( $l['size'] ) . '" data-color="' . esc_attr( $l['color'] ) . '" style="transform:translate(' . $tx . ',-50%);left:' . esc_attr( $l['x'] ) . '%;top:' . esc_attr( $l['y'] ) . '%;color:' . esc_attr( $l['color'] ) . ';font-size:calc(' . esc_attr( $l['size'] ) . '*1cqw)">' . esc_html( str_replace( '{student}', $name, $tpl ) ) . '</span>';
	}
	/* «صدرت» الشهادة = كتب الطالب اسمه من قبل، أو أقرّ بالتعهّد وأُصدرت له (قالب بلا {student}) */
	$issued = $name !== '' || get_user_meta( get_current_user_id(), 'rw_cert_date_' . (int) $course_id, true ) !== '';
	return '<section class="rw-xinfo rw-cert" data-rw-cert data-course="' . (int) $course_id . '" data-name="' . esc_attr( $name ) . '" data-user="' . esc_attr( wp_get_current_user()->display_name ) . '" data-needname="' . ( $need ? '1' : '0' ) . '" data-issued="' . ( $issued ? '1' : '0' ) . '" data-full="' . esc_url( $o['full'] ) . '" data-title="' . esc_attr( sanitize_file_name( get_the_title( $course_id ) ) ) . '"' . ( $done ? '' : ' hidden' ) . '>'
		. '<h3>🎓 مبارك! أتممت المساق</h3>'
		. '<p class="rw-cert__get"' . ( $issued ? ' hidden' : '' ) . '><button type="button" class="rw-btn" data-rw-cert-get>' . esc_html( rw_cd_label( 'cert_get' ) ) . '</button></p>'
		. '<div class="rw-cert__stage"' . ( $issued ? '' : ' hidden' ) . '><img class="rw-cert__img" src="' . esc_url( $o['url'] ) . '" alt="شهادة إتمام المساق" loading="lazy">' . $spans . '</div>'
		. '<p class="rw-cert__act"' . ( $issued ? '' : ' hidden' ) . '><button type="button" class="rw-btn" data-rw-cert-dl>' . esc_html( rw_cd_label( 'cert_dl' ) ) . '</button> '
		. ( $need ? '<button type="button" class="rw-btn rw-btn--line" data-rw-cert-edit>' . esc_html( rw_cd_label( 'cert_edit' ) ) . '</button>' : '' ) . '</p>'
		. '</section>';
}

add_action( 'wp_ajax_rw_cert_name', function () {
	check_ajax_referer( 'rw_study', 'nonce' );
	$cid = isset( $_POST['course'] ) ? (int) $_POST['course'] : 0;
	if ( get_post_type( $cid ) !== 'rw_course' || ! is_user_logged_in() ) { wp_send_json_error( null, 403 ); }
	if ( ! rw_is_enrolled( $cid ) && ! current_user_can( 'edit_post', $cid ) ) { wp_send_json_error( null, 403 ); }
	if ( ! current_user_can( 'edit_post', $cid ) && ! rw_course_cert_ready( $cid ) ) { wp_send_json_error( array( 'msg' => 'تُصدر الشهادة بعد إنهاء كل الدروس والنجاح في الاختبارات.' ), 403 ); }
	$name = mb_substr( trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( isset( $_POST['name'] ) ? $_POST['name'] : '' ) ) ) ), 0, 80 );
	if ( $name === '' ) { wp_send_json_error( array( 'msg' => 'اكتب اسمك.' ), 400 ); }
	/* الإصدار الأول وكل تعديل للاسم بعده يتطلبان الإقرار بالتعهّد إن كان مفعّلًا */
	if ( rw_setting( 'cert_pledge_on' ) && empty( $_POST['pledge'] ) ) { wp_send_json_error( array( 'msg' => 'يلزم الإقرار بالتعهّد أولًا.' ), 400 ); }
	RWM_Repo::set_cert_name( get_current_user_id(), $cid, $name );
	if ( get_user_meta( get_current_user_id(), 'rw_cert_date_' . $cid, true ) === '' ) { update_user_meta( get_current_user_id(), 'rw_cert_date_' . $cid, current_time( 'Y-m-d' ) ); } /* تاريخ الإصدار: أول مرة يكتب فيها اسمه */
	wp_send_json_success( array( 'name' => $name ) );
} );

/** أداة تقييم المساق (نجوم) */
function rw_course_rating_html( $course_id ) {
	$o = rw_opts( $course_id );
	if ( ! $o['rate_on'] ) { return ''; }
	$r = rw_course_rating( $course_id );
	$h = '<section class="rw-xinfo rw-xinfo--rate"><h3>تقييم المساق</h3>';
	$h .= '<p class="rw-rate__sum" data-rw-rate-sum>' . ( $r['n'] ? rw_stars_html( $r['avg'] ) . ' <b>' . esc_html( number_format_i18n( $r['avg'], 1 ) ) . '</b> <small>(' . (int) $r['n'] . ' تقييم)</small>' : '<small>لا توجد تقييمات بعد.</small>' ) . '</p>';
	if ( rw_can_rate( $course_id ) ) {
		$h .= '<div class="rw-rate" data-course="' . (int) $course_id . '" role="radiogroup" aria-label="قيّم المساق"><span>تقييمك:</span>';
		for ( $i = 1; $i <= 5; $i++ ) {
			$h .= '<button type="button" class="rw-rate__s' . ( $r['mine'] >= $i ? ' is-on' : '' ) . '" data-v="' . $i . '" role="radio" aria-checked="' . ( $r['mine'] === $i ? 'true' : 'false' ) . '" aria-label="' . $i . ' من 5">★</button>';
		}
		$h .= '</div>';
	} elseif ( $o['rate_subs'] ) {
		$h .= '<p class="rw-muted">يمكن للمشتركين في المساق تقييمه.</p>';
	}
	return $h . '</section>';
}

/** اسم المدرّب المعروض: المكتوب يدويًا إن وُجد، وإلا اسم كاتب المساق */
function rw_course_instructor( $course_id ) {
	$o = rw_opts( $course_id );
	$n = isset( $o['author_name'] ) ? trim( (string) $o['author_name'] ) : '';
	return $n !== '' ? $n : (string) get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $course_id ) );
}

/** اسم افتراضي لملف مرفق من رابطه. آخر جزء في روابط Drive (view / preview) ليس اسمًا، فيُستبدل باسم عام. */
function rw_mat_default_title( $url ) {
	$base = trim( rawurldecode( wp_basename( (string) wp_parse_url( (string) $url, PHP_URL_PATH ) ) ) );
	$bare = preg_replace( '~\.[A-Za-z0-9]{2,5}$~', '', $base );
	if ( $bare === '' || preg_match( '~^(view|preview|edit|open|download|uc|file|d|export|share|sharing)$~i', $bare ) || preg_match( '~^[A-Za-z0-9_-]{25,}$~', $bare ) ) { return 'ملف مرفق'; }
	return $base;
}

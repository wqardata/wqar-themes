<?php
/**
 * درجات الاختبارات: التصحيح في الخادم وحفظ أفضل نتيجة لكل طالب، والدرجة الكلية للمساق، وشرط النجاح الاختياري.
 * - الاختبار = درس نوعه «اختبار»، أو أسئلة مضافة مع درس (ميتا _rw_quiz). الدرجة الكلية = مجموع درجات كل الأسئلة في المساق.
 * - الجدول: rw_grades (inc/members): أفضل درجة وعدد المحاولات لكل (طالب، درس).
 * - خياران في إعدادات المساق (يعملان في الخادم): pass_lesson (النجاح شرط لتعليم الدرس «تم»)، pass_cert (النجاح في كل الاختبارات شرط للشهادة).
 * - الزائر غير المسجّل يُصحَّح له الاختبار ولا تُحفظ له نتيجة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** بيانات اختبار الدرس (أو null إن لم تكن فيه أسئلة) */
function rw_quiz_data( $lesson_id ) {
	$q = json_decode( (string) get_post_meta( $lesson_id, '_rw_quiz', true ), true );
	return ( is_array( $q ) && ! empty( $q['qs'] ) && is_array( $q['qs'] ) ) ? $q : null;
}

function rw_quiz_q_pts( $q ) { return max( 1, (int) ( isset( $q['pts'] ) ? $q['pts'] : 1 ) ); }

/** مجموع درجات أسئلة الاختبار */
function rw_quiz_total( $lesson_id ) {
	$q = rw_quiz_data( $lesson_id );
	$t = 0;
	if ( $q ) { foreach ( $q['qs'] as $it ) { $t += rw_quiz_q_pts( $it ); } }
	return $t;
}

/** دروس المساق التي فيها أسئلة، بترتيب المنهج */
function rw_course_quiz_items( $course_id ) {
	$out = array();
	foreach ( rw_course_lessons( $course_id ) as $l ) {
		if ( rw_quiz_data( $l->ID ) ) { $out[] = $l; }
	}
	return $out;
}

/** درجات الطالب الحالي في المساق:
 * array( items => [ lesson_id => array( title, score, total, passed, tried ) ], earned, total, pct, passed_n, n, all_passed ) */
function rw_course_grades( $course_id ) {
	$uid    = get_current_user_id();
	$grades = $uid ? RWM_Repo::user_grades( $uid, $course_id ) : array();
	$items  = array();
	$earned = 0; $total = 0; $passed_n = 0;
	foreach ( rw_course_quiz_items( $course_id ) as $l ) {
		$t = rw_quiz_total( $l->ID );
		$g = isset( $grades[ $l->ID ] ) ? $grades[ $l->ID ] : null;
		$s = $g ? min( (int) $g['score'], $t ) : 0;
		$p = $g ? (bool) $g['passed'] : false;
		$items[ $l->ID ] = array( 'title' => get_the_title( $l ), 'score' => $s, 'total' => $t, 'passed' => $p, 'tried' => (bool) $g );
		$earned += $s; $total += $t;
		if ( $p ) { $passed_n++; }
	}
	return array(
		'items' => $items, 'earned' => $earned, 'total' => $total,
		'pct' => $total ? (int) round( $earned * 100 / $total ) : 0,
		'passed_n' => $passed_n, 'n' => count( $items ), 'all_passed' => $passed_n === count( $items ),
	);
}

function rw_grade_summary_text( $g ) {
	return $g['earned'] . ' من ' . $g['total'] . ' (' . $g['pct'] . '%)';
}

/** هل المساق فيه اختبارات والمستخدم يستحق أن يرى درجاته؟ */
function rw_can_see_grades( $course_id ) {
	return is_user_logged_in() && ( rw_is_enrolled( $course_id ) || current_user_can( 'edit_post', $course_id ) );
}

/** شارة نتيجة اختبار في المنهج: «8 / 10» أو شرطة إن لم يُحاول */
function rw_grade_badge_html( $lesson_id, $g ) {
	if ( ! isset( $g['items'][ $lesson_id ] ) ) { return ''; }
	$i   = $g['items'][ $lesson_id ];
	$cls = ! $i['tried'] ? 'is-none' : ( $i['passed'] ? 'is-pass' : 'is-fail' );
	$txt = $i['tried'] ? $i['score'] . ' / ' . $i['total'] : '— / ' . $i['total'];
	return '<span class="rw-gb ' . $cls . '" data-gb="' . (int) $lesson_id . '" title="نتيجتك في الاختبار">' . esc_html( $txt ) . '</span>';
}

/** هل النجاح شرط لإتمام هذا الدرس ولم ينجح الطالب بعد؟ (المحرّر معفى ليختبر المساق) */
function rw_lesson_needs_pass( $lesson ) {
	$cid = (int) $lesson->post_parent;
	if ( ! $cid || ! rw_quiz_data( $lesson->ID ) ) { return false; }
	if ( current_user_can( 'edit_post', $cid ) ) { return false; }
	$o = rw_opts( $cid );
	if ( empty( $o['pass_lesson'] ) ) { return false; }
	$uid = get_current_user_id();
	$g   = $uid ? RWM_Repo::lesson_grade( $uid, $lesson->ID ) : null;
	return ! ( $g && $g['passed'] );
}

/** جاهزية الشهادة: كل الدروس منجزة، وإن فُعّل الشرط فكل الاختبارات مُجتازة أيضًا */
function rw_course_cert_ready( $course_id ) {
	$p = rw_course_progress( $course_id );
	if ( ! ( $p['total'] > 0 && $p['done'] >= $p['total'] ) ) { return false; }
	$o = rw_opts( $course_id );
	if ( empty( $o['pass_cert'] ) ) { return true; }
	$g = rw_course_grades( $course_id );
	return $g['all_passed'];
}

/** قسم «نتائجك» في صفحة المساق (يُستبدل كاملًا بعد كل محاولة) */
function rw_course_grades_html( $course_id ) {
	if ( ! rw_can_see_grades( $course_id ) ) { return ''; }
	$g = rw_course_grades( $course_id );
	if ( ! $g['n'] ) { return ''; }
	$o = rw_opts( $course_id );
	$h = '<section class="rw-xinfo rw-grades" data-rw-grades><h3>نتائجك في الاختبارات</h3>';
	$h .= '<p class="rw-grades__sum"><b>الدرجة الكلية: <span data-rw-grade-sum>' . esc_html( rw_grade_summary_text( $g ) ) . '</span></b> <small>اجتزت ' . (int) $g['passed_n'] . ' من ' . (int) $g['n'] . ' اختبارات</small></p>';
	$h .= '<ul class="rw-grades__list">';
	foreach ( $g['items'] as $lid => $i ) {
		$h .= '<li><a data-lesson="' . (int) $lid . '" href="' . esc_url( rw_lesson_url( $course_id, $lid ) ) . '">' . esc_html( $i['title'] ) . '</a>' . rw_grade_badge_html( $lid, $g ) . '</li>';
	}
	$h .= '</ul>';
	$notes = array();
	if ( ! empty( $o['pass_lesson'] ) ) { $notes[] = 'لا يُحتسب الدرس منجزًا قبل النجاح في اختباره.'; }
	if ( ! empty( $o['pass_cert'] ) ) { $notes[] = 'تُصدر الشهادة بعد إنهاء الدروس والنجاح في كل الاختبارات.'; }
	if ( $notes ) { $h .= '<p class="rw-muted rw-grades__note">' . esc_html( implode( ' ', $notes ) ) . '</p>'; }
	return $h . '</section>';
}

/* ---------- التصحيح في الخادم ---------- */
add_action( 'wp_ajax_rw_quiz', 'rw_ajax_quiz' );
add_action( 'wp_ajax_nopriv_rw_quiz', 'rw_ajax_quiz' );
function rw_ajax_quiz() {
	$uid = get_current_user_id();
	if ( $uid ) { check_ajax_referer( 'rw_study', 'nonce' ); }
	$l = get_post( isset( $_POST['lesson'] ) ? (int) $_POST['lesson'] : 0 );
	if ( ! $l || $l->post_type !== 'rw_lesson' || ! $l->post_parent ) { wp_send_json_error( null, 404 ); }
	$cid = (int) $l->post_parent;
	$c   = get_post( $cid );
	if ( ! $c || $c->post_type !== 'rw_course' ) { wp_send_json_error( null, 404 ); }
	if ( ( $l->post_status !== 'publish' || $c->post_status !== 'publish' ) && ! current_user_can( 'edit_post', $cid ) ) { wp_send_json_error( null, 404 ); }
	if ( ! rw_can_view_lesson( $l ) ) { wp_send_json_error( null, 403 ); }
	$q = rw_quiz_data( $l->ID );
	if ( ! $q ) { wp_send_json_error( null, 404 ); }

	$ans   = json_decode( isset( $_POST['a'] ) ? (string) wp_unslash( $_POST['a'] ) : '[]', true );
	$ans   = is_array( $ans ) ? $ans : array();
	$tries = max( 0, (int) ( isset( $q['tries'] ) ? $q['tries'] : 0 ) );
	$save  = $uid && rw_can_mark_done( $l );
	$show  = isset( $q['show'] ) ? (string) $q['show'] : 'always';
	/* محاولة لا تُحفظ (زائر أو غير مشترك): عدد محاولاتها من المتصفح فلا يوثق به. إن كان للاختبار حدّ محاولات
	   أو كانت الإجابات مخفية، فالتصحيح المتكرر يكشف الإجابات الصحيحة سؤالًا سؤالًا؛ فلا يُصحَّح إلا لمشترك. */
	if ( ! $save && ( $tries || $show !== 'always' ) ) {
		wp_send_json_error( array( 'msg' => $uid ? 'اشترك في المساق لحل هذا الاختبار.' : 'سجّل الدخول لحل هذا الاختبار.' ), 403 );
	}
	/* قفل لكل طالب ودرس: الطلبات المتزامنة لا تتجاوز حد المحاولات (تُقرأ المحاولات وتُسجَّل داخل القفل) */
	global $wpdb;
	$lock = $save ? 'rwq_' . (int) $uid . '_' . (int) $l->ID : '';
	if ( $lock !== '' && ! $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
		wp_send_json_error( array( 'msg' => 'محاولة أخرى قيد التصحيح، أعد المحاولة بعد لحظة.' ), 429 );
	}
	$unlock = function () use ( $wpdb, $lock ) { if ( $lock !== '' ) { $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) ); } };
	$prev  = $save ? RWM_Repo::lesson_grade( $uid, $l->ID ) : null;
	/* عدد المحاولات السابقة: من الجدول للمسجّل، ومن المتصفح للزائر (لا نتيجة تُحفظ له) */
	$used  = $save ? ( $prev ? (int) $prev['attempts'] : 0 ) : max( 0, (int) ( isset( $_POST['used'] ) ? $_POST['used'] : 0 ) );
	if ( $tries && $used >= $tries ) { $unlock(); wp_send_json_error( array( 'msg' => 'استنفدت جميع محاولاتك في هذا الاختبار.', 'exhausted' => true ), 403 ); }

	$pts = 0; $total = 0; $ok = 0; $answered = 0; $rows = array(); $picks = array();
	foreach ( $q['qs'] as $i => $it ) {
		$w = rw_quiz_q_pts( $it );
		$total += $w;
		$pick = ( isset( $ans[ $i ] ) && is_numeric( $ans[ $i ] ) && (int) $ans[ $i ] >= 0 ) ? (int) $ans[ $i ] : -1;
		$picks[] = $pick;
		if ( $pick >= 0 ) { $answered++; }
		$right = $pick >= 0 && $pick === (int) $it['ans'];
		if ( $right ) { $pts += $w; $ok++; }
		$rows[] = array( 'pick' => $pick, 'right' => $right, 'ans' => (int) $it['ans'], 'why' => (string) ( isset( $it['why'] ) ? $it['why'] : '' ) );
	}
	$pass   = max( 0, min( 100, (int) ( isset( $q['pass'] ) ? $q['pass'] : 60 ) ) );
	$pct    = $total ? (int) round( $pts * 100 / $total ) : 0;
	$passed = $pct >= $pass;
	$used_after = $used + 1;
	/* للزائر عدد المحاولات يأتي من المتصفح فلا يُوثق به: لا تُكشف الإجابات له عند «استنفاد المحاولات»،
	   وإلا أرسل used = tries-1 وحصد الإجابات الصحيحة كلها من أول محاولة. */
	$exhausted = $save && $tries && $used_after >= $tries;
	$reveal = $show === 'always' || ( $show === 'pass' && ( $passed || $exhausted ) );
	if ( ! $reveal ) { $rows = array(); }

	$out = array(
		'pts' => $pts, 'total' => $total, 'pct' => $pct, 'pass' => $pass, 'passed' => $passed, 'ok' => $ok, 'answered' => $answered, 'n' => count( $q['qs'] ),
		'show' => $show, 'reveal' => $reveal, 'rows' => $rows, 'tries' => $tries, 'used' => $used_after, 'saved' => (bool) $save,
	);
	if ( $save ) {
		RWM_Repo::record_attempt( $uid, $cid, $l->ID, $pts, $total, $passed, wp_json_encode( $picks ) );
		$unlock();
		$best = RWM_Repo::lesson_grade( $uid, $l->ID );
		$g    = rw_course_grades( $cid );
		$out['best']       = array( 'score' => min( (int) $best['score'], $total ), 'total' => $total, 'passed' => (bool) $best['passed'] );
		$out['lesson']     = (int) $l->ID;
		$out['badge']      = array( 'text' => $out['best']['score'] . ' / ' . $total, 'cls' => $best['passed'] ? 'is-pass' : 'is-fail' );
		$out['summary']    = rw_grade_summary_text( $g );
		$out['grades_html'] = rw_course_grades_html( $cid );
		$out['cert_ready'] = rw_course_cert_ready( $cid );
		$out['unlocked']   = (bool) $best['passed']; /* يُفتح زر «تم» لهذا الدرس إن كان مشروطًا بالنجاح */
	}
	nocache_headers();
	wp_send_json_success( $out );
}

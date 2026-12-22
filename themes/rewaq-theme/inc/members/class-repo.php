<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** طبقة الوصول للبيانات: كل استعلام يمر من هنا (مُحضَّر ومفهرس). بيانات المستخدم الحالي تُجلب مرة واحدة لكل طلب. */
class RWM_Repo {
	private static $enr  = array(); /* uid => ( course_id => صف الاشتراك ) */
	private static $done = array(); /* uid => ( أرقام الدروس المنجزة ) */

	/** اسم جدول: members | enrollments | progress */
	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'rw_' . $name;
	}
	public static function now() { return current_time( 'mysql', true ); }
	public static function from_ts( $ts ) { return gmdate( 'Y-m-d H:i:s', (int) $ts ); }
	private static function flush( $uid ) { unset( self::$enr[ (int) $uid ], self::$done[ (int) $uid ] ); }

	/* ---------------- الأعضاء ---------------- */
	public static function ensure_member( $uid ) {
		global $wpdb;
		$uid = (int) $uid;
		if ( $uid < 1 ) { return; }
		$u = get_userdata( $uid );
		if ( ! $u ) { return; }
		$created = $u->user_registered ? $u->user_registered : self::now();
		$wpdb->query( $wpdb->prepare(
			'INSERT IGNORE INTO ' . self::t( 'members' ) . ' (user_id, full_name, created_at) VALUES (%d, %s, %s)',
			$uid, mb_substr( (string) $u->display_name, 0, 190 ), $created
		) );
	}
	/** بيانات ملف العضو (الاسم والجوال والدولة) */
	public static function update_profile( $uid, $name, $phone, $country ) {
		global $wpdb;
		self::ensure_member( $uid );
		$wpdb->update(
			self::t( 'members' ),
			array( 'full_name' => mb_substr( (string) $name, 0, 190 ), 'phone' => mb_substr( (string) $phone, 0, 40 ), 'country' => mb_substr( (string) $country, 0, 60 ) ),
			array( 'user_id' => (int) $uid ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
	}
	/** صف العضو (الاسم والجوال والدولة والتواريخ) أو null */
	public static function member( $uid ) {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT full_name, phone, country, created_at, last_login_at FROM ' . self::t( 'members' ) . ' WHERE user_id = %d', (int) $uid ), ARRAY_A );
		return $r ? $r : null;
	}
	/** إحصاء الدروس المنجزة وآخر نشاط لكل مساق (استعلام واحد): course_id => array( c, last ) */
	public static function course_stats( $uid ) {
		global $wpdb;
		$out  = array();
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT course_id, COUNT(*) AS c, MAX(done_at) AS last FROM ' . self::t( 'progress' ) . ' WHERE user_id = %d GROUP BY course_id', (int) $uid ), ARRAY_A );
		foreach ( (array) $rows as $r ) { $out[ (int) $r['course_id'] ] = array( 'c' => (int) $r['c'], 'last' => (string) $r['last'] ); }
		return $out;
	}
	public static function touch_login( $uid ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t( 'members' ) . ' SET last_login_at = %s WHERE user_id = %d', self::now(), (int) $uid ) );
	}

	/* ---------------- الاشتراكات ---------------- */
	/** كل اشتراكات المستخدم (بما فيها الملغاة) في استعلام واحد لكل طلب */
	private static function enrollments( $uid ) {
		global $wpdb;
		$uid = (int) $uid;
		if ( ! isset( self::$enr[ $uid ] ) ) {
			$map  = array();
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT course_id, status, enrolled_at, cert_name FROM ' . self::t( 'enrollments' ) . ' WHERE user_id = %d', $uid ), ARRAY_A );
			foreach ( (array) $rows as $r ) { $map[ (int) $r['course_id'] ] = $r; }
			self::$enr[ $uid ] = $map;
		}
		return self::$enr[ $uid ];
	}

	/** اشتراك أو إعادة اشتراك: الحالة نشط ووقت الاشتراك الآن (أو $ts) */
	public static function enroll( $uid, $cid, $ts = null ) {
		global $wpdb;
		self::ensure_member( $uid );
		$wpdb->query( $wpdb->prepare(
			'INSERT INTO ' . self::t( 'enrollments' ) . " (user_id, course_id, status, enrolled_at) VALUES (%d, %d, 'active', %s)
			ON DUPLICATE KEY UPDATE status = 'active', enrolled_at = VALUES(enrolled_at)",
			(int) $uid, (int) $cid, $ts ? self::from_ts( $ts ) : self::now()
		) );
		self::flush( $uid );
	}
	public static function cancel( $uid, $cid ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t( 'enrollments' ) . " SET status = 'cancelled' WHERE user_id = %d AND course_id = %d", (int) $uid, (int) $cid ) );
		self::flush( $uid );
	}
	public static function is_enrolled( $uid, $cid ) {
		$m = self::enrollments( $uid );
		return isset( $m[ (int) $cid ] ) && $m[ (int) $cid ]['status'] !== 'cancelled';
	}
	/** وقت الاشتراك (UNIX)، أو 0 إن لم يكن مشتركًا */
	public static function enrolled_at_ts( $uid, $cid ) {
		$m = self::enrollments( $uid );
		if ( ! isset( $m[ (int) $cid ] ) || $m[ (int) $cid ]['status'] === 'cancelled' ) { return 0; }
		$t = strtotime( $m[ (int) $cid ]['enrolled_at'] . ' UTC' );
		return $t ? (int) $t : 0;
	}
	/** وقت اشتراك أُلغي (UNIX)، أو 0 */
	public static function cancelled_ts( $uid, $cid ) {
		$m = self::enrollments( $uid );
		if ( ! isset( $m[ (int) $cid ] ) || $m[ (int) $cid ]['status'] !== 'cancelled' ) { return 0; }
		return (int) strtotime( $m[ (int) $cid ]['enrolled_at'] . ' UTC' );
	}
	/** تاريخ إتمام المساق (كان عمودًا في الجدول لا يُكتب فيه شيء) */
	public static function set_completed( $uid, $cid, $on ) {
		global $wpdb;
		$t = self::t( 'enrollments' );
		$wpdb->query( $on
			? $wpdb->prepare( "UPDATE {$t} SET completed_at = %s WHERE user_id = %d AND course_id = %d AND completed_at IS NULL", self::now(), (int) $uid, (int) $cid ) // phpcs:ignore
			: $wpdb->prepare( "UPDATE {$t} SET completed_at = NULL WHERE user_id = %d AND course_id = %d AND completed_at IS NOT NULL", (int) $uid, (int) $cid ) ); // phpcs:ignore
	}
	public static function user_course_ids( $uid ) {
		$out = array();
		foreach ( self::enrollments( $uid ) as $cid => $r ) { if ( $r['status'] !== 'cancelled' ) { $out[] = (int) $cid; } }
		return $out;
	}
	/** عدد الطلاب: استعلام واحد على فهرس */
	public static function course_students( $cid ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'enrollments' ) . " WHERE course_id = %d AND status <> 'cancelled'", (int) $cid ) );
	}

	/* اسم الطالب على الشهادة (يُحفظ حتى لمن يعاين المساق دون اشتراك: يُنشأ صف بحالة cancelled) */
	public static function cert_name( $uid, $cid ) {
		$m = self::enrollments( $uid );
		return isset( $m[ (int) $cid ] ) ? (string) $m[ (int) $cid ]['cert_name'] : '';
	}
	public static function set_cert_name( $uid, $cid, $name ) {
		global $wpdb;
		self::ensure_member( $uid );
		$wpdb->query( $wpdb->prepare(
			'INSERT INTO ' . self::t( 'enrollments' ) . " (user_id, course_id, status, enrolled_at, cert_name) VALUES (%d, %d, 'cancelled', %s, %s)
			ON DUPLICATE KEY UPDATE cert_name = VALUES(cert_name)",
			(int) $uid, (int) $cid, self::now(), mb_substr( (string) $name, 0, 190 )
		) );
		self::flush( $uid );
	}

	/* ---------------- التقدم ---------------- */
	/** كل الدروس المنجزة للمستخدم (مخزّنة لكل طلب)، أو دروس مساق معيّن إن حُدّد */
	public static function user_done_ids( $uid, $cid = 0 ) {
		global $wpdb;
		$uid = (int) $uid;
		if ( $cid ) {
			return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT lesson_id FROM ' . self::t( 'progress' ) . ' WHERE user_id = %d AND course_id = %d', $uid, (int) $cid ) ) );
		}
		if ( ! isset( self::$done[ $uid ] ) ) {
			self::$done[ $uid ] = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT lesson_id FROM ' . self::t( 'progress' ) . ' WHERE user_id = %d', $uid ) ) );
		}
		return self::$done[ $uid ];
	}
	public static function is_lesson_done( $uid, $lid ) {
		return in_array( (int) $lid, self::user_done_ids( $uid ), true );
	}
	/** تعليم الدرس منجزًا أو إلغاء ذلك */
	public static function set_lesson_done( $uid, $lid, $cid, $on ) {
		global $wpdb;
		if ( $on ) {
			$wpdb->query( $wpdb->prepare(
				'INSERT IGNORE INTO ' . self::t( 'progress' ) . ' (user_id, course_id, lesson_id, done_at) VALUES (%d, %d, %d, %s)',
				(int) $uid, (int) $cid, (int) $lid, self::now()
			) );
		} else {
			$wpdb->delete( self::t( 'progress' ), array( 'user_id' => (int) $uid, 'lesson_id' => (int) $lid ), array( '%d', '%d' ) );
		}
		self::flush( $uid );
	}
	/** مسح تقدم المستخدم في مساق (عند إعادة الاشتراك مع التصفير) ويشمل درجاته */
	public static function clear_course_progress( $uid, $cid ) {
		global $wpdb;
		$wpdb->delete( self::t( 'progress' ), array( 'user_id' => (int) $uid, 'course_id' => (int) $cid ), array( '%d', '%d' ) );
		$wpdb->delete( self::t( 'grades' ), array( 'user_id' => (int) $uid, 'course_id' => (int) $cid ), array( '%d', '%d' ) );
		self::flush( $uid );
	}

	/* ---------------- الدرجات ---------------- */
	/** درجات المستخدم في مساق: lesson_id => array( score, total, passed, attempts, last_score ) */
	public static function user_grades( $uid, $cid ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT lesson_id, score, total, passed, attempts, last_score, last_picks FROM ' . self::t( 'grades' ) . ' WHERE user_id = %d AND course_id = %d', (int) $uid, (int) $cid ), ARRAY_A );
		$out = array();
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r['lesson_id'] ] = array( 'score' => (int) $r['score'], 'total' => (int) $r['total'], 'passed' => (int) $r['passed'] === 1, 'attempts' => (int) $r['attempts'], 'last' => (int) $r['last_score'], 'picks' => (string) $r['last_picks'] );
		}
		return $out;
	}
	public static function lesson_grade( $uid, $lid ) {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT score, total, passed, attempts, last_score, last_picks FROM ' . self::t( 'grades' ) . ' WHERE user_id = %d AND lesson_id = %d', (int) $uid, (int) $lid ), ARRAY_A );
		return $r ? array( 'score' => (int) $r['score'], 'total' => (int) $r['total'], 'passed' => (int) $r['passed'] === 1, 'attempts' => (int) $r['attempts'], 'last' => (int) $r['last_score'], 'picks' => (string) $r['last_picks'] ) : null;
	}
	/** يسجّل محاولة: تبقى أفضل درجة، والنجاح يبقى متى تحقق مرة، والمحاولات تُعدّ */
	public static function record_attempt( $uid, $cid, $lid, $score, $total, $passed, $picks = '' ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare(
			'INSERT INTO ' . self::t( 'grades' ) . ' (user_id, course_id, lesson_id, score, total, passed, attempts, last_score, last_picks, updated_at) VALUES (%d, %d, %d, %d, %d, %d, 1, %d, %s, %s)
			ON DUPLICATE KEY UPDATE
				passed = IF(VALUES(passed) = 1 OR passed = 1, 1, 0),
				score = IF(VALUES(total) <> total OR VALUES(score) > score, VALUES(score), score),
				total = VALUES(total), attempts = attempts + 1, last_score = VALUES(last_score), last_picks = VALUES(last_picks), updated_at = VALUES(updated_at)',
			(int) $uid, (int) $cid, (int) $lid, (int) $score, (int) $total, $passed ? 1 : 0, (int) $score, (string) $picks, self::now()
		) );
	}

	/* ---------------- الخصوصية ---------------- */
	public static function delete_user_data( $uid ) {
		global $wpdb;
		foreach ( array( 'members', 'enrollments', 'progress', 'secq', 'grades' ) as $n ) {
			$wpdb->delete( self::t( $n ), array( 'user_id' => (int) $uid ), array( '%d' ) );
		}
		self::flush( $uid );
	}
}

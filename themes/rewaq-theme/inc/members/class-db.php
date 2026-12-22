<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** إنشاء الجداول وترقيتها. المعرّف المشترك هو user_id (مستخدم وورد برس)، فلا يتغير نظام الدخول. */
class RWM_DB {
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$m = RWM_Repo::t( 'members' );
		$e = RWM_Repo::t( 'enrollments' );
		$p = RWM_Repo::t( 'progress' );
		$s = RWM_Repo::t( 'secq' );
		$g = RWM_Repo::t( 'grades' );

		/* الأوقات كلها UTC */
		dbDelta( "CREATE TABLE $m (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  full_name varchar(190) NOT NULL DEFAULT '',
  phone varchar(40) NOT NULL DEFAULT '',
  country varchar(60) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'active',
  notes text NULL,
  created_at datetime NOT NULL,
  last_login_at datetime NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_id (user_id),
  KEY status (status)
) $c;" );

		dbDelta( "CREATE TABLE $e (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  enrolled_at datetime NOT NULL,
  expires_at datetime NULL DEFAULT NULL,
  completed_at datetime NULL DEFAULT NULL,
  cert_name varchar(190) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  UNIQUE KEY user_course (user_id,course_id),
  KEY course_status (course_id,status)
) $c;" );

		dbDelta( "CREATE TABLE $p (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  lesson_id bigint(20) unsigned NOT NULL,
  done_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_lesson (user_id,lesson_id),
  KEY course_user (course_id,user_id)
) $c;" );

		/* درجات الاختبارات: صف لكل (طالب، درس). تُحفظ أفضل نتيجة وعدد المحاولات */
		dbDelta( "CREATE TABLE $g (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  lesson_id bigint(20) unsigned NOT NULL,
  score int(11) NOT NULL DEFAULT 0,
  total int(11) NOT NULL DEFAULT 0,
  passed tinyint(1) NOT NULL DEFAULT 0,
  attempts int(11) NOT NULL DEFAULT 0,
  last_score int(11) NOT NULL DEFAULT 0,
  last_picks text NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_lesson (user_id,lesson_id),
  KEY course_user (course_id,user_id)
) $c;" );

		/* الأسئلة الأمنية: ٣ صفوف لكل عضو، الإجابة مجزّأة (لا تُخزَّن نصًا) */
		dbDelta( "CREATE TABLE $s (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  q_key varchar(40) NOT NULL,
  answer_hash varchar(255) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_q (user_id,q_key)
) $c;" );

		update_option( 'rwm_db_version', RWM_DB_VERSION, true );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'rwm_db_version' ) !== RWM_DB_VERSION ) { self::install(); }
	}
}

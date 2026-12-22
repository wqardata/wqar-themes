<?php
/**
 * قاعدة بيانات الأعضاء (جداول مخصصة: الأعضاء، الاشتراكات، التقدم) داخل القالب.
 * تسجيل الدخول يبقى على وورد برس، والمعرّف المشترك هو user_id.
 * القالب يقرأ ويكتب الاشتراك والتقدم وأسماء الشهادات هنا مباشرة (لا usermeta).
 * التفاصيل: inc/members/README.md
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'RWM_VERSION', '1.2.4' );
define( 'RWM_DB_VERSION', '4' );
define( 'RWM_DIR', get_template_directory() . '/inc/members/' );

require_once RWM_DIR . 'class-db.php';
require_once RWM_DIR . 'class-repo.php';
require_once RWM_DIR . 'class-admin.php';
require_once RWM_DIR . 'class-secq.php';
require_once RWM_DIR . 'class-register.php';
require_once RWM_DIR . 'class-login.php';
require_once RWM_DIR . 'class-recover.php';
require_once RWM_DIR . 'class-profile.php';

/* القالب يُحمَّل بعد plugins_loaded فلا نستخدمه. الجداول تُنشأ عند تفعيل القالب، ونسختها تُفحص في كل طلب (خيار محمَّل مسبقًا) */
add_action( 'after_switch_theme', array( 'RWM_DB', 'install' ) );
add_action( 'init', array( 'RWM_DB', 'maybe_upgrade' ), 1 );

/* دورة حياة العضو */
add_action( 'user_register', array( 'RWM_Repo', 'ensure_member' ), 10, 1 );
add_action( 'wp_login', function ( $login, $user ) {
	if ( $user && ! empty( $user->ID ) ) {
		RWM_Repo::ensure_member( $user->ID );
		RWM_Repo::touch_login( $user->ID );
	}
}, 10, 2 );
add_action( 'delete_user', array( 'RWM_Repo', 'delete_user_data' ), 10, 1 );

RWM_Register::init();
RWM_Login::init();
RWM_Recover::init();
RWM_Profile::init();
if ( is_admin() ) { RWM_Admin::init(); }

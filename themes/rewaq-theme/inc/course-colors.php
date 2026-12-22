<?php
/**
 * تحكم كامل بألوان صفحة المساق من: المظهر ← تخصيص ← «ألوان صفحة المساق».
 * كل لون متغيّر CSS على .rw-course (--rwc-*).
 * أي لون يُترك فارغًا يتبع ألوان الموقع العامة (المظهر ← تخصيص ← «ألوان الموقع»)،
 * فتغيير لون الموقع ينعكس على صفحة المساق تلقائيًا، وهنا تخصّص ما تريده فقط.
 * القيمة في المصفوفة أدناه هي ما يُعرض في المنتقي كمرجع، وrw_course_color_fallbacks() هي ما يتبعه فعليًا.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** المجموعات: id => array( العنوان، array( المفتاح => array( الاسم، الافتراضي ) ) ) */
function rw_course_color_groups() {
	return array(
		'hero' => array( 'الترويسة', array(
			'hero_from'   => array( 'خلفية الترويسة: بداية التدرج', '#064b61' ),
			'hero_to'     => array( 'خلفية الترويسة: نهاية التدرج', '#0a6f8f' ),
			'hero_border' => array( 'الخط أسفل الترويسة', '#e8ac40' ),
			'hero_text'   => array( 'عنوان الترويسة ونصها', '#ffffff' ),
			'hero_lead'   => array( 'النص التعريفي تحت العنوان', '#dff3fa' ),
			'hero_accent' => array( 'رابط التصنيف', '#e8ac40' ),
			'price'       => array( 'لون السعر', '#ffffff' ),
			'mode_complete_bg'   => array( 'مربع «مكتمل»: الخلفية', '#1f9d6b' ),
			'mode_complete_text' => array( 'مربع «مكتمل»: النص', '#ffffff' ),
			'mode_renew_bg'      => array( 'مربع «متجدد»: الخلفية', '#e8ac40' ),
			'mode_renew_text'    => array( 'مربع «متجدد»: النص', '#3a2a08' ),
			'cover_border' => array( 'إطار صورة الغلاف', '#ffffff' ),
			'meta_bg'     => array( 'خلفية شارات التفاصيل', '#ffffff' ),
			'meta_border' => array( 'إطار شارات التفاصيل', '#ffffff' ),
			'share_bg'    => array( 'زر المشاركة: الخلفية', '#ffffff' ),
			'share_border' => array( 'زر المشاركة: الإطار', '#ffffff' ),
			'share_icon'  => array( 'زر المشاركة: الأيقونة', '#ffffff' ),
		) ),
		'buttons' => array( 'الأزرار', array(
			'btn_bg'         => array( 'الزر الرئيسي: الخلفية (اشترك، ابدأ، التالي)', '#e8ac40' ),
			'btn_text'       => array( 'الزر الرئيسي: النص', '#3a2a08' ),
			'btn_hover_bg'   => array( 'الزر الرئيسي عند التمرير: الخلفية', '#cf9528' ),
			'btn_hover_text' => array( 'الزر الرئيسي عند التمرير: النص', '#3a2a08' ),
			'btn_line'       => array( 'الزر ذو الإطار (السابق): الإطار والنص', '#0a6f8f' ),
		) ),
		'content' => array( 'المحتوى والبطاقات', array(
			'heading'     => array( 'العناوين (عن المساق، منهج المساق، عنوان الدرس)', '#14303b' ),
			'text'        => array( 'نص البطاقات', '#14303b' ),
			'card_bg'     => array( 'خلفية البطاقات', '#ffffff' ),
			'card_border' => array( 'إطار البطاقات والفواصل', '#d9e8ee' ),
			'muted'       => array( 'النص الخافت (تسميات المحاضر، التقدّم)', '#52707c' ),
			'link'        => array( 'الروابط داخل «عن المساق»', '#0a6f8f' ),
			'icon_bg'     => array( 'دائرة أيقونات المجموعة والحقيبة: الخلفية', '#064b61' ),
			'icon_fg'     => array( 'دائرة أيقونات المجموعة والحقيبة: الأيقونة', '#ffffff' ),
			'cert_border' => array( 'إطار بطاقة الشهادة', '#e8ac40' ),
		) ),
		'curr' => array( 'منهج المساق', array(
			'sec_bg'       => array( 'خلفية عنوان الوحدة', '#e3f6fc' ),
			'sec_text'     => array( 'نص عنوان الوحدة', '#14303b' ),
			'row_text'     => array( 'نص الدرس في القائمة', '#14303b' ),
			'row_hover'    => array( 'خلفية الدرس عند التمرير', '#e3f6fc' ),
			'current_bg'   => array( 'خلفية الدرس المفتوح', '#0a6f8f' ),
			'current_text' => array( 'نص الدرس المفتوح', '#ffffff' ),
			'lock'         => array( 'أيقونة القفل', '#52707c' ),
			'sec_count'    => array( 'عدّاد الدروس بجانب الوحدة', '#52707c' ),
		) ),
		'done' => array( 'الإنجاز (زر «تم» والمربعات)', array(
			'done'            => array( 'لون الإنجاز (الأخضر)', '#1f9d6b' ),
			'tick_border'     => array( 'إطار المربع الفارغ', '#d9e8ee' ),
			'done_btn_border' => array( 'زر «تم»: الإطار', '#e8ac40' ),
			'done_btn_text'   => array( 'زر «تم»: النص', '#0a6f8f' ),
		) ),
	);
}

/** ما يتبعه كل لون من ألوان الموقع إن لم يُخصَّص */
function rw_course_color_fallbacks() {
	return array(
		'hero_from' => 'var(--rw-primary-dark)', 'hero_to' => 'var(--rw-primary)', 'hero_border' => 'var(--rw-hero-border)',
		'hero_text' => 'var(--rw-hero-text)', 'hero_lead' => 'var(--rw-hero-lead)', 'hero_accent' => 'var(--rw-gold)',
		'btn_bg' => 'var(--rw-accent)', 'btn_text' => 'var(--rw-on-accent)', 'btn_hover_bg' => 'var(--rw-btn-hover-bg)',
		'btn_hover_text' => 'var(--rw-btn-hover-text)', 'btn_line' => 'var(--rw-primary)',
		'heading' => 'var(--rw-text)', 'text' => 'var(--rw-text)', 'card_bg' => 'var(--rw-surface)', 'card_border' => 'var(--rw-border)',
		'sec_bg' => 'var(--rw-sky-soft)', 'sec_text' => 'var(--rw-text)', 'row_text' => 'var(--rw-text)', 'row_hover' => 'var(--rw-sky-soft)',
		'current_bg' => 'var(--rw-primary)', 'current_text' => 'var(--rw-on-primary)', 'lock' => 'var(--rw-muted)',
		'done' => 'var(--rw-success)', 'tick_border' => 'var(--rw-border)', 'done_btn_border' => 'var(--rw-gold)', 'done_btn_text' => 'var(--rw-primary)',
		'mode_complete_bg' => 'var(--rw-success)', 'mode_complete_text' => 'var(--rw-on-success)', 'mode_renew_bg' => 'var(--rw-gold)', 'mode_renew_text' => '#3a2a08',
		'price' => 'var(--rwc-hero-text)', 'cover_border' => 'rgba(255,255,255,.9)', 'meta_bg' => 'rgba(255,255,255,.14)', 'meta_border' => 'rgba(255,255,255,.28)',
		'share_bg' => 'rgba(255,255,255,.2)', 'share_border' => 'rgba(255,255,255,.55)', 'share_icon' => '#fff',
		'muted' => 'var(--rw-muted)', 'link' => 'var(--rw-primary)', 'icon_bg' => 'var(--rwc-hero-from)', 'icon_fg' => '#fff', 'cert_border' => 'var(--rw-accent,#c9a227)',
		'sec_count' => 'var(--rw-muted)',
	);
}

function rw_course_color_defaults() {
	$d = array();
	foreach ( rw_course_color_groups() as $g ) { foreach ( $g[1] as $k => $v ) { $d[ $k ] = $v[1]; } }
	return $d;
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'rw_course_colors', array( 'title' => 'ألوان صفحة المساق', 'description' => 'افتح أي صفحة مساق في المعاينة لترى التغيير مباشرة. الأحجام والمسافات وإظهار العناصر في لوحة «تصميم صفحة المساق». اللون الفارغ يتبع ألوان الموقع العامة، وزر «مسح» بجانب كل لون يعيده للتبعية.', 'priority' => 60 ) );
	foreach ( rw_course_color_groups() as $gid => $g ) {
		$wp->add_section( 'rw_cc_' . $gid, array( 'title' => $g[0], 'panel' => 'rw_course_colors' ) );
		foreach ( $g[1] as $key => $def ) {
			$wp->add_setting( 'rwc_' . $key, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage' ) );
			$wp->add_control( new WP_Customize_Color_Control( $wp, 'rwc_' . $key, array( 'label' => $def[0], 'section' => 'rw_cc_' . $gid ) ) );
		}
	}
} );

/* طباعة المتغيرات بعد ملف الأنماط مباشرة، في صفحة المساق فقط: المخصَّص أو ما يتبعه من ألوان الموقع */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'rw_course' ) ) { return; }
	$css = '.rw-course{';
	foreach ( rw_course_color_fallbacks() as $key => $fallback ) {
		$v = sanitize_hex_color( (string) get_theme_mod( 'rwc_' . $key, '' ) );
		$css .= '--rwc-' . str_replace( '_', '-', $key ) . ':' . ( $v ? $v : $fallback ) . ';';
	}
	wp_add_inline_style( 'rewaq-style', $css . '}' );
}, 30 );

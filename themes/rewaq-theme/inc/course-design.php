<?php
/**
 * تحكم كامل بتصميم صفحة المساق: المظهر ← تخصيص ← «تصميم صفحة المساق (تحكم كامل)».
 * أحجام النصوص، المسافات، الزوايا، الظلال، عرض الأعمدة، إظهار/إخفاء العناصر، وعناوين الأقسام.
 * الألوان لها لوحتها المستقلة «ألوان صفحة المساق» (inc/course-colors.php).
 * القيمة الفارغة في أي رقم أو قائمة = الافتراضي المعتاد للثيم، فلا يتغيّر شيء حتى تضبطه.
 * كل الأنماط تُطبَّق على .rw-course (قالب single-rw_course.php) فقط.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_cd_mod( $key, $default = '' ) {
	$v = get_theme_mod( 'rwcd_' . $key, $default );
	return $v === null ? $default : $v;
}
function rw_cd_num( $key, $min, $max ) {
	$v = rw_cd_mod( $key, '' );
	if ( $v === '' || ! is_numeric( $v ) ) { return null; }
	return max( $min, min( $max, (float) $v ) );
}
function rw_cd_bool( $key, $default = true ) {
	return (bool) rw_cd_mod( $key, $default );
}
function rw_cd_choice( $key, $allowed, $default = '' ) {
	$v = (string) rw_cd_mod( $key, $default );
	return in_array( $v, $allowed, true ) ? $v : $default;
}

/** عناوين وتسميات قابلة للتعديل: المفتاح => الافتراضي */
function rw_cd_labels() {
	return array(
		'about_title' => 'عن المساق',
		'curr_title'  => 'منهج المساق',
		'free_label'  => '',
		'mode_complete' => 'مكتمل',
		'mode_renew'  => 'متجدد',
		'note_open'   => 'متاح للمشاهدة دون تسجيل',
		'note_preview' => 'يتضمن دروسًا للمعاينة دون تسجيل',
		'note_card'   => 'متاح دون تسجيل',
		'btn_start'   => 'ابدأ الآن',
		'btn_trial'   => 'شاهد درسًا تجريبيًا',
		'btn_begin'   => 'ابدأ الدراسة',
		'btn_continue' => 'متابعة',
		'btn_subscribe' => 'اشترك في المساق مجانًا',
		'btn_subscribe_open' => 'اشترك لحفظ تقدّمك',
		'btn_resubscribe' => 'أعد الاشتراك في المساق',
		'btn_login'   => 'سجّل الدخول للاشتراك',
		'btn_login_open' => 'سجّل لتتابع تقدّمك',
		'btn_register' => 'إنشاء حساب جديد',
		'btn_unsub'   => 'إلغاء الاشتراك',
		'btn_prev'    => 'السابق',
		'btn_next'    => 'التالي',
		'btn_done'    => 'أنهيت الدرس',
		'cert_get'    => 'الحصول على شهادة',
		'cert_dl'     => 'تنزيل الشهادة',
		'cert_name'   => 'اكتب اسمك لإصدار الشهادة',
		'cert_edit'   => 'تعديل الاسم',
		'lbl_author'  => 'المحاضر',
		'lbl_group'   => 'المجموعة',
		'lbl_bag'     => 'الحقيبة',
	);
}
/** نص قابل للتعديل (الفارغ = الافتراضي) */
function rw_cd_label( $key ) {
	$d = rw_cd_labels();
	$v = trim( (string) rw_cd_mod( $key, '' ) );
	return $v !== '' ? $v : ( isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

/* ====== واجهة التخصيص ====== */
add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'rw_course_design', array(
		'title'       => 'تصميم صفحة المساق (تحكم كامل)',
		'priority'    => 61,
		'description' => 'افتح أي صفحة مساق في المعاينة لترى التغيير. اترك الأرقام والقوائم فارغة لتبقى القيمة الافتراضية للثيم. الألوان من لوحة «ألوان صفحة المساق».',
	) );

	$san_num  = function ( $v ) { return ( $v === '' || $v === null ) ? '' : ( is_numeric( $v ) ? $v + 0 : '' ); };
	$san_bool = function ( $v ) { return (bool) $v; };
	$san_in   = function ( $allowed ) { return function ( $v ) use ( $allowed ) { return in_array( (string) $v, $allowed, true ) ? (string) $v : ''; }; };

	$add = function ( $section, $id, $def, $san, $args ) use ( $wp ) {
		$wp->add_setting( 'rwcd_' . $id, array( 'default' => $def, 'sanitize_callback' => $san ) );
		$wp->add_control( 'rwcd_' . $id, array_merge( array( 'section' => $section ), $args ) );
	};
	$num = function ( $s, $id, $label, $min, $max, $step = 1 ) use ( $add, $san_num ) {
		$add( $s, $id, '', $san_num, array( 'type' => 'number', 'label' => $label, 'input_attrs' => array( 'min' => $min, 'max' => $max, 'step' => $step, 'placeholder' => 'افتراضي' ) ) );
	};
	$check = function ( $s, $id, $label, $def = true ) use ( $add, $san_bool ) {
		$add( $s, $id, $def, $san_bool, array( 'type' => 'checkbox', 'label' => $label ) );
	};
	$select = function ( $s, $id, $label, $choices ) use ( $add, $san_in ) {
		$add( $s, $id, '', $san_in( array_map( 'strval', array_keys( $choices ) ) ), array( 'type' => 'select', 'label' => $label, 'choices' => $choices ) );
	};
	$text = function ( $s, $id, $label ) use ( $add ) {
		$d = rw_cd_labels();
		$add( $s, $id, '', 'sanitize_text_field', array( 'type' => 'text', 'label' => $label . ' (فارغ = «' . $d[ $id ] . '»)' ) );
	};
	$sec = function ( $id, $title, $prio, $desc = '' ) use ( $wp ) {
		$wp->add_section( 'rw_cd_' . $id, array( 'title' => $title, 'panel' => 'rw_course_design', 'priority' => $prio, 'description' => $desc ) );
		return 'rw_cd_' . $id;
	};
	$weights = array( '' => 'افتراضي', '400' => 'عادي', '500' => 'متوسط', '700' => 'عريض', '800' => 'عريض جدًا' );

	/* ---- التخطيط والمسافات ---- */
	$s = $sec( 'layout', 'التخطيط والمسافات', 1 );
	$num( $s, 'max', 'أقصى عرض للصفحة (بكسل)', 700, 1800, 10 );
	$select( $s, 'lesson_split', 'عرض المنهج عند فتح درس', array( '' => 'افتراضي (ثلث للمنهج وثلثان للدرس)', '1fr 3fr' => 'ربع للمنهج وثلاثة أرباع للدرس', '2fr 3fr' => '40٪ للمنهج و60٪ للدرس', '1fr 1fr' => 'نصف ونصف' ) );
	$check( $s, 'sticky', 'تثبيت المنهج أثناء التمرير عند فتح درس' );
	$num( $s, 'gap', 'المسافة بين البطاقات (بكسل، الافتراضي 22)', 0, 80 );
	$num( $s, 'overlap', 'تداخل البطاقات مع الترويسة (بكسل، الافتراضي 44)', 0, 160 );
	$num( $s, 'body_pad', 'المسافة أسفل المحتوى (بكسل، الافتراضي 48)', 0, 240 );
	$num( $s, 'card_radius', 'استدارة زوايا البطاقات (بكسل، الافتراضي 14)', 0, 40 );
	$num( $s, 'card_pad', 'الحشو داخل بطاقتي «عن المساق» و«المنهج» (بكسل، الافتراضي 22)', 0, 60 );
	$num( $s, 'card_border_w', 'سماكة إطار البطاقات (بكسل، الافتراضي 1)', 0, 8 );
	$select( $s, 'card_shadow', 'ظل البطاقات', array( '' => 'افتراضي (خفيف)', 'none' => 'بدون ظل', 'strong' => 'ظل واضح' ) );
	$wp->add_setting( 'rwcd_page_bg', array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp->add_control( new WP_Customize_Color_Control( $wp, 'rwcd_page_bg', array( 'label' => 'خلفية صفحة المساق (فارغ = افتراضي)', 'section' => $s ) ) );

	/* ---- الترويسة ---- */
	$s = $sec( 'hero', 'الترويسة (العنوان والغلاف)', 2 );
	$check( $s, 'show_cover', 'إظهار صورة الغلاف بجانب العنوان' );
	$check( $s, 'show_bg_img', 'استخدام الصورة كخلفية باهتة للترويسة' );
	$num( $s, 'overlay', 'قوة لون الترويسة فوق الصورة (0–100؛ فارغ = نفس إعداد الصفحة الرئيسية)', 0, 100 );
	$num( $s, 'hero_pad_top', 'الحشو العلوي للترويسة (بكسل، الافتراضي 44)', 0, 240 );
	$num( $s, 'hero_pad_bottom', 'الحشو السفلي للترويسة (بكسل، الافتراضي 84)', 0, 300 );
	$num( $s, 'hero_pad_m', 'الحشو العلوي والسفلي في الجوال (بكسل)', 0, 200 );
	$num( $s, 'hero_gap', 'المسافة بين الغلاف والنص (بكسل، الافتراضي 32)', 0, 120 );
	$select( $s, 'hero_align', 'محاذاة العنوان', array( '' => 'افتراضي', 'start' => 'يمين', 'center' => 'وسط', 'end' => 'يسار' ) );
	$num( $s, 'title_size', 'حجم عنوان المساق (بكسل، الافتراضي حسب الشاشة)', 18, 90 );
	$num( $s, 'title_size_m', 'حجم عنوان المساق في الجوال (بكسل)', 16, 60 );
	$select( $s, 'title_weight', 'سماكة العنوان', $weights );
	$num( $s, 'cover_w', 'أقصى عرض للغلاف (بكسل، الافتراضي 340)', 120, 640, 10 );
	$num( $s, 'cover_radius', 'استدارة زوايا الغلاف (بكسل، الافتراضي 14)', 0, 60 );
	$num( $s, 'cover_border_w', 'سماكة إطار الغلاف (بكسل، الافتراضي 4)', 0, 20 );
	$check( $s, 'cover_shadow', 'ظل خلف الغلاف' );
	$check( $s, 'show_price', 'إظهار السعر' );
	$num( $s, 'price_size', 'حجم السعر (بكسل، الافتراضي 24)', 12, 70 );
	$check( $s, 'show_note', 'إظهار ملاحظة «متاح للمشاهدة دون تسجيل»' );
	$text( $s, 'note_open', 'نص الملاحظة للمساق المفتوح للزوار' );
	$text( $s, 'note_preview', 'نص الملاحظة للمساق الذي فيه دروس معاينة فقط' );
	$check( $s, 'show_card_note', 'إظهار عبارة «متاح دون تسجيل» على بطاقة المساق في القوائم' );
	$text( $s, 'note_card', 'نص العبارة على بطاقة المساق في القوائم' );
	$check( $s, 'show_share', 'إظهار زر المشاركة' );
	$check( $s, 'show_meta', 'إظهار شارات التفاصيل (المستوى، الدروس، المدة…)' );
	$num( $s, 'meta_size', 'حجم نص الشارات (بكسل، الافتراضي 15)', 10, 26 );
	$num( $s, 'meta_radius', 'استدارة الشارات (بكسل، الافتراضي كبسولة)', 0, 40 );
	$check( $s, 'show_unsub', 'إظهار رابط «إلغاء الاشتراك»' );
	$text( $s, 'free_label', 'نص السعر للمساق المجاني' );
	$check( $s, 'show_mode', 'إظهار وضع المساق (مكتمل / متجدد) بجانب العنوان' );
	$text( $s, 'mode_complete', 'نص وضع «مكتمل»' );
	$text( $s, 'mode_renew', 'نص وضع «متجدد»' );
	$num( $s, 'mode_size', 'حجم نص مربع الوضع (بكسل، الافتراضي 14)', 10, 30 );

	/* ---- الأزرار ---- */
	$s = $sec( 'buttons', 'الأزرار', 3, 'تنطبق على أزرار صفحة المساق (اشترك، ابدأ، التالي، السابق).' );
	$num( $s, 'btn_size', 'حجم نص الزر (بكسل)', 11, 30 );
	$num( $s, 'btn_pad_y', 'الحشو العمودي للزر (بكسل، الافتراضي 11–12)', 0, 30 );
	$num( $s, 'btn_pad_x', 'الحشو الأفقي للزر (بكسل)', 0, 80 );
	$num( $s, 'btn_radius', 'استدارة الزر (بكسل، 999 = كبسولة)', 0, 999 );
	$select( $s, 'btn_weight', 'سماكة نص الزر', $weights );
	$wp->add_section( 'rw_cd_btntext', array( 'title' => 'نصوص الأزرار', 'panel' => 'rw_course_design', 'priority' => 3, 'description' => 'غيّر كلمات أزرار صفحة المساق. اترك الحقل فارغًا لتبقى الكلمة الافتراضية المكتوبة بجانبه.' ) );
	foreach ( array(
		'btn_start' => 'زر البدء (مساق مفتوح للزوار)', 'btn_trial' => 'زر الدرس التجريبي (للزائر)', 'btn_begin' => 'زر بدء الدراسة (مشترك لم يبدأ)',
		'btn_continue' => 'زر المتابعة (مشترك بدأ)', 'btn_subscribe' => 'زر الاشتراك (مسجّل الدخول)', 'btn_subscribe_open' => 'زر الاشتراك في المساق المفتوح',
		'btn_resubscribe' => 'زر إعادة الاشتراك', 'btn_login' => 'زر تسجيل الدخول للاشتراك (زائر)', 'btn_login_open' => 'زر التسجيل في المساق المفتوح (زائر)',
		'btn_register' => 'رابط إنشاء حساب', 'btn_unsub' => 'رابط إلغاء الاشتراك', 'btn_prev' => 'زر الدرس السابق', 'btn_next' => 'زر الدرس التالي',
		'btn_done' => 'زر إتمام الدرس', 'cert_get' => 'زر الحصول على الشهادة (بعد إتمام المساق)', 'cert_dl' => 'زر تنزيل الشهادة', 'cert_name' => 'زر كتابة الاسم للشهادة', 'cert_edit' => 'زر تعديل الاسم على الشهادة',
	) as $k => $lab ) { $text( 'rw_cd_btntext', $k, $lab ); }
	$num( $s, 'done_size', 'حجم نص زر «تم» (بكسل، الافتراضي 17)', 11, 30 );

	/* ---- بطاقة المحاضر ---- */
	$s = $sec( 'info', 'بطاقة المحاضر والمجموعة والحقيبة', 4 );
	$check( $s, 'show_info', 'إظهار البطاقة' );
	$text( $s, 'lbl_author', 'تسمية «المحاضر»' );
	$text( $s, 'lbl_group', 'تسمية «المجموعة»' );
	$text( $s, 'lbl_bag', 'تسمية «الحقيبة»' );
	$num( $s, 'avatar', 'حجم الصورة والأيقونة (بكسل، الافتراضي 48)', 24, 120 );
	$num( $s, 'info_label_size', 'حجم التسمية الصغيرة (بكسل، الافتراضي 13)', 9, 24 );
	$num( $s, 'info_value_size', 'حجم القيمة (بكسل، الافتراضي 16)', 11, 34 );
	$num( $s, 'info_pad', 'الحشو العمودي (بكسل، الافتراضي 18)', 0, 60 );

	/* ---- عن المساق ---- */
	$s = $sec( 'about', 'بطاقة «عن المساق»', 5 );
	$check( $s, 'show_about', 'إظهار البطاقة' );
	$text( $s, 'about_title', 'عنوان البطاقة' );
	$num( $s, 'heading_size', 'حجم عناوين البطاقات (بكسل، الافتراضي 20)', 12, 60 );
	$select( $s, 'heading_weight', 'سماكة عناوين البطاقات', $weights );
	$num( $s, 'text_size', 'حجم نص الوصف (بكسل، الافتراضي 17)', 11, 32 );
	$num( $s, 'text_lh', 'ارتفاع السطر (الافتراضي 1.8)', 1, 3, 0.1 );

	/* ---- المنهج ---- */
	$s = $sec( 'curr', 'بطاقة «منهج المساق»', 6 );
	$text( $s, 'curr_title', 'عنوان البطاقة' );
	$num( $s, 'unit_size', 'حجم عنوان الوحدة (بكسل، الافتراضي 17)', 11, 34 );
	$num( $s, 'unit_pad', 'الحشو العمودي لعنوان الوحدة (بكسل، الافتراضي 14)', 0, 40 );
	$num( $s, 'unit_gap', 'المسافة بين الوحدات (بكسل، الافتراضي 10)', 0, 40 );
	$num( $s, 'unit_radius', 'استدارة زوايا الوحدة (بكسل، الافتراضي 10)', 0, 40 );
	$num( $s, 'lesson_size', 'حجم عنوان الدرس (بكسل، الافتراضي 17)', 11, 30 );
	$num( $s, 'lesson_pad', 'الحشو العمودي لصف الدرس (بكسل، الافتراضي 10)', 0, 30 );
	$select( $s, 'lesson_weight', 'سماكة عنوان الدرس', $weights );
	$check( $s, 'show_counts', 'إظهار عدّاد الدروس بجانب كل وحدة' );
	$check( $s, 'show_kind_icons', 'إظهار أيقونة نوع الدرس (فيديو، ملف…)' );
	$check( $s, 'show_ticks', 'إظهار مربعات الإنجاز' );
	$check( $s, 'show_locks', 'إظهار أيقونة القفل' );

	/* ---- الدرس والملحقات ---- */
	$s = $sec( 'viewer', 'صفحة الدرس والملحقات', 7, 'عند فتح درس داخل صفحة المساق، والشهادة والملفات المرفقة تحت المنهج.' );
	$num( $s, 'viewer_title_size', 'حجم عنوان الدرس (بكسل، الافتراضي حسب الشاشة)', 14, 70 );
	$num( $s, 'viewer_pad', 'الحشو داخل بطاقة الدرس (بكسل، الافتراضي 24)', 0, 60 );
	$num( $s, 'viewer_text_size', 'حجم نص محتوى الدرس (بكسل)', 11, 32 );
	$num( $s, 'xinfo_title_size', 'حجم عناوين الملحقات والملفات المرفقة (بكسل، الافتراضي 18)', 12, 40 );
	$num( $s, 'xinfo_pad', 'الحشو داخل بطاقات الملحقات (بكسل، الافتراضي 20)', 0, 60 );
} );

/* ====== CSS المولَّد ====== */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'rw_course' ) ) { return; }
	$css = '';
	$mob = '';
	$px  = function ( $v ) { return rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' ) . 'px'; };
	$r   = function ( $sel, $decl ) use ( &$css ) { if ( $decl !== '' ) { $css .= $sel . '{' . $decl . '}'; } };
	$wt  = array( '400', '500', '700', '800' );

	/* --- التخطيط --- */
	if ( $v = rw_cd_num( 'max', 700, 1800 ) ) { $r( '.rw-course .rw-wrap', '--rw-max:' . $px( $v ) . ';' ); }
	if ( $c = sanitize_hex_color( (string) rw_cd_mod( 'page_bg', '' ) ) ) { $r( 'body.single-rw_course', 'background:' . $c . ';' ); }
	if ( ( $v = rw_cd_num( 'gap', 0, 80 ) ) !== null )      { $r( '.rw-course .rw-cstudy.rw-cs', 'gap:' . $px( $v ) . ';' ); }
	if ( ( $v = rw_cd_num( 'overlap', 0, 160 ) ) !== null ) { $r( '.rw-course .rw-course__body', 'margin-top:-' . $px( $v ) . ';' ); }
	if ( ( $v = rw_cd_num( 'body_pad', 0, 240 ) ) !== null ) { $r( '.rw-course .rw-course__body', 'padding-bottom:' . $px( $v ) . ';' ); }
	$box = '';
	if ( ( $v = rw_cd_num( 'card_radius', 0, 40 ) ) !== null )   { $box .= 'border-radius:' . $px( $v ) . ';'; }
	if ( ( $v = rw_cd_num( 'card_border_w', 0, 8 ) ) !== null )  { $box .= 'border-width:' . $px( $v ) . ';'; }
	$sh = rw_cd_choice( 'card_shadow', array( 'none', 'strong' ) );
	if ( $sh === 'none' )   { $box .= 'box-shadow:none;'; }
	if ( $sh === 'strong' ) { $box .= 'box-shadow:0 8px 28px rgba(0,0,0,.14);'; }
	$r( '.rw-course .rw-box,.rw-course .rw-xinfo', $box );
	if ( ( $v = rw_cd_num( 'card_pad', 0, 60 ) ) !== null ) { $r( '.rw-course .rw-cs-about,.rw-course .rw-cs-curr', 'padding:' . $px( $v ) . ';' ); }
	$split = rw_cd_choice( 'lesson_split', array( '1fr 3fr', '2fr 3fr', '1fr 1fr' ) );
	if ( $split !== '' ) {
		$p = explode( ' ', $split );
		$css .= '@media (min-width:901px){.rw-course .rw-cstudy.rw-cs.has-lesson{grid-template-columns:minmax(0,' . $p[0] . ') minmax(0,' . $p[1] . ');}}';
	}
	if ( ! rw_cd_bool( 'sticky', true ) ) { $r( '.rw-course .rw-cstudy.rw-cs.has-lesson .rw-cs-curr', 'position:static;max-height:none;' ); }

	/* --- الترويسة --- */
	$hp = '';
	if ( ( $v = rw_cd_num( 'hero_pad_top', 0, 240 ) ) !== null )    { $hp .= 'padding-top:' . $px( $v ) . ';'; }
	if ( ( $v = rw_cd_num( 'hero_pad_bottom', 0, 300 ) ) !== null ) { $hp .= 'padding-bottom:' . $px( $v ) . ';'; }
	$r( '.rw-course .rw-chero.rw-chero--slim', $hp );
	if ( ( $v = rw_cd_num( 'hero_pad_m', 0, 200 ) ) !== null ) { $mob .= '.rw-course .rw-chero.rw-chero--slim{padding-top:' . $px( $v ) . ';padding-bottom:' . $px( $v ) . ';}'; }
	if ( ( $v = rw_cd_num( 'hero_gap', 0, 120 ) ) !== null ) { $r( '.rw-course .rw-chero__course', 'gap:' . $px( $v ) . ';' ); }
	if ( ! rw_cd_bool( 'show_bg_img', true ) ) { $r( '.rw-course .rw-chero.rw-chero--img', 'background-image:none;' ); }
	/* قوة لون الترويسة فوق الصورة: تتبع إعداد الصفحة الرئيسية («قوة لون الواجهة فوق الصورة») ما لم يُحدَّد لها قيمة خاصة هنا */
	$ov = rw_cd_num( 'overlay', 0, 100 );
	if ( $ov === null && function_exists( 'rw_home_num' ) ) { $ov = rw_home_num( 'hero_overlay', 0, 100 ); if ( $ov === null ) { $ov = 85; } }
	if ( $ov !== null ) { $r( '.rw-course .rw-chero--img::before', 'opacity:' . round( $ov / 100, 2 ) . ';' ); }
	$al = rw_cd_choice( 'hero_align', array( 'start', 'center', 'end' ) );
	if ( $al !== '' ) {
		$r( '.rw-course .rw-chero__main h1', 'text-align:' . $al . ';' );
		$r( '.rw-course .rw-chero__titlerow', 'justify-content:' . ( $al === 'start' ? 'flex-start' : ( $al === 'end' ? 'flex-end' : 'center' ) ) . ';' );
	}
	if ( $v = rw_cd_num( 'mode_size', 10, 30 ) ) { $r( '.rw-course .rw-cmode', 'font-size:' . $px( $v ) . ';' ); }
	$h1 = '';
	if ( $v = rw_cd_num( 'title_size', 18, 90 ) ) { $h1 .= 'font-size:' . $px( $v ) . ';'; }
	$tw = rw_cd_choice( 'title_weight', $wt );
	if ( $tw !== '' ) { $h1 .= 'font-weight:' . $tw . ';'; }
	$r( '.rw-course .rw-chero h1', $h1 );
	if ( $v = rw_cd_num( 'title_size_m', 16, 60 ) ) { $mob .= '.rw-course .rw-chero h1{font-size:' . $px( $v ) . ';}'; }

	if ( ! rw_cd_bool( 'show_cover', true ) ) {
		$r( '.rw-course .rw-chero__cover', 'display:none;' );
		$r( '.rw-course .rw-chero__course.has-cover', 'grid-template-columns:minmax(0,1fr);' );
	} elseif ( $v = rw_cd_num( 'cover_w', 120, 640 ) ) {
		$css .= '@media (min-width:901px){.rw-course .rw-chero__course.has-cover{grid-template-columns:minmax(min(220px,' . $px( $v ) . '),' . $px( $v ) . ') minmax(0,1fr);}}';
	}
	$cv = '';
	if ( ( $v = rw_cd_num( 'cover_radius', 0, 60 ) ) !== null )   { $cv .= 'border-radius:' . $px( $v ) . ';'; }
	if ( ( $v = rw_cd_num( 'cover_border_w', 0, 20 ) ) !== null ) { $cv .= 'border-width:' . $px( $v ) . ';'; }
	if ( ! rw_cd_bool( 'cover_shadow', true ) ) { $cv .= 'box-shadow:none;'; }
	$r( '.rw-course .rw-chero__cover img', $cv );

	if ( ! rw_cd_bool( 'show_price', true ) )  { $r( '.rw-course .rw-chero .rw-cs-price', 'display:none;' ); }
	if ( $v = rw_cd_num( 'price_size', 12, 70 ) ) { $r( '.rw-course .rw-chero .rw-cs-price', 'font-size:' . $px( $v ) . ';' ); }
	if ( ! rw_cd_bool( 'show_note', true ) )   { $r( '.rw-course .rw-chero .rw-cs-note', 'display:none;' ); }
	if ( ! rw_cd_bool( 'show_share', true ) )  { $r( '.rw-course .rw-chero .rw-share', 'display:none;' ); }
	if ( ! rw_cd_bool( 'show_meta', true ) )   { $r( '.rw-course .rw-chero .rw-cs-meta', 'display:none;' ); }
	if ( ! rw_cd_bool( 'show_unsub', true ) )  { $r( '.rw-course .rw-chero .rw-unsub--card,.rw-course .rw-chero .rw-unsub--cta', 'display:none;' ); }
	$mt = '';
	if ( $v = rw_cd_num( 'meta_size', 10, 26 ) )              { $mt .= 'font-size:' . $px( $v ) . ';'; }
	if ( ( $v = rw_cd_num( 'meta_radius', 0, 40 ) ) !== null ) { $mt .= 'border-radius:' . $px( $v ) . ';'; }
	$r( '.rw-course .rw-chero .rw-cs-meta li', $mt );

	/* --- الأزرار --- */
	$b = '';
	if ( $v = rw_cd_num( 'btn_size', 11, 30 ) ) { $b .= 'font-size:' . $px( $v ) . ';'; }
	$py = rw_cd_num( 'btn_pad_y', 0, 30 );
	$pxx = rw_cd_num( 'btn_pad_x', 0, 80 );
	if ( $py !== null && $pxx !== null ) { $b .= 'padding:' . $px( $py ) . ' ' . $px( $pxx ) . ';'; }
	elseif ( $py !== null )  { $b .= 'padding-top:' . $px( $py ) . ';padding-bottom:' . $px( $py ) . ';'; }
	elseif ( $pxx !== null ) { $b .= 'padding-left:' . $px( $pxx ) . ';padding-right:' . $px( $pxx ) . ';'; }
	if ( ( $v = rw_cd_num( 'btn_radius', 0, 999 ) ) !== null ) { $b .= 'border-radius:' . $px( $v ) . ';'; }
	$bw = rw_cd_choice( 'btn_weight', $wt );
	if ( $bw !== '' ) { $b .= 'font-weight:' . $bw . ';'; }
	$r( '.rw-course .rw-btn,.rw-course .rw-cs-cta .rw-btn', $b );
	if ( $v = rw_cd_num( 'done_size', 11, 30 ) ) { $r( '.rw-course .rw-done', 'font-size:' . $px( $v ) . ';' ); }

	/* --- بطاقة المحاضر --- */
	if ( ! rw_cd_bool( 'show_info', true ) ) { $r( '.rw-course .rw-cs-info', 'display:none;' ); }
	if ( $v = rw_cd_num( 'avatar', 24, 120 ) ) {
		$r( '.rw-course .rw-cs-info .rw-avatar,.rw-course .rw-cs-info .rw-cs-ico', 'width:' . $px( $v ) . ';height:' . $px( $v ) . ';' );
		$r( '.rw-course .rw-cs-info .rw-cs-ico svg', 'width:' . $px( $v * 0.46 ) . ';height:' . $px( $v * 0.46 ) . ';' );
	}
	if ( $v = rw_cd_num( 'info_label_size', 9, 24 ) )  { $r( '.rw-course .rw-cs-info__c small', 'font-size:' . $px( $v ) . ';' ); }
	if ( $v = rw_cd_num( 'info_value_size', 11, 34 ) ) { $r( '.rw-course .rw-cs-info__c b,.rw-course .rw-cs-info__c b a', 'font-size:' . $px( $v ) . ';' ); }
	if ( ( $v = rw_cd_num( 'info_pad', 0, 60 ) ) !== null ) { $r( '.rw-course .rw-cs-info__c', 'padding-top:' . $px( $v ) . ';padding-bottom:' . $px( $v ) . ';' ); }

	/* --- عن المساق + عناوين البطاقات --- */
	if ( ! rw_cd_bool( 'show_about', true ) ) { $r( '.rw-course .rw-cs-about', 'display:none;' ); }
	$hd = '';
	if ( $v = rw_cd_num( 'heading_size', 12, 60 ) ) { $hd .= 'font-size:' . $px( $v ) . ';'; }
	$hw = rw_cd_choice( 'heading_weight', $wt );
	if ( $hw !== '' ) { $hd .= 'font-weight:' . $hw . ';'; }
	$r( '.rw-course .rw-cs-about h2,.rw-course .rw-cs-curr h2', $hd );
	$tx = '';
	if ( $v = rw_cd_num( 'text_size', 11, 32 ) )  { $tx .= 'font-size:' . $px( $v ) . ';'; }
	if ( $v = rw_cd_num( 'text_lh', 1, 3 ) )      { $tx .= 'line-height:' . round( $v, 2 ) . ';'; }
	$r( '.rw-course .rw-cs-about .rw-content', $tx );

	/* --- المنهج --- */
	$us = '';
	if ( $v = rw_cd_num( 'unit_size', 11, 34 ) ) { $us .= 'font-size:' . $px( $v ) . ';'; }
	if ( ( $v = rw_cd_num( 'unit_pad', 0, 40 ) ) !== null ) { $us .= 'padding-top:' . $px( $v ) . ';padding-bottom:' . $px( $v ) . ';'; }
	$r( '.rw-course .rw-cs-curr .rw-sec summary', $us );
	$ub = '';
	if ( ( $v = rw_cd_num( 'unit_gap', 0, 40 ) ) !== null )    { $ub .= 'margin-bottom:' . $px( $v ) . ';'; }
	if ( ( $v = rw_cd_num( 'unit_radius', 0, 40 ) ) !== null ) { $ub .= 'border-radius:' . $px( $v ) . ';'; }
	$r( '.rw-course .rw-cs-curr .rw-sec', $ub );
	$ls = '';
	if ( $v = rw_cd_num( 'lesson_size', 11, 30 ) ) { $ls .= 'font-size:' . $px( $v ) . ';'; }
	if ( ( $v = rw_cd_num( 'lesson_pad', 0, 30 ) ) !== null ) { $ls .= 'padding-top:' . $px( $v ) . ';padding-bottom:' . $px( $v ) . ';'; }
	$lw = rw_cd_choice( 'lesson_weight', $wt );
	if ( $lw !== '' ) { $ls .= 'font-weight:' . $lw . ';'; }
	$r( '.rw-course .rw-cs-curr .rw-lessons a', $ls );
	if ( ! rw_cd_bool( 'show_counts', true ) )     { $r( '.rw-course .rw-cs-curr .rw-sec summary small', 'display:none;' ); }
	if ( ! rw_cd_bool( 'show_kind_icons', true ) ) { $r( '.rw-course .rw-cs-curr .rw-kico', 'display:none;' ); }
	if ( ! rw_cd_bool( 'show_ticks', true ) )      { $r( '.rw-course .rw-cs-curr .rw-tick', 'display:none;' ); }
	if ( ! rw_cd_bool( 'show_locks', true ) )      { $r( '.rw-course .rw-cs-curr .rw-lockic', 'display:none;' ); }

	/* --- الدرس والملحقات --- */
	if ( $v = rw_cd_num( 'viewer_title_size', 14, 70 ) ) { $r( '.rw-course .rw-viewer__title', 'font-size:' . $px( $v ) . ';' ); }
	if ( ( $v = rw_cd_num( 'viewer_pad', 0, 60 ) ) !== null ) { $r( '.rw-course .rw-cs-viewer', 'padding:' . $px( $v ) . ';' ); }
	if ( $v = rw_cd_num( 'viewer_text_size', 11, 32 ) ) { $r( '.rw-course .rw-cs-viewer .rw-content', 'font-size:' . $px( $v ) . ';' ); }
	if ( $v = rw_cd_num( 'xinfo_title_size', 12, 40 ) ) { $r( '.rw-course .rw-xinfo h3,.rw-course .rw-mat-acc>summary', 'font-size:' . $px( $v ) . ';' ); }
	if ( ( $v = rw_cd_num( 'xinfo_pad', 0, 60 ) ) !== null ) { $r( '.rw-course .rw-xinfo', 'padding:' . $px( $v ) . ';' ); }

	if ( $mob !== '' ) { $css .= '@media (max-width:600px){' . $mob . '}'; }
	if ( $css !== '' ) { wp_add_inline_style( 'rewaq-style', $css ); }
}, 40 );

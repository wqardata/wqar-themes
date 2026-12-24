<?php
/**
 * تحكم كامل بالصفحة الرئيسية: المظهر ← تخصيص ← «الصفحة الرئيسية».
 * الواجهة العليا + خمسة أقسام (إظهار، عنوان، ترتيب، صفوف، أعمدة، ألوان، أحجام نصوص) + إعدادات عامة للبطاقات.
 * القيمة الفارغة في أي رقم أو لون = الافتراضي المعتاد للثيم.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** تعريف الأقسام: المفتاح => اسم، نوع (post|term)، عنوان، نص الرابط العلوي، رابط مخصص، نص زر البطاقة، ترتيب */
function rw_home_sections() {
	return array(
		'courses' => array( 'name' => 'المساقات',        'kind' => 'post', 'type' => 'course', 'title' => 'مساقات',           'more' => 'عرض المساقات', 'more_url' => '',                          'card' => 'ادرس الآن',    'order' => 1 ),
		'bags'    => array( 'name' => 'الحقائب التعليمية', 'kind' => 'term', 'type' => 'audience_tax', 'title' => 'حقائب تعليمية', 'more' => 'كل الحقائب', 'more_url' => '',                   'card' => 'عرض الحقيبة',  'order' => 2 ),
		'groups'  => array( 'name' => 'المجموعات', 'kind' => 'term', 'type' => 'group_tax', 'title' => 'المجموعات', 'more' => 'كل المجموعات', 'more_url' => '',                          'card' => 'عرض المجموعة', 'order' => 3 ),
		'quick'   => array( 'name' => 'الدقائق العلمية',  'kind' => 'post', 'type' => 'quick',  'title' => 'دقائق علمية',      'more' => 'عرض الوسائط',  'more_url' => '',                          'card' => 'شاهد الآن',    'order' => 4 ),
		'books'   => array( 'name' => 'الكتب',            'kind' => 'post', 'type' => 'book',   'title' => 'كتب',              'more' => 'عرض المكتبة',  'more_url' => '',                          'card' => 'تصفح الكتاب',  'order' => 5 ),
	);
}

/** طرق عرض عناصر القسم */
function rw_home_orderby_choices() {
	return array( 'newest' => 'الأحدث', 'oldest' => 'الأقدم', 'views' => 'الأكثر مشاهدة', 'random' => 'عشوائي' );
}

/** ترتيب التصنيفات (الحقائب/المجموعات): الأحدث = الأعلى رقمًا، المشاهدات من ميتا _rw_views */
function rw_home_terms( $taxonomy, $count, $orderby, $parent0 = false ) {
	if ( ! taxonomy_exists( $taxonomy ) ) { return array(); }
	$args = array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'id', 'order' => 'DESC' );
	if ( $parent0 ) { $args['parent'] = 0; }
	$terms = get_terms( $args );
	if ( empty( $terms ) || is_wp_error( $terms ) ) { return array(); }
	if ( $orderby === 'oldest' ) {
		$terms = array_reverse( $terms );
	} elseif ( $orderby === 'random' ) {
		shuffle( $terms );
	} elseif ( $orderby === 'views' ) {
		$i = 0; $keyed = array();
		foreach ( $terms as $tm ) { $keyed[] = array( (int) get_term_meta( $tm->term_id, '_rw_views', true ), $i++, $tm ); }
		usort( $keyed, function ( $a, $b ) { return $a[0] === $b[0] ? $a[1] - $b[1] : $b[0] - $a[0]; } );
		$terms = array_map( function ( $r ) { return $r[2]; }, $keyed );
	}
	return array_slice( $terms, 0, max( 1, (int) $count ) );
}

function rw_home_mod( $key, $default = '' ) {
	$v = get_theme_mod( 'rwh_' . $key, $default );
	return $v === null ? $default : $v;
}
function rw_home_num( $key, $min, $max ) {
	$v = rw_home_mod( $key, '' );
	if ( $v === '' || ! is_numeric( $v ) ) { return null; }
	return max( $min, min( $max, (float) $v ) );
}
function rw_home_color( $key ) {
	$c = sanitize_hex_color( (string) rw_home_mod( $key, '' ) );
	return $c ? $c : '';
}

/* ====== واجهة التخصيص ====== */
add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'rw_home', array( 'title' => 'الصفحة الرئيسية (تحكم كامل)', 'priority' => 38, 'description' => 'اترك الأرقام والألوان فارغة لتبقى القيمة الافتراضية للثيم. افتح الصفحة الرئيسية في المعاينة لترى التغيير.' ) );
	$san_bool = function ( $v ) { return (bool) $v; };
	$san_num  = function ( $v ) { return ( $v === '' || $v === null ) ? '' : ( is_numeric( $v ) ? $v + 0 : '' ); };
	$add = function ( $section, $id, $def, $san, $args ) use ( $wp ) {
		$wp->add_setting( 'rwh_' . $id, array( 'default' => $def, 'sanitize_callback' => $san ) );
		$wp->add_control( 'rwh_' . $id, array_merge( array( 'section' => $section ), $args ) );
	};
	$num = function ( $label, $min, $max, $step = 1 ) { return array( 'type' => 'number', 'label' => $label, 'input_attrs' => array( 'min' => $min, 'max' => $max, 'step' => $step, 'placeholder' => 'افتراضي' ) ); };
	$color = function ( $section, $id, $label ) use ( $wp ) {
		$wp->add_setting( 'rwh_' . $id, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp->add_control( new WP_Customize_Color_Control( $wp, 'rwh_' . $id, array( 'label' => $label . ' (فارغ = افتراضي)', 'section' => $section ) ) );
	};

	/* ---- الواجهة العليا ---- */
	$s = 'rw_home_hero';
	$wp->add_section( $s, array( 'title' => 'الواجهة العليا', 'panel' => 'rw_home', 'priority' => 1 ) );
	$add( $s, 'hero_show', true, $san_bool, array( 'type' => 'checkbox', 'label' => 'إظهار الواجهة العليا' ) );
	/* شعار الواجهة */
	$wp->add_setting( 'rwh_hero_logo', array( 'default' => '', 'sanitize_callback' => 'absint' ) );
	$wp->add_control( new WP_Customize_Media_Control( $wp, 'rwh_hero_logo', array( 'label' => 'شعار الصفحة الرئيسية (اختياري)', 'description' => 'يظهر أعلى عنوان الواجهة. اتركه فارغًا لإخفائه.', 'section' => $s, 'mime_type' => 'image' ) ) );
	$add( $s, 'hero_logo_w', '', $san_num, $num( 'عرض الشعار (بكسل، الافتراضي 160)', 40, 600 ) );
	$add( $s, 'hero_logo_gap', '', $san_num, $num( 'المسافة تحت الشعار (بكسل، الافتراضي 18)', 0, 120 ) );
	$add( $s, 'hero_title', 'رواق العلم لتيسير العلوم الشرعية', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'العنوان' ) );
	$add( $s, 'hero_sub', 'مساقات وحقائب ومقاطع قصيرة وكتب تعينك على طلب العلم خطوة بخطوة.', 'sanitize_textarea_field', array( 'type' => 'textarea', 'label' => 'النص التعريفي' ) );
	$add( $s, 'hero_btn_show', true, $san_bool, array( 'type' => 'checkbox', 'label' => 'إظهار الزر' ) );
	$add( $s, 'hero_btn_text', 'مساعد التعلم', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'نص الزر' ) );
	$add( $s, 'hero_btn_url', '/msa3dt3lm/', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'رابط الزر (مسار مثل /page/ أو رابط كامل)' ) );
	$add( $s, 'hero_btn2_show', true, $san_bool, array( 'type' => 'checkbox', 'label' => 'إظهار الزر الثاني (الأبيض)' ) );
	$add( $s, 'hero_btn2_text', 'تصفّح المساقات', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'نص الزر الثاني' ) );
	$add( $s, 'hero_btn2_url', '', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'رابط الزر الثاني (مسار مثل /page/ أو رابط كامل؛ فارغ = صفحة المساقات)' ) );
	$add( $s, 'hero_align', 'center', function ( $v ) { return in_array( $v, array( 'center', 'start', 'end' ), true ) ? $v : 'center'; }, array( 'type' => 'select', 'label' => 'محاذاة النص', 'choices' => array( 'center' => 'وسط', 'start' => 'يمين', 'end' => 'يسار' ) ) );
	$add( $s, 'hero_title_size', '', $san_num, $num( 'حجم العنوان (بكسل، الافتراضي 37)', 18, 90 ) );
	$add( $s, 'hero_sub_size', '', $san_num, $num( 'حجم النص التعريفي (بكسل، الافتراضي 16)', 12, 40 ) );
	$add( $s, 'hero_pad', '', $san_num, $num( 'الحشو العلوي والسفلي (بكسل، الافتراضي 72)', 0, 300 ) );
	$wp->add_setting( 'rwh_hero_img', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp->add_control( new WP_Customize_Image_Control( $wp, 'rwh_hero_img', array( 'label' => 'صورة خلفية للواجهة (اختياري)', 'section' => $s ) ) );
	$add( $s, 'hero_overlay', '', $san_num, $num( 'قوة لون الواجهة فوق الصورة (0–100، الافتراضي 85)', 0, 100 ) );
	$color( $s, 'hero_bg', 'خلفية الواجهة' );
	$color( $s, 'hero_text', 'لون العنوان' );
	$color( $s, 'hero_lead', 'لون النص التعريفي' );
	$color( $s, 'hero_border', 'لون الخط أسفل الواجهة' );
	$color( $s, 'hero_btn2_bg', 'خلفية الزر الثاني (الافتراضي أبيض)' );
	$color( $s, 'hero_btn2_text_c', 'لون نص الزر الثاني' );

	/* ---- عام: الأقسام والبطاقات ---- */
	$s = 'rw_home_general';
	$wp->add_section( $s, array( 'title' => 'عام: الأقسام والبطاقات', 'panel' => 'rw_home', 'priority' => 2 ) );
	$add( $s, 'max', '', $san_num, $num( 'أقصى عرض للمحتوى (بكسل)', 700, 1800, 10 ) );
	$add( $s, 'sec_pad', '', $san_num, $num( 'المسافة فوق كل قسم (بكسل، الافتراضي 52)', 0, 200 ) );
	$add( $s, 'sec_title_size', '', $san_num, $num( 'حجم عنوان القسم (بكسل، الافتراضي 26)', 14, 70 ) );
	$add( $s, 'sec_link_size', '', $san_num, $num( 'حجم رابط «عرض الكل» (بكسل، الافتراضي 16)', 10, 30 ) );
	$add( $s, 'sec_link_text', '', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'نص رابط «عرض الكل» في كل الأقسام (فارغ = نص كل قسم على حدة)' ) );
	$add( $s, 'gap', '', $san_num, $num( 'المسافة بين البطاقات (بكسل، الافتراضي 22)', 0, 80 ) );
	$add( $s, 'cols_tablet', 2, function ( $v ) { return max( 1, min( 4, (int) $v ) ); }, $num( 'أعمدة التابلت (الافتراضي 2)', 1, 4 ) );
	$add( $s, 'cols_mobile', 1, function ( $v ) { return max( 1, min( 3, (int) $v ) ); }, $num( 'أعمدة الجوال (الافتراضي 1)', 1, 3 ) );
	$add( $s, 'card_title_size', '', $san_num, $num( 'حجم عنوان البطاقة (بكسل، الافتراضي 17)', 12, 40 ) );
	$add( $s, 'card_radius', '', $san_num, $num( 'استدارة زوايا البطاقة (بكسل)', 0, 40 ) );
	$add( $s, 'card_img_ratio', 'default', function ( $v ) { return in_array( $v, array( 'default', '1/1', '4/3', '16/10', '16/9' ), true ) ? $v : 'default'; }, array( 'type' => 'select', 'label' => 'نسبة صورة البطاقة', 'choices' => array( 'default' => 'افتراضي (16/10)', '1/1' => 'مربعة', '4/3' => '4/3', '16/10' => '16/10', '16/9' => '16/9' ) ) );
	$color( $s, 'sec_link_color', 'لون رابط «عرض الكل» في كل الأقسام (لون القسم نفسه يتقدّم عليه)' );
	$color( $s, 'page_bg', 'خلفية الصفحة الرئيسية' );
	$color( $s, 'card_bg', 'خلفية البطاقة' );
	$color( $s, 'card_title', 'لون عنوان البطاقة' );
	$color( $s, 'card_border', 'إطار البطاقة' );

	/* ---- كل قسم ---- */
	$pr = 3;
	foreach ( rw_home_sections() as $k => $d ) {
		$s = 'rw_home_' . $k;
		$wp->add_section( $s, array( 'title' => 'قسم: ' . $d['name'], 'panel' => 'rw_home', 'priority' => $pr++ ) );
		$add( $s, $k . '_show', true, $san_bool, array( 'type' => 'checkbox', 'label' => 'إظهار القسم' ) );
		$add( $s, $k . '_order', $d['order'], function ( $v ) { return max( 1, min( 20, (int) $v ) ); }, $num( 'الترتيب في الصفحة (1 = الأول)', 1, 20 ) );
		$add( $s, $k . '_title', $d['title'], 'sanitize_text_field', array( 'type' => 'text', 'label' => 'العنوان' ) );
		$add( $s, $k . '_more', $d['more'], 'sanitize_text_field', array( 'type' => 'text', 'label' => 'نص الرابط جانب العنوان (فارغ = بدون رابط)' ) );
		$add( $s, $k . '_more_url', $d['more_url'], 'sanitize_text_field', array( 'type' => 'text', 'label' => 'رابط مخصص (فارغ = أرشيف القسم)' ) );
		$add( $s, $k . '_card', $d['card'], 'sanitize_text_field', array( 'type' => 'text', 'label' => 'نص زر البطاقة' ) );
		$add( $s, $k . '_orderby', 'newest', function ( $v ) { return array_key_exists( $v, rw_home_orderby_choices() ) ? $v : 'newest'; }, array( 'type' => 'select', 'label' => 'طريقة العرض', 'choices' => rw_home_orderby_choices() ) );
		$add( $s, $k . '_rows', 1, function ( $v ) { return max( 1, min( 10, (int) $v ) ); }, $num( 'عدد الصفوف', 1, 10 ) );
		$add( $s, $k . '_cols', 4, function ( $v ) { return max( 1, min( 6, (int) $v ) ); }, $num( 'عدد الأعمدة على الحاسوب', 1, 6 ) );
		$add( $s, $k . '_title_size', '', $san_num, $num( 'حجم عنوان هذا القسم (بكسل، فارغ = العام)', 14, 70 ) );
		$color( $s, $k . '_bg', 'خلفية القسم' );
		$wp->add_setting( 'rwh_' . $k . '_bg_img', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
		$wp->add_control( new WP_Customize_Image_Control( $wp, 'rwh_' . $k . '_bg_img', array( 'label' => 'صورة خلفية للقسم (اختياري)', 'section' => $s ) ) );
		$add( $s, $k . '_bg_overlay', '', $san_num, $num( 'قوة لون الخلفية فوق الصورة (0–100، الافتراضي 0)', 0, 100 ) );
		$add( $s, $k . '_bg_fixed', false, $san_bool, array( 'type' => 'checkbox', 'label' => 'تثبيت الصورة عند التمرير (تأثير بارالاكس)' ) );
		$color( $s, $k . '_title_color', 'لون العنوان' );
		$color( $s, $k . '_link_color', 'لون الرابط' );
	}
} );

/* ====== CSS المولَّد ====== */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) { return; }
	$css = '';
	$px  = function ( $v ) { return rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' ) . 'px'; };

	/* الواجهة */
	$h = '';
	if ( $v = rw_home_num( 'hero_pad', 0, 300 ) )   { $h .= 'padding-block:' . $px( $v ) . ';'; }
	if ( rw_home_num( 'hero_pad', 0, 300 ) === 0.0 ) { $h .= 'padding-block:0;'; }
	if ( $c = rw_home_color( 'hero_text' ) )   { $h .= 'color:' . $c . ';'; }
	if ( $c = rw_home_color( 'hero_border' ) ) { $h .= 'border-bottom-color:' . $c . ';'; }
	$al = rw_home_mod( 'hero_align', 'center' );
	if ( $al !== 'center' ) { $h .= 'text-align:' . ( $al === 'start' ? 'right' : 'left' ) . ';'; }
	$bg = rw_home_color( 'hero_bg' );
	$img = esc_url( (string) rw_home_mod( 'hero_img', '' ) );
	$base = $bg ? $bg : 'var(--rw-hero-bg)';
	if ( $img !== '' ) {
		$ov = rw_home_num( 'hero_overlay', 0, 100 );
		$ov = ( $ov === null ? 85 : $ov ) / 100;
		$h .= 'background:linear-gradient(' . 'color-mix(in srgb,' . $base . ' ' . round( $ov * 100 ) . '%,transparent),color-mix(in srgb,' . $base . ' ' . round( $ov * 100 ) . '%,transparent)),url("' . $img . '") center/cover no-repeat;';
	} elseif ( $bg ) {
		$h .= 'background:' . $bg . ';';
	}
	if ( $h !== '' ) { $css .= '.rw-hero--home{' . $h . '}'; }
	if ( $v = rw_home_num( 'hero_title_size', 18, 90 ) ) { $css .= '.rw-hero--home h1{font-size:' . $px( $v ) . ';}'; }
	if ( $v = rw_home_num( 'hero_sub_size', 12, 40 ) )   { $css .= '.rw-hero--home p{font-size:' . $px( $v ) . ';}'; }
	if ( $al !== 'center' ) { $css .= '.rw-hero--home p{margin-inline:0;max-width:none;}'; }
	if ( $v = rw_home_num( 'hero_logo_w', 40, 600 ) ) { $css .= '.rw-hero--home .rw-hero__logo img{width:' . $px( $v ) . ';}'; }
	if ( ( $v = rw_home_num( 'hero_logo_gap', 0, 120 ) ) !== null ) { $css .= '.rw-hero--home .rw-hero__logo{margin-bottom:' . $px( $v ) . ';}'; }
	if ( $al !== 'center' ) { $css .= '.rw-hero--home .rw-hero__logo{margin-inline:0;}'; }
	if ( $al !== 'center' ) { $css .= '.rw-hero--home .rw-hero__btns{margin-inline:' . ( $al === 'start' ? '0 auto' : 'auto 0' ) . ';}'; }
	if ( $c = rw_home_color( 'hero_btn2_bg' ) )     { $css .= '.rw-hero--home .rw-btn--white{background:' . $c . ';border-color:' . $c . ';}'; }
	if ( $c = rw_home_color( 'hero_btn2_text_c' ) ) { $css .= '.rw-hero--home .rw-btn--white{color:' . $c . ';}'; }
	if ( $c = rw_home_color( 'hero_text' ) ) { $css .= '.rw-hero--home h1{color:' . $c . ';}'; }
	if ( $c = rw_home_color( 'hero_lead' ) ) { $css .= '.rw-hero--home p{color:' . $c . ';}'; }

	/* عام */
	if ( $v = rw_home_num( 'max', 700, 1800 ) )   { $css .= '.rw-home .rw-wrap,.rw-hero--home .rw-wrap{--rw-max:' . $px( $v ) . ';}'; }
	if ( $c = rw_home_color( 'page_bg' ) )        { $css .= 'body.home,.rw-home{background:' . $c . ';}'; }
	if ( ( $v = rw_home_num( 'sec_pad', 0, 200 ) ) !== null ) { $css .= '.rw-home .rw-section{padding-top:' . $px( $v ) . ';}'; }
	if ( $v = rw_home_num( 'sec_title_size', 14, 70 ) ) { $css .= '.rw-home .rw-section__head h2{font-size:' . $px( $v ) . ';}'; }
	if ( $v = rw_home_num( 'sec_link_size', 10, 30 ) )  { $css .= '.rw-home .rw-section__head a{font-size:' . $px( $v ) . ';}'; }
	if ( $c = rw_home_color( 'sec_link_color' ) ) { $css .= '.rw-home .rw-section__head a{color:' . $c . ';}'; }
	if ( ( $v = rw_home_num( 'gap', 0, 80 ) ) !== null ) { $css .= '.rw-home .rw-grid{gap:' . $px( $v ) . ';--rw-gap:' . $px( $v ) . ';}'; }
	if ( $v = rw_home_num( 'card_title_size', 12, 40 ) ) { $css .= '.rw-home .rw-card__title{font-size:' . $px( $v ) . ';}'; }
	if ( ( $v = rw_home_num( 'card_radius', 0, 40 ) ) !== null ) { $css .= '.rw-home .rw-card{border-radius:' . $px( $v ) . ';}'; }
	$ratio = rw_home_mod( 'card_img_ratio', 'default' );
	if ( $ratio !== 'default' && in_array( $ratio, array( '1/1', '4/3', '16/10', '16/9' ), true ) ) { $css .= '.rw-home .rw-card__img{aspect-ratio:' . $ratio . ';}'; }
	if ( $c = rw_home_color( 'card_bg' ) )     { $css .= '.rw-home .rw-card{background:' . $c . ';}'; }
	if ( $c = rw_home_color( 'card_border' ) ) { $css .= '.rw-home .rw-card{border-color:' . $c . ';}'; }
	if ( $c = rw_home_color( 'card_title' ) )  { $css .= '.rw-home .rw-card__title a{color:' . $c . ';}'; }

	/* الأقسام */
	$ct = max( 1, min( 4, (int) rw_home_mod( 'cols_tablet', 2 ) ) );
	$cm = max( 1, min( 3, (int) rw_home_mod( 'cols_mobile', 1 ) ) );
	$tab = ''; $mob = '';
	foreach ( rw_home_sections() as $k => $d ) {
		$sel = '.rw-home .rw-sec--' . $k;
		$cols = max( 1, min( 6, (int) rw_home_mod( $k . '_cols', 4 ) ) );
		$css .= $sel . ' .rw-grid{grid-template-columns:repeat(' . $cols . ',minmax(0,1fr));}';
		/* التابلت والهاتف: صف واحد قابل للسحب؛ --rw-n = عدد البطاقات الظاهرة قبل السحب */
		$tab .= $sel . ' .rw-grid{--rw-n:' . min( $ct, $cols ) . ';}';
		$mob .= $sel . ' .rw-grid{--rw-n:' . min( $cm, $cols ) . ';}';
		$bgc = rw_home_color( $k . '_bg' );
		$bgi = esc_url( (string) rw_home_mod( $k . '_bg_img', '' ) );
		if ( $bgi !== '' ) {
			/* صورة خلفية؛ وطبقة من لون القسم (أو لون الصفحة) فوقها بالقوة المختارة لتبقى النصوص مقروءة */
			$ov   = rw_home_num( $k . '_bg_overlay', 0, 100 );
			$ov   = $ov === null ? 0 : (int) round( $ov );
			$base = $bgc ? $bgc : 'var(--rw-bg)';
			$bgd  = ( $ov > 0 ? 'linear-gradient(color-mix(in srgb,' . $base . ' ' . $ov . '%,transparent),color-mix(in srgb,' . $base . ' ' . $ov . '%,transparent)),' : '' ) . 'url("' . $bgi . '") center/cover no-repeat' . ( rw_home_mod( $k . '_bg_fixed', false ) ? ' fixed' : '' );
			$css .= $sel . '{background:' . $bgd . ( $bgc ? ' ' . $bgc : '' ) . ';padding-bottom:36px;margin-top:0;}'; /* اللون الصلب يُكتب في آخر طبقة */
			if ( rw_home_mod( $k . '_bg_fixed', false ) ) { $css .= '@media (max-width:980px){' . $sel . '{background-attachment:scroll;}}'; }
		} elseif ( $bgc ) { $css .= $sel . '{background:' . $bgc . ';padding-bottom:36px;margin-top:0;}'; }
		if ( $c = rw_home_color( $k . '_title_color' ) ) { $css .= $sel . ' .rw-section__head h2{color:' . $c . ';}'; }
		if ( $c = rw_home_color( $k . '_link_color' ) )  { $css .= $sel . ' .rw-section__head a{color:' . $c . ';}'; }
		if ( $v = rw_home_num( $k . '_title_size', 14, 70 ) ) { $css .= $sel . ' .rw-section__head h2{font-size:' . $px( $v ) . ';}'; }
	}
	$css .= '@media (max-width:980px){' . $tab . '}@media (max-width:720px){' . $mob . '}';
	wp_add_inline_style( 'rewaq-style', $css );
}, 40 );

/* ====== عرض الأقسام ====== */
function rw_home_url( $u, $fallback = '' ) {
	$u = trim( (string) $u );
	if ( $u === '' ) { return $fallback; }
	if ( $u[0] === '/' ) { return home_url( $u ); }
	return esc_url_raw( $u );
}

/** مواقع المالك نفسها: wqargroup.com وما تحته */
function rw_is_sibling_host( $h ) {
	return (bool) preg_match( '/(^|\.)wqargroup\.com$/i', (string) $h );
}

/** سمات زر الواجهة: الرابط الخارجي (نطاق مختلف) يُفتح في نافذة منبثقة؛ الداخلي ومواقع المالك في الشاشة نفسها */
function rw_home_btn_attrs( $url, $standalone = false ) {
	$h = wp_parse_url( (string) $url, PHP_URL_HOST );
	$s = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( $h && $s && ! rw_is_sibling_host( $h ) && strtolower( $h ) !== strtolower( $s ) && preg_match( '#^https?://#i', (string) $url ) ) {
		return ( $standalone ? ' data-rw-window="1"' : ' data-rw-popup="1"' ) . ' target="_blank" rel="noopener noreferrer"';
	}
	return '';
}

/** أيقونة عنوان كل قسم في الرئيسية */
function rw_home_title_icon( $k ) {
	$map = array( 'courses' => 'rw_cap_icon', 'bags' => 'rw_bag_title_icon', 'groups' => 'rw_group_title_icon', 'quick' => 'rw_video_title_icon', 'books' => 'rw_book_title_icon' );
	return ( isset( $map[ $k ] ) && function_exists( $map[ $k ] ) ) ? call_user_func( $map[ $k ] ) : '';
}

function rw_home_render_section( $k, $d ) {
	$t     = rw_types();
	$type  = isset( $t[ $d['type'] ] ) ? $t[ $d['type'] ] : '';
	if ( $k === 'books' ) { $type = 'rw_book'; } /* الكتب دائمًا من نوع rw_book مهما كان فلتر rw_types */
	if ( $type === '' ) { return; }
	$rows  = max( 1, min( 10, (int) rw_home_mod( $k . '_rows', 1 ) ) );
	$cols  = max( 1, min( 6, (int) rw_home_mod( $k . '_cols', 4 ) ) );
	$count = $rows * $cols;
	$title = (string) rw_home_mod( $k . '_title', $d['title'] );
	$more  = (string) rw_home_mod( $k . '_more', $d['more'] );
	$all   = trim( (string) rw_home_mod( 'sec_link_text', '' ) ); /* نص موحّد لكل الأقسام؛ القسم الذي نصه فارغ يبقى بلا رابط */
	if ( $all !== '' && $more !== '' ) { $more = $all; }
	$card  = (string) rw_home_mod( $k . '_card', $d['card'] );
	$murl  = rw_home_url( rw_home_mod( $k . '_more_url', $d['more_url'] ) );
	$ob    = (string) rw_home_mod( $k . '_orderby', 'newest' );
	if ( ! array_key_exists( $ob, rw_home_orderby_choices() ) ) { $ob = 'newest'; }

	echo '<section class="rw-section rw-sec--' . esc_attr( $k ) . '"><div class="rw-wrap">';
	echo '<div class="rw-section__head">' . ( $title !== '' ? '<h2>' . rw_home_title_icon( $k ) . '<span>' . esc_html( $title ) . '</span></h2>' : '<span></span>' );

	if ( $d['kind'] === 'post' ) {
		$q = rw_query( $type, $count, $ob );
		if ( $q && $more !== '' ) { echo '<a href="' . esc_url( $murl !== '' ? $murl : rw_archive_url( $type ) ) . '">' . esc_html( $more ) . '</a>'; }
		echo '</div>';
		if ( $q && $q->have_posts() ) {
			echo '<div class="rw-grid">';
			while ( $q->have_posts() ) {
				$q->the_post();
				if ( $type === 'rw_video' ) { get_template_part( 'template-parts/video-card' ); }
				elseif ( $type === 'rw_book' ) { get_template_part( 'template-parts/book-card', null, array( 'label' => $card ) ); } /* الكتب: غلاف + المؤلف + عدد الصفحات كما في المكتبة */
				else { get_template_part( 'template-parts/card', null, array( 'label' => $card ) ); }
			}
			echo '</div>';
			wp_reset_postdata();
		} else {
			echo '<p class="rw-empty">لا يوجد محتوى في هذا القسم بعد.</p>';
		}
	} else {
		if ( $murl === '' && $k === 'bags' && function_exists( 'rw_bags_url' ) ) { $murl = rw_bags_url(); }
		if ( $murl === '' && $k === 'groups' && function_exists( 'rw_groups_url' ) ) { $murl = rw_groups_url(); }
		if ( $more !== '' && $murl !== '' ) { echo '<a href="' . esc_url( $murl ) . '">' . esc_html( $more ) . '</a>'; }
		echo '</div>';
		$terms = rw_home_terms( $type, $count, $ob, $type === 'rw_bag' ); /* الحقائب الرئيسية فقط؛ مستوياتها الفرعية داخل صفحة كل حقيبة */
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			echo '<div class="rw-grid">';
			foreach ( $terms as $tm ) {
				$link   = get_term_link( $tm );
				$img_id = (int) get_term_meta( $tm->term_id, 'thumbnail_id', true );
				echo '<article class="rw-card rw-card--whole">';
				echo $img_id ? wp_get_attachment_image( $img_id, 'medium_large', false, array( 'class' => 'rw-card__img', 'loading' => 'lazy' ) ) : '<div class="rw-card__img"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<div class="rw-card__body"><h3 class="rw-card__title"><a href="' . esc_url( $link ) . '">' . esc_html( $tm->name ) . '</a></h3>';
				if ( ! function_exists( 'rw_cb_visible' ) || rw_cb_visible() ) { echo '<a class="rw-btn rw-btn--line rw-card__btn" href="' . esc_url( $link ) . '">' . esc_html( $card ) . '</a>'; }
				echo '</div></article>';
			}
			echo '</div>';
		} else {
			echo '<p class="rw-empty">لا يوجد محتوى في هذا القسم بعد.</p>';
		}
	}
	echo '</div></section>';
}

function rw_home_render() {
	if ( rw_home_mod( 'hero_show', true ) ) {
		$title = (string) rw_home_mod( 'hero_title', 'رواق العلم لتيسير العلوم الشرعية' );
		$sub   = (string) rw_home_mod( 'hero_sub', 'مساقات وحقائب ومقاطع قصيرة وكتب تعينك على طلب العلم خطوة بخطوة.' );
		$bt    = (string) rw_home_mod( 'hero_btn_text', 'مساعد التعلم' );
		$bu    = rw_home_url( rw_home_mod( 'hero_btn_url', '/msa3dt3lm/' ), home_url( '/' ) );
		echo '<section class="rw-hero rw-hero--home"><div class="rw-wrap">';
		$logo_id = (int) rw_home_mod( 'hero_logo', 0 );
		if ( $logo_id && wp_attachment_is_image( $logo_id ) ) {
			echo '<div class="rw-hero__logo">' . wp_get_attachment_image( $logo_id, 'full', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $title !== '' ) { echo '<h1>' . esc_html( $title ) . '</h1>'; }
		if ( $sub !== '' ) { echo '<p>' . esc_html( $sub ) . '</p>'; }
		$b2t = (string) rw_home_mod( 'hero_btn2_text', 'تصفّح المساقات' );
		$b2u = rw_home_url( rw_home_mod( 'hero_btn2_url', '' ), (string) ( get_post_type_archive_link( 'rw_course' ) ?: home_url( '/' ) ) );
		$b1  = rw_home_mod( 'hero_btn_show', true ) && $bt !== '';
		$b2  = rw_home_mod( 'hero_btn2_show', true ) && $b2t !== '';
		if ( $b1 || $b2 ) {
			echo '<div class="rw-hero__btns">';
			if ( $b1 ) {
				$wz = function_exists( 'rw_welcome_on' ) && rw_welcome_on(); /* مسار الترحيب: يفتح النافذة، والرابط يبقى احتياطًا إن تعطّل السكربت */
				echo '<a class="rw-btn" href="' . esc_url( $bu ) . '"' . ( $wz ? ' data-rw-wizard="1" aria-haspopup="dialog"' : rw_home_btn_attrs( $bu ) ) . '>' . esc_html( $wz ? rw_welcome_hero_label() : $bt ) . '</a>';
			}
			if ( $b2 ) { echo '<a class="rw-btn rw-btn--white" href="' . esc_url( $b2u ) . '"' . rw_home_btn_attrs( $b2u, true ) . '>' . esc_html( $b2t ) . '</a>'; }
			echo '</div>';
		}
		echo '</div></section>';
	}
	$list = array(); $i = 0;
	foreach ( rw_home_sections() as $k => $d ) {
		if ( ! rw_home_mod( $k . '_show', true ) ) { continue; }
		$list[] = array( (int) rw_home_mod( $k . '_order', $d['order'] ), $i++, $k, $d );
	}
	usort( $list, function ( $a, $b ) { return $a[0] === $b[0] ? $a[1] - $b[1] : $a[0] - $b[0]; } );
	echo '<div class="rw-home">';
	foreach ( $list as $it ) { rw_home_render_section( $it[2], $it[3] ); }
	echo '</div>';
}

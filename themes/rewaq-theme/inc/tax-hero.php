<?php
/**
 * ترويسة صفحات الحقائب والمجموعات: المظهر ← تخصيص ← «ترويسة الحقائب والمجموعات».
 * كل قيمة اختيارية؛ ما يُترك على الافتراضي لا يُطبع في CSS.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_lh_defaults() {
	return array(
		'lh_from'      => '',     /* لون بداية التدرّج (فارغ = ذهبي القالب مُغمَّق) */
		'lh_to'        => '',     /* لون نهاية التدرّج (فارغ = اللون الأساسي) */
		'lh_angle'     => 135,
		'lh_text'      => '#ffffff',
		'lh_radius'    => 14,
		'lh_pad'       => 48,
		'lh_title_size' => 0,     /* 0 = تلقائي */
		'lh_title_size_m' => 0,   /* حجم العنوان على الجوال، 0 = كالحاسوب */
		'lh_title_w'    => 800,
		'lh_title_lh'   => 0,     /* ارتفاع سطر العنوان ×100، 0 = تلقائي (135) */
		'lh_desc_size'  => 0,     /* حجم الوصف التعريفي، 0 = تلقائي */
		'lh_desc_size_m' => 0,
		'lh_sub_size'   => 0,     /* حجم سطر العدد/السطر التعريفي */
		'lh_sub_size_m' => 0,
		'lh_crumb_size' => 0,     /* حجم مسار التنقل */
		'lh_text_lh'    => 0,     /* ارتفاع سطر النصوص ×100، 0 = تلقائي */
		'lh_gap'        => 10,    /* المسافة بين العنوان والنص (px) */
		'lh_show_count' => 1,
		'lh_count_size' => 0,
		'lh_cover_bg'  => 0,      /* صورة غلاف التصنيف كخلفية فوق التدرّج */
		'lh_courses_title' => 'المساقات',
		'lh_courses_sub'   => '',
		'lh_videos_title'  => 'دقائق علمية',
		'lh_videos_sub'    => '',
		'lh_books_title'   => 'الكتب',
		'lh_books_sub'     => 'مكتبة من الكتب والمراجع تعينك على طلب العلم، حمّلها أو اقرأها مباشرة.',
	);
}

function rw_lh( $key ) {
	$d = rw_lh_defaults();
	return get_theme_mod( $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

/** أيقونة القبعة الدراسية (بلون النص الحالي) */
function rw_cap_icon( $class = 'rw-ticon' ) {
	return '<svg class="' . esc_attr( $class ) . ' rw-ticon--cap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>';
}

/** أيقونة كتاب بجانب عنوان صفحة الكتب (بلون النص الحالي) */
function rw_book_title_icon( $class = 'rw-ticon' ) {
	return '<svg class="' . esc_attr( $class ) . ' rw-ticon--book" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>';
}

/** أيقونة حقيبة بجانب عنوان «حقائب تعليمية» (بلون النص الحالي) */
function rw_bag_title_icon( $class = 'rw-ticon' ) {
	return '<svg class="' . esc_attr( $class ) . ' rw-ticon--bag" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/></svg>';
}

/** أيقونة مجموعات (طبقات) بجانب عنوان «المجموعات» (بلون النص الحالي) */
function rw_group_title_icon( $class = 'rw-ticon' ) {
	return '<svg class="' . esc_attr( $class ) . ' rw-ticon--group" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg>';
}

/** أيقونة فيديو بجانب عنوان «دقائق علمية» (بلون النص الحالي) */
function rw_video_title_icon( $class = 'rw-ticon' ) {
	return '<svg class="' . esc_attr( $class ) . ' rw-ticon--video" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="20" height="14" x="2" y="5" rx="3"/><path d="m10 9.5 5 2.5-5 2.5z" fill="currentColor"/></svg>';
}

/** عدّاد الترويسة: رقم بارز مع الكلمة (مفرد/مثنى/جمع). $f = array( للواحد، للاثنين، من 3 إلى 10، لأكثر ). يعيد '' إن لم يوجد عدد أو أُخفي العدّاد */
function rw_lh_count_html( $n, $f, $suffix = '' ) {
	$n = (int) $n;
	if ( $n <= 0 || ! rw_lh( 'lh_show_count' ) ) { return ''; }
	$w = $n === 1 ? $f[0] : ( $n === 2 ? $f[1] : ( $n <= 10 ? $f[2] : $f[3] ) );
	return '<span class="rw-lhero__count"><b>' . esc_html( number_format_i18n( $n ) ) . '</b><span class="rw-lhero__w">' . esc_html( trim( $w . ' ' . $suffix ) ) . '</span></span>';
}

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'rw_taxhero', array( 'title' => 'ترويسة الحقائب والمجموعات', 'priority' => 32 ) );
	$d = rw_lh_defaults();
	$add = function ( $key, $label, $type, $san, $extra = array() ) use ( $wp_customize, $d ) {
		$wp_customize->add_setting( $key, array( 'default' => $d[ $key ], 'sanitize_callback' => $san ) );
		if ( $type === 'color' ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $key, array( 'label' => $label, 'section' => 'rw_taxhero' ) ) );
		} else {
			$wp_customize->add_control( $key, array_merge( array( 'label' => $label, 'section' => 'rw_taxhero', 'type' => $type ), $extra ) );
		}
	};
	$int = function ( $min, $max ) { return function ( $v ) use ( $min, $max ) { return max( $min, min( $max, (int) $v ) ); }; };
	$bool = function ( $v ) { return $v ? 1 : 0; };
	$col  = function ( $v ) { $c = sanitize_hex_color( $v ); return $c ? $c : ''; };

	$add( 'lh_from',   'لون بداية التدرّج (اتركه فارغًا للافتراضي)', 'color', $col );
	$add( 'lh_to',     'لون نهاية التدرّج (اتركه فارغًا للافتراضي)', 'color', $col );
	$add( 'lh_angle',  'اتجاه التدرّج بالدرجات (0–360)', 'number', $int( 0, 360 ), array( 'input_attrs' => array( 'min' => 0, 'max' => 360 ) ) );
	$add( 'lh_text',   'لون النص', 'color', $col );
	$add( 'lh_radius', 'استدارة الزوايا (px)', 'number', $int( 0, 40 ), array( 'input_attrs' => array( 'min' => 0, 'max' => 40 ) ) );
	$add( 'lh_pad',    'الحشو الداخلي العمودي (px)', 'number', $int( 16, 90 ), array( 'input_attrs' => array( 'min' => 16, 'max' => 90 ) ) );
	$add( 'lh_title_size', 'حجم العنوان (px، 0 = تلقائي)', 'number', $int( 0, 90 ), array( 'input_attrs' => array( 'min' => 0, 'max' => 90 ) ) );
	$sz = function ( $key, $label, $max = 90 ) use ( $add, $int ) { $add( $key, $label, 'number', $int( 0, $max ), array( 'input_attrs' => array( 'min' => 0, 'max' => $max ) ) ); };
	$sz( 'lh_title_size_m', 'حجم العنوان على الجوال (px، 0 = كالحاسوب)' );
	$add( 'lh_title_w', 'سماكة خط العنوان', 'select', function ( $v ) { return in_array( (int) $v, array( 400, 500, 600, 700, 800 ), true ) ? (int) $v : 800; }, array( 'choices' => array( 400 => 'عادي 400', 500 => 'متوسط 500', 600 => 'شبه عريض 600', 700 => 'عريض 700', 800 => 'عريض جدًا 800' ) ) );
	$sz( 'lh_title_lh', 'ارتفاع سطر العنوان (100 = 1.0، 0 = تلقائي)', 250 );
	$sz( 'lh_desc_size', 'حجم الوصف التعريفي (px، 0 = تلقائي)', 60 );
	$sz( 'lh_desc_size_m', 'حجم الوصف التعريفي على الجوال (px، 0 = كالحاسوب)', 60 );
	$sz( 'lh_sub_size', 'حجم سطر العدد أو السطر التعريفي (px، 0 = تلقائي)', 60 );
	$sz( 'lh_sub_size_m', 'حجم سطر العدد على الجوال (px، 0 = كالحاسوب)', 60 );
	$sz( 'lh_crumb_size', 'حجم مسار التنقل (px، 0 = تلقائي)', 40 );
	$sz( 'lh_text_lh', 'ارتفاع سطر النصوص (100 = 1.0، 0 = تلقائي)', 250 );
	$sz( 'lh_gap', 'المسافة بين العنوان والنص (px)', 60 );
	$add( 'lh_show_count', 'إظهار عدّاد تحت العنوان (عدد المساقات / الكتب / المقاطع / الحقائب / المجموعات)', 'checkbox', $bool );
	$sz( 'lh_count_size', 'حجم العدّاد (px، 0 = تلقائي)', 40 );
	$add( 'lh_cover_bg',  'استخدام صورة غلاف الحقيبة/المجموعة كخلفية', 'checkbox', $bool );
	/* صفحة المساقات */
	$add( 'lh_courses_title', 'صفحة المساقات: العنوان', 'text', 'sanitize_text_field' );
	$add( 'lh_courses_sub',   'صفحة المساقات: السطر تحت العنوان (فارغ = عدد المساقات)', 'text', 'sanitize_text_field' );
	/* صفحة الدقائق العلمية */
	$add( 'lh_videos_title',  'صفحة الدقائق العلمية: العنوان', 'text', 'sanitize_text_field' );
	$add( 'lh_videos_sub',    'صفحة الدقائق العلمية: السطر تحت العنوان (فارغ = عدد المقاطع)', 'text', 'sanitize_text_field' );
	/* صفحة الكتب */
	$add( 'lh_books_title',   'صفحة الكتب: العنوان', 'text', 'sanitize_text_field' );
	$add( 'lh_books_sub',     'صفحة الكتب: السطر التعريفي تحت العنوان (يمكن تحريره؛ فارغ = بدون سطر)', 'text', 'sanitize_text_field' );
} );

add_action( 'wp_head', function () {
	$d = rw_lh_defaults(); $v = array();
	$map = array( 'lh_from' => '--lh-from', 'lh_to' => '--lh-to', 'lh_text' => '--lh-text' );
	foreach ( $map as $k => $var ) { $x = (string) rw_lh( $k ); if ( $x !== '' && $x !== $d[ $k ] ) { $v[] = $var . ':' . $x; } }
	if ( (int) rw_lh( 'lh_angle' ) !== $d['lh_angle'] ) { $v[] = '--lh-angle:' . (int) rw_lh( 'lh_angle' ) . 'deg'; }
	if ( (int) rw_lh( 'lh_radius' ) !== $d['lh_radius'] ) { $v[] = '--lh-radius:' . (int) rw_lh( 'lh_radius' ) . 'px'; }
	if ( (int) rw_lh( 'lh_pad' ) !== $d['lh_pad'] ) { $v[] = '--lh-pad:' . (int) rw_lh( 'lh_pad' ) . 'px'; }
	if ( (int) rw_lh( 'lh_title_size' ) > 0 ) { $v[] = '--lh-title:' . (int) rw_lh( 'lh_title_size' ) . 'px'; }
	$px = array( 'lh_desc_size' => '--lh-desc', 'lh_sub_size' => '--lh-sub', 'lh_crumb_size' => '--lh-crumb', 'lh_count_size' => '--lh-count' );
	foreach ( $px as $k => $var ) { if ( (int) rw_lh( $k ) > 0 ) { $v[] = $var . ':' . (int) rw_lh( $k ) . 'px'; } }
	if ( (int) rw_lh( 'lh_title_w' ) !== $d['lh_title_w'] ) { $v[] = '--lh-tw:' . (int) rw_lh( 'lh_title_w' ); }
	if ( (int) rw_lh( 'lh_title_lh' ) > 0 ) { $v[] = '--lh-tlh:' . ( (int) rw_lh( 'lh_title_lh' ) / 100 ); }
	if ( (int) rw_lh( 'lh_text_lh' ) > 0 ) { $v[] = '--lh-xlh:' . ( (int) rw_lh( 'lh_text_lh' ) / 100 ); }
	if ( (int) rw_lh( 'lh_gap' ) !== $d['lh_gap'] ) { $v[] = '--lh-gap:' . (int) rw_lh( 'lh_gap' ) . 'px'; }
	$m = array();
	$mp = array( 'lh_title_size_m' => '--lh-title-m', 'lh_desc_size_m' => '--lh-desc-m', 'lh_sub_size_m' => '--lh-sub-m' );
	foreach ( $mp as $k => $var ) { if ( (int) rw_lh( $k ) > 0 ) { $m[] = $var . ':' . (int) rw_lh( $k ) . 'px'; } }
	$out = $v ? ':root{' . implode( ';', $v ) . ';}' : '';
	if ( $m ) { $out .= '@media (max-width:820px){:root{' . implode( ';', $m ) . ';}}'; }
	if ( $out ) { echo '<style id="rw-taxhero">' . esc_html( $out ) . '</style>' . "\n"; }
}, 99 );

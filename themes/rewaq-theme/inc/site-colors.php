<?php
/**
 * تحكم كامل بألوان الموقع: المظهر ← تخصيص ← «ألوان الموقع».
 *
 * كل لون هو متغيّر CSS على :root (--rw-*) تعرّف قيمته الافتراضية في style.css.
 * هنا فقط تُطبع القيم التي غيّرها المستخدم، فلا يتغير شيء قبل أول تعديل.
 * الألوان المشتقة (الظلال، الطبقات الشفافة) تُحسب تلقائيًا من الألوان الأساسية.
 *
 * صيغة كل لون: المفتاح => array( الاسم، الافتراضي، [يتبع] )
 *  - الافتراضي hex: يظهر في المنتقي، ولا يُطبع ما لم يختلف عنه.
 *  - «يتبع» (اسم مفتاح آخر): الافتراضي فارغ، فيتبع لون ذلك المفتاح حتى تحدد له قيمة خاصة.
 * اسم المتغيّر يُشتق من المفتاح: primary_dark ← --rw-primary-dark
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_site_color_groups() {
	return array(
		'brand' => array( 'الألوان الأساسية', 'تُغيّر هذه الألوان مظهر الموقع كله، وتتبعها الترويسة والتذييل والواجهة ما لم تحدد لها لونًا خاصًا.', array(
			'primary'      => array( 'اللون الأساسي (الروابط، الأزرار، الدرس المفتوح)', '#0a6f8f' ),
			'primary_dark' => array( 'اللون الأساسي الداكن (الترويسة، التذييل)', '#064b61' ),
			'on_primary'   => array( 'النص فوق اللون الأساسي', '#ffffff' ),
			'gold'         => array( 'الذهبي (الخطوط الزخرفية تحت الترويسة)', '#e8ac40' ),
			'sky'          => array( 'السماوي (إطار البطاقة عند التمرير)', '#22bbe4' ),
		) ),
		'page' => array( 'الصفحة والبطاقات والنصوص', '', array(
			'bg'        => array( 'خلفية الصفحة', '#f6fbfd' ),
			'surface'   => array( 'خلفية البطاقات والنوافذ وحقول البحث', '#ffffff' ),
			'text'      => array( 'لون النص الرئيسي', '#14303b' ),
			'muted'     => array( 'النص الثانوي الخافت', '#52707c' ),
			'border'    => array( 'الإطارات والفواصل', '#d9e8ee' ),
			'sky_soft'  => array( 'خلفية فاتحة سماوية (صور مؤقتة، عناوين الوحدات)', '#e3f6fc' ),
			'gold_soft' => array( 'خلفية فاتحة ذهبية', '#fbf0da' ),
		) ),
		'header' => array( 'الترويسة والقائمة', '', array(
			'header_bg'       => array( 'خلفية الترويسة', '', 'primary_dark' ),
			'header_text'     => array( 'نص الترويسة وروابطها', '#ffffff' ),
			'header_border'   => array( 'الخط أسفل الترويسة', '', 'gold' ),
			'nav_hover_bg'    => array( 'خلفية رابط القائمة عند التمرير والصفحة الحالية', '#ffffff' ),
			'nav_hover_text'  => array( 'نص رابط القائمة عند التمرير', '', 'primary_dark' ),
		) ),
		'hero' => array( 'الواجهة الرئيسية وترويسات الصفحات', 'تخص الواجهة الرئيسية وترويسة صفحة المساق والدرس. ألوان ترويسة المساق التفصيلية في «ألوان صفحة المساق».', array(
			'hero_bg'     => array( 'خلفية الواجهة الرئيسية', '', 'primary' ),
			'hero_text'   => array( 'العناوين والنص في الواجهة', '#ffffff' ),
			'hero_lead'   => array( 'النص التعريفي تحت العنوان', '#dff3fa' ),
			'hero_border' => array( 'الخط أسفل الواجهة', '', 'gold' ),
		) ),
		'buttons' => array( 'الأزرار', '', array(
			'accent'         => array( 'الزر الرئيسي: الخلفية', '', 'gold' ),
			'on_accent'      => array( 'الزر الرئيسي: النص', '#3a2a08' ),
			'btn_hover_bg'   => array( 'الزر الرئيسي عند التمرير: الخلفية', '#cf9528' ),
			'btn_hover_text' => array( 'الزر الرئيسي عند التمرير: النص', '#3a2a08' ),
		) ),
		'footer' => array( 'التذييل', '', array(
			'footer_bg'   => array( 'خلفية التذييل', '', 'primary_dark' ),
			'footer_text' => array( 'نص التذييل', '#dff3fa' ),
			'footer_link' => array( 'روابط التذييل', '#ffffff' ),
		) ),
		'status' => array( 'الحالات: النجاح والخطأ والتقييم', '', array(
			'success'      => array( 'الإنجاز والإجابة الصحيحة (الأخضر)', '#1f9d6b' ),
			'on_success'   => array( 'النص فوق لون الإنجاز', '#ffffff' ),
			'success_soft' => array( 'خلفية الإجابة الصحيحة', '#e4f6ec' ),
			'success_text' => array( 'نص «نجحت»', '#1f7a54' ),
			'danger'       => array( 'الخطأ والإجابة الخاطئة', '#b32d2e' ),
			'danger_soft'  => array( 'خلفية الإجابة الخاطئة', '#fdeaea' ),
			'like'         => array( 'الإعجاب: القلب والنص', '#b8213f' ),
			'like_soft'    => array( 'الإعجاب: الخلفية', '#fde8ea' ),
			'star'         => array( 'النجمة المضيئة (التقييم)', '#f5b301' ),
			'star_off'     => array( 'النجمة الخافتة', '#c9d3d8' ),
		) ),
		'types' => array( 'أنواع الدروس', 'ألوان وسم نوع الدرس (فيديو، صوت، ملف، صورة، اختبار، نص) وأيقوناتها.', array(
			'quiz_ink'    => array( 'الاختبار: لون الأيقونة', '#c98a1c' ),
			't_audio'     => array( 'الصوت: اللون', '#7a4cc2' ),
			't_audio_soft'=> array( 'الصوت: الخلفية الفاتحة', '#ece4fa' ),
			't_file'      => array( 'الملف: اللون', '', 'muted' ),
			't_file_soft' => array( 'الملف: الخلفية الفاتحة', '#e9eff2' ),
			't_text'      => array( 'النص: اللون', '', 'text' ),
			't_text_soft' => array( 'النص: الخلفية الفاتحة', '#e3e9ec' ),
		) ),
		'misc' => array( 'متفرقات', '', array(
			'overlay'        => array( 'الطبقة الداكنة فوق الصور وخلف نافذة البحث', '#062834' ),
			'video_bg'       => array( 'خلفية مشغّل الفيديو', '#000000' ),
			'telegram'       => array( 'زر تليجرام', '#229ed9' ),
			'telegram_hover' => array( 'زر تليجرام عند التمرير', '#1b86b8' ),
			'act_hover'      => array( 'أزرار الإجراءات تحت الفيديو عند التمرير', '#cdeef8' ),
			'ck_border'      => array( 'إطار دائرة الدرس غير المكتمل', '#b9d3dc' ),
		) ),
	);
}

/** مسطّحة: المفتاح => array( الاسم، الافتراضي، يتبع ) */
function rw_site_color_items() {
	$out = array();
	foreach ( rw_site_color_groups() as $g ) {
		foreach ( $g[2] as $k => $v ) {
			$out[ $k ] = array( 'label' => $v[0], 'default' => $v[1], 'follows' => isset( $v[2] ) ? $v[2] : '' );
		}
	}
	return $out;
}

function rw_site_color_var( $key ) { return '--rw-' . str_replace( '_', '-', $key ); }

/** القيمة الافتراضية كما تُكتب في CSS (hex أو var(...)) */
function rw_site_color_css_default( $key, $items ) {
	$i = $items[ $key ];
	return $i['follows'] !== '' ? 'var(' . rw_site_color_var( $i['follows'] ) . ')' : $i['default'];
}

/** القيمة المحفوظة (أو الفارغ إن لم تُغيَّر). */
function rw_site_color_saved( $key, $items ) {
	$v = sanitize_hex_color( (string) get_theme_mod( 'rws_' . $key, $items[ $key ]['default'] ) );
	if ( ! $v ) { return ''; }
	if ( $items[ $key ]['follows'] === '' && strtolower( $v ) === strtolower( $items[ $key ]['default'] ) ) { return ''; }
	return $v;
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'rw_site_colors', array(
		'title'       => 'ألوان الموقع',
		'description' => 'تحكم كامل بألوان الموقع، والمعاينة مباشرة. الألوان الفارغة تتبع لونًا آخر كما هو مكتوب في وصف القسم، وزر «الافتراضي» بجانب كل لون يعيده لأصله.',
		'priority'    => 55,
	) );
	$items = rw_site_color_items();
	foreach ( rw_site_color_groups() as $gid => $g ) {
		$wp->add_section( 'rw_sc_' . $gid, array( 'title' => $g[0], 'description' => $g[1], 'panel' => 'rw_site_colors' ) );
		foreach ( $g[2] as $key => $def ) {
			$label = $def[0];
			if ( ! empty( $def[2] ) ) {
				$label .= ' (إن تُرك فارغًا يتبع: ' . $items[ $def[2] ]['label'] . ')';
			}
			$wp->add_setting( 'rws_' . $key, array( 'default' => $def[1], 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage' ) );
			$wp->add_control( new WP_Customize_Color_Control( $wp, 'rws_' . $key, array( 'label' => $label, 'section' => 'rw_sc_' . $gid ) ) );
		}
	}
} );

/** طباعة القيم المغيَّرة فقط بعد ملف الأنماط مباشرة */
add_action( 'wp_enqueue_scripts', function () {
	$items = rw_site_color_items();
	$css   = '';
	foreach ( $items as $key => $i ) {
		$v = rw_site_color_saved( $key, $items );
		if ( $v ) { $css .= rw_site_color_var( $key ) . ':' . $v . ';'; }
	}
	if ( $css !== '' ) { wp_add_inline_style( 'rewaq-style', ':root{' . $css . '}' ); }
}, 20 );

/** لون شريط المتصفح في الجوال يتبع لون الترويسة */
add_action( 'wp_head', function () {
	$items = rw_site_color_items();
	$c = rw_site_color_saved( 'header_bg', $items );
	if ( ! $c ) { $c = rw_site_color_saved( 'primary_dark', $items ); }
	if ( ! $c ) { $c = $items['primary_dark']['default']; }
	echo '<meta name="theme-color" content="' . esc_attr( $c ) . '">' . "\n";
}, 3 );

/** المعاينة الحية داخل المخصّص: تحديث المتغيّرات فورًا دون إعادة تحميل */
add_action( 'customize_preview_init', function () {
	$map = array();
	$items = rw_site_color_items();
	foreach ( $items as $key => $i ) {
		$map[ 'rws_' . $key ] = array( 'var' => rw_site_color_var( $key ), 'def' => rw_site_color_css_default( $key, $items ), 'scope' => '' );
	}
	if ( function_exists( 'rw_course_color_fallbacks' ) ) {
		foreach ( rw_course_color_fallbacks() as $key => $fb ) {
			$map[ 'rwc_' . $key ] = array( 'var' => '--rwc-' . str_replace( '_', '-', $key ), 'def' => $fb, 'scope' => '.rw-course' );
		}
	}
	wp_enqueue_script( 'rewaq-colors-preview', get_template_directory_uri() . '/assets/colors-preview.js', array( 'customize-preview' ), wp_get_theme()->get( 'Version' ), true );
	wp_localize_script( 'rewaq-colors-preview', 'RWColors', $map );
} );

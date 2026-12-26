<?php
/**
 * إعدادات الترويسة والتذييل ووسائل التواصل (منقولة من ثيم وقار 1.0.178).
 * المظهر ← تخصيص ← «الترويسة» و«قائمة الجوال» و«التذييل» و«وسائل التواصل».
 * الألوان الأساسية (الخلفية، النص، التمرير) تبقى في «ألوان الموقع».
 * كل القيم الافتراضية تُبقي الموقع كما كان قبل أي تعديل.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
require_once get_template_directory() . '/inc/header-footer-icons.php';

/* ---------- أدوات مساعدة ---------- */
function rwh_mod( $key, $default = '' ) {
	$v = get_theme_mod( 'rwh_' . $key, $default );
	return $v === null ? $default : $v;
}
function rwh_bool( $key, $default = true ) { return (bool) rwh_mod( $key, $default ); }
function rwh_int( $key, $min, $max, $default ) {
	$v = rwh_mod( $key, $default );
	return ( $v === '' || ! is_numeric( $v ) ) ? $default : max( $min, min( $max, (int) $v ) );
}
function rwh_color( $key ) { return (string) sanitize_hex_color( (string) rwh_mod( $key, '' ) ); }
function rwh_hex_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( strlen( $hex ) === 3 ) { $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]; }
	if ( strlen( $hex ) !== 6 ) { return '6,75,97'; }
	return hexdec( substr( $hex, 0, 2 ) ) . ',' . hexdec( substr( $hex, 2, 2 ) ) . ',' . hexdec( substr( $hex, 4, 2 ) );
}
/** لون خلفية الترويسة الفعلي (للزجاج وقائمة الجوال) */
function rwh_header_hex() {
	if ( function_exists( 'rw_site_color_items' ) ) {
		$items = rw_site_color_items();
		$c = rw_site_color_saved( 'header_bg', $items );
		if ( ! $c ) { $c = rw_site_color_saved( 'primary_dark', $items ); }
		if ( ! $c ) { $c = $items['primary_dark']['default']; }
		return $c;
	}
	return '#064b61';
}

/* ---------- الشعارات ---------- */
function rwh_logo_img( $key, $class ) {
	$id = (int) rwh_mod( $key, 0 );
	return $id ? wp_get_attachment_image( $id, 'full', false, array( 'class' => $class, 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager' ) ) : '';
}
/** صورة شعار الترويسة: الشعار المرفوع هنا، ثم شعار «هوية الموقع» */
function rwh_header_logo() {
	$h = rwh_logo_img( 'logo_image', 'custom-logo' );
	if ( $h ) { return $h; }
	return has_custom_logo() ? wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full' ) : '';
}
function rwh_footer_logo() {
	$h = rwh_logo_img( 'footer_logo', 'rw-footer-logo' );
	if ( $h ) { return $h; }
	return has_custom_logo() ? wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'rw-footer-logo' ) ) : '';
}

/* ---------- وسائل التواصل ---------- */
function rwh_social_custom_slots() { return 4; }

function rwh_socials() {
	$s = 'fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"';
	return array(
		'telegram'  => array( 'label' => 'تيليجرام', 'default' => 'https://t.me/wqargroup', 'svg' => '<path d="M21.8 3.4 2.6 10.8l5.2 2 2 6.5 3-3.6 5.2 3.9z"/>' ),
		'youtube'   => array( 'label' => 'يوتيوب', 'default' => 'https://www.youtube.com/@wqargroup', 'svg' => '<path fill-rule="evenodd" d="M4 5h16a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H4a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3zm6 4v6l5.5-3z"/>' ),
		'x'         => array( 'label' => 'X', 'default' => 'https://x.com/wqargroup', 'svg' => '<path d="M4.5 4.5l15 15M19.5 4.5l-15 15" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>' ),
		'facebook'  => array( 'label' => 'فيسبوك', 'default' => '', 'svg' => '<path d="M14 8V6.6c0-.7.2-1.1 1.2-1.1H17V2.2h-2.5C11.8 2.2 10 3.8 10 6.4V8H7.5v3.4H10V22h4V11.4h2.6L17 8h-3z"/>' ),
		'instagram' => array( 'label' => 'إنستجرام', 'default' => '', 'svg' => '<rect x="3" y="3" width="18" height="18" rx="5" ' . $s . '/><circle cx="12" cy="12" r="4" ' . $s . '/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor" stroke="none"/>' ),
		'tiktok'    => array( 'label' => 'تيك توك', 'default' => '', 'svg' => '<path d="M16.5 3c.3 2.3 1.7 3.9 4 4.1v3.2a7.3 7.3 0 0 1-4-1.3v6.2a5.8 5.8 0 1 1-5.8-5.8v3.3a2.6 2.6 0 1 0 2.6 2.5V3z"/>' ),
		'whatsapp'  => array( 'label' => 'واتساب (رابط wa.me/رقمك)', 'default' => '', 'svg' => '<path d="M3 21l1.7-4.9A9 9 0 1 1 8.2 19.4z" ' . $s . '/><path d="M9 8.6c0 3.2 3.2 6.4 6.4 6.4l1.4-1.4-2.1-1.1-.9.8c-1-.4-1.9-1.3-2.3-2.3l.8-.9-1.1-2.1z"/>' ),
		'email'     => array( 'label' => 'البريد (mailto:name@site.com)', 'default' => '', 'svg' => '<rect x="3" y="5" width="18" height="14" rx="2.5" ' . $s . '/><path d="M4 7.5l8 6 8-6" ' . $s . '/>' ),
	);
}
function rwh_social_brand_colors() {
	return array( 'telegram' => '#26a5e4', 'youtube' => '#ff0000', 'x' => '#000000', 'facebook' => '#1877f2', 'instagram' => '#e4405f', 'tiktok' => '#111111', 'whatsapp' => '#25d366', 'email' => '#ea4335' );
}

/** كل الحسابات المعروضة (أساسية + إضافية) مرتبة برقم الترتيب */
function rwh_social_items() {
	$items = array();
	$i = 0;
	$link_svg = '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>';
	foreach ( rwh_socials() as $k => $d ) {
		$i++;
		$url = trim( (string) get_theme_mod( 'rwh_link_' . $k, $d['default'] ) );
		if ( $url === '' || ! rwh_bool( 'sn_' . $k . '_show', true ) ) { continue; }
		$label = trim( (string) rwh_mod( 'sn_' . $k . '_label', '' ) );
		$lib = rwh_icon_lib_svg( (string) rwh_mod( 'sn_' . $k . '_lib', '' ) );
		$items[] = array( 'key' => $k, 'url' => $url, 'svg' => $lib !== '' ? $lib : $d['svg'], 'ext' => $k !== 'email', 'label' => $label !== '' ? $label : preg_replace( '/\s*\(.*$/u', '', $d['label'] ), 'color' => rwh_color( 'sn_' . $k . '_color' ), 'bg' => rwh_color( 'sn_' . $k . '_bg' ), 'order' => rwh_int( 'sn_' . $k . '_order', 1, 99, $i ) );
	}
	$core = count( rwh_socials() );
	for ( $c = 1; $c <= rwh_social_custom_slots(); $c++ ) {
		$url  = trim( (string) rwh_mod( 'sc_c' . $c . '_url', '' ) );
		$name = trim( (string) rwh_mod( 'sc_c' . $c . '_name', '' ) );
		if ( $url === '' || $name === '' ) { continue; }
		$lib = rwh_icon_lib_svg( (string) rwh_mod( 'sc_c' . $c . '_lib', 'link' ) );
		$items[] = array( 'key' => 'c' . $c, 'url' => $url, 'svg' => $lib !== '' ? $lib : $link_svg, 'color' => rwh_color( 'sc_c' . $c . '_color' ), 'bg' => rwh_color( 'sc_c' . $c . '_bg' ), 'ext' => ! preg_match( '/^(mailto|tel):/i', $url ), 'label' => $name, 'order' => rwh_int( 'sc_c' . $c . '_order', 1, 99, $core + $c ) );
	}
	foreach ( $items as $k => $it ) { $items[ $k ]['pos'] = $k; }
	usort( $items, function ( $a, $b ) { return ( $a['order'] <=> $b['order'] ) ?: ( $a['pos'] <=> $b['pos'] ); } );
	return $items;
}

/** $ctx: header | footer. $style: icons | text | both */
function rwh_social_html( $ctx, $style = 'icons' ) {
	$items = rwh_social_items();
	if ( ! $items ) { return ''; }
	if ( ! in_array( $style, array( 'icons', 'text', 'both' ), true ) ) { $style = 'icons'; }
	$newtab = rwh_bool( 'sc_newtab', true );
	$tip    = rwh_bool( 'sc_title', true );
	$out    = '';
	foreach ( $items as $it ) {
		$label = esc_attr( $it['label'] );
		$ext   = $it['ext'] ? ( $newtab ? ' target="_blank" rel="noopener"' : ' rel="noopener"' ) : '';
		$svg   = '<svg class="rw-social__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $it['svg'] . '</svg>';
		$text  = '<span class="rw-social__text">' . esc_html( $it['label'] ) . '</span>';
		$inner = $style === 'text' ? $text : ( $style === 'both' ? $svg . $text : $svg );
		$out  .= '<a class="rw-social__link rw-social__link--' . esc_attr( $it['key'] ) . '" href="' . esc_url( $it['url'] ) . '"' . $ext . ' aria-label="' . $label . '"' . ( $tip ? ' title="' . $label . '"' : '' ) . '>' . $inner . '</a>';
	}
	$shape = rwh_mod( 'social_shape', 'circle' );
	if ( ! in_array( $shape, array( 'plain', 'circle', 'square' ), true ) ) { $shape = 'circle'; }
	$cls = 'rw-social rw-social--' . $ctx . ' rw-social--' . $style . ( $style === 'icons' ? ' rw-social--' . $shape : '' );
	return '<div class="' . esc_attr( $cls ) . '">' . $out . '</div>';
}

/* ---------- الخطوط ---------- */
function rwh_fonts() {
	return array(
		'tajawal' => array( 'label' => 'Tajawal (تجوّل، خط الثيم الحالي)', 'family' => 'Tajawal', 'gf' => '' ),
		'system'  => array( 'label' => 'خط النظام (بدون تحميل)', 'family' => 'Tahoma', 'gf' => '' ),
		'plex'    => array( 'label' => 'IBM Plex Sans Arabic', 'family' => 'IBM Plex Sans Arabic', 'gf' => 'IBM+Plex+Sans+Arabic:wght@400;500;600;700' ),
		'cairo'   => array( 'label' => 'Cairo (القاهرة)', 'family' => 'Cairo', 'gf' => 'Cairo:wght@400;500;600;700' ),
		'almarai' => array( 'label' => 'Almarai (المرعي)', 'family' => 'Almarai', 'gf' => 'Almarai:wght@400;700' ),
		'readex'  => array( 'label' => 'Readex Pro', 'family' => 'Readex Pro', 'gf' => 'Readex+Pro:wght@400;500;600' ),
		'kufi'    => array( 'label' => 'Noto Kufi Arabic (كوفي)', 'family' => 'Noto Kufi Arabic', 'gf' => 'Noto+Kufi+Arabic:wght@400;500;700' ),
		'naskh'   => array( 'label' => 'Noto Naskh Arabic (نسخ)', 'family' => 'Noto Naskh Arabic', 'gf' => 'Noto+Naskh+Arabic:wght@400;500;700' ),
		'amiri'   => array( 'label' => 'Amiri (أميري)', 'family' => 'Amiri', 'gf' => 'Amiri:wght@400;700' ),
		'reem'    => array( 'label' => 'Reem Kufi (ريم كوفي)', 'family' => 'Reem Kufi', 'gf' => 'Reem+Kufi:wght@500;700' ),
		'messiri' => array( 'label' => 'El Messiri (المسيري)', 'family' => 'El Messiri', 'gf' => 'El+Messiri:wght@500;700' ),
		'changa'  => array( 'label' => 'Changa', 'family' => 'Changa', 'gf' => 'Changa:wght@400;600' ),
	);
}
/** أجزاء الترويسة التي يمكن تغيير خطها: المفتاح => array( الاسم، المحدِّد ) */
function rwh_font_parts() {
	return array(
		'menu'  => array( 'القائمة الرئيسية', '.rw-nav li>a,.rw-burger' ),
		'brand' => array( 'اسم الموقع (الشعار النصي)', '.rw-logo span' ),
	);
}
function rwh_font_stack( $key ) {
	$all = rwh_fonts();
	return '"' . $all[ $key ]['family'] . '","Tajawal","Segoe UI",Tahoma,sans-serif';
}

/* ---------- الهيدر الشفاف فوق واجهة الصفحة الرئيسية ---------- */
function rwh_overlay_active() {
	if ( ! rwh_bool( 'overlay', false ) ) { return false; }
	if ( is_singular( 'rw_course' ) ) { return true; } /* صفحة المساق: الترويسة شفافة فوق واجهة المساق كالرئيسية */
	return is_front_page() && ( ! function_exists( 'rw_home_mod' ) || rw_home_mod( 'hero_show', true ) );
}
add_filter( 'body_class', function ( $c ) {
	if ( rwh_overlay_active() ) { $c[] = 'rw-header-overlay'; }
	return $c;
} );

/* ---------- شريط الإعلان العلوي ---------- */
function rwh_announcement_bar() {
	if ( ! rwh_bool( 'bar_show', false ) ) { return; }
	if ( rwh_mod( 'bar_scope', 'home' ) !== 'all' && ! is_front_page() ) { return; }
	$text = trim( (string) rwh_mod( 'bar_text', '' ) );
	if ( $text === '' ) { return; }
	$url  = trim( (string) rwh_mod( 'bar_url', '' ) );
	$ltxt = trim( (string) rwh_mod( 'bar_link_text', '' ) );
	echo '<div class="rw-announce"><span>' . esc_html( $text ) . '</span>';
	if ( $url !== '' && $ltxt !== '' ) { echo ' <a href="' . esc_url( $url ) . '">' . esc_html( $ltxt ) . '</a>'; }
	echo '</div>' . "\n";
}

/* ---------- لوحة التخصيص ---------- */
add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/header-footer-icon-picker.php';
	$n = 0;
	$reg = function ( $key, $sec, $type, $def, $label, $o = array() ) use ( $wp, &$n ) {
		$n += 5;
		$id = 'rwh_' . $key;
		switch ( $type ) {
			case 'num':   $san = function ( $v ) use ( $o, $def ) { return ( $v === '' || $v === null || ! is_numeric( $v ) ) ? $def : max( $o['min'], min( $o['max'], (int) $v ) ); }; break;
			case 'sel':   $san = function ( $v ) use ( $o, $def ) { return isset( $o['choices'][ $v ] ) ? $v : $def; }; break;
			case 'bool':  $san = function ( $v ) { return (bool) $v; }; break;
			case 'color': $san = 'sanitize_hex_color'; break;
			case 'img':   $san = 'absint'; break;
			case 'url':   $san = 'esc_url_raw'; break;
			case 'area':  $san = 'wp_kses_post'; break;
			case 'icon':  $san = function ( $v ) { return ( $v === '' || rwh_icon_lib_svg( $v ) !== '' ) ? $v : ''; }; break;
			case 'font': $san = function ( $v ) { return ( $v === 'default' || isset( rwh_fonts()[ $v ] ) ) ? $v : 'default'; }; break;
			case 'weight': $san = function ( $v ) { return in_array( (string) $v, array( '', '400', '500', '600', '700', '800' ), true ) ? (string) $v : ''; }; break;
			default:      $san = 'sanitize_text_field';
		}
		$wp->add_setting( $id, array( 'default' => $def, 'sanitize_callback' => $san ) );
		$base = array( 'section' => $sec, 'priority' => $n, 'label' => $label );
		if ( isset( $o['desc'] ) ) { $base['description'] = $o['desc']; }
		if ( $type === 'color' )    { $wp->add_control( new WP_Customize_Color_Control( $wp, $id, $base ) ); }
		elseif ( $type === 'icon' ) { $wp->add_control( new RWH_Icon_Picker_Control( $wp, $id, $base + array( 'allow_default' => ! empty( $o['allow_default'] ) ) ) ); }
		elseif ( $type === 'font' || $type === 'weight' ) { $wp->add_control( $id, $base + array( 'type' => 'select', 'choices' => $o['choices'] ) ); }
		elseif ( $type === 'img' )  { $wp->add_control( new WP_Customize_Media_Control( $wp, $id, $base + array( 'mime_type' => 'image' ) ) ); }
		elseif ( $type === 'num' )  { $wp->add_control( $id, $base + array( 'type' => isset( $o['range'] ) ? 'range' : 'number', 'input_attrs' => array( 'min' => $o['min'], 'max' => $o['max'], 'step' => isset( $o['step'] ) ? $o['step'] : 1 ) ) ); }
		elseif ( $type === 'sel' )  { $wp->add_control( $id, $base + array( 'type' => 'select', 'choices' => $o['choices'] ) ); }
		elseif ( $type === 'bool' ) { $wp->add_control( $id, $base + array( 'type' => 'checkbox' ) ); }
		elseif ( $type === 'url' )  { $wp->add_control( $id, $base + array( 'type' => 'url' ) ); }
		elseif ( $type === 'area' ) { $wp->add_control( $id, $base + array( 'type' => 'textarea' ) ); }
		else                        { $wp->add_control( $id, $base + array( 'type' => 'text' ) ); }
	};
	$num = function ( $min, $max, $desc = null, $range = false, $step = 1 ) { return array( 'min' => $min, 'max' => $max, 'step' => $step ) + ( $desc ? array( 'desc' => $desc ) : array() ) + ( $range ? array( 'range' => 1 ) : array() ); };
	$styles = array( 'icons' => 'أيقونات', 'text' => 'نص', 'both' => 'أيقونة + نص' );

	/* ===== الترويسة ===== */
	$S = 'rwh_header';
	$wp->add_section( $S, array( 'title' => 'الترويسة: الشعار والتثبيت والظل', 'priority' => 31, 'description' => 'ألوان الترويسة (الخلفية والنص والتمرير) من «ألوان الموقع ← الترويسة والقائمة».' ) );
	$n = 0;
	$reg( 'logo_image',  $S, 'img', 0, 'شعار الترويسة (صورة)', array( 'desc' => 'فارغ = شعار «هوية الموقع». يُفضَّل PNG شفاف أو SVG.' ) );
	$reg( 'logo_height', $S, 'num', 48, 'ارتفاع الشعار (بكسل)', $num( 20, 150 ) );
	$reg( 'logo_height_m', $S, 'num', 40, 'ارتفاع الشعار على الجوال والتابلت (بكسل)', $num( 20, 120 ) );
	$reg( 'show_name',   $S, 'bool', false, 'عرض اسم الموقع بجانب الشعار' );
	$reg( 'cta_show',    $S, 'bool', false, 'إظهار زر في الترويسة' );
	$reg( 'cta_text',    $S, 'text', 'ابدأ الآن', 'نص الزر' );
	$reg( 'cta_url',     $S, 'url',  '', 'رابط الزر', array( 'desc' => 'لا يظهر الزر إن كان الرابط فارغًا.' ) );
	$reg( 'social_header', $S, 'bool', false, 'إظهار روابط التواصل في الترويسة' );
	$reg( 'social_header_style', $S, 'sel', 'icons', 'شكل روابط التواصل في الترويسة', array( 'choices' => $styles ) );
	$reg( 'sticky',      $S, 'bool', true, 'تثبيت الترويسة أعلى الصفحة عند التمرير' );
	$reg( 'glass',       $S, 'bool', false, 'ترويسة زجاجية (شفافة مع ضبابية)', array( 'desc' => 'يظهر تأثيرها مع تثبيت الترويسة، ولونها هو لون خلفية الترويسة.' ) );
	$reg( 'glass_opacity', $S, 'num', 70, 'كثافة لون الزجاج %', $num( 10, 95, null, true, 5 ) );
	$reg( 'glass_blur',  $S, 'num', 14, 'قوة الضبابية (بكسل)', $num( 2, 40, null, true ) );
	$reg( 'shadow',      $S, 'bool', true, 'تفعيل ظل الترويسة', array( 'desc' => 'عند إلغائه يختفي الظل تمامًا.' ) );
	$reg( 'shadow_when', $S, 'sel', 'scroll', 'متى يظهر الظل؟', array( 'choices' => array( 'scroll' => 'عند التمرير فقط', 'always' => 'دائمًا' ) ) );
	$reg( 'shadow_color', $S, 'color', '#000000', 'لون الظل' );
	$reg( 'shadow_opacity', $S, 'num', 25, 'قوة الظل %', $num( 0, 100, null, true, 5 ) );
	$reg( 'shadow_blur', $S, 'num', 24, 'نعومة الظل (بكسل)', $num( 0, 80, null, true, 2 ) );
	$reg( 'shadow_y',    $S, 'num', 6, 'نزول الظل للأسفل (بكسل)', $num( 0, 40, null, true ) );

	/* ===== قائمة الجوال ===== */
	$S = 'rwh_mobile';
	$wp->add_section( $S, array( 'title' => 'قائمة الجوال والتابلت', 'priority' => 31, 'description' => 'تنطبق عند ظهور زر القائمة (عرض 1024 بكسل فأقل).' ) );
	$n = 0;
	$reg( 'menu_m_bg',   $S, 'color', '', 'خلفية القائمة', array( 'desc' => 'فارغ = نفس لون خلفية الترويسة.' ) );
	$reg( 'menu_m_text', $S, 'color', '', 'لون نص القائمة', array( 'desc' => 'فارغ = نفس لون نص الترويسة.' ) );
	$reg( 'menu_m_opacity', $S, 'num', 100, 'شفافية خلفية القائمة (%)', $num( 0, 100, '100 = معتمة بالكامل، وكلما نقص الرقم زادت الشفافية.', true ) );
	$reg( 'menu_m_width', $S, 'num', 100, 'عرض القائمة (% من عرض الشاشة)', $num( 40, 100, null, true ) );
	$reg( 'menu_m_side', $S, 'sel', 'end', 'جهة ظهور القائمة عند عرض أقل من 100%', array( 'choices' => array( 'end' => 'جهة زر القائمة', 'start' => 'الجهة المقابلة' ) ) );

	/* ===== التذييل ===== */
	$S = 'rwh_footer';
	$wp->add_section( $S, array( 'title' => 'التذييل', 'priority' => 32, 'description' => 'ألوان التذييل من «ألوان الموقع ← التذييل».' ) );
	$n = 0;
	$reg( 'footer_show',   $S, 'bool', true, 'إظهار التذييل' );
	$reg( 'footer_row',    $S, 'bool', true, 'سطر واحد: الشعار والأيقونات', array( 'desc' => 'أوقفه ليعود التذييل السابق وتخطيطه ونص الحقوق.' ) );
	$reg( 'ft_yt1_name',   $S, 'text', 'وقار للمعرفة', 'اسم قناة يوتيوب الأولى' );
	$reg( 'ft_yt1_url',    $S, 'url', 'https://www.youtube.com/@wqargroup', 'رابط القناة الأولى' );
	$reg( 'ft_yt2_name',   $S, 'text', '', 'اسم قناة يوتيوب الثانية', array( 'desc' => 'فارغ = اسم الموقع.' ) );
	$reg( 'ft_yt2_url',    $S, 'url', 'https://www.youtube.com/@edu.wqargroup', 'رابط القناة الثانية', array( 'desc' => 'فارغ = قناة واحدة، والأيقونة تفتحها بلا نافذة.' ) );
	$reg( 'footer_layout', $S, 'sel', 'center', 'تخطيط التذييل', array( 'choices' => array( 'center' => 'متوسط (التواصل والشعار فوق، والحقوق تحتهما)', 'classic' => 'كلاسيكي (سطر واحد)' ) ) );
	$reg( 'footer_copy',   $S, 'area', 'جميع الحقوق محفوظة © {year} {site}', 'نص الحقوق', array( 'desc' => 'استخدم {year} للسنة و{site} لاسم الموقع.' ) );
	$reg( 'footer_logo',   $S, 'img', 0, 'شعار التذييل (اختياري)', array( 'desc' => 'فارغ = شعار «هوية الموقع».' ) );
	$reg( 'footer_logo_height', $S, 'num', 40, 'ارتفاع شعار التذييل (بكسل)', $num( 20, 150 ) );
	$reg( 'footer_social', $S, 'bool', true, 'إظهار روابط التواصل في التذييل' );
	$reg( 'footer_social_style', $S, 'sel', 'text', 'شكل روابط التواصل في التذييل', array( 'choices' => $styles ) );

	/* ===== وسائل التواصل ===== */
	$wp->add_panel( 'rwh_social_panel', array( 'title' => 'وسائل التواصل', 'priority' => 37, 'description' => 'الحسابات التي تظهر في الترويسة والتذييل: الروابط والترتيب والأسماء والشكل والحجم والألوان وتأثير المرور.' ) );

	$S = 'rwh_social_look';
	$wp->add_section( $S, array( 'title' => 'الشكل والألوان', 'panel' => 'rwh_social_panel', 'priority' => 1 ) );
	$n = 0;
	$reg( 'social_shape', $S, 'sel', 'circle', 'شكل الأيقونة (عند عرض أيقونات)', array( 'choices' => array( 'plain' => 'بدون خلفية', 'circle' => 'دائرة', 'square' => 'مربع' ) ) );
	$reg( 'social_size', $S, 'num', 22, 'حجم الأيقونة (بكسل)', $num( 14, 44 ) );
	$reg( 'sc_box', $S, 'num', 190, 'حجم الصندوق حول الأيقونة % من حجمها', $num( 110, 320, 'يؤثر في شكلَي «دائرة» و«مربع».' ) );
	$reg( 'sc_color_mode', $S, 'sel', 'custom', 'نظام الألوان', array( 'choices' => array( 'custom' => 'ألواني (من الألوان أدناه)', 'brand_icon' => 'ألوان المنصات: الأيقونة ملوّنة', 'brand_bg' => 'ألوان المنصات: الخلفية ملوّنة' ) ) );
	$reg( 'social_color', $S, 'color', '', 'لون الأيقونة أو النص', array( 'desc' => 'فارغ = لون روابط الترويسة أو التذييل (أبيض داخل الدائرة والمربع).' ) );
	$reg( 'social_bg', $S, 'color', '', 'لون خلفية الدائرة أو المربع', array( 'desc' => 'فارغ = اللون الأساسي للموقع.' ) );
	$reg( 'social_hover', $S, 'color', '', 'لون المرور بالمؤشر', array( 'desc' => 'فارغ = الذهبي.' ) );
	$reg( 'sc_hover', $S, 'sel', 'color', 'تأثير المرور بالمؤشر', array( 'choices' => array( 'color' => 'تغيير اللون (الافتراضي)', 'lift' => 'ارتفاع + ظل', 'scale' => 'تكبير', 'rotate' => 'تدوير خفيف', 'none' => 'بدون تأثير' ) ) );
	$reg( 'sc_newtab', $S, 'bool', true, 'فتح الروابط في تبويب جديد (ما عدا البريد)' );
	$reg( 'sc_title', $S, 'bool', true, 'إظهار اسم الحساب عند المرور بالمؤشر (tooltip)' );

	$S = 'rwh_social_accounts';
	$wp->add_section( $S, array( 'title' => 'الحسابات: الروابط والترتيب', 'panel' => 'rwh_social_panel', 'priority' => 2, 'description' => 'لا يظهر الحساب إلا إن كان له رابط. الرقم الأصغر يظهر أولًا. الاسم الفارغ = الاسم الافتراضي.' ) );
	$i = 0;
	foreach ( rwh_socials() as $k => $d ) {
		$i++; $n = $i * 10;
		$short = preg_replace( '/\s*\(.*$/u', '', $d['label'] );
		$reg( 'link_' . $k, $S, 'url', $d['default'], 'رابط ' . $short, array( 'desc' => $k === 'whatsapp' ? 'مثل https://wa.me/966500000000' : ( $k === 'email' ? 'مثل mailto:name@site.com' : '' ) ) );
		$reg( 'sn_' . $k . '_show', $S, 'bool', true, 'إظهار: ' . $short );
		$reg( 'sn_' . $k . '_order', $S, 'num', $i, 'الترتيب: ' . $short, $num( 1, 99 ) );
		$reg( 'sn_' . $k . '_label', $S, 'text', '', 'الاسم الظاهر: ' . $short );
	}

	$S = 'rwh_social_custom';
	$wp->add_section( $S, array( 'title' => 'إضافة حسابات أخرى', 'panel' => 'rwh_social_panel', 'priority' => 3, 'description' => 'أضف حتى ' . rwh_social_custom_slots() . ' حسابات (سناب، لينكدإن، موقع…). تظهر عند ملء الاسم والرابط معًا بأيقونة رابط.' ) );
	$core = count( rwh_socials() );
	for ( $c = 1; $c <= rwh_social_custom_slots(); $c++ ) {
		$n = $c * 20;
		$reg( 'sc_c' . $c . '_name',  $S, 'text', '', 'حساب إضافي ' . $c . ': الاسم' );
		$reg( 'sc_c' . $c . '_url',   $S, 'url', '', 'حساب ' . $c . ': الرابط' );
		$reg( 'sc_c' . $c . '_order', $S, 'num', $core + $c, 'حساب ' . $c . ': الترتيب', $num( 1, 99 ) );
	}

	/* الهيدر الشفاف (يوضع بعد خيار الزجاج في الترويسة) */
	$n = 52;
	$reg( 'overlay', 'rwh_header', 'bool', false, 'ترويسة شفافة فوق واجهة الصفحة الرئيسية وصفحة المساق (تصير زجاجية عند التمرير)', array( 'desc' => 'في الصفحة الرئيسية تظهر الترويسة شفافة فوق خلفية الواجهة، وعند النزول تتحول إلى زجاج حسب الكثافة والضبابية أدناه. إن كانت خلفية الواجهة فاتحة فغيّر «نص الترويسة» من «ألوان الموقع».' ) );

	/* خطوط الترويسة */
	$S = 'rwh_fonts';
	$wp->add_section( $S, array( 'title' => 'خطوط الترويسة (القائمة والشعار)', 'priority' => 31, 'description' => 'تُحمَّل الخطوط من Google Fonts عند اختيارها. «الافتراضي» يتبع خط الثيم.' ) );
	$font_choices = array( 'default' => 'الافتراضي (خط الثيم)' );
	foreach ( rwh_fonts() as $fk => $fd ) { $font_choices[ $fk ] = $fd['label']; }
	$weights = array( '' => 'الافتراضي', '400' => 'عادي (400)', '500' => 'متوسط (500)', '600' => 'شبه عريض (600)', '700' => 'عريض (700)', '800' => 'عريض جدًا (800)' );
	$n = 0;
	foreach ( rwh_font_parts() as $fk => $fp ) {
		$reg( 'fp_' . $fk . '_font', $S, 'font', 'default', $fp[0] . ': الخط', array( 'choices' => $font_choices ) );
		$reg( 'fp_' . $fk . '_size', $S, 'num', 0, $fp[0] . ': الحجم بالبكسل (0 = الافتراضي)', $num( 0, 80 ) );
		$reg( 'fp_' . $fk . '_weight', $S, 'weight', '', $fp[0] . ': السماكة', array( 'choices' => $weights ) );
	}

	/* شريط الإعلان */
	$S = 'rwh_bar';
	$wp->add_section( $S, array( 'title' => 'شريط الإعلان العلوي', 'priority' => 30, 'description' => 'شريط فوق الترويسة بنص ورابط اختياري.' ) );
	$n = 0;
	$reg( 'bar_show', $S, 'bool', false, 'إظهار شريط الإعلان' );
	$reg( 'bar_scope', $S, 'sel', 'home', 'مكان الظهور', array( 'choices' => array( 'home' => 'الصفحة الرئيسية فقط', 'all' => 'كل صفحات الموقع' ) ) );
	$reg( 'bar_text', $S, 'text', '', 'نص الإعلان' );
	$reg( 'bar_link_text', $S, 'text', '', 'نص الرابط (اختياري)' );
	$reg( 'bar_url', $S, 'url', '', 'رابط الإعلان' );
	$reg( 'bar_bg', $S, 'color', '', 'لون خلفية الشريط', array( 'desc' => 'فارغ = لون الزر الرئيسي (الذهبي).' ) );
	$reg( 'bar_c', $S, 'color', '', 'لون نص الشريط' );

	/* أيقونات وألوان مخصصة لكل حساب */
	$S = 'rwh_social_style';
	$wp->add_section( $S, array( 'title' => 'الحسابات: أيقونات وألوان مخصصة', 'panel' => 'rwh_social_panel', 'priority' => 4, 'description' => 'اختر أيقونة من المكتبة بدل الأيقونة الافتراضية، أو حدد لونًا لكل حساب (يتقدم على الألوان العامة وعلى «ألوان المنصات»).' ) );
	$i = 0;
	foreach ( rwh_socials() as $k => $d ) {
		$i++; $n = $i * 10;
		$short = preg_replace( '/\s*\(.*$/u', '', $d['label'] );
		$reg( 'sn_' . $k . '_lib', $S, 'icon', '', 'الأيقونة: ' . $short, array( 'allow_default' => true ) );
		$reg( 'sn_' . $k . '_color', $S, 'color', '', 'لون الأيقونة: ' . $short );
		$reg( 'sn_' . $k . '_bg', $S, 'color', '', 'لون الخلفية: ' . $short );
	}
	$S = 'rwh_social_custom';
	for ( $c = 1; $c <= rwh_social_custom_slots(); $c++ ) {
		$n = $c * 20 + 10;
		$reg( 'sc_c' . $c . '_lib', $S, 'icon', 'link', 'حساب ' . $c . ': الأيقونة' );
		$reg( 'sc_c' . $c . '_color', $S, 'color', '', 'حساب ' . $c . ': لون الأيقونة' );
		$reg( 'sc_c' . $c . '_bg', $S, 'color', '', 'حساب ' . $c . ': لون الخلفية' );
	}
}, 30 );

/* ---------- CSS الناتج ---------- */
add_action( 'wp_enqueue_scripts', function () {
	$css = '';
	$root = '';

	/* الشعارات */
	$lh = rwh_int( 'logo_height', 20, 150, 48 );
	$lm = rwh_int( 'logo_height_m', 20, 120, 40 );
	if ( $lh !== 48 ) { $css .= '.rw-logo img{max-height:' . $lh . 'px;}'; }
	if ( $lm !== 40 ) { $css .= '@media (max-width:1024px){.rw-logo img{max-height:' . $lm . 'px;}}'; }
	$fl = rwh_int( 'footer_logo_height', 20, 150, 40 );
	if ( $fl !== 40 ) { $css .= '.rw-footer .rw-footer-logo{max-height:' . $fl . 'px;}'; }

	/* التثبيت والزجاج */
	if ( ! rwh_bool( 'sticky', true ) ) { $css .= '.rw-header{position:static;}'; }
	$rgb = rwh_hex_rgb( rwh_header_hex() );
	if ( rwh_bool( 'glass', false ) ) {
		$op = rwh_int( 'glass_opacity', 10, 95, 70 );
		$bl = rwh_int( 'glass_blur', 2, 40, 14 );
		$bf = 'blur(' . $bl . 'px) saturate(160%)';
		$css .= '.rw-header{background:rgba(' . $rgb . ',' . number_format( $op / 100, 2, '.', '' ) . ');-webkit-backdrop-filter:' . $bf . ';backdrop-filter:' . $bf . ';}';
		$css .= '@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){.rw-header{background:rgba(' . $rgb . ',.96);}}';
		$css .= '@media (max-width:1024px){.rw-nav{background:rgba(' . $rgb . ',.97);}}';
	}

	/* الظل */
	if ( rwh_bool( 'shadow', true ) ) {
		$sc = rwh_color( 'shadow_color' ) ?: '#000000';
		$sa = rwh_int( 'shadow_opacity', 0, 100, 25 ) / 100;
		$sh = '0 ' . rwh_int( 'shadow_y', 0, 40, 6 ) . 'px ' . rwh_int( 'shadow_blur', 0, 80, 24 ) . 'px rgba(' . rwh_hex_rgb( $sc ) . ',' . number_format( $sa, 2, '.', '' ) . ')';
		$sel = rwh_mod( 'shadow_when', 'scroll' ) === 'always' ? '.rw-header' : '.rw-header.is-scrolled';
		$css .= $sel . '{box-shadow:' . $sh . ' !important;}';
	} else {
		$css .= '.rw-header,.rw-header.is-scrolled{box-shadow:none !important;}';
	}

	/* قائمة الجوال */
	$mm = '';
	$mm_bg = rwh_color( 'menu_m_bg' );
	$mm_op = rwh_int( 'menu_m_opacity', 0, 100, 100 );
	if ( $mm_op < 100 ) {
		$mm .= 'background:rgba(' . rwh_hex_rgb( $mm_bg ?: rwh_header_hex() ) . ',' . number_format( $mm_op / 100, 2, '.', '' ) . ');-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);';
	} elseif ( $mm_bg ) {
		$mm .= 'background:' . $mm_bg . ';';
	}
	$mm_w = rwh_int( 'menu_m_width', 40, 100, 100 );
	if ( $mm_w < 100 ) {
		$side = rwh_mod( 'menu_m_side', 'end' ) === 'start' ? 'start' : 'end';
		$mm .= 'inset-inline:auto;inset-inline-' . $side . ':0;width:' . $mm_w . '%;border-radius:0 0 12px 12px;';
	}
	if ( $mm !== '' ) { $css .= '@media (max-width:1024px){.rw-nav{' . $mm . '}}'; }
	if ( $mt = rwh_color( 'menu_m_text' ) ) { $css .= '@media (max-width:1024px){.rw-nav li>a{color:' . $mt . ';}}'; }

	/* التواصل */
	$root .= '--rwh-social-size:' . rwh_int( 'social_size', 14, 44, 22 ) . 'px;';
	if ( ( $v = rwh_int( 'sc_box', 110, 320, 190 ) ) !== 190 ) { $root .= '--rwh-social-box:' . rtrim( rtrim( number_format( $v / 100, 2, '.', '' ), '0' ), '.' ) . ';'; }
	if ( $c = rwh_color( 'social_color' ) ) { $root .= '--rwh-social-c:' . $c . ';'; }
	if ( $c = rwh_color( 'social_bg' ) )    { $root .= '--rwh-social-bg:' . $c . ';'; }
	if ( $c = rwh_color( 'social_hover' ) ) { $root .= '--rwh-social-hover:' . $c . ';'; }
	$hv = rwh_mod( 'sc_hover', 'color' );
	$tr = '.rw-social .rw-social__link{transition:transform .2s ease,box-shadow .2s ease,color .15s,background .15s;}';
	if ( $hv === 'lift' )   { $css .= $tr . '.rw-social .rw-social__link:hover{transform:translateY(-3px);box-shadow:0 6px 14px rgba(0,0,0,.25);}'; }
	if ( $hv === 'scale' )  { $css .= $tr . '.rw-social .rw-social__link:hover{transform:scale(1.14);}'; }
	if ( $hv === 'rotate' ) { $css .= $tr . '.rw-social .rw-social__link:hover{transform:rotate(-8deg) scale(1.08);}'; }
	if ( $hv === 'none' )   { $css .= '.rw-social .rw-social__link:hover{color:var(--rwh-social-c,var(--rwh-fallback,currentColor));}.rw-social.rw-social--circle .rw-social__link:hover,.rw-social.rw-social--square .rw-social__link:hover{background:var(--rwh-social-bg,var(--rw-primary));}'; }
	if ( $hv === 'lift' || $hv === 'scale' || $hv === 'rotate' ) { $css .= '@media (prefers-reduced-motion:reduce){.rw-social .rw-social__link:hover{transform:none;}}'; }

	$mode  = rwh_mod( 'sc_color_mode', 'custom' );
	$brand = rwh_social_brand_colors();
	if ( $mode === 'brand_icon' || $mode === 'brand_bg' ) {
		foreach ( rwh_social_items() as $it ) {
			$k = preg_replace( '/[^a-z0-9]/i', '', $it['key'] );
			if ( empty( $brand[ $k ] ) ) { continue; }
			$b = $brand[ $k ];
			$sel = '.rw-social .rw-social__link.rw-social__link--' . $k;
			if ( $mode === 'brand_icon' ) {
				$css .= $sel . ',' . $sel . ':hover{color:' . $b . ';}';
			} else {
				$l = '.rw-social__link.rw-social__link--' . $k;
				$css .= '.rw-social.rw-social--circle ' . $l . ',.rw-social.rw-social--square ' . $l . '{background:' . $b . ';color:#fff;}';
				$css .= '.rw-social.rw-social--circle ' . $l . ':hover,.rw-social.rw-social--square ' . $l . ':hover{background:' . $b . ';color:#fff;filter:brightness(1.12);}';
				$css .= '.rw-social:not(.rw-social--circle):not(.rw-social--square) .rw-social__link.rw-social__link--' . $k . ',.rw-social:not(.rw-social--circle):not(.rw-social--square) .rw-social__link.rw-social__link--' . $k . ':hover{color:' . $b . ';}';
			}
		}
	}


	/* الهيدر الشفاف: شفاف في الأعلى فوق الواجهة، وزجاجي بعد التمرير (الفئة is-scrolled من chrome.js) */
	if ( rwh_overlay_active() ) {
		$gop = rwh_int( 'glass_opacity', 10, 95, 70 );
		$gbl = rwh_int( 'glass_blur', 2, 40, 14 );
		$gbf = 'blur(' . $gbl . 'px) saturate(160%)';
		$pos = rwh_bool( 'sticky', true ) ? 'sticky' : 'relative';
		$pt  = function_exists( 'rw_home_num' ) ? rw_home_num( 'hero_pad', 0, 300 ) : null;
		$pt  = $pt === null ? 72 : (int) $pt;
		$css .= 'body.rw-header-overlay .rw-header{position:' . $pos . ';background:transparent;-webkit-backdrop-filter:none;backdrop-filter:none;border-bottom-color:transparent;box-shadow:none;margin-bottom:calc(var(--hdr-h,71px) * -1 - 1px);transition:background-color .3s ease,box-shadow .3s ease,border-color .3s ease,backdrop-filter .3s ease;}';
		$css .= 'body.rw-header-overlay .rw-header.is-scrolled{background:rgba(' . $rgb . ',' . number_format( $gop / 100, 2, '.', '' ) . ');-webkit-backdrop-filter:' . $gbf . ';backdrop-filter:' . $gbf . ';border-bottom-color:var(--rw-header-border);}';
		$css .= 'body.rw-header-overlay .rw-hero--home{padding-top:calc(' . $pt . 'px + var(--hdr-h,71px) + 1px);}';
		$css .= 'body.rw-header-overlay .rw-course .rw-chero{padding-top:calc(44px + var(--hdr-h,71px) + 1px);}';
		$css .= '@media (prefers-reduced-motion:reduce){body.rw-header-overlay .rw-header{transition:none;}}';
		$css .= '@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){body.rw-header-overlay .rw-header.is-scrolled{background:rgba(' . $rgb . ',.96);}}';
		if ( rwh_bool( 'shadow', true ) && rwh_mod( 'shadow_when', 'scroll' ) === 'always' ) { $css .= 'body.rw-header-overlay .rw-header:not(.is-scrolled){box-shadow:none !important;}'; }
	}

	/* ألوان مخصصة لكل حساب (تتقدم على ألوان المنصات) */
	foreach ( rwh_social_items() as $it ) {
		$k   = preg_replace( '/[^a-z0-9]/i', '', $it['key'] );
		$sel = '.rw-social .rw-social__link.rw-social__link--' . $k;
		$sq  = '.rw-social.rw-social--circle .rw-social__link.rw-social__link--' . $k;
		$sr  = '.rw-social.rw-social--square .rw-social__link.rw-social__link--' . $k;
		if ( ! empty( $it['color'] ) ) { $css .= $sel . ',' . $sel . ':hover{color:' . $it['color'] . ';}'; }
		if ( ! empty( $it['bg'] ) ) { $css .= $sq . ',' . $sr . ',' . $sq . ':hover,' . $sr . ':hover{background:' . $it['bg'] . ';}'; }
	}

	/* خطوط القائمة والشعار */
	$all_fonts = rwh_fonts();
	$gf = array();
	foreach ( rwh_font_parts() as $fk => $fp ) {
		$font   = (string) rwh_mod( 'fp_' . $fk . '_font', 'default' );
		$size   = rwh_int( 'fp_' . $fk . '_size', 0, 80, 0 );
		$weight = (string) rwh_mod( 'fp_' . $fk . '_weight', '' );
		$decl   = '';
		if ( $font !== 'default' && isset( $all_fonts[ $font ] ) ) {
			$decl .= 'font-family:' . rwh_font_stack( $font ) . ';';
			if ( $all_fonts[ $font ]['gf'] !== '' ) { $gf[ $all_fonts[ $font ]['gf'] ] = true; }
		}
		if ( $size > 0 ) { $decl .= 'font-size:' . $size . 'px;'; }
		if ( in_array( $weight, array( '400', '500', '600', '700', '800' ), true ) ) { $decl .= 'font-weight:' . (int) $weight . ';'; }
		if ( $decl !== '' ) { $css .= $fp[1] . '{' . $decl . '}'; }
	}
	if ( $gf ) { wp_enqueue_style( 'rewaq-font-header', 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', array_keys( $gf ) ) . '&display=swap', array(), null ); }

	/* شريط الإعلان */
	if ( rwh_bool( 'bar_show', false ) ) {
		$b = '';
		if ( $v = rwh_color( 'bar_bg' ) ) { $b .= 'background:' . $v . ';'; }
		if ( $v = rwh_color( 'bar_c' ) )  { $b .= 'color:' . $v . ';'; }
		if ( $b !== '' ) { $css .= '.rw-announce{' . $b . '}'; }
	}

	wp_add_inline_style( 'rewaq-style', ':root{' . $root . '}' . $css );
}, 25 );

/* ---------- صفحات الموقع الرئيسية في «المظهر ← القوائم» ----------
 * ووردبريس لا يعرض روابط أرشيف الأنواع (المساقات، الدقائق…) في شاشة القوائم، فنضيف لها صندوقًا جانبيًا يُضيفها كروابط. */
add_action( 'admin_head-nav-menus.php', function () {
	add_meta_box( 'rw-main-pages', 'الصفحات الرئيسية للموقع', 'rw_menu_main_pages_box', 'nav-menus', 'side', 'default' );
} );

function rw_menu_main_pages_box() {
	$items = array();
	$add   = function ( $label, $url ) use ( &$items ) { if ( $url ) { $items[ $label ] = $url; } };
	$t     = function_exists( 'rw_types' ) ? rw_types() : array();
	$add( 'الرئيسية', home_url( '/' ) );
	$add( 'المساقات', post_type_exists( 'rw_course' ) ? get_post_type_archive_link( 'rw_course' ) : '' );
	if ( function_exists( 'rw_groups_url' ) ) { $add( 'المجموعات', rw_groups_url() ); }
	if ( function_exists( 'rw_bags_url' ) )   { $add( 'الحقائب التعليمية', rw_bags_url() ); }
	$add( 'الدقائق العلمية', post_type_exists( 'rw_video' ) ? get_post_type_archive_link( 'rw_video' ) : '' );
	$add( 'الصوتيات', post_type_exists( 'rw_audio' ) ? get_post_type_archive_link( 'rw_audio' ) : '' );
	$add( 'الكتب', post_type_exists( 'rw_book' ) ? get_post_type_archive_link( 'rw_book' ) : ( ! empty( $t['book'] ) && post_type_exists( $t['book'] ) ? get_post_type_archive_link( $t['book'] ) : '' ) );
	?>
	<div id="posttype-rw-main-pages" class="posttypediv">
		<div class="tabs-panel tabs-panel-active"><ul class="categorychecklist form-no-clear">
		<?php $i = -1; foreach ( $items as $label => $url ) : ?>
			<li>
				<label class="menu-item-title"><input type="checkbox" class="menu-item-checkbox" name="menu-item[<?php echo (int) $i; ?>][menu-item-object-id]" value="<?php echo (int) $i; ?>"> <?php echo esc_html( $label ); ?></label>
				<input type="hidden" class="menu-item-type" name="menu-item[<?php echo (int) $i; ?>][menu-item-type]" value="custom">
				<input type="hidden" class="menu-item-title" name="menu-item[<?php echo (int) $i; ?>][menu-item-title]" value="<?php echo esc_attr( $label ); ?>">
				<input type="hidden" class="menu-item-url" name="menu-item[<?php echo (int) $i; ?>][menu-item-url]" value="<?php echo esc_url( $url ); ?>">
			</li>
		<?php $i--; endforeach; ?>
		</ul></div>
		<p class="button-controls wp-clearfix">
			<span class="add-to-menu"><input type="submit" class="button submit-add-to-menu right" value="إضافة إلى القائمة" name="add-post-type-menu-item" id="submit-posttype-rw-main-pages"><span class="spinner"></span></span>
		</p>
	</div>
	<?php
}

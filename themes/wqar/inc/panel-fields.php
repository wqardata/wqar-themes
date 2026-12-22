<?php
/**
 * لوحة الموقع: جسر «تخصيص».
 *
 * تقرأ اللوحة الأقسام والعناصر المسجّلة في «المظهر ← تخصيص» نفسها (بعد ترتيب customizer-organize.php)،
 * فلا يتكرر تعريف أي إعداد: الاسم والوصف والقيم المسموحة ودالة التنظيف كلها من مكانها الأصلي،
 * والحفظ يمر بـ WP_Customize_Setting::save() نفسها (تنظيف + تحقق + الصلاحية)، فتبقى «تخصيص» تعمل كما هي.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** مدير «تخصيص» مستقل للقراءة والحفظ (لا معاينة ولا مسودات). */
function wqp_cz() {
	static $m = null;
	if ( $m ) { return $m; }
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$m = new WP_Customize_Manager( array( 'settings_previewed' => false, 'components' => array() ) );
	do_action( 'customize_register', $m );
	/* لا نستدعي prepare_controls(): فهي تحذف من قائمة المدير الأقسامَ الموجودة داخل لوحات. نبني خريطتنا بأنفسنا. */
	return $m;
}

/** خريطة كل الأقسام وعناصرها مرتبة بالأولوية (مرة واحدة لكل طلب). */
function wqp_cz_map() {
	static $map = null;
	if ( $map !== null ) { return $map; }
	$m   = wqp_cz();
	$cmp = function ( $a, $b ) {
		return (int) $a->priority === (int) $b->priority ? (int) $a->instance_number - (int) $b->instance_number : (int) $a->priority - (int) $b->priority;
	};
	$map = array( 'sections' => $m->sections(), 'controls' => array() );
	foreach ( $m->controls() as $c ) {
		if ( isset( $map['sections'][ $c->section ] ) ) { $map['controls'][ $c->section ][] = $c; }
	}
	foreach ( $map['controls'] as &$list ) { usort( $list, $cmp ); }
	unset( $list );
	return $map;
}
function wqp_cz_get_section( $id ) {
	$map = wqp_cz_map();
	return isset( $map['sections'][ $id ] ) ? $map['sections'][ $id ] : null;
}

/** عناصر قسم مرتبة، مع استبعاد ما لا يملك المستخدم صلاحيته. */
function wqp_cz_section_controls( $section_id, $only = null, $skip = array() ) {
	$map = wqp_cz_map();
	$sec = wqp_cz_get_section( $section_id );
	if ( ! $sec || ! $sec->check_capabilities() ) { return array(); }
	$out = array();
	foreach ( isset( $map['controls'][ $section_id ] ) ? $map['controls'][ $section_id ] : array() as $c ) {
		if ( ! $c->check_capabilities() ) { continue; }
		$sid = ( $c->setting instanceof WP_Customize_Setting ) ? $c->setting->id : '';
		/* العناوين الفاصلة بلا إعداد تُختار برقم العنصر نفسه */
		if ( is_array( $only ) && ! in_array( $sid, $only, true ) && ! in_array( $c->id, $only, true ) ) { continue; }
		if ( ( $sid && in_array( $sid, $skip, true ) ) || in_array( $c->id, $skip, true ) ) { continue; }
		$out[] = $c;
	}
	return $out;
}

/** أقسام لوحة «تخصيص» مرتبة. */
function wqp_cz_panel_sections( $panel_id ) {
	$m = wqp_cz();
	$p = $m->get_panel( $panel_id );
	if ( ! $p || ! $p->check_capabilities() ) { return array(); }
	$secs = array_values( array_filter( wqp_cz_map()['sections'], function ( $s ) use ( $panel_id ) { return $s->panel === $panel_id && $s->check_capabilities(); } ) );
	usort( $secs, function ( $a, $b ) { return (int) $a->priority - (int) $b->priority; } );
	return $secs;
}

/** حقل واحد بحسب نوعه. $i رقمه في النموذج، و$form رقم النموذج في الصفحة (معرّف الحقل لا يتكرر بين النماذج). */
function wqp_cz_field( $c, $i, $form = 0 ) {
	$s = ( $c->setting instanceof WP_Customize_Setting ) ? $c->setting : null; /* عنوان مجموعة بلا إعداد: setting نص لا كائن */
	$label = (string) $c->label;
	$desc  = (string) $c->description;
	if ( ! $s ) { /* عنصر بلا إعداد: عنوان أو ملاحظة */
		if ( $label || $desc ) {
			echo '<div class="wqp-note">' . ( $label ? '<strong>' . esc_html( $label ) . '</strong>' : '' ) . ( $desc ? '<p>' . wp_kses_post( $desc ) . '</p>' : '' ) . '</div>';
		}
		return;
	}
	$val   = $s->value();
	$name  = 'wqp_f[' . (int) $i . ']';
	$fid   = 'wqp-f-' . (int) $form . '-' . (int) $i;
	$attrs = '';
	foreach ( (array) $c->input_attrs as $k => $v ) { if ( is_scalar( $v ) ) { $attrs .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"'; } }
	$type = $c->type;
	/* الصور: القصّ والوسائط تحفظ رقم المرفق، والرفع/الصورة العادية تحفظ الرابط */
	if ( $c instanceof WP_Customize_Color_Control ) { $type = 'color'; }
	elseif ( $c instanceof WP_Customize_Cropped_Image_Control ) { $type = 'media_id'; }
	elseif ( $c instanceof WP_Customize_Upload_Control ) { $type = 'image_url'; }
	elseif ( $c instanceof WP_Customize_Media_Control ) { $type = 'media_id'; }

	echo '<div class="wqp-field wqp-field--' . esc_attr( $type ) . '" id="f-' . esc_attr( sanitize_html_class( $s->id ) ) . '">';
	echo '<input type="hidden" name="wqp_id[' . (int) $i . ']" value="' . esc_attr( $s->id ) . '">';
	$lab = function () use ( $label, $fid ) { if ( $label !== '' ) { echo '<label class="wqp-label" for="' . esc_attr( $fid ) . '">' . esc_html( $label ) . '</label>'; } };
	$dsc = function () use ( $desc ) { if ( $desc !== '' ) { echo '<p class="wqp-desc">' . wp_kses_post( $desc ) . '</p>'; } };

	switch ( $type ) {
		case 'checkbox':
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="">';
			echo '<label class="wqp-check"><input type="checkbox" id="' . esc_attr( $fid ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $val ), true, false ) . '> <span>' . esc_html( $label ) . '</span></label>';
			$dsc();
			break;
		case 'radio':
			$lab(); $dsc();
			echo '<div class="wqp-radios">';
			foreach ( (array) $c->choices as $k => $t ) {
				echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( (string) $val, (string) $k, false ) . '> ' . esc_html( $t ) . '</label>';
			}
			echo '</div>';
			break;
		case 'select':
			$lab(); $dsc();
			echo '<select id="' . esc_attr( $fid ) . '" name="' . esc_attr( $name ) . '"' . $attrs . '>';
			foreach ( (array) $c->choices as $k => $t ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $val, (string) $k, false ) . '>' . esc_html( $t ) . '</option>';
			}
			echo '</select>';
			break;
		case 'textarea':
			$lab(); $dsc();
			echo '<textarea id="' . esc_attr( $fid ) . '" name="' . esc_attr( $name ) . '" rows="4"' . $attrs . '>' . esc_textarea( (string) $val ) . '</textarea>';
			break;
		case 'dropdown-pages':
			$lab(); $dsc();
			echo wp_dropdown_pages( array( 'name' => $name, 'id' => $fid, 'echo' => 0, 'show_option_none' => '— اختر —', 'option_none_value' => '0', 'selected' => (int) $val ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- مخرجات ووردبريس
			break;
		case 'color':
			$lab(); $dsc();
			$def = is_string( $s->default ) ? $s->default : '';
			echo '<div class="wqp-color" data-wqp-color>';
			echo '<input type="color" value="' . esc_attr( preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $val ) ? $val : ( preg_match( '/^#[0-9a-fA-F]{6}$/', $def ) ? $def : '#000000' ) ) . '" aria-label="' . esc_attr( $label ) . '">';
			echo '<input type="text" id="' . esc_attr( $fid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '" dir="ltr" placeholder="' . esc_attr( $def !== '' ? $def : 'افتراضي' ) . '" spellcheck="false">';
			echo '<button type="button" class="wqp-btn wqp-btn--ghost" data-wqp-clear>الافتراضي</button>';
			echo '</div>';
			break;
		case 'image_url':
		case 'media_id':
			$lab(); $dsc();
			$url = $type === 'media_id' ? ( (int) $val > 0 ? (string) wp_get_attachment_image_url( (int) $val, 'medium' ) : '' ) : (string) $val;
			echo '<div class="wqp-media" data-wqp-media data-store="' . ( $type === 'media_id' ? 'id' : 'url' ) . '">';
			echo '<input type="hidden" id="' . esc_attr( $fid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '">';
			echo '<img src="' . esc_url( $url ) . '" alt=""' . ( $url ? '' : ' hidden' ) . '>';
			echo '<button type="button" class="wqp-btn" data-wqp-pick>اختيار صورة</button> <button type="button" class="wqp-btn wqp-btn--ghost" data-wqp-remove' . ( $url ? '' : ' hidden' ) . '>إزالة</button>';
			echo '</div>';
			break;
		case 'wqar_icon_picker':
			$lab(); $dsc();
			echo '<div class="wqp-icons" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
			if ( ! empty( $c->allow_default ) ) {
				echo '<label class="wqp-icons__i wqp-icons__def"><input type="radio" name="' . esc_attr( $name ) . '" value=""' . checked( (string) $val, '', false ) . '><span>افتراضي</span></label>';
			}
			if ( function_exists( 'wqar_icon_library' ) ) {
				foreach ( wqar_icon_library() as $key => $it ) {
					echo '<label class="wqp-icons__i" title="' . esc_attr( $it['label'] ) . '"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $key ) . '"' . checked( (string) $val, (string) $key, false ) . '><span><svg viewBox="0 0 24 24" aria-hidden="true">' . $it['svg'] . '</svg></span></label>'; // phpcs:ignore -- svg من مكتبة القالب الثابتة
				}
			}
			echo '</div>';
			break;
		default:
			$lab(); $dsc();
			$it = in_array( $type, array( 'text', 'url', 'email', 'number', 'range', 'tel', 'date', 'time', 'search' ), true ) ? $type : 'text';
			$dir = in_array( $it, array( 'url', 'email', 'number', 'range', 'tel' ), true ) ? ' dir="ltr"' : '';
			echo '<input type="' . esc_attr( $it ) . '" id="' . esc_attr( $fid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( is_scalar( $val ) ? (string) $val : '' ) . '"' . $dir . $attrs . '>';
	}
	echo '</div>';
}

/** نموذج قسم «تخصيص» واحد (بطاقة) يُحفظ وحده. */
function wqp_cz_section_form( $title, $desc, $controls, $return, $id = '' ) {
	if ( ! $controls ) { return; }
	static $form = 0; $form++;
	$id = 'cz-' . sanitize_html_class( $id !== '' ? $id : (string) $form );
	echo '<section class="wqp-card" id="' . esc_attr( $id ) . '">';
	echo '<header class="wqp-card__head"><h2>' . esc_html( $title ) . '</h2>' . ( $desc ? '<p>' . wp_kses_post( $desc ) . '</p>' : '' ) . '</header>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wqp-form">';
	echo '<input type="hidden" name="action" value="wqp_cz_save">';
	wp_nonce_field( 'wqp_cz_save' );
	echo '<input type="hidden" name="wqp_return" value="' . esc_attr( $return . '#' . $id ) . '">';
	echo '<div class="wqp-fields">';
	foreach ( $controls as $i => $c ) { wqp_cz_field( $c, $i, $form ); }
	echo '</div><div class="wqp-actions"><button type="submit" class="wqp-btn wqp-btn--primary">حفظ</button></div></form></section>';
}

/* ---------- الحفظ ---------- */
add_action( 'admin_post_wqp_cz_save', function () {
	if ( ! current_user_can( 'edit_theme_options' ) || ! wqp_can() ) { wp_die( 'غير مصرّح.', 403 ); }
	check_admin_referer( 'wqp_cz_save' );
	$m    = wqp_cz();
	$ids  = isset( $_POST['wqp_id'] ) && is_array( $_POST['wqp_id'] ) ? wp_unslash( $_POST['wqp_id'] ) : array();
	$vals = isset( $_POST['wqp_f'] ) && is_array( $_POST['wqp_f'] ) ? wp_unslash( $_POST['wqp_f'] ) : array();
	$post = array();
	foreach ( $ids as $i => $id ) {
		$id = (string) $id;
		$setting = $m->get_setting( $id );
		/* فقط إعدادات مسجّلة في «تخصيص» يملك المستخدم صلاحيتها */
		if ( ! $setting || ! $setting->check_capabilities() ) { continue; }
		$v = isset( $vals[ $i ] ) ? $vals[ $i ] : '';
		if ( is_array( $v ) ) { continue; }
		$v = (string) $v;
		/* ما لم يتغير لا يُحفظ (كما في «تخصيص»): وإلا ثُبّتت القيم الافتراضية، فتفقد الألوان «التابعة» لغيرها تبعيتها */
		$cur = $setting->value();
		if ( is_bool( $cur ) ? ( $cur === ( $v !== '' && $v !== '0' ) ) : ( is_scalar( $cur ) && (string) $cur === $v ) ) { continue; }
		$post[ $id ] = $v;
	}
	$errors = array();
	if ( $post ) {
		foreach ( $post as $id => $v ) { $m->set_post_value( $id, $v ); }
		$valid = $m->validate_setting_values( $post );
		foreach ( $post as $id => $v ) {
			if ( isset( $valid[ $id ] ) && is_wp_error( $valid[ $id ] ) ) {
				$c = $m->get_control( $id );
				$errors[] = ( $c && $c->label ? $c->label : $id ) . ': ' . $valid[ $id ]->get_error_message();
				continue;
			}
			$m->get_setting( $id )->save();
		}
		do_action( 'customize_save_after', $m ); /* ما يتبع الحفظ في القالب (مثل مزامنة حماية الصور) */
	}
	wqp_flash( $errors ? array( 'error', 'لم يُحفظ بعض الحقول: ' . implode( ' — ', $errors ) ) : array( 'ok', 'حُفظت التغييرات.' ) );
	wp_safe_redirect( wqp_return_url( admin_url( 'customize.php' ) ) );
	exit;
} );

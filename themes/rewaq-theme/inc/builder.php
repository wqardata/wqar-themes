<?php
/**
 * منشئ الدروس: نافذة مخصصة بملء الشاشة خارج محرر ووردبريس (admin.php?page=rw-builder&course=ID).
 * منهج من وحدات ودروس، والدرس نوعه: فيديو، صوت، ملف، صورة، اختبار، أو نص. المصدر رفع من المكتبة أو رابط.
 * كل درس يُحفظ كمقال rw_lesson تابع للمساق. الحفظ بـ Ajax من النافذة نفسها، ولا علاقة لهذا الملف بـ LearnPress.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_lesson_types() {
	return array( 'audio' => 'صوت', 'video' => 'فيديو', 'file' => 'ملف', 'image' => 'صورة', 'quiz' => 'اختبار', 'text' => 'نص' );
}


/** يحوّل الأرقام العربية والفارسية إلى لاتينية (للمدة وغيرها) */
function rw_ar_digits( $s ) {
	return strtr( (string) $s, array(
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
	) );
}

/** قيمة نصية آمنة من مصفوفة واردة (تتجاهل المصفوفات والكائنات) */
function rw_builder_str( $a, $k ) {
	return ( is_array( $a ) && isset( $a[ $k ] ) && is_scalar( $a[ $k ] ) ) ? (string) $a[ $k ] : '';
}

/** وضع المساق: مكتمل (انتهى محتواه) أو متجدد (تُضاف إليه دروس باستمرار). الفارغ = لا يُعرض */
function rw_course_modes() {
	return array( 'complete' => 'مكتمل', 'renewing' => 'متجدد' );
}

function rw_levels() {
	return array( '' => 'غير محدد', 'beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'advanced' => 'متقدم' );
}

function rw_builder_list_url() {
	return admin_url( 'admin.php?page=rw-courses' );
}

function rw_builder_url( $course_id ) {
	return add_query_arg( array( 'page' => 'rw-builder', 'course' => (int) $course_id ), admin_url( 'admin.php' ) );
}

/** رابط «إضافة درس» (من الشريط العلوي مثلًا): يفتح إدارة التعليم ونافذة درس جديد، والمساق يُختار من داخلها */
function rw_new_lesson_url( $course_id = 0 ) {
	$a = array( 'page' => 'rw-builder', 'new_lesson' => 1 );
	if ( $course_id ) { $a['course'] = (int) $course_id; }
	return add_query_arg( $a, admin_url( 'admin.php' ) );
}

/** المساقات التي يستطيع المستخدم الحالي تحريرها (لقائمة اختيار المساق في نافذة درس جديد) */
function rw_builder_editable_courses() {
	$out   = array();
	$posts = get_posts( array( 'post_type' => 'rw_course', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 300, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
	foreach ( $posts as $p ) {
		if ( ! current_user_can( 'edit_post', $p->ID ) ) { continue; }
		$t = trim( (string) $p->post_title );
		$out[] = array( 'id' => (int) $p->ID, 'title' => $t !== '' ? $t : 'مساق بلا عنوان', 'url' => rw_new_lesson_url( $p->ID ) );
	}
	return $out;
}

/** مساق الصفحة: المحدد في الرابط، وإن جاء الطلب من «إضافة درس» بلا مساق فآخر مساق عُدِّل يمكن للمستخدم تحريره */
function rw_builder_page_course() {
	$c = rw_builder_course_from_request();
	if ( $c || empty( $_GET['new_lesson'] ) || ! empty( $_GET['course'] ) ) { return $c; }
	$posts = get_posts( array( 'post_type' => 'rw_course', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 30, 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true ) );
	foreach ( $posts as $p ) { if ( current_user_can( 'edit_post', $p->ID ) ) { return $p; } }
	return null;
}

/* ---------- نقاط الدخول إلى النافذة ---------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'rw_builder', 'منهج المساق (وحدات ودروس)', 'rw_builder_box', 'rw_course', 'normal', 'high' );
} );

function rw_builder_box( $post ) {
	if ( $post->post_status === 'auto-draft' ) {
		echo '<p>احفظ المساق كمسودة أولًا (زر «حفظ مسودة»)، ثم يظهر هنا زر فتح إدارة التعليم.</p>';
		return;
	}
	$n = count( rw_builder_load( $post->ID ) );
	$cnt = (int) ( new WP_Query( array( 'post_type' => 'rw_lesson', 'post_status' => 'any', 'post_parent' => $post->ID, 'fields' => 'ids', 'posts_per_page' => 1, 'no_found_rows' => false ) ) )->found_posts; /* عدد الدروس */
	echo '<p>' . ( $cnt ? esc_html( sprintf( 'في هذا المساق %d وحدة و%d درس.', $n, $cnt ) ) : 'لم تُضف دروس بعد.' ) . '</p>';
	echo '<p><a class="button button-primary button-hero" href="' . esc_url( rw_builder_url( $post->ID ) ) . '">فتح إدارة التعليم</a></p>';
	echo '<p class="description">تُفتح إدارة التعليم في نافذة مخصصة بملء الشاشة، ويحفظ الدروس من داخله مباشرة دون الحاجة إلى «تحديث» المساق.</p>';
}

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( $post->post_type === 'rw_course' && current_user_can( 'edit_post', $post->ID ) ) {
		$actions['rw_builder'] = '<a href="' . esc_url( rw_builder_url( $post->ID ) ) . '">إدارة التعليم</a>';
	}
	return $actions;
}, 10, 2 );

/* ---------- الصفحة (مخفية من القائمة) ---------- */
/* صفحة مخفية بلا قائمة أم: نوع المساق نفسه مسجَّل داخل قائمة «الاستيراد»، فلا يصلح أن يكون أبًا لها (كان يظهر «غير مسموح لك الوصول»). */
add_action( 'admin_menu', function () {
	add_submenu_page( null, 'إدارة التعليم', 'إدارة التعليم', 'edit_posts', 'rw-builder', 'rw_builder_page' );
} );
/* إبقاء قائمة «المساقات» مضاءة أثناء العمل داخل إدارة التعليم */
add_filter( 'parent_file', function ( $parent ) {
	return ( isset( $_GET['page'] ) && $_GET['page'] === 'rw-builder' ) ? 'rw-courses' : $parent;
} );
add_filter( 'submenu_file', function ( $file ) {
	return ( isset( $_GET['page'] ) && $_GET['page'] === 'rw-builder' ) ? 'rw-courses' : $file;
} );
add_action( 'admin_head', function () {
	echo '<style>#adminmenu a[href$="page=rw-builder"]{display:none!important}</style>';
} );

function rw_builder_course_from_request() {
	$cid = isset( $_REQUEST['course'] ) ? (int) $_REQUEST['course'] : 0;
	$c   = $cid ? get_post( $cid ) : null;
	return ( $c && $c->post_type === 'rw_course' && current_user_can( 'edit_post', $cid ) ) ? $c : null;
}

function rw_builder_page() {
	$c = rw_builder_page_course();
	if ( ! $c && ! empty( $_GET['new_lesson'] ) && empty( $_GET['course'] ) ) {
		wp_die( 'لا يوجد مساق تستطيع إضافة درس إليه. أنشئ مساقًا أولًا من <a href="' . esc_url( rw_builder_list_url() ) . '">قائمة المساقات</a>.' );
	}
	if ( ! $c ) { wp_die( 'المساق غير موجود أو لا تملك صلاحية تحريره.' ); }
	echo '<div id="rwb-app" dir="rtl"><p style="padding:40px">جارٍ التحميل…</p></div>';
}

/** حالة المساق كنص عربي */
function rw_builder_status_label( $c ) {
	switch ( $c->post_status ) {
		case 'publish': return 'منشور';
		case 'future':  return 'مجدول';
		case 'private': return 'خاص';
		case 'pending': return 'بانتظار المراجعة';
		default:        return 'مسودة';
	}
}

/** تصنيفات المساق (المجموعات والحقائب) بقوائمها الكاملة */
function rw_builder_taxes() {
	$out = array();
	foreach ( array( 'rw_group', 'rw_bag', 'rw_tag' ) as $tax ) {
		$o = get_taxonomy( $tax );
		if ( ! $o ) { continue; }
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		$list  = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$list[] = array( 'id' => (int) $t->term_id, 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 'parent' => (int) $t->parent );
			}
		}
		$out[ $tax ] = array(
			'label'      => $o->labels->name,
			'can_add'    => current_user_can( $o->cap->edit_terms ),
			'can_assign' => current_user_can( $o->cap->assign_terms ),
			'terms'      => $list,
		);
	}
	return $out;
}

/** بيانات المساق التي يحررها تبويبا «نظرة عامة» و«الإعدادات» */
function rw_builder_course_data( $c ) {
	$id       = (int) $c->ID;
	$thumb_id = (int) get_post_thumbnail_id( $id );
	$st       = $c->post_status;
	$vis      = 'public';
	if ( $st === 'private' ) { $vis = 'private'; } elseif ( $c->post_password !== '' ) { $vis = 'password'; }
	$status = in_array( $st, array( 'publish', 'future', 'private' ), true ) ? 'publish' : ( $st === 'pending' ? 'pending' : 'draft' );
	$base   = function_exists( 'rw_slugs' ) ? trailingslashit( home_url( rw_slugs()['course'] ) ) : trailingslashit( home_url() );
	$terms  = array();
	foreach ( array( 'rw_group', 'rw_bag', 'rw_tag' ) as $tax ) {
		$ids = wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) );
		$terms[ $tax ] = is_wp_error( $ids ) ? array() : array_map( 'intval', $ids );
	}
	$pto = get_post_type_object( 'rw_course' );
	return array(
		'id'         => $id,
		'title'      => (string) $c->post_title,
		'content'    => (string) $c->post_content,
		'excerpt'    => (string) $c->post_excerpt,
		'slug'       => (string) $c->post_name,
		'base'       => $base,
		'status'     => $status,
		'vis'        => $vis,
		'password'   => (string) $c->post_password,
		'date'       => mysql2date( 'Y-m-d\TH:i', $c->post_date, false ),
		'label'      => rw_builder_status_label( $c ),
		'thumb'      => array( 'id' => $thumb_id, 'url' => $thumb_id ? (string) wp_get_attachment_image_url( $thumb_id, 'medium' ) : '' ),
		'terms'      => $terms,
		'level'      => (string) get_post_meta( $id, '_rw_level', true ),
		'mode'       => (string) get_post_meta( $id, '_rw_mode', true ),
		'price'      => (string) get_post_meta( $id, '_rw_price', true ),
		'access'     => (string) get_post_meta( $id, '_rw_access', true ),
		'opts'       => rw_opts( $id ),
		'author'     => (int) $c->post_author,
		'canPublish' => $pto ? current_user_can( $pto->cap->publish_posts ) : false,
		'edit'       => get_edit_post_link( $id, 'raw' ),
		'view'       => $st === 'publish' ? get_permalink( $c ) : get_preview_post_link( $c ),
	);
}

add_action( 'admin_enqueue_scripts', function () {
	if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'rw-builder' ) return;
	$c = rw_builder_page_course();
	if ( ! $c ) return;
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_media();
	wp_enqueue_editor();
	$vj = (string) @filemtime( get_template_directory() . '/assets/builder.js' ); $vc = (string) @filemtime( get_template_directory() . '/assets/builder.css' ); /* رقم الإصدار من وقت تعديل الملف فلا يبقى المتصفح أو الكاش على نسخة قديمة */
	wp_enqueue_style( 'rewaq-builder', get_template_directory_uri() . '/assets/builder.css', array(), $vc ?: $v );
	wp_enqueue_script( 'rewaq-cert-editor', get_template_directory_uri() . '/assets/cert-editor.js', array( 'jquery' ), $vj ?: $v, true );
	wp_enqueue_script( 'rewaq-builder', get_template_directory_uri() . '/assets/builder.js', array( 'jquery', 'jquery-ui-sortable', 'editor', 'rewaq-cert-editor' ), $vj ?: $v, true );
	wp_add_inline_script( 'rewaq-builder', 'window.RW_BUILDER=' . wp_json_encode( array(
		'types'   => rw_lesson_types(),
		'levels'  => rw_levels(),
		'modes'   => rw_course_modes(),
		'data'    => rw_builder_load( $c->ID ),
		'rev'     => (string) get_post_meta( $c->ID, '_rw_rev', true ),
		'course'  => rw_builder_course_data( $c ),
		'taxes'   => rw_builder_taxes(),
		'units'   => array_map( function ( $u ) { return $u[0]; }, rw_dur_units() ),
		'actions' => rw_repurchase_actions(),
		'authors' => rw_builder_authors(),
		'cert'    => rw_builder_global_cert(),
		'canAuthor' => current_user_can( 'edit_others_posts' ),
		'listUrl' => rw_builder_list_url(),
		'newLesson' => ! empty( $_GET['new_lesson'] ),
		'courses' => rw_builder_editable_courses(),
		'site'    => array( 'name' => get_bloginfo( 'name' ), 'logo' => ( get_theme_mod( 'custom_logo' ) ? (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' ) : (string) get_site_icon_url( 96 ) ) ),
		'user'    => array( 'name' => wp_get_current_user()->display_name, 'avatar' => get_avatar_url( get_current_user_id(), array( 'size' => 80 ) ) ),
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'rw_builder' ),
	), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
} );

/** درس نصي قديم فيه مشغّل Drive مضمّن: يعيد video أو audio بحسب mimeType الملف (يحتاج مفتاح Drive API؛ النتيجة محفوظة)، وإلا فارغًا */
function rw_builder_drive_kind( $lesson_id ) {
	static $calls = 0;
	$html = (string) get_post_field( 'post_content', $lesson_id );
	if ( ! preg_match( '~<iframe\b[^>]*?\bsrc\s*=\s*(["\'])([^"\']*drive\.google\.com[^"\']*)\1~i', $html, $m ) ) { return ''; }
	$u = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );
	if ( ! preg_match( '~drive\.google\.com/(?:file/(?:u/\d+/)?d/|(?:open|uc)\?(?:[^#]*&)?id=)([A-Za-z0-9_-]+)~', $u, $mm ) ) { return ''; }
	$fid  = $mm[1];
	$mime = (string) get_post_meta( $lesson_id, '_rw_drive_mime', true );
	if ( $mime === '' ) {
		if ( $calls >= 30 || rw_drive_api_key() === '' ) { return ''; } /* حد للطلبات في التحميل الواحد */
		$calls++;
		$mime = rw_fetch_drive_mime( $fid );
		if ( $mime === '' ) { return ''; }
		update_post_meta( $lesson_id, '_rw_drive_mime', $mime );
	}
	if ( strpos( $mime, 'video/' ) === 0 ) { return 'video'; }
	if ( strpos( $mime, 'audio/' ) === 0 ) { return 'audio'; }
	return '';
}

/** هل يُعرض وصف/محتوى الدرس؟ النصي والاختبار دائمًا؛ وغيرهما (فيديو، صوت…) مخفي افتراضيًا ولا يظهر إلا إذا فُعّل زر «إظهار وصف / محتوى» في تحرير الدرس */
function rw_lesson_show_desc( $lesson_id, $kind = '', $content = null ) {
	$kind = $kind !== '' ? $kind : (string) get_post_meta( $lesson_id, '_rw_kind', true );
	if ( $kind === 'text' || $kind === 'quiz' ) { return true; }
	return (string) get_post_meta( $lesson_id, '_rw_showdesc', true ) === '1';
}

/** تنقية محتوى الدرس/المساق عند الحفظ دون حذف المرفقات المضمّنة: wp_kses_post وحدها تحذف iframe/object/embed/audio/video نهائيًا.
 * من يملك unfiltered_html يُحفظ محتواه كما هو، وغيره يُسمح له بهذه الوسوم بخصائص آمنة فقط. */
function rw_builder_clean_html( $html ) {
	$html = (string) $html;
	if ( current_user_can( 'unfiltered_html' ) ) { return $html; }
	$common = array( 'class' => true, 'id' => true, 'style' => true, 'title' => true, 'width' => true, 'height' => true );
	/* الإطارات بلا style: حتى لا يُمدّ إطار خارجي فوق الصفحة كلها ويعرض نموذج دخول مزيّف */
	$frame  = array( 'class' => true, 'id' => true, 'title' => true, 'width' => true, 'height' => true );
	$allowed = array_merge( wp_kses_allowed_html( 'post' ), array(
		'iframe' => $frame + array( 'src' => true, 'allow' => true, 'allowfullscreen' => true, 'loading' => true, 'referrerpolicy' => true, 'frameborder' => true ),
		'object' => $frame + array( 'data' => true, 'type' => true ),
		'embed'  => $frame + array( 'src' => true, 'type' => true ),
		'audio'  => $common + array( 'src' => true, 'controls' => true, 'preload' => true ),
		'video'  => $common + array( 'src' => true, 'controls' => true, 'preload' => true, 'poster' => true, 'playsinline' => true ),
		'source' => array( 'src' => true, 'type' => true ),
	) );
	$html = wp_kses( $html, $allowed );
	/* الإطارات والتضمينات من المواقع المسموحة فقط؛ غيرها يُحذف عند الحفظ */
	return preg_replace_callback( '#<(iframe|embed|object)\b[^>]*>#i', function ( $m ) {
		$attr = strtolower( $m[1] ) === 'object' ? 'data' : 'src';
		if ( ! preg_match( '#\s' . $attr . '\s*=\s*(["\'])(.*?)\1#is', $m[0], $s ) ) { return ''; }
		return rw_builder_embed_host_ok( html_entity_decode( $s[2], ENT_QUOTES ) ) ? $m[0] : '';
	}, $html );
}

/** هل مصدر الإطار من موقع مسموح؟ (الموقع نفسه، Drive، يوتيوب، فيميو، SoundCloud). أضف غيرها بالفلتر rw_embed_hosts. */
function rw_builder_embed_host_ok( $url ) {
	$url = trim( (string) $url );
	if ( $url === '' ) { return false; }
	if ( strpos( $url, '//' ) === 0 ) { $url = 'https:' . $url; }
	if ( $url[0] === '/' ) { return true; } /* رابط نسبي على الموقع نفسه */
	$p = wp_parse_url( $url );
	if ( empty( $p['host'] ) || empty( $p['scheme'] ) || ! in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true ) ) { return false; }
	$host  = strtolower( $p['host'] );
	$hosts = (array) apply_filters( 'rw_embed_hosts', array(
		(string) wp_parse_url( home_url(), PHP_URL_HOST ),
		'drive.google.com', 'docs.google.com',
		'youtube.com', 'youtube-nocookie.com', 'youtu.be',
		'vimeo.com',
		'soundcloud.com',
	) );
	foreach ( $hosts as $h ) {
		$h = strtolower( preg_replace( '/^www\./i', '', trim( (string) $h ) ) );
		if ( $h !== '' && ( $host === $h || substr( $host, -strlen( '.' . $h ) ) === '.' . $h ) ) { return true; }
	}
	return false;
}

/** روابط الملفات المرفقة المسندة لدرس (من المنشئ) → JSON جاهز للحفظ (مُهرَّب) أو نص فارغ */
function rw_builder_clean_mats( $in ) {
	$out = array();
	foreach ( is_array( $in ) ? $in : array() as $u ) {
		if ( ! is_scalar( $u ) ) { continue; }
		$u = esc_url_raw( trim( (string) $u ) );
		if ( $u !== '' ) { $out[] = $u; }
	}
	$out = array_slice( array_values( array_unique( $out ) ), 0, 50 );
	return $out ? wp_slash( wp_json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) : '';
}

/** روابط ملفات المساق المرفقة المسندة لدرس: من ميتا الدرس، مع دعم الصيغة السابقة (قائمة الدروس داخل الملف) */
function rw_lesson_mat_urls( $lesson_id, $course_id = 0 ) {
	$urls = json_decode( (string) get_post_meta( $lesson_id, '_rw_mats', true ), true );
	$urls = is_array( $urls ) ? array_map( 'strval', $urls ) : array();
	$cid  = $course_id ?: (int) wp_get_post_parent_id( $lesson_id );
	if ( $cid && function_exists( 'rw_opts' ) ) {
		foreach ( (array) rw_opts( $cid )['materials'] as $m ) {
			if ( ! empty( $m['u'] ) && ! empty( $m['l'] ) && in_array( (int) $lesson_id, array_map( 'intval', (array) $m['l'] ), true ) ) { $urls[] = esc_url_raw( $m['u'] ); }
		}
	}
	return array_values( array_unique( $urls ) );
}

/** يقرأ دروس المساق الحالية ويحوّلها إلى بنية الواجهة (مع الوحدات الفارغة المحفوظة) */
function rw_builder_load( $course_id ) {
	$ids = get_posts( array(
		'post_type' => 'rw_lesson', 'post_status' => 'any', 'post_parent' => $course_id,
		'posts_per_page' => -1, 'orderby' => 'menu_order ID', 'order' => 'ASC', 'fields' => 'ids', 'no_found_rows' => true,
	) );
	$types = rw_lesson_types();
	$secs  = array();
	foreach ( $ids as $id ) {
		$so   = (int) get_post_meta( $id, '_rw_section_order', true );
		$kind = (string) get_post_meta( $id, '_rw_kind', true );
		$type = isset( $types[ $kind ] ) ? $kind : 'text';
		if ( ! isset( $secs[ $so ] ) ) {
			$secs[ $so ] = array( 'title' => (string) get_post_meta( $id, '_rw_section', true ), 'desc' => '', 'items' => array() );
		}
		$quiz = json_decode( (string) get_post_meta( $id, '_rw_quiz', true ), true );
		$secs[ $so ]['items'][] = array(
			'id'      => (int) $id,
			'type'    => $type,
			'title'   => (string) get_post_field( 'post_title', $id ),
			'desc'    => get_post_field( 'post_content', $id ),
			'url'     => (string) get_post_meta( $id, '_rw_media_url', true ),
			'dur'     => (string) get_post_meta( $id, '_rw_duration', true ),
			'preview' => in_array( get_post_meta( $id, '_rw_preview', true ), array( '1', 'yes', 'on' ), true ),
			'status'  => get_post_meta( $id, '_rw_hold', true ) === '1' ? 'draft' : 'publish',
			'hint'    => $type === 'text' ? rw_builder_drive_kind( $id ) : '',
			'mats'    => rw_lesson_mat_urls( $id, $course_id ),
			'showdesc' => rw_lesson_show_desc( $id, $type ),
			'pass'    => is_array( $quiz ) && isset( $quiz['pass'] ) ? (int) $quiz['pass'] : 60,
				'show'    => is_array( $quiz ) && isset( $quiz['show'] ) ? (string) $quiz['show'] : 'always',
				'time'    => is_array( $quiz ) && isset( $quiz['time'] ) ? (int) $quiz['time'] : 0,
				'tries'   => is_array( $quiz ) && isset( $quiz['tries'] ) ? (int) $quiz['tries'] : 0,
			'qs'      => is_array( $quiz ) && ! empty( $quiz['qs'] ) ? $quiz['qs'] : array(),
		);
	}
	/* عناوين الوحدات ووصفها محفوظة في ميتا المساق (تشمل الوحدات الفارغة). الصيغة القديمة: مصفوفة نصوص */
	$meta = json_decode( (string) get_post_meta( $course_id, '_rw_sections', true ), true );
	if ( is_array( $meta ) ) {
		foreach ( array_values( $meta ) as $i => $t ) {
			$k     = $i + 1;
			$title = is_array( $t ) ? ( isset( $t['t'] ) && is_scalar( $t['t'] ) ? (string) $t['t'] : '' ) : ( is_scalar( $t ) ? (string) $t : '' );
			$desc  = is_array( $t ) && isset( $t['d'] ) && is_scalar( $t['d'] ) ? (string) $t['d'] : '';
			if ( ! isset( $secs[ $k ] ) ) { $secs[ $k ] = array( 'title' => $title, 'items' => array() ); }
			$secs[ $k ]['desc'] = $desc;
		}
	}
	ksort( $secs );
	return array_values( $secs );
}

/** تنظيف اختبار (مع إعادة حساب فهرس الإجابة الصحيحة بعد حذف الخيارات الفارغة) */
function rw_builder_clean_quiz( $it ) {
	$qs = array();
	foreach ( (array) ( isset( $it['qs'] ) ? $it['qs'] : array() ) as $q ) {
		if ( count( $qs ) >= 100 || ! is_array( $q ) ) break;
		$text = sanitize_text_field( rw_builder_str( $q, 'q' ) );
		$opts = array();
		$map  = array();
		$raw  = isset( $q['opts'] ) && is_array( $q['opts'] ) ? array_values( $q['opts'] ) : array();
		foreach ( $raw as $i => $o ) {
			$o = sanitize_text_field( is_scalar( $o ) ? (string) $o : '' );
			if ( $o !== '' && count( $opts ) < 6 ) { $map[ $i ] = count( $opts ); $opts[] = $o; }
		}
		if ( $text === '' || count( $opts ) < 2 ) continue;
		$ans  = (int) rw_builder_str( $q, 'ans' );
		$qs[] = array( 'q' => $text, 'opts' => $opts, 'ans' => isset( $map[ $ans ] ) ? $map[ $ans ] : 0, 'why' => sanitize_text_field( rw_builder_str( $q, 'why' ) ), 'pts' => max( 1, min( 100, (int) rw_ar_digits( rw_builder_str( $q, 'pts' ) ) ?: 1 ) ) );
	}
	$pass = rw_builder_str( $it, 'pass' );
	$time  = (int) rw_ar_digits( rw_builder_str( $it, 'time' ) );  /* مدة الاختبار بالدقائق، 0 = بلا حد */
	$tries = (int) rw_ar_digits( rw_builder_str( $it, 'tries' ) ); /* عدد المحاولات، 0 = بلا حد */
	return array( 'pass' => max( 0, min( 100, $pass === '' ? 60 : (int) $pass ) ), 'show' => in_array( rw_builder_str( $it, 'show' ), array( 'always', 'pass', 'never' ), true ) ? rw_builder_str( $it, 'show' ) : 'always', 'time' => max( 0, min( 600, $time ) ), 'tries' => max( 0, min( 50, $tries ) ), 'qs' => $qs );
}

/**
 * مزامنة دروس المساق مع بنية المنشئ ($data: وحدات ← عناصر). تُنشئ وتحدّث وتنقل المُزال إلى السلة.
 * - حالة الدرس تتبع حالة المساق (منشورة إن كان المساق منشورًا)، والدرس بلا عنوان يُحفظ مسودة.
 * - الدرس الذي لم يتغير لا يُعاد كتابته (بصمة _rw_sig).
 * - لا يُنقل شيء إلى السلة إن فشل حفظ أي درس أو قُصّت البيانات بحدّ الأعداد، حمايةً من فقدان الدروس.
 * تُرجع array( failed, truncated, blank ).
 */
function rw_builder_sync( $course_id, $data ) {
	$types     = rw_lesson_types();
	$status    = get_post_status( $course_id ) === 'publish' ? 'publish' : 'draft';
	/* «مراجعة المساقات»: درس جديد أو معدَّل من مدرّب ينتظر المراجعة كالمساق، ولا يُنشر مباشرة في مساق سبق قبوله */
	$lpt = get_post_type_object( 'rw_lesson' );
	if ( $status === 'publish' && ( rw_review_required() || ! $lpt || ! current_user_can( $lpt->cap->publish_posts ) ) ) { $status = 'pending'; }
	$data      = array_values( $data );
	$truncated = count( $data ) > 200;
	$keep      = array();
	$titles    = array();
	$order     = 0;
	$failed    = 0;
	$blank     = 0;
	foreach ( array_slice( $data, 0, 200 ) as $si => $sec ) {
		if ( ! is_array( $sec ) ) { $titles[] = array( 't' => '', 'd' => '' ); continue; }
		$sec_title = sanitize_text_field( rw_builder_str( $sec, 'title' ) );
		$titles[]  = array( 't' => $sec_title, 'd' => sanitize_textarea_field( rw_builder_str( $sec, 'desc' ) ) );
		$items     = array_values( (array) ( isset( $sec['items'] ) && is_array( $sec['items'] ) ? $sec['items'] : array() ) );
		if ( count( $items ) > 500 ) { $truncated = true; }
		foreach ( array_slice( $items, 0, 500 ) as $it ) {
			if ( ! is_array( $it ) ) continue;
			$tp    = rw_builder_str( $it, 'type' );
			$type  = isset( $types[ $tp ] ) ? $tp : 'text';
			$title = sanitize_text_field( rw_builder_str( $it, 'title' ) );
			$isblank = ( $title === '' );
			$hold    = rw_builder_str( $it, 'status' ) === 'draft'; /* مسودة بقرار المحرر: لا تُنشر بنشر المساق */
			if ( $isblank ) { $blank++; }
			$lid = (int) rw_builder_str( $it, 'id' );
			$arr = array(
				'post_type'    => 'rw_lesson',
				'post_title'   => wp_slash( $title ),
				'post_content' => wp_slash( rw_builder_clean_html( rw_builder_str( $it, 'desc' ) ) ),
				'post_status'  => ( $isblank || $hold ) ? 'draft' : $status,
				'post_parent'  => $course_id,
				'menu_order'   => ++$order,
			);
			if ( $lid ) {
				$p = get_post( $lid );
				if ( $p && $p->post_type === 'rw_lesson' && (int) $p->post_parent === (int) $course_id ) { $arr['ID'] = $lid; }
			}
			$meta = array(
				'_rw_course_id'     => $course_id,
				'_rw_kind'          => $type,
				'_rw_section'       => $sec_title,
				'_rw_section_order' => $si + 1,
				'_rw_order'         => $order,
				'_rw_duration'      => sanitize_text_field( rw_ar_digits( rw_builder_str( $it, 'dur' ) ) ),
				'_rw_preview'       => ! empty( $it['preview'] ) ? '1' : '0',
				'_rw_hold'          => $hold ? '1' : '0',
				'_rw_mats'          => rw_builder_clean_mats( isset( $it['mats'] ) ? $it['mats'] : array() ),
				'_rw_showdesc'      => ( $type === 'text' || $type === 'quiz' || ! empty( $it['showdesc'] ) ) ? '1' : '0',
			);
			$media = in_array( $type, array( 'video', 'audio', 'file', 'image' ), true ) ? esc_url_raw( trim( rw_builder_str( $it, 'url' ) ) ) : null;
			$quiz  = null;
				if ( $type === 'quiz' ) { $quiz = wp_json_encode( rw_builder_clean_quiz( $it ), JSON_UNESCAPED_UNICODE ); }
				else { /* أسئلة تُعرض مع الدرس (تحت محتواه) في أي نوع درس */
					$cq = rw_builder_clean_quiz( $it );
					if ( ! empty( $cq['qs'] ) ) { $quiz = wp_json_encode( $cq, JSON_UNESCAPED_UNICODE ); }
				}
			$sig   = md5( wp_json_encode( array( $arr, $meta, $media, $quiz ) ) );

			if ( ! empty( $arr['ID'] ) && get_post_meta( $arr['ID'], '_rw_sig', true ) === $sig ) { /* لم يتغير */
				$keep[] = (int) $arr['ID'];
				continue;
			}
			$lid = wp_insert_post( $arr, true );
			if ( is_wp_error( $lid ) || ! $lid ) {
				$failed++;
				if ( ! empty( $arr['ID'] ) ) { $keep[] = (int) $arr['ID']; } /* لا نحذف ما فشل تحديثه */
				continue;
			}
			$keep[] = (int) $lid;
			foreach ( $meta as $k => $v ) { update_post_meta( $lid, $k, $v ); }
			if ( $media !== null ) { update_post_meta( $lid, '_rw_media_url', $media ); } else { delete_post_meta( $lid, '_rw_media_url' ); }
			if ( $quiz !== null ) { update_post_meta( $lid, '_rw_quiz', wp_slash( $quiz ) ); } else { delete_post_meta( $lid, '_rw_quiz' ); }
			update_post_meta( $lid, '_rw_sig', $sig );
		}
	}
	update_post_meta( $course_id, '_rw_sections', wp_slash( wp_json_encode( $titles, JSON_UNESCAPED_UNICODE ) ) );

	if ( ! $failed && ! $truncated ) {
		$old = get_posts( array( 'post_type' => 'rw_lesson', 'post_status' => 'any', 'post_parent' => $course_id, 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
		foreach ( $old as $oid ) {
			if ( ! in_array( (int) $oid, $keep, true ) ) { wp_trash_post( $oid ); }
		}
	}
	return array( 'failed' => $failed, 'truncated' => $truncated, 'blank' => $blank );
}

/** حفظ المنهج من النافذة بـ Ajax، ويعيد البنية المحفوظة (بمعرّفات الدروس الجديدة) */
/** تبديل المساق داخل النافذة (من قائمة «المساق» في إضافة درس) دون إعادة تحميل الصفحة: يعيد منهج المساق وبياناته */
/* ملفات المساقات الأخرى المرفقة (قراءة فقط، للمساقات التي يحق للمستخدم تحريرها) لاستيرادها من إعدادات المساق في المنشئ */
add_action( 'wp_ajax_rw_builder_other_mats', function () {
	check_ajax_referer( 'rw_builder', 'nonce' );
	$cur = isset( $_POST['course'] ) ? (int) $_POST['course'] : 0;
	if ( $cur && ( get_post_type( $cur ) !== 'rw_course' || ! current_user_can( 'edit_post', $cur ) ) ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية تحرير هذا المساق.' ), 403 ); }
	$ids = get_posts( array( 'post_type' => 'rw_course', 'post_status' => 'any', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'no_found_rows' => true ) );
	$out = array();
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( $id === $cur || ! current_user_can( 'edit_post', $id ) ) { continue; }
		$list = array();
		foreach ( (array) rw_opts( $id )['materials'] as $m ) {
			if ( empty( $m['u'] ) ) { continue; }
			$list[] = array( 't' => (string) $m['t'], 'u' => (string) $m['u'], 'm' => ( isset( $m['m'] ) && $m['m'] === 'url' ) ? 'url' : 'upload' );
		}
		if ( $list ) { $out[] = array( 'id' => $id, 'title' => get_the_title( $id ) ?: ( 'مساق #' . $id ), 'mats' => $list ); }
	}
	wp_send_json_success( array( 'courses' => $out ) );
} );

add_action( 'wp_ajax_rw_builder_switch', function () {
	check_ajax_referer( 'rw_builder', 'nonce' );
	$c = rw_builder_course_from_request();
	if ( ! $c ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية تحرير هذا المساق.' ), 403 ); }
	wp_send_json_success( array(
		'data'   => rw_builder_load( $c->ID ),
		'rev'    => (string) get_post_meta( $c->ID, '_rw_rev', true ),
		'course' => rw_builder_course_data( $c ),
	) );
} );

add_action( 'wp_ajax_rw_builder_save', function () {
	check_ajax_referer( 'rw_builder', 'nonce' );
	$c = rw_builder_course_from_request();
	if ( ! $c ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية تحرير هذا المساق.' ), 403 ); }
	$data = json_decode( isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '', true );
	if ( ! is_array( $data ) ) { wp_send_json_error( array( 'msg' => 'تعذّرت قراءة البيانات، لم يُحفظ شيء.' ), 400 ); }

	/* حماية من التحرير المتزامن: إن تغيّر المنهج من نافذة أخرى منذ فتحت هذه، نرفض الحفظ */
	$rev  = (string) get_post_meta( $c->ID, '_rw_rev', true );
	$sent = isset( $_POST['rev'] ) ? sanitize_text_field( wp_unslash( $_POST['rev'] ) ) : '';
	if ( $rev !== '' && $sent !== $rev ) {
		wp_send_json_error( array( 'msg' => 'تغيّر المنهج من نافذة أخرى بعد فتح هذه الصفحة. أعد تحميل الصفحة ثم أعد تعديلاتك، كي لا تُفقد دروس الطرف الآخر.', 'stale' => 1 ), 409 );
	}

	$r = rw_builder_sync( $c->ID, $data );
	$new_rev = wp_generate_uuid4();
	update_post_meta( $c->ID, '_rw_rev', $new_rev );

	$out  = array( 'data' => rw_builder_load( $c->ID ), 'rev' => $new_rev, 'blank' => (int) $r['blank'] );
	$warn = array();
	if ( $r['failed'] )    { $warn[] = sprintf( 'تعذّر حفظ %d درس. لم يُحذف أي درس موجود.', $r['failed'] ); }
	if ( $r['truncated'] ) { $warn[] = 'تجاوز المنهج الحد الأقصى (200 وحدة و500 درس للوحدة)، فلم تُحذف دروس زائدة.'; }
	if ( $warn ) { $out['warn'] = implode( ' ', $warn ); }
	wp_send_json_success( $out );
} );

/** حفظ بيانات المساق (نظرة عامة + إعدادات) */
add_action( 'wp_ajax_rw_builder_save_course', function () {
	check_ajax_referer( 'rw_builder', 'nonce' );
	$c = rw_builder_course_from_request();
	if ( ! $c ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية تحرير هذا المساق.' ), 403 ); }
	$in = json_decode( isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '', true );
	if ( ! is_array( $in ) ) { wp_send_json_error( array( 'msg' => 'تعذّرت قراءة بيانات المساق.' ), 400 ); }

	$pto     = get_post_type_object( 'rw_course' );
	$can_pub = $pto ? current_user_can( $pto->cap->publish_posts ) : false;
	$title   = sanitize_text_field( rw_builder_str( $in, 'title' ) );
	if ( $title === '' ) { wp_send_json_error( array( 'msg' => 'عنوان المساق مطلوب.' ), 400 ); }

	$status = rw_builder_str( $in, 'status' );
	if ( ! in_array( $status, array( 'publish', 'draft', 'pending' ), true ) ) { $status = 'draft'; }
	$vis = rw_builder_str( $in, 'visibility' );
	if ( ! in_array( $vis, array( 'public', 'password', 'private' ), true ) ) { $vis = 'public'; }
	if ( $status === 'publish' && ( ! $can_pub || rw_review_required() ) ) { $status = 'pending'; }

	$password    = '';
	$post_status = $status;
	if ( $vis === 'private' ) {
		if ( ! $can_pub ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية جعل المساق خاصًا.' ), 403 ); }
		$post_status = 'private';
	} elseif ( $vis === 'password' ) {
		$password = substr( sanitize_text_field( rw_builder_str( $in, 'password' ) ), 0, 255 );
		if ( $password === '' ) { wp_send_json_error( array( 'msg' => 'أدخل كلمة المرور للمساق المحمي.' ), 400 ); }
	}

	$arr = array(
		'ID'            => $c->ID,
		'post_title'    => wp_slash( $title ),
		'post_content'  => wp_slash( rw_builder_clean_html( rw_builder_str( $in, 'content' ) ) ),
		'post_excerpt'  => wp_slash( sanitize_textarea_field( rw_builder_str( $in, 'excerpt' ) ) ),
		'post_status'   => $post_status,
		'post_password' => $password,
	);
	$slug = sanitize_title( rw_builder_str( $in, 'slug' ) );
	if ( $slug !== '' ) { $arr['post_name'] = $slug; }
	$d = rw_builder_str( $in, 'date' );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $d ) ) {
		$local = str_replace( 'T', ' ', $d ) . ':00';
		$arr['post_date']     = $local;
		$arr['post_date_gmt'] = get_gmt_from_date( $local );
		$arr['edit_date']     = true;
	}
	$r = wp_update_post( $arr, true );
	if ( is_wp_error( $r ) || ! $r ) { wp_send_json_error( array( 'msg' => is_wp_error( $r ) ? $r->get_error_message() : 'تعذّر حفظ المساق.' ), 500 ); }

	/* الصورة البارزة */
	$tid = (int) rw_builder_str( $in, 'thumb' );
	if ( $tid > 0 && wp_attachment_is_image( $tid ) ) { set_post_thumbnail( $c->ID, $tid ); }
	elseif ( $tid === 0 ) { delete_post_thumbnail( $c->ID ); }

	/* التصنيفات */
	$terms_in = isset( $in['terms'] ) && is_array( $in['terms'] ) ? $in['terms'] : array();
	foreach ( array( 'rw_group', 'rw_bag', 'rw_tag' ) as $tax ) {
		if ( ! isset( $terms_in[ $tax ] ) || ! is_array( $terms_in[ $tax ] ) ) continue;
		$tx = get_taxonomy( $tax );
		if ( ! $tx || ! current_user_can( $tx->cap->assign_terms ) ) continue;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', array_filter( $terms_in[ $tax ], 'is_scalar' ) ) ) ) );
		wp_set_object_terms( $c->ID, $ids, $tax );
	}

	/* الإعدادات */
	$level = rw_builder_str( $in, 'level' );
	$mode = rw_builder_str( $in, 'mode' );
	update_post_meta( $c->ID, '_rw_mode', isset( rw_course_modes()[ $mode ] ) ? $mode : '' );
	update_post_meta( $c->ID, '_rw_level', isset( rw_levels()[ $level ] ) ? $level : '' );
	update_post_meta( $c->ID, '_rw_price', substr( sanitize_text_field( rw_builder_str( $in, 'price' ) ), 0, 40 ) );
	if ( isset( $in['opts'] ) && is_array( $in['opts'] ) ) { rw_opts_save( $c->ID, $in['opts'] ); }

	/* الكاتب (صاحب المساق): لمن يملك تحرير مقالات الآخرين فقط، ولا يُعيَّن إلا مستخدم يستطيع الكتابة */
	$aid = (int) rw_builder_str( $in, 'author' );
	if ( $aid > 0 && $aid !== (int) $c->post_author && current_user_can( 'edit_others_posts' ) && user_can( $aid, 'edit_posts' ) ) {
		wp_update_post( array( 'ID' => $c->ID, 'post_author' => $aid ) );
	}

	clean_post_cache( $c->ID );
	wp_send_json_success( array( 'course' => rw_builder_course_data( get_post( $c->ID ) ) ) );
} );

/** فحص رابط مصدر الدرس (Google Drive خصوصًا): الصيغة، ثم هل الملف موجود ومشترَك فيعمل للزوار */
add_action( 'wp_ajax_rw_builder_check_src', function () {
	check_ajax_referer( 'rw_builder', 'nonce' );
	if ( ! rw_builder_course_from_request() ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية.' ), 403 ); }
	$url = isset( $_POST['url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['url'] ) ) ) : '';
	/* ذاكرة مؤقتة في الخادم: نتيجة نفس الرابط خلال 10 دقائق فورية دون اتصال خارجي */
	$ckey = 'rw_src_' . md5( $url );
	$hit  = empty( $_POST['fresh'] ) ? get_transient( $ckey ) : false;
	if ( is_array( $hit ) ) { wp_send_json_success( $hit ); }
	$bad = function ( $msg, $cache = false ) {
		$d = array( 'ok' => false, 'msg' => $msg );
		wp_send_json_success( $d );
	};
	$ok = function ( $msg, $kind = '', $name = '' ) use ( $ckey ) {
		$d = array( 'ok' => true, 'msg' => $msg, 'kind' => $kind, 'name' => (string) $name );
		set_transient( $ckey, $d, 10 * MINUTE_IN_SECONDS );
		wp_send_json_success( $d );
	};
	if ( $url === '' || ! preg_match( '~^https?://~i', $url ) ) { $bad( 'الرابط غير صالح: يجب أن يبدأ بـ https://' ); }
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

	if ( $host === 'drive.google.com' || $host === 'docs.google.com' ) {
		if ( strpos( $url, '/folders/' ) !== false ) { $bad( 'هذا رابط مجلد في Drive وليس ملفًا. افتح الملف نفسه وانسخ رابطه.' ); }
		$id = rw_drive_id( $url );
		if ( $id === '' ) { $bad( 'صيغة رابط Drive غير صحيحة. المتوقع: https://drive.google.com/file/d/…/view' ); }
		$key = rw_drive_api_key();
		if ( $key !== '' ) {
			$r    = wp_safe_remote_get( add_query_arg( array( 'fields' => 'mimeType,name', 'supportsAllDrives' => 'true', 'key' => $key ), 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $id ) ), array( 'timeout' => 4 ) );
			if ( ! is_wp_error( $r ) ) {
				$code = (int) wp_remote_retrieve_response_code( $r );
				if ( $code === 200 ) {
					$j    = json_decode( wp_remote_retrieve_body( $r ), true );
					$mime = isset( $j['mimeType'] ) ? (string) $j['mimeType'] : '';
					$kind = strpos( $mime, 'video/' ) === 0 ? 'video' : ( strpos( $mime, 'audio/' ) === 0 ? 'audio' : ( strpos( $mime, 'image/' ) === 0 ? 'image' : ( ( $mime === 'application/pdf' || strpos( $mime, 'application/' ) === 0 ) ? 'file' : '' ) ) );
					$fname = isset( $j['name'] ) ? sanitize_text_field( (string) $j['name'] ) : '';
					$ok( 'رابط Drive صحيح والملف متاح' . ( $kind === 'video' ? ' (فيديو)' : ( $kind === 'audio' ? ' (صوتي)' : ( $kind === 'image' ? ' (صورة)' : ( $kind === 'file' ? ' (ملف)' : '' ) ) ) ) . '.', $kind, $fname );
				}
				if ( $code === 404 || $code === 403 ) { $bad( 'الملف غير موجود أو غير مشترَك. اجعل الوصول «أي شخص لديه الرابط» (عارض).' ); }
			}
		}
		$r = wp_safe_remote_get( 'https://drive.google.com/file/d/' . rawurlencode( $id ) . '/preview', array( 'timeout' => 5, 'redirection' => 0, 'user-agent' => 'Mozilla/5.0 (compatible; RewaqLinkCheck/1.0)' ) );
		if ( is_wp_error( $r ) ) { $bad( 'تعذّر الاتصال بـ Google Drive للتحقق الآن. أعد المحاولة.', false ); }
		$code = (int) wp_remote_retrieve_response_code( $r );
		$loc  = (string) wp_remote_retrieve_header( $r, 'location' );
		if ( $code === 404 ) { $bad( 'الملف غير موجود في Drive. تحقق من الرابط.' ); }
		if ( $code >= 300 && $code < 400 ) {
			if ( stripos( $loc, 'accounts.google.com' ) !== false ) { $bad( 'الملف غير مشترَك علنًا فلن يعمل للطلاب. اجعل الوصول «أي شخص لديه الرابط» (عارض).' ); }
			$ok( 'رابط Drive صحيح.' );
		}
		if ( $code === 200 ) {
			$fname = '';
			if ( preg_match( '~<title>(.*?)</title>~is', (string) wp_remote_retrieve_body( $r ), $tm ) ) {
				$fname = trim( html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' ) );
				$fname = trim( preg_replace( '~\s*[-–—]\s*Google\s+Drive\s*$~iu', '', $fname ) );
				if ( in_array( strtolower( $fname ), array( 'google drive', 'sign in', 'drive' ), true ) ) { $fname = ''; }
				$fname = sanitize_text_field( $fname );
			}
			$ok( 'رابط Drive صحيح والملف متاح للمشغّل.', '', $fname );
		}
		$bad( 'تعذّر التأكد من الملف (رمز ' . $code . '). تحقق من صلاحيات المشاركة.', false );
	}

	if ( preg_match( '~(^|\.)(youtube\.com|youtu\.be|vimeo\.com|soundcloud\.com)$~', $host ) ) { $ok( 'رابط صالح.' ); }
	/* اسم الملف من آخر جزء في المسار (إن كان له امتداد) */
	$pname = '';
	$ppath = wp_parse_url( $url, PHP_URL_PATH );
	if ( is_string( $ppath ) && preg_match( '~\.[A-Za-z0-9]{2,5}$~', $ppath ) ) { $pname = sanitize_text_field( rawurldecode( wp_basename( $ppath ) ) ); }
	$r = wp_safe_remote_head( $url, array( 'timeout' => 5, 'redirection' => 3 ) );
	if ( ! is_wp_error( $r ) && in_array( (int) wp_remote_retrieve_response_code( $r ), array( 403, 405, 501 ), true ) ) {
		$r = wp_safe_remote_get( $url, array( 'timeout' => 5, 'redirection' => 3, 'limit_response_size' => 1024 ) );
	}
	if ( is_wp_error( $r ) ) { $bad( 'تعذّر الوصول إلى الرابط.', false ); }
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( $code >= 200 && $code < 400 ) { $ok( 'الرابط يعمل.', '', $pname ); }
	$bad( 'الرابط لا يعمل (رمز ' . $code . ').' );
} );

/** إضافة تصنيف جديد من المنشئ */
add_action( 'wp_ajax_rw_builder_add_term', function () {
	check_ajax_referer( 'rw_builder', 'nonce' );
	$c = rw_builder_course_from_request();
	if ( ! $c ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية.' ), 403 ); }
	$tax = isset( $_POST['tax'] ) ? sanitize_key( wp_unslash( $_POST['tax'] ) ) : '';
	if ( ! in_array( $tax, array( 'rw_group', 'rw_bag', 'rw_tag' ), true ) ) { wp_send_json_error( array( 'msg' => 'تصنيف غير معروف.' ), 400 ); }
	$tx = get_taxonomy( $tax );
	if ( ! $tx || ! current_user_can( $tx->cap->edit_terms ) ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية إضافة تصنيفات.' ), 403 ); }
	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	if ( $name === '' ) { wp_send_json_error( array( 'msg' => 'اكتب اسم التصنيف.' ), 400 ); }
	$parent = isset( $_POST['parent'] ) ? absint( wp_unslash( $_POST['parent'] ) ) : 0;
	if ( $parent && ( $tax !== 'rw_bag' || ! term_exists( $parent, $tax ) ) ) { $parent = 0; } /* المستويات الفرعية للحقائب فقط */
	$r = wp_insert_term( $name, $tax, $parent ? array( 'parent' => $parent ) : array() );
	if ( is_wp_error( $r ) ) {
		$exist = (int) $r->get_error_data( 'term_exists' );
		if ( ! $exist ) { wp_send_json_error( array( 'msg' => $r->get_error_message() ), 400 ); }
		$tid = $exist;
	} else {
		$tid = (int) $r['term_id'];
	}
	$t = get_term( $tid, $tax );
	if ( ! $t || is_wp_error( $t ) ) { wp_send_json_error( array( 'msg' => 'تعذّرت إضافة التصنيف.' ), 500 ); }
	wp_send_json_success( array( 'id' => (int) $t->term_id, 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 'parent' => (int) $t->parent ) );
} );

/** يجعل كل صورة داخل محتوى الدرس قابلة للنقر لفتح الصورة الأصلية (بحجمها الكامل) في تبويب جديد، دون المساس بالصور التي داخل روابط أصلًا */
function rw_link_content_images( $html ) {
	if ( stripos( (string) $html, '<img' ) === false ) { return $html; }
	$parts = preg_split( '~(<a\b[^>]*>.*?</a>)~is', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) { return $html; }
	foreach ( $parts as $i => $part ) {
		if ( $i % 2 === 1 ) { continue; } /* داخل رابط: يُترك كما هو */
		$parts[ $i ] = preg_replace_callback( '~<img\b[^>]*>~i', function ( $m ) {
			if ( ! preg_match( '~\bsrc\s*=\s*(["\'])(.*?)\1~i', $m[0], $sm ) ) { return $m[0]; }
			$src = html_entity_decode( $sm[2], ENT_QUOTES, 'UTF-8' );
			if ( ! preg_match( '~^https?://~i', $src ) ) { return $m[0]; }
			$full = preg_replace( '~-\d+x\d+(\.[A-Za-z0-9]+)(\?.*)?$~', '$1$2', $src ); /* مصغّرة ووردبريس -> الأصل */
			if ( $full !== $src && strpos( $src, '/wp-content/uploads/' ) === false ) { $full = $src; }
			return '<a class="rw-img-link" href="' . esc_url( $full ) . '" target="_blank" rel="noopener">' . $m[0] . '</a>';
		}, $part );
	}
	return implode( '', $parts );
}

/** عرض محتوى الدرس بحسب نوعه (يُستخدم في قالب صفحة الدرس) */
function rw_lesson_render( $id ) {
	$kind = (string) get_post_meta( $id, '_rw_kind', true );
	$url  = trim( (string) get_post_meta( $id, '_rw_media_url', true ) );
	$out  = '';
	if ( $url !== '' ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );
		$ext  = is_string( $path ) ? strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) : '';
		switch ( $kind ) {
			case 'video':
				$out = rw_video_render( $id );
				break;
			case 'audio':
				if ( rw_drive_id( $url ) !== '' ) { $out = rw_drive_audio_html( $url, get_the_title( $id ) ); }
				elseif ( in_array( $ext, array( 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'aac' ), true ) ) { $out = '<audio class="rw-audio" controls preload="metadata" src="' . esc_url( $url ) . '"></audio>'; }
				else { $out = rw_video_render( $id ); } /* رابط يوتيوب/ساوند كلاود ونحوه عبر oEmbed */
				break;
			case 'image':
				/* الصورة قابلة للنقر: تفتح المصدر الأصلي في تبويب جديد (وروابط Google Drive تُعرض بمصغّرة كبيرة لأن رابط العرض ليس صورة مباشرة) */
				$did  = rw_drive_id( $url );
				$src  = $did !== '' ? 'https://drive.google.com/thumbnail?id=' . rawurlencode( $did ) . '&sz=w1600' : $url;
				$href = $did !== '' ? 'https://drive.google.com/file/d/' . rawurlencode( $did ) . '/view' : $url;
				$out  = '<figure class="rw-lesson-img"><a class="rw-lesson-img__a" href="' . esc_url( $href ) . '" target="_blank" rel="noopener" title="' . esc_attr( 'فتح الصورة في تبويب جديد' ) . '"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( get_the_title( $id ) ) . '" loading="lazy"></a></figure>';
				break;
			case 'file':
				/* بطاقة ملف الدرس: شريط فيه «عرض» و«تنزيل». لا يُنشأ العارض إلا عند الضغط على «عرض» (assets/lesson.js)؛ وإن تعذّرت المعاينة (امتداد غير معروف) يبقى زر «تنزيل / فتح الملف» */
				$did   = rw_drive_id( $url );
				$title = get_the_title( $id );
				$same  = wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
				$src   = '';
				$pk    = 'iframe';
				if ( $did !== '' ) {
					$src = rw_embed_url( $url );
				} elseif ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg' ), true ) ) {
					$src = $url;
					$pk  = 'img';
				} elseif ( in_array( $ext, array( 'pdf', 'txt' ), true ) && $same ) {
					$src = $url;
				} elseif ( in_array( $ext, array( 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'odt', 'odp', 'ods', 'rtf' ), true ) ) {
					$src = 'https://docs.google.com/gview?embedded=1&url=' . rawurlencode( $url );
				}
				$dl = $did !== '' ? 'https://drive.google.com/uc?export=download&id=' . rawurlencode( $did ) : $url;
				if ( $src !== '' ) {
					$badge = strtoupper( $ext );
					$badge = ( $badge !== '' && strlen( $badge ) <= 5 ) ? $badge : 'ملف';
					$out   = '<div class="rw-fpv" data-src="' . esc_url( $src ) . '" data-kind="' . esc_attr( $pk ) . '" data-title="' . esc_attr( $title ) . '">'
						. '<div class="rw-fpv__bar"><span class="rw-fpv__name"><span class="rw-fpv__ext">' . esc_html( $badge ) . '</span><b>' . esc_html( $title ) . '</b></span>'
						. '<span class="rw-fpv__acts">'
						. '<button type="button" class="rw-fpv__btn rw-fpv__view" aria-label="عرض" title="عرض"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>'
						. '<a class="rw-fpv__btn rw-fpv__dl" href="' . esc_url( function_exists( 'rw_dl_url' ) ? rw_dl_url( $url ) : $dl ) . '" target="_blank" rel="noopener" download aria-label="تنزيل" title="تنزيل"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19h14"/></svg></a>'
						. '</span></div></div>';
				} else {
					$out = '<p><a class="rw-btn" href="' . esc_url( $dl ) . '" target="_blank" rel="noopener" download>' . esc_html( 'تنزيل / فتح الملف' ) . '</a></p>';
				}
				break;
		}
	}
	return $out;
}

/* ---------- التحرير عبر «إدارة التعليم» فقط: تُحوَّل شاشات محرر ووردبريس للمساقات والدروس إليها ---------- */
function rw_new_course_url() {
	/* wp_nonce_url تُرجع الرابط مُهرَّبًا (&#038;)؛ نفكّه لأنه يُستعمل في إعادة توجيه، وإلا يضيع _wpnonce فتظهر «انتهت صلاحية الرابط» */
	return wp_specialchars_decode( wp_nonce_url( admin_url( 'admin-post.php?action=rw_new_course' ), 'rw_new_course' ), ENT_QUOTES );
}

/** رابط التحرير لأي مساق أو درس يشير إلى إدارة التعليم (شريط الأدوات، القوائم، ...) */
add_filter( 'get_edit_post_link', function ( $link, $post_id, $context ) {
	$p = get_post( $post_id );
	if ( ! $p ) { return $link; }
	$cid = 0;
	if ( $p->post_type === 'rw_course' ) { $cid = (int) $p->ID; }
	elseif ( $p->post_type === 'rw_lesson' && $p->post_parent && get_post_type( $p->post_parent ) === 'rw_course' ) { $cid = (int) $p->post_parent; }
	if ( ! $cid ) { return $link; }
	$url = rw_builder_url( $cid );
	return $context === 'display' ? esc_url( $url ) : $url;
}, 10, 3 );

add_action( 'load-post.php', function () {
	$id     = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'edit';
	if ( ! $id || $action !== 'edit' ) { return; }
	$p = get_post( $id );
	if ( ! $p ) { return; }
	$cid = $p->post_type === 'rw_course' ? (int) $p->ID : ( $p->post_type === 'rw_lesson' ? (int) $p->post_parent : 0 );
	if ( $cid && get_post_type( $cid ) === 'rw_course' && current_user_can( 'edit_post', $cid ) ) {
		wp_safe_redirect( rw_builder_url( $cid ) );
		exit;
	}
} );

add_action( 'load-post-new.php', function () {
	$pt = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
	if ( $pt === 'rw_course' && current_user_can( 'edit_posts' ) ) {
		wp_safe_redirect( rw_new_course_url() );
		exit;
	}
	/* «+ جديد ← درس» في الشريط الأسود وزر «أضف جديد» في قائمة الدروس: إدارة التعليم مع نافذة «إضافة درس» */
	if ( $pt === 'rw_lesson' && current_user_can( 'edit_posts' ) ) {
		wp_safe_redirect( rw_new_lesson_url() );
		exit;
	}
} );

add_action( 'load-edit.php', function () {
	if ( isset( $_GET['post_type'] ) && sanitize_key( wp_unslash( $_GET['post_type'] ) ) === 'rw_course' && ! isset( $_GET['page'] ) ) {
		wp_safe_redirect( rw_builder_list_url() );
		exit;
	}
} );

/* إخفاء قائمة المساقات القديمة وزر «أضف جديد» من قائمة «المستورد» (القائمة الفعلية: المساقات) */
add_action( 'admin_head', function () {
	echo '<style>#adminmenu a[href="edit.php?post_type=rw_course"],#adminmenu a[href="post-new.php?post_type=rw_course"]{display:none!important}</style>';
} );

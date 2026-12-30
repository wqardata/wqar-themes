<?php
/**
 * لوحة الموقع المستقلة: موقعك/lwha
 *
 * المحتوى: لكل قسم (مقالات، كتب، كراسات، أوراق، كراسات تعليم، مرئي، صوتي) قائمة ومحرّر خاص به
 * بحقوله هو (inc/panel-editor.php)، بدل محرر ووردبريس.
 * الإعدادات: كل إعدادات القالب مرتبة كما في «وقار: …» في التخصيص، تُقرأ وتُحفظ في مكانها الأصلي،
 * فتبقى «المظهر ← تخصيص» تعمل كما هي.
 * كل صفحات ووردبريس الأخرى تُفتح داخل اللوحة، وزر واحد يفتح ووردبريس الأساسية.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require_once get_template_directory() . '/inc/panel-fields.php';
require_once get_template_directory() . '/inc/panel-theme.php';
require_once get_template_directory() . '/inc/panel-mail.php';
require_once get_template_directory() . '/inc/panel-launch.php';
require_once get_template_directory() . '/inc/panel-wp.php';
require_once get_template_directory() . '/inc/panel-inspect.php';
require_once get_template_directory() . '/inc/pdf-pages.php';
require_once get_template_directory() . '/inc/panel-editor.php';

/** من يستخدم اللوحة: فريق الموقع (من يملك كتابة المحتوى). الإعدادات لكل قسم بصلاحيته، والأعضاء العاديون لا يدخلونها. */
function wqp_can( $user = null ) {
	return $user ? user_can( $user, 'edit_posts' ) : current_user_can( 'edit_posts' );
}

/**
 * صفحات ووردبريس تُعرض داخل اللوحة: ?go=مسار نسبي داخل wp-admin (مثل edit-tags.php?taxonomy=category).
 * يُقبل اسم ملف من wp-admin فقط ومعه معاملاته، فلا يمكن توجيه الإطار إلى موقع آخر.
 */
function wqp_frame_path( $p ) {
	$p = ltrim( trim( (string) $p ), '/' );
	if ( strpos( $p, 'wp-admin/' ) === 0 ) { $p = substr( $p, 9 ); }
	if ( strpos( $p, '\\' ) !== false ) { return ''; }
	return preg_match( '#^[a-z0-9_-]+\.php(\?[^\s<>"]*)?$#i', $p ) ? $p : '';
}

function wqp_url( $section = '', $args = array() ) {
	/* بلا روابط دائمة (Plain permalinks) لا يعمل /lwha: نستعمل ?wqp_panel=1 */
	$u = get_option( 'permalink_structure' ) ? home_url( '/lwha' ) : add_query_arg( 'wqp_panel', 1, home_url( '/' ) );
	if ( $section ) { $args = array( 's' => $section ) + $args; }
	return $args ? add_query_arg( $args, $u ) : $u;
}

/** أنواع المحتوى بترتيب ظهورها في اللوحة. */
function wqp_panel_types() { return wqp_editor_types(); }

/**
 * الأقسام: [العنوان، الأيقونة (dashicons)، الصلاحية، المجموعة، الكتل، (اختياري) صفحة ووردبريس تُفتح داخل القسم].
 * الترتيب والأسماء موحدة في لوحات المواقع الثلاثة: الرئيسية ← القسم الخاص بالموقع ← المحتوى ← المظهر ← الإعدادات ← الإدارة.
 * الخاص بوقار: «الإصدارات» (الكتب والكراسات والأوراق وكراسات التعليم).
 * الكتل: cz_panel (كل أقسام لوحة في تخصيص)، cz_section (قسم، مع only/skip/title)، editor (محرر نوع محتوى)، links، drive، mail، theme، other.
 */
function wqp_sections() {
	$s = array( 'overview' => array( 'نظرة عامة', 'dashboard', 'edit_posts', 'الرئيسية', array() ) );
	$rel = array( 'wqar_book', 'wqar_booklet', 'wqar_papers', 'wqar_learn' );
	foreach ( wqp_editor_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o ) { continue; }
		$s[ 'c_' . $pt ] = array( $t['plural'], $t['icon'], $o->cap->edit_posts, in_array( $pt, $rel, true ) ? 'الإصدارات' : 'المحتوى', array( array( 'editor', $pt ) ) );
	}
	/* الألعاب والتطبيقات (inc/panel-launch.php): بعد الإصدارات مباشرة */
	$own = array();
	foreach ( wqar_launch_kinds() as $k => $x ) { $own[ $k ] = array( $x['title'], $x['icon'], WQP_LAUNCH_CAP, 'الألعاب والتطبيقات', array( array( 'launch', $k ) ) ); }
	$groups = array_column( $s, 3 );
	$at     = in_array( 'الإصدارات', $groups, true ) ? max( array_keys( $groups, 'الإصدارات', true ) ) + 1 : 1;
	$s      = array_slice( $s, 0, $at, true ) + $own + array_slice( $s, $at, null, true );
	$plat = array( 'wqar_h_wqar_links_1', 'wqar_link_releases', 'wqar_link_edu', 'wqar_link_kids', 'wqar_link_anasheed' );
	$prot = array( 'wqar_h_wqar_1', 'wqar_img_protect', 'wqar_block_longpress' );
	return $s + array(
		'organize' => array( 'التصنيفات والصفحات', 'category', 'edit_posts', 'المحتوى', array( array( 'links', 'organize' ) ) ),

		'identity' => array( 'الهوية والمشاركة', 'id', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'title_tagline', array( 'skip' => array( 'wqar_fb_app_id' ), 'title' => 'اسم الموقع والشعار والأيقونة وما يظهر عند المشاركة' ) ),
		) ),
		'design'   => array( 'الألوان والخطوط', 'art', 'edit_theme_options', 'المظهر', array( array( 'cz_section', 'wqar_colors_main' ) ) ),
		'chrome'   => array( 'الترويسة والتذييل', 'align-full-width', 'edit_theme_options', 'المظهر', array( array( 'cz_panel', 'wqar_header_panel' ) ) ),
		'home'     => array( 'الصفحة الرئيسية', 'admin-home', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'static_front_page', array( 'title' => 'ما تعرضه الصفحة الرئيسية' ) ),
			array( 'cz_panel', 'wqar_home_panel' ),
			array( 'cz_section', 'wqar_links', array( 'only' => $plat, 'title' => 'روابط الإصدارات والمنصات' ) ),
		) ),
		'pages'    => array( 'الصفحات والبطاقات', 'grid-view', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'wqar', array( 'only' => array( 'wqar_release_cat' ), 'title' => 'تصنيف الإصدارات' ) ),
			array( 'cz_panel', 'wqar_pages_panel' ),
		) ),
		'social'   => array( 'وسائل التواصل', 'share', 'edit_theme_options', 'المظهر', array(
			array( 'cz_panel', 'wqar_social_panel' ),
			array( 'cz_section', 'wqar_links', array( 'skip' => $plat, 'title' => 'روابط التواصل المختصرة' ) ),
		) ),

		'features' => array( 'أدوات الموقع', 'admin-generic', 'edit_theme_options', 'الإعدادات', array(
			array( 'cz_section', 'wqar_pwa' ),
			array( 'cz_section', 'wqar_app' ),
			array( 'cz_section', 'wqar_totop' ),
			array( 'cz_section', 'wqar', array( 'skip' => array_merge( $prot, array( 'wqar_release_cat' ) ), 'title' => 'المعاينة الحية' ) ),
		) ),
		'protect'  => array( 'الحماية', 'shield', 'edit_theme_options', 'الإعدادات', array( array( 'cz_section', 'wqar', array( 'only' => $prot, 'title' => 'حماية الصور' ) ) ) ),
		'keys'     => array( 'التكاملات والمفاتيح', 'admin-network', 'manage_options', 'الإعدادات', array(
			array( 'drive' ),
			array( 'cz_section', 'title_tagline', array( 'only' => array( 'wqar_fb_app_id' ), 'title' => 'فيسبوك (معاينة المشاركة)' ) ),
		) ),
		'wp'       => array( 'إعدادات ووردبريس', 'wordpress', 'manage_options', 'الإعدادات', array() ),
		'other'    => array( 'إعدادات أخرى', 'admin-settings', 'edit_theme_options', 'الإعدادات', array( array( 'other' ) ) ),

		'members'  => array( 'المستخدمون', 'groups', 'list_users', 'الإدارة', array(), 'users.php' ),
		'mail'     => array( 'البريد', 'email', 'manage_options', 'الإدارة', array( array( 'mail' ) ) ),
		'theme'    => array( 'القالب والنسخ', 'layout', 'manage_options', 'الإدارة', array( array( 'theme' ) ) ),
	);
}
/** روابط صفحات ووردبريس داخل قسم. */
function wqp_section_links( $k ) { return $k === 'organize' ? wqp_organize_links() : array(); }
/** أسماء الأقسام القديمة (روابط محفوظة في المتصفح) إلى أسمائها الموحدة. */
function wqp_alias( $s ) {
	$old = array( 'general' => 'design', 'video' => 'keys', 'users' => 'members' );
	return isset( $old[ $s ] ) ? $old[ $s ] : $s;
}

/** سطر تعريف تحت عنوان كل قسم. */
function wqp_section_desc( $k ) {
	$d = array(
		'overview' => 'ما ينتظرك، وأعداد المحتوى، وآخر ما عُدِّل.',
		'members'  => 'حسابات فريق الموقع وصلاحياتهم.',
		'games'    => 'ما يظهر في الرئيسية وفي صفحة الألعاب. تُفتح اللعبة بملء الشاشة داخل الموقع.',
		'apps'     => 'ما يظهر في الرئيسية وفي صفحة التطبيقات.',
		'organize' => 'التصنيفات والصفحات والقوائم ومكتبة الوسائط.',
		'identity' => 'اسم الموقع وشعاره وأيقونته وما يظهر عند مشاركة روابطه.',
		'design'   => 'ألوان الموقع وخطوطه ومقاساته.',
		'chrome'   => 'أعلى كل صفحة وأسفلها.',
		'home'     => 'أقسام الصفحة الرئيسية ونصوصها وترتيبها.',
		'pages'    => 'شكل الصفحات الداخلية وبطاقات المحتوى.',
		'social'   => 'حسابات التواصل وأماكن ظهورها.',
		'features' => 'أدوات تظهر للزائر في كل الصفحات.',
		'protect'  => 'ما يحمي الموقع ومحتواه.',
		'keys'     => 'ربط الموقع بخدمات خارجية مثل Google Drive.',
		'wp'       => 'اللغة والوقت والروابط ومحركات البحث.',
		'other'    => 'إعدادات لم تُصنَّف بعد.',
		'mail'     => 'مرسل رسائل الموقع والتأكد من وصولها.',
		'theme'    => 'النسخة العاملة والنسخ المحفوظة والرجوع إليها.',
	);
	return isset( $d[ $k ] ) ? $d[ $k ] : '';
}

/** الأقسام المتاحة للمستخدم الحالي. */
function wqp_visible_sections() {
	$all = wqp_sections();
	if ( ! wqp_unmapped_cz_sections() ) { unset( $all['other'] ); }
	return array_filter( $all, function ( $s ) { return current_user_can( $s[2] ); } );
}

/** بطاقات «تخصيص» في قسم من اللوحة: [القسم، العنوان، الوصف، العناصر]. تُستعمل للعرض وللبحث معًا. */
function wqp_block_cards( $b ) {
	$out = array();
	if ( $b[0] === 'cz_panel' || $b[0] === 'other' ) {
		foreach ( $b[0] === 'other' ? wqp_unmapped_cz_sections() : wqp_cz_panel_sections( $b[1] ) as $s ) { $out[] = array( $s->id, $s->title, $s->description, wqp_cz_section_controls( $s->id ) ); }
	} elseif ( $b[0] === 'cz_section' ) {
		$o = isset( $b[2] ) ? $b[2] : array();
		$s = wqp_cz_get_section( $b[1] );
		if ( $s ) {
			$named = isset( $o['title'] );
			$out[] = array( $s->id, $named ? $o['title'] : $s->title, $named ? '' : $s->description, wqp_cz_section_controls( $b[1], isset( $o['only'] ) ? $o['only'] : null, isset( $o['skip'] ) ? $o['skip'] : array() ) );
		}
	}
	return $out;
}

/** فهرس البحث في اللوحة: الأقسام والبطاقات وكل إعداد باسمه. يُطلب عند أول استعمال للبحث فقط. */
add_action( 'wp_ajax_wqp_index', function () {
	check_ajax_referer( 'wqp_index', 'nonce' );
	if ( ! wqp_can() ) { wp_send_json_error( null, 403 ); }
	$out = array();
	foreach ( wqp_visible_sections() as $k => $s ) {
		$url = wqp_url( $k );
		$out[] = array( $s[0], $s[3], $url );
		if ( $k === 'wp' ) { foreach ( wqp_wp_index() as $label => $at ) { $out[] = array( $label, $s[0], $url . $at ); } }
		foreach ( wqp_section_links( $k ) as $g ) {
			foreach ( $g['items'] as $it ) {
				if ( current_user_can( $it[2] ) ) { $out[] = array( $it[1], $s[0], wqp_url( $k, array( 'go' => rawurlencode( strpos( $it[0], '.php' ) !== false ? $it[0] : 'admin.php?page=' . $it[0] ) ) ) ); }
			}
		}
		foreach ( $s[4] as $b ) {
			foreach ( wqp_block_cards( $b ) as $c ) {
				if ( ! $c[3] ) { continue; }
				$out[] = array( wp_strip_all_tags( $c[1] ), $s[0], $url . '#cz-' . sanitize_html_class( $c[0] ) );
				foreach ( $c[3] as $ctl ) {
					if ( $ctl->setting instanceof WP_Customize_Setting && (string) $ctl->label !== '' ) { $out[] = array( wp_strip_all_tags( $ctl->label ), $s[0] . ' ← ' . wp_strip_all_tags( $c[1] ), $url . '#f-' . sanitize_html_class( $ctl->setting->id ) ); }
				}
			}
		}
	}
	wp_send_json_success( $out, null, JSON_UNESCAPED_UNICODE );
} );

/** أقسام «تخصيص» التي تعرضها اللوحة في مكان محدد (لمعرفة ما بقي لـ«إعدادات أخرى»). */
function wqp_mapped_cz_sections() {
	$ids = array();
	foreach ( wqp_sections() as $sec ) {
		foreach ( $sec[4] as $b ) {
			if ( $b[0] === 'cz_section' ) { $ids[] = $b[1]; }
			if ( $b[0] === 'cz_panel' ) { foreach ( wqp_cz_panel_sections( $b[1] ) as $s ) { $ids[] = $s->id; } }
		}
	}
	return $ids;
}
/** أقسام «تخصيص» الخاصة بالقالب التي لم تُصنَّف (تُعرض في «إعدادات أخرى» حتى لا يضيع إعداد جديد). */
function wqp_unmapped_cz_sections() {
	$mapped = wqp_mapped_cz_sections();
	$core   = array( 'title_tagline', 'colors', 'header_image', 'background_image', 'static_front_page', 'custom_css', 'themes' );
	$out = array();
	foreach ( wqp_cz_map()['sections'] as $s ) {
		if ( in_array( $s->id, $mapped, true ) || in_array( $s->id, $core, true ) || ! $s->check_capabilities() || ! wqp_cz_section_controls( $s->id ) ) { continue; }
		if ( $s->panel === 'nav_menus' || $s->panel === 'widgets' || strpos( $s->id, 'sidebar-widgets' ) === 0 || strpos( $s->id, 'nav_menu' ) === 0 ) { continue; }
		$out[] = $s;
	}
	return $out;
}

/* ---------- المسار ---------- */
add_action( 'init', function () {
	add_rewrite_rule( '^lwha/?$', 'index.php?wqp_panel=1', 'top' );
	/* القاعدة تُتحقق كل مرة (لا علامة تُضبط مرة واحدة): بعد تبديل القالب ذهابًا وإيابًا تُعاد. التحديث مرة كل ساعة على الأكثر. */
	if ( get_option( 'permalink_structure' ) && ! get_transient( 'wqp_rw_check' ) ) {
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) || ! isset( $rules['^lwha/?$'] ) ) { flush_rewrite_rules( false ); }
		set_transient( 'wqp_rw_check', 1, HOUR_IN_SECONDS );
	}
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'wqp_panel'; return $v; } );

/* ---------- رسائل الحفظ (للمستخدم الحالي فقط) ---------- */
function wqp_flash( $msg = null ) {
	$k = 'wqp_flash_' . get_current_user_id();
	if ( $msg !== null ) { set_transient( $k, $msg, 120 ); return null; }
	$m = get_transient( $k );
	if ( $m ) { delete_transient( $k ); }
	return $m;
}

/** وجهة الرجوع بعد الحفظ: داخل اللوحة فقط، وإلا الافتراضي. */
function wqp_return_url( $fallback ) {
	$r = isset( $_POST['wqp_return'] ) ? esc_url_raw( wp_unslash( $_POST['wqp_return'] ) ) : '';
	return ( $r && strpos( $r, wqp_url() ) === 0 ) ? $r : $fallback;
}
/* نماذج الصفحات القديمة (الإعدادات العامة…) ترجع إلى اللوحة بعد الحفظ إن أُرسلت منها */
add_filter( 'wp_redirect', function ( $loc ) {
	global $pagenow;
	if ( $pagenow !== 'admin-post.php' || empty( $_POST['wqp_return'] ) || ! is_user_logged_in() ) { return $loc; }
	$r = wqp_return_url( '' );
	if ( $r === '' ) { return $loc; }
	if ( preg_match( '/[?&](updated|saved)=/', (string) $loc ) ) { wqp_flash( array( 'ok', 'حُفظت التغييرات.' ) ); }
	return $r;
}, 20 );

/* ---------- اللوحة الافتراضية ---------- */
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	if ( ! ( $user instanceof WP_User ) || ! wqp_can( $user ) ) { return $to; }
	$req = (string) $requested;
	$dash = untrailingslashit( admin_url() );
	$path = $req === '' ? '' : untrailingslashit( (string) strtok( $req, '?' ) );
	return ( $req === '' || $path === $dash || $path === untrailingslashit( admin_url( 'index.php' ) ) ) ? wqp_url() : $to;
}, 20, 3 );
add_action( 'admin_init', function () {
	global $pagenow;
	if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || $pagenow !== 'index.php' || ! empty( $_GET['page'] ) || ! empty( $_GET['wqp-wp'] ) || is_network_admin() || is_user_admin() ) { return; }
	if ( ! wqp_can() || ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) ) { return; }
	wp_safe_redirect( wqp_url() );
	exit;
}, 2 );
add_action( 'admin_menu', function () {
	if ( ! wqp_can() ) { return; }
	add_menu_page( 'لوحة الموقع', 'لوحة الموقع', 'read', 'wqp-panel', '__return_null', 'dashicons-layout', 2.5 );
}, 99 );
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && $_GET['page'] === 'wqp-panel' && ! wp_doing_ajax() ) { wp_safe_redirect( wqp_url() ); exit; }
}, 1 );
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( wqp_can() ) { $bar->add_node( array( 'id' => 'wqp-panel', 'title' => 'لوحة الموقع', 'href' => wqp_url() ) ); }
}, 60 );

/**
 * التحديثات المتاحة لمن يملك صلاحيتها: [النص القصير، الشرح، الرابط، العدد].
 * قراءة مما حفظه آخر فحص، بلا اتصال، فلا تبطئ الصفحة.
 */
function wqp_updates() {
	static $out = null;
	if ( $out !== null ) { return $out; }
	$out = array();
	if ( current_user_can( 'update_themes' ) ) {
		$m = get_site_transient( 'wq_manifest' );
		if ( is_array( $m ) && isset( $m['version'] ) && version_compare( $m['version'], wq_theme_version(), '>' ) ) {
			$out[] = array( 'تحديث القالب ' . $m['version'], 'صدر الإصدار ' . $m['version'] . ' من القالب', wqp_url( 'theme' ), 1 );
		}
	}
	$d   = wp_get_update_data();
	$t   = get_site_transient( 'update_themes' );
	$own = isset( $t->response ) && is_array( $t->response ) && isset( $t->response[ get_template() ] ) ? 1 : 0; /* قالبنا له تنبيهه أعلاه، فلا يُعدّ مرتين */
	$n = (int) $d['counts']['plugins'] + max( 0, (int) $d['counts']['themes'] - $own ) + (int) $d['counts']['translations'];
	if ( current_user_can( 'update_core' ) ) {
		$c = get_site_transient( 'update_core' );
		if ( isset( $c->updates[0]->response ) && $c->updates[0]->response === 'upgrade' ) { $n++; }
	}
	if ( $n > 0 ) { $out[] = array( 'تحديثات ووردبريس', 'تحديثات ووردبريس والإضافات: ' . number_format_i18n( $n ), wqp_go( 'update-core.php' ), $n ); }
	return $out;
}
/** أزرار التحديث في شريط الموقع ($cls = wqp-bar__upd) وفي رأس اللوحة ($cls = wqp-link). */
function wqp_updates_links( $cls, $txt = '' ) {
	foreach ( wqp_updates() as $x ) {
		echo '<a class="' . esc_attr( $cls ) . ' wqp-upd" href="' . esc_url( $x[2] ) . '" title="' . esc_attr( $x[1] ) . '" aria-label="' . esc_attr( $x[1] ) . '"><span class="dashicons dashicons-update"></span><b class="wqp-upd__n">' . esc_html( number_format_i18n( $x[3] ) ) . '</b><span class="' . esc_attr( $txt ) . '">' . esc_html( $x[0] ) . '</span></a>';
	}
}

/* ---------- الصفحة ---------- */
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'wqp_panel' ) ) { return; }
	if ( ! is_user_logged_in() ) { auth_redirect(); }
	if ( ! wqp_can() ) { wp_die( 'هذه اللوحة لإدارة الموقع فقط.', 'غير مصرّح', array( 'response' => 403 ) ); }
	/* صفحة داخل إطار اللوحة طلبت اللوحة نفسها (مثلًا بعد حفظ أو رابط «الرئيسية»): تُفتح في النافذة كلها لا داخل الإطار */
	send_frame_options_header();
	if ( isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) && $_SERVER['HTTP_SEC_FETCH_DEST'] === 'iframe' ) {
		$args = array();
		if ( isset( $_GET['go'] ) ) { $g = wqp_frame_path( wp_unslash( $_GET['go'] ) ); if ( $g !== '' ) { $args['go'] = rawurlencode( $g ); } }
		if ( isset( $_GET['edit'] ) ) { $e = wp_unslash( $_GET['edit'] ); $args['edit'] = $e === 'new' ? 'new' : absint( $e ); } /* فتح المحرر نفسه في النافذة كلها */
		$to = wqp_url( isset( $_GET['s'] ) ? sanitize_key( wp_unslash( $_GET['s'] ) ) : '', $args );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><script>top.location.href=' . wp_json_encode( esc_url_raw( $to ) ) . ';</script>';
		exit;
	}
	require_once ABSPATH . 'wp-admin/includes/template.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$secs = wqp_visible_sections();
	$cur  = isset( $_GET['s'] ) ? wqp_alias( sanitize_key( wp_unslash( $_GET['s'] ) ) ) : 'overview';
	if ( ! $secs ) { wp_die( 'لا توجد أقسام متاحة لحسابك في هذه اللوحة.', 'غير مصرّح', array( 'response' => 403 ) ); }
	if ( ! isset( $secs[ $cur ] ) ) { $cur = (string) array_key_first( $secs ); }
	$frame = isset( $_GET['go'] ) ? wqp_frame_path( wp_unslash( $_GET['go'] ) ) : ''; /* لا نستعمل p: اسم محجوز في ووردبريس لرقم المنشور */
	if ( $frame === '' && ! empty( $secs[ $cur ][5] ) ) { $frame = wqp_frame_path( $secs[ $cur ][5] ); }
	nocache_headers();
	send_frame_options_header();
	wqp_render( $cur, $secs, $frame );
	exit;
} );

/** ألوان الموقع وخطوطه (المظهر ← ألوان وخطوط الموقع) لتطابق اللوحة هوية الموقع */
function wqp_theme_css() {
	/* لوحة ألوان القالب (وقار: عام ← الألوان): الداكن للقائمة، والبحري للأزرار، والذهبي للخطوط الزخرفية */
	$c = function ( $k, $d ) { $v = function_exists( 'wqar_color' ) ? sanitize_hex_color( (string) wqar_color( $k ) ) : ''; return $v ? $v : $d; };
	$css  = '--wqp-acc:' . $c( 'sea', '#1e5c57' ) . ';--wqp-acc2:' . $c( 'ink', '#10302f' ) . ';--wqp-on:#ffffff;--wqp-gold:' . $c( 'gold', '#c79632' ) . ';';
	$css .= '--wqp-bg:' . $c( 'mist', '#eef3f2' ) . ';--wqp-card:#ffffff;--wqp-ink:' . $c( 'text', '#1b2524' ) . ';--wqp-mute:' . $c( 'muted', '#5b6b69' ) . ';';
	$css .= '--wqp-line:' . $c( 'line', '#d5dfdd' ) . ';--wqp-soft:' . $c( 'mist', '#eef3f2' ) . ';--wqp-ok:#1f8a5b;';
	if ( function_exists( 'wqar_font_stack' ) && function_exists( 'wqar_font_choice' ) ) {
		$css .= '--wqp-font:' . wqar_font_stack( wqar_font_choice( 'wqar_font_body', 'plex' ) ) . ';--wqp-font-head:' . wqar_font_stack( wqar_font_choice( 'wqar_font_heading', 'reem' ) ) . ';';
	}
	return ':root{' . $css . '}';
}

function wqp_render( $cur, $secs, $frame = '' ) {
	$GLOBALS['wqp_cur'] = $cur;
	/* العناوين كما كُتبت (الحالة ظاهرة في شارة مستقلة)، كما في لوحة ووردبريس */
	add_filter( 'protected_title_format', function () { return '%s'; } );
	add_filter( 'private_title_format', function () { return '%s'; } );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'dashicons' );
	wp_enqueue_style( 'wqp-panel', get_template_directory_uri() . '/assets/panel.css', array(), $v );
	wp_add_inline_style( 'wqp-panel', wqp_theme_css() );
	if ( function_exists( 'wqar_fonts_url' ) && wqar_fonts_url() !== '' ) { wp_enqueue_style( 'wqp-fonts', wqar_fonts_url(), array(), null ); }
	wp_enqueue_script( 'wqp-panel', get_template_directory_uri() . '/assets/panel.js', array(), $v, true );
	$blocks = $secs[ $cur ][4];
	if ( $frame === '' && array_intersect( array( 'cz_panel', 'cz_section', 'other' ), array_column( $blocks, 0 ) ) ) { wp_enqueue_media(); }
	foreach ( $frame === '' ? $blocks : array() as $b ) {
		if ( $b[0] === 'editor' ) { wqp_editor_enqueue( $b[1] ); }
	}
	$user = wp_get_current_user();
	/* أيقونة الموقع أولًا: ملوّنة، أما شعار الترويسة فقد يكون أبيض فلا يظهر على شريط اللوحة الأبيض */
	$logo = get_site_icon_url( 192 ) ?: ( has_custom_logo() ? wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' ) : '' );
	$flash = wqp_flash();
	?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $secs[ $cur ][0] . ' — لوحة ' . get_bloginfo( 'name' ) ); ?></title>
<?php wp_print_styles(); ?>
<script>var ajaxurl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;</script>
</head>
<body class="wqp wqp--<?php echo esc_attr( $cur ); ?><?php echo $frame !== '' ? ' wqp--frame' : ''; ?>">
<header class="wqp-top">
	<button type="button" class="wqp-menu" aria-label="القائمة" aria-expanded="false" data-wqp-menu><span class="dashicons dashicons-menu-alt3"></span></button>
	<a class="wqp-brand" href="<?php echo esc_url( wqp_url() ); ?>">
		<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt=""><?php endif; ?>
		<span><b><?php bloginfo( 'name' ); ?></b><small>لوحة الموقع</small></span>
	</a>
	<span class="wqp-gap"></span>
	<?php wqp_updates_links( 'wqp-link' ); ?>
	<a class="wqp-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span><span>الموقع</span></a>
	<?php if ( current_user_can( 'edit_theme_options' ) ) : ?><a class="wqp-link wqp-link--pv" href="<?php echo esc_url( wqp_url( $cur, array( 'go' => rawurlencode( 'customize.php' ) ) ) ); ?>"><span class="dashicons dashicons-admin-appearance"></span><span>المعاينة الحية</span></a><?php endif; ?>
	<a class="wqp-link wqp-link--wp" href="<?php echo esc_url( admin_url( 'index.php?wqp-wp=1' ) ); ?>" title="فتح لوحة ووردبريس الأساسية"><span class="dashicons dashicons-wordpress"></span><span>ووردبريس الأساسية</span></a>
	<span class="wqp-user"><?php echo get_avatar( $user->ID, 28 ); ?><span><?php echo esc_html( $user->display_name ); ?></span></span>
</header>
<nav class="wqp-side" aria-label="أقسام اللوحة">
	<form class="wqp-find" role="search" data-wqp-find data-nonce="<?php echo esc_attr( wp_create_nonce( 'wqp_index' ) ); ?>"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" placeholder="ابحث عن قسم أو إعداد" aria-label="ابحث عن قسم أو إعداد" autocomplete="off"></form>
	<div class="wqp-found" data-wqp-found aria-live="polite" hidden></div>
	<div class="wqp-nav">
<?php
	$grp = '';
	foreach ( $secs as $k => $s ) {
		if ( $s[3] !== $grp ) { $grp = $s[3]; echo '<p class="wqp-side__grp">' . esc_html( $grp ) . '</p>'; }
		printf( '<a href="%s"%s><span class="dashicons dashicons-%s"></span><span>%s</span></a>', esc_url( wqp_url( $k ) ), $k === $cur ? ' class="on" aria-current="page"' : '', esc_attr( $s[1] ), esc_html( $s[0] ) );
	}
?>
	<a class="wqp-out" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><span class="dashicons dashicons-exit"></span><span>تسجيل الخروج</span></a>
	</div>
</nav>
<div class="wqp-scrim" data-wqp-scrim></div>
<main class="wqp-main">
	<?php if ( $frame !== '' ) : ?>
	<div class="wqp-framebar">
		<a class="wqp-btn wqp-btn--ghost" href="<?php echo esc_url( wqp_url( $cur ) ); ?>"><span class="dashicons dashicons-arrow-right-alt2"></span> <?php echo esc_html( $secs[ $cur ][0] ); ?></a>
		<span class="wqp-framebar__t" data-wqp-ftitle></span>
		<span class="wqp-gap"></span>
		<span class="wqp-framebar__load" data-wqp-fload hidden>جارٍ التحميل…</span>
	</div>
	<iframe class="wqp-frame" data-wqp-frame data-sec="<?php echo esc_attr( $cur ); ?>" data-base="<?php echo esc_attr( untrailingslashit( admin_url() ) ); ?>" src="<?php echo esc_url( admin_url( $frame ) ); ?>" title="<?php echo esc_attr( $secs[ $cur ][0] ); ?>"></iframe>
	<?php else : ?>
	<header class="wqp-head"><span class="dashicons dashicons-<?php echo esc_attr( $secs[ $cur ][1] ); ?>" aria-hidden="true"></span><div><h1><?php echo esc_html( $secs[ $cur ][0] ); ?></h1><?php if ( wqp_section_desc( $cur ) !== '' ) : ?><p><?php echo esc_html( wqp_section_desc( $cur ) ); ?></p><?php endif; ?></div></header>
	<?php if ( $flash ) : ?><div class="wqp-flash wqp-flash--<?php echo esc_attr( $flash[0] ); ?>" role="status"><?php echo esc_html( $flash[1] ); ?></div><?php endif; ?>
	<?php wqp_section( $cur, $blocks ); ?>
	<?php endif; ?>
</main>
<?php
	if ( did_action( 'wp_enqueue_media' ) ) { wp_print_media_templates(); }
	wp_print_scripts();
	wp_print_footer_scripts();
?>
</body>
</html>
<?php
}

function wqp_section( $cur, $blocks ) {
	if ( $cur === 'overview' ) { wqp_overview(); return; }
	if ( $cur === 'wp' ) { wqp_wp_page(); return; }
	$ret = wqp_url( $cur );
	foreach ( $blocks as $b ) {
		switch ( $b[0] ) {
			case 'cz_panel':
			case 'cz_section':
			case 'other':
				foreach ( wqp_block_cards( $b ) as $c ) { wqp_cz_section_form( $c[1], $c[2], $c[3], $ret, $c[0] ); }
				break;
			case 'editor':
				wqp_editor_section( $b[1], $cur );
				break;
			case 'drive': /* مفتاح Drive وأبعاد المشغّل: النموذج نفسه الذي في «المظهر ← إعدادات وقار» */
				if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'wqar_admin_tab_video' ) ) { break; }
				echo '<section class="wqp-card wqp-card--legacy" id="cz-drive"><header class="wqp-card__head"><h2>Google Drive</h2></header>';
				ob_start();
				wqar_admin_tab_video();
				echo preg_replace( '#(<form\b[^>]*admin-post\.php[^>]*>)#', '$1<input type="hidden" name="wqp_return" value="' . esc_attr( $ret ) . '">', (string) ob_get_clean(), 1 ); // phpcs:ignore -- مخرجات دالة القالب نفسها مهرَّبة
				echo '</section>';
				break;
			case 'theme':
				wqp_theme_page();
				break;
			case 'launch':
				wqp_launch_page( $b[1] );
				break;
			case 'mail':
				wqp_mail_page();
				break;
			case 'links':
				wqp_links_page( wqp_section_links( $b[1] ) );
				break;
		}
	}
}

/* ---------- الروابط (إدارة المحتوى والأعضاء والأدوات في صفحاتها) ---------- */
function wqp_admin_link( $slug ) {
	$p = strpos( $slug, '.php' ) !== false ? $slug : 'admin.php?page=' . $slug;
	$s = isset( $GLOBALS['wqp_cur'] ) ? $GLOBALS['wqp_cur'] : 'overview';
	return wqp_url( $s, array( 'go' => rawurlencode( $p ) ) );
}
function wqp_organize_links() {
	return array(
		array( 'title' => 'التصنيف', 'items' => array(
			array( 'edit-tags.php?taxonomy=category', 'التصنيفات', 'manage_categories' ),
			array( 'edit-tags.php?taxonomy=post_tag', 'الوسوم', 'manage_categories' ),
		) ),
		array( 'title' => 'الصفحات والقوائم', 'items' => array(
			array( 'edit.php?post_type=page', 'الصفحات', 'edit_pages' ),
			array( 'nav-menus.php', 'القوائم', 'edit_theme_options' ),
			array( 'upload.php', 'مكتبة الوسائط', 'upload_files' ),
		) ),
	);
}
function wqp_links_page( $groups, $titled = true ) {
	echo '<div class="wqp-links">';
	foreach ( $groups as $g ) {
		$items = array_filter( $g['items'], function ( $it ) { return current_user_can( $it[2] ); } );
		if ( ! $items ) { continue; }
		echo '<section class="wqp-card"><header class="wqp-card__head"><h2>' . esc_html( $g['title'] ) . '</h2></header><ul class="wqp-linklist">';
		foreach ( $items as $it ) {
			echo '<li><a href="' . esc_url( wqp_admin_link( $it[0] ) ) . '"><span>' . esc_html( $it[1] ) . '</span><span class="dashicons dashicons-arrow-left-alt2"></span></a></li>';
		}
		echo '</ul></section>';
	}
	echo '</div>';
}

/* ---------- نظرة عامة ---------- */
function wqp_count( $type ) {
	if ( ! post_type_exists( $type ) ) { return null; }
	$c = wp_count_posts( $type );
	return (int) ( isset( $c->publish ) ? $c->publish : 0 );
}
/** ما ينتظر تصرفًا من المستخدم الحالي: [النص، الرابط، نص الزر]. */
function wqp_attention() {
	$out = array();
	foreach ( wqp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->publish_posts ) || ! current_user_can( $o->cap->edit_others_posts ) ) { continue; }
		$c = wp_count_posts( $pt, 'readable' );
		if ( ! empty( $c->pending ) ) { $out[] = array( $t['plural'] . ' بانتظار المراجعة: ' . number_format_i18n( (int) $c->pending ), wqp_url( 'c_' . $pt, array( 'st' => 'pending' ) ), 'مراجعة' ); }
	}
	if ( current_user_can( 'manage_options' ) && wqp_mail_state() !== 'ready' ) {
		$out[] = array( wqp_mail_state() === 'error' ? 'تعذّر إرسال آخر رسالة من بريد الموقع' : 'لم يُؤكَّد بريد الموقع بعد', wqp_url( 'mail' ), 'فتح البريد' );
	}
	foreach ( wqp_updates() as $x ) { $out[] = array( $x[1], $x[2], 'عرض' ); }
	return $out;
}
function wqp_overview() {
	$todo = wqp_attention();
	if ( $todo || current_user_can( 'manage_options' ) ) {
		echo '<section class="wqp-card wqp-todo' . ( $todo ? '' : ' is-ok' ) . '"><header class="wqp-card__head"><h2>' . ( $todo ? 'يحتاج انتباهك' : 'لا شيء ينتظرك الآن' ) . '</h2></header>';
		if ( $todo ) {
			echo '<ul>';
			foreach ( $todo as $x ) { echo '<li><span>' . esc_html( $x[0] ) . '</span><a class="wqp-btn" href="' . esc_url( $x[1] ) . '">' . esc_html( $x[2] ) . '</a></li>'; }
			echo '</ul>';
		}
		echo '</section>';
	}
	echo '<div class="wqp-tiles">';
	foreach ( wqp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->edit_posts ) ) { continue; }
		echo '<a class="wqp-tile" href="' . esc_url( wqp_url( 'c_' . $pt ) ) . '"><span class="dashicons dashicons-' . esc_attr( $t['icon'] ) . '"></span><b>' . esc_html( number_format_i18n( (int) wqp_count( $pt ) ) ) . '</b><span>' . esc_html( $t['plural'] ) . '</span></a>';
	}
	echo '</div>';
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>إضافة سريعة</h2></header><div class="wqp-quick">';
	foreach ( wqp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->create_posts ) ) { continue; }
		echo '<a class="wqp-btn" href="' . esc_url( wqp_editor_url( $pt, 'new' ) ) . '"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( $t['add'] ) . '</a>';
	}
	echo '</div></section>';
	wqp_editor_recent();
}

/* ---------- صفحات ووردبريس داخل إطار اللوحة ----------
 * تُخفى قوائم ووردبريس وشريطها وتذييلها فتبدو الصفحة جزءًا من اللوحة. الروابط داخل لوحة الإدارة تبقى في الإطار،
 * وروابط الموقع تُفتح في تبويب جديد، ورابط «الرئيسية» في ووردبريس يعيد إلى اللوحة. */
add_action( 'admin_head', 'wqp_embed_head', 0 );
add_action( 'customize_controls_print_scripts', 'wqp_embed_head', 0 );
function wqp_embed_head() {
	if ( ! wqp_can() ) { return; }
	?>
<script>(function(){try{if(window.top!==window.self&&window.top.document.body.classList.contains('wqp')){document.documentElement.classList.add('wqp-embed');}}catch(e){}})();</script>
<style>
html.wqp-embed.wp-toolbar{padding-top:0!important}
.wqp-embed #wpadminbar,.wqp-embed #adminmenumain,.wqp-embed #adminmenuback,.wqp-embed #adminmenuwrap,.wqp-embed #wpfooter,.wqp-embed #screen-meta-links .contextual-help-link-wrap{display:none!important}
.wqp-embed #wpcontent,.wqp-embed #wpfooter{margin-right:0!important;margin-left:0!important}
.wqp-embed #wpbody-content{padding-bottom:20px}
.wqp-embed .wrap{margin-top:14px}
.wqp-embed #customize-header-actions .customize-controls-close{display:none!important}
</style>
<?php
}
add_action( 'admin_print_footer_scripts', 'wqp_embed_footer', 99 );
add_action( 'customize_controls_print_footer_scripts', 'wqp_embed_footer', 99 );
function wqp_embed_footer() {
	if ( ! wqp_can() ) { return; }
	?>
<script>(function(){
if(!document.documentElement.classList.contains('wqp-embed'))return;
var admin=<?php echo wp_json_encode( untrailingslashit( admin_url() ) ); ?>,panel=<?php echo wp_json_encode( wqp_url() ); ?>;
document.addEventListener('click',function(e){
	var a=e.target.closest?e.target.closest('a[href]'):null; if(!a||e.defaultPrevented)return;
	var h=a.href; if(!h||h.indexOf('javascript:')===0||a.getAttribute('href').charAt(0)==='#')return;
	if(/\/wp-admin\/(index\.php)?(\?.*)?$/.test(h.split('#')[0])&&h.indexOf('wqp-wp=1')<0){e.preventDefault();top.location.href=panel;return;}
	if(h.indexOf(admin+'/')!==0&&h!==admin){a.target='_blank';a.rel='noopener';}
},true);
})();</script>
<?php
}

/* ---------- شريط اللوحة العلوي في الموقع (بدل شريط ووردبريس) ----------
 * لمن يستخدم اللوحة: يُخفى شريط ووردبريس في صفحات الموقع ويظهر شريط اللوحة بألوان الموقع، وكل روابطه تفتح داخل اللوحة.
 * بنفس ارتفاع شريط ووردبريس وبصنف admin-bar، فتبقى إزاحة الترويسة الثابتة في القالب صحيحة. */
function wqp_go( $admin, $sec = 'overview' ) {
	$rel = strpos( (string) $admin, admin_url() ) === 0 ? substr( (string) $admin, strlen( admin_url() ) ) : (string) $admin;
	$rel = wqp_frame_path( $rel );
	return $rel !== '' ? wqp_url( $sec, array( 'go' => rawurlencode( $rel ) ) ) : wqp_url( $sec );
}
function wqp_bar_on() { return ! is_admin() && is_user_logged_in() && wqp_can() && ! get_query_var( 'wqp_panel' ); }
add_filter( 'show_admin_bar', function ( $show ) { return is_admin() ? $show : false; }, 20 ); /* لا شريط ووردبريس في الموقع لأحد؛ شريط اللوحة لفريق الموقع فقط */
add_filter( 'body_class', function ( $c ) { if ( wqp_bar_on() ) { $c[] = 'admin-bar'; $c[] = 'wqp-has-bar'; } return $c; } );
add_action( 'wp_head', function () {
	if ( ! wqp_bar_on() ) { return; }
	wp_enqueue_style( 'dashicons' );
	echo '<style id="wqp-bar-css">' . wqp_theme_css() . '
html{margin-top:32px!important}
.wqp-bar{position:fixed;top:0;inset-inline:0;z-index:99999;height:32px;display:flex;align-items:center;gap:2px;padding:0 10px;background:var(--wqp-acc2);color:var(--wqp-on);font:13px/1 var(--wqp-font);direction:rtl;box-shadow:inset 0 -2px 0 var(--wqp-gold)}
.wqp-bar a,.wqp-bar button{display:inline-flex;align-items:center;gap:5px;height:32px;padding:0 10px;color:var(--wqp-on)!important;text-decoration:none!important;background:none;border:0;font:inherit;cursor:pointer;white-space:nowrap}
.wqp-bar a:hover,.wqp-bar a:focus-visible,.wqp-bar__dd:hover>button,.wqp-bar__dd:focus-within>button{background:rgba(255,255,255,.12)}
.wqp-bar .dashicons{font-size:17px;width:17px;height:17px;line-height:1}
.wqp-bar__home{font-weight:700}
.wqp-bar__home .dashicons{color:var(--wqp-gold)}
.wqp-bar__gap{flex:1}
.wqp-bar__gap~.wqp-bar__dd ul{inset-inline:auto 0}
.wqp-upd__n{min-width:18px;padding:2px 5px;border-radius:9px;background:var(--wqp-gold);color:#1b1b1b;font-size:11px;line-height:14px;text-align:center}
.wqp-bar__dd{position:relative}
.wqp-bar__dd ul{display:none;position:absolute;top:32px;inset-inline-start:0;min-width:180px;margin:0;padding:6px 0;list-style:none;background:var(--wqp-acc2);box-shadow:0 8px 20px rgba(0,0,0,.25);border-radius:0 0 8px 8px}
.wqp-bar__dd:hover ul,.wqp-bar__dd:focus-within ul{display:block}
.wqp-bar__dd ul a{display:flex;width:100%;height:34px}
.wqp-bar img{width:20px;height:20px;margin:0;border-radius:50%}
@media (max-width:782px){html{margin-top:46px!important}.wqp-bar{height:46px}.wqp-bar a,.wqp-bar button{height:46px;padding:0 9px}.wqp-bar__dd ul{top:46px}.wqp-bar .wqp-bar__t{display:none}}
@media (max-width:600px){.wqp-bar{position:absolute}}
@media (max-width:480px){.wqp-bar{gap:0;padding:0 4px}.wqp-bar a,.wqp-bar button{padding:0 7px}.wqp-upd~.wqp-upd,.wqp-bar__pv{display:none!important}}
</style>' . "\n";
}, 99 );
add_action( 'wp_body_open', 'wqp_bar_render', 0 );
function wqp_bar_render() {
	static $done = false;
	if ( $done || ! wqp_bar_on() ) { return; }
	$done = true;
	$u    = wp_get_current_user();
	$edit = '';
	$obj  = get_queried_object();
	if ( is_singular() && $obj instanceof WP_Post && current_user_can( 'edit_post', $obj->ID ) ) {
		$edit = isset( wqp_editor_types()[ $obj->post_type ] ) ? wqp_editor_url( $obj->post_type, $obj->ID ) : wqp_go( (string) get_edit_post_link( $obj->ID, 'raw' ), 'organize' );
	} elseif ( ( is_category() || is_tag() || is_tax() ) && $obj instanceof WP_Term && current_user_can( 'edit_term', $obj->term_id ) ) {
		$edit = wqp_go( (string) get_edit_term_link( $obj->term_id, $obj->taxonomy ), 'organize' );
	}
	$new = array();
	foreach ( wqp_editor_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( $o && current_user_can( $o->cap->create_posts ) ) { $new[] = array( wqp_editor_url( $pt, 'new' ), $t['single'] ); }
	}
	$po = get_post_type_object( 'page' );
	if ( $po && current_user_can( $po->cap->create_posts ) ) { $new[] = array( wqp_go( 'post-new.php?post_type=page', 'organize' ), 'صفحة' ); }
	?>
<div class="wqp-bar" role="navigation" aria-label="شريط لوحة الموقع">
	<a class="wqp-bar__home" href="<?php echo esc_url( wqp_url() ); ?>"><span class="dashicons dashicons-layout"></span><span>لوحة الموقع</span></a>
	<a href="<?php echo esc_url( wqp_url( 'c_wqar_book' ) ); ?>"><span class="dashicons dashicons-book"></span><span class="wqp-bar__t">الكتب</span></a>
	<?php if ( $new ) : ?>
	<div class="wqp-bar__dd"><button type="button" aria-haspopup="true"><span class="dashicons dashicons-plus-alt2"></span><span class="wqp-bar__t">جديد</span></button>
		<ul><?php foreach ( $new as $n ) { echo '<li><a href="' . esc_url( $n[0] ) . '">' . esc_html( $n[1] ) . '</a></li>'; } ?></ul>
	</div>
	<?php endif; ?>
	<?php if ( $edit ) : ?><a href="<?php echo esc_url( $edit ); ?>"><span class="dashicons dashicons-edit"></span><span class="wqp-bar__t">تحرير هذه الصفحة</span></a><?php endif; ?>
	<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
	<a href="<?php echo esc_url( wqp_url( 'design' ) ); ?>"><span class="dashicons dashicons-admin-generic"></span><span class="wqp-bar__t">الإعدادات</span></a>
	<a class="wqp-bar__pv" href="<?php echo esc_url( wqp_go( 'customize.php?url=' . rawurlencode( set_url_scheme( 'http://' . ( isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/' ) ) ), 'design' ) ); ?>"><span class="dashicons dashicons-admin-appearance"></span><span class="wqp-bar__t">المعاينة الحية</span></a>
	<?php endif; ?>
	<?php wqp_updates_links( 'wqp-bar__upd', 'wqp-bar__t' ); ?>
	<span class="wqp-bar__gap"></span>
	<div class="wqp-bar__dd"><button type="button" aria-haspopup="true"><?php echo get_avatar( $u->ID, 20 ); ?><span class="wqp-bar__t"><?php echo esc_html( $u->display_name ); ?></span></button>
		<ul>
			<li><a href="<?php echo esc_url( admin_url( 'index.php?wqp-wp=1' ) ); ?>"><span class="dashicons dashicons-wordpress"></span>ووردبريس الأساسية</a></li>
			<li><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><span class="dashicons dashicons-exit"></span>تسجيل الخروج</a></li>
		</ul>
	</div>
</div>
<?php
}
/* احتياط لقالب لا يستدعي wp_body_open */
add_action( 'wp_footer', 'wqp_bar_render', 0 );

/* صفحة الإنقاذ وشاشة العطل: inc/site-core.php وinc/mu-rescue.php */
add_action( 'after_switch_theme', function () { delete_transient( 'wqp_rw_check' ); flush_rewrite_rules( false ); } );

/* تبويب «القالب والنسخ الاحتياطية» القديم في «إعدادات وقار» يُفتح الآن في «القالب والنسخ» في اللوحة */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! isset( $_GET['page'] ) || $_GET['page'] !== 'wqar-settings' || ! isset( $_GET['tab'] ) || $_GET['tab'] !== 'theme' || ! empty( $_GET['wqp-wp'] ) || ! wqp_can() ) { return; }
	wp_safe_redirect( wqp_url( 'theme' ) );
	exit;
} );

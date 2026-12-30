<?php
/**
 * لوحة الموقع المستقلة: موقعك/lwha
 *
 * كل إعدادات القالب في مكان واحد ومرتبة حسب الموضوع (لا حسب الملف الذي سجّلها):
 *   الهوية ← المظهر (الألوان والخطوط) ← الترويسة والتذييل ← وسائل التواصل ← الصفحة الرئيسية
 *   ← القوائم والبطاقات ← صفحة المساق ← التعلّم والشهادات ← الدقائق العلمية ← أدوات الموقع
 *   ← الحماية ← التكاملات والمفاتيح، ثم «إعدادات أخرى» لأي قسم جديد لم يُصنَّف بعد.
 *
 * لا تُنقل أي قيمة محفوظة: كل إعداد يُقرأ ويُحفظ في مكانه الأصلي («تخصيص» أو rw_settings)،
 * فتبقى «المظهر ← تخصيص» وصفحات ووردبريس تعمل كما هي.
 * المحتوى: لكل قسم (المساقات، المقالات، الكتب، الدقائق العلمية، الصوتيات) قائمته في اللوحة ومحرّره الخاص
 * (inc/panel-editor.php)؛ والمساق يُحرَّر في «إدارة التعليم» نفسها داخل اللوحة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require_once get_template_directory() . '/inc/panel-fields.php';
require_once get_template_directory() . '/inc/panel-theme.php';
require_once get_template_directory() . '/inc/panel-mail.php';
require_once get_template_directory() . '/inc/panel-wp.php';
require_once get_template_directory() . '/inc/panel-inspect.php';
require_once get_template_directory() . '/inc/panel-editor.php';

/** من يستخدم اللوحة: نفس قاعدة القالب لدخول لوحة ووردبريس (المدير، أو من يسمح له الفلتر rwm_can_use_wp_admin) */
function rwp_can( $user = null ) {
	if ( class_exists( 'RWM_Profile' ) && method_exists( 'RWM_Profile', 'can_use_admin' ) ) { return RWM_Profile::can_use_admin( $user ); }
	return $user ? user_can( $user, 'manage_options' ) : current_user_can( 'manage_options' );
}

/**
 * صفحات ووردبريس تُعرض داخل اللوحة: ?go=مسار نسبي داخل wp-admin (مثل edit.php?post_type=rw_book).
 * يُقبل اسم ملف من wp-admin فقط ومعه معاملاته، فلا يمكن توجيه الإطار إلى موقع آخر.
 */
function rwp_frame_path( $p ) {
	$p = ltrim( trim( (string) $p ), '/' );
	if ( strpos( $p, 'wp-admin/' ) === 0 ) { $p = substr( $p, 9 ); }
	if ( strpos( $p, '\\' ) !== false ) { return ''; }
	return preg_match( '#^[a-z0-9_-]+\.php(\?[^\s<>"]*)?$#i', $p ) ? $p : '';
}

function rwp_url( $section = '', $args = array() ) {
	/* بلا روابط دائمة (Plain permalinks) لا يعمل /lwha: نستعمل ?rw_panel=1 */
	$u = get_option( 'permalink_structure' ) ? home_url( '/lwha' ) : add_query_arg( 'rw_panel', 1, home_url( '/' ) );
	if ( $section ) { $args = array( 's' => $section ) + $args; }
	return $args ? add_query_arg( $args, $u ) : $u;
}

/** أنواع المحتوى بترتيب ظهورها في اللوحة: المساقات أولًا. */
function rwp_panel_types() {
	$out = array();
	foreach ( rwp_list_types() as $pt ) { $out[ $pt ] = rwp_list_meta( $pt ); }
	return $out;
}

/**
 * الأقسام: [العنوان، الأيقونة (dashicons)، الصلاحية، المجموعة، الكتل].
 * الترتيب والأسماء موحدة في لوحات المواقع الثلاثة: الرئيسية ← القسم الخاص بالموقع ← المحتوى ← المظهر ← الإعدادات ← الإدارة.
 * الخاص برواق: «التعليم» (المساقات وصفحة المساق والتعلّم والشهادات)، و«الأعضاء» في الإدارة.
 * الكتل: cz_panel (كل أقسام لوحة في تخصيص)، cz_section (قسم، مع only/skip/title)، rw (أجزاء الإعدادات العامة)، editor، links، other.
 */
function rwp_sections() {
	$c = array();
	foreach ( rwp_panel_types() as $pt => $m ) {
		$o = get_post_type_object( $pt );
		if ( $o ) { $c[ 'c_' . $pt ] = array( $m['plural'], $m['icon'], $o->cap->edit_posts, $pt === 'rw_course' ? 'التعليم' : 'المحتوى', array( array( 'editor', $pt ) ) ); }
	}
	return array( 'overview' => array( 'نظرة عامة', 'dashboard', 'edit_posts', 'الرئيسية', array() ) )
	+ array_slice( $c, 0, isset( $c['c_rw_course'] ) ? 1 : 0, true ) + array(
		'course'   => array( 'صفحة المساق', 'welcome-widgets-menus', 'edit_theme_options', 'التعليم', array( array( 'cz_panel', 'rw_course_design' ) ) ),
		'learning' => array( 'التعلّم والشهادات', 'awards', 'manage_options', 'التعليم', array(
			array( 'rw', array( 'general', 'curriculum' ), 'التعلّم والمنهاج' ),
			array( 'rw', array( 'cert' ), 'شهادة الإتمام' ),
			array( 'links', 'learning' ),
		) ),
	) + $c + array(
		'organize' => array( 'التصنيفات والصفحات', 'category', 'edit_posts', 'المحتوى', array( array( 'links', 'organize' ) ) ),

		'identity' => array( 'الهوية والمشاركة', 'id', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'title_tagline', array( 'skip' => array( 'rw_fb_app_id' ), 'title' => 'اسم الموقع والشعار والأيقونة وما يظهر عند المشاركة' ) ),
		) ),
		'design'   => array( 'الألوان والخطوط', 'art', 'edit_theme_options', 'المظهر', array( array( 'cz_panel', 'rw_site_colors' ) ) ),
		'chrome'   => array( 'الترويسة والتذييل', 'align-full-width', 'edit_theme_options', 'المظهر', array( array( 'cz_panel', 'rw_p_chrome' ) ) ),
		'home'     => array( 'الصفحة الرئيسية', 'admin-home', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'static_front_page', array( 'title' => 'ما تعرضه الصفحة الرئيسية' ) ),
			array( 'cz_panel', 'rw_home' ),
		) ),
		'pages'    => array( 'الصفحات والبطاقات', 'grid-view', 'edit_theme_options', 'المظهر', array(
			array( 'rw', array( 'archive' ), 'أرشيف المساقات' ),
			array( 'cz_panel', 'rw_p_lists' ),
			array( 'cz_section', 'rw_vc_video', array( 'title' => 'صفحة الدقيقة العلمية: الألوان' ) ),
		) ),
		'social'   => array( 'وسائل التواصل', 'share', 'edit_theme_options', 'المظهر', array( array( 'cz_panel', 'rwh_social_panel' ) ) ),

		'features' => array( 'أدوات الموقع', 'admin-generic', 'edit_theme_options', 'الإعدادات', array(
			array( 'cz_section', 'rw_search' ), array( 'cz_section', 'rw_fab' ), array( 'cz_section', 'rw_pwa' ),
		) ),
		'protect'  => array( 'الحماية', 'shield', 'manage_options', 'الإعدادات', array(
			array( 'cz_section', 'rw_imgprot' ),
			array( 'rw', array( 'security' ), 'عنوانك وحدود المحاولات' ),
		) ),
		'keys'     => array( 'التكاملات والمفاتيح', 'admin-network', 'manage_options', 'الإعدادات', array(
			array( 'rw', array( 'drive' ), 'Google Drive' ),
			array( 'cz_section', 'rw_gprefill' ),
			array( 'cz_section', 'title_tagline', array( 'only' => array( 'rw_fb_app_id' ), 'title' => 'فيسبوك (معاينة المشاركة)' ) ),
		) ),
		'wp'       => array( 'إعدادات ووردبريس', 'wordpress', 'manage_options', 'الإعدادات', array() ),
		'other'    => array( 'إعدادات أخرى', 'admin-settings', 'edit_theme_options', 'الإعدادات', array( array( 'other' ) ) ),

		'members'  => array( 'الأعضاء', 'groups', 'manage_options', 'الإدارة', array() ),
		'mail'     => array( 'البريد', 'email', 'manage_options', 'الإدارة', array() ),
		'theme'    => array( 'القالب والنسخ', 'layout', 'manage_options', 'الإدارة', array() ),
		'tools'    => array( 'الاستيراد', 'admin-tools', 'manage_options', 'الإدارة', array() ),
	);
}
/** روابط صفحات ووردبريس داخل قسم. */
function rwp_section_links( $k ) {
	if ( $k === 'organize' ) { return rwp_organize_links(); }
	if ( $k === 'members' )  { return rwp_member_links(); }
	if ( $k === 'tools' )    { return rwp_tool_links(); }
	if ( $k === 'learning' ) { return array( array( 'title' => 'صفحات مرتبطة', 'items' => array( array( 'rw-welcome', 'مسار الترحيب (نافذة مساعد التعلم)', 'manage_options' ) ) ) ); }
	return array();
}
/** أسماء الأقسام القديمة (روابط محفوظة في المتصفح) إلى أسمائها الموحدة. */
function rwp_alias( $s ) {
	$old = array( 'lists' => 'pages', 'media' => 'pages' );
	return isset( $old[ $s ] ) ? $old[ $s ] : $s;
}

/** سطر تعريف تحت عنوان كل قسم. */
function rwp_section_desc( $k ) {
	$d = array(
		'overview' => 'ما ينتظرك، وأعداد المحتوى، وآخر ما عُدِّل.',
		'course'   => 'شكل صفحة المساق وأزرارها وألوانها.',
		'learning' => 'المنهاج وشهادة الإتمام ومسار الترحيب.',
		'members'  => 'الأعضاء والأسئلة الأمنية وفريق الموقع.',
		'tools'    => 'نقل محتوى سابق إلى أقسام الموقع.',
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
function rwp_visible_sections() {
	$all = rwp_sections();
	if ( ! rwp_unmapped_cz_sections() ) { unset( $all['other'] ); }
	return array_filter( $all, function ( $s ) { return current_user_can( $s[2] ); } );
}

/** بطاقات «تخصيص» في قسم من اللوحة: [القسم، العنوان، الوصف، العناصر]. تُستعمل للعرض وللبحث معًا. */
function rwp_block_cards( $b ) {
	$out = array();
	if ( $b[0] === 'cz_panel' || $b[0] === 'other' ) {
		foreach ( $b[0] === 'other' ? rwp_unmapped_cz_sections() : rwp_cz_panel_sections( $b[1] ) as $s ) { $out[] = array( $s->id, $s->title, $s->description, rwp_cz_section_controls( $s->id ) ); }
	} elseif ( $b[0] === 'cz_section' ) {
		$o = isset( $b[2] ) ? $b[2] : array();
		$s = rwp_cz_get_section( $b[1] );
		if ( $s ) {
			$named = isset( $o['title'] );
			$out[] = array( $s->id, $named ? $o['title'] : $s->title, $named ? '' : $s->description, rwp_cz_section_controls( $b[1], isset( $o['only'] ) ? $o['only'] : null, isset( $o['skip'] ) ? $o['skip'] : array() ) );
		}
	}
	return $out;
}

/** فهرس البحث في اللوحة: الأقسام والبطاقات وكل إعداد باسمه. يُطلب عند أول استعمال للبحث فقط. */
add_action( 'wp_ajax_rwp_index', function () {
	check_ajax_referer( 'rwp_index', 'nonce' );
	if ( ! rwp_can() ) { wp_send_json_error( null, 403 ); }
	$out = array();
	foreach ( rwp_visible_sections() as $k => $s ) {
		$url = rwp_url( $k );
		$out[] = array( $s[0], $s[3], $url );
		if ( $k === 'wp' ) { foreach ( rwp_wp_index() as $label => $at ) { $out[] = array( $label, $s[0], $url . $at ); } }
		foreach ( rwp_section_links( $k ) as $g ) {
			foreach ( $g['items'] as $it ) {
				if ( current_user_can( $it[2] ) ) { $out[] = array( $it[1], $s[0], rwp_url( $k, array( 'go' => rawurlencode( strpos( $it[0], '.php' ) !== false ? $it[0] : 'admin.php?page=' . $it[0] ) ) ) ); }
			}
		}
		foreach ( $s[4] as $b ) {
			foreach ( rwp_block_cards( $b ) as $c ) {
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
function rwp_mapped_cz_sections() {
	$ids = array();
	foreach ( rwp_sections() as $sec ) {
		foreach ( $sec[4] as $b ) {
			if ( $b[0] === 'cz_section' ) { $ids[] = $b[1]; }
			if ( $b[0] === 'cz_panel' ) { foreach ( rwp_cz_panel_sections( $b[1] ) as $s ) { $ids[] = $s->id; } }
		}
	}
	return $ids;
}
/** أقسام «تخصيص» الخاصة بالقالب التي لم تُصنَّف (تُعرض في «إعدادات أخرى» حتى لا يضيع إعداد جديد). */
function rwp_unmapped_cz_sections() {
	$mapped = rwp_mapped_cz_sections();
	$core   = array( 'title_tagline', 'colors', 'header_image', 'background_image', 'static_front_page', 'custom_css', 'themes' );
	$out = array();
	foreach ( rwp_cz_map()['sections'] as $s ) {
		if ( in_array( $s->id, $mapped, true ) || in_array( $s->id, $core, true ) || ! $s->check_capabilities() || ! rwp_cz_section_controls( $s->id ) ) { continue; }
		if ( $s->panel === 'nav_menus' || $s->panel === 'widgets' || strpos( $s->id, 'sidebar-widgets' ) === 0 || strpos( $s->id, 'nav_menu' ) === 0 ) { continue; }
		$out[] = $s;
	}
	return $out;
}

/* ---------- المسار ---------- */
add_action( 'init', function () {
	add_rewrite_rule( '^lwha/?$', 'index.php?rw_panel=1', 'top' );
	/* القاعدة تُتحقق كل مرة (لا علامة تُضبط مرة واحدة): بعد تبديل القالب ذهابًا وإيابًا تُعاد. التحديث مرة كل ساعة على الأكثر. */
	if ( get_option( 'permalink_structure' ) && ! get_transient( 'rwp_rw_check' ) ) {
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) || ! isset( $rules['^lwha/?$'] ) ) { flush_rewrite_rules( false ); }
		set_transient( 'rwp_rw_check', 1, HOUR_IN_SECONDS );
	}
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'rw_panel'; return $v; } );

/* ---------- رسائل الحفظ (للمستخدم الحالي فقط) ---------- */
function rwp_flash( $msg = null ) {
	$k = 'rwp_flash_' . get_current_user_id();
	if ( $msg !== null ) { set_transient( $k, $msg, 120 ); return null; }
	$m = get_transient( $k );
	if ( $m ) { delete_transient( $k ); }
	return $m;
}

/** وجهة الرجوع بعد الحفظ: داخل اللوحة فقط، وإلا الافتراضي. */
function rwp_return_url( $fallback ) {
	$r = isset( $_POST['rwp_return'] ) ? esc_url_raw( wp_unslash( $_POST['rwp_return'] ) ) : '';
	return ( $r && strpos( $r, rwp_url() ) === 0 ) ? $r : $fallback;
}
/* نماذج الصفحات القديمة (الإعدادات العامة…) ترجع إلى اللوحة بعد الحفظ إن أُرسلت منها */
add_filter( 'wp_redirect', function ( $loc ) {
	global $pagenow;
	if ( $pagenow !== 'admin-post.php' || empty( $_POST['rwp_return'] ) || ! is_user_logged_in() ) { return $loc; }
	$r = rwp_return_url( '' );
	if ( $r === '' ) { return $loc; }
	if ( strpos( (string) $loc, 'updated=' ) !== false ) { rwp_flash( array( 'ok', 'حُفظت التغييرات.' ) ); }
	return $r;
}, 20 );

/* ---------- اللوحة الافتراضية ---------- */
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	if ( ! ( $user instanceof WP_User ) || ! rwp_can( $user ) ) { return $to; }
	$req = (string) $requested;
	$dash = untrailingslashit( admin_url() );
	$path = $req === '' ? '' : untrailingslashit( (string) strtok( $req, '?' ) );
	return ( $req === '' || $path === $dash || $path === untrailingslashit( admin_url( 'index.php' ) ) ) ? rwp_url() : $to;
}, 20, 3 );
add_action( 'admin_init', function () {
	global $pagenow;
	if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || $pagenow !== 'index.php' || ! empty( $_GET['page'] ) || ! empty( $_GET['rw-wp'] ) || is_network_admin() || is_user_admin() ) { return; }
	if ( ! rwp_can() || ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) ) { return; }
	wp_safe_redirect( rwp_url() );
	exit;
}, 2 );
add_action( 'admin_menu', function () {
	if ( ! rwp_can() ) { return; }
	add_menu_page( 'لوحة الموقع', 'لوحة الموقع', 'read', 'rw-panel', '__return_null', 'dashicons-layout', 2.5 );
}, 99 );
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && $_GET['page'] === 'rw-panel' && ! wp_doing_ajax() ) { wp_safe_redirect( rwp_url() ); exit; }
}, 1 );
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( rwp_can() ) { $bar->add_node( array( 'id' => 'rw-panel', 'title' => 'لوحة الموقع', 'href' => rwp_url() ) ); }
}, 60 );

/**
 * التحديثات المتاحة لمن يملك صلاحيتها: [النص القصير، الشرح، الرابط، العدد].
 * قراءة مما حفظه آخر فحص، بلا اتصال، فلا تبطئ الصفحة.
 */
function rwp_updates() {
	static $out = null;
	if ( $out !== null ) { return $out; }
	$out = array();
	if ( current_user_can( 'update_themes' ) ) {
		$m = get_site_transient( 'wq_manifest' );
		if ( is_array( $m ) && isset( $m['version'] ) && version_compare( $m['version'], wq_theme_version(), '>' ) ) {
			$out[] = array( 'تحديث القالب ' . $m['version'], 'صدر الإصدار ' . $m['version'] . ' من القالب', rwp_url( 'theme' ), 1 );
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
	if ( $n > 0 ) { $out[] = array( 'تحديثات ووردبريس', 'تحديثات ووردبريس والإضافات: ' . number_format_i18n( $n ), rwp_go( 'update-core.php' ), $n ); }
	return $out;
}
/** أزرار التحديث في شريط الموقع ($cls = rwp-bar__upd) وفي رأس اللوحة ($cls = rwp-link). */
function rwp_updates_links( $cls, $txt = '' ) {
	foreach ( rwp_updates() as $x ) {
		echo '<a class="' . esc_attr( $cls ) . ' rwp-upd" href="' . esc_url( $x[2] ) . '" title="' . esc_attr( $x[1] ) . '" aria-label="' . esc_attr( $x[1] ) . '"><span class="dashicons dashicons-update"></span><b class="rwp-upd__n">' . esc_html( number_format_i18n( $x[3] ) ) . '</b><span class="' . esc_attr( $txt ) . '">' . esc_html( $x[0] ) . '</span></a>';
	}
}

/* ---------- الصفحة ---------- */
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'rw_panel' ) ) { return; }
	if ( ! is_user_logged_in() ) { auth_redirect(); }
	if ( ! rwp_can() ) { wp_die( 'هذه اللوحة لإدارة الموقع فقط.', 'غير مصرّح', array( 'response' => 403 ) ); }
	/* صفحة داخل إطار اللوحة طلبت اللوحة نفسها (مثلًا بعد حفظ أو رابط «الرئيسية»): تُفتح في النافذة كلها لا داخل الإطار */
	send_frame_options_header();
	if ( isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) && $_SERVER['HTTP_SEC_FETCH_DEST'] === 'iframe' ) {
		$args = array();
		if ( isset( $_GET['go'] ) ) { $g = rwp_frame_path( wp_unslash( $_GET['go'] ) ); if ( $g !== '' ) { $args['go'] = rawurlencode( $g ); } }
		if ( isset( $_GET['edit'] ) ) { $e = wp_unslash( $_GET['edit'] ); $args['edit'] = $e === 'new' ? 'new' : absint( $e ); } /* فتح المحرر نفسه في النافذة كلها */
		$to = rwp_url( isset( $_GET['s'] ) ? sanitize_key( wp_unslash( $_GET['s'] ) ) : '', $args );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><script>top.location.href=' . wp_json_encode( esc_url_raw( $to ) ) . ';</script>';
		exit;
	}
	require_once ABSPATH . 'wp-admin/includes/template.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$secs = rwp_visible_sections();
	$cur  = isset( $_GET['s'] ) ? rwp_alias( sanitize_key( wp_unslash( $_GET['s'] ) ) ) : 'overview';
	if ( ! $secs ) { wp_die( 'لا توجد أقسام متاحة لحسابك في هذه اللوحة.', 'غير مصرّح', array( 'response' => 403 ) ); }
	if ( ! isset( $secs[ $cur ] ) ) { $cur = (string) array_key_first( $secs ); }
	$frame = isset( $_GET['go'] ) ? rwp_frame_path( wp_unslash( $_GET['go'] ) ) : ''; /* لا نستعمل p: اسم محجوز في ووردبريس لرقم المنشور */
	nocache_headers();
	send_frame_options_header();
	rwp_render( $cur, $secs, $frame );
	exit;
} );

/** ألوان الموقع وخطوطه (المظهر ← ألوان وخطوط الموقع) لتطابق اللوحة هوية الموقع */
function rwp_theme_css() {
	$def = array( 'primary' => '#0a6f8f', 'primary_dark' => '#064b61', 'on_primary' => '#ffffff', 'gold' => '#e8ac40', 'bg' => '#f6fbfd', 'surface' => '#ffffff', 'text' => '#14303b', 'muted' => '#52707c', 'border' => '#d9e8ee', 'sky_soft' => '#e3f6fc', 'success' => '#1f9d6b' );
	$map = array( 'primary' => '--rwp-acc', 'primary_dark' => '--rwp-acc2', 'on_primary' => '--rwp-on', 'gold' => '--rwp-gold', 'bg' => '--rwp-bg', 'surface' => '--rwp-card', 'text' => '--rwp-ink', 'muted' => '--rwp-mute', 'border' => '--rwp-line', 'sky_soft' => '--rwp-soft', 'success' => '--rwp-ok' );
	$css = '';
	foreach ( $map as $k => $var ) {
		$v = sanitize_hex_color( (string) get_theme_mod( 'rws_' . $k, $def[ $k ] ) );
		$css .= $var . ':' . ( $v ? $v : $def[ $k ] ) . ';';
	}
	if ( function_exists( 'rw_font_get' ) && function_exists( 'rw_font_stack' ) ) {
		$css .= '--rwp-font:' . rw_font_stack( rw_font_get( 'rw_font_ui' ) ) . ';--rwp-font-head:' . rw_font_stack( rw_font_get( 'rw_font_head' ) ) . ';';
	}
	return ':root{' . $css . '}';
}

function rwp_render( $cur, $secs, $frame = '' ) {
	$GLOBALS['rwp_cur'] = $cur;
	/* العناوين كما كُتبت (الحالة ظاهرة في شارة مستقلة)، كما في لوحة ووردبريس */
	add_filter( 'protected_title_format', function () { return '%s'; } );
	add_filter( 'private_title_format', function () { return '%s'; } );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'dashicons' );
	wp_enqueue_style( 'rw-panel', get_template_directory_uri() . '/assets/panel.css', array(), $v );
	wp_add_inline_style( 'rw-panel', rwp_theme_css() );
	if ( function_exists( 'rw_fonts_enqueue' ) ) { rw_fonts_enqueue(); }
	wp_enqueue_script( 'rw-panel', get_template_directory_uri() . '/assets/panel.js', array(), $v, true );
	$blocks = $secs[ $cur ][4];
	if ( $frame === '' && array_intersect( array( 'cz_panel', 'cz_section', 'other', 'rw' ), array_column( $blocks, 0 ) ) ) { wp_enqueue_media(); }
	foreach ( $frame === '' ? $blocks : array() as $b ) {
		if ( $b[0] === 'editor' ) { rwp_editor_enqueue( $b[1] ); }
		if ( $b[0] === 'rw' && in_array( 'cert', $b[1], true ) ) {
			wp_enqueue_script( 'rewaq-cert-editor', get_template_directory_uri() . '/assets/cert-editor.js', array( 'jquery' ), $v, true );
			wp_enqueue_script( 'rewaq-cert-settings', get_template_directory_uri() . '/assets/cert-settings.js', array( 'jquery', 'rewaq-cert-editor' ), $v, true );
		}
	}
	$user = wp_get_current_user();
	/* أيقونة الموقع أولًا: ملوّنة، أما شعار الترويسة فقد يكون أبيض فلا يظهر على شريط اللوحة الأبيض */
	$logo = get_site_icon_url( 192 ) ?: ( has_custom_logo() ? wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' ) : '' );
	$flash = rwp_flash();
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
<body class="rwp rwp--<?php echo esc_attr( $cur ); ?><?php echo $frame !== '' ? ' rwp--frame' : ''; ?>">
<header class="rwp-top">
	<button type="button" class="rwp-menu" aria-label="القائمة" aria-expanded="false" data-rwp-menu><span class="dashicons dashicons-menu-alt3"></span></button>
	<a class="rwp-brand" href="<?php echo esc_url( rwp_url() ); ?>">
		<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt=""><?php endif; ?>
		<span><b><?php bloginfo( 'name' ); ?></b><small>لوحة الموقع</small></span>
	</a>
	<span class="rwp-gap"></span>
	<?php rwp_updates_links( 'rwp-link' ); ?>
	<a class="rwp-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span><span>الموقع</span></a>
	<?php if ( current_user_can( 'edit_theme_options' ) ) : ?><a class="rwp-link rwp-link--pv" href="<?php echo esc_url( rwp_url( $cur, array( 'go' => rawurlencode( 'customize.php' ) ) ) ); ?>"><span class="dashicons dashicons-admin-appearance"></span><span>المعاينة الحية</span></a><?php endif; ?>
	<a class="rwp-link rwp-link--wp" href="<?php echo esc_url( admin_url( 'index.php?rw-wp=1' ) ); ?>" title="فتح لوحة ووردبريس الأساسية"><span class="dashicons dashicons-wordpress"></span><span>ووردبريس الأساسية</span></a>
	<span class="rwp-user"><?php echo get_avatar( $user->ID, 28 ); ?><span><?php echo esc_html( $user->display_name ); ?></span></span>
</header>
<nav class="rwp-side" aria-label="أقسام اللوحة">
	<form class="rwp-find" role="search" data-rwp-find data-nonce="<?php echo esc_attr( wp_create_nonce( 'rwp_index' ) ); ?>"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" placeholder="ابحث عن قسم أو إعداد" aria-label="ابحث عن قسم أو إعداد" autocomplete="off"></form>
	<div class="rwp-found" data-rwp-found aria-live="polite" hidden></div>
	<div class="rwp-nav">
<?php
	$grp = '';
	foreach ( $secs as $k => $s ) {
		if ( $s[3] !== $grp ) { $grp = $s[3]; echo '<p class="rwp-side__grp">' . esc_html( $grp ) . '</p>'; }
		printf( '<a href="%s"%s><span class="dashicons dashicons-%s"></span><span>%s</span></a>', esc_url( rwp_url( $k ) ), $k === $cur ? ' class="on" aria-current="page"' : '', esc_attr( $s[1] ), esc_html( $s[0] ) );
	}
?>
	<a class="rwp-out" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><span class="dashicons dashicons-exit"></span><span>تسجيل الخروج</span></a>
	</div>
</nav>
<div class="rwp-scrim" data-rwp-scrim></div>
<main class="rwp-main">
	<?php if ( $frame !== '' ) : ?>
	<div class="rwp-framebar">
		<a class="rwp-btn rwp-btn--ghost" href="<?php echo esc_url( rwp_url( $cur ) ); ?>"><span class="dashicons dashicons-arrow-right-alt2"></span> <?php echo esc_html( $secs[ $cur ][0] ); ?></a>
		<span class="rwp-framebar__t" data-rwp-ftitle></span>
		<span class="rwp-gap"></span>
		<span class="rwp-framebar__load" data-rwp-fload hidden>جارٍ التحميل…</span>
	</div>
	<iframe class="rwp-frame" data-rwp-frame data-sec="<?php echo esc_attr( $cur ); ?>" data-base="<?php echo esc_attr( untrailingslashit( admin_url() ) ); ?>" src="<?php echo esc_url( admin_url( $frame ) ); ?>" title="<?php echo esc_attr( $secs[ $cur ][0] ); ?>"></iframe>
	<?php else : ?>
	<header class="rwp-head"><span class="dashicons dashicons-<?php echo esc_attr( $secs[ $cur ][1] ); ?>" aria-hidden="true"></span><div><h1><?php echo esc_html( $secs[ $cur ][0] ); ?></h1><?php if ( rwp_section_desc( $cur ) !== '' ) : ?><p><?php echo esc_html( rwp_section_desc( $cur ) ); ?></p><?php endif; ?></div></header>
	<?php if ( $flash ) : ?><div class="rwp-flash rwp-flash--<?php echo esc_attr( $flash[0] ); ?>" role="status"><?php echo esc_html( $flash[1] ); ?></div><?php endif; ?>
	<?php rwp_section( $cur, $blocks ); ?>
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

function rwp_section( $cur, $blocks ) {
	if ( $cur === 'overview' ) { rwp_overview(); return; }
	if ( $cur === 'wp' ) { rwp_wp_page(); return; }
	if ( $cur === 'members' ) { rwp_links_page( rwp_member_links() ); return; }
	if ( $cur === 'mail' )    { rwp_mail_page(); return; }
	if ( $cur === 'theme' )   { rwp_theme_page(); return; }
	if ( $cur === 'tools' )   { rwp_links_page( rwp_tool_links() ); return; }
	$ret = rwp_url( $cur );
	foreach ( $blocks as $b ) {
		switch ( $b[0] ) {
			case 'cz_panel':
			case 'cz_section':
			case 'other':
				foreach ( rwp_block_cards( $b ) as $c ) { rwp_cz_section_form( $c[1], $c[2], $c[3], $ret, $c[0] ); }
				break;
			case 'rw':
				if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'rw_settings_page' ) ) { break; }
				echo '<section class="rwp-card rwp-card--legacy"><header class="rwp-card__head"><h2>' . esc_html( $b[2] ) . '</h2></header>';
				ob_start();
				rw_settings_page( $b[1] );
				$html = (string) ob_get_clean();
				/* بعد الحفظ يرجع النموذج إلى اللوحة */
				$html = preg_replace( '#(<form\b[^>]*admin-post\.php[^>]*>)#', '$1<input type="hidden" name="rwp_return" value="' . esc_attr( $ret ) . '">', $html, 1 );
				$html = preg_replace( '#<div class="notice notice-success[^"]*"><p>[^<]*</p></div>#', '', $html ); /* رسالة اللوحة تكفي */
				if ( count( $b[1] ) === 1 ) { $html = preg_replace( '#<h2 class="title">.*?</h2>#s', '', $html, 1 ); } /* عنوان البطاقة يكفي */
				echo $html; // phpcs:ignore -- مخرجات دالة القالب نفسها مهرَّبة
				echo '</section>';
				break;
			case 'editor':
				rwp_editor_section( $b[1], $cur );
				break;
			case 'links':
				rwp_links_page( rwp_section_links( $b[1] ) );
				break;
		}
	}
}

/* ---------- الروابط (إدارة المحتوى والأعضاء والأدوات في صفحاتها) ---------- */
function rwp_admin_link( $slug ) {
	$p = strpos( $slug, '.php' ) !== false ? $slug : 'admin.php?page=' . $slug;
	$s = isset( $GLOBALS['rwp_cur'] ) ? $GLOBALS['rwp_cur'] : 'overview';
	return rwp_url( $s, array( 'go' => rawurlencode( $p ) ) );
}
function rwp_organize_links() {
	return array(
		array( 'title' => 'المساقات', 'items' => array(
			array( 'edit-tags.php?taxonomy=rw_group&post_type=rw_course', 'المجموعات', 'manage_categories' ),
			array( 'edit-tags.php?taxonomy=rw_bag&post_type=rw_course', 'الحقائب التعليمية', 'manage_categories' ),
			array( 'edit-tags.php?taxonomy=rw_tag&post_type=rw_course', 'وسوم المساقات', 'manage_categories' ),
			array( 'edit.php?post_type=rw_lesson', 'كل الدروس', 'edit_posts' ),
			array( 'rw-materials', 'الملفات المرفقة', 'edit_posts' ),
		) ),
		array( 'title' => 'المكتبة والمقالات', 'items' => array(
			array( 'edit-tags.php?taxonomy=rw_video_cat&post_type=rw_video', 'تصنيفات الدقائق', 'manage_categories' ),
			array( 'edit-tags.php?taxonomy=category', 'تصنيفات المقالات', 'manage_categories' ),
			array( 'edit-tags.php?taxonomy=post_tag', 'وسوم المقالات', 'manage_categories' ),
		) ),
		array( 'title' => 'الصفحات والقوائم', 'items' => array(
			array( 'edit.php?post_type=page', 'الصفحات', 'edit_pages' ),
			array( 'nav-menus.php', 'القوائم', 'edit_theme_options' ),
			array( 'upload.php', 'مكتبة الوسائط', 'upload_files' ),
		) ),
	);
}
function rwp_member_links() {
	return array( array( 'title' => 'الأعضاء', 'items' => array(
		array( 'rwm-members', 'قائمة الأعضاء', 'manage_options' ),
		array( 'rwm-secq', 'الأسئلة الأمنية', 'manage_options' ),
		array( 'users.php', 'المشرفون والمدرّبون (مستخدمو ووردبريس)', 'list_users' ),
	) ) );
}
function rwp_tool_links() {
	return array(
		array( 'title' => 'الاستيراد', 'items' => array(
			array( 'rw-import', 'استيراد من LearnPress', 'manage_options' ),
			array( 'edit.php?post_type=rw_book&page=rw-book-import', 'استيراد الكتب من المقالات', 'manage_options' ),
			array( 'edit.php?post_type=rw_book&page=rw-video-import', 'استيراد الدقائق من تصنيف', 'manage_options' ),
		) ),
		array( 'title' => 'الصيانة', 'items' => array(
			array( 'customize.php', 'المعاينة الحية للتصميم (تخصيص)', 'edit_theme_options' ),
		) ),
	);
}
function rwp_links_page( $groups, $titled = true ) {
	echo '<div class="rwp-links">';
	foreach ( $groups as $g ) {
		$items = array_filter( $g['items'], function ( $it ) { return current_user_can( $it[2] ); } );
		if ( ! $items ) { continue; }
		echo '<section class="rwp-card"><header class="rwp-card__head"><h2>' . esc_html( $g['title'] ) . '</h2></header><ul class="rwp-linklist">';
		foreach ( $items as $it ) {
			echo '<li><a href="' . esc_url( rwp_admin_link( $it[0] ) ) . '"><span>' . esc_html( $it[1] ) . '</span><span class="dashicons dashicons-arrow-left-alt2"></span></a></li>';
		}
		echo '</ul></section>';
	}
	echo '</div>';
}

/* ---------- نظرة عامة ---------- */
function rwp_count( $type ) {
	if ( ! post_type_exists( $type ) ) { return null; }
	$c = wp_count_posts( $type );
	return (int) ( isset( $c->publish ) ? $c->publish : 0 );
}
/** ما ينتظر تصرفًا من المستخدم الحالي: [النص، الرابط، نص الزر]. */
function rwp_attention() {
	$out = array();
	foreach ( rwp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->publish_posts ) || ! current_user_can( $o->cap->edit_others_posts ) ) { continue; }
		$c = wp_count_posts( $pt, 'readable' );
		if ( ! empty( $c->pending ) ) { $out[] = array( $t['plural'] . ' بانتظار المراجعة: ' . number_format_i18n( (int) $c->pending ), rwp_url( 'c_' . $pt, array( 'st' => 'pending' ) ), 'مراجعة' ); }
	}
	if ( current_user_can( 'manage_options' ) && rwp_mail_state() !== 'ready' ) {
		$out[] = array( rwp_mail_state() === 'error' ? 'تعذّر إرسال آخر رسالة من بريد الموقع' : 'لم يُؤكَّد بريد الموقع بعد', rwp_url( 'mail' ), 'فتح البريد' );
	}
	foreach ( rwp_updates() as $x ) { $out[] = array( $x[1], $x[2], 'عرض' ); }
	return $out;
}
function rwp_overview() {
	$todo = rwp_attention();
	if ( $todo || current_user_can( 'manage_options' ) ) {
		echo '<section class="rwp-card rwp-todo' . ( $todo ? '' : ' is-ok' ) . '"><header class="rwp-card__head"><h2>' . ( $todo ? 'يحتاج انتباهك' : 'لا شيء ينتظرك الآن' ) . '</h2></header>';
		if ( $todo ) {
			echo '<ul>';
			foreach ( $todo as $x ) { echo '<li><span>' . esc_html( $x[0] ) . '</span><a class="rwp-btn" href="' . esc_url( $x[1] ) . '">' . esc_html( $x[2] ) . '</a></li>'; }
			echo '</ul>';
		}
		echo '</section>';
	}
	echo '<div class="rwp-tiles">';
	foreach ( rwp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->edit_posts ) ) { continue; }
		echo '<a class="rwp-tile" href="' . esc_url( rwp_url( 'c_' . $pt ) ) . '"><span class="dashicons dashicons-' . esc_attr( $t['icon'] ) . '"></span><b>' . esc_html( number_format_i18n( (int) rwp_count( $pt ) ) ) . '</b><span>' . esc_html( $t['plural'] ) . '</span></a>';
	}
	$ln = rwp_count( 'rw_lesson' );
	if ( $ln !== null && current_user_can( 'edit_posts' ) ) { echo '<a class="rwp-tile" href="' . esc_url( rwp_go( 'edit.php?post_type=rw_lesson', 'organize' ) ) . '"><span class="dashicons dashicons-media-default"></span><b>' . esc_html( number_format_i18n( $ln ) ) . '</b><span>الدروس</span></a>'; }
	echo '</div>';
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>إضافة سريعة</h2></header><div class="rwp-quick">';
	foreach ( rwp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->create_posts ) ) { continue; }
		echo '<a class="rwp-btn" href="' . esc_url( rwp_editor_url( $pt, 'new' ) ) . '"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( $t['add'] ) . '</a>';
	}
	echo '</div></section>';
	rwp_editor_recent();
}

/* ---------- صفحات ووردبريس داخل إطار اللوحة ----------
 * تُخفى قوائم ووردبريس وشريطها وتذييلها فتبدو الصفحة جزءًا من اللوحة. الروابط داخل لوحة الإدارة تبقى في الإطار،
 * وروابط الموقع تُفتح في تبويب جديد، ورابط «الرئيسية» في ووردبريس يعيد إلى اللوحة. */
add_action( 'admin_head', 'rwp_embed_head', 0 );
add_action( 'customize_controls_print_scripts', 'rwp_embed_head', 0 );
function rwp_embed_head() {
	if ( ! rwp_can() ) { return; }
	?>
<script>(function(){try{if(window.top!==window.self&&window.top.document.body.classList.contains('rwp')){document.documentElement.classList.add('rwp-embed');}}catch(e){}})();</script>
<style>
html.rwp-embed.wp-toolbar{padding-top:0!important}
.rwp-embed #wpadminbar,.rwp-embed #adminmenumain,.rwp-embed #adminmenuback,.rwp-embed #adminmenuwrap,.rwp-embed #wpfooter,.rwp-embed #screen-meta-links .contextual-help-link-wrap{display:none!important}
.rwp-embed #wpcontent,.rwp-embed #wpfooter{margin-right:0!important;margin-left:0!important}
.rwp-embed #wpbody-content{padding-bottom:20px}
.rwp-embed .wrap{margin-top:14px}
.rwp-embed #customize-header-actions .customize-controls-close{display:none!important}
</style>
<?php
}
add_action( 'admin_print_footer_scripts', 'rwp_embed_footer', 99 );
add_action( 'customize_controls_print_footer_scripts', 'rwp_embed_footer', 99 );
function rwp_embed_footer() {
	if ( ! rwp_can() ) { return; }
	?>
<script>(function(){
if(!document.documentElement.classList.contains('rwp-embed'))return;
var admin=<?php echo wp_json_encode( untrailingslashit( admin_url() ) ); ?>,panel=<?php echo wp_json_encode( rwp_url() ); ?>;
document.addEventListener('click',function(e){
	var a=e.target.closest?e.target.closest('a[href]'):null; if(!a||e.defaultPrevented)return;
	var h=a.href; if(!h||h.indexOf('javascript:')===0||a.getAttribute('href').charAt(0)==='#')return;
	if(/\/wp-admin\/(index\.php)?(\?.*)?$/.test(h.split('#')[0])&&h.indexOf('rw-wp=1')<0){e.preventDefault();top.location.href=panel;return;}
	if(h.indexOf(admin+'/')!==0&&h!==admin){a.target='_blank';a.rel='noopener';}
},true);
})();</script>
<?php
}

/* ---------- شريط اللوحة العلوي في الموقع (بدل شريط ووردبريس) ----------
 * لمن يستخدم اللوحة: يُخفى شريط ووردبريس في صفحات الموقع ويظهر شريط اللوحة بألوان الموقع، وكل روابطه تفتح داخل اللوحة.
 * بنفس ارتفاع شريط ووردبريس وبصنف admin-bar، فتبقى إزاحة الترويسة الثابتة في القالب صحيحة. */
function rwp_go( $admin, $sec = 'overview' ) {
	$rel = strpos( (string) $admin, admin_url() ) === 0 ? substr( (string) $admin, strlen( admin_url() ) ) : (string) $admin;
	$rel = rwp_frame_path( $rel );
	return $rel !== '' ? rwp_url( $sec, array( 'go' => rawurlencode( $rel ) ) ) : rwp_url( $sec );
}
function rwp_bar_on() { return ! is_admin() && is_user_logged_in() && rwp_can() && ! get_query_var( 'rw_panel' ); }
add_filter( 'show_admin_bar', function ( $show ) { return ( ! is_admin() && is_user_logged_in() && rwp_can() ) ? false : $show; }, 20 );
add_filter( 'body_class', function ( $c ) { if ( rwp_bar_on() ) { $c[] = 'admin-bar'; $c[] = 'rwp-has-bar'; } return $c; } );
add_action( 'wp_head', function () {
	if ( ! rwp_bar_on() ) { return; }
	wp_enqueue_style( 'dashicons' );
	echo '<style id="rwp-bar-css">' . rwp_theme_css() . '
html{margin-top:32px!important}
.rwp-bar{position:fixed;top:0;inset-inline:0;z-index:99999;height:32px;display:flex;align-items:center;gap:2px;padding:0 10px;background:var(--rwp-acc2);color:var(--rwp-on);font:13px/1 var(--rwp-font);direction:rtl;box-shadow:inset 0 -2px 0 var(--rwp-gold)}
.rwp-bar a,.rwp-bar button{display:inline-flex;align-items:center;gap:5px;height:32px;padding:0 10px;color:var(--rwp-on)!important;text-decoration:none!important;background:none;border:0;font:inherit;cursor:pointer;white-space:nowrap}
.rwp-bar a:hover,.rwp-bar a:focus-visible,.rwp-bar__dd:hover>button,.rwp-bar__dd:focus-within>button{background:rgba(255,255,255,.12)}
.rwp-bar .dashicons{font-size:17px;width:17px;height:17px;line-height:1}
.rwp-bar__home{font-weight:700}
.rwp-bar__home .dashicons{color:var(--rwp-gold)}
.rwp-bar__gap{flex:1}
.rwp-bar__gap~.rwp-bar__dd ul{inset-inline:auto 0}
.rwp-upd__n{min-width:18px;padding:2px 5px;border-radius:9px;background:var(--rwp-gold);color:#1b1b1b;font-size:11px;line-height:14px;text-align:center}
.rwp-bar__dd{position:relative}
.rwp-bar__dd ul{display:none;position:absolute;top:32px;inset-inline-start:0;min-width:180px;margin:0;padding:6px 0;list-style:none;background:var(--rwp-acc2);box-shadow:0 8px 20px rgba(0,0,0,.25);border-radius:0 0 8px 8px}
.rwp-bar__dd:hover ul,.rwp-bar__dd:focus-within ul{display:block}
.rwp-bar__dd ul a{display:flex;width:100%;height:34px}
.rwp-bar img{width:20px;height:20px;margin:0;border-radius:50%}
@media (max-width:782px){html{margin-top:46px!important}.rwp-bar{height:46px}.rwp-bar a,.rwp-bar button{height:46px;padding:0 9px}.rwp-bar__dd ul{top:46px}.rwp-bar .rwp-bar__t{display:none}}
@media (max-width:600px){.rwp-bar{position:absolute}}
@media (max-width:480px){.rwp-bar{gap:0;padding:0 4px}.rwp-bar a,.rwp-bar button{padding:0 7px}.rwp-upd~.rwp-upd,.rwp-bar__pv{display:none!important}}
</style>' . "\n";
}, 99 );
add_action( 'wp_body_open', 'rwp_bar_render', 0 );
function rwp_bar_render() {
	static $done = false;
	if ( $done || ! rwp_bar_on() ) { return; }
	$done = true;
	$u    = wp_get_current_user();
	$edit = '';
	$obj  = get_queried_object();
	if ( is_singular() && $obj instanceof WP_Post && current_user_can( 'edit_post', $obj->ID ) ) {
		if ( $obj->post_type === 'rw_course' ) { $edit = rwp_course_url( $obj->ID ); }
		elseif ( $obj->post_type === 'rw_lesson' && $obj->post_parent && function_exists( 'rw_builder_url' ) ) { $edit = rwp_go( rw_builder_url( $obj->post_parent ), 'c_rw_course' ); }
		elseif ( isset( rwp_editor_types()[ $obj->post_type ] ) ) { $edit = rwp_editor_url( $obj->post_type, $obj->ID ); }
		else { $edit = rwp_go( (string) get_edit_post_link( $obj->ID, 'raw' ), 'organize' ); }
	} elseif ( ( is_category() || is_tag() || is_tax() ) && $obj instanceof WP_Term && current_user_can( 'edit_term', $obj->term_id ) ) {
		$edit = rwp_go( (string) get_edit_term_link( $obj->term_id, $obj->taxonomy ), 'organize' );
	}
	$new = array();
	foreach ( array_merge( array( 'rw_course' ), array_keys( rwp_editor_types() ) ) as $pt ) {
		$o = get_post_type_object( $pt );
		if ( $o && current_user_can( $o->cap->create_posts ) ) { $new[] = array( rwp_editor_url( $pt, 'new' ), rwp_list_meta( $pt )['single'] ); }
	}
	$po = get_post_type_object( 'page' );
	if ( $po && current_user_can( $po->cap->create_posts ) ) { $new[] = array( rwp_go( 'post-new.php?post_type=page', 'organize' ), 'صفحة' ); }
	?>
<div class="rwp-bar" role="navigation" aria-label="شريط لوحة الموقع">
	<a class="rwp-bar__home" href="<?php echo esc_url( rwp_url() ); ?>"><span class="dashicons dashicons-layout"></span><span>لوحة الموقع</span></a>
	<a href="<?php echo esc_url( rwp_url( 'c_rw_course' ) ); ?>"><span class="dashicons dashicons-welcome-learn-more"></span><span class="rwp-bar__t">المساقات</span></a>
	<?php if ( $new ) : ?>
	<div class="rwp-bar__dd"><button type="button" aria-haspopup="true"><span class="dashicons dashicons-plus-alt2"></span><span class="rwp-bar__t">جديد</span></button>
		<ul><?php foreach ( $new as $n ) { echo '<li><a href="' . esc_url( $n[0] ) . '">' . esc_html( $n[1] ) . '</a></li>'; } ?></ul>
	</div>
	<?php endif; ?>
	<?php if ( $edit ) : ?><a href="<?php echo esc_url( $edit ); ?>"><span class="dashicons dashicons-edit"></span><span class="rwp-bar__t">تحرير هذه الصفحة</span></a><?php endif; ?>
	<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
	<a href="<?php echo esc_url( rwp_url( 'design' ) ); ?>"><span class="dashicons dashicons-admin-generic"></span><span class="rwp-bar__t">الإعدادات</span></a>
	<a class="rwp-bar__pv" href="<?php echo esc_url( rwp_go( 'customize.php?url=' . rawurlencode( set_url_scheme( 'http://' . ( isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/' ) ) ), 'design' ) ); ?>"><span class="dashicons dashicons-admin-appearance"></span><span class="rwp-bar__t">المعاينة الحية</span></a>
	<?php endif; ?>
	<?php rwp_updates_links( 'rwp-bar__upd', 'rwp-bar__t' ); ?>
	<span class="rwp-bar__gap"></span>
	<div class="rwp-bar__dd"><button type="button" aria-haspopup="true"><?php echo get_avatar( $u->ID, 20 ); ?><span class="rwp-bar__t"><?php echo esc_html( $u->display_name ); ?></span></button>
		<ul>
			<li><a href="<?php echo esc_url( admin_url( 'index.php?rw-wp=1' ) ); ?>"><span class="dashicons dashicons-wordpress"></span>ووردبريس الأساسية</a></li>
			<li><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><span class="dashicons dashicons-exit"></span>تسجيل الخروج</a></li>
		</ul>
	</div>
</div>
<?php
}
/* احتياط لقالب لا يستدعي wp_body_open */
add_action( 'wp_footer', 'rwp_bar_render', 0 );

/* صفحة الإنقاذ وشاشة العطل: inc/site-core.php وinc/mu-rescue.php */
add_action( 'after_switch_theme', function () { delete_transient( 'rwp_rw_check' ); flush_rewrite_rules( false ); } );

/* صفحة «تحميل القالب» القديمة تُفتح الآن في «القالب والنسخ» في اللوحة */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! isset( $_GET['page'] ) || $_GET['page'] !== 'rw-theme-download' || ! empty( $_GET['rw-wp'] ) || ! rwp_can() ) { return; }
	wp_safe_redirect( rwp_url( 'theme' ) );
	exit;
} );

<?php
/**
 * لوحة الموقع المستقلة: موقعك/lwha — بترتيب لوحتي وقار ورواق وشكلهما، وبألوان الإذاعة.
 *
 * الخاص بالإذاعة: «الإذاعة» (الإضافة والاستيراد من درايف، والأصوات والبرامج والمقدمون، والاستماع والروابط)
 * و«المصحف الصوتي» (السور والقرّاء). لكل نوع قائمته ومحرره في inc/panel-editor.php.
 * الإعدادات تُقرأ وتُحفظ في مكانها الأصلي في «تخصيص»، وقائمة «الإذاعة» في ووردبريس تبقى تعمل كما هي.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require_once get_template_directory() . '/inc/panel-fields.php';
require_once get_template_directory() . '/inc/panel-theme.php';
require_once get_template_directory() . '/inc/panel-mail.php';
require_once get_template_directory() . '/inc/panel-wp.php';
require_once get_template_directory() . '/inc/panel-editor.php';

/** من يستخدم اللوحة: فريق الموقع (من يملك كتابة المحتوى). الإعدادات لكل قسم بصلاحيته، والأعضاء العاديون لا يدخلونها. */
function sdp_can( $user = null ) {
	return $user ? user_can( $user, 'edit_posts' ) : current_user_can( 'edit_posts' );
}

/**
 * صفحات ووردبريس تُعرض داخل اللوحة: ?go=مسار نسبي داخل wp-admin (مثل edit-tags.php?taxonomy=category).
 * يُقبل اسم ملف من wp-admin فقط ومعه معاملاته، فلا يمكن توجيه الإطار إلى موقع آخر.
 */
function sdp_frame_path( $p ) {
	$p = ltrim( trim( (string) $p ), '/' );
	if ( strpos( $p, 'wp-admin/' ) === 0 ) { $p = substr( $p, 9 ); }
	if ( strpos( $p, '\\' ) !== false ) { return ''; }
	return preg_match( '#^[a-z0-9_-]+\.php(\?[^\s<>"]*)?$#i', $p ) ? $p : '';
}

function sdp_url( $section = '', $args = array() ) {
	/* بلا روابط دائمة (Plain permalinks) لا يعمل /lwha: نستعمل ?sdp_panel=1 */
	$u = get_option( 'permalink_structure' ) ? home_url( '/lwha' ) : add_query_arg( 'sdp_panel', 1, home_url( '/' ) );
	if ( $section ) { $args = array( 's' => $section ) + $args; }
	return $args ? add_query_arg( $args, $u ) : $u;
}

/** أنواع المحتوى بترتيب ظهورها في اللوحة. */
function sdp_panel_types() { return sdp_editor_types(); }

/**
 * الأقسام: [العنوان، الأيقونة (dashicons)، الصلاحية، المجموعة، الكتل، (اختياري) صفحة ووردبريس تُفتح داخل القسم].
 * الترتيب والأسماء موحدة في لوحات المواقع الثلاثة: الرئيسية ← القسم الخاص بالموقع ← المحتوى ← المظهر ← الإعدادات ← الإدارة.
 * الكتل: cz_panel (كل أقسام لوحة في تخصيص)، cz_section (قسم، مع only/skip/title)، editor (محرر نوع محتوى)، listen، links، google، mail، theme، other.
 */
function sdp_sections() {
	$t   = sdp_editor_types();
	$ed  = function ( $pt, $grp ) use ( $t ) { return array( $t[ $pt ]['plural'], $t[ $pt ]['icon'], get_post_type_object( $pt )->cap->edit_posts, $grp, array( array( 'editor', $pt ) ) ); };
	return array(
		'overview' => array( 'نظرة عامة', 'dashboard', 'edit_posts', 'الرئيسية', array() ),

		'add'       => array( 'إضافة واستيراد', 'plus-alt', 'edit_posts', 'الإذاعة', array(), 'admin.php?page=sada-add' ),
		'c_episode' => $ed( 'episode', 'الإذاعة' ),
		'c_program' => $ed( 'program', 'الإذاعة' ),
		'c_host'    => $ed( 'host', 'الإذاعة' ),
		'listen'    => array( 'الاستماع والروابط', 'chart-bar', 'edit_others_posts', 'الإذاعة', array( array( 'listen' ) ) ),

		'c_mushaf_track' => $ed( 'mushaf_track', 'المصحف الصوتي' ),
		'reciters'       => array( 'القرّاء', 'businessman', 'manage_categories', 'المصحف الصوتي', array(), 'edit-tags.php?taxonomy=mushaf_reciter&post_type=mushaf_track' ),
		'reciters_order' => array( 'ترتيب القرّاء', 'sort', 'manage_categories', 'المصحف الصوتي', array(), 'admin.php?page=sada-order&tab=reciters' ),

		'c_platform' => $ed( 'platform', 'المحتوى' ),
		'organize'   => array( 'التصنيفات والصفحات', 'category', 'edit_posts', 'المحتوى', array( array( 'links', 'organize' ) ) ),

		'identity' => array( 'الهوية والمشاركة', 'id', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'title_tagline', array( 'title' => 'اسم الموقع والشعار والأيقونة' ) ),
			array( 'cz_section', 'sada_social', array( 'only' => array( 'sada_og_title', 'sada_og_desc', 'sada_og_default' ), 'title' => 'عنوان المشاركة ووصفها وصورتها' ) ),
		) ),
		'design'   => array( 'الألوان والخطوط', 'art', 'edit_theme_options', 'المظهر', array( array( 'cz_section', 'sada_colors' ), array( 'cz_section', 'sada_sizes' ) ) ),
		'chrome'   => array( 'الترويسة والتذييل', 'align-full-width', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'sada_footer_sec' ),
		) ),
		'home'     => array( 'الصفحة الرئيسية', 'admin-home', 'edit_theme_options', 'المظهر', array(
			array( 'cz_section', 'static_front_page', array( 'title' => 'ما تعرضه الصفحة الرئيسية' ) ),
			array( 'cz_section', 'sada', array( 'title' => 'الواجهة والنصوص والأرقام' ) ),
			array( 'cz_section', 'sada_blocks' ),
			array( 'cz_section', 'sada_new' ),
		) ),

		'features' => array( 'أدوات الموقع', 'admin-generic', 'edit_theme_options', 'الإعدادات', array( array( 'cz_section', 'sada_pwa' ) ) ),
		'keys'     => array( 'التكاملات والمفاتيح', 'admin-network', 'manage_options', 'الإعدادات', array(
			array( 'google' ),
			array( 'cz_section', 'sada_social', array( 'skip' => array( 'sada_og_title', 'sada_og_desc', 'sada_og_default' ), 'title' => 'فيسبوك (معاينة المشاركة)' ) ),
		) ),
		'wp'       => array( 'إعدادات ووردبريس', 'wordpress', 'manage_options', 'الإعدادات', array() ),
		'other'    => array( 'إعدادات أخرى', 'admin-settings', 'edit_theme_options', 'الإعدادات', array( array( 'other' ) ) ),

		'members'  => array( 'المستخدمون', 'groups', 'list_users', 'الإدارة', array(), 'users.php' ),
		'mail'     => array( 'البريد', 'email', 'manage_options', 'الإدارة', array( array( 'mail' ) ) ),
		'theme'    => array( 'القالب والنسخ', 'layout', 'manage_options', 'الإدارة', array( array( 'theme' ) ) ),
	);
}
/** روابط صفحات ووردبريس داخل قسم. */
function sdp_section_links( $k ) { return $k === 'organize' ? sdp_organize_links() : array(); }

/** سطر تعريف تحت عنوان كل قسم. */
function sdp_section_desc( $k ) {
	$d = array(
		'overview' => 'ما ينتظرك، وأعداد المحتوى، وآخر ما عُدِّل.',
		'c_mushaf_track' => 'سور المصاحف بأصوات القرّاء وأنواعها.',
		'listen'   => 'الأكثر استماعًا، وما تعذّر تشغيله، والروابط المعطلة.',
		'members'  => 'حسابات فريق الموقع وصلاحياتهم.',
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

/** ملفات أدوات الإذاعة: تُحمَّل في لوحة ووردبريس دائمًا، وهنا حين تُفتح اللوحة فقط. */
function sdp_load() {
	foreach ( array( 'hub', 'stats' ) as $f ) { require_once get_template_directory() . '/inc/' . $f . '.php'; }
}

/** الأقسام المتاحة للمستخدم الحالي. */
function sdp_visible_sections() {
	sdp_load();
	$all = sdp_sections();
	if ( ! sdp_unmapped_cz_sections() ) { unset( $all['other'] ); }
	return array_filter( $all, function ( $s ) { return current_user_can( $s[2] ); } );
}

/** بطاقات «تخصيص» في قسم من اللوحة: [القسم، العنوان، الوصف، العناصر]. تُستعمل للعرض وللبحث معًا. */
function sdp_block_cards( $b ) {
	$out = array();
	if ( $b[0] === 'cz_panel' || $b[0] === 'other' ) {
		foreach ( $b[0] === 'other' ? sdp_unmapped_cz_sections() : sdp_cz_panel_sections( $b[1] ) as $s ) { $out[] = array( $s->id, $s->title, $s->description, sdp_cz_section_controls( $s->id ) ); }
	} elseif ( $b[0] === 'cz_section' ) {
		$o = isset( $b[2] ) ? $b[2] : array();
		$s = sdp_cz_get_section( $b[1] );
		if ( $s ) {
			$named = isset( $o['title'] );
			$out[] = array( $s->id, $named ? $o['title'] : $s->title, $named ? '' : $s->description, sdp_cz_section_controls( $b[1], isset( $o['only'] ) ? $o['only'] : null, isset( $o['skip'] ) ? $o['skip'] : array() ) );
		}
	}
	return $out;
}

/** فهرس البحث في اللوحة: الأقسام والبطاقات وكل إعداد باسمه. يُطلب عند أول استعمال للبحث فقط. */
add_action( 'wp_ajax_sdp_index', function () {
	check_ajax_referer( 'sdp_index', 'nonce' );
	if ( ! sdp_can() ) { wp_send_json_error( null, 403 ); }
	$out = array();
	foreach ( sdp_visible_sections() as $k => $s ) {
		$url = sdp_url( $k );
		$out[] = array( $s[0], $s[3], $url );
		if ( $k === 'wp' ) { foreach ( sdp_wp_index() as $label => $at ) { $out[] = array( $label, $s[0], $url . $at ); } }
		foreach ( sdp_section_links( $k ) as $g ) {
			foreach ( $g['items'] as $it ) {
				if ( current_user_can( $it[2] ) ) { $out[] = array( $it[1], $s[0], sdp_url( $k, array( 'go' => rawurlencode( strpos( $it[0], '.php' ) !== false ? $it[0] : 'admin.php?page=' . $it[0] ) ) ) ); }
			}
		}
		foreach ( $s[4] as $b ) {
			foreach ( sdp_block_cards( $b ) as $c ) {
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
function sdp_mapped_cz_sections() {
	$ids = array();
	foreach ( sdp_sections() as $sec ) {
		foreach ( $sec[4] as $b ) {
			if ( $b[0] === 'cz_section' ) { $ids[] = $b[1]; }
			if ( $b[0] === 'cz_panel' ) { foreach ( sdp_cz_panel_sections( $b[1] ) as $s ) { $ids[] = $s->id; } }
		}
	}
	return $ids;
}
/** أقسام «تخصيص» الخاصة بالقالب التي لم تُصنَّف (تُعرض في «إعدادات أخرى» حتى لا يضيع إعداد جديد). */
function sdp_unmapped_cz_sections() {
	$mapped = sdp_mapped_cz_sections();
	$core   = array( 'title_tagline', 'colors', 'header_image', 'background_image', 'static_front_page', 'custom_css', 'themes' );
	$out = array();
	foreach ( sdp_cz_map()['sections'] as $s ) {
		if ( in_array( $s->id, $mapped, true ) || in_array( $s->id, $core, true ) || ! $s->check_capabilities() || ! sdp_cz_section_controls( $s->id ) ) { continue; }
		if ( $s->panel === 'nav_menus' || $s->panel === 'widgets' || strpos( $s->id, 'sidebar-widgets' ) === 0 || strpos( $s->id, 'nav_menu' ) === 0 ) { continue; }
		$out[] = $s;
	}
	return $out;
}

/* ---------- المسار ---------- */
add_action( 'init', function () {
	add_rewrite_rule( '^lwha/?$', 'index.php?sdp_panel=1', 'top' );
	/* القاعدة تُتحقق كل مرة (لا علامة تُضبط مرة واحدة): بعد تبديل القالب ذهابًا وإيابًا تُعاد. التحديث مرة كل ساعة على الأكثر. */
	if ( get_option( 'permalink_structure' ) && ! get_transient( 'sdp_rw_check' ) ) {
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) || ! isset( $rules['^lwha/?$'] ) ) { flush_rewrite_rules( false ); }
		set_transient( 'sdp_rw_check', 1, HOUR_IN_SECONDS );
	}
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'sdp_panel'; return $v; } );

/* ---------- رسائل الحفظ (للمستخدم الحالي فقط) ---------- */
function sdp_flash( $msg = null ) {
	$k = 'sdp_flash_' . get_current_user_id();
	if ( $msg !== null ) { set_transient( $k, $msg, 120 ); return null; }
	$m = get_transient( $k );
	if ( $m ) { delete_transient( $k ); }
	return $m;
}

/** وجهة الرجوع بعد الحفظ: داخل اللوحة فقط، وإلا الافتراضي. */
function sdp_return_url( $fallback ) {
	$r = isset( $_REQUEST['sdp_return'] ) && is_string( $_REQUEST['sdp_return'] ) ? esc_url_raw( wp_unslash( $_REQUEST['sdp_return'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- وجهة داخل اللوحة فقط
	return ( $r && strpos( $r, sdp_url() ) === 0 ) ? $r : $fallback;
}
/* نماذج الصفحات القديمة (الإعدادات العامة…) ترجع إلى اللوحة بعد الحفظ إن أُرسلت منها */
add_filter( 'wp_redirect', function ( $loc ) {
	global $pagenow;
	if ( $pagenow !== 'admin-post.php' || empty( $_REQUEST['sdp_return'] ) || ! is_user_logged_in() ) { return $loc; }
	$r = sdp_return_url( '' );
	if ( $r === '' ) { return $loc; }
	if ( preg_match( '/[?&]checked=(\d+)/', (string) $loc, $m ) ) { sdp_flash( array( 'ok', 'فُحص ' . number_format_i18n( (int) $m[1] ) . ' رابطًا. الباقي يُفحص تلقائيًا كل ساعة.' ) ); }
	elseif ( preg_match( '/[?&]published=(\d+)/', (string) $loc, $m ) ) { sdp_flash( array( 'ok', 'نُشر «' . get_the_title( (int) $m[1] ) . '».' ) ); }
	elseif ( preg_match( '/[?&](updated|saved)=/', (string) $loc ) ) { sdp_flash( array( 'ok', 'حُفظت التغييرات.' ) ); }
	return $r;
}, 20 );

/* ---------- اللوحة الافتراضية ---------- */
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	if ( ! ( $user instanceof WP_User ) || ! sdp_can( $user ) ) { return $to; }
	$req = (string) $requested;
	$dash = untrailingslashit( admin_url() );
	$path = $req === '' ? '' : untrailingslashit( (string) strtok( $req, '?' ) );
	return ( $req === '' || $path === $dash || $path === untrailingslashit( admin_url( 'index.php' ) ) ) ? sdp_url() : $to;
}, 20, 3 );
add_action( 'admin_init', function () {
	global $pagenow;
	if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || $pagenow !== 'index.php' || ! empty( $_GET['page'] ) || ! empty( $_GET['sdp-wp'] ) || is_network_admin() || is_user_admin() ) { return; }
	if ( ! sdp_can() || ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) ) { return; }
	wp_safe_redirect( sdp_url() );
	exit;
}, 2 );
add_action( 'admin_menu', function () {
	if ( ! sdp_can() ) { return; }
	add_menu_page( 'لوحة الموقع', 'لوحة الموقع', 'read', 'sdp-panel', '__return_null', 'dashicons-layout', 2.5 );
}, 99 );
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && $_GET['page'] === 'sdp-panel' && ! wp_doing_ajax() ) { wp_safe_redirect( sdp_url() ); exit; }
}, 1 );
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( sdp_can() ) { $bar->add_node( array( 'id' => 'sdp-panel', 'title' => 'لوحة الموقع', 'href' => sdp_url() ) ); }
}, 60 );

/**
 * التحديثات المتاحة لمن يملك صلاحيتها: [النص القصير، الشرح، الرابط، العدد].
 * قراءة مما حفظه آخر فحص، بلا اتصال، فلا تبطئ الصفحة.
 */
function sdp_updates() {
	static $out = null;
	if ( $out !== null ) { return $out; }
	$out = array();
	if ( current_user_can( 'update_themes' ) ) {
		$m = get_site_transient( 'wq_manifest' );
		if ( is_array( $m ) && isset( $m['version'] ) && version_compare( $m['version'], wq_theme_version(), '>' ) ) {
			$out[] = array( 'تحديث القالب ' . $m['version'], 'صدر الإصدار ' . $m['version'] . ' من القالب', sdp_url( 'theme' ), 1 );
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
	if ( $n > 0 ) { $out[] = array( 'تحديثات ووردبريس', 'تحديثات ووردبريس والإضافات: ' . number_format_i18n( $n ), sdp_go( 'update-core.php' ), $n ); }
	return $out;
}
/** أزرار التحديث في شريط الموقع ($cls = sdp-bar__upd) وفي رأس اللوحة ($cls = sdp-link). */
function sdp_updates_links( $cls, $txt = '' ) {
	foreach ( sdp_updates() as $x ) {
		echo '<a class="' . esc_attr( $cls ) . ' sdp-upd" href="' . esc_url( $x[2] ) . '" title="' . esc_attr( $x[1] ) . '" aria-label="' . esc_attr( $x[1] ) . '"><span class="dashicons dashicons-update"></span><b class="sdp-upd__n">' . esc_html( number_format_i18n( $x[3] ) ) . '</b><span class="' . esc_attr( $txt ) . '">' . esc_html( $x[0] ) . '</span></a>';
	}
}

/* ---------- الصفحة ---------- */
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'sdp_panel' ) ) { return; }
	if ( ! is_user_logged_in() ) { auth_redirect(); }
	if ( ! sdp_can() ) { wp_die( 'هذه اللوحة لإدارة الموقع فقط.', 'غير مصرّح', array( 'response' => 403 ) ); }
	/* صفحة داخل إطار اللوحة طلبت اللوحة نفسها (مثلًا بعد حفظ أو رابط «الرئيسية»): تُفتح في النافذة كلها لا داخل الإطار */
	send_frame_options_header();
	if ( isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) && $_SERVER['HTTP_SEC_FETCH_DEST'] === 'iframe' ) {
		$args = array();
		if ( isset( $_GET['go'] ) ) { $g = sdp_frame_path( wp_unslash( $_GET['go'] ) ); if ( $g !== '' ) { $args['go'] = rawurlencode( $g ); } }
		if ( isset( $_GET['edit'] ) ) { $e = wp_unslash( $_GET['edit'] ); $args['edit'] = $e === 'new' ? 'new' : absint( $e ); } /* فتح المحرر نفسه في النافذة كلها */
		$to = sdp_url( isset( $_GET['s'] ) ? sanitize_key( wp_unslash( $_GET['s'] ) ) : '', $args );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><script>top.location.href=' . wp_json_encode( esc_url_raw( $to ) ) . ';</script>';
		exit;
	}
	require_once ABSPATH . 'wp-admin/includes/template.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$secs = sdp_visible_sections();
	$cur  = isset( $_GET['s'] ) ? sanitize_key( wp_unslash( $_GET['s'] ) ) : 'overview';
	if ( ! $secs ) { wp_die( 'لا توجد أقسام متاحة لحسابك في هذه اللوحة.', 'غير مصرّح', array( 'response' => 403 ) ); }
	if ( ! isset( $secs[ $cur ] ) ) { $cur = (string) array_key_first( $secs ); }
	$frame = isset( $_GET['go'] ) ? sdp_frame_path( wp_unslash( $_GET['go'] ) ) : ''; /* لا نستعمل p: اسم محجوز في ووردبريس لرقم المنشور */
	if ( $frame === '' && ! empty( $secs[ $cur ][5] ) ) { $frame = sdp_frame_path( $secs[ $cur ][5] ); }
	nocache_headers();
	send_frame_options_header();
	sdp_render( $cur, $secs, $frame );
	exit;
} );

/** لون أغمق من $hex حتى يُقرأ النص الأبيض فوقه (تباين 4.5 فأكثر). */
function sdp_readable( $hex ) {
	$c = array_map( 'hexdec', str_split( substr( $hex, 1 ), 2 ) );
	for ( $i = 0; $i < 20; $i++ ) {
		$l = array_map( function ( $v ) { $v /= 255; return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ); }, $c );
		if ( 1.05 / ( 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2] + 0.05 ) >= 4.5 ) { break; }
		$c = array_map( function ( $v ) { return $v * 0.92; }, $c );
	}
	return vsprintf( '#%02x%02x%02x', array_map( 'intval', $c ) );
}
/** ألوان الإذاعة من «تخصيص»: الداكن للقائمة، واللون الأول للأزرار، والثاني للخطوط الزخرفية. خلفية العمل فاتحة لتُقرأ النماذج. */
function sdp_theme_css() {
	$c = function ( $k ) {
		$d = sada_design_colors()[ $k ][1];
		$v = sanitize_hex_color( (string) get_theme_mod( $k, $d ) );
		$v = $v ? $v : $d;
		return strlen( $v ) === 4 ? '#' . $v[1] . $v[1] . $v[2] . $v[2] . $v[3] . $v[3] : $v;
	};
	$css  = '--sdp-acc:' . sdp_readable( $c( 'sada_color1' ) ) . ';--sdp-acc2:' . sdp_readable( $c( 'sada_c_bg' ) ) . ';--sdp-on:#ffffff;--sdp-gold:' . $c( 'sada_color2' ) . ';';
	$css .= '--sdp-bg:#f5f3f1;--sdp-card:#ffffff;--sdp-ink:#221d1d;--sdp-mute:#6a615b;--sdp-line:#e3ddd7;--sdp-soft:#f1edea;--sdp-ok:#1f7f52;';
	$css .= "--sdp-font:'Cairo','Segoe UI',Tahoma,sans-serif;--sdp-font-head:var(--sdp-font);";
	return ':root{' . $css . '}';
}

function sdp_render( $cur, $secs, $frame = '' ) {
	$GLOBALS['sdp_cur'] = $cur;
	/* العناوين كما كُتبت (الحالة ظاهرة في شارة مستقلة)، كما في لوحة ووردبريس */
	add_filter( 'protected_title_format', function () { return '%s'; } );
	add_filter( 'private_title_format', function () { return '%s'; } );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'dashicons' );
	wp_enqueue_style( 'sdp-panel', get_template_directory_uri() . '/assets/panel.css', array(), $v );
	wp_add_inline_style( 'sdp-panel', sdp_theme_css() );
	wp_enqueue_script( 'sdp-panel', get_template_directory_uri() . '/assets/panel.js', array(), $v, true );
	$blocks = $secs[ $cur ][4];
	if ( $frame === '' && array_intersect( array( 'cz_panel', 'cz_section', 'other' ), array_column( $blocks, 0 ) ) ) { wp_enqueue_media(); }
	foreach ( $frame === '' ? $blocks : array() as $b ) {
		if ( $b[0] === 'editor' ) { sdp_editor_enqueue( $b[1] ); }
	}
	$user = wp_get_current_user();
	/* أيقونة الموقع أولًا: ملوّنة، أما شعار الترويسة فقد يكون أبيض فلا يظهر على شريط اللوحة الأبيض */
	$logo = get_site_icon_url( 192 ) ?: ( has_custom_logo() ? wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' ) : '' );
	$flash = sdp_flash();
	if ( ! $flash && isset( $_GET['sada_lc'], $_GET['sada_lc_id'] ) && current_user_can( 'edit_post', absint( $_GET['sada_lc_id'] ) ) ) { /* نتيجة «فحص الرابط» */
		$id = absint( $_GET['sada_lc_id'] );
		$r  = sanitize_key( wp_unslash( $_GET['sada_lc'] ) );
		$n  = 'رابط «' . get_the_title( $id ) . '» ';
		$flash = $r === 'ok' ? array( 'ok', $n . 'يعمل.' ) : array( 'error', $r === 'broken' ? $n . 'معطّل: ' . get_post_meta( $id, '_sada_link_error', true ) : 'تعذّر الحكم على ' . $n . 'الآن. حاول بعد قليل.' );
	}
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
<body class="sdp sdp--<?php echo esc_attr( $cur ); ?><?php echo $frame !== '' ? ' sdp--frame' : ''; ?>">
<header class="sdp-top">
	<button type="button" class="sdp-menu" aria-label="القائمة" aria-expanded="false" data-sdp-menu><span class="dashicons dashicons-menu-alt3"></span></button>
	<a class="sdp-brand" href="<?php echo esc_url( sdp_url() ); ?>">
		<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt=""><?php endif; ?>
		<span><b><?php bloginfo( 'name' ); ?></b><small>لوحة الموقع</small></span>
	</a>
	<span class="sdp-gap"></span>
	<?php sdp_updates_links( 'sdp-link' ); ?>
	<a class="sdp-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span><span>الموقع</span></a>
	<?php if ( current_user_can( 'edit_theme_options' ) ) : ?><a class="sdp-link sdp-link--pv" href="<?php echo esc_url( sdp_url( $cur, array( 'go' => rawurlencode( 'customize.php' ) ) ) ); ?>"><span class="dashicons dashicons-admin-appearance"></span><span>المعاينة الحية</span></a><?php endif; ?>
	<a class="sdp-link sdp-link--wp" href="<?php echo esc_url( admin_url( 'index.php?sdp-wp=1' ) ); ?>" title="فتح لوحة ووردبريس الأساسية"><span class="dashicons dashicons-wordpress"></span><span>ووردبريس الأساسية</span></a>
	<span class="sdp-user"><?php echo get_avatar( $user->ID, 28 ); ?><span><?php echo esc_html( $user->display_name ); ?></span></span>
</header>
<nav class="sdp-side" aria-label="أقسام اللوحة">
	<form class="sdp-find" role="search" data-sdp-find data-nonce="<?php echo esc_attr( wp_create_nonce( 'sdp_index' ) ); ?>"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" placeholder="ابحث عن قسم أو إعداد" aria-label="ابحث عن قسم أو إعداد" autocomplete="off"></form>
	<div class="sdp-found" data-sdp-found aria-live="polite" hidden></div>
	<div class="sdp-nav">
<?php
	$grp = '';
	foreach ( $secs as $k => $s ) {
		if ( $s[3] !== $grp ) { $grp = $s[3]; echo '<p class="sdp-side__grp">' . esc_html( $grp ) . '</p>'; }
		printf( '<a href="%s"%s><span class="dashicons dashicons-%s"></span><span>%s</span></a>', esc_url( sdp_url( $k ) ), $k === $cur ? ' class="on" aria-current="page"' : '', esc_attr( $s[1] ), esc_html( $s[0] ) );
	}
?>
	<a class="sdp-out" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><span class="dashicons dashicons-exit"></span><span>تسجيل الخروج</span></a>
	</div>
</nav>
<div class="sdp-scrim" data-sdp-scrim></div>
<main class="sdp-main">
	<?php if ( $frame !== '' ) : ?>
	<div class="sdp-framebar">
		<a class="sdp-btn sdp-btn--ghost" href="<?php echo esc_url( sdp_url( $cur ) ); ?>"><span class="dashicons dashicons-arrow-right-alt2"></span> <?php echo esc_html( $secs[ $cur ][0] ); ?></a>
		<span class="sdp-framebar__t" data-sdp-ftitle></span>
		<span class="sdp-gap"></span>
		<span class="sdp-framebar__load" data-sdp-fload hidden>جارٍ التحميل…</span>
	</div>
	<iframe class="sdp-frame" data-sdp-frame data-sec="<?php echo esc_attr( $cur ); ?>" data-base="<?php echo esc_attr( untrailingslashit( admin_url() ) ); ?>" src="<?php echo esc_url( admin_url( $frame ) ); ?>" title="<?php echo esc_attr( $secs[ $cur ][0] ); ?>"></iframe>
	<?php else : ?>
	<header class="sdp-head"><span class="dashicons dashicons-<?php echo esc_attr( $secs[ $cur ][1] ); ?>" aria-hidden="true"></span><div><h1><?php echo esc_html( $secs[ $cur ][0] ); ?></h1><?php if ( sdp_section_desc( $cur ) !== '' ) : ?><p><?php echo esc_html( sdp_section_desc( $cur ) ); ?></p><?php endif; ?></div></header>
	<?php if ( $flash ) : ?><div class="sdp-flash sdp-flash--<?php echo esc_attr( $flash[0] ); ?>" role="status"><?php echo esc_html( $flash[1] ); ?></div><?php endif; ?>
	<?php sdp_section( $cur, $blocks ); ?>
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

function sdp_section( $cur, $blocks ) {
	if ( $cur === 'overview' ) { sdp_overview(); return; }
	if ( $cur === 'wp' ) { sdp_wp_page(); return; }
	$ret = sdp_url( $cur );
	foreach ( $blocks as $b ) {
		switch ( $b[0] ) {
			case 'cz_panel':
			case 'cz_section':
			case 'other':
				foreach ( sdp_block_cards( $b ) as $c ) { sdp_cz_section_form( $c[1], $c[2], $c[3], $ret, $c[0] ); }
				break;
			case 'editor':
				sdp_editor_section( $b[1], $cur );
				break;
			case 'listen':
				sdp_listen_page( $ret );
				break;
			case 'google': /* نموذج «الإذاعة ← إعدادات جوجل» نفسه */
				if ( ! current_user_can( 'manage_options' ) ) { break; }
				echo '<section class="sdp-card sdp-card--legacy" id="cz-google"><header class="sdp-card__head"><h2>Google Drive</h2></header>';
				sada_google_settings_page();
				echo '</section>';
				break;
			case 'theme':
				sdp_theme_page();
				break;
			case 'mail':
				sdp_mail_page();
				break;
			case 'links':
				sdp_links_page( sdp_section_links( $b[1] ) );
				break;
		}
	}
}

/* ---------- الروابط (إدارة المحتوى والأعضاء والأدوات في صفحاتها) ---------- */
function sdp_admin_link( $slug ) {
	$p = strpos( $slug, '.php' ) !== false ? $slug : 'admin.php?page=' . $slug;
	$s = isset( $GLOBALS['sdp_cur'] ) ? $GLOBALS['sdp_cur'] : 'overview';
	return sdp_url( $s, array( 'go' => rawurlencode( $p ) ) );
}
function sdp_organize_links() {
	return array(
		array( 'title' => 'التصنيف', 'items' => array(
			array( 'edit-tags.php?taxonomy=episode_cat&post_type=episode', 'تصنيفات الأصوات', 'manage_categories' ),
			array( 'admin.php?page=sada-order&tab=cats', 'ترتيب تصنيفات الأصوات', 'manage_categories' ),
		) ),
		array( 'title' => 'الصفحات والقوائم', 'items' => array(
			array( 'edit.php?post_type=page', 'الصفحات', 'edit_pages' ),
			array( 'nav-menus.php', 'القوائم', 'edit_theme_options' ),
			array( 'upload.php', 'مكتبة الوسائط', 'upload_files' ),
		) ),
	);
}
function sdp_links_page( $groups, $titled = true ) {
	echo '<div class="sdp-links">';
	foreach ( $groups as $g ) {
		$items = array_filter( $g['items'], function ( $it ) { return current_user_can( $it[2] ); } );
		if ( ! $items ) { continue; }
		echo '<section class="sdp-card"><header class="sdp-card__head"><h2>' . esc_html( $g['title'] ) . '</h2></header><ul class="sdp-linklist">';
		foreach ( $items as $it ) {
			echo '<li><a href="' . esc_url( sdp_admin_link( $it[0] ) ) . '"><span>' . esc_html( $it[1] ) . '</span><span class="dashicons dashicons-arrow-left-alt2"></span></a></li>';
		}
		echo '</ul></section>';
	}
	echo '</div>';
}

/* ---------- نظرة عامة ---------- */
function sdp_count( $type ) {
	if ( ! post_type_exists( $type ) ) { return null; }
	$c = wp_count_posts( $type );
	return (int) ( isset( $c->publish ) ? $c->publish : 0 );
}
/** ما ينتظر تصرفًا من المستخدم الحالي: [النص، الرابط، نص الزر]. */
function sdp_attention() {
	$out = array();
	foreach ( sdp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->publish_posts ) || ! current_user_can( $o->cap->edit_others_posts ) ) { continue; }
		$c = wp_count_posts( $pt, 'readable' );
		if ( ! empty( $c->pending ) ) { $out[] = array( $t['plural'] . ' بانتظار المراجعة: ' . number_format_i18n( (int) $c->pending ), sdp_url( 'c_' . $pt, array( 'st' => 'pending' ) ), 'مراجعة' ); }
	}
	if ( current_user_can( 'edit_others_posts' ) ) {
		foreach ( array( array( 'episode', 'broken', 'أصوات روابطها معطلة' ), array( 'mushaf_track', 'broken', 'سور روابطها معطلة' ), array( 'episode', 'duration', 'أصوات منشورة بلا مدة' ), array( 'mushaf_track', 'duration', 'سور منشورة بلا مدة' ), array( 'episode', 'cat', 'أصوات منشورة بلا تصنيف' ) ) as $x ) {
			if ( $x[1] === 'cat' && ! wp_count_terms( array( 'taxonomy' => 'episode_cat', 'hide_empty' => false ) ) ) { continue; }
			$n = sada_missing_count( $x[0], $x[1] );
			if ( $n ) { $out[] = array( $x[2] . ': ' . number_format_i18n( $n ), sdp_url( 'c_' . $x[0], array( 'miss' => $x[1] ) ), 'عرض' ); }
		}
		$n = count( sada_stat_failing( 50 ) );
		if ( $n ) { $out[] = array( 'تعذّر تشغيلها عند مستمعين خلال 14 يومًا: ' . number_format_i18n( $n ), sdp_url( 'listen' ), 'عرض' ); }
	}
	if ( current_user_can( 'manage_options' ) && sdp_mail_state() !== 'ready' ) {
		$out[] = array( sdp_mail_state() === 'error' ? 'تعذّر إرسال آخر رسالة من بريد الموقع' : 'لم يُؤكَّد بريد الموقع بعد', sdp_url( 'mail' ), 'فتح البريد' );
	}
	foreach ( sdp_updates() as $x ) { $out[] = array( $x[1], $x[2], 'عرض' ); }
	return $out;
}
function sdp_overview() {
	$todo = sdp_attention();
	if ( $todo || current_user_can( 'manage_options' ) ) {
		echo '<section class="sdp-card sdp-todo' . ( $todo ? '' : ' is-ok' ) . '"><header class="sdp-card__head"><h2>' . ( $todo ? 'يحتاج انتباهك' : 'لا شيء ينتظرك الآن' ) . '</h2></header>';
		if ( $todo ) {
			echo '<ul>';
			foreach ( $todo as $x ) { echo '<li><span>' . esc_html( $x[0] ) . '</span><a class="sdp-btn" href="' . esc_url( $x[1] ) . '">' . esc_html( $x[2] ) . '</a></li>'; }
			echo '</ul>';
		}
		echo '</section>';
	}
	echo '<div class="sdp-tiles">';
	foreach ( sdp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->edit_posts ) ) { continue; }
		echo '<a class="sdp-tile" href="' . esc_url( sdp_url( 'c_' . $pt ) ) . '"><span class="dashicons dashicons-' . esc_attr( $t['icon'] ) . '"></span><b>' . esc_html( number_format_i18n( (int) sdp_count( $pt ) ) ) . '</b><span>' . esc_html( $t['plural'] ) . '</span></a>';
	}
	if ( current_user_can( 'edit_others_posts' ) ) { echo '<a class="sdp-tile" href="' . esc_url( sdp_url( 'listen' ) ) . '"><span class="dashicons dashicons-controls-volumeon"></span><b>' . esc_html( number_format_i18n( sada_stat_month_total() ) ) . '</b><span>استماع هذا الشهر</span></a>'; }
	echo '</div>';
	echo '<section class="sdp-card"><header class="sdp-card__head"><h2>إضافة سريعة</h2></header><div class="sdp-quick">';
	foreach ( sdp_panel_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( ! $o || ! current_user_can( $o->cap->create_posts ) ) { continue; }
		echo '<a class="sdp-btn" href="' . esc_url( sdp_editor_url( $pt, 'new' ) ) . '"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( $t['add'] ) . '</a>';
	}
	echo '</div></section>';
	sdp_editor_recent();
}

/* ---------- الاستماع والروابط ---------- */
function sdp_listen_page( $ret ) {
	$row = function ( $p, $note, $act = '' ) {
		$e = current_user_can( 'edit_post', $p->ID ) ? sdp_editor_url( $p->post_type, $p->ID ) : '';
		echo '<li><span>' . ( $e !== '' ? '<a href="' . esc_url( $e ) . '">' . esc_html( get_the_title( $p ) ) . '</a>' : esc_html( get_the_title( $p ) ) ) . ' <small class="sdp-type">' . esc_html( sdp_editor_types()[ $p->post_type ]['single'] ) . '</small><small class="sdp-rows__n">' . esc_html( $note ) . '</small></span>' . $act . '</li>'; // phpcs:ignore -- $act مهرَّب عند بنائه
	};
	$mk = sada_stat_month_key();
	echo '<div class="sdp-tiles"><div class="sdp-tile"><span class="dashicons dashicons-controls-volumeon"></span><b>' . esc_html( number_format_i18n( sada_stat_month_total() ) ) . '</b><span>استماع هذا الشهر</span></div></div>';

	echo '<section class="sdp-card" id="cz-top"><header class="sdp-card__head"><h2>الأكثر استماعًا هذا الشهر</h2></header>';
	$top = sada_stat_top( 10 );
	if ( ! $top ) { echo '<p class="sdp-desc">لا استماع مسجَّل هذا الشهر بعد.</p>'; }
	else {
		echo '<ol class="sdp-rows-list">';
		foreach ( $top as $p ) { $row( $p, number_format_i18n( (int) get_post_meta( $p->ID, $mk, true ) ) . ' هذا الشهر، ' . number_format_i18n( (int) get_post_meta( $p->ID, '_sada_plays', true ) ) . ' إجمالًا' ); }
		echo '</ol>';
	}
	echo '</section>';

	echo '<section class="sdp-card" id="cz-fail"><header class="sdp-card__head"><h2>تعذّر تشغيلها عند المستمعين</h2><p>خلال آخر 14 يومًا. السبب غالبًا حد التنزيل في درايف، وحلّه رابط احتياطي لنسخة ثانية من الملف.</p></header>';
	$bad = sada_stat_failing( 20 );
	if ( ! $bad ) { echo '<p class="sdp-desc">لم يُبلَّغ عن فشل تشغيل.</p>'; }
	else {
		echo '<ul class="sdp-rows-list">';
		foreach ( $bad as $b ) { $row( $b[0], number_format_i18n( $b[1] ) . ' مرة' . ( (string) get_post_meta( $b[0]->ID, '_sada_audio2', true ) === '' ? '، بلا رابط احتياطي' : '' ) ); }
		echo '</ul>';
	}
	echo '</section>';

	$last = (int) get_option( 'sada_lc_last_run', 0 );
	echo '<section class="sdp-card" id="cz-links"><header class="sdp-card__head"><h2>الروابط المعطلة</h2><p>تُفحص الروابط تلقائيًا كل ساعة. آخر فحص: ' . esc_html( $last ? wp_date( 'j F، H:i', $last ) : 'لم يبدأ بعد' ) . '.</p></header>';
	$q = get_posts( array_merge( array( 'post_type' => array( 'episode', 'mushaf_track' ), 'post_status' => 'publish', 'posts_per_page' => 50, 'no_found_rows' => true ), sada_missing_query( 'broken' ) ) );
	if ( ! $q ) { echo '<p class="sdp-desc">لا روابط معطلة.</p>'; }
	else {
		echo '<ul class="sdp-rows-list">';
		foreach ( $q as $p ) { $row( $p, (string) get_post_meta( $p->ID, '_sada_link_error', true ), sdp_check_button( $p->ID ) ); }
		echo '</ul>';
	}
	echo '<form class="sdp-actions" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sada_link_check_now"><input type="hidden" name="sdp_return" value="' . esc_attr( $ret ) . '">';
	wp_nonce_field( 'sada_link_check_now', '_wpnonce', false );
	echo '<button type="submit" class="sdp-btn">فحص دفعة الآن</button></form></section>';
}
/** زر «فحص الرابط» لعنصر واحد. */
function sdp_check_button( $id ) {
	if ( ! current_user_can( 'edit_post', $id ) ) { return ''; }
	return '<a class="sdp-btn sdp-btn--ghost" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sada_link_check_one&id=' . (int) $id ), 'sada_link_check_one_' . (int) $id ) ) . '">فحص الرابط</a>';
}

/* ---------- صفحات ووردبريس داخل إطار اللوحة ----------
 * تُخفى قوائم ووردبريس وشريطها وتذييلها فتبدو الصفحة جزءًا من اللوحة. الروابط داخل لوحة الإدارة تبقى في الإطار،
 * وروابط الموقع تُفتح في تبويب جديد، ورابط «الرئيسية» في ووردبريس يعيد إلى اللوحة. */
add_action( 'admin_head', 'sdp_embed_head', 0 );
add_action( 'customize_controls_print_scripts', 'sdp_embed_head', 0 );
function sdp_embed_head() {
	if ( ! sdp_can() ) { return; }
	?>
<script>(function(){try{if(window.top!==window.self&&window.top.document.body.classList.contains('sdp')){document.documentElement.classList.add('sdp-embed');}}catch(e){}})();</script>
<style>
html.sdp-embed.wp-toolbar{padding-top:0!important}
.sdp-embed #wpadminbar,.sdp-embed #adminmenumain,.sdp-embed #adminmenuback,.sdp-embed #adminmenuwrap,.sdp-embed #wpfooter,.sdp-embed #screen-meta-links .contextual-help-link-wrap{display:none!important}
.sdp-embed #wpcontent,.sdp-embed #wpfooter{margin-right:0!important;margin-left:0!important}
.sdp-embed #wpbody-content{padding-bottom:20px}
.sdp-embed .wrap{margin-top:14px}
.sdp-embed #customize-header-actions .customize-controls-close{display:none!important}
</style>
<?php
}
add_action( 'admin_print_footer_scripts', 'sdp_embed_footer', 99 );
add_action( 'customize_controls_print_footer_scripts', 'sdp_embed_footer', 99 );
function sdp_embed_footer() {
	if ( ! sdp_can() ) { return; }
	?>
<script>(function(){
if(!document.documentElement.classList.contains('sdp-embed'))return;
var admin=<?php echo wp_json_encode( untrailingslashit( admin_url() ) ); ?>,panel=<?php echo wp_json_encode( sdp_url() ); ?>;
document.addEventListener('click',function(e){
	var a=e.target.closest?e.target.closest('a[href]'):null; if(!a||e.defaultPrevented)return;
	var h=a.href; if(!h||h.indexOf('javascript:')===0||a.getAttribute('href').charAt(0)==='#')return;
	if(/\/wp-admin\/(index\.php)?(\?.*)?$/.test(h.split('#')[0])&&h.indexOf('sdp-wp=1')<0){e.preventDefault();top.location.href=panel;return;}
	if(h.indexOf(admin+'/')!==0&&h!==admin){a.target='_blank';a.rel='noopener';}
},true);
})();</script>
<?php
}

/* ---------- شريط اللوحة العلوي في الموقع (بدل شريط ووردبريس) ----------
 * لمن يستخدم اللوحة: يُخفى شريط ووردبريس في صفحات الموقع ويظهر شريط اللوحة بألوان الموقع، وكل روابطه تفتح داخل اللوحة.
 * بنفس ارتفاع شريط ووردبريس وبصنف admin-bar، فتبقى إزاحة الترويسة الثابتة في القالب صحيحة. */
function sdp_go( $admin, $sec = 'overview' ) {
	$rel = strpos( (string) $admin, admin_url() ) === 0 ? substr( (string) $admin, strlen( admin_url() ) ) : (string) $admin;
	$rel = sdp_frame_path( $rel );
	return $rel !== '' ? sdp_url( $sec, array( 'go' => rawurlencode( $rel ) ) ) : sdp_url( $sec );
}
function sdp_bar_on() { return ! is_admin() && is_user_logged_in() && sdp_can() && ! get_query_var( 'sdp_panel' ); }
add_filter( 'show_admin_bar', function ( $show ) { return ( ! is_admin() && is_user_logged_in() && sdp_can() ) ? false : $show; }, 20 );
add_filter( 'body_class', function ( $c ) { if ( sdp_bar_on() ) { $c[] = 'admin-bar'; $c[] = 'sdp-has-bar'; } return $c; } );
add_action( 'wp_head', function () {
	if ( ! sdp_bar_on() ) { return; }
	wp_enqueue_style( 'dashicons' );
	echo '<style id="sdp-bar-css">' . sdp_theme_css() . '
html{margin-top:32px!important}
.sdp-bar{position:fixed;top:0;inset-inline:0;z-index:99999;height:32px;display:flex;align-items:center;gap:2px;padding:0 10px;background:var(--sdp-acc2);color:var(--sdp-on);font:13px/1 var(--sdp-font);direction:rtl;box-shadow:inset 0 -2px 0 var(--sdp-gold)}
.sdp-bar a,.sdp-bar button{display:inline-flex;align-items:center;gap:5px;height:32px;padding:0 10px;color:var(--sdp-on)!important;text-decoration:none!important;background:none;border:0;font:inherit;cursor:pointer;white-space:nowrap}
.sdp-bar a:hover,.sdp-bar a:focus-visible,.sdp-bar__dd:hover>button,.sdp-bar__dd:focus-within>button{background:rgba(255,255,255,.12)}
.sdp-bar .dashicons{font-size:17px;width:17px;height:17px;line-height:1}
.sdp-bar__home{font-weight:700}
.sdp-bar__home .dashicons{color:var(--sdp-gold)}
.sdp-bar__gap{flex:1}
.sdp-bar__gap~.sdp-bar__dd ul{inset-inline:auto 0}
.sdp-upd__n{min-width:18px;padding:2px 5px;border-radius:9px;background:var(--sdp-gold);color:#1b1b1b;font-size:11px;line-height:14px;text-align:center}
.sdp-bar__dd{position:relative}
.sdp-bar__dd ul{display:none;position:absolute;top:32px;inset-inline-start:0;min-width:180px;margin:0;padding:6px 0;list-style:none;background:var(--sdp-acc2);box-shadow:0 8px 20px rgba(0,0,0,.25);border-radius:0 0 8px 8px}
.sdp-bar__dd:hover ul,.sdp-bar__dd:focus-within ul{display:block}
.sdp-bar__dd ul a{display:flex;width:100%;height:34px}
.sdp-bar img{width:20px;height:20px;margin:0;border-radius:50%}
@media (max-width:782px){html{margin-top:46px!important}.sdp-bar{height:46px}.sdp-bar a,.sdp-bar button{height:46px;padding:0 9px}.sdp-bar__dd ul{top:46px}.sdp-bar .sdp-bar__t{display:none}}
@media (max-width:600px){.sdp-bar{position:absolute}}
@media (max-width:480px){.sdp-bar{gap:0;padding:0 4px}.sdp-bar a,.sdp-bar button{padding:0 7px}.sdp-upd~.sdp-upd,.sdp-bar__pv{display:none!important}}
</style>' . "\n";
}, 99 );
add_action( 'wp_body_open', 'sdp_bar_render', 0 );
function sdp_bar_render() {
	static $done = false;
	if ( $done || ! sdp_bar_on() ) { return; }
	$done = true;
	$u    = wp_get_current_user();
	$edit = '';
	$obj  = get_queried_object();
	if ( is_singular() && $obj instanceof WP_Post && current_user_can( 'edit_post', $obj->ID ) ) {
		$edit = isset( sdp_editor_types()[ $obj->post_type ] ) ? sdp_editor_url( $obj->post_type, $obj->ID ) : sdp_go( (string) get_edit_post_link( $obj->ID, 'raw' ), 'organize' );
	} elseif ( ( is_category() || is_tag() || is_tax() ) && $obj instanceof WP_Term && current_user_can( 'edit_term', $obj->term_id ) ) {
		$edit = sdp_go( (string) get_edit_term_link( $obj->term_id, $obj->taxonomy ), 'organize' );
	}
	$new = array();
	foreach ( sdp_editor_types() as $pt => $t ) {
		$o = get_post_type_object( $pt );
		if ( $o && current_user_can( $o->cap->create_posts ) ) { $new[] = array( sdp_editor_url( $pt, 'new' ), $t['single'] ); }
	}
	$po = get_post_type_object( 'page' );
	if ( $po && current_user_can( $po->cap->create_posts ) ) { $new[] = array( sdp_go( 'post-new.php?post_type=page', 'organize' ), 'صفحة' ); }
	?>
<div class="sdp-bar" role="navigation" aria-label="شريط لوحة الموقع">
	<a class="sdp-bar__home" href="<?php echo esc_url( sdp_url() ); ?>"><span class="dashicons dashicons-layout"></span><span>لوحة الموقع</span></a>
	<a href="<?php echo esc_url( sdp_url( 'c_episode' ) ); ?>"><span class="dashicons dashicons-microphone"></span><span class="sdp-bar__t">الأصوات</span></a>
	<?php if ( $new ) : ?>
	<div class="sdp-bar__dd"><button type="button" aria-haspopup="true"><span class="dashicons dashicons-plus-alt2"></span><span class="sdp-bar__t">جديد</span></button>
		<ul><?php foreach ( $new as $n ) { echo '<li><a href="' . esc_url( $n[0] ) . '">' . esc_html( $n[1] ) . '</a></li>'; } ?></ul>
	</div>
	<?php endif; ?>
	<?php if ( $edit ) : ?><a href="<?php echo esc_url( $edit ); ?>"><span class="dashicons dashicons-edit"></span><span class="sdp-bar__t">تحرير هذه الصفحة</span></a><?php endif; ?>
	<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
	<a href="<?php echo esc_url( sdp_url( 'design' ) ); ?>"><span class="dashicons dashicons-admin-generic"></span><span class="sdp-bar__t">الإعدادات</span></a>
	<a class="sdp-bar__pv" href="<?php echo esc_url( sdp_go( 'customize.php?url=' . rawurlencode( set_url_scheme( 'http://' . ( isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/' ) ) ), 'design' ) ); ?>"><span class="dashicons dashicons-admin-appearance"></span><span class="sdp-bar__t">المعاينة الحية</span></a>
	<?php endif; ?>
	<?php sdp_updates_links( 'sdp-bar__upd', 'sdp-bar__t' ); ?>
	<span class="sdp-bar__gap"></span>
	<div class="sdp-bar__dd"><button type="button" aria-haspopup="true"><?php echo get_avatar( $u->ID, 20 ); ?><span class="sdp-bar__t"><?php echo esc_html( $u->display_name ); ?></span></button>
		<ul>
			<li><a href="<?php echo esc_url( admin_url( 'index.php?sdp-wp=1' ) ); ?>"><span class="dashicons dashicons-wordpress"></span>ووردبريس الأساسية</a></li>
			<li><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><span class="dashicons dashicons-exit"></span>تسجيل الخروج</a></li>
		</ul>
	</div>
</div>
<?php
}
/* احتياط لقالب لا يستدعي wp_body_open */
add_action( 'wp_footer', 'sdp_bar_render', 0 );

/* صفحة الإنقاذ وشاشة العطل: inc/site-core.php وinc/mu-rescue.php */
add_action( 'after_switch_theme', function () { delete_transient( 'sdp_rw_check' ); flush_rewrite_rules( false ); } );

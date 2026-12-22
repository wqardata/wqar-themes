<?php
/**
 * لوحة الموقع: محرر خاص لكل قسم من أقسام المحتوى.
 *
 *   المقالات: نصها، الكاتب، المصدر، التصنيفات والوسوم، وتحويلها إلى كتاب (نسخًا أو تحويلًا).
 *   الكتب: المؤلف، عدد الصفحات، الإصدارات (الفئة، عدد الصفحات مع جلبه من الملف، الملف، الغلاف صورة أو PDF).
 *   الدقائق العلمية: الرابط، الغلاف، المدة، تصنيفات الدقائق، مع معاينة الغلاف.
 *   الصوتيات: الرابط، الغلاف، المدة.
 *   المساقات: قائمة كاملة (بحث، حالات، ترقيم)، والتحرير في «إدارة التعليم» نفسها داخل اللوحة.
 * والقوائم: سلة المهملات (استعادة وحذف نهائي)، وإجراءات جماعية، وتصفية حسب التصنيف والشهر، وترتيب، وعدد في الصفحة.
 * والمحرر: الظهور (عام/خاص/بكلمة مرور)، صاحب العنصر، التثبيت، إضافة تصنيف، المراجعات، وتجديد قفل التحرير.
 * الحقول تُحفظ في المفاتيح نفسها التي يقرؤها القالب (_rw_files، _rw_media_url…) وبمنظّفاته هو،
 * فلا فرق في الموقع بين ما حُفظ هنا وما حُفظ من محرر ووردبريس.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** أنواع المحتوى ذات المحرر الخاص. tax: التصنيفات التي تظهر في المحرر. */
function rwp_editor_types() {
	return array(
		'post'     => array( 'plural' => 'المقالات',        'single' => 'مقالة',  'add' => 'مقالة جديدة', 'icon' => 'media-text',   'kind' => 'article', 'body' => 'نص المقالة', 'tax' => array( 'category', 'post_tag' ) ),
		'rw_book'  => array( 'plural' => 'الكتب',           'single' => 'كتاب',   'add' => 'كتاب جديد',   'icon' => 'book',         'kind' => 'book',    'body' => 'حول الكتاب', 'tax' => array() ),
		'rw_video' => array( 'plural' => 'الدقائق العلمية', 'single' => 'فيديو',  'add' => 'فيديو جديد',  'icon' => 'video-alt3',   'kind' => 'video',   'body' => 'الوصف',      'tax' => array( 'rw_video_cat' ) ),
		'rw_audio' => array( 'plural' => 'الصوتيات',        'single' => 'صوتي',   'add' => 'صوتي جديد',   'icon' => 'format-audio', 'kind' => 'audio',   'body' => 'الوصف',      'tax' => array() ),
	);
}
/** الأنواع التي تُدار قوائمها هنا (المحررات + المساقات) */
function rwp_list_types() { return array_merge( array( 'rw_course' ), array_keys( rwp_editor_types() ) ); }

function rwp_editor_url( $pt, $id = '' ) {
	if ( $pt === 'rw_course' ) { return rwp_course_url( $id ); }
	return $id !== '' && $id !== null ? rwp_url( 'c_' . $pt, array( 'edit' => $id ) ) : rwp_url( 'c_' . $pt );
}
/** المساق: «إدارة التعليم» داخل اللوحة. new = إنشاء مسودة ثم فتحها (admin-post بالرمز نفسه الذي يستعمله القالب). */
function rwp_course_url( $id = '' ) {
	if ( $id === 'new' ) {
		$go = function_exists( 'rw_new_course_url' ) ? rw_new_course_url() : admin_url( 'admin.php?page=rw-builder' );
	} elseif ( $id ) {
		$go = function_exists( 'rw_builder_url' ) ? rw_builder_url( (int) $id ) : admin_url( 'admin.php?page=rw-builder&course=' . (int) $id );
	} else {
		return rwp_url( 'c_rw_course' );
	}
	return rwp_go( $go, 'c_rw_course' );
}
function rwp_statuses() {
	return array( 'publish' => 'منشور', 'future' => 'مجدول', 'draft' => 'مسودة', 'pending' => 'بانتظار المراجعة', 'private' => 'خاص' );
}
/** تصنيف التصفية في القائمة لكل نوع */
function rwp_list_tax( $pt ) {
	$m = array( 'post' => 'category', 'rw_video' => 'rw_video_cat', 'rw_course' => 'rw_group' );
	return isset( $m[ $pt ] ) && taxonomy_exists( $m[ $pt ] ) && is_object_in_taxonomy( $pt, $m[ $pt ] ) ? $m[ $pt ] : '';
}

/* ---------- شاشات ووردبريس للتحرير تُحوَّل إلى المحرر الخاص (المساقات والدروس تتولاها «إدارة التعليم» في builder.php) ---------- */
add_action( 'load-post.php', function () {
	if ( ! empty( $_GET['rw-wp'] ) || ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) ) { return; }
	if ( ! isset( $_GET['action'] ) || $_GET['action'] !== 'edit' || empty( $_GET['post'] ) ) { return; }
	$id = absint( $_GET['post'] );
	if ( get_post_status( $id ) === 'trash' ) { return; } /* سلة المهملات: تبقى رسالة ووردبريس نفسها */
	$pt = get_post_type( $id );
	/* المساق والدرس: «إدارة التعليم» داخل اللوحة (من داخل إطار اللوحة يتولاها builder.php كما هي) */
	if ( ( $pt === 'rw_course' || $pt === 'rw_lesson' ) && rwp_can() && ! ( isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) && $_SERVER['HTTP_SEC_FETCH_DEST'] === 'iframe' ) ) {
		$cid = $pt === 'rw_course' ? $id : (int) wp_get_post_parent_id( $id );
		if ( $cid && get_post_type( $cid ) === 'rw_course' && current_user_can( 'edit_post', $cid ) ) { wp_safe_redirect( rwp_course_url( $cid ) ); exit; }
		return;
	}
	if ( ! $pt || ! isset( rwp_editor_types()[ $pt ] ) || ! rwp_can() || ! current_user_can( 'edit_post', $id ) ) { return; }
	wp_safe_redirect( rwp_editor_url( $pt, $id ) );
	exit;
}, 5 );
add_action( 'load-post-new.php', function () {
	if ( ! empty( $_GET['rw-wp'] ) || ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) ) { return; }
	$pt = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
	if ( ! isset( rwp_editor_types()[ $pt ] ) || ! rwp_can() ) { return; }
	wp_safe_redirect( rwp_editor_url( $pt, 'new' ) );
	exit;
}, 5 );

/* ---------- الأصول ---------- */
function rwp_editor_enqueue( $pt ) {
	$v = wp_get_theme()->get( 'Version' );
	if ( ! isset( $_GET['edit'] ) ) {
		wp_enqueue_script( 'rwp-list', get_template_directory_uri() . '/assets/panel-editor.js', array(), $v, true ); /* القوائم: تحديد الكل */
		return;
	}
	if ( $pt === 'rw_course' ) { return; }
	wp_enqueue_media();
	wp_enqueue_editor();
	wp_enqueue_script( 'rwp-editor', get_template_directory_uri() . '/assets/panel-editor.js', array( 'jquery' ), $v, true );
	wp_enqueue_script( 'rwp-inspect', get_template_directory_uri() . '/assets/panel-inspect.js', array( 'rwp-editor' ), $v, true );
	wp_localize_script( 'rwp-inspect', 'rwpInsp', rwp_inspect_js_cfg() ); /* فاحص الروابط */
	if ( $pt === 'rw_book' && function_exists( 'rw_book_pages_cfg' ) ) { wp_localize_script( 'rwp-editor', 'rwBookPages', rw_book_pages_cfg() ); }
	$id = absint( wp_unslash( $_GET['edit'] ) );
	wp_localize_script( 'rwp-editor', 'rwpEd', array(
		'ajax'      => admin_url( 'admin-ajax.php' ),
		'save'      => admin_url( 'admin-post.php' ),
		'id'        => $id,
		'pt'        => $pt,
		'lockNonce' => $id ? wp_create_nonce( 'rwp_lock_' . $id ) : '',
		'termNonce' => wp_create_nonce( 'rwp_term_' . $pt ),
		'rest'      => esc_url_raw( rest_url( 'rewaq/v1/post-to-book' ) ),
		'restNonce' => wp_create_nonce( 'wp_rest' ),
		'bookEdit'  => rwp_editor_url( 'rw_book', '__ID__' ),
	) );
}

/* ---------- القسم: قائمة أو محرر ---------- */
function rwp_editor_section( $pt, $cur ) {
	if ( $pt === 'rw_course' ) { rwp_editor_list( $pt ); return; }
	if ( ! isset( rwp_editor_types()[ $pt ] ) ) { return; }
	if ( isset( $_GET['edit'] ) ) {
		$e = wp_unslash( $_GET['edit'] );
		rwp_editor_form( $pt, $e === 'new' ? 0 : absint( $e ) );
		return;
	}
	rwp_editor_list( $pt );
}

/** بيانات القائمة لكل نوع (المساق ليس له محرر هنا) */
function rwp_list_meta( $pt ) {
	if ( $pt === 'rw_course' ) { return array( 'plural' => 'المساقات', 'single' => 'مساق', 'add' => 'مساق جديد', 'icon' => 'welcome-learn-more' ); }
	return rwp_editor_types()[ $pt ];
}

/** صورة مصغّرة لعنصر في القوائم */
function rwp_item_thumb( $p ) {
	$u = get_the_post_thumbnail_url( $p, 'thumbnail' );
	if ( $u ) { return $u; }
	if ( in_array( $p->post_type, array( 'rw_video', 'rw_audio' ), true ) && function_exists( 'rw_video_thumb' ) ) { return (string) rw_video_thumb( $p->ID ); }
	if ( $p->post_type === 'rw_book' && function_exists( 'rw_files_stored' ) ) {
		foreach ( rw_files_stored( $p->ID ) as $f ) {
			$c = (string) $f['cover'];
			if ( $c === '' ) { continue; }
			$d = function_exists( 'rw_drive_id' ) ? rw_drive_id( $c ) : '';
			if ( $d !== '' ) { return 'https://drive.google.com/thumbnail?id=' . rawurlencode( $d ) . '&sz=w200'; }
			if ( preg_match( '/\.(jpe?g|png|gif|webp|avif)(\?|$)/i', $c ) ) { return $c; }
		}
	}
	return '';
}

/** معاملات القائمة الحالية (بعد التنظيف) */
function rwp_list_args_in( $src ) {
	$a = array();
	$st = isset( $src['st'] ) ? sanitize_key( $src['st'] ) : '';
	if ( $st === 'trash' || isset( rwp_statuses()[ $st ] ) ) { $a['st'] = $st; }
	$q = isset( $src['q'] ) ? sanitize_text_field( $src['q'] ) : '';
	if ( $q !== '' ) { $a['q'] = $q; }
	$tc = isset( $src['tc'] ) ? absint( $src['tc'] ) : 0;
	if ( $tc ) { $a['tc'] = $tc; }
	$mo = isset( $src['mo'] ) ? preg_replace( '/[^0-9]/', '', (string) $src['mo'] ) : '';
	if ( strlen( $mo ) === 6 ) { $a['mo'] = $mo; }
	$ob = isset( $src['ob'] ) ? sanitize_key( $src['ob'] ) : '';
	if ( in_array( $ob, array( 'old', 'title', 'mod' ), true ) ) { $a['ob'] = $ob; }
	$pp = isset( $src['pp'] ) ? absint( $src['pp'] ) : 0;
	if ( in_array( $pp, array( 50, 100 ), true ) ) { $a['pp'] = $pp; }
	$pg = isset( $src['pg'] ) ? absint( $src['pg'] ) : 0;
	if ( $pg > 1 ) { $a['pg'] = $pg; }
	return $a;
}

function rwp_editor_list( $pt ) {
	global $wpdb;
	$t  = rwp_list_meta( $pt );
	$o  = get_post_type_object( $pt );
	if ( ! $o ) { return; }
	$A  = rwp_list_args_in( wp_unslash( $_GET ) );
	$st = isset( $A['st'] ) ? $A['st'] : '';
	$q  = isset( $A['q'] ) ? $A['q'] : '';
	$pg = isset( $A['pg'] ) ? $A['pg'] : 1;
	$pp = isset( $A['pp'] ) ? $A['pp'] : 20;
	$tx = rwp_list_tax( $pt );
	$u  = function ( $over ) use ( $pt, $A ) {
		$a = array_merge( $A, $over );
		unset( $a['pg'] );
		if ( isset( $over['pg'] ) && $over['pg'] > 1 ) { $a['pg'] = $over['pg']; }
		foreach ( $a as $k => $v ) { if ( $v === '' || $v === null || $v === 0 ) { unset( $a[ $k ] ); } }
		return rwp_url( 'c_' . $pt, $a );
	};
	$all   = array_keys( rwp_statuses() );
	$trash = $st === 'trash';
	$args  = array(
		'post_type'      => $pt,
		'post_status'    => $trash ? 'trash' : ( $st !== '' ? $st : $all ),
		'posts_per_page' => $pp,
		'paged'          => $pg,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( isset( $A['ob'] ) ) {
		if ( $A['ob'] === 'old' )   { $args['order'] = 'ASC'; }
		if ( $A['ob'] === 'title' ) { $args['orderby'] = 'title'; $args['order'] = 'ASC'; }
		if ( $A['ob'] === 'mod' )   { $args['orderby'] = 'modified'; }
	}
	if ( $q !== '' ) { $args['s'] = $q; }
	if ( $tx && isset( $A['tc'] ) ) { $args['tax_query'] = array( array( 'taxonomy' => $tx, 'field' => 'term_id', 'terms' => (int) $A['tc'], 'include_children' => true ) ); }
	if ( isset( $A['mo'] ) ) { $args['year'] = (int) substr( $A['mo'], 0, 4 ); $args['monthnum'] = (int) substr( $A['mo'], 4, 2 ); }
	if ( ! current_user_can( $o->cap->edit_others_posts ) ) { $args['author'] = get_current_user_id(); }
	$wq = new WP_Query( $args );

	echo '<div class="rwp-listbar">';
	if ( current_user_can( $o->cap->create_posts ) ) {
		echo '<a class="rwp-btn rwp-btn--primary" href="' . esc_url( rwp_editor_url( $pt, 'new' ) ) . '"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( $t['add'] ) . '</a>';
	}
	echo '<form class="rwp-search" method="get" action="' . esc_url( rwp_url() ) . '">';
	if ( ! get_option( 'permalink_structure' ) ) { echo '<input type="hidden" name="rw_panel" value="1">'; }
	echo '<input type="hidden" name="s" value="' . esc_attr( 'c_' . $pt ) . '">';
	foreach ( array( 'st', 'tc', 'mo', 'ob', 'pp' ) as $k ) { if ( isset( $A[ $k ] ) ) { echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $A[ $k ] ) . '">'; } }
	echo '<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr( 'بحث في ' . $t['plural'] ) . '"><button class="rwp-btn" type="submit" aria-label="بحث"><span class="dashicons dashicons-search"></span></button></form>';
	echo '</div>';

	/* الحالات وأعدادها، وسلة المهملات */
	$counts = wp_count_posts( $pt, 'readable' );
	echo '<nav class="rwp-tabs">';
	$tab = function ( $key, $label, $n, $cls = '' ) use ( $st, $u ) {
		echo '<a class="' . esc_attr( trim( ( $st === $key ? 'on ' : '' ) . $cls ) ) . '" href="' . esc_url( $u( array( 'st' => $key, 'pg' => 0 ) ) ) . '">' . esc_html( $label ) . ' <small>' . esc_html( number_format_i18n( $n ) ) . '</small></a>';
	};
	$total = 0;
	foreach ( $all as $k ) { $total += isset( $counts->$k ) ? (int) $counts->$k : 0; }
	$tab( '', 'الكل', $total );
	foreach ( rwp_statuses() as $k => $label ) {
		$n = isset( $counts->$k ) ? (int) $counts->$k : 0;
		if ( $n ) { $tab( $k, $label, $n ); }
	}
	$nt = isset( $counts->trash ) ? (int) $counts->trash : 0;
	if ( $nt || $trash ) { $tab( 'trash', 'سلة المهملات', $nt, 'is-trash' ); }
	echo '</nav>';

	/* التصفية والترتيب */
	echo '<form class="rwp-filters" method="get" action="' . esc_url( rwp_url() ) . '">';
	if ( ! get_option( 'permalink_structure' ) ) { echo '<input type="hidden" name="rw_panel" value="1">'; }
	echo '<input type="hidden" name="s" value="' . esc_attr( 'c_' . $pt ) . '">';
	foreach ( array( 'st', 'q' ) as $k ) { if ( isset( $A[ $k ] ) ) { echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $A[ $k ] ) . '">'; } }
	if ( $tx ) {
		$txo = get_taxonomy( $tx );
		echo '<select name="tc" aria-label="' . esc_attr( $txo->labels->name ) . '"><option value="">' . esc_html( 'كل ' . $txo->labels->name ) . '</option>';
		rwp_term_options( $tx, 0, isset( $A['tc'] ) ? (int) $A['tc'] : 0, 0 );
		echo '</select>';
	}
	$months = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT YEAR(post_date) AS y, MONTH(post_date) AS m FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY post_date DESC", $pt ) );
	if ( $months ) {
		echo '<select name="mo" aria-label="الشهر"><option value="">كل التواريخ</option>';
		foreach ( $months as $mm ) {
			$val = sprintf( '%04d%02d', (int) $mm->y, (int) $mm->m );
			echo '<option value="' . esc_attr( $val ) . '"' . selected( isset( $A['mo'] ) ? $A['mo'] : '', $val, false ) . '>' . esc_html( wp_date( 'F Y', mktime( 12, 0, 0, (int) $mm->m, 15, (int) $mm->y ) ) ) . '</option>';
		}
		echo '</select>';
	}
	$obs = array( '' => 'الأحدث أولًا', 'old' => 'الأقدم أولًا', 'title' => 'حسب العنوان', 'mod' => 'آخر تعديل' );
	echo '<select name="ob" aria-label="الترتيب">';
	foreach ( $obs as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( isset( $A['ob'] ) ? $A['ob'] : '', $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select><select name="pp" aria-label="عدد العناصر في الصفحة">';
	foreach ( array( 20, 50, 100 ) as $n ) { echo '<option value="' . (int) $n . '"' . selected( $pp, $n, false ) . '>' . (int) $n . ' في الصفحة</option>'; }
	echo '</select><button class="rwp-btn" type="submit">تطبيق</button>';
	if ( isset( $A['tc'] ) || isset( $A['mo'] ) || isset( $A['ob'] ) || isset( $A['pp'] ) ) { echo '<a class="rwp-btn rwp-btn--ghost" href="' . esc_url( rwp_url( 'c_' . $pt, array_intersect_key( $A, array( 'st' => 1, 'q' => 1 ) ) ) ) . '">إلغاء التصفية</a>'; }
	echo '</form>';

	if ( ! $wq->have_posts() ) {
		echo '<section class="rwp-card rwp-empty"><p>' . esc_html( $trash ? 'سلة المهملات فارغة.' : ( $q !== '' || isset( $A['tc'] ) || isset( $A['mo'] ) ? 'لا نتائج لهذه التصفية.' : 'لا يوجد شيء هنا بعد.' ) ) . '</p></section>';
		return;
	}
	$statuses = rwp_statuses();
	$back     = http_build_query( $A );

	/* إجراءات جماعية */
	echo '<form class="rwp-bulkform" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-rwp-bulk>';
	echo '<input type="hidden" name="action" value="rwp_bulk"><input type="hidden" name="pt" value="' . esc_attr( $pt ) . '"><input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
	wp_nonce_field( 'rwp_bulk_' . $pt, '_rwpnonce', false );
	echo '<div class="rwp-bulk"><label class="rwp-check"><input type="checkbox" data-rwp-all> <span>تحديد الكل</span></label><select name="act" aria-label="إجراء جماعي"><option value="">إجراء على المحدد…</option>';
	if ( $trash ) {
		echo '<option value="restore">استعادة</option><option value="delete">حذف نهائي</option>';
	} else {
		echo '<option value="trash">نقل إلى سلة المهملات</option>';
		if ( current_user_can( $o->cap->publish_posts ) ) { echo '<option value="publish">تعيين: منشور</option>'; }
		echo '<option value="pending">تعيين: بانتظار المراجعة</option><option value="draft">تعيين: مسودة</option>';
	}
	echo '</select><button type="submit" class="rwp-btn" data-rwp-bulkgo>تطبيق</button><span class="rwp-muted" data-rwp-selcount></span></div>';

	$istax = $tx ? get_taxonomy( $tx ) : null;
	echo '<div class="rwp-items">';
	foreach ( $wq->posts as $p ) {
		$thumb = rwp_item_thumb( $p );
		$edit  = ! $trash && current_user_can( 'edit_post', $p->ID );
		$elink = $edit ? rwp_editor_url( $pt, $p->ID ) : ( $trash ? '' : get_permalink( $p ) );
		echo '<article class="rwp-item' . ( $trash ? ' is-trashed' : '' ) . '">';
		echo '<label class="rwp-item__sel"><input type="checkbox" name="ids[]" value="' . (int) $p->ID . '" data-rwp-one aria-label="' . esc_attr( 'تحديد ' . get_the_title( $p ) ) . '"></label>';
		$img = $thumb !== '' ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" referrerpolicy="no-referrer">' : '<span class="dashicons dashicons-' . esc_attr( $t['icon'] ) . '"></span>';
		echo $elink ? '<a class="rwp-item__img" href="' . esc_url( $elink ) . '">' . $img . '</a>' : '<span class="rwp-item__img">' . $img . '</span>'; // phpcs:ignore -- $img مهرَّب أعلاه
		$title = get_the_title( $p ) !== '' ? get_the_title( $p ) : '(بلا عنوان)';
		echo '<div class="rwp-item__body"><h3>' . ( $elink ? '<a href="' . esc_url( $elink ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) );
		if ( ! $trash && $p->post_status !== 'publish' ) { echo ' <span class="rwp-badge rwp-badge--' . esc_attr( $p->post_status ) . '">' . esc_html( isset( $statuses[ $p->post_status ] ) ? $statuses[ $p->post_status ] : $p->post_status ) . '</span>'; }
		if ( $p->post_password !== '' ) { echo ' <span class="rwp-badge">محمي بكلمة مرور</span>'; }
		if ( $pt === 'post' && is_sticky( $p->ID ) ) { echo ' <span class="rwp-badge rwp-badge--sticky">مثبّتة</span>'; }
		echo '</h3><p class="rwp-item__meta"><span>' . esc_html( get_the_date( 'j F Y', $p ) ) . '</span>';
		/* الكاتب: اسم المؤلف المكتوب في العنصر، وإلا حساب ووردبريس */
		$who = '';
		if ( $pt === 'rw_book' ) { $who = (string) get_post_meta( $p->ID, '_rw_author', true ); }
		if ( $pt === 'post' && function_exists( 'rw_art_meta' ) ) { $who = (string) rw_art_meta( $p->ID, 'author' ); }
		echo '<span title="الكاتب"><span class="dashicons dashicons-admin-users"></span>' . esc_html( $who !== '' ? $who : get_the_author_meta( 'display_name', $p->post_author ) ) . '</span>';
		if ( $pt === 'rw_course' ) {
			$ln = count( get_posts( array( 'post_type' => 'rw_lesson', 'post_parent' => $p->ID, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true ) ) );
			echo '<span>' . esc_html( number_format_i18n( $ln ) ) . ' درسًا</span>';
		}
		if ( in_array( $pt, array( 'rw_book', 'rw_video', 'rw_audio' ), true ) && function_exists( 'rw_views' ) ) { echo '<span title="المشاهدات"><span class="dashicons dashicons-visibility"></span>' . esc_html( number_format_i18n( rw_views( $p->ID ) ) ) . '</span>'; }
		if ( in_array( $pt, array( 'rw_video', 'rw_audio' ), true ) && function_exists( 'rw_likes' ) ) { echo '<span title="الإعجابات"><span class="dashicons dashicons-heart"></span>' . esc_html( number_format_i18n( rw_likes( $p->ID ) ) ) . '</span>'; }
		echo '</p>';
		/* التصنيفات (روابط تصفية) والوسوم */
		$chips = '';
		if ( $istax && ! $trash ) {
			$ts = wp_get_post_terms( $p->ID, $tx );
			if ( $ts && ! is_wp_error( $ts ) ) {
				foreach ( array_slice( $ts, 0, 5 ) as $term ) { $chips .= '<a class="rwp-chip" href="' . esc_url( $u( array( 'tc' => (int) $term->term_id, 'pg' => 0 ) ) ) . '" title="' . esc_attr( 'عرض ' . $istax->labels->name . ': ' . $term->name ) . '">' . esc_html( $term->name ) . '</a>'; }
			}
		}
		foreach ( get_object_taxonomies( $pt ) as $otx ) {
			$oo = get_taxonomy( $otx );
			if ( $otx === $tx || ! $oo || $oo->hierarchical || ! $oo->public || $otx === 'post_format' ) { continue; }
			$ts = wp_get_post_terms( $p->ID, $otx, array( 'fields' => 'names' ) );
			if ( $ts && ! is_wp_error( $ts ) ) { foreach ( array_slice( $ts, 0, 5 ) as $nm ) { $chips .= '<span class="rwp-chip rwp-chip--tag">#' . esc_html( $nm ) . '</span>'; } }
		}
		if ( $chips !== '' ) { echo '<p class="rwp-item__chips">' . $chips . '</p>'; } // phpcs:ignore -- مهرَّب أعلاه
		echo '</div><div class="rwp-item__act">';
		if ( $trash ) {
			if ( current_user_can( 'delete_post', $p->ID ) ) {
				echo '<a class="rwp-btn" href="' . esc_url( rwp_act_url( 'restore', $p->ID, $pt, $A ) ) . '">استعادة</a>';
				echo '<a class="rwp-btn rwp-btn--danger" href="' . esc_url( rwp_act_url( 'delete', $p->ID, $pt, $A ) ) . '" data-rwp-confirm="' . esc_attr( 'حذف «' . $title . '» نهائيًا؟ لا يمكن التراجع.' ) . '">حذف نهائي</a>';
			}
		} else {
			if ( $edit ) { echo '<a class="rwp-btn" href="' . esc_url( $elink ) . '">' . ( $pt === 'rw_course' ? 'إدارة التعليم' : 'تعديل' ) . '</a>'; }
			echo '<a class="rwp-btn rwp-btn--ghost" href="' . esc_url( $p->post_status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '" target="_blank" rel="noopener">' . ( $p->post_status === 'publish' ? 'عرض' : 'معاينة' ) . '</a>';
			if ( current_user_can( 'delete_post', $p->ID ) ) { echo '<a class="rwp-btn rwp-btn--danger" href="' . esc_url( rwp_trash_url( $p->ID, 'c_' . $pt ) ) . '" data-rwp-confirm="' . esc_attr( 'نقل «' . $title . '» إلى سلة المهملات؟' ) . '">حذف</a>'; }
		}
		echo '</div></article>';
	}
	echo '</div></form>';
	if ( $wq->max_num_pages > 1 ) {
		echo '<nav class="rwp-pages">';
		for ( $i = 1; $i <= $wq->max_num_pages; $i++ ) {
			echo $i === $pg ? '<span class="on">' . (int) $i . '</span>' : '<a href="' . esc_url( $u( array( 'pg' => $i ) ) ) . '">' . (int) $i . '</a>'; // phpcs:ignore
		}
		echo '</nav>';
	}
}
function rwp_term_options( $tax, $parent, $sel, $depth ) {
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'parent' => $parent, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) || ! $terms || $depth > 30 ) { return; }
	foreach ( $terms as $term ) {
		echo '<option value="' . (int) $term->term_id . '"' . selected( $sel, (int) $term->term_id, false ) . '>' . esc_html( str_repeat( '— ', $depth ) . $term->name ) . '</option>';
		rwp_term_options( $tax, (int) $term->term_id, $sel, $depth + 1 );
	}
}

/** آخر ما عُدِّل (في «نظرة عامة») */
function rwp_editor_recent() {
	$types = array();
	foreach ( rwp_list_types() as $pt ) { $o = get_post_type_object( $pt ); if ( $o && current_user_can( $o->cap->edit_posts ) ) { $types[] = $pt; } }
	if ( ! $types ) { return; }
	$args = array( 'post_type' => $types, 'post_status' => array_keys( rwp_statuses() ), 'posts_per_page' => 8, 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true );
	if ( ! current_user_can( 'edit_others_posts' ) ) { $args['author'] = get_current_user_id(); }
	$ps = get_posts( $args );
	if ( ! $ps ) { return; }
	$st = rwp_statuses();
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>آخر ما عُدِّل</h2></header><ul class="rwp-linklist">';
	foreach ( $ps as $p ) {
		if ( ! current_user_can( 'edit_post', $p->ID ) ) { continue; }
		$m = rwp_list_meta( $p->post_type );
		echo '<li><a href="' . esc_url( rwp_editor_url( $p->post_type, $p->ID ) ) . '"><span><small class="rwp-type">' . esc_html( $m['single'] ) . '</small> ' . esc_html( get_the_title( $p ) !== '' ? get_the_title( $p ) : '(بلا عنوان)' ) . ( $p->post_status !== 'publish' ? ' <small class="rwp-badge">' . esc_html( isset( $st[ $p->post_status ] ) ? $st[ $p->post_status ] : $p->post_status ) . '</small>' : '' ) . '</span><span class="rwp-muted">' . esc_html( human_time_diff( (int) get_post_timestamp( $p, 'modified' ), time() ) ) . '</span></a></li>';
	}
	echo '</ul></section>';
}

/* ---------- الحقول ---------- */
function rwp_url_field( $name, $value, $label, $placeholder, $pick = 'اختيار ملف', $type = '' ) {
	echo '<div class="rwp-field"><label class="rwp-label">' . esc_html( $label ) . '</label><div class="rwp-urlpick">';
	echo '<input type="url" dir="ltr" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
	echo '<button type="button" class="rwp-btn rwp-btn--ghost" data-rwp-pickurl' . ( $type ? ' data-type="' . esc_attr( $type ) . '"' : '' ) . '>' . esc_html( $pick ) . '</button></div></div>';
}
/** صف إصدار واحد من الكتاب: الفئة، عدد الصفحات (مع جلبه من الملف)، الملف، الغلاف (صورة أو PDF كما في المحرر القديم) */
function rwp_file_row( $i, $f ) {
	$n = function ( $k ) use ( $i ) { return 'rwp_files[' . $i . '][' . $k . ']'; };
	$v = function ( $k ) use ( $f ) { return isset( $f[ $k ] ) ? (string) $f[ $k ] : ''; };
	echo '<div class="rwp-row" data-rwp-row>';
	echo '<div class="rwp-row__head"><b class="rwp-row__n"></b><span class="rwp-row__t">الإصدار</span><span class="rwp-gap"></span>';
	echo '<button type="button" class="rwp-icon" data-rwp-up title="تقديم"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
	echo '<button type="button" class="rwp-icon" data-rwp-down title="تأخير"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
	echo '<button type="button" class="rwp-icon rwp-icon--danger" data-rwp-del title="حذف الإصدار"><span class="dashicons dashicons-trash"></span></button></div>';
	echo '<div class="rwp-row__grid">';
	echo '<div class="rwp-field"><label class="rwp-label">الفئة</label><input type="text" name="' . esc_attr( $n( 'age' ) ) . '" value="' . esc_attr( $v( 'age' ) ) . '" placeholder="مثال: من 6 إلى 9 سنوات"></div>';
	echo '<div class="rwp-field"><label class="rwp-label">عدد الصفحات</label><div class="rwp-urlpick"><input type="number" min="0" name="' . esc_attr( $n( 'pages' ) ) . '" value="' . esc_attr( $v( 'pages' ) !== '0' ? $v( 'pages' ) : '' ) . '" data-rwp-pages>';
	echo '<button type="button" class="rwp-btn rwp-btn--ghost" data-rwp-pgfetch title="يقرأ عدد الصفحات من ملف PDF">جلب من الملف</button></div></div>';
	echo '<div class="rwp-span2">';
	rwp_url_field( $n( 'url' ), $v( 'url' ), 'ملف الكتاب', 'رابط PDF أو Google Drive أو ملف من مكتبة الوسائط', 'اختيار ملف' );
	echo '</div>';
	echo '<div class="rwp-span2 rwp-cover" data-rwp-cover>';
	rwp_url_field( $n( 'cover' ), $v( 'cover' ), 'الغلاف', 'رابط صورة الغلاف أو ملف PDF', 'اختيار صورة أو PDF', 'image application/pdf' );
	echo '<img class="rwp-cover__img" alt="" hidden referrerpolicy="no-referrer"><span class="rwp-cover__doc" hidden><span class="dashicons dashicons-media-document"></span>PDF</span></div>';
	echo '</div></div>';
}

/* ---------- المحرر ---------- */
function rwp_editor_form( $pt, $id ) {
	$t = rwp_editor_types()[ $pt ];
	$o = get_post_type_object( $pt );
	$p = $id ? get_post( $id ) : null;
	if ( $id && ( ! $p || $p->post_type !== $pt ) ) { echo '<section class="rwp-card"><p>العنصر غير موجود.</p></section>'; return; }
	if ( $p && $p->post_status !== 'auto-draft' && ! isset( rwp_statuses()[ $p->post_status ] ) ) {
		echo '<section class="rwp-card"><p>' . esc_html( $p->post_status === 'trash' ? 'هذا العنصر في سلة المهملات. استعده أولًا ثم حرّره.' : 'حالة هذا العنصر غير مدعومة في هذا المحرر.' ) . '</p>';
		if ( $p->post_status === 'trash' && current_user_can( 'delete_post', $id ) ) { echo '<p><a class="rwp-btn rwp-btn--primary" href="' . esc_url( rwp_act_url( 'restore', $id, $pt, array(), true ) ) . '">استعادة وتحرير</a></p>'; }
		echo '</section>';
		return;
	}
	if ( $p ? ! current_user_can( 'edit_post', $id ) : ! current_user_can( $o->cap->create_posts ) ) { echo '<section class="rwp-card"><p>لا تملك صلاحية تحرير هذا العنصر.</p></section>'; return; }
	/* قفل التحرير كما في ووردبريس: تنبيه إن كان غيرك يحرره الآن (مع خيار تولّي التحرير)، ويُجدَّد القفل دوريًا من المتصفح */
	if ( $p ) {
		require_once ABSPATH . 'wp-admin/includes/post.php';
		$lock = wp_check_post_lock( $p->ID );
		if ( $lock ) {
			$lu = get_userdata( $lock );
			echo '<div class="rwp-flash rwp-flash--error rwp-lock" role="alert" data-rwp-locked><span>' . esc_html( ( $lu ? $lu->display_name : 'مستخدم آخر' ) . ' يحرر هذا العنصر الآن؛ إن حفظت فقد تُستبدل تعديلاته.' ) . '</span> <button type="button" class="rwp-btn" data-rwp-takeover>تولّي التحرير</button></div>';
		} else {
			wp_set_post_lock( $p->ID );
		}
	}
	$kind   = $t['kind'];
	$noun   = $kind === 'article' ? 'المقالة' : ( $kind === 'book' ? 'الكتاب' : ( $kind === 'video' ? 'الفيديو' : 'الصوتي' ) );
	$meta   = function ( $k ) use ( $id ) { return $id ? (string) get_post_meta( $id, $k, true ) : ''; };
	$status = $p ? $p->post_status : 'draft';
	$canpub = current_user_can( $o->cap->publish_posts );
	$ret    = rwp_url( 'c_' . $pt );

	echo '<div class="rwp-crumbs"><a href="' . esc_url( $ret ) . '"><span class="dashicons dashicons-arrow-right-alt2"></span> ' . esc_html( $t['plural'] ) . '</a>';
	echo '<b>' . esc_html( $p ? 'تعديل ' . $noun : $t['add'] ) . '</b></div>';
	echo '<div class="rwp-flash rwp-flash--error" role="alert" data-rwp-lockmsg hidden></div>';

	echo '<form class="rwp-editor" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-rwp-editor data-kind="' . esc_attr( $kind ) . '">';
	echo '<input type="hidden" name="action" value="rwp_item_save"><input type="hidden" name="pt" value="' . esc_attr( $pt ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
	wp_nonce_field( 'rwp_item_' . $pt . '_' . (int) $id, '_rwpnonce' );
	echo '<div class="rwp-editor__main">';

	/* العنوان والرابط */
	echo '<section class="rwp-card"><div class="rwp-field"><input class="rwp-title" type="text" name="title" value="' . esc_attr( $p ? $p->post_title : '' ) . '" placeholder="' . esc_attr( 'عنوان ' . $noun ) . '" required></div>';
	if ( $p && $p->post_status !== 'auto-draft' ) {
		$link = get_permalink( $p );
		echo '<div class="rwp-field rwp-slug"><label class="rwp-label">الرابط</label><div class="rwp-urlpick"><span class="rwp-slug__base" dir="ltr">' . esc_html( preg_replace( '#[^/]+/?$#', '', (string) $link ) ) . '</span><input type="text" dir="ltr" name="slug" value="' . esc_attr( urldecode( $p->post_name ) ) . '"></div></div>';
	}
	echo '</section>';

	/* حقول القسم */
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>' . esc_html( 'بيانات ' . $noun ) . '</h2></header><div class="rwp-grid">';
	if ( $kind === 'article' ) {
		$av = $id && function_exists( 'rw_art_meta' ) ? rw_art_meta( $id, 'author' ) : $meta( '_rw_author' );
		$sv = $id && function_exists( 'rw_art_meta' ) ? rw_art_meta( $id, 'source' ) : $meta( '_rw_source' );
		echo '<div class="rwp-field"><label class="rwp-label">كاتب المقالة</label><input type="text" name="author_name" value="' . esc_attr( $av ) . '" placeholder="اختياري"></div>';
		echo '<div class="rwp-field"><label class="rwp-label">المصدر</label><input type="text" name="source" value="' . esc_attr( $sv ) . '" placeholder="اختياري"></div>';
	} elseif ( $kind === 'book' ) {
		echo '<div class="rwp-field"><label class="rwp-label">المؤلف</label><input type="text" name="author_name" value="' . esc_attr( $meta( '_rw_author' ) ) . '"></div>';
		echo '<div class="rwp-field"><label class="rwp-label">عدد الصفحات</label><input type="number" min="0" name="pages" value="' . esc_attr( (int) $meta( '_rw_pages' ) ? (int) $meta( '_rw_pages' ) : '' ) . '"></div>';
	} else {
		$audio = $kind === 'audio';
		echo '<div class="rwp-span2">';
		rwp_url_field( 'media_url', $meta( '_rw_media_url' ), $audio ? 'رابط الصوت' : 'رابط الفيديو', $audio ? 'رابط ساوند كلاود أو Google Drive أو ملف mp3' : 'رابط يوتيوب أو فيميو أو Google Drive أو ملف mp4', 'اختيار ملف', $audio ? 'audio' : 'video' );
		echo '</div>';
		echo '<div class="rwp-span2 rwp-cover" data-rwp-cover data-rwp-auto="media_url">';
		rwp_url_field( 'media_cover', $meta( '_rw_media_cover' ), 'رابط الغلاف (اختياري)', 'يؤخذ تلقائيًا من رابط Drive إن وُجد', 'اختيار صورة', 'image' );
		echo '<img class="rwp-cover__img" alt="" hidden referrerpolicy="no-referrer"><p class="rwp-desc">غلاف البطاقة: هذا الرابط إن وُجد، ثم الصورة البارزة، ثم صورة الملف نفسه من Google Drive.</p></div>';
		$secs = $id ? (int) get_post_meta( $id, '_rw_media_secs', true ) : 0;
		echo '<div class="rwp-field"><label class="rwp-label">' . ( $audio ? 'مدة الصوت' : 'مدة الفيديو' ) . ' (اختياري)</label><input type="text" name="media_duration" value="' . esc_attr( $meta( '_rw_media_duration' ) ) . '" placeholder="' . esc_attr( $secs && function_exists( 'rw_format_duration' ) ? 'تلقائيًا: ' . rw_format_duration( $secs ) : 'مثال: 12:30 — أو اتركه لجلبه من Google Drive' ) . '"></div>';
	}
	echo '</div></section>';

	if ( $kind === 'book' ) {
		$files = $id && function_exists( 'rw_files_stored' ) ? rw_files_stored( $id ) : array();
		if ( ! $files ) { $files = array( array() ); }
		echo '<section class="rwp-card"><header class="rwp-card__head"><h2>الإصدارات</h2><p>لكل إصدار فئته وعدد صفحاته وملفه وغلافه، ويمكن إضافة أكثر من إصدار. رتّبها بالأسهم.</p></header>';
		echo '<div class="rwp-rows" data-rwp-rows>';
		foreach ( array_values( $files ) as $i => $f ) { rwp_file_row( $i, $f ); }
		echo '</div><template data-rwp-tpl>';
		rwp_file_row( '__i__', array() );
		echo '</template><button type="button" class="rwp-btn" data-rwp-add><span class="dashicons dashicons-plus-alt2"></span> إضافة إصدار</button></section>';
	}

	/* النص والوصف القصير */
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>' . esc_html( $t['body'] ) . '</h2></header>';
	wp_editor( $p ? $p->post_content : '', 'rwpcontent', array( 'wpautop' => ! has_blocks( $p ? $p->post_content : '' ), 'textarea_name' => 'content', 'textarea_rows' => $kind === 'article' ? 18 : 8, 'media_buttons' => current_user_can( 'upload_files' ), 'editor_height' => $kind === 'article' ? 420 : 220 ) );
	echo '</section>';
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>الوصف القصير</h2><p>يظهر في البطاقات ونتائج البحث ومعاينة المشاركة.</p></header><div class="rwp-field"><textarea name="excerpt" rows="3">' . esc_textarea( $p ? $p->post_excerpt : '' ) . '</textarea></div></section>';
	echo '</div>';

	/* العمود الجانبي */
	echo '<aside class="rwp-editor__side">';
	echo '<section class="rwp-card rwp-publish"><header class="rwp-card__head"><h2>النشر</h2></header>';
	/* الحالة (الخاص صار في «الظهور» كما في ووردبريس) */
	$shown = $status === 'auto-draft' ? 'draft' : ( $status === 'private' ? 'publish' : $status );
	echo '<div class="rwp-field"><label class="rwp-label">الحالة</label><select name="status">';
	foreach ( rwp_statuses() as $k => $label ) {
		if ( $k === 'private' ) { continue; }
		if ( $k === 'future' && $status !== 'future' ) { continue; }
		if ( in_array( $k, array( 'publish', 'future' ), true ) && ! $canpub && $status !== $k && ! ( $k === 'publish' && $status === 'private' ) ) { continue; }
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $shown, $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></div>';
	/* الظهور: عام / خاص / بكلمة مرور (لمن يملك النشر، كما في ووردبريس) */
	$vis = $status === 'private' ? 'private' : ( $p && $p->post_password !== '' ? 'password' : 'public' );
	if ( $canpub ) {
		echo '<div class="rwp-field"><label class="rwp-label">الظهور</label><select name="vis" data-rwp-vis>';
		foreach ( array( 'public' => 'عام', 'private' => 'خاص (للمشرفين فقط)', 'password' => 'محمي بكلمة مرور' ) as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $vis, $k, false ) . '>' . esc_html( $l ) . '</option>'; }
		echo '</select><input type="text" name="post_pw" value="' . esc_attr( $p ? $p->post_password : '' ) . '" maxlength="255" autocomplete="off" placeholder="كلمة المرور" data-rwp-pw' . ( $vis === 'password' ? '' : ' hidden' ) . '></div>';
	} elseif ( $vis !== 'public' ) {
		echo '<p class="rwp-desc">الظهور: ' . esc_html( $vis === 'private' ? 'خاص' : 'محمي بكلمة مرور' ) . ' (يغيّره من يملك النشر).</p>';
	}
	$date = $p && $p->post_status !== 'auto-draft' && $p->post_date_gmt !== '0000-00-00 00:00:00' ? mysql2date( 'Y-m-d\TH:i', $p->post_date ) : '';
	echo '<div class="rwp-field"><label class="rwp-label">تاريخ النشر</label><input type="datetime-local" name="date" value="' . esc_attr( $date ) . '"><input type="hidden" name="date_orig" value="' . esc_attr( $date ) . '"><p class="rwp-desc">فارغ = الآن. تاريخ لاحق يجعله مجدولًا.</p></div>';
	/* صاحب العنصر (حساب ووردبريس): لمن يحرر عناصر غيره */
	if ( current_user_can( $o->cap->edit_others_posts ) && post_type_supports( $pt, 'author' ) ) {
		$cur_author = $p ? (int) $p->post_author : get_current_user_id();
		$dd = wp_dropdown_users( array( 'capability' => array( $o->cap->edit_posts ), 'name' => 'author', 'selected' => $cur_author, 'include_selected' => true, 'echo' => 0, 'show' => 'display_name_with_login' ) );
		echo '<div class="rwp-field rwp-author"><label class="rwp-label" for="author">صاحب العنصر (الحساب)</label>' . $dd . '</div>'; // phpcs:ignore -- مخرجات ووردبريس
	}
	if ( $pt === 'post' && current_user_can( 'edit_others_posts' ) && $canpub ) {
		echo '<label class="rwp-check"><input type="hidden" name="sticky_on" value="1"><input type="checkbox" name="sticky" value="1"' . checked( $p && is_sticky( $id ), true, false ) . '> <span>تثبيت في أعلى المقالات</span></label>';
	}
	echo '<div class="rwp-publish__btns"><button type="submit" class="rwp-btn rwp-btn--primary" name="go" value="save">' . ( $p && in_array( $status, array( 'publish', 'private' ), true ) ? 'تحديث' : 'حفظ' ) . '</button>';
	if ( ! $p || ! in_array( $status, array( 'publish', 'private', 'future' ), true ) ) { echo '<button type="submit" class="rwp-btn rwp-btn--gold" name="go" value="publish">' . ( $canpub ? 'نشر' : 'إرسال للمراجعة' ) . '</button>'; }
	echo '</div>';
	if ( $p ) {
		echo '<p class="rwp-publish__links"><a href="' . esc_url( $status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span> ' . ( $status === 'publish' ? 'عرض في الموقع' : 'معاينة' ) . '</a>';
		if ( post_type_supports( $pt, 'revisions' ) && wp_revisions_enabled( $p ) ) {
			$revs = wp_get_post_revisions( $id, array( 'fields' => 'ids', 'posts_per_page' => -1 ) );
			if ( $revs ) {
				$last = (int) reset( $revs );
				echo '<a href="' . esc_url( rwp_go( admin_url( 'revision.php?revision=' . $last ), 'c_' . $pt ) ) . '"><span class="dashicons dashicons-backup"></span> المراجعات (' . esc_html( number_format_i18n( count( $revs ) ) ) . ')</a>';
			}
		}
		if ( current_user_can( 'delete_post', $id ) ) { echo '<a class="rwp-danger" href="' . esc_url( rwp_trash_url( $id, 'c_' . $pt ) ) . '" data-rwp-confirm="نقل هذا العنصر إلى سلة المهملات؟"><span class="dashicons dashicons-trash"></span> نقل إلى المهملات</a>'; }
		echo '</p>';
		echo '<p class="rwp-desc">آخر تعديل: ' . esc_html( get_the_modified_date( 'j F Y، H:i', $p ) ) . '</p>';
	}
	echo '</section>';

	/* المقالة: تحويل إلى كتاب (الطريقة نفسها في محرر ووردبريس القديم: نسخ أو تحويل، عبر REST rewaq/v1/post-to-book) */
	if ( $kind === 'article' && $p && $p->post_status !== 'auto-draft' && function_exists( 'rw_bi_editor_data' )
		&& current_user_can( 'edit_post', $id ) && current_user_can( 'edit_posts' ) && ( current_user_can( 'publish_posts' ) || current_user_can( 'manage_options' ) ) ) {
		$bi = rw_bi_editor_data( $p );
		echo '<section class="rwp-card rwp-tobook" data-rwp-tobook><header class="rwp-card__head"><h2>تحويل إلى كتاب</h2></header>';
		echo '<p class="rwp-desc" data-rwp-tobook-ex' . ( $bi['existing'] ? '' : ' hidden' ) . '>يوجد كتاب منسوخ من هذه المقالة: <a href="' . esc_url( $bi['existing'] ? rwp_editor_url( 'rw_book', (int) $bi['existing']['id'] ) : '#' ) . '">فتح الكتاب</a></p>';
		echo '<p class="rwp-desc">' . esc_html( (int) $bi['files'] > 0 ? 'عُثر في المقالة على ' . (int) $bi['files'] . ' ملف كتاب (PDF أو Drive) وسيصير كل ملف إصدارًا.' : 'لم يُعثر على ملف كتاب في المقالة؛ يمكنك إضافة الإصدارات بعد التحويل.' ) . '</p>';
		echo '<div class="rwp-radios rwp-radios--col"><label><input type="radio" name="tobook_mode" value="copy" checked> نسخ: تبقى المقالة وينشأ كتاب جديد</label><label><input type="radio" name="tobook_mode" value="move"> تحويل: تتحول المقالة نفسها إلى كتاب</label></div>';
		echo '<p class="rwp-desc" data-rwp-tobook-err hidden></p><button type="button" class="rwp-btn rwp-btn--primary" data-rwp-tobook-go>تحويل إلى كتاب</button>';
		echo '<p class="rwp-desc">يُحفظ ما عدّلته في المقالة أولًا.</p></section>';
	}

	/* الصورة البارزة */
	$tid  = $p ? (int) get_post_thumbnail_id( $p ) : 0;
	$turl = $tid ? (string) wp_get_attachment_image_url( $tid, 'medium' ) : '';
	echo '<section class="rwp-card"><header class="rwp-card__head"><h2>' . esc_html( $kind === 'book' ? 'صورة غلاف الصفحة' : 'الصورة البارزة' ) . '</h2>' . ( $kind === 'book' ? '<p>إن تُركت فارغة يُستعمل أول غلاف إصدار من نوع صورة.</p>' : '' ) . '</header>';
	echo '<div class="rwp-media" data-rwp-media data-store="id"><input type="hidden" name="thumb" value="' . (int) $tid . '"><img src="' . esc_url( $turl ) . '" alt=""' . ( $turl ? '' : ' hidden' ) . '>';
	echo '<button type="button" class="rwp-btn" data-rwp-pick>اختيار صورة</button> <button type="button" class="rwp-btn rwp-btn--ghost" data-rwp-remove' . ( $turl ? '' : ' hidden' ) . '>إزالة</button></div></section>';

	/* التصنيفات (مع إضافة تصنيف جديد لمن يملك إنشاءه) */
	foreach ( $t['tax'] as $txn ) {
		$tax = get_taxonomy( $txn );
		if ( ! $tax || ! current_user_can( $tax->cap->assign_terms ) ) { continue; }
		if ( $tax->hierarchical ) {
			$sel = $p ? wp_get_post_terms( $id, $txn, array( 'fields' => 'ids' ) ) : array();
			$sel = is_wp_error( $sel ) ? array() : array_map( 'intval', $sel );
			echo '<section class="rwp-card"><header class="rwp-card__head"><h2>' . esc_html( $tax->labels->name ) . '</h2></header><div class="rwp-cats" data-rwp-cats="' . esc_attr( $txn ) . '">';
			$has = get_terms( array( 'taxonomy' => $txn, 'hide_empty' => false, 'number' => 1, 'fields' => 'ids' ) );
			if ( ! $has || is_wp_error( $has ) ) { echo '<p class="rwp-desc" data-rwp-noterms>لا توجد تصنيفات بعد.</p>'; }
			rwp_term_tree( $txn, 0, $sel, 0 );
			echo '</div>';
			if ( current_user_can( $tax->cap->edit_terms ) ) {
				echo '<details class="rwp-addterm"><summary>+ إضافة تصنيف جديد</summary><div class="rwp-addterm__in" data-rwp-addterm="' . esc_attr( $txn ) . '"><input type="text" maxlength="200" placeholder="اسم التصنيف" data-rwp-tname><select data-rwp-tparent aria-label="التصنيف الأب"><option value="0">— بلا أب —</option>';
				rwp_term_options( $txn, 0, 0, 0 );
				echo '</select><button type="button" class="rwp-btn" data-rwp-tadd>إضافة</button><span class="rwp-desc" data-rwp-tmsg></span></div></details>';
			}
			echo '</section>';
		} else {
			$tags = $p ? wp_get_post_terms( $id, $txn, array( 'fields' => 'names' ) ) : array();
			echo '<section class="rwp-card"><header class="rwp-card__head"><h2>' . esc_html( $tax->labels->name ) . '</h2></header><div class="rwp-field"><input type="text" name="terms_flat[' . esc_attr( $txn ) . ']" value="' . esc_attr( is_wp_error( $tags ) ? '' : implode( '، ', $tags ) ) . '" placeholder="افصل بينها بفاصلة"></div></section>';
		}
	}
	echo '</aside></form>';
}

function rwp_term_tree( $tax, $parent, $sel, $depth ) {
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'parent' => $parent, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) || ! $terms || $depth > 30 ) { return; }
	foreach ( $terms as $term ) {
		echo '<label class="rwp-check" style="padding-inline-start:' . (int) ( $depth * 18 ) . 'px" data-term="' . (int) $term->term_id . '"><input type="checkbox" name="terms[' . esc_attr( $tax ) . '][]" value="' . (int) $term->term_id . '"' . checked( in_array( (int) $term->term_id, $sel, true ), true, false ) . '> <span>' . esc_html( $term->name ) . '</span></label>';
		rwp_term_tree( $tax, (int) $term->term_id, $sel, $depth + 1 );
	}
}

/* ---------- الحفظ ---------- */
add_action( 'admin_post_rwp_item_save', function () {
	$types = rwp_editor_types();
	$pt    = isset( $_POST['pt'] ) ? sanitize_key( wp_unslash( $_POST['pt'] ) ) : '';
	$id    = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! isset( $types[ $pt ] ) || ! rwp_can() ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'rwp_item_' . $pt . '_' . $id, '_rwpnonce' );
	if ( $id && get_post_status( $id ) && get_post_status( $id ) !== 'auto-draft' && ! isset( rwp_statuses()[ get_post_status( $id ) ] ) ) { wp_die( 'هذا العنصر في سلة المهملات أو بحالة غير مدعومة هنا.', '', array( 'response' => 409 ) ); }
	$o = get_post_type_object( $pt );
	$p = null;
	if ( $id ) {
		$p = get_post( $id );
		if ( ! $p || $p->post_type !== $pt || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'لا تملك صلاحية تحرير هذا العنصر.', '', array( 'response' => 403 ) ); }
	} elseif ( ! current_user_can( $o->cap->create_posts ) ) {
		wp_die( 'لا تملك صلاحية الإضافة هنا.', '', array( 'response' => 403 ) );
	}
	$in   = function ( $k ) { return isset( $_POST[ $k ] ) && ! is_array( $_POST[ $k ] ) ? (string) wp_unslash( $_POST[ $k ] ) : ''; };
	$kind = $types[ $pt ]['kind'];
	$note = '';

	/* الحالة: من لا يملك النشر يرسل للمراجعة */
	$status = $in( 'status' );
	if ( ! isset( rwp_statuses()[ $status ] ) ) { $status = 'draft'; }
	if ( $in( 'go' ) === 'publish' ) { $status = 'publish'; }
	$canpub = current_user_can( $o->cap->publish_posts );
	/* الظهور: لمن يملك النشر فقط (كما في ووردبريس)؛ لغيره يبقى كما هو */
	$pw = null;
	if ( $canpub && isset( $_POST['vis'] ) ) {
		$vis = sanitize_key( $in( 'vis' ) );
		if ( $vis === 'private' ) {
			if ( in_array( $status, array( 'publish', 'future' ), true ) ) { $status = 'private'; }
			$pw = '';
		} elseif ( $vis === 'password' ) {
			$pw = trim( (string) $in( 'post_pw' ) );
			if ( $pw === '' ) { $note = ' لم تُكتب كلمة مرور فبقي العنصر عامًّا.'; }
			$pw = mb_substr( $pw, 0, 255 );
		} else {
			$pw = '';
		}
	} elseif ( $p && $p->post_status === 'private' && $status === 'publish' ) {
		$status = 'private'; /* من لا يملك النشر لا يغيّر خصوصية وضعها المدير */
	}
	if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! $canpub ) {
		$keep = $id && get_post_status( $id ) === $status; /* حالة وضعها المدير: لا يغيّرها الكاتب بالحفظ */
		if ( ! $keep ) { $status = 'pending'; }
	}
	if ( $status === 'future' ) { $status = 'publish'; } /* ووردبريس يجعله «مجدولًا» تلقائيًا إن كان التاريخ لاحقًا */

	$arr = array(
		'post_type'    => $pt,
		'post_title'   => wp_slash( $in( 'title' ) ), /* يمرّ بـ kses (title_save_pre) لمن لا يملك unfiltered_html */
		'post_content' => wp_slash( $in( 'content' ) ), /* يمرّ بـ kses لمن لا يملك unfiltered_html */
		'post_excerpt' => wp_slash( $in( 'excerpt' ) ),
		'post_status'  => $status,
	);
	if ( $pw !== null ) { $arr['post_password'] = wp_slash( $pw ); }
	if ( $id ) { $arr['ID'] = $id; }
	/* صاحب العنصر: لمن يحرر عناصر غيره، ولحساب يملك تحرير هذا النوع */
	if ( isset( $_POST['author'] ) && current_user_can( $o->cap->edit_others_posts ) && post_type_supports( $pt, 'author' ) ) {
		$au = absint( $_POST['author'] );
		if ( $au && get_userdata( $au ) && user_can( $au, $o->cap->edit_posts ) ) { $arr['post_author'] = $au; }
	}
	$slug = sanitize_title( $in( 'slug' ) );
	if ( $slug !== '' ) { $arr['post_name'] = $slug; }
	$d = $in( 'date' );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $d ) && $d !== $in( 'date_orig' ) ) { /* التاريخ يُغيَّر فقط إن عدّله المستخدم */
		$local = str_replace( 'T', ' ', $d ) . ':00';
		$arr['post_date']     = $local;
		$arr['post_date_gmt'] = get_gmt_from_date( $local );
		$arr['edit_date']     = true;
	}
	$r = $id ? wp_update_post( $arr, true ) : wp_insert_post( $arr, true );
	if ( is_wp_error( $r ) || ! $r ) {
		if ( ! empty( $_SERVER['HTTP_X_RWP_FETCH'] ) ) { wp_send_json_error( array( 'message' => 'تعذّر الحفظ: ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'خطأ غير معروف' ) ), 409 ); } /* حفظ «تحويل إلى كتاب» */
		rwp_flash( array( 'error', 'تعذّر الحفظ: ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'خطأ غير معروف' ) ) );
		wp_safe_redirect( rwp_editor_url( $pt, $id ? $id : 'new' ) );
		exit;
	}
	$id = (int) $r;

	/* التثبيت (المقالات) */
	if ( $pt === 'post' && ! empty( $_POST['sticky_on'] ) && current_user_can( 'edit_others_posts' ) && $canpub ) {
		if ( ! empty( $_POST['sticky'] ) ) { stick_post( $id ); } else { unstick_post( $id ); }
	}

	/* الصورة البارزة */
	$tid = absint( $in( 'thumb' ) );
	if ( $tid && wp_attachment_is_image( $tid ) ) { set_post_thumbnail( $id, $tid ); } elseif ( ! $tid ) { delete_post_thumbnail( $id ); }

	/* التصنيفات: بصلاحية الإسناد، والمسجّلة لهذا النوع فقط */
	$hier = isset( $_POST['terms'] ) && is_array( $_POST['terms'] ) ? wp_unslash( $_POST['terms'] ) : array();
	$flat = isset( $_POST['terms_flat'] ) && is_array( $_POST['terms_flat'] ) ? wp_unslash( $_POST['terms_flat'] ) : array();
	foreach ( $types[ $pt ]['tax'] as $txn ) {
		$tax = get_taxonomy( $txn );
		if ( ! $tax || ! current_user_can( $tax->cap->assign_terms ) || ! is_object_in_taxonomy( $pt, $txn ) ) { continue; }
		if ( $tax->hierarchical ) {
			$ids = isset( $hier[ $txn ] ) && is_array( $hier[ $txn ] ) ? array_filter( array_map( 'absint', $hier[ $txn ] ) ) : array();
			$ids = array_values( array_filter( $ids, function ( $c ) use ( $txn ) { return (bool) term_exists( (int) $c, $txn ); } ) );
			if ( $txn === 'category' && $pt === 'post' ) { wp_set_post_categories( $id, $ids ); } else { wp_set_post_terms( $id, $ids, $txn ); } /* المقالة بلا تصنيف تأخذ الافتراضي */
		} else {
			$names = array_filter( array_map( 'trim', preg_split( '/[,،]/u', sanitize_text_field( isset( $flat[ $txn ] ) && ! is_array( $flat[ $txn ] ) ? (string) $flat[ $txn ] : '' ) ) ) );
			wp_set_post_terms( $id, array_values( $names ), $txn );
		}
	}

	/* حقول القسم: نفس المفاتيح والمنظّفات التي يستعملها القالب */
	if ( $kind === 'article' ) {
		update_post_meta( $id, '_rw_author', sanitize_text_field( $in( 'author_name' ) ) );
		update_post_meta( $id, '_rw_source', sanitize_text_field( $in( 'source' ) ) );
	} elseif ( $kind === 'book' ) {
		$raw = isset( $_POST['rwp_files'] ) && is_array( $_POST['rwp_files'] ) ? wp_unslash( $_POST['rwp_files'] ) : array();
		update_post_meta( $id, '_rw_files', wp_slash( function_exists( 'rw_sanitize_files' ) ? rw_sanitize_files( array_values( $raw ) ) : array() ) );
		update_post_meta( $id, '_rw_pages', absint( $in( 'pages' ) ) );
		update_post_meta( $id, '_rw_author', sanitize_text_field( $in( 'author_name' ) ) );
	} else {
		$old = (string) get_post_meta( $id, '_rw_media_url', true );
		$new = esc_url_raw( trim( $in( 'media_url' ) ) );
		update_post_meta( $id, '_rw_media_url', $new );
		if ( $new !== $old ) { delete_post_meta( $id, '_rw_media_secs' ); delete_transient( 'rw_dur_try_' . $id ); }
		update_post_meta( $id, '_rw_media_duration', sanitize_text_field( $in( 'media_duration' ) ) );
		update_post_meta( $id, '_rw_media_cover', esc_url_raw( trim( $in( 'media_cover' ) ) ) );
		if ( ! get_post_meta( $id, '_rw_media_secs', true ) && function_exists( 'rw_drive_id' ) && rw_drive_id( $new ) !== '' && function_exists( 'rw_fetch_drive_duration' ) ) {
			$secs = rw_fetch_drive_duration( rw_drive_id( $new ) );
			if ( $secs > 0 ) { update_post_meta( $id, '_rw_media_secs', $secs ); }
		}
	}

	$now = get_post_status( $id );
	$msg = $now === 'publish' ? 'نُشر وحُفظ.' : ( $now === 'future' ? 'جُدول للنشر.' : ( $now === 'pending' ? 'أُرسل للمراجعة.' : ( $now === 'private' ? 'حُفظ (خاص).' : 'حُفظ.' ) ) );
	rwp_flash( array( 'ok', $msg . $note ) );
	wp_safe_redirect( rwp_editor_url( $pt, $id ) );
	exit;
} );

/* ---------- الحذف (إلى سلة المهملات) ---------- */
function rwp_trash_url( $id, $back ) {
	return add_query_arg( array( 'action' => 'rwp_item_trash', 'id' => (int) $id, 'back' => sanitize_key( $back ), '_rwpnonce' => wp_create_nonce( 'rwp_trash_' . (int) $id ) ), admin_url( 'admin-post.php' ) );
}
add_action( 'admin_post_rwp_item_trash', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'rwp_trash_' . $id, '_rwpnonce' );
	if ( ! $id || ! rwp_can() || ! in_array( get_post_type( $id ), rwp_list_types(), true ) || ! current_user_can( 'delete_post', $id ) ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	$t  = get_the_title( $id );
	$ok = (bool) wp_trash_post( $id );
	rwp_flash( $ok ? array( 'ok', 'نُقل «' . $t . '» إلى سلة المهملات.' ) : array( 'error', 'تعذّر الحذف.' ) );
	$back = isset( $_GET['back'] ) ? sanitize_key( wp_unslash( $_GET['back'] ) ) : 'overview';
	wp_safe_redirect( rwp_url( $back ) );
	exit;
} );

/* ---------- استعادة من السلة وحذف نهائي (عنصر واحد) ---------- */
function rwp_act_url( $act, $id, $pt, $args = array(), $to_editor = false ) {
	return add_query_arg( array( 'action' => 'rwp_item_act', 'act' => $act, 'id' => (int) $id, 'back' => http_build_query( $args ), 'ed' => $to_editor ? 1 : 0, '_rwpnonce' => wp_create_nonce( 'rwp_act_' . $act . '_' . (int) $id ) ), admin_url( 'admin-post.php' ) );
}
/** وجهة الرجوع إلى القائمة بمعاملاتها (بعد التنظيف) */
function rwp_list_back( $pt, $raw ) {
	$q = array();
	wp_parse_str( (string) $raw, $q );
	return rwp_url( 'c_' . $pt, rwp_list_args_in( $q ) );
}
/** ينفّذ إجراء على عنصر واحد بعد التحقق من صلاحيته. يعيد true إن نجح. */
function rwp_do_act( $act, $id, $pt ) {
	$p = get_post( $id );
	if ( ! $p || $p->post_type !== $pt ) { return false; }
	$o = get_post_type_object( $pt );
	switch ( $act ) {
		case 'trash':
			return $p->post_status !== 'trash' && current_user_can( 'delete_post', $id ) && (bool) wp_trash_post( $id );
		case 'restore':
			return $p->post_status === 'trash' && current_user_can( 'delete_post', $id ) && (bool) wp_untrash_post( $id );
		case 'delete':
			if ( $p->post_status !== 'trash' || ! current_user_can( 'delete_post', $id ) ) { return false; }
			if ( $pt === 'rw_course' ) {
				foreach ( get_posts( array( 'post_type' => 'rw_lesson', 'post_parent' => $id, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $lid ) {
					if ( current_user_can( 'delete_post', $lid ) ) { wp_trash_post( $lid ); }
				}
			}
			return (bool) wp_delete_post( $id, true );
		case 'publish':
		case 'pending':
		case 'draft':
			if ( $p->post_status === 'trash' || ! current_user_can( 'edit_post', $id ) ) { return false; }
			$to = $act;
			if ( $to === 'publish' && ( ! current_user_can( $o->cap->publish_posts ) || ( $pt === 'rw_course' && function_exists( 'rw_review_required' ) && rw_review_required() ) ) ) { $to = 'pending'; }
			if ( $p->post_status === $to ) { return true; }
			return ! is_wp_error( wp_update_post( array( 'ID' => $id, 'post_status' => $to ), true ) );
	}
	return false;
}
add_action( 'admin_post_rwp_item_act', function () {
	$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$act = isset( $_GET['act'] ) ? sanitize_key( wp_unslash( $_GET['act'] ) ) : '';
	if ( ! in_array( $act, array( 'restore', 'delete' ), true ) ) { wp_die( 'إجراء غير معروف.', '', array( 'response' => 400 ) ); }
	check_admin_referer( 'rwp_act_' . $act . '_' . $id, '_rwpnonce' );
	$pt = (string) get_post_type( $id );
	if ( ! $id || ! rwp_can() || ! in_array( $pt, rwp_list_types(), true ) ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	$t  = get_the_title( $id );
	$ok = rwp_do_act( $act, $id, $pt );
	if ( $act === 'restore' ) {
		rwp_flash( $ok ? array( 'ok', 'استُعيد «' . $t . '» (مسودة).' ) : array( 'error', 'تعذّرت الاستعادة.' ) );
		if ( $ok && ! empty( $_GET['ed'] ) && isset( rwp_editor_types()[ $pt ] ) ) { wp_safe_redirect( rwp_editor_url( $pt, $id ) ); exit; }
	} else {
		rwp_flash( $ok ? array( 'ok', 'حُذف «' . $t . '» نهائيًا.' ) : array( 'error', 'تعذّر الحذف النهائي.' ) );
	}
	wp_safe_redirect( rwp_list_back( $pt, isset( $_GET['back'] ) ? wp_unslash( $_GET['back'] ) : '' ) );
	exit;
} );

/* ---------- إجراءات جماعية ---------- */
add_action( 'admin_post_rwp_bulk', function () {
	$pt = isset( $_POST['pt'] ) ? sanitize_key( wp_unslash( $_POST['pt'] ) ) : '';
	if ( ! in_array( $pt, rwp_list_types(), true ) || ! rwp_can() ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'rwp_bulk_' . $pt, '_rwpnonce' );
	$act  = isset( $_POST['act'] ) ? sanitize_key( wp_unslash( $_POST['act'] ) ) : '';
	$ids  = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_slice( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['ids'] ) ) ) ), 0, 200 ) : array();
	$back = rwp_list_back( $pt, isset( $_POST['back'] ) ? wp_unslash( $_POST['back'] ) : '' );
	$acts = array( 'trash' => 'نُقل إلى سلة المهملات', 'restore' => 'استُعيد', 'delete' => 'حُذف نهائيًا', 'publish' => 'عُيّن', 'pending' => 'عُيّن', 'draft' => 'عُيّن' );
	if ( ! isset( $acts[ $act ] ) || ! $ids ) {
		rwp_flash( array( 'error', ! $ids ? 'لم تحدّد أي عنصر.' : 'اختر إجراءً.' ) );
		wp_safe_redirect( $back );
		exit;
	}
	$ok = 0; $fail = 0;
	foreach ( $ids as $id ) { if ( rwp_do_act( $act, $id, $pt ) ) { $ok++; } else { $fail++; } }
	$lbl = array( 'publish' => '«منشور»', 'pending' => '«بانتظار المراجعة»', 'draft' => '«مسودة»' );
	$msg = $acts[ $act ] . ( isset( $lbl[ $act ] ) ? ' ' . $lbl[ $act ] : '' ) . ': ' . number_format_i18n( $ok ) . ' عنصر.';
	if ( $fail ) { $msg .= ' تعذّر ' . number_format_i18n( $fail ) . ' (صلاحية أو حالة غير مناسبة).'; }
	if ( $act === 'publish' && ! current_user_can( get_post_type_object( $pt )->cap->publish_posts ) ) { $msg .= ' (أُرسلت للمراجعة لأنك لا تملك النشر.)'; }
	rwp_flash( array( $ok ? 'ok' : 'error', $msg ) );
	wp_safe_redirect( $back );
	exit;
} );

/* ---------- قفل التحرير: تجديد دوري وتولّي التحرير ---------- */
add_action( 'wp_ajax_rwp_lock', function () {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_ajax_referer( 'rwp_lock_' . $id, 'nonce' );
	if ( ! $id || ! rwp_can() || ! isset( rwp_editor_types()[ (string) get_post_type( $id ) ] ) || ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error( null, 403 ); }
	require_once ABSPATH . 'wp-admin/includes/post.php';
	$other = wp_check_post_lock( $id );
	if ( $other && empty( $_POST['takeover'] ) ) {
		$u = get_userdata( $other );
		wp_send_json_success( array( 'locked' => true, 'by' => $u ? $u->display_name : 'مستخدم آخر' ) );
	}
	wp_set_post_lock( $id );
	wp_send_json_success( array( 'locked' => false ) );
} );

/* ---------- إضافة تصنيف جديد من المحرر ---------- */
add_action( 'wp_ajax_rwp_add_term', function () {
	$pt  = isset( $_POST['pt'] ) ? sanitize_key( wp_unslash( $_POST['pt'] ) ) : '';
	$txn = isset( $_POST['tax'] ) ? sanitize_key( wp_unslash( $_POST['tax'] ) ) : '';
	check_ajax_referer( 'rwp_term_' . $pt, 'nonce' );
	$types = rwp_editor_types();
	if ( ! rwp_can() || ! isset( $types[ $pt ] ) || ! in_array( $txn, $types[ $pt ]['tax'], true ) ) { wp_send_json_error( array( 'msg' => 'غير مصرّح.' ), 403 ); }
	$tax = get_taxonomy( $txn );
	if ( ! $tax || ! $tax->hierarchical || ! current_user_can( $tax->cap->edit_terms ) || ! current_user_can( $tax->cap->assign_terms ) ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية إضافة تصنيفات.' ), 403 ); }
	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	if ( $name === '' ) { wp_send_json_error( array( 'msg' => 'اكتب اسم التصنيف.' ) ); }
	$parent = isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0;
	if ( $parent && ! term_exists( $parent, $txn ) ) { $parent = 0; }
	$r = wp_insert_term( $name, $txn, $parent ? array( 'parent' => $parent ) : array() );
	if ( is_wp_error( $r ) ) {
		$ex = (int) $r->get_error_data( 'term_exists' );
		if ( ! $ex ) { wp_send_json_error( array( 'msg' => $r->get_error_message() ) ); }
		$tid = $ex;
	} else {
		$tid = (int) $r['term_id'];
	}
	$term = get_term( $tid, $txn );
	if ( ! $term || is_wp_error( $term ) ) { wp_send_json_error( array( 'msg' => 'تعذّرت إضافة التصنيف.' ) ); }
	wp_send_json_success( array( 'id' => (int) $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'parent' => (int) $term->parent ) );
} );

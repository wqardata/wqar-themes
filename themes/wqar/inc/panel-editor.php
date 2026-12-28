<?php
/**
 * لوحة الموقع: محرر خاص لكل قسم من أقسام المحتوى.
 *
 * لكل نوع قائمته (بحث، حالات، ترقيم) ومحرره بحقوله هو:
 *   المقالة: نصها، الكاتب، المصدر.
 *   الكتاب والكراسة: المؤلف، عدد الصفحات، الإصدارات (الفئة، عدد الصفحات، الملف، الغلاف).
 *   الأوراق: كل ورقة بعنوانها وفئتها وملفها وغلافها.
 *   كراسات التعليم: كل كراسة بعنوانها ووصفها وفئتها وعدد أوراقها ونسختيها ووصفيهما وغلافها.
 *   المرئي والصوتي: الرابط، الغلاف، المدة، مع معاينة الغلاف.
 * الحقول تُحفظ في المفاتيح نفسها التي يقرؤها القالب (_wqar_files، _wqar_media_url…) وبمنظّفاته هو،
 * فلا فرق في الموقع بين ما حُفظ هنا وما حُفظ من محرر ووردبريس.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wqp_editor_types() {
	return array(
		'wqar_book'    => array( 'plural' => 'الكتب',          'single' => 'كتاب',        'add' => 'كتاب جديد',        'icon' => 'book',                'kind' => 'book',    'body' => 'وصف الكتاب' ),
		'wqar_booklet' => array( 'plural' => 'الكراسات',       'single' => 'كراسة',       'add' => 'كراسة جديدة',      'icon' => 'media-document',      'kind' => 'book',    'body' => 'وصف الكراسة' ),
		'wqar_papers'  => array( 'plural' => 'الأوراق',        'single' => 'أوراق',       'add' => 'أوراق جديدة',      'icon' => 'media-spreadsheet',   'kind' => 'paper',   'body' => 'وصف الأوراق' ),
		'wqar_learn'   => array( 'plural' => 'كراسات التعليم', 'single' => 'كراسة تعليم', 'add' => 'كراسة تعليم جديدة', 'icon' => 'welcome-learn-more', 'kind' => 'learn',   'body' => 'الوصف' ),
		'post'         => array( 'plural' => 'المقالات',      'single' => 'مقالة',       'add' => 'مقالة جديدة',      'icon' => 'media-text',          'kind' => 'article', 'body' => 'نص المقالة' ),
		'wqar_visual'  => array( 'plural' => 'المرئيات',       'single' => 'مرئي',        'add' => 'مرئي جديد',        'icon' => 'format-video',        'kind' => 'video',   'body' => 'الوصف' ),
		'wqar_audio'   => array( 'plural' => 'الصوتيات',       'single' => 'صوتي',        'add' => 'صوتي جديد',        'icon' => 'format-audio',        'kind' => 'audio',   'body' => 'الوصف' ),
	);
}
function wqp_editor_url( $pt, $id = '' ) {
	return $id !== '' && $id !== null ? wqp_url( 'c_' . $pt, array( 'edit' => $id ) ) : wqp_url( 'c_' . $pt );
}
function wqp_statuses() {
	return array( 'publish' => 'منشور', 'future' => 'مجدول', 'draft' => 'مسودة', 'pending' => 'بانتظار المراجعة', 'private' => 'خاص' );
}

/* ---------- شاشات ووردبريس للتحرير تُحوَّل إلى المحرر الخاص ---------- */
add_action( 'load-post.php', function () {
	if ( ! empty( $_GET['wqp-wp'] ) || ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) ) { return; }
	if ( ! isset( $_GET['action'] ) || $_GET['action'] !== 'edit' || empty( $_GET['post'] ) ) { return; }
	$id = absint( $_GET['post'] );
	if ( get_post_status( $id ) === 'trash' ) { return; } /* سلة المهملات: تبقى رسالة ووردبريس نفسها */
	$pt = get_post_type( $id );
	if ( ! $pt || ! isset( wqp_editor_types()[ $pt ] ) || ! wqp_can() || ! current_user_can( 'edit_post', $id ) ) { return; }
	wp_safe_redirect( wqp_editor_url( $pt, $id ) );
	exit;
} );
add_action( 'load-post-new.php', function () {
	if ( ! empty( $_GET['wqp-wp'] ) || ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== 'GET' ) ) { return; }
	$pt = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
	if ( ! isset( wqp_editor_types()[ $pt ] ) || ! wqp_can() ) { return; }
	wp_safe_redirect( wqp_editor_url( $pt, 'new' ) );
	exit;
} );

/* ---------- الأصول ---------- */
function wqp_editor_enqueue( $pt ) {
	if ( ! isset( $_GET['edit'] ) ) { return; }
	wp_enqueue_media();
	wp_enqueue_editor();
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_script( 'wqp-editor', get_template_directory_uri() . '/assets/panel-editor.js', array( 'jquery' ), $v, true );
	wp_enqueue_script( 'wqp-inspect', get_template_directory_uri() . '/assets/panel-inspect.js', array(), $v, true );
	wp_localize_script( 'wqp-inspect', 'wqpInsp', wqp_inspect_js_cfg() ); /* فاحص الروابط */
}

/* ---------- القسم: قائمة أو محرر ---------- */
function wqp_editor_section( $pt, $cur ) {
	$types = wqp_editor_types();
	if ( ! isset( $types[ $pt ] ) ) { return; }
	if ( isset( $_GET['edit'] ) ) {
		$e = wp_unslash( $_GET['edit'] );
		wqp_editor_form( $pt, $e === 'new' ? 0 : absint( $e ) );
		return;
	}
	wqp_editor_list( $pt );
}

/** صورة مصغّرة لعنصر في القوائم */
function wqp_item_thumb( $p ) {
	$u = get_the_post_thumbnail_url( $p, 'thumbnail' );
	if ( $u ) { return $u; }
	if ( in_array( $p->post_type, array( 'wqar_visual', 'wqar_audio' ), true ) && function_exists( 'wqar_media_thumb' ) ) { return (string) wqar_media_thumb( $p->ID ); }
	if ( function_exists( 'wqar_files_stored' ) ) {
		foreach ( wqar_files_stored( $p->ID ) as $f ) {
			$c = (string) $f['cover'];
			if ( $c === '' ) { continue; }
			$d = function_exists( 'wqar_drive_id' ) ? wqar_drive_id( $c ) : '';
			if ( $d !== '' ) { return 'https://drive.google.com/thumbnail?id=' . rawurlencode( $d ) . '&sz=w200'; }
			if ( preg_match( '/\.(jpe?g|png|gif|webp)(\?|$)/i', $c ) ) { return $c; }
		}
	}
	return '';
}

/** معاملات القائمة الحالية (تُحفظ عبر الترقيم والتبويبات والبحث) */
function wqp_list_state() {
	$g = function ( $k ) { return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; };
	$st  = sanitize_key( $g( 'st' ) );
	$ord = sanitize_key( $g( 'ord' ) );
	$pp  = absint( $g( 'pp' ) );
	$m   = preg_match( '/^\d{6}$/', $g( 'm' ) ) ? $g( 'm' ) : '';
	return array(
		'st'  => ( $st === 'trash' || isset( wqp_statuses()[ $st ] ) ) ? $st : '',
		'q'   => $g( 'q' ),
		'cat' => absint( $g( 'cat' ) ),
		'm'   => $m,
		'ord' => in_array( $ord, array( 'new', 'old', 'title', 'mod' ), true ) ? $ord : '',
		'pp'  => in_array( $pp, array( 20, 50, 100 ), true ) ? $pp : 20,
		'pg'  => max( 1, absint( $g( 'pg' ) ) ),
	);
}
/** رابط القائمة مع الحالة الحالية، وتغيير ما يُمرَّر في $over */
function wqp_list_url( $pt, $state, $over = array() ) {
	$s = array_merge( $state, $over );
	$a = array();
	foreach ( array( 'st', 'q', 'cat', 'm', 'ord' ) as $k ) { if ( ! empty( $s[ $k ] ) ) { $a[ $k ] = rawurlencode( (string) $s[ $k ] ); } }
	if ( (int) $s['pp'] !== 20 ) { $a['pp'] = (int) $s['pp']; }
	if ( (int) $s['pg'] > 1 ) { $a['pg'] = (int) $s['pg']; }
	return wqp_url( 'c_' . $pt, $a );
}
/** أشهر النشر الموجودة لهذا النوع (مثل قائمة ووردبريس) */
function wqp_list_months( $pt ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT YEAR(post_date) AS y, MONTH(post_date) AS mo FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY post_date DESC", $pt ) );
}

function wqp_editor_list( $pt ) {
	$t     = wqp_editor_types()[ $pt ];
	$o     = get_post_type_object( $pt );
	$S     = wqp_list_state();
	$st    = $S['st'];
	$trash = $st === 'trash';
	$all   = array_keys( wqp_statuses() );
	$args  = array(
		'post_type'      => $pt,
		'post_status'    => $trash ? 'trash' : ( $st !== '' ? $st : $all ),
		'posts_per_page' => $S['pp'],
		'paged'          => $S['pg'],
	);
	$orders = array( 'new' => array( 'date', 'DESC' ), 'old' => array( 'date', 'ASC' ), 'title' => array( 'title', 'ASC' ), 'mod' => array( 'modified', 'DESC' ) );
	list( $args['orderby'], $args['order'] ) = $orders[ $S['ord'] !== '' ? $S['ord'] : 'new' ];
	if ( $S['q'] !== '' ) { $args['s'] = $S['q']; }
	if ( $S['cat'] ) { $args['cat'] = $S['cat']; }
	if ( $S['m'] !== '' ) { $args['m'] = $S['m']; }
	if ( ! current_user_can( $o->cap->edit_others_posts ) ) { $args['author'] = get_current_user_id(); }
	$wq = new WP_Query( $args );

	echo '<div class="wqp-listbar">';
	if ( current_user_can( $o->cap->create_posts ) ) {
		echo '<a class="wqp-btn wqp-btn--primary" href="' . esc_url( wqp_editor_url( $pt, 'new' ) ) . '"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( $t['add'] ) . '</a>';
	}
	/* البحث والتصفية والترتيب: نموذج GET واحد يحفظ كل المعاملات */
	echo '<form class="wqp-filter" method="get" action="' . esc_url( wqp_url() ) . '">';
	if ( ! get_option( 'permalink_structure' ) ) { echo '<input type="hidden" name="wqp_panel" value="1">'; }
	echo '<input type="hidden" name="s" value="' . esc_attr( 'c_' . $pt ) . '">';
	if ( $st !== '' ) { echo '<input type="hidden" name="st" value="' . esc_attr( $st ) . '">'; }
	echo '<input type="search" name="q" value="' . esc_attr( $S['q'] ) . '" placeholder="' . esc_attr( 'بحث في ' . $t['plural'] ) . '">';
	if ( is_object_in_taxonomy( $pt, 'category' ) ) {
		echo wp_dropdown_categories( array( 'name' => 'cat', 'show_option_all' => 'كل التصنيفات', 'hide_empty' => 0, 'hierarchical' => 1, 'orderby' => 'name', 'selected' => $S['cat'], 'echo' => 0, 'value_field' => 'term_id', 'class' => 'wqp-sel' ) ); // phpcs:ignore -- مخرجات ووردبريس
	}
	$months = wqp_list_months( $pt );
	if ( $months ) {
		global $wp_locale;
		echo '<select name="m" class="wqp-sel"><option value="">كل الأشهر</option>';
		foreach ( $months as $mo ) {
			$v = sprintf( '%04d%02d', (int) $mo->y, (int) $mo->mo );
			echo '<option value="' . esc_attr( $v ) . '"' . selected( $S['m'], $v, false ) . '>' . esc_html( $wp_locale->get_month( (int) $mo->mo ) . ' ' . (int) $mo->y ) . '</option>';
		}
		echo '</select>';
	}
	echo '<select name="ord" class="wqp-sel">';
	foreach ( array( '' => 'الأحدث أولًا', 'old' => 'الأقدم أولًا', 'title' => 'العنوان (أ–ي)', 'mod' => 'آخر تعديل' ) as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $S['ord'], $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select><select name="pp" class="wqp-sel">';
	foreach ( array( 20, 50, 100 ) as $n ) { echo '<option value="' . (int) $n . '"' . selected( $S['pp'], $n, false ) . '>' . (int) $n . ' في الصفحة</option>'; }
	echo '</select><button class="wqp-btn" type="submit"><span class="dashicons dashicons-search"></span> تصفية</button>';
	if ( $S['q'] !== '' || $S['cat'] || $S['m'] !== '' || $S['ord'] !== '' || $S['pp'] !== 20 ) { echo '<a class="wqp-btn wqp-btn--ghost" href="' . esc_url( wqp_list_url( $pt, array( 'st' => $st, 'q' => '', 'cat' => 0, 'm' => '', 'ord' => '', 'pp' => 20, 'pg' => 1 ) ) ) . '">مسح</a>'; }
	echo '</form></div>';

	/* الحالات وأعدادها، وسلة المهملات */
	$counts = wp_count_posts( $pt, 'readable' );
	echo '<nav class="wqp-tabs">';
	$tab = function ( $key, $label, $n ) use ( $pt, $S, $st ) {
		echo '<a class="' . ( $st === $key ? 'on' : '' ) . ( $key === 'trash' ? ' is-trash' : '' ) . '" href="' . esc_url( wqp_list_url( $pt, $S, array( 'st' => $key, 'pg' => 1 ) ) ) . '">' . esc_html( $label ) . ' <small>' . esc_html( number_format_i18n( $n ) ) . '</small></a>';
	};
	$total = 0;
	foreach ( $all as $k ) { $total += isset( $counts->$k ) ? (int) $counts->$k : 0; }
	$tab( '', 'الكل', $total );
	foreach ( wqp_statuses() as $k => $label ) {
		$n = isset( $counts->$k ) ? (int) $counts->$k : 0;
		if ( $n ) { $tab( $k, $label, $n ); }
	}
	$tn = isset( $counts->trash ) ? (int) $counts->trash : 0;
	if ( $tn || $trash ) { $tab( 'trash', 'سلة المهملات', $tn ); }
	echo '</nav>';

	if ( ! $wq->have_posts() ) {
		echo '<section class="wqp-card wqp-empty"><p>' . esc_html( $trash ? 'سلة المهملات فارغة.' : ( $S['q'] !== '' || $S['cat'] || $S['m'] !== '' ? 'لا نتائج لهذا البحث أو التصفية.' : 'لا يوجد شيء هنا بعد.' ) ) . '</p></section>';
		return;
	}
	$statuses = wqp_statuses();
	$conv     = function_exists( 'wqar_convertible' ) ? wqar_convertible() : array();
	$here     = wqp_list_url( $pt, $S );

	/* الإجراءات الجماعية */
	echo '<form class="wqp-bulk" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-wqp-bulk>';
	echo '<input type="hidden" name="action" value="wqp_bulk"><input type="hidden" name="pt" value="' . esc_attr( $pt ) . '"><input type="hidden" name="wqp_return" value="' . esc_attr( $here ) . '">';
	wp_nonce_field( 'wqp_bulk_' . $pt, '_wqpnonce', false );
	echo '<div class="wqp-bulkbar"><label class="wqp-check"><input type="checkbox" data-wqp-all> <span>تحديد الكل</span></label><select name="bulk" class="wqp-sel"><option value="">إجراء جماعي…</option>';
	if ( $trash ) {
		echo '<option value="untrash">استعادة</option><option value="delete">حذف نهائي</option>';
	} else {
		echo '<option value="trash">نقل إلى سلة المهملات</option>';
		echo '<optgroup label="تغيير الحالة">';
		if ( current_user_can( $o->cap->publish_posts ) ) { echo '<option value="status_publish">منشور</option>'; }
		echo '<option value="status_pending">بانتظار المراجعة</option><option value="status_draft">مسودة</option></optgroup>';
		if ( $conv ) {
			echo '<optgroup label="تحويل إلى">';
			foreach ( $conv as $slug => $label ) { if ( $slug !== $pt ) { echo '<option value="' . esc_attr( 'convert_' . $slug ) . '">' . esc_html( $label ) . '</option>'; } }
			echo '</optgroup>';
		}
	}
	echo '</select><button type="submit" class="wqp-btn">تطبيق</button><span class="wqp-muted" data-wqp-sel></span></div>';

	echo '<div class="wqp-items">';
	foreach ( $wq->posts as $p ) {
		$thumb = wqp_item_thumb( $p );
		$edit  = current_user_can( 'edit_post', $p->ID );
		$del   = current_user_can( 'delete_post', $p->ID );
		$title = get_the_title( $p ) !== '' ? get_the_title( $p ) : '(بلا عنوان)';
		$cats  = is_object_in_taxonomy( $pt, 'category' ) ? wp_get_post_terms( $p->ID, 'category' ) : array();
		$tags  = is_object_in_taxonomy( $pt, 'post_tag' ) ? wp_get_post_terms( $p->ID, 'post_tag', array( 'fields' => 'names' ) ) : array();
		$views = function_exists( 'wqar_views' ) ? (int) wqar_views( $p->ID ) : 0;
		$by    = trim( (string) get_post_meta( $p->ID, '_wqar_author', true ) );
		$link  = ( $edit && ! $trash ) ? wqp_editor_url( $pt, $p->ID ) : '';
		echo '<article class="wqp-item' . ( $trash ? ' is-trash' : '' ) . '">';
		echo '<label class="wqp-item__chk">' . ( ( $edit || $del ) ? '<input type="checkbox" name="ids[]" value="' . (int) $p->ID . '" aria-label="' . esc_attr( 'تحديد ' . $title ) . '">' : '' ) . '</label>';
		$img = $thumb !== '' ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy">' : '<span class="dashicons dashicons-' . esc_attr( wqp_editor_types()[ $pt ]['icon'] ) . '"></span>';
		echo $link !== '' ? '<a class="wqp-item__img" href="' . esc_url( $link ) . '">' . $img . '</a>' : '<span class="wqp-item__img">' . $img . '</span>'; // phpcs:ignore -- مهرَّب أعلاه
		echo '<div class="wqp-item__body"><h3>' . ( $link !== '' ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) );
		if ( $p->post_status !== 'publish' && ! $trash ) { echo ' <span class="wqp-badge wqp-badge--' . esc_attr( $p->post_status ) . '">' . esc_html( isset( $statuses[ $p->post_status ] ) ? $statuses[ $p->post_status ] : $p->post_status ) . '</span>'; }
		if ( $p->post_password !== '' ) { echo ' <span class="wqp-badge">محمي بكلمة مرور</span>'; }
		if ( $pt === 'post' && is_sticky( $p->ID ) ) { echo ' <span class="wqp-badge">مثبّت</span>'; }
		echo '</h3><p class="wqp-item__meta"><span>' . esc_html( get_the_date( 'j F Y', $p ) ) . '</span>';
		echo '<span>' . esc_html( ( $by !== '' ? $by : get_the_author_meta( 'display_name', $p->post_author ) ) ) . '</span>';
		echo '<span>' . esc_html( number_format_i18n( $views ) ) . ' مشاهدة</span>';
		if ( $cats && ! is_wp_error( $cats ) ) {
			$cl = array();
			foreach ( $cats as $c ) { $cl[] = '<a href="' . esc_url( wqp_list_url( $pt, $S, array( 'cat' => (int) $c->term_id, 'pg' => 1 ) ) ) . '">' . esc_html( $c->name ) . '</a>'; }
			echo '<span class="wqp-item__cats">' . implode( '، ', $cl ) . '</span>'; // phpcs:ignore -- مهرَّب أعلاه
		}
		if ( $tags && ! is_wp_error( $tags ) ) { echo '<span class="wqp-item__tags">#' . esc_html( implode( ' #', $tags ) ) . '</span>'; }
		echo '</p></div><div class="wqp-item__act">';
		if ( $trash ) {
			if ( $del ) {
				echo '<a class="wqp-btn" href="' . esc_url( wqp_post_action_url( 'untrash', $p->ID, $here ) ) . '">استعادة</a>';
				echo '<a class="wqp-btn wqp-btn--danger" href="' . esc_url( wqp_post_action_url( 'delete', $p->ID, $here ) ) . '" data-wqp-confirm="' . esc_attr( 'حذف «' . $title . '» نهائيًا؟ لا يمكن التراجع عن هذا.' ) . '">حذف نهائي</a>';
			}
		} else {
			if ( $edit ) { echo '<a class="wqp-btn" href="' . esc_url( wqp_editor_url( $pt, $p->ID ) ) . '">تعديل</a>'; }
			echo '<a class="wqp-btn wqp-btn--ghost" href="' . esc_url( $p->post_status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '" target="_blank" rel="noopener">' . ( $p->post_status === 'publish' ? 'عرض' : 'معاينة' ) . '</a>';
			if ( $edit && $conv && function_exists( 'wqar_convert_url' ) ) {
				echo '<details class="wqp-menu"><summary class="wqp-btn wqp-btn--ghost">تحويل إلى…</summary><div class="wqp-menu__list">';
				foreach ( $conv as $slug => $label ) {
					if ( $slug === $pt ) { continue; }
					echo '<a href="' . esc_url( wqar_convert_url( $p->ID, $slug ) ) . '" data-wqp-confirm="' . esc_attr( 'تحويل «' . $title . '» إلى ' . $label . '؟' ) . '">' . esc_html( $label ) . '</a>';
				}
				echo '</div></details>';
			}
			if ( $del ) { echo '<a class="wqp-btn wqp-btn--danger" href="' . esc_url( wqp_trash_url( $p->ID, 'c_' . $pt ) ) . '" data-wqp-confirm="' . esc_attr( 'نقل «' . $title . '» إلى سلة المهملات؟' ) . '">حذف</a>'; }
		}
		echo '</div></article>';
	}
	echo '</div></form>';
	if ( $wq->max_num_pages > 1 ) {
		echo '<nav class="wqp-pages">';
		for ( $i = 1; $i <= $wq->max_num_pages; $i++ ) {
			echo $i === $S['pg'] ? '<span class="on">' . (int) $i . '</span>' : '<a href="' . esc_url( wqp_list_url( $pt, $S, array( 'pg' => $i ) ) ) . '">' . (int) $i . '</a>'; // phpcs:ignore
		}
		echo '</nav>';
	}
}

/** آخر ما عُدِّل (في «نظرة عامة») */
function wqp_editor_recent() {
	$types = array();
	foreach ( wqp_editor_types() as $pt => $t ) { $o = get_post_type_object( $pt ); if ( $o && current_user_can( $o->cap->edit_posts ) ) { $types[] = $pt; } }
	if ( ! $types ) { return; }
	$args = array( 'post_type' => $types, 'post_status' => array_keys( wqp_statuses() ), 'posts_per_page' => 8, 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true );
	if ( ! current_user_can( 'edit_others_posts' ) ) { $args['author'] = get_current_user_id(); }
	$ps = get_posts( $args );
	if ( ! $ps ) { return; }
	$t = wqp_editor_types(); $st = wqp_statuses();
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>آخر ما عُدِّل</h2></header><ul class="wqp-linklist">';
	foreach ( $ps as $p ) {
		if ( ! current_user_can( 'edit_post', $p->ID ) ) { continue; }
		echo '<li><a href="' . esc_url( wqp_editor_url( $p->post_type, $p->ID ) ) . '"><span><small class="wqp-type">' . esc_html( $t[ $p->post_type ]['single'] ) . '</small> ' . esc_html( get_the_title( $p ) !== '' ? get_the_title( $p ) : '(بلا عنوان)' ) . ( $p->post_status !== 'publish' ? ' <small class="wqp-badge">' . esc_html( isset( $st[ $p->post_status ] ) ? $st[ $p->post_status ] : $p->post_status ) . '</small>' : '' ) . '</span><span class="wqp-muted">' . esc_html( human_time_diff( (int) get_post_timestamp( $p, 'modified' ), time() ) ) . '</span></a></li>';
	}
	echo '</ul></section>';
}

/* ---------- حقول الإصدارات / الأوراق / الكراسات ---------- */
function wqp_url_field( $name, $value, $label, $placeholder, $pick = 'اختيار ملف', $type = '' ) {
	echo '<div class="wqp-field"><label class="wqp-label">' . esc_html( $label ) . '</label><div class="wqp-urlpick">';
	echo '<input type="url" dir="ltr" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
	echo '<button type="button" class="wqp-btn wqp-btn--ghost" data-wqp-pickurl' . ( $type ? ' data-type="' . esc_attr( $type ) . '"' : '' ) . '>' . esc_html( $pick ) . '</button></div></div>';
}
function wqp_file_row( $kind, $i, $f, $noun ) {
	$n = function ( $k ) use ( $i ) { return 'wqp_files[' . $i . '][' . $k . ']'; };
	$v = function ( $k ) use ( $f ) { return isset( $f[ $k ] ) ? (string) $f[ $k ] : ''; };
	$titled = in_array( $kind, array( 'paper', 'learn' ), true );
	$what   = $kind === 'learn' ? 'الكراسة' : ( $kind === 'paper' ? 'الورقة' : 'الإصدار' );
	echo '<div class="wqp-row" data-wqp-row>';
	echo '<div class="wqp-row__head"><b class="wqp-row__n"></b><span class="wqp-row__t">' . esc_html( $titled && $v( 'label' ) !== '' ? $v( 'label' ) : $what ) . '</span><span class="wqp-gap"></span>';
	echo '<button type="button" class="wqp-icon" data-wqp-up title="تقديم"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
	echo '<button type="button" class="wqp-icon" data-wqp-down title="تأخير"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
	echo '<button type="button" class="wqp-icon wqp-icon--danger" data-wqp-del title="' . esc_attr( 'حذف ' . $what ) . '"><span class="dashicons dashicons-trash"></span></button></div>';
	echo '<div class="wqp-row__grid">';
	if ( $titled ) {
		echo '<div class="wqp-field wqp-span2"><label class="wqp-label">' . esc_html( $kind === 'learn' ? 'عنوان الكراسة' : 'عنوان الورقة' ) . '</label><input type="text" name="' . esc_attr( $n( 'label' ) ) . '" value="' . esc_attr( $v( 'label' ) ) . '" data-wqp-rowtitle placeholder="' . esc_attr( $kind === 'learn' ? 'مثال: كراسة التعليم الأولى' : 'مثال: ورقة عمل الدرس الأول' ) . '"></div>';
	} else {
		echo '<input type="hidden" name="' . esc_attr( $n( 'label' ) ) . '" value="' . esc_attr( $v( 'label' ) ) . '">';
	}
	if ( $kind === 'learn' ) {
		echo '<div class="wqp-field wqp-span2"><label class="wqp-label">وصف مختصر للكراسة</label><input type="text" maxlength="200" name="' . esc_attr( $n( 'summary' ) ) . '" value="' . esc_attr( $v( 'summary' ) ) . '" placeholder="جملة أو جملتان تعرّفان بالكراسة"></div>';
	}
	echo '<div class="wqp-field"><label class="wqp-label">الفئة</label><input type="text" name="' . esc_attr( $n( 'age' ) ) . '" value="' . esc_attr( $v( 'age' ) ) . '" placeholder="مثال: من 6 إلى 9 سنوات"></div>';
	echo '<div class="wqp-field"><label class="wqp-label">' . ( $kind === 'learn' ? 'عدد الأوراق' : 'عدد الصفحات' ) . '</label><input type="number" min="0" name="' . esc_attr( $n( 'pages' ) ) . '" value="' . esc_attr( $v( 'pages' ) !== '0' ? $v( 'pages' ) : '' ) . '"></div>';
	if ( $kind === 'learn' ) {
		echo '<div class="wqp-subcard">';
		wqp_url_field( $n( 'url' ), $v( 'url' ), 'النسخة (1)', 'رابط النسخة الأولى', 'اختيار ملف' );
		echo '<div class="wqp-field"><input type="text" maxlength="160" name="' . esc_attr( $n( 'desc' ) ) . '" value="' . esc_attr( $v( 'desc' ) ) . '" placeholder="وصف قصير للنسخة (1)"></div></div>';
		echo '<div class="wqp-subcard">';
		wqp_url_field( $n( 'url2' ), $v( 'url2' ), 'النسخة (2)', 'رابط النسخة الثانية (اختياري)', 'اختيار ملف' );
		echo '<div class="wqp-field"><input type="text" maxlength="160" name="' . esc_attr( $n( 'desc2' ) ) . '" value="' . esc_attr( $v( 'desc2' ) ) . '" placeholder="وصف قصير للنسخة (2)"></div></div>';
	} else {
		echo '<div class="wqp-span2">';
		wqp_url_field( $n( 'url' ), $v( 'url' ), $kind === 'paper' ? 'ملف الورقة' : 'ملف ' . $noun, 'رابط Google Drive أو ملف من مكتبة الوسائط', 'اختيار ملف' );
		echo '</div>';
		echo '<input type="hidden" name="' . esc_attr( $n( 'url2' ) ) . '" value="' . esc_attr( $v( 'url2' ) ) . '">';
	}
	echo '<div class="wqp-span2 wqp-cover" data-wqp-cover>';
	wqp_url_field( $n( 'cover' ), $v( 'cover' ), 'الغلاف', 'رابط صورة الغلاف أو ملف PDF', 'اختيار ملف' ); /* صورة أو PDF كما في المحرر القديم */
	echo '<img class="wqp-cover__img" alt="" hidden><span class="wqp-cover__doc dashicons dashicons-media-document" title="غلاف بصيغة PDF" hidden></span></div>';
	echo '</div></div>';
}

/* ---------- المحرر ---------- */
function wqp_editor_form( $pt, $id ) {
	$t = wqp_editor_types()[ $pt ];
	$o = get_post_type_object( $pt );
	$p = $id ? get_post( $id ) : null;
	if ( $id && ( ! $p || $p->post_type !== $pt ) ) { echo '<section class="wqp-card"><p>العنصر غير موجود.</p></section>'; return; }
	if ( $p ? ! current_user_can( 'edit_post', $id ) : ! current_user_can( $o->cap->create_posts ) ) { echo '<section class="wqp-card"><p>لا تملك صلاحية تحرير هذا العنصر.</p></section>'; return; }
	if ( $p && $p->post_status !== 'auto-draft' && ! isset( wqp_statuses()[ $p->post_status ] ) ) {
		echo '<section class="wqp-card"><p>' . esc_html( $p->post_status === 'trash' ? 'هذا العنصر في سلة المهملات. استعده أولًا ثم حرّره.' : 'حالة هذا العنصر غير مدعومة في هذا المحرر.' ) . '</p>';
		if ( $p->post_status === 'trash' && current_user_can( 'delete_post', $p->ID ) ) { echo '<p><a class="wqp-btn wqp-btn--primary" href="' . esc_url( wqp_post_action_url( 'untrash', $p->ID, wqp_editor_url( $pt, $p->ID ) ) ) . '">استعادة العنصر</a></p>'; }
		echo '</section>';
		return;
	}
	/* قفل التحرير كما في ووردبريس: تنبيه إن كان غيرك يحرره الآن، ثم يُسجَّل أنك تحرره */
	if ( $p ) {
		require_once ABSPATH . 'wp-admin/includes/post.php';
		$lock = wp_check_post_lock( $p->ID );
		$lu = $lock ? get_userdata( $lock ) : null;
		echo '<div class="wqp-flash wqp-flash--error" role="alert" data-wqp-lockmsg' . ( $lock ? '' : ' hidden' ) . '><span data-wqp-lockwho>' . esc_html( $lock ? ( $lu ? $lu->display_name : 'مستخدم آخر' ) : '' ) . '</span> يحرر هذا العنصر الآن؛ إن حفظت فقد تُستبدل تعديلاته. <button type="button" class="wqp-btn wqp-btn--ghost" data-wqp-take>تولّي التحرير</button></div>';
		if ( ! $lock ) { wp_set_post_lock( $p->ID ); }
	}
	$kind   = $t['kind'];
	$meta   = function ( $k ) use ( $id ) { return $id ? (string) get_post_meta( $id, $k, true ) : ''; };
	$status = $p ? $p->post_status : 'draft';
	$canpub = current_user_can( $o->cap->publish_posts );
	$ret    = wqp_url( 'c_' . $pt );

	echo '<div class="wqp-crumbs"><a href="' . esc_url( $ret ) . '"><span class="dashicons dashicons-arrow-right-alt2"></span> ' . esc_html( $t['plural'] ) . '</a>';
	echo '<b>' . esc_html( $p ? 'تعديل ' . $t['single'] : $t['add'] ) . '</b></div>';

	echo '<form class="wqp-editor" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-wqp-editor data-kind="' . esc_attr( $kind ) . '"' . ( $p ? ' data-id="' . (int) $p->ID . '" data-lock="' . esc_attr( wp_create_nonce( 'wqp_lock_' . (int) $p->ID ) ) . '"' : '' ) . ' data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="wqp_item_save"><input type="hidden" name="pt" value="' . esc_attr( $pt ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
	wp_nonce_field( 'wqp_item_' . $pt . '_' . (int) $id, '_wqpnonce' );
	echo '<div class="wqp-editor__main">';

	/* العنوان والرابط */
	echo '<section class="wqp-card"><div class="wqp-field"><input class="wqp-title" type="text" name="title" value="' . esc_attr( $p ? $p->post_title : '' ) . '" placeholder="' . esc_attr( 'عنوان ' . $t['single'] ) . '" required></div>';
	if ( $p && $p->post_status !== 'auto-draft' ) {
		$link = get_permalink( $p );
		echo '<div class="wqp-field wqp-slug"><label class="wqp-label">الرابط</label><div class="wqp-urlpick"><span class="wqp-slug__base" dir="ltr">' . esc_html( preg_replace( '#[^/]+/?$#', '', (string) $link ) ) . '</span><input type="text" dir="ltr" name="slug" value="' . esc_attr( urldecode( $p->post_name ) ) . '"></div></div>';
	}
	echo '</section>';

	/* حقول القسم */
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>' . esc_html( 'بيانات ' . $t['single'] ) . '</h2></header><div class="wqp-grid">';
	if ( $kind === 'article' ) {
		echo '<div class="wqp-field"><label class="wqp-label">كاتب المقالة</label><input type="text" name="author_name" value="' . esc_attr( $meta( '_wqar_author' ) ) . '" placeholder="اختياري"></div>';
		echo '<div class="wqp-field"><label class="wqp-label">المصدر</label><input type="text" name="source" value="' . esc_attr( $meta( '_wqar_source' ) ) . '" placeholder="اختياري"></div>';
	} elseif ( in_array( $kind, array( 'book', 'paper', 'learn' ), true ) ) {
		echo '<div class="wqp-field"><label class="wqp-label">المؤلف</label><input type="text" name="author_name" value="' . esc_attr( $meta( '_wqar_author' ) ) . '"></div>';
		if ( $kind !== 'learn' ) { echo '<div class="wqp-field"><label class="wqp-label">عدد الصفحات</label><input type="number" min="0" name="pages" value="' . esc_attr( (int) $meta( '_wqar_pages' ) ?: '' ) . '"></div>'; }
		if ( function_exists( 'wqar_grp_keys' ) ) {
			$g = $meta( '_wqar_group' );
			echo '<div class="wqp-field"><label class="wqp-label" for="wqp-group">الفئة في صفحة المطبوعات</label><select name="book_group" id="wqp-group"><option value="">تلقائي من العمر</option>';
			foreach ( wqar_grp_keys() as $k ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $g, $k, false ) . '>' . esc_html( wqar_grp_name( $k ) ) . '</option>'; }
			echo '<option value="none"' . selected( $g, 'none', false ) . '>بلا فئة (في «الكل» فقط)</option></select></div>';
		}
	} else {
		$audio = $kind === 'audio';
		echo '<div class="wqp-span2">';
		wqp_url_field( 'media_url', $meta( '_wqar_media_url' ), $audio ? 'رابط الصوت' : 'رابط الفيديو', $audio ? 'رابط Google Drive أو ساوند كلاود أو ملف mp3' : 'رابط Google Drive أو يوتيوب أو فيميو أو ملف mp4', 'اختيار ملف', $audio ? 'audio' : 'video' );
		echo '</div>';
		echo '<div class="wqp-span2 wqp-cover" data-wqp-cover data-wqp-auto="media_url">';
		wqp_url_field( 'media_cover', $meta( '_wqar_media_cover' ), 'رابط الغلاف (اختياري)', 'يؤخذ تلقائيًا من الفيديو إن كان رابطه من Google Drive', 'اختيار صورة', 'image' );
		echo '<img class="wqp-cover__img" alt="" hidden><p class="wqp-desc">الغلاف: هذا الرابط إن وُجد، ثم الصورة البارزة، ثم صورة الفيديو نفسه من Google Drive.</p></div>';
		$secs = $id ? (int) get_post_meta( $id, '_wqar_media_secs', true ) : 0;
		echo '<div class="wqp-field"><label class="wqp-label">المدة (اختياري)</label><input type="text" name="media_duration" value="' . esc_attr( $meta( '_wqar_media_duration' ) ) . '" placeholder="' . esc_attr( $secs && function_exists( 'wqar_format_duration' ) ? 'تلقائيًا: ' . wqar_format_duration( $secs ) : 'مثال: 12:30 — أو اتركه لجلبه تلقائيًا' ) . '"></div>';
	}
	echo '</div></section>';

	if ( in_array( $kind, array( 'book', 'paper', 'learn' ), true ) ) {
		$files = $id && function_exists( 'wqar_files_stored' ) ? wqar_files_stored( $id ) : array();
		if ( ! $files ) { $files = array( array() ); }
		$noun  = function_exists( 'wqar_item_noun' ) ? wqar_item_noun( $pt ) : 'الكتاب';
		$title = $kind === 'learn' ? 'الكراسات' : ( $kind === 'paper' ? 'الأوراق' : 'الإصدارات' );
		$add   = $kind === 'learn' ? 'إضافة كراسة' : ( $kind === 'paper' ? 'إضافة ورقة' : 'إضافة إصدار' );
		$hint  = $kind === 'learn' ? 'لكل كراسة عنوانها ووصفها وفئتها وعدد أوراقها ونسختاها وغلافها.' : ( $kind === 'paper' ? 'لكل ورقة عنوانها وفئتها وملفها وغلافها.' : 'لكل إصدار فئته وملفه وغلافه، ويمكن إضافة أكثر من إصدار.' );
		echo '<section class="wqp-card"><header class="wqp-card__head"><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $hint ) . ' اسحب الترتيب بالأسهم؛ أول ملف هو ما يفتحه زر البطاقة.</p></header>';
		echo '<div class="wqp-rows" data-wqp-rows>';
		foreach ( array_values( $files ) as $i => $f ) { wqp_file_row( $kind, $i, $f, preg_replace( '/^ال/u', '', $noun ) ); }
		echo '</div><template data-wqp-tpl>';
		wqp_file_row( $kind, '__i__', array(), preg_replace( '/^ال/u', '', $noun ) );
		echo '</template><button type="button" class="wqp-btn" data-wqp-add><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( $add ) . '</button></section>';
	}

	/* النص والوصف القصير */
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>' . esc_html( $t['body'] ) . '</h2></header>';
	wp_editor( $p ? $p->post_content : '', 'wqpcontent', array( 'wpautop' => ! has_blocks( $p ? $p->post_content : '' ), 'textarea_name' => 'content', 'textarea_rows' => $kind === 'article' ? 18 : 8, 'media_buttons' => current_user_can( 'upload_files' ), 'editor_height' => $kind === 'article' ? 420 : 220 ) );
	echo '</section>';
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>الوصف القصير</h2><p>يظهر في البطاقات ونتائج البحث ومعاينة المشاركة.</p></header><div class="wqp-field"><textarea name="excerpt" rows="3">' . esc_textarea( $p ? $p->post_excerpt : '' ) . '</textarea></div></section>';
	echo '</div>';

	/* العمود الجانبي */
	echo '<aside class="wqp-editor__side">';
	echo '<section class="wqp-card wqp-publish"><header class="wqp-card__head"><h2>النشر</h2></header>';
	echo '<div class="wqp-field"><label class="wqp-label">الحالة</label><select name="status">';
	foreach ( wqp_statuses() as $k => $label ) {
		if ( $k === 'future' && $status !== 'future' ) { continue; }
		if ( $k === 'private' ) { continue; } /* «خاص» من «الظهور» أدناه */
		if ( in_array( $k, array( 'publish', 'private', 'future' ), true ) && ! $canpub && $status !== $k ) { continue; }
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $status === 'auto-draft' ? 'draft' : ( $status === 'private' ? 'publish' : $status ), $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></div>';
	$date = $p && $p->post_status !== 'auto-draft' && $p->post_date_gmt !== '0000-00-00 00:00:00' ? mysql2date( 'Y-m-d\TH:i', $p->post_date ) : '';
	echo '<div class="wqp-field"><label class="wqp-label">تاريخ النشر</label><input type="datetime-local" name="date" value="' . esc_attr( $date ) . '"><input type="hidden" name="date_orig" value="' . esc_attr( $date ) . '"><p class="wqp-desc">فارغ = الآن. تاريخ لاحق يجعله مجدولًا.</p></div>';
	/* الظهور: عام، أو محمي بكلمة مرور، أو خاص (للمحررين القادرين على النشر، كما في ووردبريس) */
	$vis = $p && $p->post_status === 'private' ? 'private' : ( $p && $p->post_password !== '' ? 'password' : 'public' );
	echo '<div class="wqp-field wqp-vis" data-wqp-vis><span class="wqp-label">الظهور</span>';
	echo '<label class="wqp-check"><input type="radio" name="vis" value="public"' . checked( $vis, 'public', false ) . '> <span>عام</span></label>';
	echo '<label class="wqp-check"><input type="radio" name="vis" value="password"' . checked( $vis, 'password', false ) . '> <span>محمي بكلمة مرور</span></label>';
	echo '<input type="text" name="post_password" maxlength="255" value="' . esc_attr( $p ? $p->post_password : '' ) . '" placeholder="كلمة المرور" data-wqp-pass' . ( $vis === 'password' ? '' : ' hidden' ) . '>';
	if ( $canpub || $vis === 'private' ) { echo '<label class="wqp-check"><input type="radio" name="vis" value="private"' . checked( $vis, 'private', false ) . '> <span>خاص (للمحررين فقط)</span></label>'; }
	echo '</div>';
	/* حساب الكاتب في ووردبريس: لمن يحرر محتوى غيره */
	if ( current_user_can( $o->cap->edit_others_posts ) ) {
		$cur_author = $p ? (int) $p->post_author : get_current_user_id();
		echo '<div class="wqp-field"><label class="wqp-label" for="wqp-author">حساب الناشر</label>';
		echo wp_dropdown_users( array( 'capability' => array( $o->cap->edit_posts ), 'name' => 'post_author', 'id' => 'wqp-author', 'selected' => $cur_author, 'include_selected' => true, 'echo' => 0, 'class' => 'wqp-sel' ) ); // phpcs:ignore -- مخرجات ووردبريس
		echo '</div>';
	}
	if ( $pt === 'post' && current_user_can( 'edit_others_posts' ) && $canpub ) {
		echo '<input type="hidden" name="sticky_shown" value="1"><label class="wqp-check"><input type="checkbox" name="sticky" value="1"' . checked( $p && is_sticky( $p->ID ), true, false ) . '> <span>تثبيت في أعلى المقالات</span></label>';
	}
	echo '<div class="wqp-publish__btns"><button type="submit" class="wqp-btn wqp-btn--primary" name="go" value="save">' . ( $p && $status === 'publish' ? 'تحديث' : 'حفظ' ) . '</button>';
	if ( ! $p || $status !== 'publish' ) { echo '<button type="submit" class="wqp-btn wqp-btn--gold" name="go" value="publish">' . ( $canpub ? 'نشر' : 'إرسال للمراجعة' ) . '</button>'; }
	echo '</div>';
	if ( $p ) {
		echo '<p class="wqp-publish__links"><a href="' . esc_url( $status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span> ' . ( $status === 'publish' ? 'عرض في الموقع' : 'معاينة' ) . '</a>';
		if ( current_user_can( 'delete_post', $id ) ) { echo '<a class="wqp-danger" href="' . esc_url( wqp_trash_url( $id, 'c_' . $pt ) ) . '" data-wqp-confirm="نقل هذا العنصر إلى سلة المهملات؟"><span class="dashicons dashicons-trash"></span> نقل إلى المهملات</a>'; }
		echo '</p>';
		echo '<p class="wqp-desc">آخر تعديل: ' . esc_html( get_the_modified_date( 'j F Y، H:i', $p ) ) . '</p>';
		$revs = wp_get_post_revisions( $p->ID, array( 'fields' => 'ids' ) );
		if ( $revs && post_type_supports( $pt, 'revisions' ) ) {
			echo '<p class="wqp-publish__links"><a href="' . esc_url( wqp_url( 'c_' . $pt, array( 'go' => rawurlencode( 'revision.php?revision=' . (int) reset( $revs ) ) ) ) ) . '"><span class="dashicons dashicons-backup"></span> ' . esc_html( 'المراجعات (' . number_format_i18n( count( $revs ) ) . ')' ) . '</a></p>';
		}
	}
	echo '</section>';

	/* الصورة البارزة */
	$tid = $p ? (int) get_post_thumbnail_id( $p ) : 0;
	$turl = $tid ? (string) wp_get_attachment_image_url( $tid, 'medium' ) : '';
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>' . esc_html( in_array( $kind, array( 'book', 'paper', 'learn' ), true ) ? 'صورة غلاف الصفحة' : 'الصورة البارزة' ) . '</h2></header>';
	echo '<div class="wqp-media" data-wqp-media data-store="id"><input type="hidden" name="thumb" value="' . (int) $tid . '"><img src="' . esc_url( $turl ) . '" alt=""' . ( $turl ? '' : ' hidden' ) . '>';
	echo '<button type="button" class="wqp-btn" data-wqp-pick>اختيار صورة</button> <button type="button" class="wqp-btn wqp-btn--ghost" data-wqp-remove' . ( $turl ? '' : ' hidden' ) . '>إزالة</button></div></section>';

	/* التصنيفات والوسوم */
	$tax = get_taxonomy( 'category' );
	if ( $tax && current_user_can( $tax->cap->assign_terms ) ) {
		$sel = $p ? wp_get_post_terms( $id, 'category', array( 'fields' => 'ids' ) ) : array();
		$sel = is_wp_error( $sel ) ? array() : array_map( 'intval', $sel );
		echo '<section class="wqp-card"><header class="wqp-card__head"><h2>التصنيفات</h2></header><div class="wqp-cats">';
		wqp_cat_tree( 0, $sel, 0 );
		echo '</div>';
		if ( current_user_can( $tax->cap->edit_terms ) ) {
			echo '<div class="wqp-addcat" data-wqp-addcat data-nonce="' . esc_attr( wp_create_nonce( 'wqp_add_cat' ) ) . '"><input type="text" name="new_cat" placeholder="إضافة تصنيف جديد"><button type="button" class="wqp-btn wqp-btn--ghost" data-wqp-addcat-btn>إضافة</button></div>';
		}
		echo '</section>';
	}
	$ttax = get_taxonomy( 'post_tag' );
	if ( $ttax && current_user_can( $ttax->cap->assign_terms ) ) {
		$tags = $p ? wp_get_post_terms( $id, 'post_tag', array( 'fields' => 'names' ) ) : array();
		echo '<section class="wqp-card"><header class="wqp-card__head"><h2>الوسوم</h2></header><div class="wqp-field"><input type="text" name="tags" value="' . esc_attr( is_wp_error( $tags ) ? '' : implode( '، ', $tags ) ) . '" placeholder="افصل بينها بفاصلة"></div></section>';
	}

	/* تحويل النوع */
	if ( $p && function_exists( 'wqar_convertible' ) && function_exists( 'wqar_convert_url' ) ) {
		echo '<section class="wqp-card"><header class="wqp-card__head"><h2>نوع المحتوى</h2><p>احفظ تعديلاتك أولًا. تبقى بيانات الحقول محفوظة فتعود إن رجعت للنوع الأول.</p></header><div class="wqp-convert">';
		foreach ( wqar_convertible() as $slug => $label ) {
			if ( $slug === $pt ) { continue; }
			echo '<a class="wqp-btn wqp-btn--ghost" href="' . esc_url( wqar_convert_url( $id, $slug ) ) . '" data-wqp-confirm="' . esc_attr( 'تحويل إلى ' . $label . '؟' ) . '">' . esc_html( 'إلى ' . $label ) . '</a>';
		}
		echo '</div></section>';
	}
	echo '</aside></form>';
}

function wqp_cat_tree( $parent, $sel, $depth ) {
	$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'parent' => $parent, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) || ! $terms || $depth > 30 ) { return; }
	foreach ( $terms as $term ) {
		echo '<label class="wqp-check" style="padding-inline-start:' . (int) ( $depth * 18 ) . 'px"><input type="checkbox" name="cats[]" value="' . (int) $term->term_id . '"' . checked( in_array( (int) $term->term_id, $sel, true ), true, false ) . '> <span>' . esc_html( $term->name ) . '</span></label>';
		wqp_cat_tree( (int) $term->term_id, $sel, $depth + 1 );
	}
}

/* ---------- الحفظ ---------- */
add_action( 'admin_post_wqp_item_save', function () {
	$types = wqp_editor_types();
	$pt    = isset( $_POST['pt'] ) ? sanitize_key( wp_unslash( $_POST['pt'] ) ) : '';
	$id    = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! isset( $types[ $pt ] ) || ! wqp_can() ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wqp_item_' . $pt . '_' . $id, '_wqpnonce' );
	if ( $id && get_post_status( $id ) && get_post_status( $id ) !== 'auto-draft' && ! isset( wqp_statuses()[ get_post_status( $id ) ] ) ) { wp_die( 'هذا العنصر في سلة المهملات أو بحالة غير مدعومة هنا.', '', array( 'response' => 409 ) ); }
	$o = get_post_type_object( $pt );
	if ( $id ) {
		$p = get_post( $id );
		if ( ! $p || $p->post_type !== $pt || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'لا تملك صلاحية تحرير هذا العنصر.', '', array( 'response' => 403 ) ); }
	} elseif ( ! current_user_can( $o->cap->create_posts ) ) {
		wp_die( 'لا تملك صلاحية الإضافة هنا.', '', array( 'response' => 403 ) );
	}
	$in   = function ( $k ) { return isset( $_POST[ $k ] ) && ! is_array( $_POST[ $k ] ) ? (string) wp_unslash( $_POST[ $k ] ) : ''; };
	$kind = $types[ $pt ]['kind'];

	/* الحالة: من لا يملك النشر يرسل للمراجعة */
	$status = $in( 'status' );
	if ( ! isset( wqp_statuses()[ $status ] ) ) { $status = 'draft'; }
	if ( $in( 'go' ) === 'publish' ) { $status = 'publish'; }
	$canpub = current_user_can( $o->cap->publish_posts );
	if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! $canpub ) {
		$keep = $id && get_post_status( $id ) === $status; /* حالة وضعها المدير: لا يغيّرها الكاتب بالحفظ */
		if ( ! $keep ) { $status = 'pending'; }
	}
	if ( $status === 'future' ) { $status = 'publish'; } /* ووردبريس يجعله «مجدولًا» تلقائيًا إن كان التاريخ لاحقًا */
	/* الظهور */
	$vis = $in( 'vis' );
	$was_private = $id && get_post_status( $id ) === 'private';
	$password = '';
	if ( $vis === 'private' && ( $canpub || $was_private ) ) { $status = 'private'; }
	elseif ( $vis === 'password' ) { $password = mb_substr( trim( $in( 'post_password' ) ), 0, 255 ); }
	if ( $status === 'private' && $vis !== 'private' ) { $status = $canpub ? 'publish' : 'pending'; }

	$arr = array(
		'post_type'    => $pt,
		'post_title'   => wp_slash( $in( 'title' ) ), /* يمرّ بـ kses (title_save_pre) لمن لا يملك unfiltered_html */
		'post_content' => wp_slash( $in( 'content' ) ), /* يمرّ بـ kses لمن لا يملك unfiltered_html */
		'post_excerpt' => wp_slash( $in( 'excerpt' ) ),
		'post_status'  => $status,
	);
	if ( $vis !== '' ) { $arr['post_password'] = wp_slash( $status === 'private' ? '' : $password ); }
	if ( $id ) { $arr['ID'] = $id; }
	/* حساب الناشر: لمن يحرر محتوى غيره، ولحساب يملك الكتابة في هذا النوع */
	if ( isset( $_POST['post_author'] ) && current_user_can( $o->cap->edit_others_posts ) ) {
		$au = absint( $_POST['post_author'] );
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
		wqp_flash( array( 'error', 'تعذّر الحفظ: ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'خطأ غير معروف' ) ) );
		wp_safe_redirect( wqp_editor_url( $pt, $id ? $id : 'new' ) );
		exit;
	}
	$id = (int) $r;

	/* الصورة البارزة */
	$tid = absint( $in( 'thumb' ) );
	if ( $tid && wp_attachment_is_image( $tid ) ) { set_post_thumbnail( $id, $tid ); } elseif ( ! $tid ) { delete_post_thumbnail( $id ); }

	/* التصنيفات والوسوم: بصلاحية الإسناد */
	$tax = get_taxonomy( 'category' );
	if ( $tax && current_user_can( $tax->cap->assign_terms ) ) {
		$cats = isset( $_POST['cats'] ) && is_array( $_POST['cats'] ) ? array_filter( array_map( 'absint', wp_unslash( $_POST['cats'] ) ) ) : array();
		$cats = array_values( array_filter( $cats, function ( $c ) { return term_exists( $c, 'category' ); } ) );
		$nc = sanitize_text_field( $in( 'new_cat' ) ); /* بلا جافاسكربت: التصنيف الجديد يُضاف عند الحفظ */
		if ( $nc !== '' && current_user_can( $tax->cap->edit_terms ) ) {
			$ex = term_exists( $nc, 'category' );
			if ( ! $ex ) { $ex = wp_insert_term( $nc, 'category' ); }
			if ( ! is_wp_error( $ex ) && $ex ) { $cats[] = (int) ( is_array( $ex ) ? $ex['term_id'] : $ex ); }
		}
		if ( $pt === 'post' ) { wp_set_post_categories( $id, $cats ); } else { wp_set_post_terms( $id, $cats, 'category' ); } /* المقالة بلا تصنيف تأخذ التصنيف الافتراضي كما في محرر ووردبريس */
	}
	$ttax = get_taxonomy( 'post_tag' );
	if ( $ttax && current_user_can( $ttax->cap->assign_terms ) ) {
		$tags = array_filter( array_map( 'trim', preg_split( '/[,،]/u', sanitize_text_field( $in( 'tags' ) ) ) ) );
		wp_set_post_terms( $id, array_values( $tags ), 'post_tag' );
	}

	/* حقول القسم: نفس المفاتيح والمنظّفات التي يستعملها القالب */
	if ( $kind === 'article' ) {
		update_post_meta( $id, '_wqar_author', sanitize_text_field( $in( 'author_name' ) ) );
		update_post_meta( $id, '_wqar_source', sanitize_text_field( $in( 'source' ) ) );
	} elseif ( in_array( $kind, array( 'book', 'paper', 'learn' ), true ) ) {
		$raw   = isset( $_POST['wqp_files'] ) && is_array( $_POST['wqp_files'] ) ? wp_unslash( $_POST['wqp_files'] ) : array();
		$files = function_exists( 'wqar_sanitize_files' ) ? wqar_sanitize_files( array_values( $raw ) ) : array();
		update_post_meta( $id, '_wqar_files', wp_slash( $files ) );
		$first = '';
		foreach ( $files as $f ) { if ( $f['url'] !== '' ) { $first = $f['url']; break; } }
		update_post_meta( $id, '_wqar_pdf', $first ); /* الحقل القديم للتوافق */
		if ( $kind !== 'learn' ) { update_post_meta( $id, '_wqar_pages', absint( $in( 'pages' ) ) ); }
		update_post_meta( $id, '_wqar_author', sanitize_text_field( $in( 'author_name' ) ) );
		if ( isset( $_POST['book_group'] ) && function_exists( 'wqar_grp_keys' ) ) {
			$g = sanitize_key( $in( 'book_group' ) );
			if ( $g === 'none' || in_array( $g, wqar_grp_keys(), true ) ) { update_post_meta( $id, '_wqar_group', $g ); } else { delete_post_meta( $id, '_wqar_group' ); }
		}
	} else {
		$old = (string) get_post_meta( $id, '_wqar_media_url', true );
		$new = esc_url_raw( trim( $in( 'media_url' ) ) );
		update_post_meta( $id, '_wqar_media_url', $new );
		if ( $new !== $old ) { delete_post_meta( $id, '_wqar_media_secs' ); delete_transient( 'wqar_dur_try_' . $id ); delete_transient( 'wqar_loc_try_' . $id ); }
		update_post_meta( $id, '_wqar_media_duration', sanitize_text_field( $in( 'media_duration' ) ) );
		update_post_meta( $id, '_wqar_media_cover', esc_url_raw( trim( $in( 'media_cover' ) ) ) );
		if ( ! get_post_meta( $id, '_wqar_media_secs', true ) && function_exists( 'wqar_drive_id' ) && wqar_drive_id( $new ) !== '' && function_exists( 'wqar_fetch_drive_duration' ) ) {
			$secs = wqar_fetch_drive_duration( wqar_drive_id( $new ) );
			if ( $secs > 0 ) { update_post_meta( $id, '_wqar_media_secs', $secs ); }
		}
	}
	if ( $pt === 'post' && ! empty( $_POST['sticky_shown'] ) && current_user_can( 'edit_others_posts' ) && $canpub ) {
		if ( ! empty( $_POST['sticky'] ) ) { stick_post( $id ); } else { unstick_post( $id ); }
	}
	if ( function_exists( 'wqar_release_ids_flush' ) ) { wqar_release_ids_flush(); }

	$now = get_post_status( $id );
	$msg = $now === 'publish' ? 'نُشر وحُفظ.' : ( $now === 'future' ? 'جُدول للنشر.' : ( $now === 'pending' ? 'أُرسل للمراجعة.' : 'حُفظ.' ) );
	wqp_flash( array( 'ok', $msg ) );
	wp_safe_redirect( wqp_editor_url( $pt, $id ) );
	exit;
} );

/* ---------- الحذف (إلى سلة المهملات) ---------- */
function wqp_trash_url( $id, $back ) {
	return add_query_arg( array( 'action' => 'wqp_item_trash', 'id' => (int) $id, 'back' => sanitize_key( $back ), '_wqpnonce' => wp_create_nonce( 'wqp_trash_' . (int) $id ) ), admin_url( 'admin-post.php' ) );
}
add_action( 'admin_post_wqp_item_trash', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'wqp_trash_' . $id, '_wqpnonce' );
	if ( ! $id || ! wqp_can() || ! current_user_can( 'delete_post', $id ) ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	$t = get_the_title( $id );
	$ok = (bool) wp_trash_post( $id );
	wqp_flash( $ok ? array( 'ok', 'نُقل «' . $t . '» إلى سلة المهملات.' ) : array( 'error', 'تعذّر الحذف.' ) );
	$back = isset( $_GET['back'] ) ? sanitize_key( wp_unslash( $_GET['back'] ) ) : 'overview';
	wp_safe_redirect( wqp_url( $back ) );
	exit;
} );

/* ---------- سلة المهملات: استعادة وحذف نهائي ---------- */
function wqp_post_action_url( $act, $id, $back ) {
	return add_query_arg( array( 'action' => 'wqp_item_' . $act, 'id' => (int) $id, 'wqp_return' => rawurlencode( $back ), '_wqpnonce' => wp_create_nonce( 'wqp_' . $act . '_' . (int) $id ) ), admin_url( 'admin-post.php' ) );
}
/** وجهة الرجوع من رابط GET: داخل اللوحة فقط */
function wqp_get_return( $fallback ) {
	$r = isset( $_GET['wqp_return'] ) ? esc_url_raw( wp_unslash( $_GET['wqp_return'] ) ) : '';
	return ( $r !== '' && strpos( $r, wqp_url() ) === 0 ) ? $r : $fallback;
}
foreach ( array( 'untrash', 'delete' ) as $wqp_act ) {
	add_action( 'admin_post_wqp_item_' . $wqp_act, function () use ( $wqp_act ) {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'wqp_' . $wqp_act . '_' . $id, '_wqpnonce' );
		$p = $id ? get_post( $id ) : null;
		if ( ! $p || ! wqp_can() || ! isset( wqp_editor_types()[ $p->post_type ] ) || ! current_user_can( 'delete_post', $id ) ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
		if ( $p->post_status !== 'trash' ) { wp_die( 'العنصر ليس في سلة المهملات.', '', array( 'response' => 409 ) ); }
		$t  = get_the_title( $p );
		$ok = $wqp_act === 'untrash' ? (bool) wp_untrash_post( $id ) : (bool) wp_delete_post( $id, true );
		if ( function_exists( 'wqar_release_ids_flush' ) ) { wqar_release_ids_flush(); }
		wqp_flash( $ok ? array( 'ok', $wqp_act === 'untrash' ? 'استُعيد «' . $t . '» (مسودة).' : 'حُذف «' . $t . '» نهائيًا.' ) : array( 'error', 'تعذّر تنفيذ الإجراء.' ) );
		wp_safe_redirect( wqp_get_return( wqp_url( 'c_' . $p->post_type ) ) );
		exit;
	} );
}

/* ---------- الإجراءات الجماعية ---------- */
add_action( 'admin_post_wqp_bulk', function () {
	$types = wqp_editor_types();
	$pt    = isset( $_POST['pt'] ) ? sanitize_key( wp_unslash( $_POST['pt'] ) ) : '';
	if ( ! isset( $types[ $pt ] ) || ! wqp_can() ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'wqp_bulk_' . $pt, '_wqpnonce' );
	$back = wqp_return_url( wqp_url( 'c_' . $pt ) );
	$act  = isset( $_POST['bulk'] ) ? sanitize_key( wp_unslash( $_POST['bulk'] ) ) : '';
	$ids  = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_slice( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['ids'] ) ) ) ), 0, 200 ) : array();
	$conv = function_exists( 'wqar_convertible' ) ? wqar_convertible() : array();
	$o    = get_post_type_object( $pt );
	$okacts = array( 'trash', 'untrash', 'delete', 'status_publish', 'status_pending', 'status_draft' );
	foreach ( array_keys( $conv ) as $c ) { if ( $c !== $pt ) { $okacts[] = 'convert_' . $c; } }
	if ( ! $ids || ! in_array( $act, $okacts, true ) ) { wqp_flash( array( 'error', 'اختر عناصر وإجراءً أولًا.' ) ); wp_safe_redirect( $back ); exit; }
	$done = 0; $skip = 0;
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p || $p->post_type !== $pt ) { $skip++; continue; }
		$ok = false;
		if ( $act === 'trash' ) {
			$ok = $p->post_status !== 'trash' && current_user_can( 'delete_post', $id ) && wp_trash_post( $id );
		} elseif ( $act === 'untrash' ) {
			$ok = $p->post_status === 'trash' && current_user_can( 'delete_post', $id ) && wp_untrash_post( $id );
		} elseif ( $act === 'delete' ) {
			$ok = $p->post_status === 'trash' && current_user_can( 'delete_post', $id ) && wp_delete_post( $id, true );
		} elseif ( strpos( $act, 'status_' ) === 0 ) {
			$to = substr( $act, 7 );
			if ( $p->post_status !== 'trash' && current_user_can( 'edit_post', $id ) ) {
				if ( $to === 'publish' && ! current_user_can( $o->cap->publish_posts ) ) { $to = 'pending'; }
				$r  = wp_update_post( array( 'ID' => $id, 'post_status' => $to ), true );
				$ok = ! is_wp_error( $r ) && $r;
			}
		} elseif ( strpos( $act, 'convert_' ) === 0 && function_exists( 'wqar_convert_post' ) ) {
			$ok = $p->post_status !== 'trash' && wqar_convert_post( $id, substr( $act, 8 ) ); /* تتحقق من edit_post بنفسها */
		}
		$ok ? $done++ : $skip++;
	}
	if ( function_exists( 'wqar_release_ids_flush' ) ) { wqar_release_ids_flush(); }
	wqp_flash( array( $done ? 'ok' : 'error', 'نُفّذ الإجراء على ' . $done . ' عنصر' . ( $skip ? '، وتُخطّي ' . $skip . ' (بلا صلاحية أو حالة غير مناسبة).' : '.' ) ) );
	wp_safe_redirect( $back );
	exit;
} );

/* ---------- قفل التحرير: تجديد كل دقيقتين وتولّي التحرير ---------- */
add_action( 'wp_ajax_wqp_lock', function () {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_ajax_referer( 'wqp_lock_' . $id, 'nonce' );
	$p = $id ? get_post( $id ) : null;
	if ( ! $p || ! wqp_can() || ! isset( wqp_editor_types()[ $p->post_type ] ) || ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error( null, 403 ); }
	require_once ABSPATH . 'wp-admin/includes/post.php';
	$other = wp_check_post_lock( $id );
	if ( $other && empty( $_POST['take'] ) ) { $u = get_userdata( $other ); wp_send_json_success( array( 'other' => $u ? $u->display_name : 'مستخدم آخر' ) ); }
	wp_set_post_lock( $id );
	wp_send_json_success( array( 'other' => '' ) );
} );

/* ---------- إضافة تصنيف جديد من المحرر ---------- */
add_action( 'wp_ajax_wqp_add_cat', function () {
	check_ajax_referer( 'wqp_add_cat', 'nonce' );
	$tax = get_taxonomy( 'category' );
	if ( ! wqp_can() || ! $tax || ! current_user_can( $tax->cap->edit_terms ) || ! current_user_can( $tax->cap->assign_terms ) ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية إضافة تصنيفات.' ), 403 ); }
	$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$parent = isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0;
	if ( $name === '' ) { wp_send_json_error( array( 'msg' => 'اكتب اسم التصنيف.' ) ); }
	if ( $parent && ! term_exists( $parent, 'category' ) ) { $parent = 0; }
	$ex = term_exists( $name, 'category', $parent );
	if ( $ex ) { $tid = (int) ( is_array( $ex ) ? $ex['term_id'] : $ex ); }
	else {
		$r = wp_insert_term( $name, 'category', array( 'parent' => $parent ) );
		if ( is_wp_error( $r ) ) { wp_send_json_error( array( 'msg' => $r->get_error_message() ) ); }
		$tid = (int) $r['term_id'];
	}
	$t = get_term( $tid, 'category' );
	wp_send_json_success( array( 'id' => $tid, 'name' => $t && ! is_wp_error( $t ) ? $t->name : $name ) );
} );

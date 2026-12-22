<?php
/**
 * لوحة الموقع: قائمة ومحرر لكل نوع: الأصوات والسور والبرامج والمقدمون والشركاء.
 * الحقول هي حقول القالب نفسها (sada_fields) وتُحفظ بدالته هو (sada_save_meta)،
 * فلا فرق بين ما حُفظ هنا وما حُفظ من شاشة ووردبريس.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function sdp_editor_types() {
	return array(
		'episode'      => array( 'plural' => 'الأصوات',  'single' => 'صوت',    'add' => 'صوت جديد',    'icon' => 'microphone',         'tax' => 'episode_cat',    'taxl' => 'التصنيفات', 'body' => 'الوصف' ),
		'program'      => array( 'plural' => 'البرامج',  'single' => 'برنامج', 'add' => 'برنامج جديد', 'icon' => 'playlist-audio',     'tax' => '',               'taxl' => '',          'body' => 'وصف البرنامج' ),
		'host'         => array( 'plural' => 'المقدمون', 'single' => 'مقدم',   'add' => 'مقدم جديد',   'icon' => 'admin-users',        'tax' => '',               'taxl' => '',          'body' => '' ),
		'mushaf_track' => array( 'plural' => 'السور',    'single' => 'سورة',   'add' => 'سورة جديدة',  'icon' => 'book-alt',           'tax' => 'mushaf_reciter', 'taxl' => 'القارئ',    'body' => 'الوصف' ),
		'platform'     => array( 'plural' => 'شركاؤنا',  'single' => 'شريك',   'add' => 'شريك جديد',   'icon' => 'networking',         'tax' => '',               'taxl' => '',          'body' => '' ),
	);
}
/** رابط محرر العنصر. الصوت والسورة الجديدان من صفحة الإضافة: تجلب الاسم والمدة من درايف وتكشف المكرر. */
function sdp_editor_url( $pt, $id = '' ) {
	if ( $id === 'new' && ( $pt === 'episode' || $pt === 'mushaf_track' ) ) { return sdp_url( 'add', array( 'go' => rawurlencode( 'admin.php?page=sada-add&type=' . ( $pt === 'episode' ? 'audio' : 'surah' ) ) ) ); }
	return $id !== '' && $id !== null ? sdp_url( 'c_' . $pt, array( 'edit' => $id ) ) : sdp_url( 'c_' . $pt );
}
function sdp_statuses() {
	return array( 'publish' => 'منشور', 'future' => 'مجدول', 'draft' => 'مسودة', 'pending' => 'بانتظار المراجعة', 'private' => 'خاص' );
}

/* ---------- الأصول ---------- */
function sdp_editor_enqueue( $pt ) {
	if ( ! isset( $_GET['edit'] ) ) { return; }
	wp_enqueue_media();
	wp_enqueue_editor();
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_script( 'sdp-editor', get_template_directory_uri() . '/assets/panel-editor.js', array( 'jquery' ), $v, true );
}

/* ---------- القسم: قائمة أو محرر ---------- */
function sdp_editor_section( $pt, $cur ) {
	$types = sdp_editor_types();
	if ( ! isset( $types[ $pt ] ) ) { return; }
	if ( isset( $_GET['edit'] ) ) {
		$e = wp_unslash( $_GET['edit'] );
		sdp_editor_form( $pt, $e === 'new' ? 0 : absint( $e ) );
		return;
	}
	sdp_editor_list( $pt );
}

/** صورة مصغّرة لعنصر في القوائم */
function sdp_item_thumb( $p ) {
	$u = get_the_post_thumbnail_url( $p, 'thumbnail' );
	if ( $u ) { return $u; }
	return '';
}

/** معاملات القائمة الحالية (تُحفظ عبر الترقيم والتبويبات والبحث) */
function sdp_list_state() {
	$g = function ( $k ) { return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; };
	$st  = sanitize_key( $g( 'st' ) );
	$ord = sanitize_key( $g( 'ord' ) );
	$pp  = absint( $g( 'pp' ) );
	$m   = preg_match( '/^\d{6}$/', $g( 'm' ) ) ? $g( 'm' ) : '';
	return array(
		'st'  => ( $st === 'trash' || isset( sdp_statuses()[ $st ] ) ) ? $st : '',
		'q'   => $g( 'q' ),
		'cat' => absint( $g( 'cat' ) ),
		'm'   => $m,
		'miss' => in_array( $g( 'miss' ), array( 'broken', 'duration', 'cat' ), true ) ? $g( 'miss' ) : '', /* من «يحتاج انتباهك» */
		'ord' => in_array( $ord, array( 'new', 'old', 'title', 'mod' ), true ) ? $ord : '',
		'pp'  => in_array( $pp, array( 20, 50, 100 ), true ) ? $pp : 20,
		'pg'  => max( 1, absint( $g( 'pg' ) ) ),
	);
}
/** رابط القائمة مع الحالة الحالية، وتغيير ما يُمرَّر في $over */
function sdp_list_url( $pt, $state, $over = array() ) {
	$s = array_merge( $state, $over );
	$a = array();
	foreach ( array( 'st', 'q', 'cat', 'm', 'miss', 'ord' ) as $k ) { if ( ! empty( $s[ $k ] ) ) { $a[ $k ] = rawurlencode( (string) $s[ $k ] ); } }
	if ( (int) $s['pp'] !== 20 ) { $a['pp'] = (int) $s['pp']; }
	if ( (int) $s['pg'] > 1 ) { $a['pg'] = (int) $s['pg']; }
	return sdp_url( 'c_' . $pt, $a );
}
/** أشهر النشر الموجودة لهذا النوع (مثل قائمة ووردبريس) */
function sdp_list_months( $pt ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT YEAR(post_date) AS y, MONTH(post_date) AS mo FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY post_date DESC", $pt ) );
}

function sdp_editor_list( $pt ) {
	$t     = sdp_editor_types()[ $pt ];
	$o     = get_post_type_object( $pt );
	$S     = sdp_list_state();
	$st    = $S['st'];
	$trash = $st === 'trash';
	$all   = array_keys( sdp_statuses() );
	$args  = array(
		'post_type'      => $pt,
		'post_status'    => $trash ? 'trash' : ( $st !== '' ? $st : $all ),
		'posts_per_page' => $S['pp'],
		'paged'          => $S['pg'],
	);
	$orders = array( 'new' => array( 'date', 'DESC' ), 'old' => array( 'date', 'ASC' ), 'title' => array( 'title', 'ASC' ), 'mod' => array( 'modified', 'DESC' ) );
	list( $args['orderby'], $args['order'] ) = $orders[ $S['ord'] !== '' ? $S['ord'] : 'new' ];
	if ( $S['q'] !== '' ) { $args['s'] = $S['q']; }
	if ( $t['tax'] && $S['cat'] ) { $args['tax_query'] = array( array( 'taxonomy' => $t['tax'], 'field' => 'term_id', 'terms' => $S['cat'] ) ); }
	if ( $S['miss'] !== '' && $t['tax'] && ! $trash ) {
		$args['post_status'] = 'publish';
		foreach ( sada_missing_query( $S['miss'] ) as $k => $v ) { $args[ $k ] = isset( $args[ $k ] ) ? array_merge( $args[ $k ], $v ) : $v; }
	}
	if ( $S['m'] !== '' ) { $args['m'] = $S['m']; }
	if ( ! current_user_can( $o->cap->edit_others_posts ) ) { $args['author'] = get_current_user_id(); }
	$wq = new WP_Query( $args );

	echo '<div class="sdp-listbar">';
	if ( current_user_can( $o->cap->create_posts ) ) {
		echo '<a class="sdp-btn sdp-btn--primary" href="' . esc_url( sdp_editor_url( $pt, 'new' ) ) . '"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( $t['add'] ) . '</a>';
	}
	/* البحث والتصفية والترتيب: نموذج GET واحد يحفظ كل المعاملات */
	echo '<form class="sdp-filter" method="get" action="' . esc_url( sdp_url() ) . '">';
	if ( ! get_option( 'permalink_structure' ) ) { echo '<input type="hidden" name="sdp_panel" value="1">'; }
	echo '<input type="hidden" name="s" value="' . esc_attr( 'c_' . $pt ) . '">';
	foreach ( array( 'st', 'miss' ) as $k ) { if ( $S[ $k ] !== '' ) { echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $S[ $k ] ) . '">'; } }
	echo '<input type="search" name="q" value="' . esc_attr( $S['q'] ) . '" placeholder="' . esc_attr( 'بحث في ' . $t['plural'] ) . '">';
	if ( $t['tax'] ) {
		echo wp_dropdown_categories( array( 'taxonomy' => $t['tax'], 'name' => 'cat', 'show_option_all' => $pt === 'mushaf_track' ? 'كل القرّاء' : 'كل التصنيفات', 'hide_empty' => 0, 'hierarchical' => 1, 'orderby' => 'name', 'selected' => $S['cat'], 'echo' => 0, 'value_field' => 'term_id', 'class' => 'sdp-sel' ) ); // phpcs:ignore -- مخرجات ووردبريس
	}
	$months = sdp_list_months( $pt );
	if ( $months ) {
		global $wp_locale;
		echo '<select name="m" class="sdp-sel"><option value="">كل الأشهر</option>';
		foreach ( $months as $mo ) {
			$v = sprintf( '%04d%02d', (int) $mo->y, (int) $mo->mo );
			echo '<option value="' . esc_attr( $v ) . '"' . selected( $S['m'], $v, false ) . '>' . esc_html( $wp_locale->get_month( (int) $mo->mo ) . ' ' . (int) $mo->y ) . '</option>';
		}
		echo '</select>';
	}
	echo '<select name="ord" class="sdp-sel">';
	foreach ( array( '' => 'الأحدث أولًا', 'old' => 'الأقدم أولًا', 'title' => 'العنوان (أ–ي)', 'mod' => 'آخر تعديل' ) as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $S['ord'], $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select><select name="pp" class="sdp-sel">';
	foreach ( array( 20, 50, 100 ) as $n ) { echo '<option value="' . (int) $n . '"' . selected( $S['pp'], $n, false ) . '>' . (int) $n . ' في الصفحة</option>'; }
	echo '</select><button class="sdp-btn" type="submit"><span class="dashicons dashicons-search"></span> تصفية</button>';
	if ( $S['q'] !== '' || $S['cat'] || $S['m'] !== '' || $S['miss'] !== '' || $S['ord'] !== '' || $S['pp'] !== 20 ) { echo '<a class="sdp-btn sdp-btn--ghost" href="' . esc_url( sdp_list_url( $pt, array( 'st' => $st, 'q' => '', 'cat' => 0, 'm' => '', 'miss' => '', 'ord' => '', 'pp' => 20, 'pg' => 1 ) ) ) . '">مسح</a>'; }
	echo '</form></div>';

	/* الحالات وأعدادها، وسلة المهملات */
	$counts = wp_count_posts( $pt, 'readable' );
	echo '<nav class="sdp-tabs">';
	$tab = function ( $key, $label, $n ) use ( $pt, $S, $st ) {
		echo '<a class="' . ( $st === $key ? 'on' : '' ) . ( $key === 'trash' ? ' is-trash' : '' ) . '" href="' . esc_url( sdp_list_url( $pt, $S, array( 'st' => $key, 'miss' => '', 'pg' => 1 ) ) ) . '">' . esc_html( $label ) . ' <small>' . esc_html( number_format_i18n( $n ) ) . '</small></a>';
	};
	$total = 0;
	foreach ( $all as $k ) { $total += isset( $counts->$k ) ? (int) $counts->$k : 0; }
	$tab( '', 'الكل', $total );
	foreach ( sdp_statuses() as $k => $label ) {
		$n = isset( $counts->$k ) ? (int) $counts->$k : 0;
		if ( $n ) { $tab( $k, $label, $n ); }
	}
	$tn = isset( $counts->trash ) ? (int) $counts->trash : 0;
	if ( $tn || $trash ) { $tab( 'trash', 'سلة المهملات', $tn ); }
	echo '</nav>';

	$miss = array( 'broken' => 'روابطها معطلة', 'duration' => 'بلا مدة', 'cat' => 'بلا تصنيف' );
	if ( $S['miss'] !== '' ) { echo '<p class="sdp-note">تعرض الآن: ' . esc_html( $t['plural'] . ' ' . $miss[ $S['miss'] ] ) . '. <a href="' . esc_url( sdp_url( 'c_' . $pt ) ) . '">عرض الكل</a></p>'; }
	if ( ! $wq->have_posts() ) {
		echo '<section class="sdp-card sdp-empty"><p>' . esc_html( $trash ? 'سلة المهملات فارغة.' : ( $S['q'] !== '' || $S['cat'] || $S['m'] !== '' || $S['miss'] !== '' ? 'لا نتائج لهذا البحث أو التصفية.' : 'لا يوجد شيء هنا بعد.' ) ) . '</p></section>';
		return;
	}
	$statuses = sdp_statuses();
	$audio    = in_array( $pt, array( 'episode', 'mushaf_track' ), true );
	$here     = sdp_list_url( $pt, $S );

	/* الإجراءات الجماعية */
	echo '<form class="sdp-bulk" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-sdp-bulk>';
	echo '<input type="hidden" name="action" value="sdp_bulk"><input type="hidden" name="pt" value="' . esc_attr( $pt ) . '"><input type="hidden" name="sdp_return" value="' . esc_attr( $here ) . '">';
	wp_nonce_field( 'sdp_bulk_' . $pt, '_sdpnonce', false );
	echo '<div class="sdp-bulkbar"><label class="sdp-check"><input type="checkbox" data-sdp-all> <span>تحديد الكل</span></label><select name="bulk" class="sdp-sel"><option value="">إجراء جماعي…</option>';
	if ( $trash ) {
		echo '<option value="untrash">استعادة</option><option value="delete">حذف نهائي</option>';
	} else {
		echo '<option value="trash">نقل إلى سلة المهملات</option>';
		echo '<optgroup label="تغيير الحالة">';
		if ( current_user_can( $o->cap->publish_posts ) ) { echo '<option value="status_publish">منشور</option>'; }
		echo '<option value="status_pending">بانتظار المراجعة</option><option value="status_draft">مسودة</option></optgroup>';
	}
	echo '</select><button type="submit" class="sdp-btn">تطبيق</button><span class="sdp-muted" data-sdp-sel></span></div>';

	echo '<div class="sdp-items">';
	foreach ( $wq->posts as $p ) {
		$thumb = sdp_item_thumb( $p );
		$edit  = current_user_can( 'edit_post', $p->ID );
		$del   = current_user_can( 'delete_post', $p->ID );
		$title = get_the_title( $p ) !== '' ? get_the_title( $p ) : '(بلا عنوان)';
		$cats  = $t['tax'] ? get_the_terms( $p, $t['tax'] ) : array();
		$meta  = array( get_the_date( 'j F Y', $p ) );
		if ( $audio ) {
			$meta[] = (string) get_post_meta( $p->ID, '_sada_duration', true );
			$meta[] = $pt === 'episode' ? (string) get_post_meta( $p->ID, '_sada_program', true ) : ( sada_track_type( $p->ID ) !== '' ? sada_mushaf_types()[ sada_track_type( $p->ID ) ] : '' );
			$meta[] = number_format_i18n( (int) get_post_meta( $p->ID, '_sada_plays', true ) ) . ' استماع';
		} else {
			foreach ( array( '_sada_time', '_sada_role', '_sada_label' ) as $k ) { $meta[] = (string) get_post_meta( $p->ID, $k, true ); }
			$meta[] = 'الترتيب: ' . number_format_i18n( (int) $p->menu_order );
		}
		$link  = ( $edit && ! $trash ) ? sdp_editor_url( $pt, $p->ID ) : '';
		echo '<article class="sdp-item' . ( $trash ? ' is-trash' : '' ) . '">';
		echo '<label class="sdp-item__chk">' . ( ( $edit || $del ) ? '<input type="checkbox" name="ids[]" value="' . (int) $p->ID . '" aria-label="' . esc_attr( 'تحديد ' . $title ) . '">' : '' ) . '</label>';
		$img = $thumb !== '' ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy">' : '<span class="dashicons dashicons-' . esc_attr( sdp_editor_types()[ $pt ]['icon'] ) . '"></span>';
		echo $link !== '' ? '<a class="sdp-item__img" href="' . esc_url( $link ) . '">' . $img . '</a>' : '<span class="sdp-item__img">' . $img . '</span>'; // phpcs:ignore -- مهرَّب أعلاه
		echo '<div class="sdp-item__body"><h3>' . ( $link !== '' ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) );
		if ( $p->post_status !== 'publish' && ! $trash ) { echo ' <span class="sdp-badge sdp-badge--' . esc_attr( $p->post_status ) . '">' . esc_html( isset( $statuses[ $p->post_status ] ) ? $statuses[ $p->post_status ] : $p->post_status ) . '</span>'; }
		if ( $p->post_password !== '' ) { echo ' <span class="sdp-badge">محمي بكلمة مرور</span>'; }
		if ( $audio && get_post_meta( $p->ID, '_sada_link_status', true ) === 'broken' ) { echo ' <span class="sdp-badge sdp-badge--broken" title="' . esc_attr( (string) get_post_meta( $p->ID, '_sada_link_error', true ) ) . '">الرابط معطّل</span>'; }
		echo '</h3><p class="sdp-item__meta">';
		foreach ( array_filter( $meta, 'strlen' ) as $x ) { echo '<span>' . esc_html( $x ) . '</span>'; }
		if ( $cats && ! is_wp_error( $cats ) ) {
			$cl = array();
			foreach ( $cats as $c ) { $cl[] = '<a href="' . esc_url( sdp_list_url( $pt, $S, array( 'cat' => (int) $c->term_id, 'pg' => 1 ) ) ) . '">' . esc_html( $c->name ) . '</a>'; }
			echo '<span class="sdp-item__cats">' . implode( '، ', $cl ) . '</span>'; // phpcs:ignore -- مهرَّب أعلاه
		}

		echo '</p></div><div class="sdp-item__act">';
		if ( $trash ) {
			if ( $del ) {
				echo '<a class="sdp-btn" href="' . esc_url( sdp_post_action_url( 'untrash', $p->ID, $here ) ) . '">استعادة</a>';
				echo '<a class="sdp-btn sdp-btn--danger" href="' . esc_url( sdp_post_action_url( 'delete', $p->ID, $here ) ) . '" data-sdp-confirm="' . esc_attr( 'حذف «' . $title . '» نهائيًا؟ لا يمكن التراجع عن هذا.' ) . '">حذف نهائي</a>';
			}
		} else {
			if ( $edit ) { echo '<a class="sdp-btn" href="' . esc_url( sdp_editor_url( $pt, $p->ID ) ) . '">تعديل</a>'; }
			if ( $pt === 'episode' ) { echo '<a class="sdp-btn sdp-btn--ghost" href="' . esc_url( $p->post_status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '" target="_blank" rel="noopener">' . ( $p->post_status === 'publish' ? 'عرض' : 'معاينة' ) . '</a>'; }
			if ( $audio && $p->post_status === 'pending' && $edit && sada_can_publish( $pt ) ) { echo '<a class="sdp-btn sdp-btn--primary" href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'sada_quick_publish', 'id' => $p->ID, 'sdp_return' => rawurlencode( $here ) ), admin_url( 'admin-post.php' ) ), 'sada_quick_publish_' . $p->ID ) ) . '">نشر</a>'; }
			if ( $audio ) { echo sdp_check_button( $p->ID ); } // phpcs:ignore -- مهرَّب داخل الدالة
			if ( $del ) { echo '<a class="sdp-btn sdp-btn--danger" href="' . esc_url( sdp_trash_url( $p->ID, 'c_' . $pt ) ) . '" data-sdp-confirm="' . esc_attr( 'نقل «' . $title . '» إلى سلة المهملات؟' ) . '">حذف</a>'; }
		}
		echo '</div></article>';
	}
	echo '</div></form>';
	if ( $wq->max_num_pages > 1 ) {
		echo '<nav class="sdp-pages">';
		for ( $i = 1; $i <= $wq->max_num_pages; $i++ ) {
			echo $i === $S['pg'] ? '<span class="on">' . (int) $i . '</span>' : '<a href="' . esc_url( sdp_list_url( $pt, $S, array( 'pg' => $i ) ) ) . '">' . (int) $i . '</a>'; // phpcs:ignore
		}
		echo '</nav>';
	}
}

/** آخر ما عُدِّل (في «نظرة عامة») */
function sdp_editor_recent() {
	$types = array();
	foreach ( sdp_editor_types() as $pt => $t ) { $o = get_post_type_object( $pt ); if ( $o && current_user_can( $o->cap->edit_posts ) ) { $types[] = $pt; } }
	if ( ! $types ) { return; }
	$args = array( 'post_type' => $types, 'post_status' => array_keys( sdp_statuses() ), 'posts_per_page' => 8, 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true );
	if ( ! current_user_can( 'edit_others_posts' ) ) { $args['author'] = get_current_user_id(); }
	$ps = get_posts( $args );
	if ( ! $ps ) { return; }
	$t = sdp_editor_types(); $st = sdp_statuses();
	echo '<section class="sdp-card"><header class="sdp-card__head"><h2>آخر ما عُدِّل</h2></header><ul class="sdp-linklist">';
	foreach ( $ps as $p ) {
		if ( ! current_user_can( 'edit_post', $p->ID ) ) { continue; }
		echo '<li><a href="' . esc_url( sdp_editor_url( $p->post_type, $p->ID ) ) . '"><span><small class="sdp-type">' . esc_html( $t[ $p->post_type ]['single'] ) . '</small> ' . esc_html( get_the_title( $p ) !== '' ? get_the_title( $p ) : '(بلا عنوان)' ) . ( $p->post_status !== 'publish' ? ' <small class="sdp-badge">' . esc_html( isset( $st[ $p->post_status ] ) ? $st[ $p->post_status ] : $p->post_status ) . '</small>' : '' ) . '</span><span class="sdp-muted">' . esc_html( human_time_diff( (int) get_post_timestamp( $p, 'modified' ), time() ) ) . '</span></a></li>';
	}
	echo '</ul></section>';
}

/* ---------- حقل رابط مع مكتبة الوسائط ---------- */
function sdp_url_field( $name, $value, $label, $pick = '' ) {
	echo '<div class="sdp-field sdp-span2"><label class="sdp-label" for="sdp-u-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label><div class="sdp-urlpick">';
	echo '<input type="url" dir="ltr" id="sdp-u-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="https://">';
	if ( $pick !== '' ) { echo '<button type="button" class="sdp-btn sdp-btn--ghost" data-sdp-pickurl data-type="' . esc_attr( $pick ) . '">اختيار ملف</button>'; }
	echo '</div></div>';
}

/* ---------- المحرر ---------- */
function sdp_editor_form( $pt, $id ) {
	$t = sdp_editor_types()[ $pt ];
	$o = get_post_type_object( $pt );
	$p = $id ? get_post( $id ) : null;
	if ( $id && ( ! $p || $p->post_type !== $pt ) ) { echo '<section class="sdp-card"><p>العنصر غير موجود.</p></section>'; return; }
	if ( $p ? ! current_user_can( 'edit_post', $id ) : ! current_user_can( $o->cap->create_posts ) ) { echo '<section class="sdp-card"><p>لا تملك صلاحية تحرير هذا العنصر.</p></section>'; return; }
	if ( $p && $p->post_status !== 'auto-draft' && ! isset( sdp_statuses()[ $p->post_status ] ) ) {
		echo '<section class="sdp-card"><p>' . esc_html( $p->post_status === 'trash' ? 'هذا العنصر في سلة المهملات. استعده أولًا ثم حرّره.' : 'حالة هذا العنصر غير مدعومة في هذا المحرر.' ) . '</p>';
		if ( $p->post_status === 'trash' && current_user_can( 'delete_post', $p->ID ) ) { echo '<p><a class="sdp-btn sdp-btn--primary" href="' . esc_url( sdp_post_action_url( 'untrash', $p->ID, sdp_editor_url( $pt, $p->ID ) ) ) . '">استعادة العنصر</a></p>'; }
		echo '</section>';
		return;
	}
	/* قفل التحرير كما في ووردبريس: تنبيه إن كان غيرك يحرره الآن، ثم يُسجَّل أنك تحرره */
	if ( $p ) {
		require_once ABSPATH . 'wp-admin/includes/post.php';
		$lock = wp_check_post_lock( $p->ID );
		$lu = $lock ? get_userdata( $lock ) : null;
		echo '<div class="sdp-flash sdp-flash--error" role="alert" data-sdp-lockmsg' . ( $lock ? '' : ' hidden' ) . '><span data-sdp-lockwho>' . esc_html( $lock ? ( $lu ? $lu->display_name : 'مستخدم آخر' ) : '' ) . '</span> يحرر هذا العنصر الآن؛ إن حفظت فقد تُستبدل تعديلاته. <button type="button" class="sdp-btn sdp-btn--ghost" data-sdp-take>تولّي التحرير</button></div>';
		if ( ! $lock ) { wp_set_post_lock( $p->ID ); }
	}
	$audio  = in_array( $pt, array( 'episode', 'mushaf_track' ), true );
	$meta   = function ( $k ) use ( $id ) { return $id ? (string) get_post_meta( $id, $k, true ) : ''; };
	$status = $p ? $p->post_status : 'draft';
	$canpub = current_user_can( $o->cap->publish_posts );
	$ret    = sdp_url( 'c_' . $pt );

	echo '<div class="sdp-crumbs"><a href="' . esc_url( $ret ) . '"><span class="dashicons dashicons-arrow-right-alt2"></span> ' . esc_html( $t['plural'] ) . '</a>';
	echo '<b>' . esc_html( $p ? 'تعديل ' . $t['single'] : $t['add'] ) . '</b></div>';

	echo '<form class="sdp-editor" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-sdp-editor' . ( $p ? ' data-id="' . (int) $p->ID . '" data-lock="' . esc_attr( wp_create_nonce( 'sdp_lock_' . (int) $p->ID ) ) . '"' : '' ) . ' data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="sdp_item_save"><input type="hidden" name="pt" value="' . esc_attr( $pt ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
	wp_nonce_field( 'sdp_item_' . $pt . '_' . (int) $id, '_sdpnonce' );
	echo '<div class="sdp-editor__main">';

	/* العنوان والرابط */
	echo '<section class="sdp-card"><div class="sdp-field"><input class="sdp-title" type="text" name="title" value="' . esc_attr( $p ? $p->post_title : '' ) . '" placeholder="' . esc_attr( 'عنوان ' . $t['single'] ) . '" required></div>';
	if ( $pt === 'episode' && $p && $p->post_status !== 'auto-draft' ) {
		$link = get_permalink( $p );
		echo '<div class="sdp-field sdp-slug"><label class="sdp-label">الرابط</label><div class="sdp-urlpick"><span class="sdp-slug__base" dir="ltr">' . esc_html( preg_replace( '#[^/]+/?$#', '', (string) $link ) ) . '</span><input type="text" dir="ltr" name="slug" value="' . esc_attr( urldecode( $p->post_name ) ) . '"></div></div>';
	}
	echo '</section>';

	/* حقول القسم */
	echo '<section class="sdp-card"><header class="sdp-card__head"><h2>' . esc_html( 'بيانات ' . $t['single'] ) . '</h2></header><div class="sdp-grid">';
	wp_nonce_field( 'sada_save', 'sada_nonce', false );
	$picks = array( '_sada_audio' => 'audio', '_sada_audio2' => 'audio', '_sada_url' => '' );
	foreach ( sada_fields()[ $pt ] as $k => $label ) {
		if ( isset( $picks[ $k ] ) ) { sdp_url_field( $k, $meta( $k ), $label, $picks[ $k ] ); continue; }
		echo '<div class="sdp-field"><label class="sdp-label" for="sdp-x' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label><input type="text" id="sdp-x' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( $meta( $k ) ) . '"' . ( $k === '_sada_program' ? ' list="sdp-programs" autocomplete="off"' : '' ) . '></div>';
	}
	if ( $pt === 'episode' ) {
		global $wpdb;
		echo '<datalist id="sdp-programs">';
		foreach ( (array) $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_sada_program' AND meta_value <> '' ORDER BY meta_value ASC LIMIT 50" ) as $x ) { echo '<option value="' . esc_attr( $x ) . '">'; }
		echo '</datalist>';
	}
	if ( $pt === 'mushaf_track' ) {
		wp_nonce_field( 'sada_track_type', 'sada_track_type_nonce', false );
		echo '<div class="sdp-field"><label class="sdp-label" for="sdp-mtype">نوع المصحف</label>' . sada_mushaf_type_select( 'sada_track_type', $p ? sada_track_type( $id ) : '', 'sdp-mtype' ) . '</div>'; // phpcs:ignore -- مهرَّب داخل الدالة
	}
	if ( post_type_supports( $pt, 'page-attributes' ) ) { echo '<div class="sdp-field"><label class="sdp-label" for="sdp-order">الترتيب (الأصغر أولًا)</label><input type="number" id="sdp-order" name="menu_order" value="' . (int) ( $p ? $p->menu_order : 0 ) . '"></div>'; }
	echo '</div>';
	if ( $audio ) {
		echo '<p class="sdp-desc" style="margin-top:12px">الرابط الاحتياطي: انسخ الملف في درايف وشارك النسخة «لأي شخص لديه الرابط». إن توقفت إحدى النسختين انتقل المشغّل إلى الأخرى تلقائيًا.</p>';
		if ( $p && get_post_meta( $id, '_sada_link_status', true ) === 'broken' ) { echo '<p class="sdp-note">الرابط معطّل: ' . esc_html( (string) get_post_meta( $id, '_sada_link_error', true ) ) . '</p>'; }
		if ( $p && $p->post_status === 'publish' ) { echo '<p>' . sdp_check_button( $id ) . '</p>'; } // phpcs:ignore -- مهرَّب داخل الدالة
	}
	echo '</section>';

	/* النص والوصف القصير: لما يدعمه النوع */
	if ( post_type_supports( $pt, 'editor' ) ) {
		echo '<section class="sdp-card"><header class="sdp-card__head"><h2>' . esc_html( $t['body'] ) . '</h2></header>';
		wp_editor( $p ? $p->post_content : '', 'sdpcontent', array( 'wpautop' => ! has_blocks( $p ? $p->post_content : '' ), 'textarea_name' => 'content', 'textarea_rows' => 8, 'media_buttons' => current_user_can( 'upload_files' ), 'editor_height' => 220 ) );
		echo '</section>';
	}
	if ( post_type_supports( $pt, 'excerpt' ) ) {
		echo '<section class="sdp-card"><header class="sdp-card__head"><h2>الوصف القصير</h2><p>يظهر في نتائج البحث ومعاينة المشاركة.</p></header><div class="sdp-field"><textarea name="excerpt" rows="3" aria-label="الوصف القصير">' . esc_textarea( $p ? $p->post_excerpt : '' ) . '</textarea></div></section>';
	}
	echo '</div>';

	/* العمود الجانبي */
	echo '<aside class="sdp-editor__side">';
	echo '<section class="sdp-card sdp-publish"><header class="sdp-card__head"><h2>النشر</h2></header>';
	echo '<div class="sdp-field"><label class="sdp-label">الحالة</label><select name="status">';
	foreach ( sdp_statuses() as $k => $label ) {
		if ( $k === 'future' && $status !== 'future' ) { continue; }
		if ( $k === 'private' ) { continue; } /* «خاص» من «الظهور» أدناه */
		if ( in_array( $k, array( 'publish', 'private', 'future' ), true ) && ! $canpub && $status !== $k ) { continue; }
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $status === 'auto-draft' ? 'draft' : ( $status === 'private' ? 'publish' : $status ), $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></div>';
	$date = $p && $p->post_status !== 'auto-draft' && $p->post_date_gmt !== '0000-00-00 00:00:00' ? mysql2date( 'Y-m-d\TH:i', $p->post_date ) : '';
	echo '<div class="sdp-field"><label class="sdp-label">تاريخ النشر</label><input type="datetime-local" name="date" value="' . esc_attr( $date ) . '"><input type="hidden" name="date_orig" value="' . esc_attr( $date ) . '"><p class="sdp-desc">فارغ = الآن. تاريخ لاحق يجعله مجدولًا.</p></div>';
	/* الظهور: عام، أو محمي بكلمة مرور، أو خاص (للمحررين القادرين على النشر، كما في ووردبريس) */
	$vis = $p && $p->post_status === 'private' ? 'private' : ( $p && $p->post_password !== '' ? 'password' : 'public' );
	echo '<div class="sdp-field sdp-vis" data-sdp-vis><span class="sdp-label">الظهور</span>';
	echo '<label class="sdp-check"><input type="radio" name="vis" value="public"' . checked( $vis, 'public', false ) . '> <span>عام</span></label>';
	echo '<label class="sdp-check"><input type="radio" name="vis" value="password"' . checked( $vis, 'password', false ) . '> <span>محمي بكلمة مرور</span></label>';
	echo '<input type="text" name="post_password" maxlength="255" value="' . esc_attr( $p ? $p->post_password : '' ) . '" placeholder="كلمة المرور" data-sdp-pass' . ( $vis === 'password' ? '' : ' hidden' ) . '>';
	if ( $canpub || $vis === 'private' ) { echo '<label class="sdp-check"><input type="radio" name="vis" value="private"' . checked( $vis, 'private', false ) . '> <span>خاص (للمحررين فقط)</span></label>'; }
	echo '</div>';
	/* حساب الكاتب في ووردبريس: لمن يحرر محتوى غيره */
	if ( current_user_can( $o->cap->edit_others_posts ) ) {
		$cur_author = $p ? (int) $p->post_author : get_current_user_id();
		echo '<div class="sdp-field"><label class="sdp-label" for="sdp-author">حساب الناشر</label>';
		echo wp_dropdown_users( array( 'capability' => array( $o->cap->edit_posts ), 'name' => 'post_author', 'id' => 'sdp-author', 'selected' => $cur_author, 'include_selected' => true, 'echo' => 0, 'class' => 'sdp-sel' ) ); // phpcs:ignore -- مخرجات ووردبريس
		echo '</div>';
	}
	echo '<div class="sdp-publish__btns"><button type="submit" class="sdp-btn sdp-btn--primary" name="go" value="save">' . ( $p && $status === 'publish' ? 'تحديث' : 'حفظ' ) . '</button>';
	if ( ! $p || $status !== 'publish' ) { echo '<button type="submit" class="sdp-btn sdp-btn--gold" name="go" value="publish">' . ( $canpub ? 'نشر' : 'إرسال للمراجعة' ) . '</button>'; }
	echo '</div>';
	if ( $p ) {
		echo '<p class="sdp-publish__links">';
		if ( $pt === 'episode' ) { echo '<a href="' . esc_url( $status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span> ' . ( $status === 'publish' ? 'عرض في الموقع' : 'معاينة' ) . '</a>'; }
		if ( current_user_can( 'delete_post', $id ) ) { echo '<a class="sdp-danger" href="' . esc_url( sdp_trash_url( $id, 'c_' . $pt ) ) . '" data-sdp-confirm="نقل هذا العنصر إلى سلة المهملات؟"><span class="dashicons dashicons-trash"></span> نقل إلى المهملات</a>'; }
		echo '</p>';
		echo '<p class="sdp-desc">آخر تعديل: ' . esc_html( get_the_modified_date( 'j F Y، H:i', $p ) ) . '</p>';
		$revs = wp_get_post_revisions( $p->ID, array( 'fields' => 'ids' ) );
		if ( $revs && post_type_supports( $pt, 'revisions' ) ) {
			echo '<p class="sdp-publish__links"><a href="' . esc_url( sdp_url( 'c_' . $pt, array( 'go' => rawurlencode( 'revision.php?revision=' . (int) reset( $revs ) ) ) ) ) . '"><span class="dashicons dashicons-backup"></span> ' . esc_html( 'المراجعات (' . number_format_i18n( count( $revs ) ) . ')' ) . '</a></p>';
		}
	}
	echo '</section>';

	/* الصورة البارزة */
	if ( post_type_supports( $pt, 'thumbnail' ) ) {
	$tid = $p ? (int) get_post_thumbnail_id( $p ) : 0;
	$turl = $tid ? (string) wp_get_attachment_image_url( $tid, 'medium' ) : '';
	echo '<section class="sdp-card"><header class="sdp-card__head"><h2>' . esc_html( $pt === 'platform' ? 'شعار الشريك' : ( $pt === 'host' ? 'صورة المقدم' : 'الصورة البارزة' ) ) . '</h2></header>';
	echo '<div class="sdp-media" data-sdp-media data-store="id"><input type="hidden" name="thumb" value="' . (int) $tid . '"><img src="' . esc_url( $turl ) . '" alt=""' . ( $turl ? '' : ' hidden' ) . '>';
	echo '<button type="button" class="sdp-btn" data-sdp-pick>اختيار صورة</button> <button type="button" class="sdp-btn sdp-btn--ghost" data-sdp-remove' . ( $turl ? '' : ' hidden' ) . '>إزالة</button></div></section>';
	}

	/* التصنيف أو القارئ */
	$tax = $t['tax'] ? get_taxonomy( $t['tax'] ) : null;
	if ( $tax && current_user_can( $tax->cap->assign_terms ) ) {
		$sel = $p ? wp_get_post_terms( $id, $t['tax'], array( 'fields' => 'ids' ) ) : array();
		$sel = is_wp_error( $sel ) ? array() : array_map( 'intval', $sel );
		echo '<section class="sdp-card"><header class="sdp-card__head"><h2>' . esc_html( $t['taxl'] ) . '</h2></header><div class="sdp-cats">';
		echo '<input type="hidden" name="cats_shown" value="1">';
		sdp_cat_tree( $t['tax'], 0, $sel, 0 );
		echo '</div>';
		if ( current_user_can( $tax->cap->edit_terms ) ) {
			echo '<div class="sdp-addcat" data-sdp-addcat data-tax="' . esc_attr( $t['tax'] ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'sdp_add_cat' ) ) . '"><input type="text" name="new_cat" placeholder="' . esc_attr( $pt === 'mushaf_track' ? 'إضافة قارئ جديد' : 'إضافة تصنيف جديد' ) . '"><button type="button" class="sdp-btn sdp-btn--ghost" data-sdp-addcat-btn>إضافة</button></div>';
		}
		echo '</section>';
	}
	echo '</aside></form>';
}

function sdp_cat_tree( $tax, $parent, $sel, $depth ) {
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'parent' => $parent, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) || ! $terms || $depth > 30 ) { return; }
	foreach ( $terms as $term ) {
		echo '<label class="sdp-check" style="padding-inline-start:' . (int) ( $depth * 18 ) . 'px"><input type="checkbox" name="cats[]" value="' . (int) $term->term_id . '"' . checked( in_array( (int) $term->term_id, $sel, true ), true, false ) . '> <span>' . esc_html( $term->name ) . '</span></label>';
		sdp_cat_tree( $tax, (int) $term->term_id, $sel, $depth + 1 );
	}
}

/* ---------- الحفظ ---------- */
add_action( 'admin_post_sdp_item_save', function () {
	$types = sdp_editor_types();
	$pt    = isset( $_POST['pt'] ) ? sanitize_key( wp_unslash( $_POST['pt'] ) ) : '';
	$id    = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! isset( $types[ $pt ] ) || ! sdp_can() ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sdp_item_' . $pt . '_' . $id, '_sdpnonce' );
	if ( $id && get_post_status( $id ) && get_post_status( $id ) !== 'auto-draft' && ! isset( sdp_statuses()[ get_post_status( $id ) ] ) ) { wp_die( 'هذا العنصر في سلة المهملات أو بحالة غير مدعومة هنا.', '', array( 'response' => 409 ) ); }
	$o = get_post_type_object( $pt );
	if ( $id ) {
		$p = get_post( $id );
		if ( ! $p || $p->post_type !== $pt || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'لا تملك صلاحية تحرير هذا العنصر.', '', array( 'response' => 403 ) ); }
	} elseif ( ! current_user_can( $o->cap->create_posts ) ) {
		wp_die( 'لا تملك صلاحية الإضافة هنا.', '', array( 'response' => 403 ) );
	}
	$in   = function ( $k ) { return isset( $_POST[ $k ] ) && ! is_array( $_POST[ $k ] ) ? (string) wp_unslash( $_POST[ $k ] ) : ''; };
	$tx   = $types[ $pt ]['tax'];

	/* الحالة: من لا يملك النشر يرسل للمراجعة */
	$status = $in( 'status' );
	if ( ! isset( sdp_statuses()[ $status ] ) ) { $status = 'draft'; }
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
	/* ما لا يعرضه محرر هذا النوع لا يُمسّ */
	if ( ! isset( $_POST['content'] ) ) { unset( $arr['post_content'] ); }
	if ( ! isset( $_POST['excerpt'] ) ) { unset( $arr['post_excerpt'] ); }
	if ( isset( $_POST['menu_order'] ) && post_type_supports( $pt, 'page-attributes' ) ) { $arr['menu_order'] = (int) $_POST['menu_order']; }
	if ( $pt === 'mushaf_track' ) { $arr['post_title'] = wp_slash( sada_surah_title( sanitize_text_field( $in( 'title' ) ) ) ); } /* رقم السورة وحده يصير اسمها، كما في صفحة الإضافة */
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
		sdp_flash( array( 'error', 'تعذّر الحفظ: ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'خطأ غير معروف' ) ) );
		wp_safe_redirect( sdp_editor_url( $pt, $id ? $id : 'new' ) );
		exit;
	}
	$id = (int) $r;

	/* الصورة البارزة */
	$tid = absint( $in( 'thumb' ) );
	if ( ! isset( $_POST['thumb'] ) ) { $tid = 0; }
	elseif ( $tid && wp_attachment_is_image( $tid ) ) { set_post_thumbnail( $id, $tid ); } elseif ( ! $tid ) { delete_post_thumbnail( $id ); }

	/* التصنيف أو القارئ: بصلاحية الإسناد. حقول الصوت حفظها sada_save_meta مع save_post */
	$tax = $tx ? get_taxonomy( $tx ) : null;
	if ( $tax && isset( $_POST['cats_shown'] ) && current_user_can( $tax->cap->assign_terms ) ) {
		$cats = isset( $_POST['cats'] ) && is_array( $_POST['cats'] ) ? array_filter( array_map( 'absint', wp_unslash( $_POST['cats'] ) ) ) : array();
		$cats = array_values( array_filter( $cats, function ( $c ) use ( $tx ) { return term_exists( $c, $tx ); } ) );
		$nc = sanitize_text_field( $in( 'new_cat' ) ); /* بلا جافاسكربت: الجديد يُضاف عند الحفظ */
		if ( $nc !== '' && current_user_can( $tax->cap->edit_terms ) ) {
			$ex = term_exists( $nc, $tx );
			if ( ! $ex ) { $ex = wp_insert_term( $nc, $tx ); }
			if ( ! is_wp_error( $ex ) && $ex ) { $cats[] = (int) ( is_array( $ex ) ? $ex['term_id'] : $ex ); }
		}
		wp_set_object_terms( $id, $cats, $tx );
	}

	$now = get_post_status( $id );
	$msg = $now === 'publish' ? 'نُشر وحُفظ.' : ( $now === 'future' ? 'جُدول للنشر.' : ( $now === 'pending' ? 'أُرسل للمراجعة.' : 'حُفظ.' ) );
	sdp_flash( array( 'ok', $msg ) );
	wp_safe_redirect( sdp_editor_url( $pt, $id ) );
	exit;
} );

/* ---------- الحذف (إلى سلة المهملات) ---------- */
function sdp_trash_url( $id, $back ) {
	return add_query_arg( array( 'action' => 'sdp_item_trash', 'id' => (int) $id, 'back' => sanitize_key( $back ), '_sdpnonce' => wp_create_nonce( 'sdp_trash_' . (int) $id ) ), admin_url( 'admin-post.php' ) );
}
add_action( 'admin_post_sdp_item_trash', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'sdp_trash_' . $id, '_sdpnonce' );
	if ( ! $id || ! sdp_can() || ! current_user_can( 'delete_post', $id ) ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	$t = get_the_title( $id );
	$ok = (bool) wp_trash_post( $id );
	sdp_flash( $ok ? array( 'ok', 'نُقل «' . $t . '» إلى سلة المهملات.' ) : array( 'error', 'تعذّر الحذف.' ) );
	$back = isset( $_GET['back'] ) ? sanitize_key( wp_unslash( $_GET['back'] ) ) : 'overview';
	wp_safe_redirect( sdp_url( $back ) );
	exit;
} );

/* ---------- سلة المهملات: استعادة وحذف نهائي ---------- */
function sdp_post_action_url( $act, $id, $back ) {
	return add_query_arg( array( 'action' => 'sdp_item_' . $act, 'id' => (int) $id, 'sdp_return' => rawurlencode( $back ), '_sdpnonce' => wp_create_nonce( 'sdp_' . $act . '_' . (int) $id ) ), admin_url( 'admin-post.php' ) );
}
/** وجهة الرجوع من رابط GET: داخل اللوحة فقط */
function sdp_get_return( $fallback ) {
	$r = isset( $_GET['sdp_return'] ) ? esc_url_raw( wp_unslash( $_GET['sdp_return'] ) ) : '';
	return ( $r !== '' && strpos( $r, sdp_url() ) === 0 ) ? $r : $fallback;
}
foreach ( array( 'untrash', 'delete' ) as $sdp_act ) {
	add_action( 'admin_post_sdp_item_' . $sdp_act, function () use ( $sdp_act ) {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'sdp_' . $sdp_act . '_' . $id, '_sdpnonce' );
		$p = $id ? get_post( $id ) : null;
		if ( ! $p || ! sdp_can() || ! isset( sdp_editor_types()[ $p->post_type ] ) || ! current_user_can( 'delete_post', $id ) ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
		if ( $p->post_status !== 'trash' ) { wp_die( 'العنصر ليس في سلة المهملات.', '', array( 'response' => 409 ) ); }
		$t  = get_the_title( $p );
		$ok = $sdp_act === 'untrash' ? (bool) wp_untrash_post( $id ) : (bool) wp_delete_post( $id, true );
			sdp_flash( $ok ? array( 'ok', $sdp_act === 'untrash' ? 'استُعيد «' . $t . '» (مسودة).' : 'حُذف «' . $t . '» نهائيًا.' ) : array( 'error', 'تعذّر تنفيذ الإجراء.' ) );
		wp_safe_redirect( sdp_get_return( sdp_url( 'c_' . $p->post_type ) ) );
		exit;
	} );
}

/* ---------- الإجراءات الجماعية ---------- */
add_action( 'admin_post_sdp_bulk', function () {
	$types = sdp_editor_types();
	$pt    = isset( $_POST['pt'] ) ? sanitize_key( wp_unslash( $_POST['pt'] ) ) : '';
	if ( ! isset( $types[ $pt ] ) || ! sdp_can() ) { wp_die( 'غير مصرّح.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sdp_bulk_' . $pt, '_sdpnonce' );
	$back = sdp_return_url( sdp_url( 'c_' . $pt ) );
	$act  = isset( $_POST['bulk'] ) ? sanitize_key( wp_unslash( $_POST['bulk'] ) ) : '';
	$ids  = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_slice( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['ids'] ) ) ) ), 0, 200 ) : array();
	$o    = get_post_type_object( $pt );
	$okacts = array( 'trash', 'untrash', 'delete', 'status_publish', 'status_pending', 'status_draft' );
	if ( ! $ids || ! in_array( $act, $okacts, true ) ) { sdp_flash( array( 'error', 'اختر عناصر وإجراءً أولًا.' ) ); wp_safe_redirect( $back ); exit; }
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
		}
		$ok ? $done++ : $skip++;
	}
	sdp_flash( array( $done ? 'ok' : 'error', 'نُفّذ الإجراء على ' . $done . ' عنصر' . ( $skip ? '، وتُخطّي ' . $skip . ' (بلا صلاحية أو حالة غير مناسبة).' : '.' ) ) );
	wp_safe_redirect( $back );
	exit;
} );

/* ---------- قفل التحرير: تجديد كل دقيقتين وتولّي التحرير ---------- */
add_action( 'wp_ajax_sdp_lock', function () {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_ajax_referer( 'sdp_lock_' . $id, 'nonce' );
	$p = $id ? get_post( $id ) : null;
	if ( ! $p || ! sdp_can() || ! isset( sdp_editor_types()[ $p->post_type ] ) || ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error( null, 403 ); }
	require_once ABSPATH . 'wp-admin/includes/post.php';
	$other = wp_check_post_lock( $id );
	if ( $other && empty( $_POST['take'] ) ) { $u = get_userdata( $other ); wp_send_json_success( array( 'other' => $u ? $u->display_name : 'مستخدم آخر' ) ); }
	wp_set_post_lock( $id );
	wp_send_json_success( array( 'other' => '' ) );
} );

/* ---------- إضافة تصنيف جديد من المحرر ---------- */
add_action( 'wp_ajax_sdp_add_cat', function () {
	check_ajax_referer( 'sdp_add_cat', 'nonce' );
	$tx  = isset( $_POST['tax'] ) ? sanitize_key( wp_unslash( $_POST['tax'] ) ) : '';
	$tax = in_array( $tx, array( 'episode_cat', 'mushaf_reciter' ), true ) ? get_taxonomy( $tx ) : null;
	if ( ! sdp_can() || ! $tax || ! current_user_can( $tax->cap->edit_terms ) || ! current_user_can( $tax->cap->assign_terms ) ) { wp_send_json_error( array( 'msg' => 'لا تملك صلاحية إضافة تصنيفات.' ), 403 ); }
	$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$parent = isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0;
	if ( $name === '' ) { wp_send_json_error( array( 'msg' => 'اكتب اسم التصنيف.' ) ); }
	if ( $parent && ! term_exists( $parent, $tx ) ) { $parent = 0; }
	$ex = term_exists( $name, $tx, $parent );
	if ( $ex ) { $tid = (int) ( is_array( $ex ) ? $ex['term_id'] : $ex ); }
	else {
		$r = wp_insert_term( $name, $tx, array( 'parent' => $parent ) );
		if ( is_wp_error( $r ) ) { wp_send_json_error( array( 'msg' => $r->get_error_message() ) ); }
		$tid = (int) $r['term_id'];
	}
	$t = get_term( $tid, $tx );
	wp_send_json_success( array( 'id' => $tid, 'name' => $t && ! is_wp_error( $t ) ? $t->name : $name ) );
} );

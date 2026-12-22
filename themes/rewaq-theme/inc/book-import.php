<?php
/**
 * استيراد «الكتب» من المقالات العادية إلى نوع rw_book: الكتب ← استيراد من المقالات.
 * - المصدر: تصنيف أو وسم من المقالات (مثل «كتب»)، أو كل المقالات التي تحتوي ملف كتاب.
 * - يستخرج روابط ملفات الكتب (PDF أو Google Drive أو المرفقات) من المحتوى ويجعل كل ملف إصدارًا في الكتاب.
 * - المؤلف من «كاتب المقالة» إن وُجد، والغلاف من الصورة البارزة، والملخّص يبقى كما هو.
 * - وضع «نسخ» (افتراضي): يبقى المقال الأصلي وينشأ كتاب جديد. وضع «تحويل»: يتحول المقال نفسه إلى كتاب.
 * - دفعات صغيرة متتابعة تلقائيًا، ويمكن إعادة التشغيل بأمان دون تكرار. المقالات التي بلا ملف كتاب تُتخطّى.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const RW_BI_BATCH = 20;

/** هل الرابط ملف كتاب؟ (PDF أو EPUB أو Drive) */
function rw_bi_is_book_url( $u ) {
	return (bool) preg_match( '~(\.(pdf|epub)(\?|#|$)|drive\.google\.com/(file/|open\?|uc\?)|docs\.google\.com/(document|presentation)/d/)~i', (string) $u );
}

function rw_bi_normalize_url( $u ) {
	$u = trim( html_entity_decode( (string) $u ) );
	if ( strpos( $u, '//' ) === 0 ) { $u = 'https:' . $u; }
	if ( preg_match( '~drive\.google\.com/file/d/([A-Za-z0-9_-]+)/preview~i', $u, $m ) ) { return 'https://drive.google.com/file/d/' . $m[1] . '/view'; }
	return esc_url_raw( $u );
}

/** روابط الكتب في المقال: المحتوى (روابط ووسوم تضمين) ثم المرفقات؛ بلا تكرار */
function rw_bi_find_files( $post ) {
	$c = (string) $post->post_content;
	$cands = array();
	if ( preg_match_all( '~<(?:a|iframe|embed|object|source)[^>]*\s(?:href|src|data)=["\']([^"\']+)["\']~i', $c, $m ) ) { $cands = array_merge( $cands, $m[1] ); }
	if ( preg_match_all( '~"url"\s*:\s*"([^"]+)"~i', $c, $m ) ) { $cands = array_merge( $cands, array_map( 'stripslashes', $m[1] ) ); } /* كتل ووردبريس (ملف/تضمين) */
	if ( preg_match_all( '~https?://[^\s"\'<>\]\)]+~i', $c, $m ) ) { $cands = array_merge( $cands, $m[0] ); }
	foreach ( get_children( array( 'post_parent' => $post->ID, 'post_type' => 'attachment', 'post_mime_type' => array( 'application/pdf', 'application/epub+zip' ), 'posts_per_page' => 20, 'orderby' => 'menu_order ID', 'order' => 'ASC' ) ) as $a ) {
		$cands[] = (string) wp_get_attachment_url( $a->ID );
	}
	$out = array(); $seen = array();
	foreach ( $cands as $u ) {
		$u = html_entity_decode( (string) $u );
		if ( $u === '' || ! rw_bi_is_book_url( $u ) ) { continue; }
		$n = rw_bi_normalize_url( $u );
		$k = function_exists( 'rw_drive_id' ) && rw_drive_id( $n ) !== '' ? 'd:' . rw_drive_id( $n ) : $n;
		if ( $n === '' || isset( $seen[ $k ] ) ) { continue; }
		$seen[ $k ] = true; $out[] = array( $n, $u );
		if ( count( $out ) >= 10 ) { break; }
	}
	return $out;
}

/** إزالة المشغّلات وروابط الملفات المنفردة من الوصف لئلا تتكرر مع زر التنزيل */
function rw_bi_clean_content( $content, array $files ) {
	$c = (string) $content;
	$c = preg_replace( '~<!--\s*wp:(?:file|embed|pdf)[^>]*-->.*?<!--\s*/wp:(?:file|embed|pdf)\s*-->~is', '', $c );
	$c = preg_replace( '~<iframe.*?</iframe>~is', '', $c );
	$c = preg_replace( '~<object.*?</object>~is', '', $c );
	$c = preg_replace( '~<embed[^>]*>~is', '', $c );
	$c = preg_replace( '~\[(?:pdf|embed|pdf-embedder)[^\]]*\](?:.*?\[/(?:pdf|embed)\])?~is', '', $c );
	foreach ( $files as $f ) {
		if ( $f[1] !== '' ) { $c = preg_replace( '~<a\s[^>]*href=["\']' . preg_quote( $f[1], '~' ) . '["\'][^>]*>.*?</a>~is', '', $c ); } /* رابط التنزيل المكرر */
		if ( $f[1] !== '' ) { $c = preg_replace( '~^\s*(?:<p>)?\s*' . preg_quote( $f[1], '~' ) . '\s*(?:</p>)?\s*$~mi', '', $c ); }
	}
	return trim( $c );
}

/** أول صورة في المحتوى (غلاف احتياطي حين لا توجد صورة بارزة) */
function rw_bi_first_image( $post ) {
	if ( preg_match( '~<img[^>]*\ssrc=["\']([^"\']+)["\']~i', (string) $post->post_content, $m ) ) {
		$u = html_entity_decode( $m[1] );
		return rw_is_image_url( $u ) ? esc_url_raw( $u ) : '';
	}
	return '';
}

/** معرّفات المقالات المصدر التي فيها ملف كتاب ولم تُستورد بعد. $src: '' (كل المقالات) أو 'taxonomy:term_id' */
function rw_bi_pending( $src, $mode ) {
	$args = array(
		'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'ASC', 'ignore_sticky_posts' => true, 'no_found_rows' => true, 'suppress_filters' => true,
	);
	if ( $src !== '' ) {
		$p = explode( ':', $src, 2 );
		if ( count( $p ) !== 2 || ! in_array( $p[0], array( 'category', 'post_tag' ), true ) ) { return array(); }
		$args['tax_query'] = array( array( 'taxonomy' => $p[0], 'field' => 'term_id', 'terms' => array( (int) $p[1] ), 'include_children' => true ) );
	}
	$posts = get_posts( $args );
	$done  = array();
	if ( $mode === 'copy' && $posts ) {
		global $wpdb;
		$done = array_map( 'intval', (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_rw_imported_from'" ) );
	}
	$ids = array();
	foreach ( $posts as $p ) {
		if ( in_array( (int) $p->ID, $done, true ) ) { continue; }
		if ( ! rw_bi_find_files( $p ) ) { continue; }
		$ids[] = (int) $p->ID;
	}
	return $ids;
}

/** استيراد مقال واحد؛ يعيد معرّف الكتاب أو 0 */
function rw_bi_import_one( $src_id, $mode, $force = false ) {
	$p = get_post( $src_id );
	if ( ! $p || $p->post_type !== 'post' ) { return 0; }
	$found = rw_bi_find_files( $p );
	if ( ! $found && ! $force ) { return 0; } /* $force: التحويل اليدوي من محرر المقالة يُسمح بلا ملف (تُضاف الإصدارات لاحقًا) */
	$content = rw_bi_clean_content( $p->post_content, $found );
	$cover   = has_post_thumbnail( $p->ID ) ? '' : rw_bi_first_image( $p ); /* الصورة البارزة هي الغلاف الأصلي */
	$files = array();
	foreach ( $found as $i => $f ) { $files[] = array( 'url' => $f[0], 'cover' => $i === 0 ? $cover : '', 'pages' => '', 'age' => '' ); }
	$author = function_exists( 'rw_art_meta' ) ? rw_art_meta( $p->ID, 'author' ) : '';

	if ( $mode === 'move' ) {
		$new = wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_type' => 'rw_book', 'post_content' => $content ) ), true );
		if ( is_wp_error( $new ) || ! $new ) { return 0; }
		$new = (int) $p->ID;
	} else {
		$new = wp_insert_post( wp_slash( array(
			'post_type' => 'rw_book', 'post_status' => $p->post_status === 'auto-draft' ? 'draft' : $p->post_status,
			'post_title' => $p->post_title, 'post_name' => $p->post_name, 'post_content' => $content, 'post_excerpt' => (string) $p->post_excerpt,
			'post_author' => (int) $p->post_author, 'post_date' => $p->post_date, 'post_date_gmt' => $p->post_date_gmt,
			'menu_order' => (int) $p->menu_order, 'comment_status' => $p->comment_status, 'ping_status' => $p->ping_status,
			'post_password' => (string) $p->post_password,
		) ), true );
		if ( is_wp_error( $new ) || ! $new ) { return 0; }
		$thumb = get_post_thumbnail_id( $p->ID );
		if ( $thumb ) { set_post_thumbnail( $new, $thumb ); }
		update_post_meta( $new, '_rw_imported_from', (int) $p->ID );
		$views = (int) get_post_meta( $p->ID, '_rw_views', true );
		if ( $views ) { update_post_meta( $new, '_rw_views', $views ); }
	}
	update_post_meta( $new, '_rw_files', wp_slash( rw_sanitize_files( $files ) ) );
	if ( $author !== '' ) { update_post_meta( $new, '_rw_author', sanitize_text_field( $author ) ); }
	return (int) $new;
}

/* ===== واجهة الإدارة ===== */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=rw_book', 'استيراد الكتب من المقالات', 'استيراد الكتب من المقالات', 'manage_options', 'rw-book-import', 'rw_bi_page' );
} );

function rw_bi_sources() {
	$out = array();
	foreach ( array( 'category' => 'تصنيف', 'post_tag' => 'وسم' ) as $tax => $lbl ) {
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true, 'orderby' => 'name' ) );
		if ( is_wp_error( $terms ) ) { continue; }
		foreach ( $terms as $t ) { $out[ $tax . ':' . $t->term_id ] = $lbl . ': ' . $t->name . ' (' . (int) $t->count . ')'; }
	}
	return $out;
}

function rw_bi_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$sel  = isset( $_GET['src'] ) ? sanitize_text_field( wp_unslash( $_GET['src'] ) ) : '';
	$mode = ( isset( $_GET['mode'] ) && $_GET['mode'] === 'move' ) ? 'move' : 'copy';
	echo '<div class="wrap" dir="rtl"><h1>استيراد الكتب من المقالات</h1>';

	if ( isset( $_GET['done'] ) ) {
		$done = (int) $_GET['done']; $left = isset( $_GET['left'] ) ? (int) $_GET['left'] : 0; $fail = isset( $_GET['fail'] ) ? (int) $_GET['fail'] : 0;
		echo '<div class="notice notice-' . ( $left > 0 ? 'info' : 'success' ) . '"><p>تم استيراد <b>' . $done . '</b> كتاب حتى الآن'
			. ( $fail ? ' (تعذّر ' . $fail . ')' : '' ) . ( $left > 0 ? '، والمتبقي <b>' . $left . '</b>… لا تغلق الصفحة.' : '. اكتمل الاستيراد.' ) . '</p></div>';
		if ( $left > 0 ) {
			$next = add_query_arg( array( 'action' => 'rw_book_import', 'src' => $sel, 'mode' => $mode, 'done' => $done, 'fail' => $fail, '_wpnonce' => wp_create_nonce( 'rw_book_import' ) ), admin_url( 'admin-post.php' ) );
			echo '<script>setTimeout(function(){location.href=' . wp_json_encode( $next ) . ';},600);</script>';
		}
	}

	$cnt = count( rw_bi_pending( $sel, $mode ) );
	echo '<p class="description">يُستورد من المقالات ما فيه ملف كتاب (PDF أو Google Drive أو مرفق). كل ملف يصير إصدارًا، والمقالات بلا ملف تُتخطّى.</p>';
	echo '<form method="get"><input type="hidden" name="post_type" value="rw_book"><input type="hidden" name="page" value="rw-book-import">';
	echo '<table class="form-table"><tr><th>المصدر</th><td><select name="src"><option value="">كل المقالات التي فيها ملف كتاب</option>';
	foreach ( rw_bi_sources() as $k => $lbl ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $sel, $k, false ) . '>' . esc_html( $lbl ) . '</option>'; }
	echo '</select> <span class="description">الجاهز للاستيراد الآن: <b>' . (int) $cnt . '</b></span></td></tr>';
	echo '<tr><th>الطريقة</th><td>'
		. '<label><input type="radio" name="mode" value="copy"' . checked( $mode, 'copy', false ) . '> نسخ (يبقى المقال الأصلي كما هو، ويُنشأ كتاب جديد)</label><br>'
		. '<label><input type="radio" name="mode" value="move"' . checked( $mode, 'move', false ) . '> تحويل (يتحول المقال نفسه إلى كتاب ويختفي من المقالات)</label>'
		. '</td></tr></table><input type="hidden" name="go" value="1">';
	submit_button( 'ابدأ الاستيراد', 'primary', 'submit', false );
	echo '</form></div>';

	if ( isset( $_GET['go'] ) ) {
		$u = add_query_arg( array( 'action' => 'rw_book_import', 'src' => $sel, 'mode' => $mode, 'done' => 0, 'fail' => 0, '_wpnonce' => wp_create_nonce( 'rw_book_import' ) ), admin_url( 'admin-post.php' ) );
		echo '<script>location.href=' . wp_json_encode( $u ) . ';</script>';
	}
}

/* معالج دفعة واحدة، ثم يعود إلى الصفحة التي تكمل تلقائيًا حتى لا يبقى شيء */
add_action( 'admin_post_rw_book_import', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مسموح.' ); }
	check_admin_referer( 'rw_book_import' );
	@set_time_limit( 120 );
	$sel  = isset( $_GET['src'] ) ? sanitize_text_field( wp_unslash( $_GET['src'] ) ) : '';
	$mode = ( isset( $_GET['mode'] ) && $_GET['mode'] === 'move' ) ? 'move' : 'copy';
	$done = isset( $_GET['done'] ) ? (int) $_GET['done'] : 0;
	$fail = isset( $_GET['fail'] ) ? (int) $_GET['fail'] : 0;
	$ok = 0;
	foreach ( array_slice( rw_bi_pending( $sel, $mode ), 0, RW_BI_BATCH ) as $id ) {
		if ( rw_bi_import_one( $id, $mode ) ) { $done++; $ok++; } else { $fail++; }
	}
	$left = $ok === 0 ? 0 : count( rw_bi_pending( $sel, $mode ) ); /* لا تقدّم ممكن: أوقف التكرار */
	if ( $left === 0 ) { flush_rewrite_rules( false ); }
	wp_safe_redirect( add_query_arg( array( 'post_type' => 'rw_book', 'page' => 'rw-book-import', 'src' => $sel, 'mode' => $mode, 'done' => $done, 'left' => $left, 'fail' => $fail ), admin_url( 'edit.php' ) ) );
	exit;
} );


/* ===== زر «تحويل إلى كتاب» داخل محرر المقالة ===== */
/** كتاب سبق نسخه من هذه المقالة (إن وُجد) */
function rw_bi_existing_book( $post_id ) {
	$q = get_posts( array( 'post_type' => 'rw_book', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true, 'suppress_filters' => true,
		'meta_query' => array( array( 'key' => '_rw_imported_from', 'value' => (int) $post_id, 'type' => 'NUMERIC' ) ) ) );
	return $q ? (int) $q[0] : 0;
}

/** بيانات الزر للمحرر: عدد ملفات الكتب المكتشفة وكتاب سابق إن وُجد */
function rw_bi_editor_data( $post ) {
	$ex = rw_bi_existing_book( $post->ID );
	return array(
		'files'    => count( rw_bi_find_files( $post ) ),
		'existing' => $ex ? array( 'id' => $ex, 'edit' => get_edit_post_link( $ex, 'raw' ), 'title' => get_the_title( $ex ) ) : null,
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'rewaq/v1', '/post-to-book', array(
		'methods'  => 'POST',
		'callback' => function ( WP_REST_Request $r ) {
			$id   = (int) $r->get_param( 'id' );
			$mode = $r->get_param( 'mode' ) === 'move' ? 'move' : 'copy';
			$p = get_post( $id );
			if ( ! $p || $p->post_type !== 'post' ) { return new WP_Error( 'rw_bad', 'المقالة غير موجودة.', array( 'status' => 404 ) ); }
			if ( $mode === 'copy' && ( $ex = rw_bi_existing_book( $id ) ) ) {
				return array( 'id' => $ex, 'edit' => get_edit_post_link( $ex, 'raw' ), 'mode' => 'copy', 'existing' => true );
			}
			$new = rw_bi_import_one( $id, $mode, true );
			if ( ! $new ) { return new WP_Error( 'rw_fail', 'تعذّر التحويل إلى كتاب.', array( 'status' => 500 ) ); }
			flush_rewrite_rules( false );
			return array( 'id' => $new, 'edit' => get_edit_post_link( $new, 'raw' ), 'mode' => $mode, 'existing' => false );
		},
		'permission_callback' => function ( WP_REST_Request $r ) {
			$id = (int) $r->get_param( 'id' );
			return $id && current_user_can( 'edit_post', $id ) && current_user_can( 'edit_posts' ) && ( current_user_can( 'publish_posts' ) || current_user_can( 'manage_options' ) );
		},
	) );
} );

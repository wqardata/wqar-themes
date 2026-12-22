<?php
/**
 * استيراد «الدقائق العلمية» من تصنيف موجود في الموقع إلى نوع rw_video.
 * - يبحث عن تصنيف باسم «دقائق علمية» (في أي تصنيف عام: التصنيفات الافتراضية أو غيرها).
 * - ينقل تصنيفاته الفرعية (بتسلسلها) إلى rw_video_cat، وكل المقالات/المنشورات التي تحته (بما فيها الفرعية).
 * - يستخرج رابط الفيديو (يوتيوب/فيميو/Drive/mp4) من المحتوى ويحفظه في _rw_media_url.
 * - وضع «نسخ» (افتراضي): يُبقي الأصل كما هو وينشئ مقطعًا جديدًا. وضع «تحويل»: يحوّل المنشور نفسه إلى rw_video.
 * - يعمل على دفعات صغيرة متتابعة تلقائيًا، ويمكن إعادة تشغيله بأمان دون تكرار.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const RW_VI_ROOT_NAME = 'دقائق علمية';
const RW_VI_BATCH     = 25;

/** التصنيفات العامة التي قد يوجد فيها التصنيف المصدر (دون rw_video_cat) */
function rw_vi_taxonomies() {
	$out = array();
	foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tx ) {
		if ( $tx->name === 'rw_video_cat' || $tx->name === 'post_format' ) { continue; }
		$out[ $tx->name ] = $tx;
	}
	return $out;
}

/** مصطلحات باسم «دقائق علمية» (أو ما يطابق الاسم المُدخل) في كل التصنيفات */
function rw_vi_find_roots( $name = '' ) {
	$name  = trim( (string) $name ) !== '' ? trim( (string) $name ) : RW_VI_ROOT_NAME;
	$found = array();
	foreach ( rw_vi_taxonomies() as $tx ) {
		$terms = get_terms( array( 'taxonomy' => $tx->name, 'hide_empty' => false, 'name' => $name ) );
		if ( is_wp_error( $terms ) ) { continue; }
		foreach ( $terms as $t ) { $found[] = $t; }
	}
	return $found;
}

/** كل الأحفاد (تصنيفات فرعية على أي مستوى) لمصطلح، مرتّبة بحيث يسبق الأب أبناءه */
function rw_vi_descendants( $root ) {
	$ids = get_term_children( $root->term_id, $root->taxonomy );
	if ( is_wp_error( $ids ) || ! $ids ) { return array(); }
	$all = array();
	foreach ( $ids as $id ) {
		$t = get_term( $id, $root->taxonomy );
		if ( $t && ! is_wp_error( $t ) ) { $all[ (int) $t->term_id ] = $t; }
	}
	$ordered = array();
	$add = function ( $pid ) use ( &$add, &$ordered, $all ) {
		foreach ( $all as $t ) {
			if ( (int) $t->parent === (int) $pid ) { $ordered[] = $t; $add( (int) $t->term_id ); }
		}
	};
	$add( (int) $root->term_id );
	return $ordered;
}

/** إنشاء/إيجاد مقابل المصطلح المصدر في rw_video_cat (يحفظ الربط في meta فلا يتكرر) */
function rw_vi_map_term( $src, &$map ) {
	$sid = (int) $src->term_id;
	if ( isset( $map[ $sid ] ) ) { return $map[ $sid ]; }
	$existing = get_terms( array(
		'taxonomy'   => 'rw_video_cat', 'hide_empty' => false, 'number' => 1,
		'meta_query' => array( array( 'key' => '_rw_src_term', 'value' => $src->taxonomy . ':' . $sid ) ),
	) );
	if ( ! is_wp_error( $existing ) && $existing ) { return $map[ $sid ] = (int) $existing[0]->term_id; }

	$parent = 0;
	if ( (int) $src->parent && isset( $map[ (int) $src->parent ] ) ) { $parent = $map[ (int) $src->parent ]; }
	$by_name = term_exists( $src->name, 'rw_video_cat', $parent );
	if ( $by_name ) {
		$tid = (int) ( is_array( $by_name ) ? $by_name['term_id'] : $by_name );
	} else {
		$r = wp_insert_term( $src->name, 'rw_video_cat', array( 'parent' => $parent, 'description' => (string) $src->description ) );
		if ( is_wp_error( $r ) ) {
			$tid = ( $r->get_error_code() === 'term_exists' ) ? (int) $r->get_error_data() : 0;
		} else {
			$tid = (int) $r['term_id'];
		}
	}
	if ( $tid ) { update_term_meta( $tid, '_rw_src_term', $src->taxonomy . ':' . $sid ); $map[ $sid ] = $tid; }
	return $tid;
}

/** تسوية رابط فيديو: روابط التضمين تتحول إلى روابط مشاهدة يفهمها المشغّل */
function rw_vi_normalize_url( $u ) {
	$u = trim( html_entity_decode( (string) $u ) );
	if ( strpos( $u, '//' ) === 0 ) { $u = 'https:' . $u; }
	if ( preg_match( '~youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{6,})~i', $u, $m ) ) { return 'https://www.youtube.com/watch?v=' . $m[1]; }
	if ( preg_match( '~player\.vimeo\.com/video/(\d+)~i', $u, $m ) ) { return 'https://vimeo.com/' . $m[1]; }
	return esc_url_raw( $u );
}

/** هل الرابط رابط فيديو معروف؟ */
function rw_vi_is_video_url( $u ) {
	return (bool) preg_match( '~(youtube\.com|youtube-nocookie\.com|youtu\.be|vimeo\.com|drive\.google\.com|\.(mp4|webm|m4v|mov|ogv)(\?|$))~i', (string) $u );
}

/** استخراج رابط الفيديو من محتوى المنشور ثم من حقوله المخصصة */
function rw_vi_find_media( $post ) {
	$c = (string) $post->post_content;
	$cands = array();
	if ( preg_match_all( '~<(?:iframe|video|source|embed)[^>]*\ssrc=["\']([^"\']+)["\']~i', $c, $m ) )      { $cands = array_merge( $cands, $m[1] ); }
	if ( preg_match_all( '~\[(?:video|embed)[^\]]*?(?:src|mp4|webm|m4v)?=?"?([^"\]\s]+)"?[^\]]*\]~i', $c, $m ) ) { $cands = array_merge( $cands, $m[1] ); }
	if ( preg_match_all( '~https?://[^\s"\'<>\]\)]+~i', $c, $m ) )                                           { $cands = array_merge( $cands, $m[0] ); }
	foreach ( $cands as $u ) {
		$u = html_entity_decode( $u );
		if ( rw_vi_is_video_url( $u ) ) { return array( rw_vi_normalize_url( $u ), $u ); }
	}
	foreach ( (array) get_post_meta( $post->ID ) as $k => $vals ) {
		if ( $k[0] === '_' && strpos( $k, '_rw_' ) !== 0 && strpos( $k, 'video' ) === false && strpos( $k, 'media' ) === false ) { continue; }
		foreach ( (array) $vals as $v ) {
			if ( is_string( $v ) && preg_match( '~^https?://\S+$~', trim( $v ) ) && rw_vi_is_video_url( $v ) ) { return array( rw_vi_normalize_url( $v ), trim( $v ) ); }
		}
	}
	return array( '', '' );
}

/** إزالة المشغّل/الرابط من الوصف لئلا يتكرر مع المشغّل الأساسي للمقطع */
function rw_vi_clean_content( $content, $raw_url ) {
	$c = (string) $content;
	$c = preg_replace( '~<!--\s*wp:(?:embed|video|core-embed/[a-z-]+)[^>]*-->.*?<!--\s*/wp:(?:embed|video|core-embed/[a-z-]+)\s*-->~is', '', $c );
	$c = preg_replace( '~<figure[^>]*>\s*(?:<div[^>]*>)?\s*<iframe.*?</iframe>.*?</figure>~is', '', $c );
	$c = preg_replace( '~<iframe.*?</iframe>~is', '', $c );
	$c = preg_replace( '~<video.*?</video>~is', '', $c );
	$c = preg_replace( '~\[(?:video|embed)[^\]]*\](?:.*?\[/(?:video|embed)\])?~is', '', $c );
	if ( $raw_url !== '' ) {
		$c = preg_replace( '~^\s*(?:<p>)?\s*' . preg_quote( $raw_url, '~' ) . '\s*(?:</p>)?\s*$~mi', '', $c );
	}
	return trim( $c );
}

/** معرّفات المنشورات المصدر (تحت الجذر وأحفاده) التي لم تُستورد بعد */
function rw_vi_pending( $root, $mode ) {
	$ids = get_posts( array(
		'post_type'           => 'any', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page'      => -1, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'ASC',
		'ignore_sticky_posts' => true, 'no_found_rows' => true, 'suppress_filters' => true,
		'tax_query'           => array( array( 'taxonomy' => $root->taxonomy, 'field' => 'term_id', 'terms' => array( (int) $root->term_id ), 'include_children' => true ) ),
	) );
	$ids = array_values( array_filter( array_map( 'intval', (array) $ids ), function ( $i ) { return get_post_type( $i ) !== 'rw_video'; } ) );
	if ( $mode === 'copy' && $ids ) {
		global $wpdb;
		$done = $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_rw_imported_from'" );
		$ids  = array_values( array_diff( $ids, array_map( 'intval', (array) $done ) ) );
	}
	return $ids;
}

/** استيراد منشور واحد؛ يعيد معرّف المقطع الناتج أو 0 */
function rw_vi_import_one( $src_id, $root, $mode, &$map ) {
	$p = get_post( $src_id );
	if ( ! $p ) { return 0; }
	list( $url, $raw ) = rw_vi_find_media( $p );
	$content = rw_vi_clean_content( $p->post_content, $raw );
	$excerpt = (string) $p->post_excerpt;

	if ( $mode === 'move' ) {
		$new = wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_type' => 'rw_video', 'post_content' => $content ) ), true );
		if ( is_wp_error( $new ) || ! $new ) { return 0; }
		$new = (int) $p->ID;
	} else {
		$new = wp_insert_post( wp_slash( array(
			'post_type'     => 'rw_video', 'post_status' => $p->post_status === 'auto-draft' ? 'draft' : $p->post_status,
			'post_title'    => $p->post_title, 'post_name' => $p->post_name, 'post_content' => $content, 'post_excerpt' => $excerpt,
			'post_author'   => (int) $p->post_author, 'post_date' => $p->post_date, 'post_date_gmt' => $p->post_date_gmt,
			'menu_order'    => (int) $p->menu_order, 'comment_status' => $p->comment_status,
		) ), true );
		if ( is_wp_error( $new ) || ! $new ) { return 0; }
		$thumb = get_post_thumbnail_id( $p->ID );
		if ( $thumb ) { set_post_thumbnail( $new, $thumb ); }
		update_post_meta( $new, '_rw_imported_from', (int) $p->ID );
		$views = (int) get_post_meta( $p->ID, '_rw_views', true );
		if ( $views ) { update_post_meta( $new, '_rw_views', $views ); }
	}
	if ( $url !== '' ) {
		update_post_meta( $new, '_rw_media_url', $url );
		delete_post_meta( $new, '_rw_media_secs' );
	}
	/* التصنيفات الفرعية فقط (الجذر نفسه لا يُنسخ) */
	$terms = wp_get_object_terms( $p->ID, $root->taxonomy );
	$tids  = array();
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			if ( (int) $t->term_id === (int) $root->term_id ) { continue; }
			if ( ! term_is_ancestor_of( (int) $root->term_id, (int) $t->term_id, $root->taxonomy ) ) { continue; }
			$m = rw_vi_map_term( $t, $map );
			if ( $m ) { $tids[] = $m; }
		}
	}
	if ( $tids ) { wp_set_object_terms( $new, array_values( array_unique( $tids ) ), 'rw_video_cat' ); }
	return (int) $new;
}

/* ===== واجهة الإدارة ===== */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=rw_book', 'استيراد الدقائق من تصنيف', 'استيراد الدقائق من تصنيف', 'manage_options', 'rw-video-import', 'rw_vi_page' );
} );

function rw_vi_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$name  = isset( $_GET['src_name'] ) ? sanitize_text_field( wp_unslash( $_GET['src_name'] ) ) : RW_VI_ROOT_NAME;
	$roots = rw_vi_find_roots( $name );
	$sel   = isset( $_GET['root'] ) ? sanitize_text_field( wp_unslash( $_GET['root'] ) ) : '';
	$mode  = ( isset( $_GET['mode'] ) && $_GET['mode'] === 'move' ) ? 'move' : 'copy';
	echo '<div class="wrap" dir="rtl"><h1>استيراد الدقائق العلمية من تصنيف موجود</h1>';

	if ( isset( $_GET['done'] ) ) {
		$done = (int) $_GET['done']; $left = isset( $_GET['left'] ) ? (int) $_GET['left'] : 0; $fail = isset( $_GET['fail'] ) ? (int) $_GET['fail'] : 0;
		echo '<div class="notice notice-' . ( $left > 0 ? 'info' : 'success' ) . '"><p>تم استيراد <b>' . $done . '</b> فيديو حتى الآن'
			. ( $fail ? ' (تعذّر ' . $fail . ')' : '' ) . ( $left > 0 ? '، والمتبقي <b>' . $left . '</b>… لا تغلق الصفحة.' : '. اكتمل الاستيراد.' ) . '</p></div>';
		if ( $left > 0 && $sel !== '' ) {
			$next = add_query_arg( array(
				'action' => 'rw_video_import', 'root' => $sel, 'mode' => $mode, 'done' => $done, 'fail' => $fail,
				'_wpnonce' => wp_create_nonce( 'rw_video_import' ),
			), admin_url( 'admin-post.php' ) );
			echo '<script>setTimeout(function(){location.href=' . wp_json_encode( $next ) . ';},600);</script>';
		}
	}

	if ( ! $roots ) {
		echo '<div class="notice notice-warning"><p>لم يُعثر على تصنيف باسم «' . esc_html( $name ) . '». اكتب اسم التصنيف كما هو في الموقع تمامًا:</p></div>';
	} else {
		echo '<form method="get"><input type="hidden" name="post_type" value="rw_book"><input type="hidden" name="page" value="rw-video-import">';
		echo '<table class="form-table"><tr><th>التصنيف المصدر</th><td>';
		foreach ( $roots as $i => $r ) {
			$val = $r->taxonomy . ':' . $r->term_id;
			$tx  = get_taxonomy( $r->taxonomy );
			$kids = rw_vi_descendants( $r );
			$cnt  = count( rw_vi_pending( $r, $mode ) );
			echo '<p><label><input type="radio" name="root" value="' . esc_attr( $val ) . '"' . ( $sel === $val || ( $sel === '' && $i === 0 ) ? ' checked' : '' ) . '> <b>' . esc_html( $r->name ) . '</b> <span class="description">(' . esc_html( $tx ? $tx->labels->singular_name : $r->taxonomy ) . ' — ' . count( $kids ) . ' تصنيفًا فرعيًا، و' . $cnt . ' منشورًا للاستيراد)</span></label>';
			if ( $kids ) {
				echo '<br><span class="description">' . esc_html( implode( '، ', array_map( function ( $k ) { return $k->name; }, $kids ) ) ) . '</span>';
			}
			echo '</p>';
		}
		echo '</td></tr><tr><th>الطريقة</th><td>'
			. '<label><input type="radio" name="mode" value="copy"' . ( $mode === 'copy' ? ' checked' : '' ) . '> نسخ (يبقى المنشور الأصلي كما هو، ويُنشأ فيديو جديد)</label><br>'
			. '<label><input type="radio" name="mode" value="move"' . ( $mode === 'move' ? ' checked' : '' ) . '> تحويل (يتحول المنشور نفسه إلى فيديو ويُنقل رابطه إلى مسار الفيديوهات)</label>'
			. '</td></tr></table>';
		echo '<input type="hidden" name="go" value="1">';
		submit_button( 'ابدأ الاستيراد', 'primary', 'submit', false );
		echo '</form>';
	}

	echo '<hr><form method="get"><input type="hidden" name="post_type" value="rw_book"><input type="hidden" name="page" value="rw-video-import">'
		. '<p>اسم التصنيف المصدر إن كان مختلفًا: <input type="text" name="src_name" value="' . esc_attr( $name ) . '" class="regular-text"> <button class="button">بحث</button></p></form>';
	echo '</div>';

	/* الضغط على «ابدأ» يعيد التوجيه إلى المعالج */
	if ( isset( $_GET['go'] ) && $sel !== '' ) {
		$u = add_query_arg( array( 'action' => 'rw_video_import', 'root' => $sel, 'mode' => $mode, 'done' => 0, 'fail' => 0, '_wpnonce' => wp_create_nonce( 'rw_video_import' ) ), admin_url( 'admin-post.php' ) );
		echo '<script>location.href=' . wp_json_encode( $u ) . ';</script>';
	}
}

/* معالج دفعة واحدة، ثم يعود إلى الصفحة التي تكمل تلقائيًا حتى لا يبقى شيء */
add_action( 'admin_post_rw_video_import', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مسموح.' ); }
	check_admin_referer( 'rw_video_import' );
	@set_time_limit( 120 );
	$sel  = isset( $_GET['root'] ) ? sanitize_text_field( wp_unslash( $_GET['root'] ) ) : '';
	$mode = ( isset( $_GET['mode'] ) && $_GET['mode'] === 'move' ) ? 'move' : 'copy';
	$done = isset( $_GET['done'] ) ? (int) $_GET['done'] : 0;
	$fail = isset( $_GET['fail'] ) ? (int) $_GET['fail'] : 0;
	$parts = explode( ':', $sel, 2 );
	$root  = ( count( $parts ) === 2 && taxonomy_exists( $parts[0] ) ) ? get_term( (int) $parts[1], $parts[0] ) : null;
	if ( ! $root || is_wp_error( $root ) ) { wp_die( 'التصنيف المصدر غير موجود.' ); }

	$map = array();
	foreach ( rw_vi_descendants( $root ) as $t ) { rw_vi_map_term( $t, $map ); }
	$todo = array_slice( rw_vi_pending( $root, $mode ), 0, RW_VI_BATCH );
	$ok = 0;
	foreach ( $todo as $id ) {
		if ( rw_vi_import_one( $id, $root, $mode, $map ) ) { $done++; $ok++; } else { $fail++; }
	}
	$left = count( rw_vi_pending( $root, $mode ) );
	if ( $ok === 0 ) { $left = 0; } /* لا تقدّم ممكن (فشل الدفعة كلها أو لا شيء متبقٍ): أوقف التكرار */
	if ( $left === 0 ) { flush_rewrite_rules( false ); }
	wp_safe_redirect( add_query_arg( array(
		'post_type' => 'rw_book', 'page' => 'rw-video-import', 'root' => $sel, 'mode' => $mode,
		'done' => $done, 'left' => $left, 'fail' => $fail,
	), admin_url( 'edit.php' ) ) );
	exit;
} );

<?php
/**
 * الكتب: منقولة من قالب وقار.
 * نوع «كتاب» (rw_book): مؤلف وعدد صفحات، وعدة إصدارات لكل إصدار فئته وعدد صفحاته ورابط كتابه وغلافه،
 * وصفحة عرض فيها غلاف وبيانات وحول الكتاب وأزرار تنزيل وقراءة لكل إصدار.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ===== النوع ===== */
add_action( 'init', function () {
	register_post_type( 'rw_book', array(
		'labels' => array(
			'name'               => 'كتب',
			'singular_name'      => 'كتاب',
			'name_admin_bar'     => 'كتاب', /* خيار «+ جديد» في الشريط العلوي */
			'menu_name'          => 'كتب',
			'add_new'            => 'إضافة كتاب',
			'add_new_item'       => 'إضافة كتاب جديد',
			'edit_item'          => 'تعديل الكتاب',
			'new_item'           => 'كتاب جديد',
			'view_item'          => 'عرض الكتاب',
			'search_items'       => 'بحث في الكتب',
			'not_found'          => 'لا يوجد كتب',
			'not_found_in_trash' => 'لا يوجد كتب في سلة المهملات',
			'all_items'          => 'الكتب', /* اسمه في قائمة «المكتبة» */
		),
		'public'        => true,
		'show_in_rest'  => true,
		'show_in_menu'  => 'edit.php?post_type=rw_book', /* تحت قائمة «المكتبة» (inc/library-menu.php) */
		'menu_position' => 7,
		'menu_icon'     => 'dashicons-book',
		'has_archive'   => 'books',
		'rewrite'       => array( 'slug' => 'book', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
	) );
	if ( get_option( 'rw_book_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'rw_book_rewrite', '1' );
	}
}, 9 );

/* الكتب في الرئيسية والبحث تتبع هذا النوع */
add_filter( 'rw_types', function ( $t ) {
	if ( isset( $t['book'] ) && $t['book'] === 'book' ) { $t['book'] = 'rw_book'; }
	return $t;
} );

/* ===== البيانات ===== */
function rw_sanitize_files( $v ) {
	$out = array();
	if ( ! is_array( $v ) ) return $out;
	foreach ( $v as $f ) {
		if ( ! is_array( $f ) ) continue;
		$url   = esc_url_raw( trim( isset( $f['url'] ) ? (string) $f['url'] : '' ) );
		$cover = esc_url_raw( trim( isset( $f['cover'] ) ? (string) $f['cover'] : '' ) );
		if ( $url === '' && $cover === '' ) continue;
		$pg = absint( isset( $f['pages'] ) ? $f['pages'] : 0 );
		$out[] = array(
			'url'   => $url,
			'cover' => $cover,
			'pages' => $pg ? (string) $pg : '',
			'age'   => sanitize_text_field( isset( $f['age'] ) ? (string) $f['age'] : '' ),
		);
	}
	return $out;
}

/** محتوى محمي بكلمة سر لم يُدخلها هذا الزائر: لا تُعرض روابط ملفاته ولا مشغّله (المحرر يراها دائمًا) */
function rw_locked( $post ) {
	return post_password_required( $post ) && ! wp_doing_cron() && ! current_user_can( 'edit_post', is_object( $post ) ? $post->ID : (int) $post );
}
/* ولا تُكشف عبر REST */
foreach ( array( 'rw_book', 'rw_video', 'rw_audio' ) as $rw_rt0 ) {
	add_filter( 'rest_prepare_' . $rw_rt0, function ( $res, $post ) {
		if ( ! rw_locked( $post ) ) { return $res; }
		$d = $res->get_data();
		if ( isset( $d['meta'] ) && is_array( $d['meta'] ) ) { unset( $d['meta']['_rw_files'], $d['meta']['_rw_media_url'] ); }
		$res->set_data( $d );
		return $res;
	}, 10, 2 );
}

/** زيادة عدّاد المشاهدات: مرة لكل متصفح كل 30 دقيقة، وبطلب ذرّي واحد (القراءة ثم الكتابة تضيّع مشاهدات عند التزامن) */
function rw_count_view( $id, $kind = 'post' ) {
	global $wpdb;
	$ck = 'rw_v_' . $kind[0] . (int) $id;
	if ( ! empty( $_COOKIE[ $ck ] ) ) { return; }
	if ( ! headers_sent() ) { setcookie( $ck, '1', time() + 30 * MINUTE_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true ); }
	$tb  = $kind === 'term' ? $wpdb->termmeta : $wpdb->postmeta;
	$col = $kind === 'term' ? 'term_id' : 'post_id';
	$n   = $wpdb->query( $wpdb->prepare( "UPDATE {$tb} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE {$col} = %d AND meta_key = '_rw_views'", $id ) ); // phpcs:ignore
	if ( ! $n ) { add_metadata( $kind, $id, '_rw_views', 1, true ); }
	wp_cache_delete( $id, $kind . '_meta' );
}

/** إصدارات الكتاب المخزّنة */
function rw_files_stored( $id ) {
	if ( rw_locked( $id ) ) { return array(); }
	$files = get_post_meta( $id, '_rw_files', true );
	$out   = array();
	if ( is_array( $files ) ) {
		foreach ( $files as $f ) {
			$url   = isset( $f['url'] ) ? trim( (string) $f['url'] ) : '';
			$cover = isset( $f['cover'] ) ? trim( (string) $f['cover'] ) : '';
			if ( $url === '' && $cover === '' ) continue;
			$out[] = array( 'url' => $url, 'cover' => $cover, 'pages' => isset( $f['pages'] ) ? (int) $f['pages'] : 0, 'age' => isset( $f['age'] ) ? trim( (string) $f['age'] ) : '' );
		}
	}
	return $out;
}

/** هل الرابط صورة؟ (لاستخدام غلاف الإصدار كصورة الصفحة) */
function rw_is_image_url( $url ) {
	$p = wp_parse_url( (string) $url, PHP_URL_PATH );
	return is_string( $p ) && in_array( strtolower( pathinfo( $p, PATHINFO_EXTENSION ) ), array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif' ), true );
}

/** وسم صورة غلاف الكتاب: الصورة البارزة، وإلا أول غلاف إصدار من نوع صورة (أو صورة Drive) */
function rw_book_cover_html( $id, $size = 'large', $class = '' ) {
	if ( has_post_thumbnail( $id ) ) {
		return get_the_post_thumbnail( $id, $size, $class !== '' ? array( 'class' => $class ) : '' );
	}
	foreach ( rw_files_stored( $id ) as $e ) {
		if ( $e['cover'] === '' ) continue;
		$d = function_exists( 'rw_drive_id' ) ? rw_drive_id( $e['cover'] ) : '';
		$src = $d !== '' ? 'https://drive.google.com/thumbnail?id=' . rawurlencode( $d ) . '&sz=w800' : ( rw_is_image_url( $e['cover'] ) ? $e['cover'] : '' );
		if ( $src !== '' ) return '<img' . ( $class !== '' ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' src="' . esc_url( $src ) . '" alt="' . esc_attr( get_the_title( $id ) ) . '" loading="lazy" referrerpolicy="no-referrer">';
	}
	return '';
}

add_action( 'init', function () {
	$auth = function ( $allowed, $key, $post_id ) { return current_user_can( 'edit_post', $post_id ); };
	register_post_meta( 'rw_book', '_rw_files', array(
		'single' => true, 'type' => 'array', 'default' => array(),
		'show_in_rest' => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => array(
			'url' => array( 'type' => 'string' ), 'cover' => array( 'type' => 'string' ), 'pages' => array( 'type' => array( 'string', 'integer' ) ), 'age' => array( 'type' => 'string' ),
		) ) ) ),
		'sanitize_callback' => 'rw_sanitize_files', 'auth_callback' => $auth,
	) );
	register_post_meta( 'rw_book', '_rw_author', array( 'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => $auth ) );
	register_post_meta( 'rw_book', '_rw_pages', array( 'single' => true, 'type' => 'integer', 'default' => 0, 'show_in_rest' => true, 'sanitize_callback' => 'absint', 'auth_callback' => $auth ) );
}, 25 );

/* ===== صندوق الإضافة ===== */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'rw_book_box', 'بيانات الكتاب والإصدارات', 'rw_book_box', 'rw_book', 'normal', 'high', array( '__back_compat_meta_box' => true ) );
} );

function rw_file_row( $i, $url = '', $cover = '', $age = '', $pages = '' ) {
	$i = esc_attr( $i ); ?>
	<div class="rw-file" style="border:1px solid #c3c4c7;border-radius:6px;padding:12px;margin-bottom:12px;background:#fff;">
		<div style="display:flex;flex-wrap:wrap;gap:12px;margin:0 0 8px;">
			<p style="margin:0;flex:1 1 260px;"><label><strong>الفئة</strong><br>
			<input type="text" name="rw_files[<?php echo $i; ?>][age]" value="<?php echo esc_attr( $age ); ?>" placeholder="مثال: من 6 إلى 9 سنوات" style="width:100%;max-width:420px;"></label></p>
			<p style="margin:0;flex:0 1 160px;"><label><strong>عدد الصفحات</strong><br>
			<input type="number" min="0" name="rw_files[<?php echo $i; ?>][pages]" value="<?php echo esc_attr( $pages ); ?>" style="width:100%;"></label>
			<button type="button" class="button-link rw-pg-fetch" style="margin-top:4px">جلب العدد من الرابط</button></p>
		</div>
		<div style="display:flex;flex-wrap:wrap;gap:12px;">
			<div style="flex:1 1 280px;">
				<strong>الكتاب</strong><br>
				<input type="url" class="rw-file__url" name="rw_files[<?php echo $i; ?>][url]" value="<?php echo esc_attr( $url ); ?>" placeholder="رابط ملف الكتاب (PDF أو Google Drive)" style="width:100%;margin:4px 0;">
				<button type="button" class="button rw-file__pick">رفع / اختيار الكتاب</button>
			</div>
			<div style="flex:1 1 280px;">
				<strong>الغلاف</strong><br>
				<input type="url" class="rw-file__cover" name="rw_files[<?php echo $i; ?>][cover]" value="<?php echo esc_attr( $cover ); ?>" placeholder="رابط ملف الغلاف (صورة أو PDF)" style="width:100%;margin:4px 0;">
				<button type="button" class="button rw-file__cover-pick">رفع / اختيار الغلاف</button>
			</div>
		</div>
		<p style="margin:10px 0 0;">
			<button type="button" class="button rw-file__up" title="تقديم">↑</button>
			<button type="button" class="button rw-file__down" title="تأخير">↓</button>
			<button type="button" class="button-link button-link-delete rw-file__del">حذف الإصدار</button>
		</p>
	</div>
	<?php
}

function rw_book_box( $post ) {
	wp_nonce_field( 'rw_book', 'rw_book_nonce' );
	$files = rw_files_stored( $post->ID );
	if ( ! $files ) $files = array( array( 'url' => '', 'cover' => '', 'pages' => 0, 'age' => '' ) );
	?>
	<div style="display:flex;flex-wrap:wrap;gap:16px;margin-bottom:12px;">
		<p style="flex:1 1 260px;margin:0;"><label for="rw-author"><strong>المؤلف</strong></label><br>
		<input type="text" id="rw-author" name="rw_author" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_rw_author', true ) ); ?>" style="width:100%"></p>
		<p style="flex:1 1 160px;margin:0;"><label for="rw-pages"><strong>عدد الصفحات</strong></label><br>
		<input type="number" min="1" id="rw-pages" name="rw_pages" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_rw_pages', true ) ); ?>" style="width:100%"></p>
	</div>
	<p style="margin:0 0 6px;"><strong>الإصدارات</strong> <span class="description">— لكل إصدار فئته وكتابه وغلافه، ويمكن إضافة أكثر من إصدار.</span></p>
	<div id="rw-files" data-next="<?php echo (int) count( $files ); ?>">
		<?php foreach ( array_values( $files ) as $i => $f ) rw_file_row( $i, $f['url'], $f['cover'], $f['age'], $f['pages'] ? $f['pages'] : '' ); ?>
	</div>
	<p><button type="button" class="button button-primary" id="rw-add-file">+ إضافة إصدار</button></p>
	<script type="text/html" id="rw-file-tpl"><?php rw_file_row( '__i__' ); ?></script>
	<p class="description">صورة غلاف الصفحة = الصورة البارزة، وإلا أول غلاف إصدار من نوع صورة. الوصف القصير = الملخّص (Excerpt). تاريخ النشر يؤخذ من تاريخ إضافة الكتاب، والمشاهدات تُحسب تلقائيًا.</p>
	<?php
}

add_action( 'save_post_rw_book', function ( $id ) {
	if ( ! isset( $_POST['rw_book_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rw_book_nonce'] ) ), 'rw_book' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $id ) ) return;
	$raw = ( isset( $_POST['rw_files'] ) && is_array( $_POST['rw_files'] ) ) ? wp_unslash( $_POST['rw_files'] ) : array();
	update_post_meta( $id, '_rw_files', wp_slash( rw_sanitize_files( $raw ) ) );
	update_post_meta( $id, '_rw_pages', absint( isset( $_POST['rw_pages'] ) ? $_POST['rw_pages'] : 0 ) );
	update_post_meta( $id, '_rw_author', sanitize_text_field( wp_unslash( isset( $_POST['rw_author'] ) ? (string) $_POST['rw_author'] : '' ) ) );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) return;
	$screen = get_current_screen();
	if ( ! $screen || $screen->post_type !== 'rw_book' ) return;
	wp_enqueue_media();
	wp_enqueue_script( 'rewaq-book-admin', get_template_directory_uri() . '/assets/book-admin.js', array( 'jquery' ), wp_get_theme()->get( 'Version' ), true );
	if ( function_exists( 'rw_book_pages_cfg' ) ) wp_localize_script( 'rewaq-book-admin', 'rwBookPages', rw_book_pages_cfg() );
} );

/* لوحات محرر الكتل: الكتاب (إصدارات + مؤلف + صفحات) والمقالة (كاتب + مصدر). الصناديق الكلاسيكية مخفية هناك فتحل محلها هذه اللوحات */
add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->post_type, array( 'rw_book', 'post' ), true ) ) return;
	wp_enqueue_media();
	wp_enqueue_script( 'rewaq-content-editor', get_template_directory_uri() . '/assets/content-editor.js',
		array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-block-editor', 'wp-core-data', 'wp-api-fetch' ),
		wp_get_theme()->get( 'Version' ), true );
	$post = get_post();
	wp_localize_script( 'rewaq-content-editor', 'rwEditor', array(
		/* بيانات وقار القديمة للمقالات التي لم تُحفظ بعد ببيانات رواق */
		'author' => ( $post && $post->post_type === 'post' && function_exists( 'rw_art_meta' ) ) ? rw_art_meta( $post->ID, 'author' ) : '',
		'source' => ( $post && $post->post_type === 'post' && function_exists( 'rw_art_meta' ) ) ? rw_art_meta( $post->ID, 'source' ) : '',
		/* زر «تحويل إلى كتاب» في المقالة (inc/book-import.php) */
		'pages'  => function_exists( 'rw_book_pages_cfg' ) ? rw_book_pages_cfg() : null,
		'bookTo' => ( $post && $post->post_type === 'post' && function_exists( 'rw_bi_editor_data' ) ) ? rw_bi_editor_data( $post ) : null,
	) );
} );

/* ===== المشاهدات وأعمدة القائمة ===== */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'rw_book' ) || is_preview() ) return;
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) return;
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	if ( $ua === '' || preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless/i', $ua ) ) return;
	$id = get_queried_object_id();
	rw_count_view( $id );
} );

add_filter( 'manage_rw_book_posts_columns', function ( $cols ) {
	$cols['rw_author'] = 'المؤلف';
	$cols['rw_views']  = 'المشاهدات';
	return $cols;
} );
add_action( 'manage_rw_book_posts_custom_column', function ( $col, $id ) {
	if ( $col === 'rw_views' )  echo esc_html( number_format_i18n( rw_views( $id ) ) );
	if ( $col === 'rw_author' ) echo esc_html( (string) get_post_meta( $id, '_rw_author', true ) );
}, 10, 2 );

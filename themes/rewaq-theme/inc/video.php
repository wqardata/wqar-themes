<?php
/**
 * وحدة الفيديو (دقائق علمية): نوع المحتوى، نموذج الإضافة، المشغّل، المشاهدات والإعجابات.
 * مستوحاة من قالب «وقار»، وتعمل مع روابط يوتيوب وفيميو وGoogle Drive وملفات mp4 المرفوعة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ===== أيقونات SVG مضمّنة ===== */
function rw_icon( $name ) {
	$p = array(
		'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
		'share'    => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>',
		'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
	);
	if ( ! isset( $p[ $name ] ) ) return '';
	return '<svg class="rw-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>';
}

/* ===== تسجيل النوع والتصنيف ===== */
add_action( 'init', function () {
	register_post_type( 'rw_video', array(
		'labels' => array(
			'name'               => 'الدقائق العلمية',
			'singular_name'      => 'فيديو',
			'name_admin_bar'     => 'فيديو', /* خيار «+ جديد» في الشريط العلوي */
			'menu_name'          => 'الدقائق العلمية',
			'add_new'            => 'إضافة فيديو',
			'add_new_item'       => 'إضافة فيديو جديد',
			'edit_item'          => 'تعديل الفيديو',
			'new_item'           => 'فيديو جديد',
			'view_item'          => 'عرض الفيديو',
			'search_items'       => 'بحث في الفيديوهات',
			'not_found'          => 'لا توجد فيديوهات',
			'not_found_in_trash' => 'لا توجد فيديوهات في سلة المهملات',
			'all_items'          => 'الدقائق العلمية', /* اسمه في قائمة «المكتبة» */
		),
		'public'        => true,
		'show_in_rest'  => true,
		'show_in_menu'  => 'edit.php?post_type=rw_book', /* تحت قائمة «المكتبة» (inc/library-menu.php) */
		'menu_position' => 9,
		'menu_icon'     => 'dashicons-format-video',
		'has_archive'   => 'dqa2q', /* نفس رابط صفحة الدقائق الحالية */
		'rewrite'       => array( 'slug' => 'dqa2q-item', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
	) );

	register_taxonomy( 'rw_video_cat', 'rw_video', array(
		'labels' => array(
			'name'          => 'تصنيفات الدقائق',
			'singular_name' => 'تصنيف',
			'add_new_item'  => 'إضافة تصنيف',
			'menu_name'     => 'التصنيفات',
		),
		'hierarchical'      => true,
		'public'            => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'dqa2q-cat', 'with_front' => false ),
	) );

	$auth = function () { return current_user_can( 'edit_posts' ); };
	foreach ( array( 'rw_video', 'rw_audio' ) as $pt ) {
		register_post_meta( $pt, '_rw_media_url', array(
			'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true,
			'sanitize_callback' => 'esc_url_raw', 'auth_callback' => $auth,
		) );
		register_post_meta( $pt, '_rw_media_cover', array(
			'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true,
			'sanitize_callback' => 'esc_url_raw', 'auth_callback' => $auth,
		) );
		register_post_meta( $pt, '_rw_media_duration', array(
			'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true,
			'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => $auth,
		) );
	}
} );

/* تحديث قواعد الروابط مرة واحدة عند أول تفعيل لهذه الوحدة */
add_action( 'init', function () {
	if ( get_option( 'rw_video_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'rw_video_rewrite', '1' );
	}
}, 99 );

/* ===== Google Drive ===== */
function rw_drive_id( $url ) {
	if ( preg_match( '~^https?://drive\.google\.com/(?:file/(?:u/\d+/)?d/([A-Za-z0-9_-]+)|(?:open|uc)\?(?:[^#]*&)?id=([A-Za-z0-9_-]+))~', (string) $url, $m ) ) {
		return $m[1] !== '' ? $m[1] : $m[2];
	}
	return '';
}
function rw_embed_url( $url ) {
	$id = rw_drive_id( $url );
	return $id !== '' ? 'https://drive.google.com/file/d/' . $id . '/preview' : $url;
}
function rw_drive_api_key() {
	if ( defined( 'RW_DRIVE_API_KEY' ) && RW_DRIVE_API_KEY ) return (string) RW_DRIVE_API_KEY;
	return trim( (string) get_theme_mod( 'rw_drive_api_key', '' ) );
}

/** مشغّل صوت Drive (منقول من مشغّل وقار): وسم audio يُبثّ من Drive مباشرة مع رجوع تلقائي إلى روابط بديلة ثم مشغّل Drive المضمّن.
 *  الواجهة تُبنى في assets/drive-audio.js؛ وإن لم يعمل تبقى أزرار المتصفح الأصلية. يعيد '' إن لم يكن الرابط من Drive */
function rw_drive_audio_html( $url, $title = '' ) {
	$did = rw_drive_id( $url );
	if ( $did === '' ) return '';
	if ( did_action( 'wp_enqueue_scripts' ) && ! is_admin() ) { rw_players_enqueue(); }
	$key = rw_drive_api_key_public();
	$usr = 'https://drive.usercontent.google.com/download?id=' . rawurlencode( $did ) . '&export=download&confirm=t';
	/* بمفتاح API: بثّ عبر Drive API (أسرع وأوثق). بدونه: رابط البثّ العام مباشرة */
	$src = $key !== '' ? 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $did ) . '?alt=media&key=' . rawurlencode( $key ) : $usr;
	return '<div class="rw-aud" data-rw-aud="1" data-id="' . esc_attr( $did ) . '" data-drive="' . esc_attr( $did ) . '" data-alt="' . esc_url( $usr ) . '" data-embed="' . esc_url( rw_embed_url( $url ) ) . '" data-title="' . esc_attr( $title ) . '">'
		. '<audio controls preload="none" src="' . esc_url( $src ) . '"></audio></div>';
}

/** مشغّل فيديو Drive الموحّد: <video> عبر Drive API مع رجوع تلقائي (video.js / drive-video.js). يعيد '' إن لم يوجد مفتاح */
function rw_drive_video_html( $url, $title = '', $autoplay = false ) {
	$did = rw_drive_id( $url );
	$key = rw_drive_api_key_public();
	if ( $did === '' || $key === '' ) return '';
	if ( did_action( 'wp_enqueue_scripts' ) && ! is_admin() ) { rw_players_enqueue(); }
	$usr = 'https://drive.usercontent.google.com/download?id=' . rawurlencode( $did ) . '&export=download&confirm=t';
	$src = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $did ) . '?alt=media&key=' . rawurlencode( $key );
	$fb  = array(
		'alt'   => $usr,
		'embed' => rw_embed_url( $url ),
		'thumb' => 'https://drive.google.com/thumbnail?id=' . rawurlencode( $did ) . '&sz=w1280',
		'title' => (string) $title,
	);
	$vattr = $autoplay ? ' autoplay preload="auto" data-rw-autoplay="1"' : ' preload="metadata" data-rw-drive="1"';
	return '<div class="rw-embed" data-rw-fallback="' . esc_attr( wp_json_encode( $fb ) ) . '"><video controls playsinline' . $vattr . ' data-rw-dp="1" poster="' . esc_url( $fb['thumb'] ) . '" src="' . esc_url( $src ) . '"></video></div>';
}

/* مفتاح المتصفح: يظهر في رابط تشغيل الفيديو في الصفحة فلا يُستخدم هنا مفتاح الخادم الحرّ.
   الأفضل مفتاح مقيَّد بنطاق الموقع (HTTP referrers) ومحصور في Drive API. يرجع إلى مفتاح الخادم إن لم يُحدَّد. */
function rw_drive_api_key_public() {
	if ( defined( 'RW_DRIVE_API_KEY_PUBLIC' ) && RW_DRIVE_API_KEY_PUBLIC ) return (string) RW_DRIVE_API_KEY_PUBLIC;
	$k = trim( (string) get_theme_mod( 'rw_drive_api_key_public', '' ) );
	return $k !== '' ? $k : rw_drive_api_key();
}

/* مفتاحا Drive API: يُضبطان من «المساقات ← الإعدادات العامة ← Google Drive» (inc/settings.php).
   كانا في «تخصيص» مع الألوان؛ التخزين لم يتغير (theme_mod: rw_drive_api_key و rw_drive_api_key_public) فالمفاتيح المحفوظة تبقى كما هي. */

/* ===== الصورة المصغّرة والمدة ===== */
function rw_video_cover_url( $id ) {
	$u = trim( (string) get_post_meta( $id, '_rw_media_cover', true ) );
	if ( $u === '' ) return '';
	$d = rw_drive_id( $u );
	return $d !== '' ? 'https://drive.google.com/thumbnail?id=' . rawurlencode( $d ) . '&sz=w1000' : $u;
}
function rw_video_auto_cover( $id ) {
	$url = rw_locked( $id ) ? '' : trim( (string) get_post_meta( $id, '_rw_media_url', true ) ); /* رابط الصورة يكشف رقم الملف */
	if ( preg_match( '~^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})(?![\w-])~i', $url, $m ) ) { return 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg'; }
	$d = rw_drive_id( $url );
	return $d !== '' ? 'https://drive.google.com/thumbnail?id=' . rawurlencode( $d ) . '&sz=w1000' : '';
}
/* الترتيب: رابط الغلاف، ثم الصورة البارزة، ثم صورة ملف Drive أو يوتيوب نفسه */
function rw_video_thumb( $id ) {
	$u = rw_video_cover_url( $id );
	if ( $u !== '' ) return $u;
	$f = get_the_post_thumbnail_url( $id, 'large' );
	if ( $f ) return $f;
	return rw_video_auto_cover( $id );
}
function rw_fetch_drive_duration( $file_id ) {
	$key = rw_drive_api_key();
	if ( $key === '' || $file_id === '' ) return 0;
	$api = add_query_arg( array( 'fields' => 'videoMediaMetadata(durationMillis)', 'supportsAllDrives' => 'true', 'key' => $key ), 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $file_id ) );
	$r   = wp_remote_get( $api, array( 'timeout' => 5 ) );
	if ( is_wp_error( $r ) || (int) wp_remote_retrieve_response_code( $r ) !== 200 ) return 0;
	$j  = json_decode( wp_remote_retrieve_body( $r ), true );
	$ms = isset( $j['videoMediaMetadata']['durationMillis'] ) ? (int) $j['videoMediaMetadata']['durationMillis'] : 0;
	return $ms > 0 ? (int) round( $ms / 1000 ) : 0;
}
/** نوع ملف Drive (mimeType) عبر Drive API؛ فارغ إن تعذّر */
function rw_fetch_drive_mime( $file_id ) {
	$key = rw_drive_api_key();
	if ( $key === '' || $file_id === '' ) return '';
	$api = add_query_arg( array( 'fields' => 'mimeType', 'supportsAllDrives' => 'true', 'key' => $key ), 'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $file_id ) );
	$r   = wp_remote_get( $api, array( 'timeout' => 5 ) );
	if ( is_wp_error( $r ) || (int) wp_remote_retrieve_response_code( $r ) !== 200 ) return '';
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	return isset( $j['mimeType'] ) ? (string) $j['mimeType'] : '';
}
function rw_format_duration( $secs ) {
	$secs = (int) $secs;
	if ( $secs <= 0 ) return '';
	$h = intdiv( $secs, 3600 ); $m = intdiv( $secs % 3600, 60 ); $s = $secs % 60;
	return $h > 0 ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s );
}
/* المدة: اليدوية، ثم المحفوظة من Drive، ثم محاولة جلب (مرة كل ساعة كحد أقصى) */
function rw_video_duration( $id ) {
	$manual = trim( (string) get_post_meta( $id, '_rw_media_duration', true ) );
	if ( $manual !== '' ) return $manual;
	$secs = (int) get_post_meta( $id, '_rw_media_secs', true );
	if ( $secs > 0 ) return rw_format_duration( $secs );
	$d = rw_drive_id( (string) get_post_meta( $id, '_rw_media_url', true ) );
	if ( $d === '' || rw_drive_api_key() === '' ) return '';
	/* الجلب في الخلفية (WP-Cron) كي لا ينتظر الزائر ردّ Google */
	if ( ! get_transient( 'rw_dur_try_' . $id ) ) {
		set_transient( 'rw_dur_try_' . $id, 1, HOUR_IN_SECONDS );
		if ( ! wp_next_scheduled( 'rw_fetch_duration_job', array( $id ) ) ) wp_schedule_single_event( time(), 'rw_fetch_duration_job', array( $id ) );
	}
	return '';
}
add_action( 'rw_fetch_duration_job', function ( $id ) {
	$d = rw_drive_id( (string) get_post_meta( $id, '_rw_media_url', true ) );
	if ( $d === '' ) return;
	$secs = rw_fetch_drive_duration( $d );
	if ( $secs > 0 ) update_post_meta( $id, '_rw_media_secs', $secs );
	else set_transient( 'rw_dur_try_' . $id, 1, DAY_IN_SECONDS );
} );
add_action( 'rw_fetch_mime_job', function ( $id, $did ) {
	$mime = rw_fetch_drive_mime( (string) $did );
	if ( $mime !== '' ) { update_post_meta( (int) $id, '_rw_drive_mime', $mime ); } else { set_transient( 'rw_mime_try_' . (int) $id, 1, DAY_IN_SECONDS ); }
}, 10, 2 );

/* ===== شاشة الإضافة (صندوق «محتوى المقطع») ===== */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'rw_video_box', 'محتوى الفيديو', 'rw_video_box', 'rw_video', 'normal', 'high', array( '__back_compat_meta_box' => true ) );
	add_meta_box( 'rw_video_box', 'محتوى الصوتي', 'rw_video_box', 'rw_audio', 'normal', 'high', array( '__back_compat_meta_box' => true ) );
} );

function rw_video_box( $post ) {
	wp_nonce_field( 'rw_video', 'rw_video_nonce' );
	$url   = (string) get_post_meta( $post->ID, '_rw_media_url', true );
	$audio = $post->post_type === 'rw_audio';
	?>
	<div id="rw-video-box" data-kind="<?php echo $audio ? 'audio' : 'video'; ?>">
		<p><label for="rw-media-url"><strong><?php echo $audio ? 'رابط الصوت' : 'رابط الفيديو'; ?></strong></label><br>
		<input type="url" id="rw-media-url" name="rw_media_url" value="<?php echo esc_attr( $url ); ?>" placeholder="<?php echo $audio ? 'رابط ساوند كلاود أو Google Drive أو ملف mp3' : 'رابط يوتيوب أو فيميو أو Google Drive أو ملف mp4'; ?>" style="width:100%;max-width:640px;">
		<button type="button" class="button" id="rw-media-pick">رفع / اختيار ملف</button></p>
		<p><label for="rw-media-cover"><strong>رابط الغلاف</strong> <span class="description">(اختياري)</span></label><br>
		<input type="url" id="rw-media-cover" name="rw_media_cover" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_rw_media_cover', true ) ); ?>" placeholder="يؤخذ الغلاف تلقائيًا من رابط Drive إن وُجد" style="width:100%;max-width:640px;"></p>
		<p><label for="rw-media-duration"><strong><?php echo $audio ? 'مدة الصوت' : 'مدة الفيديو'; ?></strong> <span class="description">(اختياري)</span></label><br>
		<input type="text" id="rw-media-duration" name="rw_media_duration" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_rw_media_duration', true ) ); ?>" placeholder="مثال: 12:30 — اتركه فارغًا لجلبه من Google Drive" style="width:100%;max-width:420px;"></p>
		<p class="description"><?php echo $audio ? 'ألصق رابط ساوند كلاود أو Google Drive، أو ارفع ملفًا صوتيًا مباشرًا.' : 'ألصق رابط يوتيوب أو فيميو، أو ارفع ملفًا مباشرًا.'; ?> غلاف البطاقة: رابط الغلاف، ثم الصورة البارزة، ثم صورة الفيديو من Drive. الوصف القصير هو الملخّص (Excerpt).</p>
	</div>
	<?php
}

function rw_video_save( $id ) {
	if ( ! isset( $_POST['rw_video_nonce'] ) || ! wp_verify_nonce( $_POST['rw_video_nonce'], 'rw_video' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $id ) ) return;
	$old_url = (string) get_post_meta( $id, '_rw_media_url', true );
	$new_url = esc_url_raw( trim( wp_unslash( isset( $_POST['rw_media_url'] ) ? (string) $_POST['rw_media_url'] : '' ) ) );
	update_post_meta( $id, '_rw_media_url', $new_url );
	if ( $new_url !== $old_url ) { delete_post_meta( $id, '_rw_media_secs' ); delete_transient( 'rw_dur_try_' . $id ); }
	update_post_meta( $id, '_rw_media_duration', sanitize_text_field( wp_unslash( isset( $_POST['rw_media_duration'] ) ? (string) $_POST['rw_media_duration'] : '' ) ) );
	update_post_meta( $id, '_rw_media_cover', esc_url_raw( trim( wp_unslash( isset( $_POST['rw_media_cover'] ) ? (string) $_POST['rw_media_cover'] : '' ) ) ) );
	if ( ! get_post_meta( $id, '_rw_media_secs', true ) && rw_drive_id( $new_url ) !== '' ) {
		$secs = rw_fetch_drive_duration( rw_drive_id( $new_url ) );
		if ( $secs > 0 ) update_post_meta( $id, '_rw_media_secs', $secs );
	}
}
add_action( 'save_post_rw_video', 'rw_video_save' );
add_action( 'save_post_rw_audio', 'rw_video_save' );

/* الحفظ من محرر الكتل (REST): الصندوق الكلاسيكي مخفي فلا يصل nonce، فنعيد ضبط المدة المخزّنة عند تغيّر الرابط ونجلب مدة Drive */
function rw_video_rest_sync( $post, $request ) {
	$m = $request->get_param( 'meta' );
	if ( ! is_array( $m ) || ! array_key_exists( '_rw_media_url', $m ) ) return;
	$id  = (int) $post->ID;
	$url = (string) get_post_meta( $id, '_rw_media_url', true );
	if ( (string) get_post_meta( $id, '_rw_media_secs_src', true ) === $url ) return;
	delete_post_meta( $id, '_rw_media_secs' );
	delete_transient( 'rw_dur_try_' . $id );
	update_post_meta( $id, '_rw_media_secs_src', $url );
	$d = rw_drive_id( $url );
	if ( $d !== '' ) {
		$secs = rw_fetch_drive_duration( $d );
		if ( $secs > 0 ) update_post_meta( $id, '_rw_media_secs', $secs );
	}
}
add_action( 'rest_after_insert_rw_video', 'rw_video_rest_sync', 10, 2 );
add_action( 'rest_after_insert_rw_audio', 'rw_video_rest_sync', 10, 2 );

add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->post_type, array( 'rw_video', 'rw_audio' ), true ) ) return;
	wp_enqueue_media();
	wp_enqueue_script( 'rewaq-video-editor', get_template_directory_uri() . '/assets/video-editor.js',
		array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-block-editor', 'wp-core-data' ),
		wp_get_theme()->get( 'Version' ), true );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) return;
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, array( 'rw_video', 'rw_audio' ), true ) ) return;
	wp_enqueue_media();
	wp_enqueue_script( 'rewaq-video-admin', get_template_directory_uri() . '/assets/video-admin.js', array( 'jquery' ), wp_get_theme()->get( 'Version' ), true );
} );

/** كود المشغّل من يوتيوب وغيره: يُحفظ أسبوعًا، فلا ينتظر كل زائر ردّ الموقع الآخر (والفشل يُعاد بعد ساعة) */
function rw_oembed( $url ) {
	$k = 'rw_oe_' . md5( $url );
	$h = get_transient( $k );
	if ( ! is_string( $h ) ) {
		$h = (string) wp_oembed_get( $url, array( 'discover' => false ) );
		set_transient( $k, $h, $h !== '' ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );
	}
	return $h;
}

/* ===== المشغّل ===== */
/* $autoplay: تشغيل تلقائي صامت (المتصفحات تمنع التشغيل التلقائي بصوت). مشغّل Drive المضمّن لا يدعمه فيُستبدل بوسم video */
function rw_video_render( $id, $autoplay = false ) {
	if ( rw_locked( $id ) ) { return ''; }
	$url = trim( (string) get_post_meta( $id, '_rw_media_url', true ) );
	if ( $url === '' ) return '';
	$path = wp_parse_url( $url, PHP_URL_PATH );
	$ext  = is_string( $path ) ? strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) : '';

	/* الصوتي: ملف مباشر أو Drive أو ساوند كلاود، دون تشغيل تلقائي (المتصفحات تمنع الصوت التلقائي) */
	if ( get_post_type( $id ) === 'rw_audio' ) {
		if ( rw_drive_id( $url ) !== '' ) {
			return rw_drive_audio_html( $url, get_the_title( $id ) );
		}
		if ( in_array( $ext, array( 'mp3', 'm4a', 'ogg', 'wav', 'aac' ), true ) ) {
			return '<div class="rw-audio">' . wp_audio_shortcode( array( 'src' => $url ) ) . '</div>';
		}
		$embed = rw_oembed( $url );
		if ( $embed ) return '<div class="rw-embed rw-embed--audio">' . $embed . '</div>';
		return '<p><a class="rw-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">فتح الصوت</a></p>';
	}

	if ( rw_drive_id( $url ) !== '' ) {
		/* بمفتاح API: مشغّل المتصفح الكامل لكل فيديو Drive (مشغّل موحّد في كل الموقع). بدونه: مشغّل Drive المضمّن */
		$native = rw_drive_video_html( $url, get_the_title( $id ), $autoplay );
		if ( $native !== '' ) return $native;
		return '<div class="rw-embed"><iframe src="' . esc_url( rw_embed_url( $url ) ) . '" allow="autoplay; fullscreen" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( get_the_title( $id ) ) . '"></iframe></div>';
	}

	if ( in_array( $ext, array( 'mp4', 'webm', 'ogv', 'm4v', 'mov' ), true ) ) {
		if ( $autoplay ) {
			return '<div class="rw-embed"><video controls autoplay playsinline preload="auto" data-rw-autoplay="1" src="' . esc_url( $url ) . '"></video></div>';
		}
		return '<div class="rw-embed"><video controls playsinline preload="metadata" src="' . esc_url( $url ) . '"></video></div>';
	}

	$embed = rw_oembed( $url );
	if ( $embed && $autoplay ) {
		$embed = preg_replace_callback( '/(<iframe[^>]*\ssrc=")([^"]+)(")/i', function ( $m ) {
			$src  = html_entity_decode( $m[2] );
			$args = stripos( $src, 'vimeo.com' ) !== false ? array( 'autoplay' => 1, 'muted' => 1 ) : array( 'autoplay' => 1, 'mute' => 1 );
			return $m[1] . esc_url( add_query_arg( $args, $src ) ) . $m[3];
		}, $embed, 1 );
		if ( preg_match( '/<iframe[^>]*\sallow="/i', $embed ) ) {
			if ( ! preg_match( '/<iframe[^>]*\sallow="[^"]*autoplay/i', $embed ) ) $embed = preg_replace( '/(<iframe[^>]*\sallow=")/i', '$1autoplay; ', $embed, 1 );
		} else {
			$embed = preg_replace( '/<iframe/i', '<iframe allow="autoplay; fullscreen; picture-in-picture"', $embed, 1 );
		}
		$embed = preg_replace( '/(<iframe[^>]*)\sloading="lazy"/i', '$1', $embed, 1 );
	}
	if ( $embed ) return '<div class="rw-embed">' . $embed . '</div>';
	return '<p><a class="rw-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">فتح الفيديو</a></p>';
}

/* ===== المشاهدات والإعجابات ===== */
function rw_views( $id ) { return (int) get_post_meta( $id, '_rw_views', true ); }
function rw_likes( $id ) { return max( 0, (int) get_post_meta( $id, '_rw_likes', true ) ); }

add_action( 'template_redirect', function () {
	if ( ! is_singular( array( 'rw_video', 'rw_audio' ) ) || is_preview() ) return;
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) return; /* لا تُحسب مشاهدات المحررين */
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	if ( $ua === '' || preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless/i', $ua ) ) return;
	$id = get_queried_object_id();
	rw_count_view( $id );
} );

function rw_ajax_like() {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! $id || get_post_status( $id ) !== 'publish' || ! in_array( get_post_type( $id ), array( 'rw_video', 'rw_audio' ), true ) ) wp_send_json_error( null, 400 );
	$ip = function_exists( 'rw_sec_ip' ) ? rw_sec_ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' );
	/* IPv6: كل جهاز يملك عادةً نطاق /64 كاملًا بملايين العناوين؛ نعامل النطاق كعنوان واحد وإلا ضُخّم العدّاد بتغيير العنوان */
	if ( strpos( $ip, ':' ) !== false && ( $bin = @inet_pton( $ip ) ) !== false && strlen( $bin ) === 16 ) {
		$ip = bin2hex( substr( $bin, 0, 8 ) ) . '::/64';
	}
	$tk = 'rw_like_' . $id . '_' . md5( $ip );
	if ( get_transient( $tk ) ) wp_send_json_success( array( 'count' => rw_likes( $id ) ) ); /* تجاهل التكرار السريع */
	set_transient( $tk, 1, 5 );
	/* حد عام: 60 إعجابًا في الساعة لكل عنوان على كل المقاطع، فلا تُملأ قاعدة البيانات بسجلات الإعجاب من مصدر واحد */
	$rk = 'rw_like_rate_' . md5( $ip );
	$rc = (int) get_transient( $rk );
	if ( $rc >= 60 ) wp_send_json_success( array( 'count' => rw_likes( $id ) ) );
	set_transient( $rk, $rc + 1, HOUR_IN_SECONDS );
	/* كل عنوان يضيف إعجابًا واحدًا لكل عنصر، ولا يستطيع سحب إعجاب لم يضعه: يمنع تضخيم العدّاد أو تصفيره بطلبات متكررة */
	$lk    = 'rw_liked_' . $id . '_' . md5( $ip );
	$liked = (bool) get_transient( $lk );
	$want  = ! empty( $_POST['like'] ) && $_POST['like'] === '1';
	$n     = rw_likes( $id );
	if ( $want && ! $liked ) { $n++; set_transient( $lk, 1, 30 * DAY_IN_SECONDS ); }
	elseif ( ! $want && $liked ) { $n = max( 0, $n - 1 ); delete_transient( $lk ); }
	else { wp_send_json_success( array( 'count' => $n ) ); }
	update_post_meta( $id, '_rw_likes', $n );
	wp_send_json_success( array( 'count' => $n ) );
}
add_action( 'wp_ajax_rw_like', 'rw_ajax_like' );
add_action( 'wp_ajax_nopriv_rw_like', 'rw_ajax_like' );

/* أعمدة المشاهدات والإعجابات في قائمة المقاطع */
foreach ( array( 'rw_video', 'rw_audio' ) as $rw_pt ) {
	add_filter( 'manage_' . $rw_pt . '_posts_columns', function ( $cols ) {
		$cols['rw_views'] = 'المشاهدات';
		$cols['rw_likes'] = 'الإعجابات';
		return $cols;
	} );
	add_action( 'manage_' . $rw_pt . '_posts_custom_column', function ( $col, $id ) {
		if ( $col === 'rw_views' ) echo esc_html( number_format_i18n( rw_views( $id ) ) );
		if ( $col === 'rw_likes' ) echo esc_html( number_format_i18n( rw_likes( $id ) ) );
	}, 10, 2 );
}
unset( $rw_pt );

/* ===== رابط التنزيل ===== */
/* Drive: رابط تنزيل مباشر من جوجل. ملفات المكتبة: رابط موقّع من الموقع يرسل الملف برأس attachment. غيرها: لا تنزيل */
function rw_dl_rel( $url ) {
	$up   = wp_get_upload_dir();
	$path = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$base = rawurldecode( (string) wp_parse_url( $up['baseurl'], PHP_URL_PATH ) );
	if ( $base === '' || strpos( $path, $base . '/' ) !== 0 ) return '';
	$rel = ltrim( substr( $path, strlen( $base ) ), '/' );
	return ( strpos( $rel, '..' ) === false ) ? $rel : '';
}
function rw_dl_url( $url ) {
	$url = trim( (string) $url );
	$gid = rw_drive_id( $url );
	if ( $gid !== '' ) return 'https://drive.usercontent.google.com/download?id=' . rawurlencode( $gid ) . '&export=download&confirm=t';
	$rel = rw_dl_rel( $url );
	if ( $rel === '' ) return $url;
	return add_query_arg( array( 'rw_dl' => rawurlencode( $rel ), 'sig' => hash_hmac( 'sha256', $rel, wp_salt( 'auth' ) ) ), home_url( '/' ) );
}
add_action( 'init', function () {
	if ( ! isset( $_GET['rw_dl'], $_GET['sig'] ) ) return;
	$rel = rawurldecode( wp_unslash( (string) $_GET['rw_dl'] ) );
	if ( ! hash_equals( hash_hmac( 'sha256', $rel, wp_salt( 'auth' ) ), (string) $_GET['sig'] ) ) wp_die( 'رابط غير صالح.', '', array( 'response' => 403 ) );
	$up   = wp_get_upload_dir();
	$base = realpath( $up['basedir'] );
	$file = realpath( $up['basedir'] . '/' . $rel );
	if ( ! $base || ! $file || strpos( $file, $base . DIRECTORY_SEPARATOR ) !== 0 || ! is_file( $file ) ) wp_die( 'الملف غير موجود.', '', array( 'response' => 404 ) );
	/* لا نرسل ملفًا داخل مجلد محمي بـ .htaccess (النسخ الاحتياطية، ملفات المتاجر، السجلات…) ولا ملفات تنفيذية:
	   readfile يتجاوز قواعد الحجب، وأي محرر يستطيع وضع رابط كهذا في كتاب أو مرفق ثم معاينته. */
	if ( preg_match( '/\.(php\d?|phtml|phar|htaccess|htpasswd|ini|log|sql|env)$/i', $file ) ) wp_die( 'الملف غير متاح.', '', array( 'response' => 403 ) );
	/* أنواع الملفات التعليمية فقط: لا ملفات بيانات أو نسخ إضافات أخرى محفوظة في مجلد الرفع */
	if ( ! preg_match( '/\.(pdf|epub|mobi|docx?|pptx?|ppsx?|xlsx?|odt|odp|ods|rtf|txt|zip|rar|7z|mp3|m4a|ogg|oga|wav|aac|flac|mp4|m4v|webm|ogv|mov|jpe?g|png|gif|webp)$/i', $file ) ) wp_die( 'الملف غير متاح.', '', array( 'response' => 403 ) );
	for ( $d = dirname( $file ); strlen( $d ) > strlen( $base ); $d = dirname( $d ) ) {
		if ( file_exists( $d . DIRECTORY_SEPARATOR . '.htaccess' ) ) wp_die( 'الملف غير متاح.', '', array( 'response' => 403 ) );
	}
	$ft   = wp_check_filetype( $file );
	$mime = $ft['type'] ? $ft['type'] : 'application/octet-stream';
	$name = basename( $file );
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 0 ); }
	while ( ob_get_level() ) { if ( ! @ob_end_clean() ) { break; } }
	nocache_headers();
	header( 'Content-Type: ' . $mime );
	header( 'Content-Length: ' . filesize( $file ) );
	header( 'Content-Disposition: attachment; filename="' . preg_replace( '/[^\x20-\x7e]|["\\\\]/', '_', $name ) . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $file );
	exit;
}, 1 );

/* بحث بسيط في عنوان الفيديو/المقطع داخل أرشيف الدقائق (المتغير vq) */
add_filter( 'query_vars', function ( $v ) { $v[] = 'vq'; return $v; } );
add_filter( 'posts_where', function ( $where, $q ) {
	if ( is_admin() || ! $q->is_main_query() ) { return $where; }
	$vq = trim( (string) $q->get( 'vq' ) );
	if ( $vq === '' || ! ( $q->is_post_type_archive( array( 'rw_video', 'rw_audio' ) ) || $q->is_tax( 'rw_video_cat' ) ) ) { return $where; }
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $vq ) . '%';
	return $where . $wpdb->prepare( " AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s )", $like, $like );
}, 10, 2 );

/* عرض كل الدقائق في صفحة واحدة بلا ترقيم */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) { return; }
	if ( $q->is_post_type_archive( array( 'rw_video', 'rw_audio' ) ) || $q->is_tax( 'rw_video_cat' ) ) {
		$q->set( 'posts_per_page', -1 );
		$q->set( 'nopaging', true );
	}
} );

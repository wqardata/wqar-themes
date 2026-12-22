<?php
/**
 * روابط دائمة مختصرة برقم المحتوى لكل الموقع (منقولة من قالب وقار ومعمّمة):
 *   المساقات /c/123/   الكتب /b/123/   المقاطع /v/123/   الصوتيات /a/123/
 *   المجموعات /g/12/   الحقائب /bag/12/   الوسوم /t/12/   تصنيفات الدقائق /vc/12/
 *   الدروس: رابط المساق المختصر مع ‎?lesson=رقم‎ (كما تفتحها صفحة الدراسة أصلًا)
 *   المقالات /123/ (بنية الروابط الدائمة /%post_id%/ — تُفعَّل بزر في الإعدادات ← الروابط الدائمة)
 *   الصفحات ذات الاسم العربي: /p12/
 * الروابط القديمة (بالأسماء) تُحوَّل 301 إلى الجديدة مع بقاء ما فيها من معاملات (مثل lesson).
 * تعمل مع الروابط الدائمة «الجميلة» فقط؛ وإن كانت الروابط الافتراضية (?p=123) فلا يتغير شيء.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** أنواع المحتوى => بادئة الرابط */
function rw_short_types() {
	return array( 'rw_course' => 'c', 'rw_book' => 'b', 'rw_video' => 'v', 'rw_audio' => 'a' );
}
/** التصنيفات => بادئة الرابط */
function rw_short_taxes() {
	return array( 'rw_group' => 'g', 'rw_bag' => 'bag', 'rw_tag' => 't', 'rw_video_cat' => 'vc' );
}

/* ---------- القواعد ---------- */
add_action( 'init', function () {
	foreach ( rw_short_types() as $type => $pre ) {
		add_rewrite_rule( '^' . $pre . '/([0-9]+)/?$', 'index.php?post_type=' . $type . '&p=$matches[1]', 'top' );
	}
	foreach ( rw_short_taxes() as $tax => $pre ) {
		add_rewrite_rule( '^' . $pre . '/([0-9]+)/page/([0-9]+)/?$', 'index.php?rw_short_tax=' . $tax . '&rw_short_term=$matches[1]&paged=$matches[2]', 'top' );
		add_rewrite_rule( '^' . $pre . '/([0-9]+)/?$', 'index.php?rw_short_tax=' . $tax . '&rw_short_term=$matches[1]', 'top' );
	}
}, 30 );

add_filter( 'query_vars', function ( $v ) { $v[] = 'rw_short_tax'; $v[] = 'rw_short_term'; return $v; } );

/* رابط التصنيف المختصر يُترجَم إلى استعلام التصنيف المعتاد (بالاسم المختصر للمصطلح) */
add_filter( 'request', function ( $qv ) {
	if ( empty( $qv['rw_short_term'] ) || empty( $qv['rw_short_tax'] ) ) { return $qv; }
	$tax = (string) $qv['rw_short_tax'];
	$t   = isset( rw_short_taxes()[ $tax ] ) ? get_term( (int) $qv['rw_short_term'], $tax ) : null;
	if ( ! $t || is_wp_error( $t ) ) { return array( 'error' => '404' ); }
	$out = array( 'taxonomy' => $tax, 'term' => $t->slug );
	if ( ! empty( $qv['paged'] ) ) { $out['paged'] = (int) $qv['paged']; }
	return $out;
} );

/* تُحدَّث قواعد الروابط مرة واحدة بعد إضافة هذه الميزة */
add_action( 'init', function () {
	if ( get_option( 'rw_short_rw' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'rw_short_rw', '1' );
	}
}, 99 );

/* ---------- بناء الروابط ---------- */
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( ! get_option( 'permalink_structure' ) ) { return $link; }
	$map = rw_short_types();
	if ( isset( $map[ $post->post_type ] ) ) {
		if ( $post->post_status !== 'publish' ) { return $link; }
		return home_url( '/' . $map[ $post->post_type ] . '/' . (int) $post->ID . '/' );
	}
	/* الدرس: رابط مساقه المختصر مع رقم الدرس */
	if ( $post->post_type === 'rw_lesson' && $post->post_parent && $post->post_status === 'publish' ) {
		$c = get_post( $post->post_parent );
		if ( $c && $c->post_type === 'rw_course' && $c->post_status === 'publish' ) {
			return add_query_arg( 'lesson', (int) $post->ID, home_url( '/c/' . (int) $c->ID . '/' ) );
		}
	}
	return $link;
}, 20, 2 );

add_filter( 'term_link', function ( $link, $term, $taxonomy ) {
	$map = rw_short_taxes();
	if ( ! isset( $map[ $taxonomy ] ) || ! get_option( 'permalink_structure' ) ) { return $link; }
	return home_url( '/' . $map[ $taxonomy ] . '/' . (int) $term->term_id . '/' );
}, 20, 3 );

/* ---------- تحويل الروابط القديمة 301 ---------- */
function rw_short_redirect( $want ) {
	$req  = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = trim( (string) wp_parse_url( $want, PHP_URL_PATH ), '/' );
	if ( $want === '' || $req === '' || rawurldecode( $req ) === rawurldecode( $path ) ) { return; }
	/* نُبقي معاملات الطلب (مثل lesson) ونحذف معاملات الروابط القبيحة */
	$args = array();
	if ( ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$args = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
		foreach ( array( 'p', 'page_id', 'post_type', 'name', 'rw_course', 'rw_video', 'rw_audio', 'rw_book', 'rw_group', 'rw_bag', 'rw_tag', 'rw_video_cat', 'rw_lesson', 'rw_course_slug', 'rw_short_tax', 'rw_short_term', 'taxonomy', 'term' ) as $k ) { unset( $args[ $k ] ); }
	}
	wp_safe_redirect( $args ? add_query_arg( urlencode_deep( $args ), $want ) : $want, 301 );
	exit;
}

add_action( 'template_redirect', function () {
	if ( ! get_option( 'permalink_structure' ) || is_preview() || is_404() ) { return; }
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) { return; }
	if ( is_singular( array_keys( rw_short_types() ) ) ) {
		$p = get_queried_object();
		if ( $p && $p->post_status === 'publish' ) { rw_short_redirect( get_permalink( $p ) ); }
		return;
	}
	if ( is_tax( array_keys( rw_short_taxes() ) ) && (int) get_query_var( 'paged' ) <= 1 ) {
		$t = get_queried_object();
		if ( $t && ! empty( $t->term_id ) ) { rw_short_redirect( get_term_link( $t ) ); }
	}
}, 10 );

/* ---------- الصفحات: اسم عربي (مرمّز) أو فارغ → p + الرقم عند النشر ---------- */
function rw_is_ugly_slug( $slug ) {
	return $slug === '' || strpos( $slug, '%' ) !== false || preg_match( '/[^\x20-\x7e]/', $slug );
}
add_action( 'save_post_page', function ( $id, $post ) {
	static $busy = false;
	if ( $busy || wp_is_post_revision( $id ) || $post->post_status !== 'publish' || ! rw_is_ugly_slug( $post->post_name ) ) { return; }
	$busy = true;
	wp_update_post( array( 'ID' => $id, 'post_name' => 'p' . $id ) );
	$busy = false;
}, 20, 2 );

/* ---------- زر التفعيل: الإعدادات ← الروابط الدائمة (للمقالات والصفحات) ---------- */
add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || $s->id !== 'options-permalink' ) { return; }
	if ( isset( $_GET['rw_short'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success is-dismissible"><p>تم تفعيل الروابط الرقمية المختصرة.</p></div>';
		return;
	}
	if ( get_option( 'permalink_structure' ) === '/%post_id%/' ) { return; }
	echo '<div class="notice notice-info"><p><strong>روابط مختصرة برقم فقط</strong> — المساقات <code>/c/123/</code> والكتب <code>/b/123/</code> والمقاطع <code>/v/123/</code> والصوتيات <code>/a/123/</code> والمجموعات <code>/g/12/</code> والحقائب <code>/bag/12/</code> تعمل تلقائيًا. هذا الزر يضيف المقالات <code>/123/</code> والصفحات ذات الاسم العربي <code>/p12/</code>. الروابط القديمة تُحوَّل تلقائيًا إلى الجديدة.</p>'
		. '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rw_short_links' ), 'rw_short_links' ) ) . '">تفعيل الروابط المختصرة للمقالات والصفحات</a></p></div>';
} );

add_action( 'admin_post_rw_short_links', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مسموح.' ); }
	check_admin_referer( 'rw_short_links' );
	update_option( 'permalink_structure', '/%post_id%/' );
	$ids = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'fields' => 'ids', 'nopaging' => true, 'no_found_rows' => true ) );
	foreach ( $ids as $pid ) {
		$p = get_post( $pid );
		if ( $p && rw_is_ugly_slug( $p->post_name ) ) { wp_update_post( array( 'ID' => $pid, 'post_name' => 'p' . $pid ) ); }
	}
	flush_rewrite_rules( false );
	wp_safe_redirect( admin_url( 'options-permalink.php?rw_short=1' ) );
	exit;
} );

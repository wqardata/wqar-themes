<?php
/**
 * البحث المتقدم: كلمة + نوع المحتوى، مع بحث حي في نافذة منبثقة.
 * يعمل على رابط البحث المعتاد /?s= . يفتح من زر البحث في الهيدر أو أي رابط #search أو عنصر data-search-open.
 * الإعدادات: المظهر ← تخصيص ← «البحث».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** أنواع المحتوى القابلة للبحث (الموجود منها فعليًا فقط) */
function rw_search_types() {
	$t   = rw_types();
	$all = apply_filters( 'rw_search_types', array(
		'post'      => 'مقالات',
		$t['course'] => 'مساقات',
		'rw_lesson' => 'دروس',
		$t['quick'] => 'دقائق',
		$t['book']  => 'كتب',
	) );
	$out = array();
	foreach ( $all as $k => $label ) {
		if ( post_type_exists( $k ) ) { $out[ $k ] = $label; }
	}
	return $out;
}

function rw_search_opt( $key, $def ) { return get_theme_mod( 'rw_search_' . $key, $def ); }

/* تقييد البحث بنوع واحد عند اختياره، وإلا فكل الأنواع المسموحة */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) { return; }
	$types = rw_search_types();
	$q->set( 'post_type', array_keys( $types ) ); /* البحث في كل الأنواع دائمًا (اختيار النوع محذوف) */
}, 20 );

function rw_search_form() {
	$term  = get_search_query( false );
	$types = rw_search_types();
	ob_start(); ?>
	<form class="rw-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="rw-search__field rw-search__field--q">
			<span class="screen-reader-text">كلمة البحث</span>
			<input type="search" name="s" value="<?php echo esc_attr( $term ); ?>" placeholder="<?php echo esc_attr( rw_search_opt( 'placeholder', 'ابحث عن مساق أو درس أو كلمة مفتاحية' ) ); ?>">
		</label>
		<button class="rw-btn rw-search__btn" type="submit" aria-label="بحث"><?php echo rw_search_icon(); ?></button>
	</form>
	<?php
	return ob_get_clean();
}

function rw_search_icon() {
	return '<svg class="rw-search__ico" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/></svg>';
}

/* ---------- البحث الحي ---------- */
function rw_live_search() {
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$t = '';
	$q = mb_substr( $q, 0, 100 );
	$types = rw_search_types();
	nocache_headers();
	if ( mb_strlen( $q ) < 2 || ! $types ) { wp_send_json( array( 'items' => array(), 'total' => 0 ) ); }

	$wq = new WP_Query( array(
		's'                   => $q,
		'post_type'           => isset( $types[ $t ] ) ? $t : array_keys( $types ),
		'post_status'         => 'publish',
		'posts_per_page'      => min( 20, max( 3, (int) rw_search_opt( 'live_count', 8 ) ) ),
		'has_password'        => false,
		'ignore_sticky_posts' => true,
	) );
	$items = array();
	foreach ( $wq->posts as $p ) {
		$items[] = array(
			'title' => wp_strip_all_tags( get_the_title( $p ) ),
			'url'   => get_permalink( $p ),
			'type'  => isset( $types[ $p->post_type ] ) ? $types[ $p->post_type ] : '',
			'thumb' => (string) get_the_post_thumbnail_url( $p, 'thumbnail' ),
			'badge' => rw_new_text( $p ),
		);
	}
	wp_send_json( array( 'items' => $items, 'total' => rw_setting( 'guest_open' ) || current_user_can( 'edit_others_posts' ) ? (int) $wq->found_posts : count( $items ) ) );
}
add_action( 'wp_ajax_rw_live_search', 'rw_live_search' );
add_action( 'wp_ajax_nopriv_rw_live_search', 'rw_live_search' );

add_action( 'wp_enqueue_scripts', function () {
	wp_localize_script( 'rewaq-chrome', 'rwSearch', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'home' => home_url( '/' ) ) );
}, 20 );

add_action( 'wp_footer', function () { ?>
<div class="rw-smodal" id="rw-search" hidden role="dialog" aria-modal="true" aria-label="البحث">
	<div class="rw-smodal__bg" data-close></div>
	<div class="rw-smodal__box">
		<button class="rw-smodal__x" type="button" data-close aria-label="إغلاق">&times;</button>
		<?php echo rw_search_form(); ?>
		<p class="rw-smodal__status" aria-live="polite"></p>
		<ul class="rw-smodal__list"></ul>
		<a class="rw-smodal__all" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" hidden>عرض كل النتائج</a>
	</div>
</div>
<?php }, 5 );

/* ---------- الإعدادات ---------- */
add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'rw_search', array( 'title' => 'البحث', 'priority' => 39 ) );
	$add = function ( $id, $def, $san, $args ) use ( $wp ) {
		$wp->add_setting( 'rw_search_' . $id, array( 'default' => $def, 'sanitize_callback' => $san ) );
		$wp->add_control( 'rw_search_' . $id, array_merge( array( 'section' => 'rw_search' ), $args ) );
	};
	$bool = function ( $v ) { return (bool) $v; };
	$add( 'header_btn', true, $bool, array( 'type' => 'checkbox', 'label' => 'إظهار زر البحث في الهيدر' ) );
	$add( 'placeholder', 'ابحث عن مساق أو درس أو كلمة مفتاحية', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'النص الإرشادي في مربع البحث' ) );
	$add( 'live_count', 8, function ( $v ) { return min( 20, max( 3, (int) $v ) ); }, array( 'type' => 'number', 'label' => 'عدد النتائج في البحث الحي (3–20)', 'input_attrs' => array( 'min' => 3, 'max' => 20 ) ) );
	$add( 'empty_text', 'لا توجد نتائج مطابقة.', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'نص عدم وجود نتائج في صفحة البحث' ) );
} );

/* الدروس في نتائج البحث (العادي والحي) لمن يحق له مشاهدتها فقط؛ وإلا كشف البحث نص الدروس المغلقة كلمةً كلمة */
add_filter( 'the_posts', function ( $posts, $q ) {
	if ( is_admin() && ! wp_doing_ajax() ) { return $posts; }
	if ( ! $q->is_search() || ! function_exists( 'rw_can_view_lesson' ) ) { return $posts; }
	return array_values( array_filter( (array) $posts, function ( $p ) {
		return ! ( $p instanceof WP_Post ) || $p->post_type !== 'rw_lesson' || rw_can_view_lesson( $p );
	} ) );
}, 10, 2 );

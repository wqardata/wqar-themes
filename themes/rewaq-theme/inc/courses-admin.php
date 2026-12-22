<?php
/**
 * صفحة «المساقات» في لوحة التحكم: بطاقات المساقات مع بحث وتصفية بالحالة وعدد العناصر،
 * وزر «مساق جديد» ينشئ مسودة ويفتح منشئ الدروس مباشرة. التحرير يتم من المنشئ (inc/builder.php).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'المساقات', 'المساقات', 'edit_posts', 'rw-courses', 'rw_courses_page', 'dashicons-welcome-learn-more', 26 );
	/* أول عنصر فرعي بنفس رابط القائمة. يُسجَّل مبكرًا (أولوية 5) قبل أن يضيف ووردبريس «الدروس» تحت هذه القائمة (أولوية 10)،
	   وإلا صار النقر على «المساقات» يفتح قائمة ووردبريس الأصلية بدل صفحة البطاقات. */
	add_submenu_page( 'rw-courses', 'المساقات', 'كل المساقات', 'edit_posts', 'rw-courses', 'rw_courses_page' );
}, 5 );

add_action( 'admin_enqueue_scripts', function () {
	if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'rw-courses' ) return;
	wp_enqueue_style( 'rewaq-courses-admin', get_template_directory_uri() . '/assets/courses-admin.css', array(), wp_get_theme()->get( 'Version' ) );
} );

/** عدد المشتركين الفعليين: من جدول الاشتراكات (inc/members) باستعلام واحد مفهرس */
function rw_course_students( $course_id ) {
	return RWM_Repo::course_students( $course_id );
}

function rw_courses_status_labels() {
	return array( 'publish' => 'منشور', 'draft' => 'مسودة', 'pending' => 'بانتظار المراجعة', 'private' => 'خاص', 'future' => 'مجدول' );
}

/* ---------- إنشاء مساق جديد ---------- */
add_action( 'admin_post_rw_new_course', function () {
	check_admin_referer( 'rw_new_course' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'غير مسموح.', '', array( 'response' => 403 ) ); }
	$id = wp_insert_post( array( 'post_type' => 'rw_course', 'post_status' => 'draft', 'post_title' => 'مساق جديد' ), true );
	if ( is_wp_error( $id ) || ! $id ) { wp_die( esc_html( is_wp_error( $id ) ? $id->get_error_message() : 'تعذّر إنشاء المساق.' ) ); }
	wp_safe_redirect( rw_builder_url( $id ) );
	exit;
} );

/* ---------- نقل مساق إلى السلة ---------- */
add_action( 'admin_post_rw_trash_course', function () {
	$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
	check_admin_referer( 'rw_trash_course_' . $id );
	if ( ! $id || get_post_type( $id ) !== 'rw_course' || ! current_user_can( 'delete_post', $id ) ) { wp_die( 'غير مسموح.', '', array( 'response' => 403 ) ); }
	wp_trash_post( $id );
	wp_safe_redirect( add_query_arg( 'trashed', 1, rw_builder_list_url() ) );
	exit;
} );

/* ---------- الصفحة ---------- */
function rw_courses_page() {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'غير مسموح.' ); }
	$labels = rw_courses_status_labels();
	$levels = rw_levels();
	$s      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$st     = isset( $_GET['st'] ) ? sanitize_key( wp_unslash( $_GET['st'] ) ) : 'all';
	$pp     = isset( $_GET['pp'] ) ? (int) $_GET['pp'] : 20;
	$paged  = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
	if ( ! in_array( $pp, array( 10, 20, 50, 100 ), true ) ) { $pp = 20; }
	if ( $st !== 'all' && ! isset( $labels[ $st ] ) ) { $st = 'all'; }

	$args = array(
		'post_type'      => 'rw_course',
		'post_status'    => $st === 'all' ? array_keys( $labels ) : $st,
		'posts_per_page' => $pp,
		'paged'          => $paged,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	);
	if ( $s !== '' ) { $args['s'] = $s; }
	if ( ! current_user_can( 'edit_others_posts' ) ) { $args['author'] = get_current_user_id(); }
	$q = new WP_Query( $args );

	echo '<div class="wrap rwl" dir="rtl">';
	echo '<div class="rwl-head"><h1>المساقات</h1>';
	echo '<a class="rwl-btn rwl-btn--solid" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rw_new_course' ), 'rw_new_course' ) ) . '">+ إضافة مساق جديد</a></div>';

	if ( isset( $_GET['trashed'] ) ) { echo '<div class="rwl-note">نُقل المساق إلى السلة.</div>'; }

	/* الفلاتر */
	echo '<form class="rwl-filters" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="rw-courses">';
	echo '<label><span>البحث</span><input type="search" name="s" value="' . esc_attr( $s ) . '" placeholder="البحث بالعنوان"></label>';
	echo '<label><span>الحالة</span><select name="st"><option value="all"' . selected( $st, 'all', false ) . '>كل الحالات</option>';
	foreach ( $labels as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $st, $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select></label>';
	echo '<label><span>العناصر لكل صفحة</span><select name="pp">';
	foreach ( array( 10, 20, 50, 100 ) as $n ) { echo '<option value="' . $n . '"' . selected( $pp, $n, false ) . '>' . $n . '</option>'; }
	echo '</select></label>';
	echo '<button type="submit" class="rwl-btn rwl-btn--solid">المرشّح</button>';
	echo '<a class="rwl-reset" href="' . esc_url( rw_builder_list_url() ) . '">إعادة ضبط</a></form>';

	if ( ! $q->have_posts() ) {
		echo '<div class="rwl-empty"><h2>لا توجد مساقات' . ( $s !== '' || $st !== 'all' ? ' مطابقة' : ' بعد' ) . '</h2><p>ابدأ بإنشاء مساق جديد ثم أضف إليه الوحدات والدروس.</p></div>';
	}

	while ( $q->have_posts() ) {
		$q->the_post();
		$c      = get_post();
		$id     = (int) $c->ID;
		$n      = rw_course_counts( $id );
		$thumb  = get_the_post_thumbnail_url( $id, 'medium' );
		$author = get_the_author_meta( 'display_name', (int) $c->post_author );
		$cats   = wp_get_object_terms( $id, 'rw_group', array( 'fields' => 'names' ) );
		$cats   = is_wp_error( $cats ) ? array() : array_map( function ( $x ) { return html_entity_decode( $x, ENT_QUOTES, 'UTF-8' ); }, $cats );
		$level  = (string) get_post_meta( $id, '_rw_level', true );
		$price  = trim( (string) get_post_meta( $id, '_rw_price', true ) );
		$access = trim( (string) get_post_meta( $id, '_rw_access', true ) );
		$total  = rw_course_total_label( $id );
		$view   = $c->post_status === 'publish' ? get_permalink( $id ) : get_preview_post_link( $c );

		echo '<article class="rwl-card">';
		echo '<a class="rwl-thumb" href="' . esc_url( rw_builder_url( $id ) ) . '">' . ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy">' : '<span class="rwl-noimg">بلا صورة</span>' ) . '</a>';
		echo '<div class="rwl-body">';
		echo '<h2><a href="' . esc_url( rw_builder_url( $id ) ) . '">' . esc_html( get_the_title( $id ) !== '' ? get_the_title( $id ) : 'مساق بلا عنوان' ) . '</a></h2>';
		echo '<p class="rwl-by">بواسطة <b>' . esc_html( $author ) . '</b>' . ( $cats ? ' في <b>' . esc_html( implode( '، ', $cats ) ) . '</b>' : '' ) . '</p>';
		echo '<ul class="rwl-meta">';
		echo '<li>' . esc_html( $access !== '' ? $access : 'مدى الحياة' ) . '</li>';
		echo '<li>' . esc_html( $level !== '' && isset( $levels[ $level ] ) ? $levels[ $level ] : 'مستوى غير محدد' ) . '</li>';
		echo '<li>' . (int) $n['lessons'] . ' درسًا</li>';
		echo '<li>' . (int) $n['quizzes'] . ' اختبارات</li>';
		echo '<li>' . rw_course_students_total( $id ) . ' طلاب</li>';
		if ( $total !== '' ) { echo '<li>' . esc_html( $total ) . '</li>'; }
		echo '</ul>';
		echo '<p class="rwl-price">' . esc_html( $price !== '' ? $price : 'مجاني' ) . '</p>';
		echo '<span class="rwl-badge is-' . esc_attr( $c->post_status ) . '">' . esc_html( isset( $labels[ $c->post_status ] ) ? $labels[ $c->post_status ] : $c->post_status ) . '</span>';
		echo '</div>';

		echo '<div class="rwl-acts"><div class="rwl-btns">';
		echo '<a class="rwl-btn rwl-btn--solid" href="' . esc_url( rw_builder_url( $id ) ) . '">تعديل</a>';
		echo '<a class="rwl-btn rwl-btn--line" href="' . esc_url( $view ) . '" target="_blank" rel="noopener">معاينة</a>';
		echo '<details class="rwl-more"><summary aria-label="المزيد">⋮</summary><div class="rwl-menu">';
		if ( current_user_can( 'delete_post', $id ) ) {
			echo '<a class="is-danger" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rw_trash_course&id=' . $id ), 'rw_trash_course_' . $id ) ) . '" onclick="return confirm(\'نقل المساق إلى السلة؟\')">نقل إلى السلة</a>';
		}
		echo '</div></details></div>';
		echo '<small>آخر تحديث: ' . esc_html( get_the_modified_date( 'Y/m/d', $c ) . ' ' . get_the_modified_time( 'g:i a', $c ) ) . '</small>';
		echo '</div></article>';
	}
	wp_reset_postdata();

	if ( $q->max_num_pages > 1 ) {
		echo '<nav class="rwl-pages">' . wp_kses_post( paginate_links( array(
			'base'      => add_query_arg( 'paged', '%#%' ),
			'format'    => '',
			'current'   => $paged,
			'total'     => (int) $q->max_num_pages,
			'prev_text' => '‹',
			'next_text' => '›',
		) ) ) . '</nav>';
	}
	echo '</div>';
}

/* ---------- المجموعات والحقائب والوسوم تحت «المساقات» ----------
 * نوع المساق مسجَّل داخل قائمة «الاستيراد» (show_in_menu = 'rw-import')، ووردبريس لا يُظهر قوائم تصنيفاته إلا تحت قائمة النوع نفسه،
 * فلم تكن تظهر في أي مكان. نضيفها هنا تحت قائمة «المساقات» الظاهرة، ونُبقي القائمة مضاءة أثناء العمل فيها. */
function rw_courses_tax_menu() {
	return array( 'rw_group' => 'المجموعات', 'rw_bag' => 'الحقائب التعليمية', 'rw_tag' => 'الوسوم' );
}
add_action( 'admin_menu', function () {
	foreach ( rw_courses_tax_menu() as $tax => $label ) {
		$t = get_taxonomy( $tax );
		if ( ! $t ) { continue; }
		add_submenu_page( 'rw-courses', $label, $label, $t->cap->manage_terms, 'edit-tags.php?taxonomy=' . $tax . '&post_type=rw_course' );
	}
}, 25 );
add_filter( 'parent_file', function ( $parent ) {
	global $taxnow;
	return ( ! empty( $taxnow ) && isset( rw_courses_tax_menu()[ $taxnow ] ) ) ? 'rw-courses' : $parent;
} );
add_filter( 'submenu_file', function ( $file ) {
	global $taxnow;
	return ( ! empty( $taxnow ) && isset( rw_courses_tax_menu()[ $taxnow ] ) ) ? 'edit-tags.php?taxonomy=' . $taxnow . '&post_type=rw_course' : $file;
} );

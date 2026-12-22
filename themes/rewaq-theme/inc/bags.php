<?php
/**
 * الحقائب التعليمية (rw_bag: تصنيف فئوي) والمجموعات (rw_group: تصنيف موضوعي): كلٌّ منهما يجمع مجموعة من المساقات.
 * - من لوحة التحكم: شاشة الحقيبة تعرض قائمة المساقات لاختيار ما يدخل فيها (إضافة وإزالة)، مع صورة الغلاف (functions.php).
 * - من المنشئ: يمكن أيضًا إسناد الحقائب للمساق من تبويب التصنيفات (inc/builder.php)؛ الطريقتان تحدّثان العلاقة نفسها.
 * - في الواجهة: صفحة «كل الحقائب» على /{slug}/ ، وصفحة كل حقيبة بمساقاتها (taxonomy-rw_bag.php).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** إعدادات التصنيفين: الحقائب (فئوي) والمجموعات (موضوعي) */
function rw_tax_sections() {
	return array(
		'rw_bag'   => array( 'key' => 'bag',   'var' => 'rw_bags',   'title' => 'الحقائب التعليمية', 'one' => 'الحقيبة', 'tpl' => 'archive-rw_bag.php',
			'intro' => 'كل حقيبة تجمع مجموعة من المساقات المتكاملة في مجال واحد، لتسير فيها خطوة بخطوة.', 'btn' => 'استعرض الحقيبة', 'in' => 'في هذه الحقيبة', 'all' => 'كل الحقائب التعليمية', 'none' => 'لا توجد حقائب تعليمية منشورة بعد.', 'empty' => 'لا توجد مساقات منشورة في هذه الحقيبة بعد.', 'field' => 'مساقات الحقيبة', 'hint' => 'حدّد المساقات التي تتكوّن منها هذه الحقيبة.' ),
		'rw_group' => array( 'key' => 'group', 'var' => 'rw_groups', 'title' => 'المجموعات', 'one' => 'المجموعة', 'tpl' => 'archive-rw_group.php',
			'intro' => 'مساقات مرتبة حسب الموضوع، اختر المجموعة التي تهمّك.', 'btn' => 'استعرض المجموعة', 'in' => 'في هذه المجموعة', 'all' => 'كل المجموعات', 'none' => 'لا توجد مجموعات منشورة بعد.', 'empty' => 'لا توجد مساقات منشورة في هذه المجموعة بعد.', 'field' => 'مساقات المجموعة', 'hint' => 'حدّد المساقات التي تنتمي إلى هذه المجموعة.' ),
	);
}

/** أيقونة بجانب عنوان الحقيبة (حقيبة) أو المجموعة (طبقات)، بلون النص الحالي */
function rw_tax_icon( $tax ) {
	$paths = $tax === 'rw_group'
		? '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>'
		: '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>';
	return '<svg class="rw-ticon rw-ticon--' . ( $tax === 'rw_group' ? 'group' : 'bag' ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths . '</svg>';
}

/** رابط صفحة كل الحقائب */
function rw_bags_url() {
	return home_url( '/' . rw_slugs()['bag'] . '/' );
}
/** رابط صفحة كل المجموعات */
function rw_groups_url() {
	return home_url( '/' . rw_slugs()['group'] . '/' );
}

/** المساقات (كل الحالات عدا السلة) لقائمة الاختيار في لوحة التحكم */
function rw_bag_admin_courses() {
	return get_posts( array(
		'post_type'      => 'rw_course',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => 1000,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	) );
}

/** حقل اختيار المساقات في شاشتي «إضافة» و«تعديل» الحقيبة */
function rw_bag_courses_field( $term_id = 0, $tax = 'rw_bag' ) {
	$cf  = rw_tax_sections()[ $tax ];
	$sel = $term_id ? array_map( 'intval', (array) get_objects_in_term( $term_id, $tax ) ) : array();
	$h   = '<input type="hidden" name="rw_bag_courses_sent" value="1">';
	$h  .= '<input type="search" class="regular-text" placeholder="ابحث في المساقات…" style="margin-bottom:6px;max-width:100%" oninput="var q=this.value.trim().toLowerCase();this.parentNode.querySelectorAll(\'.rw-bagc label\').forEach(function(l){l.style.display=l.textContent.toLowerCase().indexOf(q)>-1?\'\':\'none\'})">';
	$h  .= '<div class="rw-bagc" style="max-height:280px;overflow:auto;border:1px solid #c3c4c7;background:#fff;padding:8px 12px;max-width:520px">';
	$courses = rw_bag_admin_courses();
	if ( ! $courses ) { $h .= '<p>لا توجد مساقات بعد.</p>'; }
	foreach ( $courses as $c ) {
		$st = $c->post_status === 'publish' ? '' : ' (' . ( function_exists( 'rw_courses_status_labels' ) && isset( rw_courses_status_labels()[ $c->post_status ] ) ? rw_courses_status_labels()[ $c->post_status ] : $c->post_status ) . ')';
		$h .= '<label style="display:block;margin:4px 0"><input type="checkbox" name="rw_bag_courses[]" value="' . (int) $c->ID . '"' . checked( in_array( (int) $c->ID, $sel, true ), true, false ) . '> ' . esc_html( get_the_title( $c ) . $st ) . '</label>';
	}
	return $h . '</div><p class="description">' . esc_html( $cf['hint'] ) . '</p>';
}

foreach ( array( 'rw_bag', 'rw_group' ) as $rw_t ) {
	add_action( $rw_t . '_add_form_fields', function () use ( $rw_t ) {
		echo '<div class="form-field"><label>' . esc_html( rw_tax_sections()[ $rw_t ]['field'] ) . '</label>' . rw_bag_courses_field( 0, $rw_t ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} );
	add_action( $rw_t . '_edit_form_fields', function ( $term ) use ( $rw_t ) {
		echo '<tr class="form-field"><th>' . esc_html( rw_tax_sections()[ $rw_t ]['field'] ) . '</th><td>' . rw_bag_courses_field( (int) $term->term_id, $rw_t ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} );
	/* المعامل الثالث لهذين الخطافين في ووردبريس الحديث مصفوفة وسائط لا اسم التصنيف؛ فنمرّر التصنيف صراحةً */
	add_action( 'created_' . $rw_t, function ( $term_id, $tt_id = 0 ) use ( $rw_t ) { rw_bag_save_courses( $term_id, $tt_id, $rw_t ); }, 20, 2 );
	add_action( 'edited_' . $rw_t, function ( $term_id, $tt_id = 0 ) use ( $rw_t ) { rw_bag_save_courses( $term_id, $tt_id, $rw_t ); }, 20, 2 );
}

/** حفظ المساقات المختارة: يُضاف التصنيف للمحدَّد ويُزال من غير المحدَّد (دون المساس بتصنيفات المساق الأخرى) */
function rw_bag_save_courses( $term_id, $tt_id = 0, $tax = '' ) {
	if ( ! is_string( $tax ) || ! isset( rw_tax_sections()[ $tax ] ) ) { $t = get_term( $term_id ); $tax = ( $t && ! is_wp_error( $t ) ) ? $t->taxonomy : 'rw_bag'; }
	if ( empty( $_POST['rw_bag_courses_sent'] ) || ! current_user_can( 'assign_term', $term_id ) ) { return; } // phpcs:ignore WordPress.Security.NonceVerification -- نونس شاشة التصنيف يُفحص في ووردبريس قبل الخطاف
	$want = isset( $_POST['rw_bag_courses'] ) && is_array( $_POST['rw_bag_courses'] ) ? array_map( 'absint', wp_unslash( $_POST['rw_bag_courses'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
	$have = array_map( 'intval', (array) get_objects_in_term( $term_id, $tax ) );
	foreach ( array_diff( $want, $have ) as $cid ) {
		if ( get_post_type( $cid ) === 'rw_course' && current_user_can( 'edit_post', $cid ) ) { wp_set_object_terms( $cid, array( (int) $term_id ), $tax, true ); }
	}
	foreach ( array_diff( $have, $want ) as $cid ) {
		if ( get_post_type( $cid ) === 'rw_course' && current_user_can( 'edit_post', $cid ) ) { wp_remove_object_terms( $cid, (int) $term_id, $tax ); }
	}
}

/* اختيار مستوى فرعي يختار حقيبته (وأمّها إن وُجدت) تلقائيًا: من الخادم عند أي حفظ (محرر كلاسيكي أو كتل أو شاشة الحقيبة) */
add_action( 'set_object_terms', function ( $object_id, $terms, $tt_ids, $taxonomy, $append ) {
	static $busy = false;
	if ( $busy || $taxonomy !== 'rw_bag' || empty( $tt_ids ) ) { return; }
	$need = array();
	foreach ( (array) $tt_ids as $tt ) {
		$t = get_term_by( 'term_taxonomy_id', (int) $tt, 'rw_bag' );
		if ( $t && ! is_wp_error( $t ) ) { $need = array_merge( $need, get_ancestors( (int) $t->term_id, 'rw_bag', 'taxonomy' ) ); }
	}
	$need = array_unique( array_map( 'intval', $need ) );
	if ( ! $need ) { return; }
	$busy = true;
	wp_set_object_terms( (int) $object_id, $need, 'rw_bag', true );
	$busy = false;
}, 10, 5 );

/* ترحيل لمرة واحدة: المساقات المصنّفة في مستوى فرعي فقط تُلحق بحقيبتها الأصل (ما قبل التفعيل التلقائي) */
add_action( 'admin_init', function () {
	if ( get_option( 'rw_bag_parents_v1' ) === '1' || ! current_user_can( 'manage_options' ) ) { return; }
	$ids = get_posts( array( 'post_type' => 'rw_course', 'post_status' => 'any', 'fields' => 'ids', 'nopaging' => true, 'no_found_rows' => true ) );
	foreach ( $ids as $cid ) {
		$have = wp_get_object_terms( $cid, 'rw_bag', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $have ) || ! $have ) { continue; }
		$need = array();
		foreach ( $have as $tid ) { $need = array_merge( $need, get_ancestors( (int) $tid, 'rw_bag', 'taxonomy' ) ); }
		$need = array_diff( array_unique( array_map( 'intval', $need ) ), array_map( 'intval', $have ) );
		if ( $need ) { wp_set_object_terms( $cid, array_values( $need ), 'rw_bag', true ); }
	}
	update_option( 'rw_bag_parents_v1', '1', false );
} );

/* ... ومن الواجهة: تأشير مربع المستوى يؤشّر آباءه فورًا في شاشة تحرير المساق (المحرر الكلاسيكي) */
add_action( 'admin_footer-post.php', 'rw_bag_check_parents_js' );
add_action( 'admin_footer-post-new.php', 'rw_bag_check_parents_js' );
function rw_bag_check_parents_js() {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'rw_course' ) { return; }
	?>
	<script>
	(function () {
		var box = document.getElementById('rw_bagchecklist');
		if (!box) return;
		box.addEventListener('change', function (e) {
			var i = e.target;
			if (!i || i.type !== 'checkbox' || !i.checked) return;
			var li = i.closest('li');
			while (li && (li = li.parentElement && li.parentElement.closest('li'))) {
				var p = li.querySelector(':scope > label input[type=checkbox]');
				if (p) p.checked = true;
			}
		});
	})();
	</script>
	<?php
}

/* ---------- صفحة «كل الحقائب» ---------- */
add_filter( 'query_vars', function ( $v ) { $v[] = 'rw_bags'; $v[] = 'rw_groups'; return $v; } );

/** أي صفحة قوائم تصنيف نحن فيها الآن؟ يعيد مفتاح التصنيف أو '' */
function rw_tax_list_page() {
	foreach ( rw_tax_sections() as $tax => $c ) {
		if ( get_query_var( $c['var'] ) ) { return $tax; }
	}
	return '';
}

add_action( 'init', function () {
	foreach ( rw_tax_sections() as $c ) {
		add_rewrite_rule( '^' . preg_quote( rw_slugs()[ $c['key'] ], '#' ) . '/?$', 'index.php?' . $c['var'] . '=1', 'top' );
	}
}, 21 );

/* تُحدَّث قواعد الروابط مرة واحدة بعد تفعيل هذه الميزة */
add_action( 'init', function () {
	if ( get_option( 'rw_bags_rewrite_v2' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'rw_bags_rewrite_v2', '1' );
	}
}, 99 );

add_filter( 'pre_handle_404', function ( $pre, $q ) {
	foreach ( rw_tax_sections() as $c ) { if ( $q->get( $c['var'] ) ) { return true; } }
	return $pre;
}, 10, 2 );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) { return; }
	foreach ( rw_tax_sections() as $c ) {
		if ( ! $q->get( $c['var'] ) ) { continue; }
		$q->set( 'post_type', 'rw_course' );
		$q->set( 'posts_per_page', 1 );
		$q->set( 'no_found_rows', true );
		$q->is_home = false;
		$q->is_archive = true;
	}
} );

add_filter( 'template_include', function ( $t ) {
	$tax = rw_tax_list_page();
	if ( $tax ) {
		$f = get_template_directory() . '/' . rw_tax_sections()[ $tax ]['tpl'];
		if ( file_exists( $f ) ) { return $f; }
	}
	return $t;
}, 100 );

add_filter( 'document_title_parts', function ( $p ) {
	$tax = rw_tax_list_page();
	if ( $tax ) { $p['title'] = rw_tax_sections()[ $tax ]['title']; }
	return $p;
} );
add_filter( 'body_class', function ( $c ) {
	if ( rw_tax_list_page() ) { $c[] = 'rw-bags-page'; }
	return $c;
} );

/** عدد المساقات المنشورة في تصنيف، ويشمل مساقات مستوياته الفرعية */
function rw_term_course_count( $term ) {
	static $cache = null, $dirty = false;
	if ( $cache === null ) { $cache = get_transient( 'rw_term_counts' ); $cache = is_array( $cache ) ? $cache : array(); }
	if ( ! $term || empty( $term->term_id ) ) { return 0; }
	$k = $term->taxonomy . ':' . $term->term_id;
	if ( ! isset( $cache[ $k ] ) ) {
		$q = new WP_Query( array(
			'post_type' => 'rw_course', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids',
			'tax_query' => array( array( 'taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => (int) $term->term_id, 'include_children' => true ) ),
		) );
		$cache[ $k ] = (int) $q->found_posts;
		if ( ! $dirty ) { $dirty = true; add_action( 'shutdown', function () use ( &$cache ) { if ( ! did_action( 'rw_term_counts_flush' ) ) { set_transient( 'rw_term_counts', $cache, 12 * HOUR_IN_SECONDS ); } } ); }
	}
	return $cache[ $k ];
}
/* أي تغيير في المساقات أو تصنيفاتها يعيد العدّ */
function rw_term_counts_flush() { delete_transient( 'rw_term_counts' ); do_action( 'rw_term_counts_flush' ); }
foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $rw_h ) { add_action( $rw_h, 'rw_term_counts_flush' ); }
add_action( 'set_object_terms', function ( $id, $t, $tt, $tax ) { if ( in_array( $tax, array( 'rw_bag', 'rw_group' ), true ) ) { rw_term_counts_flush(); } }, 10, 4 );
add_action( 'transition_post_status', function ( $new, $old, $p ) { if ( $p->post_type === 'rw_course' && $new !== $old ) { rw_term_counts_flush(); } }, 10, 3 );
add_action( 'deleted_post', function ( $id, $p ) { if ( $p && $p->post_type === 'rw_course' ) { rw_term_counts_flush(); } }, 10, 2 );

/** المستويات الفرعية المباشرة لحقيبة (التي فيها مساق منشور، مباشرة أو في مستوى أدنى) */
function rw_bag_children( $term_id, $tax = 'rw_bag' ) {
	$kids = get_terms( array( 'taxonomy' => $tax, 'parent' => (int) $term_id, 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( is_wp_error( $kids ) ) { return array(); }
	return array_values( array_filter( $kids, function ( $t ) { return rw_term_course_count( $t ) > 0; } ) );
}

/** اسم التصنيف مسبوقًا بآبائه: «الحقيبة › المستوى» */
function rw_term_path_text( $term, $sep = ' › ' ) {
	$names = array();
	foreach ( array_reverse( get_ancestors( (int) $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $aid ) {
		$a = get_term( $aid, $term->taxonomy );
		if ( $a && ! is_wp_error( $a ) ) { $names[] = $a->name; }
	}
	$names[] = $term->name;
	return implode( $sep, $names );
}

/** التصنيفات (حقائب أو مجموعات) التي فيها مساق منشور واحد على الأقل. الحقائب: المستوى الأعلى فقط (المستويات الفرعية داخل صفحة كل حقيبة) */
function rw_bags_list( $tax = 'rw_bag' ) {
	$args = array( 'taxonomy' => $tax, 'hide_empty' => $tax === 'rw_bag' ? false : true, 'orderby' => 'name' );
	if ( $tax === 'rw_bag' ) { $args['parent'] = 0; }
	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) ) { return array(); }
	if ( $tax === 'rw_bag' ) { $terms = array_values( array_filter( $terms, function ( $t ) { return rw_term_course_count( $t ) > 0; } ) ); }
	return $terms;
}

/* صفحة الحقيبة ذات المستويات: كل مستوى يُعرض بعنوانه ومساقاته في الصفحة نفسها (rw_bag_level_courses)،
   والاستعلام الرئيسي يعرض في نهايتها المساقات غير المصنفة ضمن أي مستوى فقط */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_tax( 'rw_bag' ) ) { return; }
	$t = $q->get_queried_object();
	if ( ! $t || empty( $t->term_id ) || ! rw_bag_children( $t->term_id ) ) { return; }
	$levels = get_term_children( (int) $t->term_id, 'rw_bag' );
	$tq     = array( array( 'taxonomy' => 'rw_bag', 'field' => 'term_id', 'terms' => array( (int) $t->term_id ), 'include_children' => false ) );
	if ( $levels && ! is_wp_error( $levels ) ) {
		$tq[] = array( 'taxonomy' => 'rw_bag', 'field' => 'term_id', 'terms' => array_map( 'intval', $levels ), 'operator' => 'NOT IN', 'include_children' => false );
	}
	$tq['relation'] = 'AND';
	$q->set( 'tax_query', $tq );
}, 20 );

/** مساقات مستوى واحد (تشمل مستوياته الأدنى إن وُجدت) */
function rw_bag_level_courses( $term_id ) {
	return new WP_Query( array(
		'post_type' => 'rw_course', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true,
		'tax_query' => array( array( 'taxonomy' => 'rw_bag', 'field' => 'term_id', 'terms' => (int) $term_id, 'include_children' => true ) ),
	) );
}

/** سكربت تصفية صفحة المساقات */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_post_type_archive( array( 'rw_course', 'rw_book' ) ) ) {
		wp_enqueue_script( 'rewaq-filter', get_template_directory_uri() . '/assets/filter.js', array(), wp_get_theme()->get( 'Version' ), true );
	}
} );

/* =====================================================================
   حقول إضافية في شاشة الحقيبة:
   1) «دراسة ضرورية»: حقائب أو مساقات أخرى (قائمة منسدلة يُبحث فيها بالكتابة) تظهر فوق المستويات في صفحة الحقيبة.
   2) «القسم العلوي المميّز»: أظهر هذه الحقيبة في أعلى صفحة «كل الحقائب» (مع ترتيب).
   ===================================================================== */

/** خيارات القائمة: كل الحقائب (عدا الحقيبة نفسها) ثم كل المساقات */
/** الحقيبة الأصل (المستوى الأعلى) لأي حقيبة أو مستوى؛ تعيد معرّف الحقيبة نفسها إن كانت أصلًا */
function rw_bag_root_id( $term_id ) {
	$term_id = (int) $term_id;
	$anc     = get_ancestors( $term_id, 'rw_bag', 'taxonomy' );
	return $anc ? (int) end( $anc ) : $term_id;
}

function rw_bag_required_options( $self_id = 0 ) {
	$out  = array();
	$self_root = $self_id ? rw_bag_root_id( $self_id ) : 0;
	/* الحقائب الأصلية فقط؛ تُشتق من كل الحقائب والمستويات: كل مستوى يُمثَّل بحقيبته الأصل حتى لا تسقط حقيبة فيها مستويات */
	$terms = get_terms( array( 'taxonomy' => 'rw_bag', 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( ! is_wp_error( $terms ) ) {
		$roots = array();
		foreach ( $terms as $t ) {
			$r = rw_bag_root_id( (int) $t->term_id );
			$rt = ( $r === (int) $t->term_id ) ? $t : get_term( $r, 'rw_bag' );
			if ( ! $rt || is_wp_error( $rt ) ) { $r = (int) $t->term_id; $rt = $t; }
			$roots[ $r ] = $rt;
		}
		foreach ( $roots as $rid => $rt ) {
			if ( (int) $rid === (int) $self_root ) { continue; }
			$out[] = array( 'v' => 'b:' . (int) $rid, 'l' => $rt->name, 'g' => 'حقيبة' );
		}
		usort( $out, function ( $a, $b ) { return strcmp( $a['l'], $b['l'] ); } );
	}
	foreach ( rw_bag_admin_courses() as $c ) {
		$out[] = array( 'v' => 'c:' . (int) $c->ID, 'l' => get_the_title( $c ), 'g' => 'مساق' );
	}
	return $out;
}

/** حقل «دراسة ضرورية»: اختيار متعدد قابل للبحث بالكتابة */
function rw_bag_required_field( $term_id = 0 ) {
	static $assets = false;
	$sel  = $term_id ? get_term_meta( $term_id, 'rw_required', true ) : array();
	if ( is_array( $sel ) ) { /* قيم قديمة تشير إلى مستوى فرعي تُعرض كحقيبته الأصل */
		$sel = array_values( array_unique( array_map( function ( $v ) {
			return ( is_string( $v ) && preg_match( '/^b:(\d+)$/', $v, $m ) ) ? 'b:' . rw_bag_root_id( (int) $m[1] ) : $v;
		}, $sel ) ) );
	}
	$data = wp_json_encode( array( 'opts' => rw_bag_required_options( $term_id ), 'sel' => is_array( $sel ) ? array_values( $sel ) : array() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	$h    = '';
	if ( ! $assets ) {
		$assets = true;
		$h .= '<style>
		.rw-req{max-width:560px;position:relative}
		.rw-req__chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}
		.rw-req__chip{display:inline-flex;align-items:center;gap:6px;background:#f0f6fc;border:1px solid #c3c4c7;border-radius:999px;padding:3px 4px 3px 10px;font-size:13px}
		.rw-req__chip small{background:#2271b1;color:#fff;border-radius:999px;padding:0 7px;font-size:11px}
		.rw-req__chip button{border:0;background:none;cursor:pointer;font-size:16px;line-height:1;color:#b32d2e;padding:0 6px}
		.rw-req__q{width:100%;max-width:100%}
		.rw-req__list{position:absolute;inset-inline:0;z-index:50;margin:2px 0 0;padding:4px;list-style:none;max-height:260px;overflow:auto;background:#fff;border:1px solid #8c8f94;border-radius:4px;box-shadow:0 4px 14px rgba(0,0,0,.15)}
		.rw-req__list[hidden]{display:none}
		.rw-req__list li{display:flex;justify-content:space-between;gap:10px;padding:7px 10px;border-radius:4px;cursor:pointer;margin:0}
		.rw-req__list li.is-act,.rw-req__list li:hover{background:#f0f6fc}
		.rw-req__list li small{color:#646970;flex:none}
		.rw-req__list li.rw-req__none{cursor:default;color:#646970}
		</style>';
		$h .= '<script>(function(){
		function norm(s){return String(s).toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g,"").replace(/[إأآٱ]/g,"ا").replace(/ى/g,"ي").replace(/ة/g,"ه");}
		function init(box){
			if(box.__rwi){return;} box.__rwi=1;
			var d=JSON.parse(box.querySelector(".rw-req__data").textContent),opts=d.opts,map={};
			opts.forEach(function(o){map[o.v]=o;});
			var sel=d.sel.filter(function(v){return map[v];}),chips=box.querySelector(".rw-req__chips"),q=box.querySelector(".rw-req__q"),ul=box.querySelector(".rw-req__list"),shown=[],act=-1;
			function drawChips(){
				chips.innerHTML="";
				sel.forEach(function(v){
					var o=map[v],s=document.createElement("span"),i=document.createElement("input"),g=document.createElement("small"),t=document.createElement("span"),x=document.createElement("button");
					s.className="rw-req__chip";i.type="hidden";i.name="rw_required[]";i.value=v;g.textContent=o.g;t.textContent=o.l;
					x.type="button";x.setAttribute("aria-label","إزالة");x.textContent="×";
					x.onclick=function(){sel.splice(sel.indexOf(v),1);drawChips();render();};
					s.appendChild(i);s.appendChild(g);s.appendChild(t);s.appendChild(x);chips.appendChild(s);
				});
			}
			function setAct(n){var li=ul.querySelectorAll("li[data-i]");if(li[act]){li[act].className="";}act=n;if(li[act]){li[act].className="is-act";li[act].scrollIntoView&&li[act].scrollIntoView({block:"nearest"});}}
			function render(){
				var n=norm(q.value.trim());
				shown=opts.filter(function(o){return sel.indexOf(o.v)<0&&(n===""||norm(o.l).indexOf(n)>-1);}).slice(0,80);
				ul.innerHTML="";
				shown.forEach(function(o,i){var li=document.createElement("li"),a=document.createElement("span"),b=document.createElement("small");li.setAttribute("data-i",i);a.textContent=o.l;b.textContent=o.g;li.appendChild(a);li.appendChild(b);ul.appendChild(li);});
				if(!shown.length){var e=document.createElement("li");e.className="rw-req__none";e.textContent="لا نتائج";ul.appendChild(e);}
				act=-1;setAct(shown.length?0:-1);
			}
			function pick(o){sel.push(o.v);q.value="";drawChips();render();q.focus();}
			function open(){render();ul.hidden=false;}
			q.addEventListener("focus",open);q.addEventListener("click",function(){if(ul.hidden){open();}});
			q.addEventListener("input",open);
			q.addEventListener("blur",function(){ul.hidden=true;});
			q.addEventListener("keydown",function(e){
				if(e.key==="ArrowDown"||e.key==="ArrowUp"){e.preventDefault();if(ul.hidden){open();return;}if(shown.length){setAct((act+(e.key==="ArrowDown"?1:-1)+shown.length)%shown.length);}}
				else if(e.key==="Enter"){e.preventDefault();if(!ul.hidden&&shown[act]){pick(shown[act]);}}
				else if(e.key==="Escape"){ul.hidden=true;}
			});
			ul.addEventListener("mousedown",function(e){e.preventDefault();var li=e.target.closest("li[data-i]");if(li){pick(shown[+li.getAttribute("data-i")]);}});
			box.__rwreset=function(){sel=[];drawChips();};
			drawChips();
		}
		function all(){[].forEach.call(document.querySelectorAll("[data-rw-req]"),init);}
		if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",all);}else{all();}
		if(window.jQuery){jQuery(document).ajaxComplete(function(e,x,s){
			if(s&&s.data&&String(s.data).indexOf("action=add-tag")>-1&&String(s.data).indexOf("taxonomy=rw_bag")>-1){[].forEach.call(document.querySelectorAll("[data-rw-req]"),function(b){if(b.__rwreset){b.__rwreset();}});}
		});}
		})();</script>';
	}
	$h .= '<div class="rw-req" data-rw-req><div class="rw-req__chips"></div>'
		. '<input type="text" class="regular-text rw-req__q" placeholder="اكتب للبحث في الحقائب والمساقات ثم اختر…" autocomplete="off">'
		. '<ul class="rw-req__list" hidden></ul>'
		. '<script type="application/json" class="rw-req__data">' . $data . '</script></div>';
	return $h . '<p class="description">حقائب أو مساقات يُنصح بدراستها قبل هذه الحقيبة. تظهر في صفحة الحقيبة فوق المستويات بعنوان «دراسة ضرورية»، بترتيب اختيارك. اتركها فارغة لإخفاء القسم.</p>';
}

/** حقلا «القسم العلوي المميّز» */
function rw_bag_featured_field( $term_id = 0 ) {
	$on = $term_id ? (bool) get_term_meta( $term_id, 'rw_featured', true ) : false;
	$od = $term_id ? get_term_meta( $term_id, 'rw_featured_order', true ) : '';
	return '<label><input type="checkbox" name="rw_featured" value="1"' . checked( $on, true, false ) . '> أظهر هذه الحقيبة في القسم العلوي لصفحة «كل الحقائب»</label>'
		. '<p style="margin:8px 0 0"><label>الترتيب: <input type="number" name="rw_featured_order" value="' . esc_attr( $od ) . '" min="0" max="999" style="width:80px" placeholder="0"></label></p>'
		. '<p class="description">يظهر القسم فعليًا متى فُعّل من المظهر ← تخصيص ← «الحقائب: القسم العلوي المميّز».</p>';
}

add_action( 'rw_bag_add_form_fields', function () {
	echo '<input type="hidden" name="rw_bagx_sent" value="1">';
	echo '<div class="form-field"><label>دراسة ضرورية</label>' . rw_bag_required_field( 0 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرَّب داخل الدالة
	echo '<div class="form-field"><label>القسم العلوي المميّز</label>' . rw_bag_featured_field( 0 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );
add_action( 'rw_bag_edit_form_fields', function ( $term ) {
	echo '<tr class="form-field"><th>دراسة ضرورية</th><td><input type="hidden" name="rw_bagx_sent" value="1">' . rw_bag_required_field( (int) $term->term_id ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<tr class="form-field"><th>القسم العلوي المميّز</th><td>' . rw_bag_featured_field( (int) $term->term_id ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );

function rw_bag_save_extra( $term_id ) {
	if ( empty( $_POST['rw_bagx_sent'] ) || ! current_user_can( 'edit_term', $term_id ) ) { return; } // phpcs:ignore WordPress.Security.NonceVerification -- نونس شاشة التصنيف يُفحص قبل الخطاف
	$raw = isset( $_POST['rw_required'] ) && is_array( $_POST['rw_required'] ) ? wp_unslash( $_POST['rw_required'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
	$out = array();
	foreach ( $raw as $v ) {
		if ( ! is_string( $v ) || ! preg_match( '/^([bc]):(\d+)$/', $v, $m ) ) { continue; }
		$id = (int) $m[2];
		if ( $m[1] === 'b' ) {
			$t = get_term( $id, 'rw_bag' );
			if ( ! $t || is_wp_error( $t ) ) { continue; }
			$id = rw_bag_root_id( $id ); /* أي مستوى فرعي يُحفظ كحقيبته الأصل */
			if ( $id === (int) $term_id || $id === rw_bag_root_id( $term_id ) ) { continue; }
			$m[2] = (string) $id;
		} elseif ( get_post_type( $id ) !== 'rw_course' ) { continue; }
		$out[ $m[1] . ':' . $id ] = 1;
	}
	$out = array_keys( $out );
	if ( $out ) { update_term_meta( $term_id, 'rw_required', $out ); } else { delete_term_meta( $term_id, 'rw_required' ); }

	if ( ! empty( $_POST['rw_featured'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		update_term_meta( $term_id, 'rw_featured', 1 );
		update_term_meta( $term_id, 'rw_featured_order', isset( $_POST['rw_featured_order'] ) ? absint( $_POST['rw_featured_order'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	} else {
		delete_term_meta( $term_id, 'rw_featured' );
		delete_term_meta( $term_id, 'rw_featured_order' );
	}
}
add_action( 'created_rw_bag', 'rw_bag_save_extra', 21 );
add_action( 'edited_rw_bag', 'rw_bag_save_extra', 21 );

/** عناصر «دراسة ضرورية» الصالحة للعرض: [ ['bag', WP_Term], ['course', WP_Post], ... ] */
function rw_bag_required_items( $term_id ) {
	$ids = get_term_meta( (int) $term_id, 'rw_required', true );
	$out = array();
	$seen_b = array();
	if ( ! is_array( $ids ) ) { return $out; }
	foreach ( $ids as $v ) {
		if ( ! is_string( $v ) || ! preg_match( '/^([bc]):(\d+)$/', $v, $m ) ) { continue; }
		$id = (int) $m[2];
		if ( $m[1] === 'b' ) {
			$t = get_term( rw_bag_root_id( $id ), 'rw_bag' ); /* قيم قديمة لمستوى فرعي تُعرض كحقيبته الأصل */
			if ( $t && ! is_wp_error( $t ) && empty( $seen_b[ $t->term_id ] ) && rw_term_course_count( $t ) > 0 ) { $seen_b[ $t->term_id ] = 1; $out[] = array( 'bag', $t ); }
		} else {
			$p = get_post( $id );
			if ( $p && $p->post_type === 'rw_course' && $p->post_status === 'publish' ) { $out[] = array( 'course', $p ); }
		}
	}
	return $out;
}

/** قسم بطاقات بنفس تنسيق مستويات الحقيبة: عنوان ثم شبكة */
function rw_bag_render_items( array $items, $title, $id, $intro = '', $list_ok = true ) {
	if ( ! $items ) { return; }
	$cls  = 'rw-grid' . ( $list_ok && rw_setting( 'arc_layout' ) === 'list' ? ' rw-grid--list' : '' );
	$cols = '--rw-cols:' . (int) rw_setting( 'arc_cols' );
	echo '<section class="rw-bag__level" id="' . esc_attr( $id ) . '"><h2 class="rw-bag__h rw-bag__lvl-h">' . esc_html( $title ) . '</h2>';
	if ( $intro !== '' ) { echo '<div class="rw-bag__sub"><p>' . esc_html( $intro ) . '</p></div>'; }
	echo '<div class="' . esc_attr( $cls ) . '" style="' . esc_attr( $cols ) . '">';
	foreach ( $items as $it ) {
		if ( $it[0] === 'bag' ) {
			get_template_part( 'template-parts/bag-card', null, array( 'term' => $it[1] ) );
		} else {
			global $post;
			$post = $it[1]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $post );
			get_template_part( 'template-parts/course-card' );
			wp_reset_postdata();
		}
	}
	echo '</div></section>';
}

/** القسم العلوي المميّز في صفحة «كل الحقائب» (يُفعَّل من التخصيص) */
function rw_bags_featured_render() {
	if ( ! get_theme_mod( 'rw_bagfeat_show', false ) ) { return; }
	$terms = get_terms( array( 'taxonomy' => 'rw_bag', 'hide_empty' => false, 'meta_key' => 'rw_featured', 'meta_value' => '1' ) );
	if ( is_wp_error( $terms ) || ! $terms ) { return; }
	$terms = array_values( array_filter( $terms, function ( $t ) { return rw_term_course_count( $t ) > 0; } ) );
	usort( $terms, function ( $a, $b ) {
		$x = (int) get_term_meta( $a->term_id, 'rw_featured_order', true );
		$y = (int) get_term_meta( $b->term_id, 'rw_featured_order', true );
		return $x === $y ? strcmp( $a->name, $b->name ) : $x - $y;
	} );
	$title = trim( (string) get_theme_mod( 'rw_bagfeat_title', 'حقائب مميّزة' ) );
	rw_bag_render_items( array_map( function ( $t ) { return array( 'bag', $t ); }, $terms ), $title !== '' ? $title : 'حقائب مميّزة', 'featured-bags', trim( (string) get_theme_mod( 'rw_bagfeat_intro', '' ) ), false );
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'rw_bagfeat', array( 'title' => 'الحقائب: القسم العلوي المميّز', 'priority' => 39, 'description' => 'يعرض حقائب تختارها فوق شبكة «كل الحقائب». اختر الحقائب من شاشة تعديل كل حقيبة (خانة «القسم العلوي المميّز»).' ) );
	$wp->add_setting( 'rw_bagfeat_show', array( 'default' => false, 'sanitize_callback' => function ( $v ) { return (bool) $v; } ) );
	$wp->add_control( 'rw_bagfeat_show', array( 'section' => 'rw_bagfeat', 'type' => 'checkbox', 'label' => 'إظهار القسم العلوي' ) );
	$wp->add_setting( 'rw_bagfeat_title', array( 'default' => 'حقائب مميّزة', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp->add_control( 'rw_bagfeat_title', array( 'section' => 'rw_bagfeat', 'type' => 'text', 'label' => 'عنوان القسم' ) );
	$wp->add_setting( 'rw_bagfeat_intro', array( 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp->add_control( 'rw_bagfeat_intro', array( 'section' => 'rw_bagfeat', 'type' => 'textarea', 'label' => 'نص قصير تحت العنوان (اختياري)' ) );
} );

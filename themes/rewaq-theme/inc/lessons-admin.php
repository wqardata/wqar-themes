<?php
/**
 * قائمة «الدروس المستوردة» (edit.php?post_type=rw_lesson): تصفية بالحالة (منشور / مسودة / خاص ...) وبالمساق،
 * عمود المساق، وإجراءات جماعية لتغيير الحالة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_lessons_is_list() {
	global $typenow;
	return is_admin() && ( $typenow === 'rw_lesson' || ( isset( $_GET['post_type'] ) && $_GET['post_type'] === 'rw_lesson' ) );
}

/* مرشّحات أعلى الجدول */
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( $type !== 'rw_lesson' ) { return; }
	$st = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : '';
	$cs = isset( $_GET['rw_course'] ) ? (int) $_GET['rw_course'] : 0;
	$labels = array( 'publish' => 'منشور', 'draft' => 'مسودة', 'private' => 'خاص', 'pending' => 'بانتظار المراجعة' );

	echo '<select name="post_status"><option value="">كل الحالات</option>';
	foreach ( $labels as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $st, $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select>';

	$courses = get_posts( array( 'post_type' => 'rw_course', 'post_status' => 'any', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
	echo '<select name="rw_course"><option value="0">كل المساقات</option>';
	foreach ( $courses as $c ) { echo '<option value="' . (int) $c->ID . '"' . selected( $cs, (int) $c->ID, false ) . '>' . esc_html( get_the_title( $c ) ) . '</option>'; }
	echo '</select>';
} );

/* تطبيق تصفية المساق */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || $q->get( 'post_type' ) !== 'rw_lesson' ) { return; }
	$cs = isset( $_GET['rw_course'] ) ? (int) $_GET['rw_course'] : 0;
	if ( $cs > 0 ) { $q->set( 'post_parent', $cs ); }
	/* «الكل» يشمل الخاص أيضًا */
	if ( empty( $_GET['post_status'] ) || $_GET['post_status'] === 'all' ) {
		$q->set( 'post_status', array( 'publish', 'draft', 'pending', 'private', 'future' ) );
	}
} );

/* عمود المساق والحالة */
add_filter( 'manage_rw_lesson_posts_columns', function ( $c ) {
	$out = array();
	foreach ( $c as $k => $v ) {
		$out[ $k ] = $v;
		if ( $k === 'title' ) { $out['rw_course'] = 'المساق'; $out['rw_status'] = 'الحالة'; }
	}
	return $out;
} );
add_action( 'manage_rw_lesson_posts_custom_column', function ( $col, $id ) {
	$p = get_post( $id );
	if ( $col === 'rw_course' ) {
		if ( $p && $p->post_parent ) {
			$l = admin_url( 'edit.php?post_type=rw_lesson&rw_course=' . (int) $p->post_parent );
			echo '<a href="' . esc_url( $l ) . '">' . esc_html( get_the_title( $p->post_parent ) ) . '</a>';
		} else { echo '—'; }
	} elseif ( $col === 'rw_status' && $p ) {
		$m = array( 'publish' => 'منشور', 'draft' => 'مسودة', 'private' => 'خاص', 'pending' => 'بانتظار المراجعة', 'future' => 'مجدول' );
		echo esc_html( isset( $m[ $p->post_status ] ) ? $m[ $p->post_status ] : $p->post_status );
	}
}, 10, 2 );

/* إجراءات جماعية */
add_filter( 'bulk_actions-edit-rw_lesson', function ( $a ) {
	$a['rw_publish'] = 'تحويل إلى: منشور';
	$a['rw_draft']   = 'تحويل إلى: مسودة';
	$a['rw_private'] = 'تحويل إلى: خاص';
	return $a;
} );
add_filter( 'handle_bulk_actions-edit-rw_lesson', function ( $redirect, $action, $ids ) {
	$map = array( 'rw_publish' => 'publish', 'rw_draft' => 'draft', 'rw_private' => 'private' );
	if ( ! isset( $map[ $action ] ) ) { return $redirect; }
	/* النشر والتحويل إلى «خاص» يحتاجان صلاحية النشر، لا التحرير فقط (وإلا نشر المساهم دروسه دون مراجعة) */
	$pt = get_post_type_object( 'rw_lesson' );
	if ( $map[ $action ] !== 'draft' && ( ! $pt || ! current_user_can( $pt->cap->publish_posts ) || ( function_exists( 'rw_review_required' ) && rw_review_required() ) ) ) { return add_query_arg( 'rw_changed', 0, $redirect ); }
	$n = 0;
	foreach ( $ids as $id ) {
		if ( get_post_type( $id ) === 'rw_lesson' && current_user_can( 'edit_post', $id ) ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_status' => $map[ $action ] ) );
			$n++;
		}
	}
	return add_query_arg( 'rw_changed', $n, $redirect );
}, 10, 3 );
add_action( 'admin_notices', function () {
	if ( rw_lessons_is_list() && isset( $_GET['rw_changed'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>تم تغيير حالة ' . (int) $_GET['rw_changed'] . ' درسًا.</p></div>';
	}
} );

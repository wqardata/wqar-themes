<?php
/**
 * الصوتي والمقالة: منقولان من قالب وقار.
 * - «صوتي» (rw_audio): نوع محتوى برابط ساوند كلاود أو Google Drive أو ملف mp3، بنفس صندوق الفيديو وصفحة العرض نفسها.
 * - «مقالة» (المقالات القياسية): تسميات «إضافة مقالة» + صندوق «كاتب المقالة» (الكاتب والمصدر) + قالب عرض.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ===== الصوتي ===== */
add_action( 'init', function () {
	register_post_type( 'rw_audio', array(
		'labels' => array(
			'name'               => 'الصوتيات',
			'singular_name'      => 'صوتي',
			'name_admin_bar'     => 'صوتي', /* خيار «+ جديد» في الشريط العلوي */
			'menu_name'          => 'الصوتيات',
			'add_new'            => 'إضافة صوتي',
			'add_new_item'       => 'إضافة صوتي جديد',
			'edit_item'          => 'تعديل الصوتي',
			'new_item'           => 'صوتي جديد',
			'view_item'          => 'عرض الصوتي',
			'search_items'       => 'بحث في الصوتيات',
			'not_found'          => 'لا توجد صوتيات',
			'not_found_in_trash' => 'لا توجد صوتيات في سلة المهملات',
			'all_items'          => 'الصوتيات', /* اسمه في قائمة «المكتبة» */
		),
		'public'        => true,
		'show_in_rest'  => true,
		'show_in_menu'  => 'edit.php?post_type=rw_book', /* تحت قائمة «المكتبة» (inc/library-menu.php) */
		'menu_position' => 10,
		'menu_icon'     => 'dashicons-format-audio',
		'has_archive'   => 'audios',
		'rewrite'       => array( 'slug' => 'audio-item', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
	) );
	/* تحديث قواعد الروابط مرة واحدة بعد تسجيل النوع الجديد */
	if ( get_option( 'rw_audio_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'rw_audio_rewrite', '1' );
	}
}, 9 );

/* البحث يشمل الصوتيات */
add_filter( 'rw_search_types', function ( $types ) {
	$types['rw_audio'] = 'صوتيات';
	return $types;
} );

/* ===== المقالة ===== */
add_filter( 'post_type_labels_post', function ( $l ) {
	$l->add_new      = 'إضافة مقالة';
	$l->add_new_item = 'إضافة مقالة جديدة';
	$l->all_items    = 'كل المقالات';
	return $l;
} );

/** كاتب المقالة أو مصدرها (مع قراءة بيانات وقار القديمة إن وُجدت) */
function rw_art_meta( $id, $key ) {
	$v = trim( (string) get_post_meta( $id, '_rw_' . $key, true ) );
	if ( $v === '' ) $v = trim( (string) get_post_meta( $id, '_wqar_' . $key, true ) );
	return $v;
}

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'rw_post_author', 'كاتب المقالة', function ( $post ) {
		wp_nonce_field( 'rw_post_author', 'rw_post_author_nonce' );
		echo '<p style="margin:0"><input type="text" name="rw_author" value="' . esc_attr( rw_art_meta( $post->ID, 'author' ) ) . '" style="width:100%" placeholder="اسم الكاتب (اختياري)"></p>';
		echo '<p style="margin:8px 0 0"><input type="text" name="rw_source" value="' . esc_attr( rw_art_meta( $post->ID, 'source' ) ) . '" style="width:100%" placeholder="المصدر (اختياري)"></p>';
	}, 'post', 'side', 'high', array( '__back_compat_meta_box' => true ) );
} );

add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['rw_post_author_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rw_post_author_nonce'] ) ), 'rw_post_author' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $id ) ) return;
	update_post_meta( $id, '_rw_author', sanitize_text_field( wp_unslash( isset( $_POST['rw_author'] ) ? (string) $_POST['rw_author'] : '' ) ) );
	update_post_meta( $id, '_rw_source', sanitize_text_field( wp_unslash( isset( $_POST['rw_source'] ) ? (string) $_POST['rw_source'] : '' ) ) );
} );

add_action( 'init', function () {
	$auth = function ( $a, $k, $id ) { return current_user_can( 'edit_post', $id ); };
	foreach ( array( '_rw_author', '_rw_source' ) as $k ) {
		register_post_meta( 'post', $k, array( 'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => $auth ) );
	}
} );

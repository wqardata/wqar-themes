<?php
/**
 * قائمة «المكتبة» في لوحة التحكم: تجمع الكتب والدقائق العلمية (الفيديو) والصوتيات وتصنيفاتها وأدوات استيرادها
 * في قائمة رئيسية واحدة، بدل ثلاث قوائم متجاورة.
 *
 * الأنواع الثلاثة مسجَّلة بـ show_in_menu = RW_LIBRARY_MENU (رابط قائمة الكتب)، فيضعها ووردبريس تحت هذه القائمة.
 * لا يتغير أي رابط في الموقع ولا أي بيانات؛ التغيير في القائمة الجانبية فقط.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const RW_LIBRARY_MENU = 'edit.php?post_type=rw_book';

/* القائمة الأم: تُسجَّل قبل أن يضيف ووردبريس الأنواع تحتها (أولوية 10) */
add_action( 'admin_menu', function () {
	add_menu_page( 'المكتبة', 'المكتبة', 'edit_posts', RW_LIBRARY_MENU, '', 'dashicons-book-alt', 7 );
}, 5 );

/* تصنيفات الدقائق: ووردبريس لا يُظهر قوائم التصنيفات لنوع داخل قائمة غيره، فنضيفها يدويًا */
add_action( 'admin_menu', function () {
	$t = get_taxonomy( 'rw_video_cat' );
	if ( $t ) {
		add_submenu_page( RW_LIBRARY_MENU, $t->labels->name, 'تصنيفات الدقائق', $t->cap->manage_terms, 'edit-tags.php?taxonomy=rw_video_cat&post_type=rw_video' );
	}
}, 11 );
add_filter( 'parent_file', function ( $parent ) {
	global $taxnow;
	return $taxnow === 'rw_video_cat' ? RW_LIBRARY_MENU : $parent;
} );
add_filter( 'submenu_file', function ( $file ) {
	global $taxnow;
	return $taxnow === 'rw_video_cat' ? 'edit-tags.php?taxonomy=rw_video_cat&post_type=rw_video' : $file;
} );

/* ترتيب العناصر: الكتب، الدقائق وتصنيفاتها، الصوتيات، ثم أدوات الاستيراد في الآخر */
add_action( 'admin_menu', function () {
	global $submenu;
	if ( empty( $submenu[ RW_LIBRARY_MENU ] ) ) { return; }
	$order = array(
		'edit.php?post_type=rw_book',
		'edit.php?post_type=rw_video',
		'edit-tags.php?taxonomy=rw_video_cat&post_type=rw_video',
		'edit.php?post_type=rw_audio',
	);
	$rank = function ( $item ) use ( $order ) {
		$i = array_search( $item[2], $order, true );
		return $i === false ? 100 : $i;
	};
	/* إزالة التكرار: إذا أُضيف عنصر فرعي لنوع آخر قبل الكتب، يُدرج ووردبريس رابط القائمة الأم تلقائيًا بعنوان «المكتبة»،
	   ثم يضيف نوع الكتب الرابط نفسه مرة ثانية بعنوان «الكتب». نُبقي الأخير. */
	$items = array();
	foreach ( $submenu[ RW_LIBRARY_MENU ] as $it ) { $items[ $it[2] ] = $it; }
	$items = array_values( $items );
	foreach ( $items as $n => $it ) { $items[ $n ]['_pos'] = $n; }
	usort( $items, function ( $a, $b ) use ( $rank ) {
		$d = $rank( $a ) - $rank( $b );
		return $d !== 0 ? $d : $a['_pos'] - $b['_pos']; /* ما لم يُذكر يبقى بترتيبه الأصلي */
	} );
	foreach ( $items as $n => $it ) { unset( $items[ $n ]['_pos'] ); }
	$submenu[ RW_LIBRARY_MENU ] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
}, 999 );

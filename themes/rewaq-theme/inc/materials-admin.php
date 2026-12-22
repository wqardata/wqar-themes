<?php
/**
 * «الملفات المرفقة» تحت قائمة المساقات: إدارة كل ملفات المساقات المرفقة في مكان واحد.
 * الملفات تُخزَّن في إعدادات كل مساق (_rw_opts['materials']) وتظهر للطلاب كما هي؛ هذه الصفحة تعرضها وتعدّلها دون تغيير طريقة التخزين.
 * - بحث وتصفية: المساق، النوع (مرفوع/رابط)، غير المسندة لأي درس.
 * - تعديل العنوان وإسناد الملف إلى دروس المساق، حذف فردي أو جماعي، وإضافة ملف جديد (من مكتبة الوسائط أو رابط).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const RW_MA_PAGE = 'rw-materials';

add_action( 'admin_menu', function () {
	add_submenu_page( 'rw-courses', 'الملفات المرفقة', 'الملفات المرفقة', 'edit_posts', RW_MA_PAGE, 'rw_ma_page' );
}, 26 );

add_action( 'admin_enqueue_scripts', function () {
	if ( ! isset( $_GET['page'] ) || $_GET['page'] !== RW_MA_PAGE ) { return; }
	wp_enqueue_style( 'rewaq-courses-admin', get_template_directory_uri() . '/assets/courses-admin.css', array(), wp_get_theme()->get( 'Version' ) );
	wp_enqueue_media();
} );

/** كل مساقات المستخدم القابلة للتحرير: id => عنوان */
function rw_ma_courses() {
	$ids = get_posts( array( 'post_type' => 'rw_course', 'post_status' => 'any', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'no_found_rows' => true ) );
	$out = array();
	foreach ( $ids as $id ) {
		if ( current_user_can( 'edit_post', $id ) ) { $out[ (int) $id ] = get_the_title( $id ) ?: ( 'مساق #' . $id ); }
	}
	return $out;
}

/** دروس المساقات مجمّعة: course_id => [ lesson_id => title ] */
function rw_ma_lessons( array $course_ids ) {
	$out = array();
	if ( ! $course_ids ) { return $out; }
	$ls = get_posts( array( 'post_type' => 'rw_lesson', 'post_status' => 'any', 'post_parent__in' => $course_ids, 'posts_per_page' => -1, 'orderby' => 'menu_order ID', 'order' => 'ASC', 'no_found_rows' => true ) );
	foreach ( $ls as $l ) { $out[ (int) $l->post_parent ][ (int) $l->ID ] = $l->post_title !== '' ? $l->post_title : ( 'درس #' . $l->ID ); }
	return $out;
}

/** يحفظ مصفوفة الملفات لمساق عبر المسار الرسمي (يمر بالتنظيف ونسخة الأمان) */
function rw_ma_save_materials( $cid, array $mats ) {
	$o = rw_opts( $cid );
	unset( $o['cert_url'] );
	$o['materials'] = array_values( $mats );
	rw_opts_save( $cid, $o );
}

/* ---------- الحفظ والحذف ---------- */
add_action( 'admin_post_rw_ma_save', function () {
	check_admin_referer( 'rw_ma_save' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'غير مسموح.', '', array( 'response' => 403 ) ); }
	$rows = isset( $_POST['m'] ) && is_array( $_POST['m'] ) ? wp_unslash( $_POST['m'] ) : array();
	$del  = isset( $_POST['del'] ) && is_array( $_POST['del'] ) ? array_map( 'strval', wp_unslash( $_POST['del'] ) ) : array();
	$bulk = isset( $_POST['bulk'] ) ? sanitize_key( wp_unslash( $_POST['bulk'] ) ) : '';

	$by_course = array();
	foreach ( $rows as $key => $r ) {
		if ( ! is_array( $r ) ) { continue; }
		$cid = isset( $r['c'] ) ? (int) $r['c'] : 0;
		if ( $cid > 0 ) { $by_course[ $cid ][ (string) $key ] = $r; }
	}
	$changed = 0; $deleted = 0; $moves = array(); $moved = 0;
	foreach ( $by_course as $cid => $set ) {
		if ( get_post_type( $cid ) !== 'rw_course' || ! current_user_can( 'edit_post', $cid ) ) { continue; }
		$o    = rw_opts( $cid );
		$mats = $o['materials'];
		$lessons = rw_ma_lessons( array( $cid ) );
		$valid   = isset( $lessons[ $cid ] ) ? array_keys( $lessons[ $cid ] ) : array();
		$drop = array(); $posted = array();
		foreach ( $set as $key => $r ) {
			$i = isset( $r['i'] ) ? (int) $r['i'] : -1;
			if ( ! isset( $mats[ $i ] ) || ! isset( $r['h'] ) || ! hash_equals( sha1( (string) $mats[ $i ]['u'] ), (string) $r['h'] ) ) { continue; } /* تغيّرت القائمة منذ فتح الصفحة */
			if ( $bulk === 'delete' && in_array( $key, $del, true ) ) { $drop[] = $i; continue; }
			$posted[ $i ] = isset( $r['o'] ) ? (int) $r['o'] : $i;
			$to = isset( $r['to'] ) ? (int) $r['to'] : 0;
			if ( $to > 0 && $to !== (int) $cid ) { $moves[] = array( $cid, (string) $mats[ $i ]['u'], $to ); }
			$t = mb_substr( sanitize_text_field( isset( $r['t'] ) ? (string) $r['t'] : '' ), 0, 200 );
			$l = isset( $r['l'] ) && is_array( $r['l'] ) ? array_values( array_intersect( array_map( 'intval', $r['l'] ), $valid ) ) : array();
			if ( $t === '' ) { $t = $mats[ $i ]['t']; }
			$old_l = isset( $mats[ $i ]['l'] ) ? array_map( 'intval', (array) $mats[ $i ]['l'] ) : array();
			if ( $t !== $mats[ $i ]['t'] || array_diff( $l, $old_l ) || array_diff( $old_l, $l ) ) { $changed++; }
			$mats[ $i ]['t'] = $t;
			$mats[ $i ]['l'] = $l;
		}
		foreach ( $drop as $i ) { unset( $mats[ $i ] ); $deleted++; unset( $posted[ $i ] ); }
		/* الترتيب: الملفات المعروضة تتبادل مواضعها فيما بينها بحسب الترتيب الجديد، وغير المعروضة (بسبب التصفية) تبقى في مكانها */
		if ( count( $posted ) > 1 ) {
			$slots = array_keys( $posted ); sort( $slots );
			$order = array(); foreach ( $posted as $i => $o ) { $order[] = array( $o, $i ); }
			usort( $order, function ( $a, $b ) { return $a[0] === $b[0] ? $a[1] <=> $b[1] : $a[0] <=> $b[0]; } );
			$new = $mats;
			foreach ( $order as $k => $pair ) { $new[ $slots[ $k ] ] = $mats[ $pair[1] ]; }
			if ( $new !== $mats ) { $mats = $new; $changed++; }
		}
		rw_ma_save_materials( $cid, $mats );
	}
	/* نقل الملفات إلى مساق آخر (يبقى العنوان، وتُفرَّغ الدروس المسندة لأنها تخص المساق القديم) */
	foreach ( $moves as $mv ) {
		list( $from, $url, $to ) = $mv;
		if ( get_post_type( $to ) !== 'rw_course' || ! current_user_can( 'edit_post', $to ) || ! current_user_can( 'edit_post', $from ) ) { continue; }
		$src = rw_opts( $from )['materials']; $dst = rw_opts( $to )['materials'];
		if ( count( $dst ) >= 50 ) { continue; }
		foreach ( $src as $k => $m ) {
			if ( (string) $m['u'] !== $url ) { continue; }
			$m['l'] = array(); $dst[] = $m; unset( $src[ $k ] );
			rw_ma_save_materials( $to, $dst );
			if ( count( rw_opts( $to )['materials'] ) === count( $dst ) ) { rw_ma_save_materials( $from, $src ); $moved++; } /* لا نحذف الأصل إلا بعد نجاح الإضافة */
			break;
		}
	}
	wp_safe_redirect( add_query_arg( array( 'page' => RW_MA_PAGE, 'saved' => $changed, 'deleted' => $deleted, 'moved' => $moved ), admin_url( 'admin.php' ) ) );
	exit;
} );

/* ---------- نسخ ملفات إلى مساقات أخرى ---------- */
/** ينسخ الملفات ($copies: [ [مساق المصدر, رابط الملف] ... ]) إلى المساقات $targets. يبقى الأصل.
 *  لا يُكرَّر ملف في مساق فيه ملف بنفس الرابط أو بنفس الاسم. تعيد [ نُسخ, تُخطّي, بلغ الحد ]. */
function rw_ma_copy_run( array $copies, array $targets ) {
	$copied = 0; $skipped = 0; $cfull = 0; $srcmats = array();
	foreach ( $targets as $to ) {
		if ( get_post_type( $to ) !== 'rw_course' || ! current_user_can( 'edit_post', $to ) ) { continue; }
		$dst = rw_opts( $to )['materials'];
		$seen_u = array(); $seen_t = array();
		foreach ( $dst as $dm ) { $seen_u[] = (string) $dm['u']; $seen_t[] = mb_strtolower( trim( (string) $dm['t'] ) ); }
		$added = 0;
		foreach ( $copies as $cp ) {
			list( $from, $url ) = $cp;
			if ( $from === (int) $to ) { continue; }
			if ( ! isset( $srcmats[ $from ] ) ) { $srcmats[ $from ] = rw_opts( $from )['materials']; }
			$m = null;
			foreach ( $srcmats[ $from ] as $sm ) { if ( (string) $sm['u'] === $url ) { $m = $sm; break; } }
			if ( ! $m ) { continue; }
			$tk = mb_strtolower( trim( (string) $m['t'] ) );
			if ( in_array( $url, $seen_u, true ) || ( $tk !== '' && in_array( $tk, $seen_t, true ) ) ) { $skipped++; continue; }
			if ( count( $dst ) >= 50 ) { $cfull++; continue; }
			$m['l'] = array(); /* الدروس المسندة تخص المساق الأصلي */
			$dst[] = $m; $seen_u[] = $url; $seen_t[] = $tk; $added++;
		}
		if ( $added ) {
			$before = count( $dst );
			rw_ma_save_materials( $to, $dst );
			if ( count( rw_opts( $to )['materials'] ) === $before ) { $copied += $added; }
		}
	}
	return array( $copied, $skipped, $cfull );
}

add_action( 'admin_post_rw_ma_copy', function () {
	check_admin_referer( 'rw_ma_copy' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'غير مسموح.', '', array( 'response' => 403 ) ); }
	$files  = isset( $_POST['files'] ) && is_array( $_POST['files'] ) ? wp_unslash( $_POST['files'] ) : array();
	$to     = isset( $_POST['copy_to'] ) && is_array( $_POST['copy_to'] ) ? array_values( array_unique( array_map( 'intval', wp_unslash( $_POST['copy_to'] ) ) ) ) : array();
	$copies = array();
	foreach ( $files as $f ) {
		$p = explode( '|', (string) $f );
		if ( count( $p ) !== 3 ) { continue; }
		$cid = (int) $p[0]; $i = (int) $p[1];
		if ( get_post_type( $cid ) !== 'rw_course' || ! current_user_can( 'edit_post', $cid ) ) { continue; }
		$mats = rw_opts( $cid )['materials'];
		if ( ! isset( $mats[ $i ] ) || ! hash_equals( sha1( (string) $mats[ $i ]['u'] ), (string) $p[2] ) ) { continue; }
		$copies[] = array( $cid, (string) $mats[ $i ]['u'] );
	}
	list( $copied, $skipped, $cfull ) = ( $copies && $to ) ? rw_ma_copy_run( $copies, $to ) : array( 0, 0, 0 );
	wp_safe_redirect( add_query_arg( array( 'page' => RW_MA_PAGE, 'copied' => $copied, 'skipped' => $skipped, 'cfull' => $cfull, 'copydone' => 1 ), admin_url( 'admin.php' ) ) );
	exit;
} );

/* ---------- إضافة ملف ---------- */
add_action( 'admin_post_rw_ma_add', function () {
	check_admin_referer( 'rw_ma_add' );
	$cid = isset( $_POST['course'] ) ? (int) $_POST['course'] : 0;
	if ( ! $cid || get_post_type( $cid ) !== 'rw_course' || ! current_user_can( 'edit_post', $cid ) ) { wp_die( 'غير مسموح.', '', array( 'response' => 403 ) ); }
	$url = esc_url_raw( trim( isset( $_POST['url'] ) ? (string) wp_unslash( $_POST['url'] ) : '' ) );
	$t   = mb_substr( sanitize_text_field( isset( $_POST['title'] ) ? (string) wp_unslash( $_POST['title'] ) : '' ), 0, 200 );
	$m   = ( isset( $_POST['mode'] ) && $_POST['mode'] === 'url' ) ? 'url' : 'upload';
	$ok  = 0;
	if ( $url !== '' ) {
		$o = rw_opts( $cid );
		if ( count( $o['materials'] ) < 50 ) {
			$mats   = $o['materials'];
			$mats[] = array( 't' => $t, 'u' => $url, 'm' => $m, 'l' => array() );
			$before = count( $mats );
			rw_ma_save_materials( $cid, $mats );
			$ok = ( count( rw_opts( $cid )['materials'] ) === $before ) ? 1 : -1; /* -1: رُفض (امتداد غير مسموح) */
		} else { $ok = -2; }
	}
	wp_safe_redirect( add_query_arg( array( 'page' => RW_MA_PAGE, 'added' => $ok ), admin_url( 'admin.php' ) ) );
	exit;
} );

/* ---------- الصفحة ---------- */
function rw_ma_page() {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'غير مسموح.' ); }
	$courses = rw_ma_courses();
	$lessons = rw_ma_lessons( array_keys( $courses ) );
	$f_c = isset( $_GET['course'] ) ? (int) $_GET['course'] : 0;
	$f_q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$f_k = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '';
	$f_u = ! empty( $_GET['free'] );
	$paged = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
	$pp = 40;

	/* جمع الملفات */
	$rows = array(); $total_all = 0; $have = array();
	foreach ( $courses as $cid => $ct ) {
		$o = rw_opts( $cid );
		foreach ( $o['materials'] as $i => $m ) {
			$total_all++;
			$have[ $cid ][] = sha1( (string) $m['u'] ); /* روابط ملفات كل مساق: لتعليم المساقات التي فيها الملف المحدد في مربع النسخ */
			if ( $f_c && $f_c !== $cid ) { continue; }
			if ( $f_k && ( isset( $m['m'] ) ? $m['m'] : 'upload' ) !== $f_k ) { continue; }
			if ( $f_u && ! empty( $m['l'] ) ) { continue; }
			if ( $f_q !== '' && mb_stripos( $m['t'] . ' ' . $m['u'], $f_q ) === false ) { continue; }
			$rows[] = array( 'c' => $cid, 'i' => $i, 'm' => $m );
		}
	}
	$n     = count( $rows );
	$pages = max( 1, (int) ceil( $n / $pp ) );
	$paged = min( $paged, $pages );
	$view  = array_slice( $rows, ( $paged - 1 ) * $pp, $pp );

	$msg = '';
	if ( isset( $_GET['saved'] ) || isset( $_GET['deleted'] ) || isset( $_GET['copydone'] ) ) {
		$msg = ( isset( $_GET['copydone'] ) ? 'تم النسخ' : 'تم الحفظ' ) . ( ! empty( $_GET['deleted'] ) ? ' — حُذف ' . (int) $_GET['deleted'] . ' ملف' : '' ) . ( ! empty( $_GET['moved'] ) ? ' — نُقل ' . (int) $_GET['moved'] . ' ملف إلى مساق آخر' : '' )
			. ( ! empty( $_GET['copied'] ) ? ' — نُسخ ' . (int) $_GET['copied'] . ' ملف إلى المساقات المختارة' : '' )
			. ( ! empty( $_GET['skipped'] ) ? ' — تُخطّي ' . (int) $_GET['skipped'] . ' لأنه موجود بنفس الاسم أو الرابط' : '' )
			. ( ! empty( $_GET['cfull'] ) ? ' — ' . (int) $_GET['cfull'] . ' لم يُنسخ لأن المساق بلغ الحد الأقصى (50 ملفًا)' : '' ) . '.';
	} elseif ( isset( $_GET['added'] ) ) {
		$a   = (int) $_GET['added'];
		$msg = $a === 1 ? 'تمت إضافة الملف.' : ( $a === -2 ? 'بلغ المساق الحد الأقصى (50 ملفًا).' : ( $a === -1 ? 'رُفض الملف: امتداده غير مسموح.' : 'أدخل رابط الملف أو اخترْه من المكتبة.' ) );
	}
	$base = admin_url( 'admin.php' );
	?>
	<div class="rwl rwma">
		<div class="rwl-head"><h1>الملفات المرفقة</h1>
			<span class="rwma-count"><?php echo esc_html( number_format_i18n( $total_all ) ); ?> ملف في <?php echo esc_html( number_format_i18n( count( $courses ) ) ); ?> مساق</span></div>
		<?php if ( $msg !== '' ) : ?><div class="rwl-note"><?php echo esc_html( $msg ); ?></div><?php endif; ?>

		<details class="rwma-add"<?php echo isset( $_GET['added'] ) && (int) $_GET['added'] !== 1 ? ' open' : ''; ?>>
			<summary class="rwl-btn rwl-btn--solid">+ إضافة ملف</summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rwma-addf">
				<input type="hidden" name="action" value="rw_ma_add">
				<?php wp_nonce_field( 'rw_ma_add' ); ?>
				<input type="hidden" name="mode" value="upload" data-ma-mode>
				<label>المساق<select name="course" required><option value="">— اختر —</option>
					<?php foreach ( $courses as $cid => $ct ) { echo '<option value="' . (int) $cid . '"' . selected( $f_c, $cid, false ) . '>' . esc_html( $ct ) . '</option>'; } ?></select></label>
				<label>العنوان<input type="text" name="title" maxlength="200" placeholder="اسم الملف كما يظهر للطالب"></label>
				<label class="rwma-url">الملف أو الرابط<input type="url" name="url" dir="ltr" required placeholder="https://…" data-ma-url></label>
				<button type="button" class="rwl-btn rwl-btn--line" data-ma-pick>اختيار من مكتبة الوسائط</button>
				<button type="submit" class="rwl-btn rwl-btn--solid">إضافة</button>
			</form>
		</details>

		<form method="get" action="<?php echo esc_url( $base ); ?>" class="rwl-filters">
			<input type="hidden" name="page" value="<?php echo esc_attr( RW_MA_PAGE ); ?>">
			<label>بحث<input type="search" name="q" value="<?php echo esc_attr( $f_q ); ?>" placeholder="اسم الملف أو رابطه"></label>
			<label>المساق<select name="course"><option value="0">كل المساقات</option>
				<?php foreach ( $courses as $cid => $ct ) { echo '<option value="' . (int) $cid . '"' . selected( $f_c, $cid, false ) . '>' . esc_html( $ct ) . '</option>'; } ?></select></label>
			<label>النوع<select name="kind"><option value="">الكل</option><option value="upload"<?php selected( $f_k, 'upload' ); ?>>مرفوع</option><option value="url"<?php selected( $f_k, 'url' ); ?>>رابط خارجي</option></select></label>
			<label class="rwma-chk"><input type="checkbox" name="free" value="1"<?php checked( $f_u ); ?>> غير مسندة لأي درس</label>
			<button class="rwl-btn rwl-btn--solid" type="submit">تصفية</button>
			<?php if ( $f_c || $f_q !== '' || $f_k !== '' || $f_u ) : ?><a class="rwl-reset" href="<?php echo esc_url( add_query_arg( 'page', RW_MA_PAGE, $base ) ); ?>">إعادة ضبط</a><?php endif; ?>
		</form>

		<?php if ( ! $view ) : ?>
			<p class="rwma-empty"><?php echo $total_all ? 'لا توجد ملفات تطابق التصفية.' : 'لا توجد ملفات مرفقة بعد. أضف أول ملف من الزر أعلاه.'; ?></p>
		<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ma-form>
			<input type="hidden" name="action" value="rw_ma_save">
			<?php wp_nonce_field( 'rw_ma_save' ); ?>
			<div class="rwma-bar">
				<label class="rwma-chk"><input type="checkbox" data-ma-all> تحديد الكل</label>
				<button class="rwl-btn rwl-btn--solid" type="submit">حفظ التغييرات</button>
				<button class="rwl-btn rwl-btn--line rwma-danger" type="submit" name="bulk" value="delete" data-ma-del>حذف المحدد</button>
				<button class="rwl-btn rwl-btn--line" type="button" data-ma-open="sel">نسخ المحدد إلى مساقات أخرى</button>
			</div>
			<p class="rwma-ordnote" data-ma-ordnote>غيّرت ترتيب بعض الملفات. اضغط «حفظ التغييرات» لتثبيته؛ ويظهر للطلاب بهذا الترتيب.</p>
			<div class="rwma-wrap"><table class="rwma-table">
				<thead><tr><th></th><th>الترتيب</th><th>العنوان</th><th>يظهر في مساق</th><th>النوع</th><th>الدروس المسندة</th><th></th></tr></thead><tbody>
				<?php foreach ( $view as $r ) :
					$cid = $r['c']; $i = $r['i']; $m = $r['m']; $key = $cid . '_' . $i;
					$ext = strtoupper( (string) pathinfo( (string) wp_parse_url( (string) $m['u'], PHP_URL_PATH ), PATHINFO_EXTENSION ) );
					$ext = ( $ext !== '' && strlen( $ext ) <= 5 ) ? $ext : 'ملف';
					$sel = array_map( 'intval', isset( $m['l'] ) ? (array) $m['l'] : array() );
					$cl  = isset( $lessons[ $cid ] ) ? $lessons[ $cid ] : array();
					$cnt = count( array_intersect( $sel, array_keys( $cl ) ) );
				?>
				<tr>
					<td><input type="checkbox" name="del[]" value="<?php echo esc_attr( $key ); ?>" data-ma-row aria-label="تحديد">
						<input type="hidden" name="m[<?php echo esc_attr( $key ); ?>][c]" value="<?php echo (int) $cid; ?>">
						<input type="hidden" name="m[<?php echo esc_attr( $key ); ?>][i]" value="<?php echo (int) $i; ?>">
						<input type="hidden" name="m[<?php echo esc_attr( $key ); ?>][h]" value="<?php echo esc_attr( sha1( (string) $m['u'] ) ); ?>">
						<input type="hidden" name="m[<?php echo esc_attr( $key ); ?>][o]" value="<?php echo (int) $i; ?>" data-ma-o></td>
					<td class="rwma-ord"><button type="button" data-ma-mv="up" title="تقديم (للأعلى)" aria-label="تقديم">&#9650;</button><span class="rwma-pos" data-ma-pos></span><button type="button" data-ma-mv="down" title="تأخير (للأسفل)" aria-label="تأخير">&#9660;</button></td>
					<td><input type="text" class="rwma-t" name="m[<?php echo esc_attr( $key ); ?>][t]" value="<?php echo esc_attr( $m['t'] ); ?>" maxlength="200">
						<a class="rwma-link" href="<?php echo esc_url( $m['u'] ); ?>" target="_blank" rel="noopener" dir="ltr"><?php echo esc_html( ( preg_match( '~^(view|preview|edit|open|download|uc|file|d)$~i', wp_basename( (string) wp_parse_url( (string) $m['u'], PHP_URL_PATH ) ) ) ? (string) wp_parse_url( (string) $m['u'], PHP_URL_HOST ) : wp_basename( (string) wp_parse_url( (string) $m['u'], PHP_URL_PATH ) ) ) ?: $m['u'] ); ?></a></td>
					<td><select class="rwma-to" name="m[<?php echo esc_attr( $key ); ?>][to]" aria-label="المساق الذي يظهر فيه الملف">
						<?php foreach ( $courses as $c2 => $ct2 ) { echo '<option value="' . (int) $c2 . '"' . selected( $c2, $cid, false ) . '>' . esc_html( $ct2 ) . '</option>'; } ?></select>
						<a class="rwma-link" href="<?php echo esc_url( rw_builder_url( $cid ) ); ?>">فتح المساق</a></td>
					<td><span class="rwma-badge"><?php echo esc_html( $ext ); ?></span> <small><?php echo ( isset( $m['m'] ) && $m['m'] === 'url' ) ? 'رابط' : 'مرفوع'; ?></small></td>
					<td><?php if ( $cl ) : ?>
						<details class="rwma-ls"><summary><?php echo $cnt ? esc_html( number_format_i18n( $cnt ) . ' درس' ) : 'غير مسند'; ?></summary>
							<div class="rwma-lsbox">
								<div class="rwma-lsbar"><button type="button" data-ma-ls="all">تحديد الكل</button><button type="button" data-ma-ls="none">إلغاء الكل</button></div>
								<?php foreach ( $cl as $lid => $lt ) : ?>
								<label><input type="checkbox" name="m[<?php echo esc_attr( $key ); ?>][l][]" value="<?php echo (int) $lid; ?>"<?php checked( in_array( $lid, $sel, true ) ); ?>> <?php echo esc_html( $lt ); ?></label>
							<?php endforeach; ?></div></details>
						<?php else : ?><small>لا دروس في المساق</small><?php endif; ?></td>
					<td class="rwma-act"><a class="rwma-dl" href="<?php echo esc_url( $m['u'] ); ?>" target="_blank" rel="noopener" download>تنزيل</a>
						<button type="button" class="rwma-cpbtn" data-ma-open="<?php echo esc_attr( $key ); ?>" title="نسخ هذا الملف إلى مساقات أخرى">نسخ إلى مساقات</button></td>
				</tr>
				<?php endforeach; ?>
			</tbody></table></div>
		</form>
		<div class="rwma-dlg" data-ma-dlg hidden role="dialog" aria-modal="true" aria-labelledby="rwma-dlg-h">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rwma-dlgbox">
				<input type="hidden" name="action" value="rw_ma_copy">
				<?php wp_nonce_field( 'rw_ma_copy' ); ?>
				<div class="rwma-dlghead"><h2 id="rwma-dlg-h">نسخ ملفات إلى مساقات أخرى</h2><button type="button" class="rwma-x" data-ma-x aria-label="إغلاق">&times;</button></div>
				<p class="rwma-copyhint">يمكنك تحديد أكثر من ملف واختيار عدة مساقات ثم النسخ دفعة واحدة. لا يُنسخ ملف إلى مساق فيه ملف بنفس الاسم أو الرابط، ويبقى الأصل في مكانه، وتصل النسخة غير مسندة لأي درس.</p>
				<div class="rwma-cols">
					<section>
						<h3>الملفات <small data-ma-fcount></small></h3>
						<div class="rwma-lsbar"><input type="search" data-ma-ffind placeholder="بحث في الملفات" aria-label="بحث في الملفات"><button type="button" data-ma-f="all">تحديد الكل</button><button type="button" data-ma-f="none">إلغاء الكل</button></div>
						<div class="rwma-clist">
						<?php foreach ( $rows as $r ) :
							$fm = $r['m']; $fk = $r['c'] . '_' . $r['i']; $ct0 = isset( $courses[ $r['c'] ] ) ? $courses[ $r['c'] ] : ''; ?>
							<label data-ma-n="<?php echo esc_attr( mb_strtolower( $fm['t'] . ' ' . $ct0 ) ); ?>"><input type="checkbox" name="files[]" value="<?php echo esc_attr( $r['c'] . '|' . $r['i'] . '|' . sha1( (string) $fm['u'] ) ); ?>" data-ma-fk="<?php echo esc_attr( $fk ); ?>" data-ma-h="<?php echo esc_attr( sha1( (string) $fm['u'] ) ); ?>"> <span><?php echo esc_html( $fm['t'] ); ?><small><?php echo esc_html( $ct0 ); ?></small></span></label>
						<?php endforeach; ?></div>
					</section>
					<section>
						<h3>انسخ إلى المساقات</h3>
						<div class="rwma-lsbar"><input type="search" data-ma-cfind placeholder="بحث في المساقات" aria-label="بحث في المساقات"><button type="button" data-ma-c="all">تحديد الكل</button><button type="button" data-ma-c="none">إلغاء الكل</button></div>
						<div class="rwma-clist">
						<?php foreach ( $courses as $c2 => $ct2 ) : ?>
							<label data-ma-n="<?php echo esc_attr( mb_strtolower( $ct2 ) ); ?>"><input type="checkbox" name="copy_to[]" value="<?php echo (int) $c2; ?>" data-ma-ct data-ma-has="<?php echo esc_attr( implode( ',', isset( $have[ $c2 ] ) ? array_unique( $have[ $c2 ] ) : array() ) ); ?>"> <span><?php echo esc_html( $ct2 ); ?></span><em class="rwma-has" data-ma-hasbadge hidden></em></label>
						<?php endforeach; ?></div>
					</section>
				</div>
				<div class="rwma-dlgfoot"><button class="rwl-btn rwl-btn--solid" type="submit">نسخ</button><button class="rwl-btn rwl-btn--line" type="button" data-ma-x>إلغاء</button><span class="rwma-sum" data-ma-sum></span></div>
			</form>
		</div>
		<?php if ( $pages > 1 ) : ?>
			<div class="rwma-pager"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages, 'prev_text' => '›', 'next_text' => '‹' ) ) ); ?></div>
		<?php endif; ?>
		<?php endif; ?>
	</div>
	<style>
	.rwma-count{color:var(--muted);font-weight:700}
	.rwma-add{margin:0 0 18px}.rwma-add>summary{list-style:none;display:inline-flex}.rwma-add>summary::-webkit-details-marker{display:none}
	.rwma-addf{display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;margin-top:12px}
	.rwma-addf label{display:flex;flex-direction:column;gap:6px;font-weight:700;font-size:.9rem}
	.rwma-addf input,.rwma-addf select{min-width:200px;height:42px;border:1px solid var(--line);border-radius:12px;padding:0 14px;font-family:inherit}
	.rwma-url{flex:1 1 280px}.rwma-url input{width:100%}
	.rwma-chk{flex-direction:row!important;align-items:center;gap:6px!important;height:42px}
	.rwma-chk input{min-width:0!important;height:auto!important}
	.rwma-bar{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:12px}
	.rwma-danger{color:#b42318;border-color:#b42318}.rwma-danger:hover,.rwma-danger:focus{background:#fdecea;color:#b42318}
	.rwma-ord{white-space:nowrap;text-align:center;width:1%}
	.rwma-ord button{display:block;margin:0 auto;width:30px;height:26px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--p);font-size:.7rem;cursor:pointer;line-height:1}
	.rwma-ord button:hover:not(:disabled),.rwma-ord button:focus{background:var(--p);color:#fff}
	.rwma-ord button:disabled{opacity:.3;cursor:default}
	.rwma-pos{display:block;margin:3px 0;font-weight:800;font-size:.85rem;color:var(--muted)}
	tr.rwma-moved td{background:#fffbea}
	.rwma-ordnote{display:none;margin:0 0 10px;padding:8px 12px;background:#fffbea;border:1px solid #f0d98a;border-radius:10px;font-size:.9rem}
	.rwma-act{white-space:nowrap}
	.rwma-act .rwma-dl{display:block;margin-bottom:6px}
	.rwma-cpbtn{background:var(--p-soft);color:var(--p);border:0;border-radius:999px;padding:6px 12px;font:inherit;font-size:.82rem;font-weight:800;cursor:pointer}
	.rwma-cpbtn:hover,.rwma-cpbtn:focus{background:var(--p);color:#fff}
	.rwma-dlg{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.55)}
	.rwma-dlg[hidden]{display:none}
	.rwma-dlgbox{display:flex;flex-direction:column;gap:12px;width:min(900px,100%);max-height:calc(100vh - 32px);padding:18px;background:#fff;border-radius:18px;box-shadow:0 14px 44px rgba(0,0,0,.35)}
	.rwma-dlghead{display:flex;align-items:center;justify-content:space-between;gap:12px}
	.rwma-dlghead h2{margin:0;font-size:1.15rem}
	.rwma-x{width:36px;height:36px;border:0;border-radius:50%;background:var(--p-soft);color:var(--p);font-size:1.4rem;line-height:1;cursor:pointer}
	.rwma-copyhint{margin:0;font-size:.85rem;color:var(--muted)}
	.rwma-cols{display:grid;grid-template-columns:1fr 1fr;gap:14px;min-height:0;flex:1;overflow:hidden}
	@media (max-width:700px){.rwma-cols{grid-template-columns:1fr;overflow:auto}}
	.rwma-cols section{display:flex;flex-direction:column;gap:8px;min-height:0;border:1px solid var(--line);border-radius:14px;padding:12px}
	.rwma-cols h3{margin:0;font-size:.95rem}.rwma-cols h3 small{color:var(--muted);font-weight:700}
	.rwma-cols .rwma-lsbar{position:static;margin:0;padding:0 0 6px;align-items:center;flex-wrap:wrap;border:0}
	.rwma-cols .rwma-lsbar input{flex:1 1 140px;height:34px;border:1px solid var(--line);border-radius:10px;padding:0 12px;font-family:inherit}
	.rwma-clist{flex:1;min-height:120px;max-height:46vh;overflow:auto;display:flex;flex-direction:column;gap:6px}
	.rwma-clist label{display:flex;align-items:flex-start;gap:8px;line-height:1.5}
	.rwma-clist small{display:block;color:var(--muted)}
	.rwma-has{font-style:normal;margin-inline-start:auto;padding:1px 9px;border-radius:999px;background:var(--p-soft);color:var(--p);font-size:.78rem;font-weight:800;white-space:nowrap}
	.rwma-has[hidden]{display:none}
	.rwma-clist input:disabled+span{color:var(--muted)}
	.rwma-dlgfoot{display:flex;gap:10px;align-items:center}
	.rwma-dlgfoot .rwma-sum{margin-inline-start:auto;color:var(--muted);font-weight:700;font-size:.9rem}
	.rwma-wrap{overflow-x:auto;background:#fff;border:1px solid var(--line);border-radius:16px}
	.rwma-table{width:100%;border-collapse:collapse}
	.rwma-table th{text-align:right;padding:12px 14px;background:#f6f9fa;font-size:.85rem;color:var(--muted);border-bottom:1px solid var(--line)}
	.rwma-table td{padding:12px 14px;border-bottom:1px solid var(--line);vertical-align:top}
	.rwma-table tr:last-child td{border-bottom:0}
	.rwma-t{width:100%;min-width:220px;height:38px;border:1px solid var(--line);border-radius:10px;padding:0 12px;font-family:inherit}
	.rwma-to{width:100%;min-width:180px;max-width:260px;height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;font-family:inherit}
	.rwma-link{display:block;margin-top:4px;font-size:.8rem;color:var(--muted);text-decoration:none;max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
	.rwma-badge{display:inline-block;background:var(--p-soft);color:var(--p);font-weight:800;font-size:.75rem;border-radius:8px;padding:3px 8px}
	.rwma-ls summary{cursor:pointer;color:var(--p);font-weight:700}
	.rwma-lsbox{max-height:200px;overflow:auto;margin-top:8px;padding:8px 10px;border:1px solid var(--line);border-radius:10px;background:#fff;display:flex;flex-direction:column;gap:6px}
	.rwma-lsbar{position:sticky;top:-8px;margin:-8px -10px 2px;padding:8px 10px;background:#fff;border-bottom:1px solid var(--line);display:flex;gap:14px;z-index:1}
	.rwma-lsbar button{background:none;border:0;padding:0;cursor:pointer;font:inherit;font-size:.85rem;font-weight:700;color:var(--p);text-decoration:underline}
	.rwma-lsbar button:hover,.rwma-lsbar button:focus{color:var(--ink,#0a6f8f);text-decoration:none}
	.rwma-dl{color:var(--p);font-weight:700;text-decoration:none}
	.rwma-pager{margin-top:16px;display:flex;gap:6px;flex-wrap:wrap}.rwma-pager .page-numbers{padding:6px 12px;border:1px solid var(--line);border-radius:10px;text-decoration:none;background:#fff}.rwma-pager .current{background:var(--p);color:#fff;border-color:var(--p)}
	.rwma-empty{background:#fff;border:1px dashed var(--line);border-radius:16px;padding:28px;text-align:center;color:var(--muted)}
	</style>
	<script>
	(function () {
		var f = document.querySelector('[data-ma-form]');
		if (f) {
			var all = f.querySelector('[data-ma-all]'), rs = [].slice.call(f.querySelectorAll('[data-ma-row]'));
			if (all) { all.addEventListener('change', function () { rs.forEach(function (c) { c.checked = all.checked; }); }); }
			var d = f.querySelector('[data-ma-del]');
			if (d) { d.addEventListener('click', function (e) {
				var n = rs.filter(function (c) { return c.checked; }).length;
				if (!n) { e.preventDefault(); alert('حدّد ملفًا واحدًا على الأقل.'); return; }
				if (!confirm('سيُحذف ' + n + ' ملف من المساقات. هل أنت متأكد؟')) { e.preventDefault(); }
			}); }
		}
		/* ترتيب الملفات داخل المساق: ▲ تقديم و▼ تأخير (يُثبَّت بزر «حفظ التغييرات») */
		if (f) {
			var body = f.querySelector('.rwma-table tbody');
			var cid = function (tr) { var c = tr.querySelector('input[name$="[c]"]'); return c ? c.value : ''; };
			var renum = function () {
				var rows = [].slice.call(body.querySelectorAll('tr')), groups = {};
				rows.forEach(function (tr) { var c = cid(tr); (groups[c] = groups[c] || []).push(tr); });
				Object.keys(groups).forEach(function (c) {
					groups[c].forEach(function (tr, k) {
						tr.querySelector('[data-ma-o]').value = k + 1;
						tr.querySelector('[data-ma-pos]').textContent = k + 1;
						tr.querySelector('[data-ma-mv="up"]').disabled = k === 0;
						tr.querySelector('[data-ma-mv="down"]').disabled = k === groups[c].length - 1;
					});
				});
			};
			if (body) {
				renum();
				body.addEventListener('click', function (e) {
					var b = e.target.closest ? e.target.closest('[data-ma-mv]') : null;
					if (!b || b.disabled) { return; }
					e.preventDefault();
					var tr = b.closest('tr'), c = cid(tr), up = b.getAttribute('data-ma-mv') === 'up';
					var sib = up ? tr.previousElementSibling : tr.nextElementSibling;
					if (!sib || cid(sib) !== c) { return; }
					if (up) { body.insertBefore(tr, sib); } else { body.insertBefore(sib, tr); }
					tr.classList.add('rwma-moved'); renum();
					var n = f.querySelector('[data-ma-ordnote]'); if (n) { n.style.display = 'block'; }
					b.focus();
				});
			}
		}
		/* مربع النسخ: يفتح من زر «نسخ إلى مساقات» بجانب الملف (يحدّد ذلك الملف) أو من «نسخ المحدد» (يحدّد ما حدّدته في الجدول) */
		var dlg = document.querySelector('[data-ma-dlg]');
		if (dlg) {
			var fs = [].slice.call(dlg.querySelectorAll('[data-ma-fk]')), cs = [].slice.call(dlg.querySelectorAll('[data-ma-ct]'));
			var sum = dlg.querySelector('[data-ma-sum]'), fc = dlg.querySelector('[data-ma-fcount]');
			var upd = function () {
				/* المساقات التي فيها الملف المحدد برابطه: تُعلَّم «موجود» وتُحدَّد وتُعطَّل (لن يُنسخ إليها)، وإن كان فيها بعض الملفات المحددة يظهر عددها */
				var sel = fs.filter(function (c) { return c.checked; }).map(function (c) { return c.getAttribute('data-ma-h'); });
				cs.forEach(function (c) {
					var has = (c.getAttribute('data-ma-has') || '').split(','), n = sel.filter(function (h) { return has.indexOf(h) > -1; }).length;
					var bd = c.closest('label').querySelector('[data-ma-hasbadge]'), all = sel.length > 0 && n === sel.length;
					if (all) { c._auto = true; c.checked = true; c.disabled = true; }
					else if (c._auto) { c._auto = false; c.checked = false; c.disabled = false; }
					if (bd) { bd.hidden = !n; bd.textContent = all ? (sel.length > 1 ? 'جميع الملفات المحددة موجودة' : 'الملف موجود بالفعل') : (n ? 'فيه ' + n + ' من ' + sel.length + ' ملفات محددة' : ''); }
				});
				var a = fs.filter(function (c) { return c.checked; }).length, b = cs.filter(function (c) { return c.checked && !c.disabled; }).length;
				sum.textContent = a + ' ملف ← ' + b + ' مساق'; fc.textContent = '(' + a + ' محدد من ' + fs.length + ')';
			};
			var openDlg = function (key) {
				fs.forEach(function (c) { c.checked = false; });
				if (key === 'sel') {
					var on = [].slice.call(document.querySelectorAll('[data-ma-row]')).filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
					fs.forEach(function (c) { c.checked = on.indexOf(c.getAttribute('data-ma-fk')) > -1; });
				} else {
					fs.forEach(function (c) { if (c.getAttribute('data-ma-fk') === key) { c.checked = true; c.closest('label').scrollIntoView({ block: 'nearest' }); } });
				}
				cs.forEach(function (c) { c._auto = false; c.disabled = false; c.checked = false; });
				dlg.hidden = false; upd();
				var first = dlg.querySelector('[data-ma-cfind]'); if (first) { first.focus(); }
			};
			var closeDlg = function () { dlg.hidden = true; };
			document.addEventListener('click', function (e) {
				var o = e.target.closest ? e.target.closest('[data-ma-open]') : null;
				if (o) { e.preventDefault(); openDlg(o.getAttribute('data-ma-open')); return; }
				if (e.target === dlg || (e.target.closest && e.target.closest('[data-ma-x]'))) { closeDlg(); }
			});
			document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dlg.hidden) { closeDlg(); } });
			dlg.addEventListener('change', upd);
			var wire = function (list, findSel, bar) {
				dlg.querySelectorAll('[data-ma-' + bar + ']').forEach(function (b) {
					b.addEventListener('click', function (e) {
						e.preventDefault();
						var on = b.getAttribute('data-ma-' + bar) === 'all';
						list.forEach(function (c) { if (c.closest('label').style.display !== 'none' && !c.disabled) { c.checked = on; } });
						upd();
					});
				});
				var fi = dlg.querySelector(findSel);
				fi.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
				fi.addEventListener('input', function () {
					var q = fi.value.trim().toLowerCase();
					list.forEach(function (c) { var l = c.closest('label'); l.style.display = (!q || (l.getAttribute('data-ma-n') || '').indexOf(q) > -1) ? '' : 'none'; });
				});
			};
			wire(fs, '[data-ma-ffind]', 'f'); wire(cs, '[data-ma-cfind]', 'c');
			dlg.querySelector('form').addEventListener('submit', function (e) {
				var a = fs.filter(function (c) { return c.checked; }).length, b = cs.filter(function (c) { return c.checked && !c.disabled; }).length;
				if (!a) { e.preventDefault(); alert('حدّد ملفًا واحدًا على الأقل.'); return; }
				if (!b) { e.preventDefault(); alert('اختر مساقًا واحدًا على الأقل.'); return; }
				if (!confirm('سيُنسخ ' + a + ' ملف إلى ' + b + ' مساق (دون تكرار الموجود بنفس الاسم أو الرابط). متابعة؟')) { e.preventDefault(); }
			});
		}
		/* تحديد كل الدروس / إلغاؤه لكل ملف، مع تحديث العدّاد في العنوان */
		var tbl = document.querySelector('.rwma-table');
		if (tbl) {
			var sync = function (box) {
				var det = box.closest('details'), sm = det && det.querySelector('summary');
				if (!sm) { return; }
				var n = box.querySelectorAll('input[type=checkbox]:checked').length;
				sm.textContent = n ? n + ' درس' : 'غير مسند';
			};
			tbl.addEventListener('click', function (e) {
				var b = e.target.closest ? e.target.closest('[data-ma-ls]') : null;
				if (!b) { return; }
				e.preventDefault();
				var box = b.closest('.rwma-lsbox'), on = b.getAttribute('data-ma-ls') === 'all';
				[].slice.call(box.querySelectorAll('input[type=checkbox]')).forEach(function (c) { c.checked = on; });
				sync(box);
			});
			tbl.addEventListener('change', function (e) {
				var box = e.target.closest ? e.target.closest('.rwma-lsbox') : null;
				if (box) { sync(box); }
			});
		}
		var pick = document.querySelector('[data-ma-pick]');
		if (pick && window.wp && wp.media) {
			var frame;
			pick.addEventListener('click', function () {
				if (!frame) {
					frame = wp.media({ title: 'اختر ملفًا مرفقًا', button: { text: 'استخدام الملف' }, multiple: false });
					frame.on('select', function () {
						var a = frame.state().get('selection').first().toJSON();
						var u = document.querySelector('[data-ma-url]'), t = document.querySelector('.rwma-addf [name=title]'), m = document.querySelector('[data-ma-mode]');
						u.value = a.url; m.value = 'upload';
						if (t && !t.value) { t.value = a.title || a.filename || ''; }
					});
				}
				frame.open();
			});
		}
		var u2 = document.querySelector('[data-ma-url]');
		if (u2) { u2.addEventListener('input', function () { var m = document.querySelector('[data-ma-mode]'); if (m) { m.value = 'url'; } }); }
	})();
	</script>
	<?php
}

<?php
/**
 * اللوحة ← الرئيسية: «ألعاب الصغار» و«التطبيقات».
 * الإضافة بالرابط وحده: يُجلب الاسم والوصف والصور من الصفحة نفسها، ثم يمكن تعديلها.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const WQP_LAUNCH_CAP = 'edit_others_posts';

function wqp_launch_form( $kind, $do, $id = '', $attr = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . $attr . '><input type="hidden" name="action" value="wqp_launch"><input type="hidden" name="kind" value="' . esc_attr( $kind ) . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . esc_attr( $id ) . '">'; // phpcs:ignore -- $attr نص ثابت
	wp_nonce_field( 'wqp_launch_' . $kind, '_wpnonce', false );
}

function wqp_launch_btn( $kind, $do, $id, $icon, $label, $off = false, $ask = '' ) {
	wqp_launch_form( $kind, $do, $id );
	echo '<button type="submit" class="wqp-btn wqp-lbtn" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '"' . disabled( $off, true, false ) . ( $ask !== '' ? ' data-wqp-confirm="' . esc_attr( $ask ) . '"' : '' ) . '><span class="dashicons dashicons-' . esc_attr( $icon ) . '"></span></button></form>';
}

function wqp_launch_page( $kind ) {
	$k = wqar_launch_kinds()[ $kind ];
	if ( ! current_user_can( WQP_LAUNCH_CAP ) ) { return; }
	$items = wqar_launch_items( $kind, true );
	$edit  = isset( $_GET['item'] ) ? sanitize_key( wp_unslash( $_GET['item'] ) ) : '';
	foreach ( $items as $it ) { if ( $edit !== '' && $it['id'] === $edit ) { wqp_launch_edit( $kind, $it ); return; } }
	if ( wqar_store_ask( $kind, $items ) ) { return; }

	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>' . esc_html( $k['add'] ) . '</h2><p>ضع الرابط فقط. يُجلب الاسم ' . ( $kind === 'games' ? 'والنوع والصورة' : 'والوصف والأيقونة واللون' ) . ' من الصفحة نفسها، وتظهر البطاقة في الرئيسية فورًا.</p></header>';
	wqp_launch_form( $kind, 'add', '', ' class="wqp-ladd" data-wqp-wait' );
	echo '<input type="url" name="url" dir="ltr" required pattern="https://.*" placeholder="https://" aria-label="الرابط"><button type="submit" class="wqp-btn wqp-btn--primary">إضافة</button></form></section>';

	if ( $kind === 'games' ) { wqp_launch_pick( $items ); }
	$star = $kind === 'games' && wqar_games_pick()['mode'] === 'star' ? wqar_games_pick()['id'] : '';

	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>المضاف: ' . esc_html( number_format_i18n( count( $items ) ) ) . '</h2><p>' . ( $kind === 'games' ? 'الأحدث إضافةً يظهر أولًا، هنا وفي الموقع. والسهمان لترتيب الألعاب القديمة التي لا تاريخ لإضافتها.' : 'الترتيب هنا هو ترتيب الظهور في الرئيسية.' ) . '</p></header>';
	if ( ! $items ) { echo '<p>لا شيء بعد.</p>'; }
	echo '<ul class="wqp-llist">';
	$n = count( $items );
	foreach ( $items as $i => $it ) {
		$src  = wqar_launch_src( $kind === 'games' ? $it['img'] : $it['icon'], 'thumbnail' );
		$name = wqar_launch_name( $it );
		echo '<li class="' . ( $it['hide'] ? 'is-off' : '' ) . '"><span class="wqp-lth wqp-lth--' . esc_attr( $kind ) . '"' . ( $kind === 'apps' ? ' style="background:' . esc_attr( wqar_launch_color( $it['color'] ) ) . '"' : '' ) . '>' . ( $src !== '' ? '<img src="' . esc_url( $src ) . '" alt="" loading="lazy">' : '' ) . '</span>';
		echo '<a class="wqp-lname" href="' . esc_url( wqp_url( $kind, array( 'item' => $it['id'] ) ) ) . '"><b>' . esc_html( $name !== '' ? $name : 'بلا اسم' ) . '</b><small>' . esc_html( $it['desc'] ) . ( $it['hide'] ? ' · مخفي' : '' ) . ( $it['ext'] ? ' · صفحة مستقلة' : '' ) . ( $it['nostore'] ? ' · ليس في المتجر' : '' ) . '</small></a><span class="wqp-lacts">';
		if ( $kind === 'games' ) {
			$on = $star === $it['id'];
			wqp_launch_btn( $kind, 'star', $it['id'], $on ? 'star-filled' : 'star-empty', $on ? 'هذه هي اللعبة التي اخترتها' : 'اجعلها اللعبة المختارة', $it['hide'] || $name === '' );
		}
		if ( $kind !== 'games' || ! $it['added'] ) { /* اللعبة ذات التاريخ مكانها بتاريخها */
			wqp_launch_btn( $kind, 'up', $it['id'], 'arrow-up-alt2', 'تقديم', $i === 0 || ( $kind === 'games' && $items[ $i - 1 ]['added'] ) );
			wqp_launch_btn( $kind, 'down', $it['id'], 'arrow-down-alt2', 'تأخير', $i === $n - 1 );
		}
		wqp_launch_btn( $kind, 'toggle', $it['id'], $it['hide'] ? 'hidden' : 'visibility', $it['hide'] ? 'إظهار في الرئيسية' : 'إخفاء من الرئيسية' );
		echo '<a class="wqp-btn wqp-lbtn" title="تعديل" aria-label="تعديل" href="' . esc_url( wqp_url( $kind, array( 'item' => $it['id'] ) ) ) . '"><span class="dashicons dashicons-edit"></span></a>';
		wqar_store_del_button( $kind, $it, $name );
		echo '</span></li>';
	}
	echo '</ul></section>';
	wqar_store_card( $kind );
}

/** بطاقة «اللعبة المختارة»: طريقة الاختيار، ولعبة اليوم */
function wqp_launch_pick( $items ) {
	$p    = wqar_games_pick();
	$list = wqar_launch_items( 'games' );
	$top  = wqar_launch_top( 'games', $list );
	echo '<section class="wqp-card wqp-lpick"><header class="wqp-card__head"><h2>اللعبة المختارة</h2><p>' . ( $top ? 'المعروضة اليوم: <b>' . esc_html( wqar_launch_name( $top ) ) . '</b>. تظهر في أعلى صفحة الألعاب وحدها.' : 'لا توجد لعبة ظاهرة الآن.' ) . '</p></header>';
	if ( $p['mode'] === 'star' && ! in_array( $p['id'], array_column( $list, 'id' ), true ) ) {
		$at = array_search( $p['id'], array_column( $items, 'id' ), true );
		echo '<p class="wqp-note">' . ( $at === false ? 'اللعبة التي اخترتها بالنجمة حُذفت' : 'اللعبة التي اخترتها بالنجمة «' . esc_html( wqar_launch_name( $items[ $at ] ) ) . '» مخفية' ) . '، فتتغير اللعبة كل يوم ' . ( $at === false ? 'حتى تختار غيرها.' : 'حتى تُظهرها أو تختار غيرها.' ) . '</p>';
	}
	wqp_launch_form( 'games', 'pick' );
	echo '<div class="wqp-radios" role="radiogroup" aria-label="طريقة اختيار اللعبة">';
	foreach ( array( 'daily' => 'تتغير كل يوم', 'star' => 'لعبة أختارها بالنجمة', 'first' => 'أحدث لعبة' ) as $m => $label ) {
		echo '<label class="wqp-check"><input type="radio" name="mode" value="' . esc_attr( $m ) . '"' . checked( $p['mode'], $m, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	echo '</div><button type="submit" class="wqp-btn wqp-btn--primary">حفظ</button></form></section>';
}

function wqp_launch_image( $key, $label, $hint, $it ) {
	$src = wqar_launch_src( $it[ $key ], 'medium' );
	echo '<div class="wqp-field"><label for="wqp-l-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
	if ( $src !== '' ) { echo '<img class="wqp-lprev wqp-lprev--' . esc_attr( $key ) . '" src="' . esc_url( $src ) . '" alt="">'; }
	echo '<input type="file" id="wqp-l-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" accept="image/png,image/jpeg,image/webp"><small>' . esc_html( $hint ) . '</small>';
	if ( $src !== '' ) { echo '<label class="wqp-lchk"><input type="checkbox" name="rm_' . esc_attr( $key ) . '" value="1"> إزالة الصورة الحالية</label>'; }
	echo '</div>';
}

function wqp_launch_edit( $kind, $it ) {
	echo '<p><a class="wqp-btn wqp-btn--ghost" href="' . esc_url( wqp_url( $kind ) ) . '"><span class="dashicons dashicons-arrow-right-alt2"></span> كل ' . esc_html( $kind === 'games' ? 'الألعاب' : 'التطبيقات' ) . '</a></p>';
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>' . esc_html( wqar_launch_name( $it ) !== '' ? wqar_launch_name( $it ) : 'بلا اسم' ) . '</h2></header>';
	wqp_launch_form( $kind, 'save', $it['id'], ' enctype="multipart/form-data"' );
	echo '<div class="wqp-grid">';
	echo '<div class="wqp-field"><label for="wqp-l-name">الاسم</label><input type="text" id="wqp-l-name" name="name" maxlength="60" value="' . esc_attr( $it['name'] ) . '" placeholder="' . esc_attr( wqar_launch_name( $it ) ) . '">' . ( $it['pf'] !== '' ? '<small>الفارغ يتبع اسم المنصة في لوحتك.</small>' : '' ) . '</div>';
	echo '<div class="wqp-field"><label for="wqp-l-url">الرابط</label><input type="url" id="wqp-l-url" name="url" dir="ltr" required pattern="https://.*" value="' . esc_attr( $it['url'] ) . '"></div>';
	if ( $kind === 'games' ) {
		echo '<div class="wqp-field"><label for="wqp-l-desc">النوع</label><input type="text" id="wqp-l-desc" name="desc" maxlength="30" list="wqp-l-types" value="' . esc_attr( $it['desc'] ) . '"><datalist id="wqp-l-types"><option value="تعليم"><option value="تركيز"><option value="تحدي"><option value="يوميات"><option value="ترفيه"></datalist><small>يظهر تحت اللعبة، وتُصفّى به الألعاب في الرئيسية.</small></div>';
		wqp_launch_image( 'img', 'صورة اللعبة', 'عرضية، نحو 1200×630.', $it );
		echo '<div class="wqp-field"><label class="wqp-lchk"><input type="checkbox" name="ext" value="1"' . checked( $it['ext'], true, false ) . '> تفتح في صفحة مستقلة</label><small>للألعاب التي تمنع فتحها داخل موقع آخر. يُكتشف ذلك وحده عند الإضافة.</small></div>';
	} else {
		echo '<div class="wqp-field"><label for="wqp-l-desc">وصف قصير</label><input type="text" id="wqp-l-desc" name="desc" maxlength="80" value="' . esc_attr( $it['desc'] ) . '"></div>';
		echo '<div class="wqp-field"><label for="wqp-l-color">لون البطاقة</label><input type="color" id="wqp-l-color" name="color" value="' . esc_attr( wqar_launch_color( $it['color'] ) ) . '"></div>';
		wqp_launch_image( 'icon', 'الأيقونة', 'مربعة، 512×512.', $it );
		echo '<div class="wqp-field"><label class="wqp-lchk"><input type="checkbox" name="win" value="1"' . checked( ! $it['nowin'], true, false ) . '> يظهر في نافذة «' . esc_html( wqar_app( 'title' ) ) . '» داخل التطبيق</label></div>';
		wqp_launch_image( 'shot', 'صورة شاشة التطبيق', 'التقطها من جوالك وارفعها كما هي. بدونها يظهر داخل الهاتف شعار التطبيق واسمه.', $it );
	}
	wqar_store_inputs( $kind, $it );
	echo '</div><p class="wqp-lsave"><button type="submit" class="wqp-btn wqp-btn--primary">حفظ</button></p></form>';
	wqp_launch_form( $kind, 'refetch', $it['id'], ' data-wqp-wait' );
	echo '<p class="wqp-lre"><button type="submit" class="wqp-btn" data-wqp-confirm="ستُستبدل المعلومات والصور بما في الصفحة الآن. أكمل؟"><span class="dashicons dashicons-update"></span> جلب المعلومات من الرابط من جديد</button></p></form></section>';
}

/** دمج ما جُلب من الرابط في العنصر. يعيد قائمة ما لم يوجد. */
function wqp_launch_fill( $kind, &$it, $d ) {
	$miss = array();
	foreach ( array( 'name', 'desc', 'color', 'about' ) as $f ) { if ( $d[ $f ] !== '' ) { $it[ $f ] = $d[ $f ]; } }
	$it['ext'] = $d['ext'];
	foreach ( $kind === 'games' ? array( 'img' => 'الصورة' ) : array( 'icon' => 'الأيقونة', 'shot' => 'صورة الشاشة' ) as $f => $label ) {
		$a = wqar_launch_grab( $d[ $f ], $it['name'] );
		if ( $a ) { $it[ $f ] = $a; } elseif ( wqar_launch_src( $it[ $f ] ) === '' ) { $miss[] = $label; }
	}
	return $miss;
}

function wqp_launch_key( $url ) {
	$p = wp_parse_url( $url );
	return strtolower( isset( $p['host'] ) ? $p['host'] : '' ) . rtrim( isset( $p['path'] ) ? $p['path'] : '', '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
}

add_action( 'admin_post_wqp_launch', function () {
	$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
	if ( ! isset( wqar_launch_kinds()[ $kind ] ) ) { wp_die( 'طلب غير صحيح.', '', array( 'response' => 400 ) ); }
	check_admin_referer( 'wqp_launch_' . $kind );
	if ( ! current_user_can( WQP_LAUNCH_CAP ) || ! current_user_can( 'upload_files' ) ) { wp_die( 'غير مصرّح', '', array( 'response' => 403 ) ); }
	$one   = wqar_launch_kinds()[ $kind ]['one'];
	$do    = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$id    = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
	$url   = isset( $_POST['url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['url'] ) ), array( 'https' ) ) : '';
	$items = wqar_launch_items( $kind, true );
	$at    = array_search( $id, array_column( $items, 'id' ), true );
	$go    = function ( $type, $msg, $item = '' ) use ( $kind ) {
		wqp_flash( array( $type, $msg ) );
		wp_safe_redirect( wqp_url( $kind, $item !== '' ? array( 'item' => $item ) : array() ) );
		exit;
	};
	if ( ( $do === 'add' || $do === 'save' ) && $url === '' ) { $go( 'error', 'اكتب رابطًا صحيحًا يبدأ بـ https://', $id ); }
	if ( $do === 'add' || $do === 'save' ) {
		foreach ( $items as $x ) { if ( $x['id'] !== $id && wqp_launch_key( $x['url'] ) === wqp_launch_key( $url ) ) { $go( 'error', 'هذا الرابط مضاف من قبل باسم «' . wqar_launch_name( $x ) . '».', $x['id'] ); } }
	}
	if ( $do === 'add' ) {
		$it = array( 'id' => 'x' . substr( md5( $url . microtime() ), 0, 9 ), 'name' => '', 'url' => $url, 'desc' => '', 'img' => '', 'icon' => '', 'shot' => '', 'color' => '', 'ext' => false, 'hide' => false, 'pf' => '', 'added' => time() );
		$d  = wqar_launch_read( $kind, $url );
		if ( is_wp_error( $d ) || $d['name'] === '' ) {
			$it['hide'] = true;
			array_unshift( $items, $it );
			wqar_launch_save( $kind, $items );
			$go( 'error', ( is_wp_error( $d ) ? $d->get_error_message() : 'الصفحة لا تعلن اسمها.' ) . ' حُفظ الرابط مخفيًا: أكمل الخانات بنفسك ثم أظهره من القائمة.', $it['id'] );
		}
		$miss = wqp_launch_fill( $kind, $it, $d );
		array_unshift( $items, $it );
		wqar_launch_save( $kind, $items );
		$go( 'ok', 'أُضيف «' . $it['name'] . '» ويظهر الآن في الرئيسية.' . ( $miss ? ' لم توجد في الصفحة: ' . implode( '، ', $miss ) . '، ويمكنك رفعها هنا.' : '' ), $it['id'] );
	}
	if ( $kind === 'games' && ( $do === 'pick' || $do === 'star' ) ) {
		$p   = wqar_games_pick();
		$vis = wqar_launch_items( 'games' );
		$ids = array_column( $vis, 'id' );
		if ( $do === 'star' ) {
			if ( ! in_array( $id, $ids, true ) ) { $go( 'error', 'أظهر اللعبة أولًا ثم اخترها بالنجمة.' ); }
			$p = array( 'mode' => 'star', 'id' => $id );
		} else {
			$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
			if ( ! in_array( $mode, array( 'daily', 'star', 'first' ), true ) ) { $go( 'error', 'اختر طريقة من الثلاث.' ); }
			/* بلا نجمة سابقة: تُثبَّت المعروضة الآن، ثم يغيّرها بالنجمة */
			if ( $mode === 'star' && ! in_array( $p['id'], array_column( $items, 'id' ), true ) ) { $p['id'] = wqar_games_top_id( $vis ); }
			$p['mode'] = $mode;
		}
		update_option( 'wqar_games_pick', $p, true );
		do_action( 'litespeed_purge_all' );
		if ( $p['mode'] === 'daily' ) { $go( 'ok', 'حُفظ. تتغير اللعبة المختارة كل يوم.' ); }
		if ( $p['mode'] === 'first' ) { $go( 'ok', 'حُفظ. اللعبة المختارة هي أحدث لعبة.' ); }
		$i = array_search( $p['id'], $ids, true );
		$go( 'ok', $i === false ? 'حُفظ. اختر لعبة بزر النجمة بجانبها.' : 'اللعبة المختارة الآن «' . wqar_launch_name( $vis[ $i ] ) . '». لتغييرها اضغط النجمة بجانب لعبة أخرى.' );
	}
	if ( $at === false ) { $go( 'error', 'هذا العنصر لم يعد موجودًا.' ); }
	$name = wqar_launch_name( $items[ $at ] );
	if ( $name === '' && $do === 'del' ) { $name = $items[ $at ]['url']; }
	switch ( $do ) {
		case 'up':
		case 'down':
			$to = $at + ( $do === 'up' ? -1 : 1 );
			if ( isset( $items[ $to ] ) ) { $t = $items[ $to ]; $items[ $to ] = $items[ $at ]; $items[ $at ] = $t; }
			wqar_launch_save( $kind, $items );
			$go( 'ok', 'تغيّر ترتيب «' . $name . '».' );
		case 'toggle':
			if ( $items[ $at ]['hide'] && $name === '' ) { $go( 'error', 'اكتب الاسم أولًا.', $id ); }
			$items[ $at ]['hide'] = ! $items[ $at ]['hide'];
			wqar_launch_save( $kind, $items );
			$go( 'ok', $items[ $at ]['hide'] ? 'أُخفي «' . $name . '» من الرئيسية.' : 'يظهر «' . $name . '» الآن في الرئيسية.' );
		case 'del':
			$both = isset( $_POST['scope'] ) && $_POST['scope'] === 'both';
			wqar_store_forget( $kind, $items[ $at ], $both );
			unset( $items[ $at ] );
			wqar_launch_save( $kind, $items );
			$go( 'ok', 'حُذف «' . $name . '» ' . ( $both ? 'من وقار، ويُحذف من المتجر خلال دقائق.' : 'من القائمة.' ) );
		case 'refetch':
			$d = wqar_launch_read( $kind, $items[ $at ]['url'] );
			if ( is_wp_error( $d ) ) { $go( 'error', $d->get_error_message() . ' لم يتغير شيء.', $id ); }
			$miss = wqp_launch_fill( $kind, $items[ $at ], $d );
			wqar_launch_save( $kind, $items );
			$go( 'ok', 'حُدّثت المعلومات من الرابط.' . ( $miss ? ' لم توجد في الصفحة: ' . implode( '، ', $miss ) . '.' : '' ), $id );
		case 'save':
			$in = function ( $k ) { return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; };
			$it = $items[ $at ];
			$it['url']  = $url;
			$it['name'] = mb_substr( $in( 'name' ), 0, 60 );
			$it['desc'] = mb_substr( $in( 'desc' ), 0, 80 );
			$it['ext']  = $kind === 'games' && $in( 'ext' ) === '1';
			if ( $kind === 'apps' ) { $it['color'] = wqar_launch_color( $in( 'color' ) ); $it['nowin'] = $in( 'win' ) !== '1'; }
			$bad = array();
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			foreach ( $kind === 'games' ? array( 'img' ) : array( 'icon', 'shot' ) as $f ) {
				if ( $in( 'rm_' . $f ) === '1' ) { $it[ $f ] = ''; }
				if ( empty( $_FILES[ $f ]['name'] ) ) { continue; }
				$a = media_handle_upload( $f, 0, array( 'post_title' => $it['name'] ), array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ) );
				if ( is_wp_error( $a ) ) { $bad[] = $a->get_error_message(); } else { $it[ $f ] = (int) $a; }
			}
			$items[ $at ] = wqar_store_read_inputs( $kind, $it, $items[ $at ] );
			wqar_launch_save( $kind, $items );
			$go( $bad ? 'error' : 'ok', $bad ? 'حُفظت البيانات، ولم تُرفع الصورة: ' . implode( ' ', $bad ) : 'حُفظ «' . wqar_launch_name( $it ) . '».', $id );
	}
	$go( 'error', 'طلب غير معروف في ' . $one . '.' );
} );

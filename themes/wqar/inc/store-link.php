<?php
/**
 * الربط مع متجر وقار (store.wqargroup.com): الألعاب والتطبيقات تُعدَّل من أي اللوحتين.
 * بعد كل حفظ هنا، وكل ساعة، وعند تنبيه المتجر: نطلب عنوان المتجر الثابت، فيقرأ المتجر ما ننشره (wqar_store_feed)،
 * ويدمجه، ويعيد حاله بعد الدمج، فنأخذ به. المتجر وحده يحكم عند الاختلاف (الأحدث يغلب)،
 * ولا نرسل وقت التعديل بل كم مضى عليه، فلا أثر لاختلاف ساعتي الخادمين.
 * wqar_store_link: ما نتذكره لكل عنصر وخانة: l بصمة ما عندنا، s بصمة ما أخذناه من المتجر، t وقته هناك، a وقت تعديل لم يصل بعد، r رقمه.
 * لا حذف إلا بأمر صريح (del). ولو تعطل المتجر بقي الموقع يعمل كما هو.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const WQAR_STORE_API  = 'https://store.wqargroup.com/api/sync';
const WQAR_STORE_HOST = 'store.wqargroup.com';

function wqar_store_on() { return (int) get_option( 'wqar_store_on', 1 ) === 1; }
function wqar_store_ms() { return floor( microtime( true ) * 1000 ); }
function wqar_store_kinds() { return array( 'games', 'apps' ); }
function wqar_store_ok_id( $v ) { return is_string( $v ) && preg_match( '/^[a-z0-9][a-z0-9_-]{0,39}$/', $v ); }

/* ---------- الذاكرة ---------- */
function wqar_store_mem( $fresh = false ) {
	if ( $fresh ) { foreach ( array( 'wqar_store_link', 'wqar_games', 'wqar_apps', 'alloptions', 'notoptions' ) as $o ) { wp_cache_delete( $o, 'options' ); } }
	$m = get_option( 'wqar_store_link', null );
	if ( ! is_array( $m ) ) { $m = array(); }
	return $m + array( 'id' => '', 'rev' => 0, 'items' => array(), 'real' => array(), 'del' => array(), 'gone' => array(), 'pub' => array(), 'ids' => array(), 'done' => 0, 'approve' => 0 );
}
function wqar_store_keep( $m ) {
	foreach ( array( 'del', 'gone' ) as $k ) { if ( count( $m[ $k ] ) > 400 ) { $m[ $k ] = array_slice( $m[ $k ], -400, null, true ); } }
	update_option( 'wqar_store_link', $m, false );
}
function wqar_store_state( $set = null ) {
	$s = get_option( 'wqar_store_state', null );
	$s = ( is_array( $s ) ? $s : array() ) + array( 'ok' => 0, 'at' => 0, 'why' => '', 'text' => '', 'skip' => array(), 'fail' => 0 );
	if ( $set !== null ) { $s = $set + $s; update_option( 'wqar_store_state', $s, false ); }
	return $s;
}

/* ---------- الروابط ----------
   slug نسخة من slug في المتجر (api/_net.js): النطاق والمسار بلا ما بعد ؟ */
function wqar_store_slug( $url ) {
	$p = wp_parse_url( (string) $url );
	if ( ! is_array( $p ) || empty( $p['host'] ) ) { return ''; }
	$path = preg_replace_callback( '/[^\x21-\x7e]/', function ( $c ) { return rawurlencode( $c[0] ); }, rtrim( isset( $p['path'] ) ? $p['path'] : '', '/' ) );
	return strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', $p['host'] . ( $path !== '' ? '-' . $path : '' ) ), '-' ) );
}
function wqar_store_key( $url ) {
	$p = wp_parse_url( (string) $url );
	if ( ! is_array( $p ) ) { return ''; }
	return strtolower( isset( $p['host'] ) ? $p['host'] : '' ) . rtrim( isset( $p['path'] ) ? $p['path'] : '', '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
}
function wqar_store_hash( $kind, $url ) { return substr( hash( 'sha256', $kind . ':' . wqar_store_slug( $url ) ), 0, 16 ); }
function wqar_store_self( $url ) { return strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) === WQAR_STORE_HOST; }

/* ---------- ما يخص المتجر من كل عنصر ---------- */
function wqar_store_view( $kind, $it ) {
	$game = $kind === 'games';
	return array(
		'name' => (string) wqar_launch_name( $it ),
		'desc' => (string) ( $game ? $it['about'] : ( $it['about'] !== '' && wqar_launch_clip( $it['about'], 80 ) === $it['desc'] ? $it['about'] : $it['desc'] ) ), /* وصف التطبيق الأطول من 80 حرفًا محفوظ كاملًا في about، ما دام المختصر كما هو */
		'tab'  => $game ? (string) $it['desc'] : '',
		'url'  => (string) $it['url'],
		'img'  => (string) ( $game ? $it['img'] : $it['icon'] ),
		'hide' => $it['hide'] ? '1' : '',
		'off'  => $it['nostore'] ? '1' : '',
	);
}

/** يسجّل ما تغيّر منذ آخر مرة. يعيد true إن وُجد ما يُرسل. */
function wqar_store_touch( $only = '' ) {
	$m   = wqar_store_mem();
	$was = $m;
	$now = wqar_store_ms();
	if ( $m['id'] === '' ) { $m['id'] = bin2hex( random_bytes( 4 ) ); }
	$new = false;
	foreach ( $only !== '' ? array( $only ) : wqar_store_kinds() as $kind ) {
		$real = is_array( get_option( 'wqar_' . $kind, null ) );
		if ( ! $real && ! empty( $m['real'][ $kind ] ) ) { continue; } /* ضاعت القائمة المحفوظة: ما يظهر هو القائمة الأولى، وليس تعديلًا من أحد */
		$m['real'][ $kind ] = $real;
		$first = ! isset( $m['items'][ $kind ] );
		$old   = $first ? array() : $m['items'][ $kind ];
		$rec   = array();
		foreach ( wqar_launch_items( $kind, true ) as $it ) {
			$id = (string) $it['id'];
			$r  = isset( $old[ $id ] ) ? $old[ $id ] : array();
			foreach ( wqar_store_view( $kind, $it ) as $f => $v ) {
				$h = md5( $v );
				if ( isset( $r[ $f ]['l'] ) && $r[ $f ]['l'] === $h ) { continue; }
				$r[ $f ] = array( 'l' => $h ) + ( isset( $r[ $f ] ) ? $r[ $f ] : array() );
				if ( ! $first && ! wqar_store_self( $it['url'] ) ) { $r[ $f ]['a'] = $now; $r[ $f ]['r'] = $m['rev'] + 1; $new = true; }
			}
			$rec[ $id ] = $r;
		}
		$m['items'][ $kind ] = $rec;
	}
	if ( $new ) { $m['rev']++; }
	if ( $m !== $was ) { wqar_store_keep( $m ); }
	return $new;
}
/* كل حفظ لإحدى القائمتين، من أي مكان. ولا يُعاد إلى المتجر ما جاء منه (wqar_store_mute) */
foreach ( array( 'wqar_games', 'wqar_apps' ) as $wqar_o ) {
	foreach ( array( 'update_option_', 'add_option_' ) as $wqar_h ) {
		add_action( $wqar_h . $wqar_o, function () use ( $wqar_o ) {
			if ( ! empty( $GLOBALS['wqar_store_mute'] ) ) { return; }
			if ( wqar_store_touch( substr( $wqar_o, 5 ) ) ) { wqar_store_soon(); }
		} );
	}
}

/** حذف من اللوحة. $both: من الاثنين. يُستدعى قبل حفظ القائمة. */
function wqar_store_forget( $kind, $it, $both ) {
	$m = wqar_store_mem();
	$d = array( 'k' => $kind, 'h' => wqar_store_hash( $kind, $it['url'] ), 'a' => wqar_store_ms() );
	if ( $both && wqar_store_on() ) {
		$m['rev']++;
		$m['del'][ $it['id'] ] = $d + array( 'r' => $m['rev'] );
	} else {
		$m['gone'][ $it['id'] ] = $d;
	}
	wqar_store_keep( $m );
	if ( $both ) { wqar_store_soon(); }
}
/** العنصر في المتجر أيضًا (بحسب آخر مزامنة)، ولو كان مخفيًا في الموقعين؟ */
function wqar_store_has( $kind, $it ) {
	$m = wqar_store_mem();
	return wqar_store_on() && ( in_array( $kind . ':' . $it['id'], $m['ids'], true ) || in_array( wqar_store_hash( $kind, $it['url'] ), $m['pub'], true ) );
}

/* ---------- ما ننشره للمتجر ----------
   عام وبلا أسرار. المخفي بمعرّفه فقط، وبصمة رابطه إن كان رابطه منشورًا في المتجر أصلًا. */
function wqar_store_feed() {
	$m   = wqar_store_mem();
	$now = wqar_store_ms();
	$out = array( 'v' => 1, 'rev' => $m['id'] . ':' . $m['rev'], 'items' => array(), 'hidden' => array(), 'del' => array(), 'count' => 0 );
	if ( $m['approve'] ) { $out['approve'] = true; }
	foreach ( wqar_store_kinds() as $kind ) {
		$out['items'][ $kind ]  = array();
		$out['hidden'][ $kind ] = array();
		foreach ( wqar_launch_items( $kind, true ) as $it ) {
			if ( wqar_store_self( $it['url'] ) || ! wqar_store_ok_id( $it['id'] ) ) { continue; }
			$v   = wqar_store_view( $kind, $it );
			$rec = isset( $m['items'][ $kind ][ $it['id'] ] ) ? $m['items'][ $kind ][ $it['id'] ] : array();
			$t   = array();
			foreach ( $v as $f => $x ) {
				$r = isset( $rec[ $f ] ) ? $rec[ $f ] : array();
				if ( ! empty( $r['t'] ) || ! empty( $r['a'] ) ) { $t[ $f ] = array( empty( $r['t'] ) ? 0 : $r['t'], empty( $r['a'] ) ? null : max( 0, $now - $r['a'] ) ); }
			}
			if ( $it['hide'] || $it['nostore'] || $v['name'] === '' || $v['url'] === '' ) {
				$h = wqar_store_hash( $kind, $it['url'] );
				$x = array( 'id' => $it['id'], 'hide' => (bool) $it['hide'], 'off' => (bool) $it['nostore'], 'f' => (object) array_intersect_key( $t, array( 'hide' => 1, 'off' => 1 ) ) );
				if ( in_array( $h, $m['pub'], true ) ) { $x['h'] = $h; }
				$out['hidden'][ $kind ][] = $x;
				continue;
			}
			$out['items'][ $kind ][] = array(
				'id' => $it['id'], 'name' => $v['name'], 'desc' => $v['desc'], 'tab' => $v['tab'], 'url' => $v['url'],
				'img' => wqar_launch_src( $kind === 'games' ? $it['img'] : $it['icon'], 'large' ), 'hide' => false, 'off' => false, 'added' => (int) $it['added'], 'f' => (object) $t,
			);
		}
		$out['count'] += count( $out['items'][ $kind ] ) + count( $out['hidden'][ $kind ] );
	}
	foreach ( $m['del'] as $id => $d ) {
		if ( empty( $d['r'] ) || ! wqar_store_ok_id( (string) $id ) ) { continue; } /* وصل إلى المتجر من قبل */
		$x = array( 'id' => (string) $id, 'k' => $d['k'], 'p' => max( 0, $now - $d['a'] ) );
		if ( in_array( $d['h'], $m['pub'], true ) ) { $x['h'] = $d['h']; }
		$out['del'][] = $x;
	}
	$out['count'] += count( $out['del'] );
	return $out;
}
function wqar_store_feed_out() {
	nocache_headers();
	wp_send_json( wqar_store_on() ? wqar_store_feed() : array( 'v' => 1, 'off' => true ) );
}
add_action( 'wp_ajax_wqar_store_feed', 'wqar_store_feed_out' );
add_action( 'wp_ajax_nopriv_wqar_store_feed', 'wqar_store_feed_out' );

/* ---------- المواعيد ---------- */
function wqar_store_soon( $wait = 0 ) {
	if ( ! wqar_store_on() ) { return; }
	$at = wp_next_scheduled( 'wqar_store_sync' );
	if ( $at && $at <= time() + $wait ) { if ( ! $wait ) { wqar_store_spawn(); } return; }
	if ( $at ) { wp_unschedule_event( $at, 'wqar_store_sync' ); }
	wp_schedule_single_event( time() + $wait - 1, 'wqar_store_sync' );
	if ( ! $wait ) { wqar_store_spawn(); }
}
/* في الخلفية: لا ينتظر الحفظ. وأثناء حفظ من اللوحة نؤجله إلى آخر الطلب، بعد كتابة القائمة */
function wqar_store_spawn() {
	if ( did_action( 'admin_post_wqp_launch' ) && ! did_action( 'shutdown' ) ) { if ( ! has_action( 'shutdown', 'spawn_cron' ) ) { add_action( 'shutdown', 'spawn_cron', 5, 0 ); } return; }
	spawn_cron();
}
add_action( 'init', function () {
	if ( get_option( 'wqar_store_on', null ) === null ) { add_option( 'wqar_store_on', 1 ); } /* محفوظ مع بقية الخيارات فلا يزيد استعلامًا في كل زيارة */
	$at = wp_next_scheduled( 'wqar_store_hour' );
	if ( wqar_store_on() && ! $at ) { wp_schedule_event( time() + MINUTE_IN_SECONDS, 'hourly', 'wqar_store_hour' ); }
	if ( ! wqar_store_on() && $at ) { wp_clear_scheduled_hook( 'wqar_store_hour' ); wp_clear_scheduled_hook( 'wqar_store_sync' ); }
} );
add_action( 'switch_theme', function () { wp_clear_scheduled_hook( 'wqar_store_hour' ); wp_clear_scheduled_hook( 'wqar_store_sync' ); } );
add_action( 'wqar_store_sync', 'wqar_store_sync' );
add_action( 'wqar_store_hour', 'wqar_store_sync' );

/* تنبيه من المتجر: لا نأخذ منه شيئًا، بل نطلب العنوان الثابت بأنفسنا. مرة كل دقيقة على الأكثر، ولا يضيع تنبيه جاء خلالها.
   والمرة الثانية بعد دقيقة ونصف لأن GitHub قد يعيد النسخة السابقة للحظات */
function wqar_store_ping() {
	nocache_headers();
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) { wp_send_json( array( 'status' => 'post-only' ), 405 ); }
	if ( ! wqar_store_on() ) { wp_send_json( array( 'status' => 'off' ) ); }
	if ( ! get_transient( 'wqar_store_wait' ) ) {
		set_transient( 'wqar_store_wait', 1, MINUTE_IN_SECONDS );
		wqar_store_soon();
	}
	if ( ! wp_next_scheduled( 'wqar_store_sync', array( 'again' ) ) ) { wp_schedule_single_event( time() + 90, 'wqar_store_sync', array( 'again' ) ); }
	wp_send_json( array( 'status' => 'ok' ) );
}
add_action( 'wp_ajax_wqar_store_ping', 'wqar_store_ping' );
add_action( 'wp_ajax_nopriv_wqar_store_ping', 'wqar_store_ping' );

/* أثناء حفظ في لوحة الألعاب والتطبيقات تنتظر المزامنة، فلا يكتب أحدهما فوق الآخر. والتقاط الحال قبل أول تعديل */
add_action( 'admin_post_wqp_launch', function () {
	set_transient( 'wqar_store_busy', 1, 2 * MINUTE_IN_SECONDS );
	wqar_store_mem( true );
	wqar_store_touch();
	add_action( 'shutdown', function () { delete_transient( 'wqar_store_busy' ); }, 1 );
}, 1 );

/* ---------- المزامنة ---------- */
function wqar_store_sync() {
	if ( ! wqar_store_on() ) { return false; }
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	if ( ! WP_Upgrader::create_lock( 'wqar_store', 2 * MINUTE_IN_SECONDS ) ) { return false; }
	$ok = wqar_store_sync_run();
	WP_Upgrader::release_lock( 'wqar_store' );
	return $ok;
}
function wqar_store_fail( $why, $text = '' ) {
	$n = wqar_store_state()['fail'] + 1;
	wqar_store_state( array( 'at' => time(), 'why' => $why, 'text' => mb_substr( sanitize_text_field( (string) $text ), 0, 300 ), 'fail' => $n ) );
	if ( $n <= 3 && in_array( $why, array( 'net', 'bad', 'wqar', 'wqar-bad', 'github', 'conflict', 'busy' ), true ) ) { wqar_store_soon( 5 * MINUTE_IN_SECONDS ); } /* ثم يكفي الفحص كل ساعة */
	return false;
}
function wqar_store_get() {
	$r = wp_safe_remote_get( apply_filters( 'wqar_store_api', WQAR_STORE_API ), array( 'timeout' => 25, 'redirection' => 0, 'limit_response_size' => 2 * MB_IN_BYTES, 'headers' => array( 'Accept' => 'application/json' ) ) );
	if ( is_wp_error( $r ) ) { return array( 'why' => 'net' ); }
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( $code === 404 ) { return array( 'why' => 'store-old' ); }
	$j = json_decode( (string) wp_remote_retrieve_body( $r ), true );
	if ( $code !== 200 || ! is_array( $j ) ) { return array( 'why' => $code >= 500 ? 'net' : 'bad' ); }
	if ( empty( $j['ok'] ) ) { return array( 'why' => isset( $j['why'] ) && is_string( $j['why'] ) ? sanitize_key( $j['why'] ) : 'bad', 'text' => isset( $j['error'] ) && is_string( $j['error'] ) ? $j['error'] : '' ); }
	/* رد ناقص أو غير مفهوم: يُترك كله */
	$n = 0;
	if ( ! isset( $j['v'], $j['seen'], $j['count'], $j['del'] ) || $j['v'] !== 1 || ! is_string( $j['seen'] ) || ! is_array( $j['del'] ) ) { return array( 'why' => 'bad' ); }
	foreach ( wqar_store_kinds() as $k ) {
		foreach ( array( 'items', 'hidden' ) as $g ) {
			if ( ! isset( $j[ $g ][ $k ] ) || ! is_array( $j[ $g ][ $k ] ) ) { return array( 'why' => 'bad' ); }
			foreach ( $j[ $g ][ $k ] as $x ) { if ( ! is_array( $x ) || ! isset( $x['id'] ) || ! wqar_store_ok_id( $x['id'] ) ) { return array( 'why' => 'bad' ); } }
			$n += count( $j[ $g ][ $k ] );
		}
	}
	return $n + count( $j['del'] ) === $j['count'] ? array( 'why' => '', 'data' => $j ) : array( 'why' => 'bad' );
}
function wqar_store_sync_run() {
	wqar_store_mem( true );
	if ( get_transient( 'wqar_store_busy' ) ) { wqar_store_soon( 30 ); return false; }
	wqar_store_touch();
	$g = wqar_store_get();
	$m = wqar_store_mem();
	if ( $g['why'] === '' && $m['rev'] && $g['data']['seen'] !== $m['id'] . ':' . $m['rev'] && wp_doing_cron() ) { sleep( 11 ); $g = wqar_store_get(); } /* رد محفوظ في ذاكرة Vercel (10 ثوانٍ) من قبل تعديلنا */
	if ( $g['why'] !== '' ) { return wqar_store_fail( $g['why'], isset( $g['text'] ) ? $g['text'] : '' ); }
	$R    = $g['data'];
	$plan = wqar_store_plan( $R, wqar_store_mem( true ), null );
	if ( $plan['stop'] !== '' ) { return wqar_store_fail( 'review', $plan['stop'] ); }
	/* التنزيل أولًا (قد يطول)، ثم القراءة من جديد والكتابة دفعة واحدة */
	$got = array( 'img' => array(), 'page' => array() );
	foreach ( array_slice( $plan['pages'], 0, 5, true ) as $url => $kind ) { $d = wqar_launch_read( $kind, $url ); $got['page'][ $url ] = is_wp_error( $d ) ? array() : $d; }
	foreach ( array_slice( $plan['imgs'], 0, 8, true ) as $src => $name ) { $got['img'][ $src ] = wqar_store_grab( $src, $name ); }
	$m = wqar_store_mem( true );
	if ( get_transient( 'wqar_store_busy' ) ) { wqar_store_soon( 30 ); return false; }
	if ( ! $m['done'] ) { wqar_store_backup(); }
	$plan = wqar_store_plan( $R, $m, $got );
	if ( $plan['stop'] !== '' ) { return wqar_store_fail( 'review', $plan['stop'] ); }
	$GLOBALS['wqar_store_mute'] = true;
	foreach ( $plan['save'] as $kind => $items ) { wqar_launch_save( $kind, $items ); }
	unset( $GLOBALS['wqar_store_mute'] );
	wqar_store_keep( $plan['mem'] );
	$skip = array();
	foreach ( isset( $R['skip'] ) && is_array( $R['skip'] ) ? $R['skip'] : array() as $x ) { if ( is_array( $x ) && isset( $x['name'] ) && is_string( $x['name'] ) ) { $skip[] = sanitize_text_field( $x['name'] ); } }
	wqar_store_state( array( 'ok' => time(), 'at' => time(), 'why' => '', 'text' => '', 'fail' => 0, 'skip' => array_slice( array_values( array_unique( $skip ) ), 0, 10 ) ) );
	if ( $plan['again'] ) { wqar_store_soon( 15 ); }
	return true;
}

/** صورة من المتجر إلى مكتبة الوسائط: رابط، أو صورة محفوظة داخل ملفه (data:). */
function wqar_store_grab( $src, $name ) {
	if ( strpos( $src, 'data:' ) !== 0 ) { return preg_match( '#^https://#i', $src ) ? wqar_launch_grab( $src, $name ) : 0; }
	if ( ! preg_match( '#^data:image/(png|jpe?g|gif|webp);base64,(.+)$#is', $src, $x ) ) { return 0; }
	$bin = base64_decode( $x[2], true );
	if ( ! $bin ) { return 0; }
	$local = function () use ( $bin ) { return array( 'headers' => array(), 'body' => $bin, 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null ); };
	add_filter( 'pre_http_request', $local, 99 );
	$id = wqar_launch_grab( 'https://' . WQAR_STORE_HOST . '/inline/' . md5( $bin ), $name ); /* لا يخرج طلب: المرشّح أعلاه يعطيه الصورة، ويبقى فحصها في مكان واحد */
	remove_filter( 'pre_http_request', $local, 99 );
	return $id;
}

/** قيمة قادمة من المتجر كما نحفظها هنا. */
function wqar_store_clean( $f, $v ) {
	if ( $f === 'hide' || $f === 'off' ) { return $v === true ? '1' : ''; }
	if ( ! is_string( $v ) ) { return ''; }
	if ( $f === 'url' ) { $u = esc_url_raw( trim( $v ), array( 'https' ) ); return wp_parse_url( $u, PHP_URL_HOST ) ? $u : ''; }
	if ( $f === 'img' ) { return preg_match( '#^(https?://|data:image/(png|jpe?g|gif|webp);base64,)#i', $v ) ? $v : ''; }
	return mb_substr( sanitize_text_field( $v ), 0, $f === 'name' ? 60 : ( $f === 'tab' ? 80 : 400 ) );
}
function wqar_store_put( $kind, &$it, $f, $v ) {
	$game = $kind === 'games';
	if ( $f === 'name' ) { $it['name'] = $v; }
	if ( $f === 'url' ) { $it['url'] = $v; }
	if ( $f === 'tab' && $game ) { $it['desc'] = $v; }
	if ( $f === 'hide' ) { $it['hide'] = $v === '1'; }
	if ( $f === 'off' ) { $it['nostore'] = $v === '1'; }
	if ( $f === 'img' ) { $it[ $game ? 'img' : 'icon' ] = $v; }
	if ( $f === 'desc' ) {
		$it['about'] = $v;
		if ( ! $game ) { $short = mb_strlen( $v ) > 80 ? wqar_launch_clip( $v, 80 ) : $v; $it['desc'] = $short; $it['about'] = $short === $v ? '' : $v; }
	}
}

/**
 * ما سيتغير هنا بعد رد المتجر، بلا كتابة. $got = null: جولة أولى تجمع الصور والصفحات المطلوبة.
 * القاعدة: ما عدّلناه ولم يره المتجر بعد يبقى، وما عداه نأخذ فيه بما في المتجر إن تغيّر هناك.
 */
function wqar_store_plan( $R, $m, $got ) {
	$out  = array( 'stop' => '', 'save' => array(), 'imgs' => array(), 'pages' => array(), 'again' => false );
	$seen = explode( ':', $R['seen'] );
	$seen = $seen[0] === $m['id'] && isset( $seen[1] ) ? (int) $seen[1] : -1;
	$skip = array();
	foreach ( isset( $R['skip'] ) && is_array( $R['skip'] ) ? $R['skip'] : array() as $x ) { if ( isset( $x['k'], $x['id'], $x['f'] ) && is_string( $x['id'] ) && is_string( $x['f'] ) ) { $skip[ $x['k'] . ':' . $x['id'] . ':' . $x['f'] ] = 1; } }
	$pub  = array();
	$known = array();
	$ndel = 0; $nadd = 0;
	foreach ( wqar_store_kinds() as $kind ) {
		$items = wqar_launch_items( $kind, true );
		$orig  = $items;
		$rec   = isset( $m['items'][ $kind ] ) ? $m['items'][ $kind ] : array();
		$ids   = array_merge( array_column( $R['items'][ $kind ], 'id' ), array_column( $R['hidden'][ $kind ], 'id' ) );
		if ( ! $m['done'] && ! $m['approve'] ) {
			$n = count( array_filter( $items, function ( $it ) { return ! wqar_store_self( $it['url'] ); } ) );
			$t = wqar_launch_kinds()[ $kind ]['title'];
			if ( ! $ids && $n ) { $out['stop'] = 'قائمة «' . $t . '» في المتجر فارغة'; }
			if ( $ids && ! $n ) { $out['stop'] = 'قائمة «' . $t . '» في وقار فارغة'; }
		}
		/* حذف صريح من المتجر */
		foreach ( $R['del'] as $d ) {
			if ( ! is_string( $d ) || strpos( $d, $kind . ':' ) !== 0 ) { continue; }
			$id = substr( $d, strlen( $kind ) + 1 );
			$at = array_search( $id, array_column( $items, 'id' ), true );
			if ( $at === false || wqar_store_self( $items[ $at ]['url'] ) ) { continue; }
			$m['del'][ $id ] = array( 'k' => $kind, 'h' => wqar_store_hash( $kind, $items[ $at ]['url'] ), 'a' => wqar_store_ms(), 'r' => 0 );
			array_splice( $items, $at, 1 );
			unset( $rec[ $id ] );
			$ndel++;
		}
		$own = function ( $id ) use ( &$items ) { return array_search( $id, array_column( $items, 'id' ), true ); };
		$add = array();
		foreach ( array( 'items', 'hidden' ) as $g ) {
			foreach ( $R[ $g ][ $kind ] as $s ) {
				$id = $s['id'];
				if ( empty( $s['off'] ) ) { $known[] = $kind . ':' . $id; }
				if ( $g === 'items' ) {
					$url = wqar_store_clean( 'url', isset( $s['url'] ) ? $s['url'] : '' );
					if ( $url === '' || wqar_store_self( $url ) ) { continue; }
					$h     = wqar_store_hash( $kind, $url );
					$pub[] = $h;
				}
				if ( isset( $m['gone'][ $id ] ) || isset( $m['del'][ $id ] ) ) { continue; } /* حُذف من هنا باختيار صاحبه */
				$at = $own( $id );
				if ( $at === false ) {
					if ( $g !== 'items' ) { continue; }
					foreach ( array( 'gone', 'del' ) as $l ) { foreach ( $m[ $l ] as $d ) { if ( $d['k'] === $kind && $d['h'] === $h && ( empty( $s['added'] ) || $s['added'] * 1000 < $d['a'] ) ) { continue 3; } } }
					$twin = false;
					foreach ( $items as $it ) { if ( wqar_store_slug( $it['url'] ) === wqar_store_slug( $url ) ) { $twin = true; if ( ! in_array( $h, $m['pub'], true ) ) { $out['again'] = true; } } }
					$name = wqar_store_clean( 'name', isset( $s['name'] ) ? $s['name'] : '' );
					if ( $twin || $name === '' ) { continue; } /* الرابط نفسه عندنا بمعرّف آخر: يربطهما المتجر في المرة التالية */
					$nadd++;
					$out['pages'][ $url ] = $kind;
					if ( $got === null ) { $img = wqar_store_clean( 'img', isset( $s['img'] ) ? $s['img'] : '' ); if ( $img !== '' ) { $out['imgs'][ $img ] = $name; } continue; }
					if ( ! isset( $got['page'][ $url ] ) ) { $out['again'] = true; continue; } /* الباقي في المرة التالية */
					$p  = $got['page'][ $url ];
					$it = array( 'id' => $id, 'name' => $name, 'url' => $url, 'desc' => '', 'about' => '', 'img' => '', 'icon' => '', 'shot' => '', 'color' => $kind === 'apps' && ! empty( $p['color'] ) ? $p['color'] : '', 'ext' => $kind === 'games' && ( ! $p || ! empty( $p['ext'] ) ), 'hide' => false, 'nostore' => false, 'pf' => '', 'added' => ! empty( $s['added'] ) && is_numeric( $s['added'] ) ? (int) min( time(), $s['added'] ) : 0 );
					array_unshift( $items, $it );
					$at         = 0;
					$rec[ $id ] = array();
					$add[ $id ] = 1;
				}
				$it     = $items[ $at ];
				$r      = isset( $rec[ $id ] ) ? $rec[ $id ] : array();
				$listed = ! $it['hide'] && ! $it['nostore'];
				$v      = wqar_store_view( $kind, $it );
				foreach ( $g === 'items' ? array( 'name', 'desc', 'tab', 'url', 'img', 'hide', 'off' ) : array( 'hide', 'off' ) as $f ) {
					if ( $f === 'tab' && $kind !== 'games' ) { continue; }
					$raw = $f === 'hide' || $f === 'off' ? ( $g === 'hidden' && ! empty( $s[ $f ] ) ) : ( isset( $s[ $f ] ) ? $s[ $f ] : '' );
					$new = wqar_store_clean( $f, $raw );
					$sh  = md5( $new );
					$x   = isset( $r[ $f ] ) ? $r[ $f ] : array();
					$pend = ! empty( $x['a'] );
					if ( $pend && ( $x['r'] > $seen || ( ! $listed && $f !== 'hide' && $f !== 'off' ) ) ) { continue; } /* لم يره المتجر بعد */
					$first = ! isset( $x['s'] );
					$same  = $f === 'url' ? wqar_store_key( $new ) === wqar_store_key( $v[ $f ] ) : ( $f === 'img' ? $new === wqar_launch_src( $kind === 'games' ? $it['img'] : $it['icon'], 'large' ) : $new === $v[ $f ] );
					$keep  = $same || ( $pend ? isset( $skip[ $kind . ':' . $id . ':' . $f ] ) : ! $first && $x['s'] === $sh );
					if ( $first && ! $pend && empty( $add[ $id ] ) && in_array( $f, array( 'img', 'hide', 'off' ), true ) ) { $keep = true; } /* أول ربط: لكلٍّ صورته، وما أُخفي قبل الربط يبقى كما هو */
					if ( in_array( $f, array( 'name', 'url', 'img' ), true ) && $new === '' ) { $keep = true; }
					if ( $f === 'url' && ! $keep ) { foreach ( $items as $y ) { if ( $y['id'] !== $id && wqar_store_key( $y['url'] ) === wqar_store_key( $new ) ) { $keep = true; } } }
					if ( ! $keep && $f === 'img' ) {
						$name = $it['name'] !== '' ? $it['name'] : $v['name'];
						if ( $got === null ) { $out['imgs'][ $new ] = $name; continue; }
						if ( empty( $got['img'][ $new ] ) ) { /* تعذر التنزيل: نعيد المحاولة خمس مرات ثم نترك الصورة الحالية */
							$x['n'] = isset( $x['n'] ) ? $x['n'] + 1 : 1;
							if ( $x['n'] < 5 ) { $r[ $f ] = $x + array( 's' => '' ); continue; }
						} else {
							wqar_store_put( $kind, $it, $f, (int) $got['img'][ $new ] );
						}
					} elseif ( ! $keep ) {
						wqar_store_put( $kind, $it, $f, $new );
					}
					unset( $x['a'], $x['r'], $x['n'] );
					$x['s'] = $sh;
					if ( isset( $s['t'][ $f ] ) && is_numeric( $s['t'][ $f ] ) ) { $x['t'] = $s['t'][ $f ]; }
					$r[ $f ] = $x;
				}
				foreach ( wqar_store_view( $kind, $it ) as $f => $n ) { if ( empty( $r[ $f ]['a'] ) ) { $r[ $f ]['l'] = md5( $n ); } }
				$items[ $at ] = $it;
				$rec[ $id ]   = $r;
			}
		}
		$m['items'][ $kind ] = $rec;
		if ( $items !== $orig ) { $out['save'][ $kind ] = $items; $m['real'][ $kind ] = true; }
	}
	foreach ( $m['del'] as $id => $d ) { if ( ! empty( $d['r'] ) && $d['r'] <= $seen ) { $m['del'][ $id ]['r'] = 0; } }
	if ( ! $m['done'] && ! $m['approve'] && $out['stop'] === '' ) {
		if ( $ndel > 3 ) { $out['stop'] = 'سيُحذف ' . $ndel . ' من وقار'; }
		if ( $nadd > 3 ) { $out['stop'] = 'سيُضاف ' . $nadd . ' إلى وقار'; }
	}
	$m['pub'] = array_values( array_unique( $pub ) );
	$m['ids'] = $known;
	if ( ! $m['done'] ) { $m['done'] = time(); }
	$m['approve'] = 0;
	$out['mem']   = $m;
	return $out;
}

/* ---------- النسخة المحفوظة قبل أول ربط ---------- */
function wqar_store_backup() {
	if ( get_option( 'wqar_store_backup', null ) !== null ) { return; }
	$b = array( 'at' => time(), 'types' => array_values( array_unique( array_filter( array_column( wqar_launch_items( 'games', true ), 'desc' ), 'strlen' ) ) ) );
	foreach ( array( 'games', 'apps', 'games_pick' ) as $k ) { $b[ $k ] = get_option( 'wqar_' . $k, null ); }
	add_option( 'wqar_store_backup', $b, '', 'no' );
}
function wqar_store_restore() {
	$b = get_option( 'wqar_store_backup', null );
	if ( ! is_array( $b ) ) { return false; }
	update_option( 'wqar_store_on', 0, true ); /* قبل الإرجاع: لا يصل إلى المتجر، ولا يعيد المتجر ما أُرجع */
	$GLOBALS['wqar_store_mute'] = true;
	foreach ( array( 'games', 'apps', 'games_pick' ) as $k ) { if ( is_array( isset( $b[ $k ] ) ? $b[ $k ] : null ) ) { update_option( 'wqar_' . $k, $b[ $k ], true ); } else { delete_option( 'wqar_' . $k ); } }
	unset( $GLOBALS['wqar_store_mute'] );
	delete_option( 'wqar_store_link' );
	delete_option( 'wqar_store_state' );
	do_action( 'litespeed_purge_all' );
	return true;
}

/* ---------- اللوحة ---------- */
function wqar_store_says() {
	$s    = wqar_store_state();
	$last = $s['ok'] ? 'آخر مزامنة ناجحة: ' . wp_date( 'j F، H:i', $s['ok'] ) . '.' : 'لم تتم أي مزامنة بعد.';
	if ( ! wqar_store_on() ) { return array( 'off', 'الربط متوقف. كل موقع يعمل وحده، ولا ينتقل شيء بينهما.' ); }
	$fix = array(
		'conf'      => 'المتجر لا يستطيع حفظ أي تعديل: المفتاح غير موجود في Vercel. أضف GITHUB_TOKEN وGITHUB_REPO في إعدادات مشروع المتجر ثم اضغط Redeploy.',
		'token'     => 'المتجر لا يستطيع حفظ أي تعديل: مفتاح GitHub انتهت مدته أو غير صحيح. أنشئ مفتاحًا جديدًا في GitHub، وضعه في Vercel مكان GITHUB_TOKEN، ثم اضغط Redeploy.',
		'perm'      => 'المتجر لا يستطيع حفظ أي تعديل: مفتاح GitHub بلا صلاحية التعديل. أعطه صلاحية Contents: Read and write لمستودع المتجر.',
		'limit'     => 'GitHub أوقف الطلبات مؤقتًا. ستُعاد المحاولة وحدها.',
		'store-old' => 'المتجر لم يُحدَّث بعد إلى النسخة التي فيها الربط. لا يلزمك شيء هنا.',
		'store-off' => 'الربط موقوف من جهة المتجر (WQAR_LINK في Vercel).',
		'net'       => 'تعذر الوصول إلى المتجر. ستُعاد المحاولة وحدها كل ساعة.',
		'wqar'      => 'المتجر لم يستطع قراءة قائمة وقار. ستُعاد المحاولة وحدها. إن طال ذلك فقد تكون حماية الموقع تمنعه.',
		'file'      => 'ملف المتجر غير صالح، فلم يتغير شيء. راجع آخر تعديل عليه في GitHub.',
	);
	if ( $s['why'] === '' ) { return array( $s['ok'] ? 'ok' : 'wait', $s['ok'] ? $last : 'الربط يعمل، وستبدأ أول مزامنة خلال دقائق.' ); }
	if ( $s['why'] === 'review' ) { return array( 'review', 'توقف الربط قبل أن يغيّر شيئًا لأنه وجد أمرًا غير متوقع: ' . $s['text'] . '. راجع القائمتين، فإن كان هذا ما تريده فاضغط «راجعت، أكمل الربط».' ); }
	if ( $s['why'] === 'invalid' ) { return array( 'bad', 'لم يُحفظ في المتجر: ' . $s['text'] . '. ' . $last ); }
	return array( 'bad', ( isset( $fix[ $s['why'] ] ) ? $fix[ $s['why'] ] : 'لم تكتمل المزامنة، ولم يتغير شيء. ستُعاد المحاولة وحدها.' ) . ' الموقع يعمل كالمعتاد، وتعديلاتك محفوظة وستصل بعد الإصلاح. ' . $last );
}
function wqar_store_button( $kind, $do, $label, $class = '', $ask = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 0 0 8px"><input type="hidden" name="action" value="wqar_store"><input type="hidden" name="kind" value="' . esc_attr( $kind ) . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
	wp_nonce_field( 'wqar_store', '_wpnonce', false );
	echo '<button type="submit" class="wqp-btn ' . esc_attr( $class ) . '"' . ( $ask !== '' ? ' data-wqp-confirm="' . esc_attr( $ask ) . '"' : '' ) . '>' . esc_html( $label ) . '</button></form>';
}
function wqar_store_card( $kind ) {
	$on   = wqar_store_on();
	$say  = wqar_store_says();
	$s    = wqar_store_state();
	$icon = array( 'ok' => 'yes-alt', 'bad' => 'warning', 'review' => 'warning', 'off' => 'controls-pause', 'wait' => 'clock' )[ $say[0] ];
	echo '<section class="wqp-card" id="store-link"><header class="wqp-card__head"><h2>الربط مع المتجر: ' . ( $on ? 'يعمل' : 'متوقف' ) . '</h2><p>ما تضيفه أو تعدّله أو تخفيه في وقار أو في لوحة المتجر يصل إلى الآخر. إن عُدّل الشيء نفسه في الموقعين فالأحدث يغلب. والترتيب مستقل في كل موقع.</p></header>';
	echo '<p class="wqp-note" role="status"' . ( $say[0] === 'bad' || $say[0] === 'review' ? ' style="border-inline-start:4px solid #b32d2e"' : '' ) . '><span class="dashicons dashicons-' . esc_attr( $icon ) . '"></span> ' . esc_html( $say[1] ) . '</p>';
	if ( $on && $s['skip'] ) { echo '<p class="wqp-note">لا يظهر في المتجر لأن رابطه يطابق رابط عنصر آخر فيه: ' . esc_html( implode( '، ', $s['skip'] ) ) . '.</p>'; }
	if ( $on ) { wqar_store_button( $kind, 'now', 'زامن الآن', $say[0] === 'review' ? '' : 'wqp-btn--primary' ); }
	if ( current_user_can( 'manage_options' ) ) {
		if ( $on && $say[0] === 'review' ) { wqar_store_button( $kind, 'approve', 'راجعت، أكمل الربط', 'wqp-btn--primary' ); }
		wqar_store_button( $kind, $on ? 'off' : 'on', $on ? 'أوقف الربط' : 'شغّل الربط', $on ? '' : 'wqp-btn--primary', $on ? 'يبقى كل موقع كما هو الآن، ولا ينتقل شيء بينهما حتى تشغّله. أكمل؟' : '' );
		$b = get_option( 'wqar_store_backup', null );
		if ( is_array( $b ) ) {
			echo '<p style="margin-top:14px"><small>نسخة محفوظة من قائمتي الألعاب والتطبيقات قبل أول ربط (' . esc_html( wp_date( 'j F، H:i', (int) $b['at'] ) ) . ').</small></p>';
			wqar_store_button( $kind, 'restore', 'أرجع القائمتين كما كانتا قبل الربط', 'wqp-btn--danger', 'ترجع قائمتا الألعاب والتطبيقات في وقار كما كانتا قبل الربط، وتضيع تعديلاتك عليهما بعده، ويتوقف الربط. المتجر لا يتغير. أكمل؟' );
		}
	}
	echo '</section>';
}
add_action( 'admin_post_wqar_store', function () {
	check_admin_referer( 'wqar_store' );
	if ( ! current_user_can( WQP_LAUNCH_CAP ) ) { wp_die( 'غير مصرّح', '', array( 'response' => 403 ) ); }
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$kind = isset( $_POST['kind'] ) && $_POST['kind'] === 'apps' ? 'apps' : 'games';
	if ( $do !== 'now' && ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح', '', array( 'response' => 403 ) ); }
	$msg = array( 'error', 'طلب غير معروف.' );
	if ( $do === 'off' ) { update_option( 'wqar_store_on', 0, true ); $msg = array( 'ok', 'توقف الربط مع المتجر.' ); }
	if ( $do === 'restore' ) { $msg = wqar_store_restore() ? array( 'ok', 'رجعت القائمتان كما كانتا قبل الربط، وتوقف الربط.' ) : array( 'error', 'لا توجد نسخة محفوظة.' ); }
	if ( $do === 'on' ) { update_option( 'wqar_store_on', 1, true ); }
	if ( $do === 'approve' ) { $m = wqar_store_mem(); $m['approve'] = 1; $m['rev']++; wqar_store_keep( $m ); }
	if ( in_array( $do, array( 'on', 'approve', 'now' ), true ) ) { $msg = array( wqar_store_sync() ? 'ok' : 'error', wqar_store_says()[1] ); }
	wqp_flash( $msg );
	wp_safe_redirect( wqp_url( $kind ) . '#store-link' );
	exit;
} );

/** خانات التعديل المضافة: وصف اللعبة، و«لا يظهر في المتجر». */
function wqar_store_inputs( $kind, $it ) {
	if ( wqar_store_self( $it['url'] ) ) { return; }
	if ( $kind === 'games' ) { echo '<div class="wqp-field"><label for="wqp-l-about">وصف اللعبة</label><textarea id="wqp-l-about" name="about" rows="3" maxlength="400">' . esc_textarea( $it['about'] ) . '</textarea><small>يظهر في المتجر، ويُعدّل من هنا أو من لوحته.</small></div>'; }
	elseif ( $it['about'] !== '' ) { echo '<div class="wqp-field"><small>الوصف في المتجر أطول من 80 حرفًا، وهذا مختصره: «' . esc_html( $it['about'] ) . '». إن غيّرت الوصف القصير حلّ محله في المتجر.</small></div>'; }
	echo '<div class="wqp-field"><label class="wqp-lchk"><input type="hidden" name="nostore_on" value="1"><input type="checkbox" name="nostore" value="1"' . checked( $it['nostore'], true, false ) . '> لا يظهر في المتجر</label><small>يبقى في وقار وحده. وإن أزلت العلامة رجع إلى المتجر ببياناته.</small></div>';
}
function wqar_store_read_inputs( $kind, $it, $old ) {
	// phpcs:disable WordPress.Security.NonceVerification -- فُحص في wqp_launch
	if ( $kind === 'games' && isset( $_POST['about'] ) ) { $it['about'] = mb_substr( sanitize_text_field( wp_unslash( $_POST['about'] ) ), 0, 400 ); }
	if ( $kind === 'apps' && $it['desc'] !== $old['desc'] ) { $it['about'] = ''; }
	if ( isset( $_POST['nostore_on'] ) ) { $it['nostore'] = isset( $_POST['nostore'] ); }
	// phpcs:enable
	return $it;
}

/** سؤال الحذف: يظهر لما هو في الموقعين. يعيد true إن عُرض. */
function wqar_store_ask( $kind, $items ) {
	$id = isset( $_GET['del'] ) ? sanitize_key( wp_unslash( $_GET['del'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- عرض فقط
	$at = $id !== '' ? array_search( $id, array_column( $items, 'id' ), true ) : false;
	if ( $at === false ) { return false; }
	$it   = $items[ $at ];
	$name = wqar_launch_name( $it ) !== '' ? wqar_launch_name( $it ) : $it['url'];
	echo '<section class="wqp-card"><header class="wqp-card__head"><h2>حذف ' . ( $kind === 'games' ? 'اللعبة' : 'التطبيق' ) . ' من المتجر أيضًا؟</h2><p>«' . esc_html( $name ) . '» في وقار وفي المتجر.</p></header><div style="display:flex;flex-wrap:wrap;gap:10px">';
	foreach ( array( 'both' => array( 'من الاثنين', ' wqp-btn--danger' ), 'here' => array( 'من وقار فقط', '' ) ) as $scope => $b ) {
		wqp_launch_form( $kind, 'del', $id );
		echo '<input type="hidden" name="scope" value="' . esc_attr( $scope ) . '"><button type="submit" class="wqp-btn' . esc_attr( $b[1] ) . '">' . esc_html( $b[0] ) . '</button></form>';
	}
	echo '<a class="wqp-btn wqp-btn--ghost" href="' . esc_url( wqp_url( $kind ) ) . '">إلغاء</a></div></section>';
	return true;
}
function wqar_store_del_button( $kind, $it, $name ) {
	if ( ! wqar_store_has( $kind, $it ) || wqar_store_self( $it['url'] ) ) { wqp_launch_btn( $kind, 'del', $it['id'], 'trash', 'حذف', false, 'حذف «' . $name . '» من القائمة؟' ); return; }
	echo '<a class="wqp-btn wqp-lbtn" title="حذف" aria-label="حذف" href="' . esc_url( wqp_url( $kind, array( 'del' => $it['id'] ) ) ) . '"><span class="dashicons dashicons-trash"></span></a>';
}

<?php
if (!defined('ABSPATH')) exit;

/* ===== أيقونات SVG مضمّنة ===== */
function wqar_icon($name) {
	$p = [
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
		'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
		'pages'    => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
		'layers'   => '<path d="M12 3 2 8l10 5 10-5z"/><path d="m2 13 10 5 10-5M2 17.5l10 5 10-5"/>',
		'book'     => '<path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v17H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M4 21.5A2.5 2.5 0 0 0 6.5 24H20"/>',
		'image'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5L5 20"/>',
		'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
		'external' => '<path d="M14 3h7v7M21 3l-9 9M19 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'minus'    => '<path d="M5 12h14"/>',
		'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
		'share'    => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>',
		'about'    => '<path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 10h7M8.5 13.5h4.5"/>',
		'source'   => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
	];
	if (!isset($p[$name])) return '';
	return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p[$name] . '</svg>';
}

/* نوع المعاينة: image = صورة، pdf = إطار (PDF أو Drive)، فارغ = لا معاينة */
function wqar_preview_kind($url) {
	$url = trim((string) $url);
	if ($url === '') return '';
	$path = wp_parse_url($url, PHP_URL_PATH);
	$ext  = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
	if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'], true)) return 'image';
	if ($ext === 'pdf' || wqar_drive_id($url) !== '') return 'pdf';
	return '';
}

/* أزرار عنصر واحد (كتاب أو غلاف): أيقونة تحميل ثم أيقونة معاينة، بحجم واحد وترتيب ثابت */
function wqar_item_actions($url, $label, $title, $group) {
	$kind = wqar_preview_kind($url);
	$out  = '<a class="ico-btn ico-btn--dl" href="' . esc_url(wqar_dl_url($url)) . '" download data-track="download" data-item="' . esc_attr($title . ' — ' . $label) . '"'
		. ' aria-label="تحميل ' . esc_attr($label) . '" title="تحميل ' . esc_attr($label) . '">' . wqar_icon('download') . '</a>';
	if ($kind !== '') {
		$src  = $kind === 'image' ? $url : wqar_embed_url($url);
		$out .= '<button type="button" class="ico-btn ico-btn--eye" data-preview="' . esc_url($src) . '" data-kind="' . esc_attr($kind) . '"'
			. ' data-title="' . esc_attr($title) . '" data-label="' . esc_attr($label) . '" data-group="' . esc_attr($group) . '"'
			. ' data-download="' . esc_url(wqar_dl_url($url)) . '" data-open="' . esc_url($url) . '" data-track="preview" data-item="' . esc_attr($title . ' — ' . $label) . '"'
			. ' aria-label="معاينة ' . esc_attr($label) . '" title="معاينة ' . esc_attr($label) . '">' . wqar_icon('eye') . '</button>';
	} else {
		/* مكان فارغ بنفس الحجم ليبقى التناسق بين الصفوف */
		$out .= '<span class="ico-btn ico-btn--none" aria-hidden="true"></span>';
	}
	return $out;
}

/* ===== عدّاد المشاهدات ===== */
add_action('template_redirect', function () {
	if (!is_singular(array_merge(['post'], wqar_book_types(), wqar_media_post_types())) || is_preview()) return;
	if (is_user_logged_in() && current_user_can('edit_posts')) return; /* لا تُحسب مشاهدات المحررين */
	$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|headless/i', $ua)) return;
	$id = (int) get_queried_object_id();
	if (!$id) return;
	/* مشاهدة واحدة لكل متصفح كل 30 دقيقة: إعادة تحميل الصفحة لا تضخّم العدد ولا تكتب في قاعدة البيانات */
	$ck = 'wqar_v_' . $id;
	if (!empty($_COOKIE[$ck])) return;
	if (!headers_sent()) setcookie($ck, '1', time() + 30 * MINUTE_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true);
	wqar_bump_views($id);
});

/* زيادة ذرّية بطلب SQL واحد: القراءة ثم الكتابة تضيّع مشاهدات حين يزور شخصان الصفحة في اللحظة نفسها */
function wqar_bump_views($id) {
	global $wpdb;
	$n = $wpdb->query($wpdb->prepare(
		"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = '_wqar_views'",
		$id
	));
	if (!$n) add_post_meta($id, '_wqar_views', 1, true) || update_post_meta($id, '_wqar_views', (int) get_post_meta($id, '_wqar_views', true) + 1);
	wp_cache_delete($id, 'post_meta');
}

/* ===== إعجابات المرئي والصوتي ===== */
function wqar_likes($id) {
	return max(0, (int) get_post_meta($id, '_wqar_likes', true));
}

/* نطاقات Cloudflare المنشورة (cloudflare.com/ips). قابلة للتعديل بالفلتر wqar_cloudflare_ranges */
function wqar_cloudflare_ranges() {
	return (array) apply_filters('wqar_cloudflare_ranges', [
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	]);
}

/* هل العنوان ضمن نطاق CIDR؟ (IPv4 وIPv6) */
function wqar_ip_in_range($ip, $cidr) {
	$parts = explode('/', (string) $cidr, 2);
	$net   = @inet_pton($parts[0]);
	$addr  = @inet_pton((string) $ip);
	if ($net === false || $addr === false || strlen($net) !== strlen($addr)) return false;
	$bits = isset($parts[1]) ? (int) $parts[1] : strlen($net) * 8;
	$full = intdiv($bits, 8);
	if ($full > 0 && substr($addr, 0, $full) !== substr($net, 0, $full)) return false;
	$rest = $bits % 8;
	if ($rest === 0) return true;
	$mask = (0xFF << (8 - $rest)) & 0xFF;
	return (ord($addr[$full]) & $mask) === (ord($net[$full]) & $mask);
}

/* عنوان الزائر: خلف Cloudflare يكون REMOTE_ADDR عنوان الوسيط فيشترك الجميع فيه، فنأخذ ترويسة CF-Connecting-IP،
   لكن فقط إن جاء الطلب فعلًا من خوادم Cloudflare؛ وإلا فالترويسة يكتبها الزائر نفسه ويمكن تزويرها.
   قابل للتعديل بالفلتر wqar_client_ip (مثلًا خلف وسيط آخر موثوق). */
function wqar_client_ip() {
	$remote = isset($_SERVER['REMOTE_ADDR']) ? (string) wp_unslash($_SERVER['REMOTE_ADDR']) : '';
	$ip     = filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '';
	$cf     = isset($_SERVER['HTTP_CF_CONNECTING_IP']) ? trim((string) wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP'])) : '';
	if ($ip !== '' && $cf !== '' && filter_var($cf, FILTER_VALIDATE_IP)) {
		foreach (wqar_cloudflare_ranges() as $range) {
			if (wqar_ip_in_range($ip, $range)) { $ip = $cf; break; }
		}
	}
	/* IPv6: الجهاز الواحد يملك مدى /64 كاملًا، فالحد على المدى لا على العنوان */
	if (strpos($ip, ':') !== false && ($wqar_b = @inet_pton($ip)) !== false && strlen($wqar_b) === 16 && substr($wqar_b, 0, 12) !== str_repeat("\0", 10) . "\xff\xff") $ip = (string) inet_ntop(substr($wqar_b, 0, 8) . str_repeat("\0", 8));
	return (string) apply_filters('wqar_client_ip', $ip);
}

/* الإعجاب مرة واحدة لكل زائر (IP + المتصفح) لمدة 30 يومًا؛ وإلغاء الإعجاب لا يُنقص إلا إن كان مسجّلًا فعلًا */
function wqar_ajax_like() {
	$id = isset($_POST['id']) ? absint($_POST['id']) : 0;
	if (!$id || get_post_status($id) !== 'publish' || !in_array(get_post_type($id), wqar_media_post_types(), true)) wp_send_json_error(null, 400);
	$ua   = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	$tk   = 'wqar_liked_' . $id . '_' . md5(wqar_client_ip() . '|' . $ua);
	$want = !empty($_POST['like']) && $_POST['like'] === '1';
	$has  = (bool) get_transient($tk);
	$n    = wqar_likes($id);
	/* حدّ لكل عنوان IP: يمنع تضخيم الإعجابات بتغيير اسم المتصفح وملء قاعدة البيانات بسجلات مؤقتة */
	if (($want && !$has) || (!$want && $has)) {
		$rk = 'wqar_lr_' . md5(wqar_client_ip());
		$rc = (int) get_transient($rk);
		if ($rc >= 20) wp_send_json_error(null, 429);
		set_transient($rk, $rc + 1, HOUR_IN_SECONDS);
	}
	if ($want && !$has) { $n++; set_transient($tk, 1, 30 * DAY_IN_SECONDS); }
	elseif (!$want && $has) { $n = max(0, $n - 1); delete_transient($tk); }
	else wp_send_json_success(['count' => $n]);
	update_post_meta($id, '_wqar_likes', $n);
	wp_send_json_success(['count' => $n]);
}
add_action('wp_ajax_wqar_like', 'wqar_ajax_like');
add_action('wp_ajax_nopriv_wqar_like', 'wqar_ajax_like');

function wqar_views($id) {
	return (int) get_post_meta($id, '_wqar_views', true);
}
/* الأعداد بالأرقام الإنجليزية دائمًا مهما كانت لغة الموقع */
function wqar_num($n) { return number_format((float) $n); }
function wqar_digits($s) {
	return strtr((string) $s, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
}
/* سطر معلومات المرئي: أيقونة المشاهدات وعددها أولًا (يمينًا) ولو كان صفرًا، ثم البقية */
function wqar_views_meta($id, $rest = []) {
	$n = wqar_num(wqar_views($id));
	return '<span class="views" title="' . esc_attr($n . ' مشاهدة') . '">' . wqar_icon('eye') . '<span aria-hidden="true">' . esc_html($n) . '</span><span class="sr-only">' . esc_html($n . ' مشاهدة') . '</span></span>'
		. ($rest ? ' • ' . esc_html(wqar_digits(implode(' • ', $rest))) : '');
}

/* كبسولة المشاهدات على غلاف المرئي: يمينًا، والمدة يسارًا */
function wqar_views_pill($id) { return '<span class="vpill">' . wqar_views_meta($id) . '</span>'; }

/* عمود المشاهدات والمؤلف في قائمة الكتب والكراسات بلوحة التحكم */
foreach (wqar_book_types() as $wqar_t) {
	add_filter('manage_' . $wqar_t . '_posts_columns', function ($cols) {
		$cols['wqar_author'] = 'المؤلف';
		$cols['wqar_views']  = 'المشاهدات';
		return $cols;
	});
	add_action('manage_' . $wqar_t . '_posts_custom_column', function ($col, $id) {
		if ($col === 'wqar_views')  echo esc_html(wqar_num(wqar_views($id)));
		if ($col === 'wqar_author') echo esc_html((string) get_post_meta($id, '_wqar_author', true));
	}, 10, 2);
}

<?php
if (!defined('ABSPATH')) exit;

/* ===== الألعاب والتطبيقات في الرئيسية =====
   خياران: wqar_games وwqar_apps. تُدار من اللوحة (inc/panel-launch.php)، وتُعرض في parts/home-new.php.
   العنصر: id، name، url، desc (وصف التطبيق أو نوع اللعبة)، img (صورة اللعبة)، icon، shot (شاشة التطبيق)، color، ext (صفحة مستقلة)، hide، nowin (لا يظهر في نافذة التطبيق المثبّت)، pf (منصة من منصات الموقع)، added (وقت الإضافة لشارة «جديد»، و0 لما كان قبلها).
   اللعبة المختارة: خيار wqar_games_pick (انظر wqar_launch_top).
   الصورة: رقم مرفق في مكتبة الوسائط، أو «seed:اسم» لصورة مرفقة بالقالب. */

function wqar_launch_kinds() {
	return [
		'games' => ['title' => 'ألعاب الصغار', 'one' => 'لعبة', 'add' => 'أضف لعبة', 'icon' => 'games'],
		'apps'  => ['title' => 'التطبيقات', 'one' => 'تطبيق', 'add' => 'أضف تطبيقًا', 'icon' => 'smartphone'],
	];
}

/* القائمة الأولى: تظهر قبل أول تعديل من اللوحة، ولا تُحفظ إلا معه */
function wqar_launch_seed($kind) {
	$out = [];
	if ($kind === 'apps') {
		foreach ([
			['nazm', 'نظم', 'https://nazm.wqargroup.com/', 'مهامك ومواعيدك ومصروفاتك', '#0f6e63', 'nazm', ''],
			['kids', '', 'https://kids.wqargroup.com/', 'ترفيه آمن للأطفال', '#0b6f9c', 'i-kids', 'kids'],
			['edu', '', 'https://edu.wqargroup.com/', 'لتيسير العلوم الشرعية', '#14506a', 'i-edu', 'edu'],
			['radio', '', 'https://radio.wqargroup.com/', 'صوتيات نقية في كل وقت', '#1d2b31', 'i-radio', 'anasheed'],
		] as $a) {
			$out[] = ['id' => $a[0], 'name' => $a[1], 'url' => $a[2], 'desc' => $a[3], 'color' => $a[4], 'icon' => 'seed:' . $a[5], 'shot' => 'seed:s-' . $a[0], 'pf' => $a[6]];
		}
		$out[] = wqar_launch_store();
		return $out;
	}
	foreach ([
		['abtalghaba', 'أبطال الغابة', 'تحدي'], ['ahlnabc', 'أهلًا ABC', 'تعليم'], ['atleqbom', 'أطلق بوم', 'تركيز'], ['bsbsqtta', 'نمور النشيط', 'يوميات'],
		['tlwenaty', 'تلويناتي', 'تعليم'], ['a3dady', 'أعدادي اللطيفة', 'تعليم'], ['cleanhouse', 'بيتنا نظيف', 'تعليم'], ['hitmouse', 'اضرب الأشرار', 'تركيز'],
		['remshapes', 'بطاقات الذاكرة', 'تركيز'], ['horoofy', 'أصدقائي الحروف', 'تعليم'], ['fakohat', 'فكوهات', 'تركيز'], ['trkeez', 'فكر واستمتع', 'تركيز'],
	] as $g) {
		$out[] = ['id' => $g[0], 'name' => $g[1], 'url' => 'https://' . $g[0] . '-gm.vercel.app/', 'desc' => $g[2], 'img' => 'seed:' . $g[0], 'ext' => $g[0] === 'fakohat'];
	}
	return $out;
}

/* متجر وقار: أُضيف في 3.4 */
function wqar_launch_store() {
	return ['id' => 'store', 'name' => 'متجر وقار', 'url' => 'https://store.wqargroup.com/', 'desc' => 'تطبيقات وألعاب مجموعة وقار', 'color' => '#0b5a6e', 'icon' => 'seed:i-store', 'shot' => '', 'pf' => ''];
}
/* من عدّل قائمته من اللوحة قبل 3.4 يُضاف المتجر إلى آخرها مرة واحدة، وإن حذفه بعدها لم يعد */
add_action('init', function () {
	if (get_option('wqar_apps_store')) return;
	update_option('wqar_apps_store', 1, true);
	$v = get_option('wqar_apps', null);
	if (!is_array($v)) return;
	foreach ($v as $it) { if (is_array($it) && !empty($it['url']) && wp_parse_url($it['url'], PHP_URL_HOST) === 'store.wqargroup.com') return; }
	$v[] = wqar_launch_store();
	wqar_launch_save('apps', $v);
}, 20);

function wqar_launch_items($kind, $all = false) {
	if (!isset(wqar_launch_kinds()[$kind])) return [];
	$v = get_option('wqar_' . $kind, null);
	if (!is_array($v)) $v = wqar_launch_seed($kind);
	$out = [];
	foreach ($v as $it) {
		if (!is_array($it) || empty($it['id'])) continue;
		$it += ['name' => '', 'url' => '', 'desc' => '', 'img' => '', 'icon' => '', 'shot' => '', 'color' => '', 'ext' => false, 'hide' => false, 'nowin' => false, 'pf' => '', 'added' => 0, 'about' => '', 'nostore' => false]; /* about وصف اللعبة، وnostore لا يظهر في المتجر (inc/store-link.php) */
		if (!$all && ($it['hide'] || $it['url'] === '' || wqar_launch_name($it) === '')) continue;
		$out[] = $it;
	}
	return $kind === 'games' ? wqar_launch_newest($out) : $out;
}

/* الألعاب من الأحدث إلى الأقدم (طلب المالك). ما لا تاريخ له (قبل 3.2) يأتي بعدها بترتيب اللوحة. usort لا يحفظ ترتيب المتساوي قبل PHP 8، فالمفتاح الثاني مكانه */
function wqar_launch_newest($items) {
	$t = array_map(function ($it) { return (int) $it['added']; }, $items);
	$i = array_keys($items);
	array_multisort($t, SORT_DESC, SORT_NUMERIC, $i, SORT_ASC, SORT_NUMERIC);
	return array_map(function ($k) use ($items) { return $items[$k]; }, $i);
}

/* ---------- اللعبة المختارة ----------
   mode: daily تتغير كل يوم (الافتراضي)، star التي عليها النجمة (id)، first أحدث لعبة (أول الترتيب) */
function wqar_games_pick() {
	$v = get_option('wqar_games_pick', null);
	$v = is_array($v) ? $v : [];
	return [
		'mode' => isset($v['mode']) && in_array($v['mode'], ['daily', 'star', 'first'], true) ? $v['mode'] : 'daily',
		'id'   => isset($v['id']) && is_string($v['id']) ? $v['id'] : '',
	];
}

/* رقم اليوم بتوقيت الموقع: يزيد واحدًا كل منتصف ليل */
function wqar_games_day($time = null) {
	return (int) floor(strtotime(wp_date('Y-m-d', $time === null ? time() : (int) $time) . ' 00:00:00 UTC') / DAY_IN_SECONDS);
}

/** معرّف اللعبة المختارة من الألعاب الظاهرة. $time للتجربة بيوم آخر. */
function wqar_games_top_id($items, $time = null) {
	$ids = array_column($items, 'id');
	if (!$ids) return '';
	$p = wqar_games_pick();
	if ($p['mode'] === 'first') return $ids[0];
	if ($p['mode'] === 'star' && in_array($p['id'], $ids, true)) return $p['id'];
	/* الدور بالمعرّف لا بترتيب اللوحة، فلا تتبدل لعبة اليوم عند تقديم لعبة أو تأخيرها */
	sort($ids, SORT_STRING);
	return $ids[wqar_games_day($time) % count($ids)];
}

/** العنصر الذي في أعلى صفحة العرض: اللعبة المختارة، وفي التطبيقات أول الترتيب. القائمة تحته والرئيسية لا تتأثران به (طلب المالك) */
function wqar_launch_top($kind, $items, $time = null) {
	if (!$items) return null;
	if ($kind !== 'games') return $items[0];
	return $items[(int) array_search(wqar_games_top_id($items, $time), array_column($items, 'id'), true)];
}

/* شارة «جديد» (inc/card-controls.php). لا تظهر إلا على ما أُضيف من اللوحة */
function wqar_launch_new($kind, $it) {
	return (int) $it['added'] > 0 && function_exists('wqar_new_badge') ? (string) wqar_new_badge($kind, (int) $it['added'], 'card__badge nh-new') : '';
}

/* الصفحة المحفوظة في ذاكرة الاستضافة تنتهي عند منتصف الليل، فلا تبقى لعبة أمس ولا شارة منتهية */
function wqar_midnight_ttl() {
	$n = new DateTimeImmutable('now', wp_timezone());
	return max(60, $n->modify('tomorrow')->getTimestamp() - $n->getTimestamp());
}
add_action('template_redirect', function () {
	if (is_admin() || is_feed() || is_robots() || is_404()) return;
	do_action('litespeed_control_set_ttl', wqar_midnight_ttl(), 'wqar daily content');
});

/* الاسم الفارغ في تطبيق مرتبط بمنصة يتبع اسم المنصة في اللوحة */
function wqar_launch_name($it) {
	if ($it['name'] !== '') return $it['name'];
	return $it['pf'] !== '' && isset(wqar_platforms()[$it['pf']]) ? (string) wqar_pf($it['pf'], 'name') : '';
}

function wqar_launch_src($v, $size = 'medium_large') {
	if (is_string($v) && preg_match('/^seed:([a-z0-9-]+)$/', $v, $m)) return get_template_directory_uri() . '/assets/launch/' . preg_replace('/^p-/', 'i-', $m[1]) . '.webp'; /* p- أسماء محفوظة قبل 3.2 */
	return (int) $v > 0 ? (string) wp_get_attachment_image_url((int) $v, $size) : '';
}

function wqar_launch_save($kind, $items) {
	update_option('wqar_' . $kind, array_values($items), true);
	do_action('litespeed_purge_all'); /* الرئيسية محفوظة في ذاكرة الاستضافة: تُحدَّث فورًا */
}

/* لون يصلح خلفية لنص أبيض: يُغمَّق الفاتح حتى يُقرأ النص */
function wqar_launch_color($hex) {
	$hex = (string) sanitize_hex_color((string) $hex);
	if ($hex === '') return '#0f6e63';
	$c = array_map('intval', explode(',', wqar_hex_rgb($hex)));
	if (min($c) > 225) return '#0f6e63'; /* أبيض أو قريب منه: لا لون فيه */
	$lum = function ($c) {
		$l = 0;
		foreach ([.2126, .7152, .0722] as $i => $w) { $x = $c[$i] / 255; $l += $w * ($x <= .03928 ? $x / 12.92 : pow(($x + .055) / 1.055, 2.4)); }
		return $l;
	};
	for ($i = 0; $i < 40 && 1.05 / ($lum($c) + .05) < 4.6; $i++) { foreach ($c as $k => $x) $c[$k] = (int) floor($x * .94); }
	return sprintf('#%02x%02x%02x', $c[0], $c[1], $c[2]);
}

/* ---------- صفحتا العرض الكامل: /games/ و/apps/ ----------
   بلا صفحة محفوظة ولا قواعد روابط. إن وُجدت صفحة حقيقية بالاسم نفسه فهي الأولى، ونستعمل الرابط ذا المعامل. */
function wqar_launch_taken($kind) {
	return (bool) get_page_by_path($kind, OBJECT, array_merge(['page', 'post'], wqar_book_types()));
}
function wqar_launch_url($kind) {
	return get_option('permalink_structure') && !wqar_launch_taken($kind) ? home_url(user_trailingslashit('/' . $kind)) : add_query_arg('wqar_launch', $kind, home_url('/'));
}
function wqar_launch_view() {
	$k = isset($GLOBALS['wp_query']) ? (string) get_query_var('wqar_launch') : '';
	return isset(wqar_launch_kinds()[$k]) ? $k : '';
}
add_filter('query_vars', function ($v) { $v[] = 'wqar_launch'; return $v; });
add_action('parse_request', function ($wp) {
	$k = isset($wp->query_vars['wqar_launch']) && is_string($wp->query_vars['wqar_launch']) ? $wp->query_vars['wqar_launch'] : '';
	if ($k === '' && isset(wqar_launch_kinds()[(string) $wp->request]) && !wqar_launch_taken($wp->request)) $k = $wp->request;
	if (!isset(wqar_launch_kinds()[$k])) { unset($wp->query_vars['wqar_launch']); return; }
	$wp->query_vars = ['wqar_launch' => $k, 'posts_per_page' => 1];
});
add_action('wp', function () {
	if (wqar_launch_view() !== '') { $GLOBALS['wp_query']->is_home = false; $GLOBALS['wp_query']->is_posts_page = false; status_header(200); }
});
add_filter('redirect_canonical', function ($to) { return wqar_launch_view() !== '' ? false : $to; });
add_filter('template_include', function ($t) { return wqar_launch_view() !== '' ? get_template_directory() . '/launch-page.php' : $t; });
add_filter('document_title_parts', function ($p) {
	$k = wqar_launch_view();
	return $k !== '' ? ['title' => wqar_hm_on() ? wqar_hm($k) : wqar_nh($k . '_title'), 'site' => get_bloginfo('name')] : $p;
});
add_action('wp_head', function () {
	$k = wqar_launch_view();
	if ($k !== '') echo '<link rel="canonical" href="' . esc_url(wqar_launch_url($k)) . '">' . "\n";
});

/* ---------- جلب المعلومات من الرابط ---------- */

function wqar_launch_http($url, $max) {
	return wp_safe_remote_get($url, ['timeout' => 12, 'redirection' => 4, 'limit_response_size' => $max, 'user-agent' => 'Mozilla/5.0 (compatible; WordPress)']);
}

function wqar_launch_abs($rel, $base) {
	$rel = trim(html_entity_decode((string) $rel, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
	if ($rel === '' || stripos($rel, 'data:') === 0) return '';
	$u = WP_Http::make_absolute_url($rel, $base);
	return preg_match('#^https://#i', $u) ? $u : '';
}

/* هل يسمح الموقع بفتحه داخل صفحة من موقعنا؟ */
function wqar_launch_framable($res, $home) {
	$join = function ($h) use ($res) { $v = wp_remote_retrieve_header($res, $h); return is_array($v) ? implode(',', $v) : (string) $v; };
	$host = strtolower((string) wp_parse_url($home, PHP_URL_HOST));
	$has  = false;
	foreach (explode(',', $join('content-security-policy')) as $policy) {
		if (!preg_match('/frame-ancestors\s+([^;]*)/i', $policy, $m)) continue;
		$has = true;
		$ok  = false;
		foreach (preg_split('/\s+/', strtolower(trim($m[1]))) as $s) {
			if ($s === '*' || $s === 'https:') { $ok = true; break; }
			$h = preg_replace('#^https?://|[:/].*$#', '', preg_replace('#^https?://#', '', $s));
			if ($h === $host || (strpos($h, '*.') === 0 && substr($host, -strlen($h) + 1) === substr($h, 1))) { $ok = true; break; }
		}
		if (!$ok) return false;
	}
	return $has || $join('x-frame-options') === '';
}

function wqar_launch_clip($t, $max) {
	$t = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(html_entity_decode((string) $t, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
	if (mb_strlen($t) <= $max) return $t;
	$c = mb_substr($t, 0, $max);
	$p = mb_strrpos($c, ' ');
	return rtrim($p > $max / 2 ? mb_substr($c, 0, $p) : $c, " ،,:؛-–");
}

/** معلومات الصفحة كما تعلنها هي (وسوم المشاركة وملف التطبيق): [name, desc, img, icon, shot, color, ext] أو WP_Error. الصور هنا روابط. */
function wqar_launch_read($kind, $url) {
	$r = wqar_launch_http($url, 700 * KB_IN_BYTES);
	if (is_wp_error($r)) return new WP_Error('net', 'تعذّر فتح الرابط من الموقع.');
	$code = (int) wp_remote_retrieve_response_code($r);
	if ($code !== 200) return new WP_Error('code', 'الرابط لا يفتح (الرمز ' . $code . ').');
	$html = (string) wp_remote_retrieve_body($r);
	$meta = [];
	$link = [];
	preg_match_all('/<(meta|link)\b[^>]*>/i', $html, $tags, PREG_SET_ORDER);
	foreach ($tags as $t) {
		preg_match_all('/([\w:-]+)\s*=\s*("([^"]*)"|\'([^\']*)\')/u', $t[0], $m, PREG_SET_ORDER);
		$a = [];
		foreach ($m as $x) $a[strtolower($x[1])] = isset($x[4]) ? $x[4] : $x[3];
		if (strtolower($t[1]) === 'meta') {
			$k = strtolower(isset($a['property']) ? $a['property'] : (isset($a['name']) ? $a['name'] : ''));
			if ($k !== '' && isset($a['content']) && !isset($meta[$k])) $meta[$k] = $a['content'];
		} elseif (isset($a['rel'], $a['href'])) {
			foreach (preg_split('/\s+/', strtolower($a['rel'])) as $k) { if (!isset($link[$k])) $link[$k] = $a['href']; }
		}
	}
	$get = function ($k) use ($meta) { return isset($meta[$k]) ? trim($meta[$k]) : ''; };

	$mf  = [];
	$mfu = isset($link['manifest']) ? wqar_launch_abs($link['manifest'], $url) : '';
	if ($mfu !== '') {
		$j  = wqar_launch_http($mfu, 200 * KB_IN_BYTES);
		$mf = is_wp_error($j) ? [] : json_decode(preg_replace('/^\xEF\xBB\xBF/', '', (string) wp_remote_retrieve_body($j)), true);
		if (!is_array($mf)) $mf = [];
	}
	$str = function ($k) use ($mf) { return isset($mf[$k]) && is_string($mf[$k]) ? trim($mf[$k]) : ''; };

	$title = preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m) ? $m[1] : '';
	$head  = preg_split('/\s+[-–—|·]\s+|:\s+/u', trim(html_entity_decode($get('og:title') !== '' ? $get('og:title') : $title, ENT_QUOTES | ENT_HTML5, 'UTF-8')))[0];
	$names = $kind === 'apps' ? [$str('short_name'), $get('og:site_name'), $str('name'), $head] : [$get('og:site_name'), $str('short_name'), $str('name'), $head];
	$name  = '';
	foreach ($names as $n) { $name = wqar_launch_clip($n, 40); if ($name !== '') break; }

	$desc = $str('description') !== '' ? $str('description') : ($get('description') !== '' ? $get('description') : $get('og:description'));
	$desc = html_entity_decode($desc, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	$about = $kind === 'games' ? wqar_launch_clip($desc, 200) : '';
	if ($kind === 'games') {
		$x    = $desc . ' ' . $title . ' ' . $get('og:title');
		$desc = preg_match('/ذاكرة|تركيز|متطابق|صو[ّ]?ب|اضرب|تركيب/u', $x) ? 'تركيز' : (preg_match('/تعل|حروف|أرقام|تلوين|ترتيب/u', $x) ? 'تعليم' : (preg_match('/يومي/u', $x) ? 'يوميات' : 'تحدي'));
	} else {
		if ($name !== '' && mb_strpos($desc, $name) === 0) $desc = preg_replace('/^[\s:،·|–-]+/u', '', mb_substr($desc, mb_strlen($name)));
		$desc = wqar_launch_clip($desc, 60);
	}

	/* الأيقونة: أكبر صورة مربعة في ملف التطبيق حتى 512، ثم أيقونة الجوال */
	$icon = '';
	$best = 0;
	foreach (isset($mf['icons']) && is_array($mf['icons']) ? $mf['icons'] : [] as $i) {
		if (!is_array($i) || empty($i['src']) || !is_string($i['src'])) continue;
		if (isset($i['purpose']) && is_string($i['purpose']) && strpos($i['purpose'], 'any') === false) continue;
		$s = isset($i['sizes']) ? (int) $i['sizes'] : 0;
		if ($s > $best && $s <= 512 && !preg_match('/\.svg(\?|$)/i', $i['src'])) { $best = $s; $icon = wqar_launch_abs($i['src'], $mfu); }
	}
	foreach (['apple-touch-icon', 'icon'] as $k) { if ($icon === '' && isset($link[$k]) && !preg_match('/\.(svg|ico)(\?|$)/i', $link[$k])) $icon = wqar_launch_abs($link[$k], $url); }

	/* شاشة التطبيق إن أعلنها صاحبه في ملفه (طولية) */
	$shot = '';
	foreach (isset($mf['screenshots']) && is_array($mf['screenshots']) ? $mf['screenshots'] : [] as $i) {
		if (!is_array($i) || empty($i['src']) || !is_string($i['src'])) continue;
		$d = array_map('intval', explode('x', strtolower(isset($i['sizes']) ? (string) $i['sizes'] : '')));
		if ((isset($d[1]) && $d[1] > $d[0]) || (isset($i['form_factor']) && $i['form_factor'] === 'narrow')) { $shot = wqar_launch_abs($i['src'], $mfu); break; }
	}
	$color = $str('theme_color') !== '' ? $str('theme_color') : $get('theme-color');
	return [
		'name'  => $name,
		'desc'  => $desc,
		'about' => $about,
		'img'   => $kind === 'games' ? wqar_launch_abs($get('og:image') !== '' ? $get('og:image') : $get('twitter:image'), $url) : '',
		'icon'  => $kind === 'apps' ? $icon : '',
		'shot'  => $kind === 'apps' ? $shot : '',
		'color' => $kind === 'apps' ? wqar_launch_color($color) : '',
		'ext'   => $kind === 'games' && !wqar_launch_framable($r, home_url('/')),
	];
}

/** تنزيل صورة إلى مكتبة الوسائط. يعيد رقم المرفق أو 0. */
function wqar_launch_grab($url, $name) {
	if ($url === '') return 0;
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$r = wqar_launch_http($url, 6 * MB_IN_BYTES);
	if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return 0;
	$tmp = wp_tempnam('wqar-launch');
	if (!$tmp || file_put_contents($tmp, wp_remote_retrieve_body($r)) === false) return 0;
	$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
	$i   = @getimagesize($tmp);
	$id  = $i && isset($ext[$i['mime']]) ? media_handle_sideload(['name' => 'launch-' . substr(md5($url), 0, 10) . '.' . $ext[$i['mime']], 'tmp_name' => $tmp], 0, $name) : 0;
	if (file_exists($tmp)) @unlink($tmp);
	return is_wp_error($id) ? 0 : (int) $id;
}

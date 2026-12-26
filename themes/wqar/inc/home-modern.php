<?php
if (!defined('ABSPATH')) exit;

/* ===== الرئيسية الحديثة =====
   المفتاح wqar_hm_on (مفعّل). عند إيقافه يعود الشكل السابق كله: الرئيسية (front-page.php وinc/home-new.php) والقائمة وتبويبات «مكتبة الإصدارات».
   الواجهة: الشعار والاسم والبحث وأحدث 3 مطبوعات. ثم المنصات، فالمطبوعات، فالمرئيات والمقالات، فالتطبيقات، فالألعاب. كل المحتوى والأعداد تلقائية.
   العرض في parts/hm-home.php وparts/hm-app.php، والشكل في assets/hm.css. */

function wqar_hm_defaults() {
	return [
		'on'       => true,
		'search'   => 'ابحث في {short}',
		'fan'      => true,
		'pf_order' => 'fixed',
		'books'    => 'مطبوعات',
		'visuals'  => 'مرئيات',
		'articles' => 'مقالات',
		'apps'     => 'تطبيقات',
		'games'    => 'ألعاب الصغار',
		'all'      => 'عرض الكل',
		'open'     => 'فتح',
		'pin'      => '',
		'cap_new'  => 'الأحدث',
		'cap_pick' => 'مختار',
		'sub_print'   => 'كتب وكراسات مجانية، حمّلها واقرأها وشاركها.',
		'sub_visual'  => 'مقاطع نافعة تشاهدها في مكانها.',
		'sub_article' => 'مقالات قصيرة نافعة.',
		'sub_audio'   => 'صوتيات نقية في كل وقت.',
		'btn_print'   => 'تصفّح الإصدار',
		'btn_visual'  => 'شاهد الآن',
		'btn_article' => 'اقرأ المقالة',
		'btn_audio'   => 'استمع الآن',
	];
}
function wqar_hm($k) { return get_theme_mod('wqar_hm_' . $k, wqar_hm_defaults()[$k]); }
function wqar_hm_on() { return (bool) wqar_hm('on'); }

/* {site} اسم الموقع، و{short} أول كلمة منه */
function wqar_hm_search_text() {
	$n = trim(html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8'));
	return str_replace(['{site}', '{short}'], [$n, (string) strtok($n, ' ')], (string) wqar_hm('search'));
}

/* التدرّج من ألوان الواجهة في اللوحة، والأخضر أعلى اليمين. مع صورة خلفية: التدرّج فوقها بشفافيته المحفوظة */
function wqar_hm_bg() {
	$a   = wqar_sanitize_color_opt(get_theme_mod('wqar_hero_bg', '')) ?: wqar_color('ink');
	$b   = wqar_sanitize_color_opt(get_theme_mod('wqar_hero_bg2', '')) ?: $a;
	$ang = 360 - min(360, max(0, (int) get_theme_mod('wqar_hero_bg_angle', 135)));
	$src = (int) get_theme_mod('wqar_hero_image', 0) ? wp_get_attachment_image_url((int) get_theme_mod('wqar_hero_image', 0), 'full') : '';
	if (!$src) return 'background:linear-gradient(' . $ang . 'deg,' . $b . ',' . $a . ')';
	$o = min(95, max(0, (int) get_theme_mod('wqar_hero_overlay', 55))) / 100;
	return 'background:linear-gradient(' . $ang . 'deg,rgba(' . wqar_hex_rgb($b) . ',' . $o . '),rgba(' . wqar_hex_rgb($a) . ',' . $o . ')),url(' . esc_url($src) . ') center/cover';
}

/* ---------- المحتوى ---------- */

function wqar_hm_query($type, $n, $args = []) {
	$t = ['print' => wqar_book_types(), 'visual' => 'wqar_visual', 'article' => 'post', 'audio' => 'wqar_audio'][$type];
	$a = ['post_type' => $t, 'post_status' => 'publish', 'posts_per_page' => $n, 'ignore_sticky_posts' => true] + $args;
	return $type === 'print' || ($type === 'article' && !wqar_rt_on('articles_all')) ? wqar_releases($a) : new WP_Query($a);
}

/** ما يظهر في كل قسم وعدده، مرة واحدة لكل طلب: القائمة والأقسام منه، فلا يظهر اسم بلا محتوى */
function wqar_hm_data() {
	static $d = null;
	if ($d !== null) return $d;
	$slots = wqar_nh_order();
	$rel   = in_array('releases', $slots, true);
	$k     = wqar_home_text('rel_order');
	$o     = isset(wqar_arc_orders()[$k]) ? wqar_arc_orders()[$k] : wqar_arc_orders()['date_desc'];
	$d     = ['print' => [], 'visual' => [], 'article' => [], 'n' => []];
	foreach (['print' => 5, 'visual' => 2, 'article' => 3] as $t => $n) {
		if (!$rel || ($t === 'visual' && !wqar_home_on('vis_show'))) continue;
		$q = wqar_hm_query($t, $n, $t === 'print' ? ['orderby' => $o[1], 'order' => $o[2]] : ['orderby' => 'date', 'order' => 'DESC']);
		$d[$t]      = $q->posts;
		$d['n'][$t] = (int) $q->found_posts;
	}
	foreach (['apps', 'games'] as $t) {
		$d[$t]      = wqar_nh($t . '_show') ? wqar_launch_newest(wqar_launch_items($t)) : [];
		$d['n'][$t] = count($d[$t]);
	}
	return $d;
}

function wqar_hm_is_store($it) { return strpos((string) wp_parse_url($it['url'], PHP_URL_HOST), 'store.') === 0; }

/** التطبيق الكبير: المثبّت من اللوحة، وإلا أحدث تطبيق غير المتجر، والمستقل مقدّم على المنصات لأنها معروضة فوق */
function wqar_hm_main_app($apps) {
	$own = array_values(array_filter($apps, function ($it) { return !wqar_hm_is_store($it); }));
	foreach ($own as $it) { if ($it['id'] === (string) wqar_hm('pin')) return $it; }
	foreach ($own as $it) { if ($it['pf'] === '') return $it; }
	return $own ? $own[0] : null;
}

/** بطاقتا التطبيقات: الكبيرة، ثم المتجر وفيه شاشات أحدث ثلاثة تطبيقات أخرى (لا ألعاب) */
function wqar_hm_apps($apps) {
	$apps = wqar_launch_newest($apps);
	$main = wqar_hm_main_app($apps);
	$store = null;
	$rest  = [];
	foreach ($apps as $it) {
		if (wqar_hm_is_store($it)) { $store = $store ?: $it; continue; }
		if (!$main || $it['id'] !== $main['id']) $rest[] = $it;
	}
	$out = [];
	if ($main) $out[] = ['it' => $main, 'fan' => []];
	if ($store) $out[] = ['it' => $store, 'fan' => array_slice($rest, 0, 3)];
	elseif ($rest) $out[] = ['it' => $rest[0], 'fan' => []];
	return $out;
}

/** لون البطاقة: ثلاث درجات من لونها في اللوحة. اللونان الأصليان لهما درجاتهما المعتمدة */
function wqar_hm_tones($it) {
	$c = strtolower(wqar_launch_color($it['color']));
	if (wqar_hm_is_store($it) && $c === '#0b5a6e') return ['#0b6f9c', '#00485e', 'rgba(0,66,92,.92)'];
	if ($c === '#0f6e63') return [$c, '#004f3a', 'rgba(0,66,52,.93)'];
	$x = array_map('intval', explode(',', wqar_hex_rgb($c)));
	$k = function ($f) use ($x) { return implode(',', array_map(function ($v) use ($f) { return (int) round($v * $f); }, $x)); };
	return [$c, 'rgb(' . $k(.62) . ')', 'rgba(' . $k(.5) . ',.93)'];
}

/** المنصات: الأيقونة الملوّنة والوصف القصير من قائمة التطبيقات إن وُجد فيها الموقع نفسه (شعارات المنصات بيضاء، والبطاقة بيضاء) */
function wqar_hm_platforms() {
	$apps = [];
	foreach (wqar_launch_items('apps', true) as $it) { $apps[(string) wp_parse_url($it['url'], PHP_URL_HOST)] = $it; }
	$out = [];
	foreach (wqar_nh_platforms() as $i => $p) {
		$h = (string) wp_parse_url($p['url'], PHP_URL_HOST);
		$a = isset($apps[$h]) ? $apps[$h] : null;
		$src = $a ? wqar_launch_src($a['icon'], 'medium') : '';
		$at  = array_search(strtok($h, '.'), ['edu', 'radio', 'kids'], true);
		$out[] = [
			'url' => $p['url'], 'name' => $p['name'], 'track' => $p['track'],
			'desc' => $a && $a['desc'] !== '' ? $a['desc'] : $p['desc'],
			'img'  => $src !== '' ? $src : ($p['logo'] ? (string) wp_get_attachment_image_url($p['logo'], 'medium') : ''),
			'dark' => $src === '',
			'pos'  => wqar_hm('pf_order') === 'panel' ? $i : ($at === false ? 9 + $i : $at),
		];
	}
	usort($out, function ($a, $b) { return $a['pos'] - $b['pos']; });
	return $out;
}

/* ---------- القائمة العلوية: الأقسام وحدها، بأسمائها فوق الأقسام ----------
   [محدد القسم في الرئيسية، الاسم، الصفحة، نوع التبويب] */
function wqar_hm_sections() {
	$d = is_front_page() ? wqar_hm_data() : null; /* في بقية الصفحات يكفي وجود المحتوى، بلا استعلامات */
	$s = [];
	foreach (['print' => 'books', 'visual' => 'visuals', 'article' => 'articles'] as $t => $k) {
		if (!wqar_rt_has(['print' => wqar_book_types(), 'visual' => 'wqar_visual', 'article' => 'post'][$t])) continue;
		$s[] = [$d && $d[$t] ? ($k === 'books' ? 'releases' : $k) : '', wqar_hm($k), wqar_rt_tab_url($t), $t];
	}
	foreach (['apps', 'games'] as $k) { if (wqar_nh($k . '_show') && wqar_launch_items($k)) $s[] = [in_array($k, wqar_nh_order(), true) ? $k : '', wqar_hm($k), wqar_launch_url($k), '']; }
	return array_values(array_filter($s, function ($x) { return trim((string) $x[1]) !== ''; }));
}

function wqar_hm_arrow() { return '<svg class="hm-go" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 12H5m6-7-7 7 7 7"/></svg>'; }

/** عنوان القسم: الاسم يمينًا، و«عرض الكل» وعدده وسهمه يسارًا */
function wqar_hm_head($k, $url, $n) {
	$all = trim((string) wqar_hm('all'));
	echo '<div class="hm-hd"><h2>' . esc_html(wqar_hm($k)) . '</h2>'
		. ($url ? '<a href="' . esc_url($url) . '" aria-label="' . esc_attr(trim($all . ' ' . wqar_hm($k)) . ' (' . wqar_num($n) . ')') . '">' . esc_html($all) . ' <b>' . esc_html(wqar_num($n)) . '</b>' . wqar_hm_arrow() . '</a>' : '') . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ---------- صفحة كل قسم: مستطيل علوي قصير (غلاف واسم وزر) من نوع القسم نفسه ---------- */

function wqar_hm_type_title($t) {
	return $t === 'audio' ? wqar_rt_text('tab_audio') : (string) wqar_hm(['print' => 'books', 'visual' => 'visuals', 'article' => 'articles'][$t]);
}
function wqar_hm_page_hero() {
	$t = wqar_rtype();
	if (!in_array($t, ['print', 'visual', 'article', 'audio'], true)) $t = 'print';
	$sub = trim((string) wqar_hm('sub_' . $t));
	$q   = wqar_hm_query($t, 1, ['no_found_rows' => true, 'orderby' => 'date', 'order' => 'DESC']);
	echo '<section class="rhero hm-ph hm-ph--' . esc_attr($t) . ($q->posts ? '' : ' rhero--solo') . '"><div class="rhero__text"><h1 class="rhero__title">' . esc_html(wqar_hm_type_title($t)) . '</h1>' . ($sub !== '' ? '<p class="rhero__sub">' . esc_html($sub) . '</p>' : '') . '</div>';
	if ($q->posts) {
		$id  = $q->posts[0]->ID;
		$th  = $t === 'visual' || $t === 'audio' ? wqar_media_thumb($id) : '';
		$img = $th !== '' ? '<img src="' . esc_url($th) . '" alt="" referrerpolicy="no-referrer">' : wqar_rt_cover_html($id, $t === 'print' ? 'medium' : 'medium_large');
		$cap = trim((string) wqar_hm('cap_new'));
		$btn = trim((string) wqar_hm('btn_' . $t));
		echo '<a class="rhero__latest" href="' . esc_url(get_permalink($id)) . '"><span class="rhero__cover">' . $img . ($t === 'visual' ? '<i class="hm-pl"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></i>' : '') . '</span><span class="rhero__info">' // phpcs:ignore WordPress.Security.EscapeOutput
			. ($cap !== '' ? '<span class="rhero__badge">' . esc_html($cap) . '</span>' : '')
			. '<strong class="rhero__name">' . esc_html(get_the_title($id)) . '</strong>'
			. ($btn !== '' ? '<span class="rhero__cta">' . esc_html($btn) . '</span>' : '') . '</span></a>';
	}
	echo '</section>';
}
/* عنوان المتصفح باسم القسم المفتوح */
add_filter('document_title_parts', function ($p) {
	if (wqar_hm_on() && wqar_rt_ctx() && isset($p['title']) && in_array(wqar_rtype(), ['print', 'visual', 'article', 'audio'], true)) $p['title'] = wqar_hm_type_title(wqar_rtype());
	return $p;
});

add_filter('body_class', function ($c) {
	if (wqar_hm_on() && is_front_page()) $c[] = 'wqar-hm';
	return $c;
});

add_action('wp_enqueue_scripts', function () {
	if (!wqar_hm_on() || !(is_front_page() || wqar_launch_view() !== '' || wqar_rt_ctx())) return;
	wp_enqueue_style('wqar-hm', get_template_directory_uri() . '/assets/hm.css', ['wqar-style'], wp_get_theme()->get('Version'));
	wp_add_inline_style('wqar-hm', '.hm-top,.hm-ph{' . wqar_hm_bg() . ';}');
}, 16);

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_hm', ['title' => 'الرئيسية الحديثة', 'panel' => 'wqar_home_panel', 'priority' => 1]);
	$apps = ['' => 'أحدث تطبيق (تلقائي)'];
	foreach (wqar_launch_items('apps') as $it) { if (!wqar_hm_is_store($it)) $apps[$it['id']] = wqar_launch_name($it); }
	$sel = function ($choices) { return function ($v) use ($choices) { return isset($choices[$v]) ? $v : (string) key($choices); }; };
	$pfo = ['fixed' => 'رواق ثم الإذاعة ثم الصغار', 'panel' => 'ترتيب المنصات في اللوحة'];
	$n   = 0;
	foreach ([
		'on'       => ['الشكل الحديث للرئيسية والقائمة وصفحات الأقسام (أوقفه ليعود الشكل السابق كله)', 'checkbox'],
		'search'   => ['النص داخل مربع البحث ({short} أول كلمة من اسم الموقع، و{site} الاسم كله)', 'text'],
		'fan'      => ['أغلفة أحدث 3 مطبوعات بجانب الاسم', 'checkbox'],
		'pf_order' => ['ترتيب بطاقات المنصات', 'select', $pfo],
		'books'    => ['اسم قسم المطبوعات', 'text'],
		'visuals'  => ['اسم قسم المرئيات', 'text'],
		'articles' => ['اسم قسم المقالات', 'text'],
		'apps'     => ['اسم قسم التطبيقات', 'text'],
		'games'    => ['اسم قسم الألعاب', 'text'],
		'all'      => ['رابط القسم إلى صفحته (العدد بجانبه تلقائي)', 'text'],
		'open'     => ['زر التطبيق', 'text'],
		'pin'      => ['التطبيق في البطاقة الكبيرة', 'select', $apps],
		'cap_new'  => ['الشارة على أحدث عنصر في أعلى صفحة القسم', 'text'],
		'cap_pick' => ['الشارة على العنصر المختار (لعبة اليوم أو تطبيق ثبّته)', 'text'],
		'sub_print'   => ['المطبوعات: السطر تحت العنوان', 'text'],
		'btn_print'   => ['المطبوعات: الزر', 'text'],
		'sub_visual'  => ['المرئيات: السطر تحت العنوان', 'text'],
		'btn_visual'  => ['المرئيات: الزر', 'text'],
		'sub_article' => ['المقالات: السطر تحت العنوان', 'text'],
		'btn_article' => ['المقالات: الزر', 'text'],
		'sub_audio'   => ['الصوتيات: السطر تحت العنوان', 'text'],
		'btn_audio'   => ['الصوتيات: الزر', 'text'],
	] as $k => $x) {
		$wp->add_setting('wqar_hm_' . $k, ['default' => wqar_hm_defaults()[$k], 'sanitize_callback' => $x[1] === 'checkbox' ? 'wqar_sanitize_bool' : ($x[1] === 'select' ? $sel($x[2]) : 'sanitize_text_field')]);
		$wp->add_control('wqar_hm_' . $k, ['section' => 'wqar_hm', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n] + (isset($x[2]) ? ['choices' => $x[2]] : []));
	}
});

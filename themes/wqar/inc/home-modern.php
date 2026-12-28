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
		'cap_day'  => 'لعبة اليوم',
		'read_on'  => true,
		'read'     => 'قراءة',
		'date_on'  => true,
		'sub_print'   => 'كتب وكراسات مجانية للقراءة والتحميل',
		'sub_visual'  => 'مقاطع نافعة تشاهدها في مكانها',
		'sub_article' => 'قراءات قصيرة نافعة',
		'sub_audio'   => 'صوتيات نقية في كل وقت',
		'btn_print'   => 'اقرأ الآن',
		'btn_visual'  => 'شاهد الآن',
		'btn_article' => 'اقرأ المقالة',
		'btn_audio'   => 'استمع الآن',
		'grp_on'      => true,
		'grp_age'     => true,
		'grp_all'     => 'الكل',
		'grp_kids'    => 'الصغار',
		'grp_youth'   => 'الشباب',
		'grp_ease'    => 'تيسير العلوم',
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
	if (wqar_hm_is_store($it) && $c === '#0b5a6e') return ['#0b6f9c', '#00485e', '#00425c'];
	if ($c === '#0f6e63') return [$c, '#004f3a', '#004234'];
	$x = array_map('intval', explode(',', wqar_hex_rgb($c)));
	$k = function ($f) use ($x) { return implode(',', array_map(function ($v) use ($f) { return (int) round($v * $f); }, $x)); };
	return [$c, 'rgb(' . $k(.62) . ')', 'rgb(' . $k(.5) . ')'];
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
		. ($url ? '<a href="' . esc_url($url) . '" aria-label="' . esc_attr(trim($all . ' ' . wqar_hm($k)) . ' (' . wqar_num($n) . ')') . '"><span>' . esc_html($all) . ' <b>' . esc_html(wqar_num($n)) . '</b></span>' . wqar_hm_arrow() . '</a>' : '') . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ---------- صفحة كل قسم: parts/hm-section.php، والتطبيقات والألعاب parts/hm-launch.php ---------- */

function wqar_hm_type_title($t) {
	return $t === 'audio' ? wqar_rt_text('tab_audio') : (string) wqar_hm(['print' => 'books', 'visual' => 'visuals', 'article' => 'articles'][$t]);
}
/** صفحة القسم المفتوحة بالشكل الحديث، أو فراغ */
function wqar_hm_sx() {
	return wqar_hm_on() && wqar_rt_hero_ok() ? (in_array(wqar_rtype(), ['print', 'visual', 'article', 'audio'], true) ? wqar_rtype() : 'print') : '';
}

/* الأحدث أولًا دائمًا ولو كان الترتيب المختار غيره، والعدد يُكمل السطور: 6 للمطبوعات و3 لغيرها.
   المطبوعة الكبيرة بمكان أربع، فالصفحة الأولى أكثر من غيرها، وبداية ما بعدها تُحسب منها فلا يضيع عنصر ولا يتكرر */
function wqar_hm_sx_args($t, $paged) {
	$b     = wqar_arc_query_args();
	$c     = $t === 'print' ? 6 : 3;
	$p     = (int) ceil($b['posts_per_page'] / $c) * $c;
	$first = $t === 'print' ? 9 + 6 * (int) ceil(max(0, $b['posts_per_page'] - 9) / 6) : $p;
	$top   = 0;
	$in    = $t === 'print' && wqar_grp_now() !== '' ? ['post__in' => wqar_grp_ids()[wqar_grp_now()]] : []; /* فئة من المطبوعات */
	if ($b['orderby'] !== 'date' || $b['order'] !== 'DESC') {
		$n   = wqar_hm_query($t, 1, ['no_found_rows' => true, 'orderby' => ['date' => 'DESC', 'ID' => 'DESC']] + $in)->posts;
		$top = $n ? (int) $n[0]->ID : 0;
	}
	return [
		'posts_per_page' => $paged > 1 ? $p : $first,
		'offset'         => $paged > 1 ? $first + ($paged - 2) * $p : 0,
		'orderby'        => [$b['orderby'] => $b['order'], 'ID' => 'DESC'],
		'ignore_sticky_posts' => true,
		'wqar_sx'        => ['first' => $first, 'p' => $p, 'top' => $top],
	] + $in;
}
add_filter('posts_orderby', function ($o, $q) {
	$x = $q->get('wqar_sx');
	return is_array($x) && $x['top'] ? $GLOBALS['wpdb']->posts . '.ID = ' . (int) $x['top'] . ' DESC, ' . $o : $o;
}, 10, 2);
add_filter('the_posts', function ($posts, $q) {
	$x = $q->get('wqar_sx');
	if (is_array($x)) $q->max_num_pages = $q->found_posts > 0 ? 1 + (int) ceil(max(0, $q->found_posts - $x['first']) / $x['p']) : 0;
	return $posts;
}, 10, 2);
/* صفحة المقالات المحددة في إعدادات القراءة: استعلامها هو الاستعلام الرئيسي */
add_action('pre_get_posts', function ($q) {
	if (is_admin() || !$q->is_main_query() || !$q->is_home() || $q->is_front_page() || !wqar_hm_on() || wqar_launch_view() !== '' || isset($q->query['wqar_launch'])) return;
	$t = wqar_rtype();
	if (!in_array($t, ['print', 'visual', 'article', 'audio'], true)) return;
	foreach (wqar_hm_sx_args($t, max(1, (int) $q->get('paged'))) as $k => $v) $q->set($k, $v);
}, 30);

function wqar_hm_sx_head($title, $n, $sub, $chips = '') {
	echo '<header class="sx-hd' . ($chips !== '' ? ' sx-hd--chips' : '') . '"><h1>' . esc_html($title) . ($n > 0 ? ' <small>' . esc_html(wqar_num($n)) . '</small>' : '') . '</h1>' . ($sub !== '' ? '<p>' . esc_html($sub) . '</p>' : '') . ($chips !== '' ? '<div class="sx-ch">' . $chips . '</div>' : '') . '</header>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
/** الكبسولة الذهبية على العنصر الكبير */
function wqar_hm_cap($text) {
	$text = trim((string) $text);
	return $text !== '' ? '<span class="sx-c">' . esc_html($text) . '</span>' : '';
}
/** تحت العنصر الكبير: اسمه وزره */
function wqar_hm_sx_foot($p, $t, $sub = '') {
	$u = esc_url(get_permalink($p));
	$n = get_the_title($p);
	$b = trim((string) wqar_hm('btn_' . $t));
	return '<div class="sx-ft"><h2><b><a href="' . $u . '">' . esc_html($n) . '</a></b>' . $sub . '</h2>' . ($b !== '' ? '<a class="sx-bt" href="' . $u . '" aria-label="' . esc_attr($b . ': ' . $n) . '">' . esc_html($b) . '</a>' : '') . '</div>';
}

/** دقائق القراءة من كلمات المقالة: نحو 180 في الدقيقة، وأقلها واحدة */
function wqar_hm_minutes($content) {
	$x = html_entity_decode(wp_strip_all_tags(strip_shortcodes((string) $content)), ENT_QUOTES, 'UTF-8');
	return max(1, (int) round((int) preg_match_all('/\S*\p{L}\S*/u', $x) / 180));
}
/** العدد مع تمييزه: دقيقة، دقيقتان، 3 دقائق، 11 دقيقة، 103 دقائق */
function wqar_hm_minutes_text($n) {
	if ($n === 1) return 'دقيقة';
	if ($n === 2) return 'دقيقتان';
	return wqar_num($n) . ' ' . ($n % 100 >= 3 && $n % 100 <= 10 ? 'دقائق' : 'دقيقة');
}
function wqar_hm_article_meta($p) {
	$o = [];
	if (wqar_hm('read_on')) {
		$m   = wqar_hm_minutes_text(wqar_hm_minutes($p->post_content));
		$w   = trim((string) wqar_hm('read'));
		$o[] = '<span class="sx-mt__r"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>' . esc_html(strpos($w, '{time}') !== false ? str_replace('{time}', $m, $w) : trim($m . ' ' . $w)) . '</span>';
	}
	if (wqar_hm('date_on')) $o[] = '<time datetime="' . esc_attr(get_the_date('Y-m-d', $p)) . '">' . esc_html(wqar_digits(get_the_date('j F Y', $p))) . '</time>';
	return $o ? '<span class="sx-mt">' . implode('<i></i>', $o) . '</span>' : '';
}
/** مقالة: الكبيرة غلاف مجلة، وغيرها صورة وتحتها العنوان. السطر لا يظهر إلا إن كتبه المحرر: المقتطف التلقائي قد يقطع آية أو حديثًا */
function wqar_hm_article($p, $big) {
	$GLOBALS['post'] = $p; setup_postdata($p);
	$img = wqar_rt_cover_html($p->ID, 'large');
	$new = wqar_new_post_badge();
	$t   = '<h2><b>' . esc_html(get_the_title($p)) . '</b></h2>';
	$u   = '" href="' . esc_url(get_permalink($p)) . '">';
	if ($big) {
		$btn = trim((string) wqar_hm('btn_article'));
		echo '<a class="sx-ld' . $u . $img . wqar_hm_cap(wqar_hm('cap_new')) . $new . '<span class="sx-ld__t"><span>' . $t . wqar_hm_article_meta($p) . '</span>' . ($btn !== '' ? '<u>' . esc_html($btn) . '</u>' : '') . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		$ex = trim(wp_strip_all_tags((string) $p->post_excerpt));
		echo '<a class="sx-sd' . $u . '<span class="sx-sd__c">' . ($img !== '' ? $img : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h8.500L19 8v12.500H6zM14 3.500V8.500h5M9 12.500h7M9 16h5"/></svg>') . $new . '</span><span class="sx-sd__t">' . $t . ($ex !== '' ? '<p>' . esc_html($ex) . '</p>' : '') . wqar_hm_article_meta($p) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	wp_reset_postdata();
}
/** عرض بطاقة التطبيق من ستة: الأولى عريضة وبجانبها واحدة، ثم ثلاث في السطر، ولا تبقى بطاقة وحدها في سطر */
function wqar_hm_app_span($i, $n) {
	if ($n === 1) return 6;
	if ($n === 3) return $i ? 3 : 6;
	if ($i < 2) return $i ? 2 : 4;
	$r = ($n - 2) % 3;
	return $i >= $n - ($r === 1 ? 4 : ($r === 2 ? 2 : 0)) ? 3 : 2;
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
	if (!is_front_page()) wp_enqueue_script('wqar-sx', get_template_directory_uri() . '/assets/sx.js', wqar_launch_view() !== '' ? ['wqar-home'] : ['wqar-main'], wp_get_theme()->get('Version'), true);
	$w = wqar_layout_width();
	$g = max(40, wqar_layout_gap()) * 2;
	$g = $w > 0 ? 'min(' . $w . 'px,100% - ' . $g . 'px)' : 'calc(100% - ' . $g . 'px)';
	$h = wqar_sanitize_color_opt(get_theme_mod('wqar_card_c_title_hover', ''));
	/* هامش الجانبين 40 على الحاسوب، للهيدر والمحتوى والفوتر معًا */
	wp_add_inline_style('wqar-hm', '.hm-top{' . wqar_hm_bg() . ';}@media(min-width:1025px){:root{--wrap-w:' . $g . ';}.wrap{width:' . $g . ';}}' . ($h ? '.sx{--sx-h:' . $h . ';}' : ''));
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
		'cap_new'  => ['الكبسولة على أحدث عنصر', 'text'],
		'cap_day'  => ['الكبسولة على لعبة اليوم', 'text'],
		'cap_pick' => ['الكبسولة على ما تختاره أنت (لعبة عليها النجمة أو تطبيق ثبّته)', 'text'],
		'read_on'  => ['المقالات: إظهار وقت القراءة (يُحسب من كلمات المقالة)', 'checkbox'],
		'read'     => ['المقالات: الكلمة بعد وقت القراءة (العدد يوضع قبلها وحده)', 'text'],
		'date_on'  => ['المقالات: إظهار التاريخ', 'checkbox'],
		'sub_print'   => ['المطبوعات: السطر تحت العنوان', 'text'],
		'btn_print'   => ['المطبوعات: الزر', 'text'],
		'sub_visual'  => ['المرئيات: السطر تحت العنوان', 'text'],
		'btn_visual'  => ['المرئيات: الزر', 'text'],
		'sub_article' => ['المقالات: السطر تحت العنوان', 'text'],
		'btn_article' => ['المقالات: الزر', 'text'],
		'sub_audio'   => ['الصوتيات: السطر تحت العنوان', 'text'],
		'btn_audio'   => ['الصوتيات: الزر', 'text'],
		'grp_on'      => ['المطبوعات: سطر الفئات (فئة كل إصدار تُختار من صفحة تعديله)', 'checkbox'],
		'grp_all'     => ['المطبوعات: زر الكل', 'text'],
		'grp_kids'    => ['المطبوعات: اسم الفئة الأولى (ما ينتهي عمره عند 11 فأقل)', 'text'],
		'grp_youth'   => ['المطبوعات: اسم الفئة الثانية (ما بعد ذلك)', 'text'],
		'grp_ease'    => ['المطبوعات: اسم الفئة الثالثة', 'text'],
		'grp_age'     => ['المطبوعات: إظهار العمر تحت اسم الإصدار', 'checkbox'],
	] as $k => $x) {
		$wp->add_setting('wqar_hm_' . $k, ['default' => wqar_hm_defaults()[$k], 'sanitize_callback' => $x[1] === 'checkbox' ? 'wqar_sanitize_bool' : ($x[1] === 'select' ? $sel($x[2]) : 'sanitize_text_field')]);
		$wp->add_control('wqar_hm_' . $k, ['section' => 'wqar_hm', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n] + (isset($x[2]) ? ['choices' => $x[2]] : []));
	}
});

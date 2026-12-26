<?php
if (!defined('ABSPATH')) exit;

/* ===== صفحة الإصدارات: مطبوعات ومرئيات وصوتيات معًا =====
   تبويبات للتصفية (الكل / مطبوعات / مرئيات / صوتيات) عبر ?rtype=
   «الكل» = شبكة المطبوعات ثم صف «أحدث المرئيات» وصف «أحدث الصوتيات» بشكلهما الخاص (16:9) مع رابط «عرض الكل».
   تظهر في الصفحة الرئيسية للمقالات وصفحة القالب «قائمة الإصدارات» فقط. */

function wqar_rt_defaults() {
	return ['show_tabs' => true, 'show_all_tab' => true, 'showcase' => true, 'hero_title' => 'مكتبة الإصدارات', 'hero_sub' => 'كتب وكراسات ومرئيات ومقالات مجانية، حمّلها واقرأها وشاركها.', 'hero_badge' => '', 'box_print' => 'الأكثر مشاهدة من المطبوعات', 'box_video' => 'أحدث المرئيات', 'box_article' => 'أحدث المقالات', 'latest_cta' => 'تصفّح الإصدار', 'show_sub' => true, 'media_rows' => true, 'media_count' => 4,
		'tab_all' => 'الكل', 'tab_print' => 'مطبوعات', 'tab_article' => 'مقالات', 'articles_all' => true, 'article_list' => true, 'tab_visual' => 'مرئيات', 'tab_audio' => 'صوتيات', 'row_all' => 'عرض الكل'];
}
/* مع الشكل الحديث كل قسم صفحة وحده: التبويبات تعمل في الرابط ولا تُعرض، ولا «الكل» */
function wqar_rt_on($k)   { $hm = ['show_tabs' => true, 'showcase' => true, 'show_all_tab' => false, 'media_rows' => false]; if (isset($hm[$k]) && wqar_hm_on()) return $hm[$k]; $d = wqar_rt_defaults(); return (bool) get_theme_mod('wqar_rt_' . $k, $d[$k]); }
function wqar_rt_img_w() { return min(240, max(60, (int) get_theme_mod('wqar_rt_article_img', 120))); }
function wqar_rt_text($k) { $d = wqar_rt_defaults(); $v = get_theme_mod('wqar_rt_' . $k, $d[$k]); return is_string($v) && $v !== '' ? $v : $d[$k]; }

/* هل نحن في صفحة تعرض التبويبات؟ */
function wqar_rt_ctx() {
	if (is_front_page()) return false;
	return is_home() || (is_page() && is_page_template('template-releases.php'));
}
/* التبويب الافتراضي: «الكل» إلا إن أُخفي، فيكون أول تبويب له محتوى (مطبوعات ← مرئيات ← مقالات ← صوتيات) */
function wqar_rt_default_type() {
	static $d = null;
	if ($d !== null) return $d;
	if (!wqar_rt_on('show_tabs') || wqar_rt_on('show_all_tab')) return $d = 'all';
	$has = ['print' => wqar_rt_has(wqar_book_types()), 'visual' => wqar_rt_has('wqar_visual'), 'article' => wqar_rt_has('post'), 'audio' => wqar_rt_has('wqar_audio')];
	if (!wqar_hm_on() && count(array_filter($has)) < 2) return $d = 'all'; /* التبويبات لا تظهر أصلًا */
	foreach ($has as $k => $on) if ($on) return $d = $k;
	return $d = 'all';
}
function wqar_rtype() {
	$t = isset($_GET['rtype']) ? sanitize_key(wp_unslash($_GET['rtype'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if (!in_array($t, ['all', 'print', 'article', 'visual', 'audio'], true)) $t = '';
	if ($t === '' || ($t === 'all' && !wqar_rt_on('show_all_tab'))) return wqar_rt_default_type();
	return $t;
}
function wqar_rt_has($type) {
	foreach ((array) $type as $t) {
		$c = wp_count_posts($t);
		if ($c && !empty($c->publish)) return true;
	}
	return false;
}
/* معاملات الاستعلام لكل تبويب («الكل» = الافتراضي: مطبوعات ومقالات معًا) */
function wqar_rt_args($t) {
	if ($t === 'print')   return ['post_type' => wqar_book_types()];
	if ($t === 'article') return ['post_type' => 'post'] + (wqar_rt_on('articles_all') ? ['post__in' => null] : []);
	if ($t === 'visual' || $t === 'audio') return ['post_type' => 'wqar_' . $t, 'post__in' => null];
	return [];
}
function wqar_rt_base_url() {
	return is_page() ? get_permalink(get_queried_object_id()) : wqar_posts_page_url();
}

/* صفحة الإصدارات التي تحمل التبويبات: صفحة المقالات المحددة في إعدادات القراءة، وإلا أول صفحة بقالب «قائمة الإصدارات» */
function wqar_rt_hub_url() {
	static $u = null;
	if ($u !== null) return $u;
	$id = (int) get_option('page_for_posts');
	if ($id && get_post_status($id) === 'publish') return $u = get_permalink($id);
	$pages = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => 'template-releases.php']);
	return $u = $pages ? get_permalink($pages[0]) : '';
}
/* رابط تبويب في صفحة الإصدارات (للأزرار في الرئيسية). بدون صفحة تبويبات يعود للرابط القديم. */
function wqar_rt_tab_url($type) {
	$hub = wqar_rt_hub_url();
	if ($hub !== '') return add_query_arg('rtype', $type, $hub);
	if ($type === 'print') return wqar_posts_page_url();
	$l = get_post_type_archive_link('wqar_' . $type);
	return $l ? $l : wqar_posts_page_url();
}
/* لا صفحات مستقلة للمرئيات والصوتيات: أرشيفها يحوّل إلى تبويبها في صفحة الإصدارات */
add_action('template_redirect', function () {
	if (is_feed() || !wqar_rt_on('show_tabs') || !is_post_type_archive(['wqar_visual', 'wqar_audio'])) return;
	$hub = wqar_rt_hub_url();
	if ($hub === '') return;
	$t = is_post_type_archive('wqar_audio') ? 'audio' : 'visual';
	$args = ['rtype' => $t];
	if ((int) get_query_var('paged') > 1) $args['paged'] = (int) get_query_var('paged');
	wp_safe_redirect(add_query_arg($args, $hub), 301);
	exit;
});

/* في تبويب المرئيات/الصوتيات يستعلم الاستعلام الرئيسي عن النوع المطلوب بدل المطبوعات */
add_action('pre_get_posts', function ($q) {
	if (is_admin() || !$q->is_main_query() || !$q->is_home() || $q->is_front_page() || !wqar_rt_on('show_tabs')) return;
	foreach (wqar_rt_args(wqar_rtype()) as $k => $v) $q->set($k, $v === null ? [] : $v);
}, 20);

function wqar_rt_tabs() {
	if (!wqar_rt_ctx() || !wqar_rt_on('show_tabs') || wqar_hm_on()) return;
	$has = [
		'print'   => wqar_rt_has(wqar_book_types()),
		'article' => wqar_rt_has('post'),
		'visual'  => wqar_rt_has('wqar_visual'),
		'audio'   => wqar_rt_has('wqar_audio'),
	];
	if (count(array_filter($has)) < 2) return; /* نوع واحد فقط: لا حاجة للتبويبات */
	$has_v = $has['visual']; $has_a = $has['audio'];
	$tabs = wqar_rt_on('show_all_tab') ? ['all' => wqar_rt_text('tab_all')] : [];
	if ($has['print'])   $tabs['print']   = wqar_rt_text('tab_print');
	if ($has_v) $tabs['visual'] = wqar_rt_text('tab_visual');
	if ($has['article']) $tabs['article'] = wqar_rt_text('tab_article');
	if ($has_a) $tabs['audio']  = wqar_rt_text('tab_audio');
	$cur  = wqar_rtype();
	$base = wqar_rt_base_url();
	echo '<nav class="rtabs" aria-label="' . esc_attr(wqar_rt_text('tab_all')) . '">';
	foreach ($tabs as $k => $label) {
		$url = $k === 'all' ? $base : add_query_arg('rtype', $k, $base);
		echo '<a class="rtabs__tab' . ($k === $cur ? ' is-on' : '') . '" href="' . esc_url($url) . '"' . ($k === $cur ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
	}
	echo '</nav>';
	/* العنوان الفرعي فوق الشبكة: اسم التبويب الحالي («الكل» يعرض المطبوعات والمقالات فتأخذ عنوان المطبوعات) */
	if (wqar_rt_on('show_sub') && !($cur === 'all' && wqar_rt_showcase_ok())) {
		$sub = $cur === 'all' ? 'print' : $cur;
		echo '<div class="section__sub rsub"><h3 class="section__subtitle">' . esc_html(wqar_rt_text('tab_' . $sub)) . '</h3></div>';
	}
}

/* عند «الكل»: صفوف أحدث المرئيات والصوتيات تحت المطبوعات */
function wqar_rt_media_rows() {
	if (!wqar_rt_ctx() || !wqar_rt_on('show_tabs') || !wqar_rt_on('media_rows') || wqar_rtype() !== 'all') return;
	if (is_paged() || (int) get_query_var('page') > 1) return; /* الصفوف في الصفحة الأولى فقط */
	$n = max(1, min(12, (int) get_theme_mod('wqar_rt_media_count', 4)));
	foreach (['visual' => 'wqar_visual', 'audio' => 'wqar_audio'] as $k => $type) {
		$q = new WP_Query(['post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => $n, 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
		if (!$q->have_posts()) continue;
		echo '<div class="rrow"><div class="section__sub"><h3 class="section__subtitle">' . esc_html(wqar_rt_text('tab_' . $k)) . '</h3>'
			. '<a class="section__all" href="' . esc_url(add_query_arg('rtype', $k, wqar_rt_base_url())) . '">' . esc_html(wqar_rt_text('row_all')) . '</a></div><div class="grid grid--media">';
		while ($q->have_posts()) { $q->the_post(); get_template_part('parts/release-card'); }
		wp_reset_postdata();
		echo '</div></div>';
	}
}

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_rt', ['title' => 'مطبوعات ومرئيات معًا', 'panel' => 'wqar_arc_panel', 'priority' => 5,
		'description' => 'تبويبات في صفحة الإصدارات (الكل / مطبوعات / مقالات / مرئيات / صوتيات). في «الكل» تظهر المطبوعات والمقالات معًا ثم صف لأحدث المرئيات وصف لأحدث الصوتيات. لا تظهر التبويبات إلا إن وُجد نوعان منشوران أو أكثر.']);
	$d = wqar_rt_defaults();
	foreach (['show_tabs' => 'إظهار التبويبات', 'show_all_tab' => 'إظهار تبويب «الكل» (عند إخفائه يفتح أول تبويب له محتوى)', 'showcase' => 'تبويب «الكل»: عرض لوحة مميزة (ترويسة + أعمدة) بدل الشبكة العادية', 'show_sub' => 'إظهار عنوان فرعي فوق الشبكة (مثل «المطبوعات») تحت عنوان الصفحة', 'media_rows' => 'إظهار صفوف المرئيات والصوتيات في تبويب «الكل»'] as $k => $l) {
		$wp->add_setting('wqar_rt_' . $k, ['default' => $d[$k], 'sanitize_callback' => 'wqar_sanitize_bool']);
		$wp->add_control('wqar_rt_' . $k, ['section' => 'wqar_rt', 'type' => 'checkbox', 'label' => $l]);
	}
	$wp->add_setting('wqar_rt_articles_all', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_rt_articles_all', ['section' => 'wqar_rt', 'type' => 'checkbox', 'label' => 'تبويب المقالات: كل المقالات المنشورة (وليس مقالات تصنيف الإصدارات فقط)']);
	$wp->add_setting('wqar_rt_article_list', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_rt_article_list', ['section' => 'wqar_rt', 'type' => 'checkbox', 'label' => 'تبويب المقالات: عرض المقالات كقائمة طولية (صورة مصغّرة بجانب كل مقالة)']);
	$wp->add_setting('wqar_rt_article_img', ['default' => 120, 'sanitize_callback' => function ($v) { return min(240, max(60, (int) $v)); }]);
	$wp->add_control('wqar_rt_article_img', ['section' => 'wqar_rt', 'type' => 'number', 'label' => 'عرض صورة المقالة في القائمة بالبكسل (الصورة مربعة)', 'input_attrs' => ['min' => 60, 'max' => 240, 'step' => 10]]);
	$wp->add_setting('wqar_rt_media_count', ['default' => 4, 'sanitize_callback' => function ($v) { return min(12, max(1, (int) $v)); }]);
	$wp->add_control('wqar_rt_media_count', ['section' => 'wqar_rt', 'type' => 'number', 'label' => 'عدد العناصر في كل صف', 'input_attrs' => ['min' => 1, 'max' => 12]]);
	foreach (['tab_all' => 'نص تبويب «الكل»', 'hero_title' => 'اللوحة المميزة: عنوان الترويسة', 'hero_sub' => 'اللوحة المميزة: النص تحت العنوان (اتركه فارغًا لإخفائه)', 'hero_badge' => 'اللوحة المميزة: نص شارة أحدث إصدار (فارغ = نص شارة «جديد» في البطاقات)', 'latest_cta' => 'اللوحة المميزة: نص زر أحدث إصدار', 'box_print' => 'اللوحة المميزة: عنوان مربع المطبوعات', 'box_video' => 'اللوحة المميزة: عنوان مربع المرئيات', 'box_article' => 'اللوحة المميزة: عنوان مربع المقالات', 'tab_print' => 'نص تبويب المطبوعات', 'tab_article' => 'نص تبويب المقالات', 'tab_visual' => 'نص تبويب المرئيات', 'tab_audio' => 'نص تبويب الصوتيات', 'row_all' => 'نص رابط «عرض الكل»'] as $k => $l) {
		$wp->add_setting('wqar_rt_' . $k, ['default' => $d[$k], 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control('wqar_rt_' . $k, ['section' => 'wqar_rt', 'type' => 'text', 'label' => $l]);
	}
}, 30);


/* ===== اللوحة المميزة في تبويب «الكل» =====
   ترويسة (النص يمينًا + أحدث إصدار يسارًا بشارة «جديد») ثم عمودان:
   الأيمن (الثلثان) مطبوعات الأكثر مشاهدة، والأيسر مربعان: أحدث 3 مرئيات وأحدث 3 مقالات.
   ارتفاع مربع المطبوعات = ارتفاع المربعين الآخرين معًا (شبكة CSS بتمديد تلقائي). */
/* ترويسة «مكتبة الإصدارات»: تظهر فوق التبويبات في كل التبويبات (الكل والمطبوعات والمرئيات والمقالات والصوتيات) */
function wqar_rt_hero_ok() {
	if (!wqar_rt_ctx() || !wqar_rt_on('show_tabs') || !wqar_rt_on('showcase')) return false;
	$n = 0;
	foreach ([wqar_book_types(), 'post', 'wqar_visual', 'wqar_audio'] as $t) if (wqar_rt_has($t)) $n++;
	return $n >= (wqar_hm_on() ? 1 : 2);
}
/* اللوحة المميزة (الأعمدة) في تبويب «الكل» فقط */
function wqar_rt_showcase_ok() {
	return wqar_rtype() === 'all' && wqar_rt_hero_ok();
}

function wqar_rt_cover_html($id, $size = 'medium') {
	if (has_post_thumbnail($id)) return get_the_post_thumbnail($id, $size, ['loading' => 'lazy', 'alt' => '']);
	$f = wqar_files($id);
	if ($f && !empty($f[0]['cover'])) return '<img src="' . esc_url($f[0]['cover']) . '" alt="" loading="lazy">';
	return '';
}

/* عنصر قائمة صغير داخل الحلقة: مرئي (صورة 16:9) أو مقالة (صورة مربعة). الصورة يمينًا والتفاصيل يسارها */
function wqar_rt_mini($kind) {
	$id   = get_the_ID();
	$meta = [get_the_date()];
	$dur  = '';
	if ($kind === 'video') {
		$th  = wqar_media_thumb($id);
		$dur = wqar_media_duration($id);
	} else {
		$th = (string) get_the_post_thumbnail_url($id, 'medium');
	}
	$in  = $kind !== 'video' && $th === ''; /* مقالة بلا غلاف: شارة «جديد» فوق العنوان */
	$new = wqar_new_post_badge($in ? 'card__badge card__badge--sm card__badge--inline' : 'card__badge card__badge--sm');
	echo '<a class="rmini rmini--' . esc_attr($kind) . '" href="' . esc_url(get_permalink()) . '"><span class="rmini__thumb">'
		. ($th !== '' ? '<img src="' . esc_url($th) . '" alt="" loading="lazy" referrerpolicy="no-referrer">' : '')
		. ($dur !== '' ? '<span class="rmini__dur">' . esc_html($dur) . '</span>' : ($kind === 'video' && ($pa = wqar_dur_probe_attrs($id)) !== '' ? '<span class="rmini__dur" hidden' . $pa . '></span>' : ''))
		. ($kind === 'video' ? wqar_views_pill($id) : '') . ($in ? '' : $new)
		. '</span><span class="rmini__body">' . ($in ? $new : '') . '<span class="rmini__title">' . esc_html(get_the_title()) . '</span>'
		. '<span class="rmini__meta">' . esc_html(wqar_digits(implode(' • ', $meta))) . '</span></span></a>';
}


/* الترويسة: تُطبع فوق التبويبات (بدل عنوان الصفحة) */
function wqar_rt_showcase_hero() {
	if (wqar_hm_on()) { wqar_hm_page_hero(); return; }
	$types = wqar_book_types();
	/* أحدث إصدار مطبوع */
	$latest = wqar_releases(['post_type' => $types, 'posts_per_page' => 1, 'no_found_rows' => true]);
	$hd = wqar_rt_defaults();
	$hero_sub = get_theme_mod('wqar_rt_hero_sub', $hd['hero_sub']); /* الفارغ يُخفي النص */
	$hero_sub = is_string($hero_sub) ? $hero_sub : $hd['hero_sub'];
	$hero_badge = wqar_rt_text('hero_badge'); if ($hero_badge === '') $hero_badge = wqar_card_text('new_text');

	echo '<section class="rhero' . ($latest->have_posts() ? '' : ' rhero--solo') . '"><div class="rhero__text"><h2 class="rhero__title">' . esc_html(wqar_rt_text('hero_title')) . '</h2>' . ($hero_sub !== '' ? '<p class="rhero__sub">' . esc_html($hero_sub) . '</p>' : '') . '</div>';
	if ($latest->have_posts()) {
		$latest->the_post();
		$pg = wqar_card_pages(get_the_ID());
		$bits = [get_the_date()];
		if ($pg) $bits[] = $pg . ' ' . (get_post_type() === 'wqar_learn' ? 'ورقة' : wqar_card_text('pages_label'));
		echo '<a class="rhero__latest" href="' . esc_url(get_permalink()) . '"><span class="rhero__cover">' . wqar_rt_cover_html(get_the_ID()) . '</span>'
			. '<span class="rhero__info"><span class="rhero__badge">' . esc_html($hero_badge) . '</span>'
			. '<strong class="rhero__name">' . esc_html(get_the_title()) . '</strong>'
			. '<span class="rhero__meta">' . esc_html(implode(' • ', $bits)) . '</span>'
			. '<span class="rhero__cta">' . esc_html(wqar_rt_text('latest_cta')) . '</span></span></a>';
		wp_reset_postdata();
	}
	echo '</section>';

}

function wqar_rt_showcase() {
	$types = wqar_book_types();
	$base  = wqar_rt_base_url();

	/* الأكثر مشاهدة من المطبوعات (المشاهدات مخزنة في _wqar_views؛ التحميل غير مسجّل) */
	$cnt = 3; /* سطر واحد فقط: ثلاث بطاقات */
	$top = get_transient('wqar_rt_top'); /* ساعة، ويُمسح عند أي تغيير في الإصدارات (wqar_release_ids_flush) */
	if (!is_array($top)) {
	$ids = wqar_releases(['post_type' => $types, 'posts_per_page' => 300, 'fields' => 'ids', 'no_found_rows' => true, 'orderby' => 'date', 'order' => 'DESC'])->posts;
	if ($ids) update_meta_cache('post', array_map('intval', $ids)); /* مشاهدات الكل باستعلام واحد بدل استعلام لكل كتاب */
	$rank = [];
	foreach ($ids as $i => $pid) $rank[] = [(int) $pid, wqar_views($pid), $i];
	usort($rank, function ($a, $b) { return $b[1] <=> $a[1] ?: $a[2] <=> $b[2]; });
	$top = array_slice(array_column($rank, 0), 0, $cnt);
	set_transient('wqar_rt_top', $top, HOUR_IN_SECONDS);
	}
	$prints = $top ? new WP_Query(['post_type' => $types, 'post__in' => $top, 'orderby' => 'post__in', 'posts_per_page' => $cnt, 'ignore_sticky_posts' => true, 'no_found_rows' => true]) : null;

	$videos = new WP_Query(['post_type' => 'wqar_visual', 'post_status' => 'publish', 'posts_per_page' => 3, 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
	$arts   = wqar_rt_on('articles_all')
		? new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 3, 'ignore_sticky_posts' => true, 'no_found_rows' => true])
		: wqar_releases(['post_type' => 'post', 'posts_per_page' => 3, 'no_found_rows' => true]);

	$has_side = $videos->have_posts() || $arts->have_posts();
	$box_head = function ($title, $type) use ($base) {
		echo '<div class="rbox__head"><h3 class="rbox__title">' . esc_html($title) . '</h3><a class="section__all" href="' . esc_url(add_query_arg('rtype', $type, $base)) . '">' . esc_html(wqar_rt_text('row_all')) . '</a></div>';
	};

	echo '<div class="rshow">';
	/* العمودان */
	echo '<div class="rshow__cols' . ($has_side ? '' : ' rshow__cols--one') . '">';
	if ($prints && $prints->have_posts()) {
		echo '<section class="rbox rbox--print">';
		$box_head(wqar_rt_text('box_print'), 'print');
		echo '<div class="rshow__grid">';
		while ($prints->have_posts()) { $prints->the_post(); get_template_part('parts/release-card'); }
		wp_reset_postdata();
		echo '</div></section>';
	}
	if ($has_side) {
		echo '<div class="rshow__side">';
		if ($videos->have_posts()) {
			echo '<section class="rbox">';
			$box_head(wqar_rt_text('box_video'), 'visual');
			while ($videos->have_posts()) { $videos->the_post(); wqar_rt_mini('video'); }
			wp_reset_postdata();
			echo '</section>';
		}
		if ($arts->have_posts()) {
			echo '<section class="rbox">';
			$box_head(wqar_rt_text('box_article'), 'article');
			while ($arts->have_posts()) { $arts->the_post(); wqar_rt_mini('article'); }
			wp_reset_postdata();
			echo '</section>';
		}
		echo '</div>';
	}
	echo '</div></div>';
}

/* مرة واحدة: الأسماء القديمة المحفوظة بـ«ال» تعود إلى الافتراضي الجديد (مطبوعات، مرئيات، مقالات، صوتيات). ما كُتب غيرها يبقى */
add_action('init', function () {
	if (get_option('wqar_rt_names') === '2') return;
	foreach (['print' => 'المطبوعات', 'visual' => 'المرئيات', 'article' => 'المقالات', 'audio' => 'الصوتيات'] as $k => $old) {
		if (get_theme_mod('wqar_rt_tab_' . $k) === $old) remove_theme_mod('wqar_rt_tab_' . $k);
	}
	update_option('wqar_rt_names', '2', true);
});

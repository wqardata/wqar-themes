<?php
if (!defined('ABSPATH')) exit;

/* ===== روابط رقمية مختصرة =====
   المقالات: /123/   (بنية الروابط الدائمة /%post_id%/ — تُفعَّل بزر في الإعدادات ← الروابط الدائمة)
   الكتب: /b/123/  الكراسات: /k/123/  الأوراق: /w/123/  كراسات التعليم: /l/123/  المرئي: /v/123/  الصوتي: /a/123/   (تعمل دون تغيير أي إعداد)
   الصفحات:  /p12/ بدل الاسم العربي (للصفحات التي يكون اسمها عربيًا) */

function wqar_short_prefixes() {
	return ['wqar_book' => 'b', 'wqar_booklet' => 'k', 'wqar_papers' => 'w', 'wqar_learn' => 'l', 'wqar_visual' => 'v', 'wqar_audio' => 'a'];
}

/* قواعد: b/123 → الكتاب رقم 123، k/123 → الكراسة، v/123 → المرئي، a/123 → الصوتي */
add_action('init', function () {
	foreach (wqar_short_prefixes() as $type => $pre) {
		add_rewrite_rule('^' . $pre . '/([0-9]+)/?$', 'index.php?post_type=' . $type . '&p=$matches[1]', 'top');
	}
	/* روابط «الوسائط» القديمة /m/123/ تُحوَّل إلى رابط المرئي أو الصوتي الجديد */
	add_rewrite_rule('^m/([0-9]+)/?$', 'index.php?wqar_old_m=$matches[1]', 'top');
}, 30);
add_filter('query_vars', function ($v) { $v[] = 'wqar_old_m'; return $v; });
add_action('template_redirect', function () {
	$old = (int) get_query_var('wqar_old_m');
	if (!$old) return;
	$p = get_post($old);
	if ($p && $p->post_status === 'publish' && in_array($p->post_type, wqar_media_post_types(), true)) {
		wp_safe_redirect(get_permalink($p), 301);
		exit;
	}
	global $wp_query;
	$wp_query->set_404();
	status_header(404);
}, 1);

add_filter('post_type_link', function ($link, $post) {
	$map = wqar_short_prefixes();
	if (!isset($map[$post->post_type]) || !get_option('permalink_structure') || $post->post_status !== 'publish') return $link;
	return home_url('/' . $map[$post->post_type] . '/' . (int) $post->ID . '/');
}, 10, 2);

/* الروابط القديمة (/book/اسم/ و /media-item/اسم/) تُحوَّل 301 إلى الرابط الجديد */
add_action('template_redirect', function () {
	if (!is_singular(array_keys(wqar_short_prefixes())) || !get_option('permalink_structure')) return;
	$want = get_permalink();
	if (!$want) return;
	$req  = trim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH), '/');
	$path = trim((string) wp_parse_url($want, PHP_URL_PATH), '/');
	if ($req !== '' && rawurldecode($req) !== rawurldecode($path)) {
		wp_safe_redirect($want, 301);
		exit;
	}
});

/* الصفحات: اسم عربي (مرمّز %d8…) أو فارغ → p + الرقم، عند النشر */
function wqar_is_ugly_slug($slug) {
	return $slug === '' || strpos($slug, '%') !== false || preg_match('/[^\x20-\x7e]/', $slug);
}
add_action('save_post_page', function ($id, $post) {
	static $busy = false;
	if ($busy || wp_is_post_revision($id) || $post->post_status !== 'publish' || !wqar_is_ugly_slug($post->post_name)) return;
	$busy = true;
	wp_update_post(['ID' => $id, 'post_name' => 'p' . $id]);
	$busy = false;
}, 20, 2);

/* ===== زر التفعيل في الإعدادات ← الروابط الدائمة ===== */
add_action('admin_notices', function () {
	$s = get_current_screen();
	if (!$s || $s->id !== 'options-permalink') return;
	if (isset($_GET['wqar_short'])) {
		echo '<div class="notice notice-success is-dismissible"><p>تم تفعيل الروابط الرقمية المختصرة.</p></div>';
		return;
	}
	if (get_option('permalink_structure') === '/%post_id%/') return;
	echo '<div class="notice notice-info"><p><strong>روابط مختصرة برقم فقط</strong> — المقالات <code>/123/</code> والكتب <code>/b/123/</code> والكراسات <code>/k/123/</code> والأوراق <code>/w/123/</code> والمرئي <code>/v/123/</code> والصوتي <code>/a/123/</code> والصفحات ذات الاسم العربي <code>/p12/</code>. الروابط القديمة تُحوَّل تلقائيًا إلى الجديدة.</p>'
		. '<p><a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=wqar_short_links'), 'wqar_short_links')) . '">تفعيل الروابط المختصرة</a></p></div>';
});

add_action('admin_post_wqar_short_links', function () {
	if (!current_user_can('manage_options')) wp_die('غير مسموح.');
	check_admin_referer('wqar_short_links');
	update_option('permalink_structure', '/%post_id%/');
	/* صفحات منشورة بأسماء عربية: تُحوَّل إلى p+الرقم (يحفظ ووردبريس الاسم القديم ويحوّل إليه) */
	$ids = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'fields' => 'ids', 'nopaging' => true, 'no_found_rows' => true]);
	foreach ($ids as $pid) {
		$p = get_post($pid);
		if ($p && wqar_is_ugly_slug($p->post_name)) wp_update_post(['ID' => $pid, 'post_name' => 'p' . $pid]);
	}
	flush_rewrite_rules(false);
	wp_safe_redirect(admin_url('options-permalink.php?wqar_short=1'));
	exit;
});

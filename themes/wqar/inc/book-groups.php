<?php
if (!defined('ABSPATH')) exit;

/* ===== فئات المطبوعات: الصغار، والشباب، وتيسير العلوم =====
   سطر تصفية في صفحة قسم المطبوعات وحدها (بطلب المالك: لا شيء منها في الرئيسية).
   فئة كل إصدار في الحقل _wqar_group، ويُختار من لوحة الموقع. الفارغ = تلقائي من العمر المكتوب: ما ينتهي عند 11 فأقل للصغار، وغيره للشباب، وبلا عمر لا فئة له ويبقى في «الكل».
   الأسماء والمفاتيح في «الرئيسية الحديثة»، صفحات الأقسام. */

function wqar_grp_keys() { return ['kids', 'youth', 'ease']; }
function wqar_grp_name($k) { return trim((string) wqar_hm('grp_' . $k)); }

/** أصغر عمر وأكبره من نص العمر، أو فراغ إن لم يكن فيه رقمان */
function wqar_grp_range($id) {
	$t = strtr(wqar_age($id), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
	preg_match_all('/\d+/', $t, $m);
	$n = array_map('intval', $m[0]);
	return count($n) > 1 ? [min($n), max($n)] : [];
}
/** «من 10 إلى 15 سنة» تحت اسم الإصدار */
function wqar_grp_age_html($id) {
	$r = wqar_hm('grp_age') ? wqar_grp_range($id) : [];
	return $r ? '<small class="sx-ag">' . esc_html('من ' . wqar_num($r[0]) . ' إلى ' . wqar_num($r[1]) . ($r[1] > 10 ? ' سنة' : ' سنوات')) . '</small>' : '';
}
function wqar_grp_of($id) {
	$v = (string) get_post_meta($id, '_wqar_group', true);
	if ($v !== '') return in_array($v, wqar_grp_keys(), true) ? $v : '';
	$r = wqar_grp_range($id);
	return $r ? ($r[1] <= 11 ? 'kids' : 'youth') : '';
}
/** أرقام إصدارات كل فئة، مرة واحدة لكل طلب */
function wqar_grp_ids() {
	static $o = null;
	if ($o !== null) return $o;
	$o = array_fill_keys(wqar_grp_keys(), []);
	foreach (wqar_hm_query('print', -1, ['no_found_rows' => true, 'update_post_term_cache' => false])->posts as $p) {
		$g = wqar_grp_of($p->ID);
		if ($g !== '') $o[$g][] = (int) $p->ID;
	}
	return $o;
}
/** الفئة المفتوحة من الرابط (?grp=) أو فراغ */
function wqar_grp_now() {
	$g = isset($_GET['grp']) && is_string($_GET['grp']) ? sanitize_key(wp_unslash($_GET['grp'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return wqar_hm('grp_on') && in_array($g, wqar_grp_keys(), true) && wqar_grp_name($g) !== '' && wqar_grp_ids()[$g] ? $g : '';
}
/** سطر الفئات. لا يظهر إن لم يكن فيه غير فئة واحدة */
function wqar_grp_chips($all) {
	if (!wqar_hm('grp_on')) return '';
	$now  = wqar_grp_now();
	$base = add_query_arg('rtype', 'print', wqar_rt_base_url());
	$list = [['', wqar_grp_name('all') ?: 'الكل', $all]];
	foreach (wqar_grp_ids() as $k => $ids) {
		if ($ids && wqar_grp_name($k) !== '') $list[] = [$k, wqar_grp_name($k), count($ids)];
	}
	if (count($list) < 3) return '';
	/* الأسماء كلها في خانة الزر فوق بعضها والظاهر واحد، فعرضه دائمًا على قدر أطولها */
	$top = $menu = '';
	foreach ($list as list($k, $name, $n)) {
		$on    = $k === $now;
		$in    = '<b>' . esc_html($name) . '</b><i>' . esc_html(wqar_num($n)) . '</i>';
		$top  .= '<span' . ($on ? ' class="is-on"' : '') . '>' . $in . '</span>';
		$menu .= '<a class="' . ($on ? 'is-on' : '') . '" href="' . esc_url($k === '' ? $base : add_query_arg('grp', $k, $base)) . '"' . ($on ? ' aria-current="true"' : '') . '>' . $in . '</a>';
	}
	return '<details class="sx-gr"><summary><span class="sx-gr__v">' . $top . '</span><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary><nav aria-label="فئات المطبوعات">' . $menu . '</nav></details>';
}
function wqar_grp_total() { return (int) wqar_hm_query('print', 1, ['fields' => 'ids'])->found_posts; }

/* تعبئة أولى مرة واحدة من قائمة المالك (28 ديسمبر 2026) لما لا يُعرف من عمره. ما اختير من اللوحة لا يُغيَّر */
add_action('init', function () {
	if (get_option('wqar_grp_seed')) return;
	update_option('wqar_grp_seed', 1, true);
	foreach ([
		'kids' => [9649 => 'متابعة'],
		'ease' => [101 => 'التجويد', 124 => 'مطمئن', 447 => 'نبأ', 449 => 'سيد العالم', 435 => 'حياة قلب', 443 => 'سنابل', 12587 => 'الأربعة', 12601 => 'المثاني', 12605 => 'سفرة', 12649 => 'غراس'],
	] as $g => $l) {
		foreach ($l as $id => $w) {
			$p = get_post($id);
			if ($p && in_array($p->post_type, wqar_book_types(), true) && strpos($p->post_title, $w) !== false) add_post_meta($id, '_wqar_group', $g, true);
		}
	}
}, 30);

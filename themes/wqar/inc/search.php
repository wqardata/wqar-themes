<?php
if (!defined('ABSPATH')) exit;

/* ===== البحث المتقدم: كلمة + نوع المحتوى (يعمل على رابط البحث المعتاد /?s=) ===== */

function wqar_search_types() {
	return [
		'post'         => 'مقالات',
		'wqar_book'    => 'كتب',
		'wqar_booklet' => 'كراسات',
		'wqar_papers'  => 'أوراق',
		'wqar_learn'   => 'كراسات تعليم',
		'wqar_visual'  => 'مرئيات',
		'wqar_audio'   => 'صوتيات',
	];
}

/* تقييد البحث بنوع واحد عند اختياره (يعمل بعد قاعدة «كل الأنواع» في ملف الأرشيف) */
add_action('pre_get_posts', function ($q) {
	if (is_admin() || !$q->is_main_query() || !$q->is_search()) return;
	$t = isset($_GET['wqar_type']) ? sanitize_key(wp_unslash($_GET['wqar_type'])) : '';
	if ($t !== '' && isset(wqar_search_types()[$t])) $q->set('post_type', $t);
}, 20);

/* البحث باسم المؤلف أيضًا (كان الحقل يعد به ولا يفعله) */
add_filter('posts_search', function ($sql, $q) {
	if ($sql === '' || is_admin() && !wp_doing_ajax() || !($q->get('wqar_author_search') || $q->is_main_query() && $q->is_search())) return $sql;
	global $wpdb;
	$ids = $wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wqar_author' AND meta_value LIKE %s LIMIT 200", '%' . $wpdb->esc_like(trim((string) $q->get('s'))) . '%'));
	if (!$ids) return $sql;
	return " AND ((1=1 $sql) OR ({$wpdb->posts}.ID IN (" . implode(',', array_map('intval', $ids)) . ") AND {$wpdb->posts}.post_password = ''))";
}, 10, 2);

function wqar_search_form() {
	$term = get_search_query(false);
	ob_start(); ?>
	<form class="adv-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
		<label class="adv-search__field adv-search__field--q">
			<span class="sr-only">كلمة البحث</span>
			<input type="search" name="s" value="<?php echo esc_attr($term); ?>" placeholder="ابحث بعنوان الكتاب أو المؤلف أو الكلمة المفتاحية">
		</label>
		<button class="btn btn--gold adv-search__btn" type="submit" aria-label="بحث"><?php echo wqar_hero_btn_icon('search'); ?></button>
	</form>
	<?php
	return ob_get_clean();
}

/* ===== البحث الحي داخل نافذة منبثقة =====
   يفتح بالنقر على أي رابط/زر يحمل #search أو data-search-open (مثل رابط الزر الثاني في الواجهة العلوية). */

function wqar_live_search() {
	$q = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
	$t = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : '';
	$q = mb_substr($q, 0, 100);
	$types = wqar_search_types();
	if (!is_user_logged_in()) { header('Cache-Control: public, max-age=300'); header_remove('Expires'); header_remove('Pragma'); } /* نتائج عامة: لا يُعاد البحث نفسه خلال خمس دقائق */
	if (mb_strlen($q) < 2) wp_send_json(['items' => [], 'total' => 0]);

	$wq = new WP_Query([
		's'                   => $q,
		'post_type'           => isset($types[$t]) ? $t : array_keys($types),
		'post_status'         => 'publish',
		'posts_per_page'      => 8,
		'has_password'        => false,
		'wqar_author_search'  => true,
		'ignore_sticky_posts' => true,
	]);
	if ($wq->posts) update_post_thumbnail_cache($wq);
	$items = [];
	foreach ($wq->posts as $p) {
		$items[] = [
			'title' => wp_strip_all_tags(get_the_title($p)),
			'url'   => get_permalink($p),
			'type'  => isset($types[$p->post_type]) ? $types[$p->post_type] : '',
			'thumb' => (string) get_the_post_thumbnail_url($p, 'thumbnail'),
		];
	}
	wp_send_json(['items' => $items, 'total' => (int) $wq->found_posts]);
}
add_action('wp_ajax_wqar_live_search', 'wqar_live_search');
add_action('wp_ajax_nopriv_wqar_live_search', 'wqar_live_search');

add_action('wp_enqueue_scripts', function () {
	wp_localize_script('wqar-main', 'wqarSearch', [
		'ajax' => admin_url('admin-ajax.php'),
		'home' => home_url('/'),
	]);
}, 20);

add_action('wp_footer', function () { ?>
<div class="smodal" id="wqar-search" hidden role="dialog" aria-modal="true" aria-label="البحث">
	<div class="smodal__bg" data-close></div>
	<div class="smodal__box">
		<button class="smodal__x" type="button" data-close aria-label="إغلاق">&times;</button>
		<?php echo wqar_search_form(); ?>
		<p class="smodal__status" aria-live="polite"></p>
		<ul class="smodal__list"></ul>
		<a class="smodal__all" href="<?php echo esc_url(home_url('/?s=')); ?>" hidden>عرض كل النتائج</a>
	</div>
</div>
<?php }, 5);

<?php
/** صفحة المجموعة كما في الموقع القديم: العنوان ثم شبكة الحلقات بترتيب «إعدادات العرض». */
if (!defined('ABSPATH')) exit;
get_header();
$term = get_queried_object();
$ids = get_posts(['post_type' => 'wk_video', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'wk_series', 'terms' => $term->term_id]]]);
// بيانات الحلقات كلها دفعة واحدة بدل عدة استعلامات لكل حلقة.
_prime_post_caches($ids, true, true);
$thumbs = array_filter(array_map(fn($id) => (int) get_post_meta($id, '_thumbnail_id', true), $ids));
if ($thumbs) _prime_post_caches(array_values(array_unique($thumbs)), false, true);
$order = wk_setting('display', 'groupOrder', 'random');
$eps = array_map('wk_video', $ids);
if ($order === 'random') shuffle($eps);
else usort($eps, fn($a, $b) => ($order === 'oldest' ? 1 : -1) * ($a['time'] <=> $b['time']));
?>
<div class="wk-page">
    <h1 class="page-title"><?php echo esc_html($term->name); ?></h1>
    <?php if ($eps) : ?><ul class="grid"<?php echo $order === 'random' ? ' data-wk-shuffle-list' : ''; ?>><?php foreach ($eps as $k => $e) wk_card($e, '', $k); ?></ul>
    <?php else : ?><p class="empty">لا توجد حلقات في هذه المجموعة بعد.</p><?php endif; ?>
</div>
<?php get_footer();

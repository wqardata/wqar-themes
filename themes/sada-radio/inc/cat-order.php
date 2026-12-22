<?php
/**
 * ترتيب تبويبات التصنيفات في المشغّل: الإذاعة ← الترتيب ← تبويب «تصنيفات الأصوات» (inc/hub.php).
 * سحب وإفلات (أو أزرار أعلى/أسفل للهاتف)، ويُحفظ الترتيب في بيانات كل تصنيف (sada_order).
 */
if (!defined('ABSPATH')) exit;

add_action('admin_post_sada_save_cat_order', function () {
    if (!current_user_can('manage_categories')) wp_die('غير مصرّح');
    check_admin_referer('sada_cat_order');
    $ids = array_map('absint', (array) ($_POST['order'] ?? []));
    $i = 1;
    foreach ($ids as $id) {
        if ($id && term_exists($id, 'episode_cat')) update_term_meta($id, 'sada_order', $i++);
    }
    wp_safe_redirect(add_query_arg('saved', '1', admin_url('admin.php?page=sada-order&tab=cats')));
    exit;
});

function sada_cat_order_page() {
    if (!current_user_can('manage_categories')) return;
    $terms = get_terms(['taxonomy' => 'episode_cat', 'hide_empty' => false]);
    $terms = is_wp_error($terms) ? [] : sada_sort_cats($terms);
    if (isset($_GET['saved'])) echo '<div class="notice notice-success is-dismissible"><p>تم حفظ الترتيب.</p></div>';
    ?>
    <div>
      <h2>ترتيب تصنيفات الأصوات</h2>
      <p>اسحب التصنيف لتغيير موضعه، أو استعمل الأسهم. هذا هو ترتيب أزرار التصنيفات فوق قائمة الحلقات في المشغّل وفي صفحات الأرشيف.</p>
      <?php if (!$terms) : ?>
        <p>لا توجد تصنيفات بعد. <a href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=episode_cat&post_type=episode')); ?>">أضف تصنيفًا</a>.</p>
      <?php else : ?>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="sada_save_cat_order">
        <?php wp_nonce_field('sada_cat_order'); ?>
        <ul id="sada-cat-sort" style="max-width:420px;margin:12px 0">
          <?php foreach ($terms as $t) : ?>
            <li style="display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:8px 10px;margin:0 0 6px;cursor:move">
              <span class="dashicons dashicons-menu" aria-hidden="true" style="color:#787c82"></span>
              <input type="hidden" name="order[]" value="<?php echo (int) $t->term_id; ?>">
              <strong style="flex:1"><?php echo esc_html($t->name); ?></strong>
              <span style="color:#787c82"><?php echo (int) $t->count; ?> حلقة</span>
              <button type="button" class="button button-small sada-up" aria-label="أعلى">▲</button>
              <button type="button" class="button button-small sada-down" aria-label="أسفل">▼</button>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php submit_button('حفظ الترتيب', 'primary', 'submit', false); ?>
      </form>
      <script>
      jQuery(function ($) {
        var list = $('#sada-cat-sort');
        list.sortable({ axis: 'y', cancel: 'button' });
        list.on('click', '.sada-up', function () { var li = $(this).closest('li'); li.prev().before(li); });
        list.on('click', '.sada-down', function () { var li = $(this).closest('li'); li.next().after(li); });
      });
      </script>
      <?php endif; ?>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', function () {
    if (isset($_GET['page']) && $_GET['page'] === 'sada-order') wp_enqueue_script('jquery-ui-sortable');
});

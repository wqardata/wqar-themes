<?php
if (!defined('ABSPATH')) exit;
get_header(); ?>
<div class="wk-page">
    <h1 class="page-title">الجديد</h1>
    <?php if (have_posts()) : ?>
        <ul class="grid"><?php $i = 0; while (have_posts()) { the_post(); wk_card(wk_video(), '', $i++); } ?></ul>
        <?php the_posts_pagination(['prev_text' => 'الأحدث', 'next_text' => 'الأقدم']); ?>
    <?php else : ?><p class="empty">لا توجد فيديوهات بعد.</p><?php endif; ?>
</div>
<?php get_footer();

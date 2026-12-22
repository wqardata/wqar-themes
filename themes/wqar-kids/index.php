<?php
if (!defined('ABSPATH')) exit;
get_header(); ?>
<div class="wk-page">
    <?php if (have_posts()) : ?>
        <h1 class="page-title"><?php echo esc_html(wp_get_document_title()); ?></h1>
        <div class="prose">
        <?php while (have_posts()) : the_post(); ?>
            <article <?php post_class(); ?>><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article>
        <?php endwhile; ?>
        </div>
        <?php the_posts_pagination(); ?>
    <?php else : ?>
        <p class="empty">لا يوجد محتوى هنا بعد.</p>
    <?php endif; ?>
</div>
<?php get_footer();

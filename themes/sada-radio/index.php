<?php get_header(); ?>
<main class="page">
  <div class="wrap narrow">
    <?php if (is_archive() || is_search()) : ?>
      <h1><?php echo is_search() ? 'نتائج البحث: ' . esc_html(get_search_query()) : wp_kses_post(get_the_archive_title()); ?></h1>
      <div style="height:24px"></div>
    <?php endif; ?>

    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
      <article <?php post_class('entry'); ?>>
        <?php if (is_singular()) : ?>
          <h1><?php the_title(); ?></h1>
          <?php if (!is_page()) : ?><div class="entry-meta"><?php echo esc_html(get_the_date()); ?></div><?php endif; ?>
          <div class="entry-content"><?php the_content(); ?></div>
        <?php else : ?>
          <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
          <div class="entry-meta"><?php echo sada_new_badge(get_the_ID(), 'entry-new') . esc_html(get_the_date()); ?></div>
          <div class="entry-content"><?php the_excerpt(); ?></div>
        <?php endif; ?>
      </article>
    <?php endwhile; the_posts_pagination(['mid_size' => 1, 'prev_text' => 'السابق', 'next_text' => 'التالي']);
    else : ?>
      <div class="notice">لا يوجد محتوى هنا.</div>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>

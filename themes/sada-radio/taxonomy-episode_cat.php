<?php get_header(); ?>
<main class="page">
  <?php get_template_part('player'); ?>
  <div class="wrap narrow">
    <h1><?php single_term_title(); ?></h1>
    <div style="height:24px"></div>
    <?php sada_cat_bar(true, get_queried_object_id()); ?>
    <?php if (have_posts()) : ?>
      <div class="episodes">
        <?php while (have_posts()) : the_post(); sada_episode_card(); endwhile; ?>
      </div>
      <?php the_posts_pagination(['mid_size' => 1, 'prev_text' => 'السابق', 'next_text' => 'التالي']); ?>
    <?php else : ?>
      <div class="notice">لا توجد حلقات في هذا التصنيف بعد.</div>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>

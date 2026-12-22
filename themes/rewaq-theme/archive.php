<?php get_header(); ?>
<div class="rw-page"><div class="rw-wrap">
  <h1><?php the_archive_title(); ?></h1>
  <?php if ( have_posts() ) : ?>
    <div class="rw-grid">
      <?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/card' ); endwhile; ?>
    </div>
    <nav class="rw-pagination"><?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'السابق', 'next_text' => 'التالي' ) ); ?></nav>
  <?php else : ?>
    <p class="rw-empty">لا يوجد محتوى هنا بعد.</p>
  <?php endif; ?>
</div></div>
<?php get_footer();

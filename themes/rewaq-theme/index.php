<?php get_header(); ?>
<div class="rw-page"><div class="rw-wrap">
  <?php if ( have_posts() ) : ?>
    <div class="rw-grid">
      <?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/card' ); endwhile; ?>
    </div>
    <nav class="rw-pagination"><?php the_posts_pagination(); ?></nav>
  <?php else : ?>
    <p class="rw-empty">لا يوجد محتوى.</p>
  <?php endif; ?>
</div></div>
<?php get_footer();

<?php get_header(); ?>
<?php if ( rw_is_elementor_page() ) : ?>
<div class="rw-elementor-page"><?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?></div>
<?php else : ?>
<div class="rw-page"><div class="rw-wrap">
  <?php while ( have_posts() ) : the_post(); ?>
    <h1><?php the_title(); ?></h1>
    <div class="rw-content"><?php the_content(); ?></div>
  <?php endwhile; ?>
</div></div>
<?php endif; ?>
<?php get_footer();

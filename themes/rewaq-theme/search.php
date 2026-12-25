<?php get_header(); ?>
<div class="rw-page"><div class="rw-wrap">
  <h1><?php echo get_search_query() !== '' ? esc_html( 'نتائج البحث عن: ' . get_search_query() ) : 'البحث'; ?></h1>
  <?php echo rw_search_form(); ?>
  <?php if ( have_posts() ) : ?>
    <p class="rw-search-count">عدد النتائج: <?php echo rw_setting( 'guest_open' ) || current_user_can( 'edit_others_posts' ) ? (int) $wp_query->found_posts : (int) $wp_query->post_count; ?></p>
    <div class="rw-grid">
      <?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/card' ); endwhile; ?>
    </div>
    <nav class="rw-pagination"><?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'السابق', 'next_text' => 'التالي' ) ); ?></nav>
  <?php else : ?>
    <p class="rw-empty"><?php echo esc_html( rw_search_opt( 'empty_text', 'لا توجد نتائج مطابقة.' ) ); ?></p>
  <?php endif; ?>
</div></div>
<?php get_footer();

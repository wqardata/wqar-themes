<?php
if (!defined('ABSPATH')) exit;
get_header(); ?>
<div class="wk-page">
<?php while (have_posts()) : the_post(); ?>
    <h1 class="page-title"><?php the_title(); ?></h1>
    <div class="prose"><?php the_content(); ?></div>
<?php endwhile; ?>
</div>
<?php get_footer();

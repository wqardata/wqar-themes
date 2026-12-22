<?php get_header(); ?>
<main class="page">
  <?php get_template_part('player'); ?>
  <div class="wrap narrow">
    <?php while (have_posts()) : the_post();
        $audio = post_password_required() ? '' : get_post_meta(get_the_ID(), '_sada_audio', true);
        $meta  = implode(' · ', array_filter([
            get_post_meta(get_the_ID(), '_sada_program', true),
            get_post_meta(get_the_ID(), '_sada_duration', true),
            get_the_date(),
        ]));
    ?>
      <article <?php post_class('entry'); ?>>
        <h1><?php the_title(); ?></h1>
        <div class="entry-meta"><?php echo esc_html($meta); ?></div>
        <?php if ($audio) : ?>
          <div class="player-box"<?php echo sada_track_attrs(get_the_ID()); ?>>
            <?php echo sada_play_button(true, get_the_title()); ?>
            <div class="pb-text"><strong>استمع للحلقة</strong><span>اضغط للتشغيل، وسيعمل المشغّل أعلى هذه الصفحة</span></div>
            <noscript><audio controls preload="none" src="<?php echo esc_url(sada_audio_src($audio)); ?>"></audio></noscript>
          </div>
        <?php endif; ?>
        <div class="entry-content"><?php the_content(); ?></div>
      </article>
    <?php endwhile; ?>
    <a class="btn btn-ghost" href="<?php echo esc_url(get_post_type_archive_link('episode')); ?>">← كل الحلقات</a>
  </div>
</main>
<?php get_footer(); ?>

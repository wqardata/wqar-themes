<?php
get_header();

/* الأحدث أولًا بحدّ أعلى (قابل للتغيير بالفلتر sada_front_episodes_limit)، والخلط العشوائي يتم في المتصفح فلا حاجة لـ ORDER BY RAND الثقيل */
$episodes = new WP_Query(['post_type' => 'episode', 'posts_per_page' => max(1, (int) apply_filters('sada_front_episodes_limit', 300)), 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
$programs = new WP_Query(['post_type' => 'program', 'posts_per_page' => 6, 'orderby' => 'menu_order date', 'order' => 'ASC', 'no_found_rows' => true, 'update_post_term_cache' => false]);
$hosts    = new WP_Query(['post_type' => 'host', 'posts_per_page' => 8, 'orderby' => 'menu_order date', 'order' => 'ASC', 'no_found_rows' => true, 'update_post_term_cache' => false]);

$stats = [];
for ($i = 1; $i <= 4; $i++) {
    $n = sada_opt("stat{$i}_n");
    if ($n !== '') $stats[] = [$n, sada_opt("stat{$i}_l")];
}

$platforms = new WP_Query(['post_type' => 'platform', 'posts_per_page' => 12, 'orderby' => 'menu_order date', 'order' => 'ASC', 'no_found_rows' => true, 'update_post_term_cache' => false]);

$is_editor = current_user_can('edit_posts');
?>

<main>
<?php if (sada_rn_on()) : get_template_part('parts/rn-home', null, ['episodes' => $episodes]); else : ?>
<!-- Hero -->
<section class="hero">
  <div class="wrap">
    <div>
      <?php if (sada_opt('tag')) : ?><span class="tag"><?php echo esc_html(sada_opt('tag')); ?></span><?php endif; ?>
      <h1>
        <?php echo esc_html(sada_opt('hero_pre')); ?>
        <span><?php echo esc_html(sada_opt('hero_accent')); ?></span>
        <?php echo esc_html(sada_opt('hero_post')); ?>
      </h1>
      <p><?php echo esc_html(sada_opt('hero_text')); ?></p>
      <?php if (sada_opt('listen_btn') !== '') : ?>
      <div class="actions">
        <a href="#episodes" class="btn btn-primary" data-sada-start>▶ <?php echo esc_html(sada_opt('listen_btn')); ?></a>
      </div>
      <?php endif; ?>
    </div>
    <div class="visual" aria-hidden="true">
      <div class="ring"></div><div class="ring"></div><div class="ring"></div>
      <img class="hero-logo" src="<?php echo esc_url(get_template_directory_uri() . '/logo.png'); ?>" alt="<?php echo esc_attr(sada_opt('station')); ?>">
    </div>
    <div class="hero-player" id="episodes">
      <div class="pcard">
        <?php get_template_part('player'); ?>
        <?php if ($episodes->have_posts()) : ?>
          <div class="pcard-list">
            <?php if (sada_cat_terms()) : sada_cat_bar(); elseif (sada_opt('list_title') !== '' || sada_opt('list_hint') !== '') : ?>
              <div class="pcard-head"><?php if (sada_opt('list_title') !== '') : ?><strong><?php echo esc_html(sada_opt('list_title')); ?></strong><?php endif; if (sada_opt('list_hint') !== '') : ?><small><?php echo esc_html(sada_opt('list_hint')); ?></small><?php endif; ?></div>
            <?php endif; ?>
            <div class="ep-scroll" tabindex="0" role="region" aria-label="قائمة كل الحلقات">
              <div class="episodes" data-shuffle>
                <?php while ($episodes->have_posts()) : $episodes->the_post(); sada_episode_card(); endwhile; wp_reset_postdata(); ?>
              </div>
            </div>
          </div>
        <?php elseif ($is_editor) : ?>
          <div class="notice" style="margin:16px">لا توجد حلقات بعد. من لوحة التحكم: الإذاعة ← إضافة. (تظهر هذه الرسالة لفريق الموقع فقط، لا للزوار)</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
/* بطاقة المصحف الصوتي: صغيرة ومتوسطة أسفل المشغّل، تظهر فقط إن وُجدت صفحة بقالب «المصاحف الصوتية» */
$mp = function_exists('sada_mushaf_page_urls') ? array_keys(sada_mushaf_page_urls()) : [];
if ($mp) : ?>
<section class="mushaf-promo">
  <a class="mushaf-card" href="<?php echo esc_url(get_permalink($mp[0])); ?>">
    <svg class="mushaf-card-ic" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6.5C10.3 5.2 7.9 4.6 4 4.6v13.2c3.9 0 6.3.7 8 2 1.7-1.3 4.1-2 8-2V4.6c-3.9 0-6.3.6-8 1.9z"/><path d="M12 6.5v13.3"/><path d="M7 8.8h2.2M7 11.6h2.2M14.8 8.8H17M14.8 11.6H17"/></svg>
    <span class="mushaf-card-txt"><strong><?php echo esc_html(get_the_title($mp[0])); ?></strong><?php if (sada_opt('mushaf_sub') !== '') : ?><small><?php echo esc_html(sada_opt('mushaf_sub')); ?></small><?php endif; ?></span>
    <span class="mushaf-card-go" aria-hidden="true">←</span>
  </a>
</section>
<?php endif; ?>

<?php if ($stats && sada_show('stats')) : ?>
<!-- Stats -->
<section class="stats">
  <div class="wrap">
    <div class="grid">
      <?php foreach ($stats as $s) : ?>
        <div class="stat"><strong><?php echo esc_html($s[0]); ?></strong><span><?php echo esc_html($s[1]); ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($programs->have_posts() && sada_show('programs')) : ?>
<!-- Programs -->
<section id="programs" class="alt">
  <div class="wrap">
    <?php sada_section_head('prog'); ?>
    <div class="cards">
      <?php while ($programs->have_posts()) : $programs->the_post();
          $icon = get_post_meta(get_the_ID(), '_sada_icon', true) ?: '🎙';
          $time = get_post_meta(get_the_ID(), '_sada_time', true);
      ?>
        <div class="card">
          <div class="ico"><?php echo esc_html($icon); ?></div>
          <h3><?php the_title(); ?></h3>
          <p><?php echo esc_html(wp_strip_all_tags(get_the_content())); ?></p>
          <?php if ($time) : ?><span class="time"><?php echo esc_html($time); ?></span><?php endif; ?>
        </div>
      <?php endwhile; wp_reset_postdata(); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($hosts->have_posts() && sada_show('hosts')) : ?>
<!-- Hosts -->
<section id="hosts">
  <div class="wrap">
    <?php sada_section_head('host'); ?>
    <div class="host-grid">
      <?php while ($hosts->have_posts()) : $hosts->the_post(); ?>
        <div class="host">
          <div class="avatar">
            <?php if (has_post_thumbnail()) : the_post_thumbnail('medium', ['alt' => get_the_title()]);
            else : echo esc_html(mb_substr(get_the_title(), 0, 1)); endif; ?>
          </div>
          <h3><?php the_title(); ?></h3>
          <span><?php echo esc_html(get_post_meta(get_the_ID(), '_sada_role', true)); ?></span>
        </div>
      <?php endwhile; wp_reset_postdata(); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (($platforms->have_posts() || $is_editor) && sada_show('plat')) : ?>
<!-- Partners -->
<section id="platforms" class="alt">
  <div class="wrap">
    <?php sada_section_head('plat'); ?>
    <?php if ($platforms->have_posts()) : ?>
      <div class="platforms">
        <?php while ($platforms->have_posts()) : $platforms->the_post();
          $purl  = get_post_meta(get_the_ID(), '_sada_url', true);
          $pdesc = get_post_meta(get_the_ID(), '_sada_desc', true);
          $plabel = trim((string) get_post_meta(get_the_ID(), '_sada_label', true));
          if ($plabel === '') $plabel = get_the_title();
          $tag   = $purl ? 'a' : 'div';
          $attrs = $purl ? ' href="' . esc_url($purl) . '"' . (sada_is_own_url($purl) ? '' : ' target="_blank" rel="noopener"') : '';
        ?>
          <<?php echo $tag . $attrs; ?> class="plat">
            <span class="plat-logo">
              <?php if (has_post_thumbnail()) : the_post_thumbnail('medium', ['alt' => get_the_title(), 'loading' => 'lazy']);
              else : echo esc_html(mb_substr(get_the_title(), 0, 1)); endif; ?>
            </span>
            <?php if (get_theme_mod('sada_plat_text', true)) : ?>
            <span class="plat-txt">
              <strong><?php echo esc_html($plabel); ?></strong>
              <?php if ($pdesc) : ?><small><?php echo esc_html($pdesc); ?></small><?php endif; ?>
            </span>
            <?php endif; ?>
          </<?php echo $tag; ?>>
        <?php endwhile; wp_reset_postdata(); ?>
      </div>
    <?php else : ?>
      <div class="notice">لا يوجد شركاء بعد. من لوحة التحكم: الإذاعة ← شركاؤنا ← إضافة. (تظهر هذه الرسالة لفريق الموقع فقط، لا للزوار)</div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

</main>

<?php get_footer(); ?>

<?php
/* الشاشة الأولى من الرئيسية بالشكل الجديد (inc/modern.php). $args['episodes'] من front-page.php */
if (!defined('ABSPATH')) exit;
$episodes = $args['episodes'];
$title = esc_html(sada_opt('hero_pre')) . ' <span>' . esc_html(sada_opt('hero_accent')) . '</span> ' . esc_html(sada_opt('hero_post'));
$logo  = '<img class="rn-mk" id="rnMic" src="' . esc_url(get_template_directory_uri() . '/logo.png') . '" alt="">';
?>
<section class="hero rn-m" id="episodes">
  <canvas class="rn-wv" id="rnWave" aria-hidden="true"></canvas>
  <?php sada_rn_stage($title, sada_opt('hero_text'), $logo); ?>
  <div class="rn-pn">
    <div class="rn-bk rn-bk-glow" aria-hidden="true"></div><div class="rn-gl" aria-hidden="true"><i></i></div><div class="rn-bk" aria-hidden="true"></div>
    <?php if ($episodes->have_posts()) : ?>
      <div class="rn-top">
        <?php sada_cat_bar(); sada_rn_tools(sada_rn_hint('sada_rn_find', 'ابحث في المقاطع'), true); ?>
      </div>
      <div class="rn-bd">
        <div class="ep-scroll" tabindex="0" role="region" aria-label="قائمة كل الحلقات">
          <div class="episodes" data-shuffle>
            <?php while ($episodes->have_posts()) : $episodes->the_post(); sada_episode_card(); endwhile; wp_reset_postdata(); ?>
          </div>
          <p class="rn-none" id="rnNone" role="status" hidden>لا نتيجة لهذا البحث. جرّب كلمة أخرى.</p>
        </div>
      </div>
    <?php elseif (current_user_can('edit_posts')) : ?>
      <div class="notice" style="margin:16px">لا توجد حلقات بعد. من لوحة التحكم: الإذاعة ← إضافة. (تظهر هذه الرسالة لفريق الموقع فقط، لا للزوار)</div>
    <?php endif; ?>
  </div>
</section>

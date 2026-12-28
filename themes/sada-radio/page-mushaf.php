<?php
/*
Template Name: المصاحف الصوتية
*/
get_header();

$reciters = sada_mushaf_reciters();
$first    = $reciters ? $reciters[0] : null;
$rn       = $first && sada_rn_on();   /* الشكل الجديد: العناصر نفسها في الشاشة الواحدة (inc/modern.php) */
if ($rn) :
    $logo = has_post_thumbnail()
        ? get_the_post_thumbnail(null, 'medium_large', ['class' => 'rn-mk', 'id' => 'rnMic', 'alt' => '', 'loading' => 'eager'])
        : '<img class="rn-mk" id="rnMic" src="' . esc_url(get_template_directory_uri() . '/logo.png') . '" alt="">';
?>
<main class="rn-main">
  <section class="rn-m">
    <canvas class="rn-wv" id="rnWave" aria-hidden="true"></canvas>
    <?php sada_rn_stage(esc_html(get_the_title()), sada_opt('mushaf_sub'), $logo); ?>
    <div class="rn-pn">
      <div class="rn-bk rn-bk-glow" aria-hidden="true"></div><div class="rn-gl" aria-hidden="true"><i></i></div><div class="rn-bk" aria-hidden="true"></div>
      <div class="rn-top">
<?php else : ?>
<main class="page mushaf-page">
  <div class="wrap">
    <!-- الشعار بنفس تأثير الرئيسية. لاستبداله: الصورة البارزة لهذه الصفحة، وإن لم توجد فشعار القالب -->
    <div class="visual mushaf-visual" aria-hidden="true">
      <div class="ring"></div><div class="ring"></div><div class="ring"></div>
      <?php if (has_post_thumbnail()) :
          echo get_the_post_thumbnail(null, 'medium', ['class' => 'hero-logo', 'alt' => '', 'loading' => 'eager']);
      else : ?>
        <img class="hero-logo" src="<?php echo esc_url(get_template_directory_uri() . '/logo.png'); ?>" alt="">
      <?php endif; ?>
    </div>

    <div class="mushaf-head">
      <h1><?php the_title(); ?></h1>
    </div>

<?php endif; ?>
    <?php if ($first) : ?>
      <?php
        /* قائمتان متجاورتان: القرّاء (الأولى) ثم نوع المصحف (الثانية، بعرض كلمتها).
           النوع خاصية في السورة؛ كل قارئ يحمل أنواعه في data-types، وتُعرض أنواع القارئ المختار فقط. */
        $type_labels = sada_mushaf_type_labels();
        $rtypes = [];
        $all_types = sada_all_reciter_types();
        foreach ($reciters as $t) $rtypes[$t->term_id] = isset($all_types[$t->term_id]) ? $all_types[$t->term_id] : [];
        $first_types = $rtypes[$first->term_id];
        $first_type  = $first_types ? $first_types[0] : '';
        $show_types  = $first_types && $first_types !== ['none'];
      ?>
      <div class="mushaf-picks" id="mushafPick" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
        <div class="mushaf-pick mushaf-pick-name" id="mushafPickName">
          <button type="button" class="mushaf-dd-btn" id="mushafBtn" aria-haspopup="listbox" aria-expanded="false" aria-controls="mushafList">
            <span class="mushaf-lab" id="mushafBtnLabel"><?php echo esc_html($first->name); ?></span>
            <svg class="mushaf-chev" width="14" height="9" viewBox="0 0 14 9" fill="none" aria-hidden="true"><path d="M1 1.5l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
          <ul class="mushaf-dd-list" id="mushafList" role="listbox" aria-label="اختر القارئ">
            <?php foreach ($reciters as $i => $t) : ?>
              <li role="option" tabindex="-1" data-term="<?php echo (int) $t->term_id; ?>" data-types="<?php echo esc_attr(implode(',', $rtypes[$t->term_id])); ?>" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>"><?php echo esc_html($t->name); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="mushaf-pick mushaf-pick-type" id="mushafPickType"<?php echo $show_types ? '' : ' hidden'; ?>>
          <button type="button" class="mushaf-dd-btn" id="mushafTypeBtn" aria-haspopup="listbox" aria-expanded="false" aria-controls="mushafTypeList">
            <span class="mushaf-lab" id="mushafTypeLabel"><?php echo esc_html($first_type !== '' ? $type_labels[$first_type] : ''); ?></span>
            <svg class="mushaf-chev" width="14" height="9" viewBox="0 0 14 9" fill="none" aria-hidden="true"><path d="M1 1.5l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
          <ul class="mushaf-dd-list" id="mushafTypeList" role="listbox" aria-label="نوع المصحف">
            <?php foreach ($type_labels as $k => $label) : ?>
              <li role="option" tabindex="-1" data-type="<?php echo esc_attr($k); ?>" aria-selected="<?php echo $first_type === $k ? 'true' : 'false'; ?>"<?php echo in_array($k, $first_types, true) ? '' : ' hidden'; ?>><?php echo esc_html($label); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <p class="mushaf-msg" id="mushafMsg" role="status" hidden></p>

      <?php if ($rn) : sada_rn_tools(sada_rn_hint('sada_rn_findq', 'اسم السورة أو رقمها'), false); ?>
      </div>
      <div class="rn-bd">
        <div class="ep-scroll" tabindex="0" role="region" aria-label="سور المصحف المختار">
          <div class="episodes" aria-live="polite">
            <?php sada_mushaf_cards($first->term_id, $first_type !== '' ? $first_type : null); ?>
          </div>
          <p class="rn-none" id="rnNone" role="status" hidden>لا نتيجة لهذا البحث. جرّب كلمة أخرى.</p>
        </div>
        <div class="rn-rail" id="rnRail" aria-hidden="true"></div>
      </div>
    </div>
  </section>
</main>
      <?php else : ?>
      <div class="mushaf-player" id="mushafPlayer">
        <div class="pcard">
          <?php get_template_part('player'); ?>
          <div class="pcard-list">
            <div class="ep-scroll" tabindex="0" role="region" aria-label="سور المصحف المختار">
              <div class="episodes" aria-live="polite">
                <?php sada_mushaf_cards($first->term_id, $first_type !== '' ? $first_type : null); ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

    <?php elseif (current_user_can('edit_posts')) : ?>
      <div class="notice">لا توجد مصاحف بعد. أضف القرّاء من المصاحف الصوتية ← القرّاء، ثم أضف سور كل قارئ من «الإذاعة ← إضافة». (تظهر هذه الرسالة لفريق الموقع فقط، لا للزوار)</div>
    <?php else : ?>
      <div class="notice">لا توجد مصاحف بعد.</div>
    <?php endif; ?>
<?php if (!$rn) : ?>
  </div>
</main>
<?php endif; ?>
<?php get_footer(); ?>

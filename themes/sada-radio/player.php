<?php
if (!sada_has_player()) return;
?>
<!-- مشغّل واحد للصفحة كلها: عنصر audio وحيد، لا يُحمَّل منه شيء قبل أن يضغط الزائر تشغيل -->
<audio id="sadaAudio" preload="none"></audio>
<section class="player-sec" id="player">
  <div class="wrap">
    <div class="dock" id="dock" role="region" aria-label="مشغل الحلقات"
         data-station="<?php echo esc_attr(sada_opt('station')); ?>"
         data-logo="<?php echo esc_url(get_template_directory_uri() . '/logo.png'); ?>"
         data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
      <div class="dock-embed" id="dockEmbed"></div>
      <div class="dock-inner">
        <div class="dock-info">
          <div class="dock-title" id="dockTitle"></div>
          <div class="dock-sub" id="dockSub"></div>
        </div>

        <div class="dock-ctrl">
          <button type="button" class="ctl" data-act="prev" aria-label="الحلقة السابقة"><?php echo sada_icon('prev'); ?></button>
          <button type="button" class="ctl skip" data-act="back" aria-label="رجوع 15 ثانية"><?php echo sada_icon('back'); ?></button>
          <button type="button" class="ctl main" data-act="toggle" aria-label="تشغيل أو إيقاف"><?php echo sada_icon('play') . sada_icon('pause'); ?></button>
          <button type="button" class="ctl skip" data-act="fwd" aria-label="تقديم 15 ثانية"><?php echo sada_icon('fwd'); ?></button>
          <button type="button" class="ctl" data-act="next" aria-label="الحلقة التالية"><?php echo sada_icon('next'); ?></button>
        </div>

        <div class="dock-seek">
          <span class="t" id="tCur">0:00</span>
          <div class="wave" id="wave" role="slider" tabindex="0" aria-label="موضع التشغيل" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0">
            <div class="wave-layer wave-base" id="waveBase"></div>
            <div class="wave-layer wave-fill" id="waveFill"></div>
            <div class="wave-head"></div>
            <div class="wave-tip" id="waveTip"></div>
          </div>
          <span class="t" id="tDur">--:--</span>
        </div>

        <div class="dock-extra">
          <button type="button" class="ctl speed" data-act="speed" id="speedBtn" aria-label="سرعة التشغيل">1×</button>
          <?php if (sada_rn_page()) : /* العشوائي مكانه مع القائمة */ ?>
          <div class="rn-nap">
            <button type="button" class="ctl rn-slp" id="rnSleep" aria-pressed="false" aria-haspopup="menu" aria-expanded="false" aria-controls="rnNaps" aria-label="مؤقت النوم" title="مؤقت النوم"><?php echo sada_icon('moon'); ?><span></span></button>
            <div class="rn-naps" id="rnNaps" role="menu" aria-label="مؤقت النوم" dir="rtl" hidden>
              <strong>إيقاف الصوت بعد</strong>
              <?php foreach (['15' => '15 دقيقة', '30' => '30 دقيقة', '60' => '60 دقيقة', 'end' => sada_is_mushaf_page() ? 'نهاية السورة' : 'نهاية المقطع'] as $nap => $label) : ?>
              <button type="button" role="menuitemradio" aria-checked="false" data-nap="<?php echo esc_attr($nap); ?>"><?php echo esc_html($label); ?></button>
              <?php endforeach; ?>
              <button type="button" role="menuitem" class="off" data-nap="0" hidden>إلغاء المؤقت</button>
            </div>
          </div>
          <?php else : ?>
          <button type="button" class="ctl shuffle" data-act="shuffle" id="shuffleBtn" aria-pressed="true" aria-label="تشغيل عشوائي" title="تشغيل عشوائي"><?php echo sada_icon('shuffle'); ?></button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

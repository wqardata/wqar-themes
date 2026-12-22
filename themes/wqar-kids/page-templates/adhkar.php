<?php
/* Template Name: الأذكار */
if (!defined('ABSPATH')) exit;
get_header();
$a = wk_settings()['adhkar'];
// تُعرض أذكار الوقت الحالي فقط، ويحدده متصفح الزائر بتوقيت جهازه وأوقات الأذكار في اللوحة
// (الصباح: من أذان الفجر إلى قبل الظهر بربع ساعة، والمساء: من أذان العصر إلى أذان العشاء).
// خارج الوقتين تظهر رسالة بموعد الأذكار التالية.
$labels = ['morning' => 'أذكار الصباح', 'evening' => 'أذكار المساء'];
?>
<div class="wk-page">
    <h1 class="page-title" data-adhkar-title>الأذكار</h1>
    <div class="adhkar-page" data-wk-adhkar-page>
        <p class="adhkar__wait" data-adhkar-wait>جارٍ التحميل…</p>
        <div class="adhkar__off" data-adhkar-off hidden>
            <p class="adhkar__off-title">ليس الآن وقت الأذكار</p>
            <p class="adhkar__off-next" data-adhkar-next></p>
        </div>
        <?php foreach ($labels as $kind => $label) : ?>
        <section class="adhkar" data-wk-adhkar="<?php echo esc_attr($kind); ?>" data-label="<?php echo esc_attr($label); ?>" aria-label="<?php echo esc_attr($label); ?>" hidden>
            <noscript><h2><?php echo esc_html($label); ?></h2></noscript>
            <?php if (!$a[$kind]) : ?>
                <p class="empty">لا توجد <?php echo esc_html($label); ?> حاليًا.</p>
            <?php else : ?>
                <div class="adhkar__head"><p class="adhkar__progress" data-wk-adhkar-progress aria-live="polite"></p><div class="adhkar__bar" aria-hidden="true"><i data-wk-adhkar-bar></i></div><button type="button" class="adhkar__full" data-wk-adhkar-full hidden>عرض بملء الشاشة</button></div>
                <?php foreach ($a[$kind] as $d) : ?>
                    <article class="dhikr" data-id="<?php echo esc_attr($d['id']); ?>" data-repeat="<?php echo esc_attr($d['repeat']); ?>">
                        <p class="dhikr__text"><?php echo nl2br(esc_html($d['text'])); ?></p>
                        <?php if ($d['note']) : ?><p class="dhikr__note"><?php echo esc_html($d['note']); ?></p><?php endif; ?>
                        <button class="dhikr__count" type="button" aria-label="اضغط مع كل مرة"><span data-left><?php echo esc_html(number_format_i18n($d['repeat'])); ?></span><small>اضغط مع كل مرة</small></button>
                    </article>
                <?php endforeach; ?>
                <p class="adhkar__done" data-wk-adhkar-done hidden>أتممت <?php echo esc_html($label); ?>. تقبّل الله منك.</p>
                <button class="btn btn--ghost" type="button" data-wk-adhkar-reset>ابدأ من جديد</button>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>
        <noscript><style>.adhkar[hidden]{display:block!important}.adhkar__wait{display:none}</style></noscript>
    </div>
</div>
<?php get_footer();

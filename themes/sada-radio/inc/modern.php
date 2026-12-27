<?php
/**
 * الشكل الجديد لصفحتي الإذاعة والمصحف الصوتي: شاشة واحدة لا تطول، فيها الميكروفون وموجة الصوت والمشغّل،
 * وبجانبها (وتحتها على الجوال) القائمة كلها تتحرك داخل لوحها.
 * - العناصر نفسها ومشغّل واحد (main.js) في الشكلين، فالمحفوظ في متصفح الزائر يبقى كما هو.
 * - المفتاح في اللوحة: الصفحة الرئيسية ← أقسام الصفحة الرئيسية ← «الشكل الجديد». إيقافه يعيد الشكل السابق كله.
 * - assets/rn.css للشكل، وassets/rn.js للموجة والبحث والطيّ ومسطرة الأرقام ومؤقت النوم.
 */
if (!defined('ABSPATH')) exit;

function sada_rn_on() { return (bool) get_theme_mod('sada_rn', true); }
/* هل الصفحة المعروضة من صفحتي الشكل الجديد؟ */
function sada_rn_page() { return sada_rn_on() && (is_front_page() || sada_is_mushaf_page()); }

add_filter('body_class', function ($c) {
    if (sada_rn_page()) $c[] = 'rn';
    return $c;
});

add_action('wp_enqueue_scripts', function () {
    if (!sada_rn_page()) return;
    $v = wp_get_theme()->get('Version');
    $u = get_template_directory_uri() . '/assets/';
    wp_enqueue_style('sada-rn', $u . 'rn.css', ['sada-style'], $v);
    wp_enqueue_script('sada-rn', $u . 'rn.js', ['sada-main'], $v, true);
}, 11);

/* «العنوان – القارئ» يصير سطرين: العنوان، ثم القارئ مع التصنيف والمدة */
function sada_rn_lines($title, $meta) {
    $title = html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8');
    $by = '';
    if (preg_match('/^(.+\S)\s+[–—-]\s+(\S.*)$/u', $title, $m)) { $title = $m[1]; $by = $m[2]; }
    $meta = preg_replace('/(?<!\d)([3-9]|10) دقيقة/u', '$1 دقائق', (string) $meta);
    return [$title, implode(' · ', array_filter([$by, $meta]))];
}

/* التبديل بين الإذاعة والمصحف الصوتي في الترويسة */
function sada_rn_switch() {
    $m = array_keys(sada_mushaf_page_urls());
    $label = trim((string) get_theme_mod('sada_rn_home', 'الإذاعة'));
    if (!$m || $label === '') return '';
    $on = sada_is_mushaf_page();
    $a  = function ($url, $text, $cur) {
        return '<a href="' . esc_url($url) . '"' . ($cur ? ' aria-current="page"' : '') . '>' . esc_html($text) . '</a>';
    };
    return '<nav class="rn-sw" aria-label="الإذاعة والمصحف">' . $a(home_url('/'), $label, !$on) . $a(get_permalink($on ? get_queried_object_id() : $m[0]), get_the_title($on ? get_queried_object_id() : $m[0]), $on) . '</nav>';
}

/* الميكروفون والعنوان والمشغّل */
function sada_rn_stage($title, $text, $logo) { ?>
  <div class="rn-st rn-idle" id="rnStage">
    <?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput -- وسم صورة مُهرّب من المستدعي ?>
    <div class="rn-hello">
      <?php if (is_front_page() && sada_opt('tag') !== '') : ?><span class="tag"><?php echo esc_html(sada_opt('tag')); ?></span><?php endif; ?>
      <h1><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput -- مُهرّب من المستدعي ?></h1>
      <?php if ($text !== '') : ?><p><?php echo esc_html($text); ?></p><?php endif; ?>
      <?php if (sada_opt('listen_btn') !== '') : ?><button type="button" class="btn btn-primary rn-start" data-sada-start><?php echo sada_icon('play') . esc_html(sada_opt('listen_btn')); ?></button><?php endif; ?>
    </div>
    <?php get_template_part('player'); ?>
  </div>
  <?php /* من استمع من قبل يجد مشغّله جاهزًا عند موضع توقفه، ومن يزور أول مرة يرى الاسم وزر البدء. هنا لا في آخر الصفحة كي لا يتبدّل أمام عينيه */ ?>
  <script data-no-optimize="1" data-cfasync="false">(function(){var s=document.getElementById('rnStage');try{var v=JSON.parse(localStorage.getItem('sada:last:<?php echo sada_is_mushaf_page() ? 'q' : 'r'; ?>'));if(v&&v.id)s.classList.remove('rn-idle')}catch(e){}if(!s.querySelector('.rn-start'))s.classList.remove('rn-idle')})();</script>
<?php }

/* سطر البحث أعلى القائمة، ومعه زر الترتيب العشوائي في الرئيسية */
function sada_rn_tools($hint, $shuffle) { ?>
  <div class="rn-tools">
    <label class="rn-q"><?php echo sada_icon('find'); ?><input type="search" id="rnFind" autocomplete="off" placeholder="<?php echo esc_attr($hint); ?>" aria-label="<?php echo esc_attr($hint); ?>"></label>
    <?php if ($shuffle) : ?><button type="button" class="ctl shuffle" data-act="shuffle" id="shuffleBtn" aria-pressed="true" aria-label="تشغيل عشوائي" title="تشغيل عشوائي"><?php echo sada_icon('shuffle'); ?></button><?php endif; ?>
  </div>
<?php }

add_action('customize_register', function ($wp) {
    $wp->add_setting('sada_rn', ['default' => true, 'sanitize_callback' => function ($v) { return (bool) $v; }]);
    $wp->add_control('sada_rn', ['label' => 'الشكل الجديد للإذاعة والمصحف الصوتي (أوقفه ليعود الشكل السابق كله)', 'section' => 'sada_blocks', 'type' => 'checkbox', 'priority' => 1]);
    $txt = [
        'sada_rn_home'  => ['الإذاعة', 'الشكل الجديد: اسم رابط الإذاعة أعلى الصفحة، بجانب رابط المصحف (إن تُرك فارغًا اختفى الرابطان)'],
        'sada_rn_find'  => ['ابحث في المقاطع', 'الشكل الجديد: عبارة البحث في قائمة الإذاعة'],
        'sada_rn_findq' => ['اسم السورة أو رقمها', 'الشكل الجديد: عبارة البحث في قائمة المصحف'],
    ];
    foreach ($txt as $id => $x) {
        $wp->add_setting($id, ['default' => $x[0], 'sanitize_callback' => 'sanitize_text_field']);
        $wp->add_control($id, ['label' => $x[1], 'section' => 'sada_blocks', 'type' => 'text', 'priority' => 2]);
    }
}, 20);
function sada_rn_hint($k, $def) { $v = trim((string) get_theme_mod($k, $def)); return $v !== '' ? $v : $def; }

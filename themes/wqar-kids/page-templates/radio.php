<?php
/* Template Name: الإذاعة */
if (!defined('ABSPATH')) exit;
get_header();
$radio = wk_setting('radio', 'items', []);
?>
<div class="wk-page">
<?php if (!$radio) : ?>
    <div class="empty"><h1>إذاعة</h1><p>لا توجد أناشيد حاليًا، وسنضيفها قريبًا.</p><?php if (current_user_can('manage_options')) : ?><p><a class="btn" href="<?php echo esc_url(wk_lwha_url('radio')); ?>">أضف الأناشيد</a></p><?php endif; ?></div>
<?php else : ?>
    <section class="radio" aria-labelledby="radio-h">
        <h1 id="radio-h" class="page-title">إذاعة</h1>
        <div data-wk-radio><p class="empty" role="status">جارٍ التحميل…</p></div>
    </section>
<?php endif; ?>
</div>
<?php get_footer();

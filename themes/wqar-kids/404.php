<?php
if (!defined('ABSPATH')) exit;
get_header(); ?>
<div class="wrap empty-state">
    <h1 class="page-title">لم نجد هذه الصفحة</h1>
    <p>ربما نُقل الرابط أو حُذف. جرّب البحث أو ارجع إلى الرئيسية.</p>
    <p><a class="btn" href="<?php echo esc_url(home_url('/')); ?>">إلى الرئيسية</a></p>
</div>
<?php get_footer();

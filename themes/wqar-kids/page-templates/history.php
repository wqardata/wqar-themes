<?php
/* Template Name: سجل المشاهدة */
if (!defined('ABSPATH')) exit;
get_header(); ?>
<div class="wk-page">
    <h1 class="page-title">سجل المشاهدة</h1><div class="history-bar"><button class="btn btn--ghost btn--sm" type="button" data-wk-history-clear hidden>مسح السجل</button></div>
    <p class="lead">السجل محفوظ في هذا الجهاز فقط.</p>
    <ul class="grid" data-wk-history></ul>
    <p class="empty" data-wk-history-empty hidden>لم تشاهد شيئًا بعد على هذا الجهاز.</p>
</div>
<?php get_footer();

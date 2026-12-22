<?php
/* Template Name: مواقيت الصلاة */
if (!defined('ABSPATH')) exit;
get_header(); ?>
<div class="wk-page">
    <h1 class="page-title">مواقيت الصلاة</h1>
    <div class="prayer" data-wk-prayer>
        <div class="prayer__next"><p data-wk-next-label>الصلاة القادمة</p><p class="prayer__count" data-wk-next-count>--:--:--</p></div>
        <p class="prayer__day" data-wk-prayer-day></p>
        <ol class="prayer__list" data-wk-prayer-list></ol>
        <p class="prayer__loc" data-wk-prayer-loc></p>
        <button class="btn btn--ghost" type="button" data-wk-locate>استعمل موقعي الحالي</button>
        <p class="prayer__hint">المواقيت تقريبية وتُحسب في جهازك حسب موقعك؛ قارنها بتقويم مسجدك.</p>
    </div>
</div>
<?php get_footer();

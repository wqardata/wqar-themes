<?php if (!defined('ABSPATH')) exit; $wk_nav = wk_nav_items(); ?>
</main>

<nav class="bottom" aria-label="التنقل السريع" style="grid-template-columns:repeat(<?php echo max(1, count($wk_nav)); ?>,1fr)">
    <?php wk_navlinks($wk_nav, 24); ?>
</nav>
<div id="wk-layer"></div>
<?php wp_footer(); ?>
</body>
</html>

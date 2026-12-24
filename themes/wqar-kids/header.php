<?php if (!defined('ABSPATH')) exit;
$wk_logo = has_custom_logo() ? wp_get_attachment_image_src(get_theme_mod('custom_logo'), 'full') : false;
$wk_site = wk_settings()['site'];
$wk_nav = wk_nav_items();
$wk_more = wk_more_items();
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if (!empty($wk_site['splash'])) :
    // شاشة الشعار (Splash.tsx): في أول HTML كي لا يومض المحتوى، ومرة واحدة لكل فتح للموقع (لا عند التنقل بين صفحاته).
    $sp = $wk_site['splashCfg'];
    $spImg = $sp['imageUrl'] ?: WK_URI . '/assets/images/splash.png';
    $spStyle = '--sp-total:' . (float) $sp['duration'] . 's;' . ($sp['bg'] ? 'background:' . $sp['bg'] . ';' : '');
    ?>
<div class="splash" id="wk-splash" data-out="<?php echo esc_attr($sp['out']); ?>" style="<?php echo esc_attr($spStyle); ?>" aria-hidden="true">
    <div class="splash-exit"><div class="splash-brand brand" data-in="<?php echo esc_attr($sp['anim']); ?>" style="font-size:<?php echo (int) round($wk_site['brandSize'] * 1.8); ?>px">
        <div class="splash-motion" data-motion="<?php echo esc_attr($sp['motion']); ?>"><img data-src="<?php echo esc_url($spImg); ?>" alt="" class="brand-logo" style="height:<?php echo (int) $sp['size']; ?>px"></div>
        <?php if (!empty($sp['showName'])) : ?><span class="brand-name"><?php bloginfo('name'); ?></span><?php endif; ?>
    </div></div>
</div>
<script>(function(){var s=document.getElementById("wk-splash");if(!s)return;var seen=false;try{seen=sessionStorage.getItem("wk-splash")==="1";sessionStorage.setItem("wk-splash","1")}catch(e){}if(seen){s.remove();return}var im=s.querySelector("img[data-src]");if(im)im.src=im.getAttribute("data-src");setTimeout(function(){s.remove()},<?php echo (int) round($sp['duration'] * 1000) + 100; ?>)})();</script>
<?php endif; ?>
<a class="skip" href="#main">تخطَّ إلى المحتوى</a>
<header class="top">
    <button type="button" class="side-toggle" data-wk-side aria-label="طيّ القائمة الجانبية" aria-expanded="true" aria-controls="side-nav" title="طيّ القائمة"><?php echo wk_icon('menu', 22); ?></button>
    <a href="<?php echo esc_url(home_url('/')); ?>" class="brand" rel="home" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
        <?php if ($wk_logo) printf('<img src="%s" alt="" class="brand-logo" style="height:%dpx">', esc_url($wk_logo[0]), (int) $wk_site['logoHeight']); ?>
        <?php if (!$wk_logo || $wk_site['showName']) : ?><span class="brand-name"><?php bloginfo('name'); ?></span><?php endif; ?>
    </a>
    <form class="search" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get">
        <label for="site-q" class="search-ico"><?php echo wk_icon('search', 18); ?></label>
        <input type="search" id="site-q" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="ابحث عن مجموعة أو حلقة" aria-label="بحث" enterkeyhint="search" autocomplete="off">
    </form>
    <?php if (current_user_can('edit_posts')) : ?>
        <a href="<?php echo esc_url(wk_lwha_url()); ?>" class="logout" aria-label="لوحة التحكم" title="لوحة التحكم"><?php echo wk_icon('gear', 20); ?></a>
    <?php endif; ?>
    <button type="button" class="bell" data-wk-bell aria-label="الإشعارات" title="الإشعارات" aria-haspopup="dialog" aria-expanded="false"><?php echo wk_icon('bell', 20); ?><span class="bell-n" aria-hidden="true" hidden></span></button>
    <?php if (is_user_logged_in()) : ?>
        <?php // أيقونة القائمة نفسها التي يراها الزائر (كانت صورة الحساب تحلّ محلها للمسجّلين فتختفي الأيقونة؛
              // والموقع لا حسابات فيه إلا للمشرفين). القائمة تبقى فيها أزرار الحساب للمسجّل. ?>
        <button type="button" class="login login--icon" data-wk-acct aria-label="الحساب والمزيد" title="القائمة" aria-haspopup="dialog" aria-expanded="false"><?php echo wk_icon('menu', 20); ?></button>
    <?php else : ?>
        <button type="button" class="login login--icon" data-wk-acct aria-label="القائمة" aria-haspopup="dialog" aria-expanded="false" title="القائمة"><?php echo wk_icon('menu', 20); ?></button>
    <?php endif; ?>
</header>

<div class="acct-layer" data-wk-acct-layer hidden>
    <div class="acct-backdrop" data-wk-acct-close></div>
    <div class="acct-menu" role="dialog" aria-modal="true" aria-label="<?php echo is_user_logged_in() ? 'الحساب والمزيد' : 'القائمة'; ?>">
        <button type="button" class="acct-close" data-wk-acct-close aria-label="إغلاق"><?php echo wk_icon('close', 20); ?></button>
        <?php if (is_user_logged_in()) : ?>
        <div class="acct-actions">
            <a href="<?php echo esc_url(get_edit_profile_url()); ?>" class="acct-btn acct-btn--primary">حسابي</a>
            <?php if (current_user_can('edit_posts')) : ?><a href="<?php echo esc_url(wk_lwha_url()); ?>" class="acct-btn">لوحة التحكم</a><?php endif; ?>
            <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="acct-btn">تسجيل الخروج</a>
        </div>
        <?php endif; ?>
        <button type="button" class="acct-btn" data-wk-install hidden>ثبّت التطبيق</button>
        <div class="acct-mode" role="radiogroup" aria-label="لون العرض">
            <span>لون العرض</span>
            <div class="seg">
                <button type="button" role="radio" data-mode="system" aria-label="حسب الجهاز" title="حسب الجهاز"><?php echo wk_icon('monitor', 20); ?></button>
                <button type="button" role="radio" data-mode="light" aria-label="فاتح" title="فاتح"><?php echo wk_icon('sun', 20); ?></button>
                <button type="button" role="radio" data-mode="dark" aria-label="داكن" title="داكن"><?php echo wk_icon('moon', 20); ?></button>
            </div>
        </div>
        <?php if ($wk_more) : ?>
        <div class="acct-more"><hr><?php wk_navlinks($wk_more); ?></div>
        <?php endif; ?>
    </div>
</div>

<nav class="side" id="side-nav" aria-label="القائمة الرئيسية">
    <?php wk_navlinks($wk_nav); ?>
    <?php if ($wk_more) : ?><div class="side-more"><?php if ($wk_nav) echo '<hr>'; wk_navlinks($wk_more); ?></div><?php endif; ?>
</nav>

<main class="main" id="main" tabindex="-1">

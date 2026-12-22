<?php
/**
 * قالب «عالم الصغار» — نقل موقع wqar.kids إلى ووردبريس.
 * قالب مستقل بلا إضافات: الفيديوهات والمجموعات والتصنيفات والشورتس والإذاعة والأذكار والأذان والإشعارات.
 */

if (!defined('ABSPATH')) exit;

define('WK_DIR', get_template_directory());
define('WK_URI', get_template_directory_uri());

require WK_DIR . '/inc/site-core.php'; // التحديث والبريد وصفحة الإنقاذ وحماية الدخول
define('WK_VERSION', wq_theme_version()); // الرقم في style.css وحده
function wq_site_page() { return wk_lwha_url('theme'); }
function wq_site_mail_page() { return wk_lwha_url('mail'); }
require WK_DIR . '/inc/theme-download.php';
require WK_DIR . '/inc/protect.php';

require WK_DIR . '/inc/helpers.php';
require WK_DIR . '/inc/content.php';
require WK_DIR . '/inc/home.php';
require WK_DIR . '/inc/settings.php';
require WK_DIR . '/inc/look.php'; // شكل الموقع وألوانه
require WK_DIR . '/inc/setup.php';
require WK_DIR . '/inc/rest.php';
require WK_DIR . '/inc/redirects.php';
require WK_DIR . '/inc/slugs.php';
require WK_DIR . '/inc/lwha.php';
require WK_DIR . '/inc/pwa.php';
require WK_DIR . '/inc/privacy.php';
if (is_admin()) {
    require WK_DIR . '/inc/admin.php';
    wk_lwha_load();
    require WK_DIR . '/inc/import.php';
    require WK_DIR . '/inc/studio.php';
    require WK_DIR . '/inc/panel.php';
}

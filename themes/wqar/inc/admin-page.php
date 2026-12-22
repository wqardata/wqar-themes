<?php
if (!defined('ABSPATH')) exit;

/* ===== صفحة واحدة لإعدادات القالب خارج التخصيص: المظهر ← «إعدادات وقار» =====
   تبويب «فيديو Google Drive»: مفتاحا Drive API وأبعاد المشغّل واختبار المفتاح (الدالة في functions.php).
   تبويب «القالب والنسخ الاحتياطية»: تحميل القالب ونسخه المحفوظة واستعادتها (الدالة في inc/theme-download.php).
   كانتا صفحتين منفصلتين («وقار: مفتاح Drive» و«وقار: تحميل القالب»)؛ روابطهما القديمة تُحوَّل إلى التبويب المناسب. */

function wqar_admin_tabs() {
	return [
		'video' => ['فيديو Google Drive',          'wqar_admin_tab_video'],
		'theme' => ['القالب والنسخ الاحتياطية',    'wqar_admin_tab_theme'],
	];
}

add_action('admin_menu', function () {
	add_theme_page('إعدادات وقار', 'إعدادات وقار', 'manage_options', 'wqar-settings', function () {
		if (!current_user_can('manage_options')) return;
		$tabs = wqar_admin_tabs();
		$cur  = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'video';
		if (!isset($tabs[$cur])) $cur = 'video';
		echo '<div class="wrap" dir="rtl"><h1>إعدادات وقار</h1>';
		echo '<p>إعدادات القالب التي لا تحتاج معاينة. المظهر والألوان والنصوص من <a href="' . esc_url(admin_url('customize.php')) . '">المظهر ← تخصيص</a>.</p>';
		echo '<nav class="nav-tab-wrapper">';
		foreach ($tabs as $k => $t) {
			echo '<a class="nav-tab' . ($k === $cur ? ' nav-tab-active' : '') . '" href="' . esc_url(admin_url('themes.php?page=wqar-settings&tab=' . $k)) . '">' . esc_html($t[0]) . '</a>';
		}
		echo '</nav><div style="margin-top:16px">';
		if (is_callable($tabs[$cur][1])) call_user_func($tabs[$cur][1]);
		echo '</div><p style="color:#646970;margin-top:24px">إصدار القالب: ' . esc_html(wp_get_theme()->get('Version')) . '</p></div>';
	});
});

/* الروابط القديمة: صفحتان مخفيتان (مسجّلتان لتمرّ صلاحية الوصول، ومحذوفتان من القائمة) تحوّلان إلى التبويب المناسب */
add_action('admin_menu', function () {
	foreach (['wqar-drive-key' => 'video', 'wqar-theme-download' => 'theme'] as $slug => $tab) {
		$hook = add_theme_page('إعدادات وقار', 'إعدادات وقار', 'manage_options', $slug, '__return_null');
		remove_submenu_page('themes.php', $slug);
		add_action('load-' . $hook, function () use ($tab) {
			$args = ['page' => 'wqar-settings', 'tab' => $tab];
			foreach (['saved', 'td_error', 'td_msg'] as $k) {
				if (isset($_GET[$k])) $args[$k] = sanitize_key(wp_unslash($_GET[$k]));
			}
			wp_safe_redirect(add_query_arg($args, admin_url('themes.php')));
			exit;
		});
	}
}, 20);

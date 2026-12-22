<?php
if (!defined('ABSPATH')) exit;

/* ===== تحميل مباشر =====
   سمة download في HTML يتجاهلها المتصفح إن كان الملف من نطاق آخر أو يُعرض داخل المتصفح (PDF)،
   فيفتح في صفحة مستقلة. الحل: رابط من نفس الموقع يرسل الملف برأس «Content-Disposition: attachment».
   يعمل لملفات مكتبة الوسائط فقط؛ أي رابط خارجي يبقى كما هو. */

function wqar_dl_rel($url) {
	$up   = wp_get_upload_dir();
	/* ملف في موقع ووردبريس آخر له المسار نفسه /wp-content/uploads: ليس عندنا */
	$h    = preg_replace('/^www\./', '', strtolower((string) wp_parse_url($url, PHP_URL_HOST)));
	if ($h !== '' && $h !== preg_replace('/^www\./', '', strtolower((string) wp_parse_url($up['baseurl'], PHP_URL_HOST)))) return '';
	$path = rawurldecode((string) wp_parse_url($url, PHP_URL_PATH));
	$base = rawurldecode((string) wp_parse_url($up['baseurl'], PHP_URL_PATH));
	if ($base === '' || strpos($path, $base . '/') !== 0) return '';
	$rel = ltrim(substr($path, strlen($base)), '/');
	return (strpos($rel, '..') === false) ? $rel : '';
}

function wqar_dl_url($url) {
	$url = trim((string) $url);
	/* روابط Google Drive: رابط العرض (/view) يفتح صفحة درايف ولا يحمّل. نحوّله إلى رابط التنزيل المباشر،
	   فيصل الملف برأس attachment من جوجل ولا يمرّ عبر خادمك إطلاقًا. */
	$gid = function_exists('wqar_drive_id') ? wqar_drive_id($url) : '';
	if ($gid !== '') return 'https://drive.usercontent.google.com/download?id=' . rawurlencode($gid) . '&export=download&confirm=t';
	/* يمكن إيقاف التمرير عبر PHP (مثلًا بسبب ملفات ضخمة على استضافة محدودة): add_filter('wqar_force_download', '__return_false'); */
	if (!apply_filters('wqar_force_download', true)) return $url;
	$rel = wqar_dl_rel($url);
	if ($rel === '') return $url;
	return add_query_arg(['wqar_dl' => rawurlencode($rel), 'sig' => hash_hmac('sha256', $rel, wp_salt('auth'))], home_url('/'));
}

add_action('init', function () {
	if (!isset($_GET['wqar_dl'], $_GET['sig'])) return;
	$rel = rawurldecode(wp_unslash((string) $_GET['wqar_dl']));
	if (!hash_equals(hash_hmac('sha256', $rel, wp_salt('auth')), (string) $_GET['sig'])) wp_die('رابط غير صالح.', '', ['response' => 403]);
	$up   = wp_get_upload_dir();
	$base = realpath($up['basedir']);
	$file = realpath($up['basedir'] . '/' . $rel);
	if (!$base || !$file || strpos($file, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) wp_die('الملف غير موجود.', '', ['response' => 404]);
	$rp = str_replace('\\', '/', substr($file, strlen($base) + 1));
	if (preg_match('#(^|/)(\.[^/]*|wqar-theme-backups[^/]*|rewaq-theme-backups[^/]*)(/|$)#', $rp)) wp_die('الملف غير موجود.', '', ['response' => 404]); /* لا مجلدات النسخ الاحتياطية ولا الملفات المخفية */
	$ft   = wp_check_filetype($file);
	if (!$ft['type']) wp_die('نوع الملف غير مسموح.', '', ['response' => 403]); /* أنواع الملفات غير المعروفة لوردبريس (php وlog وغيرها) لا تُرسَل */
	$mime = $ft['type'];
	$name = basename($file);
	if (function_exists('set_time_limit')) @set_time_limit(0); /* ملف كبير مع اتصال بطيء لا ينقطع في منتصفه */
	while (ob_get_level()) { if (!@ob_end_clean()) break; }
	nocache_headers();
	header('Content-Type: ' . $mime);
	header('Content-Length: ' . filesize($file));
	header("Content-Disposition: attachment; filename=\"" . preg_replace('/[^\x20-\x7e]|["\\\\]/', '_', $name) . "\"; filename*=UTF-8''" . rawurlencode($name));
	header('X-Content-Type-Options: nosniff');
	readfile($file);
	exit;
}, 1);

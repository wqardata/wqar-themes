<?php
if (!defined('ABSPATH')) exit;

/* ===== تحميل القالب من لوحة التحكم =====
   المظهر ← «إعدادات وقار» ← تبويب «القالب والنسخ الاحتياطية» (inc/admin-page.php)
   يضغط القالب المثبَّت حاليًا (وهو آخر قالب تم رفعه) في ملف ZIP جاهز لإعادة الرفع،
   باسم يحمل رقم الإصدار مثل: wqar-theme-1_0_178.zip
   الصلاحية: مدير الموقع فقط + رمز أمان (nonce). */

function wqar_td_dir() {
	return untrailingslashit(get_template_directory());
}

/* قائمة ملفات القالب (مسار نسبي => مسار فعلي) مع استبعاد الملفات المخفية ونظام الإصدارات */
function wqar_td_files() {
	$root  = wqar_td_dir();
	$out   = [];
	$total = 0;
	if (!is_dir($root)) return [[], 0];
	$it = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
		RecursiveIteratorIterator::LEAVES_ONLY
	);
	foreach ($it as $f) {
		if (!$f->isFile()) continue;
		$rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
		if (preg_match('#(^|/)(\.git|\.svn|node_modules)(/|$)#', $rel) || preg_match('#(^|/)\.DS_Store$#', $rel)) continue;
		$out[$rel] = $f->getPathname();
		$total    += $f->getSize();
	}
	ksort($out);
	return [$out, $total];
}

function wqar_td_filename() {
	$ver = wp_get_theme(basename(wqar_td_dir()))->get('Version');
	$ver = $ver ? $ver : 'latest';
	return basename(wqar_td_dir()) . '-theme-' . str_replace('.', '_', preg_replace('/[^0-9A-Za-z.\-]/', '', $ver)) . '.zip';
}

/* بناء ملف ZIP مؤقت؛ يعيد مساره أو false */
function wqar_td_build() {
	list($files) = wqar_td_files();
	if (!$files) return false;
	$slug = basename(wqar_td_dir());
	$tmp  = wp_tempnam('wqar-theme.zip');
	if (!$tmp) return false;

	if (class_exists('ZipArchive')) {
		$zip = new ZipArchive();
		if ($zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) return false;
		$zip->addEmptyDir($slug);
		foreach ($files as $rel => $abs) $zip->addFile($abs, $slug . '/' . $rel);
		if (!$zip->close() || !wq_zip_ok($tmp, $slug)) { @unlink($tmp); return false; }
		return $tmp;
	}

	/* بديل عندما لا تتوفر ZipArchive: مكتبة PclZip المدمجة في ووردبريس */
	require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
	@unlink($tmp);
	$tmp = wp_tempnam('wqar-theme.zip');
	@unlink($tmp);
	$pcl = new PclZip($tmp);
	$res = $pcl->create(wqar_td_dir(), PCLZIP_OPT_REMOVE_PATH, dirname(wqar_td_dir()));
	return ($res === 0 || !file_exists($tmp)) ? false : $tmp;
}

/* تبويب «القالب والنسخ الاحتياطية» في صفحة «المظهر ← إعدادات وقار» (inc/admin-page.php) */
function wqar_admin_tab_theme() {
	{
		if (!current_user_can('manage_options')) return;
		$theme = wp_get_theme(basename(wqar_td_dir()));
		list($files, $size) = wqar_td_files();
		$url = wp_nonce_url(admin_url('admin-post.php?action=wqar_download_theme'), 'wqar_download_theme');

		echo '<div dir="rtl">';
		if (isset($_GET['td_error'])) echo '<div class="notice notice-error"><p>تعذّر إنشاء ملف الضغط على هذا الخادم. تأكد من توفر إضافة ZipArchive في PHP وصلاحية الكتابة في المجلد المؤقت.</p></div>';
		echo '<p>يحمّل هذا القسم آخر قالب تم رفعه وتفعيله على الموقع كملف ZIP جاهز لإعادة الرفع على أي موقع آخر أو للاحتفاظ بنسخة احتياطية.</p>';
		echo '<table class="widefat striped" style="max-width:520px"><tbody>';
		echo '<tr><th>اسم القالب</th><td>' . esc_html($theme->get('Name')) . '</td></tr>';
		echo '<tr><th>الإصدار</th><td dir="ltr" style="text-align:right">' . esc_html($theme->get('Version')) . '</td></tr>';
		echo '<tr><th>عدد الملفات</th><td>' . esc_html(number_format_i18n(count($files))) . '</td></tr>';
		echo '<tr><th>الحجم قبل الضغط</th><td>' . esc_html(size_format($size)) . '</td></tr>';
		echo '<tr><th>اسم الملف المحمَّل</th><td dir="ltr" style="text-align:right">' . esc_html(wqar_td_filename()) . '</td></tr>';
		echo '</tbody></table>';
		echo '<p style="margin-top:18px"><a href="' . esc_url($url) . '" class="button button-primary button-hero">⬇ تحميل القالب (ZIP)</a></p>';

		/* آخر 3 نسخ محفوظة */
		if (class_exists('ZipArchive')) wqar_td_snapshot();
		$baks   = wqar_td_backups();
		$active = (string) get_option('wqar_td_active_file', '');
		$msg    = isset($_GET['td_msg']) ? sanitize_key(wp_unslash($_GET['td_msg'])) : '';
		echo '<hr style="margin:28px 0"><h2>آخر ' . (int) WQAR_TD_KEEP . ' نسخ محفوظة</h2>';
		echo '<p>يحتفظ الموقع تلقائيًا بنسخة من القالب الحالي ونسختين قبله، وتتجدد عند أي تعديل في ملفات القالب. تُحذف الأقدم نهائيًا. إن حدث خلل بعد رفع تحديث، حمّل نسخة سابقة أو استعدها مباشرة.</p>';
		if ($msg === 'restored') echo '<div class="notice notice-success inline"><p>تمت استعادة النسخة المختارة. تأكد من الموقع الآن.</p></div>';
		elseif ($msg === 'failed') echo '<div class="notice notice-error inline"><p>تعذّرت استعادة النسخة. حمّلها وارفعها يدويًا من المظهر ← قوالب.</p></div>';
		if (!class_exists('ZipArchive')) {
			echo '<div class="notice notice-warning inline"><p>إضافة ZipArchive غير مفعّلة في خادم PHP، فلا تُحفظ نسخ احتياطية. تواصل مع الاستضافة لتفعيلها.</p></div>';
		} elseif ($baks) {
			echo '<table class="widefat striped" style="max-width:760px"><thead><tr><th>الحالة</th><th>الإصدار</th><th>تاريخ الحفظ</th><th>الحجم</th><th>إجراءات</th></tr></thead><tbody>';
			foreach ($baks as $b) {
				$dl = wp_nonce_url(admin_url('admin-post.php?action=wqar_backup_dl&file=' . rawurlencode($b['file'])), 'wqar_backup');
				$rs = wp_nonce_url(admin_url('admin-post.php?action=wqar_backup_restore&file=' . rawurlencode($b['file'])), 'wqar_backup');
				$is = ($b['file'] === $active);
				echo '<tr><td>' . ($is ? '<strong>الحالية (المفعّلة)</strong>' : 'سابقة') . '</td>'
					. '<td dir="ltr" style="text-align:right">' . esc_html($b['ver'] !== '' ? $b['ver'] : '—') . '</td>'
					. '<td>' . esc_html(wp_date('Y/m/d - H:i', $b['time'])) . '</td>'
					. '<td>' . esc_html(size_format($b['size'])) . '</td><td>'
					. '<a class="button" href="' . esc_url($dl) . '">تحميل</a> '
					. ($is ? '' : '<a class="button" href="' . esc_url($rs) . '" onclick="return confirm(\'استعادة هذه النسخة؟ ستُستبدل ملفات القالب الحالية بها.\');">استعادة</a>')
					. '</td></tr>';
			}
			echo '</tbody></table>';
			echo '<p class="description">مكان الحفظ على الخادم: <code dir="ltr">wp-content/uploads/' . esc_html(basename(wqar_td_bdir())) . '</code> (اسم المجلد عشوائي عمدًا فلا يُخمَّن؛ لا تنشره)</p>';
		} else {
			echo '<p>لا توجد نسخ محفوظة بعد.</p>';
		}
		echo '</div>';
	}
}

add_action('admin_post_wqar_download_theme', function () {
	if (!current_user_can('manage_options')) wp_die('غير مصرّح', '', ['response' => 403]);
	check_admin_referer('wqar_download_theme');

	if (function_exists('set_time_limit')) @set_time_limit(300);
	$zip = wqar_td_build();
	if (!$zip) wq_back(false, 'تعذّر إنشاء ملف القالب: قد تكون مساحة الاستضافة ممتلئة. أعد المحاولة، فإن تكرر الخطأ فراجع الاستضافة.');
	wq_send_file($zip, wqar_td_filename(), true);
	wq_back(false, 'تعذّر قراءة ملف القالب بعد إنشائه. أعد المحاولة.');
});

/* ===== النسخ الاحتياطية: آخر 3 نسخ فقط =====
   تُحفظ نسخة ZIP من القالب الحالي داخل مجلد uploads/wqar-theme-backups-<عشوائي> عند أي تغيّر في ملفاته،
   ويُحذف نهائيًا كل ما زاد على أحدث WQAR_TD_KEEP نسخ. */
define('WQAR_TD_KEEP', 3); /* العدد كله، والنسخة العاملة منه */

/* اسم المجلد يحمل جزءًا عشوائيًا محفوظًا في الإعدادات: ملف .htaccess لا يعمل إلا على Apache،
   وعلى Nginx وغيره قد يُقرأ المجلد مباشرة، فلا يُعرف مكانه إلا من لوحة التحكم.
   النسخ الموجودة في المجلد القديم (بلا جزء عشوائي) تُنقل إليه تلقائيًا مرة واحدة. */
function wqar_td_bdir() {
	static $dir = null;
	if ($dir !== null) return $dir;
	$u    = wp_upload_dir(null, false);
	$base = untrailingslashit($u['basedir']);
	$key  = (string) get_option('wqar_td_bdir_key', '');
	if (!preg_match('/^[a-f0-9]{24}$/', $key)) {
		$key = bin2hex(random_bytes(12));
		update_option('wqar_td_bdir_key', $key, false);
	}
	$dir = $base . '/wqar-theme-backups-' . $key;
	$old = $base . '/wqar-theme-backups';
	if (is_dir($old) && !is_dir($dir)) @rename($old, $dir);
	return $dir;
}

function wqar_td_prepare_dir() {
	$dir = wqar_td_bdir();
	if (!is_dir($dir)) wp_mkdir_p($dir);
	if (!is_dir($dir)) return false;
	if (!file_exists($dir . '/index.php')) @file_put_contents($dir . '/index.php', "<?php // Silence is golden.\n");
	if (!file_exists($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n");
	if (!file_exists($dir . '/web.config')) @file_put_contents($dir . '/web.config', "<?xml version=\"1.0\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n"); /* خوادم IIS */
	return $dir;
}

/* بصمة الملفات: تتغير عند تعديل أي ملف أو إضافته أو حذفه */
function wqar_td_signature($files) {
	$parts = [];
	foreach ($files as $rel => $abs) $parts[] = $rel . '|' . (int) @filemtime($abs) . '|' . (int) @filesize($abs);
	return md5(implode("\n", $parts));
}

/* قائمة النسخ المحفوظة، الأحدث أولًا */
function wqar_td_backups() {
	$out = [];
	foreach ((array) glob(wqar_td_bdir() . '/wqbk-*.zip') as $path) {
		$name = basename($path);
		$ver  = preg_match('/^wqbk-\d{8}-\d{6}-([^-]*)-[a-f0-9]{8,32}\.zip$/', $name, $m) ? $m[1] : '';
		$out[] = ['file' => $name, 'path' => $path, 'time' => (int) filemtime($path), 'size' => (int) filesize($path), 'ver' => $ver];
	}
	usort($out, function ($a, $b) { return $b['time'] === $a['time'] ? strcmp($b['file'], $a['file']) : $b['time'] - $a['time']; });
	return $out;
}

/* يبقي أحدث WQAR_TD_KEEP نسخ ويحذف الأقدم نهائيًا، ولا يحذف أبدًا النسخة المفعّلة حاليًا (ومنها المستعادة من صفحة الإنقاذ) */
function wqar_td_prune() {
	$asked  = wq_requested_backup();
	$active = (string) get_option('wqar_td_active_file', '');
	$kept   = wqar_td_backup_path($active) !== '' ? 1 : 0; /* مكان النسخة العاملة محجوز */
	foreach (wqar_td_backups() as $b) {
		if ($b['file'] === $active || $b['file'] === $asked) continue;
		if ($kept < WQAR_TD_KEEP) { $kept++; continue; }
		@unlink($b['path']);
	}
}

/* يحفظ نسخة من القالب الحالي إن تغيّرت ملفاته منذ آخر نسخة. يعيد اسم الملف أو '' */
function wqar_td_snapshot() {
	if (!class_exists('ZipArchive')) return '';
	list($files) = wqar_td_files();
	if (!$files) return '';
	$sig = wqar_td_signature($files);
	$act = (string) get_option('wqar_td_active_file', '');
	/* بعد استعادة من صفحة الإنقاذ: الملفات الحالية هي النسخة المستعادة نفسها، فنسجّل بصمتها بلا نسخة مكررة */
	$res = (string) get_option('wqar_td_restored', '');
	if ($res !== '' && $res === $act && file_exists(wqar_td_bdir() . '/' . $act)) {
		update_option('wqar_td_last_sig', $sig, false);
		delete_option('wqar_td_restored');
		wqar_td_prune(); /* الرجوع من نسخة معطّلة يضيف نسخة رابعة قبل أن يعمل هذا الملف */
		return '';
	}
	if ($sig === (string) get_option('wqar_td_last_sig', '') && $act !== '' && file_exists(wqar_td_bdir() . '/' . $act)) return '';
	$dir = wqar_td_prepare_dir();
	if (!$dir) return '';
	$ver  = preg_replace('/[^0-9A-Za-z.]/', '', (string) wp_get_theme(basename(wqar_td_dir()))->get('Version'));
	$name = 'wqbk-' . gmdate('Ymd-His') . '-' . $ver . '-' . bin2hex(random_bytes(8)) . '.zip'; /* جزء عشوائي: يمنع تخمين الاسم إن لم يحجب الخادم المجلد */
	$slug = basename(wqar_td_dir());
	$zip  = new ZipArchive();
	$tmp  = $dir . '/tmp-' . bin2hex(random_bytes(6)) . '.zip'; /* يأخذ اسمه النهائي بعد اكتماله، فلا تظهر نسخة ناقصة في القائمة */
	if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return '';
	$zip->addEmptyDir($slug);
	foreach ($files as $rel => $abs) $zip->addFile($abs, $slug . '/' . $rel);
	if (!$zip->close() || !wq_zip_ok($tmp, $slug) || !@rename($tmp, $dir . '/' . $name)) { @unlink($tmp); return ''; }
	update_option('wqar_td_last_sig', $sig, false);
	update_option('wqar_td_active_file', $name, false); delete_option('wqar_td_restored');
	wqar_td_prune();
	return $name;
}

function wqar_td_backup_path($file) {
	$file = basename((string) $file);
	if (!preg_match('/^wqbk-[\d-]+-[^-]*-[a-f0-9]{8,32}\.zip$/', $file)) return '';
	$p = wqar_td_bdir() . '/' . $file;
	return file_exists($p) ? $p : '';
}

/* تلقائيًا: عند زيارة لوحة التحكم (كل 5 دقائق كحد أقصى)، وعند تبديل القالب، وقبل تحديث/رفع قالب فوق الحالي */
add_action('admin_init', function () {
	if (!current_user_can('manage_options') || get_transient('wqar_td_checked')) return;
	set_transient('wqar_td_checked', 1, 5 * MINUTE_IN_SECONDS);
	wqar_td_snapshot();
});
add_action('after_switch_theme', 'wqar_td_snapshot');
add_filter('upgrader_pre_install', function ($r, $extra) {
	if (is_array($extra) && ((isset($extra['type']) && $extra['type'] === 'theme') || (isset($extra['theme']) && $extra['theme'] === basename(wqar_td_dir())))) wqar_td_snapshot();
	return $r;
}, 10, 2);

add_action('admin_post_wqar_backup_dl', function () {
	if (!current_user_can('manage_options')) wp_die('غير مصرّح', '', ['response' => 403]);
	check_admin_referer('wqar_backup');
	$p = wqar_td_backup_path(isset($_GET['file']) ? wp_unslash($_GET['file']) : '');
	if ($p === '') wq_back(false, WQ_BACKUP_GONE);
	if (!wq_zip_ok($p)) wq_back(false, 'هذه النسخة المحفوظة تالفة، فلم تُرسل. اختر نسخة أخرى.');
	wq_send_file($p, basename(wqar_td_dir()) . '-' . basename($p));
	wq_back(false, 'تعذّر قراءة النسخة. أعد المحاولة.');
});

/* استعادة نسخة: تُفك فوق مجلد القالب (الحالي محفوظ مسبقًا ضمن الثلاث) */
add_action('admin_post_wqar_backup_restore', function () {
	if (!current_user_can('manage_options') || !current_user_can('install_themes') || !current_user_can('update_themes')) wp_die('غير مصرّح', '', ['response' => 403]);
	check_admin_referer('wqar_backup');
	if (defined('DISALLOW_FILE_MODS') && DISALLOW_FILE_MODS) wp_die('تعديل الملفات معطّل في إعدادات الموقع (DISALLOW_FILE_MODS).');
	$file = isset($_GET['file']) && is_string($_GET['file']) ? basename(wp_unslash($_GET['file'])) : '';
	$p    = wqar_td_backup_path($file);
	if ( $p === '' ) { wq_back( false, WQ_BACKUP_GONE ); }
	/* نعمل على نسخة من الملف، ثم يُبدَّل المجلد كله دفعة واحدة ويُعاد القديم إن فشل شيء (inc/mu-rescue.php) */
	if ( ! function_exists( 'wqr_install' ) ) { wq_back( false, 'أداة الاستعادة غير جاهزة. حدّث الصفحة وأعد المحاولة.' ); }
	wqar_td_snapshot();
	$copy = dirname( $p ) . '/tmp-' . bin2hex( random_bytes( 6 ) ) . '.zip';
	$err  = @copy( $p, $copy ) ? wqr_install( $copy, $file ) : 'تعذّر تجهيز النسخة.';
	@unlink( $copy );
	wq_back( $err === '', $err === '' ? 'تمت استعادة النسخة ' . wqr_current_version() . '. تأكد من الموقع الآن.' : $err );
} );

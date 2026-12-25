<?php
if (!defined('ABSPATH')) exit;

/*
 * أقسام الإضافة في لوحة التحكم:
 *   - مقالات  (post)          : مقالات عادية من ووردبرس
 *   - كتب     (wqar_book)     : إصدارات بملفات تحميل وغلاف وفئة عمرية
 *   - كراسات  (wqar_booklet)  : مثل الكتب تمامًا (إصدارات + غلاف + فئة) لكن باسم «كراسة»
 *   - أوراق   (wqar_papers)   : مثل الكتب تمامًا (إصدارات + غلاف + فئة) لكن باسم «أوراق»
 *   - كراسات تعليم (wqar_learn): كل منشور يضم عدة كراسات، لكل كراسة عنوان وفئة وعدد أوراق ورابطان وغلاف
 *   - مرئي    (wqar_visual)   : فيديو (يوتيوب / فيميو / ملف mp4)
 *   - صوتي    (wqar_audio)    : صوت (ساوند كلاود / ملف mp3)
 */

/* الأنواع التي تتصرّف كالكتاب (إصدارات + مؤلف + عدد صفحات) */
function wqar_book_types() { return ['wqar_book', 'wqar_booklet', 'wqar_papers', 'wqar_learn']; }
/* الأنواع التي لها رابط وسائط واحد */
function wqar_media_post_types() { return ['wqar_visual', 'wqar_audio']; }
/* كل أنواع المحتوى المخصصة */
function wqar_all_types() { return ['post', 'wqar_book', 'wqar_booklet', 'wqar_papers', 'wqar_learn', 'wqar_visual', 'wqar_audio']; }

/* الاسم المفرد للنوع: الكتاب / الكراسة (يُستخدم في الواجهة) */
function wqar_item_noun($type) {
	if ($type === 'wqar_booklet') return 'الكراسة';
	if ($type === 'wqar_papers') return 'الأوراق';
	if ($type === 'wqar_learn') return 'كراسة التعليم';
	return 'الكتاب';
}

function wqar_cpt_labels($plural, $single, $the_single, $fem = false) {
	$new = $fem ? 'جديدة' : 'جديد';
	return [
		'name'               => $plural,
		'singular_name'      => $single,
		'menu_name'          => $plural,
		'add_new'            => 'إضافة ' . $single,
		'add_new_item'       => 'إضافة ' . $single . ' ' . $new,
		'edit_item'          => 'تعديل ' . $the_single,
		'new_item'           => $single . ' ' . $new,
		'view_item'          => 'عرض ' . $the_single,
		'search_items'       => 'بحث في ' . $plural,
		'not_found'          => $fem ? 'لا توجد ' . $plural : 'لا يوجد ' . $plural,
		'not_found_in_trash' => ($fem ? 'لا توجد ' : 'لا يوجد ') . $plural . ' في سلة المهملات',
		'all_items'          => 'كل ' . $plural,
	];
}

/* ===== تسجيل الأنواع ===== */
add_action('init', function () {
	$common = [
		'public'     => true,
		'show_in_rest' => true,
		'supports'   => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'custom-fields'],
		'taxonomies' => ['category', 'post_tag'],
	];

	register_post_type('wqar_book', array_merge($common, [
		'labels'        => wqar_cpt_labels('كتب', 'كتاب', 'الكتاب'),
		'menu_position' => 6,
		'menu_icon'     => 'dashicons-book',
		'has_archive'   => 'books',
		'rewrite'       => ['slug' => 'book', 'with_front' => false],
	]));

	register_post_type('wqar_booklet', array_merge($common, [
		'labels'        => wqar_cpt_labels('كراسات', 'كراسة', 'الكراسة', true),
		'menu_position' => 7,
		'menu_icon'     => 'dashicons-media-document',
		'has_archive'   => 'booklets',
		'rewrite'       => ['slug' => 'booklet', 'with_front' => false],
	]));

	register_post_type('wqar_papers', array_merge($common, [
		'labels'        => wqar_cpt_labels('أوراق', 'أوراق', 'الأوراق', true),
		'menu_position' => 8,
		'menu_icon'     => 'dashicons-media-text',
		'has_archive'   => 'papers',
		'rewrite'       => ['slug' => 'papers', 'with_front' => false],
	]));

	register_post_type('wqar_learn', array_merge($common, [
		'labels'        => wqar_cpt_labels('كراسات تعليم', 'كراسة تعليم', 'كراسة التعليم', true),
		'menu_position' => 8,
		'menu_icon'     => 'dashicons-welcome-learn-more',
		'has_archive'   => 'learn-booklets',
		'rewrite'       => ['slug' => 'learn-booklet', 'with_front' => false],
	]));

	register_post_type('wqar_visual', array_merge($common, [
		'labels'        => wqar_cpt_labels('مرئي', 'مرئي', 'المرئي'),
		'menu_position' => 9,
		'menu_icon'     => 'dashicons-format-video',
		'has_archive'   => 'videos',
		'rewrite'       => ['slug' => 'visual-item', 'with_front' => false],
	]));

	register_post_type('wqar_audio', array_merge($common, [
		'labels'        => wqar_cpt_labels('صوتي', 'صوتي', 'الصوتي'),
		'menu_position' => 10,
		'menu_icon'     => 'dashicons-format-audio',
		'has_archive'   => 'audios',
		'rewrite'       => ['slug' => 'audio-item', 'with_front' => false],
	]));

	/* تسجيل نوع «كراسات تعليم» الجديد: تحديث الروابط مرة واحدة */
	if (get_option('wqar_learn_rw') !== '1') { flush_rewrite_rules(false); update_option('wqar_learn_rw', '1'); }

	/* ترحيل مرة واحدة: عناصر «وسائط» القديمة تنتقل إلى «صوتي» أو «مرئي» بحسب نوعها، ثم تُحدَّث الروابط */
	if (get_option('wqar_cpt_ver') !== '4') {
		global $wpdb;
		$old = $wpdb->get_results("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'wqar_media'");
		foreach ($old as $row) {
			$t  = get_post_meta($row->ID, '_wqar_media_type', true);
			$to = ($t === 'audio') ? 'wqar_audio' : 'wqar_visual';
			$wpdb->update($wpdb->posts, ['post_type' => $to], ['ID' => (int) $row->ID]);
			clean_post_cache((int) $row->ID);
		}
		flush_rewrite_rules(false);
		update_option('wqar_cpt_ver', '4');
	}
}, 20);

/* أسماء واضحة لقسم المقالات: «إضافة مقالة» */
add_filter('post_type_labels_post', function ($l) {
	$l->add_new      = 'إضافة مقالة';
	$l->add_new_item = 'إضافة مقالة جديدة';
	$l->all_items    = 'كل المقالات';
	return $l;
});

/* صفحات التصنيف والوسوم تعرض المقالات والكتب والوسائط معًا */
add_action('pre_get_posts', function ($q) {
	if (is_admin() || !$q->is_main_query()) return;
	if ($q->is_category() || $q->is_tag()) {
		$q->set('post_type', wqar_all_types());
	}
});

/* ===== الكتب: صندوق الملفات ===== */
add_action('add_meta_boxes', function () {
	foreach (wqar_book_types() as $t) {
		add_meta_box('wqar_pdf', $t === 'wqar_papers' ? 'بيانات الأوراق' : ($t === 'wqar_learn' ? 'بيانات كراسات التعليم' : 'بيانات ' . wqar_item_noun($t) . ' والإصدارات'), 'wqar_pdf_box', $t, 'normal', 'high', ['__back_compat_meta_box' => true]);
	}
	add_meta_box('wqar_media_box', 'محتوى المرئي', 'wqar_media_box', 'wqar_visual', 'normal', 'high', ['__back_compat_meta_box' => true]);
	add_meta_box('wqar_media_box', 'محتوى الصوتي', 'wqar_media_box', 'wqar_audio', 'normal', 'high', ['__back_compat_meta_box' => true]);
});

/* صف إصدار واحد: الفئة + (الكتاب) + (الغلاف) + أزرار الترتيب والحذف.
   الأوراق وكراسات التعليم: لكل صف عنوان مستقل. كراسات التعليم: عدد أوراق ورابط ثانٍ أيضًا. */
function wqar_file_row($i, $label, $url, $cover = '', $age = '', $noun = 'الكتاب', $kind = '', $url2 = '', $pages = '', $desc = '', $desc2 = '', $summary = '') {
	$i      = esc_attr($i);
	$paper  = $kind === 'paper';
	$learn  = $kind === 'learn';
	$titled = $paper || $learn;
	$link_name = $paper ? 'رابط الورقة' : ($learn ? 'رابط النسخة (1)' : $noun);
	$ttl_label = $learn ? 'عنوان الكراسة' : 'عنوان الورقة';
	$ttl_ph    = $learn ? 'مثال: كراسة التعليم الأولى' : 'مثال: ورقة عمل الدرس الأول';
	$del_label = $learn ? 'حذف الكراسة' : ($paper ? 'حذف الورقة' : 'حذف الإصدار'); ?>
	<div class="wqar-file" style="border:1px solid #c3c4c7;border-radius:6px;padding:12px;margin-bottom:12px;background:#fff;">
		<?php if ($titled) : ?>
		<p style="margin:0 0 8px;"><label><strong><?php echo esc_html($ttl_label); ?></strong><br>
		<input type="text" class="wqar-file__label" name="wqar_files[<?php echo $i; ?>][label]" value="<?php echo esc_attr($label); ?>" placeholder="<?php echo esc_attr($ttl_ph); ?>" style="width:100%;max-width:420px;"></label></p>
		<?php if ($learn) : ?>
		<p style="margin:0 0 8px;"><label><strong>وصف مختصر للكراسة</strong><br>
		<input type="text" class="wqar-file__summary" name="wqar_files[<?php echo $i; ?>][summary]" value="<?php echo esc_attr($summary); ?>" maxlength="200" placeholder="جملة أو جملتان تعرّفان بالكراسة" style="width:100%;max-width:640px;"></label></p>
		<?php endif; ?>
		<?php else : ?>
		<input type="hidden" name="wqar_files[<?php echo $i; ?>][label]" value="<?php echo esc_attr($label); ?>">
		<?php endif; ?>
		<div style="display:flex;flex-wrap:wrap;gap:12px;margin:0 0 8px;">
			<p style="margin:0;flex:1 1 260px;"><label><strong>الفئة</strong><br>
			<input type="text" class="wqar-file__age" name="wqar_files[<?php echo $i; ?>][age]" value="<?php echo esc_attr($age); ?>" placeholder="مثال: من 6 إلى 9 سنوات" style="width:100%;max-width:420px;"></label></p>
			<?php if (true) : ?>
			<p style="margin:0;flex:0 1 160px;"><label><strong><?php echo $learn ? 'عدد الأوراق' : 'عدد الصفحات'; ?></strong><br>
			<input type="number" min="0" class="wqar-file__pages" name="wqar_files[<?php echo $i; ?>][pages]" value="<?php echo esc_attr($pages); ?>" style="width:100%;"></label></p>
			<?php endif; ?>
		</div>
		<div style="display:flex;flex-wrap:wrap;gap:12px;">
			<div style="flex:1 1 280px;">
				<strong><?php echo esc_html($link_name); ?></strong><br>
				<input type="url" class="wqar-file__url" name="wqar_files[<?php echo $i; ?>][url]" value="<?php echo esc_attr($url); ?>" placeholder="<?php echo esc_attr($paper ? 'رابط الورقة' : ($learn ? 'رابط النسخة (1)' : 'رابط ملف ' . $noun)); ?>" style="width:100%;margin:4px 0;">
				<button type="button" class="button wqar-file__pick">رفع / اختيار <?php echo esc_html($paper ? 'الورقة' : ($learn ? 'النسخة (1)' : $noun)); ?></button>
				<?php if ($learn) : ?>
				<input type="text" class="wqar-file__desc" name="wqar_files[<?php echo $i; ?>][desc]" value="<?php echo esc_attr($desc); ?>" maxlength="160" placeholder="وصف قصير للكراسة (1)" style="width:100%;margin:6px 0 0;">
				<?php endif; ?>
			</div>
			<?php if ($learn) : ?>
			<div style="flex:1 1 280px;">
				<strong>رابط النسخة (2)</strong><br>
				<input type="url" class="wqar-file__url2" name="wqar_files[<?php echo $i; ?>][url2]" value="<?php echo esc_attr($url2); ?>" placeholder="رابط النسخة (2)" style="width:100%;margin:4px 0;">
				<button type="button" class="button wqar-file__pick2">رفع / اختيار النسخة (2)</button>
				<input type="text" class="wqar-file__desc2" name="wqar_files[<?php echo $i; ?>][desc2]" value="<?php echo esc_attr($desc2); ?>" maxlength="160" placeholder="وصف قصير للكراسة (2)" style="width:100%;margin:6px 0 0;">
			</div>
			<?php endif; ?>
			<div style="flex:1 1 280px;">
				<strong>الغلاف</strong><br>
				<input type="url" class="wqar-file__cover" name="wqar_files[<?php echo $i; ?>][cover]" value="<?php echo esc_attr($cover); ?>" placeholder="رابط ملف الغلاف (صورة أو PDF)" style="width:100%;margin:4px 0;">
				<button type="button" class="button wqar-file__cover-pick">رفع / اختيار الغلاف</button>
			</div>
		</div>
		<p style="margin:10px 0 0;">
			<button type="button" class="button wqar-file__up" title="تقديم">↑</button>
			<button type="button" class="button wqar-file__down" title="تأخير">↓</button>
			<button type="button" class="button-link button-link-delete wqar-file__del"><?php echo esc_html($del_label); ?></button>
		</p>
	</div>
	<?php
}

function wqar_pdf_box($post) {
	wp_nonce_field('wqar_pdf', 'wqar_pdf_nonce');
	$noun   = wqar_item_noun($post->post_type);
	$kind   = $post->post_type === 'wqar_papers' ? 'paper' : ($post->post_type === 'wqar_learn' ? 'learn' : '');
	$files  = wqar_files_stored($post->ID);
	if (!$files) $files = [['label' => '', 'url' => '', 'url2' => '', 'pages' => '', 'desc' => '', 'desc2' => '', 'summary' => '', 'cover' => '', 'age' => '']];
	$pages  = get_post_meta($post->ID, '_wqar_pages', true);
	$author = get_post_meta($post->ID, '_wqar_author', true);
	?>
	<div style="display:flex;flex-wrap:wrap;gap:16px;margin-bottom:12px;">
		<p style="flex:1 1 260px;margin:0;"><label for="wqar-author"><strong>المؤلف</strong></label><br>
		<input type="text" id="wqar-author" name="wqar_author" value="<?php echo esc_attr($author); ?>" style="width:100%"></p>
		<?php if ($kind !== 'learn') : ?>
		<p style="flex:1 1 160px;margin:0;"><label for="wqar-pages"><strong>عدد الصفحات</strong></label><br>
		<input type="number" min="1" id="wqar-pages" name="wqar_pages" value="<?php echo esc_attr($pages); ?>" style="width:100%"></p>
		<?php endif; ?>
	</div>
	<?php if ($kind === 'learn') : ?>
	<p style="margin:0 0 6px;"><strong>الكراسات</strong> <span class="description">— لكل كراسة عنوانها وفئتها وعدد أوراقها ورابطاها وغلافها، ويمكن إضافة أكثر من كراسة.</span></p>
	<?php elseif ($kind === 'paper') : ?>
	<p style="margin:0 0 6px;"><strong>الأوراق</strong> <span class="description">— لكل ورقة عنوانها ورابطها وغلافها وفئتها بشكل مستقل، ويمكن إضافة أكثر من ورقة.</span></p>
	<?php else : ?>
	<p style="margin:0 0 6px;"><strong>الإصدارات</strong> <span class="description">— لكل إصدار فئته وكتابه وغلافه، ويمكن إضافة أكثر من إصدار.</span></p>
	<?php endif; ?>
	<div id="wqar-files" data-next="<?php echo (int) count($files); ?>">
		<?php foreach (array_values($files) as $i => $f) wqar_file_row($i, $f['label'], $f['url'], $f['cover'], $f['age'], $noun, $kind, $f['url2'], $f['pages'] ? $f['pages'] : '', $f['desc'], $f['desc2'], $f['summary']); ?>
	</div>
	<p><button type="button" class="button button-primary" id="wqar-add-file">+ <?php echo $kind === 'learn' ? 'إضافة كراسة' : ($kind === 'paper' ? 'إضافة ورقة' : 'إضافة إصدار'); ?></button></p>
	<script type="text/html" id="wqar-file-tpl"><?php wqar_file_row('__i__', '', '', '', '', $noun, $kind); ?></script>
	<p class="description">صورة غلاف الصفحة = الصورة البارزة. الوصف القصير = الملخّص (Excerpt). تاريخ النشر يؤخذ من تاريخ إضافة <?php echo esc_html($noun); ?>، والمشاهدات تُحسب تلقائيًا.</p>
	<?php
}

function wqar_save_book_like($id) {
	if (!isset($_POST['wqar_pdf_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wqar_pdf_nonce'])), 'wqar_pdf')) return;
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
	if (!current_user_can('edit_post', $id)) return;
	$files = [];
	$raw   = (isset($_POST['wqar_files']) && is_array($_POST['wqar_files'])) ? wp_unslash($_POST['wqar_files']) : [];
	foreach ($raw as $f) {
		if (!is_array($f)) continue;
		$url   = esc_url_raw(trim(isset($f['url']) ? (string) $f['url'] : ''));
		$url2  = esc_url_raw(trim(isset($f['url2']) ? (string) $f['url2'] : ''));
		$cover = esc_url_raw(trim(isset($f['cover']) ? (string) $f['cover'] : ''));
		if ($url === '' && $url2 === '' && $cover === '') continue;
		$pg = absint(isset($f['pages']) ? $f['pages'] : 0);
		$files[] = [
			'label' => sanitize_text_field(isset($f['label']) ? (string) $f['label'] : ''),
			'url'   => $url,
			'url2'  => $url2,
			'pages' => $pg ? (string) $pg : '',
			'desc'  => sanitize_text_field(isset($f['desc']) ? mb_substr((string) $f['desc'], 0, 160) : ''),
			'desc2' => sanitize_text_field(isset($f['desc2']) ? mb_substr((string) $f['desc2'], 0, 160) : ''),
			'summary' => sanitize_text_field(isset($f['summary']) ? mb_substr((string) $f['summary'], 0, 200) : ''),
			'cover' => $cover,
			'age'   => sanitize_text_field(isset($f['age']) ? (string) $f['age'] : ''),
		];
	}
	update_post_meta($id, '_wqar_files', wp_slash($files));
	/* رابط أول كتاب يُحفظ أيضًا في الحقل القديم للتوافق */
	$first = '';
	foreach ($files as $f) { if ($f['url'] !== '') { $first = $f['url']; break; } }
	update_post_meta($id, '_wqar_pdf', $first);
	update_post_meta($id, '_wqar_pages', absint($_POST['wqar_pages'] ?? 0));
	update_post_meta($id, '_wqar_author', sanitize_text_field(wp_unslash(isset($_POST['wqar_author']) ? (string) $_POST['wqar_author'] : '')));
}
add_action('save_post_wqar_book', 'wqar_save_book_like');
add_action('save_post_wqar_booklet', 'wqar_save_book_like');
add_action('save_post_wqar_papers', 'wqar_save_book_like');
add_action('save_post_wqar_learn', 'wqar_save_book_like');

/* غلاف المرئي/الصوتي من رابط صورة (Google Drive مباشرة عبر معرّف الملف، أو أي رابط صورة) */
function wqar_media_cover_url($id) {
	$u = trim((string) get_post_meta($id, '_wqar_media_cover', true));
	if ($u === '') return '';
	$d = wqar_drive_id($u);
	return $d !== '' ? 'https://drive.google.com/thumbnail?id=' . rawurlencode($d) . '&sz=w1000' : $u;
}

/* غلاف تلقائي: صورة مصغّرة لملف الفيديو نفسه من Google Drive (نفس رابط الفيديو، بلا رابط ثانٍ) */
function wqar_media_auto_cover($id) {
	$url = wqar_locked($id) ? '' : trim((string) get_post_meta($id, '_wqar_media_url', true)); /* رابط الصورة يكشف رقم الملف */
	if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})(?![\w-])~i', $url, $m)) return 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
	$d = wqar_drive_id($url);
	return $d !== '' ? 'https://drive.google.com/thumbnail?id=' . rawurlencode($d) . '&sz=w1000' : '';
}

/* الصورة المصغّرة: رابط الغلاف، ثم الصورة البارزة، ثم صورة ملف Drive أو يوتيوب نفسه */
function wqar_media_thumb($id) {
	$u = wqar_media_cover_url($id);
	if ($u !== '') return $u;
	$f = get_the_post_thumbnail_url($id, 'large');
	if ($f) return $f;
	return wqar_media_auto_cover($id);
}

/* ===== مدة الفيديو: تلقائيًا من Google Drive (Drive API) أو يدويًا ===== */
function wqar_drive_api_key() {
	if (defined('WQAR_DRIVE_API_KEY') && WQAR_DRIVE_API_KEY) return (string) WQAR_DRIVE_API_KEY;
	return trim((string) get_theme_mod('wqar_drive_api_key', ''));
}

/* مفتاح المتصفح: يظهر في رابط تشغيل الصوت/الفيديو بالصفحة، فالأفضل مفتاح مقيَّد بنطاق الموقع (HTTP referrers) ومحصور في Drive API.
   إن لم يُحدَّد يُستعمل المفتاح الأول نفسه. */
function wqar_drive_api_key_public() {
	if (defined('WQAR_DRIVE_API_KEY_PUBLIC') && WQAR_DRIVE_API_KEY_PUBLIC) return (string) WQAR_DRIVE_API_KEY_PUBLIC;
	$k = trim((string) get_theme_mod('wqar_drive_api_key_public', ''));
	return $k !== '' ? $k : wqar_drive_api_key();
}

/* تشخيص المفتاح: يعيد أسطرًا [ok, نص] تبيّن ما يعمل وما يفشل وسببه بدقة */
function wqar_drive_diagnose($file_url = '') {
	$o   = [];
	$key = wqar_drive_api_key();
	$pub = wqar_drive_api_key_public();
	if ($key === '') return [[false, 'لا يوجد مفتاح محفوظ. ألصقه في الحقل أعلاه واحفظ.']];
	$o[] = [true, 'مفتاح الخادم: ' . substr($key, 0, 4) . '…' . substr($key, -4) . ' | مفتاح المتصفح: ' . ($pub === $key ? 'نفسه' : substr($pub, 0, 4) . '…' . substr($pub, -4))];
	$args = ['timeout' => 12, 'headers' => ['Referer' => home_url('/')]];
	$err  = function ($r) {
		if (is_wp_error($r)) return $r->get_error_message();
		$j = json_decode(wp_remote_retrieve_body($r), true);
		return 'HTTP ' . wp_remote_retrieve_response_code($r) . ' ' . (is_array($j) && isset($j['error']['message']) ? $j['error']['message'] : '');
	};
	/* لا يُختبر المفتاح بسرد الملفات (جوجل يرفضه بالمفتاح وحده حتى لو صحيحًا): الاختبار الحقيقي هو قراءة ملف فعلي أدناه */
	if ($file_url === '') $o[] = [true, 'ألصق رابط ملف Drive واضغط اختبار، فالمفتاح يُختبر بقراءة ملف فعلي'];
	$id = $file_url !== '' ? wqar_drive_id($file_url) : '';
	if ($file_url !== '' && $id === '') $o[] = [false, 'الرابط ليس رابط ملف Drive'];
	if ($id !== '') {
		$r = wp_remote_get(add_query_arg(['fields' => 'name,mimeType,size,videoMediaMetadata(durationMillis)', 'supportsAllDrives' => 'true', 'key' => $key], 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($id)), $args);
		if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) {
			$o[] = [false, 'تعذّر قراءة الملف: ' . $err($r) . ' (تأكد أن مشاركته «أي شخص لديه الرابط»)'];
		} else {
			$j = json_decode(wp_remote_retrieve_body($r), true);
			$o[] = [true, 'الملف: ' . ($j['name'] ?? '') . ' | النوع: ' . ($j['mimeType'] ?? '') . ' | الحجم: ' . size_format((int) ($j['size'] ?? 0))];
			$ms = (int) ($j['videoMediaMetadata']['durationMillis'] ?? 0);
			$o[] = $ms > 0 ? [true, 'مدة من Google: ' . wqar_format_duration((int) round($ms / 1000))] : [false, 'Google لم يعطِ مدة لهذا الملف (طبيعي للصوت أو لفيديو لم يُعالَج بعد): ستُقرأ المدة من المتصفح عند أول تشغيل'];
		}
		$st = wp_remote_get('https://www.googleapis.com/drive/v3/files/' . rawurlencode($id) . '?alt=media&key=' . rawurlencode($pub), ['timeout' => 12, 'headers' => ['Referer' => home_url('/'), 'Range' => 'bytes=0-0']]);
		$c = is_wp_error($st) ? 0 : (int) wp_remote_retrieve_response_code($st);
		$o[] = in_array($c, [200, 206], true) ? [true, 'البث المباشر بمفتاح المتصفح يعمل (HTTP ' . $c . ')'] : [false, 'البث بمفتاح المتصفح فشل: ' . $err($st) . ' (إن كان 403 فراجع قيود المفتاح: النطاق المسموح وDrive API)'];
	}
	return $o;
}

/* مدة ملف Drive بالثواني (0 إن تعذّر: لا مفتاح، أو الملف غير عام، أو لم يُعالَج بعد) */
function wqar_fetch_drive_duration($file_id) {
	$key = wqar_drive_api_key();
	if ($key === '' || $file_id === '') return 0;
	$api = add_query_arg(['fields' => 'videoMediaMetadata(durationMillis)', 'supportsAllDrives' => 'true', 'key' => $key], 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($file_id));
	/* نرسل عنوان الموقع كـ Referer: المفتاح المقيَّد بـ HTTP referrers (الموصى به لمفتاح يظهر في الصفحة) يرفض طلب الخادم بدونه (403) فلا تُجلب المدة */
	$r = wp_remote_get($api, ['timeout' => 8, 'headers' => ['Referer' => home_url('/')]]);
	if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) {
		$why = is_wp_error($r) ? $r->get_error_message() : ('HTTP ' . wp_remote_retrieve_response_code($r) . ' ' . wp_strip_all_tags(substr((string) wp_remote_retrieve_body($r), 0, 200)));
		set_transient('wqar_dur_err', $why, DAY_IN_SECONDS); /* آخر سبب فشل: يظهر في سجل الأخطاء ليسهل التشخيص */
		if (defined('WP_DEBUG') && WP_DEBUG) error_log('[wqar] Drive duration failed for ' . $file_id . ': ' . $why);
		return 0;
	}
	$j = json_decode(wp_remote_retrieve_body($r), true);
	$ms = isset($j['videoMediaMetadata']['durationMillis']) ? (int) $j['videoMediaMetadata']['durationMillis'] : 0;
	return $ms > 0 ? (int) round($ms / 1000) : 0;
}

function wqar_format_duration($secs) {
	$secs = (int) $secs;
	if ($secs <= 0) return '';
	$h = intdiv($secs, 3600); $m = intdiv($secs % 3600, 60); $s = $secs % 60;
	return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
}

/* مدة ملف مرفوع إلى مكتبة الوسائط (فيديو أو صوت) بالثواني، بقراءة بياناته من الخادم نفسه؛ 0 إن لم يكن الرابط ملفًا محليًا أو تعذّرت القراءة */
function wqar_local_media_secs($url) {
	$up   = wp_get_upload_dir();
	$base = set_url_scheme($up['baseurl'], 'https');
	$u    = set_url_scheme($url, 'https');
	if (strpos($u, $base . '/') !== 0) return 0;
	$rel = rawurldecode(ltrim(substr(strtok($u, '?#'), strlen($base)), '/'));
	if ($rel === '' || strpos($rel, '..') !== false) return 0;
	$file = $up['basedir'] . '/' . $rel;
	if (!is_file($file)) return 0;
	if (!function_exists('wp_read_video_metadata')) require_once ABSPATH . 'wp-admin/includes/media.php';
	$ext   = strtolower(pathinfo($file, PATHINFO_EXTENSION));
	$audio = in_array($ext, ['mp3', 'm4a', 'ogg', 'wav', 'aac'], true);
	$meta  = $audio ? wp_read_audio_metadata($file) : wp_read_video_metadata($file);
	return (is_array($meta) && !empty($meta['length'])) ? (int) round((float) $meta['length']) : 0;
}

/* المدة المعروضة: اليدوية إن كُتبت، وإلا المحفوظة من Drive، وإلا محاولة جلب (مرة كل ساعة كحد أقصى) */
function wqar_media_duration($id) {
	$manual = trim((string) get_post_meta($id, '_wqar_media_duration', true));
	if ($manual !== '') return $manual;
	$secs = (int) get_post_meta($id, '_wqar_media_secs', true);
	if ($secs > 0) return wqar_format_duration($secs);
	/* ملف مرفوع إلى الموقع: نقرأ مدته مباشرة ونحفظها (محاولة واحدة يوميًا كحد أقصى عند الفشل) */
	$murl = (string) get_post_meta($id, '_wqar_media_url', true);
	if ($murl !== '' && strpos(set_url_scheme($murl, 'https'), set_url_scheme(wp_get_upload_dir()['baseurl'], 'https') . '/') === 0 && !get_transient('wqar_loc_try_' . $id)) {
		$ls = wqar_local_media_secs($murl);
		if ($ls > 0) { update_post_meta($id, '_wqar_media_secs', $ls); return wqar_format_duration($ls); }
		set_transient('wqar_loc_try_' . $id, 1, DAY_IN_SECONDS);
	}
	$d = wqar_drive_id($murl);
	if ($d === '' || wqar_drive_api_key() === '') return '';
	/* الجلب في الخلفية (WP-Cron) كي لا ينتظر الزائر ردّ Google */
	if (!get_transient('wqar_dur_try_' . $id)) {
		set_transient('wqar_dur_try_' . $id, 1, HOUR_IN_SECONDS);
		if (!wp_next_scheduled('wqar_fetch_duration_job', [$id])) wp_schedule_single_event(time(), 'wqar_fetch_duration_job', [$id]);
	}
	return '';
}
/* المدة من المتصفح: Drive لا يعطي مدة بعض الملفات (الصوت، أو فيديو لم يُعالَج بعد)، فيقرؤها المتصفح من الملف نفسه عند التشغيل ونحفظها مرة واحدة */
function wqar_ajax_save_dur() {
	$id   = absint($_POST['id'] ?? 0);
	$secs = (int) round((float) ($_POST['secs'] ?? 0));
	if (!$id || get_post_status($id) !== 'publish' || !in_array(get_post_type($id), ['wqar_visual', 'wqar_audio'], true) || $secs < 1 || $secs > 43200) wp_send_json_error();
	if (trim((string) get_post_meta($id, '_wqar_media_duration', true)) === '' && (int) get_post_meta($id, '_wqar_media_secs', true) <= 0) {
		/* حدّ لكل عنوان IP في الساعة: يقلّل إساءة استعمال هذا الطلب المفتوح للزوار */
		$rk = 'wqar_dr_' . md5(wqar_client_ip());
		$rc = (int) get_transient($rk);
		if ($rc >= 60) wp_send_json_error(null, 429);
		set_transient($rk, $rc + 1, HOUR_IN_SECONDS);
		/* الطلب مفتوح للزوار، فلا نثق بزائر واحد: تُحفظ المدة فقط حين يرسل زائران مختلفان (عنوانان مختلفان)
		   القيمة نفسها تقريبًا (فرق ثانيتين كحد أقصى). وإلا تبقى «تصويتًا» مؤقتًا لمدة يوم. */
		$vk    = 'wqar_dv_' . $id;
		$votes = get_transient($vk);
		$votes = is_array($votes) ? $votes : [];
		$me    = substr(md5(wqar_client_ip()), 0, 12);
		$ok    = false;
		foreach ($votes as $who => $v) {
			if ($who !== $me && abs((int) $v - $secs) <= 2) { $ok = true; break; }
		}
		if ($ok) {
			update_post_meta($id, '_wqar_media_secs', $secs);
			delete_transient($vk);
		} else {
			$votes[$me] = $secs;
			if (count($votes) > 10) $votes = array_slice($votes, -10, null, true);
			set_transient($vk, $votes, DAY_IN_SECONDS);
		}
	}
	wp_send_json_success(['d' => wqar_format_duration($secs)]);
}
add_action('wp_ajax_wqar_save_dur', 'wqar_ajax_save_dur');
add_action('wp_ajax_nopriv_wqar_save_dur', 'wqar_ajax_save_dur');

/* بطاقة بلا مدة محفوظة: سمات تجعل المتصفح يقرأ المدة من الملف نفسه (بتحميل بياناته فقط) وتُحفظ ثم تظهر على غلاف الصورة.
   تعيد '' إن لم يكن للمحتوى رابط يمكن قراءته (يوتيوب وغيره: لا مدة تلقائية). */
function wqar_dur_probe_attrs($id) {
	if (wqar_locked($id)) return '';
	$url = trim((string) get_post_meta($id, '_wqar_media_url', true));
	if ($url === '') return '';
	$did = wqar_drive_id($url);
	if ($did !== '') {
		$key = wqar_drive_api_key_public();
		$src = $key !== '' ? 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($did) . '?alt=media&key=' . rawurlencode($key) : 'https://drive.usercontent.google.com/download?id=' . rawurlencode($did) . '&export=download&confirm=t';
		$alt = $key !== '' ? 'https://drive.usercontent.google.com/download?id=' . rawurlencode($did) . '&export=download&confirm=t' : '';
	} elseif (preg_match('~\.(mp4|webm|ogv|m4v|mov|mp3|m4a|ogg|wav|aac)(\?|$)~i', $url)) {
		$src = $url; $alt = '';
	} else {
		return '';
	}
	return ' data-wqar-probe="' . (int) $id . '" data-src="' . esc_url($src) . '"' . ($alt !== '' ? ' data-alt="' . esc_url($alt) . '"' : '') . ' data-ajax="' . esc_url(admin_url('admin-ajax.php')) . '"';
}

add_action('wqar_fetch_duration_job', function ($id) {
	$d = wqar_drive_id((string) get_post_meta($id, '_wqar_media_url', true));
	if ($d === '') return;
	$secs = wqar_fetch_drive_duration($d);
	if ($secs > 0) update_post_meta($id, '_wqar_media_secs', $secs);
	else set_transient('wqar_dur_try_' . $id, 1, DAY_IN_SECONDS); /* لا مدة عند Google: لا نكرر السؤال كل ساعة */
});

/* ===== المرئي والصوتي: رابط واحد (يوتيوب / فيميو / ساوند كلاود / ملف مرفوع) ===== */
function wqar_media_type($id) {
	return get_post_type($id) === 'wqar_audio' ? 'audio' : 'video';
}

function wqar_media_box($post) {
	wp_nonce_field('wqar_media', 'wqar_media_nonce');
	$audio = $post->post_type === 'wqar_audio';
	$url   = (string) get_post_meta($post->ID, '_wqar_media_url', true);
	?>
	<div id="wqar-media" data-kind="<?php echo $audio ? 'audio' : 'video'; ?>">
		<p><label for="wqar-media-url"><strong><?php echo $audio ? 'رابط الصوت' : 'رابط الفيديو'; ?></strong></label><br>
		<input type="url" id="wqar-media-url" name="wqar_media_url" value="<?php echo esc_attr($url); ?>" placeholder="<?php echo $audio ? 'رابط ساوند كلاود أو ملف mp3' : 'رابط يوتيوب أو فيميو أو ملف mp4'; ?>" style="width:100%;max-width:640px;">
		<button type="button" class="button" id="wqar-media-pick">رفع / اختيار ملف</button></p>
		<p><label for="wqar-media-cover"><strong>رابط الغلاف</strong></label><br>
		<input type="url" id="wqar-media-cover" name="wqar_media_cover" value="<?php echo esc_attr((string) get_post_meta($post->ID, '_wqar_media_cover', true)); ?>" placeholder="اختياري: يؤخذ الغلاف تلقائيًا من رابط الفيديو إن كان من Google Drive" style="width:100%;max-width:640px;"></p>
		<p><label for="wqar-media-duration"><strong>مدة الفيديو</strong> <span class="description">(اختياري)</span></label><br>
		<input type="text" id="wqar-media-duration" name="wqar_media_duration" value="<?php echo esc_attr((string) get_post_meta($post->ID, '_wqar_media_duration', true)); ?>" placeholder="مثال: 12:30 — اتركه فارغًا لجلبه تلقائيًا من Google Drive" style="width:100%;max-width:420px;"></p>
		<p class="description"><?php echo $audio ? 'ألصق رابط ساوند كلاود أو رابط ملف صوتي، أو ارفع ملفًا مباشرًا من مكتبة الوسائط.' : 'ألصق رابط يوتيوب أو فيميو، أو ارفع ملف فيديو مباشرًا من مكتبة الوسائط.'; ?></p>
		<p class="description">غلاف البطاقة: «رابط الغلاف» إن وُجد، ثم الصورة البارزة، ثم صورة الفيديو نفسه تلقائيًا إن كان رابطه من Google Drive (فلا حاجة لرابط ثانٍ). الوصف القصير = الملخّص (Excerpt).</p>
	</div>
	<?php
}

function wqar_save_media_box($id) {
	if (!isset($_POST['wqar_media_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wqar_media_nonce'])), 'wqar_media')) return;
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
	if (!current_user_can('edit_post', $id)) return;
	$old_url = (string) get_post_meta($id, '_wqar_media_url', true);
	$new_url = esc_url_raw(trim(wp_unslash(isset($_POST['wqar_media_url']) ? (string) $_POST['wqar_media_url'] : '')));
	update_post_meta($id, '_wqar_media_url', $new_url);
	if ($new_url !== $old_url) { delete_post_meta($id, '_wqar_media_secs'); delete_transient('wqar_dur_try_' . $id); delete_transient('wqar_loc_try_' . $id); }
	update_post_meta($id, '_wqar_media_duration', sanitize_text_field(wp_unslash(isset($_POST['wqar_media_duration']) ? (string) $_POST['wqar_media_duration'] : '')));
	update_post_meta($id, '_wqar_media_cover', esc_url_raw(trim(wp_unslash(isset($_POST['wqar_media_cover']) ? (string) $_POST['wqar_media_cover'] : ''))));
	/* جلب المدة فورًا من Drive إن أمكن */
	if (!get_post_meta($id, '_wqar_media_secs', true) && wqar_drive_id($new_url) !== '') {
		$secs = wqar_fetch_drive_duration(wqar_drive_id($new_url));
		if ($secs > 0) update_post_meta($id, '_wqar_media_secs', $secs);
	}
}
add_action('save_post_wqar_visual', 'wqar_save_media_box');
add_action('save_post_wqar_audio', 'wqar_save_media_box');

/* يبني مشغّل المرئي أو الصوتي لصفحته المفردة */
/* $autoplay: تشغيل تلقائي (صامت، لأن المتصفحات تمنع التشغيل التلقائي بصوت) لملفات الفيديو المباشرة ويوتيوب وفيميو. مشغّل Drive لا يدعمه. */
function wqar_media_render($id, $autoplay = false) {
	if (wqar_locked($id)) return ''; /* نموذج كلمة السر يظهر تحت العنوان مع الوصف */
	$type = wqar_media_type($id);
	$url  = trim((string) get_post_meta($id, '_wqar_media_url', true));

	/* معرض صور قديم (من نوع «وسائط» السابق) يظهر كما كان إن لم يكن هناك رابط */
	if ($url === '') {
		$ids = array_filter(array_map('absint', explode(',', (string) get_post_meta($id, '_wqar_media_gallery', true))));
		if (!$ids) return '';
		$out = '<div class="media-gallery">';
		foreach ($ids as $aid) {
			$full = wp_get_attachment_url($aid);
			$img  = wp_get_attachment_image($aid, 'large');
			if ($full && $img) $out .= '<a href="' . esc_url($full) . '">' . $img . '</a>';
		}
		return $out . '</div>';
	}

	$path = wp_parse_url($url, PHP_URL_PATH);
	$ext  = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';

	/* رابط Google Drive: مشغّل المعاينة المضمّن تلقائيًا (يلزم أن تكون مشاركة الملف «أي شخص لديه الرابط») */
	if (wqar_drive_id($url) !== '') {
		/* فيديو Drive مع تشغيل تلقائي: مشغّل Drive المضمّن لا يقبل التشغيل التلقائي، فنستخدم وسم video بالرابط المباشر،
		   وإن فشل (ملف كبير/حصة Drive/مشاركة غير عامة) يعود السكربت تلقائيًا لمشغّل Drive */
		if ($autoplay) {
			$did = wqar_drive_id($url);
			$key = wqar_drive_api_key_public();
			$src = $key !== ''
				? 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($did) . '?alt=media&key=' . rawurlencode($key)
				: 'https://drive.usercontent.google.com/download?id=' . rawurlencode($did) . '&export=download&confirm=t';
			$alt = $key !== '' ? 'https://drive.usercontent.google.com/download?id=' . rawurlencode($did) . '&export=download&confirm=t' : '';
			$fb  = ['alt' => $alt, 'embed' => wqar_embed_url($url), 'thumb' => 'https://drive.google.com/thumbnail?id=' . rawurlencode($did) . '&sz=w1280', 'title' => get_the_title($id), 'dur' => wqar_media_duration($id)];
			$tag = $type === 'audio' ? 'audio' : 'video';
			$box = $type === 'audio' ? 'media-embed media-embed--audio' : 'media-embed';
			$dp  = $type === 'audio' ? '' : ' data-wqar-dp="1"'; /* مشغّل Drive الخاص للفيديو فقط (assets/drive-player.js) */
			return '<div class="' . $box . '" data-wqar-fallback="' . esc_attr(wp_json_encode($fb)) . '"><' . $tag . ' controls autoplay playsinline preload="auto" data-wqar-autoplay="1"' . $dp . ' src="' . esc_url($src) . '"></' . $tag . '></div>';
		}
		$cls = $type === 'audio' ? 'media-embed media-embed--audio' : 'media-embed';
		return '<div class="' . $cls . '"><iframe src="' . esc_url(wqar_embed_url($url)) . '" allow="autoplay; fullscreen" allowfullscreen' . ($autoplay ? '' : ' loading="lazy"') . ' referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr(get_the_title($id)) . '"></iframe></div>';
	}

	if ($type === 'video' && in_array($ext, ['mp4', 'webm', 'ogv', 'm4v', 'mov'], true)) {
		if ($autoplay) {
			return '<video class="wp-video-shortcode" controls autoplay playsinline preload="auto" data-wqar-autoplay="1" src="' . esc_url($url) . '"></video>';
		}
		return wp_video_shortcode(['src' => $url]);
	}
	if ($type === 'audio' && in_array($ext, ['mp3', 'm4a', 'ogg', 'wav', 'aac'], true)) {
		return wp_audio_shortcode(['src' => $url]);
	}
	/* رد يوتيوب وغيره يُحفظ، فلا ينتظره كل زائر. والفشل يُعاد بعد 10 دقائق */
	$okey  = 'wqar_oe_' . md5($url);
	$embed = get_transient($okey);
	if ($embed === false) {
		$embed = (string) wp_oembed_get($url, ['discover' => false]);
		set_transient($okey, $embed, $embed !== '' ? 30 * DAY_IN_SECONDS : 10 * MINUTE_IN_SECONDS);
	}
	if ($embed === '') do_action('litespeed_control_set_ttl', 600, 'wqar oembed');
	if ($embed && $autoplay && $type === 'video') {
		$embed = preg_replace_callback('/(<iframe[^>]*\ssrc=")([^"]+)(")/i', function ($m) {
			$src  = html_entity_decode($m[2]);
			$args = stripos($src, 'vimeo.com') !== false ? ['autoplay' => 1, 'muted' => 1] : ['autoplay' => 1, 'mute' => 1];
			return $m[1] . esc_url(add_query_arg($args, $src)) . $m[3];
		}, $embed, 1);
		/* السماح بالتشغيل التلقائي داخل الإطار (بدونه يتجاهله المتصفح) */
		if (preg_match('/<iframe[^>]*\sallow="/i', $embed)) {
			if (!preg_match('/<iframe[^>]*\sallow="[^"]*autoplay/i', $embed)) $embed = preg_replace('/(<iframe[^>]*\sallow=")/i', '$1autoplay; ', $embed, 1);
		} else {
			$embed = preg_replace('/<iframe/i', '<iframe allow="autoplay; fullscreen; picture-in-picture"', $embed, 1);
		}
		$embed = preg_replace('/(<iframe[^>]*)\sloading="lazy"/i', '$1', $embed, 1);
	}
	if ($embed) return '<div class="media-embed">' . $embed . '</div>';
	return '<p><a class="btn btn--gold" href="' . esc_url($url) . '">' . ($type === 'audio' ? 'فتح الصوت' : 'فتح الفيديو') . '</a></p>';
}

/* ===== تحميل سكربت الإدارة في شاشة الإضافة والتعديل ===== */
add_action('admin_enqueue_scripts', function ($hook) {
	if (!in_array($hook, ['post.php', 'post-new.php'], true)) return;
	$screen = get_current_screen();
	if (!$screen || !in_array($screen->post_type, array_diff(wqar_all_types(), ['post']), true)) return;
	wp_enqueue_media();
	wp_enqueue_script('wqar-admin', get_template_directory_uri() . '/assets/admin.js', ['jquery'], wp_get_theme()->get('Version'), true);
});

/* ===== تحويل المحتوى بين الأنواع: مقالة ↔ كتاب ↔ كراسة ↔ مرئي ↔ صوتي ===== */
function wqar_convertible() {
	return ['post' => 'مقالة', 'wqar_book' => 'كتاب', 'wqar_booklet' => 'كراسة', 'wqar_papers' => 'أوراق', 'wqar_learn' => 'كراسة تعليم', 'wqar_visual' => 'مرئي', 'wqar_audio' => 'صوتي'];
}

function wqar_convert_url($id, $to) {
	/* رابط خام غير مُهرَّب: wp_nonce_url تُرجع & بصيغة &#038; فيكسر الرابط داخل محرر البلوكات (JS) ويضيع الـ nonce.
	   كل موضع طباعة في HTML يمرّره عبر esc_url أصلًا. */
	return add_query_arg([
		'action'   => 'wqar_convert',
		'post'     => (int) $id,
		'to'       => sanitize_key($to),
		'_wpnonce' => wp_create_nonce('wqar_convert_' . (int) $id),
	], admin_url('admin-post.php'));
}

/* تحويل فعلي لعنصر واحد؛ بيانات الحقول تبقى محفوظة فتعود كاملة إن حُوّل العنصر إلى نوعه الأول */
function wqar_convert_post($id, $to) {
	$types = wqar_convertible();
	$p = get_post($id);
	if (!$p || !isset($types[$to]) || !isset($types[$p->post_type]) || $p->post_type === $to) return false;
	if (!current_user_can('edit_post', $id)) return false;
	set_post_type($id, $to);
	clean_post_cache($id);
	wqar_release_ids_flush(); /* set_post_type لا يطلق save_post، فيبقى كاش الإصدارات قديمًا */
	return true;
}

/* 1) روابط تحت كل عنصر في القوائم */
add_filter('post_row_actions', function ($actions, $post) {
	$types = wqar_convertible();
	if (!isset($types[$post->post_type]) || !current_user_can('edit_post', $post->ID)) return $actions;
	foreach ($types as $slug => $label) {
		if ($slug === $post->post_type) continue;
		$actions['wqar_to_' . $slug] = '<a href="' . esc_url(wqar_convert_url($post->ID, $slug)) . '">تحويل إلى ' . esc_html($label) . '</a>';
	}
	return $actions;
}, 10, 2);

/* 2) إجراءات جماعية: حدّد عدة عناصر ثم «تحويل إلى …» */
foreach (array_keys(wqar_convertible()) as $wqar_pt) {
	add_filter('bulk_actions-edit-' . $wqar_pt, function ($actions) use ($wqar_pt) {
		foreach (wqar_convertible() as $slug => $label) {
			if ($slug !== $wqar_pt) $actions['wqar_to_' . $slug] = 'تحويل إلى ' . $label;
		}
		return $actions;
	});
	add_filter('handle_bulk_actions-edit-' . $wqar_pt, function ($redirect, $action, $ids) {
		if (strpos($action, 'wqar_to_') !== 0) return $redirect;
		$to = substr($action, 8);
		$n  = 0;
		foreach ($ids as $id) { if (wqar_convert_post((int) $id, $to)) $n++; }
		return add_query_arg(['wqar_converted' => $n, 'wqar_to' => $to], remove_query_arg(['wqar_converted', 'wqar_to'], $redirect));
	}, 10, 3);
}

add_action('admin_notices', function () {
	if (!isset($_GET['wqar_converted'])) return;
	$types = wqar_convertible();
	$to    = isset($_GET['wqar_to']) ? sanitize_key($_GET['wqar_to']) : '';
	$n     = absint($_GET['wqar_converted']);
	if (!isset($types[$to])) return;
	echo '<div class="notice notice-success is-dismissible"><p>تم تحويل ' . (int) $n . ' عنصر إلى «' . esc_html($types[$to]) . '».</p></div>';
});

/* 3) تحويل عنصر واحد من الرابط */
add_action('admin_post_wqar_convert', function () {
	$id = isset($_GET['post']) ? absint($_GET['post']) : 0;
	$to = isset($_GET['to']) ? sanitize_key($_GET['to']) : '';
	check_admin_referer('wqar_convert_' . $id);
	if (!$id || !wqar_convert_post($id, $to)) wp_die('تعذّر التحويل أو غير مسموح.');
	wp_safe_redirect(admin_url('post.php?post=' . $id . '&action=edit'));
	exit;
});

/* 4) صندوق «نوع المحتوى» في شاشة التعديل */
add_action('add_meta_boxes', function ($post_type) {
	if (!isset(wqar_convertible()[$post_type])) return;
	add_meta_box('wqar_convert', 'نوع المحتوى', function ($post) {
		$types = wqar_convertible();
		echo '<p>النوع الحالي: <strong>' . esc_html($types[$post->post_type]) . '</strong></p>';
		if ($post->post_status === 'auto-draft') { echo '<p class="description">احفظ المسودة أولًا لتتمكن من تحويلها.</p>'; return; }
		echo '<p class="description">احفظ تعديلاتك قبل التحويل. تبقى بيانات الحقول محفوظة فتعود كاملة إن رجعت للنوع الأول.</p>';
		foreach ($types as $slug => $label) {
			if ($slug === $post->post_type) continue;
			echo '<p><a class="button" href="' . esc_url(wqar_convert_url($post->ID, $slug)) . '">تحويل إلى ' . esc_html($label) . '</a></p>';
		}
	}, null, 'side', 'low', ['__back_compat_meta_box' => true]);
});


/* ===== محرر الكتل: حقول الكتاب والكراسة والمرئي والصوتي كلوحات في الشريط الجانبي ===== */
function wqar_sanitize_files($v) {
	$out = [];
	if (!is_array($v)) return $out;
	foreach ($v as $f) {
		if (!is_array($f)) continue;
		$url   = esc_url_raw(trim(isset($f['url']) ? (string) $f['url'] : ''));
		$url2  = esc_url_raw(trim(isset($f['url2']) ? (string) $f['url2'] : ''));
		$cover = esc_url_raw(trim(isset($f['cover']) ? (string) $f['cover'] : ''));
		if ($url === '' && $url2 === '' && $cover === '') continue;
		$pg = absint(isset($f['pages']) ? $f['pages'] : 0);
		$out[] = [
			'label' => sanitize_text_field(isset($f['label']) ? (string) $f['label'] : ''),
			'url'   => $url,
			'url2'  => $url2,
			'pages' => $pg ? (string) $pg : '',
			'desc'  => sanitize_text_field(isset($f['desc']) ? mb_substr((string) $f['desc'], 0, 160) : ''),
			'desc2' => sanitize_text_field(isset($f['desc2']) ? mb_substr((string) $f['desc2'], 0, 160) : ''),
			'summary' => sanitize_text_field(isset($f['summary']) ? mb_substr((string) $f['summary'], 0, 200) : ''),
			'cover' => $cover,
			'age'   => sanitize_text_field(isset($f['age']) ? (string) $f['age'] : ''),
		];
	}
	return $out;
}

add_action('init', function () {
	$auth = function ($allowed, $key, $post_id) { return current_user_can('edit_post', $post_id); };

	foreach (wqar_book_types() as $bt) {
		register_post_meta($bt, '_wqar_files', [
			'single' => true, 'type' => 'array', 'default' => [],
			'show_in_rest' => ['schema' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
				'label' => ['type' => 'string'], 'url' => ['type' => 'string'], 'url2' => ['type' => 'string'], 'pages' => ['type' => ['string', 'integer']], 'desc' => ['type' => 'string'], 'desc2' => ['type' => 'string'], 'summary' => ['type' => 'string'], 'cover' => ['type' => 'string'], 'age' => ['type' => 'string'],
			]]]],
			'sanitize_callback' => 'wqar_sanitize_files', 'auth_callback' => $auth,
		]);
		register_post_meta($bt, '_wqar_author', [
			'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true,
			'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => $auth,
		]);
		register_post_meta($bt, '_wqar_pages', [
			'single' => true, 'type' => 'integer', 'default' => 0, 'show_in_rest' => true,
			'sanitize_callback' => 'absint', 'auth_callback' => $auth,
		]);
	}

	foreach (wqar_media_post_types() as $mt) {
		register_post_meta($mt, '_wqar_media_url', [
			'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true,
			'sanitize_callback' => 'esc_url_raw', 'auth_callback' => $auth,
		]);
		register_post_meta($mt, '_wqar_media_duration', [
			'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true,
			'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => $auth,
		]);
		register_post_meta($mt, '_wqar_media_cover', [
			'single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true,
			'sanitize_callback' => 'esc_url_raw', 'auth_callback' => $auth,
		]);
	}
}, 25);

/* محتوى محمي بكلمة سر: لا تُكشف روابط ملفاته عبر REST */
foreach (['wqar_book', 'wqar_booklet', 'wqar_papers', 'wqar_learn', 'wqar_visual', 'wqar_audio'] as $wqar_rt0) {
	add_filter('rest_prepare_' . $wqar_rt0, function ($res, $post) {
		if (!wqar_locked($post)) return $res;
		$d = $res->get_data();
		if (isset($d['meta']) && is_array($d['meta'])) unset($d['meta']['_wqar_files'], $d['meta']['_wqar_media_url']);
		$res->set_data($d);
		return $res;
	}, 10, 2);
}

/* الحقل القديم _wqar_pdf يتزامن مع أول كتاب عند الحفظ من محرر الكتل */
function wqar_sync_legacy_pdf($post, $request) {
	$m = $request->get_param('meta');
	if (!is_array($m) || !array_key_exists('_wqar_files', $m)) return;
	$first = '';
	$files = get_post_meta($post->ID, '_wqar_files', true);
	if (is_array($files)) { foreach ($files as $f) { if (!empty($f['url'])) { $first = $f['url']; break; } } }
	update_post_meta($post->ID, '_wqar_pdf', $first);
}
add_action('rest_after_insert_wqar_book', 'wqar_sync_legacy_pdf', 10, 2);
add_action('rest_after_insert_wqar_booklet', 'wqar_sync_legacy_pdf', 10, 2);
add_action('rest_after_insert_wqar_papers', 'wqar_sync_legacy_pdf', 10, 2);
add_action('rest_after_insert_wqar_learn', 'wqar_sync_legacy_pdf', 10, 2);

add_action('enqueue_block_editor_assets', function () {
	$post = get_post();
	if (!$post || !isset(wqar_convertible()[$post->post_type])) return;
	wp_enqueue_media();
	wp_enqueue_script('wqar-editor', get_template_directory_uri() . '/assets/editor.js',
		['wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-block-editor', 'wp-core-data'],
		wp_get_theme()->get('Version'), true);
	$convert = [];
	if ($post->post_status !== 'auto-draft') {
		foreach (wqar_convertible() as $slug => $label) {
			if ($slug === $post->post_type) continue;
			$convert[] = ['label' => 'تحويل إلى ' . $label, 'url' => wqar_convert_url($post->ID, $slug)];
		}
	}
	wp_localize_script('wqar-editor', 'wqarEditor', [
		'files'   => in_array($post->post_type, wqar_book_types(), true) ? wqar_files_stored($post->ID) : [],
		'noun'    => wqar_item_noun($post->post_type),
		'convert' => $convert,
		'current' => wqar_convertible()[$post->post_type],
	]);
});


/* ===== كاتب المقالة: حقل في صفحة تحرير المقالة ===== */
add_action('add_meta_boxes_post', function () {
	add_meta_box('wqar_post_author', 'كاتب المقالة', function ($post) {
		wp_nonce_field('wqar_post_author', 'wqar_post_author_nonce');
		echo '<p style="margin:0"><input type="text" name="wqar_author" value="' . esc_attr((string) get_post_meta($post->ID, '_wqar_author', true)) . '" style="width:100%" placeholder="اسم الكاتب (اختياري)"></p>';
		echo '<p style="margin:8px 0 0"><input type="text" name="wqar_source" value="' . esc_attr((string) get_post_meta($post->ID, '_wqar_source', true)) . '" style="width:100%" placeholder="المصدر (اختياري)"></p>';
	}, 'post', 'side', 'high', ['__back_compat_meta_box' => true]);
});
add_action('save_post_post', function ($id) {
	if (!isset($_POST['wqar_post_author_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wqar_post_author_nonce'])), 'wqar_post_author')) return;
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
	if (!current_user_can('edit_post', $id)) return;
	update_post_meta($id, '_wqar_author', sanitize_text_field(wp_unslash(isset($_POST['wqar_author']) ? (string) $_POST['wqar_author'] : '')));
	update_post_meta($id, '_wqar_source', sanitize_text_field(wp_unslash(isset($_POST['wqar_source']) ? (string) $_POST['wqar_source'] : '')));
});
add_action('init', function () {
	register_post_meta('post', '_wqar_source', ['single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => function ($a, $k, $id) { return current_user_can('edit_post', $id); }]);
	register_post_meta('post', '_wqar_author', ['single' => true, 'type' => 'string', 'default' => '', 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => function ($a, $k, $id) { return current_user_can('edit_post', $id); }]);
});

<?php
if (!defined('ABSPATH')) exit;

/* ===== معاينة المشاركة على مواقع التواصل (Open Graph + Twitter Card) =====
   تجعل الرابط يظهر في واتساب وتيليجرام وفيسبوك وX ولينكدإن ببطاقة كبيرة (صورة عريضة + عنوان + وصف)
   بدل أيقونة الموقع الصغيرة.
   ترتيب اختيار الصورة: الصورة البارزة ← غلاف المرئي/الصوتي ← غلاف أول إصدار للكتاب ← أول صورة داخل المحتوى
                        ← «صورة المشاركة الافتراضية» (المظهر ← تخصيص ← هوية الموقع) ← الشعار ← أيقونة الموقع.
   تتوقف تلقائيًا إن كانت إضافة SEO (Yoast / Rank Math / AIOSEO / SEOPress) مفعّلة لتفادي تكرار الوسوم. */

function rw_social_preview_enabled() {
	$seo = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION');
	return (bool) apply_filters('rw_social_preview_enabled', !$seo);
}

/* صورة المشاركة الافتراضية في التخصيص (ضمن «هوية الموقع») */
add_action('customize_register', function ($wp) {
	$wp->add_setting('rw_og_default', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Cropped_Image_Control($wp, 'rw_og_default', [
		'section'       => 'title_tagline',
		'label'         => 'صورة المشاركة الافتراضية',
		'description'   => 'تظهر كبطاقة كبيرة عند مشاركة رابط الموقع أو أي صفحة بلا صورة (واتساب، تيليجرام، فيسبوك، X). المقاس الأمثل 1200×630 بكسل.',
		'width'         => 1200,
		'height'        => 630,
		'flex_width'    => false,
		'flex_height'   => false,
		'priority'      => 80,
	]));
});

/* معرّف تطبيق فيسبوك (اختياري) لإزالة تحذير fb:app_id في أداة تصحيح الأخطاء */
add_action('customize_register', function ($wp) {
	$wp->add_setting('rw_fb_app_id', ['default' => '', 'sanitize_callback' => function ($v) { return preg_replace('/\D+/', '', (string) $v); }]);
	$wp->add_control('rw_fb_app_id', [
		'section'     => 'title_tagline',
		'label'       => 'معرّف تطبيق فيسبوك (fb:app_id)',
		'description' => 'اختياري. أرقام فقط، من developers.facebook.com ← تطبيقاتي. يُزيل تحذير «fb:app_id غير موجود».',
		'type'        => 'text',
		'priority'    => 81,
	]);
});

/* يعيد [الرابط, العرض, الارتفاع] لمرفق بحجمه الكامل */
function rw_og_attachment($att_id) {
	$att_id = (int) $att_id;
	if ($att_id <= 0) return null;
	$src = wp_get_attachment_image_src($att_id, 'full');
	if (!$src || empty($src[0])) return null;
	return [$src[0], (int) $src[1], (int) $src[2]];
}

/* أول صورة داخل محتوى المقالة */
function rw_og_content_image($post) {
	if (!$post || post_password_required($post) || !preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $post->post_content, $m)) return null;
	$url = $m[1];
	if (strpos($url, '//') === 0) $url = 'https:' . $url;
	if (!preg_match('#^https?://#i', $url)) return null;
	/* تجاهل الصور الصغيرة (شعارات/أيقونات/مصغّرات) لأن فيسبوك يرفضها؛ نعتمد على لاحقة الاسم -150x150 */
	if (preg_match('/-(\d+)x(\d+)\.[a-z]{3,4}(\?.*)?$/i', $url, $d) && (int) $d[1] < 600) return null;
	$id = attachment_url_to_postid($url);
	if ($id && ($a = rw_og_attachment($id))) return $a[1] >= 600 ? $a : null;
	return [$url, 0, 0];
}

function rw_og_image() {
	if (is_singular()) {
		$post = get_queried_object();
		$id   = $post ? (int) $post->ID : 0;
		if ($id && !post_password_required($post)) {
			/* 1) الصورة البارزة بحجمها الكامل */
			if (has_post_thumbnail($id) && ($a = rw_og_attachment(get_post_thumbnail_id($id)))) return $a;
			/* 2) غلاف المرئي/الصوتي (رابط Drive أو صورة) */
			if (function_exists('rw_video_thumb') && in_array($post->post_type, ['rw_video', 'rw_audio'], true)) {
				$u = rw_video_thumb($id);
				if ($u) return [$u, 0, 0];
			}
			/* 3) غلاف أول إصدار من نوع صورة (كتب/كراسات/أوراق/تعلّم) */
			if ($post->post_type === 'rw_book' && function_exists('rw_files_stored')) {
				foreach ((array) rw_files_stored($id) as $e) {
					if (empty($e['cover'])) continue;
					$d = function_exists('rw_drive_id') ? rw_drive_id($e['cover']) : '';
					if ($d !== '') return ['https://drive.google.com/thumbnail?id=' . rawurlencode($d) . '&sz=w1000', 0, 0];
					if (function_exists('rw_is_image_url') && rw_is_image_url($e['cover'])) return [$e['cover'], 0, 0];
				}
			}
			/* 4) أول صورة داخل المحتوى */
			if (!is_front_page() && ($a = rw_og_content_image($post))) return $a;
		}
	}
	/* 5) الصورة الافتراضية من التخصيص */
	if ($a = rw_og_attachment(get_theme_mod('rw_og_default', 0))) return $a;
	/* 5.5) صورة المشاركة المضمّنة في الثيم (1200×630) */
	if (is_readable(get_template_directory() . '/assets/og-default.jpg')) return [get_template_directory_uri() . '/assets/og-default.jpg', 1200, 630];
	/* 6) الشعار ثم أيقونة الموقع */
	if ($a = rw_og_attachment(get_theme_mod('custom_logo'))) return $a;
	$icon = get_site_icon_url(512);
	return $icon ? [$icon, 512, 512] : null;
}

function rw_og_description() {
	$d = '';
	if (is_singular()) {
		$post = get_queried_object();
		if ($post && !post_password_required($post)) {
			$d = has_excerpt($post) ? get_the_excerpt($post) : wp_trim_words(wp_strip_all_tags(strip_shortcodes((string) $post->post_content)), 35, '…');
		}
	} elseif (is_category() || is_tag() || is_tax()) {
		$d = term_description();
	}
	$d = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $d)));
	return $d !== '' ? $d : (string) get_bloginfo('description');
}

add_action('wp_head', function () {
	if (!rw_social_preview_enabled() || is_404() || is_search()) return;

	$site  = get_bloginfo('name');
	$title = is_front_page() ? $site : wp_strip_all_tags(wp_get_document_title());
	if (is_singular() && ($t = get_the_title())) $title = wp_strip_all_tags($t);
	$desc  = rw_og_description();
	$url   = is_singular() ? get_permalink() : (is_front_page() ? home_url('/') : home_url(add_query_arg(null, null)));
	$img   = rw_og_image();
	/* بطاقة كبيرة إلا إذا كانت الصورة المتاحة صغيرة (شعار/أيقونة) فتبقى البطاقة المصغّرة */
	$large = $img && ($img[1] === 0 || $img[1] >= 600);

	$m = [
		['property', 'og:type',        is_singular() && !is_front_page() ? 'article' : 'website'],
		['property', 'og:site_name',   $site],
		['property', 'og:locale',      get_locale()],
		['property', 'og:title',       $title],
		['property', 'og:description', $desc],
		['property', 'og:url',         $url],
		['name',     'twitter:card',   $large ? 'summary_large_image' : 'summary'],
		['name',     'twitter:title',  $title],
		['name',     'twitter:description', $desc],
	];
	if ($fb = (string) get_theme_mod('rw_fb_app_id', '')) $m[] = ['property', 'fb:app_id', $fb];
	if ($img) {
		$m[] = ['property', 'og:image', $img[0]];
		if ($img[1] > 0 && $img[2] > 0) {
			$m[] = ['property', 'og:image:width',  (string) $img[1]];
			$m[] = ['property', 'og:image:height', (string) $img[2]];
		}
		$m[] = ['name', 'twitter:image', $img[0]];
	}
	if (is_singular() && !is_front_page()) {
		$m[] = ['property', 'article:published_time', get_the_date('c')];
		$m[] = ['property', 'article:modified_time',  get_the_modified_date('c')];
	}

	echo "\n<!-- rewaq social preview -->\n";
	foreach ($m as $row) {
		if ($row[2] === '') continue;
		$v = $row[1] === 'og:image' || $row[1] === 'twitter:image' || $row[1] === 'og:url' ? esc_url($row[2]) : esc_attr($row[2]);
		echo '<meta ' . $row[0] . '="' . esc_attr($row[1]) . '" content="' . $v . '">' . "\n";
	}
}, 5);

<?php
if (!defined('ABSPATH')) exit;

/* ===== معاينة المشاركة على مواقع التواصل (Open Graph + Twitter Card) =====
   تجعل الرابط يظهر في واتساب وتيليجرام وفيسبوك وX ولينكدإن ببطاقة كبيرة (صورة عريضة + عنوان + وصف)
   بدل أيقونة الموقع الصغيرة.
   ترتيب اختيار الصورة: الصورة البارزة ← غلاف المرئي/الصوتي ← غلاف أول إصدار ← أول صورة داخل المحتوى
                        ← «صورة المشاركة الافتراضية» (المظهر ← تخصيص ← هوية الموقع) ← الشعار ← أيقونة الموقع.
   تتوقف تلقائيًا إن كانت إضافة SEO (Yoast / Rank Math / AIOSEO / SEOPress) مفعّلة لتفادي تكرار الوسوم. */

function wqar_social_preview_enabled() {
	$seo = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION');
	return (bool) apply_filters('wqar_social_preview_enabled', !$seo);
}

/* صورة المشاركة الافتراضية في التخصيص (ضمن «هوية الموقع») */
add_action('customize_register', function ($wp) {
	$wp->add_setting('wqar_og_default', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Cropped_Image_Control($wp, 'wqar_og_default', [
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
	$wp->add_setting('wqar_fb_app_id', ['default' => '', 'sanitize_callback' => function ($v) { return preg_replace('/\D+/', '', (string) $v); }]);
	$wp->add_control('wqar_fb_app_id', [
		'section'     => 'title_tagline',
		'label'       => 'معرّف تطبيق فيسبوك (fb:app_id)',
		'description' => 'اختياري. أرقام فقط. يُزيل تحذير «fb:app_id غير موجود».',
		'type'        => 'text',
		'priority'    => 81,
	]);
});

/* يعيد [الرابط, العرض, الارتفاع] لمرفق بحجمه الكامل */
function wqar_og_attachment($att_id) {
	$att_id = (int) $att_id;
	if ($att_id <= 0) return null;
	$src = wp_get_attachment_image_src($att_id, 'full');
	if (!$src || empty($src[0])) return null;
	return [$src[0], (int) $src[1], (int) $src[2]];
}

/* أول صورة داخل محتوى المقالة */
function wqar_og_content_image($post) {
	if (!$post || post_password_required($post) || !preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $post->post_content, $m)) return null;
	$url = $m[1];
	if (strpos($url, '//') === 0) $url = 'https:' . $url;
	if (!preg_match('#^https?://#i', $url)) return null;
	/* تجاهل الصور الصغيرة (شعارات/أيقونات/مصغّرات) لأن فيسبوك يرفضها؛ نعتمد على لاحقة الاسم -150x150 */
	if (preg_match('/-(\d+)x(\d+)\.[a-z]{3,4}(\?.*)?$/i', $url, $d) && (int) $d[1] < 600) return null;
	$id = attachment_url_to_postid($url);
	if ($id && ($a = wqar_og_attachment($id))) return $a[1] >= 600 ? $a : null;
	return [$url, 0, 0];
}

function wqar_og_image() {
	if (is_singular()) {
		$post = get_queried_object();
		$id   = $post ? (int) $post->ID : 0;
		if ($id) {
			/* 1) الصورة البارزة بحجمها الكامل */
			if (has_post_thumbnail($id) && ($a = wqar_og_attachment(get_post_thumbnail_id($id)))) return $a;
			/* 2) غلاف المرئي/الصوتي (رابط Drive أو صورة) */
			if (function_exists('wqar_media_thumb') && in_array($post->post_type, ['wqar_visual', 'wqar_audio'], true)) {
				$u = wqar_media_thumb($id);
				if ($u) return [$u, 0, 0];
			}
			/* 3) غلاف أول إصدار من نوع صورة (كتب/كراسات/أوراق/تعلّم) */
			if (function_exists('wqar_files_stored') && function_exists('wqar_preview_kind')) {
				foreach ((array) wqar_files_stored($id) as $e) {
					if (!empty($e['cover']) && wqar_preview_kind($e['cover']) === 'image') return [$e['cover'], 0, 0];
				}
			}
			/* 4) أول صورة داخل المحتوى */
			if (!is_front_page() && ($a = wqar_og_content_image($post))) return $a;
		}
	}
	/* 5) الصورة الافتراضية من التخصيص */
	if ($a = wqar_og_attachment(get_theme_mod('wqar_og_default', 0))) return $a;
	/* 5.5) صورة المشاركة المضمّنة في الثيم (1200×630) */
	if (is_readable(get_template_directory() . '/assets/og-default.jpg')) return [get_template_directory_uri() . '/assets/og-default.jpg', 1200, 630];
	/* 6) الشعار ثم أيقونة الموقع */
	if ($a = wqar_og_attachment(get_theme_mod('custom_logo'))) return $a;
	$icon = get_site_icon_url(512);
	return $icon ? [$icon, 512, 512] : null;
}

/* نص الوصف: فاصل مكان كل سطر أو فقرة كي لا تلتصق الكلمات، وبلا رموز [مختصرة] متبقية من إضافات قديمة */
function wqar_og_text($t) {
	$t = preg_replace('#<(?:br|/p|/h[1-6]|/li|/div|/td|/tr|/figcaption|/a)\b[^>]*>#i', ' $0', strip_shortcodes((string) $t));
	$t = html_entity_decode(wp_strip_all_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/\[\/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]/i', ' ', $t)));
}

/* عنوان الرئيسية ووصفها في تبويب المتصفح ومعاينة الرابط */
add_action('customize_register', function ($wp) {
	$wp->add_setting('wqar_og_title', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_og_title', ['section' => 'title_tagline', 'type' => 'text', 'priority' => 78, 'label' => 'عنوان الرئيسية في تبويب المتصفح وعند المشاركة', 'description' => 'اتركه فارغًا ليكون اسم الموقع.']);
	$wp->add_setting('wqar_og_desc', ['default' => wqar_og_desc_default(), 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_og_desc', ['section' => 'title_tagline', 'type' => 'text', 'priority' => 79, 'label' => 'وصف الموقع عند المشاركة', 'description' => 'يظهر تحت العنوان في واتساب وتيليجرام ونتائج البحث، ومع كل صفحة لا وصف لها.']);
});
function wqar_og_desc_default() { return 'كتب ومرئيات ومقالات وتطبيقات نافعة للأسرة'; }
function wqar_og_site() { return wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES); }
function wqar_og_home_title() {
	$t = trim((string) get_theme_mod('wqar_og_title', ''));
	return $t !== '' ? $t : wqar_og_site();
}
function wqar_og_home_desc() {
	$d = trim((string) get_theme_mod('wqar_og_desc', wqar_og_desc_default()));
	return $d !== '' ? $d : wqar_og_desc_default();
}
add_filter('document_title_parts', function ($p) {
	if (is_front_page()) { $p['title'] = wqar_og_home_title(); unset($p['tagline']); }
	return $p;
}, 20);

/* وصف صفحة ليس لها وصف مكتوب: السطر الذي تحت عنوان القسم في الموقع نفسه، أو نوع المحتوى واسم الموقع */
function wqar_og_auto_desc() {
	$k = function_exists('wqar_launch_view') ? wqar_launch_view() : '';
	if ($k !== '') return (string) wqar_nh($k . '_sub');
	if (wqar_rt_ctx()) {
		$t = wqar_rtype();
		return in_array($t, ['print', 'visual', 'article', 'audio'], true) ? (string) wqar_hm('sub_' . $t) : (string) wqar_rt_text('hero_sub');
	}
	if (is_singular('wqar_visual')) return 'مقطع مرئي من ' . wqar_og_site();
	if (is_singular('wqar_audio')) return 'مقطع صوتي من ' . wqar_og_site();
	if (is_category() || is_tag() || is_tax()) return '«' . single_term_title('', false) . '» في ' . wqar_og_site();
	return '';
}

function wqar_og_description() {
	$d = '';
	if (is_front_page()) return wqar_og_home_desc();
	if (is_singular()) {
		$post = get_queried_object();
		if ($post && !post_password_required($post)) {
			$d = wqar_og_text(has_excerpt($post) ? get_the_excerpt($post) : $post->post_content);
			if (!has_excerpt($post)) $d = wp_trim_words($d, 35, '…');
		}
	} elseif (is_category() || is_tag() || is_tax()) {
		$d = term_description();
	}
	$d = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $d)));
	if ($d === '') $d = trim(wqar_og_auto_desc());
	return $d !== '' ? $d : wqar_og_home_desc();
}

add_action('wp_head', function () {
	if (!wqar_social_preview_enabled() || is_404() || is_search()) return;

	$site  = get_bloginfo('name');
	$title = is_front_page() ? wqar_og_home_title() : wp_strip_all_tags(wp_get_document_title());
	if (is_singular() && !is_front_page() && ($t = get_the_title())) $title = wp_strip_all_tags($t);
	$desc  = wqar_og_description();
	$url   = is_singular() ? get_permalink() : (is_front_page() ? home_url('/') : home_url(add_query_arg(null, null)));
	$img   = wqar_og_image();
	/* بطاقة كبيرة إلا إذا كانت الصورة المتاحة صغيرة (شعار/أيقونة) فتبقى البطاقة المصغّرة */
	$large = $img && ($img[1] === 0 || $img[1] >= 600);

	$m = [
		['property', 'og:type',        is_singular() && !is_front_page() ? 'article' : 'website'],
		['property', 'og:site_name',   $site],
		['property', 'og:locale',      get_locale()],
		['property', 'og:title',       $title],
		['name',     'description',    $desc],
		['property', 'og:description', $desc],
		['property', 'og:url',         $url],
		['name',     'twitter:card',   $large ? 'summary_large_image' : 'summary'],
		['name',     'twitter:title',  $title],
		['name',     'twitter:description', $desc],
	];
	if ($fb = (string) get_theme_mod('wqar_fb_app_id', '')) $m[] = ['property', 'fb:app_id', $fb];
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

	echo "\n<!-- wqar social preview -->\n";
	foreach ($m as $row) {
		if ($row[2] === '') continue;
		$v = $row[1] === 'og:image' || $row[1] === 'twitter:image' || $row[1] === 'og:url' ? esc_url($row[2]) : esc_attr($row[2]);
		echo '<meta ' . $row[0] . '="' . esc_attr($row[1]) . '" content="' . $v . '">' . "\n";
	}
}, 5);

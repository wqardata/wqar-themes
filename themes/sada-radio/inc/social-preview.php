<?php
if (!defined('ABSPATH')) exit;

/* ===== معاينة المشاركة على مواقع التواصل (Open Graph + Twitter Card) =====
   تجعل الرابط يظهر في واتساب وتيليجرام وفيسبوك وX ولينكدإن ببطاقة كبيرة (صورة + عنوان + وصف).
   ترتيب اختيار الصورة: الصورة البارزة (إن كانت 600 بكسل عرضًا فأكثر) ← «صورة المشاركة الافتراضية» من التخصيص
                        ← الصورة المضمّنة في القالب (assets/og-default.jpg).
   تتوقف تلقائيًا إن كانت إضافة SEO (Yoast / Rank Math / AIOSEO / SEOPress) مفعّلة لتفادي تكرار الوسوم. */

function sada_social_preview_enabled() {
	$seo = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION');
	return (bool) apply_filters('sada_social_preview_enabled', !$seo);
}

add_action('customize_register', function ($wp) {
	$wp->add_setting('sada_og_default', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Cropped_Image_Control($wp, 'sada_og_default', [
		'section'     => 'title_tagline',
		'label'       => 'صورة المشاركة الافتراضية',
		'description' => 'تظهر كبطاقة كبيرة عند مشاركة رابط الموقع أو أي صفحة بلا صورة. المقاس الأمثل 1200×630 بكسل. وإن تركتها فارغة تُستخدم الصورة المضمّنة في القالب.',
		'width'       => 1200,
		'height'      => 630,
		'flex_width'  => false,
		'flex_height' => false,
		'priority'    => 80,
	]));
	/* معرّف تطبيق فيسبوك (اختياري) لإزالة تحذير fb:app_id في أداة تصحيح الأخطاء */
	$wp->add_setting('sada_fb_app_id', ['default' => '', 'sanitize_callback' => function ($v) { return preg_replace('/\D+/', '', (string) $v); }]);
	$wp->add_control('sada_fb_app_id', [
		'section'     => 'title_tagline',
		'label'       => 'معرّف تطبيق فيسبوك (fb:app_id)',
		'description' => 'اختياري. أرقام فقط. يُزيل تحذير «fb:app_id غير موجود».',
		'type'        => 'text',
		'priority'    => 81,
	]);
});

/* يعيد [الرابط, العرض, الارتفاع] لمرفق بحجمه الكامل */
function sada_og_attachment($att_id) {
	$att_id = (int) $att_id;
	if ($att_id <= 0) return null;
	$src = wp_get_attachment_image_src($att_id, 'full');
	if (!$src || empty($src[0])) return null;
	return [$src[0], (int) $src[1], (int) $src[2]];
}

function sada_og_image() {
	if (is_singular()) {
		$post = get_queried_object();
		$id   = $post ? (int) $post->ID : 0;
		if ($id && !post_password_required($post) && has_post_thumbnail($id)) {
			$a = sada_og_attachment(get_post_thumbnail_id($id));
			if ($a && $a[1] >= 600) return $a; /* الصور الأصغر (شعار/مصغّر) يرفضها فيسبوك */
		}
	}
	if ($a = sada_og_attachment(get_theme_mod('sada_og_default', 0))) return $a;
	$f = get_template_directory() . '/assets/og-default.jpg';
	if (is_readable($f)) return [get_template_directory_uri() . '/assets/og-default.jpg', 1200, 630];
	return null;
}

/* نص الوصف: فاصل مكان كل سطر أو فقرة كي لا تلتصق الكلمات، وبلا رموز [مختصرة] متبقية من إضافات قديمة */
function sada_og_text($t) {
	$t = preg_replace('#<(?:br|/p|/h[1-6]|/li|/div|/td|/tr|/figcaption|/a)\b[^>]*>#i', ' $0', strip_shortcodes((string) $t));
	$t = html_entity_decode(wp_strip_all_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/\[\/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]/i', ' ', $t)));
}

/* عنوان الرئيسية ووصفها في تبويب المتصفح ومعاينة الرابط */
add_action('customize_register', function ($wp) {
	$wp->add_setting('sada_og_title', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('sada_og_title', ['section' => 'title_tagline', 'type' => 'text', 'priority' => 78, 'label' => 'عنوان الرئيسية في تبويب المتصفح وعند المشاركة', 'description' => 'اتركه فارغًا ليكون اسم الموقع.']);
	$wp->add_setting('sada_og_desc', ['default' => sada_og_desc_default(), 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('sada_og_desc', ['section' => 'title_tagline', 'type' => 'text', 'priority' => 79, 'label' => 'وصف الموقع عند المشاركة', 'description' => 'يظهر تحت العنوان في واتساب وتيليجرام ونتائج البحث، ومع كل صفحة لا وصف لها.']);
});
function sada_og_desc_default() { return 'صوتيات نقية تبث أنسام الراحة والمتعة والفائدة'; }
function sada_og_site() { return wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES); }
function sada_og_home_title() {
	$t = trim((string) get_theme_mod('sada_og_title', ''));
	return $t !== '' ? $t : sada_og_site();
}
function sada_og_home_desc() {
	$d = trim((string) get_theme_mod('sada_og_desc', sada_og_desc_default()));
	return $d !== '' ? $d : sada_og_desc_default();
}
add_filter('document_title_parts', function ($p) {
	if (is_front_page()) { $p['title'] = sada_og_home_title(); unset($p['tagline']); }
	return $p;
}, 20);

/* وصف صفحة ليس لها وصف مكتوب: قسم المقطع ومدته، أو سطر المصحف الصوتي من اللوحة */
function sada_og_auto_desc() {
	if (sada_is_mushaf_page()) return (string) sada_opt('mushaf_sub');
	if (is_singular('episode')) {
		$id  = get_queried_object_id();
		$t   = get_the_terms($id, 'episode_cat');
		$dur = trim((string) get_post_meta($id, '_sada_duration', true));
		return implode(' · ', array_filter([$t && !is_wp_error($t) ? $t[0]->name : '', $dur !== '' ? 'المدة ' . $dur : '', 'استمع إليه في ' . sada_og_site()]));
	}
	if (is_category() || is_tag() || is_tax()) return '«' . single_term_title('', false) . '» في ' . sada_og_site();
	return '';
}

function sada_og_description() {
	$d = '';
	if (is_front_page()) return sada_og_home_desc();
	if (is_singular()) {
		$post = get_queried_object();
		if ($post && !post_password_required($post)) {
			$d = sada_og_text(has_excerpt($post) ? get_the_excerpt($post) : $post->post_content);
			if (!has_excerpt($post)) $d = wp_trim_words($d, 35, '…');
		}
	} elseif (is_category() || is_tag() || is_tax()) {
		$d = term_description();
	}
	$d = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $d)));
	if ($d === '') $d = trim(sada_og_auto_desc());
	return $d !== '' ? $d : sada_og_home_desc();
}

add_action('wp_head', function () {
	if (!sada_social_preview_enabled() || is_404() || is_search()) return;

	$site  = get_bloginfo('name');
	$title = is_front_page() ? sada_og_home_title() : wp_strip_all_tags(wp_get_document_title());
	if (is_singular() && !is_front_page() && ($t = get_the_title())) $title = wp_strip_all_tags($t);
	$desc  = sada_og_description();
	$url   = is_singular() ? get_permalink() : (is_front_page() ? home_url('/') : get_pagenum_link(max(1, (int) get_query_var('paged')), false));
	$img   = sada_og_image();
	$large = $img && ($img[1] === 0 || $img[1] >= 600);

	$m = [
		['property', 'og:type',        is_singular() && !is_front_page() ? 'article' : 'website'],
		['property', 'og:site_name',   $site],
		['property', 'og:locale',      get_locale()],
		['property', 'og:title',       $title],
		['name',     'description',    $desc],
		['property', 'og:description', $desc],
		['property', 'og:url',         $url],
		['property', 'fb:app_id',      (string) get_theme_mod('sada_fb_app_id', '')],
		['name',     'twitter:card',   $large ? 'summary_large_image' : 'summary'],
		['name',     'twitter:title',  $title],
		['name',     'twitter:description', $desc],
	];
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

	echo "\n<!-- sada social preview -->\n";
	foreach ($m as $row) {
		if ($row[2] === '') continue;
		$v = $row[1] === 'og:image' || $row[1] === 'twitter:image' || $row[1] === 'og:url' ? esc_url($row[2]) : esc_attr($row[2]);
		echo '<meta ' . $row[0] . '="' . esc_attr($row[1]) . '" content="' . $v . '">' . "\n";
	}
}, 5);

/* ===== بيانات منظَّمة (JSON-LD) =====
   تساعد محركات البحث على فهم أن صفحة الحلقة حلقة صوتية ضمن سلسلة الإذاعة.
   رابط الصوت فيها هو الرابط العام دائمًا (بلا مفتاح جوجل). وتتوقف مع إضافات SEO مثل وسوم المشاركة. */
add_action('wp_head', function () {
	if (!sada_social_preview_enabled()) return;
	$station = sada_opt('station') ?: get_bloginfo('name');
	$data = null;

	if (is_front_page()) {
		$data = [
			'@context' => 'https://schema.org',
			'@type'    => 'WebSite',
			'name'     => $station,
			'url'      => home_url('/'),
			'inLanguage' => 'ar',
		];
		$d = trim((string) get_bloginfo('description'));
		if ($d !== '') $data['description'] = $d;
	} elseif (is_singular('episode')) {
		$post = get_queried_object();
		if (!$post || post_password_required($post)) return;
		$audio = (string) get_post_meta($post->ID, '_sada_audio', true);
		$data = [
			'@context'      => 'https://schema.org',
			'@type'         => 'PodcastEpisode',
			'name'          => wp_strip_all_tags(get_the_title($post)),
			'url'           => get_permalink($post),
			'datePublished' => get_the_date('c', $post),
			'dateModified'  => get_the_modified_date('c', $post),
			'inLanguage'    => 'ar',
			'description'   => sada_og_description(),
			'partOfSeries'  => ['@type' => 'PodcastSeries', 'name' => $station, 'url' => home_url('/')],
		];
		if ($audio !== '') {
			$did = sada_drive_id_from_url($audio);
			$data['associatedMedia'] = ['@type' => 'MediaObject', 'contentUrl' => $did ? sada_audio_plain_src($did) : esc_url_raw($audio)];
		}
		$img = sada_og_image();
		if ($img) $data['image'] = $img[0];
	}

	if ($data) {
		echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' . "\n";
	}
}, 6);

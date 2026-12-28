<?php
if (!defined('ABSPATH')) exit;

/* روابط المنصات والقنوات: تُعدَّل من المظهر ← تخصيص ← وقار: الروابط */
function wqar_link_defaults() {
	return [
		'releases' => ['label' => 'رابط إصداراتنا',       'default' => ''], /* فارغ = رابط صفحة المقالات الدائم تلقائيًا (انظر wqar_links) */
		'edu'      => ['label' => 'رواق العلم',           'default' => 'https://edu.wqargroup.com/'],
		'kids'     => ['label' => 'عالم الصغار',          'default' => 'https://kids.wqargroup.com/'],
		'anasheed' => ['label' => 'أناشيد',               'default' => 'https://t.me/wqaranashed'],
		'telegram' => ['label' => 'تليجرام',              'default' => 'https://t.me/wqargroup'],
		'youtube'  => ['label' => 'يوتيوب',               'default' => 'https://www.youtube.com/@wqargroup'],
		'x'        => ['label' => 'إكس (تويتر)',          'default' => 'https://x.com/wqargroup'],
		'facebook'  => ['label' => 'فيسبوك',              'default' => ''],
		'instagram' => ['label' => 'إنستجرام',            'default' => ''],
		'tiktok'    => ['label' => 'تيك توك',             'default' => ''],
		'whatsapp'  => ['label' => 'واتساب (رابط wa.me/رقمك)', 'default' => ''],
		'email'     => ['label' => 'البريد (mailto:name@site.com)', 'default' => ''],
	];
}
/* يحوّل أي رابط داخلي بصيغة ?page_id=N أو ?p=N إلى رابطه الدائم الحالي، فيتبع إعدادات الروابط الدائمة في ووردبريس */
function wqar_pretty_url($url) {
	$url = trim((string) $url);
	if ($url === '' || strpos($url, '?') === false) return $url;
	$u = wp_parse_url($url);
	if (empty($u['query']) || (!empty($u['host']) && $u['host'] !== wp_parse_url(home_url('/'), PHP_URL_HOST))) return $url;
	parse_str($u['query'], $q);
	$id = !empty($q['page_id']) ? (int) $q['page_id'] : (!empty($q['p']) ? (int) $q['p'] : 0);
	if ($id && get_post_status($id) === 'publish') {
		$pl = get_permalink($id);
		if ($pl) return $pl;
	}
	return $url;
}

function wqar_links() {
	$out = [];
	foreach (wqar_link_defaults() as $k => $d) {
		$out[$k] = wqar_pretty_url(get_theme_mod('wqar_link_' . $k, $d['default']));
	}
	if ($out['releases'] === '') $out['releases'] = wqar_posts_page_url();
	return $out;
}

/* ===== الخطوط ===== */
function wqar_fonts() {
	return [
		'system'   => ['label' => 'خط النظام (بدون تحميل، الأسرع)', 'family' => 'Tahoma', 'gf' => ''],
		'plex'     => ['label' => 'IBM Plex Sans Arabic',  'family' => 'IBM Plex Sans Arabic', 'gf' => 'IBM+Plex+Sans+Arabic:wght@400;500;600;700'],
		'cairo'    => ['label' => 'Cairo (القاهرة)',        'family' => 'Cairo',                'gf' => 'Cairo:wght@400;500;600;700'],
		'tajawal'  => ['label' => 'Tajawal (تجوّل)',        'family' => 'Tajawal',              'gf' => 'Tajawal:wght@400;500;700'],
		'almarai'  => ['label' => 'Almarai (المرعي)',       'family' => 'Almarai',              'gf' => 'Almarai:wght@400;700'],
		'readex'   => ['label' => 'Readex Pro',             'family' => 'Readex Pro',           'gf' => 'Readex+Pro:wght@400;500;600'],
		'kufi'     => ['label' => 'Noto Kufi Arabic (كوفي)', 'family' => 'Noto Kufi Arabic',    'gf' => 'Noto+Kufi+Arabic:wght@400;500;700'],
		'naskh'    => ['label' => 'Noto Naskh Arabic (نسخ)', 'family' => 'Noto Naskh Arabic',   'gf' => 'Noto+Naskh+Arabic:wght@400;500;700'],
		'amiri'    => ['label' => 'Amiri (أميري)',          'family' => 'Amiri',                'gf' => 'Amiri:wght@400;700'],
		'reem'     => ['label' => 'Reem Kufi (ريم كوفي)',   'family' => 'Reem Kufi',            'gf' => 'Reem+Kufi:wght@500;700'],
		'messiri'  => ['label' => 'El Messiri (المسيري)',   'family' => 'El Messiri',           'gf' => 'El+Messiri:wght@500;700'],
		'changa'   => ['label' => 'Changa',                 'family' => 'Changa',               'gf' => 'Changa:wght@400;600'],
	];
}
function wqar_font_choice($key, $default) {
	$k = get_theme_mod($key, $default);
	return isset(wqar_fonts()[$k]) ? $k : $default;
}
function wqar_font_parts() {
	// key => [label, selector, يدعم الحجم؟, عنوان كبير (clamp)؟]
	return [
		'menu'           => ['القائمة الرئيسية',            '.site-nav a, .nav-toggle',                 true,  false],
		'brand'          => ['اسم الموقع في الهيدر',         '.brand a, .brand__name',                   true,  false],
		'hero_title'     => ['عنوان الواجهة الرئيسية',       '.hero h1',                                 false, false],
		'hero_text'      => ['وصف الواجهة الرئيسية',         '.hero__text p',                            true,  false],
		'section_title'  => ['عناوين الأقسام',               '.section__title',                          true,  true],
		'section_sub'    => ['العناوين الفرعية (مطبوعات، مرئيات…)', '.section__subtitle',          true,  true],
		'card_title'     => ['عناوين بطاقات الإصدارات',      '.card h3, .feature__body h2',              true,  false],
		'card_text'      => ['نص بطاقات الإصدارات',          '.card p',                                  true,  false],
		'platform_title' => ['عناوين المنصات',               '.platform h3',                             false, false],
		'platform_text'  => ['وصف المنصات',                  '.platform p',                              false, false],
		'buttons'        => ['الأزرار',                      '.btn',                                     true,  false],
		'article_title'  => ['عنوان صفحة الإصدار',           '.release h1',                              true,  true],
		'article_text'   => ['نص صفحة الإصدار والمحتوى',     '.lead, .prose',                            true,  false],
		'book_title'     => ['عنوان صفحة الكتاب',             '.book__title',                             true,  true],
		'book_card_title'=> ['عناوين أقسام الكتاب (بيانات الكتاب، حول الكتاب، الإصدارات)', '.bk-card__title',     true,  false],
		'book_text'      => ['نص بيانات الكتاب والإصدارات',  '.bk-row, .ed__head, .ed__name',            true,  false],
		'footer'         => ['الفوتر',                       '.site-footer, .site-footer p, .site-footer a', true, false],
	];
}
function wqar_sanitize_part_font($v) { return ($v === 'default' || isset(wqar_fonts()[$v])) ? $v : 'default'; }
function wqar_sanitize_part_weight($v) { return in_array((string) $v, ['', '400', '500', '600', '700', '800'], true) ? (string) $v : ''; }

function wqar_fonts_url() {
	$all = wqar_fonts();
	$gf  = [];
	foreach ([wqar_font_choice('wqar_font_body', 'plex'), wqar_font_choice('wqar_font_heading', 'reem')] as $k) {
		if (!empty($all[$k]['gf'])) $gf[$all[$k]['gf']] = true;
	}
	foreach (array_keys(wqar_font_parts()) as $pk) {
		$pv = get_theme_mod('wqar_fp_' . $pk . '_font', 'default');
		if ($pv !== 'default' && !empty($all[$pv]['gf'])) $gf[$all[$pv]['gf']] = true;
	}
	if (!$gf) return '';
	return 'https://fonts.googleapis.com/css2?family=' . implode('&family=', array_keys($gf)) . '&display=swap';
}
function wqar_font_stack($key) {
	$all = wqar_fonts();
	$fam = $all[$key]['family'];
	return '"' . $fam . '", "IBM Plex Sans Arabic", Tahoma, Arial, sans-serif';
}
function wqar_sanitize_font($v) { return isset(wqar_fonts()[$v]) ? $v : 'plex'; }

/* ===== الشعار ===== */
function wqar_logo_img($key, $class) {
	$id = (int) get_theme_mod($key, 0);
	if (!$id) return '';
	$img = wp_get_attachment_image($id, 'full', false, ['class' => $class, 'alt' => get_bloginfo('name'), 'loading' => 'eager']);
	return $img ? '<a class="custom-logo-link" href="' . esc_url(home_url('/')) . '" rel="home">' . $img . '</a>' : '';
}
function wqar_header_logo() {
	$html = wqar_logo_img('wqar_logo_image', 'custom-logo');
	if ($html) return $html;
	return has_custom_logo() ? get_custom_logo() : '';
}

/* ===== المنصات ===== */
function wqar_platforms() {
	return [
		'edu'      => ['name' => 'رواق العلم',  'desc' => 'منصة لتيسير العلوم الشرعية.',  'btn' => 'ادخل المنصة',  'blank' => false],
		'kids'     => ['name' => 'عالم الصغار', 'desc' => 'منصة ترفيهية هادفة للأطفال.', 'btn' => 'ابدأ المشاهدة', 'blank' => false],
		'anasheed' => ['name' => 'أناشيد',      'desc' => 'أناشيد بدون إيقاع.',          'btn' => 'انضم للقناة',  'blank' => true],
	];
}
function wqar_pf($key, $field) {
	$d = wqar_platforms()[$key];
	return get_theme_mod('wqar_pf_' . $key . '_' . $field, $d[$field] ?? '');
}

/* هل الهيدر الشفاف فوق الواجهة فعّال؟ (الرئيسية فقط، الواجهة ظاهرة وبملء العرض) */
function wqar_header_overlay_active() {
	return is_front_page()
		&& get_theme_mod('wqar_header_overlay', false)
		&& get_theme_mod('wqar_hero_show', true)
		&& wqar_home_text('hero_size_mode') !== 'boxed';
}
add_filter('body_class', function ($c) {
	if (wqar_header_overlay_active()) $c[] = 'wqar-header-overlay';
	return $c;
});

/* عدد خانات المنصات الإضافية في المظهر ← تخصيص */
function wqar_extra_platform_slots() { return 6; }

/* كل المنصات المعروضة مرتبة برقم الترتيب: الأساسية (المفعّلة ولها رابط) ثم الإضافية (التي لها اسم ورابط) */
function wqar_platform_items() {
	$l     = wqar_links();
	$items = [];
	$n     = 0;
	foreach (wqar_platforms() as $k => $d) {
		$n++;
		if (empty($l[$k]) || !get_theme_mod('wqar_pf_' . $k . '_show', true)) continue;
		$items[] = [
			'track' => $k, 'url' => $l[$k], 'name' => wqar_pf($k, 'name'), 'desc' => wqar_pf($k, 'desc'),
			'btn' => wqar_pf($k, 'btn'), 'logo' => (int) get_theme_mod('wqar_pf_' . $k . '_logo', 0),
			'order' => (int) get_theme_mod('wqar_pf_' . $k . '_order', $n),
		];
	}
	$core = count(wqar_platforms());
	for ($i = 1; $i <= wqar_extra_platform_slots(); $i++) {
		$url  = get_theme_mod("wqar_xpf_{$i}_url", '');
		$name = get_theme_mod("wqar_xpf_{$i}_name", '');
		if ($url === '' || $name === '') continue;
		$items[] = [
			'track' => $name, 'url' => $url, 'name' => $name, 'desc' => get_theme_mod("wqar_xpf_{$i}_desc", ''),
			'btn' => get_theme_mod("wqar_xpf_{$i}_btn", 'ادخل المنصة'), 'logo' => (int) get_theme_mod("wqar_xpf_{$i}_logo", 0),
			'order' => (int) get_theme_mod("wqar_xpf_{$i}_order", $core + $i),
		];
	}
	foreach ($items as $i => $it) $items[$i]['pos'] = $i;
	usort($items, function ($a, $b) {
		return ($a['order'] <=> $b['order']) ?: ($a['pos'] <=> $b['pos']);
	});
	return $items;
}

/* ===== الواجهة الرئيسية (Hero) ===== */
function wqar_hex_rgb($hex) {
	$hex = ltrim((string) $hex, '#');
	if (strlen($hex) === 3) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
	if (strlen($hex) !== 6) return '16,48,47';
	return hexdec(substr($hex, 0, 2)) . ',' . hexdec(substr($hex, 2, 2)) . ',' . hexdec(substr($hex, 4, 2));
}
/* أيقونات أزرار الواجهة العلوية (تتلوّن بلون نص الزر) */
function wqar_hero_btn_icons() {
	return [
		''         => 'بدون أيقونة',
		'book'     => 'كتاب مفتوح',
		'search'   => 'بحث',
		'download' => 'تحميل',
		'telegram' => 'تليجرام',
		'arrow'    => 'سهم',
	];
}
function wqar_hero_btn_icon($key) {
	$d = [
		'book'     => '<path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/>',
		'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
		'telegram' => '<path d="M21.8 3.4 2.6 10.8l5.2 2 2 6.5 3-3.6 5.2 3.9z"/>',
		'arrow'    => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
	];
	if (!isset($d[$key])) return '';
	return '<svg class="btn__icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d[$key] . '</svg>';
}

function wqar_hero_btn_attrs($url) {
	return ''; /* كل الروابط تفتح في الشاشة نفسها */
}

/* ===== أيقونات وسائل التواصل ===== */
function wqar_socials() {
	$s = 'fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"';
	return [
		'telegram' => ['label' => 'تليجرام', 'svg' => '<path d="M21.8 3.4 2.6 10.8l5.2 2 2 6.5 3-3.6 5.2 3.9z"/>'],
		'youtube'  => ['label' => 'يوتيوب',  'svg' => '<path fill-rule="evenodd" d="M4 5h16a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H4a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3zm6 4v6l5.5-3z"/>'],
		'x'        => ['label' => 'إكس',     'svg' => '<path d="M4.5 4.5l15 15M19.5 4.5l-15 15" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>'],
		'facebook' => ['label' => 'فيسبوك',  'svg' => '<path d="M14 8V6.6c0-.7.2-1.1 1.2-1.1H17V2.2h-2.5C11.8 2.2 10 3.8 10 6.4V8H7.5v3.4H10V22h4V11.4h2.6L17 8h-3z"/>'],
		'instagram'=> ['label' => 'إنستجرام','svg' => '<rect x="3" y="3" width="18" height="18" rx="5" ' . $s . '/><circle cx="12" cy="12" r="4" ' . $s . '/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor" stroke="none"/>'],
		'tiktok'   => ['label' => 'تيك توك', 'svg' => '<path d="M16.5 3c.3 2.3 1.7 3.9 4 4.1v3.2a7.3 7.3 0 0 1-4-1.3v6.2a5.8 5.8 0 1 1-5.8-5.8v3.3a2.6 2.6 0 1 0 2.6 2.5V3z"/>'],
		'whatsapp' => ['label' => 'واتساب',  'svg' => '<path d="M3 21l1.7-4.9A9 9 0 1 1 8.2 19.4z" ' . $s . '/><path d="M9 8.6c0 3.2 3.2 6.4 6.4 6.4l1.4-1.4-2.1-1.1-.9.8c-1-.4-1.9-1.3-2.3-2.3l.8-.9-1.1-2.1z"/>'],
		'email'    => ['label' => 'البريد',  'svg' => '<rect x="3" y="5" width="18" height="14" rx="2.5" ' . $s . '/><path d="M4 7.5l8 6 8-6" ' . $s . '/>'],
	];
}
/* $style: icons | text | both. القائمة والترتيب والأيقونات من wqar_social_items() */
function wqar_social_html($ctx, $style = 'icons') {
	$items = wqar_social_items();
	if (!$items) return '';
	$tip    = get_theme_mod('wqar_sc_title', true);
	$out    = '';
	foreach ($items as $it) {
		$label = esc_attr($it['label']);
		$ext   = $it['ext'] ? ' rel="noopener"' : '';
		$svg   = $it['icon']
			? wp_get_attachment_image($it['icon'], 'thumbnail', false, ['class' => 'social-icon social-icon--img', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy'])
			: '<svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $it['svg'] . '</svg>';
		$text  = '<span class="social-text">' . esc_html($it['label']) . '</span>';
		$inner = $style === 'text' ? $text : ($style === 'both' ? $svg . $text : $svg);
		$out  .= '<a class="social-link social-link--' . esc_attr($it['key']) . '" href="' . esc_url($it['url']) . '"' . $ext . ' aria-label="' . $label . '"' . ($tip ? ' title="' . $label . '"' : '') . ' data-track="follow" data-item="' . esc_attr($it['track'] . '-' . $ctx) . '">' . $inner . '</a>';
	}
	$shape = get_theme_mod('wqar_sc_' . $ctx . '_shape', '') ?: get_theme_mod('wqar_social_shape', 'circle');
	if (!in_array($shape, ['plain', 'circle', 'square'], true)) $shape = 'circle';
	$shape = ($style === 'icons') ? ' social--' . $shape : '';
	return '<div class="social-icons social-icons--' . esc_attr($style) . $shape . ' social-icons--' . esc_attr($ctx) . '">' . $out . '</div>';
}

/* ===== ألوان الموقع ===== */
function wqar_palette_presets() {
	return [
		'default'   => ['label' => 'وقار الافتراضي (أخضر وذهبي)', 'colors' => ['ink' => '#10302f', 'sea' => '#1e5c57', 'gold' => '#c79632', 'gold_dark' => '#a97b1f', 'mist' => '#eef3f2', 'text' => '#1b2524', 'muted' => '#5b6b69', 'line' => '#d5dfdd', 'bg' => '#ffffff']],
		'forest'    => ['label' => 'أخضر زيتي',     'colors' => ['ink' => '#1d3a2a', 'sea' => '#2f6b4a', 'gold' => '#c9a227', 'gold_dark' => '#a6841b', 'mist' => '#eef4ef', 'text' => '#1b2a21', 'muted' => '#5e7366', 'line' => '#d6e2d9', 'bg' => '#ffffff']],
		'royal'     => ['label' => 'أزرق ملكي',     'colors' => ['ink' => '#0f2a4a', 'sea' => '#1d4f91', 'gold' => '#e0a526', 'gold_dark' => '#bf8a14', 'mist' => '#edf2f9', 'text' => '#1a2433', 'muted' => '#5a6a82', 'line' => '#d3dcea', 'bg' => '#ffffff']],
		'plum'      => ['label' => 'بنفسجي',        'colors' => ['ink' => '#2b1a47', 'sea' => '#5b3a8e', 'gold' => '#e0a33a', 'gold_dark' => '#bd8625', 'mist' => '#f2eef8', 'text' => '#231a33', 'muted' => '#6a5d80', 'line' => '#ddd5ea', 'bg' => '#ffffff']],
		'burgundy'  => ['label' => 'عنابي',         'colors' => ['ink' => '#4a1420', 'sea' => '#8c2a3f', 'gold' => '#d4a24a', 'gold_dark' => '#b2832e', 'mist' => '#f8eff1', 'text' => '#2a1a1e', 'muted' => '#7a5f66', 'line' => '#e8d6da', 'bg' => '#ffffff']],
		'slate'     => ['label' => 'رمادي حديث',    'colors' => ['ink' => '#1f2933', 'sea' => '#3e4c59', 'gold' => '#f0b429', 'gold_dark' => '#cb9210', 'mist' => '#f1f3f5', 'text' => '#1f2933', 'muted' => '#616e7c', 'line' => '#d9dee3', 'bg' => '#ffffff']],
	];
}
function wqar_color($key) {
	$presets = wqar_palette_presets();
	$p = get_theme_mod('wqar_palette', 'default');
	if (!isset($presets[$p])) $p = 'default';
	$v = get_theme_mod('wqar_c_' . $key, '');
	return $v ?: $presets[$p]['colors'][$key];
}
function wqar_sanitize_color_opt($v) { return ($v === '' || $v === null) ? '' : (sanitize_hex_color($v) ?: ''); }

add_action('after_setup_theme', function () {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('custom-logo', ['height' => 80, 'width' => 240, 'flex-width' => true, 'flex-height' => true]);
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
	register_nav_menu('primary', 'القائمة الرئيسية');
	register_nav_menu('footer', 'قائمة الفوتر');
	add_image_size('wqar-cover', 768, 432, true);
});

add_action('wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get('Version');
	$fonts_url = wqar_fonts_url();
	if ($fonts_url) wp_enqueue_style('wqar-fonts', $fonts_url, [], null);
	wp_enqueue_style('wqar-style', get_stylesheet_uri(), [], $v);
	/* زر «رجوع» في الجوال يغلق نافذة البحث أو المعاينة أولًا */
	wp_register_script('wqar-backclose', get_template_directory_uri() . '/assets/backclose.js', [], $v, true);
	wp_enqueue_script('wqar-main', get_template_directory_uri() . '/assets/main.js', ['wqar-backclose'], $v, true);
});

/* مشغّل Drive الخاص: يُحمَّل في صفحة المرئي فقط، وهو ملفان ثابتان بلا أي عمل على الخادم */
add_action('wp_enqueue_scripts', function () {
	if (!is_singular(['wqar_visual'])) return;
	$v = wp_get_theme()->get('Version');
	wp_enqueue_style('wqar-drive-player', get_template_directory_uri() . '/assets/drive-player.css', ['wqar-style'], $v);
	wp_enqueue_script('wqar-drive-player', get_template_directory_uri() . '/assets/drive-player.js', [], $v, true);
});

add_filter('excerpt_length', function () { return 28; });
add_filter('excerpt_more', function () { return '…'; });

/* إعدادات في Customizer */
add_action('customize_register', function ($wp) {
	$wp->add_section('wqar', ['title' => 'إعدادات وقار', 'priority' => 30]);

	$wp->add_setting('wqar_release_cat', ['default' => '', 'sanitize_callback' => 'sanitize_title']);
	$cat_choices = ['' => 'كل المقالات (بدون تحديد تصنيف)'];
	foreach (get_categories(['hide_empty' => false]) as $c) {
		$cat_choices[$c->slug] = $c->name . ' (' . (int) $c->count . ')';
	}
	$wp->add_control('wqar_release_cat', [
		'section' => 'wqar', 'type' => 'select', 'priority' => 1,
		'label' => 'التصنيف الذي يعرض الإصدارات',
		'description' => 'تظهر مقالات هذا التصنيف (وتصنيفاته الفرعية) كإصدارات في الصفحة الرئيسية والأرشيف والبحث والمقالات ذات الصلة. اختر «كل المقالات» لاعتبار كل المقالات إصدارات.',
		'choices' => $cat_choices,
	]);

	$wp->add_setting('wqar_hero_text', [
		'default' => 'ننشر إصدارات معرفية وتربوية نافعة، وكلها مجانية للتحميل والقراءة.',
		'sanitize_callback' => 'sanitize_text_field',
	]);
	$wp->add_control('wqar_hero_text', [
		'section' => 'wqar_hero', 'type' => 'textarea', 'priority' => 13,
		'label' => 'الوصف تحت العنوان',
	]);
});

/* تصنيف الإصدارات المختار (slug). يُتجاهل إن حُذف التصنيف حتى لا تظهر قائمة فارغة */
function wqar_release_cat() {
	$slug = sanitize_title(get_theme_mod('wqar_release_cat', ''));
	return ($slug !== '' && term_exists($slug, 'category')) ? $slug : '';
}

/* استعلام الإصدارات: كل الكتب + مقالات تصنيف الإصدارات المختار (إن وُجد) */
function wqar_release_ids() {
	static $mem = false;
	if ($mem !== false) return $mem;
	$cat = wqar_release_cat();
	if (!$cat) return $mem = null;
	/* تخزين مؤقت: كان الاستعلام يجلب كل المقالات والكتب في كل طلب (مرتين أو أكثر في الصفحة الواحدة) */
	$key = 'wqar_rel_ids_' . md5($cat);
	$ids = get_transient($key);
	if (!is_array($ids)) {
		$common = ['post_status' => 'publish', 'fields' => 'ids', 'nopaging' => true, 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'suppress_filters' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false];
		$posts  = get_posts(array_merge($common, ['post_type' => 'post', 'category_name' => $cat]));
		$books  = get_posts(array_merge($common, ['post_type' => wqar_book_types()]));
		$ids    = array_merge($posts, $books) ?: [0];
		set_transient($key, $ids, 12 * HOUR_IN_SECONDS);
	}
	return $mem = $ids;
}

/* تفريغ التخزين عند أي تغيير يؤثر على قائمة الإصدارات */
function wqar_release_ids_flush() {
	delete_transient('wqar_rt_top');
	$cat = wqar_release_cat();
	if ($cat) delete_transient('wqar_rel_ids_' . md5($cat));
}
add_action('save_post', 'wqar_release_ids_flush');
add_action('deleted_post', 'wqar_release_ids_flush');
add_action('transition_post_status', 'wqar_release_ids_flush');
add_action('set_object_terms', 'wqar_release_ids_flush');
add_action('edited_category', 'wqar_release_ids_flush');
add_action('customize_save_after', 'wqar_release_ids_flush');

function wqar_releases($args = []) {
	$base = ['post_type' => array_merge(['post'], wqar_book_types()), 'post_status' => 'publish', 'ignore_sticky_posts' => true];
	$ids  = wqar_release_ids();
	if ($ids !== null) {
		/* ووردبريس يتجاهل post__not_in عند وجود post__in، فكان أحدث إصدار يتكرر في الرئيسية */
		if (!empty($args['post__not_in'])) $ids = array_values(array_diff($ids, array_map('intval', (array) $args['post__not_in']))) ?: [0];
		$base['post__in'] = $ids;
	}
	$q = new WP_Query(array_merge($base, $args));
	if ($q->posts && in_array($q->get('fields'), ['', 'all'], true)) update_post_thumbnail_cache($q); /* صور كل البطاقات باستعلام واحد */
	return $q;
}

/* الفئة العمرية المخصصة للإصدار (نص حر يكتبه المحرر، فارغ = لا تظهر) */
function wqar_age($id) {
	$ages = [];
	foreach (wqar_files_stored($id) as $f) {
		if ($f['age'] !== '' && !in_array($f['age'], $ages, true)) $ages[] = $f['age'];
	}
	if ($ages) return implode(' | ', $ages); /* فئات الملفات إن وُجدت، وإلا الفئة العامة للإصدار */
	$v = get_post_meta($id, '_wqar_age', true);
	return is_string($v) ? trim($v) : '';
}
/* الفئات المستهدفة كل واحدة على حدة (الفاصل: / أو | أو فاصلة) لتُعرض كل فئة في شارتها على الغلاف */
function wqar_age_list($id) {
	$parts = preg_split('/\s*[|\/،,؛;]\s*/u', wqar_age($id));
	return array_values(array_unique(array_filter(array_map('trim', (array) $parts), 'strlen')));
}

/* رابط الـ PDF: الحقل أولًا، ثم أول PDF مرفق بالمقالة */
/* ملفات الإصدار: عدة ملفات، لكل ملف زر باسم يحدده المحرر (label فارغ = النص الافتراضي).
   التخزين في _wqar_files؛ والإصدارات القديمة تُقرأ من _wqar_pdf كملف واحد دون تغيير فيها. */
/* محتوى محمي بكلمة سر لم يُدخلها هذا الزائر: لا تُعرض روابط ملفاته ولا مشغّله (المحرر يراها دائمًا) */
function wqar_locked($id) {
	return post_password_required($id) && !wp_doing_cron() && !current_user_can('edit_post', is_object($id) ? $id->ID : (int) $id);
}

function wqar_files_stored($id) {
	if (wqar_locked($id)) return [];
	$files = get_post_meta($id, '_wqar_files', true);
	$out   = [];
	if (is_array($files)) {
		foreach ($files as $f) {
			$url   = isset($f['url']) ? trim((string) $f['url']) : '';
			$cover = isset($f['cover']) ? trim((string) $f['cover']) : '';
			$url2  = isset($f['url2']) ? trim((string) $f['url2']) : '';
			if ($url === '' && $url2 === '' && $cover === '') continue;
			$out[] = ['label' => isset($f['label']) ? trim((string) $f['label']) : '', 'url' => $url, 'url2' => $url2, 'pages' => isset($f['pages']) ? (int) $f['pages'] : 0, 'desc' => isset($f['desc']) ? trim((string) $f['desc']) : '', 'desc2' => isset($f['desc2']) ? trim((string) $f['desc2']) : '', 'summary' => isset($f['summary']) ? trim((string) $f['summary']) : '', 'cover' => $cover, 'age' => isset($f['age']) ? trim((string) $f['age']) : ''];
		}
	}
	if ($out) return $out;
	$legacy = trim((string) get_post_meta($id, '_wqar_pdf', true));
	return $legacy !== '' ? [['label' => '', 'url' => $legacy, 'url2' => '', 'pages' => 0, 'desc' => '', 'desc2' => '', 'summary' => '', 'cover' => '', 'age' => '']] : [];
}

function wqar_files($id = null) {
	$id  = $id ?: get_the_ID();
	if (wqar_locked($id)) return [];
	$out = wqar_files_stored($id);
	if ($out) return $out;
	$att = get_attached_media('application/pdf', $id);
	return $att ? [['label' => '', 'url' => (string) wp_get_attachment_url(array_key_first($att)), 'url2' => '', 'pages' => 0, 'desc' => '', 'desc2' => '', 'summary' => '', 'cover' => '', 'age' => '']] : [];
}

/* رابط أول ملف (يستخدمه زر البطاقات وبطاقة أحدث إصدار) */
function wqar_pdf_url($id = null) {
	$files = wqar_files($id);
	return $files ? $files[0]['url'] : '';
}

/* رابط Google Drive الذي يصلح للتضمين: صيغة /preview بدل صفحة العرض العادية.
   صفحة /view أو open?id= أو uc?id= تطلب تسجيل الدخول أو الإذن عند وضعها داخل إطار، حتى لو كان الملف عامًا. */
function wqar_drive_id($url) {
	if (preg_match('~^https?://drive\.google\.com/(?:file/(?:u/\d+/)?d/([A-Za-z0-9_-]+)|(?:open|uc)\?(?:[^#]*&)?id=([A-Za-z0-9_-]+))~', $url, $m)) {
		return $m[1] !== '' ? $m[1] : $m[2];
	}
	return '';
}
function wqar_embed_url($url) {
	$id = wqar_drive_id($url);
	return $id !== '' ? 'https://drive.google.com/file/d/' . $id . '/preview' : $url;
}

/* ملف القارئ المضمّن: أول ملف PDF، وإلا أول رابط Drive (معاينته تدعم أنواعًا كثيرة)،
   وإن كان للإصدار ملف واحد فقط يُستخدم كما كان سابقًا */
function wqar_file_is_pdf($url) {
	$path = wp_parse_url($url, PHP_URL_PATH);
	return is_string($path) && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf';
}
function wqar_reader_url($id = null) {
	$files = wqar_files($id);
	$pick  = '';
	foreach ($files as $f) { if (wqar_file_is_pdf($f['url'])) { $pick = $f['url']; break; } }
	if ($pick === '') foreach ($files as $f) { if (wqar_drive_id($f['url']) !== '') { $pick = $f['url']; break; } }
	if ($pick === '' && count($files) === 1) $pick = $files[0]['url'];
	return $pick !== '' ? wqar_embed_url($pick) : '';
}

/* يضمن عرض الصفحة الرئيسية من القالب حتى لو كانت الصفحة مضبوطة على قالب Elementor (Canvas / Full Width) */
add_filter('template_include', function ($template) {
	if (is_front_page()) {
		$file = get_theme_file_path('front-page.php');
		if (file_exists($file)) return $file;
	}
	return $template;
}, 99);


/* ===== إعدادات الهيدر والفوتر في Customizer ===== */
function wqar_sanitize_bool($v) { return (bool) $v; }

add_action('customize_register', function ($wp) {
	/* الهيدر */
	$wp->add_section('wqar_header', ['title' => 'وقار: الهيدر', 'priority' => 31]);
	$h = [
		['wqar_header_bg',     '', 'sanitize_hex_color', 'color',    'لون خلفية الهيدر'],
		['wqar_header_text',   '#ffffff', 'sanitize_hex_color', 'color',    'لون نص القائمة'],
		['wqar_header_hover',  '', 'sanitize_hex_color', 'color',    'لون القائمة عند المرور'],
		['wqar_header_sticky', true,      'wqar_sanitize_bool', 'checkbox', 'تثبيت الهيدر أعلى الصفحة عند التمرير'],
		['wqar_logo_height',   48,        'absint',             'number',   'ارتفاع الشعار (بالبكسل)'],
		['wqar_show_name',     false,     'wqar_sanitize_bool', 'checkbox', 'عرض اسم الموقع بجانب الشعار'],
		['wqar_cta_show',      false,     'wqar_sanitize_bool', 'checkbox', 'إظهار زر في الهيدر'],
		['wqar_cta_text',      'حمّل إصداراتنا', 'sanitize_text_field', 'text', 'نص الزر'],
		['wqar_cta_url',       '',        'esc_url_raw',        'url',      'رابط الزر'],
	];
	foreach ($h as [$id, $def, $san, $type, $label]) {
		$wp->add_setting($id, ['default' => $def, 'sanitize_callback' => $san]);
		if ($type === 'color') {
			$wp->add_control(new WP_Customize_Color_Control($wp, $id, ['section' => 'wqar_header', 'label' => $label]));
		} else {
			$args = ['section' => 'wqar_header', 'type' => $type, 'label' => $label];
			if ($type === 'number') $args['input_attrs'] = ['min' => 20, 'max' => 150];
			$wp->add_control($id, $args);
		}
	}

	/* الهيدر الزجاجي */
	$wp->add_setting('wqar_header_glass', ['default' => false, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_header_glass', ['section' => 'wqar_header', 'priority' => 9, 'type' => 'checkbox', 'label' => 'هيدر زجاجي (شفاف مع ضبابية)',
		'description' => 'يظهر تأثيره بوضوح مع تثبيت الهيدر، فيمرّ المحتوى خلفه بضبابية. لون الزجاج هو «لون خلفية الهيدر».']);
	$wp->add_setting('wqar_header_overlay', ['default' => false, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_header_overlay', ['section' => 'wqar_header', 'priority' => 8, 'type' => 'checkbox', 'label' => 'هيدر شفاف فوق الواجهة العلوية (يصير زجاجيًا عند التمرير)',
		'description' => 'في الصفحة الرئيسية يظهر الهيدر شفافًا تمامًا فوق خلفية الواجهة، وعند النزول يتحول إلى زجاج حسب إعدادات الكثافة والضبابية أدناه. إن كانت خلفية الواجهة فاتحة فغيّر «لون نص القائمة».']);
	$wp->add_setting('wqar_header_glass_opacity', ['default' => 70, 'sanitize_callback' => function ($v) { return min(95, max(10, (int) $v)); }]);
	$wp->add_control('wqar_header_glass_opacity', ['section' => 'wqar_header', 'priority' => 9, 'type' => 'range', 'label' => 'كثافة لون الزجاج %', 'input_attrs' => ['min' => 10, 'max' => 95, 'step' => 5]]);
	$wp->add_setting('wqar_header_glass_blur', ['default' => 14, 'sanitize_callback' => function ($v) { return min(40, max(2, (int) $v)); }]);
	$wp->add_control('wqar_header_glass_blur', ['section' => 'wqar_header', 'priority' => 9, 'type' => 'range', 'label' => 'قوة الضبابية (بالبكسل)', 'input_attrs' => ['min' => 2, 'max' => 40, 'step' => 1]]);

	/* ظل الهيدر */
	$wp->add_setting('wqar_header_shadow', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_header_shadow', ['section' => 'wqar_header', 'priority' => 40, 'type' => 'checkbox', 'label' => 'تفعيل ظل الهيدر',
		'description' => 'عند إلغائه يختفي الظل تمامًا (حتى في الهيدر الزجاجي).']);
	$wp->add_setting('wqar_header_shadow_when', ['default' => 'scroll', 'sanitize_callback' => function ($v) { return $v === 'always' ? 'always' : 'scroll'; }]);
	$wp->add_control('wqar_header_shadow_when', ['section' => 'wqar_header', 'priority' => 41, 'type' => 'select', 'label' => 'متى يظهر الظل؟',
		'choices' => ['scroll' => 'عند التمرير فقط (يظهر بعد النزول)', 'always' => 'دائمًا'],
		'description' => 'خيار «عند التمرير» يحتاج تثبيت الهيدر ليبقى ظاهرًا أثناء النزول.']);
	$wp->add_setting('wqar_header_shadow_color', ['default' => '#000000', 'sanitize_callback' => 'sanitize_hex_color']);
	$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_header_shadow_color', ['section' => 'wqar_header', 'priority' => 42, 'label' => 'لون الظل']));
	$wp->add_setting('wqar_header_shadow_opacity', ['default' => 25, 'sanitize_callback' => function ($v) { return min(100, max(0, (int) $v)); }]);
	$wp->add_control('wqar_header_shadow_opacity', ['section' => 'wqar_header', 'priority' => 43, 'type' => 'range', 'label' => 'قوة الظل %', 'input_attrs' => ['min' => 0, 'max' => 100, 'step' => 5]]);
	$wp->add_setting('wqar_header_shadow_blur', ['default' => 24, 'sanitize_callback' => function ($v) { return min(80, max(0, (int) $v)); }]);
	$wp->add_control('wqar_header_shadow_blur', ['section' => 'wqar_header', 'priority' => 44, 'type' => 'range', 'label' => 'نعومة الظل (بالبكسل)', 'input_attrs' => ['min' => 0, 'max' => 80, 'step' => 2]]);
	$wp->add_setting('wqar_header_shadow_y', ['default' => 6, 'sanitize_callback' => function ($v) { return min(40, max(0, (int) $v)); }]);
	$wp->add_control('wqar_header_shadow_y', ['section' => 'wqar_header', 'priority' => 45, 'type' => 'range', 'label' => 'نزول الظل للأسفل (بالبكسل)', 'input_attrs' => ['min' => 0, 'max' => 40, 'step' => 1]]);

	/* الفوتر */
	$wp->add_section('wqar_footer', ['title' => 'وقار: الفوتر', 'priority' => 32]);
	$ft = [
		['wqar_footer_bg',     '', 'sanitize_hex_color', 'color',    'لون خلفية الفوتر'],
		['wqar_footer_text',   '#c8d8d6', 'sanitize_hex_color', 'color',    'لون نص الفوتر'],
		['wqar_footer_link',   '#ffffff', 'sanitize_hex_color', 'color',    'لون روابط الفوتر'],
		['wqar_footer_copy',   '© {year} {site}. الإصدارات حقوقها محفوظة لأصحابها.', 'wp_kses_post', 'textarea', 'نص الحقوق (يمكنك استخدام {year} للسنة و{site} لاسم الموقع)'],
		['wqar_footer_social', true,      'wqar_sanitize_bool', 'checkbox', 'إظهار روابط التواصل في الفوتر'],
		['wqar_footer_show',   true,      'wqar_sanitize_bool', 'checkbox', 'إظهار الفوتر'],
	];
	foreach ($ft as [$id, $def, $san, $type, $label]) {
		$wp->add_setting($id, ['default' => $def, 'sanitize_callback' => $san]);
		if ($type === 'color') {
			$wp->add_control(new WP_Customize_Color_Control($wp, $id, ['section' => 'wqar_footer', 'label' => $label]));
		} else {
			$wp->add_control($id, ['section' => 'wqar_footer', 'type' => $type, 'label' => $label]);
		}
	}

	/* الروابط */
	$wp->add_section('wqar_links', ['title' => 'وقار: الروابط', 'priority' => 33, 'description' => 'تُستخدم في القائمة الاحتياطية (إن لم تضبط قائمة رئيسية) وفي الفوتر والصفحة الرئيسية.']);
	foreach (wqar_link_defaults() as $k => $d) {
		$wp->add_setting('wqar_link_' . $k, ['default' => $d['default'], 'sanitize_callback' => 'esc_url_raw']);
		$wp->add_control('wqar_link_' . $k, ['section' => 'wqar_links', 'type' => 'url', 'label' => $d['label']]);
	}
});

add_action('wp_enqueue_scripts', function () {
	$g = function ($k, $d) { $v = get_theme_mod($k, $d); return $v ?: $d; };
	$css  = ':root{';
	$css .= '--font-body:' . wqar_font_stack(wqar_font_choice('wqar_font_body', 'plex')) . ';';
	$css .= '--font-head:' . wqar_font_stack(wqar_font_choice('wqar_font_heading', 'reem')) . ';';
	$css .= '--font-size:' . min(22, max(14, (int) get_theme_mod('wqar_font_size', 17))) . 'px;';
	$css .= '--header-bg:' . $g('wqar_header_bg', 'var(--ink)') . ';';
	$css .= '--header-text:' . $g('wqar_header_text', '#ffffff') . ';';
	$css .= '--header-hover:' . $g('wqar_header_hover', 'var(--gold)') . ';';
	foreach (['wqar_menu_m_bg' => '--menu-m-bg', 'wqar_menu_hover_bg' => '--menu-hover-bg', 'wqar_menu_hover_text' => '--menu-hover-text'] as $mk => $mv) {
		$mc = wqar_sanitize_color_opt(get_theme_mod($mk, ''));
		if ($mc) $css .= $mv . ':' . $mc . ';';
	}
	$css .= '--footer-bg:' . $g('wqar_footer_bg', 'var(--ink)') . ';';
	$css .= '--footer-text:' . $g('wqar_footer_text', '#c8d8d6') . ';';
	$css .= '--footer-link:' . $g('wqar_footer_link', '#ffffff') . ';';
	$css .= '--logo-h:' . max(20, (int) get_theme_mod('wqar_logo_height', 48)) . 'px;';
	$css .= '--logo-h-m:' . max(20, (int) get_theme_mod('wqar_logo_height_m', 40)) . 'px;';
	$css .= '--pf-logo-h:' . min(200, max(24, (int) get_theme_mod('wqar_pf_logo_h', 64))) . 'px;';
	$css .= '--hero-bg:' . $g('wqar_hero_bg', 'var(--ink)') . ';';
	$css .= '--hero-text:' . $g('wqar_hero_text_c', '#ffffff') . ';';
	$css .= '--hero-sub:' . $g('wqar_hero_sub_c', '#d7e4e2') . ';';
	$css .= '--hero-pt:' . min(240, max(0, (int) get_theme_mod('wqar_hero_pt', 56))) . 'px;';
	$css .= '--hero-pb:' . min(240, max(0, (int) get_theme_mod('wqar_hero_pb', 64))) . 'px;';
	$css .= '--hero-title-max:' . min(110, max(24, (int) get_theme_mod('wqar_hero_title_size', 58))) . 'px;';
	/* 0 = تلقائي: الزران بنفس العرض، وهو عرض أعرض نص بينهما. وإلا عرض ثابت بالبكسل */
	$hbw = (int) get_theme_mod('wqar_hero_btn_w', 0);
	if ($hbw >= 120) {
		$hbw  = min(400, $hbw);
		$css .= '--hero-btn-cols:' . $hbw . 'px;--hero-btn-cols-m:min(' . $hbw . 'px,100%);';
	}
	$css .= '--hero-btn-h:' . min(90, max(36, (int) get_theme_mod('wqar_hero_btn_h', 52))) . 'px;';
	$css .= '--hero-logo-h:' . min(300, max(24, (int) get_theme_mod('wqar_hero_logo_h', 90))) . 'px;';
	$css .= '--social-size:' . min(44, max(14, (int) get_theme_mod('wqar_social_size', 22))) . 'px;';
	$css .= '--social-c:' . $g('wqar_social_color', '#ffffff') . ';';
	$css .= '--social-bg:' . $g('wqar_social_bg', 'var(--sea)') . ';';
	$css .= '--social-hover:' . $g('wqar_social_hover', 'var(--gold)') . ';';
	$css .= '--flogo-h:' . max(20, (int) get_theme_mod('wqar_footer_logo_height', 40)) . 'px;}';
	if (!get_theme_mod('wqar_header_sticky', true)) $css .= '.site-header{position:static}';
	$g_on = get_theme_mod('wqar_header_glass', false);
	$ov   = wqar_header_overlay_active();
	if ($g_on || $ov) {
		$gop  = min(95, max(10, (int) get_theme_mod('wqar_header_glass_opacity', 70)));
		$gbl  = min(40, max(2, (int) get_theme_mod('wqar_header_glass_blur', 14)));
		$grgb = wqar_hex_rgb(get_theme_mod('wqar_header_bg', '') ?: wqar_color('ink'));
		$gbf  = 'blur(' . $gbl . 'px) saturate(160%)';
		$gcss = 'background:rgba(' . $grgb . ',' . number_format($gop / 100, 2, '.', '') . ');-webkit-backdrop-filter:' . $gbf . ';backdrop-filter:' . $gbf . ';border-bottom:1px solid rgba(255,255,255,.18);box-shadow:0 8px 32px rgba(0,0,0,.12);';
		if ($ov) {
			/* شفاف تمامًا في الأعلى فوق الواجهة، وزجاجي بعد التمرير (الفئة is-scrolled من main.js) */
			$pos = get_theme_mod('wqar_header_sticky', true) ? 'sticky' : 'relative';
			$css .= 'body.wqar-header-overlay .site-header{position:' . $pos . ';background:transparent;-webkit-backdrop-filter:none;backdrop-filter:none;border-bottom:1px solid transparent;box-shadow:none;margin-bottom:calc(var(--hdr-h,68px) * -1);transition:background-color .3s ease,box-shadow .3s ease,border-color .3s ease,backdrop-filter .3s ease;}';
			$css .= 'body.wqar-header-overlay .site-header.is-scrolled{' . $gcss . '}';
			$css .= 'body.wqar-header-overlay .hero{padding-top:calc(var(--hero-pt,56px) + var(--hdr-h,68px));}';
			$css .= '@media (max-width:767px){body.wqar-header-overlay .hero{padding-top:calc(var(--hero-pt,56px) * .7 + var(--hdr-h,68px));}}';
			$css .= '@media (prefers-reduced-motion:reduce){body.wqar-header-overlay .site-header{transition:none;}}';
			$css .= '@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){body.wqar-header-overlay .site-header.is-scrolled{background:rgba(' . $grgb . ',.96);}}';
		} else {
			$css .= '.site-header{' . $gcss . '}';
			$css .= '@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){.site-header{background:rgba(' . $grgb . ',.96);}}';
		}
		$gmm = wqar_sanitize_color_opt(get_theme_mod('wqar_menu_m_bg', ''));
		$css .= '@media (max-width:767px){.site-nav{background:' . ($gmm ?: 'rgba(' . $grgb . ',.97)') . ';}}';
	}
	/* ظل الهيدر: مفعّل/معطّل، دائم أو عند التمرير، مع اللون والقوة والنعومة والإزاحة */
	if (get_theme_mod('wqar_header_shadow', true)) {
		$sc  = sanitize_hex_color(get_theme_mod('wqar_header_shadow_color', '#000000')) ?: '#000000';
		$sa  = min(100, max(0, (int) get_theme_mod('wqar_header_shadow_opacity', 25))) / 100;
		$sb  = min(80, max(0, (int) get_theme_mod('wqar_header_shadow_blur', 24)));
		$sy  = min(40, max(0, (int) get_theme_mod('wqar_header_shadow_y', 6)));
		$sh  = '0 ' . $sy . 'px ' . $sb . 'px rgba(' . wqar_hex_rgb($sc) . ',' . number_format($sa, 2, '.', '') . ')';
		$sel = get_theme_mod('wqar_header_shadow_when', 'scroll') === 'always' ? '.site-header' : '.site-header.is-scrolled';
		$css .= $sel . '{box-shadow:' . $sh . ' !important;}';
	} else {
		$css .= '.site-header,.site-header.is-scrolled{box-shadow:none !important;}';
	}
	/* قائمة الموبايل: شفافية الخلفية وعرض القائمة ولون النص */
	$mm_css = '';
	$mm_op  = get_theme_mod('wqar_menu_m_opacity', null);
	if ($mm_op !== null && $mm_op !== '') {
		$mm_op   = min(100, max(0, (int) $mm_op));
		$mm_base = wqar_sanitize_color_opt(get_theme_mod('wqar_menu_m_bg', '')) ?: (wqar_sanitize_color_opt(get_theme_mod('wqar_header_bg', '')) ?: wqar_color('ink'));
		$mm_css .= 'background:rgba(' . wqar_hex_rgb($mm_base) . ',' . number_format($mm_op / 100, 2, '.', '') . ');';
		if ($mm_op < 100) $mm_css .= '-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);';
	}
	$mm_w = min(100, max(40, (int) get_theme_mod('wqar_menu_m_width', 100)));
	if ($mm_w < 100) {
		$mm_side = get_theme_mod('wqar_menu_m_side', 'end') === 'start' ? 'start' : 'end';
		$mm_css .= 'inset-inline:auto;inset-inline-' . $mm_side . ':0;width:' . $mm_w . '%;border-radius:0 0 12px 12px;';
	}
	$mm_tc = wqar_sanitize_color_opt(get_theme_mod('wqar_menu_m_text', ''));
	if ($mm_css !== '') $css .= '@media (max-width:767px){.site-nav{' . $mm_css . '}}';
	if ($mm_tc) $css .= '@media (max-width:767px){.site-nav li>a{color:' . $mm_tc . ';}}';
	wp_add_inline_style('wqar-style', $css);
}, 20);

/* إعدادات الخطوط */
add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_fonts', ['title' => 'وقار: الخطوط العامة', 'priority' => 34, 'description' => 'تُحمَّل الخطوط من Google Fonts. اختر "خط النظام" لتسريع الموقع وعدم تحميل أي خط خارجي.']);
	$choices = [];
	foreach (wqar_fonts() as $k => $d) $choices[$k] = $d['label'];

	$wp->add_setting('wqar_font_body', ['default' => 'plex', 'sanitize_callback' => 'wqar_sanitize_font']);
	$wp->add_control('wqar_font_body', ['section' => 'wqar_fonts', 'type' => 'select', 'label' => 'خط النصوص', 'choices' => $choices]);

	$wp->add_setting('wqar_font_heading', ['default' => 'reem', 'sanitize_callback' => 'wqar_sanitize_font']);
	$wp->add_control('wqar_font_heading', ['section' => 'wqar_fonts', 'type' => 'select', 'label' => 'خط العناوين والشعار النصي', 'choices' => $choices]);

	$wp->add_setting('wqar_font_size', ['default' => 17, 'sanitize_callback' => function ($v) { return min(22, max(14, (int) $v)); }]);
	$wp->add_control('wqar_font_size', ['section' => 'wqar_fonts', 'type' => 'number', 'label' => 'حجم خط النصوص (بالبكسل)', 'input_attrs' => ['min' => 14, 'max' => 22]]);
});

/* إعدادات الشعار */
add_action('customize_register', function ($wp) {
	$wp->add_setting('wqar_logo_image', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Media_Control($wp, 'wqar_logo_image', [
		'section' => 'wqar_header', 'label' => 'شعار الهيدر (صورة)', 'mime_type' => 'image', 'priority' => 1,
		'description' => 'اتركه فارغًا لاستخدام الشعار من "هوية الموقع". يُفضَّل PNG شفاف أو SVG.',
	]));
	foreach ([
		'wqar_menu_m_bg'         => ['خلفية قائمة الموبايل', 'فارغ = نفس «لون خلفية الهيدر».'],
		'wqar_menu_hover_bg'     => ['خلفية سطر القائمة عند المرور', 'فارغ = أبيض.'],
		'wqar_menu_hover_text'   => ['لون نص القائمة عند المرور على السطر', 'فارغ = اللون الداكن للموقع. اختر لونًا يظهر بوضوح على خلفية المرور.'],
	] as $mid => $m) {
		$wp->add_setting($mid, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, $mid, ['section' => 'wqar_header', 'label' => $m[0], 'description' => $m[1]]));
	}
	$wp->add_setting('wqar_menu_m_text', ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
	$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_menu_m_text', ['section' => 'wqar_header', 'label' => 'لون نص قائمة الموبايل', 'description' => 'فارغ = نفس «لون نص الهيدر».']));
	$wp->add_setting('wqar_menu_m_opacity', ['default' => 100, 'sanitize_callback' => function ($v) { return min(100, max(0, (int) $v)); }]);
	$wp->add_control('wqar_menu_m_opacity', ['section' => 'wqar_header', 'type' => 'range', 'label' => 'شفافية خلفية قائمة الموبايل (%)', 'description' => '100 = معتمة بالكامل، وكلما نقص الرقم زادت الشفافية.', 'input_attrs' => ['min' => 0, 'max' => 100, 'step' => 1]]);
	$wp->add_setting('wqar_menu_m_width', ['default' => 100, 'sanitize_callback' => function ($v) { return min(100, max(40, (int) $v)); }]);
	$wp->add_control('wqar_menu_m_width', ['section' => 'wqar_header', 'type' => 'range', 'label' => 'عرض قائمة الموبايل (% من عرض الشاشة)', 'input_attrs' => ['min' => 40, 'max' => 100, 'step' => 1]]);
	$wp->add_setting('wqar_menu_m_side', ['default' => 'end', 'sanitize_callback' => function ($v) { return $v === 'start' ? 'start' : 'end'; }]);
	$wp->add_control('wqar_menu_m_side', ['section' => 'wqar_header', 'type' => 'select', 'label' => 'جهة ظهور القائمة عند عرض أقل من 100%', 'choices' => ['end' => 'جهة زر القائمة (يسار)', 'start' => 'الجهة المقابلة (يمين)']]);
	$wp->add_setting('wqar_logo_height_m', ['default' => 40, 'sanitize_callback' => 'absint']);
	$wp->add_control('wqar_logo_height_m', ['section' => 'wqar_header', 'type' => 'number', 'label' => 'ارتفاع الشعار على الجوال (بالبكسل)', 'priority' => 2, 'input_attrs' => ['min' => 20, 'max' => 120]]);

	$wp->add_setting('wqar_footer_logo', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Media_Control($wp, 'wqar_footer_logo', [
		'section' => 'wqar_footer', 'label' => 'شعار الفوتر (اختياري)', 'mime_type' => 'image', 'priority' => 1,
	]));
	$wp->add_setting('wqar_footer_logo_height', ['default' => 40, 'sanitize_callback' => 'absint']);
	$wp->add_control('wqar_footer_logo_height', ['section' => 'wqar_footer', 'type' => 'number', 'label' => 'ارتفاع شعار الفوتر (بالبكسل)', 'priority' => 2, 'input_attrs' => ['min' => 20, 'max' => 150]]);
});

/* إعدادات المنصات */
add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_platforms', ['title' => 'قسم المنصات', 'panel' => 'wqar_home_panel', 'priority' => 50, 'description' => 'روابط المنصات الثلاث الأساسية من «وقار: عام ← الروابط»، ولإضافة منصة جديدة استخدم «قسم المنصات: إضافة منصة»، ولشكل البطاقات استخدم «المنصات: شكل البطاقات». لكل منصة هنا خيار إظهار ورقم ترتيب (الأصغر يظهر أولًا). ظهور القسم وموضعه في الصفحة من «ترتيب الأقسام».']);

	$wp->add_setting('wqar_pf_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_pf_show', ['section' => 'wqar_platforms', 'type' => 'checkbox', 'label' => 'إظهار قسم المنصات']);

	$wp->add_setting('wqar_pf_title', ['default' => 'منصاتنا', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_pf_title', ['section' => 'wqar_platforms', 'type' => 'text', 'label' => 'عنوان القسم']);


	$wp->add_setting('wqar_pf_style', ['default' => 'light', 'sanitize_callback' => function ($v) { return $v === 'dark' ? 'dark' : 'light'; }]);
	$wp->add_control('wqar_pf_style', ['section' => 'wqar_pf_cards', 'type' => 'select', 'label' => 'لون البطاقات', 'choices' => ['light' => 'فاتح (للشعارات الملوّنة أو الداكنة)', 'dark' => 'داكن (للشعارات البيضاء)'], 'description' => 'إن كانت شعاراتك بيضاء فاختر "داكن".']);

	$wp->add_setting('wqar_pf_pos', ['default' => 'right', 'sanitize_callback' => function ($v) { return in_array($v, ['right', 'left', 'top', 'topc'], true) ? $v : 'right'; }]);
	$wp->add_control('wqar_pf_pos', ['section' => 'wqar_pf_cards', 'type' => 'select', 'label' => 'موضع الشعار داخل البطاقة', 'choices' => [
		'right' => 'يمين (والتفاصيل يسار)',
		'left'  => 'يسار (والتفاصيل يمين)',
		'top'   => 'أعلى البطاقة (محاذاة لليمين)',
		'topc'  => 'أعلى البطاقة (في المنتصف)',
	]]);

	$wp->add_setting('wqar_pf_logo_h', ['default' => 64, 'sanitize_callback' => function ($v) { return min(200, max(24, (int) $v)); }]);
	$wp->add_control('wqar_pf_logo_h', ['section' => 'wqar_pf_cards', 'type' => 'number', 'label' => 'ارتفاع الشعارات (بالبكسل)', 'input_attrs' => ['min' => 24, 'max' => 200]]);

	$pf_n = 0;
	foreach (wqar_platforms() as $k => $d) {
		$pf_n++;
		$wp->add_setting("wqar_pf_{$k}_show", ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
		$wp->add_control("wqar_pf_{$k}_show", ['section' => 'wqar_platforms', 'type' => 'checkbox', 'label' => 'إظهار: ' . $d['name']]);
		$wp->add_setting("wqar_pf_{$k}_order", ['default' => $pf_n, 'sanitize_callback' => function ($v) { return min(99, max(1, (int) $v)); }]);
		$wp->add_control("wqar_pf_{$k}_order", ['section' => 'wqar_platforms', 'type' => 'number', 'label' => 'الترتيب: ' . $d['name'] . ' (الأصغر يظهر أولًا)', 'input_attrs' => ['min' => 1, 'max' => 99]]);
		$wp->add_setting("wqar_pf_{$k}_logo", ['default' => 0, 'sanitize_callback' => 'absint']);
		$wp->add_control(new WP_Customize_Media_Control($wp, "wqar_pf_{$k}_logo", ['section' => 'wqar_platforms', 'label' => 'شعار: ' . $d['name'], 'mime_type' => 'image']));
		$wp->add_setting("wqar_pf_{$k}_name", ['default' => $d['name'], 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control("wqar_pf_{$k}_name", ['section' => 'wqar_platforms', 'type' => 'text', 'label' => 'الاسم: ' . $d['name']]);
		$wp->add_setting("wqar_pf_{$k}_desc", ['default' => $d['desc'], 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control("wqar_pf_{$k}_desc", ['section' => 'wqar_platforms', 'type' => 'text', 'label' => 'الوصف: ' . $d['name']]);
		$wp->add_setting("wqar_pf_{$k}_btn", ['default' => $d['btn'], 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control("wqar_pf_{$k}_btn", ['section' => 'wqar_platforms', 'type' => 'text', 'label' => 'نص الزر: ' . $d['name']]);
	}

	/* منصات إضافية: أضف منصة بملء الاسم والرابط فقط، وللحذف امسح الاسم أو الرابط */
	$wp->add_section('wqar_platforms_extra', ['title' => 'قسم المنصات: إضافة منصة', 'panel' => 'wqar_home_panel', 'priority' => 51,
		'description' => 'أضف حتى ' . wqar_extra_platform_slots() . ' منصات جديدة تظهر بعد المنصات الأساسية بنفس الشكل. تظهر المنصة عند ملء الاسم والرابط معًا، ولحذفها امسح أحدهما. رقم «الترتيب» يحدد موضعها بين كل المنصات، وهو نفسه المستخدم للمنصات الأساسية في «قسم المنصات».']);
	for ($i = 1; $i <= wqar_extra_platform_slots(); $i++) {
		$p = $i * 10;
		$wp->add_setting("wqar_xpf_{$i}_name", ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control("wqar_xpf_{$i}_name", ['section' => 'wqar_platforms_extra', 'priority' => $p, 'type' => 'text', 'label' => "منصة إضافية {$i}: الاسم"]);
		$wp->add_setting("wqar_xpf_{$i}_url", ['default' => '', 'sanitize_callback' => 'esc_url_raw']);
		$wp->add_control("wqar_xpf_{$i}_url", ['section' => 'wqar_platforms_extra', 'priority' => $p + 1, 'type' => 'url', 'label' => "منصة {$i}: الرابط"]);
		$wp->add_setting("wqar_xpf_{$i}_desc", ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control("wqar_xpf_{$i}_desc", ['section' => 'wqar_platforms_extra', 'priority' => $p + 2, 'type' => 'text', 'label' => "منصة {$i}: الوصف"]);
		$wp->add_setting("wqar_xpf_{$i}_btn", ['default' => 'ادخل المنصة', 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control("wqar_xpf_{$i}_btn", ['section' => 'wqar_platforms_extra', 'priority' => $p + 3, 'type' => 'text', 'label' => "منصة {$i}: نص الزر"]);
		$wp->add_setting("wqar_xpf_{$i}_logo", ['default' => 0, 'sanitize_callback' => 'absint']);
		$wp->add_control(new WP_Customize_Media_Control($wp, "wqar_xpf_{$i}_logo", ['section' => 'wqar_platforms_extra', 'priority' => $p + 4, 'label' => "منصة {$i}: الشعار", 'mime_type' => 'image']));
		$wp->add_setting("wqar_xpf_{$i}_order", ['default' => count(wqar_platforms()) + $i, 'sanitize_callback' => function ($v) { return min(99, max(1, (int) $v)); }]);
		$wp->add_control("wqar_xpf_{$i}_order", ['section' => 'wqar_platforms_extra', 'priority' => $p + 5, 'type' => 'number', 'label' => "منصة {$i}: الترتيب (الأصغر يظهر أولًا)", 'input_attrs' => ['min' => 1, 'max' => 99]]);
	}
});

/* إعدادات الواجهة الرئيسية */
add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_hero', ['title' => 'الواجهة العلوية: النص والأزرار', 'panel' => 'wqar_home_panel', 'priority' => 30, 'description' => 'أول ما يراه الزائر بعد الهيدر: العنوان والوصف والأزرار وبطاقة أحدث إصدار.']);
	$wp->add_section('wqar_hero_style', ['title' => 'الواجهة العلوية: الخلفية والشعار والألوان', 'panel' => 'wqar_home_panel', 'priority' => 31]);
	$wp->add_section('wqar_hero_size', ['title' => 'الواجهة العلوية: الحجم والأبعاد', 'panel' => 'wqar_home_panel', 'priority' => 32, 'description' => 'التحكم في مستطيل الواجهة (الجزء الذي بعد الهيدر): ملء العرض أو مستطيل داخل الصفحة، وعرضه وارتفاعه وزواياه ومحاذاة محتواه.']);
	$hero_style = ['wqar_hero_bg', 'wqar_hero_text_c', 'wqar_hero_sub_c', 'wqar_hero_overlay', 'wqar_hero_logo_h', 'wqar_hero_logo_fallback', 'wqar_hero_bg2', 'wqar_hero_bg_angle', 'wqar_hero_logo_anim'];
	$hero_size  = ['wqar_hero_pt', 'wqar_hero_pb'];
	$num = function ($min, $max) { return function ($v) use ($min, $max) { return min($max, max($min, (int) $v)); }; };
	$items = [
		// id, default, sanitize, type, label, extra
		['wqar_hero_show',      true,  'wqar_sanitize_bool', 'checkbox', 'إظهار هذا القسم', 10, []],
		['wqar_hero_layout',    'split', function ($v) { return in_array($v, ['split', 'center', 'text'], true) ? $v : 'split'; }, 'select', 'التخطيط', 11,
			['choices' => ['split' => 'نص + بطاقة أحدث إصدار', 'center' => 'نص في المنتصف فقط', 'text' => 'نص محاذى لليمين فقط']]],
		['wqar_hero_title',     '',    'sanitize_text_field', 'text', 'العنوان (فارغ = اسم الموقع)', 12, []],
		// 12.. الوصف يُضاف في مكان آخر بأولوية 12
		['wqar_hero_subtitle',  '',    'sanitize_text_field', 'text', 'العنوان الفرعي (اختياري، بين العنوان والوصف)', 12, []],
		['wqar_hero_title_size', 58,   $num(24, 110), 'number', 'أكبر حجم للعنوان (بالبكسل)', 14, ['input_attrs' => ['min' => 24, 'max' => 110]]],
		['wqar_hero_b1_show',   true,  'wqar_sanitize_bool', 'checkbox', 'إظهار الزر الأول', 20, []],
		['wqar_hero_b1_text',   'تصفّح الإصدارات', 'sanitize_text_field', 'text', 'نص الزر الأول', 21, []],
		['wqar_hero_b1_url',    '#releases', 'esc_url_raw', 'text', 'رابط الزر الأول (#releases = ينزل لقسم الإصدارات)', 22, []],
		['wqar_hero_b2_show',   true,  'wqar_sanitize_bool', 'checkbox', 'إظهار الزر الثاني', 23, []],
		['wqar_hero_b2_text',   'تابعنا على تليجرام', 'sanitize_text_field', 'text', 'نص الزر الثاني', 24, []],
		['wqar_hero_b2_url',    '',    'esc_url_raw', 'text', 'رابط الزر الثاني (فارغ = رابط تليجرام، #search = نافذة البحث الحي)', 25, []],
		['wqar_hero_b1_icon',   '',    function ($v) { return isset(wqar_hero_btn_icons()[$v]) ? $v : ''; }, 'select', 'أيقونة الزر الأول', 26, ['choices' => wqar_hero_btn_icons()]],
		['wqar_hero_b2_icon',   '',    function ($v) { return isset(wqar_hero_btn_icons()[$v]) ? $v : ''; }, 'select', 'أيقونة الزر الثاني', 27, ['choices' => wqar_hero_btn_icons()]],
		['wqar_hero_btn_w',     0,     function ($v) { $v = (int) $v; return $v < 120 ? 0 : min(400, $v); }, 'number', 'عرض الزرين في الواجهة بالبكسل (0 = تلقائي: الزران بنفس العرض حسب أعرض نص بينهما)', 29, ['input_attrs' => ['min' => 0, 'max' => 400, 'step' => 5]]],
		['wqar_hero_btn_h',     52,    $num(36, 90), 'number', 'ارتفاع كل زر في الواجهة (بالبكسل)', 29, ['input_attrs' => ['min' => 36, 'max' => 90]]],
		['wqar_hero_btn_style', 'pill', function ($v) { return $v === 'soft' ? 'soft' : 'pill'; }, 'select', 'شكل الأزرار', 28, ['choices' => ['pill' => 'كبسولة (الافتراضي)', 'soft' => 'مستطيل بزوايا ناعمة، والثاني زجاجي داكن']]],
		['wqar_hero_card_show', true,  'wqar_sanitize_bool', 'checkbox', 'إظهار بطاقة أحدث إصدار (مع تخطيط النص + البطاقة)', 30, []],
		['wqar_hero_badge',     'أحدث إصدار', 'sanitize_text_field', 'text', 'نص شارة البطاقة', 31, []],
		['wqar_hero_bg',        '', 'sanitize_hex_color', 'color', 'لون الخلفية', 40, []],
		['wqar_hero_bg2',       '', 'sanitize_hex_color', 'color', 'لون ثانٍ لتدرج الخلفية (فارغ = بدون تدرج)', 40, []],
		['wqar_hero_bg_angle',  135,   $num(0, 360), 'number', 'زاوية التدرج (بالدرجة)', 40, ['input_attrs' => ['min' => 0, 'max' => 360]]],
		['wqar_hero_text_c',    '#ffffff', 'sanitize_hex_color', 'color', 'لون العنوان', 41, []],
		['wqar_hero_sub_c',     '#d7e4e2', 'sanitize_hex_color', 'color', 'لون الوصف', 42, []],
		['wqar_hero_overlay',   55,    $num(0, 95), 'number', 'تعتيم صورة الخلفية % (يظهر عند رفع صورة)', 44, ['input_attrs' => ['min' => 0, 'max' => 95]]],
		['wqar_hero_pt',        56,    $num(0, 240), 'number', 'المسافة الداخلية أعلى الواجهة (بالبكسل)', 50, ['input_attrs' => ['min' => 0, 'max' => 240]]],
		['wqar_hero_pb',        64,    $num(0, 240), 'number', 'المسافة الداخلية أسفل الواجهة (بالبكسل)', 51, ['input_attrs' => ['min' => 0, 'max' => 240]]],
		['wqar_hero_logo_fallback', true, 'wqar_sanitize_bool', 'checkbox', 'استخدام شعار الموقع في الواجهة إن لم يُرفع لها شعار مستقل (أوقفه لإخفاء الشعار)', 63, []],
		['wqar_hero_logo_anim', 'none', function ($v) { return in_array($v, ['float', 'pulse'], true) ? $v : 'none'; }, 'select', 'حركة الشعار', 64, ['choices' => ['none' => 'بدون (ثابت)', 'float' => 'طفو خفيف', 'pulse' => 'نبض خفيف']]],
		['wqar_hero_logo_h',    90,    $num(24, 300), 'number', 'ارتفاع شعار الواجهة (بالبكسل)', 61, ['input_attrs' => ['min' => 24, 'max' => 300]]],
	];
	foreach ($items as [$id, $def, $san, $type, $label, $prio, $extra]) {
		$wp->add_setting($id, ['default' => $def, 'sanitize_callback' => $san]);
		$hsec = in_array($id, $hero_size, true) ? 'wqar_hero_size' : (in_array($id, $hero_style, true) ? 'wqar_hero_style' : 'wqar_hero');
		if ($type === 'color') {
			$wp->add_control(new WP_Customize_Color_Control($wp, $id, ['section' => $hsec, 'label' => $label, 'priority' => $prio]));
		} else {
			$wp->add_control($id, array_merge(['section' => $hsec, 'type' => $type, 'label' => $label, 'priority' => $prio], $extra));
		}
	}
	$wp->add_setting('wqar_hero_image', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Media_Control($wp, 'wqar_hero_image', ['section' => 'wqar_hero_style', 'label' => 'صورة الخلفية (اختياري)', 'mime_type' => 'image', 'priority' => 43]));
	$wp->add_setting('wqar_hero_logo', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Media_Control($wp, 'wqar_hero_logo', ['section' => 'wqar_hero', 'label' => 'شعار الواجهة (مستقل عن شعار الموقع)', 'mime_type' => 'image', 'priority' => 11, 'description' => 'يظهر في الواجهة العلوية فقط ولا يغيّر شعار الهيدر. يُفضَّل PNG شفاف أو SVG. إن تركته فارغًا يُستخدم شعار الموقع (يمكن إيقاف ذلك من «المظهر والأبعاد»).']));
	$wp->add_setting('wqar_hero_logo_pos', ['default' => 'above', 'sanitize_callback' => function ($v) { return in_array($v, ['above', 'below', 'replace'], true) ? $v : 'above'; }]);
	$wp->add_control('wqar_hero_logo_pos', ['section' => 'wqar_hero_style', 'type' => 'select', 'label' => 'موضع الشعار', 'priority' => 62, 'choices' => [
		'above'   => 'فوق العنوان',
		'below'   => 'تحت العنوان',
		'replace' => 'بدل العنوان (يبقى العنوان مخفيًا لمحركات البحث)',
	]]);
});

/* خطوط الأجزاء: تُسجَّل هنا لوحةً مؤقتة بقسم لكل جزء، ثم ينقل inc/customizer-layout.php كل خط إلى قسم الجزء الذي يخصه */
add_action('customize_register', function ($wp) {
	$wp->add_panel('wqar_fp_panel', ['title' => 'وقار: خطوط الأجزاء', 'priority' => 36, 'description' => 'تحكّم في خط وحجم ووزن كل جزء من الصفحات على حدة. "الافتراضي" يعني اتباع الخط العام.']);
	$choices = ['default' => 'الافتراضي (حسب الخط العام)'];
	foreach (wqar_fonts() as $k => $d) $choices[$k] = $d['label'];
	$weights = ['' => 'الافتراضي', '400' => 'عادي (400)', '500' => 'متوسط (500)', '600' => 'شبه عريض (600)', '700' => 'عريض (700)', '800' => 'عريض جدًا (800)'];

	foreach (wqar_font_parts() as $k => [$label, $sel, $has_size]) {
		$sec = 'wqar_fp_' . $k;
		$wp->add_section($sec, ['title' => $label, 'panel' => 'wqar_fp_panel']);

		$wp->add_setting($sec . '_font', ['default' => 'default', 'sanitize_callback' => 'wqar_sanitize_part_font']);
		$wp->add_control($sec . '_font', ['section' => $sec, 'type' => 'select', 'label' => 'الخط', 'choices' => $choices]);

		if ($has_size) {
			$wp->add_setting($sec . '_size', ['default' => 0, 'sanitize_callback' => function ($v) { return min(120, max(0, (int) $v)); }]);
			$wp->add_control($sec . '_size', ['section' => $sec, 'type' => 'number', 'label' => 'الحجم بالبكسل (0 = الحجم الافتراضي)', 'input_attrs' => ['min' => 0, 'max' => 120]]);
		}

		if (strpos($k, 'platform_') === 0) continue; /* حجم وسماكة المنصات في «المنصات: شكل البطاقات» */
		$wp->add_setting($sec . '_weight', ['default' => '', 'sanitize_callback' => 'wqar_sanitize_part_weight']);
		$wp->add_control($sec . '_weight', ['section' => $sec, 'type' => 'select', 'label' => 'سماكة الخط', 'choices' => $weights]);
	}
});

add_action('wp_enqueue_scripts', function () {
	$css = '';
	foreach (wqar_font_parts() as $k => [$label, $sel, $has_size, $big]) {
		$font   = get_theme_mod('wqar_fp_' . $k . '_font', 'default');
		$size   = $has_size ? (int) get_theme_mod('wqar_fp_' . $k . '_size', 0) : 0;
		$weight = get_theme_mod('wqar_fp_' . $k . '_weight', '');
		if (strpos($k, 'platform_') === 0) $weight = ''; /* تُطبَّق من platform-controls.php */
		$decl = '';
		if ($font !== 'default' && isset(wqar_fonts()[$font])) $decl .= 'font-family:' . wqar_font_stack($font) . ';';
		if ($size > 0) {
			$decl .= $big
				? 'font-size:clamp(' . max(14, (int) round($size * 0.65)) . 'px,5vw,' . $size . 'px);'
				: 'font-size:' . $size . 'px;';
		}
		if (wqar_sanitize_part_weight($weight) !== '') $decl .= 'font-weight:' . (int) $weight . ';';
		if ($decl) $css .= $sel . '{' . $decl . '}';
	}
	if ($css) wp_add_inline_style('wqar-style', $css);
}, 30);

/* إعدادات وسائل التواصل */
add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_social', ['title' => 'الشكل والألوان', 'panel' => 'wqar_social_panel', 'priority' => 1, 'description' => 'إعدادات الأيقونات العامة (الهيدر والفوتر وشكلها وألوانها). روابط الحسابات من «وقار: عام ← الروابط»، وقسم المتابعة في الصفحة الرئيسية من «وقار: الصفحة الرئيسية». أي حساب بدون رابط لا تظهر أيقونته.']);

	$wp->add_setting('wqar_social_footer_style', ['default' => 'icons', 'sanitize_callback' => function ($v) { return in_array($v, ['icons', 'text', 'both'], true) ? $v : 'icons'; }]);
	$wp->add_control('wqar_social_footer_style', ['section' => 'wqar_social', 'type' => 'select', 'label' => 'شكل التواصل في الفوتر', 'choices' => ['icons' => 'أيقونات', 'text' => 'نص', 'both' => 'أيقونة + نص']]);

	$wp->add_setting('wqar_follow_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_follow_show', ['section' => 'wqar_home_follow', 'type' => 'checkbox', 'label' => 'إظهار قسم المتابعة', 'priority' => 1]);

	$wp->add_setting('wqar_follow_title', ['default' => 'يصلك كل إصدار جديد أولًا', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_follow_title', ['section' => 'wqar_home_follow', 'type' => 'text', 'label' => 'عنوان القسم', 'priority' => 2]);

	$wp->add_setting('wqar_social_follow_style', ['default' => 'icons', 'sanitize_callback' => function ($v) { return in_array($v, ['icons', 'both', 'buttons'], true) ? $v : 'icons'; }]);
	$wp->add_control('wqar_social_follow_style', ['section' => 'wqar_home_follow', 'type' => 'select', 'label' => 'شكل الحسابات في القسم', 'priority' => 3, 'choices' => ['icons' => 'أيقونات', 'both' => 'أيقونة + نص', 'buttons' => 'أزرار بنص']]);

	$wp->add_setting('wqar_social_header', ['default' => false, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_social_header', ['section' => 'wqar_social', 'type' => 'checkbox', 'label' => 'إظهار أيقونات التواصل في الهيدر']);

	$wp->add_setting('wqar_social_shape', ['default' => 'circle', 'sanitize_callback' => function ($v) { return in_array($v, ['plain', 'circle', 'square'], true) ? $v : 'circle'; }]);
	$wp->add_control('wqar_social_shape', ['section' => 'wqar_social', 'type' => 'select', 'label' => 'شكل الأيقونة', 'choices' => ['plain' => 'بدون خلفية', 'circle' => 'دائرة', 'square' => 'مربع بحواف مدورة']]);

	$wp->add_setting('wqar_social_size', ['default' => 22, 'sanitize_callback' => function ($v) { return min(44, max(14, (int) $v)); }]);
	$wp->add_control('wqar_social_size', ['section' => 'wqar_social', 'type' => 'number', 'label' => 'حجم الأيقونة (بالبكسل)', 'input_attrs' => ['min' => 14, 'max' => 44]]);

	foreach ([['wqar_social_color', '#ffffff', 'لون الأيقونة'], ['wqar_social_bg', '', 'لون خلفية الأيقونة'], ['wqar_social_hover', '', 'لون الأيقونة عند المرور']] as [$id, $def, $label]) {
		$wp->add_setting($id, ['default' => $def, 'sanitize_callback' => 'sanitize_hex_color']);
		$wp->add_control(new WP_Customize_Color_Control($wp, $id, ['section' => 'wqar_social', 'label' => $label]));
	}
});

/* ألوان الموقع: لوحة مستقلة */
add_action('customize_register', function ($wp) {
	$wp->add_panel('wqar_colors_panel', ['title' => 'وقار: ألوان الموقع', 'priority' => 28, 'description' => 'اختر لوحة ألوان جاهزة، ثم عدّل أي لون على حدة. ترك اللون فارغًا يعني استخدام لون اللوحة المختارة.']);

	/* 1) الألوان الأساسية */
	$wp->add_section('wqar_colors_main', ['title' => 'اللوحة والألوان الأساسية', 'panel' => 'wqar_colors_panel']);
	$choices = [];
	foreach (wqar_palette_presets() as $k => $d) $choices[$k] = $d['label'];
	$wp->add_setting('wqar_palette', ['default' => 'default', 'sanitize_callback' => function ($v) { return isset(wqar_palette_presets()[$v]) ? $v : 'default'; }]);
	$wp->add_control('wqar_palette', ['section' => 'wqar_colors_main', 'type' => 'select', 'label' => 'لوحة ألوان جاهزة', 'choices' => $choices]);

	$main = [
		'ink'       => 'اللون الداكن الأساسي (الهيدر والفوتر وأقسام داكنة)',
		'sea'       => 'اللون الثانوي (الأزرار الثانوية والروابط)',
		'gold'      => 'لون التمييز (الأزرار الرئيسية)',
		'gold_dark' => 'لون التمييز عند المرور',
		'mist'      => 'لون الخلفيات الفاتحة (أقسام بديلة)',
		'bg'        => 'لون خلفية الصفحة',
		'text'      => 'لون النصوص',
		'muted'     => 'لون النصوص الخافتة (التاريخ والأوصاف)',
		'line'      => 'لون الحدود والخطوط',
	];
	foreach ($main as $k => $label) {
		$wp->add_setting('wqar_c_' . $k, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_c_' . $k, ['section' => 'wqar_colors_main', 'label' => $label]));
	}

	/* 2) ألوان العناصر */
	$wp->add_section('wqar_colors_parts', ['title' => 'ألوان العناصر', 'panel' => 'wqar_colors_panel', 'description' => 'اتركها فارغة لاتباع اللوحة. ألوان الهيدر والفوتر والتواصل في أقسامها الخاصة، وألوان أقسام الصفحة الرئيسية داخل «وقار: الصفحة الرئيسية».']);
	$parts = [
		'wqar_c_link'            => 'لون الروابط داخل النصوص',
		'wqar_c_title'           => 'لون العناوين على الخلفيات الفاتحة',
		'wqar_c_card_bg'         => 'خلفية البطاقات (الإصدارات والمنصات)',
		'wqar_c_card_title'      => 'لون عناوين البطاقات',
		'wqar_c_btn_gold_text'   => 'لون نص الزر الذهبي',
		'wqar_c_btn_gold_hover'  => 'لون نص الزر الذهبي عند المرور',
		'wqar_c_btn_sea_text'    => 'لون نص الزر الثانوي',
		'wqar_c_releases_bg'     => 'خلفية قسم الإصدارات',
		'wqar_c_platforms_bg'    => 'خلفية قسم المنصات',
		'wqar_c_follow_bg'       => 'خلفية قسم المتابعة',
	];
	$moved = ['wqar_c_releases_bg' => 'wqar_home_rel', 'wqar_c_platforms_bg' => 'wqar_platforms', 'wqar_c_follow_bg' => 'wqar_home_follow'];
	foreach ($parts as $id => $label) {
		$wp->add_setting($id, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, $id, isset($moved[$id])
			? ['section' => $moved[$id], 'label' => $label, 'priority' => 100]
			: ['section' => 'wqar_colors_parts', 'label' => $label]));
	}
});

add_action('wp_enqueue_scripts', function () {
	$css = ':root{';
	foreach (['ink' => '--ink', 'sea' => '--sea', 'gold' => '--gold', 'gold_dark' => '--gold-dark', 'mist' => '--mist', 'text' => '--text', 'muted' => '--muted', 'line' => '--line', 'bg' => '--page-bg'] as $k => $var) {
		$css .= $var . ':' . wqar_color($k) . ';';
	}
	foreach (['wqar_c_link' => '--link-c', 'wqar_c_title' => '--title-c', 'wqar_c_card_bg' => '--card-bg', 'wqar_c_card_title' => '--card-title', 'wqar_c_btn_gold_text' => '--btn-gold-text', 'wqar_c_btn_gold_hover' => '--btn-gold-hover-text', 'wqar_c_btn_sea_text' => '--btn-sea-text', 'wqar_c_releases_bg' => '--releases-bg', 'wqar_c_platforms_bg' => '--platforms-bg', 'wqar_c_follow_bg' => '--follow-bg'] as $id => $var) {
		$v = wqar_sanitize_color_opt(get_theme_mod($id, ''));
		if ($v) $css .= $var . ':' . $v . ';';
	}
	$css .= '}';
	wp_add_inline_style('wqar-style', $css);
}, 10);

/* لون شريط المتصفح على الجوال */
add_action('wp_head', function () {
	echo '<meta name="theme-color" content="' . esc_attr(wqar_color('ink')) . '">' . "\n";
}, 1);

/* أقسام الإضافة: مقالات / كتب / كراسات / أوراق / مرئي / صوتي */
require_once get_template_directory() . '/inc/short-links.php';
require_once get_template_directory() . '/inc/download.php';
require_once get_template_directory() . '/inc/post-types.php';
require_once get_template_directory() . '/inc/book-page.php';

/* التحكم في صفحة المقالة الواحدة */
require_once get_template_directory() . '/inc/single-controls.php';
require_once get_template_directory() . '/inc/view-colors.php';

/* التحكم في صفحة الأرشيف */
require_once get_template_directory() . '/inc/archive-controls.php';
require_once get_template_directory() . '/inc/releases-tabs.php';

/* التحكم في الصفحة الرئيسية */
require_once get_template_directory() . '/inc/home-controls.php';
require_once get_template_directory() . '/inc/launch.php';
require_once get_template_directory() . '/inc/store-link.php'; /* الربط مع متجر وقار */
require_once get_template_directory() . '/inc/home-new.php';
require_once get_template_directory() . '/inc/home-modern.php'; /* الرئيسية الحديثة وصفحات الأقسام */
require_once get_template_directory() . '/inc/book-groups.php'; /* فئات المطبوعات */
require_once get_template_directory() . '/inc/footer-row.php'; /* الفوتر الموحّد في سطر واحد */

/* التحكم في بطاقات الإصدارات */
require_once get_template_directory() . '/inc/card-controls.php';

/* عرض الموقع */
require_once get_template_directory() . '/inc/layout-controls.php';
require_once get_template_directory() . '/inc/platform-controls.php';
require_once get_template_directory() . '/inc/search.php';
require_once get_template_directory() . '/inc/icon-library.php';
require_once get_template_directory() . '/inc/social-controls.php';
require_once get_template_directory() . '/inc/social-preview.php';

/* حماية الصور من الفتح والحفظ */
require_once get_template_directory() . '/inc/image-protect.php';

/* ترتيب لوحة التخصيص كلها (اللوحات والأقسام وأماكن الخيارات) في ملف واحد */
require_once get_template_directory() . '/inc/customizer-layout.php';
require_once get_template_directory() . '/inc/customizer-click.php';
require_once get_template_directory() . '/inc/to-top.php';
require_once get_template_directory() . '/inc/pwa.php'; /* تثبيت الموقع كتطبيق */
require_once get_template_directory() . '/inc/app.php'; /* ما يفتحه التطبيق المثبّت */

require_once get_template_directory() . '/inc/site-core.php'; /* التحديث والبريد وصفحة الإنقاذ وحماية الدخول */
require_once get_template_directory() . '/inc/privacy.php'; /* خصوصية الموقع */
function wq_site_page() { return wqp_url('theme'); }
function wq_site_mail_page() { return wqp_url('mail'); }
require_once get_template_directory() . '/inc/theme-download.php';
require_once get_template_directory() . '/inc/admin-page.php';
require_once get_template_directory() . '/inc/panel.php'; /* لوحة الموقع /lwha: محرر لكل قسم والإعدادات مرتبة */



/* هل يسمح الموقع الخارجي بعرضه داخل نافذة (iframe)؟ يُفحص من ترويسات الاستجابة ويُخزَّن النتيجة.
   المواقع التي ترسل X-Frame-Options أو CSP frame-ancestors تمنع العرض فتُفتح روابطها في تبويب جديد بدل نافذة فارغة. */
/* القراءة من الكاش فقط أثناء عرض الصفحة؛ الفحص الفعلي (طلب HTTP) يجري في الخلفية عبر WP-Cron.
   قبل اكتمال أول فحص يُفتح الرابط في تبويب جديد (الخيار الآمن). */
function wqar_url_frameable($url) {
	$key = 'wqar_fr_' . md5($url);
	$hit = get_transient($key);
	if ($hit !== false) return $hit === '1';
	if (!wp_next_scheduled('wqar_frame_probe_job', [$url])) wp_schedule_single_event(time(), 'wqar_frame_probe_job', [$url]);
	return false;
}
add_action('wqar_frame_probe_job', function ($url) {
	$key  = 'wqar_fr_' . md5($url);
	$args = ['timeout' => 5, 'redirection' => 5, 'user-agent' => 'Mozilla/5.0 (compatible; WqarThemeCheck/1.0)'];
	$res  = wp_safe_remote_head($url, $args);
	if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) >= 400) {
		$res = wp_safe_remote_get($url, $args + ['limit_response_size' => 2048]);
	}
	if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) >= 400) {
		set_transient($key, '0', HOUR_IN_SECONDS); /* تعذّر الفحص: تبويب جديد مؤقتًا */
		return;
	}
	$ok  = true;
	$xfo = wp_remote_retrieve_header($res, 'x-frame-options');
	if (is_array($xfo)) $xfo = implode(',', $xfo);
	if (trim((string) $xfo) !== '') $ok = false;
	$csp = wp_remote_retrieve_header($res, 'content-security-policy');
	if (is_array($csp)) $csp = implode(';', $csp);
	if ($ok && preg_match('/frame-ancestors\s+([^;]*)/i', (string) $csp, $m)) {
		$val  = strtolower(trim($m[1]));
		$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
		$ok   = ($val === '*' || ($host !== '' && strpos($val, $host) !== false));
	}
	set_transient($key, $ok ? '1' : '0', 12 * HOUR_IN_SECONDS);
});

/* كل الروابط تفتح في الشاشة نفسها، ولو حُفظ الرابط في القائمة أو المقالة ليفتح في تبويب جديد.
   من أراد تبويبًا جديدًا: ضغط مطوّل على الجوال، أو الزر الأيمن على الحاسوب */
add_filter('nav_menu_link_attributes', function ($atts) {
	unset($atts['target']);
	return $atts;
});
foreach (['the_content', 'widget_text_content', 'widget_block_content'] as $wqar_f) {
	add_filter($wqar_f, function ($h) {
		return is_string($h) && stripos($h, '_blank') !== false ? preg_replace('/(<(?:a|area|form)\b[^>]*?)\s+target\s*=\s*(["\']?)_blank\2/i', '$1', $h) : $h;
	}, 99);
}


/* مفتاح Google Drive API: يُدار من صفحة «المظهر ← وقار: مفتاح Drive» أدناه (مع مفتاح المتصفح والاختبار).
   كان مسجَّلًا هنا مرة ثانية في التخصيص بنفس المعرّف المسجَّل في inc/home-controls.php، فحُذف التكرار. */

/* ===== تبويب «فيديو Google Drive» في صفحة «المظهر ← إعدادات وقار» (inc/admin-page.php) ===== */
function wqar_admin_tab_video() {
	{
		if (!current_user_can('manage_options')) return;
		$key = (string) get_theme_mod('wqar_drive_api_key', '');
		echo '<div dir="rtl">';
		if (!empty($_POST['wqar_drive_test'])) {
			check_admin_referer('wqar_drive_test');
			echo '<div class="notice notice-info"><p><strong>نتيجة الاختبار:</strong></p>';
			foreach (wqar_drive_diagnose(esc_url_raw(wp_unslash($_POST['wqar_test_url'] ?? ''))) as $row) echo '<p style="margin:2px 0">' . ($row[0] ? '✅ ' : '❌ ') . esc_html($row[1]) . '</p>';
			echo '</div>';
		}
		if (isset($_GET['saved'])) echo '<div class="notice notice-success is-dismissible"><p>تم الحفظ.</p></div>';
		echo '<p>ألصق مفتاح Drive API ليعمل تشغيل فيديوهات Drive تلقائيًا بثبات. يجب أن تكون مشاركة الملف «أي شخص لديه الرابط». اتركه فارغًا لتعطيله.</p>';
		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
		echo '<input type="hidden" name="action" value="wqar_save_drive_key">';
		wp_nonce_field('wqar_save_drive_key');
		echo '<p><input type="text" name="wqar_drive_api_key" value="' . esc_attr($key) . '" class="regular-text" style="min-width:380px;direction:ltr" autocomplete="off"></p>';
		echo '<h2>مفتاح المتصفح (اختياري)</h2><p>يُستعمل في رابط تشغيل الصوت والفيديو بالصفحة، ويظهر للزوار، فاجعله مقيَّدًا بنطاق موقعك (HTTP referrers) ومحصورًا في Drive API. إن تُرك فارغًا يُستعمل المفتاح أعلاه.</p>';
		echo '<p><input type="text" name="wqar_drive_api_key_public" value="' . esc_attr((string) get_theme_mod('wqar_drive_api_key_public', '')) . '" class="regular-text" style="min-width:380px;direction:ltr" autocomplete="off"></p>';
		echo '<h2>أبعاد مشغّل الفيديو</h2><p>لكل جهاز نسبة عرض إلى ارتفاع وأقصى ارتفاع (نسبة من ارتفاع الشاشة). اختر نسبة أطول إن ظهر المحتوى ناقصًا أو بحواف سوداء كبيرة. الحاسوب: أكبر من 1024px، التابلت: من 601 إلى 1024px، الهاتف: 600px فأقل.</p>';
		echo '<table class="form-table" role="presentation">';
		foreach (wqar_player_devices() as $dk => $dl) {
			$cur = wqar_player_ratio_for($dk);
			echo '<tr><th scope="row">' . esc_html($dl) . '</th><td><select name="wqar_player_ratio_' . esc_attr($dk) . '">';
			foreach (wqar_player_ratio_labels() as $v => $l) echo '<option value="' . esc_attr($v) . '"' . selected($cur, $v, false) . '>' . esc_html($l) . '</option>';
			echo '</select> &nbsp; أقصى ارتفاع: <input type="number" min="30" max="100" step="5" style="width:70px" name="wqar_player_maxh_' . esc_attr($dk) . '" value="' . esc_attr(wqar_player_maxh_for($dk)) . '"> % من ارتفاع الشاشة</td></tr>';
		}
		echo '</table>';
		submit_button('حفظ');
		echo '</form>';
		echo '<hr><h2>اختبار المفتاح</h2><form method="post">';
		wp_nonce_field('wqar_drive_test');
		echo '<input type="hidden" name="wqar_drive_test" value="1"><p><input type="text" name="wqar_test_url" class="regular-text" style="min-width:380px;direction:ltr" placeholder="رابط ملف Drive للاختبار (اختياري): https://drive.google.com/file/d/..."></p>';
		submit_button('اختبار المفتاح والملف', 'secondary', 'submit', false);
		echo '</form></div>';
	}
}
add_action('admin_post_wqar_save_drive_key', function () {
	if (!current_user_can('manage_options')) wp_die('غير مصرّح');
	check_admin_referer('wqar_save_drive_key');
	set_theme_mod('wqar_drive_api_key', sanitize_text_field(wp_unslash($_POST['wqar_drive_api_key'] ?? '')));
	set_theme_mod('wqar_drive_api_key_public', sanitize_text_field(wp_unslash($_POST['wqar_drive_api_key_public'] ?? '')));
	foreach (array_keys(wqar_player_devices()) as $dk) {
		$r = sanitize_text_field(wp_unslash($_POST['wqar_player_ratio_' . $dk] ?? '4/3'));
		$r = in_array($r, array_keys(wqar_player_ratio_labels()), true) ? $r : '4/3';
		set_theme_mod($dk === 'desktop' ? 'wqar_player_ratio' : 'wqar_player_ratio_' . $dk, $r);
		set_theme_mod('wqar_player_maxh_' . $dk, min(100, max(30, (int) ($_POST['wqar_player_maxh_' . $dk] ?? 80))));
	}
	wp_safe_redirect(admin_url('themes.php?page=wqar-settings&tab=video&saved=1'));
	exit;
});


/* أبعاد مشغّل صفحة الفيديو لكل جهاز (الحاسوب والتابلت والهاتف). الافتراضي 4:3 ليظهر المحتوى كاملًا */
function wqar_player_devices() { return ['desktop' => 'الحاسوب', 'tablet' => 'التابلت', 'mobile' => 'الهاتف']; }
function wqar_player_ratio_labels() { return ['16/9' => '16:9 (عريض)', '16/10' => '16:10', '4/3' => '4:3 (موصى به)', '1/1' => '1:1 (مربع)', '3/4' => '3:4 (طولي)']; }
function wqar_player_ratio_for($dev) {
	$allowed = array_keys(wqar_player_ratio_labels());
	$base = (string) get_theme_mod('wqar_player_ratio', '4/3'); /* قيمة الحاسوب، وهي أيضًا الافتراضية للبقية */
	if (!in_array($base, $allowed, true)) $base = '4/3';
	if ($dev === 'desktop') return $base;
	$v = (string) get_theme_mod('wqar_player_ratio_' . $dev, '');
	return in_array($v, $allowed, true) ? $v : $base;
}
function wqar_player_maxh_for($dev) {
	return min(100, max(30, (int) get_theme_mod('wqar_player_maxh_' . $dev, 80)));
}
add_action('wp_enqueue_scripts', function () {
	if (!is_singular(['wqar_visual'])) return;
	$rule = function ($dev) { return '.yt__player .media-embed:not(.media-embed--audio){aspect-ratio:' . wqar_player_ratio_for($dev) . ';max-height:' . wqar_player_maxh_for($dev) . 'vh;}'; };
	wp_add_inline_style('wqar-style', $rule('desktop') . '@media (max-width:1024px){' . $rule('tablet') . '}@media (max-width:600px){' . $rule('mobile') . '}');
}, 47);

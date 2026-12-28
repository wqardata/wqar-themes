<?php
if (!defined('ABSPATH')) exit;

/* ===== ترتيب لوحة التخصيص: مصدر واحد =====
   كل ملفات الإعدادات (home-controls.php وcard-controls.php وغيرها) تسجّل الإعدادات وخياراتها فقط.
   أماكن الخيارات في اللوحة تُحدَّد هنا وحدها: اللوحات ← الأقسام ← المجموعات (عنوان فرعي + خيارات).

   لا يضيف هذا الملف ولا يحذف ولا يعدّل أي إعداد محفوظ (theme_mods): يغيّر أماكن الخيارات وعناوينها فقط.
   أي خيار لم يُذكر هنا يظهر تحت «خيارات أخرى» في قسم قريب فلا يضيع، ويُسجَّل تنبيه عند تفعيل WP_DEBUG.

   حلّ هذا الملف محل ثلاث طبقات كانت تعيد الترتيب فوق بعضها:
   customizer-organize.php ثم customizer-groups.php ثم customizer-elements.php. */

/* --- خيارات العنوان الفرعي في الواجهة العلوية (حجم + مسافة فوقه وتحته). نُقلت كما هي من customizer-elements.php --- */
add_action('customize_register', function ($wp) {
	$opt  = function ($min, $max) { return function ($v) use ($min, $max) { return ($v === '' || $v === null) ? '' : min($max, max($min, (int) $v)); }; };
	$defs = [
		'hero_subt_size' => ['حجم العنوان الفرعي (بالبكسل، فارغ = الافتراضي)', 12, 80],
		'hero_subt_mt'   => ['المسافة فوق العنوان الفرعي (بالبكسل)', 0, 120],
		'hero_subt_mb'   => ['المسافة تحت العنوان الفرعي (بالبكسل)', 0, 120],
	];
	foreach ($defs as $k => $d) {
		$wp->add_setting('wqar_home_' . $k, ['default' => '', 'sanitize_callback' => $opt($d[1], $d[2])]);
		$wp->add_control('wqar_home_' . $k, ['section' => 'wqar_hero', 'type' => 'number', 'label' => $d[0], 'input_attrs' => ['min' => $d[1], 'max' => $d[2]]]);
	}
}, 31);

add_action('wp_enqueue_scripts', function () {
	if (!is_front_page()) return;
	$n = function ($k) { $v = get_theme_mod('wqar_home_' . $k, ''); return ($v === '' || $v === null) ? null : (int) $v; };
	$d = '';
	if (($v = $n('hero_subt_size')) !== null) $d .= 'font-size:' . $v . 'px;';
	if (($v = $n('hero_subt_mt')) !== null)   $d .= 'margin-top:' . $v . 'px;';
	if (($v = $n('hero_subt_mb')) !== null)   $d .= 'margin-bottom:' . $v . 'px;';
	if ($d) wp_add_inline_style('wqar-style', '.hero .hero__text p.hero__sub{' . $d . '}' . (($n('hero_subt_mb') !== null) ? '.hero .hero__text p.hero__sub + p.hero__desc{margin-top:0;}' : ''));
}, 46);

/* خط/حجم/سماكة جزء من «خطوط الأجزاء» */
function wqar_fp_ids($k) {
	return ['wqar_fp_' . $k . '_font', 'wqar_fp_' . $k . '_size', 'wqar_fp_' . $k . '_weight'];
}

/* الخريطة الكاملة. كل قسم: [العنوان، الوصف، [[عنوان المجموعة أو null، [معرّفات الخيارات]], ...]] */
function wqar_customizer_layout() {
	$fp = 'wqar_fp_ids';

	$platforms = [['القسم', ['wqar_pf_show', 'wqar_pf_title', 'wqar_c_platforms_bg']]];
	foreach (['edu' => 'رواق العلم', 'kids' => 'عالم الصغار', 'anasheed' => 'أناشيد'] as $k => $n) {
		$platforms[] = [$n, ["wqar_pf_{$k}_show", "wqar_pf_{$k}_name", "wqar_pf_{$k}_desc", "wqar_pf_{$k}_btn", "wqar_pf_{$k}_logo", "wqar_pf_{$k}_order"]];
	}
	$extra = [];
	$slots = function_exists('wqar_extra_platform_slots') ? wqar_extra_platform_slots() : 6;
	for ($i = 1; $i <= $slots; $i++) {
		$extra[] = ['منصة إضافية ' . $i, ["wqar_xpf_{$i}_name", "wqar_xpf_{$i}_url", "wqar_xpf_{$i}_desc", "wqar_xpf_{$i}_btn", "wqar_xpf_{$i}_logo", "wqar_xpf_{$i}_order"]];
	}
	$accounts = [];
	foreach (['telegram' => 'تليجرام', 'youtube' => 'يوتيوب', 'x' => 'إكس', 'facebook' => 'فيسبوك', 'instagram' => 'إنستجرام', 'tiktok' => 'تيك توك', 'whatsapp' => 'واتساب', 'email' => 'البريد'] as $k => $n) {
		$accounts[] = [$n, ["wqar_sn_{$k}_show", "wqar_sn_{$k}_order", "wqar_sn_{$k}_label", "wqar_sn_{$k}_lib", "wqar_sn_{$k}_color", "wqar_sn_{$k}_bg"]];
	}
	$custom_acc = [];
	for ($i = 1; $i <= 4; $i++) {
		$custom_acc[] = ['حساب إضافي ' . $i, ["wqar_sc_c{$i}_name", "wqar_sc_c{$i}_url", "wqar_sc_c{$i}_lib", "wqar_sc_c{$i}_order", "wqar_sc_c{$i}_color", "wqar_sc_c{$i}_bg"]];
	}

	return [
		/* ================= 1) عام ================= */
		'wqar_general_panel' => ['وقار: عام', 30, 'ما يخص الموقع كله: الأساسيات والروابط والألوان والخطوط والأزرار العائمة. إعدادات كل صفحة في لوحتها.', [
			'wqar' => ['الأساسيات', '', [
				[null,                          ['wqar_release_cat']],
				['حماية الصور',                 ['wqar_img_protect', 'wqar_block_longpress']],
				['لوحة التخصيص',                ['wqar_click_to_edit']],
			]],
			'wqar_links' => ['الروابط', 'تُستخدم في القائمة الاحتياطية (إن لم تضبط قائمة رئيسية) وفي الفوتر والصفحة الرئيسية وأيقونات التواصل.', [
				['الإصدارات والمنصات',          ['wqar_link_releases', 'wqar_link_edu', 'wqar_link_kids', 'wqar_link_anasheed']],
				['حسابات التواصل',              ['wqar_link_telegram', 'wqar_link_youtube', 'wqar_link_x', 'wqar_link_facebook', 'wqar_link_instagram', 'wqar_link_tiktok', 'wqar_link_whatsapp', 'wqar_link_email']],
			]],
			'wqar_colors_main' => ['الألوان والخطوط وعرض الموقع', 'الألوان والخطوط العامة. ترك اللون فارغًا يعني اتباع لوحة الألوان المختارة. ألوان وخطوط كل صفحة بعينها في لوحتها.', [
				['عرض الموقع',                  ['wqar_layout_width', 'wqar_layout_gap']],
				['لوحة الألوان الأساسية',       ['wqar_palette', 'wqar_c_ink', 'wqar_c_sea', 'wqar_c_gold', 'wqar_c_gold_dark', 'wqar_c_mist']],
				['خلفية الصفحة',                ['wqar_c_bg']],
				['النصوص العامة',               ['wqar_font_body', 'wqar_font_size', 'wqar_c_text', 'wqar_c_muted']],
				['العناوين العامة',             ['wqar_font_heading', 'wqar_c_title']],
				['الروابط داخل النصوص',         ['wqar_c_link']],
				['الحدود والخطوط الفاصلة',      ['wqar_c_line']],
				['البطاقات (الإصدارات والمنصات)', ['wqar_c_card_bg', 'wqar_c_card_title']],
				['الأزرار',                     array_merge(['wqar_c_btn_gold_text', 'wqar_c_btn_gold_hover', 'wqar_c_btn_sea_text'], $fp('buttons'))],
			]],
			'wqar_pwa' => ['تثبيت التطبيق', 'شريط أعلى الموقع يظهر لمن لم يثبّت التطبيق. اسم التطبيق وأيقونته هما اسم الموقع وأيقونته.', [
				['الشريط',                      ['wqar_pwa_show', 'wqar_pwa_text', 'wqar_pwa_btn', 'wqar_pwa_bg', 'wqar_pwa_days', 'wqar_pwa_days_ios', 'wqar_pwa_had', 'wqar_pwa_menu']],
				['خطوات التثبيت حيث لا يعمل الزر مباشرة', ['wqar_pwa_ios', 'wqar_pwa_mac', 'wqar_pwa_and']],
			]],
			'wqar_app' => ['التطبيق', 'ما يفتحه من ثبّت التطبيق. الشعارات والروابط وتطبيقات النافذة من قسم «التطبيقات» في اللوحة.', [
				['التطبيق',                     ['wqar_app_show']],
				['نافذة التطبيقات',             ['wqar_app_title', 'wqar_app_games']],
				['الأسماء القصيرة بجانب عنوان الصوت', ['wqar_app_tag_w', 'wqar_app_tag_r', 'wqar_app_tag_s']],
			]],
			'wqar_totop' => ['الأزرار العائمة', 'زر بوت تليجرام وزر الصعود لأعلى في زاوية الشاشة.', [
				['زر بوت تليجرام',              ['wqar_tgbot_show', 'wqar_tgbot_url', 'wqar_tgbot_label', 'wqar_tgbot_mobile', 'wqar_tgbot_bg', 'wqar_tgbot_hover', 'wqar_tgbot_icon']],
				['زر الصعود لأعلى',             ['wqar_totop_show', 'wqar_totop_label', 'wqar_totop_size', 'wqar_totop_mobile', 'wqar_totop_bg', 'wqar_totop_hover', 'wqar_totop_icon', 'wqar_totop_ring']],
				['موضع الزرين',                 ['wqar_totop_side', 'wqar_totop_side_gap', 'wqar_totop_bottom']],
			]],
		]],

		/* ================= 2) الهيدر والفوتر ================= */
		'wqar_header_panel' => ['وقار: الهيدر والفوتر', 31, 'أعلى كل صفحة وأسفلها. أيقونات التواصل فيهما من «وقار: وسائل التواصل».', [
			'wqar_header' => ['الهيدر', '', [
				['الشعار',                      ['wqar_logo_image', 'wqar_logo_height', 'wqar_logo_height_m']],
				['اسم الموقع بجانب الشعار',     array_merge(['wqar_show_name'], $fp('brand'))],
				['القائمة الرئيسية',            array_merge(['wqar_header_text', 'wqar_header_hover', 'wqar_menu_hover_bg', 'wqar_menu_hover_text'], $fp('menu'))],
				['قائمة الجوال',                ['wqar_menu_m_bg', 'wqar_menu_m_text', 'wqar_menu_m_opacity', 'wqar_menu_m_width', 'wqar_menu_m_side']],
				['زر الهيدر',                   ['wqar_cta_show', 'wqar_cta_text', 'wqar_cta_url']],
				['الخلفية والتثبيت',            ['wqar_header_bg', 'wqar_header_sticky']],
				['الشفافية والزجاج',            ['wqar_header_overlay', 'wqar_header_glass', 'wqar_header_glass_opacity', 'wqar_header_glass_blur']],
				['الظل',                        ['wqar_header_shadow', 'wqar_header_shadow_when', 'wqar_header_shadow_color', 'wqar_header_shadow_opacity', 'wqar_header_shadow_blur', 'wqar_header_shadow_y']],
			]],
			'wqar_footer' => ['الفوتر', '', [
				['الفوتر',                      ['wqar_footer_show', 'wqar_ft_row', 'wqar_footer_layout', 'wqar_footer_bg']],
				['قناتا يوتيوب (سطر واحد)',      ['wqar_ft_yt1_name', 'wqar_ft_yt1_url', 'wqar_ft_yt2_name', 'wqar_ft_yt2_url']],
				['الشعار',                      ['wqar_footer_logo', 'wqar_footer_logo_height']],
				['نص الحقوق',                   array_merge(['wqar_footer_copy', 'wqar_footer_text'], $fp('footer'))],
				['الروابط',                     ['wqar_footer_link']],
				['وسائل التواصل',               ['wqar_footer_social']],
			]],
		]],

		/* ================= 3) الصفحة الرئيسية ================= */
		'wqar_home_panel' => ['وقار: الصفحة الرئيسية', 32, 'الأقسام بترتيب ظهورها في الصفحة.', [
			'wqar_hm' => ['الرئيسية الحديثة', 'الأقسام وأغلفتها وأعدادها تتحدث وحدها. الشعار والاسم والجملة تحته من «الواجهة العلوية»، والتطبيقات والألعاب من قسميهما في اللوحة.', [
				['الشكل',                       ['wqar_hm_on']],
				['الواجهة والمنصات',            ['wqar_hm_search', 'wqar_hm_fan', 'wqar_hm_pf_order']],
				['أسماء الأقسام (في القائمة العلوية أيضًا، والفارغ يخفيه منها)', ['wqar_hm_books', 'wqar_hm_visuals', 'wqar_hm_articles', 'wqar_hm_apps', 'wqar_hm_games', 'wqar_hm_all']],
				['التطبيقات',                   ['wqar_hm_pin', 'wqar_hm_open']],
				['صفحات الأقسام',               ['wqar_hm_cap_new', 'wqar_hm_cap_day', 'wqar_hm_cap_pick', 'wqar_hm_sub_print', 'wqar_hm_btn_print', 'wqar_hm_grp_on', 'wqar_hm_grp_all', 'wqar_hm_grp_kids', 'wqar_hm_grp_youth', 'wqar_hm_grp_ease', 'wqar_hm_grp_age', 'wqar_hm_sub_visual', 'wqar_hm_btn_visual', 'wqar_hm_sub_article', 'wqar_hm_btn_article', 'wqar_hm_read_on', 'wqar_hm_read', 'wqar_hm_date_on', 'wqar_hm_sub_audio', 'wqar_hm_btn_audio']],
			]],
			'wqar_home_new' => ['التطبيقات والألعاب، والشكل السابق', 'نصوص القسمين وصفحتيهما، ثم خيارات الشكل السابق (تعمل عند إيقاف «الرئيسية الحديثة»). الواجهة والهيدر والفوتر، ثم القسمان وعناوينهما. التطبيقات والألعاب نفسها تُضاف من قسميهما في اللوحة.', [
				['الشكل السابق والألوان',       ['wqar_nh_hero', 'wqar_nh_mark', 'wqar_nh_pf_bar', 'wqar_nh_store_hide', 'wqar_nh_colors']],
				['التطبيقات',                   ['wqar_nh_apps_show', 'wqar_nh_apps_title', 'wqar_nh_apps_all', 'wqar_nh_apps_sub', 'wqar_nh_apps_btn', 'wqar_nh_apps_badge', 'wqar_nh_apps_head', 'wqar_nh_apps_bg', 'wqar_nh_apps_bg2']],
				['ألعاب الصغار',                ['wqar_nh_games_show', 'wqar_nh_games_title', 'wqar_nh_games_all', 'wqar_nh_games_sub', 'wqar_nh_games_badge', 'wqar_nh_games_btn', 'wqar_nh_games_tab', 'wqar_nh_games_head', 'wqar_nh_games_exit']],
				['القائمة العلوية (أسماؤها للشكل السابق)', ['wqar_nh_nav', 'wqar_nh_nav_rel', 'wqar_nh_nav_vis', 'wqar_nh_nav_apps', 'wqar_nh_nav_games', 'wqar_nh_nav_rewaq', 'wqar_nh_nav_radio', 'wqar_nh_nav_kids']],
			]],
			'wqar_home_order' => ['ترتيب الأقسام والمسافات', 'ترتيب أقسام الصفحة، وخط عناوين الأقسام (يشمل صفحة الأرشيف)، والمسافة بينها.', [
				['ترتيب الأقسام',               ['wqar_home_slot1', 'wqar_home_slot2', 'wqar_home_slot3', 'wqar_home_slot4', 'wqar_home_slot5', 'wqar_home_slot6']],
				['عناوين الأقسام',              $fp('section_title')],
				['المسافة بين الأقسام',         ['wqar_home_sec_padding']],
			]],
			'wqar_home_bar' => ['شريط الإعلان العلوي', '', [
				['الشريط',                      ['wqar_home_bar_show', 'wqar_home_bar_scope', 'wqar_home_bar_bg']],
				['نص الإعلان',                  ['wqar_home_bar_text', 'wqar_home_bar_c']],
				['رابط الإعلان',                ['wqar_home_bar_link_text', 'wqar_home_bar_url']],
			]],
			'wqar_hero' => ['الواجهة العلوية: النصوص والأزرار', 'كل نص في الواجهة وتحته لونه وخطه وحجمه. شكل الواجهة وخلفيتها وشعارها في القسم التالي.', [
				['العنوان',                     array_merge(['wqar_hero_title', 'wqar_hero_title_size', 'wqar_hero_text_c'], $fp('hero_title'))],
				['العنوان الفرعي',              ['wqar_hero_subtitle', 'wqar_home_hero_subt_c', 'wqar_home_hero_subt_size', 'wqar_home_hero_subt_mt', 'wqar_home_hero_subt_mb']],
				['الوصف تحت العنوان',           array_merge(['wqar_hero_text', 'wqar_hero_sub_c'], $fp('hero_text'))],
				['الزر الأول',                  ['wqar_hero_b1_show', 'wqar_hero_b1_text', 'wqar_hero_b1_url', 'wqar_hero_b1_icon', 'wqar_home_hero_b1_bg', 'wqar_home_hero_b1_c', 'wqar_home_hero_b1_hbg']],
				['الزر الثاني',                 ['wqar_hero_b2_show', 'wqar_hero_b2_text', 'wqar_hero_b2_url', 'wqar_hero_b2_icon', 'wqar_home_hero_b2_bg', 'wqar_home_hero_b2_c', 'wqar_home_hero_b2_bd']],
				['بطاقة أحدث إصدار',            ['wqar_hero_card_show', 'wqar_hero_badge', 'wqar_home_hero_card_excerpt', 'wqar_home_hero_dl_text', 'wqar_home_hero_details_text', 'wqar_home_hero_card_bg']],
			]],
			'wqar_hero_style' => ['الواجهة العلوية: الشكل والخلفية', 'التخطيط والأبعاد، ثم الخلفية، ثم الشعار، ثم شكل الزرين.', [
				['الشكل والأبعاد',              ['wqar_hero_show', 'wqar_hero_layout', 'wqar_home_hero_size_mode', 'wqar_home_hero_width', 'wqar_home_hero_radius', 'wqar_home_hero_gap', 'wqar_home_hero_min_height', 'wqar_home_hero_min_vh', 'wqar_home_hero_min_height_m', 'wqar_home_hero_valign', 'wqar_hero_pt', 'wqar_hero_pb']],
				['الخلفية',                     ['wqar_hero_bg', 'wqar_hero_bg2', 'wqar_hero_bg_angle', 'wqar_hero_image', 'wqar_hero_overlay']],
				['الشعار',                      ['wqar_hero_logo', 'wqar_hero_logo_h', 'wqar_hero_logo_pos', 'wqar_hero_logo_fallback', 'wqar_hero_logo_anim']],
				['شكل الزرين وأبعادهما',        ['wqar_hero_btn_style', 'wqar_hero_btn_w', 'wqar_hero_btn_h']],
			]],
			'wqar_home_rel' => ['قسم الإصدارات', '', [
				['عنوان القسم',                 ['wqar_home_rel_title', 'wqar_home_rel_title_align']],
				['العنوان الفرعي فوق البطاقات', array_merge(['wqar_home_rel_sub_title', 'wqar_home_rel_sub_c', 'wqar_home_rel_sub_bar', 'wqar_home_rel_sub_bar_w', 'wqar_home_rel_sub_align'], $fp('section_sub'))],
				['شبكة البطاقات',               ['wqar_home_rel_order', 'wqar_home_rel_cols', 'wqar_home_rel_rows', 'wqar_home_rel_cols_m', 'wqar_home_rel_swipe', 'wqar_home_rel_gap']],
				['زر «كل المطبوعات»',           ['wqar_home_rel_all_show', 'wqar_home_rel_all_text', 'wqar_home_rel_all_url']],
				['رسالة عدم وجود إصدارات',      ['wqar_home_rel_empty_text']],
				['خلفية القسم',                 ['wqar_c_releases_bg']],
			]],
			'wqar_home_vis' => ['صف المرئيات', 'يظهر بعد قسم الإصدارات. مفتاح Google Drive لجلب مدة الفيديو من «المظهر ← إعدادات وقار».', [
				['الصف',                        ['wqar_home_vis_show', 'wqar_home_vis_count']],
				['عنوان الصف',                  ['wqar_home_vis_title']],
				['زر «كل المرئيات»',            ['wqar_home_vis_all_show', 'wqar_home_vis_all_text']],
			]],
			'wqar_platforms' => ['المنصات', 'المنصات الأساسية (روابطها من «وقار: عام ← الروابط»). رقم «الترتيب» (الأصغر أولًا) يحدد موضع كل منصة بين الكل، بما فيها الإضافية.', $platforms],
			'wqar_platforms_extra' => ['المنصات: منصات إضافية', 'تظهر بنفس شكل المنصات الأساسية. املأ الاسم والرابط معًا؛ ولحذف منصة امسح أحدهما.', $extra],
			'wqar_pf_cards' => ['المنصات: شكل البطاقات', 'كل عنصر في بطاقة المنصة وتحته لونه وحجمه وسماكته.', [
				['شبكة البطاقات',               ['wqar_pfc_cols', 'wqar_pfc_gap']],
				['البطاقة',                     ['wqar_pf_style', 'wqar_pfc_bg', 'wqar_pfc_radius', 'wqar_pfc_padding', 'wqar_pfc_align', 'wqar_pfc_shadow', 'wqar_pfc_hover']],
				['الشريط الملوّن',              ['wqar_pfc_accent', 'wqar_pfc_accent_w', 'wqar_pfc_accent_c']],
				['الشعار',                      ['wqar_pfc_show_logo', 'wqar_pf_pos', 'wqar_pf_logo_h', 'wqar_pfc_logo_shape']],
				['عنوان المنصة',                ['wqar_pfc_title', 'wqar_pfc_title_size', 'wqar_pfc_title_weight', 'wqar_fp_platform_title_font']],
				['وصف المنصة',                  ['wqar_pfc_show_desc', 'wqar_pfc_text', 'wqar_pfc_text_size', 'wqar_pfc_text_weight', 'wqar_fp_platform_text_font']],
				['زر المنصة',                   ['wqar_pfc_show_btn', 'wqar_pfc_btn_style', 'wqar_pfc_btn_size', 'wqar_pfc_btn_font', 'wqar_pfc_btn_radius', 'wqar_pfc_btn_border_w', 'wqar_pfc_btn_width', 'wqar_pfc_btn_align', 'wqar_pfc_btn_bg', 'wqar_pfc_btn_c', 'wqar_pfc_btn_hover_bg', 'wqar_pfc_btn_hover_c']],
			]],
			'wqar_home_follow' => ['قسم المتابعة', '', [
				['القسم',                       ['wqar_follow_show', 'wqar_c_follow_bg']],
				['النصوص',                      ['wqar_follow_title', 'wqar_home_follow_text']],
				['حسابات التواصل',              ['wqar_social_follow_style']],
			]],
			'wqar_home_custom' => ['القسم المخصص', '', [
				['القسم',                       ['wqar_home_cus_align', 'wqar_home_cus_bg']],
				['العنوان والنص',               ['wqar_home_cus_title', 'wqar_home_cus_text', 'wqar_home_cus_c']],
				['الزر',                        ['wqar_home_cus_btn_text', 'wqar_home_cus_btn_url']],
			]],
		]],

		/* ================= 4) صفحات الموقع ================= */
		'wqar_pages_panel' => ['وقار: صفحات الموقع', 33, 'صفحة الإصدارات، وبطاقة الإصدار، وصفحة المقالة، وصفحات عرض الكتاب والفيديو. لمعاينة صفحة افتحها في المعاينة.', [
			'wqar_arc_show' => ['صفحة الإصدارات (الأرشيف)', 'صفحة قائمة الإصدارات والتصنيفات والبحث. شكل البطاقة نفسها في «بطاقة الإصدار».', [
				['عنوان الصفحة',                ['wqar_arc_show_title', 'wqar_arc_title_text', 'wqar_arc_c_title']],
				['التبويبات',                   ['wqar_rt_show_tabs', 'wqar_rt_show_sub', 'wqar_rt_show_all_tab', 'wqar_rt_tab_all', 'wqar_rt_tab_print', 'wqar_rt_tab_article', 'wqar_rt_tab_visual', 'wqar_rt_tab_audio']],
				['اللوحة المميزة في تبويب «الكل»', ['wqar_rt_showcase', 'wqar_rt_hero_title', 'wqar_rt_hero_sub', 'wqar_rt_hero_badge', 'wqar_rt_latest_cta', 'wqar_rt_box_print', 'wqar_rt_box_video', 'wqar_rt_box_article']],
				['صفوف المرئيات والصوتيات',     ['wqar_rt_media_rows', 'wqar_rt_media_count', 'wqar_rt_row_all']],
				['تبويب المقالات',              ['wqar_rt_articles_all', 'wqar_rt_article_list', 'wqar_rt_article_img']],
				['الترتيب والعدد',              ['wqar_arc_order', 'wqar_arc_per_page']],
				['شبكة البطاقات',               ['wqar_arc_cols', 'wqar_arc_cols_mobile', 'wqar_arc_gap']],
				['ترقيم الصفحات',               ['wqar_arc_show_pagination', 'wqar_arc_prev_text', 'wqar_arc_next_text', 'wqar_arc_c_page_on']],
				['رسالة عدم وجود نتائج',        ['wqar_arc_empty_text']],
				['الخلفية والمسافات',           ['wqar_arc_c_bg', 'wqar_arc_sec_padding']],
			]],
			'wqar_card_show' => ['بطاقة الإصدار', 'تنطبق على الصفحة الرئيسية والأرشيف وقسم «إصدارات أخرى».', [
				['البطاقة',                     ['wqar_card_layout', 'wqar_card_c_bg', 'wqar_card_c_border', 'wqar_card_border_w', 'wqar_card_radius', 'wqar_card_pad', 'wqar_card_shadow', 'wqar_card_effect', 'wqar_card_cover_fx', 'wqar_card_align']],
				['الغلاف',                      ['wqar_card_show_cover', 'wqar_card_cover_ratio', 'wqar_card_article_ratio', 'wqar_card_cover_fit', 'wqar_card_cover_w', 'wqar_card_c_cover_bg']],
				['العنوان',                     array_merge(['wqar_card_show_title', 'wqar_card_title_lines', 'wqar_card_c_title', 'wqar_card_c_title_hover'], $fp('card_title'))],
				['الملخص',                      array_merge(['wqar_card_show_excerpt', 'wqar_card_excerpt_lines', 'wqar_card_c_text'], $fp('card_text'))],
				['التاريخ وعدد الصفحات',        ['wqar_card_show_date', 'wqar_card_show_pages', 'wqar_card_pages_badge', 'wqar_card_pages_label', 'wqar_card_c_meta']],
				['الفئة العمرية والتصنيف',      ['wqar_card_show_age', 'wqar_card_age_icon', 'wqar_card_age_label', 'wqar_card_show_cat']],
				['زر التحميل ورابط التفاصيل',   ['wqar_card_show_download', 'wqar_card_download_text', 'wqar_card_dl_style', 'wqar_card_show_details', 'wqar_card_details_text', 'wqar_card_c_link']],
			]],
			'wqar_new_badge' => ['شارة «جديد»', 'تظهر وحدها على المضاف حديثًا وتختفي بعد مدتها. لكل قسم مفتاحه ومدته، والنص واللونان للجميع.', [
				[null,                          ['wqar_new_books_show', 'wqar_new_books_days', 'wqar_new_visual_show', 'wqar_new_visual_days', 'wqar_new_audio_show', 'wqar_new_audio_days', 'wqar_new_articles_show', 'wqar_new_articles_days', 'wqar_new_games_show', 'wqar_new_games_days', 'wqar_new_apps_show', 'wqar_new_apps_days']],
				['نص الشارة ولونها',            ['wqar_card_new_text', 'wqar_card_c_badge_bg', 'wqar_card_c_badge_c']],
			]],
			'wqar_single_show' => ['صفحة المقالة', 'صفحة الإصدار أو المقالة الواحدة. قسم «إصدارات أخرى» أسفلها في القسم التالي.', [
				['القسم العلوي',                ['wqar_single_c_page_bg', 'wqar_single_c_top_bg', 'wqar_single_top_padding', 'wqar_single_top_gap', 'wqar_single_text_align']],
				['الغلاف',                      ['wqar_single_show_cover', 'wqar_single_cover_pos', 'wqar_single_article_thumb', 'wqar_single_cover_width', 'wqar_single_cover_radius', 'wqar_single_pages_badge']],
				['العنوان والملخص',             array_merge(['wqar_single_c_title'], $fp('article_title'), ['wqar_single_show_excerpt', 'wqar_single_c_lead'])],
				['المعلومات (التاريخ والمشاهدات والمؤلف)', ['wqar_single_show_date', 'wqar_single_show_views', 'wqar_single_show_author', 'wqar_single_show_pages', 'wqar_single_c_meta', 'wqar_single_c_art_meta', 'wqar_single_c_art_icon']],
				['الفئة العمرية',               ['wqar_single_show_age', 'wqar_single_age_icon', 'wqar_single_age_label']],
				['الأزرار',                     ['wqar_single_show_download', 'wqar_single_download_text', 'wqar_single_show_read', 'wqar_single_read_text']],
				['جملة المتابعة على تليجرام',   ['wqar_single_show_note', 'wqar_single_note_text', 'wqar_single_note_link_text', 'wqar_single_c_note']],
				['قارئ PDF',                    ['wqar_single_show_reader', 'wqar_single_reader_height', 'wqar_single_c_reader']],
				['نص المقالة',                  array_merge(['wqar_single_show_content', 'wqar_single_content_width', 'wqar_single_c_text'], $fp('article_text'))],
			]],
			'wqar_single_rel' => ['صفحة المقالة: إصدارات أخرى', 'القسم أسفل صفحة المقالة.', [
				['المحتوى',                     ['wqar_single_show_related', 'wqar_single_related_title', 'wqar_single_related_title_book', 'wqar_single_related_count']],
				['الشكل والشبكة',               ['wqar_single_rel_title_size', 'wqar_single_rel_style', 'wqar_single_rel_cols', 'wqar_single_rel_ratio', 'wqar_single_rel_min', 'wqar_single_rel_gap', 'wqar_single_rel_pad', 'wqar_single_c_rel_bg']],
				['البطاقة',                     ['wqar_single_rel_item_w', 'wqar_single_rel_item_title', 'wqar_single_rel_item_radius', 'wqar_single_rel_item_shadow', 'wqar_single_c_rel_item_bg', 'wqar_single_c_rel_item_border']],
			]],
			'wqar_vc_book' => ['صفحة الكتاب والكراسة والأوراق', '', [
				['خلفية الصفحة',                ['wqar_vc_book_page_bg']],
				['العنوان',                     array_merge(['wqar_vc_book_title', 'wqar_vc_book_title_size'], $fp('book_title'))],
				['النص والتفاصيل',              array_merge(['wqar_vc_book_text', 'wqar_vc_book_muted'], $fp('book_text'))],
				['بطاقات الأقسام',              array_merge(['wqar_vc_book_card_bg', 'wqar_vc_book_card_border', 'wqar_vc_book_head_bg'], $fp('book_card_title'))],
				['لون التمييز',                 ['wqar_vc_book_accent']],
			]],
			'wqar_vc_video' => ['صفحة الفيديو والصوتي', '', [
				['الصفحة والمشغّل',             ['wqar_vc_video_page_bg', 'wqar_vc_video_player_bg']],
				['العنوان والمعلومات',          ['wqar_vc_video_title', 'wqar_vc_video_muted']],
				['الأزرار',                     ['wqar_vc_video_btn_bg', 'wqar_vc_video_btn_text', 'wqar_vc_video_like']],
				['الوصف والمقاطع المقترحة',     ['wqar_vc_video_desc_bg', 'wqar_vc_video_panel_bg', 'wqar_vc_video_panel_head']],
				['لون التمييز',                 ['wqar_vc_video_accent']],
			]],
		]],

		/* ================= 5) وسائل التواصل ================= */
		'wqar_social_panel' => ['وقار: وسائل التواصل', 34, 'روابط الحسابات الأساسية من «وقار: عام ← الروابط».', [
			'wqar_social' => ['شكل الأيقونات وأماكنها', '', [
				['الأيقونة',                    ['wqar_social_shape', 'wqar_social_size', 'wqar_sc_color_mode', 'wqar_social_color', 'wqar_social_bg', 'wqar_social_hover', 'wqar_sc_box', 'wqar_sc_radius']],
				['الإطار والمسافات',            ['wqar_sc_border_w', 'wqar_sc_border_c', 'wqar_sc_gap']],
				['المرور والسلوك',              ['wqar_sc_hover', 'wqar_sc_hover_c', 'wqar_sc_title']],
				['في الهيدر',                   ['wqar_social_header', 'wqar_sc_header_style', 'wqar_sc_header_shape', 'wqar_sc_header_size']],
				['في الفوتر',                   ['wqar_social_footer_style', 'wqar_sc_footer_shape', 'wqar_sc_footer_size', 'wqar_sc_footer_align']],
				['في قسم المتابعة',             ['wqar_sc_follow_shape', 'wqar_sc_follow_size', 'wqar_sc_follow_align']],
			]],
			'wqar_social_accounts' => ['الحسابات', 'كل حساب وتحته إظهاره وترتيبه واسمه وأيقونته وألوانه.', $accounts],
			'wqar_social_custom'   => ['حسابات إضافية', '', $custom_acc],
		]],
	];
}

/* خيارات لا تظهر في اللوحة: تُدار من «المظهر ← إعدادات وقار» */
function wqar_customizer_hidden() {
	return ['wqar_drive_api_key'];
}

/* نصوص خيارات تشير إلى أماكن قديمة */
function wqar_customizer_desc_fixes() {
	return [
		'wqar_hero_logo' => 'يظهر في الواجهة العلوية فقط ولا يغيّر شعار الهيدر. يُفضَّل PNG شفاف أو SVG. إن تركته فارغًا يُستخدم شعار الموقع (يمكن إيقاف ذلك من «الواجهة العلوية: الشكل والخلفية ← الشعار»).',
	];
}

add_action('customize_register', function ($wp) {
	if (!class_exists('Wqar_Heading_Control')) {
		class Wqar_Heading_Control extends WP_Customize_Control {
			public $type = 'wqar_heading';
			protected function render_content() {
				echo '<h3 style="margin:22px 0 4px;padding:8px 0 6px;border-bottom:2px solid #c3c4c7;font-size:14px;">' . esc_html($this->label) . '</h3>';
			}
		}
	}

	$layout = wqar_customizer_layout();
	$is_ours = function ($id) { return strpos((string) $id, 'wqar') === 0; };

	/* 1) العناوين الفرعية القديمة التي سجّلتها ملفات الإعدادات تُحذف؛ العناوين تأتي من الخريطة فقط */
	foreach ($wp->controls() as $c) {
		if ($c instanceof Wqar_Heading_Control || $c->type === 'wqar_heading') $wp->remove_control($c->id);
	}
	foreach (wqar_customizer_hidden() as $id) $wp->remove_control($id);

	/* 2) اللوحات والأقسام والخيارات بالترتيب المكتوب */
	$keep_panels = [];
	$keep_secs   = [];
	$placed      = [];
	foreach ($layout as $pid => $pdef) {
		list($ptitle, $pprio, $pdesc, $sections) = $pdef;
		if ($p = $wp->get_panel($pid)) { $p->title = $ptitle; $p->priority = $pprio; $p->description = $pdesc; }
		else $wp->add_panel($pid, ['title' => $ptitle, 'priority' => $pprio, 'description' => $pdesc]);
		$keep_panels[$pid] = true;

		$sprio = 10;
		foreach ($sections as $sid => $sdef) {
			list($stitle, $sdesc, $groups) = $sdef;
			if ($s = $wp->get_section($sid)) { $s->title = $stitle; $s->panel = $pid; $s->priority = $sprio; $s->description = $sdesc; }
			else $wp->add_section($sid, ['title' => $stitle, 'panel' => $pid, 'priority' => $sprio, 'description' => $sdesc]);
			$keep_secs[$sid] = true;
			$sprio += 10;

			$prio = 1;
			$gi   = 0;
			foreach ($groups as $g) {
				list($label, $ids) = $g;
				$have = [];
				foreach ($ids as $id) if (!isset($placed[$id]) && $wp->get_control($id)) $have[] = $id;
				if (!$have) continue;
				if ($label !== null) {
					$wp->add_control(new Wqar_Heading_Control($wp, 'wqar_h_' . $sid . '_' . (++$gi), ['section' => $sid, 'label' => $label, 'priority' => $prio++, 'settings' => []]));
				}
				foreach ($have as $id) {
					$c = $wp->get_control($id);
					$c->section  = $sid;
					$c->priority = $prio++;
					$placed[$id] = $sid;
				}
			}
		}
	}

	/* 3) أي خيار للقالب لم تذكره الخريطة: يوضع تحت «خيارات أخرى» في قسم «الأساسيات» حتى لا يختفي */
	$left = [];
	foreach ($wp->controls() as $c) {
		if (isset($placed[$c->id]) || $c instanceof Wqar_Heading_Control || !$is_ours($c->section)) continue;
		$left[] = $c;
	}
	if ($left) {
		$wp->add_control(new Wqar_Heading_Control($wp, 'wqar_h_left', ['section' => 'wqar', 'label' => 'خيارات أخرى', 'priority' => 900, 'settings' => []]));
		$n = 901;
		foreach ($left as $c) {
			if (defined('WP_DEBUG') && WP_DEBUG) error_log('[wqar] Customizer control not in layout map: ' . $c->id . ' (section ' . $c->section . ')');
			$c->section  = 'wqar';
			$c->priority = $n++;
		}
	}

	/* 4) أقسام القالب ولوحاته التي لم تعد مستعملة تُحذف (أقسام ووردبريس نفسها لا تُمس) */
	foreach (array_keys($wp->sections()) as $sid) {
		if ($is_ours($sid) && !isset($keep_secs[$sid])) $wp->remove_section($sid);
	}
	foreach (array_keys($wp->panels()) as $pid) {
		if ($is_ours($pid) && !isset($keep_panels[$pid])) $wp->remove_panel($pid);
	}

	foreach (wqar_customizer_desc_fixes() as $id => $desc) {
		if ($c = $wp->get_control($id)) $c->description = $desc;
	}
}, 1000);

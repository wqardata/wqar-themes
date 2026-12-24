<?php
if (!defined('ABSPATH')) exit;

/* ===== التحكم الكامل في الصفحة الرئيسية =====
   المظهر ← تخصيص ← «وقار: الصفحة الرئيسية». (الواجهة العلوية والمنصات والألوان والخطوط لها أقسامها الخاصة أيضًا.) (أماكن الخيارات في اللوحة: inc/customizer-layout.php) */

function wqar_home_defaults() {
	return [
		'slot1' => 'releases', 'slot2' => 'platforms', 'slot3' => 'follow', 'slot4' => 'none', 'slot5' => 'none', 'slot6' => 'none',
		'sec_padding'      => 0,
		'bar_show'         => false,
		'bar_scope'        => 'home',
		'bar_text'         => '',
		'bar_link_text'    => '',
		'bar_url'          => '',
		'hero_min_height'  => 0,
		'hero_size_mode'   => 'full',
		'hero_width'       => 0,
		'hero_radius'      => 24,
		'hero_gap'         => 16,
		'hero_min_vh'      => 0,
		'hero_min_height_m' => 0,
		'hero_valign'      => 'center',
		'hero_card_excerpt' => true,
		'hero_dl_text'     => 'حمّل مجانًا',
		'hero_details_text' => 'التفاصيل',
		'rel_title'        => 'إصداراتنا',
		'rel_title_align'  => 'start',
		'rel_sub_title'    => 'مطبوعات',
		'rel_count'        => 8,
		'rel_order'        => 'date_desc',
		'rel_cols'         => 0, /* 0 = تلقائي (4) */
		'rel_rows'         => 1,
		'rel_cols_m'       => 1,
		'rel_swipe'        => true,
		'rel_gap'          => 24,
		'rel_all_show'     => true,
		'rel_all_text'     => 'كل المطبوعات',
		'rel_all_url'      => '',
		'rel_empty_text'   => 'لا توجد إصدارات منشورة بعد.',
		'vis_show'         => true,
		'vis_title'        => 'مرئيات',
		'vis_count'        => 0, /* 0 = بعدد أعمدة الإصدارات (صف واحد) */
		'vis_all_show'     => true,
		'vis_all_text'     => 'كل المرئيات',
		'follow_text'      => '',
		'cus_title'        => '',
		'cus_text'         => '',
		'cus_btn_text'     => '',
		'cus_btn_url'      => '',
		'cus_align'        => 'center',
	];
}

function wqar_home_on($key) {
	$d = wqar_home_defaults();
	return (bool) get_theme_mod('wqar_home_' . $key, isset($d[$key]) ? $d[$key] : true);
}

function wqar_home_text($key) {
	$d = wqar_home_defaults();
	$v = get_theme_mod('wqar_home_' . $key, isset($d[$key]) ? $d[$key] : '');
	return is_string($v) ? $v : (string) $v;
}

function wqar_home_num($key) {
	$d = wqar_home_defaults();
	return (int) get_theme_mod('wqar_home_' . $key, isset($d[$key]) ? $d[$key] : 0);
}

function wqar_home_range($min, $max) {
	return function ($v) use ($min, $max) {
		return min($max, max($min, (int) $v));
	};
}

function wqar_home_section_choices() {
	return [
		'releases'  => 'الإصدارات',
		'platforms' => 'المنصات',
		'follow'    => 'المتابعة',
		'custom'    => 'القسم المخصص (نص وزر)',
		'apps'      => 'التطبيقات',
		'games'     => 'ألعاب الصغار',
		'none'      => '— لا شيء —',
	];
}

/* الأقسام بعد الواجهة العلوية بالترتيب المختار، بدون تكرار */
function wqar_home_slots() {
	$ok  = array_keys(wqar_home_section_choices());
	$out = [];
	foreach ([1, 2, 3, 4, 5, 6] as $i) {
		$k = wqar_home_text('slot' . $i);
		if ($k === 'none' || !in_array($k, $ok, true) || in_array($k, $out, true)) continue;
		$out[] = $k;
	}
	return $out;
}

/* عدد أعمدة صف الإصدارات في الرئيسية (تلقائي = 4) */
function wqar_home_cols() {
	$c = (int) wqar_home_num('rel_cols');
	return $c > 0 ? $c : 4;
}

/* عدد الصفوف (1 إلى 6). عدد البطاقات = الأعمدة × الصفوف */
function wqar_home_rows() {
	return min(6, max(1, (int) wqar_home_num('rel_rows')));
}

/* أعمدة الجوال: 1 أو 2 */
function wqar_home_cols_m() {
	return (int) wqar_home_num('rel_cols_m') === 2 ? 2 : 1;
}

/* رابط صفحة «المقالات» الافتراضية (صفحة المقالات المعيّنة في الإعدادات > القراءة) */
function wqar_posts_page_url() {
	$id = (int) get_option('page_for_posts');
	if ($id && get_post_status($id) === 'publish') return get_permalink($id);
	$books = get_post_type_archive_link('wqar_book');
	return $books ? $books : home_url('/');
}

function wqar_home_query_args($extra = []) {
	$all = wqar_arc_orders();
	$k   = wqar_home_text('rel_order');
	if (!isset($all[$k])) $k = 'date_desc';
	return array_merge([
		'posts_per_page' => wqar_home_cols() * wqar_home_rows(),
		'orderby'        => $all[$k][1],
		'order'          => $all[$k][2],
	], $extra);
}

/* شريط الإعلان أعلى الموقع */
function wqar_announcement_bar() {
	if (!wqar_home_on('bar_show')) return;
	if (wqar_home_text('bar_scope') !== 'all' && !is_front_page()) return;
	$text = wqar_home_text('bar_text');
	if ($text === '') return;
	$url  = wqar_home_text('bar_url');
	$ltxt = wqar_home_text('bar_link_text');
	echo '<div class="announce"><span>' . esc_html($text) . '</span>';
	if ($url && $ltxt !== '') {
		echo ' <a href="' . esc_url($url) . '">' . esc_html($ltxt) . '</a>';
	}
	echo '</div>' . "\n";
}

add_action('customize_register', function ($wp) {
	$defs = wqar_home_defaults();

	$wp->add_panel('wqar_home_panel', [
		'title'       => 'وقار: الصفحة الرئيسية',
		'priority'    => 25,
		'description' => 'كل إعدادات الصفحة الرئيسية في مكان واحد، مرتبة بحسب ظهورها: ترتيب الأقسام، شريط الإعلان، الواجهة العلوية، الإصدارات، المنصات، المتابعة، والقسم المخصص.',
	]);

	/* 1) ترتيب الأقسام */
	$wp->add_section('wqar_home_order', ['title' => 'ترتيب الأقسام والمسافات', 'panel' => 'wqar_home_panel', 'priority' => 10, 'description' => 'اختر القسم الذي يظهر في كل خانة بعد الواجهة العلوية. اختر «لا شيء» لإخفاء خانة، ولا يتكرر القسم إن اخترته مرتين. التطبيقات والألعاب إن لم تضعهما في خانة تظهران بعد الإصدارات والمنصات، وإخفاؤهما من «الشكل الجديد والتطبيقات والألعاب».']);
	$choices = wqar_home_section_choices();
	foreach ([1, 2, 3, 4, 5, 6] as $i) {
		$k = 'slot' . $i;
		$wp->add_setting('wqar_home_' . $k, ['default' => $defs[$k], 'sanitize_callback' => function ($v) { return isset(wqar_home_section_choices()[$v]) ? $v : 'none'; }]);
		$wp->add_control('wqar_home_' . $k, ['section' => 'wqar_home_order', 'type' => 'select', 'label' => 'القسم رقم ' . $i, 'choices' => $choices]);
	}
	$wp->add_setting('wqar_home_sec_padding', ['default' => 0, 'sanitize_callback' => wqar_home_range(0, 200)]);
	$wp->add_control('wqar_home_sec_padding', ['section' => 'wqar_home_order', 'type' => 'number', 'label' => 'المسافة فوق كل قسم وتحته بالبكسل (0 = الافتراضي)', 'input_attrs' => ['min' => 0, 'max' => 200]]);

	/* 2) شريط الإعلان */
	$wp->add_section('wqar_home_bar', ['title' => 'شريط الإعلان العلوي', 'panel' => 'wqar_home_panel', 'priority' => 20]);
	$wp->add_setting('wqar_home_bar_show', ['default' => false, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_home_bar_show', ['section' => 'wqar_home_bar', 'type' => 'checkbox', 'label' => 'إظهار شريط الإعلان']);
	$wp->add_setting('wqar_home_bar_scope', ['default' => 'home', 'sanitize_callback' => function ($v) { return $v === 'all' ? 'all' : 'home'; }]);
	$wp->add_control('wqar_home_bar_scope', ['section' => 'wqar_home_bar', 'type' => 'select', 'label' => 'مكان الظهور', 'choices' => ['home' => 'الصفحة الرئيسية فقط', 'all' => 'كل صفحات الموقع']]);
	foreach (['bar_text' => 'نص الإعلان', 'bar_link_text' => 'نص الرابط (اختياري)'] as $k => $label) {
		$wp->add_setting('wqar_home_' . $k, ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control('wqar_home_' . $k, ['section' => 'wqar_home_bar', 'type' => 'text', 'label' => $label]);
	}
	$wp->add_setting('wqar_home_bar_url', ['default' => '', 'sanitize_callback' => 'esc_url_raw']);
	$wp->add_control('wqar_home_bar_url', ['section' => 'wqar_home_bar', 'type' => 'url', 'label' => 'رابط الإعلان']);
	foreach (['bar_bg' => 'لون خلفية الشريط', 'bar_c' => 'لون نص الشريط'] as $k => $label) {
		$wp->add_setting('wqar_home_' . $k, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_home_' . $k, ['section' => 'wqar_home_bar', 'label' => $label]));
	}

	/* 3) الواجهة العلوية: عناصر إضافية (تظهر داخل قسمي الواجهة في اللوحة) */
	$wp->add_setting('wqar_home_hero_size_mode', ['default' => 'full', 'sanitize_callback' => function ($v) { return $v === 'boxed' ? 'boxed' : 'full'; }]);
	$wp->add_control('wqar_home_hero_size_mode', ['section' => 'wqar_hero_size', 'priority' => 1, 'type' => 'select', 'label' => 'شكل الواجهة',
		'choices' => ['full' => 'ملء عرض الصفحة', 'boxed' => 'مستطيل داخل الصفحة (بزوايا دائرية)']]);
	$wp->add_setting('wqar_home_hero_width', ['default' => 0, 'sanitize_callback' => function ($v) { $v = (int) $v; return $v <= 0 ? 0 : min(2400, max(320, $v)); }]);
	$wp->add_control('wqar_home_hero_width', ['section' => 'wqar_hero_size', 'priority' => 2, 'type' => 'number', 'label' => 'العرض بالبكسل (0 = بعرض محتوى الموقع)',
		'description' => 'في «مستطيل داخل الصفحة» يحدد عرض المستطيل نفسه، وفي «ملء العرض» يحدد عرض النص والبطاقة داخله.',
		'input_attrs' => ['min' => 0, 'max' => 2400, 'step' => 20]]);
	$wp->add_setting('wqar_home_hero_radius', ['default' => 24, 'sanitize_callback' => wqar_home_range(0, 80)]);
	$wp->add_control('wqar_home_hero_radius', ['section' => 'wqar_hero_size', 'priority' => 3, 'type' => 'number', 'label' => 'استدارة الزوايا بالبكسل (للمستطيل فقط)', 'input_attrs' => ['min' => 0, 'max' => 80]]);
	$wp->add_setting('wqar_home_hero_gap', ['default' => 16, 'sanitize_callback' => wqar_home_range(0, 80)]);
	$wp->add_control('wqar_home_hero_gap', ['section' => 'wqar_hero_size', 'priority' => 4, 'type' => 'number', 'label' => 'المسافة بين الهيدر والمستطيل بالبكسل', 'input_attrs' => ['min' => 0, 'max' => 80]]);
	$wp->add_setting('wqar_home_hero_min_height', ['default' => 0, 'sanitize_callback' => wqar_home_range(0, 900)]);
	$wp->add_control('wqar_home_hero_min_height', ['section' => 'wqar_hero_size', 'priority' => 5, 'type' => 'number', 'label' => 'أقل ارتفاع بالبكسل (0 = تلقائي)', 'input_attrs' => ['min' => 0, 'max' => 900, 'step' => 10]]);
	$wp->add_setting('wqar_home_hero_min_vh', ['default' => 0, 'sanitize_callback' => wqar_home_range(0, 100)]);
	$wp->add_control('wqar_home_hero_min_vh', ['section' => 'wqar_hero_size', 'priority' => 6, 'type' => 'number', 'label' => 'أقل ارتفاع كنسبة من ارتفاع الشاشة % (0 = تعطيل)',
		'description' => 'مثال: 70 يجعل الواجهة 70% من ارتفاع الشاشة. إن حددت الاثنين يُؤخذ الأكبر.',
		'input_attrs' => ['min' => 0, 'max' => 100, 'step' => 5]]);
	$wp->add_setting('wqar_home_hero_min_height_m', ['default' => 0, 'sanitize_callback' => wqar_home_range(0, 900)]);
	$wp->add_control('wqar_home_hero_min_height_m', ['section' => 'wqar_hero_size', 'priority' => 7, 'type' => 'number', 'label' => 'أقل ارتفاع على الجوال بالبكسل (0 = تلقائي)', 'input_attrs' => ['min' => 0, 'max' => 900, 'step' => 10]]);
	$wp->add_setting('wqar_home_hero_valign', ['default' => 'center', 'sanitize_callback' => function ($v) { return in_array($v, ['top', 'bottom'], true) ? $v : 'center'; }]);
	$wp->add_control('wqar_home_hero_valign', ['section' => 'wqar_hero_size', 'priority' => 8, 'type' => 'select', 'label' => 'موضع المحتوى رأسيًا (عند زيادة الارتفاع)',
		'choices' => ['top' => 'أعلى', 'center' => 'وسط', 'bottom' => 'أسفل']]);
	$wp->add_setting('wqar_home_hero_card_excerpt', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_home_hero_card_excerpt', ['section' => 'wqar_hero', 'priority' => 32, 'type' => 'checkbox', 'label' => 'إظهار ملخص الإصدار في بطاقة أحدث إصدار']);
	$hero_texts = ['hero_dl_text' => ['نص زر التحميل في بطاقة أحدث إصدار', 33], 'hero_details_text' => ['نص زر التفاصيل في بطاقة أحدث إصدار', 34]];
	foreach ($hero_texts as $k => $ht) {
		$wp->add_setting('wqar_home_' . $k, ['default' => $defs[$k], 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control('wqar_home_' . $k, ['section' => 'wqar_hero', 'priority' => $ht[1], 'type' => 'text', 'label' => $ht[0]]);
	}

	/* 4) قسم الإصدارات */
	$wp->add_section('wqar_home_rel', ['title' => 'قسم الإصدارات', 'panel' => 'wqar_home_panel', 'priority' => 40]);
	$wp->add_setting('wqar_home_rel_title', ['default' => $defs['rel_title'], 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_home_rel_title', ['section' => 'wqar_home_rel', 'type' => 'text', 'label' => 'عنوان القسم (فارغ = بدون عنوان)']);
	$wp->add_setting('wqar_home_rel_title_align', ['default' => 'start', 'sanitize_callback' => function ($v) { return $v === 'center' ? 'center' : 'start'; }]);
	$wp->add_control('wqar_home_rel_title_align', ['section' => 'wqar_home_rel', 'type' => 'select', 'label' => 'محاذاة العنوان', 'choices' => ['start' => 'يمين', 'center' => 'وسط']]);
	$wp->add_setting('wqar_home_rel_sub_title', ['default' => $defs['rel_sub_title'], 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_home_rel_sub_title', ['section' => 'wqar_home_rel', 'type' => 'text', 'label' => 'العنوان الفرعي فوق بطاقات الإصدارات (فارغ = بدون عنوان فرعي)']);
	$wp->add_setting('wqar_home_rel_sub_bar', ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
	$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_home_rel_sub_bar', ['section' => 'wqar_home_rel', 'label' => 'لون الخط بجانب العنوانين الفرعيين (مطبوعات ومرئيات)']));
	$wp->add_setting('wqar_home_rel_sub_c', ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
	$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_home_rel_sub_c', ['section' => 'wqar_home_rel', 'label' => 'لون نص العناوين الفرعية', 'description' => 'فارغ = لون العناوين العام.']));
	$wp->add_setting('wqar_home_rel_sub_bar_w', ['default' => 4, 'sanitize_callback' => function ($v) { return min(16, max(0, (int) $v)); }]);
	$wp->add_control('wqar_home_rel_sub_bar_w', ['section' => 'wqar_home_rel', 'type' => 'number', 'label' => 'سماكة الخط بجانب العناوين الفرعية بالبكسل (0 = بدون خط)', 'input_attrs' => ['min' => 0, 'max' => 16]]);
	$wp->add_setting('wqar_home_rel_sub_align', ['default' => 'start', 'sanitize_callback' => function ($v) { return $v === 'center' ? 'center' : 'start'; }]);
	$wp->add_control('wqar_home_rel_sub_align', ['section' => 'wqar_home_rel', 'type' => 'select', 'label' => 'محاذاة العناوين الفرعية', 'choices' => ['start' => 'يمين', 'center' => 'وسط']]);
	$orders = [];
	foreach (wqar_arc_orders() as $k => $o) $orders[$k] = $o[0];
	$wp->add_setting('wqar_home_rel_order', ['default' => 'date_desc', 'sanitize_callback' => function ($v) { return isset(wqar_arc_orders()[$v]) ? $v : 'date_desc'; }]);
	$wp->add_control('wqar_home_rel_order', ['section' => 'wqar_home_rel', 'type' => 'select', 'label' => 'ترتيب الإصدارات', 'choices' => $orders]);
	$wp->add_setting('wqar_home_rel_cols', ['default' => 0, 'sanitize_callback' => wqar_home_range(0, 6)]);
	$wp->add_control('wqar_home_rel_cols', ['section' => 'wqar_home_rel', 'type' => 'select', 'label' => 'عدد الأعمدة: الإصدارات في الصف الواحد (على الحاسوب)', 'choices' => [0 => 'تلقائي (4)', 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6']]);
	$wp->add_setting('wqar_home_rel_rows', ['default' => 1, 'sanitize_callback' => wqar_home_range(1, 6)]);
	$wp->add_control('wqar_home_rel_rows', ['section' => 'wqar_home_rel', 'type' => 'select', 'label' => 'عدد الصفوف (عدد البطاقات = الأعمدة × الصفوف)', 'choices' => [1 => 'صف واحد', 2 => 'صفان', 3 => '3 صفوف', 4 => '4 صفوف', 5 => '5 صفوف', 6 => '6 صفوف']]);
	$wp->add_setting('wqar_home_rel_swipe', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_home_rel_swipe', ['section' => 'wqar_home_rel', 'type' => 'checkbox', 'label' => 'على التابلت والجوال: التنقل بين البطاقات بالسحب يمينًا ويسارًا (بدل إخفاء الزائد)']);
	$wp->add_setting('wqar_home_rel_cols_m', ['default' => 1, 'sanitize_callback' => function ($v) { return (int) $v === 2 ? 2 : 1; }]);
	$wp->add_control('wqar_home_rel_cols_m', ['section' => 'wqar_home_rel', 'type' => 'select', 'label' => 'عدد البطاقات الظاهرة معًا على الجوال', 'choices' => [1 => 'عمود واحد', 2 => 'عمودان']]);
	$wp->add_setting('wqar_home_rel_gap', ['default' => 24, 'sanitize_callback' => wqar_home_range(0, 80)]);
	$wp->add_control('wqar_home_rel_gap', ['section' => 'wqar_home_rel', 'type' => 'number', 'label' => 'المسافة بين البطاقات بالبكسل', 'input_attrs' => ['min' => 0, 'max' => 80]]);

	/* قسم المرئيات: صف من الإصدارات المرئية بعد بطاقات الإصدارات */
	$wp->add_section('wqar_home_vis', ['title' => 'صف المرئيات (بعد الإصدارات)', 'panel' => 'wqar_home_panel', 'priority' => 41, 'description' => 'يظهر تحت بطاقات الإصدارات مباشرة (يتبع قسم «الإصدارات» في ترتيب الأقسام). يستخدم نفس الأعمدة والمسافات والسحب على الجوال.']);
	$wp->add_setting('wqar_home_vis_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_home_vis_show', ['section' => 'wqar_home_vis', 'type' => 'checkbox', 'label' => 'إظهار صف المرئيات']);
	$wp->add_setting('wqar_home_vis_title', ['default' => $defs['vis_title'], 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_home_vis_title', ['section' => 'wqar_home_vis', 'type' => 'text', 'label' => 'عنوان الصف (فارغ = بدون عنوان)']);
	$wp->add_setting('wqar_home_vis_count', ['default' => 0, 'sanitize_callback' => wqar_home_range(0, 12)]);
	$wp->add_control('wqar_home_vis_count', ['section' => 'wqar_home_vis', 'type' => 'number', 'label' => 'عدد المرئيات (0 = بعدد أعمدة الإصدارات، أي صف واحد)', 'input_attrs' => ['min' => 0, 'max' => 12]]);
	$wp->add_setting('wqar_home_vis_all_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_home_vis_all_show', ['section' => 'wqar_home_vis', 'type' => 'checkbox', 'label' => 'إظهار زر «كل المرئيات»']);
	$wp->add_setting('wqar_home_vis_all_text', ['default' => $defs['vis_all_text'], 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_home_vis_all_text', ['section' => 'wqar_home_vis', 'type' => 'text', 'label' => 'نص زر عرض الكل']);
	$wp->add_setting('wqar_drive_api_key', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_drive_api_key', ['section' => 'wqar_home_vis', 'type' => 'text', 'label' => 'مفتاح Google Drive API (لجلب مدة الفيديو تلقائيًا)', 'description' => 'من Google Cloud Console: فعّل «Google Drive API» ثم أنشئ «API key». يلزم أن تكون مشاركة الفيديو «أي شخص لديه الرابط». إن لم تحدّد «مفتاح المتصفح» من المظهر ← وقار: مفتاح Drive فسيظهر هذا المفتاح في صفحات التشغيل، فقيّده بنطاق موقعك وبـ Drive API فقط.']);
	$wp->add_setting('wqar_home_rel_all_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_home_rel_all_show', ['section' => 'wqar_home_rel', 'type' => 'checkbox', 'label' => 'إظهار زر «كل المطبوعات»']);
	$wp->add_setting('wqar_home_rel_all_text', ['default' => $defs['rel_all_text'], 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_home_rel_all_text', ['section' => 'wqar_home_rel', 'type' => 'text', 'label' => 'نص الزر']);
	$wp->add_setting('wqar_home_rel_all_url', ['default' => '', 'sanitize_callback' => 'esc_url_raw']);
	$wp->add_control('wqar_home_rel_all_url', ['section' => 'wqar_home_rel', 'type' => 'url', 'label' => 'رابط الزر (فارغ = الرابط الافتراضي)']);
	$wp->add_setting('wqar_home_rel_empty_text', ['default' => $defs['rel_empty_text'], 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_home_rel_empty_text', ['section' => 'wqar_home_rel', 'type' => 'text', 'label' => 'رسالة عدم وجود إصدارات']);

	/* 5) قسم المتابعة: إضافة */
	$wp->add_section('wqar_home_follow', ['title' => 'قسم المتابعة', 'panel' => 'wqar_home_panel', 'priority' => 60, 'description' => 'روابط الحسابات من «وقار: عام ← الروابط».']);
	$wp->add_setting('wqar_home_follow_text', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_home_follow_text', ['section' => 'wqar_home_follow', 'priority' => 4, 'type' => 'text', 'label' => 'جملة تحت العنوان (اختياري)']);

	/* 6) القسم المخصص */
	$wp->add_section('wqar_home_custom', ['title' => 'القسم المخصص', 'panel' => 'wqar_home_panel', 'priority' => 70, 'description' => 'قسم حر (عنوان ونص وزر). لتظهره اختره في إحدى خانات «ترتيب الأقسام».']);
	foreach (['cus_title' => 'العنوان', 'cus_btn_text' => 'نص الزر'] as $k => $label) {
		$wp->add_setting('wqar_home_' . $k, ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
		$wp->add_control('wqar_home_' . $k, ['section' => 'wqar_home_custom', 'type' => 'text', 'label' => $label]);
	}
	$wp->add_setting('wqar_home_cus_text', ['default' => '', 'sanitize_callback' => 'wp_kses_post']);
	$wp->add_control('wqar_home_cus_text', ['section' => 'wqar_home_custom', 'type' => 'textarea', 'label' => 'النص']);
	$wp->add_setting('wqar_home_cus_btn_url', ['default' => '', 'sanitize_callback' => 'esc_url_raw']);
	$wp->add_control('wqar_home_cus_btn_url', ['section' => 'wqar_home_custom', 'type' => 'url', 'label' => 'رابط الزر']);
	$wp->add_setting('wqar_home_cus_align', ['default' => 'center', 'sanitize_callback' => function ($v) { return $v === 'start' ? 'start' : 'center'; }]);
	$wp->add_control('wqar_home_cus_align', ['section' => 'wqar_home_custom', 'type' => 'select', 'label' => 'المحاذاة', 'choices' => ['center' => 'وسط', 'start' => 'يمين']]);
	foreach (['cus_bg' => 'لون الخلفية', 'cus_c' => 'لون النص'] as $k => $label) {
		$wp->add_setting('wqar_home_' . $k, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_home_' . $k, ['section' => 'wqar_home_custom', 'label' => $label]));
	}

	/* ألوان إضافية للواجهة العلوية (لكل التخطيطات): العنوان الفرعي والأزرار وبطاقة أحدث إصدار. فارغ = اللون الافتراضي */
	foreach ([
		'hero_subt_c'  => 'لون العنوان الفرعي',
		'hero_b1_bg'   => 'الزر الأول: لون الخلفية',
		'hero_b1_c'    => 'الزر الأول: لون النص',
		'hero_b1_hbg'  => 'الزر الأول: لون الخلفية عند المرور',
		'hero_b2_bg'   => 'الزر الثاني: لون الخلفية',
		'hero_b2_c'    => 'الزر الثاني: لون النص',
		'hero_b2_bd'   => 'الزر الثاني: لون الإطار',
		'hero_card_bg' => 'بطاقة أحدث إصدار: لون الخلفية',
	] as $k => $label) {
		$wp->add_setting('wqar_home_' . $k, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_home_' . $k, ['section' => 'wqar_hero_style', 'label' => $label, 'priority' => 45]));
	}
});

add_action('wp_enqueue_scripts', function () {
	$col = function ($k) { return wqar_sanitize_color_opt(get_theme_mod('wqar_home_' . $k, '')); };
	$css = '';

	if (wqar_home_on('bar_show')) {
		$bar = '';
		if ($v = $col('bar_bg')) $bar .= 'background:' . $v . ';';
		if ($v = $col('bar_c'))  $bar .= 'color:' . $v . ';';
		if ($bar) $css .= '.announce{' . $bar . '}';
	}

	if (is_front_page()) {
		if (wqar_home_num('sec_padding') > 0) $css .= '.section--home{padding-block:' . wqar_home_num('sec_padding') . 'px;}';
		/* حجم مستطيل الواجهة العلوية */
		$hw = wqar_home_num('hero_width');
		$hh = wqar_home_num('hero_min_height');
		$hv = wqar_home_num('hero_min_vh');
		$hm = wqar_home_num('hero_min_height_m');
		$va = ['top' => 'flex-start', 'bottom' => 'flex-end'];
		$va = isset($va[wqar_home_text('hero_valign')]) ? $va[wqar_home_text('hero_valign')] : 'center';
		$hero = '';
		if (wqar_home_text('hero_size_mode') === 'boxed') {
			$bw = $hw > 0 ? 'min(' . $hw . 'px, 100% - 2rem)' : 'var(--wrap-w, min(1120px, 100% - 2rem))';
			$hero .= 'width:' . $bw . ';margin:' . wqar_home_num('hero_gap') . 'px auto 0;border-radius:' . wqar_home_num('hero_radius') . 'px;overflow:hidden;';
		} elseif ($hw > 0) {
			$css .= '.hero .hero__in{width:min(' . $hw . 'px, 100% - 2rem);}';
		}
		$mins = [];
		if ($hh > 0) $mins[] = $hh . 'px';
		if ($hv > 0) $mins[] = $hv . 'vh';
		if ($mins) {
			$hero .= 'min-height:' . (count($mins) > 1 ? 'max(' . implode(', ', $mins) . ')' : $mins[0]) . ';display:flex;align-items:' . $va . ';';
		}
		if ($hero) $css .= '.hero{' . $hero . '}';
		if ($mins || $hm > 0) {
			$css .= '@media (max-width:767px){.hero{min-height:' . ($hm > 0 ? $hm . 'px;display:flex;align-items:' . $va . ';' : '0;') . '}}';
		}

		$cols = wqar_home_cols();
		$grid = 'gap:' . wqar_home_num('rel_gap') . 'px;grid-template-columns:repeat(' . $cols . ',minmax(0,1fr));';
		$css .= '.section--home-releases .grid{' . $grid . '}';
		/* على الشاشات الأصغر: شريط أفقي يُسحب بالإصبع (يظهر جزء من البطاقة التالية للدلالة على السحب)،
		   أو، عند إيقافه، تقل الأعمدة وتُخفى البطاقات الزائدة ليبقى عدد الصفوف كما اخترت */
		$rows = wqar_home_rows();
		$mc   = min(wqar_home_cols_m(), $cols);
		$tc   = min(2, $cols);
		if (wqar_home_on('rel_swipe')) {
			$gp = (int) wqar_home_num('rel_gap');
			$sw = function ($n) use ($gp, $rows) {
				return '.section--home-releases .grid{display:grid;grid-template-columns:none;grid-template-rows:repeat(' . $rows . ',auto);grid-auto-flow:column;'
					. 'grid-auto-columns:calc((100% - ' . ($n * $gp) . 'px)/' . ($n === 1 ? '1.15' : '2.15') . ');'
					. 'overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain;scrollbar-width:none;padding-bottom:.4rem;}'
					. '.section--home-releases .grid::-webkit-scrollbar{display:none;}'
					. '.section--home-releases .grid>*{scroll-snap-align:start;min-width:0;}';
			};
			if ($cols > 1) {
				$css .= '@media (max-width:900px){' . $sw($tc) . '}';
				$css .= '@media (max-width:600px){' . $sw($mc) . '}';
			}
		} else {
			if ($cols > 2) $css .= '@media (max-width:900px){.section--home-releases .grid{grid-template-columns:repeat(2,minmax(0,1fr));}.section--home-releases .grid>*:nth-child(n+' . (2 * $rows + 1) . '){display:none;}}';
			if ($cols > 1) $css .= '@media (max-width:600px){.section--home-releases .grid{grid-template-columns:repeat(' . wqar_home_cols_m() . ',minmax(0,1fr));}.section--home-releases .grid>*:nth-child(n+' . (wqar_home_cols_m() * $rows + 1) . '){display:none;}}';
		}
		if ($v = $col('rel_sub_bar')) $css .= '.section__subtitle{border-inline-start-color:' . $v . ';}';
		if ($v = $col('rel_sub_c')) $css .= '.section__subtitle{color:' . $v . ';}';
		$sbw = min(16, max(0, (int) get_theme_mod('wqar_home_rel_sub_bar_w', 4)));
		if ($sbw !== 4) $css .= '.section__subtitle{border-inline-start-width:' . $sbw . 'px;' . ($sbw === 0 ? 'padding-inline-start:0;' : '') . '}';
		if (get_theme_mod('wqar_home_rel_sub_align', 'start') === 'center') $css .= '.section--home .section__sub{position:relative;justify-content:center;}.section--home .section__sub .section__all{position:absolute;inset-inline-end:0;top:50%;transform:translateY(-50%);}';
		/* صف المرئيات صف واحد: لا صفوف فارغة في وضع السحب */
		$css .= '@media (max-width:900px){.section--home-visuals .grid{grid-template-rows:auto;}}';
		if (wqar_home_text('rel_title_align') === 'center') $css .= '.section--home-releases .section__head{position:relative;justify-content:center;}.section--home-releases .section__title{text-align:center;}.section--home-releases .section__all{position:absolute;inset-inline-end:0;top:50%;transform:translateY(-50%);}';

		/* ألوان الواجهة العلوية الإضافية */
		if ($v = $col('hero_subt_c')) $css .= '.hero .hero__text p.hero__sub{color:' . $v . ';}';
		$b1 = ''; if ($v = $col('hero_b1_bg')) $b1 .= 'background:' . $v . ';'; if ($v = $col('hero_b1_c')) $b1 .= 'color:' . $v . ';';
		if ($b1) $css .= '.hero .hero__text .actions>.btn--gold{' . $b1 . '}';
		if ($v = $col('hero_b1_hbg')) $css .= '.hero .hero__text .actions>.btn--gold:hover{background:' . $v . ';}';
		$b2 = ''; if ($v = $col('hero_b2_bg')) $b2 .= 'background:' . $v . ';'; if ($v = $col('hero_b2_c')) $b2 .= 'color:' . $v . ';'; if ($v = $col('hero_b2_bd')) $b2 .= 'border-color:' . $v . ';';
		if ($b2) $css .= '.hero .hero__text .actions>.btn--light{' . $b2 . '}';
		if ($v = $col('hero_card_bg')) $css .= '.hero .feature{background:' . $v . ';}';

		$cus = 'text-align:' . (wqar_home_text('cus_align') === 'start' ? 'start' : 'center') . ';';
		if ($v = $col('cus_bg')) $cus .= 'background:' . $v . ';';
		if ($v = $col('cus_c'))  $cus .= 'color:' . $v . ';';
		$css .= '.section--home-custom{' . $cus . '}';
		if ($v = $col('cus_c')) $css .= '.section--home-custom .section__title{color:' . $v . ';}';
		if (wqar_home_text('cus_align') !== 'start') $css .= '.section--home-custom .custom-text{margin-inline:auto;}';
	}

	if ($css) wp_add_inline_style('wqar-style', $css);
}, 40);

<?php
if (!defined('ABSPATH')) exit;

/* ===== الأزرار العائمة: التواصل عبر بوت تليجرام + الصعود لأعلى الصفحة =====
   الاثنان في عمود واحد على الجهة نفسها: زر البوت فوق زر الصعود. إن غاب زر الصعود (قبل التمرير) ينزل زر البوت مكانه.
   
   دائرة أنيقة بسهم، تحيط بها حلقة تتعبأ مع التقدم في الصفحة. يظهر بعد التمرير قليلًا.
   الإعدادات: المظهر ← تخصيص ← «وقار: عام» ← «الأزرار العائمة». (أماكن الخيارات في اللوحة: inc/customizer-layout.php) */

function wqar_totop_on() { return (bool) get_theme_mod('wqar_totop_show', true); }

function wqar_tgbot_url() {
	$u = trim((string) get_theme_mod('wqar_tgbot_url', ''));
	if ($u === '') return '';
	if ($u[0] === '@') $u = 'https://t.me/' . ltrim($u, '@');
	elseif (preg_match('~^(t\.me|telegram\.me)/~i', $u)) $u = 'https://' . $u;
	return esc_url_raw($u);
}

add_action('wp_footer', function () {
	$tg  = get_theme_mod('wqar_tgbot_show', true) ? wqar_tgbot_url() : '';
	$top = wqar_totop_on();
	if ($tg === '' && !$top) return;
	$side = get_theme_mod('wqar_totop_side', 'end') === 'start' ? 'start' : 'end';
	echo '<div class="fab fab--' . esc_attr($side) . '">';
	if ($tg !== '') {
		$label = (string) get_theme_mod('wqar_tgbot_label', 'تواصل معنا عبر تليجرام');
		echo '<a class="fab-tg" href="' . esc_url($tg) . '" target="_blank" rel="noopener" aria-label="' . esc_attr($label) . '" data-track="telegram_bot" data-item="floating">'
			. '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.9 4.3 18.6 19.7c-.2 1-.9 1.3-1.7.8l-4.7-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.8 8.7-7.9c.4-.3-.1-.5-.6-.2L6.5 13.4l-4.7-1.5c-1-.3-1-1 .2-1.5L20.4 3.3c.9-.3 1.7.2 1.5 1z"/></svg>'
			. ($label !== '' ? '<span class="fab-tg__label">' . esc_html($label) . '</span>' : '') . '</a>';
	}
	if ($top) {
		echo '<button type="button" class="to-top" aria-label="' . esc_attr(get_theme_mod('wqar_totop_label', 'الصعود لأعلى الصفحة')) . '" hidden>'
			. '<svg class="to-top__ring" viewBox="0 0 48 48" aria-hidden="true"><circle class="to-top__track" cx="24" cy="24" r="21"/><circle class="to-top__bar" cx="24" cy="24" r="21"/></svg>'
			. '<svg class="to-top__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. '</button>';
	}
	echo '</div>';
}, 5);

add_action('wp_enqueue_scripts', function () {
	if (!wqar_totop_on() && wqar_tgbot_url() === '') return;
	$n   = function ($k, $d, $min, $max) { return min($max, max($min, (int) get_theme_mod('wqar_totop_' . $k, $d))); };
	$col = function ($k) { return wqar_sanitize_color_opt(get_theme_mod($k, '')); };
	$css = '.fab{';
	$css .= '--tt:' . $n('size', 48, 36, 80) . 'px;';
	$css .= 'bottom:' . $n('bottom', 24, 0, 200) . 'px;';
	$css .= (get_theme_mod('wqar_totop_side', 'end') === 'start' ? 'inset-inline-start:' : 'inset-inline-end:') . $n('side_gap', 20, 0, 200) . 'px;';
	foreach (['wqar_totop_bg' => '--tt-bg', 'wqar_totop_icon' => '--tt-icon', 'wqar_totop_ring' => '--tt-ring', 'wqar_totop_hover' => '--tt-hover', 'wqar_tgbot_bg' => '--tg-bg', 'wqar_tgbot_icon' => '--tg-icon', 'wqar_tgbot_hover' => '--tg-hover'] as $k => $var) {
		if ($v = $col($k)) $css .= $var . ':' . $v . ';';
	}
	$css .= '}';
	if (!get_theme_mod('wqar_totop_mobile', true)) $css .= '@media (max-width:600px){.to-top{display:none !important;}}';
	if (!get_theme_mod('wqar_tgbot_mobile', true)) $css .= '@media (max-width:600px){.fab-tg{display:none !important;}}';
	wp_add_inline_style('wqar-style', $css);
}, 47);

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_totop', ['title' => 'الأزرار العائمة (تليجرام والصعود لأعلى)', 'panel' => 'wqar_general_panel', 'priority' => 25,
		'description' => 'زران عائمان في عمود واحد: زر التواصل عبر بوت تليجرام (فوق)، وزر الصعود لأعلى الصفحة (تحته) وتحيط به حلقة تتعبأ بحسب التقدم في الصفحة.']);
	$h = function ($id, $label) use ($wp) {
		$wp->add_control(new Wqar_Heading_Control($wp, 'wqar_totop_h_' . $id, ['section' => 'wqar_totop', 'label' => $label, 'settings' => []]));
	};
	$num = function ($id, $def, $min, $max, $label) use ($wp) {
		$wp->add_setting('wqar_totop_' . $id, ['default' => $def, 'sanitize_callback' => function ($v) use ($min, $max, $def) { return $v === '' ? $def : min($max, max($min, (int) $v)); }]);
		$wp->add_control('wqar_totop_' . $id, ['section' => 'wqar_totop', 'type' => 'number', 'label' => $label, 'input_attrs' => ['min' => $min, 'max' => $max]]);
	};
	$color = function ($id, $label) use ($wp) {
		$wp->add_setting('wqar_totop_' . $id, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_totop_' . $id, ['section' => 'wqar_totop', 'label' => $label]));
	};
	if (!class_exists('Wqar_Heading_Control')) {
		class Wqar_Heading_Control extends WP_Customize_Control {
			public $type = 'wqar_heading';
			protected function render_content() { echo '<h3 style="margin:22px 0 4px;padding:8px 0 6px;border-bottom:2px solid #c3c4c7;font-size:14px;">' . esc_html($this->label) . '</h3>'; }
		}
	}
	$h(0, 'زر التواصل عبر بوت تليجرام');
	$wp->add_setting('wqar_tgbot_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_tgbot_show', ['section' => 'wqar_totop', 'type' => 'checkbox', 'label' => 'إظهار زر البوت (يظهر عند كتابة رابط البوت)']);
	$wp->add_setting('wqar_tgbot_url', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_tgbot_url', ['section' => 'wqar_totop', 'type' => 'text', 'label' => 'رابط البوت (مثل https://t.me/اسم_البوت أو @اسم_البوت)']);
	$wp->add_setting('wqar_tgbot_label', ['default' => 'تواصل معنا عبر تليجرام', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_tgbot_label', ['section' => 'wqar_totop', 'type' => 'text', 'label' => 'النص الذي يظهر عند المرور على الزر (فارغ = بدون نص)']);
	$wp->add_setting('wqar_tgbot_mobile', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_tgbot_mobile', ['section' => 'wqar_totop', 'type' => 'checkbox', 'label' => 'إظهار زر البوت على الجوال']);
	foreach (['bg' => 'لون خلفية زر البوت', 'icon' => 'لون أيقونة زر البوت', 'hover' => 'لون خلفية زر البوت عند المرور'] as $k => $l) {
		$wp->add_setting('wqar_tgbot_' . $k, ['default' => '', 'sanitize_callback' => 'wqar_sanitize_color_opt']);
		$wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_tgbot_' . $k, ['section' => 'wqar_totop', 'label' => $l]));
	}
	$h(1, 'زر الصعود لأعلى');
	$wp->add_setting('wqar_totop_show', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_totop_show', ['section' => 'wqar_totop', 'type' => 'checkbox', 'label' => 'إظهار زر الصعود لأعلى']);
	$wp->add_setting('wqar_totop_mobile', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_totop_mobile', ['section' => 'wqar_totop', 'type' => 'checkbox', 'label' => 'إظهاره على الجوال']);
	$wp->add_setting('wqar_totop_label', ['default' => 'الصعود لأعلى الصفحة', 'sanitize_callback' => 'sanitize_text_field']);
	$wp->add_control('wqar_totop_label', ['section' => 'wqar_totop', 'type' => 'text', 'label' => 'وصف الزر لقارئات الشاشة']);
	$num('size', 48, 36, 80, 'حجم الزر (بالبكسل)');
	$h(2, 'موضع الزرين (الجهة والمسافات)');
	$wp->add_setting('wqar_totop_side', ['default' => 'end', 'sanitize_callback' => function ($v) { return $v === 'start' ? 'start' : 'end'; }]);
	$wp->add_control('wqar_totop_side', ['section' => 'wqar_totop', 'type' => 'select', 'label' => 'الجهة', 'choices' => ['end' => 'اليسار (نهاية السطر)', 'start' => 'اليمين (بداية السطر)']]);
	$num('side_gap', 20, 0, 200, 'المسافة عن حافة الشاشة (بالبكسل)');
	$num('bottom', 24, 0, 200, 'المسافة عن أسفل الشاشة (بالبكسل)');
	$h(3, 'ألوان زر الصعود لأعلى');
	$color('bg', 'لون خلفية الزر');
	$color('icon', 'لون السهم');
	$color('ring', 'لون حلقة التقدم');
	$color('hover', 'لون الخلفية عند المرور');
}, 30);

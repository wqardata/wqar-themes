<?php
if (!defined('ABSPATH')) exit;

/* ===== الفوتر الموحّد: سطر واحد =====
   الشعار الأبيض يمينًا، وأيقونات المنصات بيضاء مفرغة يسارًا: يوتيوب ثم تليجرام ثم إكس ثم غيرها.
   ليوتيوب أيقونة واحدة تفتح نافذة صغيرة فيها القناتان. الشكل نفسه في وقار ورواق والإذاعة، والألوان من كل موقع (style.css).
   المفتاح في لوحة الموقع يعيد الفوتر السابق. */

function sada_ft_icon($k) {
	$d = [
		'youtube'  => 'M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.070 0 12 0 12s0 3.930.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.930 24 12 24 12s0-3.930-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z',
		'telegram' => 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z',
		'x'        => 'M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z',
	];
	return isset($d[$k]) ? '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $d[$k] . '"/></svg>' : '';
}

/** الأيقونات. $items: [المفتاح، الرابط، الاسم، رسم بديل لغير المنصات الثلاث]، و$ch القناتان: [الاسم، الرابط] */
function sada_ft_icons($items, $ch, $newtab) {
	$rank = ['youtube' => 0, 'telegram' => 1, 'x' => 2];
	$ch   = array_values(array_filter($ch, function ($c) { return trim((string) $c[1]) !== ''; }));
	$out  = [];
	if ($ch) $out[] = [0, 'youtube', $ch[0][1], 'يوتيوب', ''];
	foreach ($items as $i => $it) {
		if ($it[0] !== 'youtube' && trim((string) $it[1]) !== '') $out[] = [isset($rank[$it[0]]) ? $rank[$it[0]] : 3 + $i, $it[0], $it[1], $it[2], $it[3]];
	}
	usort($out, function ($a, $b) { return $a[0] - $b[0]; });
	$h = '';
	foreach ($out as $o) {
		$t   = $newtab && !preg_match('/^(mailto|tel):/i', $o[2]) ? ' target="_blank" rel="noopener"' : ' rel="noopener"';
		$pop = $o[1] === 'youtube' && count($ch) > 1;
		$svg = sada_ft_icon($o[1]) ?: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $o[4] . '</svg>';
		$a   = '<a class="ftr__i ftr__i--' . esc_attr($o[1]) . '" href="' . esc_url($o[2]) . '"' . $t . ' aria-label="' . esc_attr($o[3]) . '" title="' . esc_attr($o[3]) . '" data-track="follow" data-item="' . esc_attr($o[1]) . '-footer"' . ($pop ? ' role="button" aria-haspopup="true" aria-expanded="false" aria-controls="ftr-yt"' : '') . '>' . $svg . '</a>';
		if ($pop) {
			$a = '<span class="ftr__yt">' . $a . '<span class="ftr__pop" id="ftr-yt" hidden>';
			foreach ($ch as $c) $a .= '<a href="' . esc_url($c[1]) . '"' . $t . ' data-track="follow" data-item="youtube-footer">' . sada_ft_icon('youtube') . '<span>' . esc_html($c[0]) . '</span></a>';
			$a .= '</span></span>';
		}
		$h .= $a;
	}
	return $h;
}

/* النافذة: تفتح بالضغط، وتُغلق بالضغط خارجها أو Esc. وبلا جافاسكربت تفتح الأيقونة القناة الأولى.
   والأزرار العائمة ترتفع فوق الفوتر عند ظهوره فلا تغطي الأيقونات، وتختفي ما دامت النافذة مفتوحة */
function sada_ft_js() {
	if (!sada_ft_shown()) return; ?>
<script data-no-optimize="1">(function () {
	var f = document.querySelector('.ftr'); if (!f) return;
	var b = f.querySelector('[aria-controls=ftr-yt]'), p = f.querySelector('.ftr__pop'), fab = document.querySelector('.fab,.rw-fab');
	function set(on) { p.hidden = !on; b.setAttribute('aria-expanded', on); if (fab) fab.style.visibility = on ? 'hidden' : ''; if (!on) return; p.style.setProperty('--x', '0px'); var r = p.getBoundingClientRect(), w = document.documentElement.clientWidth, x = r.left < 8 ? 8 - r.left : r.right > w - 8 ? w - 8 - r.right : 0; p.style.setProperty('--x', x + 'px'); }
	if (b && p) {
		b.addEventListener('click', function (e) { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); set(p.hidden); });
		b.addEventListener('keydown', function (e) { if (e.key === ' ') { e.preventDefault(); set(p.hidden); } });
		document.addEventListener('click', function (e) { if (!p.hidden && !e.target.closest('.ftr__yt')) set(false); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !p.hidden) { set(false); b.focus(); } });
		window.addEventListener('blur', function () { if (!p.hidden) set(false); });
	}
	if (fab) {
		var up = 0, go = function () { var y = Math.max(0, Math.round(innerHeight - (parseFloat(getComputedStyle(fab).bottom) || 0) + 12 - f.getBoundingClientRect().top)); if (y !== up) { up = y; fab.style.transform = y ? 'translateY(-' + y + 'px)' : ''; } }, due = 0;
		addEventListener('scroll', function () { if (!due) due = requestAnimationFrame(function () { due = 0; go(); }); }, { passive: true }); addEventListener('resize', go); addEventListener('load', go); go();
	}
})();</script>
<?php }
add_action('wp_footer', 'sada_ft_js', 60);

function sada_ft_shown() { return get_theme_mod('sada_f_show', true) && get_theme_mod('sada_f_row', true); }

function sada_ft_fields() {
	return [
		'sada_f_tg'       => ['https://t.me/wqargroup', 'رابط تليجرام (فارغ = بلا أيقونة)', 'esc_url_raw'],
		'sada_f_x'        => ['https://x.com/wqargroup', 'رابط إكس (فارغ = بلا أيقونة)', 'esc_url_raw'],
		'sada_f_yt1_name' => ['وقار للمعرفة', 'اسم قناة يوتيوب الأولى', 'sanitize_text_field'],
		'sada_f_yt1_url'  => ['https://www.youtube.com/@wqargroup', 'رابط القناة الأولى', 'esc_url_raw'],
		'sada_f_yt2_name' => ['رواق العلم', 'اسم قناة يوتيوب الثانية', 'sanitize_text_field'],
		'sada_f_yt2_url'  => ['https://www.youtube.com/@edu.wqargroup', 'رابط القناة الثانية (فارغ = قناة واحدة بلا نافذة)', 'esc_url_raw'],
	];
}
function sada_ft_html() {
	$v = [];
	foreach (sada_ft_fields() as $k => $x) $v[$k] = trim((string) get_theme_mod($k, $x[0]));
	$logo = (int) get_theme_mod('sada_f_logo', 0) ? wp_get_attachment_image_url((int) get_theme_mod('sada_f_logo', 0), 'medium') : '';
	return '<footer class="site-footer ftr"><div class="wrap ftr__in"><div class="ftr__logo"><a href="' . esc_url(home_url('/')) . '" aria-label="' . esc_attr(sada_opt('station')) . '"><img src="' . esc_url($logo ?: get_template_directory_uri() . '/assets/logo-white.png') . '" alt="" loading="lazy" width="42" height="42"></a></div>'
		. (function_exists('sada_pwa_on') && sada_pwa_on() && get_theme_mod('sada_pwa_link', true) ? '<a class="ftr__app" href="#sada-pwa" data-sada-install hidden>ثبّت التطبيق</a>' : '')
		. '<div class="ftr__so">' . sada_ft_icons([['telegram', $v['sada_f_tg'], 'تليجرام', ''], ['x', $v['sada_f_x'], 'إكس', '']], [[$v['sada_f_yt1_name'], $v['sada_f_yt1_url']], [$v['sada_f_yt2_name'], $v['sada_f_yt2_url']]], true) . '</div></div></footer>';
}

add_action('customize_register', function ($wp) {
	$wp->add_setting('sada_f_row', ['default' => true, 'sanitize_callback' => function ($v) { return (bool) $v; }]);
	$wp->add_control('sada_f_row', ['label' => 'سطر واحد: الشعار والأيقونات (أوقفه ليعود التذييل السابق بنصوصه أدناه)', 'section' => 'sada_footer_sec', 'type' => 'checkbox', 'priority' => 1]);
	$wp->add_setting('sada_f_logo', ['default' => 0, 'sanitize_callback' => 'absint']);
	$wp->add_control(new WP_Customize_Media_Control($wp, 'sada_f_logo', ['label' => 'شعار التذييل (فارغ = الشعار الأبيض)', 'section' => 'sada_footer_sec', 'mime_type' => 'image', 'priority' => 2]));
	foreach (sada_ft_fields() as $id => $x) {
		$wp->add_setting($id, ['default' => $x[0], 'sanitize_callback' => $x[2]]);
		$wp->add_control($id, ['label' => $x[1], 'section' => 'sada_footer_sec', 'type' => $x[2] === 'esc_url_raw' ? 'url' : 'text', 'priority' => 3]);
	}
}, 20);

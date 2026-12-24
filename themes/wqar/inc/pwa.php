<?php
if (!defined('ABSPATH')) exit;

/* ===== تثبيت الموقع كتطبيق =====
   ملف manifest وعامل خدمة بسيط (من ?wqar_pwa=manifest و?wqar_pwa=sw)، وشريط أعلى الموقع يظهر لمن لم يثبّت التطبيق (assets/pwa.js).
   كروم وإيدج: المتصفح نفسه يخبرنا أن التطبيق غير مثبّت، والزر يثبّته مباشرة. آيفون وسفاري وفايرفوكس أندرويد: الزر يعرض الخطوات. */

function wqar_pwa_defaults() {
	return [
		'show' => true,
		'text' => 'ثبّت التطبيق',
		'btn'  => 'تثبيت التطبيق',
		'days' => 7,
		'bg'   => '',
		'ios'  => 'اضغط زر المشاركة في المتصفح، ثم اختر «إضافة إلى الشاشة الرئيسية».',
		'mac'  => 'من قائمة «ملف» في سفاري اختر «إضافة إلى Dock».',
		'and'  => 'افتح قائمة المتصفح، ثم اختر «تثبيت» أو «إضافة إلى الشاشة الرئيسية».',
	];
}
function wqar_pwa($k) { return get_theme_mod('wqar_pwa_' . $k, wqar_pwa_defaults()[$k]); }

/* يحتاج التثبيت إلى أيقونة الموقع */
function wqar_pwa_on() { return wqar_pwa('show') && has_site_icon(); }

/* مسارات نسبية: تعمل مع www وبدونها ومع http وhttps */
function wqar_pwa_base() { return (string) (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/'); }
function wqar_pwa_url($what) { return wqar_pwa_base() . '?wqar_pwa=' . $what; }

add_action('template_redirect', function () {
	$w = isset($_GET['wqar_pwa']) ? sanitize_key(wp_unslash($_GET['wqar_pwa'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if (!in_array($w, ['manifest', 'sw'], true) || !wqar_pwa_on()) return;
	status_header(200);
	header('Cache-Control: public, max-age=' . ($w === 'sw' ? 3600 : 86400));
	header('X-LiteSpeed-Cache-Control: public,max-age=86400');
	if ($w === 'sw') {
		header('Content-Type: application/javascript; charset=utf-8');
		header('Service-Worker-Allowed: ' . wqar_pwa_base());
		/* لا يخزّن شيئًا ولا يعترض الطلبات: الصفحات تأتي من الموقع دائمًا */
		echo "self.addEventListener('install',function(){self.skipWaiting();});\nself.addEventListener('activate',function(e){e.waitUntil(self.clients.claim());});\n";
		exit;
	}
	header('Content-Type: application/manifest+json; charset=utf-8');
	$name  = html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
	$icons = [];
	foreach ([192, 512] as $n) $icons[] = ['src' => (string) get_site_icon_url($n), 'sizes' => $n . 'x' . $n, 'type' => 'image/png', 'purpose' => 'any'];
	echo wp_json_encode([
		'name'             => $name,
		'short_name'       => $name,
		'description'      => html_entity_decode(get_bloginfo('description'), ENT_QUOTES, 'UTF-8'),
		'id'               => wqar_pwa_base(),
		'start_url'        => wqar_pwa_base(),
		'scope'            => wqar_pwa_base(),
		'display'          => 'standalone',
		'launch_handler'   => ['client_mode' => ['navigate-existing', 'auto']],
		'dir'              => 'rtl',
		'lang'             => 'ar',
		'background_color' => '#ffffff',
		'theme_color'      => wqar_color('ink'),
		'icons'            => $icons,
	], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}, 1);

/* حدث التثبيت قد يصل قبل تحميل pwa.js فنحفظه */
add_action('wp_head', function () {
	if (!wqar_pwa_on()) return;
	echo '<link rel="manifest" href="' . esc_url(wqar_pwa_url('manifest')) . '">' . "\n"
		. '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="' . esc_attr(get_bloginfo('name')) . '">' . "\n"
		. '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1">window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.wqBIP=e;if(window.wqBIPcb)window.wqBIPcb();});</script>' . "\n";
}, 3);

add_action('wp_enqueue_scripts', function () {
	if (!wqar_pwa_on()) return;
	wp_enqueue_script('wqar-pwa', get_template_directory_uri() . '/assets/pwa.js', [], wp_get_theme()->get('Version'), true);
	$bg = wqar_sanitize_color_opt(wqar_pwa('bg'));
	if ($bg) wp_add_inline_style('wqar-style', '.pwa-bar{background:' . $bg . ';}');
}, 47);

/* الشريط: مخفي في الصفحة دائمًا، ويظهره pwa.js لمن لم يثبّت. في معاينة التخصيص يظهر لتعديله */
function wqar_pwa_bar() {
	if (!wqar_pwa_on()) return;
	$txt = (string) wqar_pwa('text'); ?>
<div class="pwa-bar" id="pwa-bar" data-sw="<?php echo esc_attr(wqar_pwa_url('sw')); ?>" data-scope="<?php echo esc_attr(wqar_pwa_base()); ?>" data-days="<?php echo (int) max(1, (int) wqar_pwa('days')); ?>" role="region" aria-label="<?php echo esc_attr(wqar_pwa('btn')); ?>"<?php echo is_customize_preview() ? '' : ' hidden'; ?>>
	<div class="wrap pwa-bar__in">
		<img src="<?php echo esc_url(get_site_icon_url(192)); ?>" alt="" width="34" height="34" loading="lazy">
		<span class="pwa-bar__t"><?php echo esc_html($txt); ?></span>
		<button type="button" class="pwa-bar__go" title="<?php echo esc_attr(wqar_pwa('btn')); ?>" aria-label="<?php echo esc_attr(wqar_pwa('btn')); ?>"><?php echo wqar_icon('download'); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<button type="button" class="pwa-bar__x" aria-label="إغلاق">&times;</button>
	</div>
	<?php foreach (['ios', 'mac', 'and'] as $k) : ?><p class="wrap pwa-bar__how" data-how="<?php echo esc_attr($k); ?>" role="status" hidden><?php echo esc_html(wqar_pwa($k)); ?></p><?php endforeach; ?>
</div>
<?php }

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_pwa', ['title' => 'تثبيت التطبيق', 'panel' => 'wqar_general_panel', 'priority' => 60, 'description' => 'شريط أعلى الموقع يظهر لمن لم يثبّت التطبيق. اسم التطبيق وأيقونته هما اسم الموقع وأيقونته.']);
	$n = 0;
	foreach ([
		'show' => ['إظهار الشريط وتمكين التثبيت', 'checkbox', 'wqar_sanitize_bool'],
		'text' => ['نص الشريط', 'text', 'sanitize_text_field'],
		'btn'  => ['وصف زر التنزيل (يظهر عند المرور عليه)', 'text', 'sanitize_text_field'],
		'days' => ['عند إغلاق الشريط يختفي كم يومًا', 'number', 'absint'],
		'bg'   => ['لون الشريط (الفارغ = لون الموقع)', 'color', 'wqar_sanitize_color_opt'],
		'ios'  => ['خطوات التثبيت على آيفون وآيباد', 'textarea', 'sanitize_text_field'],
		'mac'  => ['خطوات التثبيت على ماك (سفاري)', 'textarea', 'sanitize_text_field'],
		'and'  => ['خطوات التثبيت على أندرويد (فايرفوكس)', 'textarea', 'sanitize_text_field'],
	] as $k => $x) {
		$wp->add_setting('wqar_pwa_' . $k, ['default' => wqar_pwa_defaults()[$k], 'sanitize_callback' => $x[2]]);
		$a = ['section' => 'wqar_pwa', 'label' => $x[0], 'priority' => ++$n];
		if ($x[1] === 'color') $wp->add_control(new WP_Customize_Color_Control($wp, 'wqar_pwa_' . $k, $a));
		else $wp->add_control('wqar_pwa_' . $k, $a + ['type' => $x[1]]);
	}
}, 20);

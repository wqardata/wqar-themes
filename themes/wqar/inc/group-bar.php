<?php
if (!defined('ABSPATH')) exit;

/* ===== شريط المجموعة أسفل الشاشة (الجوال، في وقار وحده) =====
   شعارات بلا نصوص: وقار، رواق، الإذاعة، ثم «تطبيقاتنا» وتفتح نافذة فيها كل التطبيقات (اللوحة ← التطبيقات).
   داخل التطبيق المثبّت يُعرض رواق والإذاعة في إطار فوق وقار (assets/group-bar.js)، لأن الهاتف يفتح أي موقع آخر في نافذة خارج التطبيق.
   الشعار والرابط واللون من بطاقة التطبيق نفسها، فلا تُكتب هنا. الشكل في assets/group-bar.css. */

function wqar_gb_defaults() {
	return ['show' => true, 'rewaq' => true, 'radio' => true, 'apps' => true, 'title' => 'تطبيقاتنا', 'games' => true, 'inapp' => true];
}
function wqar_gb($k) { return get_theme_mod('wqar_gb_' . $k, wqar_gb_defaults()[$k]); }

/* الموقع يُعرف من عنوانه: من بطاقات التطبيقات ولو كانت مخفية، ثم من المنصات */
function wqar_gb_site($host, $seed) {
	$is = function ($url) use ($host) { return strpos((string) wp_parse_url($url, PHP_URL_HOST), $host) === 0; };
	foreach (wqar_launch_items('apps', true) as $it) {
		if (!$is($it['url'])) continue;
		return ['name' => wqar_launch_name($it), 'url' => $it['url'], 'src' => wqar_launch_src($it['icon'], 'medium') ?: wqar_launch_src('seed:' . $seed), 'color' => wqar_launch_color($it['color'])];
	}
	foreach (wqar_platform_items() as $i) {
		if ($is($i['url'])) return ['name' => $i['name'], 'url' => $i['url'], 'src' => wqar_launch_src('seed:' . $seed), 'color' => wqar_color('ink')];
	}
	return null;
}

function wqar_gb_sites() {
	static $s = null;
	if ($s !== null) return $s;
	$s = [];
	foreach (['rewaq' => ['edu.', 'i-edu'], 'radio' => ['radio.', 'i-radio']] as $k => $x) {
		if (wqar_gb($k) && ($i = wqar_gb_site($x[0], $x[1]))) $s[] = $i;
	}
	return $s;
}
function wqar_gb_apps() {
	if (!wqar_gb('apps')) return [];
	$a = array_values(array_filter(wqar_launch_items('apps'), function ($it) { return !$it['nowin']; }));
	/* ألعاب الصغار: صفحة الألعاب في وقار نفسه، ثاني النافذة */
	if (wqar_gb('games') && wqar_nh('games_title') !== '' && wqar_launch_items('games')) array_splice($a, 1, 0, [['name' => wqar_nh('games_title'), 'pf' => '', 'url' => wqar_launch_url('games'), 'icon' => 'seed:i-games']]);
	return $a;
}
function wqar_gb_on() {
	static $on = null;
	if ($on === null) $on = wqar_gb('show') && has_site_icon() && (wqar_gb_sites() || wqar_gb_apps());
	return $on;
}

add_filter('body_class', function ($c) {
	if (wqar_gb_on()) $c[] = 'has-gbar';
	return $c;
});

add_action('wp_enqueue_scripts', function () {
	if (!wqar_gb_on()) return;
	$v = wp_get_theme()->get('Version');
	wp_enqueue_style('wqar-group-bar', get_template_directory_uri() . '/assets/group-bar.css', ['wqar-style'], $v, '(max-width: 767px)');
	wp_enqueue_script('wqar-group-bar', get_template_directory_uri() . '/assets/group-bar.js', ['wqar-backclose'], $v, true);
}, 49);

add_action('wp_footer', function () {
	if (!wqar_gb_on()) return;
	$apps = wqar_gb_apps();
	$own  = wp_parse_url(home_url(), PHP_URL_HOST); ?>
<nav class="gbar" id="gbar" aria-label="مواقع المجموعة"<?php echo wqar_gb('inapp') ? ' data-inapp' : ''; ?> hidden>
	<a href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>" aria-current="true"<?php echo is_front_page() ? ' data-gtop' : ''; ?>><img src="<?php echo esc_url(get_site_icon_url(192)); ?>" alt="" width="46" height="46"></a>
	<?php foreach (wqar_gb_sites() as $s) : ?>
	<a href="<?php echo esc_url($s['url']); ?>" aria-label="<?php echo esc_attr($s['name']); ?>" data-gsite="<?php echo esc_attr($s['color']); ?>" data-track="platform" data-item="<?php echo esc_attr($s['name']); ?>"><img src="<?php echo esc_url($s['src']); ?>" alt="" width="40" height="40"></a>
	<?php endforeach; ?>
	<?php if ($apps) : ?>
	<button type="button" aria-label="<?php echo esc_attr(wqar_gb('title')); ?>" aria-expanded="false" aria-controls="gapps"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="2.2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2.2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2.2"/><circle cx="17" cy="17" r="3.5" fill="var(--gold)" stroke="none"/></svg></button>
	<?php endif; ?>
</nav>
<?php if ($apps) : ?>
<div class="gapps" id="gapps" role="dialog" aria-modal="true" aria-labelledby="gapps-t" hidden>
	<div class="gapps__in">
		<h2 id="gapps-t"><?php echo esc_html(wqar_gb('title')); ?></h2>
		<div class="gapps__list">
			<?php foreach ($apps as $it) :
				$nm  = wqar_launch_name($it);
				$src = wqar_launch_src($it['icon'], 'medium');
				/* التطبيق يفتح خارج الموقع (طلب المالك)، وصفحات وقار نفسها في الشاشة نفسها */
				$out = wp_parse_url($it['url'], PHP_URL_HOST) !== $own; ?>
			<a href="<?php echo esc_url($it['url']); ?>"<?php echo $out ? ' target="_blank" rel="noopener"' : ''; ?> data-track="app" data-item="<?php echo esc_attr($nm); ?>"><span><?php if ($src !== '') : ?><img src="<?php echo esc_url($src); ?>" alt="" width="54" height="54" loading="lazy"><?php endif; ?></span><?php echo esc_html($nm); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</div>
<?php endif;
}, 6);

add_action('customize_register', function ($wp) {
	$wp->add_section('wqar_gb', ['title' => 'شريط المجموعة (الجوال)', 'panel' => 'wqar_general_panel', 'priority' => 24, 'description' => 'شريط زجاجي أسفل الشاشة على الجوال، بشعارات مواقع المجموعة. التطبيقات في نافذته هي المضافة في قسم «التطبيقات» من اللوحة.']);
	$n = 0;
	foreach ([
		'show'  => ['إظهار الشريط', 'checkbox', 'wqar_sanitize_bool'],
		'rewaq' => ['شعار رواق', 'checkbox', 'wqar_sanitize_bool'],
		'radio' => ['شعار الإذاعة', 'checkbox', 'wqar_sanitize_bool'],
		'apps'  => ['زر نافذة التطبيقات', 'checkbox', 'wqar_sanitize_bool'],
		'inapp' => ['من فتح وقار من أيقونته: رواق والإذاعة يفتحان داخل التطبيق نفسه', 'checkbox', 'wqar_sanitize_bool'],
		'games' => ['ألعاب الصغار داخل النافذة (تفتح صفحة الألعاب)', 'checkbox', 'wqar_sanitize_bool'],
		'title' => ['عنوان نافذة التطبيقات', 'text', 'sanitize_text_field'],
	] as $k => $x) {
		$wp->add_setting('wqar_gb_' . $k, ['default' => wqar_gb_defaults()[$k], 'sanitize_callback' => $x[2]]);
		$wp->add_control('wqar_gb_' . $k, ['section' => 'wqar_gb', 'type' => $x[1], 'label' => $x[0], 'priority' => ++$n]);
	}
}, 20);

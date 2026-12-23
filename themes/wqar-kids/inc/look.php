<?php
if (!defined('ABSPATH')) exit;

/**
 * شكل الموقع: «play» الشكل المرح (assets/look.css فوق site.css)، و«classic» الشكل السابق كما هو.
 * الألوان المحفوظة في الإعدادات لا تُمسح: الشكل السابق وخيار «ألواني» يستعملانها.
 */
function wk_look(): string {
    return wk_setting('site', 'look', 'play') === 'classic' ? 'classic' : 'play';
}

/** ألوان الشكل المرح: لكل نموذج وضعان. two = اللون الثاني (الأزرار الصفراء)، head = الترويسة. */
function wk_palettes(): array {
    return [
        'sky' => ['سماء مرحة (أزرق وأصفر)',
            ['bg' => '#eaf6ff', 'surface' => '#ffffff', 'ink' => '#12304d', 'mute' => '#4d6882', 'line' => '#c6e1f6', 'accent' => '#0b6bbd', 'accentInk' => '#ffffff', 'two' => '#ffc42e', 'twoInk' => '#12304d', 'head' => '#0b6bbd', 'sky' => '#8fd0ff'],
            ['bg' => '#0c1c2e', 'surface' => '#16304a', 'ink' => '#eaf4ff', 'mute' => '#a3bcd4', 'line' => '#264866', 'accent' => '#6cbcff', 'accentInk' => '#06213a', 'two' => '#ffc42e', 'twoInk' => '#12304d', 'head' => '#0a4478']],
        'garden' => ['حديقة (أخضر وبرتقالي)',
            ['bg' => '#fff8e8', 'surface' => '#ffffff', 'ink' => '#24381f', 'mute' => '#606a50', 'line' => '#eddfb9', 'accent' => '#2c7a2f', 'accentInk' => '#ffffff', 'two' => '#ff9d2e', 'twoInk' => '#3a2000', 'head' => '#2c7a2f', 'sky' => '#b5e2f4'],
            ['bg' => '#131f12', 'surface' => '#22351f', 'ink' => '#f1f7e8', 'mute' => '#b1c1a4', 'line' => '#37502f', 'accent' => '#86d489', 'accentInk' => '#0b260d', 'two' => '#ff9d2e', 'twoInk' => '#3a2000', 'head' => '#1f5522']],
        'candy' => ['حلوى (بنفسجي ومرجاني)',
            ['bg' => '#f8f1ff', 'surface' => '#ffffff', 'ink' => '#33204f', 'mute' => '#6a5a82', 'line' => '#e3d2f8', 'accent' => '#7a3bcf', 'accentInk' => '#ffffff', 'two' => '#ff8296', 'twoInk' => '#3d0d1a', 'head' => '#7a3bcf', 'sky' => '#dcc0ff'],
            ['bg' => '#1c1230', 'surface' => '#30204d', 'ink' => '#f6efff', 'mute' => '#bdaed6', 'line' => '#49336f', 'accent' => '#c9a2ff', 'accentInk' => '#26104a', 'two' => '#ff8296', 'twoInk' => '#3d0d1a', 'head' => '#532591']],
    ];
}
/** أسماء الاختيارات في اللوحة. */
function wk_palette_names(): array {
    return array_map(fn($p) => $p[0], wk_palettes()) + ['own' => 'ألواني (من بطاقة «اللون المميّز»)'];
}

/** الألوان العاملة الآن بصيغة site.colors نفسها: من النموذج المختار، أو من الإعدادات. */
function wk_colors(): array {
    $own = wk_setting('site', 'colors', []);
    if (wk_look() === 'classic') return $own;
    $p = wk_palettes()[wk_setting('site', 'palette', 'sky')] ?? null;
    return $p ? ['light' => $p[1], 'dark' => $p[2]] : $own;
}

/** لون الترويسة لكل وضع. في «ألواني» هو اللون المميّز مغمّقًا حتى يُقرأ الأبيض فوقه. */
function wk_look_head(string $mode): string {
    $c = wk_colors()[$mode] ?? [];
    if (!empty($c['head'])) return $c['head'];
    $a = (string) ($c['accent'] ?? '');
    return wk_dark_enough(preg_match('/^#[0-9a-f]{6}$/i', $a) ? $a : '#087a68');
}
/** لون السماء خلف الترويسة: من النموذج، وفي «ألواني» فاتح من اللون المميّز، وفي الداكن لون الترويسة الغامق. */
function wk_look_sky(string $mode): string {
    $c = wk_colors()[$mode] ?? [];
    if ($mode === 'dark') return wk_look_head('dark');
    if (!empty($c['sky'])) return $c['sky'];
    $rgb = array_map('hexdec', str_split(substr(wk_look_head('light'), 1), 2));
    return vsprintf('#%02x%02x%02x', array_map(fn($v) => (int) round($v * 0.4 + 255 * 0.6), $rgb));
}
/** رسمة السماء (SVG داخل التنسيق، بلا ملف إضافي): غيوم، ومعها نجوم في الداكن، تتكرر بعرض الشاشة. */
function wk_look_sky_art(string $mode): string {
    $in = '';
    if ($mode === 'dark') {
        foreach ([[40, 20, 1.3], [96, 78, 1.1], [150, 44, 1.7], [214, 88, 1.2], [262, 14, 1.2], [318, 66, 1.6], [376, 34, 1.1], [430, 82, 1.4], [492, 22, 1.7], [548, 60, 1.1], [604, 90, 1.3], [652, 36, 1.2]] as $i => [$x, $y, $r])
            $in .= "<circle cx='$x' cy='$y' r='$r' fill='" . ($i % 3 === 2 ? '#ffe9a8' : '#fff') . "'/>";
    }
    // الغيوم في الوضعين: بيضاء نهارًا، وخافتة ليلًا فوق النجوم.
    foreach ([[70, 88, 1, .95], [300, 92, .8, .8], [500, 86, 1.15, .95]] as [$x, $y, $k, $o]) {
        $o = $mode === 'dark' ? round($o * .2, 2) : $o;
        $in .= "<g transform='translate($x $y) scale($k)' fill='#fff' opacity='$o'><circle r='13'/><circle cx='21' cy='-8' r='20'/><circle cx='44' cy='-1' r='14'/><rect x='-8' y='-1' width='58' height='14' rx='7'/></g>";
    }
    return 'url("data:image/svg+xml,' . rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' width='680' height='104'>$in</svg>") . '")';
}
/** يغمّق اللون حتى يبلغ تباينه مع الأبيض 4.5. */
function wk_dark_enough(string $hex): string {
    $c = array_map('hexdec', str_split(substr($hex, 1), 2));
    for ($i = 0; $i < 25; $i++) {
        $l = array_map(function ($v) { $v /= 255; return $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4); }, $c);
        if (1.05 / (0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2] + 0.05) >= 4.5) break;
        $c = array_map(fn($v) => $v * 0.92, $c);
    }
    return vsprintf('#%02x%02x%02x', array_map('intval', $c));
}

add_action('wp_enqueue_scripts', function () {
    if (wk_look() !== 'play') return;
    wp_enqueue_style('wk-look', WK_URI . '/assets/look.css', ['wk-player'], WK_VERSION);
    $css = function (string $mode): string {
        $c = wk_colors()[$mode] ?? [];
        return '--sky:' . wk_look_sky($mode) . ';--sky-ink:' . ($mode === 'dark' ? '#fff' : 'color-mix(in srgb,var(--head) 82%,#000)') . ';--sky-art:' . wk_look_sky_art($mode) . ';--head:' . wk_look_head($mode) . ';--two:' . ($c['two'] ?? '#ffc42e') . ';--two-ink:' . ($c['twoInk'] ?? '#2b2000') . ';';
    };
    $d = $css('dark');
    wp_add_inline_style('wk-look', ':root{' . $css('light') . '}@media (prefers-color-scheme:dark){:root:not([data-theme="light"]){' . $d . '}}:root[data-theme="dark"]{' . $d . '}');
}, 11);

/** رسمة تبويب التصنيف حسب اسمه، وما لا يُعرف له رسمة يأخذ واحدة ثابتة من مجموعة عامة. */
function wk_tab_icon(string $id, string $label): string {
    if ($id === 'all') return '🧸';
    if ($id === 'new') return '✨';
    $map = ['قرآن|قران|تلاو|سور' => '📗', 'أذكار|اذكار|دعاء|أدعية' => '🤲', 'أنبياء|انبياء|سيرة|إسلام|اسلام|دين|صلاة' => '🕌', 'حرف|حروف|قراء|لغة|نحو' => '🔤', 'رياض|حساب|أرقام|ارقام|أعداد' => '🔢', 'علوم|تجارب|اختراع' => '🔬',
        'تعليم|تعلم|دروس|مدرس' => '✏️', 'مغامر|رحل|استكشاف' => '🧭', 'تحدي|مسابق|ألغاز|الغاز|بطول' => '🏆', 'قصص|قصة|حكاي' => '📖', 'مرح|ضحك|فكاه|كوميد|لعب|ألعاب|العاب' => '🎈', 'فلم|فيلم|أفلام|افلام|سينما' => '🎬',
        'تاريخ|بطل|أبطال|ابطال|فتوح' => '🏰', 'نشيد|أناشيد|اناشيد|أغاني|غناء' => '🎵', 'حيوان|غابة|طيور' => '🦁', 'فضاء|كواكب|نجوم' => '🚀', 'رسم|تلوين|فنون|أشغال' => '🎨', 'طبخ|طعام|أكل' => '🍎', 'سيار|قطار|مركب' => '🚗', 'طبيع|نبات|زراع' => '🌱', 'كرتون|رسوم' => '📺'];
    foreach ($map as $re => $e) if (preg_match('/' . $re . '/u', $label)) return $e;
    $rest = ['⭐', '🪁', '🎁', '🧩', '🐣', '🎡'];
    return $rest[abs(crc32($label)) % count($rest)];
}

/** صف «مجموعاتي»: صور أكبر المجموعات، يفتح كلٌّ منها حلقاته. */
function wk_friends_row(): void {
    $title = (string) wk_setting('site', 'friendsTitle', 'مجموعاتي');
    $terms = get_terms(['taxonomy' => 'wk_series', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 19]);
    if (!$terms || is_wp_error($terms)) return;
    $terms = array_slice(array_filter($terms, fn($t) => trim($t->name) !== 'غير محدد'), 0, 18);
    if (count($terms) < 3) return;
    echo '<section class="friends" aria-label="' . esc_attr($title ?: 'المجموعات') . '">';
    echo '<div class="row-head">' . ($title !== '' ? '<h2 class="row-title"><span>' . esc_html($title) . '</span></h2>' : '<span></span>') . '<a class="friends-all" href="' . esc_url(wk_page_url('series')) . '">كل المجموعات</a></div><ul>';
    foreach ($terms as $t) echo '<li><a href="' . esc_url(get_term_link($t)) . '">' . wk_s_avatar($t, 88) . '<span class="friend-name">' . esc_html($t->name) . '</span></a></li>';
    echo '</ul></section>';
}

/** علامة على <html> تدل على الشكل العامل (لتنسيق إضافي أو للتشخيص). */
add_filter('language_attributes', fn($a) => !is_admin() && wk_look() === 'play' ? $a . ' data-look="play"' : $a);

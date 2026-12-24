<?php
if (!defined('ABSPATH')) exit;

/** القيم الافتراضية: الأذان والأذكار والإذاعة مأخوذة حرفيًا من كود الموقع الأصلي (inc/defaults.json). */
function wk_defaults(): array {
    static $d = null;
    if ($d !== null) return $d;
    $json = json_decode((string) file_get_contents(WK_DIR . '/inc/defaults.json'), true) ?: [];
    // ملفات الصوت الافتراضية ضمن القالب بدل مجلد public في Next.js.
    if (isset($json['adhan'])) {
        $json['adhan']['audioUrl'] = WK_URI . '/assets/audio/takbeer.mp3';
        $json['adhan']['fajrAudioUrl'] = WK_URI . '/assets/audio/fajr.mp3';
    }
    $json['install'] = [
        'enabled' => true, 'mobile' => true, 'desktop' => true, 'posMobile' => 'bottom', 'posDesktop' => 'bottom-end',
        'delaySec' => 0, 'snoozeDays' => 3, 'snoozeIos' => 30, 'homeOnly' => false,
        'title' => 'ثبّت تطبيق {name}', 'subtitle' => 'وصول أسرع، وتفتح في نافذة مستقلة كأي برنامج', 'button' => 'تثبيت التطبيق', 'appIconBg' => '',
    ];
    $json['watchPage'] = [
        'driveBtnScale' => 80, 'driveTipShow' => true, 'driveTipText' => 'اضغط للمشاهدة عبر Drive ولتغيير الجودة',
        'driveTipSec' => 6, 'driveTipMax' => 3, 'driveTipPos' => 'above', 'driveTipColor' => '', 'driveTipOpacity' => 100,
    ];
    $json['display'] = [
        'homeRowsCustom' => true, 'homeRowSizes' => [3, 3, 3], 'homeRowsMore' => true, 'homeRows' => 0,
        'titleTop' => '', 'titleRest' => '', 'newCount' => 3, 'popularCount' => 2, 'homeOrder' => 'random',
        'shortsShow' => true, 'shortsPos' => 2, 'shortsTitle' => 'مقاطع قصيرة',
        'continueShow' => true, 'continueCount' => 2, 'continueTitle' => 'تابع المشاهدة',
        'groupOrder' => 'random', 'seriesShowDuration' => true,
        'homeTabsCustom' => false, 'homeTabs' => [],
        'newBadge' => true, 'newBadgeDays' => 14, 'newBadgeText' => 'جديد', // 4.8: شارة على الفيديوهات الحديثة
    ];
    $d = array_merge($json, [
        'site' => [
            'description' => '',
            'contactEmail' => '',
            'autoplay' => false,
            'noticeCount' => 5,
            'downloads' => true,
            'customPlayer' => true,
            'watchButtons' => [['id' => 'favorite', 'kind' => 'builtin', 'label' => '', 'icon' => 'link', 'href' => '', 'show' => true], ['id' => 'download', 'kind' => 'builtin', 'label' => '', 'icon' => 'link', 'href' => '', 'show' => true], ['id' => 'share', 'kind' => 'builtin', 'label' => '', 'icon' => 'link', 'href' => '', 'show' => true], ['id' => 'report', 'kind' => 'builtin', 'label' => '', 'icon' => 'link', 'href' => '', 'show' => true]],
            'logoHeight' => 32,
            'showName' => true,
            'brandColor' => '',
            'brandColorDark' => '',
            'brandSize' => 22,
            'brandFont' => 'default',
            'nav' => ['home' => true, 'shorts' => true, 'series' => true, 'radio' => true, 'history' => false, 'new' => false, 'adhkar' => false, 'prayer' => false, 'downloads' => false],
            'moreShow' => true,
            'navMore' => ['home' => false, 'shorts' => false, 'series' => false, 'radio' => false, 'history' => true, 'new' => false, 'adhkar' => true, 'prayer' => true, 'downloads' => true, 'support' => true, 'contact' => true],
            // شاشة الشعار عند فتح الموقع (components/Splash.tsx في الموقع القديم). imageUrl فارغ = assets/images/splash.png.
            'splash' => true,
            'splashCfg' => ['imageUrl' => '', 'size' => 80, 'anim' => 'zoom', 'motion' => 'none', 'out' => 'fade', 'duration' => 1.3, 'bg' => '', 'showName' => false],
            'driveApiKey' => '',
            'driveServerKey' => '',
            'episodeThumbsFolder' => '', // 3.8.2: مجلد «صور الحلقات» في درايف
            'privacyEmail' => '', // 3.9: بريد صفحة الخصوصية (inc/privacy.php)
            'supportLinks' => [],
            'look' => 'play', // شكل الموقع: play أو classic (inc/look.php)
            'palette' => 'sky',
            'friends' => true,
            'friendsTitle' => 'مجموعاتي',
            'colors' => ['light' => ['accent' => '#087a68'], 'dark' => ['accent' => '#2cc4a8']],
        ],
    ]);
    return $d;
}

/** قوالب عناصر القوائم (لتنظيف كل عنصر حسب شكله). */
function wk_list_templates(): array {
    return [
        'parentOptions' => ['id' => '', 'label' => '', 'action' => 'continue'],
        'morning' => ['id' => '', 'text' => '', 'repeat' => 1, 'note' => '', 'audio' => ''],
        'evening' => ['id' => '', 'text' => '', 'repeat' => 1, 'note' => '', 'audio' => ''],
        'items' => ['id' => '', 'title' => '', 'drive' => ''],
        'supportLinks' => ['label' => '', 'url' => ''],
        'homeTabs' => ['id' => '', 'label' => ''],
        'watchButtons' => ['id' => '', 'kind' => 'builtin', 'label' => '', 'icon' => 'link', 'href' => '', 'show' => true],
        'homeRowSizes' => 3,
    ];
}

/** array_is_list من PHP 8.1، وووردبريس يوفرها منذ 6.5 فقط. */
if (!function_exists('array_is_list')) {
    function array_is_list(array $a): bool { return $a === [] || array_keys($a) === range(0, count($a) - 1); }
}

/**
 * ينظّف قيمة حسب شكل القيمة الافتراضية: منطقي، رقم، نص، رابط، كائن، قائمة.
 * المفاتيح غير الموجودة في الافتراضي تُهمل، فلا يدخل شيء غير متوقع إلى قاعدة البيانات.
 */
function wk_shape_clean($value, $default, string $key = '') {
    if (is_bool($default)) return (bool) $value;
    if (is_int($default)) return is_numeric($value) ? (int) round((float) $value) : $default;
    if (is_float($default)) return is_numeric($value) ? (float) $value : $default;
    if (is_string($default)) {
        if (!is_scalar($value)) return $default;
        $v = (string) $value;
        if (preg_match('/(Url|url)$/', $key)) {
            $v = trim($v);
            return ($v === '' || str_starts_with($v, '/') && !str_starts_with($v, '//')) ? $v : esc_url_raw($v, ['http', 'https']);
        }
        if ($key === 'time') return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : $default;
        if ($key === 'text' || $key === 'note') return sanitize_textarea_field($v);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $default) || $key === 'accent') return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $default;
        return sanitize_text_field($v);
    }
    if (is_array($default)) {
        $isList = array_is_list($default) && (count($default) > 0 || array_key_exists($key, wk_list_templates()));
        if ($isList) {
            $tpl = wk_list_templates()[$key] ?? ($default[0] ?? null);
            if (!is_array($value) || $tpl === null) return $default;
            $out = [];
            if (!is_array($tpl)) {
                foreach (array_slice(array_values($value), 0, 30) as $item) if (is_scalar($item)) $out[] = wk_shape_clean($item, $tpl, $key);
                return $out ?: $default;
            }
            // قائمة الأناشيد قد تكبر (استيراد مجلد واحد يضيف حتى 300)؛ بقية القوائم صغيرة بطبيعتها.
            $max = $key === 'items' ? 1000 : 200;
            foreach (array_slice(array_values($value), 0, $max) as $item) {
                if (!is_array($item)) continue;
                $c = wk_shape_clean($item, $tpl, $key);
                $out[] = $c;
            }
            return $out;
        }
        $value = is_array($value) ? $value : [];
        $out = [];
        foreach ($default as $k => $dv) $out[$k] = array_key_exists($k, $value) ? wk_shape_clean($value[$k], $dv, (string) $k) : $dv;
        // ألوان إضافية مستوردة (bg, surface…): نقبلها إن كانت hex صالحة.
        if ($key === 'light' || $key === 'dark') {
            foreach ($value as $k => $v) {
                if (in_array($k, ['bg', 'surface', 'ink', 'mute', 'line', 'accent', 'accentInk'], true) && is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v)) $out[$k] = strtolower($v);
            }
        }
        return $out;
    }
    return $default;
}

/** ينظّف مجموعة الإعدادات كاملة، مع تحويل روابط درايف في الإذاعة إلى معرّفات. */
function wk_clean_settings($raw): array {
    $d = wk_defaults();
    $raw = is_array($raw) ? $raw : [];
    $out = [];
    foreach ($d as $section => $def) $out[$section] = wk_shape_clean($raw[$section] ?? [], $def, $section);
    $out['radio']['items'] = array_values(array_filter(array_map(function ($it) {
        $it['drive'] = wk_parse_drive((string) $it['drive']);
        if ($it['id'] === '') $it['id'] = 'n-' . wp_generate_password(8, false);
        if ($it['title'] === '') $it['title'] = 'نشيد';
        return $it;
    }, $out['radio']['items']), fn($it) => $it['drive'] !== ''));
    foreach (['morning', 'evening'] as $k) {
        $out['adhkar'][$k] = array_values(array_filter(array_map(function ($it) {
            if ($it['id'] === '') $it['id'] = 'd-' . wp_generate_password(8, false);
            $it['repeat'] = max(1, min(1000, (int) $it['repeat']));
            return $it;
        }, $out['adhkar'][$k]), fn($it) => trim($it['text']) !== ''));
    }
    $out['site']['supportLinks'] = array_values(array_filter($out['site']['supportLinks'], fn($l) => $l['label'] !== '' && $l['url'] !== ''));
    $out['site']['noticeCount'] = max(1, min(20, (int) $out['site']['noticeCount']));
    $out['site']['privacyEmail'] = sanitize_email($out['site']['privacyEmail']);
    $st = &$out['site'];
    if (!in_array($st['look'], ['play', 'classic'], true)) $st['look'] = 'play';
    if (!isset(wk_palette_names()[$st['palette']])) $st['palette'] = 'sky';
    $st['logoHeight'] = max(20, min(44, (int) $st['logoHeight']));
    $st['brandSize'] = max(16, min(32, (int) $st['brandSize']));
    foreach (['brandColor', 'brandColorDark'] as $k) $st[$k] = preg_match('/^#[0-9a-fA-F]{6}$/', $st[$k]) ? strtolower($st[$k]) : '';
    if (!array_key_exists($st['brandFont'], wk_brand_fonts())) $st['brandFont'] = 'default';
    $sp = &$st['splashCfg'];
    foreach (['anim' => wk_splash_options('in'), 'motion' => wk_splash_options('motion'), 'out' => wk_splash_options('out')] as $k => $opts) if (!isset($opts[$sp[$k]])) $sp[$k] = wk_defaults()['site']['splashCfg'][$k];
    $sp['size'] = max(40, min(360, (int) $sp['size']));
    $sp['duration'] = round(max(1, min(8, (float) $sp['duration'])), 1);
    $sp['bg'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $sp['bg']) ? strtolower($sp['bg']) : '';
    if ($sp['imageUrl'] !== '' && !preg_match('#^https?://#', $sp['imageUrl'])) $sp['imageUrl'] = '';
    unset($sp);
    unset($st);
    $in = &$out['install'];
    if (!in_array($in['posMobile'], ['bottom', 'top', 'center'], true)) $in['posMobile'] = 'bottom';
    if (!in_array($in['posDesktop'], ['bottom-end', 'bottom-start', 'bottom-center', 'top-end', 'top-start', 'top-center', 'center'], true)) $in['posDesktop'] = 'bottom-end';
    $in['delaySec'] = max(0, min(120, (int) $in['delaySec']));
    $in['snoozeDays'] = max(0, min(365, (int) $in['snoozeDays']));
    $in['snoozeIos'] = max(0, min(365, (int) $in['snoozeIos']));
    $in['appIconBg'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $in['appIconBg']) ? $in['appIconBg'] : '';
    unset($in);
    $wp = &$out['watchPage'];
    $wp['driveBtnScale'] = max(50, min(100, (int) $wp['driveBtnScale']));
    $wp['driveTipSec'] = max(2, min(30, (int) $wp['driveTipSec']));
    $wp['driveTipMax'] = max(0, min(50, (int) $wp['driveTipMax']));
    $wp['driveTipOpacity'] = max(10, min(100, (int) $wp['driveTipOpacity']));
    if (!in_array($wp['driveTipPos'], ['above', 'below'], true)) $wp['driveTipPos'] = 'above';
    $wp['driveTipColor'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $wp['driveTipColor']) ? strtolower($wp['driveTipColor']) : '';
    unset($wp);
    $ds = &$out['display'];
    $ds['homeRowSizes'] = array_map(fn($n) => max(1, min(6, (int) $n)), $ds['homeRowSizes']) ?: [3, 3, 3];
    foreach (['newCount' => [0, 40], 'popularCount' => [0, 40], 'homeRows' => [0, 100], 'continueCount' => [1, 12], 'newBadgeDays' => [1, 365]] as $k => [$lo, $hi]) $ds[$k] = max($lo, min($hi, (int) $ds[$k]));
    $ds['shortsPos'] = (int) $ds['shortsPos'] > 10 ? 99 : max(0, (int) $ds['shortsPos']);
    if (!in_array($ds['homeOrder'], ['random', 'ordered'], true)) $ds['homeOrder'] = 'random';
    if (!in_array($ds['groupOrder'], ['newest', 'oldest', 'random'], true)) $ds['groupOrder'] = 'random';
    $ds['newBadgeText'] = trim(mb_substr($ds['newBadgeText'], 0, 16)) ?: 'جديد';
    $ds['homeTabs'] = array_values(array_filter($ds['homeTabs'], fn($t) => preg_match('/^(all|new|cat:[A-Za-z0-9_-]{1,60})$/', $t['id'])));
    unset($ds);
    return $out;
}

function wk_settings(): array {
    static $s = null;
    if ($s === null) {
        $saved = get_option('wk_settings', []);
        $s = wk_clean_settings(is_array($saved) ? $saved : []);
    }
    return $s;
}

function wk_setting(string $section, string $key, $fallback = null) {
    $s = wk_settings();
    return $s[$section][$key] ?? $fallback;
}

/** خيارات حركة شاشة الشعار (SPLASH_IN / SPLASH_MOTION / SPLASH_OUT في الموقع القديم). */
function wk_splash_options(string $which): array {
    $all = [
        'in' => ['fade' => 'ظهور تدريجي', 'zoom' => 'تكبير من الصغر', 'up' => 'صعود من الأسفل', 'down' => 'نزول من الأعلى', 'bounce' => 'ارتداد', 'blur' => 'من الضبابية إلى الوضوح'],
        'motion' => ['none' => 'ثابت', 'pulse' => 'نبض', 'float' => 'طفو', 'glow' => 'توهّج', 'spin' => 'دوران بطيء'],
        'out' => ['fade' => 'تلاشٍ', 'zoom' => 'تكبير ثم تلاشٍ', 'up' => 'صعود ثم تلاشٍ', 'none' => 'اختفاء فوري'],
    ];
    return $all[$which] ?? [];
}

/** خطوط اسم الموقع (من BRAND_FONTS في الموقع القديم): [الاسم، CSS]. ملفاتها في assets/fonts.css. */
function wk_brand_fonts(): array {
    return [
        'default' => ['خط الموقع (Readex Pro)', ''],
        'cairo' => ['Cairo — عصري واضح', '"Cairo", sans-serif'],
        'tajawal' => ['Tajawal — بسيط', '"Tajawal", sans-serif'],
        'changa' => ['Changa — عريض للعناوين', '"Changa", sans-serif'],
        'reemkufi' => ['Reem Kufi — كوفي', '"Reem Kufi", sans-serif'],
        'amiri' => ['Amiri — نسخ تقليدي', '"Amiri", serif'],
    ];
}

/** مفتاح طلبات الخادم إلى Drive API (DRIVE_API_KEY في الموقع القديم)، وإلا مفتاح المتصفح. */
function wk_drive_server_key(): string {
    return (string) (wk_setting('site', 'driveServerKey', '') ?: wk_setting('site', 'driveApiKey', ''));
}

/**
 * أوقات الأذكار المعتمدة (3.8.1): الصباح من أذان الفجر (انتهاء عدّاده) إلى قبل الظهر بربع ساعة،
 * والمساء من أذان العصر إلى أذان العشاء. تُطبَّق على الإعدادات المحفوظة مرة واحدة،
 * وبعدها ما يغيّره المدير من اللوحة يبقى كما هو.
 */
add_action('init', function () {
    if ((int) get_option('wk_adhkar_windows', 0) >= 2) return;
    $saved = get_option('wk_settings', null);
    if (is_array($saved)) {
        $d = wk_defaults()['adhkar'];
        foreach (['morningStart', 'morningEnd', 'eveningStart', 'eveningEnd'] as $k) $saved['adhkar'][$k] = $d[$k];
        update_option('wk_settings', wk_clean_settings($saved));
    }
    update_option('wk_adhkar_windows', 2, true);
}, 5);

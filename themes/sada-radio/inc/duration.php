<?php
/**
 * مدة المقاطع تُحسب وحدها: ما نُشر بلا مدة يُقرأ أول ملفه الصوتي (نحو 200 كيلوبايت، لا الملف كله) وتُكتب مدته.
 * - في الخلفية عبر WP-Cron: دفعات صغيرة محدودة الوقت، تتوقف حين لا يبقى مقطع بلا مدة.
 * - لا تُغيَّر مدة كُتبت باليد أبدًا. والمحسوبة تُعاد إن تغيّر رابط الصوت (_sada_dur_auto يحفظ ما كُتب هنا).
 * - ما تعذّر حسابه يُعاد بعد أسبوع، ويبقى ظاهرًا في «بلا مدة» في اللوحة.
 * يخص «الأصوات». أما السور فقائمتها بأرقامها وأسمائها فقط.
 */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    if (!wp_next_scheduled('sada_durations')) wp_schedule_event(time() + 2 * MINUTE_IN_SECONDS, 'daily', 'sada_durations');
});
add_action('switch_theme', function () { wp_clear_scheduled_hook('sada_durations'); wp_clear_scheduled_hook('sada_durations_more'); });
add_action('sada_durations', 'sada_dur_run');
add_action('sada_durations_more', 'sada_dur_run');

function sada_dur_soon($in = 60) {
    if (!wp_next_scheduled('sada_durations_more')) wp_schedule_single_event(time() + $in, 'sada_durations_more');
}

function sada_dur_waiting($limit) {
    return array_map('intval', get_posts([
        'post_type' => 'episode', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => $limit, 'no_found_rows' => true,
        'update_post_term_cache' => false, 'orderby' => 'date', 'order' => 'DESC',
        'meta_query' => ['relation' => 'AND',
            ['key' => '_sada_audio', 'value' => '', 'compare' => '!='],
            ['relation' => 'OR', ['key' => '_sada_duration', 'compare' => 'NOT EXISTS'], ['key' => '_sada_duration', 'value' => '']],
            ['relation' => 'OR', ['key' => '_sada_dur_try', 'compare' => 'NOT EXISTS'], ['key' => '_sada_dur_try', 'value' => time() - WEEK_IN_SECONDS, 'compare' => '<', 'type' => 'NUMERIC']],
        ],
    ]));
}

/** يحسب حتى 10 مقاطع ولا يتجاوز 20 ثانية. يعيد عدد ما كُتبت مدته */
function sada_dur_run() {
    $start = microtime(true);
    $done  = 0;
    foreach (sada_dur_waiting(10) as $pid) {
        if (microtime(true) - $start > 20) break;
        update_post_meta($pid, '_sada_dur_try', time());   /* قبل الطلب: ملف يعطّل المهمة لا يعطّلها كل مرة */
        $url = (string) get_post_meta($pid, '_sada_audio', true);
        $sec = sada_dur_seconds($url);
        if ($sec < 1) continue;
        $txt = sada_dur_human($sec);
        update_post_meta($pid, '_sada_duration', $txt);
        update_post_meta($pid, '_sada_dur_auto', $txt);
        delete_post_meta($pid, '_sada_dur_try');
        $done++;
    }
    if ($done) do_action('litespeed_purge_all');   /* فتظهر المدد للزائر فورًا */
    if (sada_dur_waiting(1)) sada_dur_soon(3 * MINUTE_IN_SECONDS);
    return $done;
}

/* مقطع جديد أو رابط تغيّر: يُحسب بعد دقيقة. ومدة حُسبت هنا لرابط قديم تُمحى أولًا، ما لم تُكتب مدة أخرى في الحفظ نفسه */
$sada_dur_hook = function ($meta_id, $pid, $key) {
    if ($key !== '_sada_audio' || get_post_type($pid) !== 'episode') return;
    $auto = (string) get_post_meta($pid, '_sada_dur_auto', true);
    delete_post_meta($pid, '_sada_dur_try');
    add_action('shutdown', function () use ($pid, $auto) {
        if ($auto !== '' && $auto === (string) get_post_meta($pid, '_sada_duration', true)) {
            update_post_meta($pid, '_sada_duration', '');
            delete_post_meta($pid, '_sada_dur_auto');
        }
    });
    sada_dur_soon();
};
add_action('added_post_meta', $sada_dur_hook, 10, 3);
add_action('updated_post_meta', $sada_dur_hook, 10, 3);
unset($sada_dur_hook);

/** «3 دقائق»، «12 دقيقة»، «ساعة و5 دقائق» */
function sada_dur_human($sec) {
    $sec = (int) round($sec);
    if ($sec < 60) return $sec . ' ثانية';
    $h = (int) floor($sec / 3600);
    $m = (int) round(($sec % 3600) / 60);
    if ($m === 60) { $h++; $m = 0; }
    $min  = $m === 1 ? 'دقيقة' : ($m === 2 ? 'دقيقتان' : $m . ($m <= 10 ? ' دقائق' : ' دقيقة'));
    if (!$h) return $min;
    $hour = $h === 1 ? 'ساعة' : ($h === 2 ? 'ساعتان' : $h . ' ساعات');
    return $m ? $hour . ' و' . $min : $hour;
}

/** جزء من الملف: [البايتات, حجم الملف كله] أو null */
function sada_dur_part($url, $from, $len) {
    $id   = sada_drive_id_from_url($url);
    $tries = [];
    if ($id !== '') {
        $key = function_exists('sada_google_key') ? sada_google_key() : '';
        if ($key !== '') $tries[] = [add_query_arg(['alt' => 'media', 'supportsAllDrives' => 'true', 'key' => $key], 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($id)), ['Referer' => home_url('/')]];
        $tries[] = [sada_audio_plain_src($id), []];
    } else {
        $tries[] = [$url, []];
    }
    foreach ($tries as $t) {
        $res = wp_safe_remote_get($t[0], [
            'timeout' => 8, 'redirection' => 3, 'limit_response_size' => $len, 'decompress' => false,
            'headers' => $t[1] + ['Range' => 'bytes=' . $from . '-' . ($from + $len - 1), 'Accept-Encoding' => 'identity'],
        ]);
        if (is_wp_error($res)) continue;
        $code = (int) wp_remote_retrieve_response_code($res);
        $body = (string) wp_remote_retrieve_body($res);
        if (stripos((string) wp_remote_retrieve_header($res, 'content-type'), 'text/html') !== false || strlen($body) < 16) continue;
        if ($code === 206 && preg_match('#/(\d+)\s*$#', (string) wp_remote_retrieve_header($res, 'content-range'), $m)) return [$body, (int) $m[1]];
        if ($code === 200 && $from === 0) return [$body, (int) wp_remote_retrieve_header($res, 'content-length')];
    }
    return null;
}

/** مدة الملف بالثواني، أو 0 إن لم تُعرف يقينًا (لا تخمين) */
function sada_dur_seconds($url) {
    $p = sada_dur_part($url, 0, 196608);
    if (!$p || $p[1] < 1024) return 0;
    list($b, $size) = $p;
    if (substr($b, 4, 4) === 'ftyp') return sada_dur_mp4($url, $b, $size);
    if (substr($b, 0, 4) === 'RIFF' && substr($b, 8, 4) === 'WAVE') {
        $f = strpos($b, 'fmt ');
        $d = strpos($b, 'data');
        if ($f === false || $d === false || strlen($b) < $d + 8) return 0;
        $rate = unpack('V', substr($b, $f + 16, 4))[1];
        return $rate > 0 ? ($size - $d - 8) / $rate : 0;
    }
    $at = 0;
    if (substr($b, 0, 3) === 'ID3') {
        $s  = unpack('C4', substr($b, 6, 4));
        $at = 10 + (($s[1] & 127) << 21 | ($s[2] & 127) << 14 | ($s[3] & 127) << 7 | ($s[4] & 127));
        if ($at + 65536 > strlen($b)) {   /* صورة كبيرة في أول الملف: نقرأ ما بعدها */
            if ($at >= $size) return 0;
            $p = sada_dur_part($url, $at, 98304);
            if (!$p) return 0;
            return sada_dur_mp3($p[0], $size - $at);
        }
    }
    return sada_dur_mp3((string) substr($b, $at), $size - $at);
}

/** رأس إطار MP3 عند الموضع: [طول الإطار، عيناته، التردد، المعدل، بداية بيانات Xing] أو null */
function sada_dur_frame($b, $i) {
    if ($i + 4 > strlen($b)) return null;
    $h = unpack('N', substr($b, $i, 4))[1];
    if ((($h >> 21) & 0x7FF) !== 0x7FF) return null;
    $ver = ($h >> 19) & 3; $lay = ($h >> 17) & 3; $br = ($h >> 12) & 15; $sr = ($h >> 10) & 3;
    if ($ver === 1 || $lay !== 1 || $br === 0 || $br === 15 || $sr === 3) return null;   /* الطبقة الثالثة وحدها */
    $kb = $ver === 3 ? [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320] : [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160];
    $hz = [44100, 48000, 32000][$sr] / ($ver === 3 ? 1 : ($ver === 2 ? 2 : 4));
    $n  = $ver === 3 ? 1152 : 576;
    $mono = (($h >> 6) & 3) === 3;
    return [(int) floor($n / 8 * $kb[$br] * 1000 / $hz) + (($h >> 9) & 1), $n, $hz, $kb[$br], 4 + ($ver === 3 ? ($mono ? 17 : 32) : ($mono ? 9 : 17))];
}

function sada_dur_mp3($b, $size) {
    /* أول إطار يتبعه إطاران صحيحان */
    $max = min(strlen($b) - 4, 65536);
    for ($i = 0, $f = null; $i < $max; $i++) {
        if ($b[$i] !== "\xFF" || !($f = sada_dur_frame($b, $i))) continue;
        $g = sada_dur_frame($b, $i + $f[0]);
        if ($g && $g[2] === $f[2] && sada_dur_frame($b, $i + $f[0] + $g[0])) break;
        $f = null;
    }
    if (!$f) return 0;
    $x = substr($b, $i + $f[4], 12);
    if (in_array(substr($x, 0, 4), ['Xing', 'Info'], true) && strlen($x) === 12 && (ord($x[7]) & 1)) return unpack('N', substr($x, 8, 4))[1] * $f[1] / $f[2];
    if (substr($b, $i + 36, 4) === 'VBRI') return unpack('N', substr($b, $i + 50, 4))[1] * $f[1] / $f[2];
    /* بلا عدد إطارات: المدة من الحجم، بشرط أن يكون المعدل ثابتًا في كل ما قُرئ */
    $rates = [];
    for ($k = $i, $c = 0; $c < 400 && ($g = sada_dur_frame($b, $k)); $c++) { $rates[$g[3]] = 1; $k += $g[0]; }
    return ($c >= 20 && count($rates) === 1) ? ($size - $i) * 8 / ($f[3] * 1000) : 0;
}

/** M4A/MP4: صندوق moov في أول الملف أو في آخره */
function sada_dur_mp4($url, $b, $size) {
    $at = 0;
    for ($k = 0; $k < 12 && $at + 8 <= $size; $k++) {
        if ($at + 16 > strlen($b)) {
            $p = sada_dur_part($url, $at, 65536);
            if (!$p) return 0;
            $head = $p[0];
        } else {
            $head = substr($b, $at);
        }
        $len  = unpack('N', substr($head, 0, 4))[1];
        $type = substr($head, 4, 4);
        if ($len === 1 && strlen($head) >= 16) { $q = unpack('N2', substr($head, 8, 8)); $len = $q[1] * 4294967296 + $q[2]; }
        if ($type === 'moov') {
            $m = strpos($head, 'mvhd');
            if ($m === false || strlen($head) < $m + 36) return 0;
            if (ord($head[$m + 4]) === 1) { $v = unpack('Nscale/Nhi/Nlo', substr($head, $m + 24, 12)); $d = $v['hi'] * 4294967296 + $v['lo']; }
            else { $v = unpack('Nscale/Ndur', substr($head, $m + 16, 8)); $d = $v['dur']; }
            return $v['scale'] > 0 ? $d / $v['scale'] : 0;
        }
        if ($len < 8) return 0;
        $at += $len;
    }
    return 0;
}

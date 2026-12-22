<?php
/**
 * إعدادات جوجل: الإذاعة ← إعدادات جوجل.
 * صفحة مستقلة لحفظ مفتاح Google Drive API وتفعيله/تعطيله للموقع كله.
 * المفتاح يُستعمل في لوحة التحكم فقط (الاستيراد وإضافة الصوت) ولا يظهر للزوار أبدًا.
 */
if (!defined('ABSPATH')) exit;

const SADA_GKEY_OPT    = 'sada_drive_api_key';   // نفس الاسم القديم، فلا يضيع مفتاح محفوظ سابقًا
const SADA_GENABLE_OPT = 'sada_google_enabled';
const SADA_GPUB_OPT    = 'sada_drive_api_key_public';   // مفتاح المتصفح (يظهر في رابط البث بالصفحة)

/* تنبيه واضح للمدير: مفتاح الخادم موجود ولا يوجد مفتاح متصفح.
   منذ 1.22.21 لم يعد مفتاح الخادم يُطبع في صفحات الموقع (كان مكشوفًا للزوار)، فيبثّ المشغّل بالروابط العامة،
   وهذه قد يرفضها درايف فيظهر مشغّل درايف المضمّن بدل مشغّل القالب. الحل: مفتاح متصفح مقيّد بنطاق الموقع */
function sada_google_needs_browser_key() {
    return function_exists('sada_google_key') && sada_google_key() !== '' && sada_google_public_key() === '';
}

add_action('admin_notices', function () {
    if (!current_user_can('manage_options') || !sada_google_needs_browser_key()) return;
    $s = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($s && $s->id === 'customize') return;
    $url  = admin_url('admin.php?page=sada-google-settings#api_key_public');
    $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    echo '<div class="notice notice-warning"><p><strong>المشغّل الخاص يحتاج «مفتاح المتصفح».</strong> '
        . 'بدونه يبثّ الصوت من روابط درايف العامة، وقد يرفضها درايف فيظهر مشغّل درايف بدل مشغّل القالب. '
        . '<a href="' . esc_url($url) . '">أضف مفتاح المتصفح</a></p>'
        . '<p class="description">الأسرع: الصق نفس مفتاحك الحالي في حقل «مفتاح المتصفح» (يعود كما كان: المفتاح ظاهر في الصفحة). '
        . 'الأفضل: مفتاح جديد من Google Cloud مقيّد بنطاق موقعك (' . esc_html((string) $host) . ') ومحصور في Google Drive API.</p></div>';
});

add_action('admin_menu', function () {
    add_submenu_page(
        'sada-home',
        'إعدادات جوجل',
        'إعدادات جوجل',
        'manage_options',
        'sada-google-settings',
        'sada_google_settings_page'
    );
});

/** المفتاح الفعّال (فارغ إن كان معطّلًا أو غير موجود). يمكن تعريفه أيضًا في wp-config.php: define('SADA_GOOGLE_API_KEY','...'); */
function sada_google_key() {
    if (defined('SADA_GOOGLE_API_KEY') && SADA_GOOGLE_API_KEY) return (string) SADA_GOOGLE_API_KEY;
    $key = (string) get_option(SADA_GKEY_OPT, '');
    if ($key === '') return '';
    // مفتاح محفوظ قبل هذه الصفحة (لا يوجد خيار تفعيل) يُعدّ مفعّلًا
    $en = get_option(SADA_GENABLE_OPT, null);
    return ($en === null || $en === '1') ? $key : '';
}

/** مفتاح المتصفح لبث الصوت من درايف في صفحات الموقع. فارغ = بث عام بلا مفتاح. إن لم يُحدَّد يُستعمل المفتاح الأول.
 *  يظهر في الصفحة، فالأفضل مفتاح مقيَّد بنطاق الموقع (HTTP referrers) ومحصور في Drive API. */
function sada_google_public_key() {
    if (defined('SADA_GOOGLE_API_KEY_PUBLIC') && SADA_GOOGLE_API_KEY_PUBLIC) return (string) SADA_GOOGLE_API_KEY_PUBLIC;
    $k = trim((string) get_option(SADA_GPUB_OPT, ''));
    if ($k !== '') {
        $en = get_option(SADA_GENABLE_OPT, null);
        return ($en === null || $en === '1') ? $k : '';
    }
    return ''; /* مفتاح الخادم لا يُطبع في صفحات الموقع أبدًا: بلا مفتاح متصفح يُبثّ الصوت بالطريقة العامة */
}

function sada_google_mask($key) {
    $n = strlen($key);
    return $n > 8 ? substr($key, 0, 4) . str_repeat('•', 12) . substr($key, -4) : str_repeat('•', $n);
}

/** خيارات الطلب إلى جوجل: نرسل عنوان الموقع كـ Referer ليعمل مع المفاتيح المقيّدة بـ HTTP referrers */
function sada_google_http_args($timeout = 15) {
    return ['timeout' => $timeout, 'headers' => ['Referer' => home_url('/')]];
}

/** ملف درايف حقيقي من محتوى الموقع لاختبار المفتاح كما سيستعمله المشغّل: [رقم الملف, العنوان] أو null */
function sada_google_sample_file() {
    $ids = get_posts([
        'post_type' => ['episode', 'mushaf_track'], 'post_status' => 'publish', 'posts_per_page' => 30,
        'fields' => 'ids', 'no_found_rows' => true, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_sada_audio',
    ]);
    foreach ($ids as $pid) {
        $d = function_exists('sada_drive_id_from_url') ? sada_drive_id_from_url((string) get_post_meta($pid, '_sada_audio', true)) : '';
        if ($d !== '') return [$d, get_the_title($pid)];
    }
    return null;
}

/** سبب رفض جوجل بلغة مفهومة: [النوع, الرسالة]. النوع: key (مشكلة في المفتاح) | file (المفتاح سليم والمشكلة في الملف) | quota | other */
function sada_google_explain($code, $body) {
    $reasons = [];
    $err = (is_array($body) && isset($body['error']) && is_array($body['error'])) ? $body['error'] : [];
    foreach (($err['errors'] ?? []) as $e) if (!empty($e['reason'])) $reasons[] = (string) $e['reason'];
    foreach (($err['details'] ?? []) as $d) if (!empty($d['reason'])) $reasons[] = (string) $d['reason'];
    if (!empty($err['status'])) $reasons[] = (string) $err['status'];
    $raw = (string) ($err['message'] ?? ('HTTP ' . $code));
    $has = function ($list) use ($reasons, $raw) {
        foreach ($list as $x) {
            if (in_array($x, $reasons, true) || stripos($raw, $x) !== false) return true;
        }
        return false;
    };
    if ($has(['keyInvalid', 'API_KEY_INVALID', 'API key not valid'])) {
        return ['key', 'المفتاح غير صالح أو محذوف من Google Cloud. انسخه من جديد كاملًا.'];
    }
    if ($has(['accessNotConfigured', 'SERVICE_DISABLED', 'has not been used', 'is disabled'])) {
        return ['key', 'Google Drive API غير مفعّلة في مشروع هذا المفتاح. فعّلها من Google Cloud ← APIs & Services ← Library ← Google Drive API، ثم انتظر دقائق.'];
    }
    if ($has(['API_KEY_HTTP_REFERRER_BLOCKED', 'ipRefererBlocked', 'refererNotAllowed', 'referer'])) {
        return ['key', 'قيود «Websites» على المفتاح لا تطابق عنوان موقعك. أضف في Application restrictions: ' . untrailingslashit(home_url('/')) . '/*'];
    }
    if ($has(['API_KEY_SERVICE_BLOCKED', 'are blocked'])) {
        return ['key', 'المفتاح مقيّد بخدمات أخرى. أضف «Google Drive API» في API restrictions.'];
    }
    if ($has(['dailyLimitExceeded', 'rateLimitExceeded', 'userRateLimitExceeded', 'quotaExceeded', 'RESOURCE_EXHAUSTED', 'downloadQuotaExceeded'])) {
        return ['quota', 'المفتاح سليم، لكن حصة الاستعمال في جوجل منتهية مؤقتًا. أعد المحاولة لاحقًا.'];
    }
    if ($has(['insufficientFilePermissions', 'insufficientPermissions', 'notFound', 'NOT_FOUND', 'does not have sufficient permissions', 'File not found'])) {
        return ['file', 'جوجل قبل المفتاح، والرفض يخص الملف نفسه (غير مشارك أو غير موجود).'];
    }
    return ['other', $raw];
}

/** يختبر مفتاحًا كما سيستعمله المشغّل: يقرأ بيانات ملف درايف حقيقي من محتوى الموقع.
 *  يعيد نصًّا عند النجاح، أو WP_Error برسالة عربية تشرح السبب والحل. */
function sada_google_test_key($key) {
    $sample = sada_google_sample_file();
    $url = $sample
        ? add_query_arg(['fields' => 'id,name', 'supportsAllDrives' => 'true', 'key' => rawurlencode($key)], 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($sample[0]))
        : add_query_arg(['pageSize' => 1, 'fields' => 'files(id)', 'key' => rawurlencode($key)], 'https://www.googleapis.com/drive/v3/files');
    $res = wp_remote_get($url, sada_google_http_args(15));
    if (is_wp_error($res)) return new WP_Error('net', 'تعذّر الاتصال بجوجل من الخادم: ' . $res->get_error_message());
    $code = (int) wp_remote_retrieve_response_code($res);
    $body = json_decode(wp_remote_retrieve_body($res), true);
    if ($code === 200) {
        return $sample ? sprintf('يعمل ✓ (قرأ ملف «%s» من محتوى موقعك)', $sample[1]) : 'يعمل ✓';
    }
    list($kind, $msg) = sada_google_explain($code, $body);
    if ($kind === 'file') {
        /* بلا ملف حقيقي يكون الاختبار طلب «قائمة الملفات»، وجوجل يرفضه دائمًا لمفتاح بلا مستخدم: هذا متوقع والمفتاح سليم */
        if (!$sample) return 'سليم ✓ (قبله جوجل؛ لا توجد حلقة من درايف لاختبار ملف حقيقي)';
        return new WP_Error('file', sprintf('المفتاح سليم، لكن ملف «%s» غير مشارك «لأي شخص لديه الرابط» في درايف أو محذوف، فلن يعمل في المشغّل.', $sample[1]));
    }
    if ($kind === 'quota') return $msg;
    return new WP_Error($kind, $msg);
}

/** يختبر المفتاحين المحفوظين ويعيد [نوع التنبيه, النص] */
function sada_google_test_all() {
    $parts = [];
    $bad   = false;
    $srv = (string) get_option(SADA_GKEY_OPT, '');
    if ($srv === '' && defined('SADA_GOOGLE_API_KEY')) $srv = (string) SADA_GOOGLE_API_KEY;
    $pub = trim((string) get_option(SADA_GPUB_OPT, ''));
    if ($srv === '' && $pub === '') return ['error', 'لا يوجد مفتاح محفوظ لاختباره.'];
    if ($srv !== '') {
        $t = sada_google_test_key($srv);
        $bad = $bad || is_wp_error($t);
        $parts[] = 'المفتاح الأول: ' . (is_wp_error($t) ? '✗ ' . $t->get_error_message() : $t);
    }
    if ($pub !== '' && $pub !== $srv) {
        $t = sada_google_test_key($pub);
        $bad = $bad || is_wp_error($t);
        $parts[] = 'مفتاح المتصفح: ' . (is_wp_error($t) ? '✗ ' . $t->get_error_message() : $t);
    } elseif ($pub !== '') {
        $parts[] = 'مفتاح المتصفح: نفس المفتاح الأول';
    } else {
        $parts[] = 'مفتاح المتصفح: غير موجود (قد يظهر مشغّل درايف بدل مشغّل القالب)';
    }
    return [$bad ? 'error' : 'success', implode('  •  ', $parts)];
}

function sada_google_settings_page() {
    if (!current_user_can('manage_options')) return;

    $notice = null; // [type, text]

    if (!empty($_POST['sada_g_action'])) {
        check_admin_referer('sada_google_settings');
        $action = sanitize_key($_POST['sada_g_action']);

        if ($action === 'save') {
            $new = trim(sanitize_text_field(wp_unslash($_POST['api_key'] ?? '')));
            if ($new !== '') {
                if (!preg_match('/^[A-Za-z0-9_\-]{20,80}$/', $new)) {
                    $notice = ['error', 'شكل المفتاح غير صحيح. انسخه كاملًا من Google Cloud (يبدأ عادة بـ AIza).'];
                } else {
                    update_option(SADA_GKEY_OPT, $new, false);
                }
            }
            if (!$notice) {
                $pub = trim(sanitize_text_field(wp_unslash($_POST['api_key_public'] ?? '')));
                if ($pub !== '') {
                    if (preg_match('/^[A-Za-z0-9_\-]{20,80}$/', $pub)) update_option(SADA_GPUB_OPT, $pub, false);
                    else $notice = ['error', 'شكل مفتاح المتصفح غير صحيح.'];
                } elseif (!empty($_POST['clear_public'])) {
                    delete_option(SADA_GPUB_OPT);
                }
            }
            if (!$notice) {
                update_option(SADA_GENABLE_OPT, !empty($_POST['enabled']) ? '1' : '0', false);
                $notice = ['success', 'تم حفظ الإعدادات.'];
                if (!empty($_POST['enabled'])) {
                    $r = sada_google_test_all();
                    $notice = [$r[0] === 'error' ? 'warning' : 'success', 'تم الحفظ. ' . $r[1]];
                }
            }
        } elseif ($action === 'test') {
            $notice = sada_google_test_all();
        } elseif ($action === 'delete') {
            delete_option(SADA_GKEY_OPT);
            delete_option(SADA_GPUB_OPT);
            delete_option(SADA_GENABLE_OPT);
            $notice = ['success', 'تم حذف المفتاح. سيعمل الموقع بدون مفتاح (بالطريقة العامة).'];
        }
    }

    $saved   = (string) get_option(SADA_GKEY_OPT, '');
    $en_opt  = get_option(SADA_GENABLE_OPT, null);
    $enabled = ($saved !== '') && ($en_opt === null || $en_opt === '1');
    $const   = defined('SADA_GOOGLE_API_KEY') && SADA_GOOGLE_API_KEY;
    ?>
    <div class="wrap">
      <h1>إعدادات جوجل</h1>

      <?php if ($notice) : ?>
        <div class="notice notice-<?php echo esc_attr($notice[0]); ?> is-dismissible"><p><?php echo esc_html($notice[1]); ?></p></div>
      <?php endif; ?>

      <?php if ($const) : ?>
        <div class="notice notice-info inline"><p>يوجد مفتاح معرَّف في <code>wp-config.php</code> وهو الذي يُستعمل حاليًا، ويتقدّم على المحفوظ هنا.</p></div>
      <?php endif; ?>

      <p>
        الحالة:
        <?php if ($const || $enabled) : ?>
          <strong style="color:#00a32a">● مفعّل</strong>
        <?php elseif ($saved !== '') : ?>
          <strong style="color:#dba617">● محفوظ لكنه معطّل</strong>
        <?php else : ?>
          <strong style="color:#d63638">● لا يوجد مفتاح</strong>
        <?php endif; ?>
      </p>

      <form method="post" autocomplete="off">
        <?php wp_nonce_field('sada_google_settings'); ?>
        <input type="hidden" name="sada_g_action" value="save">
        <table class="form-table" role="presentation">
          <tr>
            <th><label for="api_key">مفتاح Google API</label></th>
            <td>
              <input type="password" id="api_key" name="api_key" class="regular-text" style="direction:ltr"
                     autocomplete="new-password" placeholder="<?php echo $saved !== '' ? esc_attr(sada_google_mask($saved)) . ' (اتركه فارغًا للإبقاء عليه)' : 'AIza...'; ?>">
              <button type="button" class="button" onclick="var i=document.getElementById('api_key');i.type=i.type==='password'?'text':'password'">إظهار / إخفاء</button>
              <p class="description">يُستعمل لجلب أسماء الملفات من درايف بدقة أعلى. يجب تفعيل <strong>Google Drive API</strong> في مشروعك، وأن تكون الملفات/المجلدات مشاركة «لأي شخص لديه الرابط».</p>
            </td>
          </tr>
          <tr>
            <th><label for="api_key_public">مفتاح المتصفح (لتشغيل الصوت)</label></th>
            <td>
              <input type="text" id="api_key_public" name="api_key_public" class="regular-text" style="direction:ltr" autocomplete="off"
                     placeholder="<?php echo get_option(SADA_GPUB_OPT) ? esc_attr(sada_google_mask((string) get_option(SADA_GPUB_OPT))) . ' (اتركه فارغًا للإبقاء عليه)' : 'اختياري: AIza...'; ?>">
              <label style="margin-inline-start:8px"><input type="checkbox" name="clear_public" value="1"> إزالته</label>
              <p class="description">يبثّ المشغّل المخصص الصوت من درايف عبر Drive API (أسرع وأوثق)، وتُقرأ مدة الحلقة تلقائيًا. <strong>هذا المفتاح يظهر في صفحة الموقع</strong>، فاجعله مقيَّدًا بنطاق موقعك (HTTP referrers) ومحصورًا في Drive API. إن تُرك فارغًا يُبثّ الصوت بالطريقة العامة بلا مفتاح (المفتاح الأول لا يُستعمل في صفحات الموقع أبدًا)، وقد يرفضها درايف فيظهر مشغّل درايف بدل مشغّل القالب.</p>
              <details style="margin-top:8px"><summary>كيف أنشئ مفتاح متصفح مقيّدًا بموقعي؟</summary>
                <ol style="margin-top:6px">
                  <li>افتح <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud ← APIs &amp; Services ← Credentials</a> في نفس مشروع المفتاح الحالي.</li>
                  <li>Create credentials ← API key.</li>
                  <li>عدّل المفتاح: <strong>Application restrictions</strong> ← Websites، وأضف: <code style="direction:ltr;display:inline-block"><?php echo esc_html(untrailingslashit(home_url('/'))); ?>/*</code></li>
                  <li><strong>API restrictions</strong> ← Restrict key ← <strong>Google Drive API</strong> فقط، ثم Save.</li>
                  <li>الصق المفتاح هنا واحفظ، ثم امسح كاش الموقع إن وُجد.</li>
                </ol>
                <p class="description">المفتاح المقيّد بهذا الشكل لا يعمل من أي موقع آخر حتى لو نُسخ من مصدر الصفحة.</p>
              </details>
            </td>
          </tr>
          <tr>
            <th>التفعيل</th>
            <td>
              <label><input type="checkbox" name="enabled" value="1" <?php checked($saved === '' ? true : $enabled); ?>> تفعيل المفتاح على الموقع</label>
              <p class="description">عند التعطيل يبقى المفتاح محفوظًا لكن لا يُستعمل، ويعمل الموقع بالطريقة العامة بدون مفتاح.</p>
            </td>
          </tr>
        </table>
        <?php submit_button('حفظ الإعدادات', 'primary', 'submit', false); ?>
      </form>

      <?php if ($saved !== '' || $const || get_option(SADA_GPUB_OPT)) : ?>
        <form method="post" style="display:inline-block;margin-top:12px">
          <?php wp_nonce_field('sada_google_settings'); ?>
          <input type="hidden" name="sada_g_action" value="test">
          <?php submit_button('اختبار المفتاحين', 'secondary', 'submit', false); ?>
        </form>
        <?php if ($saved !== '') : ?>
        <form method="post" style="display:inline-block;margin-top:12px;margin-inline-start:8px"
              onsubmit="return confirm('حذف المفتاح نهائيًا؟');">
          <?php wp_nonce_field('sada_google_settings'); ?>
          <input type="hidden" name="sada_g_action" value="delete">
          <?php submit_button('حذف المفتاح', 'delete', 'submit', false); ?>
        </form>
        <?php endif; ?>
      <?php endif; ?>

      <hr>
      <p class="description">🔒 المفتاح الأول يُستعمل من الخادم فقط ولا يصل للزوار. أما مفتاح المتصفح فيظهر في رابط تشغيل الصوت، لذلك قيّده بنطاق موقعك.</p>
    </div>
    <?php
}

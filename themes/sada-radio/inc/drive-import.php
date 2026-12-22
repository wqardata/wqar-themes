<?php
/**
 * استيراد حلقات من مجلد Google Drive.
 * الخطوة الثانية لرابط مجلد في «الإذاعة ← إضافة»: جدول بالملفات يُراجَع ثم يُستورد دفعة واحدة
 */
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=episode',
        'استيراد من درايف',
        'استيراد من درايف',
        'manage_options',
        'sada-drive-import',
        'sada_drive_page'
    );
});

/* ---------- أدوات ---------- */

function sada_drive_folder_id($input) {
    $input = trim((string) $input);
    if (preg_match('#/folders/([A-Za-z0-9_-]{10,})#', $input, $m)) return $m[1];
    if (preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $input, $m)) return $m[1];
    if (preg_match('#^[A-Za-z0-9_-]{15,}$#', $input)) return $input;
    return '';
}

function sada_drive_is_audio($name, $mime = '') {
    if ($mime && strpos($mime, 'audio/') === 0) return true;
    return (bool) preg_match('/\.(mp3|m4a|wav|ogg|oga|aac|flac|opus|wma)$/i', $name);
}

function sada_drive_audio_url($file_id) {
    return 'https://drive.google.com/uc?export=download&id=' . $file_id;
}

/* ---------- جلب القائمة عبر Google Drive API (يحتاج مفتاحًا) ---------- */

function sada_drive_list_api($folder_id, $key) {
    $files = [];
    $token = '';
    $guard = 0;
    do {
        $args = [
            'q'        => rawurlencode("'" . $folder_id . "' in parents and trashed = false"),
            'fields'   => rawurlencode('nextPageToken,files(id,name,mimeType)'),
            'pageSize' => 1000,
            'orderBy'  => 'name',
            'key'      => rawurlencode($key),
        ];
        if ($token) $args['pageToken'] = rawurlencode($token);

        $res = wp_remote_get(add_query_arg($args, 'https://www.googleapis.com/drive/v3/files'), function_exists('sada_google_http_args') ? sada_google_http_args(30) : ['timeout' => 30]);
        if (is_wp_error($res)) return $res;

        $code = wp_remote_retrieve_response_code($res);
        $body = json_decode(wp_remote_retrieve_body($res), true);
        if ($code !== 200 || !is_array($body)) {
            $msg = (is_array($body) && isset($body['error']['message'])) ? $body['error']['message'] : ('HTTP ' . $code);
            return new WP_Error('drive_api', $msg);
        }
        foreach (($body['files'] ?? []) as $f) {
            if (sada_drive_is_audio($f['name'], $f['mimeType'] ?? '')) {
                $files[] = ['id' => $f['id'], 'name' => $f['name']];
            }
        }
        $token = $body['nextPageToken'] ?? '';
    } while ($token && ++$guard < 20);

    return $files;
}

/* ---------- جلب القائمة بدون مفتاح (من صفحة العرض المضمّنة للمجلد) ---------- */

function sada_drive_parse_embedded($html) {
    $files = [];
    if (!preg_match_all('#id="entry-([A-Za-z0-9_-]+)"#', $html, $m, PREG_OFFSET_CAPTURE)) return $files;
    $n = count($m[0]);
    for ($i = 0; $i < $n; $i++) {
        $start = $m[0][$i][1];
        $end   = ($i + 1 < $n) ? $m[0][$i + 1][1] : strlen($html);
        $chunk = substr($html, $start, $end - $start);
        if (strpos($chunk, '/folders/') !== false) continue; // مجلد فرعي
        if (!preg_match('#class="flip-entry-title">(.*?)</div>#s', $chunk, $t)) continue;
        $name = trim(html_entity_decode(wp_strip_all_tags($t[1]), ENT_QUOTES, 'UTF-8'));
        if ($name === '' || !sada_drive_is_audio($name)) continue;
        $files[] = ['id' => $m[1][$i][0], 'name' => $name];
    }
    return $files;
}

function sada_drive_list_scrape($folder_id) {
    $res = wp_remote_get(
        'https://drive.google.com/embeddedfolderview?id=' . rawurlencode($folder_id),
        ['timeout' => 30, 'user-agent' => 'Mozilla/5.0 (compatible; WordPress)']
    );
    if (is_wp_error($res)) return $res;
    $code = wp_remote_retrieve_response_code($res);
    if ($code !== 200) {
        return new WP_Error('drive_scrape', 'تعذر فتح المجلد (HTTP ' . $code . '). تأكد أن مشاركته "أي شخص لديه الرابط".');
    }
    return sada_drive_parse_embedded(wp_remote_retrieve_body($res));
}

function sada_drive_list($folder_id, $api_key = '') {
    $api_error = null;
    $files = null;

    if ($api_key) {
        $r = sada_drive_list_api($folder_id, $api_key);
        if (is_wp_error($r)) $api_error = $r; else $files = $r;
    }
    if ($files === null || !$files) {
        $r = sada_drive_list_scrape($folder_id);
        if (!is_wp_error($r) && $r) {
            $files = $r;
        } elseif ($files === null) {
            if ($api_error) {
                return new WP_Error('drive', 'رفض Google المفتاح: ' . $api_error->get_error_message());
            }
            return is_wp_error($r) ? $r : [];
        }
    }
    usort($files, function ($a, $b) { return strnatcasecmp($a['name'], $b['name']); });
    return $files;
}

/* ---------- الصفحة ---------- */

function sada_drive_page() {
    if (!current_user_can('manage_options')) return;

    $folder   = '';
    $files    = null;
    $error    = '';
    $done     = null;
    $saved_key = function_exists('sada_google_key') ? sada_google_key() : '';

    if (!empty($_POST['sada_action'])) {
        $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
        /* يقبل نموذج الاستيراد نفسه، أو صفحة «الإذاعة ← إضافة» التي ترسل رابط المجلد إليه */
        if (!wp_verify_nonce($nonce, 'sada_drive') && !wp_verify_nonce($nonce, 'sada_add')) wp_die('انتهت صلاحية الصفحة. ارجع وأعد المحاولة.', '', ['response' => 403]);
        $action = sanitize_key($_POST['sada_action']);

        if ($action === 'fetch') {
            $folder = sanitize_text_field(wp_unslash($_POST['folder'] ?? ''));
            $fid = sada_drive_folder_id($folder);
            if (!$fid) {
                $error = 'لم أتعرف على رابط المجلد. انسخه من درايف: كليك يمين على المجلد ← مشاركة ← نسخ الرابط.';
            } else {
                $r = sada_drive_list($fid, $saved_key);
                if (is_wp_error($r))      $error = $r->get_error_message();
                elseif (!$r)              $error = 'لم أجد ملفات صوتية في هذا المجلد. تأكد أن مشاركته "أي شخص لديه الرابط" وأن به ملفات mp3 أو m4a، أو فعّل مفتاح API من الأصوات ← إعدادات جوجل.';
                else                      $files = $r;
            }
        }

        if ($action === 'import') {
            $rows   = json_decode(wp_unslash($_POST['payload'] ?? ''), true);
            $status = (($_POST['status'] ?? '') === 'draft') ? 'draft' : 'publish';
            $created = 0; $skipped = 0;
            if (is_array($rows)) {
                $n    = count($rows);
                $base = current_time('timestamp');
                foreach ($rows as $i => $row) {
                    $fid   = preg_replace('/[^A-Za-z0-9_-]/', '', $row['id'] ?? '');
                    $title = sanitize_text_field($row['title'] ?? '');
                    $url   = esc_url_raw($row['url'] ?? '');
                    if ($title === '' || ($url === '' && $fid === '')) continue;
                    if ($url === '') $url = sada_drive_audio_url($fid);

                    if ($fid) {
                        $exists = get_posts([
                            'post_type' => 'episode', 'post_status' => 'any', 'posts_per_page' => 1,
                            'meta_key' => '_sada_drive_id', 'meta_value' => $fid, 'fields' => 'ids',
                        ]);
                        if ($exists) { $skipped++; continue; }
                    }
                    // الصفوف الأخيرة تأخذ تاريخًا أحدث، فتظهر الحلقات الأحدث أولًا
                    $date = date('Y-m-d H:i:s', $base - ($n - $i));
                    $pid = wp_insert_post([
                        'post_type'     => 'episode',
                        'post_status'   => $status,
                        'post_title'    => $title,
                        'post_author'   => get_current_user_id(),
                        'post_date'     => $date,
                        'post_date_gmt' => get_gmt_from_date($date),
                    ]);
                    if (is_wp_error($pid) || !$pid) continue;
                    update_post_meta($pid, '_sada_audio', $url);
                    update_post_meta($pid, '_sada_program', sanitize_text_field($row['program'] ?? ''));
                    update_post_meta($pid, '_sada_duration', sanitize_text_field($row['duration'] ?? ''));
                    if ($fid) update_post_meta($pid, '_sada_drive_id', $fid);
                    $created++;
                }
            }
            $done = [$created, $skipped];
        }
    }
    ?>
    <div class="wrap">
      <h1>استيراد أصوات من مجلد درايف</h1>

      <?php if ($error) : ?>
        <div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div>
      <?php endif; ?>

      <?php if ($done) : ?>
        <div class="notice notice-success"><p>
          تم إنشاء <strong><?php echo (int) $done[0]; ?></strong> صوتًا<?php if ($done[1]) : ?>، وتخطي <strong><?php echo (int) $done[1]; ?></strong> لأنها مستوردة سابقًا<?php endif; ?>.
          <a href="<?php echo esc_url(admin_url('edit.php?post_type=episode')); ?>">عرض الأصوات</a>
        </p></div>
      <?php endif; ?>

      <?php if ($files === null) : ?>
        <p>الصق رابط مجلد درايف (مشاركته: <strong>أي شخص لديه الرابط ← مشاهد</strong>)، وسيظهر لك جدول بالملفات تعدّله قبل الاستيراد.</p>
        <form method="post">
          <?php wp_nonce_field('sada_drive'); ?>
          <input type="hidden" name="sada_action" value="fetch">
          <table class="form-table" role="presentation">
            <tr>
              <th><label for="folder">رابط المجلد</label></th>
              <td><input type="text" id="folder" name="folder" class="large-text" style="direction:ltr" placeholder="https://drive.google.com/drive/folders/..." value="<?php echo esc_attr($folder); ?>" required></td>
            </tr>
            <tr>
              <th>مفتاح Google API</th>
              <td>
                <?php if ($saved_key) : ?>
                  <span style="color:#00a32a">● مفعّل</span>
                <?php else : ?>
                  <span style="color:#996800">● غير مفعّل (سيُستعمل الجلب العام بدون مفتاح)</span>
                <?php endif; ?>
                — <a href="<?php echo esc_url(admin_url('admin.php?page=sada-google-settings')); ?>">إدارة المفتاح من إعدادات جوجل</a>
              </td>
            </tr>
          </table>
          <?php submit_button('جلب الملفات', 'primary', 'submit', false); ?>
        </form>

      <?php else : ?>
        <p>وجدت <strong><?php echo count($files); ?></strong> ملفًا صوتيًا. عدّل العناوين والروابط كما تشاء، وألغِ تحديد ما لا تريده.</p>
        <form method="post" id="sada-import-form">
          <?php wp_nonce_field('sada_drive'); ?>
          <input type="hidden" name="sada_action" value="import">
          <input type="hidden" name="payload" id="sada-payload">

          <p>
            <label>اسم البرنامج لكل الأصوات:
              <input type="text" id="sada-prog-all" class="regular-text">
            </label>
            <button type="button" class="button" id="sada-prog-apply">تطبيق على الكل</button>
          </p>

          <table class="widefat striped" style="max-width:1200px">
            <thead>
              <tr>
                <th style="width:30px"><input type="checkbox" id="sada-check-all" checked></th>
                <th style="width:36px">#</th>
                <th>العنوان</th>
                <th>رابط الصوت</th>
                <th style="width:150px">البرنامج</th>
                <th style="width:90px">المدة</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($files as $i => $f) :
                  $title = preg_replace('/\.[^.]+$/', '', $f['name']); ?>
                <tr data-id="<?php echo esc_attr($f['id']); ?>">
                  <td><input type="checkbox" class="on" checked></td>
                  <td><?php echo (int) ($i + 1); ?></td>
                  <td><input type="text" class="title large-text" value="<?php echo esc_attr($title); ?>"></td>
                  <td><input type="text" class="url large-text" style="direction:ltr" value="<?php echo esc_attr(sada_drive_audio_url($f['id'])); ?>"></td>
                  <td><input type="text" class="program" style="width:100%"></td>
                  <td><input type="text" class="duration" style="width:100%" placeholder="24 دقيقة"></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <p style="margin-top:16px">
            <label>حالة الأصوات:
              <select name="status">
                <option value="publish">نشر مباشرة</option>
                <option value="draft">مسودة (أراجعها أولًا)</option>
              </select>
            </label>
            <?php submit_button('استيراد المحدد', 'primary', 'submit', false); ?>
            <a href="<?php echo esc_url(sada_add_url('audio')); ?>" class="button">رجوع</a>
          </p>
        </form>

        <script>
        (function () {
          var form = document.getElementById('sada-import-form');
          var all  = document.getElementById('sada-check-all');
          all.addEventListener('change', function () {
            form.querySelectorAll('tbody .on').forEach(function (c) { c.checked = all.checked; });
          });
          document.getElementById('sada-prog-apply').addEventListener('click', function () {
            var v = document.getElementById('sada-prog-all').value;
            form.querySelectorAll('.program').forEach(function (i) { i.value = v; });
          });
          /* المدة تلقائيًا: يقرؤها المتصفح من بيانات الملف الصوتي (عبر Drive API إن وُجد مفتاح) بالتتابع صفًّا صفًّا */
          var KEY = <?php echo wp_json_encode(function_exists('sada_google_public_key') ? sada_google_public_key() : ''); ?>;
          function human(sec) {
            sec = Math.round(sec);
            if (sec < 60) return sec + ' ثانية';
            var h = Math.floor(sec / 3600), m = Math.round((sec % 3600) / 60);
            if (m === 60) { h++; m = 0; }
            if (!h) return m + ' دقيقة';
            var hs = h === 1 ? 'ساعة' : (h === 2 ? 'ساعتان' : h + ' ساعات');
            return m ? hs + ' و' + m + ' ' + (m === 2 ? 'دقيقتان' : (m <= 10 ? 'دقائق' : 'دقيقة')) : hs;
          }
          function probe(src, cb) {
            var a = new Audio(), done = false, t;
            function fin(v) { if (done) return; done = true; clearTimeout(t); a.removeAttribute('src'); try { a.load(); } catch (e) {} cb(v); }
            t = setTimeout(function () { fin(0); }, 10000);
            a.preload = 'metadata';
            a.addEventListener('loadedmetadata', function () { fin(isFinite(a.duration) && a.duration > 0 ? a.duration : 0); });
            a.addEventListener('error', function () { fin(0); });
            a.src = src;
          }
          var rowsEls = [].slice.call(form.querySelectorAll('tbody tr'));
          (function next(i) {
            if (i >= rowsEls.length) return;
            var tr = rowsEls[i], inp = tr.querySelector('.duration'), id = tr.dataset.id;
            if (!inp || inp.value) { next(i + 1); return; }
            inp.placeholder = '…';
            var srcs = (KEY ? ['https://www.googleapis.com/drive/v3/files/' + id + '?alt=media&key=' + encodeURIComponent(KEY)] : [])
              .concat(['https://drive.usercontent.google.com/download?id=' + id + '&export=download&confirm=t']);
            (function t(k) {
              if (k >= srcs.length) { inp.placeholder = '24 دقيقة'; next(i + 1); return; }
              probe(srcs[k], function (sec) { if (sec > 0) { if (!inp.value) inp.value = human(sec); next(i + 1); } else t(k + 1); });
            })(0);
          })(0);
          form.addEventListener('submit', function () {
            var rows = [];
            form.querySelectorAll('tbody tr').forEach(function (tr) {
              if (!tr.querySelector('.on').checked) return;
              rows.push({
                id: tr.dataset.id,
                title: tr.querySelector('.title').value,
                url: tr.querySelector('.url').value,
                program: tr.querySelector('.program').value,
                duration: tr.querySelector('.duration').value
              });
            });
            document.getElementById('sada-payload').value = JSON.stringify(rows);
          });
        })();
        </script>
      <?php endif; ?>
    </div>
    <?php
}

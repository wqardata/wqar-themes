/* صفحة «الإذاعة ← إضافة»: صوت أو سورة، برابط ملف (إضافة مباشرة) أو مجلد (جدول استيراد) من درايف */
(function () {
  'use strict';

  var cfg = window.sadaAdd || {};
  var $ = function (id) { return document.getElementById(id); };
  var form = $('sada-add-form'), url = $('sada-url'), name = $('sada-name'), dur = $('sada-dur'),
      status = $('sada-status'), fields = $('sada-fields'), submit = $('sada-submit'),
      actionIn = $('sada-action'), fetchIn = $('sada-fetch'), folderIn = $('sada-folder'),
      note = $('sada-folder-note'), reciter = $('sada-reciter');
  if (!form || !url || !name || !dur || !fields || !submit) return;

  var seq = 0, timer = 0, mode = '';   // mode: '' | file | folder
  var canImport = !!cfg.canImport;

  function kind() {
    var r = form.querySelector('input[name="sada_kind"]:checked');
    return r && r.value === 'surah' ? 'surah' : 'audio';
  }

  function driveId(u) {
    if (!/^https?:\/\/(drive|docs)\.google\.com\//i.test(u) && !/^https?:\/\/drive\.usercontent\.google\.com\//i.test(u)) return '';
    var m = u.match(/\/d\/([\w-]{10,})/) || u.match(/[?&]id=([\w-]{10,})/);
    return m ? m[1] : '';
  }
  function isFolder(u) {
    return /^https?:\/\/drive\.google\.com\//i.test(u) && (/\/folders\/[\w-]{10,}/.test(u) || /embeddedfolderview/.test(u));
  }

  function nameFromUrl(u) {
    try {
      var last = u.split(/[?#]/)[0].split('/').pop();
      return decodeURIComponent(last).replace(/\.[^.]+$/, '').replace(/[_]+/g, ' ').trim();
    } catch (e) { return ''; }
  }

  /* 24 دقيقة / 45 ثانية / ساعة و5 دقائق */
  function humanDuration(sec) {
    sec = Math.round(sec);
    if (sec < 60) return sec + ' ثانية';
    var h = Math.floor(sec / 3600), m = Math.round((sec % 3600) / 60);
    if (m === 60) { h++; m = 0; }
    if (!h) return m + ' دقيقة';
    var hs = h === 1 ? 'ساعة' : (h === 2 ? 'ساعتان' : h + ' ساعات');
    if (!m) return hs;
    return hs + ' و' + m + ' ' + (m === 2 ? 'دقيقتان' : (m <= 10 ? 'دقائق' : 'دقيقة'));
  }

  function setStatus(text, kindOf) {
    status.textContent = text;
    status.style.color = kindOf === 'ok' ? '#00a32a' : (kindOf === 'err' ? '#b32d2e' : '');
  }

  /* الصفوف تظهر بحسب: ملف/مجلد (sada-file) وصوت/سورة (sada-audio / sada-surah) */
  function layout() {
    var k = kind();
    [].forEach.call(fields.querySelectorAll('.sada-file, .sada-audio, .sada-surah'), function (el) {
      var show = true;
      if (el.classList.contains('sada-file') && mode !== 'file') show = false;
      if (el.classList.contains('sada-audio') && k !== 'audio') show = false;
      if (el.classList.contains('sada-surah') && k !== 'surah') show = false;
      el.hidden = !show;
    });
    fields.hidden = !mode;

    var folder = mode === 'folder';
    actionIn.value = k === 'surah' ? 'sada_add_surah' : 'sada_add_audio';
    actionIn.disabled = folder;
    fetchIn.disabled = !folder;
    folderIn.disabled = !folder;
    /* setAttribute لا form.action: في النموذج حقل اسمه action يحجب الخاصية */
    form.setAttribute('action', folder ? (k === 'surah' ? cfg.importS : cfg.importA) : cfg.post);
    submit.value = folder ? 'جلب ملفات المجلد ←' : (k === 'surah' ? 'إضافة السورة' : 'إضافة الصوت');

    if (note) {
      note.hidden = !folder;
      note.textContent = !folder ? '' : (canImport
        ? 'رابط مجلد: ستظهر صفحة بجدول ملفاته الصوتية، تعدّل فيه العناوين' + (k === 'surah' ? '' : ' والبرامج والمدد') + ' وتختار ما تريد، ثم تستورده دفعة واحدة' + (k === 'surah' ? ' للقارئ المختار.' : '.')
        : 'استيراد مجلد كامل متاح لمدير الموقع فقط. أضف الملفات واحدًا واحدًا بروابطها، أو اطلب من المدير استيراد المجلد.');
    }
    refreshSubmit();
  }

  function refreshSubmit() {
    var needRec = kind() === 'surah' && !(reciter && parseInt(reciter.value, 10) > 0);
    var u = url.value.trim();
    if (mode === 'folder') submit.disabled = !canImport || needRec;
    else if (mode === 'file') submit.disabled = !/^https?:\/\//i.test(u) || !name.value.trim() || needRec;
    else submit.disabled = true;
  }

  /* المدة: يقرؤها المتصفح من بيانات الملف الصوتي نفسه، دون تحميله كاملًا */
  function probe(src, cb) {
    var a = new Audio(), done = false;
    function finish(v) {
      if (done) return;
      done = true;
      clearTimeout(t);
      a.removeAttribute('src');
      try { a.load(); } catch (e) {}
      cb(v);
    }
    var t = setTimeout(function () { finish(0); }, 10000);
    a.preload = 'metadata';
    a.addEventListener('loadedmetadata', function () {
      finish(isFinite(a.duration) && a.duration > 0 ? a.duration : 0);
    });
    a.addEventListener('error', function () { finish(0); });
    a.src = src;
  }

  function lookup() {
    var u = url.value.trim(), my = ++seq;
    if (!/^https?:\/\//i.test(u)) {
      mode = '';
      setStatus(u ? 'الصق رابطًا كاملًا يبدأ بـ https://' : '', u ? 'err' : '');
      layout();
      return;
    }

    if (isFolder(u)) {
      mode = 'folder';
      setStatus(canImport ? 'رابط مجلد ✓' : 'هذا رابط مجلد.', canImport ? 'ok' : 'err');
      layout();
      return;
    }

    mode = 'file';
    var id = driveId(u);
    name.value = '';
    dur.value = '';
    layout();
    setStatus('جارٍ جلب الاسم والمدة…', '');

    var nameDone = false, durDone = false, nameErr = '';

    function finishAll() {
      if (my !== seq || !nameDone || !durDone) return;
      refreshSubmit();
      var missing = [];
      if (!name.value.trim()) missing.push('الاسم');
      if (!dur.value.trim()) missing.push('المدة');
      if (!missing.length) { setStatus('تم جلب الاسم والمدة ✓ راجعهما ثم اضغط «إضافة».', 'ok'); return; }
      setStatus('تعذّر جلب ' + missing.join(' و') + '، اكتبه يدويًا.' + (nameErr ? ' ' + nameErr : ''), 'err');
    }

    /* الاسم: من الخادم (عبر Drive API إن وُجد مفتاح، وإلا من صفحة الملف العامة) */
    if (id) {
      var fd = new FormData();
      fd.append('action', 'sada_drive_info');
      fd.append('nonce', cfg.nonce || '');
      fd.append('url', u);
      fetch(cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (my !== seq) return;
          if (j && j.success && j.data && j.data.name) { if (!name.value) name.value = j.data.name; }
          else nameErr = (j && j.data && j.data.message) || '';
        })
        .catch(function () {})
        .then(function () { nameDone = true; finishAll(); });
    } else {
      name.value = nameFromUrl(u);
      nameDone = true;
    }

    /* المدة: نجرّب عدة روابط بالترتيب حتى ينجح أحدها */
    var srcs = id ? (cfg.key ? ['https://www.googleapis.com/drive/v3/files/' + id + '?alt=media&key=' + encodeURIComponent(cfg.key)] : []).concat([
      'https://drive.usercontent.google.com/download?id=' + id + '&export=download&confirm=t',
      'https://drive.google.com/uc?export=download&confirm=t&id=' + id,
      'https://drive.google.com/uc?export=download&id=' + id
    ]) : [u];

    (function tryNext(i) {
      if (my !== seq) return;
      if (i >= srcs.length) { durDone = true; finishAll(); return; }
      probe(srcs[i], function (sec) {
        if (my !== seq) return;
        if (sec > 0) { if (!dur.value) dur.value = humanDuration(sec); durDone = true; finishAll(); }
        else tryNext(i + 1);
      });
    })(0);
  }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(lookup, 400);
  }

  url.addEventListener('input', schedule);
  url.addEventListener('paste', function () { clearTimeout(timer); setTimeout(lookup, 50); });
  name.addEventListener('input', refreshSubmit);
  if (reciter) reciter.addEventListener('change', refreshSubmit);

  /* تبديل صوت/سورة: الرابط يبقى، والحقول تتبدّل، ويُحدَّث الرابط في شريط العنوان ليبقى الاختيار عند التحديث */
  [].forEach.call(form.querySelectorAll('input[name="sada_kind"]'), function (r) {
    r.addEventListener('change', function () {
      layout();
      try {
        var q = new URL(location.href);
        q.searchParams.set('type', kind());
        ['sada_msg', 'pid'].forEach(function (p) { q.searchParams.delete(p); });
        history.replaceState(null, '', q.toString());
      } catch (e) {}
    });
  });

  form.addEventListener('submit', function (e) {
    if (submit.disabled) { e.preventDefault(); return; }
    if (mode === 'folder') folderIn.value = url.value.trim();
  });

  layout();
  if (url.value.trim()) lookup();
})();

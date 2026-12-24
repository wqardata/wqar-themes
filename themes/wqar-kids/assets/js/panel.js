/* لوحة الأقسام العصرية: الإذاعة والأذان والأذكار والإشعارات. بلا مكتبات. */
(function () {
  "use strict";
  var P = window.WKP || {};
  var C = window.WKCore || null;
  var root = document.getElementById("wk-panel");
  if (!root) return;
  root.style.setProperty("--wkp-accent", P.accent || "#087a68");

  /* ───────── أدوات ───────── */
  var esc = function (s) { var d = document.createElement("div"); d.textContent = s == null ? "" : String(s); return d.innerHTML.replace(/"/g, "&quot;").replace(/'/g, "&#39;"); };
  var $ = function (s, r) { return (r || root).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || root).querySelectorAll(s)); };
  var nf = new Intl.NumberFormat("en-US");
  var clone = function (o) { return JSON.parse(JSON.stringify(o)); };
  var uid = function (p) { return p + "-" + Date.now().toString(36) + Math.random().toString(36).slice(2, 6); };
  function call(action, data) {
    var body = new FormData();
    body.append("action", "wk_panel_" + action);
    body.append("_ajax_nonce", P.nonce);
    Object.keys(data || {}).forEach(function (k) { body.append(k, data[k] == null ? "" : data[k]); });
    return fetch(P.ajax, { method: "POST", body: body, credentials: "same-origin" })
      // ردّ ليس JSON (عادةً «-1» أو «0»): انتهت صلاحية الجلسة بعد ترك اللوحة مفتوحة طويلًا، أو انقطع الاتصال.
      .then(function (r) { return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error(t.trim() === "-1" || t.trim() === "0" || r.status === 403 ? "انتهت صلاحية الجلسة. أعد تحميل الصفحة ثم حاول مرة أخرى." : "تعذّر الاتصال بالخادم. حاول بعد قليل."); } }); }, function () { throw new Error("تعذّر الاتصال بالخادم. تحقق من الإنترنت."); })
      .then(function (j) { if (!j || !j.success) throw new Error((j && j.data) || "حدث خطأ غير متوقع."); return j.data; });
  }
  function toast(msg, bad) {
    var t = document.createElement("div");
    t.className = "wkp-toast" + (bad ? " wkp-toast--bad" : "");
    t.setAttribute("role", "status");
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.classList.add("out"); setTimeout(function () { t.remove(); }, 300); }, 2400);
  }
  var ICON = {
    grip: '<circle cx="9" cy="6" r="1.3" fill="currentColor"/><circle cx="15" cy="6" r="1.3" fill="currentColor"/><circle cx="9" cy="12" r="1.3" fill="currentColor"/><circle cx="15" cy="12" r="1.3" fill="currentColor"/><circle cx="9" cy="18" r="1.3" fill="currentColor"/><circle cx="15" cy="18" r="1.3" fill="currentColor"/>',
    play: '<path d="M8 5v14l11-7z" fill="currentColor"/>',
    pause: '<path d="M8 5v14M16 5v14"/>',
    trash: '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    radio: '<circle cx="12" cy="13" r="3"/><path d="M5 19a9 9 0 0 1 0-12M19 7a9 9 0 0 1 0 12"/>',
    moon: '<path d="M12 3a7 7 0 1 0 7 9 5.5 5.5 0 1 1-7-9z"/>',
    mosque: '<path d="M4 21V11l8-6 8 6v10"/><path d="M10 21v-5h4v5"/>',
    bell: '<path d="M6 16V11a6 6 0 1 1 12 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
    undo: '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
    check: '<path d="m5 12 5 5 9-10"/>',
    list: '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
    reset: '<path d="M4 4v6h6"/><path d="M20 12a8 8 0 0 1-14 5.3L4 10"/>',
  };
  var svg = function (k, s) { return '<svg viewBox="0 0 24 24" width="' + (s || 20) + '" height="' + (s || 20) + '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICON[k] + "</svg>"; };
  var PRAYERS = [["fajr", "الفجر"], ["dhuhr", "الظهر"], ["asr", "العصر"], ["maghrib", "المغرب"], ["isha", "العشاء"]];
  var prayerName = function (id) { var p = PRAYERS.find(function (x) { return x[0] === id; }); return p ? p[1] : id; };
  function driveAudio(id) {
    return P.driveKey
      ? "https://www.googleapis.com/drive/v3/files/" + encodeURIComponent(id) + "?alt=media&supportsAllDrives=true&key=" + encodeURIComponent(P.driveKey)
      : "https://drive.usercontent.google.com/download?id=" + encodeURIComponent(id) + "&export=download&confirm=t";
  }
  function driveId(u) {
    u = String(u || "").trim();
    var m = u.match(/\/(?:file\/)?d\/([A-Za-z0-9_-]{10,})/) || u.match(/[?&]id=([A-Za-z0-9_-]{10,})/);
    if (m) return m[1];
    return /^[A-Za-z0-9_-]{20,}$/.test(u) ? u : "";
  }

  /* مكوّنات صغيرة */
  function sw(key, on, label, hint) {
    return '<label class="wkp-switch"><input type="checkbox" data-k="' + key + '"' + (on ? " checked" : "") + '><span class="wkp-switch__ui"></span><span class="wkp-switch__text"><b>' + esc(label) + "</b>" + (hint ? "<small>" + esc(hint) + "</small>" : "") + "</span></label>";
  }
  function stepper(key, val, min, max, unit) {
    return '<div class="wkp-step" data-step="' + key + '" data-min="' + min + '" data-max="' + max + '"><button type="button" data-d="-1" aria-label="إنقاص">−</button><output>' + fmtStep(val, unit) + '</output><button type="button" data-d="1" aria-label="زيادة">+</button><input type="hidden" data-k="' + key + '" value="' + val + '" data-unit="' + (unit || "") + '"></div>';
  }
  function fmtStep(v, unit) {
    v = Number(v) || 0;
    if (unit === "adj") return v === 0 ? "في وقته" : "\u2066" + (v > 0 ? "+" : "−") + nf.format(Math.abs(v)) + "\u2069 د";
    if (unit === "min") return v === 0 ? "بلا" : nf.format(v) + " د";
    if (unit === "x") return "\u2066×" + nf.format(v) + "\u2069";
    return nf.format(v);
  }
  /** قراءة/كتابة مسار مثل "prayers.fajr" داخل كائن. */
  function getPath(o, path) { return path.split(".").reduce(function (a, k) { return a == null ? a : a[k]; }, o); }
  function setPath(o, path, v) { var ks = path.split("."), last = ks.pop(); var t = ks.reduce(function (a, k) { return a[k] = a[k] || {}; }, o); t[last] = v; }

  /* ───────── الإطار المشترك: رأس + شريط حفظ + تتبّع التغييرات ───────── */
  var state = P.data ? clone(P.data) : null;
  var saved = state ? JSON.stringify(state) : "";
  var bar;
  function shell(icon, title, sub, body) {
    root.innerHTML =
      '<header class="wkp-head"><span class="wkp-head__ic">' + svg(icon, 26) + '</span><div><h1>' + esc(title) + '</h1><p>' + esc(sub) + "</p></div>" +
      '<a class="wkp-btn wkp-btn--ghost" href="' + esc(P.pageUrl) + '" target="_blank" rel="noopener">' + svg("eye", 18) + "<span>عرض في الموقع</span></a></header>" +
      '<div class="wkp-body">' + body + "</div>" +
      (state ? '<footer class="wkp-bar"><span class="wkp-bar__msg" data-msg>لا توجد تغييرات</span><span class="wkp-gap"></span>' +
        '<button type="button" class="wkp-btn wkp-btn--ghost" data-undo disabled>' + svg("undo", 18) + '<span>تراجع</span></button>' +
        '<button type="button" class="wkp-btn wkp-btn--primary" data-save disabled>' + svg("check", 18) + "<span>حفظ</span></button></footer>" : "");
    bar = $(".wkp-bar");
    if (bar) {
      $("[data-save]").addEventListener("click", save);
      $("[data-undo]").addEventListener("click", function () { state = JSON.parse(saved); render(); });
      window.addEventListener("beforeunload", function (e) { if (dirty()) { e.preventDefault(); e.returnValue = ""; } });
    }
  }
  function dirty() { return state && JSON.stringify(state) !== saved; }
  function changed() {
    if (!bar) return;
    var d = dirty();
    $("[data-save]").disabled = !d;
    $("[data-undo]").disabled = !d;
    $("[data-msg]").textContent = d ? "لديك تغييرات غير محفوظة" : "لا توجد تغييرات";
    bar.classList.toggle("is-dirty", d);
  }
  function save() {
    var b = $("[data-save]");
    b.disabled = true;
    call("save", { section: P.section, data: JSON.stringify(state) }).then(function (clean) {
      state = clean;
      saved = JSON.stringify(clean);
      toast("حُفظت التغييرات.");
      render();
    }).catch(function (e) { toast(e.message, true); b.disabled = false; });
  }
  /** يربط كل [data-k] بمساره في state (مفاتيح، نصوص، أرقام، قوائم منسدلة) ومُعدّلات الخطوات. */
  function bindInputs(scope, base, after) {
    $$("[data-k]", scope).forEach(function (el) {
      var path = (base ? base + "." : "") + el.dataset.k;
      var ev = el.type === "checkbox" || el.tagName === "SELECT" ? "change" : "input";
      el.addEventListener(ev, function () {
        var v = el.type === "checkbox" ? el.checked : el.type === "number" || el.type === "range" || el.type === "hidden" && el.dataset.unit !== undefined ? Number(el.value) : el.value;
        setPath(state, path, v);
        changed();
        if (after) after(path, v);
      });
    });
    $$("[data-step]", scope).forEach(function (w) {
      var input = $("input", w), out = $("output", w), min = Number(w.dataset.min), max = Number(w.dataset.max);
      $$("button", w).forEach(function (b) {
        b.addEventListener("click", function () {
          var v = Math.min(max, Math.max(min, Number(input.value) + Number(b.dataset.d)));
          input.value = v;
          out.textContent = fmtStep(v, input.dataset.unit);
          input.dispatchEvent(new Event("input"));
        });
      });
    });
  }
  /** سحب وإفلات لإعادة الترتيب: الصفوف [data-i] داخل القائمة، والمقبض [data-grip]. */
  function sortable(list, arr, redraw) {
    var from = null;
    $$("[data-i]", list).forEach(function (row) {
      var grip = $("[data-grip]", row);
      grip.addEventListener("pointerdown", function () { row.draggable = true; });
      row.addEventListener("dragstart", function (e) { from = Number(row.dataset.i); row.classList.add("is-drag"); e.dataTransfer.effectAllowed = "move"; });
      row.addEventListener("dragend", function () { row.draggable = false; row.classList.remove("is-drag"); $$(".is-over", list).forEach(function (x) { x.classList.remove("is-over"); }); });
      row.addEventListener("dragover", function (e) { e.preventDefault(); row.classList.add("is-over"); });
      row.addEventListener("dragleave", function () { row.classList.remove("is-over"); });
      row.addEventListener("drop", function (e) {
        e.preventDefault();
        var to = Number(row.dataset.i);
        if (from === null || from === to) return;
        var item = arr.splice(from, 1)[0];
        arr.splice(to, 0, item);
        from = null;
        changed();
        redraw();
      });
      grip.addEventListener("keydown", function (e) {
        var i = Number(row.dataset.i), j = e.key === "ArrowUp" ? i - 1 : e.key === "ArrowDown" ? i + 1 : -1;
        if (j < 0 || j >= arr.length) return;
        e.preventDefault();
        var item = arr.splice(i, 1)[0];
        arr.splice(j, 0, item);
        changed();
        redraw();
        var g = $('[data-i="' + j + '"] [data-grip]', list);
        if (g) g.focus();
      });
    });
  }

  /* ───────── الإذاعة (بنفس ترتيب RadioTab في الموقع القديم) ───────── */
  var radioMode = "link", radioEditing = null, radioFound = [];
  ICON.up = '<path d="M6 15l6-6 6 6"/>';
  ICON.down = '<path d="M6 9l6 6 6-6"/>';
  ICON.edit = '<path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/>';
  function renderRadio() {
    var r = state;
    shell("radio", "الإذاعة", "أناشيد من درايف تُشغَّل مباشرة في صفحة الإذاعة.",
      '<section class="wkp-card"><h2>ضبط تشغيل الإذاعة</h2><div class="wkp-switches wkp-switches--col">' +
        sw("loop", r.loop, "تكرار القائمة", "عند التفعيل تستمر الإذاعة في التشغيل بلا توقف، وعند الإلغاء تتوقف بعد آخر نشيد.") +
        sw("shuffle", r.shuffle, "ترتيب عشوائي", "عند التفعيل يتغيّر الترتيب في كل مرة تُفتح فيها صفحة الإذاعة، وعند الإلغاء تُشغَّل بترتيب القائمة أدناه.") +
        sw("autoplay", r.autoplay, "تشغيل تلقائي", "قد تمنع بعض المتصفحات، وخاصة على الجوال، التشغيل التلقائي حتى يلمس الزائر الصفحة. عند الإلغاء تنتظر الإذاعة ضغط زر التشغيل.") +
      "</div></section>" +
      '<section class="wkp-card"><h2>أناشيد الإذاعة <span class="wkp-count" data-count></span></h2>' +
        '<p class="wkp-hint" style="margin:-6px 0 12px">الملفات تُشغَّل مباشرة من درايف، فيجب أن تكون مشاركة «أي شخص لديه الرابط – مشاهد».</p>' +
        '<div class="wkp-tabs wkp-tabs--sm" role="tablist" aria-label="طريقة إضافة النشيد">' +
          '<button type="button" role="tab" data-mode="link" aria-selected="' + (radioMode === "link") + '">🔗 رابط ملف درايف</button>' +
          '<button type="button" role="tab" data-mode="folder" aria-selected="' + (radioMode === "folder") + '">📁 مجلد درايف</button></div>' +
        '<div data-addbox></div><p class="wkp-hint" data-addmsg role="status"></p>' +
        '<ul class="wkp-rd" data-list></ul>' +
        '<button type="button" class="wkp-btn wkp-addbtn" data-blank>' + svg("plus", 18) + "<span>سطر فارغ (إدخال يدوي)</span></button>" +
      "</section>");
    bindInputs($(".wkp-card"));
    var list = $("[data-list]"), msg = $("[data-addmsg]");
    var say = function (t) { msg.textContent = t || ""; };

    function draw() {
      $("[data-count]").textContent = nf.format(r.items.length);
      if (!r.items.length) { list.innerHTML = '<li class="wkp-empty">لا أناشيد بعد. أضف نشيدًا من الرابط أو من مجلد.</li>'; return; }
      list.innerHTML = r.items.map(function (it, i) {
        var dv = String(it.drive || "").trim(), bad = !!dv && !driveId(dv) && !/^[A-Za-z0-9_-]{10,}$/.test(dv), open = radioEditing === it.id, n = nf.format(i + 1);
        return '<li class="wkp-rd-row' + (open ? " is-open" : "") + '" data-i="' + i + '"><div class="wkp-rd-line"><span class="wkp-rd-n">' + n + "</span>" +
          '<div class="wkp-rd-info"><strong>' + esc(String(it.title || "").trim() || "بدون عنوان") + "</strong>" + (bad ? '<small class="wkp-bad">رابط غير صالح</small>' : "") + "</div>" +
          '<div class="wkp-rd-acts">' +
            '<button type="button" class="wkp-ib" data-a="up" title="رفع" aria-label="رفع النشيد ' + n + '"' + (i === 0 ? " disabled" : "") + ">" + svg("up", 20) + "</button>" +
            '<button type="button" class="wkp-ib" data-a="down" title="خفض" aria-label="خفض النشيد ' + n + '"' + (i === r.items.length - 1 ? " disabled" : "") + ">" + svg("down", 20) + "</button>" +
            '<button type="button" class="wkp-ib' + (open ? " on" : "") + '" data-a="edit" title="تعديل" aria-label="تعديل النشيد ' + n + '" aria-pressed="' + open + '">' + svg("edit", 20) + "</button>" +
            '<button type="button" class="wkp-ib wkp-ib--danger" data-a="del" title="حذف" aria-label="حذف النشيد ' + n + '">' + svg("trash", 20) + "</button></div></div>" +
          (open ? '<div class="wkp-rd-edit"><input data-f="title" value="' + esc(it.title) + '" maxlength="120" placeholder="عنوان النشيد" aria-label="عنوان النشيد ' + n + '">' +
            '<input data-f="drive" dir="ltr" value="' + esc(it.drive) + '" placeholder="https://drive.google.com/file/d/…/view" aria-label="رابط درايف للنشيد ' + n + '">' +
            (bad ? '<p class="wkp-bad" role="alert">لم أفهم هذا الرابط: انسخ رابط الملف من درايف (مشاركة ← نسخ الرابط).</p>' : "") + "</div>" : "") + "</li>";
      }).join("");
    }
    list.addEventListener("click", function (e) {
      var b = e.target.closest("[data-a]"); if (!b) return;
      var i = Number(b.closest("[data-i]").dataset.i), it = r.items[i];
      if (b.dataset.a === "up" && i > 0) { r.items.splice(i - 1, 0, r.items.splice(i, 1)[0]); }
      else if (b.dataset.a === "down" && i < r.items.length - 1) { r.items.splice(i + 1, 0, r.items.splice(i, 1)[0]); }
      else if (b.dataset.a === "edit") { radioEditing = radioEditing === it.id ? null : it.id; draw(); var f = $(".wkp-rd-edit input", list); if (f) f.focus(); return; }
      else if (b.dataset.a === "del") { r.items.splice(i, 1); }
      changed(); draw();
      var again = $('[data-i="' + (b.dataset.a === "up" ? i - 1 : i + 1) + '"] [data-a="' + b.dataset.a + '"]', list); if (again && !again.disabled) again.focus();
    });
    list.addEventListener("input", function (e) {
      var inp = e.target.closest("[data-f]"); if (!inp) return;
      var i = Number(inp.closest("[data-i]").dataset.i);
      r.items[i][inp.dataset.f] = inp.dataset.f === "drive" ? (driveId(inp.value) || inp.value.trim()) : inp.value;
      changed();
      var row = inp.closest("[data-i]"), strong = $(".wkp-rd-info strong", row);
      if (inp.dataset.f === "title") strong.textContent = inp.value.trim() || "بدون عنوان";
    });
    list.addEventListener("change", function (e) { if (e.target.closest('[data-f="drive"]')) draw(); });

    function addBox() {
      var box = $("[data-addbox]");
      $$("[data-mode]").forEach(function (t) { t.setAttribute("aria-selected", String(t.dataset.mode === radioMode)); });
      say("");
      if (radioMode === "link") {
        box.innerHTML = '<div class="wkp-add"><input type="text" dir="ltr" placeholder="https://drive.google.com/file/d/…/view" aria-label="رابط ملف درايف" data-url><button type="button" class="wkp-btn" data-addlink>＋ إضافة</button></div>' +
          '<p class="wkp-hint">يُجلب اسم الملف تلقائيًا ويمكنك تعديله بعد الإضافة.</p>';
        var inp = $("[data-url]", box), btn = $("[data-addlink]", box);
        var go = function () {
          var id = driveId(inp.value);
          if (!id) { say("الرابط لا يبدو رابط ملف من درايف."); return; }
          btn.disabled = true; btn.textContent = "جارٍ الإضافة…";
          call("drive", { url: inp.value }).then(function (res) { return res.title; }).catch(function () { return ""; }).then(function (title) {
            r.items.push({ id: uid("n"), title: title || "نشيد " + nf.format(r.items.length + 1), drive: id });
            changed(); draw(); inp.value = ""; say("أُضيف النشيد. لا تنسَ الحفظ."); btn.disabled = false; btn.textContent = "＋ إضافة"; inp.focus();
          });
        };
        btn.addEventListener("click", go);
        inp.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); go(); } });
        return;
      }
      box.innerHTML = '<div class="wkp-add"><input type="text" dir="ltr" placeholder="https://drive.google.com/drive/folders/…" aria-label="رابط مجلد درايف" data-furl><button type="button" class="wkp-btn" data-read>عرض أناشيد المجلد</button></div>' +
        '<label class="wkp-check"><input type="checkbox" data-deep> تضمين المجلدات الفرعية</label>' +
        '<p class="wkp-hint">يجب أن يكون المجلد مشاركًا «أي شخص لديه الرابط – مشاهد». تُعرض الملفات الصوتية فقط (mp3 وm4a وwav وغيرها).</p><div data-found></div>';
      var fbtn = $("[data-read]", box);
      fbtn.addEventListener("click", function () {
        fbtn.disabled = true; fbtn.textContent = "جارٍ القراءة…"; say("");
        call("folder", { url: $("[data-furl]", box).value, deep: $("[data-deep]", box).checked ? "1" : "" }).then(function (rows) {
          radioFound = rows.map(function (x) { return { id: x.id, title: x.title, exists: x.exists, on: !x.exists }; });
          drawFound();
          if (!rows.length) say("لا توجد ملفات صوتية في هذا المجلد.");
        }).catch(function (err) { say(err.message); }).then(function () { fbtn.disabled = false; fbtn.textContent = "عرض أناشيد المجلد"; });
      });
      function drawFound() {
        var f = $("[data-found]", box);
        if (!radioFound.length) { f.innerHTML = ""; return; }
        var picked = radioFound.filter(function (x) { return x.on; }).length;
        f.innerHTML = '<div class="wkp-found-bar"><button type="button" class="wkp-btn wkp-btn--sm" data-all>تحديد الكل</button><button type="button" class="wkp-btn wkp-btn--sm" data-none>إلغاء التحديد</button><small>المحدَّد: ' + nf.format(picked) + "</small></div>" +
          '<ul class="wkp-found">' + radioFound.map(function (x, i) {
            return '<li><input type="checkbox" data-pick="' + i + '"' + (x.on ? " checked" : "") + ' aria-label="إضافة ' + esc(x.title) + '"><div><input data-ftitle="' + i + '" value="' + esc(x.title) + '" maxlength="120" aria-label="العنوان">' + (x.exists ? '<small>موجود في الإذاعة</small>' : "") + "</div></li>";
          }).join("") + "</ul>" +
          '<button type="button" class="wkp-btn wkp-btn--primary" data-addpicked' + (picked ? "" : " disabled") + ">＋ إضافة المحدَّد (" + nf.format(picked) + ") إلى الإذاعة</button>";
        $("[data-all]", f).addEventListener("click", function () { radioFound.forEach(function (x) { x.on = !x.exists; }); drawFound(); });
        $("[data-none]", f).addEventListener("click", function () { radioFound.forEach(function (x) { x.on = false; }); drawFound(); });
        $$("[data-pick]", f).forEach(function (c) { c.addEventListener("change", function () { radioFound[Number(c.dataset.pick)].on = c.checked; drawFound(); }); });
        $$("[data-ftitle]", f).forEach(function (c) { c.addEventListener("input", function () { radioFound[Number(c.dataset.ftitle)].title = c.value; }); });
        $("[data-addpicked]", f).addEventListener("click", function () {
          var add = radioFound.filter(function (x) { return x.on; });
          add.forEach(function (x) { r.items.push({ id: uid("n"), title: x.title, drive: x.id }); x.exists = true; x.on = false; });
          changed(); draw(); drawFound(); say("أُضيف " + nf.format(add.length) + " نشيد. لا تنسَ الحفظ.");
        });
      }
      drawFound();
    }
    $$("[data-mode]").forEach(function (t) { t.addEventListener("click", function () { radioMode = t.dataset.mode; addBox(); }); });
    $("[data-blank]").addEventListener("click", function () {
      var it = { id: uid("n"), title: "", drive: "" };
      r.items.push(it); radioEditing = it.id; changed(); draw();
      var f = $(".wkp-rd-edit input", list); if (f) f.focus();
    });
    addBox();
    draw();
  }

  /* ───────── الأذكار ───────── */
  var adhkarTab = "morning";
  function boundaryEditor(path, b, label) {
    return '<div class="wkp-bound" data-bound="' + path + '"><p class="wkp-bound__label">' + esc(label) + "</p>" +
      '<div class="wkp-seg"><button type="button" data-mode="prayer" aria-pressed="' + (b.mode === "prayer") + '">نسبةً إلى صلاة</button><button type="button" data-mode="clock" aria-pressed="' + (b.mode === "clock") + '">ساعة ثابتة</button></div>' +
      (b.mode === "prayer"
        ? '<div class="wkp-chips">' + PRAYERS.map(function (p) { return '<button type="button" data-prayer="' + p[0] + '" aria-pressed="' + (b.prayer === p[0]) + '">' + p[1] + "</button>"; }).join("") + "</div>" +
          '<div class="wkp-inline-row"><span>الإزاحة</span>' + stepper(path + ".offsetMin", b.offsetMin, -180, 180, "adj") + "</div>"
        : '<label class="wkp-inline-row"><span>الساعة</span><input type="time" data-k="' + path + '.time" value="' + esc(b.time) + '"></label>') + "</div>";
  }
  function renderAdhkar() {
    var a = state, k = adhkarTab, items = a[k];
    var kindLabel = k === "morning" ? "الصباح" : "المساء";
    shell("moon", "الأذكار", "تنبيه الأذكار في وقتها، وقارئ بعدّاد للتكرار.",
      '<div class="wkp-tabs" role="tablist">' + [["morning", "أذكار الصباح"], ["evening", "أذكار المساء"]].map(function (t) { return '<button type="button" role="tab" data-tab="' + t[0] + '" aria-selected="' + (k === t[0]) + '">' + t[1] + "</button>"; }).join("") + "</div>" +
      '<div class="wkp-split"><div class="wkp-col">' +
        '<section class="wkp-card"><div class="wkp-card__head"><h2>أذكار ' + kindLabel + ' <span class="wkp-count">' + nf.format(items.length) + '</span></h2><button type="button" class="wkp-btn wkp-btn--ghost wkp-btn--sm" data-restore>' + svg("reset", 18) + "<span>الأذكار الافتراضية</span></button></div>" +
          '<ol class="wkp-dhikrs" data-list></ol><button type="button" class="wkp-btn wkp-addbtn" data-add>' + svg("plus", 18) + "<span>إضافة ذكر</span></button></section></div>" +
      '<aside class="wkp-col wkp-col--side">' +
        '<section class="wkp-card"><h2>التنبيه</h2><div class="wkp-switches">' + sw("enabled", a.enabled, "تفعيل الأذكار", "التنبيه والقارئ في الموقع") + sw(k + "Enabled", a[k + "Enabled"], "أذكار " + kindLabel) + "</div>" +
          '<label class="wkp-field"><span>نص التنبيه</span><input data-k="' + k + 'Text" value="' + esc(a[k + "Text"]) + '" maxlength="120"></label>' +
          '<div class="wkp-bubble-prev"><p>' + esc(a[k + "Text"]) + '</p><div><span>اقرأها الآن</span><span>قلتها</span><span>لاحقًا</span></div></div></section>' +
        '<section class="wkp-card"><h2>وقت الظهور</h2>' + boundaryEditor(k + "Start", a[k + "Start"], "يبدأ") + boundaryEditor(k + "End", a[k + "End"], "ينتهي") + "</section>" +
      "</aside></div>");
    bindInputs($(".wkp-body"), "", function (path) {
      if (path === k + "Text") $(".wkp-bubble-prev p").textContent = a[k + "Text"];
    });
    $$("[data-tab]").forEach(function (b) { b.addEventListener("click", function () { adhkarTab = b.dataset.tab; render(); }); });
    $$("[data-bound]").forEach(function (box) {
      var path = box.dataset.bound;
      $$("[data-mode]", box).forEach(function (b) { b.addEventListener("click", function () { setPath(state, path + ".mode", b.dataset.mode); changed(); render(); }); });
      $$("[data-prayer]", box).forEach(function (b) { b.addEventListener("click", function () { setPath(state, path + ".prayer", b.dataset.prayer); changed(); $$("[data-prayer]", box).forEach(function (x) { x.setAttribute("aria-pressed", String(x === b)); }); }); });
    });
    $("[data-restore]").addEventListener("click", function () {
      if (!confirm("استبدال أذكار " + kindLabel + " الحالية بالأذكار الافتراضية؟")) return;
      a[k] = clone(P.defaults[k]); changed(); render();
    });
    var list = $("[data-list]");
    function grow(t) { t.style.height = "auto"; t.style.height = t.scrollHeight + "px"; }
    function draw() {
      list.innerHTML = items.map(function (d, i) {
        return '<li class="wkp-dhikr" data-i="' + i + '"><div class="wkp-dhikr__top"><button type="button" class="wkp-grip" data-grip aria-label="اسحب لإعادة الترتيب، أو استعمل الأسهم">' + svg("grip", 18) + "</button>" +
          '<span class="wkp-num">' + nf.format(i + 1) + '</span><span class="wkp-gap"></span>' +
          '<div class="wkp-inline-row"><span>التكرار</span>' + stepper("x", d.repeat, 1, 1000, "x") + "</div>" +
          '<button type="button" class="wkp-icon wkp-icon--danger" data-del aria-label="حذف">' + svg("trash", 18) + "</button></div>" +
          '<textarea class="wkp-quran" rows="2" data-f="text" placeholder="نص الذكر">' + esc(d.text) + "</textarea>" +
          '<input class="wkp-inline wkp-inline--sub" data-f="note" value="' + esc(d.note) + '" placeholder="ملاحظة: الفضل أو المصدر (اختياري)"></li>';
      }).join("") || '<li class="wkp-empty">لا توجد أذكار. أضف ذكرًا أو استعد الافتراضية.</li>';
      $(".wkp-count").textContent = nf.format(items.length);
      $$("[data-i]", list).forEach(function (row) {
        var i = Number(row.dataset.i);
        $$("[data-f]", row).forEach(function (inp) {
          if (inp.tagName === "TEXTAREA") grow(inp);
          inp.addEventListener("input", function () { items[i][inp.dataset.f] = inp.value; if (inp.tagName === "TEXTAREA") grow(inp); changed(); });
        });
        var st = $("[data-step]", row), si = $("input", st);
        $$("button", st).forEach(function (b) {
          b.addEventListener("click", function () {
            var v = Math.min(1000, Math.max(1, Number(si.value) + Number(b.dataset.d)));
            si.value = v; $("output", st).textContent = fmtStep(v, "x"); items[i].repeat = v; changed();
          });
        });
        $("[data-del]", row).addEventListener("click", function () { items.splice(i, 1); changed(); draw(); });
      });
      sortable(list, items, draw);
    }
    $("[data-add]").addEventListener("click", function () {
      items.push({ id: uid("d"), text: "", repeat: 1, note: "", audio: "" });
      changed(); draw();
      var t = $$("textarea", list).pop(); if (t) t.focus();
    });
    draw();
  }

  /* ───────── الأذان ───────── */
  function todayTimes() {
    if (!C) return {};
    var c = null;
    try { c = JSON.parse(localStorage.getItem("wk-coords") || "null"); } catch (e) {}
    if (!c || typeof c.lat !== "number") c = (C.approxFromTimezone && C.approxFromTimezone()) || C.FALLBACK_COORDS;
    var now = new Date(), out = {};
    var start = new Date(now); start.setHours(0, 0, 0, 0);
    C.slotsAround(now, c.lat, c.lng).forEach(function (s) { if (s.at >= start && s.at < new Date(start.getTime() + 864e5)) out[s.id] = s.at; });
    return out;
  }
  var tf = new Intl.DateTimeFormat("ar-EG-u-nu-latn", { hour: "numeric", minute: "2-digit" });
  function renderAdhan() {
    var a = state, times = todayTimes();
    var timeOf = function (id) { var t = times[id]; return t ? tf.format(new Date(t.getTime() + (a.adjust[id] || 0) * 60000)) : "—"; };
    shell("mosque", "الأذان والمواقيت", "نافذة الأذان في وقت كل صلاة، وتنبيه قبلها.",
      '<section class="wkp-card"><div class="wkp-switches">' +
        sw("enabled", a.enabled, "نافذة الأذان", "تظهر للزوار في وقت كل صلاة مفعّلة") +
        sw("remind", a.remind, "التنبيه قبل الأذان", "فقاعة «اقتربت الصلاة» قبل الموعد") +
        sw("closable", a.closable, "زر إغلاق للزائر") +
        sw("adminShow", a.adminShow, "إظهارها للمشرفين أيضًا") + "</div></section>" +
      '<section class="wkp-prayers">' + PRAYERS.map(function (p) {
        var id = p[0];
        return '<article class="wkp-prayer' + (a.prayers[id] ? "" : " is-off") + '" data-p="' + id + '"><header><h3>' + p[1] + '</h3><label class="wkp-switch wkp-switch--mini"><input type="checkbox" data-k="prayers.' + id + '"' + (a.prayers[id] ? " checked" : "") + ' aria-label="تفعيل ' + p[1] + '"><span class="wkp-switch__ui"></span></label></header>' +
          '<p class="wkp-prayer__time" data-time="' + id + '">' + timeOf(id) + "</p>" +
          '<div class="wkp-inline-row"><span>تقديم/تأخير</span>' + stepper("adjust." + id, a.adjust[id] || 0, -30, 30, "adj") + "</div>" +
          '<div class="wkp-inline-row"><span>تنبيه قبله</span>' + stepper("remindMin." + id, a.remindMin[id] || 0, 0, 60, "min") + "</div></article>";
      }).join("") + "</section>" +
      '<p class="wkp-hint wkp-hint--center">المواعيد المعروضة تقريبية لموقعك الحالي؛ في الموقع تُحسب لكل زائر حسب موقعه.</p>' +
      '<div class="wkp-split"><div class="wkp-col">' +
        '<section class="wkp-card"><h2>النافذة</h2>' +
          '<label class="wkp-field"><span>النص <em>{prayer} = اسم الصلاة</em></span><input data-k="text" value="' + esc(a.text) + '"></label>' +
          '<div class="wkp-inline-row"><span>العدّ التنازلي حتى الإقامة</span>' + stepper("countdownMin", a.countdownMin, 1, 60, "min") + "</div>" +
          '<label class="wkp-field"><span>نص التنبيه <em>{prayer} الصلاة، {min} الدقائق</em></span><input data-k="remindText" value="' + esc(a.remindText) + '"></label>' +
          '<label class="wkp-field"><span>صورة مسجد مخصّصة <em>اختياري</em></span><input dir="ltr" data-k="imageUrl" value="' + esc(a.imageUrl) + '" placeholder="https://…"></label></section>' +
        '<section class="wkp-card"><h2>الصوت</h2>' +
          '<div class="wkp-audio"><label class="wkp-field"><span>صوت التكبيرات</span><input dir="ltr" data-k="audioUrl" value="' + esc(a.audioUrl) + '"></label><button type="button" class="wkp-play wkp-play--lg" data-try="audioUrl" aria-label="تجربة">' + svg("play", 18) + "</button></div>" +
          '<div class="wkp-audio"><label class="wkp-field"><span>أذان الفجر <em>فارغ = صوت التكبيرات</em></span><input dir="ltr" data-k="fajrAudioUrl" value="' + esc(a.fajrAudioUrl) + '"></label><button type="button" class="wkp-play wkp-play--lg" data-try="fajrAudioUrl" aria-label="تجربة">' + svg("play", 18) + "</button></div>" +
          '<label class="wkp-field"><span>مستوى الصوت <output data-vol>' + nf.format(a.volume) + '%</output></span><input type="range" min="0" max="100" data-k="volume" value="' + a.volume + '"></label></section>' +
        '<section class="wkp-card"><div class="wkp-card__head"><h2>توجيه الوالدين</h2><button type="button" class="wkp-btn wkp-btn--ghost wkp-btn--sm" data-padd>' + svg("plus", 18) + "<span>خيار</span></button></div>" +
          '<p class="wkp-hint">خيارات تظهر عند ضغط «توجيه الوالدين» في النافذة. قائمة فارغة = يُخفى الزر.</p><ol class="wkp-list" data-plist></ol></section>' +
      '</div><aside class="wkp-col wkp-col--side"><section class="wkp-card wkp-card--sticky"><h2>معاينة النافذة</h2><div class="wkp-adhan" data-prev></div></section></aside></div>');
    bindInputs($(".wkp-body"), "", function (path) {
      var m = path.match(/^(prayers|adjust)\.(\w+)/);
      if (m) {
        $('[data-time="' + m[2] + '"]').textContent = timeOf(m[2]);
        $('[data-p="' + m[2] + '"]').classList.toggle("is-off", !a.prayers[m[2]]);
      }
      if (path === "volume") $("[data-vol]").textContent = nf.format(a.volume) + "%";
      preview();
    });
    var audio = null;
    $$("[data-try]").forEach(function (b) {
      b.addEventListener("click", function () {
        if (audio) { audio.pause(); var same = audio.dataset.k === b.dataset.try; audio = null; $$("[data-try]").forEach(function (x) { x.innerHTML = svg("play", 18); }); if (same) return; }
        var url = a[b.dataset.try] || a.audioUrl;
        if (!url) { toast("لا يوجد ملف صوت.", true); return; }
        audio = new Audio(url.charAt(0) === "/" && url.charAt(1) !== "/" ? url : url);
        audio.dataset.k = b.dataset.try;
        audio.volume = a.volume / 100;
        b.innerHTML = svg("pause", 18);
        audio.play().catch(function () { toast("تعذّر تشغيل الملف.", true); b.innerHTML = svg("play", 18); audio = null; });
        audio.addEventListener("ended", function () { b.innerHTML = svg("play", 18); audio = null; });
      });
    });
    function preview() {
      var sample = "المغرب", mm = a.countdownMin;
      $("[data-prev]").innerHTML = '<img src="' + esc(a.imageUrl || P.mosque) + '" alt=""><p class="wkp-adhan__text">' + esc(String(a.text || "").replace(/\{prayer\}/g, sample)) + "</p>" +
        (mm > 0 ? '<p class="wkp-adhan__count">' + mm + ':00</p><p class="wkp-adhan__sub">حتى إقامة الصلاة</p>' : "") +
        '<div class="wkp-adhan__acts">' + (a.parentOptions.length ? "<span>توجيه الوالدين</span>" : "") + (a.closable ? "<span class=\"is-solid\">إغلاق</span>" : "") + "</div>" +
        (a.remind ? '<div class="wkp-adhan__remind">' + esc(String(a.remindText || "").replace(/\{prayer\}/g, sample).replace(/\{min\}/g, nf.format(a.remindMin.maghrib || 5))) + "</div>" : "");
    }
    var plist = $("[data-plist]");
    function drawP() {
      plist.innerHTML = a.parentOptions.map(function (o, i) {
        return '<li class="wkp-row" data-i="' + i + '"><button type="button" class="wkp-grip" data-grip aria-label="اسحب لإعادة الترتيب، أو استعمل الأسهم">' + svg("grip", 18) + "</button>" +
          '<div class="wkp-row__main"><input class="wkp-inline" data-f="label" value="' + esc(o.label) + '" placeholder="نص الخيار"></div>' +
          '<select data-f="action"><option value="continue"' + (o.action === "continue" ? " selected" : "") + '>يغلق النافذة</option><option value="back"' + (o.action === "back" ? " selected" : "") + ">يرجع للنافذة</option></select>" +
          '<button type="button" class="wkp-icon wkp-icon--danger" data-del aria-label="حذف">' + svg("trash", 18) + "</button></li>";
      }).join("") || '<li class="wkp-empty">بلا خيارات: زر «توجيه الوالدين» مخفي.</li>';
      $$("[data-i]", plist).forEach(function (row) {
        var i = Number(row.dataset.i);
        $$("[data-f]", row).forEach(function (inp) { inp.addEventListener(inp.tagName === "SELECT" ? "change" : "input", function () { a.parentOptions[i][inp.dataset.f] = inp.value; changed(); preview(); }); });
        $("[data-del]", row).addEventListener("click", function () { a.parentOptions.splice(i, 1); changed(); drawP(); preview(); });
      });
      sortable(plist, a.parentOptions, drawP);
    }
    $("[data-padd]").addEventListener("click", function () { a.parentOptions.push({ id: uid("p"), label: "", action: "continue" }); changed(); drawP(); preview(); var x = $$("input", plist).pop(); if (x) x.focus(); });
    drawP();
    preview();
  }

  /* ───────── الإشعارات ───────── */
  var notices = P.notices || [];
  var AUD_ICON = { all: "🌍", guests: "👤", viewers: "⭐", admins: "🛡️" };
  function renderNotices() {
    var auds = P.audiences || {};
    shell("bell", "الإشعارات", "رسائل تظهر في قائمة الجرس أعلى الموقع.",
      '<div class="wkp-split"><div class="wkp-col"><section class="wkp-card"><h2>إشعار جديد</h2>' +
        '<label class="wkp-field"><span>العنوان <em data-c="t">0/80</em></span><input data-n="title" maxlength="80" placeholder="مثال: حلقة جديدة من قصص الأنبياء"></label>' +
        '<label class="wkp-field"><span>النص <em data-c="b">0/500</em></span><textarea data-n="body" rows="3" maxlength="500" placeholder="اختياري"></textarea></label>' +
        '<label class="wkp-field"><span>رابط <em>اختياري</em></span><input data-n="link" dir="ltr" placeholder="https://…"></label>' +
        '<p class="wkp-field"><span>يصل إلى</span></p><div class="wkp-aud">' + Object.keys(auds).filter(function (k) { return k !== "viewers"; /* التسجيل مغلق: لا أعضاء غير المشرفين. الإشعارات القديمة لهذه الفئة تبقى كما هي. */ }).map(function (k, i) { return '<label><input type="radio" name="aud" value="' + k + '"' + (i === 0 ? " checked" : "") + '><span><b>' + AUD_ICON[k] + "</b>" + esc(auds[k]) + "</span></label>"; }).join("") + "</div>" +
        '<div class="wkp-send"><button type="button" class="wkp-btn wkp-btn--primary" data-send>' + svg("bell", 18) + "<span>إرسال الإشعار</span></button></div></section></div>" +
      '<aside class="wkp-col wkp-col--side"><section class="wkp-card"><h2>كما سيظهر في الجرس</h2><div class="wkp-bellprev"><div class="wkp-bellprev__top">' + svg("bell", 18) + "<span>الإشعارات</span></div><article data-np><h3>عنوان الإشعار</h3></article></div></section></aside></div>" +
      '<section class="wkp-card"><h2>الإشعارات المرسلة <span class="wkp-count" data-ncount></span></h2><ol class="wkp-notices" data-nlist></ol></section>');
    var f = function (n) { return $('[data-n="' + n + '"]'); };
    function prev() {
      $('[data-c="t"]').textContent = nf.format(f("title").value.length) + "/80";
      $('[data-c="b"]').textContent = nf.format(f("body").value.length) + "/500";
      $("[data-np]").innerHTML = "<h3>" + esc(f("title").value || "عنوان الإشعار") + "</h3>" + (f("body").value ? "<p>" + esc(f("body").value) + "</p>" : "") + (f("link").value ? "<a>فتح الرابط</a>" : "") + "<time>الآن</time>";
    }
    ["title", "body", "link"].forEach(function (n) { f(n).addEventListener("input", prev); });
    function drawList() {
      $("[data-ncount]").textContent = nf.format(notices.length);
      $("[data-nlist]").innerHTML = notices.map(function (n) {
        return '<li class="wkp-notice"><span class="wkp-aud-chip" title="' + esc(auds[n.audience] || "") + '">' + AUD_ICON[n.audience] + " " + esc(auds[n.audience] || "") + "</span>" +
          '<div><h3>' + esc(n.title) + "</h3>" + (n.body ? "<p>" + esc(n.body) + "</p>" : "") + (n.link ? '<a href="' + esc(n.link) + '" target="_blank" rel="noopener" dir="ltr">' + esc(n.link) + "</a>" : "") + "</div>" +
          '<time>' + new Date(n.at).toLocaleDateString("ar-EG-u-nu-latn", { day: "numeric", month: "long", year: "numeric" }) + "</time>" +
          '<button type="button" class="wkp-icon wkp-icon--danger" data-ndel="' + n.id + '" aria-label="حذف">' + svg("trash", 18) + "</button></li>";
      }).join("") || '<li class="wkp-empty">لم تُرسل إشعارات بعد.</li>';
      $$("[data-ndel]").forEach(function (b) {
        b.addEventListener("click", function () {
          if (!confirm("حذف هذا الإشعار؟ سيختفي من جرس الزوار.")) return;
          call("notice_delete", { id: b.dataset.ndel }).then(function (list) { notices = list; drawList(); toast("حُذف الإشعار."); }).catch(function (e) { toast(e.message, true); });
        });
      });
    }
    $("[data-send]").addEventListener("click", function (e) {
      var btn = e.currentTarget;
      if (!f("title").value.trim()) { toast("اكتب عنوان الإشعار.", true); f("title").focus(); return; }
      btn.disabled = true;
      call("notice_send", { title: f("title").value, body: f("body").value, link: f("link").value, audience: ($('input[name="aud"]:checked') || {}).value || "all" })
        .then(function (list) { notices = list; ["title", "body", "link"].forEach(function (n) { f(n).value = ""; }); prev(); drawList(); toast("أُرسل الإشعار."); })
        .catch(function (err) { toast(err.message, true); })
        .finally(function () { btn.disabled = false; });
    });
    prev();
    drawList();
  }

  function render() {
    var y = window.scrollY;
    ({ radio: renderRadio, adhkar: renderAdhkar, adhan: renderAdhan, notices: renderNotices })[P.section]();
    changed();
    window.scrollTo(0, y);
  }
  render();
})();

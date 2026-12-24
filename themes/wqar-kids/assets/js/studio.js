/* استوديو الفيديو: شبكة الفيديوهات + محرر يجلب البيانات من الرابط. بلا مكتبات. */
(function () {
  "use strict";
  var S = window.WKS || {};
  var root = document.getElementById("wk-studio");
  if (!root) return;
  root.style.setProperty("--wks-accent", S.accent || "#087a68");
  // صورة بديلة إن تعذّر تحميل صورة مصغّرة (ملف خاص أو محذوف).
  root.addEventListener("error", function (e) {
    var img = e.target;
    if (img.tagName === "IMG" && !img.dataset.fb) { img.dataset.fb = "1"; img.src = S.fallbackThumb; }
  }, true);

  var esc = function (s) { var d = document.createElement("div"); d.textContent = s == null ? "" : String(s); return d.innerHTML.replace(/"/g, "&quot;").replace(/'/g, "&#39;"); };
  var $ = function (sel, r) { return (r || root).querySelector(sel); };
  var $$ = function (sel, r) { return Array.prototype.slice.call((r || root).querySelectorAll(sel)); };
  var nf = new Intl.NumberFormat("en-US");
  function clock(sec) {
    sec = Math.max(0, Math.floor(Number(sec) || 0));
    if (!sec) return "";
    var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
    return (h ? h + ":" + String(m).padStart(2, "0") : m) + ":" + String(s).padStart(2, "0");
  }
  function parseClock(str) {
    str = String(str || "").trim().replace(/[٠-٩]/g, function (d) { return "٠١٢٣٤٥٦٧٨٩".indexOf(d); });
    if (!str) return 0;
    if (/^\d+$/.test(str)) return Number(str);
    var p = str.split(":").map(Number);
    if (p.some(isNaN)) return 0;
    return p.reduce(function (a, b) { return a * 60 + b; }, 0);
  }
  function call(action, data) {
    var body = new FormData();
    body.append("action", "wk_studio_" + action);
    body.append("_ajax_nonce", S.nonce);
    Object.keys(data || {}).forEach(function (k) { body.append(k, data[k] == null ? "" : data[k]); });
    return fetch(S.ajax, { method: "POST", body: body, credentials: "same-origin" })
      // ردّ ليس JSON (عادةً «-1» أو «0»): انتهت صلاحية الجلسة بعد ترك اللوحة مفتوحة طويلًا، أو انقطع الاتصال.
      .then(function (r) { return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error(t.trim() === "-1" || t.trim() === "0" || r.status === 403 ? "انتهت صلاحية الجلسة. أعد تحميل الصفحة ثم حاول مرة أخرى." : "تعذّر الاتصال بالخادم. حاول بعد قليل."); } }); }, function () { throw new Error("تعذّر الاتصال بالخادم. تحقق من الإنترنت."); })
      .then(function (j) { if (!j || !j.success) throw new Error((j && j.data) || "حدث خطأ غير متوقع."); return j.data; });
  }
  function toast(msg, bad) {
    var t = document.createElement("div");
    t.className = "wks-toast" + (bad ? " wks-toast--bad" : "");
    t.setAttribute("role", "status");
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.classList.add("out"); setTimeout(function () { t.remove(); }, 300); }, 2600);
  }
  function ytId(u) {
    u = String(u || "").trim();
    if (/^[A-Za-z0-9_-]{11}$/.test(u)) return u;
    var m = u.match(/(?:youtu\.be\/|v=|\/embed\/|\/shorts\/|\/live\/)([A-Za-z0-9_-]{11})/);
    return m ? m[1] : "";
  }
  function driveId(u) {
    u = String(u || "").trim();
    var m = u.match(/\/(?:file\/)?d\/([A-Za-z0-9_-]{10,})/) || u.match(/[?&]id=([A-Za-z0-9_-]{10,})/);
    return m ? m[1] : "";
  }
  /**
   * مدة ملف درايف يقرؤها المتصفح من الملف نفسه (يقرأ بيانات الملف الوصفية فقط، بضعة كيلوبايتات من درايف مباشرة،
   * ولا يمرّ شيء بخادم الموقع). نجرّب أكثر من رابط لأن درايف يرفض أحدها أحيانًا.
   */
  function probeSrc(src, ms) {
    return new Promise(function (resolve) {
      var v = document.createElement("video");
      v.muted = true; v.preload = "metadata";
      v.style.cssText = "position:fixed;left:-9999px;width:2px;height:2px;opacity:0";
      document.body.appendChild(v);
      var done = false;
      var finish = function (d) { if (done) return; done = true; clearTimeout(t); v.removeAttribute("src"); v.load(); v.remove(); resolve(d); };
      var t = setTimeout(function () { finish(0); }, ms);
      v.onloadedmetadata = function () { finish(isFinite(v.duration) && v.duration > 0 ? Math.round(v.duration) : 0); };
      v.onerror = function () { finish(0); };
      v.src = src;
    });
  }
  function probeDuration(id) {
    var e = encodeURIComponent(id);
    var srcs = [];
    if (S.driveKey) srcs.push("https://www.googleapis.com/drive/v3/files/" + e + "?alt=media&supportsAllDrives=true&key=" + encodeURIComponent(S.driveKey));
    srcs.push("https://drive.usercontent.google.com/download?id=" + e + "&export=download&confirm=t");
    srcs.push("https://drive.google.com/uc?export=download&confirm=t&id=" + e);
    return srcs.reduce(function (p, src) { return p.then(function (d) { return d || probeSrc(src, 15000); }); }, Promise.resolve(0));
  }
  /** مدة فيديو يوتيوب من مشغّل يوتيوب الرسمي في المتصفح (بدل تحميل صفحة الفيديو على الخادم). */
  var ytApi = null;
  function loadYT() {
    if (ytApi) return ytApi;
    ytApi = new Promise(function (res) {
      if (window.YT && window.YT.Player) return res();
      var prev = window.onYouTubeIframeAPIReady;
      window.onYouTubeIframeAPIReady = function () { if (prev) prev(); res(); };
      var sc = document.createElement("script");
      sc.src = "https://www.youtube.com/iframe_api";
      sc.onerror = function () { res(); };
      document.head.appendChild(sc);
      setTimeout(res, 15000);
    });
    return ytApi;
  }
  function ytDuration(id) {
    return loadYT().then(function () {
      return new Promise(function (res) {
        if (!window.YT || !window.YT.Player) return res(0);
        var host = document.createElement("div");
        host.style.cssText = "position:fixed;left:-9999px;top:0;width:320px;height:180px";
        var inner = document.createElement("div");
        host.appendChild(inner); document.body.appendChild(host);
        var done = false, player;
        var fin = function (d) { if (done) return; done = true; clearTimeout(t); try { player.destroy(); } catch (e) {} host.remove(); res(d); };
        var t = setTimeout(function () { fin(0); }, 12000);
        player = new window.YT.Player(inner, {
          videoId: id, playerVars: { mute: 1, controls: 0 },
          events: {
            onReady: function (ev) {
              var n = 0;
              (function poll() { var d = ev.target.getDuration(); if (d > 0) fin(Math.round(d)); else if (++n < 25) setTimeout(poll, 300); else fin(0); })();
            },
            onError: function () { fin(0); },
          },
        });
      });
    });
  }
  /** يشغّل مهامّ بالتوازي بحدّ أقصى n في الوقت نفسه. */
  function pool(tasks, n, onEach) {
    var i = 0, active = 0, stopped = false;
    return { stop: function () { stopped = true; }, done: new Promise(function (resolve) {
      function next() {
        if (stopped || (i >= tasks.length && active === 0)) return resolve();
        while (!stopped && active < n && i < tasks.length) {
          var k = i++; active++;
          tasks[k]().then(function (r) { onEach && onEach(r); }).catch(function () {}).finally(function () { active--; next(); });
        }
      }
      next();
    }) };
  }
  var ico = {
    plus: '<path d="M12 5v14M5 12h14"/>',
    search: '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
    back: '<path d="M9 6l6 6-6 6"/>',
    link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    image: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m21 16-5-5-8 8"/>',
    trash: '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
    eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
    check: '<path d="m5 12 5 5 9-10"/>',
    yt: '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9.5 5 2.5-5 2.5z" fill="currentColor"/>',
    drive: '<path d="M8 3h8l6 10-4 7H6l-4-7z"/><path d="M8 3l6 10M16 3l-6 10M2 13h20"/>',
    folder: '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    stop: '<rect x="6" y="6" width="12" height="12" rx="2"/>',
  };
  var svg = function (k, s) { return '<svg viewBox="0 0 24 24" width="' + (s || 20) + '" height="' + (s || 20) + '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ico[k] + "</svg>"; };

  /* ───────── الشبكة ───────── */
  var listState = { page: 1, s: "", series: "", kind: "" };

  function renderGrid() {
    root.innerHTML =
      '<header class="wks-head"><div><h1>الفيديوهات</h1><p class="wks-sub" data-total>…</p></div>' +
      '<div class="wks-head__acts"><button type="button" class="wks-btn" data-fill>' + svg("clock", 18) + '<span>إكمال المدد الناقصة</span></button>' +
      '<a class="wks-btn" href="#folder">' + svg("folder", 18) + '<span>استيراد مجلد</span></a>' +
      '<a class="wks-btn wks-btn--primary" href="#new">' + svg("plus") + "<span>إضافة فيديو</span></a></div></header>" +
      '<div class="wks-filters">' +
        '<label class="wks-search">' + svg("search", 18) + '<input type="search" placeholder="ابحث بالعنوان" value="' + esc(listState.s) + '" data-f="s"></label>' +
        '<select data-f="series"><option value="">كل المجموعات</option>' + (S.series || []).map(function (t) { return '<option value="' + t.id + '"' + (String(t.id) === String(listState.series) ? " selected" : "") + ">" + esc(t.name) + " (" + nf.format(t.count) + ")</option>"; }).join("") + "</select>" +
        '<div class="wks-seg" role="tablist">' + [["", "الكل"], ["shorts", "قصيرة"], ["drafts", "مسودات"]].map(function (k) { return '<button type="button" role="tab" data-kind="' + k[0] + '" aria-selected="' + (listState.kind === k[0]) + '">' + k[1] + "</button>"; }).join("") + "</div>" +
      "</div>" +
      '<div class="wks-grid" data-grid aria-live="polite"></div><div class="wks-more" data-more></div>';
    var t;
    $('[data-f="s"]').addEventListener("input", function (e) { clearTimeout(t); t = setTimeout(function () { listState.s = e.target.value; listState.page = 1; loadGrid(); }, 300); });
    $('[data-f="series"]').addEventListener("change", function (e) { listState.series = e.target.value; listState.page = 1; loadGrid(); });
    $("[data-fill]").addEventListener("click", fillDurations);
    $$("[data-kind]").forEach(function (b) { b.addEventListener("click", function () { listState.kind = b.dataset.kind; listState.page = 1; $$("[data-kind]").forEach(function (x) { x.setAttribute("aria-selected", String(x === b)); }); loadGrid(); }); });
    loadGrid();
  }

  function card(it) {
    return '<article class="wks-card' + (it.status !== "publish" ? " is-draft" : "") + '">' +
      '<a class="wks-card__media" href="#edit-' + it.id + '"><img src="' + esc(it.thumb) + '" alt="" loading="lazy" referrerpolicy="no-referrer">' +
      (it.duration ? '<span class="wks-dur">' + clock(it.duration) + "</span>" : "") +
      (it.isShort ? '<span class="wks-tag">قصير</span>' : "") + (it.status !== "publish" ? '<span class="wks-tag wks-tag--draft">مسودة</span>' : "") + "</a>" +
      '<div class="wks-card__body"><h3><a href="#edit-' + it.id + '">' + esc(it.title) + "</a></h3>" +
      '<p>' + (it.series ? esc(it.series) + (it.episode ? " • الحلقة " + nf.format(it.episode) : "") : "بلا مجموعة") + "</p>" +
      '<p class="wks-muted">' + nf.format(it.views) + " مشاهدة • " + esc(it.date) + "</p></div>" +
      '<div class="wks-card__acts"><a href="#edit-' + it.id + '" title="تعديل" aria-label="تعديل">' + svg("edit", 18) + '</a><a href="' + esc(it.link) + '" target="_blank" rel="noopener" title="عرض في الموقع" aria-label="عرض في الموقع">' + svg("eye", 18) + "</a></div></article>";
  }

  function loadGrid(append) {
    var grid = $("[data-grid]"), more = $("[data-more]");
    if (!grid) return;
    if (!append) grid.innerHTML = Array(8).join('<div class="wks-card wks-skel"><div class="wks-card__media"></div><div class="wks-card__body"><i></i><i></i></div></div>');
    call("list", listState).then(function (r) {
      $("[data-total]").textContent = nf.format(r.total) + " فيديو";
      var html = r.items.map(card).join("");
      if (append) grid.insertAdjacentHTML("beforeend", html); else grid.innerHTML = html || '<div class="wks-empty"><p>لا توجد فيديوهات هنا.</p><a class="wks-btn wks-btn--primary" href="#new">' + svg("plus") + "<span>أضف فيديو</span></a></div>";
      more.innerHTML = listState.page < r.pages ? '<button type="button" class="wks-btn">عرض المزيد</button>' : "";
      var b = $("button", more);
      if (b) b.addEventListener("click", function () { listState.page++; b.disabled = true; loadGrid(true); });
    }).catch(function (e) { grid.innerHTML = '<p class="wks-empty">' + esc(e.message) + "</p>"; });
  }

  /* ───────── المحرر ───────── */
  var blank = { id: 0, title: "", url: "", thumb: "", thumbId: 0, duration: "", series: "", category: "", season: "", episode: "", order: "", isShort: false, description: "", status: "publish" };

  function renderEditor(item) {
    var it = Object.assign({}, blank, item || {});
    var editing = !!it.id;
    var touched = { title: editing, duration: editing && !!it.duration };
    var autoThumb = it.thumbId ? "" : it.thumb;
    var customThumb = it.thumbId ? { id: it.thumbId, url: it.thumb } : null;
    var fetchSeq = 0;
    root.innerHTML =
      '<header class="wks-head"><div><a class="wks-back" href="#">' + svg("back", 18) + "كل الفيديوهات</a><h1>" + (editing ? "تعديل الفيديو" : "فيديو جديد") + "</h1></div></header>" +
      '<div class="wks-editor">' +
        '<form class="wks-form" novalidate>' +
          '<section class="wks-panel wks-panel--url"><label class="wks-label" for="wks-url">رابط الفيديو</label>' +
            '<div class="wks-url">' + svg("link") + '<input id="wks-url" name="url" dir="ltr" placeholder="الصق رابط يوتيوب أو درايف هنا" value="' + esc(it.url) + '" autocomplete="off"><span class="wks-src" data-src></span></div>' +
            '<p class="wks-status" data-status aria-live="polite">' + (editing ? "" : "بمجرد لصق الرابط نجلب العنوان والصورة والمدة.") + "</p></section>" +
          '<section class="wks-panel"><h2>المعلومات</h2>' +
            '<label class="wks-field"><span>العنوان</span><input name="title" value="' + esc(it.title) + '" required maxlength="200"></label>' +
            '<label class="wks-field"><span>الوصف <em>اختياري</em></span><textarea name="description" rows="3">' + esc(it.description) + "</textarea></label></section>" +
          '<section class="wks-panel"><h2>التنظيم</h2><div class="wks-row">' +
            '<label class="wks-field"><span>المجموعة</span><input name="series" list="wks-series" value="' + esc(it.series) + '" placeholder="اختر أو اكتب اسمًا جديدًا"><small data-series-hint></small></label>' +
            '<label class="wks-field"><span>التصنيف</span><input name="category" list="wks-cats" value="' + esc(it.category) + '" placeholder="اختر أو اكتب اسمًا جديدًا"></label></div>' +
            '<datalist id="wks-series">' + (S.series || []).map(function (t) { return '<option value="' + esc(t.name) + '">'; }).join("") + "</datalist>" +
            '<datalist id="wks-cats">' + (S.categories || []).map(function (t) { return '<option value="' + esc(t.name) + '">'; }).join("") + "</datalist>" +
            '<div class="wks-row wks-row--4">' +
              '<label class="wks-field"><span>الموسم</span><input name="season" type="number" min="0" inputmode="numeric" value="' + esc(it.season) + '"></label>' +
              '<label class="wks-field"><span>الحلقة</span><input name="episode" type="number" min="0" inputmode="numeric" value="' + esc(it.episode) + '"></label>' +
              '<label class="wks-field"><span>المدة</span><input name="duration" dir="ltr" placeholder="0:00" value="' + esc(clock(it.duration)) + '"></label>' +
              '<label class="wks-field"><span>ترتيب يدوي</span><input name="order" type="number" inputmode="numeric" value="' + esc(it.order) + '" placeholder="تلقائي"></label></div>' +
            '<label class="wks-switch"><input type="checkbox" name="isShort"' + (it.isShort ? " checked" : "") + '><span class="wks-switch__ui"></span><span>مقطع قصير (يظهر في صفحة «قصيرة»)</span></label></section>' +
          '<section class="wks-panel"><h2>الصورة المصغّرة</h2><div class="wks-thumbs">' +
            '<button type="button" class="wks-thumbopt" data-thumb="auto"><img alt="" referrerpolicy="no-referrer"><span>تلقائية من ' + "الرابط</span></button>" +
            '<button type="button" class="wks-thumbopt" data-thumb="custom"><span class="wks-thumbopt__ph">' + svg("image", 28) + "</span><span>اختر صورة</span></button></div>" +
            '<p class="wks-muted">الصورة التلقائية تأتي من يوتيوب أو درايف. اختر صورة من المكتبة أو ارفع صورة لتستعملها بدلها.</p></section>' +
        "</form>" +
        '<aside class="wks-preview"><p class="wks-label">المعاينة</p><div class="wks-pcard"><div class="wks-pcard__media"><img data-p-img alt="" referrerpolicy="no-referrer"><span class="wks-dur" data-p-dur hidden></span></div>' +
          '<h3 data-p-title>عنوان الفيديو</h3><p data-p-series></p></div>' +
          (editing ? '<a class="wks-link" href="' + esc(it.link) + '" target="_blank" rel="noopener">' + svg("eye", 18) + "عرضه في الموقع</a>" : "") + "</aside>" +
      "</div>" +
      '<footer class="wks-bar">' +
        '<button type="button" class="wks-btn wks-btn--primary" data-save="publish">' + svg("check") + "<span>" + (editing && it.status === "publish" ? "حفظ التعديلات" : "نشر الفيديو") + "</span></button>" +
        (editing ? "" : '<button type="button" class="wks-btn" data-save="publish" data-again>نشر وإضافة آخر</button>') +
        '<button type="button" class="wks-btn wks-btn--ghost" data-save="draft">' + (editing && it.status === "publish" ? "تحويل إلى مسودة" : "حفظ كمسودة") + "</button>" +
        '<span class="wks-gap"></span>' +
        (editing ? '<button type="button" class="wks-btn wks-btn--danger" data-delete>' + svg("trash", 18) + "<span>حذف</span></button>" : "") +
      "</footer>";

    var form = $(".wks-form");
    var F = function (n) { return form.elements[n]; };
    var status = $("[data-status]");

    function setStatus(msg, kind) { status.textContent = msg; status.className = "wks-status" + (kind ? " is-" + kind : ""); }
    function thumbNow() { return customThumb ? customThumb.url : autoThumb || S.fallbackThumb; }
    function paint() {
      $("[data-p-img]").src = thumbNow();
      $("[data-p-title]").textContent = F("title").value.trim() || "عنوان الفيديو";
      var d = parseClock(F("duration").value);
      var dur = $("[data-p-dur]");
      dur.hidden = !d; dur.textContent = clock(d);
      var s = F("series").value.trim(), ep = F("episode").value;
      $("[data-p-series]").textContent = s ? s + (ep ? " • الحلقة " + nf.format(ep) : "") : "";
      $(".wks-pcard").classList.toggle("is-short", F("isShort").checked);
      var autoBtn = $('[data-thumb="auto"]'), custBtn = $('[data-thumb="custom"]');
      $("img", autoBtn).src = autoThumb || S.fallbackThumb;
      autoBtn.setAttribute("aria-pressed", String(!customThumb));
      custBtn.setAttribute("aria-pressed", String(!!customThumb));
      custBtn.querySelector(".wks-thumbopt__ph").innerHTML = customThumb ? '<img src="' + esc(customThumb.url) + '" alt="">' : svg("image", 28);
      var src = $("[data-src]"), u = F("url").value;
      src.innerHTML = ytId(u) ? svg("yt") + "يوتيوب" : driveId(u) ? svg("drive") + "درايف" : "";
    }

    function fetchInfo() {
      var u = F("url").value.trim();
      if (!u) { setStatus("بمجرد لصق الرابط نجلب العنوان والصورة والمدة."); return; }
      if (!ytId(u) && !driveId(u)) { setStatus("هذا ليس رابط يوتيوب أو درايف.", "warn"); return; }
      var seq = ++fetchSeq;
      setStatus("جارٍ جلب بيانات الفيديو…", "busy");
      $(".wks-panel--url").classList.add("is-busy");
      call("fetch", { url: u }).then(function (r) {
        if (seq !== fetchSeq) return;
        autoThumb = r.thumb;
        if (r.title && (!touched.title || !F("title").value.trim())) F("title").value = r.title;
        if (r.duration && !touched.duration) F("duration").value = clock(r.duration);
        paint();
        setStatus(r.warning || "تم جلب البيانات. راجعها ثم انشر.", r.warning ? "warn" : "ok");
        if (r.source === "youtube" && !r.duration && !touched.duration) {
          setStatus("جارٍ قراءة المدة من يوتيوب…", "busy");
          ytDuration(r.id).then(function (d) {
            if (seq !== fetchSeq) return;
            if (d && !touched.duration) { F("duration").value = clock(d); paint(); }
            setStatus(r.warning || (d ? "تم جلب البيانات. راجعها ثم انشر." : "تم جلب العنوان والصورة. لم نستطع قراءة المدة؛ اكتبها يدويًا إن شئت."), r.warning ? "warn" : "ok");
          });
        }
        if (r.source === "drive" && !r.duration && !touched.duration) {
          setStatus((r.warning ? r.warning + " " : "") + "جارٍ قراءة المدة من الملف…", "busy");
          probeDuration(r.id).then(function (d) {
            if (seq !== fetchSeq) return;
            if (d && !touched.duration) { F("duration").value = clock(d); paint(); }
            setStatus(r.warning || (d ? "تم جلب البيانات. راجعها ثم انشر." : "تم جلب العنوان والصورة. لم نستطع قراءة المدة؛ اكتبها يدويًا إن شئت."), r.warning ? "warn" : "ok");
          });
        }
      }).catch(function (e) { if (seq === fetchSeq) setStatus(e.message, "warn"); })
        .finally(function () { if (seq === fetchSeq) $(".wks-panel--url").classList.remove("is-busy"); });
    }

    var urlTimer;
    F("url").addEventListener("input", function () { clearTimeout(urlTimer); paint(); urlTimer = setTimeout(fetchInfo, 450); });
    F("title").addEventListener("input", function () { touched.title = true; paint(); });
    F("duration").addEventListener("input", function () { touched.duration = true; paint(); });
    ["episode", "isShort"].forEach(function (n) { F(n).addEventListener("input", paint); });
    F("series").addEventListener("change", function () {
      paint();
      var name = F("series").value.trim(), hint = $("[data-series-hint]");
      if (!name) { hint.textContent = ""; return; }
      call("next", { series: name }).then(function (r) {
        hint.textContent = r.count ? "في المجموعة " + nf.format(r.count) + " فيديو" : "مجموعة جديدة ستُنشأ عند الحفظ";
        if (!editing && !F("episode").value) { F("episode").value = r.episode; paint(); }
      }).catch(function () {});
    });

    $('[data-thumb="auto"]').addEventListener("click", function () { customThumb = null; paint(); });
    $('[data-thumb="custom"]').addEventListener("click", function () {
      if (!window.wp || !wp.media) { toast("مكتبة الوسائط غير متاحة.", true); return; }
      var frame = wp.media({ title: "اختر صورة مصغّرة", library: { type: "image" }, button: { text: "استعمل هذه الصورة" }, multiple: false });
      frame.on("select", function () {
        var a = frame.state().get("selection").first().toJSON();
        customThumb = { id: a.id, url: (a.sizes && (a.sizes.medium_large || a.sizes.large || a.sizes.medium) || a).url };
        paint();
      });
      frame.open();
    });

    $$("[data-save]").forEach(function (b) {
      b.addEventListener("click", function () {
        var data = {
          id: it.id, url: F("url").value, title: F("title").value, description: F("description").value,
          series: F("series").value, category: F("category").value, season: F("season").value, episode: F("episode").value,
          duration: parseClock(F("duration").value) || "", order: F("order").value, isShort: F("isShort").checked ? "1" : "",
          thumbId: customThumb ? customThumb.id : "", status: b.dataset.save,
        };
        if (!data.url.trim()) { setStatus("ضع رابط الفيديو أولًا.", "warn"); F("url").focus(); return; }
        if (!data.title.trim()) { toast("اكتب عنوان الفيديو.", true); F("title").focus(); return; }
        $$("[data-save]").forEach(function (x) { x.disabled = true; });
        call("save", data).then(function (r) {
          [["series", "series"], ["category", "categories"]].forEach(function (p) {
            if (r[p[0]] && !(S[p[1]] || []).some(function (t) { return t.id === r[p[0]].id; })) S[p[1]].push({ id: r[p[0]].id, name: r[p[0]].name, count: 1 });
          });
          toast(data.status === "draft" ? "حُفظ كمسودة." : editing ? "حُفظت التعديلات." : "نُشر الفيديو.");
          if (b.hasAttribute("data-again")) {
            var keep = { series: data.series, category: data.category, season: data.season, episode: data.episode ? Number(data.episode) + 1 : "", isShort: !!data.isShort };
            location.hash = "#new";
            renderEditor(keep);
            setTimeout(function () { F("url").focus(); }, 50);
          } else location.hash = "#";
        }).catch(function (e) { toast(e.message, true); })
          .finally(function () { $$("[data-save]").forEach(function (x) { x.disabled = false; }); });
      });
    });
    var del = $("[data-delete]");
    if (del) del.addEventListener("click", function () {
      if (!confirm("نقل هذا الفيديو إلى سلة المهملات؟ يمكنك استرجاعه من قائمة الفيديوهات ← المهملات.")) return;
      call("delete", { id: it.id }).then(function () { toast("نُقل إلى المهملات."); location.hash = "#"; }).catch(function (e) { toast(e.message, true); });
    });

    paint();
    if (editing && it.thumbId === 0 && it.url) {
      // الصورة التلقائية الحالية للفيديو المحفوظ.
      autoThumb = it.thumb; paint();
    }
    if (!editing) setTimeout(function () { F("url").focus(); }, 50);
    if (!editing && it.url) fetchInfo();
    if (!editing && F("series").value) F("series").dispatchEvent(new Event("change"));
  }


  /* ───────── استيراد مجلد درايف ───────── */
  function renderFolder() {
    var rows = [], folderName = "", hasKey = false, probe = null;
    root.innerHTML =
      '<header class="wks-head"><div><a class="wks-back" href="#">' + svg("back", 18) + "كل الفيديوهات</a><h1>استيراد مجلد من درايف</h1></div></header>" +
      '<section class="wks-panel wks-panel--url"><label class="wks-label" for="wks-folder">رابط المجلد</label>' +
        '<div class="wks-url">' + svg("folder") + '<input id="wks-folder" dir="ltr" placeholder="https://drive.google.com/drive/folders/…" autocomplete="off"><button type="button" class="wks-btn wks-btn--primary" data-read>قراءة المجلد</button></div>' +
        '<label class="wks-switch" style="margin-top:12px"><input type="checkbox" data-deep checked><span class="wks-switch__ui"></span><span>تضمين المجلدات الفرعية (حتى 3 مستويات)</span></label>' +
        '<p class="wks-status" data-status>المجلد يجب أن يكون مشاركًا «أي شخص لديه الرابط – مشاهد». نقرأ قائمة الملفات فقط، دون تحميل أي فيديو.</p></section>' +
      '<div data-result></div>';
    var status = $("[data-status]");
    var setStatus = function (m, k) { status.textContent = m; status.className = "wks-status" + (k ? " is-" + k : ""); };
    $("#wks-folder").addEventListener("keydown", function (e) { if (e.key === "Enter") $("[data-read]").click(); });
    $("[data-read]").addEventListener("click", function () {
      var u = $("#wks-folder").value.trim();
      if (!u) { setStatus("الصق رابط المجلد أولًا.", "warn"); return; }
      if (probe) probe.stop();
      setStatus("جارٍ قراءة المجلد…", "busy");
      $(".wks-panel--url").classList.add("is-busy");
      call("folder", { url: u, deep: $("[data-deep]").checked ? "1" : "" }).then(function (r) {
        folderName = r.folderName; hasKey = r.hasKey;
        rows = r.videos.map(function (v) { return Object.assign({}, v, { on: !v.exists }); });
        setStatus(rows.length ? "وجدنا " + nf.format(rows.length) + " فيديو" + (r.truncated ? " (أول 500 فقط)" : "") + "." : "لا توجد فيديوهات في هذا المجلد.", rows.length ? "ok" : "warn");
        drawResult();
        startProbes();
      }).catch(function (e) { setStatus(e.message, "warn"); })
        .finally(function () { $(".wks-panel--url").classList.remove("is-busy"); });
    });

    function startProbes() {
      var need = rows.filter(function (r) { return !r.duration; });
      if (!need.length) return;
      var left = need.length;
      var note = $("[data-durnote]");
      if (note) note.textContent = "جارٍ قراءة المدد من درايف في متصفحك… (" + nf.format(left) + ")";
      probe = pool(need.map(function (r) { return function () { r.probing = true; paintRow(r); return probeDuration(r.id).then(function (d) { r.duration = d; r.probing = false; r.failed = !d; paintRow(r); left--; if (note) note.textContent = left ? "جارٍ قراءة المدد… (" + nf.format(left) + ")" : "اكتملت قراءة المدد."; }); }; }), 2);
    }
    function paintRow(r) {
      var cell = $('[data-dur="' + r.id + '"]');
      if (cell) cell.innerHTML = r.duration ? clock(r.duration) : r.probing ? '<span class="wks-mini-spin"></span>' : r.failed ? '<span class="wks-muted" title="لم نستطع قراءة المدة">—</span>' : '<span class="wks-muted">…</span>';
    }
    function drawResult() {
      var box = $("[data-result]");
      if (!rows.length) { box.innerHTML = ""; return; }
      var paths = rows.map(function (r) { return r.path; }).filter(function (p, i, a) { return a.indexOf(p) === i; });
      box.innerHTML =
        '<div class="wks-editor wks-editor--folder"><div class="wks-form">' +
        '<section class="wks-panel"><h2>الفيديوهات <span class="wks-pill">' + (folderName ? esc(folderName) : "") + '</span></h2><p class="wks-muted" data-durnote>' + (hasKey ? "المدد من Drive API." : "") + "</p>" +
          '<div class="wks-table-wrap"><table class="wks-table"><thead><tr><th><input type="checkbox" data-all aria-label="تحديد الكل"></th><th>الفيديو</th><th>المدة</th></tr></thead><tbody>' +
          rows.map(function (r, i) {
            return '<tr class="' + (r.exists ? "is-exists" : "") + '"><td><input type="checkbox" data-on="' + i + '"' + (r.on ? " checked" : "") + '></td>' +
              '<td><div class="wks-trow"><img src="https://drive.google.com/thumbnail?id=' + esc(r.id) + '&sz=w320" alt="" loading="lazy" referrerpolicy="no-referrer"><div><input class="wks-tinput" data-title="' + i + '" value="' + esc(r.title) + '">' +
              '<small>' + (r.path ? esc(r.path) + " • " : "") + esc(r.name) + (r.exists ? ' • <b class="wks-exists">موجود مسبقًا</b>' : "") + "</small></div></div></td>" +
              '<td class="wks-dur-cell" data-dur="' + esc(r.id) + '"></td></tr>';
          }).join("") + "</tbody></table></div></section></div>" +
        '<aside class="wks-preview"><section class="wks-panel"><h2>الإعدادات</h2>' +
          '<div class="wks-radios">' +
            '<label><input type="radio" name="smode" value="one" checked> مجموعة واحدة</label>' +
            (paths.length > 1 ? '<label><input type="radio" name="smode" value="sub"> كل مجلد فرعي مجموعة مستقلة</label>' : "") +
            '<label><input type="radio" name="smode" value="none"> بلا مجموعة</label></div>' +
          '<label class="wks-field" data-sname><span>اسم المجموعة</span><input name="series" list="wks-series2" value="' + esc(folderName) + '"></label>' +
          '<datalist id="wks-series2">' + (S.series || []).map(function (t) { return '<option value="' + esc(t.name) + '">'; }).join("") + "</datalist>" +
          '<label class="wks-field"><span>التصنيف</span><input name="category" list="wks-cats2" placeholder="اختياري"></label>' +
          '<datalist id="wks-cats2">' + (S.categories || []).map(function (t) { return '<option value="' + esc(t.name) + '">'; }).join("") + "</datalist>" +
          '<div class="wks-row"><label class="wks-field"><span>الموسم</span><input name="season" type="number" min="0" value=""></label>' +
          '<label class="wks-field"><span>أول رقم حلقة</span><input name="start" type="number" min="1" value="1"></label></div>' +
          '<label class="wks-switch"><input type="checkbox" name="numbering" checked><span class="wks-switch__ui"></span><span>ترقيم الحلقات بالترتيب</span></label>' +
          '<label class="wks-switch"><input type="checkbox" name="isShort"><span class="wks-switch__ui"></span><span>مقاطع قصيرة</span></label>' +
          '<div class="wks-seg" style="margin-top:14px"><button type="button" data-st="draft" aria-selected="true">مسودات</button><button type="button" data-st="publish" aria-selected="false">نشر مباشرة</button></div>' +
          '<p class="wks-muted">الفيديوهات الموجودة مسبقًا غير محدّدة تلقائيًا كي لا تتكرر.</p></section></aside></div>' +
        '<footer class="wks-bar"><span data-sel></span><span class="wks-gap"></span><span class="wks-muted" data-prog></span><button type="button" class="wks-btn wks-btn--primary" data-import>' + svg("check") + "<span>استيراد</span></button></footer>";
      rows.forEach(paintRow);
      var status2 = "draft";
      function sel() {
        var n = rows.filter(function (r) { return r.on; }).length;
        $("[data-sel]").textContent = "تحديد " + nf.format(n) + " من " + nf.format(rows.length);
        $("[data-import] span").textContent = "استيراد " + nf.format(n) + " فيديو";
        $("[data-import]").disabled = !n;
        $("[data-all]").checked = n === rows.length;
      }
      $$("[data-on]").forEach(function (c) { c.addEventListener("change", function () { rows[Number(c.dataset.on)].on = c.checked; sel(); }); });
      $$("[data-title]").forEach(function (inp) { inp.addEventListener("input", function () { rows[Number(inp.dataset.title)].title = inp.value; }); });
      $("[data-all]").addEventListener("change", function (e) { rows.forEach(function (r) { r.on = e.target.checked; }); $$("[data-on]").forEach(function (c) { c.checked = e.target.checked; }); sel(); });
      $$('input[name="smode"]').forEach(function (r) { r.addEventListener("change", function () { $("[data-sname]").hidden = r.value !== "one" || !r.checked; }); });
      $$("[data-st]").forEach(function (b) { b.addEventListener("click", function () { status2 = b.dataset.st; $$("[data-st]").forEach(function (x) { x.setAttribute("aria-selected", String(x === b)); }); }); });
      $("[data-import]").addEventListener("click", function () {
        var form = $(".wks-preview");
        var mode = ($('input[name="smode"]:checked') || {}).value || "one";
        var start = Math.max(1, Number($('input[name="start"]', form).value) || 1);
        var numbering = $('input[name="numbering"]', form).checked;
        var counters = {};
        var picked = rows.filter(function (r) { return r.on; }).map(function (r) {
          var series = mode === "one" ? $('input[name="series"]', form).value.trim() : mode === "sub" ? (r.path.split(" / ").pop() || folderName) : "";
          counters[series] = counters[series] === undefined ? start : counters[series] + 1;
          return { drive: r.id, title: r.title, duration: r.duration || "", series: series, episode: numbering && series ? counters[series] : "" };
        });
        var common = { category: $('input[name="category"]', form).value, season: $('input[name="season"]', form).value, isShort: $('input[name="isShort"]', form).checked ? "1" : "", status: status2 };
        var btn = $("[data-import]"), prog = $("[data-prog]"), done = 0, fails = 0;
        btn.disabled = true;
        var chunks = [];
        for (var i = 0; i < picked.length; i += 25) chunks.push(picked.slice(i, i + 25));
        chunks.reduce(function (p, chunk) {
          return p.then(function () {
            return call("import", Object.assign({ rows: JSON.stringify(chunk) }, common)).then(function (res) {
              res.forEach(function (x) { if (x.error) fails++; else done++; var row = rows.find(function (r) { return r.id === x.drive; }); if (row && !x.error) { row.exists = true; row.on = false; } });
              prog.textContent = "استُورد " + nf.format(done) + " من " + nf.format(picked.length);
            });
          });
        }, Promise.resolve()).then(function () {
          toast("استُورد " + nf.format(done) + " فيديو" + (fails ? " (تعذّر " + nf.format(fails) + ")" : "") + ".", !!fails);
          if (probe) probe.stop();
          location.hash = "#";
        }).catch(function (e) { toast(e.message, true); btn.disabled = false; });
      });
      sel();
    }
  }

  /* ───────── إكمال المدد الناقصة ───────── */
  function fillDurations() {
    var dlg = document.createElement("dialog");
    dlg.className = "wks-dialog";
    dlg.innerHTML = '<div class="wks-dialog__body"><h2>إكمال المدد الناقصة</h2><p class="wks-muted" data-msg>جارٍ البحث عن فيديوهات بلا مدة…</p>' +
      '<div class="wks-progress"><span data-bar></span></div><p data-count></p>' +
      '<p class="wks-muted">تُقرأ المدة في متصفحك مباشرة من يوتيوب ودرايف (بيانات وصفية صغيرة فقط)، ولا يحمّل خادم موقعك أي فيديو. أبقِ هذه النافذة مفتوحة حتى ينتهي.</p>' +
      '<div class="wks-dialog__acts"><button type="button" class="wks-btn" data-close>إغلاق</button></div></div>';
    document.body.appendChild(dlg);
    dlg.showModal();
    var job = null, okN = 0, failN = 0, total = 0;
    var msg = $("[data-msg]", dlg), count = $("[data-count]", dlg), barEl = $("[data-bar]", dlg);
    function paint() {
      var n = okN + failN;
      barEl.style.width = total ? (n / total) * 100 + "%" : "0";
      count.textContent = nf.format(n) + " من " + nf.format(total) + " • نجح " + nf.format(okN) + (failN ? " • تعذّر " + nf.format(failN) : "");
    }
    $("[data-close]", dlg).addEventListener("click", function () { if (job) job.stop(); dlg.close(); });
    dlg.addEventListener("close", function () { if (job) job.stop(); dlg.remove(); if (okN) loadGrid(); });
    call("missing", {}).then(function (r) {
      var items = r.items;
      total = items.length;
      if (!total) { msg.textContent = "كل الفيديوهات لها مدة. لا شيء لإكماله."; return; }
      msg.textContent = "وجدنا " + nf.format(total) + " فيديو بلا مدة.";
      paint();
      var drive = items.filter(function (x) { return x.drive; });
      var first = Promise.resolve();
      // مع مفتاح Drive API: الخادم يسأل درايف عن المدد (رد JSON صغير لكل ملف، بلا تحميل فيديو).
      if (r.hasKey && drive.length) {
        var batches = [];
        for (var i = 0; i < drive.length; i += 20) batches.push(drive.slice(i, i + 20));
        first = batches.reduce(function (p, b) {
          return p.then(function () {
            return call("api_durations", { ids: b.map(function (x) { return x.id; }).join(",") }).then(function (got) {
              b.forEach(function (x) { if (got[x.id]) { x.done = true; okN++; } });
              paint();
            }).catch(function () {});
          });
        }, Promise.resolve());
      }
      first.then(function () {
        var rest = items.filter(function (x) { return !x.done; });
        msg.textContent = rest.length ? "جارٍ القراءة في متصفحك…" : "اكتمل.";
        job = pool(rest.map(function (x) {
          return function () {
            return (x.yt ? ytDuration(x.yt) : probeDuration(x.drive)).then(function (d) {
              if (!d) { failN++; paint(); return; }
              return call("duration", { id: x.id, duration: d }).then(function () { okN++; paint(); }).catch(function () { failN++; paint(); });
            });
          };
        }), 2);
        return job.done;
      }).then(function () {
        msg.textContent = failN ? "انتهى. الفيديوهات التي تعذّرت قد تكون غير مشاركة للعموم، أو يرفض درايف قراءتها؛ مفتاح Drive API في «عالم الصغار» يحلّ أغلبها." : "اكتمل. كل المدد أُضيفت.";
      });
    }).catch(function (e) { msg.textContent = e.message; });
  }

  /* ───────── التوجيه ───────── */
  function route() {
    var h = location.hash;
    window.scrollTo(0, 0);
    if (h === "#new") return renderEditor();
    if (h === "#folder") return renderFolder();
    var m = h.match(/^#edit-(\d+)$/);
    if (m) {
      root.innerHTML = '<div class="wks-loading">جارٍ التحميل…</div>';
      call("get", { id: m[1] }).then(renderEditor).catch(function (e) { toast(e.message, true); location.hash = "#"; });
      return;
    }
    renderGrid();
  }
  window.addEventListener("hashchange", route);
  route();
})();

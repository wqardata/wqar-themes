/* عالم الصغار — سلوك الواجهة. بلا مكتبات؛ منطق المواقيت والأذكار في core.js (منقول من الموقع الأصلي). */
(function () {
  "use strict";
  var W = window.WK || {};
  W.postId = Number(W.postId) || 0; // ووردبريس يرسله نصًا، و"0" النصية تُعدّ فيديو
  var C = window.WKCore || null;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k, fb) { try { var v = localStorage.getItem(k); return v === null ? fb : JSON.parse(v); } catch (e) { return fb; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* التخزين غير متاح */ } },
  };
  // أرقام الموقع كلها إنجليزية بفواصل الآلاف، مثل wk_ar في PHP.
  var nf = new Intl.NumberFormat("en-US");
  var esc = function (s) { var d = document.createElement("div"); d.textContent = s == null ? "" : String(s); return d.innerHTML.replace(/"/g, "&quot;").replace(/'/g, "&#39;"); };
  function api(path, opts) {
    opts = opts || {};
    // الرمز للمسجّلين فقط (ليتعرّف ووردبريس على حسابهم). طلبات الزوار عامة لا تحتاجه، ورمز قديم من صفحة
    // مخزّنة أكثر من يوم يجعل ووردبريس يرفض الطلب (403) فتتوقف المشاهدات والإعجابات والبلاغات.
    var headers = {};
    if (W.loggedIn && W.nonce) headers["X-WP-Nonce"] = W.nonce;
    if (opts.body) headers["Content-Type"] = "application/json";
    // بروابط ووردبريس العادية يكون عنوان الواجهة «?rest_route=…» فتصير معاملات الطلب بعد «&».
    if (W.rest.indexOf("?") > -1) path = path.replace("?", "&");
    return fetch(W.rest + path, { method: opts.method || "GET", headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined, credentials: "same-origin" })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error((j && j.message) || r.status); return j; }); });
  }
  function clock(sec) {
    sec = Math.max(0, Math.floor(sec || 0));
    var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
    return (h ? h + ":" + String(m).padStart(2, "0") : m) + ":" + String(s).padStart(2, "0");
  }
  function toast(msg) {
    var t = document.createElement("div");
    t.className = "toast";
    t.setAttribute("role", "status");
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.classList.add("toast--out"); setTimeout(function () { t.remove(); }, 400); }, 2600);
  }

  /* صورة بديلة إن تعذّر تحميل صورة مصغّرة (ملف درايف خاص أو محذوف). */
  document.addEventListener("error", function (e) {
    var img = e.target;
    if (img.tagName !== "IMG" || img.dataset.wkFallback) return;
    if (!img.closest(".scard,.dl__item,.short__frame")) return;
    img.dataset.wkFallback = "1";
    img.src = W.theme + "/assets/images/og-default.png";
  }, true);

  /* ───────── لون العرض ونافذة الحساب والمزيد (Shell القديم) ───────── */
  var root = document.documentElement;
  function curMode() { var m = store.get("wk-mode", "system"); return m === "light" || m === "dark" ? m : "system"; }
  function applyMode(m) {
    if (m === "system") { root.removeAttribute("data-theme"); try { localStorage.removeItem("wk-mode"); } catch (e) {} }
    else { root.setAttribute("data-theme", m); try { localStorage.setItem("wk-mode", m); } catch (e) {} }
    $$("[data-mode]").forEach(function (b) { b.setAttribute("aria-checked", String(b.dataset.mode === m)); });
  }
  $$("[data-mode]").forEach(function (b) { b.setAttribute("aria-checked", String(b.dataset.mode === curMode())); b.addEventListener("click", function () { applyMode(b.dataset.mode); }); });
  var acctBtn = $("[data-wk-acct]"), acctLayer = $("[data-wk-acct-layer]");
  function acct(open) {
    if (!acctLayer) return;
    acctLayer.hidden = !open;
    if (acctBtn) acctBtn.setAttribute("aria-expanded", String(open));
    if (open) { var f = $("a, button", $(".acct-menu", acctLayer)); if (f) f.focus(); } else if (acctBtn) acctBtn.focus();
  }
  if (acctBtn) acctBtn.addEventListener("click", function () { acct(acctLayer.hidden); });
  $$("[data-wk-acct-close]").forEach(function (b) { b.addEventListener("click", function () { acct(false); }); });
  if (acctLayer) acctLayer.addEventListener("click", function (e) { if (e.target.closest("a")) acctLayer.hidden = true; });

  /* ───────── طيّ القائمة الجانبية على الحاسوب ───────── */
  var sideBtn = $("[data-wk-side]");
  function paintSide() {
    var mini = root.getAttribute("data-side") === "mini";
    if (!sideBtn) return;
    sideBtn.setAttribute("aria-expanded", String(!mini));
    sideBtn.setAttribute("aria-label", mini ? "توسيع القائمة الجانبية" : "طيّ القائمة الجانبية");
    sideBtn.title = mini ? "توسيع القائمة" : "طيّ القائمة";
  }
  if (sideBtn) sideBtn.addEventListener("click", function () {
    var next = root.getAttribute("data-side") !== "mini";
    root.setAttribute("data-side", next ? "mini" : "open");
    try { localStorage.setItem("wk-side", next ? "mini" : "open"); } catch (e) {}
    paintSide();
  });
  paintSide();

  /** روابط هذا الموقع ومواقع المالك تفتح في الشاشة نفسها، والخارجية في تبويب جديد (مثل wk_is_own_url في PHP). */
  function tabAttrs(url) {
    var h; try { h = new URL(url, location.href).hostname.toLowerCase(); } catch (e) { return ""; }
    var own = W.ownDomain || "";
    if (!h || h === location.hostname || (own && (h === own || h.slice(-own.length - 1) === "." + own))) return "";
    return ' target="_blank" rel="noopener noreferrer"';
  }

  /* ───────── الإشعارات (NotificationBell القديم) ───────── */
  var bellBtn = $("[data-wk-bell]");
  if (bellBtn) {
    var badge = $(".bell-n", bellBtn), notices = [], failed = false;
    var dismissed = store.get("wk-notices-hidden", []);
    var seen = store.get("wk-notices-seen", 0);
    var visible = function () { return notices.filter(function (n) { return dismissed.indexOf(n.id) < 0; }); };
    var paintBadge = function () {
      var n = visible().filter(function (x) { return x.at > seen; }).length;
      badge.hidden = n === 0;
      badge.textContent = n > 9 ? "9+" : String(n);
      bellBtn.setAttribute("aria-label", n ? "الإشعارات، " + n + " جديد" : "الإشعارات");
    };
    var bellLayer = null, mark = [];
    var closeBell = function () { if (!bellLayer) return; bellLayer.remove(); bellLayer = null; bellBtn.setAttribute("aria-expanded", "false"); bellBtn.focus(); };
    var drawList = function () {
      if (!bellLayer) return;
      var list = visible();
      $(".notif-list", bellLayer).innerHTML = list.length ? list.map(function (n) {
        var when = new Date(n.at).toLocaleDateString("ar-EG-u-nu-latn", { day: "numeric", month: "long" });
        return '<li class="' + (mark.indexOf(n.id) >= 0 ? "notif-item new" : "notif-item") + '"><strong>' + esc(n.title) + "</strong>" + (n.body ? "<p>" + esc(n.body) + "</p>" : "") +
          (n.link ? '<a href="' + esc(n.link) + '" class="notif-more"' + tabAttrs(n.link) + '>فتح الرابط</a>' : "") + "<small>" + esc(when) + "</small>" +
          '<button type="button" class="notif-del" data-del="' + n.id + '" aria-label="إزالة الإشعار: ' + esc(n.title) + '" title="إزالة">' + "<svg width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" aria-hidden=\"true\"><path d=\"M6 6l12 12M18 6L6 18\"/></svg></button></li>";
      }).join("") : '<li class="empty-note">' + (failed ? "تعذّر تحميل الإشعارات حاليًا." : "لا توجد إشعارات حاليًا.") + "</li>";
    };
    var openBell = function () {
      mark = visible().filter(function (x) { return x.at > seen; }).map(function (x) { return x.id; });
      bellLayer = document.createElement("div");
      bellLayer.className = "notif-layer";
      bellLayer.innerHTML = '<div class="notif-backdrop"></div><div class="notif-pop" role="dialog" aria-modal="true" aria-label="الإشعارات" tabindex="-1"><div class="notif-head"><strong>الإشعارات</strong>' +
        '<button type="button" class="acct-close notif-x" aria-label="إغلاق"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div><ul class="notif-list"></ul></div>';
      document.body.appendChild(bellLayer);
      drawList();
      $(".notif-backdrop", bellLayer).addEventListener("click", closeBell);
      $(".notif-x", bellLayer).addEventListener("click", closeBell);
      bellLayer.addEventListener("click", function (e) {
        var d = e.target.closest("[data-del]");
        if (d) { dismissed.push(Number(d.dataset.del)); store.set("wk-notices-hidden", dismissed.slice(-200)); drawList(); paintBadge(); return; }
        if (e.target.closest("a")) closeBell();
      });
      $(".notif-pop", bellLayer).focus();
      bellBtn.setAttribute("aria-expanded", "true");
      var top = visible().reduce(function (m, n) { return Math.max(m, n.at); }, seen);
      seen = top; store.set("wk-notices-seen", seen); paintBadge();
    };
    bellBtn.addEventListener("click", function () { bellLayer ? closeBell() : openBell(); });
    // ما في الصفحة يُعرض فورًا، ثم نجلب الأحدث من الخادم دائمًا: الصفحة قد تكون مخزّنة (cache) قبل إرسال إشعار جديد.
    if (Array.isArray(W.notices)) { notices = W.notices; paintBadge(); }
    var loadNotices = function () {
      api("notices").then(function (list) { if (Array.isArray(list)) { notices = list; failed = false; paintBadge(); drawList(); } })
        .catch(function () { if (!notices.length) { failed = true; drawList(); } });
    };
    loadNotices();
    // من يترك الموقع مفتوحًا يرى الإشعار الجديد عند رجوعه إلى التبويب (مرة كل 5 دقائق على الأكثر).
    var lastLoad = Date.now();
    document.addEventListener("visibilitychange", function () { if (!document.hidden && Date.now() - lastLoad > 300000) { lastLoad = Date.now(); loadNotices(); } });
  }
  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    if (acctLayer && !acctLayer.hidden) acct(false);
    // الإغلاق بالدالة نفسها: يُنسى أن القائمة مفتوحة (فلا يحتاج الجرس ضغطتين) ويعود التركيز إلى الجرس.
    if (typeof closeBell === "function") closeBell();
  });

  /* ───────── السجل والمشاهدات ───────── */
  /** السجل بأرقام صحيحة وبلا تكرار: ما حُفظ قبل 4.8 فيه "0" من الصفحات التي ليست فيديو وأرقام نصية. */
  function history() {
    var seen = {}, list = store.get("wk-history", []);
    return (Array.isArray(list) ? list : []).map(function (h) { return { id: Number(h && h.id) || 0, at: h && h.at }; })
      .filter(function (h) { return h.id > 0 && !seen[h.id] && (seen[h.id] = true); });
  }
  function addHistory(id) {
    var list = history().filter(function (h) { return h.id !== id; });
    list.unshift({ id: id, at: Date.now() });
    store.set("wk-history", list.slice(0, 200));
  }
  function countView(id) {
    var key = "wk-viewed-" + id;
    try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, "1"); } catch (e) {}
    api("view", { method: "POST", body: { id: id } }).catch(function () {});
  }
  if (W.postId) {
    addHistory(W.postId);
    setTimeout(function () { countView(W.postId); }, 5000);
  }
  function ageShort(ms) {
    if (!ms) return "";
    var sec = Math.max(0, Math.floor(Date.now() / 1000 - ms));
    if (sec < 45) return "الآن";
    var U = [[31536000, "سنة", "سنتين", "سنوات", "سنة"], [2592000, "شهر", "شهرين", "أشهر", "شهرًا"], [604800, "أسبوع", "أسبوعين", "أسابيع", "أسبوعًا"], [86400, "يوم", "يومين", "أيام", "يومًا"], [3600, "ساعة", "ساعتين", "ساعات", "ساعة"], [60, "دقيقة", "دقيقتين", "دقائق", "دقيقة"]];
    for (var i = 0; i < U.length; i++) { var n = Math.floor(sec / U[i][0]); if (n < 1) continue; return n === 1 ? U[i][1] : n === 2 ? U[i][2] : nf.format(n) + " " + (n <= 10 ? U[i][3] : U[i][4]); }
    return "الآن";
  }
  /** «منذ…» المكتوبة في الصفحة من الخادم تُعاد بساعة جهاز الزائر (الصفحة قد تكون مخزّنة منذ ساعات). */
  function refreshAges(root) {
    $$("[data-age]", root).forEach(function (el) {
      var a = ageShort(Number(el.getAttribute("data-age"))), t = $("[data-age-text]", el);
      if (!a) return;
      if (t) t.textContent = a;
      el.setAttribute("aria-label", a === "الآن" ? "أُضيف الآن" : "منذ " + a);
    });
    $$("[data-ago]", root).forEach(function (el) {
      var a = ageShort(Number(el.getAttribute("data-ago")));
      if (a) el.textContent = a === "الآن" ? "الآن" : "منذ " + a;
    });
  }
  refreshAges(document);
  /** شارة «جديد» (مثل wk_new_badge في PHP): تُحسب من وقت النشر لحظة الرسم، فلا تطيل البيانات المخزّنة عمرها. */
  function isNew(time) { return !!(W.fresh && time && Date.now() / 1000 - time < W.fresh.days * 86400); }
  function newHTML(time) { return isNew(time) ? '<span class="new-tag" data-new="' + Number(time) + '">' + esc(W.fresh.text) + "</span>" : ""; }
  // صفحة مخزّنة منذ مدة: نزيل ما انتهى من شاراتها.
  $$("[data-new]").forEach(function (el) { if (!isNew(Number(el.getAttribute("data-new")))) el.remove(); });
  var SI = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
  function statsHTML(views, time) {
    var v = nf.format(views || 0), age = ageShort(time);
    return '<span class="card-stats"><span class="stat" title="المشاهدات">' + SI + '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>' + v + "</span>" +
      (age ? '<span class="stat" title="مدة الإضافة">' + SI + '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>' + esc(age) + "</span>" : "") + "</span>";
  }
  function avatarHTML(name, url, size) {
    if (!name) return "";
    var h = 7; Array.from(name).forEach(function (c) { h = (h * 31 + c.charCodeAt(0)) % 360; });
    return '<span class="s-avatar" aria-hidden="true" style="width:' + size + "px;height:" + size + "px;font-size:" + Math.round(size * 0.46) + "px;--h:" + h + '">' +
      (url ? '<img src="' + esc(url) + '" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display=\'none\'">' : "") + "<span>" + esc(Array.from(name.trim())[0] || "") + "</span></span>";
  }
  function miniCard(v, i) {
    return '<li><a href="' + esc(v.url) + '" class="card"><div class="thumb" style="--h:' + (((i || 0) * 47) % 360) + '">' +
      (v.thumb ? '<img src="' + esc(v.thumb) + '" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display=\'none\'">' : "") +
      (v.duration ? '<span class="dur">' + clock(v.duration) + "</span>" : "") + newHTML(v.time) + '</div><div class="card-row">' + avatarHTML(v.series, v.seriesCover, 36) +
      '<div class="card-text"><h3>' + esc(v.title) + '</h3><p class="card-sub">' + (v.series ? '<span class="card-series">' + esc(v.series) + "</span>" : "") + statsHTML(v.viewsN, v.time) + "</p></div></div></a></li>";
  }
  function loadCards(ids, box, done) {
    if (!ids.length) { done && done(0); return; }
    api("videos?ids=" + ids.join(",")).then(function (list) {
      box.innerHTML = list.map(miniCard).join("");
      done && done(list.length);
    }).catch(function () { done && done(0); });
  }
  var cont = $("[data-wk-continue]");
  if (cont) {
    var ids = history().slice(0, Number(cont.dataset.count) || 2).map(function (h) { return h.id; });
    loadCards(ids, $("[data-wk-continue-list]"), function (n) { cont.hidden = n === 0; });
  }
  /**
   * الترتيب العشوائي في كل زيارة: الخادم يرسم الرئيسية، لكن الصفحة قد تكون مخزّنة (cache) فيراها الجميع بترتيب واحد.
   * فيخلط المتصفح البطاقات هنا: «الجديد والأكثر مشاهدة» فيما بينها، والبقية فيما بينها، مع إبقاء أحجام الصفوف كما هي.
   */
  function shuffleArr(a) { for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = a[i]; a[i] = a[j]; a[j] = t; } return a; }
  var homeShuffle = !!$("[data-wk-shuffle]");
  if (homeShuffle) {
    ["top", "rest"].forEach(function (g) {
      var rows = $$('[data-wk-shuffle] ul[data-group="' + g + '"]');
      // الأحجام تُقرأ قبل أي نقل (نقل بطاقة من صف إلى آخر يغيّر عدد بطاقات الصفين).
      var sizes = rows.map(function (ul) { return ul.children.length; });
      var cards = shuffleArr(rows.reduce(function (all, ul) { return all.concat($$(":scope > li", ul)); }, []));
      var k = 0;
      rows.forEach(function (ul, r) { for (var i = 0; i < sizes[r]; i++) ul.appendChild(cards[k++]); });
    });
  }
  // صفحة المجموعة بالترتيب العشوائي: خلط جديد في كل زيارة حتى لو كانت الصفحة مخزّنة.
  $$("[data-wk-shuffle-list]").forEach(function (ul) {
    shuffleArr($$(":scope > li", ul)).forEach(function (li) { ul.appendChild(li); });
    // «ابدأ المشاهدة» يفتح الأولى كما تظهر بعد الخلط.
    var go = $$("[data-wk-first]")[0], first = $$("a", ul)[0];
    if (go && first) go.href = first.href;
  });
  // المقاطع القصيرة يخلطها الخادم دائمًا (أيًّا كان إعداد الترتيب)، فيخلطها المتصفح دائمًا كذلك.
  $$(".home-shorts-row").forEach(function (ul) { shuffleArr($$(":scope > li", ul)).forEach(function (li) { ul.appendChild(li); }); });

  // تحميل تدريجي لبقية فيديوهات الرئيسية.
  var moreBox = $("[data-wk-more]"), moreEnd = $("[data-wk-more-sentinel]");
  if (moreBox && moreEnd && "IntersectionObserver" in window) {
    var queue = []; try { queue = JSON.parse(moreBox.getAttribute("data-wk-more")) || []; } catch (e) {}
    if (homeShuffle) shuffleArr(queue);
    var busy = false, fails = 0;
    var pump = function () {
      if (busy || !queue.length) return;
      busy = true;
      var chunk = queue.splice(0, 24), ok = false;
      api("videos?ids=" + chunk.join(",")).then(function (list) {
        ok = true; fails = 0;
        var by = {}; list.forEach(function (v) { by[v.id] = v; });
        moreBox.insertAdjacentHTML("beforeend", chunk.map(function (id, k) { return by[id] ? miniCard(by[id], k) : ""; }).join(""));
      }).catch(function () { queue = chunk.concat(queue); }).finally(function () {
        busy = false;
        if (!queue.length) { io2.disconnect(); moreEnd.remove(); return; }
        // فشل الطلب (انقطاع لحظي): نعيد المحاولة وحدنا بعد مهلة تتزايد، بدل انتظار تمرير جديد.
        if (!ok && fails < 5) { fails++; setTimeout(pump, 2000 * fails); return; }
        // نجح ولا يزال آخر القائمة ظاهرًا (شاشة طويلة): نكمل.
        var r = moreEnd.getBoundingClientRect();
        if (ok && r.top < window.innerHeight + 600) pump();
      });
    };
    var io2 = new IntersectionObserver(function (en) { if (en[0].isIntersecting) pump(); }, { rootMargin: "600px" });
    io2.observe(moreEnd);
  }
  var histBox = $("[data-wk-history]");
  if (histBox) {
    var empty = $("[data-wk-history-empty]"), clear = $("[data-wk-history-clear]");
    var all = history().map(function (h) { return h.id; }).slice(0, 100);
    if (!all.length) empty.hidden = false;
    loadCards(all, histBox, function (n) { empty.hidden = n > 0; clear.hidden = n === 0; });
    clear.addEventListener("click", function () {
      if (!confirm("مسح سجل المشاهدة من هذا الجهاز؟")) return;
      store.set("wk-history", []);
      histBox.innerHTML = "";
      empty.hidden = false;
      clear.hidden = true;
    });
  }

  /* ───────── تبويبات الرئيسية في الصفحة نفسها (كما في الموقع القديم) ───────── */
  /* تبويب «الجديد» يُحمَّل عند فتحه أول مرة فقط. */
  var newLoaded = false;
  function loadNew() {
    var box = $("[data-lazy-new]");
    if (!box || newLoaded) return;
    newLoaded = true;
    var g = $("[data-new-grid]", box);
    g.innerHTML = '<li class="empty-note">جارٍ التحميل…</li>';
    api("latest").then(function (d) {
      g.innerHTML = d.videos.length ? d.videos.map(miniCard).join("") : '<li class="empty-note">لا توجد فيديوهات بعد.</li>';
      if (d.shorts.length) { $("[data-new-shorts-grid]", box).innerHTML = d.shorts.map(miniCard).join(""); $("[data-new-shorts]", box).hidden = false; }
    }).catch(function () { newLoaded = false; g.innerHTML = '<li class="empty-note">تعذّر التحميل، أعد المحاولة.</li>'; });
  }
  var tabBar = $("[data-wk-tabs]");
  if (tabBar) {
    var panels = { all: $('[data-panel="all"]'), "new": $('[data-panel="new"]'), cat: $('[data-panel="cat"]') };
    var catCache = {};
    var show = function (id) {
      $$("[data-tab]", tabBar).forEach(function (b) { b.setAttribute("aria-selected", String(b.dataset.tab === id)); b.classList.toggle("on", b.dataset.tab === id); });
      var kind = id.indexOf("cat:") === 0 ? "cat" : id;
      if (kind === "new") loadNew();
      Object.keys(panels).forEach(function (k) { if (panels[k]) panels[k].hidden = k !== kind; });
      if (kind !== "cat") return;
      var grid = $("[data-cat-grid]"), empty = $("[data-cat-empty]"), cid = id.slice(4);
      var paint = function (list) { grid.innerHTML = list.map(miniCard).join(""); empty.hidden = list.length > 0; };
      if (catCache[cid]) return paint(catCache[cid]);
      grid.innerHTML = '<li class="empty-note">جارٍ التحميل…</li>'; empty.hidden = true;
      api("category?id=" + encodeURIComponent(cid)).then(function (list) { catCache[cid] = list; if (tabBar.querySelector('[aria-selected="true"]').dataset.tab === id) paint(list); })
        .catch(function () { grid.innerHTML = ""; empty.hidden = false; });
    };
    tabBar.addEventListener("click", function (e) {
      var b = e.target.closest("[data-tab]");
      if (!b) return;
      show(b.dataset.tab);
      b.scrollIntoView({ block: "nearest", inline: "nearest" });
    });
    var firstTab = $("[data-tab]", tabBar);
    if (firstTab && (firstTab.dataset.tab.indexOf("cat:") === 0 || firstTab.dataset.tab === "new")) show(firstTab.dataset.tab);
  }

  /* ───────── المشغّل المصغّر على الجوال (lib/miniPlayer.tsx و components/MiniPlayer.tsx في الموقع القديم) ─────────
   * الموقع القديم كان صفحة واحدة فيبقى الفيديو يعمل أثناء التنقل. هنا كل صفحة تُحمَّل من جديد، فأقرب سلوك:
   * عند مغادرة صفحة الفيديو وهو يعمل (أو سحبه لأسفل / زر التصغير) يُحفظ الفيديو وموضعه، وفي الصفحة التالية
   * يظهر شريط مصغّر أسفل الشاشة يكمل من الثانية نفسها؛ الضغط عليه يعيد صفحة الفيديو، و✕ يغلقه.
   * على الشاشات الصغيرة فقط (≤ 1199px كما في القديم)، ويُغلق في صفحات لها مشغّلها الخاص (المقاطع القصيرة والإذاعة). */
  (function () {
    var KEY = "wk-mp", BACK = "wk-mp-back", narrowQ = window.matchMedia("(max-width: 1199px)");
    var ss = {
      get: function (k) { try { return JSON.parse(sessionStorage.getItem(k) || "null"); } catch (e) { return null; } },
      set: function (k, v) { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
      del: function (k) { try { sessionStorage.removeItem(k); } catch (e) {} },
    };
    var V = W.video;

    if (!V) {
      if (W.ownPlayer) { ss.del(KEY); return; }
      var t = ss.get(KEY);
      if (!t || !narrowQ.matches) return;
      var mp = document.createElement("div");
      mp.className = "mp mp--mini";
      mp.setAttribute("role", "region");
      mp.setAttribute("aria-label", "مشغّل الفيديو");
      var start = Math.max(0, Math.floor(t.t || 0));
      var player = t.yt
        ? '<div class="player player--yt player--native dp" data-wk-yt="' + esc(t.yt) + '" data-autoplay="1" data-start="' + start + '"></div>'
        : '<div class="player dp" ' + (t.custom ? "data-wk-dp" : "data-wk-frame") + ' data-drive="' + esc(t.drive) + '" data-title="' + esc(t.title) + '" data-autoplay="1" data-start="' + start + '"></div>';
      mp.innerHTML = '<div class="mp-frame">' + player + "</div>" +
        '<div class="mp-info"><strong>' + esc(t.title) + "</strong>" + (t.series ? "<small>" + esc(t.series) + "</small>" : "") + "</div>" +
        '<button type="button" class="mp-hit" aria-label="العودة إلى الفيديو: ' + esc(t.title) + '"></button>' +
        '<button type="button" class="mp-close" aria-label="إغلاق المشغّل المصغّر" title="إغلاق">' + '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
      document.body.appendChild(mp);
      document.documentElement.dataset.mp = "mini";
      var box = $(".mp-frame .player", mp);
      var save = function () { if (box.wkTime) { t.t = box.wkTime(); ss.set(KEY, t); } };
      $(".mp-hit", mp).addEventListener("click", function () { save(); location.href = t.url; });
      $(".mp-close", mp).addEventListener("click", function () {
        ss.del(KEY);
        mp.parentNode.removeChild(mp);
        delete document.documentElement.dataset.mp;
      });
      // التنقل إلى صفحة أخرى: يكمل المصغّر من موضعه الجديد.
      window.addEventListener("pagehide", save);
      return;
    }

    // صفحة الفيديو: إن جئنا من المصغّر لهذا الفيديو نكمل من موضعه (مشغّل درايف الخاص يتذكّر موضعه بنفسه).
    var watch = $("[data-wk-watch]"), box2 = watch && $(".player", watch);
    var prev = ss.get(KEY);
    if (prev && prev.id === V.id && box2) { box2.dataset.autoplay = "1"; if (prev.t >= 1) box2.dataset.start = String(Math.floor(prev.t)); }
    ss.del(KEY);
    if (!watch || !box2) return;
    var track = function () { return { id: V.id, title: V.title, series: V.series, drive: V.drive, yt: V.yt, url: V.url, custom: V.custom, t: box2.wkTime ? box2.wkTime() : 0 }; };
    var minimize = function () {
      ss.set(KEY, track());
      // التصغير يعود إلى الرئيسية دائمًا، والفيديو يكمل في الشريط المصغّر هناك.
      location.href = W.home;
    };
    // المقبض تحت الفيديو وطبقة السحب فوق أعلاه: على الشاشات الصغيرة فقط.
    var handle = $(".wk-mp-handle", watch), swipe = $(".wk-mp-swipe", watch);
    var syncHandle = function () { [handle, swipe].forEach(function (el) { if (el) el.hidden = !narrowQ.matches; }); };
    syncHandle();
    if (narrowQ.addEventListener) narrowQ.addEventListener("change", syncHandle);
    if (handle) $("[data-wk-mp-min]", handle).addEventListener("click", minimize);
    // السحب لأسفل من المقبض أو من أعلى الفيديو يصغّره (أكثر من 70 بكسل، أو سحبة سريعة).
    var drag = null;
    $$("[data-wk-mp-grab]", watch).forEach(function (grab) {
      grab.addEventListener("pointerdown", function (e) { drag = { y0: e.clientY, t0: performance.now() }; try { grab.setPointerCapture(e.pointerId); } catch (er) {} watch.classList.add("mp--drag"); });
      grab.addEventListener("pointermove", function (e) {
        if (!drag) return;
        var dy = Math.max(0, Math.min(280, e.clientY - drag.y0));
        watch.style.transform = "translateY(" + dy + "px)"; watch.style.opacity = String(1 - dy / 380);
      });
      grab.addEventListener("pointerup", function (e) { end(e, false); });
      grab.addEventListener("pointercancel", function (e) { end(e, true); });
    });
    function end(e, cancel) {
      if (!drag) return;
      var dy = e.clientY - drag.y0, flick = dy > 30 && dy / Math.max(1, performance.now() - drag.t0) > 0.5;
      drag = null;
      watch.classList.remove("mp--drag");
      if (!cancel && (dy > 70 || flick)) { watch.style.transform = "translateY(90px)"; watch.style.opacity = "0"; minimize(); }
      else { watch.style.transform = ""; watch.style.opacity = ""; }
    }
    // مغادرة صفحة الفيديو إلى صفحة أخرى من الموقع والفيديو يعمل: يكمل في الشريط المصغّر هناك.
    document.addEventListener("click", function (e) {
      var a = e.target.closest && e.target.closest("a[href]");
      if (!a || !narrowQ.matches || e.defaultPrevented || a.target === "_blank" || e.ctrlKey || e.metaKey || e.shiftKey) return;
      var u; try { u = new URL(a.href, location.href); } catch (er) { return; }
      if (u.origin !== location.origin || u.pathname === location.pathname) return;
      if (box2.wkPlaying && box2.wkPlaying()) ss.set(KEY, track());
    });
  })();

  /* ───────── الإعجاب والمشاركة والبلاغ ───────── */
  var liked = store.get("wk-liked", {});
  // دالة واحدة لربط زر الإعجاب، تُستعمل لأزرار الصفحة ولما يُضاف لاحقًا (المقاطع القصيرة المحمّلة تدريجيًا).
  function bindLike(b) {
    if (b.dataset.bound) return;
    b.dataset.bound = "1";
    var id = Number(b.getAttribute("data-wk-like"));
    b.setAttribute("aria-pressed", liked[id] ? "true" : "false");
    b.classList.toggle("on", !!liked[id]);
    b.addEventListener("click", function () {
      var on = !liked[id];
      var span = $("[data-wk-likes]", b);
      b.setAttribute("aria-pressed", String(on));
      b.classList.toggle("on", on);
      b.disabled = true;
      api("like", { method: "POST", body: { id: id, delta: on ? 1 : -1 } }).then(function (r) {
        if (on) liked[id] = 1; else delete liked[id];
        store.set("wk-liked", liked);
        span.textContent = nf.format(r.likes);
      }).catch(function () { b.setAttribute("aria-pressed", String(!on)); b.classList.toggle("on", !on); toast("تعذّر تسجيل الإعجاب، حاول بعد قليل."); })
        .finally(function () { b.disabled = false; });
    });
  }
  $$("[data-wk-like]").forEach(bindLike);

  /** «لا مشاهدات / مشاهدة واحدة / مشاهدتان / 5 مشاهدات / 11 مشاهدة» (مثل wk_views_old في PHP). */
  function viewsOld(n) {
    if (n === 0) return "لا مشاهدات";
    if (n === 1) return "مشاهدة واحدة";
    if (n === 2) return "مشاهدتان";
    return nf.format(n) + (n <= 10 ? " مشاهدات" : " مشاهدة");
  }
  /**
   * الفيديوهات المقترحة: ٨ — أول اثنين عشوائيًا من التصنيف نفسه، والستة الباقية عشوائية من الموقع.
   * يُعاد الاختيار في كل زيارة (الصفحة قد تكون مخزّنة)، ويبقى اختيار الخادم إن تعذّر الجلب.
   */
  // الترويسة زجاجية عند النزول (الشكل المرح، look.css).
  var onScroll = function () { document.documentElement.classList.toggle("is-scrolled", window.scrollY > 8); };
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  // صفحة الفيديو قد تكون مخزّنة (cache): نحدّث عدد الإعجابات والمشاهدات من الخادم.
  var counted = false;
  function freshCounts(list) {
    var it = (Array.isArray(list) ? list : []).filter(function (v) { return v.id === W.postId; })[0];
    if (!it) return;
    var vEl = $("[data-wk-views]");
    if (vEl && typeof it.viewsN === "number") vEl.textContent = viewsOld(it.viewsN);
    $$("[data-wk-like=\"" + W.postId + "\"] [data-wk-likes]").forEach(function (s) {
      // لا نكتب فوق رقم أحدث جاء للتو من ضغطة إعجاب.
      if (typeof it.likes === "number" && !s.closest("[data-wk-like]").disabled) s.textContent = nf.format(it.likes);
    });
  }
  var sugList = $("[data-wk-sug]");
  if (sugList) (function () {
    var parse = function (k) { try { return JSON.parse(sugList.getAttribute(k)) || []; } catch (e) { return []; } };
    var total = Number(sugList.dataset.total) || 6, catN = Number(sugList.dataset.catN) || 2;
    var pick = shuffleArr(parse("data-cat")).slice(0, catN);
    shuffleArr(parse("data-all")).some(function (id) { if (pick.indexOf(id) < 0) pick.push(id); return pick.length >= total; });
    if (!pick.length) return;
    // المقترحات وأعداد هذا الفيديو في طلب واحد.
    var own = W.postId && pick.indexOf(W.postId) < 0 ? [W.postId] : [];
    counted = own.length > 0;
    api("videos?ids=" + pick.concat(own).join(",")).then(function (list) {
      if (!Array.isArray(list) || !list.length) return;
      if (counted) freshCounts(list);
      var by = {}; list.forEach(function (v) { by[v.id] = v; });
      var html = pick.filter(function (id) { return by[id]; }).map(function (id) {
        var v = by[id];
        return '<li><a href="' + esc(v.url) + '" class="sug"><span class="sug-thumb">' +
          (v.thumb ? '<img src="' + esc(v.thumb) + '" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display=\'none\'">' : "") +
          (v.duration ? '<span class="dur">' + clock(v.duration) + "</span>" : "") + newHTML(v.time) + "</span>" +
          '<span class="sug-info"><strong>' + esc(v.title) + '</strong><small class="card-sub">' + (v.series ? '<span class="card-series">' + esc(v.series) + "</span>" : "") + statsHTML(v.viewsN, v.time) + "</small></span></a></li>";
      }).join("");
      if (html) sugList.innerHTML = html;
    }).catch(function () {});
  })();

  if (!counted && W.postId && $("[data-wk-views], [data-wk-likes]")) api("videos?ids=" + W.postId).then(freshCounts).catch(function () {});
  function bindShare(b) {
    if (b.dataset.bound) return;
    b.dataset.bound = "1";
    b.addEventListener("click", function () {
      var url = b.getAttribute("data-url") || location.href;
      var title = b.getAttribute("data-title") || document.title;
      if (navigator.share) { navigator.share({ title: title, url: url }).catch(function () {}); return; }
      (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () { toast("نُسخ الرابط."); }).catch(function () { prompt("انسخ الرابط:", url); });
    });
  }
  $$("[data-wk-share]").forEach(bindShare);
  $$("[data-wk-report]").forEach(function (b) {
    b.addEventListener("click", function () {
      var id = Number(b.getAttribute("data-wk-report"));
      var reasons = ["الفيديو لا يعمل", "محتوى غير مناسب", "عنوان أو تصنيف خاطئ", "جودة سيئة", "سبب آخر"];
      var dlg = document.createElement("dialog");
      dlg.className = "dlg";
      dlg.innerHTML = '<form method="dialog" class="dlg__body"><h2>الإبلاغ عن مشكلة</h2>' +
        reasons.map(function (r, i) { return '<label class="radio-line"><input type="radio" name="reason" value="' + esc(r) + '"' + (i === 0 ? " checked" : "") + "> " + esc(r) + "</label>"; }).join("") +
        '<label class="field"><span>تفاصيل (اختياري)</span><textarea name="note" maxlength="500" rows="3"></textarea></label>' +
        '<div class="dlg__acts"><button class="btn" value="send">إرسال البلاغ</button><button class="btn btn--ghost" value="cancel" formnovalidate>إلغاء</button></div></form>';
      document.body.appendChild(dlg);
      dlg.addEventListener("close", function () {
        if (dlg.returnValue === "send") {
          var f = $("form", dlg);
          api("report", { method: "POST", body: { id: id, reason: f.reason.value, note: f.note.value } })
            .then(function () { toast("وصل البلاغ، شكرًا لك."); })
            .catch(function (e) { toast(e.message || "تعذّر إرسال البلاغ."); });
        }
        dlg.remove();
      });
      dlg.showModal();
    });
  });

  /* ───────── المقاطع القصيرة (components/ShortsFeed.tsx في الموقع القديم) ───────── */
  var feedWrap = $("[data-wk-shorts-feed]");
  if (feedWrap && "IntersectionObserver" in window) (function () {
    var feed = $(".shorts-feed", feedWrap);
    var pool = []; try { pool = JSON.parse(feedWrap.getAttribute("data-pool")) || []; } catch (e) {}
    var start = Number(feedWrap.getAttribute("data-start")) || 0;
    pool = pool.filter(function (id) { return id !== start; });
    // الترتيب عشوائي في كل زيارة، والمختار أولًا؛ وعند نفاد القائمة دفعة مخلوطة جديدة فلا ينتهي التقليب.
    var queue = (start ? [start] : []).concat(shuffleArr(pool.slice()));
    var htmlOf = {}, loading = false, tries = 0, active = -1, touchT = null;
    function slides() { return $$(".short-slide", feed); }
    function refill() { if (!queue.length && pool.length > 1) queue = shuffleArr(pool.slice()); }
    function append(ids) {
      ids.forEach(function (id) {
        if (!htmlOf[id]) return;
        feed.insertAdjacentHTML("beforeend", htmlOf[id]);
        var s = feed.lastElementChild;
        $$("[data-wk-like]", s).forEach(bindLike);
        $$("[data-wk-share]", s).forEach(bindShare);
        io.observe(s);
      });
      var wait = $(".shorts-empty", feed);
      if (wait && slides().length) wait.parentNode.removeChild(wait);
      else if (wait && !queue.length) wait.textContent = "لا توجد مقاطع قصيرة بعد.";
      paintNav();
    }
    function load() {
      if (loading) return;
      refill();
      if (!queue.length) return;
      var ids = queue.splice(0, 12), need = ids.filter(function (id) { return !htmlOf[id]; });
      if (!need.length) return append(ids);
      loading = true;
      api("shorts?ids=" + need.join(",")).then(function (list) {
        tries = 0;
        (list || []).forEach(function (it) { htmlOf[it.id] = it.html; });
        append(ids);
      }).catch(function () {
        queue = ids.concat(queue);
        if (++tries < 4) setTimeout(function () { loading = false; load(); }, 2000 * tries);
        else { var w = $(".shorts-empty", feed); if (w) w.textContent = "تعذّر التحميل، أعد المحاولة."; }
      }).finally(function () { if (tries === 0 || tries >= 4) loading = false; });
    }
    function deactivate(s) {
      s.classList.remove("is-active");
      var f = $(".short-frame iframe", s); if (f) f.parentNode.removeChild(f);
      var sw = $(".short-swipe", s); if (sw) sw.hidden = false;
    }
    function activate(i) {
      var list = slides(), s = list[i];
      if (!s || i === active) return;
      if (list[active]) deactivate(list[active]);
      active = i;
      s.classList.add("is-active");
      var src = s.getAttribute("data-src");
      src += (src.indexOf("?") > -1 ? "&" : "?") + "autoplay=1";
      // المقطع الحالي وحده يُحمَّل مشغّله، والبقية صور مصغّرة؛ الإطار فوق الصورة وتحت طبقة السحب والعنوان.
      $(".short-swipe", s).insertAdjacentHTML("beforebegin", '<iframe src="' + esc(src) + '" title="مشغّل الفيديو — ' + esc(s.getAttribute("aria-label") || "") + '" allow="autoplay; encrypted-media; fullscreen" allowfullscreen sandbox="allow-scripts allow-same-origin allow-presentation" referrerpolicy="no-referrer"></iframe>');
      var id = Number(s.getAttribute("data-id"));
      addHistory(id); countView(id);
      if (i >= list.length - 3) load();
      paintNav();
    }
    function paintNav() {
      var n = slides().length;
      $$("[data-nav]", feedWrap).forEach(function (b) { b.disabled = b.dataset.nav === "-1" ? active <= 0 : (active >= n - 1 && !queue.length && pool.length <= 1); });
    }
    function go(i) { var s = slides()[i]; if (s) feed.scrollTo({ top: s.offsetTop, behavior: "smooth" }); }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting && en.intersectionRatio >= 0.6) activate(slides().indexOf(en.target)); });
    }, { root: feed, threshold: [0.6] });
    feedWrap.addEventListener("click", function (e) { var b = e.target.closest("[data-nav]"); if (b) go(active + Number(b.dataset.nav)); });
    window.addEventListener("keydown", function (e) {
      var t = e.target;
      if (t && /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)) return;
      if (e.key === "ArrowDown" || e.key === "PageDown") { e.preventDefault(); go(active + 1); }
      else if (e.key === "ArrowUp" || e.key === "PageUp") { e.preventDefault(); go(active - 1); }
    });
    // نقرة (لا سحب) على طبقة السحب: تُفتح للمس ٤ ثوانٍ ليُشغَّل المقطع أو يُوقَف من مشغّله نفسه.
    var tap = null;
    feed.addEventListener("pointerdown", function (e) { if (e.target.classList.contains("short-swipe")) tap = { x: e.clientX, y: e.clientY, t: Date.now(), el: e.target }; });
    feed.addEventListener("pointerup", function (e) {
      var s = tap; tap = null;
      if (!s || Math.hypot(e.clientX - s.x, e.clientY - s.y) > 10 || Date.now() - s.t > 400) return;
      s.el.hidden = true;
      clearTimeout(touchT);
      touchT = setTimeout(function () { s.el.hidden = false; }, 4000);
    });
    load();
  })();

  /* ───────── الموقع والمواقيت ───────── */
  function coords() {
    var c = store.get("wk-coords", null);
    if (c && typeof c.lat === "number") return c;
    var tz = C && C.approxFromTimezone ? C.approxFromTimezone() : null;
    return tz || (C ? C.FALLBACK_COORDS : { lat: 30.0444, lng: 31.2357 });
  }
  function locate(cb) {
    if (!navigator.geolocation) return cb && cb(false);
    navigator.geolocation.getCurrentPosition(function (p) {
      var prev = store.get("wk-coords", null);
      store.set("wk-coords", { lat: +p.coords.latitude.toFixed(3), lng: +p.coords.longitude.toFixed(3), exact: true });
      // من ينتظر الموقع (صفحة المواقيت) يعيد الحساب، حتى في التحديث الصامت عند فتح الصفحة.
      if (!prev || !prev.exact || prev.lat !== +p.coords.latitude.toFixed(3) || prev.lng !== +p.coords.longitude.toFixed(3)) window.dispatchEvent(new Event("wk-coords"));
      cb && cb(true);
    }, function () { cb && cb(false); }, { maximumAge: 6 * 3600e3, timeout: 15000 });
  }
  // إن سبق أن سمح الزائر بالموقع نحدّثه بصمت (بلا نافذة إذن).
  if (navigator.permissions && navigator.geolocation) navigator.permissions.query({ name: "geolocation" }).then(function (s) { if (s.state === "granted") locate(); }).catch(function () {});

  var adhanCfg = C && W.adhan ? C.cleanAdhan(W.adhan) : null;
  function slots(now) {
    if (!C) return [];
    var c = coords();
    var adj = (adhanCfg && adhanCfg.adjust) || {};
    return C.slotsAround(now || new Date(), c.lat, c.lng).map(function (s) {
      return { id: s.id, label: s.label, at: new Date(s.at.getTime() + (adj[s.id] || 0) * 60000) };
    });
  }
  // أرقام لاتينية كبقية الموقع (ar-u-nu-latn)، مع «ص/م».
  var timeFmt = new Intl.DateTimeFormat("ar-EG-u-nu-latn", { hour: "numeric", minute: "2-digit" });
  var dayFmt = new Intl.DateTimeFormat("ar-EG-u-nu-latn", { weekday: "long", day: "numeric", month: "long" });

  var prayerBox = $("[data-wk-prayer]");
  if (prayerBox && C) (function () {
    var list = $("[data-wk-prayer-list]"), count = $("[data-wk-next-count]"), label = $("[data-wk-next-label]"), loc = $("[data-wk-prayer-loc]"), dayEl = $("[data-wk-prayer-day]");
    var ORDER = ["fajr", "dhuhr", "asr", "maghrib", "isha"];
    /** صلوات «يوم» واحد بالترتيب: من فجره إلى عشائه (العشاء قد يقع بعد منتصف الليل في الدول الشمالية صيفًا). */
    function dayGroup(all, day) {
      var fajr = all.find(function (s) { return s.id === "fajr" && s.at.toDateString() === day.toDateString(); });
      if (!fajr) return [];
      var out = [fajr];
      for (var i = 1; i < ORDER.length; i++) {
        var s = all.find(function (x) { return x.id === ORDER[i] && x.at >= out[out.length - 1].at; });
        if (s) out.push(s);
      }
      return out;
    }
    function draw() {
      var now = new Date();
      var all = slots(now);
      var today = dayGroup(all, now);
      // بعد العشاء: قائمة الغد، والعدّاد لفجره.
      var showTomorrow = today.length === 5 && now >= today[4].at;
      var day = showTomorrow ? new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1) : now;
      var shownList = showTomorrow ? dayGroup(slots(day), day) : today;
      var next = all.find(function (s) { return s.at > now; });
      if (dayEl) dayEl.textContent = (showTomorrow ? "غدًا — " : "اليوم — ") + dayFmt.format(day);
      // الشروق (للعلم، ليس صلاة ولا أذان له): الظهر هو منتصف النهار الشمسي، فالشروق = 2×الظهر − المغرب
      // (بالمواقيت قبل تعديل اللوحة بالدقائق، فتعديل الصلوات لا يحرّك الشروق).
      var rows = shownList.slice();
      var dh = rows.find(function (s) { return s.id === "dhuhr"; }), mg = rows.find(function (s) { return s.id === "maghrib"; });
      if (dh && mg) {
        var adj = (adhanCfg && adhanCfg.adjust) || {};
        var sunrise = new Date(2 * (dh.at.getTime() - (adj.dhuhr || 0) * 60000) - (mg.at.getTime() - (adj.maghrib || 0) * 60000));
        rows.splice(rows.indexOf(dh), 0, { id: "sunrise", label: "الشروق", at: sunrise, info: true });
      }
      list.innerHTML = rows.map(function (s) {
        var cur = !s.info && next && s.id === next.id && Math.abs(s.at - next.at) < 60000;
        return "<li" + (cur ? ' aria-current="true"' : "") + (s.info ? ' class="prayer__info"' : "") + "><span>" + esc(s.label) + "</span><time>" + esc(timeFmt.format(s.at)) + "</time></li>";
      }).join("");
      var c = coords();
      loc.textContent = c.exact ? "حسب موقعك الحالي." : "حسب موقع تقريبي من المنطقة الزمنية لجهازك.";
      var drawnDay = now.toDateString(), redrawing = false;
      function tick() {
        // منتصف الليل أو حلول الصلاة: نعيد الرسم مرة واحدة.
        if (!redrawing && new Date().toDateString() !== drawnDay) { redrawing = true; return draw(); }
        if (!next) return;
        var left = Math.max(0, Math.round((next.at - new Date()) / 1000));
        label.textContent = "صلاة " + next.label + " بعد";
        count.textContent = [Math.floor(left / 3600), Math.floor((left % 3600) / 60), left % 60].map(function (n) { return String(n).padStart(2, "0"); }).join(":");
        if (left === 0 && !redrawing) { redrawing = true; setTimeout(draw, 1500); }
      }
      clearInterval(draw.t);
      tick();
      draw.t = setInterval(tick, 1000);
    }
    draw();
    window.addEventListener("wk-coords", draw);
    $("[data-wk-locate]").addEventListener("click", function (e) {
      var b = e.currentTarget;
      b.disabled = true;
      locate(function (ok) { b.disabled = false; if (!ok) toast("لم نتمكن من معرفة موقعك؛ تحقق من إذن الموقع في المتصفح."); draw(); });
    });
  })();

  /* ───────── قارئ الأذكار ───────── */
  var reader = $("[data-wk-adhkar-page]");

  /**
   * أذكار الوقت الحالي بتوقيت جهاز الزائر وأوقات الأذكار في اللوحة: { kind } داخل الوقت،
   * أو { kind: null, next: { kind, start } } خارجه. إن كانت الأذكار معطّلة في اللوحة (لا أوقات لها)
   * نعرض الصباح قبل الظهر والمساء بعده كي لا تبقى الصفحة فارغة.
   */
  function adhkarState(now) {
    var fallback = { kind: new Date(now).getHours() < 12 ? "morning" : "evening" };
    if (!C || !W.adhkar) return fallback;
    var cfg = C.cleanAdhkar(W.adhkar), all = slots(new Date(now));
    var w = C.activeAdhkarWindow(cfg, all, now);
    if (w) return { kind: w.kind };
    for (var m = 5; m <= 24 * 60; m += 5) {
      var n = C.activeAdhkarWindow(cfg, all, now + m * 60000);
      if (n) return { kind: null, next: { kind: n.kind, start: n.start } };
    }
    return fallback;
  }

  if (reader) (function () {
    var title = $("[data-adhkar-title]"), off = $("[data-adhkar-off]", reader), wait = $("[data-adhkar-wait]", reader);
    var lists = $$("[data-wk-adhkar]", reader), shown;
    function apply() {
      var st = adhkarState(Date.now()), key = st.kind || "off:" + (st.next ? st.next.kind + st.next.start : "");
      if (key === shown) return;
      shown = key;
      if (wait) wait.hidden = true;
      lists.forEach(function (p) { p.hidden = p.getAttribute("data-wk-adhkar") !== st.kind; });
      off.hidden = !!st.kind;
      var list = st.kind && $('[data-wk-adhkar="' + st.kind + '"]', reader);
      if (title) title.textContent = list ? list.getAttribute("data-label") : "الأذكار";
      if (!st.kind && st.next) {
        var at = new Date(st.next.start), tomorrow = at.toDateString() !== new Date().toDateString();
        $("[data-adhkar-next]", off).textContent = "تبدأ " + (st.next.kind === "morning" ? "أذكار الصباح" : "أذكار المساء") + (tomorrow ? " غدًا" : "") + " الساعة " + timeFmt.format(at) + ".";
      }
    }
    lists.forEach(mountAdhkarList);
    apply();
    // الصفحة قد تبقى مفتوحة حتى يدخل وقت أو يخرج: نتحقق كل نصف دقيقة وعند العودة إليها.
    setInterval(apply, 30000);
    document.addEventListener("visibilitychange", function () { if (!document.hidden) apply(); });
  })();

  function mountAdhkarList(list) {
    var kind = list.getAttribute("data-wk-adhkar");
    var cards = $$(".dhikr", list);
    if (!cards.length) return;
    var key = "wk-adhkar-" + kind;
    // اليوم بتوقيت جهاز الزائر، ويُعاد حسابه مع كل ضغطة (الصفحة قد تبقى مفتوحة بعد منتصف الليل).
    var today = function () { return new Date().toDateString(); };
    var saved = store.get(key, {});
    if (saved.day !== today()) saved = { day: today(), c: {} };
    function fresh() { if (saved.day !== today()) { saved = { day: today(), c: {} }; paint(); } }
    var prog = $("[data-wk-adhkar-progress]", list), done = $("[data-wk-adhkar-done]", list);
    function paint() {
      var finished = 0;
      cards.forEach(function (card) {
        var id = card.dataset.id, rep = Number(card.dataset.repeat);
        var left = Math.max(0, rep - (saved.c[id] || 0));
        $("[data-left]", card).textContent = left ? nf.format(left) : "✓";
        card.classList.toggle("is-done", left === 0);
        // قارئ الشاشة يسمع كم بقي، لا عنوانًا ثابتًا.
        var btn = $(".dhikr__count", card);
        btn.setAttribute("aria-label", left ? "بقي " + nf.format(left) + " من " + nf.format(rep) + " — اضغط مع كل مرة" : "اكتمل هذا الذكر");
        btn.setAttribute("aria-disabled", left ? "false" : "true");
        if (!left) finished++;
      });
      prog.textContent = nf.format(finished) + " من " + nf.format(cards.length);
      var bar = $("[data-wk-adhkar-bar]", list);
      if (bar) bar.style.width = Math.round((finished / cards.length) * 100) + "%";
      done.hidden = finished < cards.length;
      if (finished === cards.length && C && W.adhkar) {
        var w = C.activeAdhkarWindow(C.cleanAdhkar(W.adhkar), slots(), Date.now());
        if (w && w.kind === kind) store.set(C.adhkarDoneKey(w), 1);
      }
    }
    cards.forEach(function (card) {
      $(".dhikr__count", card).addEventListener("click", function () {
        fresh();
        var id = card.dataset.id, rep = Number(card.dataset.repeat);
        if ((saved.c[id] || 0) >= rep) return;
        saved.c[id] = (saved.c[id] || 0) + 1;
        store.set(key, saved);
        if (navigator.vibrate) navigator.vibrate(12);
        paint();
        if (saved.c[id] >= rep) {
          var nextCard = cards.find(function (c) { return !c.classList.contains("is-done"); });
          if (nextCard) nextCard.scrollIntoView({ behavior: "smooth", block: "center" });
        }
      });
    });
    $("[data-wk-adhkar-reset]", list).addEventListener("click", function () { saved = { day: today(), c: {} }; store.set(key, saved); paint(); });
    document.addEventListener("visibilitychange", function () { if (!document.hidden) fresh(); });
    // القارئ بملء الشاشة للقائمة نفسها؛ «تم» في آخره يُكمل عدّاد القائمة كلها.
    var full = $("[data-wk-adhkar-full]", list);
    if (full && W.adhkar) {
      full.hidden = false;
      full.addEventListener("click", function () {
        var cfg = C ? C.cleanAdhkar(W.adhkar) : W.adhkar;
        openAdhkarReader(kind, cfg[kind], function () {
          fresh();
          cards.forEach(function (card) { saved.c[card.dataset.id] = Number(card.dataset.repeat); });
          store.set(key, saved);
          paint();
        });
      });
    }
    paint();
  }

  /* ───────── نافذة الأذان والتنبيه والأذكار ───────── */
  function fill(tpl, map) { return String(tpl || "").replace(/\{(\w+)\}/g, function (m, k) { return map[k] != null ? map[k] : m; }); }
  function dayKey(d) { return d.getFullYear() + "-" + (d.getMonth() + 1) + "-" + d.getDate(); }

  /* نافذة الأذان (components/AdhanPopup.tsx و AdhanCard.tsx في الموقع القديم) */
  var AUTOPLAY_WINDOW_MS = 90000;
  function fmtTimer(sec) { var x = Math.max(0, Math.ceil(sec)), m = Math.floor(x / 60); return (m < 10 ? "0" : "") + m + ":" + (x % 60 < 10 ? "0" : "") + (x % 60); }
  /** يوقف كل صوت أو فيديو يعمل في الصفحة (الإذاعة، مشغّل درايف، يوتيوب) كي لا يختلط بالتكبيرات. */
  function pauseOtherMedia() {
    $$("audio, video").forEach(function (m) { try { if (!m.paused) m.pause(); } catch (e) {} });
    $$('iframe[src*="youtube"]').forEach(function (f) {
      try { f.contentWindow.postMessage(JSON.stringify({ event: "command", func: "pauseVideo", args: [] }), "*"); } catch (e) {}
    });
  }

  /** silent: تبويب آخر يشغّل الأذان فعلًا، فهنا تظهر النافذة بلا صوت (ويبقى زر الصوت). */
  function showAdhan(slot, silent) {
    if ($(".adhan-overlay")) return;
    var cfg = adhanCfg;
    var lastFocus = document.activeElement;
    pauseOtherMedia();
    // قارئ الأذكار فوق كل شيء: يختفي أثناء الأذان ثم يعود كما كان (كما في الموقع القديم).
    var reading = $(".adhkar-reader");
    if (reading) reading.hidden = true;
    var promptEl = $(".adhkar-prompt");
    if (promptEl) promptEl.hidden = true;
    var doneKey = "wk-adhan:" + slot.id + ":" + dayKey(slot.at);
    var end = slot.at.getTime() + cfg.countdownMin * 60000;
    var opts = cfg.parentOptions || [];
    var ov = document.createElement("div");
    ov.className = "adhan-overlay";
    ov.innerHTML = '<div class="adhan-card" role="alertdialog" aria-modal="true" aria-labelledby="adhan-text">' +
      (cfg.closable ? '<button type="button" class="adhan-close" aria-label="إغلاق">✕</button>' : "") +
      '<img class="adhan-art" src="' + esc(cfg.imageUrl || W.mosque) + '" alt="مسجد" width="400" height="280">' +
      '<p id="adhan-text" class="adhan-text">' + esc(String(cfg.text || "").split("{prayer}").join(slot.label)) + "</p>" +
      '<div class="adhan-timer" role="timer" aria-live="off" aria-label="الوقت المتبقي">' + fmtTimer((end - Date.now()) / 1000) + "</div>" +
      (opts.length ? '<button type="button" class="adhan-parent">توجيه الوالدين</button>' : "") + "</div>";
    document.body.appendChild(ov);
    var card = $(".adhan-card", ov);
    // أثناء الأذان لا يُتصفَّح الموقع خلفها (AdhanLock): لا تمرير ولا تفاعل مع ما خلف النافذة.
    var prevOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = "hidden";
    var inert = Array.prototype.filter.call(document.body.children, function (e) { return e !== ov && !e.inert && e.tagName !== "SCRIPT"; });
    inert.forEach(function (e) { e.inert = true; });

    // الصوت: نسخ الصلاة من نقطة عشوائية، وإن فشلت نسخة ننتقل للتالية (AdhanCard).
    var list = C.audioSources(cfg, slot.id).map(function (u) { return u.charAt(0) === "/" && u.charAt(1) !== "/" ? W.theme + "/assets" + u : u; });
    var start = Math.floor(Math.random() * Math.max(1, list.length)), tried = 0;
    var audio = null, soundBtn = null, unlockOff = function () {};
    var autoPlay = !silent && Date.now() - slot.at.getTime() < AUTOPLAY_WINDOW_MS;
    function paintSound() {
      if (!soundBtn) return;
      var audible = audio && !audio.paused && !audio.muted;
      soundBtn.innerHTML = '<span aria-hidden="true">' + (audible ? "🔊" : "🔇") + "</span>";
      soundBtn.setAttribute("aria-label", audible ? "إيقاف صوت التكبيرات" : "تشغيل صوت التكبيرات");
      soundBtn.title = audible ? "إيقاف الصوت" : "تشغيل الصوت";
    }
    function failNote() { if (soundBtn) soundBtn.remove(); soundBtn = null; var n = document.createElement("p"); n.className = "hint"; n.setAttribute("role", "status"); n.textContent = "تعذّر تشغيل صوت التكبيرات."; card.insertBefore(n, $(".adhan-parent", card)); }
    function load() {
      if (tried >= list.length) { failNote(); return; }
      audio.src = list[(start + tried) % list.length];
      if (!autoPlay) return;
      audio.muted = false;
      audio.play().catch(function (err) {
        if (!err || err.name !== "NotAllowedError") return;
        // منعه المتصفح: نبدأ صامتين ثم نفتح الصوت عند أول لمسة أو مفتاح في أي مكان.
        audio.muted = true; audio.play().catch(function () {});
        var evs = ["pointerdown", "keydown", "touchstart", "click"];
        var unmute = function (e) { if (soundBtn && soundBtn.contains(e.target)) return; audio.muted = false; if (audio.paused) audio.play().catch(function () {}); off(); };
        var off = function () { evs.forEach(function (ev) { window.removeEventListener(ev, unmute, true); }); };
        evs.forEach(function (ev) { window.addEventListener(ev, unmute, { capture: true, passive: true }); });
        unlockOff = off;
      });
    }
    if (list.length) {
      audio = new Audio();
      audio.preload = "auto";
      audio.volume = Math.min(1, Math.max(0, cfg.volume / 100));
      soundBtn = document.createElement("button");
      soundBtn.type = "button";
      soundBtn.className = "adhan-sound";
      card.insertBefore(soundBtn, $(".adhan-parent", card));
      ["play", "pause", "ended", "volumechange"].forEach(function (ev) { audio.addEventListener(ev, paintSound); });
      audio.addEventListener("error", function () { tried++; load(); });
      soundBtn.addEventListener("click", function () {
        unlockOff(); unlockOff = function () {};
        if (!audio.paused && !audio.muted) { audio.pause(); return; }
        audio.muted = false;
        if (audio.ended) audio.currentTime = 0;
        audio.play().catch(function () {});
      });
      paintSound();
      load();
    }
    var timerEl = $(".adhan-timer", ov);
    function close() {
      if (!ov.isConnected) return;
      store.set(doneKey, 1);
      clearInterval(timer);
      unlockOff();
      if (audio) audio.pause();
      inert.forEach(function (e) { e.inert = false; });
      document.documentElement.style.overflow = prevOverflow;
      document.removeEventListener("keydown", onKey);
      window.removeEventListener("storage", onStorage);
      ov.remove();
      if (reading && document.contains(reading)) reading.hidden = false;
      if (promptEl && document.contains(promptEl)) promptEl.hidden = false;
      // التركيز يعود حيث كان قبل النافذة.
      if (lastFocus && lastFocus.focus && document.contains(lastFocus)) try { lastFocus.focus(); } catch (e) {}
    }
    // أُغلقت النافذة في تبويب آخر: تُغلق هنا أيضًا.
    function onStorage(e) { if (e.key === doneKey && e.newValue) close(); }
    window.addEventListener("storage", onStorage);
    var timer = setInterval(function () {
      var left = (end - Date.now()) / 1000;
      if (left <= 0) return close();
      timerEl.textContent = fmtTimer(left);
    }, 1000);
    var cb = $(".adhan-close", ov); if (cb) cb.addEventListener("click", close);
    // توجيه الوالدين: نافذة فوق البطاقة، الخيار «رجوع» بزر شفاف و«متابعة» بزر ممتلئ، والتركيز على أول «رجوع».
    function closeParent() { var l = $(".adhan-parent-layer", card); if (l) l.remove(); }
    function openParent() {
      if ($(".adhan-parent-layer", card)) return;
      var layerEl = document.createElement("div");
      layerEl.className = "adhan-parent-layer";
      layerEl.innerHTML = '<div class="adhan-parent-box" role="dialog" aria-modal="true" aria-labelledby="adhan-parent-title"><strong id="adhan-parent-title">توجيه الوالدين</strong>' +
        opts.map(function (o, k) { return '<button type="button" class="' + (o.action === "back" ? "btn btn--ghost" : "btn") + '" data-k="' + k + '">' + esc(o.label) + "</button>"; }).join("") + "</div>";
      card.appendChild(layerEl);
      layerEl.addEventListener("click", function (e) {
        var b = e.target.closest("[data-k]");
        if (!b) { if (!e.target.closest(".adhan-parent-box")) closeParent(); return; }
        var o = opts[Number(b.dataset.k)];
        closeParent();
        if (o.action === "continue") close();
      });
      var focusIdx = Math.max(0, opts.findIndex(function (o) { return o.action === "back"; }));
      var f = $('[data-k="' + focusIdx + '"]', layerEl); if (f) f.focus();
    }
    var pb = $(".adhan-parent", ov); if (pb) pb.addEventListener("click", openParent);
    function onKey(e) { if (e.key !== "Escape") return; if ($(".adhan-parent-layer", card)) closeParent(); else if (cfg.closable) close(); }
    document.addEventListener("keydown", onKey);
    // التركيز داخل النافذة كي يصل إليها مستخدم لوحة المفاتيح ويعلنها قارئ الشاشة.
    card.setAttribute("tabindex", "-1");
    var first = $(".adhan-close, .adhan-sound, .adhan-parent", card);
    try { (first || card).focus({ preventScroll: true }); } catch (e) { (first || card).focus(); }
  }

  /* تنبيه اقتراب الصلاة (AdhanRemind): شريط زجاجي صغير أسفل الشاشة. */
  /** «دقيقة واحدة / دقيقتين / 3 دقائق / 11 دقيقة». */
  function arMinutes(n) { return n === 1 ? "دقيقة واحدة" : n === 2 ? "دقيقتين" : n + (n <= 10 ? " دقائق" : " دقيقة"); }
  function remindMsg(tpl, label, mins) {
    var t = String(tpl || "").split("{prayer}").join(label);
    // «{min} دقيقة» في النص تُصاغ بالعدد الصحيح، و{min} وحدها تبقى رقمًا.
    t = t.replace(/\{min\}\s*(?:دقيقة|دقائق|دقيقتين|دقيقتان)/g, arMinutes(mins));
    return t.split("{min}").join(String(mins));
  }
  function hideRemind() { var el = $(".adhan-remind"); if (el) el.remove(); }
  function showRemind(key, msg) {
    var cur = $(".adhan-remind");
    if (cur && cur.dataset.key === key) { $("p", cur).textContent = msg; return; }
    if (cur) cur.remove();
    var el = document.createElement("div");
    el.dataset.key = key;
    el.className = "adhan-remind";
    el.setAttribute("role", "status");
    el.setAttribute("aria-live", "polite");
    el.innerHTML = '<span class="adhan-remind-ico" aria-hidden="true">🕌</span><p>' + esc(msg) + '</p><button type="button" class="adhan-remind-x" aria-label="إغلاق التنبيه">✕</button>';
    $(".adhan-remind-x", el).addEventListener("click", function () { store.set(key, 1); el.remove(); });
    document.body.appendChild(el);
  }

  /* ───────── تنبيه الأذكار وقارئها بملء الشاشة (components/AdhkarPrompt.tsx و AdhkarReader.tsx في الموقع القديم) ───────── */
  function kindInfo(kind) {
    var k = C && C.ADHKAR_KINDS ? C.ADHKAR_KINDS.find(function (x) { return x.id === kind; }) : null;
    return k || { id: kind, label: kind === "morning" ? "أذكار الصباح" : "أذكار المساء", icon: kind === "morning" ? "🌅" : "🌇" };
  }
  /** مرة واحدة / مرتان / 3 مرات / 100 مرة. */
  function repeatLabel(n) { return n <= 1 ? "مرة واحدة" : n === 2 ? "مرتان" : nf.format(n) + (n % 100 >= 3 && n % 100 <= 10 ? " مرات" : " مرة"); }

  function showAdhkarPrompt(w, acfg) {
    var k = kindInfo(w.kind);
    var el = document.createElement("div");
    el.className = "adhkar-prompt";
    el.setAttribute("role", "status");
    el.setAttribute("aria-live", "polite");
    el.innerHTML = '<button type="button" class="adhkar-prompt-x" aria-label="ذكّرني لاحقًا" title="ذكّرني لاحقًا">✕</button>' +
      '<span class="adhkar-prompt-ico" aria-hidden="true">' + esc(k.icon) + "</span><p>" + esc(w.kind === "morning" ? acfg.morningText : acfg.eveningText) + "</p>" +
      '<div class="adhkar-prompt-btns"><button type="button" class="adhkar-btn adhkar-btn--ghost" data-a="done">قلتها</button><button type="button" class="adhkar-btn" data-a="now">سأقولها الآن</button></div>';
    el.addEventListener("click", function (e) {
      var b = e.target.closest("button");
      if (!b) return;
      el.remove();
      if (b.classList.contains("adhkar-prompt-x")) store.set(C.adhkarSnoozeKey(w), Date.now() + C.SNOOZE_MIN * 60000);
      else if (b.dataset.a === "done") store.set(C.adhkarDoneKey(w), 1);
      else openAdhkarReader(w.kind, w.kind === "morning" ? acfg.morning : acfg.evening, function () { store.set(C.adhkarDoneKey(w), 1); });
    });
    document.body.appendChild(el);
  }

  /** السحب (بكسل) الذي يقلب البطاقة، وسحبة سريعة أقصر تكفي خلال FLICK_MS. */
  var SWIPE_PX = 56, FLICK_PX = 28, FLICK_MS = 350;
  /**
   * قارئ الأذكار: نافذة زجاجية تملأ الشاشة، ذكر واحد في كل مرة. السحب لليسار = التالي ولليمين = السابق
   * (التالي على اليسار في الواجهة العربية)، والأسهم وزرّا التنقل والنقاط. onFinish عند «تم» في آخر ذكر.
   */
  function openAdhkarReader(kind, items, onFinish) {
    items = (items || []).filter(function (x) { return x && String(x.text || "").trim(); });
    if (!items.length || $(".adhkar-reader")) return;
    var k = kindInfo(kind), i = 0, last = items.length - 1, lastFocus = document.activeElement;
    var root = document.createElement("div");
    root.className = "adhkar-reader";
    root.setAttribute("role", "dialog");
    root.setAttribute("aria-modal", "true");
    root.setAttribute("aria-label", k.label);
    root.tabIndex = -1;
    var arrowNext = '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>';
    var arrowPrev = '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';
    root.innerHTML =
      '<header class="adhkar-head"><button type="button" class="adhkar-x" data-x="close" aria-label="إغلاق">✕</button>' +
        '<h2><span aria-hidden="true">' + esc(k.icon) + "</span> " + esc(k.label) + '</h2><span class="adhkar-count" aria-live="polite"></span></header>' +
      '<div class="adhkar-bar" aria-hidden="true"><i></i></div>' +
      // سهمان مرسومان (لا رمزَي ‹ › النصيين اللذين يعكسهما المتصفح في الصفحة العربية فيشيران للداخل):
      // «السابق» على اليمين يشير لليمين، و«التالي» على اليسار يشير لليسار، وكلاهما في منتصف الدائرة.
      '<div class="adhkar-stage"><button type="button" class="adhkar-nav adhkar-nav--start" data-x="prev" aria-label="الذكر السابق">' +
        '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>' +
        '<div class="adhkar-wrap"></div><button type="button" class="adhkar-nav adhkar-nav--end" data-x="next" aria-label="الذكر التالي">' +
        '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button></div>' +
      '<footer class="adhkar-foot"><button type="button" class="adhkar-done" data-x="done" hidden>تم — تقبّل الله منك ✓</button>' +
        (items.length > 1 ? '<div class="adhkar-swipe"><button type="button" class="adhkar-swipe-side adhkar-swipe-side--next" data-x="next" aria-label="الذكر التالي">' + arrowNext + "<span>التالي</span></button>" +
          '<button type="button" class="adhkar-swipe-side adhkar-swipe-side--prev" data-x="prev" aria-label="الذكر السابق"><span>السابق</span>' + arrowPrev + "</button></div>" : "") +
        (items.length > 1 && items.length <= 14 ? '<div class="adhkar-dots" role="tablist" aria-label="الأذكار">' + items.map(function (x, n) { return '<button type="button" role="tab" data-dot="' + n + '" aria-label="الذكر ' + nf.format(n + 1) + '"></button>'; }).join("") + "</div>" : "") +
      "</footer>";
    // ما خلف القارئ لا يُتصفَّح (كقفل نافذة الأذان).
    var prevOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = "hidden";
    var inert = Array.prototype.filter.call(document.body.children, function (e) { return !e.inert && e.tagName !== "SCRIPT"; });
    inert.forEach(function (e) { e.inert = true; });
    document.body.appendChild(root);
    var wrap = $(".adhkar-wrap", root), stage = $(".adhkar-stage", root), card = null;

    function paint(dir) {
      var it = items[i], text = String(it.text);
      var size = text.length > 420 ? " adhkar-text--xs" : text.length > 240 ? " adhkar-text--sm" : "";
      var c = document.createElement("article");
      c.className = "adhkar-card" + (dir ? " is-" + dir : "");
      c.setAttribute("aria-live", "polite");
      c.innerHTML = '<p class="adhkar-text' + size + '">' + esc(text) + '</p><div class="adhkar-meta"><span class="adhkar-rep">' + esc(repeatLabel(Number(it.repeat) || 1)) + "</span>" +
        (it.note ? '<small class="adhkar-note">' + esc(it.note) + "</small>" : "") + "</div>";
      wrap.innerHTML = "";
      wrap.appendChild(c);
      card = c;
      $(".adhkar-count", root).textContent = nf.format(i + 1) + " / " + nf.format(items.length);
      $(".adhkar-bar i", root).style.width = (items.length > 1 ? (i / last) * 100 : 100) + "%";
      $$('[data-x="prev"]', root).forEach(function (b) { b.disabled = i <= 0; b.classList.toggle("off", i <= 0); });
      $$('[data-x="next"]', root).forEach(function (b) { b.disabled = i >= last; b.classList.toggle("off", i >= last); });
      $('[data-x="done"]', root).hidden = i < last;
      $$("[data-dot]", root).forEach(function (b) { var on = Number(b.dataset.dot) === i; b.classList.toggle("on", on); b.setAttribute("aria-selected", String(on)); });
    }
    function go(to) { if (to < 0 || to > last || to === i) return; var dir = to > i ? "next" : "prev"; i = to; paint(dir); }
    function close() {
      document.removeEventListener("keydown", onKey);
      inert.forEach(function (e) { e.inert = false; });
      document.documentElement.style.overflow = prevOverflow;
      root.remove();
      if (lastFocus && lastFocus.focus && document.contains(lastFocus)) try { lastFocus.focus(); } catch (e) {}
    }
    function onKey(e) {
      if (e.key === "Escape") close();
      else if (e.key === "ArrowLeft") go(i + 1);
      else if (e.key === "ArrowRight") go(i - 1);
    }
    document.addEventListener("keydown", onKey);
    root.addEventListener("click", function (e) {
      var b = e.target.closest("[data-x],[data-dot]");
      if (!b) return;
      if (b.dataset.dot != null) return go(Number(b.dataset.dot));
      var x = b.dataset.x;
      if (x === "close") close();
      else if (x === "next") go(i + 1);
      else if (x === "prev") go(i - 1);
      else if (x === "done") { close(); if (onFinish) onFinish(); }
    });

    // السحب الأفقي فقط إن غلب على الرأسي (كي يبقى تمرير النص الطويل سليمًا)، مع مقاومة عند الأول والأخير.
    var start = null, dragging = false, dx = 0;
    stage.addEventListener("pointerdown", function (e) {
      if (e.target.closest("button")) return;
      start = { x: e.clientX, y: e.clientY, id: e.pointerId, t: Date.now() }; dragging = false; dx = 0;
    });
    stage.addEventListener("pointermove", function (e) {
      if (!start || start.id !== e.pointerId) return;
      var mx = e.clientX - start.x, my = e.clientY - start.y;
      if (!dragging) {
        if (Math.abs(mx) < 8 || Math.abs(mx) < Math.abs(my) * 1.2) return;
        dragging = true;
        try { stage.setPointerCapture(e.pointerId); } catch (er) {}
        if (card) card.classList.add("is-drag");
      }
      var blocked = (mx < 0 && i >= last) || (mx > 0 && i <= 0);
      dx = blocked ? mx * 0.25 : mx;
      if (card) { card.style.transform = "translateX(" + dx + "px) rotate(" + dx / 60 + "deg)"; card.style.opacity = String(1 - Math.min(0.4, Math.abs(dx) / 500)); }
    });
    function up(e) {
      if (!start || start.id !== e.pointerId) return;
      var quick = Date.now() - start.t < FLICK_MS, need = quick ? FLICK_PX : SWIPE_PX;
      start = null;
      if (card) { card.style.transform = ""; card.style.opacity = ""; card.classList.remove("is-drag"); }
      if (dragging && e.type !== "pointercancel") { if (dx <= -need) go(i + 1); else if (dx >= need) go(i - 1); }
      dragging = false; dx = 0;
    }
    stage.addEventListener("pointerup", up);
    stage.addEventListener("pointercancel", up);

    paint("");
    root.focus();
  }

  function watchClock() {
    if (!C) return;
    var adhanOn = adhanCfg && adhanCfg.enabled && (!W.isAdmin || adhanCfg.adminShow);
    if (!adhanOn && !(W.adhkar && !reader)) return;
    var now = new Date();
    var all = slots(now);
    if (adhanOn) {
      var reminding = false;
      all.forEach(function (s) {
        if (!adhanCfg.prayers[s.id]) return;
        var t = s.at.getTime(), n = now.getTime();
        var span = Math.max(1, adhanCfg.countdownMin) * 60000;
        var dk = "wk-adhan:" + s.id + ":" + dayKey(s.at);
        if (n >= t && n < t + span && !store.get(dk, 0) && !$(".adhan-overlay")) {
          // تبويب واحد يشغّل الأذان: الظاهر أولًا. المخفي ينتظر دورة كاملة، فإن لم يأخذه تبويب ظاهر أخذه هو.
          var ck = "wk-adhan-claim:" + s.id + ":" + dayKey(s.at), claim = store.get(ck, null);
          var mine = claim && claim.tab === TAB_ID, taken = claim && !mine && Date.now() - claim.at < 45000;
          if (!document.hidden) {
            if (!taken) store.set(ck, { tab: TAB_ID, at: Date.now() });
            showAdhan(s, taken);
          } else if (!taken) {
            if (!pendingClaim[ck]) pendingClaim[ck] = Date.now();
            else if (Date.now() - pendingClaim[ck] >= 15000) { store.set(ck, { tab: TAB_ID, at: Date.now() }); showAdhan(s, false); }
          }
        }
        var rm = adhanCfg.remindMin[s.id] || 0;
        var rk = "wk-remind:" + s.id + ":" + dayKey(s.at);
        if (adhanCfg.remind && rm > 0 && n >= t - rm * 60000 && n < t && !store.get(rk, 0)) {
          reminding = true;
          showRemind(rk, remindMsg(adhanCfg.remindText, s.label, Math.max(1, Math.ceil((t - n) / 60000))));
        }
      });
      // حلّ وقت الصلاة (أو أُغلق التنبيه): لا يبقى الشريط بعدد قديم.
      if (!reminding) hideRemind();
    }
    if (W.adhkar && !reader) {
      var acfg = C.cleanAdhkar(W.adhkar);
      var w = acfg.enabled ? C.activeAdhkarWindow(acfg, all, now.getTime()) : null;
      if (w && !store.get(C.adhkarDoneKey(w), 0)) {
        var snooze = store.get(C.adhkarSnoozeKey(w), 0);
        if (Date.now() > snooze) {
          // الإشعار الزجاجي الأصلي (AdhkarPrompt): «قلتها» و«سأقولها الآن» (يفتح القارئ بملء الشاشة)، و✕ = ذكّرني لاحقًا.
          if (!$(".adhkar-prompt") && !$(".adhkar-reader") && !$(".adhan-overlay")) showAdhkarPrompt(w, acfg);
        }
      }
    }
  }
  var TAB_ID = Math.random().toString(36).slice(2), pendingClaim = {};

  /** علامات «ظهر الأذان/التنبيه/الأذكار اليوم» تُحفظ يوميًا؛ نحذف ما مضى عليه أكثر من 3 أيام. */
  (function prune() {
    try {
      var cut = Date.now() - 3 * 864e5, drop = [];
      for (var i = 0; i < localStorage.length; i++) {
        var k = localStorage.key(i), m = /^(?:wk-adhan|wk-adhan-claim|wk-remind|adhkar-done|adhkar-snooze):[a-z]+:(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(k || "");
        if (m && new Date(+m[1], +m[2] - 1, +m[3]).getTime() < cut) drop.push(k);
      }
      drop.forEach(function (k) { localStorage.removeItem(k); });
    } catch (e) {}
  })();

  if (!document.body.classList.contains("wp-admin")) {
    setTimeout(watchClock, 2500);
    // العدّ كل 10 ثوانٍ (تحديث شريط التنبيه وفتح الأذان في وقته)، وعند الرجوع إلى التبويب فورًا.
    setInterval(watchClock, 10000);
    document.addEventListener("visibilitychange", function () { if (!document.hidden) watchClock(); });
  }
})();

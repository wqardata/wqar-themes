/*
 * المشغّلات منقولة من الموقع القديم بنفس الشكل والسلوك (React → JavaScript عادي):
 *  - components/DriveVideoPlayer.tsx  → مشغّل درايف الخاص (.player.dp)
 *  - components/DrivePlayer.tsx       → مشغّل درايف الأصلي الاحتياطي (.player--frame)
 *  - components/YouTubePlayer.tsx     → مشغّل يوتيوب بأزراره الأصلية وحواجزه (NATIVE_CONTROLS)
 *  - components/PlayLoader.tsx        → شاشة «جاري التشغيل»
 *  - components/RadioPlayer.tsx       → الإذاعة
 */
(function () {
  "use strict";
  var W = window.WK || {};
  var watch = W.watch || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var esc = function (s) { var d = document.createElement("div"); d.textContent = s == null ? "" : String(s); return d.innerHTML.replace(/"/g, "&quot;").replace(/'/g, "&#39;"); };
  var num = new Intl.NumberFormat("en-US");
  var ls = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} },
  };
  function fmt(t) {
    var s = Math.max(0, Math.floor(t || 0)), h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), r = s % 60;
    return h ? h + ":" + String(m).padStart(2, "0") + ":" + String(r).padStart(2, "0") : m + ":" + String(r).padStart(2, "0");
  }
  var ICON_PLAY = '<svg viewBox="0 0 24 24" width="SZ" height="SZ" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>';
  var iconPlay = function (sz) { return ICON_PLAY.replace(/SZ/g, sz || 24); };
  var I = {
    play: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>',
    pause: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>',
    back: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg>',
    fwd: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7M21 4v5h-5"/></svg>',
    mute: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 9v6h4l5 4V5L7 9H3zm13.6 3 2.4-2.4-1.4-1.4-2.4 2.4-2.4-2.4-1.4 1.4 2.4 2.4-2.4 2.4 1.4 1.4 2.4-2.4 2.4 2.4 1.4-1.4z"/></svg>',
    vol: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 9v6h4l5 4V5L7 9H3zm13.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4z"/></svg>',
    drive: '<svg viewBox="0 0 512 512" fill="currentColor" aria-hidden="true"><path d="M339 314.9L175.4 32h161.2l163.6 282.9H339zm-137.5 23.6L120.9 480h310.5L512 338.5H201.5zM154.1 67.4L0 338.5 80.6 480 237 208.8 154.1 67.4z"/></svg>',
    fsIn: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 5h5v2H7v3H5V5zm9 0h5v5h-2V7h-3V5zM5 14h2v3h3v2H5v-5zm12 0h2v5h-5v-2h3v-3z"/></svg>',
    fsOut: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 3h2v5H5V6h3V3zm6 0h2v3h3v2h-5V3zM5 16h5v5H8v-3H5v-2zm9 0h5v2h-3v3h-2v-5z"/></svg>',
  };

  /* ───────── موضع المشاهدة (lib/videoPos.ts) ───────── */
  var POS_KEY = "video-pos", POS_MAX = 100, POS_MIN_SEC = 10, POS_DONE_RATIO = 0.9;
  function readPos() { try { var o = JSON.parse(ls.get(POS_KEY) || "{}"); return o && typeof o === "object" ? o : {}; } catch (e) { return {}; } }
  function getPos(id) { var e = readPos()[id]; return e && isFinite(e[0]) && e[0] >= POS_MIN_SEC ? e[0] : 0; }
  function savePos(id, t, d) {
    if (!isFinite(t) || !isFinite(d) || d <= 0) return;
    var s = readPos();
    if (t < POS_MIN_SEC || t >= d * POS_DONE_RATIO) delete s[id];
    else s[id] = [Math.floor(t), Math.floor(d), Date.now()];
    var keys = Object.keys(s);
    if (keys.length > POS_MAX) keys.sort(function (a, b) { return s[a][2] - s[b][2]; }).slice(0, keys.length - POS_MAX).forEach(function (k) { delete s[k]; });
    ls.set(POS_KEY, JSON.stringify(s));
  }
  function clearPos(id) { var s = readPos(); delete s[id]; ls.set(POS_KEY, JSON.stringify(s)); }

  /* ───────── شاشة «جاري التشغيل» (PlayLoader.tsx) ───────── */
  function loaderHTML(label) {
    label = label || "جاري التشغيل";
    var logo = W.logo ? '<img src="' + esc(W.logo) + '" alt="">' : '<span class="pl-fallback">' + iconPlay(34) + "</span>";
    return '<div class="playload" role="status" aria-live="polite" aria-label="' + esc(label) + '"><div class="pl-stage" aria-hidden="true"><span class="pl-ring"></span>' +
      '<span class="pl-orbit"><i></i><i></i><i></i><i></i><i></i><i></i></span><div class="pl-logo">' + logo + "</div></div>" +
      (!W.logo && W.showName ? '<p class="pl-name" aria-hidden="true">' + esc(W.siteName || "") + "</p>" : "") +
      '<p class="pl-text">' + esc(label) + '<span class="pl-dots" aria-hidden="true"><i>.</i><i>.</i><i>.</i></span></p></div>';
  }
  /** يُظهر الشاشة أو يخفيها بتلاشٍ ثم يزيلها (كما في المكوّن القديم). */
  function loader(box) {
    var el = null, t = null;
    return function (show) {
      if (show) {
        clearTimeout(t);
        if (!el) { box.insertAdjacentHTML("beforeend", loaderHTML()); el = box.lastElementChild; }
        el.classList.remove("playload--out");
      } else if (el) {
        el.classList.add("playload--out");
        var gone = el; el = null;
        t = setTimeout(function () { gone.remove(); }, 450);
      }
    };
  }

  /* ───────── مشغّل درايف الأصلي (DrivePlayer.tsx) ───────── */
  function mountFrame(box, id, title, autoplay, startAt) {
    var canFs = !!document.fullscreenEnabled;
    var q = [];
    if (autoplay) q.push("autoplay=1");
    if (startAt >= 1) q.push("t=" + Math.floor(startAt));
    box.className = "player player--frame dp-frame";
    box.removeAttribute("tabindex");
    box.style.setProperty("--dz", String((watch.driveBtnScale || 80) / 100));
    box.innerHTML = '<iframe src="https://drive.google.com/file/d/' + encodeURIComponent(id) + "/preview" + (q.length ? "?" + q.join("&") : "") + '" title="مشغّل الفيديو — ' + esc(title) + '"' +
      ' allow="autoplay; fullscreen"' + (canFs ? "" : " allowfullscreen") + ' sandbox="allow-scripts allow-same-origin allow-presentation" loading="' + (autoplay ? "eager" : "lazy") + '" referrerpolicy="no-referrer"></iframe>' +
      (canFs ? '<button type="button" class="dp-fsbtn" aria-label="ملء الشاشة">' + I.fsIn + "</button>" : "");
    var show = loader(box);
    show(true);
    var f = $("iframe", box);
    var safety = setTimeout(function () { show(false); }, 15000);
    f.addEventListener("load", function () { clearTimeout(safety); show(false); });
    var fsb = $(".dp-fsbtn", box);
    if (fsb) {
      fsb.addEventListener("click", function () { if (document.fullscreenElement) document.exitFullscreen(); else if (box.requestFullscreen) box.requestFullscreen().catch(function () {}); });
      document.addEventListener("fullscreenchange", function () {
        var on = document.fullscreenElement === box;
        box.classList.toggle("dp-frame--fs", on);
        fsb.innerHTML = on ? I.fsOut : I.fsIn;
        fsb.setAttribute("aria-label", on ? "الخروج من ملء الشاشة" : "ملء الشاشة");
      });
    }
  }

  /* ───────── مشغّل درايف الخاص (DriveVideoPlayer.tsx) ───────── */
  var RATES = [0.5, 0.75, 1, 1.25, 1.5, 2], SKIP = 10, STALL_MS = 7000, BLOCK_KEY = "wk-drive-direct-blocked", BLOCK_MS = 30 * 60000, DRIVE_TIP_KEY = "dp-drive-tip";
  function driveVideoUrl(id) {
    var safe = encodeURIComponent(id);
    return W.driveKey
      ? "https://www.googleapis.com/drive/v3/files/" + safe + "?alt=media&supportsAllDrives=true&key=" + encodeURIComponent(W.driveKey)
      : "https://drive.usercontent.google.com/download?id=" + safe + "&export=download&confirm=t";
  }
  function inkOn(hex) {
    var m = /^#?([0-9a-f]{6})$/i.exec(hex || "");
    if (!m) return "#fff";
    var n = parseInt(m[1], 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255;
    return (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.6 ? "#10263a" : "#fff";
  }

  function mountDrive(box) {
    var id = box.dataset.drive, title = box.dataset.title || "", autoplay = box.dataset.autoplay === "1";
    var startAt = Number(box.dataset.start) || 0;
    // درايف صار يرفض تشغيل ملفاته مباشرة داخل مواقع أخرى (يرد بـ403 أو بصفحة «Sorry»). إن رفض مرة نتذكّر ذلك
    // نصف ساعة في هذه الجلسة، فتُفتح الفيديوهات التالية بمشغّل درايف الأصلي فورًا بدل شاشة تحميل لثوانٍ.
    var blockedAt = 0; try { blockedAt = Number(sessionStorage.getItem(BLOCK_KEY)) || 0; } catch (e) {}
    if (blockedAt && Date.now() - blockedAt < BLOCK_MS) return mountFrame(box, id, title, autoplay, startAt);
    var dead = false;
    var fail = function (t) {
      if (dead) return;
      dead = true; clearTimeout(stall);
      try { sessionStorage.setItem(BLOCK_KEY, String(Date.now())); } catch (e) {}
      mountFrame(box, id, title, autoplay || t >= 1, t >= 1 ? Math.floor(t) : 0);
    };
    var canFs = !!document.fullscreenEnabled || "webkitEnterFullscreen" in document.createElement("video");
    box.className = "player dp";
    box.tabIndex = 0;
    box.setAttribute("role", "group");
    box.setAttribute("aria-label", "مشغّل الفيديو — " + title);
    box.style.setProperty("--h", "160");
    box.innerHTML =
      '<video class="dp-video" preload="metadata" playsinline' + (autoplay ? " autoplay" : "") + ' poster="https://drive.google.com/thumbnail?id=' + encodeURIComponent(id) + '&sz=w640"></video>' +
      '<div class="dp-surface"></div>' +
      '<button type="button" class="dp-center" aria-label="تشغيل" hidden>' + iconPlay(34) + "</button>" +
      '<div class="dp-ui"><div class="dp-menu" role="menu" aria-label="سرعة التشغيل" hidden><button type="button" class="dp-menu-head" data-x="menu-close"><span>سرعة التشغيل</span></button>' +
        RATES.map(function (r) { return '<button type="button" role="menuitemradio" data-rate="' + r + '" aria-checked="' + (r === 1) + '"><span>' + (r === 1 ? "عادية" : r + "×") + "</span></button>"; }).join("") + "</div>" +
        '<div class="dp-seek"><span class="dp-track" aria-hidden="true"></span><input type="range" dir="ltr" min="0" max="1" step="0.1" value="0" disabled aria-label="موضع التشغيل"></div>' +
        '<div class="dp-row">' +
          '<button type="button" data-x="toggle" aria-label="تشغيل">' + I.play + "</button>" +
          '<button type="button" data-x="back" aria-label="تأخير ' + SKIP + ' ثوانٍ" title="−' + SKIP + '">' + I.back + "</button>" +
          '<button type="button" data-x="fwd" aria-label="تقديم ' + SKIP + ' ثوانٍ" title="+' + SKIP + '">' + I.fwd + "</button>" +
          '<div class="dp-vol"><button type="button" data-x="mute" aria-label="كتم الصوت">' + I.vol + '</button><input type="range" dir="ltr" min="0" max="1" step="0.05" value="1" aria-label="مستوى الصوت"></div>' +
          '<span class="dp-time" dir="ltr">0:00 / 0:00</span><span class="dp-grow"></span>' +
          '<button type="button" class="dp-rate" data-x="menu" aria-haspopup="menu" aria-expanded="false" aria-label="سرعة التشغيل">1×</button>' +
          '<span class="dp-q"><button type="button" data-x="drive" title="الجودات المتاحة في درايف" aria-label="اختيار الجودة (يفتح مشغّل درايف)">' + I.drive + "</button></span>" +
          (canFs ? '<button type="button" data-x="fs" aria-label="ملء الشاشة">' + I.fsIn + "</button>" : "") +
        "</div></div>";
    var v = $("video", box), center = $(".dp-center", box), menuEl = $(".dp-menu", box), seekWrap = $(".dp-seek", box), seek = $("input", seekWrap);
    var timeEl = $(".dp-time", box), rateBtn = $(".dp-rate", box), volIn = $(".dp-vol input", box), qBox = $(".dp-q", box);
    var btn = function (x) { return $('[data-x="' + x + '"]', box); };
    var showLoader = loader(box);
    var S = { playing: false, started: false, ready: false, booting: true, waiting: false, time: 0, dur: 0, buf: 0, vol: 1, muted: false, rate: 1, menu: false, tip: false, idle: false, fs: false };
    var sawData = false, stall = null, idleT = null, tapT = null, tipT = null, lastTap = 0, hiddenOnTouch = false, lastSave = 0, tipShown = false, spin = null, flashEl = null;
    var pos = { t: 0, d: 0 };
    var persist = function () { if (pos.d > 0) savePos(id, pos.t, pos.d); };
    var clearStall = function () { clearTimeout(stall); stall = null; };
    var tipBelow = function () { return watch.driveTipPos === "below" && !S.fs; };

    function render() {
      if (dead) return; // بعد الانتقال لمشغّل درايف الأصلي لم تعد أزرار المشغّل الخاص موجودة
      var loading = (S.booting && !S.ready) || (S.started && !S.ready);
      var showIdle = S.idle && S.playing && !S.menu && !S.tip;
      box.classList.toggle("dp--idle", showIdle);
      box.classList.toggle("dp--fs", S.fs);
      box.classList.toggle("dp--tipbelow", S.tip && !S.menu && tipBelow());
      center.hidden = S.playing || loading;
      center.setAttribute("aria-label", S.started ? "متابعة التشغيل" : "تشغيل");
      showLoader(loading);
      var wantSpin = S.waiting && S.playing && S.ready;
      if (wantSpin && !spin) { spin = document.createElement("span"); spin.className = "dp-spin"; spin.setAttribute("aria-hidden", "true"); box.insertBefore(spin, center); }
      else if (!wantSpin && spin) { spin.remove(); spin = null; }
      var pct = S.dur > 0 ? Math.min(100, (S.time / S.dur) * 100) : 0, bufPct = S.dur > 0 ? Math.min(100, (S.buf / S.dur) * 100) : 0;
      seekWrap.style.setProperty("--p", pct + "%");
      seekWrap.style.setProperty("--b", Math.max(pct, bufPct) + "%");
      seek.max = String(Math.max(1, S.dur));
      if (document.activeElement !== seek) seek.value = String(Math.min(S.time, Math.max(1, S.dur)));
      seek.disabled = S.dur <= 0;
      btn("toggle").innerHTML = S.playing ? I.pause : I.play;
      btn("toggle").setAttribute("aria-label", S.playing ? "إيقاف مؤقت" : "تشغيل");
      var silent = S.muted || S.vol === 0;
      btn("mute").innerHTML = silent ? I.mute : I.vol;
      btn("mute").setAttribute("aria-label", silent ? "إلغاء الكتم" : "كتم الصوت");
      if (document.activeElement !== volIn) volIn.value = String(S.muted ? 0 : S.vol);
      timeEl.textContent = fmt(S.time) + " / " + fmt(S.dur);
      rateBtn.textContent = S.rate + "×";
      rateBtn.setAttribute("aria-expanded", String(S.menu));
      menuEl.hidden = !S.menu;
      Array.prototype.forEach.call(menuEl.querySelectorAll("[data-rate]"), function (b) { b.setAttribute("aria-checked", String(Number(b.dataset.rate) === S.rate)); });
      var tipEl = $(".dp-tip", qBox);
      if (S.tip && !S.menu) {
        if (!tipEl) {
          tipEl = document.createElement("span");
          tipEl.setAttribute("aria-hidden", "true");
          tipEl.textContent = watch.driveTipText || "اضغط للمشاهدة عبر Drive ولتغيير الجودة";
          if (watch.driveTipColor || (watch.driveTipOpacity != null && watch.driveTipOpacity < 100)) {
            tipEl.style.setProperty("--tip-bg", watch.driveTipColor || "var(--accent)");
            tipEl.style.setProperty("--tip-op", (watch.driveTipOpacity == null ? 100 : watch.driveTipOpacity) + "%");
            if (watch.driveTipColor) tipEl.style.color = inkOn(watch.driveTipColor);
          }
          tipEl.addEventListener("click", function (e) { e.stopPropagation(); });
          qBox.insertBefore(tipEl, qBox.firstChild);
        }
        tipEl.className = tipBelow() ? "dp-tip dp-tip--below" : "dp-tip";
      } else if (tipEl) tipEl.remove();
      if (btn("fs")) { btn("fs").innerHTML = S.fs ? I.fsOut : I.fsIn; btn("fs").setAttribute("aria-label", S.fs ? "الخروج من ملء الشاشة" : "ملء الشاشة"); }
    }
    function showTip() {
      if (tipShown || watch.driveTipShow === false) return;
      tipShown = true;
      var max = Number(watch.driveTipMax == null ? 3 : watch.driveTipMax), n = Number(ls.get(DRIVE_TIP_KEY)) || 0;
      if (max > 0 && n >= max) return;
      if (max > 0) ls.set(DRIVE_TIP_KEY, String(n + 1));
      S.tip = true; render();
      clearTimeout(tipT);
      tipT = setTimeout(function () { S.tip = false; render(); }, (watch.driveTipSec || 6) * 1000);
    }
    function toggle() { S.menu = false; if (v.paused) v.play().catch(function () {}); else v.pause(); render(); }
    function seekTo(t) { var d = isFinite(v.duration) ? v.duration : 0; var x = Math.max(0, d ? Math.min(d, t) : t); v.currentTime = x; S.time = x; render(); }
    function skip(d) {
      seekTo(v.currentTime + d);
      if (flashEl) flashEl.remove();
      flashEl = document.createElement("span");
      flashEl.className = "dp-flash dp-flash--" + (d < 0 ? "back" : "fwd");
      flashEl.setAttribute("aria-hidden", "true");
      flashEl.textContent = (d < 0 ? "−" : "+") + SKIP;
      box.insertBefore(flashEl, center);
      var me = flashEl;
      setTimeout(function () { me.remove(); if (flashEl === me) flashEl = null; }, 650);
    }
    function changeVol(x) {
      var nv = Math.min(1, Math.max(0, x));
      S.vol = nv; S.muted = nv === 0; v.volume = nv; v.muted = nv === 0;
      ls.set("video-vol", String(nv)); ls.set("video-muted", nv === 0 ? "1" : "0");
      render();
    }
    function toggleMute() {
      var m = !S.muted;
      if (m === false && S.vol === 0) { changeVol(0.6); return; }
      S.muted = m; v.muted = m; ls.set("video-muted", m ? "1" : "0"); render();
    }
    function toggleFs() {
      if (document.fullscreenElement) document.exitFullscreen();
      else if (document.fullscreenEnabled && box.requestFullscreen) box.requestFullscreen().catch(function () {});
      else if (v.webkitEnterFullscreen) v.webkitEnterFullscreen();
    }
    function openDrive() { v.pause(); S.tip = false; fail(v.currentTime || 0); }
    function wake() { S.idle = false; clearTimeout(idleT); idleT = setTimeout(function () { S.idle = true; render(); }, 2600); render(); }
    function armStall() { if (sawData || stall) return; stall = setTimeout(function () { if (!sawData) fail(0); }, STALL_MS); }

    // الصوت المحفوظ
    var sv = ls.get("video-vol");
    if (sv !== null && isFinite(Number(sv))) { S.vol = Math.min(1, Math.max(0, Number(sv))); v.volume = S.vol; }
    if (ls.get("video-muted") === "1") { S.muted = true; v.muted = true; }
    document.addEventListener("fullscreenchange", function () { S.fs = document.fullscreenElement === box; render(); });
    window.addEventListener("pagehide", persist);
    setTimeout(function () { S.booting = false; render(); }, 8000);

    v.addEventListener("play", function () { S.playing = true; S.started = true; armStall(); wake(); showTip(); render(); });
    v.addEventListener("pause", function () { S.playing = false; S.idle = false; persist(); render(); });
    v.addEventListener("waiting", function () { S.waiting = true; render(); });
    v.addEventListener("playing", function () { S.waiting = false; S.ready = true; render(); });
    v.addEventListener("canplay", function () { S.waiting = false; S.ready = true; S.booting = false; render(); });
    v.addEventListener("loadedmetadata", function () {
      sawData = true; S.booting = false; clearStall();
      try { sessionStorage.removeItem(BLOCK_KEY); } catch (e) {}
      S.dur = isFinite(v.duration) ? v.duration : 0; pos.d = S.dur;
      var begin = startAt >= 1 ? startAt : getPos(id);
      if (begin >= 1 && isFinite(v.duration) && begin < v.duration * 0.9) { v.currentTime = begin; pos.t = begin; }
      v.playbackRate = S.rate;
      render();
    });
    v.addEventListener("loadeddata", function () { sawData = true; clearStall(); S.ready = true; S.booting = false; render(); });
    v.addEventListener("durationchange", function () { S.dur = isFinite(v.duration) ? v.duration : 0; render(); });
    v.addEventListener("timeupdate", function () {
      S.time = v.currentTime; pos.t = S.time;
      var now = Date.now();
      if (now - lastSave > 5000) { lastSave = now; persist(); }
      render();
    });
    v.addEventListener("progress", function () { var b = v.buffered; S.buf = b.length ? b.end(b.length - 1) : 0; render(); });
    v.addEventListener("ended", function () { S.playing = false; S.idle = false; pos = { t: 0, d: 0 }; clearPos(id); render(); });
    // رفض المتصفح الرابط المباشر: مشغّل درايف الأصلي، ومن اللحظة نفسها إن حدث الخطأ أثناء المشاهدة.
    v.addEventListener("error", function () { fail(sawData ? v.currentTime : 0); });

    var surface = $(".dp-surface", box);
    surface.addEventListener("pointerdown", function (e) { hiddenOnTouch = e.pointerType !== "mouse" && box.classList.contains("dp--idle"); });
    surface.addEventListener("click", function (e) {
      wake();
      var now = Date.now(), r = surface.getBoundingClientRect(), x = (e.clientX - r.left) / Math.max(1, r.width);
      if (now - lastTap < 280 && (x < 0.35 || x > 0.65)) { clearTimeout(tapT); lastTap = 0; skip(x < 0.35 ? -SKIP : SKIP); return; }
      lastTap = now;
      clearTimeout(tapT);
      tapT = setTimeout(function () { if (hiddenOnTouch) { hiddenOnTouch = false; return; } toggle(); }, 250);
    });
    center.addEventListener("click", toggle);
    box.addEventListener("pointermove", wake);
    box.addEventListener("keydown", function (e) {
      if (dead || e.target !== box) return;
      var k = e.key;
      if (k === " " || k === "k" || k === "K") toggle();
      else if (k === "ArrowLeft") skip(-5);
      else if (k === "ArrowRight") skip(5);
      else if (k === "ArrowUp") changeVol(S.vol + 0.1);
      else if (k === "ArrowDown") changeVol(S.vol - 0.1);
      else if (k === "m" || k === "M") toggleMute();
      else if (k === "f" || k === "F") toggleFs();
      else return;
      e.preventDefault(); wake();
    });
    box.addEventListener("click", function (e) {
      if (dead) return;
      var b = e.target.closest("[data-x],[data-rate]");
      if (!b || !box.contains(b)) return;
      if (b.dataset.rate) { S.rate = Number(b.dataset.rate); v.playbackRate = S.rate; S.menu = false; render(); return; }
      ({ toggle: toggle, back: function () { skip(-SKIP); }, fwd: function () { skip(SKIP); }, mute: toggleMute, fs: toggleFs, drive: openDrive,
        menu: function () { S.menu = !S.menu; render(); }, "menu-close": function () { S.menu = false; render(); } })[b.dataset.x]();
    });
    seek.addEventListener("input", function () { seekTo(Number(seek.value)); });
    volIn.addEventListener("input", function () { changeVol(Number(volIn.value)); });

    v.src = driveVideoUrl(id);
    render();
    // لا ننتظر ضغط التشغيل لنعرف أن درايف رفض الملف: إن لم تصل بياناته خلال STALL_MS نفتح مشغّل درايف الأصلي.
    armStall();
    // للمشغّل المصغّر: موضع التشغيل وهل يعمل الآن.
    box.wkTime = function () { return v.currentTime || 0; };
    box.wkPlaying = function () { return !v.paused && !v.ended; };
  }

  /* ───────── مشغّل يوتيوب بأزراره الأصلية (YouTubePlayer.tsx، NATIVE_CONTROLS) ───────── */
  var ytApi = null;
  function loadYT() {
    if (ytApi) return ytApi;
    ytApi = new Promise(function (res, rej) {
      if (window.YT && window.YT.Player) return res();
      var prev = window.onYouTubeIframeAPIReady;
      window.onYouTubeIframeAPIReady = function () { if (prev) prev(); res(); };
      var s = document.createElement("script");
      s.src = "https://www.youtube.com/iframe_api";
      s.onerror = rej;
      document.head.appendChild(s);
    });
    return ytApi;
  }
  function mountYouTube(box) {
    var yid = box.dataset.yt, autoplay = box.dataset.autoplay === "1";
    box.className = "player player--yt player--native dp";
    box.innerHTML = '<div class="yt-host"></div><div class="yt-guard yt-guard--top" aria-hidden="true"></div>';
    var host = $(".yt-host", box), show = loader(box), ready = false;
    show(true);
    var guardRel = null, cover = null;
    function failNow() { show(false); box.insertAdjacentHTML("beforeend", '<span class="soon">تعذّر تشغيل الفيديو</span>'); }
    var safety = setTimeout(function () { if (!ready) failNow(); }, 20000);
    // الإطار نفسه بنفس معاملات الموقع القديم (youtube-nocookie وبلا نوافذ منبثقة)، ثم نربطه بواجهة يوتيوب لمعرفة حالته.
    var startAt = Math.floor(Number(box.dataset.start) || 0);
    var q = "enablejsapi=1&controls=1&rel=0&playsinline=1&modestbranding=1&disablekb=0&fs=1&iv_load_policy=3&origin=" + encodeURIComponent(location.origin) + (autoplay ? "&autoplay=1" : "") + (startAt >= 1 ? "&start=" + startAt : "");
    var f = document.createElement("iframe");
    f.src = "https://www.youtube-nocookie.com/embed/" + encodeURIComponent(yid) + "?" + q;
    f.title = "مشغّل الفيديو";
    f.allow = "accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen";
    f.allowFullscreen = true;
    f.setAttribute("sandbox", "allow-scripts allow-same-origin allow-presentation");
    f.referrerPolicy = "strict-origin-when-cross-origin";
    host.appendChild(f);
    loadYT().then(function () {
      new window.YT.Player(f, {
        events: {
          onReady: function (e) {
            ready = true; clearTimeout(safety); show(false);
            // للمشغّل المصغّر: موضع التشغيل وهل يعمل الآن.
            box.wkTime = function () { try { return e.target.getCurrentTime() || 0; } catch (er) { return startAt; } };
            box.wkPlaying = function () { try { return e.target.getPlayerState() === window.YT.PlayerState.PLAYING; } catch (er) { return false; } };
          },
          onError: function () { clearTimeout(safety); failNow(); },
          onStateChange: function (e) {
            var st = e.data, P = window.YT.PlayerState;
            if (st === P.PAUSED && !guardRel) { guardRel = document.createElement("div"); guardRel.className = "yt-guard yt-guard--rel"; guardRel.setAttribute("aria-hidden", "true"); box.appendChild(guardRel); }
            if (st !== P.PAUSED && guardRel) { guardRel.remove(); guardRel = null; }
            if (st === P.ENDED && !cover) {
              cover = document.createElement("div");
              cover.className = "yt-cover";
              cover.innerHTML = '<button type="button" class="dp-center" aria-label="إعادة التشغيل">' + I.play + "</button>";
              cover.querySelector("button").addEventListener("click", function () { e.target.seekTo(0); e.target.playVideo(); });
              box.appendChild(cover);
            }
            if (st !== P.ENDED && cover) { cover.remove(); cover = null; }
          },
        },
      });
    }).catch(function () { ready = true; clearTimeout(safety); show(false); });
    f.addEventListener("load", function () { setTimeout(function () { if (!ready) { ready = true; show(false); } }, 2500); });
  }

  /* ───────── الإذاعة (RadioPlayer.tsx) ───────── */
  var COLORS = ["#ff6b6b", "#ffb02e", "#34c759", "#22b8f0", "#a66cff", "#ff6fb5"];
  // أيقونتا الصوت في مشغّل الأناشيد: سماعة بموجتين، وسماعة بعلامة × عند الكتم.
  var VOL_ON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path fill="currentColor" d="M11 5 6.5 9H3v6h3.5L11 19z"/><path d="M15 9a4.2 4.2 0 0 1 0 6M18 6a8.5 8.5 0 0 1 0 12"/></svg>';
  var VOL_OFF = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path fill="currentColor" d="M11 5 6.5 9H3v6h3.5L11 19z"/><path d="m15.5 9.5 5 5m0-5-5 5"/></svg>';
  function radioCandidates(v) {
    if (!/^[A-Za-z0-9_-]{10,}$/.test(v)) return [v];
    var safe = encodeURIComponent(v), list = [driveVideoUrl(v)];
    var open = "https://drive.usercontent.google.com/download?id=" + safe + "&export=download&confirm=t";
    if (list.indexOf(open) < 0) list.push(open);
    return list;
  }
  function mountRadio(root) {
    var cfg = W.radio || {}, raw = (cfg.items || []).slice();
    if (!raw.length) return;
    if (cfg.shuffle) for (var i = raw.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = raw[i]; raw[i] = raw[j]; raw[j] = t; }
    var items = raw, idx = 0, playing = false, frameIds = [], loadedId = "", tryNo = 0, directBad = false, want = true, unlock = null, chosen = true;
    var vol = 1, muted = false, time = 0, dur = 0, volOpen = false;
    var sv = ls.get("radio-vol");
    if (sv !== null && isFinite(Number(sv))) vol = Math.min(1, Math.max(0, Number(sv)));
    if (ls.get("radio-muted") === "1") muted = true;
    root.innerHTML =
      '<div class="radio-player"><div data-slot></div><audio preload="none"></audio>' +
        '<div class="radio-now"><button type="button" class="radio-step" data-step="-1" aria-label="النشيد السابق" title="السابق"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg></button>' +
        '<p class="radio-title" aria-live="polite"><small></small><strong></strong></p>' +
        '<button type="button" class="radio-step" data-step="1" aria-label="النشيد التالي" title="التالي"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button></div></div>' +
      '<div class="radio-glass"><h2 class="radio-glass-h"><span aria-hidden="true">🎵</span> أناشيدنا</h2><ul class="radio-list" aria-label="قائمة الأناشيد"></ul></div>';
    var a = $("audio", root), slot = $("[data-slot]", root), list = $(".radio-list", root);
    a.volume = vol; a.muted = muted;
    var bar = null;
    function buildBar() {
      slot.innerHTML = '<div class="radio-bar"><button type="button" class="radio-play" aria-label="تشغيل">' + iconPlay(26) + "</button>" +
        '<input type="range" dir="ltr" min="0" max="1" step="1" value="0" disabled aria-label="موضع التشغيل"><span class="radio-time" dir="ltr">0:00 / 0:00</span>' +
        '<div class="radio-vol"><button type="button" aria-label="مستوى الصوت" aria-haspopup="true" aria-expanded="false" title="الصوت"></button></div></div>';
      bar = $(".radio-bar", slot);
      $(".radio-play", bar).addEventListener("click", function () {
        if (a.paused) { if (!a.src) start(items[idx]); else { want = true; play(); } } else { want = false; a.pause(); }
      });
      $('input[type="range"]', bar).addEventListener("input", function (e) { var x = Number(e.target.value); a.currentTime = x; time = x; paintBar(); });
      var vb = $(".radio-vol > button", bar);
      vb.addEventListener("click", function () { volOpen = !volOpen; paintVol(); });
      paintBar(); paintVol();
    }
    function paintBar() {
      if (!bar) return;
      var pb = $(".radio-play", bar);
      pb.innerHTML = playing ? '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>' : iconPlay(26);
      pb.setAttribute("aria-label", playing ? "إيقاف مؤقت" : "تشغيل");
      var r = $('input[type="range"]', bar);
      r.max = String(Math.max(1, dur));
      if (document.activeElement !== r) r.value = String(Math.min(time, Math.max(1, dur)));
      r.disabled = dur <= 0;
      $(".radio-time", bar).textContent = fmt(time) + " / " + fmt(dur);
    }
    function paintVol() {
      if (!bar) return;
      var box = $(".radio-vol", bar), b = $("button", box);
      b.innerHTML = muted || vol === 0 ? VOL_OFF : VOL_ON;
      b.setAttribute("aria-expanded", String(volOpen));
      var pop = $(".radio-vol-pop", box);
      if (volOpen && !pop) {
        box.insertAdjacentHTML("beforeend", '<div class="radio-vol-pop"><input type="range" dir="ltr" min="0" max="1" step="0.05" aria-label="مستوى الصوت" aria-orientation="vertical"></div>');
        var inp = $(".radio-vol-pop input", box);
        inp.value = String(muted ? 0 : vol);
        inp.addEventListener("input", function () { changeVol(Number(inp.value)); });
        inp.addEventListener("pointerup", function () { volOpen = false; paintVol(); });
        inp.addEventListener("keyup", function (e) { if (e.key === "Enter" || e.key === "Escape") { volOpen = false; paintVol(); } });
        inp.focus();
      } else if (!volOpen && pop) pop.remove();
    }
    document.addEventListener("pointerdown", function (e) { if (volOpen && bar && !$(".radio-vol", bar).contains(e.target)) { volOpen = false; paintVol(); } });
    document.addEventListener("keydown", function (e) { if (volOpen && e.key === "Escape") { volOpen = false; paintVol(); } });
    function changeVol(x) { vol = x; muted = x === 0; a.volume = vol; a.muted = muted; ls.set("radio-vol", String(x)); ls.set("radio-muted", muted ? "1" : "0"); paintVol(); }
    function disarm() {
      if (!unlock) return;
      var f = unlock; unlock = null;
      window.removeEventListener("click", f, true); window.removeEventListener("keydown", f, true); window.removeEventListener("touchend", f, true);
    }
    /** إن منع المتصفح التشغيل التلقائي ننتظر أول ضغطة أو لمسة أو مفتاح في أي مكان ثم نشغّل. */
    function play() {
      a.play().then(disarm, function (e) {
        if (!e || e.name !== "NotAllowedError" || unlock) return;
        var f = function (ev) {
          disarm();
          // أزرار المشغّل نفسه (تشغيل، نشيد من القائمة، السابق/التالي) تشغّل بنفسها؛ لو شغّلنا هنا لأوقفها زر التشغيل فورًا.
          var t = ev && ev.target;
          if (t && t.closest && t.closest(".radio-play, [data-i], [data-step]") && root.contains(t)) return;
          if (want && a.paused && a.src) a.play().catch(function () {});
        };
        unlock = f;
        window.addEventListener("click", f, true); window.addEventListener("keydown", f, true); window.addEventListener("touchend", f, true);
      });
    }
    // إن رفض درايف تشغيل الأناشيد مباشرة في هذه الجلسة (كل الروابط فشلت لنشيد سابق)، نفتح مشغّل درايف الأصلي فورًا.
    var AUDIO_BLOCK = "wk-drive-audio-blocked";
    function audioBlocked() { try { var t = Number(sessionStorage.getItem(AUDIO_BLOCK)) || 0; return t && Date.now() - t < 30 * 60000; } catch (e) { return false; } }
    function start(it) {
      if (frameIds.indexOf(it.id) < 0 && audioBlocked()) { frameIds.push(it.id); a.pause(); if (items[idx] && items[idx].id === it.id) paint(); return; }
      if (frameIds.indexOf(it.id) >= 0) { a.pause(); return; }
      loadedId = it.id;
      var urls = radioCandidates(it.drive);
      tryNo = directBad && urls.length > 1 ? 1 : 0;
      time = 0; dur = 0; want = true;
      a.src = urls[tryNo];
      play();
      paintBar();
    }
    function pick(i) { idx = i; chosen = true; paint(); start(items[idx]); }
    var wrap = !!cfg.loop && raw.length > 1;
    function step(d) {
      var j = idx + d;
      if (wrap) j = (j + items.length) % items.length;
      if (j >= 0 && j < items.length) pick(j);
    }
    function paint() {
      var cur = items[idx];
      if (frameIds.indexOf(cur.id) >= 0) {
        bar = null;
        slot.innerHTML = '<div class="player"></div>';
        mountFrame($(".player", slot), cur.drive, cur.title, chosen, 0);
      } else if (!bar) buildBar();
      $(".radio-title small", root).textContent = num.format(idx + 1) + " من " + num.format(items.length);
      $(".radio-title strong", root).textContent = cur.title;
      // مع التكرار: «التالي» بعد آخر نشيد يعود للأول، و«السابق» قبل الأول يذهب للأخير.
      $('[data-step="-1"]', root).disabled = !wrap && idx <= 0;
      $('[data-step="1"]', root).disabled = !wrap && idx >= items.length - 1;
      // القائمة تُبنى مرة واحدة، ثم لا يتغيّر عند الانتقال إلا النشيد السابق والحالي (إعادة بنائها كلها تبدو كإعادة تحميل الصفحة).
      if (!list.children.length) list.innerHTML = items.map(function (it, i) {
        return '<li style="--i:' + Math.min(i, 14) + ";--c:" + COLORS[i % COLORS.length] + '"><button type="button" class="radio-item" data-i="' + i + '">' +
          '<span class="radio-n" aria-hidden="true">' + num.format(i + 1) + "</span>" +
          '<span class="radio-t">' + esc(it.title) + '</span><span class="radio-go" aria-hidden="true">' + iconPlay(18) + "</span></button></li>";
      }).join("");
      var was = list.querySelector('[aria-current="true"]'), now = list.querySelector('[data-i="' + idx + '"]');
      if (was !== now) {
        if (was) { was.classList.remove("on"); was.removeAttribute("aria-current"); $(".radio-n", was).textContent = num.format(Number(was.dataset.i) + 1); }
        now.classList.add("on"); now.setAttribute("aria-current", "true");
        $(".radio-n", now).innerHTML = '<span class="radio-eq"><i></i><i></i><i></i></span>';
      }
      if (chosen) {
        var el = list.querySelector('[aria-current="true"]');
        if (el) {
          var b = list.getBoundingClientRect(), r = el.getBoundingClientRect();
          if (!(r.top >= b.top && r.bottom <= b.bottom)) list.scrollTo({ top: Math.max(0, list.scrollTop + (r.top - b.top) - (list.clientHeight - el.offsetHeight) / 2), behavior: "smooth" });
        }
      }
      if ("mediaSession" in navigator && window.MediaMetadata) navigator.mediaSession.metadata = new MediaMetadata({ title: cur.title, artist: W.siteName || "" });
    }
    list.addEventListener("click", function (e) { var b = e.target.closest("[data-i]"); if (b) pick(Number(b.dataset.i)); });
    root.addEventListener("click", function (e) { var b = e.target.closest("[data-step]"); if (b && root.contains(b)) step(Number(b.dataset.step)); });
    a.addEventListener("play", function () { playing = true; paintBar(); });
    a.addEventListener("pause", function () { playing = false; paintBar(); });
    a.addEventListener("timeupdate", function () { time = a.currentTime; paintBar(); });
    a.addEventListener("loadedmetadata", function () { dur = a.duration || 0; try { sessionStorage.removeItem(AUDIO_BLOCK); } catch (e) {} paintBar(); });
    a.addEventListener("durationchange", function () { dur = isFinite(a.duration) ? a.duration : 0; paintBar(); });
    a.addEventListener("ended", function () { if (idx < items.length - 1) step(1); else if (cfg.loop && items.length > 1) pick(0); else { playing = false; paintBar(); } });
    a.addEventListener("error", function () {
      var it = items.find(function (x) { return x.id === loadedId; });
      if (!loadedId || !it) return;
      var urls = radioCandidates(it.drive);
      if (tryNo === 0) directBad = true;
      if (tryNo + 1 < urls.length) { tryNo++; a.src = urls[tryNo]; play(); return; }
      playing = false; chosen = true;
      try { sessionStorage.setItem(AUDIO_BLOCK, String(Date.now())); } catch (e) {}
      if (frameIds.indexOf(loadedId) < 0) frameIds.push(loadedId);
      if (items[idx].id === loadedId) paint();
    });
    if ("mediaSession" in navigator) {
      try { navigator.mediaSession.setActionHandler("nexttrack", function () { step(1); }); navigator.mediaSession.setActionHandler("previoustrack", function () { step(-1); }); } catch (e) {}
    }
    paint();
    if (cfg.autoplay) start(items[0]); else want = false;
  }

  /* ───────── التركيب ───────── */
  Array.prototype.forEach.call(document.querySelectorAll("[data-wk-dp]"), mountDrive);
  Array.prototype.forEach.call(document.querySelectorAll("[data-wk-frame]"), function (b) { mountFrame(b, b.dataset.drive, b.dataset.title || "", b.dataset.autoplay === "1", Number(b.dataset.start) || 0); });
  Array.prototype.forEach.call(document.querySelectorAll("[data-wk-yt]"), mountYouTube);
  var r = document.querySelector("[data-wk-radio]");
  if (r) mountRadio(r);
})();

/* نافذة تثبيت التطبيق (components/InstallPrompt.tsx و InstallCard.tsx في الموقع القديم). */
(function () {
  "use strict";
  var cfg = (window.WK || {}).install;
  if (!cfg) return;
  // النطاق = مسار الموقع («/» أو «/مجلد/» إن كان ووردبريس في مجلد فرعي)، مطابقًا لترويسة Service-Worker-Allowed.
  var swScope = "/";
  try { swScope = new URL((window.WK || {}).home || "/", location.href).pathname; } catch (e) {}
  if ("serviceWorker" in navigator) navigator.serviceWorker.register(cfg.sw, { scope: swScope, updateViaCache: "all" }).catch(function () {});
  var KEY = "install-dismissed";
  var standalone = window.matchMedia("(display-mode: standalone)").matches || navigator.standalone === true;
  var ua = navigator.userAgent;
  var isIos = /iphone|ipad|ipod/i.test(ua) || (ua.indexOf("Mac") > -1 && navigator.maxTouchPoints > 1);
  var isSafari = /^((?!chrome|chromium|crios|fxios|edg|android).)*safari/i.test(ua);
  var mobile = isIos || /android|mobile/i.test(ua);
  var manual = isIos || isSafari, safariDesktop = manual && !isIos;
  var evt = null, closed = false, shown = null, timer = null;
  var name = (window.WK || {}).siteName || document.title;
  var fill = function (t) { return String(t || "").replace(/\{name\}/g, name); };
  var esc = function (s) { var d = document.createElement("div"); d.textContent = s; return d.innerHTML.replace(/"/g, "&quot;").replace(/'/g, "&#39;"); };
  // المحفوظ وقت انتهاء الإخفاء (وكان قبل 4.9 وقت الإغلاق، فيُقرأ كأنه انتهى). ويُحفظ في الموقع أيضًا لأن سفاري يمحو ما تحفظه الصفحة بعد 7 أيام.
  var DAY = 864e5, EVER = 3650, how = false;
  var links = document.querySelectorAll("[data-wk-install]");
  function until() { try { return Number(localStorage.getItem(KEY)) || 0; } catch (e) { return 0; } }
  function keep(days) {
    try { localStorage.setItem(KEY, String(Date.now() + days * DAY)); } catch (e) {}
    if (window.fetch) fetch(swScope + "?wk_pwa=hide&d=" + Math.min(days, 400), { cache: "no-store", keepalive: true }).catch(function () {});
  }
  function atLeast(days) { if (until() < Date.now() + days * DAY) keep(days); }
  function snoozed() { return Date.now() < until() || ("; " + document.cookie).indexOf("; wk_pwa_hide=1") > -1; }
  function link(on) { on = on && cfg.enabled && (mobile ? cfg.mobile : cfg.desktop); links.forEach(function (b) { b.hidden = !on; }); }
  function eligible() {
    return cfg.enabled && (mobile ? cfg.mobile : cfg.desktop) && (evt || manual) && !standalone && !closed && (!cfg.homeOnly || cfg.isHome);
  }
  function dismiss() { closed = true; var d = Number(manual && !evt ? cfg.snoozeIos : cfg.snoozeDays); if (d > 0) atLeast(d); hide(); }
  // «ثبّته من قبل»: لا تعود. ومن رأى الخطوات فقد ثبّت غالبًا: لا تعود وحدها قبل 90 يومًا.
  function had() { closed = true; keep(EVER); hide(); }
  function steps() { how = true; atLeast(90); hide(); show(true); }
  function hide() { if (shown) { shown.remove(); shown = null; } }
  function install() {
    if (!evt) return;
    closed = true; hide();
    evt.prompt();
    evt.userChoice.catch(function () { return { outcome: "dismissed" }; }).then(function (r) { evt = null; if (r.outcome === "dismissed" && Number(cfg.snoozeDays) > 0) atLeast(Number(cfg.snoozeDays)); });
  }
  function show(force) {
    if (shown || (force !== true && !eligible())) return;
    shown = document.createElement("div");
    shown.className = "install install--m-" + cfg.posMobile + " install--d-" + cfg.posDesktop;
    shown.setAttribute("role", "dialog");
    shown.setAttribute("aria-label", "تثبيت التطبيق");
    shown.innerHTML = '<div class="install-head"><img src="' + esc(cfg.icon) + '" alt=""><div><strong>' + esc(fill(cfg.title)) + "</strong><small>" + esc(fill(cfg.subtitle)) + '</small></div><button type="button" class="install-x" aria-label="إغلاق">✕</button></div>' +
      (evt || !how ? '<button type="button" class="btn">' + esc(fill(cfg.button)) + "</button>" + (evt ? "" : '<button type="button" class="install-had">ثبّته من قبل</button>')
        // على آيفون قد يكون المتصفح كروم أو غيره (كلها تضيف للشاشة الرئيسية من زر المشاركة)، فلا نذكر سفاري إلا إن كان هو.
        : '<p class="install-steps">' + (safariDesktop ? "من قائمة <b>ملف</b> في سفاري اختر <b>«إضافة إلى Dock»</b>." : "اضغط زر المشاركة <b>⎋</b>" + (isSafari ? " في أسفل سفاري" : " في المتصفح") + "، ثم اختر <b>«إضافة إلى الشاشة الرئيسية»</b>.") + "</p>");
    shown.querySelector(".install-x").addEventListener("click", dismiss);
    var b = shown.querySelector(".btn"); if (b) b.addEventListener("click", function () { if (evt) install(); else steps(); });
    var h = shown.querySelector(".install-had"); if (h) h.addEventListener("click", had);
    document.body.appendChild(shown);
  }
  function schedule() {
    clearTimeout(timer);
    if (!eligible() || snoozed()) return;
    timer = setTimeout(show, Math.max(cfg.delaySec, manual && !evt ? 1.5 : 0) * 1000);
  }
  // الحدث لا يصل إن كان التطبيق مثبّتًا، فوصوله بعد التثبيت يعني أنه حُذف.
  function onBip(e) { e.preventDefault && e.preventDefault(); evt = e; link(true); if (until() > Date.now() + 1000 * DAY) keep(0); hide(); schedule(); }
  function gone() { evt = null; closed = true; window.__bip = null; hide(); link(false); keep(EVER); }
  if (standalone) { if (until() < Date.now() + 1000 * DAY) keep(EVER); return; } // فُتح من أيقونته: يُحفظ ليُعرف في المتصفح أيضًا (أندرويد)
  if (manual) link(true);
  links.forEach(function (b) { b.addEventListener("click", function () {
    var x = document.querySelector('[data-wk-acct][aria-expanded="true"]'); if (x) x.click();
    if (evt) install(); else if (manual) steps();
  }); });
  if (navigator.getInstalledRelatedApps) navigator.getInstalledRelatedApps().then(function (a) { if (a.length) gone(); }, function () {});
  window.addEventListener("beforeinstallprompt", onBip);
  window.addEventListener("bip-ready", function () { if (window.__bip) onBip(window.__bip); });
  window.addEventListener("appinstalled", gone);
  if (window.__bip) onBip(window.__bip); else schedule();
})();

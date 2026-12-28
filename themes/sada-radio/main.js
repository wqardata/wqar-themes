(function () {
  'use strict';

  /* ---------- قائمة الجوال ---------- */
  var menu = document.getElementById('menu');
  var menuBtn = document.getElementById('menuBtn');
  if (menu && menuBtn) {
    menuBtn.addEventListener('click', function () {
      menuBtn.setAttribute('aria-expanded', menu.classList.toggle('open') ? 'true' : 'false');
    });
    menu.addEventListener('click', function (e) {
      if (e.target.closest('a')) { menu.classList.remove('open'); menuBtn.setAttribute('aria-expanded', 'false'); }
    });
  }

  /* ---------- التطبيق المثبّت: يعود عند فتحه إلى آخر صفحة استمعت فيها (المصاحف مثلًا) ----------
     مرة واحدة عند بدء التطبيق، ومن الصفحة الرئيسية فقط، فلا يعيق التنقل بعد ذلك */
  (function () {
    var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
    if (!standalone || !document.body.classList.contains('home')) return;
    try {
      if (sessionStorage.getItem('sada:launched')) return;
      sessionStorage.setItem('sada:launched', '1');
      var to = localStorage.getItem('sada:lastPage');
      if (!to) return;
      var u = new URL(to, location.href);
      if (u.origin === location.origin && u.pathname !== location.pathname) location.replace(u.href);
    } catch (e) {}
  })();

  /* ---------- المشغّل ----------
     - عنصر audio واحد للصفحة كلها، ولا يُطلب أي ملف صوتي قبل ضغط تشغيل.
     - الصوت يُبثّ من مصدره (درايف أو أي رابط) إلى المتصفح مباشرة، دون المرور بووردبريس.
     - كل شيء محفوظ في متصفح الزائر (موضع التوقف والسرعة)، فلا طلبات ولا قاعدة بيانات. */
  /* ما تشترك فيه الصفحتان (الإذاعة والمصحف) حين يتنقل الزائر بينهما والصوت يعمل. لكل صفحة مشغّلها وصوتها كما هما،
     وصاحب الصوت المسموع (owner) واحد: هو من يملك شاشة القفل ومؤقت النوم. التنقل نفسه في آخر الملف */
  var S = window.sadaPlayer = { owner: null, mini: null, end: false, nap: null, onEnd: null };
  function boot(root) {
  var audio  = root.querySelector('#sadaAudio');
  var dock   = root.querySelector('#dock');
  var TRACK  = '[data-track="1"]';   /* قيمتها 1 لما له صوت وحده: كانت روابط الفوتر تدخل قائمة التشغيل فيتوقف التتابع عندها */
  var tracks = [].slice.call(root.querySelectorAll(TRACK));
  if (dock && !tracks.length) { dock.classList.add('no-tracks'); var ps = dock.closest('.player-sec'); if (ps) ps.style.display = 'none'; }
  if (!audio || !dock || !tracks.length) return null;

  function $(id) { return root.querySelector('#' + id); }
  function live() { return root === document || root.isConnected; }   /* هل صفحة هذا المشغّل هي المعروضة الآن؟ */
  var HERE = location.href.split('#')[0];
  var QURAN = document.body.classList.contains('mushaf-mode');   // المصاحف: ترتيب السور متسلسل دائمًا
  var LAST  = 'sada:last:' + (QURAN ? 'q' : 'r');                // آخر ما استُمع إليه: للمصاحف ذاكرة، ولبقية الموقع ذاكرة

  /* ---------- التشغيل العشوائي ---------- */
  var shuffleBtn = $('shuffleBtn');
  var shuffle = true;   // الافتراضي ترتيب عشوائي جديد عند كل تحميل، يتتابع ثم يقف عند آخره؛ ويمكن للزائر اختيار ترتيب القائمة (يُحفظ تفضيله)
  function paintShuffle() { if (shuffleBtn) shuffleBtn.setAttribute('aria-pressed', shuffle ? 'true' : 'false'); }
  /* ---------- التصنيف النشط: التالي والعشوائي يبقيان داخل التصنيف المختار ---------- */
  var cat = '';
  function inCat(i) {
    return !cat || (tracks[i].getAttribute('data-cats') || '').split(' ').indexOf(cat) > -1;
  }
  function eligible() {
    var a = [];
    for (var i = 0; i < tracks.length; i++) if (inCat(i)) a.push(i);
    return a;
  }
  /* ترتيب التشغيل: عشوائي يُحدَّد عند كل تحميل للصفحة (الافتراضي)، أو ترتيب القائمة. تتتابع الحلقات فيه وتقف عند آخره. */
  var order = [];
  /* ترتيب الرئيسية العشوائي يُحفظ 12 ساعة: إعادة التحميل تُبقي القائمة كما رآها الزائر والحلقة الجارية في مكانها.
     خلط جديد فقط عند ضغط زر العشوائي أو بعد انقضاء المدة. الحلقات الجديدة تُضاف في آخره */
  var ORD_KEY = 'sada:ord', ORD_TTL = 12 * 3600e3;
  function savedOrder() {
    if (!CAN_SHUFFLE) return null;
    var s; try { s = JSON.parse(store.get(ORD_KEY)); } catch (e) { s = null; }
    if (!s || !s.ids || Date.now() - (s.t || 0) > ORD_TTL) return null;
    var seen = {}, out = [];
    s.ids.forEach(function (id) { var i = indexOfId(id); if (i > -1 && !seen[i]) { seen[i] = 1; out.push(i); } });
    if (out.length < tracks.length / 2) return null;   /* القائمة تغيّرت كثيرًا: خلط جديد */
    var rest = tracks.map(function (_, i) { return i; }).filter(function (i) { return !seen[i]; });
    return out.concat(rest);
  }
  function saveOrder(fresh) {
    if (!CAN_SHUFFLE || !shuffle) return;
    var prev; try { prev = JSON.parse(store.get(ORD_KEY)); } catch (e) { prev = null; }
    var t = (!fresh && prev && prev.t && Date.now() - prev.t <= ORD_TTL) ? prev.t : Date.now();
    store.set(ORD_KEY, JSON.stringify({ t: t, ids: order.map(function (i) { return tracks[i].getAttribute('data-id'); }) }));
  }
  function buildOrder(fresh) {
    var all = tracks.map(function (_, i) { return i; });
    if (!shuffle) { order = all; return; }
    if (!fresh && !order.length) {
      var kept = savedOrder();
      if (kept) { order = kept; saveOrder(false); return; }
    }
    /* ما سبق الحلقة الجارية (وهي) يبقى في مكانه، والباقي يُخلط: فلا تقفز الحلقة الجارية عند تبديل الوضع */
    var p = order.length ? order.indexOf(current) : -1;
    var head = p > -1 ? order.slice(0, p + 1) : (current > -1 ? [current] : []);   /* حلقة مستعادة تبقى أولًا */
    var rest = all.filter(function (i) { return head.indexOf(i) < 0; });
    for (var j = rest.length - 1; j > 0; j--) {          // خلط فيشر-ييتس
      var k = Math.floor(Math.random() * (j + 1)), t = rest[j]; rest[j] = rest[k]; rest[k] = t;
    }
    order = head.concat(rest);
    saveOrder(true);
  }
  /* القائمة المعروضة تتبع ترتيب التشغيل، فما يُرى أسفل الحلقة هو ما يُشغَّل بعدها */
  var marker = null;
  function applyOrderToDom() {
    var par = tracks[0].parentNode;
    if (!tracks.every(function (t) { return t.parentNode === par; })) return;
    if (!marker) { marker = document.createComment(''); par.insertBefore(marker, tracks[0]); }
    order.forEach(function (i) { par.insertBefore(tracks[i], marker); });
  }
  function step(dir) {
    var p = order.indexOf(current);
    for (var q = p + dir; q >= 0 && q < order.length; q += dir) if (inCat(order[q])) return order[q];
    return -1;
  }
  var el = {
    title: $('dockTitle'), sub: $('dockSub'), cur: $('tCur'), dur: $('tDur'),
    wave: $('wave'), base: $('waveBase'), fill: $('waveFill'), tip: $('waveTip'),
    embed: $('dockEmbed'), speed: $('speedBtn'),
    next: dock.querySelector('[data-act="next"]')
  };
  var station = dock.getAttribute('data-station') || '';
  var logo    = dock.getAttribute('data-logo') || '';

  /* ---------- إحصاء خفيف: استماع وفشل تشغيل، بلا كوكيز ولا بيانات شخصية ----------
     مرة لكل حلقة كل 12 ساعة للاستماع وكل ساعة للفشل من هذا المتصفح؛ يُرسل في الخلفية دون أن يؤخر شيئًا */
  var STAT_URL = dock.getAttribute('data-ajax') || '';
  var reportedPlay = false, reportedFail = false;
  function report(ev) {
    if (!STAT_URL || current < 0 || !navigator.sendBeacon) return;
    var id = tracks[current].getAttribute('data-id'), now = Date.now();
    var gap = ev === 'play' ? 12 * 3600e3 : 3600e3, map = {};
    try { map = JSON.parse(store.get('sada:st')) || {}; } catch (e) { map = {}; }
    var k = ev + ':' + id;
    if (map[k] && now - map[k] < gap) return;
    map[k] = now;
    for (var x in map) if (now - map[x] > 12 * 3600e3) delete map[x];   /* لا يتراكم شيء في المتصفح */
    store.set('sada:st', JSON.stringify(map));
    var fd = new FormData();
    fd.append('action', 'sada_stat'); fd.append('id', id); fd.append('ev', ev);
    try { navigator.sendBeacon(STAT_URL, fd); } catch (e) {}
  }

  var RATES = [1, 1.25, 1.5, 1.75, 2, 0.75];
  var BARS  = 64;
  var KEY   = 'sada:p:';

  var current = -1, seeking = false, embedded = false, pendingSeek = 0, lastSave = 0;

  /* ---------- تخزين المتصفح (آمن إن كان معطّلًا) ---------- */
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };
  function readSaved(id) {
    try { return JSON.parse(store.get(KEY + id)); } catch (e) { return null; }
  }

  /* ---------- أدوات ---------- */
  function clamp(v, a, b) { return Math.min(b, Math.max(a, v)); }
  function pad(n) { return n < 10 ? '0' + n : '' + n; }
  function fmt(s) {
    if (!isFinite(s) || s < 0) s = 0;
    s = Math.floor(s);
    var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
    return h ? h + ':' + pad(m) + ':' + pad(x) : m + ':' + pad(x);
  }
  function hasDur() { return isFinite(audio.duration) && audio.duration > 0; }

  /* ---------- الشكل الموجي ----------
     شكل زخرفي يُولَّد من رقم الحلقة نفسه، فلكل حلقة بصمتها الثابتة
     دون تحليل الصوت أو تحميله. */
  function hash(s) {
    var h = 2166136261;
    for (var i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = Math.imul(h, 16777619); }
    return h >>> 0;
  }
  function rng(seed) {
    return function () {
      seed = (seed + 0x6D2B79F5) | 0;
      var t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }
  function drawWave(key) {
    var r = rng(hash(String(key))), p1 = r() * 6, p2 = r() * 6, html = '';
    for (var i = 0; i < BARS; i++) {
      var v = 0.52 + 0.24 * Math.sin(i * 0.38 + p1) + 0.14 * Math.sin(i * 1.1 + p2) + (r() - 0.5) * 0.38;
      html += '<i style="height:' + Math.round(clamp(v, 0.14, 1) * 100) + '%"></i>';
    }
    el.base.innerHTML = html;
    el.fill.innerHTML = html;
  }
  function paint(r) { el.wave.style.setProperty('--p', r.toFixed(4)); }

  /* ---------- الحالة المرئية ---------- */
  /* إظهار الحلقة داخل إطار القائمة فقط (دون تحريك الصفحة): القريبة تنزلق بنعومة، والبعيدة يُقفز إليها مباشرة.
     instant: قفز مباشر دائمًا (عند فتح الصفحة لا داعي لحركة، ولا تتأخر إن كانت الصفحة في الخلفية) */
  function reveal(t, instant) {
    var box = t.closest('.ep-scroll');
    if (!box || !t.offsetParent) return;   /* مخفية ببحث أو تصنيف: لا نحرّك القائمة إليها */
    var br = box.getBoundingClientRect(), tr = t.getBoundingClientRect(), edge = br.top + (box.sadaLid || 0);   /* على الجوال أول القائمة تحت المشغّل (assets/rn.js) */
    if (tr.top >= edge && tr.bottom <= br.bottom) return;
    var top = box.scrollTop + (tr.top - edge) - 8;
    if (!instant && Math.abs(tr.top - edge) < box.clientHeight * 2) { box.scrollTo({ top: top, behavior: 'smooth' }); return; }
    var prev = box.style.scrollBehavior;
    box.style.scrollBehavior = 'auto';
    box.scrollTop = top;
    box.style.scrollBehavior = prev;
  }

  /* أعمدة «يعمل الآن» تُنشأ للحلقة الجارية فقط، بدل تكرارها في كل حلقة من القائمة */
  function ensureEq(t) {
    if (t.querySelector('.eq')) return;
    var eq = document.createElement('div');
    eq.className = 'eq';
    eq.setAttribute('aria-hidden', 'true');
    eq.innerHTML = '<b></b><b></b><b></b><b></b>';
    t.insertBefore(eq, t.querySelector('.dl'));
  }
  function setPlaying(on) {
    dock.classList.toggle('is-playing', on);
    if (live()) document.body.classList.toggle('rn-on', on);   /* الشكل الجديد: الموجة وحافة القائمة */
    tracks.forEach(function (t, i) {
      var cur = i === current, pl = cur && on;
      if (pl) ensureEq(t);
      t.classList.toggle('is-current', cur);
      t.classList.toggle('is-playing', pl);
      if (!cur) t.classList.remove('is-loading');
      var b = t.querySelector('.play');
      if (b) b.setAttribute('aria-pressed', pl ? 'true' : 'false');
    });
  }
  function loading(on) {
    dock.classList.toggle('is-loading', on);
    if (current > -1) tracks[current].classList.toggle('is-loading', on);
  }
  function measure() {
    if (!live()) return;
    document.documentElement.style.setProperty('--dock-h', dock.offsetHeight + 'px');
  }
  function updateNav() {
    if (el.next) el.next.disabled = step(1) < 0;
  }

  /* ---------- الحفظ والاستئناف ---------- */
  function save(force) {
    if (current < 0 || embedded || !hasDur()) return;
    var now = Date.now();
    if (!force && now - lastSave < 4000) return;
    lastSave = now;
    var t = audio.currentTime, d = audio.duration;
    store.set(KEY + tracks[current].getAttribute('data-id'),
      JSON.stringify({ t: Math.floor(t), r: +(t / d).toFixed(4) }));
  }
  tracks.forEach(function (t) {
    var s = readSaved(t.getAttribute('data-id'));
    if (s && s.r > 0) t.style.setProperty('--p', s.r);
  });

  /* آخر حلقة شغّلها الزائر (مع القارئ والنوع في المصاحف) وآخر صفحة: تُستعاد عند إعادة التحميل أو فتح التطبيق */
  function remember() {
    if (current < 0) return;
    var d = { id: tracks[current].getAttribute('data-id') };
    var r = root.querySelector('#mushafList [aria-selected="true"]');
    var tr = $('mushafPickType');
    var ty = root.querySelector('#mushafTypeList [aria-selected="true"]');
    if (r) d.term = r.getAttribute('data-term');
    if (ty && tr && !tr.hidden) d.type = ty.getAttribute('data-type');
    store.set(LAST, JSON.stringify(d));
    store.set('sada:lastPage', HERE);
  }
  /* اختيار قارئ أو نوع دون تشغيل: يُحفظ إن لم يكن شيء يعمل، فيعود الاختيار نفسه عند إعادة الفتح */
  function rememberChoice() {
    if (!audio.paused) return;
    var r = root.querySelector('#mushafList [aria-selected="true"]');
    var tr = $('mushafPickType');
    var ty = root.querySelector('#mushafTypeList [aria-selected="true"]');
    if (!r) return;
    var d = { id: '', term: r.getAttribute('data-term') };
    if (ty && tr && !tr.hidden) d.type = ty.getAttribute('data-type');
    store.set(LAST, JSON.stringify(d));
  }
  function readLast() {
    try { var v = JSON.parse(store.get(LAST)); return v && (v.id || v.term) ? v : null; } catch (e) { return null; }
  }
  function indexOfId(id) {
    for (var i = 0; i < tracks.length; i++) if (tracks[i].getAttribute('data-id') === String(id)) return i;
    return -1;
  }

  /* ---------- Media Session: أزرار شاشة القفل وسماعات البلوتوث ---------- */
  function setSession(d) {
    var ms = navigator.mediaSession;
    if (!ms || !window.MediaMetadata || !mine()) return;
    ms.metadata = new MediaMetadata({
      title: d.title,
      artist: d.program || station,
      album: station,
      artwork: logo ? [{ src: logo, sizes: '512x512', type: 'image/png' }] : []
    });
  }
  function sessionState(s) {
    if (S.owner !== me) return;
    try { if (navigator.mediaSession) navigator.mediaSession.playbackState = s; } catch (e) {}
  }
  function sessionPos() {
    var ms = navigator.mediaSession;
    if (!ms || !ms.setPositionState || !hasDur() || S.owner !== me) return;
    try { ms.setPositionState({ duration: audio.duration, playbackRate: audio.playbackRate || 1, position: Math.min(audio.currentTime, audio.duration) }); } catch (e) {}
  }
  /* صفحة تُفتح والصوت لغيرها لا تأخذ شاشة القفل. وتأخذها حين يبدأ صوتها، فيقف الآخر */
  function mine() { return !S.owner || S.owner === me || (S.owner.audio.paused && S.mini !== S.owner); }
  function claim() {
    var o = S.owner;
    if (o === me) return;
    S.owner = me;
    if (o) o.quiet();
    S.mini = null;
    if (S.paint) S.paint();
    if (current > -1) setSession(info(tracks[current]));
    if (!navigator.mediaSession) return;
    [
      ['play', function () { if ((current > -1 || audio.getAttribute('src')) && !embedded) play(); }],
      ['pause', function () { audio.pause(); }],
      ['previoustrack', function () { prev(); }],
      ['nexttrack', function () { next(); }],
      ['seekbackward', function () { skip(-15); }],
      ['seekforward', function () { skip(15); }],
      ['seekto', function (d) { if (hasDur() && d.seekTime != null) audio.currentTime = d.seekTime; }]
    ].forEach(function (h) {
      try { navigator.mediaSession.setActionHandler(h[0], h[1]); } catch (e) {}
    });
  }

  function info(t) {
    return {
      id: t.getAttribute('data-id'), src: t.getAttribute('data-src'),
      title: t.getAttribute('data-title'), program: t.getAttribute('data-program')
    };
  }
  /* ما تراه الصفحة الأخرى من هذا المشغّل */
  var me = {
    audio: audio, live: live,
    title: function () { return el.title.textContent; },
    toggle: function () { toggle(); },
    quiet: function () { blocked = false; clearTimeout(stuck); audio.pause(); hush(); },
    /* تعود صفحته للظهور: ما تغيّر وهي غائبة (بدأ التالي، أو وقف الصوت) يظهر فيها */
    back: function (was) {
      document.body.classList.toggle('rn-on', !audio.paused);
      document.body.classList.add('has-dock');
      measure();
      if (current > -1 && tracks[current] !== was) reveal(tracks[current], true);
    },
    at: function () { return current > -1 ? tracks[current] : null; }
  };

  /* ---------- التحكم ---------- */
  var blocked = false;   // منع المتصفح التشغيل التلقائي (الشاشة مقفلة مثلًا): يُستأنف عند عودة الزائر أو من أزرار شاشة القفل
  function play() {
    blocked = false;
    claim();
    watch();
    var tried = audio.src;   /* الرابط الذي طُلب تشغيله: الرفض يخصه هو، حتى لو وصل بعد الانتقال لرابط آخر */
    var p = audio.play();
    if (p && p.catch) p.catch(function (e) {
      if (!e) return;
      if (e.name === 'NotSupportedError') fail(tried);
      else if (e.name === 'NotAllowedError') { blocked = true; hush(); loading(false); setPlaying(false); sessionState('paused'); }
    });
  }
  function toggle() {
    if (embedded || (current < 0 && !audio.getAttribute('src'))) return;
    if (audio.paused) play(); else audio.pause();
  }
  function skip(sec) {
    if (!hasDur()) return;
    audio.currentTime = clamp(audio.currentTime + sec, 0, audio.duration);
  }
  function applyRate() {
    var r = parseFloat(store.get('sada:rate')) || 1;
    if (RATES.indexOf(r) < 0) r = 1;
    audio.defaultPlaybackRate = r;
    audio.playbackRate = r;
    el.speed.textContent = r + '×';
  }
  function prev() {
    if (!embedded && audio.currentTime > 3) { audio.currentTime = 0; return; }
    var p = step(-1);
    if (p > -1) load(p, true);
  }
  function next() {
    var n = step(1);
    if (n > -1) load(n, true);
  }

  function load(i, autoplay) {
    var t = tracks[i];
    if (!t) return;
    save(true);
    current = i;
    embedded = false;
    el.embed.innerHTML = '';
    dock.classList.remove('is-embed', 'is-error');

    var d = info(t);
    var s = readSaved(d.id);
    pendingSeek = (s && s.r < 0.97 && s.t > 3) ? s.t : 0;

    el.title.textContent = t.getAttribute('data-t') || d.title;
    el.sub.textContent = t.getAttribute('data-s') || d.program || station;
    drawWave(d.id);
    paint(pendingSeek ? s.r : 0);
    el.cur.textContent = fmt(pendingSeek);
    el.dur.textContent = '--:--';

    srcQueue = take(d.id) || sourcesFor(t); srcIdx = 0; lastFailed = ''; reportedPlay = false; reportedFail = false;
    setSrc(srcQueue[0] || d.src);       // لا طلب شبكة هنا: preload=none، يبدأ التحميل عند play(). إن فشل البثّ يظهر مشغّل درايف تلقائيًا (fail)
    applyRate();

    dock.classList.add('on');
    if (live()) document.body.classList.add('has-dock');

    /* الحلقة تعمل في مكانها من القائمة، ويكمل التتابع بما بعدها نزولًا. نُبقيها ظاهرة داخل إطار القائمة فقط (دون تحريك الصفحة) */
    reveal(t, !autoplay);
    measure();
    updateNav();
    setSession(d);
    if (S.mini === me && S.paint) S.paint();
    setPlaying(false);
    if (autoplay) { loading(true); play(); }
  }

  /* مشغّل درايف نفسه داخل الشريط: يُستعمل فور الضغط على اسم الحلقة، وكخطة بديلة إن رفض المتصفح البث المباشر */
  function embedDrive(id) {
    embedded = true;
    remember();   /* مشغّل درايف لا يخبرنا بالموضع، لكن نحفظ الحلقة نفسها فتعود مختارة عند إعادة الفتح */
    audio.pause();
    audio.removeAttribute('src');
    audio.load();
    loading(false);
    setPlaying(false);
    el.embed.innerHTML = '';
    var f = document.createElement('iframe');
    f.src = 'https://drive.google.com/file/d/' + id + '/preview';
    f.setAttribute('allow', 'autoplay');
    f.setAttribute('title', 'مشغل الصوت');
    el.embed.appendChild(f);
    dock.classList.add('is-embed');
    measure();
  }

  /* روابط البث المرتّبة للحلقة: الرابط الأساسي والاحتياطي (إن وُجد) وبدائل درايف لكل منهما.
     مع وجود نسختين يُختار أحدهما عشوائيًا أولًا، فيتوزع المستمعون عليهما ويقلّ ضغط «حد التنزيل» على كل نسخة. */
  function driveAlts(did) {
    return [
      'https://drive.usercontent.google.com/download?id=' + did + '&export=download&confirm=t',
      'https://drive.google.com/uc?export=download&confirm=t&id=' + did,
      'https://drive.google.com/uc?export=download&id=' + did
    ];
  }
  function sourcesFor(t) {
    function one(src, alt, did) {
      if (!src) return [];
      return [src].concat(alt ? [alt] : []).concat(did ? driveAlts(did) : []);
    }
    var a = one(t.getAttribute('data-src'), '', t.getAttribute('data-drive'));
    var b = one(t.getAttribute('data-src2'), '', t.getAttribute('data-drive2'));
    if (b.length && Math.random() < 0.5) { var x = a; a = b; b = x; }
    /* أول رابط من كل نسخة، ثم بقية البدائل */
    var list = a.slice(0, 1).concat(b.slice(0, 1), a.slice(1), b.slice(1)), seen = {}, out = [];
    list.forEach(function (u) { if (u && !seen[u]) { seen[u] = 1; out.push(u); } });
    return out;
  }

  /* ---------- التتابع والشاشة مغلقة ----------
     حين ينتهي الصوت يترك الهاتف الصفحة تنام، فلا يصل ملف التالي من الإنترنت ويقف كل شيء. فهنا أمران:
     1) التالي يُجلب كاملًا قبل نهاية الجاري بدقيقتين، فيبدأ من ذاكرة الهاتف فورًا بلا انتظار الشبكة.
     2) صوت صامت يسدّ ما بين الاثنين، فلا ينام الهاتف إن لم يكن التالي جاهزًا (سورة طويلة أو اتصال ضعيف).
     لا يُجلب شيء لمن لا يستمع، ولا داخل تطبيق وقار فله مشغّله. */
  var AHEAD_S = 120, AHEAD_MAX = 48 * 1048576;
  var ahead = null, blobUrl = '';
  function drop() {
    if (!ahead) return;
    if (ahead.ctl) ahead.ctl.abort();
    if (ahead.url) URL.revokeObjectURL(ahead.url);
    ahead = null;
  }
  function prepare() {
    if (audio.wq || embedded || current < 0 || !window.fetch || !window.AbortController) return;
    var n = step(1), t = n > -1 && tracks[n];
    if (!t) return;
    var id = t.getAttribute('data-id');
    if (ahead && ahead.id === id) return;   /* مرة واحدة لكل حلقة، نجحت أو لم تنجح */
    drop();
    var a = ahead = { id: id, queue: sourcesFor(t), url: '', ctl: new AbortController() };
    if (!a.queue.length) return;
    fetch(a.queue[0], { signal: a.ctl.signal, credentials: 'omit' }).then(function (r) {
      var type = r.headers.get('content-type') || '', size = +r.headers.get('content-length') || 0;
      if (!r.ok || !/^(audio|video)\/|octet-stream/i.test(type) || !size || size > AHEAD_MAX) { a.ctl.abort(); return null; }
      return r.blob();
    }).then(function (b) { if (b && b.size && ahead === a) { a.url = URL.createObjectURL(b); a.ctl = null; } }).catch(function () {});
  }
  /* روابط الحلقة المطلوبة إن كانت هي المجهّزة: ملفها الجاهز أولًا ثم روابطها المعتادة */
  function take(id) {
    var a = ahead, q = null, old = blobUrl;
    blobUrl = '';
    if (a && a.id === id && a.url) { q = [a.url].concat(a.queue); blobUrl = a.url; ahead = null; }
    else drop();
    if (old) setTimeout(function () { URL.revokeObjectURL(old); }, 1000);
    return q;
  }
  var gap = null, gapEnd = 0;
  function hold() {
    if (audio.wq || (gap && !gap.paused)) return;
    if (!gap) {
      /* 10 ثوانٍ صامتة تُصنع هنا، بلا ملف ولا طلب */
      var n = 80000, v = new DataView(new ArrayBuffer(44 + n)), str = function (o, s) { for (var i = 0; i < 4; i++) v.setUint8(o + i, s.charCodeAt(i)); };
      str(0, 'RIFF'); v.setUint32(4, 36 + n, true); str(8, 'WAVE'); str(12, 'fmt '); v.setUint32(16, 16, true); v.setUint16(20, 1, true); v.setUint16(22, 1, true);
      v.setUint32(24, 8000, true); v.setUint32(28, 8000, true); v.setUint16(32, 1, true); v.setUint16(34, 8, true); str(36, 'data'); v.setUint32(40, n, true);
      for (var i = 0; i < n; i++) v.setUint8(44 + i, 128);
      gap = new Audio(URL.createObjectURL(new Blob([v], { type: 'audio/wav' })));
      gap.loop = true;
    }
    clearTimeout(gapEnd);
    gapEnd = setTimeout(hush, 60000);
    var p = gap.play();
    if (p && p.catch) p.catch(function () {});   /* الآيفون قد يرفضه، وعندها يكفي الملف المجهّز */
  }
  function hush() { clearTimeout(gapEnd); if (gap && !gap.paused) gap.pause(); }
  /* قرب النهاية: جهّز التالي، ثم شغّل الصامت في آخر ثانيتين */
  function near() {
    if (!hasDur() || audio.paused || S.end) return;   /* S.end: طُلب الوقوف عند نهاية هذا المقطع */
    var left = (audio.duration - audio.currentTime) / (audio.playbackRate || 1);
    if (left < AHEAD_S) prepare();
    if (left < 2 && step(1) > -1) hold();
  }
  /* طُلب التشغيل والصفحة مخفية ولم يبدأ شيء خلال 20 ثانية: الرابط عالق، فنجرّب ما بعده */
  var stuck = 0;
  function watch() {
    clearTimeout(stuck);
    if (audio.wq) return;
    var src = audio.src;
    stuck = setTimeout(function () { if (document.hidden && navigator.onLine !== false && !audio.paused && audio.src === src && audio.readyState < 3) fail(src); }, 20000);
  }

  /* الموجة تتبع شدة الصوت (assets/rn.js)، ولا يسمح المتصفح بقراءتها إلا لملف طُلب بهذه الصفة ويأذن بها مصدره.
     درايف يأذن. وما لا نعرف مصدره يُطلب كالمعتاد كي لا يُرفض تشغيله */
  function setSrc(u) {
    if (!audio.wq) {
      var h = ''; try { h = new URL(u, location.href).hostname; } catch (e) {}
      if (/^blob:/.test(u) || h === location.hostname || h === 'www.googleapis.com' || h === 'drive.usercontent.google.com') audio.crossOrigin = 'anonymous';
      else audio.removeAttribute('crossorigin');
    }
    audio.src = u;
  }

  /* إن رفض المتصفح رابطًا ننتقل للذي بعده، ثم (والصفحة ظاهرة) مشغّل درايف نفسه */
  var srcQueue = [], srcIdx = 0, lastFailed = '', hiddenFails = 0;
  function fail(src) {
    if (current < 0 || embedded) return;
    /* الفشل الواحد يصل مرتين (حدث error ورفض play)؛ نحسبه مرة واحدة، ونتجاهل فشلًا قديمًا لرابط تركناه */
    src = src || audio.src;
    if (src !== audio.src || src === lastFailed) return;
    lastFailed = src;
    if (!reportedFail && navigator.onLine !== false) { reportedFail = true; report('fail'); }   /* يُبلَّغ حتى لو أنقذه رابط بديل: علامة مبكرة على «حد التنزيل» */
    if (srcIdx + 1 < srcQueue.length) {
      if (audio.currentTime > 3) pendingSeek = audio.currentTime;   /* انقطع في المنتصف: نكمل من الموضع نفسه لا من البداية */
      setSrc(srcQueue[++srcIdx]);
      applyRate();
      loading(true);
      play();
      return;
    }
    loading(false);
    setPlaying(false);
    hush();
    var id = tracks[current].getAttribute('data-drive') || tracks[current].getAttribute('data-drive2');
    /* الشاشة مقفلة أو الصفحة في الخلفية: مشغّل درايف المضمّن لا يعمل هناك، فننتقل للتالي بدل أن يتوقف التتابع */
    /* ثلاث محاولات متتابعة على الأكثر، ولا شيء عند انقطاع الاتصال: كان يمرّ على القائمة كلها دفعة واحدة */
    if (document.hidden && navigator.onLine !== false && ++hiddenFails <= 3) {
      var n = step(1);
      if (n > -1) { load(n, true); return; }
    }
    if (id) {
      embedDrive(id);
    } else {
      dock.classList.add('is-error');
      el.sub.textContent = 'تعذّر تحميل هذا الملف الصوتي';
    }
  }

  function closeDock() {
    audio.pause();
    hush(); drop();
    save(true);
    audio.removeAttribute('src');
    audio.load();
    embedded = false;
    el.embed.innerHTML = '';
    dock.classList.remove('on', 'is-embed', 'is-error', 'is-loading');
    document.body.classList.remove('has-dock');
    document.documentElement.style.removeProperty('--dock-h');
    current = -1;
    setPlaying(false);
    if (navigator.mediaSession) navigator.mediaSession.metadata = null;
  }

  /* ---------- أحداث الصوت ---------- */
  function tick() {
    var ok = hasDur(), t = audio.currentTime;
    var r = ok ? clamp(t / audio.duration, 0, 1) : 0;
    if (!seeking && !embedded) {
      if (ok || !pendingSeek) el.cur.textContent = fmt(t);
      if (ok) paint(r);
    }
    el.dur.textContent = ok ? fmt(audio.duration) : '--:--';
    if (ok) {
      el.wave.setAttribute('aria-valuemax', Math.floor(audio.duration));
      el.wave.setAttribute('aria-valuenow', Math.floor(t));
      el.wave.setAttribute('aria-valuetext', fmt(t) + ' من ' + fmt(audio.duration));
      if (current > -1) tracks[current].style.setProperty('--p', r.toFixed(4));
    }
    save(false);
    if (S.nap && S.owner === me) S.nap();   /* والشاشة مغلقة يبطئ الهاتف المؤقتات، فيكفي تقدّم الصوت */
    near();
  }

  audio.addEventListener('loadedmetadata', function () {
    if (pendingSeek && hasDur()) {
      audio.currentTime = clamp(pendingSeek, 0, audio.duration - 1);
    }
    pendingSeek = 0;
    tick();
    sessionPos();
  });
  audio.addEventListener('durationchange', tick);
  audio.addEventListener('timeupdate', tick);
  audio.addEventListener('play', function () { setPlaying(true); sessionState('playing'); if (S.paint) S.paint(); });
  audio.addEventListener('playing', function () { hiddenFails = 0; clearTimeout(stuck); hush(); loading(false); sessionPos(); remember(); if (!reportedPlay) { reportedPlay = true; report('play'); } });   /* «آخر ما سُمع» يُحفظ حين يبدأ الصوت فعلًا، لا عند طلب رابط قد يفشل */
  audio.addEventListener('ratechange', sessionPos);
  audio.addEventListener('seeked', sessionPos);
  /* بعض الملفات تقف عند آخرها دون أن يعلن المتصفح انتهاءها */
  var tail = 0;
  audio.addEventListener('waiting', function () {
    if (audio.paused) return;
    loading(true);
    clearTimeout(tail);
    if (!audio.wq && hasDur() && audio.duration - audio.currentTime < 1.5) {
      var at = audio.currentTime, src = audio.src;
      tail = setTimeout(function () { if (!audio.paused && audio.src === src && audio.currentTime === at) finished(); }, 4000);
    }
  });
  audio.addEventListener('pause', function () { loading(false); setPlaying(false); save(true); if (!audio.ended) { hush(); sessionState('paused'); } if (S.paint) S.paint(); });
  audio.addEventListener('error', function () { fail(audio.src); });
  audio.addEventListener('ended', finished);
  function finished() {
    clearTimeout(tail);
    var rest = S.end;   /* مؤقت النوم عند نهاية المقطع: يُجهَّز التالي دون تشغيل */
    if (rest) { S.end = false; if (S.onEnd) S.onEnd(); }
    if (current < 0) {
      /* بدّل الزائر القارئ أثناء التشغيل: السورة السابقة لم تعد في القائمة، فنكمل بأول سورة في القائمة الجديدة بدل التوقف */
      if (tracks.length && !embedded) load(order[0], !rest);
      return;
    }
    store.set(KEY + tracks[current].getAttribute('data-id'), JSON.stringify({ t: 0, r: 1 }));
    tracks[current].style.setProperty('--p', 1);
    /* التالي فورًا وفي نفس الحدث: هذا ما يسمح به المتصفح والشاشة مقفلة */
    var n = step(1);
    if (n > -1) load(n, !rest);
    if (n < 0 || rest) { hush(); setPlaying(false); sessionState('paused'); }
  }
  window.addEventListener('pagehide', function () { save(true); });
  /* الهاتف قد يغلق الصفحة وهي في الخلفية دون pagehide: نحفظ عند كل انتقال للخلفية، ونستأنف تشغيلًا مُنع أثناء القفل */
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { save(true); return; }
    if (blocked && current > -1 && !embedded && audio.paused) play();
  });

  /* ---------- تصفية القائمة بالتصنيف ---------- */
  var chips = [].slice.call(root.querySelectorAll('.cat[data-cat]'));
  function applyCat(v) {
    cat = v;
    chips.forEach(function (c) { c.setAttribute('aria-pressed', c.getAttribute('data-cat') === v ? 'true' : 'false'); });
    tracks.forEach(function (t, i) { t.hidden = !inCat(i); });  /* الحلقة الجارية تظهر في تبويبها فقط (الكل أو تصنيفها)، والتشغيل يستمر في الشريط السفلي */
    var box = root.querySelector('.ep-scroll');
    if (box) box.scrollTo({ top: 0 });
    updateNav();
    changed();
  }
  function changed() { root.dispatchEvent(new CustomEvent('sada:list')); }   /* القائمة تبدّلت: البحث يعيد حسابه */
  chips.forEach(function (c) {
    c.addEventListener('click', function () { var v = c.getAttribute('data-cat') || ''; store.set('sada:cat', v); applyCat(v); });
  });

  /* ---------- النقر: الحلقات وأزرار الشريط ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest(TRACK);
    if (!t || e.target.closest('a')) return;
    var i = tracks.indexOf(t);
    if (i < 0) return;
    if (i === current) { if (!embedded) toggle(); return; }
    load(i, true);
  });

  dock.addEventListener('click', act);
  if (shuffleBtn && !dock.contains(shuffleBtn)) shuffleBtn.addEventListener('click', act);   /* في الشكل الجديد مكانه مع القائمة */
  function act(e) {
    var b = e.target.closest('[data-act]');
    if (!b) return;
    switch (b.getAttribute('data-act')) {
      case 'toggle': toggle(); break;
      case 'back':   skip(-15); break;
      case 'fwd':    skip(15); break;
      case 'prev':   prev(); break;
      case 'next':   next(); break;
      case 'shuffle':
        shuffle = !shuffle;
        if (CAN_SHUFFLE) store.set('sada:order', shuffle ? '1' : '0');
        buildOrder(true);
        applyOrderToDom();
        paintShuffle();
        updateNav();
        break;
      case 'speed':
        var r = parseFloat(store.get('sada:rate')) || 1;
        r = RATES[(RATES.indexOf(r) + 1) % RATES.length];
        store.set('sada:rate', r);
        applyRate();
        break;
    }
  }

  /* ---------- الشريط الموجي: سحب ولمس ولوحة مفاتيح ---------- */
  function ratioAt(e) {
    var b = el.wave.getBoundingClientRect();
    return clamp((e.clientX - b.left) / b.width, 0, 1);
  }
  el.wave.addEventListener('pointerdown', function (e) {
    if (!hasDur() || embedded) return;
    seeking = true;
    try { el.wave.setPointerCapture(e.pointerId); } catch (x) {}
    var r = ratioAt(e);
    paint(r);
    el.cur.textContent = fmt(r * audio.duration);
  });
  el.wave.addEventListener('pointermove', function (e) {
    if (!hasDur()) return;
    var r = ratioAt(e), b = el.wave.getBoundingClientRect();
    el.tip.textContent = fmt(r * audio.duration);
    el.tip.style.left = (r * b.width) + 'px';
    if (seeking) { paint(r); el.cur.textContent = fmt(r * audio.duration); }
  });
  function endSeek(e) {
    if (!seeking) return;
    seeking = false;
    if (hasDur()) audio.currentTime = ratioAt(e) * audio.duration;
  }
  el.wave.addEventListener('pointerup', endSeek);
  el.wave.addEventListener('pointercancel', function () { seeking = false; tick(); });
  el.wave.addEventListener('keydown', function (e) {
    if (!hasDur()) return;
    var k = e.key, step = 0;
    if (k === 'ArrowRight' || k === 'ArrowUp') step = 5;
    else if (k === 'ArrowLeft' || k === 'ArrowDown') step = -5;
    else if (k === 'PageUp') step = 30;
    else if (k === 'PageDown') step = -30;
    else if (k === 'Home') { audio.currentTime = 0; e.preventDefault(); return; }
    else if (k === 'End') { audio.currentTime = audio.duration; e.preventDefault(); return; }
    else return;
    e.preventDefault();
    skip(step);
  });

  /* ارتفاع الشريط يحدّد الفراغ أسفل الصفحة كي لا يغطّي التذييل */
  if (window.ResizeObserver) new ResizeObserver(function () { if (current > -1) measure(); }).observe(dock);
  else window.addEventListener('resize', function () { if (current > -1) measure(); });

  applyRate();

  /* ---------- لا تشغيل تلقائي ----------
     يُجهَّز المشغّل بأول حلقة في الترتيب العشوائي دون أي طلب شبكة (preload=none)،
     ولا يبدأ الصوت إلا بضغط الزائر على حلقة من القائمة أو على زر «ابدأ الاستماع» أو زر التشغيل.
     فلا طلبات إلى درايف لمن يفتح الصفحة ولا يستمع. */
  /* الخلط الافتراضي في قائمة الرئيسية فقط (data-shuffle)؛ صفحات الأرشيف والتصنيفات تبقى بترتيبها الزمني ما لم يضغط الزائر زر العشوائي */
  var CAN_SHUFFLE = !!tracks[0].closest('[data-shuffle]');
  shuffle = !QURAN && CAN_SHUFFLE && store.get('sada:order') !== '0';
  /* الاستعادة: آخر حلقة استمع إليها الزائر تُجهَّز في المشغّل عند موضع توقفه (دون تشغيل)، ويعود تبويب التصنيف الذي اختاره */
  var last = readLast(), ri = last ? indexOfId(last.id) : -1;
  var savedCat = store.get('sada:cat') || '';
  if (savedCat && chips.some(function (c) { return c.getAttribute('data-cat') === savedCat; })) {
    cat = savedCat;
    if (ri > -1 && !inCat(ri)) cat = '';
    if (cat) applyCat(cat);
  }
  current = ri;
  buildOrder();
  applyOrderToDom();
  paintShuffle();
  current = -1;
  load(ri > -1 ? ri : (order.filter(inCat)[0] !== undefined ? order.filter(inCat)[0] : order[0]), false);

  /* بعد اكتمال التحميل قد يعيد المتصفح موضع تمرير قديمًا للقائمة فيُخفي الحلقة الجارية: نُظهرها مجددًا
     ما لم يلمس الزائر القائمة بنفسه، وكذلك عند العودة للصفحة من سجل المتصفح */
  var listTouched = false;
  [].forEach.call(root.querySelectorAll('.ep-scroll'), function (b) {
    ['pointerdown', 'wheel', 'touchstart', 'keydown'].forEach(function (ev) { b.addEventListener(ev, function () { listTouched = true; }, { passive: true }); });
  });
  function revealCurrent() { if (!listTouched && current > -1 && tracks[current]) reveal(tracks[current], true); }
  if (document.readyState === 'complete') setTimeout(revealCurrent, 60);
  else window.addEventListener('load', function () { setTimeout(revealCurrent, 60); });
  /* الخط يصل أحيانًا بعد ترتيب القائمة فتتغير أطوال البطاقات قليلًا: نعيد الإظهار بعد اكتمال الخطوط */
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { setTimeout(revealCurrent, 30); });
  window.addEventListener('pageshow', function (e) { if (e.persisted) { listTouched = false; setTimeout(revealCurrent, 60); } });

  /* ---------- المصاحف الصوتية: قائمتا القرّاء ونوع المصحف فوق المشغّل ----------
     قائمة النوع (مرتل / مجود / معلم) ترشّح قائمة القرّاء؛ اختيار قارئ يبدّل قائمة المشغّل دون إعادة تحميل الصفحة،
     وإن كانت تلاوة تعمل فهي تستمر حتى يختار الزائر سورة. */
  var dd = $('mushafPick'), listBox = root.querySelector('.mushaf-player .episodes,.rn-pn .episodes');
  var nameRoot = $('mushafPickName'), typeRoot = $('mushafPickType');
  if (dd && listBox && nameRoot) {
    var msg = $('mushafMsg'), reqId = 0;

    /* قائمة منسدلة عامة: فتح/إغلاق ولوحة مفاتيح؛ الخيارات المخفية (hidden) تُتجاوز */
    var makeDd = function (root, onChoose) {
      var btn = root.querySelector('.mushaf-dd-btn'), list = root.querySelector('.mushaf-dd-list'), lab = root.querySelector('.mushaf-lab');
      var vis = function () { return [].slice.call(list.querySelectorAll('[role="option"]')).filter(function (o) { return !o.hidden; }); };
      var api = {
        all: function () { return [].slice.call(list.querySelectorAll('[role="option"]')); },
        vis: vis,
        selected: function () { return list.querySelector('[aria-selected="true"]'); },
        select: function (o) {   /* يعلّم الخيار ويكتب نصه في الزر */
          api.all().forEach(function (x) { x.setAttribute('aria-selected', x === o ? 'true' : 'false'); });
          lab.textContent = o.textContent;
        },
        open: function (on) {
          root.classList.toggle('is-open', on);
          btn.setAttribute('aria-expanded', on ? 'true' : 'false');
          if (on) {
            var s = api.selected(); if (!s || s.hidden) s = vis()[0];
            if (!s) return;
            s.focus({ preventScroll: true });
            list.scrollTop = Math.max(0, s.offsetTop - list.clientHeight / 2 + s.offsetHeight / 2);
          }
        }
      };
      var choose = function (o) {
        var same = o.getAttribute('aria-selected') === 'true';
        api.open(false);
        btn.focus({ preventScroll: true });
        if (!same) onChoose(o);
      };
      btn.addEventListener('click', function () { api.open(!root.classList.contains('is-open')); });
      btn.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); api.open(true); }
      });
      list.addEventListener('click', function (e) {
        var o = e.target.closest('[role="option"]');
        if (o) choose(o);
      });
      list.addEventListener('keydown', function (e) {
        var v = vis(), i = v.indexOf(document.activeElement);
        if (e.key === 'ArrowDown') { e.preventDefault(); if (v.length) v[Math.min(i + 1, v.length - 1)].focus(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (v.length) v[Math.max(i - 1, 0)].focus(); }
        else if (e.key === 'Home') { e.preventDefault(); if (v.length) v[0].focus(); }
        else if (e.key === 'End') { e.preventDefault(); if (v.length) v[v.length - 1].focus(); }
        else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); if (i > -1) choose(v[i]); }
        else if (e.key === 'Escape') { e.preventDefault(); api.open(false); btn.focus({ preventScroll: true }); }
        else if (e.key === 'Tab') api.open(false);
      });
      document.addEventListener('click', function (e) {
        if (!root.contains(e.target)) api.open(false);
      });
      return api;
    };

    var setPlaylist = function (html) {
      listBox.innerHTML = html;
      tracks = [].slice.call(root.querySelectorAll(TRACK));
      marker = null; current = -1; order = [];   /* قبل أي خروج مبكر: لا يبقى مؤشر قديم على قائمة استُبدلت */
      if (!tracks.length) { updateNav(); return; }
      tracks.forEach(function (t) {
        var s = readSaved(t.getAttribute('data-id'));
        if (s && s.r > 0) t.style.setProperty('--p', s.r);
      });
      buildOrder();
      applyOrderToDom();
      var box = root.querySelector('.ep-scroll');
      if (box) box.scrollTo({ top: 0 });
      var want = restoreId ? indexOfId(restoreId) : -1;
      restoreId = '';
      if (audio.paused) load(want > -1 ? want : order[0], false);   // لا شيء يعمل: جهّز السورة المستعادة أو أول سورة دون تشغيل
      else updateNav();
      changed();
    };
    var restoreId = '', lists = {};   /* القوائم التي جُلبت: الرجوع إلى قارئ سبق اختياره بلا طلب جديد */
    /* تحميل سور القارئ المختار بالنوع المختار (النوع يُرسل فقط حين تكون قائمة النوع ظاهرة) */
    var load2 = function () {
      var r = names.selected();
      if (!r) return;
      var my = ++reqId;
      if (msg) msg.hidden = true;
      var url = dd.getAttribute('data-ajax') + '?action=sada_mushaf_list&term=' + encodeURIComponent(r.getAttribute('data-term'));
      var ts = (typeRoot && !typeRoot.hidden) ? types.selected() : null;
      if (ts) url += '&type=' + encodeURIComponent(ts.getAttribute('data-type'));
      if (lists[url]) { setPlaylist(lists[url]); return; }
      fetch(url, { credentials: 'same-origin' })
        .then(function (res) { if (!res.ok) throw new Error('http'); return res.text(); })
        .then(function (html) { lists[url] = html; if (my === reqId) setPlaylist(html); })
        .catch(function () {
          if (my !== reqId) return;
          if (msg) { msg.textContent = 'تعذّر تحميل قائمة هذا المصحف، حاول مرة أخرى.'; msg.hidden = false; }
        });
    };
    /* بعد اختيار قارئ: تُظهر قائمة النوع أنواعه فقط، ويبقى النوع الحالي إن كان عنده وإلا أول نوع */
    var syncTypes = function (o) {
      if (!typeRoot) return;
      var list = (o.getAttribute('data-types') || '').split(',').filter(Boolean);
      types.all().forEach(function (x) { x.hidden = list.indexOf(x.getAttribute('data-type')) < 0; });
      var cur = types.selected();
      if (!cur || cur.hidden) { var f = types.vis()[0]; if (f) types.select(f); }
      typeRoot.hidden = !list.length || (list.length === 1 && list[0] === 'none');   /* قارئ بلا أنواع محددة: لا حاجة للقائمة */
    };
    var names = makeDd(nameRoot, function (o) { names.select(o); syncTypes(o); rememberChoice(); load2(); });
    var types = typeRoot ? makeDd(typeRoot, function (o) { types.select(o); rememberChoice(); load2(); }) : null;

    /* آخر سورة استمع إليها الزائر لقارئ أو نوع غير المعروض: نختارهما ونجلب قائمتهما ثم نجهّز السورة عند موضع توقفها */
    if (last && last.term && ri < 0) {
      var ro = nameRoot.querySelector('[data-term="' + String(last.term).replace(/\D/g, '') + '"]');
      if (ro) {
        var cur = names.selected();
        if (ro !== cur) { names.select(ro); syncTypes(ro); }
        if (last.type && types && !typeRoot.hidden) {
          var to = typeRoot.querySelector('[data-type="' + String(last.type).replace(/[^a-z]/g, '') + '"]');
          if (to && !to.hidden) types.select(to);
        }
        restoreId = String(last.id);
        load2();
      }
    }
  }

  /* زر «ابدأ الاستماع»: ينزل إلى القائمة ويشغّل الحلقة الجاهزة في المشغّل */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-sada-start]');
    if (!b || !root.contains(b)) return;
    if (current > -1 && !embedded && audio.paused) { loading(true); play(); }
  });
  return me;
  }

  /* ---------- الصفحة المعروضة ---------- */
  var B = document.body, sw = document.querySelector('.rn-sw'), first = document.querySelector('main');
  var modern = !!(sw && first && first.querySelector('.rn-m'));
  var shown = { path: location.pathname, root: modern ? first : document };
  shown.api = boot(shown.root);

  /* ---------- التنقل بين الإذاعة والمصحف بلا إعادة تحميل، فلا ينقطع الصوت ----------
     للشكل الجديد وحده. الصفحة التي تركها الزائر تبقى كما هي (قائمتها ومشغّلها وموضعها) وصوتها يعمل، وتعود فورًا عند الرجوع إليها.
     وفي الصفحة الأخرى سطر صغير أسفل القائمة فيه اسم ما يُذاع وزر إيقافه.
     لا يعمل داخل إطار: تطبيق وقار له مشغّله الذي لا ينقطع. وعند أي خلل تُفتح الصفحة فتحًا عاديًا. */
  if (!modern || window.self !== window.top || !window.fetch || !window.DOMParser || !window.URL || !history.pushState) return;
  var DYN = /^(rn-on|rn-slim|rn-sc|rn-mini-on|has-dock)$/, views = {}, busy = '';
  function statics(c) { return (c || '').split(/\s+/).filter(function (x) { return x && !DYN.test(x); }); }
  shown.cls = statics((document.body.getAttribute('class'))); shown.title = document.title; shown.sw = sw;
  views[shown.path] = shown;
  function known(p) { return [].some.call(document.querySelectorAll('.rn-sw a'), function (a) { return a.pathname === p; }); }

  var mini = document.createElement('div');
  mini.className = 'rn-mini';
  mini.setAttribute('role', 'group');
  mini.setAttribute('aria-label', 'يُذاع الآن');
  mini.innerHTML = '<button type="button" class="ctl main rn-mini-go"></button><button type="button" class="rn-mini-t"><small>يُذاع الآن</small><b></b></button><button type="button" class="ctl rn-mini-x" aria-label="إيقاف وإغلاق">✕</button>';
  mini.children[0].innerHTML = document.querySelector('#dock .ctl.main') ? document.querySelector('#dock .ctl.main').innerHTML : '';
  mini.children[0].addEventListener('click', function () { if (S.mini) S.mini.toggle(); });
  mini.children[1].addEventListener('click', function () { for (var p in views) if (views[p].api && views[p].api === S.mini) { go(views[p].path, true); return; } });
  mini.children[2].addEventListener('click', function () { var o = S.mini; S.mini = null; if (o) o.quiet(); S.paint(); });
  S.paint = function () {
    var o = S.mini, box = shown.root.querySelector('.rn-pn');
    B.classList.toggle('rn-mini-on', !!(o && box && o !== shown.api));
    if (!o || !box || o === shown.api) { if (mini.parentNode) mini.parentNode.removeChild(mini); return; }
    var t = o.title(), b = mini.querySelector('b'), on = !o.audio.paused;
    if (b.textContent !== t) b.textContent = t;
    mini.children[1].setAttribute('aria-label', 'العودة إلى: ' + t);
    mini.children[0].setAttribute('aria-label', on ? 'إيقاف مؤقت' : 'تشغيل');
    mini.classList.toggle('is-playing', on);
    if (mini.parentNode !== box) box.appendChild(mini);
  };

  function show(v, push) {
    var old = shown, box = old.root.querySelector('.ep-scroll'), focus = old.sw.contains(document.activeElement);
    if (old.api) {
      old.top = box ? box.scrollTop : 0;
      old.was = old.api.at();
      /* الصوت يبقى في الصفحة: المتصفح يوقف أي صوت يُنزع منها. والنقل في اللحظة نفسها لا يوقفه */
      if (old.root.contains(old.api.audio)) { old.api.audio.removeAttribute('id'); B.appendChild(old.api.audio); }
      if (S.owner === old.api && !old.api.audio.paused) S.mini = old.api;
    }
    shown = v;
    old.root.parentNode.replaceChild(v.root, old.root);
    old.sw.parentNode.replaceChild(v.sw, old.sw);
    ['rn-on', 'rn-slim', 'rn-sc', 'has-dock'].concat(old.cls).forEach(function (c) { B.classList.remove(c); });
    v.cls.forEach(function (c) { B.classList.add(c); });
    document.title = v.title;
    if (push) history.pushState({ sadaView: v.path }, '', v.path);
    /* «تحرير الصفحة» في شريط المدير يخص الصفحة الأولى */
    var ed = document.getElementById('wp-admin-bar-edit');
    if (ed) ed.style.display = v === views[first0] ? '' : 'none';
    window.scrollTo(0, 0);
    if (!v.api) {
      v.api = boot(v.root);
      if (window.sadaRn) window.sadaRn(v.root, v.api.audio);
    } else {
      if (S.mini === v.api) S.mini = null;
      var b = v.root.querySelector('.ep-scroll');
      if (b) b.scrollTop = v.top || 0;
      v.api.back(v.was);
      v.root.dispatchEvent(new CustomEvent('sada:back'));
    }
    S.paint();
    if (focus) { var a = v.sw.querySelector('[aria-current]'); if (a) a.focus({ preventScroll: true }); }
  }
  var first0 = shown.path;
  function go(path, push) {
    if (path === shown.path) { busy = ''; return; }
    [].forEach.call(document.querySelectorAll('.rn-sw .is-wait'), function (a) { a.classList.remove('is-wait'); });
    if (views[path]) { busy = ''; show(views[path], push); return; }
    if (busy === path) return;
    busy = path;
    [].forEach.call(document.querySelectorAll('.rn-sw a'), function (a) { a.classList.toggle('is-wait', a.pathname === path); });   /* الاتصال بطيء: يرى الزائر أن ضغطته وصلت */
    var late = setTimeout(function () { if (busy === path) leave(); }, 8000);
    function leave() { busy = 'x'; location.href = path; }
    fetch(path, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok || new URL(r.url, location.href).pathname !== path) throw 0;
      return r.text();
    }).then(function (h) {
      clearTimeout(late);
      if (busy !== path) return;
      var d = new DOMParser().parseFromString(h, 'text/html'), m = d.querySelector('main'), n = d.querySelector('.rn-sw');
      if (!m || !n || !m.querySelector('.rn-m #sadaAudio') || !m.querySelector('[data-track="1"]')) throw 0;
      busy = '';
      [].forEach.call(document.querySelectorAll('.rn-sw .is-wait'), function (a) { a.classList.remove('is-wait'); });
      views[path] = { path: path, root: document.importNode(m, true), sw: document.importNode(n, true), title: d.title, cls: statics(d.body.getAttribute('class')) };
      show(views[path], push);
    }).catch(function () { clearTimeout(late); if (busy === path) leave(); });
  }
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest('a[href]');
    if (!a || a.target && a.target !== '_self' || a.hasAttribute('download') || a.origin !== location.origin || a.search || a.hash || !known(a.pathname)) return;
    /* رابط الصفحة نفسها (الشعار مثلًا) والصوت يعمل: لا يُعاد تحميلها فينقطع */
    if (a.pathname === shown.path) { if (S.owner && !S.owner.audio.paused) { e.preventDefault(); window.scrollTo(0, 0); } return; }
    e.preventDefault();
    go(a.pathname, true);
  });
  window.addEventListener('popstate', function () {
    var p = location.pathname;
    if (p === shown.path) { busy = ''; return; }
    if (known(p)) go(p, false); else location.reload();
  });
})();

/* الشكل الجديد (inc/modern.php): الموجة، والبحث، وطيّ المشغّل على الجوال، ومسطرة الأرقام، ومؤقت النوم. التشغيل كله في main.js */
(function () {
  'use strict';
  var B = document.body, P = window.sadaPlayer || {};
  function each(l, f) { [].forEach.call(l, f); }
  function phone() { return innerWidth <= 900 && !(innerWidth >= 600 && innerHeight <= 560); }

  function sc() { var on = scrollY > 8; if (B.classList.contains('rn-sc') !== on) B.classList.toggle('rn-sc', on); }   /* خلفية الترويسة بعد نزول الصفحة فقط */
  addEventListener('scroll', sc, { passive: true }); sc();

  /* ---------- مؤقت النوم: واحد للصفحتين، فيبقى عند التنقل بينهما ----------
     يوقف ما يُسمع الآن بعد المدة المختارة، أو عند نهاية المقطع الجاري */
  var until = 0, naps = [];
  function paintNaps() { naps.forEach(function (f) { f(); }); }
  function left() { return until ? Math.max(1, Math.ceil((until - Date.now()) / 60000)) : 0; }
  P.nap = function () {
    if (!until || Date.now() < until) return;
    until = 0;
    if (P.owner) P.owner.audio.pause();
    paintNaps();
  };
  P.onEnd = paintNaps;
  setInterval(function () { if (until) { P.nap(); paintNaps(); } }, 5000);
  function setNap(v) {
    P.end = v === 'end';
    until = +v > 0 ? Date.now() + v * 60000 : 0;
    paintNaps();
  }

  /* ---------- شدة الصوت الجاري: [العامة، المنخفض، الأوسط، الحاد] من 0 إلى 1، أو null إن لم يسمح المتصفح ----------
     تُقرأ من نسخة جانبية (captureStream)، فالصوت المسموع لا يمرّ من هنا ولا يتأثر، والشاشة مغلقة لا يعمل منها شيء.
     وما لا يدعمها (الآيفون وفايرفوكس) تبقى موجته كما كانت: ربطها هناك يمرّر الصوت كله من هنا فيقف عند قفل الشاشة. */
  var AC = window.AudioContext || window.webkitAudioContext, ctx = null;
  function ear(audio) {
    if (!audio || audio.wq || !AC || !audio.captureStream) return function () { return null; };
    var an = null, node = null, track = null, dead = false, from = '', T, F, peak = .05, zero = 0;
    function plug() {
      if (dead || audio.wq || audio.paused || document.hidden) return;
      try {
        var t = track;
        if (from !== audio.currentSrc || !t || t.readyState === 'ended') {   /* لكل مقطع مساره، والقديم قد يبقى في القائمة قليلًا */
          t = audio.captureStream().getAudioTracks().filter(function (x) { return x.readyState === 'live' && x !== track; }).pop();
          if (!t) return;
        }
        if (!ctx) ctx = new AC();
        if (ctx.state !== 'running') ctx.resume();
        if (t === track) return;
        if (node) node.disconnect();
        if (!an) { an = ctx.createAnalyser(); an.fftSize = 1024; an.smoothingTimeConstant = .5; T = new Uint8Array(an.fftSize); F = new Uint8Array(an.frequencyBinCount); }
        node = ctx.createMediaStreamSource(new MediaStream([t]));
        node.connect(an);
        track = t; from = audio.currentSrc; zero = 0; peak = .05;
      } catch (e) { dead = true; }
    }
    audio.addEventListener('playing', plug);
    document.addEventListener('visibilitychange', function () { if (document.hidden) { if (ctx && ctx.state === 'running') ctx.suspend(); } else plug(); });
    function band(a, b) { var s = 0, w = ctx.sampleRate / an.fftSize, i = Math.max(1, Math.round(a / w)), e = Math.round(b / w), n = e - i; for (; i < e; i++) s += F[i]; return s / n / 255; }
    return function (dt) {
      if (!dead && !audio.paused && audio.readyState > 2 && (!track || from !== audio.currentSrc || track.readyState === 'ended')) plug();   /* مقطع جديد له مسار جديد */
      if (dead || !track || from !== audio.currentSrc || !ctx || ctx.state !== 'running' || zero > 4) return null;
      an.getByteTimeDomainData(T);
      for (var i = 0, s = 0; i < T.length; i++) { var x = (T[i] - 128) / 128; s += x * x; }
      s = Math.sqrt(s / T.length);
      zero = s > 0 ? 0 : zero + dt;   /* صفر تام ثواني متصلة: المتصفح يحجب القراءة لا صمت في المقطع */
      peak = Math.max(s, peak - peak * dt * .06, .05);   /* مقطع مسجّل خافتًا تظهر حركته كغيره */
      an.getByteFrequencyData(F);
      return [Math.min(1, Math.pow(s / peak, .8)), band(80, 400), band(400, 1600), band(1600, 5000)];
    };
  }

  function init(root, audio) {
  var box = root.querySelector('.rn-m .ep-scroll'), list = box && box.querySelector('.episodes');
  var stage = root.querySelector('#rnStage');
  if (!stage) return;

  /* ---------- أول تشغيل: يحلّ المشغّل محل كلمة الترحيب ---------- */
  function wake() { stage.classList.remove('rn-idle'); }
  /* صفحة جاءت بالتنقل بلا إعادة تحميل: ما يفعله السطر الذي في inc/modern.php عند الفتح العادي */
  try { var was = JSON.parse(localStorage.getItem('sada:last:' + (B.classList.contains('mushaf-mode') ? 'q' : 'r'))); if (was && was.id) wake(); } catch (e) {}
  if (!stage.querySelector('.rn-start')) wake();
  if (audio) audio.addEventListener('play', wake);
  root.addEventListener('click', function (e) { if (e.target.closest('.ep[data-track],[data-sada-start]') && !e.target.closest('.dl')) wake(); });

  /* ---------- زر مؤقت النوم وقائمته ---------- */
  var slp = root.querySelector('#rnSleep'), menu = root.querySelector('#rnNaps');
  if (slp && menu) {
    var opts = [].slice.call(menu.querySelectorAll('[data-nap]')), picked = '';
    var open = function (on) {
      if (menu.hidden === !on) return;
      menu.hidden = !on;
      slp.setAttribute('aria-expanded', on ? 'true' : 'false');
      if (on) (menu.querySelector('[aria-checked="true"]') || opts[0]).focus({ preventScroll: true });
    };
    var paintNap = function () {
      var m = left(), on = !!(m || P.end), say = m ? 'مؤقت النوم: يتوقف الصوت بعد ' + m + ' دقيقة' : P.end ? 'مؤقت النوم: يتوقف الصوت عند نهاية المقطع' : 'مؤقت النوم';
      if (!on) picked = ''; else if (P.end) picked = 'end'; else if (P.napFor) picked = P.napFor;
      slp.querySelector('span').textContent = m || '';
      slp.setAttribute('aria-pressed', on ? 'true' : 'false');
      slp.classList.toggle('is-end', !!P.end);
      slp.setAttribute('aria-label', say); slp.title = say;
      opts.forEach(function (o) {
        var v = o.getAttribute('data-nap');
        if (v === '0') o.hidden = !on; else o.setAttribute('aria-checked', v === picked ? 'true' : 'false');
      });
    };
    naps.push(paintNap);
    slp.addEventListener('click', function () { open(menu.hidden); });
    menu.addEventListener('click', function (e) {
      var o = e.target.closest('[data-nap]');
      if (!o) return;
      P.napFor = o.getAttribute('data-nap');
      setNap(P.napFor);
      open(false);
      slp.focus({ preventScroll: true });
    });
    menu.addEventListener('keydown', function (e) {
      var v = opts.filter(function (o) { return !o.hidden; }), i = v.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); v[(i + 1) % v.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); v[(i - 1 + v.length) % v.length].focus(); }
      else if (e.key === 'Escape') { e.preventDefault(); open(false); slp.focus({ preventScroll: true }); }
      else if (e.key === 'Tab') open(false);
    });
    document.addEventListener('click', function (e) { if (!menu.hidden && !e.target.closest('.rn-nap')) open(false); });
    root.addEventListener('sada:back', function () { open(false); paintNap(); });
    paintNap();
  }
  if (!box || !list) return;

  /* ---------- البحث ---------- */
  var find = root.querySelector('#rnFind'), none = root.querySelector('#rnNone');
  function norm(s) {
    return (s || '').replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/ؤ/g, 'و').replace(/ئ/g, 'ي')
      .replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; }).toLowerCase().replace(/\s+/g, ' ').trim();
  }
  function search() {
    if (acts.length) unbind();
    var q = norm(find && find.value).replace(/^سوره /, ''), n = 0;
    each(list.querySelectorAll('.ep'), function (e) {
      var b = e.querySelector('.play'), no = b && b.getAttribute('data-n');
      var ok = !q || (/^\d+$/.test(q) && no ? no.indexOf(q) === 0 : norm(e.getAttribute('data-title') || e.textContent).indexOf(q) > -1);
      e.classList.toggle('rn-x', !ok);
      if (ok && !e.hidden) n++;
    });
    if (none) none.hidden = n > 0 || !q;
    if (pn) { room(); keep(); }
    rail();
  }
  if (find) find.addEventListener('input', function () { search(); box.scrollTop = D - y; fold(); });

  /* ---------- مسطرة أرقام السور ---------- */
  var R = root.querySelector('#rnRail'), marks = [1, 10, 20, 30, 40, 50, 60, 70, 80, 90, 100, 114], nums = [];
  function rail() {
    if (!R) return;
    nums = [];
    each(list.querySelectorAll('.play[data-n]'), function (b) { nums.push({ n: +b.getAttribute('data-n'), e: b.closest('.ep') }); });
    var on = nums.length > 100 && !(find && norm(find.value));   /* لمصحف كامل، وبلا بحث */
    R.classList.toggle('is-on', on);
    if (on && !R.children.length) R.innerHTML = marks.map(function (n) { return '<span>' + n + '</span>'; }).join('');
    if (D) { unbind(); collect(); draw(); }
    if (on) mark();
  }
  function topOf(e) { return e.getBoundingClientRect().top - box.getBoundingClientRect().top + box.scrollTop; }
  function mark() {
    if (!R || !R.classList.contains('is-on')) return;
    var r = box.getBoundingClientRect(), hit = document.elementFromPoint(r.right - 40, r.top + y + 40), e = hit && hit.closest('.ep'), b = e && e.querySelector('.play[data-n]');
    if (!b) return;
    var n = +b.getAttribute('data-n') + 1, k = 0;
    marks.forEach(function (m, i) { if (m <= n) k = i; });
    if (box.scrollTop + box.clientHeight >= box.scrollHeight - 2) k = marks.length - 1;
    each(R.children, function (s, i) { s.className = i === k ? 'cur' : ''; });
  }
  var held = false, D = 0, y = 0;   /* طول ما ينطوي من المشغّل، وما بقي منه مفتوحًا الآن */
  if (R) {
    var go = function (e) {
      var b = R.getBoundingClientRect(), p = Math.max(0, Math.min(1, (e.clientY - b.top - 7) / (b.height - y - 14))) * 11, i = Math.min(10, Math.floor(p));
      var n = Math.round(marks[i] + (marks[i + 1] - marks[i]) * (p - i)), best = null;
      nums.forEach(function (x) { if (!best || Math.abs(x.n - n) < Math.abs(best.n - n)) best = x; });
      if (best) box.scrollTop = Math.max(D - y, topOf(best.e) - y - 14);
    };
    R.addEventListener('pointerdown', function (e) { unbind(); held = true; try { R.setPointerCapture(e.pointerId); } catch (x) {} go(e); });
    R.addEventListener('pointermove', function (e) { if (held) go(e); });
    ['pointerup', 'pointercancel'].forEach(function (x) { R.addEventListener(x, function () { held = false; }); });
  }

  /* ---------- الجوال: المشغّل ينكمش مع الإصبع إلى سطر، ويعود مع الإصبع عند أول القائمة ----------
     لوح القائمة ممدود من البداية إلى مكانه الأعلى، وحافته الظاهرة تنزل عنه بمقدار y (من D: المشغّل كامل، إلى 0: سطر).
     فلا يتغير مقاس شيء أثناء الحركة، والقائمة تتحرك بقدر الإصبع تمامًا. وتحريكها بغير يد الزائر لا يطوي شيئًا.
     وحين يحرّك الزائر القائمة تُربط أجزاء المشغّل بموضعها نفسه (bind: ScrollTimeline)، فيحرّكهما الهاتف معًا في اللقطة الواحدة
     بلا انتظار لهذا الملف. واندفاع القائمة بعد رفع الإصبع لا يُمسّ. وإن كان سيقف في منتصف الطي
     فالقائمة نفسها تكمل بنعومة إلى أحد الشكلين (settle). ولا يُستعمل scroll-snap هنا: يستبدل اندفاعها بحركة واحدة مصطنعة (خلل 4.4). وما لا يدعم ذلك يُرسم من هنا (paint). */
  var pn = box.closest('.rn-pn'), S = root.querySelector('#rnWave'), parts = [], F = 1, s0 = 0, way = 0, finger = false, hand = false, due = 0, idle = 0, anim = 0;
  var v = 0, chase = 0, seenAt = 0, fades = [], tracks = [], markAt = 0;   /* v: ما يُعرض من y، يلحق به بنعومة */
  var mk0 = stage.querySelector('.rn-mk'), base = null, bd = box.parentNode;
  var line = window.ScrollTimeline ? new ScrollTimeline({ source: box, axis: 'block' }) : null;
  var acts = [], org = 0, late = false, pace = 0, paceAt = 0, tried = false, flung = 0;   /* org: موضع القائمة الذي يبدأ عنده الطي */
  function pick(q) { return stage.querySelector(q); }
  function textBox(e) { var r = document.createRange(); r.selectNodeContents(e); return r.getBoundingClientRect(); }

  /* أين يقف كل جزء وهو كامل، وأين يقف في السطر المطوي */
  function measure() {
    if (finger && acts.length) { late = true; return; }   /* بعد أن يرفع إصبعه */
    unbind(); late = false; base = null;
    parts.forEach(function (p) { p.e.style.transform = ''; });
    parts = [];
    var on = phone() && stage.offsetHeight > 0, d0 = D, seen = box.scrollTop + y - D, idleNow = stage.classList.contains('rn-idle');
    var low = stage.offsetTop + 66;   /* أسفل السطر المطوي */
    D = on ? Math.max(0, Math.round(stage.offsetTop + stage.offsetHeight - low)) : 0;
    y = d0 ? Math.min(D, y >= d0 - 1 ? D : y / d0 * D) : D;
    pn.style.marginTop = D ? -D + 'px' : '';
    box.style.paddingTop = D ? 'calc(8px + ' + D + 'px)' : '';
    if (D) {
      var o = stage.parentNode.getBoundingClientRect(), W = o.width, side = Math.max(16, (W - 640) / 2 + 16), mid = stage.offsetTop + 30;
      var put = function (e, r, k, x, cy) { parts.push({ e: e, k: k, x: x - (r.left - o.left + r.width / 2), y: cy - (r.top - o.top + r.height / 2) }); };
      var mk = pick('.rn-mk'), m = mk.getBoundingClientRect(), km = 50 / (m.height || 50), right = W - side - m.width * km - 10, l = side;
      put(mk, m, km, W - side - m.width * km / 2, mid);
      base = { x: m.left - o.left + m.width / 2, y: m.top - o.top + m.height / 2 - stage.offsetTop };
      var b = pick(idleNow ? '.rn-start' : '.ctl.main'), r = b && b.getBoundingClientRect();
      if (r && r.width) { var kb = Math.min(1, (idleNow ? 46 : 50) / r.height); put(b, r, kb, side + r.width * kb / 2, mid); l = side + r.width * kb + 12; }
      (idleNow ? [['.rn-hello h1', 0, .5]] : [['.dock-title', -13, .74], ['.dock-sub', 14, .92]]).forEach(function (t) {
        var e = pick(t[0]), x = e && textBox(e), bx = e && e.getBoundingClientRect();
        if (!x || !x.width) return;
        var w = Math.min(x.width, bx.width), k = Math.min(t[2], Math.max(40, right - l) / w);
        put(e, bx, k, right - w * k / 2, mid + t[1]);
      });
    }
    room();
    if (d0 !== D) box.scrollTop = Math.max(0, seen - y + D);   /* المعروض من القائمة لا يتزحزح */
    fades = [].slice.call(stage.querySelectorAll('.dock-seek,.ctl.speed,.rn-nap,.dock-ctrl .ctl:not(.main),.rn-hello p,.rn-hello .tag,.dock-embed'));
    collect();
    keep();
    paint(true);
  }
  /* قائمة قصيرة يجب أن تبقى قادرة على بلوغ موضعها تحت السطر المطوي */
  function room() {
    var e = list.lastElementChild, h = box.clientHeight, empty = none && !none.hidden;
    while (e && !e.offsetHeight) e = e.previousElementSibling;
    var n = 28 + (e ? e.getBoundingClientRect().bottom - list.getBoundingClientRect().top : 0);
    list.style.minHeight = D && !empty ? (n + D > h || y < D ? h - 28 : 0) + 'px' : '';
    if (none) none.style.minHeight = D && empty && y < D ? h - 28 + 'px' : '';
  }
  function keep() { if (D && box.scrollTop < D - y - .5) box.scrollTop = Math.ceil(D - y); s0 = box.scrollTop; }
  /* القائمة يحرّكها الهاتف نفسه، وخبر موضعها يصل متقطعًا. فالمشغّل لا يقفز إليه، بل يلحق به في كل لقطة */
  function paint(now) {
    box.sadaLid = y;
    if (now === true || matchMedia('(prefers-reduced-motion:reduce)').matches) { cancelAnimationFrame(chase); chase = 0; v = y; draw(); return; }
    if (chase || v === y) return;
    seenAt = performance.now();
    chase = requestAnimationFrame(function go(t) {
      var ms = Math.max(8, Math.min(50, t - seenAt)); seenAt = t;
      v += (y - v) * (1 - Math.exp(-ms / 55));
      if (Math.abs(y - v) < .4) v = y;
      draw();
      chase = v !== y && root.isConnected ? requestAnimationFrame(go) : 0;
    });
  }
  /* كل ما يتحرك مع الطي: العنصر، والخاصية، وقيمتها عند المتبقي v من المشغّل */
  function collect() {
    var down = function (v) { return v ? 'translateY(' + v.toFixed(2) + 'px)' : 'none'; }, fade = function (k) { return function (v) { return D ? Math.max(0, 1 - (1 - v / D) * k).toFixed(3) : '1'; }; };
    var add = function (e, k, f, n) { tracks.push({ e: e, k: k, f: f, n: n || 1 }); };
    tracks.forEach(function (t) { t.e.style[t.k] = ''; });
    tracks = [];
    if (!D) return;
    each(pn.querySelectorAll('.rn-bk,.rn-gl,.rn-top'), function (e) { add(e, 'transform', down); });
    add(bd, 'transform', down);                                       /* إطار القائمة ينزل مع اللوح فيقصّها عند حافته */
    add(box, 'transform', function (v) { return down(-v); });         /* وهي ترتفع بالقدر نفسه فتبقى في مكانها */
    if (R && R.classList.contains('is-on')) each(R.children, function (e, i) { add(e, 'transform', function (v) { return down(-v * i / (R.children.length - 1)); }); });
    parts.forEach(function (a) {
      add(a.e, 'transform', function (v) {
        var p = D ? 1 - v / D : 0, q = a.e === mk0 ? 1 - Math.pow(1 - p, 1.9) : p;   /* الشعار يسبق فلا يلامس العنوان */
        return 'translate(' + (a.x * q).toFixed(2) + 'px,' + (a.y * q).toFixed(2) + 'px) scale(' + (1 + (a.k - 1) * q).toFixed(4) + ')';
      }, a.e === mk0 ? 10 : 1);
    });
    fades.forEach(function (e) { add(e, 'opacity', fade(2.2), 11); });
    if (S) add(S, 'opacity', fade(3.3), 10);
  }
  function draw() {
    var p = D ? 1 - v / D : 0;
    F = Math.max(0, 1 - p * 2.2);
    tracks.forEach(function (t) { t.e.style[t.k] = p || t.e === bd || t.e === box ? t.f(v) : t.k === 'opacity' ? '' : t.f(v); });
    if (root.isConnected && B.classList.contains('rn-slim') !== !F) B.classList.toggle('rn-slim', !F);
  }
  /* يد الزائر على القائمة: اربط كل جزء بموضعها. الطي بين org وorg + D، وما قبله مشغّل كامل وما بعده سطر */
  function bind() {
    if (!line || !D || acts.length || held || scrollY > 1) return;
    cancelAnimationFrame(chase); chase = 0;
    org = y <= 0 ? 0 : Math.max(0, s0 - (D - y));
    var opt = { timeline: line, fill: 'both', rangeStart: org + 'px', rangeEnd: org + D + 'px' };
    try {
      acts = tracks.map(function (t) {
        var k = [], i, o;
        for (i = 0; i <= t.n; i++) { o = { offset: i / t.n }; o[t.k] = t.f(D * (1 - i / t.n)); k.push(o); }
        return t.e.animate(k, opt);
      });
    } catch (x) { line = null; unbind(); return; }
    tried = false;
  }
  /* يكمل في اتجاه الإصبع: ربع الطريق نزولًا يكفي ليطوي، ونحو ثلثه صعودًا ليفتح */
  function goal() { return y / D > (way > 0 ? .75 : .3) ? 'open' : 'shut'; }
  function where() { return Math.max(0, Math.min(D, D - (Math.max(0, box.scrollTop) - org))); }
  function unbind() {
    if (!acts.length) return;
    var a = acts; acts = [];
    y = v = where(); if (y < .5) y = v = 0; if (y > D - .5) y = v = D;
    s0 = box.scrollTop; box.sadaLid = y;
    draw();
    a.forEach(function (x) { x.cancel(); });
  }
  /* y بعد حركة القائمة: ينقص بقدر النزول، ولا يزيد إلا حين يصل أول القائمة إلى حافته */
  function fold(now) {
    var s = Math.max(0, box.scrollTop), d = s - s0;
    s0 = s;
    if (d) { var tm = performance.now(), gp = tm - paceAt; pace = gp > 120 ? 0 : .6 * d / Math.max(8, gp) + .4 * pace; paceAt = tm; }   /* سرعة القائمة الآن */
    if (acts.length) { v = y = box.sadaLid = where(); F = D ? Math.max(0, 1 - (1 - y / D) * 2.2) : 1; if (d) way = d;
      if (d && !finger && !tried && y > 0 && y < D && Math.abs(pace) * 300 < (way > 0 ? y : D - y)) settle();   /* اندفاعه يوشك أن يقف في المنتصف: يكمل قبل أن يقف */
      return; }
    if (!D || held) return;
    if (d) way = d;
    var to = Math.min(D, Math.max(hand && !anim && d > 0 ? y - d : y, D - s, 0));
    if (to !== y) { y = to; paint(now); }
  }
  /* رفع الزائر إصبعه في منتصف الطريق: يكمل بنعومة إلى الأقرب في اتجاهه */
  function settle() {
    if (!root.isConnected || !D || finger || held) return;
    /* وقفت القائمة والمشغّل في منتصف الطريق: يكملها الهاتف نفسه بحركته الناعمة، والمشغّل مربوط بها */
    if (acts.length && !tried && y > 0 && y < D && scrollY <= 1 && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
      tried = true;
      box.scrollTo({ top: goal() === 'open' ? org : org + D, behavior: 'smooth' });
      rest();
      return;
    }
    unbind();
    if (late) measure();
    hand = false;
    if (y <= 0 || y >= D) return;
    var from = y, to = y / D > (way > 0 ? .75 : .3) + (direct ? way > 0 ? .13 : -.2 : 0) ? D : 0, tied = box.scrollTop <= D - y + 1.5, t0 = 0;
    var calmly = matchMedia('(prefers-reduced-motion:reduce)').matches ? 1 : 220 + 200 * Math.abs(to - y) / D;
    if (direct && calmly > 1 && flung * (from - to) > 0) calmly = Math.max(170, Math.min(calmly, 3 * Math.abs(to - from) / Math.abs(flung)));   /* يبدأ بسرعة الإصبع نفسها فلا تتغير السرعة عند رفعه */
    cancelAnimationFrame(anim);
    anim = requestAnimationFrame(function go(t) {
      t0 = t0 || t;
      var q = Math.min(1, (t - t0) / calmly), e = direct ? 1 - Math.pow(1 - q, 3) : q * q * (3 - 2 * q);   /* من سحب المشغّل نفسه: يكمل بسرعة إصبعه */
      y = q < 1 ? from + (to - from) * e : to;
      if (tied || box.scrollTop < D - y) box.scrollTop = D - y;
      s0 = box.scrollTop;
      paint(true);
      anim = q < 1 ? requestAnimationFrame(go) : 0;
    });
  }
  function rest() { clearTimeout(idle); idle = setTimeout(settle, 90); }
  function grab() { hand = true; cancelAnimationFrame(anim); cancelAnimationFrame(glide); anim = 0; }   /* لا يُقرأ موضع القائمة هنا: عجلة الفأرة تحرّكها قبل أن يصل خبرها */
  ['wheel', 'keydown', 'pointerdown'].forEach(function (x) { box.addEventListener(x, function () { grab(); if (x !== 'pointerdown') bind(); rest(); }, { passive: true }); });
  box.addEventListener('touchstart', function () { finger = true; direct = false; grab(); bind(); }, { passive: true });
  ['touchend', 'touchcancel'].forEach(function (x) { box.addEventListener(x, function (e) { if (e.touches.length) return; finger = false; if (performance.now() - paceAt > 60) settle(); else rest(); }, { passive: true }); });   /* رفعه وهو واقف: يكمل فورًا */
  box.addEventListener('scroll', function () {
    rest();
    if (due) return;
    due = requestAnimationFrame(function () { due = 0; fold(); if (!markAt) markAt = setTimeout(function () { markAt = 0; mark(); }, 120); });
  }, { passive: true });
  /* لا تُقفل القائمة أبدًا (overflow:hidden يبتلع اللمس كله على الهاتف فلا تنزل ولا تصعد). بدل ذلك:
     - السحب على المشغّل لأسفل يفتحه في مكانه أينما كانت القائمة، ولأعلى يطويه ثم يحرّك القائمة. ولا ينزّل الصفحة من تحته.
     - السحب على سطر التصنيفات والبحث يحرّك القائمة نفسها.
     - إن نزلت الصفحة إلى ما تحت القائمة فالصعود من فوق القائمة يعيد الصفحة أولًا، ثم تتحرك القائمة. وإن لم يعمل هذا بقي التمرير العادي */
  var drag = null, glide = 0, ours = false, direct = false;   /* direct: الإصبع على المشغّل نفسه، فتكفي سحبة قصيرة. ours: لمسة لا يجوز أن تُحسب سحبًا للتحديث */
  /* القائمة تبقى في موضعها والمشغّل ينزل فوقها، إلا في أولها فتنزل معه. ويعيد ما بقي من الحركة */
  function unlid(d) {
    var up = d < 0 ? Math.max(d, -scrollY) : 0, to, tied;
    if (up) { scrollBy(0, up); d -= up; }
    if (!d) return 0;
    to = Math.max(0, Math.min(D, y - d)); tied = box.scrollTop <= D - y + 1.5;
    if (to === y) return d < 0 ? 0 : d;
    way = d; d -= y - to; y = to;
    if (tied || box.scrollTop < D - y) box.scrollTop = Math.ceil(D - y);
    s0 = box.scrollTop;
    paint(true);
    return d < 0 ? 0 : d;
  }
  function push(d) {
    var up = d < 0 ? Math.max(d, -scrollY) : 0;
    if (up) { scrollBy(0, up); d -= up; }
    if (!d) return;
    var end = box.scrollHeight - box.clientHeight, t = box.scrollTop, to = Math.max(0, Math.min(end, t + d));
    if (Math.abs(to - t) > .4) { box.scrollTop = to; fold(true); }
    else if (d > 0) scrollBy(0, d);
  }
  function hold(e, mine) {
    cancelAnimationFrame(glide);
    var q = e.touches[0];
    drag = e.touches.length === 1 && D && !e.target.closest('input[type=range],iframe,.rn-naps,.mushaf-dd-list') ? { x: q.clientX, y: q.clientY, at: e.timeStamp, v: 0, mine: mine, on: false } : null;
  }
  function pull(e) {
    if (!drag) return;
    var q = e.touches[0], d = drag.y - q.clientY;
    if (e.touches.length > 1) { drag = null; return; }
    if (!drag.on) {
      if (Math.abs(d) < 6) return;
      if (Math.abs(q.clientX - drag.x) > Math.abs(d) || (!drag.mine && (d > 0 || scrollY <= 1 || !e.cancelable))) { drag = null; return; }
      drag.on = true;
    }
    if (e.cancelable) e.preventDefault();
    drag.v = .7 * d / Math.max(4, e.timeStamp - drag.at) + .3 * drag.v;
    drag.y = q.clientY; drag.at = e.timeStamp;
    if (drag.lid && !(d = unlid(d))) return;
    push(d);
  }
  function release(e) {
    var v = drag && drag.on && e.type === 'touchend' && e.timeStamp - drag.at < 60 ? drag.v : 0, t0 = performance.now();
    flung = drag && drag.lid ? v : 0;
    if (drag && drag.lid && (v < 0 || y > 0)) v = 0;   /* سحب المشغّل نفسه: يكمله settle إلى الأقرب */
    drag = null;
    if (Math.abs(v) < .1 || matchMedia('(prefers-reduced-motion:reduce)').matches) return;
    glide = requestAnimationFrame(function go(t) {
      var ms = Math.min(40, Math.max(0, t - t0)); t0 = t;
      push(v * ms); v *= Math.pow(.997, ms);
      if (Math.abs(v) > .04 && root.isConnected) glide = requestAnimationFrame(go);
    });
  }
  var tops = [stage, pn.querySelector('.rn-top')].filter(Boolean);   /* ما فوق القائمة: المشغّل، وسطر التصنيفات أو القارئ والبحث */
  tops.forEach(function (el) { el.addEventListener('touchstart', function (e) {
    if (!D) return;
    finger = true; grab(); unbind(); hold(e, true); direct = el === stage; if (drag) drag.lid = direct;
    ours = box.scrollTop > 1 || scrollY > 1 || y < D;
    if (ours) e.stopPropagation();   /* داخل تطبيق وقار: ليس سحبًا للتحديث */
  }, { passive: true }); el.addEventListener('touchmove', function (e) { if (ours) e.stopPropagation(); pull(e); }, { passive: false }); });   /* والحركة أيضًا: التطبيق يتذكر موضع لمسة سابقة */
  box.addEventListener('touchstart', function (e) { hold(e, false); }, { passive: true });
  ['touchend', 'touchcancel'].forEach(function (x) {
    tops.forEach(function (el) { el.addEventListener(x, function (e) { if (e.touches.length) return; finger = false; release(e); if (direct && y > 0 && y < D) settle(); else rest(); }, { passive: true }); });
    box.addEventListener(x, function (e) { if (!e.touches.length) release(e); }, { passive: true });
  });
  function roll(e) { if (e.deltaY < 0 && scrollY > 1 && !e.ctrlKey) { e.preventDefault(); scrollBy(0, e.deltaMode ? e.deltaY * 30 : e.deltaY); } }
  /* يُصغى إليهما قبل التمرير ما دامت الصفحة نازلة فقط، فلا يبطئان القائمة في غير ذلك */
  var low = false;
  function lock() {
    var on = root.isConnected && D > 0 && scrollY > 1;
    if (on === low) return; low = on;
    box[on ? 'addEventListener' : 'removeEventListener']('touchmove', pull, { passive: false });
    box[on ? 'addEventListener' : 'removeEventListener']('wheel', roll, { passive: false });
  }
  addEventListener('scroll', lock, { passive: true });
  addEventListener('resize', function () { if (!root.isConnected) return; measure(); lock(); mark(); });
  if (window.ResizeObserver) new ResizeObserver(function () { if (root.isConnected) measure(); }).observe(stage);
  /* تغيّر ما فوق المشغّل (شريط تطبيق وقار ظهر أو أُغلق): يُقاس مرة واحدة بعد أن تستقر الحركة */
  if (window.ResizeObserver) { var sized = 0; new ResizeObserver(function () { clearTimeout(sized); sized = setTimeout(function () { if (root.isConnected) measure(); }, 160); }).observe(box); }
  if (window.MutationObserver && pick('.dock-info')) new MutationObserver(measure).observe(pick('.dock-info'), { childList: true, characterData: true, subtree: true });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(measure);
  root.addEventListener('sada:back', function () { hand = finger = false; measure(); lock(); mark(); });

  /* ---------- السحب يمينًا وشمالًا على القائمة ينقل بين التبويبات ----------
     القائمة المجاورة تدخل مع الإصبع من جهتها (التالي في التبويبات من اليسار)، ثم يُضغط تبويبها فعلًا بعد أن تستقر.
     الهاتف يتولى النزول والصعود وحده (touch-action)، ويتحرك ما في القائمة لا هي، فتبقى تحت الإصبع لسحبة تالية. */
  var cats = [].slice.call(root.querySelectorAll('.rn-top .cat[data-cat]')), sw = null, end = null;
  function side(i) {
    var p = document.createElement('div'), v = cats[i].getAttribute('data-cat'), n = Math.ceil(box.clientHeight / 60) + 1;
    p.className = 'episodes rn-side'; p.setAttribute('aria-hidden', 'true'); p.inert = true;
    each(list.querySelectorAll('.ep'), function (e) {
      if (!n || v && (e.getAttribute('data-cats') || '').split(' ').indexOf(v) < 0) return;
      n--; e = e.cloneNode(true); e.hidden = false; e.classList.remove('rn-x'); e.removeAttribute('data-track'); p.appendChild(e);
    });
    p.style.cssText = 'left:' + list.offsetLeft + 'px;width:' + list.offsetWidth + 'px';
    bd.appendChild(p);
    return p;
  }
  function slideTo(x) {
    var W = bd.clientWidth, d = x > 0 ? 1 : -1, i = sw.i + d;
    if (sw.d !== d) { if (sw.p) sw.p.remove(); sw.d = d; sw.p = cats[i] ? side(i) : null; }
    if (!sw.p) x = d * W * .18 * (1 - Math.exp(-Math.abs(x) / W * 2));   /* لا تبويب بعده: مقاومة خفيفة ثم يعود */
    sw.dx = x;
    list.style.translate = x + 'px';
    if (sw.p) sw.p.style.translate = x - d * W + 'px';
  }
  function dropSide(go) {
    var a = sw, W = bd.clientWidth, i = a.i + a.d, to, ms, o, moves;
    sw = null;
    go = go && a.p && a.dx * a.v >= 0 && (Math.abs(a.dx) > W * .22 || Math.abs(a.v) > .25) || go && a.p && Math.abs(a.dx) > W * .5;
    to = go ? a.d * W : 0;
    ms = matchMedia('(prefers-reduced-motion:reduce)').matches ? 1 : Math.max(170, Math.min(340, 2.4 * Math.abs(to - a.dx) / Math.max(.5, Math.abs(a.v))));
    if (go) cats.forEach(function (c, k) { c.setAttribute('aria-pressed', k === i ? 'true' : 'false'); });
    o = { duration: ms, easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'forwards' };
    moves = [list.animate([{ translate: a.dx + 'px' }, { translate: to + 'px' }], o)];
    if (a.p) moves.push(a.p.animate([{ translate: a.dx - a.d * W + 'px' }, { translate: to - a.d * W + 'px' }], o));
    end = function () {
      end = null; clearTimeout(late0);
      if (go) cats[i].click();
      list.style.translate = '';
      moves.forEach(function (m) { m.cancel(); });
      if (a.p) a.p.remove();
    };
    var late0 = setTimeout(function () { if (end) end(); }, ms + 20);
  }
  if (cats.length > 1 && box.animate && window.CSS && CSS.supports('translate', '1px') && CSS.supports('touch-action', 'pan-y')) {
    box.style.touchAction = 'pan-y pinch-zoom'; box.style.overflowX = 'hidden';
    box.addEventListener('touchstart', function (e) {
      var q = e.touches[0];
      if (sw && sw.on) dropSide(false);
      if (end) end();
      sw = e.touches.length === 1 && q.clientX > 20 && q.clientX < innerWidth - 20 ? { x: q.clientX, y: q.clientY, at: e.timeStamp, l: q.clientX, v: 0, dx: 0, d: 0, p: null, on: false } : null;   /* حافة الشاشة لزر الرجوع في الهاتف */
    }, { passive: true });
    box.addEventListener('touchmove', function (e) {
      if (!sw) return;
      var q = e.touches[0], x = q.clientX - sw.x, h = Math.abs(q.clientY - sw.y);
      if (!sw.on) {
        if (h > 8 && h * 1.3 > Math.abs(x)) { sw = null; return; }
        if (Math.abs(x) < 10) return;
        sw.on = true; sw.x += x > 0 ? 10 : -10; x = q.clientX - sw.x;   /* تبدأ من مكانها بلا قفزة */
        cats.forEach(function (c, k) { if (c.getAttribute('aria-pressed') === 'true') sw.i = k; });
        sw.i = sw.i || 0;
      }
      sw.v = .7 * (q.clientX - sw.l) / Math.max(4, e.timeStamp - sw.at) + .3 * sw.v; sw.l = q.clientX; sw.at = e.timeStamp;
      slideTo(x || .1);
    }, { passive: true });
    ['touchend', 'touchcancel'].forEach(function (x) { box.addEventListener(x, function (e) {
      if (!sw) return;
      if (!sw.on) { sw = null; return; }
      if (e.timeStamp - sw.at > 100) sw.v = 0;
      dropSide(x === 'touchend');
    }, { passive: true }); });
    root.addEventListener('sada:back', function () { if (end) end(); });
  }

  /* قائمة أخرى (تصنيف أو قارئ): بلا بحث قديم، ومن أولها، والمشغّل كما تركه الزائر */
  root.addEventListener('sada:list', function () { if (find) find.value = ''; search(); });
  measure();
  search();

  /* ---------- الموجة: أضواء متداخلة تخرج من منتصف الميكروفون. ومع القرآن أهدأ ---------- */
  var cv = root.querySelector('#rnWave'), mic = root.querySelector('#rnMic'), g = cv && cv.getContext && cv.getContext('2d');
  if (!g || !mic) return;
  var css = getComputedStyle(document.documentElement);
  function rgb(v, d) { var m = /^#([0-9a-f]{6})$/i.exec(css.getPropertyValue(v).trim()); if (!m) return d; m = parseInt(m[1], 16); return [m >> 16, m >> 8 & 255, m & 255]; }
  var quran = B.classList.contains('mushaf-mode'), C1 = rgb('--accent', [32, 188, 228]), C2 = rgb('--accent-2', [233, 173, 64]), C = [C1, C2, quran ? [60, 170, 130] : [255, 111, 97]];
  var hear = ear(audio), bands = [1, 1, 1];
  var calm = matchMedia('(prefers-reduced-motion:reduce)').matches, amp = 0, last = 0, still = '', ph = 0, lobes = [];
  for (var k = 0; k < 3; k++) for (var i = 0; i < 4; i++) lobes.push({ k: k, o: (k - 1) * .9 + (i - 1.5) * 1.45, w: 1.1 + ((i * 7 + k * 3) % 5) * .22, s: .55 + ((i * 5 + k * 2) % 4) * .17, p: i * 1.9 + k * 2.3, v: (i + k) % 2 ? 1 : -1 });
  function voice(s) { return .62 + .22 * Math.sin(s * 2.1) + .12 * Math.sin(s * 3.7 + 1) + .08 * Math.sin(s * 7.3 + 2); }
  function rgba(c, a) { return 'rgba(' + c.join() + ',' + a + ')'; }
  function frame(ms) {
    if (!root.isConnected) { run = false; return; }   /* الصفحة الأخرى هي المعروضة: لا رسم حتى تعود */
    requestAnimationFrame(frame);
    if (document.hidden || ms - last < 30 || !F) return;
    if (F < 1 && F !== seenF) { seenF = F; return; }   /* المشغّل يتحرك الآن: لا رسم يزاحم حركته */
    var dt = Math.min(.12, (ms - last) / 1000), on = B.classList.contains('rn-on'), r = mic.getBoundingClientRect(), cb = cv.parentNode.getBoundingClientRect();
    last = ms;
    if (!r.height || r.bottom < 0) return;   /* خارج الشاشة: لا رسم */
    var W = cv.clientWidth, H = cv.clientHeight, cx = base ? base.x : r.left + r.width / 2 - cb.left, cy = base ? base.y + stage.offsetTop : r.top + r.height / 2 - cb.top, key = [cx, cy, W, H].join();
    var lv = on ? hear(dt) : null;   /* علوّ الصوت الفعلي، وبدونه حركة مرسومة */
    if (lv) {
      var to = lv[0] * (quran ? .85 : 1.05), mx = Math.max(lv[1], lv[2], lv[3], .05);
      amp += (to - amp) * Math.min(1, dt * (to > amp ? 16 : 6));   /* يعلو سريعًا ويهبط بنعومة */
      for (var q = 0; q < 3; q++) bands[q] += (.45 + .75 * lv[q + 1] / mx - bands[q]) * Math.min(1, dt * 8);
    } else {
      amp += ((on ? voice(ms / 1000) * (quran ? .65 : 1) : 0) - amp) * Math.min(1, dt * (on ? 5 : 3));
      bands = [1, 1, 1];
    }
    P.level = amp;
    if (!on && amp < .004) { if (still === key) return; amp = 0; still = key; } else still = '';
    ph += dt * (quran ? .55 : 1);
    var dp = Math.min(1.5, window.devicePixelRatio || 1), m = H / 2, s = calm ? 1.3 : ph, sx = innerWidth > 900 ? 70 : Math.min(70, W / 9);
    var pw = Math.round(W * dp), phh = Math.round(H * dp);
    if (cv.width !== pw || cv.height !== phh) { cv.width = pw; cv.height = phh; }
    if (cv.style.top !== cy + 'px') cv.style.top = cy + 'px';   /* أساسها عند منتصف الشعار، وتخفت أول ما يتحرك */
    g.setTransform(dp, 0, 0, dp, 0, 0);
    g.clearRect(0, 0, W, H);
    g.globalCompositeOperation = 'source-over';
    var l = g.createLinearGradient(0, 0, W, 0);
    l.addColorStop(0, rgba(C1, .1)); l.addColorStop(Math.max(.02, Math.min(.98, cx / W)), 'rgba(255,255,255,.75)'); l.addColorStop(1, rgba(C2, .12));
    g.fillStyle = l; g.fillRect(0, m - .75, W, 1.5);
    if (!amp) return;
    g.globalCompositeOperation = 'screen';
    lobes.forEach(function (b) {
      var life = .5 + .5 * Math.sin(s * b.s * 1.5 + b.p), h = amp * bands[b.k] * (lv ? .35 + .65 * life : life) * m * 1.2 * Math.exp(-b.o * b.o * .035), o = b.o + Math.sin(s * b.s * .7 + b.p) * .7;
      if (h < 1) return;
      h = m * .97 * Math.tanh(h / m);   /* الأعلى صوتًا يقترب من الحافة ولا يُقصّ عندها */
      var gr = g.createLinearGradient(0, m - h, 0, m + h), P = [], x, j, x0 = Math.max(0, cx - sx * 7.5), x1 = Math.min(W, cx + sx * 7.5);
      gr.addColorStop(0, rgba(C[b.k], .95)); gr.addColorStop(.5, rgba(C[b.k], .34)); gr.addColorStop(1, rgba(C[b.k], .95));
      g.fillStyle = gr;
      for (x = x0; x <= x1; x += 3) { var u = ((x - cx) / sx - o) / b.w; P.push([x, h * Math.pow(1 / (1 + u * u), 3) * Math.abs(Math.cos(u * .9 + s * b.v * .35))]); }
      g.beginPath(); g.moveTo(x0, m);
      P.forEach(function (p) { g.lineTo(p[0], m - p[1]); });
      for (j = P.length - 1; j >= 0; j--) g.lineTo(P[j][0], m + P[j][1] * .92);
      g.closePath(); g.fill();
    });
  }
  var run = true, seenF = 1;
  requestAnimationFrame(frame);
  root.addEventListener('sada:back', function () { if (!run) { run = true; still = ''; requestAnimationFrame(frame); } });
  }

  init(document.querySelector('main') || document, document.getElementById('sadaAudio'));
  window.sadaRn = init;   /* الصفحة الأخرى حين يصل إليها الزائر بلا إعادة تحميل (main.js) */
})();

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
    var q = norm(find && find.value).replace(/^سوره /, ''), n = 0;
    each(list.querySelectorAll('.ep'), function (e) {
      var b = e.querySelector('.play'), no = b && b.getAttribute('data-n');
      var ok = !q || (/^\d+$/.test(q) && no ? no.indexOf(q) === 0 : norm(e.getAttribute('data-title') || e.textContent).indexOf(q) > -1);
      e.classList.toggle('rn-x', !ok);
      if (ok && !e.hidden) n++;
    });
    if (none) none.hidden = n > 0 || !q;
    rail();
  }
  if (find) find.addEventListener('input', function () { search(); box.scrollTop = 0; });

  /* ---------- مسطرة أرقام السور ---------- */
  var R = root.querySelector('#rnRail'), marks = [1, 10, 20, 30, 40, 50, 60, 70, 80, 90, 100, 114], nums = [];
  function rail() {
    if (!R) return;
    nums = [];
    each(list.querySelectorAll('.play[data-n]'), function (b) { nums.push({ n: +b.getAttribute('data-n'), e: b.closest('.ep') }); });
    var on = nums.length > 100 && !(find && norm(find.value));   /* لمصحف كامل، وبلا بحث */
    R.classList.toggle('is-on', on);
    if (on && !R.children.length) R.innerHTML = marks.map(function (n) { return '<span>' + n + '</span>'; }).join('');
    if (on) mark();
  }
  function topOf(e) { return e.getBoundingClientRect().top - box.getBoundingClientRect().top + box.scrollTop; }
  function mark() {
    if (!R || !R.classList.contains('is-on')) return;
    var r = box.getBoundingClientRect(), hit = document.elementFromPoint(r.right - 40, r.top + 40), e = hit && hit.closest('.ep'), b = e && e.querySelector('.play[data-n]');
    if (!b) return;
    var n = +b.getAttribute('data-n') + 1, k = 0;
    marks.forEach(function (m, i) { if (m <= n) k = i; });
    if (box.scrollTop + box.clientHeight >= box.scrollHeight - 2) k = marks.length - 1;
    each(R.children, function (s, i) { s.className = i === k ? 'cur' : ''; });
  }
  var held = false;
  if (R) {
    var go = function (e) {
      var b = R.getBoundingClientRect(), p = Math.max(0, Math.min(1, (e.clientY - b.top - 7) / (b.height - 14))) * 11, i = Math.min(10, Math.floor(p));
      var n = Math.round(marks[i] + (marks[i + 1] - marks[i]) * (p - i)), best = null;
      nums.forEach(function (x) { if (!best || Math.abs(x.n - n) < Math.abs(best.n - n)) best = x; });
      if (best) box.scrollTop = topOf(best.e) - 14;
    };
    R.addEventListener('pointerdown', function (e) { held = true; try { R.setPointerCapture(e.pointerId); } catch (x) {} go(e); });
    R.addEventListener('pointermove', function (e) { if (held) go(e); });
    ['pointerup', 'pointercancel'].forEach(function (x) { R.addEventListener(x, function () { held = false; }); });
  }

  /* ---------- الجوال: النزول في القائمة يطوي المشغّل إلى سطر، والعودة إلى أولها تعيده ----------
     بيد الزائر فقط: إظهار المقطع الجاري عند فتح الصفحة لا يطويه */
  var moved = false, due = 0;
  ['pointerdown', 'touchstart', 'wheel', 'keydown'].forEach(function (x) { box.addEventListener(x, function () { moved = true; }, { passive: true }); });
  function slim(on) { if (B.classList.contains('rn-slim') !== on) B.classList.toggle('rn-slim', on); }
  box.addEventListener('scroll', function () {
    if (due) return;
    due = requestAnimationFrame(function () {
      due = 0;
      mark();
      if (!phone() || !moved || held) return;   /* لا يتغير طول المسطرة والإصبع عليها */
      if (box.scrollTop <= 0) slim(false);
      else if (box.scrollTop > 24 && box.scrollHeight - box.clientHeight > 420) slim(true);
    });
  }, { passive: true });
  addEventListener('resize', function () { if (!root.isConnected) return; if (!phone()) slim(false); mark(); });
  root.addEventListener('sada:back', function () { moved = false; mark(); });

  /* قائمة أخرى (تصنيف أو قارئ): بلا بحث قديم، والمشغّل كامل */
  root.addEventListener('sada:list', function () { if (find) find.value = ''; slim(false); search(); });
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
    if (document.hidden || ms - last < 30 || B.classList.contains('rn-slim')) return;
    var dt = Math.min(.12, (ms - last) / 1000), on = B.classList.contains('rn-on'), r = mic.getBoundingClientRect();
    last = ms;
    if (!r.height || r.bottom < 0) return;   /* خارج الشاشة: لا رسم */
    var W = cv.clientWidth, H = cv.clientHeight, cb = cv.parentNode.getBoundingClientRect(), key = [r.left, r.top - cb.top, W, H].join();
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
    var dp = Math.min(1.5, window.devicePixelRatio || 1), m = H / 2, cx = r.left + r.width / 2 - cb.left, s = calm ? 1.3 : ph, sx = innerWidth > 900 ? 70 : Math.min(70, W / 9);
    var pw = Math.round(W * dp), phh = Math.round(H * dp);
    if (cv.width !== pw || cv.height !== phh) { cv.width = pw; cv.height = phh; }
    cv.style.top = (r.top + r.height / 2 - cb.top) + 'px';   /* أساسها عند منتصف الشعار */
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
  var run = true;
  requestAnimationFrame(frame);
  root.addEventListener('sada:back', function () { if (!run) { run = true; still = ''; requestAnimationFrame(frame); } });
  }

  init(document.querySelector('main') || document, document.getElementById('sadaAudio'));
  window.sadaRn = init;   /* الصفحة الأخرى حين يصل إليها الزائر بلا إعادة تحميل (main.js) */
})();

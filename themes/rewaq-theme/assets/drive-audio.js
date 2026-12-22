/* مشغّل صوت Drive لرواق (منقول من مشغّل قالب وقار).
   - الصوت يُبثّ من Drive مباشرة إلى المتصفح في وسم audio، دون المرور بخادم الموقع.
   - لا يُطلب أي ملف قبل أن يضغط الزائر «تشغيل» (preload=none).
   - إن رفض المتصفح الرابط تُجرَّب روابط بث بديلة، ثم يظهر مشغّل Drive نفسه تلقائيًا.
   - موضع التوقف والسرعة يُحفظان في متصفح الزائر فقط (localStorage).
   - إن لم يعمل هذا الملف تبقى أزرار المتصفح الأصلية (وسم audio فيه controls).
   - الدروس تُحمَّل بـ Ajax، لذلك تُراقَب الإضافات الجديدة للصفحة. */
(function () {
	'use strict';

	var RATES = [1, 1.25, 1.5, 1.75, 2, 0.75];
	var BARS = 64, SKIP = 15, KEY = 'rw-aud:p:', RKEY = 'rw-aud:rate';
	var items = [];

	var store = {
		get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
		set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
	};

	var I = {
		play: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>',
		pause: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>',
		back: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg>',
		fwd: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7M21 4v5h-5"/></svg>'
	};

	function clamp(v, a, b) { return Math.min(b, Math.max(a, v)); }
	function pad(n) { return n < 10 ? '0' + n : '' + n; }
	function fmt(s) {
		if (!isFinite(s) || s < 0) s = 0;
		s = Math.floor(s);
		var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
		return h ? h + ':' + pad(m) + ':' + pad(x) : m + ':' + pad(x);
	}
	/* شكل موجي زخرفي ثابت لكل ملف يُولَّد من معرّفه، دون تحليل الصوت أو تحميله */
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
	function waveHtml(key) {
		var r = rng(hash(String(key))), p1 = r() * 6, p2 = r() * 6, html = '';
		for (var i = 0; i < BARS; i++) {
			var v = 0.52 + 0.24 * Math.sin(i * 0.38 + p1) + 0.14 * Math.sin(i * 1.1 + p2) + (r() - 0.5) * 0.38;
			html += '<i style="height:' + Math.round(clamp(v, 0.14, 1) * 100) + '%"></i>';
		}
		return html;
	}
	function readSaved(id) { try { return JSON.parse(store.get(KEY + id)); } catch (e) { return null; } }

	function setup(box) {
		if (box.getAttribute('data-rw-ready')) return;
		var audio = box.querySelector('audio');
		if (!audio) return;
		box.setAttribute('data-rw-ready', '1');

		var id = box.getAttribute('data-id') || location.pathname;
		var did = box.getAttribute('data-drive') || '';
		var embed = rwSafeUrl(box.getAttribute('data-embed'));
		var alt = rwSafeUrl(box.getAttribute('data-alt'));
		var title = box.getAttribute('data-title') || document.title;
		var site = '';
		var og = document.querySelector('meta[property="og:site_name"]');
		if (og) site = og.getAttribute('content') || '';

		audio.controls = false;
		audio.removeAttribute('controls');
		audio.preload = 'none';

		box.classList.add('rw-aud--on');
		var ui = document.createElement('div');
		ui.className = 'rw-aud__ui';
		ui.innerHTML =
			'<div class="rw-aud__seek">' +
				'<span class="rw-aud__t" data-r="cur">0:00</span>' +
				'<div class="rw-aud__wave" role="slider" tabindex="0" aria-label="موضع التشغيل" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0">' +
					'<div class="rw-aud__layer rw-aud__base">' + waveHtml(id) + '</div>' +
					'<div class="rw-aud__layer rw-aud__fill">' + waveHtml(id) + '</div>' +
					'<div class="rw-aud__tip"></div>' +
				'</div>' +
				'<span class="rw-aud__t" data-r="dur">--:--</span>' +
			'</div>' +
			'<div class="rw-aud__ctrl">' +
				'<button type="button" class="rw-aud__btn rw-aud__rate" data-a="rate" aria-label="سرعة التشغيل">1×</button>' +
				'<button type="button" class="rw-aud__btn" data-a="back" aria-label="رجوع ' + SKIP + ' ثانية">' + I.back + '</button>' +
				'<button type="button" class="rw-aud__btn rw-aud__main" data-a="toggle" aria-label="تشغيل" aria-pressed="false">' + I.play + '</button>' +
				'<button type="button" class="rw-aud__btn" data-a="fwd" aria-label="تقديم ' + SKIP + ' ثانية">' + I.fwd + '</button>' +
				'<span class="rw-aud__spacer" aria-hidden="true"></span>' +
			'</div>';
		var frame = document.createElement('div');
		frame.className = 'rw-aud__embed';
		frame.hidden = true;
		box.appendChild(ui);
		box.appendChild(frame);

		var wave = ui.querySelector('.rw-aud__wave');
		var fill = ui.querySelector('.rw-aud__fill');
		var tip = ui.querySelector('.rw-aud__tip');
		var tCur = ui.querySelector('[data-r="cur"]');
		var tDur = ui.querySelector('[data-r="dur"]');
		var main = ui.querySelector('[data-a="toggle"]');
		var rateBtn = ui.querySelector('[data-a="rate"]');

		var seeking = false, embedded = false, pendingSeek = 0, lastSave = 0, altTry = 0, timer = 0;
		var alts = [];
		if (did) {
			alts = [
				alt || ('https://drive.usercontent.google.com/download?id=' + did + '&export=download&confirm=t'),
				'https://drive.google.com/uc?export=download&confirm=t&id=' + did,
				'https://drive.google.com/uc?export=download&id=' + did
			];
		}

		function hasDur() { return isFinite(audio.duration) && audio.duration > 0; }
		function paint(r) { box.style.setProperty('--p', clamp(r, 0, 1).toFixed(4)); }
		function loading(on) { box.classList.toggle('is-loading', !!on); }
		function setPlaying(on) {
			box.classList.toggle('is-playing', on);
			main.innerHTML = on ? I.pause : I.play;
			main.setAttribute('aria-label', on ? 'إيقاف مؤقت' : 'تشغيل');
			main.setAttribute('aria-pressed', on ? 'true' : 'false');
		}
		function applyRate() {
			var r = parseFloat(store.get(RKEY)) || 1;
			if (RATES.indexOf(r) < 0) r = 1;
			audio.defaultPlaybackRate = r;
			audio.playbackRate = r;
			rateBtn.textContent = r + '×';
		}

		/* الحفظ والاستئناف */
		function save(force) {
			if (embedded || !hasDur()) return;
			var now = Date.now();
			if (!force && now - lastSave < 4000) return;
			lastSave = now;
			var t = audio.currentTime, d = audio.duration;
			store.set(KEY + id, JSON.stringify({ t: Math.floor(t), r: +(t / d).toFixed(4) }));
		}
		var saved = readSaved(id);
		if (saved && saved.r > 0 && saved.r < 0.97 && saved.t > 3) {
			pendingSeek = saved.t;
			paint(saved.r);
			tCur.textContent = fmt(saved.t);
		}

		function tick() {
			var ok = hasDur(), t = audio.currentTime;
			if (!seeking && !embedded) {
				if (ok || !pendingSeek) tCur.textContent = fmt(t);
				if (ok) paint(t / audio.duration);
			}
			tDur.textContent = ok ? fmt(audio.duration) : '--:--';
			if (ok) {
				wave.setAttribute('aria-valuemax', Math.floor(audio.duration));
				wave.setAttribute('aria-valuenow', Math.floor(t));
				wave.setAttribute('aria-valuetext', fmt(t) + ' من ' + fmt(audio.duration));
			}
			save(false);
		}

		/* أزرار شاشة القفل وسماعات البلوتوث */
		function setSession() {
			var ms = navigator.mediaSession;
			if (!ms || !window.MediaMetadata) return;
			ms.metadata = new MediaMetadata({ title: title, artist: site, album: site });
			var h = [
				['play', function () { play(); }],
				['pause', function () { audio.pause(); }],
				['seekbackward', function () { skip(-SKIP); }],
				['seekforward', function () { skip(SKIP); }],
				['seekto', function (d) { if (hasDur() && d.seekTime != null) audio.currentTime = d.seekTime; }]
			];
			h.forEach(function (x) { try { ms.setActionHandler(x[0], x[1]); } catch (e) {} });
		}

		function play() {
			if (embedded) return;
			var p = audio.play();
			if (p && p.catch) p.catch(function (e) { if (e && e.name === 'NotSupportedError') fail(); });
		}
		function skip(sec) {
			if (!hasDur()) return;
			audio.currentTime = clamp(audio.currentTime + sec, 0, audio.duration);
		}

		/* مشغّل Drive نفسه: الخطة الأخيرة إن رفض المتصفح كل روابط البث */
		function embedDrive() {
			embedded = true;
			clearTimeout(timer);
			audio.pause();
			audio.removeAttribute('src');
			audio.load();
			loading(false);
			setPlaying(false);
			frame.innerHTML = '';
			var f = document.createElement('iframe');
			f.src = embed;
			f.setAttribute('allow', 'autoplay');
			f.setAttribute('title', title);
			f.setAttribute('referrerpolicy', 'no-referrer-when-downgrade');
			frame.appendChild(f);
			frame.hidden = false;
			ui.hidden = true;
			box.classList.add('is-embed');
		}
		function fail() {
			if (embedded) return;
			clearTimeout(timer);
			if (did && altTry < alts.length) {
				var next = alts[altTry++];
				if (audio.getAttribute('src') === next) { fail(); return; } /* الرابط نفسه جُرِّب للتو */
				audio.src = next;
				applyRate();
				loading(true);
				play();
				arm();
				return;
			}
			loading(false);
			setPlaying(false);
			if (embed) { embedDrive(); return; }
			box.classList.add('is-error');
			tDur.textContent = 'تعذّر التحميل';
		}
		/* مهلة: إن لم تصل بيانات الملف بعد التشغيل ننتقل للرابط التالي */
		function arm() {
			clearTimeout(timer);
			timer = setTimeout(function () { if (audio.readyState < 1 && !embedded) fail(); }, 12000);
		}

		/* أحداث الصوت */
		audio.addEventListener('loadedmetadata', function () {
			clearTimeout(timer);
			if (pendingSeek && hasDur()) audio.currentTime = clamp(pendingSeek, 0, audio.duration - 1);
			pendingSeek = 0;
			tick();
		});
		audio.addEventListener('durationchange', tick);
		audio.addEventListener('timeupdate', tick);
		audio.addEventListener('play', function () {
			setPlaying(true);
			setSession();
			if (audio.readyState < 1) { loading(true); arm(); }
			/* ملف واحد يعمل في الصفحة: يُوقَف أي مشغّل صوت أو فيديو آخر */
			[].forEach.call(document.querySelectorAll('audio,video'), function (m) { if (m !== audio && !m.paused) m.pause(); });
		});
		audio.addEventListener('playing', function () { loading(false); clearTimeout(timer); });
		audio.addEventListener('waiting', function () { if (!audio.paused) loading(true); });
		audio.addEventListener('pause', function () { loading(false); setPlaying(false); save(true); });
		audio.addEventListener('error', fail);
		audio.addEventListener('ended', function () {
			store.set(KEY + id, JSON.stringify({ t: 0, r: 1 }));
			paint(1);
			setPlaying(false);
		});
		window.addEventListener('pagehide', function () { save(true); });

		/* الأزرار */
		ui.addEventListener('click', function (e) {
			var b = e.target.closest('[data-a]');
			if (!b) return;
			switch (b.getAttribute('data-a')) {
				case 'toggle': if (audio.paused) play(); else audio.pause(); break;
				case 'back': skip(-SKIP); break;
				case 'fwd': skip(SKIP); break;
				case 'rate':
					var r = parseFloat(store.get(RKEY)) || 1;
					r = RATES[(RATES.indexOf(r) + 1) % RATES.length];
					store.set(RKEY, r);
					applyRate();
					break;
			}
		});

		/* الشريط الموجي: سحب ولمس ولوحة مفاتيح */
		function ratioAt(e) {
			var b = wave.getBoundingClientRect();
			return clamp((e.clientX - b.left) / b.width, 0, 1);
		}
		wave.addEventListener('pointerdown', function (e) {
			if (!hasDur() || embedded) return;
			seeking = true;
			try { wave.setPointerCapture(e.pointerId); } catch (x) {}
			var r = ratioAt(e);
			paint(r);
			tCur.textContent = fmt(r * audio.duration);
		});
		wave.addEventListener('pointermove', function (e) {
			if (!hasDur()) return;
			var r = ratioAt(e), b = wave.getBoundingClientRect();
			tip.textContent = fmt(r * audio.duration);
			tip.style.left = (r * b.width) + 'px';
			if (seeking) { paint(r); tCur.textContent = fmt(r * audio.duration); }
		});
		wave.addEventListener('pointerup', function (e) {
			if (!seeking) return;
			seeking = false;
			if (hasDur()) audio.currentTime = ratioAt(e) * audio.duration;
		});
		wave.addEventListener('pointercancel', function () { seeking = false; tick(); });
		wave.addEventListener('keydown', function (e) {
			if (!hasDur()) return;
			var k = e.key, s = 0;
			if (k === 'ArrowRight' || k === 'ArrowUp') s = 5;
			else if (k === 'ArrowLeft' || k === 'ArrowDown') s = -5;
			else if (k === 'PageUp') s = 30;
			else if (k === 'PageDown') s = -30;
			else if (k === 'Home') { audio.currentTime = 0; e.preventDefault(); return; }
			else if (k === 'End') { audio.currentTime = audio.duration; e.preventDefault(); return; }
			else return;
			e.preventDefault();
			skip(s);
		});

		applyRate();
		items.push({ box: box, audio: audio });
	}

	function scan() {
		/* درس استُبدل محتواه (Ajax) وفيه مشغّل يعمل: يُوقَف فلا يستمر صوته بلا واجهة */
		items = items.filter(function (it) {
			if (document.body.contains(it.box)) return true;
			try { it.audio.pause(); } catch (e) {}
			return false;
		});
		[].forEach.call(document.querySelectorAll('.rw-aud[data-rw-aud]:not([data-rw-ready])'), setup);
	}

	var queued = false;
	function queue() {
		if (queued) return;
		queued = true;
		(window.requestAnimationFrame || window.setTimeout)(function () { queued = false; scan(); });
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan); else scan();
	if (window.MutationObserver) new MutationObserver(queue).observe(document.documentElement, { childList: true, subtree: true });
})();
function rwSafeUrl(u) { u = String(u || '').trim(); return /^https?:\/\//i.test(u) ? u : ''; } /* روابط http(s) فقط: لا javascript: ولا data: من سمات يكتبها كاتب المحتوى */

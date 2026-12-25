/* الاختبار: التصحيح في الخادم (ajax rw_quiz) فلا تُطبع الإجابات في الصفحة، ونتيجة المسجَّل تُحفظ على حسابه (أفضل محاولة).
   مدة الاختبار تُضبط في المتصفح. المحاولات: للمسجَّل من الجدول، وللزائر من المتصفح. rwQuizInit(root) تُستدعى أيضًا بعد تحميل الدرس عبر Ajax */
(function () {
	function used(key) { try { return parseInt(localStorage.getItem(key), 10) || 0; } catch (e) { return 0; } }
	function setUsed(key, n) { try { localStorage.setItem(key, String(n)); } catch (e) { /* لا شيء */ } }
	function applyGrade(f, d) { /* تحديث ما في الصفحة من درجات بعد حفظ المحاولة */
		document.querySelectorAll('[data-rw-grade]').forEach(function (el) { el.textContent = d.summary; });
		document.querySelectorAll('.rw-gb[data-gb="' + d.lesson + '"]').forEach(function (el) { el.className = 'rw-gb ' + d.badge.cls; el.textContent = d.badge.text; });
		var sec = document.querySelector('[data-rw-grades]');
		if (sec && d.grades_html) { var t = document.createElement('div'); t.innerHTML = d.grades_html; if (t.firstElementChild) sec.replaceWith(t.firstElementChild); }
		if (d.unlocked) document.querySelectorAll('.rw-done[data-lesson="' + d.lesson + '"]').forEach(function (x) { x.removeAttribute('data-needpass'); x.classList.remove('is-locked'); x.removeAttribute('title'); });
		document.dispatchEvent(new CustomEvent('rw:grade', { detail: d }));
	}
	function init(root) {
		(root || document).querySelectorAll('.rw-quiz').forEach(function (f) {
			if (f.getAttribute('data-rw-init')) return;
			f.setAttribute('data-rw-init', '1');
			var mins = parseInt(f.getAttribute('data-time'), 10) || 0, tries = parseInt(f.getAttribute('data-tries'), 10) || 0;
			var srv = f.getAttribute('data-srv') === '1', srvUsed = parseInt(f.getAttribute('data-used'), 10) || 0;
			var key = 'rwq_' + (f.getAttribute('data-id') || ''), timer = null, left = 0, busy = false;
			var res = f.querySelector('.rw-quiz__res'), qs = f.querySelectorAll('.rw-quiz__q');
			var submitBtn = f.querySelector('button[type="submit"]'), resetBtn = f.querySelector('button[type="reset"]');
			var info = document.createElement('p'); info.className = 'rw-quiz__info'; f.insertBefore(info, f.firstChild);
			var clock = document.createElement('p'); clock.className = 'rw-quiz__clock'; clock.hidden = true; f.insertBefore(clock, qs[0] || null);
			var badge = document.createElement('div'); badge.className = 'rw-quiz__badge'; badge.hidden = true; badge.setAttribute('aria-live', 'polite'); (qs[0] || f).appendChild(badge); /* أعلى يسار السؤال الأول، بمحاذاة عنوانه */
			var startBtn = null, finished = false;
			function usedNow() { return srv ? srvUsed : used(key); }

			function lock(on) { f.querySelectorAll('input').forEach(function (i) { i.disabled = on; }); if (submitBtn) submitBtn.disabled = on; }
			function remaining() { return tries ? Math.max(0, tries - usedNow()) : Infinity; }
			function paintInfo() {
				var bits = [];
				if (mins) bits.push('المدة: ' + mins + ' دقيقة');
				if (tries) bits.push('المحاولات المتبقية: ' + remaining() + ' من ' + tries);
				info.textContent = bits.join(' — '); info.hidden = !bits.length;
			}
			function fmt(t) { var m = Math.floor(t / 60), s = t % 60; return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s; }
			function stopTimer() { if (timer) { clearInterval(timer); timer = null; } clock.hidden = true; }
			function showQs(on) { qs.forEach(function (q) { q.hidden = !on; }); if (submitBtn) submitBtn.hidden = !on; }
			function begin() { /* بدء محاولة: يبدأ العد التنازلي إن كان للاختبار مدة */
				if (startBtn) startBtn.hidden = true;
				showQs(true); lock(false); finished = false;
				if (!mins) return;
				var end = Date.now() + mins * 60000; /* بالساعة لا بعدّ الثواني: العدّ يبطؤ والصفحة في الخلفية */
				left = mins * 60; clock.hidden = false; clock.textContent = 'الوقت المتبقي: ' + fmt(left);
				timer = setInterval(function () {
					if (!f.isConnected) { clearInterval(timer); timer = null; return; } /* انتقل إلى درس آخر: لا تُحسب محاولة */
					left = Math.ceil((end - Date.now()) / 1000); clock.textContent = 'الوقت المتبقي: ' + fmt(Math.max(left, 0));
					clock.classList.toggle('is-low', left <= 60);
					if (left <= 0) { stopTimer(); f.dispatchEvent(new Event('submit', { cancelable: true })); }
				}, 1000);
			}
			function gate() { /* حالة ما قبل البدء، أو استنفاد المحاولات */
				stopTimer(); paintInfo();
				if (remaining() <= 0) { showQs(false); if (startBtn) startBtn.hidden = true; if (resetBtn) resetBtn.hidden = true; res.textContent = 'استنفدت جميع محاولاتك في هذا الاختبار.'; res.className = 'rw-quiz__res is-fail'; return; }
				if (mins || tries) {
					if (!startBtn) {
						startBtn = document.createElement('button'); startBtn.type = 'button'; startBtn.className = 'rw-btn rw-quiz__start'; startBtn.textContent = 'ابدأ الاختبار';
						startBtn.addEventListener('click', begin); f.insertBefore(startBtn, qs[0] || null);
					}
					startBtn.hidden = false; showQs(false);
				}
			}
			function markRows(reveal, rows) { /* تلوين الإجابات الصحيحة والخاطئة وشرحها (إن سمح إعداد «إظهار الإجابات») */
				qs.forEach(function (q, i) {
					var why = q.querySelector('.rw-quiz__why'), r = rows[i];
					q.querySelectorAll('.rw-quiz__o').forEach(function (l) { l.classList.remove('is-right', 'is-wrong'); });
					why.hidden = true;
					if (!reveal || !r) return;
					var chosen = q.querySelector('input:checked');
					if (chosen) { chosen.closest('.rw-quiz__o').classList.add(r.right ? 'is-right' : 'is-wrong'); }
					if (!r.right) { var c = q.querySelector('input[value="' + r.ans + '"]'); if (c) c.closest('.rw-quiz__o').classList.add('is-right'); }
					why.textContent = r.why || ''; why.hidden = !r.why;
				});
			}
			function restore(st) { /* إعادة تحميل الصفحة: تظهر آخر محاولة محلولة بإجاباتها ودرجتها */
				paintInfo();
				qs.forEach(function (q, i) { var p = st.picks[i]; if (p >= 0) { var inp = q.querySelector('input[value="' + p + '"]'); if (inp) inp.checked = true; } });
				markRows(st.reveal, st.rows || []);
				badge.hidden = false; badge.className = 'rw-quiz__badge ' + (st.passed ? 'is-pass' : 'is-fail'); badge.textContent = st.score + ' / ' + st.total;
				if (mins || tries) { finished = true; lock(true); if (resetBtn && remaining() <= 0) resetBtn.hidden = true; }
			}
			var st = null; try { st = JSON.parse(f.getAttribute('data-state') || 'null'); } catch (e) { st = null; }
			if (st && st.picks) { restore(st); } else if (mins || tries) { gate(); } else { paintInfo(); }

			function fail(msg, exhausted) {
				finished = false; busy = false; if (submitBtn) submitBtn.disabled = false;
				if (exhausted) { srvUsed = tries; gate(); return; }
				res.textContent = msg || 'تعذّر التصحيح، تحقق من الاتصال وأعد المحاولة.'; res.className = 'rw-quiz__res is-fail';
				if (mins || tries) lock(false);
			}
			function render(d) {
				if (srv) { srvUsed = d.used; } else if (tries) { setUsed(key, d.used); }
				paintInfo();
				markRows(d.reveal, d.rows);
				res.textContent = ''; res.className = 'rw-quiz__res';
				badge.hidden = false; badge.className = 'rw-quiz__badge ' + (d.passed ? 'is-pass' : 'is-fail');
				badge.textContent = d.pts + ' / ' + d.total;
				badge.title = d.ok + ' إجابة صحيحة من ' + d.n + ' (' + d.pct + '%) — درجة النجاح ' + d.pass + '%';
				if (mins || tries) { lock(true); if (resetBtn && remaining() <= 0) resetBtn.hidden = true; }
				if (d.saved) applyGrade(f, d);
			}

			f.addEventListener('submit', function (e) {
				e.preventDefault();
				if (busy || ((mins || tries) && finished) || (submitBtn && submitBtn.hidden)) return; /* بلا مدة ولا حد محاولات: يبقى التصحيح المتكرر ممكنًا كما كان */
				finished = true; busy = true; stopTimer();
				var answers = [];
				qs.forEach(function (q) { var c = q.querySelector('input:checked'); answers.push(c ? parseInt(c.value, 10) : -1); });
				var C = window.RWC || {}; /* تُقرأ هنا لا عند التهيئة: بيانات RWC تُطبع بعد تحميل هذا الملف */
				var fd = new FormData();
				fd.append('action', 'rw_quiz'); fd.append('nonce', C.nonce || ''); fd.append('lesson', f.getAttribute('data-id') || ''); fd.append('a', JSON.stringify(answers));
				if (!srv) fd.append('used', String(used(key)));
				if (submitBtn) submitBtn.disabled = true;
				res.textContent = 'جارٍ التصحيح…'; res.className = 'rw-quiz__res';
				fetch(C.ajax || '/wp-admin/admin-ajax.php', { method: 'POST', credentials: 'same-origin', body: fd })
					.then(function (r) { return r.json(); })
					.then(function (j) {
						busy = false;
						if (!j || !j.success) { fail(j && j.data && j.data.msg, j && j.data && j.data.exhausted); return; }
						render(j.data);
						if (!(mins || tries) && submitBtn) submitBtn.disabled = false;
					})
					.catch(function () { fail(); });
			});
			f.addEventListener('reset', function () {
				f.querySelectorAll('.rw-quiz__o').forEach(function (l) { l.classList.remove('is-right', 'is-wrong'); });
				f.querySelectorAll('.rw-quiz__why').forEach(function (w) { w.hidden = true; });
				res.textContent = ''; res.className = 'rw-quiz__res'; badge.hidden = true;
				finished = false;
				if (mins || tries) { setTimeout(function () { gate(); }, 0); }
			});
		});
	}
	window.rwQuizInit = init;
	init(document);
})();


/* معاينة ملف الدرس: مثل الفيديو، لا يُحمَّل العارض عند فتح الدرس. تظهر بطاقة «اضغط لعرض المعاينة»،
   وعند الضغط فقط يُحمَّل الإطار. فلا تتزاحم العارضات ولا يثقل فتح الدرس ولا التمرير (حاسوبًا أو جوالًا). */
(function () {
	var ICON = '<svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
	function facade(box) {
		var f = box.querySelector('iframe[data-src]');
		if (!f) return;
		var b = document.createElement('button');
		b.type = 'button'; b.className = 'rw-pvfacade';
		b.innerHTML = '<span class="rw-pvfacade__ic">' + ICON + '</span><b></b><small>اضغط لعرض المعاينة</small>';
		b.querySelector('b').textContent = f.getAttribute('title') || 'معاينة الملف';
		b.addEventListener('click', function () {
			b.remove();
			f.src = f.getAttribute('data-src'); f.removeAttribute('data-src');
		});
		box.appendChild(b);
	}
	window.rwFilePv = function (root) {
		(root || document).querySelectorAll('.rw-file__pv').forEach(function (box) {
			if (box.getAttribute('data-pv-init')) return;
			box.setAttribute('data-pv-init', '1');
			facade(box);
		});
	};
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { window.rwFilePv(); }); } else { window.rwFilePv(); }
})();


/* بطاقة ملف الدرس (.rw-fpv): «عرض» يفتح الملف في نافذة المعاينة نفسها التي تستعملها المرفقات (materials.js: rwPvShow) */
(function () {
	function esc(s) { return String(s || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.rw-fpv__view');
		if (!b) return;
		var box = b.closest('.rw-fpv'); if (!box) return;
		var src = rwSafeUrl(box.getAttribute('data-src')), title = box.getAttribute('data-title') || '';
		if (!src) return;
		if (!window.rwPvShow) { window.open(src, '_blank', 'noopener'); return; }
		var html = box.getAttribute('data-kind') === 'img'
			? '<img src="' + esc(src) + '" alt="' + esc(title) + '">'
			: '<iframe src="' + esc(src) + '" allow="fullscreen" referrerpolicy="no-referrer-when-downgrade" title="' + esc(title) + '"></iframe>';
		rwPvShow(title, html, b);
	});
})();
function rwSafeUrl(u) { u = String(u || '').trim(); return /^https?:\/\//i.test(u) ? u : ''; } /* روابط http(s) فقط: لا javascript: ولا data: من سمات يكتبها كاتب المحتوى */

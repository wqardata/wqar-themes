/* مسار الترحيب: نافذة منبثقة بخطوات تنزلق يمينًا عند التالي (واجهة عربية RTL) */
(function () {
	function boot() {
		var root = document.getElementById('rw-wz');
		if (!root) return;
		var cfg = {}; try { cfg = JSON.parse(root.getAttribute('data-cfg') || '{}'); } catch (e) {}
		var panels = {}; root.querySelectorAll('.rw-wz__p').forEach(function (p) { panels[p.getAttribute('data-step')] = p; });
		var dots = root.querySelectorAll('.rw-wz__dots i');
		var prev = root.querySelector('[data-wz-prev]'), next = root.querySelector('[data-wz-next]');
		var fin = root.querySelector('[data-wz-fin]'), pwaBox = function () { return document.getElementById('rw-pwa'); };
		var KEY = 'rwWz', cur = null, trail = [], opener = null, finTimer = null;

		function ss(set, v) { try { if (set === 'get') { return sessionStorage.getItem(KEY); } if (set === 'del') { sessionStorage.removeItem(KEY); } else { sessionStorage.setItem(KEY, v); } } catch (e) {} return null; }
		var LS = 'rwWzChoice';
		function lsGet() { try { return JSON.parse(localStorage.getItem(LS) || 'null'); } catch (e) { return null; } }
		function savedChoice() { return cfg.saved || lsGet(); }
		function persist(m, bag) {
			try { localStorage.setItem(LS, JSON.stringify({ mode: m, bag: bag })); } catch (e) {}
			if (cfg.loggedIn && cfg.ajax) {
				var f = new FormData(); f.append('action', 'rw_welcome_save'); f.append('n', cfg.nonce); f.append('mode', m); f.append('bag', bag);
				try { fetch(cfg.ajax, { method: 'POST', body: f, credentials: 'same-origin', keepalive: true }); } catch (e) {}
			}
		}
		function applyLabel() { /* «تابع رحلتك» لمن سبق أن حدد خياراته */
			if (!cfg.back || !savedChoice()) return;
			document.querySelectorAll('[data-rw-wizard]').forEach(function (a) { a.textContent = cfg.back; });
		}
		function applySaved() { /* نحدد اختياره السابق مسبقًا */
			var sv = savedChoice(); if (!sv) return;
			var m = root.querySelector('input[name=rwz_mode][value=' + (sv.mode === 'spec' ? 'spec' : 'begin') + ']'); if (m) { m.checked = true; }
			var r = root.querySelector('input[data-type=' + (sv.mode === 'spec' ? 'spec' : 'begin') + '][value="' + parseInt(sv.bag, 10) + '"]'); if (r) { r.checked = true; }
		}
		function mode() { var r = root.querySelector('input[name=rwz_mode]:checked'); return r ? r.value : ''; }
		function picked(step) { return root.querySelector('input[name=' + (step === '3' ? 'rwz_ess' : 'rwz_spec') + ']:checked'); }
		function branch() { return mode() === 'spec' ? '4' : '3'; }
		function dotOf(s) { return s === '1' ? 0 : s === '2' ? 1 : s === '5' ? 3 : 2; }

		function refresh() {
			var s = cur, ok = true;
			if (s === '2') ok = !!mode();
			if (s === '3' || s === '4') ok = !!picked(s);
			next.disabled = !ok;
			next.textContent = s === '5' ? next.getAttribute('data-go') : next.getAttribute('data-next');
			prev.hidden = s === '1';
			dots.forEach(function (d, i) { d.className = i < dotOf(s) ? 'is-done' : i === dotOf(s) ? 'is-on' : ''; });
		}

		function show(step, dir) {
			var from = cur ? panels[cur] : null, to = panels[step];
			if (from === to) return;
			if (from) { from.classList.remove('is-active'); from.classList.add(dir > 0 ? 'is-right' : 'is-left'); from.setAttribute('aria-hidden', 'true'); }
			to.classList.add('is-still');
			to.classList.remove('is-right', 'is-left');
			to.classList.add(dir > 0 ? 'is-left' : 'is-right');
			void to.offsetWidth;
			to.classList.remove('is-still', 'is-left', 'is-right');
			to.classList.add('is-active'); to.removeAttribute('aria-hidden'); to.scrollTop = 0;
			cur = step;
			if (step === '5') { initTips(); }
			refresh();
		}

		function go() {
			if (next.disabled) return;
			if (cur === '5') { finish(); return; }
			var n = cur === '1' ? '2' : cur === '2' ? branch() : '5';
			trail.push(cur); show(n, 1);
		}
		function back() { if (!trail.length) return; show(trail.pop(), -1); }

		function finish() {
			var r = picked(mode() === 'spec' ? '4' : '3'); var url = r ? r.getAttribute('data-url') : '';
			if (!url) return;
			persist(mode() === 'spec' ? 'spec' : 'begin', parseInt(r.value, 10));
			fin.hidden = false; root.classList.add('is-fin');
			finTimer = setTimeout(function () { location.href = url; }, Math.max(1, cfg.secs || 3) * 1000);
		}

		/* بنود الخطوة 5 */
		var tipsDone = false;
		function installed() {
			if ((window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true) return true;
			try { var t = parseInt(localStorage.getItem('rwPwaHideUntil'), 10); if (t && t > Date.now() + 1000 * 86400000) return true; } catch (e) {}
			return false;
		}
		function markInstalled() {
			var li = root.querySelector('[data-tip=install]'); if (!li) return;
			li.hidden = false; li.classList.add('is-done');
			li.querySelector('.rw-wz__tbtn').hidden = true; li.querySelector('.rw-wz__hint').hidden = true; li.querySelector('.rw-wz__done').hidden = false;
		}
		function initTips() {
			if (tipsDone) return; tipsDone = true;
			var li = root.querySelector('[data-tip=install]'); if (!li || !cfg.pwa || window.self !== window.top) return; /* لا تثبيت من داخل تطبيق وقار */
			li.hidden = false;
			if (installed()) markInstalled();
		}
		window.addEventListener('appinstalled', function () { markInstalled(); });

		/* مساقات المستوى (زر «متابعة») */
		function openLevel() {
			var sv = savedChoice(), lv = root.querySelector('[data-wz-lv]'), body = root.querySelector('[data-wz-lvb]'), ttl = root.querySelector('[data-wz-lvt]');
			if (!lv || (!sv && !cfg.loggedIn)) return;
			body.innerHTML = '<p class="rw-wz__empty">…</p>'; ttl.textContent = '';
			root.classList.add('is-level');
			var f = new FormData(); f.append('action', 'rw_welcome_level'); f.append('n', cfg.nonce); f.append('bag', sv ? (parseInt(sv.bag, 10) || 0) : 0);
			fetch(cfg.ajax, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
				if (r && r.success) { ttl.textContent = r.data.name || ''; body.innerHTML = r.data.html; }
				else { body.innerHTML = '<p class="rw-wz__empty">تعذّر تحميل المساقات.</p>'; }
			}).catch(function () { body.innerHTML = '<p class="rw-wz__empty">تعذّر تحميل المساقات.</p>'; });
		}

		/* فتح وإغلاق (زر الرجوع في الجوال يغلق النافذة أولًا) */
		var bk = rwBack.handle(function () { close(); });
		function open(resumeAt) {
			clearTimeout(finTimer); fin.hidden = true; root.classList.remove('is-fin');
			root.hidden = false; bk.open(); document.documentElement.classList.add('rw-wz-lock');
			Object.keys(panels).forEach(function (k) { panels[k].classList.remove('is-active', 'is-left', 'is-right'); panels[k].classList.add('is-right'); panels[k].setAttribute('aria-hidden', 'true'); });
			cur = null; trail = [];
			if (resumeAt === '5') { trail = ['1', '2', branch()]; }
			var ret = !resumeAt && !!savedChoice(); /* من سبق أن حدد خياراته: نافذة «صفحتي» بدل الخطوات */
			root.classList.toggle('is-return', ret); root.classList.remove('is-level');
			requestAnimationFrame(function () {
				root.classList.add('is-open');
				if (!ret) { show(resumeAt === '5' ? '5' : '1', 1); }
				var c = root.querySelector('.rw-wz__card'); if (c) { c.setAttribute('tabindex', '-1'); c.focus({ preventScroll: true }); }
			});
		}
		function close() {
			clearTimeout(finTimer);
			bk.release();
			root.classList.remove('is-open');
			document.documentElement.classList.remove('rw-wz-lock');
			setTimeout(function () { if (!root.classList.contains('is-open')) { root.hidden = true; } }, 350);
			if (opener && opener.focus) { try { opener.focus(); } catch (e) {} }
		}

		document.addEventListener('click', function (e) {
			var t = e.target.closest && e.target.closest('[data-rw-wizard]');
			if (t) { e.preventDefault(); opener = t; open(); }
		});
		root.addEventListener('click', function (e) {
			if (e.target === root) { if (!root.classList.contains('is-fin')) close(); return; }
			if (e.target.closest('[data-wz-close]')) { close(); return; }
			if (e.target.closest('[data-wz-cont]')) { openLevel(); return; }
			if (e.target.closest('[data-wz-lvback]')) { root.classList.remove('is-level'); return; }
			var redo = e.target.closest('[data-wz-redo]');
			if (redo) { /* يعيد الاختيار من الصفر؛ التقدم في «صفحتي» محفوظ في الخادم ولا نلمسه */
				var msg = redo.getAttribute('data-confirm'); if (msg && !window.confirm(msg)) { return; }
				root.querySelectorAll('input[type=radio]').forEach(function (r) { r.checked = false; });
				trail = []; root.classList.remove('is-return', 'is-level'); show('1', 1); return; }
			if (e.target.closest('[data-wz-next]')) { go(); return; }
			if (e.target.closest('[data-wz-prev]')) { back(); return; }
			var reg = e.target.closest('[data-wz-reg]');
			if (reg) { /* نحفظ الحالة لنكمل من الخطوة 5 بعد التسجيل */
				var r = picked(mode() === 'spec' ? '4' : '3');
				ss('set', JSON.stringify({ t: Date.now(), mode: mode(), url: r ? r.getAttribute('data-url') : '' }));
			}
			if (e.target.closest('[data-wz-install]')) {
				setTimeout(function () {
					var b = pwaBox(); var h = root.querySelector('[data-tip=install] .rw-wz__hint');
					if ((!b || b.hidden) && h && !installed()) { h.hidden = false; }
				}, 700);
			}
		});
		root.addEventListener('change', refresh);
		document.addEventListener('keydown', function (e) {
			if (root.hidden) return;
			var b = pwaBox();
			if (e.key === 'Escape' && !(b && !b.hidden) && !root.classList.contains('is-fin')) { close(); }
			if (e.key === 'Tab' && !(b && !b.hidden)) { /* حبس التركيز داخل النافذة */
				var f = Array.prototype.filter.call(root.querySelectorAll('.rw-wz__card button:not([disabled]):not([hidden]), .rw-wz__card a[href], .rw-wz__card input'), function (x) {
					var p = x.closest('.rw-wz__p'); return x.offsetParent !== null && (!p || p.classList.contains('is-active'));
				});
				if (!f.length) return;
				var first = f[0], last = f[f.length - 1];
				if (e.shiftKey && (document.activeElement === first || document.activeElement === root.querySelector('.rw-wz__card'))) { e.preventDefault(); last.focus(); }
				else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
			}
		});

		applyLabel(); applySaved();

		/* العودة بعد التسجيل: نُكمل من الخطوة 5 بالاختيارات السابقة */
		if (cfg.loggedIn) {
			var saved = null; try { saved = JSON.parse(ss('get') || 'null'); } catch (e) {}
			if (saved && Date.now() - saved.t < 3600000) {
				ss('del');
				var m = root.querySelector('input[name=rwz_mode][value=' + (saved.mode === 'spec' ? 'spec' : 'begin') + ']'); if (m) { m.checked = true; }
				root.querySelectorAll('input[data-url]').forEach(function (r) { if (r.getAttribute('data-url') === saved.url && r.getAttribute('data-type') === (saved.mode === 'spec' ? 'spec' : 'begin')) { r.checked = true; } });
				if (picked(saved.mode === 'spec' ? '4' : '3')) { open('5'); }
			}
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();

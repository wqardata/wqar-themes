/* صفحة عرض المقطع: التشغيل التلقائي مع بدائل Drive، والمقترحات، والإعجاب، والمشاركة */
(function () {
	/* 1) تشغيل مباشر: بالصوت إن أمكن، وإلا صامتًا. فيديو Drive: مصدر بديل ثم مشغّل Drive المضمّن عند الضغط */
	var v = document.querySelector('[data-rw-autoplay]');
	if (v) {
		var box = v.parentNode, raw = box && box.getAttribute('data-rw-fallback'), fb = null;
		if (raw) { try { fb = JSON.parse(raw); } catch (e) {} }
		if (fb && typeof fb === 'object') { fb.embed = rwSafeUrl(fb.embed); fb.alt = rwSafeUrl(fb.alt); fb.thumb = rwSafeUrl(fb.thumb); fb.title = String(fb.title || ''); } else { fb = null; }
		var playMuted = function () {
			var p = v.play();
			if (p && p.catch) p.catch(function () {
				if (!v.isConnected) return;
				v.muted = true;
				var q = v.play(); if (q && q.catch) q.catch(function () {});
			});
		};
		if (fb) {
			var done = false, altTried = false, t;
			var facade = function () {
				if (done) return; done = true; clearTimeout(t);
				box.classList.add('rw-embed--frame');
				box.innerHTML = '';
				var b = document.createElement('button');
				b.type = 'button'; b.className = 'rw-facade';
				b.setAttribute('aria-label', 'تشغيل: ' + (fb.title || ''));
				if (fb.thumb) b.style.backgroundImage = 'url(' + JSON.stringify(fb.thumb) + ')';
				b.innerHTML = '<span class="rw-facade__btn" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>';
				b.addEventListener('click', function () {
					if (!fb.embed) return;
					var f = document.createElement('iframe');
					f.src = fb.embed; f.allow = 'autoplay; fullscreen'; f.allowFullscreen = true; f.title = fb.title || '';
					box.innerHTML = ''; box.appendChild(f);
				});
				box.appendChild(b);
			};
			var fail = function () {
				if (done) return;
				if (v.error && v.error.code === 4) { facade(); return; } /* ترميز غير مدعوم: المصدر البديل هو الملف نفسه */
				if (fb.alt && !altTried) {
					altTried = true; clearTimeout(t);
					v.removeAttribute('crossorigin');
					v.src = fb.alt; v.load();
					var q = v.play(); if (q && q.catch) q.catch(function () {});
					t = setTimeout(function () { if (v.readyState < 1) fail(); }, 9000);
					return;
				}
				facade();
			};
			v.addEventListener('error', fail);
			v.addEventListener('loadedmetadata', function () { done = true; clearTimeout(t); });
			t = setTimeout(function () { if (v.readyState < 1) fail(); }, 9000);
			if (v.error) { fail(); return; }
		}
		playMuted();
	}

	/* 2) قائمة المقاطع المقترحة */
	var list = document.getElementById('rw-list');
	['rw-up', 'rw-down'].forEach(function (id, n) {
		var btn = document.getElementById(id);
		if (!btn || !list) return;
		btn.addEventListener('click', function () { list.scrollBy({ top: (n ? 1 : -1) * list.clientHeight * 0.8, behavior: 'smooth' }); });
	});

	/* 3) الإعجاب: يُحفظ في المتصفح ويُرسل إلى الخادم */
	var lk = document.getElementById('rw-like');
	if (lk) {
		var key = 'rw_liked_' + lk.getAttribute('data-id');
		var n = parseInt(lk.getAttribute('data-count'), 10) || 0;
		var cnt = document.getElementById('rw-like-n');
		/* أرقام 0-9 وفاصل الآلاف نفسه الذي يعرضه الخادم (فلا تتحول إلى أرقام هندية) */
		var sep = lk.getAttribute('data-sep'); if (sep === null) { sep = ','; }
		var fmt = function (v) { return String(v).replace(/\B(?=(\d{3})+(?!\d))/g, sep); };
		var liked = false;
		try { liked = localStorage.getItem(key) === '1'; } catch (e) {}
		var paint = function () {
			lk.classList.toggle('is-on', liked);
			lk.setAttribute('aria-pressed', liked ? 'true' : 'false');
			cnt.textContent = n > 0 ? fmt(n) : '';
		};
		paint();
		lk.addEventListener('click', function () {
			liked = !liked; n = Math.max(0, n + (liked ? 1 : -1)); paint();
			try { liked ? localStorage.setItem(key, '1') : localStorage.removeItem(key); } catch (e) {}
			var fd = new FormData();
			fd.append('action', 'rw_like'); fd.append('id', lk.getAttribute('data-id')); fd.append('like', liked ? '1' : '0');
			fetch(lk.getAttribute('data-ajax'), { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (j) { if (j && j.success && j.data) { n = j.data.count; paint(); } })
				.catch(function () {});
		});
	}

	/* 4) المشاركة: مشاركة الجهاز إن وُجدت، وإلا نسخ الرابط */
	var sh = document.getElementById('rw-share');
	if (sh) {
		sh.addEventListener('click', function () {
			var u = sh.getAttribute('data-url'), title = sh.getAttribute('data-title');
			if (navigator.share) { navigator.share({ title: title, url: u }).catch(function () {}); return; }
			var lbl = sh.querySelector('.rw-act__t');
			var done = function () { var o = lbl.textContent; lbl.textContent = 'تم نسخ الرابط'; setTimeout(function () { lbl.textContent = o; }, 1800); };
			if (navigator.clipboard) { navigator.clipboard.writeText(u).then(done); }
			else { var i = document.createElement('input'); i.value = u; document.body.appendChild(i); i.select(); document.execCommand('copy'); document.body.removeChild(i); done(); }
		});
	}
})();
function rwSafeUrl(u) { u = String(u || '').trim(); return /^https?:\/\//i.test(u) ? u : ''; } /* روابط http(s) فقط: لا javascript: ولا data: من سمات يكتبها كاتب المحتوى */

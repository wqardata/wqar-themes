/* مشغّل فيديو Drive (وسم video عبر Drive API) في الدروس وغيرها: رجوع تلقائي عند الفشل إلى مصدر بديل ثم مشغّل Drive المضمّن.
   دروس الدورات تُحمَّل بـ Ajax، لذلك تُراقَب الإضافات الجديدة للصفحة. صفحة المقطع المنفردة لها منطقها في video.js. */
(function () {
	/* الجوال: مشغّل Drive المضمّن يرسم واجهة الجوال المقصوصة داخل إطار ضيّق. نعرضه بقياس سطح المكتب (800×450) ثم نصغّره بالـ CSS ليملأ العرض */
	var BASE_W = 800, BASE_H = 450;
	function isMobile() { return window.matchMedia && window.matchMedia('(max-width:600px)').matches; }
	function fitScaled(box) {
		var f = box.querySelector('iframe.rw-scaled'); if (!f) return;
		var w = box.clientWidth || box.parentNode.clientWidth, s = w / BASE_W;
		f.style.transform = 'scale(' + s + ')';
		box.style.height = Math.round(BASE_H * s) + 'px';
	}
	function mountScaled(box, src, title) {
		box.innerHTML = '';
		box.classList.add('rw-embed--scaled');
		var f = document.createElement('iframe');
		f.className = 'rw-scaled'; f.src = src; f.title = title || '';
		f.allow = 'autoplay; fullscreen'; f.allowFullscreen = true;
		f.setAttribute('width', BASE_W); f.setAttribute('height', BASE_H);
		box.appendChild(f); fitScaled(box);
	}
	function scanFrames(root) {
		if (!isMobile()) return;
		(root || document).querySelectorAll('.rw-cs-about iframe[src*="drive.google.com"]:not(.rw-scaled), .rw-cs-viewer iframe[src*="drive.google.com"]:not(.rw-scaled), .rw-embed iframe[src*="drive.google.com"]:not(.rw-scaled)').forEach(function (f) {
			if (f.closest('.rw-aud')) return; /* مشغّل الصوت شريط قصير له مقاسه في drive-audio.css، وتصغيره يجعل أزراره لا تُلمس */
			var box = f.parentNode;
			if (!box.classList || !box.classList.contains('rw-embed')) {
				box = document.createElement('div'); box.className = 'rw-embed';
				f.parentNode.insertBefore(box, f);
				f.parentNode.removeChild(f); /* يُحذف الأصل: بقاؤه يعيد هذا الفحص بلا نهاية فتتجمّد الصفحة */
			}
			mountScaled(box, f.getAttribute('src'), f.getAttribute('title'));
		});
	}
	window.addEventListener('resize', function () { document.querySelectorAll('.rw-embed--scaled').forEach(fitScaled); });
	window.addEventListener('orientationchange', function () { setTimeout(function () { document.querySelectorAll('.rw-embed--scaled').forEach(fitScaled); }, 250); });
	function init(v) {
		if (v.getAttribute('data-rw-ready')) return;
		v.setAttribute('data-rw-ready', '1');
		var box = v.parentNode, raw = box && box.getAttribute('data-rw-fallback'), fb = null;
		if (raw) { try { fb = JSON.parse(raw); } catch (e) {} }
		if (!fb || typeof fb !== 'object') return;
		fb.embed = rwSafeUrl(fb.embed); fb.alt = rwSafeUrl(fb.alt); fb.thumb = rwSafeUrl(fb.thumb); fb.title = String(fb.title || '');
		var done = false, altTried = false, t;
		var bad = (function () { try { return JSON.parse(localStorage.getItem('rw_dv_bad') || '{}'); } catch (e) { return {}; } })();
		var remember = function () { try { bad[fb.embed] = 1; localStorage.setItem('rw_dv_bad', JSON.stringify(bad)); } catch (e) {} };
		var facade = function () {
			if (done) return; done = true; clearTimeout(t);
			box.classList.add('rw-embed--frame'); /* مشغّل Drive يحتاج ارتفاعًا أكبر في الجوال (انظر style.css) */
			box.innerHTML = '';
			var b = document.createElement('button');
			b.type = 'button'; b.className = 'rw-facade';
			b.setAttribute('aria-label', 'تشغيل: ' + (fb.title || ''));
			if (fb.thumb) b.style.backgroundImage = 'url(' + JSON.stringify(fb.thumb) + ')';
			b.innerHTML = '<span class="rw-facade__btn" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>';
			b.addEventListener('click', function () {
				if (!fb.embed) return;
				if (isMobile()) { mountScaled(box, fb.embed, fb.title); return; }
				var f = document.createElement('iframe');
				f.src = fb.embed; f.allow = 'autoplay; fullscreen'; f.allowFullscreen = true; f.title = fb.title || '';
				box.innerHTML = ''; box.appendChild(f);
			});
			box.appendChild(b);
		};
		var fail = function () {
			if (done) return;
			if (v.error && v.error.code === 4) { remember(); facade(); return; } /* ترميز غير مدعوم: المصدر البديل هو الملف نفسه، ننتقل مباشرة إلى مشغّل Drive */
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
		/* لا مهلة عند التحميل (متصفحات الهاتف تؤجّل التحميل المسبق)، بل بعد أن يضغط المستخدم تشغيل */
		v.addEventListener('play', function () {
			if (done || t) return;
			t = setTimeout(function () { if (v.readyState < 1) fail(); }, 9000);
		});
		if (bad[fb.embed]) { facade(); return; } /* ملف فشل ترميزه سابقًا في هذا المتصفح */
		if (v.error) fail();
	}
	function scan(root) {
		(root || document).querySelectorAll('video[data-rw-drive]').forEach(init);
		scanFrames(root);
	}
	scan();
	if (window.MutationObserver) {
		new MutationObserver(function (list) {
			for (var i = 0; i < list.length; i++) { if (list[i].addedNodes.length) { scan(); return; } }
		}).observe(document.documentElement, { childList: true, subtree: true });
	}
})();
function rwSafeUrl(u) { u = String(u || '').trim(); return /^https?:\/\//i.test(u) ? u : ''; } /* روابط http(s) فقط: لا javascript: ولا data: من سمات يكتبها كاتب المحتوى */

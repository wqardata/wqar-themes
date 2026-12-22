/* معاينة ملفات مرفقة داخل نافذة منبثقة */
(function () {
	'use strict';
	var last = null, rt = null, bk = rwBack.handle(function () { close(); });

	function close() {
		var m = document.querySelector('.rw-pvmodal');
		bk.release();
		clearTimeout(rt);
		if (m) {
			m.remove(); /* تُزال النافذة فورًا؛ وإعادة إطارات الصفحة تتأجل قليلًا وتتم بالطابور حتى لا يتجمّد الجوال */
			rt = setTimeout(function () { if (window.rwFrames && !document.querySelector('.rw-pvmodal')) rwFrames.resume(); }, 350);
		}
		document.documentElement.classList.remove('rw-pv-open');
		if (last) { try { last.focus({ preventScroll: true }); } catch (e) { last.focus(); } last = null; }
	}

	/* رابط التنزيل: من data-dl على زر المعاينة، وإلا من زر «تنزيل» المجاور له (a[download]) في الحاوية نفسها */
	function dlUrl(btn) {
		if (!btn || !btn.getAttribute) return '';
		var u = btn.getAttribute('data-dl');
		if (!u && btn.parentNode) { var a = btn.parentNode.querySelector('a[download]'); u = a ? a.getAttribute('href') : ''; }
		return u || '';
	}

	/* المعاينة تأتي من سمة data-rw-pv: لا تُدرج كما هي (يستطيع كاتب المحتوى وضع سمة كهذه)، بل يُعاد بناء
	   عنصر واحد معروف (إطار/صورة/صوت/فيديو) بسمات محددة ورابط http(s) فقط. */
	function safePreview(html) {
		var t = document.createElement('template'); t.innerHTML = String(html || '');
		var src = t.content.firstElementChild; if (!src) return '';
		var tag = src.tagName.toLowerCase();
		if (['iframe', 'img', 'audio', 'video'].indexOf(tag) < 0) return '';
		var url = String(src.getAttribute('src') || '').trim();
		if (!/^https?:\/\//i.test(url)) return '';
		var el = document.createElement(tag); el.setAttribute('src', url);
		['loading', 'allow', 'referrerpolicy', 'title', 'alt', 'class', 'preload'].forEach(function (a) { if (src.hasAttribute(a)) el.setAttribute(a, src.getAttribute(a)); });
		['controls', 'playsinline', 'allowfullscreen'].forEach(function (a) { if (src.hasAttribute(a)) el.setAttribute(a, ''); });
		return el.outerHTML;
	}
	function open(btn) { show(btn.getAttribute('data-title') || '', safePreview(btn.getAttribute('data-rw-pv')), btn); }

	/* تُستعمل أيضًا من زر العين في معاينة ملف الدرس (lesson.js) ليظهر بنفس النافذة */
	function show(title, html, btn) {
		close();
		last = btn;
		var m = document.createElement('div');
		m.className = 'rw-pvmodal';
		m.setAttribute('role', 'dialog');
		m.setAttribute('aria-modal', 'true');
		var box = document.createElement('div');
		box.className = 'rw-pvmodal__box';
		var head = document.createElement('div');
		head.className = 'rw-pvmodal__head';
		var t = document.createElement('b');
		t.textContent = title;
		var x = document.createElement('button');
		x.type = 'button';
		x.className = 'rw-pvmodal__x';
		x.setAttribute('aria-label', 'إغلاق');
		x.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
		var acts = document.createElement('div');
		acts.className = 'rw-pvmodal__acts';
		var du = dlUrl(btn);
		if (du) { /* زر التنزيل بجانب زر الإغلاق في كل نوافذ المعاينة */
			var d = document.createElement('a');
			d.className = 'rw-pvmodal__dl';
			d.href = du;
			d.rel = 'noopener';
			d.setAttribute('download', '');
			d.setAttribute('aria-label', 'تنزيل');
			d.title = 'تنزيل';
			d.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19h14"/></svg>';
			acts.appendChild(d);
		}
		acts.appendChild(x);
		head.appendChild(t);
		head.appendChild(acts);
		var body = document.createElement('div');
		body.className = 'rw-pvmodal__body';
		body.className += ' is-loading';
		box.appendChild(head);
		box.appendChild(body);
		m.appendChild(box);
		document.body.appendChild(m);
		clearTimeout(rt);
		document.documentElement.classList.add('rw-pv-open');
		bk.open();
		try { x.focus({ preventScroll: true }); } catch (e) { x.focus(); }
		/* تظهر النافذة أولًا ثم يبدأ العمل الثقيل (تفريغ إطارات الصفحة وتحميل الملف) بعد أول رسم، فيستجيب الزر فورًا */
		requestAnimationFrame(function () {
			setTimeout(function () {
				if (!document.body.contains(m)) return;
				if (window.rwFrames) rwFrames.pause();
				body.innerHTML = html;
				body.classList.remove('is-loading');
			}, 40);
		});
		x.addEventListener('click', close);
		m.addEventListener('click', function (e) { if (e.target === m) { close(); } });
	}

	window.rwPvShow = show;

	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('[data-rw-pv]') : null;
		if (b) { e.preventDefault(); open(b); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && document.querySelector('.rw-pvmodal')) { close(); }
	});
})();

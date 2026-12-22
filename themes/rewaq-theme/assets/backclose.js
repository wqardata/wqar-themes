/* زر «رجوع» في الجوال: النافذة المنبثقة المفتوحة تُغلق أولًا بدل الرجوع إلى الصفحة السابقة.
   الفكرة: عند فتح النافذة نضيف خانة وهمية في سجل المتصفح (نفس الرابط)، فيستهلكها زر الرجوع فتُغلق النافذة.
   وإن أُغلقت النافذة بزر ✕ أو Esc أو الخلفية نُزيل الخانة الوهمية كي لا يحتاج الزائر ضغطتين لاحقًا.

   الاستعمال:  var bk = rwBack.handle(function () { إغلاق النافذة });
               bk.open();     عند الفتح
               bk.release();  في دالة الإغلاق (آمنة إن استُدعيت أكثر من مرة أو من زر الرجوع نفسه) */
(function () {
	'use strict';
	if (window.rwBack) return;
	var stack = [], queue = [], skip = 0, uid = 0, consumed = false, timer = null;

	function flush() { while (!skip && queue.length) { queue.shift()(); } }
	function push(e) {
		try { history.pushState({ rwModal: e.id }, ''); e.pushed = true; } catch (x) { e.pushed = false; }
	}
	/* تنفيذ دالة بعد انتهاء أي رجوع برمجي جارٍ (حتى لا تُمحى خانة أُضيفت للتو) */
	function after(fn) { if (skip) { queue.push(fn); } else { fn(); } }

	function open(fn) {
		var e = { id: 'm' + (++uid), fn: fn, pushed: false };
		stack.push(e);
		after(function () { if (stack.indexOf(e) > -1) push(e); });
		return e;
	}
	function release(e) {
		var i = stack.indexOf(e);
		if (i < 0) return;
		stack.splice(i, 1);
		if (!e.pushed) return;
		var s = history.state;
		if (s && s.rwModal === e.id) { /* الخانة الوهمية ما تزال هي الحالية: نرجع عنها بصمت */
			skip++;
			clearTimeout(timer);
			timer = setTimeout(function () { skip = 0; flush(); }, 800); /* أمان: إن لم يصل popstate لا نُبقي الطابور معلقًا */
			history.back();
		}
	}
	function handle(closeFn) {
		var e = null;
		return {
			open: function () { if (e) return; e = open(function () { e = null; closeFn(); }); },
			release: function () { if (!e) return; var t = e; e = null; release(t); }
		};
	}

	window.addEventListener('popstate', function () {
		consumed = false;
		if (skip) { skip--; consumed = true; if (!skip) { clearTimeout(timer); flush(); } return; }
		if (stack.length) { var e = stack.pop(); consumed = true; e.fn(); return; }
		var s = history.state;
		if (s && s.rwModal) { consumed = true; } /* خانة وهمية قديمة (تقدّم للأمام): لا نفعل شيئًا */
	});

	/* إطارات المعاينة (PDF / Drive / ملفات نصية): عدة عارضات معًا تثقل الجوال وتوقف التطبيق، لذلك:
	   1) تُحمَّل واحدًا بعد الآخر (طابور) وبعد أن تقترب من الشاشة فقط.
	   2) عند فتح نافذة معاينة تُفرَّغ الإطارات الظاهرة، وعند الإغلاق لا تُعاد كلها دفعة واحدة بل بالطابور نفسه.
	   ملاحظة: تغيير src لإطار موجود يضيف خانة في سجل المتصفح فيفسد زر الرجوع؛ لذلك نستبدل العنصر بنسخة جديدة (التحميل الأولي لا يضيف خانة) */
	var FR = '.rw-filepv iframe, .rw-file__pv iframe';
	var fq = [], fbusy = false, fpaused = false;

	function fnext() {
		if (fbusy || fpaused) return;
		var f = fq.shift();
		if (!f) return;
		if (!document.body.contains(f) || !f.getAttribute('data-src')) { fnext(); return; }
		fbusy = true;
		var done = false;
		function fin() {
			if (done) return; done = true; fbusy = false;
			var g = f.parentNode && f.parentNode.querySelector ? f.parentNode.querySelector('.rw-filepv__go') : null;
			if (g) g.remove();
			setTimeout(fnext, 150);
		}
		f.addEventListener('load', fin, { once: true });
		setTimeout(fin, 3000); /* أمان: إن لم يصل حدث load لا يتعلق الطابور */
		f.src = f.getAttribute('data-src'); f.removeAttribute('data-src');
	}
	function fenqueue(f) { if (fq.indexOf(f) < 0) fq.push(f); fnext(); }
	function flazy(box) {
		var f = box.querySelector('iframe[data-src]');
		if (!f) return;
		if (box.classList.contains('rw-filepv') && !box.querySelector('.rw-filepv__go')) {
			var b = document.createElement('div'); b.className = 'rw-filepv__go'; b.textContent = 'جارٍ تحميل المعاينة…'; box.appendChild(b);
		}
		if (!('IntersectionObserver' in window)) { fenqueue(f); return; }
		var io = new IntersectionObserver(function (es) {
			if (es.some(function (en) { return en.isIntersecting; })) { io.disconnect(); fenqueue(f); }
		}, { rootMargin: '200px 0px' });
		io.observe(box);
	}

	window.rwFrames = {
		lazy: flazy,
		pause: function () {
			fpaused = true;
			document.querySelectorAll(FR).forEach(function (f) {
				var s = f.getAttribute('src');
				if (!s || s === 'about:blank') return;
				var n = f.cloneNode(false); n.removeAttribute('src'); n.setAttribute('data-pvsrc', s);
				f.parentNode.replaceChild(n, f);
			});
		},
		resume: function () {
			fpaused = false;
			document.querySelectorAll('iframe[data-pvsrc]').forEach(function (f) {
				var n = f.cloneNode(false); n.setAttribute('data-src', f.getAttribute('data-pvsrc')); n.removeAttribute('data-pvsrc');
				f.parentNode.replaceChild(n, f);
				var box = n.closest ? n.closest('.rw-filepv, .rw-file__pv') : null;
				if (box) flazy(box); else fenqueue(n);
			});
			fnext();
		}
	};

	window.rwBack = {
		open: open, release: release, handle: handle, after: after,
		/* يقرؤها مستمعو popstate الآخرون (مثل cstudy.js) ليتجاهلوا الحدث إذا استهلكته نافذة */
		consumed: function () { return consumed; }
	};
})();

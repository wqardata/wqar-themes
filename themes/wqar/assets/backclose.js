/* زر «رجوع» في الجوال: النافذة المنبثقة المفتوحة تُغلق أولًا بدل الرجوع إلى الصفحة السابقة.
   الفكرة: عند فتح النافذة نضيف خانة وهمية في سجل المتصفح (نفس الرابط)، فيستهلكها زر الرجوع فتُغلق النافذة.
   وإن أُغلقت النافذة بزر ✕ أو Esc أو الخلفية نُزيل الخانة الوهمية كي لا يحتاج الزائر ضغطتين لاحقًا.

   الاستعمال:  var bk = wqBack.handle(function () { إغلاق النافذة });
               bk.open();     عند الفتح
               bk.release();  في دالة الإغلاق (آمنة إن استُدعيت أكثر من مرة أو من زر الرجوع نفسه) */
(function () {
	'use strict';
	if (window.wqBack) return;
	var stack = [], queue = [], skip = 0, uid = 0, consumed = false, timer = null;

	function flush() { while (!skip && queue.length) { queue.shift()(); } }
	function push(e) {
		try { history.pushState({ wqModal: e.id }, ''); e.pushed = true; } catch (x) { e.pushed = false; }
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
		if (s && s.wqModal === e.id) { /* الخانة الوهمية ما تزال هي الحالية: نرجع عنها بصمت */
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
		if (s && s.wqModal) { consumed = true; } /* خانة وهمية قديمة (تقدّم للأمام): لا نفعل شيئًا */
	});

	window.wqBack = {
		open: open, release: release, handle: handle, after: after,
		/* يقرؤها مستمعو popstate الآخرون ليتجاهلوا الحدث إذا استهلكته نافذة */
		consumed: function () { return consumed; }
	};
})();

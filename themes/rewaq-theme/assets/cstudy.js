/* صفحة المساق: فتح الدروس داخل الصفحة، الاشتراك، وزر «تم» (الحالة تُحفظ على حساب المستخدم) */
(function () {
	var C = window.RWC, wrap = document.querySelector('.rw-cstudy');
	if (!C || !wrap) return;
	var viewer = document.getElementById('rw-viewer');

	function post(action, data) {
		var fd = new FormData();
		fd.append('action', action); fd.append('nonce', C.nonce);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); });
	}
	function lessonUrl(id) { var u = new URL(C.url, location.href); u.searchParams.set('lesson', id); return u.toString(); }
	function currentId() { var t = viewer.querySelector('.rw-done'); if (t) return t.getAttribute('data-lesson'); var li = wrap.querySelector('.rw-lessons .is-current'); return li ? li.getAttribute('data-lesson') : ''; }


	/* الجوال: عند فتح درس تصير قائمة الدروس درجًا ينغلق إلى اليمين؛ يفتحه الزر الجانبي فيغطي الدرس،
	   وتُغلقه الخلفية أو زر الإغلاق أو اختيار درس جديد */
	var curr = wrap.querySelector('.rw-cs-curr'), mq = window.matchMedia('(max-width:900px)');
	var tab = null, back = null, bk = rwBack.handle(function () { setDrawer(false); });
	if (curr) {
		tab = document.createElement('button');
		tab.type = 'button'; tab.className = 'rw-curr-tab'; tab.setAttribute('aria-label', 'قائمة الدروس'); tab.setAttribute('aria-expanded', 'false');
		tab.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 5.5 8 12l6.5 6.5"/></svg><span>الدروس</span>';
		back = document.createElement('div'); back.className = 'rw-curr-back'; back.hidden = true;
		var x = document.createElement('button');
		x.type = 'button'; x.className = 'rw-curr-x'; x.setAttribute('aria-label', 'إغلاق القائمة'); x.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 5.5 16 12l-6.5 6.5"/></svg>';
		curr.insertBefore(x, curr.firstChild);
		wrap.appendChild(tab); wrap.appendChild(back);
		tab.addEventListener('click', function () { setDrawer(!wrap.classList.contains('curr-open')); });
		back.addEventListener('click', function () { setDrawer(false); });
		x.addEventListener('click', function () { setDrawer(false); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setDrawer(false); });
		(mq.addEventListener ? mq.addEventListener.bind(mq, 'change') : mq.addListener.bind(mq))(function () { setDrawer(false); });
	}
	function setDrawer(on) {
		if (!curr) return;
		on = !!on && mq.matches && wrap.classList.contains('has-lesson');
		wrap.classList.toggle('curr-open', on);
		tab.setAttribute('aria-expanded', on ? 'true' : 'false');
		back.hidden = !on;
		document.documentElement.classList.toggle('rw-curr-lock', on);
		if (on) bk.open(); else bk.release(); /* زر الرجوع يغلق الدرج أولًا */
		if (on) { var cur = curr.querySelector('.is-current'); if (cur && cur.scrollIntoView) cur.scrollIntoView({ block: 'center' }); }
	}

	function mark(id) {
		wrap.querySelectorAll('.rw-lessons li').forEach(function (li) { li.classList.toggle('is-current', li.getAttribute('data-lesson') === String(id)); });
		var li = wrap.querySelector('.rw-lessons li[data-lesson="' + id + '"]');
		if (li) { var d = li.closest('details'); if (d) d.open = true; }
	}
	function closeViewer() {
		setDrawer(false);
		viewer.hidden = true; viewer.innerHTML = ''; wrap.classList.remove('has-lesson');
		wrap.querySelectorAll('.rw-lessons .is-current').forEach(function (li) { li.classList.remove('is-current'); });
	}
	/* النزول إلى مربع الدرس بحيث يظهر عنوانه تحت الترويسة الثابتة (الهامش من scroll-margin-top في CSS).
	   تحميل الصور أو تغيّر التخطيط قد يزيحان المربع بعد النزول، فنعيد الضبط مرة واحدة ما لم يبدأ المستخدم التمرير. */
	function alignViewer() {
		var touched = false;
		['wheel', 'touchstart', 'keydown'].forEach(function (ev) { window.addEventListener(ev, function () { touched = true; }, { passive: true, once: true }); });
		viewer.scrollIntoView({ behavior: 'smooth', block: 'start' });
		setTimeout(function () {
			if (touched || viewer.hidden) return;
			var want = parseFloat(getComputedStyle(viewer).scrollMarginTop) || 0;
			if (Math.abs(viewer.getBoundingClientRect().top - want) > 6) { viewer.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}, 800);
	}
	function open(id, push) {
		setDrawer(false);
		fetch(C.ajax + '?action=rw_lesson&id=' + encodeURIComponent(id), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j || !j.success) { location.href = lessonUrl(id); return; }
				viewer.innerHTML = j.data.html; viewer.hidden = false; wrap.classList.add('has-lesson');
				mark(id);
				if (window.rwQuizInit) window.rwQuizInit(viewer);
					if (window.rwFilePv) window.rwFilePv(viewer);
				if (push) rwBack.after(function () { history.pushState({ l: id }, '', lessonUrl(id)); });
				alignViewer();
			})
			.catch(function () { location.href = lessonUrl(id); });
	}

	document.addEventListener('click', function (e) {
		var a = e.target.closest('a[data-lesson]');
		if (a && !e.metaKey && !e.ctrlKey && !e.shiftKey && e.button === 0) {
			e.preventDefault(); open(a.getAttribute('data-lesson'), true); return;
		}
		var d = e.target.closest('.rw-done');
		if (d) {
			var id = d.getAttribute('data-lesson'), was = d.classList.contains('is-done');
			if (!was && d.getAttribute('data-needpass') === '1') { alert('انجح في اختبار هذا الدرس أولًا ثم علّمه منجزًا.'); return; } /* شرط النجاح (إعداد المساق) يُفحص أيضًا في الخادم */
			if (!was && C.confirm && !confirm('هل أنهيت هذا الدرس وتريد تعليمه «تم»؟')) return;
			setDone(id, !was);
			post('rw_done', { lesson: id }).then(function (j) {
				if (!j || !j.success) { setDone(id, was); if (j && j.data && j.data.msg) alert(j.data.msg); return; }
				setDone(id, j.data.done);
				document.querySelectorAll('[data-rw-progress]').forEach(function (p) { p.textContent = 'أنجزت ' + j.data.count + ' من ' + j.data.total; });
				var cert = document.querySelector('[data-rw-cert]'), fin = document.getElementById('rw-fin');
				if (j.data.complete && j.data.done) {
					if (fin) { document.dispatchEvent(new CustomEvent('rw:finished')); } /* نافذة الاحتفال */
					else if (C.finish && !cert) { setTimeout(function () { location.href = C.finish; }, 1200); }
				}
				if (cert) {
					var wasHidden = cert.hidden;
					cert.hidden = !j.data.complete;
					if (wasHidden && j.data.complete && !fin) { if (cert.scrollIntoView) cert.scrollIntoView({ behavior: 'smooth', block: 'center' }); document.dispatchEvent(new CustomEvent('rw:complete')); }
				}
			}).catch(function () { setDone(id, was); });
			return;
		}
		var sh = e.target.closest('.rw-share');
		if (sh) {
			var d = { title: sh.getAttribute('data-title'), url: sh.getAttribute('data-url') };
			if (navigator.share) { navigator.share(d).catch(function () {}); }
			else if (navigator.clipboard) { navigator.clipboard.writeText(d.url).then(function () { alert('تم نسخ رابط المساق.'); }); }
			else { prompt('انسخ رابط المساق:', d.url); }
			return;
		}
		var u = e.target.closest('.rw-unsub');
		if (u) {
			if (!confirm('هل تريد إلغاء اشتراكك في هذا المساق؟ يبقى سجل إنجازك محفوظًا إن اشتركت مرة أخرى.')) return;
			u.disabled = true;
			post('rw_unsubscribe', { course: u.getAttribute('data-course') }).then(function (j) {
				if (j && j.success) { location.href = j.data.url; } else { u.disabled = false; alert('تعذّر إلغاء الاشتراك، حدّث الصفحة وحاول مجددًا.'); }
			}).catch(function () { u.disabled = false; });
			return;
		}
		var s = e.target.closest('.rw-sub');
		if (s) { subscribe(s, null); return; }
		var rs = e.target.closest('.rw-rate__s');
		if (rs) { rate(rs); }
	});

	/* الاشتراك: قد يطلب الخادم تأكيد إعادة تعيين التقدّم عند إعادة الاشتراك */
	function subscribe(btn, reset) {
		btn.disabled = true;
		var data = { course: btn.getAttribute('data-course'), lesson: currentId() || '' };
		if (reset !== null) data.reset = reset ? '1' : '0';
		post('rw_subscribe', data).then(function (j) {
			if (j && j.success && j.data.ask) {
				var yes = confirm('هل تريد إعادة تعيين تقدّمك في المساق والبدء من جديد؟\nاضغط «موافق» للبدء من جديد، أو «إلغاء» للاحتفاظ بتقدّمك.');
				subscribe(btn, yes); return;
			}
			if (j && j.success) { location.href = j.data.url; return; }
			btn.disabled = false;
			alert((j && j.data && j.data.msg) || 'تعذّر الاشتراك، حدّث الصفحة وحاول مجددًا.');
		}).catch(function () { btn.disabled = false; });
	}

	/* تقييم المساق بالنجوم */
	function rate(star) {
		var box = star.closest('.rw-rate'), v = +star.getAttribute('data-v');
		post('rw_rate', { course: box.getAttribute('data-course'), value: v }).then(function (j) {
			if (!j || !j.success) { alert((j && j.data && j.data.msg) || 'تعذّر حفظ التقييم.'); return; }
			box.querySelectorAll('.rw-rate__s').forEach(function (b) {
				var on = +b.getAttribute('data-v') <= v;
				b.classList.toggle('is-on', on); b.setAttribute('aria-checked', +b.getAttribute('data-v') === v ? 'true' : 'false');
			});
			var sum = document.querySelector('[data-rw-rate-sum]');
			if (sum) sum.innerHTML = '<b>' + String(j.data.avg).replace('.', '٫') + '</b> <small>(' + j.data.n + ' تقييم)</small>';
		}).catch(function () { alert('تعذّر الاتصال بالخادم.'); });
	}

	function setDone(id, on) {
		wrap.querySelectorAll('.rw-tick[data-lesson="' + id + '"]').forEach(function (t) { t.classList.toggle('is-done', on); });
		document.querySelectorAll('.rw-done[data-lesson="' + id + '"]').forEach(function (b) { b.classList.toggle('is-done', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
	}

	/* فتح الصفحة مباشرة برابط ?lesson=ID (للزائر والمشترك): ننزل إلى المشغل بدل البقاء أعلى الصفحة.
	   لا نتدخل عند إعادة التحميل أو الرجوع (المتصفح يستعيد موضعه)، ولا إن بدأ المستخدم التمرير بنفسه. */
	(function () {
		if (!viewer || viewer.hidden || !wrap.classList.contains('has-lesson')) return;
		if (!new URL(location.href).searchParams.get('lesson') || location.hash) return;
		try { var nav = performance.getEntriesByType('navigation')[0]; if (nav && nav.type !== 'navigate') return; } catch (e) {}
		var touched = false;
		['wheel', 'touchstart', 'keydown', 'mousedown'].forEach(function (ev) { window.addEventListener(ev, function () { touched = true; }, { passive: true, once: true }); });
		function go() { if (!touched) viewer.scrollIntoView({ block: 'start' }); }
		requestAnimationFrame(go);
		window.addEventListener('load', function () { setTimeout(go, 50); }); /* بعد تحميل الصور يتغيّر الطول فنعيد الضبط مرة */
	})();

	window.addEventListener('popstate', function () {
		if (rwBack.consumed()) return; /* أغلق الرجوعُ نافذةً منبثقة، فلا نغيّر الدرس */
		var id = new URL(location.href).searchParams.get('lesson');
		if (id) open(id, false); else closeViewer();
	});

	/* بعد حفظ درجة اختبار: إن صارت الشهادة مستحقة (إنهاء الدروس + النجاح إن اشترطه المساق) تظهر كما لو أُنهي آخر درس */
	document.addEventListener('rw:grade', function (ev) {
		var d = ev.detail || {}, cert = document.querySelector('[data-rw-cert]'), fin = document.getElementById('rw-fin');
		if (!d.cert_ready || !cert || !cert.hidden) return;
		cert.hidden = false;
		if (fin) { document.dispatchEvent(new CustomEvent('rw:finished')); }
		else { if (cert.scrollIntoView) cert.scrollIntoView({ behavior: 'smooth', block: 'center' }); document.dispatchEvent(new CustomEvent('rw:complete')); }
	});

	/* نافذة «نتائجك في الاختبارات»: تُفتح من كبسولة الدرجة وتُغلق بالخلفية أو × أو Esc أو باختيار اختبار */
	var gm = document.getElementById('rw-gmodal'), gOpener = null;
	function gOpen(btn) { if (!gm) return; gOpener = btn || null; gm.hidden = false; document.documentElement.classList.add('rw-gm-open'); var c = gm.querySelector('.rw-gmodal__card'); if (c) c.focus(); }
	function gClose() { if (!gm || gm.hidden) return; gm.hidden = true; document.documentElement.classList.remove('rw-gm-open'); if (gOpener) gOpener.focus(); }
	document.addEventListener('click', function (e) {
		var o = e.target.closest('[data-rw-grades-open]');
		if (o) { e.preventDefault(); gOpen(o); return; }
		if (!gm || gm.hidden) return;
		if (e.target === gm || e.target.closest('[data-rw-gclose]') || e.target.closest('#rw-gmodal a[data-lesson]')) gClose();
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') gClose(); });
})();

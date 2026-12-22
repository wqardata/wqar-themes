/* شهادة الإتمام: زر «الحصول على شهادة» ← نافذة التعهّد ← نافذة الاسم ← إظهار الشهادة وتنزيلها.
 * تعديل الاسم بعد الإصدار يمرّ بنافذة التعهّد أيضًا. */
(function () {
	var C = window.RWC, box = document.querySelector('[data-rw-cert]');
	if (!C || !box) return;
	var layers = box.querySelectorAll('[data-rw-cert-l]'), need = box.getAttribute('data-needname') !== '0';
	var get = box.querySelector('[data-rw-cert-get]'), getWrap = box.querySelector('.rw-cert__get'), stage = box.querySelector('.rw-cert__stage'), act = box.querySelector('.rw-cert__act');
	var dl = box.querySelector('[data-rw-cert-dl]'), ed = box.querySelector('[data-rw-cert-edit]');

	function post(data) {
		var fd = new FormData(); fd.append('action', 'rw_cert_name'); fd.append('nonce', C.nonce);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); });
	}
	function txt(l, n) { return (l.getAttribute('data-tpl') || '').replace(/\{student\}/g, n || ''); }
	function setName(n) {
		box.setAttribute('data-name', n);
		Array.prototype.forEach.call(layers, function (l) { l.textContent = txt(l, n); });
	}
	/* بعد الإصدار: نخفي الزر ونُظهر الشهادة وأزرارها */
	function showIssued() {
		box.setAttribute('data-issued', '1');
		if (getWrap) getWrap.hidden = true;
		if (stage) stage.hidden = false;
		if (act) act.hidden = false;
		box.scrollIntoView({ behavior: 'smooth', block: 'center' });
	}
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }

	/* نافذة التعهّد: نص + مربع إقرار + «التالي» (معطّل حتى يحدّد المربع). تُستدعى قبل الإصدار وقبل كل تعديل للاسم. */
	function pledge(next) {
		if (document.querySelector('.rw-cmodal')) return;
		var P = (C.cert || {}).pledge;
		if (!P) { next(false); return; }
		var m = el('div', 'rw-cmodal'); m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true');
		var h = el('div', 'rw-cmodal__box'), lb = el('label', 'rw-cmodal__chk'), cb = document.createElement('input'); cb.type = 'checkbox';
		lb.appendChild(cb); lb.appendChild(el('span', '', P.check || ''));
		var ac = el('div', 'rw-cmodal__act'), nx = el('button', 'rw-btn', P.next || 'التالي'), no = el('button', 'rw-btn rw-btn--line', 'إلغاء');
		nx.type = 'button'; nx.disabled = true; no.type = 'button';
		ac.appendChild(nx); ac.appendChild(no);
		h.appendChild(el('h3', '', P.title || '')); h.appendChild(el('p', 'rw-cmodal__pledge', P.text || '')); h.appendChild(lb); h.appendChild(ac);
		m.appendChild(h); document.body.appendChild(m);
		var bk = rwBack.handle(function () { m.remove(); }); bk.open();
		function kill() { bk.release(); m.remove(); }
		cb.onchange = function () { nx.disabled = !cb.checked; };
		nx.onclick = function () { if (!cb.checked) return; kill(); next(true); };
		no.onclick = kill;
		m.onkeydown = function (e) { if (e.key === 'Escape') kill(); };
		cb.focus();
	}

	/* نافذة الاسم (مملوءة باسم الحساب مبدئيًا، أو بالاسم المحفوظ عند التعديل) */
	function nameModal(pledged) {
		if (document.querySelector('.rw-cmodal')) return;
		var m = document.createElement('div'); m.className = 'rw-cmodal'; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true');
		m.innerHTML = '<div class="rw-cmodal__box"><h3>🎓 مبارك إتمام المساق!</h3><p>اكتب اسمك كما تريده أن يظهر على الشهادة.</p>' +
			'<input type="text" maxlength="80" autocomplete="name" placeholder="الاسم الكامل"><p class="rw-cmodal__err" aria-live="polite"></p>' +
			'<div class="rw-cmodal__act"><button type="button" class="rw-btn" data-ok>إصدار الشهادة</button><button type="button" class="rw-btn rw-btn--line" data-no>إلغاء</button></div></div>';
		document.body.appendChild(m);
		var bk = rwBack.handle(function () { m.remove(); }); bk.open();
		function kill() { bk.release(); m.remove(); }
		var inp = m.querySelector('input'), err = m.querySelector('.rw-cmodal__err'), ok = m.querySelector('[data-ok]');
		inp.value = box.getAttribute('data-name') || box.getAttribute('data-user') || ''; inp.focus();
		function save() {
			var v = inp.value.trim(); if (!v) { err.textContent = 'اكتب اسمك أولًا.'; inp.focus(); return; }
			ok.disabled = true;
			post({ course: box.getAttribute('data-course'), name: v, pledge: pledged ? '1' : '' }).then(function (j) {
				ok.disabled = false;
				if (j && j.success) { setName(j.data.name); kill(); showIssued(); }
				else err.textContent = (j && j.data && j.data.msg) || 'تعذّر الحفظ، حاول مجددًا.';
			}).catch(function () { ok.disabled = false; err.textContent = 'تعذّر الاتصال.'; });
		}
		ok.onclick = save;
		m.querySelector('[data-no]').onclick = kill;
		inp.onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); save(); } if (e.key === 'Escape') kill(); };
	}

	/* قالب بلا {student}: لا حاجة لكتابة الاسم، فنُصدر الشهادة بعد التعهّد مباشرة (باسم الحساب للسجل) */
	function issueNoName(pledged) {
		post({ course: box.getAttribute('data-course'), name: box.getAttribute('data-user') || 'student', pledge: pledged ? '1' : '' }).then(function (j) {
			if (j && j.success) showIssued(); else alert((j && j.data && j.data.msg) || 'تعذّر الإصدار، حاول مجددًا.');
		});
	}
	function start() { pledge(need ? nameModal : issueNoName); }

	if (get) get.addEventListener('click', start);
	if (ed) ed.addEventListener('click', start); /* تعديل الاسم يمرّ بالتعهّد أيضًا */
	/* زر «احصل على شهادتك» في نافذة التهنئة */
	document.addEventListener('rw:cert-start', function () { if (box.getAttribute('data-issued') !== '1') start(); });

	/* تنزيل: نرسم النصوص على الصورة الأصلية بحجمها الكامل */
	dl.addEventListener('click', function () {
		var name = box.getAttribute('data-name') || '', src = box.getAttribute('data-full');
		var im = new Image(); im.crossOrigin = 'anonymous';
		im.onload = function () {
			try {
				var cv = document.createElement('canvas'); cv.width = im.naturalWidth; cv.height = im.naturalHeight;
				var cx = cv.getContext('2d'); cx.drawImage(im, 0, 0);
				var ff = (layers[0] && getComputedStyle(layers[0]).fontFamily) || 'sans-serif';
				cx.direction = 'rtl'; cx.textBaseline = 'middle';
				Array.prototype.forEach.call(layers, function (l) {
					var t = txt(l, name); if (!t) return;
					cx.textAlign = l.getAttribute('data-align') || 'center'; /* center | right | left (فيزيائية، لا تتبع اتجاه الكتابة) */
					cx.font = '700 ' + (parseFloat(l.getAttribute('data-size')) / 100 * cv.width) + 'px ' + ff; cx.fillStyle = l.getAttribute('data-color');
					cx.fillText(t, parseFloat(l.getAttribute('data-x')) / 100 * cv.width, parseFloat(l.getAttribute('data-y')) / 100 * cv.height);
				});
				cv.toBlob(function (b) {
					var a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = 'certificate-' + (box.getAttribute('data-title') || 'course') + '.png';
					document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
				}, 'image/png');
			} catch (e) { window.open(src, '_blank'); }
		};
		im.onerror = function () { window.open(src, '_blank'); };
		(document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(function () { im.src = src; });
	});
})();

/* لوحة الموقع: فاحص الروابط — يتعرّف على الرابط ويعرض اسمه ونوعه وحجمه ومدته وصفحاته، ويملأ الفارغ، وينبّه عند الخطأ */
(function () {
	'use strict';
	var C = window.wqpInsp, form = document.querySelector('[data-wqp-editor]');
	if (!C || !form) return;

	function want(inp) {
		var n = inp.name || '';
		if (n === 'media_url') return form.getAttribute('data-kind') === 'audio' ? 'audio' : 'video';
		if (/cover/.test(n)) return 'image';
		if (/\[url2?\]$/.test(n)) return 'file';
		return '';
	}
	function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }
	function boxFor(inp) {
		var host = inp.closest('.wqp-urlpick') || inp.parentNode, box = host.nextElementSibling;
		if (!box || !box.classList.contains('wqp-insp')) { box = el('div', 'wqp-insp'); box.setAttribute('aria-live', 'polite'); host.parentNode.insertBefore(box, host.nextSibling); }
		return box;
	}
	function post(data) {
		var fd = new FormData();
		fd.append('action', 'wqp_inspect'); fd.append('nonce', C.nonce);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); });
	}
	function empty(i) { return i && String(i.value || '').trim() === ''; }
	/* حقل مُلئ تلقائيًا (data-wqp-auto) يُعاد ملؤه إن تغيّر الرابط؛ ما كتبه المحرر بيده لا يُمس */
	function fill(i, v) {
		if (!i || v === '' || v == null) return false;
		if (!empty(i) && i.getAttribute('data-wqp-auto') !== '1') return false;
		i.value = v; i.setAttribute('data-wqp-auto', '1'); i.dispatchEvent(new Event('input', { bubbles: true })); return true;
	}
	function auto(i) { return i && (empty(i) || i.getAttribute('data-wqp-auto') === '1'); }
	form.addEventListener('input', function (e) { if (e.isTrusted && e.target && e.target.removeAttribute) e.target.removeAttribute('data-wqp-auto'); }, true);

	function chip(box, icon, text, cls) {
		var c = el('span', 'wqp-insp__c' + (cls ? ' ' + cls : ''));
		var ic = el('span', 'dashicons dashicons-' + icon); ic.setAttribute('aria-hidden', 'true');
		c.appendChild(ic); c.appendChild(document.createTextNode(text)); box.appendChild(c); return c;
	}

	function render(inp, box, d, w, quiet) {
		box.textContent = '';
		box.className = 'wqp-insp' + (d.warn && d.warn.length ? ' is-warn' : ' is-ok');
		var row = el('div', 'wqp-insp__row');
		box.appendChild(row);
		if (!(d.warn && d.warn.length)) chip(row, 'yes-alt', 'الرابط صالح', 'is-good');
		if (d.source) chip(row, 'admin-links', d.source);
		if (d.kindLbl) chip(row, d.kind === 'video' ? 'format-video' : d.kind === 'audio' ? 'format-audio' : d.kind === 'image' ? 'format-image' : 'media-document', d.kindLbl);
		if (d.name) chip(row, 'tag', d.name, 'is-name');
		if (d.size) chip(row, 'database', d.size);
		if (d.duration) chip(row, 'clock', 'المدة ' + d.duration);
		(d.warn || []).forEach(function (m) { var p = el('p', 'wqp-insp__w'); var ic = el('span', 'dashicons dashicons-warning'); p.appendChild(ic); p.appendChild(document.createTextNode(m)); box.appendChild(p); });

		/* ملء الفارغ فقط: لا نستبدل ما كتبه المحرر */
		var filled = [];
		var rowEl = inp.closest('[data-wqp-row]');
		var title = form.querySelector('[name=title]');
		var firstUrl = rowEl ? rowEl === form.querySelector('[data-wqp-row]') : true;
		if (d.title && w !== 'image') {
			if (rowEl) { var rt = rowEl.querySelector('[data-wqp-rowtitle]'); if (fill(rt, d.title)) filled.push('عنوان العنصر'); }
			if (firstUrl && (!d.warn || !d.warn.length) && fill(title, d.title)) filled.push('العنوان');
		}
		/* عدّ الصفحات: ملف PDF، أو ملف Drive لم يُعرف نوعه (العادّ يتحقق من ترويسة PDF بنفسه) */
		var maybePdf = d.pdf || (!d.kind && d.source === 'Google Drive' && !(d.warn && d.warn.length));
		if (maybePdf && w === 'file' && C.pages && !quiet) {
			var rp = rowEl ? rowEl.querySelector('input[name$="[pages]"]') : null, mp = form.querySelector('input[name=pages]');
			if (auto(rp) || (firstUrl && auto(mp))) {
				var pc = chip(row, 'update', 'جارٍ عدّ الصفحات…', 'is-busy');
				post({ url: inp.value.trim(), want: w, mode: 'pages' }).then(function (r) {
					pc.parentNode && pc.parentNode.removeChild(pc);
					if (r && r.success && r.data.pages) {
						chip(row, 'media-document', r.data.pages + ' صفحة');
						var f2 = [];
						if (fill(rp, r.data.pages)) f2.push('عدد صفحات الإصدار');
						if (firstUrl && fill(mp, r.data.pages)) f2.push('عدد الصفحات');
						if (f2.length) box.appendChild(el('p', 'wqp-insp__f', 'مُلئ تلقائيًا: ' + f2.join('، ')));
					} else if (r && r.data && r.data.msg) { box.appendChild(el('p', 'wqp-insp__w', r.data.msg)); }
				}).catch(function () { pc.textContent = 'تعذّر عدّ الصفحات'; });
			}
		}
		if (filled.length) box.appendChild(el('p', 'wqp-insp__f', 'مُلئ تلقائيًا: ' + filled.join('، ')));
	}

	var timers = new WeakMap(), last = new WeakMap();
	function run(inp, now, quiet) {
		var w = want(inp); if (!w) return;
		var u = String(inp.value || '').trim(), box = boxFor(inp);
		clearTimeout(timers.get(inp));
		if (u === '') { box.textContent = ''; box.className = 'wqp-insp'; last.delete(inp); return; }
		if (!/^https?:\/\//i.test(u)) { box.className = 'wqp-insp is-warn'; box.textContent = ''; var p = el('p', 'wqp-insp__w', 'الرابط يجب أن يبدأ بـ https://'); box.appendChild(p); return; }
		if (last.get(inp) === u + '|' + w) return;
		timers.set(inp, setTimeout(function () {
			last.set(inp, u + '|' + w);
			box.className = 'wqp-insp is-busy'; box.textContent = 'جارٍ فحص الرابط…';
			post({ url: u, want: w }).then(function (r) {
				if (String(inp.value || '').trim() !== u) return;
				if (r && r.success) render(inp, box, r.data, w, quiet);
				else { box.className = 'wqp-insp is-warn'; box.textContent = ''; box.appendChild(el('p', 'wqp-insp__w', (r && r.data && r.data.msg) || 'تعذّر فحص الرابط.')); last.delete(inp); }
			}).catch(function () { box.className = 'wqp-insp is-warn'; box.textContent = 'تعذّر فحص الرابط الآن.'; last.delete(inp); });
		}, now ? 0 : 700));
	}
	form.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('input[type=url]')) run(e.target, false); });
	form.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('input[type=url]')) run(e.target, true); });
	form.addEventListener('paste', function (e) { if (e.target.matches && e.target.matches('input[type=url]')) setTimeout(function () { run(e.target, true); }, 0); });

	/* الروابط المحفوظة: فحص هادئ لأول بضعة حقول عند فتح المحرر (دون ملء شيء غير فارغ) */
	var n = 0;
	form.querySelectorAll('input[type=url]').forEach(function (i) { if (!empty(i) && want(i) && n < 8) { n++; setTimeout(function () { run(i, true, true); }, 300 * n); } });
})();

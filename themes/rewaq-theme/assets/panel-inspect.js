/* لوحة الموقع: فاحص الروابط — يتعرّف على الرابط ويعرض اسمه ونوعه وحجمه ومدته وصفحاته، ويملأ الفارغ، وينبّه عند الخطأ */
(function () {
	'use strict';
	var C = window.rwpInsp, form = document.querySelector('[data-rwp-editor]');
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
		var host = inp.closest('.rwp-urlpick') || inp.parentNode, box = host.nextElementSibling;
		if (!box || !box.classList.contains('rwp-insp')) { box = el('div', 'rwp-insp'); box.setAttribute('aria-live', 'polite'); host.parentNode.insertBefore(box, host.nextSibling); }
		return box;
	}
	function post(data) {
		var fd = new FormData();
		fd.append('action', 'rwp_inspect'); fd.append('nonce', C.nonce);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); });
	}
	function empty(i) { return i && String(i.value || '').trim() === ''; }
	function fill(i, v) { if (i && empty(i) && v !== '' && v != null) { i.value = v; i.dispatchEvent(new Event('input', { bubbles: true })); return true; } return false; }

	function chip(box, icon, text, cls) {
		var c = el('span', 'rwp-insp__c' + (cls ? ' ' + cls : ''));
		var ic = el('span', 'dashicons dashicons-' + icon); ic.setAttribute('aria-hidden', 'true');
		c.appendChild(ic); c.appendChild(document.createTextNode(text)); box.appendChild(c); return c;
	}

	function render(inp, box, d, w, quiet) {
		box.textContent = '';
		box.className = 'rwp-insp' + (d.warn && d.warn.length ? ' is-warn' : ' is-ok');
		var row = el('div', 'rwp-insp__row');
		box.appendChild(row);
		if (!(d.warn && d.warn.length)) chip(row, 'yes-alt', 'الرابط صالح', 'is-good');
		if (d.source) chip(row, 'admin-links', d.source);
		if (d.kindLbl) chip(row, d.kind === 'video' ? 'format-video' : d.kind === 'audio' ? 'format-audio' : d.kind === 'image' ? 'format-image' : 'media-document', d.kindLbl);
		if (d.name) chip(row, 'tag', d.name, 'is-name');
		if (d.size) chip(row, 'database', d.size);
		if (d.duration) chip(row, 'clock', 'المدة ' + d.duration);
		(d.warn || []).forEach(function (m) { var p = el('p', 'rwp-insp__w'); var ic = el('span', 'dashicons dashicons-warning'); p.appendChild(ic); p.appendChild(document.createTextNode(m)); box.appendChild(p); });

		/* ملء الفارغ فقط: لا نستبدل ما كتبه المحرر */
		var filled = [];
		var rowEl = inp.closest('[data-rwp-row]');
		var title = form.querySelector('[name=title]');
		var firstUrl = rowEl ? rowEl === form.querySelector('[data-rwp-row]') : true;
		if (d.title && w !== 'image') {
			if (rowEl) { var rt = rowEl.querySelector('[data-rwp-rowtitle]'); if (fill(rt, d.title)) filled.push('عنوان العنصر'); }
			if (firstUrl && (!d.warn || !d.warn.length) && fill(title, d.title)) filled.push('العنوان');
		}
		/* عدّ الصفحات: لملف PDF، ولأي ملف مشترَك لم يُعرف نوعه (مثل Drive بلا مفتاح؛ العادّ نفسه يتحقق أنه PDF).
		   يملأ الفارغ أو ما مُلئ تلقائيًا من قبل (فيُعاد العدّ عند تغيير الرابط)، عبر العدّاد نفسه الذي يستعمله زر «جلب من الملف». */
		var countable = w === 'file' && C.pages && rowEl && (d.pdf || (!d.kind && d.shared !== false && !(d.warn && d.warn.length)));
		if (countable && !quiet && typeof window.rwpCountPages === 'function') {
			var rp = rowEl.querySelector('input[name$="[pages]"]'), mp = form.querySelector('input[name=pages]');
			var needRow = rp && (empty(rp) || rp.getAttribute('data-auto') === '1');
			var needMain = firstUrl && mp && (empty(mp) || mp.getAttribute('data-auto') === '1');
			if (needRow || needMain) {
				var pc = chip(row, 'update', 'جارٍ عدّ الصفحات…', 'is-busy');
				window.rwpCountPages(rowEl, false).then(function (r) {
					pc.parentNode && pc.parentNode.removeChild(pc);
					chip(row, 'media-document', r.n + ' صفحة');
					if (r.filled.length) box.appendChild(el('p', 'rwp-insp__f', 'مُلئ تلقائيًا: ' + r.filled.join('، ')));
				}).catch(function (e) { pc.parentNode && pc.parentNode.removeChild(pc); if (d.pdf) box.appendChild(el('p', 'rwp-insp__w', (e && e.message) || 'تعذّر عدّ الصفحات.')); });
			}
		}
		if (filled.length) box.appendChild(el('p', 'rwp-insp__f', 'مُلئ تلقائيًا: ' + filled.join('، ')));
	}

	var timers = new WeakMap(), last = new WeakMap();
	function run(inp, now, quiet) {
		var w = want(inp); if (!w) return;
		var u = String(inp.value || '').trim(), box = boxFor(inp);
		clearTimeout(timers.get(inp));
		if (u === '') { box.textContent = ''; box.className = 'rwp-insp'; last.delete(inp); return; }
		if (!/^https?:\/\//i.test(u)) { box.className = 'rwp-insp is-warn'; box.textContent = ''; var p = el('p', 'rwp-insp__w', 'الرابط يجب أن يبدأ بـ https://'); box.appendChild(p); return; }
		if (last.get(inp) === u + '|' + w) return;
		timers.set(inp, setTimeout(function () {
			last.set(inp, u + '|' + w);
			box.className = 'rwp-insp is-busy'; box.textContent = 'جارٍ فحص الرابط…';
			post({ url: u, want: w }).then(function (r) {
				if (String(inp.value || '').trim() !== u) return;
				if (r && r.success) render(inp, box, r.data, w, quiet);
				else { box.className = 'rwp-insp is-warn'; box.textContent = ''; box.appendChild(el('p', 'rwp-insp__w', (r && r.data && r.data.msg) || 'تعذّر فحص الرابط.')); last.delete(inp); }
			}).catch(function () { box.className = 'rwp-insp is-warn'; box.textContent = 'تعذّر فحص الرابط الآن.'; last.delete(inp); });
		}, now ? 0 : 700));
	}
	form.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('input[type=url]')) run(e.target, false); });
	form.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('input[type=url]')) run(e.target, true); });
	form.addEventListener('paste', function (e) { if (e.target.matches && e.target.matches('input[type=url]')) setTimeout(function () { run(e.target, true); }, 0); });

	/* الروابط المحفوظة: فحص هادئ لأول بضعة حقول عند فتح المحرر (دون ملء شيء غير فارغ) */
	var n = 0;
	form.querySelectorAll('input[type=url]').forEach(function (i) { if (!empty(i) && want(i) && n < 8) { n++; setTimeout(function () { run(i, true, true); }, 300 * n); } });
})();

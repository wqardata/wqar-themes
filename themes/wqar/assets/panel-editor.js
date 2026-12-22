/* لوحة الموقع: محرر الأقسام — الإصدارات/الأوراق/الكراسات، واختيار الملفات، ومعاينة الأغلفة */
(function () {
	'use strict';
	var form = document.querySelector('[data-wqp-editor]');
	if (!form) return;

	/* ---- اختيار ملف من مكتبة الوسائط إلى حقل رابط ---- */
	function pickUrl(btn) {
		if (!window.wp || !wp.media) return;
		var inp = btn.parentNode.querySelector('input');
		var type = btn.getAttribute('data-type');
		var opts = { title: 'اختر ملفًا', multiple: false, button: { text: 'استخدام' } };
		if (type) opts.library = { type: type };
		var f = wp.media(opts);
		f.on('select', function () {
			var a = f.state().get('selection').first().toJSON();
			inp.value = a.url || '';
			inp.dispatchEvent(new Event('input', { bubbles: true }));
			inp.dispatchEvent(new Event('change', { bubbles: true }));
		});
		f.open();
	}

	/* ---- معاينة الغلاف: صورة، أو صورة ملف Google Drive ---- */
	function driveId(u) {
		var m = /^https?:\/\/drive\.google\.com\/(?:file\/(?:u\/\d+\/)?d\/([A-Za-z0-9_-]+)|(?:open|uc)\?(?:[^#]*&)?id=([A-Za-z0-9_-]+))/.exec(u || '');
		return m ? (m[1] || m[2]) : '';
	}
	function thumbOf(u) {
		u = (u || '').trim();
		if (!/^https?:\/\//i.test(u)) return '';
		var d = driveId(u);
		if (d) return 'https://drive.google.com/thumbnail?id=' + encodeURIComponent(d) + '&sz=w400';
		return /\.(jpe?g|png|gif|webp)(\?|#|$)/i.test(u) ? u : '';
	}
	function refreshCover(box) {
		var inp = box.querySelector('input[type=url]'), img = box.querySelector('.wqp-cover__img'), doc = box.querySelector('.wqp-cover__doc');
		if (!inp || !img) return;
		var src = thumbOf(inp.value);
		/* غلاف PDF (ليس من Drive): أيقونة مستند بدل صورة مكسورة */
		var isPdf = !driveId(inp.value) && /\.pdf(\?|#|$)/i.test((inp.value || '').trim());
		if (doc) doc.hidden = !isPdf;
		var auto = box.getAttribute('data-wqp-auto');
		if (!src && auto) { var a = form.querySelector('[name="' + auto + '"]'); if (a) src = thumbOf(driveId(a.value) ? a.value : ''); }
		if (src) { img.src = src; img.hidden = false; } else { img.removeAttribute('src'); img.hidden = true; }
	}
	function bindCovers(root) {
		(root || form).querySelectorAll('[data-wqp-cover]').forEach(function (box) {
			if (box.getAttribute('data-ready')) return;
			box.setAttribute('data-ready', '1');
			var img = box.querySelector('.wqp-cover__img');
			if (img) img.addEventListener('error', function () { img.hidden = true; });
			refreshCover(box);
		});
	}
	form.addEventListener('input', function (e) {
		var box = e.target.closest ? e.target.closest('[data-wqp-cover]') : null;
		if (box) refreshCover(box);
		if (e.target.name === 'media_url') form.querySelectorAll('[data-wqp-auto]').forEach(refreshCover);
		if (e.target.hasAttribute && e.target.hasAttribute('data-wqp-rowtitle')) {
			var row = e.target.closest('[data-wqp-row]'), t = row && row.querySelector('.wqp-row__t');
			if (t) t.textContent = e.target.value.trim() || t.getAttribute('data-def') || '';
		}
	});

	/* ---- صفوف الإصدارات ---- */
	var rows = form.querySelector('[data-wqp-rows]'), tpl = form.querySelector('[data-wqp-tpl]');
	function number() {
		if (!rows) return;
		var list = rows.querySelectorAll('[data-wqp-row]');
		list.forEach(function (r, i) {
			var n = r.querySelector('.wqp-row__n'); if (n) n.textContent = (i + 1) + '.';
			r.querySelector('[data-wqp-up]').disabled = i === 0;
			r.querySelector('[data-wqp-down]').disabled = i === list.length - 1;
			var t = r.querySelector('.wqp-row__t'); if (t && !t.getAttribute('data-def')) t.setAttribute('data-def', t.textContent);
		});
	}
	var next = rows ? rows.querySelectorAll('[data-wqp-row]').length : 0;
	form.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('button') : null;
		if (!b) return;
		if (b.hasAttribute('data-wqp-pickurl')) { e.preventDefault(); pickUrl(b); return; }
		if (b.hasAttribute('data-wqp-add') && tpl && rows) {
			var html = tpl.innerHTML.replace(/__i__/g, 'n' + (next++));
			var wrap = document.createElement('div'); wrap.innerHTML = html.trim();
			var row = wrap.firstElementChild; rows.appendChild(row); bindCovers(row); number();
			var first = row.querySelector('input[type=text],input[type=url]'); if (first) first.focus();
			form.dispatchEvent(new Event('change', { bubbles: true }));
			return;
		}
		var row = b.closest('[data-wqp-row]');
		if (!row) return;
		if (b.hasAttribute('data-wqp-up') && row.previousElementSibling) { row.parentNode.insertBefore(row, row.previousElementSibling); number(); }
		if (b.hasAttribute('data-wqp-down') && row.nextElementSibling) { row.parentNode.insertBefore(row.nextElementSibling, row); number(); }
		if (b.hasAttribute('data-wqp-del')) {
			var filled = [].some.call(row.querySelectorAll('input'), function (i) { return i.type !== 'hidden' && i.value.trim() !== ''; });
			if (filled && !window.confirm('حذف هذا العنصر وكل بياناته؟')) return;
			row.parentNode.removeChild(row); number();
		}
		form.dispatchEvent(new Event('change', { bubbles: true }));
	});
	/* ترتيب الحقول كما يظهر على الشاشة عند الحفظ */
	form.addEventListener('submit', function () {
		if (!rows) return;
		rows.querySelectorAll('[data-wqp-row]').forEach(function (r, i) {
			r.querySelectorAll('[name^="wqp_files["]').forEach(function (inp) {
				inp.name = inp.name.replace(/^wqp_files\[[^\]]+\]/, 'wqp_files[' + i + ']');
			});
		});
	});
	number();
	bindCovers();

	/* الظهور: حقل كلمة المرور يظهر مع «محمي بكلمة مرور» */
	var vis = form.querySelector('[data-wqp-vis]');
	if (vis) {
		var pass = vis.querySelector('[data-wqp-pass]');
		vis.addEventListener('change', function () {
			var v = vis.querySelector('input[name=vis]:checked');
			if (pass) { pass.hidden = !(v && v.value === 'password'); if (!pass.hidden) pass.focus(); }
		});
	}

	/* تصنيف جديد دون مغادرة الصفحة */
	var ac = form.querySelector('[data-wqp-addcat]');
	if (ac) {
		var acIn = ac.querySelector('input'), acBtn = ac.querySelector('[data-wqp-addcat-btn]');
		var addCat = function () {
			var name = acIn.value.trim(); if (!name) { acIn.focus(); return; }
			acBtn.disabled = true;
			var fd = new FormData(); fd.append('action', 'wqp_add_cat'); fd.append('nonce', ac.getAttribute('data-nonce')); fd.append('name', name);
			fetch(form.getAttribute('data-ajax'), { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (r) {
				acBtn.disabled = false;
				if (!r || !r.success) { alert((r && r.data && r.data.msg) || 'تعذّرت إضافة التصنيف.'); return; }
				var list = form.querySelector('.wqp-cats'), ex = list.querySelector('input[name="cats[]"][value="' + r.data.id + '"]');
				if (ex) { ex.checked = true; } else {
					var l = document.createElement('label'); l.className = 'wqp-check';
					var c = document.createElement('input'); c.type = 'checkbox'; c.name = 'cats[]'; c.value = r.data.id; c.checked = true;
					var t = document.createElement('span'); t.textContent = r.data.name;
					l.appendChild(c); l.appendChild(document.createTextNode(' ')); l.appendChild(t); list.insertBefore(l, list.firstChild);
				}
				acIn.value = '';
				form.dispatchEvent(new Event('change', { bubbles: true }));
			}).catch(function () { acBtn.disabled = false; alert('تعذّرت إضافة التصنيف.'); });
		};
		acBtn.addEventListener('click', addCat);
		acIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); addCat(); } });
	}

	/* قفل التحرير: يُجدَّد كل دقيقتين، وتنبيه إن أخذه غيرك، و«تولّي التحرير» */
	var pid = form.getAttribute('data-id'), lockNonce = form.getAttribute('data-lock');
	var lockMsg = document.querySelector('[data-wqp-lockmsg]'), lockWho = document.querySelector('[data-wqp-lockwho]');
	if (pid && lockNonce) {
		var ping = function (take) {
			var fd = new FormData(); fd.append('action', 'wqp_lock'); fd.append('id', pid); fd.append('nonce', lockNonce); if (take) fd.append('take', '1');
			fetch(form.getAttribute('data-ajax'), { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (r) {
				if (!r || !r.success || !lockMsg) return;
				if (r.data.other) { if (lockWho) lockWho.textContent = r.data.other; lockMsg.hidden = false; } else { lockMsg.hidden = true; }
			}).catch(function () {});
		};
		setInterval(function () { ping(false); }, 120000);
		var take = document.querySelector('[data-wqp-take]');
		if (take) take.addEventListener('click', function () { ping(true); });
	}

})();

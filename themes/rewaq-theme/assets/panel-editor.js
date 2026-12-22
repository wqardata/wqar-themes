/* لوحة الموقع: القوائم (تحديد وإجراءات جماعية) ومحرر الأقسام — الإصدارات، اختيار الملفات، الأغلفة، عدّ الصفحات،
   الظهور، إضافة تصنيف، قفل التحرير، وتحويل المقالة إلى كتاب */
(function () {
	'use strict';

	/* ================= القوائم: تحديد الكل والإجراءات الجماعية ================= */
	document.querySelectorAll('[data-rwp-bulk]').forEach(function (bf) {
		var all = bf.querySelector('[data-rwp-all]'), cnt = bf.querySelector('[data-rwp-selcount]');
		var ones = function () { return [].slice.call(bf.querySelectorAll('[data-rwp-one]')); };
		var upd = function () {
			var n = ones().filter(function (c) { return c.checked; }).length;
			if (cnt) cnt.textContent = n ? ('محدد: ' + n) : '';
			if (all) { all.checked = n > 0 && n === ones().length; all.indeterminate = n > 0 && n < ones().length; }
			bf.classList.toggle('has-sel', n > 0);
		};
		if (all) all.addEventListener('change', function () { ones().forEach(function (c) { c.checked = all.checked; c.closest('.rwp-item').classList.toggle('is-sel', c.checked); }); upd(); });
		bf.addEventListener('change', function (e) { if (e.target.hasAttribute && e.target.hasAttribute('data-rwp-one')) { e.target.closest('.rwp-item').classList.toggle('is-sel', e.target.checked); upd(); } });
		bf.addEventListener('submit', function (e) {
			var n = ones().filter(function (c) { return c.checked; }).length, act = bf.querySelector('select[name=act]').value;
			if (!n) { e.preventDefault(); window.alert('حدّد عنصرًا واحدًا على الأقل.'); return; }
			if (!act) { e.preventDefault(); window.alert('اختر الإجراء أولًا.'); return; }
			if (act === 'delete' && !window.confirm('حذف ' + n + ' عنصر نهائيًا؟ لا يمكن التراجع.')) { e.preventDefault(); return; }
			if (act === 'trash' && !window.confirm('نقل ' + n + ' عنصر إلى سلة المهملات؟')) { e.preventDefault(); }
		});
		upd();
	});

	var form = document.querySelector('[data-rwp-editor]');
	if (!form) return;
	var ED = window.rwpEd || {};

	function post(url, data) {
		var fd = new FormData();
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}

	/* ---- اختيار ملف من مكتبة الوسائط إلى حقل رابط (data-type: نوع أو أكثر بينها مسافة، مثل «image application/pdf») ---- */
	function pickUrl(btn) {
		if (!window.wp || !wp.media) return;
		var inp = btn.parentNode.querySelector('input');
		var type = (btn.getAttribute('data-type') || '').trim();
		var opts = { title: 'اختر ملفًا', multiple: false, button: { text: 'استخدام' } };
		if (type) opts.library = { type: type.indexOf(' ') > -1 ? type.split(/\s+/) : type };
		var f = wp.media(opts);
		f.on('select', function () {
			var a = f.state().get('selection').first().toJSON();
			inp.value = a.url || '';
			inp.dispatchEvent(new Event('input', { bubbles: true }));
			inp.dispatchEvent(new Event('change', { bubbles: true }));
		});
		f.open();
	}

	/* ---- عدد الصفحات: عدّ واحد لكل رابط (يستعمله زر «جلب من الملف» وفاحص الروابط معًا، فلا يتكرر الطلب) ----
	   القيمة المملوءة تلقائيًا تُعلَّم (data-auto) فتُعاد عند تغيير الرابط، وتُلغى العلامة إن كتبها المحرر بيده. */
	var inflight = {};
	function countRequest(url) {
		if (inflight[url]) return inflight[url];
		var p;
		if (window.rwpInsp && window.rwpInsp.pages) {
			p = post(window.rwpInsp.ajax, { action: 'rwp_inspect', nonce: window.rwpInsp.nonce, url: url, mode: 'pages' }).then(function (j) {
				if (j && j.success && j.data && j.data.pages) return j.data.pages;
				throw new Error((j && j.data && j.data.msg) || 'تعذّر عدّ الصفحات.');
			});
		} else if (window.rwBookPages) {
			p = post(window.rwBookPages.ajax, { action: 'rw_book_pages', nonce: window.rwBookPages.nonce, url: url }).then(function (j) {
				if (j && j.success && j.data && j.data.pages) return j.data.pages;
				throw new Error((j && j.data && j.data.message) || 'تعذّر عدّ الصفحات.');
			});
		} else {
			p = Promise.reject(new Error('عدّ الصفحات غير متاح.'));
		}
		inflight[url] = p;
		p.catch(function () {}).then(function () { setTimeout(function () { delete inflight[url]; }, 1500); });
		return p;
	}
	function setAuto(inp, n, force) {
		if (!inp) return false;
		var empty = String(inp.value || '').trim() === '' || inp.value === '0';
		if (!force && !empty && inp.getAttribute('data-auto') !== '1') return false;
		inp.value = n; inp.setAttribute('data-auto', '1');
		inp.dispatchEvent(new Event('change', { bubbles: true }));
		return true;
	}
	/** يعدّ صفحات ملف صف الإصدار ويملأ الحقول. force: من الزر (يستبدل عدد الصف). يعيد وعدًا بما مُلئ. */
	window.rwpCountPages = function (row, force) {
		var url = row && row.querySelector('[name$="[url]"]'), rp = row && row.querySelector('[data-rwp-pages]');
		var u = url ? String(url.value || '').trim() : '';
		if (!/^https?:\/\//i.test(u)) return Promise.reject(new Error('ضع رابط ملف الكتاب أولًا.'));
		var first = row === form.querySelector('[data-rwp-row]'), mp = form.querySelector('input[name=pages]');
		return countRequest(u).then(function (n) {
			if (String((url.value || '')).trim() !== u) return { n: n, filled: [] };
			var filled = [];
			if (setAuto(rp, n, !!force)) filled.push('عدد صفحات الإصدار');
			if (first && setAuto(mp, n, false)) filled.push('عدد الصفحات');
			return { n: n, filled: filled };
		});
	};
	form.addEventListener('input', function (e) {
		/* كتابة يدوية في حقل عدد الصفحات: لم يعد «تلقائيًا» */
		if (e.isTrusted && e.target.matches && e.target.matches('[data-rwp-pages], input[name=pages]')) e.target.removeAttribute('data-auto');
	});
	function fetchPagesBtn(btn) {
		var row = btn.closest('[data-rwp-row]'); if (!row) return;
		var label = btn.textContent; btn.disabled = true; btn.textContent = 'جارٍ العدّ…';
		window.rwpCountPages(row, true).then(function (r) {
			btn.textContent = r.n + ' صفحة ✓'; setTimeout(function () { btn.textContent = label; }, 1800);
		}).catch(function (err) { window.alert(err && err.message ? err.message : 'تعذّر عدّ الصفحات.'); btn.textContent = label; }).then(function () { btn.disabled = false; });
	}

	/* ---- معاينة الغلاف: صورة، أو صورة ملف Google Drive، أو أيقونة PDF ---- */
	function driveId(u) {
		var m = /^https?:\/\/drive\.google\.com\/(?:file\/(?:u\/\d+\/)?d\/([A-Za-z0-9_-]+)|(?:open|uc)\?(?:[^#]*&)?id=([A-Za-z0-9_-]+))/.exec(u || '');
		return m ? (m[1] || m[2]) : '';
	}
	function thumbOf(u) {
		u = (u || '').trim();
		if (!/^https?:\/\//i.test(u)) return '';
		var d = driveId(u);
		if (d) return 'https://drive.google.com/thumbnail?id=' + encodeURIComponent(d) + '&sz=w400';
		return /\.(jpe?g|png|gif|webp|avif)(\?|#|$)/i.test(u) ? u : '';
	}
	function refreshCover(box) {
		var inp = box.querySelector('input[type=url]'), img = box.querySelector('.rwp-cover__img'), doc = box.querySelector('.rwp-cover__doc');
		if (!inp || !img) return;
		var v = (inp.value || '').trim(), src = thumbOf(v);
		var auto = box.getAttribute('data-rwp-auto');
		if (!src && auto) { var a = form.querySelector('[name="' + auto + '"]'); if (a) src = thumbOf(driveId(a.value) ? a.value : ''); }
		var isPdf = !src && /^https?:\/\//i.test(v) && /\.pdf(\?|#|$)/i.test(v);
		if (doc) doc.hidden = !isPdf;
		if (src) { img.src = src; img.hidden = false; } else { img.removeAttribute('src'); img.hidden = true; }
	}
	function bindCovers(root) {
		(root || form).querySelectorAll('[data-rwp-cover]').forEach(function (box) {
			if (box.getAttribute('data-ready')) return;
			box.setAttribute('data-ready', '1');
			var img = box.querySelector('.rwp-cover__img');
			if (img) img.addEventListener('error', function () { img.hidden = true; var doc = box.querySelector('.rwp-cover__doc'); if (doc) doc.hidden = false; });
			refreshCover(box);
		});
	}
	form.addEventListener('input', function (e) {
		var box = e.target.closest ? e.target.closest('[data-rwp-cover]') : null;
		if (box) refreshCover(box);
		if (e.target.name === 'media_url') form.querySelectorAll('[data-rwp-auto]').forEach(refreshCover);
		if (e.target.hasAttribute && e.target.hasAttribute('data-rwp-rowtitle')) {
			var row = e.target.closest('[data-rwp-row]'), t = row && row.querySelector('.rwp-row__t');
			if (t) t.textContent = e.target.value.trim() || t.getAttribute('data-def') || '';
		}
	});

	/* ---- صفوف الإصدارات ---- */
	var rows = form.querySelector('[data-rwp-rows]'), tpl = form.querySelector('[data-rwp-tpl]');
	function number() {
		if (!rows) return;
		var list = rows.querySelectorAll('[data-rwp-row]');
		list.forEach(function (r, i) {
			var n = r.querySelector('.rwp-row__n'); if (n) n.textContent = (i + 1) + '.';
			r.querySelector('[data-rwp-up]').disabled = i === 0;
			r.querySelector('[data-rwp-down]').disabled = i === list.length - 1;
			var t = r.querySelector('.rwp-row__t'); if (t && !t.getAttribute('data-def')) t.setAttribute('data-def', t.textContent);
		});
	}
	var next = rows ? rows.querySelectorAll('[data-rwp-row]').length : 0;
	form.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('button') : null;
		if (!b) return;
		if (b.hasAttribute('data-rwp-pickurl')) { e.preventDefault(); pickUrl(b); return; }
		if (b.hasAttribute('data-rwp-pgfetch')) { e.preventDefault(); fetchPagesBtn(b); return; }
		if (b.hasAttribute('data-rwp-tadd')) { e.preventDefault(); addTerm(b); return; }
		if (b.hasAttribute('data-rwp-tobook-go')) { e.preventDefault(); toBook(b); return; }
		if (b.hasAttribute('data-rwp-add') && tpl && rows) {
			var html = tpl.innerHTML.replace(/__i__/g, 'n' + (next++));
			var wrap = document.createElement('div'); wrap.innerHTML = html.trim();
			var row = wrap.firstElementChild; rows.appendChild(row); bindCovers(row); number();
			var first = row.querySelector('input[type=text],input[type=url]'); if (first) first.focus();
			form.dispatchEvent(new Event('change', { bubbles: true }));
			return;
		}
		var row = b.closest('[data-rwp-row]');
		if (!row) return;
		if (b.hasAttribute('data-rwp-up') && row.previousElementSibling) { row.parentNode.insertBefore(row, row.previousElementSibling); number(); }
		if (b.hasAttribute('data-rwp-down') && row.nextElementSibling) { row.parentNode.insertBefore(row.nextElementSibling, row); number(); }
		if (b.hasAttribute('data-rwp-del')) {
			var filled = [].some.call(row.querySelectorAll('input'), function (i) { return i.type !== 'hidden' && i.value.trim() !== ''; });
			if (filled && !window.confirm('حذف هذا العنصر وكل بياناته؟')) return;
			row.parentNode.removeChild(row); number();
		}
		form.dispatchEvent(new Event('change', { bubbles: true }));
	});
	/* ترتيب الحقول كما يظهر على الشاشة عند الحفظ */
	form.addEventListener('submit', function () {
		if (!rows) return;
		rows.querySelectorAll('[data-rwp-row]').forEach(function (r, i) {
			r.querySelectorAll('[name^="rwp_files["]').forEach(function (inp) {
				inp.name = inp.name.replace(/^rwp_files\[[^\]]+\]/, 'rwp_files[' + i + ']');
			});
		});
	});
	number();
	bindCovers();

	/* ---- الظهور: حقل كلمة المرور ---- */
	var vis = form.querySelector('[data-rwp-vis]'), pw = form.querySelector('[data-rwp-pw]');
	if (vis && pw) vis.addEventListener('change', function () { pw.hidden = vis.value !== 'password'; if (!pw.hidden) pw.focus(); });

	/* ---- إضافة تصنيف جديد ---- */
	function addTerm(btn) {
		var box = btn.closest('[data-rwp-addterm]'), tax = box.getAttribute('data-rwp-addterm');
		var nm = box.querySelector('[data-rwp-tname]'), par = box.querySelector('[data-rwp-tparent]'), msg = box.querySelector('[data-rwp-tmsg]');
		var name = (nm.value || '').trim();
		if (!name) { nm.focus(); return; }
		btn.disabled = true; msg.textContent = '';
		post(ED.ajax, { action: 'rwp_add_term', nonce: ED.termNonce, pt: ED.pt, tax: tax, name: name, parent: par ? par.value : 0 }).then(function (r) {
			if (!r || !r.success) { msg.textContent = (r && r.data && r.data.msg) || 'تعذّرت الإضافة.'; return; }
			var cats = form.querySelector('[data-rwp-cats="' + tax + '"]'), d = r.data;
			var ex = cats.querySelector('[data-term="' + d.id + '"] input');
			if (ex) { ex.checked = true; msg.textContent = 'موجود من قبل، وحُدِّد.'; return; }
			var none = cats.querySelector('[data-rwp-noterms]'); if (none) none.remove();
			var lab = document.createElement('label'); lab.className = 'rwp-check'; lab.setAttribute('data-term', d.id);
			var pl = d.parent ? cats.querySelector('[data-term="' + d.parent + '"]') : null;
			var pad = pl ? (parseInt(pl.style.paddingInlineStart || '0', 10) + 18) : 0;
			lab.style.paddingInlineStart = pad + 'px';
			var cb = document.createElement('input'); cb.type = 'checkbox'; cb.name = 'terms[' + tax + '][]'; cb.value = d.id; cb.checked = true;
			var sp = document.createElement('span'); sp.textContent = d.name;
			lab.appendChild(cb); lab.appendChild(document.createTextNode(' ')); lab.appendChild(sp);
			if (pl && pl.nextSibling) cats.insertBefore(lab, pl.nextSibling); else cats.appendChild(lab);
			if (par) { var op = document.createElement('option'); op.value = d.id; op.textContent = d.name; par.appendChild(op); }
			nm.value = ''; msg.textContent = 'أُضيف «' + d.name + '» وحُدِّد.';
			form.dispatchEvent(new Event('change', { bubbles: true }));
		}).catch(function () { msg.textContent = 'تعذّر الاتصال.'; }).then(function () { btn.disabled = false; });
	}

	/* ---- قفل التحرير: تجديد كل دقيقتين، وتنبيه إن تولّاه غيرك، وتولّي التحرير ---- */
	if (ED.id && ED.lockNonce) {
		var lockMsg = document.querySelector('[data-rwp-lockmsg]');
		var lockPost = function (take) {
			return post(ED.ajax, { action: 'rwp_lock', nonce: ED.lockNonce, id: ED.id, takeover: take ? 1 : 0 }).then(function (r) {
				if (!r || !r.success) return;
				if (r.data.locked && lockMsg) {
					lockMsg.textContent = ''; lockMsg.hidden = false;
					lockMsg.appendChild(document.createTextNode(r.data.by + ' يحرر هذا العنصر الآن؛ إن حفظت فقد تُستبدل تعديلاته. '));
					var b = document.createElement('button'); b.type = 'button'; b.className = 'rwp-btn'; b.textContent = 'تولّي التحرير'; b.setAttribute('data-rwp-takeover', '');
					lockMsg.appendChild(b);
				} else if (lockMsg) { lockMsg.hidden = true; }
			}).catch(function () {});
		};
		document.addEventListener('click', function (e) {
			var b = e.target.closest ? e.target.closest('[data-rwp-takeover]') : null;
			if (!b) return;
			e.preventDefault();
			lockPost(true).then(function () { document.querySelectorAll('[data-rwp-locked]').forEach(function (n) { n.remove(); }); if (lockMsg) lockMsg.hidden = true; });
		});
		setInterval(function () { if (!document.hidden) lockPost(false); }, 120000);
		window.rwpLockPing = lockPost; /* للاختبار */
	}

	/* ---- المقالة: تحويل إلى كتاب (يحفظ المقالة أولًا ثم rewaq/v1/post-to-book) ---- */
	function toBook(btn) {
		var box = btn.closest('[data-rwp-tobook]'), err = box.querySelector('[data-rwp-tobook-err]');
		var mode = (box.querySelector('input[name=tobook_mode]:checked') || {}).value || 'copy';
		if (mode === 'move' && !window.confirm('سيتحول هذا المقال نفسه إلى كتاب ويختفي من المقالات. المتابعة؟')) return;
		err.hidden = true; btn.disabled = true; var label = btn.textContent; btn.textContent = 'جارٍ الحفظ…';
		if (window.tinymce) window.tinymce.triggerSave();
		form.dispatchEvent(new Event('submit', { cancelable: true })); /* ترتيب الحقول وإلغاء تنبيه «تغييرات غير محفوظة» */
		fetch(ED.save, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-RWP-Fetch': '1' } }).then(function (r) {
			if (!r.ok) throw new Error('تعذّر حفظ المقالة قبل التحويل.');
			btn.textContent = 'جارٍ التحويل…';
			return fetch(ED.rest, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': ED.restNonce }, body: JSON.stringify({ id: ED.id, mode: mode }) });
		}).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error((j && j.message) || 'تعذّر التحويل إلى كتاب.'); return j; }); }).then(function (j) {
			var url = String(ED.bookEdit || '').replace('__ID__', j.id);
			if (j.mode === 'move') { window.location.href = url; return; }
			var ex = box.querySelector('[data-rwp-tobook-ex]');
			if (ex) { ex.hidden = false; var a = ex.querySelector('a'); if (a) a.href = url; }
			err.hidden = false; err.className = 'rwp-desc rwp-ok'; err.textContent = j.existing ? 'هذه المقالة نُسخت سابقًا؛ رابط الكتاب أعلاه.' : 'أُنشئ الكتاب. افتحه من الرابط أعلاه.';
			btn.disabled = false; btn.textContent = label;
		}).catch(function (e) { err.hidden = false; err.className = 'rwp-desc rwp-err'; err.textContent = e && e.message ? e.message : 'تعذّر التحويل.'; btn.disabled = false; btn.textContent = label; });
	}
})();

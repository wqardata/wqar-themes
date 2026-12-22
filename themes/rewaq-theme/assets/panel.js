/* لوحة الموقع /lwha: القائمة على الجوال، حقول الألوان والصور، والتنبيه عند ترك تغييرات غير محفوظة */
(function () {
	'use strict';
	var body = document.body;
	var btn = document.querySelector('[data-rwp-menu]');
	function menu(open) { body.classList.toggle('rwp-open', open); if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
	if (btn) btn.addEventListener('click', function () { menu(!body.classList.contains('rwp-open')); });
	var scrim = document.querySelector('[data-rwp-scrim]');
	if (scrim) scrim.addEventListener('click', function () { menu(false); });

	/* الألوان: منتقي اللون والنص متزامنان، و«الافتراضي» يفرغ القيمة */
	document.querySelectorAll('[data-rwp-color]').forEach(function (box) {
		var pick = box.querySelector('input[type=color]'), txt = box.querySelector('input[type=text]'), clr = box.querySelector('[data-rwp-clear]');
		pick.addEventListener('input', function () { txt.value = pick.value; txt.dispatchEvent(new Event('change', { bubbles: true })); });
		txt.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(txt.value)) pick.value = txt.value; });
		clr.addEventListener('click', function () { txt.value = ''; txt.dispatchEvent(new Event('change', { bubbles: true })); });
	});

	/* الصور: مكتبة الوسائط */
	document.querySelectorAll('[data-rwp-media]').forEach(function (box) {
		var inp = box.querySelector('input[type=hidden]'), img = box.querySelector('img'), rm = box.querySelector('[data-rwp-remove]');
		var byId = box.getAttribute('data-store') === 'id', frame = null;
		function changed() { inp.dispatchEvent(new Event('change', { bubbles: true })); }
		box.querySelector('[data-rwp-pick]').addEventListener('click', function () {
			if (!window.wp || !wp.media) return;
			if (!frame) {
				frame = wp.media({ title: 'اختر صورة', multiple: false, library: { type: 'image' }, button: { text: 'استخدام الصورة' } });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					var u = (a.sizes && (a.sizes.medium || a.sizes.full) || a).url;
					inp.value = byId ? a.id : a.url; img.src = u; img.hidden = false; rm.hidden = false; changed();
				});
			}
			frame.open();
		});
		rm.addEventListener('click', function () { inp.value = byId ? '0' : ''; img.removeAttribute('src'); img.hidden = true; rm.hidden = true; changed(); });
	});

	/* تحذير قبل مغادرة صفحة فيها نموذج معدَّل لم يُحفظ */
	var dirty = false;
	document.querySelectorAll('.rwp-main form').forEach(function (f) {
		f.addEventListener('change', function () { dirty = true; });
		f.addEventListener('input', function () { dirty = true; });
		f.addEventListener('submit', function () { dirty = false; });
	});
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

	/* صفحة ووردبريس داخل اللوحة: عنوانها، وتحديث رابط اللوحة ليبقى عند إعادة التحميل */
	var fr = document.querySelector('[data-rwp-frame]');
	if (fr) {
		var base = fr.getAttribute('data-base'), sec = fr.getAttribute('data-sec');
		var tl = document.querySelector('[data-rwp-ftitle]'), ld = document.querySelector('[data-rwp-fload]');
		fr.addEventListener('load', function () {
			if (ld) ld.hidden = true;
			try {
				var w = fr.contentWindow, loc = w.location.href;
				if (tl) tl.textContent = (w.document.title || '').split('‹')[0].split(' — ')[0].trim();
				if (loc.indexOf(base + '/') === 0) {
					var rel = loc.slice(base.length + 1).split('#')[0];
					var u = new URL(location.href); u.searchParams.set('s', sec); u.searchParams.set('go', rel);
					history.replaceState(null, '', u.toString());
				}
				w.addEventListener('beforeunload', function () { if (ld) ld.hidden = false; });
			} catch (e) {}
		});
	}

	/* نسخ رابط الإنقاذ */
	document.querySelectorAll('[data-rwp-copy]').forEach(function (b) {
		b.addEventListener('click', function () {
			var t = b.getAttribute('data-rwp-copy');
			var done = function () { var o = b.textContent; b.textContent = 'نُسخ ✓'; setTimeout(function () { b.textContent = o; }, 1500); };
			if (navigator.clipboard) navigator.clipboard.writeText(t).then(done, function () {}); else { window.prompt('انسخ الرابط:', t); }
		});
	});

	/* تأكيد قبل الإجراءات الحساسة (الحذف) */
	document.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('[data-rwp-confirm]') : null;
		if (a && !window.confirm(a.getAttribute('data-rwp-confirm'))) { e.preventDefault(); }
	});

	/* صفحة القالب: اسم الملف المختار، والسحب والإفلات، ومنع الضغط مرتين أثناء التثبيت */
	document.querySelectorAll('[data-rwp-upload]').forEach(function (f) {
		var drop = f.querySelector('.rwp-drop'), inp = f.querySelector('input[type=file]'), nm = f.querySelector('[data-rwp-fname]');
		inp.addEventListener('change', function () { if (inp.files && inp.files[0]) { nm.textContent = inp.files[0].name; drop.classList.add('has-file'); } });
		['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.add('is-over'); }); });
		['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove('is-over'); }); });
		f.addEventListener('submit', function () { var b = f.querySelector('button[type=submit]'); setTimeout(function () { b.disabled = true; b.textContent = 'جارٍ التثبيت…'; }, 0); });
	});
})();

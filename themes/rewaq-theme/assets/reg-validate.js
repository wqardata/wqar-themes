/* تحقق فوري في نموذج التسجيل: يظهر التنبيه تحت الحقل نفسه دون انتظار زر «إنشاء الحساب».
   القواعد نفسها قواعد الخادم (الخادم يبقى المرجع النهائي). */
(function () {
	'use strict';
	var f = document.querySelector('[data-rw-reg]');
	var C = window.RWM_REG || {};
	if (!f || !C.minPass) { return; }
	f.setAttribute('novalidate', 'novalidate'); /* نعرض رسائلنا بدل فقاعات المتصفح */

	var MIN_PASS = +C.minPass, MIN_ANS = +C.minAns || 2;
	var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

	function norm(s) {
		s = String(s).toLowerCase();
		s = s.replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; })
			.replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; })
			.replace(/[\u064B-\u065F\u0670\u0640]/g, '')
			.replace(/[إأآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
		try { return s.replace(/[^\p{L}\p{N}]+/gu, ''); } catch (e) { return s.replace(/[\s\-_.,،؛:!؟?'"()]+/g, ''); }
	}

	var fields = [];
	function add(el, check) {
		if (!el) { return; }
		var row = el.closest('.rw-reg__row') || el.parentNode;
		var err = document.createElement('span');
		err.className = 'rw-reg__err'; err.id = (el.id || 'f' + fields.length) + '_err';
		err.setAttribute('role', 'alert'); err.hidden = true;
		row.appendChild(err);
		var o = { el: el, err: err, check: check, touched: false, bad: false };
		fields.push(o);
		function run(force) {
			if (!force && !o.touched) { return !o.bad; }
			var m = check(el.value, force || o.touched);
			show(o, m);
			return !m;
		}
		el.addEventListener('input', function () { o.touched = el.value !== '' || o.touched; run(false); });
		el.addEventListener('change', function () { o.touched = true; run(true); });
		el.addEventListener('blur', function () { o.touched = true; run(true); });
		o.run = run;
		return o;
	}
	function show(o, msg) {
		o.bad = !!msg;
		o.err.textContent = msg || '';
		o.err.hidden = !msg;
		if (msg) { o.el.setAttribute('aria-invalid', 'true'); o.el.setAttribute('aria-describedby', o.err.id); }
		else { o.el.removeAttribute('aria-invalid'); o.el.removeAttribute('aria-describedby'); }
	}
	function q(n) { return f.querySelector('[name="' + n + '"]'); }

	/* الاسم */
	add(q('rwm_name'), function (v) {
		v = v.replace(/\s+/g, ' ').trim();
		return v.length < 2 ? 'اكتب اسمك الكامل.' : '';
	});

	/* البريد: صيغته فورًا، ثم هل هو مسجّل مسبقًا (بعد التوقف عن الكتابة) */
	var email = q('rwm_email'), taken = {}, stamp = 0, timer = 0, pendingMail = '';
	var TAKEN_MSG = 'هذا البريد مسجّل مسبقًا. سجّل دخولك، أو استعد كلمة السر إن نسيتها.';
	var eo = add(email, function (v, force) {
		v = v.trim();
		if (v === '') { return force ? 'اكتب بريدًا إلكترونيًا صحيحًا.' : ''; }
		if (!EMAIL_RE.test(v)) { return 'اكتب بريدًا إلكترونيًا صحيحًا.'; }
		return taken[v.toLowerCase()] ? TAKEN_MSG : '';
	});
	function lookup() {
		var v = email.value.trim().toLowerCase();
		if (!C.ajax || !EMAIL_RE.test(v) || v in taken) { return; }
		var my = ++stamp; pendingMail = v;
		var fd = new FormData();
		fd.append('action', 'rwm_email_free'); fd.append('n', C.nonce); fd.append('e', v);
		fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (r) {
				if (!r || !r.success) { return; }
				taken[v] = !r.data.free;
				if (my === stamp || email.value.trim().toLowerCase() === v) { eo.touched = true; eo.run(true); }
			}).catch(function () {}).then(function () { if (pendingMail === v) { pendingMail = ''; } });
	}
	email.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(lookup, 600); });
	email.addEventListener('blur', function () { clearTimeout(timer); lookup(); });

	/* النوع (ذكر / أنثى) */
	var gr = [].slice.call(f.querySelectorAll('[name="rwm_gender"]'));
	if (gr.length) {
		var grow = gr[0].closest('.rw-reg__row'), gerr = document.createElement('span');
		gerr.className = 'rw-reg__err'; gerr.id = 'rwm_gender_err'; gerr.setAttribute('role', 'alert'); gerr.hidden = true;
		grow.appendChild(gerr);
		var go = { el: gr[0], err: gerr, touched: false, bad: false };
		go.run = function () {
			var ok = gr.some(function (r) { return r.checked; });
			show(go, ok ? '' : 'اختر النوع (ذكر أو أنثى).');
			return ok;
		};
		gr.forEach(function (r) { r.addEventListener('change', function () { go.touched = true; go.run(); }); });
		fields.push(go);
	}

	/* كلمة السر وتأكيدها (التطابق يُفحص أثناء الكتابة في أي من الخانتين) */
	var p1 = q('rwm_pass'), p2 = q('rwm_pass2');
	var o1 = add(p1, function (v, force) {
		if (v === '') { return force ? 'اكتب كلمة السر.' : ''; }
		return v.length < MIN_PASS ? 'كلمة السر لا تقل عن ' + MIN_PASS + ' أحرف.' : '';
	});
	var o2 = add(p2, function (v, force) {
		if (v === '') { return force ? 'أعد كتابة كلمة السر.' : ''; }
		return v !== p1.value ? 'كلمتا السر غير متطابقتين.' : '';
	});
	p1.addEventListener('input', function () { if (p2.value !== '') { o2.touched = true; o2.run(true); } });

	/* الأسئلة الأمنية وإجاباتها */
	for (var i = 1; i <= 3; i++) {
		(function (i) {
			var s = q('rwm_q[' + i + ']'), a = q('rwm_a[' + i + ']');
			add(s, function (v, force) { return v === '' && force ? 'اختر السؤال الأمني رقم ' + i + '.' : ''; });
			add(a, function (v, force) {
				if (v.trim() === '') { return force ? 'اكتب إجابة السؤال الأمني رقم ' + i + '.' : ''; }
				return norm(v).length < MIN_ANS ? 'الإجابة لازم تكون ' + (MIN_ANS === 2 ? 'حرفين' : MIN_ANS + ' أحرف') + ' على الأقل (حروف أو أرقام).' : '';
			});
		})(i);
	}

	/* عند الإرسال: تُفحص كل الحقول ويُنقل التركيز إلى أول حقل به خطأ */
	f.addEventListener('submit', function (e) {
		var first = null;
		fields.forEach(function (o) {
			o.touched = true;
			if (!o.run(true) && !first) { first = o.el; }
		});
		if (!first && pendingMail) { /* فحص البريد لم ينتهِ: لا نمنع الإرسال، والخادم يتحقق */ }
		if (first) {
			e.preventDefault();
			try { first.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (x) {}
			first.focus({ preventScroll: true });
		}
	});
})();

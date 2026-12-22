/* زر إظهار/إخفاء كلمة السر + تنبيه لوحة المفاتيح + تحذير الحروف العربية (واجهة فقط، لا يغيّر أي قيمة مُرسلة) */
(function () {
	'use strict';
	var AR = /[\u0600-\u06FF]/;
	var EYE = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
	var EYE_OFF = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.9 10.9 0 0 1 12 19C5.6 19 2 12 2 12a18.5 18.5 0 0 1 5.1-5.9M9.9 5.1A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2M1 1l22 22"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

	function setup(input, idx) {
		if (input.getAttribute('data-rw-pw')) return;
		input.setAttribute('data-rw-pw', '1');

		var wrap = document.createElement('span');
		wrap.className = 'rw-pw';
		input.parentNode.insertBefore(wrap, input);
		wrap.appendChild(input);

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'rw-pw__btn';
		btn.setAttribute('aria-label', 'إظهار كلمة السر');
		btn.setAttribute('aria-pressed', 'false');
		btn.innerHTML = EYE;
		wrap.appendChild(btn);

		var after = wrap, hint = null;
		/* السطر المساعد: لا يتكرر على خانة «أعد كتابة كلمة السر» (أسماؤها تنتهي بـ 2) */
		if (!/2$/.test(input.name || '')) {
			hint = document.createElement('span');
			hint.className = 'rw-pw__hint';
			hint.textContent = 'تأكد أن لوحة المفاتيح على اللغة الإنجليزية';
			after.parentNode.insertBefore(hint, after.nextSibling);
			after = hint;
		}
		var warn = document.createElement('span');
		warn.className = 'rw-pw__warn';
		warn.setAttribute('role', 'status');
		warn.setAttribute('aria-live', 'polite');
		warn.hidden = true;
		warn.textContent = 'كلمة السر فيها حروف عربية';
		after.parentNode.insertBefore(warn, after.nextSibling);

		function show(on) {
			input.type = on ? 'text' : 'password';
			btn.setAttribute('aria-label', on ? 'إخفاء كلمة السر' : 'إظهار كلمة السر');
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			btn.innerHTML = on ? EYE_OFF : EYE;
		}
		btn.addEventListener('click', function () {
			show(input.type === 'password');
			input.focus();
		});
		input.addEventListener('input', function () {
			warn.hidden = !AR.test(input.value);
		});
		if (input.form && !input.form.getAttribute('data-rw-pw-form')) {
			input.form.setAttribute('data-rw-pw-form', '1');
			input.form.addEventListener('submit', function () {
				var list = input.form.querySelectorAll('input[data-rw-pw]');
				for (var i = 0; i < list.length; i++) { if (list[i].type === 'text') list[i].type = 'password'; }
			});
		}
	}

	function init() {
		var list = document.querySelectorAll('.rw-reg__form input[type="password"], form input[type="password"][name^="rwm_"], form input[type="password"][name^="rwp_"]');
		for (var i = 0; i < list.length; i++) setup(list[i], i);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();

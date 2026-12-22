/* نافذة إتمام المساق: تُفتح بالحدث rw:finished الذي يطلقه cstudy.js عند تعليم آخر درس «تم» */
(function () {
	function boot() {
		var root = document.getElementById('rw-fin'); if (!root) return;
		var timer = null, bk = rwBack.handle(function () { close(); });
		function open() {
			clearTimeout(timer); root.hidden = false; bk.open(); document.documentElement.classList.add('rw-fin-lock');
			var c = root.querySelector('[data-fin-cert]'); if (c) { c.hidden = !document.querySelector('[data-rw-cert]'); }
			root.classList.remove('is-open'); void root.offsetWidth; root.classList.add('is-open');
			var card = root.querySelector('.rw-fin__card'); if (card) { card.focus({ preventScroll: true }); }
		}
		function close() {
			bk.release(); root.classList.remove('is-open'); document.documentElement.classList.remove('rw-fin-lock');
			timer = setTimeout(function () { root.hidden = true; }, 300);
		}
		document.addEventListener('rw:finished', open);
		root.addEventListener('click', function (e) {
			if (e.target === root || e.target.closest('[data-fin-close]')) { close(); return; }
			if (e.target.closest('[data-fin-cert]')) { /* ننتقل لقسم الشهادة، وتفتح cert.js نافذة الاسم إن لم يُكتب */
				close();
				var cert = document.querySelector('[data-rw-cert]');
				if (cert) { cert.hidden = false; if (cert.scrollIntoView) { cert.scrollIntoView({ behavior: 'smooth', block: 'center' }); } document.dispatchEvent(new CustomEvent('rw:cert-start')); }
			}
		});
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !root.hidden) close(); });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();

/* صفحة الدراسة: طيّ وفتح وحدات قائمة الدروس */
(function () {
	document.querySelectorAll('.rw-study__un').forEach(function (b) {
		b.addEventListener('click', function () {
			var open = b.getAttribute('aria-expanded') === 'true';
			b.setAttribute('aria-expanded', open ? 'false' : 'true');
			b.classList.toggle('is-cl', open);
			var l = document.getElementById(b.getAttribute('aria-controls'));
			if (l) l.hidden = open;
		});
	});
	var cur = document.querySelector('.rw-study__ls a.is-cur');
	if (cur && cur.scrollIntoView) { cur.scrollIntoView({ block: 'nearest' }); }
})();

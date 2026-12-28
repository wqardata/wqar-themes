/* فئات المطبوعات: قائمة منسدلة تتبدل بها الكتب في مكانها بلا إعادة تحميل. وعند أي خلل يُفتح الرابط فتحًا عاديًا */
(function () {
'use strict';
var g = document.querySelector('.sx-gr'), box = g && g.closest('.sx'), n = 0, t = 0;
if (!g) return;
var s = g.querySelector('summary'), all = [].slice.call(g.querySelectorAll('a')), top = g.querySelectorAll('.sx-gr__v span');
function shut(back) {
	if (!g.open || t) return;
	g.classList.add('is-out');
	t = setTimeout(function () { t = 0; g.open = false; g.classList.remove('is-out'); }, 150);
	if (back) s.focus({ preventScroll: true });
}
s.addEventListener('click', function (e) { if (g.open) { e.preventDefault(); shut(); } });
document.addEventListener('pointerdown', function (e) { if (!g.contains(e.target)) shut(); });
g.addEventListener('focusout', function (e) { if (e.relatedTarget && !g.contains(e.relatedTarget)) shut(); });
g.addEventListener('keydown', function (e) {
	if (e.key === 'Escape') return shut(true);
	if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
	e.preventDefault(); g.open = true;
	var i = all.indexOf(document.activeElement);
	all[(i + (e.key === 'ArrowDown' ? 1 : i < 0 ? 0 : -1) + all.length) % all.length].focus();
});
g.addEventListener('click', function (e) {
	var a = e.target.closest('a');
	if (!a || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || !window.fetch) return;
	e.preventDefault(); shut(true);
	if (a.classList.contains('is-on')) return;
	var k = ++n;
	all.forEach(function (x, i) {
		x.classList.toggle('is-on', x === a); top[i].classList.toggle('is-on', x === a);
		if (x === a) x.setAttribute('aria-current', 'true'); else x.removeAttribute('aria-current');
	});
	box.classList.add('sx-wait');
	fetch(a.href, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.text(); }).then(function (t) {
		if (k !== n) return;
		var d = new DOMParser().parseFromString(t, 'text/html').querySelector('.sx'), h = d && d.querySelector('.sx-hd'), c = d && d.querySelector('h1 small');
		if (!h || !d.querySelector('.sx-bk')) throw 0;
		while (box.lastElementChild !== g.closest('.sx-hd')) box.lastElementChild.remove();
		while (h.nextElementSibling) box.appendChild(document.adoptNode(h.nextElementSibling));
		if (c) box.querySelector('h1 small').textContent = c.textContent;
		history.replaceState(history.state, '', a.href);
		box.classList.remove('sx-wait');
	}).catch(function () { if (k === n) location.href = a.href; });
});
})();

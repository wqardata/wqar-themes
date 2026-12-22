/* تصفية المساقات في صفحة واحدة دون إعادة تحميل: قائمة للمجموعات وقائمة للحقائب وحقل بحث، وتُجمع معًا */
(function () {
	var box = document.querySelector('[data-rw-filters]');
	if (!box) return;
	var cards = Array.prototype.slice.call(document.querySelectorAll('.rw-grid > .rw-card'));
	var none = document.querySelector('.rw-filters__none'), count = document.querySelector('.rw-filters__n');
	var q = box.querySelector('input[type=search]');
	var selects = {};
	Array.prototype.forEach.call(box.querySelectorAll('select[data-key]'), function (s) { selects[s.getAttribute('data-key')] = s; });
	/* توحيد الحروف: يتجاهل التشكيل والهمزات وتاء مربوطة/هاء وياء/ألف مقصورة */
	function norm(t) { return String(t || '').toLowerCase().replace(/[ً-ْـ]/g, '').replace(/[إأآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/\s+/g, ' ').trim(); }
	var txt = cards.map(function (c) { var h = c.querySelector('.rw-card__title'), a = c.querySelector('.rw-card__sub'); return norm((h ? h.textContent : c.textContent) + ' ' + (a ? a.textContent : '')); });
	var noun = box.getAttribute('data-noun') || 'مساق', keys = Object.keys(selects);
	function val(k) { return selects[k] ? selects[k].value : ''; }
	function has(card, key, id) { return id === '' || (card.getAttribute('data-' + key) || '').split(',').indexOf(id) > -1; }
	function apply() {
		var shown = 0, v = q ? norm(q.value) : '';
		cards.forEach(function (c, i) {
			var ok = keys.every(function (k) { return has(c, k, val(k)); }) && (!v || txt[i].indexOf(v) > -1);
			c.hidden = !ok; if (ok) shown++;
		});
		if (none) none.hidden = shown > 0;
		if (count) count.textContent = (keys.some(function (k) { return val(k); }) || v) ? shown + ' من ' + cards.length + ' ' + noun : '';
	}
	function sync() {
		if (!(window.history && history.replaceState)) return;
		var p = new URLSearchParams();
		keys.forEach(function (k) { if (val(k)) p.set(k, val(k)); });
		history.replaceState(null, '', location.pathname + (p.toString() ? '?' + p.toString() : ''));
	}
	var p0 = new URLSearchParams(location.search);
	keys.forEach(function (k) {
		var v = p0.get(k) || '';
		if (selects[k] && v) { selects[k].value = v; if (selects[k].value !== v) selects[k].value = ''; }
	});
	box.addEventListener('change', function () { apply(); sync(); });
	if (q) q.addEventListener('input', apply);
	apply();
})();

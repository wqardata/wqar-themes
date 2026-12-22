/* صفحة المساق: المشاركة (مشاركة الجهاز أو نسخ الرابط) */
(function () {
	var b = document.getElementById('rw-share-c');
	if (!b) return;
	b.addEventListener('click', function () {
		var u = b.getAttribute('data-url'), t = b.getAttribute('data-title');
		if (navigator.share) { navigator.share({ title: t, url: u }).catch(function () {}); return; }
		var ok = function () { var o = b.title; b.title = 'تم نسخ الرابط'; b.classList.add('is-ok'); setTimeout(function () { b.title = o; b.classList.remove('is-ok'); }, 1800); };
		if (navigator.clipboard) { navigator.clipboard.writeText(u).then(ok); }
	});
})();

(function () {
	var o = window.RW_IP || {};
	var isImg = function (t) { return t && t.closest && t.closest('img,picture,.rw-card__thumb,.rw-thumb'); };
	if (o.ctx) {
		document.addEventListener('contextmenu', function (e) { if (isImg(e.target)) e.preventDefault(); });
	}
	if (o.drag) {
		document.addEventListener('dragstart', function (e) { if (e.target && e.target.tagName === 'IMG') e.preventDefault(); });
		var mark = function (root) {
			(root.querySelectorAll ? root.querySelectorAll('img') : []).forEach(function (i) { i.setAttribute('draggable', 'false'); });
		};
		mark(document);
		new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { if (n.tagName === 'IMG') n.setAttribute('draggable', 'false'); else mark(n); } }); }); }).observe(document.documentElement, { childList: true, subtree: true });
	}
})();

/* معاينة حية لألوان الموقع داخل المظهر ← تخصيص */
(function (api) {
	'use strict';
	var map = window.RWColors || {};
	function targets(scope) {
		return scope ? Array.prototype.slice.call(document.querySelectorAll(scope)) : [document.documentElement];
	}
	Object.keys(map).forEach(function (id) {
		var m = map[id];
		api(id, function (setting) {
			setting.bind(function (val) {
				var v = val && /^#[0-9a-f]{3,6}$/i.test(val) ? val : m.def;
				targets(m.scope).forEach(function (el) { el.style.setProperty(m.var, v); });
			});
		});
	});
})(wp.customize);

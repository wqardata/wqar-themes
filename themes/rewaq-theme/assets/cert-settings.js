/* صفحة الإعدادات العامة: تركيب محرّر الشهادة وربطه بحقول النموذج */
jQuery(function ($) {
	var $box = $('#rw-cert-editor'); if (!$box.length) return;
	var layers = []; try { layers = JSON.parse($('#rw-cert-layers').val() || '[]'); } catch (e) {}
	RWCertEditor.mount($box, { id: $('#rw-cert-id').val(), url: $box.attr('data-url'), layers: layers }, function (s) {
		$('#rw-cert-id').val(s.id || 0); $('#rw-cert-layers').val(JSON.stringify(s.layers));
	});
});

/* شاشة إضافة الفيديو/الصوتي: رفع أو اختيار ملف من مكتبة الوسائط */
jQuery(function ($) {
	$('#rw-media-pick').on('click', function (e) {
		e.preventDefault();
		var kind = $('#rw-video-box').data('kind') === 'audio' ? 'audio' : 'video';
		var frame = wp.media({ title: kind === 'audio' ? 'اختر ملفًا صوتيًا' : 'اختر ملف فيديو', multiple: false, library: { type: kind } });
		frame.on('select', function () {
			$('#rw-media-url').val(frame.state().get('selection').first().toJSON().url);
		});
		frame.open();
	});
});

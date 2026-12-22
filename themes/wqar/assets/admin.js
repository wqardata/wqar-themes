jQuery(function ($) {
	var $box = $('#wqar-files');
	if (!$box.length) return;
	var next = parseInt($box.data('next'), 10) || 0;

	/* إعادة ترقيم أسماء الحقول بحسب ترتيب الصفوف الحالي */
	function reindex() {
		$box.children('.wqar-file').each(function (i) {
			$(this).find('input').each(function () {
				this.name = this.name.replace(/wqar_files\[[^\]]*\]/, 'wqar_files[' + i + ']');
			});
		});
	}

	$('#wqar-add-file').on('click', function () {
		$box.append($('#wqar-file-tpl').html().replace(/__i__/g, next++));
		reindex();
	});

	$box.on('click', '.wqar-file__del', function () {
		var $row = $(this).closest('.wqar-file');
		if ($box.children('.wqar-file').length > 1) { $row.remove(); }
		else { $row.find('input').val(''); }
		reindex();
	});

	$box.on('click', '.wqar-file__up', function () {
		var $row = $(this).closest('.wqar-file');
		$row.prev('.wqar-file').before($row);
		reindex();
	});

	$box.on('click', '.wqar-file__down', function () {
		var $row = $(this).closest('.wqar-file');
		$row.next('.wqar-file').after($row);
		reindex();
	});

	/* اختيار أو رفع ملف من مكتبة الوسائط للصف الحالي فقط */
	$box.on('click', '.wqar-file__pick', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.wqar-file');
		var frame = wp.media({ title: 'اختر ملفًا', multiple: false });
		frame.on('select', function () {
			$row.find('.wqar-file__url').val(frame.state().get('selection').first().toJSON().url);
		});
		frame.open();
	});

	/* الرابط الثاني (كراسات التعليم) */
	$box.on('click', '.wqar-file__pick2', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.wqar-file');
		var frame = wp.media({ title: 'اختر ملفًا', multiple: false });
		frame.on('select', function () {
			$row.find('.wqar-file__url2').val(frame.state().get('selection').first().toJSON().url);
		});
		frame.open();
	});

	/* اختيار أو رفع ملف الغلاف الخارجي للصف الحالي */
	$box.on('click', '.wqar-file__cover-pick', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.wqar-file');
		var frame = wp.media({ title: 'اختر ملف الغلاف', multiple: false });
		frame.on('select', function () {
			$row.find('.wqar-file__cover').val(frame.state().get('selection').first().toJSON().url);
		});
		frame.open();
	});
});

/* ===== شاشة المرئي والصوتي ===== */
jQuery(function ($) {
	var $wrap = $('#wqar-media');
	if (!$wrap.length) return;
	var kind = $wrap.data('kind') === 'audio' ? 'audio' : 'video';

	/* رفع أو اختيار ملف فيديو أو صوت بحسب نوع المحتوى */
	$('#wqar-media-pick').on('click', function (e) {
		e.preventDefault();
		var frame = wp.media({ title: 'اختر ملفًا', multiple: false, library: { type: kind } });
		frame.on('select', function () {
			$('#wqar-media-url').val(frame.state().get('selection').first().toJSON().url);
		});
		frame.open();
	});
});

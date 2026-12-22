/* شاشة إضافة الكتاب: إدارة إصدارات الكتاب (إضافة، حذف، ترتيب، رفع ملف وغلاف) */
jQuery(function ($) {
	var $box = $('#rw-files');
	if (!$box.length) return;
	var next = parseInt($box.data('next'), 10) || 0;

	function reindex() {
		$box.children('.rw-file').each(function (i) {
			$(this).find('input').each(function () {
				this.name = this.name.replace(/rw_files\[[^\]]*\]/, 'rw_files[' + i + ']');
			});
		});
	}
	function pick(title, $row, sel) {
		var frame = wp.media({ title: title, multiple: false });
		frame.on('select', function () { $row.find(sel).val(frame.state().get('selection').first().toJSON().url).trigger('change'); });
		frame.open();
	}

	$('#rw-add-file').on('click', function () {
		$box.append($('#rw-file-tpl').html().replace(/__i__/g, next++));
		reindex();
	});
	$box.on('click', '.rw-file__del', function () {
		var $row = $(this).closest('.rw-file');
		if ($box.children('.rw-file').length > 1) { $row.remove(); } else { $row.find('input').val(''); }
		reindex();
	});
	$box.on('click', '.rw-file__up', function () { var $r = $(this).closest('.rw-file'); $r.prev('.rw-file').before($r); reindex(); });
	$box.on('click', '.rw-file__down', function () { var $r = $(this).closest('.rw-file'); $r.next('.rw-file').after($r); reindex(); });
	$box.on('click', '.rw-file__pick', function (e) { e.preventDefault(); pick('اختر ملف الكتاب', $(this).closest('.rw-file'), '.rw-file__url'); });
	$box.on('click', '.rw-file__cover-pick', function (e) { e.preventDefault(); pick('اختر ملف الغلاف', $(this).closest('.rw-file'), '.rw-file__cover'); });

	/* ===== جلب عدد الصفحات تلقائيًا من رابط الكتاب (Drive أو PDF) ===== */
	var cfg = window.rwBookPages;
	if (cfg) {
		var timers = {};
		function note($row, text, bad) {
			var $n = $row.find('.rw-pg-note');
			if (!$n.length) $n = $('<span class="rw-pg-note description" style="display:block;margin-top:4px"></span>').appendTo($row.find('input[name$="[pages]"]').closest('p'));
			$n.text(text).css('color', bad ? '#b32d2e' : '#757575');
		}
		function fetchPages($row, force) {
			var url = $.trim($row.find('.rw-file__url').val());
			var $pg = $row.find('input[name$="[pages]"]');
			if (!/^https?:\/\//i.test(url)) return;
			if (!force && ($pg.val() !== '' && $pg.data('auto') !== 1)) return; /* لا نستبدل رقمًا كتبه المحرر */
			if ($row.data('busy')) return;
			$row.data('busy', 1); note($row, 'جارٍ جلب عدد الصفحات…');
			$.post(cfg.ajax, { action: 'rw_book_pages', nonce: cfg.nonce, url: url }).done(function (r) {
				if (r && r.success) {
					$pg.val(r.data.pages).data('auto', 1);
					note($row, 'تم جلب عدد الصفحات تلقائيًا: ' + r.data.pages);
					var $top = $('#rw-pages');
					if ($top.length && !$top.val() && $box.children('.rw-file').first().is($row)) $top.val(r.data.pages);
				} else { note($row, (r && r.data && r.data.message) || 'تعذّر جلب العدد؛ أدخله يدويًا.', true); }
			}).fail(function () { note($row, 'تعذّر الاتصال بالخادم؛ أدخل العدد يدويًا.', true); })
			.always(function () { $row.data('busy', 0); });
		}
		$box.on('input change paste', '.rw-file__url', function () {
			var $row = $(this).closest('.rw-file'), k = $row.index();
			clearTimeout(timers[k]);
			timers[k] = setTimeout(function () { fetchPages($row, false); }, 900);
		});
		$box.on('input', 'input[name$="[pages]"]', function () { $(this).data('auto', 0); });
		/* بعد اختيار ملف من مكتبة الوسائط يتغيّر الحقل برمجيًا */
		$box.on('click', '.rw-file__pick', function () {
			var $row = $(this).closest('.rw-file');
			setTimeout(function () { $row.find('.rw-file__url').off('rwpick').on('rwpick', function () { fetchPages($row, false); }); }, 0);
		});
		$box.on('click', '.rw-pg-fetch', function (e) { e.preventDefault(); fetchPages($(this).closest('.rw-file'), true); });
	}
});

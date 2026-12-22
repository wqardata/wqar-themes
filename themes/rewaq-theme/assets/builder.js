/* محرر المساق: لوحة بملء الشاشة (لوحة المساق، ثم تبويبات: نظرة عامة، المنهج، الإعدادات) */
jQuery(function ($) {
	var cfg = window.RW_BUILDER, app = $('#rwb-app');
	if (!cfg || !app.length) return;
	$('body').addClass('rwb-on');

	var HINTS = {
		video: 'الصق رابط يوتيوب أو فيميو أو Google Drive أو ملف mp4، أو ارفع ملفًا.',
		audio: 'الصق رابط Google Drive أو يوتيوب أو ملف mp3، أو ارفع ملفًا صوتيًا.',
		file: 'ارفع ملفًا (PDF وغيره) أو ضع رابط تنزيله.',
		image: 'ارفع صورة أو ضع رابطها.'
	};
	var LIB = { video: 'video', audio: 'audio', image: 'image' };
	var IC = {
		grid: '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
		edit: '<path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/>',
		courses: '<path d="M3 7l9-4 9 4-9 4zM7 9.5v5c0 1.4 2.2 2.5 5 2.5s5-1.1 5-2.5v-5"/>',
		layers: '<path d="M12 3l9 5-9 5-9-5zM3 13l9 5 9-5"/>',
		file: '<path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/>',
		quiz: '<path d="M9 9a3 3 0 1 1 4.5 2.6c-.9.5-1.5 1.1-1.5 2.4M12 17.5h.01"/><circle cx="12" cy="12" r="9"/>',
		eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		exit: '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
		panel: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/>',
		play: '<path d="M8 5v14l11-7z"/>',
		music: '<path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
		picture: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 8"/>',
		text: '<path d="M5 6h14M5 11h14M5 16h9"/>',
		eyeoff: '<path d="M3 3l18 18M10.6 6.1A10 10 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.2 3.9M6.6 7.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.2-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
		trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		chev: '<path d="M6 9l6 6 6-6"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		tvideo: '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10.5l5-3v9l-5-3z"/>',
		taudio: '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><path d="M4 15h3v5H5.5A1.5 1.5 0 0 1 4 18.5zM20 15h-3v5h1.5a1.5 1.5 0 0 0 1.5-1.5z"/>',
		tfile: '<path d="M7 3h7l5 5v13H7zM14 3v5h5M12 11.5v5M9.5 14l2.5 2.5 2.5-2.5"/>',
		timage: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 8"/>',
		tquiz: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.6 2.6 0 1 1 3.9 2.2c-.9.5-1.4 1-1.4 2M12 17.2h.01"/>',
		ttext: '<path d="M5 6V4.5h14V6M12 4.5V19.5M9 19.5h6"/>'
	};
	function svg(n) { return '<svg viewBox="0 0 24 24" class="rwb-i">' + IC[n] + '</svg>'; }
	var TYPE_ICON = { video: 'tvideo', audio: 'taudio', file: 'tfile', image: 'timage', quiz: 'tquiz', text: 'ttext' };
	var EDIT_VIEWS = ['overview', 'curriculum', 'settings'];

	var uid = 0, state = [], sel = null, saving = false, view = 'overview', rev = cfg.rev || '';
	var dirty = { c: false, l: false };
	var C = $.extend(true, { terms: { rw_group: [], rw_bag: [], rw_tag: [] }, thumb: { id: 0, url: '' } }, cfg.course || {});
	C.dateDirty = false;
	var edOn = false;

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function ad(s) { return String(s == null ? '' : s).replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); }); }
	function blankQ() { return { q: '', opts: ['', ''], ans: 0, why: '', pts: 1 }; }
	function blankItem(type) { return { _k: ++uid, id: 0, type: type, title: '', desc: '', url: '', dur: '', preview: false, status: 'publish', pass: 60, show: 'always', time: 0, tries: 0, qs: type === 'quiz' ? [blankQ()] : [], mats: [], showdesc: type === 'text' }; }
	function prep(data) {
		return (data && data.length ? data : [{ title: '', items: [] }]).map(function (s) {
			return { _k: ++uid, title: s.title || '', desc: s.desc || '', items: (s.items || []).map(function (it) { it._k = ++uid; it.qs = it.qs || []; it.mats = it.mats || []; if (it.showdesc === undefined) it.showdesc = it.type === 'text'; return it; }) };
		});
	}
	function flat() { var a = []; state.forEach(function (s) { s.items.forEach(function (it) { a.push(it); }); }); return a; }
	function find(k) { var r = null; state.forEach(function (s, si) { s.items.forEach(function (it, ii) { if (it._k === k) r = { s: si, i: ii, it: it }; }); }); return r; }
	function isDirty() { return dirty.c || dirty.l; }
	function setDirty(which) {
		if (which === false) { dirty.c = dirty.l = false; } else if (which) { dirty[which] = true; }
		$('#rwb-status').text(isDirty() ? 'تغييرات غير محفوظة' : 'كل التغييرات محفوظة').toggleClass('is-dirty', isDirty());
		$('#rwb-save').toggleClass('is-dirty', isDirty()).toggleClass('is-clean', !isDirty()); /* أخضر مع التغييرات، وباهت «محفوظ» حين لا شيء للحفظ */
		if (!app.hasClass('is-saving')) { $('#rwb-save').text(saveBtnLabel()); }
	}
	function saveLabel() { return cfg.course.label === 'منشور' ? 'تحديث' : 'حفظ'; }
	function saveBtnLabel() { return isDirty() ? saveLabel() : 'محفوظ'; }
	function courseTitle() { return C.title || 'مساق بلا عنوان'; }

	state = prep(cfg.data);
	var f0 = flat(); if (f0.length) sel = f0[0]._k;

	/* ---------- الهيكل ---------- */
	function shell() {
		var logo = cfg.site.logo ? '<img src="' + esc(cfg.site.logo) + '" alt="">' : '';
		app.html(
			'<header class="rwb-top">' +
				'<div class="rwb-logo">' + logo + '<b>' + esc(cfg.site.name) + '</b></div>' +
				'<div class="rwb-user"><a class="rwb-exit" href="' + esc(cfg.listUrl) + '" title="الخروج إلى قائمة المساقات" aria-label="الخروج إلى قائمة المساقات">' + svg('exit') + '</a>' +
				'<span class="rwb-user__t"><b>' + esc(cfg.user.name) + '</b><small>إدارة التعليم</small></span>' +
				'<img class="rwb-av" src="' + esc(cfg.user.avatar) + '" alt=""></div>' +
			'</header>' +
			'<nav class="rwb-side" aria-label="أقسام المحرر">' +
				'<a href="#" class="rwb-navi" data-view="dashboard">' + svg('grid') + '<span>لوحة المساق</span></a>' +
				'<a href="#" class="rwb-navi" data-view="overview" data-on="overview curriculum settings">' + svg('edit') + '<span>تحرير المساق</span></a>' +
				'<a href="#" class="rwb-navi" data-view="exams">' + svg('quiz') + '<span>الاختبارات</span></a>' +
				'<a class="rwb-navi" href="' + esc(cfg.listUrl) + '">' + svg('courses') + '<span>كل المساقات</span></a>' +
				'<button type="button" class="rwb-mini" data-act="mini" title="طيّ الشريط الجانبي" aria-label="طيّ الشريط الجانبي">' + svg('panel') + '</button>' +
			'</nav>' +
			'<section class="rwb-content">' +
				'<div class="rwb-ph-row"><div class="rwb-ttl"><h1 id="rwb-h1"></h1><span class="rwb-chip" id="rwb-chip"></span></div><div class="rwb-acts">' +
					'<span id="rwb-status" class="rwb-state' + (isDirty() ? ' is-dirty' : '') + '">' + (isDirty() ? 'تغييرات غير محفوظة' : 'كل التغييرات محفوظة') + '</span>' +
					'<a class="rwb-view" id="rwb-prev" target="_blank" rel="noopener" href="' + esc(C.view) + '">معاينة</a>' +
					'<button type="button" id="rwb-save" class="rwb-save"></button></div></div>' +
				'<div id="rwb-tabs" class="rwb-tabs" role="tablist"></div>' +
				'<div id="rwb-view"></div>' +
			'</section>' +
			'<div id="rwb-modal" class="rwb-modal" hidden><div class="rwb-modal__bg" data-act="close-modal"></div>' +
				'<div class="rwb-modal__box" role="dialog" aria-modal="true" aria-labelledby="rwb-mh"><button type="button" class="rwb-modal__x" data-act="close-modal" aria-label="إغلاق">×</button>' +
				'<div class="rwb-modal__h" id="rwb-mh"></div><div id="rwb-mt" class="rwb-tabs rwb-tabs--m" role="tablist"></div>' +
				'<div class="rwb-modal__b"><div id="rwb-main"></div></div>' +
				'<div class="rwb-modal__f">' +
					'<button type="button" class="rwb-btn rwb-btn--gray" data-act="m-trash">نقل إلى سلة المهملات</button>' +
					'<button type="button" class="rwb-btn rwb-btn--cancel" data-act="m-cancel">إلغاء</button>' +
					'<button type="button" class="rwb-btn rwb-btn--soft" data-act="m-draft">حفظ المسودة</button>' +
					'<button type="button" class="rwb-save" data-act="m-update">تحديث</button></div></div></div>' +
			'<div id="rwb-toast" class="rwb-toast" role="status" aria-live="polite"></div>'
		);
		$('#rwb-save').text(saveBtnLabel()).toggleClass('is-dirty', isDirty()).toggleClass('is-clean', !isDirty());
	}

	function tabs() {
		var T = [['overview', 'نظرة عامة'], ['curriculum', 'المنهج'], ['settings', 'الإعدادات']], h = '';
		T.forEach(function (t) { h += '<a href="#" role="tab" class="rwb-tab' + (view === t[0] ? ' is-on' : '') + '" data-view="' + t[0] + '" aria-selected="' + (view === t[0]) + '">' + t[1] + '</a>'; });
		$('#rwb-tabs').html(h).toggle(EDIT_VIEWS.indexOf(view) > -1);
	}

	function go(v) { pullDesc(); teardownEditor(); closeModal(true); view = v; renderView(); }
	function renderView() {
		$('.rwb-navi[data-view]').each(function () {
			var on = (' ' + ($(this).attr('data-on') || $(this).attr('data-view')) + ' ');
			$(this).toggleClass('is-on', on.indexOf(' ' + view + ' ') > -1);
		});
		$('#rwb-h1').text(courseTitle());
		$('#rwb-chip').text(cfg.course.label || '');
		$('#rwb-prev').attr('href', cfg.course.view || '#');
		tabs();
		if (view === 'dashboard') { dashboard(); }
		else if (view === 'overview') { overviewForm(); }
		else if (view === 'settings') { settingsForm(); }
		else if (view === 'exams') { exams(); }
		else {
			curriculum();
		}
	}

	/* ---------- لوحة المساق (إحصاءات) ---------- */
	function minutes(d) {
		d = ad(d).trim(); if (!d) return 0;
		if (d.indexOf(':') > -1) { var p = d.split(':').map(function (x) { return parseInt(x, 10) || 0; }).reverse(); return ((p[0] || 0) + (p[1] || 0) * 60 + (p[2] || 0) * 3600) / 60; }
		var m = d.match(/^([0-9]+(?:\.[0-9]+)?)\s*([a-z]*)/i); if (!m) return 0;
		var u = m[2].toLowerCase(), k = { h: 60, hour: 60, hours: 60, d: 1440, day: 1440, days: 1440, w: 10080, week: 10080, weeks: 10080, s: 1 / 60, second: 1 / 60, seconds: 1 / 60 };
		return parseFloat(m[1]) * (k[u] || 1);
	}
	function needs(it) {
		if (!it.title) return 'بلا عنوان (مسودة)';
		if (it.type === 'quiz') return (it.qs || []).some(function (q) { return q.q && (q.opts || []).filter(Boolean).length >= 2; }) ? '' : 'بلا أسئلة';
		if (HINTS[it.type]) return it.url ? '' : 'بلا مصدر';
		return String(it.desc || '').trim() ? '' : 'بلا محتوى';
	}
	function stat(cls, icon, label, val) {
		return '<div class="rwb-stat"><span class="rwb-ico rwb-ico--' + cls + '">' + svg(icon) + '</span><small>' + label + '</small><b>' + val + '</b></div>';
	}
	function dashboard() {
		var all = flat(), quizzes = all.filter(function (x) { return x.type === 'quiz'; }).length;
		var prev = all.filter(function (x) { return x.preview; }).length;
		var mins = Math.round(all.reduce(function (a, x) { return a + minutes(x.dur); }, 0));
		var dur = mins ? (mins >= 60 ? Math.floor(mins / 60) + ' س ' + (mins % 60) + ' د' : mins + ' د') : '0';
		var h = '<div class="rwb-stats">' +
			stat('sky', 'layers', 'الوحدات', state.length) +
			stat('gold', 'file', 'الدروس', all.length - quizzes) +
			stat('violet', 'quiz', 'الاختبارات', quizzes) +
			stat('green', 'eye', 'دروس المعاينة', prev) +
			stat('rose', 'clock', 'المدة الإجمالية', dur) + '</div><div class="rwb-two">';

		var todo = all.map(function (x) { return { it: x, why: needs(x) }; }).filter(function (x) { return x.why; });
		h += '<div class="rwb-card rwb-list"><div class="rwb-list__h"><h2>دروس تحتاج استكمالًا</h2><span>المجموع: <b>' + todo.length + '</b></span></div>';
		if (!todo.length) h += '<p class="rwb-none">' + (all.length ? 'كل الدروس مكتملة، ممتاز.' : 'لم تُضف دروس بعد.') + '</p>';
		todo.slice(0, 8).forEach(function (x) {
			h += '<a href="#" class="rwb-li" data-act="goto" data-k="' + x.it._k + '"><span class="rwb-ico rwb-ico--' + esc(x.it.type) + ' rwb-ico--sm">' + svg(TYPE_ICON[x.it.type]) + '</span><span class="rwb-li__t"><b>' + esc(x.it.title || 'درس بلا عنوان') + '</b><small>' + esc(cfg.types[x.it.type]) + '</small></span><em>' + esc(x.why) + '</em></a>';
		});
		h += '</div>';

		h += '<div class="rwb-card rwb-list"><div class="rwb-list__h"><h2>أنواع الدروس</h2><span>المجموع: <b>' + all.length + '</b></span></div>';
		if (!all.length) h += '<p class="rwb-none">لا توجد دروس بعد.</p>';
		Object.keys(cfg.types).forEach(function (t) {
			var n = all.filter(function (x) { return x.type === t; }).length; if (!n) return;
			var pct = Math.round(n * 100 / all.length);
			h += '<div class="rwb-bar"><span class="rwb-ico rwb-ico--' + t + ' rwb-ico--sm">' + svg(TYPE_ICON[t]) + '</span><span class="rwb-bar__t">' + esc(cfg.types[t]) + '</span><span class="rwb-bar__l"><i class="rwb-bar__f rwb-ico--' + t + '" style="width:' + pct + '%"></i></span><b>' + n + '</b></div>';
		});
		h += '</div></div>';
		if (!all.length) h += '<p class="rwb-cta"><button type="button" class="rwb-save" data-act="start">ابدأ ببناء المنهج</button></p>';
		$('#rwb-view').html(h);
	}

	/* ---------- محرر وصف المساق (TinyMCE عند توفره) ---------- */
	function pullDesc() {
		if (!edOn) return;
		try { C.content = wp.editor.getContent('rwb-cdesc'); } catch (e) { var t = document.getElementById('rwb-cdesc'); if (t) C.content = t.value; }
	}
	function teardownEditor() {
		if (!edOn) return;
		try { wp.editor.remove('rwb-cdesc'); } catch (e) { /* لا شيء */ }
		edOn = false;
	}
	/* شريط أدوات المحرر الكامل (يُشترك فيه محرر الدرس ومحرر وصف المساق) */
	function fullTM(d, height) {
		return $.extend({}, d.tinymce || {}, {
			height: height, directionality: 'rtl', wpautop: true, menubar: false, resize: 'vertical',
			plugins: 'charmap,colorpicker,directionality,fullscreen,hr,lists,media,paste,tabfocus,textcolor,wordpress,wpautoresize,wpdialogs,wpeditimage,wpemoji,wpgallery,wplink,wptextpattern,wpview',
			block_formats: 'فقرة=p;عنوان 2=h2;عنوان 3=h3;عنوان 4=h4;نص منسّق مسبقًا=pre',
			fontsize_formats: '12px 14px 16px 18px 20px 24px 28px 32px 40px',
			toolbar1: 'formatselect,fontsizeselect,bold,italic,underline,strikethrough,forecolor,backcolor,removeformat',
			toolbar2: 'alignright,aligncenter,alignleft,alignjustify,bullist,numlist,outdent,indent,blockquote,link,unlink,hr,charmap,ltr,rtl,undo,redo,wp_more,fullscreen',
			toolbar3: '', toolbar4: '', wp_adv_height: 0
		});
	}
	/* ===== زر «إضافة وسائط»: رابط (درايف/يوتيوب/فيميو) أو رفع من الجهاز أو اختيار من المكتبة ===== */
	function insertInto(edId, html) {
		window.wpActiveEditor = edId;
		var ed = window.tinymce && tinymce.get(edId);
		if (ed && !ed.isHidden()) { ed.focus(); ed.execCommand('mceInsertContent', false, html); }
		else if (wp.media && wp.media.editor) { wp.media.editor.insert(html); }
		else { var t = document.getElementById(edId); if (t) t.value += '\n' + html; }
		if (edId === 'rwb-ldesc') { pullL(); setDirty('l'); }
		else { try { C.content = wp.editor.getContent(edId); } catch (e) { /* لا شيء */ } setDirty('c'); }
	}
	function mediaCode(url, type) { return '<p>[rw_media url="' + String(url).replace(/"/g, '&quot;') + '"' + (type ? ' type="' + type + '"' : '') + ']</p>'; }
	function attHtml(a) {
		var url = a.url, t = a.type || '', st = a.subtype || '';
		if (t === 'image') { return '<p><img src="' + esc(url) + '" alt="' + esc(a.alt || a.title || '') + '"></p>'; }
		if (t === 'audio' || t === 'video') { return mediaCode(url, t); }
		return '<p><a class="rw-filelink" href="' + esc(url) + '" target="_blank" rel="noopener">' + esc(a.title || a.filename || url) + '</a></p>';
	}
	function closeMd() { $('.rwb-md').remove(); $(document).off('keydown.rwbmd'); }
	function openMd(edId) {
		closeMd();
		var h = '<div class="rwb-md" role="dialog" aria-modal="true" aria-label="إضافة وسائط"><div class="rwb-md__bg" data-md="close"></div><div class="rwb-md__box">' +
			'<button type="button" class="rwb-md__x" data-md="close" aria-label="إغلاق">&times;</button><h3>إضافة وسائط</h3>' +
			'<div class="rwb-md__sec"><b>رابط درايف أو فيديو</b>' +
			'<input type="url" id="rwb-md-url" dir="ltr" placeholder="https://drive.google.com/file/d/... أو رابط يوتيوب أو فيميو">' +
			'<div class="rwb-md__row"><label><input type="radio" name="rwb-md-t" value="video" checked> فيديو</label><label><input type="radio" name="rwb-md-t" value="audio"> صوت</label>' +
			'<button type="button" class="rwb-btn rwb-btn--p" data-md="link">إدراج الرابط</button></div>' +
			'<p class="rwb-hint">اختر «صوت» إن كان الملف على درايف صوتيًا، ليظهر بأيقونة الصوت في قائمة الدروس.</p></div>' +
			'<div class="rwb-md__or">أو</div>' +
			'<div class="rwb-md__sec"><b>ملف من جهازك أو من مكتبة الوسائط</b>' +
			'<button type="button" class="rwb-btn" data-md="lib">رفع ملف / اختيار من المكتبة</button>' +
			'<p class="rwb-hint">صور، صوت، فيديو، PDF وغيرها. يمكنك اختيار أكثر من ملف.</p></div>' +
			'<div class="rwb-md__or">أو</div>' +
			'<div class="rwb-md__sec"><b>ملف للتحميل (PDF، مستند، عرض، مضغوط…)</b>' +
			'<input type="text" id="rwb-md-ft" placeholder="عنوان الملف كما يظهر للطالب (اختياري)">' +
			'<input type="url" id="rwb-md-fu" dir="ltr" placeholder="رابط الملف: https://...">' +
			'<div class="rwb-md__row"><button type="button" class="rwb-btn" data-md="fpick">رفع ملف من جهازك</button>' +
			'<button type="button" class="rwb-btn rwb-btn--p" data-md="file">إدراج رابط التحميل</button></div>' +
			'<p class="rwb-hint">الصق رابط الملف (درايف أو غيره) أو ارفعه، ثم أدرجه كزر تحميل.</p></div>' +
			'</div></div>';
		var $m = $(h).appendTo(document.body);
		setTimeout(function () { $('#rwb-md-url').focus(); }, 30);
		$(document).on('keydown.rwbmd', function (e) { if (e.key === 'Escape') { e.stopPropagation(); closeMd(); } });
		$m.on('click', '[data-md]', function () {
			var a = $(this).attr('data-md');
			if (a === 'close') { closeMd(); return; }
			if (a === 'link') {
				var u = $.trim($('#rwb-md-url').val());
				if (!/^https?:\/\//i.test(u)) { $('#rwb-md-url').focus().addClass('is-bad'); return; }
				insertInto(edId, mediaCode(u, $('input[name=rwb-md-t]:checked').val()));
				closeMd(); return;
			}
			if (a === 'fpick') {
				var ff = wp.media({ title: 'ملف للتحميل', multiple: false, button: { text: 'اختيار الملف' } });
				ff.on('select', function () {
					var f = ff.state().get('selection').first().toJSON();
					$('#rwb-md-fu').val(f.url).removeClass('is-bad');
					if (!$.trim($('#rwb-md-ft').val())) { $('#rwb-md-ft').val(f.title || f.filename || ''); }
				});
				ff.open(); return;
			}
			if (a === 'file') {
				var fu = $.trim($('#rwb-md-fu').val()), ft = $.trim($('#rwb-md-ft').val());
				if (!/^https?:\/\//i.test(fu)) { $('#rwb-md-fu').focus().addClass('is-bad'); return; }
				insertInto(edId, '<p><a class="rw-filelink" href="' + esc(fu) + '" target="_blank" rel="noopener">' + esc(ft || 'تحميل الملف') + '</a></p>');
				closeMd(); return;
			}
			if (a === 'lib') {
				closeMd();
				var fr = wp.media({ title: 'إضافة وسائط', multiple: true, button: { text: 'إدراج في المحتوى' } });
				fr.on('select', function () {
					fr.state().get('selection').each(function (m) { insertInto(edId, attHtml(m.toJSON())); });
				});
				fr.open();
			}
		});
	}
	/* نعترض زر «إضافة وسائط» قبل أن يفتح نافذة ووردبريس الافتراضية */
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.insert-media');
		if (!b) return;
		var id = b.getAttribute('data-editor');
		if (id !== 'rwb-ldesc' && id !== 'rwb-cdesc') return;
		e.preventDefault(); e.stopPropagation(); openMd(id);
	}, true);

	function initEditor() {
		var ta = document.getElementById('rwb-cdesc'); if (!ta) return;
		if (!(window.wp && wp.editor && wp.editor.initialize)) {
			$(ta).on('input', function () { C.content = ta.value; setDirty('c'); });
			return;
		}
		var d = wp.editor.getDefaultSettings ? wp.editor.getDefaultSettings() : {};
		var tm = $.extend(fullTM(d, 340), {
			setup: function (ed) {
				/* بعد التهيئة نعتمد المحتوى بصيغة المحرر كأساس كي لا يُعدّ التطبيع تعديلًا */
				ed.on('init', function () { C.content = ed.getContent(); });
				ed.on('input keyup undo redo', function () {
					var v = ed.getContent();
					if (v !== C.content) { C.content = v; setDirty('c'); }
				});
			}
		});
		wp.editor.initialize('rwb-cdesc', { tinymce: tm, quicktags: d.quicktags || true, mediaButtons: true });
		edOn = true;
		$(ta).on('input', function () { if (ta.value !== C.content) { C.content = ta.value; setDirty('c'); } });
	}

	/* ---------- تبويب «نظرة عامة» ---------- */
	function pubBox() {
		var canPub = !!C.canPublish, priv = C.vis === 'private';
		var h = '<div class="rwb-fld"><label for="rwb-st">الحالة</label><select id="rwb-st" data-c="status"' + (priv ? ' disabled' : '') + '>' +
			'<option value="publish"' + ((priv || C.status === 'publish') ? ' selected' : '') + (canPub ? '' : ' disabled') + '>منشور</option>' +
			'<option value="draft"' + (!priv && C.status === 'draft' ? ' selected' : '') + '>مسودة</option>' +
			'<option value="pending"' + (!priv && C.status === 'pending' ? ' selected' : '') + '>بانتظار المراجعة</option></select></div>';
		h += '<div class="rwb-fld"><label for="rwb-vis">الظهور</label><select id="rwb-vis" data-c="vis">' +
			'<option value="public"' + (C.vis === 'public' ? ' selected' : '') + '>عام</option>' +
			'<option value="password"' + (C.vis === 'password' ? ' selected' : '') + '>محمي بكلمة مرور</option>' +
			(canPub ? '<option value="private"' + (priv ? ' selected' : '') + '>خاص</option>' : '') + '</select></div>';
		if (C.vis === 'password') h += '<div class="rwb-fld"><label for="rwb-pw">كلمة المرور</label><input type="text" id="rwb-pw" data-c="password" value="' + esc(C.password) + '" autocomplete="off"></div>';
		var md = cfg.modes || {};
		h += '<div class="rwb-fld"><label for="rwb-mode">الوضع</label><select id="rwb-mode" data-c="mode"><option value="">غير محدد (لا يظهر)</option>' + Object.keys(md).map(function (k) { return '<option value="' + k + '"' + (C.mode === k ? ' selected' : '') + '>' + esc(md[k]) + '</option>'; }).join('') + '</select><p class="rwb-hint-s">يظهر بجانب اسم المساق في صفحته.</p></div>';
		h += '<div class="rwb-fld"><label for="rwb-dt">تاريخ النشر</label><input type="datetime-local" id="rwb-dt" data-c="date" value="' + esc(C.date) + '"></div>';
		return h;
	}
	function thumbBox() {
		var h = '';
		if (C.thumb && C.thumb.url) {
			h += '<img class="rwb-thumb" src="' + esc(C.thumb.url) + '" alt=""><div class="rwb-thumb__a"><button type="button" class="rwb-btn rwb-btn--sm" data-act="pick-thumb">استبدال</button><button type="button" class="rwb-btn rwb-btn--sm rwb-btn--danger" data-act="del-thumb">إزالة</button></div>';
		} else {
			h += '<button type="button" class="rwb-drop" data-act="pick-thumb">' + svg('picture') + '<span>تعيين الصورة البارزة</span></button>';
		}
		return h;
	}
	function termsHtml(tax) {
		var tx = cfg.taxes[tax], sel_ = C.terms[tax] || [], kids = {}, ids = {};
		tx.terms.forEach(function (t) { ids[t.id] = 1; });
		tx.terms.forEach(function (t) { var p = ids[t.parent] ? t.parent : 0; (kids[p] = kids[p] || []).push(t); });
		function lvl(p) {
			var a = kids[p] || []; if (!a.length) return '';
			var h = '<ul class="rwb-tl">';
			a.forEach(function (t) {
				h += '<li class="rwb-term" data-n="' + esc(t.name.toLowerCase()) + '"><label class="rwb-chk"><input type="checkbox" data-term="' + tax + '" value="' + t.id + '"' + (sel_.indexOf(t.id) > -1 ? ' checked' : '') + (tx.can_assign ? '' : ' disabled') + '> ' + esc(t.name) + '</label>' + (tax === 'rw_bag' && tx.can_add ? ' <button type="button" class="rwb-link rwb-sub" data-act="add-term" data-tax="' + tax + '" data-parent="' + t.id + '">+ مستوى فرعي</button>' : '') + lvl(t.id) + '</li>';
			});
			return h + '</ul>';
		}
		return lvl(0) || '<p class="rwb-none">لا توجد عناصر بعد.</p>';
	}
	function termBox(tax) {
		var tx = cfg.taxes[tax];
		return '<div class="rwb-card rwb-tbox" data-tax="' + tax + '"><div class="rwb-tbox__h"><h3>' + esc(tx.label) + '</h3>' +
			(tx.can_add ? '<button type="button" class="rwb-link" data-act="add-term" data-tax="' + tax + '">+ أضف جديد</button>' : '') + '</div>' +
			'<input type="search" class="rwb-tsearch" placeholder="بحث..." aria-label="بحث في ' + esc(tx.label) + '"><div class="rwb-tbox__b">' + termsHtml(tax) + '</div></div>';
	}
	function overviewForm() {
		var h = '<div class="rwb-ov">';
		h += '<aside class="rwb-ov__side">' +
			'<div class="rwb-fld"><label for="rwb-ct">عنوان المساق <b class="rwb-req">*</b> <span class="rwb-count" id="rwb-cnt">' + C.title.length + ' حرفًا</span></label><input type="text" id="rwb-ct" data-c="title" value="' + esc(C.title) + '" placeholder="عنوان المساق"></div>' +
			'<div class="rwb-fld"><label for="rwb-slug">الرابط الدائم</label><div class="rwb-slug" dir="ltr"><span>' + esc(C.base) + '</span><input type="text" id="rwb-slug" data-c="slug" value="' + esc(decodeSlug(C.slug)) + '" placeholder="يُولَّد من العنوان"></div></div>' +
			'<div class="rwb-box"><h3>نشر</h3><div id="rwb-pub">' + pubBox() + '</div></div>' +
			'<div class="rwb-box"><h3>الصورة البارزة</h3><div id="rwb-thumb">' + thumbBox() + '</div></div>' +
			'</aside><div class="rwb-ov__main">' +
			'<div class="rwb-fld"><label for="rwb-cdesc">الوصف</label><textarea id="rwb-cdesc" rows="14">' + esc(C.content) + '</textarea></div>' +
			'<div class="rwb-two rwb-two--terms">';
		Object.keys(cfg.taxes || {}).forEach(function (t) { h += termBox(t); });
		h += '</div></div></div>';
		$('#rwb-view').html(h);
		initEditor();
	}
	function decodeSlug(s) { try { return decodeURIComponent(s || ''); } catch (e) { return s || ''; } }

	/* اختيار الدروس التي يظهر فيها الملف المرفق (تحت المشغّل). المرجع هو قائمة الملفات في كل درس */
	function matLessons(x, i) {
		var n = 0, h = '';
		state.forEach(function (s) {
			if (!s.items.length) return;
			h += '<div class="rwb-ml__s">' + esc(s.title || 'بلا عنوان') + '</div>';
			s.items.forEach(function (it) {
				var on = x.u && (it.mats || []).indexOf(x.u) > -1; if (on) n++;
				h += '<label class="rwb-chk"><input type="checkbox" data-matl="' + it._k + '"' + (on ? ' checked' : '') + '> ' + esc(it.title || 'درس بلا عنوان') + '</label>';
			});
		});
		if (!h) return '<span class="rwb-hint">لا توجد دروس بعد.</span>';
		return '<details class="rwb-ml"><summary>' + (n ? n + ' درس محدد' : 'اختر الدروس') + '</summary><div class="rwb-ml__b">' + h + '</div></details>';
	}
	/* تغيير رابط ملف مرفق أو حذفه: تحديث الدروس المرتبطة به */
	function matRelink(oldU, newU) {
		if (!oldU || oldU === newU) return;
		state.forEach(function (s) { s.items.forEach(function (it) {
			var k = (it.mats || []).indexOf(oldU); if (k < 0) return;
			if (newU && it.mats.indexOf(newU) < 0) it.mats[k] = newU; else it.mats.splice(k, 1);
			dirty.l = true;
		}); });
	}
	/* ---------- تبويب «الإعدادات»: أقسام جانبية (عام، دورة دون اتصال، التسعير، معلومات إضافية، التقدير، الكاتب، الملفات المرفقة) ---------- */
	var ST = [['general', 'عام'], ['offline', 'دورة دون اتصال'], ['pricing', 'التسعير'], ['extra', 'معلومات إضافية'], ['rating', 'التقدير'], ['author', 'الكاتب'], ['files', 'ملفات مرفقة'], ['cert', 'شهادة الإتمام']];
	var setTab = 'general';
	var RERENDER = ['repurchase', 'off_on', 'rate_on', 'cert_on'];
	C.opts = $.extend(true, { learn: [], reqs: [], aud: [], incl: [], materials: [] }, C.opts || {});

	function o_(k) { return C.opts[k]; }
	function srow(label, ctl, desc) {
		return '<div class="rwb-srow"><div class="rwb-srow__l">' + label + '</div><div class="rwb-srow__c">' + ctl + (desc ? '<p class="rwb-hint">' + desc + '</p>' : '') + '</div></div>';
	}
	function sw(key, label, desc) {
		return srow(label, '<label class="rwb-sw"><input type="checkbox" data-opt="' + key + '"' + (o_(key) ? ' checked' : '') + '><i></i></label>', desc);
	}
	function inp(key, type, extra) {
		return '<input type="' + type + '" class="rwb-si" data-opt="' + key + '" value="' + esc(o_(key)) + '"' + (extra || '') + '>';
	}
	function selh(attr, val, map, dis) {
		var h = '<select class="rwb-si" ' + attr + (dis ? ' disabled' : '') + '>';
		Object.keys(map).forEach(function (k) { h += '<option value="' + esc(k) + '"' + (String(val) === k ? ' selected' : '') + '>' + esc(map[k]) + '</option>'; });
		return h + '</select>';
	}
	function lines(key, ph) {
		return '<textarea class="rwb-si" rows="5" data-lines="' + key + '" placeholder="' + esc(ph) + '">' + esc((o_(key) || []).join('\n')) + '</textarea>';
	}
	function setPanel() {
		var h = '<h2 class="rwb-set__h">' + esc(ST.filter(function (t) { return t[0] === setTab; })[0][1]) + '</h2>';
		if (setTab === 'general') {
			h += sw('open', 'عرض المساق للزوار دون تسجيل', 'يستطيع أي زائر مشاهدة كل دروس المساق وأداء اختباراته وتنزيل ملفاته المرفقة دون إنشاء حساب أو الاشتراك. التسجيل يبقى اختياريًا لحفظ التقدّم. لفتح دروس محددة فقط، فعّل «معاينة» على الدرس نفسه من تبويب المنهج.');
			h += '<div class="rwb-sgroup">' +
				sw('pass_lesson', 'اشتراط النجاح لإكمال درس الاختبار', 'لا يستطيع الطالب تعليم الدرس «تم» قبل أن ينجح في اختباره (بدرجة النجاح المحددة للاختبار). إن أُطفئ فيمكنه إنهاء الدرس دون نجاح. الدرجات تُحفظ في الحالتين.') +
				sw('pass_cert', 'اشتراط النجاح في كل الاختبارات للشهادة', 'لا تظهر الشهادة إلا بعد إنهاء كل الدروس والنجاح في جميع اختبارات المساق. إن أُطفئ فتكفي إنهاء الدروس.') + '</div>';
			h += srow('المدة', '<div class="rwb-pair">' + inp('dur_n', 'number', ' min="0" step="1"') + selh('data-opt="dur_u"', o_('dur_u'), cfg.units) + '</div>', 'ضع 0 للوصول مدى الحياة.');
			h += '<div class="rwb-sgroup">' +
				sw('block_end', 'حظر المحتوى', 'عند انتهاء المدة المحددة، سيُحظر وصول الطالب إلى المساق.') +
				sw('block_done', 'حظر بعد الإنهاء', 'حظر المساق بعد إنهاء الطالب كل دروسه.') + '</div>';
			h += sw('repurchase', 'السماح بإعادة الاشتراك', 'السماح للمستخدمين بإعادة الاشتراك في المساق بعد انتهاء مدته أو إنهائه أو حظره.');
			if (o_('repurchase')) {
				h += srow('إجراء إعادة الاشتراك', selh('data-opt="repurchase_act"', o_('repurchase_act'), cfg.actions),
					'<ol class="rwb-ol"><li>إعادة تعيين تقدّم الدورة: سيُزال تقدّم الطالب في المساق ونتائجه.</li><li>الاحتفاظ بالتقدّم: يبقى تقدّم الطالب في المساق ونتائجه.</li><li>نافذة منبثقة: يُسأل الطالب هل يريد إعادة تعيين تقدّمه عند إعادة الاشتراك.</li></ol>');
			}
			h += srow('المستوى', selh('data-c="level"', C.level, cfg.levels), 'اختر مستوى صعوبة المساق.');
			h += srow('طلاب وهميون مسجَّلون', inp('fake', 'number', ' min="0" step="1"'), 'يُضاف هذا العدد إلى عدد الطلاب الحقيقيين في العرض فقط، ولا يُنشئ حسابات.');
			h += srow('الحد الأقصى للطلاب', inp('max', 'number', ' min="0" step="1"'), 'ضع 0 لعدد غير محدود. عند اكتمال العدد لا يُقبل مشتركون جدد.');
		} else if (setTab === 'offline') {
			h += sw('off_on', 'دورة حضورية', 'فعّلها إن كان المساق يُعقد حضوريًا، لتظهر بياناته في صفحة المساق.');
			if (o_('off_on')) {
				h += srow('اسم المكان', inp('off_venue', 'text', ' placeholder="مثال: قاعة المؤتمرات"'));
				h += srow('العنوان', inp('off_addr', 'text'));
				h += srow('موعد البداية', inp('off_start', 'datetime-local'));
				h += srow('رابط الخريطة', inp('off_map', 'url', ' dir="ltr" placeholder="https://maps.google.com/..."'));
				h += srow('ملاحظات', '<textarea class="rwb-si" rows="4" data-opt="off_note">' + esc(o_('off_note')) + '</textarea>');
			}
		} else if (setTab === 'pricing') {
			h += srow('السعر العادي', '<input type="text" class="rwb-si" data-c="price" value="' + esc(C.price) + '" placeholder="0">', 'اتركه فارغًا ليُعرض المساق مجانًا.');
			var sched = C._sched || o_('sale_from') || o_('sale_to');
			h += srow('سعر البيع', inp('sale', 'text', ' placeholder="اختياري"') + '<button type="button" class="rwb-link rwb-link--s" data-act="sched">' + (sched ? 'إخفاء الجدولة' : 'الجدولة') + '</button>' +
				(sched ? '<div class="rwb-pair"><label class="rwb-mini-l">من' + inp('sale_from', 'datetime-local') + '</label><label class="rwb-mini-l">إلى' + inp('sale_to', 'datetime-local') + '</label></div>' : ''),
				'إن كتبته يظهر السعر العادي مشطوبًا. اترك الجدولة فارغة ليسري دائمًا.');
			h += srow('بادئة السعر', inp('price_pre', 'text'), 'نص يُعرض قبل السعر، مثل: فقط، من…');
			h += srow('لاحقة السعر', inp('price_suf', 'text'), 'نص يُعرض بعد السعر، مثل: لكل شهر…');
			h += '<p class="rwb-note">الاشتراك في المساقات مجاني حاليًا، والسعر للعرض فقط إلى أن تُربط بوابة دفع.</p>';
		} else if (setTab === 'extra') {
			h += srow('وصف مختصر', '<textarea class="rwb-si" rows="4" data-c="excerpt" placeholder="يظهر في بطاقة المساق">' + esc(C.excerpt) + '</textarea>');
			h += srow('ماذا سيتعلّم الطالب', lines('learn', 'سطر لكل عنصر'), 'اكتب كل نقطة في سطر مستقل.');
			h += srow('المتطلبات', lines('reqs', 'سطر لكل عنصر'));
			h += srow('الفئة المستهدفة', lines('aud', 'سطر لكل عنصر'));
			h += srow('تتضمن الدورة', lines('incl', 'مثال: شهادة إتمام'));
		} else if (setTab === 'rating') {
			h += sw('rate_on', 'تفعيل التقييم', 'يتيح تقييم المساق بالنجوم ويعرض المتوسط في صفحته.');
			if (o_('rate_on')) {
				h += sw('rate_subs', 'للمشتركين فقط', 'لا يُقيّم المساق إلا المشتركون فيه.');
				h += srow('متوسط تقييم مبدئي', inp('seed_avg', 'number', ' min="0" max="5" step="0.1"'), 'من 0 إلى 5. يُحتسب مع التقييمات الحقيقية.');
				h += srow('عدد التقييمات المبدئية', inp('seed_n', 'number', ' min="0" step="1"'));
			}
		} else if (setTab === 'author') {
			var list = (cfg.authors || []).slice();
			if (!list.some(function (a) { return a.id === +C.author; })) list.unshift({ id: +C.author, name: 'الكاتب الحالي' });
			var map = {}; list.forEach(function (a) { map[a.id] = a.name; });
			h += srow('الكاتب', selh('data-c="author"', C.author, map, !cfg.canAuthor), cfg.canAuthor ? 'صاحب المساق الذي يظهر اسمه مدرّبًا.' : 'تغيير الكاتب متاح لمن يملك صلاحية تحرير مقالات الآخرين.');
			h += srow('اسم المدرّب (يدويًا)', inp('author_name', 'text', ' placeholder="مثال: د. يحيى الغوثاني" maxlength="120"'), 'اكتب الاسم الذي يظهر مدرّبًا في صفحة المساق بدل اسم الكاتب. اتركه فارغًا لإظهار اسم الكاتب.');
			h += sw('show_author', 'إظهار اسم المدرّب', 'يظهر «المدرّب» (الاسم المكتوب أو الكاتب) ضمن بيانات المساق في صفحته.');
		} else if (setTab === 'cert') {
			var G = cfg.cert || {}, cm = o_('cert_mode') || 'global';
			h += srow('إعدادات الشهادة', selh('data-opt="cert_mode"', cm, { global: 'استخدام الإعدادات العامة (الافتراضي)', custom: 'تخصيص لهذا المساق', off: 'بدون شهادة لهذا المساق' }),
				'تظهر الشهادة للطالب بعد إنجاز كل دروس المساق، وتنبثق له نافذة يكتب فيها اسمه فيوضع على الشهادة تلقائيًا.');
			if (cm === 'global') {
				if (G.on) {
					h += srow('الشهادة العامة', RWCertEditor.html(G.url, G.layers, { course: (C.title || '') || 'اسم المساق' }),
						'هذا المساق يستخدم الشهادة العامة. لتعديلها لكل المساقات: <a href="' + esc(G.settingsUrl) + '" target="_blank" rel="noopener">الإعدادات العامة</a>.');
				} else {
					h += srow('الشهادة العامة', '<em>غير مفعّلة حاليًا، فلن تظهر شهادة لهذا المساق.</em>', 'فعّلها وارفع صورتها من <a href="' + esc(G.settingsUrl) + '" target="_blank" rel="noopener">الإعدادات العامة</a>، أو اختر «تخصيص لهذا المساق».');
				}
			} else if (cm === 'custom') {
				h += srow('الشهادة', '<div id="rwb-cedit"></div>', 'المتغيّرات: {student} اسم الطالب، {course} اسم المساق، {date} تاريخ الإصدار، {instructor} المدرّب.');
			}
		} else if (setTab === 'files') {
			var m = o_('materials') || [];
			h += '<div class="rwb-hint rwb-hint--top"><p>+ الحد الأقصى للملفات: 50 ملفًا.</p><p>+ يُسمح برفع ملفات PDF فقط.</p></div>';
			m.forEach(function (x, i) {
				var up = x.m !== 'url';
				h += '<div class="rwb-mat" data-i="' + i + '">' +
					srow('عنوان الملف', '<input type="text" class="rwb-si" data-mat="t" value="' + esc(x.t) + '" placeholder="أدخل عنوان الملف">') +
					srow('الطريقة', selh('data-mat="m"', up ? 'upload' : 'url', { upload: 'رفع', url: 'رابط' })) +
					srow('الملف', up ? '<button type="button" class="rwb-btn" data-act="pick-mat">' + (x.u ? 'استبدال الملف' : 'اختر ملفًا') + '</button>' + (x.u ? '<span class="rwb-mats__u" dir="ltr">' + esc(x.u) + '</span>' : '')
						: '<input type="url" class="rwb-si" data-mat="u" dir="ltr" value="' + esc(x.u) + '" placeholder="https://.../file.pdf">') +
					srow('يظهر في الدروس', matLessons(x, i)) +
					'<div class="rwb-mat__a"><button type="button" class="rwb-btn rwb-btn--sm rwb-btn--danger" data-act="del-mat">إزالة</button></div></div>';
			});
			h += (m.length >= 50 ? '' : '<div class="rwb-mat-btns"><button type="button" class="rwb-btn" data-act="add-mat">إضافة ملفات مرفقة</button> <button type="button" class="rwb-btn" data-act="imp-open" aria-expanded="' + (imp.open ? 'true' : 'false') + '">استيراد من مساقات أخرى</button></div>');
			if (imp.open) { h += impPanel(); }
		}
		return h;
	}
	/* استيراد ملفات مرفقة من المساقات الأخرى: يضيف نسخًا (العنوان والرابط) دون إسنادها لدروس، ويعلّم الموجود منها */
	var imp = { open: false, loading: false, data: null, sel: {} };
	function impHave(u) { return (C.opts.materials || []).some(function (x) { return x.u === u; }); }
	function impPanel() {
		if (imp.loading || !imp.data) return '<div class="rwb-imp" id="rwb-imp"><p class="rwb-hint">جارٍ تحميل ملفات المساقات الأخرى…</p></div>';
		var h = '<div class="rwb-imp" id="rwb-imp"><div class="rwb-imp__h"><b>استيراد من ملفات المساقات الأخرى</b><button type="button" class="rwb-x" data-act="imp-close" aria-label="إغلاق">×</button></div>', n = 0;
		if (!imp.data.length) return h + '<p class="rwb-hint">لا توجد ملفات مرفقة في مساقات أخرى.</p></div>';
		h += '<input type="search" class="rwb-si" id="rwb-imp-q" placeholder="بحث باسم الملف أو المساق" aria-label="بحث">';
		h += '<div class="rwb-imp__l">';
		imp.data.forEach(function (c, ci) {
			h += '<div class="rwb-imp__g" data-ig><div class="rwb-ml__s">' + esc(c.title) + '</div>';
			c.mats.forEach(function (x, mi) {
				var has = impHave(x.u), k = ci + '|' + mi, on = !has && imp.sel[k]; if (on) n++;
				h += '<label class="rwb-chk" data-n="' + esc((matLabel(x) + ' ' + c.title).toLowerCase()) + '"><input type="checkbox" data-imp="' + k + '"' + (has || on ? ' checked' : '') + (has ? ' disabled' : '') + '> ' + esc(matLabel(x)) + (has ? ' <em class="rwb-imp__has">موجود بالفعل</em>' : '') + '</label>';
			});
			h += '</div>';
		});
		h += '</div><div class="rwb-imp__f"><button type="button" class="rwb-btn" data-act="imp-do">استيراد المحدد (<span id="rwb-imp-n">' + n + '</span>)</button><span class="rwb-hint">الملفات المستوردة لا تُسند لأي درس، أسندها من «يظهر في الدروس». المتاح: ' + Math.max(0, 50 - (C.opts.materials || []).length) + ' ملفًا.</span></div></div>';
		return h;
	}
	function impLoad() {
		if (imp.data || imp.loading) return;
		imp.loading = true;
		$.post(cfg.ajax, { action: 'rw_builder_other_mats', nonce: cfg.nonce, course: cfg.course.id }).done(function (res) {
			imp.loading = false;
			if (res && res.success && res.data) { imp.data = res.data.courses || []; } else { imp.open = false; toast((res && res.data && res.data.msg) || 'تعذّر تحميل ملفات المساقات الأخرى.', true); }
			repaintSet();
		}).fail(function () { imp.loading = false; imp.open = false; toast('تعذّر تحميل ملفات المساقات الأخرى.', true); repaintSet(); });
	}
	function settingsForm() {
		var h = '<div class="rwb-set"><nav class="rwb-set__nav" aria-label="أقسام الإعدادات">';
		ST.forEach(function (t) { h += '<a href="#" class="rwb-set__a' + (setTab === t[0] ? ' is-on' : '') + '" data-act="set-tab" data-t="' + t[0] + '">' + t[1] + '</a>'; });
		h += '</nav><div class="rwb-set__p" id="rwb-setp">' + setPanel() + '</div></div>';
		$('#rwb-view').html(h);
		mountCert();
	}
	function repaintSet() { var p = $('#rwb-setp'); if (p.length) { p.html(setPanel()); mountCert(); } }
	/* محرّر الشهادة (طبقات النصوص) يُركَّب عند اختيار «تخصيص لهذا المساق» */
	function mountCert() {
		var el = $('#rwb-cedit'); if (!el.length) return;
		RWCertEditor.mount(el, { id: C.opts.cert_id, url: C.opts.cert_url, layers: C.opts.cert_layers }, function (st) {
			C.opts.cert_id = st.id; C.opts.cert_url = st.url; C.opts.cert_layers = st.layers; setDirty('c');
		});
	}

	/* حقول الإعدادات الموسّعة */
	app.on('input change', '#rwb-view [data-opt]', function (e) {
		var $t = $(this), k = $t.attr('data-opt'), v;
		if ($t.is(':checkbox')) { if (e.type === 'input') return; v = $t.prop('checked'); } else { v = $t.val(); }
		C.opts[k] = v; setDirty('c');
		if (k === 'cert_mode') {
			if (e.type === 'input') return;
			var G = cfg.cert || {}; /* عند أول تخصيص نبدأ من الشهادة العامة ثم يعدّل عليها */
			if (v === 'custom' && !(+C.opts.cert_id) && G.id) { C.opts.cert_id = G.id; C.opts.cert_url = G.url; C.opts.cert_layers = JSON.parse(JSON.stringify(G.layers || [])); }
			repaintSet(); return;
		}
		if (RERENDER.indexOf(k) > -1 && $t.is(':checkbox')) repaintSet();
	});
	app.on('input change', '#rwb-view [data-lines]', function () {
		C.opts[$(this).attr('data-lines')] = $(this).val().split('\n'); setDirty('c');
	});
	app.on('change', '#rwb-view [data-matl]', function () {
		var $t = $(this), m = C.opts.materials[+$t.closest('.rwb-mat').attr('data-i')]; if (!m || !m.u) { this.checked = false; toast('اختر الملف أولًا.', true); return; }
		var k = +$t.attr('data-matl'), r = find(k); if (!r) return;
		r.it.mats = (r.it.mats || []).filter(function (v) { return v !== m.u; });
		if (this.checked) r.it.mats.push(m.u);
		setDirty('l');
		var n = $t.closest('.rwb-ml').find('input:checked').length; $t.closest('.rwb-ml').find('summary').text(n ? n + ' درس محدد' : 'اختر الدروس');
	});
	app.on('input change', '#rwb-view [data-mat]', function () {
		var $t = $(this), it = C.opts.materials[+$t.closest('.rwb-mat').attr('data-i')]; if (!it) return;
		var f = $t.attr('data-mat'), oldU = it.u; it[f] = $t.val(); setDirty('c'); if (f === 'u') matRelink(oldU, it.u);
		if (f === 'm') { matRelink(it.u, ''); it.u = ''; repaintSet(); }
	});


	/* ---------- المنهج: وحدات قابلة للطيّ ودروس بصفوف ---------- */
	function count(n) { return n + ' العناصر'; }
	function rowHtml(it) {
		return '<li class="rwb-o-it" data-k="' + it._k + '" data-act="pick-item" tabindex="0" role="button" aria-label="تحرير: ' + esc(it.title || 'درس بلا عنوان') + '">' +
			'<span class="rwb-handle" title="اسحب">⋮⋮</span>' +
			'<span class="rwb-ico rwb-ico--' + esc(it.type) + ' rwb-ico--xs" title="' + esc(cfg.types[it.type]) + '">' + svg(TYPE_ICON[it.type]) + '</span>' +
			'<span class="rwb-o-t">' + esc(it.title || 'درس بلا عنوان') + '</span>' +
			(needs(it) ? '<em class="rwb-warn">' + esc(needs(it)) + '</em>' : '') +
			'<span class="rwb-ia">' +
				'<button type="button" class="rwb-ib' + (it.preview ? ' is-on' : '') + '" data-act="toggle-prev" title="' + (it.preview ? 'متاح للمعاينة بدون اشتراك' : 'للمشتركين فقط') + '" aria-label="تبديل المعاينة المجانية" aria-pressed="' + (!!it.preview) + '">' + svg(it.preview ? 'eye' : 'eyeoff') + '</button>' +
				'<button type="button" class="rwb-ib" data-act="edit-item" title="تعديل" aria-label="تعديل">' + svg('edit') + '</button>' +
				'<button type="button" class="rwb-ib rwb-ib--del" data-act="del-item" title="حذف الدرس" aria-label="حذف الدرس">' + svg('trash') + '</button>' +
			'</span></li>';
	}
	function curriculum() {
		var all = flat(), allOpen = state.some(function (s) { return !s.collapsed; });
		var h = '<div class="rwb-cur" id="rwb-cur"><div class="rwb-cur__h"><span>تفاصيل</span>' +
			'<span class="rwb-cur__n">' + state.length + ' الأقسام <i></i> ' + all.length + ' العناصر' +
			'<button type="button" class="rwb-ib" data-act="toggle-all" title="' + (allOpen ? 'طيّ الكل' : 'فتح الكل') + '" aria-label="' + (allOpen ? 'طيّ الكل' : 'فتح الكل') + '">' + svg('chev') + '</button></span></div>';
		h += '<div class="rwb-o-secs">';
		state.forEach(function (sec) {
			h += '<section class="rwb-o-sec' + (sec.collapsed ? ' is-collapsed' : '') + '" data-sk="' + sec._k + '">' +
				'<div class="rwb-o-sh"><span class="rwb-handle rwb-sh" title="اسحب لإعادة ترتيب الوحدة">⋮⋮</span>' +
				'<input type="text" data-sf="title" value="' + esc(sec.title) + '" placeholder="عنوان الوحدة" aria-label="عنوان الوحدة">' +
				'<span class="rwb-o-cnt">' + count(sec.items.length) + '</span>' +
				'<button type="button" class="rwb-ib rwb-ib--del" data-act="del-sec" title="حذف الوحدة" aria-label="حذف الوحدة">' + svg('trash') + '</button>' +
				'<button type="button" class="rwb-ib rwb-chev" data-act="toggle-sec" title="طيّ / فتح" aria-label="طيّ / فتح الوحدة" aria-expanded="' + (!sec.collapsed) + '">' + svg('chev') + '</button></div>' +
				'<div class="rwb-o-body">';
			if (sec.desc || sec.showDesc) {
				h += '<textarea class="rwb-sdesc" data-sdesc rows="3" placeholder="وصف الوحدة (اختياري)" aria-label="وصف الوحدة">' + esc(sec.desc) + '</textarea>';
			} else {
				h += '<button type="button" class="rwb-sdesc rwb-sdesc--add" data-act="add-desc">' + svg('plus') + ' إضافة وصف</button>';
			}
			h += '<ul class="rwb-o-items">';
			sec.items.forEach(function (it) { h += rowHtml(it); });
			h += '</ul><div class="rwb-o-add">' +
				'<button type="button" class="rwb-addbtn" data-act="add-item" data-t="audio">' + svg('music') + ' درس جديد</button>' +
				'<details class="rwb-menu"><summary class="rwb-addbtn rwb-addbtn--more" title="أنواع أخرى" aria-label="أنواع أخرى من الدروس">' + svg('chev') + '</summary><div class="rwb-menu__l">';
			Object.keys(cfg.types).forEach(function (k) { if (k !== 'quiz') h += '<button type="button" data-act="add-item" data-t="' + k + '">' + svg(TYPE_ICON[k]) + ' ' + esc(cfg.types[k]) + '</button>'; });
			h += '</div></details>';
			if (cfg.types.quiz) h += '<button type="button" class="rwb-addbtn" data-act="add-item" data-t="quiz">' + svg('quiz') + ' ' + 'اختبار جديد</button>';
			h += '</div></div></section>';
		});
		h += '</div><button type="button" class="rwb-addsec" data-act="add-sec">+ وحدة جديدة</button></div>';
		$('#rwb-view').html(h);
		var el = $('#rwb-cur');
		el.find('.rwb-o-secs').sortable({ items: '> .rwb-o-sec', handle: '.rwb-sh', placeholder: 'rwb-ph', stop: function () { setTimeout(reorder, 0); } });
		el.find('.rwb-o-items').sortable({ items: '> .rwb-o-it', handle: '.rwb-handle', connectWith: '.rwb-o-items', placeholder: 'rwb-ph', stop: function () { setTimeout(reorder, 0); } });
	}

	/* ---------- الاختبارات: كل اختبارات المساق في مكان واحد (الاختبار درس من نوع quiz يُحفظ مع المنهج) ---------- */
	var examTarget = 'course'; /* موضع الاختبار الجديد: course (نهاية المساق) | sec:<k> (آخر الوحدة) | les:<k> (بعد درس) */
	function qCount(it) { return (it.qs || []).filter(function (q) { return q.q && (q.opts || []).filter(Boolean).length >= 2; }).length; }
	function secName(sec, i) { return sec.title || ('الوحدة ' + (i + 1)); }
	function exams() {
		var rows = [], total = 0, passSum = 0, incomplete = 0, drafts = 0;
		state.forEach(function (s, si) {
			s.items.forEach(function (it) {
				if (it.type !== 'quiz') return;
				rows.push({ it: it, sec: s, si: si });
				total += qCount(it); passSum += (+it.pass || 0);
				if (needs(it)) incomplete++;
				if (it.status === 'draft') drafts++;
			});
		});
		var avg = rows.length ? Math.round(passSum / rows.length) + '%' : '—';
		var h = '<div class="rwb-stats rwb-stats--4">' +
			stat('violet', 'quiz', 'الاختبارات', rows.length) +
			stat('sky', 'file', 'إجمالي الأسئلة', total) +
			stat('green', 'eye', 'متوسط درجة النجاح', avg) +
			stat('gold', 'clock', 'تحتاج استكمالًا', incomplete) + '</div>';

		var tg = '<option value="course"' + (examTarget === 'course' ? ' selected' : '') + '>المساق — اختبار عام في نهاية المساق</option>';
		state.forEach(function (s, i) {
			tg += '<optgroup label="' + esc(secName(s, i)) + '"><option value="sec:' + s._k + '"' + (examTarget === 'sec:' + s._k ? ' selected' : '') + '>نهاية ' + esc(secName(s, i)) + '</option>';
			s.items.forEach(function (it) { if (it.type !== 'quiz') tg += '<option value="les:' + it._k + '"' + (examTarget === 'les:' + it._k ? ' selected' : '') + '>تحت الدرس: ' + esc(it.title || 'درس بلا عنوان') + '</option>'; });
			tg += '</optgroup>';
		});
		h += '<div class="rwb-card rwb-list rwb-exams"><div class="rwb-list__h"><h2>اختبارات المساق</h2><span>المجموع: <b>' + rows.length + '</b>' + (drafts ? ' — مسودات: <b>' + drafts + '</b>' : '') + '</span></div>' +
			'<div class="rwb-exbar"><label for="rwb-exunit">إضافة اختبار</label><select id="rwb-exunit" data-exunit>' + tg + '</select><button type="button" class="rwb-save" data-act="exam-add">+ اختبار جديد</button></div>';

		if (!rows.length) {
			h += '<p class="rwb-none">لا توجد اختبارات في هذا المساق بعد. اختر الوحدة ثم اضغط «اختبار جديد».</p>';
		} else {
			var lastSi = -1;
			rows.forEach(function (x) {
				if (x.si !== lastSi) { lastSi = x.si; h += '<h3 class="rwb-exsec">' + esc(secName(x.sec, x.si)) + '</h3>'; }
				var it = x.it, n = qCount(it), why = needs(it), draft = it.status === 'draft';
				h += '<div class="rwb-ex" data-k="' + it._k + '" data-act="exam-open" tabindex="0" role="button" aria-label="تحرير الاختبار: ' + esc(it.title || 'اختبار بلا عنوان') + '">' +
					'<span class="rwb-ico rwb-ico--quiz rwb-ico--sm">' + svg('tquiz') + '</span>' +
					'<span class="rwb-li__t"><b>' + esc(it.title || 'اختبار بلا عنوان') + '</b><small>' + n + ' سؤال — النجاح ' + (+it.pass || 0) + '%' + (+it.time ? ' — ' + (+it.time) + ' دقيقة' : '') + (+it.tries ? ' — ' + (+it.tries) + ' محاولات' : '') + '</small></span>' +
					(why ? '<em>' + esc(why) + '</em>' : '') +
					'<span class="rwb-chip' + (draft || !it.id ? ' rwb-chip--d' : '') + '">' + (draft ? 'مسودة' : (it.id ? 'منشور' : 'جديد')) + '</span>' +
					'<span class="rwb-ia">' +
						'<button type="button" class="rwb-btn rwb-btn--sm" data-act="exam-q" title="إضافة سؤال لهذا الاختبار">+ سؤال</button>' +
						'<button type="button" class="rwb-ib" data-act="exam-open" title="تعديل" aria-label="تعديل">' + svg('edit') + '</button>' +
						'<button type="button" class="rwb-ib rwb-ib--del" data-act="exam-del" title="حذف الاختبار" aria-label="حذف الاختبار">' + svg('trash') + '</button>' +
					'</span></div>';
			});
		}
		$('#rwb-view').html(h + '</div>');
	}
	function reorder() {
		var secs = {}, items = {};
		state.forEach(function (s) { secs[s._k] = s; s.items.forEach(function (it) { items[it._k] = it; }); });
		var ns = [];
		$('#rwb-cur .rwb-o-sec').each(function () {
			var s = secs[+$(this).attr('data-sk')], its = [];
			$(this).find('.rwb-o-it').each(function () { var x = items[+$(this).attr('data-k')]; if (x) its.push(x); });
			if (s) { s.items = its; ns.push(s); }
		});
		state = ns; setDirty('l'); curriculum();
	}

	/* استخراج رابط Google Drive من مشغّل مضمّن في محتوى الدرس: يوضع في «المصدر» ويُزال المشغّل من المحتوى كي لا يتكرر */
	var autoNote = false;
	function driveIdOf(u) {
		var m = /drive\.google\.com\/(?:file\/(?:u\/\d+\/)?d\/|(?:open|uc)\?(?:[^#]*&)?id=)([A-Za-z0-9_-]+)/.exec(String(u || ''));
		return m ? m[1] : '';
	}
	/* نوع الدرس القديم (نصي ومشغّل Drive مضمّن): صوتي افتراضيًا، ويمكن تغييره من «الإعدادات» */
	function guessMediaType(it) {
		return it.hint === 'video' ? 'video' : 'audio'; /* الافتراضي صوتي، وفيديو إذا كان ملف Drive فيديو فعلًا */
	}
	function takeDriveFromDesc(it) {
		if (!it || !(HINTS[it.type] || it.type === 'text') || it.type === 'image' || String(it.url || '').trim() !== '' || !it.desc) return false;
		var re = /<iframe\b[^>]*?\bsrc\s*=\s*(["'])([^"']*)\1[^>]*>\s*(?:<\/iframe>)?/gi, m, id = '', found = null;
		while ((m = re.exec(it.desc))) {
			id = driveIdOf(m[2].replace(/&amp;/g, '&'));
			if (id) { found = m; break; }
		}
		if (!found) return false;
		var d = it.desc.replace(found[0], '');
		/* أغلفة فارغة خلّفها المشغّل المحذوف */
		d = d.replace(/<figure\b[^>]*>\s*(?:<div\b[^>]*>\s*)?(?:<\/div>\s*)?<\/figure>/gi, '')
			.replace(/<div\b[^>]*class=(["'])[^"']*\brw-embed\b[^"']*\1[^>]*>\s*<\/div>/gi, '')
			.replace(/<p>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>/gi, '');
		it.url = 'https://drive.google.com/file/d/' + id + '/view';
		if (it.type === 'text') { it.type = guessMediaType(it); } /* الدروس القديمة نصية ومشغّل Drive داخل المحتوى: تتحول إلى درس بمصدر مثل الجديد */
		it.desc = d.replace(/^\s+|\s+$/g, '');
		if (it.type !== 'text' && !$('<div>').html(it.desc).text().replace(/[\s\u00a0\u200b]/g, '') && !/<(img|video|audio|table)\b/i.test(it.desc)) it.showdesc = false;
		return true;
	}

	/* عند التحميل: كل درس نصي فيه مشغّل Drive مضمّن يصبح صوتيًا بمصدر جاهز (يظهر في القائمة بأيقونة «صوتي») ويُثبَّت عند «تحديث» */
	flat().forEach(function (it) { if (it.type === 'text' && takeDriveFromDesc(it)) { dirty.l = true; } });

	/* نافذة تحرير الدرس */
	var lastRow = null, mTab = 'ov', snap = null, snapNew = false, snapDirty = false, preDirty = false, lessonEd = false;
	function openItem(k, isNew) {
		sel = k; lastRow = k; mTab = 'ov';
		var r = find(k); snap = r ? JSON.stringify(r.it) : null; snapNew = !!isNew; snapDirty = isNew ? preDirty : dirty.l;
		autoNote = false;
		if (r && !isNew && takeDriveFromDesc(r.it)) { autoNote = true; setDirty('l'); }
		editor();
		$('#rwb-modal').prop('hidden', false); $('body').addClass('rwb-modal-on');
		setTimeout(function () { $('#rwb-title').focus(); }, 30);
	}
	function closeModal(silent) {
		if ($('#rwb-modal').prop('hidden')) return;
		pullL(); teardownL();
		$('#rwb-modal').prop('hidden', true); $('body').removeClass('rwb-modal-on');
		if (!silent && view === 'curriculum') { curriculum(); $('.rwb-o-it[data-k="' + lastRow + '"]').focus(); }
			else if (!silent && view === 'exams') { exams(); $('.rwb-ex[data-k="' + lastRow + '"]').focus(); }
	}
	function cancelItem() {
		pullL();
		var r = sel ? find(sel) : null;
		if (r && snap) {
			if (snapNew) {
					var sc = state[r.s]; sc.items.splice(r.i, 1); sel = null;
					if (state.length > 1 && !sc.items.length && sc.title === 'الاختبار النهائي' && !sc.desc) { state.splice(r.s, 1); } /* وحدة أُنشئت لهذا الاختبار وأُلغي */
				}
			else { var c = JSON.parse(snap); c._k = r.it._k; state[r.s].items[r.i] = c; }
			dirty.l = snapDirty; setDirty();
		}
		closeModal();
	}
	function trashItem() {
		var r = sel ? find(sel) : null; if (!r) return;
		if (!confirm('نقل هذا الدرس إلى سلة المهملات عند الحفظ؟')) return;
		state[r.s].items.splice(r.i, 1); sel = null; setDirty('l');
		closeModal();
	}

	/* وصف الدرس: محرر ووردبريس المرئي */
	function pullL() {
		if (!lessonEd) return;
		var r = sel ? find(sel) : null; if (!r) return;
		try { r.it.desc = wp.editor.getContent('rwb-ldesc'); } catch (e) { var t = document.getElementById('rwb-ldesc'); if (t) r.it.desc = t.value; }
	}
	function teardownL() {
		if (!lessonEd) return;
		try { wp.editor.remove('rwb-ldesc'); } catch (e) { /* لا شيء */ }
		lessonEd = false;
	}
	function initL() {
		var ta = document.getElementById('rwb-ldesc'), r = sel ? find(sel) : null; if (!ta || !r) return;
		var it = r.it;
		if (!(window.wp && wp.editor && wp.editor.initialize)) { $(ta).on('input', function () { it.desc = ta.value; setDirty('l'); }); return; }
		var d = wp.editor.getDefaultSettings ? wp.editor.getDefaultSettings() : {};
		var tm = $.extend(fullTM(d, 380), {
			setup: function (ed) {
				ed.on('init', function () { it.desc = ed.getContent(); });
				ed.on('input keyup change undo redo', function () { var v = ed.getContent(); if (v !== it.desc) { it.desc = v; setDirty('l'); } });
			}
		});
		wp.editor.initialize('rwb-ldesc', { tinymce: tm, quicktags: d.quicktags || true, mediaButtons: true });
		lessonEd = true;
		$(ta).on('input', function () { if (ta.value !== it.desc) { it.desc = ta.value; setDirty('l'); } });
	}

	/* ---------- محرر الدرس ---------- */
	function quizHtml(it) {
		var h = '';
		(it.qs || []).forEach(function (q, qi) {
			h += '<div class="rwb-q" data-q="' + qi + '"><div class="rwb-row"><label>السؤال ' + (qi + 1) + '</label><input type="text" data-qf="q" value="' + esc(q.q) + '"><input type="number" class="rwb-pts" min="1" max="100" data-qf="pts" value="' + esc(q.pts || 1) + '" title="درجة السؤال" aria-label="درجة السؤال"><button type="button" class="rwb-x" data-act="del-q" title="حذف السؤال" aria-label="حذف السؤال">🗑</button></div>';
			h += '<p class="rwb-hint rwb-hint--ans">الدائرة المحددة بجانب الخيار هي الإجابة الصحيحة (الرقم بجانب السؤال = درجته).</p>';
			(q.opts || []).forEach(function (o, oi) {
				h += '<div class="rwb-opt' + (q.ans === oi ? ' is-ans' : '') + '"><input type="radio" name="rwa_' + qi + '" data-act="ans" data-o="' + oi + '"' + (q.ans === oi ? ' checked' : '') + ' title="الإجابة الصحيحة"><input type="text" data-o="' + oi + '" data-qo="1" value="' + esc(o) + '" placeholder="الخيار ' + (oi + 1) + '"><button type="button" class="rwb-x" data-act="del-o" data-o="' + oi + '" title="حذف الخيار" aria-label="حذف الخيار">×</button></div>';
			});
			if ((q.opts || []).length < 6) h += '<div><button type="button" class="rwb-btn rwb-btn--sm" data-act="add-o">+ خيار</button></div>';
			h += '<div class="rwb-row"><label>التعليل</label><input type="text" data-qf="why" value="' + esc(q.why) + '" placeholder="يظهر بعد الإجابة (اختياري)"></div></div>';
		});
		return h + '<div><button type="button" class="rwb-btn" data-act="add-q">+ سؤال</button></div><p class="rwb-hint">حدّد الإجابة الصحيحة بالدائرة بجانب الخيار.</p>';
	}
	function editor() {
		var main = $('#rwb-main'); if (!main.length) return;
		pullL(); teardownL();
		var r = sel ? find(sel) : null;
		if (!r) { main.html('<p class="rwb-none">اختر درسًا لتحريره.</p>'); return; }
		var it = r.it, sec = state[r.s], draft = it.status === 'draft';
		$('#rwb-mh').html('<h2>' + (snapNew ? 'إضافة درس' : 'تعديل الدرس') + '</h2><span class="rwb-chip' + (draft ? ' rwb-chip--d' : '') + '">' + (draft ? 'مسودة' : (it.id ? 'منشور' : 'جديد')) + '</span>');
		$('#rwb-mt').html([['ov', 'نظرة عامة'], ['set', 'الإعدادات']].map(function (t) {
			return '<a href="#" role="tab" class="rwb-mtab' + (mTab === t[0] ? ' is-on' : '') + '" data-act="m-tab" data-t="' + t[0] + '" aria-selected="' + (mTab === t[0]) + '">' + t[1] + '</a>';
		}).join(''));
		var h = '<div class="rwb-mform">';
		if (mTab === 'ov') {
			h += '<div class="rwb-fld"><label for="rwb-title">العنوان</label><input type="text" data-f="title" value="' + esc(it.title) + '" placeholder="عنوان الدرس" id="rwb-title"></div>';
			if (snapNew && cfg.courses && cfg.courses.length) {
				var curC = cfg.courses.filter(function (c) { return c.id === cfg.course.id; })[0];
				h += '<div class="rwb-fld"><label for="rwb-lcourse">المساق</label><div class="rwb-cb"><input type="text" id="rwb-lcourse" class="rwb-cb__in" role="combobox" aria-expanded="false" aria-controls="rwb-cb-list" aria-autocomplete="list" autocomplete="off" placeholder="اكتب أول حروف اسم المساق أو اخترها من القائمة" value="' + esc(curC ? curC.title : courseTitle()) + '"><ul id="rwb-cb-list" class="rwb-cb__list" role="listbox" hidden></ul></div>' + (sec && sec.title ? '<p class="rwb-hint">الوحدة: ' + esc(sec.title) + '</p>' : '') + '</div>';
			} else {
				h += '<p class="rwb-assign">مُسند إلى <b>' + esc(courseTitle()) + '</b>' + (sec && sec.title ? ' — ' + esc(sec.title) : '') + '</p>';
			}
			if (it.id && cfg.course.view) {
				var lu = cfg.course.view + (cfg.course.view.indexOf('?') > -1 ? '&' : '?') + 'lesson=' + it.id;
				h += '<div class="rwb-fld"><label>رابط الدرس</label><a class="rwb-plink" dir="ltr" href="' + esc(lu) + '" target="_blank" rel="noopener">' + esc(lu) + '</a></div>';
			}
			if (HINTS[it.type]) {
				h += '<div class="rwb-fld"><label>المصدر</label><div class="rwb-src"><input type="url" data-f="url" value="' + esc(it.url) + '" placeholder="https://..." dir="ltr"><button type="button" class="rwb-btn" data-act="pick-media">رفع / اختيار من المكتبة</button></div><p class="rwb-hint">' + HINTS[it.type] + '</p><p id="rwb-srcchk" class="rwb-srcchk" role="status" aria-live="polite" hidden></p>' + (autoNote ? '<p class="rwb-hint">أُخذ الرابط تلقائيًا من مشغّل Google Drive المضمّن في المحتوى وأُزيل المشغّل منه. اضغط «حفظ» لتثبيت التغيير، أو «إلغاء» للتراجع.</p>' : '') + '</div>';
			}
			if (it.type === 'quiz') { h += '<div class="rwb-fld"><label>الأسئلة</label>' + quizHtml(it) + '</div>'; }
			else {
				if (it.type === 'text') it.showdesc = true;
				if (it.type !== 'text') { h += '<label class="rwb-chk rwb-chk--b"><input type="checkbox" data-act="toggle-desc"' + (it.showdesc ? ' checked' : '') + '> إظهار وصف / محتوى للدرس (يظهر المحرر ويُعرض للطلاب أسفل المشغّل)</label>'; }
				if (it.showdesc) { h += '<div class="rwb-fld"><label for="rwb-ldesc">' + (it.type === 'text' ? 'المحتوى' : 'الوصف') + '</label><textarea id="rwb-ldesc" rows="12">' + esc(it.desc) + '</textarea></div>'; }
			}
			if (it.type !== 'quiz') {
				var nq = (it.qs || []).length;
				h += '<div class="rwb-fld"><label>أسئلة مع الدرس</label>' + (nq ? quizHtml(it) : '<button type="button" class="rwb-btn" data-act="add-q">+ إضافة سؤال يظهر مع الدرس</button><p class="rwb-hint">تظهر الأسئلة للطالب أسفل محتوى هذا الدرس، ويصحّحها بنفسه.</p>') + '</div>';
			}
			if (it.type !== 'quiz') { h += '<div class="rwb-fld"><label>ملفات مرفقة</label><div id="rwb-lmats">' + lmatsInner(it) + '</div><p class="rwb-hint">تظهر الملفات المحددة تحت المشغّل في هذا الدرس.</p></div>'; }
		} else {
			h += '<div class="rwb-fld"><label for="rwb-ltype">النوع</label><select id="rwb-ltype" data-f="type">';
			Object.keys(cfg.types).forEach(function (k) { h += '<option value="' + k + '"' + (k === it.type ? ' selected' : '') + '>' + esc(cfg.types[k]) + '</option>'; });
			h += '</select></div>';
			if (it.type === 'video' || it.type === 'audio') { h += '<div class="rwb-fld"><label for="rwb-ldur">المدة</label><input type="text" id="rwb-ldur" data-f="dur" value="' + esc(it.dur) + '" placeholder="مثال: 12:30 (اختياري)"></div>'; }
			if (it.type === 'quiz' || (it.qs || []).length) { h += '<div class="rwb-fld"><label for="rwb-lpass">درجة النجاح %</label><input type="number" id="rwb-lpass" min="0" max="100" data-f="pass" value="' + esc(it.pass) + '"></div>' +
					'<div class="rwb-fld"><label for="rwb-lshow">إظهار الإجابات الصحيحة للطالب</label><select id="rwb-lshow" data-f="show">' +
						[['always', 'بعد كل محاولة'], ['pass', 'بعد النجاح أو استنفاد المحاولات'], ['never', 'لا تُظهر أبدًا (الدرجة فقط)']].map(function (o) { return '<option value="' + o[0] + '"' + ((it.show || 'always') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select><p class="rwb-hint">تظهر للطالب درجته في كل الأحوال.</p></div>' +
					'<div class="rwb-fld"><label for="rwb-ltime">مدة الاختبار (بالدقائق)</label><input type="number" id="rwb-ltime" min="0" max="600" data-f="time" value="' + esc(it.time || 0) + '"><p class="rwb-hint">0 = بلا حد زمني. عند انتهاء الوقت يُصحَّح الاختبار تلقائيًا.</p></div>' +
					'<div class="rwb-fld"><label for="rwb-ltries">عدد المحاولات</label><input type="number" id="rwb-ltries" min="0" max="50" data-f="tries" value="' + esc(it.tries || 0) + '"><p class="rwb-hint">0 = محاولات غير محدودة. تُحسب المحاولات في متصفح الطالب.</p></div>'; }
			h += '<label class="rwb-chk rwb-chk--b"><input type="checkbox" data-f="preview"' + (it.preview ? ' checked' : '') + '> متاح للمعاينة بدون اشتراك</label>';
		}
		main.html(h + '</div>');
		if (mTab === 'ov' && it.type !== 'quiz') initL();
		if (mTab === 'ov') checkSrc(0);
	}


	/* ---------- الملفات المرفقة داخل نافذة الدرس: اختيار من الموجود أو إضافة ملف جديد يظهر فورًا ---------- */
	function lmatsInner(it, open) {
		var mats = (C.opts.materials || []).filter(function (m) { return m && m.u; }), n = 0, h = '';
		mats.forEach(function (m) {
			var on = (it.mats || []).indexOf(m.u) > -1; if (on) n++;
			h += '<label class="rwb-chk"><input type="checkbox" data-lmat="' + esc(m.u) + '"' + (on ? ' checked' : '') + '> ' + esc(matLabel(m)) + '</label>';
		});
		var list = mats.length
			? '<details class="rwb-ml"' + (open ? ' open' : '') + '><summary>' + (n ? n + ' ملف محدد' : 'اختر من الملفات المرفقة (' + mats.length + ')') + '</summary><div class="rwb-ml__b">' + h + '</div></details>'
			: '<span class="rwb-hint">لا توجد ملفات مرفقة في المساق بعد. أضف ملفًا من الزر.</span>';
		var chosen = '';
		mats.forEach(function (m) { if ((it.mats || []).indexOf(m.u) > -1) chosen += '<li><span>' + esc(matLabel(m)) + '</span><button type="button" class="rwb-x" data-act="lmat-off" data-u="' + esc(m.u) + '" title="إزالة من هذا الدرس" aria-label="إزالة من هذا الدرس">×</button></li>'; });
		return list + (chosen ? '<ul class="rwb-lmat-list">' + chosen + '</ul>' : '') +
			'<div class="rwb-lmat-add"><button type="button" class="rwb-btn rwb-btn--sm" data-act="lmat-up">+ رفع / اختيار ملف PDF</button><button type="button" class="rwb-btn rwb-btn--sm" data-act="lmat-url">+ إضافة برابط</button></div>';
	}
	function lmatsRepaint() {
		var r = sel ? find(sel) : null; if (!r) return;
		var open = $('#rwb-lmats details.rwb-ml').prop('open');
		$('#rwb-lmats').html(lmatsInner(r.it, open));
	}
	/* اسم افتراضي للملف من رابطه: روابط Drive تنتهي بـ view أو preview فلا تصلح اسمًا، فتُعدّ عامة ويُطلب الاسم الحقيقي من الخادم */
	var GENERIC_TAIL = /^(view|preview|edit|open|download|uc|file|d|export|share|sharing)$/i;
	var MAT_PLACEHOLDER = 'ملف مرفق';
	function urlTitle(u) {
		var b = '';
		try { b = decodeURIComponent(String(u || '').split(/[?#]/)[0].split('/').filter(Boolean).pop() || ''); } catch (e) { b = ''; }
		var bare = b.replace(/\.[A-Za-z0-9]{2,5}$/, '');
		if (!bare || GENERIC_TAIL.test(bare) || /^[A-Za-z0-9_-]{25,}$/.test(bare)) return '';
		return b;
	}
	function matLabel(m) { return m.t || urlTitle(m.u) || MAT_PLACEHOLDER; }
	function fetchMatName(u) {
		$.post(cfg.ajax, { action: 'rw_builder_check_src', nonce: cfg.nonce, course: cfg.course.id, url: u }).done(function (res) {
			var d = res && res.success && res.data;
			if (!d || !d.ok || !d.name) return;
			var n = cleanName(d.name); if (!n) return;
			(C.opts.materials || []).forEach(function (m) {
				if (m.u === u && m.t === MAT_PLACEHOLDER) { m.t = n; setDirty('c'); lmatsRepaint(); } /* لا نكتب فوق اسم عدّله المستخدم */
			});
		});
	}
	function lmatAdd(u, t) {
		var r = sel ? find(sel) : null; if (!r || !u) return;
		var ex = (C.opts.materials || []).filter(function (m) { return m.u === u; })[0];
		if (!ex) {
			if (C.opts.materials.length >= 50) { toast('بلغت الحد الأقصى (50 ملفًا).', true); return; }
			var guess = t || urlTitle(u);
			C.opts.materials.push({ t: guess || MAT_PLACEHOLDER, u: u, m: /^https?:\/\/[^/]*\/wp-content\//i.test(u) ? 'upload' : 'url' }); setDirty('c');
			if (!guess) { fetchMatName(u); } /* رابط عام (مثل Drive): نجلب اسم الملف الحقيقي ونستبدل به الاسم المؤقت */
		}
		if (r.it.mats.indexOf(u) < 0) r.it.mats.push(u);
		setDirty('l'); lmatsRepaint();
		$('#rwb-lmats details.rwb-ml').prop('open', true);
	}
	app.on('change', '#rwb-imp [data-imp]', function () {
		if (this.disabled) return;
		var k = $(this).attr('data-imp'); if (this.checked) imp.sel[k] = 1; else delete imp.sel[k];
		$('#rwb-imp-n').text(Object.keys(imp.sel).length);
	});
	app.on('input', '#rwb-imp-q', function () {
		var q = String(this.value || '').trim().toLowerCase();
		$('#rwb-imp .rwb-imp__g').each(function () {
			var any = false;
			$(this).find('label[data-n]').each(function () { var ok = !q || String($(this).attr('data-n')).indexOf(q) > -1; this.style.display = ok ? '' : 'none'; if (ok) any = true; });
			this.style.display = any ? '' : 'none';
		});
	});
	app.on('change', '#rwb-lmats [data-lmat]', function () {
		var r = sel ? find(sel) : null; if (!r) return;
		var u = $(this).attr('data-lmat'); r.it.mats = (r.it.mats || []).filter(function (v) { return v !== u; });
		if (this.checked) r.it.mats.push(u);
		setDirty('l'); lmatsRepaint(); $('#rwb-lmats details.rwb-ml').prop('open', true);
	});
	/* فحص المصدر: أخضر إن كان الرابط صحيحًا ويعمل، وأحمر إن كان خاطئًا (يُفحص في الخادم لأن المتصفح لا يستطيع الوصول إلى Drive) */
	/* تعبئة عنوان الدرس تلقائيًا من اسم الملف: فقط إذا كان العنوان فارغًا أو معبّأ تلقائيًا سابقًا (لا نكتب فوق عنوان كتبه المستخدم) */
	var autoT = {};
	function cleanName(n) {
		n = String(n || '').trim().replace(/\.[A-Za-z0-9]{2,5}$/, '').replace(/[_]+/g, ' ').replace(/\s{2,}/g, ' ').trim();
		return n;
	}
	function autoTitle(it, name) {
		var n = cleanName(name); if (!n || !it) return;
		var cur = String(it.title || '').trim();
		if (cur !== '' && cur !== autoT[it._k]) return;
		if (cur === n) { autoT[it._k] = n; return; }
		it.title = n; autoT[it._k] = n;
		$('#rwb-title').val(n);
		$('#rwb-cur .rwb-o-it[data-k="' + it._k + '"] .rwb-o-t').text(n);
		$('.rwb-form__h b').text(n);
		setDirty('l');
	}
	/* تحديد نوع الدرس تلقائيًا من رابط المصدر (فيديو / صوت / ملف / صورة): لا يتغير إن اختار المستخدم النوع بنفسه من «الإعدادات» */
	var manualType = {};
	var EXT_KIND = {
		mp4: 'video', m4v: 'video', mov: 'video', webm: 'video', mkv: 'video', avi: 'video', wmv: 'video', flv: 'video', '3gp': 'video',
		mp3: 'audio', m4a: 'audio', ogg: 'audio', oga: 'audio', wav: 'audio', aac: 'audio', flac: 'audio', wma: 'audio', opus: 'audio',
		jpg: 'image', jpeg: 'image', png: 'image', gif: 'image', webp: 'image', svg: 'image', bmp: 'image', avif: 'image',
		pdf: 'file', doc: 'file', docx: 'file', ppt: 'file', pptx: 'file', xls: 'file', xlsx: 'file', csv: 'file', txt: 'file', zip: 'file', rar: 'file', '7z': 'file', epub: 'file'
	};
	function extOf(s) { var m = String(s || '').split(/[?#]/)[0].match(/\.([A-Za-z0-9]{2,5})$/); return m ? m[1].toLowerCase() : ''; }
	function detectKind(url, name, serverKind) {
		if (serverKind && cfg.types[serverKind] && HINTS[serverKind]) return serverKind;
		var u = String(url || '').trim(), host = '';
		try { host = new URL(u).hostname.toLowerCase(); } catch (e) { return ''; }
		if (/(^|\.)(youtube\.com|youtu\.be|vimeo\.com)$/.test(host)) return 'video';
		if (/(^|\.)soundcloud\.com$/.test(host)) return 'audio';
		var k = EXT_KIND[extOf(u)] || EXT_KIND[extOf(name)] || '';
		return (k && cfg.types[k]) ? k : '';
	}
	function applyKind(it, kind) {
		if (!it || !kind || manualType[it._k] || it.type === kind || !HINTS[it.type] || !HINTS[kind]) return;
		var hadFocus = document.activeElement && $(document.activeElement).is('[data-f="url"]');
		it.type = kind; setDirty('l'); editor();
		if (hadFocus) { var el = $('#rwb-main [data-f="url"]')[0]; if (el) { el.focus(); try { el.setSelectionRange(el.value.length, el.value.length); } catch (e) { /* لا شيء */ } } }
	}
	var srcCache = {}, srcTimer = null, srcSeq = 0;
	function paintSrc(res) {
		var $n = $('#rwb-srcchk'); if (!$n.length) return;
		if (!res) { $n.prop('hidden', true).text('').removeClass('is-ok is-bad is-wait'); return; }
		$n.prop('hidden', false).removeClass('is-ok is-bad is-wait').addClass(res.wait ? 'is-wait' : (res.ok ? 'is-ok' : 'is-bad')).text((res.wait ? '' : (res.ok ? '✓ ' : '✕ ')) + res.msg);
	}
	function checkSrc(delay) {
		clearTimeout(srcTimer);
		var my = ++srcSeq; /* أي نتيجة قديمة قيد الانتظار تصبح باطلة فورًا (تبديل الدرس أو تعديل الرابط) */
		var r = sel ? find(sel) : null; if (!r || !HINTS[r.it.type]) return;
		var u = String(r.it.url || '').trim();
		if (!u) { paintSrc(null); return; }
		if (srcCache[u]) { paintSrc(srcCache[u]); autoTitle(r.it, srcCache[u].name); applyKind(r.it, detectKind(u, srcCache[u].name, srcCache[u].kind)); return; } /* الناجح فقط يُخزَّن، فلا تبقى نتيجة خاطئة قديمة */
		paintSrc({ wait: true, msg: 'جارٍ فحص الرابط...' });
		srcTimer = setTimeout(function () {
			$.post(cfg.ajax, { action: 'rw_builder_check_src', nonce: cfg.nonce, course: cfg.course.id, url: u, fresh: delay === 'fresh' ? 1 : 0 })
				.done(function (res) {
					if (my !== srcSeq) return;
					var cr = sel ? find(sel) : null;
					if (!cr || String(cr.it.url || '').trim() !== u) return;
					var d = (res && res.success && res.data) ? res.data : { ok: false, msg: 'تعذّر فحص الرابط.' };
					if (d.ok) srcCache[u] = d;
					paintSrc(d);
					if (d.ok && d.name) autoTitle(cr.it, d.name);
					if (d.ok) applyKind(cr.it, detectKind(u, d.name, d.kind));
				})
				.fail(function () { if (my === srcSeq) paintSrc({ ok: false, msg: 'تعذّر فحص الرابط الآن.' }); });
		}, typeof delay === 'number' ? delay : 350);
	}
	/* عند مغادرة الحقل أعد الفحص من جديد (قد يكون المستخدم عدّل مشاركة الملف في Drive) */
	app.on('focusout', '#rwb-main [data-f="url"]', function () { delete srcCache[String(this.value || '').trim()]; checkSrc(0); });
	app.on('input', '#rwb-main [data-f="url"]', function (e) {
		if (e.originalEvent && e.originalEvent.inputType === 'insertFromPaste') { var rr = sel ? find(sel) : null; if (rr) { rr.it.url = this.value; applyKind(rr.it, detectKind(this.value)); } }
		checkSrc(e.originalEvent && e.originalEvent.inputType === 'insertFromPaste' ? 0 : 350);
	});


	function fmt(ta, kind) {
		if (!ta) return;
		var s = ta.selectionStart, e = ta.selectionEnd, v = ta.value, t = v.slice(s, e), rep;
		if (kind === 'b') rep = '<strong>' + (t || 'نص') + '</strong>';
		else if (kind === 'i') rep = '<em>' + (t || 'نص') + '</em>';
		else if (kind === 'h') rep = '<h3>' + (t || 'عنوان') + '</h3>';
		else if (kind === 'ul') rep = '<ul>\n' + (t || 'عنصر').split('\n').map(function (l) { return '<li>' + l + '</li>'; }).join('\n') + '\n</ul>';
		else if (kind === 'a') { var u = prompt('الرابط:', 'https://'); if (!u) return; rep = '<a href="' + u + '">' + (t || 'الرابط') + '</a>'; }
		ta.value = v.slice(0, s) + rep + v.slice(e);
		ta.focus(); ta.selectionStart = s; ta.selectionEnd = s + rep.length;
		$(ta).trigger('input');
	}

	/* ---------- الأحداث ---------- */
	app.on('click', '.rwb-navi[data-view],.rwb-tab', function (e) { e.preventDefault(); go($(this).attr('data-view')); });

	/* حقول المساق (نظرة عامة + إعدادات) */
	app.on('input change', '#rwb-view [data-c]', function () {
		var $t = $(this), f = $t.attr('data-c'), v = $t.val();
		if (f === 'date') { C.dateDirty = true; }
		C[f] = v;
		if (f === 'title') { $('#rwb-h1').text(courseTitle()); $('#rwb-cnt').text(v.length + ' حرفًا'); }
		if (f === 'vis') {
			if (v === 'private') { C.status = 'publish'; }
			$('#rwb-pub').html(pubBox());
		}
		setDirty('c');
	});

	app.on('change', '#rwb-view [data-term]', function () {
		var tax = $(this).attr('data-term'), id = +$(this).val(), a = C.terms[tax] || [];
		a = a.filter(function (x) { return x !== id; });
		if (this.checked) a.push(id);
		C.terms[tax] = a; setDirty('c');
	});
	app.on('input', '.rwb-tsearch', function () {
		var q = $(this).val().trim().toLowerCase(), box = $(this).closest('.rwb-tbox');
		var terms = box.find('.rwb-term').get().reverse();
		$(terms).each(function () {
			var self = !q || ($(this).attr('data-n') || '').indexOf(q) > -1;
			var kid = $(this).children('ul').children(':visible').length > 0;
			$(this).toggle(self || kid);
		});
	});

	app.on('input change', '#rwb-cur [data-sf]', function () {
		var k = +$(this).closest('.rwb-o-sec').attr('data-sk'), v = $(this).val();
		state.forEach(function (s) { if (s._k === k) s.title = v; });
		setDirty('l');
	});
	app.on('change', '#rwb-view [data-exunit]', function () { examTarget = $(this).val(); });
	app.on('keydown', '.rwb-ex', function (e) {
		if ((e.which === 13 || e.which === 32) && e.target === this) { e.preventDefault(); openItem(+$(this).attr('data-k')); }
	});
	app.on('input change', '#rwb-cur [data-sdesc]', function () {
		var k = +$(this).closest('.rwb-o-sec').attr('data-sk'), v = $(this).val();
		state.forEach(function (s) { if (s._k === k) s.desc = v; });
		setDirty('l');
	});

	app.on('input change', '#rwb-main [data-f],#rwb-main [data-qf],#rwb-main [data-qo]', function () {
		var r = sel ? find(sel) : null; if (!r) return;
		var it = r.it, $t = $(this);
		if ($t.is('[data-f]')) {
			var f = $t.attr('data-f'), v = $t.is(':checkbox') ? $t.prop('checked') : $t.val();
			if (f === 'pass' || f === 'time' || f === 'tries') v = parseInt(ad(v), 10) || 0;
			it[f] = v;
			if (f === 'type') { manualType[it._k] = true; if (v === 'quiz' && !it.qs.length) it.qs = [blankQ()]; setDirty('l'); editor(); return; }
			if (f === 'title') { $('#rwb-cur .rwb-o-it[data-k="' + it._k + '"] .rwb-o-t').text(v || 'درس بلا عنوان'); $('.rwb-form__h b').text(v || 'درس بلا عنوان'); }
		} else {
			var q = it.qs[+$t.closest('.rwb-q').attr('data-q')];
			if ($t.is('[data-qf]')) q[$t.attr('data-qf')] = $t.val(); else q.opts[+$t.attr('data-o')] = $t.val();
		}
		setDirty('l');
	});

	/* اختيار درس بلوحة المفاتيح */
	app.on('keydown', '.rwb-o-it', function (e) {
		if ((e.which === 13 || e.which === 32) && e.target === this) { e.preventDefault(); openItem(+$(this).attr('data-k')); }
	});
	$(document).on('keydown', function (e) { if (e.which === 27 && !$('#rwb-modal').prop('hidden')) { e.preventDefault(); closeModal(); } });

	function addTerm(tax, parent) {
		var pt = parent ? cfg.taxes[tax].terms.filter(function (x) { return x.id === parent; })[0] : null;
		var name = prompt(pt ? 'اسم المستوى الفرعي الجديد داخل «' + pt.name + '»:' : 'اسم ' + cfg.taxes[tax].label + ' الجديد:'); if (!name || !name.trim()) return;
		$.post(cfg.ajax, { action: 'rw_builder_add_term', nonce: cfg.nonce, course: cfg.course.id, tax: tax, name: name.trim(), parent: parent || 0 })
			.done(function (res) {
				if (!res || !res.success) { toast((res && res.data && res.data.msg) || 'تعذّرت الإضافة', true); return; }
				var t = res.data;
				if (!cfg.taxes[tax].terms.some(function (x) { return x.id === t.id; })) cfg.taxes[tax].terms.unshift(t); /* يوضع أولًا ليظهر أعلى القائمة فور إضافته */
				C.terms[tax] = (C.terms[tax] || []).filter(function (x) { return x !== t.id; }).concat([t.id]);
				var $box = $('.rwb-tbox[data-tax="' + tax + '"]'), $new = $(termBox(tax));
					$box.replaceWith($new);
					/* إظهار العنصر الجديد: تمرير القائمة إليه وتمييزه لحظيًا */
					var $it = $new.find('input[data-term][value="' + t.id + '"]').closest('.rwb-term').addClass('rwb-term--new');
					var body = $new.find('.rwb-tbox__b')[0];
					if ($it.length && body) { body.scrollTop = Math.max(0, $it[0].offsetTop - body.offsetTop - 8); }
					setTimeout(function () { $it.removeClass('rwb-term--new'); }, 2500);
				setDirty('c');
			})
			.fail(function (x) { toast(errMsg(x, 'تعذّرت الإضافة'), true); });
	}

	app.on('click', '[data-act]', function (e) {
		var a = $(this).attr('data-act'), $t = $(this);
		if (a === 'mini') { app.toggleClass('is-mini'); return; }
		if (a === 'goto') { e.preventDefault(); go('curriculum'); openItem(+$t.attr('data-k')); return; }
		if (a === 'start') { go('curriculum'); return; }
		if (a === 'exam-open') {
			if ($(e.target).closest('.rwb-ia').length && !$t.hasClass('rwb-ib')) return;
			e.preventDefault(); e.stopPropagation(); openItem(+$t.closest('.rwb-ex').attr('data-k')); return;
		}
		if (a === 'exam-del') {
			e.preventDefault(); e.stopPropagation();
			var xk = +$t.closest('.rwb-ex').attr('data-k');
			if (!confirm('حذف هذا الاختبار عند الحفظ؟')) return;
			state.forEach(function (s) { s.items = s.items.filter(function (x) { return x._k !== xk; }); });
			if (sel === xk) sel = null;
			setDirty('l'); exams(); return;
		}
		if (a === 'exam-add') {
			e.preventDefault(); e.stopPropagation();
			var xs = null, xi = -1, tv = String(examTarget), xn = blankItem('quiz');
			if (tv.indexOf('les:') === 0) {
				var lr0 = find(+tv.slice(4));
				if (lr0) { xs = state[lr0.s]; xi = lr0.i + 1; }
			} else if (tv.indexOf('sec:') === 0) {
				state.forEach(function (s) { if (s._k === +tv.slice(4)) xs = s; });
			} else { /* نهاية المساق: وحدة «الاختبار النهائي» في آخر المنهج */
				var lastS = state[state.length - 1];
				if (lastS && lastS.title === 'الاختبار النهائي') { xs = lastS; }
				else { xs = { _k: ++uid, title: 'الاختبار النهائي', desc: '', items: [] }; if (state.length === 1 && !state[0].title && !state[0].items.length) { state = [xs]; } else { state.push(xs); } }
			}
			if (!xs) { xs = state[state.length - 1]; }
			if (xi < 0) { xi = xs.items.length; }
			xs.items.splice(xi, 0, xn); xs.collapsed = false;
			preDirty = dirty.l; setDirty('l'); exams(); openItem(xn._k, true); return;
		}
		if (a === 'exam-q') {
			e.preventDefault(); e.stopPropagation();
			var qk = +$t.closest('.rwb-ex').attr('data-k'), qr = find(qk); if (!qr) return;
			openItem(qk); /* اللقطة تُؤخذ قبل إضافة السؤال فيعيده «إلغاء» كما كان */
			qr.it.qs = qr.it.qs || []; qr.it.qs.push(blankQ()); setDirty('l'); editor();
			setTimeout(function () { var qe = $('#rwb-main .rwb-q').last(); if (qe.length) { qe[0].scrollIntoView({ block: 'center' }); qe.find('[data-qf="q"]').focus(); } }, 60);
			return;
		}

		if (a === 'pick-thumb') {
			e.preventDefault();
			var fr = wp.media({ title: 'الصورة البارزة', multiple: false, library: { type: 'image' } });
			fr.on('select', function () {
				var at = fr.state().get('selection').first().toJSON();
				C.thumb = { id: at.id, url: (at.sizes && at.sizes.medium) ? at.sizes.medium.url : at.url };
				$('#rwb-thumb').html(thumbBox()); setDirty('c');
			});
			fr.open(); return;
		}
		if (a === 'del-thumb') { e.preventDefault(); C.thumb = { id: 0, url: '' }; $('#rwb-thumb').html(thumbBox()); setDirty('c'); return; }
		if (a === 'add-term') { e.preventDefault(); addTerm($t.attr('data-tax'), +$t.attr('data-parent') || 0); return; }
		if (a === 'close-modal') { e.preventDefault(); closeModal(); return; }
		if (a === 'pick-item') {
			if ($(e.target).closest('.rwb-ia,.rwb-handle').length) return;
			openItem(+$t.attr('data-k')); return;
		}
		if (a === 'edit-item') { e.preventDefault(); e.stopPropagation(); openItem(+$t.closest('.rwb-o-it').attr('data-k')); return; }
		if (a === 'toggle-prev') {
			e.preventDefault(); e.stopPropagation();
			var pk = +$t.closest('.rwb-o-it').attr('data-k'), pr = find(pk);
			if (pr) { pr.it.preview = !pr.it.preview; setDirty('l'); $t.closest('.rwb-o-it').replaceWith(rowHtml(pr.it)); $('#rwb-cur .rwb-o-items').sortable('refresh'); }
			return;
		}
		if (a === 'toggle-sec' || a === 'toggle-all' || a === 'add-desc') {
			e.preventDefault(); e.stopPropagation();
			var sk0 = +$t.closest('.rwb-o-sec').attr('data-sk');
			if (a === 'toggle-all') { var open0 = state.some(function (s) { return !s.collapsed; }); state.forEach(function (s) { s.collapsed = open0; }); }
			else state.forEach(function (s) { if (s._k === sk0) { if (a === 'toggle-sec') s.collapsed = !s.collapsed; else s.showDesc = true; } });
			curriculum();
			if (a === 'add-desc') $('.rwb-o-sec[data-sk="' + sk0 + '"] [data-sdesc]').focus();
			return;
		}
		if (a === 'toggle-desc') {
			var dr = sel ? find(sel) : null; if (!dr) return;
			dr.it.showdesc = $t.prop('checked'); setDirty('l'); editor(); return;
		}
		if (a === 'lmat-off') {
			e.preventDefault(); var lr = sel ? find(sel) : null; if (!lr) return;
			var lu = $t.attr('data-u'); lr.it.mats = (lr.it.mats || []).filter(function (v) { return v !== lu; }); setDirty('l'); lmatsRepaint(); return;
		}
		if (a === 'lmat-url') {
			e.preventDefault();
			var uu = (prompt('رابط الملف (PDF أو غيره):', 'https://') || '').trim();
			if (!uu || uu === 'https://') return;
			if (!/^https?:\/\//i.test(uu)) { toast('الرابط غير صالح.', true); return; }
			lmatAdd(uu, ''); return;
		}
		if (a === 'lmat-up') {
			e.preventDefault();
			var lf = wp.media({ title: 'اختر ملف PDF', multiple: false, library: { type: 'application/pdf' } });
			lf.on('select', function () {
				var lj = lf.state().get('selection').first().toJSON();
				if (!/\.pdf(\?|$)/i.test(lj.url)) { toast('ملفات PDF فقط.', true); return; }
				lmatAdd(lj.url, lj.title || lj.filename || '');
			});
			lf.open(); return;
		}
		if (a === 'm-tab') { e.preventDefault(); mTab = $t.attr('data-t'); editor(); return; }
		if (a === 'm-cancel') { e.preventDefault(); cancelItem(); return; }
		if (a === 'm-trash') { e.preventDefault(); trashItem(); return; }
		if (a === 'm-draft' || a === 'm-update') {
			e.preventDefault(); pullL();
			var mr = sel ? find(sel) : null; if (!mr) return;
			if (a === 'm-draft' && !String(mr.it.title || '').trim()) { toast('اكتب عنوان الدرس أولًا.', true); $('#rwb-title').focus(); return; }
			mr.it.status = a === 'm-draft' ? 'draft' : 'publish'; setDirty('l'); save(); return;
		}
		if (a === 'set-tab') { e.preventDefault(); setTab = $t.attr('data-t'); settingsForm(); return; }
		if (a === 'sched') { e.preventDefault(); C._sched = !C._sched && !(o_('sale_from') || o_('sale_to')); if (!C._sched) { C.opts.sale_from = ''; C.opts.sale_to = ''; setDirty('c'); } repaintSet(); return; }
		if (a === 'imp-open') { e.preventDefault(); imp.open = !imp.open; if (imp.open) { imp.sel = {}; impLoad(); } repaintSet(); return; }
		if (a === 'imp-close') { e.preventDefault(); imp.open = false; repaintSet(); return; }
		if (a === 'imp-do') {
			e.preventDefault();
			var added = 0, full = 0;
			(imp.data || []).forEach(function (c, ci) { c.mats.forEach(function (x, mi) {
				if (!imp.sel[ci + '|' + mi] || impHave(x.u)) return;
				if (C.opts.materials.length >= 50) { full++; return; }
				C.opts.materials.push({ t: x.t, u: x.u, m: x.m }); added++;
			}); });
			if (!added && !full) { toast('حدّد ملفًا واحدًا على الأقل.', true); return; }
			imp.sel = {}; if (added) setDirty('c');
			toast(added ? ('تمت إضافة ' + added + ' ملف. اضغط «حفظ» لتثبيتها.' + (full ? ' ولم يُضف ' + full + ' لبلوغ الحد (50).' : '')) : 'بلغ المساق الحد الأقصى (50 ملفًا).', !added);
			repaintSet(); return;
		}
		if (a === 'add-mat') { e.preventDefault(); if (C.opts.materials.length < 50) C.opts.materials.push({ t: '', u: '', m: 'upload' }); setDirty('c'); repaintSet(); return; }
		if (a === 'pick-mat') {
			e.preventDefault();
			var mi = +$t.closest('.rwb-mat').attr('data-i'), mf = wp.media({ title: 'اختر ملف PDF', multiple: false, library: { type: 'application/pdf' } });
			mf.on('select', function () {
				var j = mf.state().get('selection').first().toJSON();
				if (!/\.pdf(\?|$)/i.test(j.url)) { toast('ملفات PDF فقط.', true); return; }
				var it = C.opts.materials[mi]; matRelink(it.u, j.url); it.u = j.url; if (!it.t) it.t = j.title || j.filename || '';
				setDirty('c'); repaintSet();
			});
			mf.open(); return;
		}
		if (a === 'del-mat') { e.preventDefault(); matRelink((C.opts.materials[+$t.closest('.rwb-mat').attr('data-i')] || {}).u, ''); C.opts.materials.splice(+$t.closest('.rwb-mat').attr('data-i'), 1); setDirty('c'); repaintSet(); return; }
		var secK = +$t.closest('.rwb-o-sec').attr('data-sk'), sec = null;
		state.forEach(function (s) { if (s._k === secK) sec = s; });
		var r = sel ? find(sel) : null, q = r ? r.it.qs[+$t.closest('.rwb-q').attr('data-q')] : null;

		if (a === 'ans') { if (q) { q.ans = +$t.attr('data-o'); setDirty('l'); $t.closest('.rwb-q').find('.rwb-opt').removeClass('is-ans').eq(q.ans).addClass('is-ans'); } return; }
		e.preventDefault(); e.stopPropagation();

		if (a === 'add-sec') { state.push({ _k: ++uid, title: '', desc: '', items: [] }); setDirty('l'); curriculum(); return; }
		if (a === 'del-sec') {
			if (!confirm('حذف الوحدة وكل دروسها عند الحفظ؟')) return;
			state = state.filter(function (s) { return s._k !== secK; });
			if (!state.length) state.push({ _k: ++uid, title: '', desc: '', items: [] });
			if (sel && !find(sel)) sel = null;
			setDirty('l'); curriculum(); return;
		}
		if (a === 'add-item') {
			if (!sec) return;
			var n = blankItem($t.attr('data-t')); sec.items.push(n); sec.collapsed = false;
			preDirty = dirty.l; setDirty('l'); curriculum(); openItem(n._k, true); return;
		}
		if (a === 'del-item') {
			var k = +$t.closest('.rwb-o-it').attr('data-k');
			if (!confirm('حذف هذا الدرس عند الحفظ؟')) return;
			state.forEach(function (s) { s.items = s.items.filter(function (x) { return x._k !== k; }); });
			if (sel === k) sel = null;
			setDirty('l'); curriculum(); return;
		}
		if (a === 'fmt') { fmt(document.getElementById('rwb-desc'), $t.attr('data-fmt')); return; }
		if (!r) return;
		if (a === 'add-q') r.it.qs.push(blankQ());
		else if (a === 'del-q') { r.it.qs.splice(+$t.closest('.rwb-q').attr('data-q'), 1); }
		else if (a === 'add-o') { if (q) q.opts.push(''); }
		else if (a === 'del-o') {
			if (!q) return;
			var oi = +$t.attr('data-o'); if (q.opts.length <= 2) return;
			q.opts.splice(oi, 1);
			if (oi < q.ans) q.ans--; else if (oi === q.ans) q.ans = 0;
		}
		else if (a === 'pick-media') {
			var lib = (snapNew && !r.it.url) ? '' : LIB[r.it.type], frame = wp.media({ title: 'اختر ملفًا', multiple: false, library: lib ? { type: lib } : {} });
			frame.on('select', function () {
				var at = frame.state().get('selection').first().toJSON();
				r.it.url = at.url; setDirty('l');
				autoTitle(r.it, at.filename || at.title || (at.url || '').split('?')[0].split('/').pop());
				applyKind(r.it, ({ image: 'image', audio: 'audio', video: 'video', application: 'file', text: 'file' })[at.type] || detectKind(at.url, at.filename));
				editor();
			});
			frame.open(); return;
		}
		setDirty('l'); editor();
	});


	/* اختيار المساق في نافذة «إضافة درس»: اكتب أول حروف الاسم لتصفية القائمة، ثم اختر بالنقر أو الأسهم + Enter.
	   عند اختيار مساق آخر تُفتح إدارة التعليم لذلك المساق ونافذة درس جديد (مع تنبيه إن وُجدت تغييرات غير محفوظة). */
	var cbMatches = [], cbAct = -1;
	function cbNorm(t) { return String(t == null ? '' : t).toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/\s+/g, ' ').trim(); }
	function cbCurTitle() { var c = (cfg.courses || []).filter(function (x) { return x.id === cfg.course.id; })[0]; return c ? c.title : courseTitle(); }
	function cbRank(title, q) {
		var t = cbNorm(title); if (!q) return 3;
		if (t.indexOf(q) === 0) return 0;
		if ((' ' + t).indexOf(' ' + q) > -1) return 1;
		return t.indexOf(q) > -1 ? 2 : -1;
	}
	function cbClose(restore) {
		$('#rwb-cb-list').prop('hidden', true); $('#rwb-lcourse').attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
		if (restore) $('#rwb-lcourse').val(cbCurTitle());
		cbAct = -1;
	}
	function cbPaint() {
		var $l = $('#rwb-cb-list'), h = '';
		cbMatches.forEach(function (c, i) {
			h += '<li role="option" id="rwb-cb-o' + i + '" data-id="' + c.id + '" class="rwb-cb__o' + (i === cbAct ? ' is-act' : '') + (c.id === cfg.course.id ? ' is-cur' : '') + '" aria-selected="' + (i === cbAct) + '">' + esc(c.title) + '</li>';
		});
		if (!cbMatches.length) h = '<li class="rwb-cb__none" role="presentation">لا يوجد مساق بهذا الاسم</li>';
		$l.html(h).prop('hidden', false);
		$('#rwb-lcourse').attr('aria-expanded', 'true');
		if (cbAct > -1) { $('#rwb-lcourse').attr('aria-activedescendant', 'rwb-cb-o' + cbAct); var el = document.getElementById('rwb-cb-o' + cbAct); if (el && el.scrollIntoView) el.scrollIntoView({ block: 'nearest' }); }
	}
	function cbOpen(query) {
		var q = cbNorm(query), list = [];
		(cfg.courses || []).forEach(function (c) { var r = cbRank(c.title, q); if (r > -1) list.push({ c: c, r: r }); });
		if (q) list.sort(function (x, y) { return x.r - y.r; }); /* الأقرب أولًا: يبدأ بالحروف، ثم كلمة تبدأ بها، ثم يحتويها */
		cbMatches = list.map(function (x) { return x.c; });
		cbAct = q ? (cbMatches.length ? 0 : -1) : cbMatches.map(function (c) { return c.id; }).indexOf(cfg.course.id);
		cbPaint();
	}
	var switching = false;
	function cbChoose(id) {
		var c = (cfg.courses || []).filter(function (x) { return x.id === id; })[0]; if (!c) { cbClose(true); return; }
		if (c.id === cfg.course.id) { cbClose(true); return; }
		if ((snapDirty || dirty.c) && !confirm('لديك تغييرات غير محفوظة في هذا المساق وستضيع عند الانتقال. متابعة؟')) { cbClose(true); return; }
		/* نبدّل المساق داخل النافذة بلا إعادة تحميل: نجلب منهجه ثم نعيد بناء الواجهة ونُبقي الدرس الجديد مفتوحًا */
		if (switching) return;
		switching = true;
		var $in = $('#rwb-lcourse'); $in.val(c.title).prop('disabled', true); cbClose(false);
		pullL(); /* نحتفظ بما كتبه في الدرس الجديد */
		var draft = null, rr = sel ? find(sel) : null;
		if (rr) { draft = $.extend(true, {}, rr.it); }
		$.post(cfg.ajax, { action: 'rw_builder_switch', nonce: cfg.nonce, course: c.id }).done(function (res) {
			if (!res || !res.success) { toast((res && res.data && res.data.msg) || 'تعذّر تحميل المساق.', true); return; }
			cfg.course = res.data.course; cfg.data = res.data.data; cfg.rev = res.data.rev || '';
			C = $.extend(true, { terms: { rw_group: [], rw_bag: [], rw_tag: [] }, thumb: { id: 0, url: '' } }, cfg.course || {}); C.dateDirty = false;
			rev = cfg.rev; dirty.c = dirty.l = false; preDirty = false; snap = null; sel = null; lastRow = null; imp = { open: false, loading: false, data: null, sel: {} };
			state = prep(cfg.data);
			try {
				var nq = new URLSearchParams(window.location.search); nq.delete('new_lesson'); nq.set('course', cfg.course.id);
				window.history.replaceState(null, '', window.location.pathname + '?' + nq.toString());
			} catch (e) { /* لا شيء */ }
			teardownEditor(); closeModal(true);
			view = 'curriculum'; shell(); renderView();
			var nsec = state[state.length - 1], nit = draft || blankItem('audio');
			nit._k = ++uid; nit.id = 0; nit.mats = nit.mats || []; nit.qs = nit.qs || [];
			nsec.items.push(nit); nsec.collapsed = false;
			preDirty = dirty.l; setDirty('l'); curriculum(); openItem(nit._k, true);
		}).fail(function (x) { toast(errMsg(x, 'تعذّر الاتصال بالخادم، لم يتغيّر المساق.'), true); })
		.always(function () { switching = false; $('#rwb-lcourse').prop('disabled', false); if (!$('#rwb-modal').prop('hidden')) { $('#rwb-lcourse').val(cbCurTitle()); } });
	}
	app.on('focus click', '#rwb-lcourse', function () { if ($('#rwb-cb-list').prop('hidden')) { this.select(); cbOpen(''); } });
	app.on('input', '#rwb-lcourse', function () { cbOpen(this.value); });
	app.on('keydown', '#rwb-lcourse', function (e) {
		var open = !$('#rwb-cb-list').prop('hidden'), k = e.which;
		if (k === 40 || k === 38) {
			e.preventDefault();
			if (!open) { cbOpen(''); return; }
			if (!cbMatches.length) return;
			cbAct = k === 40 ? (cbAct + 1) % cbMatches.length : (cbAct <= 0 ? cbMatches.length - 1 : cbAct - 1);
			cbPaint();
		} else if (k === 13) {
			e.preventDefault();
			if (open && cbMatches[cbAct]) cbChoose(cbMatches[cbAct].id);
		} else if (k === 27) {
			if (open) { e.preventDefault(); e.stopPropagation(); cbClose(true); } /* Esc يغلق القائمة فقط، لا النافذة */
		} else if (k === 9) { cbClose(true); }
	});
	app.on('mousedown', '#rwb-cb-list .rwb-cb__o', function (e) { e.preventDefault(); cbChoose(+$(this).attr('data-id')); });
	app.on('mousedown', '#rwb-cb-list', function (e) { e.preventDefault(); }); /* لا يفقد الحقل التركيز عند التمرير داخل القائمة */
	app.on('focusout', '#rwb-lcourse', function () { setTimeout(function () { if (document.activeElement !== document.getElementById('rwb-lcourse')) cbClose(true); }, 120); });

	app.on('keydown', 'input', function (e) { if (e.which === 13 && this.type !== 'search') e.preventDefault(); });

	/* ---------- الحفظ ---------- */
	function toast(msg, bad) {
		var t = $('#rwb-toast'); t.text(msg).toggleClass('is-bad', !!bad).addClass('is-on');
		clearTimeout(toast.t); toast.t = setTimeout(function () { t.removeClass('is-on'); }, bad ? 5200 : 2600);
	}
	function errMsg(xhr, def) { return (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.msg) || def; }
	function lock(on) {
		app.toggleClass('is-saving', on);
		var el = document.getElementById('rwb-view'); if (el) el.inert = on;
		if (on && document.activeElement && document.activeElement !== document.body && el && el.contains(document.activeElement)) document.activeElement.blur();
		$('#rwb-save').prop('disabled', on).text(on ? 'جارٍ الحفظ…' : saveBtnLabel()).toggleClass('is-clean', !on && !isDirty());
	}
	function applyCourse(c) {
		var keep = { content: C.content };
		C = $.extend(true, {}, c, { dateDirty: false });
		C.content = c.content != null ? c.content : keep.content;
		cfg.course = $.extend(cfg.course, { label: c.label, view: c.view, status: c.status });
	}
	function saveCourse() {
		var d = $.Deferred();
		if (!dirty.c) return d.resolve().promise();
		var payload = {
			title: C.title, content: C.content, excerpt: C.excerpt, slug: C.slug, status: C.status, visibility: C.vis, password: C.password,
			date: C.dateDirty ? C.date : '', thumb: C.thumb ? C.thumb.id : 0, terms: C.terms, level: C.level, mode: C.mode || '', price: C.price, opts: C.opts, author: C.author
		};
		$.post(cfg.ajax, { action: 'rw_builder_save_course', nonce: cfg.nonce, course: cfg.course.id, data: JSON.stringify(payload) })
			.done(function (res) {
				if (!res || !res.success) { d.reject((res && res.data && res.data.msg) || 'تعذّر حفظ بيانات المساق'); return; }
				applyCourse(res.data.course); dirty.c = false; d.resolve();
			})
			.fail(function (x) { d.reject(errMsg(x, 'تعذّر الاتصال بالخادم، لم يُحفظ شيء.')); });
		return d.promise();
	}
	function saveLessons() {
		var d = $.Deferred();
		if (!dirty.l) return d.resolve({}).promise();
		var pos = sel ? flat().findIndex(function (x) { return x._k === sel; }) : -1;
		var blanks = flat().filter(function (x) { return !String(x.title || '').trim(); }).length;
		$.post(cfg.ajax, { action: 'rw_builder_save', nonce: cfg.nonce, course: cfg.course.id, rev: rev, data: JSON.stringify(state) })
			.done(function (res) {
				if (!res || !res.success) { d.reject((res && res.data && res.data.msg) || 'تعذّر حفظ المنهج'); return; }
				state = prep(res.data.data); rev = res.data.rev || rev;
				var f = flat(); sel = pos >= 0 && f[pos] ? f[pos]._k : (f[0] ? f[0]._k : null);
				dirty.l = false; d.resolve({ warn: res.data.warn || '', blanks: blanks });
			})
			.fail(function (x) { d.reject(errMsg(x, 'تعذّر الاتصال بالخادم، لم يُحفظ شيء.')); });
		return d.promise();
	}
	function save() {
		if (saving) return;
		pullL(); closeModal(true);
		pullDesc();
		if (dirty.c && !String(C.title || '').trim()) {
			go('overview'); toast('عنوان المساق مطلوب.', true); $('#rwb-ct').focus(); return;
		}
		if (!isDirty()) { toast('لا توجد تغييرات للحفظ'); return; }
		saving = true; lock(true);
		saveCourse().then(saveLessons).then(function (r) {
			setDirty(false);
			var msg = 'تم الحفظ';
			if (r && r.blanks) msg += ' — ' + r.blanks + ' درس بلا عنوان حُفظ كمسودة ولا يراه الطلاب';
			if (r && r.warn) { toast(msg + '. تنبيه: ' + r.warn, true); } else { toast(msg); }
		}, function (m) { toast(m, true); }).always(function () {
			saving = false; teardownEditor(); lock(false); renderView(); setDirty();
			$('#rwb-chip').text(cfg.course.label || '');
		});
	}
	app.on('click', '#rwb-save', save);
	$(document).on('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); save(); } });
	$(window).on('beforeunload', function () { if (isDirty()) return 'لديك تغييرات غير محفوظة.'; });

	shell(); renderView();

	/* الوصول من «+ جديد ← درس» في الشريط العلوي: افتح نافذة «إضافة درس» فورًا في آخر وحدة */
	if (cfg.newLesson) {
		try {
			var nq = new URLSearchParams(window.location.search); nq.delete('new_lesson'); nq.set('course', cfg.course.id);
			window.history.replaceState(null, '', window.location.pathname + '?' + nq.toString()); /* التحديث لا يعيد فتح النافذة */
		} catch (e) { /* لا شيء */ }
		go('curriculum');
		var nsec = state[state.length - 1], nit = blankItem('audio');
		nsec.items.push(nit); nsec.collapsed = false;
		preDirty = dirty.l; setDirty('l'); curriculum(); openItem(nit._k, true);
	}
});

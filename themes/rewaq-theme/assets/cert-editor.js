/* محرّر شهادة الإتمام (مشترك بين الإعدادات العامة ومنشئ المساق).
 * صورة الشهادة فارغة، وفوقها «طبقات نصوص»: لكل طبقة نص (يقبل متغيّرات) وموضع وحجم ولون.
 * المتغيّرات: {student} اسم الطالب، {course} اسم المساق، {date} تاريخ الإصدار، {instructor} المدرّب.
 * RWCertEditor.mount(el, {id, url, layers}, onChange)  |  RWCertEditor.html(url, layers, sample) للمعاينة الثابتة */
(function ($) {
	var TOKENS = [['{student}', 'اسم الطالب'], ['{course}', 'اسم المساق'], ['{date}', 'التاريخ'], ['{instructor}', 'المدرّب']];
	var DEF = { t: '', x: 50, y: 55, size: 5, color: '#1f2937', align: 'center' };
	var TX = { center: '-50%', right: '-100%', left: '0' }; /* انسحاب النص بحسب نقطة الارتكاز */

	function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
	function today() { try { return new Date().toLocaleDateString('ar'); } catch (e) { return ''; } }
	function fill(t, s) {
		s = s || {};
		var m = { student: s.student || 'اسم الطالب', course: s.course || 'اسم المساق', date: s.date || today(), instructor: s.instructor || 'اسم المدرّب' };
		return String(t || '').replace(/\{(student|course|date|instructor)\}/g, function (_, k) { return m[k]; });
	}
	function stage(url, layers, sample, cls, act) {
		var h = '<div ' + (cls ? 'class="' + cls + '" ' : '') + 'style="position:relative;container-type:inline-size;line-height:0;max-width:560px' + (cls ? ';cursor:crosshair' : '') + '"><img src="' + esc(url) + '" alt="" style="width:100%;height:auto;display:block;border:1px solid #ccd0d4">';
		(layers || []).forEach(function (l, i) {
			h += '<span data-i="' + i + '" style="position:absolute;left:' + (+l.x) + '%;top:' + (+l.y) + '%;transform:translate(' + (TX[l.align] || '-50%') + ',-50%);font-weight:700;white-space:nowrap;pointer-events:none;line-height:1.3;font-size:calc(' + (+l.size || 5) + '*1cqw);color:' + esc(l.color || '#1f2937') + '">' + esc(fill(l.t, sample)) + '</span>';
		});
		if (cls) { /* خط توجيه عمودي في منتصف الصورة (للمحرّر فقط، لا يظهر للطالب)؛ يصير أخضر حين يكون النص المحدد في المنتصف تمامًا */
			var on = layers && layers[act] && +layers[act].x === 50;
			h += '<i style="position:absolute;left:50%;top:0;bottom:0;width:0;border-left:1px ' + (on ? 'solid #00a32a' : 'dashed #d63638') + ';pointer-events:none;opacity:.8"></i>';
		}
		return h + '</div>';
	}

	function mount(el, state, onChange) {
		var $el = $(el), S = { id: +state.id || 0, url: state.url || '', layers: $.map(state.layers || [], function (l) { return $.extend({}, DEF, l); }) };
		var act = 0, sampleName = 'اسم الطالب';
		function emit() { if (onChange) onChange({ id: S.id, url: S.url, layers: S.layers }); }
		function paint() {
			var $s = $el.find('.rwce-stage'); if (!$s.length) return;
			$s.html(stage(S.url, S.layers, { student: sampleName }, 'rwce-prev', act));
		}
		function render() {
			var h = '<div class="rwce">';
			h += '<p style="margin:0 0 10px"><button type="button" class="button rwb-btn rwb-btn--sm" data-ce="pick">' + (S.url ? 'استبدال صورة الشهادة' : 'اختر صورة الشهادة') + '</button> ' +
				(S.url ? '<button type="button" class="button rwb-btn rwb-btn--sm rwb-btn--danger" data-ce="del">إزالة</button>' : '') + '</p>' +
				'<p style="margin:0 0 10px;color:#646970;font-size:12px">صورة PNG أو JPG <b>فارغة من النصوص</b>؛ تُكتب النصوص فوقها من الأسفل.</p>';
			if (S.url) {
				h += '<div class="rwce-stage" tabindex="0" style="margin-bottom:6px;outline-offset:3px;max-width:560px"></div><p style="margin:0 0 8px;font-size:12px">اسم تجريبي للمعاينة: <input type="text" data-ce="sample" value="' + esc(sampleName) + '" maxlength="80" style="width:230px"> <span style="color:#646970">جرّب اسمًا طويلًا (لا يُحفظ).</span></p><p style="margin:0 0 12px;color:#646970;font-size:12px">اختر نصًّا من القائمة ثم انقر على الصورة لوضعه (مركز النص)، وحرّكه بأسهم لوحة المفاتيح (⇧ مع السهم لخطوة أكبر). الخط المتقطّع هو منتصف الصورة، ويلتصق به النص عند اقترابه منه.</p>';
				h += '<div class="rwce-list">';
				S.layers.forEach(function (l, i) {
					h += '<div class="rwce-row" data-i="' + i + '" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;padding:8px;margin-bottom:6px;border:1px solid ' + (i === act ? '#2271b1' : '#dcdcde') + ';border-radius:8px;background:' + (i === act ? '#f0f6fc' : 'transparent') + '">' +
						'<input type="text" data-f="t" value="' + esc(l.t) + '" placeholder="النص، مثال: {student}" style="flex:1;min-width:150px" maxlength="200"> ' +
						'<label style="font-size:12px">الحجم <input type="number" data-f="size" value="' + esc(l.size) + '" min="0.5" max="20" step="0.5" style="width:64px"></label>' +
						'<input type="color" data-f="color" value="' + esc(l.color || '#1f2937') + '" title="اللون"> ' +
						'<select data-f="align" title="نقطة ارتكاز النص: يمتد النص من هذه النقطة"><option value="center"' + (l.align === 'center' || !l.align ? ' selected' : '') + '>توسيط</option><option value="right"' + (l.align === 'right' ? ' selected' : '') + '>يمين (يمتد لليسار)</option><option value="left"' + (l.align === 'left' ? ' selected' : '') + '>يسار (يمتد لليمين)</option></select> ' +
						'<button type="button" class="button rwb-btn rwb-btn--sm" data-ce="mid" title="توسيط النص أفقيًا على خط المنتصف">توسيط</button> ' +
						'<button type="button" class="button-link-delete" data-ce="rm" aria-label="حذف النص">✕</button></div>';
				});
				h += '</div><p style="margin:8px 0 4px;font-size:12px">إدراج في النص المحدد: ';
				TOKENS.forEach(function (t) { h += '<button type="button" class="button button-small rwb-btn rwb-btn--sm" data-ce="tok" data-tok="' + t[0] + '" style="margin:0 2px">' + t[1] + '</button>'; });
				h += '</p><p style="margin:8px 0 0"><button type="button" class="button rwb-btn rwb-btn--sm" data-ce="add">+ إضافة نص</button></p>';
			}
			$el.html(h + '</div>');
			if (S.url) paint();
		}
		$el.off('.rwce')
			.on('click.rwce', '[data-ce="pick"]', function (e) {
				e.preventDefault();
				var f = wp.media({ title: 'اختر صورة الشهادة', multiple: false, library: { type: 'image' } });
				f.on('select', function () {
					var j = f.state().get('selection').first().toJSON();
					S.id = j.id; S.url = (j.sizes && j.sizes.large) ? j.sizes.large.url : j.url;
					if (!S.layers.length) S.layers = [$.extend({}, DEF, { t: '{student}', x: 72, align: 'right' })];
					render(); emit();
				});
				f.open();
			})
			.on('click.rwce', '[data-ce="del"]', function (e) { e.preventDefault(); S.id = 0; S.url = ''; render(); emit(); })
			.on('click.rwce', '[data-ce="add"]', function (e) {
				e.preventDefault(); if (S.layers.length >= 12) return;
				S.layers.push($.extend({}, DEF, { t: '{course}', y: Math.min(95, 55 + S.layers.length * 12), size: 3 })); act = S.layers.length - 1; render(); emit();
			})
			.on('click.rwce', '[data-ce="mid"]', function (e) {
				e.preventDefault(); e.stopPropagation(); var i = +$(this).closest('.rwce-row').attr('data-i'); if (!S.layers[i]) return;
				act = i; S.layers[i].x = 50; paint(); emit();
			})
			.on('keydown.rwce', '.rwce-stage', function (e) {
				var l = S.layers[act], d = e.shiftKey ? 1 : 0.1, k = e.key; if (!l) return;
				if (k !== 'ArrowLeft' && k !== 'ArrowRight' && k !== 'ArrowUp' && k !== 'ArrowDown') return;
				e.preventDefault();
				if (k === 'ArrowLeft') l.x -= d; else if (k === 'ArrowRight') l.x += d; else if (k === 'ArrowUp') l.y -= d; else l.y += d;
				l.x = Math.max(0, Math.min(100, Math.round(l.x * 10) / 10)); l.y = Math.max(0, Math.min(100, Math.round(l.y * 10) / 10));
				paint(); emit();
			})
			.on('click.rwce', '[data-ce="rm"]', function (e) { e.preventDefault(); e.stopPropagation(); S.layers.splice(+$(this).closest('.rwce-row').attr('data-i'), 1); act = 0; render(); emit(); })
			.on('click.rwce', '[data-ce="tok"]', function (e) {
				e.preventDefault(); var l = S.layers[act]; if (!l) return;
				l.t = (l.t ? l.t + ' ' : '') + $(this).attr('data-tok'); render(); emit();
			})
			.on('click.rwce', '.rwce-row', function (e) {
				if ($(e.target).is('input,button,select')) { act = +$(this).attr('data-i'); $el.find('.rwce-row').css({ borderColor: '#dcdcde', background: 'transparent' }); $(this).css({ borderColor: '#2271b1', background: '#f0f6fc' }); return; }
				act = +$(this).attr('data-i'); render();
			})
			.on('input.rwce', '[data-ce="sample"]', function () { sampleName = $(this).val() || 'اسم الطالب'; paint(); })
			.on('input.rwce change.rwce', '.rwce-row [data-f]', function () {
				var i = +$(this).closest('.rwce-row').attr('data-i'), f = $(this).attr('data-f'), v = $(this).val(), l = S.layers[i]; if (!l) return;
				l[f] = f === 'size' ? (parseFloat(v) || 5) : v; paint(); emit();
			})
			.on('click.rwce', '.rwce-prev', function (e) {
				var l = S.layers[act]; if (!l) return;
				var r = this.getBoundingClientRect();
				l.x = Math.max(0, Math.min(100, Math.round((e.clientX - r.left) / r.width * 1000) / 10));
				l.y = Math.max(0, Math.min(100, Math.round((e.clientY - r.top) / r.height * 1000) / 10));
				if (Math.abs(l.x - 50) <= 1.5) l.x = 50; /* التصاق بخط المنتصف */
				paint(); emit(); $el.find('.rwce-stage').trigger('focus'); /* ليعمل التحريك بالأسهم مباشرة */
			});
		render();
	}

	window.RWCertEditor = { mount: mount, html: function (url, layers, sample) { return stage(url, layers, sample); } };
})(jQuery);

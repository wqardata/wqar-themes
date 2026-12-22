/* لوحات الكتاب والكراسة والأوراق والمرئي والصوتي في الشريط الجانبي لمحرر الكتل */
(function (wp) {
	if (!wp || !wp.plugins || !wp.element || !wp.components || !wp.data) return;
	var h = wp.element.createElement, Fragment = wp.element.Fragment;
	var C = wp.components, TextControl = C.TextControl, SelectControl = C.SelectControl, Button = C.Button;
	var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
	var MediaUpload = (wp.blockEditor && wp.blockEditor.MediaUpload) || (wp.editor && wp.editor.MediaUpload);
	var cfg = window.wqarEditor || {};
	if (!Panel || !MediaUpload) return;

	function usePostType() {
		return wp.data.useSelect(function (s) { return s('core/editor').getCurrentPostType(); }, []);
	}
	function useMeta() {
		var meta = wp.data.useSelect(function (s) { return s('core/editor').getEditedPostAttribute('meta') || {}; }, []);
		var dispatch = wp.data.useDispatch('core/editor');
		return [meta, function (patch) { dispatch.editPost({ meta: patch }); }];
	}
	function Pick(p) {
		return h(MediaUpload, {
			allowedTypes: p.types, multiple: false,
			onSelect: function (m) { p.onPick(m.url); },
			render: function (o) { return h(Button, { variant: 'secondary', size: 'small', onClick: o.open }, p.label); }
		});
	}
	var gap = { marginBottom: '12px' };
	var sub = { fontWeight: 600, margin: '8px 0 4px' };

	/* ===== الكتاب ===== */
	function BookPanel() {
		var type = usePostType(), m = useMeta(), meta = m[0], set = m[1];
		if (['wqar_book', 'wqar_booklet', 'wqar_papers', 'wqar_learn'].indexOf(type) === -1) return null;
		var paper = type === 'wqar_papers', learn = type === 'wqar_learn', titled = paper || learn;
		var noun = type === 'wqar_booklet' ? 'الكراسة' : (paper ? 'الأوراق' : (learn ? 'كراسة التعليم' : 'الكتاب'));
		var linkName = paper ? 'الورقة' : (learn ? 'النسخة (1)' : noun);
		var files = (Array.isArray(meta._wqar_files) && meta._wqar_files.length) ? meta._wqar_files : (cfg.files || []);
		var save = function (next) { set({ _wqar_files: next }); };
		var change = function (i, key, val) {
			save(files.map(function (f, j) {
				if (j !== i) return f;
				var n = Object.assign({}, f); n[key] = val; return n;
			}));
		};
		var move = function (i, d) {
			var n = files.slice(), t = i + d;
			if (t < 0 || t >= n.length) return;
			var x = n[i]; n[i] = n[t]; n[t] = x; save(n);
		};
		var rows = files.map(function (f, i) {
			return h('div', { key: i, style: { border: '1px solid #ddd', borderRadius: '6px', padding: '10px', marginBottom: '10px', background: '#fafafa' } },
				titled ? h(TextControl, { label: learn ? 'عنوان الكراسة' : 'عنوان الورقة', value: f.label || '', placeholder: learn ? 'مثال: كراسة التعليم الأولى' : 'مثال: ورقة عمل الدرس الأول', onChange: function (v) { change(i, 'label', v); } }) : null,
				learn ? h(TextControl, { label: 'وصف مختصر للكراسة', value: f.summary || '', maxLength: 200, placeholder: 'جملة أو جملتان تعرّفان بالكراسة', onChange: function (v) { change(i, 'summary', v); } }) : null,
				h(TextControl, { label: 'الفئة', value: f.age || '', placeholder: 'مثال: من 6 إلى 9 سنوات', onChange: function (v) { change(i, 'age', v); } }),
				h(TextControl, { label: learn ? 'عدد الأوراق' : 'عدد الصفحات', type: 'number', min: 0, value: f.pages ? String(f.pages) : '', onChange: function (v) { change(i, 'pages', v); } }),
				h('p', { style: sub }, paper ? 'رابط الورقة' : (learn ? 'رابط النسخة (1)' : noun)),
				h(TextControl, { label: paper ? 'رابط الورقة' : (learn ? 'رابط النسخة (1)' : 'رابط ' + noun), hideLabelFromVision: true, value: f.url || '', placeholder: paper ? 'رابط الورقة' : (learn ? 'رابط النسخة (1)' : 'رابط ملف ' + noun), onChange: function (v) { change(i, 'url', v); } }),
				h(Pick, { label: 'رفع / اختيار ' + linkName, onPick: function (u) { change(i, 'url', u); } }),
				learn ? h(TextControl, { label: 'وصف قصير للكراسة (1)', value: f.desc || '', maxLength: 160, placeholder: 'وصف قصير للكراسة (1)', onChange: function (v) { change(i, 'desc', v); } }) : null,
				learn ? h('p', { style: sub }, 'رابط النسخة (2)') : null,
				learn ? h(TextControl, { label: 'رابط النسخة (2)', hideLabelFromVision: true, value: f.url2 || '', placeholder: 'رابط النسخة (2)', onChange: function (v) { change(i, 'url2', v); } }) : null,
				learn ? h(Pick, { label: 'رفع / اختيار النسخة (2)', onPick: function (u) { change(i, 'url2', u); } }) : null,
				learn ? h(TextControl, { label: 'وصف قصير للكراسة (2)', value: f.desc2 || '', maxLength: 160, placeholder: 'وصف قصير للكراسة (2)', onChange: function (v) { change(i, 'desc2', v); } }) : null,
				h('p', { style: sub }, 'الغلاف'),
				h(TextControl, { label: 'رابط الغلاف', hideLabelFromVision: true, value: f.cover || '', placeholder: 'رابط الغلاف (صورة أو PDF)', onChange: function (v) { change(i, 'cover', v); } }),
				h(Pick, { label: 'رفع / اختيار الغلاف', onPick: function (u) { change(i, 'cover', u); } }),
				h('div', { style: { display: 'flex', gap: '6px', marginTop: '10px', alignItems: 'center' } },
					h(Button, { variant: 'tertiary', size: 'small', onClick: function () { move(i, -1); }, disabled: i === 0, 'aria-label': 'تقديم' }, '↑'),
					h(Button, { variant: 'tertiary', size: 'small', onClick: function () { move(i, 1); }, disabled: i === files.length - 1, 'aria-label': 'تأخير' }, '↓'),
					h(Button, { variant: 'link', isDestructive: true, onClick: function () { save(files.filter(function (_, j) { return j !== i; })); } }, learn ? 'حذف الكراسة' : (paper ? 'حذف الورقة' : 'حذف الإصدار'))
				)
			);
		});
		return h(Panel, { name: 'wqar-book-panel', title: paper ? 'بيانات الأوراق' : (learn ? 'بيانات كراسات التعليم' : 'بيانات ' + noun + ' والإصدارات'), initialOpen: true },
			h('div', { style: gap }, h(TextControl, { label: 'المؤلف', value: meta._wqar_author || '', onChange: function (v) { set({ _wqar_author: v }); } })),
			learn ? null : h('div', { style: gap }, h(TextControl, { label: 'عدد الصفحات', type: 'number', min: 0, value: meta._wqar_pages ? String(meta._wqar_pages) : '', onChange: function (v) { set({ _wqar_pages: parseInt(v, 10) || 0 }); } })),
			h('p', { style: { fontWeight: 600, margin: '0 0 8px' } }, learn ? 'الكراسات' : (paper ? 'الأوراق' : 'الإصدارات')),
			rows,
			h(Button, { variant: 'primary', onClick: function () { save(files.concat([{ label: '', url: '', url2: '', pages: '', desc: '', desc2: '', summary: '', cover: '', age: '' }])); } }, learn ? '+ إضافة كراسة' : (paper ? '+ إضافة ورقة' : '+ إضافة إصدار'))
		);
	}

	/* ===== المرئي والصوتي ===== */
	function MediaPanel() {
		var type = usePostType(), m = useMeta(), meta = m[0], set = m[1];
		if (type !== 'wqar_visual' && type !== 'wqar_audio') return null;
		var audio = type === 'wqar_audio';
		return h(Panel, { name: 'wqar-media-panel', title: audio ? 'محتوى الصوتي' : 'محتوى المرئي', initialOpen: true },
			h(TextControl, {
				label: audio ? 'رابط الصوت' : 'رابط الفيديو', value: meta._wqar_media_url || '',
				placeholder: audio ? 'ساوند كلاود أو ملف mp3' : 'يوتيوب أو فيميو أو ملف mp4',
				onChange: function (v) { set({ _wqar_media_url: v }); }
			}),
			h(Pick, { label: 'رفع / اختيار ملف', types: [audio ? 'audio' : 'video'], onPick: function (u) { set({ _wqar_media_url: u }); } }),
			h('div', { style: { marginTop: '12px' } }, h(TextControl, {
				label: 'رابط الغلاف', value: meta._wqar_media_cover || '', placeholder: 'اختياري',
				help: 'اتركه فارغًا: يؤخذ الغلاف تلقائيًا من رابط الفيديو إن كان من Google Drive (بعد الصورة البارزة إن وُجدت).',
				onChange: function (v) { set({ _wqar_media_cover: v }); }
			})),
			h('div', { style: { marginTop: '12px' } }, h(TextControl, {
				label: 'مدة الفيديو (اختياري)', value: meta._wqar_media_duration || '', placeholder: 'مثال: 12:30',
				help: 'اتركه فارغًا لجلب المدة تلقائيًا من Google Drive (يلزم مفتاح Drive API في إعدادات التخصيص).',
				onChange: function (v) { set({ _wqar_media_duration: v }); }
			}))
		);
	}

	/* ===== المقالة: الكاتب والمصدر ===== */
	function ArticlePanel() {
		var type = usePostType(), m = useMeta(), meta = m[0], set = m[1];
		if (type !== 'post') return null;
		return h(Panel, { name: 'wqar-article-panel', title: 'بيانات المقالة', initialOpen: true },
			h('div', { style: gap }, h(TextControl, { label: 'الكاتب', value: meta._wqar_author || '', onChange: function (v) { set({ _wqar_author: v }); } })),
			h('div', { style: gap }, h(TextControl, { label: 'المصدر', value: meta._wqar_source || '', onChange: function (v) { set({ _wqar_source: v }); } }))
		);
	}

	/* ===== تحويل النوع ===== */
	function ConvertPanel() {
		var type = usePostType();
		if (!cfg.convert || !cfg.convert.length || ['post', 'wqar_book', 'wqar_booklet', 'wqar_papers', 'wqar_learn', 'wqar_visual', 'wqar_audio'].indexOf(type) === -1) return null;
		return h(Panel, { name: 'wqar-convert-panel', title: 'نوع المحتوى', initialOpen: false },
			h('p', null, 'النوع الحالي: ', h('strong', null, cfg.current || '')),
			h('p', { className: 'description', style: { fontSize: '12px', color: '#757575' } }, 'احفظ تعديلاتك قبل التحويل. تبقى بيانات الحقول محفوظة فتعود كاملة إن رجعت للنوع الأول.'),
			cfg.convert.map(function (c, i) {
				return h('p', { key: i }, h(Button, { variant: 'secondary', href: c.url }, c.label));
			})
		);
	}

	wp.plugins.registerPlugin('wqar-panels', {
		render: function () { return h(Fragment, null, h(ArticlePanel), h(BookPanel), h(MediaPanel), h(ConvertPanel)); }
	});
})(window.wp);

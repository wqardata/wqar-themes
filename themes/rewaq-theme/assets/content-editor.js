/* لوحات «بيانات الكتاب والإصدارات» و«بيانات المقالة» في الشريط الجانبي لمحرر الكتل (تعادل الصناديق الكلاسيكية) */
(function (wp) {
	if (!wp || !wp.plugins || !wp.element || !wp.components || !wp.data) return;
	var h = wp.element.createElement;
	var C = wp.components, TextControl = C.TextControl, Button = C.Button;
	var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
	var MediaUpload = (wp.blockEditor && wp.blockEditor.MediaUpload) || (wp.editor && wp.editor.MediaUpload);
	var cfg = window.rwEditor || {};
	if (!Panel || !MediaUpload) return;

	function useData() {
		var type = wp.data.useSelect(function (s) { return s('core/editor').getCurrentPostType(); }, []);
		var meta = wp.data.useSelect(function (s) { return s('core/editor').getEditedPostAttribute('meta') || {}; }, []);
		var dispatch = wp.data.useDispatch('core/editor');
		return { type: type, meta: meta, set: function (patch) { dispatch.editPost({ meta: patch }); } };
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
		var d = useData(), meta = d.meta, set = d.set;
		var st2 = wp.element.useState, pgState = st2({}), timers = wp.element.useRef({}), autoRef = wp.element.useRef({});
		if (d.type !== 'rw_book') return null;
		var files = (Array.isArray(meta._rw_files) && meta._rw_files.length) ? meta._rw_files : [];
		var save = function (next) { set({ _rw_files: next }); };
		var change = function (i, key, val) {
			save(files.map(function (f, j) {
				if (j !== i) return f;
				var n = Object.assign({}, f); n[key] = val; return n;
			}));
		};
		/* جلب عدد الصفحات تلقائيًا من رابط الكتاب (Drive أو PDF) */
		var setNote = function (i, text, bad) { var o = Object.assign({}, pgState[0]); o[i] = { text: text, bad: !!bad }; pgState[1](o); };
		var latest = function () { var m = wp.data.select('core/editor').getEditedPostAttribute('meta') || {}; return Array.isArray(m._rw_files) ? m._rw_files : []; };
		var fetchPages = function (i, url, force) {
			if (!cfg.pages || !/^https?:\/\//i.test(url || '')) return;
			var cur = latest()[i];
			if (!force && cur && cur.pages && !autoRef.current[i]) return; /* لا نستبدل رقمًا كتبه المحرر */
			setNote(i, 'جارٍ جلب عدد الصفحات…');
			var body = new window.URLSearchParams({ action: 'rw_book_pages', nonce: cfg.pages.nonce, url: url });
			window.fetch(cfg.pages.ajax, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) { return r.json(); }).then(function (r) {
				if (!r || !r.success) { setNote(i, (r && r.data && r.data.message) || 'تعذّر جلب العدد؛ أدخله يدويًا.', true); return; }
				var all = latest(), n = r.data.pages;
				if (!all[i] || all[i].url !== url) return; /* تغيّر الرابط أثناء الجلب */
				autoRef.current[i] = true;
				var next = all.map(function (f, j) { if (j !== i) return f; var o = Object.assign({}, f); o.pages = String(n); return o; });
				var patch = { _rw_files: next };
				var cm = wp.data.select('core/editor').getEditedPostAttribute('meta') || {};
				if (i === 0 && !cm._rw_pages) patch._rw_pages = n;
				wp.data.dispatch('core/editor').editPost({ meta: patch });
				setNote(i, 'تم جلب عدد الصفحات تلقائيًا: ' + n);
			}).catch(function () { setNote(i, 'تعذّر الاتصال بالخادم؛ أدخل العدد يدويًا.', true); });
		};
		var changeUrl = function (i, v, now) {
			change(i, 'url', v);
			clearTimeout(timers.current[i]);
			timers.current[i] = setTimeout(function () { fetchPages(i, v, false); }, now ? 50 : 900);
		};
		var move = function (i, dir) {
			var n = files.slice(), t = i + dir;
			if (t < 0 || t >= n.length) return;
			var x = n[i]; n[i] = n[t]; n[t] = x; save(n);
		};
		var rows = files.map(function (f, i) {
			return h('div', { key: i, style: { border: '1px solid #ddd', borderRadius: '6px', padding: '10px', marginBottom: '10px', background: '#fafafa' } },
				h(TextControl, { label: 'الفئة', value: f.age || '', placeholder: 'مثال: من 6 إلى 9 سنوات', onChange: function (v) { change(i, 'age', v); } }),
				h(TextControl, { label: 'عدد الصفحات', type: 'number', min: 0, value: f.pages ? String(f.pages) : '', onChange: function (v) { autoRef.current[i] = false; change(i, 'pages', v); } }),
				pgState[0][i] ? h('p', { style: { fontSize: '12px', margin: '-8px 0 8px', color: pgState[0][i].bad ? '#b32d2e' : '#757575' } }, pgState[0][i].text) : null,
				cfg.pages && f.url ? h(Button, { variant: 'link', onClick: function () { fetchPages(i, f.url, true); } }, 'جلب العدد من الرابط') : null,
				h('p', { style: sub }, 'الكتاب'),
				h(TextControl, { label: 'رابط الكتاب', hideLabelFromVision: true, value: f.url || '', placeholder: 'رابط ملف الكتاب (PDF أو Google Drive)', onChange: function (v) { changeUrl(i, v, false); } }),
				h(Pick, { label: 'رفع / اختيار الكتاب', onPick: function (u) { changeUrl(i, u, true); } }),
				h('p', { style: sub }, 'الغلاف'),
				h(TextControl, { label: 'رابط الغلاف', hideLabelFromVision: true, value: f.cover || '', placeholder: 'رابط ملف الغلاف (صورة أو PDF)', onChange: function (v) { change(i, 'cover', v); } }),
				h(Pick, { label: 'رفع / اختيار الغلاف', onPick: function (u) { change(i, 'cover', u); } }),
				h('div', { style: { display: 'flex', gap: '6px', marginTop: '10px', alignItems: 'center' } },
					h(Button, { variant: 'tertiary', size: 'small', onClick: function () { move(i, -1); }, disabled: i === 0, 'aria-label': 'تقديم' }, '↑'),
					h(Button, { variant: 'tertiary', size: 'small', onClick: function () { move(i, 1); }, disabled: i === files.length - 1, 'aria-label': 'تأخير' }, '↓'),
					h(Button, { variant: 'link', isDestructive: true, onClick: function () { save(files.filter(function (_, j) { return j !== i; })); } }, 'حذف الإصدار')
				)
			);
		});
		return h(Panel, { name: 'rw-book-panel', title: 'بيانات الكتاب والإصدارات', initialOpen: true },
			h('div', { style: gap }, h(TextControl, { label: 'المؤلف', value: meta._rw_author || '', onChange: function (v) { set({ _rw_author: v }); } })),
			h('div', { style: gap }, h(TextControl, { label: 'عدد الصفحات', type: 'number', min: 0, value: meta._rw_pages ? String(meta._rw_pages) : '', onChange: function (v) { set({ _rw_pages: parseInt(v, 10) || 0 }); } })),
			h('p', { style: { fontWeight: 600, margin: '0 0 8px' } }, 'الإصدارات'),
			rows,
			h(Button, { variant: 'primary', onClick: function () { save(files.concat([{ url: '', cover: '', pages: '', age: '' }])); } }, '+ إضافة إصدار'),
			h('p', { style: { fontSize: '12px', color: '#757575', marginTop: '10px' } }, 'صورة غلاف الصفحة = الصورة البارزة، وإلا أول غلاف إصدار من نوع صورة. الوصف القصير = الملخّص (Excerpt).')
		);
	}

	/* ===== المقالة: الكاتب والمصدر ===== */
	function ArticlePanel() {
		var d = useData(), meta = d.meta, set = d.set;
		if (d.type !== 'post') return null;
		var author = (meta._rw_author !== undefined && meta._rw_author !== '') ? meta._rw_author : (cfg.author || '');
		var source = (meta._rw_source !== undefined && meta._rw_source !== '') ? meta._rw_source : (cfg.source || '');
		return h(Panel, { name: 'rw-article-panel', title: 'بيانات المقالة', initialOpen: true },
			h('div', { style: gap }, h(TextControl, { label: 'الكاتب', value: author, placeholder: 'اسم الكاتب (اختياري)', onChange: function (v) { set({ _rw_author: v }); } })),
			h('div', { style: gap }, h(TextControl, { label: 'المصدر', value: source, placeholder: 'المصدر (اختياري)', onChange: function (v) { set({ _rw_source: v }); } }))
		);
	}

	/* ===== المقالة: تحويل إلى كتاب ===== */
	function ConvertPanel() {
		var type = wp.data.useSelect(function (s) { return s('core/editor').getCurrentPostType(); }, []);
		var postId = wp.data.useSelect(function (s) { return s('core/editor').getCurrentPostId(); }, []);
		var st = wp.element.useState, mode = st('copy'), busy = st(false), res = st(null), err = st('');
		if (type !== 'post' || !cfg.bookTo || !wp.apiFetch) return null;
		var info = cfg.bookTo, existing = res[0] || info.existing;
		var go = function () {
			if (mode[0] === 'move' && !window.confirm('سيتحول هذا المقال نفسه إلى كتاب ويختفي من المقالات. المتابعة؟')) return;
			busy[1](true); err[1]('');
			Promise.resolve(wp.data.dispatch('core/editor').savePost()).then(function () {
				return wp.apiFetch({ path: '/rewaq/v1/post-to-book', method: 'POST', data: { id: postId, mode: mode[0] } });
			}).then(function (r) {
				if (r.mode === 'move' && r.edit) { window.location.href = r.edit; return; }
				res[1]({ id: r.id, edit: r.edit, title: '' }); busy[1](false);
			}).catch(function (e) { err[1]((e && e.message) || 'تعذّر التحويل.'); busy[1](false); });
		};
		return h(Panel, { name: 'rw-book-convert-panel', title: 'تحويل إلى كتاب', initialOpen: false },
			existing ? h('p', { style: { marginTop: 0 } }, 'يوجد كتاب منسوخ من هذه المقالة: ', h('a', { href: existing.edit }, 'فتح الكتاب')) : null,
			h('p', { style: { fontSize: '12px', color: '#757575', marginTop: 0 } }, info.files > 0 ? ('عُثر في المقالة على ' + info.files + ' ملف كتاب (PDF أو Drive) وسيصير كل ملف إصدارًا.') : 'لم يُعثر على ملف كتاب في المقالة؛ يمكنك إضافة الإصدارات بعد التحويل.'),
			h(wp.components.RadioControl, {
				label: 'الطريقة', selected: mode[0], onChange: mode[1],
				options: [ { label: 'نسخ: تبقى المقالة وينشأ كتاب جديد', value: 'copy' }, { label: 'تحويل: تتحول المقالة نفسها إلى كتاب', value: 'move' } ]
			}),
			err[0] ? h('p', { style: { color: '#b32d2e' } }, err[0]) : null,
			h(Button, { variant: 'primary', isBusy: busy[0], disabled: busy[0], onClick: go }, busy[0] ? 'جارٍ التحويل…' : 'تحويل إلى كتاب')
		);
	}

	wp.plugins.registerPlugin('rw-content-panels', {
		render: function () { return h(wp.element.Fragment, null, h(ArticlePanel), h(ConvertPanel), h(BookPanel)); }
	});
})(window.wp);

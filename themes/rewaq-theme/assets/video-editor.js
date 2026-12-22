/* لوحة «محتوى الفيديو / الصوتي» في الشريط الجانبي لمحرر الكتل (تعادل الصندوق الكلاسيكي) */
(function (wp) {
	if (!wp || !wp.plugins || !wp.element || !wp.components || !wp.data) return;
	var h = wp.element.createElement;
	var C = wp.components, TextControl = C.TextControl, Button = C.Button;
	var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
	var MediaUpload = (wp.blockEditor && wp.blockEditor.MediaUpload) || (wp.editor && wp.editor.MediaUpload);
	if (!Panel || !MediaUpload) return;

	function MediaPanel() {
		var type = wp.data.useSelect(function (s) { return s('core/editor').getCurrentPostType(); }, []);
		var meta = wp.data.useSelect(function (s) { return s('core/editor').getEditedPostAttribute('meta') || {}; }, []);
		var dispatch = wp.data.useDispatch('core/editor');
		if (type !== 'rw_video' && type !== 'rw_audio') return null;
		var audio = type === 'rw_audio';
		var set = function (patch) { dispatch.editPost({ meta: patch }); };

		return h(Panel, { name: 'rw-media-panel', title: audio ? 'محتوى الصوتي' : 'محتوى الفيديو', initialOpen: true },
			h(TextControl, {
				label: audio ? 'رابط الصوت' : 'رابط الفيديو', value: meta._rw_media_url || '',
				placeholder: audio ? 'ساوند كلاود أو Google Drive أو ملف mp3' : 'يوتيوب أو فيميو أو Google Drive أو ملف mp4',
				onChange: function (v) { set({ _rw_media_url: v }); }
			}),
			h(MediaUpload, {
				allowedTypes: [audio ? 'audio' : 'video'], multiple: false,
				onSelect: function (m) { set({ _rw_media_url: m.url }); },
				render: function (o) { return h(Button, { variant: 'secondary', size: 'small', onClick: o.open }, 'رفع / اختيار ملف'); }
			}),
			h('div', { style: { marginTop: '12px' } }, h(TextControl, {
				label: 'رابط الغلاف (اختياري)', value: meta._rw_media_cover || '', placeholder: 'اختياري',
				help: 'اتركه فارغًا: يؤخذ الغلاف تلقائيًا من الصورة البارزة، ثم من رابط Google Drive إن وُجد.',
				onChange: function (v) { set({ _rw_media_cover: v }); }
			})),
			h('div', { style: { marginTop: '12px' } }, h(TextControl, {
				label: (audio ? 'مدة الصوت' : 'مدة الفيديو') + ' (اختياري)', value: meta._rw_media_duration || '', placeholder: 'مثال: 12:30',
				help: 'اتركه فارغًا لجلب المدة تلقائيًا من Google Drive (يلزم مفتاح Drive API في إعدادات التخصيص ← الدقائق العلمية).',
				onChange: function (v) { set({ _rw_media_duration: v }); }
			}))
		);
	}

	wp.plugins.registerPlugin('rw-media-panel', { render: MediaPanel });
})(window.wp);

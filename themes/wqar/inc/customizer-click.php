<?php
if (!defined('ABSPATH')) exit;

/* ===== الضغط على أي جزء في معاينة التخصيص للدخول على إعداداته =====
   في المظهر ← تخصيص: مرّر الفأرة على أي جزء من الصفحة فيظهر إطار واسم الجزء، واضغط عليه
   فيفتح قسم إعداداته في اللوحة. للتنقل بين الصفحات داخل المعاينة اضغط على الرابط مع Ctrl (أو Cmd).
   هذا الملف لا يغيّر أي إعداد محفوظ ولا يؤثر على الموقع خارج المعاينة. */

/* الترتيب مهم: الأخص أولًا ثم الأعم. كل عنصر: [محدد CSS، معرّف القسم، الاسم الظاهر] */
function wqar_click_map() {
	return [
		['.pwa-bar',                                               'wqar_pwa',            'تثبيت التطبيق'],
		['.announce',                                              'wqar_home_bar',       'شريط الإعلان'],
		['.hero .actions, .hero .hero__text, .hero .feature',      'wqar_hero',           'الواجهة العلوية: النصوص والأزرار'],
		['.hero',                                                  'wqar_hero_style',     'الواجهة العلوية: الشكل والخلفية'],
		['.sx',                                                    'wqar_hm',             'صفحات الأقسام'],
		['.rhero',                                                 'wqar_arc_show',       'مكتبة الإصدارات: النصوص'],
		['.rbox__head',                                            'wqar_arc_show',       'عناوين مربعات اللوحة المميزة'],
		['.card',                                                  'wqar_card_show',      'بطاقة الإصدار'],
		['.section--home-visuals',                                 'wqar_home_vis',       'صف المرئيات'],
		['.section--home-releases',                                'wqar_home_rel',       'قسم الإصدارات'],
		['.platform, .platform__logo, .platform__body',            'wqar_pf_cards',       'المنصات: شكل البطاقات'],
		['.section--platforms',                                    'wqar_platforms',      'قسم المنصات'],
		['.follow',                                                'wqar_home_follow',    'قسم المتابعة'],
		['.section--home-custom',                                  'wqar_home_custom',    'القسم المخصص'],
		['.social-icons',                                          'wqar_social',         'وسائل التواصل'],
		['.site-header .brand',                                    'wqar_header',         'الهيدر: الشعار'],
		['.site-header',                                           'wqar_header',         'الهيدر'],
		['.site-footer',                                           'wqar_footer',         'الفوتر'],
		['.yt',                                                    'wqar_vc_video',       'صفحة الفيديو'],
		['.book',                                                  'wqar_vc_book',        'صفحة الكتاب'],
		['.section--related',                                      'wqar_single_rel',     'إصدارات أخرى'],
		['.release',                                               'wqar_single_show',    'صفحة المقالة'],
		['.section--archive',                                      'wqar_arc_show',       'صفحة الأرشيف'],
	];
}

add_action('customize_register', function ($wp) {
	$wp->add_setting('wqar_footer_layout', ['default' => 'center', 'sanitize_callback' => function ($v) { return $v === 'classic' ? 'classic' : 'center'; }]);
	$wp->add_control('wqar_footer_layout', [
		'section'     => 'wqar_footer',
		'type'        => 'select',
		'priority'    => 1,
		'label'       => 'تخطيط الفوتر',
		'description' => 'الشعار ووسائل التواصل معًا في المنتصف (التواصل على يمين الشعار، وعلى الجوال تحته) ثم النص والقائمة تحتهما، أو التخطيط القديم (عناصر متجاورة).',
		'choices'     => ['center' => 'الشعار ووسائل التواصل في المنتصف', 'classic' => 'التخطيط القديم'],
	]);
	$wp->add_setting('wqar_click_to_edit', ['default' => true, 'sanitize_callback' => 'wqar_sanitize_bool']);
	$wp->add_control('wqar_click_to_edit', [
		'section'     => 'wqar',
		'type'        => 'checkbox',
		'priority'    => 205,
		'label'       => 'الضغط على أجزاء المعاينة للدخول على إعداداتها',
		'description' => 'مرّر الفأرة على أي جزء فيظهر اسمه، واضغط عليه لفتح إعداداته. للتنقل بين الصفحات في المعاينة اضغط على الرابط مع Ctrl.',
	]);
}, 30);

/* جهة المعاينة: الإطار والضغط */
add_action('customize_preview_init', function () {
	if (!get_theme_mod('wqar_click_to_edit', true)) return;
	add_action('wp_enqueue_scripts', function () {
		wp_enqueue_script('customize-preview');
		$map = wp_json_encode(wqar_click_map(), JSON_UNESCAPED_UNICODE);
		$js  = <<<'JS'
(function(){
var MAP=__MAP__;
function pick(el){
	if(!el||el.nodeType!==1)return null;
	for(var i=0;i<MAP.length;i++){
		var m=el.closest(MAP[i][0]);
		if(m)return {el:m,id:MAP[i][1],label:MAP[i][2]};
	}
	return null;
}
var box=document.createElement('div');
box.setAttribute('aria-hidden','true');
box.style.cssText='position:fixed;z-index:2147483000;pointer-events:none;display:none;outline:2px solid #2271b1;outline-offset:-2px;background:rgba(34,113,177,.08);transition:all .08s ease;';
var tag=document.createElement('span');
tag.style.cssText='position:absolute;top:0;inset-inline-start:0;background:#2271b1;color:#fff;font:600 12px/1.4 system-ui,sans-serif;padding:3px 8px;white-space:nowrap;max-width:100%;overflow:hidden;text-overflow:ellipsis;';
box.appendChild(tag);
document.documentElement.appendChild(box);
var cur=null;
function show(p){
	if(!p){box.style.display='none';cur=null;return;}
	cur=p;
	var r=p.el.getBoundingClientRect();
	box.style.display='block';
	box.style.top=r.top+'px';box.style.left=r.left+'px';
	box.style.width=r.width+'px';box.style.height=r.height+'px';
	tag.textContent='تعديل: '+p.label;
}
document.addEventListener('mouseover',function(e){show(pick(e.target));},true);
document.documentElement.addEventListener('mouseleave',function(){show(null);});
window.addEventListener('scroll',function(){if(cur)show(cur);},true);
document.addEventListener('click',function(e){
	if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0)return;
	var p=pick(e.target);
	if(!p)return;
	e.preventDefault();e.stopPropagation();
	wp.customize.preview.send('wqar-focus',p.id);
},true);
})();
JS;
		wp_add_inline_script('customize-preview', str_replace('__MAP__', $map, $js));
	}, 30);
});

/* جهة اللوحة: استقبال الرسالة وفتح القسم */
add_action('customize_controls_enqueue_scripts', function () {
	$js = <<<'JS'
(function(api){
api.bind('ready',function(){
	api.previewer.bind('wqar-focus',function(id){
		var s=api.section(id);
		if(s&&s.active())s.focus();
	});
});
})(wp.customize);
JS;
	wp_add_inline_script('customize-controls', $js);
});

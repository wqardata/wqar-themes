/* الرئيسية بالشكل الجديد: سحب الصفوف وفتح الألعاب */
// سحب ناعم: البطاقات تتبع الإصبع، ثم تنزلق ببطء إلى مكانها
(()=>{const calm=matchMedia('(prefers-reduced-motion:reduce)'),ease=t=>1-Math.pow(1-t,4);
document.querySelectorAll('.nh-row,.hm-row,.section--home-releases .grid').forEach(r=>{let d=null,raf=0,drag=false;
const max=()=>r.scrollWidth-r.clientWidth,pos=()=>Math.abs(r.scrollLeft),set=v=>{r.scrollLeft=-v},lim=v=>Math.max(0,Math.min(max(),v));
const stops=()=>{const R=r.getBoundingClientRect(),p=parseFloat(getComputedStyle(r).paddingRight),a=[...r.children].filter(c=>c.offsetWidth).map(c=>lim(Math.round(pos()+R.right-p-c.getBoundingClientRect().right)));return[...new Set(a)].sort((x,y)=>x-y)};
const glide=to=>{cancelAnimationFrame(raf);const from=pos(),n=to-from;if(calm.matches||Math.abs(n)<1)return set(to);const ms=Math.min(1100,650+Math.abs(n)*.5);let t0;const f=t=>{t0??=t;const k=Math.min(1,(t-t0)/ms);set(from+n*ease(k));if(k<1)raf=requestAnimationFrame(f)};raf=requestAnimationFrame(f)};
const ar=r.closest('section')?.querySelector('.nh-ar');if(ar){const b=ar.querySelectorAll('button'),up=()=>{b[0].disabled=pos()<3;b[1].disabled=pos()>max()-3};ar.onclick=e=>{const t=e.target.closest('button');if(!t)return;const w=pos()+t.dataset.d*(r.clientWidth),a=stops();glide(a.reduce((x,c)=>Math.abs(c-w)<Math.abs(x-w)?c:x,a[0]))};r.addEventListener('scroll',up,{passive:true});addEventListener('resize',up);up()}
const fit=()=>r.classList.toggle('can-drag',max()>2);fit();addEventListener('resize',fit);
r.addEventListener('pointerdown',e=>{if(e.button||max()<2)return;cancelAnimationFrame(raf);drag=false;d={id:e.pointerId,x:e.clientX,s:pos(),v:0,lx:e.clientX,lt:e.timeStamp}});
r.addEventListener('pointermove',e=>{if(!d||e.pointerId!==d.id)return;const m=e.clientX-d.x;if(!drag){if(Math.abs(m)<6)return;drag=true;r.setPointerCapture(d.id);r.classList.add('is-drag')}
const dt=e.timeStamp-d.lt;if(dt>0){d.v=d.v*.6+(e.clientX-d.lx)/dt*.4;d.lx=e.clientX;d.lt=e.timeStamp}set(lim(d.s+m))});
const end=e=>{if(!d||e.pointerId!==d.id)return;const o=d;d=null;r.classList.remove('is-drag');const a=stops();let v=e.timeStamp-o.lt>90?0:o.v;const near=q=>a.reduce((b,c)=>Math.abs(c-q)<Math.abs(b-q)?c:b,a[0]);let to;
// السحبة السريعة تنقل بطاقة واحدة فقط من الموضع الذي وصلت إليه اليد
if(drag&&Math.abs(v)>.15){const q=pos();to=v>0?a.find(c=>c>q+2)??a[a.length-1]:a.filter(c=>c<q-2).pop()??0}else to=near(pos());glide(to)};
r.addEventListener('pointerup',end);r.addEventListener('pointercancel',end);
r.addEventListener('click',e=>{if(drag){e.preventDefault();e.stopPropagation();drag=false}},true);r.addEventListener('dragstart',e=>e.preventDefault())})})();

/* سفاري على الآيفون لا يُظهر حالة الضغط (:active) إلا بوجود مستمع للمس */
document.addEventListener('touchstart', function () {}, { passive: true });

/* تصفية الألعاب بالنوع */
document.querySelectorAll('.nh-types').forEach(function (g) {
	var box = g.closest('.wrap'), row = box.querySelector('.nh-games,.sx-gm'), one = row.querySelector('.is-one');
	var ttl = box.querySelector('.rsub .section__subtitle'), all = ttl ? ttl.textContent : '';
	g.hidden = false;
	g.addEventListener('click', function (e) {
		var b = e.target.closest('button'); if (!b) return;
		g.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); x.classList.toggle('is-on', x === b); });
		[].forEach.call(row.children, function (c) { c.hidden = !!b.dataset.type && c.dataset.type !== b.dataset.type; });
		if (one) [].forEach.call(row.children, function (c) { c.classList.toggle('is-one', c === (one.hidden ? row.querySelector(':scope>:not([hidden])') : one)); }); /* أول ما يظهر هو الكبير */
		if (ttl) ttl.textContent = b.dataset.type ? b.textContent : all;
		row.scrollLeft = 0;
		window.dispatchEvent(new Event('resize')); /* تحديث السهمين والسحب بعد تغيّر العدد */
	});
});

/* اللعبة بملء الشاشة فوق الصفحة. زر «رجوع» و«خروج» يغلقانها، والنقر مع Ctrl يفتحها في صفحة مستقلة */
(function () {
	'use strict';
	var box, from, fs = false;
	var bk = window.wqBack ? window.wqBack.handle(function () { shut(); }) : { open: function () {}, release: function () {} };
	function shut() {
		if (!box || box.hidden) return;
		box.hidden = true; fs = false;
		box.classList.remove('is-calm');
		var f = box.querySelector('iframe'); if (f) f.remove();
		document.documentElement.classList.remove('nh-playing');
		if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen().catch(function () {});
		bk.release();
		if (from) from.focus({ preventScroll: true });
	}
	function open(a) {
		if (!box) {
			box = document.createElement('div');
			box.className = 'nh-play'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
			box.innerHTML = '<button type="button"></button>';
			box.firstChild.textContent = window.wqExit || 'خروج من اللعبة';
			box.firstChild.addEventListener('click', shut);
			document.body.appendChild(box);
		}
		from = a;
		var f = document.createElement('iframe'), n = a.getAttribute('data-item') || '';
		box.setAttribute('aria-label', n); f.title = n;
		f.allow = 'fullscreen; autoplay; gamepad'; f.src = a.href;
		f.addEventListener('load', function () { setTimeout(function () { box.classList.add('is-calm'); }, 3000); });
		box.appendChild(f);
		box.hidden = false;
		document.documentElement.classList.add('nh-playing');
		bk.open();
		if (box.requestFullscreen) box.requestFullscreen().then(function () { fs = true; }, function () {});
		else box.firstChild.focus();
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a[data-game]');
		if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey) return;
		e.preventDefault(); open(a);
	});
	document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement && fs) shut(); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') shut(); });
})();

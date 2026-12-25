/* يسجّله الغلاف وحده (inc/app.php)، وCFG يُطبع قبله. الإنترنت أولًا دائمًا، والمحفوظ لا يُعرض إلا عند انقطاع الاتصال.
   يحفظ صفحات وقار التي تُفتح داخل التطبيق فقط، ولا يحفظ صفحات من سجّل دخوله ولا لوحات الإدارة */
const SHELL = 'wqshell' + CFG.v, PAGES = 'wqapp-pages', MAX = 160, HOME = new URL(CFG.home, location.origin).href;
const SKIP = /\/wp-|\/lwha|[?&](customize_|preview|wqapp|wqar_pwa|wqar-recover)/;
const isApp = p => p.replace(/\/$/, '') === CFG.app.replace(/\/$/, '');
const inApp = async () => (await clients.matchAll({ type: 'window', includeUncontrolled: true })).some(c => isApp(new URL(c.url).pathname));
self.addEventListener('install', e => {
	self.skipWaiting();
	/* الصفحة وشكلها وعملها شرط، وتعذّر صورة أو خط لا يمنع البقية */
	e.waitUntil(caches.open(SHELL).then(c => c.addAll([CFG.app].concat(CFG.files.slice(0, 2))).then(() => Promise.all(CFG.files.slice(2).map(f => c.add(f).catch(() => {}))))));
	e.waitUntil(fetch(HOME, { cache: 'force-cache' }).then(r => save(HOME, r)).catch(() => {}));
});
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x.indexOf('wqshell') === 0 && x !== SHELL).map(x => caches.delete(x)))).then(() => self.clients.claim())));
async function save(url, r) {
	if (!r.ok || !/text\/html/.test(r.headers.get('content-type') || '')) return;
	const t = await r.text(), c = await caches.open(PAGES), h = new Headers(r.headers);
	['content-length', 'content-encoding'].forEach(x => h.delete(x));
	if (/<body[^>]*class="[^"]*\blogged-in\b/.test(t)) return c.delete(url);
	await c.put(url, new Response(t, { headers: h }));
	trim(c);
}
async function trim(c) { const k = await c.keys(); for (const x of k.slice(0, Math.max(0, k.length - MAX))) if (x.url !== HOME) await c.delete(x); }
async function saved(url) {
	const r = await (await caches.open(PAGES)).match(url);
	if (!r) return new Response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>body{display:grid;place-items:center;min-height:90vh;margin:0;padding:24px;text-align:center;font:600 17px/1.9 Cairo,system-ui,sans-serif;color:#17404a;background:#f5fafb}</style><p dir="rtl">لا يوجد اتصال بالإنترنت، ولم تُحفظ هذه الصفحة من قبل.</p><script>parent.postMessage({wq:"none"},location.origin)</script>', { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
	return new Response((await r.text()).replace(/<head[^>]*>/i, m => m + '<script>window.wqSaved=1</script>'), { headers: r.headers });
}
self.addEventListener('fetch', e => {
	const q = e.request, u = new URL(q.url);
	if (q.method !== 'GET' || u.origin !== location.origin || SKIP.test(u.pathname.replace('/wp-content/', '/').replace('/wp-includes/', '/') + u.search)) return;
	if (q.mode === 'navigate') {
		if (isApp(u.pathname)) return e.respondWith(fetch(q).then(r => { if (r.ok) { const x = r.clone(); e.waitUntil(caches.open(SHELL).then(c => c.put(CFG.app, x))); } return r; }, () => caches.match(CFG.app)));
		if (q.destination === 'iframe') e.respondWith(fetch(q).then(r => { const x = r.clone(); e.waitUntil(inApp().then(y => y && save(q.url, x))); return r; }, () => saved(q.url)));
		return;
	}
	if (/^(style|script|font|image)$/.test(q.destination)) e.respondWith(fetch(q).then(r => {
		if (r.status === 200) { const x = r.clone(); e.waitUntil(inApp().then(y => y && caches.open(PAGES).then(c => c.put(q.url, x).then(() => trim(c))))); }
		return r;
	}, x => caches.match(q.url).then(r => { if (r) return r; throw x; })));
});
/* أول زيارة: ما حُمّل قبل أن يعمل هذا الملف يُحفظ من ذاكرة المتصفح، بلا تحميل ثانٍ */
self.addEventListener('message', e => {
	if (!e.data || !Array.isArray(e.data.keep)) return;
	e.waitUntil(caches.open(PAGES).then(c => Promise.all(e.data.keep.filter(u => new URL(u).origin === location.origin).map(async u => {
		if (await c.match(u)) return;
		try { const r = await fetch(u, { cache: 'force-cache' }); if (r.status === 200) await c.put(u, r); } catch (x) {}
	}))));
});

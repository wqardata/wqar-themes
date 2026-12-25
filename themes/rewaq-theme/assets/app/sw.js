/* الموقع يُطلب من الإنترنت دائمًا. والنسخة المحفوظة لا تُعرض إلا عند انقطاع الاتصال. وصفحات من سجّل دخوله لا تُحفظ */
const C = 'wqapp-pages', MAX = 160, SKIP = /\/wp-(admin|login|json|cron)|\/lwha|[?&](customize_|preview|wqapp|\w+_pwa|wqar-recover)/;
/* الصفحة داخل إطار التطبيق؟ زائر المتصفح لا يُحفظ له شيء */
const inApp = async id => { const c = id && await clients.get(id); return !!c && c.frameType === 'nested'; };
self.addEventListener('install', e => { self.skipWaiting(); e.waitUntil(fetch('/', { cache: 'force-cache' }).then(r => save('/', r)).catch(() => {})); });
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
async function save(url, r) {
	if (!r.ok || !/text\/html/.test(r.headers.get('content-type') || '')) return;
	const t = await r.text(), c = await caches.open(C), h = new Headers(r.headers); ['content-length', 'content-encoding'].forEach(x => h.delete(x));
	if (/<body[^>]*class="[^"]*\blogged-in\b/.test(t)) return c.delete(url);
	await c.put(url, new Response(t, { headers: h })); trim(c);
}
async function trim(c) { const k = await c.keys(); for (const x of k.slice(0, Math.max(0, k.length - MAX))) if (new URL(x.url).pathname !== '/') await c.delete(x); }
async function saved(url) {
	const r = await (await caches.open(C)).match(url);
	if (!r) return new Response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><style>body{display:grid;place-items:center;min-height:90vh;margin:0;padding:24px;text-align:center;font:600 17px/1.9 Cairo,system-ui,sans-serif;color:#17404a;background:#f5fafb}</style><p dir="rtl">لا يوجد اتصال بالإنترنت، ولم تُحفظ هذه الصفحة من قبل.</p><script>parent.postMessage({wq:"none"},"*")</script>', { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
	return new Response((await r.text()).replace(/<head[^>]*>/i, m => m + '<script>window.wqSaved=1</script>'), { headers: r.headers });
}
self.addEventListener('fetch', e => {
	const q = e.request, u = new URL(q.url);
	if (q.method !== 'GET' || u.origin !== location.origin || SKIP.test(u.pathname + u.search)) return;
	if (q.mode === 'navigate' && q.destination === 'iframe') return e.respondWith(fetch(q).then(r => { e.waitUntil(save(q.url, r.clone())); return r; }, () => saved(q.url)));
	if (/^(style|script|font|image)$/.test(q.destination)) e.respondWith(fetch(q).then(r => { if (r.status === 200) { const x = r.clone(); e.waitUntil(inApp(e.clientId).then(y => y && caches.open(C).then(c => c.put(q.url, x).then(() => trim(c))))); } return r; }, x => caches.match(q.url).then(r => { if (r) return r; throw x; })));
});
self.addEventListener('message', e => { if (e.data && Array.isArray(e.data.keep)) e.waitUntil(caches.open(C).then(c => Promise.all(e.data.keep.filter(u => new URL(u).origin === location.origin).map(async u => { if (await c.match(u)) return; try { const r = await fetch(u, { cache: 'force-cache' }); if (r.status === 200) await c.put(u, r); } catch (x) {} })))); });

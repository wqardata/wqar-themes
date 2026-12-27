// فحص الربط بين وقار والمتجر بعد النشر: node tools/store-check.js
// يقرأ عنوانين عامين فقط ولا يغيّر شيئًا. يخرج برقم 0 إن تطابق الموقعان.
const FEED = process.env.WQAR_FEED || 'https://www.wqargroup.com/wp-admin/admin-ajax.php?action=wqar_store_feed';
const STORE = process.env.STORE_JSON || 'https://store.wqargroup.com/games.json';
const get = async (u) => { const r = await fetch(u, { cache: 'no-store', headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(20000) }); if (!r.ok) throw Error('الرمز ' + r.status); return r.json(); };
const slug = (u) => { try { const x = new URL(u), p = x.pathname.replace(/\/+$/, ''); return (x.hostname + (p ? '-' + p : '')).replace(/[^a-z0-9]+/gi, '-').replace(/^-+|-+$/g, '').toLowerCase(); } catch (e) { return ''; } };
(async () => {
  let W, S;
  try { W = await get(FEED); } catch (e) { console.log('✗ وقار لا ينشر قائمته (' + e.message + '). هل ثُبّت الإصدار الذي فيه الربط؟'); process.exit(1); }
  try { S = await get(STORE); } catch (e) { console.log('✗ تعذرت قراءة المتجر (' + e.message + ')'); process.exit(1); }
  if (W.off) { console.log('الربط متوقف من لوحة وقار.'); process.exit(1); }
  if (!S.link || !S.link.on) { console.log('✗ لم تتم أول مزامنة بعد (أو لم يكتمل بناء Vercel). راجع سطر الحالة في لوحة وقار: الألعاب ← الربط مع المتجر.'); process.exit(1); }
  const bad = [], note = [];
  for (const k of ['games', 'apps']) {
    const list = S[k] || [], parked = (S.parked && S.parked[k]) || [], seen = new Set();
    const wait = (w) => Object.values(w.f || {}).some((x) => x[1] !== null);
    for (const x of list) { const i = slug(x.url); if (seen.has(i)) bad.push('مكرر في المتجر: ' + x.name); seen.add(i); }
    for (const w of W.items[k]) {
      const s = list.find((x) => x.wid === w.id);
      if (!s) { (list.some((x) => slug(x.url) === slug(w.url)) ? note : bad).push('في وقار وليس في المتجر: ' + w.name); continue; }
      const diff = [['الاسم', w.name, s.name], ['الوصف', w.desc, s.desc || ''], ...(k === 'games' ? [['النوع', w.tab, s.tab || '']] : []), ['الرابط', slug(w.url), slug(s.url)]].filter((x) => x[1] !== x[2]).map((x) => x[0]);
      if (diff.length) bad.push((wait(w) ? 'لم يصل بعد' : 'مختلف') + ' (' + diff.join('، ') + '): ' + w.name);
    }
    for (const w of W.hidden[k]) if (list.some((x) => x.wid === w.id)) note.push('مخفي في وقار وظاهر في المتجر (إن أُخفي قبل الربط فهذا متوقع): ' + w.id);
    const ids = new Set(W.items[k].concat(W.hidden[k]).map((x) => x.id));
    for (const x of list) if (!ids.has(x.wid)) note.push('في المتجر فقط: ' + x.name);
    console.log((k === 'games' ? 'الألعاب' : 'التطبيقات') + ': وقار ' + W.items[k].length + ' ظاهر و' + W.hidden[k].length + ' مخفي، والمتجر ' + list.length + ' ظاهر و' + parked.length + ' مخفي');
  }
  if (W.del.length) note.push('حذف لم يصل إلى المتجر بعد: ' + W.del.length);
  note.forEach((x) => console.log('• ' + x)); bad.forEach((x) => console.log('✗ ' + x));
  console.log(bad.length ? 'الموقعان غير متطابقين. إن كان التعديل قبل دقائق فأعد الفحص بعد دقيقتين (بناء Vercel).' : '✓ الموقعان متطابقان');
  process.exit(bad.length ? 1 : 0);
})();

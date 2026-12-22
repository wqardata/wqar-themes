#!/usr/bin/env node
// تصدير بيانات موقع wqar.kids القديم إلى ملف واحد يستورده قالب ووردبريس «عالم الصغار».
//
// التشغيل من داخل مجلد مشروع wqar.kids (حيث node_modules):
//   Neon:       DATABASE_URL="postgres://…" node export-to-wordpress.mjs
//   Firestore:  FIREBASE_PROJECT_ID=xxx FIREBASE_API_KEY=yyy node export-to-wordpress.mjs
// خيارات:  --no-thumbs  (بدون الصور المصغّرة المرفوعة، ملف أصغر)
//          --out=wk-export.json
//
// يقرأ فقط (لا يعدّل شيئًا في القاعدة القديمة). الناتج: wk-export.json

import { writeFileSync } from "node:fs";

const args = process.argv.slice(2);
const withThumbs = !args.includes("--no-thumbs");
const out = (args.find((a) => a.startsWith("--out=")) ?? "--out=wk-export.json").slice(6);

const ms = (v) => (v == null ? null : new Date(v).getTime() || null);
const num = (v) => (typeof v === "number" && Number.isFinite(v) ? v : v != null && v !== "" && Number.isFinite(Number(v)) ? Number(v) : null);

// ───────── Neon ─────────
async function fromNeon(url) {
  const { neon } = await import("@neondatabase/serverless");
  const sql = neon(url);
  const q = (text) => sql.query(text);
  const named = (rows) => rows.map((r) => ({ id: r.id, name: r.name ?? "", coverVideoId: r.cover_video_id ?? "", coverImage: r.cover_image ?? "" }));
  const videos = (await q("select * from videos order by created_at")).map((r) => ({
    id: r.id, title: r.title ?? "", description: r.description ?? "", driveId: r.drive_id ?? "", youtubeId: r.youtube_id ?? "",
    thumbnail: r.thumbnail ?? "", categoryId: r.category_id ?? "", seriesId: r.series_id ?? "",
    season: num(r.season), episode: num(r.episode), isShort: r.is_short === true, hidden: r.hidden === true, clip: r.clip === true,
    duration: num(r.duration), seriesOrder: num(r.series_order), views: num(r.views) ?? 0, likes: num(r.likes) ?? 0, createdAt: ms(r.created_at),
  }));
  const settingsRow = (await q("select data from settings where key = 'site'"))[0];
  const notifications = (await q("select * from notifications order by created_at desc limit 300")).map((r) => ({
    id: r.id, title: r.title, body: r.body ?? "", link: r.link ?? "", audience: r.audience, at: ms(r.created_at),
  }));
  const thumbs = {};
  if (withThumbs) for (const r of await q("select id, b64 from thumbs")) thumbs[r.id] = r.b64;
  return {
    source: "neon",
    categories: named(await q("select * from categories")),
    series: named(await q("select * from series")),
    videos, notifications, thumbs,
    settings: settingsRow?.data ?? {},
  };
}

// ───────── Firestore (REST، القراءة العامة كما في firestore.rules) ─────────
function decode(v) {
  if (!v || typeof v !== "object") return null;
  if ("stringValue" in v) return v.stringValue;
  if ("integerValue" in v) return Number(v.integerValue);
  if ("doubleValue" in v) return v.doubleValue;
  if ("booleanValue" in v) return v.booleanValue;
  if ("timestampValue" in v) return v.timestampValue;
  if ("arrayValue" in v) return (v.arrayValue.values ?? []).map(decode);
  if ("mapValue" in v) return fields(v.mapValue.fields ?? {});
  return null;
}
const fields = (f) => Object.fromEntries(Object.entries(f).map(([k, v]) => [k, decode(v)]));

async function fromFirestore(pid, key) {
  const base = `https://firestore.googleapis.com/v1/projects/${encodeURIComponent(pid)}/databases/(default)/documents`;
  async function list(coll) {
    const all = [];
    let token = "";
    do {
      const u = new URL(`${base}/${coll}`);
      u.searchParams.set("pageSize", "300");
      if (key) u.searchParams.set("key", key);
      if (token) u.searchParams.set("pageToken", token);
      const r = await fetch(u);
      if (!r.ok) throw new Error(`${coll}: ${r.status} ${await r.text()}`);
      const j = await r.json();
      for (const d of j.documents ?? []) all.push({ id: d.name.split("/").pop(), ...fields(d.fields ?? {}) });
      token = j.nextPageToken ?? "";
      process.stdout.write(`\r${coll}: ${all.length}   `);
    } while (token);
    process.stdout.write("\n");
    return all;
  }
  const named = (rows) => rows.map((d) => ({ id: d.id, name: d.name ?? "", coverVideoId: d.coverVideoId ?? "", coverImage: d.coverImage ?? "" }));
  const isClip = (d) => typeof d.clipStart === "number" && typeof d.clipEnd === "number";
  const videos = (await list("videos")).map((d) => ({
    id: d.id, title: d.title ?? "", description: d.description ?? "", driveId: d.driveId ?? "", youtubeId: d.youtubeId ?? "",
    thumbnail: d.thumbnail ?? "", categoryId: d.categoryId ?? "", seriesId: d.seriesId ?? "",
    season: num(d.season), episode: num(d.episode), isShort: d.isShort === true, hidden: d.hidden === true || isClip(d), clip: isClip(d),
    duration: num(d.duration), seriesOrder: num(d.seriesOrder), views: num(d.views) ?? 0, likes: num(d.likes) ?? 0, createdAt: ms(d.createdAt),
  }));
  let settings = {};
  const sr = await fetch(`${base}/settings/site${key ? `?key=${encodeURIComponent(key)}` : ""}`);
  if (sr.ok) settings = fields((await sr.json()).fields ?? {});
  let notifications = [];
  try {
    notifications = (await list("notifications")).map((d) => ({ id: d.id, title: d.title ?? "", body: d.body ?? "", link: d.link ?? "", audience: d.audience ?? "all", at: ms(d.createdAt) }));
  } catch (e) {
    console.warn("تخطّي الإشعارات (قد تحتاج صلاحية):", e.message.slice(0, 120));
  }
  const thumbs = {};
  // الصور المرفوعة قد تحتاج صلاحية قراءة: لا نُفشل التصدير كله بسببها (كما في الإشعارات).
  if (withThumbs) {
    try {
      for (const t of await list("thumbs")) if (typeof t.b64 === "string") thumbs[t.id] = t.b64;
    } catch (e) {
      console.warn("تخطّي الصور المرفوعة (قد تحتاج صلاحية؛ أو أعد التصدير بـ --no-thumbs):", e.message.slice(0, 120));
    }
  }
  return { source: "firestore", categories: named(await list("categories")), series: named(await list("series")), videos, notifications, thumbs, settings };
}

const db = process.env.DATABASE_URL;
const pid = process.env.FIREBASE_PROJECT_ID || process.env.NEXT_PUBLIC_FIREBASE_PROJECT_ID;
const key = process.env.FIREBASE_API_KEY || process.env.NEXT_PUBLIC_FIREBASE_API_KEY;
if (!db && !pid) {
  console.error("اضبط DATABASE_URL (Neon) أو FIREBASE_PROJECT_ID و FIREBASE_API_KEY (Firestore).");
  process.exit(1);
}
const data = db ? await fromNeon(db) : await fromFirestore(pid, key);
writeFileSync(out, JSON.stringify({ version: 1, exportedAt: Date.now(), ...data }));
console.log(`تم: ${out} — ${data.videos.length} فيديو، ${data.series.length} مجموعة، ${data.categories.length} تصنيف، ${data.notifications.length} إشعار، ${Object.keys(data.thumbs).length} صورة.`);

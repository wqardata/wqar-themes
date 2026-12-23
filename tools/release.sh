#!/bin/bash
# ينشر إصدار قالب واحد: tools/release.sh <theme> <previous-version> "<notes>"
# ملف التحديث لا يُنشر إلا بعد تنزيل الحزمة من GitHub ومطابقتها، فلا يصل إلى الموقع ملف تالف.
set -e; export GIT_TERMINAL_PROMPT=0 GCM_INTERACTIVE=never; cd "$(dirname "$0")/.."; R=wqardata/wqar-themes; t=$1; prev=$2; notes=$3
[ -n "$t" ] || { echo "اكتب اسم القالب"; exit 1; }
[ -z "$(git status --porcelain)" ] || { echo "توجد تعديلات غير محفوظة"; exit 1; }
if [ -n "$prev" ]; then python tools/build.py "$t" --repo $R --notes "$notes" --prev "$prev"; else python tools/build.py "$t" --repo $R --notes "$notes"; fi
f(){ python -c "import json,sys;print(json.load(open('dist/$t.json',encoding='utf-8'))['$1'])" | tr -d '\r'; }
v=$(f version); sha=$(f sha256); url=$(f package); tag="$t-v$v"
git push origin HEAD:main
# إصدار أُنشئ في محاولة سابقة يُكمَل من حيث توقف، والمطابقة أدناه تكشف أي اختلاف
gh release view "$tag" -R $R >/dev/null 2>&1 || gh release create "$tag" "dist/$t-$v.zip" -R $R --target "$(git rev-parse HEAD)" --title "$t $v" --notes "$notes"
ok=; for i in 1 2 3 4 5 6 7 8 9 10; do curl -fsSL -m 60 -o "dist/check-$t.zip" "$url" && [ "$(sha256sum "dist/check-$t.zip" | cut -d' ' -f1)" = "$sha" ] && ok=1 && break; sleep 5; done
rm -f "dist/check-$t.zip"
[ -n "$ok" ] || { echo "الملف المرفوع لا يطابق، فلم يُعلَن التحديث"; exit 1; }
mkdir -p manifests; cp "dist/$t.json" manifests/; git add manifests; git commit -qm "Publish $t $v"; git push origin HEAD:main
echo "نُشر $t $v وتأكدت سلامة ملفه"
# النشر تم، وتعذّر التنبيه لا يفسده: الموقع يفحص وحده كل ساعة
bash tools/notify.sh "$t" "$v" || true

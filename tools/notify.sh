#!/bin/bash
# ينبّه الموقع ليفحص التحديث الآن، ثم ينتظر حتى يصل: tools/notify.sh <theme> <version> [site-url]
t=$1; v=$2
case "$t" in wqar) u=https://www.wqargroup.com ;; rewaq-theme) u=https://edu.wqargroup.com ;; sada-radio) u=https://radio.wqargroup.com ;; wqar-kids) u=https://kids.wqargroup.com ;; *) echo "قالب غير معروف: $t"; exit 1 ;; esac
[ -n "$v" ] || { echo "اكتب رقم الإصدار"; exit 1; }
u=${3:-$u}
live(){ curl -fsS -m 20 "$u/wp-content/themes/$t/style.css?x=$RANDOM$RANDOM" 2>/dev/null | tr -d '\r' | sed -n 's/^[ *]*Version: *//p' | head -1; }
# لا فائدة من تنبيه الموقع قبل أن يظهر الإعلان الجديد (GitHub يحفظ القديم حتى خمس دقائق)
if [ -z "$3" ]; then
  for i in $(seq 1 24); do curl -fsS -m 20 "https://raw.githubusercontent.com/wqardata/wqar-themes/main/manifests/$t.json?t=$(date +%s)" 2>/dev/null | grep -q "\"version\": *\"$v\"" && break; sleep 15; done
fi
# تنبيه كل ثلاث دقائق تقريبًا حتى يصل الإصدار، بحد عشر دقائق
for i in $(seq 0 39); do
  if [ $((i % 13)) = 0 ]; then r=$(curl -sS -m 30 -X POST -d action=wq_ping "$u/wp-admin/admin-ajax.php" 2>&1); case "$r" in *'"status"'*) ;; *) echo "الموقع لا يستقبل التنبيه، وسيفحص وحده خلال ساعة تقريبًا"; exit 1 ;; esac; fi
  [ "$(live)" = "$v" ] && { echo "وصل $t $v إلى $u"; exit 0; }
  sleep 15
done
echo "لم يصل $t $v بعد، والموقع يفحص وحده كل ساعة"; exit 1

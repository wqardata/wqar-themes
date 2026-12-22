#!/bin/bash
# ينسخ الجزء المطابق إلى القوالب كلها ثم يبني الحزم
cd "$(dirname "$0")/.." || exit 1
for t in wqar rewaq-theme sada-radio wqar-kids; do cp shared/site-core.php shared/mu-rescue.php "themes/$t/inc/" && python tools/build.py $t --repo wqardata/wqar-themes || exit 1; done

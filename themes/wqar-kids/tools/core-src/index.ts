// مصدر assets/js/core.js: حساب مواقيت الصلاة، وتنظيف إعدادات الأذان والأذكار، وأوقات الأذكار.
// منقول من مجلد lib في مشروع wqar.kids القديم (adhanCore و adhkarCore و prayer و tzLocation) مع تعديلات القالب
// (مُعلَّمة بـ «قالب ووردبريس» في التعليقات).
//
// إعادة البناء (من مجلد القالب):
//   npx esbuild@0.24.0 tools/core-src/index.ts --bundle --format=iife --global-name=WKCore --target=es2018 --minify --banner:js="/* مبني من tools/core-src (انظر index.ts لأمر البناء). لا تعدّل هذا الملف مباشرة. */" --outfile=assets/js/core.js
export { ADHKAR_KINDS, DEFAULT_ADHKAR, SNOOZE_MIN, activeAdhkarWindow, adhkarDoneKey, adhkarSnoozeKey, cleanAdhkar } from "./adhkarCore";
export { DEFAULT_ADHAN, FALLBACK_COORDS, METHODS, PRAYERS, audioSources, autoCalc, cleanAdhan } from "./adhanCore";
export { slotsAround, timesForDay } from "./prayer";
export { approxFromTimezone } from "./tzLocation";

<?php
if (!defined('ABSPATH')) exit;

/**
 * سياسة خصوصية أداة صور الحلقات (تطلبها Google لنشر تطبيق Episode thumbs).
 * صفحة مخفية: لا تظهر في القوائم ولا البحث داخل الموقع ولا خريطة الموقع،
 * وتطلب من محركات البحث ألا تفهرسها. تفتح فقط لمن لديه الرابط: /episode-thumbs-privacy/
 */
add_action('init', function () {
    add_rewrite_rule('^episode-thumbs-privacy/?$', 'index.php?wk_privacy=1', 'top');
});
add_filter('query_vars', fn($v) => array_merge($v, ['wk_privacy']));

function wk_privacy_url(): string {
    return get_option('permalink_structure') ? home_url('/episode-thumbs-privacy/') : add_query_arg('wk_privacy', 1, home_url('/'));
}

add_action('template_redirect', function () {
    if (!get_query_var('wk_privacy')) return;
    status_header(200);
    nocache_headers();
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    $contact = 'mailto:' . (wk_setting('site', 'privacyEmail') ?: wk_setting('site', 'contactEmail') ?: wq_cfg('mail'));
    ?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<title>سياسة الخصوصية — Episode thumbs</title>
<style>
body{margin:0;background:#f4f6f8;color:#1d2a36;font:16px/1.8 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif}
main{max-width:760px;margin:32px auto;padding:28px 32px;background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.06)}
h1{font-size:1.5rem;margin:0 0 4px}h2{font-size:1.15rem;margin:28px 0 8px}
.muted{color:#66737f;font-size:.9rem}a{color:#0b6e99}hr{border:0;border-top:1px solid #e3e8ec;margin:32px 0}
.en{direction:ltr;text-align:left}
@media(max-width:600px){main{margin:0;border-radius:0;padding:20px}}
</style>
</head>
<body>
<main>
<h1>سياسة الخصوصية لتطبيق «Episode thumbs»</h1>
<p class="muted">آخر تحديث: 10 ديسمبر 2026</p>

<p>«Episode thumbs» أداة داخلية خاصة بمجموعة وقار، لا يستعملها إلا مدير الموقع على حسابه هو في Google Drive. وظيفتها الوحيدة: صنع صورة مصغّرة (لقطة) لكل حلقة جديدة في مكتبة الفيديو الخاصة بنا، لتظهر على مواقعنا.</p>

<h2>البيانات التي تصل إليها الأداة</h2>
<ul>
<li><strong>قراءة فقط:</strong> أسماء ملفات الفيديو في مجلد مكتبة الحلقات في Google Drive، ومدتها، ولقطة واحدة من كل فيديو جديد. لا تعدّل الأداة أي فيديو ولا تحذفه ولا تنقله، ولا تملك صلاحية ذلك أصلًا.</li>
<li><strong>كتابة محدودة:</strong> تحفظ الصور المصغّرة التي تصنعها في مجلد الصور الخاص بها في الحساب نفسه، ولا تكتب في أي مكان آخر.</li>
<li><strong>مساحة التخزين:</strong> تقرأ المساحة الفارغة في الحساب لتتوقف قبل أن يمتلئ.</li>
</ul>

<h2>ما لا تفعله الأداة</h2>
<ul>
<li>لا تجمع أي بيانات عن زوار مواقعنا، ولا عن أي شخص آخر.</li>
<li>لا تبيع البيانات ولا تشاركها مع أي طرف ثالث، ولا تستعملها للإعلانات.</li>
<li>لا تحتفظ بنسخ من الفيديوهات؛ تعالج كل لقطة مؤقتًا أثناء التشغيل ثم تُحذف من خادم التشغيل فور انتهائه.</li>
</ul>

<h2>أين تعمل الأداة</h2>
<p>تعمل في مستودع خاص على GitHub Actions. يُحفظ مفتاح الوصول مشفّرًا في أسرار GitHub، ولا يظهر في الكود ولا في السجلات.</p>

<h2>إلغاء الوصول</h2>
<p>يستطيع صاحب حساب Google إلغاء وصول الأداة في أي وقت من <a href="https://myaccount.google.com/permissions" rel="noopener">صفحة الأذونات في حساب Google</a>، فيتوقف عملها فورًا.</p>

<h2>الالتزام بسياسة Google</h2>
<p>استعمال الأداة للبيانات التي تتلقاها من واجهات Google ونقلها يلتزم <a href="https://developers.google.com/terms/api-services-user-data-policy" rel="noopener">سياسة بيانات المستخدمين لخدمات Google API</a>، بما فيها شروط الاستخدام المحدود (Limited Use).</p>

<h2>التواصل</h2>
<p>لأي سؤال عن هذه السياسة: <a href="<?php echo esc_attr($contact); ?>">راسلنا</a></p>

<hr>

<div class="en">
<h2>Privacy Policy — “Episode thumbs”</h2>
<p>“Episode thumbs” is a private internal tool of Wqar Group, used only by the site administrator on their own Google Drive account. Its sole purpose is to create a thumbnail image for each new episode in our video library so it can be shown on our websites.</p>
<ul>
<li><strong>Read-only access</strong> to video file names, durations and a single frame of each new video in our episode library folder. It cannot modify, move or delete any video.</li>
<li><strong>Limited write access:</strong> it saves the thumbnails it creates into its own images folder in the same account, and nowhere else.</li>
<li>It reads the account's free storage only to stop before the storage is full.</li>
<li>It does not collect data about our website visitors or anyone else, does not sell or share data with third parties, does not use it for advertising, and keeps no copies of the videos.</li>
<li>It runs in a private GitHub Actions repository; the access key is stored encrypted in GitHub secrets.</li>
<li>Access can be revoked at any time at <a href="https://myaccount.google.com/permissions" rel="noopener">myaccount.google.com/permissions</a>.</li>
<li>Use and transfer of information received from Google APIs adheres to the <a href="https://developers.google.com/terms/api-services-user-data-policy" rel="noopener">Google API Services User Data Policy</a>, including the Limited Use requirements.</li>
</ul>
<p>Contact: <a href="<?php echo esc_attr($contact); ?>">email us</a></p>
</div>
</main>
</body>
</html>
<?php
    exit;
}, 1);

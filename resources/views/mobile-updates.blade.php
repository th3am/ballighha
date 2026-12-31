<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>تحديث بلّغها</title>@vite(['resources/css/app.css'])</head>
<body class="bg-white"><main class="mx-auto max-w-lg px-6 py-12"><img src="/images/ballighha-app-icon.png" class="mb-6 h-20 w-20 rounded-lg" alt="أيقونة بلّغها"><h1 class="text-2xl font-bold">بلّغها</h1>
@if($release)<p class="mt-3 text-ink-500">الإصدار {{ $release['version'] }} لتطبيق Android</p><a class="btn btn-primary mt-6" href="/mobile-updates/download">تنزيل التحديث</a><p class="mt-5 text-sm text-ink-500">افتح الملف بعد التنزيل ووافق على التحديث. لا يلزم حذف التطبيق الحالي.</p>
@else<p class="mt-4 text-ink-500">لا توجد نسخة متاحة للتنزيل حاليًا.</p>@endif
</main></body></html>

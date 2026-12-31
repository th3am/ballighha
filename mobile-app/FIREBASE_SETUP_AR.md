# تجهيز إشعارات تحديث بلّغها

الإشعارات غير مفعلة في النسخة الحالية. الخطوات التالية تجهيز مطلوب قبل ربط إرسال تنبيه تلقائي عند نشر إصدار جديد.

## 1. إنشاء مشروع Firebase

1. افتح [Firebase Console](https://console.firebase.google.com/) وأنشئ مشروعًا باسم Ballighha.
2. أضف تطبيق Android باسم الحزمة `com.raddak.ballighha` بالضبط. الاسم الظاهر للمستخدم يظل «بلّغها».
3. نزّل `google-services.json` وضعه في جذر `mobile-app` بجوار `composer.json`، وليس داخل مشروع Laravel الخاص بالسيرفر.

راجع [إعداد Android الرسمي](https://firebase.google.com/docs/android/setup).

## 2. إضافة NativePHP

إضافة [nativephp/mobile-firebase](https://nativephp.com/plugins/nativephp/mobile-firebase) تدعم NativePHP v4 وهي إضافة Premium تحتاج ترخيصًا. لا تشترِها إلا بعد مراجعة شروطها وتوافقها.

بعد تفعيل الوصول للإضافة في حساب NativePHP، اضبط بيانات Composer محليًا حسب صفحة الإضافة. لا تكتب الترخيص في GitHub أو في المحادثة. ثم من مجلد الموبايل:

```bash
composer config repositories.nativephp-plugins composer https://plugins.nativephp.com
composer require nativephp/mobile-firebase
php artisan native:plugin:register nativephp/mobile-firebase
php artisan native:plugin:list
```

يلزم بعدها إعادة بناء التطبيق؛ إضافة الملف وحدها لا تفعّل الإشعارات. مترجم الإضافة ينسخ إعداد Firebase إلى مشروع Android تلقائيًا.

## 3. إعداد الإرسال على السيرفر

من Firebase: Project settings ثم Service accounts ثم Generate new private key. احفظ ملف Service Account في مكان خاص على السيرفر خارج `public`، بصلاحيات محدودة. لا تضعه داخل تطبيق الموبايل أو داخل GitHub، ولا ترسل محتواه في المحادثة.

سنربط مساره بإعدادات Laravel على السيرفر، ونضيف تسجيل توكن الجهاز للمستخدم وتفضيل تفعيل/إلغاء تنبيهات التحديث. لا يُطلب الإذن دون إجراء واضح من المستخدم.

## 4. الربط مع GitHub لاحقًا

بعد تجهيز الملف والترخيص، يبقى تنفيذ واختبار: تسجيل الأجهزة، إرسال FCM، استقبال GitHub webhook والتحقق من توقيعه، منع تكرار الإشعار، ومقارنة إصدار التطبيق.

الريبو الحالي Private؛ لذلك رابط GitHub المباشر ليس رابط تحديث عامًا لكل المستخدمين. يجب توفير تنزيل HTTPS من السيرفر دون كشف توكن GitHub داخل التطبيق. التحديث يكون بموافقة المستخدم، وليس تثبيتًا صامتًا.

ضع الملف في المسار المذكور وأبلغنا بتوفّره وترخيص الإضافة، دون مشاركة المفاتيح الخاصة. لم يتم بعد تنفيذ أو اختبار الإرسال التلقائي في هذه النسخة.

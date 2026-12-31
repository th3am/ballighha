# إعداد إشعارات بلّغها بدون إضافة مدفوعة

المشروع يستخدم الإضافة المحلية `packages/ballighha-push` مع Firebase SDK الرسمي على Android. لا يلزم شراء ترخيص NativePHP Firebase. الإضافة غير متاحة لـ iOS حاليًا.

## ملف التطبيق

ضع `google-services.json` في جذر `mobile-app`. يجب أن يخص Android package `com.raddak.ballighha`. هذا ملف إعداد العميل فقط؛ لا تضع Service Account هنا.

```bash
composer install
php artisan native:plugin:list
php artisan native:plugin:validate
```

الإضافة مسجلة في `NativeServiceProvider`. مترجم الإضافة يولّد موارد Firebase الخاصة بالعميل أثناء البناء. إذا عدلت ملفات الإضافة المحلية وتستخدم Composer mirroring، نفّذ `composer reinstall ballighha/mobile-push` قبل البناء.

## ملف السيرفر

ملف Service Account مكانه خارج `public` وخارج مستودع Git. على السيرفر فقط اضبط `FIREBASE_CREDENTIALS` إلى مساره الخاص. لا تضع توكن GitHub في التطبيق أيضًا.

اتبع [دليل نشر السيرفر والإشعارات](../DEPLOY_MOBILE_PUSH_AR.md) لتشغيل migrations والكرون وإعداد قراءة GitHub للريبو الخاص.

## التفعيل والاختبار

1. انشر تحديث السيرفر أولًا.
2. ثبّت APK الإصدار 0.1.2 أو أحدث.
3. سجّل الدخول وافتح الإعدادات وفعّل «إشعارات بلّغها» واسمح بها في Android.
4. من حساب الأدمن على الموقع افتح `/admin/mobile-notifications` وأرسل رسالة اختبار بعد مراجعة المعاينة.
5. جرّب وصولها والتطبيق في المقدمة ثم الخلفية، وجرّب إيقاف الخيار. لا تستخدم force-stop أثناء اختبار الخلفية.

لا تُعرض توكنات الأجهزة للمستخدم، ولا يحتاج التطبيق بيانات Service Account. وصول الإشعارات الفعلي يتطلب جهازًا بخدمات Google Play واتصالًا وإذنًا؛ الاختبارات الآلية وحدها لا تثبت العرض على الهاتف.

المراجع: [FCM Android](https://firebase.google.com/docs/cloud-messaging/android/get-started)، [موارد إعداد Firebase](https://firebase.google.com/docs/android/google-services-plugin-and-file).

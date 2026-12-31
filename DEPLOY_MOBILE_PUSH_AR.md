# نشر إشعارات بلّغها المخصصة

التكامل الحالي خاص بـ Android ويستخدم Firebase SDK مباشرة من خلال الحزمة المحلية `mobile-app/packages/ballighha-push`. لا يحتاج إضافة NativePHP المدفوعة. لا توجد مفاتيح Service Account أو GitHub داخل تطبيق الموبايل. الإشعارات لا تعمل على iOS بهذه الحزمة.

## السيرفر: Ubuntu وaaPanel

1. خذ نسخة احتياطية من قاعدة البيانات و`.env` ووسائط المستخدمين والسيشنات. نزّل كود المشروع الجديد، مع الحفاظ على `APP_KEY` الحالي: توكنات الأجهزة تُشفّر به.
2. ضع Service Account خارج مجلد الموقع العام، مثل `/www/server/private/ballighha/firebase-service-account.json`. اجعل الملف قابلًا للقراءة لمستخدم PHP فقط ولا ترفعه إلى GitHub.
3. أضف إلى ملف Laravel `.env`:

```dotenv
FIREBASE_CREDENTIALS=/www/server/private/ballighha/firebase-service-account.json
MOBILE_GITHUB_REPOSITORY=th3am/ballighha
MOBILE_GITHUB_TOKEN=YOUR_SERVER_ONLY_READ_TOKEN
MOBILE_RELEASE_CHECKS=true
MOBILE_INCLUDE_PRERELEASES=true
```

توكن GitHub يكون Fine-grained بوصول Read-only إلى Contents للريبو الخاص فقط. لا تستخدم توكن حسابك في تطبيق الموبايل. ضع `MOBILE_INCLUDE_PRERELEASES=false` لو هتنشر تحديثات عامة غير تجريبية فقط.

4. من مجلد الموقع، وباستخدام إصدار PHP الموافق للمشروع:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan config:clear
npm ci
npm run build
php artisan l5-swagger:generate
php artisan mobile-push:send --check-auth
php artisan mobile-push:check-release --force
```

لتطبيق إصلاح حذف ملفات جلسات واتساب، حدّث خدمة Node أيضًا مع الحفاظ على `.env` و`auth` و`data` و`sessions`:

```bash
cd whatsapp-story-api
npm ci
npm run build
pm2 restart ballighha-gateway --update-env
pm2 save
```

ملاحظة صيانة: Composer أبلغ عن تحذيرات أمنية في تبعيات الويب الحالية أثناء التثبيت. راجع `composer audit` وخطط لتحديثها بشكل منفصل؛ هذا التحديث ليس تدقيقًا أمنيًا كاملًا للمشروع.

الأمر الأخير ينزل APK من الريبو إلى التخزين الخاص ويتحقق من الحجم والبصمة المتاحة قبل الإعلان عنه. يجب أن يكون `storage` قابلًا للكتابة، وأن تسمح الشبكة باتصالات HTTPS إلى GitHub وGoogle. إن كان PHP/Nginx يحدّ مهلة الطلبات، فالتنزيل من GitHub يتم في أمر CLI وليس من طلب المستخدم.

5. في aaPanel Cron شغّل `schedule:run` كل دقيقة تحت مستخدم الموقع. لا تضف نسخة ثانية إن كان الكرون الحالي موجودًا:

```bash
cd /www/wwwroot/ballighha.raddak.com && /www/server/php/83/bin/php artisan schedule:run
```

السجل الدائم يعالج حتى 100 إرسال بالدورة وبمهلة عمل محدودة، ويعيد محاولة الأخطاء المؤقتة بحد أقصى 3 محاولات. فحص الإصدارات كل 5 دقائق. لا يحتاج هذا المسار إلى queue worker منفصل. افحص مخرجات الكرون عند التشخيص.

## لوحة الأدمن والمستخدم

صفحة الأدمن: `/admin/mobile-notifications`. أدخل العنوان والنص، راجع المعاينة، ثم أكد الإرسال. عدد المستهدفين هو عدد الأجهزة النشطة التي وافق أصحابها، وليس عدد الحسابات كلها. الأجهزة غير النشطة منذ 90 يومًا تُستبعد. توجد صفحات لسجل الإرسال وإيقاف الإرسال المتبقي؛ إشعار أُرسل بالفعل لا يمكن سحبه.

المستخدم يفتح إعدادات تطبيق الموبايل ويفعل «إشعارات بلّغها»، ثم يسمح بها في Android. إيقاف الخيار أو تسجيل الخروج يوقف عرض الإشعارات محليًا؛ سحب إذن Android يمنع العرض أيضًا. يحتاج الجهاز خدمات Google Play. الإرسال المقبول لدى FCM لا يضمن أن النظام عرض الإشعار فورًا، ولا تصل الإشعارات إلى تطبيق أوقفه المستخدم بالقوة حتى يُفتح مجددًا.

عند صدور Release جديد يحمل ملف APK مرفوعًا بالكامل ووسمًا مثل `v0.1.3-preview.1`، ينشئ السيرفر إعلان تحديث واحدًا. التطبيق يتجاهل إعلان إصدار ليس أحدث من نسخته. الضغط يفتح `/mobile-updates` لتنزيل APK من موقعك دون كشف توكن GitHub. التثبيت بموافقة المستخدم فقط.

## بناء Android

ضع `google-services.json` في جذر `mobile-app`؛ الملف خاص بإعداد عميل Firebase وليس Service Account. ثم:

```bash
cd mobile-app
composer install
npm ci
npm run build
php artisan native:plugin:validate
php artisan native:install android
```

طبق patch الوسائط حسب README بعد إعادة توليد مشروع Android. اضبط `.env` باسم الحزمة `com.raddak.ballighha` و`STORY_API_URL` الصحيح، وارفع رقم الإصدار والبناء في كل نسخة. ابنِ ووقّع APK بنفس المفتاح الخاص بالإصدار المثبت حتى يُقبل كتحديث. لا تنسخ Service Account إلى هذا المجلد.

المرجعان: [FCM Android](https://firebase.google.com/docs/cloud-messaging/android/get-started)، و[FCM HTTP v1](https://firebase.google.com/docs/cloud-messaging/send/v1-api).

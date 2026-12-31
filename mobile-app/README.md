# Ballighha Mobile

Launcher name: **بلّغها**. The generated icon is `public/icon.png`. Version 0.1.2 (build 5) includes an app-owned Android FCM plugin, an opt-in notification switch, device-safe-area handling and immediate bottom-tab feedback. No paid NativePHP Firebase plugin is used. Server deployment is required for sending notifications; see [Firebase setup in Arabic](FIREBASE_SETUP_AR.md).

**لأغراض تعليمية وبحثية فقط.** لا نجيز أي استخدام مخالف للقانون أو مؤذٍ أو مزعج أو محرّم شرعًا. يُقدّم المشروع دون ضمانات، ولا نتحمل مسؤولية سوء الاستخدام في الحدود التي يسمح بها القانون. راجع [تنبيه الاستخدام](DISCLAIMER.md).

**Educational and research use only.** No unlawful, abusive, spam, or religiously prohibited (haram) use is authorized. Provided without warranty; responsibility for misuse is disclaimed to the extent permitted by law. Read [the usage disclaimer](DISCLAIMER.md).

NativePHP mobile client for the existing Ballighha service. The Blade/Alpine screens run inside a local PHP WebView. Account and story data stay on the server configured by `STORY_API_URL`; the app does not embed a gateway key or expose developer/API screens to users.

## Setup

Requirements: PHP 8.3+, Composer, Node.js, Android Studio with an Android SDK. For iOS builds, use macOS with Xcode.

```powershell
cd D:\Development\htdocs\WhaStatus\mobile-app
composer install
npm ci
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
npm run build
php artisan native:install android
.\scripts\apply-android-patch.ps1
php artisan native:run android
```

If `.env` already exists, keep it. Set `STORY_API_URL` to the HTTPS origin of the deployed Laravel site. Do not put API keys or server credentials in the mobile `.env`. `NATIVEPHP_APP_ID` must be unique for the final app.

The Android patch enables file selection and microphone permission for the local WebView, and increases the local upload cap to match the server's 100 MB video limit. `native:install` regenerates the Android project, so apply the patch again after every reinstall/upgrade. The patch targets `nativephp/mobile` 4.10.2; review it when upgrading that package.

To preview the responsive interface in a desktop browser, run `php artisan serve --host=127.0.0.1 --port=8105` and open `http://127.0.0.1:8105/login`. The NativePHP screen is `/home` on device; browser routes are the normal Laravel pages.

The server must remain online for login, WhatsApp connections, uploads, and scheduling. Scheduling itself continues to run on the server, not on the phone. Before packaging a release, set `APP_ENV=production`, `APP_DEBUG=false`, and a real `NATIVEPHP_APP_VERSION` in `.env`. A store build needs your own persistent signing key. Do not ship `storage/app/dev-signing.jks` or use its development password for production.

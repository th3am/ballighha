# Ballighha Mobile

Educational and research use only. See [the project disclaimer](../DISCLAIMER.md). Unlawful, abusive, and religiously prohibited uses are not authorized. This client connects to the Ballighha web backend, whose WhatsApp gateway depends on [ballighha-status-engine](https://github.com/th3am/ballighha-status-engine); the engine runs on the server, not on the phone.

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

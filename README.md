# Ballighha | بلّغها

Android notifications use the app-owned FCM plugin (no paid plugin required). Admin broadcasts: `/admin/mobile-notifications`. See [the Arabic deployment guide](DEPLOY_MOBILE_PUSH_AR.md) before deploying the new backend and APK.

Laravel website and NativePHP mobile application in one repository, powered by [ballighha-status-engine](https://github.com/th3am/ballighha-status-engine).

**لأغراض تعليمية وبحثية فقط.** لا نجيز أي استخدام مخالف للقانون أو مؤذٍ أو مزعج أو محرّم شرعًا. يُقدّم المشروع دون ضمانات، ولا نتحمل مسؤولية سوء الاستخدام في الحدود التي يسمح بها القانون. راجع [تنبيه الاستخدام](DISCLAIMER.md).

**Educational and research use only.** No unlawful, abusive, spam, or religiously prohibited (haram) use is authorized. Provided without warranty; responsibility for misuse is disclaimed to the extent permitted by law. Read [the usage disclaimer](DISCLAIMER.md).

## Projects

- Root: Laravel website, versioned API, Arabic dashboard, library and server-side scheduling.
- `whatsapp-story-api/`: Node.js gateway using the engine, pinned to a tested Git commit.
- `mobile-app/`: NativePHP mobile client using the Laravel API. The engine runs on the server, not on the phone.

## Setup

Install compatible PHP and extensions, Composer, Node.js 20+, Git and FFmpeg. Check each project's `composer.json` for requirements.

```bash
cp .env.example .env
composer install
php artisan key:generate
# Configure database and gateway settings before migrating.
php artisan migrate
php artisan storage:link
npm ci
npm run build
```

For an existing installation preserve APP_KEY, databases, uploads and gateway sessions. Do not regenerate the key or replace runtime data.

```bash
cd whatsapp-story-api
cp .env.example .env
npm ci
npm run typecheck
npm test
npm run build
npm start
```

Set a private gateway API key, match it in Laravel, and bind the gateway to loopback. Configure Laravel's gateway URL to match the port.

See [ENGINE_DEPLOYMENT.md](ENGINE_DEPLOYMENT.md) for aaPanel, PM2, scheduling and engine updates. See [mobile-app/README.md](mobile-app/README.md) for Android builds.

## Android Release

The existing Android test APK is attached to Releases. It is not a store-production build. Production distribution requires your own persistent private signing key. Never commit signing material.

## Security

This clean snapshot excludes `.env`, WhatsApp sessions, contacts, status history, uploaded media, databases, signing keys, dependencies, caches and the old Git history. Keep runtime data private and backed up. These exclusions are not a complete security audit.

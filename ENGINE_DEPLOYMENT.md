# Ballighha Status Engine

The Laravel website and NativePHP mobile client share the Laravel API. The Node.js gateway in `whatsapp-story-api` uses [ballighha-status-engine](https://github.com/th3am/ballighha-status-engine), pinned to a tested Git commit in `package.json` and `package-lock.json`. The dependency's local import alias is retained for source compatibility. Privacy metadata is part of the engine source; patch-package is no longer required.

Read [DISCLAIMER.md](DISCLAIMER.md) before use.

## Ubuntu / aaPanel

Back up `.env`, the database, uploaded media, and `whatsapp-story-api/sessions`, `auth`, and `data` before deployment. Never overwrite these directories with files from another installation.

Configure the site's document root as `<project>/public`. Install Laravel dependencies, configure `.env`, generate APP_KEY only on a new installation, run migrations, create the storage symlink, and ensure the PHP worker can write `storage` and `bootstrap/cache`.

With Node.js 20+ and Git installed:

```bash
cd /www/wwwroot/ballighha.raddak.com/whatsapp-story-api
npm ci
npm run build
pm2 restart ballighha-gateway --update-env
pm2 save
```

For the first start instead of restart:

```bash
pm2 start dist/index.js --name ballighha-gateway --cwd /www/wwwroot/ballighha.raddak.com/whatsapp-story-api
pm2 save
```

Keep the gateway bound to loopback and set Laravel's `WHATSAPP_GATEWAY_BASE_URL` and API key to match the gateway configuration. Run `php artisan config:clear` after changing the Laravel environment.

In aaPanel Cron, add a Shell Script task every minute, running as the website user, using the full path to the site's PHP binary:

```bash
cd /www/wwwroot/ballighha.raddak.com && /www/server/php/83/bin/php artisan schedule:run
```

Adjust the PHP binary to the installed compatible version. Use a supervised Laravel queue worker if the selected queue connection is asynchronous. Do not run duplicate schedulers or gateway processes against the same session directory.

## Engine updates

Edit and test the engine repository, build and commit `src` and `lib`, then push. Update the gateway dependency to that exact commit, run `npm install`, `npm run typecheck`, `npm test`, and `npm run build`, and commit the new lockfile. Deploy with `npm ci`. Do not silently follow an untested moving branch.

## Mobile

See `mobile-app/README.md`. Configure `STORY_API_URL` to the deployed web origin. The APK in Releases is the existing Android test build, not a store-production release; use a persistent private signing key for production. Never commit signing keys or credentials.

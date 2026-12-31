# Ballighha Android Push

App-owned NativePHP v4 plugin using the official Firebase Messaging Android SDK. Android only. It provides a narrow bridge for permission request, state and opt-in preference, plus an unexported FirebaseMessagingService for data notifications.

The build hook generates Firebase Android client resources from the mobile project's `google-services.json`. It never reads or embeds a service-account private key. The mobile Laravel app registers a token through the authenticated server API only after permission and explicit opt-in. Tokens refresh on app open; disabling notifications or signing out stops local display.

Server payloads contain string fields `title`, `body`, `campaign_id`, `kind`, and optionally `version` for updates. Update links use the compiled server origin, never an arbitrary URL from the payload. Android permission and opt-in are checked before display. Campaign IDs deduplicate retries.

Use the Android integration test workflow on an actual Google Play-enabled device. A successful FCM HTTP response is acceptance, not proof of display. Force-stopped apps cannot be brought back by a push until the user opens them again.

See the repository's `DISCLAIMER.md` for educational-use restrictions and `DEPLOY_MOBILE_PUSH_AR.md` for server setup.

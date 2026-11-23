# DeviceCare mobile

Flutter app for customers and staff (technicians + pickup agents), backed by the DeviceCare `/api/v1` API.

## Run

```bash
cd mobile
flutter pub get
flutter analyze
flutter test
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8899/api/v1
```

- Android emulator: `http://10.0.2.2:8899` reaches the host's Artisan server.
- iOS simulator: `http://127.0.0.1:8899/api/v1`.
- Physical device: use your computer's LAN IP and run the API with
  `php artisan serve --host=0.0.0.0 --port=8899`.
- Production builds: also pass `--dart-define=CASHFREE_PRODUCTION=true` when the Laravel side uses `CASHFREE_ENV=production`.

The API server is the Laravel app in the repository root. Start it with the
project's PHP wrapper:

```bash
cd public && ../bin/php -S 0.0.0.0:8899 -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Demo login: phone `9000000004`, OTP `123456` (local/testing only). Staff mode:
`9000000002` (technician) or `9000000003` (agent).

## Structure

```
lib/
  app.dart            Router (go_router) and the four-tab shell
  core/               Config, Dio client, secure storage, theme
  data/repository.dart Every API call in one place
  l10n/strings.dart   English + Hindi maps (parity checked in tests)
  models/             Product, cart, order, repair and profile models
  screens/            Home, catalogue, product, cart, checkout, orders,
                      repairs + booking, buyback, scrap, account, login,
                      notifications, staff/{jobs, visits, pickups}
  services/payments.dart  Razorpay SDK + Cashfree WebView checkout
  state/session.dart  Session (token, profile, locale, staff mode) providers
  widgets/            Shared UI (empty/error/loading, chips, formatting)
test/models_test.dart Model parsing + en/hi string parity
```

## Features

- English + Hindi toggle (persisted). Material date/locale delegates included.
- Phone OTP login with a Sanctum token in secure storage; 401 clears the session.
- Home quick actions, featured products, staff-mode entry.
- Catalogue with search and sorting, product detail, cart with coupons.
- Checkout with COD, Razorpay and Cashfree. Orders are created server-side; Razorpay returns a signature and Cashfree returns a payment id, both verified on the server before the order is marked paid.
- Repair booking with category → brand → model → service price list, service mode, address and pincode.
- Repair tracking timeline, orders with invoice download, notifications.
- Buyback estimate + pickup request, scrap rate card with quantities + pickup.
- Account: points, active counts, AMC contracts, saved addresses, language, sign out.
- Staff mode: assigned jobs (active/today), status transitions from the allowed list, photo capture/upload, timeline, AMC visits with check-in and customer OTP sign-off, scrap pickups with weighing and payout (UPI/bank/cash).

## Tests

`flutter test` runs `test/models_test.dart`, which covers model parsing (including missing/partial JSON) and asserts the Hindi map has every English key with a non-empty value.

`flutter analyze` is expected to be clean. This machine does not have the Flutter SDK, so neither command was executed here — see `BLOCKERS.md` B13 for exact build steps and the remaining store setup (bundle ids, signing, FCM/APNs).

## Android/iOS notes

- Android: add the `INTERNET` permission (already present in `AndroidManifest.xml`).
- Razorpay: the app receives the publishable key in the payment-init response; no key is stored in the app.
- Cashfree: hosted checkout runs in a WebView using the v3 JS SDK and reports the payment id back through a JavaScript channel.
- Push: register the FCM/APNs token with `POST /api/v1/me/devices`; server-side web push is VAPID env-gated.
- Align application/bundle ids and signing configs before publishing.

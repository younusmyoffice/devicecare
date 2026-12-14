# mydeviceservice API v1

Base URL: `/api/v1` · JSON in, JSON out · Bearer tokens via Laravel Sanctum.

> **Disabled by default.** The PWA is the app, so the JSON API ships switched off: set `API_ENABLED=true` in `.env` (config key `api.enabled`) to expose these routes. While it is off every `/api/v1/*` request returns `404`, exactly as if the route did not exist. The test suite sets `API_ENABLED=true` in `phpunit.xml`.

All money fields are objects: `{ "paise": 499900, "formatted": "₹4,999" }`. Never send or store rupees as decimals. Codes are prefixed by domain: `RPR-` repairs, `ORD-` orders, `SEL-` buyback requests, `SCR-` scrap pickups, `QTE-` business quotes.

Rate limits: 60 requests/minute per user or IP (`throttle:api`), 3 OTP requests/minute per phone. Exceeding a limit returns `429`.

Errors use Laravel's standard shape: `{ "message": "...", "errors": { "field": ["..."] } }` with `422` for validation, `401` for a missing/expired token and `403` for another customer's record.

## Authentication

OTP-based, no password. In `local`/`testing` the code is always `123456` and is returned as `debug_code`.

### POST /auth/otp

```json
{ "phone": "9876543210" }
```

`200` → `{ "message": "OTP sent to your mobile number.", "expires_in": 600, "debug_code": "123456" }`

### POST /auth/verify

```json
{ "phone": "9876543210", "code": "123456", "name": "Asha", "email": "asha@example.com", "referral_code": "DCAB12CD" }
```

`200`/`201` → `{ "token": "1|...", "token_type": "Bearer", "expires_at": "...", "user": { ... } }`

The token lasts 90 days. Send it as `Authorization: Bearer <token>`.

### POST /auth/logout

Deletes the current token. `200`.

## Catalog (public)

| Method | Path | Notes |
| --- | --- | --- |
| GET | `/catalog/categories` | Device categories with model counts |
| GET | `/catalog/brands?category_id=` | Active brands, optionally filtered |
| GET | `/catalog/models?category_id=&brand_id=&q=` | Up to 100 models with specs |
| GET | `/catalog/cities` | Active service cities |
| GET | `/repair/prices?device_model_id=&city_id=` | Service list priced for a model and city |
| GET | `/scrap/rates?city_id=` | City scrap rate card (`id`, `name`, `unit`, `rate`) |

## Products

### GET /products

Query: `brand` (slug), `condition` (`refurbished|second_hand|open_box`), `grade`, `min_price`, `max_price` (paise), `cpu`, `ram`, `storage`, `q`, `sort` (`price_asc|price_desc|newest|popular`), `per_page` (max 50). Paginated.

### GET /products/{slug}

Returns specs, battery health, warranty, price and MRP, photos, condition report and stock.

## Repairs

### POST /repair/bookings

```json
{
  "device_category_id": 1,
  "brand_id": 2,
  "device_model_id": 5,
  "service_ids": [1, 4],
  "service_mode": "doorstep",
  "customer_name": "Asha",
  "customer_phone": "9876543210",
  "address": { "line1": "12 MG Road", "city_id": 1, "pincode": "560001" },
  "slot_date": "2026-12-01",
  "time_slot_id": 2,
  "notes": "Screen flickers"
}
```

Works for guests and signed-in users. `201` returns the job with priced services and an initial timeline. Approval links are emailed/SMSed separately; the app cannot approve a quote with this token.

### GET /repair/bookings/{code}

Signed-in owner, or `?phone=9876543210` for the booking phone. Returns status, services, quote, totals and timeline.

### GET /repair/bookings

Signed-in customer's repairs, paginated.

## Buyback

### GET /buyback/models?category_id=&brand_id=

Models that have an active buyback price, with `base_prices[]` (`variant`, `max`, `floor`).

### POST /buyback/quote

```json
{ "device_model_id": 5, "answers": { "screen": 12, "battery": 18 } }
```

Returns `base`, `deductions[]`, `floor` and `estimate`. Answers map question keys to option IDs; prices never fall below the floor.

### POST /buyback/requests (auth)

Same fields plus `seller_name`, `seller_phone`, optional `seller_email`, `address`, `slot_date`, `time_slot_id`, `imei`. `201` with status `requested`.

### GET /me/buybacks · GET /me/buybacks/{code} · POST /me/buybacks/{code}/accept

List, detail and accept a final offer after inspection.

## Scrap

### POST /scrap/pickups

```json
{
  "customer_name": "Asha",
  "customer_phone": "9876543210",
  "city_id": 1,
  "address": { "line1": "9 Church Street", "pincode": "560001" },
  "items": { "3": 12.5, "7": 2 },
  "slot_date": "2026-12-02",
  "time_slot_id": 1
}
```

`items` maps scrap item IDs to estimated quantity (kg or pieces). Rates come from the city card; the response includes the estimated amount. `201`.

### GET /me/pickups · GET /me/pickups/{code} · GET /me/pickups/{code} (certificate_url once paid)

## Cart (auth)

| Method | Path | Body |
| --- | --- | --- |
| GET | `/cart` | — |
| POST | `/cart/items` | `{ "product_id": 4, "qty": 1 }` |
| PATCH | `/cart/items/{id}` | `{ "qty": 2 }` (0 removes) |
| DELETE | `/cart/items/{id}` | — |
| POST | `/cart/coupon` | `{ "code": "SAVE10" }` |
| DELETE | `/cart/coupon` | — |

Every response returns items, applied coupon and totals (subtotal, discount, tax, shipping, total).

## Orders (auth)

### POST /orders

```json
{
  "payment_method": "cod",
  "customer_name": "Asha",
  "customer_phone": "9876543210",
  "customer_email": "asha@example.com",
  "gstin": "29ABCDE1234F1Z5",
  "shipping_address": {
    "line1": "12 MG Road", "line2": "Flat 4", "city": "Bengaluru",
    "state": "Karnataka", "pincode": "560001", "phone": "9876543210"
  }
}
```

`payment_method` is `cod` or `razorpay`. COD is refused above the configured cap (₹30,000) with `422`.

For `razorpay` the response adds:

```json
"payment": { "gateway": "razorpay", "order_id": "order_...", "amount": { "paise": 499900, "formatted": "₹4,999" }, "currency": "INR", "key": "rzp_live_..." }
```

Complete checkout in the Razorpay SDK with that order ID, then confirm via the website's verification endpoint (the API does not accept unverified payment callbacks).

### GET /orders · GET /orders/{code}

Paginated history and a single order with items, addresses, courier/tracking and invoice URL.

## Tracking (public)

### GET /track/{code}

Accepts any code prefix. Returns `type` (`repair|order|buyback|scrap`), `status`, `status_label`, amount and a timeline where available. Unknown codes return `404`.

## Account (auth)

| Method | Path | Notes |
| --- | --- | --- |
| GET | `/me` | Profile, city, reward points, referral code |
| PATCH | `/me` | `name`, `email`, `company_name`, `gstin`, `city_id` |
| GET | `/me/summary` | Counts per domain plus referral link |
| GET | `/me/rewards` | Point balance and transactions |
| GET | `/me/addresses` | Saved addresses |
| POST | `/me/addresses` | Create (`name`, `phone`, `line1`, `city_id`, `pincode`, `is_default`) |
| DELETE | `/me/addresses/{id}` | Owner only |

## Payments (auth)

| Method | Path | Body | Notes |
| --- | --- | --- | --- |
| POST | `/orders/{code}/payments` | `gateway` (`razorpay`/`cashfree`, optional) | Creates/reuses a gateway order; returns `gateway_order_id`, `amount` (paise), `key` or `payment_session_id` |
| POST | `/orders/{code}/payments/verify` | `gateway`, `gateway_payment_id`, `signature` (Razorpay only) | Verifies server-side, then marks the order paid. Never trust a client-side success callback |

Cashfree verification fetches the payment from Cashfree and checks status `PAID` and amount ≥ order total. Fake gateway (local/testing only) auto-approves.

## Notifications, reviews and AMC (auth)

Push notifications on the web app use the VAPID web-push endpoints (`/push/key`, `/push/subscribe`), not this API. The mobile device-token endpoints were removed with the native app (Phase 10).

| Method | Path | Notes |
| --- | --- | --- |
| GET | `/me/notifications` | Paginated notification log (channel, template, subject, body, sent_at) |
| POST | `/reviews` | `product_slug`, `rating` 1–5, optional `title`/`comment`; stored unapproved for moderation |
| GET | `/me/amc` | AMC contracts with plan, dates, devices, amount and renewal URL |

## Staff mode (auth + staff role)

Technicians (`technician`), pickup agents (`pickup_agent`), store managers and admins can use these endpoints. Non-staff accounts receive `403`. Technicians only see jobs assigned to them; agents only see pickups assigned to them or still unassigned.

| Method | Path | Notes |
| --- | --- | --- |
| GET | `/staff/jobs?scope=active\|today` | Assigned repairs with customer, address snapshot, photos, timeline and `allowed_statuses` |
| GET | `/staff/jobs/{code}` | One job (assigned technician or admin only) |
| PATCH | `/staff/jobs/{code}/status` | `status` from `allowed_statuses`, optional `note`, `diagnosis`; validated against the repair state machine |
| POST | `/staff/jobs/{code}/photos` | Multipart `photos[]` (jpg/png/webp, 5 MB each, max 8) stored on the public disk |
| GET | `/staff/visits?open=1` | AMC visits assigned to the technician or unassigned |
| POST | `/staff/visits/{id}/check-in` | Issues the customer sign-off OTP and starts the visit |
| POST | `/staff/visits/{id}/complete` | `otp`, `checklist`, `notes`, `recommendations`, `signed_by` |
| GET | `/staff/pickups?open=1` | Scrap pickups for the agent |
| POST | `/staff/pickups/{code}/weigh` | `items[{id, qty, rate?}]` → final amount and weight |
| POST | `/staff/pickups/{code}/pay` | `method` (`upi`/`bank`/`cash`), `reference`, `beneficiary{name,vpa,account,ifsc,phone}`; goes through the configured payout driver |

## Local examples

```bash
curl -s localhost:8899/api/v1/catalog/categories | jq
curl -s "localhost:8899/api/v1/products?max_price=5000000&sort=price_asc" | jq '.data[0]'
TOKEN=$(curl -s -X POST localhost:8899/api/v1/auth/verify \
  -H 'Content-Type: application/json' \
  -d '{"phone":"9000000004","code":"123456"}' | jq -r .token)
curl -s localhost:8899/api/v1/me -H "Authorization: Bearer $TOKEN" | jq
```

## Versioning

Routes live under `/api/v1`; breaking changes ship as `/api/v2`. Additive fields may appear without a version bump. `api/v1` is covered by `tests/Feature/ApiV1Test.php`, `ApiExtrasTest`, `ApiStaffTest` and the `ApiGateTest` that asserts the 404 behaviour when `API_ENABLED=false`.

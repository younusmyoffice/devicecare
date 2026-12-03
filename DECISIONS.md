# DECISIONS

Architecture and product decisions, with the reasoning behind them. Newest broadly at the bottom.

## D1 — Single Laravel monolith with three Filament panels

**Decision:** One codebase, one database, one deployable, with `/admin`, `/technician` and `/agent` panels.

**Why:** Repair, retail, buyback and scrap share customers, devices, addresses, inventory and invoices. Splitting services would duplicate master data and transactions for a launch-stage business. Filament panels give role-specific back offices without a second frontend.

## D2 — Money as integer paise everywhere

**Decision:** No floats or decimals for money. `Money` handles parsing, formatting (Indian grouping) and words for invoices.

**Why:** Rupee rounding errors accumulate across discounts, GST splits and payouts. Indian digit grouping (lakh/crore) is not what `number_format` produces, and ext-intl is unavailable on the target machine, so a small formatter was written and unit-tested.

## D3 — Enums own labels, colours and transitions

**Decision:** Each status enum exposes `label()`, `color()` and `canTransitionTo()`. Services call the guard before writing.

**Why:** State rules (e.g. a repair cannot jump from booked to delivered) belong with the state definition. This keeps Filament badges, public timelines and services consistent, and makes invalid transitions a validation error rather than silent corruption.

## D4 — Codes via a locked settings sequence

**Decision:** `CodeGenerator::next('RPR')` increments `settings.sequence.RPR.YY` inside a transaction with `lockForUpdate()`.

**Why:** Human-readable codes (`RPR-26-000123`) are required by support and invoices. A dedicated sequence table was unnecessary; settings already exists and row locking makes it safe under concurrency.

## D5 — Fake gateways by default, real ones by config

**Decision:** `PaymentGateway` and `ShippingProvider` are container-bound. Local/test use deterministic fakes; production switches to Razorpay/Shiprocket when credentials exist.

**Why:** The whole order lifecycle must be testable without network access or keys. The fake mirrors Razorpay's order/signature/refund shapes so tests exercise the same code path.

## D6 — GST-inclusive retail pricing

**Decision:** Product prices include GST. Invoices extract tax (`total × 18/118`) and split CGST/SGST or IGST based on the shipping state versus `brand.state`.

**Why:** Indian D2C laptop pricing is quoted inclusive. Splitting after the fact matches how customers compare prices and keeps the storefront arithmetic simple.

## D7 — Buyback: base price minus itemised deductions, floored

**Decision:** A model has a base price and a floor. Questionnaire options deduct fixed amounts or percentages of base; the result never drops below the floor.

**Why:** Customers need a quote that moves predictably with condition, and the business needs a hard lower bound so a heavily damaged device is not over-quoted. Deductions are itemised in the estimate response.

## D8 — Quote approval is a signed link, not a login

**Decision:** Repair quotes are approved through `/repair/quote/{code}/{token}` with a 40-character token.

**Why:** Most repair customers are first-time, OTP-only users who should not have to sign in to approve a ₹4,000 screen. The token is per-job, unguessable and revocable by regenerating it.

## D9 — Cart is session-or-user, merged on login

**Decision:** Guests get a session-keyed cart; on OTP login the guest cart merges into the user's cart, capped by stock.

**Why:** Forcing login before adding to cart loses conversions, and a hard swap loses the guest's selection.

## D10 — Tests use a MySQL schema, not SQLite

**Decision:** `phpunit.xml` points at `devicecare_test` on MySQL.

**Why:** The spec prefers SQLite for tests, but this machine's PHP build has no `pdo_sqlite` (the compiled extension was never produced successfully). Rather than weaken tests or ship an unverifiable suite, the suite runs against MySQL with `RefreshDatabase`. This is recorded in `BLOCKERS.md`; on a normal PHP build, switching back to `:memory:` is a two-line change.

## D11 — Larastan relation and cast annotations in models

**Decision:** Every relation carries `@return BelongsTo<Related, $this>` (etc.) and every enum/date/int cast carries a matching `@property` annotation.

**Why:** Larastan cannot infer custom enum casts or relation generics on its own; without annotations it treats every relation as `Model` and every status as `string`, producing ~119 false errors. With them, level 5 is clean and the annotations double as IDE help. One rule (`nullsafe.neverNull`) is ignored in `phpstan.neon` because it misfires on nullable relation properties that Larastan types non-null.

## D12 — Technician and agent panels scope queries, not just menus

**Decision:** `getEloquentQuery()` on the technician repair resource and the agent buyback/scrap resources filters by the signed-in user's assignment.

**Why:** Hiding navigation is not access control. A technician must not be able to open another technician's job by guessing an ID.

## D13 — Placeholder-first imagery

**Decision:** Product and blog imagery is optional; views render branded placeholders when no file exists.

**Why:** The storefront must look finished without licensed photography, and uploading binaries is not part of the build. Real photos can be added through Filament/media library later without template changes.

## D19 — Production-readiness choices

**Decision:** Dashboard widgets render eagerly (`$isLazyLoaded = false`); panel tables and infolists display related labels; the built-in dev server must be started through `./bin/php` so the child process inherits `intl`; production boot refuses fake payment/SMS/WhatsApp/shipping drivers.

**Why:** Filament 4's lazy schema placeholders depend on published JS that was missing locally, so eager widgets guarantee a usable dashboard; raw ids and unstyled panels were the visual breaks found in manual QA; failing fast beats silently taking live payments through a fake gateway.

## D20 — Staff mode is an API surface, not a second app

**Decision:** Technicians, pickup agents and administrators use `/api/v1/staff/*` from the same Flutter app (staff mode is shown when the profile type/roles allow it). Every query is scoped in the controller: technicians see assigned repairs, agents see assigned or unassigned pickups, administrators see everything; customers and non-assigned staff get 403. Status changes go through `RepairService::transition`, so the same state machine guards the web, panel and mobile paths.

**Why:** A separate staff app doubles the release surface for a small field team. Scoping in controllers rather than only in the UI mirrors D12 and keeps IDOR regressions covered by `ApiStaffTest`.

## D21 — Mobile payments stay server-authoritative

**Decision:** The app never trusts a checkout success callback. Razorpay returns `payment_id` + signature and Cashfree returns a payment id; both are posted to `/orders/{code}/payments/verify`, which re-verifies Razorpay's signature or fetches the Cashfree payment before marking the order paid. Orders can be created with `payment_method` `razorpay`, `cashfree` or `cod`, and the init endpoint returns the gateway order id/key or the Cashfree `payment_session_id`.

**Why:** Client callbacks are spoofable. Keeping verification in one server method means web, API and mobile share the same trust boundary.

## D22 — Performance work without a Lighthouse claim

**Decision:** Ship the structural performance work (indexes verified against every hot query, 10-minute product cache, image `loading`/`decoding`/dimensions) but do not claim Lighthouse scores that were not measured. `preventLazyLoading` stays off globally because Filament panels intentionally lazy-load relations and tests would fail on framework code; N+1s in the storefront/API are instead covered by explicit eager loads and the response-time expectations in feature tests.

**Why:** An unmeasured score is worse than an honest gap. The measurement command is documented in README and BLOCKERS for whoever has Lighthouse available.

## D23 — The PWA is the app; the API is opt-in

**Decision:** The native Flutter app was deleted in Phase 10. The site itself installs as a PWA (Android install prompt, iOS Add to Home Screen, desktop) with a public-shell-only service worker; the technician and agent panels get their own manifests, `start_url` and a network-only service worker so installability never costs panel privacy. `/api/v1` stays in the codebase but is gated by `api.enabled` (`API_ENABLED`, default `false`) and returns `404` while off.

**Why:** One deployable, one design system and instant updates beat maintaining a Flutter release pipeline for a small field team, and the repair/shop/buyback flows already work well in a mobile browser. The API is still useful for integrations and future clients, but an unused public surface is attack surface, so it is off unless explicitly enabled. The 404 (not 403) keeps a disabled API indistinguishable from a missing route.

## D24 — Accessible headings and contrast

**Decision:** Removed the global `text-slate-900` from the `h1–h4` base rule so headings inherit their section's colour (white on dark heroes, slate-800 in body copy), and replaced low-contrast utilities used on tinted/dark surfaces (`text-white/50`, `text-slate-400` on white) with AA-passing equivalents. The cart link now exposes a visually-hidden label and hides its count badge from the accessibility tree.

**Why:** The base rule forced dark headings on branded hero sections, which was both a real visual bug and the source of every `color-contrast`/`aria-prohibited-attr` failure axe-core found. Wiring axe into `tests/e2e/a11y.spec.ts` makes regressions fail the suite in both viewports.

### Repair part allocation and inventory movements
New adjustments use signed quantities. Repair allocation writes a negative stock movement and the repair-part row in one transaction. A conditional database update checks the current balance when consuming stock, so a stale screen cannot reserve the last unit twice.

### Assistant foundation
Use the official Anthropic PHP SDK and inject a scripted client in tests. Keep the key in environment configuration. Store configurable token rates as integer paise per million tokens and round provider turns up to whole paise. Live requests require configured rates and a positive daily budget. Serialize billable turns using a shared cache lock to avoid concurrent spend checks racing. A single provider response can cross the budget before actual usage is known. The next round checks recorded spend again.

Support verification uses a session-bound form. The model can request verification status, while the form sends and confirms the support OTP directly. Assistant writes serialize on the conversation row and store a receipt in the same transaction as the business record so retries return its original code.

The chat launcher opens a same-origin Livewire frame inside a native modal dialog. Its initial markup keeps the frame inside an inert template, so ordinary page views keep their existing script and network costs. Customer chat documents are excluded from the PWA navigation cache.

Laptop catalog filters now navigate with URL query parameters. The listing can render and filter products without initializing the Livewire runtime; the support frame and other interactive workflows continue using it.

Chat handoff uses the ticket as the source of staff replies and keeps the transcript on its conversation. While the support frame is open and visible, it polls public messages every eight seconds. Closing the frame stops polling. The ticket’s business-hours response deadline supplies the estimate shown before the first reply.

Customer 360 calculates lifetime value in paise from paid order and repair totals plus successful AMC payments. The activity backfill imports creation events for existing records, using a stable source key. Later status transitions retain their own history. Abandoned carts require a customer opt-in on My profile. Customer merges move operational history in a transaction, revoke the retired account's sessions and tokens, and retain an audit entry.

Service dashboards apply dates to ticket creation, chat starts, message timestamps and lead creation. Repeat rate uses paid buyers in the selected period. Lifetime value and segment sizes refer to customers acquired in that period. The visit funnel uses a random visit identifier in the session and counts a booking only after a chat in the same session. The intent report uses the first tool called as a proxy for intent.

The support review queue reads a masked analytics field. Existing messages are backfilled, and message edits refresh that field. Retention uses the age of both the record and its messages. Open tickets retain their chat history. Account export omits staff notes, and account deletion clears customer links and free text from support history.

Live evaluations use synthetic prompts and fixture tool responses. They measure assistant routing and final replies without creating support tickets, contacting customers or reading operational records. The command refuses to run in CI or automated tests. The report records case identifiers and timings without copying transcripts.

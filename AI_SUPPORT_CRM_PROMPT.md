# DeviceCare — Build Prompt: AI Assistant, Support Desk & CRM (run non-stop)

You are a senior Laravel engineer. DeviceCare is a finished, tested Laravel 12 / Livewire 3 / Filament app: repairs, refurbished laptop shop, buyback, e-waste pickup and AMC, with Admin / Technician / Agent panels and a PWA. `FINAL_REPORT.md` shows the gates are green.

Your job is to build everything in **`AI_SUPPORT_CRM_PLAN.md`** (read it first; it is the spec), end to end with tests. Don't stop until every phase is `[x]` in `PROGRESS.md` or recorded in `BLOCKERS.md`.

---

## 0. Rules (always)

- Root: `/Applications/XAMPP/xamppfiles/htdocs/scrap`. First read `AI_SUPPORT_CRM_PLAN.md`, `PROGRESS.md`, `BLOCKERS.md`, `README.md`, `DECISIONS.md`, `AGENTS.md`.
- PHP: **`./bin/php` only**. Run tests with `./bin/php vendor/bin/pest`, and run Composer through `./bin/php`. Test DB is MySQL `devicecare_test`.
- Money is integer **paise**. AI costs are also stored in paise, or as micro-USD integers converted with a setting.
- **Don't stop to ask.** Anything that needs a human (Anthropic key, WhatsApp/email credentials, SLA targets) goes in `BLOCKERS.md` with a safe default and a fake driver.
- Never weaken or skip a test to make it pass. Every bug fixed gets a test.
- Never commit secrets. `ANTHROPIC_API_KEY` lives only in `.env` (add it to `.env.example` empty). Never log API keys, OTPs or full phone numbers.
- **No real Anthropic API calls in tests or CI.** Bind an `AiClient` interface with a `FakeAiClient` that returns scripted responses (text, tool_use, refusal, max_tokens, error). The real client is used only when `AI_DRIVER=anthropic`. The fake driver must be impossible in production unless the assistant is disabled; extend `ProductionReadinessTest`.
- Keep existing behaviour working: all existing tests, E2E, Lighthouse and axe stay green. The widget must not drop any Lighthouse score below its current target.
- Record each design decision in `DECISIONS.md`.
- Commit one conventional commit per phase, only when all gates pass:
  ```
  ./bin/php vendor/bin/pest
  ./bin/php vendor/bin/pint --test
  ./bin/php -d memory_limit=1G vendor/bin/phpstan analyse
  npm run build
  npm run test:e2e
  npm run lighthouse
  ```

## Claude API usage (follow exactly; don't guess the SDK)

- Install: `./bin/php composer.phar require "anthropic-ai/sdk"` (or the project's composer). Client: `new \Anthropic\Client()`, which reads `ANTHROPIC_API_KEY` from the environment. Pass the key from `config('ai.api_key')` explicitly if the SDK supports it.
- **Before writing SDK code, read the official PHP SDK README and examples** (github.com/anthropics/anthropic-sdk-php). Use the real class and method names from there. The PHP SDK uses **camelCase named arguments** (`maxTokens`, `outputConfig`, `cacheControl`). Copy nested array keys exactly as documented.
- Model from config: default `claude-opus-5-5` (exact string, no date suffix). Admin can change it (for example to `claude-haiku-5-5`).
- On `claude-opus-5-5`:
  - Thinking is always on and can't be disabled. **Omit `thinking`** and control depth with `outputConfig: ['effort' => 'low']` (setting; chat default `low`).
  - **Don't use forced `tool_choice` (`any`/`tool`)**: it returns 400. Use `auto` and set `strict: true` on each tool schema (`additionalProperties: false`, all fields `required`).
  - **No assistant prefill.**
- Always check `stopReason` before reading content: handle `tool_use` (run the tools and loop), `end_turn`, `max_tokens` (friendly message), and `refusal` (friendly message + offer human handoff; log `stopDetails.category`).
- Enable the server-side **refusal fallback** (beta `server-side-fallback-2026-07-01`, `fallbacks: 'default'`) behind a config flag that defaults to on. If the PHP SDK version doesn't support it, record that in BLOCKERS and skip it.
- **Prompt caching:** tools are listed in a fixed, sorted order and the system prompt is frozen text with `cacheControl ['type' => 'ephemeral']` on its last block. Put volatile data (date, customer name, verification state) in the latest user turn or after the cache point, never in the cached system text. Store `usage.cacheReadInputTokens` per message and show the cache hit rate on the AI dashboard.
- Tool loop: execute every `tool_use` block in the response and return **all** `tool_result` blocks in one user message. A failing tool returns `is_error: true` with a short safe message. Cap tool rounds at 6 per user message. Parse tool input as JSON and validate it against the schema in PHP before running it.
- `maxTokens` around 2000 for chat replies. Timeout 30 s with 2 retries. Catch the SDK's typed exceptions in order: rate limit, then API status, then connection. Never match on error strings.
- Record per message: model, input, output and cache-read tokens, cost, latency, stop reason, and the tools called.

---

## Phase 0: Close the leftovers (small)

- P11.3: review `storage/screenshots/` images and fix any visible issues.
- P11.1: run a literal `git clone` install in a scratch directory outside the repo, and make the README match.
- Apply the oversell-safe pattern (atomic conditional decrement inside the transaction) to **repair Part stock** and **StockMovement adjustments**, with tests.
- P12.9 coverage stays a blocker (no coverage driver); leave it recorded.

## Phase 1: AI foundation

- `config/ai.php` (driver, api_key, model, effort, max_tokens, max_tool_rounds, daily_budget_paise, per_conversation_message_limit, fallbacks_enabled, enabled), all overridable from a Filament **AI Settings** page stored in `settings`.
- Migrations and models:
  - `ai_conversations`: uuid, user_id nullable, session_id, channel, locale, status active/handed_off/closed, verified_phone_hash, verified_until, ticket_id, total tokens/cost, rating
  - `ai_messages`: conversation_id, role, content JSON, tool_calls JSON, tokens, cache_read_tokens, cost, latency_ms, model, stop_reason, feedback
  - Add indexes.
- `AiClient` interface, `AnthropicAiClient` (real) and `FakeAiClient` (scripted).
- `AssistantService::reply(Conversation, string $message): AssistantReply`. It runs the tool loop, enforces the budget, message cap and kill switch, records usage, and handles every stop reason.
- System prompt file `resources/prompts/assistant.md`. Its scope, safety and handoff rules are in the plan §3A. Write it as clear, direct instructions without shouting. It must say:
  - use tools for any price, status or availability
  - never ask for card, bank, OTP-for-payment or password details
  - reply in the user's language (English, Hindi or Hinglish)
  - keep answers short, with links to the relevant page
- Rate limiter `ai-chat` (20 per minute per IP + user) and a daily budget guard that switches to "assistant busy" mode.
- Tests:
  - the service with the fake client: text reply, a single tool round, multiple tools in parallel, the tool-round cap
  - every stop reason
  - API error fallback, budget exceeded, kill switch, rate limit
  - usage recording, and the cached system prompt staying byte-identical across requests (no dynamic data)

## Phase 2: Tools (in `app/Services/Ai/Tools`, one class each, using existing Services)

Build all the tools listed in plan §3A: `search_help`, `check_pincode`, `repair_price_estimate`, `scrap_rates`, `buyback_estimate`, `product_search`, `verify_customer` (send and confirm OTP through `OtpService`, purpose `support`; add this enum case), `track_repair`, `track_order`, `track_pickup`, `track_buyback`, `request_callback`, `create_pickup_request`, `create_ticket`, `handoff_to_human`.

- **Authorisation lives in the tool:**
  - A signed-in user sees only their own records (reuse the policies).
  - A guest needs `verify_customer` to pass for the phone on the record, valid for 30 minutes, stored hashed on the conversation.
  - A code with the wrong phone gets a generic "couldn't find that" answer. Never reveal whether a code exists.
- Results are minimal and safe: status, dates, next step, a link. Never addresses, full phone numbers, payment IDs or internal notes.
- Write tools are rate-limited, idempotent per conversation, and return the created code.
- Tests for each tool: happy path, invalid input, unauthorised access (another customer's code, unverified guest, expired verification), plus prompt-injection scenarios using the fake client issuing malicious tool calls (they must be refused).

## Phase 3: Chat widget

- Livewire `Chat/Widget` included in the site layout and the account layout. It has a floating button, a panel, message list, input, quick-reply chips, typing indicator, consent line, "Talk to a person" button, thumbs up/down per answer, and a conversation rating at the end.
- Rendering:
  - Lazy-load the widget, with no JS or network cost until it's opened, so Lighthouse is protected.
  - The PWA works, the panel is full-screen on mobile, it's keyboard accessible, the focus trap closes on Esc, and axe is clean.
  - Assistant text is rendered as escaped plain text with safe auto-links (no raw HTML from the model).
- Signed-in users resume their conversation, and guests resume theirs by session. Account page "My chats" lists past transcripts.
- Hindi: every widget string goes through `__()` and `HindiCoverageTest` stays at 100%.
- E2E (fake AI driver in the E2E env) covers:
  - open the widget and ask a price
  - track a repair as a guest with verification
  - a signed-in customer tracks an order
  - hand off to a person, creating a ticket
  - the Hindi conversation
  - mobile layout

## Phase 4: Support desk

- Migrations and models:
  - `tickets`, `ticket_messages`, `canned_replies` and `sla_policies`, as in plan §3B
  - `TicketStatus` and `TicketPriority` enums with a transition map, added to `StateMachineTest`
- Ticket codes come from `CodeGenerator` (`TKT-…`).
- `TicketService`: create from chat, contact form, email or WhatsApp; assign; reply (public reply or internal note); change status; link a record; merge; compute SLA due times from the policy and business hours; mark breaches.
- Inbound channels through a driver interface. Email (IMAP or webhook) and WhatsApp are fake drivers until there are credentials (BLOCKERS). The existing `ContactController` now also creates a ticket.
- Filament Admin "Support" group:
  - ticket resource with the Mine / Unassigned / Overdue / All tabs
  - a view page with the conversation, AI transcript and customer side panel
  - actions: assign, status, priority, canned reply, internal note, link record, merge
  - canned replies CRUD and SLA policies CRUD
- New role `support_agent`. Add it to `PermissionMatrixTest` and `PanelAccessTest`.
- Customer account "My tickets": list, view, reply, close, and CSAT 1–5 after resolution.
- Notifications through the existing `NotificationService` and templates: customer on reply or resolution, staff on new, assigned or overdue tickets.
- Scheduled command `tickets:check-sla` (every 5 minutes) flags breaches and notifies.
- Tests: CRUD, every transition, SLA calculation (business hours, weekends), notifications, permissions, isolation (customers only see their own tickets), and E2E for an agent replying and a customer seeing the reply.

## Phase 5: AI ↔ support handoff

- `handoff_to_human` and the "Talk to a person" button create a ticket with the full transcript and the detected category and priority, and mark the conversation `handed_off`. The AI stops replying in that conversation.
- During business hours staff can reply in the ticket and the reply appears in the chat widget (polling every 5–10 s while open). Outside hours, show the expected reply time.
- Auto-handoff rules from plan §2: angry or complaint wording, a refund or legal request, 2 failed answers, or an explicit request. Test each one with the fake client.

## Phase 6: CRM / Customer 360

- Filament `Customers` resource (users with the customer types). The 360° view page has:
  - a header with key facts and the lifetime value (sum of paid orders, repairs and AMC in paise), with tags and consent flags
  - tabs for repairs, orders, buybacks, pickups, AMC, payments, rewards, tickets, chats, notifications and addresses
  - a **unified activity timeline**
- `customer_activities` table filled by model observers or events on every important change (booking, payment, status change, ticket, chat, notification sent, login, review). Backfill command `crm:backfill-activities` for existing data.
- Tags (many-to-many) and saved **segments** (stored filter definitions) with CSV export.
- `leads` with stages new / contacted / qualified / won / lost, created automatically from Enquiries, BusinessQuotes, PartnerApplications, unconverted AI chats that left contact details, and abandoned carts older than 24 h with consent. Each lead has an owner, a follow-up date, notes and a conversion link. Shown as a Kanban-style or table view.
- Notes and follow-up tasks on customers and leads, with due-date reminders on the staff dashboard.
- Merge duplicate customers (same phone or email): move every related record, write an audit log entry, and make it super_admin only.
- Tests: the timeline is written for each event type, LTV maths, segments filter correctly, lead auto-creation, the merge moves everything, and permissions.

## Phase 7: Dashboards

Build the Filament widgets and pages from plan §4D: Support, AI and CRM metrics, each with date-range and city filters and CSV export. Test every number against seeded known data. Add an "AI review" page listing thumbs-down answers and refusals for staff to inspect.

## Phase 8: Privacy & retention

- The widget consent notice links to the privacy page. Update the privacy page text and flag it for legal review.
- Mask PII in stored transcripts used for analytics: phone becomes the last 4 digits, and emails are masked. The full text stays only on the conversation, which is limited to staff with permission.
- `ai:prune` and `tickets:prune` delete records past their retention period (setting, default 180 days for chats).
- Account data export includes chats, tickets and activities. Account deletion anonymises them.
- Tests for masking, pruning, export and deletion.

## Phase 9: Evals, docs, deploy

- `tests/ai-evals/cases.json`: about 40 cases in English, Hindi and Hinglish, covering price, track, verify, scrap, buyback, product search, out-of-scope, prompt injection and handoff triggers. Each case has the expected tool or handoff and must-not-contain rules.
- Command `ai:eval` runs the cases against the real API (only when `ANTHROPIC_API_KEY` is set), prints pass rate, cost and latency, and writes `storage/ai-evals/report.json`. **Don't run it in CI.** Document it in README.
- Update `README`, `ADMIN_GUIDE` (AI settings, budget, kill switch, support desk, CRM), `STAFF_GUIDE` (support agent workflow), `GO_LIVE` (Anthropic key, budget, WhatsApp and email inbound, SLA), `PROGRESS` and `DECISIONS`.
- Redeploy staging with `AI_DRIVER=fake` unless a key is provided, then smoke-test the widget, tickets and Customer 360.
- Run `composer run build-release`.
- Write a final report in `FINAL_REPORT.md` (new section): what was built, test counts, E2E results, Lighthouse and axe, eval results if run, open blockers.

---

**Start with Phase 0, then Phases 1 → 9 in order. Don't stop and don't ask. Record blockers and keep going until everything is done.**

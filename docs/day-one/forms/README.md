# Owner intake files

These three files collect the business inputs that engineering cannot supply. Everything else is built. Do not paste passwords, API keys or private keys into any of them.

| File | Owner supplies | Applied by |
| --- | --- | --- |
| [inventory.csv](inventory.csv) | Counted, tested stock and final selling terms per SKU | `catalog:validate-inventory`, then Admin → Bulk data |
| [business-details.xlsx](business-details.xlsx) | Identity, charges, providers, rates, coverage, slots, support | Admin settings and bulk data, plus non-secret `.env` values |
| [policy-decisions.csv](policy-decisions.csv) | Accept/Amend/Defer for the eight legal pages | Admin → Pages, gated by legal review |

## inventory.csv

Columns: `sku,title,slug,brand,condition,grade,cpu,ram,storage,screen_size,qty,price_inr,mrp_inr,warranty_months,photos,is_active,notes`.

- `qty` is the **counted sellable quantity**, not a source-listing count. Every row ships with `is_active=0` and the staging catalog quantity as a proposal. Replace it after the physical count.
- `price_inr` and `mrp_inr` are rupees, GST inclusive. The validator converts them to the paise integers the importer expects.
- `condition` is one of `refurbished`, `second_hand`, `open_box`, `new`. `grade` is `A+`, `A`, `B`, `C` or `unassessed`.
- `photos` is a semicolon-separated list of file names. Each name must start with the SKU, for example `DCL-FM15IN2N_front.jpg`. Photos are attached through **Admin → Bulk product photos**, not through this CSV, so leave the product importer's photo field alone until those files exist.
- `is_active` must stay `0` until the row is approved with a counted quantity, tested condition and approved photos.

Validate the unmodified file:

```sh
./bin/php artisan catalog:validate-inventory
```

The command checks required fields, allowed conditions and grades, brand existence, non-negative quantities and SKU-prefixed photo names. It then dry-runs the rows through the real product importer, so it catches the same errors the admin import would. Missing photos and zero-stock rows are warnings, not errors.

After the owner returns the file:

```sh
./bin/php artisan catalog:validate-inventory --write
```

`--write` validates and writes a paise-based importer CSV to `storage/app/private/imports/products-approval-*.csv`. Upload that file at **Admin → Bulk data → Products** and keep the dry-run report. Only after written stock approval, set `is_active=1` for approved rows and re-run:

```sh
./bin/php artisan catalog:validate-inventory --import
```

`--import` updates existing SKUs by `sku`; it does not delete products. Photo files go to **Admin → Bulk product photos** and are matched by the SKU prefix. Do not use imported source-listing images as unit photos.

## business-details.xlsx

Read **Read me** first, then complete these sheets:

| Sheet | What it decides |
| --- | --- |
| Sign-off | Approval for each block, approver and effective date |
| Identity | Legal entity, GSTIN, address, contacts, invoice prefix, inspection fee, quote validity, returns, shipping, COD, hours, grievance officer, recycler |
| Providers | Which payment, payout, mail, OTP/SMS, WhatsApp, courier, AI, backup and monitoring services go live, with a secret-store reference only |
| Repair rates | Base and model-range prices plus warranty days |
| Buyback models | Base and floor price per model and variant |
| Buyback deductions | Condition questions, options and deduction amounts |
| Scrap rates | Per-item, per-city rates and effective date |
| AMC plans | Price, minimum devices, visits, discounts, response and loaner terms |
| Coverage | City premises, pincodes, service flags, working days, cut-off and lead time |
| Slots | Capacity for each city and slot template |
| Support | Response targets, escalation, roster, retention and AI budget |

Everything marked `Pending` or in `[BRACKETS]` needs an answer. Once returned, the agent applies it in this order:

1. **Identity and support** — Admin settings, invoice templates, contact and policy copy. Non-secret values go to `.env`; the agent records the mapping in `docs/PRODUCTION-PLAN.md`.
2. **Providers** — config and `.env` keys are set to the chosen providers. Credentials are entered directly on the server or in the secret store named by the owner; they are never committed or pasted into this workbook.
3. **Rates and plans** — exported as bulk-data CSVs for services, service prices, buyback base prices, scrap rates, cities, areas, pincodes and time slots, dry-run first, then imported after sign-off.
4. **Coverage and slots** — applied with the same bulk import and checked against the booking form.

If any value changes after import, record a new effective date; do not silently overwrite an approved rate.

Rebuild the workbook from its source with:

```sh
./bin/php docs/day-one/forms/build-workbook.php
```

The script reads only values already recorded in `docs/day-one/*.md` and adds placeholders; it does not invent business facts.

## policy-decisions.csv

One row per page. `decision` is **Accept proposal**, **Amend** or **Defer**. Use `notes` for replacement wording or exceptions; quote the affected clause. The `staging_body_sha256` column identifies the exact staging text reviewed, so a later edit invalidates the decision.

The agent applies decisions as follows:

- **Accept proposal** — update the Filament page with the draft text from the legal pack, record reviewer and effective date, and clear the legal-review flag only when a named legal reviewer has signed off.
- **Amend** — apply the owner's wording, keep the flag set, and return the amended text to the legal reviewer.
- **Defer** — leave the page and its flag unchanged; the page stays out of any launch claim that depends on it.

The `/privacy-policy` page currently has the application review flag set. The other seven do not, but still need a recorded decision. No page becomes legally approved by this CSV alone.

## Secrets and trial credentials

Trial account credentials for `docs/STAFF-TRIAL.md` belong in the staging secret store, never in these files or git. The expected storage location is recorded in that document.

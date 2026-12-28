# Configure a local instance

| Keys | Local behavior |
| --- | --- |
| APP_ENV, APP_KEY, APP_DEBUG | Use local, one generated key per environment and debug only on a private workstation. Never expose exception pages. |
| DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE | mysql via loopback for native PHP. Compose uses the internal db service. Keep DB_URL and DB_SOCKET unset. |
| FEATURE_SHOP, FEATURE_BUYBACK, FEATURE_SCRAP | Enable individually with true to see the optional journeys. Native defaults hide them. |
| FEATURE_REPAIRS, FEATURE_MOBILE_REPAIR, FEATURE_DOORSTEP_REPAIR, FEATURE_AMC | Control service routes and modes. Maintain matching categories, areas and service prices. |
| OTP_DRIVER, MAIL_MAILER, SHIPPING_DRIVER | log for local evaluation. Keep generated logs private. |
| PAYMENT_MODE, PAYOUT_DRIVER, AI_ENABLED | fake, manual, false. Leave provider credentials blank. |
| API_ENABLED | false until a local API test is needed. |
| BRAND_NAME, BRAND_EMAIL, BRAND_PHONE, BRAND_ADDRESS | Review config/brand.php and database settings. Existing operator defaults and legal text need replacement for another business. |

After editing run `./bin/php artisan config:clear` and restart the server and workers. Compose supplies its own environment. No host .env is copied.

## Try a fictional repair shop

Before the first native seed set APP_NAME and BRAND_NAME to "Maple Repairs". Use the fictional contacts in [.env.example](../../.env.example) and set BUSINESS_GST_REGISTERED=false for this example. Use a private throwaway database. For Compose export DEMO_SHOP_NAME="Maple Repairs" before setup and keep it exported when restarting. The seed stores the name and title. The storefront substitutes the name for the operator logo. Already seeded database settings take precedence. Do not reseed an existing shop.

This is a single-shop application. It uses INR and integer paise, Indian GST rules, a fixed repair warranty rule in app/Support/RepairWarranty.php and Indian pickup PINs. Currency conversion, arbitrary tax rules and automatic replacement of every operator reference are unsupported. Review all CMS pages, templates, PWA icons and policies before using another identity. Keep the project name DeviceCare distinct from the example shop.

- Set APP_TIMEZONE and APP_LOCALE before starting workers. Verify appointment times, scheduler times and date boundaries. Public languages are English and Hindi.
- Review categories and prices in the admin service resources. Check [service coverage](../SERVICE-AREA.md) before changing pickup settings. Review [staff authority](../STAFF-AUTHORITY.md) when assigning technicians.
- Inspect seeded notification templates and log-only output locally. Never use demo identities with live delivery. Keep real payments disabled. See [business workflows](../architecture/business-workflows.md).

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

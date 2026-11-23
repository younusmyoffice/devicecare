# DeviceCare

DeviceCare is a repair, refurbished-laptop retail, buyback and e-waste recycling platform for India. It runs four connected businesses on one Laravel monolith:

1. **Repair** — model-wise priced repairs with doorstep pickup, quote approval and warranty tracking.
2. **Shop** — refurbished and second-hand laptops with condition reports, GST invoicing and delivery.
3. **Buyback** — instant online estimate via a condition questionnaire, doorstep inspection and payout.
4. **E-waste** — rate-card-driven scrap pickups, instant payout and recycling / data-destruction certificates.

The backend ships three Filament panels (`/admin`, `/technician`, `/agent`) and a public Blade + Livewire 3 storefront.

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 12, PHP 8.3 |
| UI | Blade, Livewire 3, Alpine, Tailwind CSS 4 |
| Admin | Filament 4 (three panels, role-gated) |
| Auth | Phone + OTP (session), Sanctum for API tokens |
| Permissions | spatie/laravel-permission |
| Media / audit | spatie/medialibrary, spatie/activitylog |
| PDF | barryvdh/laravel-dompdf |
| Payments | Razorpay (fake gateway in local/test) |
| Shipping | Shiprocket (fake provider in local/test) |
| Tests | Pest 3 + PHPUnit 11 |
| Static analysis | Larastan / PHPStan level 5 |
| Style | Laravel Pint |

Money is stored **only** as integer paise. Formatting uses `App\Support\Money` (Indian lakh/crore grouping, no ext-intl dependency).

## Requirements

- PHP 8.3 with `pdo_mysql`, `mbstring`, `openssl`, `xml`, `curl`, `intl`, `dom`, `fileinfo`
- MySQL 8 / MariaDB 10.6+
- Node 20+ and npm
- Composer 2

## Local setup (this machine)

PHP on this Mac is installed through MacPorts and lacks `intl`, `iconv`, `exif` and `pdo_sqlite`. Those extensions were compiled into `.php-ext/` and are loaded by the `bin/php` wrapper. **Use `./bin/php` for every PHP, Composer and Artisan command here.**

```bash
# dependencies
./bin/php composer.phar install
npm install

# environment
cp .env.example .env
./bin/php artisan key:generate

# database (MySQL via XAMPP)
/Applications/XAMPP/xamppfiles/bin/mysql -u root -e "CREATE DATABASE devicecare CHARACTER SET utf8mb4"
./bin/php artisan migrate:fresh --seed

# storage + assets
./bin/php artisan storage:link
npm run build

# serve
./bin/php artisan serve --port=8899
```

On a machine with a normal PHP build, replace `./bin/php` and `./bin/php composer.phar` with `php` and `composer`.

## Demo accounts

All demo users have the password `password`; the storefront signs in by OTP, which is `123456` in local mode.

| Role | Phone | Panel |
| --- | --- | --- |
| Admin | 9000000001 | `/admin` |
| Technician | 9000000002 | `/technician` |
| Agent | 9000000003 | `/agent` |
| Customer | 9000000004 | storefront |

## Tests and quality gates

```bash
./bin/php vendor/bin/pest     # Pest suite (62 tests) — see note below
php artisan test              # only on a PHP build with intl
./vendor/bin/pint --test      # code style
./vendor/bin/phpstan analyse  # Larastan level 5
npm run build                 # Vite production build
```

Tests run against a dedicated MySQL schema, `devicecare_test` (see `BLOCKERS.md` for why SQLite is not used here). Locally, run Pest through `./bin/php`: `artisan test` re-spawns PHP without the wrapper's intl extension, which Filament needs.

## Project layout

```
app/
  Enums/            20 backed enums with labels, colours and allowed transitions
  Filament/         Admin (50 resources), Technician, Agent panels
  Http/Controllers/ Public, account, webhook and SEO controllers
  Livewire/         Auth, Repair booking wizard, Shop browser/cart/checkout,
                    Sell quote wizard, Scrap pickup wizard
  Models/           61 domain models
  Services/         Business logic: pricing, cart, orders, repairs, buyback,
                    scrap, inventory, invoices, certificates, notifications
  Support/          Money, CodeGenerator, global helpers
resources/views/
  components/       Layout, header/footer, product card, account nav
  livewire/         Wizard and component views
  pages/            Every public, account and PDF view
database/
  migrations/       Full schema, all in 2026_01_01_* files
  seeders/          DatabaseSeeder with the complete demo dataset
```

## Business rules encoded

- Codes: `RPR-` repairs, `ORD-` orders, `SEL-` buyback requests, `SCR-` scrap pickups, `QTE-` business quotes, `INV-` invoices, `CRT-` certificates.
- Repair lifecycle: booked → technician assigned → picked up → diagnosed → quote sent → approved/rejected → in progress → QC → ready → delivered → completed.
- Quote approval uses an unguessable token link and is required before work starts.
- Buyback pricing = base price − questionnaire deductions, floored at the model's floor price.
- Scrap payout = actual weight × current city rate.
- Orders are GST-inclusive (18%), split CGST/SGST intra-state or IGST inter-state.
- COD is capped by `brand.cod_max_amount` (₹30,000 by default).
- Technician and agent panels only expose records assigned to the signed-in user.

## REST API

`/api/v1` exposes catalog, products, repairs, buyback, scrap, cart, orders, account and public tracking with Sanctum OTP tokens. Full reference and curl examples: [`docs/api.md`](docs/api.md).

## Deployment

Production files live in `deploy/`:

- `deploy.sh` — pull, install, build, migrate and cache on a VPS.
- `deploy/supervisor-devicecare.conf` — queue workers and the scheduler loop.
- `deploy/crontab.example` — one-minute `schedule:run` entry.
- `.env.production.example` — complete production environment template.
- `.github/workflows/ci.yml` — Pint, PHPStan, build and the MySQL-backed test suite.

Health check: `/up`. Scheduled jobs: `orders:expire-pending`, `amc:send-expiry-reminders`, `backup:run`, `sitemap:generate` (see `routes/console.php`).

## Documentation

- `PROGRESS.md` — milestone-by-milestone status.
- `DECISIONS.md` — architecture and product decisions with rationale.
- `BLOCKERS.md` — known constraints, environment caveats and follow-ups.

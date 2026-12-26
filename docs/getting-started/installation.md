# Native installation

Use 64-bit PHP 8.3 with PDO MySQL, intl, mbstring, iconv, exif, XML, DOM, curl, GD, fileinfo, OpenSSL, ZIP and BCMath. Use Composer 2, Node 24 with npm, and a dedicated MariaDB or MySQL 8 server. See the [Mac notes](../development/mac.md). Check for a branch containing these instructions before running commands. The historical preview default is behind dev.

```sh
git clone https://github.com/younusmyoffice/devicecare.git
cd devicecare
cp .env.example .env
```

Create an empty `devicecare_demo` schema with utf8mb4 and a local user with schema privileges. Set DB_HOST, DB_PORT, DB_USERNAME and DB_PASSWORD in .env. Set APP_URL=http://127.0.0.1:8000. Confirm APP_ENV=local. Use a standard PHP CLI matching the wrapper for Composer, or use `./bin/php composer.phar` on the development Mac.

```sh
composer install --no-interaction
composer check-platform-reqs
./bin/php artisan key:generate
npm ci
npm run build
./bin/php artisan migrate --seed
./bin/php artisan storage:link
./bin/php artisan serve --host=127.0.0.1
```

Run `./bin/php artisan queue:work --queue=notifications,default` and `./bin/php artisan schedule:work` in two other shells. Check [demo access](demo.md) and [configuration](configuration.md). Seed once only. Do not regenerate the application key or run a fresh migration against existing data.

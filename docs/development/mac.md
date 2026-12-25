# MacPorts and XAMPP

The original workstation uses /opt/local/bin/php83. Use `./bin/php` and `./bin/php composer.phar` from the root. The ignored .php-ext/scan directory can load additional local extensions in both parent and child processes. Check `./bin/php -m` first and avoid loading intl twice. A standard environment can use PHP from PATH or set DEVICECARE_PHP_BIN to its absolute path. Never commit extension binaries.

If artisan serve loses extensions in child processes, run from public with the wrapper.

```sh
cd public
../bin/php -S 127.0.0.1:8899 -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

After Filament upgrades inspect the output of `./bin/php artisan filament:assets`. See [installation](../getting-started/installation.md) for fresh database setup.

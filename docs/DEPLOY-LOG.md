# Production deploy log

Newest first. Server details and the full procedure are in [PRODUCTION-DEPLOY.md](PRODUCTION-DEPLOY.md).

## 14 December 2026 — release b227c13

- Lawyer-approved policy revision published (`app:publish-legal-pages`, 6 pages, effective 14 December 2026).
- Public email is **contact@mydeviceservice.com** everywhere: `BRAND_EMAIL`, `BRAND_SUPPORT_EMAIL`, `MAIL_FROM_ADDRESS`, `MONITOR_ALERT_EMAIL`, `MAIL_USERNAME` and the `brand.email` setting. No page shows support@.
- Site password (Basic Auth) is off since 14 December; `APP_STAGING_NOINDEX=true` still hides the site from search engines; `APP_ENV=staging`.
- `/pay/*` returns 403 from `public_html/.htaccess` (TEMPORARY) while `PAYMENT_MODE=fake`; remove when the Cashfree live keys are in.
- Email does not send: Zoho free plan refuses SMTP ("554 Access Restricted"). The owner keeps the free plan for now, so email OTP sign-in does not work until the plan or provider changes.
- Every repair service set to 30-day warranty in the database.
- **Disk quota:** the first copy of `vendor` failed with "Disk quota exceeded". Cleared `~/.cache/composer` (2 GB) and the `.git` folders inside `releases/bfb82c0/vendor` (about 760 MB, mostly `aws/aws-sdk-php`). This release hard-links `vendor` from `bfb82c0` (`cp -al`, with a real copy of `vendor/composer`, then `composer dump-autoload -o`) because `composer.lock` is unchanged. Use the same method while the lock file is unchanged; never run a fresh `composer install` on the server (it falls back to git clones).
- Rollback: point `devicecare/current` at `releases/bfb82c0` (no schema change in this release).
- Checks: all public pages 200, hidden services 404, `/pay` 403, health check 7/7 PASS, sitemap 101 URLs.

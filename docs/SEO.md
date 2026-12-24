# Bengaluru repair search checklist

## Local verification

Use the isolated MySQL test database described in [Testing](TESTING.md). Run `./bin/php vendor/bin/pest tests/Feature/SeoMetaTest.php tests/Feature/LaunchScopeTest.php`. The catalogue test visits repair URLs from the generated sitemap and checks their canonical links, unique titles and JSON-LD.

## Release checks

1. Follow [local deployment](LOCAL-DEPLOY.md). Check the Hostinger file quota first. Keep staging excluded from search. Both hosts have used the staging environment label during the payment hold, so check the actual site URL and indexing flag.
2. After publishing, inspect the [production sitemap](https://mydeviceservice.com/sitemap.xml) and [robots file](https://mydeviceservice.com/robots.txt). The release script writes a static sitemap. Regenerate it after catalogue changes with `./bin/php artisan sitemap:generate` in the intended environment, using the Hostinger PHP binary on the server.
3. Check the homepage, repair prices, a category, a brand and a model. Each should return 200, have a self-referencing canonical without campaign parameters and describe only services available in Bengaluru. Verify that the public phone, address, hours and warranty match current shop practice. Test structured data with the [Rich Results Test](https://search.google.com/test/rich-results).
4. Exclude login, tracking, booking, private quotes, generic Other models and empty review or blog pages. Confirm booking still works from the service pages.

## Owner access

In [Google Search Console](https://search.google.com/search-console), use the verified mydeviceservice.com property to submit the production sitemap and inspect representative pages. Check [Bing Webmaster Tools](https://www.bing.com/webmasters/) for the same domain. Keep the public shop details on the Google Business Profile consistent with the contact page. Use only genuine reviews and authorised workshop photos.

Track weekly search clicks, impressions and queries for the homepage, repair catalogue and Bengaluru service area. Compare booking trends with search traffic without adding customer details to analytics. Investigate missing pages, competing canonical URLs and broken links after catalogue edits.

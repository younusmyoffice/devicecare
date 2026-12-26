# Synthetic import examples

The community checkout contains six fictional notebooks, eight invented rates in paise and one fictional business. Five rows use the same neutral illustration. The sixth exercises missing-image behavior. No supplier inventory, price, warranty or availability is implied.

For an optional import exercise use only a disposable local installation after migration. From the project root run the following once. Skip the copy if that destination already exists and inspect it first.

~~~sh
mkdir -p storage/app/public
cp -n docs/business-content/devicecare-demo.svg storage/app/public/
./bin/php artisan catalog:import-sources
~~~

Use the normal storage link from [installation](../getting-started/installation.md). Check that all six products are unpublished and have zero stock. The importer creates inactive reference materials for Delhi. These examples have no connection to a real pickup area or payout. Ordinary demo seeding does not require this import.

Earlier revisions contain third-party listing references. Keep customer records, licensed supplier catalogs and media outside Git. The products override does not override rates. Never run this example on a deployed instance. See the [asset review](../maintenance/ASSETS.md).

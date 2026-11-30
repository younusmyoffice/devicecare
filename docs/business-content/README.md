# Business content preparation — 30 November 2026

Reference-only data; not imported into customer-facing inventory.

## Sources checked
- https://www.cashify.in/buy-refurbished-laptops — five model/spec/advertised-price references saved in reference-products.json. No membership prices or inferred stock.
- https://www.kabadiwalla.in/cms-rates — eight material/device rate references saved in reference-rates.json. Units and integer paise preserved; market/bulk variations apply.
- https://www.fixoraitservices.com/ — service taxonomy reference: diagnostics, screen/battery replacement, data recovery, onsite support and AMC. Bengaluru claims belong to Fixora.
- https://www.ifixit.com/ — repair guide reference, not a DeviceCare service-price source.
- https://scrapuncle.com/rates — rate table not exposed in fetched text; no prices inferred.
- https://techbuddyonsite.in/ — fetch returned 403.
- https://repairs.fixnow.in/ — fetch timed out.

## Ready-to-edit business decisions
- Keep DeviceCare name and existing teal identity unless the owner supplies replacement branding.
- Product descriptions should state verified CPU, RAM, storage, condition, battery health, warranty and included accessories per physical unit. Reference catalog models do not establish available inventory.
- Repair descriptions: “Tell us the device model and fault. We will confirm the diagnosis, available parts and quotation before repair.” Avoid competitor turnaround promises.
- Scrap description: “Choose the material and approximate quantity. Final value depends on confirmed rates, actual weight and condition at collection.”
- Appointment slots need city, operating days, start/end time and staffed capacity. Do not adopt competitor opening hours as DeviceCare availability.

## Required to finish import
Owner confirmation of adopted prices and accepted materials; actual product SKUs/stock/specs/condition; owned or licensed product photographs; business phone/email/address/GST details; city/pincode coverage; staffed appointment hours and capacity.

Existing Admin Bulk data, Bulk media and Branding pages can import approved records. No competitor logos, testimonials, contact details or product-condition claims were copied.

## Imported locally (30 November 2026)
Five products (SKU prefix SOURCE-) and eight inactive scrap items with reference rates now exist in Admin. Product photos are local under storage/app/public/source-catalog, with source URLs retained in condition_report. These are catalog illustrations, not pictures of inspected DeviceCare units. Products use the Not assessed grade and remain inactive/unavailable for checkout. Run `php artisan catalog:import-sources` to reproduce; existing records are preserved, including manual edits. Rates use Delhi as an explicit reference market and inactive items, not a declaration of DeviceCare service coverage. Third-party profiles are in source-businesses.json; no source company's phone, logo or email was assigned to DeviceCare.

## Full laptop collection import
The 30 November 2026 import now covers all 3,245 distinct records returned by Cashify's all-laptops collection (33 pages, 100 per page, final page 45). It added 3,240 products while preserving the first five. Source IDs identify variants even when names match; each listing records its source URL and observed supplier quantity separately from DeviceCare stock. Products remain inactive and unavailable for checkout.

2,525 listings have validated local images (2,506 distinct downloaded assets). 720 listings lack usable source photos: 570 had no image URL, and 150 pointed to unavailable or invalid assets. No unrelated images were substituted. Catalog prices are source snapshots, not a live sync; rerunning the importer preserves manual edits.

## Staging catalog preview

`php artisan catalog:import-sources` imports the checked-in snapshot as drafts.
After uploading the `storage/app/public/source-catalog/` media directory and ensuring
`public/storage` is linked, run `php artisan catalog:publish-preview` with
`APP_ENV=staging`. The publisher refuses other environments except `local`, activates
only inactive SOURCE-* records with unknown stock and quantity zero, and preserves
prices, quantities, warranties and manual edits. Repeat runs are safe.

Preview listings display source prices as references, unconfirmed availability and
warranty, and explicit missing-photo placeholders. Source metadata is retained for
staff but omitted from customer condition reports. Unconfirmed products cannot be
added to the cart even if someone enters a positive quantity before completing review.
To make a source item sellable, verify the product, enter actual stock/warranty and
condition, replace source photos with approved unit photos, and update the
`condition_report` stock_status and warranty_status from `unknown` to `confirmed`.

The Git repository includes source metadata, not the downloaded image files.
Deploy the media archive separately; a Git push alone cannot publish the photos.
Do not overwrite the staging `.env`, uploads, or database with local development data.

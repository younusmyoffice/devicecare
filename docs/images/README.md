# Synthetic demo gallery

The initial twelve views were captured in Chromium at 1366 × 860 and 390 × 844. The blank photo tiles are the actual demo fallback. Inventory starts empty. Staff and customer histories use only seeded records. Existing operator branding in templates is distinct from the project name.

To reproduce, install the [local demo](../deployment/docker.md) on a fresh project, seed once and run npm ci and npx playwright install chromium. Use SYNTHETIC_DEMO=1 DEMO_PORT=18080 node scripts/demo-gallery.mjs from the checkout. The script only connects to loopback. Verify the local project is disposable before using the seeded identities. Check storage/screenshots/gallery manually before copying any images.

The [demo icon generator](../../scripts/demo-icons.mjs) draws the device glyph locally. The operator name identifies the example installation. No trademark permission is implied.

## Homepage

![Local storefront with a laptop repair call to action](screenshots/home.jpg)

## Repair booking

![Device choices in the first repair booking step](screenshots/booking.jpg)

## Phone layout

![Single-column booking wizard at 390 pixels](screenshots/mobile.jpg)

## Refurbished devices

![Filter sidebar and laptop cards without product photos](screenshots/listing.jpg)

## Product details

![Demo Dell configuration and price with a photo fallback](screenshots/detail.jpg)

## Buyback quotation

![Device type selection for an estimated offer](screenshots/quote.jpg)

## E-waste pickup

![Quantity selectors and estimated payout](screenshots/pickup.jpg)

## Customer account

![Seeded repair and order summaries](screenshots/customer.jpg)

## Administration

![Staff metrics and navigation for demo operations](screenshots/admin.jpg)

## Inventory

![Empty inventory units table before intake](screenshots/inventory.jpg)

## Technician

![Technician view of assigned repair jobs](screenshots/technician.jpg)

## Pickup agent

![Pickup agent view of synthetic scrap collections](screenshots/agent.jpg)

## Written repair approval and invoicing

These two additional examples use the fictional Maple Repairs shop. The customer sees the diagnosis and amount before consenting. The invoice records the same completed repair. These are synthetic examples with no provider transaction.

![A repair quote with the diagnosis, ₹2,000 price and approval and decline controls](screenshots/repair-quote.jpg)

![The resulting invoice for the approved screen replacement](screenshots/repair-invoice.jpg)

For these examples use a disposable shop with tax registration disabled and a synthetic customer. Assign a technician, diagnose the device and send the quote. Capture the customer view with Playwright without including the address bar or private approval URL. After approval and completion render the first page of the generated PDF. Review both images for identifiers before sharing.

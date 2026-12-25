# Synthetic demo gallery

Captured in Chromium at 1366 × 860 and 390 × 844. The blank photo tiles are the actual demo fallback. Inventory starts empty. Staff and customer histories use only seeded records. Existing operator branding in templates is distinct from the project name.

To reproduce use a fresh [local install](../getting-started/installation.md) with all service flags enabled and the log OTP driver. Use APP_URL=http://127.0.0.1:8997, BRAND_NAME="Community Demo", BRAND_PHONE=0000000000, BRAND_EMAIL and BRAND_SUPPORT_EMAIL set to demo@example.test. Start the server on 127.0.0.1 port 8997. Run `SYNTHETIC_DEMO=1 node scripts/demo-gallery.mjs`. Check storage/screenshots/gallery manually before copying any images. Never use a shared database or real accounts.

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

![Technician menu with parts and assigned repairs](screenshots/technician.jpg)

## Pickup agent

![Agent panel with buyback and scrap pickup links](screenshots/agent.jpg)

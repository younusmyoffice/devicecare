# Repair catalogue — Mydeviceservice.com

Production launch covers laptop, MacBook and desktop/all-in-one repair only.
Mobile/tablet repair, AMC, shop, buyback and scrap are hidden by feature flags.

> **Prices approved by the owner (14 December 2026).** These are the standard launch
> prices. They are GST-free; the business is not GST-registered at launch. The final
> price is always set by a written quote after diagnosis. Nothing here promises
> genuine OEM parts or same-day service. Staff may still adjust a single price in the
> admin panel.

The only source of truth is [`database/data/repair-catalogue.php`](../database/data/repair-catalogue.php).
Edit it, run `php artisan app:seed-repair-catalogue --dry-run`, review, then run
without `--dry-run`. Re-running changes nothing; add `--update-prices` to refresh
prices only. The command never creates demo users, orders or products, and it skips
rows that already exist so staff edits survive. Procedure is in
[PRODUCTION-DEPLOY.md](PRODUCTION-DEPLOY.md).

## Categories, brands and models

| Category (slug) | Brands | Model entries |
|---|---|---|
| Laptop (`laptop`) | HP, Dell, Lenovo, Asus, Acer, MSI, Samsung, LG, Microsoft Surface, Avita, Infinix, Realme | 3 popular families + "Other" per brand (48) |
| MacBook (`macbook`) | Apple | MacBook Air M1/M2/M3, Pro 13 M2, Pro 14 M3, Pro 16 M3 Pro, Other (7) |
| Desktop / All-in-One (`desktop`) | HP, Dell, Lenovo, Asus, Acer, Apple, Assembled/Custom PC | 3 popular families + "Other" per brand (28) |

83 model entries in total. No mobile or tablet category is created.

## Laptop services (17)

| Service | Price range (₹) | Warranty | Turnaround |
|---|---|---|---|
| Free diagnosis | Free | — | 30–45 min |
| Screen replacement | 3,500–9,500 | 30 days | 1–2 days |
| Keyboard replacement | 1,800–4,500 | 30 days | 1–2 days |
| Battery replacement | 2,500–6,500 | 30 days | 1–2 days |
| Charging port / DC jack repair | 1,500–4,000 | 30 days | 1–2 days |
| Charger / adapter replacement | 1,500–4,500 | 30 days | 30–60 min |
| Hinge repair | 2,000–5,500 | 30 days | 2–3 days |
| Motherboard / chip-level repair | 4,500–18,000 | 30 days | 3–5 days |
| Liquid damage treatment | 2,500–9,000 | 30 days | 3–5 days |
| Overheating cleanup and fan service | 800–2,500 | 30 days | 1–2 days |
| Speaker / mic / webcam repair | 1,200–4,500 | 30 days | 2–3 days |
| Touchpad repair | 1,800–5,000 | 30 days | 1–2 days |
| SSD / RAM upgrade labour | 500–1,500 | 30 days | 1–2 hours |
| OS installation and software setup | 800–2,500 | 30 days | 2–4 hours |
| Virus and malware removal | 700–2,000 | 30 days | 1–3 hours |
| Data backup (best effort, no guarantee) | 1,000–6,000 | — | 1–2 days |
| BIOS / password service | 800–3,000 | 30 days | 1–2 days |

## MacBook services (17)

| Service | Price range (₹) | Warranty | Turnaround |
|---|---|---|---|
| Free diagnosis | Free | — | 30–45 min |
| MacBook display replacement | 12,000–42,000 | 30 days | 2–4 days |
| MacBook battery replacement | 6,500–18,000 | 30 days | 1–3 days |
| MacBook keyboard replacement | 6,500–18,000 | 30 days | 3–5 days |
| MacBook logic board repair | 12,000–45,000 | 30 days | 5–7 days |
| Charging port / MagSafe repair | 3,500–12,000 | 30 days | 2–4 days |
| Charger / adapter replacement | 4,500–9,500 | 30 days | 30–60 min |
| Hinge repair | 3,500–9,000 | 30 days | 2–4 days |
| Liquid damage treatment | 5,000–18,000 | 30 days | 5–7 days |
| Overheating cleanup and fan service | 1,200–3,500 | 30 days | 1–2 days |
| Speaker / mic / webcam repair | 2,500–8,500 | 30 days | 2–5 days |
| Trackpad repair | 3,500–10,000 | 30 days | 2–4 days |
| SSD / RAM upgrade labour (where supported) | 800–2,500 | 30 days | 1–2 hours |
| macOS installation and software setup | 1,200–3,000 | 30 days | 2–4 hours |
| Data backup (best effort, no guarantee) | 1,500–8,000 | — | 1–2 days |
| Data recovery (best effort, no guarantee) | 5,000–25,000 | — | 3–7 days |
| Firmware / password service | 1,500–5,000 | 30 days | 1–2 days |

## Desktop / All-in-One services (19)

| Service | Price range (₹) | Warranty | Turnaround |
|---|---|---|---|
| Free diagnosis | Free | — | 30–45 min |
| All-in-one display replacement | 4,500–15,000 | 30 days | 2–4 days |
| All-in-one keyboard replacement | 2,200–6,500 | 30 days | 2–3 days |
| CMOS battery replacement | 300–900 | 30 days | 30–60 min |
| Power socket / charging repair | 800–2,500 | 30 days | 1–2 days |
| Motherboard / chip-level repair | 4,000–16,000 | 30 days | 3–5 days |
| Liquid damage treatment | 2,500–9,000 | 30 days | 3–5 days |
| Overheating cleanup and fan service | 800–2,500 | 30 days | 1–2 days |
| Speaker / mic / webcam repair | 1,500–5,000 | 30 days | 2–3 days |
| Stand / hinge repair | 1,500–4,500 | 30 days | 2–3 days |
| Power adapter replacement | 1,800–5,500 | 30 days | 30–60 min |
| SSD / RAM upgrade labour | 500–1,500 | 30 days | 1–2 hours |
| OS installation and software setup | 800–2,500 | 30 days | 2–4 hours |
| Virus and malware removal | 700–2,000 | 30 days | 1–3 hours |
| Data backup (best effort, no guarantee) | 1,000–6,000 | — | 1–2 days |
| Data recovery (best effort, no guarantee) | 3,000–15,000 | — | 3–7 days |
| BIOS / password service | 800–3,000 | 30 days | 1–2 days |
| Desktop SMPS replacement | 1,800–6,500 | 30 days | 1–2 days |
| GPU / component fitting | 800–3,000 | 30 days | 2–4 hours |

Upgrade and fitting rows are labour only; parts are quoted separately after the
customer approves the part. Data backup and recovery are best effort with no
guarantee, and carry no warranty. Repair charges are non-refundable once approved
work is done; a failed repair is redone free within its warranty period.

## Owner decisions before the real run

1. Confirm or amend every price range above and in the data file.
2. Warranty is fixed by the owner decision of 14 December 2026: **30 days** for every
   paid repair, and **no warranty** for diagnosis, data backup and data recovery. The
   data file uses those values; staff cannot choose another period.
3. Confirm turnaround text and shop opening hours for pickup/drop and shop visits.
4. Confirm the pickup/drop areas and any charge (₹0 at launch unless stated).
5. Have the lawyer approve the legal page drafts before pasting them into the CMS.
   The approved texts in `docs/legal/final` still say "30, 90 or 180 days"; the owner
   must ask the lawyer to align them with the 30-day decision.

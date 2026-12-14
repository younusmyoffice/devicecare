# mydeviceservice — Staff Guide (Technicians & Pickup Agents)

You only see the jobs assigned to you. Sign in with the email and password the office gave you.

| You are | Open |
|---|---|
| Technician | `https://your-domain/technician` |
| Pickup agent | `https://your-domain/agent` |

## Install it on your phone (one time)
- **Android (Chrome):** open your panel link, tap **⋮ → Install app** (or **Add to Home screen**).
- **iPhone (Safari):** open your panel link, tap **Share → Add to Home Screen**.

It opens like an app. Panel data is never stored offline, so you need mobile data or Wi-Fi.

---

## Technician — daily workflow
1. Open **Repair jobs**. Today's jobs are at the top. Tap **Map** to navigate to the customer.
2. When you leave: set the status to **On the way** (doorstep) or **Picked up** (pickup & drop).
3. Take **before photos** of the device and note the accessories you received.
4. **Diagnose**: write what is wrong, add the parts needed and your price, and tap **Send quote**. The customer approves it from their phone. **Never start work before the job shows "Approved".**
5. Set **In progress**, then **Quality check**. Take **after photos**.
6. Set **Ready**. The customer receives a 6-digit **delivery code**.
7. On handover, ask the customer for the code and enter it to mark the job **Delivered**.
8. If you collected cash or UPI, record it in **Payment collected** with the exact amount.

Parts you use are deducted from stock automatically. If a part is missing, set the job **On hold** and add a note.

### AMC visits (office contracts)
Open **AMC visits**, then **Check in** on arrival, complete the checklist and notes, add photos, and **Check out**. The customer confirms the visit with an OTP.

---

## Pickup agent — daily workflow

### Buyback (customer selling a device)
1. Open **Buyback requests** and go to the address.
2. Check the device with the on-screen checklist (powers on, screen, body, battery, keyboard, charger, bill).
3. Photograph the device. Capture the serial number or IMEI and the customer's ID proof.
4. The app calculates the **final offer**. Show it to the customer.
5. **Accepted:** pay the customer (UPI, cash or bank), record it, and get the customer OTP. **Rejected:** mark it rejected and add a note.

### Scrap pickup
1. Open **Scrap pickups** and go to the address.
2. Weigh or count each item and enter the actual quantity. The amount is calculated from today's city rate.
3. Pay the customer and record the payout. The customer receives a digital receipt.
4. Get the customer OTP to confirm, and take a photo of the collected items.

---

## Office — adding a laptop for sale

Only staff with the `catalog.manage` permission see **Shop → Products**.

1. Open **Shop → Products → New** and enter the title, slug, brand, model, condition, grade, specs, warranty and description. Price and MRP are entered in **paise** (₹33,999 = 3399900). Leave stock at 0 for now.
2. Upload real photos of the actual unit under **Product photos**. The first is the main picture; drag to reorder. Do not use a supplier or source-catalogue image as the unit photo.
3. Save. On the Products list, use **Add serial unit** for every physical unit. Enter the serial number, purchase cost in paise, supplier and acquired date. A duplicate serial is rejected. If the supplier is not listed, add it first under **Repairs & Service → Suppliers**; only active suppliers appear.
4. Click **Sync stock** to set stock to the number of available serial units. Repeat after a return is received or a serial status changes.
5. Click **Publish** when the details, photos, serials, price and warranty are ready. Use **Unpublish** to remove it from the shop; a published sold-out unit shows **Out of stock**.
6. Put stock discrepancies or review notes in **Internal note (not shown on the site)**. It never appears on the customer website.

For many products, fill [docs/day-one/forms/inventory.csv](docs/day-one/forms/inventory.csv), run `./bin/php artisan catalog:validate-inventory`, and upload the result at **Settings → Bulk data → Products**. Use **Dry run** first. Prices in the CSV are rupees and are converted to paise by the validator. Add photos with **Settings → Bulk media**, then publish only counted, photographed units.

---
- Always be polite, wear your ID, and arrive within the booked slot. Call the customer if you are late.
- Never buy a device without ID proof and the serial number or IMEI.
- Every rupee you collect or pay must be recorded in the panel the same day.
- Customer data on devices is private. Never open personal files.
- Problems? Call or WhatsApp the office number shown in your panel.

## Working a support shift

Open the Support inbox and check Unassigned and Overdue. Claim a ticket, review the linked chat and customer history, then use Reply to contact the customer. The open chat refreshes public staff replies every eight seconds. Internal notes are visible to authorized staff. Use the ticket status and priority actions to reflect progress, link the relevant service record and resolve the ticket once the issue is settled. Customers can view public replies, close the case and submit a satisfaction rating in My tickets.

Use Customer 360 for past repairs, purchases and contacts. Add a dated task for a promised follow-up. Due work appears under My follow-ups. On Leads, record the owner, next date and stage, and link the resulting customer or order when the lead converts.

## Returns and private identity documents

Customers can request a return from their order page during the configured window after delivery. In Orders, approve the return or reject it to restore delivered status. On physical arrival, select Receive return. During inspection, record the passed quantity for every line and select the serial numbers that passed. Only passing stock becomes available for sale. Staff with refund permission can then initiate the agreed refund and check settlement.

On a buyback, use Upload ID proof and View ID proof. Staff access depends on inspection permission and, for a pickup agent, assignment to that buyback. Customer erasure removes the proof. The nightly retention command removes expired proofs for closed buybacks.

Open the support ticket to read replies received by email or WhatsApp. Staff with support permission can download accepted attachments from the ticket conversation.

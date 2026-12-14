# Real-phone test — 15 minutes per device

Run this on a real **Android** phone and a real **iPhone** against staging before launch. It covers the customer journey only: browsing, OTP login, a repair booking, the support chat, checkout up to the payment step, and installing the site to the home screen.

Do not use a production URL, a live payment method or a real customer's details. Use the staging test customer and the staging OTP route agreed with the trial lead.

## Before you start

| Item | Value |
| --- | --- |
| Staging URL | `https://________________` (record it below) |
| Test customer phone | `________________` (owned by the tester or the trial lead) |
| OTP method | Staging fixed test code / code read from the staging SMS log (circle one) |
| Test product / repair model | `________________` |
| Tester | `________________` |
| Start time | `________________` |

- Use mobile data first and Wi-Fi second; note which one you tested.
- Do not enter card, UPI or net-banking details. Stop at the payment method or payment sheet and close it.
- Take screenshots only where this sheet asks for evidence. Redact names, phone numbers, addresses and order codes before sharing.
- If a page fails, note the step number, the exact message and the device/browser. Do not retry more than once.

## The 15-minute run

Target: **15 minutes** per phone, with a hard stop at 20. Record the actual time.

### 1. Browse — 2 minutes

1. Open the staging URL in the phone's default browser.
2. Load the home page, then open **Laptops** and one product.
3. Change one filter or sort, open a second product, then use the back button.

**Expected:** pages load without horizontal scrolling, images are not stretched, sticky header/nav works, filters update the list, and back returns to the same filtered position or a usable list. No horizontal scrollbar or text overlapping buttons.

### 2. OTP login — 3 minutes

1. Open **Login**, enter the test phone number and request an OTP.
2. Enter the staging OTP. If a fixed code is enabled, use it; otherwise read the code from the staging log, never from a live SMS to a customer.
3. Open **My account**, then sign out and sign back in.

**Expected:** the keypad opens for the phone field, the OTP box accepts 4–6 digits without zooming, the timer and resend behave, a wrong code shows a clear error, and the account page loads signed in. Sign-out clears the session on that browser. A second run respects the staging OTP send limit instead of looping.

### 3. Repair booking — 3 minutes

1. Open **Repair → Book** (or the repair card for the chosen model).
2. Choose city, service mode, device/model, a slot and pickup address; submit.
3. Open the booking confirmation and **Track** or **My repairs**.

**Expected:** the form is usable one-handed, selects and date/slot pickers open native pickers, the summary shows ₹0 staging inspection and the correct slot, submission shows the booking code, and the job appears under the account with status **Booked**. The same booking is visible to staff on staging.

### 4. Support chat — 2 minutes

1. Open the chat launcher, ask “What is your repair warranty?” and wait for a reply.
2. Ask one follow-up, then close and reopen the chat.

**Expected:** the launcher does not cover the primary button, the keyboard does not hide the message box, the reply renders within the staging AI/fake response time, and the conversation persists after reopening. The chat shows the privacy notice or a link to it. No email or SMS is sent.

### 5. Checkout up to payment — 3 minutes

1. Add the test product to the cart and open **Cart**.
2. Open **Checkout**, fill the address if required, and continue to payment.
3. Reach the payment method or payment sheet, confirm the total and **stop**. Close the sheet or leave the page without paying.

**Expected:** cart and checkout totals match (price + GST + ₹0 shipping), the COD option respects the ₹30,000 cap, address fields use the right keyboards and autofill, and the payment step shows the staging/fake gateway, not a live Razorpay/Cashfree checkout. The order may remain pending; record its code for cleanup.

### 6. Add to home screen — 2 minutes

**Android (Chrome):** open the browser menu → **Add to Home screen / Install app**. **iPhone (Safari):** Share → **Add to Home Screen**.

1. Add the site, then launch it from the new icon.
2. Confirm it opens in standalone mode without the browser address bar and that the brand icon and name appear.

**Expected:** the icon uses the mydeviceservice logo, the name is mydeviceservice, the launch screen is not blank, and the home page or login loads inside the installed view. If the install prompt appears, it can be dismissed and does not return in the same session.

## Record results

### Android

| Field | Result |
| --- | --- |
| Device model | |
| Android version / browser | |
| Network (mobile data / Wi-Fi) | |
| 1. Browse | Pass / Fail — |
| 2. OTP login | Pass / Fail — |
| 3. Repair booking (code) | Pass / Fail — |
| 4. Support chat | Pass / Fail — |
| 5. Checkout to payment (order code) | Pass / Fail — |
| 6. Add to home screen | Pass / Fail — |
| Total time | ______ minutes |
| Screenshots / notes reference | |
| Tester / date | |

### iPhone

| Field | Result |
| --- | --- |
| Device model | |
| iOS version / browser | |
| Network (mobile data / Wi-Fi) | |
| 1. Browse | Pass / Fail — |
| 2. OTP login | Pass / Fail — |
| 3. Repair booking (code) | Pass / Fail — |
| 4. Support chat | Pass / Fail — |
| 5. Checkout to payment (order code) | Pass / Fail — |
| 6. Add to home screen | Pass / Fail — |
| Total time | ______ minutes |
| Screenshots / notes reference | |
| Tester / date | |

## Defects found

| # | Step | Device | What happened | Expected | Severity (blocks launch / fix soon / cosmetic) | Reference |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | | | | | | |
| 2 | | | | | | |
| 3 | | | | | | |

## Sign-off

| Check | Result |
| --- | --- |
| Both phones completed all six sections | Yes / No |
| No live payment or customer message was sent | Confirmed |
| Test booking and pending order cleared or marked as staging | Confirmed |
| Blocking defects | None / listed above |
| Launch recommendation | Go / Hold |

Tester: ____________________　Date: __________　Trial lead: ____________________　Date: __________

Staging URL used: ________________________________________

**After the run:** clear the test cart, cancel the staging booking, leave the pending order unpaid (or cancel it), and file any defect before launch. Do not reuse a real customer's phone number for OTP testing.

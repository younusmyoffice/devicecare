# Repair FAQ — approved and published

Prepared 14 December 2026 for the repair-only launch (laptop, MacBook and desktop
repair). The text follows the approved policies in [legal/final](legal/final). The owner
approved it on 15 December 2026 and it was published on mydeviceservice.com the same day.
Answer 6 says cash or UPI at collection while online payment is off; add the Cashfree
option back when the live keys are in, then rerun the command.

To change an answer, edit the JSON below and rerun the import. The command refuses to run once `APP_ENV=production`, so edit live answers in Admin → FAQs after that.

```bash
./bin/php artisan app:publish-faq --dry-run   # shows what would change
./bin/php artisan app:publish-faq             # creates or updates the rows
```

The command is idempotent: it matches a row by its question, so a second run changes
nothing. It does not delete other FAQ rows. It refuses to run when `APP_ENV=production`.

The command reads the JSON block below. Keep the summary table in sync with the JSON when revising the text.

| # | Question | Answer in brief |
|---|---|---|
| 1 | Is diagnosis free? | Yes, in every mode. |
| 2 | Do you collect the device from my home? | Yes, in covered pincodes, with the charge shown first. |
| 3 | What if my pincode is not covered? | Bring it to the shop; shop visits are open to every pincode. |
| 4 | How long is the quote valid? | 7 days. |
| 5 | What warranty do I get? | 30 days from handover. No warranty on diagnosis or data work. |
| 6 | How do I pay? | Cash or UPI when you collect the device (online payment later). |
| 7 | Can I get a refund? | Only for duplicate or wrong payments, or work not done. |
| 8 | What if the repair fails? | We redo it free within the warranty period. |
| 9 | Do you repair phones or tablets? | No. Laptop, MacBook and desktop only. |
| 10 | How do I claim a warranty? | From My repairs, or contact support. |
| 11 | When is the shop open? | Mon–Sat, 9:00–20:00. Closed on Sunday. |

```json
[
  {
    "question": "Is diagnosis free?",
    "answer": "Yes. Diagnosis is free in every mode. We check the device and give you a written quote. If you decline the quote, you pay nothing and we return your device.",
    "category": "repair",
    "page": "repair",
    "sort_order": 1
  },
  {
    "question": "Do you collect the device from my home?",
    "answer": "Yes, if you ask for pickup and drop while booking. Our own staff collect the device in covered areas of Bengaluru and nearby Karnataka and bring it back after the repair. We confirm at booking whether your address is covered. Any pickup and drop charge is shown before you confirm the booking.",
    "category": "repair",
    "page": "repair",
    "sort_order": 2
  },
  {
    "question": "What if you do not collect from my pincode?",
    "answer": "You can bring the device to our shop at Coles Road, Frazer Town, Bengaluru 560005. Shop visits are open to every pincode. We will not offer pickup and drop where we cannot collect.",
    "category": "repair",
    "page": "repair",
    "sort_order": 3
  },
  {
    "question": "How long is the quote valid?",
    "answer": "A written quote is valid for 7 days from the day we send it. Repair work starts only after you approve it.",
    "category": "repair",
    "page": "repair",
    "sort_order": 4
  },
  {
    "question": "What warranty do I get on a repair?",
    "answer": "Repairs carry a 30-day warranty from handover. It covers the replaced part and our workmanship. Diagnosis, data backup and data recovery carry no warranty. A covered repair that fails is inspected and redone free of charge.",
    "category": "repair",
    "page": "repair",
    "sort_order": 5
  },
  {
    "question": "How can I pay?",
    "answer": "You pay after the repair, by cash or UPI when you collect your device, and you get a numbered receipt. Online payment will be added soon. We never ask for your card details or UPI PIN.",
    "category": "repair",
    "page": "repair",
    "sort_order": 6
  },
  {
    "question": "Can I get a refund?",
    "answer": "Refunds are limited to duplicate or wrong payments, or an advance for work that was not carried out. Once you approve a written quote and the work is done, the repair charge is not refundable. For an uncertain outcome, we explain the risk before you decide. The 30-day warranty still covers the part we replaced and our workmanship. Covered faults are repaired again free of charge.",
    "category": "repair",
    "page": "repair",
    "sort_order": 7
  },
  {
    "question": "What if the repair fails?",
    "answer": "Tell us within the warranty period shown on your invoice. We inspect the device, and if the fault is covered we repair or replace the failed part free of charge. Pickup and drop for a warranty claim is charged the same way as a normal booking.",
    "category": "repair",
    "page": "repair",
    "sort_order": 8
  },
  {
    "question": "Do you repair phones and tablets?",
    "answer": "No. At launch we repair laptops, MacBooks and desktop computers only.",
    "category": "repair",
    "page": "repair",
    "sort_order": 9
  },
  {
    "question": "How do I claim a warranty or contact support?",
    "answer": "Raise a claim from My repairs in your account, or write to contact@mydeviceservice.com with the job code, serial number, a description and photos where possible. Keep the invoice and any repair report.",
    "category": "repair",
    "page": "repair",
    "sort_order": 10
  },
  {
    "question": "When is the shop open?",
    "answer": "The shop is open Monday to Saturday, 9:00 to 20:00, at Coles Road, Frazer Town, Bengaluru 560005. We are closed on Sunday, so no booking is taken for that day.",
    "category": "repair",
    "page": "repair",
    "sort_order": 11
  }
]
```

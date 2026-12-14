# Owner to-do list

Steps for the owner to launch Mydeviceservice.com (laptop and computer repair) and prepare the later services. Items marked **(tell Claude)** need a reply in the Claude session when done.

Last updated: 13 December 2026.

## A. Repair launch: must be done before going public

### 1. Agent work
- [ ] Give the agent the repair catalogue prompt.
- [x] Price list: keep the standard prices (decided 14 December 2026).
- [ ] Tell Claude "agent done". **(tell Claude)**

### 2. Cashfree (payments)
- [ ] Sign up at cashfree.com as a sole proprietor, using PAN, bank account and address proof.
- [ ] Give Cashfree the website URL, `https://mydeviceservice.com`. The site stays password-protected until launch, so Cashfree's reviewers may need its username and password; ask them how they want it.
- [ ] After approval, go to **Developers → API Keys (Production)** and note the **Client ID** and **Client Secret**. Never paste them in chat.
- [ ] Add a webhook with URL `https://mydeviceservice.com/webhooks/cashfree`, and note the **webhook secret**.
- [ ] Put the keys on the server by running:
  ```bash
  bash deploy/set-production-env.sh CASHFREE_CLIENT_ID CASHFREE_CLIENT_SECRET CASHFREE_WEBHOOK_SECRET
  ```
- [ ] Tell Claude "Cashfree done". **(tell Claude)**

### 3. Lawyer
- [ ] Send the 7 files in `docs/legal/for-lawyer/` (00 to 06). Start with 00, the cover note.
- [ ] Get answers to the 11 questions, especially **question 8 (no refunds)**.
- [ ] Give Claude these details to fill in: **(tell Claude)**
  - full name as proprietor
  - grievance officer's name and email
  - shop opening hours
  - areas covered by pickup and drop: **Bengaluru plus 50 km outside it** (decided 14 December 2026; lawyer to approve the policy sentence)
  - how many days a customer has to collect a device
  - effective date

### 4. CA (accountant)
- [ ] Confirm the GST exemption is fine for repair work, and whether invoices need any wording about it.
- [ ] Ask whether the government e-waste portal needs GST registration (affects section B).

### 5. Business details
- [ ] Tell Claude whether the shop takes cash or UPI. **(tell Claude)**
- [ ] Set up Backblaze lifecycle: go to **Buckets → mydeviceservicebucketprd → Lifecycle Settings → "Keep only the last version"**.

### 6. Claude's deployment steps (after all of the above)
1. Back up production.
2. Deploy the latest version.
3. Set the laptop-only, Zoho, Cashfree and Backblaze settings.
4. Load the repair catalogue.
5. Test a backup and restore.
6. Run the go-live check.

### 7. Owner's final checks before going public
- [ ] Book a test repair on a phone and log in with the email code.
- [ ] Make one small real Cashfree payment, for example ₹1 on a test job.
- [ ] Log in to the staff panel and move the test job through to delivery.
- [ ] Tell Claude "go public": Claude removes the password and lets Google index the site. **(tell Claude)**

## B. Later services (buyback, scrap, shop): start now, no rush

**Free:**
- [ ] Udyam (MSME) registration at udyamregistration.gov.in.
- [ ] Karnataka Shops & Establishments registration.
- [ ] Agreement with a CPCB-registered e-waste recycler in Bengaluru (KSPCB has the list). It covers repair parts now. **Send Claude the recycler's name** for the Terms.

**Small fee:**
- [ ] BBMP trade licence.

**After the CA answers about GST:**
- [ ] Refurbisher registration at eprewaste.cpcb.gov.in, about ₹15,000 for 5 years. Check the fee on the portal before paying.
- [ ] Ask KSPCB whether a refurbishing shop also needs a permission to operate (consent to operate).

**Ask the lawyer:**
- [ ] Is police registration needed to buy used devices?

**When the registration is approved:**
- [ ] Send `docs/legal/for-lawyer/later/07-buyback-terms.md` and `08-e-waste-policy.md` to the lawyer.
- [ ] Then Claude turns on buyback, scrap and the shop.

# Becoming a registered e-waste recycler: to-do list

Goal: register Mydeviceservice.com as an **e-waste recycler** under the E-Waste (Management) Rules, 2022, so it can collect e-waste from households and companies itself and issue its own recycling certificates. After that, buyback, scrap and refurbished sales can be switched on in the website.

Repair launch does not need any of this.

**Why recycler registration:** under the 2022 rules, only registered producers, manufacturers, refurbishers and recyclers may handle e-waste, and registered entities may not deal with unregistered ones. A business that only collects has no separate licence of its own. To collect in your own name, you must be a registered recycler.

Fees and rules marked *(verify)* come from CPCB and other state boards' documents. Check them with KSPCB and on the CPCB portal before paying.

Last updated: 13 December 2026.

## What you will need (overview)

| Item | Who issues it | Cost |
| --- | --- | --- |
| Udyam (MSME) registration | Government of India | Free |
| GST registration | GST portal | Free (but you then charge GST) |
| A facility in an industrial area (not the Frazer Town shop) | You (buy or rent) | Your main cost |
| Consent to Establish (CTE), Air and Water Acts | KSPCB | Fee based on project cost *(verify)* |
| Consent to Operate (CTO), Air and Water Acts | KSPCB | Fee based on project cost *(verify)* |
| Recycler registration on the EPR portal | CPCB | About ₹15,000 for 5 years; ₹7,500 to renew *(verify)* |
| Fire NOC, factory licence (if staff threshold applies), trade licence | Fire department, Factories department, local body | Varies |

## Phase 0: Ask the right people first (this month)

- [ ] **Visit or email the KSPCB regional office in Bengaluru.** Ask:
  - Which category (red, orange or green) is an e-waste dismantling and recycling unit, and at what capacity?
  - Which industrial areas or zones are allowed for it?
  - What documents and fees does the CTE application need?
  - What minimum equipment and storage does KSPCB expect before granting CTO?
  - Is a smaller "dismantling-only" unit allowed, with the rest sent to a larger recycler?
- [ ] **Ask your CA:**
  - GST registration is required for the EPR portal. When should you register, and how does it affect repair pricing?
  - Should the recycling business stay under your proprietorship or become a separate company or LLP?
- [ ] **Ask your lawyer:** which licences apply to the facility (factory licence, fire NOC, labour registrations), and what contract you need with companies that hand over e-waste.

## Phase 1: Business foundations (now, mostly free)

- [ ] **Udyam registration** at udyamregistration.gov.in. Add the activities "repair of computers and peripheral equipment" (NIC code 95111) and "recovery of sorted materials" (NIC group 383) *(verify the codes on the site)*.
- [ ] **GST registration**, once the CA confirms the timing.
- [ ] **Current bank account** in the business name.
- [ ] **Interim partner recycler agreement.** Until you have your own registration, collect only **on behalf of** a registered recycler, under their registration and certificates. This keeps you legal while you build customers.
  - Get the list of registered recyclers in Karnataka from the KSPCB website.
  - Ask for their CPCB registration number and a written agreement. Have your lawyer read it before you sign.

## Phase 2: Facility (biggest step)

- [ ] **Find premises in a KSPCB-approved industrial area**, for example a KIADB or KSSIDC estate. Residential and commercial areas like Frazer Town are not allowed for recycling.
- [ ] **Plan the layout.** It needs separate areas for receiving and weighing, dismantling, storage of hazardous parts (batteries, CRTs, capacitors), storage of sorted output, and an office.
- [ ] **Floors and storage:** impermeable flooring, covered storage protected from rain, secondary containment for batteries.
- [ ] **Equipment:** dismantling benches and tools, a calibrated weighing scale with a Legal Metrology stamp, data-wiping tools and a hard-drive shredder or crusher if you offer data destruction, fire extinguishers, PPE, first aid.
- [ ] **Capacity:** decide the tonnes per year you will process. The CPCB registration and KSPCB consent are tied to this capacity, and inspectors verify the installed machinery against it.
- [ ] **Downstream buyers:** written agreements with registered recyclers or smelters that take your sorted output (boards, batteries, plastics, metals).

## Phase 3: KSPCB consent

- [ ] **Apply for Consent to Establish (CTE)** on the KSPCB online consent portal before installing machinery. Attach:
  - site plan, layout and process flow
  - capacity and list of machinery
  - land documents or lease, and industrial-area allotment
  - project cost (the fee depends on it)
  - pollution-control and safety measures
- [ ] Install the equipment as approved.
- [ ] **Apply for Consent to Operate (CTO)** after installation. KSPCB inspects the unit before granting it.
- [ ] Get the **fire NOC** and any **factory licence** your lawyer says applies.

## Phase 4: CPCB recycler registration

- [ ] Create an account on **eprewaste.cpcb.gov.in** as a **Recycler**.
- [ ] Upload:
  - PAN, Aadhaar, GST certificate, Udyam certificate
  - KSPCB CTE and CTO
  - land and lease documents
  - list of plant and machinery with capacity
  - photos of the facility
  - downstream buyer agreements
- [ ] Pay the fee: about **₹15,000 for 5 years** *(verify on the portal)*.
- [ ] Answer CPCB queries quickly. Expect a physical or online inspection by CPCB or KSPCB after registration.
- [ ] Save the registration certificate and **send Claude** the number.

**After registration:**
- File the quarterly and annual returns on the portal. Missing returns can lead to suspension and environmental compensation.
- You can generate **EPR certificates** from what you recycle and sell them to producers. This is a separate source of income.

## Phase 5: Collection operations

- [ ] **Vehicles:** a goods vehicle for pickups, with transport documents for each consignment as the rules require *(verify the format with KSPCB)*.
- [ ] **Records:** a weighed receipt for each pickup, the source (household or company), item types, and where each lot went.
- [ ] **Company contracts:** agreements with businesses (bulk consumers) for regular collection, including the recycling and data-destruction certificates you will issue.
- [ ] **Staff:** training on safe dismantling, battery handling and data wiping.
- [ ] **Insurance:** cover for the facility, stock and vehicles.

## Phase 6: Switch the services on (Claude)

When you have the CPCB recycler registration, tell Claude:

- the CPCB registration number, KSPCB consent numbers and the facility address
- the lawyer-approved e-waste and buyback terms (`docs/legal/for-lawyer/later/07-buyback-terms.md` and `08-e-waste-policy.md`)
- whether GST is now registered

Claude then:

- updates the legal pages and certificate details so the site issues certificates in your name
- turns on `FEATURE_SCRAP` (household and business pickup) and, if you want, `FEATURE_BUYBACK` and `FEATURE_SHOP`
- sets the GST switch
- checks the flows before they go live

## Order of work

1. Phase 0 questions to KSPCB, CA and lawyer.
2. Phase 1 foundations, including the interim partner recycler.
3. Phase 2 facility.
4. Phase 3 KSPCB consent.
5. Phase 4 CPCB registration.
6. Phase 5 operations.
7. Phase 6 website switch-on.

Phases 2 to 4 typically take several months. Use the interim partner recycler in the meantime.

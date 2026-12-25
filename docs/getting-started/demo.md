# Synthetic demonstration

Use only on loopback. Never enable these accounts on an internet-facing host. The default DatabaseSeeder creates demo data only in local and testing. ProductionSeeder initializes reference settings and access control separately.

| Path | Local seed identity | Task |
| --- | --- | --- |
| /login | Phone 9000000004, local log OTP 123456 | View /account and a repair history |
| /admin/login | admin@devicecare.in | Review dispatch, inventory and orders |
| /technician/login | technician@devicecare.in | Inspect assigned repairs |
| /agent/login | agent@devicecare.in | Review assigned buybacks and pickups |

The three local staff fixtures use `password`. Sign out between roles. Open /repair/book, select a category and service, choose an available mode, use a seeded PIN such as 560038 for pickup, then confirm a weekday slot. Only use synthetic identities. Never follow outbound messaging links during a demo.

With shop enabled inspect /laptops/dell-latitude-5420. Photos may be unavailable. Try /sell/quote and /e-waste/schedule-pickup. No real transfers or courier requests are needed.

# Persistence

Read [migrations](../../database/migrations/) in order. Users link to repair jobs, orders, buyback requests and scrap pickups. A repair connects a device, selected services, an appointment and a technician. InventoryUnit tracks refurbishment. ProductUnit tracks a sellable unit. Do not calculate available stock by counting all acquired devices.

Use integer paise for money. Guard concurrent payments with transaction and idempotency checks, reconcile refunds against captured amounts and test repeated callbacks. Keep proofs on private storage. Preserve link integrity across exports and erasure. Add forward migrations for schema changes and test upgrades on disposable copies.

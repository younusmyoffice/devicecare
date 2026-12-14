# Staff authority for exceptions

This document records who may make an exception to a charge, and up to what
amount. The Cancellation Policy and the Service Terms refer to this. Every
exception needs a reason and is written to the audit log.

Amounts are in Indian rupees. `[owner to set]` marks a value the owner must
choose. Until the owner sets a value, the limit is ₹0, so the action is not
allowed.

## What counts as an exception

1. **Waive a repair charge.** Reduce the amount the customer pays after the
   quote is approved.
2. **Discount.** A discount on a charge, recorded as a waiver.
3. **Return money** for a duplicate payment, a wrong payment, or an unused
   advance. There is no refund of an approved, completed repair. There is no
   insurance and no declared-value cover.

## Who may act

| Action | Role | Limit | Notes |
| --- | --- | --- | --- |
| Waive a charge | Store manager | ₹[owner to set] | One repair. Reason required. |
| Waive a charge | Admin / super admin | ₹[owner to set] | One repair. Reason required. |
| Return money | Store manager | ₹[owner to set] | Duplicate or wrong payment, or unused advance only. |
| Return money | Admin / super admin | ₹[owner to set] | As above, plus gateway refunds. |
| Send abandonment notice | Store manager, admin | Full | Only with the unclaimed-device process on, after six months and three reminders. |
| Mark a device abandoned | Admin / super admin | Full | Only 30 days after the written notice, with a reason. |

Technicians, pickup agents and customers have no exception authority. Customer
support may see a case but cannot pass the limit.

## How the code enforces it

- Limits are settings: `authority.admin.waive_limit`,
  `authority.admin.refund_limit`, `authority.store_manager.waive_limit`,
  `authority.store_manager.refund_limit` (paise). Default 0 = not allowed.
- `App\Services\StaffAuthorityService` checks the role, the amount and the
  reason. A missing reason or an amount above the limit is refused.
- The admin repair action **Waive charge** and the order **Refund** action both
  call the service. A waiver lowers the invoice total and is stored on the
  repair job with who, when and why.
- The audit log records each exception with the amount and the reason.

## Owner actions

1. Set the four rupee limits in **Settings → Repair settings**. Enter paise.
2. Add or remove a role from the table above, and tell the staff.

For a separate, verified overpayment, use **Authorise extra payment return**. Enter its unique reference. Finance reconciles the separate payment manually. Authorisation never transfers funds or reduces the approved charge. Only cancelled or declined work qualifies for unused advances. Limits are cumulative per repair.

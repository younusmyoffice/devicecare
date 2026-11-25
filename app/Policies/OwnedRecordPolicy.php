<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared rules for records a customer owns through `user_id`.
 *
 * - The owner may view the record and take customer actions on it.
 * - Office staff (super admin, admin, store manager) may view it, but never act as the customer.
 */
abstract class OwnedRecordPolicy
{
    /** @var list<string> */
    protected array $officeRoles = ['super_admin', 'admin', 'store_manager'];

    protected function owns(User $user, Model $record): bool
    {
        return $record->getAttribute('user_id') !== null
            && (int) $record->getAttribute('user_id') === (int) $user->getKey();
    }

    protected function isOffice(User $user): bool
    {
        return $user->hasAnyRole($this->officeRoles);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->owns($user, $record) || $this->isOffice($user);
    }

    /**
     * Owner-only: customer account pages and customer actions
     * (view in my account, rate, return, accept/reject an offer, pay, delete, renew).
     */
    public function own(User $user, Model $record): bool
    {
        return $this->owns($user, $record);
    }
}

<?php

namespace App\Policies;

use App\Models\ScrapPickup;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Ownership rules for {@see ScrapPickup}: owner, office staff, and the pickup agent assigned to it. */
class ScrapPickupPolicy extends OwnedRecordPolicy
{
    public function view(User $user, Model $record): bool
    {
        return parent::view($user, $record)
            || ($user->hasRole('pickup_agent')
                && $record->getAttribute('agent_id') !== null
                && (int) $record->getAttribute('agent_id') === (int) $user->getKey());
    }
}

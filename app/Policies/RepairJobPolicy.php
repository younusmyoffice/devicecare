<?php

namespace App\Policies;

use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Repair jobs: owner and office staff, plus the technician the job is assigned to. */
class RepairJobPolicy extends OwnedRecordPolicy
{
    public function view(User $user, Model $record): bool
    {
        return parent::view($user, $record)
            || $this->isAssignedTechnician($user, $record)
            || $user->can('support.manage');
    }

    /** Job card PDF: same people who may view the job. */
    public function downloadJobCard(User $user, RepairJob $job): bool
    {
        return $this->view($user, $job);
    }

    protected function isAssignedTechnician(User $user, Model $record): bool
    {
        return $user->hasRole('technician')
            && $record->getAttribute('technician_id') !== null
            && (int) $record->getAttribute('technician_id') === (int) $user->getKey();
    }
}

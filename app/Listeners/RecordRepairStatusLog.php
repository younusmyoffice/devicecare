<?php

namespace App\Listeners;

use App\Events\RepairStatusChanged;

class RecordRepairStatusLog
{
    public function handle(RepairStatusChanged $event): void
    {
        $event->job->statusLogs()->create([
            'status' => $event->to,
            'note' => $event->note,
            'changed_by' => $event->actor?->id,
        ]);
    }
}

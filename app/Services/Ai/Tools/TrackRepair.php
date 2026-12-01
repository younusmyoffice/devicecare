<?php

namespace App\Services\Ai\Tools;

use App\Models\RepairJob;

final class TrackRepair extends TrackRecord
{
    protected const MODEL = RepairJob::class;

    public function name(): string
    {
        return 'track_repair';
    }
}

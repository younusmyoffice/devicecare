<?php

namespace App\Services\Ai\Tools;

use App\Models\ScrapPickup;

final class TrackPickup extends TrackRecord
{
    protected const MODEL = ScrapPickup::class;

    public function name(): string
    {
        return 'track_pickup';
    }
}

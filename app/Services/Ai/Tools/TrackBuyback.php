<?php

namespace App\Services\Ai\Tools;

use App\Models\BuybackRequest;

final class TrackBuyback extends TrackRecord
{
    protected const MODEL = BuybackRequest::class;

    public function name(): string
    {
        return 'track_buyback';
    }
}

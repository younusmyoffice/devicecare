<?php

namespace App\Services\Ai\Tools;

final class HandoffToHuman extends CreateTicket
{
    public function name(): string
    {
        return 'handoff_to_human';
    }
}

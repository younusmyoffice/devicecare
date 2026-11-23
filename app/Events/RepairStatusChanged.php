<?php

namespace App\Events;

use App\Enums\RepairStatus;
use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RepairStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public RepairJob $job,
        public RepairStatus $from,
        public RepairStatus $to,
        public ?User $actor = null,
        public ?string $note = null,
    ) {}
}

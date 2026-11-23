<?php

namespace App\Console\Commands;

use App\Services\AmcService;
use Illuminate\Console\Command;

class ScheduleAmcVisits extends Command
{
    protected $signature = 'amc:schedule-visits';

    protected $description = 'Generate scheduled visits for active AMC contracts';

    public function handle(AmcService $amc): int
    {
        $created = $amc->scheduleAll();

        $this->info("Created {$created} AMC visit(s).");

        return self::SUCCESS;
    }
}

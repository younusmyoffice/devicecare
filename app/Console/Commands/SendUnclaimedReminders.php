<?php

namespace App\Console\Commands;

use App\Services\UnclaimedDeviceService;
use Illuminate\Console\Command;

class SendUnclaimedReminders extends Command
{
    protected $signature = 'repairs:unclaimed-reminders';

    protected $description = 'Email and open a call task for ready devices not collected after 7, 30 and 90 days';

    public function handle(UnclaimedDeviceService $unclaimed): void
    {
        $this->info('Sent '.$unclaimed->sendDueReminders().' uncollected-device reminder(s).');
    }
}

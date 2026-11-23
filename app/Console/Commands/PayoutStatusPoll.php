<?php

namespace App\Console\Commands;

use App\Services\Payouts\PayoutService;
use Illuminate\Console\Command;

class PayoutStatusPoll extends Command
{
    protected $signature = 'payouts:poll';

    protected $description = 'Reconcile processing payouts with the payout provider';

    public function handle(PayoutService $payouts): int
    {
        $checked = $payouts->poll();

        $this->info("Reconciled {$checked} payout(s).");

        return self::SUCCESS;
    }
}

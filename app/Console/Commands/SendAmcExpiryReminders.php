<?php

namespace App\Console\Commands;

use App\Enums\AmcStatus;
use App\Models\AmcContract;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendAmcExpiryReminders extends Command
{
    protected $signature = 'amc:send-expiry-reminders {--days=30}';

    protected $description = 'Email customers whose AMC contract expires within the reminder window';

    public function handle(NotificationService $notifications): int
    {
        $until = today()->addDays((int) $this->option('days'));

        $contracts = AmcContract::with('plan', 'user')
            ->where('status', AmcStatus::Active)
            ->whereDate('end_date', '>=', today())
            ->whereDate('end_date', '<=', $until)
            ->whereNull('reminder_sent_at')
            ->get();

        foreach ($contracts as $contract) {
            $notifications->send('amc_expiring', $contract->user, [
                'name' => $contract->user?->name ?? $contract->company_name,
                'company' => $contract->company_name,
                'plan' => $contract->plan?->name ?? 'AMC',
                'code' => $contract->code,
                'end_date' => $contract->end_date?->format('d M Y'),
            ], $contract->user?->phone, $contract->user?->email);

            $contract->update(['reminder_sent_at' => now()]);
            $this->line("Reminder queued for {$contract->code}");
        }

        $this->info("Queued {$contracts->count()} AMC expiry reminder(s).");

        return self::SUCCESS;
    }
}

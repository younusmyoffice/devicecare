<?php

use App\Services\BackupPolicy;
use App\Services\Crm\LeadCapture;
use App\Services\ShopAlerts;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => cache()->put('scheduler_last_run', now(), now()->addDay()))->everyMinute()->name('scheduler-heartbeat');
Schedule::command('orders:expire-pending')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('payouts:poll')->everyTenMinutes()->withoutOverlapping();
Schedule::command('amc:send-expiry-reminders')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('repairs:unclaimed-reminders')->dailyAt('09:15')->withoutOverlapping();
Schedule::command('privacy:check-deadlines')->dailyAt('09:30')->withoutOverlapping();
Schedule::command('amc:schedule-visits')->dailyAt('01:30')->withoutOverlapping();
if (BackupPolicy::enabled()) {
    Schedule::command('backup:run --only-db')->dailyAt('02:00')->withoutOverlapping();
    Schedule::command('backup:run --only-files --config=upload_backup')->dailyAt('02:15')->withoutOverlapping();
    Schedule::command('backup:clean --config=upload_backup')->dailyAt('03:00')->withoutOverlapping();
    Schedule::command('backup:clean')->dailyAt('02:30')->withoutOverlapping();
    Schedule::command('backup:monitor')->dailyAt('06:00')->withoutOverlapping();
}
Schedule::command('sitemap:generate')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->weekly();
Schedule::command('model:prune')->daily();
Schedule::command('tickets:check-sla')->everyFiveMinutes()->withoutOverlapping();

Schedule::call(fn () => app(LeadCapture::class)->scan())->hourly()->name('crm-lead-capture')->withoutOverlapping();

Schedule::command('ai:prune')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('tickets:prune')->dailyAt('03:45')->withoutOverlapping();

Schedule::command('buyback:prune-proofs')->dailyAt('03:55')->withoutOverlapping();

Schedule::command('app:health-check')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('app:audit-report')->weeklyOn(1, '04:30')->withoutOverlapping();

Schedule::command('privacy:prune-challenges')->everyMinute()->withoutOverlapping();

Schedule::call(fn () => app(ShopAlerts::class)->summary())->dailyAt('08:30')->timezone('Asia/Kolkata')->name('daily-repair-summary')->withoutOverlapping();

Schedule::command('repairs:request-reviews')->dailyAt('10:00')->timezone('Asia/Kolkata')->withoutOverlapping();

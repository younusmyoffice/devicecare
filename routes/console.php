<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:expire-pending')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('payouts:poll')->everyTenMinutes()->withoutOverlapping();
Schedule::command('amc:send-expiry-reminders')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('amc:schedule-visits')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('backup:run --only-db')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('sitemap:generate')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->weekly();
Schedule::command('model:prune')->daily();

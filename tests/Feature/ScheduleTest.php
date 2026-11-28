<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Scheduler
|--------------------------------------------------------------------------
*/

it('registers every scheduled command the business depends on', function () {
    $commands = collect(app(Schedule::class)->events())
        ->map(fn ($event) => (string) ($event->command ?? $event->description ?? ''))
        ->implode("\n");

    foreach ([
        'orders:expire-pending',
        'payouts:poll',
        'amc:send-expiry-reminders',
        'amc:schedule-visits',
        'backup:run',
        'backup:clean',
        'backup:monitor',
        'sitemap:generate',
        'queue:prune-failed',
        'model:prune',
        'scheduler-heartbeat',
    ] as $task) {
        expect($commands)->toContain($task);
    }
});

it('registers every custom artisan command', function () {
    $registered = array_keys(Artisan::all());

    foreach ([
        'orders:expire-pending', 'payouts:poll', 'amc:schedule-visits',
        'amc:send-expiry-reminders', 'app:purge-demo-data', 'app:go-live-check',
        'app:create-admin', 'sitemap:generate',
    ] as $command) {
        expect($registered)->toContain($command);
    }
});

it('writes a static sitemap for hosts that do not run the route', function () {
    $path = public_path('sitemap.xml');
    @unlink($path);

    $this->artisan('sitemap:generate')->assertSuccessful();

    expect(file_exists($path))->toBeTrue()
        ->and(file_get_contents($path))->toContain('<urlset')
        ->and(file_get_contents($path))->toContain(route('home'));

    @unlink($path);
});

it('writes a scheduler heartbeat after the scheduled callback runs', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => ($event->description ?? null) === 'scheduler-heartbeat');

    expect($event)->not->toBeNull();

    cache()->forget('scheduler_last_run');
    $event->run(app());
    expect(cache('scheduler_last_run'))->not->toBeNull();
});

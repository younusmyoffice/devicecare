<?php

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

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

it('selects backups by site even when both hosts use the staging environment', function (string $url, int $expected) {
    config(['app.url' => $url, 'app.env' => 'staging']);
    $schedule = new Schedule;
    Illuminate\Support\Facades\Schedule::swap($schedule);
    require base_path('routes/console.php');
    $events = collect($schedule->events())->pluck('command')->filter();
    expect($events->filter(fn ($command) => str_contains($command, 'backup:')))->toHaveCount($expected)
        ->and($events->implode(' '))->toContain('app:health-check', 'sitemap:generate');
})->with([
    ['https://staging.mydeviceservice.com/', 0],
    ['https://mydeviceservice.com', 5],
]);

it('rejects manual archive jobs on staging', function (string $command) {
    config(['app.url' => 'https://staging.mydeviceservice.com']);
    $event = new CommandStarting($command, new ArrayInput([]), new NullOutput);
    expect(fn () => event($event))->toThrow(RuntimeException::class, 'Backups run only on production.');
})->with(['backup:run', 'backup:clean', 'backup:monitor']);

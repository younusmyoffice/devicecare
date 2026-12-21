<?php

namespace App\Console\Commands;

use App\Mail\OperationsAlert;
use App\Services\BackupPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;

/**
 * Operational health check for the app, database, queue, scheduler, backups
 * and recent application errors. Failing checks are emailed when
 * MONITOR_ALERT_EMAIL is set, otherwise they are written to the log.
 */
class HealthCheck extends Command
{
    protected $signature = 'app:health-check {--no-alert : Report failures without sending or logging an alert} {--json : Print machine-readable JSON}';

    protected $description = 'Check app uptime, database, queue, scheduler, backups and the recent error threshold';

    /** @var list<array{check: string, ok: bool, detail: string}> */
    protected array $results = [];

    public function handle(): int
    {
        $this->checkHttp();
        $this->checkDatabase();
        $this->checkQueue();
        $this->checkScheduler();
        if (BackupPolicy::enabled()) {
            $this->checkBackup();
        }
        $this->checkStorage();
        $this->checkErrors();

        $failed = array_values(array_filter($this->results, fn (array $row) => ! $row['ok']));

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'ok' => $failed === [],
                'checked_at' => now()->toIso8601String(),
                'results' => $this->results,
            ], JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['Check', 'Status', 'Detail'], array_map(fn (array $row) => [
                $row['check'], $row['ok'] ? '<fg=green>PASS</>' : '<fg=red>FAIL</>', $row['detail'],
            ], $this->results));
        }

        if ($failed !== [] && ! $this->option('no-alert')) {
            $this->notifyFailures($failed);
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }

    protected function record(string $check, bool $ok, string $detail): void
    {
        $this->results[] = ['check' => $check, 'ok' => $ok, 'detail' => $detail];
    }

    protected function checkHttp(): void
    {
        $url = (string) config('monitoring.health_url');

        if ($url === '') {
            $this->record('Application uptime', false, 'MONITOR_HEALTH_URL is not configured');

            return;
        }

        try {
            $request = Http::timeout((int) config('monitoring.http_timeout_seconds'))->accept('text/plain');
            $user = config('monitoring.health_user');
            $password = config('monitoring.health_password');

            if (filled($user)) {
                $request = $request->withBasicAuth((string) $user, (string) $password);
            }

            $response = $request->get($url);
            $this->record('Application uptime', $response->successful(), $url.' returned HTTP '.$response->status());
        } catch (\Throwable $exception) {
            $this->record('Application uptime', false, $url.' failed: '.$exception->getMessage());
        }
    }

    protected function checkDatabase(): void
    {
        try {
            DB::select('select 1');
            $this->record('Database', true, 'Connected to '.config('database.default'));
        } catch (\Throwable $exception) {
            $this->record('Database', false, $exception->getMessage());
        }
    }

    protected function checkQueue(): void
    {
        $failed = 0;
        $stale = false;
        $oldest = null;

        try {
            if (Schema::hasTable('failed_jobs')) {
                $failed = (int) DB::table('failed_jobs')->count();
            }

            if (Schema::hasTable('jobs')) {
                $oldest = DB::table('jobs')->min('created_at');
                $stale = $oldest !== null
                    && now()->timestamp - (int) $oldest > (int) config('monitoring.queue_max_pending_minutes') * 60;
            }
        } catch (\Throwable $exception) {
            $this->record('Queue', false, $exception->getMessage());

            return;
        }

        $ok = $failed <= (int) config('monitoring.queue_max_failed_jobs') && ! $stale;
        $detail = $failed.' failed job(s)';

        if ($stale) {
            $detail .= '; oldest waiting job is '.Carbon::createFromTimestamp((int) $oldest)->diffForHumans();
        }

        $this->record('Queue', $ok, $detail.' ('.config('queue.default').')');
    }

    protected function checkScheduler(): void
    {
        $last = Cache::get('scheduler_last_run');
        $maxAge = (int) config('monitoring.scheduler_max_age_minutes');

        $ok = $last instanceof \DateTimeInterface
            && Carbon::parse($last)->gte(now()->subMinutes($maxAge));

        $this->record('Scheduler heartbeat', $ok, $last ? 'Last run '.Carbon::parse($last)->diffForHumans() : 'No heartbeat; check the cron entry for schedule:run');
    }

    protected function checkBackup(): void
    {
        $this->checkArchive('Last database backup', '');
        $this->checkArchive('Last files backup', '-uploads');
    }

    protected function checkArchive(string $label, string $suffix): void
    {
        $disks = config('backup.backup.destination.disks', []);

        if ($disks === []) {
            $this->record($label, false, 'No backup disk configured');

            return;
        }

        try {
            $name = (string) config('backup.backup.name').$suffix;
            $maxAge = (int) config('monitoring.backup_max_age_hours');
            $fresh = true;
            $details = [];

            // LIST returns timestamps and sizes. Avoid a separate HEAD per retained archive.
            $archives = [];
            foreach ($disks as $disk) {
                foreach (Storage::disk($disk)->getDriver()->listContents($name, false) as $file) {
                    if ($file instanceof FileAttributes && str_ends_with($file->path(), '.zip')) {
                        $archives[$disk][$file->path()] = $file;
                    }
                }
            }

            $reference = in_array('local', $disks, true) ? 'local' : $disks[0];
            $newest = collect($archives[$reference] ?? [])->sortByDesc(
                fn (FileAttributes $file) => [$file->lastModified(), $file->path()]
            )->first();
            if (! $newest) {
                $this->record($label, false, $reference.': no backup found');

                return;
            }

            foreach ($disks as $disk) {
                $copy = $archives[$disk][$newest->path()] ?? null;
                $latest = $copy?->lastModified();
                if (! $latest || ! $copy->fileSize() || $copy->fileSize() !== $newest->fileSize()) {
                    $fresh = false;
                    $details[] = $disk.': missing, empty or mismatched archive';

                    continue;
                }

                $etag = trim($copy->extraMetadata()['ETag'] ?? '', '"');
                if ($reference === 'local' && $disk === 's3' && preg_match('/^[a-f0-9]{32}$/i', $etag)
                    && strtolower($etag) !== md5_file(Storage::disk('local')->path($newest->path()))) {
                    $fresh = false;
                    $details[] = $disk.': archive ETag mismatch';

                    continue;
                }

                $details[] = $disk.': '.Carbon::createFromTimestamp((int) $latest)->diffForHumans();
                $fresh = $fresh && (time() - (int) $latest) <= $maxAge * 3600;
            }
        } catch (\Throwable $exception) {
            $this->record($label, false, $exception->getMessage());

            return;
        }

        $this->record($label, $fresh, implode('; ', $details));
    }

    protected function checkStorage(): void
    {
        try {
            $path = Storage::disk('public')->path('');
            $this->record('Public storage writable', is_dir($path) && is_writable($path), $path);
        } catch (\Throwable $exception) {
            $this->record('Public storage writable', false, $exception->getMessage());
        }
    }

    protected function checkErrors(): void
    {
        $window = max(1, (int) config('monitoring.error_window_minutes'));
        $threshold = max(0, (int) config('monitoring.error_threshold'));
        $path = rtrim((string) config('monitoring.log_path'), '/');
        $cutoff = now()->subMinutes($window);
        $count = 0;

        foreach (glob($path.'/laravel*.log') ?: [] as $file) {
            $handle = @fopen($file, 'r');

            if (! $handle) {
                continue;
            }

            while (($line = fgets($handle)) !== false) {
                if (! preg_match('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):/', $line, $match)) {
                    continue;
                }

                if (Carbon::parse($match[1])->gte($cutoff)) {
                    $count++;
                }
            }

            fclose($handle);
        }

        $this->record(
            'Recent application errors',
            $count <= $threshold,
            $count.' error(s) in the last '.$window.' minutes (threshold '.$threshold.')',
        );
    }

    /**
     * @param  list<array{check: string, ok: bool, detail: string}>  $failures
     */
    protected function notifyFailures(array $failures): void
    {
        $email = config('monitoring.alert_email');
        $cooldown = max(0, (int) config('monitoring.alert_cooldown_minutes'));
        $key = 'monitoring-alert-sent';

        if ($cooldown > 0 && Cache::has($key)) {
            $this->line('Alert suppressed: the previous alert is within the cooldown window.');

            return;
        }

        $lines = array_map(fn (array $row) => '- '.$row['check'].': '.$row['detail'], $failures);
        $body = implode("\n", array_merge([
            'mydeviceservice health check failed at '.now()->toDateTimeString().' ('.app()->environment().').',
            '',
            'Failing checks:',
        ], $lines, [
            '',
            'Health endpoint: '.config('monitoring.health_url'),
            'Run php artisan app:health-check on the server for the full table.',
        ]));

        if (filled($email)) {
            Mail::to((string) $email)->send(new OperationsAlert('mydeviceservice health alert: '.count($failures).' failing check(s)', $body));
            $this->line('Alert emailed to '.$email.'.');
        } else {
            Log::warning('mydeviceservice health check failed', ['failures' => $failures]);
            $this->line('Alert logged locally (set MONITOR_ALERT_EMAIL to receive email).');
        }

        if ($cooldown > 0) {
            Cache::put($key, now(), now()->addMinutes($cooldown));
        }
    }
}

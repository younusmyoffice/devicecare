<?php

namespace App\Console\Commands;

use App\Mail\OperationsAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Weekly dependency audit. Runs Composer and npm, writes a dated report to
 * private storage and emails it to MONITOR_ALERT_EMAIL (or logs it).
 */
class AuditReport extends Command
{
    protected $signature = 'app:audit-report';

    protected $description = 'Run the locked Composer and npm audits, write a report and alert by email or log';

    public function handle(): int
    {
        $composer = $this->runAudit('composer');
        $npm = $this->runAudit('npm');
        $ok = $composer['ok'] && $npm['ok'];

        $report = [
            'generated_at' => now()->toIso8601String(),
            'environment' => app()->environment(),
            'composer' => $composer,
            'npm' => $npm,
        ];

        $jsonPath = config('monitoring.audit_report_path').'/audit-'.now()->format('Y-m-d').'.json';
        $textPath = config('monitoring.audit_report_path').'/audit-'.now()->format('Y-m-d').'.txt';
        Storage::disk('local')->put($jsonPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $summary = $this->summary($composer, $npm);
        Storage::disk('local')->put($textPath, $summary);

        $this->line($summary);
        $this->line('Report: '.Storage::disk('local')->path($jsonPath));

        $this->sendReport($summary, $composer['advisories'] + $npm['advisories'], $ok);

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array{ok: bool, advisories: int, detail: string, packages: list<string>}
     */
    protected function runAudit(string $tool): array
    {
        $bin = (string) config('monitoring.'.$tool.'_bin');
        $command = $tool === 'composer'
            ? escapeshellarg($bin).' audit --format=json --no-interaction'
            : escapeshellarg($bin).' audit --json';

        try {
            $result = Process::path(base_path())
                ->timeout((int) config('monitoring.audit_timeout_seconds'))
                ->run($command);
        } catch (\Throwable $exception) {
            return ['ok' => false, 'advisories' => 0, 'detail' => $tool.' could not run: '.$exception->getMessage(), 'packages' => []];
        }

        $decoded = json_decode($result->output(), true);

        if (! is_array($decoded)) {
            $detail = trim($result->errorOutput()) ?: 'No JSON output; is the tool installed?';

            return ['ok' => false, 'advisories' => 0, 'detail' => $tool.' audit failed: '.$detail, 'packages' => []];
        }

        return $tool === 'composer'
            ? $this->parseComposer($decoded)
            : $this->parseNpm($decoded);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, advisories: int, detail: string, packages: list<string>}
     */
    protected function parseComposer(array $data): array
    {
        $advisories = $data['advisories'] ?? [];
        $packages = [];
        $count = 0;

        foreach ($advisories as $package => $rows) {
            $rows = is_array($rows) ? $rows : [$rows];
            $count += count($rows);
            $packages[] = $package;
        }

        $abandoned = array_keys((array) ($data['abandoned'] ?? []));
        $detail = $count.' composer '.($count === 1 ? 'advisory' : 'advisories').($abandoned === [] ? '' : ', abandoned: '.implode(', ', $abandoned));

        return ['ok' => true, 'advisories' => $count, 'detail' => $detail, 'packages' => array_values(array_unique($packages))];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, advisories: int, detail: string, packages: list<string>}
     */
    protected function parseNpm(array $data): array
    {
        $total = (int) data_get($data, 'metadata.vulnerabilities.total', 0);
        $packages = array_keys((array) ($data['vulnerabilities'] ?? []));

        return [
            'ok' => true,
            'advisories' => $total,
            'detail' => $total.' npm '.($total === 1 ? 'vulnerability' : 'vulnerabilities'),
            'packages' => $packages,
        ];
    }

    /**
     * @param  array{ok: bool, advisories: int, detail: string, packages: list<string>}  $composer
     * @param  array{ok: bool, advisories: int, detail: string, packages: list<string>}  $npm
     */
    protected function summary(array $composer, array $npm): string
    {
        $lines = [
            'mydeviceservice weekly dependency audit — '.now()->toDateTimeString().' ('.app()->environment().')',
            '',
            'Composer: '.$composer['detail'],
            'npm: '.$npm['detail'],
            '',
        ];

        foreach (['composer' => $composer, 'npm' => $npm] as $label => $result) {
            if ($result['packages'] !== []) {
                $lines[] = $label.' packages: '.implode(', ', $result['packages']);
            }
        }

        if (! $composer['ok'] || ! $npm['ok']) {
            $lines[] = 'One or more audits did not run. Install the missing tool or run the audit in CI.';
        }

        return implode("\n", $lines);
    }

    protected function sendReport(string $summary, int $advisories, bool $ok): void
    {
        $email = config('monitoring.alert_email');
        $subject = 'mydeviceservice weekly dependency audit: '.$advisories.' advisories'.($ok ? '' : ' (incomplete)');

        if (filled($email)) {
            Mail::to((string) $email)->send(new OperationsAlert($subject, $summary));
            $this->line('Report emailed to '.$email.'.');

            return;
        }

        Log::info('mydeviceservice weekly dependency audit', ['advisories' => $advisories, 'complete' => $ok]);
        $this->line('Report logged locally (set MONITOR_ALERT_EMAIL to receive email).');
    }
}

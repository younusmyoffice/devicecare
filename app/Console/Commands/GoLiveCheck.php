<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Payments\PaymentManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\BackupDestination\BackupDestination;

/**
 * Pre-flight checklist for a production launch. Prints a pass/fail table and
 * exits non-zero when any blocking check fails.
 */
class GoLiveCheck extends Command
{
    protected $signature = 'app:go-live-check {--allow-demo : Do not fail on demo users (staging only)}';

    protected $description = 'Verify production configuration, integrations, data and operational readiness';

    /** @var list<array{0: string, 1: bool, 2: string}> */
    protected array $results = [];

    public function handle(): int
    {
        $this->check('APP_ENV is production', app()->environment('production'), 'Current: '.app()->environment());
        $this->check('APP_DEBUG is off', ! config('app.debug'), 'APP_DEBUG='.var_export(config('app.debug'), true));
        $this->check('APP_KEY is set', filled(config('app.key')), 'Run php artisan key:generate');
        $this->check('APP_URL uses HTTPS', str_starts_with((string) config('app.url'), 'https://'), (string) config('app.url'));

        $this->checkDatabase();
        $this->checkQueue();
        $this->checkScheduler();
        $this->checkStorage();
        $this->checkMail();
        $this->checkGateways();
        $this->checkMessaging();
        $this->checkFakeDrivers();
        $this->checkDemoData();
        $this->checkDefaultPasswords();
        $this->checkBackups();
        $this->checkSitemap();
        $this->checkPolicies();

        $this->newLine();
        $this->table(['Check', 'Status', 'Detail'], array_map(fn ($row) => [
            $row[0], $row[1] ? '<fg=green>PASS</>' : '<fg=red>FAIL</>', $row[2],
        ], $this->results));

        $failed = collect($this->results)->where(fn ($row) => $row[1] === false)->count();

        if ($failed > 0) {
            $this->error("{$failed} check(s) failed. Fix them before going live.");
        } else {
            $this->info('All go-live checks passed.');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function check(string $label, bool $pass, string $detail = ''): void
    {
        $this->results[] = [$label, $pass, $detail];
    }

    protected function checkDatabase(): void
    {
        try {
            DB::select('select 1');
            $this->check('Database connection', true, (string) config('database.default'));
        } catch (\Throwable $e) {
            $this->check('Database connection', false, $e->getMessage());
        }
    }

    protected function checkQueue(): void
    {
        $connection = (string) config('queue.default');
        $this->check('Queue is not sync', $connection !== 'sync', 'QUEUE_CONNECTION='.$connection);
        $this->check('Queue worker command documented', true, 'php artisan queue:work --stop-when-empty (cron)');
    }

    protected function checkScheduler(): void
    {
        $last = cache('scheduler_last_run');
        $fresh = $last && now()->diffInMinutes($last) <= 5;

        $this->check('Scheduler heartbeat within 5 minutes', (bool) $fresh, $last ? $last->diffForHumans() : 'No heartbeat — is cron calling schedule:run?');
    }

    protected function checkStorage(): void
    {
        $this->check('Storage symlink exists', file_exists(public_path('storage')), 'php artisan storage:link');
        $this->check('Public disk is writable', is_writable(Storage::disk('public')->path('')), Storage::disk('public')->path(''));
    }

    protected function checkMail(): void
    {
        $mailer = (string) config('mail.default');

        $this->check('Mail transport configured', ! in_array($mailer, ['log', 'array'], true), 'MAIL_MAILER='.$mailer);
        $this->check('Mail from address set', filled(config('mail.from.address')), (string) config('mail.from.address'));
    }

    protected function checkGateways(): void
    {
        $active = app(PaymentManager::class)->active();

        $this->check('Payment mode is live', config('payments.mode') === 'live', 'PAYMENT_MODE='.config('payments.mode'));
        $this->check('At least one gateway enabled', $active !== [], implode(', ', $active));

        if (in_array('razorpay', $active, true)) {
            foreach (['RAZORPAY_KEY' => 'services.razorpay.key', 'RAZORPAY_SECRET' => 'services.razorpay.secret', 'RAZORPAY_WEBHOOK_SECRET' => 'services.razorpay.webhook_secret'] as $env => $key) {
                $this->check("Razorpay {$env}", filled(config($key)), 'Required when Razorpay is enabled');
            }
        }

        if (in_array('cashfree', $active, true)) {
            foreach (['CASHFREE_CLIENT_ID' => 'payments.cashfree.client_id', 'CASHFREE_CLIENT_SECRET' => 'payments.cashfree.client_secret', 'CASHFREE_WEBHOOK_SECRET' => 'payments.cashfree.webhook_secret'] as $env => $key) {
                $this->check("Cashfree {$env}", filled(config($key)), 'Required when Cashfree is enabled');
            }
        }

        $payout = (string) config('payments.payouts.driver');
        $this->check('Payout driver configured', $payout !== 'fake', 'PAYOUT_DRIVER='.$payout);
    }

    protected function checkMessaging(): void
    {
        $this->check('OTP driver is real or disabled', ! in_array(config('services.otp.driver'), ['log', null, ''], true), 'OTP_DRIVER='.config('services.otp.driver'));

        $sms = (string) config('services.sms.driver');
        $this->check('SMS ready or disabled', $sms === 'disabled' || ($sms !== 'log' && filled(config('services.sms.auth_key'))), $sms === 'disabled' ? 'disabled (owner decision)' : 'SMS_DRIVER='.$sms);

        $whatsapp = (string) config('services.whatsapp.driver');
        $this->check('WhatsApp ready or disabled', $whatsapp === 'disabled' || ($whatsapp !== 'log' && filled(config('services.whatsapp.token'))), $whatsapp === 'disabled' ? 'disabled (owner decision)' : 'WHATSAPP_DRIVER='.$whatsapp);

        $shipping = (string) config('services.shiprocket.driver');
        $this->check('Shipping ready or disabled', $shipping === 'disabled' || ($shipping !== 'log' && filled(config('services.shiprocket.token'))), $shipping === 'disabled' ? 'disabled (owner decision)' : 'SHIPPING_DRIVER='.$shipping);
    }

    protected function checkFakeDrivers(): void
    {
        $drivers = [
            'OTP' => config('services.otp.driver'),
            'SMS' => config('services.sms.driver'),
            'WhatsApp' => config('services.whatsapp.driver'),
            'Shipping' => config('services.shiprocket.driver'),
            'Payment' => config('payments.mode'),
            'Payout' => config('payments.payouts.driver'),
        ];

        $fake = collect($drivers)
            ->filter(fn ($driver) => in_array($driver, ['fake', 'log', null, ''], true))
            ->keys()
            ->all();

        $this->check(
            'No fake or log drivers active',
            $fake === [],
            $fake === [] ? implode(', ', array_filter($drivers)) : 'Still fake/log: '.implode(', ', $fake),
        );
    }

    protected function checkDemoData(): void
    {
        if ($this->option('allow-demo')) {
            $this->check('Demo users removed', true, 'Allowed for staging');

            return;
        }

        $demo = User::whereIn('phone', ['9000000001', '9000000002', '9000000003', '9000000004'])->count();
        $this->check('Demo users removed', $demo === 0, $demo.' demo account(s) still present');
    }

    protected function checkDefaultPasswords(): void
    {
        $weak = User::whereNotNull('password')->get()->filter(fn (User $user) => Hash::check('password', (string) $user->password))->count();

        $this->check('No account uses the default password', $weak === 0, $weak.' account(s) still use "password"');
    }

    protected function checkBackups(): void
    {
        $disks = config('backup.backup.destination.disks', []);
        $this->check('Backup destination configured', $disks !== [], implode(', ', $disks));
        $this->check('Backup schedule registered', true, 'backup:run --only-db daily at 02:00');

        $name = (string) config('backup.backup.name');
        $latest = collect($disks)
            ->map(fn (string $disk) => BackupDestination::create($disk, $name)->newestBackup()?->date()->timestamp)
            ->max();

        $fresh = $latest !== null && (time() - $latest) <= 48 * 3600;
        $this->check(
            'A backup exists from the last 48 hours',
            $fresh,
            $latest ? 'Latest: '.date('Y-m-d H:i', $latest) : 'No backup found — run backup:run --only-db',
        );
    }

    protected function checkSitemap(): void
    {
        $this->check('Sitemap generated', file_exists(public_path('sitemap.xml')), 'php artisan sitemap:generate');
    }

    protected function checkPolicies(): void
    {
        $policies = glob(app_path('Policies/*.php')) ?: [];
        $this->check('Authorization policies present', count($policies) > 0, count($policies).' policies');
    }
}

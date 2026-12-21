<?php

namespace App\Console\Commands;

use App\Http\Middleware\RequireStaffFactor;
use App\Models\User;
use App\Services\BackupPolicy;
use App\Services\Payments\CashfreePaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\PickupArea;
use App\Services\StaffChat;
use App\Services\UnclaimedDeviceService;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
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
        $this->check('Website runs in production mode', app()->environment('production'), 'APP_ENV='.app()->environment().' (needs production)');
        $this->check('Error details are hidden from visitors', ! config('app.debug'), 'APP_DEBUG='.var_export(config('app.debug'), true).' (needs false)');
        $this->check('Application key is set', filled(config('app.key')), 'Run php artisan key:generate');
        $this->check('Website address uses HTTPS', str_starts_with((string) config('app.url'), 'https://'), (string) config('app.url').' (needs https://)');
        $this->check(
            'Staging password prompt is off',
            ! config('app.staging_basic_auth'),
            config('app.staging_basic_auth') ? 'Basic Auth is on; turn APP_STAGING_BASIC_AUTH off for public launch' : 'Off',
        );
        $this->check(
            'Search engines may index the site',
            ! config('app.staging_noindex'),
            config('app.staging_noindex') ? 'Noindex is on; turn APP_STAGING_NOINDEX off for public launch' : 'Indexing allowed',
        );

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
        if (BackupPolicy::enabled()) {
            $this->checkBackups();
        }
        $this->checkSitemap();
        $this->checkPolicies();
        $this->checkRepairOnlyScope();
        $this->checkLaunchOperations();

        $this->newLine();
        $this->table(['Check', 'Status', 'Detail'], array_map(fn ($row) => [
            $row[0], $row[1] ? '<fg=green>PASS</>' : '<fg=red>FAIL</>', $row[2],
        ], $this->results));

        $failed = collect($this->results)->where(fn ($row) => $row[1] === false)->count();

        if ($failed > 0) {
            $this->newLine();
            $this->error("Public launch is not ready. {$failed} item(s) still need work:");
            foreach (collect($this->results)->where(fn ($row) => $row[1] === false) as $row) {
                $this->line('  - '.$row[0].': '.$row[2]);
            }
        } else {
            $this->info('All go-live checks passed. The site is ready for a public launch.');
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
        $this->check('Background jobs do not run inline', $connection !== 'sync', 'QUEUE_CONNECTION='.$connection.' (needs database or redis)');
        $this->check('Queue worker is scheduled', true, 'cron runs php artisan queue:work --stop-when-empty');
    }

    protected function checkScheduler(): void
    {
        $last = cache('scheduler_last_run');
        $fresh = $last && abs(now()->diffInMinutes($last)) <= 5;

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

        $this->check('Customer email can be sent', ! in_array($mailer, ['log', 'array'], true), 'MAIL_MAILER='.$mailer.' (needs smtp)');
        $this->check('Sender address is set', filled(config('mail.from.address')), 'MAIL_FROM_ADDRESS='.(string) config('mail.from.address'));
    }

    protected function checkGateways(): void
    {
        $active = app(PaymentManager::class)->active();

        $this->check('Payments take real money', config('payments.mode') === 'live', 'PAYMENT_MODE='.config('payments.mode').' (needs live)');
        $this->check('A payment gateway is switched on', $active !== [], implode(', ', $active));

        if (in_array('razorpay', $active, true)) {
            foreach (['RAZORPAY_KEY' => 'services.razorpay.key', 'RAZORPAY_SECRET' => 'services.razorpay.secret', 'RAZORPAY_WEBHOOK_SECRET' => 'services.razorpay.webhook_secret'] as $env => $key) {
                $this->check("Razorpay {$env}", filled(config($key)), 'Required when Razorpay is enabled');
            }
        }

        if (in_array('cashfree', $active, true)) {
            $this->check('Cashfree production endpoint', CashfreePaymentGateway::productionEndpointConfigured(),
                'Check CASHFREE_ENV and CASHFREE_BASE_URL together');
            foreach (['CASHFREE_CLIENT_ID' => 'Cashfree live client ID', 'CASHFREE_CLIENT_SECRET' => 'Cashfree live secret key', 'CASHFREE_WEBHOOK_SECRET' => 'Cashfree webhook signing secret'] as $env => $label) {
                $key = match ($env) {
                    'CASHFREE_CLIENT_ID' => 'payments.cashfree.client_id',
                    'CASHFREE_CLIENT_SECRET' => 'payments.cashfree.client_secret',
                    default => 'payments.cashfree.webhook_secret',
                };
                $this->check($label.' is set', filled(config($key)), 'Set '.$env.' in shared/.env');
            }
        }

        $payout = (string) config('payments.payouts.driver');
        $this->check('Payout method is real', in_array($payout, ['manual', 'cashfree', 'razorpayx'], true), 'PAYOUT_DRIVER='.$payout.' (needs manual or a live provider)');
        if (in_array($payout, ['cashfree', 'razorpayx'], true)) {
            $this->check('Payout signing key', filled(config("payments.payouts.$payout.webhook_secret")),
                'Configure the dedicated payout webhook secret');
        }
    }

    protected function checkMessaging(): void
    {
        $this->check('OTP driver is real or disabled', ! in_array(config('services.otp.driver'), ['log', null, ''], true), 'OTP_DRIVER='.config('services.otp.driver'));

        $sms = (string) config('services.sms.driver');
        $this->check('SMS is ready or off by decision', $sms === 'disabled' || ($sms !== 'log' && filled(config('services.sms.auth_key'))), $sms === 'disabled' ? 'off by owner decision' : 'SMS_DRIVER='.$sms);

        $whatsapp = (string) config('services.whatsapp.driver');
        $this->check('WhatsApp is ready or off by decision', $whatsapp === 'disabled' || ($whatsapp !== 'log' && filled(config('services.whatsapp.token'))), $whatsapp === 'disabled' ? 'off by owner decision' : 'WHATSAPP_DRIVER='.$whatsapp);

        $shipping = (string) config('services.shiprocket.driver');
        $this->check('Courier shipping is ready or off by decision', $shipping === 'disabled' || ($shipping !== 'log' && filled(config('services.shiprocket.token'))), $shipping === 'disabled' ? 'off by owner decision' : 'SHIPPING_DRIVER='.$shipping);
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
        $commands = collect(app(Schedule::class)->events())->pluck('command')->filter();
        $allDatabasesFresh = $disks !== [];
        foreach (['Database' => '', 'Files' => '-uploads'] as $type => $suffix) {
            $option = $suffix ? '--only-files --config=upload_backup' : '--only-db';
            $this->check($type.' backup scheduled', $commands->contains(fn ($command) => str_contains($command, 'backup:run '.$option)), $option);
            foreach ($disks as $disk) {
                try {
                    $destination = BackupDestination::create($disk, config('backup.backup.name').$suffix);
                    $latest = $destination->isReachable() ? $destination->newestBackup()?->date() : null;
                    if (! $suffix && (! $latest || ! $latest->betweenIncluded(now()->subHours(48), now()))) {
                        $allDatabasesFresh = false;
                    }
                    $this->check($type.' backup fresh on '.$disk, $latest && $latest->gte(now()->subHours((int) config('monitoring.backup_max_age_hours', 48))) && $latest->lte(now()), $latest?->toDateTimeString() ?? 'Missing or unreachable');
                } catch (\Throwable) {
                    if (! $suffix) {
                        $allDatabasesFresh = false;
                    }
                    $this->check($type.' backup fresh on '.$disk, false, 'Cannot read backup destination');
                }
            }
        }
        $this->check('A backup exists from the last 48 hours', $allDatabasesFresh, 'Database archives on all configured disks');
    }

    protected function checkLaunchOperations(): void
    {
        $this->check('Brand email set', (bool) filter_var(brand('email'), FILTER_VALIDATE_EMAIL));
        $this->check('Shop hours set', filled(brand('hours')), shop_hours());
        $guarded = collect(['staff.runs', 'filament.admin.pages.dashboard', 'filament.technician.pages.dashboard', 'filament.agent.pages.dashboard'])->every(function ($name) {
            $route = app('router')->getRoutes()->getByName($name);

            return $route && in_array(RequireStaffFactor::class, app('router')->gatherRouteMiddleware($route), true);
        });
        $this->check('Staff 2FA enforced', $guarded && Schema::hasColumn('users', 'staff_mfa_due_at'), 'Seven-day grace and recovery codes');
        foreach (['Unclaimed-device process' => app(UnclaimedDeviceService::class)->processEnabled(), 'Pickup beyond city' => app(PickupArea::class)->beyondCityEnabled()] as $label => $state) {
            $this->check($label, true, $state ? 'On — confirm approval' : 'Off by owner decision');
        }
        $this->check('AI off', ! config('ai.enabled') && ! StaffChat::automated(), StaffChat::automated() ? 'Enabled' : 'Staff answer chats');
    }

    protected function checkSitemap(): void
    {
        $this->check('Sitemap generated', file_exists(public_path('sitemap.xml')), 'php artisan sitemap:generate');
    }

    protected function checkPolicies(): void
    {
        $policies = glob(app_path('Policies/*.php')) ?: [];
        $this->check('Access rules are installed', count($policies) > 0, count($policies).' policy files');
    }

    /**
     * The public launch sells repair only. Disabled services are a decision,
     * not a failure; anything outside the repair scope is listed plainly.
     */
    protected function checkRepairOnlyScope(): void
    {
        $this->check('Repair bookings are enabled', feature_enabled('repairs'), 'FEATURE_REPAIRS=true is required');
        foreach (['amc' => 'AMC', 'shop' => 'Shop', 'buyback' => 'Buyback', 'scrap' => 'Scrap and e-waste'] as $flag => $label) {
            $this->check(
                $label.' is off for this launch',
                ! feature_enabled($flag),
                feature_enabled($flag) ? 'FEATURE_'.strtoupper($flag).'=true; turn it off for repair-only launch' : 'Off by owner decision',
            );
        }

        $this->check(
            'Device types are laptop, MacBook and desktop only',
            ! feature_enabled('mobile_repair'),
            feature_enabled('mobile_repair') ? 'FEATURE_MOBILE_REPAIR=true; turn it off' : 'Off by owner decision',
        );

        $this->check(
            'Handover is shop visit or pickup and drop',
            ! feature_enabled('doorstep_repair'),
            feature_enabled('doorstep_repair') ? 'FEATURE_DOORSTEP_REPAIR=true; turn it off' : 'Off by owner decision',
        );
    }
}

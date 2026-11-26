<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Removes seeded demo accounts, their transactions and demo leads while keeping
 * the catalogue, pages and settings. Run before pointing real customers at a
 * staging copy that was seeded with demo data.
 */
class PurgeDemoData extends Command
{
    protected $signature = 'app:purge-demo-data {--force : Actually delete the demo data}';

    protected $description = 'Remove demo users, orders, jobs, pickups and demo leads, keeping the catalogue';

    /** Phones created by DatabaseSeeder::accessAndUsers(). */
    protected array $demoPhones = ['9000000001', '9000000002', '9000000003', '9000000004', '9000000005', '9000000006'];

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Refusing to delete data without --force.');
            $this->line('Re-run with: php artisan app:purge-demo-data --force');

            return self::FAILURE;
        }

        $userIds = User::whereIn('phone', $this->demoPhones)->pluck('id')->all();

        DB::transaction(function () use ($userIds): void {
            if ($userIds !== []) {
                $this->purgeUserTransactions($userIds);
                $this->purgeUsers($userIds);
            }

            $this->purgeLeads();
        });

        $this->info(count($userIds).' demo account(s) and their data removed; catalogue kept.');

        return self::SUCCESS;
    }

    /**
     * @param  list<int>  $userIds
     */
    protected function purgeUserTransactions(array $userIds): void
    {
        $orderIds = DB::table('orders')->whereIn('user_id', $userIds)->pluck('id')->all();
        $repairIds = DB::table('repair_jobs')->whereIn('user_id', $userIds)->pluck('id')->all();
        $buybackIds = DB::table('buyback_requests')->whereIn('user_id', $userIds)->pluck('id')->all();
        $scrapIds = DB::table('scrap_pickups')->whereIn('user_id', $userIds)->pluck('id')->all();
        $amcIds = DB::table('amc_contracts')->whereIn('user_id', $userIds)->pluck('id')->all();

        $this->purgePolymorphic('App\\Models\\Order', $orderIds);
        $this->purgePolymorphic('App\\Models\\RepairJob', $repairIds);
        $this->purgePolymorphic('App\\Models\\BuybackRequest', $buybackIds);
        $this->purgePolymorphic('App\\Models\\ScrapPickup', $scrapIds);
        $this->purgePolymorphic('App\\Models\\AmcContract', $amcIds);

        // Children first, then the parents (repair/shop/scrap children cascade in MySQL,
        // but deleting explicitly keeps SQLite-based CI installs working too).
        DB::table('repair_job_parts')->whereIn('repair_job_id', $repairIds)->delete();
        DB::table('repair_job_services')->whereIn('repair_job_id', $repairIds)->delete();
        DB::table('repair_status_logs')->whereIn('repair_job_id', $repairIds)->delete();
        DB::table('warranty_claims')->whereIn('repair_job_id', $repairIds)->delete();
        DB::table('repair_jobs')->whereIn('id', $repairIds)->delete();

        DB::table('order_items')->whereIn('order_id', $orderIds)->delete();
        DB::table('orders')->whereIn('id', $orderIds)->delete();

        DB::table('scrap_pickup_items')->whereIn('pickup_id', $scrapIds)->delete();
        DB::table('scrap_pickups')->whereIn('id', $scrapIds)->delete();

        DB::table('buyback_requests')->whereIn('id', $buybackIds)->delete();
        DB::table('amc_visits')->whereIn('contract_id', $amcIds)->delete();
        DB::table('amc_contracts')->whereIn('id', $amcIds)->delete();

        foreach (['push_subscriptions', 'reward_transactions', 'notification_logs', 'addresses', 'reviews'] as $table) {
            DB::table($table)->whereIn('user_id', $userIds)->delete();
        }

        $cartIds = DB::table('carts')->whereIn('user_id', $userIds)->pluck('id')->all();
        if ($cartIds !== []) {
            DB::table('cart_items')->whereIn('cart_id', $cartIds)->delete();
            DB::table('carts')->whereIn('id', $cartIds)->delete();
        }

        DB::table('otp_codes')->whereIn('phone', $this->demoPhones)->delete();
    }

    /**
     * @param  list<int>  $ids
     */
    protected function purgePolymorphic(string $type, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        DB::table('invoices')->where('invoiceable_type', $type)->whereIn('invoiceable_id', $ids)->delete();
        DB::table('payments')->where('payable_type', $type)->whereIn('payable_id', $ids)->delete();
        DB::table('payouts')->where('payable_type', $type)->whereIn('payable_id', $ids)->delete();
        DB::table('certificates')->where('certifiable_type', $type)->whereIn('certifiable_id', $ids)->delete();
    }

    /**
     * @param  list<int>  $userIds
     */
    protected function purgeUsers(array $userIds): void
    {
        DB::table('model_has_roles')->where('model_type', User::class)->whereIn('model_id', $userIds)->delete();
        DB::table('model_has_permissions')->where('model_type', User::class)->whereIn('model_id', $userIds)->delete();
        DB::table('personal_access_tokens')->where('tokenable_type', User::class)->whereIn('tokenable_id', $userIds)->delete();
        DB::table('users')->whereIn('id', $userIds)->delete();
    }

    protected function purgeLeads(): void
    {
        DB::table('contact_messages')->delete();
        DB::table('enquiries')->delete();
        DB::table('partner_applications')->delete();
        DB::table('business_quotes')->delete();
        DB::table('newsletter_subscribers')->delete();

        if (DB::getSchemaBuilder()->hasTable('activity_log')) {
            DB::table('activity_log')->where('description', 'like', '%demo%')->delete();
        }
    }
}

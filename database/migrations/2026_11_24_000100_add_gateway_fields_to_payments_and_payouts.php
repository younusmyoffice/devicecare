<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_gateway', 30)->nullable()->after('payment_method');
            $table->string('gateway_order_id')->nullable()->after('razorpay_order_id')->index();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_order_id')->nullable()->after('gateway_id')->index();
        });

        Schema::table('payouts', function (Blueprint $table) {
            $table->string('gateway', 30)->nullable()->after('method');
            $table->string('gateway_payout_id')->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->string('beneficiary_name')->nullable();
            $table->string('beneficiary_vpa', 120)->nullable();
            $table->string('beneficiary_account', 40)->nullable();
            $table->string('beneficiary_ifsc', 20)->nullable();
            $table->string('failure_reason')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->json('raw')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payouts', function (Blueprint $table) {
            $table->dropColumn([
                'gateway', 'gateway_payout_id', 'status', 'idempotency_key', 'beneficiary_name',
                'beneficiary_vpa', 'beneficiary_account', 'beneficiary_ifsc', 'failure_reason',
                'attempts', 'raw',
            ]);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('gateway_order_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_gateway', 'gateway_order_id']);
        });
    }
};

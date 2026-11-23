<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->string('gateway', 30)->default('razorpay');
            $table->string('gateway_id')->nullable()->index();
            $table->unsignedInteger('amount');
            $table->string('method', 20)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->json('raw')->nullable();
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->unsignedInteger('amount');
            $table->string('method', 20);
            $table->string('reference')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->morphs('invoiceable');
            $table->string('customer_name');
            $table->string('customer_gstin', 20)->nullable();
            $table->string('state')->nullable();
            $table->unsignedInteger('taxable_amount')->default(0);
            $table->unsignedInteger('cgst')->default(0);
            $table->unsignedInteger('sgst')->default(0);
            $table->unsignedInteger('igst')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->string('pdf_path')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });

        Schema::create('amc_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('price_per_device');
            $table->unsignedInteger('min_devices')->default(1);
            $table->unsignedSmallInteger('duration_months')->default(12);
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('amc_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('amc_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('company_name');
            $table->string('gstin', 20)->nullable();
            $table->unsignedInteger('devices_count')->default(1);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('amount')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('amc_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amc_contract_id')->constrained()->cascadeOnDelete();
            $table->timestamp('scheduled_for');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amc_visits');
        Schema::dropIfExists('amc_contracts');
        Schema::dropIfExists('amc_plans');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('payments');
    }
};

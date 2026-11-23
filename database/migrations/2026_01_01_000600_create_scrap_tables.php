<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrap_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 50)->nullable()->index();
            $table->string('unit', 10)->default('kg');
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('scrap_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrap_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('rate');
            $table->date('effective_from');
            $table->timestamps();
            $table->unique(['scrap_item_id', 'city_id', 'effective_from']);
            $table->index(['city_id', 'effective_from']);
        });

        Schema::create('scrap_pickups', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('household')->index();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->json('address_snapshot')->nullable();
            $table->string('pincode', 6)->nullable()->index();
            $table->date('slot_date')->nullable();
            $table->foreignId('time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('requested')->index();
            $table->unsignedInteger('estimated_amount')->default(0);
            $table->unsignedInteger('final_amount')->default(0);
            $table->decimal('weight_total', 10, 2)->default(0);
            $table->string('payout_method', 20)->nullable();
            $table->string('payout_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('customer_name');
            $table->string('customer_phone', 20);
            $table->text('notes')->nullable();
            $table->json('photos')->nullable();
            $table->timestamps();
        });

        Schema::create('scrap_pickup_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrap_pickup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scrap_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty_estimated', 10, 2)->default(0);
            $table->decimal('qty_actual', 10, 2)->nullable();
            $table->unsignedInteger('rate')->default(0);
            $table->unsignedInteger('amount')->default(0);
            $table->timestamps();
        });

        Schema::create('business_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->default('bulk_ewaste')->index();
            $table->string('company_name');
            $table->string('gstin', 20)->nullable();
            $table->string('contact_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->json('details')->nullable();
            $table->string('attachment_path')->nullable();
            $table->unsignedInteger('quoted_amount')->nullable();
            $table->string('status', 30)->default('new')->index();
            $table->text('notes')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->morphs('certifiable');
            $table->string('type', 30)->index();
            $table->string('number')->unique();
            $table->string('file_path')->nullable();
            $table->json('serials')->nullable();
            $table->decimal('weight_kg', 10, 2)->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('business_quotes');
        Schema::dropIfExists('scrap_pickup_items');
        Schema::dropIfExists('scrap_pickups');
        Schema::dropIfExists('scrap_rates');
        Schema::dropIfExists('scrap_items');
    }
};

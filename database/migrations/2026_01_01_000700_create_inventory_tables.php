<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_units', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('source_type', 30)->default('buyback')->index();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('device_model_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('serial_no')->nullable()->index();
            $table->string('imei', 40)->nullable();
            $table->string('grade', 10)->nullable();
            $table->unsignedInteger('purchase_cost')->default(0);
            $table->unsignedInteger('refurb_cost')->default(0);
            $table->string('stage', 30)->default('acquired')->index();
            $table->unsignedBigInteger('product_unit_id')->nullable();
            $table->unsignedInteger('sold_price')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('acquired_at')->nullable();
            $table->timestamp('listed_at')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();

            $table->index(['source_type', 'source_id']);
            $table->index(['stage', 'created_at']);
        });

        Schema::create('inventory_stage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_unit_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 30)->index();
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stage_logs');
        Schema::dropIfExists('inventory_units');
    }
};

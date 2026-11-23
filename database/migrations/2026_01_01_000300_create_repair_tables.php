<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('device_category_id')->nullable()->constrained('device_categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('device_model_id')->nullable()->constrained()->nullOnDelete();
            $table->json('device_details')->nullable();
            $table->string('service_mode', 20)->default('doorstep');
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->json('address_snapshot')->nullable();
            $table->string('pincode', 6)->nullable()->index();
            $table->date('slot_date')->nullable();
            $table->foreignId('time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('booked')->index();
            $table->text('diagnosis')->nullable();
            $table->unsignedInteger('quote_amount')->nullable();
            $table->timestamp('quote_sent_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->unsignedInteger('inspection_fee')->default(0);
            $table->unsignedInteger('services_total')->default(0);
            $table->unsignedInteger('parts_total')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->string('payment_status', 20)->default('pending')->index();
            $table->string('payment_method', 20)->nullable();
            $table->unsignedInteger('amount_paid')->default(0);
            $table->unsignedInteger('warranty_days')->default(30);
            $table->date('warranty_until')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('rating_comment')->nullable();
            $table->string('approval_token', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->json('photos')->nullable();
            $table->string('cancelled_reason')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['technician_id', 'slot_date']);
            $table->index(['status', 'slot_date']);
        });

        Schema::create('repair_job_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->timestamps();
        });

        Schema::create('repair_job_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('cost')->default(0);
            $table->unsignedInteger('price')->default(0);
            $table->timestamps();
        });

        Schema::create('repair_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_job_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->index();
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('issue');
            $table->string('status', 20)->default('open')->index();
            $table->text('resolution')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('repair_status_logs');
        Schema::dropIfExists('repair_job_parts');
        Schema::dropIfExists('repair_job_services');
        Schema::dropIfExists('repair_jobs');
    }
};

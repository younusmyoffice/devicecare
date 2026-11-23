<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyback_base_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_model_id')->constrained()->cascadeOnDelete();
            $table->string('variant')->default('default');
            $table->unsignedInteger('base_price');
            $table->unsignedInteger('floor_price')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['device_model_id', 'variant']);
        });

        Schema::create('buyback_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('device_categories')->nullOnDelete();
            $table->string('key')->unique();
            $table->string('question');
            $table->string('type', 20)->default('select');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('buyback_question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyback_question_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('deduction_type', 20)->default('fixed');
            $table->unsignedInteger('deduction_value')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('buyback_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('device_model_id')->nullable()->constrained()->nullOnDelete();
            $table->string('variant')->default('default');
            $table->json('answers')->nullable();
            $table->unsignedInteger('estimated_price')->default(0);
            $table->unsignedInteger('final_price')->nullable();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->json('address_snapshot')->nullable();
            $table->string('pincode', 6)->nullable()->index();
            $table->date('slot_date')->nullable();
            $table->foreignId('time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('requested')->index();
            $table->string('seller_name');
            $table->string('seller_phone', 20);
            $table->string('seller_email')->nullable();
            $table->string('id_proof_path')->nullable();
            $table->string('id_proof_type', 30)->nullable();
            $table->string('imei', 40)->nullable();
            $table->text('inspection_notes')->nullable();
            $table->json('inspection_checklist')->nullable();
            $table->json('photos')->nullable();
            $table->string('payout_method', 20)->nullable();
            $table->string('payout_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyback_requests');
        Schema::dropIfExists('buyback_question_options');
        Schema::dropIfExists('buyback_questions');
        Schema::dropIfExists('buyback_base_prices');
    }
};

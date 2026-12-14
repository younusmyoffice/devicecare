<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->foreignId('pickup_agent_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('device_intakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_job_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 20); // intake | handover
            $table->text('condition_notes');
            $table->text('visible_damage')->nullable();
            $table->json('accessories')->nullable();
            $table->string('serial_number')->nullable();
            $table->unsignedBigInteger('estimated_value')->default(0); // paise
            $table->json('photos')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->unique(['repair_job_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_agent_id');
        });
        Schema::dropIfExists('device_intakes');
    }
};

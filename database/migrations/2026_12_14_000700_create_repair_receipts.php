<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_job_id')->constrained();
            $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('method', 12);
            $table->unsignedBigInteger('amount');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_receipts');
    }
};

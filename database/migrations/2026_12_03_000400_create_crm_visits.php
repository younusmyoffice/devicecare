<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_visits', function (Blueprint $table) {
            $table->id();
            $table->uuid('visit')->unique();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->index();
            $table->timestamp('chatted_at')->nullable();
            $table->timestamp('converted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_visits');
    }
};

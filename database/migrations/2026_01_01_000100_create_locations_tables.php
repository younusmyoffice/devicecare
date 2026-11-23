<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('state')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('pincode', 6)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['city_id', 'slug']);
        });

        Schema::create('pincodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pincode', 6)->index();
            $table->boolean('repair_doorstep')->default(true);
            $table->boolean('pickup_drop')->default(true);
            $table->boolean('scrap_pickup')->default(true);
            $table->boolean('buyback')->default(true);
            $table->boolean('delivery')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['pincode', 'city_id']);
        });

        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_type', 20)->default('repair')->index();
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->unsignedInteger('capacity')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['city_id']);
        });
        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('pincodes');
        Schema::dropIfExists('areas');
        Schema::dropIfExists('cities');
    }
};

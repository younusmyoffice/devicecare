<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The native app (and its FCM/APNs token registration) was removed in Phase 10.
 * Web push subscriptions live in `push_subscriptions` and are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('device_tokens');
    }

    public function down(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 500)->unique();
            $table->string('platform', 20)->default('android');
            $table->string('app_version', 30)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }
};

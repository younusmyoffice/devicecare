<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Delivery hand-over code: when a repair reaches "Ready" the customer receives
 * a 6-digit code that the technician must enter before marking it delivered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->string('delivery_otp', 6)->nullable()->after('approval_token');
            $table->timestamp('delivery_otp_expires_at')->nullable()->after('delivery_otp');
        });
    }

    public function down(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->dropColumn(['delivery_otp', 'delivery_otp_expires_at']);
        });
    }
};

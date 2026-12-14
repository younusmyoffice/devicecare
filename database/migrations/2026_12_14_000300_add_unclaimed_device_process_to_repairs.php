<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reminder, notice and abandonment trail for devices left at the shop. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->timestamp('ready_at')->nullable()->after('completed_at');
            $table->unsignedTinyInteger('unclaimed_reminders_sent')->default(0)->after('ready_at');
            $table->timestamp('last_unclaimed_reminder_at')->nullable()->after('unclaimed_reminders_sent');
            $table->timestamp('abandonment_notice_at')->nullable()->after('last_unclaimed_reminder_at');
            $table->foreignId('abandonment_notice_by')->nullable()->after('abandonment_notice_at')->constrained('users')->nullOnDelete();
            $table->timestamp('abandoned_at')->nullable()->after('abandonment_notice_by');
            $table->text('abandoned_reason')->nullable()->after('abandoned_at');
            $table->foreignId('abandoned_by')->nullable()->after('abandoned_reason')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('abandonment_notice_by');
            $table->dropConstrainedForeignId('abandoned_by');
            $table->dropColumn(['ready_at', 'unclaimed_reminders_sent', 'last_unclaimed_reminder_at', 'abandonment_notice_at', 'abandoned_at', 'abandoned_reason']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_applications', function (Blueprint $table) {
            $table->char('submission_key', 64)->nullable()->unique();
        });
        foreach (['partner_invited' => 'Your DeviceCare partner application was approved. Sign in with your phone to accept within 48 hours: {{url}}', 'partner_rejected' => 'DeviceCare has reviewed and declined your partner application.'] as $key => $body) {
            DB::table('notification_templates')->insertOrIgnore(['key' => $key, 'channel' => 'sms', 'body' => $body, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('partner_applications', function (Blueprint $table) {
            $table->dropUnique(['submission_key']);
            $table->dropColumn('submission_key');
        });
        DB::table('notification_templates')->whereIn('key', ['partner_invited', 'partner_rejected'])->where('channel', 'sms')->delete();
    }
};

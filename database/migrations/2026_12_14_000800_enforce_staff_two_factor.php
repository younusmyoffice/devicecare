<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('staff_mfa_due_at')->nullable();
            $table->unsignedBigInteger('last_totp_step')->nullable();
        });
        DB::table('users')->where('type', 'staff')->orWhereIn('id', DB::table('model_has_roles')->where('model_type', User::class)->whereIn('role_id', DB::table('roles')->whereNotIn('name', ['customer', 'business_customer'])->select('id'))->select('model_id'))->update(['staff_mfa_due_at' => now()->addDays(7)]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['staff_mfa_due_at', 'last_totp_step']));
    }
};

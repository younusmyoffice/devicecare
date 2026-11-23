<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('amc_plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('visits_per_year')->default(4)->after('duration_months');
        });

        Schema::table('amc_contracts', function (Blueprint $table) {
            $table->foreignId('renewal_of_id')->nullable()->after('amc_plan_id')->constrained('amc_contracts')->nullOnDelete();
        });

        Schema::table('amc_visits', function (Blueprint $table) {
            $table->string('type', 20)->default('scheduled')->after('status');
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->json('checklist')->nullable();
            $table->json('photos')->nullable();
            $table->string('customer_otp', 10)->nullable();
            $table->timestamp('otp_verified_at')->nullable();
            $table->string('signed_by')->nullable();
            $table->string('report_path')->nullable();
            $table->text('recommendations')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('amc_visits', function (Blueprint $table) {
            $table->dropColumn([
                'type', 'check_in_at', 'check_out_at', 'checklist', 'photos', 'customer_otp',
                'otp_verified_at', 'signed_by', 'report_path', 'recommendations',
            ]);
        });

        Schema::table('amc_contracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('renewal_of_id');
        });

        Schema::table('amc_plans', function (Blueprint $table) {
            $table->dropColumn('visits_per_year');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The customer must accept an uncertain outcome before paid work starts. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->boolean('outcome_uncertain')->default(false)->after('diagnosis');
            $table->text('uncertain_reason')->nullable()->after('outcome_uncertain');
            $table->timestamp('outcome_acknowledged_at')->nullable()->after('uncertain_reason');
            $table->string('outcome_ack_channel', 20)->nullable()->after('outcome_acknowledged_at');
            $table->foreignId('outcome_acknowledged_by')->nullable()->after('outcome_ack_channel')->constrained('users')->nullOnDelete();
            $table->string('outcome_ack_ip', 45)->nullable()->after('outcome_acknowledged_by');
        });

        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->text('uncertain_offer')->nullable()->after('resolution');
        });
    }

    public function down(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('outcome_acknowledged_by');
            $table->dropColumn(['outcome_uncertain', 'uncertain_reason', 'outcome_acknowledged_at', 'outcome_ack_channel', 'outcome_ack_ip']);
        });

        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->dropColumn('uncertain_offer');
        });
    }
};

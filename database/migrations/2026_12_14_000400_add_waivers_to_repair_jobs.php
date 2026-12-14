<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A documented authority may waive part of a repair charge. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->unsignedBigInteger('waived_amount')->default(0)->after('total');
            $table->text('waived_reason')->nullable()->after('waived_amount');
            $table->foreignId('waived_by')->nullable()->after('waived_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('waived_at')->nullable()->after('waived_by');
        });
    }

    public function down(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('waived_by');
            $table->dropColumn(['waived_amount', 'waived_reason', 'waived_at']);
        });
    }
};

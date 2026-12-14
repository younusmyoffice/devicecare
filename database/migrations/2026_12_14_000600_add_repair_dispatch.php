<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_jobs', function (Blueprint $table) {
            $table->dateTime('drop_at')->nullable()->index();
            $table->timestamp('out_for_drop_at')->nullable();
            $table->timestamp('review_requested_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('repair_jobs', fn (Blueprint $table) => $table->dropColumn(['drop_at', 'out_for_drop_at', 'review_requested_at']));
    }
};

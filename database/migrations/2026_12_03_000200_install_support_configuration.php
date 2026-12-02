<?php

use App\Services\SupportConfiguration;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SupportConfiguration::install();
    }

    public function down(): void
    {
        // Retain operator-edited templates and existing staff grants on rollback.
    }
};

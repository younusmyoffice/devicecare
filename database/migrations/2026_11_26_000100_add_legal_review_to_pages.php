<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Legal pages are seeded as drafts. The flag is shown only in the admin panel
 * so the owner knows a lawyer must review the copy before launch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->boolean('needs_legal_review')->default(false)->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('needs_legal_review');
        });
    }
};

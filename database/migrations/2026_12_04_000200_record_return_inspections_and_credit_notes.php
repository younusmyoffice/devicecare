<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('inspection_passed')->nullable();
            $table->json('inspection_unit_ids')->nullable();
        });
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('invoice_id')->constrained();
            $table->foreignId('payment_id')->unique()->constrained();
            $table->unsignedInteger('amount');
            $table->timestamp('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_notes');
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['inspection_passed', 'inspection_unit_ids']));
    }
};

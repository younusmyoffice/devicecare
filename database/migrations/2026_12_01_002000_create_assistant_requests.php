<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject');
            $table->string('channel')->default('chat');
            $table->string('status')->default('open')->index();
            $table->timestamps();
        });
        Schema::create('ai_action_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('action');
            $table->string('fingerprint', 64);
            $table->string('code');
            $table->timestamps();
            $table->unique(['conversation_id', 'action', 'fingerprint'], 'ai_receipt_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_action_receipts');
        Schema::dropIfExists('tickets');
    }
};

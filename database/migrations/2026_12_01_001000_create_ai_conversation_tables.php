<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id')->nullable()->index();
            $table->string('channel')->default('web');
            $table->string('locale', 12)->default('en');
            $table->string('status')->default('active')->index();
            $table->string('verified_phone_hash', 64)->nullable();
            $table->timestamp('verified_until')->nullable();
            $table->unsignedBigInteger('ticket_id')->nullable()->index();
            $table->unsignedBigInteger('total_tokens')->default(0);
            $table->unsignedBigInteger('total_cost_paise')->default(0);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
        });
        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role', 20);
            $table->json('content');
            $table->json('tool_calls')->nullable();
            foreach (['input_tokens', 'output_tokens', 'cache_read_tokens', 'cost_paise', 'latency_ms'] as $column) {
                $table->unsignedInteger($column)->default(0);
            }
            $table->string('model')->nullable();
            $table->string('stop_reason')->nullable();
            $table->string('feedback')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbound_support_receipts', function (Blueprint $table) {
            $table->string('event_key', 64)->primary();
            $table->string('sender_key', 64);
            $table->string('delivery_key', 64)->unique();
            $table->foreignId('ticket_id')->nullable()->constrained()->cascadeOnDelete();
        });
        Schema::create('support_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_message_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->longText('contents');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_attachments');
        Schema::dropIfExists('inbound_support_receipts');
    }
};

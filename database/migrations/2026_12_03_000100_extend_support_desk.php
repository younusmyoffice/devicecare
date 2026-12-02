<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('priority', 16)->default('normal')->index();
            $table->string('category', 80)->default('general')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('merged_into_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->nullableMorphs('related');
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 20)->nullable();
            foreach (['first_response_due_at', 'resolution_due_at', 'first_response_at', 'resolved_at', 'breached_at'] as $column) {
                $table->dateTime($column)->nullable()->index();
            }
            $table->unsignedTinyInteger('csat')->nullable();
        });
        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_internal')->default(false);
            $table->text('body');
            $table->json('attachments')->nullable();
            $table->timestamps();
        });
        Schema::create('canned_replies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });
        Schema::create('sla_policies', function (Blueprint $table) {
            $table->id();
            $table->string('priority', 16)->unique();
            $table->unsignedInteger('response_minutes');
            $table->unsignedInteger('resolution_minutes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_policies');
        Schema::dropIfExists('canned_replies');
        Schema::dropIfExists('ticket_messages');
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropConstrainedForeignId('merged_into_id');
            $table->dropMorphs('related');
            $table->dropColumn(['priority', 'category', 'contact_email', 'contact_phone', 'first_response_due_at', 'resolution_due_at', 'first_response_at', 'resolved_at', 'breached_at', 'csat']);
        });
    }
};

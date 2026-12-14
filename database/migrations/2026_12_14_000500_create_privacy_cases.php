<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** DPDP request cases, grievances, and a record of every consent choice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privacy_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 25)->nullable();
            $table->string('type', 30)->index(); // export, deletion, correction, consent_withdrawal, nomination
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('received')->index();
            $table->string('channel', 20)->default('account');
            $table->string('ip', 45)->nullable();
            $table->dateTime('due_at')->index();
            $table->timestamp('completed_at')->nullable();
            $table->text('outcome')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('grievances', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 25)->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('related_code', 40)->nullable();
            $table->string('status', 20)->default('received')->index();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->dateTime('due_acknowledge_at')->index();
            $table->dateTime('due_resolve_at')->index();
            $table->text('resolution')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_key', 30)->index(); // cookie, marketing
            $table->string('value', 30);
            $table->string('version', 30);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('marketing_opt_in_at')->nullable()->after('cart_followup_consent_at');
            $table->timestamp('marketing_opt_out_at')->nullable()->after('marketing_opt_in_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['marketing_opt_in_at', 'marketing_opt_out_at']);
        });
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('grievances');
        Schema::dropIfExists('privacy_requests');
    }
};

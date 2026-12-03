<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('source_type', 100);
            $t->unsignedBigInteger('source_id');
            $t->string('event', 50);
            $t->string('detail')->nullable();
            $t->timestamp('occurred_at');
            $t->string('creation_key', 150)->nullable()->unique();
            $t->index(['user_id', 'occurred_at']);
        });
        Schema::create('customer_tags', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
        });
        Schema::create('customer_tag_user', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id', 'customer_tag_id']);
        });
        Schema::create('customer_segments', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->json('filters');
            $t->timestamps();
        });
        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('source_type', 100);
            $t->unsignedBigInteger('source_id');
            $t->unique(['source_type', 'source_id']);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 25)->nullable();
            $t->string('stage', 20)->default('new')->index();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('follow_up_on')->nullable()->index();
            $t->text('notes')->nullable();
            $t->foreignId('converted_customer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('crm_follow_ups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('body');
            $t->date('due_on')->nullable()->index();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
        Schema::table('users', fn (Blueprint $t) => $t->timestamp('cart_followup_consent_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('cart_followup_consent_at'));
        foreach (['crm_follow_ups', 'leads', 'customer_segments', 'customer_tag_user', 'customer_tags', 'customer_activities'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

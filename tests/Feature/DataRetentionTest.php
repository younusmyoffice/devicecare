<?php

use App\Models\AiConversation;
use App\Models\Invoice;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\WarrantyClaim;
use App\Services\InvoiceService;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

it('never prunes repair, invoice, payment or warranty records inside ten years', function () {
    $job = RepairJob::query()->whereNotNull('quote_amount')->firstOrFail();
    $job->update(['created_at' => now()->subYears(9), 'updated_at' => now()->subYears(9)]);
    $invoice = app(InvoiceService::class)->forRepair($job);
    Invoice::whereKey($invoice->id)->update(['created_at' => now()->subYears(9), 'updated_at' => now()->subYears(9)]);
    $payments = DB::table('payments')->count();
    $claims = DB::table('warranty_claims')->count();

    $this->artisan('ai:prune')->assertSuccessful();
    $this->artisan('tickets:prune')->assertSuccessful();
    $this->artisan('model:prune')->assertSuccessful();

    expect(RepairJob::whereKey($job->id)->exists())->toBeTrue()
        ->and(Invoice::whereKey($invoice->id)->exists())->toBeTrue()
        ->and(DB::table('payments')->count())->toBe($payments)
        ->and(DB::table('warranty_claims')->count())->toBe($claims);
});

it('keeps a chat linked to an open ticket and prunes an idle chat after 180 days', function () {
    $old = now()->subDays(200);
    $idle = AiConversation::create(['channel' => 'web']);
    $idle->forceFill(['uuid' => 'idle-chat', 'status' => 'closed', 'created_at' => $old, 'updated_at' => $old])->save();

    $ticket = Ticket::create(['code' => 'TKT-RET1', 'subject' => 'Open', 'channel' => 'chat', 'status' => 'open', 'priority' => 'normal']);
    $linked = AiConversation::create(['channel' => 'web']);
    $linked->forceFill(['uuid' => 'linked-chat', 'status' => 'active', 'ticket_id' => $ticket->id, 'created_at' => $old, 'updated_at' => $old])->save();

    expect($linked->fresh()->ticket_id)->toBe($ticket->id);

    $this->artisan('ai:prune')->assertSuccessful();

    expect(AiConversation::where('uuid', 'idle-chat')->exists())->toBeFalse()
        ->and(AiConversation::where('uuid', 'linked-chat')->exists())->toBeTrue();
});

it('does not make financial models prunable', function () {
    foreach ([RepairJob::class, Invoice::class, Payment::class, WarrantyClaim::class] as $model) {
        expect(class_uses_recursive($model))->not->toContain(MassPrunable::class)
            ->not->toContain(Prunable::class);
    }
});

it('purges expired challenges only and preserves recent chat activity despite short settings', function () {
    Setting::set('ai.chat_retention_days', 1);
    foreach ([-1, 5] as $minutes) {
        OtpCode::create(['phone' => '9999999999', 'code' => '111111', 'purpose' => 'login', 'expires_at' => now()->addMinutes($minutes)]);
    }
    $conversation = AiConversation::create(['channel' => 'web']);
    $conversation->forceFill(['updated_at' => now()->subDays(179)])->save();
    $this->artisan('privacy:prune-challenges')->assertSuccessful();
    $this->artisan('ai:prune')->assertSuccessful();
    expect(OtpCode::where('phone', '9999999999')->sole()->expires_at->isFuture())->toBeTrue()->and($conversation->fresh())->not->toBeNull();
});

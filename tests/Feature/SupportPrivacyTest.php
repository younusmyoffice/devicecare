<?php

use App\Models\AiConversation;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SupportPrivacy;
use Illuminate\Support\Facades\DB;

it('keeps raw chat for its owner and masks email and telephone values in analytics', function () {
    $raw = 'Email user+shop@example.com or call +91 91234 56789.';
    $chat = AiConversation::create([]);
    $entry = $chat->messages()->create(['role' => 'user', 'content' => $raw]);
    expect($entry->refresh()->analytics_text)->toBe('Email [email] or call ••••6789.')->and($entry->content)->toBe($raw);
    $entry->update(['content' => 'Try 9988776655']);
    expect($entry->analytics_text)->toBe('Try ••••6655');
});

it('exports only owned support records and public replies and anonymises them on deletion', function () {
    $owner = User::factory()->create();
    $chat = AiConversation::create(['user_id' => $owner->id]);
    $chat->messages()->create(['role' => 'user', 'content' => 'Personal chat text']);
    $ticket = Ticket::create(['user_id' => $owner->id, 'code' => 'TKT-OWNER', 'subject' => 'Warranty', 'channel' => 'chat', 'contact_email' => $owner->email]);
    $ticket->messages()->create(['body' => 'Public reply']);
    $ticket->messages()->create(['body' => 'Secret staff note', 'is_internal' => true]);
    $other = User::factory()->create();
    AiConversation::create(['user_id' => $other->id])->messages()->create(['role' => 'user', 'content' => 'Another customer']);
    $this->actingAs($owner)->get(route('account.data.export'))->assertOk()->assertSee('Personal chat text')->assertSee('Public reply')->assertDontSee('Secret staff note')->assertDontSee('Another customer');
    expect(app(SupportPrivacy::class)->export($owner)['activities']->count())->toBeGreaterThan(0);
    $owner->delete();
    expect($chat->refresh()->user_id)->toBeNull()->and($chat->messages()->first()->content)->toBe('[removed]')
        ->and($ticket->refresh()->contact_email)->toBeNull()->and($ticket->messages()->where('body', '!=', '[removed]')->exists())->toBeFalse()
        ->and(DB::table('customer_activities')->where('user_id', $owner->id)->exists())->toBeFalse();
});

it('prunes expired history while retaining recent messages and open cases', function () {
    $this->travel(-400)->days();
    $old = AiConversation::create([]);
    $active = AiConversation::create([]);
    $closed = Ticket::create(['code' => 'TKT-OLD', 'channel' => 'web', 'subject' => 'Old', 'status' => 'closed']);
    $open = Ticket::create(['code' => 'TKT-OPEN', 'channel' => 'web', 'subject' => 'Active', 'status' => 'open']);
    $linked = AiConversation::create([]);
    $linked->forceFill(['ticket_id' => $open->id])->save();
    $this->travelBack();
    $active->messages()->create(['role' => 'user', 'content' => 'Recent']);
    $this->artisan('ai:prune')->assertSuccessful();
    $this->artisan('tickets:prune')->assertSuccessful();
    expect($old->fresh())->toBeNull()->and($closed->fresh())->toBeNull()->and($active->fresh())->not->toBeNull()->and($open->fresh())->not->toBeNull()->and($linked->fresh())->not->toBeNull();
});

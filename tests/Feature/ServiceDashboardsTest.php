<?php

use App\Models\AiConversation;
use App\Models\City;
use App\Models\CustomerSegment;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SupportAnalytics;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('reports support AI and CRM measurements for a known city and customer cohort', function () {
    $this->travelTo(now()->setTime(12, 0));
    $city = City::create(['name' => 'Test city', 'state' => 'KA', 'slug' => 'test-city']);
    $customer = User::factory()->create(['city_id' => $city->id]);
    $staff = User::factory()->create(['type' => 'staff', 'name' => 'Support One']);
    $ticket = Ticket::create(['user_id' => $customer->id, 'assigned_to' => $staff->id, 'code' => 'TKT-MET', 'subject' => 'Support', 'category' => 'refund', 'channel' => 'chat', 'status' => 'resolved', 'csat' => 4, 'first_response_at' => now()->addMinutes(25), 'resolved_at' => now()->addMinutes(90), 'breached_at' => now()]);
    Ticket::create(['user_id' => $customer->id, 'code' => 'TKT-OPEN', 'subject' => 'Question', 'channel' => 'web', 'category' => 'general', 'status' => 'open']);
    $chat = AiConversation::create(['user_id' => $customer->id]);
    $chat->forceFill(['ticket_id' => $ticket->id, 'status' => 'closed', 'total_cost_paise' => 8])->save();
    AiConversation::create(['user_id' => $customer->id])->forceFill(['status' => 'closed'])->save();
    AiConversation::create(['user_id' => User::factory()->create()->id]);
    $chat->messages()->create(['role' => 'user', 'content' => 'Price?']);
    $chat->messages()->create(['role' => 'assistant', 'content' => 'Price lookup', 'tool_calls' => ['product_search'], 'input_tokens' => 30, 'cache_read_tokens' => 10, 'cost_paise' => 8, 'stop_reason' => 'tool_use']);
    $chat->messages()->create(['role' => 'assistant', 'content' => 'Unavailable', 'stop_reason' => 'refusal', 'feedback' => 'down']);
    Order::factory()->paid()->count(2)->create(['user_id' => $customer->id, 'total' => 1200]);
    Lead::create(['name' => 'Won', 'source_type' => 'test', 'source_id' => 1, 'stage' => 'won', 'city_id' => $city->id]);
    Lead::create(['name' => 'Open', 'source_type' => 'test', 'source_id' => 2, 'stage' => 'new', 'city_id' => $city->id]);
    CustomerSegment::create(['name' => 'Everyone', 'filters' => []]);
    DB::table('crm_visits')->insert(['visit' => (string) Str::uuid(), 'created_at' => now(), 'chatted_at' => now(), 'converted_at' => now(), 'city_id' => $city->id]);
    $report = app(SupportAnalytics::class)->report(today(), today()->endOfDay(), $city->id);
    expect($report['Support'])->toEqual(['Open tickets' => 1, 'First response (mean minutes)' => 25, 'Resolution (mean minutes)' => 90, 'SLA breaches' => 1, 'Mean CSAT' => 4, 'Tickets by channel' => ['web' => 1, 'chat' => 1], 'Tickets by category' => ['general' => 1, 'refund' => 1], 'Resolved by assigned agent' => ['Support One (#'.$staff->id.')' => 1]]);
    expect($report['AI'])->toEqual(['Conversations' => 2, 'Messages' => 3, 'Closed without handoff (%)' => 50, 'Handoff reasons' => ['refund' => 1], 'Top intents (first tool per conversation)' => ['product_search' => 1], 'Tool calls' => ['product_search' => 1], 'Daily cost (paise)' => [today()->toDateString() => 8], 'Mean cost per conversation (paise)' => 4, 'Cached input tokens (%)' => 25, 'Failed answers' => 1, 'Thumbs down' => 1]);
    expect($report['CRM'])->toEqual(['New customers' => 1, 'Repeat buyers (%)' => 100, 'New customer cohort lifetime value (paise)' => 2400, 'Funnel (visiting sessions)' => ['Visited' => 1, 'Opened chat' => 1, 'Then booked or ordered' => 1], 'Lead conversion (%)' => 50, 'Segment sizes in new customer cohort' => ['Everyone' => 1]]);
    expect(app(SupportAnalytics::class)->report(today()->subWeek(), today()->subDay(), $city->id)['Support']['Open tickets'])->toBe(0);
});

it('limits the review to authorized staff and flagged assistant answers', function () {
    $staff = User::factory()->create(['type' => 'staff']);
    $staff->assignRole('super_admin');
    $chat = AiConversation::create([]);
    $chat->messages()->create(['role' => 'assistant', 'content' => 'Flagged answer', 'feedback' => 'down']);
    $chat->messages()->create(['role' => 'assistant', 'content' => 'Unflagged answer']);
    $this->actingAs($staff)->get('/admin/ai-review')->assertOk()->assertSee('Flagged answer')->assertDontSee('Unflagged answer');
    $this->actingAs(User::factory()->create())->get('/admin/ai-review')->assertForbidden();
});

it('attributes bookings to an observed chat in the visiting session', function () {
    $user = User::factory()->create();
    $initialVisits = DB::table('crm_visits')->count();
    $response = $this->actingAs($user)->get('/')->assertSuccessful();
    $sessionCookie = $response->getCookie(config('session.cookie'));
    expect($sessionCookie)->not->toBeNull();
    $this->withCookie(config('session.cookie'), $sessionCookie->getValue());
    $visit = session('crm_visit');
    expect($visit)->not->toBeEmpty();
    Order::factory()->create(['user_id' => $user->id]);
    $row = fn () => DB::table('crm_visits')->where('visit', $visit)->first();
    expect($row()->converted_at)->toBeNull();
    AiConversation::create(['user_id' => $user->id]);
    expect($row()->chatted_at)->not->toBeNull();
    Order::factory()->create(['user_id' => $user->id]);
    expect($row()->converted_at)->not->toBeNull();
    $this->get('/')->assertSuccessful();
    expect(session('crm_visit'))->toBe($visit)
        ->and(DB::table('crm_visits')->count())->toBe($initialVisits + 1);
});

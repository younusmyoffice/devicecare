<?php

use App\Enums\TicketStatus;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\Support\FakeInboundDriver;
use App\Services\TicketService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

it('counts support minutes across the weekend and before opening', function () {
    $service = app(TicketService::class);
    expect($service->deadline(CarbonImmutable::parse('2026-12-04 17:30'), 90)->format('Y-m-d H:i'))->toBe('2026-12-07 10:00')
        ->and($service->deadline(CarbonImmutable::parse('2026-12-07 07:00'), 30)->format('H:i'))->toBe('09:30');
});

it('opens a ticket, records a customer reply and closes it', function () {
    $service = app(TicketService::class);
    $customer = User::factory()->create();
    $ticket = $service->open('web', 'Warranty question', $customer);
    expect($ticket->code)->toStartWith('TKT-');
    $service->reply($ticket, $customer, 'Please check my warranty.');
    $service->transition($ticket, TicketStatus::Resolved);
    $service->transition($ticket, TicketStatus::Closed);
    expect($ticket->refresh()->status)->toBe('closed')->and($ticket->messages()->count())->toBe(1);
});

it('keeps staff notes out of the account and rejects other customers', function () {
    $user = User::factory()->create();
    $ticket = app(TicketService::class)->open('web', 'Screen repair', $user);
    $ticket->messages()->create(['body' => 'Internal diagnosis', 'is_internal' => true]);
    $this->actingAs($user)->get(route('account.tickets.show', $ticket->code))->assertOk()->assertDontSee('Internal diagnosis');
    $this->post(route('account.tickets.reply', $ticket->code), ['body' => 'Thanks'])->assertRedirect();
    $this->post(route('account.tickets.rate', $ticket->code), ['csat' => 4])->assertConflict();
    $this->actingAs(User::factory()->create())->get(route('account.tickets.show', $ticket->code))->assertNotFound();
    $this->post(route('account.tickets.close', $ticket->code))->assertNotFound();
});

it('accepts inbound messages without treating the sender as an authenticated customer', function ($channel, $sender) {
    $ticket = (new FakeInboundDriver($channel))->receive($sender, 'Warranty', 'How long is the warranty?');
    expect($ticket->channel)->toBe($channel)->and($ticket->user_id)->toBeNull()
        ->and($ticket->messages()->firstOrFail()->body)->toBe('How long is the warranty?');
})->with([['email', 'customer@example.test'], ['whatsapp', '+919876543210']]);

it('assigns, notifies and merges tickets without crossing customer accounts', function () {
    $customer = User::factory()->create();
    $agent = User::factory()->create();
    $agent->assignRole('support_agent');
    $service = app(TicketService::class);
    $source = $service->open('web', 'First', $customer);
    $target = $service->open('web', 'Second', $customer);
    $service->assign($source, $agent);
    $service->reply($source, $agent, 'Private staff note', true);
    expect($source->refresh()->first_response_at)->toBeNull();
    $service->reply($source, $agent, 'Public reply');
    expect($source->refresh()->first_response_at)->not->toBeNull();
    $this->assertDatabaseHas('notification_logs', ['template_key' => 'ticket_reply', 'user_id' => $customer->id]);
    $other = $service->open('web', 'Other', User::factory()->create());
    expect(fn () => $service->merge($source, $other->code))->toThrow(ValidationException::class);
    $service->merge($source, $target->code);
    expect($source->refresh()->status)->toBe('closed')->and($target->messages()->count())->toBe(2);
});

it('marks an overdue ticket once and leaves resolved tickets alone', function () {
    $agent = User::factory()->create();
    $agent->assignRole('support_agent');
    $ticket = app(TicketService::class)->open('web', 'Waiting');
    $ticket->update(['first_response_due_at' => now()->subMinute(), 'assigned_to' => $agent->id]);
    $this->artisan('tickets:check-sla')->assertSuccessful();
    expect($ticket->refresh()->breached_at)->not->toBeNull();
    $count = NotificationLog::where('template_key', 'ticket_overdue')->count();
    expect($count)->toBeGreaterThan(0);
    $this->artisan('tickets:check-sla')->assertSuccessful();
    expect(NotificationLog::where('template_key', 'ticket_overdue')->count())->toBe($count);
    $done = app(TicketService::class)->open('web', 'Done');
    app(TicketService::class)->transition($done, TicketStatus::Resolved);
    $done->update(['resolution_due_at' => now()->subDay()]);
    $this->artisan('tickets:check-sla')->assertSuccessful();
    expect($done->refresh()->breached_at)->toBeNull();
});

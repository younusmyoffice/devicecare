<?php

use App\Livewire\Chat\Widget;
use App\Models\AiConversation;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Ai\AssistantService;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\ToolRegistry;
use Livewire\Livewire;

beforeEach(function () {
    config(['ai.enabled' => true, 'ai.daily_budget_paise' => 100]);
    $this->actingAs($owner = User::factory()->create());
    $this->chat = AiConversation::create(['user_id' => $owner->id])->refresh();
    $this->provider = new FakeAiClient;
    $this->service = new AssistantService($this->provider, app(ToolRegistry::class));
});

it('hands a support request to staff and makes no later provider calls', function ($text, $category) {
    expect($this->service->reply($this->chat, $text)->reason)->toBe('handed_off');
    $ticket = Ticket::findOrFail($this->chat->refresh()->ticket_id);
    expect($ticket->category)->toBe($category)->and($this->chat->messages()->first()->content)->toBe($text)
        ->and($this->service->reply($this->chat, 'Hello')->reason)->toBe('closed')->and($this->provider->requests)->toBeEmpty();
})->with([['I am furious', 'complaint'], ['File a complaint', 'complaint'], ['मुझे रिफंड चाहिए', 'refund'], ['Warranty dispute', 'dispute'], ['Legal notice', 'dispute'], ['Agent se baat', 'human_requested']]);

it('escalates after two consecutive failed answers and displays only public staff replies', function () {
    $this->provider->responses = [new RuntimeException, new RuntimeException];
    expect($this->service->reply($this->chat, 'Hello')->reason)->toBe('provider_error')
        ->and($this->service->reply($this->chat, 'Please try again')->reason)->toBe('handed_off');
    $ticket = Ticket::findOrFail($this->chat->refresh()->ticket_id);
    expect($ticket->category)->toBe('unanswered');
    $ticket->messages()->create(['body' => 'I can help.']);
    $ticket->messages()->create(['body' => 'Private note', 'is_internal' => true]);
    Livewire::test(Widget::class)->assertSee('I can help.')->assertDontSee('Private note')->assertSee('Expected reply by');
});

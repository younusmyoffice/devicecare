<?php

use App\Livewire\Chat\Widget;
use App\Models\AiConversation;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

it('loads the chat frame only when support is enabled and isolates transcripts', function () {
    config(['ai.enabled' => false]);
    $this->get('/support/chat')->assertNotFound();
    config(['ai.enabled' => true, 'ai.daily_budget_paise' => 100]);
    $owner = User::factory()->create();
    $this->actingAs($owner)->get('/support/chat')->assertOk()->assertSee('DeviceCare support');
    $widget = Livewire::test(Widget::class)->set('message', 'Hello')->call('send')->assertSee('How can I help');
    $chat = AiConversation::findOrFail($widget->get('conversationId'));
    $answer = $chat->messages()->where('role', 'assistant')->firstOrFail();
    $widget->call('feedback', $answer->id, 'up')->call('finish', 5);
    expect($answer->refresh()->feedback)->toBe('up')->and($chat->refresh()->rating)->toBe(5);
    $this->get(route('account.chats.show', $chat->uuid))->assertOk()->assertSee('Hello');
    $this->actingAs(User::factory()->create())->get(route('account.chats.show', $chat->uuid))->assertNotFound();
});

it('rejects feedback on another conversation and invalid ratings', function () {
    config(['ai.enabled' => true]);
    $this->actingAs(User::factory()->create());
    $widget = Livewire::test(Widget::class);
    $id = $widget->get('conversationId');
    $other = AiConversation::create(['user_id' => User::factory()->create()->id]);
    $answer = $other->messages()->create(['role' => 'assistant', 'content' => 'Private']);
    expect(fn () => $widget->call('feedback', $answer->id, 'down'))
        ->toThrow(ModelNotFoundException::class);
    expect($answer->refresh()->feedback)->toBeNull();
    Livewire::test(Widget::class)->call('finish', 6)->assertStatus(422);
    expect(AiConversation::findOrFail($id)->rating)->toBeNull();
});

it('resumes the same active conversation for a signed-in customer', function () {
    config(['ai.enabled' => true]);
    $this->actingAs(User::factory()->create());
    $first = Livewire::test(Widget::class)->get('conversationId');
    expect(Livewire::test(Widget::class)->get('conversationId'))->toBe($first);
});

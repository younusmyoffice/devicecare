<?php

use App\Models\AiConversation;
use App\Models\City;
use App\Models\Pincode;
use App\Models\User;
use App\Services\Ai\ToolRegistry;
use Symfony\Component\HttpKernel\Exception\HttpException;

dataset('support writes', [
    ['request_callback', ['subject' => 'Repair estimate'], 'enquiries'],
    ['create_pickup_request', ['pincode' => '560001'], 'scrap_pickups'],
    ['create_ticket', ['subject' => 'Warranty claim'], 'tickets'],
    ['handoff_to_human', ['subject' => 'Speak to staff'], 'tickets'],
]);

it('creates a request once across duplicate assistant calls', function ($tool, $input, $table) {
    $this->actingAs($user = User::factory()->create(['phone' => '9123456789']));
    $chat = AiConversation::create(['user_id' => $user->id]);
    if ($tool === 'create_pickup_request') {
        $city = City::create(['name' => 'Bengaluru', 'slug' => 'bengaluru']);
        Pincode::create(['city_id' => $city->id, 'pincode' => '560001', 'scrap_pickup' => true, 'is_active' => true]);
    }
    $registry = app(ToolRegistry::class);
    $result = $registry->execute($chat, $tool, $input);
    expect($result)->toHaveKey('code')->and($registry->execute($chat, $tool, $input))->toBe($result);
    $this->assertDatabaseCount($table, 1);
    $this->assertDatabaseCount('ai_action_receipts', 1);
    if ($table === 'tickets') {
        expect($chat->refresh()->status)->toBe('handed_off')->and($chat->ticket_id)->not->toBeNull();
    }
})->with('support writes');

it('rejects a write attributed to a different conversation owner', function ($tool, $input, $table) {
    $owner = User::factory()->create();
    $this->actingAs(User::factory()->create());
    $chat = AiConversation::create(['user_id' => $owner->id]);
    expect(fn () => app(ToolRegistry::class)->execute($chat, $tool, $input))
        ->toThrow(HttpException::class);
    $this->assertDatabaseCount($table, 0);
})->with('support writes');

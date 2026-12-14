<?php

use App\Models\AiConversation;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Ai\AssistantService;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\ToolRegistry;

beforeEach(function () {
    $this->seed();
    config(['ai.enabled' => true, 'ai.daily_budget_paise' => 1000, 'features.shop' => false, 'features.buyback' => false, 'features.scrap' => false, 'features.amc' => false, 'features.doorstep_repair' => false, 'features.mobile_repair' => false]);
    $this->client = new FakeAiClient;
    $this->assistant = new AssistantService($this->client, app(ToolRegistry::class));
});
it('grounds answers in live entries and sends unverified and payment questions to staff without provider calls', function () {
    Setting::set('brand.hours', 'Mon–Sat, 09:00–20:00');
    $service = Service::availableForRepair()->firstOrFail();
    $service->update(['name' => 'Example screen service', 'base_price' => 122200]);
    Page::updateOrCreate(['slug' => 'privacy-policy'], ['title' => 'Privacy', 'body' => 'Reviewed', 'needs_legal_review' => false, 'is_published' => true]);
    foreach (['Hours' => '09:00', 'Warranty' => '30-day', 'diagnosis' => 'free', 'price of Example screen service' => money(122200), 'pickup 560005' => 'available', 'privacy policy' => 'privacy-policy'] as $question => $expected) {
        expect($this->assistant->reply(AiConversation::create([]), $question)->text)->toContain($expected);
    }
    foreach (['Do you pay insurance?', 'Is pickup insured?', 'payment status', 'legal terms', 'Can you fix my tablet?', 'Something unknown', 'complaint'] as $q) {
        $chat = AiConversation::create([]);
        expect($this->assistant->reply($chat, $q)->text)->toContain('staff member')->and($chat->refresh()->staff_chat)->toBeTrue();
    }
    expect($this->client->requests)->toBeEmpty();
});
it('only accepts a verified topic, masks personal details and falls back safely on model failure', function () {
    Setting::set('ai.model', '');
    $this->client->responses = [['stop_reason' => 'end_turn', 'content' => [['text' => 'hours']], 'usage' => ['input_tokens' => 10]], ['stop_reason' => 'end_turn', 'content' => [['text' => '90 days of insurance']]], new RuntimeException('private provider error')];
    $text = 'hours and warranty for visitor@example.test';
    expect($this->assistant->reply(AiConversation::create([]), $text)->text)->toContain(shop_hours());
    expect($this->client->requests[0]['options']['model'])->toBe('claude-haiku-5-5')->and(json_encode($this->client->requests))->not->toContain('visitor@example.test');
    foreach ([1, 2] as $n) {
        expect($this->assistant->reply(AiConversation::create([]), $text)->text)->toContain('staff member')->not->toContain('insurance', 'private provider error');
    }
    config(['ai.daily_budget_paise' => 0]);
    expect($this->assistant->reply(AiConversation::create([]), $text)->reason)->toBe('budget')->and($this->client->requests)->toHaveCount(3);
});

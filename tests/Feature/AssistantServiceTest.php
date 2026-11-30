<?php

use Anthropic\Beta\Messages\MessageCreateParams;
use App\Models\AiConversation;
use App\Services\Ai\AnthropicAiClient;
use App\Services\Ai\AssistantService;
use App\Services\Ai\AssistantTool;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\ToolRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    config(['ai.enabled' => true, 'ai.daily_budget_paise' => 100, 'ai.input_paise_per_million' => 1000000]);
    $this->chat = AiConversation::create(['locale' => 'hi']);
    $this->client = new FakeAiClient;
    $this->assistant = new AssistantService($this->client, new ToolRegistry);
});

it('handles stopping reasons before interpreting model content', function (string $reason) {
    $this->client->responses[] = ['stop_reason' => $reason, 'content' => [['type' => 'text', 'text' => 'Model answer']], 'usage' => ['input_tokens' => 3, 'output_tokens' => 2, 'cache_read_input_tokens' => 1]];
    $reply = $this->assistant->reply($this->chat, 'Help');
    expect($reply->reason)->toBe($reason)->and($reply->text === 'Model answer')->toBe($reason === 'end_turn');
    expect($this->chat->refresh()->total_tokens)->toBe(6)->and($this->chat->total_cost_paise)->toBe(3);
})->with(['end_turn', 'refusal', 'max_tokens']);

it('returns every failed tool result in one turn and keeps cached instructions stable', function () {
    $this->client->responses[] = ['stop_reason' => 'tool_use', 'content' => array_map(fn ($id) => ['type' => 'tool_use', 'name' => 'unknown', 'input' => [], 'id' => $id], ['first', 'second'])];
    expect($this->assistant->reply($this->chat, 'Check')->reason)->toBe('end_turn');
    [$first, $second] = $this->client->requests;
    expect($first['system'])->toBe($second['system']);
    $results = collect($second['messages'])->last()['content'];
    expect(array_column($results, 'tool_use_id'))->toBe(['first', 'second'])->and(array_column($results, 'is_error'))->toBe([true, true]);
});

it('caps tool rounds', function () {
    config(['ai.max_tool_rounds' => 1]);
    $this->client->responses = array_fill(0, 3, ['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'name' => 'unknown', 'input' => [], 'id' => 'a']]]);
    expect($this->assistant->reply($this->chat, 'Check')->reason)->toBe('round_limit')->and($this->client->requests)->toHaveCount(2);
});

it('enforces kill switch, budget and message limit before calling the client', function ($config, $reason) {
    config($config);
    expect($this->assistant->reply($this->chat, 'Help')->reason)->toBe($reason)->and($this->client->requests)->toBeEmpty();
})->with([
    [['ai.enabled' => false], 'unavailable'], [['ai.daily_budget_paise' => 0], 'budget'], [['ai.per_conversation_message_limit' => 0], 'closed'],
]);

it('offers human assistance on provider failure', function () {
    $this->client->responses[] = new RuntimeException('private provider detail');
    $reply = $this->assistant->reply($this->chat, 'Hello');
    expect($reply->reason)->toBe('provider_error')->and($reply->text)->toContain('/contact')->not->toContain('private');
});

it('executes a valid tool and rejects additional fields before dispatch', function () {
    $tool = new class implements AssistantTool
    {
        public function name(): string
        {
            return 'lookup';
        }

        public function description(): string
        {
            return 'Read a public item.';
        }

        public function rules(): array
        {
            return ['code' => 'required|string'];
        }

        public function execute(AiConversation $conversation, array $input): array
        {
            return ['found' => $input['code']];
        }
    };
    $registry = new ToolRegistry([$tool]);
    $this->client->responses[] = ['stop_reason' => 'tool_use', 'content' => [
        ['type' => 'tool_use', 'id' => 'a', 'name' => 'lookup', 'input' => '{"code":"abc"}'],
        ['type' => 'tool_use', 'id' => 'b', 'name' => 'lookup', 'input' => ['code' => 'abc', 'other' => 'x']],
    ]];
    $service = new AssistantService($this->client, $registry);
    expect($service->reply($this->chat, 'Look up abc')->reason)->toBe('end_turn');
    $results = collect($this->client->requests[1]['messages'])->last()['content'];
    expect(json_decode($results[0]['content'], true))->toBe(['found' => 'abc'])->and($results[1]['is_error'])->toBeTrue();
});

it('limits chat requests by both customer and network address', function () {
    $request = Request::create('/chat');
    $limits = RateLimiter::limiter('ai-chat')($request);
    expect($limits)->toHaveCount(2)->and($limits[0]->maxAttempts)->toBe(20)
        ->and($limits[1]->maxAttempts)->toBe(20)->and($limits[0]->key)->not->toBe($limits[1]->key);
});

it('serializes registered tools as strict custom functions in the SDK request', function () {
    $tools = AnthropicAiClient::providerTools([[
        'name' => 'check_pincode', 'description' => 'Check service coverage.',
        'inputSchema' => ['type' => 'object', 'properties' => ['pincode' => ['type' => 'string']], 'required' => ['pincode'], 'additionalProperties' => false],
    ]]);
    $params = MessageCreateParams::with(maxTokens: 1, messages: [], model: 'test', tools: $tools);
    $tool = json_decode(json_encode($params, JSON_THROW_ON_ERROR), true)['tools'][0];
    expect($tool)->not->toHaveKey('type')->and($tool['strict'])->toBeTrue()
        ->and($tool['input_schema']['additionalProperties'])->toBeFalse()->and($tool['input_schema']['required'])->toBe(['pincode']);
});

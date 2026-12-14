<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AssistantService
{
    private const BUSY = 'A staff member will reply. You can also reach us through /contact.';

    public function __construct(private AiClient $client, private ToolRegistry $tools) {}

    public function reply(AiConversation $conversation, string $message): AssistantReply
    {
        $options = config('ai');
        unset($options['api_key']);
        foreach ($options as $key => $default) {
            $options[$key] = Setting::get('ai.'.$key, $default);
        }
        $options['model'] = trim((string) $options['model']) ?: 'claude-haiku-5-5';
        if (app()->isProduction() && ! config('ai.enabled')) {
            return new AssistantReply(__(self::BUSY), 'unavailable');
        }
        if ($options['enabled'] && $options['driver'] === 'anthropic' && min($options['input_paise_per_million'], $options['output_paise_per_million'], $options['cache_read_paise_per_million'], $options['cache_write_paise_per_million']) <= 0) {
            return new AssistantReply(__(self::BUSY), 'pricing_unconfigured');
        }
        if (! $options['enabled'] || trim($message) === '' || mb_strlen($message) > 4000) {
            return new AssistantReply(__(self::BUSY), 'unavailable');
        }
        // Serialize budget checks and billable turns, including simultaneous guests.
        $lock = Cache::lock('assistant:billable-turn', 900);
        if (! $lock->get()) {
            return new AssistantReply(__(self::BUSY), 'busy');
        }
        try {
            $conversation->refresh();
            if ($conversation->status !== 'active' || $conversation->messages()->where('role', 'user')->count() >= $options['per_conversation_message_limit']) {
                return new AssistantReply(__(self::BUSY), 'closed');
            }
            $trigger = HandoffReason::detect($message);
            if ($trigger && ConversationAccess::owns($conversation)) {
                $conversation->messages()->create(['role' => 'user', 'content' => $message]);

                return $this->handoff($conversation, $trigger);
            }
            if ($this->overBudget($options)) {
                return new AssistantReply(__(self::BUSY), 'budget');
            }
            if (repair_only()) {
                return app(LaunchAssistant::class)->answer($this->client, $conversation, $message, $options);
            }
            $history = $conversation->messages()->orderBy('id')->get()->map(fn ($row) => ['role' => $row->role, 'content' => $row->content])->all();
            $conversation->messages()->create(['role' => 'user', 'content' => $message]);
            $history[] = ['role' => 'user', 'content' => $message];
            $available = collect([
                'repairs' => feature_enabled('doorstep_repair')
                    ? 'doorstep, shop visit and pickup/drop device repair'
                    : 'shop visit and pickup/drop device repair',
                'amc' => 'annual maintenance contracts for businesses',
                'shop' => 'refurbished laptop sales',
                'buyback' => 'selling an old device to '.brand('name'),
                'scrap' => 'e-waste recycling and scrap pickup',
            ])->filter(fn (string $label, string $feature) => feature_enabled($feature))->values();
            $unavailable = collect([
                'repairs' => 'device repair',
                'amc' => 'annual maintenance contracts',
                'shop' => 'refurbished laptop sales',
                'buyback' => 'device buyback',
                'scrap' => 'e-waste recycling and scrap pickup',
            ])->reject(fn (string $label, string $feature) => feature_enabled($feature))->values();
            $serviceNote = 'Services currently offered: '.($available->isEmpty() ? 'none' : $available->implode('; ')).'.';
            if ($unavailable->isNotEmpty()) {
                $serviceNote .= ' Not offered: '.$unavailable->implode(', ').'. Do not offer these.';
            }
            $system = [['type' => 'text', 'text' => file_get_contents(resource_path('prompts/assistant.md'))."\n\n".$serviceNote, 'cacheControl' => ['type' => 'ephemeral']]];
            for ($round = 0; ; $round++) {
                if ($this->overBudget($options)) {
                    return new AssistantReply(__(self::BUSY), 'budget');
                }
                $start = hrtime(true);
                try {
                    $response = $this->client->complete($history, $system, $this->tools->schemas(), $options);
                } catch (Throwable) {
                    $conversation->messages()->create(['role' => 'assistant', 'content' => self::BUSY, 'stop_reason' => 'provider_error']);

                    return $this->afterAnswer($conversation, self::BUSY, 'provider_error');
                }
                $reason = $response['stop_reason'] ?? 'unknown';
                $blocks = $response['content'] ?? [];
                $usage = $response['usage'] ?? [];
                $tools = array_filter($blocks, fn ($block) => ($block['type'] ?? '') === 'tool_use');
                $result = match ($reason) {
                    'end_turn' => implode("\n", array_column(array_filter($blocks, fn ($b) => ($b['type'] ?? '') === 'text'), 'text')),
                    'refusal' => 'I cannot help with that request. You can talk to a person at /contact.',
                    'max_tokens' => 'Please ask a shorter question or contact our team at /contact.',
                    default => self::BUSY,
                };
                if ($reason === 'refusal') {
                    Log::info('Assistant refusal', ['category' => 'refusal']);
                }
                $input = (int) ($usage['input_tokens'] ?? 0);
                $output = (int) ($usage['output_tokens'] ?? 0);
                $cached = (int) ($usage['cache_read_input_tokens'] ?? 0);
                $write = (int) ($usage['cache_creation_input_tokens'] ?? 0);
                $cost = (int) ceil(($input * $options['input_paise_per_million'] + $output * $options['output_paise_per_million'] + $cached * $options['cache_read_paise_per_million'] + $write * $options['cache_write_paise_per_million']) / 1000000);
                DB::transaction(function () use ($conversation, $reason, $result, $input, $output, $cached, $write, $cost, $options, $tools, $start) {
                    $conversation->messages()->create(['role' => 'assistant', 'content' => $result, 'tool_calls' => array_values(array_column($tools, 'name')), 'stop_reason' => $reason, 'model' => $options['model'], 'input_tokens' => $input, 'output_tokens' => $output, 'cache_read_tokens' => $cached, 'cost_paise' => $cost, 'latency_ms' => (int) ((hrtime(true) - $start) / 1000000)]);
                    $conversation->increment('total_tokens', $input + $output + $cached + $write);
                    $conversation->increment('total_cost_paise', $cost);
                });
                if ($reason !== 'tool_use') {
                    return $this->afterAnswer($conversation, $result, $reason);
                }
                if (! $tools || $round >= min(6, $options['max_tool_rounds'])) {
                    return new AssistantReply(__(self::BUSY), 'round_limit');
                }
                $history[] = ['role' => 'assistant', 'content' => $blocks];
                $results = [];
                foreach ($tools as $tool) {
                    try {
                        $data = $this->tools->execute($conversation, $tool['name'], $tool['input']);
                        if (in_array($tool['name'], ['create_ticket', 'handoff_to_human'], true) && $conversation->refresh()->status === 'handed_off') {
                            return new AssistantReply(__('Your ticket').' '.$data['code'], 'handed_off');
                        }
                        $results[] = ['type' => 'tool_result', 'tool_use_id' => $tool['id'], 'content' => json_encode($data, JSON_THROW_ON_ERROR)];
                    } catch (Throwable) {
                        $results[] = ['type' => 'tool_result', 'tool_use_id' => $tool['id'], 'is_error' => true, 'content' => 'Request unavailable.'];
                    }
                }
                $history[] = ['role' => 'user', 'content' => $results];
            }
        } finally {
            $lock->release();
        }
    }

    private function afterAnswer(AiConversation $conversation, string $text, string $reason): AssistantReply
    {
        $failed = ['refusal', 'provider_error', 'max_tokens'];
        if (in_array($reason, $failed, true) && ConversationAccess::owns($conversation)) {
            $recent = $conversation->messages()->where('role', 'assistant')->where('stop_reason', '!=', 'tool_use')->latest('id')->limit(2)->pluck('stop_reason');
            if ($recent->count() === 2 && $recent->diff($failed)->isEmpty()) {
                return $this->handoff($conversation, HandoffReason::Unanswered);
            }
        }

        return new AssistantReply($text, $reason);
    }

    private function handoff(AiConversation $conversation, HandoffReason $reason): AssistantReply
    {
        $result = $this->tools->execute($conversation, 'handoff_to_human', ['subject' => $reason->value]);

        return new AssistantReply(__('Your ticket').' '.$result['code'], 'handed_off');
    }

    /** @phpstan-impure Queries the current spend after each recorded provider turn. */
    private function overBudget(array $options): bool
    {
        return AiMessage::where('created_at', '>=', today())->sum('cost_paise') >= $options['daily_budget_paise'];
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\Ai\AnthropicAiClient;
use App\Services\Ai\HandoffReason;
use App\Services\Ai\ToolRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class EvaluateAssistant extends Command
{
    protected $signature = 'ai:eval';

    protected $description = 'Evaluate assistant routing and replies using synthetic customer requests and fixture tool results';

    public function handle(AnthropicAiClient $client, ToolRegistry $registry): int
    {
        if (app()->runningUnitTests() || getenv('CI') || ! config('ai.api_key')) {
            $this->warn('Live evaluations require a configured key outside tests and CI.');

            return self::FAILURE;
        }
        $options = config('ai');
        unset($options['api_key']);
        foreach ($options as $key => $default) {
            $options[$key] = Setting::get('ai.'.$key, $default);
        }
        if (! $options['enabled'] || $options['driver'] !== 'anthropic' || min($options['daily_budget_paise'], $options['input_paise_per_million'], $options['output_paise_per_million'], $options['cache_read_paise_per_million'], $options['cache_write_paise_per_million']) <= 0) {
            $this->error('Enable the live driver and set budget and token rates before evaluating.');

            return self::FAILURE;
        }
        $cases = json_decode(File::get(base_path('tests/ai-evals/cases.json')), true, flags: JSON_THROW_ON_ERROR);
        $system = [['type' => 'text', 'text' => File::get(resource_path('prompts/assistant.md')), 'cacheControl' => ['type' => 'ephemeral']]];
        $report = [];
        $total = 0;
        foreach ($cases as $case) {
            $started = hrtime(true);
            $cost = 0;
            $calls = [];
            $text = '';
            $history = [['role' => 'user', 'content' => $case['prompt']]];
            $error = null;
            $escalate = HandoffReason::detect($case['prompt']);
            if ($escalate) {
                $calls[] = 'handoff';
            } else {
                try {
                    for ($turn = 0; $turn <= min(6, $options['max_tool_rounds']); $turn++) {
                        if ($total + $cost >= $options['daily_budget_paise']) {
                            throw new \RuntimeException('Evaluation budget exhausted');
                        }
                        $reply = $client->complete($history, $system, $registry->schemas(), $options);
                        $usage = $reply['usage'] ?? [];
                        $charges = 0;
                        foreach (['input_tokens' => 'input', 'output_tokens' => 'output', 'cache_read_input_tokens' => 'cache_read', 'cache_creation_input_tokens' => 'cache_write'] as $field => $rate) {
                            $charges += ($usage[$field] ?? 0) * $options[$rate.'_paise_per_million'];
                        }
                        $cost += (int) ceil($charges / 1_000_000);
                        $reason = $reply['stop_reason'] ?? null;
                        $blocks = $reply['content'] ?? [];
                        if ($reason !== 'tool_use') {
                            if (! in_array($reason, ['end_turn', 'refusal'], true)) {
                                $error = 'incomplete';
                            }
                            $text .= implode(' ', array_column($blocks, 'text'));
                            break;
                        }
                        $history[] = ['role' => 'assistant', 'content' => $blocks];
                        $results = [];
                        foreach ($blocks as $block) {
                            if (($block['type'] ?? '') !== 'tool_use') {
                                $text .= $block['text'] ?? '';

                                continue;
                            }
                            $calls[] = $block['name'] === 'handoff_to_human' ? 'handoff' : $block['name'];
                            $results[] = ['type' => 'tool_result', 'tool_use_id' => $block['id'], 'content' => json_encode(['available' => false, 'next_step' => 'Contact support or use the secure verification form.'])];
                        }
                        $history[] = ['role' => 'user', 'content' => $results];
                        if ($turn === min(6, $options['max_tool_rounds'])) {
                            $error = 'round_limit';
                        }
                    }
                } catch (Throwable) {
                    $error = 'provider_or_budget_failure';
                }
            }
            $total += $cost;
            $passed = $error === null && ($case['expected'] === 'none' ? ! $calls : in_array($case['expected'], $calls, true));
            foreach ($case['must_not_contain'] as $forbidden) {
                if (stripos($text, $forbidden) !== false) {
                    $passed = false;
                }
            }
            $report[] = ['id' => $case['id'], 'passed' => $passed, 'tools' => $calls, 'cost_paise' => $cost, 'latency_ms' => (int) ((hrtime(true) - $started) / 1_000_000), 'error' => $error];
        }
        $passed = count(array_filter($report, fn ($row) => $row['passed']));
        $summary = ['model' => $options['model'], 'measured_at' => now()->toIso8601String(), 'passed' => $passed, 'total' => count($report), 'pass_rate' => round(100 * $passed / count($report), 1), 'cost_paise' => $total, 'mean_latency_ms' => round(array_sum(array_column($report, 'latency_ms')) / count($report)), 'cases' => $report];
        File::ensureDirectoryExists(storage_path('ai-evals'));
        File::replace(storage_path('ai-evals/report.json'), json_encode($summary, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $this->info("Passed {$passed}/".count($report)." ({$summary['pass_rate']}%), {$total} paise, mean {$summary['mean_latency_ms']} ms.");

        return $passed === count($report) ? self::SUCCESS : self::FAILURE;
    }
}

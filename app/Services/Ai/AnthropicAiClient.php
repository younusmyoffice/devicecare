<?php

namespace App\Services\Ai;

use Anthropic\Beta\Messages\BetaTool;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\RateLimitException;
use RuntimeException;

class AnthropicAiClient implements AiClient
{
    public function complete(array $messages, array $system, array $tools, array $options): array
    {
        if (app()->runningUnitTests() || ! config('ai.api_key')) {
            throw new RuntimeException('Live assistant unavailable.');
        }

        $client = new Client(apiKey: config('ai.api_key'));
        try {
            $reply = $client->beta->messages->create(
                maxTokens: $options['max_tokens'], messages: $messages, model: $options['model'],
                outputConfig: ['effort' => $options['effort']], system: $system,
                tools: $tools ? self::providerTools($tools) : null, toolChoice: $tools ? ['type' => 'auto'] : null,
                fallbacks: $options['fallbacks_enabled'] ? 'default' : null,
                betas: $options['fallbacks_enabled'] ? ['server-side-fallback-2026-07-01'] : null,
                requestOptions: ['timeout' => 30, 'maxRetries' => 2],
            );
        } catch (RateLimitException) {
            throw new RuntimeException('Assistant rate limited.');
        } catch (APIStatusException) {
            throw new RuntimeException('Assistant provider unavailable.');
        } catch (APIConnectionException) {
            throw new RuntimeException('Assistant connection unavailable.');
        }

        return json_decode(json_encode($reply, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return list<BetaTool> */
    public static function providerTools(array $schemas): array
    {
        return array_values(array_map(fn (array $schema) => BetaTool::with(
            inputSchema: $schema['inputSchema'],
            name: $schema['name'],
            description: $schema['description'],
            strict: true,
        ), $schemas));
    }
}

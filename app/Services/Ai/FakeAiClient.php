<?php

namespace App\Services\Ai;

use RuntimeException;

class FakeAiClient implements AiClient
{
    public array $requests = [];

    public function __construct(public array $responses = []) {}

    public function complete(array $messages, array $system, array $tools, array $options): array
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The test assistant is unavailable in production.');
        }

        $this->requests[] = compact('messages', 'system', 'tools', 'options');
        $response = array_shift($this->responses);
        if ($response instanceof \Throwable) {
            throw $response;
        }

        if ($response !== null) {
            return $response;
        }

        $content = end($messages)['content'] ?? '';
        if (is_array($content)) {
            $result = json_decode($content[0]['content'] ?? '{}', true);
            $product = $result['products'][0] ?? null;
            $text = $product ? $product['title'].' — '.money($product['price_paise']).' '.$product['link']
                : ($result['status'] ?? $result['message'] ?? __('Please contact our support team.'));
        } elseif (preg_match('/\b(RPR|ORD)-[A-Z0-9-]+\b/i', $content, $match)) {
            return $this->tool(strtoupper($match[1]) === 'RPR' ? 'track_repair' : 'track_order', ['code' => strtoupper($match[0])]);
        } elseif (preg_match('/price|कीमत/iu', $content)) {
            return $this->tool('product_search', ['query' => '', 'budget_rupees' => 0]);
        } else {
            $text = __('How can I help with :brand?', ['brand' => brand('name')]);
        }

        return ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => $text]], 'usage' => []];
    }

    private function tool(string $name, array $input): array
    {
        return ['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'name' => $name, 'input' => $input, 'id' => 'demo-call']]];
    }
}

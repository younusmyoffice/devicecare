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

        return $response ?? ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'How can I help with DeviceCare?']], 'usage' => []];
    }
}

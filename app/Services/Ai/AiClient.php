<?php

namespace App\Services\Ai;

interface AiClient
{
    /** @return array<string, mixed> Normalized response in API wire format. */
    public function complete(array $messages, array $system, array $tools, array $options): array;
}

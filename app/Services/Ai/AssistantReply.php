<?php

namespace App\Services\Ai;

final readonly class AssistantReply
{
    public function __construct(public string $text, public string $reason) {}
}

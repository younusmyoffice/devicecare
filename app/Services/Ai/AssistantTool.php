<?php

namespace App\Services\Ai;

use App\Models\AiConversation;

interface AssistantTool
{
    public function name(): string;

    public function description(): string;

    /** Named scalar inputs mapped to Laravel validation rules. */
    public function rules(): array;

    public function execute(AiConversation $conversation, array $input): array;
}

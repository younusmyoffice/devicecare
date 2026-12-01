<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Services\OtpService;

final class ConversationAccess
{
    public static function owns(AiConversation $conversation): bool
    {
        if (auth()->check()) {
            return (int) $conversation->user_id === (int) auth()->id();
        }

        return $conversation->user_id === null && is_string($conversation->session_id)
            && request()->hasSession() && hash_equals($conversation->session_id, request()->session()->getId());
    }

    public static function phoneHash(string $phone): string
    {
        return hash_hmac('sha256', app(OtpService::class)->normalise($phone), config('app.key'));
    }
}

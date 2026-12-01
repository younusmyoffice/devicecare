<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Services\Ai\AssistantTool;
use App\Services\Ai\ConversationAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

abstract class CreateRequest implements AssistantTool
{
    abstract protected function createRecord(AiConversation $conversation, array $input): string;

    final public function execute(AiConversation $conversation, array $input): array
    {
        return DB::transaction(function () use ($conversation, $input) {
            $chat = AiConversation::lockForUpdate()->findOrFail($conversation->id);
            abort_unless(ConversationAccess::owns($chat), 403);
            ksort($input);
            $key = ['conversation_id' => $chat->id, 'action' => $this->name(),
                'fingerprint' => hash_hmac('sha256', json_encode($input, JSON_THROW_ON_ERROR), config('app.key'))];
            $code = DB::table('ai_action_receipts')->where($key)->value('code');
            if ($code) {
                return ['code' => $code];
            }
            abort_unless($chat->status === 'active', 409);
            $limit = 'ai-requests:'.($chat->user_id ?? $chat->session_id);
            abort_if(RateLimiter::tooManyAttempts($limit, 6), 429);
            RateLimiter::hit($limit, 600);
            $code = $this->createRecord($chat, $input);
            DB::table('ai_action_receipts')->insert($key + ['code' => $code, 'created_at' => now(), 'updated_at' => now()]);

            return ['code' => $code];
        });
    }

    protected function contactPhone(AiConversation $chat): string
    {
        $phone = auth()->user()?->phone;
        if (! $phone && $chat->verified_until?->isFuture()) {
            $phone = session('support_contact.'.$chat->uuid);
            abort_unless($phone && hash_equals((string) $chat->verified_phone_hash, ConversationAccess::phoneHash($phone)), 403);
        }
        abort_unless($phone, 403);

        return $phone;
    }
}

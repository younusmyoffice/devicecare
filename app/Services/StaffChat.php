<?php

namespace App\Services;

use App\Jobs\NotifyAwayChat;
use App\Models\AiConversation;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\ConversationAccess;
use Illuminate\Support\Facades\DB;

class StaffChat
{
    public static function available(): bool
    {
        return (bool) Setting::get('support.staff_chat', repair_only()) || self::automated();
    }

    public static function automated(): bool
    {
        return (bool) Setting::get('ai.enabled', config('ai.enabled')) && (config('ai.enabled') || ! app()->environment('production'));
    }

    public static function outsideHours(): bool
    {
        $date = now('Asia/Kolkata');
        preg_match_all('/\b(\d{1,2}):(\d{2})/u', shop_hours(), $matches, PREG_SET_ORDER);
        $minutes = $date->hour * 60 + $date->minute;

        return shop_is_closed_on($date) || count($matches) !== 2 || $minutes < ($matches[0][1] * 60 + $matches[0][2]) || $minutes >= ($matches[1][1] * 60 + $matches[1][2]);
    }

    public function receive(AiConversation $chat, string $text, ?string $email = null, bool $alreadySaved = false): void
    {
        DB::transaction(function () use ($chat, $text, $email, $alreadySaved) {
            $chat = AiConversation::lockForUpdate()->findOrFail($chat->id);
            abort_unless(ConversationAccess::owns($chat) && $chat->status === 'active', 403);
            if (! $alreadySaved) {
                $chat->messages()->create(['role' => 'user', 'content' => $text]);
            }
            $chat->forceFill(['staff_chat' => true, 'waiting_at' => now(), 'reply_email' => $chat->user_id ? null : ($email ?: $chat->reply_email)])->save();
        });
    }

    public function respond(int $id, User $actor, string $body): void
    {
        DB::transaction(function () use ($id, $actor, $body) {
            $chat = $this->active($id, $actor);
            validator(['reply' => trim($body)], ['reply' => 'required|string|max:4000'])->validate();
            $message = $chat->messages()->create(['role' => 'assistant', 'content' => trim($body), 'stop_reason' => 'staff']);
            $chat->forceFill(['waiting_at' => null, 'updated_at' => now()])->save();
            activity()->performedOn($chat)->causedBy($actor)->withProperties(['message_id' => $message->id])->log('Staff chat reply');
            NotifyAwayChat::dispatch($id, $message->id)->delay(now()->addSeconds(30))->afterCommit();
        });
    }

    public function handoff(int $id, User $actor): string
    {
        return DB::transaction(function () use ($id, $actor) {
            $chat = $this->active($id, $actor);
            $customer = $chat->user_id ? User::find($chat->user_id) : null;
            $ticket = app(TicketService::class)->open('chat', 'Support chat #'.$chat->id, $customer, ['email' => $chat->reply_email ?? $customer?->email]);
            $chat->forceFill(['ticket_id' => $ticket->id, 'status' => 'handed_off', 'waiting_at' => null])->save();
            activity()->performedOn($chat)->causedBy($actor)->log('Chat handed off to '.$ticket->code);

            return $ticket->code;
        });
    }

    private function active(int $id, User $actor): AiConversation
    {
        abort_unless($actor->is_active && $actor->can('support.manage'), 403);

        return AiConversation::where('staff_chat', true)->where('status', 'active')->lockForUpdate()->findOrFail($id);
    }
}

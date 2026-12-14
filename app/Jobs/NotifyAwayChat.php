<?php

namespace App\Jobs;

use App\Mail\OperationsAlert;
use App\Models\AiConversation;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifyAwayChat implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $chatId, public int $replyId) {}

    public function handle(): void
    {
        $chat = AiConversation::find($this->chatId);
        if (! $chat || $chat->status === 'closed' || (int) cache()->get('staff-chat-read:'.$this->chatId, 0) >= $this->replyId) {
            return;
        }
        if (! $chat->messages()->whereKey($this->replyId)->where('stop_reason', 'staff')->exists()) {
            return;
        }
        $email = $chat->user_id ? User::whereKey($chat->user_id)->where('is_active', true)->value('email') : $chat->reply_email;
        if ($email) {
            Mail::to($email)->send((new OperationsAlert(__('Support replied'), __('Our team replied to your chat. Reopen Support in the same browser to read the message.')."\n".url('/')))->locale($chat->locale ?: 'en'));
        }
    }
}

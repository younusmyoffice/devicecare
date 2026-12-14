<?php

namespace App\Livewire\Chat;

use App\Models\AiConversation;
use App\Models\Ticket;
use App\Services\Ai\AssistantService;
use App\Services\Ai\ConversationAccess;
use App\Services\Ai\ToolRegistry;
use App\Services\Ai\Tools\VerifyCustomer;
use App\Services\StaffChat;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Widget extends Component
{
    #[Locked]
    public int $conversationId;

    public string $replyEmail = '';

    public string $message = '';

    public string $phone = '';

    public string $code = '';

    public string $notice = '';

    public function mount(): void
    {
        $this->ensureEnabled();
        $owner = auth()->check() ? ['user_id' => auth()->id()] : ['user_id' => null, 'session_id' => session()->getId()];
        $chat = AiConversation::where($owner)->whereIn('status', ['active', 'handed_off'])->latest('id')->first();
        $this->conversationId = ($chat ?? AiConversation::create($owner + ['locale' => app()->getLocale()]))->id;
    }

    private function ensureEnabled(): void
    {
        abort_unless(StaffChat::available(), 404);
    }

    private function chat(): AiConversation
    {
        $this->ensureEnabled();
        $chat = AiConversation::findOrFail($this->conversationId);
        abort_unless(ConversationAccess::owns($chat), 403);

        return $chat;
    }

    public function send(): void
    {
        $chat = $this->chat();
        $this->validate(['message' => 'required|string|max:4000']);
        $keys = ['ai-ip:'.request()->ip(), 'ai-user:'.(auth()->id() ?? request()->ip())];
        foreach ($keys as $key) {
            abort_if(RateLimiter::tooManyAttempts($key, 20), 429);
        }
        foreach ($keys as $key) {
            RateLimiter::hit($key, 60);
        }
        if ($chat->staff_chat || ! StaffChat::automated()) {
            $this->validate(['replyEmail' => 'nullable|email|max:191']);
            app(StaffChat::class)->receive($chat, trim($this->message), $this->replyEmail);
            $this->message = '';
            $this->notice = __('A staff member will reply.');

            return;
        }
        $reply = app(AssistantService::class)->reply($chat, trim($this->message));
        if (repair_only() && ! in_array($reply->reason, ['end_turn', 'handed_off'], true) && $chat->refresh()->status === 'active') {
            app(StaffChat::class)->receive($chat, trim($this->message), $this->replyEmail, in_array($reply->reason, ['provider_error', 'unverified'], true));
        }
        $this->notice = in_array($reply->reason, ['end_turn', 'refusal', 'max_tokens'], true) ? '' : $reply->text;
        $this->message = '';
    }

    public function verifyPhone(): void
    {
        app(VerifyCustomer::class)->send($this->chat(), $this->phone);
        $this->notice = __('Enter the verification code.');
    }

    public function confirmPhone(): void
    {
        $this->validate(['code' => 'required|digits:6']);
        $verified = app(VerifyCustomer::class)->confirm($this->chat(), $this->phone, $this->code);
        $this->notice = $verified ? __('Phone verified.') : __('Check the code and try again.');
        $this->code = '';
        if ($verified) {
            $this->phone = '';
        }
    }

    public function handoff(): void
    {
        $result = app(ToolRegistry::class)->execute($this->chat(), 'handoff_to_human', ['subject' => __('Talk to a person')]);
        $this->notice = __('Your ticket').' '.$result['code'];
    }

    public function feedback(int $messageId, string $value): void
    {
        abort_unless(in_array($value, ['up', 'down'], true), 422);
        $this->chat()->messages()->whereKey($messageId)->where('role', 'assistant')->firstOrFail()->update(['feedback' => $value]);
    }

    public function finish(int $rating): void
    {
        abort_unless($rating >= 1 && $rating <= 5, 422);
        $this->chat()->forceFill(['rating' => $rating, 'status' => 'closed'])->save();
    }

    public function render(): View
    {
        $chat = $this->chat();

        if ($chat->staff_chat) {
            cache()->put('staff-chat-read:'.$chat->id, (int) $chat->messages()->max('id'), now()->addDay());
        }

        return view('livewire.chat.widget', ['staffMode' => $chat->staff_chat || ! StaffChat::automated(), 'chat' => $chat, 'ticket' => $chat->status === 'handed_off' ? Ticket::with(['messages' => fn ($query) => $query->where('is_internal', false)->orderBy('id')])->find($chat->ticket_id) : null, 'messages' => $chat->messages()->where(fn ($q) => $q
            ->whereNull('stop_reason')->orWhere('stop_reason', '!=', 'tool_use'))->orderBy('id')->get()]);
    }
}

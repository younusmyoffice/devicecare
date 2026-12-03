<?php

namespace App\Services\Crm;

use App\Models\AiConversation;
use App\Models\BusinessQuote;
use App\Models\Cart;
use App\Models\Enquiry;
use App\Models\Lead;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LeadCapture
{
    public const FORMS = [Enquiry::class, BusinessQuote::class, PartnerApplication::class];

    public function captureForm(Model $record): void
    {
        $this->capture($record, $record->only(['user_id', 'city_id', 'email', 'phone']) + ['name' => $record->getAttribute('name') ?? $record->getAttribute('contact_name') ?? $record->getAttribute('company_name')]);
    }

    public function scan(): void
    {
        Cart::whereNotNull('user_id')->where('updated_at', '<=', now()->subDay())
            ->whereHas('items')->whereDoesntHave('items', fn ($q) => $q->where('updated_at', '>', now()->subDay()))
            ->eachById(function (Cart $cart) {
                $user = User::customers()->whereNotNull('cart_followup_consent_at')->find($cart->user_id);
                if ($user && ! $user->orders()->where('created_at', '>=', $cart->updated_at)->exists()) {
                    $this->capture($cart, $user->only(['name', 'city_id', 'email', 'phone']) + ['user_id' => $user->id]);
                }
            });
        AiConversation::whereNull('ticket_id')->where(fn ($q) => $q->where('status', 'closed')->orWhere('updated_at', '<=', now()->subDay()))
            ->whereDoesntHave('messages', fn ($q) => $q->where('role', 'assistant')->where(fn ($q) => $q->whereJsonContains('tool_calls', 'create_pickup_request')->orWhereJsonContains('tool_calls', 'request_callback')))
            ->eachById(function (AiConversation $chat) {
                $user = User::customers()->find($chat->user_id);
                if ($user && ($user->orders()->where('created_at', '>=', $chat->created_at)->exists() || $user->repairJobs()->where('created_at', '>=', $chat->created_at)->exists())) {
                    return;
                }
                foreach ($chat->messages()->where('role', 'user')->orderBy('id')->cursor() as $message) {
                    $content = is_string($message->content) ? $message->content : '';
                    preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}/i', $content, $email);
                    preg_match('/(?<!\d)(?:\+91[ -]?)?[6-9]\d{9}(?!\d)/', $content, $phone);
                    if ($email || $phone) {
                        $this->capture($chat, ['name' => $user?->name ?? 'Chat contact', 'user_id' => $user?->id, 'city_id' => $user?->city_id, 'email' => $email[0] ?? null, 'phone' => $phone[0] ?? null]);
                        break;
                    }
                }
            });
    }

    private function capture(Model $record, array $attributes): void
    {
        Lead::firstOrCreate(['source_type' => $record->getMorphClass(), 'source_id' => $record->getKey()], $attributes);
    }
}
